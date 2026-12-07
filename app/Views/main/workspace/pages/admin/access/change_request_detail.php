<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/access/_nav', ['activeAccessTab' => 'change_requests', 'isSuperAdmin' => $isSuperAdmin ?? false]) ?>

<div class="wsh-panel p-4 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold text-navy mb-1">Perbandingan Perubahan Profil #<?= (int) $request['id'] ?></h2>
            <p class="small text-muted mb-0">
                Pemohon: <a href="<?= route_to('workspace.admin.access.users.detail', $request['user_id']) ?>" class="fw-bold"><?= esc($request['user_name'] ?? '-') ?></a> (<?= esc($request['email'] ?? '-') ?>) &middot; Status: <strong><?= esc($request['status']) ?></strong>
            </p>
        </div>
        <a href="<?= route_to('workspace.admin.access.change-requests') ?>" class="btn btn-sm btn-outline-secondary rounded-3"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-no-datatable">
            <thead><tr><th>Kolom Data</th><th>Nilai Saat Ini (DB)</th><th>Usulan Baru</th></tr></thead>
            <tbody>
                <?php if (empty($payload)): ?>
                    <tr><td colspan="3" class="text-center text-muted py-3">Payload kosong.</td></tr>
                <?php else: foreach ($payload as $k => $v):
                    $cur = $currentData[$k] ?? ($k === 'full_name' ? ($currentData['name'] ?? '-') : '-');
                    $newStr = is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : (string) $v;
                ?>
                    <tr>
                        <td class="fw-bold text-navy font-monospace small"><?= esc((string) $k) ?></td>
                        <td class="small text-muted"><?= esc(is_array($cur) ? json_encode($cur) : (string) $cur) ?></td>
                        <td class="small fw-bold text-primary"><?= esc($newStr) ?></td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (in_array($request['status'], ['submitted', 'in_review', 'revision_required'], true)): ?>
        <div class="d-flex flex-wrap gap-2 mt-4 pt-3 border-top">
            <form action="<?= route_to('workspace.admin.access.change-requests.approve', $request['id']) ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-success rounded-3 px-4 fw-semibold"
                        data-confirm="Setujui dan terapkan perubahan profil ini secara atomik ke database pengguna?" data-title="Setujui Perubahan Profil" data-type="success" data-btn-text="Ya, Terapkan">
                    <i class="fas fa-check-double me-1"></i> Setujui &amp; Terapkan
                </button>
            </form>
            <form action="<?= route_to('workspace.admin.access.change-requests.revision', $request['id']) ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-info text-white rounded-3 px-3 fw-semibold"
                        data-confirm="Minta pemohon merevisi usulan perubahan profil ini?" data-title="Minta Revisi" data-type="info" data-btn-text="Kirim Revisi"
                        data-require-input="true" data-input-label="Catatan Revisi (Wajib)" data-input-name="reason">
                    <i class="fas fa-undo me-1"></i> Minta Revisi
                </button>
            </form>
            <form action="<?= route_to('workspace.admin.access.change-requests.reject', $request['id']) ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-outline-danger rounded-3 px-3 fw-semibold"
                        data-confirm="Tolak permohonan perubahan profil ini?" data-title="Tolak Permohonan" data-type="danger" data-btn-text="Ya, Tolak"
                        data-require-input="true" data-input-label="Alasan Penolakan (Wajib)" data-input-name="reason">
                    <i class="fas fa-times me-1"></i> Tolak
                </button>
            </form>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
