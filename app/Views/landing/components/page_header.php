<?php
$pageSocials = [
    ['label' => 'Facebook',  'url' => trim((string) setting('social.facebook_url', ''))],
    ['label' => 'Instagram', 'url' => trim((string) setting('social.instagram_url', ''))],
    ['label' => 'LinkedIn',  'url' => trim((string) setting('social.linkedin_url', ''))],
    ['label' => 'YouTube',   'url' => trim((string) setting('social.youtube_url', ''))],
];
?>
<!--Page Header Start-->
<section class="page-header">
    <div class="page-header__bg" style="background-image: url(<?= base_url('assets/main/') ?>images/shapes/page-header-bg-shape.png);">
    </div>
    <div class="page-header__shape-4">
        <img src="<?= base_url('assets/main/') ?>images/shapes/page-header-shape-4.png" alt="">
    </div>
    <div class="page-header__shape-5">
        <img src="<?= base_url('assets/main/') ?>images/shapes/page-header-shape-5.png" alt="">
    </div>
    <div class="page-header__social">
        <?php foreach ($pageSocials as $sIdx => $ps): ?>
            <?php if ($sIdx > 0): ?><span>//</span><?php endif; ?>
            <?php $hasUrl = $ps['url'] !== '' && $ps['url'] !== '#' && preg_match('#^https?://#i', $ps['url']); ?>
            <a href="<?= $hasUrl ? esc($ps['url']) : site_url('kontak') ?>"<?= $hasUrl ? ' target="_blank" rel="noopener noreferrer"' : '' ?>><?= esc($ps['label']) ?></a>
        <?php endforeach; ?>
    </div>
    <div class="container">
        <div class="page-header__inner">
            <div class="page-header__img">
                <img src="<?= base_url('assets/main/') ?>images/resources/page-header-img-1.png" alt="">
                <div class="page-header__shape-1">
                    <img src="<?= base_url('assets/main/') ?>images/shapes/page-header-shape-1.png" alt="">
                </div>
                <div class="page-header__shape-2">
                    <img src="<?= base_url('assets/main/') ?>images/shapes/page-header-shape-2.png" alt="">
                </div>
                <div class="page-header__shape-3">
                    <img src="<?= base_url('assets/main/') ?>images/shapes/page-header-shape-3.png" alt="">
                </div>
            </div>
            <h1><?= ! empty($page_title) ? esc($page_title) : 'BegawiPengadaan' ?></h1>
            <div class="thm-breadcrumb__box">
                <ul class="thm-breadcrumb list-unstyled">
                    <li><a href="<?= site_url('/') ?>">Beranda</a></li>
                    <li><span>//</span></li>
                    <li><?= ! empty($page_title) ? esc($page_title) : 'Halaman' ?></li>
                </ul>
            </div>
        </div>
    </div>
</section>
<!--Page Header End-->