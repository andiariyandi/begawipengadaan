<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$user                 = $user ?? [];
$userRoles            = $userRoles ?? [];
$profile              = $profile ?? [];
$detail               = $detail ?? [];
$profileType          = strtolower((string) ($profileType ?? $user['profile_type'] ?? 'public'));
$userProcurementRoles = $userProcurementRoles ?? [];
$latestRequest        = $latestRequest ?? null;
$requestHistory       = $requestHistory ?? [];
$profileCompleteness  = $profileCompleteness ?? ['percent' => 0, 'filled' => 0, 'total' => 8, 'missing' => []];

$profileTypeLabel = match ($profileType) {
    'asn'      => 'Aparatur Sipil Negara (ASN)',
    'provider' => 'Penyedia Barang/Jasa',
    'academic' => 'Akademisi / Perguruan Tinggi',
    'public'   => 'Masyarakat Umum',
    default    => strtoupper($profileType),
};

$fieldLabels = [
    'username'                => 'Username Akun',
    'email'                   => 'Email Utama',
    'name'                    => 'Nama Lengkap',
    'phone'                   => 'No. HP / WhatsApp',
    'province_code'           => 'Kode Provinsi',
    'regency_code'            => 'Kode Kabupaten/Kota',
    'district_code'           => 'Kode Kecamatan',
    'village_code'            => 'Kode Kelurahan/Desa',
    'address_line'            => 'Alamat Lengkap',
    'origin_type'             => 'Asal Instansi ASN',
    'employee_identifier'     => 'NIP / NIPPPK',
    'employment_status'       => 'Status Kepegawaian',
    'organization_unit_id'    => 'ID OPD Pemprov Lampung',
    'institution_name'        => 'Nama Instansi / Lembaga',
    'unit_name'               => 'Unit Kerja / OPD',
    'position_name'           => 'Jabatan',
    'rank_grade'              => 'Pangkat / Golongan',
    'official_email'          => 'Email Kedinasan',
    'business_name'           => 'Nama Badan Usaha',
    'business_form'           => 'Bentuk Badan Usaha',
    'business_field'          => 'Bidang Usaha',
    'business_identifier'     => 'NIB (Nomor Induk Berusaha)',
    'registrant_position'     => 'Jabatan Pendaftar',
    'responsible_person'      => 'Penanggung Jawab / Direktur',
    'business_email'          => 'Email Perusahaan',
    'business_address'        => 'Alamat Kantor Perusahaan',
    'institution_type'        => 'Jenis Institusi Akademik',
    'role_name'               => 'Peran Akademik',
    'expertise'               => 'Bidang Keahlian',
    'institution_email'       => 'Email Institusi',
    'professional_identifier' => 'NIDN / NIM / NIP',
    'portfolio_url'           => 'Tautan Portofolio / SINTA',
    'national_identifier'     => 'NIK (16 Digit)',
    'occupation_status'       => 'Status Pekerjaan',
    'organization_name'       => 'Organisasi / Komunitas',
    'interest_areas'          => 'Bidang Ketertarikan PBJ',
    'usage_purpose'           => 'Tujuan Penggunaan Portal',
];

$compPct = (int) ($profileCompleteness['percent'] ?? 0);
$emailVerified = ! empty($user['email_verified_at']);
$accountStatusLabel = match ($user['account_status'] ?? 'active') {
    'active'               => 'Aktif Terverifikasi',
    'pending_verification' => 'Menunggu Verifikasi',
    'pending_approval'     => 'Menunggu Approval',
    'revision_required'    => 'Perlu Revisi',
    'suspended'            => 'Ditangguhkan',
    default                => ucwords(str_replace('_', ' ', (string) ($user['account_status'] ?? 'active'))),
};

