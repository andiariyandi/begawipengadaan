<?php
/**
 * Single Source of Truth for Workspace Role-Aware Menu Groups & Live Badges.
 * Used identically by Desktop Sticky Sidebar (`sidebar.php`) and Mobile Unified Side Drawer (`mobile_menu.php`).
 */
if (isset($GLOBALS['__bp_ws_menu_data'])) {
    return;
}

$rawUriPath  = trim((string) service('uri')->getPath(), '/');
$currentPath = ltrim(preg_replace('#^index\.php/?#', '', $rawUriPath) ?? $rawUriPath, '/');

$roles     = (array) session()->get('roles');
$authSvc   = new \App\Services\Identity\AuthorizationService();
$rolesNorm = $authSvc->normalizeRoles($roles);
$hasRole   = static fn(string $role): bool => in_array(strtolower($role), $rolesNorm, true);

$prefixAdminRoles = [];
foreach ($rolesNorm as $rClean) {
    if (str_starts_with($rClean, 'admin_')) {
        $prefixAdminRoles[] = $rClean;
    }
}

$isSuperAdmin        = $authSvc->isSuperAdmin();
$isAdmin             = $authSvc->isFullAdmin($rolesNorm);
$canAdminLearning    = $authSvc->canAccessWorkspaceModule('learning', $rolesNorm);
$canAdminEvent       = $authSvc->canAccessWorkspaceModule('events', $rolesNorm);
$canAdminRegulations = $authSvc->canAccessWorkspaceModule('regulations', $rolesNorm);
$canAdminKnowledge   = $authSvc->canAccessWorkspaceModule('knowledge', $rolesNorm);
$canAdminNews        = $authSvc->canAccessWorkspaceModule('news', $rolesNorm);
$isTrainer           = $hasRole('trainer') || $hasRole('instructor');
$hasPrefixAdmin      = ! empty($prefixAdminRoles);

$roleLabel = $authSvc->resolveWorkspaceRoleLabel($rolesNorm);

$roleTone = match (true) {
    $isSuperAdmin => 'is-gold',
    $isAdmin      => 'is-navy',
    $canAdminLearning || $canAdminEvent || $canAdminRegulations || $canAdminKnowledge || $canAdminNews || $hasPrefixAdmin => 'is-indigo',
    $isTrainer    => 'is-emerald',
    default       => 'is-default',
};

$displayName = (string) (session()->get('name') ?: session()->get('username') ?: 'Pengguna');
$initials    = strtoupper(mb_substr($displayName, 0, 1, 'UTF-8'));

$wsUserId = (int) (session()->get('user_id') ?: 0);
$wsEmail  = (string) (session()->get('email') ?: '');
$db       = db_connect();

$wsUnreadCount = 0;
$wsTicketBadge = 0;
$badgeMap      = [];

