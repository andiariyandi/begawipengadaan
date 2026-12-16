<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-knowledge.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-knowledge.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-knowledge.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-home.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-home.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-home.css') : '2.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$stats          = $stats ?? ['total_regulations' => 0, 'total_courses' => 0, 'total_classes' => 0, 'total_events' => 0, 'total_knowledge' => 0, 'total_downloads' => 0, 'total_users' => 0];
$courses        = $courses ?? [];
$regulations    = $regulations ?? [];
$articles       = $articles ?? [];
$templates      = $templates ?? [];
$caseStudies    = $caseStudies ?? [];
$faqs           = $faqs ?? [];
$mediaItems     = $mediaItems ?? [];
$stages         = $stages ?? [];
$upcomingEvents = $upcomingEvents ?? [];
$visitorStats   = $visitorStats ?? [
    'home' => [
        'today'      => 0,
        'this_week'  => 0,
        'this_month' => 0,
        'this_year'  => 0,
        'total'      => 0,
    ],
    'features' => [],
    'total_feature_hits' => 0,
];

// Indonesian month mapping helper
$bulanIndo = [
    1 => 'Jan',
    2 => 'Feb',
    3 => 'Mar',
    4 => 'Apr',
    5 => 'Mei',
    6 => 'Jun',
    7 => 'Jul',
    8 => 'Agu',
    9 => 'Sep',
    10 => 'Okt',
    11 => 'Nov',
    12 => 'Des'
];
?>

<!-- =========================================================
     1. HEADER HERO SLIDER PALING ATAS (FULL GAMBAR & VARIASI KOMPOSISI)
     ========================================================= -->
<section class="main-slider">
    <div class="main-slider__carousel owl-carousel owl-theme">
        <?php if (!empty($sliders)): ?>
            <?php foreach ($sliders as $sIdx => $s): ?>
                <?php
                $rawImg = $s['image_url'] ?? 'assets/main/images/backgrounds/slider-1-1.png';
                $img = str_starts_with($rawImg, 'http') ? $rawImg : base_url($rawImg);
                $btnUrl = !empty($s['button_url'] ?? $s['primary_btn_url'] ?? null) ? (str_starts_with($s['button_url'] ?? $s['primary_btn_url'], 'http') ? ($s['button_url'] ?? $s['primary_btn_url']) : site_url($s['button_url'] ?? $s['primary_btn_url'])) : null;
                $secBtnUrl = !empty($s['secondary_button_url'] ?? $s['secondary_btn_url'] ?? null) ? (str_starts_with($s['secondary_button_url'] ?? $s['secondary_btn_url'], 'http') ? ($s['secondary_button_url'] ?? $s['secondary_btn_url']) : site_url($s['secondary_button_url'] ?? $s['secondary_btn_url'])) : null;
                $headingRaw  = $s['title'] ?? $s['heading'] ?? 'BegawiPengadaan Lampung';
                $headingText = strip_tags((string) $headingRaw, '<span><br><strong>');
                $badgeText = $s['badge_text'] ?? $s['badge_title'] ?? '';
                $descText = $s['subtitle'] ?? $s['description'] ?? '';
                $btnText = $s['button_text'] ?? $s['primary_btn_text'] ?? '';
                $secBtnText = $s['secondary_button_text'] ?? $s['secondary_btn_text'] ?? '';
                $imgLoadAttrs = $sIdx === 0 ? 'fetchpriority="high" decoding="async"' : 'loading="lazy" decoding="async"';
                $headingTag = $sIdx === 0 ? 'h1' : 'h2';

                // Cek ketersediaan berkas .webp fisik di server sebelum menyertakan tag <source>
                $hasWebp = false;
                $webpImg = null;
                if (! str_starts_with($rawImg, 'http') && preg_match('/\.(png|jpg|jpeg)$/i', $rawImg)) {
                    $webpRelative = preg_replace('/\.(png|jpg|jpeg)$/i', '.webp', $rawImg);
                    $fullWebpPath = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $webpRelative), DIRECTORY_SEPARATOR);
                    if (is_file($fullWebpPath)) {
                        $hasWebp = true;
                        $webpImg = base_url($webpRelative);
                    }
                }
                ?>
                <div class="item">
                    <div class="main-slider__image-block">
                        <?php if ($hasWebp && $webpImg): ?>
                            <picture>
                                <source srcset="<?= esc($webpImg) ?>" type="image/webp">
                                <img src="<?= esc($img) ?>" alt="<?= esc(strip_tags($headingText)) ?>" class="main-slider__hero-img" width="1920" height="500" <?= $imgLoadAttrs ?> />
                            </picture>
                        <?php else: ?>
                            <img src="<?= esc($img) ?>" alt="<?= esc(strip_tags($headingText)) ?>" class="main-slider__hero-img" width="1920" height="500" <?= $imgLoadAttrs ?> />
                        <?php endif; ?>
                    </div>
                    <div class="main-slider__caption-block">
                        <div class="container">
                            <div class="main-slider__caption-inner">
                                <div class="main-slider__caption-text">
                                    <?php if (!empty($badgeText)): ?>
                                        <?php $badgeDisplay = str_replace(['·', '•'], '&middot;', esc($badgeText)); ?>
                                        <div class="main-slider__sub-title-box">
                                            <div class="main-slider__sub-title-shape"></div>
                                            <p class="main-slider__sub-title mb-0"><?= $badgeDisplay ?></p>
                                        </div>
                                    <?php endif; ?>
                                    <<?= $headingTag ?> class="main-slider__title">
                                        <?= $headingText ?>
                                    </<?= $headingTag ?>>
                                    <?php if (!empty($descText)): ?>
                                        <p class="main-slider__text">
                                            <?= esc($descText) ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                                <div class="main-slider__btn-box">
                                    <?php if (!empty($btnText) && $btnUrl): ?>
                                        <a href="<?= esc($btnUrl) ?>" class="thm-btn">
                                            <span class="icon-angles-right"></span><?= esc($btnText) ?>
                                        </a>
                                    <?php endif; ?>
                                    <?php if (!empty($secBtnText) && $secBtnUrl): ?>
                                        <a href="<?= esc($secBtnUrl) ?>" class="thm-btn thm-btn-alt">
                                            <span class="icon-angles-right"></span><?= esc($secBtnText) ?>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <!-- Slide 1: Transformasi & Ekosistem PBJ Lampung -->
            <div class="item">
                <div class="main-slider__image-block">
                    <picture>
                        <source srcset="<?= base_url('assets/main/images/backgrounds/slider-1-1.webp') ?>" type="image/webp">
                        <img src="<?= base_url('assets/main/images/backgrounds/slider-1-1.png') ?>" alt="BegawiPengadaan Lampung - Transformasi Digital Pengadaan" class="main-slider__hero-img" width="1920" height="500" fetchpriority="high" decoding="async" />
                    </picture>
                </div>
                <div class="main-slider__caption-block">
                    <div class="container">
                        <div class="main-slider__caption-inner">
                            <div class="main-slider__caption-text">
                                <div class="main-slider__sub-title-box">
                                    <div class="main-slider__sub-title-shape"></div>
                                    <p class="main-slider__sub-title mb-0">Pemerintah Provinsi Lampung &middot; Biro PBJ Setda</p>
                                </div>
                                <h1 class="main-slider__title">
                                    Transformasi Digital Terpadu <span>Pengadaan Barang &amp; Jasa</span>
                                </h1>
                                <p class="main-slider__text">
                                    Integrasi Arena Belajar aparatur, repositori dokumen Bunga Rampai, dan DIREL PBJ (Direktori Regulasi PBJ) terpadu.
                                </p>
                            </div>
                            <div class="main-slider__btn-box">
                                <a href="<?= site_url('regulasi') ?>" class="thm-btn">
                                    <span class="icon-angles-right"></span>DIREL PBJ
                                </a>
                                <a href="<?= site_url('arena-belajar') ?>" class="thm-btn thm-btn-alt">
                                    <span class="icon-angles-right"></span>Arena Belajar
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- =========================================================
     2. GATEWAY PENCARIAN TERPADU & LIVE KPI COUNTER
     ========================================================= -->
<section class="portal-gateway-section hm-gateway-section" id="section-search">
    <div class="container">
        <div class="hm-search-card">
            <form action="<?= site_url('regulasi') ?>" method="get" id="heroSearchForm" class="hm-search-bar">
                <div class="hm-search-scope">
                    <iconify-icon icon="solar:widget-4-bold" class="hm-search-scope__ico"></iconify-icon>
                    <select id="heroSearchTarget" class="ignore hm-search-select" aria-label="Target Modul Pencarian">
                        <option value="regulasi">Regulasi PBJ</option>
                        <option value="arena-belajar/course">Arena Belajar</option>
                        <option value="bunga-rampai/artikel">Bunga Rampai</option>
                        <option value="event">Event &amp; Agenda</option>
                        <option value="verifikasi-sertifikat">Cek Sertifikat</option>
                    </select>
                </div>
                <div class="hm-search-input-wrap">
                    <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                    <input type="text" name="q" id="heroSearchInput" class="hm-search-input" placeholder="Cari regulasi perpres, materi kursus, template KAK/HPS, atau artikel..." required autocomplete="off">
                    <kbd class="hm-search-kbd d-none d-lg-inline-flex" title="Tekan / untuk fokus pencarian">/</kbd>
                </div>
                <button type="submit" class="hm-search-submit">
                    <span>Cari</span>
                    <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                </button>
            </form>

            <!-- Mobile Quick App Grid (< 768px Only) -->
            <div class="lp-mob-quickapps d-md-none mt-3 pt-3 border-top" aria-label="Menu Cepat Portal">
                <a href="<?= site_url('regulasi') ?>" class="lp-mob-quickapp">
                    <span class="lp-mob-quickapp__ico" style="background: #fef3c7; color: #b45309;"><iconify-icon icon="solar:diploma-verified-bold"></iconify-icon></span>
                    <span>Regulasi</span>
                </a>
                <a href="<?= site_url('arena-belajar') ?>" class="lp-mob-quickapp">
                    <span class="lp-mob-quickapp__ico" style="background: #dbeafe; color: #0c5aa6;"><iconify-icon icon="solar:square-academic-cap-2-bold"></iconify-icon></span>
                    <span>Belajar</span>
                </a>
                <a href="<?= site_url('event') ?>" class="lp-mob-quickapp">
                    <span class="lp-mob-quickapp__ico" style="background: #dcfce7; color: #047857;"><iconify-icon icon="solar:calendar-mark-bold"></iconify-icon></span>
                    <span>Event</span>
                </a>
                <a href="<?= site_url('berita') ?>" class="lp-mob-quickapp">
                    <span class="lp-mob-quickapp__ico" style="background: #e0e7ff; color: #4338ca;"><iconify-icon icon="solar:document-text-bold"></iconify-icon></span>
                    <span>Berita</span>
                </a>
                <a href="<?= site_url('bunga-rampai') ?>" class="lp-mob-quickapp">
                    <span class="lp-mob-quickapp__ico" style="background: #fce7f3; color: #be185d;"><iconify-icon icon="solar:book-bookmark-bold"></iconify-icon></span>
                    <span>Rampai</span>
                </a>
                <a href="<?= site_url('verifikasi-sertifikat') ?>" class="lp-mob-quickapp">
                    <span class="lp-mob-quickapp__ico" style="background: #f1f5f9; color: #0f172a;"><iconify-icon icon="solar:shield-check-bold"></iconify-icon></span>
                    <span>Sertifikat</span>
                </a>
            </div>
        </div>

        <!-- 4-Column Compact KPI Blocks below Search -->
        <?php
        $kpiBlocks = [
            [
                'url'    => site_url('regulasi'),
                'accent' => '#d97706',
                'bg'     => '#fffbeb',
                'icon'   => 'solar:diploma-verified-bold',
                'val'    => (int) ($stats['total_regulations'] ?? 0),
                'label'  => 'Regulasi Terdata',
            ],
            [
                'url'    => site_url('arena-belajar/kelas'),
                'accent' => '#0c5aa6',
                'bg'     => '#eff6ff',
                'icon'   => 'solar:square-academic-cap-2-bold',
                'val'    => (int) ($stats['total_classes'] ?? ($stats['total_courses'] ?? 0)),
                'label'  => 'Kelas Tersedia',
            ],
            [
                'url'    => site_url('event'),
                'accent' => '#059669',
                'bg'     => '#ecfdf5',
                'icon'   => 'solar:calendar-mark-bold',
                'val'    => (int) ($stats['total_events'] ?? count($upcomingEventsNear ?? [])),
                'label'  => 'Event & Agenda',
            ],
            [
                'url'    => route_to('dashboard.auth.register'),
                'accent' => '#6d28d9',
                'bg'     => '#f5f3ff',
                'icon'   => 'solar:users-group-rounded-bold',
                'val'    => (int) ($stats['total_users'] ?? 0),
                'label'  => 'Pengguna Terdaftar',
            ],
        ];
        ?>
        <div class="hm-kpi-grid">
            <?php foreach ($kpiBlocks as $kb): ?>
                <a href="<?= esc($kb['url'], 'attr') ?>" class="hm-kpi-card" style="--kpi-accent: <?= esc($kb['accent']) ?>; --kpi-bg: <?= esc($kb['bg']) ?>;">
                    <div class="hm-kpi-card__left">
                        <span class="hm-kpi-icon" aria-hidden="true">
                            <iconify-icon icon="<?= esc($kb['icon']) ?>"></iconify-icon>
                        </span>
                        <div class="min-w-0">
                            <div class="hm-kpi-val"><?= number_format($kb['val']) ?></div>
                            <div class="hm-kpi-lbl"><?= esc($kb['label']) ?></div>
                        </div>
                    </div>
                    <span class="hm-kpi-arrow" aria-hidden="true">
                        <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                    </span>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- =========================================================
     3. PILAR EKOSISTEM BEGAWIPENGADAAN (5 CORE PILLARS)
     ========================================================= -->
