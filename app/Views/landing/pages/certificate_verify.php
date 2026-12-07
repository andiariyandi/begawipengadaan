<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-about.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-about.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-about.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>

<?php
$stats           = $stats ?? [];
$keyword         = (string) ($keyword ?? '');
$captchaQuestion = (string) ($captchaQuestion ?? '7 + 5');
$certBanner      = \App\Services\Landing\LandingChromeService::getPageBanner('certificate_verify');
$certSecFeatures = \App\Services\Landing\LandingChromeService::getFeatureHighlights('keamanan_sertifikat');
?>

<section class="evt-main-section evt-d-section evt-d-section--compact abt-main-section">
    <div class="container">

        <!-- Breadcrumb (Hidden on Mobile < 768px via Event Benchmark) -->
        <nav class="news-detail-breadcrumb-clean mb-2" aria-label="Breadcrumb">
            <a href="<?= site_url('/') ?>"><i class="fas fa-home"></i> Beranda</a>
            <span class="sep">/</span>
            <span class="current">Verifikasi Sertifikat</span>
        </nav>

        <!-- Event-Aligned Verification Stage -->
        <div class="evt-stage abt-stage mb-4">
            <div class="row g-0 align-items-stretch">
                <div class="col-lg-7 abt-folio__main">
                    <div class="lp-eyebrow">
                        <i class="fas fa-shield-alt"></i>
                        <span><?= esc(! empty($certBanner['hero_badge']) ? $certBanner['hero_badge'] : 'Portal Otentikasi Digital') ?></span>
                        <span class="sep">&middot;</span>
                        <span class="lp-eyebrow__tag">SHA-256 &amp; TTE Resmi</span>
                    </div>
                    <h1 class="abt-folio__title">
                        <?= ! empty($certBanner['hero_title']) ? strip_tags((string) $certBanner['hero_title'], '<span><br><strong><em>') : 'Verifikasi Keabsahan Sertifikat Digital PBJ' ?>
                    </h1>
                    <p class="abt-folio__sub mb-3">
                        <?= esc(! empty($certBanner['hero_subtitle']) ? $certBanner['hero_subtitle'] : 'Periksa keaslian sertifikat pelatihan dan seminar Pengadaan Barang/Jasa yang diterbitkan oleh Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung.') ?>
                    </p>

                    <form action="<?= site_url('verifikasi-sertifikat/hasil') ?>" method="post" id="certVerificationForm">
                        <?= csrf_field() ?>
                        <div class="d-none">
                            <input type="text" name="website_url" autocomplete="off" tabindex="-1">
                        </div>

                        <label for="certNumberInput" class="abt-input-label">
                            <i class="fas fa-barcode text-primary me-1"></i> Nomor Sertifikat atau Token Verifikasi *
                        </label>
                        <div class="cert-search-input-wrap mb-3">
                            <i class="fas fa-search cert-search-icon" aria-hidden="true"></i>
                            <input type="text"
                                   id="certNumberInput"
                                   name="certificate_number"
                                   class="cert-search-input"
                                   placeholder="<?= esc(! empty($certBanner['search_placeholder']) ? $certBanner['search_placeholder'] : 'Contoh: SERT/2026/00003 atau token QR...') ?>"
                                   value="<?= esc($keyword) ?>"
                                   required
                                   autocomplete="off">
                        </div>

                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <div class="row align-items-center g-2">
                                <div class="col-sm-7">
                                    <label for="cert-captcha" class="abt-input-label mb-0">
                                        <i class="fas fa-shield-alt text-primary me-1"></i> Captcha Keamanan *
                                    </label>
                                    <small class="text-muted">Masukkan hasil penjumlahan di samping:</small>
                                </div>
                                <div class="col-sm-5 d-flex align-items-center justify-content-sm-end gap-2">
                                    <span class="px-3 py-2 rounded-3 bg-white border border-primary fw-bold font-monospace text-dark text-nowrap">
                                        <?= esc($captchaQuestion) ?> = ?
                                    </span>
                                    <input type="number"
                                           id="cert-captcha"
                                           name="captcha_answer"
                                           class="abt-input font-monospace fw-bold text-center"
                                           style="max-width: 96px;"
                                           placeholder="Hasil"
                                           required
                                           autocomplete="off">
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="abt-btn abt-btn--primary abt-btn--full">
                            <i class="fas fa-check-circle"></i> Verifikasi Sertifikat Sekarang
                        </button>
                    </form>
                </div>

                <div class="col-lg-5 abt-folio__aside">
                    <div class="abt-seal-box">
                        <span class="abt-seal-box__ico"><i class="fas fa-qrcode"></i></span>
                        <div class="min-w-0">
                            <span class="abt-seal-box__title">Pemindai QR Sertifikat</span>
                            <span class="abt-seal-box__meta">Otentikasi langsung dari pangkalan data resmi UKPBJ Lampung</span>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-2">
                        <?php if (! empty($certSecFeatures)):
                            $secIcons = ['fa-qrcode text-primary', 'fa-fingerprint text-indigo', 'fa-eye text-success', 'fa-file-signature text-warning'];
                            foreach ($certSecFeatures as $cIdx => $cs):
                                $cIco = $secIcons[$cIdx % 4];
                        ?>
                            <div class="evt-d-checkitem">
                                <i class="fas <?= esc($cIco) ?>"></i>
                                <div>
                                    <strong><?= esc($cs['title'] ?? '') ?></strong>
                                    <span><?= esc($cs['description'] ?: ($cs['subtitle'] ?? '')) ?></span>
                                </div>
                            </div>
                        <?php endforeach; else: ?>
                            <div class="evt-d-checkitem">
                                <i class="fas fa-fingerprint text-primary"></i>
                                <div><strong>Kriptografi SHA-256</strong><span>Setiap token terikat unik pada sertifikat &amp; peserta.</span></div>
                            </div>
                            <div class="evt-d-checkitem">
                                <i class="fas fa-file-signature text-success"></i>
                                <div><strong>Tanda Tangan Elektronik</strong><span>Disahkan resmi oleh Biro PBJ Provinsi Lampung.</span></div>
                            </div>
                            <div class="evt-d-checkitem">
                                <i class="fas fa-history text-warning"></i>
                                <div><strong>Status Real-Time</strong><span>Memastikan sertifikat aktif dan belum dicabut.</span></div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4 KPI Stats Strip -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="abt-kpi-card">
                    <div class="abt-kpi-card__ico" style="background: #eff6ff; color: #0c5aa6;"><i class="fas fa-certificate"></i></div>
                    <div class="abt-kpi-card__num"><?= number_format((int) ($stats['total_issued'] ?? 0)) ?></div>
                    <div class="abt-kpi-card__lbl mb-0">Sertifikat Resmi Terbit</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="abt-kpi-card">
                    <div class="abt-kpi-card__ico" style="background: #fef3c7; color: #b45309;"><i class="fas fa-graduation-cap"></i></div>
                    <div class="abt-kpi-card__num"><?= number_format((int) ($stats['total_learning'] ?? 0)) ?></div>
                    <div class="abt-kpi-card__lbl mb-0">Sertifikat Arena Belajar</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="abt-kpi-card">
                    <div class="abt-kpi-card__ico" style="background: #dcfce7; color: #15803d;"><i class="fas fa-calendar-check"></i></div>
                    <div class="abt-kpi-card__num"><?= number_format((int) ($stats['total_event'] ?? 0)) ?></div>
                    <div class="abt-kpi-card__lbl mb-0">Sertifikat Event &amp; Seminar</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="abt-kpi-card abt-kpi-card--navy">
                    <div class="abt-kpi-card__ico" style="background: rgba(251, 191, 36, 0.2); color: #fbbf24;"><i class="fas fa-lock"></i></div>
                    <div class="abt-kpi-card__num">100%</div>
                    <div class="abt-kpi-card__lbl mb-0">Integritas Kriptografi SHA-256</div>
                </div>
            </div>
        </div>

        <div class="berita-cta">
            <div class="berita-cta__content">
                <span class="berita-cta__badge"><i class="fas fa-award"></i> <?= esc(! empty($certBanner['cta_badge']) ? $certBanner['cta_badge'] : 'Ikuti Pelatihan Resmi') ?></span>
                <h2 class="berita-cta__title"><?= esc(! empty($certBanner['cta_title']) ? $certBanner['cta_title'] : 'Tingkatkan Kompetensi & Raih E-Sertifikat Resmi') ?></h2>
                <p class="berita-cta__desc mb-0"><?= esc(! empty($certBanner['cta_lead']) ? $certBanner['cta_lead'] : 'Jelajahi kelas aktif di Arena Belajar atau agenda pembinaan di Event BegawiPengadaan.') ?></p>
            </div>
            <div class="berita-cta__actions">
                <a href="<?= esc(! empty($certBanner['cta_primary_btn_url']) ? site_url(ltrim((string) $certBanner['cta_primary_btn_url'], '/')) : site_url('arena-belajar'), 'attr') ?>" class="berita-cta__btn berita-cta__btn--primary">
                    <i class="fas fa-graduation-cap"></i> <?= esc(! empty($certBanner['cta_primary_btn_text']) ? $certBanner['cta_primary_btn_text'] : 'Arena Belajar') ?>
                </a>
                <a href="<?= esc(! empty($certBanner['cta_secondary_btn_url']) ? site_url(ltrim((string) $certBanner['cta_secondary_btn_url'], '/')) : site_url('event'), 'attr') ?>" class="berita-cta__btn berita-cta__btn--outline">
                    <i class="far fa-calendar-alt"></i> <?= esc(! empty($certBanner['cta_secondary_btn_text']) ? $certBanner['cta_secondary_btn_text'] : 'Event PBJ') ?>
                </a>
            </div>
        </div>

    </div>
</section>

<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script src="<?= base_url('assets/main/js/lib/iconify-icon.min.js') ?>"></script>
<?= $this->endSection() ?>
