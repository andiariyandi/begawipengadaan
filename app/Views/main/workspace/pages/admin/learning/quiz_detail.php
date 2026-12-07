<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/learning/_nav', ['activeLearningTab' => 'quiz_detail', 'class' => $class, 'quiz' => $quiz]) ?>

<?php
$classId = (int) $class['id'];
$quizId  = (int) $quiz['id'];
?>

<div class="wsh-panel p-3 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <span class="badge bg-primary-subtle text-primary text-uppercase me-1"><?= esc(str_replace('_', ' ', (string) ($quiz['type'] ?? 'quiz'))) ?></span>
            <span class="badge <?= ($quiz['status'] ?? '') === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= esc(ucfirst((string) ($quiz['status'] ?? 'draft'))) ?></span>
            <h1 class="h5 fw-bold text-navy mt-1 mb-0"><?= esc($quiz['title']) ?></h1>
            <p class="small text-muted mb-0">
                Kelas <?= esc($class['code']) ?> &middot; <?= count($questions) ?> butir soal &middot; Durasi <?= ! empty($quiz['duration_minutes']) ? (int) $quiz['duration_minutes'] . ' menit' : 'Fleksibel' ?> &middot; Maks <?= (int) ($quiz['attempt_limit'] ?? 1) ?>x percobaan
            </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= route_to('workspace.admin.learning.classes.quiz.template', $classId, $quizId) ?>" class="btn btn-sm btn-outline-success rounded-3">
                <i class="fas fa-file-csv me-1"></i>Unduh Template CSV
            </a>
            <a href="<?= route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=quiz' ?>" class="btn btn-sm btn-light border rounded-3">
                <i class="fas fa-arrow-left me-1"></i>Kembali ke Studio Kelas
            </a>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <form action="<?= route_to('workspace.admin.learning.classes.quiz.import', $classId, $quizId) ?>" method="post" enctype="multipart/form-data" class="wsh-panel p-3 h-100">
            <?= csrf_field() ?>
            <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-upload me-2 text-primary"></i>Impor Massal Soal (CSV / XLSX)</h2>
            <p class="small text-muted">Gunakan format template resmi agar opsi A-D, kunci jawaban, bobot poin, dan pembahasan langsung terimpor.</p>
            <input type="file" name="question_file" class="form-control form-control-sm mb-3" accept=".csv,.xlsx,.txt" required>
            <button type="submit" class="btn btn-sm btn-primary rounded-3 w-100 fw-semibold"
                    data-confirm="Impor butir soal dari file unggahan ke dalam kuis ini?"
                    data-title="Impor Bank Soal" data-type="info" data-btn-text="Ya, Impor Sekarang">
                <i class="fas fa-file-import me-1"></i>Proses Impor Soal
            </button>
        </form>
    </div>

    <div class="col-lg-7">
        <form action="<?= route_to('workspace.admin.learning.classes.quiz.question.save', $classId, $quizId) ?>" method="post" class="wsh-panel p-3 h-100">
            <?= csrf_field() ?>
            <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-plus-circle me-2 text-primary"></i>Tambah Butir Soal Pilihan Ganda</h2>
            <div class="row g-2">
                <div class="col-md-9">
                    <label class="form-label small fw-semibold mb-1">Pertanyaan <span class="text-danger">*</span></label>
                    <textarea name="prompt" rows="2" class="form-control form-control-sm" required placeholder="Tuliskan stem pertanyaan PBJ..."></textarea>
                </div>
                <div class="col-md-3">
                    <label class="form-label small fw-semibold mb-1">Bobot Poin</label>
                    <input type="number" name="points" step="0.5" min="0.5" class="form-control form-control-sm" value="1">
                </div>
                <?php $letters = ['A', 'B', 'C', 'D']; foreach ($letters as $idx => $ltr): ?>
                    <div class="col-md-6">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">
                                <input class="form-check-input mt-0 me-1" type="radio" name="correct_option" value="<?= $idx ?>" <?= $idx === 0 ? 'checked' : '' ?> title="Tandai Kunci Benar">
                                <?= $ltr ?>
                            </span>
                            <input type="text" name="options[<?= $idx ?>]" class="form-control" <?= $idx < 2 ? 'required' : '' ?> placeholder="Opsi jawaban <?= $ltr ?>">
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="col-12">
                    <input type="text" name="explanation" class="form-control form-control-sm" placeholder="Pembahasan / dasar regulasi jawaban benar (opsional)...">
                </div>
            </div>
            <div class="mt-2 text-end">
                <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold">
                    <i class="fas fa-save me-1"></i>Simpan Butir Soal
                </button>
            </div>
        </form>
    </div>
</div>

<div class="wsh-panel p-3">
    <h2 class="h6 fw-bold text-navy mb-3">Daftar Butir Soal (<?= count($questions) ?>)</h2>
    <?php if (empty($questions)): ?>
        <div class="text-center text-muted py-4">Belum ada butir soal. Tambahkan secara manual atau impor file CSV/XLSX di atas.</div>
    <?php else: foreach ($questions as $qIdx => $q):
        $opts = $optionsByQuestion[(int) $q['id']] ?? [];
    ?>
        <div class="p-3 rounded-3 border bg-light mb-2">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <div>
                    <span class="badge bg-primary text-white me-1">No. <?= $qIdx + 1 ?></span>
                    <span class="badge bg-white text-dark border me-1"><?= number_format((float) ($q['points'] ?? 1), 1) ?> Poin</span>
                    <span class="fw-semibold text-navy"><?= esc($q['prompt']) ?></span>
                </div>
                <form action="<?= route_to('workspace.admin.learning.classes.quiz.question.delete', $classId, $quizId, $q['id']) ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2"
                            data-confirm="Hapus butir soal nomor <?= $qIdx + 1 ?> ini?" data-title="Hapus Soal" data-type="danger" data-btn-text="Ya, Hapus">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </form>
            </div>
            <div class="row g-2 small">
                <?php foreach ($opts as $oIdx => $op): ?>
                    <div class="col-md-6">
                        <div class="px-2 py-1 rounded-2 border <?= ! empty($op['is_correct']) ? 'bg-success-subtle border-success text-success fw-semibold' : 'bg-white text-dark' ?>">
                            <?= chr(65 + $oIdx) ?>. <?= esc($op['option_text']) ?>
                            <?php if (! empty($op['is_correct'])): ?><i class="fas fa-check-circle ms-1"></i><?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php if (! empty($q['explanation'])): ?>
                <div class="small text-muted mt-2"><i class="fas fa-lightbulb text-warning me-1"></i><strong>Pembahasan:</strong> <?= esc($q['explanation']) ?></div>
            <?php endif; ?>
        </div>
    <?php endforeach; endif; ?>
</div>

<?= $this->endSection() ?>
