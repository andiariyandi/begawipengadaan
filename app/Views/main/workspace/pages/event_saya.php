<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$events            = $events ?? [];
$historyEvents     = $historyEvents ?? [];
$pendingEvents     = $pendingEvents ?? [];
$attendanceEvents  = $attendanceEvents ?? [];
$certificateEvents = $certificateEvents ?? [];

if ($pendingEvents === [] && $events !== []) {
    foreach ($events as $evItem) {
        $regSt = strtolower((string) ($evItem['registration_status'] ?? 'registered'));
        if (! empty($evItem['is_pending_approval']) || in_array($regSt, ['waitlisted', 'waitlist', 'waiting', 'pending'], true)) {
            $pendingEvents[] = $evItem;
        }
    }
}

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
    $now        = time();
    $eventId    = (int) ($ev['event_id'] ?? 0);
    $startAt    = ! empty($ev['start_at']) ? strtotime($ev['start_at']) : $now;
    $endAt      = ! empty($ev['end_at']) ? strtotime($ev['end_at']) : $now;
    $regStatus  = strtolower((string) ($ev['registration_status'] ?? 'registered'));
    $isApproved = $ev['is_approved'] ?? in_array($regStatus, ['registered', 'confirmed', 'attended', 'present', 'completed', 'promoted'], true);
    $isPending  = ! empty($ev['is_pending_approval']) || in_array($regStatus, ['waitlisted', 'waitlist', 'waiting', 'pending'], true);
    $isFinished = ! empty($ev['is_finished']) || (($ev['event_status'] ?? '') === 'finished' || $endAt < $now);
    $isOngoing  = ! empty($ev['is_ongoing']) || (! $isFinished && $startAt <= $now && $endAt >= $now);

    if ($isPending) {
        $statusClass = 'bg-warning text-dark';
        $statusLabel = 'Pending';
    } elseif ($regStatus === 'cancelled') {
        $statusClass = 'bg-secondary text-white';
        $statusLabel = 'Dibatalkan';
    } elseif (in_array($regStatus, ['rejected', 'no_show'], true)) {
        $statusClass = 'bg-danger text-white';
        $statusLabel = 'Ditolak';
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

    $detailUrl = route_to('workspace.participant.event.detail', (string) $eventId);
    $coverUrl  = ! empty($ev['cover_file_id'])
        ? site_url('file/' . (int) $ev['cover_file_id'])
        : (! empty($ev['cover_path']) ? (str_starts_with((string) $ev['cover_path'], 'http') ? $ev['cover_path'] : base_url($ev['cover_path'])) : null);

    $searchBlob = strtolower(($ev['title'] ?? '') . ' ' . ($ev['type'] ?? '') . ' ' . ($ev['location'] ?? ''));
    $latestTs   = $fmtEventLatestTs($ev);

    ob_start();
    ?>
    <article class="wsp-class-card ws-paginated-item ws-event-card-item"
             data-title="<?= esc($searchBlob) ?>"
             data-mode="<?= esc($modeRaw) ?>"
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
            <span class="wsp-class-card__code"><?= esc(strtoupper($ev['type'] ?? 'EVENT')) ?></span>
            <?php if (! empty($ev['has_attended'])): ?>
                <span class="wsp-card-pct-pill text-success-emphasis" style="background: rgba(220, 252, 231, 0.94); color: #15803d !important;">Hadir</span>
            <?php elseif ($isApproved && ! empty($ev['is_presensi_active'])): ?>
                <span class="wsp-card-pct-pill">Presensi Buka</span>
            <?php endif; ?>
        </div>

        <div class="wsp-class-card__body">
            <div class="min-w-0">
                <h2 class="wsp-class-card__title">
                    <a href="<?= $detailUrl ?>" class="text-decoration-none text-reset"><?= esc($ev['title'] ?? 'Event') ?></a>
                </h2>
                <div class="wsp-class-card__course mt-1">
                    <iconify-icon icon="solar:map-point-bold-duotone" class="text-danger flex-shrink-0"></iconify-icon>
                    <span><?= ! empty($ev['location']) ? esc($ev['location']) : esc($modeLabel . ' Terjadwal') ?></span>
                </div>
            </div>

            <div class="wsp-card-inline-meta">
                <span>
                    <iconify-icon icon="solar:calendar-linear" class="text-primary"></iconify-icon>
                    <?= esc(date('d M y', $startAt)) ?> &middot; <?= esc(date('H:i', $startAt)) ?>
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
                <?php elseif (! empty($ev['certificate_id']) && ($ev['certificate_status'] ?? '') === 'issued' && $context === 'finished'): ?>
                    <a href="<?= route_to('workspace.participant.certificate.download', (string) $ev['certificate_id']) ?>" class="btn btn-success btn-sm flex-grow-1">
                        <iconify-icon icon="solar:download-minimalistic-bold-duotone"></iconify-icon>
                        <span>Sertifikat</span>
                    </a>
                <?php else: ?>
                    <a href="<?= $detailUrl ?>" class="btn <?= $isApproved ? 'btn-primary' : 'btn-outline-primary' ?> btn-sm flex-grow-1">
                        <iconify-icon icon="<?= $isApproved ? 'solar:login-3-bold-duotone' : 'solar:clock-circle-linear' ?>"></iconify-icon>
                        <span><?= $isApproved ? 'Masuk Event' : 'Cek Status' ?></span>
                    </a>
                <?php endif; ?>
                <a href="<?= $detailUrl ?>" class="btn btn-outline-secondary btn-sm" title="Detail Event">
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
                    <h2 class="wsp-checkin-box__title">Presensi Cepat Kehadiran</h2>
                    <p class="wsp-checkin-box__desc">Masukkan kode presensi yang dibagikan panitia untuk konfirmasi kehadiran.</p>
                </div>
            </div>

            <form action="<?= route_to('workspace.participant.attendance.checkin') ?>" method="post" class="wsp-checkin-box__form">
                <?= csrf_field() ?>
                <div class="wsp-checkin-input-wrap">
                    <iconify-icon icon="solar:key-minimalistic-square-bold-duotone"></iconify-icon>
                    <input type="text"
                           name="attendance_code"
                           class="wsp-checkin-input"
                           placeholder="Kode presensi (mis. BGW-EVT-...)"
                           required
                           autocomplete="off"
                           aria-label="Kode presensi">
                </div>
                <button type="submit" class="wsp-checkin-submit">
                    <iconify-icon icon="solar:check-circle-bold-duotone"></iconify-icon>
                    <span>Konfirmasi</span>
                </button>
            </form>
        </div>
    </section>

    <!-- 3. Unified Single Toolbar: Tabs + Search + Mode + Sort -->
    <div class="wsp-unified-bar">
        <ul class="nav wsp-tabs" id="eventTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-semua-ev-btn" data-bs-toggle="tab" data-bs-target="#tab-semua-ev" type="button" role="tab">
                    <iconify-icon icon="solar:widget-2-bold-duotone"></iconify-icon>
                    <span>Semua Event</span>
                    <span class="wsp-tab-count"><?= count($events) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-selesai-ev-btn" data-bs-toggle="tab" data-bs-target="#tab-selesai-ev" type="button" role="tab">
                    <iconify-icon icon="solar:cup-star-bold-duotone"></iconify-icon>
                    <span>Selesai</span>
                    <span class="wsp-tab-count"><?= count($historyEvents) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-pending-ev-btn" data-bs-toggle="tab" data-bs-target="#tab-pending-ev" type="button" role="tab">
                    <iconify-icon icon="solar:hourglass-bold-duotone"></iconify-icon>
                    <span>Menunggu Approval</span>
                    <span class="wsp-tab-count"><?= count($pendingEvents) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-presensi-ev-btn" data-bs-toggle="tab" data-bs-target="#tab-presensi-ev" type="button" role="tab">
                    <iconify-icon icon="solar:user-check-bold-duotone"></iconify-icon>
                    <span>Presensi</span>
                    <span class="wsp-tab-count"><?= count($attendanceEvents) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-sertifikat-ev-btn" data-bs-toggle="tab" data-bs-target="#tab-sertifikat-ev" type="button" role="tab">
                    <iconify-icon icon="solar:medal-ribbons-star-bold-duotone"></iconify-icon>
                    <span>Sertifikat</span>
                    <span class="wsp-tab-count"><?= count($certificateEvents) ?></span>
                </button>
            </li>
        </ul>

        <div class="wsp-unified-bar__filters" id="wsEventFilterGroup">
            <div class="wsp-search-wrap">
                <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                <input type="text" id="wsEventSearchInput" class="form-control" placeholder="Cari judul atau lokasi event...">
            </div>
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
                    <a href="<?= route_to('workspace.participant.attendance') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                        Buka Halaman Presensi
                    </a>
                </div>

                <?php if ($attendanceEvents === []): ?>
                    <div class="text-center py-4 text-muted small">
                        Belum ada catatan presensi event yang tercatat untuk akun Anda.
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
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
                                        <td>
                                            <strong class="d-block" style="color: #082f5c;"><?= esc($att['title']) ?></strong>
                                            <small class="text-muted"><?= esc(strtoupper($att['type'] ?? 'EVENT')) ?></small>
                                        </td>
                                        <td>
                                            <span class="d-block text-dark"><?= esc(date('d M Y', strtotime($att['start_at']))) ?></span>
                                            <small class="text-muted"><?= esc(date('H:i', strtotime($att['start_at']))) ?> WIB</small>
                                        </td>
                                        <td>
                                            <span class="small fw-bold text-success">Hadir (Terverifikasi)</span>
                                        </td>
                                        <td class="text-muted small">
                                            <?= ! empty($att['attendance_recorded_at']) ? esc(date('d/m/Y H:i', strtotime($att['attendance_recorded_at']))) . ' WIB' : '-' ?>
                                        </td>
                                        <td class="text-end">
                                            <a href="<?= route_to('workspace.participant.event.detail', (string) $att['event_id']) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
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
                                 data-mode="<?= esc(strtolower($cev['mode'] ?? 'online')) ?>"
                                 data-latest="<?= $latestTs ?>"
                                 data-event-id="<?= (int) $cev['event_id'] ?>"
                                 data-name="<?= esc($cev['title'] ?? '') ?>">
                            <div class="wsp-class-card__body">
                                <span class="small fw-bold text-success text-uppercase" style="font-size: 10.5px;">Sertifikat Resmi</span>
                                <h3 class="wsp-class-card__title"><?= esc($cev['title']) ?></h3>
                                <div class="small text-muted">
                                    No: <code class="text-dark fw-bold"><?= esc($cev['certificate_number']) ?></code>
                                </div>
                                <div class="wsp-class-card__actions">
                                    <a href="<?= route_to('workspace.participant.certificate.download', $cev['certificate_id']) ?>" class="btn btn-success btn-sm flex-grow-1">
                                        <iconify-icon icon="solar:download-minimalistic-bold-duotone"></iconify-icon>
                                        <span>Unduh PDF</span>
                                    </a>
                                    <a href="<?= route_to('workspace.participant.event.detail', (string) $cev['event_id']) ?>" class="btn btn-outline-secondary btn-sm" title="Detail Event">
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
    const modeSelect = document.getElementById('wsEventModeSelect');
    const sortSelect = document.getElementById('wsEventSortSelect');
    const tabContent = document.getElementById('eventTabContent');

    let currentMode = 'all';
    let currentSearch = '';
    let currentSort = 'latest-desc';

    function filterEvents() {
        const activePane = tabContent ? tabContent.querySelector('.tab-pane.active') : document;
        if (!activePane) return;

        const items = activePane.querySelectorAll('.ws-event-card-item');
        const paginationCtrl = activePane.querySelector('.ws-pagination-controls');
        if (!items || items.length === 0) return;

        const isFiltering = (currentSearch !== '' || currentMode !== 'all');

        if (!isFiltering && paginationCtrl) {
            paginationCtrl.style.display = '';
            const activePageBtn = paginationCtrl.querySelector('.ws-page-btn.active') || paginationCtrl.querySelector('.ws-page-nav span .ws-page-btn');
            if (activePageBtn) {
                items.forEach(item => item.classList.remove('d-none'));
                activePageBtn.click();
            }
            const oldAlert = activePane.querySelector('.ws-filter-empty-alert');
            if (oldAlert) oldAlert.remove();
            return;
        }

        if (isFiltering && paginationCtrl) {
            paginationCtrl.style.display = 'none';
        }

        let visibleCount = 0;
        items.forEach(item => {
            const title = (item.getAttribute('data-title') || '').toLowerCase();
            const mode = (item.getAttribute('data-mode') || 'online').toLowerCase();
            const matchSearch = currentSearch === '' || title.includes(currentSearch);
            const matchMode = currentMode === 'all' || mode === currentMode || (currentMode === 'offline' && mode === 'tatap_muka');

            if (matchSearch && matchMode) {
                item.classList.remove('d-none');
                item.style.display = '';
                visibleCount++;
            } else {
                item.classList.add('d-none');
                item.style.display = 'none';
            }
        });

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

    document.querySelectorAll('#eventTab button[data-bs-toggle="tab"]').forEach(tabEl => {
        tabEl.addEventListener('shown.bs.tab', function () {
            sortVisibleEvents();
            filterEvents();
        });
    });
});
</script>
<?= $this->endSection() ?>
