<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$now              = time();
$evRoutePrefix    = str_starts_with(ltrim(uri_string(), '/'), 'workspace/trainer') ? 'workspace.trainer' : 'workspace.participant';
$materials        = $materials ?? [];
$assessmentConfig = $assessmentConfig ?? [];
$registration     = $registration ?? [];
$regStatusRaw     = strtolower((string) ($registration['status'] ?? 'registered'));
if (! isset($isRegistrationApproved)) {
    $isRegistrationApproved = in_array($regStatusRaw, ['registered', 'confirmed', 'attended', 'present', 'completed', 'promoted'], true);
} else {
    $isRegistrationApproved = (bool) $isRegistrationApproved;
}

$preTest           = $assessmentConfig['pre_test'] ?? [];
$postTest          = $assessmentConfig['post_test'] ?? [];
$preTestAttempt    = $preTestAttempt ?? null;
$postTestAttempt   = $postTestAttempt ?? null;
$selfPacedProgress = $selfPacedProgress ?? [];
$rundownItems      = $rundownItems ?? [];
$meetingPlatform   = $meetingPlatform ?? \App\Services\EventAssessmentService::resolveMeetingPlatformMeta($assessmentConfig, $event['meeting_url'] ?? null);
$locationDisplay   = ! empty($event['location']) ? (string) $event['location'] : (($event['mode'] ?? 'online') === 'online' ? ($meetingPlatform['noun'] ?? 'Daring / Platform Online') : 'Pemerintah Provinsi Lampung');
$docMaterials      = array_values(array_filter($materials, static fn($m): bool => ($m['category'] ?? '') !== 'virtual_background'));
$virtualBgItems    = array_values(array_filter($materials, static fn($m): bool => ($m['category'] ?? '') === 'virtual_background'));

$hasMaterials  = ! empty($materials);
$hasPreTest    = (! empty($preTest['enabled']) && ! empty($preTest['questions']));
$hasPostTest   = (! empty($postTest['enabled']) && ! empty($postTest['questions']));
$preAttempted  = (! empty($preTestAttempt));
$prePassed     = ($preAttempted && ! empty($preTestAttempt['is_passed']));
$postAttempted = (! empty($postTestAttempt));
$postPassed    = ($postAttempted && ! empty($postTestAttempt['is_passed']));

