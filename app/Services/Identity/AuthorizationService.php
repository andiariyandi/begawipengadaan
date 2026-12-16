<?php

namespace App\Services\Identity;

class AuthorizationService
{
    /**
     * Peta kanonik modul Studio Admin Workspace untuk peran partikel admin_* dan izin RBAC domain terkait.
     *
     * @var array<string, array{prefix: string, route: string, role_label: string, roles: list<string>, perm_prefixes: list<string>, aliases: list<string>}>
     */
    public const WORKSPACE_MODULES = [
        'regulations' => [
            'prefix'        => 'workspace/admin/regulasi',
            'route'         => 'workspace.admin.regulations',
            'role_label'    => 'Admin Regulasi',
            'roles'         => ['admin_regulasi'],
            'perm_prefixes' => ['regulation.'],
            'aliases'       => ['regulasi', 'regulation'],
        ],
        'learning' => [
            'prefix'        => 'workspace/admin/pembelajaran',
            'route'         => 'workspace.admin.learning',
            'role_label'    => 'Admin Arena Belajar',
            'roles'         => ['admin_arenabelajar'],
            'perm_prefixes' => ['learning.', 'lms.', 'assessment.evaluate', 'enrollment.verify'],
            'aliases'       => ['arenabelajar', 'arena_belajar', 'belajar', 'learning', 'lms'],
        ],
        'news' => [
            'prefix'        => 'workspace/admin/berita',
            'route'         => 'workspace.admin.news',
            'role_label'    => 'Admin Berita',
            'roles'         => ['admin_berita'],
            'perm_prefixes' => ['communication.news', 'news.'],
            'aliases'       => ['berita', 'news'],
        ],
        'events' => [
            'prefix'        => 'workspace/admin/event',
            'route'         => 'workspace.admin.events',
            'role_label'    => 'Admin Event',
            'roles'         => ['admin_event'],
            'perm_prefixes' => ['communication.event', 'communication.attendance', 'event.'],
            'aliases'       => ['event', 'events', 'agenda'],
        ],
        'knowledge' => [
            'prefix'        => 'workspace/admin/bunga-rampai',
            'route'         => 'workspace.admin.knowledge',
            'role_label'    => 'Admin Bunga Rampai',
            'roles'         => ['admin_bungarampai', 'admin_knowledge'],
            'perm_prefixes' => ['bunga.', 'kms.'],
            'aliases'       => ['bungarampai', 'bunga_rampai', 'bunga', 'knowledge', 'kms'],
        ],
    ];

    /**
     * Peran partikel yang seluruh pengelolaannya telah dialihkan ke Workspace (tanpa modul Dashboard).
     *
     * @var list<string>
     */
    public const WORKSPACE_PARTICLE_ROLES = [
        'admin_regulasi',
        'admin_arenabelajar',
        'admin_berita',
        'admin_event',
        'admin_bungarampai',
        'admin_knowledge',
    ];

    /**
     * @return list<string>
     */
    public function normalizeRoles(?array $userRoles = null): array
    {
        $roles = $userRoles ?? (array) session()->get('roles');
        return array_values(array_unique(array_filter(array_map(
            static fn ($r): string => strtolower(trim((string) $r)),
            $roles
        ))));
    }

    public function can(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        return in_array($permission, (array) session()->get('permissions'), true);
    }

    public function canAny(array $permissions): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $userPermissions = (array) session()->get('permissions');
        foreach ($permissions as $permission) {
            if (in_array($permission, $userPermissions, true)) {
                return true;
            }
        }

