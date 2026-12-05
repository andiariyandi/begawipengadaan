<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/landing/_nav', ['activeCmsTab' => 'team']) ?>

<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title"><iconify-icon icon="solar:users-group-two-rounded-bold-duotone" style="color:#d97706;"></iconify-icon><span>Tim Inovator &amp; Pembina (<?= count($members) ?>)</span></h2>
            <span class="wsh-panel__sub">Profil pimpinan, pembina &amp; pengembang pada Beranda dan halaman Tentang Kami.</span>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenTeamModal(null)"><i class="fas fa-plus me-1"></i> Tambah Anggota</button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th width="65">Urut</th><th width="70">Foto</th><th>Nama &amp; Jabatan</th><th>Kategori</th><th>Badge</th><th>Status</th><th class="text-end" width="150">Aksi</th></tr>
            </thead>
            <tbody>
                <?php foreach ($members as $m):
                    $sl = json_decode((string) ($m['social_links'] ?? '{}'), true) ?: [];
                    $m['_badge'] = $sl['badge'] ?? 'Kolaborator';
                    $photoUrl = str_starts_with((string) ($m['photo_url'] ?? ''), 'http') ? $m['photo_url'] : base_url(ltrim((string) ($m['photo_url'] ?? 'assets/main/images/team/team-1-1.jpg'), '/'));
                    $payload = json_encode($m, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td class="fw-bold text-navy">#<?= (int) ($m['sort_order'] ?? 1) ?></td>
                        <td><img src="<?= esc($photoUrl, 'attr') ?>" alt="Tim" class="rounded-circle border" style="width:44px; height:44px; object-fit:cover;"></td>
                        <td><div class="fw-bold text-navy"><?= esc($m['name']) ?></div><div class="small text-muted"><?= esc($m['role_title'] ?? '') ?></div></td>
                        <td><span class="badge bg-info-subtle text-info"><?= esc(ucfirst((string) ($m['category'] ?? 'pembina'))) ?></span></td>
                        <td><span class="badge bg-light text-dark border"><?= esc($m['_badge']) ?></span></td>
                        <td><span class="badge <?= ! empty($m['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= ! empty($m['is_active']) ? 'Aktif' : 'Nonaktif' ?></span></td>
                        <td class="text-end text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenTeamModal(<?= $payload ?>)'><i class="fas fa-edit"></i></button>
                            <form action="<?= route_to('workspace.admin.landing.team.toggle', $m['id']) ?>" method="post" class="d-inline"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-warning rounded-2" data-confirm="Ubah status tampil anggota tim ini?" data-title="Ubah Status Anggota" data-type="warning" data-btn-text="Ya, Ubah"><i class="fas <?= ! empty($m['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i></button></form>
                            <form action="<?= route_to('workspace.admin.landing.team.delete', $m['id']) ?>" method="post" class="d-inline"><?= csrf_field() ?><button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Hapus &quot;<?= esc($m['name'], 'attr') ?>&quot; dari daftar tim?" data-title="Hapus Anggota Tim" data-type="danger" data-btn-text="Ya, Hapus"><i class="fas fa-trash-alt"></i></button></form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tim Inovator -->
<div class="modal fade" id="wsTeamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--warning"></div>
            <div class="modal-header border-bottom px-4 py-3"><h5 class="modal-title fw-bold text-navy mb-0" id="wsTeamModalTitle">Tambah Anggota Tim</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <form action="<?= route_to('workspace.admin.landing.team.save') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="tm_id" value="0">
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Nama Lengkap *</label><input type="text" name="name" id="tm_name" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Jabatan / Peran *</label><input type="text" name="role_title" id="tm_role" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Kategori</label><select name="category" id="tm_cat" class="form-select"><option value="pembina">Pembina</option><option value="pengembang">Pengembang</option><option value="narasumber">Narasumber</option></select></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Badge</label><input type="text" name="badge" id="tm_badge" class="form-control" value="Kolaborator"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">NIP (Opsional)</label><input type="text" name="nip" id="tm_nip" class="form-control"></div>
                        <div class="col-12"><label class="form-label small fw-bold text-navy">Biografi Singkat</label><textarea name="bio" id="tm_bio" rows="2" class="form-control"></textarea></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Unggah Foto</label><input type="file" name="photo_file" class="form-control" accept="image/*"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Path Foto</label><input type="text" name="photo_url" id="tm_photo" class="form-control" value="assets/main/images/team/team-1-1.jpg"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Urutan</label><input type="number" name="sort_order" id="tm_sort" class="form-control" min="1" value="<?= count($members) + 1 ?>"></div>
                        <div class="col-md-8 d-flex align-items-end"><div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="is_active" value="1" id="tm_active" checked><label class="form-check-label small fw-semibold text-navy" for="tm_active">Aktif</label></div></div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3"><button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"><i class="fas fa-save me-1"></i> Simpan</button></div>
            </form>
        </div>
    </div>
</div>

<script>
function wsOpenTeamModal(data) {
    document.getElementById('wsTeamModalTitle').textContent = data ? 'Ubah Anggota Tim' : 'Tambah Anggota Tim';
    document.getElementById('tm_id').value       = data ? data.id : 0;
    document.getElementById('tm_name').value     = data ? (data.name || '') : '';
    document.getElementById('tm_role').value     = data ? (data.role_title || '') : '';
    document.getElementById('tm_cat').value      = data ? (data.category || 'pembina') : 'pembina';
    document.getElementById('tm_badge').value    = data ? (data._badge || 'Kolaborator') : 'Kolaborator';
    document.getElementById('tm_nip').value      = data ? (data.nip || '') : '';
    document.getElementById('tm_bio').value      = data ? (data.bio || '') : '';
    document.getElementById('tm_photo').value    = data ? (data.photo_url || '') : 'assets/main/images/team/team-1-1.jpg';
    document.getElementById('tm_sort').value     = data ? (data.sort_order || 1) : <?= count($members) + 1 ?>;
    document.getElementById('tm_active').checked = data ? (parseInt(data.is_active || 0, 10) === 1) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsTeamModal')).show();
}
</script>

<?= $this->endSection() ?>
