<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/access/_nav', ['activeAccessTab' => 'procurement', 'isSuperAdmin' => $isSuperAdmin ?? false]) ?>

<!-- Panel 1: Antrean & Daftar Penugasan Peran Pengadaan -->
<div class="wsh-panel mb-4">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title"><iconify-icon icon="solar:user-check-rounded-bold-duotone" style="color:#d97706;"></iconify-icon><span>Penugasan &amp; Verifikasi Peran Pengadaan (<?= count($assignments) ?>)</span></h2>
            <span class="wsh-panel__sub">Penetapan PA, KPA, PPK, Pokja, Pejabat Pengadaan &amp; APIP (terpisah dari hak akses RBAC).</span>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <form action="<?= route_to('workspace.admin.approval-hub.normalize') ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <input type="hidden" name="return_to" value="procurement">
                <button type="submit"
                        class="btn btn-warning text-dark btn-sm rounded-3 px-3 fw-semibold"
                        data-confirm="Periksa seluruh pengajuan Verifikasi Peran Pengadaan PBJ: hapus dan bersihkan pengajuan dummy yang user-nya tidak ditemukan atau sudah terhapus?"
                        data-title="Normalisasi Peran Pengadaan"
                        data-type="warning"
                        data-btn-text="Normalisasi &amp; Bersihkan">
                    <i class="fas fa-broom me-1"></i> Normalisasi Data Dummy
                </button>
            </form>
            <button type="button" class="btn btn-success btn-sm rounded-3 px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsNewProcAssignModal"><i class="fas fa-plus me-1"></i> Tugaskan Pengguna</button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Pengguna</th><th>Peran Pengadaan</th><th>OPD / Unit</th><th>Status</th><th class="text-end" width="140">Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($assignments as $a):
                    $vst = (string) ($a['verification_status'] ?? 'pending');
                ?>
                    <tr>
                        <td>
                            <span role="button" tabindex="0" class="fw-bold text-navy ws-user-trigger d-inline-block" data-ws-user-id="<?= (int) $a['user_id'] ?>"><?= esc($a['user_name'] ?? '-') ?></span>
                            <div class="small text-muted"><?= esc($a['email'] ?? '-') ?></div>
                        </td>
                        <td><span class="badge bg-primary-subtle text-primary me-1"><?= esc($a['role_key'] ?? '') ?></span> <strong class="small text-navy"><?= esc($a['role_name'] ?? '-') ?></strong></td>
                        <td class="small"><?= esc($a['unit_name'] ?? '-') ?></td>
                        <td>
                            <span class="badge <?= $vst === 'verified' ? 'bg-success-subtle text-success' : ($vst === 'rejected' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis') ?>">
                                <?= esc(ucfirst($vst)) ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($vst === 'pending'): ?>
                                <form action="<?= route_to('workspace.admin.access.procurement.verify', $a['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?><input type="hidden" name="decision" value="verify">
                                    <button type="submit" class="btn btn-sm btn-success rounded-2" data-confirm="Verifikasi penugasan peran pengadaan ini?" data-title="Verifikasi Penugasan" data-type="success" data-btn-text="Verifikasi"><i class="fas fa-check"></i></button>
                                </form>
                                <form action="<?= route_to('workspace.admin.access.procurement.verify', $a['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?><input type="hidden" name="decision" value="reject">
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Tolak penugasan peran pengadaan ini?" data-title="Tolak Penugasan" data-type="danger" data-btn-text="Tolak"><i class="fas fa-times"></i></button>
                                </form>
                            <?php else: ?>
                                <a href="<?= route_to('workspace.admin.access.users.detail', $a['user_id']) ?>" class="btn btn-sm btn-outline-primary rounded-2"><i class="fas fa-eye"></i></a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Panel 2: Master Peran Pengadaan -->
