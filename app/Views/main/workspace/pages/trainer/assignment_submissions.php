<?php
/**
 * Workspace Trainer - Daftar Pengumpulan Tugas (Assignment Submissions)
 */
$classId     = $classId ?? 0;
$assignment  = $assignment ?? [];
$submissions = $submissions ?? [];
$className   = $className ?? 'Kelas';

$pendingCnt = count(array_filter($submissions, static fn($s) => in_array($s['status'] ?? '', ['submitted', 'in_review'], true)));
$gradedCnt  = count(array_filter($submissions, static fn($s) => ($s['status'] ?? '') === 'graded'));
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($assignment['title'] ?? 'Daftar Pengumpulan Tugas') ?></h1>
                <p class="wsp-hero__desc">
                    Kelas: <strong><?= esc($className) ?></strong> &bull; Periksa berkas jawaban, berikan skor, serta catatan evaluasi instruktur.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Total Masuk <strong><?= count($submissions) ?></strong></span>
                    <span class="wsp-hero__metric">Perlu Review <strong><?= $pendingCnt ?></strong></span>
                    <span class="wsp-hero__metric">Selesai Dinilai <strong><?= $gradedCnt ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.trainer.class.detail', (string) $classId) ?>?tab=assignment" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Kembali ke Tugas</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Submissions Panel -->
    <section class="wsp-panel">
        <div class="wsp-panel__head">
            <div>
                <h2 class="wsp-panel__title">Daftar Submission Peserta</h2>
                <span class="small text-muted">Pilih Review &amp; Nilai untuk memeriksa berkas dan menetapkan skor akhir</span>
            </div>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($submissions) ?> Submission</span>
        </div>

        <?php if (empty($submissions)): ?>
            <div class="wsp-empty-state border-0 shadow-none py-4">
                <div class="mb-2" style="font-size: 42px; color: #64748b;">
                    <iconify-icon icon="solar:inbox-archive-bold-duotone"></iconify-icon>
                </div>
                <h3 class="h6 fw-bold text-navy mb-1">Belum Ada Pengumpulan Tugas</h3>
                <p class="text-muted small mb-0">Peserta belum mengumpulkan jawaban atau dokumen untuk penugasan ini.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>Peserta</th>
                            <th>Percobaan</th>
                            <th>Waktu Submit</th>
                            <th>Status Review</th>
                            <th>Nilai</th>
                            <th>Feedback</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($submissions as $sub): ?>
                            <tr>
                                <td data-label="Peserta">
                                    <?php $subUid = (int) ($sub['user_id'] ?? 0); ?>
                                    <?php if ($subUid > 0): ?>
                                        <button type="button" class="ws-user-trigger d-block text-start" data-ws-user-id="<?= $subUid ?>" title="Lihat Detail Profil">
                                            <?= esc($sub['user_name']) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                        </button>
                                    <?php else: ?>
                                        <strong class="text-navy small d-block"><?= esc($sub['user_name']) ?></strong>
                                    <?php endif; ?>
                                    <span class="text-muted d-block" style="font-size: 11.5px;"><?= esc($sub['user_email']) ?></span>
                                    <?php if (! empty($sub['assignment_title'])): ?>
                                        <span class="text-primary d-block mt-1" style="font-size: 11px;">
                                            <i class="fas fa-file-alt me-1"></i><?= esc($sub['assignment_title']) ?>
                                            <?= ! empty($sub['class_name']) ? ' &middot; ' . esc($sub['class_name']) : '' ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Percobaan" class="small text-muted">Ke-<?= (int) ($sub['attempt_number'] ?? 1) ?></td>
                                <td data-label="Waktu" class="small text-muted">
                                    <?= esc(! empty($sub['submitted_at']) ? date('d M Y, H:i', strtotime($sub['submitted_at'])) : '-') ?>
                                </td>
                                <td data-label="Status">
                                    <?php if (($sub['status'] ?? '') === 'submitted' || ($sub['status'] ?? '') === 'in_review'): ?>
                                        <span class="badge bg-warning text-dark rounded-pill px-2 py-1 fw-semibold" style="font-size: 11px;">Perlu Review</span>
                                    <?php elseif (($sub['status'] ?? '') === 'graded'): ?>
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 fw-semibold" style="font-size: 11px;">Selesai Dinilai</span>
                                    <?php elseif (($sub['status'] ?? '') === 'revision_required'): ?>
                                        <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-1 fw-semibold" style="font-size: 11px;">Perlu Revisi</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1" style="font-size: 11px;"><?= esc(ucfirst($sub['status'] ?? '')) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Nilai">
                                    <?php if ($sub['score'] !== null): ?>
                                        <strong class="text-success"><?= esc($sub['score']) ?></strong>
                                    <?php else: ?>
                                        <span class="text-muted small">&ndash;</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Feedback" class="small text-muted">
                                    <?php if (! empty($sub['feedback'])): ?>
                                        <span class="text-truncate d-inline-block" style="max-width: 220px;" title="<?= esc($sub['feedback']) ?>">
                                            <?= esc($sub['feedback']) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="fst-italic">Belum ada catatan</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                    <a href="<?= route_to('workspace.trainer.submission.review', (string) $sub['id']) ?>" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                                        <i class="fas fa-check-double me-1"></i> Review &amp; Nilai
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
