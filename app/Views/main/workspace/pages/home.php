<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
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
        'offline', 'tatap_muka' => [
            'label' => 'Tatap Muka',
            'class' => 'bg-success-subtle text-success border border-success-subtle',
            'icon'  => 'fas fa-chalkboard-teacher',
        ],
        'hybrid' => [
            'label' => 'Hybrid',
            'class' => 'bg-purple-subtle text-purple border border-purple-subtle',
            'icon'  => 'fas fa-shuffle',
        ],
        default => [
            'label' => 'Online LMS',
            'class' => 'bg-primary-subtle text-primary border border-primary-subtle',
            'icon'  => 'fas fa-laptop',
        ],
    };
};

$kpiThemes = [
    ['ico' => 'solar:square-academic-cap-bold-duotone', 'tone' => ''],
    ['ico' => 'solar:clipboard-check-bold-duotone',     'tone' => 'is-amber'],
    ['ico' => 'solar:calendar-mark-bold-duotone',       'tone' => 'is-sky'],
    ['ico' => 'solar:medal-ribbon-star-bold-duotone',   'tone' => 'is-emerald'],
];
?>
<div class="participant-workspace-home">

    <!-- 1. HERO LEARNING HUB & QUICK RESUME SPOTLIGHT -->
    <section class="wsh-hero wsh-hero--participant">
        <div class="wsh-hero__grid">
            <div>
                <h1 class="wsh-hero__title">Halo, <?= esc($userName ?? 'Peserta') ?>!</h1>
                <p class="wsh-hero__desc">
                    Pantau kemajuan modul kelas PBJ, selesaikan tugas dan ujian kompetensi tepat waktu, catat kehadiran agenda, dan unduh sertifikat kelulusan resmi Anda di satu tempat.
                </p>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <a href="<?= route_to('workspace.regulations') ?>" class="btn btn-sm btn-outline-light rounded-pill px-3 fw-semibold d-inline-flex align-items-center" style="min-height: 36px;">
                        <iconify-icon icon="solar:scale-bold-duotone" class="me-1"></iconify-icon>Portal Regulasi PBJ (DIREL)
                    </a>
                    <a href="<?= route_to('workspace.bookmarks.regulations') ?>" class="btn btn-sm btn-outline-light rounded-pill px-3 fw-semibold d-inline-flex align-items-center" style="min-height: 36px;">
                        <iconify-icon icon="solar:bookmark-bold-duotone" class="me-1"></iconify-icon>Bookmark Regulasi
                    </a>
                </div>
            </div>

            <div>
                <?php if (! empty($resumeClass)): ?>
                    <?php $mInfo = $methodBadge($resumeClass['learning_method'] ?? 'online'); ?>
                    <div class="wsh-spotlight">
                        <div class="wsh-spotlight__top">
                            <span class="wsh-spotlight__eyebrow">
                                <iconify-icon icon="solar:play-circle-bold"></iconify-icon>
                                <span>Lanjutkan Belajar</span>
                            </span>
                            <span class="badge bg-success text-white rounded-pill px-2 py-0.5" style="font-size: 11px;">
                                <?= (int) ($resumeClass['progress_percent'] ?? 0) ?>% Tuntas
                            </span>
                        </div>
                        <h3 class="wsh-spotlight__title">
                            <?= esc($resumeClass['course_title'] ?? $resumeClass['class_name'] ?? 'Kelas Pembelajaran') ?>
                        </h3>
                        <p class="wsh-spotlight__sub">
                            <?= esc($resumeClass['class_name'] ?? '') ?> &middot; <?= esc($mInfo['label']) ?>
                        </p>
                        <div class="progress rounded-pill mb-3" style="height: 6px; background: rgba(255, 255, 255, 0.2);">
                            <div class="progress-bar bg-warning rounded-pill" role="progressbar" style="width: <?= (int) ($resumeClass['progress_percent'] ?? 0) ?>%"></div>
                        </div>
                        <a href="<?= route_to('workspace.participant.study', $resumeClass['class_id']) ?>" class="wsh-spotlight__cta">
                            <span>Buka Ruang Belajar</span>
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="wsh-spotlight text-center">
                        <iconify-icon icon="solar:compass-bold-duotone" style="font-size: 32px; color: #fbbf24;"></iconify-icon>
                        <h3 class="wsh-spotlight__title mt-1">Mulai Perjalanan Belajar</h3>
                        <p class="wsh-spotlight__sub">Pilih kelas pelatihan pengadaan barang &amp; jasa sesuai kebutuhan Anda.</p>
                        <a href="<?= site_url('arena-belajar/kelas') ?>" class="wsh-spotlight__cta">
                            <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                            <span>Jelajahi Katalog Kelas</span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php
    $authHome      = new \App\Services\Identity\AuthorizationService();
    $homeRoles     = $authHome->normalizeRoles();
    $studioTiles   = [];
    if (! $authHome->isFullAdmin($homeRoles)) {
        $tileMeta = [
            'regulations' => ['title' => 'Kelola Regulasi PBJ',   'sub' => 'DIREL PBJ: Dokumen, Kategori & Relasi', 'icon' => 'solar:scale-bold-duotone',         'tone' => 'is-navy'],
            'learning'    => ['title' => 'Kelola Arena Belajar',  'sub' => 'Program, Course, Kelas & Kurikulum',   'icon' => 'solar:diploma-bold-duotone',       'tone' => 'is-sky'],
            'news'        => ['title' => 'Kelola Berita PBJ',     'sub' => 'Artikel, Headline & Kategori Warta',   'icon' => 'solar:document-text-bold-duotone', 'tone' => 'is-gold'],
            'events'      => ['title' => 'Kelola Event PBJ',      'sub' => 'Agenda, Rundown, Presensi & Peserta',  'icon' => 'solar:calendar-mark-bold-duotone', 'tone' => 'is-sky'],
            'knowledge'   => ['title' => 'Kelola Bunga Rampai',   'sub' => 'Artikel, Kasus, FAQ, Template & Media','icon' => 'solar:book-2-bold-duotone',        'tone' => 'is-emerald'],
        ];
        foreach (\App\Services\Identity\AuthorizationService::WORKSPACE_MODULES as $mKey => $mInfo) {
            if ($authHome->canAccessWorkspaceModule($mKey, $homeRoles)) {
                $t = $tileMeta[$mKey] ?? null;
                if ($t) {
                    $studioTiles[] = $t + ['url' => route_to($mInfo['route'])];
                }
            }
        }
    }
    try {
        if (\App\Services\Workspace\MonitoringRupAccessHelper::canAccess((int) (session()->get('user_id') ?: 0), $homeRoles)) {
            array_unshift($studioTiles, [
                'title' => 'Monitoring RUP',
                'sub'   => 'In-App Browser Terisolasi PNS Biro PBJ Provinsi Lampung',
                'icon'  => 'solar:monitor-smartphone-bold-duotone',
                'tone'  => 'is-navy',
                'url'   => route_to('workspace.monitoring-rup.index'),
            ]);
        }
    } catch (\Throwable) {
    }
    ?>
    <?php if (! empty($studioTiles)): ?>
        <div class="wsh-panel mb-4">
            <div class="wsh-panel__head">
                <div>
                    <h2 class="wsh-panel__title">
                        <iconify-icon icon="solar:shield-user-bold-duotone" style="color: #0c5aa6;"></iconify-icon>
                        <span>Studio Admin Modul Anda</span>
                    </h2>
                    <span class="wsh-panel__sub">Jalur akses cepat pengelolaan konten sesuai peran admin partikel yang aktif</span>
                </div>
            </div>
            <div class="wsh-actions-grid">
                <?php foreach ($studioTiles as $st): ?>
                    <a href="<?= esc($st['url'], 'attr') ?>" class="wsh-action-tile">
                        <span class="wsh-action-tile__ico <?= esc($st['tone'], 'attr') ?>"><iconify-icon icon="<?= esc($st['icon'], 'attr') ?>"></iconify-icon></span>
                        <div>
                            <span class="wsh-action-tile__title"><?= esc($st['title']) ?></span>
                            <span class="wsh-action-tile__sub"><?= esc($st['sub']) ?></span>
                        </div>
                        <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- 2. 4 SLIM KPI MICRO-BLOCKS -->
    <?php if (! empty($kpiCards)): ?>
        <div class="wsh-kpi-grid">
            <?php foreach (array_values($kpiCards) as $kIdx => $stat):
                $kTheme = $kpiThemes[$kIdx % count($kpiThemes)];
            ?>
                <div class="wsh-kpi-card">
                    <div class="wsh-kpi-card__ico <?= esc($kTheme['tone']) ?>">
                        <iconify-icon icon="<?= esc($kTheme['ico']) ?>"></iconify-icon>
                    </div>
                    <div class="wsh-kpi-card__meta">
                        <span class="wsh-kpi-card__label"><?= esc($stat['title']) ?></span>
                        <div class="wsh-kpi-card__val"><?= esc($stat['value']) ?></div>
                        <span class="wsh-kpi-card__sub"><?= esc($stat['meta'] ?? '') ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- 3. PEMBELAJARAN SEDANG BERJALAN -->
    <div class="wsh-panel mb-4">
        <div class="wsh-panel__head">
            <div>
                <h2 class="wsh-panel__title">
                    <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                    <span>Pembelajaran Sedang Berjalan</span>
                </h2>
                <span class="wsh-panel__sub">Kelas yang Anda ikuti dan progres penyelesaian materinya</span>
            </div>
            <a href="<?= route_to('workspace.participant.classes') ?>" class="wsh-panel__link">
                <span>Semua Kelas (<?= count($recentClasses) ?>)</span>
                <iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon>
            </a>
        </div>

        <?php if (! empty($recentClasses)): ?>
            <div class="row g-3 ws-paginated-container wsh-swipe-row" data-page-size="4">
                <?php foreach ($recentClasses as $cl): ?>
                    <?php $mInfo = $methodBadge($cl['learning_method'] ?? 'online'); ?>
                    <div class="col-md-6 col-lg-3 ws-paginated-item">
                        <div class="wsh-class-card">
                            <div class="wsh-class-card__media">
                                <img src="<?= $fmtCover($cl) ?>" alt="<?= esc($cl['course_title'] ?? 'Cover') ?>" onerror="this.onerror=null;this.src='<?= base_url('assets/main/images/resources/course-details-img-1.jpg') ?>';">
                                <span class="badge bg-dark bg-opacity-75 text-white fw-bold rounded-pill position-absolute top-0 start-0 m-2" style="font-size: 10.5px;">
                                    <?= esc($cl['class_code'] ?? 'PBJ') ?>
                                </span>
                                <span class="badge bg-white text-dark rounded-pill position-absolute top-0 end-0 m-2 fw-semibold shadow-sm" style="font-size: 10.5px;">
                                    <i class="<?= $mInfo['icon'] ?> me-1 text-primary"></i> <?= $mInfo['label'] ?>
                                </span>
                            </div>
                            <div class="wsh-class-card__body">
                                <h3 class="wsh-class-card__title"><?= esc($cl['course_title'] ?? $cl['class_name'] ?? 'Kelas Pembelajaran') ?></h3>
                                <p class="small text-muted mb-2 text-truncate"><?= esc($cl['class_name'] ?? '') ?></p>

                                <div class="d-flex flex-wrap gap-2 text-muted small mb-3" style="font-size: 11.5px;">
                                    <span><i class="fas fa-layer-group me-1 text-primary"></i><?= (int) ($cl['module_count'] ?? 0) ?> Modul</span>
                                    <span>&middot;</span>
                                    <span><i class="fas fa-check-circle me-1 text-success"></i>KKM <?= (int) ($cl['passing_grade'] ?? 70) ?>%</span>
                                </div>

                                <div class="mt-auto">
                                    <div class="d-flex justify-content-between align-items-center mb-1">
                                        <span class="text-muted" style="font-size: 11px;">Progres Belajar</span>
                                        <span class="badge <?= ($cl['enrollment_status'] ?? '') === 'completed' ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' ?> rounded-pill" style="font-size: 10.5px;">
                                            <?= (int) ($cl['progress_percent'] ?? 0) ?>%
                                        </span>
                                    </div>
                                    <div class="progress rounded-pill mb-3" style="height: 6px; background: #eef2f7;">
                                        <div class="progress-bar bg-warning rounded-pill" role="progressbar" style="width: <?= (int) ($cl['progress_percent'] ?? 0) ?>%"></div>
                                    </div>
                                    <div class="d-flex gap-2">
                                        <a href="<?= route_to('workspace.participant.study', $cl['class_id']) ?>" class="btn btn-primary btn-sm flex-grow-1 rounded-pill fw-semibold">
                                            Lanjut Belajar <i class="fas fa-arrow-right ms-1"></i>
                                        </a>
                                        <a href="<?= route_to('workspace.participant.class.detail', $cl['class_id']) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-2" title="Detail Silabus">
                                            <i class="fas fa-info-circle"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="wsh-empty">
                <iconify-icon icon="solar:graduation-cap-bold-duotone"></iconify-icon>
                <p class="mb-2 fw-semibold text-navy small">Belum ada kelas pembelajaran aktif saat ini.</p>
                <a href="<?= site_url('arena-belajar/kelas') ?>" class="btn btn-sm btn-primary rounded-pill px-4 fw-semibold">
                    <i class="fas fa-search me-1"></i> Jelajahi Kelas Pembelajaran
                </a>
            </div>
        <?php endif; ?>
    </div>

    <!-- 4. KALENDER PEMBELAJARAN & AGENDA PBJ INTERAKTIF -->
    <div class="wsh-panel mb-4">
        <div class="wsh-panel__head">
            <div>
                <h2 class="wsh-panel__title">
                    <iconify-icon icon="solar:calendar-bold-duotone"></iconify-icon>
                    <span>Kalender Pembelajaran &amp; Agenda PBJ</span>
                </h2>
                <span class="wsh-panel__sub">Tenggat kelas, batas tugas &amp; kuis, serta jadwal event workshop Anda</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 py-1" id="wsCalTodayBtn">
                    <i class="fas fa-calendar-day me-1"></i> Hari Ini
                </button>
                <div class="btn-group" role="group">
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-start-pill px-2 py-1" id="wsCalPrevBtn" title="Bulan Sebelumnya">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <span class="btn btn-light btn-sm px-3 py-1 fw-bold text-navy border-top border-bottom" id="wsCalMonthYearLabel" style="min-width: 145px; pointer-events: none;">
                        Oktober 2026
                    </span>
                    <button type="button" class="btn btn-outline-secondary btn-sm rounded-end-pill px-2 py-1" id="wsCalNextBtn" title="Bulan Berikutnya">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="ws-calendar-grid mb-1">
                    <div class="ws-calendar-day-header text-danger">Min</div>
                    <div class="ws-calendar-day-header">Sen</div>
                    <div class="ws-calendar-day-header">Sel</div>
                    <div class="ws-calendar-day-header">Rab</div>
                    <div class="ws-calendar-day-header">Kam</div>
                    <div class="ws-calendar-day-header">Jum</div>
                    <div class="ws-calendar-day-header text-primary">Sab</div>
                </div>
                <div class="ws-calendar-grid" id="wsCalCellsContainer"></div>
                <div class="d-flex flex-wrap align-items-center gap-2 mt-3 pt-2 border-top">
                    <span class="small text-muted fw-semibold me-1">Keterangan:</span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1 small">
                        <span class="ws-cal-dot dot-class me-1"></span> Batas Kelas
                    </span>
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1 small">
                        <span class="ws-cal-dot dot-task me-1"></span> Batas Tugas
                    </span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1 small">
                        <span class="ws-cal-dot dot-event me-1"></span> Event &amp; Pelatihan
                    </span>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="ws-cal-side-agenda d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                        <div>
                            <span class="text-uppercase text-muted fw-bold" style="font-size: 0.7rem; letter-spacing: 0.5px;">Agenda Tanggal</span>
                            <h3 class="h6 fw-bold text-navy mb-0" id="wsCalSelectedDateLabel">-</h3>
                        </div>
                        <span class="badge bg-navy text-white rounded-pill px-2 py-1" id="wsCalAgendaCountBadge">0 Agenda</span>
                    </div>
                    <div class="flex-grow-1 overflow-auto" id="wsCalAgendaItemsList" style="max-height: 320px;"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- 5. 2 KOLOM: TUGAS & ASSESSMENT vs EVENT & AGENDA -->
    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="wsh-panel h-100">
                <div class="wsh-panel__head">
                    <div>
                        <h2 class="wsh-panel__title">
                            <iconify-icon icon="solar:clipboard-list-bold-duotone" style="color: #d97706;"></iconify-icon>
                            <span>Tugas &amp; Assessment</span>
                        </h2>
                        <span class="wsh-panel__sub">Aktivitas evaluasi dan ujian pembelajaran</span>
                    </div>
                    <div class="d-flex gap-1">
                        <a href="<?= route_to('workspace.participant.all-assignments') ?>" class="wsh-panel__link">Tugas</a>
                        <a href="<?= route_to('workspace.participant.all-assessments') ?>" class="wsh-panel__link">Assessment</a>
                    </div>
                </div>

                <?php if (! empty($recentTasks)): ?>
                    <div class="mb-3">
                        <span class="text-muted small fw-bold text-uppercase d-block mb-2" style="font-size: 0.7rem;">Tugas Pembelajaran</span>
                        <div class="ws-paginated-container" data-page-size="4">
                            <?php foreach ($recentTasks as $task): ?>
                                <div class="wsh-feed-row flex-column align-items-stretch ws-paginated-item">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="min-w-0">
                                            <strong class="small text-navy d-block text-truncate"><?= esc($task['title']) ?></strong>
                                            <small class="text-muted d-block" style="font-size: 11.5px;"><?= esc($task['class_name']) ?></small>
                                        </div>
                                        <?php if (($task['submission_status'] ?? '') === 'graded'): ?>
                                            <span class="badge bg-success-subtle text-success rounded-pill flex-shrink-0">Nilai: <?= (int) ($task['submission_score'] ?? 0) ?></span>
                                        <?php elseif (($task['submission_status'] ?? '') === 'submitted' || ($task['submission_status'] ?? '') === 'in_review'): ?>
                                            <span class="badge bg-info-subtle text-info rounded-pill flex-shrink-0">Dalam Review</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill flex-shrink-0">Belum Dikirim</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                        <small class="text-danger" style="font-size: 11px;">
                                            <i class="far fa-clock me-1"></i> <?= esc(! empty($task['due_at']) ? date('d/m/Y H:i', strtotime($task['due_at'])) : 'Tanpa tenggat') ?>
                                        </small>
                                        <a href="<?= route_to('workspace.participant.assignments', $task['class_id']) ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-0.5" style="font-size: 11.5px;">
                                            <?= ($task['submission_status'] ?? '') === 'graded' ? 'Lihat Nilai' : 'Kerjakan' ?>
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (! empty($recentQuizzes)): ?>
                    <div>
                        <span class="text-muted small fw-bold text-uppercase d-block mb-2" style="font-size: 0.7rem;">Ujian &amp; Kuis Modul</span>
                        <div class="ws-paginated-container" data-page-size="4">
                            <?php foreach ($recentQuizzes as $qz): ?>
                                <div class="wsh-feed-row flex-column align-items-stretch ws-paginated-item">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <div class="min-w-0">
                                            <strong class="small text-navy d-block text-truncate"><?= esc($qz['title']) ?></strong>
                                            <small class="text-muted d-block" style="font-size: 11.5px;"><?= esc($qz['class_name']) ?></small>
                                        </div>
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill flex-shrink-0"><?= esc(strtoupper($qz['type'] ?? 'QUIZ')) ?></span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center mt-1">
                                        <small class="text-muted" style="font-size: 11px;">
                                            KKM <?= (int) ($qz['passing_grade'] ?? 70) ?>%
                                            <?php if (isset($qz['highest_score']) && $qz['highest_score'] !== null): ?>
                                                &middot; <strong class="text-success">Skor: <?= (int) $qz['highest_score'] ?></strong>
                                            <?php endif; ?>
                                        </small>
                                        <a href="<?= route_to('workspace.participant.quiz', $qz['class_id']) ?>" class="btn btn-sm btn-outline-success rounded-pill px-3 py-0.5" style="font-size: 11.5px;">
                                            Ikuti Ujian
                                        </a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($recentTasks) && empty($recentQuizzes)): ?>
                    <div class="wsh-empty">
                        <iconify-icon icon="solar:check-circle-bold-duotone" style="color: #10b981;"></iconify-icon>
                        <p class="mb-0 small fw-semibold text-navy">Semua tugas dan kuis saat ini sudah tuntas!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="wsh-panel h-100">
                <div class="wsh-panel__head">
                    <div>
                        <h2 class="wsh-panel__title">
                            <iconify-icon icon="solar:calendar-check-bold-duotone" style="color: #0284c7;"></iconify-icon>
                            <span>Event &amp; Agenda Terdaftar</span>
                        </h2>
                        <span class="wsh-panel__sub">Kegiatan pelatihan &amp; seminar yang Anda ikuti</span>
                    </div>
                    <div class="d-flex gap-1">
                        <a href="<?= route_to('workspace.participant.events') ?>" class="wsh-panel__link">Semua Event</a>
                        <a href="<?= route_to('workspace.participant.attendance') ?>" class="wsh-panel__link">Presensi</a>
                    </div>
                </div>

                <?php if (! empty($myEvents)): ?>
                    <div class="ws-paginated-container" data-page-size="4">
                        <?php foreach ($myEvents as $ev): ?>
                            <div class="wsh-feed-row align-items-start gap-3 ws-paginated-item">
                                <div class="ws-event-date-box">
                                    <span class="fs-5"><?= esc(date('d', strtotime($ev['start_at'] ?? 'now'))) ?></span>
                                    <small><?= esc(date('M', strtotime($ev['start_at'] ?? 'now'))) ?></small>
                                </div>
                                <div class="flex-grow-1 min-w-0">
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                        <strong class="small text-navy text-truncate"><?= esc($ev['event_title'] ?? 'Event BegawiPengadaan') ?></strong>
                                        <span class="badge <?= ($ev['attendance_status'] ?? '') === 'present' ? 'bg-success-subtle text-success' : 'bg-primary-subtle text-primary' ?> rounded-pill flex-shrink-0">
                                            <?= ($ev['attendance_status'] ?? '') === 'present' ? 'Hadir' : 'Terdaftar' ?>
                                        </span>
                                    </div>
                                    <div class="d-flex flex-wrap gap-2 text-muted small mb-1" style="font-size: 11.5px;">
                                        <span><i class="fas fa-map-marker-alt me-1 text-danger"></i><?= esc($ev['delivery_mode'] ?? $ev['location'] ?? 'Online') ?></span>
                                        <span>&middot;</span>
                                        <span><i class="far fa-clock me-1 text-primary"></i><?= esc(date('H:i', strtotime($ev['start_at'] ?? 'now'))) ?> WIB</span>
                                    </div>
                                    <div class="text-end">
                                        <a href="<?= route_to('workspace.participant.event.detail', $ev['event_slug'] ?: $ev['event_id']) ?>" class="text-primary fw-semibold small text-decoration-none" style="font-size: 11.5px;">
                                            <?= ($ev['attendance_status'] ?? '') === 'present' ? 'Buka Ruang Acara' : 'Detail &amp; Presensi' ?> <i class="fas fa-arrow-right ms-1"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="wsh-empty">
                        <iconify-icon icon="solar:calendar-add-bold-duotone"></iconify-icon>
                        <p class="mb-2 small fw-semibold text-navy">Belum ada agenda event yang Anda daftarkan.</p>
                        <a href="<?= site_url('event') ?>" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold">
                            Eksplorasi Event PBJ
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- 6. SERTIFIKAT KELULUSAN RESMI -->
    <div class="wsh-panel mb-4">
        <div class="wsh-panel__head">
            <div>
                <h2 class="wsh-panel__title">
                    <iconify-icon icon="solar:medal-ribbon-bold-duotone" style="color: #059669;"></iconify-icon>
                    <span>Sertifikat Kelulusan &amp; Kompetensi</span>
                </h2>
                <span class="wsh-panel__sub">Bukti capaian resmi terverifikasi QR BegawiPengadaan</span>
            </div>
            <a href="<?= route_to('workspace.participant.certificates') ?>" class="wsh-panel__link">Lihat Semua Sertifikat</a>
        </div>

        <?php if (! empty($myCertificates)): ?>
            <div class="row g-3 ws-paginated-container wsh-swipe-row" data-page-size="3">
                <?php foreach ($myCertificates as $cert): ?>
                    <div class="col-md-6 col-lg-4 ws-paginated-item">
                        <div class="ws-cert-card p-3 p-md-4 h-100 d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1 fw-bold" style="font-size: 11px;">
                                        <i class="fas fa-shield-alt me-1"></i> Terverifikasi
                                    </span>
                                    <small class="text-muted" style="font-size: 11.5px;">
                                        <?= esc(date('d M Y', strtotime($cert['issued_at'] ?? 'now'))) ?>
                                    </small>
                                </div>
                                <h3 class="h6 fw-bold text-navy mb-1"><?= esc($cert['title'] ?? 'Sertifikat Kompetensi PBJ') ?></h3>
                                <p class="small text-muted mb-2 text-truncate"><?= esc($cert['class_name'] ?? $cert['event_title'] ?? 'Program Pembelajaran PBJ') ?></p>
                                <p class="small text-muted font-monospace mb-3 p-2 bg-light rounded-3 border" style="font-size: 11.5px;">
                                    <i class="fas fa-barcode me-1 text-secondary"></i> <?= esc($cert['certificate_number'] ?? '-') ?>
                                </p>
                            </div>
                            <div class="d-flex gap-2">
                                <a href="<?= route_to('workspace.participant.certificate.detail', $cert['id']) ?>" class="btn btn-outline-primary btn-sm rounded-pill flex-grow-1 fw-semibold">Rincian</a>
                                <a href="<?= route_to('workspace.participant.certificate.download', $cert['id']) ?>" class="btn btn-primary btn-sm rounded-pill flex-grow-1 fw-semibold">
                                    <i class="fas fa-download me-1"></i> Unduh PDF
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="wsh-empty">
                <iconify-icon icon="solar:award-bold-duotone" style="color: #f59e0b;"></iconify-icon>
                <p class="mb-0 small">Sertifikat akan otomatis diterbitkan setelah Anda menyelesaikan seluruh modul kelas atau menghadiri event resmi.</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- 7. CATATAN AKTIVITAS TERAKHIR SAYA -->
    <div class="wsh-panel">
        <div class="wsh-panel__head">
            <div>
                <h2 class="wsh-panel__title">
                    <iconify-icon icon="solar:history-bold-duotone" style="color: #64748b;"></iconify-icon>
                    <span>Aktivitas Terakhir Saya</span>
                </h2>
                <span class="wsh-panel__sub">Jejak interaksi pembelajaran di Workspace</span>
            </div>
            <a href="<?= route_to('workspace.activity') ?>" class="wsh-panel__link">Riwayat Lengkap</a>
        </div>

        <?php if (! empty($recentActivities)): ?>
            <div class="table-responsive ws-paginated-container" data-page-size="5">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="small text-uppercase text-muted">Aksi</th>
                            <th class="small text-uppercase text-muted">Modul / Objek</th>
                            <th class="small text-uppercase text-muted">Status</th>
                            <th class="small text-uppercase text-muted">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentActivities as $act): ?>
                            <tr class="ws-paginated-item">
                                <td class="fw-semibold text-navy">
                                    <?php
                                    $actionLabel = match ($act['action'] ?? '') {
                                        'login'               => 'Masuk ke Sistem',
                                        'enroll'              => 'Mendaftar Kelas Pembelajaran',
                                        'complete_lesson'     => 'Menyelesaikan Materi Pembelajaran',
                                        'submit_assignment'   => 'Mengumpulkan Tugas',
                                        'submit_quiz'         => 'Menyelesaikan Ujian / Kuis',
                                        'register_event'      => 'Mendaftar Event / Workshop',
                                        'submit_attendance'   => 'Mencatat Presensi Kehadiran',
                                        'issue_certificate'   => 'Penerbitan Sertifikat',
                                        default               => ucfirst(str_replace('_', ' ', (string) ($act['action'] ?? 'Aktivitas')))
                                    };
                                    ?>
                                    <?= esc($actionLabel) ?>
                                </td>
                                <td><span class="text-muted small"><?= esc($act['resource_type'] ? ucfirst($act['resource_type']) . ' #' . $act['resource_id'] : '-') ?></span></td>
                                <td>
                                    <span class="badge <?= ($act['result'] ?? '') === 'success' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> rounded-pill">
                                        <?= esc($act['result'] ?? 'selesai') ?>
                                    </span>
                                </td>
                                <td class="text-muted small">
                                    <i class="far fa-clock me-1 text-muted"></i><?= esc(date('d/m/Y H:i', strtotime($act['created_at']))) ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <div class="wsh-empty">
                <p class="mb-0 small">Belum ada catatan aktivitas baru yang tercatat.</p>
            </div>
        <?php endif; ?>
    </div>

