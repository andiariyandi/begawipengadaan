<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/access/_nav', ['activeAccessTab' => 'change_requests', 'isSuperAdmin' => $isSuperAdmin ?? false]) ?>

<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title"><iconify-icon icon="solar:user-edit-bold-duotone" style="color:#0284c7;"></iconify-icon><span>Permohonan Perubahan Profil (<?= count($items) ?>)</span></h2>
            <span class="wsh-panel__sub">Tinjau perbandingan data sebelum &amp; sesudah sebelum menerapkan pembaruan profil pengguna.</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>ID</th><th>Pengguna</th><th>Tipe</th><th>Alasan Pengajuan</th><th>Status</th><th>Tanggal</th><th class="text-end">Aksi</th></tr></thead>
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
                        <td><span class="badge bg-light text-dark border"><?= strtoupper(esc((string) ($it['profile_type'] ?? 'public'))) ?></span></td>
                        <td class="small text-muted" style="max-width:260px;"><?= esc($it['reason'] ?: '-') ?></td>
                        <td><span class="badge <?= $cls ?>"><?= esc(ucwords(str_replace('_', ' ', $st))) ?></span></td>
                        <td class="small"><?= esc(date('d M Y H:i', strtotime((string) $it['created_at']))) ?></td>
                        <td class="text-end">
                            <a href="<?= route_to('workspace.admin.access.change-requests.detail', $it['id']) ?>" class="btn btn-sm btn-primary rounded-3 px-3">
                                <i class="fas fa-search me-1"></i> Tinjau Diff
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
