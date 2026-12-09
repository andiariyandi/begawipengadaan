<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/knowledge/_nav', ['activeKnwTab' => 'categories']) ?>

<?php
$categories  = $categories ?? [];
$flatOptions = $flatOptions ?? [];
$parentNames = [];
foreach ($categories as $c) {
    $parentNames[(int) $c['id']] = $c['name'];
}
?>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Kategori Bunga Rampai PBJ (<?= count($categories) ?>)</h1>
            <p class="small text-muted mb-0">Kelola kategori hierarkis untuk pengelompokan Artikel, Studi Kasus, FAQ, dan Template.</p>
        </div>
        <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenKnwCatModal(null)">
            <i class="fas fa-plus me-1"></i>Tambah Kategori
        </button>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="15" data-ws-title="Kategori Bunga Rampai">
            <thead>
                <tr>
                    <th width="70">Urut</th>
                    <th>Nama &amp; Slug Kategori</th>
                    <th>Induk</th>
                    <th>Jumlah Konten</th>
                    <th>Status</th>
                    <th class="text-end no-export" width="150" data-nosort="1">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada kategori bunga rampai.</td></tr>
                <?php else: foreach ($categories as $cat):
                    $payload = json_encode($cat, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td data-label="Urutan"><span class="badge bg-light text-dark border">#<?= (int) ($cat['sort_order'] ?? 0) ?></span></td>
                        <td data-label="Kategori">
                            <div class="fw-bold text-navy"><?= esc($cat['name']) ?></div>
                            <code class="small text-muted"><?= esc($cat['slug']) ?></code>
                        </td>
                        <td data-label="Induk" class="small text-muted"><?= ! empty($cat['parent_id']) ? esc($parentNames[(int) $cat['parent_id']] ?? '-') : 'Root' ?></td>
                        <td data-label="Konten"><span class="badge bg-primary-subtle text-primary"><?= (int) ($cat['content_count'] ?? 0) ?> konten</span></td>
                        <td data-label="Status">
                            <span class="badge <?= ! empty($cat['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                <?= ! empty($cat['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenKnwCatModal(<?= $payload ?>)' title="Ubah Kategori">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="<?= route_to('workspace.admin.knowledge.categories.toggle', $cat['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2" title="Toggle Aktif">
                                    <i class="fas <?= ! empty($cat['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.knowledge.categories.delete', $cat['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus"
                                        data-confirm="Hapus kategori &quot;<?= esc($cat['name'], 'attr') ?>&quot;?" data-title="Hapus Kategori" data-type="danger" data-btn-text="Hapus">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Tambah / Ubah Kategori -->
<div class="modal fade" id="wsKnwCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.knowledge.categories.save') ?>" method="post" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="kcId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="kcModalTitle">Tambah Kategori</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Nama Kategori <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="kcName" class="form-control ws-ev-touch-input" required maxlength="255">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Slug URL</label>
                    <input type="text" name="slug" id="kcSlug" class="form-control ws-ev-touch-input" maxlength="255" placeholder="otomatis-dari-nama">
                </div>
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label small fw-bold">Kategori Induk</label>
                        <select name="parent_id" id="kcParent" class="form-select ws-ev-touch-input">
                            <option value="">— Tingkat Utama (Root) —</option>
                            <?php foreach ($flatOptions as $fo): ?>
                                <option value="<?= (int) $fo['id'] ?>"><?= esc($fo['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-bold">Urutan</label>
                        <input type="number" name="sort_order" id="kcSort" min="0" class="form-control ws-ev-touch-input" value="0">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Deskripsi</label>
                    <textarea name="description" id="kcDesc" rows="3" class="form-control"></textarea>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="kcActive" value="1" checked>
                    <label class="form-check-label small fw-bold" for="kcActive">Aktif</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold">Simpan Kategori</button>
            </div>
        </form>
    </div>
</div>

<script>
window.wsOpenKnwCatModal = function (cat) {
    document.getElementById('kcModalTitle').textContent = cat ? 'Ubah Kategori Bunga Rampai' : 'Tambah Kategori Baru';
    document.getElementById('kcId').value = cat ? cat.id : '';
    document.getElementById('kcName').value = cat ? (cat.name || '') : '';
    document.getElementById('kcSlug').value = cat ? (cat.slug || '') : '';
    document.getElementById('kcParent').value = cat ? (cat.parent_id || '') : '';
    document.getElementById('kcSort').value = cat ? (cat.sort_order ?? 0) : 0;
    document.getElementById('kcDesc').value = cat ? (cat.description || '') : '';
    document.getElementById('kcActive').checked = cat ? !!Number(cat.is_active) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsKnwCategoryModal')).show();
};
</script>

<?= $this->endSection() ?>
