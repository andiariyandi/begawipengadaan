<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/access/_nav', ['activeAccessTab' => 'users', 'isSuperAdmin' => $isSuperAdmin ?? false]) ?>

<!-- KPI Summary Strip -->
<div class="wsh-kpi-grid wsh-kpi-grid--compact mb-3">
    <a href="<?= route_to('workspace.admin.access.users') ?>?tab=all" class="wsh-kpi-card text-decoration-none">
        <div class="wsh-kpi-card__ico"><iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon></div>
        <div class="wsh-kpi-card__meta">
            <span class="wsh-kpi-card__label">Total Pengguna</span>
            <div class="wsh-kpi-card__val"><?= number_format((int) ($stats['total'] ?? 0)) ?></div>
            <span class="wsh-kpi-card__sub text-success"><?= number_format((int) ($stats['active'] ?? 0)) ?> aktif</span>
        </div>
    </a>
    <a href="<?= route_to('workspace.admin.access.users') ?>?tab=pending" class="wsh-kpi-card <?= ((int) ($stats['pending'] ?? 0) > 0) ? 'is-alert' : '' ?> text-decoration-none">
        <div class="wsh-kpi-card__ico is-amber"><iconify-icon icon="solar:user-check-rounded-bold-duotone"></iconify-icon></div>
        <div class="wsh-kpi-card__meta">
            <span class="wsh-kpi-card__label">Antrean Verifikasi</span>
            <div class="wsh-kpi-card__val"><?= number_format((int) ($stats['pending'] ?? 0)) ?></div>
            <span class="wsh-kpi-card__sub"><?= (int) ($stats['pending_verif'] ?? 0) ?> tiket verif</span>
        </div>
    </a>
    <a href="<?= route_to('workspace.admin.access.change-requests') ?>" class="wsh-kpi-card text-decoration-none">
        <div class="wsh-kpi-card__ico is-sky"><iconify-icon icon="solar:pen-new-square-bold-duotone"></iconify-icon></div>
        <div class="wsh-kpi-card__meta">
            <span class="wsh-kpi-card__label">Perubahan Profil</span>
            <div class="wsh-kpi-card__val"><?= number_format((int) ($stats['pending_change'] ?? 0)) ?></div>
            <span class="wsh-kpi-card__sub">antrean review</span>
        </div>
    </a>
    <a href="<?= route_to('workspace.admin.access.users') ?>?tab=suspended" class="wsh-kpi-card text-decoration-none">
        <div class="wsh-kpi-card__ico is-rose"><iconify-icon icon="solar:shield-warning-bold-duotone"></iconify-icon></div>
        <div class="wsh-kpi-card__meta">
            <span class="wsh-kpi-card__label">Nonaktif / Ditolak</span>
            <div class="wsh-kpi-card__val"><?= number_format((int) ($stats['suspended'] ?? 0)) ?></div>
            <span class="wsh-kpi-card__sub">suspended / rejected</span>
        </div>
    </a>
</div>

<?php
$anomalies = (int) (($stats['mismatch_verif'] ?? 0) + ($stats['no_role_active'] ?? 0) + ($stats['asn_unlinked'] ?? 0));
$accessAuditMetrics = [
    ['label' => 'Mismatch Status Verifikasi', 'value' => (int) ($stats['mismatch_verif'] ?? 0), 'suffix' => 'akun', 'tone' => 'warning'],
    ['label' => 'Akun Aktif Tanpa Role',      'value' => (int) ($stats['no_role_active'] ?? 0), 'suffix' => 'akun', 'tone' => 'warning'],
    ['label' => 'ASN Belum Tertaut OPD Resmi','value' => (int) ($stats['asn_unlinked'] ?? 0),   'suffix' => 'profil','tone' => 'warning'],
];
?>

