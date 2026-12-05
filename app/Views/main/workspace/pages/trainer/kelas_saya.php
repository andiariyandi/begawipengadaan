<?php
/**
 * Workspace Trainer - Kelas Saya (Daftar Kelas yang Diampu)
 * Dirancang sebagai fragment inside layouts/workspace_inner (jangan pakai extend).
 */
$classes = $classes ?? [];

$totalClasses      = count($classes);
$openCount         = count(array_filter($classes, static fn($c) => in_array($c['class_status'] ?? '', ['open', 'in_progress'], true)));
$totalParticipants = array_sum(array_map(static fn($c) => (int) ($c['participant_count'] ?? 0), $classes));
$avgProgressAll    = $totalClasses > 0
    ? round(array_sum(array_map(static fn($c) => (float) ($c['avg_progress'] ?? 0), $classes)) / $totalClasses, 1)
    : 0.0;
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Kelas yang Anda Ampu</h1>
                <p class="wsp-hero__desc">
                    Kelola materi ajar, modul interaktif, tugas, quiz assessment, serta evaluasi peserta pada setiap kelas yang ditugaskan.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Total Kelas <strong><?= $totalClasses ?></strong></span>
                    <span class="wsp-hero__metric">Aktif / Berjalan <strong><?= $openCount ?></strong></span>
                    <span class="wsp-hero__metric">Total Peserta <strong><?= $totalParticipants ?></strong></span>
                    <span class="wsp-hero__metric">Rata Progres <strong><?= $avgProgressAll ?>%</strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.trainer.home') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:home-2-bold-duotone"></iconify-icon>
                    <span>Beranda Trainer</span>
                </a>
                <a href="<?= route_to('workspace.trainer.all-progress') ?>" class="wsp-hero__btn wsp-hero__btn--ghost">
                    <iconify-icon icon="solar:chart-2-bold-duotone"></iconify-icon>
                    <span>Progres Kelas</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Unified Search & Counter Bar -->
    <?php if (! empty($classes)): ?>
        <div class="wsp-unified-bar">
            <div class="wsp-unified-bar__filters w-100 justify-content-between flex-wrap">
                <div class="wsp-search-wrap flex-grow-1" style="max-width: 440px;">
                    <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                    <input
                        type="search"
                        id="classSearchInput"
                        class="form-control"
                        placeholder="Cari nama kelas, kode, atau topik pelatihan..."
                        autocomplete="off"
                    >
                </div>
                <span class="badge bg-light text-dark border rounded-pill px-3 py-2">
                    <iconify-icon icon="solar:layers-minimalistic-bold-duotone" class="me-1 text-primary"></iconify-icon>
                    <span id="wsTrainerClassCount"><?= $totalClasses ?></span> Kelas Diampu
                </span>
            </div>
        </div>
    <?php endif; ?>

    <!-- 3. Class Grid / Empty State -->
    <?php if (empty($classes)): ?>
        <section class="wsp-panel">
            <div class="wsp-empty-state border-0 shadow-none">
                <div class="mb-2" style="font-size: 46px; color: #0c5aa6;">
                    <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                </div>
                <h2 class="h6 fw-bold text-navy mb-1">Belum Ada Penugasan Kelas</h2>
                <p class="small text-muted mb-3">
                    Anda belum ditugaskan sebagai instruktur pada kelas pelatihan aktif mana pun. Hubungi Admin atau Operator UKPBJ untuk penugasan kelas baru.
                </p>
                <a href="<?= route_to('workspace.trainer.home') ?>" class="btn btn-primary rounded-pill px-4 fw-semibold">
                    Kembali ke Beranda Trainer
                </a>
            </div>
        </section>
    <?php else: ?>
        <div class="wsp-class-grid wsp-class-grid--triple ws-paginated-container" id="classesGrid" data-page-size="12">
            <?php foreach ($classes as $c): ?>
                <?php
                $status      = (string) ($c['class_status'] ?? 'draft');
                $statusLabel = match ($status) {
                    'open'        => 'Pendaftaran Dibuka',
                    'in_progress' => 'Sedang Berlangsung',
                    'completed'   => 'Selesai',
                    'draft'       => 'Draf Kelas',
                    'cancelled'   => 'Dibatalkan',
                    default       => ucfirst($status),
                };
                $statusTone = match ($status) {
                    'open'        => 'bg-success-subtle text-success border-success-subtle',
                    'in_progress' => 'bg-primary-subtle text-primary border-primary-subtle',
                    'completed'   => 'bg-info-subtle text-info border-info-subtle',
                    'cancelled'   => 'bg-danger-subtle text-danger border-danger-subtle',
                    default       => 'bg-light text-secondary border',
                };
                $methodLabel = match ($c['learning_method'] ?? 'online_self_paced') {
                    'online_live'       => 'Live Webinar',
                    'offline_classroom' => 'Tatap Muka',
                    'blended'           => 'Blended Learning',
                    default             => 'Self-Paced Online',
                };
                $roleLabel = ($c['trainer_role'] ?? 'lead') === 'lead' ? 'Instruktur Utama' : 'Asisten';
                $avgPct    = (float) ($c['avg_progress'] ?? 0);
                $searchKey = strtolower(trim(($c['name'] ?? '') . ' ' . ($c['code'] ?? '') . ' ' . ($c['course_title'] ?? '') . ' ' . ($c['program_title'] ?? '')));
                $classId   = (string) $c['class_id'];
                ?>
                <article class="wsp-task-card class-item" data-search="<?= esc($searchKey) ?>">
                    <div class="wsp-task-card__head">
                        <div class="d-flex align-items-center gap-1 flex-wrap">
                            <?php if (! empty($c['code'])): ?>
                                <span class="wsp-badge-code text-dark border bg-light"><?= esc($c['code']) ?></span>
                            <?php endif; ?>
                            <span class="wsp-task-card__badge border <?= $statusTone ?>"><?= esc($statusLabel) ?></span>
                        </div>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1" style="font-size: 11px;">
                            <?= esc($roleLabel) ?>
                        </span>
                    </div>

                    <span class="wsp-task-card__class">
                        <?= esc($c['course_title'] ?? 'Pelatihan PBJ') ?>
                        <?php if (! empty($c['program_title'])): ?>
                            &bull; <?= esc($c['program_title']) ?>
                        <?php endif; ?>
                    </span>

                    <h2 class="wsp-task-card__title"><?= esc($c['name']) ?></h2>

                    <div class="wsp-card-inline-meta">
                        <span><iconify-icon icon="solar:monitor-smartphone-linear"></iconify-icon> <?= esc($methodLabel) ?></span>
                        <?php if (! empty($c['course_level'])): ?>
                            <span><iconify-icon icon="solar:medal-ribbon-linear"></iconify-icon> <?= esc(ucfirst($c['course_level'])) ?></span>
                        <?php endif; ?>
                        <?php if (! empty($c['start_at'])): ?>
                            <span><iconify-icon icon="solar:calendar-linear"></iconify-icon> <?= date('d M Y', strtotime($c['start_at'])) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="wsp-cert-metrics">
                        <div class="wsp-cert-metric">
                            <span>Peserta</span>
                            <strong><?= (int) ($c['participant_count'] ?? 0) ?></strong>
                        </div>
                        <div class="wsp-cert-metric">
                            <span>Modul</span>
                            <strong><?= (int) ($c['modules_count'] ?? 0) ?></strong>
                        </div>
                        <div class="wsp-cert-metric">
                            <span>Quiz</span>
                            <strong><?= (int) ($c['quizzes_count'] ?? 0) ?></strong>
                        </div>
                        <div class="wsp-cert-metric">
                            <span>Tugas</span>
                            <strong><?= (int) ($c['assignments_count'] ?? 0) ?></strong>
                        </div>
                    </div>

                    <div class="wsp-class-card__progress mt-auto">
                        <div class="wsp-class-card__progress-head">
                            <span>Rata-rata Progres Peserta</span>
                            <strong><?= number_format($avgPct, 1) ?>%</strong>
                        </div>
                        <div class="wsp-progress-track">
                            <div class="wsp-progress-fill <?= $avgPct >= 100 ? 'wsp-progress-fill--done' : '' ?>" style="width: <?= min(100, max(0, $avgPct)) ?>%"></div>
                        </div>
                    </div>

                    <div class="wsp-task-card__foot wsp-action-row">
                        <a href="<?= route_to('workspace.trainer.class.detail', $classId) ?>" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold flex-grow-1">
                            <i class="fas fa-sliders-h me-1"></i> Kelola Kelas
                        </a>
                        <a href="<?= route_to('workspace.trainer.class.detail', $classId) ?>?tab=materi" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                            <i class="fas fa-book-open me-1"></i> Materi
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <section id="noSearchResult" class="wsp-panel d-none mt-3">
            <div class="wsp-empty-state border-0 shadow-none py-4">
                <i class="fas fa-search fa-2x text-muted mb-2"></i>
                <h3 class="h6 fw-bold text-navy mb-1">Kelas Tidak Ditemukan</h3>
                <p class="text-muted small mb-0">Coba gunakan kata kunci pencarian atau kode kelas yang berbeda.</p>
            </div>
        </section>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var searchInput = document.getElementById('classSearchInput');
    var items       = document.querySelectorAll('.class-item');
    var noResult    = document.getElementById('noSearchResult');
    var countBadge  = document.getElementById('wsTrainerClassCount');

    if (searchInput && items.length > 0) {
        searchInput.addEventListener('input', function() {
            var q       = this.value.toLowerCase().trim();
            var visible = 0;

            items.forEach(function(item) {
                var text = item.getAttribute('data-search') || '';
                if (q === '' || text.indexOf(q) !== -1) {
                    item.classList.remove('d-none');
                    item.dataset.wsFilterHidden = '0';
                    visible++;
                } else {
                    item.classList.add('d-none');
                    item.dataset.wsFilterHidden = '1';
                }
            });

            if (countBadge) {
                countBadge.textContent = String(visible);
            }
            if (noResult) {
                noResult.classList.toggle('d-none', visible > 0);
            }
            if (typeof window.BegawiRefreshPagination === 'function') {
                window.BegawiRefreshPagination('#classesGrid');
            }
        });
    }
});
</script>
