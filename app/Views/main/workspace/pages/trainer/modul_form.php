<?php
/**
 * Workspace Trainer - Form Modul Pembelajaran
 */
$mode      = $mode ?? 'create';
$classId   = $classId ?? 0;
$module    = $module ?? null;
$className = $className ?? 'Kelas';
$targetUrl = ($mode === 'edit')
    ? route_to('workspace.trainer.module.edit', (string) $classId, (string) ($module['id'] ?? 0))
    : route_to('workspace.trainer.module.create', (string) $classId);
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= $mode === 'edit' ? 'Ubah Modul Pembelajaran' : 'Tambah Modul Pembelajaran' ?></h1>
                <p class="wsp-hero__desc">
                    Kelas: <strong><?= esc($className) ?></strong> &bull; Susun struktur modul ajar sebelum menambahkan materi dan kuis.
                </p>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.trainer.class.detail', (string) $classId) ?>?tab=materi" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Kembali ke Silabus</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Form Panel -->
    <section class="wsp-panel">
        <?php if ($error = session()->getFlashdata('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show rounded-3 mb-3" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i> <?= esc($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <div class="wsp-prof-form-head">
            <span><i class="fas fa-layer-group text-primary me-2"></i>Data Modul Pembelajaran</span>
        </div>

        <form method="POST" action="<?= $targetUrl ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold text-navy small mb-1">Judul Modul <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control rounded-3 py-2" placeholder="Contoh: Modul 1 - Pengenalan Pengadaan Barang/Jasa" value="<?= esc($module['title'] ?? old('title')) ?>" required>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-semibold text-navy small mb-1">Urutan Modul</label>
                    <input type="number" name="sort_order" class="form-control rounded-3 py-2" value="<?= (int) ($module['sort_order'] ?? (old('sort_order') ?: 0)) ?>" min="0">
                    <small class="text-muted" style="font-size: 11px;">0 = urutan terakhir</small>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-semibold text-navy small mb-1">Status Publikasi</label>
                    <select name="status" class="form-select rounded-3 py-2">
                        <?php foreach (['published' => 'Published (Tersedia)', 'draft' => 'Draft (Draf)', 'archived' => 'Archived'] as $stKey => $stLabel): ?>
                            <option value="<?= $stKey ?>" <?= (($module['status'] ?? old('status') ?? 'published') === $stKey) ? 'selected' : '' ?>>
                                <?= $stLabel ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold text-navy small mb-1">Deskripsi Singkat / Tujuan Pembelajaran</label>
                    <textarea name="description" class="form-control rounded-3" rows="4" placeholder="Jelaskan ringkasan materi atau kompetensi yang akan dicapai pada modul ini..."><?= esc($module['description'] ?? old('description')) ?></textarea>
                </div>

                <div class="col-12">
                    <div class="form-check">
                        <input type="checkbox" name="is_required" value="1" id="is_required" class="form-check-input"
                            <?= ($mode === 'edit')
                                ? (((int) ($module['is_required'] ?? 0) === 1) ? 'checked' : '')
                                : 'checked' ?>>
                        <label class="form-check-label fw-semibold text-navy small" for="is_required">
                            Modul Wajib Diselesaikan (harus dipelajari sebelum membuka modul berikutnya)
                        </label>
                    </div>
                </div>
            </div>

            <div class="wsp-action-row justify-content-end mt-4 pt-3 border-top">
                <a href="<?= route_to('workspace.trainer.class.detail', (string) $classId) ?>?tab=materi" class="btn btn-outline-secondary rounded-pill px-4">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                    <i class="fas fa-save me-1"></i> <?= $mode === 'edit' ? 'Simpan Perubahan' : 'Buat Modul' ?>
                </button>
            </div>
        </form>
    </section>
</div>
