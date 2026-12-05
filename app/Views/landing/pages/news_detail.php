<?= $this->extend('landing/layouts/public') ?>

<?php
/**
 * ============================================================================
 *  BERITA PBJ - Detail Page (/berita/{slug})
 *  Halaman bacaan lengkap artikel berita PBJ dengan sticky TOC, author bio,
 *  share bar, prev/next navigation, dan related articles grid.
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

// Parse tags
$rawTags = $news['tags'] ?? '';
$tagsList = [];
if (is_string($rawTags) && trim($rawTags) !== '') {
    $tagsList = array_values(array_filter(array_map('trim', preg_split('/[,\n;]+/', $rawTags) ?: [])));
}

$authorName = $news['author_name'] ?? 'Biro PBJ Setda Lampung';
$authorBio  = $news['author_bio'] ?? null;
$authorRole = $news['author_role'] ?? 'Tim Komunikasi Publik &middot; Biro Pengadaan Barang &amp; Jasa Sekretariat Daerah Provinsi Lampung';
$authorInit = newsAuthorInitials($authorName);

$sourceName = $news['source_name'] ?? null;
$sourceUrl  = $news['source_url']  ?? null;

$coverFallbackHero = base_url('assets/main/images/blog/blog-details-img-1.jpg');
$coverFallbackCard = base_url('assets/main/images/blog/blog-list-1-1.jpg');
$coverUrl = ! empty($coverUrl)
    ? $coverUrl
    : (! empty($news['cover_path']) ? base_url($news['cover_path']) : $coverFallbackHero);

$readTimeClean = trim((string) $readTime);
if (is_numeric($readTimeClean)) {
    $readTimeClean .= ' menit';
} elseif ($readTimeClean === '') {
    $readTimeClean = '5 menit';
}

$publishedAt = $news['published_at'] ?? $news['created_at'] ?? null;
$dateLong    = ! empty($dateLongId) ? $dateLongId : ($publishedAt ? date('d F Y', strtotime($publishedAt)) : date('d F Y'));

$catSlug = $news['category_slug'] ?? 'umum';
[$catFg, $catBg] = newsCategoryColor($catSlug);
?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<!-- Reading Progress Bar -->
<div id="readingProgressBar" aria-hidden="true"></div>

<!-- MAIN SECTION — Seamless Compact Editorial Benchmark -->
<section class="berita-main-section news-detail-section news-detail-section--compact">
    <div class="container">

        <!-- Breadcrumb Navigation (Clean & Minimalist) -->
        <nav class="news-detail-breadcrumb-clean mb-2" aria-label="Breadcrumb">
            <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
            <span class="sep">/</span>
            <a href="<?= site_url('berita') ?>">Berita PBJ</a>
            <span class="sep">/</span>
            <a href="<?= site_url('berita/kategori/' . urlencode($catSlug)) ?>"><?= esc($news['category_name'] ?? 'Berita') ?></a>
            <span class="sep">/</span>
            <span class="current text-truncate"><?= esc(mb_strimwidth($news['title'] ?? '', 0, 52, '...')) ?></span>
        </nav>

        <!-- 2-COLUMN COMPACT EDITORIAL READER GRID -->
        <?php
        $newsWaUrl = 'https://wa.me/?text=' . urlencode($news['title'] . ' - ' . ($shareUrl ?? site_url('berita/' . $news['slug'])));
        $newsTgUrl = 'https://telegram.me/share/url?url=' . urlencode($shareUrl ?? current_url()) . '&text=' . urlencode($news['title']);
        ?>
        <div class="row g-3 align-items-start">
            <!-- Left: Seamless Reader Sheet (Image 16:9 -> Small Detail -> Title -> Summary -> Article Body Immediately) -->
            <div class="col-lg-8">
                <article class="news-reader-sheet" style="--cat-accent: <?= $catFg ?>">
                    <!-- 1. Seamless 16:9 Cover Image (Top-most, Zero Overlay Badges) -->
                    <div class="news-reader__media">
                        <img src="<?= esc($coverUrl, 'attr') ?>" alt="<?= esc($news['title']) ?>" loading="eager" onerror="this.onerror=null;this.src='<?= esc($coverFallbackHero, 'js') ?>';">
                    </div>

                    <?php if (! empty($news['cover_caption'])): ?>
                        <div class="news-reader__photocap">
                            <i class="fas fa-camera"></i>
                            <span><?= esc($news['cover_caption']) ?></span>
                        </div>
                    <?php endif; ?>

                    <!-- 2. Small Detail Row + H1 Title + Concise Summary -->
                    <header class="news-reader__head">
                        <div class="news-reader__microbar">
                            <div class="news-reader__microdetail">
                                <span class="news-dot" style="background: <?= $catFg ?>"></span>
                                <a href="<?= site_url('berita/kategori/' . urlencode($catSlug)) ?>" class="nr-cat"><?= esc($news['category_name'] ?? 'Berita') ?></a>
                                <span class="sep">&middot;</span>
                                <time datetime="<?= esc($publishedAt) ?>"><?= esc($dateLong) ?></time>
                                <span class="sep">&middot;</span>
                                <span><?= esc($readTimeClean) ?></span>
                                <span class="sep">&middot;</span>
                                <span><?= number_format((int) ($news['view_count'] ?? 0)) ?> views</span>
                                <span class="sep d-none d-sm-inline">&middot;</span>
                                <span class="d-none d-sm-inline"><?= esc($authorName) ?></span>
                            </div>
                            <div class="news-reader__microtools d-none d-sm-flex">
                                <a href="<?= $newsWaUrl ?>" target="_blank" rel="noopener noreferrer" class="news-tool-ico news-share-btn--wa" title="Bagikan WhatsApp" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                                <a href="<?= $newsTgUrl ?>" target="_blank" rel="noopener noreferrer" class="news-tool-ico news-share-btn--tg" title="Bagikan Telegram" aria-label="Telegram"><i class="fab fa-telegram-plane"></i></a>
                                <button type="button" class="news-tool-ico news-share-btn--copy" id="btnNewsStageCopy" title="Salin Tautan" aria-label="Salin Tautan"><i class="fas fa-link"></i></button>
                            </div>
                        </div>

                        <h1 class="news-reader__title"><?= esc($news['title']) ?></h1>

                        <?php if (! empty($news['summary'])): ?>
                            <p class="news-reader__summary mb-0"><?= esc($news['summary']) ?></p>
                        <?php endif; ?>
                    </header>

                    <!-- 3. Immediate Article Body Content (Visible Without Scrolling Far) -->
                    <div class="news-article-body news-reader__body" id="articleBodyContent">
                        <?php
                        // C-2: Anti Stored-XSS Sanitization via central LandingChromeService
                        $preStrippedContent = strip_tags((string) ($news['content'] ?? ''), '<p><br><b><strong><i><em><u><a><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><code><pre><hr>');
                        echo \App\Services\Landing\LandingChromeService::sanitizeRichHtml($preStrippedContent);
                        ?>

                        <?php if (! empty($sourceName) || ! empty($sourceUrl)): ?>
                            <div class="news-source">
                                <strong><i class="fas fa-info-circle text-primary me-1"></i> Sumber Informasi:</strong>
                                <?php if (! empty($sourceName)): ?>
                                    <?= esc($sourceName) ?>
                                <?php endif; ?>
                                <?php if (! empty($sourceUrl)): ?>
                                    &middot; <a href="<?= esc($sourceUrl) ?>" target="_blank" rel="noopener noreferrer">Kunjungi Sumber <i class="fas fa-external-link-alt ms-1"></i></a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Tags -->
                    <?php if (! empty($tagsList)): ?>
                        <div class="news-tags-bar">
                            <span class="news-tags-bar__label"><i class="fas fa-tags"></i> Topik Terkait:</span>
                            <?php foreach ($tagsList as $t): ?>
                                <a href="<?= site_url('berita?q=' . urlencode($t)) ?>" class="news-tag-pill"><?= esc($t) ?></a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <!-- Share Bar -->
                    <div class="news-share-bar">
                        <div class="news-share-bar__label">
                            <i class="fas fa-share-alt"></i> Bantu Sebarkan Kabar Ini
                        </div>
                        <div class="news-share-bar__buttons">
                            <?php
                                $waText  = urlencode($news['title'] . ' - ' . ($shareUrl ?? site_url('berita/' . $news['slug'])));
                                $waUrl   = 'https://wa.me/?text=' . $waText;
                                $fbUrl   = 'https://www.facebook.com/sharer/sharer.php?u=' . urlencode($shareUrl ?? current_url());
                                $twText  = urlencode($news['title']);
                                $twUrl   = 'https://twitter.com/intent/tweet?url=' . urlencode($shareUrl ?? current_url()) . '&text=' . $twText;
                                $liUrl   = 'https://www.linkedin.com/sharing/share-offsite/?url=' . urlencode($shareUrl ?? current_url());
                            ?>
                            <a href="<?= $waUrl ?>" target="_blank" rel="noopener noreferrer" class="news-share-btn news-share-btn--wa" title="Bagikan ke WhatsApp" aria-label="WhatsApp"><i class="fab fa-whatsapp"></i></a>
                            <a href="<?= $fbUrl ?>" target="_blank" rel="noopener noreferrer" class="news-share-btn news-share-btn--fb" title="Bagikan ke Facebook" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                            <a href="<?= $twUrl ?>" target="_blank" rel="noopener noreferrer" class="news-share-btn news-share-btn--tw" title="Bagikan ke X/Twitter" aria-label="X/Twitter"><i class="fab fa-x-twitter"></i></a>
                            <a href="<?= $liUrl ?>" target="_blank" rel="noopener noreferrer" class="news-share-btn news-share-btn--li" title="Bagikan ke LinkedIn" aria-label="LinkedIn"><i class="fab fa-linkedin-in"></i></a>
                            <button type="button" id="copyLinkBtn" class="news-share-btn news-share-btn--copy" title="Salin Tautan" aria-label="Salin Tautan"><i class="fas fa-link"></i></button>
                        </div>
                    </div>
                </article>

                <!-- Author Bio -->
                <div class="news-author-bio">
                    <div class="news-author-bio__avatar"><?= esc($authorInit) ?></div>
                    <div class="news-author-bio__body">
                        <div class="news-author-bio__role"><?= esc($authorRole) ?></div>
                        <h3 class="news-author-bio__name"><?= esc($authorName) ?></h3>
                        <p class="news-author-bio__desc">
                            <?php if (! empty($authorBio)): ?>
                                <?= esc($authorBio) ?>
                            <?php else: ?>
                                Penulis aktif yang mengelola publikasi berita dan dokumentasi kegiatan
                                di lingkungan Biro Pengadaan Barang &amp; Jasa Sekretariat Daerah
                                Provinsi Lampung. Kontribusi artikel ini telah melalui proses
                                verifikasi redaksi PPID sesuai UU No. 14 Tahun 2008 tentang
                                Keterbukaan Informasi Publik.
                            <?php endif; ?>
                        </p>
                    </div>
                </div>

                <!-- Prev / Next Navigation -->
                <div class="news-prevnext">
                    <a href="<?= ! empty($prevNews) ? site_url('berita/' . $prevNews['slug']) : '#' ?>"
                        class="news-prevnext__item <?= empty($prevNews) ? 'is-disabled' : '' ?>"
                        <?= ! empty($prevNews) ? 'title="' . esc($prevNews['title']) . '"' : '' ?>>
                        <div class="news-prevnext__icon"><i class="fas fa-arrow-left"></i></div>
                        <div class="news-prevnext__body">
                            <div class="news-prevnext__hint">
                                <span>Berita Sebelumnya</span>
                            </div>
                            <div class="news-prevnext__title">
                                <?= ! empty($prevNews) ? esc(mb_strimwidth($prevNews['title'], 0, 72, '...')) : 'Tidak ada berita sebelumnya' ?>
                            </div>
                        </div>
                    </a>
                    <a href="<?= ! empty($nextNews) ? site_url('berita/' . $nextNews['slug']) : '#' ?>"
                        class="news-prevnext__item is-next <?= empty($nextNews) ? 'is-disabled' : '' ?>"
                        <?= ! empty($nextNews) ? 'title="' . esc($nextNews['title']) . '"' : '' ?>>
                        <div class="news-prevnext__icon"><i class="fas fa-arrow-right"></i></div>
                        <div class="news-prevnext__body">
                            <div class="news-prevnext__hint">
                                <span>Berita Selanjutnya</span>
                            </div>
                            <div class="news-prevnext__title">
                                <?= ! empty($nextNews) ? esc(mb_strimwidth($nextNews['title'], 0, 72, '...')) : 'Tidak ada berita selanjutnya' ?>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Right: Sticky Sidebar -->
            <div class="col-lg-4">
                <aside class="detail-sidebar">
                    <!-- Search Widget -->
                    <div class="detail-widget">
                        <h4 class="detail-widget__title">
                            <i class="fas fa-search text-primary"></i>
                            <span>Cari Artikel Berita</span>
                        </h4>
                        <form action="<?= site_url('berita') ?>" method="get" class="berita-searchbox news-search-box">
                            <input type="text" name="q" placeholder="Kata kunci pengadaan..." aria-label="Cari Berita">
                            <button type="submit" aria-label="Cari"><i class="fas fa-search"></i></button>
                        </form>
                    </div>

                    <!-- Sticky TOC -->
                    <div class="detail-widget" id="detailTocWidget">
                        <h4 class="detail-widget__title">
                            <i class="fas fa-list-ol text-primary"></i>
                            <span>Daftar Isi</span>
                        </h4>
                        <ul class="detail-toc" id="detailTocList">
                            <li class="h3"><p class="detail-toc-empty">Memuat sub-bagian&hellip;</p></li>
                        </ul>
                    </div>

                    <!-- Related Sidebar -->
                    <div class="detail-widget">
                        <h4 class="detail-widget__title accent-gold">
                            <i class="fas fa-newspaper"></i>
                            <span>Berita Terkait</span>
                        </h4>
                        <?php if (empty($relatedNews)): ?>
                            <p class="text-sm text-muted mb-0">Belum ada berita terkait.</p>
                        <?php else: ?>
                            <div class="detail-related-list">
                                <?php foreach (array_slice($relatedNews, 0, 4) as $rn):
                                    $rnThumb = ! empty($rn['cover_url'])
                                        ? $rn['cover_url']
                                        : (! empty($rn['cover_path']) ? base_url($rn['cover_path']) : $coverFallbackCard);
                                ?>
                                    <div class="detail-related-item">
                                        <a href="<?= site_url('berita/' . $rn['slug']) ?>" class="detail-related-thumb">
                                            <img src="<?= esc($rnThumb, 'attr') ?>" alt="<?= esc($rn['title']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= esc($coverFallbackCard, 'js') ?>';">
                                        </a>
                                        <div style="min-width: 0; flex: 1;">
                                            <h5 class="detail-related-title">
                                                <a href="<?= site_url('berita/' . $rn['slug']) ?>"><?= esc($rn['title']) ?></a>
                                            </h5>
                                            <div class="detail-related-meta">
                                                <i class="far fa-calendar-alt"></i> <?= esc($rn['date_formatted'] ?? date('d M Y', strtotime($rn['published_at']))) ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Popular News Sidebar -->
                    <div class="detail-widget">
                        <h4 class="detail-widget__title accent-red">
                            <i class="fas fa-fire"></i>
                            <span>Paling Banyak Dibaca</span>
                        </h4>
                        <?php if (empty($popularNews)): ?>
                            <p class="text-sm text-muted mb-0">Belum ada data.</p>
                        <?php else: ?>
                            <div class="detail-related-list">
                                <?php foreach (array_slice($popularNews, 0, 4) as $pop):
                                    $popThumb = ! empty($pop['cover_url'])
                                        ? $pop['cover_url']
                                        : (! empty($pop['cover_path']) ? base_url($pop['cover_path']) : $coverFallbackCard);
                                ?>
                                    <div class="detail-related-item">
                                        <a href="<?= site_url('berita/' . $pop['slug']) ?>" class="detail-related-thumb">
                                            <img src="<?= esc($popThumb, 'attr') ?>" alt="<?= esc($pop['title']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= esc($coverFallbackCard, 'js') ?>';">
                                        </a>
                                        <div style="min-width: 0; flex: 1;">
                                            <h5 class="detail-related-title">
                                                <a href="<?= site_url('berita/' . $pop['slug']) ?>"><?= esc($pop['title']) ?></a>
                                            </h5>
                                            <div class="detail-related-meta">
                                                <i class="far fa-eye"></i> <?= number_format($pop['view_count']) ?> views
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Newsletter -->
                    <div class="detail-newsletter">
                        <div class="detail-newsletter__icon"><i class="fas fa-envelope-open-text"></i></div>
                        <h4 class="detail-newsletter__title">Newsletter PBJ Lampung</h4>
                        <p class="detail-newsletter__lead">
                            Dapatkan rangkuman mingguan kabar &amp; kebijakan pengadaan langsung ke email Anda.
                        </p>
                        <form class="detail-newsletter__form" onsubmit="event.preventDefault(); var b=this.querySelector('button'); if(b){b.innerHTML='<i class=\'fas fa-check\'></i> Terdaftar!'; b.disabled=true;}">
                            <input type="email" placeholder="Email Anda" aria-label="Email">
                            <button type="submit" title="Daftar">
                                <i class="fas fa-paper-plane"></i>
                                <span>Daftar</span>
                            </button>
                        </form>
                    </div>
                </aside>
            </div>
        </div>

        <!-- Related News Grid (Clean 16:9 Image, Zero Badge Overlay) -->
        <?php if (! empty($relatedNews)): ?>
            <div class="news-related news-related--compact" id="newsRelatedSection">
                <h2 class="news-related__title">
                    <i class="fas fa-book-open"></i>
                    <span>Rekomendasi Berita Lainnya</span>
                </h2>
                <div class="row g-3">
                    <?php foreach (array_slice($relatedNews, 0, 3) as $rn):
                        [$rnFg, $rnBg] = newsCategoryColor($rn['category_slug'] ?? 'umum');
                        $rnThumb = ! empty($rn['cover_url'])
                            ? $rn['cover_url']
                            : (! empty($rn['cover_path']) ? base_url($rn['cover_path']) : $coverFallbackCard);
                    ?>
                        <div class="col-md-4">
                            <article class="news-related__card news-related__card--compact" style="--cat-accent: <?= $rnFg ?>">
                                <a href="<?= site_url('berita/' . $rn['slug']) ?>" class="news-related__media d-block text-decoration-none">
                                    <img src="<?= esc($rnThumb, 'attr') ?>" alt="<?= esc($rn['title']) ?>" loading="lazy" onerror="this.onerror=null;this.src='<?= esc($coverFallbackCard, 'js') ?>';">
                                </a>
                                <div class="news-related__body">
                                    <div class="news-card-eyebrow mb-1">
                                        <span class="news-card-eyebrow__cat">
                                            <span class="news-dot" style="background: <?= $rnFg ?>"></span>
                                            <span><?= esc($rn['category_name'] ?? 'Berita') ?></span>
                                        </span>
                                    </div>
                                    <h3 class="news-related__heading">
                                        <a href="<?= site_url('berita/' . $rn['slug']) ?>"><?= esc($rn['title']) ?></a>
                                    </h3>
                                    <div class="news-related__meta mb-2">
                                        <span><i class="far fa-calendar-alt"></i> <?= esc($rn['date_formatted'] ?? date('d M Y', strtotime($rn['published_at']))) ?></span>
                                        <span>&middot;</span>
                                        <span><i class="far fa-eye"></i> <?= number_format($rn['view_count'] ?? 0) ?></span>
                                    </div>
                                    <a href="<?= site_url('berita/' . $rn['slug']) ?>" class="news-gal-cta">
                                        <span>Baca</span> <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </article>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Closing CTA -->
        <div class="detail-cta detail-cta--compact">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <span class="detail-cta__eyebrow">
                        <i class="fas fa-bullhorn"></i> Keterbukaan Informasi Publik
                    </span>
                    <h3 class="detail-cta__title text-white">Pusat Siaran Pers &amp; Klarifikasi Berita PBJ Lampung</h3>
                    <p class="detail-cta__lead text-white" style="opacity: 0.92;">
                        Membutuhkan konfirmasi, klarifikasi berita, atau materi siaran pers resmi terkait
                        pengadaan barang dan jasa Pemerintah Provinsi Lampung? Tim PPID Biro PBJ siap
                        melayani permohonan Anda.
                    </p>
                </div>
                <div class="col-lg-4">
                    <div class="detail-cta__actions">
                        <a href="<?= site_url('kontak') ?>" class="detail-cta__btn detail-cta__btn--primary">
                            <i class="fas fa-envelope-open-text"></i>
                            <span>Hubungi PPID</span>
                        </a>
                        <a href="<?= site_url('berita') ?>" class="detail-cta__btn detail-cta__btn--ghost">
                            <i class="fas fa-newspaper"></i>
                            <span>Berita Lainnya</span>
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
(function () {
    var body = document.getElementById('articleBodyContent');
    var tocWidget = document.getElementById('detailTocWidget');
    var tocList = document.getElementById('detailTocList');
    if (body && tocList) {
        var headings = body.querySelectorAll('h2, h3');
        if (headings.length === 0) {
            if (tocWidget) tocWidget.style.display = 'none';
        } else {
            var html = '';
            headings.forEach(function (h, i) {
                if (! h.id) {
                    h.id = 'toc-' + (i + 1) + '-' + h.textContent.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
                }
                var level = h.tagName.toLowerCase() === 'h3' ? 'h3' : 'h2';
                html += '<li class="' + level + '"><a href="#' + h.id + '" data-toc-target="' + h.id + '">' + h.textContent.trim() + '</a></li>';
            });
            tocList.innerHTML = html;
        }

        var tocLinks = tocList.querySelectorAll('a[data-toc-target]');
        if (tocLinks.length > 0 && 'IntersectionObserver' in window) {
            var observed = [];
            tocLinks.forEach(function (a) {
                var t = document.getElementById(a.getAttribute('data-toc-target'));
                if (t) observed.push({ el: t, link: a });
            });
            var spy = new IntersectionObserver(function (entries) {
                entries.forEach(function (e) {
                    if (e.isIntersecting) {
                        tocLinks.forEach(function (a) { a.classList.remove('is-active'); });
                        var link = observed.find(function (o) { return o.el === e.target; });
                        if (link) link.link.classList.add('is-active');
                    }
                });
            }, { rootMargin: '0px 0px -70% 0px', threshold: 0 });
            observed.forEach(function (o) { spy.observe(o.el); });
        }

        tocList.addEventListener('click', function (ev) {
            var a = ev.target.closest('a[data-toc-target]');
            if (! a) return;
            ev.preventDefault();
            var target = document.getElementById(a.getAttribute('data-toc-target'));
            if (target) {
                window.scrollTo({ top: target.getBoundingClientRect().top + window.scrollY - 90, behavior: 'smooth' });
            }
        });
    }

    var bar = document.getElementById('readingProgressBar');
    if (bar && body) {
        var updateProgress = function () {
            var rect = body.getBoundingClientRect();
            var top    = window.scrollY + rect.top;
            var height = rect.height;
            var scrolled = window.scrollY - top;
            var pct = Math.max(0, Math.min(100, (scrolled / Math.max(1, height - window.innerHeight)) * 100));
            bar.style.width = pct + '%';
        };
        window.addEventListener('scroll', updateProgress, { passive: true });
        window.addEventListener('resize', updateProgress);
        updateProgress();
    }

    var copyBtn = document.getElementById('copyLinkBtn');
    var stageCopyBtn = document.getElementById('btnNewsStageCopy');
    var mobShareBtn = document.getElementById('btnMobShareNews');
    var newsShareUrl = <?= json_encode($shareUrl ?? current_url()) ?>;
    var newsShareTitle = <?= json_encode($news['title'] ?? 'Berita BegawiPengadaan') ?>;

    function triggerNewsCopyToast() {
        if (typeof window.lpShowToast === 'function') {
            window.lpShowToast('Tautan berita berhasil disalin ke papan klip!', 'success');
        }
    }

    function copyNewsUrl(btn) {
        var onDone = function () {
            if (btn) {
                btn.classList.add('is-copied');
                var old = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i>';
                setTimeout(function () {
                    btn.classList.remove('is-copied');
                    btn.innerHTML = old;
                }, 1800);
            }
            triggerNewsCopyToast();
        };

        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(newsShareUrl).then(onDone);
        } else {
            try {
                var ta = document.createElement('textarea');
                ta.value = newsShareUrl;
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                onDone();
            } catch (e) {}
        }
    }

    if (copyBtn) {
        copyBtn.addEventListener('click', function () { copyNewsUrl(copyBtn); });
    }
    if (stageCopyBtn) {
        stageCopyBtn.addEventListener('click', function () { copyNewsUrl(stageCopyBtn); });
    }
    if (mobShareBtn) {
        mobShareBtn.addEventListener('click', function () {
            if (navigator.share) {
                navigator.share({ title: newsShareTitle, url: newsShareUrl }).catch(function () {});
            } else {
                copyNewsUrl(null);
            }
        });
    }
})();
</script>
<?= $this->endSection() ?>
