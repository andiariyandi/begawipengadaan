<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<?php
$meetingPlatform = $meetingPlatform ?? \App\Services\EventAssessmentService::resolveMeetingPlatformMeta($assessmentConfig ?? [], $event['meeting_url'] ?? null);
$locationDisplay = $event['location'] ?: (($event['mode'] ?? 'online') === 'online' ? ($meetingPlatform['noun'] ?? 'Daring via Platform Online') : 'Pemerintah Provinsi Lampung');
$resolvedCover   = ! empty($coverUrl) ? $coverUrl : (! empty($event['cover_path']) ? base_url($event['cover_path']) : null);

$schemaEventStatus = match ($event['status'] ?? 'open_registration') {
    'cancelled' => 'https://schema.org/EventCancelled',
    default     => 'https://schema.org/EventScheduled',
};
$schemaAttMode = match (strtolower((string) ($event['mode'] ?? 'online'))) {
    'offline' => 'https://schema.org/OfflineEventAttendanceMode',
    'hybrid'  => 'https://schema.org/MixedEventAttendanceMode',
    default   => 'https://schema.org/OnlineEventAttendanceMode',
};
$isMeetingSchema      = (($event['event_category'] ?? 'event') === 'rapat');
$isClosedLockedSchema = $isMeetingSchema && (($meetingAccessType ?? 'open') === 'closed') && empty($meetingUnlocked);
$schemaPlaceName      = $isClosedLockedSchema ? 'Lokasi Dilindungi (Rapat Tertutup)' : $locationDisplay;
$publicShareUrl       = $shareUrl ?? site_url('event/' . ($event['slug'] ?? ''));
$placeSchema          = ['@type' => 'Place', 'name' => $schemaPlaceName, 'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Bandar Lampung', 'addressRegion' => 'Lampung', 'addressCountry' => 'ID']];
$virtualSchema        = ['@type' => 'VirtualLocation', 'url' => $publicShareUrl];
$modeLowerSchema      = strtolower((string) ($event['mode'] ?? 'online'));
if ($modeLowerSchema === 'online') {
    $schemaLocation = $virtualSchema;
} elseif ($modeLowerSchema === 'hybrid') {
    $schemaLocation = [$placeSchema, $virtualSchema];
} else {
    $schemaLocation = $placeSchema;
}

$schemaDescText       = $isClosedLockedSchema
    ? 'Agenda rapat kedinasan tertutup pada portal BEGAWI Pengadaan Pemerintah Provinsi Lampung.'
    : trim(strip_tags((string) ($event['summary'] ?: $event['description'] ?: $event['title'])));
$schemaOrgName        = ! empty($event['organizer_name'])
    ? trim((string) $event['organizer_name'])
    : 'Biro Pengadaan Barang dan Jasa Sekretariat Daerah Provinsi Lampung';

$eventSchemaJson = [
    '@context'            => 'https://schema.org',
    '@type'               => 'Event',
    'name'                => (string) ($event['title'] ?? ''),
    'description'         => $schemaDescText,
    'startDate'           => date('c', $startTime),
    'endDate'             => date('c', $endTime),
    'eventStatus'         => $schemaEventStatus,
    'eventAttendanceMode' => $schemaAttMode,
    'location'            => $schemaLocation,
    'url'                 => $shareUrl ?? site_url('event/' . $event['slug']),
    'organizer'           => [
        '@type' => 'Organization',
        'name'  => $schemaOrgName,
        'url'   => site_url('/'),
    ],
];
if (! empty($resolvedCover)) {
    $eventSchemaJson['image'] = [$resolvedCover];
}
?>
<script type="application/ld+json"><?= json_encode($eventSchemaJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>

<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$idDays        = ['Sunday' => 'Minggu', 'Monday' => 'Senin', 'Tuesday' => 'Selasa', 'Wednesday' => 'Rabu', 'Thursday' => 'Kamis', 'Friday' => 'Jumat', 'Saturday' => 'Sabtu'];
$idMonths      = ['January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April', 'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus', 'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember'];
$idShortMonths = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];

