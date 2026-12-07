<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Models\WilayahModel;
use App\Services\Admin\OrganizationService;
use App\Services\Admin\ProcurementRoleService;
use App\Services\Admin\ProfileChangeRequestService;
use App\Services\Admin\ProfileVerificationService;
use App\Services\Admin\RoleManagementService;
use App\Services\Admin\RoleRequestService;
use App\Services\Admin\UserManagementService;
use App\Services\Admin\UserPurgeService;
use App\Services\AuditService;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Manajemen Akses & Kelola Pengguna Terpadu di Workspace.
 * Terbatas EKSKLUSIF untuk role 'administrator' dan 'super_administrator' (bukan admin_* partikel).
 */
class AdminAccessController extends BaseController
{
    private ConnectionInterface $db;
    private AuditService $audit;

    public function __construct()
    {
        $this->db    = db_connect();
        $this->audit = new AuditService();
    }

    private function assertAdminOnly(): int
    {
        if (session()->get('isLoggedIn') !== true) {
            throw new \CodeIgniter\HTTP\Exceptions\RedirectException(
                redirect()->to(site_url('dashboard/masuk'))->with('error', 'Silakan masuk terlebih dahulu.')
            );
        }
        $userId = (int) session()->get('user_id');
        $roles  = (array) session()->get('roles');
        if ($userId < 1 || empty(array_intersect(['administrator', 'super_administrator'], $roles))) {
            throw new \CodeIgniter\HTTP\Exceptions\RedirectException(
                redirect()->to(site_url('workspace'))->with('error', 'Akses ditolak: Modul Manajemen Akses hanya untuk Administrator dan Super Administrator.')
            );
        }
        return $userId;
    }

    private function assertSuperAdminOnly(): int
    {
        $userId = $this->assertAdminOnly();
        $roles  = (array) session()->get('roles');
        if (! in_array('super_administrator', $roles, true)) {
            throw new \CodeIgniter\HTTP\Exceptions\RedirectException(
                redirect()->to(route_to('workspace.admin.access.users'))
                    ->with('error', 'Akses ditolak: Pengaturan Role & Matriks Permission dikhususkan untuk Super Administrator.')
            );
        }
        return $userId;
    }

    private function isSuperAdmin(): bool
    {
        return in_array('super_administrator', (array) session()->get('roles'), true);
    }

    private function baseViewData(string $title, array $breadcrumbTail = []): array
    {
        return [
            'pageTitle'       => $title . ' | Workspace Admin',
            'breadcrumbTitle' => $title,
            'breadcrumbTail'  => array_merge(
                [
                    ['label' => 'Admin', 'url' => route_to('workspace.admin.home')],
                    ['label' => 'Manajemen Akses', 'url' => route_to('workspace.admin.access.users')],
                ],
                $breadcrumbTail
            ),
            'userName'     => (string) (session()->get('name') ?: session()->get('username') ?: 'Administrator'),
            'isSuperAdmin' => $this->isSuperAdmin(),
        ];
    }

    // =========================================================================
    // 1. DIREKTORI PENGGUNA TERPADU
    // =========================================================================
    public function users()
    {
        $this->assertAdminOnly();

        $tab         = trim((string) ($this->request->getGet('tab') ?: 'all'));
        $profileType = trim((string) $this->request->getGet('profile_type'));
        $opdId       = (int) $this->request->getGet('opd_id');
        $roleId      = (int) $this->request->getGet('role_id');

        $builder = $this->db->table('users u')
            ->select("u.id, u.username, u.email, u.name, u.phone, u.profile_type, u.account_status, u.email_verified_at, u.last_login_at, u.created_at,
                      GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ', ') AS role_names,
                      GROUP_CONCAT(DISTINCT r.key ORDER BY r.key SEPARATOR ',') AS role_keys,
                      asn.employee_identifier AS nip, asn.organization_unit_id,
                      COALESCE(ou.name, asn.unit_name) AS opd_name,
                      prov.business_name, acad.institution_name AS academic_inst, pub.organization_name AS public_org")
            ->join('user_roles ur', "ur.user_id = u.id AND ur.status = 'active'", 'left')
            ->join('roles r', 'r.id = ur.role_id', 'left')
            ->join('asn_profiles asn', 'asn.user_id = u.id', 'left')
            ->join('organization_units ou', 'ou.id = asn.organization_unit_id', 'left')
            ->join('provider_profiles prov', 'prov.user_id = u.id', 'left')
            ->join('academic_profiles acad', 'acad.user_id = u.id', 'left')
            ->join('public_profiles pub', 'pub.user_id = u.id', 'left')
            ->where('u.deleted_at IS NULL', null, false)
            ->groupBy('u.id');

        if ($tab === 'pending') {
            $builder->whereIn('u.account_status', ['pending_approval', 'pending_verification', 'submitted', 'revision_required']);
        } elseif ($tab === 'suspended') {
            $builder->whereIn('u.account_status', ['suspended', 'rejected', 'inactive']);
        }

        if ($profileType !== '' && in_array($profileType, UserManagementService::ALLOWED_PROFILE_TYPES, true)) {
            $builder->where('u.profile_type', $profileType);
        }
        if ($opdId > 0) {
            $builder->where('asn.organization_unit_id', $opdId);
        }
        if ($roleId > 0) {
            $builder->where('EXISTS (SELECT 1 FROM user_roles urf WHERE urf.user_id = u.id AND urf.role_id = ' . $roleId . " AND urf.status = 'active')", null, false);
        }

        $users = $builder->orderBy('u.created_at', 'DESC')->orderBy('u.id', 'DESC')->get()->getResultArray();

        $stats = [
            'total'          => (int) $this->db->table('users')->where('deleted_at IS NULL')->countAllResults(),
            'active'         => (int) $this->db->table('users')->where('deleted_at IS NULL')->where('account_status', 'active')->countAllResults(),
            'pending'        => (int) $this->db->table('users')->where('deleted_at IS NULL')->whereIn('account_status', ['pending_approval', 'pending_verification', 'submitted', 'revision_required'])->countAllResults(),
            'suspended'      => (int) $this->db->table('users')->where('deleted_at IS NULL')->whereIn('account_status', ['suspended', 'rejected', 'inactive'])->countAllResults(),
            'pending_verif'  => (int) $this->db->table('profile_verifications')->whereIn('status', ['pending', 'in_review'])->countAllResults(),
            'pending_change' => (int) $this->db->table('profile_change_requests')->whereIn('status', ['submitted', 'in_review'])->countAllResults(),
            'mismatch_verif' => (int) $this->db->query("SELECT COUNT(*) c FROM profile_verifications pv JOIN users u ON u.id = pv.user_id WHERE u.deleted_at IS NULL AND ((pv.status IN ('pending','in_review') AND u.account_status = 'active') OR (pv.status = 'approved' AND u.account_status != 'active'))")->getRowArray()['c'],
            'no_role_active' => (int) $this->db->query("SELECT COUNT(*) c FROM users u WHERE u.deleted_at IS NULL AND u.account_status = 'active' AND NOT EXISTS (SELECT 1 FROM user_roles ur WHERE ur.user_id = u.id AND ur.status = 'active')")->getRowArray()['c'],
            'asn_unlinked'   => (int) $this->db->table('asn_profiles ap')->join('organization_units ou', 'LOWER(TRIM(ou.name)) = LOWER(TRIM(ap.unit_name))')->where('ap.organization_unit_id IS NULL')->countAllResults(),
        ];

        $roles = $this->db->table('roles')->select('id, key, name')->orderBy('name')->get()->getResultArray();
        $opds  = $this->db->table('organization_units')->select('id, code, name, type')->where('is_active', 1)->orderBy('name')->get()->getResultArray();

        return view('main/workspace/pages/admin/access/users', array_merge(
            $this->baseViewData('Kelola Pengguna & Identitas', [['label' => 'Pengguna', 'url' => '']]),
            [
                'users'   => $users,
                'stats'   => $stats,
                'tab'     => $tab,
                'filters' => ['profile_type' => $profileType, 'opd_id' => $opdId, 'role_id' => $roleId],
                'roles'   => $roles,
                'opds'    => $opds,
            ]
        ));
    }

