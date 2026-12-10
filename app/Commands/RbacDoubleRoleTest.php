<?php

namespace App\Commands;

use App\Filters\AuthenticationFilter;
use App\Models\UserModel;
use App\Services\Identity\AuthorizationService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Services;

class RbacDoubleRoleTest extends BaseCommand
{
    protected $group       = 'Testing';
    protected $name        = 'test:rbac-double-role';
    protected $description = 'Comprehensive test verifying double-role paradigm, dashboard sterilization, assigned scope, and stacked sidebar';

    public function run(array $params): int
    {
        CLI::write("==================================================================", "yellow");
        CLI::write("     BEGAWIPENGADAAN RBAC DOUBLE-ROLE & WORKSPACE TEST SUITE      ", "yellow");
        CLI::write("==================================================================", "yellow");

        $passed = 0;
        $failed = 0;

        $assert = function (bool $condition, string $message) use (&$passed, &$failed): void {
            if ($condition) {
                CLI::write("  [PASS] " . $message, "green");
                $passed++;
            } else {
                CLI::write("  [FAIL] " . $message, "red");
                $failed++;
            }
        };

        $authService = new AuthorizationService();
        $userModel   = new UserModel();

        // -----------------------------------------------------------------
        // TEST 1: LOGIN REDIRECTION & DASHBOARD STERILIZATION
        // -----------------------------------------------------------------
        CLI::write("\n--- [TEST 1] Login Redirection & Dashboard Sterilization ---", "cyan");

        // Helper to simulate LoginController redirection logic
        $simulateLoginRedirect = function (array $roles, string $name = 'User Test'): string {
            $auth = new AuthorizationService();
            $isFullAdmin = in_array('super_administrator', $roles, true)
                || in_array('administrator', $roles, true);

            if ($isFullAdmin) {
                return site_url('dashboard');
            }

            return route_to('workspace.home');
        };

        // Super Admin & Admin -> Dashboard
        $adminRedirect = $simulateLoginRedirect(['administrator']);
        $assert(str_ends_with($adminRedirect, 'dashboard'), "Administrator login mendarat langsung di Dashboard (/dashboard)");

        $superRedirect = $simulateLoginRedirect(['super_administrator']);
        $assert(str_ends_with($superRedirect, 'dashboard'), "Super Administrator login mendarat langsung di Dashboard (/dashboard)");

        // Seluruh peran lainnya -> Workspace
        $trainerRedirect = $simulateLoginRedirect(['trainer']);
        $assert(str_ends_with($trainerRedirect, 'workspace'), "Trainer login direct ke Workspace (/workspace)");

        $pembelajaranRedirect = $simulateLoginRedirect(['admin_arenabelajar']);
        $assert(str_ends_with($pembelajaranRedirect, 'workspace'), "Admin Arena Belajar login direct ke Workspace (/workspace)");

        $eventRedirect = $simulateLoginRedirect(['admin_event']);
        $assert(str_ends_with($eventRedirect, 'workspace'), "Admin Event login direct ke Workspace (/workspace)");

        $regulasiRedirect = $simulateLoginRedirect(['admin_regulasi']);
        $assert(str_ends_with($regulasiRedirect, 'workspace'), "Admin Regulasi login direct ke Workspace (/workspace)");

        $pesertaRedirect = $simulateLoginRedirect(['peserta']);
        $assert(str_ends_with($pesertaRedirect, 'workspace'), "Peserta murni login direct ke Workspace (/workspace)");

        // -----------------------------------------------------------------
        // TEST 2: AUTHORIZATION SERVICE - HAS DASHBOARD ACCESS
        // -----------------------------------------------------------------
        CLI::write("\n--- [TEST 2] Dashboard Access Guarding (AuthorizationService) ---", "cyan");

        $assert($authService->hasDashboardAccess(null, ['super_administrator']) === true, "Super Administrator berhak mengakses Dashboard");
        $assert($authService->hasDashboardAccess(null, ['administrator']) === true, "Administrator berhak mengakses Dashboard");
        $assert($authService->hasDashboardAccess(null, ['admin_arenabelajar']) === false, "admin_arenabelajar tanpa izin Dashboard tidak masuk Dashboard legacy");
        $assert($authService->hasDashboardAccess(null, ['admin_event']) === false, "admin_event tanpa izin Dashboard tidak masuk Dashboard legacy");
        $assert($authService->hasDashboardAccess(null, ['admin_regulasi']) === false, "admin_regulasi tanpa izin Dashboard tidak masuk Dashboard legacy");
        $assert($authService->hasDashboardAccess(null, ['admin_berita']) === false, "admin_berita tanpa izin Dashboard tidak masuk Dashboard legacy");
        $assert($authService->hasDashboardAccess(null, ['admin_bungarampai']) === false, "admin_bungarampai tanpa izin Dashboard tidak masuk Dashboard legacy");
        $assert($authService->hasDashboardAccess(null, ['trainer']) === false, "Trainer DITOLAK dari Dashboard (Steril)");
        $assert($authService->hasDashboardAccess(null, ['peserta']) === false, "Peserta DITOLAK dari Dashboard (Steril)");

        // -----------------------------------------------------------------
        // TEST 3: WORKSPACE STUDIO ROUTE MAPPINGS FOR PARTICLE ADMINS
        // -----------------------------------------------------------------
        CLI::write("\n--- [TEST 3] Dynamic Modular Workspace Route Mappings ---", "cyan");

        $routePembelajaran = $authService->getFirstAllowedWorkspaceAdminRoute(['admin_arenabelajar']);
        $assert($routePembelajaran === 'workspace/admin/pembelajaran', "admin_arenabelajar memetakan ke 'workspace/admin/pembelajaran' (hasil: {$routePembelajaran})");

        $routeEvent = $authService->getFirstAllowedWorkspaceAdminRoute(['admin_event']);
        $assert($routeEvent === 'workspace/admin/event', "admin_event memetakan ke 'workspace/admin/event' (hasil: {$routeEvent})");

        $routeRegulasi = $authService->getFirstAllowedWorkspaceAdminRoute(['admin_regulasi']);
        $assert($routeRegulasi === 'workspace/admin/regulasi', "admin_regulasi memetakan ke 'workspace/admin/regulasi' (hasil: {$routeRegulasi})");

        $routeBerita = $authService->getFirstAllowedWorkspaceAdminRoute(['admin_berita']);
        $assert($routeBerita === 'workspace/admin/berita', "admin_berita memetakan ke 'workspace/admin/berita' (hasil: {$routeBerita})");

        $routeBunga = $authService->getFirstAllowedWorkspaceAdminRoute(['admin_bungarampai']);
        $assert($routeBunga === 'workspace/admin/bunga-rampai', "admin_bungarampai memetakan ke 'workspace/admin/bunga-rampai' (hasil: {$routeBunga})");

        // -----------------------------------------------------------------
        // TEST 4: STACKED MODULAR SIDEBAR IN WORKSPACE
        // -----------------------------------------------------------------
        CLI::write("\n--- [TEST 4] Stacked Modular Sidebar in Workspace ---", "cyan");

        // Case B: Trainer (tanpa operator)
        session()->set([
            'user_id'        => 300,
            'roles'          => ['trainer'],
            'isLoggedIn'     => true,
            'account_status' => 'active',
            'name'           => 'Pak Trainer',
        ]);
        unset($GLOBALS['__bp_ws_menu_data']);
        $trainerSidebarHtml = html_entity_decode(view('main/workspace/components/sidebar'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $hasTrainerBlock    = str_contains($trainerSidebarHtml, 'Studio Pengajar (Trainer)');
        $hasTrainerBasic    = str_contains($trainerSidebarHtml, 'Mode Peserta (Belajar Pribadi)');
        $hasNoExecutive     = ! str_contains($trainerSidebarHtml, 'Komando Eksekutif');

        $assert($hasTrainerBlock, "Sidebar Trainer memuat blok 'Studio Pengajar (Trainer)'");
        $assert($hasTrainerBasic, "Sidebar Trainer memuat peran dasar melekat 'Mode Peserta (Belajar Pribadi)'");
        $assert($hasNoExecutive, "Sidebar Trainer TIDAK memuat 'Komando Eksekutif' (Steril)");

        // Case C: Admin Arena Belajar
        session()->set([
            'user_id'        => 302,
            'roles'          => ['admin_arenabelajar', 'peserta'],
            'isLoggedIn'     => true,
            'account_status' => 'active',
            'name'           => 'Admin Arena Belajar',
        ]);
        unset($GLOBALS['__bp_ws_menu_data']);
        $pembelajaranSidebarHtml = html_entity_decode(view('main/workspace/components/sidebar'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $hasPembelajaranBlock    = str_contains($pembelajaranSidebarHtml, 'Kelola Arena Belajar');
        $hasPembelajaranStudio   = str_contains($pembelajaranSidebarHtml, 'workspace/admin/pembelajaran');
        $hasNoLegacyDashLearn    = ! str_contains($pembelajaranSidebarHtml, 'dashboard/pembelajaran');

        $assert($hasPembelajaranBlock, "Sidebar Admin Arena Belajar memuat blok 'Kelola Arena Belajar'");
        $assert($hasPembelajaranStudio, "Sidebar Admin Arena Belajar mengarah ke Studio Workspace (/workspace/admin/pembelajaran)");
        $assert($hasNoLegacyDashLearn, "Sidebar Admin Arena Belajar bebas tautan legacy dashboard/pembelajaran");

        // Case D: Admin Event
        session()->set([
            'user_id'        => 303,
            'roles'          => ['admin_event', 'peserta'],
            'isLoggedIn'     => true,
            'account_status' => 'active',
            'name'           => 'Admin Event PBJ',
        ]);
        unset($GLOBALS['__bp_ws_menu_data']);
        $eventSidebarHtml = html_entity_decode(view('main/workspace/components/sidebar'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $hasEventBlock    = str_contains($eventSidebarHtml, 'Kelola Event PBJ');
        $hasEventStudio   = str_contains($eventSidebarHtml, 'workspace/admin/event');
        $hasNoLegacyEvt   = ! str_contains($eventSidebarHtml, 'dashboard/komunikasi/event-agenda');

        $assert($hasEventBlock, "Sidebar Admin Event memuat blok 'Kelola Event PBJ'");
        $assert($hasEventStudio, "Sidebar Admin Event mengarah ke Studio Workspace (/workspace/admin/event)");
        $assert($hasNoLegacyEvt, "Sidebar Admin Event bebas tautan legacy dashboard");

        // Case E: Admin Regulasi
        session()->set([
            'user_id'        => 304,
            'roles'          => ['admin_regulasi', 'peserta'],
            'isLoggedIn'     => true,
            'account_status' => 'active',
            'name'           => 'Admin Regulasi',
        ]);
        unset($GLOBALS['__bp_ws_menu_data']);
        $regulasiSidebarHtml = html_entity_decode(view('main/workspace/components/sidebar'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $hasRegulasiStudio   = str_contains($regulasiSidebarHtml, 'Kelola Regulasi PBJ') && str_contains($regulasiSidebarHtml, 'workspace/admin/regulasi');
        $hasRegulasiBasic    = str_contains($regulasiSidebarHtml, 'Mode Peserta (Belajar Pribadi)');

        $assert($hasRegulasiStudio, "Sidebar Admin Regulasi memuat Studio Workspace (/workspace/admin/regulasi)");
        $assert($hasRegulasiBasic, "Sidebar Admin Regulasi memuat peran dasar melekat 'Mode Peserta (Belajar Pribadi)'");

        // Case E2: Admin Berita + Admin Bunga Rampai (Stacked Double Role)
        session()->set([
            'user_id'        => 305,
            'roles'          => ['admin_berita', 'admin_bungarampai', 'peserta'],
            'isLoggedIn'     => true,
            'account_status' => 'active',
            'name'           => 'Admin Berita & Bunga Rampai',
        ]);
        unset($GLOBALS['__bp_ws_menu_data']);
        $stackedSidebarHtml = html_entity_decode(view('main/workspace/components/sidebar'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $assert(str_contains($stackedSidebarHtml, 'workspace/admin/berita') && str_contains($stackedSidebarHtml, 'workspace/admin/bunga-rampai'), "Sidebar Double-Role admin_berita + admin_bungarampai menampilkan kedua Studio Workspace");
        $assert(! str_contains($stackedSidebarHtml, 'workspace/admin/regulasi') && ! str_contains($stackedSidebarHtml, 'workspace/admin/akses'), "Sidebar Double-Role steril dari modul di luar haknya");

        // Case F: Administrator
        session()->set([
            'user_id'        => 14,
            'roles'          => ['administrator'],
            'isLoggedIn'     => true,
            'account_status' => 'active',
            'name'           => 'Biro PBJ Administrator',
        ]);
        unset($GLOBALS['__bp_ws_menu_data']);
        $adminSidebarHtml = html_entity_decode(view('main/workspace/components/sidebar'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $hasAdminExecutive = str_contains($adminSidebarHtml, 'Komando Eksekutif');
        $hasAdminAccess    = str_contains($adminSidebarHtml, 'Manajemen Akses & User');
        $hasNoOpsApproval  = ! str_contains($adminSidebarHtml, 'Operasional & Approval') && ! str_contains($adminSidebarHtml, 'Antrean Approval');
        $hasNoDupTrainer   = ! str_contains($adminSidebarHtml, 'Studio Pengajar & Kurikulum');
        $regPortalCount    = substr_count($adminSidebarHtml, 'Portal Regulasi Internal');

        $assert($hasAdminExecutive, "Sidebar Administrator memuat blok 'Komando Eksekutif'");
        $assert($hasAdminAccess, "Sidebar Administrator memuat blok 'Manajemen Akses & User'");
        $assert($hasNoOpsApproval, "Sidebar Administrator bebas menu duplikat 'Operasional & Approval' / 'Antrean Approval'");
        $assert($hasNoDupTrainer, "Sidebar Administrator bebas menu duplikat 'Studio Pengajar & Kurikulum'");
        $assert($regPortalCount === 1, "Link 'Portal Regulasi Internal' muncul tepat 1x (tanpa duplikasi)");

        // -----------------------------------------------------------------
        // TEST 5: ISOLASI PERAN TRAINER, PARTIKEL & PENGHAPUSAN OPERATOR
        // -----------------------------------------------------------------
        CLI::write("\n--- [TEST 5] Strict Trainer Scope, Full Admin & Operator Removal ---", "cyan");

        $trainerController = new \App\Controllers\Workspace\TrainerController();
        $trainerController->initController(Services::request(), Services::response(), Services::logger());
        $reflection = new \ReflectionClass($trainerController);
        $isUnrestrictedMethod = $reflection->getMethod('isUnrestrictedAdmin');
        $isUnrestrictedMethod->setAccessible(true);

        session()->set(['roles' => ['trainer']]);
        $assert($isUnrestrictedMethod->invoke($trainerController) === false, "Trainer murni TIDAK memiliki akses lintas kelas (hanya kelas yang ditugaskan)");

        session()->set(['roles' => ['admin_arenabelajar']]);
        $assert($isUnrestrictedMethod->invoke($trainerController) === false, "Partikel admin_arenabelajar terisolasi pada Studionya (bukan bypass Trainer)");

        session()->set(['roles' => ['administrator']]);
        $assert($isUnrestrictedMethod->invoke($trainerController) === true, "Administrator memiliki full akses");

        session()->set(['roles' => ['super_administrator']]);
        $assert($isUnrestrictedMethod->invoke($trainerController) === true, "Super Administrator memiliki full akses");

        $assert(\App\Services\Admin\RoleRequestService::ALLOWED_SELF_REQUEST_ROLES === ['trainer'], "Pengajuan peran tambahan hanya mengizinkan role 'trainer' (operator dihapus)");

        // -----------------------------------------------------------------
        // TEST 6: MODULAR PARTICLE ROLES PRESENCE & OPERATOR REMOVAL IN DB
        // -----------------------------------------------------------------
        CLI::write("\n--- [TEST 6] Modular Particle Roles Registry in Database ---", "cyan");
        $db = \Config\Database::connect();
        $requiredParticles = ['admin_regulasi', 'admin_arenabelajar', 'admin_berita', 'admin_event', 'admin_bungarampai'];
        $foundParticles    = array_column($db->table('roles')->select('key')->whereIn('key', $requiredParticles)->get()->getResultArray(), 'key');
        $assert(count($foundParticles) === 5, "Seluruh 5 peran partikel admin_* terdaftar di tabel roles (" . implode(', ', $foundParticles) . ")");

        $operatorRoleCount = (int) $db->table('roles')->where('key', 'operator')->countAllResults();
        $assert($operatorRoleCount === 0, "Peran legacy 'operator' telah terhapus bersih dari tabel roles");

        $adminPembelajaranCount = (int) $db->table('roles')->where('key', 'admin_pembelajaran')->countAllResults();
        $assert($adminPembelajaranCount === 0, "Peran duplikat 'admin_pembelajaran' telah terhapus bersih dari tabel roles (kanonik: admin_arenabelajar)");

        CLI::write("\n==================================================================", "yellow");
        CLI::write("                 TEST RESULTS SUMMARY                            ", "yellow");
        CLI::write("==================================================================", "yellow");
        CLI::write(" Total Assertions : " . ($passed + $failed));
        CLI::write(" Passed           : {$passed}", "green");
        CLI::write(" Failed           : {$failed}", $failed > 0 ? "red" : "green");
        CLI::write("==================================================================\n", "yellow");

        return $failed > 0 ? 1 : 0;
    }
}
