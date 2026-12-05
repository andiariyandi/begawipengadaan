<?php
/**
 * Workspace Trainer - Manajemen Seluruh Materi Ajar
 */
$classes       = $classes ?? [];
$selectedClass = $selectedClass ?? null;
$modules       = $modules ?? [];

$totalLessons = 0;
foreach ($modules as $m) {
    $totalLessons += count($m['lessons'] ?? []);
}
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Manajemen Materi &amp; Modul</h1>
                <p class="wsp-hero__desc">
                    Susun modul ajar, unggah bahan bacaan PDF/Video, dan atur status publikasi materi pada kelas binaan Anda.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Kelas Diampu <strong><?= count($classes) ?></strong></span>
                    <span class="wsp-hero__metric">Modul Kelas <strong><?= count($modules) ?></strong></span>
                    <span class="wsp-hero__metric">Total Materi <strong><?= $totalLessons ?></strong></span>
                </div>
            </div>
            <?php if (! empty($selectedClass)): ?>
                <div class="wsp-hero__aside">
                    <a href="<?= route_to('workspace.trainer.module.create', (string) $selectedClass['id']) ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                        <iconify-icon icon="solar:add-circle-bold-duotone"></iconify-icon>
                        <span>Tambah Modul</span>
                    </a>
                    <a href="<?= route_to('workspace.trainer.class.detail', (string) $selectedClass['id']) ?>?tab=materi" class="wsp-hero__btn wsp-hero__btn--ghost">
                        <iconify-icon icon="solar:settings-linear"></iconify-icon>
                        <span>Kelola di Kelas</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- 2. Unified Class Filter -->
    <?php if (! empty($classes)): ?>
        <div class="wsp-unified-bar">
            <form method="GET" class="wsp-unified-bar__filters w-100 justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center gap-2 flex-grow-1 flex-wrap">
                    <label for="materialClassSelect" class="small fw-bold text-navy mb-0 text-nowrap">
                        <iconify-icon icon="solar:filter-bold-duotone" class="me-1 text-primary"></iconify-icon>Pilih Kelas:
                    </label>
                    <select id="materialClassSelect" name="class_id" class="form-select wsp-sort-select flex-grow-1" style="max-width: 440px;" onchange="this.form.submit()">
                        <?php foreach ($classes as $c): ?>
                            <option value="<?= (int) $c['id'] ?>" <?= (! empty($selectedClass) && (int) $selectedClass['id'] === (int) $c['id']) ? 'selected' : '' ?>>
                                <?= esc($c['name']) ?><?= ! empty($c['code']) ? ' (' . esc($c['code']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php if (! empty($selectedClass)): ?>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">
                        <?= count($modules) ?> Modul &bull; <?= $totalLessons ?> Materi
                    </span>
                <?php endif; ?>
            </form>
        </div>
    <?php endif; ?>

    <!-- 3. Modules List -->
    <?php if (empty($classes)): ?>
        <section class="wsp-panel">
            <div class="wsp-empty-state border-0 shadow-none">
                <div class="mb-2" style="font-size: 44px; color: #64748b;">
                    <iconify-icon icon="solar:folder-open-bold-duotone"></iconify-icon>
                </div>
                <h2 class="h6 fw-bold text-navy mb-1">Belum Ada Kelas Diampu</h2>
                <p class="small text-muted mb-0">Anda belum memiliki kelas yang ditugaskan untuk mengelola materi ajar.</p>
            </div>
        </section>
    <?php elseif (empty($modules)): ?>
        <section class="wsp-panel">
            <div class="wsp-empty-state border-0 shadow-none">
                <div class="mb-2" style="font-size: 44px; color: #0c5aa6;">
                    <iconify-icon icon="solar:layers-bold-duotone"></iconify-icon>
                </div>
                <h2 class="h6 fw-bold text-navy mb-1">Belum Ada Modul Pembelajaran</h2>
                <p class="small text-muted mb-3">Mulai susun struktur modul dan unggah materi pertama untuk kelas ini.</p>
                <?php if (! empty($selectedClass)): ?>
                    <a href="<?= route_to('workspace.trainer.module.create', (string) $selectedClass['id']) ?>" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        <i class="fas fa-plus me-1"></i> Buat Modul Pertama
                    </a>
                <?php endif; ?>
            </div>
        </section>
    <?php else: ?>
        <?php foreach ($modules as $mod): ?>
            <section class="wsp-panel mb-3">
                <div class="wsp-panel__head">
                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <span class="badge bg-primary rounded-pill px-3 py-1">Modul <?= (int) $mod['sort_order'] ?></span>
                        <h2 class="wsp-panel__title mb-0"><?= esc($mod['title']) ?></h2>
                        <?php if (($mod['status'] ?? '') === 'published'): ?>
                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 11px;">Tayang</span>
                        <?php else: ?>
                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1" style="font-size: 11px;">Draf</span>
                        <?php endif; ?>
                    </div>
                    <?php if (! empty($selectedClass)): ?>
                        <a href="<?= route_to('workspace.trainer.lesson.create', (string) $selectedClass['id'], (string) $mod['id']) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                            <i class="fas fa-plus me-1"></i> Tambah Materi
                        </a>
                    <?php endif; ?>
                </div>

                <?php if (empty($mod['lessons'])): ?>
                    <p class="small text-muted mb-0 py-2">Belum ada materi di dalam modul ini.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th style="width: 56px;">Urutan</th>
                                    <th>Judul Materi</th>
                                    <th>Format</th>
                                    <th>Status</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mod['lessons'] as $lIdx => $l): ?>
                                    <tr>
                                        <td data-label="Urutan" class="fw-bold text-muted">#<?= (int) ($l['sort_order'] ?? ($lIdx + 1)) ?></td>
                                        <td data-label="Materi">
                                            <strong class="text-navy small d-block"><?= esc($l['title']) ?></strong>
                                        </td>
                                        <td data-label="Format">
                                            <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 11px;">
                                                <?= esc(strtoupper((string) ($l['content_type'] ?? 'artikel'))) ?>
                                            </span>
                                        </td>
                                        <td data-label="Status">
                                            <?php if (($l['status'] ?? '') === 'published'): ?>
                                                <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 11px;">Tayang</span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1" style="font-size: 11px;">Draf</span>
                                            <?php endif; ?>
                                        </td>
                                        <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                            <?php if (! empty($selectedClass)): ?>
                                                <a href="<?= route_to('workspace.trainer.lesson.edit', (string) $selectedClass['id'], (string) $l['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                                    <i class="fas fa-edit me-1"></i> Edit
                                                </a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
