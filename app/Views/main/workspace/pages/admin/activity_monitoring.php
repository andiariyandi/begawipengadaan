<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<section class="wsh-hero wsh-hero--admin mb-4">
    <div class="wsh-hero__grid">
        <div>
            <h1 class="wsh-hero__title">Audit Aktivitas Sistem</h1>
            <p class="wsh-hero__desc mb-0">
                Jejak audit log, riwayat perubahan data, serta aktivitas penting pengguna dan administrator pada ekosistem BegawiPengadaan.
            </p>
        </div>
        <div>
            <div class="wsh-spotlight">
                <div class="wsh-spotlight__top">
                    <span class="wsh-spotlight__eyebrow">
                        <iconify-icon icon="solar:shield-check-bold-duotone"></iconify-icon>
                        <span>Jejak Kepatuhan Sistem</span>
                    </span>
                    <span class="badge bg-success text-white rounded-pill px-2"><?= count($logs ?? []) ?> Rekaman Terbaru</span>
                </div>
                <h3 class="wsh-spotlight__title">Log Aktivitas Eksekutif</h3>
                <p class="wsh-spotlight__sub">Menampilkan <?= count($logs ?? []) ?> aktivitas tercatat terakhir.</p>
                <a href="<?= route_to('workspace.admin.home') ?>" class="wsh-spotlight__cta">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Kembali ke Pusat Eksekutif</span>
                </a>
            </div>
        </div>
    </div>
</section>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0">Log Aktivitas dan Jejak Audit Sistem</h2>
            <p class="small text-muted mb-0">Klik nama pengguna untuk membuka profil singkat tanpa meninggalkan halaman.</p>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="10" data-ws-title="Audit Aktivitas Sistem">
            <thead>
                <tr>
                    <th width="70">ID</th>
                    <th>Pengguna</th>
                    <th>Aktivitas</th>
                    <th>Objek</th>
                    <th>Hasil</th>
                    <th>Waktu</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada catatan aktivitas sistem.</td></tr>
                <?php else: foreach ($logs as $log):
                    $res   = strtolower((string) ($log['result'] ?? ''));
                    $badge = match ($res) {
                        'success'           => 'bg-success-subtle text-success',
                        'failed', 'failure' => 'bg-danger-subtle text-danger',
                        default             => 'bg-info-subtle text-info',
                    };
                    $badgeLabel = match ($res) {
                        'success'           => 'Berhasil',
                        'failed', 'failure' => 'Gagal',
                        default             => ucfirst($res ?: 'Info'),
                    };
                    $actorId   = (int) ($log['actor_id'] ?? 0);
                    $actorName = (string) ($log['actor_name'] ?: 'Sistem');
                ?>
                    <tr>
                        <td data-label="ID">#<?= (int) $log['id'] ?></td>
                        <td data-label="Pengguna">
                            <?php if ($actorId > 0): ?>
                                <button type="button"
                                        class="btn btn-link p-0 text-start fw-semibold text-navy text-decoration-none ws-user-popup-trigger"
                                        data-user-id="<?= $actorId ?>">
                                    <?= esc($actorName) ?> <i class="fas fa-user-circle small text-primary ms-1"></i>
                                </button>
                            <?php else: ?>
                                <span class="text-muted"><?= esc($actorName) ?></span>
                            <?php endif; ?>
                        </td>
                        <td data-label="Aktivitas"><span class="fw-medium text-dark"><?= esc((string) ($log['action'] ?? '-')) ?></span></td>
                        <td data-label="Objek" class="small text-muted"><?= esc(! empty($log['resource_type']) ? $log['resource_type'] . ' #' . $log['resource_id'] : '-') ?></td>
                        <td data-label="Hasil"><span class="badge <?= $badge ?>"><?= esc($badgeLabel) ?></span></td>
                        <td data-label="Waktu" class="small text-muted" data-order="<?= ! empty($log['created_at']) ? strtotime((string) $log['created_at']) : 0 ?>">
                            <?= ! empty($log['created_at']) ? date('d/m/Y H:i', strtotime((string) $log['created_at'])) : '-' ?>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
