<?php
/**
 * Context-Aware Role-Driven Mobile Bottom Navigation Bar for Workspace (< 992px Only)
 * Adapts buttons and badges dynamically based on active user role & current route.
 * Automatically hidden on distraction-free assessment/exam rooms ($hideMobBottomBar).
 */
if (! empty($hideMobBottomBar) || ! empty($GLOBALS['ws_hide_mob_bottombar'])) {
    return;
}

$rawPath = (string) service('uri')->getPath();
$currentPath = ltrim(preg_replace('#^index\.php/?#', '', trim($rawPath, '/')) ?? '', '/');

// Hide automatically inside interactive quiz/exam screens to preserve focus
if (str_contains($currentPath, 'kerjakan') || str_contains($currentPath, '/quiz')) {
    return;
}

$roles      = (array) session()->get('roles');
$wsUserId   = (int) (session()->get('user_id') ?: 0);

$isSuperAdmin        = in_array('super_administrator', $roles, true);
$isAdmin             = $isSuperAdmin || in_array('administrator', $roles, true);
$isAdminPembelajaran = in_array('admin_arenabelajar', $roles, true);
$isAdminEvent        = in_array('admin_event', $roles, true);
$isOperator          = in_array('operator', $roles, true) || $isAdminPembelajaran || $isAdminEvent;
$isTrainer           = in_array('trainer', $roles, true);

// Determine highest-context active portal tab when inside workspace
$isInAdminRoute    = str_starts_with($currentPath, 'workspace/admin');
$isInOperatorRoute = str_starts_with($currentPath, 'workspace/operator');
$isInTrainerRoute  = str_starts_with($currentPath, 'workspace/trainer');

$activeRoleMode = 'participant';
if ($isAdmin && ($isInAdminRoute || (! $isInOperatorRoute && ! $isInTrainerRoute))) {
    $activeRoleMode = 'admin';
} elseif ($isOperator && ($isInOperatorRoute || ! $isTrainer || ! str_starts_with($currentPath, 'workspace/peserta'))) {
    if ($isInOperatorRoute || (! str_starts_with($currentPath, 'workspace/peserta') && ! $isInTrainerRoute && $currentPath !== 'workspace')) {
        $activeRoleMode = 'operator';
    } elseif ($currentPath === 'workspace/operator') {
        $activeRoleMode = 'operator';
    }
}
if ($activeRoleMode === 'participant' && $isOperator && ! $isTrainer && str_starts_with($currentPath, 'workspace/operator')) {
    $activeRoleMode = 'operator';
} elseif ($activeRoleMode === 'participant' && $isTrainer && ($isInTrainerRoute || (! $isOperator && ! str_starts_with($currentPath, 'workspace/peserta')))) {
    $activeRoleMode = 'trainer';
} elseif ($activeRoleMode === 'participant' && $isOperator && ! str_starts_with($currentPath, 'workspace/peserta')) {
    $activeRoleMode = 'operator';
}

// Re-use lightweight notification & badge counts cleanly
$unreadCount = 0;
if ($wsUserId > 0) {
    try {
        $notifService = new \App\Services\NotificationService();
        $unreadCount  = (int) $notifService->unreadCount($wsUserId, $roles);
    } catch (\Throwable $e) {
        $unreadCount = 0;
    }
}

$isMatch = static function (string $prefix) use ($currentPath): bool {
    $prefix = trim($prefix, '/');
    return $currentPath === $prefix || str_starts_with($currentPath, $prefix . '/');
};

