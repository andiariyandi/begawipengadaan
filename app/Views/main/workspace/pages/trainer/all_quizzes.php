<?php
/**
 * Workspace Trainer - Daftar Quiz & Assessment Kelas
 */
$classes       = $classes ?? [];
$selectedClass = $selectedClass ?? null;
$quizzes       = $quizzes ?? [];
$publishedCnt  = count(array_filter($quizzes, static fn($q) => ($q['status'] ?? '') === 'published'));
$totalAttempts = array_sum(array_map(static fn($q) => (int) ($q['attempts_count'] ?? 0), $quizzes));
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Bank Soal &amp; Quiz Evaluasi</h1>
                <p class="wsp-hero__desc">
                    Kelola instrumen Pre-Test, Post-Test, dan evaluasi kompetensi beserta bank soal serta pemantauan hasil percobaan peserta.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Total Quiz <strong><?= count($quizzes) ?></strong></span>
                    <span class="wsp-hero__metric">Dipublikasikan <strong><?= $publishedCnt ?></strong></span>
                    <span class="wsp-hero__metric">Total Percobaan <strong><?= $totalAttempts ?></strong></span>
                </div>
            </div>
            <?php if (! empty($selectedClass)): ?>
                <div class="wsp-hero__aside">
                    <a href="<?= route_to('workspace.trainer.quiz.create', (string) $selectedClass['id']) ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                        <iconify-icon icon="solar:add-circle-bold-duotone"></iconify-icon>
                        <span>Buat Quiz Baru</span>
                    </a>
                    <a href="<?= route_to('workspace.trainer.class.detail', (string) $selectedClass['id']) ?>?tab=assessment" class="wsp-hero__btn wsp-hero__btn--ghost">
                        <iconify-icon icon="solar:settings-linear"></iconify-icon>
                        <span>Kelola di Kelas</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 2. Unified Class Selector -->
    <?php if (! empty($classes)): ?>
        <div class="wsp-unified-bar">
            <form method="GET" class="wsp-unified-bar__filters w-100 justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 flex-grow-1 flex-wrap">
                    <label for="quizClassSelect" class="small fw-bold text-navy mb-0 text-nowrap">
                        <iconify-icon icon="solar:filter-bold-duotone" class="me-1 text-primary"></iconify-icon>Pilih Kelas:
                    </label>
                    <select id="quizClassSelect" name="class_id" class="form-select wsp-sort-select flex-grow-1" style="max-width: 440px;" onchange="this.form.submit()">
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= (! empty($selectedClass) && (int) $selectedClass['id'] === (int) $c['id']) ? 'selected' : '' ?>>
                                <?= esc($c['name']) ?><?= ! empty($c['code']) ? ' (' . esc($c['code']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
                    <?= count($quizzes) ?> Quiz Terdaftar
                </span>
            </form>
        </div>
    <?php endif; ?>

    <!-- 3. Quizzes Panel -->
    <?php if (empty($classes)): ?>
        <section class="wsp-panel">
            <div class="wsp-empty-state border-0 shadow-none">
                <div class="mb-2" style="font-size: 44px; color: #64748b;">
                    <iconify-icon icon="solar:clipboard-list-bold-duotone"></iconify-icon>
                </div>
                <h2 class="h6 fw-bold text-navy mb-1">Belum Ada Kelas Diampu</h2>
                <p class="small text-muted mb-0">Anda belum ditugaskan ke kelas pelatihan apa pun.</p>
            </div>
        </section>
    <?php elseif (empty($quizzes)): ?>
        <section class="wsp-panel">
            <div class="wsp-empty-state border-0 shadow-none">
                <div class="mb-2" style="font-size: 44px; color: #0c5aa6;">
                    <iconify-icon icon="solar:clipboard-add-bold-duotone"></iconify-icon>
                </div>
                <h2 class="h6 fw-bold text-navy mb-1">Belum Ada Quiz pada Kelas Ini</h2>
                <p class="small text-muted mb-3">Buat quiz baru untuk mengukur pemahaman peserta sebelum dan sesudah pelatihan.</p>
                <?php if (! empty($selectedClass)): ?>
                    <a href="<?= route_to('workspace.trainer.quiz.create', (string) $selectedClass['id']) ?>" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        <i class="fas fa-plus me-1"></i> Buat Quiz Baru
                    </a>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <section class="wsp-panel">
            <div class="wsp-panel__head">
                <div>
                    <h2 class="wsp-panel__title">Daftar Quiz Kelas</h2>
                    <span class="small text-muted"><?= esc($selectedClass['name'] ?? '') ?></span>
                </div>
                <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($quizzes) ?> Quiz</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>Judul Quiz</th>
                            <th>Tipe</th>
                            <th class="text-center">Soal</th>
                            <th class="text-center">Percobaan</th>
                            <th class="text-center">Status</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($quizzes as $q): ?>
                            <?php
                            $qType      = (string) ($q['type'] ?? 'other');
                            $typeLabel  = match ($qType) {
                                'pre_test'  => 'Pre-Test',
                                'post_test' => 'Post-Test',
                                'module'    => 'Quiz Modul',
                                default     => ucfirst(str_replace('_', ' ', $qType)),
                            };
                            $typeTone = match ($qType) {
                                'pre_test'  => 'bg-info-subtle text-info border-info-subtle',
                                'post_test' => 'bg-primary-subtle text-primary border-primary-subtle',
                                default     => 'bg-light text-secondary border',
                            };
                            ?>
                            <tr>
                                <td data-label="Quiz">
                                    <strong class="text-navy small d-block"><?= esc($q['title']) ?></strong>
                                    <span class="text-muted" style="font-size: 11.5px;">
                                        Batas Percobaan: <?= ($q['attempt_limit'] ?? null) ? (int) $q['attempt_limit'] . 'x' : 'Tak Terbatas' ?>
                                    </span>
                                </td>
                                <td data-label="Tipe">
                                    <span class="badge border rounded-pill px-2 py-1 <?= $typeTone ?>" style="font-size: 11px;">
                                        <?= esc($typeLabel) ?>
                                    </span>
                                </td>
                                <td data-label="Jumlah Soal" class="text-center fw-bold text-navy">
                                    <?= (int) ($q['question_count'] ?? 0) ?> Soal
                                </td>
                                <td data-label="Percobaan Peserta" class="text-center">
                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1"><?= (int) ($q['attempts_count'] ?? 0) ?>x</span>
                                </td>
                                <td data-label="Status" class="text-center">
                                    <?php if (($q['status'] ?? '') === 'published'): ?>
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 11px;">Tayang</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1" style="font-size: 11px;">Draf</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                    <?php if (! empty($selectedClass)): ?>
                                        <div class="wsp-action-row justify-content-end">
                                            <a href="<?= route_to('workspace.trainer.quiz.attempts', (string) $selectedClass['id'], (string) $q['id']) ?>" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-semibold">
                                                <i class="fas fa-list-ol me-1"></i> Hasil
                                            </a>
                                            <a href="<?= route_to('workspace.trainer.quiz.edit', (string) $selectedClass['id'], (string) $q['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                                <i class="fas fa-edit me-1"></i> Kelola Soal
                                            </a>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>