if ($wsUserId > 0) {
    try {
        $wsNotifService = new \App\Services\NotificationService();
        $wsUnreadCount  = $wsNotifService->unreadCount($wsUserId, (array) $roles);
    } catch (\Throwable) {
    }

    try {
        if ($db->tableExists('contact_messages') && $wsEmail !== '') {
            $wsTicketBadge = (int) $db->table('contact_messages')
                ->where('sender_email', $wsEmail)
                ->whereIn('status', ['replied', 'waiting_user'])
                ->countAllResults();
        }
    } catch (\Throwable) {
    }

    try {
        if ($isAdmin) {
            $badgeMap['verifications']       = (int) $db->table('profile_verifications')->whereIn('status', ['pending', 'in_review'])->countAllResults();
            $badgeMap['profile_changes']     = (int) $db->table('profile_change_requests')->whereIn('status', ['submitted', 'in_review'])->countAllResults();
            $badgeMap['role_requests']       = (int) $db->table('role_requests')->whereIn('status', ['submitted', 'in_review'])->countAllResults();
            $badgeMap['procurement_pending'] = (int) $db->table('user_procurement_roles upr')
                ->join('users u', 'u.id = upr.user_id', 'inner')
                ->where('u.deleted_at IS NULL', null, false)
                ->where('upr.verification_status', 'pending')
                ->countAllResults();
            $badgeMap['approval_hub']        = (int) ((new \App\Services\Workspace\ApprovalHubService($db))->getPendingCounts()['general'] ?? 0);
        }
        if ($isTrainer) {
            $tClassRows = $db->table('class_trainers')
                ->select('class_id')
                ->where(['user_id' => $wsUserId, 'status' => 'active'])
                ->get()->getResultArray();
            $tClassIds = array_values(array_unique(array_map(static fn($r): int => (int) ($r['class_id'] ?? 0), $tClassRows)));
            $badgeMap['trainer_classes'] = count($tClassIds);
            $badgeMap['trainer_pending_reviews'] = $tClassIds !== []
                ? (int) $db->table('assignment_submissions s')
                    ->join('assignments a', 'a.id = s.assignment_id')
                    ->whereIn('a.class_id', $tClassIds)
                    ->whereIn('s.status', ['submitted', 'in_review'])
                    ->countAllResults()
                : 0;

            $badgeMap['trainer_events'] = (int) $db->table('event_registrations er')
                ->join('events e', 'e.id = er.event_id')
                ->where('er.user_id', $wsUserId)
                ->where('e.deleted_at IS NULL')
                ->countAllResults();
        }
        $badgeMap['participant_classes'] = (int) $db->table('enrollments')
            ->where('user_id', $wsUserId)
            ->whereIn('status', ['pending', 'active', 'completed'])
            ->countAllResults();
        $badgeMap['participant_events'] = (int) $db->table('event_registrations er')
            ->join('events e', 'e.id = er.event_id')
            ->where('er.user_id', $wsUserId)
            ->where('e.deleted_at IS NULL')
            ->countAllResults();
        $badgeMap['participant_certs'] = (int) $db->table('certificates')
            ->where(['user_id' => $wsUserId, 'status' => 'issued'])
            ->countAllResults();
    } catch (\Throwable) {
    }
}

$normalizeUrlPath = static function (?string $url): string {
    if (empty($url)) {
        return '';
    }
    $raw = trim((string) (parse_url($url, PHP_URL_PATH) ?? ''), '/');
    return ltrim(preg_replace('#^index\.php/?#', '', $raw) ?? $raw, '/');
};

$isCurrent = static function (?string $url) use ($currentPath, $normalizeUrlPath): bool {
    if (empty($url) || str_starts_with($url, '#')) {
        return false;
    }
    $path = $normalizeUrlPath($url);
    if ($path === '') {
        return false;
    }

    // Exact match roots so sibling sub-pages don't highlight parent roots
    if (in_array($path, ['workspace', 'workspace/admin', 'workspace/trainer', 'dashboard'], true)) {
        return $currentPath === $path;
    }

    if ($path === 'workspace/admin/event') {
        return $currentPath === 'workspace/admin/event'
            || (str_starts_with($currentPath, 'workspace/admin/event/') && ! str_starts_with($currentPath, 'workspace/admin/event/tambah'));
    }
    if ($path === 'workspace/admin/event/tambah') {
        $reqCat = strtolower(trim((string) (service('request')->getGet('kategori') ?? '')));
        $urlIsRapat = str_contains((string) $url, 'kategori=rapat');
        if ($currentPath !== 'workspace/admin/event/tambah') {
            return false;
        }
        return $urlIsRapat ? ($reqCat === 'rapat') : ($reqCat !== 'rapat');
    }

    // Profile parent shouldn't stay active when viewing Role Requests
    if ($path === 'workspace/profil') {
        return $currentPath === 'workspace/profil'
            || (str_starts_with($currentPath, 'workspace/profil/') && ! str_starts_with($currentPath, 'workspace/profil/pengajuan-role'));
    }

    // Participant "Kelas Belajar Saya" also highlights active classroom / detail views
    if ($path === 'workspace/peserta/kelas-saya') {
        return $currentPath === $path
            || str_starts_with($currentPath, 'workspace/peserta/kelas/')
            || str_starts_with($currentPath, 'workspace/peserta/lesson/')
            || str_starts_with($currentPath, 'workspace/peserta/quiz/');
    }

    // Trainer "Kelas & Kurikulum Saya" also highlights class edit/detail views
    if ($path === 'workspace/trainer/kelas-saya') {
        return $currentPath === $path
            || (str_starts_with($currentPath, 'workspace/trainer/kelas/') && ! str_contains($currentPath, '/submission'));
    }

    return $currentPath === $path || str_starts_with($currentPath, $path . '/');
};

