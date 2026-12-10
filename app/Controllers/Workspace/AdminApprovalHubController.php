<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Services\Workspace\ApprovalHubService;

/**
 * Pusat Persetujuan Terpadu (Approval Hub) di Workspace Admin.
 * Hanya menampilkan antrean yang sedang menunggu persetujuan ("waiting approval").
 * Terbatas eksklusif untuk role 'administrator' dan 'super_administrator'.
 */
class AdminApprovalHubController extends BaseController
{
    private ApprovalHubService $hub;

    public function __construct()
    {
        $this->hub = new ApprovalHubService();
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
                redirect()->to(site_url('workspace'))->with('error', 'Akses ditolak: Approval Hub hanya tersedia untuk Administrator dan Super Administrator.')
            );
        }

        return $userId;
    }

    private function isSuperAdmin(): bool
    {
        return in_array('super_administrator', (array) session()->get('roles'), true);
    }

    public function index()
    {
        $this->assertAdminOnly();

        $tab     = trim((string) ($this->request->getGet('tab') ?: 'general'));
        $subType = trim((string) ($this->request->getGet('subtype') ?: ''));
        if (! array_key_exists($tab, ApprovalHubService::TABS)) {
            $tab = 'general';
        }

        $feed = $this->hub->getPendingFeed($tab, $subType);

        return view('main/workspace/pages/admin/approval_hub/index', [
            'pageTitle'       => 'Approval Hub Terpadu | Workspace Admin',
            'breadcrumbTitle' => 'Approval Hub Terpadu',
            'breadcrumbTail'  => [
                ['label' => 'Admin', 'url' => route_to('workspace.admin.home')],
                ['label' => 'Approval Hub', 'url' => ''],
            ],
            'userName'        => (string) (session()->get('name') ?: session()->get('username') ?: 'Administrator'),
            'isSuperAdmin'    => $this->isSuperAdmin(),
            'activeTab'       => $tab,
            'activeSubType'   => $subType,
            'tabs'            => ApprovalHubService::TABS,
            'otherSubtypes'   => ApprovalHubService::OTHER_SUBTYPES,
            'items'           => $feed['items'],
            'counts'          => $feed['counts'],
            'otherCounts'     => $feed['other_counts'],
            'diagnostics'     => $this->hub->getOrphanDiagnostics(),
        ]);
    }

    /**
     * Endpoint JSON untuk Pop-up Gabungan: Profil Akun + Detail Request Approval.
     */
    public function detail(string $key)
    {
        if (session()->get('isLoggedIn') !== true) {
            return $this->response->setStatusCode(401)->setJSON(['success' => false, 'message' => 'Sesi login telah berakhir.']);
        }
        $userId = (int) session()->get('user_id');
        $roles  = (array) session()->get('roles');
        if ($userId < 1 || empty(array_intersect(['administrator', 'super_administrator'], $roles))) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Akses ditolak.']);
        }

        $payload = $this->hub->getDetailPayload($key, $this->isSuperAdmin(), $userId);
        if (! $payload) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Permohonan approval ini sudah diproses atau tidak lagi berstatus menunggu.',
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'data'    => $payload,
        ]);
    }

    public function approve(string $key)
    {
        $actorId = $this->assertAdminOnly();
        $notes   = trim((string) $this->request->getPost('notes'));
        $tab     = trim((string) ($this->request->getPost('return_tab') ?: 'general'));
        $subType = trim((string) ($this->request->getPost('return_subtype') ?: ''));

        try {
            $res = $this->hub->approveItem($key, $actorId, $this->isSuperAdmin(), $notes ?: null);
            return redirect()->to($this->buildRedirectUrl($tab, $subType))->with('ws_status_modal', [
                'type'    => 'success',
                'title'   => $res['title'],
                'message' => $res['message'],
                'badge'   => $res['badge'],
            ]);
        } catch (\Throwable $e) {
            return redirect()->to($this->buildRedirectUrl($tab, $subType))->with('error', $e->getMessage());
        }
    }

    public function reject(string $key)
    {
        $actorId = $this->assertAdminOnly();
        $reason  = trim((string) ($this->request->getPost('reason') ?: $this->request->getPost('notes')));
        $tab     = trim((string) ($this->request->getPost('return_tab') ?: 'general'));
        $subType = trim((string) ($this->request->getPost('return_subtype') ?: ''));

        try {
            $res = $this->hub->rejectItem($key, $actorId, $reason);
            return redirect()->to($this->buildRedirectUrl($tab, $subType))->with('ws_status_modal', [
                'type'    => 'warning',
                'title'   => $res['title'],
                'message' => $res['message'],
                'badge'   => $res['badge'],
            ]);
        } catch (\Throwable $e) {
            return redirect()->to($this->buildRedirectUrl($tab, $subType))->with('error', $e->getMessage());
        }
    }

    public function revision(string $key)
    {
        $actorId = $this->assertAdminOnly();
        $reason  = trim((string) ($this->request->getPost('reason') ?: $this->request->getPost('revision_note')));
        $tab     = trim((string) ($this->request->getPost('return_tab') ?: 'general'));
        $subType = trim((string) ($this->request->getPost('return_subtype') ?: ''));

        try {
            $res = $this->hub->revisionItem($key, $actorId, $reason);
            return redirect()->to($this->buildRedirectUrl($tab, $subType))->with('ws_status_modal', [
                'type'    => 'info',
                'title'   => $res['title'],
                'message' => $res['message'],
                'badge'   => $res['badge'],
            ]);
        } catch (\Throwable $e) {
            return redirect()->to($this->buildRedirectUrl($tab, $subType))->with('error', $e->getMessage());
        }
    }

    public function bulk()
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        $actorId = $this->assertAdminOnly();
        $action  = trim((string) $this->request->getPost('bulk_action'));
        $keys    = array_values(array_filter(array_map('strval', (array) $this->request->getPost('selected_keys'))));
        $note    = trim((string) $this->request->getPost('reason'));
        $tab     = trim((string) ($this->request->getPost('return_tab') ?: 'general'));
        $subType = trim((string) ($this->request->getPost('return_subtype') ?: ''));

        if ($keys === [] || ! in_array($action, ['approve', 'reject'], true)) {
            return redirect()->to($this->buildRedirectUrl($tab, $subType))->with('error', 'Pilih minimal satu permohonan menunggu dan tindakan massal yang valid.');
        }

        $res  = $this->hub->bulkDecide($keys, $action, $actorId, $this->isSuperAdmin(), $note);
        $verb = $action === 'approve' ? 'disetujui' : 'ditolak';

        if ($res['ok'] === 0 && $res['failed'] > 0) {
            return redirect()->to($this->buildRedirectUrl($tab, $subType))->with('error', 'Gagal memproses: ' . implode(' | ', array_slice($res['errors'], 0, 3)));
        }

        return redirect()->to($this->buildRedirectUrl($tab, $subType))->with('ws_status_modal', [
            'type'    => $action === 'approve' ? 'success' : 'warning',
            'title'   => 'Aksi Massal Approval Hub Selesai',
            'message' => "{$res['ok']} permohonan berhasil {$verb} dan langsung dikeluarkan dari daftar menunggu." . ($res['failed'] > 0 ? " ({$res['failed']} gagal/dilewati)" : ''),
            'badge'   => 'Bulk ' . ($action === 'approve' ? 'Approve' : 'Reject'),
        ]);
    }

    /**
     * Normalisasi & bersihkan data dummy/yatim pada Verifikasi Peran Pengadaan PBJ dan antrean approval.
     */
    public function normalizeOrphans()
    {
        $actorId = $this->assertAdminOnly();
        $tab     = trim((string) ($this->request->getPost('return_tab') ?: 'general'));
        $subType = trim((string) ($this->request->getPost('return_subtype') ?: ''));
        $redirectTo = $this->request->getPost('return_to') === 'procurement'
            ? route_to('workspace.admin.access.procurement')
            : $this->buildRedirectUrl($tab, $subType);

        try {
            $res = $this->hub->normalizeAndCleanOrphans($actorId);
            $procTotal = (int) ($res['procurement_removed'] + $res['procurement_dupes_removed']);
            $msg = $res['total_cleaned'] > 0
                ? "Berhasil membersihkan {$res['total_cleaned']} data yatim/dummy: Peran Pengadaan PBJ tanpa user/duplikat ({$procTotal}), Tiket Approval yatim ({$res['approval_orphans_removed']}), Antrean Profil/Role yatim ({$res['profile_orphans_removed']}), Kelas/Event yatim ({$res['enrollment_orphans_removed']}), & Sinkronisasi Verifikasi ({$res['stale_verifs_synced']})."
                : 'Seluruh data Peran Pengadaan PBJ dan antrean approval sudah bersih dan cocok dengan user aktif (0 data dummy/yatim ditemukan).';

            return redirect()->to($redirectTo)->with('ws_status_modal', [
                'type'    => 'success',
                'title'   => 'Normalisasi & Pembersihan Selesai',
                'message' => $msg,
                'badge'   => $res['total_cleaned'] . ' Dibersihkan',
            ]);
        } catch (\Throwable $e) {
            return redirect()->to($redirectTo)->with('error', 'Gagal menormalisasi data: ' . $e->getMessage());
        }
    }

    private function buildRedirectUrl(string $tab, string $subType = ''): string
    {
        $base   = route_to('workspace.admin.approval-hub');
        $params = [];
        if ($tab !== '' && $tab !== 'general') {
            $params['tab'] = $tab;
        }
        if ($tab === 'others' && $subType !== '') {
            $params['subtype'] = $subType;
        }

        return $params !== [] ? ($base . '?' . http_build_query($params)) : $base;
    }
}
