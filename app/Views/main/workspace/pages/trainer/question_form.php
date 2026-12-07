<?php
/**
 * Workspace Trainer - Form Tambah Butir Soal Ujian
 */
$classId   = $classId ?? 0;
$quiz      = $quiz ?? [];
$className = $className ?? 'Kelas';
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Tambah Pertanyaan</h1>
                <p class="wsp-hero__desc">
                    Ujian: <strong><?= esc($quiz['title'] ?? '-') ?></strong> &bull; Kelas: <strong><?= esc($className) ?></strong>
                </p>
            </div>
            <div class="wsp-hero__aside">
                <button type="button" class="wsp-hero__btn wsp-hero__btn--accent" data-bs-toggle="modal" data-bs-target="#importQuestionModal">
                    <iconify-icon icon="solar:file-send-bold-duotone"></iconify-icon>
                    <span>Impor Excel/CSV</span>
                </button>
                <a href="<?= route_to('workspace.trainer.quiz.edit', (string) $classId, (string) $quiz['id']) ?>" class="wsp-hero__btn wsp-hero__btn--ghost">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Daftar Soal</span>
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

        <div class="wsp-panel__head flex-wrap gap-2">
            <div>
                <h2 class="wsp-panel__title"><i class="fas fa-question-circle text-primary me-2"></i>Butir Soal Pilihan Ganda</h2>
                <span class="small text-muted">Isi pertanyaan, bobot skor, serta pilihan A-D dengan kunci jawaban benar</span>
            </div>
            <a href="<?= route_to('workspace.trainer.quiz.question.template', (string) $classId, (string) $quiz['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                <i class="fas fa-download me-1"></i> Unduh Template
            </a>
        </div>

        <form method="POST" action="<?= route_to('workspace.trainer.question.create', (string) $classId, (string) $quiz['id']) ?>">
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-12 col-md-9">
                    <label class="form-label fw-semibold text-navy small mb-1">Teks Pertanyaan <span class="text-danger">*</span></label>
                    <textarea name="prompt" class="form-control rounded-3" rows="4" placeholder="Tuliskan pertanyaan soal pilihan ganda di sini..." required></textarea>
                </div>

                <div class="col-12 col-md-3">
                    <label class="form-label fw-semibold text-navy small mb-1">Bobot Poin</label>
                    <input type="number" name="points" min="0.01" step="0.01" value="1.00" class="form-control rounded-3 py-2">
                    <small class="text-muted" style="font-size: 11px;">Skor bila menjawab benar</small>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold text-navy small mb-1">Pembahasan Jawaban (Opsional)</label>
                    <textarea name="explanation" class="form-control rounded-3" rows="2" placeholder="Penjelasan mengapa pilihan tersebut benar (tampil setelah evaluasi)..."></textarea>
                </div>

                <div class="col-12 pt-2">
                    <strong class="d-block small text-navy mb-2"><i class="fas fa-list-ul text-primary me-1"></i>Pilihan Jawaban &amp; Kunci Benar</strong>
                    <div class="d-flex flex-column gap-2">
                        <?php
                        $letters = ['A', 'B', 'C', 'D'];
                        foreach ($letters as $idx => $ltr):
                            $isReq = $idx < 2;
                        ?>
                            <div class="border rounded-3 p-2 p-md-3 bg-light d-flex flex-wrap flex-sm-nowrap align-items-center gap-2">
                                <span class="badge bg-primary rounded-circle d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 28px; height: 28px;"><?= $ltr ?></span>
                                <input type="text" name="options[]" class="form-control rounded-3 bg-white flex-grow-1" placeholder="Pilihan jawaban <?= $ltr ?>..." <?= $isReq ? 'required' : '' ?>>
                                <div class="form-check text-nowrap ms-sm-2 mb-0">
                                    <input type="radio" name="correct_option" value="<?= $idx ?>" id="correct_<?= $idx ?>" class="form-check-input" <?= $idx === 0 ? 'required checked' : '' ?>>
                                    <label class="form-check-label fw-semibold text-success small" for="correct_<?= $idx ?>">Kunci Benar</label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="wsp-action-row justify-content-end mt-4 pt-3 border-top">
                <a href="<?= route_to('workspace.trainer.quiz.edit', (string) $classId, (string) $quiz['id']) ?>" class="btn btn-outline-secondary rounded-pill px-4">
                    Batal
                </a>
                <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">
                    <i class="fas fa-save me-1"></i> Simpan Pertanyaan
                </button>
            </div>
        </form>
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
                                Mengunggah berkas soal akan <strong>MENIMPA ULANG</strong> seluruh butir soal yang ada saat ini pada ujian ini.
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
                            <small class="text-muted d-block mt-1" style="font-size: 11px;">Mendukung Excel (.xlsx) dan CSV (koma / titik koma).</small>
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