$renderLink = static function (string $label, ?string $url, string $icon, bool $active = false, ?int $badgeCount = null, string $badgeColor = 'bg-danger'): string {
    $class     = 'workspace-sidebar__link bp-drawer-link' . ($active ? ' is-active' : '');
    $badgeHtml = '';
    if ($badgeCount !== null && $badgeCount > 0) {
        $badgeText = $badgeCount > 99 ? '99+' : (string) $badgeCount;
        $badgeHtml = '<span class="badge ' . esc($badgeColor) . ' ws-nav-badge ms-auto">' . $badgeText . '</span>';
    }
    if ($url === null) {
        return '<span class="' . $class . ' is-disabled" aria-disabled="true">'
            . '<span class="d-flex align-items-center gap-2 bp-drawer-link__label"><i class="' . esc($icon) . ' text-muted"></i> <span class="bp-drawer-link__text">' . esc($label) . '</span></span>'
            . '<small>Segera</small></span>';
    }
    if (str_starts_with($url, '#')) {
        return '<a class="' . $class . ' d-flex align-items-center justify-content-between" href="' . esc($url) . '" data-bs-toggle="modal" data-bs-target="' . esc($url) . '">'
            . '<span class="d-flex align-items-center gap-2 bp-drawer-link__label"><i class="' . esc($icon) . '"></i> <span class="bp-drawer-link__text">' . esc($label) . '</span></span>'
            . $badgeHtml
            . '</a>';
    }
    return '<a class="' . $class . ' d-flex align-items-center justify-content-between" href="' . esc($url) . '">'
        . '<span class="d-flex align-items-center gap-2 bp-drawer-link__label"><i class="' . esc($icon) . '"></i> <span class="bp-drawer-link__text">' . esc($label) . '</span></span>'
        . $badgeHtml
        . '</a>';
};

$canAccessRupAudit = false;
try {
    $canAccessRupAudit = \App\Services\RupAudit\RupAccessHelper::canAccess($wsUserId, $roles);
} catch (\Throwable) {
    $canAccessRupAudit = false;
}

$menuGroups = [];

$addGroup = static function (string $key, string $title, string $groupIcon, array $items, bool $defaultOpen = true) use (&$menuGroups, $isCurrent): void {
    $hasActive  = false;
    $badgeTotal = 0;
    foreach ($items as $item) {
        $url = $item[1] ?? null;
        if ($isCurrent($url)) {
            $hasActive = true;
        }
        $bCount = $item[3] ?? null;
        if ($bCount !== null && (int) $bCount > 0) {
            $badgeTotal += (int) $bCount;
        }
    }
    $menuGroups[] = [
        'key'         => $key,
        'title'       => $title,
        'icon'        => $groupIcon,
        'defaultOpen' => $defaultOpen || $hasActive,
        'hasActive'   => $hasActive,
        'badgeTotal'  => $badgeTotal,
        'items'       => $items,
    ];
};

