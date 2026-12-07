<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/access/_nav', ['activeAccessTab' => 'users', 'isSuperAdmin' => $isSuperAdmin ?? false]) ?>

<?php
$st = (string) ($user['account_status'] ?? 'draft');
$stBadge = match ($st) {
    'active'               => ['bg-success text-white', 'Aktif & Terverifikasi'],
    'pending_verification', 'pending_approval', 'submitted' => ['bg-warning text-dark', 'Menunggu Verifikasi'],
    'revision_required'    => ['bg-info text-white', 'Perlu Revisi'],
    'suspended'            => ['bg-danger text-white', 'Ditangguhkan'],
    'rejected'             => ['bg-danger text-white', 'Ditolak'],
    default                => ['bg-secondary text-white', ucfirst($st)],
};
?>

<!-- Header Identitas 360° & Tindakan Cepat -->
<div class="wsh-panel p-4 mb-3">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h2 class="h4 fw-bold text-navy mb-0"><?= esc($user['name'] ?: $user['username']) ?></h2>
                <span class="badge <?= $stBadge[0] ?> rounded-pill px-3"><?= esc($stBadge[1]) ?></span>
                <span class="badge bg-primary-subtle text-primary rounded-pill"><?= strtoupper(esc((string) ($user['profile_type'] ?? 'public'))) ?></span>
            </div>
            <div class="small text-muted">
                <span>@<?= esc($user['username']) ?></span> &middot;
                <span><?= esc($user['email']) ?></span> &middot;
                <span>HP: <?= esc($user['phone'] ?: '-') ?></span> &middot;
                <span>Role: <strong class="text-navy"><?= esc($user['roles_label'] ?: 'Belum ditetapkan') ?></strong></span>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <a href="<?= route_to('workspace.admin.access.users.edit', $user['id']) ?>" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold">
                <i class="fas fa-edit me-1"></i> Ubah Profil
            </a>
            <button type="button" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsResetPwdModal">
                <i class="fas fa-key me-1"></i> Reset Sandi
            </button>
            <?php if ($st !== 'active'): ?>
                <form action="<?= route_to('workspace.admin.access.users.activate', $user['id']) ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-success rounded-3 fw-semibold"
                            data-confirm="Aktifkan akun ini beserta menyetujui seluruh antrean verifikasi profil?"
                            data-title="Setujui &amp; Aktifkan Akun" data-type="success" data-btn-text="Ya, Aktifkan">
                        <i class="fas fa-check-circle me-1"></i> Setujui &amp; Aktifkan
                    </button>
                </form>
                <form action="<?= route_to('workspace.admin.access.users.revision', $user['id']) ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-info text-white rounded-3 fw-semibold"
                            data-confirm="Kirim permintaan revisi data profil kepada pengguna ini?"
                            data-title="Minta Revisi Profil" data-type="info" data-btn-text="Kirim Revisi"
                            data-require-input="true" data-input-label="Catatan Perbaikan (Wajib)" data-input-name="reason">
                        <i class="fas fa-undo me-1"></i> Minta Revisi
                    </button>
                </form>
                <form action="<?= route_to('workspace.admin.access.users.reject', $user['id']) ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3 fw-semibold"
                            data-confirm="Tolak pendaftaran/verifikasi pengguna ini?"
                            data-title="Tolak Akun Pengguna" data-type="danger" data-btn-text="Ya, Tolak"
                            data-require-input="true" data-input-label="Alasan Penolakan (Wajib)" data-input-name="reason">
                        <i class="fas fa-times-circle me-1"></i> Tolak
                    </button>
                </form>
            <?php else: ?>
                <form action="<?= route_to('workspace.admin.access.users.suspend', $user['id']) ?>" method="post" class="d-inline">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-warning text-dark rounded-3 fw-semibold"
                            data-confirm="Tangguhkan sementara akses akun pengguna ini?"
                            data-title="Tangguhkan Akun" data-type="warning" data-btn-text="Ya, Tangguhkan"
                            data-require-input="true" data-input-label="Alasan Penangguhan (Wajib)" data-input-name="reason">
                        <i class="fas fa-ban me-1"></i> Tangguhkan
                    </button>
                </form>
            <?php endif; ?>

            <form action="<?= route_to('workspace.admin.access.users.delete', $user['id']) ?>" method="post" class="d-inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-danger rounded-3 fw-semibold"
                        data-confirm="Ketik HAPUS pada kolom di bawah untuk mengkonfirmasi penghapusan permanen pengguna &quot;<?= esc($user['name'] ?: $user['username'], 'attr') ?>&quot;."
                        data-title="Hapus Pengguna Permanen" data-type="danger" data-btn-text="Hapus Permanen"
                        data-require-input="true" data-input-label="Ketik kata: HAPUS" data-input-name="reason" data-input-placeholder="HAPUS">
                    <i class="fas fa-trash-alt me-1"></i> Hapus
                </button>
            </form>
        </div>
    </div>
