<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/news/_nav', ['activeNewsTab' => ! empty($item) ? 'edit' : 'create', 'item' => $item ?? null]) ?>

<?php
$isEdit = ! empty($item);
$val    = static fn(string $field, $default = '') => old($field, $item[$field] ?? $default);
$fmtDt  = static function (?string $dt): string {
    if (empty($dt)) {
        return '';
    }
    $ts = strtotime((string) $dt);
    return $ts !== false ? date('Y-m-d\TH:i', $ts) : '';
};
$existingCover = '';
if ($isEdit) {
    if (! empty($item['cover_file_id'])) {
        $existingCover = site_url('file/' . (int) $item['cover_file_id']);
    } elseif (! empty($item['cover_path'])) {
        $existingCover = base_url(ltrim((string) $item['cover_path'], '/'));
    }
}
?>

<form action="<?= route_to('workspace.admin.news.save') ?>" method="post" enctype="multipart/form-data" class="wsh-panel p-4">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $item['id'] ?>">
    <?php endif; ?>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0"><?= $isEdit ? 'Ubah Artikel Berita' : 'Tulis Berita PBJ Baru' ?></h1>
            <p class="small text-muted mb-0">Atur konten redaksi, kategori, gambar sampul (16:9 disarankan), visibilitas, serta penempatan Hero Slider.</p>
        </div>
        <div class="d-flex gap-2">
            <?php if ($isEdit && ($item['workflow_status'] ?? '') === 'published'): ?>
                <a href="<?= site_url('berita/' . ($item['slug'] ?? '')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info rounded-3">
                    <i class="fas fa-external-link-alt me-1"></i>Lihat di Portal
                </a>
            <?php endif; ?>
            <a href="<?= route_to('workspace.admin.news') ?>" class="btn btn-sm btn-light border rounded-3">
                <i class="fas fa-arrow-left me-1"></i>Kembali
            </a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label small fw-semibold">Judul Berita <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" required maxlength="255"
                   value="<?= esc((string) $val('title'), 'attr') ?>"
                   placeholder="Contoh: Biro PBJ Provinsi Lampung Gelar Asistensi Katalog Elektronik v6">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Slug URL (opsional)</label>
            <input type="text" name="slug" class="form-control" maxlength="255"
                   value="<?= esc((string) $val('slug'), 'attr') ?>"
                   placeholder="otomatis-dari-judul">
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">Kategori Berita</label>
            <?php $selCat = (int) $val('category_id', 0); ?>
            <select name="category_id" class="form-select">
                <option value="">-- Pilih Kategori --</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int) $cat['id'] ?>" <?= $selCat === (int) $cat['id'] ? 'selected' : '' ?>>
                        <?= esc($cat['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Status Publikasi</label>
            <?php $ws = (string) $val('workflow_status', 'published'); ?>
            <select name="workflow_status" class="form-select">
                <option value="draft" <?= $ws === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="in_review" <?= $ws === 'in_review' ? 'selected' : '' ?>>In Review (Moderasi)</option>
                <option value="published" <?= $ws === 'published' ? 'selected' : '' ?>>Published (Tayang)</option>
                <option value="archived" <?= $ws === 'archived' ? 'selected' : '' ?>>Archived (Arsip)</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Visibilitas Portal</label>
            <?php $vis = (string) $val('visibility', 'public'); ?>
            <select name="visibility" class="form-select">
                <option value="public" <?= $vis === 'public' ? 'selected' : '' ?>>Publik (Tampil di /berita)</option>
                <option value="internal" <?= $vis === 'internal' ? 'selected' : '' ?>>Internal (Tersembunyi dari Publik)</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Urut Slider</label>
            <input type="number" name="carousel_order" min="1" max="99" class="form-control"
                   value="<?= esc((string) $val('carousel_order', ''), 'attr') ?>" placeholder="#">
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">Tanggal Terbit (Opsional)</label>
            <input type="datetime-local" name="published_at" class="form-control"
                   value="<?= esc(old('published_at', $fmtDt($item['published_at'] ?? null)), 'attr') ?>">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Estimasi Waktu Baca</label>
            <input type="text" name="reading_time" class="form-control" maxlength="50"
                   value="<?= esc((string) $val('reading_time'), 'attr') ?>" placeholder="Contoh: 4 menit">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Topik / Tags (pisahkan koma)</label>
            <input type="text" name="tags" class="form-control" maxlength="255"
                   value="<?= esc((string) $val('tags'), 'attr') ?>" placeholder="E-Katalog, TKDN, PDN, UKPBJ Lampung">
        </div>

        <div class="col-md-6 d-flex flex-wrap gap-4 align-items-center pt-1">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="newsFeatured" name="is_featured" value="1"
                       <?= ! empty($val('is_featured', 0)) ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="newsFeatured">
                    <i class="fas fa-star text-warning me-1"></i>Berita Unggulan (#1 Katalog)
                </label>
            </div>
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" id="newsCarousel" name="carousel_enabled" value="1"
                       <?= ! empty($val('carousel_enabled', 0)) ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="newsCarousel">
                    <i class="fas fa-images text-primary me-1"></i>Tampilkan di Hero Carousel Berita
                </label>
            </div>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Sumber Berita (Opsional)</label>
            <input type="text" name="source_name" class="form-control" maxlength="150"
                   value="<?= esc((string) $val('source_name'), 'attr') ?>" placeholder="LKPP RI / Biro PBJ">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">URL Sumber (Opsional)</label>
            <input type="url" name="source_url" class="form-control" maxlength="500"
                   value="<?= esc((string) $val('source_url'), 'attr') ?>" placeholder="https://...">
        </div>

        <div class="col-12">
            <div class="p-3 rounded-3 bg-light border">
                <div class="row g-3 align-items-center">
                    <div class="col-md-3 text-center">
                        <img id="wsNewsCoverPreview"
                             src="<?= esc($existingCover !== '' ? $existingCover : base_url('assets/main/images/blog/blog-1-1.jpg'), 'attr') ?>"
                             alt="Pratinjau Cover" class="rounded-3 border w-100" style="height: 120px; object-fit: cover;">
                    </div>
                    <div class="col-md-9">
                        <div class="row g-2">
                            <div class="col-md-7">
                                <label class="form-label small fw-semibold">Unggah Gambar Cover (JPG/PNG/WEBP, 1200x630px disarankan, maks. 5 MB)</label>
                                <input type="file" name="cover_image" id="wsNewsCoverInput" class="form-control form-control-sm" accept="image/jpeg,image/png,image/webp">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label small fw-semibold">Keterangan / Caption Foto</label>
                                <input type="text" name="cover_caption" class="form-control form-control-sm" maxlength="255"
                                       value="<?= esc((string) $val('cover_caption'), 'attr') ?>" placeholder="Foto kegiatan asistensi PBJ...">
                            </div>
                            <?php if ($existingCover !== ''): ?>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="newsRemoveCover" name="remove_cover" value="1">
                                        <label class="form-check-label small text-danger" for="newsRemoveCover">Hapus gambar cover unggahan (kembali ke default)</label>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <label class="form-label small fw-semibold">Ringkasan Berita (Lead / Summary)</label>
            <textarea name="summary" rows="2" class="form-control" placeholder="Ringkasan singkat yang tampil di kartu katalog dan carousel berita..."><?= esc((string) $val('summary')) ?></textarea>
        </div>

        <div class="col-12">
            <label class="form-label small fw-semibold">Isi Berita Lengkap (Mendukung HTML dasar: paragraf, bold, daftar, heading, blockquote)</label>
            <textarea name="content" rows="11" class="form-control" placeholder="<p>Tuliskan naskah berita selengkapnya di sini...</p>"><?= esc((string) $val('content')) ?></textarea>
        </div>
    </div>

    <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
        <a href="<?= route_to('workspace.admin.news') ?>" class="btn btn-light border rounded-3 px-4">Batal</a>
        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"
                data-confirm="Simpan dan sinkronkan artikel berita ini ke portal?" data-title="Simpan Berita" data-type="info" data-btn-text="Ya, Simpan">
            <i class="fas fa-save me-1"></i>Simpan Artikel Berita
        </button>
    </div>
</form>

<script>
document.getElementById('wsNewsCoverInput')?.addEventListener('change', function (e) {
    var f = e.target.files && e.target.files[0];
    if (!f) return;
    var r = new FileReader();
    r.onload = function (ev) {
        var img = document.getElementById('wsNewsCoverPreview');
        if (img && ev.target && ev.target.result) {
            img.src = ev.target.result;
        }
    };
    r.readAsDataURL(f);
});
</script>

<?= $this->endSection() ?>
