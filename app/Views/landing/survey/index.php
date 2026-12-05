<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-about.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-about.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-about.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$stats       = $stats ?? [];
$surveyTotal = (int) ($stats['total_responses'] ?? 0);
$surveyIkm   = (float) ($stats['ikm_konversi'] ?? 0);
$surveyAvg   = (float) ($stats['avg_rating'] ?? 0);
$surveyPct   = (float) ($stats['satisfaction_pct'] ?? 0);
$surveyGrade = (string) ($stats['predicate']['grade'] ?? '-');
?>

<section class="evt-main-section evt-d-section evt-d-section--compact abt-main-section">
    <div class="container">

        <nav class="news-detail-breadcrumb-clean mb-2" aria-label="Breadcrumb">
            <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
            <span class="sep">/</span>
            <span class="current">Survei Kepuasan Layanan (IKM)</span>
        </nav>

        <!-- Unified Stage Card -->
        <div class="evt-stage abt-stage mb-4">
            <div class="row g-0 align-items-stretch">
                <?php $srvHeroBanner = $pageBanner ?? \App\Services\Landing\LandingChromeService::getPageBanner('survey'); ?>
                <div class="col-lg-7 abt-folio__main">
                    <div class="lp-eyebrow">
                        <i class="fas fa-award"></i>
                        <span>PermenPAN-RB No. 14 / 2017</span>
                        <span class="sep">&middot;</span>
                        <span class="lp-eyebrow__meta"><?= esc(! empty($srvHeroBanner['hero_badge']) ? $srvHeroBanner['hero_badge'] : 'Indeks Kepuasan Masyarakat') ?></span>
                    </div>
                    <h1 class="abt-folio__title"><?= ! empty($srvHeroBanner['hero_title']) ? strip_tags((string) $srvHeroBanner['hero_title'], '<span><br><strong><em>') : 'Evaluasi Mutu &amp; Kualitas Layanan BegawiPengadaan' ?></h1>
                    <p class="abt-folio__sub">
                        <?= esc(! empty($srvHeroBanner['hero_subtitle']) ? $srvHeroBanner['hero_subtitle'] : 'Partisipasi aktif Anda menjadi tolok ukur evaluasi berkala Biro Pengadaan Barang dan Jasa Pemerintah Provinsi Lampung untuk meningkatkan transparansi dan efektivitas layanan PBJ.') ?>
                    </p>
                    <div class="d-flex flex-wrap gap-2 mt-1">
                        <button type="button" class="abt-btn abt-btn--primary" data-bs-toggle="modal" data-bs-target="#modalSurveyKepuasan">
                            <i class="fas fa-edit"></i> Buka Formulir Survei Kepuasan
                        </button>
                        <a href="<?= site_url('statistik/survei-kepuasan') ?>" class="abt-btn abt-btn--soft">
                            <i class="fas fa-chart-line"></i> Lihat Laporan IKM Resmi
                        </a>
                    </div>
                </div>

                <div class="col-lg-5 abt-folio__aside">
                    <div class="abt-seal-box">
                        <span class="abt-seal-box__ico"><i class="fas fa-star"></i></span>
                        <div class="min-w-0">
                            <span class="abt-seal-box__title">Indeks IKM: <?= $surveyTotal > 0 ? number_format($surveyIkm, 2) : '0.00' ?> / 100</span>
                            <span class="abt-seal-box__meta">Mutu <?= esc($surveyGrade) ?> &bull; ★ <?= number_format($surveyAvg, 2) ?> dari <?= number_format($surveyTotal) ?> responden</span>
                        </div>
                    </div>

                    <div class="row g-2">
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-white border text-center">
                                <strong class="d-block fs-5 text-success"><?= $surveyTotal > 0 ? number_format($surveyPct, 1) : '0.0' ?>%</strong>
                                <span class="text-muted" style="font-size: 11.5px;">Rekomendasi Publik</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 rounded-3 bg-white border text-center">
                                <strong class="d-block fs-5 text-warning-emphasis">&plusmn;1 Menit</strong>
                                <span class="text-muted" style="font-size: 11.5px;">Estimasi Pengisian</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var urlParams = new URLSearchParams(window.location.search);
    var shouldAutoOpen = urlParams.get('isi') === '1';
    if (shouldAutoOpen) {
        var modalEl = document.getElementById('modalSurveyKepuasan');
        if (modalEl && typeof bootstrap !== 'undefined' && bootstrap.Modal) {
            setTimeout(function () {
                var modalInst = (typeof bootstrap.Modal.getInstance === 'function' ? bootstrap.Modal.getInstance(modalEl) : null)
                    || new bootstrap.Modal(modalEl);
                modalInst.show();
            }, 250);
        }
    }
});
</script>

<?= $this->endSection() ?>
