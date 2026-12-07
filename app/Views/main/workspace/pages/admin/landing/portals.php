<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/landing/_nav', ['activeCmsTab' => 'portals']) ?>

<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title">
                <iconify-icon icon="solar:link-circle-bold-duotone" style="color:#0284c7;"></iconify-icon>
                <span>Portal Mitra Eksternal PBJ (<?= count($portals) ?>)</span>
            </h2>
            <span class="wsh-panel__sub">Tautan ekosistem nasional &amp; daerah (SPSE, SiRUP, E-Katalog v6, Inaproc, Bela Pengadaan).</span>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenPortalModal(null)">
            <i class="fas fa-plus me-1"></i> Tambah Portal
        </button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th width="65">Urut</th>
                    <th>Nama Portal &amp; Akronim</th>
                    <th>Kategori</th>
                    <th>URL Tujuan</th>
                    <th>Status</th>
                    <th class="text-end" width="150">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($portals as $p):
                    $payload = json_encode($p, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td class="fw-bold text-navy">#<?= (int) ($p['sort_order'] ?? 1) ?></td>
                        <td>
                            <div class="fw-bold text-navy"><?= esc($p['name']) ?> <?php if (! empty($p['acronym'])): ?><span class="badge bg-light text-dark border ms-1"><?= esc($p['acronym']) ?></span><?php endif; ?></div>
                            <div class="small text-muted text-truncate" style="max-width:300px;"><?= esc($p['description'] ?? '') ?></div>
                        </td>
                        <td><span class="badge bg-info-subtle text-info"><?= esc(ucfirst((string) ($p['category'] ?? 'nasional'))) ?></span></td>
                        <td class="small"><a href="<?= esc($p['url'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="text-primary text-decoration-none"><?= esc($p['url']) ?></a></td>
                        <td><span class="badge <?= ! empty($p['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= ! empty($p['is_active']) ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenPortalModal(<?= $payload ?>)'><i class="fas fa-edit"></i></button>
                            <form action="<?= route_to('workspace.admin.landing.portals.toggle', $p['id']) ?>" method="post" class="d-inline"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-warning rounded-2" data-confirm="Ubah status portal eksternal ini?" data-title="Ubah Status Portal" data-type="warning" data-btn-text="Ya, Ubah"><i class="fas <?= ! empty($p['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i></button></form>
                            <form action="<?= route_to('workspace.admin.landing.portals.delete', $p['id']) ?>" method="post" class="d-inline"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Hapus portal &quot;<?= esc($p['name'], 'attr') ?>&quot;?" data-title="Hapus Portal" data-type="danger" data-btn-text="Ya, Hapus"><i class="fas fa-trash-alt"></i></button></form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Portal Eksternal -->
<div class="modal fade" id="wsPortalModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--primary"></div>
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-navy mb-0" id="wsPortalModalTitle">Tambah Portal Eksternal</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="<?= route_to('workspace.admin.landing.portals.save') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="pt_id" value="0">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-8"><label class="form-label small fw-bold text-navy">Nama Portal *</label><input type="text" name="name" id="pt_name" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Akronim</label><input type="text" name="acronym" id="pt_acro" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Kategori</label><select name="category" id="pt_cat" class="form-select"><option value="nasional">Nasional</option><option value="daerah">Daerah</option><option value="mitra">Mitra</option></select></div>
                        <div class="col-md-8"><label class="form-label small fw-bold text-navy">URL Tujuan *</label><input type="url" name="url" id="pt_url" class="form-control" required></div>
                        <div class="col-12"><label class="form-label small fw-bold text-navy">Deskripsi</label><textarea name="description" id="pt_desc" rows="2" class="form-control"></textarea></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Unggah Logo (Opsional)</label><input type="file" name="logo_file" class="form-control" accept="image/*"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Path Logo / Iconify</label><input type="text" name="logo_url" id="pt_logo" class="form-control" value="solar:server-square-bold"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Urutan</label><input type="number" name="sort_order" id="pt_sort" class="form-control" min="1" value="<?= count($portals) + 1 ?>"></div>
                        <div class="col-md-8 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="pt_active" checked><label class="form-check-label small fw-semibold text-navy" for="pt_active">Aktif</label></div></div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3"><button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"><i class="fas fa-save me-1"></i> Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<script>
function wsOpenPortalModal(data) {
    document.getElementById('wsPortalModalTitle').textContent = data ? 'Ubah Portal Eksternal' : 'Tambah Portal Eksternal';
    document.getElementById('pt_id').value       = data ? data.id : 0;
    document.getElementById('pt_name').value     = data ? (data.name || '') : '';
    document.getElementById('pt_acro').value     = data ? (data.acronym || '') : '';
    document.getElementById('pt_cat').value      = data ? (data.category || 'nasional') : 'nasional';
    document.getElementById('pt_url').value      = data ? (data.url || '') : '';
    document.getElementById('pt_desc').value     = data ? (data.description || '') : '';
    document.getElementById('pt_logo').value     = data ? (data.logo_url || 'solar:server-square-bold') : 'solar:server-square-bold';
    document.getElementById('pt_sort').value     = data ? (data.sort_order || 1) : <?= count($portals) + 1 ?>;
    document.getElementById('pt_active').checked = data ? (parseInt(data.is_active || 0, 10) === 1) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsPortalModal')).show();
}
</script>

<?= $this->endSection() ?>