$formatDateTimeId = static function (?int $ts) use ($idShortMonths): string {
    if (! $ts) {
        return '';
    }
    return date('d', $ts) . ' ' . ($idShortMonths[(int) date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y, H:i', $ts) . ' WIB';
};

$getInitials = static function (string $name): string {
    $words = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($words, 0, 2) as $w) {
        $out .= mb_strtoupper(mb_substr($w, 0, 1));
    }
    return $out ?: 'PB';
};

$formattedStartDateId = ($idDays[date('l', $startTime)] ?? date('l', $startTime))
    . ', ' . date('d', $startTime)
    . ' ' . ($idMonths[date('F', $startTime)] ?? date('F', $startTime))
    . ' ' . date('Y', $startTime);

$startDayNum     = date('d', $startTime);
$startMonShort   = $idShortMonths[(int) date('n', $startTime)] ?? date('M', $startTime);
$startYearNum    = date('Y', $startTime);

$dotColorClass = 'is-slate';
if (($event['status'] ?? '') === 'cancelled' || ($event['status'] ?? '') === 'draft') {
    $dotColorClass = 'is-slate';
} elseif (! empty($isSelfPacedOpen)) {
    $dotColorClass = 'is-blue';
} elseif (! empty($isOngoing) || ! empty($isRegOpen)) {
    $dotColorClass = ($event['status'] ?? '') === 'full' ? 'is-amber' : 'is-green';
} elseif (($event['status'] ?? '') === 'coming_soon' && empty($isPast) && (empty($regCloseAt) || $regCloseAt >= time())) {
    $dotColorClass = 'is-amber';
}

$uniqueSpeakers = [];
if (! empty($rundownItems)) {
    foreach ($rundownItems as $rIt) {
        $sp = trim((string) ($rIt['speaker'] ?? ''));
        if ($sp !== '' && ! in_array($sp, $uniqueSpeakers, true) && ! str_contains(strtolower($sp), 'moderator & seluruh')) {
            $uniqueSpeakers[] = $sp;
        }
    }
}
$isClosedMeetingLocked = ! empty($isMeeting) && (($meetingAccessType ?? 'open') === 'closed') && empty($meetingUnlocked);
$publicLocDisplay      = $isClosedMeetingLocked ? 'Lokasi / Ruang Dilindungi (Kode Rapat)' : $locationDisplay;
?>

<section class="evt-detail-section evt-d-section evt-d-section--compact">
    <div class="container">

        <!-- Compact Sticky Mobile App Bar (< 768px) -->
        <div class="evt-mob-appbar evt-mob-appbar--sticky d-md-none">
            <a href="<?= site_url('event') ?>" class="evt-mob-appbar__back" aria-label="Kembali ke Daftar Event">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="min-w-0 flex-grow-1">
                <span class="d-block text-muted" style="font-size: 10px; font-weight: 700; text-transform: uppercase;"><?= esc($typeLabel) ?> &middot; <?= esc($modeLabel) ?></span>
                <p class="evt-mob-appbar__title text-truncate"><?= esc($event['title']) ?></p>
            </div>
            <button type="button" class="evt-mob-appbar__back" id="btnMobShareEvent" aria-label="Bagikan Event" title="Bagikan Event">
                <i class="fas fa-share-alt text-primary"></i>
            </button>
        </div>

        <!-- Compact Breadcrumb (Desktop & Tablet) -->
        <nav class="news-detail-breadcrumb-clean mb-2 d-none d-md-flex" aria-label="Breadcrumb">
            <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
            <span class="sep">/</span>
            <a href="<?= site_url('event') ?>">Event &amp; Agenda</a>
            <span class="sep">/</span>
            <a href="<?= site_url('event?tipe=' . urlencode((string) ($event['type'] ?? ''))) ?>"><?= esc($typeLabel) ?></a>
            <span class="sep">/</span>
            <span class="current text-truncate"><?= esc(mb_strimwidth($event['title'] ?? '', 0, 52, '...')) ?></span>
        </nav>

        <!-- COMPACT HERO STAGE: SEAMLESS 16:9 POSTER + QUICK STRIP (LEFT) | FOCAL CTA (RIGHT) -->
        <style>
            @media (max-width: 991.98px) {
                .evt-stage__row-responsive { display: flex; flex-direction: column; }
                .evt-stage__mediacol--rich { display: contents !important; }
                .evt-stage__media { order: 1; }
                .evt-stage__focuscol { order: 2; }
                .evt-stage__under { order: 3; }
            }
        </style>
        <div class="evt-stage mb-3">
            <div class="row g-0 align-items-stretch evt-stage__row-responsive">
                <!-- Left Stage: Seamless 16:9 Media + Enriched Meta Strip & Summary -->
                <div class="col-lg-7 evt-stage__mediacol evt-stage__mediacol--rich">
                    <div class="evt-stage__media">
                        <?php if ($resolvedCover): ?>
                            <img src="<?= esc($resolvedCover) ?>"
                                alt="<?= esc($event['title']) ?>"
                                loading="eager"
                                onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                            <div class="evt-stage__canvas" style="display: none;">
                                <div class="evt-stage__orb evt-stage__orb--a"></div>
                                <div class="evt-stage__orb evt-stage__orb--b"></div>
                                <div class="evt-stage__datestamp" aria-hidden="true">
                                    <span class="mon"><?= esc($startMonShort) ?></span>
                                    <span class="day"><?= esc($startDayNum) ?></span>
                                    <span class="yr"><?= esc($startYearNum) ?></span>
                                </div>
                                <div class="evt-stage__motif"><i class="far fa-calendar-check"></i></div>
                                <span class="evt-stage__brand">BegawiPengadaan</span>
                                <span class="evt-stage__dept">Biro PBJ Setda Provinsi Lampung</span>
                            </div>
                        <?php else: ?>
                            <div class="evt-stage__canvas">
                                <div class="evt-stage__orb evt-stage__orb--a"></div>
                                <div class="evt-stage__orb evt-stage__orb--b"></div>
                                <div class="evt-stage__datestamp" aria-hidden="true">
                                    <span class="mon"><?= esc($startMonShort) ?></span>
                                    <span class="day"><?= esc($startDayNum) ?></span>
                                    <span class="yr"><?= esc($startYearNum) ?></span>
                                </div>
                                <div class="evt-stage__motif"><i class="far fa-calendar-check"></i></div>
                                <span class="evt-stage__brand">BegawiPengadaan</span>
                                <span class="evt-stage__dept">Biro PBJ Setda Provinsi Lampung</span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Compact Quick Highlights & Summary Under Poster (Eliminates Dead Whitespace) -->
                    <div class="evt-stage__under">
                        <div class="evt-stage__strip">
                            <div class="evt-stage__stripitem">
                                <span class="s-ico s-ico--blue"><i class="fas fa-broadcast-tower"></i></span>
                                <div class="min-w-0">
                                    <span class="s-lbl">Format &amp; Akses</span>
                                    <strong class="s-val text-truncate"><?= esc($modeLabel) ?></strong>
                                </div>
                            </div>
                            <div class="evt-stage__stripitem">
                                <span class="s-ico s-ico--green"><i class="fas <?= ! empty($isMeeting) ? 'fa-file-signature' : (! empty($event['certificate_enabled']) ? 'fa-certificate' : 'fa-file-alt') ?>"></i></span>
                                <div class="min-w-0">
                                    <span class="s-lbl"><?= ! empty($isMeeting) ? 'Output Administrasi' : 'Dokumen &amp; Hak' ?></span>
                                    <strong class="s-val text-truncate">
                                        <?php if (! empty($isMeeting)): ?>
                                            Notulen, Daftar Hadir &amp; RTL
                                        <?php else: ?>
                                            <?= ! empty($event['certificate_enabled']) ? 'E-Sertifikat QR TTE' : 'Surat Keikutsertaan' ?>
                                        <?php endif; ?>
                                    </strong>
                                </div>
                            </div>
                            <div class="evt-stage__stripitem">
                                <span class="s-ico s-ico--amber"><i class="far <?= ! empty($isMeeting) ? 'fa-shield-alt' : 'fa-calendar-check' ?>"></i></span>
                                <div class="min-w-0">
                                    <span class="s-lbl"><?= ! empty($isMeeting) ? 'Sifat Akses' : 'Batas Daftar' ?></span>
                                    <strong class="s-val text-truncate">
                                        <?php if (! empty($isMeeting)): ?>
                                            <?= ($meetingAccessType ?? 'open') === 'closed' ? 'Rapat Tertutup (Kode / QR)' : 'Rapat Terbuka' ?>
                                        <?php else: ?>
                                            <?= $regCloseAt ? esc($formatDateTimeId($regCloseAt)) : ($isSelfPacedOpen ? 'Mandiri Terbuka' : 'Mengikuti Jadwal') ?>
                                        <?php endif; ?>
                                    </strong>
                                </div>
                            </div>
                        </div>

                        <?php if (! empty($event['summary']) && ! $isClosedMeetingLocked): ?>
                            <p class="evt-stage__summary mb-0">
                                <i class="fas fa-sparkles text-primary me-1"></i>
                                <?= esc($event['summary']) ?>
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Stage: Focal Info & Center-of-Eye Primary Action -->
                <div class="col-lg-5 evt-stage__focuscol">
                    <div class="evt-focus evt-focus--compact">
                        <div class="evt-d-eyebrowline mb-2">
                            <span class="evt-dot <?= $dotColorClass ?>"></span>
                            <span class="evt-d-eyebrowline__st"><?= esc($statusLabel) ?></span>
                            <span class="sep">&middot;</span>
                            <span class="text-primary fw-bold"><?= esc($typeLabel) ?></span>
                            <?php if (! empty($isMeeting)): ?>
                                <span class="sep">&middot;</span>
                                <?php if (($meetingAccessType ?? 'open') === 'closed'): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning px-2 py-0"><i class="fas fa-lock me-1"></i>Rapat Tertutup</span>
                                <?php else: ?>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-0"><i class="fas fa-handshake me-1"></i>Rapat Terbuka</span>
                                <?php endif; ?>
                            <?php elseif (($event['visibility'] ?? '') === 'internal'): ?>
                                <span class="sep">&middot;</span>
                                <span class="badge bg-info-subtle text-primary border border-info px-2 py-0">Internal ASN</span>
                            <?php endif; ?>
                            <?php if (empty($isMeeting) && ! empty($event['certificate_enabled'])): ?>
                                <?php $jpCount = (int) ($assessmentConfig['jp'] ?? 4); ?>
                                <span class="sep">&middot;</span>
                                <span class="text-success fw-bold">E-Sertifikat (<?= $jpCount ?> JP)</span>
                            <?php endif; ?>
                        </div>

                        <h1 class="evt-focus__title"><?= esc($event['title']) ?></h1>

                        <div class="evt-focus__facts">
                            <div class="evt-focus__fact">
                                <span class="ico ico--blue"><i class="far fa-calendar-alt"></i></span>
                                <div>
                                    <strong><?= esc($formattedStartDateId) ?></strong>
                                    <span><?= date('H:i', $startTime) ?> – <?= date('H:i', $endTime) ?> WIB</span>
                                </div>
                            </div>
                            <div class="evt-focus__fact">
                                <span class="ico ico--rose"><i class="fas fa-map-marker-alt"></i></span>
                                <div class="min-w-0">
                                    <strong class="text-truncate d-block"><?= esc($publicLocDisplay) ?></strong>
                                    <span>Penyelenggara: <?= esc(! empty($isMeeting) && ! empty($event['organizer_name']) ? $event['organizer_name'] : $event['creator_name']) ?></span>
                                </div>
                            </div>
                        </div>

                        <!-- Live Quota Meter -->
                        <?php if ($isUnlimited): ?>
                            <div class="evt-focus__quota evt-focus__quota--open">
                                <span class="q-lbl"><i class="fas fa-users text-success me-1"></i> Kuota Terbuka (Gratis)</span>
                                <strong class="q-val"><?= number_format((int) $registeredCount) ?> Terdaftar</strong>
                            </div>
                        <?php else:
                            $percent = $capacity > 0 ? min(100, (int) round(($registeredCount / $capacity) * 100)) : 0;
                        ?>
                            <div class="evt-focus__quota">
                                <div class="d-flex justify-content-between align-items-center text-xs mb-1">
                                    <span class="text-slate-600 fw-semibold">
                                        <i class="fas fa-ticket-alt text-primary me-1"></i>
                                        Gratis &bull; <strong><?= number_format((int) $registeredCount) ?></strong> / <?= number_format((int) $capacity) ?> terisi
                                    </span>
                                    <strong class="<?= $remainingSeats > 0 ? 'text-success' : 'text-danger' ?>">
                                        <?= $remainingSeats > 0 ? 'Sisa ' . number_format((int) $remainingSeats) . ' kursi' : 'Penuh' ?>
                                    </strong>
                                </div>
                                <div class="evt-focus__bar">
                                    <div class="evt-focus__barfill <?= $percent >= 90 ? 'is-full' : '' ?>" style="width: <?= $percent ?>%;"></div>
                                </div>
                            </div>
                        <?php endif; ?>

                        <?php if (! $isPast && ! $isOngoing): ?>
                            <div class="evt-focus__countdown" id="countdownTimer" data-target="<?= $startTime ?>">
                                <span class="cd-title"><i class="far fa-hourglass me-1"></i> Mulai dalam:</span>
                                <div class="cd-units evt-cd-units">
                                    <span class="evt-cd-unit"><strong id="cdDays">00</strong><span>Hari</span></span>
                                    <span class="evt-cd-unit"><strong id="cdHours">00</strong><span>Jam</span></span>
                                    <span class="evt-cd-unit"><strong id="cdMinutes">00</strong><span>Mnt</span></span>
                                    <span class="evt-cd-unit"><strong id="cdSeconds">00</strong><span>Dtk</span></span>
                                </div>
                            </div>
                        <?php elseif ($isOngoing): ?>
                            <div class="evt-focus__live mb-2">
                                <span class="evt-dot is-green"></span>
                                <span>Kegiatan sedang berlangsung hari ini</span>
                            </div>
                        <?php endif; ?>

                        <!-- CENTER OF EYE: PRIMARY REGISTRATION & WORKSPACE CTA ZONE -->
                        <div class="evt-focus__cta" id="evt-registration-box">
                            <?php if (! empty($isEventCancelled) || ($event['status'] ?? '') === 'cancelled'): ?>
                                <div class="alert alert-danger border-danger-subtle rounded-3 py-2 px-3 small mb-2">
                                    <strong><i class="fas fa-ban me-1"></i>Kegiatan Dibatalkan oleh Panitia</strong>
                                    <?php if (! empty($event['cancellation_reason'])): ?>
                                        <span class="d-block text-xs mt-1"><?= esc($event['cancellation_reason']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <a href="<?= site_url('event?timeline=open') ?>" class="evt-cta-main evt-cta-main--outline">
                                    <i class="far fa-calendar-check"></i>
                                    <span>Jelajahi Agenda Pengadaan Lainnya</span>
                                    <i class="fas fa-arrow-right ms-auto"></i>
                                </a>

                            <?php elseif (! empty($isWaitlisted)): ?>
                                <div class="evt-d-state evt-d-state--warning mb-2">
                                    <i class="fas fa-hourglass-half"></i>
                                    <div><strong>Antrian Waitlist</strong> &mdash; Otomatis dipromosikan saat ada slot.</div>
                                </div>
                                <a href="<?= site_url('workspace/peserta/event-saya/' . $event['slug']) ?>" class="evt-cta-main evt-cta-main--amber">
                                    <i class="fas fa-external-link-alt"></i>
                                    <span>Pantau Status di Workspace</span>
                                    <i class="fas fa-arrow-right ms-auto"></i>
                                </a>

                            <?php elseif (! empty($isRejected)): ?>
                                <div class="evt-d-state evt-d-state--danger mb-2">
                                    <i class="fas fa-times-circle"></i>
                                    <div><strong>Pendaftaran Tidak Disetujui.</strong> Hubungi panitia Biro PBJ.</div>
                                </div>

                            <?php elseif (! empty($isMeeting) && ! $isRegistered):
                                $isMtgFinishedLocked = (strtolower((string) ($event['status'] ?? '')) === 'finished') && empty($hasExtendedRegClose);
                                $qrTokVal            = trim((string) ($activeQrToken ?? ''));
                                $qrQuerySuffix       = $qrTokVal !== '' ? ('?token=' . urlencode($qrTokVal)) : '';
                            ?>
                                <?php if (! empty($guestCheckinReceipt) && is_array($guestCheckinReceipt)): ?>
                                    <div class="alert alert-success border-success-subtle rounded-3 py-2 px-3 small mb-2">
                                        <div class="fw-bold mb-1"><i class="fas fa-check-circle me-1"></i>Kehadiran Tamu Eksternal Tercatat</div>
                                        <div>Nama: <strong><?= esc($guestCheckinReceipt['name'] ?? '-') ?></strong></div>
                                        <div>Instansi: <?= esc($guestCheckinReceipt['institution'] ?? '-') ?></div>
                                        <div class="text-muted mt-1" style="font-size:11px;">Tercatat pukul <?= esc($guestCheckinReceipt['recorded_at'] ?? '-') ?></div>
                                    </div>
                                <?php elseif ($isMtgFinishedLocked): ?>
                                    <div class="evt-d-state mb-2">
                                        <i class="fas fa-flag-checkered text-primary"></i>
                                        <div>
                                            <strong>Rapat Telah Selesai.</strong>
                                            Agenda ini telah selesai dan akses check-in baru telah ditutup.
                                        </div>
                                    </div>
                                <?php elseif (($meetingAccessType ?? 'open') === 'closed' && empty($meetingUnlocked)): ?>
                                    <!-- GERBANG KODE RAPAT TERTUTUP -->
                                    <div class="p-3 rounded-3 border bg-warning-subtle bg-opacity-25 border-warning-subtle mb-2">
                                        <div class="d-flex align-items-center gap-2 mb-2">
                                            <span class="badge bg-warning text-dark"><i class="fas fa-lock me-1"></i>Akses Terproteksi</span>
                                            <strong class="small text-dark">Gerbang Rapat Tertutup</strong>
                                        </div>
                                        <p class="text-xs text-slate-600 mb-2">
                                            Masukkan <strong>Kode Rapat</strong> dari undangan/penyelenggara atau pindai <strong>QR Code Rapat</strong> dari kamera ponsel agar akses &amp; kehadiran Anda dicatat otomatis.
                                        </p>
                                        <form action="<?= site_url('event/' . $event['slug'] . '/masuk') ?>" method="post" class="d-grid gap-2">
                                            <?= csrf_field() ?>
                                            <input type="text"
                                                   name="meeting_code"
                                                   value="<?= esc((string) old('meeting_code', ''), 'attr') ?>"
                                                   class="form-control fw-bold text-uppercase text-center"
                                                   style="letter-spacing: 0.08em; min-height: 44px; font-size: 16px;"
                                                   placeholder="Masukkan Kode Rapat (cth: RPT-XXXXXX)"
                                                   required>
                                            <button type="submit" class="evt-cta-main evt-cta-main--primary">
                                                <i class="fas fa-key"></i>
                                                <span>Verifikasi Kode &amp; Masuk Rapat</span>
                                                <i class="fas fa-arrow-right ms-auto"></i>
                                            </button>
                                        </form>
                                    </div>
                                <?php else: ?>
                                    <?php
                                    $isUserLoggedIn = (bool) (session()->get('isLoggedIn') === true && (int) session()->get('user_id') > 0);
                                    $isMatchedInv   = ! empty($meetingInvMatch['matched']);
                                    $invStatHint    = (string) ($meetingInvMatch['invitation_status'] ?? 'general');
                                    ?>
                                    <?php if ($isUserLoggedIn && ! empty($meetingInviteCount)): ?>
                                        <div class="alert <?= $isMatchedInv ? 'alert-success border-success-subtle' : 'alert-info border-info-subtle' ?> rounded-3 py-2 px-3 small mb-2">
                                            <?php if ($isMatchedInv): ?>
                                                <i class="fas fa-check-circle me-1"></i>
                                                <strong>Identitas Anda Terdaftar</strong> pada daftar undangan resmi<?= $invStatHint === 'invited_opd' ? ' (Undangan OPD)' : ' (Undangan Individu)' ?>.
                                            <?php else: ?>
                                                <i class="fas fa-user-plus me-1"></i>
                                                Akun Anda belum tercantum di daftar undangan. Lengkapi formulir alasan keikutsertaan singkat untuk langsung masuk rapat.
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (! $isUserLoggedIn): ?>
                                        <div class="d-grid gap-2">
                                            <a href="<?= site_url('event/' . $event['slug'] . '/masuk' . $qrQuerySuffix) ?>" class="evt-cta-main evt-cta-main--primary">
                                                <i class="fas fa-sign-in-alt"></i>
                                                <span>Masuk Akun BEGAWI &amp; Gabung Rapat</span>
                                                <i class="fas fa-arrow-right ms-auto"></i>
                                            </a>
                                            <?php if (! empty($allowExternalGuest) && ($event['visibility'] ?? 'public') !== 'internal'): ?>
                                                <button type="button" class="btn btn-outline-primary rounded-3 fw-semibold py-2" style="min-height: 44px;" data-bs-toggle="modal" data-bs-target="#modalGuestMeetingEntry">
                                                    <i class="fas fa-user-tag me-1"></i>Presensi Tamu Eksternal (Tanpa Akun BEGAWI)
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php elseif ($isMatchedInv || empty($meetingInviteCount)): ?>
                                        <form action="<?= site_url('event/' . $event['slug'] . '/masuk') ?>" method="post">
                                            <?= csrf_field() ?>
                                            <?php if ($qrTokVal !== ''): ?>
                                                <input type="hidden" name="qr_token" value="<?= esc($qrTokVal, 'attr') ?>">
                                            <?php endif; ?>
                                            <button type="submit" class="evt-cta-main evt-cta-main--primary">
                                                <i class="fas fa-door-open"></i>
                                                <span>Masuk Rapat &amp; Catat Kehadiran</span>
                                                <i class="fas fa-arrow-right ms-auto"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <button type="button" class="evt-cta-main evt-cta-main--primary" data-bs-toggle="modal" data-bs-target="#modalUninvitedMeetingEntry">
                                            <i class="fas fa-clipboard-list"></i>
                                            <span>Lengkapi Form &amp; Masuk Rapat</span>
                                            <i class="fas fa-arrow-right ms-auto"></i>
                                        </button>
                                    <?php endif; ?>
                                    <div class="text-xs text-slate-600 mt-1 text-center">
                                        Akses langsung mencatat kehadiran resmi rapat tanpa perlu kode presensi terpisah.
                                    </div>
                                <?php endif; ?>

                            <?php elseif ($isRegistered): ?>
                                <div class="evt-focus__registered mb-2">
                                    <i class="fas fa-check-circle"></i>
                                    <span>
                                        <?php
                                        $rawPubRegSt = strtolower((string) ($userRegData['status'] ?? 'registered'));
                                        $pubRegLabel = match ($rawPubRegSt) {
                                            'attended', 'present', 'completed' => ! empty($isMeeting) ? 'Hadir Rapat Resmi' : 'Hadir & Aktif',
                                            'confirmed', 'promoted'            => 'Dikonfirmasi Aktif',
                                            default                            => 'Terdaftar Aktif',
                                        };
                                        ?>
                                        Anda <strong><?= esc($pubRegLabel) ?></strong>
                                        <?php if (! empty($userAttendance) && ($userAttendance['status'] ?? '') === 'present'): ?>
                                            &middot; Hadir Terverifikasi
                                        <?php endif; ?>
                                    </span>
                                </div>

                                <?php
                                $vbgPubCount = (int) ($virtualBgCount ?? 0);
                                if ($vbgPubCount > 0):
                                ?>
                                    <div class="d-flex align-items-center justify-content-between gap-2 mt-2 px-2 py-1 rounded-3 bg-primary-subtle small">
                                        <span class="fw-semibold text-primary"><i class="far fa-image me-1"></i><?= $vbgPubCount ?> Virtual Background Tersedia</span>
                                        <a href="<?= site_url('workspace/peserta/event-saya/' . $event['slug']) ?>" class="fw-bold text-primary text-decoration-none text-nowrap">Akses VBG &rarr;</a>
                                    </div>
                                <?php endif; ?>

                                <div class="d-grid gap-2 mt-2">
                                    <a href="<?= site_url('workspace/peserta/event-saya/' . $event['slug']) ?>" class="evt-cta-main evt-cta-main--workspace">
                                        <i class="fas fa-rocket"></i>
                                        <span><?= ! empty($isMeeting) ? 'Masuk Ruang Rapat Workspace' : ($isPresensiOpen && (empty($userAttendance) || ($userAttendance['status'] ?? '') !== 'present') ? 'Isi Presensi &amp; Buka Workspace' : 'Buka Event di Workspace') ?></span>
                                        <i class="fas fa-arrow-right ms-auto"></i>
                                    </a>
                                    <?php if (! empty($event['meeting_url']) && (! $isPast || ! empty($isOngoing) || ! empty($isSelfPacedOpen))): ?>
                                        <a href="<?= esc($event['meeting_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary radius-10 fw-bold py-2">
                                            <i class="<?= esc($meetingPlatform['icon'] ?? 'fas fa-video', 'attr') ?> me-1"></i> <?= esc($meetingPlatform['button'] ?? 'Gabung Ruang Pertemuan') ?>
                                        </a>
                                    <?php endif; ?>
                                </div>

                            <?php elseif ($isPast && ! empty($isSelfPacedOpen)): ?>
                                <form action="<?= site_url('event/' . $event['slug'] . '/daftar') ?>" method="post"
                                      data-lp-confirm="Aktifkan pembelajaran mandiri gratis untuk kegiatan &quot;<?= esc($event['title'] ?? 'Event PBJ') ?>&quot;?"
                                      data-lp-confirm-title="Konfirmasi Pembelajaran Mandiri"
                                      data-lp-confirm-btn="Ya, Aktifkan">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="evt-cta-main evt-cta-main--primary">
                                        <i class="fas fa-play-circle"></i>
                                        <span>Daftar Pembelajaran Mandiri (Gratis)</span>
                                        <i class="fas fa-arrow-right ms-auto"></i>
                                    </button>
                                </form>
                                <div class="text-xs text-slate-600 mt-1 text-center">
                                    Rekaman sesi, materi &amp; kuis E-Sertifikat langsung aktif di Workspace.
                                </div>

                            <?php elseif (! $isRegOpen): ?>
                                <div class="evt-d-state evt-d-state--muted mb-2">
                                    <i class="far fa-calendar-times"></i>
                                    <div>
                                        <strong><?= $isPast ? 'Kegiatan Selesai &amp; Pendaftaran Tutup' : (($regCloseAt && time() > $regCloseAt) ? 'Pendaftaran Telah Ditutup' : 'Pendaftaran Belum / Tidak Dibuka') ?></strong>
                                        <?php if ($regOpenAt && time() < $regOpenAt): ?>
                                            <span class="d-block text-xs">Dibuka: <?= esc($formatDateTimeId($regOpenAt)) ?></span>
                                        <?php elseif ($regCloseAt && time() > $regCloseAt): ?>
                                            <span class="d-block text-xs">Berakhir: <?= esc($formatDateTimeId($regCloseAt)) ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <a href="<?= site_url('event?timeline=open') ?>" class="evt-cta-main evt-cta-main--outline">
                                    <i class="far fa-calendar-check"></i>
                                    <span>Jelajahi Agenda yang Sedang Dibuka</span>
                                    <i class="fas fa-arrow-right ms-auto"></i>
                                </a>

                            <?php else: ?>
                                <?php if (! empty($isCancelled)): ?>
                                    <div class="alert alert-warning border-warning-subtle rounded-3 py-2 px-3 small mb-2">
                                        <i class="fas fa-info-circle me-1"></i>Pendaftaran Anda sebelumnya dibatalkan. Klik tombol di bawah jika ingin bergabung kembali.
                                    </div>
                                <?php endif; ?>
                                <form action="<?= site_url('event/' . $event['slug'] . '/daftar') ?>" method="post"
                                      data-lp-confirm="Daftarkan akun Anda pada kegiatan &quot;<?= esc($event['title'] ?? 'Event PBJ') ?>&quot;?"
                                      data-lp-confirm-title="Konfirmasi Pendaftaran Event"
                                      data-lp-confirm-btn="<?= ($isUnlimited || $remainingSeats > 0) ? 'Ya, Daftar Sekarang' : 'Masuk Antrean Waitlist' ?>"
                                      data-lp-confirm-variant="<?= ($isUnlimited || $remainingSeats > 0) ? 'primary' : 'warning' ?>">
                                    <?= csrf_field() ?>
                                    <?php if ($isUnlimited || $remainingSeats > 0): ?>
                                        <button type="submit" class="evt-cta-main evt-cta-main--primary">
                                            <i class="fas fa-ticket-alt"></i>
                                            <span>Daftar Sekarang (Gratis)</span>
                                            <i class="fas fa-arrow-right ms-auto"></i>
                                        </button>
                                        <div class="text-xs text-slate-600 mt-1 text-center">
                                            <?= $isPast
                                                ? ($isPresensiOpen ? 'Pendaftaran &amp; presensi susulan masih dibuka' : 'Pendaftaran susulan pasca-acara masih dibuka')
                                                : 'Konfirmasi instan &amp; akses materi di Workspace' ?>
                                        </div>
                                    <?php elseif (! empty($event['waitlist_enabled'])): ?>
                                        <button type="submit" class="evt-cta-main evt-cta-main--amber">
                                            <i class="fas fa-clock"></i>
                                            <span>Daftar Antrean Waitlist</span>
                                            <i class="fas fa-arrow-right ms-auto"></i>
                                        </button>
                                    <?php else: ?>
                                        <button type="button" disabled class="btn btn-secondary w-100 py-3 radius-12 fw-bold">
                                            Kuota Peserta Telah Penuh
                                        </button>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>

                            <!-- Secondary Quick Tools -->
                            <div class="evt-focus__tools">
                                <div class="d-inline-flex align-items-center gap-2 flex-wrap">
                                    <?php
                                    $gcalDetails = $isClosedMeetingLocked
                                        ? 'Rapat kedinasan tertutup — verifikasi Kode Rapat/QR untuk rincian pembahasan.'
                                        : ($event['summary'] ?: $event['title']);
                                    $gcalLoc     = $isClosedMeetingLocked
                                        ? 'Dilindungi (Akses Terbatas)'
                                        : ($locationDisplay ?: 'Lampung');
                                    ?>
                                    <a href="https://calendar.google.com/calendar/render?action=TEMPLATE&text=<?= urlencode($event['title']) ?>&dates=<?= date('Ymd\THis', $startTime) ?>/<?= date('Ymd\THis', $endTime) ?>&ctz=Asia/Jakarta&details=<?= urlencode($gcalDetails) ?>&location=<?= urlencode($gcalLoc) ?>"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="evt-tool-link">
                                        <i class="far fa-calendar-plus text-primary"></i> Google Calendar
                                    </a>
                                    <a href="<?= route_to('public.events.ics', $event['slug']) ?>" class="evt-tool-link" title="Unduh file iCalendar (.ics)">
                                        <i class="fas fa-download text-success"></i> .ICS
                                    </a>
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <?= view('landing/components/bookmark_button', [
                                        'type'     => 'event',
                                        'id'       => (int) ($event['id'] ?? 0),
                                        'title'    => $event['title'] ?? null,
                                        'size'     => 'sm',
                                        'iconOnly' => true,
                                    ]) ?>
                                    <button type="button"
                                            class="evt-tool-link"
                                            data-bs-toggle="modal"
                                            data-bs-target="#evtShareCaptionModal"
                                            title="Generate Auto Caption &amp; Copy">
                                        <i class="fas fa-bullhorn text-primary"></i> Caption
                                    </button>
                                    <a href="https://api.whatsapp.com/send?text=<?= urlencode($event['title'] . ' ' . $shareUrl) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--wa" title="Bagikan WhatsApp" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                                    <a href="https://telegram.me/share/url?url=<?= urlencode($shareUrl) ?>&text=<?= urlencode($event['title']) ?>" target="_blank" rel="noopener noreferrer" class="evt-tool-ico evt-d-sharebtn--tg" title="Bagikan Telegram" aria-label="Telegram"><i class="fab fa-telegram-plane"></i></a>
                                    <button type="button" class="evt-tool-ico evt-d-sharebtn--copy" id="btnCopyLink" title="Salin Tautan" aria-label="Salin Tautan"><i class="fas fa-link"></i></button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- COMPACT BODY CONTENT: RUNDOWN, DESKRIPSI, PANDUAN, PEMBICARA, MANFAAT -->
        <div class="row g-3 align-items-start">
            <div class="col-lg-8">
                <article class="evt-d-card evt-d-card--modern evt-d-card--compact">
                    <?php if (! empty($isMeeting) && ($meetingAccessType ?? 'open') === 'closed' && empty($meetingUnlocked)): ?>
                        <div class="p-4 text-center rounded-3 border bg-light my-2">
                            <div class="mb-2 text-warning" style="font-size: 2rem;"><i class="fas fa-lock"></i></div>
                            <h2 class="h5 fw-bold mb-1">Informasi Rapat Tertutup</h2>
                            <p class="text-sm text-muted mb-0">
                                Rincian agenda, bahan rapat, tautan ruang pertemuan, dan susunan pembahasan dilindungi khusus peserta rapat. Silakan masukkan <strong>Kode Rapat</strong> atau pindai <strong>QR Code Rapat</strong> pada kartu akses di atas.
                            </p>
                        </div>
                    <?php else: ?>
                    <section class="mb-3">
                        <h2 class="evt-d-section-title mb-2">
                            <span class="ico"><i class="fas fa-align-left"></i></span>
                            <span><?= ! empty($isMeeting) ? 'Agenda, Tujuan &amp; Informasi Rapat' : 'Deskripsi &amp; Latar Belakang' ?></span>
                        </h2>
                        <?php if (! empty($isMeeting) && ! empty($event['meeting_purpose'])): ?>
                            <div class="p-3 rounded-3 bg-primary-subtle bg-opacity-50 border border-primary-subtle mb-3 small">
                                <strong class="d-block text-primary mb-1"><i class="fas fa-bullseye me-1"></i>Tujuan Rapat:</strong>
                                <div><?= nl2br(esc($event['meeting_purpose'])) ?></div>
                            </div>
                        <?php endif; ?>
                        <?php if (! empty($isMeeting) && (! empty($event['meeting_leader_name']) || ! empty($event['meeting_secretary_name']))): ?>
                            <div class="row g-2 mb-3 small">
                                <?php if (! empty($event['meeting_leader_name'])): ?>
                                    <div class="col-sm-6">
                                        <div class="p-2 rounded-3 border bg-light">
                                            <span class="text-muted d-block text-xs">Pimpinan Rapat</span>
                                            <strong class="text-dark"><?= esc($event['meeting_leader_name']) ?></strong>
                                            <?php if (! empty($event['meeting_leader_title'])): ?><span class="d-block text-xs text-muted"><?= esc($event['meeting_leader_title']) ?></span><?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                                <?php if (! empty($event['meeting_secretary_name'])): ?>
                                    <div class="col-sm-6">
                                        <div class="p-2 rounded-3 border bg-light">
                                            <span class="text-muted d-block text-xs">Notulis / Sekretaris Rapat</span>
                                            <strong class="text-dark"><?= esc($event['meeting_secretary_name']) ?></strong>
                                            <?php if (! empty($event['meeting_secretary_title'])): ?><span class="d-block text-xs text-muted"><?= esc($event['meeting_secretary_title']) ?></span><?php endif; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <div class="evt-d-prose">
                            <?= nl2br(esc($event['description'] ?: 'Kegiatan pembinaan, sosialisasi, dan peningkatan kompetensi pengadaan barang dan jasa di lingkungan Pemerintah Provinsi Lampung.')) ?>
                        </div>
                    </section>

                    <hr class="evt-d-divider my-3">

                    <!-- Colorful Event Timeline -->
                    <section class="mb-3">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <h2 class="evt-d-section-title mb-0">
                                <span class="ico ico--amber"><i class="far fa-clock"></i></span>
                                <span>Susunan Acara (WIB)</span>
                            </h2>
                            <span class="text-xs fw-semibold text-slate-500"><?= count($rundownItems ?? []) ?> sesi terjadwal</span>
                        </div>

                        <?php if (! empty($rundownItems)): ?>
                            <div class="evt-d-timeline evt-d-timeline--vivid evt-d-timeline--compact">
                                <?php foreach ($rundownItems as $rIdx => $item): ?>
                                    <div class="evt-d-tlitem">
                                        <div class="evt-d-tlitem__step" aria-hidden="true">
                                            <span><?= str_pad((string) ($rIdx + 1), 2, '0', STR_PAD_LEFT) ?></span>
                                        </div>
                                        <div class="evt-d-tlitem__card">
                                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                                <span class="evt-d-tlitem__time">
                                                    <i class="far fa-clock me-1"></i>
                                                    <?= esc($item['start_time']) ?><?= ! empty($item['end_time']) ? ' – ' . esc($item['end_time']) : '' ?> WIB
                                                </span>
                                                <span class="evt-d-tlitem__speaker">
                                                    <i class="far fa-user-circle me-1"></i>
                                                    <?= esc($item['speaker'] ?: 'Panitia Penyelenggara') ?>
                                                </span>
                                            </div>
                                            <h3 class="evt-d-tlitem__title"><?= esc($item['title']) ?></h3>
                                            <?php if (! empty($item['description'])): ?>
                                                <p class="evt-d-tlitem__desc mb-0"><?= nl2br(esc($item['description'])) ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="p-3 bg-light border radius-10 text-sm text-slate-500">
                                Susunan acara lengkap akan diumumkan dan diperbarui oleh panitia penyelenggara.
                            </div>
                        <?php endif; ?>
                    </section>

                    <hr class="evt-d-divider my-3">

                    <!-- Rich Participant Preparation & Terms Guide -->
                    <section>
                        <h2 class="evt-d-section-title mb-2">
                            <span class="ico ico--green"><i class="fas fa-clipboard-check"></i></span>
                            <span>Panduan &amp; Ketentuan Peserta</span>
                        </h2>
                        <div class="evt-d-checklist">
                            <div class="evt-d-checkitem">
                                <i class="fas fa-check-circle text-success"></i>
                                <div>
                                    <strong>Kelengkapan Profil Akun</strong>
                                    <span>Pastikan nama lengkap dan instansi pada profil BegawiPengadaan Anda sesuai karena digunakan otomatis pada sertifikat &amp; presensi.</span>
                                </div>
                            </div>
                            <div class="evt-d-checkitem">
                                <i class="fas fa-check-circle text-primary"></i>
                                <div>
                                    <strong>Akses Ruang Acara &amp; Materi</strong>
                                    <span>Tautan <?= $event['mode'] === 'online' ? esc($meetingPlatform['label'] ?? 'Ruang Pertemuan Daring') : 'lokasi kehadiran' ?>, unduhan bahan tayang<?= ! empty($virtualBgCount) ? ' &amp; Virtual Background (' . (int) $virtualBgCount . ' gambar)' : '' ?>, dan kode presensi terpusat di menu <?php if ($isRegistered): ?><a href="<?= site_url('workspace/peserta/event-saya/' . $event['slug']) ?>" class="fw-semibold text-primary text-decoration-underline">Event Saya</a><?php else: ?><em>Event Saya</em><?php endif; ?> Workspace.</span>
                                </div>
                            </div>
                            <div class="evt-d-checkitem">
                                <i class="fas fa-check-circle text-warning"></i>
                                <div>
                                    <strong><?= ! empty($isMeeting) ? 'Administrasi &amp; Tindak Lanjut Rapat' : 'Presensi &amp; Penerbitan Dokumen' ?></strong>
                                    <span>
                                        <?php if (! empty($isMeeting)): ?>
                                            Kegiatan rapat kedinasan terintegrasi dengan Daftar Hadir resmi berurutan, Notulen Rapat, Berita Acara, serta Matriks Tindak Lanjut (RTL) di Workspace peserta tanpa penerbitan sertifikat.
                                        <?php else: ?>
                                            <?= ! empty($event['certificate_enabled']) ? 'Peserta yang tercatat hadir memenuhi syarat akan memperoleh E-Sertifikat QR TTE yang dapat diverifikasi publik.' : 'Bukti keikutsertaan resmi tercatat langsung dalam riwayat partisipasi akun Anda.' ?>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </section>
                    <?php endif; ?>
                </article>
            </div>

            <!-- RIGHT COMPACT COLUMN: MANFAAT, PEMBICARA, HELPDESK -->
            <div class="col-lg-4">
                <div class="evt-sideblock evt-sideblock--emerald evt-sideblock--compact mb-3">
                    <h2 class="evt-d-section-title mb-2">
                        <span class="ico ico--green"><i class="fas fa-gift"></i></span>
                        <span>Fasilitas Peserta</span>
                    </h2>
                    <div class="d-grid gap-2">
                        <div class="evt-d-benefit evt-d-benefit--compact">
                            <span class="evt-d-benefit__ico evt-d-benefit__ico--green">
                                <i class="fas <?= ! empty($isMeeting) ? 'fa-file-signature' : (! empty($event['certificate_enabled']) ? 'fa-certificate' : 'fa-file-alt') ?>"></i>
                            </span>
                            <div>
                                <?php $jpCount = (int) ($assessmentConfig['jp'] ?? 4); ?>
                                <strong class="evt-d-benefit__title"><?= ! empty($isMeeting) ? 'Notulen &amp; Arsip Hasil Rapat' : (! empty($event['certificate_enabled']) ? "E-Sertifikat Resmi ({$jpCount} JP)" : 'Surat Keikutsertaan') ?></strong>
                                <span class="evt-d-benefit__sub"><?= ! empty($isMeeting) ? 'Daftar hadir, notulen, polling &amp; RTL terpadu' : (! empty($event['certificate_enabled']) ? 'Terverifikasi digital TTE resmi' : 'Bukti partisipasi acara resmi') ?></span>
                            </div>
                        </div>
                        <div class="evt-d-benefit evt-d-benefit--compact">
                            <span class="evt-d-benefit__ico evt-d-benefit__ico--blue"><i class="fas fa-book-open"></i></span>
                            <div>
                                <?php
                                $matCount = (int) ($materialsCount ?? 0);
                                $vbgCount = (int) ($virtualBgCount ?? 0);
                                $hasPre   = ! empty($assessmentConfig['pre_test']['enabled']);
                                $hasPost  = ! empty($assessmentConfig['post_test']['enabled']);
                                if ($isClosedMeetingLocked) {
                                    $matSub = 'Dilindungi — terbuka di Workspace setelah kode/QR terverifikasi';
                                } else {
                                    $matSub = $matCount > 0 ? "{$matCount} file bahan" . ($vbgCount > 0 ? " (termasuk {$vbgCount} Virtual Background)" : '') . ' di Workspace' : 'Unduhan modul materi di Workspace';
                                    if ($hasPre || $hasPost) {
                                        $evalParts = array_filter([$hasPre ? 'Pre-Test' : null, $hasPost ? 'Post-Test' : null]);
                                        $matSub   .= ' · Evaluasi ' . implode(' & ', $evalParts);
                                    }
                                }
                                ?>
                                <strong class="evt-d-benefit__title">Materi &amp; Bahan Tayang</strong>
                                <span class="evt-d-benefit__sub"><?= esc($matSub) ?></span>
                            </div>
                        </div>
                        <div class="evt-d-benefit evt-d-benefit--compact">
                            <span class="evt-d-benefit__ico evt-d-benefit__ico--amber"><i class="fas fa-comments"></i></span>
                            <div>
                                <strong class="evt-d-benefit__title">Diskusi &amp; Konsultasi PBJ</strong>
                                <span class="evt-d-benefit__sub">Tanya jawab langsung bersama ahli</span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="evt-sideblock evt-sideblock--amber evt-sideblock--compact mb-3">
                    <h2 class="evt-d-section-title mb-2">
                        <span class="ico ico--amber"><i class="fas fa-chalkboard-teacher"></i></span>
                        <span>Narasumber</span>
                    </h2>
                    <div class="d-grid gap-2">
                        <?php if ($isClosedMeetingLocked): ?>
                            <div class="evt-d-speaker evt-d-speaker--compact">
                                <div class="evt-d-speaker__avatar evt-d-speaker__avatar--navy"><i class="fas fa-lock small"></i></div>
                                <div class="min-w-0">
                                    <div class="evt-d-speaker__name text-truncate"><?= esc(! empty($event['organizer_name']) ? $event['organizer_name'] : 'Penyelenggara Rapat Kedinasan') ?></div>
                                    <div class="evt-d-speaker__role">Daftar pemateri dibuka setelah kode/QR terverifikasi</div>
                                </div>
                            </div>
                        <?php elseif (! empty($uniqueSpeakers)): ?>
                            <?php foreach (array_slice($uniqueSpeakers, 0, 4) as $spName): ?>
                                <div class="evt-d-speaker evt-d-speaker--compact">
                                    <div class="evt-d-speaker__avatar"><?= esc($getInitials($spName)) ?></div>
                                    <div class="min-w-0">
                                        <div class="evt-d-speaker__name text-truncate"><?= esc($spName) ?></div>
                                        <div class="evt-d-speaker__role">Narasumber / Fasilitator</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="evt-d-speaker evt-d-speaker--compact">
                                <div class="evt-d-speaker__avatar evt-d-speaker__avatar--navy"><?= esc($getInitials((string) $event['creator_name'])) ?></div>
                                <div class="min-w-0">
                                    <div class="evt-d-speaker__name text-truncate">Instruktur PBJ Terakreditasi</div>
                                    <div class="evt-d-speaker__role">UKPBJ Provinsi Lampung</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="evt-d-orgcard evt-d-orgcard--compact">
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="evt-d-orgcard__ico"><i class="fas fa-headset"></i></span>
                        <div>
                            <div class="evt-d-orgcard__sub">Bantuan &amp; Layanan</div>
                            <div class="evt-d-orgcard__name">Helpdesk Biro PBJ Lampung</div>
                        </div>
                    </div>
                    <?php
                    $cEmail = trim((string) ($contactEmail ?? 'biropbj@lampungprov.go.id')) ?: 'biropbj@lampungprov.go.id';
                    $cPhone = trim((string) ($contactPhone ?? '+62 851-1777-9783')) ?: '+62 851-1777-9783';
                    $waDigits = preg_replace('/[^0-9]/', '', $cPhone);
                    if (str_starts_with($waDigits, '0')) {
                        $waDigits = '62' . substr($waDigits, 1);
                    }
                    ?>
                    <div class="text-xs text-slate-600 mb-2">
                        <div>
                            <i class="far fa-envelope me-1 text-primary"></i>
                            <a href="mailto:<?= esc($cEmail, 'attr') ?>" class="text-slate-600 text-decoration-none"><?= esc($cEmail) ?></a>
                        </div>
                        <div>
                            <i class="fas fa-phone-alt me-1 text-success"></i>
                            <a href="<?= $waDigits !== '' ? 'https://wa.me/' . esc($waDigits, 'attr') : '#' ?>" target="_blank" rel="noopener noreferrer" class="text-slate-600 text-decoration-none"><?= esc($cPhone) ?></a>
                        </div>
                    </div>
                    <div class="d-grid gap-2">
                        <a href="<?= site_url('verifikasi-sertifikat') ?>" class="btn btn-sm btn-outline-secondary radius-8 fw-bold">
                            <i class="fas fa-certificate text-warning me-1"></i> Verifikasi E-Sertifikat
                        </a>
                        <a href="<?= site_url('kontak') ?>" class="btn btn-sm btn-outline-primary radius-8 fw-bold">
                            Hubungi Panitia &amp; PPID
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Visual Related Events Grid -->
        <?php if (! empty($relatedEvents)): ?>
            <div class="evt-d-related mt-4">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h2 class="evt-d-section-title mb-0">
                        <span class="ico"><i class="far fa-calendar-check"></i></span>
                        <span>Agenda PBJ Lainnya</span>
                    </h2>
                    <a href="<?= site_url('event') ?>" class="text-xs fw-bold text-primary text-decoration-none">
                        Lihat Semua <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="row g-3 evt-related-mob-scroll">
                    <?php foreach ($relatedEvents as $rel):
                        $relTs  = ! empty($rel['start_at']) ? strtotime((string) $rel['start_at']) : time();
                        $relDay = date('d', $relTs);
                        $relMon = $idShortMonths[(int) date('n', $relTs)] ?? date('M', $relTs);
                    ?>
                        <div class="col-md-4">
                            <a href="<?= site_url('event/' . $rel['slug']) ?>" class="evt-d-relposter">
                                <div class="evt-d-relposter__media">
                                    <?php if (! empty($rel['cover_url'])): ?>
                                        <img src="<?= esc($rel['cover_url']) ?>" alt="<?= esc($rel['title']) ?>" loading="lazy" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                        <div class="evt-d-relposter__ph" style="display: none;">
                                            <i class="far fa-calendar-check"></i>
                                            <span><?= esc($rel['type_label'] ?? ucfirst((string) $rel['type'])) ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="evt-d-relposter__ph">
                                            <i class="far fa-calendar-check"></i>
                                            <span><?= esc($rel['type_label'] ?? ucfirst((string) $rel['type'])) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <span class="evt-d-relposter__date"><?= esc($relDay . ' ' . $relMon) ?></span>
                                </div>
                                <div class="evt-d-relposter__body">
                                    <div class="evt-d-relposter__type">
                                        <span><?= esc($rel['type_label'] ?? ucfirst((string) $rel['type'])) ?> &middot; <?= esc(ucfirst((string) ($rel['mode'] ?? 'online'))) ?></span>
                                        <?php if (! empty($rel['certificate_enabled'])): ?>
                                            <span class="text-success" title="Tersedia E-Sertifikat"><i class="fas fa-certificate"></i></span>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="evt-d-relposter__title"><?= esc($rel['title']) ?></h3>
                                    <div class="evt-d-relposter__foot">
                                        <span><i class="far fa-calendar-alt me-1"></i><?= esc($rel['start_date'] ?? '') ?></span>
                                        <span class="cta">Detail <i class="fas fa-arrow-right ms-1"></i></span>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

    </div>
</section>

<?= view('landing/components/_event_share_caption_modal', [
    'modalId'         => 'evtShareCaptionModal',
    'event'           => $isClosedMeetingLocked ? array_merge($event, ['location' => '', 'summary' => '']) : $event,
    'shareUrl'        => $shareUrl ?? site_url('event/' . ($event['slug'] ?? '')),
    'meetingPlatform' => $isClosedMeetingLocked ? ['label' => 'Platform Daring Terbatas', 'noun' => 'Ruang Pertemuan Terbatas'] : ($meetingPlatform ?? null),
]) ?>

<?php if (! empty($isMeeting)):
    $uProf = $meetingInvMatch['user_profile'] ?? [];
?>
<div class="modal fade" id="modalUninvitedMeetingEntry" tabindex="-1" aria-labelledby="modalUninvitedMeetingLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="<?= site_url('event/' . $event['slug'] . '/masuk') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="uninvited_submit" value="1">
                <?php if (! empty($activeQrToken)): ?>
                    <input type="hidden" name="qr_token" value="<?= esc((string) $activeQrToken, 'attr') ?>">
                <?php endif; ?>
                <div class="modal-header border-0 pb-1">
                    <div>
                        <span class="badge bg-info-subtle text-primary mb-1"><i class="fas fa-user-check me-1"></i>Verifikasi Peserta Tambahan</span>
                        <h5 class="modal-title fw-bold mb-0" id="modalUninvitedMeetingLabel">Lengkapi Keterangan Keikutsertaan Rapat</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-2">
                    <?php if (! empty($uninvitedModalErr)): ?>
                        <div class="alert alert-danger py-2 px-3 small rounded-3 mb-2">
                            <i class="fas fa-exclamation-triangle me-1"></i><?= esc($uninvitedModalErr) ?>
                        </div>
                    <?php endif; ?>
                    <p class="small text-muted mb-3">
                        Akun Anda belum tercantum di daftar undangan. Silakan lengkapi data tambahan di bawah ini agar status kepesertaan tercatat akuntabel dan Anda langsung masuk ke ruang rapat.
                    </p>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Status Kehadiran</label>
                        <?php $oldRepType = (string) old('representation_type', 'representative'); ?>
                        <select name="representation_type" class="form-select" style="min-height: 44px;" required>
                            <option value="representative" <?= $oldRepType === 'representative' ? 'selected' : '' ?>>Mewakili Pejabat / Perwakilan OPD Diundang</option>
                            <option value="additional" <?= $oldRepType === 'additional' ? 'selected' : '' ?>>Peserta Tambahan / Pendamping di Luar Daftar Undangan</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Instansi / OPD</label>
                            <input type="text" name="attendance_institution" class="form-control" style="min-height: 44px; font-size: 16px;" value="<?= esc((string) old('attendance_institution', $uProf['institution'] ?? ''), 'attr') ?>" placeholder="Nama Perangkat Daerah / Instansi" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small">Jabatan</label>
                            <input type="text" name="attendance_position" class="form-control" style="min-height: 44px; font-size: 16px;" value="<?= esc((string) old('attendance_position', $uProf['position'] ?? ''), 'attr') ?>" placeholder="Jabatan / Peran Rapat" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold small">Alasan Keikutsertaan <span class="text-danger">*</span></label>
                        <textarea name="participation_reason" class="form-control" style="font-size: 16px;" rows="2" placeholder="Contoh: Ditugaskan mewakili Kepala Bagian / mendampingi tim teknis pembahasan..." required><?= esc((string) old('participation_reason', '')) ?></textarea>
                    </div>
                    <div class="mb-0">
                        <label class="form-label fw-semibold small">Keterangan Tambahan (Opsional)</label>
                        <input type="text" name="participant_note" class="form-control" style="min-height: 44px; font-size: 16px;" value="<?= esc((string) old('participant_note', ''), 'attr') ?>" placeholder="Nomor surat tugas atau catatan singkat lainnya...">
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 fw-semibold" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-3 fw-bold px-4" style="min-height:44px;">
                        <i class="fas fa-check-circle me-1"></i> Simpan &amp; Masuk Rapat
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php if (! empty($allowExternalGuest) && ($event['visibility'] ?? 'public') !== 'internal'): ?>
<div class="modal fade" id="modalGuestMeetingEntry" tabindex="-1" aria-labelledby="modalGuestMeetingLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <div class="modal-content border-0 shadow-lg rounded-4">
            <form action="<?= site_url('event/' . $event['slug'] . '/masuk') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="guest_checkin_submit" value="1">
                <?php if (! empty($activeQrToken)): ?>
                    <input type="hidden" name="qr_token" value="<?= esc((string) $activeQrToken, 'attr') ?>">
                <?php endif; ?>
                <div class="modal-header border-0 pb-1">
                    <div>
                        <span class="badge bg-info-subtle text-primary mb-1"><i class="fas fa-user-tag me-1"></i>Self-Check-In Tamu Eksternal</span>
                        <h5 class="modal-title fw-bold mb-0" id="modalGuestMeetingLabel">Presensi Rapat (Non-Akun BEGAWI)</h5>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body pt-2">
                    <?php if (! empty($guestModalErr)): ?>
                        <div class="alert alert-danger py-2 px-3 small rounded-3 mb-2">
                            <i class="fas fa-exclamation-triangle me-1"></i><?= esc($guestModalErr) ?>
                        </div>
                    <?php endif; ?>
                    <p class="small text-muted mb-3">
                        Lengkapi identitas Anda untuk tercatat langsung di <strong>Daftar Hadir Resmi Rapat</strong> tanpa perlu mendaftar akun BEGAWI.
                    </p>
                    <div class="row g-2 mb-2">
                        <div class="col-12">
                            <label class="form-label fw-semibold small mb-1">Nama Lengkap &amp; Gelar <span class="text-danger">*</span></label>
                            <input type="text" name="guest_name" class="form-control" style="min-height: 44px; font-size: 16px;" value="<?= esc((string) old('guest_name', ''), 'attr') ?>" placeholder="Misal: Ir. Ahmad Wijaya, MT" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small mb-1">Instansi / OPD / Lembaga <span class="text-danger">*</span></label>
                            <input type="text" name="attendance_institution" class="form-control" style="min-height: 44px; font-size: 16px;" value="<?= esc((string) old('attendance_institution', ''), 'attr') ?>" placeholder="Instansi asal" required>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-semibold small mb-1">Jabatan / Peran</label>
                            <input type="text" name="attendance_position" class="form-control" style="min-height: 44px; font-size: 16px;" value="<?= esc((string) old('attendance_position', ''), 'attr') ?>" placeholder="Jabatan / Narasumber / Tamu">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold small mb-1">NIP / NIK (Opsional)</label>
                            <input type="text" name="guest_identifier" class="form-control" style="min-height: 44px; font-size: 16px;" value="<?= esc((string) old('guest_identifier', ''), 'attr') ?>" placeholder="NIP/Identitas">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold small mb-1">No. HP / WA</label>
                            <input type="text" name="guest_phone" class="form-control" style="min-height: 44px; font-size: 16px;" value="<?= esc((string) old('guest_phone', ''), 'attr') ?>" placeholder="0812...">
                        </div>
                        <div class="col-sm-4">
                            <label class="form-label fw-semibold small mb-1">Email (Opsional)</label>
                            <input type="email" name="guest_email" class="form-control" style="min-height: 44px; font-size: 16px;" value="<?= esc((string) old('guest_email', ''), 'attr') ?>" placeholder="email@instansi">
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold small mb-1">Keterangan / Alasan Kehadiran</label>
                            <input type="text" name="participation_reason" class="form-control" style="min-height: 44px; font-size: 16px;" value="<?= esc((string) old('participation_reason', ''), 'attr') ?>" placeholder="Undangan Eksternal / Narasumber / Mewakili Pimpinan">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 justify-content-between flex-wrap gap-2">
                    <a href="<?= site_url('event/' . $event['slug'] . '/masuk' . (! empty($activeQrToken) ? '?token=' . urlencode((string) $activeQrToken) : '')) ?>" class="btn btn-sm btn-outline-secondary rounded-3">
                        <i class="fas fa-sign-in-alt me-1"></i>Sudah Punya Akun? Login
                    </a>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light rounded-3 fw-semibold" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-3 fw-bold px-3" style="min-height:44px;">
                            <i class="fas fa-check-circle me-1"></i> Catat Kehadiran
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>
<?php if (! empty($needsUninvitedModal)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('modalUninvitedMeetingEntry');
    if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }
});
</script>
<?php elseif (! empty($guestCheckinReady) || ! empty($guestModalErr)): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var gModalEl = document.getElementById('modalGuestMeetingEntry');
    if (gModalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
        bootstrap.Modal.getOrCreateInstance(gModalEl).show();
    }
});
</script>
<?php endif; ?>
<?php endif; ?>