<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title"><iconify-icon icon="solar:case-minimalistic-bold-duotone" style="color:#0c5aa6;"></iconify-icon><span>Master Peran Pengadaan (<?= count($roles) ?>)</span></h2>
            <span class="wsh-panel__sub">Referensi jabatan/fungsi pelaku pengadaan barang dan jasa sesuai Perpres PBJ.</span>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenProcRoleModal(null)"><i class="fas fa-plus me-1"></i> Tambah Master Peran</button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Key</th><th>Nama Peran</th><th>Pengguna</th><th>Status</th><th class="text-end" width="150">Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($roles as $r): $payload = json_encode($r, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>
                    <tr>
                        <td class="font-monospace fw-bold text-primary small"><?= esc($r['key']) ?></td>
                        <td>
                            <div class="fw-bold text-navy"><?= esc($r['name']) ?></div>
                            <div class="small text-muted text-truncate" style="max-width:340px;"><?= esc($r['description'] ?? '') ?></div>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?= (int) ($r['users_count'] ?? 0) ?> user</span></td>
                        <td><span class="badge <?= ! empty($r['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= ! empty($r['is_active']) ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenProcRoleModal(<?= $payload ?>)'><i class="fas fa-edit"></i></button>
                            <form action="<?= route_to('workspace.admin.access.procurement.toggle', $r['id']) ?>" method="post" class="d-inline"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-warning rounded-2" data-confirm="Ubah status aktif peran pengadaan ini?" data-title="Ubah Status" data-type="warning" data-btn-text="Ubah"><i class="fas <?= ! empty($r['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i></button></form>
                            <form action="<?= route_to('workspace.admin.access.procurement.delete', $r['id']) ?>" method="post" class="d-inline"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Hapus peran pengadaan &quot;<?= esc($r['name'], 'attr') ?>&quot;?" data-title="Hapus Peran Pengadaan" data-type="danger" data-btn-text="Hapus"><i class="fas fa-trash-alt"></i></button></form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Master Peran Pengadaan -->
<div class="modal fade" id="wsProcRoleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--primary"></div>
            <div class="modal-header border-bottom px-4 py-3"><h5 class="modal-title fw-bold text-navy mb-0" id="wsProcRoleModalTitle">Tambah Peran Pengadaan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <form action="<?= route_to('workspace.admin.access.procurement.save') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="pr_id" value="0">
                <div class="modal-body p-4">
                    <div class="mb-3"><label class="form-label small fw-bold text-navy">Key Kode *</label><input type="text" name="key" id="pr_key" class="form-control" required placeholder="ppk / pokja / pa"></div>
                    <div class="mb-3"><label class="form-label small fw-bold text-navy">Nama Peran *</label><input type="text" name="name" id="pr_name" class="form-control" required></div>
                    <div class="mb-3"><label class="form-label small fw-bold text-navy">Deskripsi</label><textarea name="description" id="pr_desc" rows="2" class="form-control"></textarea></div>
                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="pr_active" checked><label class="form-check-label small fw-semibold text-navy" for="pr_active">Aktif</label></div>
                </div>
                <div class="modal-footer border-top px-4 py-3"><button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tugaskan Peran ke Pengguna -->
<div class="modal fade" id="wsNewProcAssignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--success"></div>
            <div class="modal-header border-bottom px-4 py-3"><h5 class="modal-title fw-bold text-navy mb-0">Tugaskan Peran Pengadaan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <form action="<?= route_to('workspace.admin.access.procurement.assign') ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <div class="mb-3"><label class="form-label small fw-bold text-navy">Pengguna Aktif *</label><select name="user_id" class="form-select" required><option value="">-- Pilih Pengguna --</option><?php foreach ($usersList as $ul): ?><option value="<?= (int) $ul['id'] ?>"><?= esc($ul['name']) ?> (@<?= esc($ul['username']) ?>)</option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label small fw-bold text-navy">Peran Pengadaan *</label><select name="procurement_role_id" class="form-select" required><option value="">-- Pilih Peran --</option><?php foreach ($roles as $mr): if (! empty($mr['is_active'])): ?><option value="<?= (int) $mr['id'] ?>">[<?= esc($mr['key']) ?>] <?= esc($mr['name']) ?></option><?php endif; endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label small fw-bold text-navy">Unit Kerja / OPD (Opsional)</label><select name="organization_unit_id" class="form-select"><option value="">-- Ikuti OPD Profil ASN --</option><?php foreach ($opds as $op): ?><option value="<?= (int) $op['id'] ?>"><?= esc($op['name']) ?></option><?php endforeach; ?></select></div>
                    <div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="auto_verify" value="1" id="asnProcAuto" checked><label class="form-check-label small fw-semibold text-navy" for="asnProcAuto">Langsung Verifikasi (Verified)</label></div>
                </div>
                <div class="modal-footer border-top px-4 py-3"><button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-success rounded-3 px-4 fw-semibold">Simpan Penugasan</button></div>
            </form>
        </div>
    </div>
</div>

<script>
function wsOpenProcRoleModal(data) {
    document.getElementById('wsProcRoleModalTitle').textContent = data ? 'Ubah Peran Pengadaan' : 'Tambah Peran Pengadaan';
    document.getElementById('pr_id').value       = data ? data.id : 0;
    document.getElementById('pr_key').value      = data ? (data.key || '') : '';
    document.getElementById('pr_key').readOnly   = !!data;
    document.getElementById('pr_name').value     = data ? (data.name || '') : '';
    document.getElementById('pr_desc').value     = data ? (data.description || '') : '';
    document.getElementById('pr_active').checked = data ? (parseInt(data.is_active || 0, 10) === 1) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsProcRoleModal')).show();
}
</script>

<?= $this->endSection() ?>
