<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-learning.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-learning.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-learning.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$catalogType = (string) ($catalogType ?? 'classes');
$items       = $items ?? [];
$pager       = $pager ?? null;
$q           = (string) ($q ?? '');
$stats       = $stats ?? [
    'total_programs' => 0,
    'total_courses'  => 0,
    'total_classes'  => 0,
    'total_trainers' => 0,
];
$isLoggedIn  = session()->get('isLoggedIn') === true;

$detailRoute = [
    'programs' => 'public.learning.program.detail',
    'courses'  => 'public.learning.course.detail',
    'classes'  => 'public.learning.class.detail',
    'trainers' => 'public.learning.trainer.detail',
][$catalogType] ?? 'public.learning.class.detail';

$heroHeadings = [
    'classes' => [
        'title'             => 'Kelas &amp; Batch <span>PBJ</span>',
        'shortTitle'        => 'Kelas & Batch',
        'desc'              => 'Daftar kelas pembelajaran aktif dan terjadwal dengan fasilitator tersertifikasi serta kuota peserta real-time.',
        'searchPlaceholder' => 'Cari nama kelas, kode batch, atau course...',
        'basePath'          => 'arena-belajar/kelas',
        'unit'              => 'kelas',
    ],
    'programs' => [
        'title'             => 'Program Kurikulum <span>PBJ</span>',
        'shortTitle'        => 'Program',
        'desc'              => 'Jalur kurikulum terpadu untuk mengembangkan kompetensi Pengadaan Barang/Jasa Pemerintah secara berjenjang.',
        'searchPlaceholder' => 'Cari nama program kurikulum PBJ...',
        'basePath'          => 'arena-belajar/program',
        'unit'              => 'program',
    ],
    'courses' => [
        'title'             => 'Katalog Course <span>PBJ</span>',
        'shortTitle'        => 'Course',
        'desc'              => 'Pelajari regulasi, perencanaan, penyusunan HPS, pemilihan penyedia, kontrak kerja, dan e-purchasing PBJ.',
        'searchPlaceholder' => 'Cari course, topik regulasi, atau modul...',
        'basePath'          => 'arena-belajar/course',
        'unit'              => 'course',
    ],
    'trainers' => [
        'title'             => 'Instruktur &amp; Pengajar <span>PBJ</span>',
        'shortTitle'        => 'Pengajar',
        'desc'              => 'Direktori widyaiswara, pejabat fungsional pengadaan, dan praktisi yang memandu kelas pembelajaran PBJ Lampung.',
        'searchPlaceholder' => 'Cari nama instruktur atau pengajar...',
        'basePath'          => 'arena-belajar/pengajar',
        'unit'              => 'pengajar',
    ],
];

$heroMeta = $heroHeadings[$catalogType] ?? $heroHeadings['classes'];

$idMonths = [
    1 => 'JAN', 2 => 'FEB', 3 => 'MAR', 4 => 'APR', 5 => 'MEI', 6 => 'JUN',
    7 => 'JUL', 8 => 'AGU', 9 => 'SEP', 10 => 'OKT', 11 => 'NOV', 12 => 'DES',
];

$resolveMediaUrl = static function (?string $raw): ?string {
    $raw = trim((string) $raw);
    if ($raw === '') {
        return null;
    }
    if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://')) {
        return $raw;
    }
    $rel = ltrim($raw, '/');
    if (preg_match('#^(?:index\.php/)?file/(\d+)$#', $rel, $m)) {
        return site_url('file/' . $m[1]);
    }
    return base_url($rel);
};

$formatDuration = static function ($mins): string {
    $m = (int) $mins;
    if ($m <= 0) {
        return 'Mandiri';
    }
    if ($m >= 60) {
        $jp = (int) round($m / 45);
        return $jp . ' JP';
    }
    return $m . ' Menit';
};

// Build filter URLs per catalogType
$hasActiveFilter = $q !== ''
    || ! empty($featuredFilter)
    || ! empty($selectedProgram)
    || ! empty($selectedLevel)
    || ! empty($selectedStatus)
    || ! empty($selectedCourse)
    || ! empty($selectedProfile);

$pagerGroup = match ($catalogType) {
    'courses'  => 'courses',
    'classes'  => 'classes',
    'trainers' => 'trainers',
    default    => 'default',
};
if ($pager && $pager->getPageCount($pagerGroup) <= 1 && $pager->getPageCount('default') > 1) {
    $pagerGroup = 'default';
}
$currentPage = $pager ? max(1, (int) $pager->getCurrentPage($pagerGroup)) : 1;
$totalPages  = $pager ? max(1, (int) $pager->getPageCount($pagerGroup)) : 1;
$totalItems  = $pager ? (int) $pager->getTotal($pagerGroup) : count($items);
if ($totalItems === 0 && ! empty($items)) {
    $totalItems = count($items);
}
?>

