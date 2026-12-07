<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$monitoring = $monitoring ?? [];
$avgAll     = ! empty($monitoring) ? round(array_sum(array_column($monitoring, 'avg_progress')) / count($monitoring), 1) : 0.0;
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Monitoring Pembelajaran Kelas</h1>
                <p class="wsp-hero__desc">
                    Pantau keaktifan trainer, progres kurikulum, dan status kelulusan peserta di seluruh kelas PBJ.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Kelas Berjalan <strong><?= count($monitoring) ?></strong></span>
                    <span class="wsp-hero__metric">Total Peserta <strong><?= array_sum(array_column($monitoring, 'student_count')) ?></strong></span>
                    <span class="wsp-hero__metric">Peserta Lulus <strong><?= array_sum(array_column($monitoring, 'passed_count')) ?></strong></span>
                    <span class="wsp-hero__metric">Rata Progres <strong><?= $avgAll ?>%</strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.operator.class-trainers') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon>
                    <span>Penugasan Trainer</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Monitoring Panel -->
    <section class="wsp-panel">
        <div class="wsp-panel__head">
            <div>
                <h2 class="wsp-panel__title">Status Pembelajaran Lintas Kelas</h2>
                <span class="small text-muted">Ringkasan progres peserta dan akses langsung ruang pengelolaan kelas</span>
            </div>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($monitoring) ?> Kelas</span>
        </div>

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                <thead class="table-light small text-muted">
                    <tr>
                        <th>Kelas &amp; Course</th>
                        <th>Trainer</th>
                        <th>Periode</th>
                        <th>Peserta</th>
                        <th>Progres</th>
                        <th>Lulus</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($monitoring === []): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted small">Belum ada kelas pembelajaran aktif.</td></tr>
                    <?php else: ?>
                        <?php foreach ($monitoring as $item): ?>
                            <tr>
                                <td data-label="Kelas">
                                    <strong class="text-navy small d-block"><?= esc($item['name']) ?></strong>
                                    <span class="text-muted d-block" style="font-size: 11px;"><?= esc($item['course_title'] ?? 'Course PBJ') ?></span>
                                    <span class="badge bg-light text-dark border font-monospace mt-1" style="font-size: 10px;"><?= esc($item['code']) ?></span>
                                </td>
                                <td data-label="Trainer">
                                    <?php if (! empty($item['trainers'])): ?>
                                        <div class="d-flex flex-wrap gap-1">
                                            <?php foreach ($item['trainers'] as $trIdx => $tr): ?>
                                                <?php if ($trIdx > 0): ?><span class="text-muted">,</span><?php endif; ?>
                                                <button type="button" class="ws-user-trigger small" data-ws-user-id="<?= (int) ($tr['user_id'] ?? 0) ?>" title="Lihat Detail Profil Trainer">
                                                    <?= esc($tr['name']) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php elseif (! empty($item['trainers_text'])): ?>
                                        <strong class="text-navy small"><?= esc($item['trainers_text']) ?></strong>
                                    <?php else: ?>
                                        <span class="text-muted small fst-italic">Belum ditugaskan</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Periode" class="small text-muted text-nowrap">
                                    <?= ! empty($item['start_at']) ? date('d/m/y', strtotime($item['start_at'])) : '-' ?> &ndash; <?= ! empty($item['end_at']) ? date('d/m/y', strtotime($item['end_at'])) : '-' ?>
                                </td>
                                <td data-label="Peserta">
                                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1"><?= (int) ($item['student_count'] ?? 0) ?></span>
                                </td>
                                <td data-label="Progres">
                                    <div class="d-flex align-items-center gap-2" style="min-width: 110px;">
                                        <div class="progress flex-grow-1" style="height: 6px;">
                                            <div class="progress-bar bg-success rounded-pill" style="width: <?= min(100, max(0, (float) ($item['avg_progress'] ?? 0))) ?>%;"></div>
                                        </div>
                                        <span class="small fw-bold text-navy"><?= number_format((float) ($item['avg_progress'] ?? 0), 1) ?>%</span>
                                    </div>
                                </td>
                                <td data-label="Lulus">
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1"><?= (int) ($item['passed_count'] ?? 0) ?> Lulus</span>
                                </td>
                                <td data-label="Status">
                                    <span class="badge <?= ($item['status'] === 'active') ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2 py-1">
                                        <?= esc(ucfirst($item['status'])) ?>
                                    </span>
                                </td>
                                <td class="text-end ws-mob-cell-actions">
                                    <a href="<?= route_to('workspace.trainer.class.detail', (string) $item['id']) ?>" class="btn btn-sm btn-primary rounded-pill px-3">
                                        <i class="fas fa-chalkboard me-1"></i> Kelola
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection() ?>