<!-- Filter & Tabs -->
<div class="wsh-panel p-3 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex flex-wrap gap-1">
            <a href="<?= route_to('workspace.admin.access.users') ?>?tab=all" class="btn btn-sm <?= $tab === 'all' ? 'btn-primary fw-semibold' : 'btn-outline-secondary' ?> rounded-3">Semua Pengguna</a>
            <a href="<?= route_to('workspace.admin.access.users') ?>?tab=pending" class="btn btn-sm <?= $tab === 'pending' ? 'btn-warning text-dark fw-semibold' : 'btn-outline-secondary' ?> rounded-3">Perlu Verifikasi (<?= (int) ($stats['pending'] ?? 0) ?>)</a>
            <a href="<?= route_to('workspace.admin.access.users') ?>?tab=suspended" class="btn btn-sm <?= $tab === 'suspended' ? 'btn-danger fw-semibold' : 'btn-outline-secondary' ?> rounded-3">Ditangguhkan / Ditolak</a>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-1">
            <?= view('main/workspace/components/_audit_integritas_modal', [
                'modalId'          => 'wsAuditAccessUsersModal',
                'title'            => 'Audit Integritas Data Akses & Akun',
                'subtitle'         => 'Keselarasan antrean verifikasi akun, role aktif, dan tautan OPD ASN.',
                'buttonLabel'      => 'Audit Integritas',
                'anomTotal'        => $anomalies,
                'metrics'          => $accessAuditMetrics,
                'reconcileAction'  => route_to('workspace.admin.access.reconcile'),
                'reconcileLabel'   => 'Selaraskan Sekarang',
                'reconcileVariant' => $anomalies > 0 ? 'warning' : 'primary',
                'reconcileNote'    => 'Menyelaraskan antrean verifikasi yang tertinggal, fallback role akun aktif, dan tautan OPD ASN secara aman tanpa migrasi DB.',
            ]) ?>
            <form id="wsBulkUserForm" action="<?= route_to('workspace.admin.access.users.bulk-verif') ?>" method="post" class="d-flex flex-wrap gap-1">
                <?= csrf_field() ?>
                <input type="hidden" name="bulk_action" id="wsBulkUserAction" value="activate">
                <button type="button" class="btn btn-sm btn-success rounded-3 px-2.5" onclick="wsSubmitBulkUsers('activate')">
                    <i class="fas fa-check-double me-1"></i> Aktifkan Terpilih
                </button>
                <button type="button" class="btn btn-sm btn-outline-danger rounded-3 px-2.5" onclick="wsSubmitBulkUsers('reject')">
                    <i class="fas fa-ban me-1"></i> Tolak Terpilih
                </button>
            </form>
        </div>
    </div>

    <form method="get" action="<?= route_to('workspace.admin.access.users') ?>" class="row g-2 align-items-end pt-2 border-top">
        <input type="hidden" name="tab" value="<?= esc($tab, 'attr') ?>">
        <div class="col-md-3">
            <label class="form-label small fw-bold text-navy mb-1">Tipe Profil</label>
            <select name="profile_type" class="form-select form-select-sm">
                <option value="">Semua Tipe</option>
                <option value="asn" <?= ($filters['profile_type'] ?? '') === 'asn' ? 'selected' : '' ?>>ASN</option>
                <option value="provider" <?= ($filters['profile_type'] ?? '') === 'provider' ? 'selected' : '' ?>>Penyedia PBJ</option>
                <option value="academic" <?= ($filters['profile_type'] ?? '') === 'academic' ? 'selected' : '' ?>>Akademisi</option>
                <option value="public" <?= ($filters['profile_type'] ?? '') === 'public' ? 'selected' : '' ?>>Masyarakat Umum</option>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small fw-bold text-navy mb-1">Unit Organisasi (OPD)</label>
            <select name="opd_id" class="form-select form-select-sm">
                <option value="0">Semua OPD Resmi</option>
                <?php foreach ($opds as $o): ?>
                    <option value="<?= (int) $o['id'] ?>" <?= (int) ($filters['opd_id'] ?? 0) === (int) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-bold text-navy mb-1">Role RBAC</label>
            <select name="role_id" class="form-select form-select-sm">
                <option value="0">Semua Role</option>
                <?php foreach ($roles as $r): ?>
                    <option value="<?= (int) $r['id'] ?>" <?= (int) ($filters['role_id'] ?? 0) === (int) $r['id'] ? 'selected' : '' ?>><?= esc($r['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-2 d-flex gap-1">
            <button type="submit" class="btn btn-sm btn-primary flex-grow-1 rounded-3"><i class="fas fa-filter me-1"></i> Filter</button>
            <a href="<?= route_to('workspace.admin.access.users') ?>" class="btn btn-sm btn-outline-secondary rounded-3" title="Reset"><i class="fas fa-undo"></i></a>
        </div>
    </form>
</div>

<!-- Users Unified Smart DataTable -->
<div class="wsh-panel">
    <div class="wsh-panel__head">
        <div>
            <h2 class="wsh-panel__title"><iconify-icon icon="solar:users-group-two-rounded-bold-duotone" style="color:#0c5aa6;"></iconify-icon><span>Daftar Pengguna Sistem (<?= count($users) ?>)</span></h2>
            <span class="wsh-panel__sub">Data lengkap identitas pengguna (tanpa masking untuk Admin/Super Admin). Klik nama untuk membuka Detail 360&deg;.</span>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th width="36"><input type="checkbox" id="wsChkAllUsers" class="form-check-input"></th>
                    <th>Nama &amp; Identitas</th>
                    <th>Tipe</th>
                    <th>OPD / Instansi</th>
                    <th>Role RBAC</th>
                    <th>Status</th>
                    <th class="text-end" width="160">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u):
                    $st = (string) ($u['account_status'] ?? 'draft');
                    $stBadge = match ($st) {
                        'active'               => ['bg-success-subtle text-success', 'Aktif'],
                        'pending_verification', 'pending_approval', 'submitted' => ['bg-warning-subtle text-warning-emphasis', 'Menunggu Verifikasi'],
                        'revision_required'    => ['bg-info-subtle text-info', 'Perlu Revisi'],
                        'suspended'            => ['bg-danger-subtle text-danger', 'Ditangguhkan'],
                        'rejected'             => ['bg-danger-subtle text-danger', 'Ditolak'],
                        default                => ['bg-secondary-subtle text-secondary', ucfirst($st)],
                    };
                    $instText = match ($u['profile_type'] ?? 'public') {
                        'asn'      => $u['opd_name'] ?: '-',
                        'provider' => $u['business_name'] ?: '-',
                        'academic' => $u['academic_inst'] ?: '-',
                        default    => $u['public_org'] ?: 'Masyarakat Umum',
                    };
                    $ptBadge = match ($u['profile_type'] ?? 'public') {
                        'asn'      => 'bg-primary-subtle text-primary',
                        'provider' => 'bg-emerald-subtle text-success',
                        'academic' => 'bg-info-subtle text-info',
                        default    => 'bg-secondary-subtle text-secondary',
                    };
                ?>
                    <tr>
                        <td><input type="checkbox" name="selected_ids[]" value="<?= (int) $u['id'] ?>" class="form-check-input ws-user-chk" form="wsBulkUserForm"></td>
                        <td>
                            <span role="button" tabindex="0" class="fw-bold text-navy ws-user-trigger d-inline-block" data-ws-user-id="<?= (int) $u['id'] ?>">
                                <?= esc($u['name'] ?: $u['username']) ?>
                            </span>
                            <div class="small text-muted">
                                @<?= esc($u['username']) ?> &middot; <?= esc($u['email']) ?>
                                <?php if (! empty($u['nip'])): ?><span class="ms-1 font-monospace text-dark">NIP: <?= esc($u['nip']) ?></span><?php endif; ?>
                            </div>
                        </td>
                        <td><span class="badge <?= $ptBadge ?>"><?= strtoupper(esc((string) ($u['profile_type'] ?? 'public'))) ?></span></td>
                        <td class="small" style="max-width:220px;"><?= esc($instText) ?></td>
                        <td class="small">
                            <?php if (! empty($u['role_names'])): ?>
                                <span class="badge bg-light text-dark border"><?= esc($u['role_names']) ?></span>
                            <?php else: ?>
                                <span class="badge bg-danger-subtle text-danger">Belum Ada Role</span>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge <?= $stBadge[0] ?>"><?= esc($stBadge[1]) ?></span></td>
                        <td class="text-end text-nowrap">
                            <a href="<?= route_to('workspace.admin.access.users.detail', $u['id']) ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Detail 360°"><i class="fas fa-eye"></i></a>
                            <a href="<?= route_to('workspace.admin.access.users.edit', $u['id']) ?>" class="btn btn-sm btn-outline-secondary rounded-2" title="Ubah Data"><i class="fas fa-edit"></i></a>
                            <?php if ($st !== 'active'): ?>
                                <form action="<?= route_to('workspace.admin.access.users.activate', $u['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-success rounded-2"
                                            data-confirm="Setujui &amp; aktifkan akun <?= esc($u['name'] ?: $u['username'], 'attr') ?> sekarang?"
                                            data-title="Aktifkan Pengguna" data-type="success" data-btn-text="Ya, Aktifkan" title="Aktifkan">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var allChk = document.getElementById('wsChkAllUsers');
    if (allChk) {
        allChk.addEventListener('change', function () {
            document.querySelectorAll('.ws-user-chk').forEach(function (c) { c.checked = allChk.checked; });
        });
    }
});
function wsSubmitBulkUsers(action) {
    var checked = document.querySelectorAll('.ws-user-chk:checked');
    if (!checked || checked.length === 0) {
        if (window.BegawiModal && window.BegawiModal.status) {
            window.BegawiModal.status({ type: 'warning', title: 'Belum Ada Pilihan', message: 'Centang minimal satu pengguna terlebih dahulu.', badge: 'Bulk Action' });
        }
        return;
    }
    document.getElementById('wsBulkUserAction').value = action;
    var form = document.getElementById('wsBulkUserForm');
    if (window.BegawiModal && window.BegawiModal.confirm) {
        window.BegawiModal.confirm({
            type: action === 'activate' ? 'success' : 'danger',
            title: action === 'activate' ? 'Aktifkan Massal (' + checked.length + ' Akun)' : 'Tolak Massal (' + checked.length + ' Akun)',
            message: action === 'activate'
                ? 'Semua akun terpilih akan diaktifkan beserta persetujuan verifikasi profilnya.'
                : 'Semua akun terpilih akan ditandai ditolak. Tuliskan alasan penolakan di bawah.',
            btnText: action === 'activate' ? 'Ya, Aktifkan' : 'Ya, Tolak',
            requireInput: action === 'reject',
            inputLabel: 'Alasan Penolakan Massal',
            inputName: 'reason'
        }).then(function (ok) {
            if (ok) {
                if (typeof ok === 'string') {
                    var inp = document.createElement('input');
                    inp.type = 'hidden'; inp.name = 'reason'; inp.value = ok;
                    form.appendChild(inp);
                }
                form.submit();
            }
        });
    } else {
        form.submit();
    }
}
</script>

<?= $this->endSection() ?>
