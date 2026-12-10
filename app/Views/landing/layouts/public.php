<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover" />
    <title><?= esc($pageTitle ?? $title ?? 'BegawiPengadaan') ?></title>

    <link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('assets/main/images/favicons/apple-touch-icon.png') ?>" />
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('assets/main/images/favicons/favicon-32x32.png') ?>" />
    <link rel="icon" type="image/png" sizes="16x16" href="<?= base_url('assets/main/images/favicons/favicon-16x16.png') ?>" />
    <link rel="manifest" href="<?= base_url('assets/main/images/favicons/site.webmanifest') ?>" />
    <meta name="description" content="<?= esc($metaDescription ?? 'BegawiPengadaan - Platform informasi, pembelajaran, dan pengadaan barang/jasa Pemerintah Provinsi Lampung.') ?>" />
    <meta name="keywords" content="<?= esc($metaKeywords ?? 'BegawiPengadaan, PBJ, pengadaan barang jasa, Provinsi Lampung') ?>" />
    <link rel="canonical" href="<?= esc($canonicalUrl ?? current_url()) ?>" />
    <meta property="og:type" content="website" />
    <meta property="og:site_name" content="BegawiPengadaan Provinsi Lampung" />
    <meta property="og:title" content="<?= esc($pageTitle ?? $title ?? 'BegawiPengadaan') ?>" />
    <meta property="og:description" content="<?= esc($metaDescription ?? 'BegawiPengadaan - Platform informasi, pembelajaran, dan pengadaan barang/jasa Pemerintah Provinsi Lampung.') ?>" />
    <meta property="og:url" content="<?= esc(current_url()) ?>" />
    <meta property="og:image" content="<?= esc($ogImage ?? base_url('assets/main/images/backgrounds/slider-1-1.png')) ?>" />

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@100..900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Serif:ital,opsz,wght@0,8..144,100..900;1,8..144,100..900&display=swap" rel="stylesheet">

<?php
$currentPath = ltrim(preg_replace('#^index\.php/?#', '', trim(service('uri')->getPath(), '/')) ?? '', '/');
$isLandingHome = !empty($isHome) || $currentPath === '';
?>
    <link rel="stylesheet" href="<?= base_url('assets/main/css/bootstrap.min.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/animate.min.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/font-awesome-all.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/flaticon.css') ?>" />
    <script src="<?= base_url('assets/main/js/lib/iconify-icon.min.js') ?>"></script>
<?php if ($isLandingHome): ?>
    <link rel="stylesheet" href="<?= base_url('assets/main/css/custom-animate.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/swiper.min.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/jarallax.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/jquery.magnific-popup.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/odometer.min.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/owl.carousel.min.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/owl.theme.default.min.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/nice-select.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/jquery-ui.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/aos.css') ?>" />
<?php endif; ?>
<?php
// Muat CSS modul template secara selektif per rute untuk mempercepat render tanpa mengganggu Workspace/Dashboard.
$moduleCssFiles = ['footer.css'];
if ($isLandingHome) {
    $moduleCssFiles = array_merge($moduleCssFiles, [
        'banner.css', 'slider.css', 'category.css', 'about.css', 'courses.css',
        'why-choose.css', 'live-class.css', 'blog.css', 'team.css',
        'newsletter.css', 'testimonial.css', 'courses-search.css', 'event.css',
    ]);
} else {
    $routeCssRules = [
        'tentang'               => ['about.css'],
        'kontak'                => ['about.css'],
        'survei-kepuasan'       => ['page-header.css'],
        'arena-belajar'         => ['courses.css', 'courses-search.css', 'about.css', 'blog.css', 'page-header.css'],
        'bunga-rampai'          => ['blog.css', 'courses.css', 'gallery.css'],
        'regulasi'              => ['courses.css', 'about.css', 'blog.css', 'courses-search.css'],
        'berita'                => ['blog.css', 'event.css'],
        'event'                 => ['event.css', 'blog.css', 'courses.css'],
        'statistik'             => ['about.css', 'courses.css'],
        'verifikasi-sertifikat' => ['about.css'],
    ];
    foreach ($routeCssRules as $prefix => $cssList) {
        if ($currentPath === $prefix || str_starts_with($currentPath, $prefix . '/')) {
            $moduleCssFiles = array_merge($moduleCssFiles, $cssList);
        }
    }
}
$moduleCssFiles = array_values(array_unique($moduleCssFiles));
?>
    <?php foreach ($moduleCssFiles as $modCss): ?>
    <link rel="stylesheet" href="<?= base_url('assets/main/css/module-css/' . $modCss) ?>" />
    <?php endforeach; ?>

    <link rel="stylesheet" href="<?= base_url('assets/main/css/style.css') ?>" />
    <link rel="stylesheet" href="<?= base_url('assets/main/css/responsive.css') ?>" />

        <!-- BegawiPengadaan Landing Design System & Core Styles -->
    <link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-core.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-core.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-core.css') : '2.0' ?>" />

    <?= $this->renderSection('pageStyles') ?>

    <!-- Isolated Public Landing Enhancement Stylesheet (Not loaded in Workspace or Dashboard) -->
    <link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-polish.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-polish.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-polish.css') : '1.0' ?>" />

    <!-- Unified Shared Chrome Stylesheet (Header, Footer, Floating WA, Pengumuman, Scroll-to-Top) -->
    <link rel="stylesheet" href="<?= base_url('assets/main/css/shared-chrome.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/shared-chrome.css') ? filemtime(FCPATH . 'assets/main/css/shared-chrome.css') : '1.0' ?>" />
</head>

<body class="landing-public <?= $isLandingHome ? 'landing-home' : 'landing-internal' ?>">
    <div class="lp-nav-progress is-loading" id="lpNavProgress" aria-hidden="true"><span></span></div>

    <div class="page-wrapper">
        <?= $this->include('landing/components/header') ?>

        <?= $this->renderSection('content') ?>

        <?= $this->include('landing/components/footer') ?>
    </div>

    <?= $this->include('landing/components/mobile_menu', ['drawerContext' => 'landing']) ?>
    <?= $this->include('landing/components/mobile_bottom_nav') ?>
    <?= $this->include('landing/components/search_popup') ?>
    <?= $this->include('landing/components/satisfaction_survey_modal') ?>

    <script src="<?= base_url('assets/main/js/jquery-3.6.0.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/bootstrap.bundle.min.js') ?>"></script>
<?php if ($isLandingHome): ?>
    <script src="<?= base_url('assets/main/js/jarallax.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/jquery.ajaxchimp.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/jquery.appear.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/swiper.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/jquery.magnific-popup.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/jquery.validate.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/odometer.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/wNumb.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/wow.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/isotope.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/owl.carousel.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/jquery-ui.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/jquery.nice-select.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/marquee.min.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/aos.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/gsap/gsap.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/gsap/ScrollTrigger.js') ?>"></script>
    <script src="<?= base_url('assets/main/js/gsap/SplitText.js') ?>"></script>
<?php endif; ?>
    <script src="<?= base_url('assets/main/js/script.js') ?>"></script>

    <?= $this->include('landing/components/floating_chrome') ?>

    <?= $this->renderSection('pageScripts') ?>
</body>

</html>