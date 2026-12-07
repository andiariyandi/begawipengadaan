<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/learning/_nav', ['activeLearningTab' => 'courses']) ?>

<?php
$isEdit     = ! empty($course);
$val        = static fn(string $field, $default = '') => old($field, $course[$field] ?? $default);
$defaultMin = (int) ($course['duration_minutes'] ?? 180);
$defaultJp  = $defaultMin > 0 ? (int) max(1, round($defaultMin / 45)) : 4;
?>

<form action="<?= route_to('workspace.admin.learning.courses.save') ?>" method="post" enctype="multipart/form-data" class="wsh-panel p-4">
    <?= csrf_field() ?>
    <?php if ($isEdit): ?>
        <input type="hidden" name="id" value="<?= (int) $course['id'] ?>">
    <?php endif; ?>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0"><?= $isEdit ? 'Ubah Course / Mata Diklat' : 'Tambah Course / Mata Diklat Baru' ?></h1>
            <p class="small text-muted mb-0">Hubungkan course ke Program Pembelajaran serta atur beban JP, level kompetensi, dan visibilitas.</p>
        </div>
        <a href="<?= route_to('workspace.admin.learning.courses') ?>" class="btn btn-sm btn-light border rounded-3">
            <i class="fas fa-arrow-left me-1"></i>Kembali ke Daftar
        </a>
    </div>

    <div class="row g-3">
        <div class="col-md-5">
            <label class="form-label small fw-semibold">Program Induk <span class="text-danger">*</span></label>
            <select name="program_id" class="form-select" required>
                <option value="">-- Pilih Program Pembelajaran --</option>
                <?php $selProg = (int) $val('program_id', 0); ?>
                <?php foreach ($programs as $prog): ?>
                    <option value="<?= (int) $prog['id'] ?>" <?= $selProg === (int) $prog['id'] ? 'selected' : '' ?>>
                        <?= esc($prog['title']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Judul Course <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" required maxlength="255"
                   value="<?= esc((string) $val('title'), 'attr') ?>"
                   placeholder="Contoh: Penyusunan HPS & Spesifikasi Teknis">
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Slug URL (opsional)</label>
            <input type="text" name="slug" class="form-control"
                   value="<?= esc((string) $val('slug'), 'attr') ?>"
                   placeholder="otomatis-dari-judul">
        </div>

        <div class="col-md-3">
            <label class="form-label small fw-semibold">Level Kompetensi</label>
            <?php $lvl = (string) $val('level', 'dasar'); ?>
            <select name="level" class="form-select">
                <option value="dasar" <?= $lvl === 'dasar' ? 'selected' : '' ?>>Dasar (Level 1-2)</option>
                <option value="menengah" <?= $lvl === 'menengah' ? 'selected' : '' ?>>Menengah (Level 3)</option>
                <option value="lanjut" <?= $lvl === 'lanjut' ? 'selected' : '' ?>>Lanjut (Level 4+)</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Beban Jam Pelajaran (JP, 1 JP = 45 mnt)</label>
            <input type="number" name="jp" class="form-control" min="1" max="500"
                   value="<?= esc((string) old('jp', $defaultJp), 'attr') ?>">
            <input type="hidden" name="duration_minutes" value="<?= (int) $defaultMin ?>">
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Status</label>
            <?php $st = (string) $val('status', 'published'); ?>
            <select name="status" class="form-select">
                <option value="draft" <?= $st === 'draft' ? 'selected' : '' ?>>Draft</option>
                <option value="published" <?= $st === 'published' ? 'selected' : '' ?>>Published</option>
                <option value="archived" <?= $st === 'archived' ? 'selected' : '' ?>>Archived</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Visibilitas</label>
            <?php $vis = (string) $val('visibility', 'public'); ?>
            <select name="visibility" class="form-select">
                <option value="public" <?= $vis === 'public' ? 'selected' : '' ?>>Public</option>
                <option value="internal" <?= $vis === 'internal' ? 'selected' : '' ?>>Internal</option>
            </select>
        </div>
        <div class="col-md-2 d-flex align-items-end">
            <div class="form-check form-switch mb-2">
                <input class="form-check-input" type="checkbox" id="courseFeatured" name="featured" value="1"
                       <?= ! empty($val('featured', 0)) ? 'checked' : '' ?>>
                <label class="form-check-label small fw-semibold" for="courseFeatured">
                    <i class="fas fa-star text-warning me-1"></i>Unggulan #1
                </label>
            </div>
        </div>

        <div class="col-12">
            <label class="form-label small fw-semibold">Ringkasan Singkat</label>
            <textarea name="summary" rows="2" class="form-control" placeholder="Deskripsi singkat untuk kartu course di Arena Belajar..."><?= esc((string) $val('summary')) ?></textarea>
        </div>
        <div class="col-12">
            <label class="form-label small fw-semibold">Deskripsi Materi &amp; Kompetensi</label>
            <textarea name="description" rows="4" class="form-control" placeholder="Penjelasan silabus dan cakupan materi..."><?= esc((string) $val('description')) ?></textarea>
        </div>

        <div class="col-md-4">
            <label class="form-label small fw-semibold">Sasaran Peserta</label>
            <textarea name="target_audience" rows="3" class="form-control"><?= esc((string) $val('target_audience')) ?></textarea>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Prasyarat</label>
            <textarea name="prerequisites" rows="3" class="form-control"><?= esc((string) $val('prerequisites')) ?></textarea>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Tujuan Pembelajaran</label>
            <textarea name="learning_objectives" rows="3" class="form-control"><?= esc((string) $val('learning_objectives')) ?></textarea>
        </div>

        <div class="col-md-6">
            <label class="form-label small fw-semibold">Unggah Gambar Sampul (JPG/PNG/WEBP, maks. 3 MB)</label>
            <input type="file" name="cover_image" class="form-control" accept="image/png,image/jpeg,image/webp">
        </div>
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Atau URL / Path Gambar Sampul</label>
            <input type="text" name="cover_url" class="form-control"
                   value="<?= esc((string) $val('cover_url'), 'attr') ?>"
                   placeholder="uploads/learning/courses/contoh.jpg">
        </div>
    </div>

    <div class="mt-4 pt-3 border-top d-flex justify-content-end gap-2">
        <a href="<?= route_to('workspace.admin.learning.courses') ?>" class="btn btn-light border rounded-3 px-4">Batal</a>
        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold"
                data-confirm="Simpan perubahan Course / Mata Diklat ini?" data-title="Simpan Course" data-type="info" data-btn-text="Ya, Simpan">
            <i class="fas fa-save me-1"></i>Simpan Course
        </button>
    </div>
</form>

<?= $this->endSection() ?>
