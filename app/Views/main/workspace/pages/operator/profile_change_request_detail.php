<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$request   = $request ?? [];
$payload   = $payload ?? [];
$current   = $current ?? [];
$history   = $history ?? [];
$reqStatus = $request['status'] ?? 'submitted';

$skipKeys = ['id', 'user_id', 'created_at', 'updated_at', 'deleted_at', 'password_hash', 'session_version', 'status_reason', 'last_login_at', 'email_verified_at'];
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

$dbOp = db_connect();
$formatOpVal = static function (string $key, mixed $val) use ($dbOp): string {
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
        $wRow = $dbOp->table('wilayah')->select('nama')->where('kode', $str)->get()->getRowArray();
        return ! empty($wRow['nama']) ? ($wRow['nama'] . ' (' . $str . ')') : $str;
    }
    if ($key === 'organization_unit_id' && ctype_digit($str)) {
        $oRow = $dbOp->table('organization_units')->select('name')->where('id', (int) $str)->get()->getRowArray();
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

$diffList = [];
foreach ($payload as $key => $newVal) {
    $keyStr = (string) $key;
    if (in_array($keyStr, $skipKeys, true)) {
        continue;
    }
    $oldVal = $current[$keyStr] ?? ($keyStr === 'name' ? ($current['full_name'] ?? null) : null);
    $diffList[] = [
        'key'   => $keyStr,
        'label' => $fieldLabels[$keyStr] ?? ucwords(str_replace('_', ' ', $keyStr)),
        'old'   => $formatOpVal($keyStr, $oldVal),
        'new'   => $formatOpVal($keyStr, $newVal),
    ];
}
$changedCount = count($diffList);

$badgeLabel = match ($reqStatus) {
    'approved'          => 'Disetujui',
    'rejected'          => 'Ditolak',
    'revision_required' => 'Perlu Revisi',
    default             => 'Menunggu Approval',
};
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Permohonan Perubahan Profil #<?= esc($request['id'] ?? '-') ?></h1>
                <p class="wsp-hero__desc">
                    Pemohon:
                    <?php if (! empty($request['user_id'])): ?>
                        <button type="button" class="ws-user-trigger text-warning" style="border-bottom-color: rgba(253,230,138,0.55);" data-ws-user-id="<?= (int) $request['user_id'] ?>" title="Lihat Detail Profil Pemohon">
                            <?= esc($request['user_name'] ?? '-') ?>
                        </button>
                    <?php else: ?>
                        <strong><?= esc($request['user_name'] ?? '-') ?></strong>
                    <?php endif; ?>
                    (<?= esc(strtoupper($request['profile_type'] ?? 'UMUM')) ?>) &middot; <?= esc($request['email'] ?? '-') ?>
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Status <strong><?= esc($badgeLabel) ?></strong></span>
                    <span class="wsp-hero__metric">Field Diubah <strong><?= $changedCount ?></strong></span>
                    <span class="wsp-hero__metric">Diajukan <strong><?= ! empty($request['created_at']) ? date('d M Y, H:i', strtotime($request['created_at'])) : '-' ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.operator.profile-change-requests') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Kembali ke Antrean</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Two-Column Diff & Actions -->
    <div class="wsp-ev-grid">
        <div class="wsp-ev-main">
            <?php if (! empty($request['reason']) || ! empty($request['review_notes'])): ?>
                <section class="wsp-panel">
                    <?php if (! empty($request['reason'])): ?>
                        <div class="mb-2">
                            <span class="small fw-bold text-navy d-block mb-1">Alasan Pengajuan Pemohon:</span>
                            <div class="p-2 px-3 bg-light rounded-3 border small text-dark"><?= esc($request['reason']) ?></div>
                        </div>
                    <?php endif; ?>
                    <?php if (! empty($request['review_notes'])): ?>
                        <div>
                            <span class="small fw-bold text-navy d-block mb-1">Catatan Verifikator:</span>
                            <div class="p-2 px-3 bg-light rounded-3 border small text-dark"><?= esc($request['review_notes']) ?></div>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>

            <!-- Diff Table -->
            <section class="wsp-panel">
                <div class="wsp-panel__head">
                    <div>
                        <h2 class="wsp-panel__title">Field yang Diajukan Berubah</h2>
                        <span class="small text-muted">Menampilkan hanya atribut yang diubah pemohon</span>
                    </div>
                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1 small">
                        <?= $changedCount ?> Field
                    </span>
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0 ws-mob-card-table ws-no-datatable">
                        <thead class="table-light small text-muted">
                            <tr>
                                <th>Atribut Data</th>
                                <th>Data Lama</th>
                                <th>Usulan Data Baru</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($diffList === []): ?>
                                <tr><td colspan="3" class="text-center py-4 text-muted small">Tidak ada perubahan field yang ditemukan.</td></tr>
                            <?php else: ?>
                                <?php foreach ($diffList as $item): ?>
                                    <tr>
                                        <td data-label="Atribut" class="fw-bold text-navy small"><?= esc($item['label']) ?></td>
                                        <td data-label="Lama" class="small text-danger">
                                            <del><?= esc($item['old']) ?></del>
                                        </td>
                                        <td data-label="Baru" class="small fw-bold text-success">
                                            <?= esc($item['new']) ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <?php if (! empty($history)): ?>
                <section class="wsp-panel">
                    <div class="wsp-prof-form-head">
                        <span><i class="fas fa-history text-secondary me-2"></i>Log Transisi Workflow</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0 ws-mob-card-table ws-no-datatable">
                            <thead class="table-light small text-muted">
                                <tr>
                                    <th>Waktu</th>
                                    <th>Tindakan</th>
                                    <th>Transisi</th>
                                    <th>Catatan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($history as $h): ?>
                                    <tr class="small">
                                        <td data-label="Waktu"><?= date('d/m/Y H:i', strtotime($h['created_at'])) ?></td>
                                        <td data-label="Tindakan"><code><?= esc($h['action']) ?></code></td>
                                        <td data-label="Transisi"><span class="badge bg-light text-dark border"><?= esc($h['from_state'] ?? '-') ?> &rarr; <?= esc($h['to_state'] ?? '-') ?></span></td>
                                        <td data-label="Catatan"><?= esc($h['reason'] ?: '-') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            <?php endif; ?>
        </div>

        <!-- Sticky Right Verification Form -->
        <aside class="wsp-ev-side">
            <section class="wsp-panel">
                <div class="wsp-prof-form-head">
                    <span><i class="fas fa-check-double text-primary me-2"></i>Tindakan Verifikasi</span>
                </div>

                <?php if (in_array($reqStatus, ['submitted', 'in_review', 'revision_required'], true)): ?>
                    <form action="<?= route_to('workspace.operator.profile-change-requests.approve', $request['id']) ?>" method="post" class="mb-3">
                        <?= csrf_field() ?>
                        <label class="form-label small fw-bold text-dark">Catatan Persetujuan (Opsional)</label>
                        <textarea name="notes" class="form-control rounded-3 mb-2" rows="2" placeholder="Catatan persetujuan..."></textarea>
                        <button type="submit" class="btn btn-success w-100 rounded-pill fw-bold"
                                data-confirm="Setujui dan terapkan perubahan profil ini secara permanen ke akun pemohon?"
                                data-title="Setujui Perubahan Profil"
                                data-type="success"
                                data-btn-text="Ya, Terapkan Perubahan">
                            <i class="fas fa-check-circle me-1"></i> Setujui &amp; Terapkan
                        </button>
                    </form>

                    <hr class="my-3">

                    <form action="<?= route_to('workspace.operator.profile-change-requests.revision', $request['id']) ?>" method="post" class="mb-3">
                        <?= csrf_field() ?>
                        <label class="form-label small fw-bold text-dark">Catatan Revisi <span class="text-danger">*</span></label>
                        <textarea name="revision_note" class="form-control rounded-3 mb-2" rows="2" placeholder="Jelaskan perbaikan yang diperlukan..." required></textarea>
                        <button type="submit" class="btn btn-warning w-100 rounded-pill fw-bold text-dark"
                                data-confirm="Kembalikan permohonan perubahan profil ini kepada pemohon untuk direvisi?"
                                data-title="Minta Revisi Profil"
                                data-type="warning"
                                data-btn-text="Ya, Minta Revisi">
                            <i class="fas fa-edit me-1"></i> Minta Revisi Data
                        </button>
                    </form>

                    <hr class="my-3">

                    <form action="<?= route_to('workspace.operator.profile-change-requests.reject', $request['id']) ?>" method="post">
                        <?= csrf_field() ?>
                        <label class="form-label small fw-bold text-dark">Alasan Penolakan <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control rounded-3 mb-2" rows="2" placeholder="Alasan menolak permohonan..." required></textarea>
                        <button type="submit" class="btn btn-outline-danger w-100 rounded-pill fw-semibold"
                                data-confirm="Tolak permohonan perubahan profil ini? Alasan penolakan akan dikirimkan kepada pemohon."
                                data-title="Tolak Perubahan Profil"
                                data-type="danger"
                                data-btn-text="Ya, Tolak Permohonan">
                            <i class="fas fa-times-circle me-1"></i> Tolak Permohonan
                        </button>
                    </form>
                <?php else: ?>
                    <div class="alert alert-light border rounded-3 text-center py-3 mb-0">
                        <i class="fas fa-lock text-muted mb-2 d-block"></i>
                        <span class="text-muted small">Status permohonan sudah final: <strong><?= esc(strtoupper($reqStatus)) ?></strong>.</span>
                    </div>
                <?php endif; ?>
            </section>
        </aside>
    </div>
</div>
<?= $this->endSection() ?>