<section class="hm-sec" id="section-services">
    <?php
    $pilarList = array_values(array_filter($featureHighlights ?? [], fn($h) => ($h['section_key'] ?? '') === 'pilar_begawi'));
    $bgMap = [
        '#0c5aa6' => '#eff6ff',
        '#10b981' => '#ecfdf5',
        '#f59e0b' => '#fffbeb',
        '#8b5cf6' => '#f5f3ff',
        '#7e22ce' => '#f5f3ff',
        '#0284c7' => '#f0f9ff',
        '#6366f1' => '#eef2ff',
    ];

    if (empty($pilarList)) {
        $pilarList = [
            [
                'title'       => 'Arena Belajar',
                'subtitle'    => 'E-Learning PBJ',
                'badge_text'  => 'E-Learning PBJ',
                'description' => 'Pusat pelatihan mandiri berbasis e-learning, program pembinaan PBJ, modul berjenjang, dan kelas interaktif UKPBJ Lampung.',
                'link_url'    => 'arena-belajar',
                'color_hex'   => '#0c5aa6',
                'icon_class'  => 'solar:square-academic-cap-2-bold',
            ],
            [
                'title'       => 'Bunga Rampai PBJ',
                'subtitle'    => 'Literasi & Template',
                'badge_text'  => 'Literasi & Template',
                'description' => 'Ensiklopedia literasi praktis: artikel wawasan, template dokumen kerja (KAK, HPS, Kontrak), studi kasus, dan galeri multimedia.',
                'link_url'    => 'bunga-rampai',
                'color_hex'   => '#10b981',
                'icon_class'  => 'solar:book-bookmark-bold',
            ],
            [
                'title'       => 'Regulasi & Payung Hukum',
                'subtitle'    => 'Produk Hukum',
                'badge_text'  => 'Produk Hukum',
                'description' => 'Koleksi terstruktur peraturan perundang-undangan (Perpres, PerLKPP, Perda Lampung, Surat Edaran), beserta silsilah relasi aturan.',
                'link_url'    => 'regulasi',
                'color_hex'   => '#f59e0b',
                'icon_class'  => 'solar:scale-bold',
            ],
            [
                'title'       => 'Klinik Konsultasi & Tanya Jawab',
                'subtitle'    => 'Konsultasi & FAQ',
                'badge_text'  => 'Konsultasi & FAQ',
                'description' => 'Layanan tanya jawab regulasi pengadaan dan pendampingan teknis bagi Pokja, PPK, dan pelaku usaha.',
                'link_url'    => 'bunga-rampai/faq',
                'color_hex'   => '#0284c7',
                'icon_class'  => 'solar:chat-round-dots-bold',
            ],
        ];
    }

    $pilarList[4] = [
        'title'       => 'Event & Agenda',
        'subtitle'    => 'Webinar & Bimtek',
        'badge_text'  => 'Webinar & Bimtek',
        'description' => 'Jadwal webinar pengadaan, bimbingan teknis, workshop kompetensi, serta kalender kegiatan UKPBJ Lampung.',
        'link_url'    => 'event',
        'color_hex'   => '#8b5cf6',
        'icon_class'  => 'solar:calendar-bold',
    ];
    $svcCols = min(5, max(3, count($pilarList)));
    ?>
    <div class="container">
        <div class="hm-sec-head hm-sec-head--center">
            <h2 class="hm-sec-title">Satu Pintu Layanan Digital <span>Pengadaan Barang/Jasa</span></h2>
            <p class="hm-sec-desc">Terintegrasi untuk kebutuhan PPK, Pokja Pemilihan, Pejabat Pengadaan, Penyedia, dan Auditor Provinsi Lampung.</p>
        </div>

        <div class="hm-svc-grid" id="servicesRail" style="--svc-cols: <?= $svcCols ?>;" role="region" aria-label="Daftar Pilar Layanan Digital PBJ">
            <?php foreach ($pilarList as $pIdx => $h):
                $accent        = ! empty($h['color_hex']) ? (string) $h['color_hex'] : '#0c5aa6';
                $bg            = $bgMap[strtolower($accent)] ?? '#eff6ff';
                $icon          = ! empty($h['icon_class']) ? (string) $h['icon_class'] : 'solar:layers-bold';
                $eyebrow       = ! empty($h['badge_text']) ? (string) $h['badge_text'] : (! empty($h['subtitle']) ? (string) $h['subtitle'] : 'Layanan ' . sprintf('%02d', $pIdx + 1));
                $url           = ! empty($h['link_url']) ? (str_starts_with((string) $h['link_url'], 'http') ? (string) $h['link_url'] : site_url((string) $h['link_url'])) : site_url('arena-belajar');
                $searchContext = strtolower(($h['title'] ?? '') . ' ' . ($h['link_url'] ?? ''));

                if (str_contains($searchContext, 'belajar') || str_contains($searchContext, 'course') || str_contains($searchContext, 'diklat')) {
                    $statHtml = '<strong>' . number_format((int) ($stats['total_classes'] ?? 0)) . '</strong> Kelas &middot; <strong>' . number_format((int) ($stats['total_courses'] ?? 0)) . '</strong> Kursus';
                } elseif (str_contains($searchContext, 'rampai') || str_contains($searchContext, 'bunga') || str_contains($searchContext, 'dokumen')) {
                    $statHtml = '<strong>' . number_format((int) ($stats['total_knowledge'] ?? 0)) . '</strong> Literasi &middot; <strong>' . number_format((int) ($stats['total_knowledge_categories'] ?? 0)) . '</strong> Topik';
                } elseif (str_contains($searchContext, 'regulasi') || str_contains($searchContext, 'hukum')) {
                    $statHtml = '<strong>' . number_format((int) ($stats['total_regulations'] ?? 0)) . '</strong> Regulasi &middot; <strong>' . number_format((int) ($stats['total_regulation_categories'] ?? 0)) . '</strong> Kat';
                } elseif (str_contains($searchContext, 'event') || str_contains($searchContext, 'agenda')) {
                    $statHtml = '<strong>' . number_format((int) ($stats['total_events'] ?? 0)) . '</strong> Agenda Terjadwal';
                } elseif (str_contains($searchContext, 'konsultasi') || str_contains($searchContext, 'faq') || str_contains($searchContext, 'kontak') || str_contains($searchContext, 'klinik')) {
                    $statHtml = '<strong>' . number_format(count($faqs ?? [])) . '</strong> FAQ &middot; Helpdesk';
                } elseif (str_contains($searchContext, 'sertifikat') || str_contains($searchContext, 'verifikasi')) {
                    $statHtml = '<strong>QR Validasi</strong> Resmi';
                } else {
                    $statHtml = '<strong>Layanan</strong> Terintegrasi';
                }
            ?>
                <a href="<?= esc($url, 'attr') ?>" class="hm-svc-card" style="--svc-accent: <?= esc($accent) ?>; --svc-bg: <?= esc($bg) ?>;">
                    <div class="hm-svc-card__top">
                        <span class="hm-svc-card__ico" aria-hidden="true">
                            <iconify-icon icon="<?= esc($icon) ?>"></iconify-icon>
                        </span>
                        <span class="hm-svc-card__num"><?= sprintf('%02d', $pIdx + 1) ?></span>
                    </div>

                    <div class="hm-svc-card__body">
                        <div class="hm-svc-card__sub"><?= esc($eyebrow) ?></div>
                        <h3 class="hm-svc-card__title"><?= esc($h['title'] ?? '') ?></h3>
                        <p class="hm-svc-card__desc"><?= esc($h['description'] ?? '') ?></p>

                        <div class="hm-svc-card__foot">
                            <span class="hm-svc-card__stat"><?= $statHtml ?></span>
                            <span class="hm-svc-card__arrow" aria-hidden="true">
                                <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                            </span>
                        </div>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="hm-rail-pager d-none" id="servicesRailPager" aria-label="Navigasi Halaman Layanan">
            <div class="hm-rail-dots" id="servicesRailDots" role="tablist"></div>
            <span class="hm-rail-count" id="servicesRailCount"></span>
        </div>
    </div>
</section>

<!-- =========================================================
     4. ARENA BELAJAR: KELAS & BATCH PEMBELAJARAN TERBARU (4 CARD VIEW, 10 SWIPE + SEE ALL END)
     ========================================================= -->
<section class="hm-sec hm-sec--alt" id="section-classes">
    <div class="container">
        <div class="hm-sec-head">
            <div>
                <h2 class="hm-sec-title">Kelas &amp; Batch <span>Pembelajaran Terbaru</span></h2>
                <p class="hm-sec-desc">Geser kartu untuk menelusuri 10 kelas unggulan terbaru lengkap dengan jadwal, instruktur, modul, dan sisa kuota peserta.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if (! empty($courses)): ?>
                    <div class="hm-nav-btns me-1" aria-label="Navigasi Geser Kelas">
                        <button type="button" class="hm-nav-btn is-disabled" id="classesSliderPrev" aria-label="Kelas Sebelumnya">
                            <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                        </button>
                        <button type="button" class="hm-nav-btn" id="classesSliderNext" aria-label="Kelas Selanjutnya">
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </button>
                    </div>
                <?php endif; ?>
                <a href="<?= site_url('arena-belajar/program') ?>" class="hm-head-action">
                    <span>Program</span>
                </a>
                <a href="<?= site_url('arena-belajar/kelas') ?>" class="hm-head-action">
                    <span>Lihat Seluruh Kelas</span>
                    <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                </a>
            </div>
        </div>

        <?php if (empty($courses)): ?>
            <div class="hm-stat-panel text-center py-4">
                <h3 class="hm-card-title">Belum Ada Kelas Terbit</h3>
                <p class="hm-card-detail mb-3">Materi pembelajaran dan silabus pelatihan saat ini sedang dipersiapkan oleh instruktur.</p>
                <a href="<?= site_url('arena-belajar/kelas') ?>" class="hm-head-action">Buka Katalog Kelas</a>
            </div>
        <?php else: ?>
            <div class="hm-classes-rail" id="classesRail" role="region" aria-label="Daftar Kelas dan Batch Pembelajaran Terbaru">
                <?php foreach ($courses as $c):
                    $lvl = strtolower((string) ($c['course_level'] ?? $c['level'] ?? 'basic'));
                    $lvlText = match ($lvl) {
                        'basic', 'pemula', 'dasar' => 'Dasar',
                        'intermediate', 'menengah' => 'Menengah',
                        'advanced', 'lanjutan'     => 'Lanjutan',
                        default                    => 'Semua Tingkat'
                    };
                    $durationJp = 24;
                    if (! empty($c['course_duration_minutes'])) {
                        $durationJp = max(1, learning_jp_count((int) $c['course_duration_minutes']));
                    } elseif (! empty($c['duration_minutes'])) {
                        $durationJp = max(1, learning_jp_count((int) $c['duration_minutes']));
                    } elseif (! empty($c['duration_hours'])) {
                        $durationJp = (int) $c['duration_hours'];
                    }

                    $enrolled  = (int) ($c['enrollments_count'] ?? 0);
                    $cap       = (int) ($c['capacity'] ?? 0);
                    $clsWin    = \App\Services\LearningService::evaluateClassWindow($c, $enrolled);
                    $remaining = $clsWin['remaining_quota'];
                    $quotaPct  = $cap > 0 ? min(100, (int) round(($enrolled / $cap) * 100)) : 0;

                    $canReg    = (bool) $clsWin['can_enroll'];
                    $isFull    = (bool) $clsWin['is_full'];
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

                    $clsCode   = (string) ($c['code'] ?? ('KLS-' . ($c['id'] ?? '0')));
                    $classUrl  = ! empty($c['code'])
                        ? site_url('arena-belajar/kelas/' . esc($c['code']))
                        : site_url('arena-belajar/course/' . esc($c['course_slug'] ?? $c['slug'] ?? ''));

                    $thumbImg = '';
                    if (! empty($c['cover_asset_path']) && ! empty($c['cover_file_id'])) {
                        $thumbImg = site_url('file/' . (int) $c['cover_file_id']);
                    } elseif (! empty($c['cover_url'])) {
                        $thumbImg = str_starts_with((string) $c['cover_url'], 'http') ? $c['cover_url'] : base_url($c['cover_url']);
                    } elseif (! empty($c['course_cover_asset_path']) && ! empty($c['course_cover_file_id'])) {
                        $thumbImg = site_url('file/' . (int) $c['course_cover_file_id']);
                    } elseif (! empty($c['course_cover_url'])) {
                        $thumbImg = str_starts_with((string) $c['course_cover_url'], 'http') ? $c['course_cover_url'] : base_url($c['course_cover_url']);
                    }

                    $rawMethod = strtolower((string) ($c['delivery_mode'] ?? $c['learning_method'] ?? 'online'));
                    $methodText = match ($rawMethod) {
                        'offline', 'luring' => 'Tatap Muka',
                        'hybrid', 'blended' => 'Hybrid',
                        default             => 'E-Learning',
                    };

                    $startTs = ! empty($c['start_at']) && $c['start_at'] !== '0000-00-00 00:00:00' ? strtotime((string) $c['start_at']) : false;
                    $endTs   = ! empty($c['end_at']) && $c['end_at'] !== '0000-00-00 00:00:00' ? strtotime((string) $c['end_at']) : false;
                    $dayStr  = $startTs ? date('d', $startTs) : date('d');
                    $monStr  = $startTs ? ($bulanIndo[(int) date('n', $startTs)] ?? date('M', $startTs)) : ($bulanIndo[(int) date('n')] ?? 'NOW');
                    if ($startTs && $endTs && date('Y-m-d', $startTs) !== date('Y-m-d', $endTs)) {
                        $dateRange = date('d', $startTs) . '–' . date('d', $endTs) . ' ' . ($bulanIndo[(int) date('n', $endTs)] ?? date('M', $endTs)) . ' ' . date('Y', $endTs);
                    } elseif ($startTs) {
                        $dateRange = date('d', $startTs) . ' ' . ($bulanIndo[(int) date('n', $startTs)] ?? date('M', $startTs)) . ' ' . date('Y', $startTs);
                    } else {
                        $dateRange = 'Jadwal Fleksibel';
                    }

                    $modulesCnt  = (int) ($c['modules_count'] ?? 0);
                    $trainerList = array_slice((array) ($c['trainers'] ?? []), 0, 2);
                    $trainerName = ! empty($trainerList) ? implode(', ', $trainerList) : 'Tim Instruktur PBJ';
                    $quotaLabel  = $cap > 0
                        ? ($remaining > 0 ? 'Sisa ' . number_format((int) $remaining) . '/' . number_format($cap) . ' Kursi' : 'Kuota Penuh')
                        : ($enrolled > 0 ? number_format($enrolled) . ' Peserta' : 'Kuota Terbuka');
                ?>
                    <div class="hm-class-slide">
                        <article class="evt-gal-card evt-gal-card--compact <?= esc($cardTone) ?> hm-card-clickable" data-card-href="<?= esc($classUrl, 'attr') ?>">
                            <a href="<?= esc($classUrl, 'attr') ?>" class="evt-gal-card__media">
                                <?php if ($thumbImg !== ''): ?>
                                    <img src="<?= esc($thumbImg, 'attr') ?>"
                                         alt="<?= esc($c['name'] ?? $c['title']) ?>"
                                         loading="lazy"
                                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                    <div class="evt-card-placeholder evt-card-placeholder--compact evt-card-placeholder--modern" style="display: none;">
                                        <div class="evt-card-placeholder__orb evt-card-placeholder__orb--a"></div>
                                        <div class="evt-card-placeholder__orb evt-card-placeholder__orb--b"></div>
                                        <div class="evt-gal-date" aria-hidden="true">
                                            <span class="day"><?= esc($dayStr) ?></span>
                                            <span class="mon"><?= esc($monStr) ?></span>
                                        </div>
                                        <div class="evt-card-placeholder__icon"><iconify-icon icon="solar:square-academic-cap-2-bold"></iconify-icon></div>
                                        <strong class="evt-card-placeholder__brand"><?= esc($clsCode) ?></strong>
                                        <small class="evt-card-placeholder__sub"><?= esc($methodText) ?></small>
                                    </div>
                                <?php else: ?>
                                    <div class="evt-card-placeholder evt-card-placeholder--compact evt-card-placeholder--modern">
                                        <div class="evt-card-placeholder__orb evt-card-placeholder__orb--a"></div>
                                        <div class="evt-card-placeholder__orb evt-card-placeholder__orb--b"></div>
                                        <div class="evt-gal-date" aria-hidden="true">
                                            <span class="day"><?= esc($dayStr) ?></span>
                                            <span class="mon"><?= esc($monStr) ?></span>
                                        </div>
                                        <div class="evt-card-placeholder__icon"><iconify-icon icon="solar:square-academic-cap-2-bold"></iconify-icon></div>
                                        <strong class="evt-card-placeholder__brand"><?= esc($clsCode) ?></strong>
                                        <small class="evt-card-placeholder__sub"><?= esc($methodText) ?></small>
                                    </div>
                                <?php endif; ?>
                                <?php if (! empty($c['featured'])): ?>
                                    <span class="evt-card-badge evt-card-badge--amber">
                                        <iconify-icon icon="solar:star-bold" class="me-1"></iconify-icon>Unggulan
                                    </span>
                                <?php endif; ?>
                                <span class="hm-media-lvl"><?= esc($lvlText) ?></span>
                                <span class="hm-media-code">
                                    <iconify-icon icon="solar:hashtag-bold"></iconify-icon>
                                    <?= esc($clsCode) ?>
                                </span>
                            </a>

                            <div class="evt-gal-card__body">
                                <div class="evt-gal-card__meta">
                                    <span class="evt-status-inline min-w-0">
                                        <span class="evt-dot <?= esc($dotClass) ?>"></span>
                                        <span class="st-text"><?= esc($statusWord) ?></span>
                                        <span class="sep">&middot;</span>
                                        <span class="type-text text-truncate"><?= esc($methodText) ?></span>
                                    </span>
                                    <span class="evt-gal-card__cert flex-shrink-0">
                                        <iconify-icon icon="solar:clock-circle-bold"></iconify-icon> <?= $durationJp ?> JP
                                    </span>
                                </div>

                                <h3 class="evt-gal-card__title" title="<?= esc($c['name'] ?? $c['title']) ?>">
                                    <a href="<?= esc($classUrl, 'attr') ?>"><?= esc($c['name'] ?? $c['title']) ?></a>
                                </h3>

                                <div class="hm-card-sub d-flex align-items-center gap-1 text-truncate mb-2" title="<?= esc($c['course_title'] ?? $c['program_title'] ?? '') ?>">
                                    <iconify-icon icon="solar:book-bookmark-bold" class="flex-shrink-0"></iconify-icon>
                                    <span class="text-truncate"><?= esc($c['course_title'] ?? $c['program_title'] ?? 'Arena Belajar PBJ') ?></span>
                                </div>

                                <div class="evt-gal-card__facts">
                                    <div class="evt-gal-card__fact">
                                        <iconify-icon icon="solar:calendar-mark-bold" style="color: #0c5aa6;"></iconify-icon>
                                        <span class="text-truncate"><?= esc($dateRange) ?></span>
                                    </div>
                                    <div class="evt-gal-card__fact">
                                        <iconify-icon icon="solar:layers-minimalistic-bold" style="color: #10b981;"></iconify-icon>
                                        <span class="text-truncate"><?= $modulesCnt > 0 ? $modulesCnt . ' Modul Pembelajaran' : 'Silabus Terstruktur' ?> &middot; <?= esc($lvlText) ?></span>
                                    </div>
                                    <div class="evt-gal-card__fact">
                                        <iconify-icon icon="solar:user-speak-bold" style="color: #d97706;"></iconify-icon>
                                        <span class="text-truncate"><?= esc($trainerName) ?></span>
                                    </div>
                                </div>

                                <?php if ($cap > 0): ?>
                                    <div class="evt-gal-microbar" aria-hidden="true">
                                        <div class="evt-gal-microbar__fill <?= $quotaPct >= 90 ? 'is-full' : '' ?>" style="width: <?= $quotaPct ?>%;"></div>
                                    </div>
                                <?php endif; ?>

                                <div class="evt-gal-card__footer">
                                    <span class="evt-gal-card__quota">
                                        <iconify-icon icon="solar:users-group-rounded-bold"></iconify-icon>
                                        <?= esc($quotaLabel) ?>
                                    </span>
                                    <a href="<?= esc($classUrl, 'attr') ?>" class="evt-gal-cta <?= ! $canReg ? '' : 'is-primary' ?>">
                                        <span><?= ! $canReg ? 'Detail' : 'Daftar' ?></span>
                                        <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                                    </a>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>

                <!-- Swipe Paling Ujung: Kartu Lihat Seluruh Kelas -->
                <div class="hm-class-slide">
                    <a href="<?= site_url('arena-belajar/kelas') ?>" class="hm-seeall-card">
                        <div class="hm-seeall-card__ico">
                            <iconify-icon icon="solar:square-academic-cap-2-bold"></iconify-icon>
                        </div>
                        <span class="hm-seeall-card__count">
                            <iconify-icon icon="solar:layers-bold"></iconify-icon>
                            <?= number_format((int) ($stats['total_classes'] ?? count($courses))) ?> Kelas Tersedia
                        </span>
                        <h3 class="hm-seeall-card__title">Lihat Seluruh Kelas</h3>
                        <p class="hm-seeall-card__desc">Jelajahi katalog lengkap kelas aktif, batch terjadwal, dan seluruh program pembinaan PBJ.</p>
                        <span class="hm-seeall-card__cta">
                            <span>Buka Katalog</span>
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </span>
                    </a>
                </div>
            </div>

            <div class="hm-rail-pager d-none" id="classesRailPager" aria-label="Navigasi Halaman Kelas">
                <div class="hm-rail-dots" id="classesRailDots" role="tablist"></div>
                <span class="hm-rail-count" id="classesRailCount"></span>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- =========================================================
     5. TAHAPAN SIKLUS PENGADAAN INTERAKTIF (CONNECTED PATHWAY)
     ========================================================= -->
