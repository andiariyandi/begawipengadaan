<?php
/**
 * Workspace Trainer - Rincian Progres & Feedback Peserta
 */
$enrollment            = $enrollment ?? [];
$lessonsProgress       = $lessonsProgress ?? [];
$quizAttempts          = $quizAttempts ?? [];
$assignmentSubmissions = $assignmentSubmissions ?? [];
$classId               = $classId ?? 0;
$className             = $className ?? 'Kelas';

$doneLessons = count(array_filter($lessonsProgress, static fn($lp) => ($lp['status'] ?? '') === 'completed'));
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($enrollment['name'] ?? 'Peserta') ?></h1>
                <p class="wsp-hero__desc">
                    Kelas: <strong><?= esc($className) ?></strong> &bull; <?= esc($enrollment['email'] ?? '-') ?> (@<?= esc($enrollment['username'] ?? '-') ?>)
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Materi Selesai <strong><?= $doneLessons ?>/<?= count($lessonsProgress) ?></strong></span>
                    <span class="wsp-hero__metric">Percobaan Quiz <strong><?= count($quizAttempts) ?></strong></span>
                    <span class="wsp-hero__metric">Tugas Masuk <strong><?= count($assignmentSubmissions) ?></strong></span>
                    <span class="wsp-hero__metric">Status <strong><?= ! empty($enrollment['passed_at']) ? 'Lulus' : ucfirst((string) ($enrollment['status'] ?? 'Aktif')) ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.trainer.class.detail', (string) $classId) ?>?tab=peserta" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Kembali ke Peserta</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Content Grid -->
    <div class="row g-3">
        <!-- Left Details -->
        <div class="col-12 col-lg-8 d-flex flex-column gap-3">
            <!-- Lesson Progress -->
            <section class="wsp-panel">
                <div class="wsp-panel__head">
                    <h2 class="wsp-panel__title"><i class="fas fa-check-square text-primary me-2"></i>Penyelesaian Materi</h2>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= $doneLessons ?>/<?= count($lessonsProgress) ?> Selesai</span>
                </div>
                <?php if (empty($lessonsProgress)): ?>
                    <p class="text-muted small mb-0">Belum ada materi terdaftar pada kelas ini.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th>Modul &amp; Materi</th>
                                    <th>Tipe</th>
                                    <th>Status</th>
                                    <th>Selesai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($lessonsProgress as $lp): ?>
                                    <tr>
                                        <td data-label="Materi">
                                            <small class="text-muted d-block" style="font-size: 11px;">Modul <?= esc($lp['module_order']) ?>: <?= esc($lp['module_title']) ?></small>
                                            <strong class="text-navy small"><?= esc($lp['lesson_title']) ?></strong>
                                        </td>
                                        <td data-label="Tipe">
                                            <span class="badge bg-light text-muted border rounded-pill px-2 py-1" style="font-size: 11px;">
                                                <?= esc(strtoupper((string) $lp['content_type'])) ?>
                                            </span>
                                        </td>
                                        <td data-label="Status">
                                            <?php if (($lp['status'] ?? '') === 'completed'): ?>
                                                <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 11px;">Selesai</span>
                                            <?php elseif (($lp['status'] ?? '') === 'in_progress'): ?>
                                                <span class="badge bg-warning-subtle text-warning rounded-pill px-2 py-1" style="font-size: 11px;">Sedang Belajar</span>
                                            <?php else: ?>
                                                <span class="badge bg-light text-muted border rounded-pill px-2 py-1" style="font-size: 11px;">Belum Mulai</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Waktu" class="small text-muted">
                                            <?= esc(! empty($lp['completed_at']) ? date('d M Y, H:i', strtotime($lp['completed_at'])) : '-') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Quiz Attempts -->
            <section class="wsp-panel">
                <div class="wsp-panel__head">
                    <h2 class="wsp-panel__title"><i class="fas fa-clipboard-check text-warning me-2"></i>Hasil Kuis &amp; Ujian</h2>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($quizAttempts) ?> Percobaan</span>
                </div>
                <?php if (empty($quizAttempts)): ?>
                    <p class="text-muted small mb-0">Peserta belum pernah mengerjakan kuis atau ujian.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th>Kuis</th>
                                    <th>Tipe</th>
                                    <th>Ke-</th>
                                    <th>Nilai</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($quizAttempts as $qa): ?>
                                    <tr>
                                        <td data-label="Kuis"><strong class="text-navy small"><?= esc($qa['quiz_title']) ?></strong></td>
                                        <td data-label="Tipe">
                                            <span class="badge bg-light text-muted border rounded-pill px-2 py-1" style="font-size: 11px;">
                                                <?= esc(str_replace('_', ' ', (string) $qa['quiz_type'])) ?>
                                            </span>
                                        </td>
                                        <td data-label="Attempt" class="small text-muted">#<?= (int) ($qa['attempt_number'] ?? 1) ?></td>
                                        <td data-label="Nilai"><strong class="text-success"><?= esc($qa['score'] ?? '-') ?></strong></td>
                                        <td data-label="Status">
                                            <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 11px;">
                                                <?= esc(ucfirst($qa['status'] ?? '')) ?>
                                            </span>
                                        </td>
                                        <td data-label="Tanggal" class="small text-muted">
                                            <?= esc(! empty($qa['submitted_at']) ? date('d M Y, H:i', strtotime($qa['submitted_at'])) : '-') ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>

            <!-- Assignment Submissions -->
            <section class="wsp-panel">
                <div class="wsp-panel__head">
                    <h2 class="wsp-panel__title"><i class="fas fa-tasks text-info me-2"></i>Penugasan &amp; Praktik</h2>
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($assignmentSubmissions) ?> Tugas</span>
                </div>
                <?php if (empty($assignmentSubmissions)): ?>
                    <p class="text-muted small mb-0">Peserta belum mengumpulkan tugas apa pun.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th>Tugas</th>
                                    <th>Status</th>
                                    <th>Nilai</th>
                                    <th>Feedback</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($assignmentSubmissions as $as): ?>
                                    <tr>
                                        <td data-label="Tugas">
                                            <strong class="text-navy small d-block"><?= esc($as['assignment_title']) ?></strong>
                                            <small class="text-muted">Percobaan ke-<?= (int) ($as['attempt_number'] ?? 1) ?></small>
                                        </td>
                                        <td data-label="Status">
                                            <span class="badge <?= ($as['status'] ?? '') === 'graded' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?> rounded-pill px-2 py-1" style="font-size: 11px;">
                                                <?= esc(ucfirst($as['status'] ?? '')) ?>
                                            </span>
                                        </td>
                                        <td data-label="Nilai"><strong class="text-success"><?= esc($as['score'] ?? '-') ?></strong></td>
                                        <td data-label="Feedback" class="small text-muted"><?= esc($as['feedback'] ?? '-') ?></td>
                                        <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                            <a href="<?= route_to('workspace.trainer.submission.review', (string) $as['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                                Review
                                            </a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>

        <!-- Right Sidebar: Feedback Note & Info -->
        <div class="col-12 col-lg-4 d-flex flex-column gap-3">
            <section class="wsp-panel">
                <div class="wsp-prof-form-head">
                    <span><i class="fas fa-comment-dots text-primary me-2"></i>Catatan Evaluasi Pengajar</span>
                </div>
                <p class="text-muted small mb-3">Tuliskan catatan kemajuan belajar atau evaluasi kompetensi khusus untuk peserta ini.</p>

                <form method="POST" action="<?= route_to('workspace.trainer.participant.feedback', (string) $classId, (string) $enrollment['id']) ?>">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <textarea name="trainer_note" class="form-control rounded-3" rows="5" placeholder="Contoh: Peserta menunjukkan pemahaman yang baik pada Modul 1 dan 2..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary rounded-pill w-100 fw-semibold">
                        <i class="fas fa-save me-1"></i> Simpan Catatan Evaluasi
                    </button>
                </form>
            </section>

            <section class="wsp-panel">
                <div class="wsp-prof-form-head">
                    <span><i class="fas fa-id-card text-primary me-2"></i>Informasi Enrollment</span>
                </div>
                <div class="wsp-prof-kv">
                    <span>Status Pendaftaran</span>
                    <strong><?= esc(ucfirst($enrollment['status'] ?? '-')) ?></strong>
                </div>
                <div class="wsp-prof-kv">
                    <span>Tanggal Terdaftar</span>
                    <strong><?= esc(! empty($enrollment['enrolled_at']) ? date('d M Y', strtotime($enrollment['enrolled_at'])) : '-') ?></strong>
                </div>
                <div class="wsp-prof-kv">
                    <span>Tanggal Diaktifkan</span>
                    <strong><?= esc(! empty($enrollment['activated_at']) ? date('d M Y', strtotime($enrollment['activated_at'])) : '-') ?></strong>
                </div>
                <div class="wsp-prof-kv">
                    <span>Kelulusan</span>
                    <strong class="<?= ! empty($enrollment['passed_at']) ? 'text-success' : 'text-muted' ?>">
                        <?= ! empty($enrollment['passed_at']) ? 'Lulus (' . date('d M Y', strtotime($enrollment['passed_at'])) . ')' : 'Belum Selesai' ?>
                    </strong>
                </div>
            </section>
        </div>
    </div>
</div>
