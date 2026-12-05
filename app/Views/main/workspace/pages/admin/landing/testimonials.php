<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/landing/_nav', ['activeCmsTab' => 'testimonials']) ?>

<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title"><iconify-icon icon="solar:chat-round-like-bold-duotone" style="color:#059669;"></iconify-icon><span>Testimoni Pengguna (<?= count($items) ?>)</span></h2>
            <span class="wsh-panel__sub">Kutipan umpan balik dari PPK, Pokja, Penyedia UMKM &amp; Auditor yang tampil di Beranda.</span>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenTestiModal(null)"><i class="fas fa-plus me-1"></i> Tambah Testimoni</button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th width="65">Urut</th><th>Responden</th><th>Kategori</th><th>Rating</th><th>Kutipan</th><th>Status</th><th class="text-end" width="150">Aksi</th></tr>
            </thead>
            <tbody>
                <?php foreach ($items as $t): $payload = json_encode($t, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE); ?>
                    <tr>
                        <td class="fw-bold text-navy">#<?= (int) ($t['sort_order'] ?? 1) ?></td>
                        <td>
                            <div class="fw-bold text-navy"><?= esc($t['name']) ?></div>
                            <div class="small text-muted"><?= esc(($t['role_title'] ?? '') . (! empty($t['organization']) ? ' · ' . $t['organization'] : '')) ?></div>
                        </td>
                        <td><span class="badge bg-info-subtle text-info"><?= esc($t['category'] ?? 'opd') ?></span></td>
                        <td class="text-warning fw-bold"><i class="fas fa-star me-1"></i><?= (int) ($t['rating'] ?? 5) ?></td>
                        <td class="small text-muted" style="max-width:280px;"><?= esc(mb_strimwidth((string) ($t['quote'] ?? ''), 0, 100, '...')) ?></td>
                        <td><span class="badge <?= ! empty($t['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= ! empty($t['is_active']) ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenTestiModal(<?= $payload ?>)'><i class="fas fa-edit"></i></button>
                            <form action="<?= route_to('workspace.admin.landing.testimonials.toggle', $t['id']) ?>" method="post" class="d-inline"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-warning rounded-2" data-confirm="Ubah status tampil testimoni ini?" data-title="Ubah Status Testimoni" data-type="warning" data-btn-text="Ya, Ubah"><i class="fas <?= ! empty($t['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i></button></form>
                            <form action="<?= route_to('workspace.admin.landing.testimonials.delete', $t['id']) ?>" method="post" class="d-inline"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Hapus testimoni dari &quot;<?= esc($t['name'], 'attr') ?>&quot;?" data-title="Hapus Testimoni" data-type="danger" data-btn-text="Ya, Hapus"><i class="fas fa-trash-alt"></i></button></form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Testimoni -->
<div class="modal fade" id="wsTestiModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--success"></div>
            <div class="modal-header border-bottom px-4 py-3"><h5 class="modal-title fw-bold text-navy mb-0" id="wsTestiModalTitle">Tambah Testimoni</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <form action="<?= route_to('workspace.admin.landing.testimonials.save') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="ts_id" value="0">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Nama Lengkap *</label><input type="text" name="name" id="ts_name" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Jabatan</label><input type="text" name="role_title" id="ts_role" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Instansi / OPD / Usaha</label><input type="text" name="organization" id="ts_org" class="form-control"></div>
                        <div class="col-md-3"><label class="form-label small fw-bold text-navy">Kategori</label><select name="category" id="ts_cat" class="form-select"><option value="opd">OPD / PPK</option><option value="pokja">Pokja Pemilihan</option><option value="penyedia">Penyedia / UMKM</option><option value="auditor">Auditor APIP</option></select></div>
                        <div class="col-md-3"><label class="form-label small fw-bold text-navy">Rating (1–5)</label><input type="number" name="rating" id="ts_rat" class="form-control" min="1" max="5" value="5"></div>
                        <div class="col-12"><label class="form-label small fw-bold text-navy">Kutipan Testimoni *</label><textarea name="quote" id="ts_quote" rows="3" class="form-control" required></textarea></div>
                        <div class="col-12"><label class="form-label small fw-bold text-navy">Pernyataan Dampak</label><input type="text" name="impact_statement" id="ts_imp" class="form-control"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Unggah Foto</label><input type="file" name="avatar_file" class="form-control" accept="image/*"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Path Avatar</label><input type="text" name="avatar_url" id="ts_ava" class="form-control" value="assets/main/images/testimonial/testimonial-1-1.jpg"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Urutan</label><input type="number" name="sort_order" id="ts_sort" class="form-control" min="1" value="<?= count($items) + 1 ?>"></div>
                        <div class="col-md-8 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="ts_active" checked><label class="form-check-label small fw-semibold text-navy" for="ts_active">Aktif</label></div></div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3"><button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"><i class="fas fa-save me-1"></i> Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<script>
function wsOpenTestiModal(data) {
    document.getElementById('wsTestiModalTitle').textContent = data ? 'Ubah Testimoni' : 'Tambah Testimoni';
    document.getElementById('ts_id').value       = data ? data.id : 0;
    document.getElementById('ts_name').value     = data ? (data.name || '') : '';
    document.getElementById('ts_role').value     = data ? (data.role_title || '') : '';
    document.getElementById('ts_org').value      = data ? (data.organization || '') : '';
    document.getElementById('ts_cat').value      = data ? (data.category || 'opd') : 'opd';
    document.getElementById('ts_rat').value      = data ? (data.rating || 5) : 5;
    document.getElementById('ts_quote').value    = data ? (data.quote || '') : '';
    document.getElementById('ts_imp').value      = data ? (data.impact_statement || '') : '';
    document.getElementById('ts_ava').value      = data ? (data.avatar_url || '') : 'assets/main/images/testimonial/testimonial-1-1.jpg';
    document.getElementById('ts_sort').value     = data ? (data.sort_order || 1) : <?= count($items) + 1 ?>;
    document.getElementById('ts_active').checked = data ? (parseInt(data.is_active || 0, 10) === 1) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsTestiModal')).show();
}
</script>

<?= $this->endSection() ?>