</div>

<div class="row g-3 mb-3">
    <!-- Identitas Lengkap (Unmasked untuk Admin/Super Admin) -->
    <div class="col-lg-6">
        <div class="wsh-panel p-4 h-100">
            <h3 class="wsh-panel__title mb-3"><iconify-icon icon="solar:card-2-bold-duotone" style="color:#0c5aa6;"></iconify-icon><span>Identitas Profil &amp; Domisili Lengkap</span></h3>
            <dl class="row small mb-0">
                <?php if (($user['profile_type'] ?? '') === 'asn'): ?>
                    <dt class="col-5 text-muted">NIP / Identitas</dt><dd class="col-7 fw-bold font-monospace"><?= esc($typeProfile['employee_identifier'] ?? '-') ?></dd>
                    <dt class="col-5 text-muted">OPD Resmi (DB Link)</dt><dd class="col-7 fw-bold text-primary"><?= esc($typeProfile['org_name'] ?? ($typeProfile['unit_name'] ?? '-')) ?></dd>
                    <dt class="col-5 text-muted">Instansi Induk</dt><dd class="col-7"><?= esc($typeProfile['institution_name'] ?? '-') ?></dd>
                    <dt class="col-5 text-muted">Jabatan / Pangkat</dt><dd class="col-7"><?= esc(($typeProfile['position_name'] ?? '-') . ' / ' . ($typeProfile['rank_grade'] ?? '-')) ?></dd>
                    <dt class="col-5 text-muted">Kepegawaian</dt><dd class="col-7"><?= strtoupper(esc((string) ($typeProfile['employment_status'] ?? '-'))) ?></dd>
                <?php elseif (($user['profile_type'] ?? '') === 'provider'): ?>
                    <dt class="col-5 text-muted">Badan Usaha</dt><dd class="col-7 fw-bold"><?= esc(($typeProfile['business_form'] ?? '') . ' ' . ($typeProfile['business_name'] ?? '-')) ?></dd>
                    <dt class="col-5 text-muted">NIB / NPWP</dt><dd class="col-7 font-monospace"><?= esc($typeProfile['business_identifier'] ?? '-') ?></dd>
                    <dt class="col-5 text-muted">Bidang Usaha</dt><dd class="col-7"><?= esc($typeProfile['business_field'] ?? '-') ?></dd>
                    <dt class="col-5 text-muted">Alamat Usaha</dt><dd class="col-7"><?= esc($typeProfile['business_address'] ?? '-') ?></dd>
                <?php elseif (($user['profile_type'] ?? '') === 'academic'): ?>
                    <dt class="col-5 text-muted">Institusi</dt><dd class="col-7 fw-bold"><?= esc($typeProfile['institution_name'] ?? '-') ?></dd>
                    <dt class="col-5 text-muted">NIDN / ID</dt><dd class="col-7 font-monospace"><?= esc($typeProfile['professional_identifier'] ?? '-') ?></dd>
                    <dt class="col-5 text-muted">Peran Akademik</dt><dd class="col-7"><?= esc($typeProfile['role_name'] ?? '-') ?></dd>
                <?php else: ?>
                    <dt class="col-5 text-muted">NIK / ID</dt><dd class="col-7 font-monospace"><?= esc($typeProfile['national_identifier'] ?? '-') ?></dd>
                    <dt class="col-5 text-muted">Pekerjaan</dt><dd class="col-7"><?= esc($typeProfile['occupation_status'] ?? '-') ?></dd>
                    <dt class="col-5 text-muted">Organisasi</dt><dd class="col-7"><?= esc($typeProfile['organization_name'] ?? '-') ?></dd>
                <?php endif; ?>
                <dt class="col-5 text-muted border-top pt-2 mt-2">Wilayah Domisili</dt>
                <dd class="col-7 border-top pt-2 mt-2">
                    <?= esc(implode(', ', array_filter([$profile['village_name'] ?? null, $profile['district_name'] ?? null, $profile['regency_name'] ?? null, $profile['province_name'] ?? null])) ?: '-') ?>
                </dd>
                <dt class="col-5 text-muted">Alamat</dt><dd class="col-7"><?= esc($profile['address_line'] ?? '-') ?></dd>
                <dt class="col-5 text-muted">Email Terverifikasi</dt><dd class="col-7"><?= ! empty($user['email_verified_at']) ? date('d M Y H:i', strtotime((string) $user['email_verified_at'])) : '<span class="text-danger">Belum</span>' ?></dd>
                <dt class="col-5 text-muted">Login Terakhir</dt><dd class="col-7"><?= ! empty($user['last_login_at']) ? date('d M Y H:i', strtotime((string) $user['last_login_at'])) : 'Belum pernah' ?></dd>
            </dl>
        </div>
    </div>

    <!-- Manajemen Multi-Role RBAC & Peran Pengadaan -->
    <div class="col-lg-6">
        <div class="wsh-panel p-4 mb-3">
            <h3 class="wsh-panel__title mb-2"><iconify-icon icon="solar:shield-user-bold-duotone" style="color:#d97706;"></iconify-icon><span>Hak Akses Role RBAC (Multi-Role)</span></h3>
            <form action="<?= route_to('workspace.admin.access.users.roles', $user['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="row g-2 mb-3">
                    <?php foreach ($allRoles as $r):
                        $rid = (int) $r['id'];
                        $isPrivRole = in_array($r['key'] ?? '', ['super_administrator', 'administrator'], true);
                        $disabled = ($isPrivRole && empty($isSuperAdmin));
                    ?>
                        <div class="col-sm-6">
                            <label class="p-2 border rounded-3 d-flex align-items-center gap-2 small <?= $disabled ? 'bg-light opacity-75' : '' ?>" style="cursor:pointer;">
                                <input type="checkbox" name="role_ids[]" value="<?= $rid ?>" class="form-check-input mt-0" <?= in_array($rid, $activeRoleIds, true) ? 'checked' : '' ?> <?= $disabled ? 'disabled' : '' ?>>
                                <span class="fw-semibold text-navy text-truncate"><?= esc($r['name']) ?></span>
                            </label>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold"
                        data-confirm="Simpan pembaruan peran RBAC untuk pengguna ini?" data-title="Simpan Role Pengguna" data-type="warning" data-btn-text="Ya, Terapkan">
                    <i class="fas fa-sync me-1"></i> Terapkan Role RBAC
                </button>
            </form>
        </div>

        <div class="wsh-panel p-4">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <h3 class="wsh-panel__title mb-0"><iconify-icon icon="solar:case-minimalistic-bold-duotone" style="color:#059669;"></iconify-icon><span>Peran Pengadaan (PA/PPK/Pokja)</span></h3>
                <button type="button" class="btn btn-sm btn-outline-success rounded-3" data-bs-toggle="modal" data-bs-target="#wsAssignProcModal"><i class="fas fa-plus me-1"></i> Tambah</button>
            </div>
            <?php if (empty($userProcRoles)): ?>
                <p class="small text-muted mb-0">Belum ada penugasan peran pengadaan tercatat pada pengguna ini.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-2">
                    <?php foreach ($userProcRoles as $pr): ?>
                        <div class="p-2.5 border rounded-3 d-flex align-items-center justify-content-between gap-2">
                            <div>
                                <div class="fw-bold text-navy small"><?= esc($pr['role_name'] ?? $pr['role_key']) ?> <span class="badge bg-light text-dark border ms-1"><?= esc($pr['role_key'] ?? '') ?></span></div>
                                <div class="text-muted" style="font-size:0.75rem;"><?= esc($pr['unit_name'] ?? '-') ?></div>
                            </div>
                            <div class="d-flex align-items-center gap-1">
                                <span class="badge <?= ($pr['verification_status'] ?? '') === 'verified' ? 'bg-success-subtle text-success' : (($pr['verification_status'] ?? '') === 'rejected' ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis') ?>">
                                    <?= esc(ucfirst((string) ($pr['verification_status'] ?? 'pending'))) ?>
                                </span>
                                <?php if (($pr['verification_status'] ?? '') === 'pending'): ?>
                                    <form action="<?= route_to('workspace.admin.access.procurement.verify', $pr['id']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?><input type="hidden" name="decision" value="verify">
                                        <button type="submit" class="btn btn-sm btn-success py-0 px-2" data-confirm="Verifikasi penugasan peran pengadaan ini?" data-title="Verifikasi Peran" data-type="success" data-btn-text="Verifikasi"><i class="fas fa-check"></i></button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<!-- Riwayat Verifikasi & Audit -->
