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
$competencies        = $competencies ?? [];
$stats               = $stats ?? ['total' => 0, 'categories' => 0, 'downloaded' => 0, 'published' => 0, 'active_count' => 0];
$years               = $years ?? [];
$issuers             = $issuers ?? [];
$documentTypes       = $documentTypes ?? [];
$ownerUnits          = $ownerUnits ?? [];
$legalLabels         = $legalLabels ?? [];
$verifLabels         = $verifLabels ?? [];
$recentVerified      = $recentVerified ?? [];
$recentChanges       = $recentChanges ?? [];
$keyword             = (string) ($keyword ?? '');
$selectedCategory    = $selectedCategory ?? null;
$selectedCategoryObj = $selectedCategoryObj ?? null;
$selectedStatus      = (string) ($selectedStatus ?? '');
$selectedYear        = $selectedYear ?? null;
$selectedStage       = $selectedStage ?? null;
$selectedCompetency  = $selectedCompetency ?? null;
$selectedDocType     = (string) ($selectedDocType ?? '');
$selectedOwner       = (string) ($selectedOwner ?? '');
$selectedIssuer      = (string) ($selectedIssuer ?? '');
$selectedVerif       = (string) ($selectedVerif ?? '');
$includeArchive      = ! empty($includeArchive);
$selectedSort        = (string) ($selectedSort ?? 'newest');
$totalRegulations    = (int) ($totalRegulations ?? count($regulations));
$currentPage         = (int) ($currentPage ?? 1);
$totalPages          = (int) ($totalPages ?? 1);
$isUserLoggedIn      = session()->get('isLoggedIn') === true && (int) session()->get('user_id') > 0;

$basePath = ! empty($selectedCategoryObj['slug'])
    ? 'regulasi/kategori/' . $selectedCategoryObj['slug']
    : 'regulasi';