<section class="hm-sec" id="section-pathway">
    <div class="container">
        <div class="hm-sec-head hm-sec-head--center">
            <h2 class="hm-sec-title">Panduan Alur Kerja dari <span>Perencanaan hingga Serah Terima</span></h2>
            <p class="hm-sec-desc">Ikuti tahapan pengadaan barang/jasa pemerintah, melalui Penyedia maupun Swakelola, beserta regulasi terkait.</p>
            <div class="evt-view-tabs mt-2" id="pathwayModeTabs" role="tablist" aria-label="Mode Alur Kerja Pengadaan">
                <button type="button" class="evt-view-tab pathway-tab-btn active" data-pathway-mode="penyedia" role="tab" aria-selected="true">
                    <span>Melalui Penyedia</span>
                </button>
                <button type="button" class="evt-view-tab pathway-tab-btn" data-pathway-mode="swakelola" role="tab" aria-selected="false">
                    <span>Swakelola</span>
                </button>
            </div>
        </div>

        <?php
        $stageMetaByKey = [
            'PLAN'     => ['accent' => '#0c5aa6', 'bg' => '#eff6ff', 'icon' => 'solar:clipboard-list-bold', 'tag' => 'SiRUP & Identifikasi', 'desc' => 'Identifikasi kebutuhan, penetapan barang/jasa, cara pengadaan, jadwal, dan pengumuman SiRUP.'],
            'PREP'     => ['accent' => '#0284c7', 'bg' => '#f0f9ff', 'icon' => 'solar:document-add-bold', 'tag' => 'HPS & Spesifikasi/KAK', 'desc' => 'Penyusunan Spesifikasi Teknis/KAK, Harga Perkiraan Sendiri (HPS), dan rancangan kontrak.'],
            'SELECT'   => ['accent' => '#10b981', 'bg' => '#ecfdf5', 'icon' => 'solar:hand-shake-bold', 'tag' => 'E-Purchasing & Tender', 'desc' => 'Pelaksanaan E-Purchasing (Katalog), Tender, Seleksi, Pengadaan Langsung, dan Evaluasi Penawaran.'],
            'CONTRACT' => ['accent' => '#f59e0b', 'bg' => '#fffbeb', 'icon' => 'solar:shield-check-bold', 'tag' => 'SPPBJ & Kontrak', 'desc' => 'Penerbitan SPPBJ, SPMK, pengawasan pekerjaan, addendum kontrak, dan mitigasi risiko.'],
            'HANDOVER' => ['accent' => '#d97706', 'bg' => '#fef3c7', 'icon' => 'solar:verified-check-bold', 'tag' => 'BAST & Pembayaran', 'display_name' => 'Serah Terima Hasil', 'desc' => 'Pemeriksaan hasil pekerjaan, Berita Acara Serah Terima (BAST), pembayaran, dan evaluasi penyedia.'],
        ];
        $swakelolaSteps = [
            ['tag' => 'SiRUP & Tipe Swakelola', 'title' => 'Perencanaan Swakelola', 'desc' => 'Identifikasi kebutuhan, penentuan tipe Swakelola, penyusunan KAK dan RAB, serta pengumuman SiRUP.'],
            ['tag' => 'Tim & Rencana Kegiatan', 'title' => 'Persiapan Swakelola', 'desc' => 'Penetapan sasaran dan penyelenggara Swakelola, jadwal pelaksanaan, finalisasi RAB, dan rancangan kontrak.'],
            ['tag' => 'Kontrak & Kegiatan', 'title' => 'Pelaksanaan Swakelola', 'desc' => 'Penandatanganan Kontrak Swakelola (Tipe II–IV), pelaksanaan pekerjaan, pembayaran, dan pelaporan progres.'],
            ['tag' => 'Monitoring & Evaluasi', 'title' => 'Pengawasan Swakelola', 'desc' => 'Pengawasan fisik, administrasi, dan keuangan, evaluasi capaian, serta tindak lanjut hasil temuan.'],
            ['tag' => 'BAST & Pelaporan', 'title' => 'Serah Terima Hasil', 'desc' => 'Penyerahan hasil pekerjaan dan laporan, penandatanganan BAST, serta penyerahan hasil kepada PA/KPA.'],
        ];
        $dynamicStages = ! empty($stages) ? $stages : [
            ['id' => 1, 'key' => 'PLAN', 'name' => 'Perencanaan Pengadaan', 'sort_order' => 1],
            ['id' => 2, 'key' => 'PREP', 'name' => 'Persiapan Pengadaan', 'sort_order' => 2],
            ['id' => 3, 'key' => 'SELECT', 'name' => 'Pemilihan Penyedia', 'sort_order' => 3],
            ['id' => 4, 'key' => 'CONTRACT', 'name' => 'Pelaksanaan Kontrak', 'sort_order' => 4],
            ['id' => 5, 'key' => 'HANDOVER', 'name' => 'Serah Terima Hasil', 'sort_order' => 5],
        ];
        $stageRegCounts = $stageRegCounts ?? [];
        ?>
        <div class="hm-pathway" role="list" aria-label="Alur Kerja Siklus Pengadaan Barang/Jasa">
            <?php foreach ($dynamicStages as $stIdx => $st): ?>
                <?php
                $stId     = (int) ($st['id'] ?? ($stIdx + 1));
                $stKey    = strtoupper((string) ($st['key'] ?? ''));
                $stMeta   = $stageMetaByKey[$stKey] ?? ['accent' => '#0c5aa6', 'bg' => '#eff6ff', 'icon' => 'solar:layers-bold', 'tag' => 'Siklus PBJ', 'desc' => (string) ($st['description'] ?? '')];
                $stTitle  = $stMeta['display_name'] ?? ($st['name'] ?? 'Tahapan PBJ');
                $stDesc   = ! empty($st['description']) && mb_strlen((string) $st['description']) > 35 ? $st['description'] : $stMeta['desc'];
                $stRegCnt = (int) ($stageRegCounts[$stId] ?? 0);
                $stepNo   = sprintf('%02d', (int) ($st['sort_order'] ?? ($stIdx + 1)));
                $swMeta   = $swakelolaSteps[$stIdx] ?? ['tag' => $stMeta['tag'], 'title' => $stTitle, 'desc' => $stDesc];
                ?>
                <div class="hm-pathway-step" role="listitem" style="--step-accent: <?= esc($stMeta['accent']) ?>; --step-bg: <?= esc($stMeta['bg']) ?>;">
                    <div class="hm-pathway-node">
                        <div class="hm-pathway-node__circle">
                            <iconify-icon icon="<?= esc($stMeta['icon']) ?>"></iconify-icon>
                            <span class="hm-pathway-node__num"><?= esc($stepNo) ?></span>
                        </div>
                        <span class="hm-pathway-node__arrow" aria-hidden="true">
                            <iconify-icon icon="solar:alt-arrow-right-linear"></iconify-icon>
                        </span>
                    </div>

                    <div class="hm-pathway-card"
                         data-penyedia-tag="<?= esc($stMeta['tag']) ?>"
                         data-penyedia-title="<?= esc($stTitle) ?>"
                         data-penyedia-desc="<?= esc($stDesc) ?>"
                         data-swakelola-tag="<?= esc($swMeta['tag']) ?>"
                         data-swakelola-title="<?= esc($swMeta['title']) ?>"
                         data-swakelola-desc="<?= esc($swMeta['desc']) ?>">
                        <div class="hm-card-sub hm-pathway-tag text-truncate mb-1"><?= esc($stMeta['tag']) ?></div>
                        <h3 class="hm-card-title hm-pathway-title"><?= esc($stTitle) ?></h3>
                        <p class="hm-card-detail hm-pathway-desc mb-2 flex-grow-1"><?= esc($stDesc) ?></p>
                        <div class="hm-card-foot">
                            <span class="hm-pathway-reg-meta">
                                <iconify-icon icon="solar:scale-bold"></iconify-icon>
                                <span><?= number_format($stRegCnt) ?> Regulasi</span>
                            </span>
                            <a href="<?= site_url('regulasi?stage_id=' . $stId) ?>" class="evt-gal-cta is-primary">
                                <span>Telusuri</span>
                                <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- =========================================================
     6. BANK NASKAH HUKUM PBJ: REGULASI TERBARU (5 BOX DESKTOP / 10 SLIDE, TANPA GAMBAR)
     ========================================================= -->
<section class="hm-sec hm-sec--alt" id="section-regulations">
    <div class="container">
        <div class="hm-sec-head">
            <div>
                <h2 class="hm-sec-title">DIREL PBJ — <span>Direktori Regulasi &amp; Produk Hukum Terbaru</span></h2>
                <p class="hm-sec-desc">Arsip resmi peraturan perundang-undangan PBJ terbaru berurutan dari tanggal terbit terkini, siap dibaca dan diunduh.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if (! empty($regulations)): ?>
                    <div class="hm-nav-btns me-1" aria-label="Navigasi Geser Regulasi">
                        <button type="button" class="hm-nav-btn is-disabled" id="regsSliderPrev" aria-label="Regulasi Sebelumnya">
                            <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                        </button>
                        <button type="button" class="hm-nav-btn" id="regsSliderNext" aria-label="Regulasi Selanjutnya">
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </button>
                    </div>
                <?php endif; ?>
                <a href="<?= site_url('regulasi') ?>" class="hm-head-action">
                    <span>Buka DIREL PBJ</span>
                    <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                </a>
            </div>
        </div>

        <?php if (empty($regulations)): ?>
            <div class="hm-stat-panel text-center py-4">
                <h3 class="hm-card-title">Belum Ada Dokumen Regulasi</h3>
                <p class="hm-card-detail mb-3">Repositori produk hukum dan peraturan PBJ akan segera diperbarui.</p>
                <a href="<?= site_url('regulasi') ?>" class="hm-head-action">Buka DIREL PBJ</a>
            </div>
        <?php else: ?>
            <div class="hm-regs-rail" id="regsRail" role="region" aria-label="Daftar Regulasi Terbaru">
                <?php foreach ($regulations as $r): ?>
                    <?php
                    $legalStatus = strtolower((string) ($r['legal_status'] ?? 'active'));
                    $statusInfo = match (true) {
                        in_array($legalStatus, ['active', 'berlaku'], true) => ['dot' => 'is-green', 'tone' => 'evt-gal-card--open', 'txt' => 'Berlaku'],
                        in_array($legalStatus, ['amended', 'diubah', 'under_review'], true) => ['dot' => 'is-amber', 'tone' => 'evt-gal-card--amber', 'txt' => $legalStatus === 'under_review' ? 'Dikaji' : 'Diubah'],
                        $legalStatus === 'not_yet_effective' => ['dot' => 'is-amber', 'tone' => 'evt-gal-card--amber', 'txt' => 'Belum Berlaku'],
                        default => ['dot' => 'is-red', 'tone' => 'evt-gal-card--closed', 'txt' => \App\Services\Regulation\RegulationService::LEGAL_STATUSES[$legalStatus] ?? 'Dicabut / Arsip'],
                    };

                    $regTitle = trim((string) ($r['document_number'] ?? ''));
                    if ($regTitle === '') {
                        $regTitle = (string) ($r['title'] ?? 'Dokumen Regulasi PBJ');
                    }

                    $regAbout = trim((string) ($r['title'] ?? ''));
                    if ($regAbout === '' || $regAbout === $regTitle) {
                        $regAbout = trim((string) ($r['summary'] ?? 'Dokumen peraturan resmi pengadaan barang/jasa pemerintah.'));
                    }

                    $regCat = trim((string) ($r['category_name'] ?? 'Regulasi PBJ'));

                    $pubDateStr = '';
                    $rawPubDate = ! empty($r['published_at']) && $r['published_at'] !== '0000-00-00 00:00:00'
                        ? $r['published_at']
                        : ((! empty($r['official_date']) && $r['official_date'] !== '0000-00-00')
                            ? $r['official_date']
                            : (! empty($r['effective_date']) && $r['effective_date'] !== '0000-00-00' ? $r['effective_date'] : null));
                    if ($rawPubDate) {
                        $pubTs = strtotime((string) $rawPubDate);
                        if ($pubTs) {
                            $pubDateStr = date('d', $pubTs) . ' ' . ($bulanIndo[(int) date('n', $pubTs)] ?? date('M', $pubTs)) . ' ' . date('Y', $pubTs);
                        }
                    } elseif (! empty($r['document_year'])) {
                        $pubDateStr = 'Tahun ' . $r['document_year'];
                    }

                    $regReadUrl = site_url('regulasi/' . esc($r['slug']));
                    $regDlUrl   = site_url('regulasi/' . esc($r['slug']) . '/unduh');
                    ?>
                    <div class="hm-reg-slide">
                        <article class="evt-gal-card evt-gal-card--compact <?= esc($statusInfo['tone']) ?> hm-reg-box hm-card-clickable" data-card-href="<?= esc($regReadUrl, 'attr') ?>">
                            <div class="evt-gal-card__body">
                                <div class="evt-gal-card__meta">
                                    <span class="evt-status-inline min-w-0">
                                        <span class="evt-dot <?= esc($statusInfo['dot']) ?>"></span>
                                        <span class="st-text"><?= esc($statusInfo['txt']) ?></span>
                                    </span>
                                    <?php if ($pubDateStr !== ''): ?>
                                        <span class="hm-card-detail flex-shrink-0" title="Tanggal Terbit">
                                            <?= esc($pubDateStr) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <h3 class="evt-gal-card__title" title="<?= esc($regTitle) ?>">
                                    <a href="<?= esc($regReadUrl) ?>"><?= esc($regTitle) ?></a>
                                </h3>

                                <p class="hm-reg-about" title="<?= esc($regAbout) ?>">
                                    <?= esc($regAbout) ?>
                                </p>

                                <div class="hm-reg-cat" title="<?= esc($regCat) ?>">
                                    <iconify-icon icon="solar:bookmark-square-bold" class="flex-shrink-0"></iconify-icon>
                                    <span><?= esc($regCat) ?></span>
                                </div>

                                <div class="hm-reg-btn-row">
                                    <a href="<?= esc($regReadUrl) ?>" class="evt-gal-cta <?= empty($r['current_file_id']) ? 'is-primary w-100' : '' ?> hm-reg-action-btn">
                                        <iconify-icon icon="solar:book-open-bold"></iconify-icon>
                                        <span>Baca</span>
                                    </a>
                                    <?php if (! empty($r['current_file_id'])): ?>
                                        <a href="<?= esc($regDlUrl) ?>" class="evt-gal-cta is-primary hm-reg-action-btn">
                                            <iconify-icon icon="solar:download-minimalistic-bold"></iconify-icon>
                                            <span>Unduh</span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>

                <!-- Swipe Paling Ujung: Lihat Seluruh Regulasi -->
                <div class="hm-reg-slide">
                    <a href="<?= site_url('regulasi') ?>" class="hm-seeall-card hm-seeall-card--reg">
                        <div class="hm-seeall-card__ico">
                            <iconify-icon icon="solar:scale-bold"></iconify-icon>
                        </div>
                        <span class="hm-seeall-card__count">
                            <iconify-icon icon="solar:documents-bold"></iconify-icon>
                            <?= number_format((int) ($stats['total_regulations'] ?? count($regulations))) ?> Regulasi Terdata
                        </span>
                        <h3 class="hm-seeall-card__title">Lihat Seluruh Regulasi</h3>
                        <p class="hm-seeall-card__desc">Telusuri indeks peraturan perundang-undangan PBJ lengkap &amp; pohon relasi aturan.</p>
                        <span class="hm-seeall-card__cta">
                            <span>Buka Direktori</span>
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </span>
                    </a>
                </div>
            </div>

            <div class="hm-rail-pager d-none" id="regsRailPager" aria-label="Navigasi Halaman Regulasi">
                <div class="hm-rail-dots" id="regsRailDots" role="tablist"></div>
                <span class="hm-rail-count" id="regsRailCount"></span>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- =========================================================
     7. ARTIKEL GRAFIS & MEDIA VISUAL PBJ (FULL IMAGE POSTER SLIDER + POPUP VIEW)
     ========================================================= -->