    public function userForm(?int $id = null)
    {
        $this->assertAdminOnly();
        $isSuper = $this->isSuperAdmin();

        $user = null;
        $userRoleIds = [];
        $asn = $provider = $academic = $public = $userProfile = [];

        if ($id !== null && $id > 0) {
            $user = (new UserModel())->find($id);
            if (! $user) {
                return redirect()->to(route_to('workspace.admin.access.users'))->with('error', 'Pengguna tidak ditemukan.');
            }
            $uRoles      = (new UserModel())->getRoles($id);
            $userRoleIds = array_map(static fn($r) => (int) $r['id'], $uRoles);
            $asn         = $this->db->table('asn_profiles')->where('user_id', $id)->get()->getRowArray() ?: [];
            $provider    = $this->db->table('provider_profiles')->where('user_id', $id)->get()->getRowArray() ?: [];
            $academic    = $this->db->table('academic_profiles')->where('user_id', $id)->get()->getRowArray() ?: [];
            $public      = $this->db->table('public_profiles')->where('user_id', $id)->get()->getRowArray() ?: [];
            $userProfile = $this->db->table('user_profiles')->where('user_id', $id)->get()->getRowArray() ?: [];
        }

        $roles = (new RoleManagementService())->listRoles();
        if (! $isSuper) {
            $roles = array_values(array_filter($roles, static fn($r) => ! in_array($r['key'] ?? '', ['super_administrator', 'administrator'], true)));
        }

        $opds      = $this->db->table('organization_units')->select('id, code, name, type')->orderBy('name')->get()->getResultArray();
        $provinces = (new WilayahModel())->provinces();

        return view('main/workspace/pages/admin/access/user_form', array_merge(
            $this->baseViewData($user ? 'Ubah Data Pengguna' : 'Tambah Pengguna Baru', [
                ['label' => 'Pengguna', 'url' => route_to('workspace.admin.access.users')],
                ['label' => $user ? 'Ubah #' . $id : 'Tambah', 'url' => ''],
            ]),
            [
                'user'        => $user,
                'userRoleIds' => $userRoleIds,
                'roles'       => $roles,
                'opds'        => $opds,
                'provinces'   => $provinces,
                'asn'         => $asn,
                'provider'    => $provider,
                'academic'    => $academic,
                'public'      => $public,
                'userProfile' => $userProfile,
                'statuses'    => UserManagementService::ALLOWED_STATUSES,
            ]
        ));
    }

    public function saveUser()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;

        $rules = [
            'username'     => $isEdit ? "required|min_length[3]|max_length[255]|is_unique[users.username,id,{$id}]" : 'required|min_length[3]|max_length[255]|is_unique[users.username]',
            'email'        => $isEdit ? "required|valid_email|is_unique[users.email,id,{$id}]" : 'required|valid_email|is_unique[users.email]',
            'name'         => 'required|max_length[255]',
            'profile_type' => 'required|in_list[asn,provider,academic,public]',
        ];
        if (! $isEdit) {
            $rules['password'] = 'required|min_length[10]|regex_match[/[A-Z]/]|regex_match[/[a-z]/]|regex_match[/[0-9]/]';
        } elseif (! empty($this->request->getPost('password'))) {
            $rules['password'] = 'min_length[10]|regex_match[/[A-Z]/]|regex_match[/[a-z]/]|regex_match[/[0-9]/]';
        }

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $post    = $this->request->getPost();
        $roleIds = array_values(array_unique(array_filter(array_map('intval', (array) ($post['role_ids'] ?? [])), static fn($v) => $v > 0)));
        if ($roleIds === [] && ! empty($post['role_id'])) {
            $roleIds = [(int) $post['role_id']];
        }