<!-- Dynamic Slot-5 Action for Unified 6-Slot Mobile Bottom Bar -->
<?php
if (! empty($isEventCancelled) || ($event['status'] ?? '') === 'cancelled') {
    $evtLoggedIn = session()->get('isLoggedIn') === true && (int) session()->get('user_id') > 0;
    $GLOBALS['bp_mob_slot5'] = $evtLoggedIn
        ? ['label' => 'Event Saya', 'icon' => 'fas fa-folder-open', 'url' => site_url('workspace/peserta/event-saya')]
        : ['label' => 'Katalog',    'icon' => 'fas fa-calendar-alt', 'url' => site_url('event')];
} elseif ($isRegistered) {
    $isSlot5PresensiPending = empty($isMeeting) && (! empty($isPresensiOpen) && (empty($userAttendance) || ($userAttendance['status'] ?? '') !== 'present'));
    $GLOBALS['bp_mob_slot5'] = [
        'label'   => ! empty($isMeeting) ? 'Ruang Rapat' : ($isSlot5PresensiPending ? 'Isi Presensi' : 'Masuk Ruang'),
        'icon'    => $isSlot5PresensiPending ? 'fas fa-qrcode' : 'fas fa-rocket',
        'url'     => site_url('workspace/peserta/event-saya/' . $event['slug']),
        'variant' => $isSlot5PresensiPending ? 'cta' : 'success',
    ];
} elseif (! empty($isWaitlisted)) {
    $GLOBALS['bp_mob_slot5'] = [
        'label'   => 'Waitlist',
        'icon'    => 'fas fa-hourglass-half',
        'url'     => site_url('workspace/peserta/event-saya/' . $event['slug']),
        'variant' => 'amber',
    ];
} elseif (! empty($isRejected)) {
    $GLOBALS['bp_mob_slot5'] = [
        'type'          => 'popup',
        'label'         => 'Ditolak',
        'icon'          => 'fas fa-times-circle',
        'popup_title'   => 'Pendaftaran Tidak Disetujui',
        'popup_message' => 'Kepesertaan Anda sebelumnya pada kegiatan ini belum disetujui oleh panitia/penyelenggara.',
    ];
} elseif (! empty($isMeeting)) {
    $evtSlot5LoggedIn = session()->get('isLoggedIn') === true && (int) session()->get('user_id') > 0;
    $isSlot5Matched   = ! empty($meetingInvMatch['matched']);
    if (($meetingAccessType ?? 'open') === 'closed' && empty($meetingUnlocked)) {
        $GLOBALS['bp_mob_slot5'] = ['label' => 'Kode Rapat', 'icon' => 'fas fa-key', 'url' => '#evt-registration-box', 'variant' => 'cta'];
    } elseif (! $evtSlot5LoggedIn) {
        $GLOBALS['bp_mob_slot5'] = ['label' => 'Masuk Rapat', 'icon' => 'fas fa-sign-in-alt', 'url' => site_url('event/' . $event['slug'] . '/masuk'), 'variant' => 'cta'];
    } elseif (! $isSlot5Matched && ! empty($meetingInviteCount)) {
        $GLOBALS['bp_mob_slot5'] = ['label' => 'Isi Alasan', 'icon' => 'fas fa-clipboard-list', 'url' => '#evt-registration-box', 'variant' => 'cta'];
    } else {
        $GLOBALS['bp_mob_slot5'] = ['label' => 'Masuk Rapat', 'icon' => 'fas fa-door-open', 'url' => '#evt-registration-box', 'variant' => 'cta'];
    }
} elseif (($isPast && ! empty($isSelfPacedOpen)) || ($isRegOpen && ($isUnlimited || $remainingSeats > 0))) {
    $evtSlot5LoggedIn = session()->get('isLoggedIn') === true && (int) session()->get('user_id') > 0;
    if ($evtSlot5LoggedIn) {
        $GLOBALS['bp_mob_slot5'] = [
            'type'    => 'form',
            'action'  => site_url('event/' . $event['slug'] . '/daftar'),
            'label'   => 'Daftar Event',
            'icon'    => 'fas fa-ticket-alt',
            'variant' => 'cta',
            'confirm' => 'Konfirmasi Pendaftaran|Yakin ingin mendaftar pada kegiatan "' . ($event['title'] ?? 'Event PBJ') . '"?',
        ];
    } else {
        $GLOBALS['bp_mob_slot5'] = [
            'label'   => 'Daftar / Masuk',
            'icon'    => 'fas fa-sign-in-alt',
            'url'     => site_url('event/' . $event['slug'] . '/masuk'),
            'variant' => 'cta',
        ];
    }
} elseif ($isRegOpen && ! empty($event['waitlist_enabled'])) {
    $GLOBALS['bp_mob_slot5'] = [
        'type'    => 'form',
        'action'  => site_url('event/' . $event['slug'] . '/daftar'),
        'label'   => 'Waitlist',
        'icon'    => 'fas fa-clock',
        'variant' => 'amber',
        'confirm' => 'Masuk Daftar Tunggu?|Kuota utama sedang penuh. Ajukan pendaftaran ke daftar tunggu (Waitlist)?',
    ];
} elseif (! $isUnlimited && $remainingSeats <= 0 && empty($event['waitlist_enabled'])) {
    $GLOBALS['bp_mob_slot5'] = [
        'type'          => 'popup',
        'label'         => 'Penuh',
        'icon'          => 'fas fa-ban',
        'popup_title'   => 'Kuota Peserta Penuh',
        'popup_message' => 'Mohon maaf, seluruh kuota peserta kegiatan ini telah terisi dan daftar tunggu tidak dibuka.',
    ];
} else {
    $evtLoggedIn = session()->get('isLoggedIn') === true && (int) session()->get('user_id') > 0;
    $GLOBALS['bp_mob_slot5'] = $evtLoggedIn
        ? ['label' => 'Event Saya', 'icon' => 'fas fa-folder-open', 'url' => site_url('workspace/peserta/event-saya')]
        : ['label' => 'Login',      'icon' => 'fas fa-sign-in-alt', 'url' => route_to('dashboard.auth.login'), 'variant' => 'cta'];
}
?>