<section class="hm-sec" id="section-graphics">
    <div class="container">
        <div class="hm-sec-head">
            <div>
                <h2 class="hm-sec-title">Artikel Grafis &amp; <span>Media Visual PBJ</span></h2>
                <p class="hm-sec-desc">Geser galeri visual infografik dan dokumentasi PBJ, klik kartu untuk membuka tampilan penuh beserta slider multi-gambar.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if (! empty($mediaItems)): ?>
                    <div class="hm-nav-btns me-1" aria-label="Navigasi Geser Artikel Grafis">
                        <button type="button" class="hm-nav-btn is-disabled" id="graphicsSliderPrev" aria-label="Artikel Grafis Sebelumnya">
                            <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                        </button>
                        <button type="button" class="hm-nav-btn" id="graphicsSliderNext" aria-label="Artikel Grafis Selanjutnya">
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </button>
                    </div>
                <?php endif; ?>
                <a href="<?= site_url('bunga-rampai/multimedia') ?>" class="hm-head-action">
                    <span>Lihat Seluruh Artikel Grafis</span>
                    <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                </a>
            </div>
        </div>

        <?php if (empty($mediaItems)): ?>
            <div class="hm-stat-panel text-center py-4">
                <h3 class="hm-card-title">Belum Ada Artikel Grafis</h3>
                <p class="hm-card-detail mb-3">Infografik, galeri visual, dan materi edukasi bergambar sedang dipersiapkan oleh tim UKPBJ.</p>
                <a href="<?= site_url('bunga-rampai/multimedia') ?>" class="hm-head-action">Buka Galeri Media</a>
            </div>
        <?php else: ?>
            <div class="hm-graphics-rail" id="graphicsRail" role="region" aria-label="Daftar Artikel Grafis dan Media Visual Terbaru">
                <?php foreach ($mediaItems as $m):
                    $mType       = (string) ($m['type'] ?? 'image');
                    $isVideo     = ! empty($m['is_video']);
                    $slidesCount = (int) ($m['slides_count'] ?? count($m['slides'] ?? []));
                    $typeLabel   = match ($mType) {
                        'youtube', 'video_file' => 'Video PBJ',
                        'gallery'               => 'Galeri Foto',
                        default                 => 'Infografik',
                    };
                    $mTitle      = (string) ($m['title'] ?? 'Artikel Grafis PBJ');
                    $mRatio      = \App\Services\ContentMediaService::normalizeKnowledgeMediaRatio($m['aspect_ratio'] ?? '3:4');
                    $posterRatioCls = $mRatio === '9:16' ? 'hm-media-poster--9x16' : 'hm-media-poster--3x4';
                    $modalPayload = json_encode([
                        'id'             => (int) ($m['id'] ?? 0),
                        'title'          => $mTitle,
                        'caption'        => $m['caption'] ?? '',
                        'type'           => $mType,
                        'type_label'     => $typeLabel,
                        'aspect_ratio'   => $mRatio,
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
                    <div class="hm-graphic-slide">
                        <article class="hm-media-poster <?= $posterRatioCls ?>"
                                 role="button"
                                 tabindex="0"
                                 data-kr-media="<?= esc((string) $modalPayload, 'attr') ?>"
                                 data-slide-idx="0"
                                 onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();if(typeof openMediaModalFromEl==='function'){openMediaModalFromEl(this, Number(this.getAttribute('data-slide-idx')||0));}}"
                                 aria-label="Lihat full view <?= esc($mTitle) ?>">
                            <?php if (! empty($m['preview_url'])): ?>
                                <img src="<?= esc((string) $m['preview_url'], 'attr') ?>"
                                     alt="<?= esc($m['alt_text'] ?? $mTitle) ?>"
                                     class="hm-media-poster__img kr-card-slide-img"
                                     loading="lazy"
                                     onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                <div class="kr-gal-media--fallback" style="display: none;">
                                    <i class="fas <?= $isVideo ? 'fa-play-circle' : 'fa-images' ?>"></i>
                                    <span><?= esc($mTitle) ?></span>
                                </div>
                            <?php else: ?>
                                <div class="kr-gal-media--fallback">
                                    <i class="fas <?= $isVideo ? 'fa-play-circle' : 'fa-images' ?>"></i>
                                    <span><?= esc($mTitle) ?></span>
                                </div>
                            <?php endif; ?>

                            <span class="kr-media-type-badge <?= $isVideo ? 'is-video' : '' ?>">
                                <i class="fas <?= $isVideo ? 'fa-play' : ($mType === 'gallery' ? 'fa-images' : 'fa-image') ?>"></i>
                                <?= esc($typeLabel) ?>
                            </span>

                            <?php if ($slidesCount > 1): ?>
                                <span class="kr-media-slides-badge" title="<?= $slidesCount ?> Slide Gambar">
                                    <i class="fas fa-clone"></i> <span class="kr-card-slide-cur">1</span>/<?= $slidesCount ?>
                                </span>
                                <button type="button" class="kr-card-nav kr-card-nav--prev" onclick="event.stopPropagation();krStepCardSlide(this,-1);" aria-label="Slide Sebelumnya">
                                    <i class="fas fa-chevron-left"></i>
                                </button>
                                <button type="button" class="kr-card-nav kr-card-nav--next" onclick="event.stopPropagation();krStepCardSlide(this,1);" aria-label="Slide Berikutnya">
                                    <i class="fas fa-chevron-right"></i>
                                </button>
                            <?php else: ?>
                                <span class="kr-media-ratio-badge kr-media-ratio-badge--tr" title="Format ukuran <?= esc($mRatio) ?>"><?= esc($mRatio) ?></span>
                            <?php endif; ?>

                            <?php if ($isVideo): ?>
                                <span class="kr-media-play-badge" aria-hidden="true">
                                    <i class="fas fa-play" style="margin-left: 2px;"></i>
                                </span>
                            <?php endif; ?>

                            <div class="hm-media-poster__overlay">
                                <h3 class="hm-media-poster__title" title="<?= esc($mTitle) ?>"><?= esc($mTitle) ?></h3>
                                <div class="hm-media-poster__hint">
                                    <span><?= $isVideo ? 'Putar di Full View' : ($slidesCount > 1 ? 'Full View &middot; ' . $slidesCount . ' Slide' : 'Klik untuk Full View') ?></span>
                                    <span class="hm-media-poster__expand" aria-hidden="true">
                                        <i class="fas <?= $isVideo ? 'fa-play' : 'fa-expand-alt' ?>"></i>
                                    </span>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>

                <!-- Swipe Paling Ujung: Lihat Seluruh Artikel Grafis -->
                <div class="hm-graphic-slide">
                    <a href="<?= site_url('bunga-rampai/multimedia') ?>" class="hm-seeall-card hm-seeall-card--graphic">
                        <div class="hm-seeall-card__ico">
                            <iconify-icon icon="solar:gallery-wide-bold"></iconify-icon>
                        </div>
                        <span class="hm-seeall-card__count">
                            <iconify-icon icon="solar:layers-bold"></iconify-icon>
                            <?= number_format((int) ($stats['total_media'] ?? count($mediaItems))) ?> Media Visual
                        </span>
                        <h3 class="hm-seeall-card__title">Lihat Seluruh Artikel Grafis</h3>
                        <p class="hm-seeall-card__desc">Jelajahi koleksi infografik, dokumentasi kegiatan, dan multimedia Bunga Rampai PBJ.</p>
                        <span class="hm-seeall-card__cta">
                            <span>Buka Galeri</span>
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </span>
                    </a>
                </div>
            </div>

            <div class="hm-rail-pager d-none" id="graphicsRailPager" aria-label="Navigasi Halaman Artikel Grafis">
                <div class="hm-rail-dots" id="graphicsRailDots" role="tablist"></div>
                <span class="hm-rail-count" id="graphicsRailCount"></span>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- =========================================================
     8. AGENDA & EVENT PBJ TERBARU (MATCHES GALERI EVENT, 4 DESKTOP / MAX 10)
     ========================================================= -->
<section class="hm-sec hm-sec--alt" id="section-events">
    <div class="container">
        <div class="hm-sec-head">
            <div>
                <h2 class="hm-sec-title">Event, Webinar &amp; <span>Bimtek Mendatang</span></h2>
                <p class="hm-sec-desc">Geser kartu untuk menelusuri agenda peningkatan kapasitas pengadaan bersama narasumber ahli UKPBJ Provinsi Lampung.</p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <?php if (! empty($upcomingEvents)): ?>
                    <div class="hm-nav-btns me-1" aria-label="Navigasi Geser Event">
                        <button type="button" class="hm-nav-btn is-disabled" id="eventsSliderPrev" aria-label="Event Sebelumnya">
                            <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                        </button>
                        <button type="button" class="hm-nav-btn" id="eventsSliderNext" aria-label="Event Selanjutnya">
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </button>
                    </div>
                <?php endif; ?>
                <a href="<?= site_url('event') ?>" class="hm-head-action">
                    <span>Lihat Seluruh Event</span>
                    <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                </a>
            </div>
        </div>

        <?php if (empty($upcomingEvents)): ?>
            <div class="hm-stat-panel text-center py-4">
                <h3 class="hm-card-title">Belum Ada Agenda Event Publik</h3>
                <p class="hm-card-detail mb-3">Jadwal webinar, bimbingan teknis, dan pelatihan pengadaan akan segera diperbarui.</p>
                <a href="<?= site_url('event') ?>" class="hm-head-action">Buka Galeri Event</a>
            </div>
        <?php else: ?>
            <div class="hm-events-rail" id="eventsRail" role="region" aria-label="Daftar Event dan Agenda Terbaru">
                <?php foreach ($upcomingEvents as $evt):
                    $cap      = (int) ($evt['capacity'] ?? 0);
                    $reg      = (int) ($evt['registered'] ?? 0);
                    $rem      = $evt['remaining'] ?? null;
                    $quotaPct = ($cap > 0) ? min(100, (int) round(($reg / $cap) * 100)) : 0;
                    $regOpenTs = ! empty($evt['registration_open_at']) && $evt['registration_open_at'] !== '0000-00-00 00:00:00'
                        ? strtotime((string) $evt['registration_open_at']) : null;

                    if (! empty($evt['is_self_paced'])) {
                        $dotClass   = 'is-blue';
                        $cardTone   = 'evt-gal-card--info';
                        $statusWord = 'Mandiri Buka';
                    } elseif (! empty($evt['is_reg_open'])) {
                        if ($cap > 0 && $rem !== null && $rem <= 0) {
                            $dotClass   = ! empty($evt['waitlist_enabled']) ? 'is-amber' : 'is-slate';
                            $cardTone   = ! empty($evt['waitlist_enabled']) ? 'evt-gal-card--amber' : 'evt-gal-card--closed';
                            $statusWord = ! empty($evt['waitlist_enabled']) ? 'Waitlist' : 'Penuh';
                        } else {
                            $dotClass   = 'is-green';
                            $cardTone   = 'evt-gal-card--open';
                            $statusWord = ! empty($evt['is_past']) ? 'Susulan Buka' : 'Dibuka';
                        }
                    } elseif (($evt['status'] ?? '') === 'coming_soon' || ($regOpenTs !== null && $regOpenTs > time())) {
                        $dotClass   = 'is-amber';
                        $cardTone   = 'evt-gal-card--amber';
                        $statusWord = 'Segera';
                    } elseif (empty($evt['is_past']) && ! empty($evt['registration_close_at']) && strtotime((string) $evt['registration_close_at']) < time()) {
                        $dotClass   = 'is-slate';
                        $cardTone   = 'evt-gal-card--closed';
                        $statusWord = 'Daftar Tutup';
                    } else {
                        $dotClass   = 'is-slate';
                        $cardTone   = 'evt-gal-card--closed';
                        $statusWord = ! empty($evt['is_past']) ? 'Selesai' : 'Daftar Tutup';
                    }

                    if (! empty($evt['is_self_paced'])) {
                        $quotaLabel = 'Belajar Mandiri';
                    } elseif (! empty($evt['is_reg_open'])) {
                        if (! empty($evt['is_unlimited'])) {
                            $quotaLabel = 'Kuota Terbuka';
                        } elseif ($rem !== null && $rem > 0) {
                            $quotaLabel = 'Sisa ' . number_format((int) $rem) . ' Kursi';
                        } else {
                            $quotaLabel = ! empty($evt['waitlist_enabled']) ? 'Waitlist' : 'Kuota Penuh';
                        }
                    } elseif (! empty($evt['is_past'])) {
                        $quotaLabel = number_format($reg) . ' Peserta';
                    } else {
                        $quotaLabel = 'Terjadwal';
                    }

                    $eventUrl  = site_url('event/' . esc($evt['slug'] ?? ''));
                    $typeLabel = (string) ($evt['type_label'] ?? ucfirst((string) ($evt['type'] ?? 'Webinar')));
                    $startDay  = (string) ($evt['start_day'] ?? date('d'));
                    $startMon  = (string) ($evt['start_month'] ?? date('M'));
                    $startDate = (string) ($evt['start_date'] ?? '');
                    $timeShort = substr((string) ($evt['time_range'] ?? '09:00'), 0, 5);
                    $modeRaw   = strtolower((string) ($evt['mode'] ?? 'online'));
                    $modeText  = ucfirst($modeRaw);
                    $locText   = (string) ($evt['location'] ?? 'Daring / Platform Online');
                    $rawLocHm  = trim((string) ($evt['location_raw'] ?? ''));
                    if ($modeRaw === 'online') {
                        if ($rawLocHm !== '') {
                            $factLocText = (stripos($rawLocHm, 'daring') === 0 || stripos($rawLocHm, 'online') === 0)
                                ? $rawLocHm
                                : 'Online · ' . $rawLocHm;
                        } else {
                            $factLocText = 'Online · ' . ($evt['platform_label'] ?? 'Platform Online');
                        }
                    } else {
                        $factLocText = $modeText . ' · ' . $locText;
                    }
                ?>
                    <div class="hm-event-slide">
                        <article class="evt-gal-card evt-gal-card--compact <?= esc($cardTone) ?> hm-card-clickable" data-card-href="<?= esc($eventUrl, 'attr') ?>">
                            <a href="<?= esc($eventUrl, 'attr') ?>" class="evt-gal-card__media">
                                <?php if (! empty($evt['cover_url'])): ?>
                                    <img src="<?= esc($evt['cover_url']) ?>"
                                         alt="<?= esc($evt['title']) ?>"
                                         loading="lazy"
                                         onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                    <div class="evt-card-placeholder evt-card-placeholder--compact evt-card-placeholder--modern" style="display: none;">
                                        <div class="evt-card-placeholder__orb evt-card-placeholder__orb--a"></div>
                                        <div class="evt-card-placeholder__orb evt-card-placeholder__orb--b"></div>
                                        <div class="evt-gal-date" aria-hidden="true">
                                            <span class="day"><?= esc($startDay) ?></span>
                                            <span class="mon"><?= esc($startMon) ?></span>
                                        </div>
                                        <div class="evt-card-placeholder__icon"><i class="far fa-calendar-check"></i></div>
                                        <strong class="evt-card-placeholder__brand"><?= esc($typeLabel) ?></strong>
                                        <small class="evt-card-placeholder__sub">BegawiPengadaan</small>
                                    </div>
                                <?php else: ?>
                                    <div class="evt-card-placeholder evt-card-placeholder--compact evt-card-placeholder--modern">
                                        <div class="evt-card-placeholder__orb evt-card-placeholder__orb--a"></div>
                                        <div class="evt-card-placeholder__orb evt-card-placeholder__orb--b"></div>
                                        <div class="evt-gal-date" aria-hidden="true">
                                            <span class="day"><?= esc($startDay) ?></span>
                                            <span class="mon"><?= esc($startMon) ?></span>
                                        </div>
                                        <div class="evt-card-placeholder__icon"><i class="far fa-calendar-check"></i></div>
                                        <strong class="evt-card-placeholder__brand"><?= esc($typeLabel) ?></strong>
                                        <small class="evt-card-placeholder__sub">BegawiPengadaan</small>
                                    </div>
                                <?php endif; ?>
                            </a>

                            <div class="evt-gal-card__body">
                                <div class="evt-gal-card__meta">
                                    <span class="evt-status-inline min-w-0">
                                        <span class="evt-dot <?= esc($dotClass) ?>"></span>
                                        <span class="st-text"><?= esc($statusWord) ?></span>
                                        <span class="sep">&middot;</span>
                                        <span class="type-text text-truncate"><?= esc($typeLabel) ?></span>
                                    </span>
                                    <div class="d-inline-flex align-items-center gap-1 flex-shrink-0">
                                        <?php if (($evt['event_category'] ?? 'event') === 'rapat'): ?>
                                            <?php if (($evt['meeting_access_type'] ?? 'open') === 'closed'): ?>
                                                <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-2 py-0" style="font-size:10px;" title="Rapat Tertutup — Butuh Kode Rapat / QR Rapat">
                                                    <i class="fas fa-lock me-1"></i>Butuh Kode
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-0" style="font-size:10px;" title="Rapat Kedinasan Terbuka">
                                                    <i class="fas fa-handshake me-1"></i>Rapat
                                                </span>
                                            <?php endif; ?>
                                        <?php elseif (! empty($evt['certificate_enabled'])): ?>
                                            <span class="evt-gal-card__cert" title="E-Sertifikat Digital Resmi">
                                                <i class="fas fa-certificate"></i>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <h3 class="evt-gal-card__title" title="<?= esc($evt['title']) ?>">
                                    <a href="<?= esc($eventUrl, 'attr') ?>"><?= esc($evt['title']) ?></a>
                                </h3>

                                <div class="evt-gal-card__facts">
                                    <div class="evt-gal-card__fact">
                                        <i class="far fa-clock text-primary"></i>
                                        <span class="text-truncate"><?= esc($startDate) ?> &middot; <?= esc($timeShort) ?> WIB</span>
                                    </div>
                                    <div class="evt-gal-card__fact" title="<?= esc($locText) ?>">
                                        <i class="fas fa-map-marker-alt text-danger"></i>
                                        <span class="text-truncate"><?= esc($factLocText) ?></span>
                                    </div>
                                </div>

                                <?php if (empty($evt['is_unlimited']) && $cap > 0 && (empty($evt['is_past']) || ! empty($evt['is_reg_open']))): ?>
                                    <div class="evt-gal-microbar" aria-hidden="true">
                                        <div class="evt-gal-microbar__fill <?= $quotaPct >= 90 ? 'is-full' : '' ?>" style="width: <?= $quotaPct ?>%;"></div>
                                    </div>
                                <?php endif; ?>

                                <div class="evt-gal-card__footer">
                                    <span class="evt-gal-card__quota"><?= esc($quotaLabel) ?></span>
                                    <div class="d-inline-flex align-items-center gap-1">
                                        <?= view('landing/components/bookmark_button', [
                                            'type'     => 'event',
                                            'id'       => (int) ($evt['id'] ?? 0),
                                            'title'    => $evt['title'] ?? null,
                                            'size'     => 'sm',
                                            'iconOnly' => true,
                                        ]) ?>
                                        <a href="<?= esc($eventUrl, 'attr') ?>" class="evt-gal-cta <?= ! empty($evt['is_reg_open']) ? 'is-primary' : '' ?>">
                                            <span><?= ! empty($evt['is_reg_open']) ? 'Daftar' : 'Detail' ?></span>
                                            <i class="fas fa-arrow-right"></i>
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>

                <!-- Swipe Paling Ujung: Kartu Lihat Seluruh Event -->
                <div class="hm-event-slide">
                    <a href="<?= site_url('event') ?>" class="hm-seeall-card hm-seeall-card--event">
                        <div class="hm-seeall-card__ico">
                            <iconify-icon icon="solar:calendar-date-bold"></iconify-icon>
                        </div>
                        <span class="hm-seeall-card__count">
                            <iconify-icon icon="solar:layers-bold"></iconify-icon>
                            <?= number_format((int) ($stats['total_events'] ?? count($upcomingEvents))) ?> Event Terdata
                        </span>
                        <h3 class="hm-seeall-card__title">Lihat Seluruh Event</h3>
                        <p class="hm-seeall-card__desc">Jelajahi galeri lengkap webinar, bimtek, workshop, serta kalender kegiatan PBJ Lampung.</p>
                        <span class="hm-seeall-card__cta">
                            <span>Buka Galeri</span>
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </span>
                    </a>
                </div>
            </div>

            <div class="hm-rail-pager d-none" id="eventsRailPager" aria-label="Navigasi Halaman Event">
                <div class="hm-rail-dots" id="eventsRailDots" role="tablist"></div>
                <span class="hm-rail-count" id="eventsRailCount"></span>
            </div>
        <?php endif; ?>
    </div>
</section>

<!-- =========================================================
     9. STATISTIK PENGUNJUNG & PEMANFAATAN PORTAL
     ========================================================= -->
<section class="hm-sec" id="visitor-stats">
    <?php
    $homeTotal        = (int) ($visitorStats['home']['total'] ?? 0);
    $homeToday        = (int) ($visitorStats['home']['today'] ?? 0);
    $homeWeek         = (int) ($visitorStats['home']['this_week'] ?? 0);
    $homeMonth        = (int) ($visitorStats['home']['this_month'] ?? 0);
    $homeYear         = (int) ($visitorStats['home']['this_year'] ?? 0);
    $totalFeatureHits = (int) ($visitorStats['total_feature_hits'] ?? 0);
    $combinedTotal    = $homeTotal + $totalFeatureHits;
    $featuresList     = (array) ($visitorStats['features'] ?? []);
    $trend7d          = (array) ($visitorStats['trend_7d'] ?? []);
    $dailyAvg7d       = (int) ($visitorStats['daily_avg_7d'] ?? 0);
    $sum7dTotal       = 0;
    foreach ($trend7d as $tPt) {
        $sum7dTotal += (int) ($tPt['total_hits'] ?? 0);
    }

    $featuresTodaySum = 0;
    $featuresMonthSum = 0;
    $topFeatureKey    = null;
    $topFeatureHits   = -1;
    foreach ($featuresList as $fKey => $fRow) {
        $fHits = (int) ($fRow['hits_total'] ?? 0);
        $featuresTodaySum += (int) ($fRow['hits_today'] ?? 0);
        $featuresMonthSum += (int) ($fRow['hits_month'] ?? 0);
        if ($fHits > $topFeatureHits && $fHits > 0) {
            $topFeatureHits = $fHits;
            $topFeatureKey  = $fKey;
        }
    }
    $todayCombined = $homeToday + $featuresTodaySum;
    ?>
    <div class="container">
        <div class="hm-sec-head">
            <div>
                <h2 class="hm-sec-title">Statistik Trafik &amp; <span>Kunjungan Portal</span></h2>
                <p class="hm-sec-desc">Pantauan berkala akses dan pemanfaatan sistem pengadaan terpadu Provinsi Lampung secara terbuka.</p>
            </div>
            <div class="hm-vis-head-badges">
                <span class="hm-vis-live-pill">
                    <span class="hm-vis-live-dot" aria-hidden="true"></span>
                    <span>Live &middot; +<?= number_format($todayCombined) ?> Hari Ini</span>
                </span>
                <span class="hm-vis-eco-pill">
                    <iconify-icon icon="solar:chart-square-bold" class="text-primary"></iconify-icon>
                    <span>Total Ekosistem: <?= number_format($combinedTotal) ?></span>
                </span>
            </div>
        </div>

        <div class="row g-2 g-md-3 align-items-stretch">
            <div class="col-12 col-lg-5">
                <div class="hm-vis-panel">
                    <div class="hm-vis-panel__head">
                        <div class="hm-vis-head-left">
                            <span class="hm-vis-head-ico" aria-hidden="true">
                                <iconify-icon icon="solar:graph-up-bold"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <h3 class="hm-card-title mb-0 text-truncate">Trafik Kunjungan Beranda</h3>
                                <div class="hm-card-sub">Akumulasi &amp; Tren 7 Hari Portal</div>
                            </div>
                        </div>
                        <span class="hm-vis-live-pill py-1 px-2">
                            <span class="hm-vis-live-dot" aria-hidden="true"></span>
                            <span>Aktif</span>
                        </span>
                    </div>

                    <div class="hm-vis-hero">
                        <div class="hm-vis-hero__top">
                            <div>
                                <div class="hm-vis-hero__eyebrow">Total Pembukaan Beranda</div>
                                <div class="hm-vis-hero__val">
                                    <span><?= number_format($homeTotal) ?></span>
                                    <span class="hm-vis-hero__unit">kunjungan</span>
                                </div>
                            </div>
                            <div class="hm-vis-hero__deltas">
                                <span class="hm-vis-delta-chip">
                                    <iconify-icon icon="solar:arrow-right-up-linear"></iconify-icon>
                                    <span>+<?= number_format($homeToday) ?> hari ini</span>
                                </span>
                                <?php if ($dailyAvg7d > 0): ?>
                                    <span class="hm-vis-avg-chip">Rata-rata <?= number_format($dailyAvg7d) ?> akses/hr</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <?php if (! empty($trend7d)): ?>
                            <div class="hm-vis-spark" aria-label="Grafik tren kunjungan portal 7 hari terakhir">
                                <div class="hm-vis-spark__head">
                                    <span>Tren Aktivitas 7 Hari Terakhir</span>
                                    <span><?= number_format($sum7dTotal) ?> total akses</span>
                                </div>
                                <div class="hm-vis-spark__bars">
                                    <?php foreach ($trend7d as $pt):
                                        $isTodayBar = ! empty($pt['is_today']);
                                        $barTitle   = sprintf(
                                            '%s (%s): %s beranda · %s total modul & portal',
                                            (string) ($pt['label'] ?? ''),
                                            (string) ($pt['full_date'] ?? ''),
                                            number_format((int) ($pt['home_hits'] ?? 0)),
                                            number_format((int) ($pt['total_hits'] ?? 0))
                                        );
                                    ?>
                                        <div class="hm-vis-spark__col <?= $isTodayBar ? 'is-today' : '' ?>" title="<?= esc($barTitle, 'attr') ?>">
                                            <div class="hm-vis-spark__track">
                                                <div class="hm-vis-spark__bar" style="height: <?= (int) ($pt['bar_pct'] ?? 14) ?>%;"></div>
                                            </div>
                                            <span class="hm-vis-spark__day"><?= esc($pt['label'] ?? '') ?></span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="hm-vis-kpi-grid">
                        <div class="hm-vis-kpi" style="--vis-kpi-accent: #10b981;">
                            <div class="hm-vis-kpi__lbl">Hari Ini</div>
                            <div class="hm-vis-kpi__val"><?= number_format($homeToday) ?></div>
                        </div>
                        <div class="hm-vis-kpi" style="--vis-kpi-accent: #0284c7;">
                            <div class="hm-vis-kpi__lbl">Minggu Ini</div>
                            <div class="hm-vis-kpi__val"><?= number_format($homeWeek) ?></div>
                        </div>
                        <div class="hm-vis-kpi" style="--vis-kpi-accent: #0c5aa6;">
                            <div class="hm-vis-kpi__lbl">Bulan (<?= esc($bulanIndo[(int) date('n')] ?? date('M')) ?>)</div>
                            <div class="hm-vis-kpi__val"><?= number_format($homeMonth) ?></div>
                        </div>
                        <div class="hm-vis-kpi" style="--vis-kpi-accent: #f59e0b;">
                            <div class="hm-vis-kpi__lbl">Tahun <?= date('Y') ?></div>
                            <div class="hm-vis-kpi__val"><?= number_format($homeYear) ?></div>
                        </div>
                    </div>

                    <div class="hm-vis-note">
                        <span class="d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:shield-check-bold" class="text-success flex-shrink-0"></iconify-icon>
                            <span>Validasi unik per IP Client/hari</span>
                        </span>
                        <span class="fw-semibold text-dark"><?= date('d') . ' ' . ($bulanIndo[(int) date('n')] ?? date('M')) . ' ' . date('Y') ?></span>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div class="hm-vis-panel">
                    <div class="hm-vis-panel__head">
                        <div class="hm-vis-head-left">
                            <span class="hm-vis-head-ico hm-vis-head-ico--emerald" aria-hidden="true">
                                <iconify-icon icon="solar:layers-minimalistic-bold"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <h3 class="hm-card-title mb-0 text-truncate">Distribusi Akses Layanan Portal</h3>
                                <div class="hm-card-sub">Pemanfaatan 5 Modul Utama Pengadaan</div>
                            </div>
                        </div>
                        <span class="hm-vis-eco-pill">
                            <span><?= number_format($totalFeatureHits) ?> Akses</span>
                        </span>
                    </div>

                    <div class="hm-vis-feat-list">
                        <?php if (! empty($featuresList)): ?>
                            <?php foreach ($featuresList as $fKey => $fData):
                                $hitsToday = (int) ($fData['hits_today'] ?? 0);
                                $hitsMonth = (int) ($fData['hits_month'] ?? 0);
                                $hitsTotal = (int) ($fData['hits_total'] ?? 0);
                                $pctVal    = (float) ($fData['percentage'] ?? 0);
                                $isTop     = ($topFeatureKey !== null && $fKey === $topFeatureKey);
                            ?>
                                <a href="<?= esc($fData['url']) ?>" class="hm-vis-feat">
                                    <div class="hm-vis-feat__row">
                                        <div class="hm-vis-feat__left">
                                            <span class="hm-vis-feat__ico" style="background: <?= esc($fData['bg']) ?>; color: <?= esc($fData['color']) ?>;">
                                                <iconify-icon icon="<?= esc($fData['icon']) ?>"></iconify-icon>
                                            </span>
                                            <div class="min-w-0">
                                                <div class="hm-vis-feat__name">
                                                    <span class="text-truncate"><?= esc($fData['label']) ?></span>
                                                    <?php if ($isTop): ?>
                                                        <span class="hm-vis-feat__toptag">
                                                            <iconify-icon icon="solar:star-bold"></iconify-icon>
                                                            Teraktif
                                                        </span>
                                                    <?php endif; ?>
                                                </div>
                                                <div class="hm-vis-feat__desc"><?= esc($fData['description']) ?></div>
                                            </div>
                                        </div>
                                        <div class="hm-vis-feat__right">
                                            <div class="hm-vis-feat__total"><?= number_format($hitsTotal) ?></div>
                                            <div class="hm-vis-feat__sub">
                                                <span class="hm-vis-feat__today <?= $hitsToday > 0 ? 'is-up' : '' ?>">
                                                    <?= $hitsToday > 0 ? '+' . number_format($hitsToday) . ' hr ini' : '0 hr ini' ?>
                                                </span>
                                                <span>&middot;</span>
                                                <span><?= number_format($hitsMonth) ?>/bln</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="hm-vis-feat__barwrap">
                                        <div class="hm-vis-feat__track" aria-hidden="true">
                                            <span class="hm-vis-feat__fill" style="width: <?= max(2, min(100, $pctVal)) ?>%; background: <?= esc($fData['color']) ?>;"></span>
                                        </div>
                                        <span class="hm-vis-feat__pct"><?= number_format($pctVal, 1) ?>%</span>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <div class="hm-vis-summary">
                        <div class="hm-vis-summary__pills">
                            <span class="hm-vis-mini-pill">
                                <iconify-icon icon="solar:bolt-bold" class="text-success"></iconify-icon>
                                <span>Hari Ini: +<?= number_format($featuresTodaySum) ?></span>
                            </span>
                            <span class="hm-vis-mini-pill">
                                <iconify-icon icon="solar:calendar-mark-bold" class="text-primary"></iconify-icon>
                                <span>Bulan Ini: <?= number_format($featuresMonthSum) ?></span>
                            </span>
                        </div>
                        <span class="hm-card-detail d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:info-circle-bold" class="text-primary flex-shrink-0"></iconify-icon>
                            <span>Klik baris modul untuk mengakses langsung</span>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================
     10. TESTIMONI PENGGUNA (TESTIMONIAL SPOTLIGHT)
     ========================================================= -->
<?php if (!empty($testimonials)): ?>
    <section class="hm-sec hm-sec--alt section-testimonies" id="section-testimonies">
        <div class="container">
            <div class="hm-sec-head">
                <div>
                    <h2 class="hm-sec-title">Testimoni &amp; <span>Pengalaman Pengguna</span></h2>
                    <p class="hm-sec-desc">Ulasan langsung dari PPK, Pokja Pemilihan, Auditor APIP, serta Penyedia Barang/Jasa di Provinsi Lampung.</p>
                </div>
                <div class="hm-nav-btns" aria-label="Navigasi Geser Testimoni">
                    <button type="button" class="hm-nav-btn is-disabled" id="testimonySliderPrev" aria-label="Testimoni Sebelumnya">
                        <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    </button>
                    <button type="button" class="hm-nav-btn" id="testimonySliderNext" aria-label="Testimoni Selanjutnya">
                        <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                    </button>
                </div>
            </div>

            <div class="hm-testi-rail" id="testiRail" role="region" aria-label="Daftar Testimoni Pengguna">
                <?php foreach ($testimonials as $tIdx => $t):
                    $tId     = 't' . ($tIdx + 1);
                    $rawAv   = trim((string) ($t['avatar_url'] ?? ''));
                    $avatar  = $rawAv !== ''
                        ? (str_starts_with($rawAv, 'http') ? $rawAv : base_url($rawAv))
                        : base_url('assets/main/images/users/user1.png');
                    $rating  = ! empty($t['rating']) ? (float) $t['rating'] : 5.0;
                    $tName   = (string) ($t['name'] ?? 'Pengguna Begawi');
                    $tRole   = trim((string) ($t['role_title'] ?? $t['role'] ?? ''));
                    $tOrg    = trim((string) ($t['organization'] ?? ''));
                    $tSub    = $tRole !== '' ? $tRole : $tOrg;
                    $tImpact = trim((string) ($t['impact_statement'] ?? $t['impact_metric'] ?? ''));
                ?>
                    <div class="hm-testi-slide">
                        <article class="hm-chat-card"
                                 role="button"
                                 tabindex="0"
                                 data-testi-id="<?= esc($tId, 'attr') ?>"
                                 onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();if(typeof openTestimonyModal==='function'){openTestimonyModal('<?= esc($tId, 'attr') ?>');}}"
                                 title="Klik untuk buka detail percakapan"
                                 aria-label="Testimoni dari <?= esc($tName) ?>">
                            <div class="hm-chat-card__head">
                                <div class="hm-chat-user">
                                    <div class="hm-chat-avatar-wrap">
                                        <img src="<?= esc($avatar, 'attr') ?>"
                                             alt="<?= esc($tName) ?>"
                                             class="hm-chat-avatar"
                                             loading="lazy"
                                             onerror="this.src='<?= base_url('assets/main/images/users/user1.png') ?>'">
                                        <span class="hm-chat-online" aria-hidden="true"></span>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="hm-chat-user__name">
                                            <span class="text-truncate"><?= esc($tName) ?></span>
                                            <iconify-icon icon="solar:verified-check-bold" class="text-primary flex-shrink-0" style="font-size: 14px;" title="Pengguna Terverifikasi"></iconify-icon>
                                        </div>
                                        <div class="hm-chat-user__role"><?= esc($tSub !== '' ? $tSub : 'Pengguna Portal PBJ') ?></div>
                                    </div>
                                </div>
                                <div class="hm-chat-stars" title="Rating <?= number_format($rating, 1) ?> dari 5">
                                    <iconify-icon icon="solar:star-bold"></iconify-icon>
                                    <span><?= number_format($rating, 1) ?></span>
                                </div>
                            </div>

                            <div class="hm-chat-thread">
                                <div class="hm-chat-thread__stamp">Ulasan Pengguna Terverifikasi</div>

                                <div class="hm-chat-bubble hm-chat-bubble--in">
                                    <p class="hm-chat-bubble__text">&ldquo;<?= esc($t['quote'] ?? '') ?>&rdquo;</p>
                                    <?php if ($tImpact !== ''): ?>
                                        <div class="hm-chat-metric">
                                            <iconify-icon icon="solar:graph-up-bold"></iconify-icon>
                                            <span class="text-truncate"><?= esc($tImpact) ?></span>
                                        </div>
                                    <?php endif; ?>
                                    <div class="hm-chat-receipt">
                                        <span>Pengalaman Layanan</span>
                                        <span class="hm-chat-receipt__read">
                                            <span>Terbaca</span>
                                            <iconify-icon icon="solar:check-read-bold" style="font-size: 13px;"></iconify-icon>
                                        </span>
                                    </div>
                                </div>

                                <div class="hm-chat-bubble hm-chat-bubble--out">
                                    <div class="hm-chat-bubble--out__who">
                                        <iconify-icon icon="solar:shield-check-bold"></iconify-icon>
                                        <span>Tim UKPBJ Prov. Lampung</span>
                                    </div>
                                    <p class="hm-chat-bubble--out__msg">Terima kasih atas kepercayaannya dalam pengadaan transparan &amp; akuntabel.</p>
                                </div>
                            </div>

                            <div class="hm-chat-card__foot">
                                <span class="hm-chat-card__org"><?= esc($tOrg !== '' ? $tOrg : 'Ekosistem PBJ Lampung') ?></span>
                                <span class="hm-chat-card__cta">
                                    <span>Buka Detail</span>
                                    <iconify-icon icon="solar:chat-round-line-bold"></iconify-icon>
                                </span>
                            </div>
                        </article>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="hm-rail-pager d-none" id="testiRailPager" aria-label="Navigasi Halaman Testimoni">
                <div class="hm-rail-dots" id="testiRailDots" role="tablist"></div>
                <span class="hm-rail-count" id="testiRailCount"></span>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- =========================================================
     11. TIM INOVATOR & PENGEMBANG (TEAM SPOTLIGHT)
     ========================================================= -->
