<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/learning/_nav', ['activeLearningTab' => 'programs']) ?>

<?php
$isEdit = ! empty($program);
$val    = static fn(string $field, $default = '') => old($field, $program[$field] ?? $default);
?>

<form action="<?= route_to('workspace.admin.learning.programs.save') ?>" method="post" enctype="multipart/form-data" class="wsh-panel p-4">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $program['id'] ?>">
    <?php endif; ?>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0"><?= $isEdit ? 'Ubah Program Pembelajaran' : 'Tambah Program Pembelajaran Baru' ?></h1>
            <p class="small text-muted mb-0">Lengkapi profil, sasaran peserta, tujuan pembelajaran, serta gambar sampul program.</p>
        </div>
        <a href="<?= route_to('workspace.admin.learning.programs') ?>" class="btn btn-sm btn-light border rounded-3">
            <i class="fas fa-arrow-left me-1"></i>Kembali ke Daftar
        </a>
    </div>

    <div class="row g-3">
        <div class="col-md-8">
            <label class="form-label small fw-semibold">Judul Program <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" required maxlength="255"
                   value="<?= esc((string) $val('title'), 'attr') ?>"
                   placeholder="Contoh: Sertifikasi Kompetensi PBJP Tingkat Pertama">
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Slug URL (opsional, otomatis jika kosong)</label>
            <input type="text" name="slug" class="form-control"
                   value="<?= esc((string) $val('slug'), 'attr') ?>"
                   placeholder="otomatis-dari-judul">
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">Status Publikasi</label>
            <select name="status" class="form-select">
                <?php $st = (string) $val('status', 'published'); ?>
                <option value="draft" <?= $st === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="published" <?= $st === 'published' ? 'selected' : '' ?>>Published (Tayang)</option>
                <option value="archived" <?= $st === 'archived' ? 'selected' : '' ?>>Archived (Arsip)</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Visibilitas Akses</label>
            <select name="visibility" class="form-select">
                <?php $vis = (string) $val('visibility', 'public'); ?>
                <option value="public" <?= $vis === 'public' ? 'selected' : '' ?>>Public (Portal Publik)</option>
                <option value="internal" <?= $vis === 'internal' ? 'selected' : '' ?>>Internal (Peserta Login)</option>
            </select>
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="progFeatured" name="featured" value="1"
                       <?= ! empty($val('featured', 0)) ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="progFeatured">
                    <i class="fas fa-star text-warning me-1"></i>Jadikan Program Unggulan (#1)
                </label>
            </div>
        </div>

        <div class="col-12">
            <label class="form-label small fw-semibold">Ringkasan Singkat (Summary)</label>
            <textarea name="summary" rows="2" class="form-control" placeholder="Ringkasan singkat yang tampil di kartu katalog Arena Belajar..."><?= esc((string) $val('summary')) ?></textarea>
        </div>

        <div class="col-12">
            <label class="form-label small fw-semibold">Deskripsi Lengkap Program</label>
            <textarea name="description" rows="4" class="form-control" placeholder="Penjelasan menyeluruh mengenai ruang lingkup program pelatihan..."><?= esc((string) $val('description')) ?></textarea>
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">Sasaran Peserta (Target Audience)</label>
            <textarea name="target_audience" rows="3" class="form-control" placeholder="PA/KPA, PPK, Pejabat Pengadaan, Pokja Pemilihan..."><?= esc((string) $val('target_audience')) ?></textarea>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Prasyarat (Prerequisites)</label>
            <textarea name="prerequisites" rows="3" class="form-control" placeholder="ASN / Non-ASN pengelola pengadaan barang/jasa..."><?= esc((string) $val('prerequisites')) ?></textarea>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Tujuan Pembelajaran</label>
            <textarea name="learning_objectives" rows="3" class="form-control" placeholder="Peserta mampu menyusun dokumen persiapan dan pemilihan..."><?= esc((string) $val('learning_objectives')) ?></textarea>
        </div>

        <div class="col-md-6">
            <label class="form-label small fw-semibold">Unggah Gambar Sampul (JPG/PNG/WEBP, maks. 3 MB)</label>
            <input type="file" name="cover_image" class="form-control" accept="image/png,image/jpeg,image/webp">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Atau URL / Path Gambar Sampul</label>
            <input type="text" name="cover_url" class="form-control"
                   value="<?= esc((string) $val('cover_url'), 'attr') ?>"
                   placeholder="uploads/learning/programs/contoh.jpg">
        </div>
    </div>

    <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
        <a href="<?= route_to('workspace.admin.learning.programs') ?>" class="btn btn-light border rounded-3 px-4">Batal</a>
        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"
                data-confirm="Simpan data Program Pembelajaran ini?" data-title="Simpan Program" data-type="info" data-btn-text="Ya, Simpan">
            <i class="fas fa-save me-1"></i>Simpan Program
        </button>
    </div>
</form>

<?= $this->endSection() ?>
