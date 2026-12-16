<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$events               = $events ?? [];
$historyEvents        = $historyEvents ?? [];
$pendingEvents        = $pendingEvents ?? [];
$attendanceEvents     = $attendanceEvents ?? [];
$openAttendanceEvents = $openAttendanceEvents ?? [];
$certificateEvents    = $certificateEvents ?? [];
$isTrainerCtx         = str_starts_with(ltrim(uri_string(), '/'), 'workspace/trainer');
$evDetailRouteName    = $isTrainerCtx ? 'workspace.trainer.event.detail' : 'workspace.participant.event.detail';
$evAttRouteName       = $isTrainerCtx ? 'workspace.trainer.attendance' : 'workspace.participant.attendance';

$fmtEventLatestTs = static function (array $row): int {
    foreach ([$row['start_at'] ?? null, $row['event_created_at'] ?? null, $row['registered_at'] ?? null] as $dt) {
        if (! empty($dt) && is_string($dt)) {
            $ts = strtotime($dt);
            if ($ts !== false) {
                return $ts;
            }
        }
    }
    return (int) ($row['event_id'] ?? 0);
};

$renderEventCard = static function (array $ev, string $context = 'all') use ($fmtEventLatestTs): string {
    $isTrainerRoute   = str_starts_with(ltrim(uri_string(), '/'), 'workspace/trainer');
    $detailRouteName  = $isTrainerRoute ? 'workspace.trainer.event.detail' : 'workspace.participant.event.detail';
    $now              = time();
    $eventId    = (int) ($ev['event_id'] ?? 0);
    $startAt    = ! empty($ev['start_at']) ? strtotime($ev['start_at']) : $now;
    $endAt      = ! empty($ev['end_at']) ? strtotime($ev['end_at']) : $now;
    $regStatus  = strtolower((string) ($ev['registration_status'] ?? 'registered'));
    $isApproved = $ev['is_approved'] ?? in_array($regStatus, ['registered', 'confirmed', 'attended', 'present', 'completed', 'promoted'], true);
    $isPending  = ! empty($ev['is_pending_approval']) || in_array($regStatus, ['waitlisted', 'waitlist', 'waiting', 'pending'], true);
    $isFinished = ! empty($ev['is_finished']) || (($ev['event_status'] ?? '') === 'finished' || $endAt < $now);
    $isOngoing  = ! empty($ev['is_ongoing']) || (! $isFinished && $startAt <= $now && $endAt >= $now);

    $isEventCancelled = ! empty($ev['is_event_cancelled']) || strtolower((string) ($ev['event_status'] ?? '')) === 'cancelled';
    $isSelfPacedActive = ! $isEventCancelled && ! empty($ev['is_self_paced_active']);

    if ($isEventCancelled) {
        $statusClass = 'bg-danger text-white';
        $statusLabel = 'Acara Dibatalkan';
    } elseif ($isPending) {
        $statusClass = 'bg-warning text-dark';
        $statusLabel = 'Pending';
    } elseif ($regStatus === 'cancelled') {
        $statusClass = 'bg-secondary text-white';
        $statusLabel = 'Dibatalkan';
    } elseif ($regStatus === 'no_show') {
        $statusClass = 'bg-danger text-white';
        $statusLabel = 'Tidak Hadir';
    } elseif ($regStatus === 'rejected') {
        $statusClass = 'bg-danger text-white';
        $statusLabel = 'Ditolak';
    } elseif ($isSelfPacedActive) {
        $statusClass = 'bg-primary text-white';
        $statusLabel = 'Mandiri Buka';
    } elseif ($isFinished) {
        $statusClass = 'bg-primary text-white';
        $statusLabel = 'Selesai';
    } elseif ($isOngoing) {
        $statusClass = 'bg-success text-white';
        $statusLabel = 'Berlangsung';
    } else {
        $statusClass = 'bg-info text-dark';
        $statusLabel = 'Terjadwal';
    }

    $modeRaw   = strtolower((string) ($ev['mode'] ?? 'online'));
    $modeLabel = match ($modeRaw) {
        'offline', 'tatap_muka' => 'Offline',
        'hybrid'                => 'Hybrid',
        default                 => 'Online',
    };

    $detailUrl = route_to($detailRouteName, (string) ($ev['slug'] ?: $eventId));
    $coverUrl  = $ev['cover_url'] ?? (! empty($ev['cover_file_id'])
        ? site_url('file/' . (int) $ev['cover_file_id'])
        : (! empty($ev['cover_path']) ? (str_starts_with((string) $ev['cover_path'], 'http') ? $ev['cover_path'] : base_url($ev['cover_path'])) : null));

    $typeRaw     = strtolower((string) ($ev['type'] ?? 'webinar'));
    $isRapatCard = (($ev['event_category'] ?? 'event') === 'rapat');
    $searchBlob  = strtolower(($ev['title'] ?? '') . ' ' . $typeRaw . ' ' . ($ev['location'] ?? ''));
    $latestTs    = $fmtEventLatestTs($ev);

    ob_start();
    ?>
    <article class="wsp-class-card ws-paginated-item ws-event-card-item"
             data-title="<?= esc($searchBlob) ?>"
             data-category="<?= $isRapatCard ? 'rapat' : 'event' ?>"
             data-mode="<?= esc($modeRaw) ?>"
             data-type="<?= esc($typeRaw) ?>"
             data-latest="<?= $latestTs ?>"
             data-event-id="<?= $eventId ?>"
             data-name="<?= esc($ev['title'] ?? '') ?>">
        <div class="wsp-class-card__cover">
            <?php if (! empty($coverUrl)): ?>
                <img src="<?= esc($coverUrl) ?>"
                     alt="<?= esc($ev['title'] ?? 'Event') ?>"
                     onerror="this.style.display='none';">
            <?php endif; ?>
            <div class="wsp-class-card__scrim"></div>
            <div class="wsp-class-card__top-tags">
                <span class="badge <?= $statusClass ?> rounded-pill px-2 py-1 fw-bold" style="font-size: 10px;">
                    <?= esc($statusLabel) ?>
                </span>
                <span class="badge bg-dark bg-opacity-50 text-white border border-white border-opacity-25 rounded-pill px-2 py-1" style="font-size: 10px;">
                    <?= esc($modeLabel) ?>
                </span>
            </div>
            <span class="wsp-class-card__code"><?= esc(($ev['event_category'] ?? 'event') === 'rapat' ? 'RAPAT' : strtoupper($ev['type'] ?? 'EVENT')) ?></span>
            <?php if (! empty($ev['has_attended'])): ?>
                <span class="wsp-card-pct-pill text-success-emphasis" style="background: rgba(220, 252, 231, 0.94); color: #15803d !important;">Hadir</span>
            <?php elseif ($isApproved && ! empty($ev['is_presensi_active'])): ?>
                <span class="wsp-card-pct-pill">Presensi Buka</span>
            <?php elseif ($isApproved && $isSelfPacedActive && empty($ev['certificate_id'])): ?>
                <span class="wsp-card-pct-pill" style="background: rgba(219, 234, 254, 0.95); color: #1d4ed8 !important;">Mandiri</span>
            <?php endif; ?>
        </div>

        <div class="wsp-class-card__body">
            <div class="min-w-0">
                <h2 class="wsp-class-card__title">
                    <a href="<?= $detailUrl ?>" class="text-decoration-none text-reset"><?= esc($ev['title'] ?? 'Event') ?></a>
                </h2>
                <?php $isCardClosedBlocked = (($ev['event_category'] ?? 'event') === 'rapat') && (($ev['meeting_access_type'] ?? 'open') === 'closed') && ! $isApproved; ?>
                <div class="wsp-class-card__course mt-1">
                    <iconify-icon icon="solar:map-point-bold-duotone" class="text-danger flex-shrink-0"></iconify-icon>
                    <span>
                        <?php if ($isCardClosedBlocked): ?>
                            Lokasi Dilindungi (Butuh Kode/QR)
                        <?php else: ?>
                            <?= ! empty($ev['location']) ? esc($ev['location']) : esc($modeRaw === 'online' ? ($ev['platform_noun'] ?? 'Daring / Platform Online') : ($modeLabel . ' Terjadwal')) ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>

            <div class="wsp-card-inline-meta">
                <span>
                    <iconify-icon icon="solar:calendar-linear" class="text-primary"></iconify-icon>
                    <?php $mShCard = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des']; ?>
                    <?= esc(date('d', $startAt) . ' ' . ($mShCard[(int) date('n', $startAt)] ?? date('M', $startAt)) . ' ' . date('y', $startAt)) ?> &middot; <?= esc(date('H:i', $startAt)) ?>
                </span>
                <?php if (! empty($ev['certificate_status']) && $ev['certificate_status'] === 'issued'): ?>
                    <span class="text-success fw-semibold">Sertifikat</span>
                <?php endif; ?>
            </div>

            <div class="wsp-class-card__actions">
                <?php if ($isApproved && ! empty($ev['is_presensi_active']) && empty($ev['has_attended'])): ?>
                    <a href="<?= $detailUrl ?>#presensi" class="btn btn-success btn-sm flex-grow-1 shadow-xs">
                        <iconify-icon icon="solar:qr-code-bold-duotone"></iconify-icon>
                        <span>Presensi</span>
                    </a>
                <?php elseif (! empty($ev['certificate_id']) && ($ev['certificate_status'] ?? '') === 'issued'): ?>
                    <a href="<?= route_to('workspace.participant.certificate.download', (string) $ev['certificate_id']) ?>" class="btn btn-success btn-sm flex-grow-1">
                        <iconify-icon icon="solar:download-minimalistic-bold-duotone"></iconify-icon>
                        <span>Sertifikat</span>
                    </a>
                <?php elseif ($isApproved && $isSelfPacedActive): ?>
                    <a href="<?= $detailUrl ?>" class="btn btn-primary btn-sm flex-grow-1">
                        <iconify-icon icon="solar:play-circle-bold-duotone"></iconify-icon>
                        <span>Pelajari Mandiri</span>
                    </a>
                <?php else: ?>
                    <a href="<?= $detailUrl ?>" class="btn <?= $isApproved && ! $isEventCancelled ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm flex-grow-1">
                        <iconify-icon icon="<?= $isApproved && ! $isEventCancelled ? 'solar:login-3-bold-duotone' : 'solar:clock-circle-linear' ?>"></iconify-icon>
                        <span><?= $isEventCancelled ? 'Lihat Info' : ($isApproved ? ($isRapatCard ? 'Masuk Rapat' : 'Masuk Event') : 'Cek Status') ?></span>
                    </a>
                <?php endif; ?>
                <?php if (! $isFinished && ! $isEventCancelled && ! empty($ev['slug'])): ?>
                    <a href="<?= route_to('public.events.ics', $ev['slug']) ?>" class="btn btn-outline-secondary btn-sm" title="Unduh Jadwal (.ics)">
                        <iconify-icon icon="solar:calendar-add-bold-duotone"></iconify-icon>
                    </a>
                <?php endif; ?>
                <a href="<?= $detailUrl ?>" class="btn btn-outline-secondary btn-sm" title="<?= $isRapatCard ? 'Detail Rapat' : 'Detail Event' ?>">
                    <iconify-icon icon="solar:info-circle-linear"></iconify-icon>
                </a>
            </div>
        </div>
    </article>
    <?php
    return (string) ob_get_clean();
};
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero Banner -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($pageTitle ?? 'Event Saya') ?></h1>
                <p class="wsp-hero__desc">
                    <?= esc($sectionContent['description'] ?? 'Daftar seminar, workshop, webinar, dan bimbingan teknis yang Anda ikuti.') ?>
                </p>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= site_url('event') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:magnifer-bold-duotone"></iconify-icon>
                    <span>Cari Event Baru</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Focused High-Contrast 1-Line Presensi Check-in Bar -->
    <section class="wsp-checkin-box" aria-label="Presensi Cepat Event">
        <div class="wsp-checkin-box__inner">
            <div class="wsp-checkin-box__lead">
                <span class="wsp-checkin-box__icon">
                    <iconify-icon icon="solar:qr-code-bold-duotone"></iconify-icon>
                </span>
                <div class="min-w-0">
                    <h2 class="wsp-checkin-box__title">Presensi Cepat / Masuk Rapat</h2>
                    <p class="wsp-checkin-box__desc">Masukkan kode presensi event (BGW-EVT-...) atau Kode Rapat Tertutup (RPT-...) dari penyelenggara.</p>
                </div>
            </div>

            <form action="<?= route_to($isTrainerCtx ? 'workspace.trainer.attendance.checkin' : 'workspace.participant.attendance.checkin') ?>" method="post" class="wsp-checkin-box__form">
                <?= csrf_field() ?>
                <div class="wsp-checkin-input-wrap">
                    <iconify-icon icon="solar:key-minimalistic-square-bold-duotone"></iconify-icon>
                    <input type="text"
                           name="attendance_code"
                           class="wsp-checkin-input"
                           placeholder="Kode presensi (BGW-EVT-...) / Kode Rapat (RPT-...)"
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

    <!-- Compact Mobile 2x2 Quick Tab KPI Cards (< 768px) -->
    <div class="row g-2 d-md-none mb-2">
        <div class="col-6">
            <button type="button" class="w-100 text-start border rounded-4 bg-white p-2 px-3 shadow-2xs js-ws-ev-quick-tab" data-tab-btn="#tab-semua-ev-btn">
                <span class="d-block small text-muted" style="font-size: 11px;">Total Event</span>
                <strong class="fs-5 text-navy"><?= count($events) ?></strong>
            </button>
        </div>
        <div class="col-6">
            <button type="button" class="w-100 text-start border rounded-4 bg-white p-2 px-3 shadow-2xs js-ws-ev-quick-tab" data-tab-btn="#tab-presensi-ev-btn">
                <span class="d-block small text-muted" style="font-size: 11px;">Presensi</span>
                <strong class="fs-5 text-success"><?= count($attendanceEvents) ?></strong>
            </button>
        </div>
        <div class="col-6">
            <button type="button" class="w-100 text-start border rounded-4 bg-white p-2 px-3 shadow-2xs js-ws-ev-quick-tab" data-tab-btn="#tab-pending-ev-btn">
                <span class="d-block small text-muted" style="font-size: 11px;">Approval</span>
                <strong class="fs-5 text-warning-emphasis"><?= count($pendingEvents) ?></strong>
            </button>
        </div>
        <div class="col-6">
            <button type="button" class="w-100 text-start border rounded-4 bg-white p-2 px-3 shadow-2xs js-ws-ev-quick-tab" data-tab-btn="#tab-sertifikat-ev-btn">
                <span class="d-block small text-muted" style="font-size: 11px;">Sertifikat</span>
                <strong class="fs-5 text-primary"><?= count($certificateEvents) ?></strong>
            </button>
        </div>
    </div>

    <?php if (! empty($invitedPendingMeetings)): ?>
        <div class="wsh-panel p-3 mb-3 border border-primary-subtle bg-primary-subtle bg-opacity-10">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                <h2 class="h6 fw-bold text-navy mb-0">
                    <i class="fas fa-envelope-open-text text-primary me-2"></i>Undangan Rapat Kedinasan Anda (<?= count($invitedPendingMeetings) ?>)
                </h2>
                <span class="badge bg-primary text-white rounded-pill">Identitas Terdaftar (User / OPD)</span>
            </div>
            <div class="row g-2">
                <?php foreach ($invitedPendingMeetings as $invMtg):
                    $isClosedInv = ($invMtg['meeting_access_type'] ?? 'open') === 'closed';
                ?>
                    <div class="col-md-6">
                        <div class="p-2 px-3 rounded-3 bg-white border d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="min-w-0">
                                <div class="fw-bold small text-navy text-truncate"><?= esc($invMtg['title']) ?></div>
                                <div class="text-muted" style="font-size: 11px;">
                                    <?= ! empty($invMtg['start_at']) ? date('d M Y H:i', strtotime((string) $invMtg['start_at'])) . ' WIB' : '-' ?>
                                    &middot; <?= ($invMtg['invited_via'] ?? '') === 'opd' ? 'Undangan OPD' : 'Undangan Individu' ?>
                                    <?php if ($isClosedInv): ?> &middot; <span class="text-warning-emphasis fw-semibold"><i class="fas fa-lock"></i> Tertutup</span><?php endif; ?>
                                </div>
                            </div>
                            <a href="<?= site_url('event/' . $invMtg['slug']) ?>" class="btn btn-primary btn-xs rounded-pill px-3 fw-semibold flex-shrink-0">
                                <?= $isClosedInv ? 'Masukkan Kode Rapat' : 'Masuk Rapat' ?>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($openAttendanceEvents !== []): ?>
        <div class="alert alert-success border border-success-subtle rounded-4 shadow-xs d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3">
            <div class="d-flex align-items-center gap-2 small">
                <iconify-icon icon="solar:qr-code-bold-duotone" class="fs-4 text-success flex-shrink-0"></iconify-icon>
                <div>
                    <strong class="text-success-emphasis">Presensi Sedang Dibuka!</strong>
                    <span class="text-muted">Anda terdaftar di <?= count($openAttendanceEvents) ?> agenda yang membuka check-in:</span>
                    <?php foreach (array_slice($openAttendanceEvents, 0, 2) as $oeIdx => $oe): ?>
                        <?= $oeIdx > 0 ? ', ' : '' ?><a href="<?= route_to($evDetailRouteName, (string) ($oe['slug'] ?: $oe['event_id'])) ?>#presensi" class="fw-bold text-success-emphasis text-decoration-underline"><?= esc($oe['title']) ?></a>
                    <?php endforeach; ?>
                </div>
            </div>
            <a href="<?= route_to($evDetailRouteName, (string) ($openAttendanceEvents[0]['slug'] ?: $openAttendanceEvents[0]['event_id'])) ?>#presensi" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold">
                Check-In Sekarang
            </a>
        </div>
    <?php endif; ?>

    <!-- 3. Unified Single Toolbar: Tabs + Search + Mode + Sort -->
    <div class="wsp-unified-bar wsp-unified-bar--sticky">
        <ul class="nav wsp-tabs" id="eventTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-semua-ev-btn" data-bs-toggle="tab" data-bs-target="#tab-semua-ev" aria-controls="tab-semua-ev" aria-selected="true" type="button" role="tab">
                    <iconify-icon icon="solar:widget-2-bold-duotone"></iconify-icon>
                    <span>Semua Event</span>
                    <span class="wsp-tab-count"><?= count($events) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-selesai-ev-btn" data-bs-toggle="tab" data-bs-target="#tab-selesai-ev" aria-controls="tab-selesai-ev" aria-selected="false" type="button" role="tab">
                    <iconify-icon icon="solar:cup-star-bold-duotone"></iconify-icon>
                    <span>Selesai</span>
                    <span class="wsp-tab-count"><?= count($historyEvents) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-pending-ev-btn" data-bs-toggle="tab" data-bs-target="#tab-pending-ev" aria-controls="tab-pending-ev" aria-selected="false" type="button" role="tab">
                    <iconify-icon icon="solar:hourglass-bold-duotone"></iconify-icon>
                    <span>Menunggu Approval</span>
                    <span class="wsp-tab-count"><?= count($pendingEvents) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-presensi-ev-btn" data-bs-toggle="tab" data-bs-target="#tab-presensi-ev" aria-controls="tab-presensi-ev" aria-selected="false" type="button" role="tab">
                    <iconify-icon icon="solar:user-check-bold-duotone"></iconify-icon>
                    <span>Presensi</span>
                    <span class="wsp-tab-count"><?= count($attendanceEvents) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-sertifikat-ev-btn" data-bs-toggle="tab" data-bs-target="#tab-sertifikat-ev" aria-controls="tab-sertifikat-ev" aria-selected="false" type="button" role="tab">
                    <iconify-icon icon="solar:medal-ribbons-star-bold-duotone"></iconify-icon>
                    <span>Sertifikat</span>
                    <span class="wsp-tab-count"><?= count($certificateEvents) ?></span>
                </button>
            </li>
        </ul>

        <div class="wsp-unified-bar__filters" id="wsEventFilterGroup">
            <div class="d-flex align-items-center gap-2 w-100 d-md-contents">
                <div class="wsp-search-wrap flex-grow-1">
                    <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                    <input type="text" id="wsEventSearchInput" class="form-control" placeholder="Cari judul atau lokasi event/rapat...">
                </div>
                <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 d-md-none flex-shrink-0" style="min-height: 40px;" data-bs-toggle="collapse" data-bs-target="#wsEventSelectFilters" aria-expanded="false" aria-controls="wsEventSelectFilters">
                    <i class="fas fa-sliders-h me-1"></i>Filter
                </button>
            </div>
            <div class="collapse d-md-flex flex-wrap gap-2 w-100 w-md-auto mt-2 mt-md-0" id="wsEventSelectFilters">
                <select id="wsEventCategorySelect" class="form-select wsp-sort-select" aria-label="Filter kategori">
                    <option value="all" selected>Semua Kategori</option>
                    <option value="event">Event Umum</option>
                    <option value="rapat">Rapat Kedinasan</option>
                </select>
                <select id="wsEventTypeSelect" class="form-select wsp-sort-select" aria-label="Filter tipe event">
                    <option value="all" selected>Semua Tipe</option>
                    <option value="webinar">Webinar</option>
                    <option value="bimtek">Bimtek</option>
                    <option value="workshop">Workshop</option>
                    <option value="sosialisasi">Sosialisasi</option>
                    <option value="seminar">Seminar</option>
                    <option value="pelatihan">Pelatihan</option>
                    <option value="rakor">Rapat Koordinasi</option>
                    <option value="rapat_koordinasi">Rapat Koordinasi (Kedinasan)</option>
                    <option value="rapat_internal">Rapat Internal</option>
                    <option value="rapat_pimpinan">Rapat Pimpinan</option>
                    <option value="rapat_evaluasi">Rapat Evaluasi</option>
                    <option value="rapat_pembahasan">Rapat Pembahasan</option>
                    <option value="rapat_kedinasan">Rapat Kedinasan Lainnya</option>
                    <option value="klinik">Klinik Pengadaan</option>
                </select>
                <select id="wsEventModeSelect" class="form-select wsp-sort-select" aria-label="Filter mode event">
                    <option value="all" selected>Semua Mode</option>
                    <option value="online">Online</option>
                    <option value="offline">Offline</option>
                    <option value="hybrid">Hybrid</option>
                </select>
                <select id="wsEventSortSelect" class="form-select wsp-sort-select" aria-label="Urutkan event">
                    <option value="latest-desc" selected>Event Terbaru</option>
                    <option value="name-asc">Judul Event (A-Z)</option>
                    <option value="oldest-asc">Event Terlama</option>
                </select>
                <button type="button" id="wsEventResetBtn" class="btn btn-sm btn-outline-secondary rounded-3 d-none" title="Reset Pencarian & Filter">
                    <i class="fas fa-times me-1"></i>Reset
                </button>
            </div>
        </div>
    </div>

    <!-- 4. Tab Panes (4 Cards x 3 Rows = 12 Cards/Page) -->
    <div class="tab-content" id="eventTabContent">
        <!-- TAB 1: SEMUA EVENT (NO STATUS FILTER) -->
        <div class="tab-pane fade show active" id="tab-semua-ev" role="tabpanel">
            <?php if ($events === []): ?>
                <div class="wsp-empty-state">
                    <div class="mb-2" style="font-size: 46px; color: #0c5aa6;">
                        <iconify-icon icon="solar:calendar-mark-bold-duotone"></iconify-icon>
                    </div>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Belum Ada Event Terdaftar</h2>
                    <p class="text-muted small mx-auto mb-3" style="max-width: 440px;">
                        Anda belum mendaftar pada seminar, workshop, webinar, atau bimbingan teknis apa pun.
                    </p>
                    <a href="<?= site_url('event') ?>" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        Jelajahi Event Baru
                    </a>
                </div>
            <?php else: ?>
                <div class="wsp-class-grid wsp-class-grid--quad ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($events as $ev): ?>
                        <?= $renderEventCard($ev, 'all') ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB 2: SELESAI -->
        <div class="tab-pane fade" id="tab-selesai-ev" role="tabpanel">
            <?php if ($historyEvents === []): ?>
                <div class="wsp-empty-state">
                    <div class="mb-2" style="font-size: 46px; color: #059669;">
                        <iconify-icon icon="solar:cup-star-bold-duotone"></iconify-icon>
                    </div>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Belum Ada Event Selesai</h2>
                    <p class="text-muted small mb-0">Event yang telah selesai atau telah Anda hadiri akan tersimpan di sini sebagai arsip.</p>
                </div>
            <?php else: ?>
                <div class="wsp-class-grid wsp-class-grid--quad ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($historyEvents as $ev): ?>
                        <?= $renderEventCard($ev, 'finished') ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB 3: MENUNGGU APPROVAL -->
        <div class="tab-pane fade" id="tab-pending-ev" role="tabpanel">
            <?php if ($pendingEvents === []): ?>
                <div class="wsp-empty-state">
                    <div class="mb-2" style="font-size: 46px; color: #d97706;">
                        <iconify-icon icon="solar:hourglass-bold-duotone"></iconify-icon>
                    </div>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Tidak Ada Pendaftaran Menunggu Approval</h2>
                    <p class="text-muted small mb-0">Seluruh pengajuan pendaftaran event Anda telah diproses oleh panitia.</p>
                </div>
            <?php else: ?>
                <div class="wsp-class-grid wsp-class-grid--quad ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($pendingEvents as $ev): ?>
                        <?= $renderEventCard($ev, 'pending') ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB 4: PRESENSI SAYA -->
        <div class="tab-pane fade" id="tab-presensi-ev" role="tabpanel">
            <div class="wsp-panel">
                <div class="wsp-panel__head">
                    <div>
                        <h2 class="wsp-panel__title">Daftar Kehadiran Event</h2>
                        <span class="small text-muted">Riwayat presensi resmi yang tercatat untuk akun Anda</span>
                    </div>
                    <a href="<?= route_to($evAttRouteName) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                        Buka Halaman Presensi
                    </a>
                </div>

                <div class="alert alert-light border small text-muted mb-3">
                    <i class="fas fa-info-circle text-primary me-1"></i>Daftar undangan rapat aktif Anda ditampilkan pada panel <strong>Undangan Rapat Kedinasan</strong> di bagian atas halaman ini.
                </div>

    <?php if ($openAttendanceEvents !== []): ?>
                    <div class="mb-3 p-3 rounded-3 bg-success-subtle border border-success-subtle">
                        <div class="small fw-bold text-success-emphasis mb-2">
                            <i class="fas fa-door-open me-1"></i>Presensi Sedang Dibuka (Belum Check-In)
                        </div>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($openAttendanceEvents as $oe): ?>
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 bg-white rounded-3 border">
                                    <div class="min-w-0">
                                        <strong class="small d-block text-navy text-truncate"><?= esc($oe['title']) ?></strong>
                                        <small class="text-muted"><?= ! empty($oe['start_at']) ? date('d M Y, H:i', strtotime($oe['start_at'])) . ' WIB' : '' ?></small>
                                    </div>
                                    <a href="<?= route_to($evDetailRouteName, (string) ($oe['slug'] ?: $oe['event_id'])) ?>#presensi" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold">
                                        Isi Presensi
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($attendanceEvents === []): ?>
                    <div class="text-center py-4 text-muted small">
                        Belum ada catatan presensi event yang tercatat untuk akun Anda.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 ws-mob-card-table" data-ws-title="Daftar Kehadiran Event">
                            <thead class="table-light">
                                <tr>
                                    <th class="small text-uppercase text-muted">Judul Event</th>
                                    <th class="small text-uppercase text-muted">Pelaksanaan</th>
                                    <th class="small text-uppercase text-muted">Status</th>
                                    <th class="small text-uppercase text-muted">Waktu Check-in</th>
                                    <th class="small text-uppercase text-muted text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($attendanceEvents as $att): ?>
                                    <tr>
                                        <td data-label="Judul Event">
                                            <strong class="d-block" style="color: #082f5c;"><?= esc($att['title']) ?></strong>
                                            <small class="text-muted"><?= esc(strtoupper($att['type'] ?? 'EVENT')) ?></small>
                                        </td>
                                        <td data-label="Pelaksanaan" data-order="<?= ! empty($att['start_at']) ? strtotime((string) $att['start_at']) : 0 ?>">
                                            <span class="d-block text-dark"><?= esc(date('d M Y', strtotime($att['start_at']))) ?></span>
                                            <small class="text-muted"><?= esc(date('H:i', strtotime($att['start_at']))) ?> WIB</small>
                                        </td>
                                        <td data-label="Status">
                                            <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 fw-semibold">Hadir (Terverifikasi)</span>
                                        </td>
                                        <td data-label="Waktu Check-in" class="text-muted small" data-order="<?= ! empty($att['attendance_recorded_at']) ? strtotime((string) $att['attendance_recorded_at']) : 0 ?>">
                                            <?= ! empty($att['attendance_recorded_at']) ? esc(date('d/m/Y H:i', strtotime($att['attendance_recorded_at']))) . ' WIB' : '-' ?>
                                        </td>
                                        <td data-label="Aksi" class="text-end">
                                            <a href="<?= route_to($evDetailRouteName, (string) ($att['slug'] ?: $att['event_id'])) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                                Detail
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- TAB 5: SERTIFIKAT EVENT -->
        <div class="tab-pane fade" id="tab-sertifikat-ev" role="tabpanel">
            <?php if ($certificateEvents === []): ?>
                <div class="wsp-empty-state">
                    <div class="mb-2" style="font-size: 46px; color: #059669;">
                        <iconify-icon icon="solar:medal-ribbons-star-bold-duotone"></iconify-icon>
                    </div>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Belum Ada Sertifikat Event</h2>
                    <p class="text-muted small mb-0">Pastikan Anda telah mengisi presensi pada event yang menyediakan sertifikat.</p>
                </div>
            <?php else: ?>
                <div class="wsp-class-grid wsp-class-grid--quad ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($certificateEvents as $cev): ?>
                        <?php $latestTs = $fmtEventLatestTs($cev); ?>
                        <article class="wsp-class-card ws-paginated-item ws-event-card-item"
                                 data-title="<?= esc(strtolower(($cev['title'] ?? '') . ' ' . ($cev['certificate_number'] ?? ''))) ?>"
                                 data-category="<?= esc(strtolower($cev['event_category'] ?? 'event')) ?>"
                                 data-mode="<?= esc(strtolower($cev['mode'] ?? 'online')) ?>"
                                 data-type="<?= esc(strtolower($cev['type'] ?? 'webinar')) ?>"
                                 data-latest="<?= $latestTs ?>"
                                 data-event-id="<?= (int) $cev['event_id'] ?>"
                                 data-name="<?= esc($cev['title'] ?? '') ?>">
                            <div class="wsp-class-card__cover" style="height: 110px;">
                                <?php if (! empty($cev['cover_url'])): ?>
                                    <img src="<?= esc($cev['cover_url']) ?>" alt="<?= esc($cev['title']) ?>" onerror="this.style.display='none';">
                                <?php endif; ?>
                                <div class="wsp-class-card__scrim"></div>
                                <span class="wsp-class-card__code"><?= esc(strtoupper($cev['type'] ?? 'EVENT')) ?></span>
                                <span class="wsp-card-pct-pill" style="background: rgba(220, 252, 231, 0.94); color: #15803d !important;">Terbit</span>
                            </div>
                            <div class="wsp-class-card__body">
                                <h3 class="wsp-class-card__title"><?= esc($cev['title']) ?></h3>
                                <div class="small text-muted">
                                    <div>No: <code class="text-dark fw-bold"><?= esc($cev['certificate_number']) ?></code></div>
                                    <div><i class="far fa-calendar-alt text-primary me-1"></i><?= ! empty($cev['start_at']) ? esc(date('d M Y', strtotime($cev['start_at']))) : '-' ?></div>
                                </div>
                                <div class="wsp-class-card__actions">
                                    <a href="<?= route_to('workspace.participant.certificate.download', $cev['certificate_id']) ?>" class="btn btn-success btn-sm flex-grow-1">
                                        <iconify-icon icon="solar:download-minimalistic-bold-duotone"></iconify-icon>
                                        <span>Unduh PDF</span>
                                    </a>
                                    <?php if (! empty($cev['certificate_number'])): ?>
                                        <a href="<?= site_url('verifikasi-sertifikat/' . urlencode($cev['certificate_number'])) ?>" target="_blank" class="btn btn-outline-primary btn-sm" title="Validasi Publik QR">
                                            <iconify-icon icon="solar:shield-check-bold-duotone"></iconify-icon>
                                        </a>
                                    <?php endif; ?>
                                    <a href="<?= route_to($evDetailRouteName, (string) ($cev['slug'] ?: $cev['event_id'])) ?>" class="btn btn-outline-secondary btn-sm" title="Detail Event">
                                        <iconify-icon icon="solar:info-circle-linear"></iconify-icon>
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('wsEventSearchInput');
    const categorySelect = document.getElementById('wsEventCategorySelect');
    const typeSelect = document.getElementById('wsEventTypeSelect');
    const modeSelect = document.getElementById('wsEventModeSelect');
    const sortSelect = document.getElementById('wsEventSortSelect');
    const resetBtn = document.getElementById('wsEventResetBtn');
    const tabContent = document.getElementById('eventTabContent');

    let currentCategory = 'all';
    let currentType = 'all';
    let currentMode = 'all';
    let currentSearch = '';
    let currentSort = 'latest-desc';

    function syncFilterToolbarVisibility(activeTabId) {
        const filterGroup = document.getElementById('wsEventFilterGroup');
        if (!filterGroup) return;
        const hideForTableTab = (activeTabId === 'tab-presensi-ev');
        filterGroup.classList.toggle('d-none', hideForTableTab);
    }

    function filterEvents() {
        const activePane = tabContent ? tabContent.querySelector('.tab-pane.active') : document;
        if (!activePane) return;

        syncFilterToolbarVisibility(activePane.id || '');
        if (activePane.id === 'tab-presensi-ev') return;

        const isFiltering = (currentSearch !== '' || currentCategory !== 'all' || currentMode !== 'all' || currentType !== 'all');
        if (resetBtn) {
            resetBtn.classList.toggle('d-none', !isFiltering);
        }

        const items = activePane.querySelectorAll('.ws-event-card-item');
        if (!items || items.length === 0) return;

        let visibleCount = 0;
        items.forEach(item => {
            const title = (item.getAttribute('data-title') || '').toLowerCase();
            const cat = (item.getAttribute('data-category') || 'event').toLowerCase();
            const mode = (item.getAttribute('data-mode') || 'online').toLowerCase();
            const type = (item.getAttribute('data-type') || 'webinar').toLowerCase();
            const matchSearch = currentSearch === '' || title.includes(currentSearch);
            const matchCategory = currentCategory === 'all' || cat === currentCategory;
            const matchType = currentType === 'all' || type === currentType;
            const matchMode = currentMode === 'all' || mode === currentMode || (currentMode === 'offline' && mode === 'tatap_muka');

            if (matchSearch && matchCategory && matchType && matchMode) {
                delete item.dataset.wsFilterHidden;
                visibleCount++;
            } else {
                item.dataset.wsFilterHidden = '1';
            }
        });

        const container = items[0].closest('.ws-paginated-container');
        if (container) {
            container.dispatchEvent(new CustomEvent('ws:refresh-order'));
            const pagCtrl = activePane.querySelector('.ws-pagination-controls');
            if (pagCtrl) {
                pagCtrl.style.display = (visibleCount === 0) ? 'none' : '';
            }
        } else {
            items.forEach(item => {
                item.style.display = item.dataset.wsFilterHidden === '1' ? 'none' : '';
            });
        }

        let emptyAlert = activePane.querySelector('.ws-filter-empty-alert');
        if (visibleCount === 0 && items.length > 0) {
            if (!emptyAlert) {
                emptyAlert = document.createElement('div');
                emptyAlert.className = 'ws-filter-empty-alert wsp-empty-state mt-2';
                emptyAlert.innerHTML = '<div class="mb-2" style="font-size: 40px; color: #64748b;"><iconify-icon icon="solar:magnifer-zoom-out-bold-duotone"></iconify-icon></div><h3 class="h6 fw-bold mb-1" style="color: #082f5c;">Tidak Ada Event yang Cocok</h3><p class="text-muted small mb-0">Silakan ubah kata kunci pencarian atau filter mode event.</p>';
                activePane.appendChild(emptyAlert);
            }
        } else if (emptyAlert) {
            emptyAlert.remove();
        }
    }

    function sortVisibleEvents() {
        const activePane = tabContent ? tabContent.querySelector('.tab-pane.active') : document;
        if (!activePane) return;

        const items = Array.from(activePane.querySelectorAll('.ws-event-card-item'));
        if (items.length < 2) return;

        const container = items[0].parentElement;
        if (!container) return;

        items.sort((a, b) => {
            if (currentSort === 'latest-desc') {
                const diffTs = parseInt(b.getAttribute('data-latest') || '0', 10) - parseInt(a.getAttribute('data-latest') || '0', 10);
                if (diffTs !== 0) return diffTs;
                return parseInt(b.getAttribute('data-event-id') || '0', 10) - parseInt(a.getAttribute('data-event-id') || '0', 10);
            }
            if (currentSort === 'oldest-asc') {
                const diffTs = parseInt(a.getAttribute('data-latest') || '0', 10) - parseInt(b.getAttribute('data-latest') || '0', 10);
                if (diffTs !== 0) return diffTs;
                return parseInt(a.getAttribute('data-event-id') || '0', 10) - parseInt(b.getAttribute('data-event-id') || '0', 10);
            }
            const nameA = (a.getAttribute('data-name') || '').toLowerCase();
            const nameB = (b.getAttribute('data-name') || '').toLowerCase();
            return nameA.localeCompare(nameB);
        });

        items.forEach(item => container.appendChild(item));
        container.dispatchEvent(new CustomEvent('ws:refresh-order'));
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            currentSearch = (this.value || '').trim().toLowerCase();
            filterEvents();
        });
    }

    if (categorySelect) {
        categorySelect.addEventListener('change', function () {
            currentCategory = this.value || 'all';
            filterEvents();
        });
    }

    if (typeSelect) {
        typeSelect.addEventListener('change', function () {
            currentType = this.value || 'all';
            filterEvents();
        });
    }

    if (modeSelect) {
        modeSelect.addEventListener('change', function () {
            currentMode = this.value || 'all';
            filterEvents();
        });
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            currentSort = this.value;
            sortVisibleEvents();
            filterEvents();
        });
    }

    document.querySelectorAll('.js-ws-ev-quick-tab').forEach(btn => {
        btn.addEventListener('click', function () {
            const targetBtn = document.querySelector(this.dataset.tabBtn);
            if (targetBtn) {
                targetBtn.click();
                targetBtn.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            }
        });
    });

    document.querySelectorAll('#eventTab button[data-bs-toggle="tab"]').forEach(tabEl => {
        tabEl.addEventListener('shown.bs.tab', function () {
            if (typeof this.scrollIntoView === 'function') {
                this.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            }
            sortVisibleEvents();
            filterEvents();
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', function () {
            currentSearch = '';
            currentCategory = 'all';
            currentType = 'all';
            currentMode = 'all';
            if (searchInput) searchInput.value = '';
            if (categorySelect) categorySelect.value = 'all';
            if (typeSelect) typeSelect.value = 'all';
            if (modeSelect) modeSelect.value = 'all';
            filterEvents();
        });
    }
});
</script>
<?= $this->endSection() ?>
