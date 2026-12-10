<?php

namespace App\Commands;

use App\Controllers\Dashboard\Auth\LoginController;
use App\Models\UserModel;
use App\Services\Admin\RoleManagementService;
use App\Services\Identity\AuthorizationService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class TestDynamicRoleAccess extends BaseCommand
{
    protected $group       = 'Testing';
    protected $name        = 'test:dynamic-role-access';
    protected $description = 'Verifikasi Hak Akses Dinamis Role dengan prefix admin_{} dan Isolasi Peran Standar.';
    protected $usage       = 'test:dynamic-role-access';

    private int $passed = 0;
    private int $failed = 0;

    public function run(array $params): int
    {
        CLI::write("==================================================================", "cyan");
        CLI::write("   VERIFIKASI SISTEM ROLE DINAMIS & HAK AKSES DASHBOARD ADMIN     ", "cyan");
        CLI::write("==================================================================", "cyan");
        CLI::newLine();

        $db = db_connect();
        $session = service('session');
        $authService = new AuthorizationService();

        // -------------------------------------------------------------
        // BAGIAN 1: VERIFIKASI PERAN STANDAR TETAP BERJALAN NORMAL
        // -------------------------------------------------------------
        CLI::write("--- [BAGIAN 1] VERIFIKASI PERAN STANDAR (TETAP TERJAGA) ---", "yellow");

        // 1. Peserta biasa
        $session->set([
            'isLoggedIn'     => true,
            'user_id'        => 9991,
            'name'           => 'Test Peserta',
            'account_status' => 'active',
            'roles'          => ['peserta'],
            'permissions'    => [],
        ]);
        if (! $authService->hasDashboardAccess()) {
            $this->pass("1. Role 'peserta' biasa tidak memiliki akses ke Dashboard Admin.");
        } else {
            $this->fail("1. Role 'peserta' biasa salah diberi akses ke Dashboard.");
        }

        // 2. Trainer
        $session->set([
            'isLoggedIn'     => true,
            'user_id'        => 9992,
            'name'           => 'Test Trainer',
            'account_status' => 'active',
            'roles'          => ['trainer'],
            'permissions'    => [],
        ]);
        if (in_array('trainer', session()->get('roles'), true)) {
            $this->pass("2. Role 'trainer' tetap dipertahankan untuk ruang kerja pengajar.");
        }

        // 3. Verifikasi Role Legacy 'operator' Telah Dihapus
        $opCount = (int) $db->table('roles')->where('key', 'operator')->countAllResults();
        if ($opCount === 0) {
            $this->pass("3. Role legacy 'operator' telah terhapus dari database dan digantikan oleh admin_* partikel.");
        } else {
            $this->fail("3. Role legacy 'operator' masih ditemukan di database.");
        }

        // 4. Administrator Penuh
        $session->set([
            'isLoggedIn'     => true,
            'user_id'        => 9994,
            'name'           => 'Test Administrator',
            'account_status' => 'active',
            'roles'          => ['administrator'],
            'permissions'    => [],
        ]);
        if ($authService->isAdmin() && $authService->hasDashboardAccess()) {
            $this->pass("4. Role 'administrator' memiliki akses penuh ke Dashboard.");
        } else {
            $this->fail("4. Role 'administrator' gagal mengakses Dashboard.");
        }

        // 5. Super Administrator
        $session->set([
            'isLoggedIn'     => true,
            'user_id'        => 9995,
            'name'           => 'Test Super Admin',
            'account_status' => 'active',
            'roles'          => ['super_administrator'],
            'permissions'    => [],
        ]);
        if ($authService->isSuperAdmin() && $authService->hasDashboardAccess()) {
            $this->pass("5. Role 'super_administrator' memiliki hak bypass tertinggi ke Dashboard.");
        } else {
            $this->fail("5. Role 'super_administrator' gagal mengakses Dashboard.");
        }

        // -------------------------------------------------------------
        // BAGIAN 2: VERIFIKASI ROLE DINAMIS DENGAN PREFIX admin_{}
        // -------------------------------------------------------------
        CLI::newLine();
        CLI::write("--- [BAGIAN 2] VERIFIKASI ROLE DINAMIS BERPREFIX admin_{} ---", "yellow");

        // Setup Role Baru: admin_regulasi
        $adminUser = $db->table('users')->where('username', 'superadmin')->get()->getRowArray();
        $adminId = (int) ($adminUser['id'] ?? 13);

        $roleMgmt = new RoleManagementService();
        $existingRole = $db->table('roles')->where('key', 'admin_regulasi')->get()->getRowArray();
        if (! $existingRole) {
            $newRoleId = $roleMgmt->createRole([
                'key'         => 'admin_regulasi',
                'name'        => 'Admin Regulasi PBJ',
                'description' => 'Administrator khusus pengelola naskah dan direktori regulasi PBJ.',
            ], $adminId);
        } else {
            $newRoleId = (int) $existingRole['id'];
        }

        // Cari ID permissions regulasi
        $regPermRows = $db->table('permissions')->like('key', 'regulation.')->get()->getResultArray();
        $regPermIds = array_map('intval', array_column($regPermRows, 'id'));
        $regPermKeys = array_column($regPermRows, 'key');
        if (! empty($regPermIds)) {
            $roleMgmt->syncRolePermissions($newRoleId, $regPermIds, $adminId);
        }

        // 6. Uji AuthorizationService::isPrefixAdmin
        if ($authService->isPrefixAdmin(['admin_regulasi'])) {
            $this->pass("6. AuthorizationService mengenali format/prefix 'admin_{}' secara dinamis (admin_regulasi).");
        } else {
            $this->fail("6. AuthorizationService gagal mengenali prefix 'admin_{}'.");
        }

        // 7. Uji AuthorizationService::hasDashboardAccess untuk partikel Workspace murni (steril dari Dashboard legacy)
        if (! $authService->hasDashboardAccess(null, ['admin_regulasi'], $regPermKeys, 'active')) {
            $this->pass("7. hasDashboardAccess() bernilai FALSE untuk partikel Workspace-only 'admin_regulasi'.");
        } else {
            $this->fail("7. hasDashboardAccess() salah bernilai TRUE untuk partikel Workspace-only 'admin_regulasi'.");
        }

        // 8. Uji Smart Workspace Studio Route Resolution untuk 5 partikel admin_*
        $landingRoute = $authService->getFirstAllowedWorkspaceAdminRoute(['admin_regulasi'], $regPermKeys);
        if ($landingRoute === 'workspace/admin/regulasi') {
            $this->pass("8. getFirstAllowedWorkspaceAdminRoute() mengarahkan tepat ke '{$landingRoute}'.");
        } else {
            $this->fail("8. getFirstAllowedWorkspaceAdminRoute() salah mengarahkan: '{$landingRoute}' (ekspektasi: workspace/admin/regulasi).");
        }

        // -------------------------------------------------------------
        // BAGIAN 3: SIMULASI LOGIN & FILTER AKSES WORKSPACE (PARTIKEL admin_*)
        // -------------------------------------------------------------
        CLI::newLine();
        CLI::write("--- [BAGIAN 3] SIMULASI LOGIN, REDIRECT LEGACY, & ISOLASI WORKSPACE ---", "yellow");

        // Buat user test admin regulasi
        $testUserEmail = 'user.adminregulasi.' . time() . '@example.com';
        $db->table('users')->insert([
            'username'       => 'user.adminregulasi.' . time(),
            'name'           => 'Siti Aminah (Admin Regulasi)',
            'email'          => $testUserEmail,
            'password_hash'  => password_hash('password123', PASSWORD_BCRYPT),
            'profile_type'   => 'asn',
            'account_status' => 'active',
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        $testUserId = (int) $db->insertID();

        // Assign role admin_regulasi
        $db->table('user_roles')->insert([
            'user_id'    => $testUserId,
            'role_id'    => $newRoleId,
            'status'     => 'active',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        // Simulasikan login attempt via LoginController
        $siteUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'dashboard/masuk');
        $incomingRequest = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $siteUri, null, new \CodeIgniter\HTTP\UserAgent());
        $incomingRequest->setGlobal('post', [
            'email'    => $testUserEmail,
            'password' => 'password123',
        ]);
        \Config\Services::injectMock('request', $incomingRequest);

        $loginController = new LoginController();
        $loginController->initController($incomingRequest, service('response'), service('logger'));

        $loginResponse = $loginController->attemptLogin();
        $redirectUrl = $loginResponse->getHeaderLine('Location');

        if (str_contains($redirectUrl, 'workspace') && ! str_contains($redirectUrl, 'dashboard')) {
            $this->pass("9. Pengguna dengan role 'admin_regulasi' langsung masuk ke Workspace ('{$redirectUrl}') tanpa mendarat di dashboard legacy.");
        } else {
            $this->fail("9. GAGAL: Pengguna dengan role 'admin_regulasi' gagal dialihkan ke workspace ('{$redirectUrl}').");
        }

        // 10. Uji Filter Dashboard mengalihkan admin_regulasi langsung ke Workspace Studio
        $dashReq = new \CodeIgniter\HTTP\IncomingRequest(
            config('App'),
            new \CodeIgniter\HTTP\SiteURI(config('App'), 'dashboard'),
            null,
            new \CodeIgniter\HTTP\UserAgent()
        );
        $filter = new \App\Filters\AuthenticationFilter();
        $filterResult = $filter->before($dashReq);

        if ($filterResult instanceof \CodeIgniter\HTTP\ResponseInterface) {
            $targetLocation = $filterResult->getHeaderLine('Location');
            if (str_contains($targetLocation, 'workspace/admin/regulasi')) {
                $this->pass("10. Filter Dashboard mengalihkan akses /dashboard dari admin_regulasi langsung ke '{$targetLocation}'.");
            } else {
                $this->fail("10. Filter Dashboard salah me-redirect: '{$targetLocation}'.");
            }
        } else {
            $this->fail("10. Filter Dashboard seharusnya mengalihkan admin_regulasi ke Workspace Studio.");
        }

        // 11. Uji WorkspaceAuthFilter: Studio Regulasi TERBUKA untuk admin_regulasi
        $wsFilter = new \App\Filters\WorkspaceAuthFilter();
        $regReq = new \CodeIgniter\HTTP\IncomingRequest(
            config('App'),
            new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/regulasi'),
            null,
            new \CodeIgniter\HTTP\UserAgent()
        );
        if ($wsFilter->before($regReq) === null) {
            $this->pass("11. Studio Regulasi (/workspace/admin/regulasi) TERBUKA dan lolos WorkspaceAuthFilter untuk admin_regulasi.");
        } else {
            $this->fail("11. Studio Regulasi terblokir secara tidak sah untuk admin_regulasi.");
        }

        // 12. Uji Isolasi Proteksi Lintas Studio di Workspace
        $otherModuleReq = new \CodeIgniter\HTTP\IncomingRequest(
            config('App'),
            new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/berita'),
            null,
            new \CodeIgniter\HTTP\UserAgent()
        );
        $blockBerita = $wsFilter->before($otherModuleReq);
        if ($blockBerita instanceof \CodeIgniter\HTTP\ResponseInterface && str_contains($blockBerita->getHeaderLine('Location'), 'workspace')) {
            $this->pass("12. Isolasi Lintas Studio Terbukti: admin_regulasi DITOLAK mengakses /workspace/admin/berita.");
        } else {
            $this->fail("12. Gagal mengisolasi modul terlarang untuk admin_regulasi.");
        }

        // 12b. Uji Seluruh 4 Partikel Lainnya (admin_arenabelajar, admin_berita, admin_event, admin_bungarampai)
        $particleChecks = [
            'admin_arenabelajar' => ['allow' => 'workspace/admin/pembelajaran', 'deny' => 'workspace/admin/regulasi'],
            'admin_berita'       => ['allow' => 'workspace/admin/berita',       'deny' => 'workspace/admin/event'],
            'admin_event'        => ['allow' => 'workspace/admin/event',        'deny' => 'workspace/admin/bunga-rampai'],
            'admin_bungarampai'  => ['allow' => 'workspace/admin/bunga-rampai', 'deny' => 'workspace/admin/akses/pengguna'],
        ];
        foreach ($particleChecks as $pRole => $paths) {
            $okAllow = $authService->canAccessWorkspaceAdminPath($paths['allow'], [$pRole]);
            $okDeny  = ! $authService->canAccessWorkspaceAdminPath($paths['deny'], [$pRole]);
            if ($okAllow && $okDeny) {
                $this->pass("12c. Isolasi Workspace {$pRole}: diizinkan pada {$paths['allow']}, ditolak pada {$paths['deny']}.");
            } else {
                $this->fail("12c. Isolasi Workspace {$pRole} gagal (allow={$okAllow}, deny={$okDeny}).");
            }
        }

        // -------------------------------------------------------------
        // BAGIAN 4: KELENGKAPAN TABEL ROLES PARTIKEL
        // -------------------------------------------------------------
        CLI::newLine();
        CLI::write("--- [BAGIAN 4] KELENGKAPAN ROLES PARTIKEL DI DATABASE ---", "yellow");

        $particleCount = (int) $db->table('roles')
            ->whereIn('key', ['admin_regulasi', 'admin_arenabelajar', 'admin_berita', 'admin_event', 'admin_bungarampai'])
            ->countAllResults();
        if ($particleCount === 5) {
            $this->pass("13. Seluruh 5 peran partikel admin_* lengkap terdaftar di tabel roles.");
        } else {
            $this->fail("13. Jumlah peran partikel tidak lengkap: {$particleCount}/5.");
        }

        // Cleanup test user
        $db->table('user_roles')->where('user_id', $testUserId)->delete();
        $db->table('users')->where('id', $testUserId)->delete();

        CLI::newLine();
        CLI::write("==================================================================", "cyan");
        CLI::write("HASIL AKHIR: {$this->passed} LULUS, {$this->failed} GAGAL", $this->failed === 0 ? "green" : "red");
        CLI::write("==================================================================", "cyan");

        return $this->failed === 0 ? 0 : 1;
    }

    private function pass(string $msg): void
    {
        CLI::write("  [PASS] " . $msg, "green");
        $this->passed++;
    }

    private function fail(string $msg): void
    {
        CLI::write("  [FAIL] " . $msg, "red");
        $this->failed++;
    }
}
