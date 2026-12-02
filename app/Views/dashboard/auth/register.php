<?= $this->extend('dashboard/auth/layouts/auth') ?>

<?= $this->section('containerClass') ?>max-w-634-px<?= $this->endSection() ?>

<?= $this->section('content') ?>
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
    <a href="<?= site_url('dashboard/masuk') ?>" class="auth-mode-tab">
        <iconify-icon icon="solar:login-2-bold"></iconify-icon>
        <span>Masuk</span>
    </a>
    <a href="<?= site_url('dashboard/daftar') ?>" class="auth-mode-tab is-active" aria-current="page">
        <iconify-icon icon="solar:user-plus-bold"></iconify-icon>
        <span>Daftar Akun Baru</span>
    </a>
</div>

<div class="mb-20">
    <h4 class="mb-6 fw-bold text-primary-light"><?= esc($pageTitle ?? 'Buat Akun BegawiPengadaan') ?></h4>
    <p class="mb-0 text-secondary-light text-sm"><?= esc($pageDescription ?? 'Langkah 1 dari 4 — Daftarkan data akun dasar dan pilih tipe profil Anda.') ?></p>
</div>

<?= view('dashboard/auth/components/register_steps', [
    'currentStep' => $currentStep ?? 1,
    'currentKey'  => $currentKey ?? 'akun',
]) ?>

<?php $registrationData = $registrationData ?? []; ?>

<!-- Flash Alerts -->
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
            <strong class="text-sm">Kendala Validasi Pendaftaran:</strong>
        </div>
        <ul class="mb-0 ps-20 text-xs">
            <?php foreach ((array) $errors as $err): ?>
                <li><?= esc($err) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
<?php endif; ?>

