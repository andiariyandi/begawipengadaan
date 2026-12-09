<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-knowledge.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-knowledge.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-knowledge.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$catalogType    = (string) ($catalogType ?? 'articles');
$items          = $items ?? [];
$pager          = $pager ?? null;
$q              = (string) ($q ?? '');
$featuredFilter = (string) ($featuredFilter ?? '');
$extraFilters   = $extraFilters ?? [];
$stats          = $stats ?? [];

$mediaTypeFilter = (string) ($extraFilters['media_type'] ?? '');
$stageFilter     = (string) ($extraFilters['stage'] ?? '');
$severityFilter  = (string) ($extraFilters['severity'] ?? '');
$categoryFilter  = (string) ($extraFilters['category'] ?? '');

$isVisualMedia = in_array($catalogType, ['multimedia', 'media', 'videos', 'gallery'], true);

$heroHeadings = [
    'multimedia' => ['title' => 'Multimedia &amp; Galeri <span>PBJ</span>', 'short' => 'Multimedia', 'base' => 'bunga-rampai/multimedia', 'ph' => 'Cari infografik, video tutorial, atau galeri...', 'unit' => 'media'],
    'media'      => ['title' => 'Media &amp; Infografik <span>PBJ</span>', 'short' => 'Media', 'base' => 'bunga-rampai/media', 'ph' => 'Cari diagram atau infografik pengadaan...', 'unit' => 'media'],
    'videos'     => ['title' => 'Video Pembelajaran <span>PBJ</span>', 'short' => 'Video PBJ', 'base' => 'bunga-rampai/video', 'ph' => 'Cari video tutorial SPSE atau webinar...', 'unit' => 'video'],
    'gallery'    => ['title' => 'Galeri Dokumentasi <span>Kegiatan</span>', 'short' => 'Galeri', 'base' => 'bunga-rampai/galeri', 'ph' => 'Cari dokumentasi bimtek atau kegiatan...', 'unit' => 'galeri'],
    'articles'   => ['title' => 'Artikel &amp; Opini <span>PBJ</span>', 'short' => 'Artikel', 'base' => 'bunga-rampai/artikel', 'ph' => 'Cari judul artikel, topik Perpres, atau kata kunci...', 'unit' => 'artikel'],
    'cases'      => ['title' => 'Studi Kasus <span>Lapangan</span>', 'short' => 'Studi Kasus', 'base' => 'bunga-rampai/studi-kasus', 'ph' => 'Cari studi kasus, sanggah, atau audit...', 'unit' => 'kasus'],
    'templates'  => ['title' => 'Template Dokumen <span>PBJ</span>', 'short' => 'Template', 'base' => 'bunga-rampai/template-dokumen', 'ph' => 'Cari format KAK, HPS, SPK, atau BAST...', 'unit' => 'template'],
    'faqs'       => ['title' => 'Tanya Jawab <span>(FAQ) PBJ</span>', 'short' => 'FAQ', 'base' => 'bunga-rampai/faq', 'ph' => 'Cari pertanyaan regulasi atau e-purchasing...', 'unit' => 'pertanyaan'],
];

$meta = $heroHeadings[$catalogType] ?? $heroHeadings['articles'];

$buildFilterUrl = static function (array $override) use ($meta, $q, $featuredFilter, $mediaTypeFilter, $stageFilter, $severityFilter, $categoryFilter): string {
    $params = [
        'q'        => $q !== '' ? $q : null,
        'featured' => $featuredFilter !== '' ? $featuredFilter : null,
        'type'     => $mediaTypeFilter !== '' ? $mediaTypeFilter : null,
        'stage'    => $stageFilter !== '' ? $stageFilter : null,
        'severity' => $severityFilter !== '' ? $severityFilter : null,
        'category' => $categoryFilter !== '' ? $categoryFilter : null,
    ];
    foreach ($override as $k => $v) {
        $params[$k] = ($v === null || $v === '') ? null : $v;
    }
    $clean = array_filter($params, static fn($v) => $v !== null && $v !== '');
    $qs = http_build_query($clean);
    return site_url($meta['base']) . ($qs !== '' ? '?' . $qs : '');
};

$hasActiveFilter = $q !== '' || $featuredFilter !== '' || $mediaTypeFilter !== '' || $stageFilter !== '' || $severityFilter !== '' || $categoryFilter !== '';

