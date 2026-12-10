<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/regulations/_nav', ['activeRegTab' => 'categories']) ?>

<?php
$categories        = $categories ?? [];
$coreCategorySlugs = $coreCategorySlugs ?? [];
?>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Kategori &amp; Cover Regulasi PBJ (<?= count($categories) ?>)</h1>
            <p class="small text-muted mb-0">Setiap kategori memiliki cover banner resmi (otomatis diwarisi oleh seluruh regulasi dalam kategori tersebut di Workspace &amp; Landing Page).</p>
        </div>
        <div class="d-flex flex-wrap gap-2 ws-reg-mob-actions">
            <form action="<?= route_to('workspace.admin.regulations.normalize') ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold"
                        data-confirm="Bersihkan seluruh cover kategori sebelumnya, selaraskan 9 kategori utama (01–09) & 12 siklus PBJ tanpa menghapus regulasi, serta generate ulang seluruh cover kategori beresolusi tajam?"
                        data-title="Generate & Selaraskan Kategori" data-type="info" data-btn-text="Generate & Selaraskan">
                    <i class="fas fa-magic me-1"></i>Generate Cover & Selaraskan Kategori
                </button>
            </form>
            <button type="button" class="btn btn-primary btn-sm rounded-3 px-3 fw-semibold" onclick="wsOpenRegCatModal(null)">
                <i class="fas fa-plus me-1"></i>Tambah Kategori
            </button>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="15" data-ws-title="Kategori Regulasi PBJ">
            <thead>
                <tr>
                    <th width="130" data-nosort="1" class="no-sort no-export">Cover Kategori</th>
                    <th>Nama, Slug &amp; Ikon</th>
                    <th>Deskripsi</th>
                    <th>Jumlah Dokumen</th>
                    <th>Status</th>
                    <th class="text-end no-export" width="160" data-nosort="1">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($categories)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada kategori regulasi.</td></tr>
                <?php else: foreach ($categories as $cat):
                    $coverId = (int) ($cat['icon_file_id'] ?? 0);
                    $isCore  = in_array((string) ($cat['slug'] ?? ''), $coreCategorySlugs, true);
                    $catData = array_merge($cat, ['cover_url' => $coverId > 0 ? site_url('file/' . $coverId) : '', 'is_core' => $isCore ? 1 : 0]);
                    $payload = json_encode($catData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                ?>
                    <tr>
                        <td data-label="Cover">
                            <div class="rounded-3 overflow-hidden border bg-light d-flex align-items-center justify-content-center" style="width: 112px; height: 60px;">
                                <?php if ($coverId > 0): ?>
                                    <img src="<?= site_url('file/' . $coverId) ?>" alt="<?= esc($cat['name'], 'attr') ?>" class="w-100 h-100 object-fit-cover" loading="lazy">
                                <?php else: ?>
                                    <iconify-icon icon="<?= esc($cat['icon_class'] ?? 'solar:document-outline', 'attr') ?>" class="text-primary fs-3"></iconify-icon>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td data-label="Kategori">
                            <div class="d-flex flex-wrap align-items-center gap-1 mb-1">
                                <?php if (! empty($cat['code'])): ?>
                                    <span class="badge bg-dark text-white"><?= esc($cat['code']) ?></span>
                                <?php endif; ?>
                                <?php if (! empty($cat['is_archive_bucket'])): ?>
                                    <span class="badge bg-danger-subtle text-danger">Arsip Historis</span>
                                <?php endif; ?>
                                <span class="badge bg-light text-muted border">Urut #<?= (int) ($cat['sort_order'] ?? 0) ?></span>
                            </div>
                            <div class="fw-bold text-navy"><?= esc($cat['name']) ?></div>
                            <code class="small text-muted d-block"><?= esc($cat['slug']) ?></code>
                            <span class="badge bg-light text-secondary border mt-1" style="font-size: 0.68rem;">
                                <iconify-icon icon="<?= esc($cat['icon_class'] ?? 'solar:document-outline', 'attr') ?>" class="me-1 align-middle"></iconify-icon><?= esc($cat['icon_class'] ?? 'solar:document-outline') ?>
                            </span>
                        </td>
                        <td data-label="Deskripsi" class="small text-muted"><?= esc(mb_strimwidth((string) ($cat['description'] ?: '-'), 0, 100, '...')) ?></td>
                        <td data-label="Dokumen">
                            <a href="<?= route_to('workspace.admin.regulations') . '?category_id=' . (int) $cat['id'] ?>" class="badge bg-primary-subtle text-primary text-decoration-none">
                                <?= (int) ($cat['regulation_count'] ?? 0) ?> regulasi
                            </a>
                        </td>
                        <td data-label="Status">
                            <span class="badge <?= ! empty($cat['is_active']) ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>">
                                <?= ! empty($cat['is_active']) ? 'Aktif' : 'Nonaktif' ?>
                            </span>
                        </td>
                        <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenRegCatModal(<?= $payload ?>)' title="Ubah Kategori & Cover">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form action="<?= route_to('workspace.admin.regulations.categories.toggle', $cat['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-warning rounded-2"
                                        title="<?= $isCore ? 'Kategori inti 01–09 wajib tetap aktif' : 'Toggle Aktif' ?>"
                                        <?= $isCore ? 'disabled' : '' ?>>
                                    <i class="fas <?= ! empty($cat['is_active']) ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                </button>
                            </form>
                            <form action="<?= route_to('workspace.admin.regulations.categories.delete', $cat['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="<?= $isCore ? 'Kategori inti 01–09 tidak dapat dihapus' : 'Hapus' ?>"
                                        <?= $isCore ? 'disabled' : '' ?>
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

<!-- Modal Tambah / Ubah Kategori + Upload Cover Kategori -->
<div class="modal fade" id="wsRegCategoryModal" tabindex="-1" aria-labelledby="rcModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.regulations.categories.save') ?>" method="post" enctype="multipart/form-data" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="rcId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="rcModalTitle">Tambah Kategori Regulasi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12 col-md-7">
                        <div class="row g-2 mb-3">
                            <div class="col-6 col-sm-4">
                                <label for="rcCode" class="form-label small fw-bold">Kode (01–09)</label>
                                <input type="text" name="code" id="rcCode" class="form-control ws-ev-touch-input" maxlength="8" placeholder="01">
                            </div>
                            <div class="col-6 col-sm-4">
                                <label class="form-label small fw-bold">Urutan</label>
                                <input type="number" name="sort_order" id="rcSortOrder" class="form-control ws-ev-touch-input" min="0" value="0">
                            </div>
                            <div class="col-12 col-sm-4 d-flex align-items-end pb-1">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_archive_bucket" id="rcArchiveBucket" value="1">
                                    <label class="form-check-label small fw-bold text-danger" for="rcArchiveBucket">Bucket Arsip</label>
                                </div>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Nama Kategori <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="rcName" class="form-control ws-ev-touch-input" required maxlength="255" placeholder="Contoh: Peraturan Presiden (Perpres)">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Slug URL</label>
                            <input type="text" name="slug" id="rcSlug" class="form-control ws-ev-touch-input" maxlength="255" placeholder="otomatis-dari-nama">
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-bold">Ikon Kategori (Solar Icon)</label>
                            <input type="text" name="icon_class" id="rcIconClass" class="form-control ws-ev-touch-input mb-2" value="solar:document-outline">
                            <div class="d-flex flex-wrap gap-1">
                                <?php foreach (['solar:shield-check-bold-duotone', 'solar:scale-outline', 'solar:book-bookmark-bold-duotone', 'solar:buildings-2-bold-duotone', 'solar:diploma-verified-bold-duotone', 'solar:document-text-bold-duotone', 'solar:folder-with-files-bold-duotone'] as $ic): ?>
                                    <button type="button" class="btn btn-sm btn-light border rounded-2 py-1 px-2" aria-label="Pilih ikon <?= esc($ic, 'attr') ?>" onclick="document.getElementById('rcIconClass').value='<?= $ic ?>'">
                                        <iconify-icon icon="<?= $ic ?>"></iconify-icon>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="d-flex align-items-center justify-content-between gap-1 mb-1">
                                <label class="form-label small fw-bold mb-0">Deskripsi Kategori (Meta Description SEO)</label>
                                <span id="rcDescCounter" class="badge bg-light text-muted border">0 / 160 kar</span>
                            </div>
                            <textarea name="description" id="rcDesc" rows="3" class="form-control ws-ev-touch-input" placeholder="Penjelasan singkat ruang lingkup hukum kategori ini..."></textarea>
                            <div class="small text-muted mt-1" id="rcSerpTip">Disarankan 90–160 karakter agar optimal di Google Search.</div>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_active" id="rcActive" value="1" checked>
                            <label class="form-check-label small fw-bold" for="rcActive">Aktif di Form &amp; Portal Publik</label>
                        </div>
                    </div>

                    <div class="col-12 col-md-5">
                        <label class="form-label small fw-bold">Cover Kategori (Otomatis 800x450 / 16:9 Light)</label>
                        <div class="rounded-3 overflow-hidden border bg-light mb-2 d-flex align-items-center justify-content-center" style="aspect-ratio: 16 / 9;">
                            <img id="rcCoverPreview" src="" alt="Preview Cover Kategori" class="w-100 h-100 object-fit-cover d-none">
                            <div id="rcCoverFallback" class="text-center text-muted p-3">
                                <i class="fas fa-image fa-2x mb-1"></i>
                                <div class="small">Cover otomatis digenerate jika dikosongkan</div>
                            </div>
                        </div>
                        <input type="file" name="cover_file" id="rcCoverInput" class="form-control form-control-sm ws-ev-touch-input mb-2" accept="image/jpeg,image/png,image/webp">
                        <div class="small text-muted mb-2">Format JPG, PNG, atau WEBP (Maks 2 MB).</div>
                        <div class="form-check d-none" id="rcRemoveCoverWrap">
                            <input class="form-check-input" type="checkbox" name="remove_cover" id="rcRemoveCover" value="1">
                            <label class="form-check-label small text-danger" for="rcRemoveCover">Ganti dengan cover default tergenerasi</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold">Simpan Kategori &amp; Cover</button>
            </div>
        </form>
    </div>
</div>

<script>
(function () {
    var nameInp = document.getElementById('rcName');
    var slugInp = document.getElementById('rcSlug');
    var slugManuallyEdited = false;

    slugInp && slugInp.addEventListener('input', function () { slugManuallyEdited = slugInp.value.trim() !== ''; });
    nameInp && nameInp.addEventListener('input', function () {
        if (slugManuallyEdited || document.getElementById('rcId').value !== '') return;
        slugInp.value = nameInp.value.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
    });

    var covInp = document.getElementById('rcCoverInput');
    var covImg = document.getElementById('rcCoverPreview');
    var covFb  = document.getElementById('rcCoverFallback');
    covInp && covInp.addEventListener('change', function () {
        var f = covInp.files && covInp.files[0];
        if (!f) return;
        if (f.size > 2 * 1024 * 1024) {
            if (window.BegawiModal && typeof window.BegawiModal.warning === 'function') {
                window.BegawiModal.warning('Ukuran gambar cover kategori maksimal 2 MB.', 'Ukuran Terlalu Besar');
            } else {
                alert('Ukuran gambar cover kategori maksimal 2 MB.');
            }
            covInp.value = '';
            return;
        }
        var r = new FileReader();
        r.onload = function (ev) {
            covImg.src = ev.target.result;
            covImg.classList.remove('d-none');
            covFb.classList.add('d-none');
        };
        r.readAsDataURL(f);
    });

    var descInp = document.getElementById('rcDesc');
    var descCnt = document.getElementById('rcDescCounter');
    function syncDescCnt() {
        if (!descInp || !descCnt) return;
        var len = (descInp.value || '').trim().length;
        descCnt.textContent = len + ' / 160 kar';
        descCnt.className = 'badge border ' + (len >= 90 && len <= 165 ? 'bg-success-subtle text-success' : 'bg-light text-muted');
    }
    descInp && descInp.addEventListener('input', syncDescCnt);

    window.wsOpenRegCatModal = function (cat) {
        slugManuallyEdited = !!cat;
        document.getElementById('rcModalTitle').textContent = cat ? 'Ubah Kategori & Cover Regulasi' : 'Tambah Kategori Regulasi Baru';
        document.getElementById('rcId').value = cat ? cat.id : '';
        setTimeout(syncDescCnt, 20);
        document.getElementById('rcCode').value = cat ? (cat.code || '') : '';
        document.getElementById('rcSortOrder').value = cat ? (cat.sort_order ?? 0) : 0;
        document.getElementById('rcArchiveBucket').checked = cat ? !!Number(cat.is_archive_bucket) : false;
        var isCore = !!(cat && Number(cat.is_core));
        document.getElementById('rcCode').readOnly = isCore;
        document.getElementById('rcSlug').readOnly = isCore;
        document.getElementById('rcName').value = cat ? (cat.name || '') : '';
        document.getElementById('rcSlug').value = cat ? (cat.slug || '') : '';
        document.getElementById('rcIconClass').value = cat ? (cat.icon_class || 'solar:document-outline') : 'solar:document-outline';
        document.getElementById('rcDesc').value = cat ? (cat.description || '') : '';
        document.getElementById('rcActive').checked = cat ? !!Number(cat.is_active) : true;
        document.getElementById('rcCoverInput').value = '';
        document.getElementById('rcRemoveCover').checked = false;

        var remWrap = document.getElementById('rcRemoveCoverWrap');
        if (cat && cat.cover_url) {
            covImg.src = cat.cover_url;
            covImg.classList.remove('d-none');
            covFb.classList.add('d-none');
            remWrap.classList.remove('d-none');
        } else {
            covImg.src = '';
            covImg.classList.add('d-none');
            covFb.classList.remove('d-none');
            remWrap.classList.add('d-none');
        }
        bootstrap.Modal.getOrCreateInstance(document.getElementById('wsRegCategoryModal')).show();
    };
})();
</script>

<?= $this->endSection() ?>