<section class="evt-main-section evt-gallery-section evt-gallery-section--compact" id="lrn-gallery-section">
    <div class="container">

        <!-- Editorial Header (Auto-collapses on < 768px leaving clean inline search at top) -->
        <div class="evt-gal-head evt-gal-head--compact">
            <nav class="news-detail-breadcrumb-clean mb-1" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
                <span class="sep">/</span>
                <a href="<?= site_url('arena-belajar') ?>">Arena Belajar</a>
                <span class="sep">/</span>
                <span class="current"><?= esc($heroMeta['shortTitle']) ?></span>
            </nav>

            <div class="row align-items-end justify-content-between g-3">
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap align-items-baseline gap-2 gap-md-3">
                        <h1 class="evt-gal-head__title"><?= $heroMeta['title'] ?></h1>
                        <span class="evt-gal-head__count">
                            <span class="evt-dot is-green"></span>
                            <?= number_format($totalItems) ?> <?= esc($heroMeta['unit']) ?> ditemukan
                        </span>
                    </div>
                    <p class="evt-gal-head__lead mb-0"><?= esc($heroMeta['desc']) ?></p>
                </div>

                <div class="col-lg-5">
                    <form action="<?= site_url($heroMeta['basePath']) ?>" method="get" class="evt-inline-search ms-lg-auto" role="search" aria-label="Cari di <?= esc($heroMeta['shortTitle']) ?>">
                        <i class="fas fa-search evt-inline-search__icon" aria-hidden="true"></i>
                        <input type="text" name="q" value="<?= esc($q) ?>" placeholder="<?= esc($heroMeta['searchPlaceholder']) ?>" aria-label="Kata kunci pencarian">
                        <?php if (! empty($selectedStatus)): ?><input type="hidden" name="status" value="<?= esc($selectedStatus) ?>"><?php endif; ?>
                        <?php if (! empty($selectedCourse)): ?><input type="hidden" name="course" value="<?= esc($selectedCourse) ?>"><?php endif; ?>
                        <?php if (! empty($selectedLevel)): ?><input type="hidden" name="level" value="<?= esc($selectedLevel) ?>"><?php endif; ?>
                        <?php if (! empty($selectedProgram)): ?><input type="hidden" name="program" value="<?= esc($selectedProgram) ?>"><?php endif; ?>
                        <?php if (! empty($featuredFilter)): ?><input type="hidden" name="featured" value="<?= esc($featuredFilter) ?>"><?php endif; ?>
                        <?php if (! empty($selectedProfile)): ?><input type="hidden" name="profile" value="<?= esc($selectedProfile) ?>"><?php endif; ?>
                        <?php if ($q !== ''): ?>
                            <a href="<?= site_url($heroMeta['basePath']) ?>" class="evt-inline-search__clear" title="Hapus pencarian" aria-label="Hapus pencarian">
                                <i class="fas fa-times"></i>
                            </a>
                        <?php endif; ?>
                        <button type="submit" class="evt-inline-search__btn">Cari</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Single-Line Sub-Menu Tabs + Compact Dropdown Filter Strip (Event Benchmark) -->
        <div class="evt-gal-controls">
            <div class="evt-view-tabs lrn-gal-tabs" role="navigation" aria-label="Kategori Arena Belajar">
                <a href="<?= site_url('arena-belajar') ?>" class="evt-view-tab">
                    <i class="fas fa-th-large"></i>
                    <span>Semua</span>
                    <span class="evt-tab-cnt"><?= number_format((int) ($stats['total_classes'] ?? 0) + (int) ($stats['total_programs'] ?? 0) + (int) ($stats['total_courses'] ?? 0)) ?></span>
                </a>
                <a href="<?= site_url('arena-belajar/kelas') ?>" class="evt-view-tab <?= $catalogType === 'classes' ? 'active' : '' ?>">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>Kelas &amp; Batch</span>
                    <span class="evt-tab-cnt"><?= number_format((int) ($stats['total_classes'] ?? 0)) ?></span>
                </a>
                <a href="<?= site_url('arena-belajar/program') ?>" class="evt-view-tab <?= $catalogType === 'programs' ? 'active' : '' ?>">
                    <i class="fas fa-layer-group"></i>
                    <span>Program</span>
                    <span class="evt-tab-cnt"><?= number_format((int) ($stats['total_programs'] ?? 0)) ?></span>
                </a>
                <a href="<?= site_url('arena-belajar/course') ?>" class="evt-view-tab <?= $catalogType === 'courses' ? 'active' : '' ?>">
                    <i class="fas fa-book-open"></i>
                    <span>Course</span>
                    <span class="evt-tab-cnt"><?= number_format((int) ($stats['total_courses'] ?? 0)) ?></span>
                </a>
                <a href="<?= site_url('arena-belajar/pengajar') ?>" class="evt-view-tab <?= $catalogType === 'trainers' ? 'active' : '' ?>">
                    <i class="fas fa-user-tie"></i>
                    <span>Pengajar</span>
                    <span class="evt-tab-cnt"><?= number_format((int) ($stats['total_trainers'] ?? 0)) ?></span>
                </a>
            </div>

            <!-- Dropdown Filters Contextual per Catalog Type -->
            <div class="evt-dd-bar">
                <?php if ($catalogType === 'classes'):
                    $curStatus = (string) ($selectedStatus ?? '');
                    $curCourse = (string) ($selectedCourse ?? '');
                    $buildClassUrl = static function (?string $st, ?string $crs) use ($q): string {
                        $params = array_filter(['q' => $q !== '' ? $q : null, 'status' => $st ?: null, 'course' => $crs ?: null]);
                        return site_url('arena-belajar/kelas' . ($params !== [] ? '?' . http_build_query($params) : ''));
                    };
                    $statusText = $curStatus === 'active' ? 'Berlangsung' : ($curStatus === 'scheduled' ? 'Terjadwal' : 'Semua Status');
                    $courseText = 'Semua Course';
                    if ($curCourse !== '' && ! empty($coursesList)) {
                        foreach ($coursesList as $cl) {
                            if (($cl['slug'] ?? '') === $curCourse) {
                                $courseText = (string) $cl['title'];
                                break;
                            }
                        }
                    }
                ?>
                    <div class="dropdown evt-dd">
                        <button type="button" class="evt-dd-btn <?= $curStatus !== '' ? 'is-filtered' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-circle text-success evt-dd-btn__ico" style="font-size:8px;"></i>
                            <span><?= esc($statusText) ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <li><a class="evt-dd-item <?= $curStatus === '' ? 'is-active' : '' ?>" href="<?= esc($buildClassUrl(null, $curCourse), 'attr') ?>"><span>Semua Status</span><?php if ($curStatus === ''): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <li><a class="evt-dd-item <?= $curStatus === 'active' ? 'is-active' : '' ?>" href="<?= esc($buildClassUrl('active', $curCourse), 'attr') ?>"><span>Sedang Berlangsung</span><?php if ($curStatus === 'active'): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <li><a class="evt-dd-item <?= $curStatus === 'scheduled' ? 'is-active' : '' ?>" href="<?= esc($buildClassUrl('scheduled', $curCourse), 'attr') ?>"><span>Terjadwal / Terbuka</span><?php if ($curStatus === 'scheduled'): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                        </ul>
                    </div>

                    <?php if (! empty($coursesList)): ?>
                        <div class="dropdown evt-dd">
                            <button type="button" class="evt-dd-btn <?= $curCourse !== '' ? 'is-filtered' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-book-open text-primary evt-dd-btn__ico"></i>
                                <span class="text-truncate" style="max-width: 140px;"><?= esc($courseText) ?></span>
                                <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                                <li><a class="evt-dd-item <?= $curCourse === '' ? 'is-active' : '' ?>" href="<?= esc($buildClassUrl($curStatus, null), 'attr') ?>"><span>Semua Course</span><?php if ($curCourse === ''): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                                <?php foreach ($coursesList as $cl): ?>
                                    <li><a class="evt-dd-item <?= $curCourse === $cl['slug'] ? 'is-active' : '' ?>" href="<?= esc($buildClassUrl($curStatus, $cl['slug']), 'attr') ?>"><span><?= esc($cl['title']) ?></span><?php if ($curCourse === $cl['slug']): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                <?php elseif ($catalogType === 'courses'):
                    $curLevel = (string) ($selectedLevel ?? '');
                    $curProg  = (string) ($selectedProgram ?? '');
                    $buildCourseUrl = static function (?string $lvl, ?string $prg) use ($q): string {
                        $params = array_filter(['q' => $q !== '' ? $q : null, 'level' => $lvl ?: null, 'program' => $prg ?: null]);
                        return site_url('arena-belajar/course' . ($params !== [] ? '?' . http_build_query($params) : ''));
                    };
                    $lvlMap    = ['basic' => 'Dasar', 'intermediate' => 'Menengah', 'advanced' => 'Lanjutan'];
                    $levelText = $lvlMap[$curLevel] ?? 'Semua Level';
                    $progText  = 'Semua Program';
                    if ($curProg !== '' && ! empty($programsList)) {
                        foreach ($programsList as $pl) {
                            if (($pl['slug'] ?? '') === $curProg) {
                                $progText = (string) $pl['title'];
                                break;
                            }
                        }
                    }
                ?>
                    <div class="dropdown evt-dd">
                        <button type="button" class="evt-dd-btn <?= $curLevel !== '' ? 'is-filtered' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-signal text-info evt-dd-btn__ico"></i>
                            <span><?= esc($levelText) ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <li><a class="evt-dd-item <?= $curLevel === '' ? 'is-active' : '' ?>" href="<?= esc($buildCourseUrl(null, $curProg), 'attr') ?>"><span>Semua Level</span><?php if ($curLevel === ''): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <?php foreach ($lvlMap as $lk => $lv): ?>
                                <li><a class="evt-dd-item <?= $curLevel === $lk ? 'is-active' : '' ?>" href="<?= esc($buildCourseUrl($lk, $curProg), 'attr') ?>"><span><?= esc($lv) ?></span><?php if ($curLevel === $lk): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <?php if (! empty($programsList)): ?>
                        <div class="dropdown evt-dd">
                            <button type="button" class="evt-dd-btn <?= $curProg !== '' ? 'is-filtered' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-layer-group text-primary evt-dd-btn__ico"></i>
                                <span class="text-truncate" style="max-width: 140px;"><?= esc($progText) ?></span>
                                <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                                <li><a class="evt-dd-item <?= $curProg === '' ? 'is-active' : '' ?>" href="<?= esc($buildCourseUrl($curLevel, null), 'attr') ?>"><span>Semua Program</span><?php if ($curProg === ''): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                                <?php foreach ($programsList as $pl): ?>
                                    <li><a class="evt-dd-item <?= $curProg === $pl['slug'] ? 'is-active' : '' ?>" href="<?= esc($buildCourseUrl($curLevel, $pl['slug']), 'attr') ?>"><span><?= esc($pl['title']) ?></span><?php if ($curProg === $pl['slug']): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                <?php elseif ($catalogType === 'programs'):
                    $curFeat = (string) ($featuredFilter ?? '');
                    $buildProgUrl = static function (?string $feat) use ($q): string {
                        $params = array_filter(['q' => $q !== '' ? $q : null, 'featured' => $feat ?: null]);
                        return site_url('arena-belajar/program' . ($params !== [] ? '?' . http_build_query($params) : ''));
                    };
                ?>
                    <div class="dropdown evt-dd">
                        <button type="button" class="evt-dd-btn <?= $curFeat === '1' ? 'is-filtered' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-star text-warning evt-dd-btn__ico"></i>
                            <span><?= $curFeat === '1' ? 'Kurikulum Unggulan' : 'Semua Kurikulum' ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <li><a class="evt-dd-item <?= $curFeat !== '1' ? 'is-active' : '' ?>" href="<?= esc($buildProgUrl(null), 'attr') ?>"><span>Semua Kurikulum</span><?php if ($curFeat !== '1'): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <li><a class="evt-dd-item <?= $curFeat === '1' ? 'is-active' : '' ?>" href="<?= esc($buildProgUrl('1'), 'attr') ?>"><span>Kurikulum Unggulan</span><?php if ($curFeat === '1'): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                        </ul>
                    </div>

                <?php elseif ($catalogType === 'trainers'):
                    $curProf = (string) ($selectedProfile ?? '');
                    $buildTrainerUrl = static function (?string $prof) use ($q): string {
                        $params = array_filter(['q' => $q !== '' ? $q : null, 'profile' => $prof ?: null]);
                        return site_url('arena-belajar/pengajar' . ($params !== [] ? '?' . http_build_query($params) : ''));
                    };
                    $profLabel = $curProf === 'asn' ? 'ASN Pemerintah' : ($curProf === 'public' ? 'Praktisi & Widyaiswara' : 'Semua Profesi');
                ?>
                    <div class="dropdown evt-dd">
                        <button type="button" class="evt-dd-btn <?= $curProf !== '' ? 'is-filtered' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-tag text-primary evt-dd-btn__ico"></i>
                            <span><?= esc($profLabel) ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <li><a class="evt-dd-item <?= $curProf === '' ? 'is-active' : '' ?>" href="<?= esc($buildTrainerUrl(null), 'attr') ?>"><span>Semua Profesi</span><?php if ($curProf === ''): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <li><a class="evt-dd-item <?= $curProf === 'asn' ? 'is-active' : '' ?>" href="<?= esc($buildTrainerUrl('asn'), 'attr') ?>"><span>ASN Pemerintah</span><?php if ($curProf === 'asn'): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <li><a class="evt-dd-item <?= $curProf === 'public' ? 'is-active' : '' ?>" href="<?= esc($buildTrainerUrl('public'), 'attr') ?>"><span>Praktisi &amp; Widyaiswara</span><?php if ($curProf === 'public'): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ($hasActiveFilter): ?>
                    <a href="<?= site_url($heroMeta['basePath']) ?>" class="evt-gal-reset" title="Reset semua filter">
                        <i class="fas fa-times"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- ================================================================
             AJAX ZONE: 4-COLUMN GALLERY GRID + CENTERED PAGINATION
             ================================================================ -->
        <div class="lrn-ajax-zone" id="lrnCatalogZone" data-lrn-ajax-zone="lrnCatalogZone">
            <?php if ($items === []): ?>
                <div class="berita-empty mt-4">
                    <div class="berita-empty__icon"><i class="fas fa-search"></i></div>
                    <h2 class="berita-empty__title">Data Tidak Ditemukan</h2>
                    <p class="berita-empty__desc">
                        <?= $q !== ''
                            ? 'Tidak ada hasil untuk kata kunci "' . esc($q) . '". Silakan coba filter atau kata kunci lain.'
                            : 'Belum ada item pembelajaran aktif pada kategori ini.' ?>
                    </p>
                    <a href="<?= site_url($heroMeta['basePath']) ?>" class="berita-cta__btn berita-cta__btn--primary">
                        <i class="fas fa-rotate-left"></i>
                        <span>Tampilkan Semua</span>
                    </a>
                </div>
            <?php else: ?>
                <div class="row evt-gal-grid evt-gal-grid--compact">
                    <?php foreach ($items as $item): ?>

                        <?php if ($catalogType === 'classes'):
                            $clsCode    = (string) ($item['code'] ?? $item['id']);
                            $clsUrl     = route_to($detailRoute, $clsCode);
                            $clsCover   = $resolveMediaUrl(! empty($item['cover_url']) ? $item['cover_url'] : ($item['course_cover_url'] ?? ''));
                            $cap        = (int) ($item['capacity'] ?? 0);
                            $enrolled   = (int) ($item['enrolled_count'] ?? 0);
                            $clsWin     = \App\Services\LearningService::evaluateClassWindow($item, $enrolled);
                            $remaining  = (int) ($clsWin['remaining_quota'] ?? max(0, $cap - $enrolled));
                            $quotaPct   = $cap > 0 ? min(100, (int) round(($enrolled / $cap) * 100)) : 0;

                            $canReg     = (bool) $clsWin['can_enroll'];
                            $isFull     = (bool) $clsWin['is_full'];
                            if ($isFull) {
                                $dotClass   = 'is-amber';
                                $cardTone   = 'evt-gal-card--amber';
                                $statusWord = 'Penuh';
                            } elseif (! $canReg && $clsWin['reg_state'] === 'upcoming') {
                                $dotClass   = 'is-blue';
                                $cardTone   = 'evt-gal-card--info';
                                $statusWord = 'Segera Dibuka';
                            } elseif (! $canReg) {
                                $dotClass   = 'is-slate';
                                $cardTone   = 'evt-gal-card--closed';
                                $statusWord = 'Ditutup';
                            } elseif ($clsWin['period_state'] === 'ongoing') {
                                $dotClass   = 'is-green';
                                $cardTone   = 'evt-gal-card--open';
                                $statusWord = 'Berlangsung';
                            } else {
                                $dotClass   = 'is-blue';
                                $cardTone   = 'evt-gal-card--info';
                                $statusWord = 'Dibuka';
                            }

                            $rawStart     = ! empty($item['start_at']) ? $item['start_at'] : ($item['start_date'] ?? null);
                            $startTs      = $rawStart ? strtotime((string) $rawStart) : false;
                            $dayStr       = $startTs ? date('d', $startTs) : date('d');
                            $monStr       = $startTs ? ($idMonths[(int) date('n', $startTs)] ?? date('M', $startTs)) : ($idMonths[(int) date('n')] ?? 'NOW');
                            $dateLabel    = $startTs ? date('d M Y', $startTs) : 'Jadwal Terbuka';
                            $methodStr    = ucfirst((string) ($item['delivery_mode'] ?? ($item['learning_method'] ?? 'blended')));
                            $trainerFirst = ! empty($item['trainers'][0]['name']) ? (string) $item['trainers'][0]['name'] : 'Tim Instruktur PBJ';
                            $quotaLabel   = $cap > 0 ? ($remaining > 0 ? 'Sisa ' . number_format($remaining) . ' Kursi' : 'Kuota Penuh') : 'Kuota Terbuka';
                        ?>
                            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                                <article class="evt-gal-card evt-gal-card--compact <?= $cardTone ?>">
                                    <a href="<?= esc($clsUrl, 'attr') ?>" class="evt-gal-card__media">
                                        <?php if ($clsCover): ?>
                                            <img src="<?= esc($clsCover) ?>" alt="<?= esc($item['name'] ?? '') ?>" loading="lazy"
                                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                            <div class="evt-card-placeholder evt-card-placeholder--compact evt-card-placeholder--modern" style="display: none;">
                                                <div class="evt-card-placeholder__orb evt-card-placeholder__orb--a"></div>
                                                <div class="evt-card-placeholder__orb evt-card-placeholder__orb--b"></div>
                                                <div class="evt-gal-date"><span class="day"><?= esc($dayStr) ?></span><span class="mon"><?= esc($monStr) ?></span></div>
                                                <div class="evt-card-placeholder__icon"><i class="fas fa-chalkboard-teacher"></i></div>
                                                <strong class="evt-card-placeholder__brand"><?= esc($clsCode) ?></strong>
                                                <small class="evt-card-placeholder__sub"><?= esc($methodStr) ?></small>
                                            </div>
                                        <?php else: ?>
                                            <div class="evt-card-placeholder evt-card-placeholder--compact evt-card-placeholder--modern">
                                                <div class="evt-card-placeholder__orb evt-card-placeholder__orb--a"></div>
                                                <div class="evt-card-placeholder__orb evt-card-placeholder__orb--b"></div>
                                                <div class="evt-gal-date"><span class="day"><?= esc($dayStr) ?></span><span class="mon"><?= esc($monStr) ?></span></div>
                                                <div class="evt-card-placeholder__icon"><i class="fas fa-chalkboard-teacher"></i></div>
                                                <strong class="evt-card-placeholder__brand"><?= esc($clsCode) ?></strong>
                                                <small class="evt-card-placeholder__sub"><?= esc($methodStr) ?></small>
                                            </div>
                                        <?php endif; ?>
                                    </a>

                                    <div class="evt-gal-card__body">
                                        <div class="evt-gal-card__meta">
                                            <span class="evt-status-inline min-w-0">
                                                <span class="evt-dot <?= $dotClass ?>"></span>
                                                <span class="st-text"><?= esc($statusWord) ?></span>
                                                <span class="sep">&middot;</span>
                                                <span class="type-text text-truncate"><?= esc($methodStr) ?></span>
                                            </span>
                                            <?php if (! empty($item['featured'])): ?>
                                                <span class="evt-gal-card__cert" title="Kelas Unggulan"><i class="fas fa-star"></i></span>
                                            <?php endif; ?>
                                        </div>

                                        <h2 class="evt-gal-card__title" title="<?= esc($item['name'] ?? '') ?>">
                                            <a href="<?= esc($clsUrl, 'attr') ?>"><?= esc($item['name'] ?? '-') ?></a>
                                        </h2>

                                        <div class="evt-gal-card__facts">
                                            <div class="evt-gal-card__fact" title="<?= esc($item['course_title'] ?? '') ?>">
                                                <i class="fas fa-book-open text-primary"></i>
                                                <span class="text-truncate"><?= esc($item['course_title'] ?? 'Course PBJ') ?></span>
                                            </div>
                                            <div class="evt-gal-card__fact">
                                                <i class="far fa-calendar-alt text-success"></i>
                                                <span class="text-truncate"><?= esc($dateLabel) ?> &middot; <?= esc($trainerFirst) ?></span>
                                            </div>
                                        </div>

                                        <?php if ($cap > 0): ?>
                                            <div class="evt-gal-microbar" aria-hidden="true">
                                                <div class="evt-gal-microbar__fill <?= $quotaPct >= 90 ? 'is-full' : '' ?>" style="width: <?= $quotaPct ?>%;"></div>
                                            </div>
                                        <?php endif; ?>

                                        <div class="evt-gal-card__footer">
                                            <span class="evt-gal-card__quota"><?= esc($quotaLabel) ?></span>
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <?= view('landing/components/bookmark_button', [
                                                    'type'     => 'learning_class',
                                                    'id'       => (int) ($item['id'] ?? 0),
                                                    'title'    => $item['name'] ?? null,
                                                    'size'     => 'sm',
                                                    'iconOnly' => true,
                                                ]) ?>
                                                <a href="<?= esc($clsUrl, 'attr') ?>" class="evt-gal-cta <?= ! $canReg ? 'is-outline' : 'is-primary' ?>">
                                                    <span><?= ! $canReg ? 'Detail' : 'Daftar' ?></span>
                                                    <i class="fas fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            </div>

                        <?php elseif ($catalogType === 'courses'):
                            $crsUrl   = route_to($detailRoute, $item['slug']);
                            $crsCover = $resolveMediaUrl($item['cover_url'] ?? '');
                            $lvlRaw   = strtolower((string) ($item['level'] ?? 'basic'));
                            $lvlLabel = ['basic' => 'Dasar', 'intermediate' => 'Menengah', 'advanced' => 'Lanjutan'][$lvlRaw] ?? ucfirst($lvlRaw);
                            $durLabel = $formatDuration($item['duration_minutes'] ?? 0);
                        ?>
                            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                                <article class="evt-gal-card evt-gal-card--compact evt-gal-card--open">
                                    <a href="<?= esc($crsUrl, 'attr') ?>" class="evt-gal-card__media">
                                        <?php if ($crsCover): ?>
                                            <img src="<?= esc($crsCover) ?>" alt="<?= esc($item['title'] ?? '') ?>" loading="lazy"
                                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                            <div class="lrn-gal-media--fallback lrn-gal-media--course" style="display: none;">
                                                <i class="fas fa-book-open"></i>
                                                <span><?= esc($item['title'] ?? 'Course PBJ') ?></span>
                                            </div>
                                        <?php else: ?>
                                            <div class="lrn-gal-media--fallback lrn-gal-media--course">
                                                <i class="fas fa-book-open"></i>
                                                <span><?= esc($item['title'] ?? 'Course PBJ') ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </a>

                                    <div class="evt-gal-card__body">
                                        <div class="evt-gal-card__meta">
                                            <span class="evt-status-inline min-w-0">
                                                <span class="evt-dot is-blue"></span>
                                                <span class="st-text"><?= esc($lvlLabel) ?></span>
                                                <span class="sep">&middot;</span>
                                                <span class="type-text text-truncate"><?= esc($durLabel) ?></span>
                                            </span>
                                            <?php if (! empty($item['featured'])): ?>
                                                <span class="evt-gal-card__cert" title="Course Unggulan"><i class="fas fa-star"></i></span>
                                            <?php endif; ?>
                                        </div>

                                        <h2 class="evt-gal-card__title" title="<?= esc($item['title'] ?? '') ?>">
                                            <a href="<?= esc($crsUrl, 'attr') ?>"><?= esc($item['title'] ?? '-') ?></a>
                                        </h2>

                                        <div class="evt-gal-card__facts">
                                            <div class="evt-gal-card__fact" title="<?= esc($item['program_title'] ?? '') ?>">
                                                <i class="fas fa-layer-group text-primary"></i>
                                                <span class="text-truncate"><?= esc($item['program_title'] ?? 'Program PBJ') ?></span>
                                            </div>
                                            <?php if (! empty($item['summary'])): ?>
                                                <div class="evt-gal-card__fact">
                                                    <i class="fas fa-align-left text-info"></i>
                                                    <span class="text-truncate"><?= esc($item['summary']) ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="evt-gal-card__footer">
                                            <span class="evt-gal-card__quota"><?= esc($durLabel) ?></span>
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <?= view('landing/components/bookmark_button', [
                                                    'type'     => 'course',
                                                    'id'       => (int) ($item['id'] ?? 0),
                                                    'title'    => $item['title'] ?? null,
                                                    'size'     => 'sm',
                                                    'iconOnly' => true,
                                                ]) ?>
                                                <a href="<?= esc($crsUrl, 'attr') ?>" class="evt-gal-cta is-primary">
                                                    <span>Detail</span>
                                                    <i class="fas fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            </div>

                        <?php elseif ($catalogType === 'trainers'):
                            $trSlug   = ! empty($item['username']) ? (string) $item['username'] : (string) $item['id'];
                            $trUrl    = route_to($detailRoute, $trSlug);
                            $trName   = (string) ($item['name'] ?: $item['username'] ?: 'Pengajar PBJ');
                            $isAsn    = ($item['profile_type'] ?? '') === 'asn';
                            $profTxt  = $isAsn ? 'ASN Pemerintah' : 'Praktisi PBJ';
                            $avatar   = $resolveMediaUrl($item['avatar_url'] ?? '');
                            $parts    = preg_split('/\s+/', trim($trName)) ?: [];
                            $init     = strtoupper(mb_substr($parts[0] ?? 'P', 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
                        ?>
                            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                                <article class="evt-gal-card evt-gal-card--compact evt-gal-card--open">
                                    <a href="<?= esc($trUrl, 'attr') ?>" class="evt-gal-card__media">
                                        <?php if ($avatar): ?>
                                            <img src="<?= esc($avatar) ?>" alt="<?= esc($trName) ?>" loading="lazy"
                                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                            <div class="lrn-gal-media--fallback" style="display: none;">
                                                <strong style="font-size: 28px; color: #fbbf24;"><?= esc($init) ?></strong>
                                                <span><?= esc($profTxt) ?></span>
                                            </div>
                                        <?php else: ?>
                                            <div class="lrn-gal-media--fallback">
                                                <strong style="font-size: 28px; color: #fbbf24;"><?= esc($init) ?></strong>
                                                <span><?= esc($profTxt) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </a>

                                    <div class="evt-gal-card__body">
                                        <div class="evt-gal-card__meta">
                                            <span class="evt-status-inline">
                                                <span class="evt-dot is-green"></span>
                                                <span class="st-text">Aktif</span>
                                                <span class="sep">&middot;</span>
                                                <span class="type-text"><?= esc($profTxt) ?></span>
                                            </span>
                                        </div>

                                        <h2 class="evt-gal-card__title" title="<?= esc($trName) ?>">
                                            <a href="<?= esc($trUrl, 'attr') ?>"><?= esc($trName) ?></a>
                                        </h2>

                                        <div class="evt-gal-card__facts">
                                            <div class="evt-gal-card__fact">
                                                <i class="fas fa-chalkboard-teacher text-primary"></i>
                                                <span><?= (int) ($item['total_classes'] ?? 0) ?> Kelas &middot; <?= (int) ($item['total_courses'] ?? 0) ?> Course</span>
                                            </div>
                                            <div class="evt-gal-card__fact">
                                                <i class="fas fa-users text-success"></i>
                                                <span><?= number_format((int) ($item['total_students'] ?? 0)) ?> Peserta Didik</span>
                                            </div>
                                        </div>

                                        <div class="evt-gal-card__footer">
                                            <span class="evt-gal-card__quota">Fasilitator PBJ</span>
                                            <a href="<?= esc($trUrl, 'attr') ?>" class="evt-gal-cta is-primary">
                                                <span>Profil</span>
                                                <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            </div>

                        <?php else: // PROGRAMS
                            $progUrl   = route_to($detailRoute, $item['slug']);
                            $progCover = $resolveMediaUrl($item['cover_url'] ?? '');
                            $cCount    = (int) ($item['course_count'] ?? 0);
                            $clCount   = (int) ($item['class_count'] ?? 0);
                            $enCount   = (int) ($item['enrolled_count'] ?? 0);
                        ?>
                            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                                <article class="evt-gal-card evt-gal-card--compact evt-gal-card--open">
                                    <a href="<?= esc($progUrl, 'attr') ?>" class="evt-gal-card__media">
                                        <?php if ($progCover): ?>
                                            <img src="<?= esc($progCover) ?>" alt="<?= esc($item['title'] ?? '') ?>" loading="lazy"
                                                 onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                            <div class="lrn-gal-media--fallback lrn-gal-media--program" style="display: none;">
                                                <i class="fas fa-layer-group"></i>
                                                <span><?= esc($item['title'] ?? 'Program PBJ') ?></span>
                                            </div>
                                        <?php else: ?>
                                            <div class="lrn-gal-media--fallback lrn-gal-media--program">
                                                <i class="fas fa-layer-group"></i>
                                                <span><?= esc($item['title'] ?? 'Program PBJ') ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </a>

                                    <div class="evt-gal-card__body">
                                        <div class="evt-gal-card__meta">
                                            <span class="evt-status-inline">
                                                <span class="evt-dot is-green"></span>
                                                <span class="st-text">Program</span>
                                                <span class="sep">&middot;</span>
                                                <span class="type-text"><?= number_format($cCount) ?> Course</span>
                                            </span>
                                            <?php if (! empty($item['featured'])): ?>
                                                <span class="evt-gal-card__cert" title="Kurikulum Unggulan"><i class="fas fa-star"></i></span>
                                            <?php endif; ?>
                                        </div>

                                        <h2 class="evt-gal-card__title" title="<?= esc($item['title'] ?? '') ?>">
                                            <a href="<?= esc($progUrl, 'attr') ?>"><?= esc($item['title'] ?? '-') ?></a>
                                        </h2>

                                        <div class="evt-gal-card__facts">
                                            <div class="evt-gal-card__fact">
                                                <i class="fas fa-chalkboard-teacher text-primary"></i>
                                                <span><?= number_format($clCount) ?> Batch Kelas</span>
                                            </div>
                                            <?php if (! empty($item['summary'])): ?>
                                                <div class="evt-gal-card__fact">
                                                    <i class="fas fa-align-left text-info"></i>
                                                    <span class="text-truncate"><?= esc($item['summary']) ?></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <div class="evt-gal-card__footer">
                                            <span class="evt-gal-card__quota"><?= number_format($enCount) ?> Peserta</span>
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <?= view('landing/components/bookmark_button', [
                                                    'type'     => 'program',
                                                    'id'       => (int) ($item['id'] ?? 0),
                                                    'title'    => $item['title'] ?? null,
                                                    'size'     => 'sm',
                                                    'iconOnly' => true,
                                                ]) ?>
                                                <a href="<?= esc($progUrl, 'attr') ?>" class="evt-gal-cta is-primary">
                                                    <span>Lihat</span>
                                                    <i class="fas fa-arrow-right"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        <?php endif; ?>

                    <?php endforeach; ?>
                </div>

                <!-- Centered Event-Aligned Pagination -->
                <?php if ($pager && $totalItems > 0): ?>
                    <div class="berita-pagination mt-4">
                        <div class="berita-pagination__info">
                            Halaman <strong><?= $currentPage ?></strong> dari <strong><?= $totalPages ?></strong> &middot; <strong><?= number_format($totalItems) ?></strong> <?= esc($heroMeta['unit']) ?>
                        </div>
                        <nav class="berita-pagination__list" aria-label="Navigasi halaman <?= esc($heroMeta['shortTitle']) ?>">
                            <a href="<?= esc($pager->getPageURI(max(1, $currentPage - 1), $pagerGroup), 'attr') ?>"
                               class="berita-pgbtn <?= $currentPage <= 1 ? 'is-disabled' : '' ?>"
                               aria-label="Sebelumnya"
                               <?= $currentPage <= 1 ? 'aria-disabled="true"' : '' ?>>
                                <i class="fas fa-chevron-left"></i>
                                <span class="d-none d-sm-inline">Sebelumnya</span>
                            </a>

                            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                                <?php if ($p === 1 || $p === $totalPages || ($p >= $currentPage - 1 && $p <= $currentPage + 1)): ?>
                                    <a href="<?= esc($pager->getPageURI($p, $pagerGroup), 'attr') ?>"
                                       class="berita-pgbtn <?= $p === $currentPage ? 'is-active' : '' ?>">
                                        <?= $p ?>
                                    </a>
                                <?php elseif ($p === 2 && $currentPage > 3): ?>
                                    <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                                <?php elseif ($p === $totalPages - 1 && $currentPage < $totalPages - 2): ?>
                                    <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                                <?php endif; ?>
                            <?php endfor; ?>

                            <a href="<?= esc($pager->getPageURI(min($totalPages, $currentPage + 1), $pagerGroup), 'attr') ?>"
                               class="berita-pgbtn <?= $currentPage >= $totalPages ? 'is-disabled' : '' ?>"
                               aria-label="Berikutnya"
                               <?= $currentPage >= $totalPages ? 'aria-disabled="true"' : '' ?>>
                                <span class="d-none d-sm-inline">Berikutnya</span>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </nav>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Unified Bottom CTA -->
        <div class="berita-cta mt-4">
            <div class="berita-cta__content">
                <span class="berita-cta__badge"><i class="fas fa-graduation-cap"></i> Arena Belajar PBJ</span>
                <h2 class="berita-cta__title"><?= $isLoggedIn ? 'Lanjutkan Progres Pelatihan Anda' : 'Bergabung dalam Ekosistem Belajar PBJ Lampung' ?></h2>
                <p class="berita-cta__desc mb-0">
                    <?= $isLoggedIn
                        ? 'Kelola kelas yang sedang Anda ikuti dan pantau status kelulusan di Workspace.'
                        : 'Masuk atau daftar akun sekarang untuk mengakses seluruh kelas pelatihan dan e-sertifikat.' ?>
                </p>
            </div>
            <div class="berita-cta__actions">
                <?php if ($isLoggedIn): ?>
                    <a href="<?= site_url('workspace/learning') ?>" class="berita-cta__btn berita-cta__btn--primary">
                        <i class="fas fa-laptop-code"></i> Workspace Belajar
                    </a>
                <?php else: ?>
                    <a href="<?= site_url('login') ?>" class="berita-cta__btn berita-cta__btn--primary">
                        <i class="fas fa-sign-in-alt"></i> Masuk Akun
                    </a>
                    <a href="<?= site_url('register') ?>" class="berita-cta__btn berita-cta__btn--outline">
                        <i class="fas fa-user-plus"></i> Daftar Gratis
                    </a>
                <?php endif; ?>
            </div>
        </div>

    </div>
</section>

<script>
(function () {
    if (window.__lrnAjaxPagerBound) return;
    window.__lrnAjaxPagerBound = true;

    async function swapZoneFromUrl(url, zoneId, pushHistory) {
        var zone = document.getElementById(zoneId);
        if (!zone) {
            window.location.href = url;
            return;
        }

        var savedScrollY = window.scrollY || window.pageYOffset || 0;
        zone.classList.add('is-loading');

        try {
            var fetchUrl = url.split('#')[0];
            var res = await fetch(fetchUrl, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin'
            });
            if (!res.ok) throw new Error('HTTP ' + res.status);
            var htmlText = await res.text();
            var doc = new DOMParser().parseFromString(htmlText, 'text/html');
            var incoming = doc.getElementById(zoneId);
            if (!incoming) {
                window.location.href = url;
                return;
            }
            zone.innerHTML = incoming.innerHTML;
            if (pushHistory) {
                window.history.pushState({ lrnZone: zoneId, url: url }, '', fetchUrl);
            }
            window.scrollTo({ top: savedScrollY, behavior: 'auto' });
        } catch (err) {
            window.location.href = url;
        } finally {
            zone.classList.remove('is-loading');
        }
    }

    document.addEventListener('click', function (e) {
        var link = e.target.closest('[data-lrn-ajax-zone] .berita-pagination a.berita-pgbtn');
        if (!link) return;
        if (link.classList.contains('is-disabled') || link.classList.contains('is-active') || link.getAttribute('aria-disabled') === 'true') {
            e.preventDefault();
            return;
        }
        var zone = link.closest('[data-lrn-ajax-zone]');
        if (!zone) return;
        var href = link.getAttribute('href');
        if (!href) return;
        e.preventDefault();
        swapZoneFromUrl(href, zone.getAttribute('data-lrn-ajax-zone'), true);
    });

    window.addEventListener('popstate', function () {
        if (document.querySelector('[data-lrn-ajax-zone]')) {
            window.location.reload();
        }
    });
})();
</script>

<?= $this->endSection() ?>
