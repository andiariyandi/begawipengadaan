<?= $this->extend('dashboard/auth/layouts/auth') ?>

<?= $this->section('content') ?>
<div class="mb-32">
    <a href="<?= site_url('/') ?>" class="mb-24 d-inline-block text-decoration-none">
        <span class="auth-brand-text">BegawiPengadaan</span>
        <span class="auth-brand-subtext">Pemerintah Provinsi Lampung</span>
    </a>

    <h4 class="mb-8 fw-bold text-primary-light"><?= esc($pageTitle ?? 'Status Akun Pengguna') ?></h4>
    <p class="mb-0 text-secondary-light text-sm"><?= esc($pageDescription ?? 'Informasi tahapan dan status verifikasi akun Anda di platform BegawiPengadaan.') ?></p>
</div>

<!-- Flash Alerts -->
<?php if ($message = session()->getFlashdata('message') ?: session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show d-flex align-items-center gap-2 mb-20 radius-8 py-12 px-16" role="alert">
        <iconify-icon icon="solar:check-circle-bold" class="text-xl text-success-main flex-shrink-0"></iconify-icon>
        <div class="flex-grow-1 text-sm"><?= esc($message) ?></div>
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

<?php if (! empty($user)): ?>
    <?php
    $status = $user['account_status'] ?? 'draft';
    $badgeClass = match ($status) {
        'active' => 'bg-success-50 text-success-main border border-success-subtle',
        'pending_verification', 'submitted', 'draft' => 'bg-warning-50 text-warning-main border border-warning-subtle',
        'revision_required' => 'bg-info-50 text-info-main border border-info-subtle',
        'rejected', 'inactive', 'suspended', 'archived' => 'bg-danger-50 text-danger-main border border-danger-subtle',
        default => 'bg-neutral-100 text-neutral-600 border border-neutral-300',
    };
    $statusLabel = match ($status) {
        'active' => 'Akun Aktif',
        'pending_verification' => 'Menunggu Verifikasi',
        'submitted' => 'Telah Diajukan',
        'draft' => 'Draft Pendaftaran',
        'revision_required' => 'Perlu Perbaikan Data',
        'rejected' => 'Pendaftaran Ditolak',
        'inactive' => 'Akun Tidak Aktif',
        'suspended' => 'Akun Ditangguhkan',
        'archived' => 'Akun Diarsipkan',
        default => ucfirst(str_replace('_', ' ', (string) $status)),
    };
    $statusDesc = match ($status) {
        'active' => 'Akun Anda telah berstatus aktif. Anda dapat langsung masuk untuk menggunakan fitur pembelajaran, sertifikasi, dan layanan pengadaan.',
        'pending_verification', 'submitted', 'draft' => 'Pendaftaran akun Anda telah tersimpan dan sedang menunggu peninjauan oleh tim Operator / Administrator Biro Pengadaan Barang dan Jasa Provinsi Lampung.',
        'revision_required' => 'Terdapat data profil pendaftaran yang memerlukan perbaikan. Silakan periksa pesan petunjuk atau hubungi tim bantuan.',
        'rejected' => 'Mohon maaf, permohonan pendaftaran akun Anda belum dapat disetujui. Hubungi administrator layanan untuk informasi lebih lanjut.',
        'inactive', 'suspended' => 'Akun Anda dinonaktifkan sementara. Silakan hubungi administrator bila Anda membutuhkan akses.',
        default => 'Status akun Anda saat ini: ' . $status . '.',
    };
    ?>

    <div class="card border border-neutral-200 radius-12 p-24 mb-24 bg-neutral-50 shadow-none">
        <div class="d-flex align-items-center justify-content-between mb-16 pb-12 border-bottom">
            <span class="text-secondary-light text-sm">Nama Akun:</span>
            <strong class="text-primary-light"><?= esc($user['name'] ?? $user['username'] ?? '-') ?></strong>
        </div>
        <div class="d-flex align-items-center justify-content-between mb-16 pb-12 border-bottom">
            <span class="text-secondary-light text-sm">Alamat Email:</span>
            <span class="text-primary-light fw-medium text-sm"><?= esc($user['email'] ?? '-') ?></span>
        </div>
        <div class="d-flex align-items-center justify-content-between mb-16">
            <span class="text-secondary-light text-sm">Status Saat Ini:</span>
            <span class="badge px-12 py-6 radius-8 fw-semibold text-xs <?= $badgeClass ?>"><?= esc($statusLabel) ?></span>
        </div>
        <div class="p-16 bg-base border border-neutral-200 radius-8">
            <p class="text-xs text-secondary-light mb-0 lh-base"><?= esc($statusDesc) ?></p>
        </div>

        <?php
        $verNote = trim((string) (($verification['reason'] ?? '') ?: ($verification['notes'] ?? '') ?: ($user['status_reason'] ?? '')));
        ?>
        <?php if ($verNote !== '' && in_array($status, ['revision_required', 'rejected', 'suspended'], true)): ?>
            <div class="mt-16 p-14 radius-8 border <?= $status === 'revision_required' ? 'bg-warning-50 border-warning-200' : 'bg-danger-50 border-danger-200' ?>">
                <div class="text-xs fw-bold mb-1 <?= $status === 'revision_required' ? 'text-warning-main' : 'text-danger-main' ?>">
                    <iconify-icon icon="solar:chat-line-bold" class="align-middle me-1"></iconify-icon>
                    Catatan Verifikator / Administrator:
                </div>
                <div class="text-xs text-primary-light lh-base"><?= nl2br(esc($verNote)) ?></div>
            </div>
        <?php endif; ?>
    </div>

    <?php if ($status === 'revision_required' && session()->get('revision_user_id')): ?>
        <div class="card border border-warning-200 radius-12 p-20 mb-24 bg-white shadow-none">
            <h6 class="text-sm fw-bold text-primary-light mb-6 d-flex align-items-center gap-2">
                <iconify-icon icon="solar:pen-new-square-bold" class="text-warning-main text-lg"></iconify-icon>
                <span>Perbaiki Data &amp; Ajukan Verifikasi Ulang</span>
            </h6>
            <p class="text-xs text-secondary-light mb-16">Perbarui data kontak atau alamat ringkas sesuai catatan di atas, lalu kirim ulang untuk ditinjau Operator/Admin.</p>
            <form action="<?= site_url('dashboard/status-akun/ajukan-revisi') ?>" method="post">
                <?= csrf_field() ?>
                <div class="mb-12">
                    <label class="form-label fw-semibold text-xs text-primary-light mb-6" for="rev-name">Nama Lengkap <span class="text-danger">*</span></label>
                    <input type="text" id="rev-name" name="name" class="form-control radius-8" value="<?= esc((string) old('name', $user['name'] ?? '')) ?>" required>
                </div>
                <div class="mb-12">
                    <label class="form-label fw-semibold text-xs text-primary-light mb-6" for="rev-phone">No. Telepon / WhatsApp</label>
                    <input type="tel" id="rev-phone" name="phone" class="form-control radius-8" value="<?= esc((string) old('phone', $user['phone'] ?? '')) ?>">
                </div>
                <div class="mb-12">
                    <label class="form-label fw-semibold text-xs text-primary-light mb-6" for="rev-address">Alamat Domisili Ringkas</label>
                    <textarea id="rev-address" name="address_line" rows="2" class="form-control radius-8"><?= esc((string) old('address_line', $userProfile['address_line'] ?? '')) ?></textarea>
                </div>
                <div class="mb-16">
                    <label class="form-label fw-semibold text-xs text-primary-light mb-6" for="rev-reply">Penjelasan / Klarifikasi Perbaikan <span class="text-danger">*</span></label>
                    <textarea id="rev-reply" name="revision_reply" rows="2" class="form-control radius-8" placeholder="Jelaskan data yang sudah Anda perbaiki atau klarifikasi kepada verifikator..." required><?= esc((string) old('revision_reply')) ?></textarea>
                </div>
                <button type="submit" class="btn btn-warning-600 text-white text-sm fw-semibold w-100 py-12 radius-10 d-flex align-items-center justify-content-center gap-2">
                    <iconify-icon icon="solar:plain-bold"></iconify-icon>
                    <span>Kirim Ulang Pengajuan Verifikasi</span>
                </button>
            </form>
        </div>
    <?php endif; ?>
<?php else: ?>
    <div class="alert alert-neutral mb-24 p-16 radius-8 text-center text-sm text-secondary-light">
        Silakan masuk terlebih dahulu untuk memeriksa status akun Anda.
    </div>
<?php endif; ?>

<div class="d-flex gap-12">
    <a href="<?= site_url('/') ?>" class="btn btn-outline-neutral-300 text-sm px-12 py-14 w-50 radius-12 text-center text-secondary-light d-flex align-items-center justify-content-center gap-1">
        <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
        <span>Beranda</span>
    </a>
    <a href="<?= site_url('dashboard/masuk') ?>" class="btn btn-primary text-sm fw-semibold px-12 py-14 w-50 radius-12 text-center d-flex align-items-center justify-content-center gap-1 shadow-sm">
        <span>Ke Halaman Masuk</span>
        <iconify-icon icon="solar:login-2-bold"></iconify-icon>
    </a>
</div>
<?= $this->endSection() ?>