<div class="wsh-panel mb-3">
    <div class="wsh-panel__head">
        <div><h3 class="wsh-panel__title"><iconify-icon icon="solar:history-bold-duotone" style="color:#0c5aa6;"></iconify-icon><span>Riwayat Verifikasi &amp; Audit Aktivitas Akun</span></h3></div>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Waktu</th><th>Sumber</th><th>Aksi / Status</th><th>Catatan / Alasan</th></tr></thead>
            <tbody>
                <?php foreach ($verifications as $v): ?>
                    <tr>
                        <td class="small"><?= esc(date('d M Y H:i', strtotime((string) $v['created_at']))) ?></td>
                        <td><span class="badge bg-primary-subtle text-primary">Verifikasi Profil #<?= (int) $v['id'] ?></span></td>
                        <td><span class="badge bg-light text-dark border"><?= esc($v['status']) ?></span></td>
                        <td class="small text-muted"><?= esc($v['notes'] ?: ($v['reason'] ?: '-')) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php foreach ($transitions as $tr): ?>
                    <tr>
                        <td class="small"><?= esc(date('d M Y H:i', strtotime((string) $tr['created_at']))) ?></td>
                        <td><span class="badge bg-info-subtle text-info">Transisi Status</span></td>
                        <td class="small"><code><?= esc($tr['from_state']) ?></code> &rarr; <code><?= esc($tr['to_state']) ?></code></td>
                        <td class="small text-muted"><?= esc($tr['notes'] ?: ($tr['reason'] ?: '-')) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Reset Kata Sandi -->
