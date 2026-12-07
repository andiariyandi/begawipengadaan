<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/access/_nav', ['activeAccessTab' => 'users', 'isSuperAdmin' => $isSuperAdmin ?? false]) ?>

<?php
$isEdit      = ! empty($user);
$currType    = old('profile_type', $user['profile_type'] ?? 'asn');
$currStatus  = old('account_status', $user['account_status'] ?? 'active');
$selRoles    = array_map('intval', (array) (old('role_ids') ?: ($userRoleIds ?? [])));
?>

<form action="<?= route_to('workspace.admin.access.users.save') ?>" method="post">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= (int) ($user['id'] ?? 0) ?>">

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="wsh-panel p-4 mb-3">
                <h2 class="wsh-panel__title mb-3"><iconify-icon icon="solar:user-id-bold-duotone" style="color:#0c5aa6;"></iconify-icon><span>Informasi Akun &amp; Autentikasi</span></h2>
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label small fw-bold text-navy">Nama Lengkap *</label><input type="text" name="name" class="form-control" required value="<?= esc(old('name', $user['name'] ?? '')) ?>"></div>
                    <div class="col-md-6"><label class="form-label small fw-bold text-navy">Username *</label><input type="text" name="username" class="form-control" required value="<?= esc(old('username', $user['username'] ?? '')) ?>"></div>
                    <div class="col-md-6"><label class="form-label small fw-bold text-navy">Email Resmi *</label><input type="email" name="email" class="form-control" required value="<?= esc(old('email', $user['email'] ?? '')) ?>"></div>
                    <div class="col-md-6"><label class="form-label small fw-bold text-navy">Nomor HP / WhatsApp</label><input type="text" name="phone" class="form-control" value="<?= esc(old('phone', $user['phone'] ?? '')) ?>"></div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-navy">Tipe Profil *</label>
                        <select name="profile_type" id="wsProfileTypeSel" class="form-select" onchange="wsToggleProfileSections()">
                            <option value="asn" <?= $currType === 'asn' ? 'selected' : '' ?>>Aparatur Sipil Negara (ASN)</option>
                            <option value="provider" <?= $currType === 'provider' ? 'selected' : '' ?>>Penyedia Barang/Jasa</option>
                            <option value="academic" <?= $currType === 'academic' ? 'selected' : '' ?>>Akademisi / Peneliti</option>
                            <option value="public" <?= $currType === 'public' ? 'selected' : '' ?>>Masyarakat Umum</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-navy">Status Akun</label>
                        <select name="account_status" class="form-select">
                            <?php foreach ($statuses as $st): ?>
                                <option value="<?= esc($st) ?>" <?= $currStatus === $st ? 'selected' : '' ?>><?= esc(ucwords(str_replace('_', ' ', $st))) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-bold text-navy"><?= $isEdit ? 'Kata Sandi Baru (Kosongkan jika tidak mengubah)' : 'Kata Sandi Awal * (Min. 10 karakter, huruf besar, kecil & angka)' ?></label>
                        <input type="password" name="password" class="form-control" <?= $isEdit ? '' : 'required' ?> autocomplete="new-password">
                    </div>
                </div>
            </div>

            <!-- Profil Khusus per Tipe -->
            <div class="wsh-panel p-4 mb-3">
                <h2 class="wsh-panel__title mb-3"><iconify-icon icon="solar:buildings-bold-duotone" style="color:#059669;"></iconify-icon><span>Detail Profil &amp; OPD / Instansi</span></h2>

                <!-- ASN -->
                <div class="ws-prof-sec" id="wsProfSec_asn">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">NIP / Identitas Pegawai</label><input type="text" name="employee_identifier" class="form-control" value="<?= esc(old('employee_identifier', $asn['employee_identifier'] ?? '')) ?>"></div>
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-navy">Status Kepegawaian</label>
                            <?php $empSt = old('employment_status', $asn['employment_status'] ?? 'pns'); ?>
                            <select name="employment_status" class="form-select">
                                <option value="pns" <?= $empSt === 'pns' ? 'selected' : '' ?>>PNS</option>
                                <option value="pppk" <?= $empSt === 'pppk' ? 'selected' : '' ?>>PPPK</option>
                                <option value="honorer" <?= $empSt === 'honorer' ? 'selected' : '' ?>>Non-ASN / Kontrak</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label small fw-bold text-navy">Unit Organisasi / OPD Resmi (Auto Sinkron Nama OPD)</label>
                            <select name="organization_unit_id" class="form-select">
                                <option value="">-- Pilih OPD Resmi --</option>
                                <?php $currOrgId = (int) old('organization_unit_id', $asn['organization_unit_id'] ?? 0); ?>
                                <?php foreach ($opds as $o): ?>
                                    <option value="<?= (int) $o['id'] ?>" <?= $currOrgId === (int) $o['id'] ? 'selected' : '' ?>>[<?= esc($o['code']) ?>] <?= esc($o['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Nama Unit Kerja (Jika di luar daftar OPD)</label><input type="text" name="unit_name" class="form-control" value="<?= esc(old('unit_name', $asn['unit_name'] ?? '')) ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Instansi Induk</label><input type="text" name="asn_institution_name" class="form-control" value="<?= esc(old('asn_institution_name', $asn['institution_name'] ?? 'Pemerintah Provinsi Lampung')) ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Jabatan</label><input type="text" name="position_name" class="form-control" value="<?= esc(old('position_name', $asn['position_name'] ?? '')) ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Pangkat / Golongan</label><input type="text" name="rank_grade" class="form-control" value="<?= esc(old('rank_grade', $asn['rank_grade'] ?? '')) ?>"></div>
                    </div>
                </div>

                <!-- Provider -->
                <div class="ws-prof-sec d-none" id="wsProfSec_provider">
                    <div class="row g-3">
                        <div class="col-md-8"><label class="form-label small fw-bold text-navy">Nama Badan Usaha / CV / PT</label><input type="text" name="business_name" class="form-control" value="<?= esc(old('business_name', $provider['business_name'] ?? '')) ?>"></div>
                        <div class="col-md-4"><label class="form-label small fw-bold text-navy">Bentuk Usaha</label><input type="text" name="business_form" class="form-control" value="<?= esc(old('business_form', $provider['business_form'] ?? 'PT')) ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">NIB / NPWP Badan</label><input type="text" name="business_identifier" class="form-control" value="<?= esc(old('business_identifier', $provider['business_identifier'] ?? '')) ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Bidang Usaha</label><input type="text" name="business_field" class="form-control" value="<?= esc(old('business_field', $provider['business_field'] ?? '')) ?>"></div>
                        <div class="col-12"><label class="form-label small fw-bold text-navy">Alamat Perusahaan</label><textarea name="business_address" rows="2" class="form-control"><?= esc(old('business_address', $provider['business_address'] ?? '')) ?></textarea></div>
                    </div>
                </div>

                <!-- Academic -->
                <div class="ws-prof-sec d-none" id="wsProfSec_academic">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Perguruan Tinggi / Lembaga</label><input type="text" name="academic_institution_name" class="form-control" value="<?= esc(old('academic_institution_name', $academic['institution_name'] ?? '')) ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">NIDN / Identitas Akademik</label><input type="text" name="professional_identifier" class="form-control" value="<?= esc(old('professional_identifier', $academic['professional_identifier'] ?? '')) ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Peran (Dosen/Peneliti/Mahasiswa)</label><input type="text" name="role_name" class="form-control" value="<?= esc(old('role_name', $academic['role_name'] ?? 'Dosen')) ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Email Institusi</label><input type="email" name="institution_email" class="form-control" value="<?= esc(old('institution_email', $academic['institution_email'] ?? '')) ?>"></div>
                    </div>
                </div>

                <!-- Public -->
                <div class="ws-prof-sec d-none" id="wsProfSec_public">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">NIK / Identitas Nasional</label><input type="text" name="national_identifier" class="form-control" value="<?= esc(old('national_identifier', $public['national_identifier'] ?? '')) ?>"></div>
                        <div class="col-md-6"><label class="form-label small fw-bold text-navy">Status Pekerjaan</label><input type="text" name="occupation_status" class="form-control" value="<?= esc(old('occupation_status', $public['occupation_status'] ?? 'Masyarakat Umum')) ?>"></div>
                        <div class="col-12"><label class="form-label small fw-bold text-navy">Organisasi / Komunitas</label><input type="text" name="organization_name" class="form-control" value="<?= esc(old('organization_name', $public['organization_name'] ?? '')) ?>"></div>
                    </div>
                </div>

                <div class="row g-3 mt-2 pt-3 border-top">
                    <div class="col-md-6">
                        <label class="form-label small fw-bold text-navy">Provinsi Domisili</label>
                        <select name="province_code" class="form-select">
                            <?php $provCode = (string) old('province_code', $userProfile['province_code'] ?? '18'); ?>
                            <?php foreach ($provinces as $pv): ?>
                                <option value="<?= esc($pv['kode'], 'attr') ?>" <?= $provCode === (string) $pv['kode'] ? 'selected' : '' ?>><?= esc($pv['nama']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6"><label class="form-label small fw-bold text-navy">Alamat Lengkap</label><input type="text" name="address_line" class="form-control" value="<?= esc(old('address_line', $userProfile['address_line'] ?? '')) ?>"></div>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="wsh-panel p-4 mb-3">
                <h2 class="wsh-panel__title mb-1"><iconify-icon icon="solar:shield-user-bold-duotone" style="color:#d97706;"></iconify-icon><span>Hak Akses Multi-Role RBAC</span></h2>
                <p class="wsh-panel__sub mb-3">Pilih satu atau lebih peran akses Workspace untuk pengguna ini.</p>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($roles as $r):
                        $rId = (int) $r['id'];
                        $checked = in_array($rId, $selRoles, true);
                    ?>
                        <label class="p-2.5 border rounded-3 d-flex align-items-start gap-2 cursor-pointer" style="cursor:pointer;">
                            <input type="checkbox" name="role_ids[]" value="<?= $rId ?>" class="form-check-input mt-1" <?= $checked ? 'checked' : '' ?>>
                            <div class="min-w-0">
                                <div class="fw-bold text-navy small"><?= esc($r['name']) ?> <code class="text-muted ms-1"><?= esc($r['key']) ?></code></div>
                                <?php if (! empty($r['description'])): ?>
                                    <div class="text-muted" style="font-size:0.74rem;"><?= esc($r['description']) ?></div>
                                <?php endif; ?>
                            </div>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="d-grid gap-2">
                <button type="submit" class="btn btn-primary rounded-3 py-2.5 fw-bold">
                    <i class="fas fa-save me-1"></i> <?= $isEdit ? 'Simpan Perubahan Pengguna' : 'Buat Akun Pengguna Baru' ?>
                </button>
                <a href="<?= $isEdit ? route_to('workspace.admin.access.users.detail', $user['id']) : route_to('workspace.admin.access.users') ?>" class="btn btn-outline-secondary rounded-3">
                    Batal
                </a>
            </div>
        </div>
    </div>
</form>

<script>
function wsToggleProfileSections() {
    var val = document.getElementById('wsProfileTypeSel').value;
    document.querySelectorAll('.ws-prof-sec').forEach(function (el) { el.classList.add('d-none'); });
    var target = document.getElementById('wsProfSec_' + val);
    if (target) target.classList.remove('d-none');
}
document.addEventListener('DOMContentLoaded', wsToggleProfileSections);
</script>

<?= $this->endSection() ?>
