<?php
/**
 * Workspace Trainer - Ruang Manajemen Kelas (7 Tab Terintegrasi)
 * Dirender di dalam layouts/workspace_inner (jangan pakai extend).
 */
$c           = $classCtx ?? [];
$classId     = (int) ($c['id'] ?? 0);
$trainers    = $trainers ?? [];
$activeTab   = $activeTab ?? 'overview';
$modules     = $modules ?? [];
$participants= $participants ?? [];
$quizzes     = $quizzes ?? [];
$assignments = $assignments ?? [];
$stats       = $stats ?? [];

$fmtCover = static function ($row): string {
    $candidates = [
        $row['class_cover_url'] ?? null,
        $row['class_cover_path'] ?? null,
        $row['cover_url'] ?? null,
        $row['course_cover_url'] ?? null,
        $row['cover_path'] ?? null,
    ];
    foreach ($candidates as $cand) {
        if (! empty($cand) && is_string($cand)) {
            $cand = trim($cand);
            if ($cand === '') {
                continue;
            }
            if (str_starts_with($cand, 'http://') || str_starts_with($cand, 'https://')) {
                return $cand;
            }
            $rel = ltrim($cand, '/');
            if (preg_match('#^(?:index\.php/)?file/(\d+)$#', $rel, $m)) {
                return site_url('file/' . $m[1]);
            }
            return base_url($rel);
        }
    }
    return base_url('assets/main/images/resources/course-details-img-1.jpg');
};

$methodBadge = static function (?string $method): array {
    return match (strtolower((string) $method)) {
        'offline', 'tatap_muka', 'offline_classroom' => [
            'label' => 'Tatap Muka',
            'icon'  => 'fas fa-chalkboard-teacher',
        ],
        'hybrid', 'blended' => [
            'label' => 'Hybrid',
            'icon'  => 'fas fa-shuffle',
        ],
        'online_live' => [
            'label' => 'Live Webinar',
            'icon'  => 'fas fa-video',
        ],
        default => [
            'label' => 'Online LMS',
            'icon'  => 'fas fa-laptop',
        ],
    };
};

$trainerRoleLabel = static function (?string $role): string {
    return match (strtolower((string) $role)) {
        'co_trainer' => 'Co-Trainer',
        'guest'      => 'Narasumber Tamu',
        default      => 'Pengajar Utama',
    };
};

$rawClassStatus = strtolower((string) ($c['status'] ?? 'active'));
$statusLabel = match ($rawClassStatus) {
    'active', 'ongoing', 'berlangsung', 'aktif' => 'Aktif Berjalan',
    'scheduled', 'open', 'published', 'terbuka' => 'Jadwal Terbuka',
    'completed', 'closed', 'selesai'            => 'Selesai',
    default                                     => 'Draf',
};
$mb = $methodBadge($c['learning_method'] ?? null);
?>