// Reusable Learner items block
$participantItems = [
    ['Beranda Peserta', route_to('workspace.home'), 'fas fa-compass', null, 'bg-primary'],
    ['Kelas Belajar Saya', route_to('workspace.participant.classes'), 'fas fa-graduation-cap', $badgeMap['participant_classes'] ?? 0, 'bg-primary'],
    ['Tugas Mandiri', route_to('workspace.participant.all-assignments'), 'fas fa-tasks', null, 'bg-primary'],
    ['Assessment & Ujian', route_to('workspace.participant.all-assessments'), 'fas fa-clipboard-check', null, 'bg-primary'],
    ['Event & Agenda Saya', route_to('workspace.participant.events'), 'fas fa-calendar-alt', $badgeMap['participant_events'] ?? 0, 'bg-info'],
    ['Presensi Kehadiran', route_to('workspace.participant.attendance'), 'fas fa-user-check', null, 'bg-success'],
    ['Sertifikat Saya', route_to('workspace.participant.certificates'), 'fas fa-award', $badgeMap['participant_certs'] ?? 0, 'bg-success'],
    ['Portal Regulasi Internal', route_to('workspace.regulations'), 'fas fa-balance-scale', null, 'bg-info'],
];

// Reusable Trainer Studio items block
$trainerItems = [
    ['Beranda Pengajar', route_to('workspace.trainer.home'), 'fas fa-chalkboard', null, 'bg-primary'],
    ['Kelas & Kurikulum', route_to('workspace.trainer.classes'), 'fas fa-chalkboard-teacher', $badgeMap['trainer_classes'] ?? 0, 'bg-primary'],
    ['Bank Materi Kelas', route_to('workspace.trainer.all-materials'), 'fas fa-book-open', null, 'bg-primary'],
    ['Soal & Assessment', route_to('workspace.trainer.all-quizzes'), 'fas fa-clipboard-list', null, 'bg-primary'],
    ['Review Submisi Tugas', route_to('workspace.trainer.all-submissions'), 'fas fa-file-signature', $badgeMap['trainer_pending_reviews'] ?? 0, 'bg-warning text-dark'],
    ['Peserta Didik', route_to('workspace.trainer.all-participants'), 'fas fa-users', null, 'bg-primary'],
    ['Analitik Progres', route_to('workspace.trainer.all-progress'), 'fas fa-chart-line', null, 'bg-info'],
];
if (! $isAdmin) {
    $trainerItems[] = ['Event Narasumber Saya', route_to('workspace.trainer.events'), 'fas fa-calendar-alt', $badgeMap['trainer_events'] ?? 0, 'bg-info'];
    $trainerItems[] = ['Presensi Narasumber', route_to('workspace.trainer.attendance'), 'fas fa-user-check', null, 'bg-success'];
}

