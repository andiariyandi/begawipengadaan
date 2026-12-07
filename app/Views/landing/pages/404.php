<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('pageStyles') ?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-news.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-news.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-news.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-events.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-events.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-events.css') : '1.0' ?>" />
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/landing-about.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/landing-about.css') ? filemtime(FCPATH . 'assets/main/css/landing/landing-about.css') : '1.0' ?>" />
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<section class="evt-main-section evt-d-section evt-d-section--compact abt-main-section">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="evt-d-card evt-d-card--compact text-center">
                    <div class="berita-empty border-0 p-2">
                        <div class="berita-empty__icon"><i class="fas fa-compass"></i></div>
                        <div class="lp-eyebrow lp-eyebrow--amber justify-content-center mb-2">
                            <span class="evt-dot is-amber"></span>
                            <span>Galat 404</span>
                            <span class="sep">&middot;</span>
                            <span class="lp-eyebrow__meta">Halaman Tidak Ditemukan</span>
                        </div>
                        <h1 class="berita-empty__title">Maaf, Halaman yang Anda Cari Tidak Tersedia</h1>
                        <p class="berita-empty__desc mb-4">
                            Tautan mungkin telah dipindahkan atau alamat URL kurang tepat. Silakan kembali ke beranda atau pilih layanan BegawiPengadaan di bawah ini.
                        </p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <a href="<?= site_url('/') ?>" class="abt-btn abt-btn--primary">
                                <i class="fas fa-home"></i> Kembali ke Beranda
                            </a>
                            <a href="<?= site_url('arena-belajar') ?>" class="abt-btn abt-btn--soft">
                                <i class="fas fa-graduation-cap"></i> Arena Belajar
                            </a>
                            <a href="<?= site_url('regulasi') ?>" class="abt-btn abt-btn--neutral">
                                <i class="fas fa-balance-scale"></i> Regulasi PBJ
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
