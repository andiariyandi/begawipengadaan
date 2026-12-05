<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$attendances    = $attendances ?? [];
$summary        = $summary ?? [];
$sectionContent = $sectionContent ?? [];
$totalCount     = (int) ($summary['total'] ?? count($attendances));
$presentCount   = (int) ($summary['present'] ?? 0);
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
                <a href="<?= route_to('workspace.participant.events') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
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
                    <h2 class="wsp-checkin-box__title">Presensi Cepat Kehadiran</h2>
                    <p class="wsp-checkin-box__desc">Masukkan kode kehadiran yang dibagikan panitia saat sesi kegiatan berlangsung.</p>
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

    <!-- 3. Compact Attendance History Panel -->
    <section class="wsp-panel">
        <div class="wsp-panel__head">
            <div>
                <h2 class="wsp-panel__title">Riwayat Presensi Saya</h2>
                <span class="small text-muted">Daftar kehadiran event yang terekam dan terverifikasi sistem</span>
            </div>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-1 fw-semibold">
                <?= count($attendances) ?> Catatan
            </span>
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
                <table class="table table-hover align-middle mb-0" data-ws-title="Riwayat Presensi Saya">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">Event / Kegiatan</th>
                            <th class="small text-uppercase text-muted">Mode</th>
                            <th class="small text-uppercase text-muted">Status</th>
                            <th class="small text-uppercase text-muted">Waktu Presensi</th>
                            <th class="small text-uppercase text-muted">Catatan</th>
                            <th class="small text-uppercase text-muted text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attendances as $att): ?>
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
                            ?>
                            <tr>
                                <td>
                                    <?php if (! empty($att['event_id'])): ?>
                                        <a href="<?= route_to('workspace.participant.event.detail', (string) $att['event_id']) ?>" class="fw-bold text-decoration-none d-block" style="color: #082f5c;">
                                            <?= esc($att['event_title']) ?>
                                        </a>
                                    <?php else: ?>
                                        <strong class="d-block" style="color: #082f5c;"><?= esc($att['event_title']) ?></strong>
                                    <?php endif; ?>
                                    <small class="text-muted"><?= ! empty($att['start_at']) ? esc(date('d M Y', strtotime($att['start_at']))) : '-' ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1 small">
                                        <?= esc(ucfirst($att['event_mode'] ?? 'online')) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge <?= $badge ?> rounded-pill px-3 py-1 fw-semibold">
                                        <i class="fas fa-check-circle me-1"></i> <?= esc($statusLabel) ?>
                                    </span>
                                </td>
                                <td class="text-muted small">
                                    <?= ! empty($att['recorded_at']) ? esc(date('d/m/Y H:i', strtotime($att['recorded_at']))) . ' WIB' : '-' ?>
                                </td>
                                <td class="small text-muted">
                                    <?= esc($att['notes'] ?: '-') ?>
                                </td>
                                <td class="text-end">
                                    <?php if (! empty($att['event_id'])): ?>
                                        <a href="<?= route_to('workspace.participant.event.detail', (string) $att['event_id']) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3">
                                            Ruang Event
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
<?= $this->endSection() ?>
