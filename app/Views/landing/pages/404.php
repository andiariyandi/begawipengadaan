<?= $this->extend('landing/layouts/public') ?>

<?= $this->section('content') ?>
<section class="py-5" style="background: linear-gradient(180deg, #f8fafc 0%, #ffffff 100%); min-height: 70vh; padding-top: 120px !important;">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-lg-8 text-center">
                <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 bg-white">
                    <div class="mx-auto mb-3 rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 84px; height: 84px; background: rgba(12, 90, 166, 0.08); color: #0c5aa6;">
                        <i class="fas fa-compass fs-1"></i>
                    </div>
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2 rounded-pill fw-bold mb-3 align-self-center">
                        Galat 404 &bull; Halaman Tidak Ditemukan
                    </span>
                    <h1 class="fw-bold mb-2" style="color: #082f5c; font-size: clamp(1.6rem, 2.8vw, 2.25rem);">
                        Maaf, Halaman yang Anda Cari Tidak Tersedia
                    </h1>
                    <p class="text-muted mx-auto mb-4" style="max-width: 540px; line-height: 1.65;">
                        Tautan mungkin telah berubah, dipindahkan, atau alamat URL yang Anda masukkan kurang tepat. Silakan kembali ke beranda atau telusuri layanan BegawiPengadaan berikut.
                    </p>
                    <div class="d-flex flex-wrap justify-content-center gap-2 mb-3">
                        <a href="<?= site_url('/') ?>" class="thm-btn">
                            <i class="fas fa-home me-2"></i> Kembali ke Beranda
                        </a>
                        <a href="<?= site_url('arena-belajar') ?>" class="btn btn-outline-primary rounded-pill px-4 py-2 fw-semibold">
                            <i class="fas fa-graduation-cap me-1"></i> Arena Belajar
                        </a>
                        <a href="<?= site_url('regulasi') ?>" class="btn btn-outline-secondary rounded-pill px-4 py-2 fw-semibold">
                            <i class="fas fa-balance-scale me-1"></i> Regulasi PBJ
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