        if (! $this->isSuperAdmin() && $roleIds !== []) {
            $elevated = $this->db->table('roles')->whereIn('id', $roleIds)->whereIn('key', ['super_administrator', 'administrator'])->countAllResults();
            if ($elevated > 0) {
                return redirect()->back()->withInput()->with('error', 'Hanya Super Administrator yang berhak menetapkan role Administrator / Super Administrator.');
            }
        }

        // Preserve any admin roles already held by user when non-superadmin updates
        if ($isEdit && ! $this->isSuperAdmin()) {
            $existingAdminRoleIds = array_column(
                $this->db->table('user_roles ur')
                    ->select('ur.role_id')
                    ->join('roles r', 'r.id = ur.role_id')
                    ->where('ur.user_id', $id)
                    ->where('ur.status', 'active')
                    ->whereIn('r.key', ['super_administrator', 'administrator'])
                    ->get()->getResultArray(),
                'role_id'
            );
            $roleIds = array_values(array_unique(array_merge($roleIds, array_map('intval', $existingAdminRoleIds))));
        }

        $post['role_ids'] = $roleIds;

        try {
            $savedId = (new UserManagementService())->saveUser($post, $isEdit ? $id : null, $actorId);
            if ($isEdit && $actorId === $savedId) {
                session()->set([
                    'name'         => trim((string) ($post['name'] ?? session()->get('name'))),
                    'username'     => trim((string) ($post['username'] ?? session()->get('username'))),
                    'email'        => strtolower(trim((string) ($post['email'] ?? session()->get('email')))),
                    'profile_type' => (string) ($post['profile_type'] ?? session()->get('profile_type')),
                ]);
            }
            return redirect()->to(route_to('workspace.admin.access.users.detail', $savedId))->with('ws_status_modal', [
                'type'    => 'success',
                'title'   => $isEdit ? 'Data Pengguna Diperbarui' : 'Pengguna Baru Dibuat',
                'message' => 'Informasi akun, profil khusus, OPD, dan peran RBAC pengguna telah tersimpan aman.',
                'badge'   => 'Manajemen Akses',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function userDetail(int $id)
    {
        $this->assertAdminOnly();

        $user = $this->db->table('users u')
            ->select("u.*, GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ', ') AS roles_label")
            ->join('user_roles ur', "ur.user_id = u.id AND ur.status = 'active'", 'left')
            ->join('roles r', 'r.id = ur.role_id', 'left')
            ->where('u.id', $id)
            ->where('u.deleted_at IS NULL', null, false)
            ->groupBy('u.id')
            ->get()->getRowArray();

        if (! $user) {
            return redirect()->to(route_to('workspace.admin.access.users'))->with('error', 'Pengguna tidak ditemukan atau telah dihapus.');
        }

        $activeRoles   = (new UserModel())->getRoles($id);
        $activeRoleIds = array_map(static fn($r) => (int) $r['id'], $activeRoles);
        $allRoles      = (new RoleManagementService())->listRoles();

        $profile = $this->db->table('user_profiles up')
            ->select('up.*, wp.nama AS province_name, wr.nama AS regency_name, wd.nama AS district_name, wv.nama AS village_name')
            ->join('wilayah wp', 'wp.kode = up.province_code', 'left')
            ->join('wilayah wr', 'wr.kode = up.regency_code', 'left')
            ->join('wilayah wd', 'wd.kode = up.district_code', 'left')
            ->join('wilayah wv', 'wv.kode = up.village_code', 'left')
            ->where('up.user_id', $id)
            ->get()->getRowArray() ?: [];

        $typeProfile = match ($user['profile_type'] ?? '') {
            'asn'      => $this->db->table('asn_profiles ap')->select('ap.*, ou.name AS org_name, ou.code AS org_code')->join('organization_units ou', 'ou.id = ap.organization_unit_id', 'left')->where('ap.user_id', $id)->get()->getRowArray(),
            'provider' => $this->db->table('provider_profiles')->where('user_id', $id)->get()->getRowArray(),
            'academic' => $this->db->table('academic_profiles')->where('user_id', $id)->get()->getRowArray(),
            'public'   => $this->db->table('public_profiles')->where('user_id', $id)->get()->getRowArray(),
            default    => null,
        };

        $procService     = new ProcurementRoleService();
        $userProcRoles   = $procService->listAssignments(['user_id' => $id]);
        $masterProcRoles = array_values(array_filter($procService->listRoles(), static fn($r) => ! empty($r['is_active'])));

        $verifications  = $this->db->table('profile_verifications')->where('user_id', $id)->orderBy('created_at', 'DESC')->limit(20)->get()->getResultArray();
        $changeRequests = $this->db->table('profile_change_requests')->where('user_id', $id)->orderBy('created_at', 'DESC')->limit(20)->get()->getResultArray();
        $transitions    = $this->db->table('workflow_transitions')->where('resource_type', 'user')->where('resource_id', $id)->orderBy('created_at', 'DESC')->limit(20)->get()->getResultArray();
        $auditLogs      = $this->db->table('audit_logs')->where('resource_id', $id)->whereIn('resource_type', ['user', 'users', 'user_role', 'profile_verification'])->orderBy('created_at', 'DESC')->limit(25)->get()->getResultArray();
        $opds           = $this->db->table('organization_units')->select('id, code, name')->where('is_active', 1)->orderBy('name')->get()->getResultArray();

        return view('main/workspace/pages/admin/access/user_detail', array_merge(
            $this->baseViewData('Detail Pengguna: ' . ($user['name'] ?: $user['username']), [
                ['label' => 'Pengguna', 'url' => route_to('workspace.admin.access.users')],
                ['label' => '#' . $id, 'url' => ''],
            ]),
            compact(
                'user',
                'activeRoles',
                'activeRoleIds',
                'allRoles',
                'profile',
                'typeProfile',
                'userProcRoles',
                'masterProcRoles',
                'verifications',
                'changeRequests',
                'transitions',
                'auditLogs',
                'opds'
            )
        ));
    }

    public function activateUser(int $id)
    {
        $actorId = $this->assertAdminOnly();
        try {
            (new UserManagementService())->activate($id, $actorId, 'admin_workspace.activate');
            return redirect()->back()->with('ws_status_modal', [
                'type' => 'success', 'title' => 'Akun Diaktifkan', 'message' => 'Akun pengguna & berkas verifikasi profil telah disetujui dan diaktifkan.', 'badge' => 'Aktif & Terverifikasi',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function rejectUser(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $reason  = trim((string) $this->request->getPost('reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'Alasan penolakan wajib diisi.');
        }
        try {
            (new UserManagementService())->reject($id, $reason, $actorId);
            return redirect()->back()->with('ws_status_modal', [
                'type' => 'warning', 'title' => 'Akun Ditolak', 'message' => 'Status akun & pengajuan verifikasi pengguna ditandai ditolak.', 'badge' => 'Ditolak',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function revisionUser(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $reason  = trim((string) $this->request->getPost('reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'Catatan perbaikan / revisi wajib diisi.');
        }
        try {
            (new UserManagementService())->updateStatus($id, 'revision_required', $actorId, $reason);
            $this->db->table('profile_verifications')
                ->where('user_id', $id)
                ->whereIn('status', ['pending', 'in_review'])
                ->update(['status' => 'revision_required', 'reviewed_by' => $actorId, 'reviewed_at' => date('Y-m-d H:i:s'), 'notes' => $reason]);
            return redirect()->back()->with('ws_status_modal', [
                'type' => 'info', 'title' => 'Revisi Diminta', 'message' => 'Permintaan perbaikan profil telah dikirimkan ke akun pengguna.', 'badge' => 'Perlu Revisi',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function suspendUser(int $id)
    {
        $actorId = $this->assertAdminOnly();
        if ($actorId === $id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menangguhkan akun Anda sendiri.');
        }
        $reason = trim((string) $this->request->getPost('reason'));
        if ($reason === '') {
            return redirect()->back()->with('error', 'Alasan penangguhan wajib diisi.');
        }
        try {
            (new UserManagementService())->suspend($id, $reason, $actorId);
            return redirect()->back()->with('ws_status_modal', [
                'type' => 'warning', 'title' => 'Akun Ditangguhkan', 'message' => 'Akses login pengguna dinonaktifkan sementara (Suspended).', 'badge' => 'Suspended',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function resetPassword(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $user    = (new UserModel())->find($id);
        if (! $user) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }
        $newPassword = (string) $this->request->getPost('new_password');
        if ($newPassword !== '') {
            if (strlen($newPassword) < 10) {
                return redirect()->back()->with('error', 'Kata sandi baru minimal 10 karakter.');
            }
            (new UserModel())->update($id, [
                'password_hash'   => password_hash($newPassword, PASSWORD_BCRYPT),
                'session_version' => ((int) ($user['session_version'] ?? 1)) + 1,
                'updated_at'      => date('Y-m-d H:i:s'),
            ]);
            $this->audit->log($actorId, 'password_reset', 'users', 'user', $id, ['mode' => 'admin_direct']);
            return redirect()->back()->with('ws_status_modal', [
                'type' => 'success', 'title' => 'Kata Sandi Diperbarui', 'message' => 'Kata sandi pengguna berhasil disetel ulang dan sesi aktif sebelumnya otomatis dikeluarkan.', 'badge' => 'Keamanan Akun',
            ]);
        }

        (new \App\Services\Identity\PasswordResetService())->requestReset((string) $user['email']);
        $this->audit->log($actorId, 'password_reset_request', 'users', 'user', $id, ['mode' => 'email_dispatch']);
        return redirect()->back()->with('success', 'Tautan reset kata sandi telah dikirim ke email pengguna.');
    }

    public function syncUserRoles(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $roleIds = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('role_ids')), static fn($v) => $v > 0)));
        if ($roleIds === []) {
            return redirect()->back()->with('error', 'Pilih minimal 1 peran aktif untuk pengguna.');
        }

        if (! $this->isSuperAdmin()) {
            $elevated = $this->db->table('roles')->whereIn('id', $roleIds)->whereIn('key', ['super_administrator', 'administrator'])->countAllResults();
            if ($elevated > 0) {
                return redirect()->back()->with('error', 'Hanya Super Administrator yang dapat menetapkan atau mengubah role Administrator / Super Administrator.');
            }
            $preservedAdminIds = array_column(
                $this->db->table('user_roles ur')
                    ->select('ur.role_id')
                    ->join('roles r', 'r.id = ur.role_id')
                    ->where('ur.user_id', $id)
                    ->where('ur.status', 'active')
                    ->whereIn('r.key', ['super_administrator', 'administrator'])
                    ->get()->getResultArray(),
                'role_id'
            );
            $roleIds = array_values(array_unique(array_merge($roleIds, array_map('intval', $preservedAdminIds))));
        }

        (new UserManagementService())->syncRoles($id, $roleIds, $actorId);
        return redirect()->back()->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Peran Pengguna Disimpan', 'message' => 'Daftar hak akses RBAC pengguna berhasil diperbarui.', 'badge' => 'RBAC Multi-Role',
        ]);
    }

    public function assignUserProcurementRole(int $id)
    {
        $actorId  = $this->assertAdminOnly();
        $procId   = (int) $this->request->getPost('procurement_role_id');
        $unitId   = (int) $this->request->getPost('organization_unit_id');
        $autoVerif = (bool) $this->request->getPost('auto_verify');
        if ($procId < 1) {
            return redirect()->back()->with('error', 'Pilih peran pengadaan terlebih dahulu.');
        }
        $svc = new ProcurementRoleService();
        $aid = $svc->assign($id, $procId, $unitId > 0 ? $unitId : null, $actorId);
        if ($autoVerif && $aid > 0) {
            $svc->verify($aid, 'verified', $actorId);
        }
        return redirect()->back()->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Peran Pengadaan Ditambahkan', 'message' => 'Penugasan peran pengadaan telah dicatat pada profil pengguna.', 'badge' => 'Peran Pengadaan',
        ]);
    }

    public function deleteUser(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $confirm = trim((string) ($this->request->getPost('reason') ?: $this->request->getPost('confirmation')));
        try {
            $res = (new UserPurgeService())->purge($id, $actorId, $confirm);
            return redirect()->to(route_to('workspace.admin.access.users'))->with('ws_status_modal', [
                'type' => 'success', 'title' => 'Pengguna Dihapus', 'message' => $res['message'] ?? 'Akun pengguna berhasil dihapus.', 'badge' => 'Purge Data',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function bulkVerification()
    {
        $actorId = $this->assertAdminOnly();
        $action  = trim((string) $this->request->getPost('bulk_action'));
        $ids     = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('selected_ids')), static fn($v) => $v > 0)));
        $notes   = trim((string) $this->request->getPost('reason')) ?: 'Tindakan massal oleh Admin Workspace.';
        if ($ids === [] || ! in_array($action, ['activate', 'reject'], true)) {
            return redirect()->back()->with('error', 'Pilih minimal satu pengguna dan tindakan yang valid.');
        }

        $svc = new UserManagementService();
        $ok  = 0;
        foreach ($ids as $uid) {
            try {
                if ($action === 'activate') {
                    $svc->activate($uid, $actorId, $notes);
                } else {
                    $svc->reject($uid, $notes, $actorId);
                }
                $ok++;
            } catch (\Throwable) {
            }
        }
        return redirect()->to(route_to('workspace.admin.access.users'))->with('ws_status_modal', [
            'type' => $action === 'activate' ? 'success' : 'warning', 'title' => 'Verifikasi Massal Selesai', 'message' => "{$ok} akun pengguna berhasil diproses.", 'badge' => 'Bulk Action',
        ]);
    }

    // =========================================================================
    // 2. ANTREAN VERIFIKASI PROFIL & PERMOHONAN PERUBAHAN PROFIL
    // =========================================================================
    public function verifications()
    {
        $this->assertAdminOnly();
        $items = $this->db->table('profile_verifications pv')
            ->select("pv.*, u.name AS user_name, u.username, u.email, u.profile_type, u.account_status,
                      asn.employee_identifier AS nip, COALESCE(ou.name, asn.unit_name) AS opd_name")
            ->join('users u', 'u.id = pv.user_id', 'left')
            ->join('asn_profiles asn', 'asn.user_id = pv.user_id', 'left')
            ->join('organization_units ou', 'ou.id = asn.organization_unit_id', 'left')
            ->orderBy("FIELD(pv.status, 'pending','in_review','revision_required','approved','rejected')", 'ASC', false)
            ->orderBy('pv.created_at', 'DESC')
            ->get()->getResultArray();

        return view('main/workspace/pages/admin/access/verifications', array_merge(
            $this->baseViewData('Antrean Verifikasi Akun & Profil', [['label' => 'Verifikasi Akun', 'url' => '']]),
            ['items' => $items]
        ));
    }

    public function approveVerification(int $id)
    {
        $actorId = $this->assertAdminOnly();
        if ((new ProfileVerificationService())->approve($id, $actorId, 'Disetujui Admin Workspace')) {
            return redirect()->back()->with('ws_status_modal', [
                'type' => 'success', 'title' => 'Verifikasi Disetujui', 'message' => 'Akun pengguna aktif dan seluruh metadata verifikasi profil telah disinkronkan.', 'badge' => 'Approved',
            ]);
        }
        return redirect()->back()->with('error', 'Data verifikasi tidak ditemukan atau sudah diproses.');
    }

    public function rejectVerification(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $reason  = trim((string) $this->request->getPost('reason'));
        try {
            (new ProfileVerificationService())->reject($id, $reason, $actorId);
            return redirect()->back()->with('ws_status_modal', [
                'type' => 'warning', 'title' => 'Verifikasi Ditolak', 'message' => 'Pengajuan akun ditolak dengan alasan tercatat.', 'badge' => 'Rejected',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function revisionVerification(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $note    = trim((string) ($this->request->getPost('reason') ?: $this->request->getPost('revision_note')));
        try {
            (new ProfileVerificationService())->requestRevision($id, $note, $actorId);
            return redirect()->back()->with('ws_status_modal', [
                'type' => 'info', 'title' => 'Permintaan Revisi Terkirim', 'message' => 'Pengguna diminta melengkapi/memperbaiki data profilnya.', 'badge' => 'Revision',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function changeRequests()
    {
        $this->assertAdminOnly();
        $items = (new ProfileChangeRequestService())->queue();
        return view('main/workspace/pages/admin/access/change_requests', array_merge(
            $this->baseViewData('Permohonan Perubahan Profil', [['label' => 'Perubahan Profil', 'url' => '']]),
            ['items' => $items]
        ));
    }

    public function changeRequestDetail(int $id)
    {
        $this->assertAdminOnly();
        $reqRow = $this->db->table('profile_change_requests pcr')
            ->select('pcr.*, u.name AS user_name, u.username, u.email, u.profile_type')
            ->join('users u', 'u.id = pcr.user_id', 'left')
            ->where('pcr.id', $id)
            ->get()->getRowArray();
        if (! $reqRow) {
            return redirect()->to(route_to('workspace.admin.access.change-requests'))->with('error', 'Permohonan tidak ditemukan.');
        }

        $payload  = json_decode((string) ($reqRow['requested_payload'] ?? '{}'), true) ?: [];
        $uid      = (int) $reqRow['user_id'];
        $userRow  = $this->db->table('users')->where('id', $uid)->get()->getRowArray() ?: [];
        $upRow    = $this->db->table('user_profiles')->where('user_id', $uid)->get()->getRowArray() ?: [];
        $typeTbl  = match ($reqRow['profile_type'] ?? '') {
            'asn' => 'asn_profiles', 'provider' => 'provider_profiles', 'academic' => 'academic_profiles', 'public' => 'public_profiles', default => null,
        };
        $specRow  = $typeTbl ? ($this->db->table($typeTbl)->where('user_id', $uid)->get()->getRowArray() ?: []) : [];
        $current  = array_merge($userRow, $upRow, $specRow);

        return view('main/workspace/pages/admin/access/change_request_detail', array_merge(
            $this->baseViewData('Tinjau Perubahan Profil #' . $id, [
                ['label' => 'Perubahan Profil', 'url' => route_to('workspace.admin.access.change-requests')],
                ['label' => '#' . $id, 'url' => ''],
            ]),
            ['request' => $reqRow, 'payload' => $payload, 'currentData' => $current]
        ));
    }

    public function approveChangeRequest(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $notes   = trim((string) $this->request->getPost('notes'));
        try {
            (new ProfileChangeRequestService())->approve($id, $actorId, $notes ?: null);
            return redirect()->to(route_to('workspace.admin.access.change-requests'))->with('ws_status_modal', [
                'type' => 'success', 'title' => 'Perubahan Disetujui', 'message' => 'Data profil baru pengguna berhasil diterapkan secara atomik.', 'badge' => 'Applied',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function rejectChangeRequest(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $reason  = trim((string) $this->request->getPost('reason'));
        try {
            (new ProfileChangeRequestService())->reject($id, $reason, $actorId);
            return redirect()->to(route_to('workspace.admin.access.change-requests'))->with('success', 'Permohonan perubahan profil ditolak.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function revisionChangeRequest(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $note    = trim((string) ($this->request->getPost('reason') ?: $this->request->getPost('revision_note')));
        try {
            (new ProfileChangeRequestService())->requestRevision($id, $note, $actorId);
            return redirect()->to(route_to('workspace.admin.access.change-requests'))->with('info', 'Permintaan revisi perubahan profil terkirim.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // =========================================================================
    // 3. UNIT ORGANISASI (OPD) & REKONSILIASI ASN
    // =========================================================================
    public function organizations()
    {
        $this->assertAdminOnly();
        $units = (new OrganizationService())->listWithCounts();
        $unlinkedMatchable = (int) $this->db->table('asn_profiles ap')
            ->join('organization_units ou', 'LOWER(TRIM(ou.name)) = LOWER(TRIM(ap.unit_name))')
            ->where('ap.organization_unit_id IS NULL')
            ->countAllResults();

        return view('main/workspace/pages/admin/access/opd', array_merge(
            $this->baseViewData('Unit Organisasi (OPD)', [['label' => 'OPD', 'url' => '']]),
            ['units' => $units, 'unlinkedMatchable' => $unlinkedMatchable]
        ));
    }

    public function saveOrganization()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;

        $rules = [
            'code' => $isEdit ? "required|max_length[64]|is_unique[organization_units.code,id,{$id}]" : 'required|max_length[64]|is_unique[organization_units.code]',
            'name' => 'required|max_length[255]',
            'type' => 'required|max_length[64]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        try {
            $payload = [
                'code'       => trim((string) $this->request->getPost('code')),
                'name'       => trim((string) $this->request->getPost('name')),
                'type'       => trim((string) $this->request->getPost('type')),
                'parent_id'  => $this->request->getPost('parent_id') ?: null,
                'sort_order' => (int) ($this->request->getPost('sort_order') ?: 0),
                'is_active'  => $this->request->getPost('is_active') ? 1 : 0,
            ];
            $svc = new OrganizationService();
            if ($isEdit) {
                $svc->update($id, $payload, $actorId);
            } else {
                $svc->create($payload, $actorId);
            }
            return redirect()->to(route_to('workspace.admin.access.opd'))->with('ws_status_modal', [
                'type' => 'success', 'title' => 'Unit OPD Disimpan', 'message' => 'Data unit organisasi resmi berhasil disimpan.', 'badge' => 'Master OPD',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function toggleOrganization(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $svc     = new OrganizationService();
        $unit    = $svc->find($id);
        if (! $unit) {
            return redirect()->back()->with('error', 'Unit tidak ditemukan.');
        }
        if (! empty($unit['is_active'])) {
            $svc->deactivate($id, $actorId);
        } else {
            $svc->activate($id, $actorId);
        }
        return redirect()->to(route_to('workspace.admin.access.opd'))->with('success', 'Status Unit Organisasi diperbarui.');
    }

    public function reconcileAsnOpd()
    {
        $actorId = $this->assertAdminOnly();
        $matched = (new OrganizationService())->reconcileAsnUnits($actorId);
        return redirect()->to(route_to('workspace.admin.access.opd'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Rekonsiliasi OPD Selesai', 'message' => "{$matched} profil ASN berhasil ditautkan ke ID unit organisasi resmi.", 'badge' => 'Rekonsiliasi ASN',
        ]);
    }

    // =========================================================================
    // 4. PERAN PENGADAAN & PENUGASAN
    // =========================================================================
    public function procurementRoles()
    {
        $this->assertAdminOnly();
        $svc         = new ProcurementRoleService();
        $roles       = $svc->listRoles();
        $assignments = $svc->listAssignments();
        $usersList   = $this->db->table('users')->select('id, name, username, email')->where('deleted_at IS NULL')->where('account_status', 'active')->orderBy('name')->get()->getResultArray();
        $opds        = $this->db->table('organization_units')->select('id, code, name')->where('is_active', 1)->orderBy('name')->get()->getResultArray();

        return view('main/workspace/pages/admin/access/procurement_roles', array_merge(
            $this->baseViewData('Peran Pengadaan & Penugasan', [['label' => 'Peran Pengadaan', 'url' => '']]),
            compact('roles', 'assignments', 'usersList', 'opds')
        ));
    }

    public function saveProcurementRole()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;
        $rules   = [
            'key'  => $isEdit ? "required|max_length[64]|is_unique[procurement_roles.key,id,{$id}]" : 'required|max_length[64]|is_unique[procurement_roles.key]',
            'name' => 'required|max_length[255]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $data = [
            'key'         => trim((string) $this->request->getPost('key')),
            'name'        => trim((string) $this->request->getPost('name')),
            'description' => trim((string) $this->request->getPost('description')),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ];
        $svc = new ProcurementRoleService();
        if ($isEdit) {
            $svc->updateRole($id, $data, $actorId);
        } else {
            $svc->createRole($data, $actorId);
        }
        return redirect()->to(route_to('workspace.admin.access.procurement'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Peran Pengadaan Disimpan', 'message' => 'Master peran pengadaan berhasil disimpan.', 'badge' => 'Procurement Role',
        ]);
    }

    public function toggleProcurementRole(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $svc     = new ProcurementRoleService();
        $role    = $svc->findRole($id);
        if ($role) {
            $svc->updateRole($id, ['is_active' => ! empty($role['is_active']) ? 0 : 1], $actorId);
        }
        return redirect()->to(route_to('workspace.admin.access.procurement'))->with('success', 'Status peran pengadaan diperbarui.');
    }

    public function deleteProcurementRole(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $svc     = new ProcurementRoleService();
        $role    = $svc->findRole($id);
        if (! $role) {
            return redirect()->back()->with('error', 'Peran tidak ditemukan.');
        }
        if ($svc->getUserCountForRole($id) > 0) {
            return redirect()->back()->with('warning', 'Peran sedang digunakan oleh pengguna aktif. Gunakan tombol Nonaktifkan agar riwayat penugasan tetap terjaga.');
        }
        $svc->deleteRole($id, $actorId);
        return redirect()->to(route_to('workspace.admin.access.procurement'))->with('success', 'Peran pengadaan dihapus.');
    }

    public function storeProcurementAssignment()
    {
        $actorId = $this->assertAdminOnly();
        $userId  = (int) $this->request->getPost('user_id');
        $roleId  = (int) $this->request->getPost('procurement_role_id');
        $unitId  = (int) $this->request->getPost('organization_unit_id');
        if ($userId < 1 || $roleId < 1) {
            return redirect()->back()->with('error', 'Pengguna dan peran pengadaan wajib dipilih.');
        }
        $svc = new ProcurementRoleService();
        $aid = $svc->assign($userId, $roleId, $unitId > 0 ? $unitId : null, $actorId);
        if ($this->request->getPost('auto_verify')) {
            $svc->verify($aid, 'verified', $actorId);
        }
        return redirect()->to(route_to('workspace.admin.access.procurement'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Penugasan Disimpan', 'message' => 'Penugasan peran pengadaan pengguna berhasil ditambahkan.', 'badge' => 'Penugasan',
        ]);
    }

    public function verifyProcurementAssignment(int $id)
    {
        $actorId  = $this->assertAdminOnly();
        $decision = trim((string) $this->request->getPost('decision')) === 'verify' ? 'verified' : 'rejected';
        (new ProcurementRoleService())->verify($id, $decision, $actorId);
        return redirect()->back()->with('ws_status_modal', [
            'type' => $decision === 'verified' ? 'success' : 'warning',
            'title' => $decision === 'verified' ? 'Penugasan Diverifikasi' : 'Penugasan Ditolak',
            'message' => 'Status verifikasi peran pengadaan telah diperbarui.',
            'badge' => 'Verifikasi Peran',
        ]);
    }

    // =========================================================================
    // 5. PERMOHONAN ROLE & RBAC MATRIX (SUPER ADMIN)
    // =========================================================================
    public function roleRequests()
    {
        $this->assertAdminOnly();
        $items = (new RoleRequestService())->queue();
        return view('main/workspace/pages/admin/access/role_requests', array_merge(
            $this->baseViewData('Antrean Permohonan Role', [['label' => 'Permohonan Role', 'url' => '']]),
            ['items' => $items]
        ));
    }

    public function approveRoleRequest(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->db->table('role_requests')->where('id', $id)->get()->getRowArray();
        if ($row && (int) $row['user_id'] === $actorId && ! $this->isSuperAdmin()) {
            return redirect()->back()->with('error', 'Anti Self-Approval: Tidak dapat menyetujui permohonan role untuk akun sendiri.');
        }
        try {
            (new RoleRequestService())->approve($id, $actorId, trim((string) $this->request->getPost('notes')) ?: null);
            return redirect()->back()->with('ws_status_modal', [
                'type' => 'success', 'title' => 'Permohonan Role Disetujui', 'message' => 'Peran baru aktif telah diberikan kepada pengguna.', 'badge' => 'Approved',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function rejectRoleRequest(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $reason  = trim((string) $this->request->getPost('reason'));
        try {
            (new RoleRequestService())->reject($id, $reason, $actorId);
            return redirect()->back()->with('warning', 'Permohonan role ditolak.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function revisionRoleRequest(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $note    = trim((string) ($this->request->getPost('reason') ?: $this->request->getPost('revision_note')));
        try {
            (new RoleRequestService())->requestRevision($id, $note, $actorId);
            return redirect()->back()->with('info', 'Permintaan revisi permohonan role dikirim.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function rolesMatrix()
    {
        $this->assertSuperAdminOnly();
        $svc         = new RoleManagementService();
        $roles       = $svc->listRoles();
        $permissions = $svc->listPermissions();

        $userCntRows = $this->db->table('user_roles')->select('role_id, COUNT(*) cnt')->where('status', 'active')->groupBy('role_id')->get()->getResultArray();
        $uCntMap     = array_column($userCntRows, 'cnt', 'role_id');
        foreach ($roles as &$r) {
            $r['user_count'] = (int) ($uCntMap[$r['id']] ?? 0);
        }
        unset($r);

        $matrix = [];
        foreach ($roles as $r) {
            $rows = $this->db->table('role_permissions')->where('role_id', $r['id'])->get()->getResultArray();
            $matrix[$r['id']] = array_map('intval', array_column($rows, 'permission_id'));
        }

        $groupedPerms = [];
        foreach ($permissions as $p) {
            $dom = (string) ($p['domain'] ?: 'umum');
            $groupedPerms[$dom][] = $p;
        }

        return view('main/workspace/pages/admin/access/roles_matrix', array_merge(
            $this->baseViewData('Role & Matriks Permission (RBAC)', [['label' => 'Role & RBAC', 'url' => '']]),
            compact('roles', 'groupedPerms', 'matrix')
        ));
    }

    public function saveRole()
    {
        $actorId = $this->assertSuperAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;
        $rules   = $isEdit
            ? ['name' => 'required|max_length[255]']
            : ['key' => 'required|max_length[64]|is_unique[roles.key]', 'name' => 'required|max_length[255]'];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $svc = new RoleManagementService();
        if ($isEdit) {
            $svc->updateRole($id, $this->request->getPost(), $actorId);
        } else {
            $svc->createRole($this->request->getPost(), $actorId);
        }
        return redirect()->to(route_to('workspace.admin.access.roles'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Role RBAC Disimpan', 'message' => 'Data role sistem berhasil disimpan.', 'badge' => 'RBAC',
        ]);
    }

    public function syncRoleMatrix()
    {
        $actorId = $this->assertSuperAdminOnly();
        $svc     = new RoleManagementService();
        $payload = (array) $this->request->getPost('matrix');

        // Proteksi mutlak Super Administrator
        $superAdminRole = $this->db->table('roles')->where('key', 'super_administrator')->get()->getRowArray();
        if ($superAdminRole) {
            $allPerms = $this->db->table('permissions')->select('id')->get()->getResultArray();
            $payload[$superAdminRole['id']] = array_map('intval', array_column($allPerms, 'id'));
        }

        foreach ($payload as $roleId => $permIds) {
            $svc->syncRolePermissions((int) $roleId, array_map('intval', (array) $permIds), $actorId);
        }

        return redirect()->to(route_to('workspace.admin.access.roles'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Matriks RBAC Disinkronkan', 'message' => 'Seluruh hak akses izin permission per role berhasil diperbarui.', 'badge' => 'RBAC Matrix',
        ]);
    }

    public function deleteRole(int $id)
    {
        $actorId = $this->assertSuperAdminOnly();
        try {
            (new RoleManagementService())->deleteRole($id, $actorId);
            return redirect()->to(route_to('workspace.admin.access.roles'))->with('success', 'Role non-sistem berhasil dihapus.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    // =========================================================================
    // 6. REKONSILIASI INTEGRITAS DATA AKSES (TANPA DDL / MIGRASI)
    // =========================================================================
    public function reconcileIntegrity()
    {
        $actorId = $this->assertAdminOnly();
        $now     = date('Y-m-d H:i:s');

        // 1. Sinkronkan profile_verifications yang tertinggal pending padahal akun sudah active
        $staleVerifs = $this->db->table('profile_verifications pv')
            ->select('pv.id')
            ->join('users u', 'u.id = pv.user_id')
            ->where('u.deleted_at IS NULL')
            ->where('u.account_status', 'active')
            ->whereIn('pv.status', ['pending', 'in_review', 'revision_required'])
            ->get()->getResultArray();

        $fixedVerifs = 0;
        foreach ($staleVerifs as $sv) {
            $this->db->table('profile_verifications')->where('id', $sv['id'])->update([
                'status'      => 'approved',
                'reviewed_by' => $actorId,
                'reviewed_at' => $now,
                'notes'       => 'Rekonsiliasi integritas otomatis oleh Admin Workspace.',
                'updated_at'  => $now,
            ]);
            $fixedVerifs++;
        }

        // 2. Pastikan akun aktif yang tidak punya role aktif diberi fallback 'peserta'
        $noRoleActive = $this->db->query("SELECT u.id FROM users u WHERE u.deleted_at IS NULL AND u.account_status = 'active' AND NOT EXISTS (SELECT 1 FROM user_roles ur WHERE ur.user_id = u.id AND ur.status = 'active')")->getResultArray();
        $userSvc      = new UserManagementService();
        $fixedRoles   = 0;
        foreach ($noRoleActive as $nr) {
            $userSvc->ensureDefaultParticipantRole((int) $nr['id'], $actorId);
            $fixedRoles++;
        }

        // 3. Tautkan asn_profiles.organization_unit_id yang unit_name cocok dengan master OPD
        $fixedOpds = (new OrganizationService())->reconcileAsnUnits($actorId);

        $this->audit->log($actorId, 'access.integrity.reconcile', 'users', 'system', null, compact('fixedVerifs', 'fixedRoles', 'fixedOpds'));

        return redirect()->back()->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Rekonsiliasi Data Selesai',
            'message' => "Berhasil menyelaraskan {$fixedVerifs} antrean verifikasi tertinggal, {$fixedRoles} role akun aktif, dan {$fixedOpds} relasi ASN–OPD.",
            'badge'   => 'Zero Migration Sync',
        ]);
    }
}