<div class="modal fade" id="wsResetPwdModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--warning"></div>
            <div class="modal-header border-bottom px-4 py-3"><h5 class="modal-title fw-bold text-navy mb-0">Reset Kata Sandi Pengguna</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <form action="<?= route_to('workspace.admin.access.users.reset-password', $user['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <p class="small text-muted">Isi kata sandi baru secara langsung untuk memaksa pembaruan, atau biarkan kosong untuk mengirim tautan reset via email ke <strong><?= esc($user['email']) ?></strong>.</p>
                    <label class="form-label small fw-bold text-navy">Kata Sandi Baru (Opsional, min. 10 karakter)</label>
                    <input type="password" name="new_password" class="form-control" autocomplete="new-password">
                </div>
                <div class="modal-footer border-top px-4 py-3"><button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">Proses Reset</button></div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Tambah Peran Pengadaan ke User -->
<div class="modal fade" id="wsAssignProcModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 overflow-hidden border-0 shadow-lg">
            <div class="ws-cmodal__bar ws-cmodal__bar--success"></div>
            <div class="modal-header border-bottom px-4 py-3"><h5 class="modal-title fw-bold text-navy mb-0">Tetapkan Peran Pengadaan</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
            <form action="<?= route_to('workspace.admin.access.users.procurement-assign', $user['id']) ?>" method="post">
                <?= csrf_field() ?>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-navy">Peran Pengadaan *</label>
                        <select name="procurement_role_id" class="form-select" required>
                            <option value="">-- Pilih Peran --</option>
                            <?php foreach ($masterProcRoles as $mp): ?>
                                <option value="<?= (int) $mp['id'] ?>">[<?= esc($mp['key']) ?>] <?= esc($mp['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold text-navy">OPD Penugasan (Opsional)</label>
                        <select name="organization_unit_id" class="form-select">
                            <option value="">-- Sesuai OPD Profil --</option>
                            <?php foreach ($opds as $o): ?>
                                <option value="<?= (int) $o['id'] ?>"><?= esc($o['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="auto_verify" value="1" id="procAutoVerif" checked>
                        <label class="form-check-label small fw-semibold text-navy" for="procAutoVerif">Langsung tandai Terverifikasi (Verified)</label>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3"><button type="button" class="btn btn-outline-secondary rounded-3" data-bs-dismiss="modal">Batal</button><button type="submit" class="btn btn-success rounded-3 px-4 fw-semibold">Simpan Penugasan</button></div>
            </form>
        </div>
    </div>
</div>

<?= $this->endSection() ?>
