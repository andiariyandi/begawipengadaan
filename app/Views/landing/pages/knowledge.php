<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-knowledge.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-knowledge.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-knowledge.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$q           = (string) ($q ?? '');
$stats       = $stats ?? [];
$mediaItems  = $mediaItems ?? [];
$articles    = $articles ?? [];
$caseStudies = $caseStudies ?? [];
$templates   = $templates ?? [];
$faqs        = $faqs ?? [];

$mediaPagination    = $mediaPagination ?? ['page' => 1, 'per_page' => 12, 'total_items' => count($mediaItems), 'total_pages' => 1];
$articlePagination  = $articlePagination ?? ['page' => 1, 'per_page' => 4, 'total_items' => count($articles), 'total_pages' => 1];
$casePagination     = $casePagination ?? ['page' => 1, 'per_page' => 4, 'total_items' => count($caseStudies), 'total_pages' => 1];
$templatePagination = $templatePagination ?? ['page' => 1, 'per_page' => 4, 'total_items' => count($templates), 'total_pages' => 1];

$baseParams = array_filter([
    'q'             => $q !== '' ? $q : null,
    'page_media'    => (int) $mediaPagination['page'] > 1 ? (int) $mediaPagination['page'] : null,
    'page_article'  => (int) $articlePagination['page'] > 1 ? (int) $articlePagination['page'] : null,
    'page_case'     => (int) $casePagination['page'] > 1 ? (int) $casePagination['page'] : null,
    'page_template' => (int) $templatePagination['page'] > 1 ? (int) $templatePagination['page'] : null,
], static fn($v) => $v !== null && $v !== '');