<?php if (!empty($teamMembers)): ?>
    <section class="hm-sec team-one section-team" id="section-team">
        <div class="container">
            <div class="hm-sec-head">
                <div>
                    <h2 class="hm-sec-title">Tim Inovator <span>BegawiPengadaan</span></h2>
                    <p class="hm-sec-desc">Sinergi pimpinan daerah, birokrasi profesional, perekayasa perangkat lunak, dan fasilitator ahli PBJ.</p>
                </div>
                <?php if (count($teamMembers) > 1): ?>
                    <div class="hm-nav-btns">
                        <button type="button" class="hm-nav-btn" id="teamSliderPrev" aria-label="Slide Tim Sebelumnya">
                            <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                        </button>
                        <button type="button" class="hm-nav-btn" id="teamSliderNext" aria-label="Slide Tim Selanjutnya">
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </button>
                    </div>
                <?php endif; ?>
            </div>

            <?php
            $renderTeamPoster = static function (array $member, string $tmId): void {
                $rawPhoto = trim((string) ($member['photo_url'] ?? ''));
                $photo    = $rawPhoto !== ''
                    ? (str_starts_with($rawPhoto, 'http') ? $rawPhoto : base_url($rawPhoto))
                    : base_url('assets/main/images/users/user1.png');
                $mName    = (string) ($member['name'] ?? '');
                $mRole    = (string) ($member['role_title'] ?? $member['role'] ?? '');
            ?>
                <article class="hm-team-poster"
                         role="button"
                         tabindex="0"
                         data-tm-id="<?= esc($tmId, 'attr') ?>"
                         title="Klik untuk profil lengkap"
                         aria-label="Profil <?= esc($mName) ?> — <?= esc($mRole) ?>">
                    <img src="<?= esc($photo, 'attr') ?>"
                         alt="<?= esc($mName) ?>"
                         class="hm-team-poster__img"
                         loading="lazy"
                         onerror="this.src='<?= base_url('assets/main/images/users/user1.png') ?>'">
                    <div class="hm-team-poster__overlay">
                        <h4 class="hm-team-poster__name"><?= esc($mName) ?></h4>
                        <div class="hm-team-poster__role"><?= esc($mRole) ?></div>
                    </div>
                </article>
            <?php };

            $pinMember   = $teamMembers[0];
            $restMembers = array_slice($teamMembers, 1);
            $baseSet     = [];
            if (! empty($restMembers)) {
                $unitReps = count($restMembers) < 4 ? (int) ceil(4 / count($restMembers)) : 1;
                for ($r = 0; $r < $unitReps; $r++) {
                    foreach ($restMembers as $rIdx => $rm) {
                        $baseSet[] = [
                            'member' => $rm,
                            'tmId'   => 'tm' . ($rIdx + 2),
                        ];
                    }
                }
            }
            ?>

            <div class="hm-team-shell">
                <div class="hm-team-stage" id="teamStage">
                    <div class="hm-team-pin" id="teamPinnedSlot">
                        <?php $renderTeamPoster($pinMember, 'tm1'); ?>
                    </div>

                    <?php if (! empty($baseSet)): ?>
                        <div class="hm-team-viewport" id="teamViewport" role="region" aria-label="Slider Tim Inovator Lainnya">
                            <div class="hm-team-track" id="teamTrack" data-base-count="<?= count($baseSet) ?>">
                                <?php for ($copy = 0; $copy < 3; $copy++): ?>
                                    <?php foreach ($baseSet as $bItem): ?>
                                        <div class="hm-team-slide">
                                            <?php $renderTeamPoster($bItem['member'], $bItem['tmId']); ?>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endfor; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
