<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$attendances          = $attendances ?? [];
$openAttendanceEvents = $openAttendanceEvents ?? [];
$summary              = $summary ?? [];
$sectionContent = $sectionContent ?? [];
$totalCount     = (int) ($summary['total'] ?? count($attendances));
$presentCount   = (int) ($summary['present'] ?? 0);
$isTrainerCtx   = str_starts_with(ltrim(uri_string(), '/'), 'workspace/trainer');
$evListRoute    = $isTrainerCtx ? 'workspace.trainer.events' : 'workspace.participant.events';
$evDetailRoute  = $isTrainerCtx ? 'workspace.trainer.event.detail' : 'workspace.participant.event.detail';
$fmtAttShortId  = static function (?string $dt, bool $withTime = false): string {
    if (empty($dt) || ($ts = strtotime($dt)) === false) {
        return '-';
    }
    $mSh = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
    $base = date('d', $ts) . ' ' . ($mSh[(int) date('n', $ts)] ?? date('M', $ts)) . ' ' . date('Y', $ts);
    return $withTime ? ($base . ', ' . date('H:i', $ts) . ' WIB') : $base;
};
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($pageTitle ?? 'Presensi Saya') ?></h1>
                <p class="wsp-hero__desc">
                    <?= esc($sectionContent['description'] ?? 'Rekap log presensi dan konfirmasi kehadiran Anda pada event serta kegiatan PBJ.') ?>
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Total Catatan <strong><?= $totalCount ?></strong></span>
                    <span class="wsp-hero__metric">Hadir Terverifikasi <strong><?= $presentCount ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to($evListRoute) ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:calendar-mark-bold-duotone"></iconify-icon>
                    <span>Event Saya</span>
                </a>
                <a href="<?= site_url('event') ?>" class="wsp-hero__btn">
                    <iconify-icon icon="solar:magnifer-bold-duotone"></iconify-icon>
                    <span>Cari Event</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. High-Focus 1-Line Presensi Check-in Box -->
    <section class="wsp-checkin-box" aria-label="Presensi Cepat Kegiatan">
        <div class="wsp-checkin-box__inner">
            <div class="wsp-checkin-box__lead">
                <span class="wsp-checkin-box__icon">
                    <iconify-icon icon="solar:qr-code-bold-duotone"></iconify-icon>
                </span>
                <div class="min-w-0">
                    <h2 class="wsp-checkin-box__title">Presensi Cepat / Masuk Rapat</h2>
                    <p class="wsp-checkin-box__desc">Masukkan kode kehadiran event (BGW-EVT-...) atau Kode Rapat Tertutup (RPT-...) dari penyelenggara.</p>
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

    <?php if ($openAttendanceEvents !== []): ?>
        <section class="wsp-panel p-3 border border-success-subtle bg-success-subtle bg-opacity-25">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <h2 class="h6 fw-bold text-success-emphasis mb-0">
                    <iconify-icon icon="solar:door-open-bold-duotone" class="me-1"></iconify-icon>
                    Presensi Sedang Dibuka Sekarang (<?= count($openAttendanceEvents) ?>)
                </h2>
                <span class="small text-muted">Belum tercatat hadir</span>
            </div>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($openAttendanceEvents as $oe): ?>
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 px-3 bg-white rounded-3 border">
                        <div class="min-w-0">
                            <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                <?php $isOpenMtg = (($oe['event_category'] ?? '') === 'rapat') || ! empty($oe['is_meeting']); ?>
                                <span class="badge <?= $isOpenMtg ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-dark border' ?>" style="font-size: 10px;">
                                    <?= $isOpenMtg ? 'Rapat Kedinasan' : 'Event Umum' ?>
                                </span>
                            </div>
                            <strong class="small d-block text-navy text-truncate"><?= esc($oe['title']) ?></strong>
                            <?php $oeMode = strtolower((string) ($oe['mode'] ?? 'online')); ?>
                            <small class="text-muted"><?= ! empty($oe['start_at']) ? esc($fmtAttShortId($oe['start_at'], true)) : '' ?> &middot; <?= esc($oeMode === 'online' ? ($oe['platform_label'] ?? 'Online') : ucfirst($oeMode)) ?><?= ! empty($oe['location']) ? ' · ' . esc($oe['location']) : '' ?></small>
                        </div>
                        <a href="<?= esc(! empty($oe['entry_url']) ? (string) $oe['entry_url'] : (route_to($evDetailRoute, (string) ($oe['slug'] ?: $oe['event_id'])) . '#presensi'), 'attr') ?>" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold">
                            <?= ! empty($oe['is_meeting']) ? 'Masuk Rapat & Check-In' : 'Buka Ruang & Check-In' ?>
                        </a>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endif; ?>

    <!-- 3. Compact Attendance History Panel -->
    <section class="wsp-panel">
        <div class="wsp-panel__head flex-wrap gap-2">
            <div>
                <h2 class="wsp-panel__title">Riwayat Presensi Saya</h2>
                <span class="small text-muted">Daftar kehadiran event &amp; rapat yang terekam dan terverifikasi sistem</span>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if ($attendances !== []): ?>
                    <?php
                    $attRapatCount = count(array_filter($attendances, static fn ($r): bool => ($r['event_category'] ?? 'event') === 'rapat'));
                    $attEventCount = count($attendances) - $attRapatCount;
                    ?>
                    <div class="btn-group btn-group-sm" role="group" aria-label="Filter kategori presensi">
                        <button type="button" class="btn btn-primary active ws-att-cat-filter" data-cat="all">Semua (<?= count($attendances) ?>)</button>
                        <button type="button" class="btn btn-outline-primary ws-att-cat-filter" data-cat="event">Event (<?= $attEventCount ?>)</button>
                        <button type="button" class="btn btn-outline-primary ws-att-cat-filter" data-cat="rapat">Rapat (<?= $attRapatCount ?>)</button>
                    </div>
                <?php endif; ?>
                <span class="badge bg-light text-dark border rounded-pill px-3 py-1 fw-semibold">
                    <?= count($attendances) ?> Catatan
                </span>
            </div>
        </div>

        <?php if ($attendances === []): ?>
            <div class="wsp-empty-state border-0 shadow-none py-4">
                <div class="mb-2" style="font-size: 42px; color: #0c5aa6;">
                    <iconify-icon icon="solar:user-check-bold-duotone"></iconify-icon>
                </div>
                <h3 class="h6 fw-bold mb-1" style="color: #082f5c;">Belum Ada Catatan Presensi</h3>
                <p class="text-muted small mb-0">
                    Gunakan kotak Presensi Cepat di atas atau scan QR saat event berlangsung untuk mencatat kehadiran Anda.
                </p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table id="wsAttHistoryTable" class="table table-hover align-middle mb-0 ws-mob-card-table" data-ws-title="Riwayat Presensi Saya">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">Event / Rapat</th>
                            <th class="small text-uppercase text-muted">Jenis</th>
                            <th class="small text-uppercase text-muted">Mode</th>
                            <th class="small text-uppercase text-muted">Status</th>
                            <th class="small text-uppercase text-muted">Waktu Presensi</th>
                            <th class="small text-uppercase text-muted">Catatan</th>
                            <th class="small text-uppercase text-muted text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendances as $att):
                            $attCatRaw = (($att['event_category'] ?? 'event') === 'rapat') ? 'rapat' : 'event';
                        ?>
                            <?php
                            $statusRaw = strtolower((string) ($att['status'] ?? ''));
                            $badge     = match ($statusRaw) {
                                'present', 'hadir'  => 'bg-success-subtle text-success border border-success-subtle',
                                'absent', 'alpa'    => 'bg-danger-subtle text-danger border border-danger-subtle',
                                'late', 'terlambat' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
                                'excused', 'izin'   => 'bg-info-subtle text-info-emphasis border border-info-subtle',
                                default             => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
                            };
                            $statusLabel = match ($statusRaw) {
                                'present', 'hadir'  => 'Hadir',
                                'absent', 'alpa'    => 'Tidak Hadir',
                                'late', 'terlambat' => 'Terlambat',
                                'excused', 'izin'   => 'Izin',
                                default             => ucfirst($statusRaw),
                            };
                            $statusIcon = match ($statusRaw) {
                                'present', 'hadir'  => 'fas fa-check-circle',
                                'absent', 'alpa'    => 'fas fa-times-circle',
                                'late', 'terlambat' => 'fas fa-clock',
                                'excused', 'izin'   => 'fas fa-file-alt',
                                default             => 'fas fa-info-circle',
                            };
                            ?>
                            <tr class="ws-att-history-row" data-category="<?= $attCatRaw ?>">
                                <td data-label="Event / Rapat">
                                    <?php if (! empty($att['event_id'])): ?>
                                        <a href="<?= route_to($evDetailRoute, (string) ($att['event_slug'] ?: $att['event_id'])) ?>" class="fw-bold text-decoration-none d-block" style="color: #082f5c;">
                                            <?= esc($att['event_title']) ?>
                                        </a>
                                    <?php else: ?>
                                        <strong class="d-block" style="color: #082f5c;"><?= esc($att['event_title']) ?></strong>
                                    <?php endif; ?>
                                    <small class="text-muted"><?= ! empty($att['start_at']) ? esc($fmtAttShortId($att['start_at'])) : '-' ?></small>
                                </td>
                                <td data-label="Jenis">
                                    <span class="badge <?= $attCatRaw === 'rapat' ? 'bg-primary-subtle text-primary border border-primary-subtle' : 'bg-light text-dark border' ?> rounded-pill px-2 py-1 small">
                                        <?= $attCatRaw === 'rapat' ? 'Rapat Kedinasan' : 'Event Umum' ?>
                                    </span>
                                </td>
                                <td data-label="Mode">
                                    <?php $attModeRaw = strtolower((string) ($att['event_mode'] ?? 'online')); ?>
                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1 small">
                                        <?= esc($attModeRaw === 'online' ? ($att['platform_label'] ?? 'Online') : ucfirst($attModeRaw)) ?>
                                    </span>
                                </td>
                                <td data-label="Status">
                                    <span class="badge <?= $badge ?> rounded-pill px-3 py-1 fw-semibold">
                                        <i class="<?= $statusIcon ?> me-1"></i> <?= esc($statusLabel) ?>
                                    </span>
                                </td>
                                <td data-label="Waktu Presensi" class="text-muted small" data-order="<?= ! empty($att['recorded_at']) ? strtotime((string) $att['recorded_at']) : 0 ?>">
                                    <?= ! empty($att['recorded_at']) ? esc(date('d/m/Y H:i', strtotime($att['recorded_at']))) . ' WIB' : '-' ?>
                                </td>
                                <td data-label="Catatan" class="small text-muted">
                                    <?= esc($att['notes'] ?: '-') ?>
                                </td>
                                <td data-label="Aksi" class="text-end">
                                    <?php if (! empty($att['event_id'])): ?>
                                        <a href="<?= route_to($evDetailRoute, (string) ($att['event_slug'] ?: $att['event_id'])) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                            <?= $attCatRaw === 'rapat' ? 'Ruang Rapat' : 'Ruang Event' ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <script>
            document.addEventListener('DOMContentLoaded', function () {
                var fBtns = document.querySelectorAll('.ws-att-cat-filter');
                var hRows = document.querySelectorAll('#wsAttHistoryTable tbody .ws-att-history-row');
                var tbl = document.getElementById('wsAttHistoryTable');
                fBtns.forEach(function (btn) {
                    btn.addEventListener('click', function () {
                        var cat = btn.dataset.cat || 'all';
                        fBtns.forEach(function (b) {
                            var act = (b === btn);
                            b.classList.toggle('btn-primary', act);
                            b.classList.toggle('btn-outline-primary', !act);
                            b.classList.toggle('active', act);
                        });
                        hRows.forEach(function (row) {
                            row.dataset.wsExtHidden = (cat === 'all' || row.dataset.category === cat) ? '' : '1';
                        });
                        if (tbl) tbl.dispatchEvent(new CustomEvent('ws:refresh'));
                    });
                });
            });
            </script>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>
