<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-learning.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-learning.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-learning.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$q                 = (string) ($q ?? '');
$stats             = $stats ?? [];
$activeClasses     = $activeClasses ?? [];
$featuredPrograms  = $featuredPrograms ?? [];
$featuredCourses   = $featuredCourses ?? [];
$featuredTrainers  = $featuredTrainers ?? [];

$classPagination   = $classPagination ?? ['page' => 1, 'per_page' => 12, 'total_items' => count($activeClasses), 'total_pages' => 1];
$programPagination = $programPagination ?? ['page' => 1, 'per_page' => 4, 'total_items' => count($featuredPrograms), 'total_pages' => 1];
$coursePagination  = $coursePagination ?? ['page' => 1, 'per_page' => 4, 'total_items' => count($featuredCourses), 'total_pages' => 1];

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
        return $jp . ' JP (' . (int) floor($m / 60) . ' Jam)';
    }
    return $m . ' Menit';
};

$baseParams = array_filter([
    'q'            => $q !== '' ? $q : null,
    'page_class'   => (int) $classPagination['page'] > 1 ? (int) $classPagination['page'] : null,
    'page_program' => (int) $programPagination['page'] > 1 ? (int) $programPagination['page'] : null,
    'page_course'  => (int) $coursePagination['page'] > 1 ? (int) $coursePagination['page'] : null,
], static fn($v) => $v !== null && $v !== '');

$buildSectionUrl = static function (string $param, int $targetPage, string $hash) use ($baseParams): string {
    $params = $baseParams;
    if ($targetPage <= 1) {
        unset($params[$param]);
    } else {
        $params[$param] = $targetPage;
    }
    $qs = http_build_query($params);
    return site_url('arena-belajar') . ($qs !== '' ? '?' . $qs : '') . '#' . $hash;
};

$renderAjaxPager = static function (array $pg, string $paramName, string $zoneId, string $unitLabel) use ($buildSectionUrl): void {
    $currentPage = (int) ($pg['page'] ?? 1);
    $totalPages  = max(1, (int) ($pg['total_pages'] ?? 1));
    $totalItems  = (int) ($pg['total_items'] ?? 0);
    if ($totalItems <= 0) {
        return;
    }
    ?>
    <div class="berita-pagination mt-4">
        <div class="berita-pagination__info">
            Halaman <strong><?= $currentPage ?></strong> dari <strong><?= $totalPages ?></strong> &middot; <strong><?= number_format($totalItems) ?></strong> <?= esc($unitLabel) ?>
        </div>
        <nav class="berita-pagination__list" aria-label="Navigasi halaman <?= esc($unitLabel) ?>">
            <a href="<?= esc($buildSectionUrl($paramName, max(1, $currentPage - 1), $zoneId), 'attr') ?>"
               class="berita-pgbtn <?= $currentPage <= 1 ? 'is-disabled' : '' ?>"
               aria-label="Sebelumnya"
               <?= $currentPage <= 1 ? 'aria-disabled="true"' : '' ?>>
                <i class="fas fa-chevron-left"></i>
                <span class="d-none d-sm-inline">Sebelumnya</span>
            </a>

            <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                <?php if ($p === 1 || $p === $totalPages || ($p >= $currentPage - 1 && $p <= $currentPage + 1)): ?>
                    <a href="<?= esc($buildSectionUrl($paramName, $p, $zoneId), 'attr') ?>"
                       class="berita-pgbtn <?= $p === $currentPage ? 'is-active' : '' ?>">
                        <?= $p ?>
                    </a>
                <?php elseif ($p === 2 && $currentPage > 3): ?>
                    <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                <?php elseif ($p === $totalPages - 1 && $currentPage < $totalPages - 2): ?>
                    <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                <?php endif; ?>
            <?php endfor; ?>

            <a href="<?= esc($buildSectionUrl($paramName, min($totalPages, $currentPage + 1), $zoneId), 'attr') ?>"
               class="berita-pgbtn <?= $currentPage >= $totalPages ? 'is-disabled' : '' ?>"
               aria-label="Berikutnya"
               <?= $currentPage >= $totalPages ? 'aria-disabled="true"' : '' ?>>
                <span class="d-none d-sm-inline">Berikutnya</span>
                <i class="fas fa-chevron-right"></i>
            </a>
        </nav>
    </div>
    <?php
};

$totalClassesAll  = (int) ($classPagination['total_items'] ?? ($stats['classes_count'] ?? count($activeClasses)));
$totalProgramsAll = (int) ($programPagination['total_items'] ?? ($stats['programs_count'] ?? count($featuredPrograms)));
$totalCoursesAll  = (int) ($coursePagination['total_items'] ?? ($stats['courses_count'] ?? count($featuredCourses)));
$totalTrainersAll = (int) ($stats['trainers_count'] ?? count($featuredTrainers));
?>