$pagerGroup = $catalogType;
if ($pager && $pager->getPageCount($pagerGroup) <= 1 && $pager->getPageCount('default') > 1) {
    $pagerGroup = 'default';
}
$currentPage = $pager ? max(1, (int) $pager->getCurrentPage($pagerGroup)) : 1;
$totalPages  = $pager ? max(1, (int) $pager->getPageCount($pagerGroup)) : 1;
$totalCount  = $pager ? (int) $pager->getTotal($pagerGroup) : (int) ($totalItems ?? count($items));
if ($totalCount === 0 && ! empty($items)) {
    $totalCount = count($items);
}

$resolveCover = static function (array $row): ?string {
    $isImg = false;
    if (! empty($row['file_original_name'])) {
        $ext = strtolower(pathinfo((string) $row['file_original_name'], PATHINFO_EXTENSION));
        $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true);
    }
    if (! empty($row['cover_url'])) {
        return str_starts_with((string) $row['cover_url'], 'http') ? (string) $row['cover_url'] : base_url(ltrim((string) $row['cover_url'], '/'));
    }
    if (! empty($row['cover_file_id']) && $isImg) {
        return site_url('file/' . (int) $row['cover_file_id']);
    }
    return null;
};

$totalMediaAll    = (int) ($stats['total_media'] ?? 0);
$totalArticlesAll = (int) ($stats['total_articles'] ?? 0);
$totalCasesAll    = (int) ($stats['total_cases'] ?? 0);
$totalTemplatesAll = (int) ($stats['total_templates'] ?? 0);
$totalFaqsAll     = (int) ($stats['total_faqs'] ?? 0);
$totalAll         = $totalMediaAll + $totalArticlesAll + $totalCasesAll + $totalTemplatesAll + $totalFaqsAll;
?>