// Reusable Studio Admin Modules (shared cleanly by Full Admin & modular admin_* particles)
$studioLearningItems = [
    ['Hub Arena Belajar', route_to('workspace.admin.learning'), 'fas fa-tachometer-alt', null, 'bg-primary'],
    ['Kelola Program', route_to('workspace.admin.learning.programs'), 'fas fa-layer-group', null, 'bg-primary'],
    ['Kelola Course', route_to('workspace.admin.learning.courses'), 'fas fa-book-open', null, 'bg-info'],
    ['Kelola Kelas & Kurikulum', route_to('workspace.admin.learning.classes'), 'fas fa-chalkboard', null, 'bg-success'],
];
$studioEventItems = [
    ['Direktori Event PBJ', route_to('workspace.admin.events'), 'fas fa-calendar-alt', null, 'bg-primary'],
    ['Buat Event Baru', route_to('workspace.admin.events.create'), 'fas fa-plus-circle', null, 'bg-success'],
    ['Buat Rapat Kedinasan', route_to('workspace.admin.events.create') . '?kategori=rapat', 'fas fa-handshake', null, 'bg-info'],
];
$studioRegulationItems = [
    ['Daftar Regulasi', route_to('workspace.admin.regulations'), 'fas fa-gavel', null, 'bg-primary'],
    ['Kategori & Cover Regulasi', route_to('workspace.admin.regulations.categories'), 'fas fa-folder-open', null, 'bg-info'],
    ['Relasi Silsilah Hukum', route_to('workspace.admin.regulations.relations'), 'fas fa-project-diagram', null, 'bg-secondary'],
    ['Tahapan Pengadaan (12 Siklus)', route_to('workspace.admin.regulations.stages'), 'fas fa-list-ol', null, 'bg-success'],
    ['Pemantauan & Ekspor Laporan', route_to('workspace.admin.regulations.monitoring'), 'fas fa-clipboard-check', null, 'bg-warning text-dark'],
    ['Kompetensi PBJ', route_to('workspace.admin.regulations.competencies'), 'fas fa-user-graduate', null, 'bg-primary'],
    ['Log Unduhan Regulasi', route_to('workspace.admin.regulations.download-logs'), 'fas fa-download', null, 'bg-secondary'],
];
$studioKnowledgeItems = [
    ['Studio Bunga Rampai', route_to('workspace.admin.knowledge'), 'fas fa-book-reader', null, 'bg-primary'],
    ['Media & Galeri Visual', route_to('workspace.admin.knowledge.media'), 'fas fa-photo-video', null, 'bg-info'],
    ['Kategori Pengetahuan', route_to('workspace.admin.knowledge.categories'), 'fas fa-folder', null, 'bg-secondary'],
    ['Tagar & Topik PBJ', route_to('workspace.admin.knowledge.tags'), 'fas fa-tags', null, 'bg-success'],
];
$studioNewsItems = [
    ['Hub & Artikel Berita', route_to('workspace.admin.news'), 'fas fa-newspaper', null, 'bg-primary'],
    ['Tulis Artikel Baru', route_to('workspace.admin.news.create'), 'fas fa-pen-fancy', null, 'bg-success'],
    ['Kategori Berita', route_to('workspace.admin.news.categories'), 'fas fa-tags', null, 'bg-info'],
];

