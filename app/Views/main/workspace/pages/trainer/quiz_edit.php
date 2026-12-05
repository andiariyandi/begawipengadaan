<?php
/**
 * Workspace Trainer - Kelola Soal & Pengaturan Ujian
 */
$classId           = $classId ?? 0;
$className         = $className ?? 'Kelas';
$quiz              = $quiz ?? [];
$questions         = $questions ?? [];
$optionsByQuestion = $optionsByQuestion ?? [];
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($quiz['title'] ?? 'Kelola Soal Ujian') ?></h1>
                <p class="wsp-hero__desc">
                    Kelas: <strong><?= esc($className) ?></strong> &bull; Atur metadata ujian, impor soal Excel/CSV, serta kelola kunci jawaban.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Tipe <strong><?= esc(strtoupper(str_replace('_', ' ', (string) ($quiz['type'] ?? 'QUIZ')))) ?></strong></span>
                    <span class="wsp-hero__metric">Butir Soal <strong><?= count($questions) ?></strong></span>
                    <span class="wsp-hero__metric">Status <strong><?= (($quiz['status'] ?? 'draft') === 'published') ? 'Tayang' : 'Draf' ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.trainer.quiz.attempts', (string) $classId, (string) $quiz['id']) ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon>
                    <span>Hasil Peserta</span>
                </a>
                <a href="<?= route_to('workspace.trainer.class.detail', (string) $classId) ?>?tab=assessment" class="wsp-hero__btn wsp-hero__btn--ghost">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Kembali ke Assessment</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Quiz Metadata Settings -->
    <section class="wsp-panel">
        <div class="wsp-prof-form-head">
            <span><i class="fas fa-cog text-primary me-2"></i>Pengaturan Ujian</span>
        </div>
        <form method="POST" action="<?= route_to('workspace.trainer.quiz.edit', (string) $classId, (string) $quiz['id']) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="_action" value="update_meta">
            <div class="row g-3">
                <div class="col-12 col-md-5">
                    <label class="form-label fw-semibold text-navy small mb-1">Judul Ujian <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control rounded-3 py-2" value="<?= esc($quiz['title']) ?>" required>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold text-navy small mb-1">Durasi (Menit)</label>
                    <div class="input-group">
                        <input type="number" name="duration_minutes" min="0" value="<?= esc($quiz['duration_minutes'] ?? '') ?>" class="form-control rounded-start-3 py-2" placeholder="0">
                        <span class="input-group-text bg-light text-muted small">Mnt</span>
                    </div>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold text-navy small mb-1">Attempt Limit</label>
                    <input type="number" name="attempt_limit" min="1" value="<?= (int) ($quiz['attempt_limit'] ?? 1) ?>" class="form-control rounded-3 py-2">
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label fw-semibold text-navy small mb-1">Status Publikasi</label>
                    <select name="status" class="form-select rounded-3 py-2">
                        <option value="published" <?= (($quiz['status'] ?? 'draft') === 'published') ? 'selected' : '' ?>>Published (Aktif)</option>
                        <option value="draft" <?= (($quiz['status'] ?? 'draft') === 'draft') ? 'selected' : '' ?>>Draft (Draf)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold text-navy small mb-1">Petunjuk &amp; Instruksi Pengerjaan</label>
                    <textarea name="instructions" class="form-control rounded-3" rows="3"><?= esc($quiz['instructions'] ?? '') ?></textarea>
                </div>
                <div class="col-12 d-flex justify-content-end">
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        <i class="fas fa-save me-1"></i> Simpan Pengaturan
                    </button>
                </div>
            </div>
        </form>
    </section>

    <!-- 3. Questions Bank -->
    <section class="wsp-panel">
        <div class="wsp-panel__head flex-wrap gap-2">
            <div>
                <h2 class="wsp-panel__title">Daftar Butir Pertanyaan</h2>
                <span class="small text-muted">Kelola soal pilihan ganda, kunci jawaban, dan bobot poin</span>
            </div>
            <div class="wsp-action-row">
                <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#importQuestionModal">
                    <i class="fas fa-file-excel me-1"></i> Impor Excel/CSV
                </button>
                <a href="<?= route_to('workspace.trainer.quiz.question.template', (string) $classId, (string) $quiz['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                    <i class="fas fa-download me-1"></i> Template
                </a>
                <a href="<?= route_to('workspace.trainer.question.create', (string) $classId, (string) $quiz['id']) ?>" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                    <i class="fas fa-plus me-1"></i> Tambah Soal
                </a>
            </div>
        </div>

        <?php if (empty($questions)): ?>
            <div class="wsp-empty-state border-0 shadow-none py-4">
                <div class="mb-2" style="font-size: 42px; color: #64748b;">
                    <iconify-icon icon="solar:question-circle-bold-duotone"></iconify-icon>
                </div>
                <h3 class="h6 fw-bold text-navy mb-1">Belum Ada Soal</h3>
                <p class="text-muted small mb-3">Tambahkan butir pertanyaan manual atau impor massal via Excel/CSV.</p>
                <a href="<?= route_to('workspace.trainer.question.create', (string) $classId, (string) $quiz['id']) ?>" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold">
                    + Tambah Soal
                </a>
            </div>
        <?php else: ?>
            <div class="d-flex flex-column gap-3">
                <?php foreach ($questions as $qIdx => $q): ?>
                    <?php $opts = $optionsByQuestion[(int) $q['id']] ?? []; ?>
                    <article class="border rounded-4 p-3 p-md-4 bg-white">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                            <div class="d-flex align-items-start gap-2">
                                <span class="badge bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px; font-size: 12px;">
                                    <?= $qIdx + 1 ?>
                                </span>
                                <h3 class="h6 fw-bold text-navy mb-0 pt-1"><?= esc($q['prompt']) ?></h3>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1 fw-semibold" style="font-size: 11px;">
                                    <?= (float) ($q['points'] ?? 1.0) ?> Poin
                                </span>
                                <form action="<?= route_to('workspace.trainer.question.delete', (string) $classId, (string) $quiz['id'], (string) $q['id']) ?>" method="POST" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit"
                                            class="btn btn-sm btn-light border text-danger rounded-pill px-2"
                                            title="Hapus Soal"
                                            data-confirm="Hapus pertanyaan #<?= $qIdx + 1 ?> beserta seluruh pilihan jawabannya?"
                                            data-title="Hapus Butir Soal"
                                            data-type="danger"
                                            data-btn-text="Ya, Hapus Soal">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </div>

                        <div class="row g-2 ps-md-4">
                            <?php foreach ($opts as $oIdx => $o): ?>
                                <div class="col-12 col-md-6">
                                    <div class="p-2 px-3 rounded-3 border d-flex align-items-center gap-2 <?= ((int) $o['is_correct'] === 1) ? 'bg-success-subtle border-success text-success fw-semibold' : 'bg-light text-muted' ?>">
                                        <span class="badge <?= ((int) $o['is_correct'] === 1) ? 'bg-success text-white' : 'bg-secondary text-white' ?> rounded-circle flex-shrink-0" style="width: 22px; height: 22px; font-size: 11px;">
                                            <?= chr(65 + $oIdx) ?>
                                        </span>
                                        <span class="small"><?= esc($o['option_text']) ?></span>
                                        <?php if ((int) $o['is_correct'] === 1): ?>
                                            <i class="fas fa-check-circle ms-auto text-success"></i>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (! empty($q['explanation'])): ?>
                            <div class="bg-light border rounded-3 p-2 px-3 mt-3 ms-md-4 text-muted small">
                                <i class="fas fa-info-circle text-primary me-1"></i>
                                <strong>Penjelasan:</strong> <?= esc($q['explanation']) ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>

    <!-- Import Question Modal -->
    <div class="modal fade" id="importQuestionModal" tabindex="-1" aria-labelledby="importQuestionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header ws-modal-head--navy py-3 px-4">
                    <h5 class="modal-title fw-bold mb-0" id="importQuestionModalLabel">
                        <i class="fas fa-file-excel text-warning me-2"></i>Impor Soal Pilihan Ganda
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="<?= route_to('workspace.trainer.quiz.question.import', (string) $classId, (string) $quiz['id']) ?>" method="POST" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <div class="modal-body p-4">
                        <div class="alert alert-warning border-warning-subtle bg-warning-subtle d-flex align-items-start gap-2 p-3 rounded-3 mb-3">
                            <i class="fas fa-exclamation-triangle text-warning fs-5 mt-1 flex-shrink-0"></i>
                            <div class="small">
                                <strong class="text-dark d-block mb-1">Perhatian (Logika Impor):</strong>
                                Mengunggah berkas soal akan <strong>MENIMPA ULANG</strong> seluruh butir soal yang ada saat ini pada ujian ini. Untuk menambah satuan, gunakan <strong>Tambah Soal</strong>.
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-semibold text-navy small mb-1">Unduh Berkas Template</label>
                            <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-light border gap-2">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <i class="fas fa-file-csv fa-2x text-primary flex-shrink-0"></i>
                                    <div class="min-w-0">
                                        <strong class="d-block text-navy small">Template Format Soal</strong>
                                        <small class="text-muted d-block">Kolom Pertanyaan, Pilihan A-E, dan Kunci</small>
                                    </div>
                                </div>
                                <a href="<?= route_to('workspace.trainer.quiz.question.template', (string) $classId, (string) $quiz['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 flex-shrink-0">
                                    <i class="fas fa-download me-1"></i> Unduh
                                </a>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label fw-semibold text-navy small mb-1">Pilih Berkas Soal (.csv / .xlsx) <span class="text-danger">*</span></label>
                            <input type="file" name="question_file" accept=".csv,.xlsx,.txt" class="form-control rounded-3 py-2" required>
                            <small class="text-muted d-block mt-1" style="font-size: 11px;">Mendukung format Excel (.xlsx) dan CSV (koma atau titik koma).</small>
                        </div>
                    </div>
                    <div class="modal-footer border-top py-3 px-4 d-flex justify-content-between">
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit"
                                class="btn btn-success btn-sm rounded-pill px-4 fw-semibold"
                                data-confirm="Apakah Anda yakin ingin mengimpor dan MENIMPA seluruh butir soal lama pada ujian ini?"
                                data-title="Konfirmasi Impor & Timpa Soal"
                                data-type="warning"
                                data-detail="Seluruh soal yang sudah ada sebelumnya pada ujian ini akan digantikan oleh berkas yang Anda unggah."
                                data-btn-text="Ya, Unggah & Timpa">
                            <i class="fas fa-upload me-1"></i> Unggah &amp; Timpa Soal
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
