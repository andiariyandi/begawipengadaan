<?php
$activeAccessTab = $activeAccessTab ?? 'users';
$isSuper         = ! empty($isSuperAdmin);
$accessTabs      = [
    ['key' => 'users',           'label' => 'Kelola Pengguna',     'url' => route_to('workspace.admin.access.users'),           'icon' => 'fas fa-users-cog'],
    ['key' => 'verifications',   'label' => 'Verifikasi Akun',     'url' => route_to('workspace.admin.access.verifications'),   'icon' => 'fas fa-id-card'],
    ['key' => 'change_requests', 'label' => 'Perubahan Profil',    'url' => route_to('workspace.admin.access.change-requests'), 'icon' => 'fas fa-user-edit'],
    ['key' => 'opd',             'label' => 'Unit Organisasi',     'url' => route_to('workspace.admin.access.opd'),             'icon' => 'fas fa-building'],
    ['key' => 'procurement',     'label' => 'Peran Pengadaan',     'url' => route_to('workspace.admin.access.procurement'),     'icon' => 'fas fa-briefcase'],
    ['key' => 'role_requests',   'label' => 'Permohonan Role',     'url' => route_to('workspace.admin.access.role-requests'),   'icon' => 'fas fa-user-tag'],
];
if ($isSuper) {
    $accessTabs[] = ['key' => 'roles', 'label' => 'Role & Matrix RBAC', 'url' => route_to('workspace.admin.access.roles'), 'icon' => 'fas fa-user-shield'];
}
?>
<div class="wsh-panel p-2 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap gap-1">
            <?php foreach ($accessTabs as $t): ?>
                <a href="<?= esc($t['url'], 'attr') ?>"
                   class="btn btn-sm <?= $activeAccessTab === $t['key'] ? 'btn-primary fw-semibold' : 'btn-light text-dark' ?> rounded-3 px-2.5 py-1.5"
                   style="font-size: 0.78rem;">
                    <i class="<?= esc($t['icon'], 'attr') ?> me-1"></i><?= esc($t['label']) ?>
                </a>
            <?php endforeach; ?>
        </div>
        <div class="d-flex flex-wrap gap-1">
            <a href="<?= route_to('workspace.admin.approval-hub') ?>" class="btn btn-sm btn-warning text-dark rounded-3 px-2.5 py-1.5 fw-semibold" style="font-size: 0.78rem;">
                <i class="fas fa-tasks me-1"></i>Approval Hub
            </a>
            <a href="<?= route_to('workspace.admin.access.users.create') ?>" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold" style="font-size: 0.78rem;">
                <i class="fas fa-user-plus me-1"></i>Tambah Pengguna
            </a>
        </div>
    </div>
</div>