        return false;
    }

    public function canModule(string $domainPrefix): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $prefix = rtrim($domainPrefix, '.') . '.';
        $userPermissions = (array) session()->get('permissions');
        foreach ($userPermissions as $p) {
            if (str_starts_with((string) $p, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        $roles = (array) session()->get('roles');
        return in_array('super_administrator', $roles, true);
    }

    public function isAdmin(): bool
    {
        $roles = (array) session()->get('roles');
        return $this->isSuperAdmin() || in_array('administrator', $roles, true);
    }

    /**
     * Memeriksa apakah pengguna adalah Full Admin (bukan akun partikel admin_*).
     */
    public function isFullAdmin(?array $userRoles = null): bool
    {
        $roles = $this->normalizeRoles($userRoles);
        return in_array('super_administrator', $roles, true)
            || in_array('administrator', $roles, true)
            || in_array('admin', $roles, true);
    }

    /**
     * Memeriksa apakah pengguna memiliki peran dinamis dengan format/prefix admin_{...}
     * Contoh: admin_regulasi, admin_arenabelajar, admin_berita, admin_sertifikat, dll.
     */
    public function isPrefixAdmin(?array $userRoles = null): bool
    {
        $roles = $userRoles ?? (array) session()->get('roles');
        foreach ($roles as $r) {
            if (str_starts_with(strtolower(trim((string) $r)), 'admin_')) {
                return true;
            }
        }
        return false;
    }

    public function hasDashboardAccess(
        ?int $userId = null,
        ?array $userRoles = null,
        ?array $userPermissions = null,
        ?string $accountStatus = null
    ): bool {
        $status = $accountStatus ?? session()->get('account_status');
        if ($status !== null && $status !== 'active') {
            return false;
        }

        $roles = $userRoles ?? (array) session()->get('roles');
        $perms = $userPermissions ?? ($userRoles === null ? (array) session()->get('permissions') : []);

        // 1. Super Administrator & Administrator (Akses Penuh)
        if (in_array('super_administrator', $roles, true) || in_array('administrator', $roles, true)) {
            return true;
        }

        // 2. Peran dinamis berprefix admin_{...}: peran Workspace-only tetap bersih kecuali membawa izin Dashboard aktif
        if ($this->isPrefixAdmin($roles)) {
            $nonParticlePrefix = false;
            foreach ($this->normalizeRoles($roles) as $rClean) {
                if (str_starts_with($rClean, 'admin_') && ! in_array($rClean, self::WORKSPACE_PARTICLE_ROLES, true)) {
                    $nonParticlePrefix = true;
                    break;
                }
            }
            if ($nonParticlePrefix) {
                return true;
            }
        }

        // 3. Hak akses eksplisit dashboard via flag sesi atau permissions modul Dashboard yang masih aktif
        if (session()->get('dashboard_access') === true) {
            return true;
        }

        if (! empty($perms)) {
            if (in_array('dashboard.view', $perms, true) || in_array('dashboard.indicators.view', $perms, true)) {
                return true;
            }
            $dashboardPrefixes = [
                'dashboard.', 'audit.', 'reports.', 'access.', 'user.',
                'certificate.', 'intelligence.', 'survey.', 'approval.', 'system.',
                'landing.', 'communication.inbox', 'communication.helpdesk', 'communication.newsletter',
            ];
            foreach ($perms as $p) {
                foreach ($dashboardPrefixes as $dp) {
                    if (str_starts_with((string) $p, $dp)) {
                        return true;
                    }
                }
            }
        }

        // 4. Seluruh peran Workspace murni & partikel admin_* tanpa izin Dashboard tidak mengakses Dashboard
        return false;
    }

    /**
     * Memeriksa hak akses modul Studio Admin di Workspace (/workspace/admin/{modul}).
     */
    public function canAccessWorkspaceModule(string $moduleKey, ?array $userRoles = null, ?array $userPermissions = null): bool
    {
        $roles = $this->normalizeRoles($userRoles);
        if (in_array('super_administrator', $roles, true) || in_array('administrator', $roles, true) || in_array('admin', $roles, true)) {
            return true;
        }

        $meta = self::WORKSPACE_MODULES[$moduleKey] ?? null;
        if (! $meta) {
            return false;
        }

        if (! empty(array_intersect($meta['roles'], $roles))) {
            return true;
        }

        // Dukungan dinamis varian admin_<alias>* dengan pencocokan segmen yang ketat (mis. admin_regulasi_pbj)
        foreach ($roles as $r) {
            if (! str_starts_with($r, 'admin_')) {
                continue;
            }
            $sub = substr($r, 6);
            if ($sub === '') {
                continue;
            }
            foreach ($meta['aliases'] as $alias) {
                if ($sub === $alias || str_starts_with($sub, $alias . '_')) {
                    return true;
                }
            }
        }

        $perms = $userPermissions ?? ($userRoles === null ? (array) session()->get('permissions') : []);
        foreach ($perms as $p) {
            $pStr = strtolower(trim((string) $p));
            foreach ($meta['perm_prefixes'] as $pref) {
                if (str_starts_with($pStr, $pref) || $pStr === rtrim($pref, '.')) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Memeriksa apakah path /workspace/admin/* boleh diakses oleh peran & izin pengguna.
     */
    public function canAccessWorkspaceAdminPath(string $path, ?array $userRoles = null, ?array $userPermissions = null): bool
    {
        $roles = $this->normalizeRoles($userRoles);
        if (in_array('super_administrator', $roles, true) || in_array('administrator', $roles, true) || in_array('admin', $roles, true)) {
            return true;
        }

        $normPath = trim(preg_replace('#^index\.php/?#', '', trim($path, '/')) ?? trim($path, '/'), '/');
        foreach (self::WORKSPACE_MODULES as $moduleKey => $meta) {
            if ($normPath === $meta['prefix'] || str_starts_with($normPath, $meta['prefix'] . '/')) {
                return $this->canAccessWorkspaceModule($moduleKey, $roles, $userPermissions);
            }
        }

        return false;
    }

    /**
     * Mengembalikan path modul Studio Workspace pertama yang dimiliki pengguna partikel admin_*, atau null.
     */
    public function getFirstAllowedWorkspaceAdminRoute(?array $userRoles = null, ?array $userPermissions = null): ?string
    {
        $roles = $this->normalizeRoles($userRoles);
        if (in_array('super_administrator', $roles, true) || in_array('administrator', $roles, true) || in_array('admin', $roles, true)) {
            return 'workspace/admin';
        }

        foreach (self::WORKSPACE_MODULES as $moduleKey => $meta) {
            if ($this->canAccessWorkspaceModule($moduleKey, $roles, $userPermissions)) {
                return $meta['prefix'];
            }
        }

        return null;
    }

    /**
     * Resolusi label peran singkat untuk Workspace & Landing Header.
     */
    public function resolveWorkspaceRoleLabel(?array $userRoles = null): string
    {
        $roles = $this->normalizeRoles($userRoles);
        if (in_array('super_administrator', $roles, true)) {
            return 'Super Administrator';
        }
        if (in_array('administrator', $roles, true) || in_array('admin', $roles, true)) {
            return 'Administrator';
        }

        $particleLabels = [];
        foreach (self::WORKSPACE_MODULES as $meta) {
            if (! empty(array_intersect($meta['roles'], $roles))) {
                $particleLabels[] = $meta['role_label'];
            }
        }
        if ($particleLabels !== []) {
            return implode(' & ', array_slice($particleLabels, 0, 2));
        }

        if (in_array('trainer', $roles, true) || in_array('instructor', $roles, true)) {
            return 'Pengajar (Trainer)';
        }
        foreach ($roles as $r) {
            if (str_starts_with($r, 'admin_')) {
                return ucwords(str_replace(['_', '-'], ' ', $r));
            }
        }

        return 'Peserta (Participant)';
    }

    /**
     * Menentukan rute pendaratan (landing route) terbaik di Dashboard
     * untuk pengelola modul Dashboard yang masih aktif (Sertifikat, Landing, Akses, Laporan, Sistem).
     */
    public function getFirstAllowedDashboardRoute(?array $userPermissions = null, ?array $userRoles = null): string
    {
        $roles = $userRoles ?? (array) session()->get('roles');
        $permissions = $userPermissions ?? (array) session()->get('permissions');

        // Super Admin & Admin penuh selalu mendarat di Dashboard Utama
        if (in_array('super_administrator', $roles, true) || in_array('administrator', $roles, true)) {
            return 'dashboard';
        }

        // Jika memiliki izin melihat ringkasan dashboard utama
        if (in_array('dashboard.view', $permissions, true) || in_array('dashboard.indicators.view', $permissions, true)) {
            return 'dashboard';
        }

        // Pemetaan modul Dashboard yang masih aktif
        $moduleMappings = [
            'sertifikat'    => 'dashboard/sertifikat/riwayat',
            'certificate'   => 'dashboard/sertifikat/riwayat',
            'landing'       => 'dashboard/landing/sorotan-carousel',
            'communication' => 'dashboard/komunikasi/pesan-masuk',
            'inbox'         => 'dashboard/komunikasi/pesan-masuk',
            'helpdesk'      => 'dashboard/komunikasi/whatsapp-widget',
            'newsletter'    => 'dashboard/komunikasi/newsletter',
            'access'        => 'dashboard/akses/pengguna',
            'user'          => 'dashboard/akses/pengguna',
            'intelligence'  => 'dashboard/intelligence',
            'reports'       => 'dashboard/laporan/pembelajaran',
            'laporan'       => 'dashboard/laporan/pembelajaran',
            'survey'        => 'dashboard/survei-kepuasan',
            'survei'        => 'dashboard/survei-kepuasan',
            'approval'      => 'dashboard/sistem/approval',
            'approvals'     => 'dashboard/sistem/approval',
            'audit'         => 'dashboard/sistem/audit-trail',
            'notification'  => 'dashboard/sistem/notifikasi',
            'notifikasi'    => 'dashboard/sistem/notifikasi',
            'system'        => 'dashboard/sistem/pengaturan',
            'pengaturan'    => 'dashboard/sistem/pengaturan',
        ];

        // 1. Prioritas pencocokan berdasarkan nama peran berprefix admin_{...}
        foreach ($roles as $r) {
            $r = strtolower(trim((string) $r));
            if (str_starts_with($r, 'admin_')) {
                $sub = substr($r, 6);
                foreach ($moduleMappings as $domain => $url) {
                    if (str_starts_with($sub, $domain) || str_starts_with($domain, $sub)) {
                        return $url;
                    }
                }
            }
        }

        // 2. Pencocokan berdasarkan permissions yang dimiliki pengguna
        foreach ($moduleMappings as $domain => $url) {
            $prefix = $domain . '.';
            foreach ($permissions as $p) {
                if (str_starts_with((string) $p, $prefix) || (string) $p === $domain) {
                    return $url;
                }
            }
        }

        return 'dashboard';
    }
}