<?php endif; ?>

<!-- Modal Detail Testimoni & Profil Tim Interaktif (Rich Pop-up Chat) -->
<div class="modal fade hm-chat-modal" id="testimonyDetailModal" tabindex="-1" aria-labelledby="testimonyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content lp-cmodal__content">
            <div class="lp-cmodal__bar lp-cmodal__bar--primary"></div>
            <div class="modal-header hm-chat-modal__header">
                <span id="testimonyModalLabel" class="visually-hidden">Detail Profil &amp; Testimoni</span>
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <div class="hm-chat-avatar-wrap">
                        <img src="" id="modalAvatarImg" class="hm-chat-avatar" alt="Foto Profil" style="width: 46px; height: 46px; display: none; border-color: rgba(255,255,255,0.4);" onerror="this.style.display='none'; var fb=document.getElementById('modalAvatar'); if(fb) fb.style.display='flex';">
                        <div class="testimony-avatar" id="modalAvatar" style="width: 46px; height: 46px; font-size: 16px; background: #fbbf24; color: #052244; display: none; align-items: center; justify-content: center; border-radius: 50%; font-weight: 800;">AZ</div>
                        <span class="hm-chat-online" style="border-color: #082f5c;" aria-hidden="true"></span>
                    </div>
                    <div class="min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <h5 class="fw-bold text-white mb-0 text-truncate" style="font-size: 15.5px;" id="modalAuthorName">Nama Pengguna</h5>
                            <span class="text-2xs fw-bold text-warning" id="modalVerifiedBadge"><iconify-icon icon="solar:verified-check-bold"></iconify-icon> Terverifikasi</span>
                        </div>
                        <div class="text-xs text-white-50 text-truncate" id="modalAuthorOrg">Instansi / Organisasi</div>
                        <div class="text-2xs fw-semibold text-warning mt-1" id="modalRoleBadge">Peran</div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white flex-shrink-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body hm-chat-modal__thread">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="hm-chat-thread__stamp mb-0">Percakapan &amp; Ulasan Resmi</span>
                    <div class="testimony-stars text-warning d-inline-flex align-items-center gap-1" id="modalStarsRow">
                        <iconify-icon icon="solar:star-bold"></iconify-icon>
                        <iconify-icon icon="solar:star-bold"></iconify-icon>
                        <iconify-icon icon="solar:star-bold"></iconify-icon>
                        <iconify-icon icon="solar:star-bold"></iconify-icon>
                        <iconify-icon icon="solar:star-bold"></iconify-icon>
                    </div>
                </div>

                <div class="hm-chat-bubble hm-chat-bubble--in" style="max-width: 100%;">
                    <p class="hm-chat-bubble__text mb-2" id="modalQuoteText">Kutipan ulasan...</p>
                    <div class="hm-chat-metric mb-2" id="modalImpactBox">
                        <iconify-icon icon="solar:graph-up-bold"></iconify-icon>
                        <div class="min-w-0">
                            <div class="text-2xs text-uppercase" id="modalImpactLabel">Dampak Nyata Terukur:</div>
                            <div class="text-xs fw-bold text-dark" id="modalImpactText">Dampak terukur</div>
                        </div>
                    </div>
                    <div class="hm-chat-receipt">
                        <span>Portal BegawiPengadaan Lampung</span>
                        <span class="hm-chat-receipt__read">
                            <span>Terverifikasi</span>
                            <iconify-icon icon="solar:check-read-bold" style="font-size: 13px;"></iconify-icon>
                        </span>
                    </div>
                </div>

                <div class="hm-chat-bubble hm-chat-bubble--out" id="modalReplyBubble">
                    <div class="hm-chat-bubble--out__who">
                        <iconify-icon icon="solar:shield-check-bold"></iconify-icon>
                        <span>Tim UKPBJ Provinsi Lampung</span>
                    </div>
                    <p class="hm-chat-bubble--out__msg">Terima kasih atas partisipasi dan kepercayaannya. Masukan Anda menjadi bagian dari peningkatan mutu layanan pengadaan daerah.</p>
                </div>
            </div>

            <div class="modal-footer border-top bg-white py-2 px-3">
                <button type="button" class="btn btn-secondary radius-8 px-3 text-xs" data-bs-dismiss="modal">Tutup</button>
                <a href="<?= site_url('arena-belajar') ?>" id="modalPrimaryAction" class="btn btn-primary radius-8 px-3 text-xs d-inline-flex align-items-center gap-2">
                    <span id="modalPrimaryActionText">Eksplorasi Modul</span>
                    <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                </a>
            </div>
        </div>
    </div>
</div>

<!-- =========================================================
     12. PEMERINTAH PROVINSI LAMPUNG & PORTAL MITRA EKOSISTEM
     ========================================================= -->
