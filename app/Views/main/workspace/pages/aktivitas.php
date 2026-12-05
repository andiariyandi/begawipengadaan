<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$logs = $logs ?? [];
$successCount = 0;
foreach ($logs as $lRow) {
    if (strtolower((string) ($lRow['result'] ?? 'success')) === 'success') {
        $successCount++;
    }
}
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($pageTitle ?? 'Aktivitas Saya') ?></h1>
                <p class="wsp-hero__desc">
                    Rekap seluruh interaksi pembelajaran, pengajuan, dan jejak aktivitas sistem pada akun Anda.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Aktivitas Terkini <strong><?= count($logs) ?></strong></span>
                    <span class="wsp-hero__metric">Berhasil <strong><?= $successCount ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.notifications') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:bell-bold-duotone"></iconify-icon>
                    <span>Notifikasi</span>
                </a>
                <a href="<?= route_to('workspace.profile.index') ?>" class="wsp-hero__btn">
                    <iconify-icon icon="solar:user-shield-bold-duotone"></iconify-icon>
                    <span>Profil</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Activity Log Panel -->
    <section class="wsp-panel">
        <div class="wsp-panel__head">
            <div>
                <h2 class="wsp-panel__title">Catatan Aktivitas Akun</h2>
                <span class="small text-muted">Jejak audit dan aktivitas terbaru pada workspace</span>
            </div>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-1 fw-semibold">
                <?= count($logs) ?> Catatan
            </span>
        </div>

        <?php if ($logs === []): ?>
            <div class="wsp-empty-state border-0 shadow-none py-4">
                <div class="mb-2" style="font-size: 40px; color: #64748b;">
                    <iconify-icon icon="solar:history-bold-duotone"></iconify-icon>
                </div>
                <p class="small text-muted mb-0">Belum ada catatan aktivitas yang terekam pada akun Anda.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 ws-mob-card-table" data-ws-title="Catatan Aktivitas Akun">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">Aktivitas / Aksi</th>
                            <th class="small text-uppercase text-muted">Objek / Modul</th>
                            <th class="small text-uppercase text-muted">Hasil</th>
                            <th class="small text-uppercase text-muted">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <?php
                            $result = strtolower((string) ($log['result'] ?? 'success'));
                            $badge = match ($result) {
                                'success'           => 'bg-success-subtle text-success',
                                'failure', 'failed' => 'bg-danger-subtle text-danger',
                                default             => 'bg-info-subtle text-info-emphasis',
                            };
                            ?>
                            <tr>
                                <td data-label="Aktivitas">
                                    <strong class="d-block text-navy"><?= esc($log['action']) ?></strong>
                                    <?php if (! empty($log['reason'])): ?>
                                        <small class="text-muted"><?= esc($log['reason']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Objek">
                                    <span class="badge bg-light text-secondary border rounded-pill px-2 py-1 small">
                                        <?= esc($log['resource_type'] ? $log['resource_type'] . ' #' . $log['resource_id'] : 'Sistem') ?>
                                    </span>
                                </td>
                                <td data-label="Hasil">
                                    <span class="badge <?= $badge ?> rounded-pill px-3 py-1 fw-semibold">
                                        <?= esc(ucfirst($result)) ?>
                                    </span>
                                </td>
                                <td data-label="Waktu" class="text-muted small text-nowrap">
                                    <?= esc(date('d/m/Y H:i', strtotime($log['created_at']))) ?> WIB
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
