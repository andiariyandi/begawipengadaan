<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/access/_nav', ['activeAccessTab' => 'roles', 'isSuperAdmin' => $isSuperAdmin ?? false]) ?>

<!-- Panel 1: Daftar Role RBAC -->
<div class="wsh-panel mb-4">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title"><iconify-icon icon="solar:user-shield-bold-duotone" style="color:#dc2626;"></iconify-icon><span>Manajemen Role Sistem (Khusus Super Administrator)</span></h2>
            <span class="wsh-panel__sub">Super Administrator dikunci penuh seluruh permission; role non-sistem dapat dimodifikasi atau dihapus.</span>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenRbacRoleModal(null)"><i class="fas fa-plus me-1"></i> Tambah Role Baru</button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Key</th><th>Nama Role</th><th>Pengguna Aktif</th><th>Izin Permission</th><th>Tipe</th><th class="text-end" width="130">Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($roles as $r): $payload = json_encode($r, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>
                    <tr>
                        <td class="font-monospace fw-bold text-primary small"><?= esc($r['key']) ?></td>
                        <td><div class="fw-bold text-navy"><?= esc($r['name']) ?></div><div class="small text-muted"><?= esc($r['description'] ?? '') ?></div></td>
                        <td><span class="badge bg-info-subtle text-info"><?= (int) ($r['user_count'] ?? 0) ?> user</span></td>
                        <td><span class="badge bg-light text-dark border"><?= (int) ($r['permission_count'] ?? 0) ?> izin</span></td>
                        <td><span class="badge <?= ! empty($r['is_system']) ? 'bg-danger-subtle text-danger' : 'bg-secondary-subtle text-secondary' ?>"><?= ! empty($r['is_system']) ? 'Sistem' : 'Kustom' ?></span></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenRbacRoleModal(<?= $payload ?>)'><i class="fas fa-edit"></i></button>
                            <?php if (empty($r['is_system'])): ?>
                                <form action="<?= route_to('workspace.admin.access.roles.delete', $r['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Hapus role kustom &quot;<?= esc($r['name'], 'attr') ?>&quot;?" data-title="Hapus Role" data-type="danger" data-btn-text="Hapus"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Panel 2: Matriks Role x Permission -->
<div class="wsh-panel p-4">
    <form action="<?= route_to('workspace.admin.access.roles.matrix') ?>" method="post">
        <?= csrf_field() ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h3 class="wsh-panel__title mb-0"><iconify-icon icon="solar:checklist-minimalistic-bold-duotone" style="color:#0c5aa6;"></iconify-icon><span>Matriks Role &times; Permission</span></h3>
                <span class="wsh-panel__sub">Atur detail kewenangan per modul secara granular.</span>
            </div>
            <button type="submit" class="btn btn-success btn-sm rounded-3 px-4 fw-semibold"
                    data-confirm="Sinkronkan perubahan matriks izin hak akses untuk seluruh role?" data-title="Sinkronisasi Matriks RBAC" data-type="warning" data-btn-text="Ya, Sinkronkan">
                <i class="fas fa-save me-1"></i> Simpan Matriks RBAC
            </button>
        </div>

        <div class="table-responsive ws-table-keep">
            <table class="table table-sm table-bordered align-middle mb-0 ws-no-datatable" style="font-size:0.78rem;">
                <thead class="table-light">
                    <tr>
                        <th style="min-width:220px;">Domain &amp; Permission</th>
                        <?php foreach ($roles as $r): ?>
                            <th class="text-center text-nowrap px-2"><?= esc($r['name']) ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($groupedPerms as $dom => $perms): ?>
                        <tr class="table-secondary"><td colspan="<?= count($roles) + 1 ?>" class="fw-bold text-navy text-uppercase small py-1.5"><?= esc($dom) ?></td></tr>
                        <?php foreach ($perms as $p): $pid = (int) $p['id']; ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-navy"><?= esc($p['name']) ?></div>
                                    <code class="text-muted" style="font-size:0.7rem;"><?= esc($p['key']) ?></code>
                                </td>
                                <?php foreach ($roles as $r):
                                    $rid = (int) $r['id'];
                                    $isSA = ($r['key'] ?? '') === 'super_administrator';
                                    $has = $isSA || in_array($pid, $matrix[$rid] ?? [], true);
                                ?>
                                    <td class="text-center">
                                        <input type="checkbox" name="matrix[<?= $rid ?>][]" value="<?= $pid ?>" class="form-check-input" <?= $has ? 'checked' : '' ?> <?= $isSA ? 'disabled' : '' ?>>
                                    </td>
                                <?php endforeach; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </form>
</div>

<!-- Modal Role RBAC -->
<div class="modal fade" id="wsRbacRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--danger"></div>
            <div class="modal-header border-bottom px-4 py-3"><h5 class="modal-title fw-bold text-navy mb-0" id="wsRbacRoleModalTitle">Tambah Role RBAC</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <form action="<?= route_to('workspace.admin.access.roles.save') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="rl_id" value="0">
                <div class="modal-body p-4">
                    <div class="mb-3"><label class="form-label small fw-bold text-navy">Key Unik Role *</label><input type="text" name="key" id="rl_key" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label small fw-bold text-navy">Nama Tampilan Role *</label><input type="text" name="name" id="rl_name" class="form-control" required></div>
                    <div class="mb-0"><label class="form-label small fw-bold text-navy">Deskripsi</label><textarea name="description" id="rl_desc" rows="2" class="form-control"></textarea></div>
                </div>
                <div class="modal-footer border-top px-4 py-3"><button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Simpan Role</button></div>
            </form>
        </div>
    </div>
</div>

<script>
function wsOpenRbacRoleModal(data) {
    document.getElementById('wsRbacRoleModalTitle').textContent = data ? 'Ubah Role RBAC' : 'Tambah Role RBAC';
    document.getElementById('rl_id').value       = data ? data.id : 0;
    document.getElementById('rl_key').value      = data ? (data.key || '') : '';
    document.getElementById('rl_key').readOnly   = !!data;
    document.getElementById('rl_name').value     = data ? (data.name || '') : '';
    document.getElementById('rl_desc').value     = data ? (data.description || '') : '';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsRbacRoleModal')).show();
}
</script>

<?= $this->endSection() ?>