$slots = [];
if ($activeRoleMode === 'admin') {
    $slots = [
        ['label' => 'Eksekutif', 'icon' => 'fas fa-crown',       'url' => route_to('workspace.admin.home'),        'active' => $currentPath === 'workspace/admin'],
        ['label' => 'Approval',  'icon' => 'fas fa-stamp',       'url' => route_to('workspace.operator.approvals'), 'active' => $isMatch('workspace/operator/approval')],
        ['label' => 'Audit RUP', 'icon' => 'fas fa-microscope',  'url' => route_to('workspace.rup-audit.index'),   'active' => $isMatch('workspace/audit-rup')],
        ['label' => 'Dashboard', 'icon' => 'fas fa-tachometer-alt', 'url' => site_url('dashboard'),                'active' => false],
    ];
} elseif ($activeRoleMode === 'operator') {
    $slots = [
        ['label' => 'Beranda',  'icon' => 'fas fa-home',           'url' => route_to('workspace.operator.home'),          'active' => $currentPath === 'workspace/operator'],
        ['label' => 'Approval', 'icon' => 'fas fa-stamp',          'url' => route_to('workspace.operator.approvals'),     'active' => $isMatch('workspace/operator/approval')],
        ['label' => 'Kelas',    'icon' => 'fas fa-sitemap',        'url' => route_to('workspace.operator.class-trainers'), 'active' => $isMatch('workspace/operator/penugasan-kelas') || $isMatch('workspace/operator/monitoring')],
        ['label' => 'Event',    'icon' => 'fas fa-calendar-check', 'url' => route_to('workspace.operator.events'),        'active' => $isMatch('workspace/operator/event') || $isMatch('workspace/operator/presensi')],
    ];
} elseif ($activeRoleMode === 'trainer') {
    $slots = [
        ['label' => 'Beranda',     'icon' => 'fas fa-home',            'url' => route_to('workspace.trainer.home'),        'active' => $currentPath === 'workspace/trainer'],
        ['label' => 'Kelas Ampu',  'icon' => 'fas fa-chalkboard-teacher', 'url' => route_to('workspace.trainer.classes'),  'active' => $isMatch('workspace/trainer/kelas')],
        ['label' => 'Materi/Kuis', 'icon' => 'fas fa-book-open',       'url' => route_to('workspace.trainer.all-quizzes'), 'active' => $isMatch('workspace/trainer/kuis') || $isMatch('workspace/trainer/materi')],
        ['label' => 'Event',       'icon' => 'fas fa-calendar-alt',    'url' => route_to('workspace.trainer.events'),      'active' => $isMatch('workspace/trainer/event')],
    ];
} else {
    $slots = [
        ['label' => 'Beranda',    'icon' => 'fas fa-compass',       'url' => route_to('workspace.home'),                     'active' => $currentPath === 'workspace'],
        ['label' => 'Kelas Saya', 'icon' => 'fas fa-graduation-cap', 'url' => route_to('workspace.participant.classes'),     'active' => $isMatch('workspace/peserta/kelas-saya') || $isMatch('workspace/peserta/pembelajaran') || $isMatch('workspace/peserta/tugas')],
        ['label' => 'Event Saya', 'icon' => 'fas fa-calendar-alt',  'url' => route_to('workspace.participant.events'),       'active' => $isMatch('workspace/peserta/event-saya') || $isMatch('workspace/peserta/presensi')],
        ['label' => 'Sertifikat', 'icon' => 'fas fa-award',         'url' => route_to('workspace.participant.certificates'), 'active' => $isMatch('workspace/peserta/sertifikat') || $isMatch('workspace/peserta/transkrip')],
    ];
}
?>

<?php if (empty($hideSidebar)): ?>
    <!-- Backdrop for Mobile Workspace Sidebar Drawer (< 992px) -->
    <div class="ws-mob-drawer-backdrop d-lg-none" id="wsMobDrawerBackdrop" aria-hidden="true"></div>
<?php endif; ?>

<nav class="ws-mob-bottombar d-lg-none" aria-label="Navigasi Workspace Mobile">
    <?php foreach ($slots as $slot): ?>
        <a href="<?= esc((string) $slot['url'], 'attr') ?>" class="ws-mob-navitem <?= ! empty($slot['active']) ? 'is-active' : '' ?>">
            <i class="<?= esc($slot['icon'], 'attr') ?>"></i>
            <span><?= esc($slot['label']) ?></span>
        </a>
    <?php endforeach; ?>

    <?php if (empty($hideSidebar)): ?>
        <button type="button" class="ws-mob-navitem ws-mob-navitem--drawer" id="wsMobDrawerTrigger" aria-expanded="false" aria-controls="wsSidebarDrawerAside">
            <span class="ws-mob-ico-wrap">
                <i class="fas fa-th-large"></i>
                <?php if ($unreadCount > 0): ?>
                    <span class="ws-mob-badge"><?= $unreadCount > 99 ? '99+' : $unreadCount ?></span>
                <?php endif; ?>
            </span>
            <span>Menu WS</span>
        </button>
    <?php else: ?>
        <a href="<?= esc(route_to('workspace.home'), 'attr') ?>" class="ws-mob-navitem">
            <i class="fas fa-arrow-left"></i>
            <span>Keluar</span>
        </a>
    <?php endif; ?>
</nav>

<script>
(function () {
    document.body.classList.add('has-ws-bottombar');

    var trigger  = document.getElementById('wsMobDrawerTrigger');
    var backdrop = document.getElementById('wsMobDrawerBackdrop');
    var closeBtn = document.getElementById('wsMobDrawerClose');

    function setDrawer(open) {
        document.body.classList.toggle('is-ws-mob-drawer-open', !!open);
        if (trigger) {
            trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
    }

    if (trigger) {
        trigger.addEventListener('click', function () {
            setDrawer(!document.body.classList.contains('is-ws-mob-drawer-open'));
        });
    }
    if (backdrop) {
        backdrop.addEventListener('click', function () { setDrawer(false); });
    }
    if (closeBtn) {
        closeBtn.addEventListener('click', function () { setDrawer(false); });
    }
    document.addEventListener('keydown', function (ev) {
        if (ev.key === 'Escape' && document.body.classList.contains('is-ws-mob-drawer-open')) {
            setDrawer(false);
        }
    });
})();
</script>