<section class="evt-main-section evt-gallery-section evt-gallery-section--compact" id="kr-gallery-section">
    <div class="container">

        <!-- Compact Mobile Context Bar (< 768px) -->
        <div class="evt-mob-appbar d-md-none">
            <a href="<?= site_url('bunga-rampai') ?>" class="evt-mob-appbar__back" aria-label="Bunga Rampai">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="min-w-0 flex-grow-1">
                <span class="d-block text-muted" style="font-size: 10px; font-weight: 700; text-transform: uppercase;">Katalog Bunga Rampai</span>
                <p class="evt-mob-appbar__title text-truncate"><?= esc($meta['short']) ?></p>
            </div>
            <span class="evt-mob-appbar__pill">
                <span class="evt-dot is-green"></span> <?= number_format($totalCount) ?> item
            </span>
        </div>

        <!-- Editorial Header (Auto-collapses on < 768px leaving clean inline search at top) -->
        <div class="evt-gal-head evt-gal-head--compact">
            <nav class="news-detail-breadcrumb-clean mb-1" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
                <span class="sep">/</span>
                <a href="<?= site_url('bunga-rampai') ?>">Bunga Rampai</a>
                <span class="sep">/</span>
                <span class="current"><?= esc($meta['short']) ?></span>
            </nav>

            <div class="row align-items-end justify-content-between g-3">
                <div class="col-lg-7">
                    <div class="d-flex flex-wrap align-items-baseline gap-2 gap-md-3">
                        <h1 class="evt-gal-head__title"><?= $meta['title'] ?></h1>
                        <span class="evt-gal-head__count">
                            <span class="evt-dot is-green"></span>
                            <?= number_format($totalCount) ?> <?= esc($meta['unit']) ?> tersedia
                        </span>
                    </div>
                    <p class="evt-gal-head__lead mb-0"><?= esc($description ?? '') ?></p>
                </div>

                <div class="col-lg-5">
                    <form action="<?= site_url($meta['base']) ?>" method="get" class="evt-inline-search ms-lg-auto" role="search" aria-label="Cari di <?= esc($meta['short']) ?>">
                        <i class="fas fa-search evt-inline-search__icon" aria-hidden="true"></i>
                        <input type="text" name="q" value="<?= esc($q) ?>" placeholder="<?= esc($meta['ph']) ?>" aria-label="Kata kunci pencarian">
                        <?php if ($featuredFilter !== ''): ?><input type="hidden" name="featured" value="<?= esc($featuredFilter) ?>"><?php endif; ?>
                        <?php if ($mediaTypeFilter !== ''): ?><input type="hidden" name="type" value="<?= esc($mediaTypeFilter) ?>"><?php endif; ?>
                        <?php if ($stageFilter !== ''): ?><input type="hidden" name="stage" value="<?= esc($stageFilter) ?>"><?php endif; ?>
                        <?php if ($severityFilter !== ''): ?><input type="hidden" name="severity" value="<?= esc($severityFilter) ?>"><?php endif; ?>
                        <?php if ($categoryFilter !== ''): ?><input type="hidden" name="category" value="<?= esc($categoryFilter) ?>"><?php endif; ?>
                        <?php if ($q !== ''): ?>
                            <a href="<?= site_url($meta['base']) ?>" class="evt-inline-search__clear" title="Hapus pencarian"><i class="fas fa-times"></i></a>
                        <?php endif; ?>
                        <button type="submit" class="evt-inline-search__btn">Cari</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Single-Line Sub-Menu Tabs + Contextual Dropdown Filters -->
        <div class="evt-gal-controls">
            <div class="evt-view-tabs kr-gal-tabs" role="navigation" aria-label="Kategori Bunga Rampai">
                <a href="<?= site_url('bunga-rampai') ?>" class="evt-view-tab">
                    <i class="fas fa-th-large"></i><span>Semua</span><span class="evt-tab-cnt"><?= number_format($totalAll) ?></span>
                </a>
                <a href="<?= site_url('bunga-rampai/multimedia') ?>" class="evt-view-tab <?= $isVisualMedia ? 'active' : '' ?>">
                    <i class="fas fa-photo-video"></i><span>Multimedia</span><span class="evt-tab-cnt"><?= number_format($totalMediaAll) ?></span>
                </a>
                <a href="<?= site_url('bunga-rampai/artikel') ?>" class="evt-view-tab <?= $catalogType === 'articles' ? 'active' : '' ?>">
                    <i class="fas fa-newspaper"></i><span>Artikel</span><span class="evt-tab-cnt"><?= number_format($totalArticlesAll) ?></span>
                </a>
                <a href="<?= site_url('bunga-rampai/studi-kasus') ?>" class="evt-view-tab <?= $catalogType === 'cases' ? 'active' : '' ?>">
                    <i class="fas fa-briefcase"></i><span>Studi Kasus</span><span class="evt-tab-cnt"><?= number_format($totalCasesAll) ?></span>
                </a>
                <a href="<?= site_url('bunga-rampai/template-dokumen') ?>" class="evt-view-tab <?= $catalogType === 'templates' ? 'active' : '' ?>">
                    <i class="fas fa-file-download"></i><span>Template</span><span class="evt-tab-cnt"><?= number_format($totalTemplatesAll) ?></span>
                </a>
                <a href="<?= site_url('bunga-rampai/faq') ?>" class="evt-view-tab <?= $catalogType === 'faqs' ? 'active' : '' ?>">
                    <i class="fas fa-question-circle"></i><span>FAQ</span><span class="evt-tab-cnt"><?= number_format($totalFaqsAll) ?></span>
                </a>
            </div>

            <div class="evt-dd-bar">
                <?php if ($catalogType === 'multimedia'):
                    $typeMap = ['' => 'Semua Tipe Media', 'image' => 'Infografik', 'video' => 'Video PBJ', 'gallery' => 'Galeri Kegiatan'];
                    $typeKey = in_array($mediaTypeFilter, ['video', 'videos', 'youtube'], true) ? 'video' : (in_array($mediaTypeFilter, ['gallery', 'galeri'], true) ? 'gallery' : (in_array($mediaTypeFilter, ['image', 'infografik', 'infografis'], true) ? 'image' : ''));
                ?>
                    <div class="dropdown evt-dd">
                        <button type="button" class="evt-dd-btn <?= $typeKey !== '' ? 'is-filtered' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-photo-video text-primary evt-dd-btn__ico"></i>
                            <span><?= esc($typeMap[$typeKey] ?? 'Semua Tipe Media') ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <?php foreach ($typeMap as $tk => $tl): ?>
                                <li><a class="evt-dd-item <?= $typeKey === $tk ? 'is-active' : '' ?>" href="<?= esc($buildFilterUrl(['type' => $tk]), 'attr') ?>"><span><?= esc($tl) ?></span><?php if ($typeKey === $tk): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                <?php elseif ($catalogType === 'articles'):
                    $stages = ['Perencanaan', 'Persiapan', 'Pemilihan', 'Pelaksanaan Kontrak', 'Serah Terima'];
                ?>
                    <div class="dropdown evt-dd">
                        <button type="button" class="evt-dd-btn <?= $stageFilter !== '' ? 'is-filtered' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-layer-group text-primary evt-dd-btn__ico"></i>
                            <span><?= esc($stageFilter !== '' ? $stageFilter : 'Semua Tahap PBJ') ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <li><a class="evt-dd-item <?= $stageFilter === '' ? 'is-active' : '' ?>" href="<?= esc($buildFilterUrl(['stage' => '']), 'attr') ?>"><span>Semua Tahap PBJ</span><?php if ($stageFilter === ''): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <?php foreach ($stages as $stg): ?>
                                <li><a class="evt-dd-item <?= $stageFilter === $stg ? 'is-active' : '' ?>" href="<?= esc($buildFilterUrl(['stage' => $stg]), 'attr') ?>"><span><?= esc($stg) ?></span><?php if ($stageFilter === $stg): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                <?php elseif ($catalogType === 'cases'):
                    $sevMap = ['' => 'Semua Risiko', 'critical' => 'Risiko Kritis', 'high' => 'Risiko Tinggi', 'medium' => 'Risiko Sedang', 'low' => 'Risiko Rendah'];
                ?>
                    <div class="dropdown evt-dd">
                        <button type="button" class="evt-dd-btn <?= $severityFilter !== '' ? 'is-filtered' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-shield-alt text-danger evt-dd-btn__ico"></i>
                            <span><?= esc($sevMap[$severityFilter] ?? 'Semua Risiko') ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <?php foreach ($sevMap as $sk => $sl): ?>
                                <li><a class="evt-dd-item <?= $severityFilter === $sk ? 'is-active' : '' ?>" href="<?= esc($buildFilterUrl(['severity' => $sk]), 'attr') ?>"><span><?= esc($sl) ?></span><?php if ($severityFilter === $sk): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                <?php elseif ($catalogType === 'templates'):
                    $cats = ['KAK', 'HPS', 'Kontrak', 'BAST', 'Evaluasi'];
                ?>
                    <div class="dropdown evt-dd">
                        <button type="button" class="evt-dd-btn <?= $categoryFilter !== '' ? 'is-filtered' : '' ?>" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-tag text-warning evt-dd-btn__ico"></i>
                            <span><?= esc($categoryFilter !== '' ? $categoryFilter : 'Semua Format') ?></span>
                            <i class="fas fa-chevron-down evt-dd-btn__caret"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-md-end evt-dd-menu">
                            <li><a class="evt-dd-item <?= $categoryFilter === '' ? 'is-active' : '' ?>" href="<?= esc($buildFilterUrl(['category' => '']), 'attr') ?>"><span>Semua Format</span><?php if ($categoryFilter === ''): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <?php foreach ($cats as $ct): ?>
                                <li><a class="evt-dd-item <?= $categoryFilter === $ct ? 'is-active' : '' ?>" href="<?= esc($buildFilterUrl(['category' => $ct]), 'attr') ?>"><span><?= esc($ct) ?></span><?php if ($categoryFilter === $ct): ?><i class="fas fa-check evt-dd-check"></i><?php endif; ?></a></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if (in_array($catalogType, ['articles', 'cases', 'templates'], true)): ?>
                    <a href="<?= esc($buildFilterUrl(['featured' => $featuredFilter === '1' ? '' : '1']), 'attr') ?>" class="evt-dd-btn <?= $featuredFilter === '1' ? 'is-filtered' : '' ?>">
                        <i class="fas fa-star text-warning evt-dd-btn__ico"></i>
                        <span>Unggulan</span>
                    </a>
                <?php endif; ?>

                <?php if ($hasActiveFilter): ?>
                    <a href="<?= site_url($meta['base']) ?>" class="evt-gal-reset"><i class="fas fa-times"></i> Reset</a>
                <?php endif; ?>
            </div>
        </div>

        <!-- ================================================================
             AJAX ZONE: 4-COLUMN GALLERY / FAQ ACCORDION + PAGINATION
             ================================================================ -->
        <div class="kr-ajax-zone" id="krCatalogZone" data-kr-ajax-zone="krCatalogZone">
            <?php if (empty($items)): ?>
                <div class="berita-empty mt-4">
                    <div class="berita-empty__icon"><i class="fas fa-folder-open"></i></div>
                    <h2 class="berita-empty__title">Konten Tidak Ditemukan</h2>
                    <p class="berita-empty__desc">
                        <?= $q !== ''
                            ? 'Tidak ada konten cocok untuk kata kunci "' . esc($q) . '". Silakan coba filter atau kata kunci lain.'
                            : 'Belum ada konten tersedia pada kategori ini.' ?>
                    </p>
                    <a href="<?= site_url($meta['base']) ?>" class="berita-cta__btn berita-cta__btn--primary">
                        <i class="fas fa-rotate-left"></i> <span>Tampilkan Semua</span>
                    </a>
                </div>

            <?php elseif ($catalogType === 'faqs'): ?>
                <div class="accordion mt-2" id="krCatalogFaqAccordion">
                    <?php foreach ($items as $idx => $faq):
                        $cId = 'krCatFaq_' . (int) $faq['id'];
                    ?>
                        <div class="accordion-item kr-faq-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button <?= $idx === 0 ? '' : 'collapsed' ?> py-3 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#<?= esc($cId) ?>" aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>">
                                    <i class="fas fa-question-circle text-primary me-2"></i>
                                    <span><?= esc($faq['title']) ?></span>
                                </button>
                            </h2>
                            <div id="<?= esc($cId) ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>" data-bs-parent="#krCatalogFaqAccordion">
                                <div class="accordion-body bg-white py-3 px-3">
                                    <div class="knowledge-content mb-2"><?= nl2br(esc($faq['content'] ?? $faq['summary'] ?? '')) ?></div>
                                    <div class="pt-2 border-top d-flex flex-wrap align-items-center justify-content-between gap-2">
                                        <span class="evt-d-pill evt-d-pill--slate">
                                            <i class="fas fa-balance-scale"></i> <?= esc($faq['legal_basis'] ?? 'Regulasi PBJ Pemerintah') ?>
                                        </span>
                                        <?= view('landing/components/bookmark_button', [
                                            'type'  => 'knowledge_faq',
                                            'id'    => (int) $faq['id'],
                                            'title' => $faq['title'] ?? null,
                                            'size'  => 'sm',
                                        ]) ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($catalogType === 'templates'): ?>
                <div class="row g-3 mt-1">
                    <?php foreach ($items as $tpl):
                        $ext    = strtoupper((string) ($tpl['file_extension'] ?? 'DOCX'));
                        $extCls = match ($ext) {
                            'PDF'         => 'kr-ext--pdf',
                            'XLS', 'XLSX' => 'kr-ext--xlsx',
                            'PPT', 'PPTX' => 'kr-ext--pptx',
                            default       => 'kr-ext--docx',
                        };
                        $sizeKb = ! empty($tpl['file_size_bytes']) ? number_format((float) $tpl['file_size_bytes'] / 1024, 0) . ' KB' : 'Siap Unduh';
                        $dlUrl  = route_to('public.knowledge.templates.download', $tpl['slug']);
                        $detUrl = route_to('public.knowledge.templates.detail', $tpl['slug']);
                    ?>
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                            <article class="kr-template-box">
                                <div class="kr-template-box__top">
                                    <span class="kr-template-box__ext <?= $extCls ?>"><?= esc($ext) ?></span>
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <?php if (! empty($tpl['document_version'])): ?>
                                            <span class="evt-d-pill evt-d-pill--slate"><?= esc($tpl['document_version']) ?></span>
                                        <?php endif; ?>
                                        <span class="evt-d-pill evt-d-pill--blue"><?= esc($sizeKb) ?></span>
                                    </div>
                                </div>
                                <h2 class="kr-template-box__title" title="<?= esc($tpl['title'] ?? '') ?>">
                                    <a href="<?= esc($detUrl, 'attr') ?>"><?= esc($tpl['title'] ?? '-') ?></a>
                                </h2>
                                <div class="kr-template-box__meta">
                                    <?= esc($tpl['document_category'] ?? 'Standar PBJ Lampung') ?>
                                    <?php if (! empty($tpl['summary'])): ?>
                                        &middot; <?= esc(mb_strimwidth((string) $tpl['summary'], 0, 56, '...')) ?>
                                    <?php endif; ?>
                                </div>
                                <div class="kr-template-box__actions">
                                    <a href="<?= esc($dlUrl, 'attr') ?>" class="kr-btn kr-btn--sm kr-btn--primary flex-grow-1">
                                        <i class="fas fa-download"></i> Unduh
                                    </a>
                                    <a href="<?= esc($detUrl, 'attr') ?>" class="kr-btn kr-btn--sm kr-btn--neutral" title="Petunjuk & Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?= view('landing/components/bookmark_button', [
                                        'type'     => 'knowledge_template',
                                        'id'       => (int) $tpl['id'],
                                        'title'    => $tpl['title'] ?? null,
                                        'size'     => 'sm',
                                        'iconOnly' => true,
                                    ]) ?>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php elseif ($isVisualMedia): ?>
                <div class="row evt-gal-grid evt-gal-grid--compact">
                    <?php foreach ($items as $m):
                        $mType       = (string) ($m['type'] ?? 'image');
                        $isVideo     = ! empty($m['is_video']);
                        $slidesCount = (int) ($m['slides_count'] ?? count($m['slides'] ?? []));
                        $typeLabel   = match ($mType) {
                            'youtube', 'video_file' => 'Video PBJ',
                            'gallery'               => 'Galeri Foto',
                            default                 => 'Infografik',
                        };
                        $dotCls   = $isVideo ? 'is-amber' : 'is-green';
                        $cardTone = $isVideo ? 'evt-gal-card--amber' : 'evt-gal-card--open';
                        $modalPayload = json_encode([
                            'id'             => (int) ($m['id'] ?? 0),
                            'title'          => $m['title'] ?? 'Multimedia PBJ',
                            'caption'        => $m['caption'] ?? '',
                            'type'           => $mType,
                            'type_label'     => $typeLabel,
                            'date'           => ! empty($m['published_at']) ? date('d M Y', strtotime((string) $m['published_at'])) : 'Terbaru',
                            'location'       => $m['location'] ?? '',
                            'likes_count'    => (int) ($m['likes_count'] ?? 24),
                            'views_count'    => (int) ($m['views_count'] ?? 150),
                            'external_url'   => $m['external_url'] ?? '',
                            'preview_url'    => $m['preview_url'] ?? '',
                            'embed_url'      => $m['embed_url'] ?? '',
                            'video_file_url' => $m['video_file_url'] ?? '',
                            'is_video'       => $isVideo,
                            'slides'         => $m['slides'] ?? [],
                            'hashtags'       => $m['hashtags'] ?? ['#PBJLampung'],
                        ], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
                    ?>
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                            <article class="evt-gal-card evt-gal-card--compact <?= $cardTone ?>">
                                <div class="evt-gal-card__media kr-media-stage"
                                     role="button"
                                     tabindex="0"
                                     data-kr-media="<?= esc((string) $modalPayload, 'attr') ?>"
                                     onclick="openMediaModalFromEl(this, 0)"
                                     onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openMediaModalFromEl(this,0);}">
                                    <?php if (! empty($m['preview_url'])): ?>
                                        <img src="<?= esc((string) $m['preview_url'], 'attr') ?>" alt="<?= esc($m['alt_text'] ?? $m['title'] ?? '') ?>" loading="lazy">
                                    <?php else: ?>
                                        <div class="kr-gal-media--fallback">
                                            <i class="fas <?= $isVideo ? 'fa-play-circle' : 'fa-images' ?>"></i>
                                            <span><?= esc($m['title'] ?? 'Multimedia PBJ') ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <span class="kr-media-type-badge <?= $isVideo ? 'is-video' : '' ?>">
                                        <i class="fas <?= $isVideo ? 'fa-play' : ($mType === 'gallery' ? 'fa-images' : 'fa-image') ?>"></i>
                                        <?= esc($typeLabel) ?>
                                    </span>

                                    <?php if ($slidesCount > 1): ?>
                                        <span class="kr-media-slides-badge"><i class="fas fa-clone"></i> <?= $slidesCount ?></span>
                                    <?php endif; ?>

                                    <?php if ($isVideo): ?>
                                        <span class="kr-media-play-badge" aria-hidden="true"><i class="fas fa-play" style="margin-left: 2px;"></i></span>
                                    <?php endif; ?>
                                </div>

                                <div class="evt-gal-card__body">
                                    <div class="evt-gal-card__meta">
                                        <span class="evt-status-inline min-w-0">
                                            <span class="evt-dot <?= $dotCls ?>"></span>
                                            <span class="st-text"><?= esc($typeLabel) ?></span>
                                            <span class="sep">&middot;</span>
                                            <span class="type-text text-truncate"><?= $slidesCount > 1 ? $slidesCount . ' Slide' : 'Media PBJ' ?></span>
                                        </span>
                                    </div>
                                    <h2 class="evt-gal-card__title" title="<?= esc($m['title'] ?? '') ?>">
                                        <a href="javascript:void(0)" data-kr-media="<?= esc((string) $modalPayload, 'attr') ?>" onclick="openMediaModalFromEl(this, 0)">
                                            <?= esc($m['title'] ?? '-') ?>
                                        </a>
                                    </h2>
                                    <div class="evt-gal-card__facts">
                                        <?php if (! empty($m['caption'])): ?>
                                            <div class="evt-gal-card__fact"><i class="fas fa-align-left text-primary"></i><span class="text-truncate"><?= esc($m['caption']) ?></span></div>
                                        <?php endif; ?>
                                        <div class="evt-gal-card__fact"><i class="far fa-eye text-info"></i><span><?= number_format((int) ($m['views_count'] ?? 150)) ?> dilihat &middot; <?= number_format((int) ($m['likes_count'] ?? 24)) ?> suka</span></div>
                                    </div>
                                    <div class="evt-gal-card__footer">
                                        <span class="evt-gal-card__quota"><?= $isVideo ? 'Putar Video' : ($slidesCount > 1 ? 'Geser ' . $slidesCount . ' Slide' : 'Lihat Media') ?></span>
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <?= view('landing/components/bookmark_button', [
                                                'type'     => 'knowledge_media',
                                                'id'       => (int) ($m['id'] ?? 0),
                                                'title'    => $m['title'] ?? null,
                                                'size'     => 'sm',
                                                'iconOnly' => true,
                                            ]) ?>
                                            <button type="button" class="evt-gal-cta is-primary border-0" data-kr-media="<?= esc((string) $modalPayload, 'attr') ?>" onclick="openMediaModalFromEl(this, 0)">
                                                <span><?= $isVideo ? 'Putar' : 'Buka' ?></span>
                                                <i class="fas <?= $isVideo ? 'fa-play' : 'fa-expand' ?>"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>

            <?php else: // ARTICLES & CASE STUDIES 4-COLUMN GALLERY ?>
                <div class="row evt-gal-grid evt-gal-grid--compact">
                    <?php foreach ($items as $row):
                        $isCase    = $catalogType === 'cases';
                        $detUrl    = route_to($isCase ? 'public.knowledge.case-study.detail' : 'public.knowledge.article.detail', $row['slug']);
                        $bmType    = $isCase ? 'knowledge_case' : 'knowledge_article';
                        $coverImg  = $resolveCover($row);
                        $sev       = strtolower((string) ($row['case_severity'] ?? 'medium'));
                        $sevLabel  = match ($sev) { 'critical' => 'Kritis', 'high' => 'Tinggi', 'low' => 'Rendah', default => 'Sedang' };
                        $dotCls    = $isCase ? (in_array($sev, ['critical', 'high'], true) ? 'is-amber' : 'is-green') : 'is-blue';
                        $cardTone  = $isCase ? (in_array($sev, ['critical', 'high'], true) ? 'evt-gal-card--amber' : 'evt-gal-card--open') : 'evt-gal-card--open';
                        $pubDate   = ! empty($row['published_at']) ? date('d M Y', strtotime((string) $row['published_at'])) : 'Terbaru';
                    ?>
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                            <article class="evt-gal-card evt-gal-card--compact <?= $cardTone ?>">
                                <a href="<?= esc($detUrl, 'attr') ?>" class="evt-gal-card__media">
                                    <?php if ($coverImg): ?>
                                        <img src="<?= esc($coverImg, 'attr') ?>" alt="<?= esc($row['title'] ?? '') ?>" loading="lazy"
                                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                        <div class="kr-gal-media--fallback <?= $isCase ? 'kr-gal-media--case' : '' ?>" style="display: none;">
                                            <i class="fas <?= $isCase ? 'fa-shield-alt' : 'fa-newspaper' ?>"></i>
                                            <span><?= esc($row['title'] ?? '') ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="kr-gal-media--fallback <?= $isCase ? 'kr-gal-media--case' : '' ?>">
                                            <i class="fas <?= $isCase ? 'fa-shield-alt' : 'fa-newspaper' ?>"></i>
                                            <span><?= esc($row['title'] ?? '') ?></span>
                                        </div>
                                    <?php endif; ?>
                                </a>
                                <div class="evt-gal-card__body">
                                    <div class="evt-gal-card__meta">
                                        <span class="evt-status-inline min-w-0">
                                            <span class="evt-dot <?= $dotCls ?>"></span>
                                            <span class="st-text"><?= $isCase ? esc('Risiko ' . $sevLabel) : 'Artikel' ?></span>
                                            <?php if (! empty($row['procurement_stage'])): ?>
                                                <span class="sep">&middot;</span>
                                                <span class="type-text text-truncate"><?= esc($row['procurement_stage']) ?></span>
                                            <?php endif; ?>
                                        </span>
                                        <?php if (! empty($row['featured'])): ?>
                                            <span class="evt-gal-card__cert" title="Pilihan Editor"><i class="fas fa-star"></i></span>
                                        <?php endif; ?>
                                    </div>
                                    <h2 class="evt-gal-card__title" title="<?= esc($row['title'] ?? '') ?>">
                                        <a href="<?= esc($detUrl, 'attr') ?>"><?= esc($row['title'] ?? '-') ?></a>
                                    </h2>
                                    <div class="evt-gal-card__facts">
                                        <div class="evt-gal-card__fact">
                                            <i class="fas fa-user-edit text-primary"></i>
                                            <span class="text-truncate"><?= esc($row['author_name'] ?? 'Biro PBJ Lampung') ?> &middot; <?= esc($pubDate) ?></span>
                                        </div>
                                        <?php if (! empty($row['summary'])): ?>
                                            <div class="evt-gal-card__fact">
                                                <i class="fas fa-align-left text-info"></i>
                                                <span class="text-truncate"><?= esc($row['summary']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="evt-gal-card__footer">
                                        <span class="evt-gal-card__quota"><?= (int) ($row['reading_time'] ?? 5) ?> mnt baca</span>
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <?= view('landing/components/bookmark_button', [
                                                'type'     => $bmType,
                                                'id'       => (int) ($row['id'] ?? 0),
                                                'title'    => $row['title'] ?? null,
                                                'size'     => 'sm',
                                                'iconOnly' => true,
                                            ]) ?>
                                            <a href="<?= esc($detUrl, 'attr') ?>" class="evt-gal-cta is-primary">
                                                <span><?= $isCase ? 'Pelajari' : 'Baca' ?></span>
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

            <!-- Centered Event-Aligned Pagination -->
            <?php if ($pager && $totalCount > 0): ?>
                <div class="berita-pagination mt-4">
                    <div class="berita-pagination__info">
                        Halaman <strong><?= $currentPage ?></strong> dari <strong><?= $totalPages ?></strong> &middot; <strong><?= number_format($totalCount) ?></strong> <?= esc($meta['unit']) ?>
                    </div>
                    <nav class="berita-pagination__list" aria-label="Navigasi halaman <?= esc($meta['short']) ?>">
                        <a href="<?= esc($pager->getPageURI(max(1, $currentPage - 1), $pagerGroup), 'attr') ?>"
                           class="berita-pgbtn <?= $currentPage <= 1 ? 'is-disabled' : '' ?>"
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
                           <?= $currentPage >= $totalPages ? 'aria-disabled="true"' : '' ?>>
                            <span class="d-none d-sm-inline">Berikutnya</span>
                            <i class="fas fa-chevron-right"></i>
                        </a>
                    </nav>
                </div>
            <?php endif; ?>
        </div>

        <!-- Bottom CTA -->
        <div class="berita-cta mt-4">
            <div class="berita-cta__content">
                <span class="berita-cta__badge"><i class="fas fa-book-open"></i> Bunga Rampai PBJ Lampung</span>
                <h2 class="berita-cta__title">Ingin Jelajahi Referensi Lainnya?</h2>
                <p class="berita-cta__desc mb-0">
                    Kembali ke beranda Bunga Rampai untuk mengakses multimedia interaktif, kajian regulasi, studi kasus, dan template dokumen.
                </p>
            </div>
            <div class="berita-cta__actions">
                <a href="<?= site_url('bunga-rampai') ?>" class="berita-cta__btn berita-cta__btn--primary">
                    <i class="fas fa-th-large"></i> Beranda Bunga Rampai
                </a>
                <a href="<?= site_url('kontak') ?>" class="berita-cta__btn berita-cta__btn--outline">
                    <i class="fas fa-headset"></i> Layanan Konsultasi
                </a>
            </div>
        </div>

    </div>
</section>

<?= view('landing/components/knowledge_media_modal') ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var hash = window.location.hash || '';
    if (hash.indexOf('#krCatFaq_') === 0) {
        var colEl = document.querySelector(hash);
        if (colEl) {
            if (typeof bootstrap !== 'undefined' && bootstrap.Collapse) {
                bootstrap.Collapse.getOrCreateInstance(colEl, { toggle: false }).show();
            } else {
                colEl.classList.add('show');
            }
            var card = colEl.closest('.kr-faq-item') || colEl;
            setTimeout(function () {
                card.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }, 120);
        }
    }
});
</script>

<?= $this->endSection() ?>