if ($isAdmin) {
    // 1. Admin Executive Command
    $addGroup('admin-exec', 'Komando Eksekutif', 'fas fa-crown', [
        ['Pusat Eksekutif', route_to('workspace.admin.home'), 'fas fa-crown', null, 'bg-primary'],
        ['Approval Hub Terpadu', route_to('workspace.admin.approval-hub'), 'fas fa-tasks', $badgeMap['approval_hub'] ?? 0, 'bg-warning text-dark'],
        ['Audit Aktivitas Sistem', route_to('workspace.admin.activity'), 'fas fa-history', null, 'bg-secondary'],
    ], true);

    // 2. Manajemen Akses & Kelola User (Admin & Super Admin Only)
    $accessMenuItems = [
        ['Kelola Pengguna', route_to('workspace.admin.access.users'), 'fas fa-users-cog', null, 'bg-primary'],
        ['Verifikasi Akun Baru', route_to('workspace.admin.access.verifications'), 'fas fa-id-card', $badgeMap['verifications'] ?? 0, 'bg-warning text-dark'],
        ['Perubahan Profil', route_to('workspace.admin.access.change-requests'), 'fas fa-user-edit', $badgeMap['profile_changes'] ?? 0, 'bg-warning text-dark'],
        ['Unit Organisasi (OPD)', route_to('workspace.admin.access.opd'), 'fas fa-building', null, 'bg-info'],
        ['Peran Pengadaan', route_to('workspace.admin.access.procurement'), 'fas fa-briefcase', $badgeMap['procurement_pending'] ?? 0, 'bg-info'],
        ['Permohonan Role', route_to('workspace.admin.access.role-requests'), 'fas fa-user-tag', $badgeMap['role_requests'] ?? 0, 'bg-warning text-dark'],
    ];
    if ($isSuperAdmin) {
        $accessMenuItems[] = ['Role & Permission (RBAC)', route_to('workspace.admin.access.roles'), 'fas fa-user-shield', null, 'bg-danger'];
    }
    $addGroup('admin-access', 'Manajemen Akses & User', 'fas fa-users-cog', $accessMenuItems, true);

    // 3. Kelola Landing Page (Admin & Super Admin Only)
    $addGroup('admin-landing', 'Kelola Landing Page', 'fas fa-globe-asia', [
        ['Hub CMS Landing Page', route_to('workspace.admin.landing'), 'fas fa-layer-group', null, 'bg-primary'],
        ['Slider & Hero Beranda', route_to('workspace.admin.landing.sliders'), 'fas fa-images', null, 'bg-primary'],
        ['Popup Pengumuman', route_to('workspace.admin.landing.announcements'), 'fas fa-bullhorn', null, 'bg-primary'],
        ['Profil Lembaga & Situs', route_to('workspace.admin.landing.profile'), 'fas fa-landmark', null, 'bg-primary'],
        ['Banner & CTA Halaman', route_to('workspace.admin.landing.banners'), 'fas fa-flag', null, 'bg-info'],
        ['Pilar, Budaya & Hierarki', route_to('workspace.admin.landing.highlights'), 'fas fa-cubes', null, 'bg-info'],
        ['Portal Eksternal', route_to('workspace.admin.landing.portals'), 'fas fa-external-link-alt', null, 'bg-info'],
        ['Testimoni Pengguna', route_to('workspace.admin.landing.testimonials'), 'fas fa-comments', null, 'bg-success'],
        ['Tim Inovator', route_to('workspace.admin.landing.team'), 'fas fa-user-friends', null, 'bg-success'],
        ['Widget WhatsApp Helpdesk', route_to('workspace.admin.landing.helpdesk'), 'fab fa-whatsapp', null, 'bg-success'],
        ['Berita Unggulan & Hero Carousel', route_to('workspace.admin.landing.spotlight'), 'fas fa-star', null, 'bg-warning text-dark'],
    ], false);

    // 4-8. Studio Konten & Operasional (Single-Source definitions)
    $addGroup('admin-learning', 'Kelola Arena Belajar', 'fas fa-graduation-cap', $studioLearningItems, false);
    $addGroup('admin-event', 'Kelola Event PBJ', 'fas fa-calendar-alt', $studioEventItems, false);
    $addGroup('admin-regulations', 'Kelola Regulasi PBJ', 'fas fa-gavel', $studioRegulationItems, false);
    $addGroup('admin-knowledge', 'Kelola Bunga Rampai', 'fas fa-book-reader', $studioKnowledgeItems, false);
    $addGroup('admin-news', 'Kelola Berita PBJ', 'fas fa-newspaper', $studioNewsItems, false);

    // 9. Kelola Sertifikat Terpadu (Admin & Super Admin Only)
    $addGroup('admin-certificates', 'Kelola Sertifikat', 'fas fa-award', [
        ['Hub & Arsip Sertifikat', route_to('workspace.admin.certificates'), 'fas fa-award', null, 'bg-success'],
        ['Penerbitan Batch (Progress)', route_to('workspace.admin.certificates.batch'), 'fas fa-layer-group', null, 'bg-primary'],
        ['Desain Template & PDF', route_to('workspace.admin.certificates.templates'), 'fas fa-palette', null, 'bg-info'],
    ], false);

    // 10. RUP Audit
    if ($canAccessRupAudit) {
        $addGroup('rup-audit', 'Pengawasan & Audit RUP', 'fas fa-microscope', [
            ['Audit RUP Otomatis', route_to('workspace.rup-audit.index'), 'fas fa-microscope', null, 'bg-primary'],
        ], false);
    }

    // 11. Participant Mode (Admin can also take classes/events/certs)
    $addGroup('admin-participant', 'Ruang Peserta & Pembelajaran', 'fas fa-graduation-cap', $participantItems, false);
} else {
    // Non-Admin: render strictly according to assigned roles (supports admin_* particle roles + double-role stacking)
    $hasAnyParticleModule = $canAdminLearning || $canAdminEvent || $canAdminRegulations || $canAdminKnowledge || $canAdminNews;

    if ($canAdminLearning) {
        $addGroup('admin-learning', 'Kelola Arena Belajar', 'fas fa-graduation-cap', $studioLearningItems, true);
    }

    if ($canAdminEvent) {
        $addGroup('admin-event', 'Kelola Event PBJ', 'fas fa-calendar-alt', $studioEventItems, true);
    }

    if ($canAdminRegulations) {
        $addGroup('admin-regulations', 'Kelola Regulasi PBJ', 'fas fa-gavel', $studioRegulationItems, true);
    }

    if ($canAdminKnowledge) {
        $addGroup('admin-knowledge', 'Kelola Bunga Rampai', 'fas fa-book-reader', $studioKnowledgeItems, true);
    }

    if ($canAdminNews) {
        $addGroup('admin-news', 'Kelola Berita PBJ', 'fas fa-newspaper', $studioNewsItems, true);
    }

    if ($hasPrefixAdmin && ! $hasAnyParticleModule && $authSvc->hasDashboardAccess(null, $rolesNorm)) {
        $targetDashboardRoute = $authSvc->getFirstAllowedDashboardRoute(null, $rolesNorm);
        $addGroup('modular-admin', 'Akses Dashboard Modul', 'fas fa-tachometer-alt', [
            ['Buka Dashboard Admin', site_url($targetDashboardRoute), 'fas fa-tachometer-alt', null, 'bg-primary'],
        ], true);
    }

    if ($isTrainer) {
        $addGroup('trainer-studio', 'Studio Pengajar (Trainer)', 'fas fa-chalkboard-teacher', $trainerItems, true);
    }

    if ($canAccessRupAudit) {
        $addGroup('rup-audit', 'Pengawasan & Audit RUP', 'fas fa-microscope', [
            ['Audit RUP Otomatis', route_to('workspace.rup-audit.index'), 'fas fa-microscope', null, 'bg-primary'],
        ], true);
    }

    // Pure learner gets open Learning menu; Staff roles get it neatly collapsed unless browsing participant routes
    $isStaffRole = $isTrainer || $hasAnyParticleModule;
    $addGroup('participant-learning', $isStaffRole ? 'Mode Peserta (Belajar Pribadi)' : 'Pembelajaran & Kegiatan', 'fas fa-graduation-cap', $participantItems, ! $isStaffRole);
}

