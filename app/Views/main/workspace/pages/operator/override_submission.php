<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$submission = $submission ?? [];
$files      = $files ?? [];
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Override Penilaian: <?= esc($submission['participant_name'] ?? 'Peserta') ?></h1>
                <p class="wsp-hero__desc">
                    Tugas <strong><?= esc($submission['assignment_title'] ?? '-') ?></strong> &middot; Kelas <strong><?= esc($submission['class_name'] ?? '-') ?></strong>
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Percobaan <strong>#<?= (int) ($submission['attempt_number'] ?? 1) ?></strong></span>
                    <span class="wsp-hero__metric">Nilai Saat Ini <strong><?= $submission['score'] !== null ? esc($submission['score']) : '-' ?></strong></span>
                    <span class="wsp-hero__metric">Status <strong><?= esc(ucfirst((string) ($submission['status'] ?? 'submitted'))) ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.operator.evaluations') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Antrean Evaluasi</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Two-Column Layout -->
    <div class="wsp-ev-grid">
        <div class="wsp-ev-main">
            <!-- Instruksi -->
            <section class="wsp-panel">
                <div class="wsp-prof-form-head">
                    <span><i class="fas fa-info-circle text-primary me-2"></i>Instruksi Tugas</span>
                </div>
                <div class="text-muted small lh-base bg-light rounded-3 p-3">
                    <?= nl2br(esc($submission['assignment_instructions'] ?? 'Tidak ada instruksi khusus.')) ?>
                </div>
            </section>

            <!-- Jawaban Peserta -->
            <section class="wsp-panel">
                <div class="wsp-prof-form-head">
                    <span><i class="fas fa-file-alt text-primary me-2"></i>Jawaban Peserta</span>
                    <span class="badge bg-light text-muted border rounded-pill px-2 py-1" style="font-size: 10.5px;">
                        Attempt #<?= (int) ($submission['attempt_number'] ?? 1) ?>
                    </span>
                </div>

                <div class="p-3 bg-light rounded-3 mb-3">
                    <?php if (! empty($submission['content'])): ?>
                        <div class="text-navy lh-base small"><?= nl2br(esc($submission['content'])) ?></div>
                    <?php else: ?>
                        <p class="text-muted small fst-italic mb-0">Peserta tidak menyertakan teks uraian tambahan.</p>
                    <?php endif; ?>
                </div>

                <strong class="d-block small text-navy mb-2"><i class="fas fa-paperclip text-primary me-1"></i>Berkas Lampiran</strong>
                <?php if ($files === []): ?>
                    <p class="text-muted small mb-0">Tidak ada berkas yang diunggah.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($files as $f): ?>
                            <div class="border rounded-3 p-2 px-3 d-flex justify-content-between align-items-center bg-light">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <i class="fas fa-file-pdf text-danger"></i>
                                    <div class="min-w-0">
                                        <strong class="text-navy small d-block text-truncate"><?= esc($f['original_name'] ?? 'Berkas Tugas') ?></strong>
                                        <small class="text-muted"><?= round(((int) ($f['size_bytes'] ?? 0)) / 1024, 1) ?> KB</small>
                                    </div>
                                </div>
                                <span class="badge bg-white text-muted border rounded-pill px-2 py-1">Tersimpan</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Penilaian Trainer Sebelumnya -->
            <section class="wsp-panel">
                <div class="wsp-prof-form-head">
                    <span><i class="fas fa-user-tie text-info me-2"></i>Riwayat Penilaian Trainer</span>
                </div>
                <div class="wsp-prof-kv">
                    <span class="text-muted">Penilai</span>
                    <strong class="text-navy"><?= esc($submission['grader_name'] ?? 'Belum Dinilai / Sistem') ?></strong>
                </div>
                <div class="wsp-prof-kv">
                    <span class="text-muted">Waktu Penilaian</span>
                    <span><?= ! empty($submission['graded_at']) ? esc(date('d/m/Y H:i', strtotime($submission['graded_at']))) : '-' ?></span>
                </div>
                <div class="wsp-prof-kv mb-2">
                    <span class="text-muted">Nilai Terdaftar</span>
                    <strong class="<?= $submission['score'] !== null ? 'text-success' : 'text-muted' ?>"><?= $submission['score'] !== null ? esc($submission['score']) . ' / 100' : '-' ?></strong>
                </div>
                <div class="p-2 px-3 bg-light rounded-3 text-muted small">
                    <?= ! empty($submission['feedback']) ? nl2br(esc($submission['feedback'])) : 'Tidak ada catatan feedback.' ?>
                </div>
            </section>
        </div>

        <!-- Sticky Right Form -->
        <aside class="wsp-ev-side">
            <section class="wsp-panel">
                <div class="wsp-prof-form-head">
                    <span><i class="fas fa-user-shield text-warning me-2"></i>Form Override Nilai</span>
                </div>

                <div class="alert alert-warning py-2 px-3 rounded-3 small mb-3">
                    Nilai override akan menjadi acuan resmi dan langsung memperbarui status kelulusan peserta.
                </div>

                <form method="POST" action="<?= route_to('workspace.operator.submission.override', (string) $submission['id']) ?>">
                    <?= csrf_field() ?>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-navy small mb-1">Skor / Nilai Override (0 - 100) <span class="text-danger">*</span></label>
                        <input type="number" name="score" min="0" max="100" step="0.5" class="form-control rounded-3 fw-bold text-primary" value="<?= esc($submission['score'] ?? '') ?>" placeholder="0.0" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-navy small mb-1">Status Hasil <span class="text-danger">*</span></label>
                        <select name="status" class="form-select rounded-3" required>
                            <option value="graded" <?= (($submission['status'] ?? '') === 'graded') ? 'selected' : '' ?>>Selesai Dinilai (Graded)</option>
                            <option value="revision_required" <?= (($submission['status'] ?? '') === 'revision_required') ? 'selected' : '' ?>>Perlu Revisi</option>
                            <option value="in_review" <?= (($submission['status'] ?? '') === 'in_review') ? 'selected' : '' ?>>Ditinjau Ulang</option>
                        </select>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-navy small mb-1">Alasan Override <span class="text-danger">*</span></label>
                        <textarea name="override_reason" class="form-control rounded-3" rows="4" placeholder="Jelaskan alasan penyesuaian nilai atau status..." required></textarea>
                    </div>

                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-warning rounded-pill fw-bold text-dark">
                            <i class="fas fa-check me-1"></i> Terapkan Override
                        </button>
                        <a href="<?= route_to('workspace.operator.evaluations') ?>" class="btn btn-outline-secondary btn-sm rounded-pill">Batal</a>
                    </div>
                </form>
            </section>
        </aside>
    </div>
</div>
<?= $this->endSection() ?>