<section class="hm-sec hm-sec--alt" id="section-ecosystem">
    <?php
    $defaultPortals = [
        [
            'name'         => 'LPSE Provinsi Lampung',
            'description'  => 'Sistem Pengadaan Secara Elektronik (SPSE)',
            'url'          => 'https://lpse.lampungprov.go.id',
            'icon'         => 'solar:server-square-bold',
            'category'     => 'daerah',
            'accent_color' => '#0284c7',
            'bg_color'     => '#eff6ff',
        ],
        [
            'name'         => 'SiRUP LKPP',
            'description'  => 'Sistem Informasi Rencana Umum Pengadaan',
            'url'          => 'https://sirup.lkpp.go.id',
            'icon'         => 'solar:document-add-bold',
            'category'     => 'nasional',
            'accent_color' => '#10b981',
            'bg_color'     => '#ecfdf5',
        ],
        [
            'name'         => 'Katalog Elektronik (E-Katalog LKPP)',
            'description'  => 'Belanja pengadaan daring komoditas nasional & lokal',
            'url'          => 'https://e-katalog.lkpp.go.id',
            'icon'         => 'solar:cart-large-4-bold',
            'category'     => 'nasional',
            'accent_color' => '#f59e0b',
            'bg_color'     => '#fffbeb',
        ],
    ];
    $portalList = ! empty($externalPortals) ? $externalPortals : $defaultPortals;
    ?>
    <div class="container">
        <div class="row g-3 align-items-stretch">
            <div class="col-12 col-lg-6">
                <div class="hm-eco-card">
                    <div class="hm-eco-eyebrow">Pemerintah Provinsi Lampung</div>

                    <div class="hm-eco-org-head">
                        <span class="hm-eco-org-emblem" aria-hidden="true">
                            <iconify-icon icon="solar:shield-star-bold"></iconify-icon>
                        </span>
                        <h2 class="hm-eco-org-title"><?= esc(setting('organization.agency_name', 'Biro Pengadaan Barang & Jasa Sekretariat Daerah Provinsi Lampung')) ?></h2>
                    </div>

                    <p class="hm-eco-org-desc">
                        <?= esc(setting('organization.description', 'Sebagai Unit Kerja Pengadaan Barang/Jasa (UKPBJ) Pemerintah Provinsi Lampung, kami berkomitmen mewujudkan pengadaan yang kredibel, transparan, akuntabel, dan bebas gratifikasi berlandaskan budaya kerja PATIK (Profesional, Akuntabel, Transparan, Integritas, Kredibel).')) ?>
                    </p>

                    <div class="hm-eco-subgrid">
                        <div class="hm-eco-subbox hm-eco-subbox--wide">
                            <span class="hm-eco-subbox__ico" style="background: #eff6ff; color: #0c5aa6;">
                                <iconify-icon icon="solar:shield-check-bold"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <div class="hm-card-title mb-0">Budaya Kerja PATIK</div>
                                <div class="hm-card-detail">Profesional, Akuntabel, Transparan, Integritas, Kredibel tanpa gratifikasi.</div>
                            </div>
                        </div>
                        <div class="hm-eco-subbox">
                            <span class="hm-eco-subbox__ico" style="background: #fffbeb; color: #d97706;">
                                <iconify-icon icon="solar:medal-star-bold"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <div class="hm-card-title mb-0">Standar Mutu UKPBJ Proaktif</div>
                                <div class="hm-card-detail">UKPBJ Provinsi Lampung sebagai pusat keunggulan pengadaan daerah.</div>
                            </div>
                        </div>
                        <div class="hm-eco-subbox">
                            <span class="hm-eco-subbox__ico" style="background: #ecfdf5; color: #059669;">
                                <iconify-icon icon="solar:shop-2-bold"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <div class="hm-card-title mb-0">Pemberdayaan UMKM Lokal</div>
                                <div class="hm-card-detail">Mendorong penyerapan optimal produk daerah pada katalog elektronik lokal.</div>
                            </div>
                        </div>
                        <div class="hm-eco-subbox">
                            <span class="hm-eco-subbox__ico" style="background: #fffbeb; color: #d97706;">
                                <iconify-icon icon="solar:verified-check-bold"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <div class="hm-card-title mb-0">Zona Integritas</div>
                                <div class="hm-card-detail">Bebas Korupsi &amp; Gratifikasi</div>
                            </div>
                        </div>
                        <div class="hm-eco-subbox">
                            <span class="hm-eco-subbox__ico" style="background: #eff6ff; color: #0c5aa6;">
                                <iconify-icon icon="solar:users-group-two-rounded-bold"></iconify-icon>
                            </span>
                            <div class="min-w-0">
                                <div class="hm-card-title mb-0">Layanan Konsultasi</div>
                                <div class="hm-card-detail">Pendampingan Pokja &amp; PPK</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-6">
                <div class="hm-eco-card hm-eco-card--portals">
                    <div class="hm-eco-portals-head">
                        <div class="hm-eco-eyebrow hm-eco-eyebrow--emerald">Integrasi Layanan Digital</div>
                        <h3 class="hm-card-title mb-0">Portal Mitra Ekosistem Nasional &amp; Daerah</h3>
                        <div class="hm-card-sub">Sistem Layanan Pengadaan Resmi Pemerintah</div>
                    </div>

                    <div class="hm-eco-portals-list">
                        <?php foreach ($portalList as $p):
                            $pName     = (string) ($p['name'] ?? $p['portal_name'] ?? '');
                            $pDesc     = (string) ($p['description'] ?? '');
                            $rawUrl    = trim((string) ($p['url'] ?? ''));
                            $pUrl      = preg_match('#^https?://#i', $rawUrl) ? $rawUrl : '#';
                            $pIcon     = ! empty($p['logo_url']) ? $p['logo_url'] : (! empty($p['icon']) ? $p['icon'] : 'solar:global-bold');
                            $pCat      = (string) ($p['category'] ?? 'nasional');
                            $rawAccent = trim((string) ($p['accent_color'] ?? ''));
                            $pAccent   = preg_match('/^#[0-9a-fA-F]{3,8}$/', $rawAccent) ? $rawAccent : ($pCat === 'daerah' ? '#0284c7' : '#10b981');
                            $rawBg     = trim((string) ($p['bg_color'] ?? ''));
                            $pBg       = preg_match('/^#[0-9a-fA-F]{3,8}$/', $rawBg) ? $rawBg : ($pCat === 'daerah' ? '#eff6ff' : '#ecfdf5');
                        ?>
                            <a href="<?= esc($pUrl) ?>" target="_blank" rel="noopener noreferrer" class="hm-eco-portal-item">
                                <div class="hm-eco-portal-item__left">
                                    <span class="hm-eco-portal-item__ico" style="background: <?= esc($pBg) ?>; color: <?= esc($pAccent) ?>;">
                                        <?php if (str_contains((string) $pIcon, '/') || str_contains((string) $pIcon, '.')): ?>
                                            <img src="<?= esc(str_starts_with((string) $pIcon, 'http') ? $pIcon : base_url((string) $pIcon)) ?>" alt="<?= esc($pName) ?>" style="width: 20px; height: 20px; object-fit: contain;">
                                        <?php else: ?>
                                            <iconify-icon icon="<?= esc((string) $pIcon) ?>"></iconify-icon>
                                        <?php endif; ?>
                                    </span>
                                    <div class="min-w-0">
                                        <div class="hm-eco-portal-item__title text-truncate"><?= esc($pName) ?></div>
                                        <div class="hm-eco-portal-item__desc"><?= esc($pDesc) ?></div>
                                    </div>
                                </div>
                                <span class="hm-eco-portal-item__arrow" aria-hidden="true">
                                    <iconify-icon icon="solar:arrow-right-up-linear"></iconify-icon>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>

                    <div class="hm-eco-ssl-foot">
                        <span class="d-inline-flex align-items-center gap-1">
                            <iconify-icon icon="solar:shield-check-bold" class="text-success flex-shrink-0"></iconify-icon>
                            <span>Tautan resmi terenkripsi SSL/TLS langsung ke domain pemerintah (.go.id).</span>
                        </span>
                        <span class="fw-bold text-primary flex-shrink-0"><?= count($portalList) ?> Portal Terhubung</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- =========================================================
     13. CALL TO ACTION (CTA) BANNER (UNIFIED EVENT/BERITA STYLE)
     ========================================================= -->
