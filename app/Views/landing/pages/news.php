<?= $this->extend('landing/layouts/public') ?>

<?php
/**
 * ============================================================================
 *  BERITA PBJ - Landing Page Indeks (/berita, /berita/kategori/*)
 *  Pusat informasi publikasi Pengadaan Barang/Jasa Pemerintah Provinsi Lampung.
 * ============================================================================
 */

if (! function_exists('newsCategoryColor')) {
    function newsCategoryColor(string $slug): array
    {
        $palette = [
            ['#0c5aa6', '#e0f2fe'],
            ['#d97706', '#fef3c7'],
            ['#16a34a', '#dcfce7'],
            ['#9333ea', '#faf5ff'],
            ['#dc2626', '#fee2e2'],
            ['#0891b2', '#cffafe'],
            ['#db2777', '#fce7f3'],
            ['#65a30d', '#ecfccb'],
        ];
        $hash = 0;
        for ($i = 0, $n = strlen($slug); $i < $n; $i++) {
            $hash = ($hash * 31 + ord($slug[$i])) & 0xfffffff;
        }
        return $palette[$hash % count($palette)];
    }
}

if (! function_exists('newsAuthorInitials')) {
    function newsAuthorInitials(?string $name): string
    {
        $name = trim((string) $name);
        if ($name === '') return 'B';
        $words = preg_split('/\s+/', $name);
        $initials = '';
        foreach (array_slice($words, 0, 2) as $w) {
            $initials .= mb_strtoupper(mb_substr($w, 0, 1));
        }
        return $initials ?: 'B';
    }
}

if (! function_exists('newsTrendingBadge')) {
    function newsTrendingBadge(array $item, int $index): ?string
    {
        if (! empty($item['is_featured'])) {
            return '<span class="berita-card__flag berita-card__flag--pinned"><i class="fas fa-star"></i> Unggulan</span>';
        }
        $views = (int) ($item['view_count'] ?? 0);
        if ($views >= 1000) {
            return '<span class="berita-card__flag berita-card__flag--hot"><i class="fas fa-fire"></i> Populer</span>';
        }
        if ($index < 2) {
            return '<span class="berita-card__flag berita-card__flag--new"><i class="fas fa-bolt"></i> Terbaru</span>';
        }
        return null;
    }
}

$stats = array_merge([
    'total_news'        => 0,
    'total_categories'  => max(1, count($categories ?? [])),
    'total_views'       => 0,
    'this_month'        => 0,
], $stats ?? []);

$keyword          = $keyword ?? '';
$selectedCategory = $selectedCategory ?? '';
$sort             = $sort ?? 'newest';
$perPage          = (int) ($perPage ?? 6);
$headlineList     = ! empty($headlineArticles) ? $headlineArticles : (! empty($headlineArticle) ? [$headlineArticle] : []);
$baseNewsPath     = ! empty($selectedCategory) ? ('berita/kategori/' . urlencode($selectedCategory)) : 'berita';

