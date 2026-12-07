<?php
/**
 * Workspace Trainer - Ringkasan Progres Pembelajaran Seluruh Kelas
 */
$classes        = $classes ?? [];
$classSummaries = $classSummaries ?? [];

$totalEnrolled  = array_sum(array_map(static fn($s) => (int) ($s['total_enrollments'] ?? 0), $classSummaries));
$totalCompleted = array_sum(array_map(static fn($s) => (int) ($s['completed_enrollments'] ?? 0), $classSummaries));
$avgAll         = ! empty($classSummaries)
    ? round(array_sum(array_map(static fn($s) => (float) ($s['avg_progress'] ?? 0), $classSummaries)) / count($classSummaries), 1)
    : 0.0;
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Progres &amp; Kinerja Pembelajaran</h1>
                <p class="wsp-hero__desc">
                    Analitik tingkat penyelesaian materi dan rasio kelulusan peserta pada setiap kelas yang Anda bimbing.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Kelas Diampu <strong><?= count($classSummaries) ?></strong></span>
                    <span class="wsp-hero__metric">Total Peserta <strong><?= $totalEnrolled ?></strong></span>
                    <span class="wsp-hero__metric">Lulus / Selesai <strong><?= $totalCompleted ?></strong></span>
                    <span class="wsp-hero__metric">Rata Progres <strong><?= $avgAll ?>%</strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.trainer.classes') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                    <span>Lihat Semua Kelas</span>
                </a>
                <a href="<?= route_to('workspace.trainer.all-participants') ?>" class="wsp-hero__btn wsp-hero__btn--ghost">
                    <iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon>
                    <span>Daftar Peserta</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Progress Cards Grid -->
    <?php if (empty($classSummaries)): ?>
        <section class="wsp-panel">
            <div class="wsp-empty-state border-0 shadow-none">
                <div class="mb-2" style="font-size: 44px; color: #64748b;">
                    <iconify-icon icon="solar:chart-square-bold-duotone"></iconify-icon>
                </div>
                <h2 class="h6 fw-bold text-navy mb-1">Belum Ada Kelas Diampu</h2>
                <p class="small text-muted mb-0">Anda belum memiliki penugasan kelas pelatihan untuk dipantau.</p>
            </div>
        </section>
    <?php else: ?>
        <div class="wsp-class-grid wsp-class-grid--triple">
            <?php foreach ($classSummaries as $sum): ?>
                <?php
                $avgPct  = (float) ($sum['avg_progress'] ?? 0);
                $compPct = (float) ($sum['completion_rate'] ?? 0);
                ?>
                <article class="wsp-task-card">
                    <div class="wsp-task-card__head">
                        <?php if (! empty($sum['code'])): ?>
                            <span class="wsp-badge-code text-dark border bg-light"><?= esc($sum['code']) ?></span>
                        <?php else: ?>
                            <span class="wsp-task-card__badge bg-light text-secondary border">Kelas PBJ</span>
                        <?php endif; ?>
                        <span class="wsp-task-card__score <?= $compPct >= 75 ? 'is-pass' : 'is-warn' ?>">
                            <?= number_format($compPct, 0) ?>% Lulus
                        </span>
                    </div>

                    <span class="wsp-task-card__class"><?= esc($sum['course_title'] ?? 'Pelatihan PBJ') ?></span>
                    <h2 class="wsp-task-card__title"><?= esc($sum['name']) ?></h2>

                    <div class="wsp-cert-metrics">
                        <div class="wsp-cert-metric">
                            <span>Total</span>
                            <strong><?= (int) ($sum['total_enrollments'] ?? 0) ?></strong>
                        </div>
                        <div class="wsp-cert-metric">
                            <span>Aktif</span>
                            <strong><?= (int) ($sum['active_enrollments'] ?? 0) ?></strong>
                        </div>
                        <div class="wsp-cert-metric">
                            <span>Lulus</span>
                            <strong class="text-success"><?= (int) ($sum['completed_enrollments'] ?? 0) ?></strong>
                        </div>
                    </div>

                    <div class="wsp-class-card__progress mt-auto">
                        <div class="wsp-class-card__progress-head">
                            <span>Rata-rata Progres Kelas</span>
                            <strong><?= number_format($avgPct, 1) ?>%</strong>
                        </div>
                        <div class="wsp-progress-track">
                            <div class="wsp-progress-fill <?= $avgPct >= 100 ? 'wsp-progress-fill--done' : '' ?>" style="width: <?= min(100, max(0, $avgPct)) ?>%"></div>
                        </div>
                    </div>

                    <div class="wsp-task-card__foot wsp-action-row">
                        <a href="<?= route_to('workspace.trainer.class.detail', (string) $sum['id']) ?>?tab=progres" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold flex-grow-1">
                            <i class="fas fa-chart-line me-1"></i> Analitik Progres
                        </a>
                        <a href="<?= route_to('workspace.trainer.class.detail', (string) $sum['id']) ?>?tab=gradebook" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                            <i class="fas fa-table me-1"></i> Nilai
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
