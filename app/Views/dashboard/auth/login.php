<?= $this->extend('dashboard/auth/layouts/auth') ?>

<?= $this->section('content') ?>
<?php
$loginNum1 = rand(2, 9);
$loginNum2 = rand(1, 9);
session()->set('login_captcha_answer', $loginNum1 + $loginNum2);
$loginCaptchaQuestion = "{$loginNum1} + {$loginNum2}";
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

<div class="auth-mode-tabs" role="tablist" aria-label="Navigasi Autentikasi">
    <a href="<?= site_url('dashboard/masuk') ?>" class="auth-mode-tab is-active" aria-current="page">
        <iconify-icon icon="solar:login-2-bold"></iconify-icon>
        <span>Masuk</span>
    </a>
    <a href="<?= site_url('dashboard/daftar') ?>" class="auth-mode-tab">
        <iconify-icon icon="solar:user-plus-bold"></iconify-icon>
        <span>Daftar Akun Baru</span>
    </a>
</div>

<div class="mb-24">
    <h4 class="mb-6 fw-bold text-primary-light"><?= esc($pageTitle ?? 'Masuk ke Akun Anda') ?></h4>
    <p class="mb-0 text-secondary-light text-sm"><?= esc($pageDescription ?? 'Silakan masukkan email dan kata sandi Anda untuk mengakses portal dan ruang belajar.') ?></p>
</div>

<!-- Flash Feedback Messages -->
<?php if ($success = session()->getFlashdata('success') ?: session()->getFlashdata('message')): ?>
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
            <strong class="text-sm">Kendala Validasi Masuk:</strong>
        </div>
        <ul class="mb-0 ps-20 text-xs">
            <?php foreach ((array) $errors as $err): ?>
                <li><?= esc($err) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<form action="<?= site_url('dashboard/masuk') ?>" method="post">
    <?= csrf_field() ?>

    <!-- Honeypot Anti-Bot Field -->
    <div style="display:none !important;" aria-hidden="true">
        <input type="text" name="website_url" tabindex="-1" autocomplete="off" value="">
    </div>

    <div class="mb-20">
        <label class="form-label fw-semibold text-primary-light text-sm mb-8" for="login-email">Alamat Email</label>
        <div class="icon-field">
            <span class="icon top-50 translate-middle-y">
                <iconify-icon icon="solar:letter-bold" class="text-lg text-secondary-light"></iconify-icon>
            </span>
            <input
                type="email"
                class="form-control h-56-px bg-neutral-50 radius-12 ps-48"
                id="login-email"
                name="email"
                value="<?= esc(old('email')) ?>"
                placeholder="nama@email.com"
                autocomplete="email"
                required>
        </div>
    </div>

    <div class="mb-20">
        <div class="d-flex align-items-center justify-content-between mb-8">
            <label class="form-label fw-semibold text-primary-light text-sm mb-0" for="login-password">Kata Sandi</label>
            <a href="<?= site_url('dashboard/lupa-kata-sandi') ?>" class="text-primary-600 text-xs fw-semibold">Lupa kata sandi?</a>
        </div>
        <div class="position-relative">
            <div class="icon-field">
                <span class="icon top-50 translate-middle-y">
                    <iconify-icon icon="solar:lock-password-bold" class="text-lg text-secondary-light"></iconify-icon>
                </span>
                <input
                    type="password"
                    class="form-control h-56-px bg-neutral-50 radius-12 ps-48 pe-48"
                    id="login-password"
                    name="password"
                    placeholder="Masukkan kata sandi Anda"
                    autocomplete="current-password"
                    required>
            </div>
            <span
                class="toggle-password ri-eye-line cursor-pointer position-absolute end-0 top-50 translate-middle-y me-16 text-secondary-light"
                role="button"
                tabindex="0"
                aria-label="Tampilkan atau sembunyikan kata sandi"
                data-toggle="#login-password"
                title="Tampilkan / Sembunyikan Kata Sandi"></span>
        </div>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-20">
        <div class="form-check style-check d-flex align-items-center gap-2">
            <input class="form-check-input border border-neutral-300" type="checkbox" value="1" id="remember" name="remember" <?= old('remember') ? 'checked' : '' ?>>
            <label class="form-check-label text-sm text-secondary-light" for="remember">Ingat sesi saya</label>
        </div>
        <span class="text-2xs text-secondary-light d-inline-flex align-items-center gap-1">
            <iconify-icon icon="solar:shield-check-linear" class="text-success-main"></iconify-icon>
            Sesi Terenkripsi
        </span>
    </div>

    <!-- Simple Math Captcha Anti-Spam -->
    <div class="auth-captcha-box mb-24">
        <div class="d-flex align-items-center justify-content-between mb-10">
            <label class="form-label fw-semibold text-primary-light text-xs mb-0 d-flex align-items-center gap-1" for="login-captcha">
                <iconify-icon icon="solar:shield-check-bold" class="text-primary-600 text-base"></iconify-icon>
                <span>Verifikasi Keamanan (Captcha) <span class="text-danger">*</span></span>
            </label>
            <span class="text-2xs text-secondary-light">Anti-Bot</span>
        </div>
        <div class="d-flex align-items-stretch gap-10">
            <div class="auth-captcha-equation" aria-label="Soal captcha matematika">
                <?= $loginCaptchaQuestion ?> = ?
            </div>
            <div class="icon-field flex-grow-1">
                <span class="icon top-50 translate-middle-y">
                    <iconify-icon icon="solar:calculator-bold" class="text-lg text-secondary-light"></iconify-icon>
                </span>
                <input
                    type="number"
                    inputmode="numeric"
                    class="form-control h-48-px bg-white radius-10 ps-48 font-monospace fw-semibold"
                    id="login-captcha"
                    name="captcha_answer"
                    placeholder="Hasil penjumlahan..."
                    autocomplete="off"
                    required>
            </div>
        </div>
        <small class="text-secondary-light text-2xs d-block mt-8">Hitung penjumlahan angka di sebelah kiri. Kuota blokir hanya dihitung bila kata sandi keliru.</small>
    </div>

    <button type="submit" data-loading-text="Memverifikasi Akun..." class="btn btn-primary auth-submit-btn text-sm fw-semibold px-12 py-16 w-100 radius-12 d-flex align-items-center justify-content-center gap-2 shadow-sm">
        <span>Masuk ke Portal</span>
        <iconify-icon icon="solar:login-2-bold" class="text-lg"></iconify-icon>
    </button>

    <div class="mt-24 pt-16 border-top border-neutral-100 d-flex flex-wrap align-items-center justify-content-between gap-2 text-xs text-secondary-light">
        <span>Belum punya akun? <a href="<?= site_url('dashboard/daftar') ?>" class="text-primary-600 fw-bold">Daftar sekarang</a></span>
        <a href="<?= site_url('dashboard/status-akun') ?>" class="text-secondary-light fw-semibold d-inline-flex align-items-center gap-1">
            <iconify-icon icon="solar:info-circle-linear"></iconify-icon>
            <span>Cek Status Akun</span>
        </a>
    </div>

</form>
<?= $this->endSection() ?>