$buildRegUrl = static function (array $overrides = [], ?string $targetPath = null) use ($basePath, $keyword, $selectedCategory, $selectedCategoryObj, $selectedStatus, $selectedYear, $selectedStage, $selectedCompetency, $selectedDocType, $selectedOwner, $selectedIssuer, $selectedVerif, $includeArchive, $selectedSort): string {
    $path = $targetPath ?? $basePath;
    $params = [
        'q'                   => $keyword,
        'category_id'         => empty($selectedCategoryObj) ? ($selectedCategory ?? '') : '',
        'status'              => $selectedStatus,
        'year'                => $selectedYear ?? '',
        'stage_id'            => $selectedStage ?? '',
        'competency_id'       => $selectedCompetency ?? '',
        'document_type'       => $selectedDocType,
        'owner_unit'          => $selectedOwner,
        'issuer'              => $selectedIssuer,
        'verification_status' => $selectedVerif,
        'include_archive'     => $includeArchive ? '1' : '',
        'sort'                => ($selectedSort !== '' && $selectedSort !== 'newest') ? $selectedSort : '',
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

$activeCompLabel = 'Semua Kompetensi';
if (! empty($selectedCompetency)) {
    foreach ($competencies as $cp) {
        if ((int) ($cp['id'] ?? 0) === (int) $selectedCompetency) {
            $activeCompLabel = (string) ($cp['name'] ?? ('Kompetensi #' . (int) $selectedCompetency));
            break;
        }
    }
}

$sortOptions = [
    'newest'    => 'Terbaru',
    'year_desc' => 'Tahun Terbit',
    'views'     => 'Terbanyak Dilihat',
    'downloads' => 'Terpopuler (Unduh)',
    'number'    => 'Nomor Dokumen',
    'title'     => 'Judul (A–Z)',
];
$activeSortLabel    = $sortOptions[$selectedSort] ?? 'Terbaru';
$activeDocTypeLabel = $selectedDocType !== '' ? ($documentTypes[$selectedDocType] ?? $selectedDocType) : 'Jenis Dokumen';
$activeIssuerLabel  = $selectedIssuer !== '' ? $selectedIssuer : 'Penerbit';
$activeOwnerLabel   = $selectedOwner !== '' ? ($ownerUnits[$selectedOwner] ?? $selectedOwner) : 'Unit Pengelola';
$activeVerifLabel   = $selectedVerif !== '' ? ($verifLabels[$selectedVerif] ?? $selectedVerif) : 'Verifikasi Sumber';

$activeFilterChips = [];
if ($keyword !== '') {
    $activeFilterChips[] = ['label' => 'Cari: "' . $keyword . '"', 'url' => $buildRegUrl(['q' => '', 'page' => null])];
}
if (! empty($selectedCategory)) {
    $activeFilterChips[] = ['label' => 'Kategori: ' . $activeCategoryLabel, 'url' => $buildRegUrl(['category_id' => '', 'page' => null], 'regulasi')];
}
if ($selectedStatus !== '') {
    $activeFilterChips[] = ['label' => 'Status: ' . ($legalLabels[$selectedStatus] ?? $selectedStatus), 'url' => $buildRegUrl(['status' => '', 'page' => null])];
}
if (! empty($selectedYear)) {
    $activeFilterChips[] = ['label' => 'Tahun: ' . (int) $selectedYear, 'url' => $buildRegUrl(['year' => '', 'page' => null])];
}
if (! empty($selectedStage)) {
    $activeFilterChips[] = ['label' => 'Siklus: ' . $activeStageLabel, 'url' => $buildRegUrl(['stage_id' => '', 'page' => null])];
}
if (! empty($selectedCompetency)) {
    $activeFilterChips[] = ['label' => 'Kompetensi: ' . $activeCompLabel, 'url' => $buildRegUrl(['competency_id' => '', 'page' => null])];
}
if ($selectedDocType !== '') {
    $activeFilterChips[] = ['label' => 'Jenis: ' . $activeDocTypeLabel, 'url' => $buildRegUrl(['document_type' => '', 'page' => null])];
}
if ($selectedOwner !== '') {
    $activeFilterChips[] = ['label' => 'Unit: ' . $activeOwnerLabel, 'url' => $buildRegUrl(['owner_unit' => '', 'page' => null])];
}
if ($selectedIssuer !== '') {
    $activeFilterChips[] = ['label' => 'Penerbit: ' . $selectedIssuer, 'url' => $buildRegUrl(['issuer' => '', 'page' => null])];
}
if ($selectedVerif !== '') {
    $activeFilterChips[] = ['label' => 'Verifikasi: ' . $activeVerifLabel, 'url' => $buildRegUrl(['verification_status' => '', 'page' => null])];
}
if ($includeArchive) {
    $activeFilterChips[] = ['label' => 'Termasuk Arsip Historis', 'url' => $buildRegUrl(['include_archive' => '', 'page' => null])];
}

$hasAnyFilter     = ! empty($activeFilterChips) || $selectedSort !== 'newest';
$activeCountTotal = (int) ($stats['active_count'] ?? $stats['published'] ?? 0);
?>

<section class="evt-main-section evt-gallery-section evt-gallery-section--compact" id="regulation-gallery-section">
    <div class="container">

        <!-- Compact Mobile App Header (< 768px) -->
        <div class="evt-mob-appbar d-md-none">
            <a href="<?= site_url('/') ?>" class="evt-mob-appbar__back" aria-label="Beranda">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="min-w-0 flex-grow-1">
                <p class="evt-mob-appbar__title text-truncate mb-0"><?= esc(! empty($selectedCategoryObj['name']) ? $selectedCategoryObj['name'] : 'DIREL PBJ') ?></p>
            </div>
            <a href="<?= esc($buildRegUrl(['status' => 'active', 'page' => null]), 'attr') ?>" class="evt-mob-appbar__pill">
                <span class="evt-dot is-green"></span> <?= number_format($activeCountTotal) ?> berlaku
            </a>
        </div>

        <!-- Clean Editorial Header (Zero Poni, Aligned with Events Benchmark) -->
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
                        <?php if (! empty($selectedCompetency)): ?>
                            <input type="hidden" name="competency_id" value="<?= (int) $selectedCompetency ?>">
                        <?php endif; ?>
                        <?php if ($selectedSort !== '' && $selectedSort !== 'newest'): ?>
                            <input type="hidden" name="sort" value="<?= esc($selectedSort) ?>">
                        <?php endif; ?>
                        <?php if ($selectedDocType !== ''): ?>
                            <input type="hidden" name="document_type" value="<?= esc($selectedDocType) ?>">
                        <?php endif; ?>
                        <?php if ($selectedOwner !== ''): ?>
                            <input type="hidden" name="owner_unit" value="<?= esc($selectedOwner) ?>">
                        <?php endif; ?>
                        <?php if ($selectedIssuer !== ''): ?>
                            <input type="hidden" name="issuer" value="<?= esc($selectedIssuer) ?>">
                        <?php endif; ?>
                        <?php if ($selectedVerif !== ''): ?>
                            <input type="hidden" name="verification_status" value="<?= esc($selectedVerif) ?>">
                        <?php endif; ?>
                        <?php if ($includeArchive): ?>
                            <input type="hidden" name="include_archive" value="1">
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

        <!-- Single-Line Control Strip: Status Tabs + 1 Kategori Dropdown & Compact Filter Bar -->
        <?php $advCount = ($selectedOwner !== '' ? 1 : 0) + ($selectedIssuer !== '' ? 1 : 0) + ($selectedVerif !== '' ? 1 : 0) + (! empty($selectedCompetency) ? 1 : 0) + ($includeArchive ? 1 : 0); ?>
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

            <div class="d-flex align-items-center justify-content-between gap-2 d-md-none reg-mob-filterbar">
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold ws-reg-mob-filterbtn"
                        data-bs-toggle="offcanvas" data-bs-target="#regMobileFilterDrawer">
                    <i class="fas fa-sliders-h me-1"></i>Filter &amp; Urutkan
                    <?php if (count($activeFilterChips) > 0): ?>
                        <span class="badge bg-primary text-white rounded-pill ms-1"><?= count($activeFilterChips) ?></span>
                    <?php endif; ?>
                </button>
                <?php if ($hasAnyFilter): ?>
                    <a href="<?= esc(site_url($basePath), 'attr') ?>" class="evt-gal-reset m-0" title="Reset filter di tampilan ini">
                        <i class="fas fa-times"></i> Reset
                    </a>
                <?php endif; ?>
            </div>

            <div class="evt-dd-bar d-none d-md-flex">
                <!-- Dropdown Tunggal Kategori Regulasi (01–10) -->
                <?php if (! empty($visibleCategories)): ?>
                    <div class="dropdown evt-dd">
                        <button type="button"
                            class="evt-dd-btn <?= ! empty($selectedCategory) ? 'is-filtered' : '' ?>"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <i class="fas fa-layer-group text-primary evt-dd-btn__ico"></i>
                            <span class="text-truncate" style="max-width: 145px;"><?= esc($activeCategoryLabel) ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu" style="min-width: 260px;">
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
                                $catLabel = (! empty($cIt['code']) ? '[' . $cIt['code'] . '] ' : '') . ($cIt['name'] ?? '');
                            ?>
                                <li>
                                    <a class="evt-dd-item <?= $isAct ? 'is-active' : '' ?>" href="<?= esc($cUrl, 'attr') ?>">
                                        <span class="text-truncate" style="max-width: 205px;"><?= esc($catLabel) ?></span>
                                        <span class="evt-dd-count"><?= (int) ($cIt['regulation_count'] ?? $cIt['total_regulations'] ?? 0) ?></span>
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
                            <span class="text-truncate" style="max-width: 115px;"><?= esc($activeStageLabel) ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <li>
                                <a class="evt-dd-item <?= empty($selectedStage) ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['stage_id' => '', 'page' => null]), 'attr') ?>">
                                    <span>Semua Tahap PBJ</span>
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

                <!-- Dropdown Jenis Dokumen -->
                <?php if (! empty($documentTypes)): ?>
                    <div class="dropdown evt-dd">
                        <button type="button"
                            class="evt-dd-btn <?= $selectedDocType !== '' ? 'is-filtered' : '' ?>"
                            data-bs-toggle="dropdown"
                            aria-expanded="false">
                            <i class="fas fa-file-contract text-primary evt-dd-btn__ico"></i>
                            <span class="text-truncate" style="max-width: 110px;"><?= esc($activeDocTypeLabel) ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <li>
                                <a class="evt-dd-item <?= $selectedDocType === '' ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['document_type' => '', 'page' => null]), 'attr') ?>">
                                    <span>Semua Jenis Dokumen</span>
                                    <?php if ($selectedDocType === ''): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                </a>
                            </li>
                            <?php foreach ($documentTypes as $dtk => $dtl): ?>
                                <li>
                                    <a class="evt-dd-item <?= $selectedDocType === $dtk ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['document_type' => $dtk, 'page' => null]), 'attr') ?>">
                                        <span><?= esc($dtl) ?></span>
                                        <?php if ($selectedDocType === $dtk): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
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

                <!-- Dropdown Terpadu Filter Lanjutan (Verifikasi Sumber, Unit, Penerbit, Arsip) -->
                <div class="dropdown evt-dd">
                    <button type="button"
                        class="evt-dd-btn <?= $advCount > 0 ? 'is-filtered' : '' ?>"
                        data-bs-toggle="dropdown"
                        aria-expanded="false">
                        <i class="fas fa-sliders-h text-secondary evt-dd-btn__ico"></i>
                        <span>Filter<?= $advCount > 0 ? ' (' . $advCount . ')' : '' ?></span>
                        <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu reg-adv-dd" style="min-width: 240px; max-height: 360px; overflow-y: auto;">
                        <li>
                            <a class="evt-dd-item <?= $includeArchive ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['include_archive' => $includeArchive ? '' : '1', 'page' => null]), 'attr') ?>">
                                <span><i class="fas fa-archive me-1 text-secondary"></i> Sertakan Arsip Historis</span>
                                <?php if ($includeArchive): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                            </a>
                        </li>
                        <?php if (! empty($verifLabels)): ?>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li class="px-3 py-1 text-uppercase text-muted fw-bold" style="font-size: 10px;">Verifikasi Sumber</li>
                            <?php foreach ($verifLabels as $vk => $vl): ?>
                                <li>
                                    <a class="evt-dd-item <?= $selectedVerif === $vk ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['verification_status' => $selectedVerif === $vk ? '' : $vk, 'page' => null]), 'attr') ?>">
                                        <span><?= esc($vl) ?></span>
                                        <?php if ($selectedVerif === $vk): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if (! empty($ownerUnits)): ?>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li class="px-3 py-1 text-uppercase text-muted fw-bold" style="font-size: 10px;">Unit Pengelola</li>
                            <?php foreach ($ownerUnits as $ok => $ol): ?>
                                <li>
                                    <a class="evt-dd-item <?= $selectedOwner === $ok ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['owner_unit' => $selectedOwner === $ok ? '' : $ok, 'page' => null]), 'attr') ?>">
                                        <span><?= esc($ol) ?></span>
                                        <?php if ($selectedOwner === $ok): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if (! empty($issuers)): ?>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li class="px-3 py-1 text-uppercase text-muted fw-bold" style="font-size: 10px;">Penerbit</li>
                            <?php foreach ($issuers as $iss): ?>
                                <li>
                                    <a class="evt-dd-item <?= $selectedIssuer === $iss ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['issuer' => $selectedIssuer === $iss ? '' : $iss, 'page' => null]), 'attr') ?>">
                                        <span><?= esc($iss) ?></span>
                                        <?php if ($selectedIssuer === $iss): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if (! empty($competencies)): ?>
                            <li><hr class="dropdown-divider my-1"></li>
                            <li class="px-3 py-1 text-uppercase text-muted fw-bold" style="font-size: 10px;">Kompetensi PBJ</li>
                            <?php foreach ($competencies as $cp):
                                $cpId = (int) ($cp['id'] ?? 0);
                            ?>
                                <li>
                                    <a class="evt-dd-item <?= (int) $selectedCompetency === $cpId ? 'is-active' : '' ?>" href="<?= esc($buildRegUrl(['competency_id' => (int) $selectedCompetency === $cpId ? '' : $cpId, 'page' => null]), 'attr') ?>">
                                        <span class="text-truncate" style="max-width: 195px;"><?= esc(($cp['key'] ?? '') ? '[' . $cp['key'] . '] ' : '') ?><?= esc($cp['name'] ?? '') ?></span>
                                        <?php if ((int) $selectedCompetency === $cpId): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>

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
                    <a href="<?= esc(site_url($basePath), 'attr') ?>" class="evt-gal-reset" title="Reset semua filter">
                        <i class="fas fa-times"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Active Filter Chips (Tampil hanya saat filter aktif) -->
        <?php if (! empty($activeFilterChips)): ?>
            <div class="d-flex flex-wrap align-items-center gap-1 mb-3">
                <?php foreach ($activeFilterChips as $chip): ?>
                    <a href="<?= esc($chip['url'], 'attr') ?>" class="reg-active-chip">
                        <span><?= esc($chip['label']) ?></span>
                        <i class="fas fa-times"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- 4-Column Editorial Regulation Cards Grid (Matching Event Gallery Cards) -->
        <?php if (empty($regulations)): ?>
            <div class="berita-empty mt-4">
                <div class="berita-empty__icon"><i class="fas fa-balance-scale"></i></div>
                <h2 class="berita-empty__title">Regulasi Tidak Ditemukan</h2>
                <p class="berita-empty__desc">
                    Tidak ada dokumen regulasi yang cocok dengan kriteria pencarian atau filter Anda.
                </p>
                <div class="d-flex flex-wrap justify-content-center gap-2">
                    <?php if (! empty($selectedCategoryObj)): ?>
                        <a href="<?= site_url($basePath) ?>" class="berita-cta__btn" style="background: var(--berita-blue-500); color: #ffffff;">
                            <i class="fas fa-rotate-left"></i>
                            <span>Reset Filter di <?= esc($selectedCategoryObj['name']) ?></span>
                        </a>
                    <?php endif; ?>
                    <a href="<?= site_url('regulasi') ?>" class="berita-cta__btn" style="background: #f1f5f9; color: #0f172a;">
                        <span>Semua Regulasi PBJ</span>
                    </a>
                </div>
            </div>
        <?php else: ?>
            <div class="row evt-gal-grid evt-gal-grid--compact">
                <?php
                $bookmarkedIds  = $bookmarkedIds ?? [];
                $isUserLoggedIn = session()->get('isLoggedIn') === true && (int) session()->get('user_id') > 0;
                $highlightMatch = static function (string $text, string $kw): string {
                    $safe = esc($text);
                    $kw   = trim($kw);
                    if ($kw === '') {
                        return $safe;
                    }
                    return (string) preg_replace('/(' . preg_quote(esc($kw), '/') . ')/iu', '<mark class="px-1 rounded bg-warning-subtle text-dark">$1</mark>', $safe);
                };
                foreach ($regulations as $reg):
                    $regSlug     = (string) ($reg['slug'] ?? '');
                    $detailUrl   = site_url('regulasi/' . $regSlug);
                    $hasPrimary  = ! empty($reg['current_file_id']);
                    $hasCons     = ! empty($reg['consolidated_file_id']);
                    $hasFile     = $hasPrimary || $hasCons;
                    $rawExt      = trim((string) ($reg['file_ext'] ?? ''));
                    $mimeStr     = strtolower((string) ($reg['file_mime'] ?? ''));
                    $isMainPdf   = $hasPrimary && (strtolower($rawExt) === 'pdf' || $mimeStr === 'application/pdf');
                    $consExt     = trim((string) ($reg['consolidated_file_ext'] ?? ''));
                    $consMime    = strtolower((string) ($reg['consolidated_file_mime'] ?? ''));
                    $isConsPdf   = $hasCons && (strtolower($consExt) === 'pdf' || $consMime === 'application/pdf');
                    $isPdfDoc    = $isMainPdf || $isConsPdf;
                    $useConsPdf  = ! $isMainPdf && $isConsPdf;
                    $activeFileParam = ($useConsPdf || (! $hasPrimary && $hasCons)) ? '?file=consolidated' : '';
                    $downloadUrl = site_url('regulasi/' . $regSlug . '/unduh') . $activeFileParam;
                    $previewUrl  = site_url('regulasi/' . $regSlug . '/preview') . $activeFileParam;
                    $bytesMain   = (float) ($reg['file_size'] ?? 0);
                    $bytesCons   = (float) ($reg['consolidated_file_size'] ?? 0);
                    $activeBytes = ($useConsPdf || (! $hasPrimary && $hasCons)) ? $bytesCons : $bytesMain;
                    $fileSizeKb  = $activeBytes > 0 ? number_format($activeBytes / 1024, 0) : null;
                    $fileExtLbl  = ($useConsPdf || (! $hasPrimary && $hasCons))
                        ? ($consExt !== '' ? strtoupper($consExt) : ($isConsPdf ? 'PDF' : 'DOK'))
                        : ($rawExt !== '' ? strtoupper($rawExt) : ($mimeStr === 'application/pdf' ? 'PDF' : 'DOK'));
                    $catCoverId  = (int) ($reg['category_cover_file_id'] ?? 0);
                    $coverImg    = $catCoverId > 0
                        ? site_url('file/' . $catCoverId)
                        : (! empty($reg['cover_file_id'])
                            ? site_url('file/' . (int) $reg['cover_file_id'])
                            : (! empty($reg['cover_image_path']) ? base_url($reg['cover_image_path']) : null));

                    $legalStatus = strtolower((string) ($reg['legal_status'] ?? 'active'));
                    if (in_array($legalStatus, ['amended', 'diubah', 'under_review'], true)) {
                        $dotClass   = 'is-amber';
                        $cardTone   = 'evt-gal-card--amber';
                        $statusWord = $legalStatus === 'under_review' ? 'Dalam Kajian' : 'Diubah';
                    } elseif (in_array($legalStatus, ['revoked', 'dicabut', 'replaced', 'historical', 'superseded', 'not_applicable', 'expired', 'kedaluwarsa'], true)) {
                        $dotClass   = 'is-slate';
                        $cardTone   = 'evt-gal-card--closed';
                        $statusWord = ($legalLabels[$legalStatus] ?? '') ?: ($legalStatus === 'expired' ? 'Kedaluwarsa' : 'Dicabut / Arsip');
                    } elseif ($legalStatus === 'not_yet_effective') {
                        $dotClass   = 'is-amber';
                        $cardTone   = 'evt-gal-card--amber';
                        $statusWord = 'Belum Berlaku';
                    } else {
                        $dotClass   = 'is-green';
                        $cardTone   = 'evt-gal-card--open';
                        $statusWord = 'Berlaku';
                    }

                    $docYear   = (string) ($reg['document_year'] ?? date('Y'));
                    $catLabel  = (string) ($reg['category_name'] ?? 'Regulasi PBJ');
                    $issuer    = (string) ($reg['issuer_name'] ?? 'Pemerintah');
                    $effDate   = ! empty($reg['effective_date'])
                        ? \App\Services\Regulation\RegulationPublicService::formatIndonesianDate((string) $reg['effective_date'])
                        : (! empty($reg['official_date']) ? \App\Services\Regulation\RegulationPublicService::formatIndonesianDate((string) $reg['official_date']) : 'Tahun ' . $docYear);
                    $verNum    = (string) ($reg['current_version_number'] ?? '1');
                    $dlCount   = (int) ($reg['download_count'] ?? 0);
                    $viewCount = (int) ($reg['view_count'] ?? 0);

                    $modalPayload = json_encode([
                        'document_number' => $reg['document_number'] ?? '',
                        'title'           => $reg['title'] ?? '',
                        'category_name'   => $catLabel,
                        'issuer'          => $issuer,
                        'year'            => $docYear,
                        'official_date'   => \App\Services\Regulation\RegulationPublicService::formatIndonesianDate($reg['official_date'] ?? null),
                        'effective_date'  => \App\Services\Regulation\RegulationPublicService::formatIndonesianDate($reg['effective_date'] ?? null),
                        'legal_status'    => $legalStatus,
                        'status_label'    => $statusWord,
                        'status_tone'     => $dotClass === 'is-amber' ? 'amber' : ($dotClass === 'is-slate' ? 'slate' : 'green'),
                        'summary'         => $reg['summary'] ?? '',
                        'official_source' => \App\Services\Regulation\RegulationService::isSafeExternalUrl($reg['official_source_url'] ?? null) ? $reg['official_source_url'] : '',
                        'has_file'        => $hasFile,
                        'is_pdf'          => $isPdfDoc,
                        'file_size'       => $fileSizeKb ? $fileSizeKb . ' KB ' . $fileExtLbl : $fileExtLbl,
                        'detail_url'      => $detailUrl,
                        'interactive_url' => site_url('regulasi/' . $regSlug . '/mode-interaktif'),
                        'preview_url'     => $previewUrl,
                        'download_url'    => $downloadUrl,
                    ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                        <article class="evt-gal-card evt-gal-card--compact <?= $cardTone ?>">
                            <?php if ($coverImg): ?>
                                <a href="<?= esc($detailUrl, 'attr') ?>" class="evt-gal-card__media">
                                    <img src="<?= esc($coverImg, 'attr') ?>"
                                        alt="<?= esc(($reg['document_number'] ?? '') . ' — ' . ($reg['title'] ?? $catLabel)) ?>"
                                        width="800"
                                        height="450"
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
                                        <span class="type-text text-truncate"><?= esc(! empty($reg['document_type']) && isset($documentTypes[$reg['document_type']]) ? $documentTypes[$reg['document_type']] : $catLabel) ?></span>
                                    </span>
                                    <span class="d-inline-flex align-items-center gap-1 flex-shrink-0">
                                        <?php if ($hasCons): ?>
                                            <span class="badge bg-info-subtle text-info-emphasis" title="Salinan Konsolidasi Tersedia" style="font-size: 10px;">
                                                Konsolidasi
                                            </span>
                                        <?php endif; ?>
                                        <?php if (($reg['verification_status'] ?? '') === 'verified'): ?>
                                            <span class="text-success" title="Terverifikasi Sumber Resmi (DIREL PBJ)" style="font-size: 11px;">
                                                <i class="fas fa-shield-alt"></i>
                                            </span>
                                        <?php endif; ?>
                                        <?php if (! empty($reg['is_featured'])): ?>
                                            <span class="evt-gal-card__cert" title="Regulasi Unggulan">
                                                <i class="fas fa-star"></i>
                                            </span>
                                        <?php endif; ?>
                                    </span>
                                </div>

                                <h2 class="evt-gal-card__title" title="<?= esc(($reg['document_number'] ?? '') . ' — ' . ($reg['title'] ?? '')) ?>">
                                    <a href="<?= esc($detailUrl, 'attr') ?>">
                                        <?= $highlightMatch((string) ($reg['document_number'] ?? 'Dokumen Regulasi'), $keyword) ?>
                                    </a>
                                </h2>

                                <div class="evt-gal-card__facts">
                                    <?php if (! empty($reg['title'])): ?>
                                        <p class="reg-gal-subject"><?= $highlightMatch((string) $reg['title'], $keyword) ?></p>
                                    <?php endif; ?>
                                    <div class="evt-gal-card__fact" title="<?= esc($issuer) ?>">
                                        <i class="fas fa-university text-primary"></i>
                                        <span class="text-truncate"><?= $highlightMatch($issuer, $keyword) ?> &middot; <?= esc($effDate) ?></span>
                                    </div>
                                    <div class="evt-gal-card__fact">
                                        <i class="fas fa-eye text-info"></i>
                                        <span class="text-truncate">v<?= esc($verNum) ?> &middot; <?= number_format($viewCount) ?>x dilihat &middot; <?= number_format($dlCount) ?>x unduh</span>
                                    </div>
                                </div>

                                <div class="evt-gal-card__footer">
                                    <span class="evt-gal-card__quota"><?= $hasFile ? esc(($fileSizeKb ? $fileSizeKb . ' KB ' : '') . $fileExtLbl) : 'Naskah DIREL PBJ' ?></span>
                                    <div class="reg-gal-actions">
                                        <?php if ($isPdfDoc): ?>
                                            <a href="<?= esc(site_url('regulasi/' . $regSlug . '/mode-interaktif'), 'attr') ?>" class="reg-gal-iconbtn" title="Buka Mode Buku Interaktif" aria-label="Buka Mode Buku Interaktif">
                                                <i class="fas fa-book-reader text-primary"></i>
                                            </a>
                                        <?php endif; ?>
                                        <button type="button"
                                            class="reg-gal-iconbtn"
                                            data-reg="<?= esc((string) $modalPayload, 'attr') ?>"
                                            onclick="openRegulationModalFromBtn(this)"
                                            title="Pratinjau Ringkas"
                                            aria-label="Pratinjau Ringkas">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <?php if ($hasFile): ?>
                                            <a href="<?= esc($downloadUrl, 'attr') ?>" rel="nofollow" class="reg-gal-iconbtn is-dl" title="Unduh Berkas <?= esc($fileExtLbl, 'attr') ?>" aria-label="Unduh Berkas <?= esc($fileExtLbl, 'attr') ?>">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        <?php endif; ?>
                                        <?= view('landing/components/bookmark_button', [
                                            'type'         => 'regulation',
                                            'id'           => (int) $reg['id'],
                                            'title'        => $reg['title'] ?? null,
                                            'isLoggedIn'   => $isUserLoggedIn,
                                            'isBookmarked' => in_array((int) $reg['id'], $bookmarkedIds, true),
                                            'size'         => 'sm',
                                            'iconOnly'     => true,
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
                        <?php if ($currentPage <= 1): ?>
                            <span class="berita-pgbtn is-disabled" aria-disabled="true">
                                <i class="fas fa-chevron-left"></i>
                                <span class="d-none d-sm-inline">Sebelumnya</span>
                            </span>
                        <?php else: ?>
                            <a href="<?= esc($buildRegUrl(['page' => max(1, $currentPage - 1)]), 'attr') ?>"
                                class="berita-pgbtn"
                                aria-label="Sebelumnya">
                                <i class="fas fa-chevron-left"></i>
                                <span class="d-none d-sm-inline">Sebelumnya</span>
                            </a>
                        <?php endif; ?>

                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php if ($p === 1 || $p === $totalPages || ($p >= $currentPage - 1 && $p <= $currentPage + 1)): ?>
                                <a href="<?= esc($buildRegUrl(['page' => $p]), 'attr') ?>"
                                    class="berita-pgbtn <?= $p === $currentPage ? 'is-active' : '' ?>"
                                    <?= $p === $currentPage ? 'aria-current="page"' : '' ?>>
                                    <?= $p ?>
                                </a>
                            <?php elseif ($p === 2 && $currentPage > 3): ?>
                                <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                            <?php elseif ($p === $totalPages - 1 && $currentPage < $totalPages - 2): ?>
                                <span class="berita-pgbtn is-ellipsis">&hellip;</span>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($currentPage >= $totalPages): ?>
                            <span class="berita-pgbtn is-disabled" aria-disabled="true">
                                <span class="d-none d-sm-inline">Berikutnya</span>
                                <i class="fas fa-chevron-right"></i>
                            </span>
                        <?php else: ?>
                            <a href="<?= esc($buildRegUrl(['page' => min($totalPages, $currentPage + 1)]), 'attr') ?>"
                                class="berita-pgbtn"
                                aria-label="Berikutnya">
                                <span class="d-none d-sm-inline">Berikutnya</span>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        <?php endif; ?>
                    </nav>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <!-- Compact Reference Strip: Hierarki Tata Norma Hukum PBJ -->
        <div class="reg-ref-block mt-4" id="hierarki-regulasi">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <h2 class="evt-d-section-title mb-0">
                    <span class="ico"><i class="fas fa-sitemap"></i></span>
                    <span>Hierarki Norma Hukum PBJ</span>
                </h2>
                <a href="<?= esc($buildRegUrl(['sort' => 'downloads', 'page' => null]), 'attr') ?>" class="text-xs fw-bold text-primary text-decoration-none">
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
                <div class="row g-2">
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
                <div class="row g-2">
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

        </div>

    </div>
</section>

<!-- Quick Preview Modal -->
<div class="modal fade reg-quick-preview-modal" id="regulationQuickPreviewModal" tabindex="-1" aria-labelledby="regulationQuickPreviewModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg lp-cmodal-dialog">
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
                <div class="p-3 rounded-3 small mb-3 bg-white border text-dark" style="max-height: 190px; overflow-y: auto; line-height: 1.65; white-space: pre-line;" id="modalSummary">
                    Ringkasan dokumen regulasi...
                </div>

                <div id="modalOfficialSourceBox" style="display: none;">
                    <a href="#" id="modalOfficialSourceLink" target="_blank" rel="noopener noreferrer" class="small text-decoration-none text-primary fw-bold d-inline-flex align-items-center gap-1">
                        <i class="fas fa-external-link-alt"></i> Buka Tautan Sumber Resmi
                    </a>
                </div>
            </div>
            <div class="modal-footer p-3 px-4 d-flex flex-wrap justify-content-between gap-2 bg-light border-top">
                <button type="button" class="btn btn-light border radius-8 px-3 fw-semibold text-secondary" data-bs-dismiss="modal">Tutup</button>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <button type="button" class="btn btn-outline-secondary radius-8 px-3 fw-semibold" onclick="copyRegulationModalUrl()">
                        <i class="fas fa-link me-1"></i> Salin
                    </button>
                    <a href="#" id="modalDetailBtn" class="btn btn-outline-primary radius-8 px-3 fw-semibold">
                        Detail Lengkap
                    </a>
                    <a href="#" id="modalInteractiveBtn" class="btn btn-dark radius-8 px-3 fw-semibold" style="display: none; background: #082f5c; border-color: #082f5c;">
                        <i class="fas fa-book-reader text-warning me-1"></i> Mode Interaktif<?= ! $isUserLoggedIn ? ' (Login)' : '' ?>
                    </a>
                    <a href="#" id="modalPreviewBtn" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success radius-8 px-3 fw-semibold" style="display: none;">
                        <i class="fas fa-book-open me-1"></i> Baca PDF
                    </a>
                    <a href="#" id="modalDownloadBtn" rel="nofollow" class="btn btn-primary radius-8 px-3 fw-semibold d-inline-flex align-items-center gap-1" style="min-height: 44px;">
                        <i class="fas fa-download"></i> Unduh (<span id="modalFileSize">PDF</span>)
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Mobile Filter & Sort Offcanvas Drawer (< 768px) -->
<div class="offcanvas offcanvas-bottom rounded-top-4 d-md-none" tabindex="-1" id="regMobileFilterDrawer" aria-labelledby="regMobileFilterLabel" style="height: auto; max-height: 85vh;">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold text-navy" id="regMobileFilterLabel">
            <i class="fas fa-sliders-h text-primary me-2"></i>Filter &amp; Urutkan Regulasi
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body pb-4">
        <form method="get" action="<?= esc(site_url($basePath), 'attr') ?>" class="row g-3" id="regMobileFilterForm" data-default-action="<?= esc(site_url('regulasi'), 'attr') ?>">
            <?php if ($keyword !== ''): ?><input type="hidden" name="q" value="<?= esc($keyword) ?>"><?php endif; ?>
            <?php if ($selectedStatus !== ''): ?><input type="hidden" name="status" value="<?= esc($selectedStatus) ?>"><?php endif; ?>
            <div class="col-12">
                <label for="mobFilterCat" class="form-label small fw-bold mb-1">Kategori Regulasi (01–10)</label>
                <select id="mobFilterCat" name="<?= empty($selectedCategoryObj) ? 'category_id' : '' ?>" class="form-select" style="min-height: 44px; font-size: 16px;" data-current-cat="<?= (int) ($selectedCategory ?? 0) ?>">
                    <option value="" data-cat-url="<?= esc(site_url('regulasi'), 'attr') ?>">Semua Kategori</option>
                    <?php foreach ($visibleCategories as $vc):
                        $vcUrl = ! empty($vc['slug']) ? site_url('regulasi/kategori/' . $vc['slug']) : site_url('regulasi?category_id=' . (int) $vc['id']);
                    ?>
                        <option value="<?= (int) $vc['id'] ?>" data-cat-url="<?= esc($vcUrl, 'attr') ?>" <?= (int) $selectedCategory === (int) $vc['id'] ? 'selected' : '' ?>>
                            <?= ! empty($vc['code']) ? '[' . esc($vc['code']) . '] ' : '' ?><?= esc($vc['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label for="mobFilterYear" class="form-label small fw-bold mb-1">Tahun Terbit</label>
                <select id="mobFilterYear" name="year" class="form-select" style="min-height: 44px; font-size: 16px;">
                    <option value="">Semua Tahun</option>
                    <?php foreach ($years as $yr): ?>
                        <option value="<?= (int) $yr ?>" <?= (int) $selectedYear === (int) $yr ? 'selected' : '' ?>><?= (int) $yr ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label for="mobFilterType" class="form-label small fw-bold mb-1">Jenis Dokumen</label>
                <select id="mobFilterType" name="document_type" class="form-select" style="min-height: 44px; font-size: 16px;">
                    <option value="">Semua Jenis</option>
                    <?php foreach ($documentTypes as $dtk => $dtl): ?>
                        <option value="<?= esc($dtk, 'attr') ?>" <?= $selectedDocType === $dtk ? 'selected' : '' ?>><?= esc($dtl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12">
                <label for="mobFilterStage" class="form-label small fw-bold mb-1">12 Siklus PBJ</label>
                <select id="mobFilterStage" name="stage_id" class="form-select" style="min-height: 44px; font-size: 16px;">
                    <option value="">Semua Tahapan</option>
                    <?php foreach ($visibleStages as $vs): ?>
                        <option value="<?= (int) $vs['id'] ?>" <?= (int) $selectedStage === (int) $vs['id'] ? 'selected' : '' ?>><?= esc($vs['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label for="mobFilterOwner" class="form-label small fw-bold mb-1">Unit Pengelola</label>
                <select id="mobFilterOwner" name="owner_unit" class="form-select" style="min-height: 44px; font-size: 16px;">
                    <option value="">Semua Unit</option>
                    <?php foreach ($ownerUnits as $ok => $ol): ?>
                        <option value="<?= esc($ok, 'attr') ?>" <?= $selectedOwner === $ok ? 'selected' : '' ?>><?= esc($ol) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label for="mobFilterIssuer" class="form-label small fw-bold mb-1">Penerbit</label>
                <select id="mobFilterIssuer" name="issuer" class="form-select" style="min-height: 44px; font-size: 16px;">
                    <option value="">Semua Penerbit</option>
                    <?php foreach ($issuers as $iss): ?>
                        <option value="<?= esc($iss, 'attr') ?>" <?= $selectedIssuer === $iss ? 'selected' : '' ?>><?= esc($iss) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label for="mobFilterVerif" class="form-label small fw-bold mb-1">Verifikasi Sumber</label>
                <select id="mobFilterVerif" name="verification_status" class="form-select" style="min-height: 44px; font-size: 16px;">
                    <option value="">Semua Status</option>
                    <?php foreach ($verifLabels as $vk => $vl): ?>
                        <option value="<?= esc($vk, 'attr') ?>" <?= $selectedVerif === $vk ? 'selected' : '' ?>><?= esc($vl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6">
                <label for="mobFilterSort" class="form-label small fw-bold mb-1">Urutkan</label>
                <select id="mobFilterSort" name="sort" class="form-select" style="min-height: 44px; font-size: 16px;">
                    <?php foreach ($sortOptions as $sKey => $sLbl): ?>
                        <option value="<?= esc($sKey === 'newest' ? '' : $sKey, 'attr') ?>" <?= $selectedSort === $sKey ? 'selected' : '' ?>><?= esc($sLbl) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php if (! empty($competencies)): ?>
                <div class="col-12">
                    <label for="mobFilterComp" class="form-label small fw-bold mb-1">Kompetensi PBJ</label>
                    <select id="mobFilterComp" name="competency_id" class="form-select" style="min-height: 44px; font-size: 16px;">
                        <option value="">Semua Kompetensi</option>
                        <?php foreach ($competencies as $cp): ?>
                            <option value="<?= (int) ($cp['id'] ?? 0) ?>" <?= (int) $selectedCompetency === (int) ($cp['id'] ?? 0) ? 'selected' : '' ?>>
                                <?= esc(($cp['key'] ?? '') ? '[' . $cp['key'] . '] ' : '') ?><?= esc($cp['name'] ?? '') ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>
            <div class="col-12">
                <div class="form-check form-switch d-flex align-items-center gap-2 ps-0" style="min-height: 44px;">
                    <input class="form-check-input ms-0 flex-shrink-0" type="checkbox" name="include_archive" id="mobRegIncArch" value="1" <?= $includeArchive ? 'checked' : '' ?> style="width: 2.5em; height: 1.35em;">
                    <label class="form-check-label small" for="mobRegIncArch">Tampilkan Arsip Historis (Dicabut/Diganti)</label>
                </div>
            </div>
            <div class="col-12 d-flex gap-2">
                <a href="<?= esc(site_url($basePath), 'attr') ?>" class="btn btn-light border rounded-3 px-3" style="min-height: 44px; display: inline-flex; align-items: center;">Reset</a>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold flex-grow-1" style="min-height: 44px;">Terapkan Filter</button>
            </div>
        </form>
    </div>
</div>

<?php
$itemListElements = [];
foreach (array_slice($regulations, 0, 12) as $idx => $regItemLd) {
    if (empty($regItemLd['slug'])) {
        continue;
    }
    $itemListElements[] = [
        '@type'    => 'ListItem',
        'position' => $idx + 1,
        'url'      => site_url('regulasi/' . $regItemLd['slug']),
        'name'     => trim((string) (($regItemLd['document_number'] ?? '') . ' — ' . ($regItemLd['title'] ?? ''))),
    ];
}
$collectionLd = [
    '@context' => 'https://schema.org',
    '@type'    => 'CollectionPage',
    'name'     => ! empty($selectedCategoryObj['name']) ? 'Regulasi ' . $selectedCategoryObj['name'] . ' — DIREL PBJ' : 'Direktori Regulasi PBJ (DIREL PBJ) Provinsi Lampung',
    'url'      => $canonicalUrl ?? site_url($basePath),
    'description' => $metaDescription ?? 'Katalog resmi peraturan dan dokumen hukum Pengadaan Barang/Jasa Provinsi Lampung.',
    'isPartOf' => [
        '@type' => 'WebSite',
        'name'  => 'BegawiPengadaan — Biro PBJ Provinsi Lampung',
        'url'   => site_url('/'),
        'potentialAction' => [
            '@type'       => 'SearchAction',
            'target'      => site_url('regulasi') . '?q={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ],
];
if (! empty($itemListElements)) {
    $collectionLd['mainEntity'] = [
        '@type'           => 'ItemList',
        'numberOfItems'   => count($itemListElements),
        'itemListElement' => $itemListElements,
    ];
}
$breadcrumbLd = [
    '@context'        => 'https://schema.org',
    '@type'           => 'BreadcrumbList',
    'itemListElement' => array_values(array_filter([
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => site_url('/')],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'DIREL PBJ', 'item' => site_url('regulasi')],
        ! empty($selectedCategoryObj['name']) ? ['@type' => 'ListItem', 'position' => 3, 'name' => $selectedCategoryObj['name'], 'item' => site_url($basePath)] : null,
    ])),
];
?>
<script type="application/ld+json"><?= json_encode($collectionLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?></script>
<script type="application/ld+json"><?= json_encode($breadcrumbLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?></script>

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
        var tone    = data.status_tone || 'green';
        stBadge.className   = 'evt-d-pill evt-d-pill--' + tone;
        stBadge.textContent = data.status_label || 'Berlaku';

        var srcBox = document.getElementById('modalOfficialSourceBox');
        var srcLink = document.getElementById('modalOfficialSourceLink');
        if (data.official_source && /^https?:\/\//i.test(data.official_source)) {
            srcLink.href = data.official_source;
            srcBox.style.display = 'block';
        } else {
            srcBox.style.display = 'none';
        }

        document.getElementById('modalDetailBtn').href = data.detail_url || '#';
        var interBtn = document.getElementById('modalInteractiveBtn');
        if (interBtn) {
            if (data.has_file && data.is_pdf && data.interactive_url) {
                interBtn.href = data.interactive_url;
                interBtn.style.display = 'inline-flex';
            } else {
                interBtn.style.display = 'none';
            }
        }
        var pvBtn = document.getElementById('modalPreviewBtn');
        if (pvBtn) {
            if (data.has_file && data.is_pdf && data.preview_url) {
                pvBtn.href = data.preview_url;
                pvBtn.style.display = 'inline-flex';
            } else {
                pvBtn.style.display = 'none';
            }
        }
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

    document.addEventListener('DOMContentLoaded', function () {
        var mobForm = document.getElementById('regMobileFilterForm');
        var mobCat  = document.getElementById('mobFilterCat');
        if (mobForm && mobCat) {
            mobCat.addEventListener('change', function () {
                var opt = mobCat.options[mobCat.selectedIndex];
                var slugUrl = opt ? (opt.getAttribute('data-cat-url') || '') : '';
                if (slugUrl && slugUrl.indexOf('/kategori/') !== -1) {
                    mobForm.setAttribute('action', slugUrl.split('?')[0]);
                    mobCat.removeAttribute('name');
                } else {
                    mobForm.setAttribute('action', mobForm.getAttribute('data-default-action') || '<?= site_url('regulasi') ?>');
                    if (mobCat.value) {
                        mobCat.setAttribute('name', 'category_id');
                    } else {
                        mobCat.removeAttribute('name');
                    }
                }
            });
        }
    });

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
