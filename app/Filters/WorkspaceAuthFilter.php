<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Gate untuk route group Workspace (workspace, workspace/peserta, workspace/trainer,
 * workspace/admin).
 *
 * Mengamankan:
 * - session login valid
 * - real-time database check: users.account_status = 'active'
 * - real-time refresh role dari database (user_roles + roles)
 * - isolasi sub-grup URL (trainer, admin, admin_* partikel)
 */
class WorkspaceAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('isLoggedIn') !== true) {
            if ($request instanceof \CodeIgniter\HTTP\IncomingRequest && strtolower($request->getMethod()) === 'get' && ! $request->isAJAX()) {
                session()->set('redirect_url', (string) current_url(true));
            }
            return redirect()->to(site_url('dashboard/masuk'))
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengakses Workspace.');
        }

        $userId = (int) session()->get('user_id');
        if ($userId < 1) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session()->destroy();
            } else {
                $_SESSION = [];
            }
            return redirect()->to(site_url('dashboard/masuk'))
                ->with('error', 'Sesi login tidak valid.');
        }

        $db = db_connect();
        $user = $db->table('users')
            ->where('id', $userId)
            ->where('deleted_at IS NULL')
            ->get()->getRowArray();

        if (! $user || ($user['account_status'] ?? '') !== 'active') {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session()->destroy();
            } else {
                $_SESSION = [];
            }
            if ($userId > 0) {
                session()->setFlashdata('pending_user_id', $userId);
            }
            return redirect()->to(site_url('dashboard/status-akun'))
                ->with('error', 'Akun Anda tidak aktif atau sedang ditangguhkan. Silakan hubungi administrator.');
        }

        if (session()->has('session_version') && (int) session()->get('session_version') !== (int) ($user['session_version'] ?? 1)) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session()->destroy();
            } else {
                $_SESSION = [];
            }
            return redirect()->to(site_url('dashboard/masuk'))
                ->with('error', 'Sesi Anda telah berakhir karena pembaruan keamanan akun. Silakan masuk kembali.');
        }

        // Real-time synchronization of roles & permissions dari database (fail-closed single source of truth)
        $userRoles = $db->table('user_roles ur')
            ->join('roles r', 'r.id = ur.role_id')
            ->where('ur.user_id', $userId)
            ->where('ur.status', 'active')
            ->select('r.id AS role_id, r.key')
            ->get()->getResultArray();

        $dbRoles = array_unique(array_filter(array_column($userRoles, 'key')));
        $effectiveRoles = $dbRoles;

        if (empty($effectiveRoles)) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session()->destroy();
            } else {
                $_SESSION = [];
            }
            if ($userId > 0) {
                session()->setFlashdata('pending_user_id', $userId);
            }
            return redirect()->to(site_url('dashboard/status-akun'))
                ->with('error', 'Akun Anda tidak memiliki peran aktif. Silakan hubungi administrator.');
        }

        $roleIds = array_values(array_unique(array_filter(array_map(
            static fn ($r): int => (int) ($r['role_id'] ?? 0),
            $userRoles
        ))));
        $dbPermissions = [];
        if ($roleIds !== [] && $db->tableExists('role_permissions') && $db->tableExists('permissions')) {
            $permRows = $db->table('role_permissions rp')
                ->join('permissions p', 'p.id = rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)
                ->select('p.key')
                ->get()->getResultArray();
            $dbPermissions = array_values(array_unique(array_filter(array_column($permRows, 'key'))));
        }

        session()->set('roles', $effectiveRoles);
        session()->set('permissions', $dbPermissions);
        session()->set('account_status', $user['account_status']);

        // Enforce URL sub-group role isolation
        $req = $request instanceof \CodeIgniter\HTTP\IncomingRequest ? $request : service('request');
        $uri = $req->getUri();
        $path = trim($uri->getPath(), '/');
        $path = preg_replace('#^index\.php/?#', '', $path) ?? $path;

        // 1. /workspace/trainer/* (Pengajar pada kelas ditugaskan & Full Admin)
        if (str_starts_with($path, 'workspace/trainer')) {
            $allowed = ['trainer', 'instructor', 'administrator', 'super_administrator'];
            if (empty(array_intersect($allowed, $effectiveRoles))) {
                return redirect()->to(site_url('workspace'))
                    ->with('error', 'Akses ditolak: Anda tidak memiliki wewenang Pengajar (Trainer).');
            }
        }

        // 2. /workspace/admin/* (Full Admin + Admin Partikel admin_* sesuai modul Studio masing-masing)
        if (str_starts_with($path, 'workspace/admin')) {
            $authService = new \App\Services\Identity\AuthorizationService();
            if ($path === 'workspace/admin' && ! $authService->isFullAdmin($effectiveRoles)) {
                $particleTarget = $authService->getFirstAllowedWorkspaceAdminRoute($effectiveRoles, $dbPermissions);
                if ($particleTarget !== null && $particleTarget !== 'workspace/admin') {
                    return redirect()->to(site_url($particleTarget));
                }
            }
            if (! $authService->canAccessWorkspaceAdminPath($path, $effectiveRoles, $dbPermissions)) {
                return redirect()->to(site_url('workspace'))
                    ->with('error', 'Akses ditolak: Anda tidak memiliki wewenang untuk modul Studio Admin tersebut.');
            }
        }

        // 3. /workspace/peserta/* (Peserta, Administrator, Super Administrator, Trainer, & Admin Partikel)
        if (str_starts_with($path, 'workspace/peserta')) {
            $allowed = ['peserta', 'participant', 'user', 'trainer', 'instructor', 'administrator', 'super_administrator'];
            $hasPrefixAdmin = false;
            foreach ($effectiveRoles as $r) {
                if (str_starts_with(strtolower(trim((string) $r)), 'admin_')) {
                    $hasPrefixAdmin = true;
                    break;
                }
            }
            if (empty(array_intersect($allowed, $effectiveRoles)) && ! $hasPrefixAdmin) {
                return redirect()->to(site_url('workspace'))
                    ->with('error', 'Akses ditolak: Anda tidak memiliki wewenang Ruang Peserta.');
            }
        }

        // 4. /workspace/monitoring-rup* (Isolasi ketat: PNS OPD Biro PBJ Pemprov Lampung & Admin)
        if (str_starts_with($path, 'workspace/monitoring-rup')) {
            if (! \App\Services\Workspace\MonitoringRupAccessHelper::canAccess($userId, $effectiveRoles)) {
                if ($req->isAJAX()) {
                    return service('response')->setStatusCode(403)->setJSON([
                        'success' => false,
                        'message' => \App\Services\Workspace\MonitoringRupAccessHelper::getAccessDeniedMessage(),
                    ]);
                }
                return redirect()->to(site_url('workspace'))
                    ->with('error', \App\Services\Workspace\MonitoringRupAccessHelper::getAccessDeniedMessage());
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
}
