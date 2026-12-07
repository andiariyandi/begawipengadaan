<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/access/_nav', ['activeAccessTab' => 'opd', 'isSuperAdmin' => $isSuperAdmin ?? false]) ?>

<?php if ($unlinkedMatchable > 0): ?>
<div class="wsh-panel p-3 mb-3 border border-info-subtle" style="background:#eff6ff;">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="small text-dark">
            <strong class="text-primary"><i class="fas fa-link me-1"></i> Rekonsiliasi ASN ↔ OPD:</strong>
            Terdapat <strong><?= (int) $unlinkedMatchable ?></strong> profil ASN yang nama unitnya cocok persis dengan master OPD tetapi belum memiliki `organization_unit_id`.
        </div>
        <form action="<?= route_to('workspace.admin.access.opd.reconcile') ?>" method="post" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-primary rounded-3 fw-semibold"
                    data-confirm="Tautkan otomatis seluruh profil ASN yang cocok nama OPD-nya ke master ID unit organisasi?" data-title="Tautkan ASN ke OPD" data-type="info" data-btn-text="Tautkan Sekarang">
                <i class="fas fa-magic me-1"></i> Tautkan Otomatis
            </button>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title"><iconify-icon icon="solar:buildings-2-bold-duotone" style="color:#0c5aa6;"></iconify-icon><span>Master Unit Organisasi / OPD (<?= count($units) ?>)</span></h2>
            <span class="wsh-panel__sub">Daftar resmi perangkat daerah Provinsi Lampung beserta jumlah SDM ASN tertaut.</span>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenOpdModal(null)"><i class="fas fa-plus me-1"></i> Tambah OPD</button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Kode</th><th>Nama Unit / OPD</th><th>Tipe</th><th>Induk</th><th>ASN Tertaut</th><th>Status</th><th class="text-end" width="130">Aksi</th></tr></thead>
            <tbody>
                <?php foreach ($units as $u): $payload = json_encode($u, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>
                    <tr>
                        <td class="font-monospace fw-bold text-primary small"><?= esc($u['code']) ?></td>
                        <td class="fw-bold text-navy"><?= esc($u['name']) ?></td>
                        <td><span class="badge bg-info-subtle text-info"><?= esc($u['type'] ?? '-') ?></span></td>
                        <td class="small text-muted"><?= esc($u['parent_name'] ?? '-') ?></td>
                        <td><span class="badge bg-light text-dark border"><?= (int) ($u['asn_count'] ?? 0) ?> ASN</span></td>
                        <td><span class="badge <?= ! empty($u['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= ! empty($u['is_active']) ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenOpdModal(<?= $payload ?>)'><i class="fas fa-edit"></i></button>
                            <form action="<?= route_to('workspace.admin.access.opd.toggle', $u['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2" data-confirm="Ubah status aktif unit organisasi ini?" data-title="Toggle Status OPD" data-type="warning" data-btn-text="Ya, Ubah"><i class="fas <?= ! empty($u['is_active']) ? 'fa-toggle-on text-success' : 'fa-toggle-off' ?>"></i></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah/Ubah OPD -->
<div class="modal fade" id="wsOpdModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--primary"></div>
            <div class="modal-header border-bottom px-4 py-3"><h5 class="modal-title fw-bold text-navy mb-0" id="wsOpdModalTitle">Tambah Unit Organisasi</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <form action="<?= route_to('workspace.admin.access.opd.save') ?>" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="opd_id" value="0">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-5"><label class="form-label small fw-bold text-navy">Kode OPD *</label><input type="text" name="code" id="opd_code" class="form-control" required></div>
                        <div class="col-md-7"><label class="form-label small fw-bold text-navy">Tipe Unit *</label><input type="text" name="type" id="opd_type" class="form-control" required placeholder="Dinas / Biro / Badan"></div>
                        <div class="col-12"><label class="form-label small fw-bold text-navy">Nama Resmi Unit Organisasi *</label><input type="text" name="name" id="opd_name" class="form-control" required></div>
                        <div class="col-md-8">
                            <label class="form-label small fw-bold text-navy">Unit Induk (Opsional)</label>
                            <select name="parent_id" id="opd_parent" class="form-select">
                                <option value="">-- Tidak Ada Induk --</option>
                                <?php foreach ($units as $pu): ?><option value="<?= (int) $pu['id'] ?>"><?= esc($pu['name']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Urutan</label><input type="number" name="sort_order" id="opd_sort" class="form-control" value="0"></div>
                        <div class="col-12"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="opd_active" checked><label class="form-check-label small fw-semibold text-navy" for="opd_active">Aktif</label></div></div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3"><button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Simpan OPD</button></div>
            </form>
        </div>
    </div>
</div>

<script>
function wsOpenOpdModal(data) {
    document.getElementById('wsOpdModalTitle').textContent = data ? 'Ubah Unit Organisasi' : 'Tambah Unit Organisasi';
    document.getElementById('opd_id').value     = data ? data.id : 0;
    document.getElementById('opd_code').value   = data ? (data.code || '') : '';
    document.getElementById('opd_type').value   = data ? (data.type || 'Dinas') : 'Dinas';
    document.getElementById('opd_name').value   = data ? (data.name || '') : '';
    document.getElementById('opd_parent').value = data ? (data.parent_id || '') : '';
    document.getElementById('opd_sort').value   = data ? (data.sort_order || 0) : 0;
    document.getElementById('opd_active').checked = data ? (parseInt(data.is_active || 0, 10) === 1) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsOpdModal')).show();
}
</script>

<?= $this->endSection() ?>
