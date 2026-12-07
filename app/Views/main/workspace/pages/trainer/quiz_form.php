<?php
/**
 * Workspace Trainer - Form Tambah Ujian / Quiz
 */
$classId   = $classId ?? 0;
$className = $className ?? 'Kelas';
$lessons   = $lessons ?? [];
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Tambah Ujian Baru</h1>
                <p class="wsp-hero__desc">
                    Kelas: <strong><?= esc($className) ?></strong> &bull; Buat instrumen Pre-Test, Quiz Modul, atau Post-Test kelulusan.
                </p>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.trainer.class.detail', (string) $classId) ?>?tab=assessment" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Kembali ke Assessment</span>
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
            <span><i class="fas fa-clipboard-check text-primary me-2"></i>Pengaturan Instrumen Ujian</span>
        </div>

        <form method="POST" action="<?= route_to('workspace.trainer.quiz.create', (string) $classId) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold text-navy small mb-1">Tipe Ujian <span class="text-danger">*</span></label>
                    <select name="type" id="quiz_type_select" class="form-select rounded-3 py-2" required onchange="toggleQuizLessonSelect(this.value)">
                        <option value="pre_test">Pre-Test (Ujian Awal Kelas)</option>
                        <option value="lesson_quiz" selected>Quiz Modul (Evaluasi Modul)</option>
                        <option value="post_test">Post-Test (Ujian Akhir Kelulusan)</option>
                    </select>
                </div>

                <div class="col-12 col-md-6">
                    <label class="form-label fw-semibold text-navy small mb-1">Judul Ujian <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control rounded-3 py-2" placeholder="Contoh: Kuis Modul 1 - Konsep Dasar PBJ" required>
                </div>

                <div class="col-12" id="lesson_select_wrapper">
                    <label class="form-label fw-semibold text-navy small mb-1">Kaitkan dengan Materi / Modul</label>
                    <select name="lesson_id" class="form-select rounded-3 py-2">
                        <option value="">-- Pilih Materi / Lesson Terkait --</option>
                        <?php foreach ($lessons as $ls): ?>
                            <option value="<?= esc($ls['id']) ?>">
                                <?= esc(($ls['module_title'] ?? 'Modul') . ' - ' . ($ls['title'] ?? 'Materi')) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted" style="font-size: 11px;">Kuis modul terbuka setelah seluruh materi modul terkait selesai dipelajari.</small>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-semibold text-navy small mb-1">Durasi Timer (Menit)</label>
                    <div class="input-group">
                        <input type="number" name="duration_minutes" min="0" value="" class="form-control rounded-start-3 py-2" placeholder="0 = Bebas">
                        <span class="input-group-text bg-light text-muted small">Mnt</span>
                    </div>
                    <small class="text-muted" style="font-size: 11px;">0 / kosong = bebas waktu</small>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-semibold text-navy small mb-1">Batas Percobaan</label>
                    <input type="number" name="attempt_limit" min="1" value="1" class="form-control rounded-3 py-2">
                    <small class="text-muted" style="font-size: 11px;">Maks mengulang kuis</small>
                </div>

                <div class="col-6 col-md-3">
                    <label class="form-label fw-semibold text-navy small mb-1">Status Publikasi</label>
                    <select name="status" class="form-select rounded-3 py-2">
                        <option value="published">Published (Aktif)</option>
                        <option value="draft">Draft (Draf)</option>
                    </select>
                </div>

                <div class="col-6 col-md-3 d-flex align-items-center">
                    <div class="form-check mt-3">
                        <input type="checkbox" name="is_required" value="1" id="is_required" class="form-check-input" checked>
                        <label class="form-check-label fw-semibold text-navy small" for="is_required">Wajib Lulus</label>
                    </div>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold text-navy small mb-1">Petunjuk &amp; Instruksi Pengerjaan</label>
                    <textarea name="instructions" class="form-control rounded-3" rows="4" placeholder="Tuliskan petunjuk pengerjaan soal, jumlah butir, dan tata cara menjawab..."></textarea>
                </div>
            </div>

            <div class="wsp-action-row justify-content-end mt-4 pt-3 border-top">
                <a href="<?= route_to('workspace.trainer.class.detail', (string) $classId) ?>?tab=assessment" class="btn btn-outline-secondary rounded-pill px-4">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                    <i class="fas fa-save me-1"></i> Simpan &amp; Lanjut Tambah Soal
                </button>
            </div>
        </form>
    </section>
</div>

<script>
function toggleQuizLessonSelect(type) {
    var wrapper = document.getElementById('lesson_select_wrapper');
    wrapper.style.display = (type === 'lesson_quiz') ? 'block' : 'none';
}
document.addEventListener('DOMContentLoaded', function() {
    toggleQuizLessonSelect(document.getElementById('quiz_type_select').value);
});
</script>
