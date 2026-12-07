<?= $this->extend('dashboard/layouts/dashboard') ?>

<?= $this->section('content') ?>
<?php $request = $request ?? []; $payload = $payload ?? []; $current = $current ?? []; $history = $history ?? []; ?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-24">
    <div>
        <h6 class="fw-semibold mb-1">Detail Permohonan Perubahan Profil</h6>
        <p class="text-secondary-light mb-0">ID Permohonan: <?= esc($request['id'] ?? '-') ?></p>
    </div>
    <a href="<?= site_url('dashboard/akses/permohonan-perubahan-profil') ?>" class="btn btn-outline-neutral-300 radius-8 px-20 py-11">Kembali</a>
</div>


<div class="row gy-4">
    <div class="col-xl-8">
        <div class="card mb-24">
            <div class="card-body p-24">
                <h6 class="text-lg mb-20">Data Pemohon</h6>
                <div class="row gy-20">
                    <div class="col-md-6"><p class="text-secondary-light mb-4">Nama</p><h6 class="mb-0"><?= esc($request['user_name'] ?? '-') ?></h6></div>
                    <div class="col-md-6"><p class="text-secondary-light mb-4">Email</p><h6 class="mb-0"><?= esc($request['email'] ?? '-') ?></h6></div>
                    <div class="col-md-6"><p class="text-secondary-light mb-4">Tipe Profil</p><h6 class="mb-0"><?= esc(ucfirst($request['profile_type'] ?? '-')) ?></h6></div>
                    <div class="col-md-6">
                        <p class="text-secondary-light mb-4">Status</p>
                        <?= view('dashboard/components/status_badge', ['status' => $request['status'] ?? 'draft']) ?>
                    </div>
                    <?php if (! empty($request['reason'])): ?>
                        <div class="col-12">
                            <p class="text-secondary-light mb-4">Alasan Pengajuan</p>
                            <p class="mb-0"><?= esc($request['reason']) ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card mb-24">
            <div class="card-body p-24">
                <?php
                $skipKeys = ['id', 'user_id', 'created_at', 'updated_at', 'deleted_at', 'password_hash', 'session_version', 'status_reason', 'email_verified_at', 'last_login_at'];
                $fieldLabels = [
                    'username'                => 'Username Akun',
                    'email'                   => 'Email Utama',
                    'name'                    => 'Nama Lengkap',
                    'full_name'               => 'Nama Lengkap',
                    'phone'                   => 'No. HP / WhatsApp',
                    'province_code'           => 'Provinsi',
                    'regency_code'            => 'Kabupaten / Kota',
                    'district_code'           => 'Kecamatan',
                    'village_code'            => 'Kelurahan / Desa',
                    'address_line'            => 'Alamat Lengkap',
                    'origin_type'             => 'Asal Instansi ASN',
                    'employee_identifier'     => 'NIP / NIPPPK',
                    'employment_status'       => 'Status Kepegawaian',
                    'organization_unit_id'    => 'OPD Pemprov Lampung',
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
                    'national_identifier'     => 'NIK',
                    'occupation_status'       => 'Status Pekerjaan',
                    'organization_name'       => 'Organisasi / Komunitas',
                    'interest_areas'          => 'Bidang Minat PBJ',
                    'usage_purpose'           => 'Tujuan Penggunaan Portal',
                ];

                $dbView = db_connect();
                $formatFieldVal = static function (string $key, mixed $val) use ($dbView): string {
                    if ($val === null || $val === '') {
                        return '-';
                    }
                    if (is_string($val) && str_starts_with(trim($val), '[')) {
                        $dec = json_decode($val, true);
                        if (is_array($dec)) {
                            return implode(', ', array_map('strval', $dec)) ?: '-';
                        }
                    } elseif (is_array($val)) {
                        return implode(', ', array_map('strval', $val)) ?: '-';
                    }
                    $str = trim((string) $val);
                    if ($str === '') {
                        return '-';
                    }
                    if (in_array($key, ['province_code', 'regency_code', 'district_code', 'village_code'], true)) {
                        $wRow = $dbView->table('wilayah')->select('nama')->where('kode', $str)->get()->getRowArray();
                        return ! empty($wRow['nama']) ? ($wRow['nama'] . ' (' . $str . ')') : $str;
                    }
                    if ($key === 'organization_unit_id' && ctype_digit($str)) {
                        $oRow = $dbView->table('organization_units')->select('name')->where('id', (int) $str)->get()->getRowArray();
                        return ! empty($oRow['name']) ? ($oRow['name'] . ' (#' . $str . ')') : $str;
                    }
                    if ($key === 'employment_status') {
                        return match (strtolower($str)) {
                            'pns'            => 'PNS',
                            'p3k', 'pppk'    => 'PPPK',
                            'non_asn', 'non-asn' => 'Non-ASN',
                            default          => $str,
                        };
                    }
                    return $str;
                };

                $changedRows = [];
                foreach ($payload as $key => $newVal) {
                    $keyStr = (string) $key;
                    if (in_array($keyStr, $skipKeys, true)) {
                        continue;
                    }
                    $oldVal = $current[$keyStr] ?? ($keyStr === 'name' ? ($current['full_name'] ?? null) : null);
                    $oldDisp = $formatFieldVal($keyStr, $oldVal);
                    $newDisp = $formatFieldVal($keyStr, $newVal);
                    $changedRows[] = [
                        'label' => $fieldLabels[$keyStr] ?? ucwords(str_replace('_', ' ', $keyStr)),
                        'old'   => $oldDisp,
                        'new'   => $newDisp,
                    ];
                }
                ?>
                <div class="d-flex align-items-center justify-content-between mb-16 flex-wrap gap-2">
                    <h6 class="text-lg mb-0">Perbandingan Field yang Diajukan Berubah</h6>
                    <span class="badge bg-warning-50 text-warning-700 border border-warning-200 px-12 py-4 radius-6 text-xs fw-semibold">
                        <?= count($changedRows) ?> Field Diubah
                    </span>
                </div>
                <div class="table-responsive">
                    <table class="table bordered-table sm-table mb-0">
                        <thead>
                            <tr>
                                <th>Field yang Diubah</th>
                                <th>Data Lama</th>
                                <th>Data Baru (Diajukan)</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($changedRows)): ?>
                                <tr><td colspan="3" class="text-center text-secondary-light py-16">Tidak ada perubahan field yang diajukan.</td></tr>
                            <?php else: ?>
                                <?php foreach ($changedRows as $rowItem): ?>
                                    <tr class="bg-warning-50">
                                        <td class="fw-semibold"><?= esc($rowItem['label']) ?></td>
                                        <td><?= esc($rowItem['old']) ?></td>
                                        <td><strong class="text-success-700"><?= esc($rowItem['new']) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-body p-24">
                <h6 class="text-lg mb-16">Riwayat Workflow</h6>
                <?php if (empty($history)): ?>
                    <p class="text-secondary-light mb-0">Belum ada transisi workflow.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table bordered-table sm-table mb-0">
                            <thead><tr><th>Waktu</th><th>Action</th><th>From → To</th><th>Alasan</th></tr></thead>
                            <tbody>
                                <?php foreach ($history as $h): ?>
                                    <tr>
                                        <td><?= esc($h['created_at']) ?></td>
                                        <td><?= esc($h['action']) ?></td>
                                        <td><?= esc(($h['from_state'] ?? '-') . ' → ' . ($h['to_state'] ?? '-')) ?></td>
                                        <td><?= esc($h['reason'] ?? '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card">
            <div class="card-body p-24">
                <h6 class="text-lg mb-20">Tindakan</h6>

                <?php if (in_array($request['status'] ?? '', ['submitted', 'in_review', 'revision_required'], true)): ?>

                <form action="<?= site_url('dashboard/akses/permohonan-perubahan-profil/' . (int) ($request['id'] ?? 0) . '/setujui') ?>" method="post" class="mb-16">
                    <?= csrf_field() ?>
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Catatan (opsional)</label>
                    <textarea class="form-control radius-8 mb-12" name="notes" rows="2" placeholder="Catatan persetujuan..."></textarea>
                    <button type="submit" class="btn btn-success-600 w-100 radius-8 py-11 d-inline-flex align-items-center justify-content-center gap-2">
                        <iconify-icon icon="solar:check-circle-outline" class="text-lg"></iconify-icon>
                        <span>Setujui & Terapkan</span>
                    </button>
                </form>

                <form action="<?= site_url('dashboard/akses/permohonan-perubahan-profil/' . (int) ($request['id'] ?? 0) . '/revisi') ?>" method="post" class="mb-16">
                    <?= csrf_field() ?>
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Catatan Revisi <span class="text-danger">*</span></label>
                    <textarea class="form-control radius-8 mb-12" name="revision_note" rows="2" placeholder="Apa yang perlu direvisi?" required></textarea>
                    <button type="submit" class="btn btn-warning-600 w-100 radius-8 py-11 d-inline-flex align-items-center justify-content-center gap-2">
                        <iconify-icon icon="solar:refresh-circle-outline" class="text-lg"></iconify-icon>
                        <span>Minta Revisi</span>
                    </button>
                </form>

                <form action="<?= site_url('dashboard/akses/permohonan-perubahan-profil/' . (int) ($request['id'] ?? 0) . '/tolak') ?>" method="post">
                    <?= csrf_field() ?>
                    <label class="form-label fw-semibold text-primary-light text-sm mb-8">Alasan Penolakan <span class="text-danger">*</span></label>
                    <textarea class="form-control radius-8 mb-12" name="reason" rows="2" placeholder="Alasan menolak..." required></textarea>
                    <button type="submit" class="btn btn-danger-600 w-100 radius-8 py-11 d-inline-flex align-items-center justify-content-center gap-2">
                        <iconify-icon icon="solar:close-circle-outline" class="text-lg"></iconify-icon>
                        <span>Tolak Permohonan</span>
                    </button>
                </form>

                <?php else: ?>
                    <div class="alert alert-info mb-0">
                        Status permohonan sudah terminal: <strong><?= esc($request['status'] ?? '-') ?></strong>.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>