<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-regulation.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-regulation.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-regulation.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$regulations         = $regulations ?? [];
$categories          = $categories ?? [];
$stages              = $stages ?? [];
$stats               = $stats ?? ['total' => 0, 'categories' => 0, 'downloaded' => 0, 'published' => 0, 'active_count' => 0];
$years               = $years ?? [];
$keyword             = (string) ($keyword ?? '');
$selectedCategory    = $selectedCategory ?? null;
$selectedCategoryObj = $selectedCategoryObj ?? null;
$selectedStatus      = (string) ($selectedStatus ?? '');
$selectedYear        = $selectedYear ?? null;
$selectedStage       = $selectedStage ?? null;
$selectedSort        = (string) ($selectedSort ?? 'newest');
$totalRegulations    = (int) ($totalRegulations ?? count($regulations));
$currentPage         = (int) ($currentPage ?? 1);
$totalPages          = (int) ($totalPages ?? 1);

$basePath = ! empty($selectedCategoryObj['slug'])
    ? 'regulasi/kategori/' . $selectedCategoryObj['slug']
    : 'regulasi';

$buildRegUrl = static function (array $overrides = [], ?string $targetPath = null) use ($basePath, $keyword, $selectedCategory, $selectedCategoryObj, $selectedStatus, $selectedYear, $selectedStage, $selectedSort): string {
    $path = $targetPath ?? $basePath;
    $params = [
        'q'           => $keyword,
        'category_id' => empty($selectedCategoryObj) ? ($selectedCategory ?? '') : '',
        'status'      => $selectedStatus,
        'year'        => $selectedYear ?? '',
        'stage_id'    => $selectedStage ?? '',
        'sort'        => ($selectedSort !== '' && $selectedSort !== 'newest') ? $selectedSort : '',
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    if (($params['sort'] ?? '') === 'newest') {
        $params['sort'] = '';
    }
    $clean = array_filter($params, static fn ($v) => $v !== null && $v !== '');
    return site_url($path) . (! empty($clean) ? '?' . http_build_query($clean) : '');
};

$visibleCategories = [];
foreach ($categories as $catItem) {
    $cNameUpper = strtoupper((string) ($catItem['name'] ?? ''));
    $isCActive  = (int) $selectedCategory === (int) ($catItem['id'] ?? 0);
    if ((str_starts_with($cNameUpper, 'QA AUDIT') || str_starts_with($cNameUpper, 'TEST')) && ! $isCActive) {
        continue;
    }
    $visibleCategories[] = $catItem;
}

$visibleStages = [];
foreach ($stages as $stItem) {
    $sNameUpper = strtoupper((string) ($stItem['name'] ?? ''));
    $isSActive  = (int) $selectedStage === (int) ($stItem['id'] ?? 0);
    if ((str_starts_with($sNameUpper, 'QA AUDIT') || str_starts_with($sNameUpper, 'TEST')) && ! $isSActive) {
        continue;
    }
    $visibleStages[] = $stItem;
}

$activeCategoryLabel = 'Semua Kategori';
if (! empty($selectedCategoryObj['name'])) {
    $activeCategoryLabel = (string) $selectedCategoryObj['name'];
} elseif (! empty($selectedCategory)) {
    foreach ($visibleCategories as $vc) {
        if ((int) $vc['id'] === (int) $selectedCategory) {
            $activeCategoryLabel = (string) $vc['name'];
            break;
        }
    }
}

$activeYearLabel  = ! empty($selectedYear) ? 'Tahun ' . (int) $selectedYear : 'Semua Tahun';
$activeStageLabel = 'Semua Tahap';
if (! empty($selectedStage)) {
    foreach ($visibleStages as $vs) {
        if ((int) $vs['id'] === (int) $selectedStage) {
            $activeStageLabel = (string) $vs['name'];
            break;
        }
    }
}

$sortOptions = [
    'newest'    => 'Terbaru',
    'downloads' => 'Terpopuler',
    'number'    => 'Nomor Dokumen',
];
$activeSortLabel = $sortOptions[$selectedSort] ?? 'Terbaru';

$hasAnyFilter = ($keyword !== '' || ! empty($selectedCategory) || $selectedStatus !== '' || ! empty($selectedYear) || ! empty($selectedStage) || $selectedSort !== 'newest');
$activeCountTotal = (int) ($stats['active_count'] ?? $stats['published'] ?? 0);
?>

<section class="evt-main-section evt-gallery-section evt-gallery-section--compact" id="regulation-gallery-section">
    <div class="container">

        <!-- Compact Mobile Context Bar (< 768px) -->
        <div class="evt-mob-appbar d-md-none">
            <a href="<?= site_url('/') ?>" class="evt-mob-appbar__back" aria-label="Beranda">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="min-w-0 flex-grow-1">
                <span class="d-block text-muted" style="font-size: 10px; font-weight: 700; text-transform: uppercase;">JDIH &amp; Regulasi PBJ</span>
                <p class="evt-mob-appbar__title text-truncate"><?= esc(! empty($selectedCategoryObj['name']) ? $selectedCategoryObj['name'] : 'Pusat Regulasi PBJ') ?></p>
            </div>
            <a href="<?= site_url('regulasi?status=active') ?>" class="evt-mob-appbar__pill">
                <span class="evt-dot is-green"></span> <?= number_format($activeCountTotal) ?> berlaku
            </a>
        </div>

        <!-- Clean Editorial Header (Event Benchmark: Hidden on < 768px Mobile, Inline Search Preserved) -->
        <div class="evt-gal-head evt-gal-head--compact">
            <nav class="news-detail-breadcrumb-clean mb-1" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
                <span class="sep">/</span>
                <?php if (! empty($selectedCategoryObj)): ?>
                    <a href="<?= site_url('regulasi') ?>">Regulasi PBJ</a>
                    <span class="sep">/</span>
                    <span class="current"><?= esc($selectedCategoryObj['name']) ?></span>
                <?php else: ?>
                    <span class="current">Regulasi PBJ</span>
                <?php endif; ?>
            </nav>

            <div class="row align-items-end justify-content-between g-3">
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap align-items-baseline gap-2 gap-md-3">
                        <?php $regBanner = \App\Services\Landing\LandingChromeService::getPageBanner('regulation'); ?>
                        <h1 class="evt-gal-head__title">
                            <?= ! empty($selectedCategoryObj)
                                ? 'Regulasi <span>' . esc($selectedCategoryObj['name']) . '</span>'
                                : (! empty($regBanner['hero_title']) ? strip_tags((string) $regBanner['hero_title'], '<span><br><strong><em>') : 'Galeri Regulasi &amp; Hukum <span>PBJ Lampung</span>') ?>
                        </h1>
                        <span class="evt-gal-head__count">
                            <?= number_format((int) ($stats['total'] ?? $totalRegulations)) ?> regulasi &middot;
                            <a href="<?= esc($buildRegUrl(['status' => 'active', 'page' => null]), 'attr') ?>" class="evt-gal-openlink">
                                <span class="evt-dot is-green"></span> <?= number_format($activeCountTotal) ?> berlaku
                            </a>
                        </span>
                    </div>
                    <p class="evt-gal-head__lead mb-0">
                        <?= ! empty($selectedCategoryObj)
                            ? 'Kompilasi dokumen ' . esc($selectedCategoryObj['name']) . ' terverifikasi beserta status keberlakuan hukum dan berkas resmi PBJ.'
                            : esc($regBanner['hero_subtitle'] ?? 'Kompilasi Perpres, Peraturan LKPP, Peraturan Daerah & Pergub Lampung dengan status keberlakuan hukum dan naskah digital resmi.') ?>
                    </p>
                </div>

                <div class="col-lg-5">
                    <form action="<?= site_url($basePath) ?>" method="get" class="evt-inline-search ms-lg-auto" role="search" aria-label="Cari dokumen regulasi">
                        <i class="fas fa-search evt-inline-search__icon" aria-hidden="true"></i>
                        <input type="text" name="q" id="regulationHeroSearch" value="<?= esc($keyword) ?>" placeholder="<?= esc(! empty($regBanner['search_placeholder']) ? $regBanner['search_placeholder'] : 'Cari nomor, topik, penerbit regulasi...') ?>" aria-label="Kata kunci regulasi">
                        <?php if (empty($selectedCategoryObj) && ! empty($selectedCategory)): ?>
                            <input type="hidden" name="category_id" value="<?= (int) $selectedCategory ?>">
                        <?php endif; ?>
                        <?php if ($selectedStatus !== ''): ?>
                            <input type="hidden" name="status" value="<?= esc($selectedStatus) ?>">
                        <?php endif; ?>
                        <?php if (! empty($selectedYear)): ?>
                            <input type="hidden" name="year" value="<?= (int) $selectedYear ?>">
                        <?php endif; ?>
                        <?php if (! empty($selectedStage)): ?>
                            <input type="hidden" name="stage_id" value="<?= (int) $selectedStage ?>">
                        <?php endif; ?>
                        <?php if ($selectedSort !== '' && $selectedSort !== 'newest'): ?>
                            <input type="hidden" name="sort" value="<?= esc($selectedSort) ?>">
                        <?php endif; ?>
                        <?php if ($keyword !== ''): ?>
                            <a href="<?= esc($buildRegUrl(['q' => '', 'page' => null]), 'attr') ?>" class="evt-inline-search__clear" title="Hapus pencarian" aria-label="Hapus pencarian">
                                <i class="fas fa-times"></i>
                            </a>
                        <?php endif; ?>
                        <button type="submit" class="evt-inline-search__btn">Cari</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Single-Line Status Tabs + Compact Dropdown Filter Strip -->
        <div class="evt-gal-controls">
            <div class="evt-view-tabs reg-gal-tabs" role="navigation" aria-label="Filter status keberlakuan">
                <a href="<?= esc($buildRegUrl(['status' => '', 'page' => null]), 'attr') ?>" class="evt-view-tab <?= $selectedStatus === '' ? 'active' : '' ?>">
                    <i class="fas fa-th-large"></i>
                    <span>Semua</span>
                </a>
                <a href="<?= esc($buildRegUrl(['status' => 'active', 'page' => null]), 'attr') ?>" class="evt-view-tab <?= $selectedStatus === 'active' ? 'active' : '' ?>">
                    <span class="evt-dot is-green"></span>
                    <span>Berlaku</span>
                </a>
                <a href="<?= esc($buildRegUrl(['status' => 'amended', 'page' => null]), 'attr') ?>" class="evt-view-tab <?= $selectedStatus === 'amended' ? 'active' : '' ?>">
                    <span class="evt-dot is-amber"></span>
                    <span>Diubah</span>
                </a>
                <a href="<?= esc($buildRegUrl(['status' => 'revoked', 'page' => null]), 'attr') ?>" class="evt-view-tab <?= $selectedStatus === 'revoked' ? 'active' : '' ?>">
                    <span class="evt-dot is-slate"></span>
                    <span>Dicabut</span>
                </a>
            </div>

            <div class="evt-dd-bar">
                <!-- Dropdown Kategori -->
                <?php if (! empty($visibleCategories)): ?>
                    <div class="dropdown evt-dd">
                        <button type="button"
                            class="evt-dd-btn <?= ! empty($selectedCategory) ? 'is-filtered' : '' ?>"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <i class="fas fa-layer-group text-primary evt-dd-btn__ico"></i>
                            <span class="text-truncate" style="max-width: 120px;"><?= esc($activeCategoryLabel) ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <li>
                                <a class="evt-dd-item <?= empty($selectedCategory) ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['category_id' => '', 'page' => null], 'regulasi'), 'attr') ?>">
                                    <span>Semua Kategori</span>
                                    <span class="evt-dd-count"><?= (int) ($stats['total'] ?? 0) ?></span>
                                </a>
                            </li>
                            <li><hr class="dropdown-divider my-1"></li>
                            <?php foreach ($visibleCategories as $cIt):
                                $cUrl = ! empty($cIt['slug'])
                                    ? $buildRegUrl(['category_id' => '', 'page' => null], 'regulasi/kategori/' . $cIt['slug'])
                                    : $buildRegUrl(['category_id' => (int) $cIt['id'], 'page' => null], 'regulasi');
                                $isAct = (int) $selectedCategory === (int) $cIt['id'];
                            ?>
                                <li>
                                    <a class="evt-dd-item <?= $isAct ? 'is-active' : '' ?>" href="<?= esc($cUrl, 'attr') ?>">
                                        <span><?= esc($cIt['name']) ?></span>
                                        <span class="evt-dd-count"><?= (int) ($cIt['regulation_count'] ?? $cIt['total_regulations'] ?? 0) ?></span>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Dropdown Tahun -->
                <?php if (! empty($years)): ?>
                    <div class="dropdown evt-dd">
                        <button type="button"
                            class="evt-dd-btn <?= ! empty($selectedYear) ? 'is-filtered' : '' ?>"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <i class="far fa-calendar-alt text-warning evt-dd-btn__ico"></i>
                            <span><?= esc($activeYearLabel) ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <li>
                                <a class="evt-dd-item <?= empty($selectedYear) ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['year' => '', 'page' => null]), 'attr') ?>">
                                    <span>Semua Tahun</span>
                                    <?php if (empty($selectedYear)): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                </a>
                            </li>
                            <?php foreach ($years as $yr): ?>
                                <li>
                                    <a class="evt-dd-item <?= (int) $selectedYear === (int) $yr ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['year' => (int) $yr, 'page' => null]), 'attr') ?>">
                                        <span>Tahun <?= (int) $yr ?></span>
                                        <?php if ((int) $selectedYear === (int) $yr): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Dropdown Tahapan Siklus PBJ -->
                <?php if (! empty($visibleStages)): ?>
                    <div class="dropdown evt-dd">
                        <button type="button"
                            class="evt-dd-btn <?= ! empty($selectedStage) ? 'is-filtered' : '' ?>"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <i class="fas fa-project-diagram text-info evt-dd-btn__ico"></i>
                            <span class="text-truncate" style="max-width: 110px;"><?= esc($activeStageLabel) ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <li>
                                <a class="evt-dd-item <?= empty($selectedStage) ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['stage_id' => '', 'page' => null]), 'attr') ?>">
                                    <span>Semua Tahap</span>
                                    <?php if (empty($selectedStage)): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                </a>
                            </li>
                            <?php foreach ($visibleStages as $stIt): ?>
                                <li>
                                    <a class="evt-dd-item <?= (int) $selectedStage === (int) $stIt['id'] ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['stage_id' => (int) $stIt['id'], 'page' => null]), 'attr') ?>">
                                        <span><?= esc($stIt['name']) ?></span>
                                        <?php if ((int) $selectedStage === (int) $stIt['id']): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <!-- Dropdown Urutkan -->
                <div class="dropdown evt-dd">
                    <button type="button"
                        class="evt-dd-btn <?= $selectedSort !== 'newest' ? 'is-filtered' : '' ?>"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <i class="fas fa-sort-amount-down text-success evt-dd-btn__ico"></i>
                        <span><?= esc($activeSortLabel) ?></span>
                        <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                        <?php foreach ($sortOptions as $sKey => $sLbl): ?>
                            <li>
                                <a class="evt-dd-item <?= $selectedSort === $sKey ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['sort' => $sKey === 'newest' ? '' : $sKey, 'page' => null]), 'attr') ?>">
                                    <span><?= esc($sLbl) ?></span>
                                    <?php if ($selectedSort === $sKey): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>

                <?php if ($hasAnyFilter): ?>
                    <a href="<?= site_url('regulasi') ?>" class="evt-gal-reset" title="Reset semua filter">
                        <i class="fas fa-times"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- 4-Column Editorial Regulation Cards Grid (Matching Event Gallery Cards) -->
        <?php if (empty($regulations)): ?>
            <div class="berita-empty mt-4">
                <div class="berita-empty__icon"><i class="fas fa-balance-scale"></i></div>
                <h2 class="berita-empty__title">Regulasi Tidak Ditemukan</h2>
                <p class="berita-empty__desc">
                    Tidak ada dokumen regulasi yang cocok dengan kriteria pencarian atau filter Anda.
                </p>
                <a href="<?= site_url('regulasi') ?>" class="berita-cta__btn" style="background: var(--berita-blue-500); color: #ffffff;">
                    <i class="fas fa-rotate-left"></i>
                    <span>Tampilkan Semua Regulasi</span>
                </a>
            </div>
        <?php else: ?>
            <div class="row evt-gal-grid evt-gal-grid--compact">
                <?php foreach ($regulations as $reg):
                    $regSlug     = (string) ($reg['slug'] ?? '');
                    $detailUrl   = site_url('regulasi/' . $regSlug);
                    $downloadUrl = site_url('regulasi/' . $regSlug . '/unduh');
                    $hasFile     = ! empty($reg['current_file_id']);
                    $fileSizeKb  = ! empty($reg['file_size']) ? number_format((float) $reg['file_size'] / 1024, 0) : null;
                    $fileExtLbl  = strtoupper((string) ($reg['file_ext'] ?? 'PDF'));
                    $catCoverId  = (int) ($reg['category_cover_file_id'] ?? 0);
                    $coverImg    = $catCoverId > 0
                        ? site_url('file/' . $catCoverId)
                        : (! empty($reg['cover_file_id'])
                            ? site_url('file/' . (int) $reg['cover_file_id'])
                            : (! empty($reg['cover_image_path']) ? base_url($reg['cover_image_path']) : null));

                    $legalStatus = strtolower((string) ($reg['legal_status'] ?? 'active'));
                    if (in_array($legalStatus, ['amended', 'diubah'], true)) {
                        $dotClass   = 'is-amber';
                        $cardTone   = 'evt-gal-card--amber';
                        $statusWord = 'Diubah';
                    } elseif (in_array($legalStatus, ['revoked', 'dicabut', 'expired', 'kedaluwarsa'], true)) {
                        $dotClass   = 'is-slate';
                        $cardTone   = 'evt-gal-card--closed';
                        $statusWord = $legalStatus === 'expired' || $legalStatus === 'kedaluwarsa' ? 'Kedaluwarsa' : 'Dicabut';
                    } else {
                        $dotClass   = 'is-green';
                        $cardTone   = 'evt-gal-card--open';
                        $statusWord = 'Berlaku';
                    }

                    $docYear   = (string) ($reg['document_year'] ?? date('Y'));
                    $catLabel  = (string) ($reg['category_name'] ?? 'Regulasi PBJ');
                    $issuer    = (string) ($reg['issuer_name'] ?? 'Pemerintah');
                    $effDate   = ! empty($reg['effective_date'])
                        ? date('d M Y', strtotime((string) $reg['effective_date']))
                        : (! empty($reg['official_date']) ? date('d M Y', strtotime((string) $reg['official_date'])) : 'Tahun ' . $docYear);
                    $verNum    = (string) ($reg['current_version_number'] ?? '1');
                    $dlCount   = (int) ($reg['download_count'] ?? 0);

                    $modalPayload = json_encode([
                        'document_number' => $reg['document_number'] ?? '',
                        'title'           => $reg['title'] ?? '',
                        'category_name'   => $catLabel,
                        'issuer'          => $issuer,
                        'year'            => $docYear,
                        'official_date'   => ! empty($reg['official_date']) ? date('d F Y', strtotime((string) $reg['official_date'])) : '-',
                        'effective_date'  => ! empty($reg['effective_date']) ? date('d F Y', strtotime((string) $reg['effective_date'])) : '-',
                        'legal_status'    => $legalStatus,
                        'summary'         => $reg['summary'] ?? '',
                        'official_source' => $reg['official_source_url'] ?? '',
                        'has_file'        => $hasFile,
                        'file_size'       => $fileSizeKb ? $fileSizeKb . ' KB ' . $fileExtLbl : $fileExtLbl,
                        'detail_url'      => $detailUrl,
                        'download_url'    => $downloadUrl,
                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                        <article class="evt-gal-card evt-gal-card--compact <?= $cardTone ?>">
                            <?php if ($coverImg): ?>
                                <a href="<?= esc($detailUrl, 'attr') ?>" class="evt-gal-card__media">
                                    <img src="<?= esc($coverImg, 'attr') ?>"
                                        alt="<?= esc($reg['document_number'] ?? $reg['title'] ?? 'Regulasi PBJ') ?>"
                                        loading="lazy"
                                        onerror="this.parentElement.style.display='none';this.parentElement.nextElementSibling.style.display='flex';">
                                </a>
                                <a href="<?= esc($detailUrl, 'attr') ?>" class="reg-card-headstrip text-decoration-none" style="display: none;">
                                    <span class="reg-card-headstrip__left">
                                        <span class="reg-card-headstrip__yr"><?= esc($docYear) ?></span>
                                        <span class="reg-card-headstrip__ver">v<?= esc($verNum) ?></span>
                                        <span class="reg-card-headstrip__cat"><?= esc($catLabel) ?></span>
                                    </span>
                                    <span class="reg-card-headstrip__ico"><i class="fas fa-balance-scale"></i></span>
                                </a>
                            <?php else: ?>
                                <a href="<?= esc($detailUrl, 'attr') ?>" class="reg-card-headstrip text-decoration-none">
                                    <span class="reg-card-headstrip__left">
                                        <span class="reg-card-headstrip__yr"><?= esc($docYear) ?></span>
                                        <span class="reg-card-headstrip__ver">v<?= esc($verNum) ?></span>
                                        <span class="reg-card-headstrip__cat"><?= esc($catLabel) ?></span>
                                    </span>
                                    <span class="reg-card-headstrip__ico"><i class="fas fa-balance-scale"></i></span>
                                </a>
                            <?php endif; ?>

                            <div class="evt-gal-card__body">
                                <div class="evt-gal-card__meta">
                                    <span class="evt-status-inline min-w-0">
                                        <span class="evt-dot <?= $dotClass ?>"></span>
                                        <span class="st-text"><?= esc($statusWord) ?></span>
                                        <span class="sep">&middot;</span>
                                        <span class="type-text text-truncate"><?= esc($catLabel) ?></span>
                                    </span>
                                    <?php if (! empty($reg['is_featured'])): ?>
                                        <span class="evt-gal-card__cert" title="Regulasi Unggulan">
                                            <i class="fas fa-star"></i>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <h2 class="evt-gal-card__title" title="<?= esc(($reg['document_number'] ?? '') . ' — ' . ($reg['title'] ?? '')) ?>">
                                    <a href="<?= esc($detailUrl, 'attr') ?>">
                                        <?= esc($reg['document_number'] ?? 'Dokumen Regulasi') ?>
                                    </a>
                                </h2>

                                <div class="evt-gal-card__facts">
                                    <?php if (! empty($reg['title'])): ?>
                                        <p class="reg-gal-subject"><?= esc($reg['title']) ?></p>
                                    <?php endif; ?>
                                    <div class="evt-gal-card__fact" title="<?= esc($issuer) ?>">
                                        <i class="fas fa-university text-primary"></i>
                                        <span class="text-truncate"><?= esc($issuer) ?> &middot; <?= esc($effDate) ?></span>
                                    </div>
                                    <div class="evt-gal-card__fact">
                                        <i class="fas fa-download text-success"></i>
                                        <span class="text-truncate">v<?= esc($verNum) ?> &middot; <?= number_format($dlCount) ?>x unduh</span>
                                    </div>
                                </div>

                                <div class="evt-gal-card__footer">
                                    <span class="evt-gal-card__quota"><?= $hasFile ? esc(($fileSizeKb ? $fileSizeKb . ' KB ' : '') . $fileExtLbl) : 'Naskah JDIH' ?></span>
                                    <div class="reg-gal-actions">
                                        <button type="button"
                                            class="reg-gal-iconbtn"
                                            data-reg="<?= esc((string) $modalPayload, 'attr') ?>"
                                            onclick="openRegulationModalFromBtn(this)"
                                            title="Pratinjau Ringkas"
                                            aria-label="Pratinjau Ringkas">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($hasFile): ?>
                                            <a href="<?= esc($downloadUrl, 'attr') ?>" class="reg-gal-iconbtn is-dl" title="Unduh Berkas PDF" aria-label="Unduh Berkas PDF">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?= view('landing/components/bookmark_button', [
                                            'type'     => 'regulation',
                                            'id'       => (int) $reg['id'],
                                            'title'    => $reg['title'] ?? null,
                                            'size'     => 'sm',
                                            'iconOnly' => true,
                                        ]) ?>
                                        <a href="<?= esc($detailUrl, 'attr') ?>" class="evt-gal-cta is-primary">
                                            <span>Baca</span>
                                            <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- Centered Pagination (Exact Event Pagination) -->
            <?php if ($totalPages > 1): ?>
                <div class="berita-pagination mt-4">
                    <div class="berita-pagination__info">
                        Halaman <strong><?= $currentPage ?></strong> dari <strong><?= $totalPages ?></strong> &middot; <strong><?= number_format($totalRegulations) ?></strong> regulasi
                    </div>
                    <nav class="berita-pagination__list" aria-label="Navigasi Halaman Regulasi">
                        <a href="<?= esc($buildRegUrl(['page' => max(1, $currentPage - 1)]), 'attr') ?>"
                            class="berita-pgbtn <?= $currentPage <= 1 ? 'is-disabled' : '' ?>"
                            aria-label="Sebelumnya">
                            <i class="fas fa-chevron-left"></i>
                            <span class="d-none d-sm-inline">Sebelumnya</span>
                        </a>

                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php if ($p === 1 || $p === $totalPages || ($p >= $currentPage - 1 && $p <= $currentPage + 1)): ?>
                                <a href="<?= esc($buildRegUrl(['page' => $p]), 'attr') ?>"
                                    class="berita-pgbtn <?= $p === $currentPage ? 'is-active' : '' ?>">
                                    <?= $p ?>
                                </a>
                            <?php elseif ($p === 2 && $currentPage > 3): ?>
                                <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                            <?php elseif ($p === $totalPages - 1 && $currentPage < $totalPages - 2): ?>
                                <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <a href="<?= esc($buildRegUrl(['page' => min($totalPages, $currentPage + 1)]), 'attr') ?>"
                            class="berita-pgbtn <?= $currentPage >= $totalPages ? 'is-disabled' : '' ?>"
                            aria-label="Berikutnya">
                            <span class="d-none d-sm-inline">Berikutnya</span>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Compact Reference Strip: Hierarki Tata Norma & Siklus PBJ -->
        <div class="reg-ref-block mt-4" id="hierarki-regulasi">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="evt-d-section-title mb-0">
                    <span class="ico"><i class="fas fa-sitemap"></i></span>
                    <span>Hierarki Norma &amp; Siklus Pengadaan PBJ</span>
                </h2>
                <a href="<?= site_url('regulasi?sort=downloads') ?>" class="text-xs fw-bold text-primary text-decoration-none">
                    Regulasi Terpopuler <i class="fas fa-arrow-right ms-1"></i>
                </a>
            </div>

            <?php
            $regHierarchy = \App\Services\Landing\LandingChromeService::getFeatureHighlights('hierarki_hukum');
            if (! empty($regHierarchy)):
                $tierStyles = [
                    ['card' => 'red', 'ico' => 'fa-gavel text-danger', 'q' => 'Undang-Undang'],
                    ['card' => 'blue', 'ico' => 'fa-crown text-primary', 'q' => 'Perpres'],
                    ['card' => 'sky', 'ico' => 'fa-landmark text-info', 'q' => 'LKPP'],
                    ['card' => 'green', 'ico' => 'fa-map-marked-alt text-success', 'q' => 'Lampung'],
                ];
            ?>
                <div class="row g-2 mb-3">
                    <?php foreach (array_slice($regHierarchy, 0, 4) as $hIdx => $hr):
                        $st = $tierStyles[$hIdx % 4];
                        $hrUrl = ! empty($hr['link_url'])
                            ? (str_starts_with((string) $hr['link_url'], 'http') ? $hr['link_url'] : site_url(ltrim((string) $hr['link_url'], '/')))
                            : site_url('regulasi?q=' . urlencode($st['q']));
                    ?>
                        <div class="col-6 col-lg-3">
                            <a href="<?= esc($hrUrl, 'attr') ?>" class="reg-tier-card reg-tier-card--<?= esc($st['card']) ?>">
                                <span class="reg-tier-card__tag"><i class="fas <?= esc($st['ico']) ?>"></i> <?= esc(($hr['badge_text'] ?: ('Tier ' . ($hIdx + 1))) . (! empty($hr['code']) ? ' · ' . $hr['code'] : '')) ?></span>
                                <h3 class="reg-tier-card__title"><?= esc($hr['title'] ?? '') ?></h3>
                                <p class="reg-tier-card__sub"><?= esc(mb_strimwidth((string) ($hr['description'] ?? ($hr['subtitle'] ?? '')), 0, 88, '...')) ?></p>
                                <div class="reg-tier-card__foot"><span><?= esc($hr['subtitle'] ?? 'Lihat regulasi') ?></span><i class="fas fa-arrow-right"></i></div>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="row g-2 mb-3">
                    <div class="col-6 col-lg-3">
                        <a href="<?= site_url('regulasi?q=Undang-Undang') ?>" class="reg-tier-card reg-tier-card--red">
                            <span class="reg-tier-card__tag"><i class="fas fa-gavel text-danger"></i> Tier 1 &middot; UU RI</span>
                            <h3 class="reg-tier-card__title">Undang-Undang RI</h3>
                            <p class="reg-tier-card__sub">Landasan konstitusional pengelolaan keuangan &amp; belanja negara.</p>
                            <div class="reg-tier-card__foot"><span>UU 1/2004, 6/2023</span><i class="fas fa-arrow-right"></i></div>
                        </a>
                    </div>
                    <div class="col-6 col-lg-3">
                        <a href="<?= site_url('regulasi?q=Perpres') ?>" class="reg-tier-card reg-tier-card--blue">
                            <span class="reg-tier-card__tag"><i class="fas fa-crown text-primary"></i> Tier 2 &middot; Perpres</span>
                            <h3 class="reg-tier-card__title">Peraturan Presiden</h3>
                            <p class="reg-tier-card__sub">Regulasi payung utama PBJ Pemerintah &amp; perubahan terkini.</p>
                            <div class="reg-tier-card__foot"><span>Perpres 16/2018 jo 46/2025</span><i class="fas fa-arrow-right"></i></div>
                        </a>
                    </div>
                    <div class="col-6 col-lg-3">
                        <a href="<?= site_url('regulasi?q=LKPP') ?>" class="reg-tier-card reg-tier-card--sky">
                            <span class="reg-tier-card__tag"><i class="fas fa-landmark text-info"></i> Tier 3 &middot; PerLKPP</span>
                            <h3 class="reg-tier-card__title">Peraturan Lembaga LKPP</h3>
                            <p class="reg-tier-card__sub">Ketentuan teknis pelaksanaan penyedia, swakelola &amp; katalog.</p>
                            <div class="reg-tier-card__foot"><span>PerLKPP 12/2021, 9/2021</span><i class="fas fa-arrow-right"></i></div>
                        </a>
                    </div>
                    <div class="col-6 col-lg-3">
                        <a href="<?= site_url('regulasi?q=Lampung') ?>" class="reg-tier-card reg-tier-card--green">
                            <span class="reg-tier-card__tag"><i class="fas fa-map-marked-alt text-success"></i> Tier 4 &middot; Daerah</span>
                            <h3 class="reg-tier-card__title">Peraturan Daerah &amp; Pergub</h3>
                            <p class="reg-tier-card__sub">Implementasi lokal e-Katalog &amp; afirmasi UMKM Provinsi Lampung.</p>
                            <div class="reg-tier-card__foot"><span>Regulasi Pemprov Lampung</span><i class="fas fa-arrow-right"></i></div>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (! empty($visibleStages)): ?>
                <div class="pt-2 border-top">
                    <div class="reg-stage-strip">
                        <?php foreach ($visibleStages as $stg):
                            $stgId = (int) $stg['id'];
                            $isStgActive = (int) $selectedStage === $stgId;
                            $stgIcon = match (true) {
                                str_contains(strtolower((string) $stg['name']), 'perencanaan') => 'fa-clipboard-list',
                                str_contains(strtolower((string) $stg['name']), 'persiapan')   => 'fa-calculator',
                                str_contains(strtolower((string) $stg['name']), 'pemilihan')   => 'fa-users-cog',
                                str_contains(strtolower((string) $stg['name']), 'kontrak')     => 'fa-file-contract',
                                str_contains(strtolower((string) $stg['name']), 'serah')       => 'fa-handshake',
                                default                                                        => 'fa-check-circle',
                            };
                        ?>
                            <a href="<?= esc($buildRegUrl(['stage_id' => $isStgActive ? '' : $stgId, 'page' => null]), 'attr') ?>"
                                class="reg-stage-chip <?= $isStgActive ? 'is-active' : '' ?>">
                                <i class="fas <?= $stgIcon ?>" aria-hidden="true"></i>
                                <span><?= esc($stg['name']) ?></span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>

    </div>
</section>

<!-- Quick Preview Modal -->
<div class="modal fade" id="regulationQuickPreviewModal" tabindex="-1" aria-labelledby="regulationQuickPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content lp-cmodal__content">
            <div class="lp-cmodal__bar lp-cmodal__bar--primary"></div>
            <div class="modal-header text-white p-3 px-4 border-0" style="background: linear-gradient(135deg, #052244 0%, #082f5c 100%);">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-balance-scale text-warning fs-5"></i>
                    <h5 class="modal-title fw-bold text-white mb-0" id="regulationQuickPreviewModalLabel">Pratinjau Ringkas Regulasi</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4 bg-white">
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span id="modalStatusBadge" class="evt-d-pill evt-d-pill--green">Berlaku</span>
                    <span id="modalCategoryBadge" class="evt-d-pill evt-d-pill--blue">Kategori</span>
                </div>
                <h4 class="h5 fw-bold mb-1 text-dark" id="modalDocumentNumber">Nomor Dokumen</h4>
                <p class="mb-3 small text-secondary" id="modalTitle">Tentang Regulasi</p>

                <div class="row g-2 p-3 rounded-3 mb-3 small bg-light border">
                    <div class="col-md-6"><span class="text-muted">Penerbit:</span> <strong id="modalIssuer" class="text-dark">-</strong></div>
                    <div class="col-md-6"><span class="text-muted">Tahun:</span> <strong id="modalYear" class="text-dark">-</strong></div>
                    <div class="col-md-6"><span class="text-muted">Ditetapkan:</span> <strong id="modalOfficialDate" class="text-dark">-</strong></div>
                    <div class="col-md-6"><span class="text-muted">Berlaku:</span> <strong id="modalEffectiveDate" class="text-dark">-</strong></div>
                </div>

                <div class="small fw-bold text-uppercase text-muted mb-1">Ringkasan Materi Pokok</div>
                <div class="p-3 rounded-3 small mb-3 bg-white border text-dark" style="max-height: 190px; overflow-y: auto; line-height: 1.65;" id="modalSummary">
                    Ringkasan dokumen regulasi...
                </div>

                <div id="modalOfficialSourceBox" style="display: none;">
                    <a href="#" id="modalOfficialSourceLink" target="_blank" rel="noopener noreferrer" class="small text-decoration-none text-primary fw-bold d-inline-flex align-items-center gap-1">
                        <i class="fas fa-external-link-alt"></i> Buka Tautan Resmi JDIH / LKPP
                    </a>
                </div>
            </div>
            <div class="modal-footer p-3 px-4 d-flex flex-wrap justify-content-between gap-2 bg-light border-top">
                <button type="button" class="btn btn-light border radius-8 px-3 fw-semibold text-secondary" data-bs-dismiss="modal">Tutup</button>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary radius-8 px-3 fw-semibold" onclick="copyRegulationModalUrl()">
                        <i class="fas fa-link me-1"></i> Salin Tautan
                    </button>
                    <a href="#" id="modalDetailBtn" class="btn btn-outline-primary radius-8 px-3 fw-semibold">
                        Detail Lengkap
                    </a>
                    <a href="#" id="modalDownloadBtn" class="btn btn-primary radius-8 px-3 fw-semibold d-inline-flex align-items-center gap-1">
                        <i class="fas fa-download"></i> Unduh (<span id="modalFileSize">PDF</span>)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script>
    var currentModalDetailUrl = '';

    function showRegToast() {
        if (typeof window.lpShowToast === 'function') {
            window.lpShowToast('Tautan regulasi berhasil disalin ke papan klip!', 'success');
        }
    }

    function openRegulationModalFromBtn(btn) {
        if (!btn) return;
        var raw = btn.getAttribute('data-reg');
        if (!raw) return;
        try {
            openRegulationModal(JSON.parse(raw));
        } catch (e) {}
    }

    function openRegulationModal(data) {
        if (!data) return;
        currentModalDetailUrl = data.detail_url || window.location.href;

        document.getElementById('modalDocumentNumber').textContent = data.document_number || '-';
        document.getElementById('modalTitle').textContent = data.title || '-';
        document.getElementById('modalCategoryBadge').textContent = data.category_name || 'Regulasi';
        document.getElementById('modalIssuer').textContent = data.issuer || 'Pemerintah';
        document.getElementById('modalYear').textContent = data.year || '-';
        document.getElementById('modalOfficialDate').textContent = data.official_date || '-';
        document.getElementById('modalEffectiveDate').textContent = data.effective_date || '-';
        document.getElementById('modalSummary').textContent = data.summary || 'Belum ada ringkasan materi khusus. Unduh dokumen lengkap untuk membaca detail pasal.';
        document.getElementById('modalFileSize').textContent = data.file_size || 'PDF';

        var stBadge = document.getElementById('modalStatusBadge');
        var status = (data.legal_status || '').toLowerCase();
        if (status === 'amended' || status === 'diubah') {
            stBadge.className = 'evt-d-pill evt-d-pill--amber';
            stBadge.textContent = 'Diubah';
        } else if (status === 'revoked' || status === 'dicabut' || status === 'expired' || status === 'kedaluwarsa') {
            stBadge.className = 'evt-d-pill evt-d-pill--slate';
            stBadge.textContent = (status === 'expired' || status === 'kedaluwarsa') ? 'Kedaluwarsa' : 'Dicabut';
        } else {
            stBadge.className = 'evt-d-pill evt-d-pill--green';
            stBadge.textContent = 'Berlaku';
        }

        var srcBox = document.getElementById('modalOfficialSourceBox');
        var srcLink = document.getElementById('modalOfficialSourceLink');
        if (data.official_source) {
            srcLink.href = data.official_source;
            srcBox.style.display = 'block';
        } else {
            srcBox.style.display = 'none';
        }

        document.getElementById('modalDetailBtn').href = data.detail_url || '#';
        var dlBtn = document.getElementById('modalDownloadBtn');
        if (data.has_file && data.download_url) {
            dlBtn.href = data.download_url;
            dlBtn.style.display = 'inline-flex';
        } else {
            dlBtn.style.display = 'none';
        }

        var modalEl = document.getElementById('regulationQuickPreviewModal');
        if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            var modal = (typeof bootstrap.Modal.getInstance === 'function' ? bootstrap.Modal.getInstance(modalEl) : null) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    }

    function copyRegulationModalUrl() {
        var target = currentModalDetailUrl || window.location.href;
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(target).then(showRegToast).catch(function () {});
        } else {
            var tmp = document.createElement('input');
            tmp.value = target;
            document.body.appendChild(tmp);
            tmp.select();
            try { document.execCommand('copy'); showRegToast(); } catch (e) {}
            document.body.removeChild(tmp);
        }
    }
</script>
<?= $this->endSection() ?>