</div>
<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script id="wsCalendarData" type="application/json"><?= json_encode($calendarEvents ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const dataEl = document.getElementById('wsCalendarData');
    if (!dataEl) return;

    let events = [];
    try {
        events = JSON.parse(dataEl.textContent || '[]');
    } catch (e) {
        events = [];
    }

    const eventsByDate = {};
    events.forEach(function (ev) {
        if (!ev.date) return;
        if (!eventsByDate[ev.date]) {
            eventsByDate[ev.date] = [];
        }
        eventsByDate[ev.date].push(ev);
    });

    const monthNames = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    const today = new Date();
    let currentYear = today.getFullYear();
    let currentMonth = today.getMonth();

    function formatDateStr(y, m, d) {
        return `${y}-${String(m + 1).padStart(2, '0')}-${String(d).padStart(2, '0')}`;
    }

    const todayStr = formatDateStr(today.getFullYear(), today.getMonth(), today.getDate());
    let selectedDateStr = todayStr;

    const allDates = Object.keys(eventsByDate).sort();
    if (allDates.length > 0) {
        const hasCurrentMonthEvents = allDates.some(k => k.startsWith(`${currentYear}-${String(currentMonth + 1).padStart(2, '0')}`));
        if (!hasCurrentMonthEvents) {
            const firstEvDate = allDates[0];
            const parts = firstEvDate.split('-');
            if (parts.length === 3) {
                currentYear = parseInt(parts[0], 10);
                currentMonth = parseInt(parts[1], 10) - 1;
                selectedDateStr = firstEvDate;
            }
        }
    }

    const cellsContainer = document.getElementById('wsCalCellsContainer');
    const monthYearLabel = document.getElementById('wsCalMonthYearLabel');
    const selectedDateLabel = document.getElementById('wsCalSelectedDateLabel');
    const agendaCountBadge = document.getElementById('wsCalAgendaCountBadge');
    const agendaItemsList = document.getElementById('wsCalAgendaItemsList');
    const prevBtn = document.getElementById('wsCalPrevBtn');
    const nextBtn = document.getElementById('wsCalNextBtn');
    const todayBtn = document.getElementById('wsCalTodayBtn');

    function renderCalendar() {
        if (!cellsContainer || !monthYearLabel) return;
        monthYearLabel.textContent = `${monthNames[currentMonth]} ${currentYear}`;
        cellsContainer.innerHTML = '';

        const firstDayOfMonth = new Date(currentYear, currentMonth, 1).getDay();
        const daysInMonth = new Date(currentYear, currentMonth + 1, 0).getDate();
        const daysInPrevMonth = new Date(currentYear, currentMonth, 0).getDate();

        for (let i = firstDayOfMonth - 1; i >= 0; i--) {
            const dayNum = daysInPrevMonth - i;
            const prevMonthDate = new Date(currentYear, currentMonth - 1, dayNum);
            renderCell(dayNum, formatDateStr(prevMonthDate.getFullYear(), prevMonthDate.getMonth(), dayNum), true);
        }
        for (let day = 1; day <= daysInMonth; day++) {
            renderCell(day, formatDateStr(currentYear, currentMonth, day), false);
        }
        const totalRendered = firstDayOfMonth + daysInMonth;
        const remaining = (7 - (totalRendered % 7)) % 7;
        for (let day = 1; day <= remaining; day++) {
            const nextMonthDate = new Date(currentYear, currentMonth + 1, day);
            renderCell(day, formatDateStr(nextMonthDate.getFullYear(), nextMonthDate.getMonth(), day), true);
        }
        renderAgendaList(selectedDateStr);
    }

    function renderCell(dayNum, dateStr, isOtherMonth) {
        const cell = document.createElement('div');
        cell.className = 'ws-calendar-cell';
        if (isOtherMonth) cell.classList.add('is-other-month');
        if (dateStr === todayStr) cell.classList.add('is-today');
        if (dateStr === selectedDateStr) cell.classList.add('is-selected');

        const topWrap = document.createElement('div');
        topWrap.className = 'd-flex justify-content-between align-items-center';

        const numEl = document.createElement('span');
        numEl.className = 'ws-cal-date-num';
        numEl.textContent = dayNum;
        topWrap.appendChild(numEl);

        const dayEvents = eventsByDate[dateStr] || [];
        if (dayEvents.length > 0) {
            const countBadge = document.createElement('span');
            countBadge.className = 'badge bg-navy text-white rounded-pill px-1';
            countBadge.style.fontSize = '9px';
            countBadge.textContent = dayEvents.length;
            topWrap.appendChild(countBadge);
        }
        cell.appendChild(topWrap);

        const dotsWrap = document.createElement('div');
        dotsWrap.className = 'ws-cal-dots-wrap';
        dayEvents.slice(0, 3).forEach(function (ev) {
            const dot = document.createElement('span');
            dot.className = 'ws-cal-dot ' + (ev.type === 'class' ? 'dot-class' : (ev.type === 'task' ? 'dot-task' : 'dot-event'));
            dot.title = ev.title;
            dotsWrap.appendChild(dot);
        });
        cell.appendChild(dotsWrap);

        cell.addEventListener('click', function () {
            selectedDateStr = dateStr;
            document.querySelectorAll('.ws-calendar-cell').forEach(c => c.classList.remove('is-selected'));
            cell.classList.add('is-selected');
            renderAgendaList(dateStr);
        });

        cellsContainer.appendChild(cell);
    }

    function escapeHtml(str) {
        if (!str) return '';
        return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    }

    function renderAgendaList(dateStr) {
        if (!selectedDateLabel || !agendaItemsList) return;
        const parts = dateStr.split('-');
        if (parts.length === 3) {
            const y = parseInt(parts[0], 10);
            const m = parseInt(parts[1], 10) - 1;
            const d = parseInt(parts[2], 10);
            const dObj = new Date(y, m, d);
            selectedDateLabel.textContent = `${dayNames[dObj.getDay()] || ''}, ${d} ${monthNames[m]} ${y}`;
        } else {
            selectedDateLabel.textContent = dateStr;
        }

        const dayEvents = eventsByDate[dateStr] || [];
        if (agendaCountBadge) agendaCountBadge.textContent = `${dayEvents.length} Agenda`;

        agendaItemsList.innerHTML = '';
        if (dayEvents.length === 0) {
            agendaItemsList.innerHTML = '<div class="text-center py-4 text-muted"><i class="far fa-calendar-check fs-2 mb-2 text-secondary opacity-50"></i><p class="small mb-0">Tidak ada agenda kegiatan pada tanggal ini.</p></div>';
            return;
        }

        dayEvents.forEach(function (ev) {
            const badgeClass = ev.type === 'class' ? 'bg-primary-subtle text-primary border-primary-subtle' :
                               (ev.type === 'task' ? 'bg-danger-subtle text-danger border-danger-subtle' : 'bg-success-subtle text-success border-success-subtle');
            const iconClass = ev.type === 'class' ? 'fas fa-graduation-cap' : (ev.type === 'task' ? 'fas fa-clipboard-check' : 'fas fa-calendar-alt');
            const ctaText = ev.type === 'class' ? 'Buka Kelas' : (ev.type === 'task' ? 'Kerjakan' : 'Detail Acara');

            const itemEl = document.createElement('div');
            itemEl.className = 'ws-cal-agenda-item';
            itemEl.innerHTML = `
                <div class="d-flex justify-content-between align-items-start mb-1">
                    <span class="badge ${badgeClass} border rounded-pill px-2 py-0.5 small" style="font-size: 0.7rem;"><i class="${iconClass} me-1"></i> ${ev.badge || 'Agenda'}</span>
                    <span class="small text-muted fw-semibold" style="font-size: 0.75rem;"><i class="far fa-clock me-1"></i> ${ev.time || '-'} WIB</span>
                </div>
                <h4 class="h6 fw-bold text-navy mb-1" style="font-size: 0.85rem; line-height: 1.3;">${escapeHtml(ev.title)}</h4>
                ${ev.meta ? `<p class="small text-muted mb-2 text-truncate" style="font-size: 0.75rem;">${escapeHtml(ev.meta)}</p>` : ''}
                <div class="text-end"><a href="${ev.url || '#'}" class="btn btn-sm btn-outline-primary rounded-pill px-3 py-0.5 small" style="font-size: 0.75rem;">${ctaText} <i class="fas fa-arrow-right ms-1"></i></a></div>
            `;
            agendaItemsList.appendChild(itemEl);
        });
    }

    if (prevBtn) prevBtn.addEventListener('click', function () {
        currentMonth--; if (currentMonth < 0) { currentMonth = 11; currentYear--; } renderCalendar();
    });
    if (nextBtn) nextBtn.addEventListener('click', function () {
        currentMonth++; if (currentMonth > 11) { currentMonth = 0; currentYear++; } renderCalendar();
    });
    if (todayBtn) todayBtn.addEventListener('click', function () {
        currentYear = today.getFullYear(); currentMonth = today.getMonth(); selectedDateStr = todayStr; renderCalendar();
    });

    renderCalendar();
});
</script>
<?= $this->endSection() ?>
