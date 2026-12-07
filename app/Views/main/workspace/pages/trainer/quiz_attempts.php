<?php
/**
 * Workspace Trainer - Rekap Hasil & Analitik Butir Soal Quiz
 */
$classId               = $classId ?? 0;
$className             = $className ?? 'Kelas';
$class                 = $class ?? [];
$quiz                  = $quiz ?? [];
$attempts              = $attempts ?? [];
$passingGrade          = (float) ($passingGrade ?? 70.0);
$stats                 = $stats ?? [];
$itemAnalysis          = $itemAnalysis ?? [];
$mostDifficultQuestion = $mostDifficultQuestion ?? null;
$easiestQuestion       = $easiestQuestion ?? null;

$quizTypeLabel = match ($quiz['type'] ?? '') {
    'pre_test'  => 'Pre-Test',
    'post_test' => 'Post-Test Kelulusan',
    default     => 'Quiz Modul',
};
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($quiz['title'] ?? 'Hasil Pengerjaan Ujian') ?></h1>
                <p class="wsp-hero__desc">
                    Kelas: <strong><?= esc($className) ?></strong> (<code><?= esc($class['code'] ?? '-') ?></code>) &bull; Evaluasi performa peserta &amp; tingkat kesulitan butir soal.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Tipe <strong><?= esc($quizTypeLabel) ?></strong></span>
                    <span class="wsp-hero__metric">Passing Grade <strong><?= number_format($passingGrade, 1) ?></strong></span>
                    <span class="wsp-hero__metric">Batas <strong><?= (int) ($quiz['attempt_limit'] ?? 1) ?>x</strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.trainer.quiz.edit', (string) $classId, (string) $quiz['id']) ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:pen-new-square-bold-duotone"></iconify-icon>
                    <span>Kelola Butir Soal</span>
                </a>
                <a href="<?= route_to('workspace.trainer.class.detail', (string) $classId) ?>?tab=assessment" class="wsp-hero__btn wsp-hero__btn--ghost">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Kembali</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Swipeable KPI Strip -->
    <div class="wsp-kpi-grid">
        <div class="wsp-kpi-card">
            <div class="wsp-kpi-card__icon wsp-kpi-card__icon--blue"><iconify-icon icon="solar:document-text-bold-duotone"></iconify-icon></div>
            <div class="wsp-kpi-card__body">
                <span class="wsp-kpi-card__label">Total Percobaan</span>
                <strong class="wsp-kpi-card__value"><?= (int) ($stats['totalAttempts'] ?? 0) ?></strong>
            </div>
        </div>
        <div class="wsp-kpi-card">
            <div class="wsp-kpi-card__icon wsp-kpi-card__icon--violet"><iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon></div>
            <div class="wsp-kpi-card__body">
                <span class="wsp-kpi-card__label">Peserta Mengikuti</span>
                <strong class="wsp-kpi-card__value"><?= (int) ($stats['uniqueUsers'] ?? 0) ?></strong>
            </div>
        </div>
        <div class="wsp-kpi-card">
            <div class="wsp-kpi-card__icon wsp-kpi-card__icon--amber"><iconify-icon icon="solar:chart-bold-duotone"></iconify-icon></div>
            <div class="wsp-kpi-card__body">
                <span class="wsp-kpi-card__label">Rata-rata Nilai</span>
                <strong class="wsp-kpi-card__value"><?= number_format((float) ($stats['avgScore'] ?? 0), 1) ?></strong>
            </div>
        </div>
        <div class="wsp-kpi-card">
            <div class="wsp-kpi-card__icon wsp-kpi-card__icon--green"><iconify-icon icon="solar:cup-star-bold-duotone"></iconify-icon></div>
            <div class="wsp-kpi-card__body">
                <span class="wsp-kpi-card__label">Tertinggi / Lulus</span>
                <strong class="wsp-kpi-card__value"><?= number_format((float) ($stats['maxScore'] ?? 0), 1) ?></strong>
                <span class="wsp-kpi-card__sub"><?= (int) ($stats['passedCount'] ?? 0) ?> Memenuhi Passing</span>
            </div>
        </div>
    </div>

    <!-- 3. Item Analytics -->
    <?php if (! empty($itemAnalysis)): ?>
        <section class="wsp-panel">
            <div class="wsp-panel__head">
                <div>
                    <h2 class="wsp-panel__title"><i class="fas fa-chart-pie text-primary me-2"></i>Analisis Butir Soal &amp; Tingkat Kesulitan</h2>
                    <span class="small text-muted">Evaluasi diagnostik pemahaman peserta terhadap setiap butir pertanyaan</span>
                </div>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1"><?= count($itemAnalysis) ?> Soal</span>
            </div>

            <?php if ($mostDifficultQuestion !== null || $easiestQuestion !== null): ?>
                <div class="row g-3 mb-3">
                    <?php if ($mostDifficultQuestion !== null && ($mostDifficultQuestion['total_answered'] ?? 0) > 0): ?>
                        <div class="col-12 col-md-6">
                            <div class="p-3 rounded-3 bg-danger-subtle border border-danger-subtle h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge bg-danger text-white rounded-pill px-2 py-1" style="font-size: 11px;">
                                        Soal Paling Menantang (#<?= (int) $mostDifficultQuestion['sort_order'] ?>)
                                    </span>
                                    <span class="fw-bold text-danger small">Error: <?= esc($mostDifficultQuestion['error_rate']) ?>%</span>
                                </div>
                                <p class="small text-navy fw-semibold mb-1"><?= esc(strip_tags($mostDifficultQuestion['prompt'])) ?></p>
                                <small class="text-muted">
                                    Hanya <?= esc($mostDifficultQuestion['accuracy_rate']) ?>% (<?= (int) $mostDifficultQuestion['total_correct'] ?>/<?= (int) $mostDifficultQuestion['total_answered'] ?>) menjawab benar.
                                </small>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($easiestQuestion !== null && ($easiestQuestion['total_answered'] ?? 0) > 0): ?>
                        <div class="col-12 col-md-6">
                            <div class="p-3 rounded-3 bg-success-subtle border border-success-subtle h-100">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge bg-success text-white rounded-pill px-2 py-1" style="font-size: 11px;">
                                        Soal Paling Dikuasai (#<?= (int) $easiestQuestion['sort_order'] ?>)
                                    </span>
                                    <span class="fw-bold text-success small">Tepat: <?= esc($easiestQuestion['accuracy_rate']) ?>%</span>
                                </div>
                                <p class="small text-navy fw-semibold mb-1"><?= esc(strip_tags($easiestQuestion['prompt'])) ?></p>
                                <small class="text-muted">
                                    <?= (int) $easiestQuestion['total_correct'] ?> dari <?= (int) $easiestQuestion['total_answered'] ?> peserta menjawab benar.
                                </small>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="table-responsive border rounded-3">
                <table class="table table-hover align-middle mb-0 ws-table-keep" style="font-size: 0.84rem;">
                    <thead class="table-light text-navy">
                        <tr>
                            <th style="width: 48px;" class="text-center">No.</th>
                            <th style="min-width: 240px;">Butir Pertanyaan</th>
                            <th style="min-width: 130px;">Ketepatan</th>
                            <th style="min-width: 120px;" class="text-center">Kesulitan</th>
                            <th class="text-center">Respon</th>
                            <th class="text-center text-success">Benar</th>
                            <th class="text-center text-danger">Salah</th>
                            <th class="text-end">Opsi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($itemAnalysis as $item): ?>
                            <?php
                            $acc      = (float) ($item['accuracy_rate'] ?? 0);
                            $barColor = $acc >= 80.0 ? 'bg-success' : ($acc >= 50.0 ? 'bg-info' : 'bg-danger');
                            ?>
                            <tr>
                                <td class="text-center fw-bold text-muted"><?= (int) $item['sort_order'] ?></td>
                                <td>
                                    <div class="fw-semibold text-navy mb-1" style="line-height: 1.4;"><?= esc(strip_tags($item['prompt'])) ?></div>
                                    <div class="text-muted" style="font-size: 11px;">Bobot: <strong><?= number_format((float) $item['points'], 1) ?> poin</strong></div>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1 rounded-pill" style="height: 6px;">
                                            <div class="progress-bar <?= $barColor ?> rounded-pill" style="width: <?= min(100, max(0, $acc)) ?>%"></div>
                                        </div>
                                        <strong class="small text-navy" style="font-size: 11.5px;"><?= $acc ?>%</strong>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge <?= esc($item['difficulty_badge']) ?> rounded-pill px-2 py-1" style="font-size: 11px;">
                                        <?= esc($item['difficulty']) ?>
                                    </span>
                                </td>
                                <td class="text-center text-muted small"><?= (int) $item['total_answered'] ?>x</td>
                                <td class="text-center fw-bold text-success small"><?= (int) $item['total_correct'] ?></td>
                                <td class="text-center fw-bold text-danger small"><?= (int) $item['total_incorrect'] ?></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-light border rounded-pill px-2 py-1" data-bs-toggle="collapse" data-bs-target="#wsItemCollapse_<?= (int) $item['id'] ?>" title="Opsi &amp; Kunci">
                                        <i class="fas fa-chevron-down"></i>
                                    </button>
                                </td>
                            </tr>
                            <tr class="collapse bg-light-subtle" id="wsItemCollapse_<?= (int) $item['id'] ?>">
                                <td colspan="8" class="p-3">
                                    <div class="bg-white border rounded-3 p-3">
                                        <h6 class="fw-bold text-navy small mb-2"><i class="fas fa-list-check text-primary me-1"></i>Pilihan Jawaban:</h6>
                                        <div class="d-flex flex-column gap-2 mb-2">
                                            <?php if (empty($item['options'])): ?>
                                                <span class="text-muted small">Tidak ada opsi pilihan ganda terdaftar.</span>
                                            <?php else: ?>
                                                <?php foreach ($item['options'] as $optIdx => $opt): ?>
                                                    <?php $isKey = (bool) ($opt['is_correct'] ?? false); ?>
                                                    <div class="d-flex align-items-center gap-2 p-2 rounded-2 <?= $isKey ? 'bg-success-subtle text-success border border-success-subtle fw-semibold' : 'bg-light text-navy' ?>" style="font-size: 12.5px;">
                                                        <span class="badge <?= $isKey ? 'bg-success text-white' : 'bg-secondary text-white' ?> rounded-circle" style="width: 22px; height: 22px; display: inline-flex; align-items: center; justify-content: center; font-size: 11px;">
                                                            <?= chr(65 + $optIdx) ?>
                                                        </span>
                                                        <span class="flex-grow-1"><?= esc($opt['option_text'] ?? '') ?></span>
                                                        <?php if ($isKey): ?>
                                                            <span class="badge bg-success text-white rounded-pill px-2 py-1" style="font-size: 10px;">Kunci</span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endforeach; ?>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (! empty($item['explanation'])): ?>
                                            <div class="p-2 rounded-2 bg-info-subtle border border-info-subtle small text-navy mt-2">
                                                <strong>Pembahasan:</strong> <?= nl2br(esc($item['explanation'])) ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>

    <!-- 4. Participant Attempts Table -->
    <section class="wsp-panel">
        <div class="wsp-panel__head">
            <div>
                <h2 class="wsp-panel__title"><i class="fas fa-list-ol text-primary me-2"></i>Rincian Pengerjaan Peserta</h2>
                <span class="small text-muted">Catatan setiap percobaan ujian beserta skor dan status kelulusan</span>
            </div>
            <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($attempts) ?> Submisi</span>
        </div>

        <?php if (empty($attempts)): ?>
            <div class="wsp-empty-state border-0 shadow-none py-4">
                <div class="mb-2" style="font-size: 42px; color: #64748b;">
                    <iconify-icon icon="solar:user-clock-bold-duotone"></iconify-icon>
                </div>
                <h3 class="h6 fw-bold text-navy mb-1">Belum Ada Peserta yang Mengerjakan</h3>
                <p class="text-muted small mb-0">Peserta yang terdaftar belum memulai pengerjaan ujian ini.</p>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>#</th>
                            <th>Peserta</th>
                            <th>Percobaan</th>
                            <th>Waktu Pengerjaan</th>
                            <th>Durasi</th>
                            <th>Nilai</th>
                            <th>Kelulusan</th>
                            <th class="text-end">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($attempts as $idx => $att): ?>
                            <?php
                            $score       = (float) ($att['score'] ?? 0.0);
                            $isPassed    = $score >= $passingGrade;
                            $durationStr = '-';
                            if (! empty($att['started_at']) && ! empty($att['submitted_at'])) {
                                $diff        = max(0, strtotime($att['submitted_at']) - strtotime($att['started_at']));
                                $durationStr = floor($diff / 60) . 'm ' . ($diff % 60) . 's';
                            }
                            ?>
                            <tr>
                                <td data-label="No" class="small text-muted"><?= $idx + 1 ?></td>
                                <td data-label="Peserta">
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="avatar-circle bg-primary-subtle text-primary fw-bold flex-shrink-0" style="width: 34px; height: 34px; font-size: 12px;">
                                            <?= strtoupper(substr($att['participant_name'] ?? 'U', 0, 1)) ?>
                                        </span>
                                        <div>
                                            <?php $qaUid = (int) ($att['user_id'] ?? 0); ?>
                                            <?php if ($qaUid > 0): ?>
                                                <button type="button" class="ws-user-trigger d-block text-start" data-ws-user-id="<?= $qaUid ?>" title="Lihat Detail Profil">
                                                    <?= esc($att['participant_name'] ?? '-') ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                                </button>
                                            <?php else: ?>
                                                <strong class="text-navy small d-block"><?= esc($att['participant_name'] ?? '-') ?></strong>
                                            <?php endif; ?>
                                            <span class="text-muted" style="font-size: 11px;"><?= esc($att['participant_email'] ?? '-') ?></span>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="Percobaan">
                                    <span class="badge bg-light text-navy border rounded-pill px-2 py-1" style="font-size: 11px;">
                                        Ke-<?= (int) ($att['attempt_number'] ?? 1) ?>
                                    </span>
                                </td>
                                <td data-label="Waktu" class="small text-muted">
                                    <div><i class="far fa-play-circle text-primary me-1"></i><?= ! empty($att['started_at']) ? date('d/m/Y H:i', strtotime($att['started_at'])) : '-' ?></div>
                                    <div><i class="far fa-check-circle text-success me-1"></i><?= ! empty($att['submitted_at']) ? date('d/m/Y H:i', strtotime($att['submitted_at'])) : '-' ?></div>
                                </td>
                                <td data-label="Durasi" class="small text-muted"><?= esc($durationStr) ?></td>
                                <td data-label="Nilai">
                                    <strong class="<?= $isPassed ? 'text-success' : 'text-danger' ?>"><?= number_format($score, 2) ?></strong>
                                </td>
                                <td data-label="Kelulusan">
                                    <?php if (in_array($att['status'] ?? '', ['graded', 'submitted'], true)): ?>
                                        <span class="badge <?= $isPassed ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> rounded-pill px-2 py-1" style="font-size: 11px;">
                                            <?= $isPassed ? 'Memenuhi Passing' : 'Belum Memenuhi' ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning rounded-pill px-2 py-1" style="font-size: 11px;">Mengerjakan</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Status" class="text-end">
                                    <span class="badge <?= ($att['status'] ?? '') === 'graded' ? 'bg-primary' : (($att['status'] ?? '') === 'submitted' ? 'bg-info text-dark' : 'bg-secondary') ?> rounded-pill px-2 py-1" style="font-size: 11px;">
                                        <?= esc(ucfirst($att['status'] ?? 'in_progress')) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>