// Personal, Helpdesk & Account group (available across all roles)
$personalItems = [
    ['Konsultasi & Room Chat', route_to('workspace.consultation.index'), 'fas fa-comments', $wsTicketBadge, 'bg-info'],
    ['Aktivitas Saya', route_to('workspace.activity'), 'fas fa-stream', null, 'bg-primary'],
    ['Bookmark Tersimpan', route_to('workspace.bookmarks.index'), 'fas fa-bookmark', null, 'bg-primary'],
    ['Pusat Notifikasi', route_to('workspace.notifications'), 'fas fa-bell', $wsUnreadCount, 'bg-danger'],
];
if (! $isSuperAdmin) {
    $personalItems[] = ['Pengajuan Peran Tambahan', route_to('workspace.profile.role-requests'), 'fas fa-user-tag', null, 'bg-info'];
}
$personalItems[] = ['Survei Kepuasan (IKM)', '#modalSurveyKepuasan', 'fas fa-star text-warning', null, 'bg-warning'];
$personalItems[] = ['Profil & Keamanan', route_to('workspace.profile.index'), 'fas fa-user-shield', null, 'bg-secondary'];

$addGroup('personal', 'Layanan & Akun Saya', 'fas fa-user-cog', $personalItems, true);

$GLOBALS['__bp_ws_menu_data'] = compact(
    'displayName',
    'initials',
    'roleLabel',
    'roleTone',
    'wsUnreadCount',
    'wsTicketBadge',
    'badgeMap',
    'menuGroups',
    'isCurrent',
    'renderLink'
);