$fmtEvShortId = static function (?string $dt, bool $withTime = false): string {
    if (empty($dt) || ($ts = strtotime($dt)) === false) {
        return '-';
    }
    $mSh = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
    $base = date('d', $ts) . ' ' . ($mSh[(int) date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
    return $withTime ? ($base . ', ' . date('H:i', $ts)) : $base;
};
$startTs = ! empty($event['start_at']) ? strtotime($event['start_at']) : $now;
$endTs   = ! empty($event['end_at']) ? strtotime($event['end_at']) : ($startTs + 3600);
$regDate = ! empty($registration['registered_at']) ? $fmtEvShortId((string) $registration['registered_at'], true) : '-';

$modeLabel = match ($event['mode'] ?? 'online') {
    'offline' => 'Tatap Muka',
    'hybrid'  => 'Hybrid',
    default   => 'Online',
};

$eventStatusText = match ($eventState ?? 'upcoming') {
    'cancelled' => 'Dibatalkan Panitia',
    'finished'  => 'Selesai',
    'ongoing'   => 'Berlangsung',
    default     => 'Terjadwal',
};

$isMeeting        = ! empty($isMeeting);
$meetingPolls     = $meetingPolls ?? [];
$meetingMinutes   = $meetingMinutes ?? [];
$meetingDocs      = $meetingDocs ?? [];
$meetingRtlItems  = $meetingRtlItems ?? [];
$userOpdId        = (int) ($userOpdId ?? 0);
$hasCert          = ! $isMeeting && ((! empty($certificate) && ($certificate['status'] ?? '') === 'issued') || ! empty($selfPacedProgress['has_certificate']));
$isCertEnabled    = ! $isMeeting && (bool) ($event['certificate_enabled'] ?? false);
$isSelfPaced      = ! $isMeeting && ! empty($selfPacedProgress['is_self_paced_enabled']);
$hasRecording     = ! empty($selfPacedProgress['recording_embed_url']) || ! empty($selfPacedProgress['recording_url']);

$evStatusLower  = strtolower((string) ($event['status'] ?? ''));
$regOpenTs      = ! empty($event['registration_open_at']) ? strtotime((string) $event['registration_open_at']) : null;
$regCloseTs     = ! empty($event['registration_close_at']) ? strtotime((string) $event['registration_close_at']) : null;
$isRegWinOpen   = ! in_array($evStatusLower, ['cancelled', 'draft', 'archived'], true)
    && (
        $isSelfPaced
        || (
            ($regOpenTs === null || $now >= $regOpenTs)
            && ($regCloseTs === null || $now <= $regCloseTs)
            && ! ($evStatusLower === 'coming_soon' && $regOpenTs === null)
            && ! ($evStatusLower === 'finished' && $regCloseTs === null)
        )
    );

// Choose smartest initial tab so participant immediately sees actionable content
$reqTab     = trim((string) (service('request')->getGet('tab') ?? ''));
$defaultTab = 'info';
if ($isMeeting && in_array($reqTab, ['materials', 'polling', 'hasil', 'info'], true)) {
    $defaultTab = $reqTab;
} elseif (! $isMeeting && in_array($reqTab, ['materials', 'assessments', 'info'], true)) {
    $defaultTab = $reqTab;
} elseif ($isMeeting) {
    $hasOpenPoll = count(array_filter($meetingPolls, static fn($p) => ($p['status'] ?? '') === 'open')) > 0;
    $defaultTab  = $hasOpenPoll ? 'polling' : ($hasMaterials ? 'materials' : 'info');
} elseif ($isRegistrationApproved && $hasPostTest && ! $postPassed && ! $hasCert && (! empty($hasAttended) || ($isSelfPaced && ! $hasMaterials && ! $hasRecording))) {
    $defaultTab = 'assessments';
} elseif ($hasMaterials || $hasRecording || $isSelfPaced) {
    $defaultTab = 'materials';
} elseif ($hasPreTest || $hasPostTest) {
    $defaultTab = 'assessments';
}
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero Banner (Badge-Free Title) -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($event['title'] ?? 'Detail Event') ?></h1>
                <p class="wsp-hero__desc wsp-hero__desc--unclamped">
                    <?php $isHeroClosedBlocked = ! empty($isMeeting) && (($event['meeting_access_type'] ?? 'open') === 'closed') && ! $isRegistrationApproved; ?>
                    <span><?= esc($fmtEvShortId(date('Y-m-d', $startTs))) ?>, <?= esc(date('H:i', $startTs)) ?>&ndash;<?= esc(date('H:i', $endTs)) ?> WIB</span>
                    &middot;
                    <span><?= esc($modeLabel) ?></span>
                    <?php if ($isHeroClosedBlocked): ?>
                        (Lokasi Dilindungi &bull; Rapat Tertutup)
                    <?php elseif (! empty($event['location'])): ?>
                        (<?= esc($event['location']) ?>)
                    <?php endif; ?>
                    &middot;
                    <strong class="text-white"><?= esc($eventStatusText) ?></strong>
                    &middot;
                    <span><?= $isRegistrationApproved ? 'Pendaftaran Disetujui' : ($regStatusRaw === 'cancelled' ? 'Dibatalkan' : ($regStatusRaw === 'rejected' ? 'Tidak Disetujui' : ($regStatusRaw === 'no_show' ? 'Tidak Hadir' : 'Menunggu Approval'))) ?></span>
                </p>
                <?php if (($eventState ?? '') === 'upcoming' && $startTs > $now): ?>
                    <div class="mt-2 d-inline-flex align-items-center gap-2 px-3 py-1 rounded-pill bg-white bg-opacity-10 border border-white border-opacity-25 small text-white"
                         id="wsEvRoomCountdown" data-target-ts="<?= $startTs ?>">
                        <iconify-icon icon="solar:hourglass-bold-duotone" class="text-warning"></iconify-icon>
                        <span>Mulai dalam: <strong id="wsEvRoomCountdownVal" class="font-monospace">--:--:--</strong></span>
                    </div>
                <?php endif; ?>
            </div>
            <div class="wsp-hero__aside">
                <?php
                $isTrainerHero = str_starts_with(ltrim(uri_string(), '/'), 'workspace/trainer');
                $backEventsRoute = $isTrainerHero ? 'workspace.trainer.events' : 'workspace.participant.events';
                $agendaPrintRoute = $isTrainerHero ? 'workspace.trainer.event.agenda.print' : 'workspace.participant.event.agenda.print';
                ?>
                <a href="<?= route_to($backEventsRoute) ?>" class="wsp-hero__btn wsp-hero__btn--ghost">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Event Saya</span>
                </a>
                <?php if ($isRegistrationApproved && ($eventState ?? '') !== 'cancelled'): ?>
                    <a href="<?= route_to($agendaPrintRoute, $event['slug'] ?: $event['id']) ?>" target="_blank" class="wsp-hero__btn wsp-hero__btn--ghost" title="Cetak Agenda & Susunan Acara (Format A4 Portrait)">
                        <iconify-icon icon="solar:printer-bold-duotone"></iconify-icon>
                        <span>Cetak Agenda A4</span>
                    </a>
                <?php endif; ?>
                <?php if (! empty($event['slug']) && ($eventState ?? '') !== 'cancelled'): ?>
                    <a href="<?= route_to('public.events.ics', $event['slug']) ?>" class="wsp-hero__btn wsp-hero__btn--ghost" title="Simpan jadwal ke aplikasi kalender (.ics)">
                        <iconify-icon icon="solar:calendar-add-bold-duotone"></iconify-icon>
                        <span>.ICS Kalender</span>
                    </a>
                <?php endif; ?>
                <a href="<?= site_url('event') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:compass-bold-duotone"></iconify-icon>
                    <span>Katalog Event</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Compact 5-Stage Horizontal Journey Bar -->
    <?php
    $isStep1Active = ! in_array($regStatusRaw, ['cancelled', 'rejected', 'no_show'], true);
    $step2Title    = $isRegistrationApproved ? 'Reg #' . (int) ($registration['id'] ?? 0) . ' Aktif' : ($regStatusRaw === 'cancelled' ? 'Dibatalkan' : ($regStatusRaw === 'rejected' ? 'Ditolak' : ($regStatusRaw === 'no_show' ? 'Tidak Hadir' : 'Menunggu Admin')));
    ?>
    <nav class="wsp-ev-stepper ws-ev-stepper-mobile-hint" id="wsEvRoomStepper" aria-label="Tahapan Keikutsertaan">
        <div class="wsp-ev-step <?= $isStep1Active ? 'wsp-ev-step--done' : 'wsp-ev-step--warn' ?>">
            <span class="wsp-ev-step__dot"><?= $isStep1Active ? '✓' : '!' ?></span>
            <div class="wsp-ev-step__text">
                <span class="wsp-ev-step__title">1. Terdaftar</span>
                <span class="wsp-ev-step__meta"><?= esc($regDate) ?></span>
            </div>
        </div>

        <div class="wsp-ev-step <?= $isRegistrationApproved ? 'wsp-ev-step--done' : 'wsp-ev-step--warn' ?>">
            <span class="wsp-ev-step__dot"><?= $isRegistrationApproved ? '✓' : '2' ?></span>
            <div class="wsp-ev-step__text">
                <span class="wsp-ev-step__title">2. Persetujuan</span>
                <span class="wsp-ev-step__meta"><?= esc($step2Title) ?></span>
            </div>
        </div>

        <div class="wsp-ev-step <?= $hasAttended ? 'wsp-ev-step--done' : ($isRegistrationApproved ? 'wsp-ev-step--active' : '') ?>">
            <span class="wsp-ev-step__dot"><?= $hasAttended ? '✓' : '3' ?></span>
            <div class="wsp-ev-step__text">
                <span class="wsp-ev-step__title"><?= $isMeeting ? '3. Ruang Rapat' : '3. Sesi &amp; Presensi' ?></span>
                <span class="wsp-ev-step__meta"><?= $hasAttended ? 'Hadir Sah' : ($isMeeting ? 'Terjadwal' : (! empty($isPresensiActive) ? 'Presensi Buka' : 'Menunggu Sesi')) ?></span>
            </div>
        </div>

        <div class="wsp-ev-step <?= $hasAttended ? 'wsp-ev-step--done' : '' ?>">
            <span class="wsp-ev-step__dot"><?= $hasAttended ? '✓' : '4' ?></span>
            <div class="wsp-ev-step__text">
                <span class="wsp-ev-step__title">4. Kehadiran</span>
                <span class="wsp-ev-step__meta"><?= $hasAttended && ! empty($attendance['recorded_at']) ? date('d M, H:i', strtotime($attendance['recorded_at'])) : ($hasAttended ? 'Tercatat' : 'Belum hadir') ?></span>
            </div>
        </div>

        <?php if (! $isMeeting): ?>
            <div class="wsp-ev-step <?= $hasCert ? 'wsp-ev-step--done' : '' ?>">
                <span class="wsp-ev-step__dot"><?= $hasCert ? '✓' : '5' ?></span>
                <div class="wsp-ev-step__text">
                    <span class="wsp-ev-step__title">5. Sertifikat</span>
                    <span class="wsp-ev-step__meta"><?= $hasCert ? 'Terbit' : ($isCertEnabled ? ($hasAttended ? 'Proses terbit' : 'Syarat hadir') : 'Non-sertifikat') ?></span>
                </div>
            </div>
        <?php else:
            $isMinPublished = ($meetingMinutes['status'] ?? 'draft') === 'published';
        ?>
            <div class="wsp-ev-step <?= $isMinPublished ? 'wsp-ev-step--done' : '' ?>">
                <span class="wsp-ev-step__dot"><?= $isMinPublished ? '✓' : '5' ?></span>
                <div class="wsp-ev-step__text">
                    <span class="wsp-ev-step__title">5. Notulen &amp; RTL</span>
                    <span class="wsp-ev-step__meta"><?= $isMinPublished ? 'Dipublikasikan' : 'Menunggu Hasil' ?></span>
                </div>
            </div>
        <?php endif; ?>
    </nav>

    <!-- 3. Focal Approval Gate OR Presensi Action Strip -->
    <?php if (($eventState ?? '') === 'cancelled'): ?>
        <div class="alert alert-danger border border-danger-subtle rounded-4 shadow-xs d-flex align-items-start gap-3 p-3 mb-3">
            <iconify-icon icon="solar:close-circle-bold-duotone" class="fs-2 text-danger flex-shrink-0"></iconify-icon>
            <div class="min-w-0">
                <strong class="d-block text-danger-emphasis">Kegiatan Ini Telah Dibatalkan oleh Panitia</strong>
                <p class="mb-0 small text-dark">
                    <?= ! empty($event['cancellation_reason']) ? esc($event['cancellation_reason']) : 'Pelaksanaan acara dibatalkan/dijadwalkan ulang. Silakan cek katalog event lainnya di Portal Publik.' ?>
                </p>
            </div>
        </div>
    <?php elseif (! $isRegistrationApproved): ?>
        <?php $canReRegister = ($regStatusRaw === 'cancelled') && ! empty($event['slug']) && $isRegWinOpen; ?>
        <div class="wsp-state-banner wsp-state-banner--warning">
            <div class="wsp-state-banner__lead">
                <div class="wsp-state-banner__icon wsp-kpi-card__icon--amber">
                    <iconify-icon icon="solar:user-block-rounded-bold-duotone"></iconify-icon>
                </div>
                <div class="min-w-0">
                    <?php
                    $blockedTitle = match ($regStatusRaw) {
                        'cancelled' => 'Pendaftaran Anda Dibatalkan',
                        'rejected'  => 'Pendaftaran Tidak Disetujui',
                        'no_show'   => 'Tercatat Tidak Hadir',
                        default     => 'Menunggu Persetujuan Panitia',
                    };
                    $blockedDesc = in_array($regStatusRaw, ['cancelled', 'rejected', 'no_show'], true)
                        ? 'Akses ruang kegiatan ditutup sesuai status registrasi saat ini.'
                        : 'Tautan ruang sesi, presensi, materi, dan asesmen terbuka otomatis setelah pendaftaran disetujui.';
                    ?>
                    <strong class="d-block" style="color: #082f5c;"><?= esc($blockedTitle) ?></strong>
                    <p class="mb-0 text-muted small"><?= esc($blockedDesc) ?></p>
                </div>
            </div>
            <?php if ($canReRegister): ?>
                <div class="ms-auto flex-shrink-0">
                    <a href="<?= site_url('event/' . $event['slug']) ?>" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                        <iconify-icon icon="solar:refresh-circle-bold-duotone" class="me-1"></iconify-icon>Daftar Ulang di Portal Event
                    </a>
                </div>
            <?php endif; ?>
        </div>
    <?php elseif ($hasAttended): ?>
        <div id="presensi" class="wsp-ev-attended-bar">
            <div class="d-flex align-items-center gap-3 min-w-0">
                <iconify-icon icon="solar:check-circle-bold-duotone" class="text-success fs-3 flex-shrink-0"></iconify-icon>
                <div class="min-w-0">
                    <strong class="d-block text-success-emphasis small">Kehadiran Terverifikasi Sah</strong>
                    <span class="text-muted" style="font-size: 12px;">
                        Check-in: <strong><?= ! empty($attendance['recorded_at']) ? esc(date('d M Y, H:i', strtotime($attendance['recorded_at']))) . ' WIB' : 'Tercatat' ?></strong>
                        &middot; <?= esc($attendance['notes'] ?? 'Presensi Kehadiran') ?>
                    </span>
                </div>
            </div>
            <?php if ($hasCert && ! empty($certificate['id'])): ?>
                <a href="<?= route_to('workspace.participant.certificate.download', $certificate['id']) ?>" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold flex-shrink-0">
                    <iconify-icon icon="solar:download-minimalistic-bold-duotone" class="me-1"></iconify-icon>Unduh Sertifikat
                </a>
            <?php endif; ?>
        </div>
    <?php elseif ($isPresensiActive): ?>
        <section id="presensi" class="wsp-checkin-box" aria-label="Presensi Kehadiran Event">
            <div class="wsp-checkin-box__inner">
                <div class="wsp-checkin-box__lead">
                    <span class="wsp-checkin-box__icon">
                        <iconify-icon icon="solar:qr-code-bold-duotone"></iconify-icon>
                    </span>
                    <div class="min-w-0">
                        <h2 class="wsp-checkin-box__title">Presensi Sedang Dibuka</h2>
                        <p class="wsp-checkin-box__desc">Masukkan kode presensi dari panitia untuk mencatat kehadiran Anda.</p>
                    </div>
                </div>
                <form action="<?= route_to($evRoutePrefix . '.attendance.checkin') ?>" method="post" class="wsp-checkin-box__form">
                    <?= csrf_field() ?>
                    <div class="wsp-checkin-input-wrap">
                        <iconify-icon icon="solar:key-minimalistic-square-bold-duotone"></iconify-icon>
                        <input type="text"
                               name="attendance_code"
                               class="wsp-checkin-input"
                               placeholder="Kode presensi (BGW-EVT-...)"
                               required
                               autocomplete="off"
                               aria-label="Kode presensi">
                    </div>
                    <button type="submit" class="wsp-checkin-submit">
                        <iconify-icon icon="solar:check-circle-bold-duotone"></iconify-icon>
                        <span>Konfirmasi</span>
                    </button>
                    <button type="button" class="btn btn-outline-primary rounded-pill px-3 fw-semibold flex-shrink-0 d-inline-flex align-items-center justify-content-center gap-1" style="min-height: 40px;" data-bs-toggle="modal" data-bs-target="#wsQrScannerModal" title="Scan QR via Kamera">
                        <iconify-icon icon="solar:camera-bold-duotone"></iconify-icon>
                        <span class="d-none d-sm-inline">Scan QR</span>
                    </button>
                </form>
            </div>
        </section>
    <?php elseif ($isMeeting): ?>
        <div id="presensi" class="wsp-panel py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 small text-muted">
                <iconify-icon icon="solar:user-check-bold-duotone" class="text-primary fs-5"></iconify-icon>
                <span>Klik konfirmasi untuk mencatat kehadiran resmi Anda di Daftar Hadir Rapat Kedinasan ini.</span>
            </div>
            <a href="<?= site_url('event/' . $event['slug'] . '/masuk') ?>" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                Konfirmasi Hadir Rapat
            </a>
        </div>
    <?php else: ?>
        <div id="presensi" class="wsp-panel py-2 px-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <div class="d-flex align-items-center gap-2 small text-muted">
                <iconify-icon icon="solar:clock-circle-bold-duotone" class="text-primary fs-5"></iconify-icon>
                <span>
                    <?php if ($isPresensiClosed): ?>
                        <?php if ($isSelfPaced): ?>
                            Sesi langsung telah berakhir. Event aktif dalam mode Pembelajaran Mandiri.
                        <?php else: ?>
                            Waktu presensi kehadiran telah ditutup<?php if (! empty($event['attendance_close_at'])): ?> pada <strong><?= esc($fmtEvShortId((string) $event['attendance_close_at'], true)) ?> WIB</strong><?php endif; ?>.
                        <?php endif; ?>
                    <?php else: ?>
                        Presensi kehadiran belum dibuka. Form aktif otomatis saat sesi dimulai.
                    <?php endif; ?>
                </span>
            </div>
            <span class="small fw-bold text-dark"><?= $isPresensiClosed ? 'Ditutup' : 'Belum Dibuka' ?></span>
        </div>
    <?php endif; ?>

    <!-- 4. Tabbed Balanced Content Grid + Right Quick Access Sidebar -->
    <div class="wsp-ev-grid">
        <!-- LEFT MAIN TAB PANEL -->
        <div class="wsp-ev-main">
            <section class="wsp-panel">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
                    <ul class="nav wsp-tabs" id="eventRoomTab" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?= $defaultTab === 'materials' ? 'active' : '' ?>" id="ev-tab-mat-btn" data-bs-toggle="tab" data-bs-target="#ev-tab-mat" type="button" role="tab">
                                <iconify-icon icon="solar:folder-with-files-bold-duotone"></iconify-icon>
                                <span><?= $isMeeting ? 'Bahan &amp; Undangan' : 'Materi &amp; Rekaman' ?></span>
                                <span class="wsp-tab-count"><?= count($materials) ?></span>
                            </button>
                        </li>
                        <?php if ($isMeeting): ?>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?= $defaultTab === 'polling' ? 'active' : '' ?>" id="ev-tab-poll-btn" data-bs-toggle="tab" data-bs-target="#ev-tab-poll" type="button" role="tab">
                                    <iconify-icon icon="solar:chart-square-bold-duotone"></iconify-icon>
                                    <span>Polling Rapat</span>
                                    <span class="wsp-tab-count"><?= count($meetingPolls) ?></span>
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?= $defaultTab === 'hasil' ? 'active' : '' ?>" id="ev-tab-hasil-btn" data-bs-toggle="tab" data-bs-target="#ev-tab-hasil" type="button" role="tab">
                                    <iconify-icon icon="solar:file-check-bold-duotone"></iconify-icon>
                                    <span>Notulen, Foto &amp; RTL</span>
                                    <span class="wsp-tab-count"><?= count($meetingRtlItems) ?></span>
                                </button>
                            </li>
                        <?php endif; ?>
                        <?php if (! $isMeeting && ($hasPreTest || $hasPostTest)): ?>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?= $defaultTab === 'assessments' ? 'active' : '' ?>" id="ev-tab-test-btn" data-bs-toggle="tab" data-bs-target="#ev-tab-test" type="button" role="tab">
                                    <iconify-icon icon="solar:clipboard-check-bold-duotone"></iconify-icon>
                                    <span>Asesmen</span>
                                    <span class="wsp-tab-count"><?= ($hasPreTest ? 1 : 0) + ($hasPostTest ? 1 : 0) ?></span>
                                </button>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?= $defaultTab === 'info' ? 'active' : '' ?>" id="ev-tab-info-btn" data-bs-toggle="tab" data-bs-target="#ev-tab-info" type="button" role="tab">
                                <iconify-icon icon="solar:document-text-bold-duotone"></iconify-icon>
                                <span>Deskripsi &amp; Rundown</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <div class="tab-content" id="eventRoomTabContent">
                    <!-- TAB A: MATERI & REKAMAN -->
                    <div class="tab-pane fade <?= $defaultTab === 'materials' ? 'show active' : '' ?>" id="ev-tab-mat" role="tabpanel">
                        <?php if ($isRegistrationApproved && $isSelfPaced && (! empty($selfPacedProgress['instructions']) || ! empty($assessmentConfig['self_paced']['extended_until']))): ?>
                            <div class="p-3 rounded-3 bg-light border-start border-4 border-primary small text-dark mb-3">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                                    <strong style="color: #082f5c;">Petunjuk Pembelajaran Mandiri</strong>
                                    <?php if (! empty($assessmentConfig['self_paced']['extended_until'])): ?>
                                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle rounded-pill">
                                            Batas Klaim: <?= esc($fmtEvShortId((string) $assessmentConfig['self_paced']['extended_until'], true)) ?> WIB
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if (! empty($selfPacedProgress['instructions'])): ?>
                                    <?= nl2br(esc($selfPacedProgress['instructions'])) ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($isRegistrationApproved && ! empty($selfPacedProgress['recording_embed_url'])): ?>
                            <div class="mb-3">
                                <strong class="small d-block mb-2" style="color: #082f5c;">
                                    <iconify-icon icon="solar:videocamera-record-bold-duotone" class="text-danger me-1"></iconify-icon>
                                    <?= esc($selfPacedProgress['recording_title'] ?: 'Rekaman Sesi Paparan') ?>
                                </strong>
                                <div class="ratio ratio-16x9 rounded-3 overflow-hidden border" style="max-height: 360px;">
                                    <iframe src="<?= esc($selfPacedProgress['recording_embed_url']) ?>" title="<?= esc($selfPacedProgress['recording_title']) ?>" allowfullscreen allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"></iframe>
                                </div>
                            </div>
                        <?php elseif ($isRegistrationApproved && ! empty($selfPacedProgress['recording_url'])): ?>
                            <div class="p-3 rounded-3 bg-light border mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
                                <div class="min-w-0">
                                    <strong class="small d-block text-dark"><?= esc($selfPacedProgress['recording_title'] ?: 'Rekaman Sesi Paparan') ?></strong>
                                    <span class="text-muted" style="font-size: 11.5px;">Tersedia melalui tautan video eksternal</span>
                                </div>
                                <a href="<?= esc($selfPacedProgress['recording_url']) ?>" target="_blank" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold">
                                    Tonton Rekaman
                                </a>
                            </div>
                        <?php endif; ?>

                        <?php if (! $isRegistrationApproved): ?>
                            <div class="p-4 bg-light rounded-3 text-center text-muted small">
                                Terdapat <strong><?= count($materials) ?> berkas materi</strong>. Unduhan terbuka setelah pendaftaran disetujui.
                            </div>
                        <?php elseif (! $hasMaterials): ?>
                            <div class="p-4 bg-light rounded-3 text-center text-muted small">
                                Belum ada berkas materi atau virtual background yang diunggah panitia untuk kegiatan ini.
                            </div>
                        <?php else: ?>
                            <?php if ($virtualBgItems !== []): ?>
                                <div class="mb-4">
                                    <div class="d-flex align-items-center justify-content-between mb-2">
                                        <strong class="small text-navy"><i class="fas fa-image text-info me-1"></i>Virtual Background Resmi (<?= count($virtualBgItems) ?>)</strong>
                                        <span class="small text-muted">Klik unduh untuk dipakai di <?= esc($meetingPlatform['label'] ?? 'Ruang Daring') ?></span>
                                    </div>
                                    <div class="row g-2">
                                        <?php foreach ($virtualBgItems as $vbg):
                                            $vbgPreviewUrl = route_to($evRoutePrefix . '.event.material.download', $event['slug'] ?: $event['id'], $vbg['id']) . '?inline=1';
                                            $vbgDlUrl      = route_to($evRoutePrefix . '.event.material.download', $event['slug'] ?: $event['id'], $vbg['id']);
                                        ?>
                                            <div class="col-12 col-sm-6">
                                                <div class="border rounded-3 bg-light overflow-hidden h-100 d-flex flex-column">
                                                    <a href="<?= $vbgPreviewUrl ?>" class="d-block bg-dark ws-vbg-preview-trigger" style="height: 120px;"
                                                       data-title="<?= esc($vbg['title'], 'attr') ?>"
                                                       data-src="<?= esc($vbgPreviewUrl, 'attr') ?>"
                                                       data-dl="<?= esc($vbgDlUrl, 'attr') ?>">
                                                        <img src="<?= $vbgPreviewUrl ?>" alt="<?= esc($vbg['title'], 'attr') ?>" class="w-100 h-100 object-fit-cover">
                                                    </a>
                                                    <div class="p-2 px-3 d-flex align-items-center justify-content-between gap-2 bg-white">
                                                        <div class="min-w-0">
                                                            <div class="fw-bold small text-dark text-truncate" title="<?= esc($vbg['title'], 'attr') ?>"><?= esc($vbg['title']) ?></div>
                                                            <div class="text-muted" style="font-size: 11px;"><?= esc(strtoupper((string) ($vbg['extension'] ?? 'PNG'))) ?> &middot; <?= esc($vbg['size_human'] ?? '') ?></div>
                                                        </div>
                                                        <div class="d-flex gap-1 flex-shrink-0">
                                                            <a href="<?= $vbgPreviewUrl ?>" class="btn btn-outline-secondary btn-xs rounded-pill px-2 py-1 ws-vbg-preview-trigger"
                                                               data-title="<?= esc($vbg['title'], 'attr') ?>"
                                                               data-src="<?= esc($vbgPreviewUrl, 'attr') ?>"
                                                               data-dl="<?= esc($vbgDlUrl, 'attr') ?>"
                                                               title="Pratinjau Penuh">
                                                                <iconify-icon icon="solar:eye-linear"></iconify-icon>
                                                            </a>
                                                            <a href="<?= $vbgDlUrl ?>" class="btn btn-primary btn-xs rounded-pill px-2.5 py-1 fw-semibold" title="Unduh Background">
                                                                <iconify-icon icon="solar:download-minimalistic-bold-duotone" class="me-1"></iconify-icon>Unduh
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <?php if ($docMaterials !== []): ?>
                                <div class="wsp-ev-mat-grid" id="sectionMaterials">
                                    <?php
                                    $matCatLabels = [
                                        'surat_undangan'     => ['Surat Undangan', 'bg-danger-subtle text-danger'],
                                        'agenda_susunan'     => ['Agenda / Susunan', 'bg-info-subtle text-info-emphasis'],
                                        'materi_paparan'     => ['Materi / Paparan', 'bg-primary-subtle text-primary'],
                                        'dokumen_pendukung'  => ['Dokumen Pendukung', 'bg-warning-subtle text-warning-emphasis'],
                                        'materi_tayang'      => ['Materi Tayang', 'bg-primary-subtle text-primary'],
                                        'modul_bimtek'       => ['Modul / Handout', 'bg-success-subtle text-success'],
                                        'regulasi_pendukung' => ['Regulasi', 'bg-warning-subtle text-warning-emphasis'],
                                    ];
                                    foreach ($docMaterials as $mat): ?>
                                        <?php
                                        $ext       = strtolower($mat['extension'] ?? 'pdf');
                                        $isPdf     = ($ext === 'pdf');
                                        $isImage   = in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true);
                                        $matCatKey = (string) ($mat['category'] ?? 'materi_tayang');
                                        $matCatDef = $matCatLabels[$matCatKey] ?? null;
                                        ?>
                                        <div class="wsp-ev-mat-card">
                                            <div class="min-w-0">
                                                <div class="d-flex align-items-center justify-content-between gap-2 mb-1">
                                                    <div class="d-inline-flex align-items-center gap-1 flex-wrap">
                                                        <span class="small fw-bold text-uppercase text-primary"><?= esc($ext) ?></span>
                                                        <?php if ($matCatDef !== null): ?>
                                                            <span class="badge <?= esc($matCatDef[1], 'attr') ?> rounded-pill" style="font-size: 10px;"><?= esc($matCatDef[0]) ?></span>
                                                        <?php endif; ?>
                                                    </div>
                                                    <span class="text-muted font-monospace" style="font-size: 11px;"><?= esc($mat['size_human'] ?? '') ?></span>
                                                </div>
                                                <h3 class="h6 fw-bold text-dark mb-1 text-truncate" style="font-size: 13.5px;" title="<?= esc($mat['title']) ?>">
                                                    <?= esc($mat['title']) ?>
                                                </h3>
                                                <?php if (! empty($mat['speaker'])): ?>
                                                    <span class="d-block text-muted text-truncate" style="font-size: 11.5px;"><?= esc($mat['speaker']) ?></span>
                                                <?php endif; ?>
                                            </div>

                                            <div class="d-flex gap-2">
                                                <a href="<?= route_to($evRoutePrefix . '.event.material.download', $event['slug'] ?: $event['id'], $mat['id']) ?>" class="btn btn-primary btn-sm flex-grow-1 rounded-pill fw-semibold">
                                                    Unduh
                                                </a>
                                                <?php if ($isPdf || $isImage): ?>
                                                    <a href="<?= route_to($evRoutePrefix . '.event.material.download', $event['slug'] ?: $event['id'], $mat['id']) ?>?inline=1" target="_blank" class="btn btn-outline-secondary btn-sm rounded-pill px-3" title="<?= $isImage ? 'Lihat Gambar' : 'Preview PDF' ?>">
                                                        <iconify-icon icon="solar:eye-linear"></iconify-icon>
                                                    </a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                    <!-- TAB B: ASESMEN (PRE-TEST & POST-TEST) -->
                    <?php if ($hasPreTest || $hasPostTest): ?>
                        <div class="tab-pane fade <?= $defaultTab === 'assessments' ? 'show active' : '' ?>" id="ev-tab-test" role="tabpanel">
                            <?php if (! $isRegistrationApproved): ?>
                                <div class="p-4 bg-light rounded-3 text-center text-muted small">
                                    Asesmen dapat dikerjakan setelah pendaftaran Anda berstatus Disetujui (Approved).
                                </div>
                            <?php else: ?>
                                <div class="wsp-ev-test-grid" id="sectionAssessments">
                                    <?php if ($hasPreTest): ?>
                                        <div class="p-3 rounded-4 border bg-light bg-opacity-50 d-flex flex-column justify-content-between gap-3">
                                            <div>
                                                <div class="d-flex align-items-center justify-content-between mb-1">
                                                    <span class="small fw-bold text-primary text-uppercase">Pre-Test</span>
                                                    <span class="small text-muted"><?= count($preTest['questions'] ?? []) ?> Soal &middot; <?= (int) ($preTest['duration_minutes'] ?? 15) ?>m</span>
                                                </div>
                                                <h3 class="h6 fw-bold text-dark mb-1"><?= esc($preTest['title'] ?? 'Pre-Test Pemahaman Materi') ?></h3>
                                                <p class="text-muted small mb-2">Passing Score: <strong><?= (int) ($preTest['passing_score'] ?? 70) ?></strong></p>
                                                <?php if ($preAttempted): ?>
                                                    <div class="p-2 px-3 rounded-3 bg-white border d-flex align-items-center justify-content-between">
                                                        <strong class="fs-5 <?= $prePassed ? 'text-success' : 'text-danger' ?>"><?= (int) $preTestAttempt['score'] ?>/100</strong>
                                                        <span class="small fw-bold <?= $prePassed ? 'text-success' : 'text-warning-emphasis' ?>"><?= $prePassed ? 'LULUS' : 'BELUM LULUS' ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <?php if ($preAttempted): ?>
                                                    <button type="button" class="btn btn-outline-primary btn-sm flex-grow-1 rounded-pill fw-semibold" data-bs-toggle="modal" data-bs-target="#modalPreTestReview">Pembahasan</button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalTakePreTest">Ulang</button>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-primary btn-sm w-100 rounded-pill py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTakePreTest">Mulai Pre-Test</button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($hasPostTest): ?>
                                        <div class="p-3 rounded-4 border bg-light bg-opacity-50 d-flex flex-column justify-content-between gap-3">
                                            <div>
                                                <div class="d-flex align-items-center justify-content-between mb-1">
                                                    <span class="small fw-bold text-info text-uppercase">Post-Test</span>
                                                    <span class="small text-muted"><?= count($postTest['questions'] ?? []) ?> Soal &middot; <?= (int) ($postTest['duration_minutes'] ?? 15) ?>m</span>
                                                </div>
                                                <h3 class="h6 fw-bold text-dark mb-1"><?= esc($postTest['title'] ?? 'Post-Test Evaluasi Sesi') ?></h3>
                                                <p class="text-muted small mb-2">Passing Score: <strong><?= (int) ($postTest['passing_score'] ?? 70) ?></strong></p>
                                                <?php if ($postAttempted): ?>
                                                    <div class="p-2 px-3 rounded-3 bg-white border d-flex align-items-center justify-content-between">
                                                        <strong class="fs-5 <?= $postPassed ? 'text-success' : 'text-danger' ?>"><?= (int) $postTestAttempt['score'] ?>/100</strong>
                                                        <span class="small fw-bold <?= $postPassed ? 'text-success' : 'text-warning-emphasis' ?>"><?= $postPassed ? 'LULUS' : 'BELUM LULUS' ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="d-flex gap-2">
                                                <?php if ($postAttempted): ?>
                                                    <button type="button" class="btn btn-outline-info btn-sm flex-grow-1 rounded-pill fw-semibold" data-bs-toggle="modal" data-bs-target="#modalPostTestReview">Pembahasan</button>
                                                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-toggle="modal" data-bs-target="#modalTakePostTest">Ulang</button>
                                                <?php else: ?>
                                                    <button type="button" class="btn btn-primary btn-sm w-100 rounded-pill py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#modalTakePostTest">Mulai Post-Test</button>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($isMeeting): ?>
                        <!-- TAB POLLING RAPAT (PESERTA) -->
                        <div class="tab-pane fade <?= $defaultTab === 'polling' ? 'show active' : '' ?>" id="ev-tab-poll" role="tabpanel">
                            <?php if (! $isRegistrationApproved): ?>
                                <div class="alert alert-warning rounded-3 small mb-0">
                                    <i class="fas fa-lock me-1"></i>Polling rapat hanya dapat diakses setelah kepesertaan Anda berstatus aktif / disetujui.
                                </div>
                            <?php elseif (empty($meetingPolls)): ?>
                                <div class="p-4 bg-light rounded-3 text-center text-muted small">
                                    Belum ada polling keputusan rapat yang dibuka oleh penyelenggara.
                                </div>
                            <?php else: ?>
                                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                    <span class="small text-muted">Menampilkan <?= count($meetingPolls) ?> polling keputusan rapat</span>
                                    <a href="<?= current_url() ?>?tab=polling" class="btn btn-xs btn-outline-secondary rounded-pill px-2 py-1 fw-semibold">
                                        <i class="fas fa-sync-alt me-1"></i>Muat Ulang Hasil
                                    </a>
                                </div>
                                <?php foreach ($meetingPolls as $poll):
                                $isPollOpen   = ($poll['status'] ?? 'open') === 'open';
                                $viewerChoices = $poll['viewer_choices'] ?? [];
                                $isMulti      = ! empty($poll['allow_multiple']);
                                $isAnonPoll   = ! empty($poll['is_anonymous']);
                            ?>
                                <div class="p-3 rounded-3 border bg-light mb-3">
                                    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                        <div>
                                            <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                                <span class="badge <?= $isPollOpen ? 'bg-success text-white' : 'bg-secondary text-white' ?>">
                                                    <?= $isPollOpen ? 'POLLING DIBUKA' : 'DITUTUP' ?>
                                                </span>
                                                <span class="badge <?= $isAnonPoll ? 'bg-dark-subtle text-dark border' : 'bg-info-subtle text-info border' ?>">
                                                    <?= $isAnonPoll ? 'Suara Anonim' : 'Voting Terbuka' ?>
                                                </span>
                                                <?php if ($isMulti): ?>
                                                    <span class="badge bg-light text-dark border">Multi-Opsi</span>
                                                <?php endif; ?>
                                            </div>
                                            <h3 class="h6 fw-bold text-navy mb-0"><?= esc($poll['question']) ?></h3>
                                            <?php if (! empty($poll['description'])): ?><p class="small text-muted mb-0"><?= esc($poll['description']) ?></p><?php endif; ?>
                                        </div>
                                        <div class="d-flex flex-column align-items-end gap-1">
                                            <?php if ($viewerChoices !== []): ?>
                                                <span class="badge bg-primary-subtle text-primary"><i class="fas fa-check me-1"></i>Anda Sudah Memilih</span>
                                            <?php endif; ?>
                                            <span class="small text-muted">Total: <strong><?= (int) ($poll['total_voters'] ?? 0) ?> pemilih</strong></span>
                                        </div>
                                    </div>

                                    <?php if ($isPollOpen && $isRegistrationApproved): ?>
                                        <form action="<?= route_to($evRoutePrefix . '.event.poll.vote', $event['slug'] ?: $event['id']) ?>" method="post" onsubmit="if (this.querySelectorAll('input:checked').length === 0) { if (window.BegawiModal && typeof window.BegawiModal.alert === 'function') { window.BegawiModal.alert('Pilih Opsi Voting', 'Silakan pilih minimal satu opsi sebelum mengirim suara.', 'warning'); } else if (window.showWorkspaceToast) { window.showWorkspaceToast('Silakan pilih minimal satu opsi sebelum mengirim suara.', 'warning'); } else { alert('Silakan pilih minimal satu opsi sebelum mengirim suara.'); } return false; }">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="poll_id" value="<?= (int) $poll['id'] ?>">
                                            <div class="d-flex flex-column gap-2 mb-3">
                                                <?php foreach ($poll['options'] as $opt):
                                                    $oid     = (int) $opt['id'];
                                                    $checked = in_array($oid, $viewerChoices, true);
                                                ?>
                                                    <label class="p-2 px-3 rounded-3 bg-white border d-flex flex-column gap-1 cursor-pointer ws-qz-option" style="min-height: 46px;">
                                                        <span class="d-flex align-items-center justify-content-between gap-2 small">
                                                            <span class="d-flex align-items-center gap-2 fw-semibold text-navy">
                                                                <input type="<?= $isMulti ? 'checkbox' : 'radio' ?>"
                                                                       name="<?= $isMulti ? 'option_ids[]' : 'option_id' ?>"
                                                                       value="<?= $oid ?>"
                                                                       class="form-check-input m-0"
                                                                       <?= $checked ? 'checked' : '' ?>
                                                                       <?= ! $isMulti ? 'required' : '' ?>>
                                                                <span><?= esc($opt['label']) ?></span>
                                                            </span>
                                                            <span class="text-muted text-nowrap"><?= (int) $opt['vote_count'] ?> (<?= (float) $opt['percentage'] ?>%)</span>
                                                        </span>
                                                        <div class="progress" style="height:4px;">
                                                            <div class="progress-bar bg-primary" style="width:<?= (float) $opt['percentage'] ?>%;"></div>
                                                        </div>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                            <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-bold" style="min-height: 44px;">
                                                <i class="fas fa-vote-yea me-1"></i><?= $viewerChoices !== [] ? 'Perbarui Pilihan Suara' : 'Kirim Pilihan Suara' ?>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <div class="d-flex flex-column gap-2">
                                            <?php foreach ($poll['options'] as $opt): ?>
                                                <div class="p-2 rounded-2 bg-white border small">
                                                    <div class="d-flex justify-content-between fw-semibold mb-1">
                                                        <span><?= esc($opt['label']) ?></span>
                                                        <span><?= (int) $opt['vote_count'] ?> suara (<?= (float) $opt['percentage'] ?>%)</span>
                                                    </div>
                                                    <div class="progress" style="height:5px;">
                                                        <div class="progress-bar bg-primary" style="width:<?= (float) $opt['percentage'] ?>%;"></div>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; endif; ?>
                        </div>

                        <!-- TAB HASIL RAPAT: NOTULEN, DOKUMENTASI FOTO & RTL -->
                        <div class="tab-pane fade <?= $defaultTab === 'hasil' ? 'show active' : '' ?>" id="ev-tab-hasil" role="tabpanel">
                            <?php if (! $isRegistrationApproved): ?>
                                <div class="alert alert-warning rounded-3 small mb-0">
                                    <i class="fas fa-lock me-1"></i>Notulen, dokumentasi, dan Matriks RTL rapat hanya tersedia bagi peserta yang berstatus aktif / disetujui.
                                </div>
                            <?php else: ?>
                            <?php if (($meetingMinutes['status'] ?? 'draft') === 'published'): ?>
                                <div class="p-3 rounded-3 border bg-light mb-3">
                                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                        <h3 class="h6 fw-bold text-navy mb-0"><i class="fas fa-file-signature text-primary me-1"></i>Notulen &amp; Keputusan Rapat</h3>
                                        <div class="d-flex align-items-center flex-wrap gap-2">
                                            <span class="badge bg-success-subtle text-success">
                                                Resmi Dipublikasikan<?= ! empty($meetingMinutes['published_at']) ? ' · ' . esc($fmtEvShortId((string) $meetingMinutes['published_at'], true)) . ' WIB' : '' ?>
                                            </span>
                                            <?php $minPrintRoute = str_starts_with(ltrim(uri_string(), '/'), 'workspace/trainer') ? 'workspace.trainer.event.minutes.print' : 'workspace.participant.event.minutes.print'; ?>
                                            <a href="<?= route_to($minPrintRoute, $event['slug'] ?: $event['id']) ?>" target="_blank" class="btn btn-xs btn-outline-primary rounded-pill px-2 py-1 fw-semibold">
                                                <i class="fas fa-print me-1"></i>Cetak / PDF
                                            </a>
                                        </div>
                                    </div>
                                    <?php if (! empty($meetingMinutes['summary_conclusion'])): ?>
                                        <div class="p-2 px-3 rounded-2 bg-white border mb-2 small">
                                            <strong class="d-block text-primary mb-1">Kesimpulan Rapat:</strong>
                                            <div><?= nl2br(esc((string) $meetingMinutes['summary_conclusion'])) ?></div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (! empty($meetingMinutes['formal_decisions'])): ?>
                                        <div class="p-2 px-3 rounded-2 bg-white border mb-2 small">
                                            <strong class="d-block text-success mb-1">Keputusan Rapat:</strong>
                                            <div><?= nl2br(esc((string) $meetingMinutes['formal_decisions'])) ?></div>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (! empty($meetingMinutes['discussion_list'])): ?>
                                        <div class="small fw-bold text-navy mt-2 mb-1">Pokok Pembahasan:</div>
                                        <div class="d-flex flex-column gap-2">
                                            <?php foreach ($meetingMinutes['discussion_list'] as $dl): ?>
                                                <div class="p-2 rounded-2 bg-white border small">
                                                    <strong class="text-dark"><?= esc($dl['topic'] ?? 'Pembahasan') ?></strong>
                                                    <?php if (! empty($dl['presenter'])): ?><span class="text-muted"> (<?= esc($dl['presenter']) ?>)</span><?php endif; ?>
                                                    <?php if (! empty($dl['notes'])): ?><div class="text-muted mt-1"><?= nl2br(esc($dl['notes'])) ?></div><?php endif; ?>
                                                    <?php if (! empty($dl['decision'])): ?><div class="text-success fw-semibold mt-1">Keputusan: <?= nl2br(esc($dl['decision'])) ?></div><?php endif; ?>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                    <?php if (! empty($meetingMinutes['ba_enabled'])): ?>
                                        <div class="p-2 px-3 rounded-2 bg-white border border-success-subtle mt-2 small">
                                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-1">
                                                <strong class="text-success"><i class="fas fa-stamp me-1"></i>Berita Acara Rapat Resmi</strong>
                                                <?php if (! empty($meetingMinutes['ba_date'])): ?>
                                                    <span class="badge bg-light text-dark border"><?= esc($fmtEvShortId((string) $meetingMinutes['ba_date'])) ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <?php if (! empty($meetingMinutes['ba_number'])): ?>
                                                <div class="fw-semibold text-navy">Nomor BA: <?= esc((string) $meetingMinutes['ba_number']) ?></div>
                                            <?php endif; ?>
                                            <?php if (! empty($meetingMinutes['ba_notes'])): ?>
                                                <div class="text-muted mt-1"><?= nl2br(esc((string) $meetingMinutes['ba_notes'])) ?></div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-light border small text-muted mb-3">
                                    <i class="fas fa-info-circle me-1 text-primary"></i>Notulen resmi rapat masih dalam tahap penyusunan oleh Notulis dan akan tampil otomatis setelah dipublikasikan.
                                </div>
                            <?php endif; ?>

                            <?php if (! empty($meetingRtlItems)):
                                $curSessUid = (int) session()->get('user_id');
                                usort($meetingRtlItems, static function (array $a, array $b) use ($curSessUid, $userOpdId): int {
                                    $aMine = (((int) ($a['pic_user_id'] ?? 0) === $curSessUid) || ($userOpdId > 0 && (int) ($a['pic_organization_unit_id'] ?? 0) === $userOpdId)) ? 1 : 0;
                                    $bMine = (((int) ($b['pic_user_id'] ?? 0) === $curSessUid) || ($userOpdId > 0 && (int) ($b['pic_organization_unit_id'] ?? 0) === $userOpdId)) ? 1 : 0;
                                    return $bMine <=> $aMine;
                                });
                            ?>
                                <h3 class="h6 fw-bold text-navy mb-2"><i class="fas fa-tasks text-primary me-1"></i>Matriks Tindak Lanjut (RTL)</h3>
                                <div class="table-responsive mb-3">
                                    <table class="table table-bordered align-middle small ws-no-datatable ws-mob-card-table">
                                        <thead class="table-light">
                                            <tr>
                                                <th>Rencana Tindak Lanjut</th>
                                                <th>PIC</th>
                                                <th>Target</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($meetingRtlItems as $rtl):
                                                $isMyTask = ((int) ($rtl['pic_user_id'] ?? 0) === (int) session()->get('user_id'))
                                                    || ($userOpdId > 0 && (int) ($rtl['pic_organization_unit_id'] ?? 0) === $userOpdId);
                                                $st = (string) ($rtl['progress_status'] ?? 'pending');
                                                $stLbl = match ($st) {
                                                    'completed'   => '<span class="badge bg-success-subtle text-success">Selesai</span>',
                                                    'in_progress' => '<span class="badge bg-info-subtle text-info">Proses</span>',
                                                    default       => '<span class="badge bg-warning-subtle text-warning-emphasis">Belum Mulai</span>',
                                                };
                                                $picLbl = trim(implode(' / ', array_filter([$rtl['pic_opd_name'] ?? '', $rtl['pic_user_name'] ?? '', $rtl['pic_custom_name'] ?? '']))) ?: '-';
                                                $dueStr = trim((string) ($rtl['due_date'] ?? ''));
                                                $isRtlOverdue = ($dueStr !== '' && $st !== 'completed' && ($dueTs = strtotime($dueStr . ' 23:59:59')) !== false && $dueTs < time());
                                            ?>
                                                <tr class="<?= $isMyTask ? 'table-primary' : '' ?>">
                                                    <td data-label="RTL">
                                                        <strong><?= esc($rtl['title']) ?></strong>
                                                        <?php if ($isMyTask): ?><span class="badge bg-primary text-white ms-1">Tugas Anda/OPD</span><?php endif; ?>
                                                        <?php if (! empty($rtl['action_description'])): ?><div class="text-muted"><?= esc($rtl['action_description']) ?></div><?php endif; ?>
                                                    </td>
                                                    <td data-label="PIC"><?= esc($picLbl) ?></td>
                                                    <td data-label="Target" class="text-nowrap">
                                                        <?= esc($fmtEvShortId($dueStr !== '' ? $dueStr : null)) ?>
                                                        <?php if ($isRtlOverdue): ?>
                                                            <div><span class="badge bg-danger-subtle text-danger border border-danger-subtle mt-1" style="font-size: 10px;">Melewati Target</span></div>
                                                        <?php endif; ?>
                                                    </td>
                                                    <td data-label="Status">
                                                        <?= $stLbl ?>
                                                        <?php if (! empty($rtl['progress_note'])): ?>
                                                            <div class="text-muted mt-1" style="font-size: 11px;"><?= esc((string) $rtl['progress_note']) ?></div>
                                                        <?php endif; ?>
                                                        <?php if ($isMyTask): ?>
                                                            <form action="<?= route_to($evRoutePrefix . '.event.rtl.progress', $event['slug'] ?: $event['id']) ?>" method="post" class="mt-2 pt-2 border-top d-flex flex-column gap-2 w-100">
                                                                <?= csrf_field() ?>
                                                                <input type="hidden" name="item_id" value="<?= (int) $rtl['id'] ?>">
                                                                <div class="d-flex flex-column flex-md-row gap-2 align-items-stretch align-items-md-center">
                                                                    <select name="progress_status" class="form-select form-select-sm ws-ev-touch-input flex-shrink-0" style="min-width: 120px;" aria-label="Status progres RTL">
                                                                        <option value="pending" <?= $st === 'pending' ? 'selected' : '' ?>>Belum Mulai</option>
                                                                        <option value="in_progress" <?= $st === 'in_progress' ? 'selected' : '' ?>>Proses</option>
                                                                        <option value="completed" <?= $st === 'completed' ? 'selected' : '' ?>>Selesai</option>
                                                                    </select>
                                                                    <input type="text" name="progress_note" class="form-control form-control-sm ws-ev-touch-input flex-grow-1" value="<?= esc((string) ($rtl['progress_note'] ?? ''), 'attr') ?>" placeholder="Catatan progres...">
                                                                    <button type="submit" class="btn btn-primary btn-sm fw-semibold flex-shrink-0" style="min-height: 44px;">Simpan</button>
                                                                </div>
                                                            </form>
                                                        <?php endif; ?>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>

                            <?php if (! empty($meetingDocs) || ! empty($meetingMinutes['recording_list'])): ?>
                                <h3 class="h6 fw-bold text-navy mb-2"><i class="fas fa-camera text-primary me-1"></i>Dokumentasi &amp; Rekaman Rapat</h3>
                                <?php if (! empty($meetingDocs)): ?>
                                    <div class="row g-2 mb-3">
                                        <?php foreach ($meetingDocs as $doc):
                                            $fileUrl = site_url('file/' . (int) $doc['id']);
                                            $docExt  = strtolower((string) ($doc['extension'] ?? ''));
                                            $isImgD  = in_array($docExt, ['jpg', 'jpeg', 'png', 'webp'], true);
                                            $isPdfD  = ($docExt === 'pdf');
                                        ?>
                                            <div class="col-6 col-sm-4">
                                                <div class="border rounded-3 overflow-hidden bg-light h-100 d-flex flex-column">
                                                    <?php if ($isImgD): ?>
                                                        <a href="<?= esc($fileUrl, 'attr') ?>"
                                                           class="d-block bg-white text-decoration-none ws-vbg-preview-trigger"
                                                           style="height: 110px;"
                                                           data-title="<?= esc($doc['caption'], 'attr') ?>"
                                                           data-src="<?= esc($fileUrl, 'attr') ?>"
                                                           data-dl="<?= esc($fileUrl . '?download=1', 'attr') ?>">
                                                            <img src="<?= esc($fileUrl, 'attr') ?>" alt="<?= esc($doc['caption'], 'attr') ?>" class="w-100 h-100 object-fit-cover">
                                                        </a>
                                                    <?php else: ?>
                                                        <a href="<?= esc($fileUrl, 'attr') ?>" target="_blank" rel="noopener noreferrer" class="d-block bg-white text-decoration-none" style="height: 110px;">
                                                            <?php if ($isPdfD): ?>
                                                                <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-danger bg-danger-subtle bg-opacity-25">
                                                                    <i class="fas fa-file-pdf fa-2x mb-1"></i>
                                                                    <span class="badge bg-danger text-white" style="font-size: 10px;">DOKUMEN PDF</span>
                                                                </div>
                                                            <?php else: ?>
                                                                <div class="w-100 h-100 d-flex flex-column align-items-center justify-content-center text-primary bg-primary-subtle bg-opacity-25">
                                                                    <i class="fas fa-file-video fa-2x mb-1"></i>
                                                                    <span class="badge bg-primary text-white text-uppercase" style="font-size: 10px;"><?= esc($docExt ?: 'FILE') ?></span>
                                                                </div>
                                                            <?php endif; ?>
                                                        </a>
                                                    <?php endif; ?>
                                                    <div class="p-1 px-2 small bg-white d-flex align-items-center justify-content-between gap-1">
                                                        <span class="text-dark text-truncate" title="<?= esc($doc['caption'], 'attr') ?>"><?= esc($doc['caption']) ?></span>
                                                        <a href="<?= esc($fileUrl . '?download=1', 'attr') ?>" class="text-primary flex-shrink-0" title="Unduh Berkas"><i class="fas fa-download"></i></a>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (! empty($meetingMinutes['recording_list'])): ?>
                                    <div class="d-flex flex-column gap-2">
                                        <?php foreach ($meetingMinutes['recording_list'] as $rl): ?>
                                            <a href="<?= esc($rl['url'] ?? '#', 'attr') ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-danger text-start rounded-3">
                                                <i class="fas fa-video me-2"></i><?= esc($rl['title'] ?? 'Rekaman Rapat') ?> (<?= esc($rl['platform'] ?? 'Video') ?>)
                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <!-- TAB C: DESKRIPSI & RUNDOWN -->
                    <div class="tab-pane fade <?= $defaultTab === 'info' ? 'show active' : '' ?>" id="ev-tab-info" role="tabpanel">
                        <?php $isClosedMeetingBlockedInfo = $isMeeting && (($event['meeting_access_type'] ?? 'open') === 'closed') && ! $isRegistrationApproved; ?>
                        <?php if ($isClosedMeetingBlockedInfo): ?>
                            <div class="alert alert-warning rounded-3 small mb-0">
                                <i class="fas fa-shield-alt me-1"></i>Informasi rinci, deskripsi, dan susunan acara rapat tertutup dilindungi sampai status kepesertaan Anda aktif / disetujui.
                            </div>
                        <?php else: ?>
                        <?php if ($isMeeting && $isRegistrationApproved):
                            $myInvStatRaw = (string) ($registration['invitation_status'] ?? 'general');
                            $myInvBadge = match ($myInvStatRaw) {
                                'invited_user' => '<span class="badge bg-success-subtle text-success border border-success-subtle">Undangan Resmi (Individu)</span>',
                                'invited_opd'  => '<span class="badge bg-primary-subtle text-primary border border-primary-subtle">Undangan Resmi (OPD)</span>',
                                'uninvited'    => '<span class="badge bg-warning-subtle text-dark border border-warning-subtle">Peserta Tambahan (Non-Undangan)</span>',
                                default        => '<span class="badge bg-light text-dark border">Peserta Rapat Terbuka</span>',
                            };
                        ?>
                            <div class="p-3 rounded-3 border bg-white mb-3 small">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                                    <span class="text-muted fw-semibold">Status Kepesertaan Anda:</span>
                                    <?= $myInvBadge ?>
                                </div>
                                <?php if ($myInvStatRaw === 'uninvited' && ! empty($registration['participation_reason'])): ?>
                                    <div class="text-muted mt-1 pt-1 border-top">
                                        <strong>Alasan Keikutsertaan Tercatat:</strong> <?= esc((string) $registration['participation_reason']) ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($isMeeting && $isRegistrationApproved && (! empty($event['meeting_purpose']) || ! empty($event['meeting_leader_name']))): ?>
                            <div class="p-3 rounded-3 bg-primary-subtle bg-opacity-25 border border-primary-subtle mb-3 small">
                                <?php if (! empty($event['meeting_purpose'])): ?>
                                    <strong class="d-block text-primary mb-1">Tujuan Rapat:</strong>
                                    <div class="mb-2"><?= nl2br(esc((string) $event['meeting_purpose'])) ?></div>
                                <?php endif; ?>
                                <?php if (! empty($event['meeting_leader_name']) || ! empty($event['meeting_secretary_name'])): ?>
                                    <div class="row g-2 pt-2 border-top border-primary-subtle">
                                        <?php if (! empty($event['meeting_leader_name'])): ?>
                                            <div class="col-sm-6">Pimpinan Rapat: <strong><?= esc($event['meeting_leader_name']) ?></strong></div>
                                        <?php endif; ?>
                                        <?php if (! empty($event['meeting_secretary_name'])): ?>
                                            <div class="col-sm-6">Notulis: <strong><?= esc($event['meeting_secretary_name']) ?></strong></div>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (! empty($event['summary'])): ?>
                            <div class="p-3 bg-light rounded-3 border-start border-3 border-primary small text-dark mb-3">
                                <?= nl2br(esc($event['summary'])) ?>
                            </div>
                        <?php endif; ?>

                        <?php if (! empty($event['description'])): ?>
                            <div class="text-muted small lh-base mb-3"><?= nl2br(esc($event['description'])) ?></div>
                        <?php else: ?>
                            <p class="text-muted small mb-3">Deskripsi rinci mengenai rundown dan materi akan diperbarui oleh penyelenggara.</p>
                        <?php endif; ?>

                        <div class="p-2 px-3 rounded-3 bg-light border small mb-3">
                            <span class="text-muted">Penyelenggara:</span>
                            <strong class="text-dark ms-1"><?= esc(! empty($event['organizer_name']) ? $event['organizer_name'] : ($event['creator_name'] ?? 'Biro Pengadaan Barang dan Jasa Provinsi Lampung')) ?></strong>
                        </div>

                        <?php if (! empty($rundownItems)): ?>
                            <h3 class="h6 fw-bold mb-2" style="color: #082f5c;">Susunan Acara (Rundown)</h3>
                            <div class="table-responsive">
                                <table class="table table-bordered align-middle mb-0 small ws-no-datatable ws-mob-card-table ws-mob-rundown-table">
                                    <thead class="table-light">
                                        <tr>
                                            <th style="width: 120px;">Waktu</th>
                                            <th>Sesi &amp; Agenda</th>
                                            <th>Fasilitator</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($rundownItems as $rItem):
                                            $rdStartTs = ! empty($rItem['start_time']) ? strtotime('1970-01-01 ' . $rItem['start_time'] . ':00 UTC') : false;
                                            $rdEndTs   = ! empty($rItem['end_time']) ? strtotime('1970-01-01 ' . $rItem['end_time'] . ':00 UTC') : false;
                                            $rdMins    = ($rdStartTs !== false && $rdEndTs !== false && $rdEndTs > $rdStartTs) ? (int) round(($rdEndTs - $rdStartTs) / 60) : 0;
                                        ?>
                                            <tr>
                                                <td data-label="Waktu" class="font-monospace fw-semibold text-primary text-nowrap">
                                                    <?= esc($rItem['start_time']) ?><?= ! empty($rItem['end_time']) ? ' - ' . esc($rItem['end_time']) : '' ?>
                                                    <?php if ($rdMins > 0): ?>
                                                        <span class="d-block text-muted fw-normal" style="font-size: 10.5px;">(<?= $rdMins ?> mnt)</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td data-label="Sesi &amp; Agenda">
                                                    <strong class="d-block text-dark"><?= esc($rItem['title']) ?></strong>
                                                    <?php if (! empty($rItem['description'])): ?>
                                                        <small class="text-muted"><?= esc($rItem['description']) ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td data-label="Fasilitator" class="text-muted"><?= esc($rItem['speaker'] ?: 'Panitia') ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </div>

        <!-- RIGHT QUICK ACCESS & CERTIFICATE SIDEBAR -->
        <aside class="wsp-ev-side">
            <!-- Akses Ruang Sesi -->
            <div class="wsp-panel p-3">
                <h2 class="wsp-panel__title mb-2">
                    <iconify-icon icon="solar:videocamera-bold-duotone" class="text-primary fs-5"></iconify-icon>
                    <span>Akses Sesi Kegiatan</span>
                </h2>
                <?php if (! $isRegistrationApproved): ?>
                    <p class="small text-muted mb-0">Tautan ruang sesi dan lokasi tampil setelah pendaftaran disetujui.</p>
                <?php elseif (! empty($event['meeting_url'])): ?>
                    <?php if (($eventState ?? 'upcoming') === 'finished'): ?>
                        <p class="small text-muted mb-2">Acara tatap muka daring (<?= esc($meetingPlatform['label'] ?? 'Online') ?>) telah selesai:</p>
                        <a href="<?= esc($event['meeting_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-secondary btn-sm w-100 rounded-pill py-1.5 fw-semibold">
                            <iconify-icon icon="solar:square-top-down-bold-duotone" class="me-1"></iconify-icon>Tautan Ruang Sesi (Selesai)
                        </a>
                    <?php else: ?>
                        <p class="small text-muted mb-2">Masuk ruang pertemuan daring (<?= esc($meetingPlatform['label'] ?? 'Online') ?>):</p>
                        <a href="<?= esc($event['meeting_url']) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-success btn-sm w-100 rounded-pill py-2 fw-semibold">
                            <iconify-icon icon="solar:square-top-down-bold-duotone" class="me-1"></iconify-icon><?= esc($meetingPlatform['button'] ?? 'Buka Ruang Sesi') ?>
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="small text-muted mb-1">Mode: <strong class="text-dark"><?= esc($modeLabel) ?></strong></p>
                    <p class="small text-muted mb-0">
                        <?= ! empty($event['location']) ? esc($event['location']) : 'Lokasi / tautan akan diinformasikan panitia.' ?>
                    </p>
                <?php endif; ?>
                <?php if (! empty($event['slug'])):
                    $isMaskClosedCal = ! empty($isClosedMeetingBlockedInfo) || ($isMeeting && (($event['meeting_access_type'] ?? 'open') === 'closed') && ! $isRegistrationApproved);
                    $gcalDetails     = $isMaskClosedCal ? 'Rapat kedinasan tertutup — verifikasi Kode Rapat atau QR Code resmi untuk mengakses rincian.' : (string) ($event['summary'] ?: $event['title']);
                    $gcalLocation    = $isMaskClosedCal ? 'Dilindungi (Akses Terbatas)' : $locationDisplay;
                ?>
                        <div class="d-flex flex-wrap gap-2 mt-3 pt-2 border-top">
                            <a href="https://calendar.google.com/calendar/render?action=TEMPLATE&text=<?= urlencode((string) $event['title']) ?>&dates=<?= date('Ymd\THis', $startTs) ?>/<?= date('Ymd\THis', $endTs) ?>&ctz=Asia/Jakarta&details=<?= urlencode($gcalDetails) ?>&location=<?= urlencode($gcalLocation) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-primary btn-xs rounded-pill flex-grow-1 py-1 small fw-semibold">
                                <i class="far fa-calendar-plus me-1"></i>Google Calendar
                            </a>
                            <a href="<?= route_to('public.events.ics', $event['slug']) ?>" class="btn btn-outline-secondary btn-xs rounded-pill px-2 py-1 small fw-semibold" title="Unduh file .ICS">
                                .ICS
                            </a>
                            <button type="button" class="btn btn-outline-success btn-xs rounded-pill px-2 py-1 small fw-semibold" data-bs-toggle="modal" data-bs-target="#wsUserShareCaptionModal" title="Generate Auto Caption Share">
                                <i class="fas fa-bullhorn me-1"></i>Bagikan
                            </button>
                        </div>
                <?php endif; ?>
            </div>

            <!-- Sertifikat Event / Status Kepesertaan Rapat -->
            <div class="wsp-panel p-3">
                <h2 class="wsp-panel__title mb-2">
                    <iconify-icon icon="<?= $isMeeting ? 'solar:document-check-bold-duotone' : 'solar:medal-ribbons-star-bold-duotone' ?>" class="<?= $isMeeting ? 'text-primary' : 'text-warning' ?> fs-5"></iconify-icon>
                    <span><?= $isMeeting ? 'Status Kepesertaan Rapat' : 'Sertifikat Event' ?></span>
                </h2>

                <?php if ($isMeeting):
                    $pInvStatus = (string) ($registration['invitation_status'] ?? 'general');
                    $pInvLabel  = match ($pInvStatus) {
                        'invited_user' => 'Undangan Resmi (Individu)',
                        'invited_opd'  => 'Undangan Resmi (OPD)',
                        'uninvited'    => 'Peserta Tambahan (Non-Undangan)',
                        default        => 'Peserta Rapat',
                    };
                ?>
                    <div class="small mb-2">
                        <span class="text-muted d-block">Kategori Kepesertaan:</span>
                        <strong class="text-navy"><?= esc($pInvLabel) ?></strong>
                    </div>
                    <?php if (! empty($registration['participation_reason'])): ?>
                        <div class="p-2 rounded-2 bg-light border small text-muted mb-2">
                            Alasan: <?= esc($registration['participation_reason']) ?>
                        </div>
                    <?php endif; ?>
                    <p class="small text-muted mb-0">
                        Rapat kedinasan tidak menerbitkan sertifikat. Fokus administrasi berupa Daftar Hadir sah, Notulen, Berita Acara, Dokumentasi, dan Matriks RTL.
                    </p>
                <?php elseif (! $isCertEnabled): ?>
                    <p class="small text-muted mb-0">Kegiatan ini diselenggarakan tanpa penerbitan sertifikat.</p>
                <?php else: ?>
                    <?php
                    $preReqOk     = ! $hasPreTest || $preAttempted;
                    $postReqOk    = ! $hasPostTest || $postPassed;
                    $minPostScore = (int) ($assessmentConfig['self_paced']['min_post_test_score'] ?? ($postTest['passing_score'] ?? 70));
                    $spExtUntil   = $assessmentConfig['self_paced']['extended_until'] ?? null;
                    ?>
                    <ul class="list-unstyled small mb-3 d-flex flex-column gap-1">
                        <li class="d-flex align-items-center justify-content-between">
                            <span class="text-muted">1. Persetujuan Panitia</span>
                            <span class="fw-bold <?= $isRegistrationApproved ? 'text-success' : 'text-warning' ?>"><?= $isRegistrationApproved ? '✓ Sah' : '○ Antre' ?></span>
                        </li>
                        <li class="d-flex align-items-center justify-content-between">
                            <span class="text-muted">2. Kehadiran / Presensi</span>
                            <span class="fw-bold <?= $hasAttended ? 'text-success' : 'text-muted' ?>"><?= $hasAttended ? '✓ Hadir' : ($isSelfPaced ? 'Via Post-Test (≥ ' . $minPostScore . ')' : '○ Belum') ?></span>
                        </li>
                        <?php if ($hasPreTest): ?>
                            <li class="d-flex align-items-center justify-content-between">
                                <span class="text-muted">3. Pre-Test Diagnostik</span>
                                <span class="fw-bold <?= $preReqOk ? 'text-success' : 'text-muted' ?>"><?= $preReqOk ? '✓ Selesai' : '○ Belum' ?></span>
                            </li>
                        <?php endif; ?>
                        <?php if ($hasPostTest): ?>
                            <li class="d-flex align-items-center justify-content-between">
                                <span class="text-muted"><?= $hasPreTest ? '4.' : '3.' ?> Post-Test (Min. <?= $minPostScore ?>)</span>
                                <span class="fw-bold <?= $postReqOk ? 'text-success' : 'text-muted' ?>"><?= $postReqOk ? '✓ Lulus (' . (int) ($postTestAttempt['score'] ?? 0) . ')' : '○ Belum' ?></span>
                            </li>
                        <?php endif; ?>
                    </ul>
                    <?php if ($isSelfPaced && ! empty($spExtUntil)): ?>
                        <p class="text-muted mb-2" style="font-size: 11.5px;">
                            <iconify-icon icon="solar:calendar-mark-bold-duotone" class="text-primary me-1"></iconify-icon>
                            Batas klaim mandiri s.d. <strong><?= esc($fmtEvShortId((string) $spExtUntil, true)) ?> WIB</strong>
                        </p>
                    <?php endif; ?>

                    <?php if ($hasCert && ! empty($certificate['id'])): ?>
                        <div class="p-2 px-3 rounded-3 bg-success-subtle border border-success-subtle mb-2">
                            <span class="d-block small fw-bold text-success">Sertifikat Resmi Terbit</span>
                            <code class="fw-bold text-dark small"><?= esc($certificate['certificate_number'] ?? '-') ?></code>
                        </div>
                        <div class="d-grid gap-2">
                            <a href="<?= route_to('workspace.participant.certificate.download', $certificate['id']) ?>" class="btn btn-success btn-sm rounded-pill py-2 fw-semibold">
                                Unduh Sertifikat
                            </a>
                            <?php if (! empty($certificate['certificate_number'])): ?>
                                <a href="<?= site_url('verifikasi-sertifikat/' . urlencode($certificate['certificate_number'])) ?>" target="_blank" class="btn btn-outline-secondary btn-sm rounded-pill py-1">
                                    Validasi Dokumen
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php elseif ($isRegistrationApproved && $isSelfPaced && ! empty($selfPacedProgress['is_eligible_for_cert'])): ?>
                        <p class="small text-primary fw-semibold mb-2">Seluruh syarat Pembelajaran Mandiri terpenuhi.</p>
                        <form action="<?= route_to($evRoutePrefix . '.event.claim-certificate', $event['slug'] ?: $event['id']) ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-primary btn-sm w-100 rounded-pill py-2 fw-bold">
                                Klaim E-Sertifikat
                            </button>
                        </form>
                    <?php else: ?>
                        <p class="small text-muted mb-0">
                            <?= $hasAttended
                                ? 'Kehadiran tercatat. Sertifikat menunggu penerbitan panitia.'
                                : 'Lengkapi syarat di atas untuk membuka penerbitan E-Sertifikat.' ?>
                        </p>
                    <?php endif; ?>
                <?php endif; ?>
            </div>

            <?php if (! $hasAttended && ! $hasCert && ! in_array($regStatusRaw, ['cancelled', 'rejected', 'no_show'], true) && ($eventState ?? 'upcoming') !== 'cancelled' && (in_array($eventState ?? 'upcoming', ['upcoming', 'ongoing'], true) || $isRegWinOpen)): ?>
                <div class="wsp-panel p-3 border border-danger-subtle">
                    <h2 class="wsp-panel__title mb-1 text-danger" style="font-size: 0.9rem;">
                        <iconify-icon icon="solar:logout-3-bold-duotone" class="text-danger fs-5"></iconify-icon>
                        <span>Pembatalan Kehadiran</span>
                    </h2>
                    <p class="text-muted small mb-2" style="font-size: 11.5px;">
                        <?= $isRegistrationApproved ? 'Berhalangan hadir? Batalkan pendaftaran agar kursi dapat dialihkan ke antrean waitlist.' : 'Batalkan keikutsertaan untuk keluar dari daftar antrean waitlist event ini.' ?>
                    </p>
                    <form action="<?= route_to($evRoutePrefix . '.event.cancel', $event['slug'] ?: $event['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-outline-danger btn-sm w-100 rounded-pill fw-semibold"
                                data-confirm="Batalkan pendaftaran Anda pada event &quot;<?= esc($event['title'] ?? 'Event', 'attr') ?>&quot;?"
                                data-title="Batalkan Pendaftaran Event"
                                data-type="danger"
                                data-btn-text="Ya, Batalkan">
                            Batalkan Pendaftaran
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </aside>
    </div>

    <?php
    // Sticky Contextual Mobile Action Dock (< 992px): brings critical action (Join Room / Presensi / Quiz / Certificate) right above bottom bar
    $dockAction = null;
    if (($eventState ?? '') !== 'cancelled') {
        $hasOpenUnvotedPoll = false;
        if (! empty($isMeeting) && ! empty($meetingPolls)) {
            foreach ($meetingPolls as $mp) {
                if (($mp['status'] ?? 'draft') === 'open' && empty($mp['viewer_choices'])) {
                    $hasOpenUnvotedPoll = true;
                    break;
                }
            }
        }
        $hasMeetingResultReady = ! empty($isMeeting) && ((($meetingMinutes['status'] ?? 'draft') === 'published') || ! empty($meetingRtlItems));

        if ($hasCert && ! empty($certificate['id'])) {
            $dockAction = ['href' => route_to('workspace.participant.certificate.download', $certificate['id']), 'cls' => 'btn-success', 'icon' => 'fas fa-download', 'label' => 'Unduh E-Sertifikat', 'sub' => 'Sertifikat resmi terbit'];
        } elseif ($isRegistrationApproved && ! empty($isMeeting) && ! $hasAttended && ! empty($event['slug'])) {
            $dockAction = ['href' => site_url('event/' . $event['slug'] . '/masuk'), 'cls' => 'btn-primary', 'icon' => 'fas fa-user-check', 'label' => 'Konfirmasi Hadir Rapat', 'sub' => 'Catat kehadiran ke daftar hadir'];
        } elseif ($isRegistrationApproved && $isSelfPaced && ! empty($selfPacedProgress['is_eligible_for_cert'])) {
            $dockAction = ['href' => '#ev-tab-test-btn', 'cls' => 'btn-primary', 'icon' => 'fas fa-certificate', 'label' => 'Klaim E-Sertifikat', 'sub' => 'Syarat mandiri terpenuhi', 'scrollTarget' => '.wsp-ev-side'];
        } elseif ($isRegistrationApproved && ! empty($isPresensiActive) && ! $hasAttended) {
            $dockAction = ['modal' => '#wsQrScannerModal', 'cls' => 'btn-warning text-dark', 'icon' => 'fas fa-qrcode', 'label' => 'Scan QR / Check-In', 'sub' => 'Presensi sedang dibuka'];
        } elseif ($isRegistrationApproved && $hasOpenUnvotedPoll) {
            $dockAction = ['tabTarget' => '#ev-tab-poll-btn', 'scrollTarget' => '#eventRoomTab', 'cls' => 'btn-primary', 'icon' => 'fas fa-vote-yea', 'label' => 'Isi Polling Aktif', 'sub' => 'Pemungutan suara rapat dibuka'];
        } elseif ($isRegistrationApproved && ! empty($event['meeting_url']) && ($eventState ?? 'upcoming') === 'ongoing') {
            $dockAction = ['href' => (string) $event['meeting_url'], 'target' => '_blank', 'cls' => 'btn-success', 'icon' => 'fas fa-video', 'label' => $meetingPlatform['button'] ?? 'Gabung Ruang Sesi', 'sub' => $meetingPlatform['label'] ?? 'Sesi sedang berlangsung'];
        } elseif ($isRegistrationApproved && $hasMeetingResultReady) {
            $dockAction = ['tabTarget' => '#ev-tab-hasil-btn', 'scrollTarget' => '#eventRoomTab', 'cls' => 'btn-primary', 'icon' => 'fas fa-file-signature', 'label' => 'Notulen & RTL', 'sub' => (($meetingMinutes['status'] ?? 'draft') === 'published') ? 'Notulen resmi terbit' : 'Daftar rencana tindak lanjut'];
        } elseif ($isRegistrationApproved && $hasPostTest && ! $postPassed && ($hasAttended || $isSelfPaced)) {
            $dockAction = ['modal' => '#modalTakePostTest', 'cls' => 'btn-primary', 'icon' => 'fas fa-award', 'label' => 'Kerjakan Post-Test', 'sub' => 'Evaluasi pemahaman'];
        }
    }
    ?>
    <?php if ($dockAction !== null): ?>
        <div class="ws-mob-sticky-bar d-lg-none" id="wsEvRoomStickyDock">
            <div class="d-flex align-items-center justify-content-between gap-2">
                <div class="min-w-0">
                    <span class="d-block text-muted fw-bold" style="font-size: 10.5px; text-transform: uppercase;">Aksi Prioritas</span>
                    <span class="d-block fw-semibold text-dark text-truncate" style="font-size: 12.5px;"><?= esc($dockAction['sub']) ?></span>
                </div>
                <?php if (! empty($dockAction['modal'])): ?>
                    <button type="button" class="btn <?= esc($dockAction['cls'], 'attr') ?> btn-sm rounded-pill px-3 fw-bold flex-shrink-0" style="min-height: 44px;" data-bs-toggle="modal" data-bs-target="<?= esc($dockAction['modal'], 'attr') ?>">
                        <i class="<?= esc($dockAction['icon'], 'attr') ?> me-1"></i><?= esc($dockAction['label']) ?>
                    </button>
                <?php elseif (! empty($dockAction['scrollTarget'])): ?>
                    <button type="button" class="btn <?= esc($dockAction['cls'], 'attr') ?> btn-sm rounded-pill px-3 fw-bold flex-shrink-0" style="min-height: 44px;" onclick="<?= ! empty($dockAction['tabTarget']) ? "document.querySelector('" . esc($dockAction['tabTarget'], 'js') . "')?.click();" : '' ?>document.querySelector('<?= esc($dockAction['scrollTarget'], 'attr') ?>')?.scrollIntoView({behavior:'smooth'});">
                        <i class="<?= esc($dockAction['icon'], 'attr') ?> me-1"></i><?= esc($dockAction['label']) ?>
                    </button>
                <?php else: ?>
                    <a href="<?= esc($dockAction['href'], 'attr') ?>" <?= ! empty($dockAction['target']) ? 'target="_blank" rel="noopener noreferrer"' : '' ?> class="btn <?= esc($dockAction['cls'], 'attr') ?> btn-sm rounded-pill px-3 fw-bold flex-shrink-0 d-inline-flex align-items-center" style="min-height: 44px;">
                        <i class="<?= esc($dockAction['icon'], 'attr') ?> me-1"></i><?= esc($dockAction['label']) ?>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- ================= MODALS TAKE PRE-TEST & POST-TEST ================= -->
<?php if ($isRegistrationApproved && $hasPreTest): ?>
<div class="modal fade" id="modalTakePreTest" tabindex="-1" aria-labelledby="modalTakePreTestLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header ws-modal-head--navy py-3 px-3 px-md-4 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                    <i class="fas fa-edit fs-5 text-warning flex-shrink-0"></i>
                    <div class="min-w-0">
                        <h5 class="modal-title h6 fw-bold mb-0 text-truncate" id="modalTakePreTestLabel"><?= esc($preTest['title']) ?></h5>
                        <small class="text-white-50 d-block">Durasi: <?= (int) ($preTest['duration_minutes'] ?? 15) ?> Menit &bull; Passing: <?= (int) ($preTest['passing_score'] ?? 70) ?>%</small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1 ws-qz-progress" data-total="<?= count($preTest['questions']) ?>">0/<?= count($preTest['questions']) ?> dijawab</span>
                    <span class="badge bg-light text-dark rounded-pill px-2 py-1 font-monospace ws-qz-timer" data-minutes="<?= (int) ($preTest['duration_minutes'] ?? 15) ?>">--:--</span>
                    <button type="button" class="btn-close btn-close-white ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <form action="<?= route_to($evRoutePrefix . '.event.quiz.submit', $event['slug'] ?: $event['id']) ?>" method="post" class="d-flex flex-column flex-fill overflow-hidden" style="min-height: 0;">
                <?= csrf_field() ?>
                <input type="hidden" name="quiz_type" value="pre_test">

                <div class="modal-body p-3 p-md-4 bg-light">
                    <?php if (! empty($preTest['instructions'])): ?>
                        <div class="alert alert-info border-0 rounded-3 small mb-3">
                            <i class="fas fa-info-circle me-1"></i> <?= nl2br(esc($preTest['instructions'])) ?>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($preTest['questions'] as $qIdx => $q): ?>
                            <div class="card border rounded-3 p-3 bg-white shadow-none">
                                <div class="d-flex align-items-start gap-2 mb-2">
                                    <span class="badge bg-primary text-white rounded-pill px-2 py-1 small flex-shrink-0"><?= $qIdx + 1 ?></span>
                                    <div class="fw-semibold text-dark"><?= nl2br(esc($q['question'])) ?></div>
                                </div>
                                <div class="ms-0 ms-sm-4 d-flex flex-column gap-2 mt-2">
                                    <?php foreach ($q['options'] as $optIdx => $optText): ?>
                                        <label class="form-check p-2 rounded-2 border bg-light d-flex align-items-center gap-2 cursor-pointer mb-0 ws-qz-option">
                                            <input class="form-check-input ms-1" type="radio" name="answers[<?= esc($q['id']) ?>]" value="<?= $optIdx ?>" required>
                                            <span class="small text-dark font-medium"><?= esc($optText) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer bg-white py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" style="min-height: 44px;" data-bs-dismiss="modal">Batal</button>
                    <div class="d-flex flex-wrap align-items-center gap-2 ws-qz-submit-wrap">
                        <span class="small text-warning-emphasis fw-semibold d-none ws-qz-confirm-hint">Kirim semua jawaban sekarang?</span>
                        <button type="button" class="btn btn-primary px-4 rounded-pill fw-semibold ws-qz-ask-btn" style="min-height: 44px;">
                            <i class="fas fa-paper-plane me-1"></i> Kirim Jawaban Pre-Test
                        </button>
                        <button type="submit" class="btn btn-success px-4 rounded-pill fw-semibold d-none ws-qz-real-submit" style="min-height: 44px;">
                            <i class="fas fa-check me-1"></i> Ya, Kirim Sekarang
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($isRegistrationApproved && $preAttempted && ! empty($preTestAttempt['review'])): ?>
<div class="modal fade" id="modalPreTestReview" tabindex="-1" aria-labelledby="modalPreTestReviewLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header ws-modal-head--navy py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="modalPreTestReviewLabel">Hasil &amp; Pembahasan Pre-Test</h5>
                    <small class="text-white-50">Skor Anda: <strong class="<?= $prePassed ? 'text-warning' : 'text-danger-subtle' ?>"><?= (int) $preTestAttempt['score'] ?> / 100</strong> (<?= (int) $preTestAttempt['correct_count'] ?> dari <?= (int) $preTestAttempt['total_questions'] ?> Benar &bull; Min. Lulus <?= (int) ($preTest['passing_score'] ?? 70) ?>)</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($preTestAttempt['review'] as $rIdx => $rev): ?>
                        <div class="card border rounded-3 p-3 bg-white shadow-none <?= $rev['is_correct'] ? 'border-success' : 'border-danger' ?>">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-start gap-2">
                                    <span class="badge <?= $rev['is_correct'] ? 'bg-success' : 'bg-danger' ?> rounded-pill px-2 py-1 small"><?= $rIdx + 1 ?></span>
                                    <strong class="text-dark"><?= nl2br(esc($rev['question'])) ?></strong>
                                </div>
                                <span class="badge <?= $rev['is_correct'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> rounded-pill px-2 py-1 small">
                                    <?= $rev['is_correct'] ? 'Jawaban Benar' : 'Salah' ?>
                                </span>
                            </div>

                            <div class="ms-4 d-flex flex-column gap-2 mt-2">
                                <?php foreach ($rev['options'] as $oIdx => $oText): ?>
                                    <?php
                                    $isUserChoice    = ($rev['user_answer'] === $oIdx);
                                    $isCorrectChoice = ($rev['correct_answer'] === $oIdx);
                                    $bgClass = 'bg-light';
                                    if ($isCorrectChoice) {
                                        $bgClass = 'bg-success-subtle border-success text-success-emphasis fw-bold';
                                    } elseif ($isUserChoice && ! $rev['is_correct']) {
                                        $bgClass = 'bg-danger-subtle border-danger text-danger-emphasis';
                                    }
                                    ?>
                                    <div class="p-2 rounded-2 border <?= $bgClass ?> small d-flex justify-content-between align-items-center">
                                        <span><?= esc($oText) ?></span>
                                        <?php if ($isCorrectChoice): ?>
                                            <span class="badge bg-success text-white small"><i class="fas fa-check"></i> Kunci Jawaban</span>
                                        <?php elseif ($isUserChoice): ?>
                                            <span class="badge bg-danger text-white small"><i class="fas fa-times"></i> Jawaban Anda</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php if (! empty($rev['explanation'])): ?>
                                <div class="p-2 mt-2 ms-4 rounded-2 bg-light border text-muted small">
                                    <i class="fas fa-lightbulb text-warning me-1"></i> <strong>Pembahasan:</strong> <?= esc($rev['explanation']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer bg-white py-3 px-4">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Tutup Pembahasan</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($isRegistrationApproved && $hasPostTest): ?>
<div class="modal fade" id="modalTakePostTest" tabindex="-1" aria-labelledby="modalTakePostTestLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header ws-modal-head--navy py-3 px-3 px-md-4 flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0 flex-grow-1">
                    <i class="fas fa-award fs-5 text-warning flex-shrink-0"></i>
                    <div class="min-w-0">
                        <h5 class="modal-title h6 fw-bold mb-0 text-truncate" id="modalTakePostTestLabel"><?= esc($postTest['title']) ?></h5>
                        <small class="text-white-50 d-block">Durasi: <?= (int) ($postTest['duration_minutes'] ?? 15) ?> Menit &bull; Passing: <?= (int) ($postTest['passing_score'] ?? 70) ?>%</small>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <span class="badge bg-warning text-dark rounded-pill px-2 py-1 ws-qz-progress" data-total="<?= count($postTest['questions']) ?>">0/<?= count($postTest['questions']) ?> dijawab</span>
                    <span class="badge bg-light text-dark rounded-pill px-2 py-1 font-monospace ws-qz-timer" data-minutes="<?= (int) ($postTest['duration_minutes'] ?? 15) ?>">--:--</span>
                    <button type="button" class="btn-close btn-close-white ms-1" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <form action="<?= route_to($evRoutePrefix . '.event.quiz.submit', $event['slug'] ?: $event['id']) ?>" method="post" class="d-flex flex-column flex-fill overflow-hidden" style="min-height: 0;">
                <?= csrf_field() ?>
                <input type="hidden" name="quiz_type" value="post_test">

                <div class="modal-body p-3 p-md-4 bg-light">
                    <?php if (! empty($postTest['instructions'])): ?>
                        <div class="alert alert-info border-0 rounded-3 small mb-3">
                            <i class="fas fa-info-circle me-1"></i> <?= nl2br(esc($postTest['instructions'])) ?>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($postTest['questions'] as $qIdx => $q): ?>
                            <div class="card border rounded-3 p-3 bg-white shadow-none">
                                <div class="d-flex align-items-start gap-2 mb-2">
                                    <span class="badge bg-info text-white rounded-pill px-2 py-1 small flex-shrink-0"><?= $qIdx + 1 ?></span>
                                    <div class="fw-semibold text-dark"><?= nl2br(esc($q['question'])) ?></div>
                                </div>
                                <div class="ms-0 ms-sm-4 d-flex flex-column gap-2 mt-2">
                                    <?php foreach ($q['options'] as $optIdx => $optText): ?>
                                        <label class="form-check p-2 rounded-2 border bg-light d-flex align-items-center gap-2 cursor-pointer mb-0 ws-qz-option">
                                            <input class="form-check-input ms-1" type="radio" name="answers[<?= esc($q['id']) ?>]" value="<?= $optIdx ?>" required>
                                            <span class="small text-dark font-medium"><?= esc($optText) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="modal-footer bg-white py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" style="min-height: 44px;" data-bs-dismiss="modal">Batal</button>
                    <div class="d-flex flex-wrap align-items-center gap-2 ws-qz-submit-wrap">
                        <span class="small text-warning-emphasis fw-semibold d-none ws-qz-confirm-hint">Kirim semua jawaban Post-Test?</span>
                        <button type="button" class="btn btn-primary px-4 rounded-pill fw-semibold ws-qz-ask-btn" style="min-height: 44px;">
                            <i class="fas fa-paper-plane me-1"></i> Kirim Jawaban Post-Test
                        </button>
                        <button type="submit" class="btn btn-success px-4 rounded-pill fw-semibold d-none ws-qz-real-submit" style="min-height: 44px;">
                            <i class="fas fa-check me-1"></i> Ya, Kirim Sekarang
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if ($isRegistrationApproved && $postAttempted && ! empty($postTestAttempt['review'])): ?>
<div class="modal fade" id="modalPostTestReview" tabindex="-1" aria-labelledby="modalPostTestReviewLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header ws-modal-head--navy py-3 px-4">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="modalPostTestReviewLabel">Hasil &amp; Pembahasan Post-Test</h5>
                    <small class="text-white-50">Skor Anda: <strong class="<?= $postPassed ? 'text-warning' : 'text-danger-subtle' ?>"><?= (int) $postTestAttempt['score'] ?> / 100</strong> (<?= (int) $postTestAttempt['correct_count'] ?> dari <?= (int) $postTestAttempt['total_questions'] ?> Benar &bull; Min. Lulus <?= (int) ($postTest['passing_score'] ?? 70) ?>)</small>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light">
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($postTestAttempt['review'] as $rIdx => $rev): ?>
                        <div class="card border rounded-3 p-3 bg-white shadow-none <?= $rev['is_correct'] ? 'border-success' : 'border-danger' ?>">
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <div class="d-flex align-items-start gap-2">
                                    <span class="badge <?= $rev['is_correct'] ? 'bg-success' : 'bg-danger' ?> rounded-pill px-2 py-1 small"><?= $rIdx + 1 ?></span>
                                    <strong class="text-dark"><?= nl2br(esc($rev['question'])) ?></strong>
                                </div>
                                <span class="badge <?= $rev['is_correct'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> rounded-pill px-2 py-1 small">
                                    <?= $rev['is_correct'] ? 'Jawaban Benar' : 'Salah' ?>
                                </span>
                            </div>

                            <div class="ms-4 d-flex flex-column gap-2 mt-2">
                                <?php foreach ($rev['options'] as $oIdx => $oText): ?>
                                    <?php
                                    $isUserChoice    = ($rev['user_answer'] === $oIdx);
                                    $isCorrectChoice = ($rev['correct_answer'] === $oIdx);
                                    $bgClass = 'bg-light';
                                    if ($isCorrectChoice) {
                                        $bgClass = 'bg-success-subtle border-success text-success-emphasis fw-bold';
                                    } elseif ($isUserChoice && ! $rev['is_correct']) {
                                        $bgClass = 'bg-danger-subtle border-danger text-danger-emphasis';
                                    }
                                    ?>
                                    <div class="p-2 rounded-2 border <?= $bgClass ?> small d-flex justify-content-between align-items-center">
                                        <span><?= esc($oText) ?></span>
                                        <?php if ($isCorrectChoice): ?>
                                            <span class="badge bg-success text-white small"><i class="fas fa-check"></i> Kunci Jawaban</span>
                                        <?php elseif ($isUserChoice): ?>
                                            <span class="badge bg-danger text-white small"><i class="fas fa-times"></i> Jawaban Anda</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>

                            <?php if (! empty($rev['explanation'])): ?>
                                <div class="p-2 mt-2 ms-4 rounded-2 bg-light border text-muted small">
                                    <i class="fas fa-lightbulb text-warning me-1"></i> <strong>Pembahasan:</strong> <?= esc($rev['explanation']) ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer bg-white py-3 px-4">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-4 fw-semibold" data-bs-dismiss="modal">Tutup Pembahasan</button>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (! empty($event['slug'])):
    $isMaskClosedShare = ! empty($isClosedMeetingBlockedInfo) || ($isMeeting && (($event['meeting_access_type'] ?? 'open') === 'closed') && ! $isRegistrationApproved);
    $shareEventSafe    = $isMaskClosedShare ? array_merge($event, ['location' => '', 'summary' => '', 'meeting_url' => '']) : $event;
    $sharePlatformSafe = $isMaskClosedShare ? ['noun' => 'Rapat Tertutup (Akses Terbatas)'] : ($meetingPlatform ?? null);
?>
    <?= view('landing/components/_event_share_caption_modal', [
        'modalId'         => 'wsUserShareCaptionModal',
        'event'           => $shareEventSafe,
        'shareUrl'        => site_url('event/' . $event['slug']),
        'meetingPlatform' => $sharePlatformSafe,
    ]) ?>
<?php endif; ?>

<div class="modal fade" id="wsVbgPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-fullscreen-sm-down modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow overflow-hidden">
            <div class="modal-header ws-modal-head--navy py-2 px-3 px-md-4">
                <h5 class="modal-title h6 fw-bold mb-0" id="wsVbgPreviewTitle">Virtual Background</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-2 bg-dark text-center d-flex align-items-center justify-content-center">
                <img id="wsVbgPreviewImg" src="" alt="Virtual Background" class="img-fluid rounded-2" style="max-height: 75vh; object-fit: contain;">
            </div>
            <div class="modal-footer bg-white py-2 px-3 px-md-4 d-flex justify-content-between gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" style="min-height: 44px;" data-bs-dismiss="modal">Tutup</button>
                <a id="wsVbgPreviewDl" href="#" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold d-inline-flex align-items-center" style="min-height: 44px;">
                    <iconify-icon icon="solar:download-minimalistic-bold-duotone" class="me-1"></iconify-icon>Unduh Gambar
                </a>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (document.getElementById('wsEvRoomStickyDock')) {
        document.body.classList.add('has-ws-sticky-dock');
    }
    var cdWrap = document.getElementById('wsEvRoomCountdown');
    var cdVal  = document.getElementById('wsEvRoomCountdownVal');
    if (cdWrap && cdVal) {
        var targetMs = parseInt(cdWrap.getAttribute('data-target-ts') || '0', 10) * 1000;
        var tickRoomCd = function () {
            var diff = targetMs - Date.now();
            if (diff <= 0) {
                cdVal.textContent = 'Segera dimulai';
                return false;
            }
            var d = Math.floor(diff / 86400000);
            var h = Math.floor((diff % 86400000) / 3600000);
            var m = Math.floor((diff % 3600000) / 60000);
            var s = Math.floor((diff % 60000) / 1000);
            cdVal.textContent = (d > 0 ? d + 'h ' : '') + String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
            return true;
        };
        if (tickRoomCd()) {
            var cdInt = setInterval(function () { if (!tickRoomCd()) clearInterval(cdInt); }, 1000);
        }
    }
    var stepperEl = document.getElementById('wsEvRoomStepper');
    if (stepperEl) {
        var activeStep = stepperEl.querySelector('.wsp-ev-step--active, .wsp-ev-step--warn');
        if (activeStep && typeof activeStep.scrollIntoView === 'function') {
            activeStep.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'center' });
        }
    }
    var vbgModalEl = document.getElementById('wsVbgPreviewModal');
    if (vbgModalEl && typeof bootstrap !== 'undefined') {
        document.addEventListener('click', function (ev) {
            var trg = ev.target && ev.target.closest ? ev.target.closest('.ws-vbg-preview-trigger') : null;
            if (!trg) return;
            ev.preventDefault();
            var tEl = document.getElementById('wsVbgPreviewTitle');
            var iEl = document.getElementById('wsVbgPreviewImg');
            var dEl = document.getElementById('wsVbgPreviewDl');
            if (tEl) tEl.textContent = trg.dataset.title || 'Virtual Background';
            if (iEl) iEl.src = trg.dataset.src || '';
            if (dEl) dEl.href = trg.dataset.dl || '#';
            bootstrap.Modal.getOrCreateInstance(vbgModalEl).show();
        });
        vbgModalEl.addEventListener('hidden.bs.modal', function () {
            var iEl = document.getElementById('wsVbgPreviewImg');
            if (iEl) iEl.src = '';
        });
    }
    document.querySelectorAll('#modalTakePreTest, #modalTakePostTest').forEach(function (modalEl) {
        var progressBadge = modalEl.querySelector('.ws-qz-progress');
        var timerBadge = modalEl.querySelector('.ws-qz-timer');
        var qzForm = modalEl.querySelector('form');
        var askBtn = modalEl.querySelector('.ws-qz-ask-btn');
        var realSubBtn = modalEl.querySelector('.ws-qz-real-submit');
        var confirmHint = modalEl.querySelector('.ws-qz-confirm-hint');
        var total = parseInt(progressBadge?.dataset.total || '0', 10);
        var durationMin = parseInt(timerBadge?.dataset.minutes || '15', 10);
        var left = Math.max(60, durationMin * 60);
        var warnThreshold = Math.min(60, Math.floor(left / 2));
        var timerId = null;
        var isSubmitting = false;

        function resetInlineConfirm() {
            if (isSubmitting) return;
            if (askBtn) askBtn.classList.remove('d-none');
            if (realSubBtn) realSubBtn.classList.add('d-none');
            if (confirmHint) confirmHint.classList.add('d-none');
        }
        if (askBtn && realSubBtn && qzForm) {
            askBtn.addEventListener('click', function () {
                if (typeof qzForm.reportValidity === 'function' && !qzForm.reportValidity()) {
                    return;
                }
                askBtn.classList.add('d-none');
                realSubBtn.classList.remove('d-none');
                if (confirmHint) confirmHint.classList.remove('d-none');
            });
            qzForm.addEventListener('submit', function (ev) {
                if (isSubmitting) {
                    ev.preventDefault();
                    return;
                }
                isSubmitting = true;
                realSubBtn.disabled = true;
                realSubBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Mengirim...';
            });
        }

        function updateProgress() {
            resetInlineConfirm();
            var groups = new Set();
            modalEl.querySelectorAll('input[type="radio"]:checked').forEach(function (inp) {
                groups.add(inp.name);
            });
            modalEl.querySelectorAll('label.form-check').forEach(function (lbl) {
                var r = lbl.querySelector('input[type="radio"]');
                lbl.classList.toggle('border-primary', !!(r && r.checked));
                lbl.classList.toggle('bg-primary-subtle', !!(r && r.checked));
                lbl.classList.toggle('bg-light', !(r && r.checked));
            });
            if (progressBadge) {
                progressBadge.textContent = groups.size + '/' + total + ' dijawab';
                progressBadge.className = 'badge rounded-pill px-2 py-1 ws-qz-progress ' + (groups.size >= total && total > 0 ? 'bg-success text-white' : 'bg-warning text-dark');
            }
        }

        modalEl.addEventListener('change', updateProgress);
        modalEl.addEventListener('hidden.bs.modal', function () {
            if (timerId) {
                clearInterval(timerId);
                timerId = null;
            }
            resetInlineConfirm();
        });
        modalEl.addEventListener('shown.bs.modal', function () {
            var oldExp = modalEl.querySelector('.ws-qz-expired-alert');
            if (oldExp && left > 0) oldExp.remove();
            updateProgress();
            if (!timerBadge || timerId) return;
            function tick() {
                var m = Math.floor(left / 60);
                var s = left % 60;
                if (left <= 0) {
                    timerBadge.textContent = '00:00 · Habis';
                    timerBadge.className = 'badge rounded-pill px-2 py-1 font-monospace ws-qz-timer bg-danger text-white';
                    var mb = modalEl.querySelector('.modal-body');
                    if (mb && !mb.querySelector('.ws-qz-expired-alert')) {
                        var ex = document.createElement('div');
                        ex.className = 'alert alert-warning border-0 rounded-3 small mb-3 ws-qz-expired-alert';
                        ex.innerHTML = '<i class="fas fa-clock me-1"></i><strong>Waktu Pengerjaan Telah Habis.</strong> Silakan periksa dan segera kirimkan jawaban Anda.';
                        mb.insertBefore(ex, mb.firstChild);
                    }
                    clearInterval(timerId);
                    timerId = null;
                    return;
                }
                timerBadge.textContent = String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
                timerBadge.className = 'badge rounded-pill px-2 py-1 font-monospace ws-qz-timer ' + (left <= warnThreshold ? 'bg-danger text-white' : 'bg-light text-dark');
                left--;
            }
            tick();
            timerId = setInterval(tick, 1000);
        });
    });
});
</script>

<?= $this->endSection() ?>