$buildSectionUrl = static function (string $param, int $targetPage, string $hash) use ($baseParams): string {
    $params = $baseParams;
    if ($targetPage <= 1) {
        unset($params[$param]);
    } else {
        $params[$param] = $targetPage;
    }
    $qs = http_build_query($params);
    return site_url('bunga-rampai') . ($qs !== '' ? '?' . $qs : '') . '#' . $hash;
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

$totalMediaAll    = (int) ($mediaPagination['total_items'] ?? ($stats['total_media'] ?? 0));
$totalArticlesAll = (int) ($articlePagination['total_items'] ?? ($stats['total_articles'] ?? 0));
$totalCasesAll    = (int) ($casePagination['total_items'] ?? ($stats['total_cases'] ?? 0));
$totalTemplatesAll = (int) ($templatePagination['total_items'] ?? ($stats['total_templates'] ?? 0));
$totalFaqsAll     = (int) ($stats['total_faqs'] ?? count($faqs));
$totalAll         = $totalMediaAll + $totalArticlesAll + $totalCasesAll + $totalTemplatesAll + $totalFaqsAll;
?>

<section class="evt-main-section evt-gallery-section evt-gallery-section--compact" id="kr-gallery-section">
    <div class="container">

        <!-- Compact Mobile Context Bar (< 768px) -->
        <div class="evt-mob-appbar d-md-none">
            <a href="<?= site_url('/') ?>" class="evt-mob-appbar__back" aria-label="Beranda">
                <i class="fas fa-arrow-left"></i>
            </a>
            <div class="min-w-0 flex-grow-1">
                <span class="d-block text-muted" style="font-size: 10px; font-weight: 700; text-transform: uppercase;">Pusat Pengetahuan PBJ</span>
                <p class="evt-mob-appbar__title text-truncate">Bunga Rampai PBJ</p>
            </div>
            <a href="<?= site_url('bunga-rampai/artikel') ?>" class="evt-mob-appbar__pill">
                <span class="evt-dot is-green"></span> <?= number_format($totalAll) ?> materi
            </a>
        </div>

        <!-- Editorial Header (Event Benchmark: Collapses on < 768px leaving Inline Search at top) -->
        <div class="evt-gal-head evt-gal-head--compact">
            <nav class="news-detail-breadcrumb-clean mb-1" aria-label="Breadcrumb">
                <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
                <span class="sep">/</span>
                <span class="current">Bunga Rampai</span>
            </nav>

            <div class="row align-items-end justify-content-between g-3">
                <div class="col-lg-7">
                    <?php $knwBanner = \App\Services\Landing\LandingChromeService::getPageBanner('knowledge'); ?>
                    <div class="d-flex flex-wrap align-items-baseline gap-2 gap-md-3">
                        <h1 class="evt-gal-head__title">
                            <?= ! empty($knwBanner['hero_title']) ? strip_tags((string) $knwBanner['hero_title'], '<span><br><strong><em>') : 'Bunga Rampai Pengetahuan <span>PBJ Lampung</span>' ?>
                        </h1>
                        <span class="evt-gal-head__count">
                            <span class="evt-dot is-green"></span>
                            <?= number_format($totalMediaAll) ?> multimedia &middot;
                            <?= number_format($totalArticlesAll) ?> artikel &middot;
                            <?= number_format($totalCasesAll) ?> kasus &middot;
                            <?= number_format($totalTemplatesAll) ?> template
                        </span>
                    </div>
                    <p class="evt-gal-head__lead mb-0">
                        <?= esc(! empty($knwBanner['hero_subtitle']) ? $knwBanner['hero_subtitle'] : 'Repositori visual edukatif, kajian regulasi PBJ, analisis studi kasus lapangan, dan template dokumen pengadaan siap unduh.') ?>
                    </p>
                </div>

                <div class="col-lg-5">
                    <form action="<?= site_url('bunga-rampai') ?>" method="get" class="evt-inline-search ms-lg-auto" role="search" aria-label="Cari di Bunga Rampai">
                        <i class="fas fa-search evt-inline-search__icon" aria-hidden="true"></i>
                        <input type="text" name="q" value="<?= esc($q) ?>" placeholder="<?= esc(! empty($knwBanner['search_placeholder']) ? $knwBanner['search_placeholder'] : 'Cari video, infografik, artikel, studi kasus, template...') ?>" aria-label="Kata kunci Bunga Rampai">
                        <?php if ($q !== ''): ?>
                            <a href="<?= site_url('bunga-rampai') ?>" class="evt-inline-search__clear" title="Hapus pencarian" aria-label="Hapus pencarian">
                                <i class="fas fa-times"></i>
                            </a>
                        <?php endif; ?>
                        <button type="submit" class="evt-inline-search__btn">Cari</button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Single-Line Sub-Menu Navigation Tabs -->
        <div class="evt-gal-controls">
            <div class="evt-view-tabs kr-gal-tabs" role="navigation" aria-label="Kategori Bunga Rampai">
                <a href="<?= site_url('bunga-rampai') ?>" class="evt-view-tab active">
                    <i class="fas fa-th-large"></i>
                    <span>Semua</span>
                    <span class="evt-tab-cnt"><?= number_format($totalAll) ?></span>
                </a>
                <a href="<?= site_url('bunga-rampai/multimedia') ?>" class="evt-view-tab">
                    <i class="fas fa-photo-video"></i>
                    <span>Multimedia</span>
                    <span class="evt-tab-cnt"><?= number_format($totalMediaAll) ?></span>
                </a>
                <a href="<?= site_url('bunga-rampai/artikel') ?>" class="evt-view-tab">
                    <i class="fas fa-newspaper"></i>
                    <span>Artikel</span>
                    <span class="evt-tab-cnt"><?= number_format($totalArticlesAll) ?></span>
                </a>
                <a href="<?= site_url('bunga-rampai/studi-kasus') ?>" class="evt-view-tab">
                    <i class="fas fa-briefcase"></i>
                    <span>Studi Kasus</span>
                    <span class="evt-tab-cnt"><?= number_format($totalCasesAll) ?></span>
                </a>
                <a href="<?= site_url('bunga-rampai/template-dokumen') ?>" class="evt-view-tab">
                    <i class="fas fa-file-download"></i>
                    <span>Template</span>
                    <span class="evt-tab-cnt"><?= number_format($totalTemplatesAll) ?></span>
                </a>
                <a href="<?= site_url('bunga-rampai/faq') ?>" class="evt-view-tab">
                    <i class="fas fa-question-circle"></i>
                    <span>FAQ</span>
                    <span class="evt-tab-cnt"><?= number_format($totalFaqsAll) ?></span>
                </a>
            </div>
        </div>

        <?php if ($q !== ''): ?>
            <div class="alert alert-info border-0 radius-12 d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3 mb-3">
                <div class="text-sm fw-semibold">
                    <i class="fas fa-filter me-1"></i> Menampilkan hasil untuk: <strong>&ldquo;<?= esc($q) ?>&rdquo;</strong>
                </div>
                <a href="<?= site_url('bunga-rampai') ?>" class="kr-btn kr-btn--sm kr-btn--neutral">
                    <i class="fas fa-times"></i> Reset Pencarian
                </a>
            </div>
        <?php endif; ?>

        <!-- ================================================================
             SECTION 1: MULTIMEDIA (12 ITEMS / 4x3 GRID + INTERACTIVE SLIDER & YOUTUBE LIGHTBOX)
             ================================================================ -->
        <div class="kr-sec-block kr-ajax-zone" id="sec-multimedia" data-kr-ajax-zone="sec-multimedia">
            <div class="kr-sec-head">
                <div>
                    <span class="kr-sec-head__kicker"><i class="fas fa-play-circle"></i> Visual &amp; Video Edukasi</span>
                    <h2 class="kr-sec-head__title">Multimedia &amp; Galeri PBJ</h2>
                    <p class="kr-sec-head__sub">Klik kartu untuk membuka detail media interaktif, geser slide dokumentasi, atau putar video YouTube secara langsung.</p>
                </div>
                <div class="kr-sec-head__right">
                    <span class="kr-sec-head__count"><?= number_format((int) $mediaPagination['total_items']) ?> Media</span>
                    <a href="<?= site_url('bunga-rampai/multimedia') ?>" class="kr-btn kr-btn--sm kr-btn--soft">
                        Semua Multimedia <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <?php if (empty($mediaItems)): ?>
                <div class="berita-empty my-2">
                    <div class="berita-empty__icon"><i class="fas fa-photo-video"></i></div>
                    <h3 class="berita-empty__title">Belum Ada Multimedia</h3>
                    <p class="berita-empty__desc">Tidak ada konten multimedia yang cocok saat ini.</p>
                </div>
            <?php else: ?>
                <div class="row evt-gal-grid evt-gal-grid--compact">
                    <?php foreach ($mediaItems as $m):
                        $mType       = (string) ($m['type'] ?? 'image');
                        $isVideo     = ! empty($m['is_video']);
                        $slidesCount = (int) ($m['slides_count'] ?? count($m['slides'] ?? []));
                        $typeLabel   = match ($mType) {
                            'youtube', 'video_file' => 'Video PBJ',
                            'gallery'               => 'Galeri Foto',
                            default                 => 'Infografik',
                        };
                        $dotCls      = $isVideo ? 'is-amber' : 'is-green';
                        $cardTone    = $isVideo ? 'evt-gal-card--amber' : 'evt-gal-card--open';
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
                                     onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();openMediaModalFromEl(this,0);}"
                                     aria-label="Lihat detail <?= esc($m['title'] ?? 'Multimedia PBJ') ?>">
                                    <?php if (! empty($m['preview_url'])): ?>
                                        <img src="<?= esc((string) $m['preview_url'], 'attr') ?>"
                                             alt="<?= esc($m['alt_text'] ?? $m['title'] ?? 'Multimedia PBJ') ?>"
                                             loading="lazy">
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
                                        <span class="kr-media-slides-badge" title="<?= $slidesCount ?> Slide">
                                            <i class="fas fa-clone"></i> <?= $slidesCount ?>
                                        </span>
                                    <?php endif; ?>

                                    <?php if ($isVideo): ?>
                                        <span class="kr-media-play-badge" aria-hidden="true">
                                            <i class="fas fa-play" style="margin-left: 2px;"></i>
                                        </span>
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

                                    <h3 class="evt-gal-card__title" title="<?= esc($m['title'] ?? '') ?>">
                                        <a href="javascript:void(0)"
                                           data-kr-media="<?= esc((string) $modalPayload, 'attr') ?>"
                                           onclick="openMediaModalFromEl(this, 0)">
                                            <?= esc($m['title'] ?? 'Multimedia PBJ') ?>
                                        </a>
                                    </h3>

                                    <div class="evt-gal-card__facts">
                                        <?php if (! empty($m['caption'])): ?>
                                            <div class="evt-gal-card__fact">
                                                <i class="fas fa-align-left text-primary"></i>
                                                <span class="text-truncate"><?= esc($m['caption']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <div class="evt-gal-card__fact">
                                            <i class="far fa-eye text-info"></i>
                                            <span><?= number_format((int) ($m['views_count'] ?? 150)) ?> dilihat &middot; <?= number_format((int) ($m['likes_count'] ?? 24)) ?> suka</span>
                                        </div>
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
                                            <button type="button"
                                                    class="evt-gal-cta is-primary border-0"
                                                    data-kr-media="<?= esc((string) $modalPayload, 'attr') ?>"
                                                    onclick="openMediaModalFromEl(this, 0)">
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
            <?php endif; ?>

            <?php $renderAjaxPager($mediaPagination, 'page_media', 'sec-multimedia', 'media'); ?>
        </div>

        <!-- ================================================================
             SECTION 2: ARTIKEL PBJ (4 ITEMS PER PAGE + AJAX PAGINATION)
             ================================================================ -->
        <div class="kr-sec-block kr-ajax-zone" id="sec-articles" data-kr-ajax-zone="sec-articles">
            <div class="kr-sec-head">
                <div>
                    <span class="kr-sec-head__kicker"><i class="fas fa-newspaper"></i> Wawasan &amp; Kajian Regulasi</span>
                    <h2 class="kr-sec-head__title">Artikel &amp; Opini PBJ</h2>
                    <p class="kr-sec-head__sub">Ulasan mendalam Perpres PBJ, aturan LKPP, strategi penyusunan HPS, serta tata kelola pengadaan.</p>
                </div>
                <div class="kr-sec-head__right">
                    <span class="kr-sec-head__count"><?= number_format((int) $articlePagination['total_items']) ?> Artikel</span>
                    <a href="<?= site_url('bunga-rampai/artikel') ?>" class="kr-btn kr-btn--sm kr-btn--soft">
                        Semua Artikel <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <?php if (empty($articles)): ?>
                <div class="berita-empty my-2">
                    <div class="berita-empty__icon"><i class="fas fa-newspaper"></i></div>
                    <h3 class="berita-empty__title">Belum Ada Artikel</h3>
                    <p class="berita-empty__desc">Tidak ada artikel yang cocok dengan kata kunci pencarian.</p>
                </div>
            <?php else: ?>
                <div class="row evt-gal-grid evt-gal-grid--compact">
                    <?php foreach ($articles as $art):
                        $artUrl   = route_to('public.knowledge.article.detail', $art['slug']);
                        $artCover = $resolveCover($art);
                        $pubDate  = ! empty($art['published_at']) ? date('d M Y', strtotime((string) $art['published_at'])) : 'Terbaru';
                        $readTime = (int) ($art['reading_time'] ?? 5);
                        $stage    = (string) ($art['procurement_stage'] ?? 'Kajian PBJ');
                    ?>
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                            <article class="evt-gal-card evt-gal-card--compact evt-gal-card--open">
                                <a href="<?= esc($artUrl, 'attr') ?>" class="evt-gal-card__media">
                                    <?php if ($artCover): ?>
                                        <img src="<?= esc($artCover, 'attr') ?>" alt="<?= esc($art['title'] ?? '') ?>" loading="lazy"
                                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                        <div class="kr-gal-media--fallback" style="display: none;">
                                            <i class="fas fa-newspaper"></i>
                                            <span><?= esc($art['title'] ?? 'Artikel PBJ') ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="kr-gal-media--fallback">
                                            <i class="fas fa-newspaper"></i>
                                            <span><?= esc($art['title'] ?? 'Artikel PBJ') ?></span>
                                        </div>
                                    <?php endif; ?>
                                </a>

                                <div class="evt-gal-card__body">
                                    <div class="evt-gal-card__meta">
                                        <span class="evt-status-inline min-w-0">
                                            <span class="evt-dot is-blue"></span>
                                            <span class="st-text">Artikel</span>
                                            <span class="sep">&middot;</span>
                                            <span class="type-text text-truncate"><?= esc($stage) ?></span>
                                        </span>
                                        <?php if (! empty($art['featured'])): ?>
                                            <span class="evt-gal-card__cert" title="Pilihan Editor"><i class="fas fa-star"></i></span>
                                        <?php endif; ?>
                                    </div>

                                    <h3 class="evt-gal-card__title" title="<?= esc($art['title'] ?? '') ?>">
                                        <a href="<?= esc($artUrl, 'attr') ?>"><?= esc($art['title'] ?? '-') ?></a>
                                    </h3>

                                    <div class="evt-gal-card__facts">
                                        <div class="evt-gal-card__fact">
                                            <i class="fas fa-user-edit text-primary"></i>
                                            <span class="text-truncate"><?= esc($art['author_name'] ?? 'Biro PBJ Lampung') ?> &middot; <?= esc($pubDate) ?></span>
                                        </div>
                                        <?php if (! empty($art['summary'])): ?>
                                            <div class="evt-gal-card__fact">
                                                <i class="fas fa-align-left text-info"></i>
                                                <span class="text-truncate"><?= esc($art['summary']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="evt-gal-card__footer">
                                        <span class="evt-gal-card__quota"><?= $readTime ?> mnt baca</span>
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <?= view('landing/components/bookmark_button', [
                                                'type'     => 'knowledge_article',
                                                'id'       => (int) ($art['id'] ?? 0),
                                                'title'    => $art['title'] ?? null,
                                                'size'     => 'sm',
                                                'iconOnly' => true,
                                            ]) ?>
                                            <a href="<?= esc($artUrl, 'attr') ?>" class="evt-gal-cta is-primary">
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
            <?php endif; ?>

            <?php $renderAjaxPager($articlePagination, 'page_article', 'sec-articles', 'artikel'); ?>
        </div>

        <!-- ================================================================
             SECTION 3: STUDI KASUS (4 ITEMS PER PAGE + AJAX PAGINATION)
             ================================================================ -->
        <div class="kr-sec-block kr-ajax-zone" id="sec-cases" data-kr-ajax-zone="sec-cases">
            <div class="kr-sec-head">
                <div>
                    <span class="kr-sec-head__kicker"><i class="fas fa-briefcase"></i> Pembelajaran Lapangan</span>
                    <h2 class="kr-sec-head__title">Studi Kasus &amp; Mitigasi Risiko</h2>
                    <p class="kr-sec-head__sub">Pembahasan kasus nyata penanganan sanggah, audit APIP/BPK, serta solusi rekomendasi PBJ.</p>
                </div>
                <div class="kr-sec-head__right">
                    <span class="kr-sec-head__count"><?= number_format((int) $casePagination['total_items']) ?> Kasus</span>
                    <a href="<?= site_url('bunga-rampai/studi-kasus') ?>" class="kr-btn kr-btn--sm kr-btn--soft">
                        Semua Kasus <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <?php if (empty($caseStudies)): ?>
                <div class="berita-empty my-2">
                    <div class="berita-empty__icon"><i class="fas fa-briefcase"></i></div>
                    <h3 class="berita-empty__title">Belum Ada Studi Kasus</h3>
                    <p class="berita-empty__desc">Tidak ada studi kasus yang cocok dengan kata kunci pencarian.</p>
                </div>
            <?php else: ?>
                <div class="row evt-gal-grid evt-gal-grid--compact">
                    <?php foreach ($caseStudies as $cs):
                        $csUrl    = route_to('public.knowledge.case-study.detail', $cs['slug']);
                        $csCover  = $resolveCover($cs);
                        $sev      = strtolower((string) ($cs['case_severity'] ?? 'medium'));
                        $sevLabel = match ($sev) {
                            'critical' => 'Risiko Kritis',
                            'high'     => 'Risiko Tinggi',
                            'low'      => 'Risiko Rendah',
                            default    => 'Risiko Sedang',
                        };
                        $dotCls   = in_array($sev, ['critical', 'high'], true) ? 'is-amber' : 'is-green';
                        $cardTone = in_array($sev, ['critical', 'high'], true) ? 'evt-gal-card--amber' : 'evt-gal-card--open';
                    ?>
                        <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                            <article class="evt-gal-card evt-gal-card--compact <?= $cardTone ?>">
                                <a href="<?= esc($csUrl, 'attr') ?>" class="evt-gal-card__media">
                                    <?php if ($csCover): ?>
                                        <img src="<?= esc($csCover, 'attr') ?>" alt="<?= esc($cs['title'] ?? '') ?>" loading="lazy"
                                             onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                        <div class="kr-gal-media--fallback kr-gal-media--case" style="display: none;">
                                            <i class="fas fa-shield-alt"></i>
                                            <span><?= esc($cs['title'] ?? 'Studi Kasus PBJ') ?></span>
                                        </div>
                                    <?php else: ?>
                                        <div class="kr-gal-media--fallback kr-gal-media--case">
                                            <i class="fas fa-shield-alt"></i>
                                            <span><?= esc($cs['title'] ?? 'Studi Kasus PBJ') ?></span>
                                        </div>
                                    <?php endif; ?>
                                </a>

                                <div class="evt-gal-card__body">
                                    <div class="evt-gal-card__meta">
                                        <span class="evt-status-inline min-w-0">
                                            <span class="evt-dot <?= $dotCls ?>"></span>
                                            <span class="st-text"><?= esc($sevLabel) ?></span>
                                            <?php if (! empty($cs['procurement_stage'])): ?>
                                                <span class="sep">&middot;</span>
                                                <span class="type-text text-truncate"><?= esc($cs['procurement_stage']) ?></span>
                                            <?php endif; ?>
                                        </span>
                                    </div>

                                    <h3 class="evt-gal-card__title" title="<?= esc($cs['title'] ?? '') ?>">
                                        <a href="<?= esc($csUrl, 'attr') ?>"><?= esc($cs['title'] ?? '-') ?></a>
                                    </h3>

                                    <div class="evt-gal-card__facts">
                                        <?php if (! empty($cs['organization_unit'])): ?>
                                            <div class="evt-gal-card__fact">
                                                <i class="fas fa-building text-primary"></i>
                                                <span class="text-truncate"><?= esc($cs['organization_unit']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (! empty($cs['summary'])): ?>
                                            <div class="evt-gal-card__fact">
                                                <i class="fas fa-lightbulb text-warning"></i>
                                                <span class="text-truncate"><?= esc($cs['summary']) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="evt-gal-card__footer">
                                        <span class="evt-gal-card__quota"><?= (int) ($cs['reading_time'] ?? 5) ?> mnt baca</span>
                                        <div class="d-inline-flex align-items-center gap-1">
                                            <?= view('landing/components/bookmark_button', [
                                                'type'     => 'knowledge_case',
                                                'id'       => (int) ($cs['id'] ?? 0),
                                                'title'    => $cs['title'] ?? null,
                                                'size'     => 'sm',
                                                'iconOnly' => true,
                                            ]) ?>
                                            <a href="<?= esc($csUrl, 'attr') ?>" class="evt-gal-cta is-primary">
                                                <span>Pelajari</span>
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

            <?php $renderAjaxPager($casePagination, 'page_case', 'sec-cases', 'studi kasus'); ?>
        </div>

        <!-- ================================================================
             SECTION 4: TEMPLATE DOKUMEN (4 ITEMS PER PAGE, SIMPLE BOX FOKUS DOWNLOAD)
             ================================================================ -->
        <div class="kr-sec-block kr-ajax-zone" id="sec-templates" data-kr-ajax-zone="sec-templates">
            <div class="kr-sec-head">
                <div>
                    <span class="kr-sec-head__kicker"><i class="fas fa-file-download"></i> Instrumen Siap Pakai</span>
                    <h2 class="kr-sec-head__title">Template Dokumen PBJ</h2>
                    <p class="kr-sec-head__sub">Format baku KAK, HPS, SPK, evaluasi pokja, dan BAST — klik Unduh untuk memperoleh berkas.</p>
                </div>
                <div class="kr-sec-head__right">
                    <span class="kr-sec-head__count"><?= number_format((int) $templatePagination['total_items']) ?> Template</span>
                    <a href="<?= site_url('bunga-rampai/template-dokumen') ?>" class="kr-btn kr-btn--sm kr-btn--soft">
                        Semua Template <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <?php if (empty($templates)): ?>
                <div class="berita-empty my-2">
                    <div class="berita-empty__icon"><i class="fas fa-file-alt"></i></div>
                    <h3 class="berita-empty__title">Belum Ada Template</h3>
                    <p class="berita-empty__desc">Tidak ada template dokumen yang cocok dengan kata kunci pencarian.</p>
                </div>
            <?php else: ?>
                <div class="row g-3">
                    <?php foreach ($templates as $tpl):
                        $ext        = strtoupper((string) ($tpl['file_extension'] ?? 'DOCX'));
                        $extCls     = match ($ext) {
                            'PDF'        => 'kr-ext--pdf',
                            'XLS', 'XLSX' => 'kr-ext--xlsx',
                            'PPT', 'PPTX' => 'kr-ext--pptx',
                            default      => 'kr-ext--docx',
                        };
                        $sizeKb     = ! empty($tpl['file_size_bytes']) ? number_format((float) $tpl['file_size_bytes'] / 1024, 0) . ' KB' : 'Siap Unduh';
                        $dlUrl      = route_to('public.knowledge.templates.download', $tpl['slug']);
                        $detUrl     = route_to('public.knowledge.templates.detail', $tpl['slug']);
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

                                <h3 class="kr-template-box__title" title="<?= esc($tpl['title'] ?? '') ?>">
                                    <a href="<?= esc($detUrl, 'attr') ?>"><?= esc($tpl['title'] ?? '-') ?></a>
                                </h3>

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
                                    <a href="<?= esc($detUrl, 'attr') ?>" class="kr-btn kr-btn--sm kr-btn--neutral" title="Petunjuk & Detail" aria-label="Petunjuk & Detail">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <?= view('landing/components/bookmark_button', [
                                        'type'     => 'knowledge_template',
                                        'id'       => (int) ($tpl['id'] ?? 0),
                                        'title'    => $tpl['title'] ?? null,
                                        'size'     => 'sm',
                                        'iconOnly' => true,
                                    ]) ?>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php $renderAjaxPager($templatePagination, 'page_template', 'sec-templates', 'template'); ?>
        </div>

        <!-- ================================================================
             COMPACT FAQ STRIP & CTA
             ================================================================ -->
        <?php if (! empty($faqs)): ?>
            <div class="kr-ref-block mt-4">
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                    <h2 class="evt-d-section-title mb-0">
                        <span class="ico"><i class="fas fa-question-circle"></i></span>
                        <span>Tanya Jawab Populer (FAQ PBJ)</span>
                    </h2>
                    <a href="<?= route_to('public.knowledge.faqs') ?>" class="text-xs fw-bold text-primary text-decoration-none">
                        Semua FAQ (<?= number_format($totalFaqsAll) ?>) <i class="fas fa-arrow-right ms-1"></i>
                    </a>
                </div>
                <div class="accordion" id="krFaqAccordion">
                    <?php foreach (array_slice($faqs, 0, 4) as $idx => $faq):
                        $cId = 'krFaqCollapse' . (int) $faq['id'];
                    ?>
                        <div class="accordion-item kr-faq-item">
                            <h3 class="accordion-header">
                                <button class="accordion-button <?= $idx === 0 ? '' : 'collapsed' ?> py-2 px-3" type="button" data-bs-toggle="collapse" data-bs-target="#<?= esc($cId) ?>" aria-expanded="<?= $idx === 0 ? 'true' : 'false' ?>">
                                    <?= esc($faq['title']) ?>
                                </button>
                            </h3>
                            <div id="<?= esc($cId) ?>" class="accordion-collapse collapse <?= $idx === 0 ? 'show' : '' ?>" data-bs-parent="#krFaqAccordion">
                                <div class="accordion-body small text-muted py-2 px-3" style="line-height: 1.55;">
                                    <?= nl2br(esc($faq['content'] ?? $faq['summary'] ?? '')) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php
        $knwPUrl = ! empty($knwBanner['cta_primary_btn_url']) ? (string) $knwBanner['cta_primary_btn_url'] : 'kontak';
        $knwSUrl = ! empty($knwBanner['cta_secondary_btn_url']) ? (string) $knwBanner['cta_secondary_btn_url'] : 'regulasi';
        ?>
        <div class="berita-cta mt-4">
            <div class="berita-cta__content">
                <span class="berita-cta__badge"><i class="fas fa-headset"></i> <?= esc(! empty($knwBanner['cta_badge']) ? $knwBanner['cta_badge'] : 'Pembinaan & Advokasi PBJ') ?></span>
                <h2 class="berita-cta__title"><?= esc(! empty($knwBanner['cta_title']) ? $knwBanner['cta_title'] : 'Butuh Konsultasi Regulasi atau Dokumen Pengadaan?') ?></h2>
                <p class="berita-cta__desc mb-0">
                    <?= esc(! empty($knwBanner['cta_lead']) ? $knwBanner['cta_lead'] : 'Tim Pengelolaan Pengadaan Barang dan Jasa Provinsi Lampung siap membantu konsultasi regulasi dan implementasi teknis Anda.') ?>
                </p>
            </div>
            <div class="berita-cta__actions">
                <a href="<?= esc(str_starts_with($knwPUrl, 'http') ? $knwPUrl : site_url(ltrim($knwPUrl, '/')), 'attr') ?>" class="berita-cta__btn berita-cta__btn--primary">
                    <i class="fas fa-comments"></i> <?= esc(! empty($knwBanner['cta_primary_btn_text']) ? $knwBanner['cta_primary_btn_text'] : 'Hubungi Kami') ?>
                </a>
                <a href="<?= esc(str_starts_with($knwSUrl, 'http') ? $knwSUrl : site_url(ltrim($knwSUrl, '/')), 'attr') ?>" class="berita-cta__btn berita-cta__btn--outline">
                    <i class="fas fa-balance-scale"></i> <?= esc(! empty($knwBanner['cta_secondary_btn_text']) ? $knwBanner['cta_secondary_btn_text'] : 'Galeri Regulasi') ?>
                </a>
            </div>
        </div>

    </div>
</section>

<?= view('landing/components/knowledge_media_modal') ?>

<?= $this->endSection() ?>
