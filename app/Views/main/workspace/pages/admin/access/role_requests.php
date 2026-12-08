<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/access/_nav', ['activeAccessTab' => 'role_requests', 'isSuperAdmin' => $isSuperAdmin ?? false]) ?>

<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title"><iconify-icon icon="solar:user-tag-bold-duotone" style="color:#0c5aa6;"></iconify-icon><span>Antrean Permohonan Penambahan Role (<?= count($items) ?>)</span></h2>
            <span class="wsh-panel__sub">Review pengajuan elevasi peran pengguna (Trainer / Operator) dengan proteksi Anti Self-Approval.</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>ID</th><th>Pemohon</th><th>Role Diminta</th><th>Alasan</th><th>Status</th><th>Tanggal</th><th class="text-end" width="160">Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($items as $it):
                    $st = (string) ($it['status'] ?? 'submitted');
                    $cls = match ($st) {
                        'approved'          => 'bg-success-subtle text-success',
                        'rejected'          => 'bg-danger-subtle text-danger',
                        'revision_required' => 'bg-info-subtle text-info',
                        default             => 'bg-warning-subtle text-warning-emphasis',
                    };
                ?>
                    <tr>
                        <td class="fw-bold text-navy">#<?= (int) $it['id'] ?></td>
                        <td>
                            <span role="button" tabindex="0" class="fw-bold text-navy ws-user-trigger d-inline-block" data-ws-user-id="<?= (int) $it['user_id'] ?>"><?= esc($it['user_name'] ?? '-') ?></span>
                            <div class="small text-muted"><?= esc($it['email'] ?? '-') ?></div>
                        </td>
                        <td><span class="badge bg-primary-subtle text-primary"><?= esc($it['role_name'] ?? $it['role_key']) ?></span></td>
                        <td class="small text-muted" style="max-width:240px;"><?= esc($it['reason'] ?: '-') ?></td>
                        <td><span class="badge <?= $cls ?>"><?= esc(ucwords(str_replace('_', ' ', $st))) ?></span></td>
                        <td class="small"><?= esc(date('d M Y H:i', strtotime((string) $it['created_at']))) ?></td>
                        <td class="text-end text-nowrap">
                            <?php if (in_array($st, ['submitted', 'in_review', 'revision_required'], true)): ?>
                                <form action="<?= route_to('workspace.admin.access.role-requests.approve', $it['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-success rounded-2" data-confirm="Setujui permohonan penambahan role ini?" data-title="Setujui Permohonan Role" data-type="success" data-btn-text="Setujui"><i class="fas fa-check"></i></button>
                                </form>
                                <form action="<?= route_to('workspace.admin.access.role-requests.revision', $it['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-info text-white rounded-2" data-confirm="Minta revisi pengajuan role ini?" data-title="Minta Revisi" data-type="info" data-btn-text="Kirim Revisi" data-require-input="true" data-input-label="Catatan Revisi (Wajib)" data-input-name="reason"><i class="fas fa-undo"></i></button>
                                </form>
                                <form action="<?= route_to('workspace.admin.access.role-requests.reject', $it['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Tolak permohonan role ini?" data-title="Tolak Permohonan Role" data-type="danger" data-btn-text="Tolak" data-require-input="true" data-input-label="Alasan Penolakan (Wajib)" data-input-name="reason"><i class="fas fa-times"></i></button>
                                </form>
                            <?php else: ?>
                                <a href="<?= route_to('workspace.admin.access.users.detail', $it['user_id']) ?>" class="btn btn-sm btn-outline-primary rounded-2"><i class="fas fa-eye"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
