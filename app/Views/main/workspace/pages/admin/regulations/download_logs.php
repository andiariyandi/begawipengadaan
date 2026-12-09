<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/regulations/_nav', ['activeRegTab' => 'logs']) ?>

<?php $logs = $logs ?? []; ?>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Log Unduhan Regulasi Terbaru (<?= count($logs) ?>)</h1>
            <p class="small text-muted mb-0">Menampilkan hingga 500 aktivitas unduhan naskah regulasi terbaru dengan ekspor CSV/PDF bawaan tabel.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="25" data-ws-title="Log Unduhan Regulasi PBJ">
            <thead>
                <tr>
                    <th>Waktu Unduh</th>
                    <th>Regulasi</th>
                    <th>Versi</th>
                    <th>Pengunjung / Pengguna</th>
                    <th>Tipe Akses</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="5" class="text-center text-muted py-4">Belum ada log unduhan regulasi.</td></tr>
                <?php else: foreach ($logs as $dl): ?>
                    <tr>
                        <td data-label="Waktu" data-order="<?= esc($dl['created_at'], 'attr') ?>" class="small text-muted">
                            <?= date('d M Y H:i', strtotime((string) $dl['created_at'])) ?>
                        </td>
                        <td data-label="Regulasi">
                            <a href="<?= route_to('workspace.admin.regulations.detail', (int) $dl['regulation_id']) ?>" class="fw-bold text-navy text-decoration-none d-block">
                                <?= esc($dl['document_number'] ?: ('Regulasi #' . (int) $dl['regulation_id'])) ?>
                            </a>
                            <div class="small text-muted"><?= esc(mb_strimwidth((string) ($dl['regulation_title'] ?? ''), 0, 70, '...')) ?></div>
                        </td>
                        <td data-label="Versi" class="small"><?= ! empty($dl['version_number']) ? '<span class="badge bg-light text-dark border">v' . (int) $dl['version_number'] . '</span>' : '-' ?></td>
                        <td data-label="Pengguna" class="small"><?= ! empty($dl['user_name']) ? esc($dl['user_name']) : '<span class="text-muted">Tamu Publik</span>' ?></td>
                        <td data-label="Akses"><span class="badge bg-info-subtle text-info-emphasis"><?= esc($dl['access_type']) ?></span></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