<section class="hm-sec">
    <div class="container">
        <div class="berita-cta">
            <div class="row align-items-center g-3 position-relative" style="z-index: 1;">
                <div class="col-12 col-lg-8">
                    <h3 class="berita-cta__title mb-2">Tingkatkan Profesionalisme &amp; Kepatuhan Pengadaan Anda</h3>
                    <p class="berita-cta__lead mb-0">
                        Daftar akun sebagai aparatur pemerintah, staf pengadaan, atau penyedia barang/jasa untuk mengikuti kelas terstruktur, mengunduh template dokumen, dan memperoleh sertifikat resmi kegiatan belajar.
                    </p>
                </div>
                <div class="col-12 col-lg-4">
                    <div class="berita-cta__actions">
                        <a href="<?= route_to('dashboard.auth.register') ?>" class="berita-cta__btn berita-cta__btn--primary">
                            <span>Daftar Akun</span>
                            <iconify-icon icon="solar:user-plus-bold"></iconify-icon>
                        </a>
                        <a href="<?= site_url('kontak') ?>" class="berita-cta__btn berita-cta__btn--ghost">
                            <span>Hubungi Kami</span>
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
    document.addEventListener('DOMContentLoaded', function() {
        // Dynamic search form target switcher (aligned with controller GET query params)
        const searchForm = document.getElementById('heroSearchForm');
        const targetSelect = document.getElementById('heroSearchTarget');
        const searchInput = document.getElementById('heroSearchInput');
        const baseSiteUrl = '<?= rtrim(site_url(''), '/') ?>';

        const targetConfig = {
            'regulasi': {
                name: 'q',
                placeholder: 'Cari nomor regulasi, kata kunci, atau Perpres...'
            },
            'arena-belajar/course': {
                name: 'q',
                placeholder: 'Cari topik kursus, kelas, atau silabus PBJ...'
            },
            'bunga-rampai/artikel': {
                name: 'q',
                placeholder: 'Cari artikel, template KAK/HPS, atau studi kasus...'
            },
            'event': {
                name: 'q',
                placeholder: 'Cari webinar, bimtek, atau agenda PBJ...'
            },
            'verifikasi-sertifikat': {
                name: 'q',
                placeholder: 'Masukkan Nomor Sertifikat resmi (BGW-...) atau Token QR...'
            }
        };

        function syncSearchTarget() {
            if (!searchForm || !targetSelect || !searchInput) return;
            const targetPath = targetSelect.value || 'regulasi';
            const cfg = targetConfig[targetPath] || { name: 'q', placeholder: 'Cari informasi PBJ...' };
            searchForm.action = baseSiteUrl + '/' + targetPath.replace(/^\/+/, '');
            searchInput.name = cfg.name;
            searchInput.placeholder = cfg.placeholder;
        }

        document.addEventListener('keydown', function(e) {
            if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey || !searchInput) return;
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
            if (tag === 'input' || tag === 'textarea' || tag === 'select' || (e.target && e.target.isContentEditable)) return;
            e.preventDefault();
            searchInput.focus();
        });

        if (searchForm && targetSelect) {
            targetSelect.addEventListener('change', syncSearchTarget);
            window.addEventListener('pageshow', syncSearchTarget);
            syncSearchTarget();
        }
    });

    // Testimonial & Team Data Store for Interactive Modal
    <?php
    $modalItems = [];
    if (!empty($testimonials)) {
        foreach ($testimonials as $tIdx => $t) {
            $key = 't' . ($tIdx + 1);
            $rawAvatar = trim((string) ($t['avatar_url'] ?? ''));
            $avatar = $rawAvatar !== '' ? (str_starts_with($rawAvatar, 'http') ? $rawAvatar : base_url($rawAvatar)) : '';
            $words = preg_split('/\s+/', trim((string) ($t['name'] ?? '')));
            $initials = strtoupper(mb_substr($words[0] ?? 'A', 0, 1) . mb_substr($words[1] ?? ($words[0] ?? 'Z'), 0, 1));
            $modalItems[$key] = [
                'type'   => 'testimonial',
                'name'   => $t['name'] ?? '',
                'org'    => $t['organization'] ?? '',
                'role'   => $t['role_title'] ?? $t['role'] ?? '',
                'photo'  => $avatar,
                'avatar' => $initials,
                'bg'     => '#0284c7',
                'quote'  => $t['quote'] ?? '',
                'impact' => $t['impact_statement'] ?? $t['impact_metric'] ?? '',
                'ctaUrl' => site_url('arena-belajar'),
                'ctaLbl' => 'Eksplorasi Modul',
            ];
        }
    }
    if (!empty($teamMembers)) {
        foreach ($teamMembers as $mIdx => $m) {
            $key = 'tm' . ($mIdx + 1);
            $rawPhoto = trim((string) ($m['photo_url'] ?? ''));
            $photo = $rawPhoto !== '' ? (str_starts_with($rawPhoto, 'http') ? $rawPhoto : base_url($rawPhoto)) : '';
            $words = preg_split('/\s+/', trim((string) ($m['name'] ?? '')));
            $initials = strtoupper(mb_substr($words[0] ?? 'B', 0, 1) . mb_substr($words[1] ?? ($words[0] ?? 'P'), 0, 1));
            $modalItems[$key] = [
                'type'   => 'team',
                'name'   => $m['name'] ?? '',
                'org'    => $m['organization'] ?? $m['institution'] ?? 'Biro PBJ Setda Prov. Lampung',
                'role'   => $m['role_title'] ?? $m['role'] ?? '',
                'photo'  => $photo,
                'avatar' => $initials,
                'bg'     => '#052244',
                'quote'  => $m['bio'] ?? $m['quote'] ?? 'Berkomitmen mendorong tata kelola pengadaan barang dan jasa Pemerintah Provinsi Lampung yang profesional, akuntabel, dan transparan.',
                'impact' => $m['impact_statement'] ?? $m['impact_metric'] ?? '',
                'ctaUrl' => site_url('tentang'),
                'ctaLbl' => 'Profil Penyelenggara',
            ];
        }
    }
    ?>
    const testimonyData = <?= json_encode($modalItems, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?>;

    function openTestimonyModal(id) {
        const data = testimonyData[id];
        if (!data) return;

        const isTeam = data.type === 'team';
        document.getElementById('modalAuthorName').textContent = data.name;
        document.getElementById('modalAuthorOrg').textContent = data.org;
        document.getElementById('modalRoleBadge').textContent = data.role;
        document.getElementById('modalQuoteText').textContent = isTeam ? data.quote : ('“' + data.quote + '”');

        const starsRow = document.getElementById('modalStarsRow');
        if (starsRow) starsRow.style.display = isTeam ? 'none' : 'inline-flex';

        const replyBubble = document.getElementById('modalReplyBubble');
        if (replyBubble) replyBubble.style.display = isTeam ? 'none' : 'block';

        const verifiedBadge = document.getElementById('modalVerifiedBadge');
        if (verifiedBadge) {
            verifiedBadge.innerHTML = isTeam
                ? '<iconify-icon icon="solar:users-group-rounded-bold"></iconify-icon> Tim Ekosistem'
                : '<iconify-icon icon="solar:verified-check-bold"></iconify-icon> Terverifikasi';
        }

        const impactBox = document.getElementById('modalImpactBox');
        const impactLabel = document.getElementById('modalImpactLabel');
        const impactText = document.getElementById('modalImpactText');
        if (impactBox && impactText) {
            if (data.impact && data.impact.trim() !== '') {
                impactBox.style.display = 'flex';
                impactText.textContent = data.impact;
                if (impactLabel) {
                    impactLabel.innerHTML = isTeam
                        ? 'Fokus &amp; Kontribusi:'
                        : 'Dampak Nyata Terukur:';
                }
            } else {
                impactBox.style.display = 'none';
            }
        }

        const actionLink = document.getElementById('modalPrimaryAction');
        const actionText = document.getElementById('modalPrimaryActionText');
        if (actionLink && data.ctaUrl) actionLink.href = data.ctaUrl;
        if (actionText && data.ctaLbl) actionText.textContent = data.ctaLbl;

        const avatarImg = document.getElementById('modalAvatarImg');
        const avatarFallback = document.getElementById('modalAvatar');
        if (data.photo && avatarImg) {
            avatarImg.alt = data.name || 'Foto Profil';
            avatarImg.src = data.photo;
            avatarImg.style.display = 'block';
            if (avatarFallback) {
                avatarFallback.textContent = data.avatar || 'BP';
                avatarFallback.style.background = data.bg || '#0c5aa6';
                avatarFallback.style.display = 'none';
            }
        } else if (avatarFallback) {
            avatarFallback.textContent = data.avatar || 'BP';
            avatarFallback.style.background = data.bg || '#0c5aa6';
            avatarFallback.style.display = 'flex';
            if (avatarImg) avatarImg.style.display = 'none';
        }

        const modalEl = document.getElementById('testimonyDetailModal');
        if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            const modal = (typeof bootstrap.Modal.getInstance === 'function' ? bootstrap.Modal.getInstance(modalEl) : null)
                || new bootstrap.Modal(modalEl);
            modal.show();
        }
    }

    // Native Smooth Scroll-Snap Rails (Classes & Regulations) + OwlCarousel (Testimonials & Team)
    $(document).ready(function() {
        function setupScrollRail(cfg) {
            const rail = document.getElementById(cfg.railId);
            const prevBtn = document.getElementById(cfg.prevId);
            const nextBtn = document.getElementById(cfg.nextId);
            const pager = document.getElementById(cfg.pagerId);
            const dotsWrap = document.getElementById(cfg.dotsId);
            const countLabel = document.getElementById(cfg.countId);
            if (!rail) return;

            const slides = Array.from(rail.querySelectorAll(cfg.slideSelector));
            const gapPx = cfg.gap || 14;
            let scrollRaf = 0;

            const getMetrics = function() {
                const maxScroll = Math.max(0, rail.scrollWidth - rail.clientWidth);
                const firstSlide = slides[0];
                const stepW = firstSlide ? (firstSlide.getBoundingClientRect().width + gapPx) : rail.clientWidth;
                const visCount = Math.max(1, Math.round(rail.clientWidth / Math.max(1, stepW)));
                const pageCount = maxScroll <= 6 ? 1 : Math.max(2, Math.ceil((slides.length - visCount) / 1) + 1);
                const dotCount = Math.min(pageCount, 8);
                return { maxScroll, stepW, visCount, pageCount, dotCount };
            };

            const buildDots = function() {
                if (!pager || !dotsWrap) return;
                const m = getMetrics();
                if (m.maxScroll <= 6) {
                    pager.classList.add('d-none');
                    dotsWrap.innerHTML = '';
                    if (prevBtn) prevBtn.classList.add('is-disabled');
                    if (nextBtn) nextBtn.classList.add('is-disabled');
                    return;
                }
                pager.classList.remove('d-none');
                dotsWrap.innerHTML = '';
                for (let i = 0; i < m.dotCount; i++) {
                    const dot = document.createElement('button');
                    dot.type = 'button';
                    dot.className = 'hm-rail-dot' + (i === 0 ? ' is-active' : '');
                    dot.setAttribute('aria-label', 'Geser ke bagian ' + (i + 1));
                    dot.addEventListener('click', function() {
                        const mNow = getMetrics();
                        const ratio = mNow.dotCount > 1 ? (i / (mNow.dotCount - 1)) : 0;
                        rail.scrollTo({ left: Math.round(ratio * mNow.maxScroll), behavior: 'smooth' });
                    });
                    dotsWrap.appendChild(dot);
                }
            };

            const syncUI = function() {
                const m = getMetrics();
                const sl = rail.scrollLeft;
                if (prevBtn) prevBtn.classList.toggle('is-disabled', sl <= 4);
                if (nextBtn) nextBtn.classList.toggle('is-disabled', sl >= m.maxScroll - 4);

                if (m.maxScroll > 6 && dotsWrap) {
                    const dots = dotsWrap.querySelectorAll('.hm-rail-dot');
                    const progress = m.maxScroll > 0 ? Math.min(1, Math.max(0, sl / m.maxScroll)) : 0;
                    const activeIdx = dots.length > 1 ? Math.round(progress * (dots.length - 1)) : 0;
                    dots.forEach(function(d, idx) {
                        d.classList.toggle('is-active', idx === activeIdx);
                    });
                    if (countLabel) {
                        countLabel.textContent = (activeIdx + 1) + ' / ' + dots.length;
                    }
                }
            };

            if (prevBtn) {
                prevBtn.addEventListener('click', function() {
                    const m = getMetrics();
                    const jump = Math.max(m.stepW, rail.clientWidth * 0.78);
                    rail.scrollBy({ left: -jump, behavior: 'smooth' });
                });
            }
            if (nextBtn) {
                nextBtn.addEventListener('click', function() {
                    const m = getMetrics();
                    const jump = Math.max(m.stepW, rail.clientWidth * 0.78);
                    rail.scrollBy({ left: jump, behavior: 'smooth' });
                });
            }

            rail.addEventListener('dragstart', function(e) {
                e.preventDefault();
            });

            // Desktop cursor drag-to-swipe + guard against accidental click while swiping
            let isPointerDown = false;
            let hasDragged = false;
            let startX = 0;
            let startScrollLeft = 0;
            let suppressClickUntil = 0;

            rail.addEventListener('mousedown', function(e) {
                if (e.button !== 0) return;
                if (e.target.closest('input, textarea, select')) return;
                isPointerDown = true;
                hasDragged = false;
                startX = e.clientX;
                startScrollLeft = rail.scrollLeft;
            });

            window.addEventListener('mousemove', function(e) {
                if (!isPointerDown) return;
                const dx = e.clientX - startX;
                if (!hasDragged && Math.abs(dx) > 5) {
                    hasDragged = true;
                    rail.classList.add('is-dragging');
                    window.__bpSuppressNavProgressUntil = Date.now() + 450;
                }
                if (hasDragged) {
                    rail.scrollLeft = startScrollLeft - dx;
                    window.__bpSuppressNavProgressUntil = Date.now() + 450;
                }
            });

            const finishCursorDrag = function() {
                if (!isPointerDown) return;
                isPointerDown = false;
                if (!hasDragged) return;
                hasDragged = false;
                suppressClickUntil = Date.now() + 260;
                window.__bpSuppressNavProgressUntil = Date.now() + 350;

                const m = getMetrics();
                const snapLeft = Math.max(0, Math.min(m.maxScroll, Math.round(rail.scrollLeft / m.stepW) * m.stepW));
                rail.classList.remove('is-dragging');
                rail.scrollTo({ left: snapLeft, behavior: 'smooth' });
            };

            window.addEventListener('mouseup', finishCursorDrag);
            window.addEventListener('blur', finishCursorDrag);

            rail.addEventListener('click', function(e) {
                if (Date.now() < suppressClickUntil) {
                    e.preventDefault();
                    e.stopPropagation();
                }
            }, true);

            rail.addEventListener('click', function(e) {
                if (Date.now() < suppressClickUntil) return;
                if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
                const poster = e.target.closest('.hm-media-poster[data-kr-media]');
                if (poster && !e.target.closest('a, button')) {
                    if (typeof window.openMediaModalFromEl === 'function') {
                        window.openMediaModalFromEl(poster, Number(poster.getAttribute('data-slide-idx') || 0));
                    }
                    return;
                }
                const testiCard = e.target.closest('.hm-chat-card[data-testi-id]');
                if (testiCard && !e.target.closest('a')) {
                    if (typeof window.openTestimonyModal === 'function') {
                        window.openTestimonyModal(testiCard.getAttribute('data-testi-id'));
                    }
                    return;
                }
                if (e.target.closest('a, button')) return;
                const card = e.target.closest('.hm-card-clickable[data-card-href]');
                if (!card) return;
                const href = card.getAttribute('data-card-href');
                if (href) {
                    window.location.href = href;
                }
            });

            rail.addEventListener('scroll', function() {
                if (scrollRaf) cancelAnimationFrame(scrollRaf);
                scrollRaf = requestAnimationFrame(syncUI);
            }, { passive: true });

            window.addEventListener('resize', function() {
                buildDots();
                syncUI();
            });

            buildDots();
            syncUI();
        }

        setupScrollRail({
            railId: 'servicesRail',
            pagerId: 'servicesRailPager',
            dotsId: 'servicesRailDots',
            countId: 'servicesRailCount',
            slideSelector: '.hm-svc-card',
            gap: 12
        });

        setupScrollRail({
            railId: 'classesRail',
            prevId: 'classesSliderPrev',
            nextId: 'classesSliderNext',
            pagerId: 'classesRailPager',
            dotsId: 'classesRailDots',
            countId: 'classesRailCount',
            slideSelector: '.hm-class-slide',
            gap: 14
        });

        setupScrollRail({
            railId: 'regsRail',
            prevId: 'regsSliderPrev',
            nextId: 'regsSliderNext',
            pagerId: 'regsRailPager',
            dotsId: 'regsRailDots',
            countId: 'regsRailCount',
            slideSelector: '.hm-reg-slide',
            gap: 12
        });

        setupScrollRail({
            railId: 'eventsRail',
            prevId: 'eventsSliderPrev',
            nextId: 'eventsSliderNext',
            pagerId: 'eventsRailPager',
            dotsId: 'eventsRailDots',
            countId: 'eventsRailCount',
            slideSelector: '.hm-event-slide',
            gap: 14
        });

        setupScrollRail({
            railId: 'graphicsRail',
            prevId: 'graphicsSliderPrev',
            nextId: 'graphicsSliderNext',
            pagerId: 'graphicsRailPager',
            dotsId: 'graphicsRailDots',
            countId: 'graphicsRailCount',
            slideSelector: '.hm-graphic-slide',
            gap: 14
        });

        setupScrollRail({
            railId: 'testiRail',
            prevId: 'testimonySliderPrev',
            nextId: 'testimonySliderNext',
            pagerId: 'testiRailPager',
            dotsId: 'testiRailDots',
            countId: 'testiRailCount',
            slideSelector: '.hm-testi-slide',
            gap: 14
        });

        // Locked-#1 + Seamless Infinity Tuck-Under Team Slider
        (function initTeamInfinityRail() {
            const stage    = document.getElementById('teamStage');
            const pinSlot  = document.getElementById('teamPinnedSlot');
            const viewport = document.getElementById('teamViewport');
            const track    = document.getElementById('teamTrack');
            const prevBtn  = document.getElementById('teamSliderPrev');
            const nextBtn  = document.getElementById('teamSliderNext');
            if (!stage || !pinSlot) return;

            pinSlot.addEventListener('click', function(e) {
                const card = e.target.closest('.hm-team-poster[data-tm-id]');
                if (card && typeof window.openTestimonyModal === 'function') {
                    window.openTestimonyModal(card.getAttribute('data-tm-id'));
                }
            });

            pinSlot.addEventListener('keydown', function(e) {
                if (e.key !== 'Enter' && e.key !== ' ') return;
                const card = e.target.closest('.hm-team-poster[data-tm-id]');
                if (!card) return;
                e.preventDefault();
                if (typeof window.openTestimonyModal === 'function') {
                    window.openTestimonyModal(card.getAttribute('data-tm-id'));
                }
            });

            if (!viewport || !track) return;

            const baseCount = parseInt(track.getAttribute('data-base-count') || '0', 10);
            if (!baseCount) return;

            let stepW = 224;
            let setW  = stepW * baseCount;
            let pos   = 0;
            let isHovered = false;
            let isDragging = false;
            let dragMoved  = false;
            let dragStartX = 0;
            let dragStartPos = 0;
            let suppressClickUntil = 0;
            let animState = null;
            let lastTs = 0;

            const prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            const wrapPos = function() {
                if (setW <= 0) return;
                while (pos >= setW * 2) pos -= setW;
                while (pos < setW) pos += setW;
            };

            const applyTransform = function() {
                track.style.transform = 'translate3d(' + (-pos) + 'px, 0, 0)';
            };

            const syncDimensions = function(resetPos) {
                const prevSetW = setW;
                const pinW = pinSlot.getBoundingClientRect().width;
                if (pinW <= 0) return;
                const isMobile = window.innerWidth <= 767.98;
                const wagonW   = Math.round(pinW * (isMobile ? 0.88 : 0.82));
                const gapPx    = isMobile ? 10 : 12;
                stage.style.setProperty('--tm-wagon-w', wagonW + 'px');
                stepW = wagonW + gapPx;
                setW  = stepW * baseCount;

                if (resetPos || prevSetW <= 0) {
                    pos = setW;
                } else {
                    pos = (pos / prevSetW) * setW;
                    wrapPos();
                }
                applyTransform();
            };

            const animateStep = function(deltaPx) {
                animState = {
                    from: pos,
                    delta: deltaPx,
                    start: performance.now(),
                    duration: 420
                };
            };

            const tick = function(now) {
                const dt = lastTs ? Math.min(50, now - lastTs) : 16;
                lastTs = now;

                if (animState) {
                    const t = Math.min(1, (now - animState.start) / animState.duration);
                    const eased = 1 - Math.pow(1 - t, 3);
                    pos = animState.from + animState.delta * eased;
                    wrapPos();
                    applyTransform();
                    if (t >= 1) {
                        animState = null;
                    }
                } else if (!isHovered && !isDragging && !prefersReduced) {
                    const modalEl = document.getElementById('testimonyDetailModal');
                    const isModalOpen = modalEl && modalEl.classList.contains('show');
                    if (!isModalOpen) {
                        pos += (34 * dt) / 1000;
                        wrapPos();
                        applyTransform();
                    }
                }

                requestAnimationFrame(tick);
            };

            viewport.addEventListener('dragstart', function(e) {
                e.preventDefault();
            });

            viewport.addEventListener('mouseenter', function() { isHovered = true; });
            viewport.addEventListener('mouseleave', function() { isHovered = false; });

            viewport.addEventListener('mousedown', function(e) {
                if (e.button !== 0) return;
                isDragging = true;
                dragMoved  = false;
                animState  = null;
                dragStartX = e.clientX;
                dragStartPos = pos;
            });

            window.addEventListener('mousemove', function(e) {
                if (!isDragging) return;
                const dx = e.clientX - dragStartX;
                if (!dragMoved && Math.abs(dx) > 5) {
                    dragMoved = true;
                    viewport.classList.add('is-dragging');
                    window.__bpSuppressNavProgressUntil = Date.now() + 450;
                }
                if (dragMoved) {
                    pos = dragStartPos - dx;
                    wrapPos();
                    applyTransform();
                    window.__bpSuppressNavProgressUntil = Date.now() + 450;
                }
            });

            const finishMouseDrag = function() {
                if (!isDragging) return;
                isDragging = false;
                viewport.classList.remove('is-dragging');
                if (dragMoved) {
                    dragMoved = false;
                    suppressClickUntil = Date.now() + 260;
                    window.__bpSuppressNavProgressUntil = Date.now() + 350;
                }
            };

            window.addEventListener('mouseup', finishMouseDrag);
            window.addEventListener('blur', finishMouseDrag);

            // Touch Swipe Support for Mobile
            let touchDragging = false;
            let touchMoved = false;
            let touchStartX = 0;
            let touchStartPos = 0;

            viewport.addEventListener('touchstart', function(e) {
                if (!e.touches || e.touches.length !== 1) return;
                touchDragging = true;
                touchMoved = false;
                animState = null;
                touchStartX = e.touches[0].clientX;
                touchStartPos = pos;
            }, { passive: true });

            viewport.addEventListener('touchmove', function(e) {
                if (!touchDragging || !e.touches || e.touches.length !== 1) return;
                const dx = e.touches[0].clientX - touchStartX;
                if (!touchMoved && Math.abs(dx) > 5) {
                    touchMoved = true;
                }
                if (touchMoved) {
                    pos = touchStartPos - dx;
                    wrapPos();
                    applyTransform();
                }
            }, { passive: true });

            viewport.addEventListener('touchend', function() {
                if (!touchDragging) return;
                touchDragging = false;
                if (touchMoved) {
                    touchMoved = false;
                    suppressClickUntil = Date.now() + 260;
                }
            }, { passive: true });

            viewport.addEventListener('click', function(e) {
                if (Date.now() < suppressClickUntil) {
                    e.preventDefault();
                    e.stopPropagation();
                    return;
                }
                const card = e.target.closest('.hm-team-poster[data-tm-id]');
                if (card && typeof window.openTestimonyModal === 'function') {
                    window.openTestimonyModal(card.getAttribute('data-tm-id'));
                }
            });

            viewport.addEventListener('keydown', function(e) {
                if (e.key !== 'Enter' && e.key !== ' ') return;
                const card = e.target.closest('.hm-team-poster[data-tm-id]');
                if (!card) return;
                e.preventDefault();
                if (typeof window.openTestimonyModal === 'function') {
                    window.openTestimonyModal(card.getAttribute('data-tm-id'));
                }
            });

            if (prevBtn) {
                prevBtn.addEventListener('click', function() {
                    animateStep(-stepW);
                });
            }
            if (nextBtn) {
                nextBtn.addEventListener('click', function() {
                    animateStep(stepW);
                });
            }

            window.addEventListener('resize', function() {
                syncDimensions(false);
            });

            syncDimensions(true);
            requestAnimationFrame(tick);
        })();

        // Pathway Mode Switcher (Melalui Penyedia <-> Swakelola, zero reload)
        $('.pathway-tab-btn').on('click', function() {
            const mode = $(this).data('pathway-mode');
            if (!mode) return;

            $('.pathway-tab-btn').removeClass('active').attr('aria-selected', 'false');
            $(this).addClass('active').attr('aria-selected', 'true');

            $('#section-pathway .hm-pathway-card').each(function() {
                const $card = $(this);
                const nextTag = $card.attr('data-' + mode + '-tag');
                const nextTitle = $card.attr('data-' + mode + '-title');
                const nextDesc = $card.attr('data-' + mode + '-desc');
                if (nextTag) $card.find('.hm-pathway-tag').text(nextTag);
                if (nextTitle) $card.find('.hm-pathway-title').text(nextTitle);
                if (nextDesc) $card.find('.hm-pathway-desc').text(nextDesc);
            });
        });
    });
</script>
<?= view('landing/components/knowledge_media_modal') ?>
<?= $this->endSection() ?>