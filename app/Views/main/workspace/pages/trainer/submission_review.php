<?php
/**
 * Workspace Trainer - Review & Penilaian Submission Tugas
 */
$submission  = $submission ?? [];
$files       = $files ?? [];
$allAttempts = $allAttempts ?? [];
$classId     = $classId ?? 0;
$className   = $className ?? 'Kelas';
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Review Tugas: <?= esc($submission['user_name'] ?? 'Peserta') ?></h1>
                <p class="wsp-hero__desc">
                    Tugas: <strong><?= esc($submission['assignment_title'] ?? '-') ?></strong> &bull; Kelas: <strong><?= esc($className) ?></strong>
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Percobaan <strong>Ke-<?= (int) ($submission['attempt_number'] ?? 1) ?></strong></span>
                    <span class="wsp-hero__metric">Lampiran <strong><?= count($files) ?></strong></span>
                    <span class="wsp-hero__metric">Skor <strong><?= $submission['score'] !== null ? esc($submission['score']) : 'Belum Dinilai' ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.trainer.assignment.submissions', (string) $classId, (string) $submission['assignment_id']) ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Kembali ke Submissions</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Split Review View -->
    <div class="row g-3">
        <!-- Left Answer & Attachments -->
        <div class="col-12 col-lg-7 d-flex flex-column gap-3">
            <section class="wsp-panel">
                <div class="wsp-prof-form-head">
                    <span><i class="fas fa-info-circle text-primary me-2"></i>Instruksi Tugas</span>
                </div>
                <div class="text-muted small lh-base bg-light rounded-3 p-3 border">
                    <?= nl2br(esc($submission['assignment_instructions'] ?? 'Tidak ada instruksi khusus.')) ?>
                </div>
            </section>

            <section class="wsp-panel">
                <?php if (! empty($allAttempts) && count($allAttempts) > 1): ?>
                    <div class="mb-3 p-2 px-3 bg-light rounded-3 border d-flex flex-wrap align-items-center gap-2">
                        <span class="small fw-bold text-navy"><i class="fas fa-history text-primary me-1"></i>Riwayat Percobaan:</span>
                        <?php foreach ($allAttempts as $attRow): ?>
                            <?php
                            $isCurrent = (int) $attRow['id'] === (int) $submission['id'];
                            $attSc     = $attRow['score'] !== null ? (float) $attRow['score'] : null;
                            ?>
                            <a href="<?= route_to('workspace.trainer.submission.review', (string) $attRow['id']) ?>" class="btn btn-sm <?= $isCurrent ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-pill py-0 px-2" style="font-size: 11px;">
                                #<?= (int) $attRow['attempt_number'] ?>: <?= $attSc !== null ? $attSc : 'Belum Dinilai' ?><?= $isCurrent ? ' (Aktif)' : '' ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="wsp-panel__head">
                    <h2 class="wsp-panel__title"><i class="fas fa-file-alt text-primary me-2"></i>Jawaban Peserta</h2>
                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1">Percobaan ke-<?= (int) ($submission['attempt_number'] ?? 1) ?></span>
                </div>

                <div class="p-3 bg-light rounded-3 border mb-3">
                    <small class="text-muted d-block mb-1 fw-semibold">Teks Jawaban:</small>
                    <?php if (! empty($submission['content'])): ?>
                        <div class="text-navy lh-lg small"><?= nl2br(esc($submission['content'])) ?></div>
                    <?php else: ?>
                        <p class="text-muted small fst-italic mb-0">Peserta tidak menyertakan teks uraian tambahan.</p>
                    <?php endif; ?>
                </div>

                <h3 class="h6 fw-bold text-navy mb-2"><i class="fas fa-paperclip text-primary me-2"></i>Berkas Lampiran</h3>
                <?php if (empty($files)): ?>
                    <p class="text-muted small mb-0">Tidak ada berkas file yang diunggah.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($files as $f): ?>
                            <div class="border rounded-3 p-3 d-flex justify-content-between align-items-center bg-white">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <i class="fas fa-file-pdf text-danger fs-5 flex-shrink-0"></i>
                                    <div class="min-w-0">
                                        <strong class="text-navy small d-block text-truncate"><?= esc($f['original_name'] ?? 'Berkas Tugas') ?></strong>
                                        <small class="text-muted"><?= round(((int) ($f['size_bytes'] ?? 0)) / 1024, 1) ?> KB</small>
                                    </div>
                                </div>
                                <span class="badge bg-light text-muted border rounded-pill px-2 py-1" style="font-size: 11px;">Tersimpan</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <!-- Right Evaluation Form -->
        <div class="col-12 col-lg-5">
            <section class="wsp-panel">
                <div class="wsp-prof-form-head">
                    <span><i class="fas fa-pen-fancy text-primary me-2"></i>Form Evaluasi &amp; Nilai</span>
                </div>

                <form method="POST" action="<?= route_to('workspace.trainer.submission.review.submit', (string) $submission['id']) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-navy small mb-1">Skor / Nilai (0 - 100) <span class="text-danger">*</span></label>
                        <input type="number" name="score" min="0" max="100" step="0.5" class="form-control rounded-3 py-2 fs-5 fw-bold text-success" value="<?= esc($submission['score'] ?? '') ?>" placeholder="0.0" required>
                        <small class="text-muted">Skor akan diakumulasikan ke dalam penilaian kelulusan peserta.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-navy small mb-1">Status Penilaian <span class="text-danger">*</span></label>
                        <select name="status" class="form-select rounded-3 py-2" required>
                            <option value="graded" <?= (($submission['status'] ?? 'submitted') === 'graded') ? 'selected' : '' ?>>Selesai Dinilai (Graded)</option>
                            <option value="revision_required" <?= (($submission['status'] ?? '') === 'revision_required') ? 'selected' : '' ?>>Perlu Revisi (Peserta Mengulang)</option>
                            <option value="in_review" <?= (($submission['status'] ?? '') === 'in_review') ? 'selected' : '' ?>>Masih dalam Review (In Review)</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-semibold text-navy small mb-0">Catatan Feedback</label>
                            <span id="wsCannedFeedbackToast" class="badge bg-success-subtle text-success d-none" style="font-size: 11px;">
                                <i class="fas fa-check me-1"></i>Preset Disisipkan!
                            </span>
                        </div>

                        <div class="mb-2 p-2 bg-light rounded-3 border">
                            <div class="d-flex align-items-center gap-1 mb-1 text-muted" style="font-size: 11px;">
                                <i class="fas fa-bolt text-warning"></i>
                                <span class="fw-semibold">Preset Komentar Cepat:</span>
                            </div>
                            <div class="d-flex flex-wrap gap-1">
                                <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-1 ws-canned-btn" style="font-size: 11px;" data-text="Struktur dokumen spesifikasi teknis dan analisis kebutuhan pengadaan telah memenuhi ketentuan Perpres PBJ No. 12/2021. Analisis risiko sangat aplikatif dan terstruktur dengan baik." data-status="graded">
                                    <i class="fas fa-check-circle text-success me-1"></i>Sesuai Standar PBJ
                                </button>
                                <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-1 ws-canned-btn" style="font-size: 11px;" data-text="Penyusunan tugas sangat komprehensif, metodologis, dan mencerminkan pemahaman mendalam tentang tata kelola pengadaan barang/jasa pemerintah. Sangat baik!" data-status="graded">
                                    <i class="fas fa-trophy text-warning me-1"></i>Apresiasi Sempurna
                                </button>
                                <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-1 ws-canned-btn" style="font-size: 11px;" data-text="Metode penyusunan HPS perlu perbaikan pada komponen biaya umum & keuntungan (overhead & profit), serta kelengkapan bukti survei harga pasar terkini yang dapat dipertanggungjawabkan." data-status="graded">
                                    <i class="fas fa-calculator text-primary me-1"></i>Perbaiki HPS &amp; Biaya
                                </button>
                                <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-1 ws-canned-btn" style="font-size: 11px;" data-text="Uraian Kerangka Acuan Kerja (KAK) sudah cukup terstruktur, namun rincian deliverable dan kriteria penerimaan hasil pekerjaan perlu diperjelas agar tidak menimbulkan sengketa kontrak." data-status="graded">
                                    <i class="fas fa-file-contract text-info me-1"></i>Perjelas KAK
                                </button>
                                <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-1 ws-canned-btn" style="font-size: 11px;" data-text="Tugas belum memenuhi standar minimum silabus. Harap lengkapi lampiran matriks penilaian risiko dan justifikasi penetapan metode pemilihan sebelum evaluasi akhir dapat diberikan." data-status="revision_required">
                                    <i class="fas fa-redo text-danger me-1"></i>Minta Revisi Tugas
                                </button>
                            </div>
                        </div>

                        <textarea id="wsFeedbackTextarea" name="feedback" class="form-control rounded-3" rows="6" placeholder="Berikan komentar penilaian, apresiasi analisis peserta, dan saran perbaikan..."><?= esc($submission['feedback'] ?? '') ?></textarea>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary rounded-pill py-2 fw-semibold">
                            <i class="fas fa-save me-1"></i> Simpan Penilaian &amp; Feedback
                        </button>
                        <a href="<?= route_to('workspace.trainer.assignment.submissions', (string) $classId, (string) $submission['assignment_id']) ?>" class="btn btn-outline-secondary rounded-pill py-2">
                            Batal
                        </a>
                    </div>
                </form>
            </section>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var feedbackArea = document.getElementById('wsFeedbackTextarea');
    var statusSelect = document.querySelector('select[name="status"]');
    var toastBadge   = document.getElementById('wsCannedFeedbackToast');
    var cannedBtns   = document.querySelectorAll('.ws-canned-btn');

    cannedBtns.forEach(function(btn) {
        btn.addEventListener('click', function() {
            var textToInsert = this.getAttribute('data-text') || '';
            var targetStatus = this.getAttribute('data-status');

            if (feedbackArea) {
                if (feedbackArea.value.trim() === '') {
                    feedbackArea.value = textToInsert;
                } else {
                    feedbackArea.value = feedbackArea.value.trim() + "\n\n" + textToInsert;
                }
                feedbackArea.focus();
            }
            if (targetStatus && statusSelect) {
                statusSelect.value = targetStatus;
            }
            if (toastBadge) {
                toastBadge.classList.remove('d-none');
                setTimeout(function() { toastBadge.classList.add('d-none'); }, 2000);
            }
        });
    });
});
</script>
