<?= $this->extend('dashboard/auth/layouts/auth') ?>

<?= $this->section('authLeftImage') ?><?= base_url('assets/dashboard/images/auth/forgot-pass-img.png') ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$forgotNum1 = rand(2, 9);
$forgotNum2 = rand(1, 9);
session()->set('forgot_captcha_answer', $forgotNum1 + $forgotNum2);
$forgotCaptchaQuestion = "{$forgotNum1} + {$forgotNum2}";
?>
<div class="auth-topbar">
    <a href="<?= site_url('/') ?>" class="d-inline-flex align-items-center gap-10 text-decoration-none">
        <img src="<?= base_url('assets/dashboard/images/logo-icon.png') ?>" alt="BegawiPengadaan" width="36" height="36" class="rounded-3 shadow-xs">
        <span>
            <span class="auth-brand-text">BegawiPengadaan</span>
            <span class="auth-brand-subtext">Pemerintah Provinsi Lampung</span>
        </span>
    </a>
    <a href="<?= site_url('/') ?>" class="auth-home-pill">
        <iconify-icon icon="solar:home-2-linear"></iconify-icon>
        <span>Beranda</span>
    </a>
</div>

<div class="d-flex align-items-start gap-12 mb-20">
    <span class="w-48-px h-48-px rounded-3 bg-primary-50 border border-primary-100 text-primary-600 d-inline-flex align-items-center justify-content-center flex-shrink-0">
        <iconify-icon icon="solar:key-minimalistic-square-bold" class="text-2xl"></iconify-icon>
    </span>
    <div>
        <h4 class="mb-4 fw-bold text-primary-light"><?= esc($pageTitle ?? 'Lupa Kata Sandi') ?></h4>
        <p class="mb-0 text-secondary-light text-sm"><?= esc($pageDescription ?? 'Masukkan alamat email akun Anda untuk menerima tautan pemulihan kata sandi.') ?></p>
    </div>
</div>

<!-- Alur Pemulihan 3 Langkah -->
<div class="row g-2 mb-20">
    <div class="col-4">
        <div class="p-10 bg-neutral-50 border border-neutral-200 radius-10 text-center h-100">
            <span class="badge bg-primary-600 text-white rounded-circle mb-4">1</span>
            <div class="text-2xs fw-semibold text-primary-light">Isi Email Akun</div>
        </div>
    </div>
    <div class="col-4">
        <div class="p-10 bg-neutral-50 border border-neutral-200 radius-10 text-center h-100">
            <span class="badge bg-primary-600 text-white rounded-circle mb-4">2</span>
            <div class="text-2xs fw-semibold text-primary-light">Cek Tautan (1 Jam)</div>
        </div>
    </div>
    <div class="col-4">
        <div class="p-10 bg-neutral-50 border border-neutral-200 radius-10 text-center h-100">
            <span class="badge bg-primary-600 text-white rounded-circle mb-4">3</span>
            <div class="text-2xs fw-semibold text-primary-light">Buat Sandi Baru</div>
        </div>
    </div>
</div>

<!-- Flash Alerts -->
<?php if ($success = session()->getFlashdata('message') ?: session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-20 radius-8 py-12 px-16" role="alert">
        <iconify-icon icon="solar:check-circle-bold" class="text-xl text-success-main flex-shrink-0"></iconify-icon>
        <div class="flex-grow-1 text-sm"><?= esc($success) ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($error = session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center gap-2 mb-20 radius-8 py-12 px-16" role="alert">
        <iconify-icon icon="solar:danger-triangle-bold" class="text-xl text-danger-main flex-shrink-0"></iconify-icon>
        <div class="flex-grow-1 text-sm"><?= esc($error) ?></div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<?php if ($errors = session()->getFlashdata('errors')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-20 radius-8 py-12 px-16" role="alert">
        <div class="d-flex align-items-center gap-2 mb-1">
            <iconify-icon icon="solar:danger-circle-bold" class="text-xl text-danger-main flex-shrink-0"></iconify-icon>
            <strong class="text-sm">Kendala Validasi Email:</strong>
        </div>
        <ul class="mb-0 ps-20 text-xs">
            <?php foreach ((array) $errors as $err): ?>
                <li><?= esc($err) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<form action="<?= site_url('dashboard/lupa-kata-sandi') ?>" method="post">
    <?= csrf_field() ?>

    <!-- Honeypot Anti-Bot Field -->
    <div style="display:none !important;" aria-hidden="true">
        <input type="text" name="website_url" tabindex="-1" autocomplete="off" value="">
    </div>

    <div class="mb-20">
        <label class="form-label fw-semibold text-primary-light text-sm mb-8" for="reset-email">Alamat Email Terdaftar</label>
        <div class="icon-field">
            <span class="icon top-50 translate-middle-y">
                <iconify-icon icon="solar:letter-bold" class="text-lg text-secondary-light"></iconify-icon>
            </span>
            <input
                type="email"
                class="form-control h-56-px bg-neutral-50 radius-12 ps-48"
                id="reset-email"
                name="email"
                value="<?= esc(old('email')) ?>"
                placeholder="nama@email.com"
                autocomplete="email"
                required>
        </div>
    </div>

    <!-- Simple Math Captcha Anti-Spam -->
    <div class="auth-captcha-box mb-20">
        <div class="d-flex align-items-center justify-content-between mb-10">
            <label class="form-label fw-semibold text-primary-light text-xs mb-0 d-flex align-items-center gap-1" for="forgot-captcha">
                <iconify-icon icon="solar:shield-check-bold" class="text-primary-600 text-base"></iconify-icon>
                <span>Verifikasi Keamanan (Captcha) <span class="text-danger">*</span></span>
            </label>
            <span class="text-2xs text-secondary-light">Anti-Bot</span>
        </div>
        <div class="d-flex align-items-stretch gap-10">
            <div class="auth-captcha-equation" aria-label="Soal captcha matematika">
                <?= $forgotCaptchaQuestion ?> = ?
            </div>
            <div class="icon-field flex-grow-1">
                <span class="icon top-50 translate-middle-y">
                    <iconify-icon icon="solar:calculator-bold" class="text-lg text-secondary-light"></iconify-icon>
                </span>
                <input
                    type="number"
                    inputmode="numeric"
                    class="form-control h-48-px bg-white radius-10 ps-48 font-monospace fw-semibold"
                    id="forgot-captcha"
                    name="captcha_answer"
                    placeholder="Hasil penjumlahan..."
                    autocomplete="off"
                    required>
            </div>
        </div>
        <small class="text-secondary-light text-2xs d-block mt-8">Tautan reset bersifat sekali pakai dan berlaku selama <strong>1 jam</strong>.</small>
    </div>

    <button type="submit" data-loading-text="Memproses Permintaan..." class="btn btn-primary auth-submit-btn text-sm fw-semibold px-12 py-16 w-100 radius-12 d-flex align-items-center justify-content-center gap-2 shadow-sm">
        <span>Kirim Tautan Pemulihan</span>
        <iconify-icon icon="solar:plain-bold" class="text-lg"></iconify-icon>
    </button>

    <div class="mt-24 pt-16 border-top border-neutral-100 d-flex flex-wrap align-items-center justify-content-between gap-2 text-xs text-secondary-light">
        <span>Ingat kata sandi? <a href="<?= site_url('dashboard/masuk') ?>" class="text-primary-600 fw-bold">Masuk Sekarang</a></span>
        <a href="<?= site_url('dashboard/daftar') ?>" class="text-primary-600 fw-semibold">Daftar Akun Baru</a>
    </div>

</form>
<?= $this->endSection() ?>