<div class="wsp-shell">
    <!-- 1. Compact Class Hero (No Eyebrow Badge) -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($c['name'] ?? 'Detail Kelas Pelatihan') ?></h1>
                <p class="wsp-hero__desc">
                    <?= esc($c['course_title'] ?? 'Kelola kurikulum, peserta, kuis, penugasan, dan rekap nilai kelas ini.') ?>
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Kode <strong><?= esc($c['code'] ?? 'KELAS') ?></strong></span>
                    <span class="wsp-hero__metric">Status <strong><?= esc($statusLabel) ?></strong></span>
                    <span class="wsp-hero__metric">Metode <strong><?= esc($mb['label']) ?></strong></span>
                    <span class="wsp-hero__metric">Peserta <strong><?= (int) ($stats['participantCount'] ?? 0) ?></strong></span>
                    <span class="wsp-hero__metric">Kelulusan <strong><?= esc($stats['completionRate'] ?? 0) ?>%</strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.trainer.class.edit', (string) $classId) ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:pen-new-square-bold-duotone"></iconify-icon>
                    <span>Edit Kelas</span>
                </a>
                <a href="<?= route_to('workspace.trainer.classes') ?>" class="wsp-hero__btn wsp-hero__btn--ghost">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Daftar Kelas</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Unified Horizontal Swipeable Tabs -->
    <div class="wsp-unified-bar">
        <ul class="nav wsp-tabs w-100" role="tablist">
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'overview' ? 'active' : '' ?>" href="?tab=overview">
                    <iconify-icon icon="solar:widget-4-bold-duotone"></iconify-icon>
                    <span>Ringkasan</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'materi' ? 'active' : '' ?>" href="?tab=materi">
                    <iconify-icon icon="solar:book-open-bold-duotone"></iconify-icon>
                    <span>Materi</span>
                    <span class="wsp-tab-count"><?= (int) ($stats['moduleCount'] ?? 0) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'peserta' ? 'active' : '' ?>" href="?tab=peserta">
                    <iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon>
                    <span>Peserta</span>
                    <span class="wsp-tab-count"><?= (int) ($stats['participantCount'] ?? 0) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'assessment' ? 'active' : '' ?>" href="?tab=assessment">
                    <iconify-icon icon="solar:clipboard-check-bold-duotone"></iconify-icon>
                    <span>Quiz</span>
                    <span class="wsp-tab-count"><?= (int) ($stats['quizCount'] ?? 0) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'assignment' ? 'active' : '' ?>" href="?tab=assignment">
                    <iconify-icon icon="solar:document-add-bold-duotone"></iconify-icon>
                    <span>Tugas</span>
                    <span class="wsp-tab-count"><?= (int) ($stats['assignmentCount'] ?? 0) ?></span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'progres' ? 'active' : '' ?>" href="?tab=progres">
                    <iconify-icon icon="solar:chart-2-bold-duotone"></iconify-icon>
                    <span>Progres</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $activeTab === 'gradebook' ? 'active' : '' ?>" href="?tab=gradebook">
                    <iconify-icon icon="solar:ranking-bold-duotone"></iconify-icon>
                    <span>Buku Nilai</span>
                    <span class="wsp-tab-count"><?= count($gradebook['rows'] ?? []) ?></span>
                </a>
            </li>
        </ul>
    </div>

    <!-- 3. Tab Contents -->
    <?php if ($activeTab === 'overview'): ?>
        <?php $parsedTrainerClassDesc = function_exists('parse_class_batch_data') ? parse_class_batch_data($c['description'] ?? '') : ['description' => $c['description'] ?? '']; ?>
        <div class="row g-3">
            <!-- Left Main Column -->
            <div class="col-12 col-lg-8 d-flex flex-column gap-3">
                <section class="wsp-panel p-0 overflow-hidden">
                    <div class="wsp-banner-cover">
                        <img src="<?= esc($fmtCover($c)) ?>" alt="<?= esc($c['name'] ?? 'Kelas') ?>">
                        <div class="wsp-banner-cover__scrim"></div>
                        <div class="wsp-banner-cover__caption">
                            <span class="badge bg-warning text-dark rounded-pill px-3 py-1 fw-bold mb-1" style="font-size: 11px;">
                                <?= esc($c['code'] ?? 'KELAS') ?> &middot; <?= esc($mb['label']) ?>
                            </span>
                            <h2 class="h5 fw-bold text-white mb-0"><?= esc($c['name'] ?? '-') ?></h2>
                            <span class="small text-white-50 d-block text-truncate"><?= esc($c['course_title'] ?? '-') ?></span>
                        </div>
                    </div>

                    <?php if (! empty($parsedTrainerClassDesc['description'])): ?>
                        <div class="p-3 p-md-4 border-top">
                            <h3 class="h6 fw-bold text-navy mb-2"><i class="fas fa-info-circle text-primary me-2"></i>Deskripsi Kelas</h3>
                            <div class="text-muted small lh-lg mb-0"><?= nl2br(esc($parsedTrainerClassDesc['description'])) ?></div>
                        </div>
                    <?php endif; ?>
                </section>

                <!-- Bobot Penilaian & Passing Grade -->
                <section class="wsp-panel">
                    <div class="wsp-panel__head">
                        <h2 class="wsp-panel__title"><i class="fas fa-sliders-h text-primary me-2"></i>Bobot Penilaian &amp; Passing Grade</h2>
                        <a href="<?= route_to('workspace.trainer.class.edit', (string) $classId) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3">Ubah Bobot</a>
                    </div>

                    <div class="wsp-weights-grid wsp-weights-grid--light mb-3">
                        <div class="wsp-weight-tile">
                            <span class="wsp-weight-tile__val text-success"><?= esc($c['passing_grade'] ?? '70.00') ?></span>
                            <span class="wsp-weight-tile__lbl">Passing Grade</span>
                        </div>
                        <div class="wsp-weight-tile">
                            <span class="wsp-weight-tile__val"><?= esc($c['quiz_weight'] ?? '40.00') ?>%</span>
                            <span class="wsp-weight-tile__lbl">Bobot Quiz</span>
                        </div>
                        <div class="wsp-weight-tile">
                            <span class="wsp-weight-tile__val"><?= esc($c['assignment_weight'] ?? '0.00') ?>%</span>
                            <span class="wsp-weight-tile__lbl">Bobot Tugas</span>
                        </div>
                        <div class="wsp-weight-tile">
                            <span class="wsp-weight-tile__val"><?= esc($c['post_test_weight'] ?? '60.00') ?>%</span>
                            <span class="wsp-weight-tile__lbl">Bobot Post-Test</span>
                        </div>
                    </div>

                    <?php if (! empty($c['course_desc'])): ?>
                        <h3 class="h6 fw-bold text-navy mb-2">Tentang Materi Pelatihan</h3>
                        <div class="text-muted small lh-lg mb-0"><?= nl2br(esc($c['course_desc'])) ?></div>
                    <?php endif; ?>
                </section>

                <?php $aud = $c['target_audience'] ?: ($c['course_target_audience'] ?? ''); ?>
                <?php if (! empty($c['course_learning_objectives']) || ! empty($c['course_prerequisites']) || ! empty($aud)): ?>
                    <section class="wsp-panel">
                        <h2 class="wsp-panel__title mb-3"><i class="fas fa-bullseye text-success me-2"></i>Kurikulum &amp; Sasaran</h2>
                        <div class="row g-3">
                            <?php if (! empty($c['course_learning_objectives'])): ?>
                                <div class="col-12">
                                    <div class="p-3 rounded-3 bg-light border">
                                        <strong class="small text-navy d-block mb-1">Tujuan Pembelajaran</strong>
                                        <div class="text-muted small lh-base"><?= nl2br(esc($c['course_learning_objectives'])) ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if (! empty($c['course_prerequisites'])): ?>
                                <div class="col-12 col-md-6">
                                    <div class="p-3 rounded-3 bg-light border h-100">
                                        <strong class="small text-navy d-block mb-1">Persyaratan &amp; Prasyarat</strong>
                                        <div class="text-muted small lh-base"><?= nl2br(esc($c['course_prerequisites'])) ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                            <?php if (! empty($aud)): ?>
                                <div class="col-12 <?= ! empty($c['course_prerequisites']) ? 'col-md-6' : '' ?>">
                                    <div class="p-3 rounded-3 bg-light border h-100">
                                        <strong class="small text-navy d-block mb-1">Sasaran Peserta</strong>
                                        <div class="text-muted small lh-base"><?= nl2br(esc($aud)) ?></div>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- Akses Cepat Pengajaran -->
                <section class="wsp-panel">
                    <h2 class="wsp-panel__title mb-3"><i class="fas fa-bolt text-warning me-2"></i>Aksi Cepat Instruktur</h2>
                    <div class="row g-2">
                        <div class="col-6 col-md-3">
                            <a href="<?= route_to('workspace.trainer.module.create', (string) $classId) ?>" class="btn btn-outline-primary w-100 rounded-3 py-2 small fw-semibold">
                                <i class="fas fa-layer-group d-block mb-1"></i>+ Modul
                            </a>
                        </div>
                        <div class="col-6 col-md-3">
                            <a href="<?= route_to('workspace.trainer.quiz.create', (string) $classId) ?>" class="btn btn-outline-primary w-100 rounded-3 py-2 small fw-semibold">
                                <i class="fas fa-clipboard-list d-block mb-1"></i>+ Quiz
                            </a>
                        </div>
                        <div class="col-6 col-md-3">
                            <a href="<?= route_to('workspace.trainer.assignment.create', (string) $classId) ?>" class="btn btn-outline-primary w-100 rounded-3 py-2 small fw-semibold">
                                <i class="fas fa-tasks d-block mb-1"></i>+ Tugas
                            </a>
                        </div>
                        <div class="col-6 col-md-3">
                            <a href="?tab=peserta" class="btn btn-outline-success w-100 rounded-3 py-2 small fw-semibold">
                                <i class="fas fa-user-check d-block mb-1"></i>Peserta
                            </a>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Right Side Column -->
            <div class="col-12 col-lg-4 d-flex flex-column gap-3">
                <section class="wsp-panel">
                    <h2 class="wsp-panel__title mb-3"><i class="fas fa-chart-pie text-primary me-2"></i>Statistik Pembelajaran</h2>
                    <div class="wsp-prof-kv">
                        <span>Total Peserta</span>
                        <strong><?= (int) ($stats['participantCount'] ?? 0) ?></strong>
                    </div>
                    <div class="wsp-prof-kv">
                        <span>Aktif Belajar</span>
                        <strong class="text-success"><?= (int) ($stats['activeParticipantCount'] ?? 0) ?></strong>
                    </div>
                    <div class="wsp-prof-kv">
                        <span>Peserta Lulus</span>
                        <strong class="text-primary"><?= (int) ($stats['completedCount'] ?? 0) ?></strong>
                    </div>
                    <div class="wsp-prof-kv">
                        <span>Completion Rate</span>
                        <strong><?= esc($stats['completionRate'] ?? 0.0) ?>%</strong>
                    </div>
                    <div class="wsp-prof-kv">
                        <span>Total Modul</span>
                        <strong><?= (int) ($stats['moduleCount'] ?? 0) ?></strong>
                    </div>
                    <div class="wsp-prof-kv">
                        <span>Total Materi</span>
                        <strong><?= (int) ($stats['lessonCount'] ?? 0) ?></strong>
                    </div>
                </section>

                <section class="wsp-panel">
                    <h2 class="wsp-panel__title mb-3"><i class="fas fa-users-cog text-primary me-2"></i>Tim Pengajar Kelas</h2>
                    <?php if (empty($trainers)): ?>
                        <p class="text-muted small mb-0">Hanya Anda yang ditugaskan pada kelas ini.</p>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-2">
                            <?php foreach ($trainers as $t): ?>
                                <div class="d-flex align-items-center gap-2 p-2 rounded-3 bg-light border">
                                    <span class="avatar-circle bg-primary-subtle text-primary fw-bold flex-shrink-0" style="width: 36px; height: 36px; font-size: 13px;">
                                        <?= strtoupper(substr($t['name'] ?? 'U', 0, 1)) ?>
                                    </span>
                                    <div class="min-w-0 flex-grow-1">
                                        <div class="d-flex justify-content-between align-items-center gap-1">
                                            <strong class="text-navy small text-truncate"><?= esc($t['name'] ?? '-') ?></strong>
                                            <?php if (! empty($t['trainer_role'])): ?>
                                                <span class="badge <?= ($t['trainer_role'] === 'primary') ? 'bg-primary text-white' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2" style="font-size: 10px;">
                                                    <?= esc($trainerRoleLabel($t['trainer_role'])) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                        <span class="text-muted d-block text-truncate" style="font-size: 11px;"><?= esc($t['email'] ?? '-') ?></span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </section>
            </div>
        </div>

    <?php elseif ($activeTab === 'materi'): ?>
        <section class="wsp-panel">
            <div class="wsp-panel__head">
                <div>
                    <h2 class="wsp-panel__title">Kurikulum &amp; Materi Pembelajaran</h2>
                    <span class="small text-muted">Kelola modul belajar beserta unggahan PDF, video, tautan, atau artikel</span>
                </div>
                <a href="<?= route_to('workspace.trainer.module.create', (string) $classId) ?>" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                    <i class="fas fa-plus me-1"></i> Tambah Modul
                </a>
            </div>

            <?php if (empty($modules)): ?>
                <div class="wsp-empty-state border-0 shadow-none py-4">
                    <div class="mb-2" style="font-size: 42px; color: #0c5aa6;">
                        <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                    </div>
                    <h3 class="h6 fw-bold text-navy mb-1">Belum Ada Modul Pembelajaran</h3>
                    <p class="text-muted small mb-3">Mulai susun modul pertama dan tambahkan bahan bacaan untuk peserta kelas Anda.</p>
                    <a href="<?= route_to('workspace.trainer.module.create', (string) $classId) ?>" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold">
                        Buat Modul Pertama
                    </a>
                </div>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($modules as $mIndex => $m): ?>
                        <div class="wsp-mod-card <?= ($m['status'] ?? '') === 'published' ? 'wsp-mod-card--unlocked' : '' ?>">
                            <div class="wsp-mod-card__head wsp-mod-card__head--static flex-wrap gap-2">
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <span class="badge bg-primary rounded-pill px-3 py-1">Modul <?= (int) ($m['sort_order'] ?? ($mIndex + 1)) ?></span>
                                    <strong class="text-navy"><?= esc($m['title']) ?></strong>
                                    <span class="badge <?= ($m['status'] ?? '') === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2 py-1" style="font-size: 11px;">
                                        <?= ($m['status'] ?? '') === 'published' ? 'Tayang' : 'Draf' ?>
                                    </span>
                                </div>
                                <div class="wsp-action-row">
                                    <a href="<?= route_to('workspace.trainer.lesson.create', (string) $classId, (string) $m['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                        <i class="fas fa-plus me-1"></i> Materi
                                    </a>
                                    <a href="<?= route_to('workspace.trainer.module.edit', (string) $classId, (string) $m['id']) ?>" class="btn btn-sm btn-light border rounded-pill px-2" title="Ubah Modul">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="<?= route_to('workspace.trainer.module.toggle-status', (string) $classId, (string) $m['id']) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit"
                                                class="btn btn-sm btn-light border rounded-pill px-2"
                                                title="Toggle Status"
                                                data-confirm="<?= ($m['status'] ?? '') === 'published' ? 'Ubah status modul «' . esc($m['title']) . '» kembali menjadi Draf (disembunyikan dari peserta)?' : 'Terbitkan modul «' . esc($m['title']) . '» agar dapat diakses oleh peserta?' ?>"
                                                data-title="<?= ($m['status'] ?? '') === 'published' ? 'Jadikan Modul Draf' : 'Terbitkan Modul' ?>"
                                                data-type="<?= ($m['status'] ?? '') === 'published' ? 'warning' : 'success' ?>"
                                                data-btn-text="<?= ($m['status'] ?? '') === 'published' ? 'Ya, Jadikan Draf' : 'Ya, Terbitkan' ?>">
                                            <i class="fas <?= ($m['status'] ?? '') === 'published' ? 'fa-eye-slash text-warning' : 'fa-globe text-success' ?>"></i>
                                        </button>
                                    </form>
                                    <form action="<?= route_to('workspace.trainer.module.delete', (string) $classId, (string) $m['id']) ?>" method="POST" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit"
                                                class="btn btn-sm btn-light border text-danger rounded-pill px-2"
                                                title="Hapus Modul"
                                                data-confirm="Hapus modul «<?= esc($m['title']) ?>» beserta seluruh materi di dalamnya? Tindakan ini tidak dapat dibatalkan."
                                                data-title="Hapus Modul Kelas"
                                                data-type="danger"
                                                data-btn-text="Ya, Hapus Modul">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>

                            <div class="p-3">
                                <?php if (empty($m['lessons'])): ?>
                                    <p class="text-muted small mb-0 py-1">
                                        <i class="fas fa-info-circle me-1"></i> Belum ada materi di modul ini. Klik <strong>+ Materi</strong> di atas untuk menambahkan.
                                    </p>
                                <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                                            <thead class="table-light small text-muted">
                                                <tr>
                                                    <th style="width: 60px;">Urutan</th>
                                                    <th>Judul Materi</th>
                                                    <th>Tipe</th>
                                                    <th>Status</th>
                                                    <th class="text-end">Aksi</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($m['lessons'] as $l): ?>
                                                    <tr>
                                                        <td data-label="Urutan" class="fw-semibold text-muted">#<?= esc($l['sort_order']) ?></td>
                                                        <td data-label="Materi">
                                                            <strong class="text-navy small"><?= esc($l['title']) ?></strong>
                                                        </td>
                                                        <td data-label="Tipe">
                                                            <span class="badge bg-light text-muted border rounded-pill px-2 py-1" style="font-size: 11px;">
                                                                <?= esc(strtoupper((string) ($l['content_type'] ?? 'artikel'))) ?>
                                                            </span>
                                                        </td>
                                                        <td data-label="Status">
                                                            <span class="badge <?= ($l['status'] ?? '') === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2 py-1" style="font-size: 11px;">
                                                                <?= ($l['status'] ?? '') === 'published' ? 'Tayang' : 'Draf' ?>
                                                            </span>
                                                        </td>
                                                        <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                                            <div class="wsp-action-row justify-content-end">
                                                                <a href="<?= route_to('workspace.trainer.lesson.edit', (string) $classId, (string) $l['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-2" title="Ubah">
                                                                    <i class="fas fa-edit"></i>
                                                                </a>
                                                                <form action="<?= route_to('workspace.trainer.lesson.toggle-status', (string) $classId, (string) $l['id']) ?>" method="POST" class="d-inline">
                                                                    <?= csrf_field() ?>
                                                                    <button type="submit"
                                                                            class="btn btn-sm btn-light border rounded-pill px-2"
                                                                            title="Toggle Publish"
                                                                            data-confirm="<?= ($l['status'] ?? '') === 'published' ? 'Kembalikan materi «' . esc($l['title']) . '» ke status Draf?' : 'Terbitkan materi «' . esc($l['title']) . '» agar tampil untuk peserta?' ?>"
                                                                            data-title="<?= ($l['status'] ?? '') === 'published' ? 'Tarik ke Draf' : 'Terbitkan Materi' ?>"
                                                                            data-type="<?= ($l['status'] ?? '') === 'published' ? 'warning' : 'success' ?>"
                                                                            data-btn-text="<?= ($l['status'] ?? '') === 'published' ? 'Jadikan Draf' : 'Terbitkan' ?>">
                                                                        <i class="fas <?= ($l['status'] ?? '') === 'published' ? 'fa-eye-slash text-warning' : 'fa-globe text-success' ?>"></i>
                                                                    </button>
                                                                </form>
                                                                <form action="<?= route_to('workspace.trainer.lesson.delete', (string) $classId, (string) $l['id']) ?>" method="POST" class="d-inline">
                                                                    <?= csrf_field() ?>
                                                                    <button type="submit"
                                                                            class="btn btn-sm btn-light border text-danger rounded-pill px-2"
                                                                            title="Hapus"
                                                                            data-confirm="Hapus materi «<?= esc($l['title']) ?>» secara permanen dari modul ini?"
                                                                            data-title="Hapus Materi"
                                                                            data-type="danger"
                                                                            data-btn-text="Ya, Hapus">
                                                                        <i class="fas fa-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

    <?php elseif ($activeTab === 'peserta'): ?>
        <section class="wsp-panel">
            <div class="wsp-panel__head">
                <div>
                    <h2 class="wsp-panel__title">Manajemen Peserta Kelas</h2>
                    <span class="small text-muted">Verifikasi pendaftar baru, pantau progres belajar, atau kelola keikutsertaan peserta</span>
                </div>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1"><?= count($participants) ?> Peserta</span>
            </div>

            <?php if (empty($participants)): ?>
                <div class="wsp-empty-state border-0 shadow-none py-4">
                    <div class="mb-2" style="font-size: 42px; color: #64748b;">
                        <iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon>
                    </div>
                    <h3 class="h6 fw-bold text-navy mb-1">Belum Ada Peserta Terdaftar</h3>
                    <p class="text-muted small mb-0">Belum ada peserta yang mendaftar atau disetujui pada kelas ini.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Peserta</th>
                                <th>Status</th>
                                <th>Bergabung</th>
                                <th style="width: 190px;">Progres Belajar</th>
                                <th>Nilai Akhir</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($participants as $p): ?>
                                <?php
                                $enrSt = (string) ($p['enrollment_status'] ?? 'pending');
                                $pct   = (float) ($p['progress_percent'] ?? 0.0);
                                ?>
                                <tr>
                                    <td data-label="Peserta">
                                        <div class="d-flex align-items-center gap-2">
                                            <span class="avatar-circle bg-primary-subtle text-primary fw-bold flex-shrink-0" style="width: 36px; height: 36px; font-size: 13px;">
                                                <?= strtoupper(substr($p['name'] ?? 'U', 0, 1)) ?>
                                            </span>
                                            <div>
                                                <button type="button" class="ws-user-trigger d-block text-start" data-ws-user-id="<?= (int) ($p['user_id'] ?? 0) ?>" title="Lihat Detail Profil">
                                                    <?= esc($p['name']) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                                </button>
                                                <span class="text-muted" style="font-size: 11.5px;"><?= esc($p['email']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Status">
                                        <?php if ($enrSt === 'pending'): ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1" style="font-size: 11px;">Menunggu</span>
                                        <?php elseif ($enrSt === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 11px;">Aktif Belajar</span>
                                        <?php elseif ($enrSt === 'completed'): ?>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1" style="font-size: 11px;">Selesai</span>
                                        <?php elseif ($enrSt === 'withdrawn'): ?>
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1" style="font-size: 11px;">Dikeluarkan</span>
                                        <?php elseif ($enrSt === 'cancelled'): ?>
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-1" style="font-size: 11px;">Ditolak</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1" style="font-size: 11px;"><?= esc(ucfirst($enrSt)) ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Bergabung" class="small text-muted">
                                        <?= esc(! empty($p['enrolled_at']) ? date('d M Y', strtotime($p['enrolled_at'])) : '-') ?>
                                    </td>
                                    <td data-label="Progres">
                                        <div class="d-flex justify-content-between small text-muted mb-1" style="font-size: 11.5px;">
                                            <span><?= (int) ($p['completed_lessons'] ?? 0) ?>/<?= (int) ($p['total_lessons'] ?? 0) ?> materi</span>
                                            <strong class="text-navy"><?= number_format($pct, 1) ?>%</strong>
                                        </div>
                                        <div class="progress rounded-pill" style="height: 6px;">
                                            <div class="progress-bar bg-success rounded-pill" style="width: <?= min(100, max(0, $pct)) ?>%"></div>
                                        </div>
                                    </td>
                                    <td data-label="Nilai Akhir">
                                        <?php if (! empty($p['passed_at']) || ! empty($p['final_score'])): ?>
                                            <strong class="text-success"><?= esc($p['final_score'] ?? '100.00') ?></strong>
                                        <?php else: ?>
                                            <span class="text-muted small">&ndash;</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                        <div class="wsp-action-row justify-content-end">
                                            <?php if ($enrSt === 'pending'): ?>
                                                <form action="<?= route_to('workspace.trainer.participant.approve', (string) $classId, (string) $p['enrollment_id']) ?>" method="POST" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <button type="submit"
                                                            class="btn btn-sm btn-success rounded-pill px-2 fw-semibold"
                                                            data-confirm="Setujui pendaftaran peserta <?= esc($p['name']) ?> ke dalam kelas ini?"
                                                            data-title="Setujui Peserta Kelas"
                                                            data-type="success"
                                                            data-btn-text="Ya, Setujui">
                                                        <i class="fas fa-check me-1"></i> Setujui
                                                    </button>
                                                </form>
                                                <form action="<?= route_to('workspace.trainer.participant.reject', (string) $classId, (string) $p['enrollment_id']) ?>" method="POST" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger rounded-pill px-2 fw-semibold"
                                                            data-confirm="Tolak pendaftaran peserta <?= esc($p['name']) ?>?"
                                                            data-title="Tolak Pendaftaran"
                                                            data-type="danger"
                                                            data-btn-text="Ya, Tolak">
                                                        <i class="fas fa-times me-1"></i> Tolak
                                                    </button>
                                                </form>
                                            <?php elseif ($enrSt === 'active'): ?>
                                                <form action="<?= route_to('workspace.trainer.participant.kick', (string) $classId, (string) $p['enrollment_id']) ?>" method="POST" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-danger rounded-pill px-2 fw-semibold"
                                                            data-confirm="Apakah Anda yakin ingin mengeluarkan peserta <?= esc($p['name']) ?> dari kelas ini?"
                                                            data-title="Keluarkan Peserta"
                                                            data-type="danger"
                                                            data-btn-text="Ya, Keluarkan">
                                                        <i class="fas fa-user-slash me-1"></i> Keluarkan
                                                    </button>
                                                </form>
                                            <?php elseif (in_array($enrSt, ['withdrawn', 'cancelled'], true)): ?>
                                                <form action="<?= route_to('workspace.trainer.participant.reactivate', (string) $classId, (string) $p['enrollment_id']) ?>" method="POST" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <button type="submit"
                                                            class="btn btn-sm btn-outline-success rounded-pill px-2 fw-semibold"
                                                            data-confirm="Aktifkan kembali peserta <?= esc($p['name']) ?> ke dalam kelas ini?"
                                                            data-title="Aktifkan Kembali Peserta"
                                                            data-type="success"
                                                            data-btn-text="Ya, Aktifkan">
                                                        <i class="fas fa-user-check me-1"></i> Aktifkan
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            <a href="<?= route_to('workspace.trainer.participant.detail', (string) $classId, (string) $p['enrollment_id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-2 fw-semibold">
                                                <i class="fas fa-eye me-1"></i> Rincian
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

    <?php elseif ($activeTab === 'assessment'): ?>
        <section class="wsp-panel">
            <div class="wsp-panel__head">
                <div>
                    <h2 class="wsp-panel__title">Ujian &amp; Kuis Pembelajaran</h2>
                    <span class="small text-muted">Kelola Pre-Test pembuka, Kuis evaluasi modul, dan Post-Test kelulusan</span>
                </div>
                <a href="<?= route_to('workspace.trainer.quiz.create', (string) $classId) ?>" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                    <i class="fas fa-plus me-1"></i> Tambah Ujian
                </a>
            </div>

            <?php if (empty($quizzes)): ?>
                <div class="wsp-empty-state border-0 shadow-none py-4">
                    <div class="mb-2" style="font-size: 42px; color: #0c5aa6;">
                        <iconify-icon icon="solar:clipboard-list-bold-duotone"></iconify-icon>
                    </div>
                    <h3 class="h6 fw-bold text-navy mb-1">Belum Ada Ujian Dibuat</h3>
                    <p class="text-muted small mb-3">Tambahkan Pre-Test, Quiz modul, atau Post-Test untuk menguji pemahaman peserta.</p>
                    <a href="<?= route_to('workspace.trainer.quiz.create', (string) $classId) ?>" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold">
                        Buat Ujian Baru
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Tipe Ujian</th>
                                <th>Judul Kuis</th>
                                <th>Batas</th>
                                <th>Soal</th>
                                <th>Percobaan</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($quizzes as $q): ?>
                                <tr>
                                    <td data-label="Tipe Ujian">
                                        <?php if (($q['type'] ?? '') === 'pre_test'): ?>
                                            <span class="badge bg-warning text-dark rounded-pill px-3 py-1 fw-semibold" style="font-size: 11px;">Pre-Test</span>
                                        <?php elseif (($q['type'] ?? '') === 'post_test'): ?>
                                            <span class="badge bg-danger rounded-pill px-3 py-1 fw-semibold" style="font-size: 11px;">Post-Test</span>
                                        <?php else: ?>
                                            <span class="badge bg-info text-dark rounded-pill px-3 py-1 fw-semibold" style="font-size: 11px;">Quiz Modul</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Judul Kuis">
                                        <strong class="text-navy small"><?= esc($q['title']) ?></strong>
                                    </td>
                                    <td data-label="Batas" class="small text-muted"><?= (int) ($q['attempt_limit'] ?? 1) ?> kali</td>
                                    <td data-label="Soal">
                                        <span class="badge bg-light text-navy border rounded-pill px-2 py-1" style="font-size: 11px;">
                                            <?= (int) ($q['question_count'] ?? 0) ?> Soal
                                        </span>
                                    </td>
                                    <td data-label="Percobaan" class="small text-muted"><?= (int) ($q['attempts_count'] ?? 0) ?> submission</td>
                                    <td data-label="Status">
                                        <span class="badge <?= ($q['status'] ?? '') === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2 py-1" style="font-size: 11px;">
                                            <?= esc(ucfirst($q['status'] ?? 'draft')) ?>
                                        </span>
                                    </td>
                                    <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                        <div class="wsp-action-row justify-content-end">
                                            <a href="<?= route_to('workspace.trainer.quiz.attempts', (string) $classId, (string) $q['id']) ?>" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-semibold">
                                                <i class="fas fa-users-cog me-1"></i> Hasil
                                            </a>
                                            <a href="<?= route_to('workspace.trainer.quiz.edit', (string) $classId, (string) $q['id']) ?>" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                                                <i class="fas fa-edit me-1"></i> Kelola Soal
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

    <?php elseif ($activeTab === 'assignment'): ?>
        <section class="wsp-panel">
            <div class="wsp-panel__head">
                <div>
                    <h2 class="wsp-panel__title">Manajemen Tugas &amp; Praktik</h2>
                    <span class="small text-muted">Buat penugasan studi kasus atau unggahan dokumen untuk direview instruktur</span>
                </div>
                <a href="<?= route_to('workspace.trainer.assignment.create', (string) $classId) ?>" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold">
                    <i class="fas fa-plus me-1"></i> Buat Tugas Baru
                </a>
            </div>

            <?php if (empty($assignments)): ?>
                <div class="wsp-empty-state border-0 shadow-none py-4">
                    <div class="mb-2" style="font-size: 42px; color: #0c5aa6;">
                        <iconify-icon icon="solar:document-add-bold-duotone"></iconify-icon>
                    </div>
                    <h3 class="h6 fw-bold text-navy mb-1">Belum Ada Tugas Dibuat</h3>
                    <p class="text-muted small mb-3">Tugas bersifat opsional dan dapat dibuat jika kelas membutuhkan evaluasi praktik.</p>
                    <a href="<?= route_to('workspace.trainer.assignment.create', (string) $classId) ?>" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold">
                        Buat Tugas Baru
                    </a>
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Judul Tugas</th>
                                <th>Materi Terkait</th>
                                <th>Deadline</th>
                                <th>Pengumpulan</th>
                                <th>Review</th>
                                <th>Status</th>
                                <th class="text-end">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($assignments as $asg): ?>
                                <tr>
                                    <td data-label="Tugas">
                                        <strong class="text-navy small d-block"><?= esc($asg['title']) ?></strong>
                                        <?php if (! empty($asg['guide']['guide_url'])): ?>
                                            <a href="<?= base_url($asg['guide']['guide_url']) ?>" target="_blank" class="badge bg-danger-subtle text-danger border border-danger-subtle text-decoration-none mt-1 d-inline-flex align-items-center gap-1" style="font-size: 11px;">
                                                <i class="fas fa-file-pdf"></i> Petunjuk PDF
                                            </a>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Materi" class="small text-muted"><?= esc($asg['lesson_title'] ?? 'Semua Modul') ?></td>
                                    <td data-label="Deadline" class="small text-muted">
                                        <?= esc(! empty($asg['due_at']) ? date('d M Y, H:i', strtotime($asg['due_at'])) : 'Tanpa batas') ?>
                                    </td>
                                    <td data-label="Pengumpulan">
                                        <span class="badge bg-light text-navy border rounded-pill px-2 py-1" style="font-size: 11px;">
                                            <?= (int) ($asg['total_submissions'] ?? 0) ?> submission
                                        </span>
                                    </td>
                                    <td data-label="Review">
                                        <?php if ((int) ($asg['pending_reviews'] ?? 0) > 0): ?>
                                            <span class="badge bg-warning text-dark rounded-pill px-2 py-1 fw-semibold" style="font-size: 11px;">
                                                <?= (int) $asg['pending_reviews'] ?> perlu review
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 11px;">
                                                Selesai direview
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge <?= ($asg['status'] ?? '') === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2 py-1" style="font-size: 11px;">
                                            <?= esc(ucfirst($asg['status'] ?? 'published')) ?>
                                        </span>
                                    </td>
                                    <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                        <div class="wsp-action-row justify-content-end">
                                            <a href="<?= route_to('workspace.trainer.assignment.submissions', (string) $classId, (string) $asg['id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                                <i class="fas fa-eye me-1"></i> Submissions
                                            </a>
                                            <a href="<?= route_to('workspace.trainer.assignment.edit', (string) $classId, (string) $asg['id']) ?>" class="btn btn-sm btn-light border rounded-pill px-2" title="Ubah">
                                                <i class="fas fa-edit"></i>
                                            </a>
                                            <form action="<?= route_to('workspace.trainer.assignment.delete', (string) $classId, (string) $asg['id']) ?>" method="POST" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit"
                                                        class="btn btn-sm btn-light border text-danger rounded-pill px-2"
                                                        title="Hapus"
                                                        data-confirm="Hapus penugasan mandiri «<?= esc($asg['title'] ?? 'Penugasan') ?>» beserta data pengumpulannya?"
                                                        data-title="Hapus Penugasan Mandiri"
                                                        data-type="danger"
                                                        data-btn-text="Ya, Hapus">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

    <?php elseif ($activeTab === 'progres'): ?>
        <div class="wsp-kpi-grid">
            <div class="wsp-kpi-card">
                <div class="wsp-kpi-card__icon wsp-kpi-card__icon--blue"><iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon></div>
                <div class="wsp-kpi-card__body">
                    <span class="wsp-kpi-card__label">Total Peserta</span>
                    <strong class="wsp-kpi-card__value"><?= (int) ($stats['participantCount'] ?? 0) ?></strong>
                </div>
            </div>
            <div class="wsp-kpi-card">
                <div class="wsp-kpi-card__icon wsp-kpi-card__icon--violet"><iconify-icon icon="solar:play-circle-bold-duotone"></iconify-icon></div>
                <div class="wsp-kpi-card__body">
                    <span class="wsp-kpi-card__label">Aktif Belajar</span>
                    <strong class="wsp-kpi-card__value"><?= (int) ($stats['activeParticipantCount'] ?? 0) ?></strong>
                </div>
            </div>
            <div class="wsp-kpi-card">
                <div class="wsp-kpi-card__icon wsp-kpi-card__icon--green"><iconify-icon icon="solar:verified-check-bold-duotone"></iconify-icon></div>
                <div class="wsp-kpi-card__body">
                    <span class="wsp-kpi-card__label">Lulus / Selesai</span>
                    <strong class="wsp-kpi-card__value"><?= (int) ($stats['completedCount'] ?? 0) ?></strong>
                </div>
            </div>
            <div class="wsp-kpi-card">
                <div class="wsp-kpi-card__icon wsp-kpi-card__icon--amber"><iconify-icon icon="solar:chart-2-bold-duotone"></iconify-icon></div>
                <div class="wsp-kpi-card__body">
                    <span class="wsp-kpi-card__label">Completion Rate</span>
                    <strong class="wsp-kpi-card__value"><?= esc($stats['completionRate'] ?? 0.0) ?>%</strong>
                </div>
            </div>
        </div>

        <section class="wsp-panel">
            <div class="wsp-panel__head">
                <h2 class="wsp-panel__title">Progres Penyelesaian Materi Peserta</h2>
                <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($participants) ?> Peserta</span>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 ws-mob-card-table">
                    <thead class="table-light small text-muted">
                        <tr>
                            <th>Peserta</th>
                            <th>Status</th>
                            <th>Materi Selesai</th>
                            <th style="width: 220px;">Progres Pembelajaran</th>
                            <th>Nilai Akhir</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($participants)): ?>
                            <tr>
                                <td colspan="6" class="text-center py-4 text-muted small">Belum ada peserta di kelas ini.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($participants as $p): ?>
                                <?php $pct = (float) ($p['progress_percent'] ?? 0.0); ?>
                                <tr>
                                    <td data-label="Peserta">
                                        <button type="button" class="ws-user-trigger d-block text-start" data-ws-user-id="<?= (int) ($p['user_id'] ?? 0) ?>" title="Lihat Detail Profil">
                                            <?= esc($p['name']) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                        </button>
                                        <span class="text-muted" style="font-size: 11.5px;"><?= esc($p['email']) ?></span>
                                    </td>
                                    <td data-label="Status">
                                        <span class="badge <?= ($p['enrollment_status'] ?? '') === 'active' ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' ?> rounded-pill px-2 py-1" style="font-size: 11px;">
                                            <?= esc(ucfirst($p['enrollment_status'] ?? '')) ?>
                                        </span>
                                    </td>
                                    <td data-label="Materi" class="small text-muted">
                                        <?= (int) ($p['completed_lessons'] ?? 0) ?> / <?= (int) ($p['total_lessons'] ?? 0) ?> materi
                                    </td>
                                    <td data-label="Progres">
                                        <div class="d-flex justify-content-between small text-muted mb-1" style="font-size: 11.5px;">
                                            <span>Penyelesaian</span>
                                            <strong class="text-navy"><?= number_format($pct, 1) ?>%</strong>
                                        </div>
                                        <div class="progress rounded-pill" style="height: 6px;">
                                            <div class="progress-bar bg-success rounded-pill" style="width: <?= min(100, max(0, $pct)) ?>%"></div>
                                        </div>
                                    </td>
                                    <td data-label="Nilai Akhir">
                                        <?php if (! empty($p['passed_at']) || ! empty($p['final_score'])): ?>
                                            <strong class="text-success"><?= esc($p['final_score'] ?? '100.00') ?></strong>
                                        <?php else: ?>
                                            <span class="text-muted small">&ndash;</span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Aksi" class="text-end ws-mob-cell-actions">
                                        <a href="<?= route_to('workspace.trainer.participant.detail', (string) $classId, (string) $p['enrollment_id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                                            Lihat Detail
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

    <?php elseif ($activeTab === 'gradebook'): ?>
        <?php
        $gb               = $gradebook ?? [];
        $gbRows           = $gb['rows'] ?? [];
        $gbStats          = $gb['stats'] ?? [];
        $formativeQuizzes = $gb['formativeQuizzes'] ?? [];
        $assignmentsList  = $gb['assignments'] ?? [];
        $passingGrade     = (float) ($gbStats['passing_grade'] ?? 70.0);
        ?>
        <div class="wsp-kpi-grid">
            <div class="wsp-kpi-card">
                <div class="wsp-kpi-card__icon wsp-kpi-card__icon--blue"><iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon></div>
                <div class="wsp-kpi-card__body">
                    <span class="wsp-kpi-card__label">Peserta Dinilai</span>
                    <strong class="wsp-kpi-card__value"><?= (int) ($gbStats['total'] ?? 0) ?></strong>
                </div>
            </div>
            <div class="wsp-kpi-card">
                <div class="wsp-kpi-card__icon wsp-kpi-card__icon--green"><iconify-icon icon="solar:cup-star-bold-duotone"></iconify-icon></div>
                <div class="wsp-kpi-card__body">
                    <span class="wsp-kpi-card__label">Kelulusan (&ge; <?= $passingGrade ?>)</span>
                    <strong class="wsp-kpi-card__value"><?= (float) ($gbStats['pass_rate'] ?? 0) ?>%</strong>
                    <span class="wsp-kpi-card__sub"><?= (int) ($gbStats['passed_count'] ?? 0) ?> Lulus</span>
                </div>
            </div>
            <div class="wsp-kpi-card">
                <div class="wsp-kpi-card__icon wsp-kpi-card__icon--violet"><iconify-icon icon="solar:chart-bold-duotone"></iconify-icon></div>
                <div class="wsp-kpi-card__body">
                    <span class="wsp-kpi-card__label">Rata-rata Kelas</span>
                    <strong class="wsp-kpi-card__value"><?= number_format((float) ($gbStats['avg'] ?? 0), 1) ?></strong>
                </div>
            </div>
            <div class="wsp-kpi-card">
                <div class="wsp-kpi-card__icon wsp-kpi-card__icon--amber"><iconify-icon icon="solar:medal-star-bold-duotone"></iconify-icon></div>
                <div class="wsp-kpi-card__body">
                    <span class="wsp-kpi-card__label">Nilai Tertinggi</span>
                    <strong class="wsp-kpi-card__value"><?= number_format((float) ($gbStats['max'] ?? 0), 1) ?></strong>
                </div>
            </div>
        </div>

        <section class="wsp-panel">
            <div class="wsp-panel__head">
                <div>
                    <h2 class="wsp-panel__title">Matriks Rekapitulasi Nilai</h2>
                    <span class="small text-muted">Kompilasi Pre-Test, Quiz, Tugas, Post-Test, hingga predikat akhir</span>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?= count($gbRows) ?> Peserta</span>
                    <a href="<?= route_to('workspace.trainer.class.gradebook.export', (string) $classId) ?>" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold">
                        <i class="fas fa-file-csv me-1"></i> Export CSV Resmi
                    </a>
                </div>
            </div>

            <?php if (empty($gbRows)): ?>
                <div class="wsp-empty-state border-0 shadow-none py-4">
                    <div class="mb-2" style="font-size: 42px; color: #64748b;">
                        <iconify-icon icon="solar:ranking-bold-duotone"></iconify-icon>
                    </div>
                    <h3 class="h6 fw-bold text-navy mb-1">Belum Ada Peserta Terdaftar</h3>
                    <p class="text-muted small mb-0">Peserta aktif akan otomatis tercatat pada lembar buku nilai kelas ini.</p>
                </div>
            <?php else: ?>
                <div class="table-responsive border rounded-3">
                    <table class="table table-hover align-middle mb-0 ws-table-keep" id="wsGradebookTable" style="font-size: 0.82rem;">
                        <thead class="table-light text-navy text-nowrap">
                            <tr>
                                <th class="text-center" style="width: 40px;">#</th>
                                <th style="min-width: 180px;">Peserta</th>
                                <th style="min-width: 100px;">Progres</th>
                                <th class="text-center" style="min-width: 75px;">Pre-Test</th>
                                <?php foreach ($formativeQuizzes as $idx => $fq): ?>
                                    <th class="text-center" style="min-width: 65px;" title="<?= esc($fq['title'] ?? 'Kuis') ?>">Q<?= $idx + 1 ?></th>
                                <?php endforeach; ?>
                                <?php foreach ($assignmentsList as $idx => $asg): ?>
                                    <th class="text-center" style="min-width: 65px;" title="<?= esc($asg['title'] ?? 'Tugas') ?>">T<?= $idx + 1 ?></th>
                                <?php endforeach; ?>
                                <th class="text-center" style="min-width: 75px;">Post-Test</th>
                                <th class="text-center" style="min-width: 80px;">Akhir</th>
                                <th class="text-center" style="min-width: 60px;">Grade</th>
                                <th class="text-center" style="min-width: 105px;">Status</th>
                                <th class="text-end" style="min-width: 120px;">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($gbRows as $idx => $r): ?>
                                <?php
                                $finalSc       = (float) $r['final_score'];
                                $isPassed      = (bool) $r['is_passed'];
                                $rowStatusAttr = $isPassed ? 'passed' : 'failed';
                                $searchText    = strtolower(($r['name'] ?? '') . ' ' . ($r['email'] ?? '') . ' ' . ($r['username'] ?? ''));
                                ?>
                                <tr class="ws-gb-row" data-search="<?= esc($searchText) ?>" data-status="<?= $rowStatusAttr ?>">
                                    <td class="text-center text-muted"><?= $idx + 1 ?></td>
                                    <td>
                                        <button type="button" class="ws-user-trigger d-block text-start text-truncate" style="max-width: 175px;" data-ws-user-id="<?= (int) ($r['user_id'] ?? 0) ?>" title="Lihat Detail Profil">
                                            <?= esc($r['name']) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                        </button>
                                        <small class="text-muted d-block text-truncate" style="max-width: 175px; font-size: 11px;"><?= esc($r['email']) ?></small>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="progress flex-grow-1 rounded-pill" style="height: 5px;">
                                                <div class="progress-bar <?= ($r['progress_percent'] ?? 0) >= 100 ? 'bg-success' : 'bg-primary' ?> rounded-pill" style="width: <?= (float) ($r['progress_percent'] ?? 0) ?>%"></div>
                                            </div>
                                            <span class="small fw-semibold text-muted" style="font-size: 11px;"><?= (float) ($r['progress_percent'] ?? 0) ?>%</span>
                                        </div>
                                    </td>
                                    <td class="text-center">
                                        <?= $r['pre_score'] !== null ? '<span class="badge bg-light text-navy border px-2 py-1">' . number_format((float) $r['pre_score'], 1) . '</span>' : '<span class="text-muted">&ndash;</span>' ?>
                                    </td>
                                    <?php foreach ($formativeQuizzes as $fq): ?>
                                        <?php $sc = $r['quiz_details'][(int) $fq['id']] ?? null; ?>
                                        <td class="text-center">
                                            <?php if ($sc !== null): ?>
                                                <span class="badge <?= $sc >= $passingGrade ? 'bg-success-subtle text-success' : 'bg-light text-navy border' ?> px-2 py-1">
                                                    <?= number_format((float) $sc, 1) ?>
                                                </span>
                                            <?php else: ?>
                                                <span class="text-muted">&ndash;</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <?php foreach ($assignmentsList as $asg): ?>
                                        <?php $sub = $r['asg_details'][(int) $asg['id']] ?? null; ?>
                                        <td class="text-center">
                                            <?php if ($sub !== null && $sub['score'] !== null): ?>
                                                <span class="badge <?= $sub['score'] >= $passingGrade ? 'bg-success-subtle text-success' : 'bg-light text-navy border' ?> px-2 py-1">
                                                    <?= number_format((float) $sub['score'], 1) ?>
                                                </span>
                                            <?php elseif ($sub !== null): ?>
                                                <span class="badge bg-warning-subtle text-warning px-2 py-1">Review</span>
                                            <?php else: ?>
                                                <span class="text-muted">&ndash;</span>
                                            <?php endif; ?>
                                        </td>
                                    <?php endforeach; ?>
                                    <td class="text-center">
                                        <?php if ($r['post_score'] !== null): ?>
                                            <span class="badge <?= $r['post_score'] >= $passingGrade ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-danger-subtle text-danger' ?> px-2 py-1 fw-bold">
                                                <?= number_format((float) $r['post_score'], 1) ?>
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">&ndash;</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <strong class="<?= $isPassed ? 'text-success' : 'text-danger' ?>"><?= number_format($finalSc, 1) ?></strong>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-navy text-white rounded-pill px-2 py-1" title="<?= esc($r['predicate']) ?>">
                                            <?= esc($r['grade_letter']) ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge <?= $isPassed ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-warning-subtle text-warning border border-warning-subtle' ?> rounded-pill px-2 py-1">
                                            <?= $isPassed ? 'Lulus' : 'Belum Lulus' ?>
                                        </span>
                                    </td>
                                    <td class="text-end text-nowrap">
                                        <a href="<?= route_to('workspace.participant.transcript', (string) $classId, (string) $r['enrollment_id']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-1" title="Transkrip Resmi">
                                            <i class="fas fa-file-alt"></i>
                                        </a>
                                        <a href="<?= route_to('workspace.trainer.participant.detail', (string) $classId, (string) $r['enrollment_id']) ?>" class="btn btn-sm btn-light text-navy border rounded-pill px-2 py-1 ms-1" title="Detail">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
</div>