$roleSummary = ! empty($userRoles)
    ? implode(', ', array_map(static fn($r) => $r['name'] ?? '', $userRoles))
    : 'Peserta';
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($user['name'] ?? 'Profil & Keamanan') ?></h1>
                <p class="wsp-hero__desc">
                    Skema <strong><?= esc($profileTypeLabel) ?></strong> &middot; Kelola identitas akun, domisili berjenjang, data profesi, dan keamanan sandi.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Kelengkapan <strong><?= $compPct ?>%</strong></span>
                    <span class="wsp-hero__metric">Status <strong><?= esc($accountStatusLabel) ?></strong></span>
                    <span class="wsp-hero__metric">Email <strong><?= $emailVerified ? 'Terverifikasi' : 'Belum Verifikasi' ?></strong></span>
                    <span class="wsp-hero__metric">Peran <strong><?= esc($roleSummary) ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.profile.role-requests') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:user-plus-bold-duotone"></iconify-icon>
                    <span>Ajukan Peran</span>
                </a>
                <a href="<?= route_to('workspace.participant.classes') ?>" class="wsp-hero__btn">
                    <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                    <span>Kelas Saya</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Status Permohonan Perubahan Terakhir -->
    <?php if (! empty($latestRequest)): ?>
        <?php
        $reqStatus  = $latestRequest['status'] ?? 'submitted';
        $reqPayload = json_decode((string) ($latestRequest['requested_payload'] ?? '{}'), true) ?: [];
        ?>
        <?php if (in_array($reqStatus, ['submitted', 'in_review'], true)): ?>
            <div class="wsp-prof-banner wsp-prof-banner--pending">
                <span class="rounded-circle bg-warning text-dark d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                    <i class="fas fa-hourglass-half"></i>
                </span>
                <div class="min-w-0 flex-grow-1">
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
                        <strong class="text-dark" style="font-size: 13.5px;">Permohonan Perubahan Profil Menunggu Persetujuan</strong>
                        <span class="badge bg-warning text-dark rounded-pill px-2 py-1" style="font-size: 10.5px;">
                            <?= $reqStatus === 'in_review' ? 'Sedang Ditinjau' : 'Menunggu Approval' ?> &middot; <?= count($reqPayload) ?> field
                        </span>
                    </div>
                    <p class="text-secondary small mb-2">
                        Diajukan <?= date('d M Y, H:i', strtotime($latestRequest['created_at'])) ?> WIB.
                        <?php if (! empty($latestRequest['reason'])): ?>
                            Alasan: <em><?= esc($latestRequest['reason']) ?></em>
                        <?php endif; ?>
                    </p>
                    <?php if (! empty($reqPayload)): ?>
                        <details class="bg-white rounded-3 border p-2 px-3">
                            <summary class="small fw-semibold text-primary" style="cursor: pointer;">Lihat rincian <?= count($reqPayload) ?> atribut yang diajukan</summary>
                            <div class="table-responsive mt-2">
                                <table class="table table-sm mb-0 align-middle small ws-no-datatable" data-ws-enhanced="true">
                                    <thead class="table-light">
                                        <tr><th>Atribut</th><th>Nilai Diajukan</th></tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reqPayload as $k => $v): ?>
                                            <tr>
                                                <td class="fw-semibold text-dark"><?= esc($fieldLabels[$k] ?? ucwords(str_replace('_', ' ', (string) $k))) ?></td>
                                                <td class="font-monospace text-primary"><?= esc(is_array($v) ? implode(', ', $v) : (string) $v) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </details>
                    <?php endif; ?>
                </div>
            </div>
        <?php elseif ($reqStatus === 'revision_required'): ?>
            <div class="wsp-prof-banner wsp-prof-banner--revision">
                <span class="rounded-circle bg-danger-subtle text-danger d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
                    <i class="fas fa-exclamation-circle"></i>
                </span>
                <div class="min-w-0 flex-grow-1">
                    <strong class="text-danger d-block" style="font-size: 13px;">Perbaikan / Revisi Diperlukan</strong>
                    <p class="text-secondary small mb-0">
                        Catatan verifikator: <strong class="text-dark"><?= esc($latestRequest['review_notes'] ?: 'Mohon periksa kembali kevalidan data Anda.') ?></strong>
                    </p>
                </div>
            </div>
        <?php elseif ($reqStatus === 'rejected'): ?>
            <div class="wsp-prof-banner wsp-prof-banner--rejected">
                <span class="rounded-circle bg-secondary-subtle text-secondary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
                    <i class="fas fa-times-circle"></i>
                </span>
                <div class="min-w-0 flex-grow-1">
                    <strong class="text-dark d-block" style="font-size: 13px;">Pengajuan Terakhir Ditolak</strong>
                    <p class="text-secondary small mb-0">
                        Alasan: <em><?= esc($latestRequest['reason'] ?: 'Data tidak sesuai ketentuan.') ?></em> — Anda dapat memperbaiki dan mengajukan ulang di bawah ini.
                    </p>
                </div>
            </div>
        <?php elseif ($reqStatus === 'approved'): ?>
            <div class="wsp-prof-banner wsp-prof-banner--approved">
                <span class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px;">
                    <i class="fas fa-check-circle"></i>
                </span>
                <div class="min-w-0 flex-grow-1 small text-success fw-semibold">
                    Perubahan profil terakhir telah disetujui dan tersinkronisasi pada <?= date('d M Y, H:i', strtotime($latestRequest['applied_at'] ?? $latestRequest['updated_at'])) ?> WIB.
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- 3. Two-Column Seamless Grid -->
    <div class="wsp-ev-grid">
        <!-- Main Left Column -->
        <div class="wsp-ev-main">
            <!-- Unified Section Switcher -->
            <div class="wsp-unified-bar">
                <ul class="nav wsp-tabs" id="wsProfilTabs" role="tablist">
                    <li class="nav-item">
                        <button type="button" class="nav-link active" data-prof-tab="identity">
                            <iconify-icon icon="solar:user-id-bold-duotone"></iconify-icon>
                            <span>Identitas &amp; Domisili</span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" data-prof-tab="spec">
                            <iconify-icon icon="solar:buildings-2-bold-duotone"></iconify-icon>
                            <span>Data <?= esc(match ($profileType) {
                                'asn' => 'Kepegawaian ASN',
                                'provider' => 'Badan Usaha',
                                'academic' => 'Institusi Akademik',
                                default => 'Profesi & Minat',
                            }) ?></span>
                        </button>
                    </li>
                    <li class="nav-item">
                        <button type="button" class="nav-link" data-prof-tab="security">
                            <iconify-icon icon="solar:shield-keyhole-bold-duotone"></iconify-icon>
                            <span>Keamanan &amp; Sandi</span>
                        </button>
                    </li>
                </ul>
            </div>

            <!-- Unified Profile Update Form (Spans Identity + Profession Panes Cleanly) -->
            <form action="<?= route_to('workspace.profile.update') ?>" method="post" id="wsProfileMainForm">
                <?= csrf_field() ?>

                <!-- PANE 1: IDENTITAS & DOMISILI -->
                <section class="wsp-panel" data-prof-pane="identity">
                    <div class="wsp-prof-form-head">
                        <span><i class="fas fa-id-card text-primary me-2"></i>Identitas Akun Dasar</span>
                        <span class="badge bg-light text-secondary border rounded-pill px-2 py-1" style="font-size: 10.5px;">
                            <i class="fas fa-lock me-1"></i>Tipe <?= esc(strtoupper($profileType)) ?>
                        </span>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Nama Lengkap (Beserta Gelar) <span class="text-danger">*</span></label>
                            <input type="text" name="full_name" class="form-control rounded-3" value="<?= esc(old('full_name', $user['name'] ?? '')) ?>" required>
                            <small class="text-muted" style="font-size: 11px;">Dipakai sebagai nama resmi pada E-Sertifikat.</small>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Username Akun <span class="text-danger">*</span></label>
                            <input type="text" name="username" class="form-control rounded-3" value="<?= esc(old('username', $user['username'] ?? '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Alamat Email Utama <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control rounded-3" value="<?= esc(old('email', $user['email'] ?? '')) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Nomor HP / WhatsApp <span class="text-danger">*</span></label>
                            <input type="text" name="phone" class="form-control rounded-3" value="<?= esc(old('phone', $user['phone'] ?? '')) ?>" required placeholder="08xxxxxxxxxx">
                        </div>
                    </div>

                    <div class="wsp-prof-form-head">
                        <span><i class="fas fa-map-marked-alt text-primary me-2"></i>Wilayah &amp; Alamat Domisili</span>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Provinsi</label>
                            <select name="province_code" id="wsProvinceSelect" class="form-select rounded-3">
                                <option value="">-- Pilih Provinsi --</option>
                                <?php foreach ($provinces ?? [] as $p): ?>
                                    <option value="<?= esc($p['kode']) ?>" <?= (old('province_code', $profile['province_code'] ?? '') === $p['kode']) ? 'selected' : '' ?>>
                                        <?= esc($p['nama']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Kabupaten / Kota</label>
                            <select name="regency_code" id="wsRegencySelect" class="form-select rounded-3">
                                <option value="">-- Pilih Kabupaten/Kota --</option>
                                <?php foreach ($regencies ?? [] as $r): ?>
                                    <option value="<?= esc($r['kode']) ?>" <?= (old('regency_code', $profile['regency_code'] ?? '') === $r['kode']) ? 'selected' : '' ?>>
                                        <?= esc($r['nama']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Kecamatan</label>
                            <select name="district_code" id="wsDistrictSelect" class="form-select rounded-3">
                                <option value="">-- Pilih Kecamatan --</option>
                                <?php foreach ($districts ?? [] as $d): ?>
                                    <option value="<?= esc($d['kode']) ?>" <?= (old('district_code', $profile['district_code'] ?? '') === $d['kode']) ? 'selected' : '' ?>>
                                        <?= esc($d['nama']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-dark">Kelurahan / Desa</label>
                            <select name="village_code" id="wsVillageSelect" class="form-select rounded-3">
                                <option value="">-- Pilih Kelurahan/Desa (Opsional) --</option>
                                <?php foreach ($villages ?? [] as $v): ?>
                                    <option value="<?= esc($v['kode']) ?>" <?= (old('village_code', $profile['village_code'] ?? '') === $v['kode']) ? 'selected' : '' ?>>
                                        <?= esc($v['nama']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-dark">Alamat Lengkap Domisili</label>
                            <textarea name="address_line" class="form-control rounded-3" rows="2" placeholder="Nama jalan, nomor rumah, RT/RW, atau kompleks..."><?= esc(old('address_line', $profile['address_line'] ?? '')) ?></textarea>
                        </div>
                    </div>
                </section>

                <!-- PANE 2: DATA PROFESI / SPESIFIK -->
                <section class="wsp-panel d-none" data-prof-pane="spec">
                    <div class="wsp-prof-form-head">
                        <span>
                            <i class="fas fa-briefcase text-primary me-2"></i>
                            <?= esc($profileTypeLabel) ?>
                        </span>
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1" style="font-size: 10.5px;">Tersinkron ke Dashboard</span>
                    </div>

                    <div class="row g-3">
                        <?php if ($profileType === 'asn'): ?>
                            <?php
                            $currentOrigin = old('origin_type', $detail['origin_type'] ?? 'pemprov_lampung');
                            $empRaw = strtolower((string) old('employment_status', $detail['employment_status'] ?? 'pns'));
                            $empNorm = match ($empRaw) {
                                'pppk', 'p3k'        => 'p3k',
                                'non-asn', 'non_asn' => 'non_asn',
                                default              => 'pns',
                            };
                            ?>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Asal Instansi ASN</label>
                                <select name="origin_type" id="wsAsnOriginSelect" class="form-select rounded-3">
                                    <option value="pemprov_lampung" <?= $currentOrigin === 'pemprov_lampung' ? 'selected' : '' ?>>Pemerintah Provinsi Lampung</option>
                                    <option value="pemerintah_daerah_lain" <?= $currentOrigin === 'pemerintah_daerah_lain' ? 'selected' : '' ?>>Pemerintah Kabupaten/Kota / Provinsi Lain</option>
                                    <option value="kementerian_lembaga" <?= $currentOrigin === 'kementerian_lembaga' ? 'selected' : '' ?>>Kementerian / Lembaga Pusat</option>
                                    <option value="bumn_bumd" <?= $currentOrigin === 'bumn_bumd' ? 'selected' : '' ?>>BUMN / BUMD</option>
                                    <option value="pemerintah_desa" <?= $currentOrigin === 'pemerintah_desa' ? 'selected' : '' ?>>Pemerintah Desa</option>
                                    <option value="lainnya" <?= $currentOrigin === 'lainnya' ? 'selected' : '' ?>>Lainnya</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Status Kepegawaian</label>
                                <select name="employment_status" class="form-select rounded-3">
                                    <option value="pns" <?= $empNorm === 'pns' ? 'selected' : '' ?>>PNS (Pegawai Negeri Sipil)</option>
                                    <option value="p3k" <?= $empNorm === 'p3k' ? 'selected' : '' ?>>PPPK (Pegawai Pemerintah dengan Perjanjian Kerja)</option>
                                    <option value="non_asn" <?= $empNorm === 'non_asn' ? 'selected' : '' ?>>Non-ASN / Tenaga Kontrak Kedinasan</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">NIP / NIPPPK</label>
                                <input type="text" name="employee_identifier" class="form-control rounded-3" value="<?= esc(old('employee_identifier', $detail['employee_identifier'] ?? '')) ?>" placeholder="18 digit NIP / NIPPPK">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Pangkat / Golongan Ruang</label>
                                <input type="text" name="rank_grade" class="form-control rounded-3" value="<?= esc(old('rank_grade', $detail['rank_grade'] ?? '')) ?>" placeholder="Contoh: Penata Tk. I (III/d)">
                            </div>
                            <div class="col-12 <?= $currentOrigin === 'pemprov_lampung' ? '' : 'd-none' ?>" id="wsOpdLampungWrap">
                                <label class="form-label small fw-bold text-dark">OPD / Perangkat Daerah Pemprov Lampung</label>
                                <select name="organization_unit_id" class="form-select rounded-3">
                                    <option value="">-- Pilih OPD Pemerintah Provinsi Lampung --</option>
                                    <?php foreach ($organizationUnits ?? [] as $opd): ?>
                                        <option value="<?= (int) $opd['id'] ?>" <?= ((int) old('organization_unit_id', $detail['organization_unit_id'] ?? 0) === (int) $opd['id']) ? 'selected' : '' ?>>
                                            <?= esc($opd['name']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6 <?= $currentOrigin === 'pemprov_lampung' ? 'd-none' : '' ?>" id="wsExternalInstWrap">
                                <label class="form-label small fw-bold text-dark">Nama Instansi Induk</label>
                                <input type="text" name="institution_name" class="form-control rounded-3" value="<?= esc(old('institution_name', $detail['institution_name'] ?? '')) ?>" placeholder="Contoh: Pemkab Lampung Selatan">
                            </div>
                            <div class="col-md-6 <?= $currentOrigin === 'pemprov_lampung' ? 'd-none' : '' ?>" id="wsExternalUnitWrap">
                                <label class="form-label small fw-bold text-dark">Unit Kerja / Satuan Kerja</label>
                                <input type="text" name="unit_name" class="form-control rounded-3" value="<?= esc(old('unit_name', $detail['unit_name'] ?? '')) ?>" placeholder="Contoh: Bagian Pengadaan Barang & Jasa">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Jabatan Struktural / Fungsional</label>
                                <input type="text" name="position_name" class="form-control rounded-3" value="<?= esc(old('position_name', $detail['position_name'] ?? '')) ?>" placeholder="Contoh: Pengelola PBJ Ahli Muda">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Email Kedinasan</label>
                                <input type="email" name="official_email" class="form-control rounded-3" value="<?= esc(old('official_email', $detail['official_email'] ?? '')) ?>" placeholder="nama@lampungprov.go.id">
                            </div>

                        <?php elseif ($profileType === 'provider'): ?>
                            <?php
                            $rawBForm = (string) old('business_form', $detail['business_form'] ?? '');
                            $bFormNorm = match (true) {
                                str_starts_with(strtoupper($rawBForm), 'PT')         => 'PT',
                                str_starts_with(strtoupper($rawBForm), 'CV')         => 'CV',
                                stripos($rawBForm, 'Firma') !== false                => 'Firma',
                                stripos($rawBForm, 'Koperasi') !== false             => 'Koperasi',
                                stripos($rawBForm, 'Perorangan') !== false || str_starts_with(strtoupper($rawBForm), 'UD') => 'Perorangan',
                                $rawBForm === 'Lainnya'                              => 'Lainnya',
                                default                                              => $rawBForm,
                            };
                            ?>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Nama Badan Usaha</label>
                                <input type="text" name="business_name" class="form-control rounded-3" value="<?= esc(old('business_name', $detail['business_name'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Bentuk Badan Usaha</label>
                                <select name="business_form" class="form-select rounded-3">
                                    <option value="">-- Pilih Bentuk Usaha --</option>
                                    <?php foreach ([
                                        'PT'         => 'PT (Perseroan Terbatas)',
                                        'CV'         => 'CV (Commanditaire Vennootschap)',
                                        'Firma'      => 'Firma',
                                        'Koperasi'   => 'Koperasi',
                                        'Perorangan' => 'Usaha Perorangan (UD / PO)',
                                        'Lainnya'    => 'Lainnya',
                                    ] as $bfVal => $bfLbl): ?>
                                        <option value="<?= esc($bfVal) ?>" <?= $bFormNorm === $bfVal ? 'selected' : '' ?>><?= esc($bfLbl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Nomor Induk Berusaha (NIB)</label>
                                <input type="text" name="business_identifier" class="form-control rounded-3" value="<?= esc(old('business_identifier', $detail['business_identifier'] ?? '')) ?>" placeholder="13 digit NIB OSS">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Bidang Usaha Utama (KBLI)</label>
                                <input type="text" name="business_field" class="form-control rounded-3" value="<?= esc(old('business_field', $detail['business_field'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Nama Penanggung Jawab / Direktur</label>
                                <input type="text" name="responsible_person" class="form-control rounded-3" value="<?= esc(old('responsible_person', $detail['responsible_person'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Jabatan Pendaftar di Perusahaan</label>
                                <input type="text" name="registrant_position" class="form-control rounded-3" value="<?= esc(old('registrant_position', $detail['registrant_position'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Email Resmi Perusahaan</label>
                                <input type="email" name="business_email" class="form-control rounded-3" value="<?= esc(old('business_email', $detail['business_email'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Alamat Kantor Perusahaan</label>
                                <input type="text" name="business_address" class="form-control rounded-3" value="<?= esc(old('business_address', $detail['business_address'] ?? '')) ?>">
                            </div>

                        <?php elseif ($profileType === 'academic'): ?>
                            <?php $instType = (string) old('institution_type', $detail['institution_type'] ?? ''); ?>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Nama Perguruan Tinggi / Institusi</label>
                                <input type="text" name="institution_name" class="form-control rounded-3" value="<?= esc(old('institution_name', $detail['institution_name'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Jenis Institusi</label>
                                <select name="institution_type" class="form-select rounded-3">
                                    <option value="">-- Pilih Jenis Institusi --</option>
                                    <?php foreach (['Perguruan Tinggi Negeri', 'Perguruan Tinggi Swasta', 'Lembaga Riset / Balitbang', 'Universitas', 'Institut', 'Politeknik', 'Lainnya'] as $it): ?>
                                        <option value="<?= esc($it) ?>" <?= $instType === $it ? 'selected' : '' ?>><?= esc($it) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Peran / Jabatan Akademik</label>
                                <input type="text" name="role_name" class="form-control rounded-3" value="<?= esc(old('role_name', $detail['role_name'] ?? '')) ?>" placeholder="Dosen / Peneliti / Mahasiswa">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">NIDN / NIP / NIM</label>
                                <input type="text" name="professional_identifier" class="form-control rounded-3" value="<?= esc(old('professional_identifier', $detail['professional_identifier'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Email Institusi (.ac.id)</label>
                                <input type="email" name="institution_email" class="form-control rounded-3" value="<?= esc(old('institution_email', $detail['institution_email'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Tautan Portofolio / SINTA</label>
                                <input type="url" name="portfolio_url" class="form-control rounded-3" value="<?= esc(old('portfolio_url', $detail['portfolio_url'] ?? '')) ?>" placeholder="https://...">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-dark">Bidang Keahlian / Riset (pisahkan dengan koma)</label>
                                <input type="text" name="expertise" class="form-control rounded-3" value="<?= esc(old('expertise', $detail['expertise'] ?? '')) ?>" placeholder="Manajemen Rantai Pasok, Hukum Kontrak Pengadaan">
                            </div>

                        <?php else: ?>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">NIK (Nomor Induk Kependudukan)</label>
                                <input type="text" name="national_identifier" maxlength="16" class="form-control rounded-3" value="<?= esc(old('national_identifier', $detail['national_identifier'] ?? '')) ?>" placeholder="16 digit NIK">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Status Pekerjaan Saat Ini</label>
                                <input type="text" name="occupation_status" class="form-control rounded-3" value="<?= esc(old('occupation_status', $detail['occupation_status'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Organisasi / Komunitas</label>
                                <input type="text" name="organization_name" class="form-control rounded-3" value="<?= esc(old('organization_name', $detail['organization_name'] ?? '')) ?>">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label small fw-bold text-dark">Tujuan Penggunaan Portal (pisahkan dengan koma)</label>
                                <input type="text" name="usage_purpose" class="form-control rounded-3" value="<?= esc(old('usage_purpose', $detail['usage_purpose'] ?? '')) ?>">
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold text-dark">Bidang Ketertarikan PBJ (pisahkan dengan koma)</label>
                                <input type="text" name="interest_areas" class="form-control rounded-3" value="<?= esc(old('interest_areas', $detail['interest_areas'] ?? '')) ?>">
                            </div>
                        <?php endif; ?>
                    </div>
                </section>

                <!-- Shared Submit Dock (Visible for Identity & Spec tabs) -->
                <section class="wsp-panel" id="wsProfileSubmitDock">
                    <div class="row g-2 align-items-end">
                        <div class="col-md">
                            <label class="form-label small fw-bold text-dark mb-1">Alasan Pembaruan Data</label>
                            <input type="text" name="reason" class="form-control rounded-3" value="<?= esc(old('reason', '')) ?>" placeholder="Misal: Mutasi unit kerja, pembaruan nomor HP, atau perbaikan alamat...">
                        </div>
                        <div class="col-md-auto">
                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold d-inline-flex align-items-center gap-2 shadow-xs w-100"
                                    data-confirm="Ajukan permohonan perubahan data profil ini? Data akan ditinjau oleh Administrator/Operator sebelum diterapkan ke akun dan sertifikat Anda."
                                    data-title="Konfirmasi Pengajuan Perubahan Profil"
                                    data-type="primary"
                                    data-btn-text="Ya, Ajukan Perubahan">
                                <iconify-icon icon="solar:plain-2-bold-duotone"></iconify-icon>
                                <span>Ajukan Perubahan Profil</span>
                            </button>
                        </div>
                    </div>
                    <small class="text-muted d-block mt-2" style="font-size: 11px;">
                        <i class="fas fa-shield-alt text-primary me-1"></i>
                        Perubahan akan diverifikasi oleh Administrator/Operator dan otomatis tersinkronisasi dengan Dashboard Pengguna &amp; Sertifikat.
                    </small>
                </section>
            </form>

            <!-- PANE 3: KEAMANAN & KATA SANDI -->
            <section class="wsp-panel d-none" data-prof-pane="security" id="wsSecurityPane">
                <div class="wsp-prof-form-head">
                    <span><i class="fas fa-key text-warning me-2"></i>Keamanan Akun &amp; Pembaruan Kata Sandi</span>
                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 10.5px;">Proteksi Sesi v<?= (int) ($user['session_version'] ?? 1) ?></span>
                </div>

                <div class="row g-4">
                    <div class="col-md-7">
                        <form action="<?= route_to('workspace.profile.password.update') ?>" method="post" id="wsPasswordForm">
                            <?= csrf_field() ?>
                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Kata Sandi Saat Ini</label>
                                <div class="wsp-pw-wrap">
                                    <input type="password" name="current_password" id="wsCurrPw" class="form-control rounded-3" required autocomplete="current-password">
                                    <button type="button" class="wsp-pw-toggle" data-pw-toggle="wsCurrPw" aria-label="Tampilkan sandi saat ini">
                                        <i class="far fa-eye"></i>
                                    </button>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Kata Sandi Baru</label>
                                <div class="wsp-pw-wrap">
                                    <input type="password" name="new_password" id="wsNewPw" class="form-control rounded-3" required minlength="8" autocomplete="new-password">
                                    <button type="button" class="wsp-pw-toggle" data-pw-toggle="wsNewPw" aria-label="Tampilkan sandi baru">
                                        <i class="far fa-eye"></i>
                                    </button>
                                </div>
                                <div class="wsp-pw-bar">
                                    <div class="wsp-pw-bar__fill" id="wsPwStrengthFill"></div>
                                </div>
                                <div class="d-flex justify-content-between mt-1" style="font-size: 11px;">
                                    <span class="text-muted">Min. 8 karakter (disarankan 12+ kombinasi huruf &amp; angka)</span>
                                    <strong id="wsPwStrengthText" class="text-muted"></strong>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label small fw-bold text-dark">Konfirmasi Kata Sandi Baru</label>
                                <div class="wsp-pw-wrap">
                                    <input type="password" name="confirm_password" id="wsConfPw" class="form-control rounded-3" required minlength="8" autocomplete="new-password">
                                    <button type="button" class="wsp-pw-toggle" data-pw-toggle="wsConfPw" aria-label="Tampilkan konfirmasi sandi">
                                        <i class="far fa-eye"></i>
                                    </button>
                                </div>
                                <small id="wsPwMatchHint" class="d-block mt-1" style="font-size: 11px;"></small>
                            </div>

                            <button type="submit" class="btn btn-primary rounded-pill px-4 fw-bold"
                                    data-confirm="Apakah Anda yakin ingin memperbarui kata sandi akun Anda? Sesi pada perangkat lain akan otomatis keluar demi keamanan."
                                    data-title="Perbarui Kata Sandi Akun"
                                    data-type="warning"
                                    data-btn-text="Ya, Perbarui Sandi">
                                <i class="fas fa-lock me-1"></i> Perbarui Kata Sandi
                            </button>
                        </form>
                    </div>

                    <div class="col-md-5">
                        <div class="p-3 rounded-4 bg-light border h-100">
                            <strong class="d-block text-navy small mb-2">Postur Keamanan Akun</strong>
                            <div class="wsp-prof-kv">
                                <span class="text-muted">Verifikasi Email</span>
                                <strong class="<?= $emailVerified ? 'text-success' : 'text-warning-emphasis' ?>">
                                    <?= $emailVerified ? 'Terverifikasi' : 'Belum' ?>
                                </strong>
                            </div>
                            <div class="wsp-prof-kv">
                                <span class="text-muted">Versi Sesi</span>
                                <strong class="text-dark">v<?= (int) ($user['session_version'] ?? 1) ?></strong>
                            </div>
                            <div class="wsp-prof-kv">
                                <span class="text-muted">Login Terakhir</span>
                                <strong class="text-dark">
                                    <?= ! empty($user['last_login_at']) ? esc(date('d M Y, H:i', strtotime($user['last_login_at']))) : '-' ?>
                                </strong>
                            </div>
                            <div class="wsp-prof-kv">
                                <span class="text-muted">Terdaftar Sejak</span>
                                <strong class="text-dark">
                                    <?= ! empty($user['created_at']) ? esc(date('d M Y', strtotime($user['created_at']))) : '-' ?>
                                </strong>
                            </div>
                            <p class="text-muted mb-0 mt-3" style="font-size: 11px; line-height: 1.45;">
                                <i class="fas fa-info-circle text-primary me-1"></i>
                                Memperbarui kata sandi otomatis merotasi versi sesi keamanan sehingga sesi pada perangkat lain akan keluar otomatis.
                            </p>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- Sticky Right Sidebar -->
        <aside class="wsp-ev-side">
            <!-- Kelengkapan & Status Akun -->
            <div class="wsp-panel">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <h2 class="wsp-panel__title mb-0" style="font-size: 14px;">Kelengkapan Profil</h2>
                    <strong class="text-primary" style="font-size: 15px;"><?= $compPct ?>%</strong>
                </div>
                <div class="wsp-prof-meter mb-2">
                    <div class="wsp-prof-meter__fill" style="width: <?= $compPct ?>%;"></div>
                </div>
                <p class="text-muted mb-3" style="font-size: 11.5px;">
                    <?= (int) ($profileCompleteness['filled'] ?? 0) ?> dari <?= (int) ($profileCompleteness['total'] ?? 0) ?> indikator utama lengkap.
                </p>

                <?php if (! empty($profileCompleteness['missing'])): ?>
                    <div class="p-2 px-3 rounded-3 bg-light border mb-3">
                        <span class="d-block fw-bold text-dark mb-1" style="font-size: 11px;">Perlu Dilengkapi:</span>
                        <div class="d-flex flex-wrap gap-1">
                            <?php foreach ($profileCompleteness['missing'] as $miss): ?>
                                <span class="badge bg-white text-secondary border rounded-pill px-2 py-1" style="font-size: 10px;"><?= esc($miss) ?></span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <a href="<?= route_to('workspace.profile.role-requests') ?>" class="btn btn-outline-primary btn-sm w-100 rounded-pill fw-semibold">
                    <i class="fas fa-user-plus me-1"></i> Ajukan Peran Fungsional / Trainer
                </a>
            </div>

            <!-- Peran Pengadaan PBJ (Jika ASN) -->
            <?php if ($profileType === 'asn' && ! empty($userProcurementRoles)): ?>
                <div class="wsp-panel">
                    <h2 class="wsp-panel__title mb-2" style="font-size: 14px;">Peran Pengadaan PBJ</h2>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($userProcurementRoles as $upr): ?>
                            <?php
                            $vStatus = $upr['verification_status'] ?? 'pending';
                            $vBadge = match ($vStatus) {
                                'verified', 'approved' => 'bg-success-subtle text-success',
                                'rejected'             => 'bg-danger-subtle text-danger',
                                default                => 'bg-warning-subtle text-warning-emphasis',
                            };
                            ?>
                            <div class="p-2 px-3 rounded-3 border bg-light d-flex justify-content-between align-items-center gap-2">
                                <strong class="text-dark" style="font-size: 12px;"><?= esc($upr['role_name'] ?? 'Pelaku Pengadaan') ?></strong>
                                <span class="badge <?= $vBadge ?> rounded-pill px-2 py-1" style="font-size: 10px;"><?= esc(ucfirst($vStatus)) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Riwayat Approval Profil -->
            <?php if (! empty($requestHistory)): ?>
                <div class="wsp-panel">
                    <h2 class="wsp-panel__title mb-2" style="font-size: 14px;">Riwayat Approval</h2>
                    <div class="wsp-prof-timeline">
                        <?php foreach (array_slice($requestHistory, 0, 5) as $rh): ?>
                            <?php
                            $st = $rh['status'] ?? 'submitted';
                            $dotCls = match ($st) {
                                'approved'               => 'bg-success-subtle text-success',
                                'submitted', 'in_review' => 'bg-warning-subtle text-warning-emphasis',
                                'rejected'               => 'bg-danger-subtle text-danger',
                                default                  => 'bg-secondary-subtle text-secondary',
                            };
                            $stLabel = match ($st) {
                                'approved'          => 'Disetujui',
                                'submitted'         => 'Menunggu',
                                'in_review'         => 'Ditinjau',
                                'revision_required' => 'Perlu Revisi',
                                'rejected'          => 'Ditolak',
                                default             => ucfirst($st),
                            };
                            ?>
                            <div class="wsp-prof-timeline__item">
                                <span class="wsp-prof-timeline__dot <?= $dotCls ?>">
                                    <i class="fas <?= $st === 'approved' ? 'fa-check' : ($st === 'rejected' ? 'fa-times' : 'fa-clock') ?>"></i>
                                </span>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex align-items-center justify-content-between gap-1">
                                        <strong class="text-dark" style="font-size: 11.5px;"><?= esc($stLabel) ?></strong>
                                        <span class="text-muted" style="font-size: 10px;"><?= date('d M y', strtotime($rh['created_at'])) ?></span>
                                    </div>
                                    <p class="text-muted mb-0 text-truncate" style="font-size: 11px;" title="<?= esc($rh['reason'] ?: 'Pembaruan profil') ?>">
                                        <?= esc($rh['reason'] ?: 'Pembaruan profil') ?>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Unified Profile Tab Switcher (Identity / Profession / Security)
    const tabBtns = document.querySelectorAll('[data-prof-tab]');
    const panes = document.querySelectorAll('[data-prof-pane]');
    const submitDock = document.getElementById('wsProfileSubmitDock');

    function activateProfTab(key) {
        tabBtns.forEach(function (btn) {
            btn.classList.toggle('active', btn.getAttribute('data-prof-tab') === key);
        });
        panes.forEach(function (pane) {
            pane.classList.toggle('d-none', pane.getAttribute('data-prof-pane') !== key);
        });
        if (submitDock) {
            submitDock.classList.toggle('d-none', key === 'security');
        }
    }

    tabBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            const key = this.getAttribute('data-prof-tab');
            activateProfTab(key);
            if (key === 'security') {
                history.replaceState(null, '', '#keamanan');
            } else if (window.location.hash === '#keamanan') {
                history.replaceState(null, '', window.location.pathname);
            }
        });
    });

    if (window.location.hash === '#keamanan') {
        activateProfTab('security');
    }

    // 2. Cascading Wilayah Dropdowns
    const baseUrl    = <?= json_encode(site_url('dashboard/daftar/wilayah/options')) ?>;
    const provSelect = document.getElementById('wsProvinceSelect');
    const regSelect  = document.getElementById('wsRegencySelect');
    const distSelect = document.getElementById('wsDistrictSelect');
    const vilSelect  = document.getElementById('wsVillageSelect');

    async function loadChildren(parentCode, targetSelect, placeholder) {
        if (!targetSelect) return;
        targetSelect.innerHTML = '<option value="">' + placeholder + '</option>';
        if (!parentCode) return;
        try {
            const res = await fetch(baseUrl + '/' + encodeURIComponent(parentCode));
            if (!res.ok) return;
            const list = await res.json();
            list.forEach(function (item) {
                const opt = document.createElement('option');
                opt.value = item.code;
                opt.textContent = item.name;
                targetSelect.appendChild(opt);
            });
        } catch (e) {}
    }

    if (provSelect) {
        provSelect.addEventListener('change', function () {
            loadChildren(this.value, regSelect, '-- Pilih Kabupaten/Kota --');
            if (distSelect) distSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
            if (vilSelect) vilSelect.innerHTML = '<option value="">-- Pilih Kelurahan/Desa (Opsional) --</option>';
        });
    }
    if (regSelect) {
        regSelect.addEventListener('change', function () {
            loadChildren(this.value, distSelect, '-- Pilih Kecamatan --');
            if (vilSelect) vilSelect.innerHTML = '<option value="">-- Pilih Kelurahan/Desa (Opsional) --</option>';
        });
    }
    if (distSelect) {
        distSelect.addEventListener('change', function () {
            loadChildren(this.value, vilSelect, '-- Pilih Kelurahan/Desa (Opsional) --');
        });
    }

    // 3. ASN Origin Toggle
    const asnOriginSelect = document.getElementById('wsAsnOriginSelect');
    const opdWrap         = document.getElementById('wsOpdLampungWrap');
    const extInstWrap     = document.getElementById('wsExternalInstWrap');
    const extUnitWrap     = document.getElementById('wsExternalUnitWrap');

    if (asnOriginSelect) {
        asnOriginSelect.addEventListener('change', function () {
            const isLampung = this.value === 'pemprov_lampung';
            if (opdWrap) opdWrap.classList.toggle('d-none', !isLampung);
            if (extInstWrap) extInstWrap.classList.toggle('d-none', isLampung);
            if (extUnitWrap) extUnitWrap.classList.toggle('d-none', isLampung);
        });
    }

    // 4. Password Visibility Toggle & Live Strength/Match Meter
    document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const target = document.getElementById(this.getAttribute('data-pw-toggle'));
            if (!target) return;
            const show = target.type === 'password';
            target.type = show ? 'text' : 'password';
            const ico = this.querySelector('i');
            if (ico) ico.className = show ? 'far fa-eye-slash' : 'far fa-eye';
        });
    });

    const newPw = document.getElementById('wsNewPw');
    const confPw = document.getElementById('wsConfPw');
    const fill = document.getElementById('wsPwStrengthFill');
    const sText = document.getElementById('wsPwStrengthText');
    const mHint = document.getElementById('wsPwMatchHint');

    function evalPw() {
        if (!newPw || !fill || !sText) return;
        const v = newPw.value || '';
        if (!v) {
            fill.style.width = '0%';
            sText.textContent = '';
            return;
        }
        let score = 0;
        if (v.length >= 8) score++;
        if (v.length >= 12) score++;
        if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
        if (/\d/.test(v)) score++;
        if (/[^A-Za-z0-9]/.test(v)) score++;

        const cfg = score <= 2
            ? { w: '35%', c: '#ef4444', t: 'Lemah', cls: 'text-danger' }
            : (score <= 3 ? { w: '68%', c: '#f59e0b', t: 'Sedang', cls: 'text-warning-emphasis' }
                          : { w: '100%', c: '#10b981', t: 'Kuat', cls: 'text-success' });

        fill.style.width = cfg.w;
        fill.style.backgroundColor = cfg.c;
        sText.textContent = cfg.t;
        sText.className = cfg.cls;
    }

    function evalMatch() {
        if (!newPw || !confPw || !mHint) return;
        const a = newPw.value || '';
        const b = confPw.value || '';
        if (!b) {
            mHint.textContent = '';
            return;
        }
        if (a === b) {
            mHint.textContent = 'Konfirmasi kata sandi cocok.';
            mHint.className = 'd-block mt-1 text-success fw-semibold';
        } else {
            mHint.textContent = 'Konfirmasi kata sandi belum cocok.';
            mHint.className = 'd-block mt-1 text-danger';
        }
    }

    if (newPw) newPw.addEventListener('input', function () { evalPw(); evalMatch(); });
    if (confPw) confPw.addEventListener('input', evalMatch);
});
</script>
<?= $this->endSection() ?>