<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script>
    document.body.classList.add('has-evt-bottombar');

    document.addEventListener('DOMContentLoaded', function() {
        var btnCopy = document.getElementById('btnCopyLink');
        var btnMobShare = document.getElementById('btnMobShareEvent');
        var shareUrl = <?= json_encode($shareUrl ?? current_url(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        var shareTitle = <?= json_encode($event['title'] ?? 'Event BegawiPengadaan', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        if (btnCopy) {
            btnCopy.addEventListener('click', function() {
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(shareUrl).then(showToast).catch(function() { fallbackCopy(shareUrl); });
                } else {
                    fallbackCopy(shareUrl);
                }
            });
        }

        if (btnMobShare) {
            btnMobShare.addEventListener('click', function() {
                var capModal = document.getElementById('evtShareCaptionModal');
                if (capModal && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                    bootstrap.Modal.getOrCreateInstance(capModal).show();
                } else if (navigator.share) {
                    navigator.share({ title: shareTitle, url: shareUrl }).catch(function() {});
                } else if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(shareUrl).then(showToast).catch(function() { fallbackCopy(shareUrl); });
                } else {
                    fallbackCopy(shareUrl);
                }
            });
        }

        function showToast() {
            if (typeof window.lpShowToast === 'function') {
                window.lpShowToast('Tautan acara berhasil disalin ke papan klip!', 'success');
            }
        }

        function fallbackCopy(text) {
            var tempInput = document.createElement('input');
            tempInput.value = text;
            document.body.appendChild(tempInput);
            tempInput.select();
            try {
                document.execCommand('copy');
                showToast();
            } catch (err) {}
            document.body.removeChild(tempInput);
        }

        var timerContainer = document.getElementById('countdownTimer');
        if (timerContainer) {
            var targetSec = parseInt(timerContainer.getAttribute('data-target'), 10) * 1000;
            var elDays = document.getElementById('cdDays');
            var elHours = document.getElementById('cdHours');
            var elMinutes = document.getElementById('cdMinutes');
            var elSeconds = document.getElementById('cdSeconds');
            var cdInterval = null;

            function updateCountdown() {
                var diff = targetSec - Date.now();
                if (diff <= 0) {
                    if (elDays) elDays.innerText = '00';
                    if (elHours) elHours.innerText = '00';
                    if (elMinutes) elMinutes.innerText = '00';
                    if (elSeconds) elSeconds.innerText = '00';
                    if (cdInterval) {
                        clearInterval(cdInterval);
                        cdInterval = null;
                    }
                    return;
                }
                var days = Math.floor(diff / 86400000);
                var hours = Math.floor((diff % 86400000) / 3600000);
                var minutes = Math.floor((diff % 3600000) / 60000);
                var seconds = Math.floor((diff % 60000) / 1000);

                if (elDays) elDays.innerText = String(days).padStart(2, '0');
                if (elHours) elHours.innerText = String(hours).padStart(2, '0');
                if (elMinutes) elMinutes.innerText = String(minutes).padStart(2, '0');
                if (elSeconds) elSeconds.innerText = String(seconds).padStart(2, '0');
            }

            updateCountdown();
            cdInterval = setInterval(updateCountdown, 1000);
        }
    });
</script>
<?= $this->endSection() ?>