<form action="<?= site_url('dashboard/daftar') ?>" method="post" class="auth-register-form">
    <?= csrf_field() ?>

    <div class="row g-3 mb-16">
        <div class="col-md-6">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8" for="full_name">Nama Lengkap <span class="text-danger">*</span></label>
            <div class="icon-field">
                <span class="icon top-50 translate-middle-y">
                    <iconify-icon icon="solar:user-bold" class="text-lg text-secondary-light"></iconify-icon>
                </span>
                <input
                    type="text"
                    class="form-control h-52-px bg-neutral-50 radius-12 ps-48"
                    id="full_name"
                    name="full_name"
                    value="<?= esc(old('full_name', $registrationData['full_name'] ?? '')) ?>"
                    placeholder="Nama sesuai identitas"
                    autocomplete="name"
                    required>
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8" for="username">Username Akun <span class="text-danger">*</span></label>
            <div class="icon-field">
                <span class="icon top-50 translate-middle-y">
                    <iconify-icon icon="solar:user-id-bold" class="text-lg text-secondary-light"></iconify-icon>
                </span>
                <input
                    type="text"
                    class="form-control h-52-px bg-neutral-50 radius-12 ps-48"
                    id="username"
                    name="username"
                    value="<?= esc(old('username', $registrationData['username'] ?? '')) ?>"
                    placeholder="Huruf, angka, titik, _"
                    autocomplete="username"
                    required>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-16">
        <div class="col-md-6">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8" for="email">Alamat Email <span class="text-danger">*</span></label>
            <div class="icon-field">
                <span class="icon top-50 translate-middle-y">
                    <iconify-icon icon="solar:letter-bold" class="text-lg text-secondary-light"></iconify-icon>
                </span>
                <input
                    type="email"
                    class="form-control h-52-px bg-neutral-50 radius-12 ps-48"
                    id="email"
                    name="email"
                    value="<?= esc(old('email', $registrationData['email'] ?? '')) ?>"
                    placeholder="nama@email.com"
                    autocomplete="email"
                    required>
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8" for="phone">Nomor Telepon / WhatsApp <span class="text-danger">*</span></label>
            <div class="icon-field">
                <span class="icon top-50 translate-middle-y">
                    <iconify-icon icon="solar:phone-bold" class="text-lg text-secondary-light"></iconify-icon>
                </span>
                <input
                    type="tel"
                    class="form-control h-52-px bg-neutral-50 radius-12 ps-48"
                    id="phone"
                    name="phone"
                    value="<?= esc(old('phone', $registrationData['phone'] ?? '')) ?>"
                    placeholder="081234567890"
                    autocomplete="tel"
                    required>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-16">
        <div class="col-md-6">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8" for="register-password">Kata Sandi <span class="text-danger">*</span></label>
            <div class="position-relative">
                <div class="icon-field">
                    <span class="icon top-50 translate-middle-y">
                        <iconify-icon icon="solar:lock-password-bold" class="text-lg text-secondary-light"></iconify-icon>
                    </span>
                    <input
                        type="password"
                        class="form-control h-52-px bg-neutral-50 radius-12 ps-48 pe-48"
                        id="register-password"
                        name="password"
                        placeholder="Minimal 12 karakter"
                        autocomplete="new-password"
                        required>
                </div>
                <span
                    class="toggle-password ri-eye-line cursor-pointer position-absolute end-0 top-50 translate-middle-y me-16 text-secondary-light"
                    role="button"
                    tabindex="0"
                    aria-label="Tampilkan atau sembunyikan kata sandi"
                    data-toggle="#register-password"
                    title="Tampilkan / Sembunyikan Kata Sandi"></span>
            </div>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold text-primary-light text-sm mb-8" for="register-password-confirmation">Konfirmasi Kata Sandi <span class="text-danger">*</span></label>
            <div class="position-relative">
                <div class="icon-field">
                    <span class="icon top-50 translate-middle-y">
                        <iconify-icon icon="solar:lock-password-bold" class="text-lg text-secondary-light"></iconify-icon>
                    </span>
                    <input
                        type="password"
                        class="form-control h-52-px bg-neutral-50 radius-12 ps-48 pe-48"
                        id="register-password-confirmation"
                        name="password_confirmation"
                        placeholder="Ketik ulang kata sandi"
                        autocomplete="new-password"
                        required>
                </div>
                <span
                    class="toggle-password ri-eye-line cursor-pointer position-absolute end-0 top-50 translate-middle-y me-16 text-secondary-light"
                    role="button"
                    tabindex="0"
                    aria-label="Tampilkan atau sembunyikan konfirmasi kata sandi"
                    data-toggle="#register-password-confirmation"
                    title="Tampilkan / Sembunyikan Kata Sandi"></span>
            </div>
        </div>
    </div>

    <!-- Live Password Requirement Checklist -->
    <div class="p-16 bg-neutral-50 border border-neutral-200 radius-12 mb-20">
        <div class="d-flex align-items-center justify-content-between gap-2 mb-8">
            <span class="text-xs fw-bold text-primary-light d-flex align-items-center gap-1">
                <iconify-icon icon="solar:shield-check-bold" class="text-primary-600 text-base"></iconify-icon>
                <span>Kekuatan Kata Sandi:</span>
            </span>
            <span id="regPwStrengthBadge" class="badge bg-neutral-200 text-secondary-light text-2xs px-8 py-2 radius-4">Belum Diisi</span>
        </div>
        <div class="progress mb-10" style="height: 5px; background: #e2e8f0;">
            <div id="regPwStrengthBar" class="progress-bar bg-danger" role="progressbar" style="width: 0%; transition: width .25s ease;"></div>
        </div>
        <div class="d-flex flex-wrap gap-x-16 gap-y-6">
            <span class="auth-pw-rule" data-pw-rule="len"><i class="ri-checkbox-blank-circle-line"></i> Min. 12 karakter</span>
            <span class="auth-pw-rule" data-pw-rule="upper"><i class="ri-checkbox-blank-circle-line"></i> Huruf besar (A-Z)</span>
            <span class="auth-pw-rule" data-pw-rule="lower"><i class="ri-checkbox-blank-circle-line"></i> Huruf kecil (a-z)</span>
            <span class="auth-pw-rule" data-pw-rule="digit"><i class="ri-checkbox-blank-circle-line"></i> Angka (0-9)</span>
            <span class="auth-pw-rule" data-pw-rule="sym"><i class="ri-checkbox-blank-circle-line"></i> Simbol (_ ! @ # $...)</span>
            <span class="auth-pw-rule" data-pw-rule="match"><i class="ri-checkbox-blank-circle-line"></i> Konfirmasi cocok</span>
        </div>
    </div>

    <div class="mb-24">
        <label class="form-label fw-semibold text-primary-light text-sm mb-8" for="profile-type">Tipe Profil Pengguna</label>
        <?php $selType = old('profile_type', $registrationData['profile_type'] ?? ''); ?>
        <div class="row g-2 mb-10" id="profileTypeVisualGrid">
            <?php
            $typeCards = [
                'asn'      => ['icon' => 'solar:buildings-2-bold', 'title' => 'ASN / Aparatur', 'desc' => 'PNS, PPPK, Pemprov, Pemda & K/L'],
                'provider' => ['icon' => 'solar:shop-2-bold', 'title' => 'Penyedia / Vendor', 'desc' => 'PT, CV, Koperasi & UMKM'],
                'academic' => ['icon' => 'solar:square-academic-cap-bold', 'title' => 'Akademisi', 'desc' => 'Dosen, Peneliti & Praktisi'],
                'public'   => ['icon' => 'solar:users-group-rounded-bold', 'title' => 'Masyarakat Umum', 'desc' => 'Mahasiswa & Pemerhati PBJ'],
            ];
            foreach ($typeCards as $tKey => $tMeta):
            ?>
                <div class="col-6">
                    <button type="button" class="auth-profile-card w-100 <?= $selType === $tKey ? 'is-selected' : '' ?>" data-profile-card="<?= esc($tKey) ?>">
                        <iconify-icon icon="solar:check-circle-bold" class="auth-profile-check text-base"></iconify-icon>
                        <div class="d-flex align-items-center gap-2 mb-2 pe-16">
                            <iconify-icon icon="<?= esc($tMeta['icon']) ?>" class="text-primary-600 text-lg flex-shrink-0"></iconify-icon>
                            <strong class="text-xs text-primary-light"><?= esc($tMeta['title']) ?></strong>
                        </div>
                        <span class="d-block text-secondary-light" style="font-size: 11px; line-height: 1.35;"><?= esc($tMeta['desc']) ?></span>
                    </button>
                </div>
            <?php endforeach; ?>
        </div>
        <select class="form-select h-52-px bg-neutral-50 radius-12" name="profile_type" id="profile-type" required>
            <option value="">-- Pilih Tipe Profil Pendaftar --</option>
            <option value="asn" <?= $selType === 'asn' ? 'selected' : '' ?>>Aparatur Sipil Negara (ASN)</option>
            <option value="provider" <?= $selType === 'provider' ? 'selected' : '' ?>>Penyedia Barang / Jasa (Vendor)</option>
            <option value="academic" <?= $selType === 'academic' ? 'selected' : '' ?>>Akademisi / Peneliti / Mahasiswa</option>
            <option value="public" <?= $selType === 'public' ? 'selected' : '' ?>>Masyarakat Umum / Pemerhati Pengadaan</option>
        </select>
    </div>

    <button type="submit" data-loading-text="Menyimpan Langkah 1..." class="btn btn-primary auth-submit-btn text-sm fw-semibold px-12 py-16 w-100 radius-12 d-flex align-items-center justify-content-center gap-2 shadow-sm">
        <span>Lanjut ke Langkah 2: Wilayah Domisili</span>
        <iconify-icon icon="solar:arrow-right-linear" class="text-lg"></iconify-icon>
    </button>

    <div class="mt-20 pt-16 border-top border-neutral-100 text-center text-xs text-secondary-light">
        Sudah memiliki akun terdaftar?
        <a href="<?= site_url('dashboard/masuk') ?>" class="text-primary-600 fw-bold ms-1">Masuk ke Akun</a>
    </div>
</form>

<?= $this->endSection() ?>

<?= $this->section('pageScripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const pw = document.getElementById('register-password');
    const pwConfirm = document.getElementById('register-password-confirmation');
    const bar = document.getElementById('regPwStrengthBar');
    const badge = document.getElementById('regPwStrengthBadge');

    const updatePwState = () => {
        const val = pw ? pw.value : '';
        const cf  = pwConfirm ? pwConfirm.value : '';
        const checks = {
            len: val.length >= 12,
            upper: /[A-Z]/.test(val),
            lower: /[a-z]/.test(val),
            digit: /\d/.test(val),
            sym: /[^A-Za-z0-9\s]/.test(val),
            match: val.length > 0 && val === cf
        };
        let score = 0;
        ['len', 'upper', 'lower', 'digit', 'sym'].forEach(k => { if (checks[k]) score++; });
        Object.entries(checks).forEach(([key, ok]) => {
            const el = document.querySelector('[data-pw-rule="' + key + '"]');
            if (!el) return;
            el.classList.toggle('is-met', ok);
            const icon = el.querySelector('i');
            if (icon) icon.className = ok ? 'ri-checkbox-circle-fill' : 'ri-checkbox-blank-circle-line';
        });
        if (bar && badge) {
            const pct = val.length === 0 ? 0 : Math.max(15, score * 20);
            bar.style.width = pct + '%';
            bar.className = 'progress-bar ' + (score <= 2 ? 'bg-danger' : (score <= 4 ? 'bg-warning' : 'bg-success'));
            badge.textContent = val.length === 0 ? 'Belum Diisi' : (score <= 2 ? 'Lemah' : (score <= 4 ? 'Cukup Baik' : 'Kuat'));
            badge.className = 'badge text-2xs px-8 py-2 radius-4 ' + (val.length === 0 ? 'bg-neutral-200 text-secondary-light' : (score <= 2 ? 'bg-danger-50 text-danger-main' : (score <= 4 ? 'bg-warning-50 text-warning-main' : 'bg-success-50 text-success-main')));
        }
    };
    pw?.addEventListener('input', updatePwState);
    pwConfirm?.addEventListener('input', updatePwState);
    updatePwState();

    const selectEl = document.getElementById('profile-type');
    const cards = document.querySelectorAll('[data-profile-card]');
    const syncCards = () => {
        const cur = selectEl ? selectEl.value : '';
        cards.forEach(c => c.classList.toggle('is-selected', c.getAttribute('data-profile-card') === cur));
    };
    cards.forEach(card => {
        card.addEventListener('click', () => {
            if (!selectEl) return;
            selectEl.value = card.getAttribute('data-profile-card') || '';
            syncCards();
        });
    });
    selectEl?.addEventListener('change', syncCards);
});
</script>
<?= $this->endSection() ?>