<section class="evt-main-section evt-gallery-section evt-gallery-section--compact" id="lrn-gallery-section">
    <div class="container">

        <!-- Clean Editorial Header (Event Theme Benchmark: Collapses on < 768px leaving Inline Search at top) -->
        <div class="evt-gal-head evt-gal-head--compact">
            <nav class="news-detail-breadcrumb-clean mb-1" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
                <span class="sep">/</span>
                <span class="current">Arena Belajar</span>
            </nav>

            <div class="row align-items-end justify-content-between g-3">
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap align-items-baseline gap-2 gap-md-3">
                        <?php $lrnBanner = \App\Services\Landing\LandingChromeService::getPageBanner('learning'); ?>
                        <h1 class="evt-gal-head__title">
                            <?= ! empty($lrnBanner['hero_title']) ? strip_tags((string) $lrnBanner['hero_title'], '<span><br><strong><em>') : 'Arena Belajar &amp; Kompetensi <span>PBJ Lampung</span>' ?>
                        </h1>
                        <span class="evt-gal-head__count">
                            <span class="evt-dot is-green"></span>
                            <?= number_format($totalClassesAll) ?> kelas &middot;
                            <?= number_format($totalProgramsAll) ?> program &middot;
                            <?= number_format($totalCoursesAll) ?> course
                        </span>
                    </div>
                    <p class="evt-gal-head__lead mb-0">
                        <?= esc(! empty($lrnBanner['hero_subtitle']) ? $lrnBanner['hero_subtitle'] : 'Pusat pembelajaran pengadaan barang/jasa berbasis LMS interaktif, batch kelas tatap muka maupun daring, program terstruktur, dan instruktur tersertifikat.') ?>
                    </p>
                </div>

                <div class="col-lg-5">
                    <form action="<?= site_url('arena-belajar') ?>" method="get" class="evt-inline-search ms-lg-auto" role="search" aria-label="Cari kelas, program, atau course PBJ">
                        <i class="fas fa-search evt-inline-search__icon" aria-hidden="true"></i>
                        <input type="text" name="q" value="<?= esc($q) ?>" placeholder="<?= esc(! empty($lrnBanner['search_placeholder']) ? $lrnBanner['search_placeholder'] : 'Cari kelas, kode batch, program, atau course...') ?>" aria-label="Kata kunci Arena Belajar">
                        <?php if ($q !== ''): ?>
                            <a href="<?= site_url('arena-belajar') ?>" class="evt-inline-search__clear" title="Hapus pencarian" aria-label="Hapus pencarian">
                                <i class="fas fa-times"></i>
                            </a>
                        <?php endif; ?>
                        <button type="submit" class="evt-inline-search__btn">Cari</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Single-Line Navigation Tabs (Matching Event Gallery) -->
        <div class="evt-gal-controls">
            <div class="evt-view-tabs lrn-gal-tabs" role="navigation" aria-label="Kategori Arena Belajar">
                <a href="<?= site_url('arena-belajar') ?>" class="evt-view-tab active">
                    <i class="fas fa-th-large"></i>
                    <span>Semua</span>
                    <span class="evt-tab-cnt"><?= number_format($totalClassesAll + $totalProgramsAll + $totalCoursesAll) ?></span>
                </a>
                <a href="<?= site_url('arena-belajar/kelas') ?>" class="evt-view-tab">
                    <i class="fas fa-chalkboard-teacher"></i>
                    <span>Kelas &amp; Batch</span>
                    <span class="evt-tab-cnt"><?= number_format($totalClassesAll) ?></span>
                </a>
                <a href="<?= site_url('arena-belajar/program') ?>" class="evt-view-tab">
                    <i class="fas fa-layer-group"></i>
                    <span>Program</span>
                    <span class="evt-tab-cnt"><?= number_format($totalProgramsAll) ?></span>
                </a>
                <a href="<?= site_url('arena-belajar/course') ?>" class="evt-view-tab">
                    <i class="fas fa-book-open"></i>
                    <span>Course</span>
                    <span class="evt-tab-cnt"><?= number_format($totalCoursesAll) ?></span>
                </a>
                <a href="<?= site_url('arena-belajar/pengajar') ?>" class="evt-view-tab">
                    <i class="fas fa-user-tie"></i>
                    <span>Pengajar</span>
                    <span class="evt-tab-cnt"><?= number_format($totalTrainersAll) ?></span>
                </a>
            </div>
        </div>

        <?php if ($q !== ''): ?>
            <div class="alert alert-info border-0 radius-12 d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3">
                <div class="text-sm fw-semibold">
                    <i class="fas fa-filter me-1"></i> Menampilkan hasil untuk kata kunci: <strong>&ldquo;<?= esc($q) ?>&rdquo;</strong>
                </div>
                <a href="<?= site_url('arena-belajar') ?>" class="lrn-btn lrn-btn--sm lrn-btn--neutral">
                    <i class="fas fa-times"></i> Reset Pencarian
                </a>
            </div>
        <?php endif; ?>

        <!-- ================================================================
             SECTION 1: KELAS & BATCH (12 ITEMS / 4x3 GRID + AJAX PAGINATION)
             ================================================================ -->
        <div class="lrn-sec-block lrn-ajax-zone" id="sec-classes" data-lrn-ajax-zone="sec-classes">
            <div class="lrn-sec-head">
                <div>
                    <span class="lrn-sec-head__kicker"><i class="fas fa-chalkboard"></i> Prioritas Pendaftaran</span>
                    <h2 class="lrn-sec-head__title">Kelas &amp; Batch Siap Daftar</h2>
                    <p class="lrn-sec-head__sub">Pilih jadwal kelas aktif atau terjadwal, kuota peserta tersedia, dan langsung mendaftar.</p>
                </div>
                <div class="lrn-sec-head__right">
                    <span class="lrn-sec-head__count"><?= number_format((int) $classPagination['total_items']) ?> Kelas</span>
                    <a href="<?= site_url('arena-belajar/kelas') ?>" class="lrn-btn lrn-btn--sm lrn-btn--soft">
                        Lihat Katalog <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <?php if (empty($activeClasses)): ?>
                <div class="berita-empty my-2">
                    <div class="berita-empty__icon"><i class="fas fa-chalkboard-teacher"></i></div>
                    <h3 class="berita-empty__title">Belum Ada Kelas Aktif</h3>
                    <p class="berita-empty__desc">Tidak ada batch kelas yang cocok saat ini. Silakan lihat katalog program atau ubah kata kunci pencarian.</p>
                </div>
            <?php else: ?>
                <div class="row evt-gal-grid evt-gal-grid--compact">
                    <?php foreach ($activeClasses as $cls):
                        $clsCode    = (string) ($cls['code'] ?? $cls['id']);
                        $clsUrl     = site_url('arena-belajar/kelas/' . $clsCode);
                        $clsCover   = $resolveMediaUrl(! empty($cls['cover_url']) ? $cls['cover_url'] : ($cls['course_cover_url'] ?? ''));
                        $cap        = (int) ($cls['capacity'] ?? 0);
                        $enrolled   = (int) ($cls['enrolled_count'] ?? 0);
                        $clsWin     = \App\Services\LearningService::evaluateClassWindow($cls, $enrolled);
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

                        $startTs   = ! empty($cls['start_at']) ? strtotime((string) $cls['start_at']) : false;
                        $dayStr    = $startTs ? date('d', $startTs) : date('d');
                        $monStr    = $startTs ? ($idMonths[(int) date('n', $startTs)] ?? date('M', $startTs)) : ($idMonths[(int) date('n')] ?? 'NOW');
                        $dateLabel = $startTs ? date('d M Y', $startTs) : 'Jadwal Fleksibel';
                        $methodStr = ! empty($cls['delivery_mode']) ? ucfirst((string) $cls['delivery_mode']) : 'LMS Blended';
                        $trainerFirst = ! empty($cls['trainers'][0]['name']) ? (string) $cls['trainers'][0]['name'] : 'Tim Instruktur PBJ';
                        $quotaLabel = $cap > 0 ? ($remaining > 0 ? 'Sisa ' . number_format($remaining) . ' Kursi' : 'Kuota Penuh') : 'Kuota Terbuka';
                    ?>
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                            <article class="evt-gal-card evt-gal-card--compact <?= $cardTone ?>">
                                <a href="<?= esc($clsUrl, 'attr') ?>" class="evt-gal-card__media">
                                    <?php if ($clsCover): ?>
                                        <img src="<?= esc($clsCover) ?>"
                                             alt="<?= esc($cls['name'] ?? 'Kelas PBJ') ?>"
                                             loading="lazy"
                                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                        <div class="evt-card-placeholder evt-card-placeholder--compact evt-card-placeholder--modern" style="display: none;">
                                            <div class="evt-card-placeholder__orb evt-card-placeholder__orb--a"></div>
                                            <div class="evt-card-placeholder__orb evt-card-placeholder__orb--b"></div>
                                            <div class="evt-gal-date" aria-hidden="true">
                                                <span class="day"><?= esc($dayStr) ?></span>
                                                <span class="mon"><?= esc($monStr) ?></span>
                                            </div>
                                            <div class="evt-card-placeholder__icon"><i class="fas fa-chalkboard-teacher"></i></div>
                                            <strong class="evt-card-placeholder__brand"><?= esc($clsCode) ?></strong>
                                            <small class="evt-card-placeholder__sub"><?= esc($methodStr) ?></small>
                                        </div>
                                    <?php else: ?>
                                        <div class="evt-card-placeholder evt-card-placeholder--compact evt-card-placeholder--modern">
                                            <div class="evt-card-placeholder__orb evt-card-placeholder__orb--a"></div>
                                            <div class="evt-card-placeholder__orb evt-card-placeholder__orb--b"></div>
                                            <div class="evt-gal-date" aria-hidden="true">
                                                <span class="day"><?= esc($dayStr) ?></span>
                                                <span class="mon"><?= esc($monStr) ?></span>
                                            </div>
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
                                        <?php if (! empty($cls['featured'])): ?>
                                            <span class="evt-gal-card__cert" title="Kelas Unggulan"><i class="fas fa-star"></i></span>
                                        <?php endif; ?>
                                    </div>

                                    <h3 class="evt-gal-card__title" title="<?= esc($cls['name'] ?? 'Kelas PBJ') ?>">
                                        <a href="<?= esc($clsUrl, 'attr') ?>">
                                            <?= esc($cls['name'] ?? 'Kelas PBJ') ?>
                                        </a>
                                    </h3>

                                    <div class="evt-gal-card__facts">
                                        <div class="evt-gal-card__fact" title="<?= esc($cls['course_title'] ?? '') ?>">
                                            <i class="fas fa-book-open text-primary"></i>
                                            <span class="text-truncate"><?= esc($cls['course_title'] ?? 'Course PBJ') ?></span>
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
                                                'id'       => (int) $cls['id'],
                                                'title'    => $cls['name'] ?? null,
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
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php $renderAjaxPager($classPagination, 'page_class', 'sec-classes', 'kelas'); ?>
        </div>

        <!-- ================================================================
             SECTION 2: PROGRAM KURIKULUM (4 ITEMS PER PAGE + AJAX PAGINATION)
             ================================================================ -->
        <div class="lrn-sec-block lrn-ajax-zone" id="sec-programs" data-lrn-ajax-zone="sec-programs">
            <div class="lrn-sec-head">
                <div>
                    <span class="lrn-sec-head__kicker"><i class="fas fa-layer-group"></i> Kurikulum Terstruktur</span>
                    <h2 class="lrn-sec-head__title">Program Pengembangan Kompetensi</h2>
                    <p class="lrn-sec-head__sub">Rumpun program tematik yang menghimpun beberapa course dan batch pelatihan PBJ.</p>
                </div>
                <div class="lrn-sec-head__right">
                    <span class="lrn-sec-head__count"><?= number_format((int) $programPagination['total_items']) ?> Program</span>
                    <a href="<?= site_url('arena-belajar/program') ?>" class="lrn-btn lrn-btn--sm lrn-btn--soft">
                        Semua Program <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <?php if (empty($featuredPrograms)): ?>
                <div class="berita-empty my-2">
                    <div class="berita-empty__icon"><i class="fas fa-layer-group"></i></div>
                    <h3 class="berita-empty__title">Belum Ada Program Tersedia</h3>
                    <p class="berita-empty__desc">Tidak ada program yang sesuai dengan filter atau kata kunci pencarian Anda.</p>
                </div>
            <?php else: ?>
                <div class="row evt-gal-grid evt-gal-grid--compact">
                    <?php foreach ($featuredPrograms as $prog):
                        $progSlug  = (string) ($prog['slug'] ?? '');
                        $progUrl   = site_url('arena-belajar/program/' . $progSlug);
                        $progCover = $resolveMediaUrl($prog['cover_url'] ?? '');
                        $cCount    = (int) ($prog['course_count'] ?? 0);
                        $clCount   = (int) ($prog['class_count'] ?? 0);
                        $enCount   = (int) ($prog['enrolled_count'] ?? 0);
                        $tierLabel = ! empty($prog['level']) ? ucfirst((string) $prog['level']) : 'Program PBJ';
                    ?>
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                            <article class="evt-gal-card evt-gal-card--compact evt-gal-card--open">
                                <a href="<?= esc($progUrl, 'attr') ?>" class="evt-gal-card__media">
                                    <?php if ($progCover): ?>
                                        <img src="<?= esc($progCover) ?>"
                                             alt="<?= esc($prog['title'] ?? 'Program PBJ') ?>"
                                             loading="lazy"
                                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                        <div class="lrn-gal-media--fallback lrn-gal-media--program" style="display: none;">
                                            <i class="fas fa-layer-group"></i>
                                            <span><?= esc($prog['title'] ?? 'Program PBJ') ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="lrn-gal-media--fallback lrn-gal-media--program">
                                            <i class="fas fa-layer-group"></i>
                                            <span><?= esc($prog['title'] ?? 'Program PBJ') ?></span>
                                        </div>
                                    <?php endif; ?>
                                </a>

                                <div class="evt-gal-card__body">
                                    <div class="evt-gal-card__meta">
                                        <span class="evt-status-inline min-w-0">
                                            <span class="evt-dot is-green"></span>
                                            <span class="st-text">Aktif</span>
                                            <span class="sep">&middot;</span>
                                            <span class="type-text text-truncate"><?= esc($tierLabel) ?></span>
                                        </span>
                                        <?php if (! empty($prog['featured'])): ?>
                                            <span class="evt-gal-card__cert" title="Program Unggulan"><i class="fas fa-star"></i></span>
                                        <?php endif; ?>
                                    </div>

                                    <h3 class="evt-gal-card__title" title="<?= esc($prog['title'] ?? 'Program PBJ') ?>">
                                        <a href="<?= esc($progUrl, 'attr') ?>">
                                            <?= esc($prog['title'] ?? 'Program PBJ') ?>
                                        </a>
                                    </h3>

                                    <div class="evt-gal-card__facts">
                                        <div class="evt-gal-card__fact">
                                            <i class="fas fa-book-open text-primary"></i>
                                            <span><?= number_format($cCount) ?> Course &middot; <?= number_format($clCount) ?> Kelas</span>
                                        </div>
                                        <?php if (! empty($prog['summary'])): ?>
                                            <div class="evt-gal-card__fact" title="<?= esc($prog['summary']) ?>">
                                                <i class="fas fa-align-left text-info"></i>
                                                <span class="text-truncate"><?= esc($prog['summary']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="evt-gal-card__footer">
                                        <span class="evt-gal-card__quota"><?= number_format($enCount) ?> Peserta</span>
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <?= view('landing/components/bookmark_button', [
                                                'type'     => 'program',
                                                'id'       => (int) $prog['id'],
                                                'title'    => $prog['title'] ?? null,
                                                'size'     => 'sm',
                                                'iconOnly' => true,
                                            ]) ?>
                                            <a href="<?= esc($progUrl, 'attr') ?>" class="evt-gal-cta is-primary">
                                                <span>Jelajahi</span>
                                                <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php $renderAjaxPager($programPagination, 'page_program', 'sec-programs', 'program'); ?>
        </div>

        <!-- ================================================================
             SECTION 3: COURSE MANDIRI (4 ITEMS PER PAGE + AJAX PAGINATION)
             ================================================================ -->
        <div class="lrn-sec-block lrn-ajax-zone" id="sec-courses" data-lrn-ajax-zone="sec-courses">
            <div class="lrn-sec-head">
                <div>
                    <span class="lrn-sec-head__kicker"><i class="fas fa-book-open"></i> Modul Kompetensi</span>
                    <h2 class="lrn-sec-head__title">Katalog Course PBJ</h2>
                    <p class="lrn-sec-head__sub">Mata pelatihan tematik lengkap dengan silabus, estimasi JP, dan daftar batch kelas.</p>
                </div>
                <div class="lrn-sec-head__right">
                    <span class="lrn-sec-head__count"><?= number_format((int) $coursePagination['total_items']) ?> Course</span>
                    <a href="<?= site_url('arena-belajar/course') ?>" class="lrn-btn lrn-btn--sm lrn-btn--soft">
                        Semua Course <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <?php if (empty($featuredCourses)): ?>
                <div class="berita-empty my-2">
                    <div class="berita-empty__icon"><i class="fas fa-book-open"></i></div>
                    <h3 class="berita-empty__title">Belum Ada Course Tersedia</h3>
                    <p class="berita-empty__desc">Tidak ada course yang cocok dengan filter atau kata kunci pencarian Anda.</p>
                </div>
            <?php else: ?>
                <div class="row evt-gal-grid evt-gal-grid--compact">
                    <?php foreach ($featuredCourses as $crs):
                        $crsSlug   = (string) ($crs['slug'] ?? '');
                        $crsUrl    = site_url('arena-belajar/course/' . $crsSlug);
                        $crsCover  = $resolveMediaUrl($crs['cover_url'] ?? '');
                        $lvlRaw    = strtolower((string) ($crs['level'] ?? 'dasar'));
                        $lvlLabel  = ucfirst($lvlRaw);
                        $durLabel  = $formatDuration($crs['duration_minutes'] ?? 0);
                        $clCount   = (int) ($crs['class_count'] ?? 0);
                        $enCount   = (int) ($crs['enrolled_count'] ?? 0);
                        $dotClass  = $clCount > 0 ? 'is-green' : 'is-blue';
                        $cardTone  = $clCount > 0 ? 'evt-gal-card--open' : 'evt-gal-card--info';
                    ?>
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                            <article class="evt-gal-card evt-gal-card--compact <?= $cardTone ?>">
                                <a href="<?= esc($crsUrl, 'attr') ?>" class="evt-gal-card__media">
                                    <?php if ($crsCover): ?>
                                        <img src="<?= esc($crsCover) ?>"
                                             alt="<?= esc($crs['title'] ?? 'Course PBJ') ?>"
                                             loading="lazy"
                                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                        <div class="lrn-gal-media--fallback lrn-gal-media--course" style="display: none;">
                                            <i class="fas fa-book-open"></i>
                                            <span><?= esc($crs['title'] ?? 'Course PBJ') ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="lrn-gal-media--fallback lrn-gal-media--course">
                                            <i class="fas fa-book-open"></i>
                                            <span><?= esc($crs['title'] ?? 'Course PBJ') ?></span>
                                        </div>
                                    <?php endif; ?>
                                </a>

                                <div class="evt-gal-card__body">
                                    <div class="evt-gal-card__meta">
                                        <span class="evt-status-inline min-w-0">
                                            <span class="evt-dot <?= $dotClass ?>"></span>
                                            <span class="st-text"><?= esc($lvlLabel) ?></span>
                                            <span class="sep">&middot;</span>
                                            <span class="type-text text-truncate"><?= esc($durLabel) ?></span>
                                        </span>
                                        <?php if (! empty($crs['featured'])): ?>
                                            <span class="evt-gal-card__cert" title="Course Unggulan"><i class="fas fa-star"></i></span>
                                        <?php endif; ?>
                                    </div>

                                    <h3 class="evt-gal-card__title" title="<?= esc($crs['title'] ?? 'Course PBJ') ?>">
                                        <a href="<?= esc($crsUrl, 'attr') ?>">
                                            <?= esc($crs['title'] ?? 'Course PBJ') ?>
                                        </a>
                                    </h3>

                                    <div class="evt-gal-card__facts">
                                        <div class="evt-gal-card__fact" title="<?= esc($crs['program_title'] ?? '') ?>">
                                            <i class="fas fa-layer-group text-primary"></i>
                                            <span class="text-truncate"><?= esc($crs['program_title'] ?? 'Program PBJ') ?></span>
                                        </div>
                                        <div class="evt-gal-card__fact">
                                            <i class="fas fa-chalkboard text-success"></i>
                                            <span><?= $clCount > 0 ? number_format($clCount) . ' Kelas Tersedia' : 'Modul Kurikulum' ?></span>
                                        </div>
                                    </div>

                                    <div class="evt-gal-card__footer">
                                        <span class="evt-gal-card__quota"><?= number_format($enCount) ?> Alumni/Peserta</span>
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <?= view('landing/components/bookmark_button', [
                                                'type'     => 'course',
                                                'id'       => (int) $crs['id'],
                                                'title'    => $crs['title'] ?? null,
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
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php $renderAjaxPager($coursePagination, 'page_course', 'sec-courses', 'course'); ?>
        </div>

        <!-- ================================================================
             COMPACT STRIP: PENGAJAR TERSERTIFIKASI & 4 PILAR JALUR BELAJAR
             ================================================================ -->
        <?php if (! empty($featuredTrainers)): ?>
            <div class="lrn-ref-block mt-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h2 class="evt-d-section-title mb-0">
                        <span class="ico"><i class="fas fa-user-tie"></i></span>
                        <span>Instruktur &amp; Widyaiswara PBJ</span>
                    </h2>
                    <a href="<?= site_url('arena-belajar/pengajar') ?>" class="text-xs fw-bold text-primary text-decoration-none">
                        Lihat Semua Pengajar <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="row g-2">
                    <?php foreach ($featuredTrainers as $tr):
                        $trName = (string) ($tr['name'] ?? 'Pengajar PBJ');
                        $trSlug = (string) ($tr['username'] ?? $tr['id']);
                        $trRole = strtoupper((string) ($tr['profile_type'] ?? 'Instruktur PBJ'));
                        $parts  = preg_split('/\s+/', trim($trName)) ?: [];
                        $init   = strtoupper(mb_substr($parts[0] ?? 'P', 0, 1) . (isset($parts[1]) ? mb_substr($parts[1], 0, 1) : ''));
                    ?>
                        <div class="col-12 col-sm-6 col-lg-3">
                            <a href="<?= site_url('arena-belajar/pengajar/' . urlencode($trSlug)) ?>" class="lrn-trainer-card">
                                <div class="lrn-trainer-card__avatar"><?= esc($init) ?></div>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="lrn-trainer-card__name"><?= esc($trName) ?></div>
                                    <div class="lrn-trainer-card__meta text-truncate"><?= esc($trRole) ?> &middot; <?= (int) ($tr['total_classes'] ?? 0) ?> Kelas</div>
                                </div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="lrn-ref-block mt-3">
            <?php $lrnRoadmap = \App\Services\Landing\LandingChromeService::getFeatureHighlights('roadmap_lkpp'); ?>
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="evt-d-section-title mb-0">
                    <span class="ico"><i class="fas fa-compass"></i></span>
                    <span><?= ! empty($lrnRoadmap) ? 'Roadmap &amp; Jenjang Kompetensi PBJ LKPP' : 'Jalur Pembelajaran PBJ' ?></span>
                </h2>
                <a href="<?= site_url('arena-belajar/course') ?>" class="text-xs fw-bold text-primary text-decoration-none">
                    Jelajahi Semua Course <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>
            <?php if (! empty($lrnRoadmap)):
                $rmThemes = [
                    ['card' => 'blue', 'dot' => 'is-blue'],
                    ['card' => 'green', 'dot' => 'is-green'],
                    ['card' => 'amber', 'dot' => 'is-amber'],
                    ['card' => 'indigo', 'dot' => 'is-blue'],
                ];
            ?>
                <div class="row g-2">
                    <?php foreach (array_slice($lrnRoadmap, 0, 4) as $rIdx => $rm):
                        $rt = $rmThemes[$rIdx % 4];
                        $rmUrl = ! empty($rm['link_url'])
                            ? (str_starts_with((string) $rm['link_url'], 'http') ? $rm['link_url'] : site_url(ltrim((string) $rm['link_url'], '/')))
                            : site_url('arena-belajar/course');
                    ?>
                        <div class="col-6 col-lg-3">
                            <a href="<?= esc($rmUrl, 'attr') ?>" class="lrn-pillar-card lrn-pillar-card--<?= esc($rt['card']) ?>">
                                <span class="evt-status-inline"><span class="evt-dot <?= esc($rt['dot']) ?>"></span><span class="type-text"><?= esc($rm['badge_text'] ?: ('Level ' . ($rIdx + 1))) ?></span></span>
                                <h3 class="lrn-pillar-card__title"><?= esc($rm['title'] ?? '') ?></h3>
                                <p class="lrn-pillar-card__sub"><?= esc(mb_strimwidth((string) ($rm['description'] ?: ($rm['subtitle'] ?? '')), 0, 82, '...')) ?></p>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="row g-2">
                    <div class="col-6 col-lg-3">
                        <a href="<?= site_url('arena-belajar/course?q=Perencanaan') ?>" class="lrn-pillar-card lrn-pillar-card--blue">
                            <span class="evt-status-inline"><span class="evt-dot is-blue"></span><span class="type-text">Pilar 1</span></span>
                            <h3 class="lrn-pillar-card__title">Perencanaan &amp; RUP</h3>
                            <p class="lrn-pillar-card__sub">Identifikasi kebutuhan, paket, HPS, dan SiRUP.</p>
                        </a>
                    </div>
                    <div class="col-6 col-lg-3">
                        <a href="<?= site_url('arena-belajar/course?q=Pemilihan') ?>" class="lrn-pillar-card lrn-pillar-card--green">
                            <span class="evt-status-inline"><span class="evt-dot is-green"></span><span class="type-text">Pilar 2</span></span>
                            <h3 class="lrn-pillar-card__title">Pemilihan Penyedia</h3>
                            <p class="lrn-pillar-card__sub">Tender, seleksi, pengadaan langsung, &amp; evaluasi.</p>
                        </a>
                    </div>
                    <div class="col-6 col-lg-3">
                        <a href="<?= site_url('arena-belajar/course?q=Kontrak') ?>" class="lrn-pillar-card lrn-pillar-card--amber">
                            <span class="evt-status-inline"><span class="evt-dot is-amber"></span><span class="type-text">Pilar 3</span></span>
                            <h3 class="lrn-pillar-card__title">Manajemen Kontrak</h3>
                            <p class="lrn-pillar-card__sub">SPPBJ, adendum, serah terima, dan mitigasi risiko.</p>
                        </a>
                    </div>
                    <div class="col-6 col-lg-3">
                        <a href="<?= site_url('arena-belajar/course?q=Katalog') ?>" class="lrn-pillar-card lrn-pillar-card--indigo">
                            <span class="evt-status-inline"><span class="evt-dot is-blue"></span><span class="type-text">Pilar 4</span></span>
                            <h3 class="lrn-pillar-card__title">E-Purchasing &amp; TKDN</h3>
                            <p class="lrn-pillar-card__sub">E-Katalog v6, PDN/TKDN, dan pengadaan digital.</p>
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <!-- Unified Event-Style CTA -->
        <div class="berita-cta mt-4">
            <div class="berita-cta__content">
                <span class="berita-cta__badge"><i class="fas fa-graduation-cap"></i> <?= esc(! empty($lrnBanner['cta_badge']) ? $lrnBanner['cta_badge'] : 'Pengembangan Kompetensi PBJ') ?></span>
                <h2 class="berita-cta__title"><?= esc(! empty($lrnBanner['cta_title']) ? $lrnBanner['cta_title'] : 'Siap Memulai Pelatihan & Uji Kompetensi?') ?></h2>
                <p class="berita-cta__desc mb-0">
                    <?= esc(! empty($lrnBanner['cta_lead']) ? $lrnBanner['cta_lead'] : (session()->get('isLoggedIn')
                        ? 'Kelola progres belajar, akses materi kelas aktif, dan unduh e-sertifikat resmi langsung dari Workspace Anda.'
                        : 'Masuk atau daftar akun gratis untuk mengikuti kelas pelatihan, kuis interaktif, dan mendapatkan e-sertifikat.')) ?>
                </p>
            </div>
            <div class="berita-cta__actions">
                <?php if (session()->get('isLoggedIn')):
                    $lrnSUrlLogged = ! empty($lrnBanner['cta_secondary_btn_url']) ? (string) $lrnBanner['cta_secondary_btn_url'] : 'event';
                ?>
                    <a href="<?= site_url('workspace/learning') ?>" class="berita-cta__btn berita-cta__btn--primary">
                        <i class="fas fa-laptop-code"></i> Workspace Belajar
                    </a>
                    <?php if (! empty($lrnBanner['cta_secondary_btn_text'])): ?>
                        <a href="<?= esc(str_starts_with($lrnSUrlLogged, 'http') ? $lrnSUrlLogged : site_url(ltrim($lrnSUrlLogged, '/')), 'attr') ?>" class="berita-cta__btn berita-cta__btn--outline">
                            <i class="fas fa-arrow-right"></i> <?= esc($lrnBanner['cta_secondary_btn_text']) ?>
                        </a>
                    <?php endif; ?>
                <?php else:
                    $lrnPUrl = ! empty($lrnBanner['cta_primary_btn_url']) ? (string) $lrnBanner['cta_primary_btn_url'] : 'login';
                    $lrnSUrl = ! empty($lrnBanner['cta_secondary_btn_url']) ? (string) $lrnBanner['cta_secondary_btn_url'] : 'register';
                ?>
                    <a href="<?= esc(str_starts_with($lrnPUrl, 'http') ? $lrnPUrl : site_url(ltrim($lrnPUrl, '/')), 'attr') ?>" class="berita-cta__btn berita-cta__btn--primary">
                        <i class="fas fa-sign-in-alt"></i> <?= esc(! empty($lrnBanner['cta_primary_btn_text']) ? $lrnBanner['cta_primary_btn_text'] : 'Masuk Akun') ?>
                    </a>
                    <a href="<?= esc(str_starts_with($lrnSUrl, 'http') ? $lrnSUrl : site_url(ltrim($lrnSUrl, '/')), 'attr') ?>" class="berita-cta__btn berita-cta__btn--outline">
                        <i class="fas fa-user-plus"></i> <?= esc(! empty($lrnBanner['cta_secondary_btn_text']) ? $lrnBanner['cta_secondary_btn_text'] : 'Daftar Peserta') ?>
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
            if (!res.ok) {
                throw new Error('HTTP ' + res.status);
            }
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
        var zones = document.querySelectorAll('[data-lrn-ajax-zone]');
        if (!zones.length) return;
        window.location.reload();
    });
})();
</script>

<?= $this->endSection() ?>