$buildNewsUrl = static function (array $overrides = [], ?string $targetPath = null) use ($baseNewsPath, $keyword, $sort, $perPage): string {
    $path = $targetPath ?? $baseNewsPath;
    $params = [
        'q'        => $keyword,
        'sort'     => ($sort !== '' && $sort !== 'newest') ? $sort : '',
        'per_page' => ($perPage !== 6) ? (string) $perPage : '',
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    if (($params['sort'] ?? '') === 'newest') {
        $params['sort'] = '';
    }
    if ((string) ($params['per_page'] ?? '') === '6') {
        $params['per_page'] = '';
    }
    $clean = array_filter($params, static fn ($v) => $v !== null && $v !== '');
    return site_url($path) . (! empty($clean) ? '?' . http_build_query($clean) : '');
};

$hasActiveFilter = ($keyword !== '' || $selectedCategory !== '' || ($sort !== '' && $sort !== 'newest') || $perPage !== 6);
$sortMap = [
    'newest'  => 'Terbaru',
    'popular' => 'Terpopuler',
    'oldest'  => 'Terlama',
];
$activeCategoryName = ! empty($currentCategory['name']) ? $currentCategory['name'] : 'Semua Kategori';
$fallbackCoverHero  = base_url('assets/main/images/blog/blog-details-img-1.jpg');
$fallbackCoverCard  = base_url('assets/main/images/blog/blog-list-1-1.jpg');
?>
<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<!-- MAIN CONTENT AREA -->
<section class="berita-main-section news-main-section--compact" id="kategori-liputan-section">
    <div class="container">

        <!-- Unboxed Clean Editorial Header -->
        <div class="news-ed-head news-ed-head--compact">
            <nav class="news-detail-breadcrumb-clean mb-2" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
                <span class="sep">/</span>
                <?php if (! empty($currentCategory)): ?>
                    <a href="<?= site_url('berita') ?>">Berita PBJ</a>
                    <span class="sep">/</span>
                    <span class="current"><?= esc($currentCategory['name']) ?></span>
                <?php else: ?>
                    <span class="current">Berita &amp; Informasi PBJ</span>
                <?php endif; ?>
            </nav>

            <div class="row align-items-end justify-content-between g-3">
                <div class="col-lg-7">
                    <?php $newsBanner = \App\Services\Landing\LandingChromeService::getPageBanner('news'); ?>
                    <div class="d-flex flex-wrap align-items-baseline gap-2 gap-md-3">
                        <h1 class="news-ed-head__title">
                            <?= ! empty($currentCategory)
                                ? 'Kategori: <span>' . esc($currentCategory['name']) . '</span>'
                                : (! empty($newsBanner['hero_title']) ? strip_tags((string) $newsBanner['hero_title'], '<span><br><strong><em>') : 'Berita &amp; Informasi <span>PBJ Lampung</span>') ?>
                        </h1>
                        <span class="news-ed-head__meta">
                            <?= number_format((int) $stats['total_news']) ?> publikasi &middot; <?= number_format((int) $stats['total_categories']) ?> kategori
                        </span>
                    </div>
                    <p class="news-ed-head__desc">
                        <?= esc(! empty($newsBanner['hero_subtitle']) ? $newsBanner['hero_subtitle'] : 'Liputan resmi, siaran pers, pembaruan regulasi, dan perkembangan ekosistem pengadaan Pemerintah Provinsi Lampung.') ?>
                    </p>
                </div>
                <div class="col-lg-5">
                    <form action="<?= site_url($baseNewsPath) ?>" method="get" class="news-inline-search ms-lg-auto" id="beritaHeaderSearchForm" role="search" aria-label="Cari artikel berita PBJ">
                        <i class="fas fa-search news-inline-search__icon" aria-hidden="true"></i>
                        <input type="text" id="beritaSidebarSearchInput" name="q" value="<?= esc($keyword) ?>" placeholder="<?= esc(! empty($newsBanner['search_placeholder']) ? $newsBanner['search_placeholder'] : 'Cari berita, regulasi, e-katalog, P3DN...') ?>" aria-label="Kata kunci pencarian berita">
                        <?php if ($sort !== '' && $sort !== 'newest'): ?>
                            <input type="hidden" name="sort" value="<?= esc($sort) ?>">
                        <?php endif; ?>
                        <?php if ($perPage !== 6): ?>
                            <input type="hidden" name="per_page" value="<?= (int) $perPage ?>">
                        <?php endif; ?>
                        <?php if ($keyword !== ''): ?>
                            <a href="<?= esc($buildNewsUrl(['q' => '']), 'attr') ?>" class="news-inline-search__clear" title="Hapus pencarian" aria-label="Hapus pencarian">
                                <i class="fas fa-times"></i>
                            </a>
                        <?php endif; ?>
                        <button type="submit" class="news-inline-search__btn">Cari</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Single Clean Filter, Sort & View Strip -->
        <div class="news-ed-controls">
            <div class="news-dd-bar">
                <!-- Category Dropdown -->
                <div class="dropdown news-dd">
                    <button type="button"
                        class="news-dd-btn <?= $selectedCategory !== '' ? 'is-filtered' : '' ?>"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <i class="fas fa-folder-open text-warning"></i>
                        <span><?= esc($activeCategoryName) ?></span>
                        <i class="fas fa-chevron-down news-dd-btn__caret"></i>
                    </button>
                    <ul class="dropdown-menu news-dd-menu">
                        <li>
                            <a class="news-dd-item <?= $selectedCategory === '' ? 'is-active' : '' ?>" href="<?= esc($buildNewsUrl([], 'berita'), 'attr') ?>">
                                <span>Semua Kategori</span>
                                <span class="news-dd-count"><?= (int) $stats['total_news'] ?></span>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider my-1"></li>
                        <?php foreach (($categories ?? []) as $cat): ?>
                            <li>
                                <a class="news-dd-item <?= $selectedCategory === $cat['slug'] ? 'is-active' : '' ?>"
                                    href="<?= esc($buildNewsUrl([], 'berita/kategori/' . urlencode($cat['slug'])), 'attr') ?>">
                                    <span><?= esc($cat['name']) ?></span>
                                    <span class="news-dd-count"><?= (int) $cat['news_count'] ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Sort Dropdown -->
                <div class="dropdown news-dd">
                    <button type="button"
                        class="news-dd-btn <?= $sort !== 'newest' ? 'is-filtered' : '' ?>"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <i class="fas fa-arrow-down-wide-short text-primary"></i>
                        <span>Urutkan: <?= esc($sortMap[$sort] ?? 'Terbaru') ?></span>
                        <i class="fas fa-chevron-down news-dd-btn__caret"></i>
                    </button>
                    <ul class="dropdown-menu news-dd-menu">
                        <?php foreach ($sortMap as $sKey => $sLabel): ?>
                            <li>
                                <a class="news-dd-item <?= $sort === $sKey ? 'is-active' : '' ?>" href="<?= esc($buildNewsUrl(['sort' => $sKey]), 'attr') ?>">
                                    <span><?= esc($sLabel) ?></span>
                                    <?php if ($sort === $sKey): ?><i class="fas fa-check text-warning"></i><?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Per Page Dropdown -->
                <div class="dropdown news-dd news-dd--perpage">
                    <button type="button"
                        class="news-dd-btn <?= $perPage !== 6 ? 'is-filtered' : '' ?>"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <i class="fas fa-layer-group text-success"></i>
                        <span><?= (int) $perPage ?> / Hal</span>
                        <i class="fas fa-chevron-down news-dd-btn__caret"></i>
                    </button>
                    <ul class="dropdown-menu news-dd-menu">
                        <?php foreach ([6, 9, 12] as $ppOpt): ?>
                            <li>
                                <a class="news-dd-item <?= $perPage === $ppOpt ? 'is-active' : '' ?>" href="<?= esc($buildNewsUrl(['per_page' => (string) $ppOpt, 'page' => '']), 'attr') ?>">
                                    <span>Tampilkan <?= $ppOpt ?> berita</span>
                                    <?php if ($perPage === $ppOpt): ?><i class="fas fa-check text-warning"></i><?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <?php if ($hasActiveFilter): ?>
                    <a href="<?= site_url('berita') ?>" class="news-ed-reset" title="Reset semua filter">
                        <i class="fas fa-times"></i> Reset
                    </a>
                <?php endif; ?>
            </div>

            <div class="d-flex align-items-center gap-3 ms-md-auto">
                <span class="text-xs text-muted fw-semibold d-none d-sm-inline">
                    Hal. <strong><?= (int) ($currentPage ?? 1) ?>/<?= (int) ($totalPages ?? 1) ?></strong> &middot; <strong><?= number_format((int) ($totalItems ?? count($items ?? []))) ?></strong> artikel
                </span>
                <div class="berita-viewtoggle" role="group" aria-label="Mode tampilan daftar berita">
                    <button type="button" id="viewGridBtn" class="is-active" title="Tampilan Kartu" aria-label="Tampilan Kartu">
                        <i class="fas fa-th-large"></i>
                    </button>
                    <button type="button" id="viewListBtn" title="Tampilan Daftar" aria-label="Tampilan Daftar">
                        <i class="fas fa-list"></i>
                    </button>
                </div>
            </div>
        </div>

        <!-- Headline Carousel / Single (Only on Page 1 unfiltered) -->
        <?php if (! empty($headlineList) && (int) ($currentPage ?? 1) === 1 && $keyword === '' && $selectedCategory === '' && $sort === 'newest'): ?>
            <div class="berita-headline mb-3">
                <?php if (count($headlineList) > 1): ?>
                    <div id="headlineCarousel" class="carousel slide" data-bs-ride="carousel" data-bs-interval="6000">
                        <div class="carousel-inner radius-16 overflow-hidden">
                            <?php foreach ($headlineList as $hIndex => $hItem):
                                $hThumb = ! empty($hItem['cover_url']) ? $hItem['cover_url'] : $fallbackCoverHero;
                            ?>
                                <div class="carousel-item <?= $hIndex === 0 ? 'active' : '' ?>">
                                    <div class="berita-headline__inner news-headline-card">
                                        <div class="berita-headline__media">
                                            <img src="<?= esc($hThumb, 'attr') ?>"
                                                alt="<?= esc($hItem['title']) ?>"
                                                loading="<?= $hIndex === 0 ? 'eager' : 'lazy' ?>"
                                                onerror="this.onerror=null;this.src='<?= esc($fallbackCoverHero, 'js') ?>';">
                                            <div class="berita-headline__badges">
                                                <span class="berita-headline__badge">
                                                    <i class="fas fa-star"></i> Berita Utama
                                                </span>
                                            </div>
                                            <div class="berita-headline__counter">
                                                <span class="dot"></span>
                                                <span>Utama #<?= $hIndex + 1 ?> / <?= count($headlineList) ?></span>
                                            </div>
                                            <div class="berita-headline__caption">
                                                <span class="berita-headline__cat">
                                                    <i class="fas fa-folder-open"></i> <?= esc($hItem['category_name'] ?? 'Berita') ?>
                                                </span>
                                                <h2 class="berita-headline__title">
                                                    <a href="<?= site_url('berita/' . $hItem['slug']) ?>">
                                                        <?= esc($hItem['title']) ?>
                                                    </a>
                                                </h2>
                                                <div class="berita-headline__meta">
                                                    <span><i class="far fa-calendar-alt"></i> <?= esc($hItem['date_formatted'] ?? '') ?></span>
                                                    <span><i class="far fa-clock"></i> <?= esc($hItem['read_time'] ?? '5 menit') ?> baca</span>
                                                    <span><i class="far fa-eye"></i> <?= number_format($hItem['view_count'] ?? 0) ?> views</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <button class="berita-headline__nav prev" type="button" data-bs-target="#headlineCarousel" data-bs-slide="prev" aria-label="Sebelumnya">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button class="berita-headline__nav next" type="button" data-bs-target="#headlineCarousel" data-bs-slide="next" aria-label="Selanjutnya">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                        <div class="carousel-indicators berita-headline__indicators mb-0">
                            <?php foreach ($headlineList as $hIndex => $hItem): ?>
                                <button type="button" data-bs-target="#headlineCarousel" data-bs-slide-to="<?= $hIndex ?>"
                                    class="<?= $hIndex === 0 ? 'active is-active' : '' ?>"
                                    <?= $hIndex === 0 ? 'aria-current="true"' : '' ?>
                                    aria-label="Slide <?= $hIndex + 1 ?>"></button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <?php
                    $singleArticle = $headlineList[0];
                    $sThumb = ! empty($singleArticle['cover_url']) ? $singleArticle['cover_url'] : $fallbackCoverHero;
                    ?>
                    <div class="berita-headline-single news-headline-card radius-16 overflow-hidden">
                        <div class="berita-headline__media">
                            <img src="<?= esc($sThumb, 'attr') ?>"
                                alt="<?= esc($singleArticle['title']) ?>"
                                loading="eager"
                                onerror="this.onerror=null;this.src='<?= esc($fallbackCoverHero, 'js') ?>';">
                            <div class="berita-headline__badges">
                                <span class="berita-headline__badge">
                                    <i class="fas fa-star"></i> Berita Utama
                                </span>
                            </div>
                            <div class="berita-headline__caption">
                                <span class="berita-headline__cat">
                                    <i class="fas fa-folder-open"></i> <?= esc($singleArticle['category_name'] ?? 'Berita') ?>
                                </span>
                                <h2 class="berita-headline__title">
                                    <a href="<?= site_url('berita/' . $singleArticle['slug']) ?>">
                                        <?= esc($singleArticle['title']) ?>
                                    </a>
                                </h2>
                            </div>
                        </div>
                        <div class="berita-headline-single__body p-3 p-md-4">
                            <p class="berita-headline-single__desc text-muted mb-3" style="font-size: 14.5px; line-height: 1.65;">
                                <?= esc($singleArticle['summary'] ?? '') ?>
                            </p>
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                                <div class="berita-headline__meta text-dark">
                                    <span><i class="far fa-calendar-alt"></i> <?= esc($singleArticle['date_formatted'] ?? '') ?></span>
                                    <span><i class="far fa-clock"></i> <?= esc($singleArticle['read_time'] ?? '5 menit') ?> baca</span>
                                    <span><i class="far fa-eye"></i> <?= number_format($singleArticle['view_count'] ?? 0) ?> views</span>
                                </div>
                                <a href="<?= site_url('berita/' . $singleArticle['slug']) ?>" class="berita-cta__btn berita-cta__btn--primary py-2 px-3">
                                    <span>Baca Berita Lengkap</span>
                                    <i class="fas fa-arrow-right"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Main Grid & Sidebar Layout -->
        <div class="row g-4">
            <div class="col-lg-8">
                <?php
                $hasItems = ! empty($items);
                ?>
                <?php if (! $hasItems): ?>
                    <div class="berita-empty">
                        <div class="berita-empty__icon"><i class="fas fa-newspaper"></i></div>
                        <h2 class="berita-empty__title">Belum Ada Berita yang Sesuai</h2>
                        <p class="berita-empty__desc">
                            Tidak ditemukan artikel berita untuk kata kunci atau kategori yang Anda pilih.
                            Coba gunakan kata kunci lain atau tampilkan seluruh berita PBJ Lampung.
                        </p>
                        <a href="<?= site_url('berita') ?>" class="berita-cta__btn" style="background: var(--berita-blue-500); color: #ffffff;">
                            <i class="fas fa-arrow-left"></i>
                            <span>Lihat Semua Berita</span>
                        </a>
                    </div>
                <?php else: ?>

                    <!-- GRID VIEW (Clean 16:9 Image, Color Accent & Zero Badge Clutter) -->
                    <div class="berita-grid row g-3" id="beritaGridView">
                        <?php foreach ($items as $index => $item):
                            [$fgColor, $bgColor] = newsCategoryColor($item['category_slug'] ?? $item['slug'] ?? 'default');
                            $thumb  = ! empty($item['cover_url']) ? $item['cover_url'] : $fallbackCoverCard;
                            $author = $item['author_name'] ?? 'Biro PBJ Setda Lampung';
                            $itemStatusTag = '';
                            $itemStatusClass = '';
                            if (! empty($item['is_featured'])) {
                                $itemStatusTag = 'Unggulan';
                                $itemStatusClass = 'is-amber';
                            } elseif ((int) ($item['view_count'] ?? 0) >= 1000) {
                                $itemStatusTag = 'Populer';
                                $itemStatusClass = 'is-rose';
                            } elseif ($index < 2) {
                                $itemStatusTag = 'Terbaru';
                                $itemStatusClass = 'is-green';
                            }
                        ?>
                            <div class="col-md-6">
                                <article class="berita-card berita-card--compact news-grid-card" style="--cat-accent: <?= $fgColor ?>">
                                    <a href="<?= site_url('berita/' . $item['slug']) ?>" class="berita-card__media d-block text-decoration-none">
                                        <img src="<?= esc($thumb, 'attr') ?>"
                                            alt="<?= esc($item['title']) ?>"
                                            loading="lazy"
                                            onerror="this.onerror=null;this.src='<?= esc($fallbackCoverCard, 'js') ?>';">
                                    </a>
                                    <div class="berita-card__body">
                                        <div class="news-card-eyebrow">
                                            <span class="news-card-eyebrow__cat">
                                                <span class="news-dot" style="background: <?= $fgColor ?>"></span>
                                                <span><?= esc($item['category_name'] ?? 'Berita') ?></span>
                                            </span>
                                            <span class="sep">&middot;</span>
                                            <span class="news-card-eyebrow__time"><?= esc($item['read_time'] ?? '5 menit') ?></span>
                                            <?php if ($itemStatusTag !== ''): ?>
                                                <span class="news-card-eyebrow__flag <?= $itemStatusClass ?>"><?= $itemStatusTag ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <h2 class="berita-card__title">
                                            <a href="<?= site_url('berita/' . $item['slug']) ?>">
                                                <?= esc($item['title']) ?>
                                            </a>
                                        </h2>
                                        <p class="berita-card__summary">
                                            <?= esc($item['summary'] ?? '') ?>
                                        </p>
                                        <div class="berita-card__footer">
                                            <div class="berita-card__author">
                                                <span class="berita-card__author-avatar d-none d-sm-inline-flex"><?= newsAuthorInitials($author) ?></span>
                                                <div class="min-w-0">
                                                    <span class="d-none d-sm-block text-truncate fw-semibold text-dark" style="max-width: 145px; font-size: 11.5px; line-height: 1.2;"><?= esc($author) ?></span>
                                                    <span class="d-block text-muted" style="font-size: 11px; line-height: 1.25;">
                                                        <i class="far fa-calendar-alt me-1 d-sm-none"></i><?= esc($item['date_formatted'] ?? '') ?> &middot; <?= number_format($item['view_count'] ?? 0) ?> views
                                                    </span>
                                                </div>
                                            </div>
                                            <a href="<?= site_url('berita/' . $item['slug']) ?>" class="news-gal-cta">
                                                <span>Baca</span>
                                                <i class="fas fa-arrow-right"></i>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- LIST VIEW -->
                    <div class="berita-list" id="beritaListView">
                        <?php foreach ($items as $index => $item):
                            [$fgColor, $bgColor] = newsCategoryColor($item['category_slug'] ?? $item['slug'] ?? 'default');
                            $thumb  = ! empty($item['cover_url']) ? $item['cover_url'] : $fallbackCoverCard;
                            $author = $item['author_name'] ?? 'Biro PBJ Setda Lampung';
                        ?>
                            <article class="berita-list__item berita-list__item--compact news-grid-card" style="--cat-accent: <?= $fgColor ?>">
                                <a href="<?= site_url('berita/' . $item['slug']) ?>" class="berita-list__thumb text-decoration-none position-relative">
                                    <img src="<?= esc($thumb, 'attr') ?>"
                                        alt="<?= esc($item['title']) ?>"
                                        loading="lazy"
                                        onerror="this.onerror=null;this.src='<?= esc($fallbackCoverCard, 'js') ?>';">
                                </a>
                                <div class="berita-list__body">
                                    <div class="news-card-eyebrow mb-1">
                                        <span class="news-card-eyebrow__cat">
                                            <span class="news-dot" style="background: <?= $fgColor ?>"></span>
                                            <span><?= esc($item['category_name'] ?? 'Berita') ?></span>
                                        </span>
                                        <?php if (! empty($item['is_featured'])): ?>
                                            <span class="news-card-eyebrow__flag is-amber">Unggulan</span>
                                        <?php endif; ?>
                                    </div>
                                    <h3 class="berita-list__title">
                                        <a href="<?= site_url('berita/' . $item['slug']) ?>">
                                            <?= esc($item['title']) ?>
                                        </a>
                                    </h3>
                                    <p class="berita-list__summary"><?= esc($item['summary'] ?? '') ?></p>
                                    <div class="berita-list__footer">
                                        <div class="berita-card__meta mb-0">
                                            <span><i class="far fa-calendar-alt"></i> <?= esc($item['date_formatted'] ?? '') ?></span>
                                            <span>&middot;</span>
                                            <span><i class="far fa-clock"></i> <?= esc($item['read_time'] ?? '5 menit') ?></span>
                                            <span>&middot;</span>
                                            <span><i class="far fa-eye"></i> <?= number_format($item['view_count'] ?? 0) ?> views</span>
                                        </div>
                                        <a href="<?= site_url('berita/' . $item['slug']) ?>" class="news-gal-cta">
                                            <span>Baca</span>
                                            <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>

                    <!-- Smart Compact Pagination (Always Ready, Supports per_page & Clean Mobile Strip) -->
                    <?php
                    $cp = (int) ($currentPage ?? 1);
                    $tp = (int) ($totalPages ?? 1);
                    $totCount = (int) ($totalItems ?? count($items ?? []));
                    $startNum = $totCount > 0 ? (($cp - 1) * $perPage) + 1 : 0;
                    $endNum   = min($totCount, $startNum + count($items ?? []) - 1);
                    $buildPageUrl = static function (int $p) use ($buildNewsUrl): string {
                        return $buildNewsUrl(['page' => $p > 1 ? (string) $p : '']) . '#beritaGridView';
                    };
                    ?>
                    <div class="berita-pagination berita-pagination--compact" aria-label="Navigasi Halaman Berita">
                        <div class="berita-pagination__info">
                            Hal. <strong><?= $cp ?></strong>/<strong><?= $tp ?></strong> &middot; <strong><?= number_format($totCount) ?></strong> berita
                            <?php if ($totCount > 0): ?>
                                <span class="d-none d-md-inline text-muted">(<?= $startNum ?>&ndash;<?= max($startNum, $endNum) ?>)</span>
                            <?php endif; ?>
                        </div>
                        <nav class="berita-pagination__list" aria-label="Navigasi Halaman">
                            <a href="<?= $cp > 1 ? esc($buildPageUrl($cp - 1), 'attr') : '#' ?>"
                                class="berita-pgbtn <?= $cp <= 1 ? 'is-disabled' : '' ?>"
                                aria-label="Sebelumnya"
                                <?= $cp <= 1 ? 'aria-disabled="true" tabindex="-1"' : '' ?>>
                                <i class="fas fa-chevron-left"></i>
                                <span class="d-none d-sm-inline">Sebelumnya</span>
                            </a>

                            <?php if ($cp > 3): ?>
                                <a href="<?= esc($buildPageUrl(1), 'attr') ?>" class="berita-pgbtn">1</a>
                                <?php if ($cp > 4): ?>
                                    <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php for ($p = max(1, $cp - 1); $p <= min($tp, $cp + 1); $p++): ?>
                                <a href="<?= esc($buildPageUrl($p), 'attr') ?>" class="berita-pgbtn <?= $p === $cp ? 'is-active' : '' ?>"><?= $p ?></a>
                            <?php endfor; ?>

                            <?php if ($cp < $tp - 2): ?>
                                <?php if ($cp < $tp - 3): ?>
                                    <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                                <?php endif; ?>
                                <a href="<?= esc($buildPageUrl($tp), 'attr') ?>" class="berita-pgbtn"><?= $tp ?></a>
                            <?php endif; ?>

                            <a href="<?= $cp < $tp ? esc($buildPageUrl($cp + 1), 'attr') : '#' ?>"
                                class="berita-pgbtn <?= $cp >= $tp ? 'is-disabled' : '' ?>"
                                aria-label="Berikutnya"
                                <?= $cp >= $tp ? 'aria-disabled="true" tabindex="-1"' : '' ?>>
                                <span class="d-none d-sm-inline">Berikutnya</span>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </nav>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right: Sidebar Widgets -->
            <div class="col-lg-4">
                <!-- Category Directory Widget -->
                <div class="berita-widget">
                    <h4 class="berita-widget__title accent-gold">
                        <i class="fas fa-folder-open"></i>
                        <span>Kategori Liputan</span>
                    </h4>
                    <ul class="berita-catlist">
                        <li>
                            <a href="<?= esc($buildNewsUrl([], 'berita'), 'attr') ?>" class="news-cat-pill <?= empty($selectedCategory) ? 'is-active' : '' ?>">
                                <span class="left"><span class="dot" style="background:#0284c7"></span>Semua Kategori</span>
                                <span class="count"><?= (int) ($stats['total_news'] ?? 0) ?></span>
                            </a>
                        </li>
                        <?php foreach (($categories ?? []) as $cat):
                            [$fg, $bg] = newsCategoryColor($cat['slug']);
                        ?>
                            <li>
                                <a href="<?= esc($buildNewsUrl([], 'berita/kategori/' . urlencode($cat['slug'])), 'attr') ?>"
                                    class="news-cat-pill <?= $selectedCategory === $cat['slug'] ? 'is-active' : '' ?>"
                                    style="--cat-accent: <?= $fg ?>">
                                    <span class="left"><span class="dot" style="background: <?= $fg ?>"></span><?= esc($cat['name']) ?></span>
                                    <span class="count"><?= (int) $cat['news_count'] ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <!-- Popular News Widget -->
                <div class="berita-widget">
                    <h4 class="berita-widget__title accent-red">
                        <i class="fas fa-fire"></i>
                        <span>Berita Terpopuler</span>
                    </h4>
                    <?php if (empty($popularNews)): ?>
                        <p class="text-sm text-muted mb-0">Belum ada data popularitas.</p>
                    <?php else: ?>
                        <?php foreach (($popularNews ?? []) as $rank => $pop): ?>
                            <div class="berita-trend">
                                <div class="berita-trend__rank <?= $rank < 3 ? 'is-top' : '' ?>">
                                    <?= $rank + 1 ?>
                                </div>
                                <div class="berita-trend__body">
                                    <h5 class="berita-trend__title">
                                        <a href="<?= site_url('berita/' . $pop['slug']) ?>">
                                            <?= esc($pop['title']) ?>
                                        </a>
                                    </h5>
                                    <div class="berita-trend__meta">
                                        <i class="far fa-calendar-alt"></i>
                                        <span><?= esc($pop['date_formatted'] ?? date('d M Y', strtotime($pop['published_at']))) ?></span>
                                        <span>&middot;</span>
                                        <i class="far fa-eye"></i>
                                        <span><?= number_format($pop['view_count']) ?> views</span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- Statistik Publikasi -->
                <div class="berita-widget berita-stats-widget">
                    <h4 class="berita-widget__title accent-blue">
                        <i class="fas fa-chart-line text-primary"></i>
                        <span>Statistik Publikasi</span>
                    </h4>
                    <div class="row g-2">
                        <div class="col-6">
                            <a href="<?= site_url('berita') ?>" class="text-decoration-none">
                                <div class="p-2 radius-8 border bg-light h-100 text-center">
                                    <div class="fw-bold text-dark" style="font-size: 18px;"><?= number_format($stats['total_news']) ?></div>
                                    <small class="text-muted d-block fw-semibold" style="font-size: 11px; line-height: 1.25;">Berita Resmi</small>
                                </div>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="<?= site_url('berita') ?>" class="text-decoration-none">
                                <div class="p-2 radius-8 border bg-light h-100 text-center">
                                    <div class="fw-bold text-warning-emphasis" style="font-size: 18px;"><?= number_format($stats['total_categories']) ?></div>
                                    <small class="text-muted d-block fw-semibold" style="font-size: 11px; line-height: 1.25;">Kategori Liputan</small>
                                </div>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="<?= site_url('berita?sort=popular') ?>" class="text-decoration-none">
                                <div class="p-2 radius-8 border bg-light h-100 text-center">
                                    <div class="fw-bold text-success" style="font-size: 18px;"><?= number_format($stats['total_views']) ?>+</div>
                                    <small class="text-muted d-block fw-semibold" style="font-size: 11px; line-height: 1.25;">Total Pembaca</small>
                                </div>
                            </a>
                        </div>
                        <div class="col-6">
                            <a href="<?= site_url('berita?sort=newest') ?>" class="text-decoration-none">
                                <div class="p-2 radius-8 border bg-light h-100 text-center">
                                    <div class="fw-bold text-primary" style="font-size: 18px;"><?= number_format($stats['this_month']) ?></div>
                                    <small class="text-muted d-block fw-semibold" style="font-size: 11px; line-height: 1.25;">Rilis Bulan Ini</small>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Redaksi Resmi & Tag Populer -->
                <div class="berita-widget">
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div style="width: 44px; height: 44px; border-radius: 10px; background: #e0f2fe; color: #0284c7; display: flex; align-items: center; justify-content: center; font-size: 20px; flex-shrink: 0;">
                            <i class="fas fa-landmark"></i>
                        </div>
                        <div>
                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle small fw-bold" style="font-size: 11px;">REDAKSI RESMI</span>
                            <h5 class="fw-bold mb-0 text-dark" style="font-size: 14px; line-height: 1.35;">Biro Pengadaan Barang &amp; Jasa Setda Provinsi Lampung</h5>
                        </div>
                    </div>
                    <p class="text-muted small mb-3" style="font-size: 13px; line-height: 1.6;">
                        Kanal siaran pers dan publikasi berita resmi pengelolaan pengadaan barang/jasa Pemerintah Provinsi Lampung yang terverifikasi.
                    </p>
                    <a href="<?= site_url('kontak') ?>" class="btn btn-sm btn-outline-primary w-100 radius-8 fw-bold mb-3" style="font-size: 13px;">
                        <i class="fas fa-envelope-open-text me-1"></i> Kontak PPID Biro PBJ
                    </a>
                    <div class="pt-3 border-top">
                        <div class="text-xs fw-bold text-muted mb-2"><i class="fas fa-tags text-info me-1"></i> Topik Populer</div>
                        <div class="berita-tags">
                            <a href="<?= site_url('berita?q=P3DN') ?>" class="berita-tag">#P3DN</a>
                            <a href="<?= site_url('berita?q=Katalog') ?>" class="berita-tag">#E-Katalog</a>
                            <a href="<?= site_url('berita?q=Integritas') ?>" class="berita-tag">#Integritas</a>
                            <a href="<?= site_url('berita?q=Sertifikasi') ?>" class="berita-tag">#Sertifikasi</a>
                            <a href="<?= site_url('berita?q=Maturitas') ?>" class="berita-tag">#UKPBJ</a>
                            <a href="<?= site_url('berita?q=UMKM') ?>" class="berita-tag">#UMKMLokal</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Closing CTA Banner -->
        <?php
        $newsPUrl = ! empty($newsBanner['cta_primary_btn_url']) ? (string) $newsBanner['cta_primary_btn_url'] : 'kontak';
        $newsSUrl = ! empty($newsBanner['cta_secondary_btn_url']) ? (string) $newsBanner['cta_secondary_btn_url'] : 'arena-belajar';
        ?>
        <div class="berita-cta">
            <div class="row align-items-center g-4">
                <div class="col-lg-8">
                    <span class="berita-cta__eyebrow">
                        <i class="fas fa-bullhorn"></i> <?= esc(! empty($newsBanner['cta_badge']) ? $newsBanner['cta_badge'] : 'Keterbukaan Informasi Publik') ?>
                    </span>
                    <h3 class="berita-cta__title text-white"><?= esc(! empty($newsBanner['cta_title']) ? $newsBanner['cta_title'] : 'Pusat Siaran Pers & Klarifikasi Berita PBJ Lampung') ?></h3>
                    <p class="berita-cta__lead text-white" style="opacity: 0.92;">
                        <?= esc(! empty($newsBanner['cta_lead']) ? $newsBanner['cta_lead'] : 'Membutuhkan konfirmasi, klarifikasi berita, atau materi siaran pers resmi terkait pengadaan barang dan jasa Pemerintah Provinsi Lampung? Tim PPID Biro PBJ siap melayani Anda.') ?>
                    </p>
                </div>
                <div class="col-lg-4">
                    <div class="berita-cta__actions">
                        <a href="<?= esc(str_starts_with($newsPUrl, 'http') ? $newsPUrl : site_url(ltrim($newsPUrl, '/')), 'attr') ?>" class="berita-cta__btn berita-cta__btn--primary">
                            <i class="fas fa-envelope-open-text"></i>
                            <span><?= esc(! empty($newsBanner['cta_primary_btn_text']) ? $newsBanner['cta_primary_btn_text'] : 'Hubungi PPID') ?></span>
                        </a>
                        <a href="<?= esc(str_starts_with($newsSUrl, 'http') ? $newsSUrl : site_url(ltrim($newsSUrl, '/')), 'attr') ?>" class="berita-cta__btn berita-cta__btn--ghost">
                            <i class="fas fa-graduation-cap"></i>
                            <span><?= esc(! empty($newsBanner['cta_secondary_btn_text']) ? $newsBanner['cta_secondary_btn_text'] : 'Arena Belajar') ?></span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script>
    (function() {
        var gridBtn = document.getElementById('viewGridBtn');
        var listBtn = document.getElementById('viewListBtn');
        var grid = document.getElementById('beritaGridView');
        var list = document.getElementById('beritaListView');
        if (gridBtn && listBtn && grid && list) {
            function apply(mode) {
                if (mode === 'list') {
                    grid.classList.add('is-hidden');
                    list.classList.add('is-active');
                    listBtn.classList.add('is-active');
                    gridBtn.classList.remove('is-active');
                } else {
                    list.classList.remove('is-active');
                    grid.classList.remove('is-hidden');
                    gridBtn.classList.add('is-active');
                    listBtn.classList.remove('is-active');
                }
            }

            try {
                if (localStorage.getItem('berita_view_mode') === 'list' && window.innerWidth >= 768) {
                    apply('list');
                }
            } catch (e) {}

            gridBtn.addEventListener('click', function() {
                apply('grid');
                try { localStorage.setItem('berita_view_mode', 'grid'); } catch (e) {}
            });
            listBtn.addEventListener('click', function() {
                apply('list');
                try { localStorage.setItem('berita_view_mode', 'list'); } catch (e) {}
            });
        }
    })();

    document.addEventListener('DOMContentLoaded', function () {
        var carouselEl = document.getElementById('headlineCarousel');
        if (carouselEl) {
            var myCarousel = null;
            if (typeof bootstrap !== 'undefined' && typeof bootstrap.Carousel !== 'undefined') {
                try {
                    myCarousel = (typeof bootstrap.Carousel.getInstance === 'function' ? bootstrap.Carousel.getInstance(carouselEl) : null) || new bootstrap.Carousel(carouselEl, {
                        interval: 6000,
                        ride: 'carousel',
                        wrap: true,
                        pause: 'hover'
                    });
                } catch (err) {}
            }

            var indicatorButtons = carouselEl.querySelectorAll('.berita-headline__indicators button, .carousel-indicators button');

            function syncIndicatorDots(targetIdx) {
                if (!indicatorButtons || indicatorButtons.length === 0) return;
                indicatorButtons.forEach(function (btn, idx) {
                    if (idx === targetIdx) {
                        btn.classList.add('active', 'is-active');
                        btn.setAttribute('aria-current', 'true');
                    } else {
                        btn.classList.remove('active', 'is-active');
                        btn.removeAttribute('aria-current');
                    }
                });
            }

            carouselEl.addEventListener('slide.bs.carousel', function (e) {
                if (typeof e.to !== 'undefined') syncIndicatorDots(e.to);
            });
            carouselEl.addEventListener('slid.bs.carousel', function (e) {
                if (typeof e.to !== 'undefined') syncIndicatorDots(e.to);
            });

            indicatorButtons.forEach(function (btn, idx) {
                btn.addEventListener('click', function (e) {
                    e.preventDefault();
                    if (myCarousel && typeof myCarousel.to === 'function') {
                        myCarousel.to(idx);
                    }
                    syncIndicatorDots(idx);
                });
            });
        }
    });
</script>
<?= $this->endSection() ?>
