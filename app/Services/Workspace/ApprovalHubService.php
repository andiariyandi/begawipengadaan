<?php

namespace App\Services\Workspace;

use App\Models\ApprovalModel;
use App\Services\Admin\ProcurementRoleService;
use App\Services\Admin\ProfileChangeRequestService;
use App\Services\Admin\ProfileVerificationService;
use App\Services\Admin\RoleRequestService;
use App\Services\Admin\UserManagementService;
use App\Services\AuditService;
use App\Services\CertificateGenerator;
use App\Services\Communication\CommunicationService;
use App\Services\Communication\EventRegistrationStatus;
use App\Services\NotificationService;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Approval Hub Terpadu Workspace (Zero Schema-Drift / Tanpa Migrasi).
 *
 * Mengonsolidasikan SELURUH antrean yang masih menunggu persetujuan admin ("waiting approval"):
 *  - class_enrollment : Pendaftaran peserta kelas (enrollments.status pending/waiting/submitted)
 *  - user_registration: User baru & verifikasi profil akun (users pending + profile_verifications pending/in_review)
 *  - class_certificate: Sertifikat kelas menunggu persetujuan / siap terbit
 *  - profile_change   : Permohonan perubahan data profil pengguna
 *  - others           : Approval lainnya (Peran Pengadaan PBJ, Permohonan Role, Waitlist Event, Sertifikat Event, & antrean approvals sistem lain)
 *
 * Begitu diproses (Disetujui / Ditolak / Revisi / Terbit), item otomatis keluar dari daftar.
 */
class ApprovalHubService
{
    public const TABS = [
        'general'          => ['label' => 'General (Semua)',   'icon' => 'solar:widget-4-bold-duotone',              'tone' => 'primary'],
        'class_enrollment' => ['label' => 'Pendaftaran Kelas', 'icon' => 'solar:square-academic-cap-bold-duotone',   'tone' => 'indigo'],
        'user_registration'=> ['label' => 'User Baru',         'icon' => 'solar:user-plus-bold-duotone',             'tone' => 'amber'],
        'class_certificate'=> ['label' => 'Sertifikat Kelas',  'icon' => 'solar:diploma-verified-bold-duotone',      'tone' => 'emerald'],
        'event_certificate'=> ['label' => 'Sertifikat Event',  'icon' => 'solar:medal-ribbon-star-bold-duotone',   'tone' => 'emerald'],
        'procurement_role' => ['label' => 'Peran Pengadaan',   'icon' => 'solar:briefcase-bold-duotone',             'tone' => 'amber'],
        'profile_change'   => ['label' => 'Perubahan Profil',  'icon' => 'solar:user-id-bold-duotone',               'tone' => 'sky'],
        'others'           => ['label' => 'Approval Lainnya',  'icon' => 'solar:checklist-minimalistic-bold-duotone','tone' => 'rose'],
    ];

    public const OTHER_SUBTYPES = [
        'role_request'     => 'Permohonan Role Akses',
        'event_waitlist'   => 'Waitlist Event PBJ',
        'generic_approval' => 'Antrean Sistem Lainnya',
    ];

    private ConnectionInterface $db;
    private AuditService $audit;

    public function __construct(?ConnectionInterface $db = null, ?AuditService $audit = null)
    {
        $this->db    = $db ?? db_connect();
        $this->audit = $audit ?? new AuditService();
    }

    /**
     * Hitung ringkas total waiting approval untuk badge sidebar / KPI.
     *
     * @return array<string, int>
     */
    public function getPendingCounts(): array
    {
        $feed = $this->getPendingFeed('general');
        return $feed['counts'];
    }

    /**
     * Ambil daftar antrean waiting approval untuk tab tertentu beserta hitungan per tab.
     *
     * @return array{items: list<array<string, mixed>>, counts: array<string, int>, other_counts: array<string, int>}
     */
    public function getPendingFeed(string $tab = 'general', string $subType = ''): array
    {
        if (! array_key_exists($tab, self::TABS)) {
            $tab = 'general';
        }

        $all = array_merge(
            $this->fetchUserRegistrations(),
            $this->fetchClassEnrollments(),
            $this->fetchClassCertificates(),
            $this->fetchProfileChanges(),
            $this->fetchRoleRequests(),
            $this->fetchProcurementRoles(),
            $this->fetchEventWaitlists(),
            $this->fetchEventCertificates(),
            $this->fetchGenericApprovals()
        );

        usort($all, static function (array $a, array $b): int {
            return ($b['sort_ts'] ?? 0) <=> ($a['sort_ts'] ?? 0);
        });

        $counts = array_fill_keys(array_keys(self::TABS), 0);
        $otherCounts = array_fill_keys(array_keys(self::OTHER_SUBTYPES), 0);

        foreach ($all as $row) {
            $counts['general']++;
            $t = (string) ($row['tab'] ?? 'others');
            if (isset($counts[$t])) {
                $counts[$t]++;
            }
            if ($t === 'others') {
                $st = (string) ($row['subtype'] ?? 'generic_approval');
                $otherCounts[$st] = ($otherCounts[$st] ?? 0) + 1;
            }
        }

        $filtered = $all;
        if ($tab !== 'general') {
            $filtered = array_values(array_filter($all, static fn (array $r): bool => ($r['tab'] ?? '') === $tab));
        }
        if ($tab === 'others' && $subType !== '' && array_key_exists($subType, self::OTHER_SUBTYPES)) {
            $filtered = array_values(array_filter($filtered, static fn (array $r): bool => ($r['subtype'] ?? '') === $subType));
        }

        return [
            'items'        => $filtered,
            'counts'       => $counts,
            'other_counts' => $otherCounts,
        ];
    }

    /**
     * Ambil payload detail gabungan untuk modal popup klik nama:
     * Profil Akun + Detail Spesifik Request Approval + Aksi yang didukung.
     *
     * @return array<string, mixed>|null
     */
    public function getDetailPayload(string $itemKey, bool $isSuperAdmin = false, ?int $actorId = null): ?array
    {
        $parsed = $this->parseKey($itemKey);
        if (! $parsed) {
            return null;
        }
        [$type, $id] = $parsed;

        $feed = $this->getPendingFeed('general');
        $matched = null;
        foreach ($feed['items'] as $item) {
            if (($item['key'] ?? '') === $itemKey) {
                $matched = $item;
                break;
            }
        }
        if (! $matched) {
            return null;
        }

        $userId  = (int) ($matched['user_id'] ?? 0);
        $profile = $userId > 0 ? $this->buildUserProfileSnapshot($userId) : null;
        $detail  = $this->buildRequestDetailContext($type, $id, $matched, $isSuperAdmin, $actorId ?? 0);

        return [
            'item'    => $matched,
            'profile' => $profile,
            'request' => $detail,
        ];
    }

    /**
     * Eksekusi persetujuan untuk item key kanonik.
     *
     * @return array{title: string, message: string, badge: string}
     */
    public function approveItem(string $itemKey, int $actorId, bool $isSuperAdmin, ?string $notes = null): array
    {
        $parsed = $this->parseKey($itemKey);
        if (! $parsed) {
            throw new \InvalidArgumentException('Kunci item approval tidak valid.');
        }
        [$type, $id] = $parsed;
        $now = date('Y-m-d H:i:s');
        $cleanNotes = trim((string) $notes) ?: 'Disetujui oleh Administrator melalui Approval Hub.';

        switch ($type) {
            case 'user_registration':
                if (! $isSuperAdmin && $id === $actorId) {
                    throw new \RuntimeException('Anti Self-Approval: Anda tidak dapat menyetujui akun Anda sendiri.');
                }
                $pvRow = $this->db->table('profile_verifications')
                    ->where('user_id', $id)
                    ->whereIn('status', ['pending', 'in_review', 'revision_required'])
                    ->orderBy('id', 'DESC')
                    ->get()->getRowArray();

                if ($pvRow) {
                    (new ProfileVerificationService())->approve((int) $pvRow['id'], $actorId, $cleanNotes);
                } else {
                    (new UserManagementService())->activate($id, $actorId, $cleanNotes);
                }
                $this->closePendingApprovals(['user_registration', 'profile_verification'], $id, 'approved', $actorId, $cleanNotes);
                return [
                    'title'   => 'Akun Pengguna Disetujui',
                    'message' => 'Akun pengguna baru berhasil diverifikasi dan diaktifkan.',
                    'badge'   => 'Akun Aktif',
                ];

            case 'class_enrollment':
                $enr = $this->db->table('enrollments e')
                    ->select('e.*, lc.name AS class_name, u.name AS user_name')
                    ->join('learning_classes lc', 'lc.id = e.class_id', 'inner')
                    ->join('users u', 'u.id = e.user_id', 'inner')
                    ->where('e.id', $id)
                    ->whereIn('e.status', ['pending', 'waiting', 'submitted'])
                    ->get()->getRowArray();
                if (! $enr) {
                    throw new \RuntimeException('Pendaftaran kelas tidak ditemukan atau sudah diproses.');
                }
                $this->db->table('enrollments')->where('id', $id)->update([
                    'status'       => 'active',
                    'activated_at' => $enr['activated_at'] ?? $now,
                    'cancelled_at' => null,
                    'withdrawn_at' => null,
                    'updated_at'   => $now,
                ]);
                $this->audit->log($actorId, 'learning.enrollment.approve', 'enrollments', 'enrollment', $id, ['class_id' => $enr['class_id'], 'notes' => $cleanNotes]);
                $this->notifySafe((int) $enr['user_id'], 'enrollment_approved', 'Pendaftaran Kelas Disetujui', 'Pendaftaran Anda pada kelas "' . ($enr['class_name'] ?? 'Pelatihan') . '" telah disetujui Administrator. Anda dapat mulai belajar.', ['url' => site_url('workspace/peserta/kelas-saya')]);
                return [
                    'title'   => 'Pendaftaran Kelas Disetujui',
                    'message' => 'Peserta ' . ($enr['user_name'] ?? '') . ' telah diaktifkan di kelas ' . ($enr['class_name'] ?? '') . '.',
                    'badge'   => 'Peserta Aktif',
                ];

            case 'class_certificate':
                $enr = $this->db->table('enrollments e')
                    ->select('e.*, lc.name AS class_name, u.name AS user_name')
                    ->join('learning_classes lc', 'lc.id = e.class_id', 'inner')
                    ->join('users u', 'u.id = e.user_id', 'inner')
                    ->where('e.id', $id)
                    ->get()->getRowArray();
                if (! $enr) {
                    throw new \RuntimeException('Data kepesertaan kelas untuk sertifikat tidak ditemukan.');
                }
                $certNumber = $this->issueOrSyncCertificate('learning_enrollment', $id, $actorId, $cleanNotes);
                return [
                    'title'   => 'Sertifikat Kelas Disetujui & Terbit',
                    'message' => 'Sertifikat kelulusan kelas untuk ' . ($enr['user_name'] ?? 'Peserta') . ' berhasil diterbitkan (' . $certNumber . ').',
                    'badge'   => $certNumber,
                ];

            case 'event_certificate':
                $er = $this->db->table('event_registrations er')
                    ->select('er.*, ev.title AS event_title, u.name AS user_name')
                    ->join('events ev', 'ev.id = er.event_id', 'inner')
                    ->join('users u', 'u.id = er.user_id', 'inner')
                    ->where('er.id', $id)
                    ->get()->getRowArray();
                if (! $er) {
                    throw new \RuntimeException('Data registrasi event untuk sertifikat tidak ditemukan.');
                }
                $certNumber = $this->issueOrSyncCertificate('event_registration', $id, $actorId, $cleanNotes);
                return [
                    'title'   => 'Sertifikat Event Disetujui & Terbit',
                    'message' => 'Sertifikat event untuk ' . ($er['user_name'] ?? 'Peserta') . ' berhasil diterbitkan (' . $certNumber . ').',
                    'badge'   => $certNumber,
                ];

            case 'profile_change':
                $ok = (new ProfileChangeRequestService())->approve($id, $actorId, $cleanNotes);
                if (! $ok) {
                    throw new \RuntimeException('Permohonan perubahan profil tidak ditemukan atau sudah diproses.');
                }
                return [
                    'title'   => 'Perubahan Profil Disetujui',
                    'message' => 'Data profil baru telah diterapkan ke akun pengguna secara atomik.',
                    'badge'   => 'Profil Diperbarui',
                ];

            case 'role_request':
                $rr = $this->db->table('role_requests')->where('id', $id)->get()->getRowArray();
                if (! $rr || ! in_array($rr['status'] ?? '', ['submitted', 'in_review'], true)) {
                    throw new \RuntimeException('Permohonan role tidak ditemukan atau sudah diproses.');
                }
                if (! $isSuperAdmin && (int) $rr['user_id'] === $actorId) {
                    throw new \RuntimeException('Anti Self-Approval: Tidak dapat menyetujui permohonan role milik Anda sendiri.');
                }
                (new RoleRequestService())->approve($id, $actorId, $cleanNotes);
                return [
                    'title'   => 'Permohonan Role Disetujui',
                    'message' => 'Peran akses tambahan telah diberikan secara aktif kepada pengguna.',
                    'badge'   => 'Role Aktif',
                ];

            case 'procurement_role':
                $upr = $this->db->table('user_procurement_roles upr')
                    ->select('upr.*, pr.name AS role_name, u.name AS user_name')
                    ->join('procurement_roles pr', 'pr.id = upr.procurement_role_id', 'left')
                    ->join('users u', 'u.id = upr.user_id', 'left')
                    ->where('upr.id', $id)
                    ->where('upr.verification_status', 'pending')
                    ->get()->getRowArray();
                if (! $upr) {
                    throw new \RuntimeException('Penugasan peran pengadaan tidak ditemukan atau sudah diverifikasi.');
                }
                (new ProcurementRoleService())->verify($id, 'verified', $actorId);
                $this->notifySafe((int) $upr['user_id'], 'procurement_role_verified', 'Peran Pengadaan Diverifikasi', 'Peran pengadaan Anda sebagai "' . ($upr['role_name'] ?? 'PBJ') . '" telah diverifikasi oleh Administrator.', ['url' => site_url('workspace/profil/peran-pengadaan')]);
                return [
                    'title'   => 'Peran Pengadaan Diverifikasi',
                    'message' => 'Peran ' . ($upr['role_name'] ?? '') . ' untuk ' . ($upr['user_name'] ?? 'pengguna') . ' telah berstatus Terverifikasi.',
                    'badge'   => 'Terverifikasi',
                ];

            case 'event_waitlist':
                $reg = $this->db->table('event_registrations er')
                    ->select('er.*, ev.title AS event_title, COALESCE(u.name, er.guest_name) AS user_name')
                    ->join('events ev', 'ev.id = er.event_id', 'inner')
                    ->join('users u', 'u.id = er.user_id', 'left')
                    ->where('er.id', $id)
                    ->whereIn('er.status', EventRegistrationStatus::PENDING_RAW)
                    ->get()->getRowArray();
                if (! $reg) {
                    throw new \RuntimeException('Antrean waitlist event tidak ditemukan atau sudah diproses.');
                }
                (new CommunicationService($this->db))->updateRegistrationStatus($id, 'registered', $actorId, $cleanNotes);
                return [
                    'title'   => 'Peserta Waitlist Disetujui',
                    'message' => (($reg['user_name'] ?? '') ?: 'Peserta') . ' dipromosikan ke status Terdaftar pada event ' . ($reg['event_title'] ?? '') . '.',
                    'badge'   => 'Terdaftar Event',
                ];

            case 'generic_approval':
                $apModel = new ApprovalModel();
                $ap = $apModel->find($id);
                if (! $ap || ($ap['status'] ?? '') !== 'pending') {
                    throw new \RuntimeException('Permohonan sistem tidak ditemukan atau sudah diproses.');
                }
                if (! $isSuperAdmin && (int) ($ap['requested_by'] ?? 0) === $actorId) {
                    throw new \RuntimeException('Anti Self-Approval: Tidak dapat menyetujui permohonan milik Anda sendiri.');
                }
                $apModel->markApproved($id, $actorId, $cleanNotes);
                $this->audit->log($actorId, 'approval.hub.approve', 'approvals', 'approval', $id, ['notes' => $cleanNotes]);
                return [
                    'title'   => 'Permohonan Sistem Disetujui',
                    'message' => 'Antrean persetujuan #' . $id . ' berhasil disetujui.',
                    'badge'   => 'Approved',
                ];
        }

        throw new \InvalidArgumentException('Tipe approval tidak dikenali.');
    }

    /**
     * Eksekusi penolakan untuk item key kanonik. Item otomatis hilang dari antrean waiting approval.
     *
     * @return array{title: string, message: string, badge: string}
     */
    public function rejectItem(string $itemKey, int $actorId, string $reason): array
    {
        $parsed = $this->parseKey($itemKey);
        if (! $parsed) {
            throw new \InvalidArgumentException('Kunci item approval tidak valid.');
        }
        [$type, $id] = $parsed;
        $cleanReason = trim($reason) ?: 'Ditolak oleh Administrator melalui Approval Hub.';
        $now = date('Y-m-d H:i:s');

        switch ($type) {
            case 'user_registration':
                $pvRow = $this->db->table('profile_verifications')
                    ->where('user_id', $id)
                    ->whereIn('status', ['pending', 'in_review', 'revision_required'])
                    ->orderBy('id', 'DESC')
                    ->get()->getRowArray();
                if ($pvRow) {
                    (new ProfileVerificationService())->reject((int) $pvRow['id'], $cleanReason, $actorId);
                } else {
                    (new UserManagementService())->reject($id, $cleanReason, $actorId);
                }
                $this->closePendingApprovals(['user_registration', 'profile_verification'], $id, 'rejected', $actorId, $cleanReason);
                return ['title' => 'Pengajuan Akun Ditolak', 'message' => 'Status akun ditolak dan dikeluarkan dari antrean menunggu.', 'badge' => 'Ditolak'];

            case 'class_enrollment':
                $enr = $this->db->table('enrollments e')
                    ->select('e.*, lc.name AS class_name')
                    ->join('learning_classes lc', 'lc.id = e.class_id', 'left')
                    ->where('e.id', $id)
                    ->whereIn('e.status', ['pending', 'waiting', 'submitted'])
                    ->get()->getRowArray();
                if (! $enr) {
                    throw new \RuntimeException('Pendaftaran kelas tidak ditemukan atau sudah diproses.');
                }
                $this->db->table('enrollments')->where('id', $id)->update([
                    'status'       => 'cancelled',
                    'cancelled_at' => $now,
                    'activated_at' => null,
                    'updated_at'   => $now,
                ]);
                $this->audit->log($actorId, 'learning.enrollment.reject', 'enrollments', 'enrollment', $id, ['reason' => $cleanReason]);
                $this->notifySafe((int) $enr['user_id'], 'enrollment_rejected', 'Pendaftaran Kelas Ditolak', 'Mohon maaf, pendaftaran kelas "' . ($enr['class_name'] ?? 'Pelatihan') . '" belum dapat disetujui. Alasan: ' . $cleanReason, ['url' => site_url('workspace/peserta/kelas-saya')]);
                return ['title' => 'Pendaftaran Kelas Ditolak', 'message' => 'Pendaftaran peserta pada kelas dibatalkan dan dikeluarkan dari antrean.', 'badge' => 'Ditolak'];

            case 'class_certificate':
            case 'event_certificate':
                $isEvent = $type === 'event_certificate';
                $tag     = $isEvent ? '[source:event_registration] ' : '[source:learning_enrollment] ';
                $pendingRows = $this->db->table('approvals')
                    ->where('resource_type', 'certificate')
                    ->where('resource_id', $id)
                    ->where('status', 'pending')
                    ->get()->getResultArray();
                $apModel = new ApprovalModel();
                if ($pendingRows !== []) {
                    foreach ($pendingRows as $pr) {
                        $apModel->markRejected((int) $pr['id'], $actorId, $cleanReason);
                    }
                } else {
                    $ownerId = 0;
                    if ($isEvent) {
                        $r = $this->db->table('event_registrations')->select('user_id')->where('id', $id)->get()->getRowArray();
                        $ownerId = (int) ($r['user_id'] ?? 0);
                    } else {
                        $r = $this->db->table('enrollments')->select('user_id')->where('id', $id)->get()->getRowArray();
                        $ownerId = (int) ($r['user_id'] ?? 0);
                    }
                    $this->db->table('approvals')->insert([
                        'resource_type'    => 'certificate',
                        'resource_id'      => $id,
                        'requested_action' => 'issue_certificate',
                        'status'           => 'rejected',
                        'requested_by'     => $ownerId ?: $actorId,
                        'reviewed_by'      => $actorId,
                        'reason'           => $cleanReason,
                        'notes'            => $tag . 'Ditolak dari Approval Hub.',
                        'reviewed_at'      => $now,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                }
                $this->audit->log($actorId, 'certificate.approval.reject', 'approvals', 'certificate', $id, ['type' => $type, 'reason' => $cleanReason]);
                return ['title' => 'Penerbitan Sertifikat Ditolak', 'message' => 'Permohonan sertifikat ditandai ditolak dan keluar dari daftar menunggu.', 'badge' => 'Ditolak'];

            case 'profile_change':
                (new ProfileChangeRequestService())->reject($id, $cleanReason, $actorId);
                return ['title' => 'Perubahan Profil Ditolak', 'message' => 'Permohonan perubahan profil ditolak dan dikeluarkan dari antrean.', 'badge' => 'Ditolak'];

            case 'role_request':
                (new RoleRequestService())->reject($id, $cleanReason, $actorId);
                return ['title' => 'Permohonan Role Ditolak', 'message' => 'Permohonan peran tambahan ditolak.', 'badge' => 'Ditolak'];

            case 'procurement_role':
                $upr = $this->db->table('user_procurement_roles')->where('id', $id)->get()->getRowArray();
                (new ProcurementRoleService())->verify($id, 'rejected', $actorId);
                if ($upr) {
                    $this->notifySafe((int) $upr['user_id'], 'procurement_role_rejected', 'Verifikasi Peran Pengadaan Ditolak', 'Pengajuan peran pengadaan Anda belum disetujui. Alasan: ' . $cleanReason, ['url' => site_url('workspace/profil/peran-pengadaan')]);
                }
                return ['title' => 'Peran Pengadaan Ditolak', 'message' => 'Verifikasi peran pengadaan ditolak.', 'badge' => 'Ditolak'];

            case 'event_waitlist':
                (new CommunicationService($this->db))->updateRegistrationStatus($id, 'no_show', $actorId, $cleanReason);
                return ['title' => 'Waitlist Event Ditolak', 'message' => 'Antrean event ditolak dan dikeluarkan dari daftar.', 'badge' => 'Ditolak'];

            case 'generic_approval':
                (new ApprovalModel())->markRejected($id, $actorId, $cleanReason);
                $this->audit->log($actorId, 'approval.hub.reject', 'approvals', 'approval', $id, ['reason' => $cleanReason]);
                return ['title' => 'Permohonan Sistem Ditolak', 'message' => 'Antrean #' . $id . ' ditandai ditolak.', 'badge' => 'Ditolak'];
        }

        throw new \InvalidArgumentException('Tipe approval tidak dikenali.');
    }

    /**
     * Minta revisi (khusus User Baru, Perubahan Profil, Permohonan Role).
     *
     * @return array{title: string, message: string, badge: string}
     */
    public function revisionItem(string $itemKey, int $actorId, string $reason): array
    {
        $parsed = $this->parseKey($itemKey);
        if (! $parsed) {
            throw new \InvalidArgumentException('Kunci item approval tidak valid.');
        }
        [$type, $id] = $parsed;
        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw new \InvalidArgumentException('Catatan perbaikan / revisi wajib diisi.');
        }
        $now = date('Y-m-d H:i:s');

        switch ($type) {
            case 'user_registration':
                $pvRow = $this->db->table('profile_verifications')
                    ->where('user_id', $id)
                    ->whereIn('status', ['pending', 'in_review'])
                    ->orderBy('id', 'DESC')
                    ->get()->getRowArray();
                if ($pvRow) {
                    (new ProfileVerificationService())->requestRevision((int) $pvRow['id'], $cleanReason, $actorId);
                } else {
                    (new UserManagementService())->updateStatus($id, 'revision_required', $actorId, $cleanReason);
                    $this->notifySafe($id, 'account_revision', 'Data Profil Akun Perlu Dilengkapi', 'Administrator meminta perbaikan/kelengkapan data akun Anda: ' . $cleanReason, ['url' => site_url('workspace/profil')]);
                }
                return ['title' => 'Permintaan Revisi Akun Terkirim', 'message' => 'Akun ditandai Perlu Revisi hingga pengguna mengirim ulang perbaikannya.', 'badge' => 'Revisi'];

            case 'profile_change':
                (new ProfileChangeRequestService())->requestRevision($id, $cleanReason, $actorId);
                return ['title' => 'Permintaan Revisi Profil Terkirim', 'message' => 'Permohonan dikembalikan ke pengguna untuk revisi.', 'badge' => 'Revisi'];

            case 'role_request':
                (new RoleRequestService())->requestRevision($id, $cleanReason, $actorId);
                return ['title' => 'Permintaan Revisi Role Terkirim', 'message' => 'Pengajuan role dikembalikan ke pemohon untuk revisi.', 'badge' => 'Revisi'];
        }

        throw new \InvalidArgumentException('Permintaan revisi tidak didukung untuk jenis persetujuan ini.');
    }

    /**
     * Eksekusi massal untuk checklist pada Approval Hub.
     *
     * @param list<string> $keys
     * @return array{ok: int, failed: int, errors: list<string>}
     */
    public function bulkDecide(array $keys, string $action, int $actorId, bool $isSuperAdmin, string $note = ''): array
    {
        $ok     = 0;
        $failed = 0;
        $errors = [];

        foreach (array_values(array_unique($keys)) as $key) {
            try {
                if ($action === 'approve') {
                    $this->approveItem($key, $actorId, $isSuperAdmin, $note ?: null);
                } elseif ($action === 'reject') {
                    $this->rejectItem($key, $actorId, $note ?: 'Ditolak massal oleh Administrator.');
                }
                $ok++;
            } catch (\Throwable $e) {
                $failed++;
                $errors[] = $key . ': ' . $e->getMessage();
            }
        }

        return compact('ok', 'failed', 'errors');
    }

    // =========================================================================
    // DATA COLLECTORS (STRICT WAITING-ONLY)
    // =========================================================================

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchUserRegistrations(): array
    {
        $rowsByUser = [];

        // 1. Baris pending di profile_verifications yang user-nya belum aktif & tidak terhapus
        $pvRows = $this->db->table('profile_verifications pv')
            ->select("pv.id AS pv_id, pv.verification_type, pv.status AS pv_status, pv.notes AS pv_notes, pv.created_at AS req_created_at,
                      u.id AS user_id, u.name, u.username, u.email, u.phone, u.profile_type, u.account_status, u.created_at AS user_created_at,
                      asn.employee_identifier AS nip, COALESCE(ou.name, asn.unit_name, prov.business_name, acad.institution_name, pub.organization_name) AS org_name")
            ->join('users u', 'u.id = pv.user_id', 'inner')
            ->join('asn_profiles asn', 'asn.user_id = u.id', 'left')
            ->join('organization_units ou', 'ou.id = asn.organization_unit_id', 'left')
            ->join('provider_profiles prov', 'prov.user_id = u.id', 'left')
            ->join('academic_profiles acad', 'acad.user_id = u.id', 'left')
            ->join('public_profiles pub', 'pub.user_id = u.id', 'left')
            ->where('u.deleted_at IS NULL', null, false)
            ->whereIn('pv.status', ['pending', 'in_review'])
            ->where('u.account_status !=', 'active')
            ->orderBy('pv.created_at', 'DESC')
            ->get()->getResultArray();

        foreach ($pvRows as $r) {
            $uid = (int) $r['user_id'];
            if (isset($rowsByUser[$uid])) {
                continue;
            }
            $rowsByUser[$uid] = $this->formatUserRegistrationItem($r);
        }

        // 2. Akun baru pending di tabel users yang belum tercatat di profile_verifications pending
        $uRows = $this->db->table('users u')
            ->select("u.id AS user_id, u.name, u.username, u.email, u.phone, u.profile_type, u.account_status, u.created_at AS req_created_at, u.created_at AS user_created_at,
                      asn.employee_identifier AS nip, COALESCE(ou.name, asn.unit_name, prov.business_name, acad.institution_name, pub.organization_name) AS org_name")
            ->join('asn_profiles asn', 'asn.user_id = u.id', 'left')
            ->join('organization_units ou', 'ou.id = asn.organization_unit_id', 'left')
            ->join('provider_profiles prov', 'prov.user_id = u.id', 'left')
            ->join('academic_profiles acad', 'acad.user_id = u.id', 'left')
            ->join('public_profiles pub', 'pub.user_id = u.id', 'left')
            ->where('u.deleted_at IS NULL', null, false)
            ->whereIn('u.account_status', ['pending_approval', 'pending_verification', 'submitted'])
            ->orderBy('u.created_at', 'DESC')
            ->get()->getResultArray();

        foreach ($uRows as $r) {
            $uid = (int) $r['user_id'];
            if (isset($rowsByUser[$uid])) {
                continue;
            }
            $r['pv_id']             = null;
            $r['verification_type'] = 'account_registration';
            $r['pv_status']         = $r['account_status'];
            $rowsByUser[$uid]       = $this->formatUserRegistrationItem($r);
        }

        return array_values($rowsByUser);
    }

    /**
     * @param array<string, mixed> $r
     * @return array<string, mixed>
     */
    private function formatUserRegistrationItem(array $r): array
    {
        $uid       = (int) $r['user_id'];
        $createdAt = (string) ($r['req_created_at'] ?: $r['user_created_at'] ?: date('Y-m-d H:i:s'));
        $ptype     = strtoupper((string) ($r['profile_type'] ?: 'PUBLIC'));
        $org       = trim((string) ($r['org_name'] ?? ''));
        $summary   = 'Registrasi ' . $ptype . ($org !== '' ? ' · ' . $org : '');

        return [
            'key'             => 'user_registration__' . $uid,
            'tab'             => 'user_registration',
            'subtype'         => 'user_registration',
            'type_label'      => 'User Baru & Verifikasi Akun',
            'badge_tone'      => 'warning',
            'user_id'         => $uid,
            'user_name'       => (string) ($r['name'] ?: $r['username'] ?: 'Pengguna #' . $uid),
            'user_email'      => (string) ($r['email'] ?: '-'),
            'user_sub'        => $ptype . (! empty($r['nip']) ? ' · NIP ' . $r['nip'] : ''),
            'summary'         => $summary,
            'status_label'    => 'Menunggu Verifikasi',
            'created_at'      => $createdAt,
            'sort_ts'         => strtotime($createdAt) ?: time(),
            'can_revision'    => true,
            'approve_label'   => 'Setujui & Aktifkan',
            'meta'            => [
                'pv_id'             => $r['pv_id'] ?? null,
                'verification_type' => $r['verification_type'] ?? 'account_registration',
                'pv_notes'          => $r['pv_notes'] ?? null,
                'org_name'          => $org,
                'account_status'    => $r['account_status'] ?? 'pending_verification',
            ],
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchClassEnrollments(): array
    {
        $rows = $this->db->table('enrollments e')
            ->select("e.id, e.class_id, e.user_id, e.status, e.enrolled_at, e.created_at,
                      lc.name AS class_name, lc.code AS class_code, lc.learning_method, lc.start_at, lc.end_at,
                      co.title AS course_title, pr.title AS program_title,
                      u.name AS user_name, u.username, u.email, u.profile_type")
            ->join('learning_classes lc', 'lc.id = e.class_id', 'inner')
            ->join('courses co', 'co.id = lc.course_id', 'left')
            ->join('programs pr', 'pr.id = co.program_id', 'left')
            ->join('users u', 'u.id = e.user_id', 'inner')
            ->where('lc.deleted_at IS NULL', null, false)
            ->where('u.deleted_at IS NULL', null, false)
            ->whereIn('e.status', ['pending', 'waiting', 'submitted'])
            ->orderBy('e.created_at', 'DESC')
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $id        = (int) $r['id'];
            $createdAt = (string) ($r['enrolled_at'] ?: $r['created_at'] ?: date('Y-m-d H:i:s'));
            $out[]     = [
                'key'           => 'class_enrollment__' . $id,
                'tab'           => 'class_enrollment',
                'subtype'       => 'class_enrollment',
                'type_label'    => 'Pendaftaran Kelas',
                'badge_tone'    => 'primary',
                'user_id'       => (int) $r['user_id'],
                'user_name'     => (string) ($r['user_name'] ?: $r['username']),
                'user_email'    => (string) ($r['email'] ?: '-'),
                'user_sub'      => strtoupper((string) ($r['profile_type'] ?: 'PUBLIC')),
                'summary'       => 'Kelas: ' . ($r['class_name'] ?: '-') . (! empty($r['class_code']) ? ' (' . $r['class_code'] . ')' : ''),
                'status_label'  => 'Menunggu Aktivasi Kelas',
                'created_at'    => $createdAt,
                'sort_ts'       => strtotime($createdAt) ?: time(),
                'can_revision'  => false,
                'approve_label' => 'Aktifkan Peserta',
                'meta'          => $r,
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchClassCertificates(): array
    {
        $byEnrollment = [];

        // A. Antrean formal di approvals (resource_type=certificate, pending) untuk enrollment yang valid
        $apRows = $this->db->table('approvals a')
            ->select("a.id AS approval_id, a.resource_id AS enrollment_id, a.notes AS approval_notes, a.created_at AS req_created_at,
                      e.class_id, e.user_id, e.status AS enr_status, e.final_score, e.completed_at, e.passed_at, e.certificate_eligible_at,
                      lc.name AS class_name, lc.code AS class_code, co.title AS course_title,
                      u.name AS user_name, u.username, u.email, u.profile_type")
            ->join('enrollments e', 'e.id = a.resource_id', 'inner')
            ->join('learning_classes lc', 'lc.id = e.class_id', 'inner')
            ->join('courses co', 'co.id = lc.course_id', 'left')
            ->join('users u', 'u.id = e.user_id', 'inner')
            ->where('a.resource_type', 'certificate')
            ->where('a.requested_action', 'issue_certificate')
            ->where('a.status', 'pending')
            ->where('lc.deleted_at IS NULL', null, false)
            ->where('u.deleted_at IS NULL', null, false)
            ->where("(a.notes IS NULL OR a.notes NOT LIKE '%[source:event_registration]%')", null, false)
            ->where("NOT EXISTS (SELECT 1 FROM certificates c WHERE c.source_type = 'learning_enrollment' AND c.source_id = e.id AND c.status = 'issued')", null, false)
            ->orderBy('a.created_at', 'DESC')
            ->get()->getResultArray();

        foreach ($apRows as $r) {
            $eid = (int) $r['enrollment_id'];
            if (isset($byEnrollment[$eid])) {
                continue;
            }
            $byEnrollment[$eid] = $this->formatClassCertificateItem($r, true);
        }

        // B. Peserta kelas yang sudah lulus/eligible dan sertifikat aktifnya belum terbit
        $eligRows = $this->db->table('enrollments e')
            ->select("e.id AS enrollment_id, e.class_id, e.user_id, e.status AS enr_status, e.final_score, e.completed_at, e.passed_at, e.certificate_eligible_at, e.updated_at AS req_created_at,
                      lc.name AS class_name, lc.code AS class_code, co.title AS course_title,
                      u.name AS user_name, u.username, u.email, u.profile_type")
            ->join('learning_classes lc', 'lc.id = e.class_id', 'inner')
            ->join('courses co', 'co.id = lc.course_id', 'left')
            ->join('users u', 'u.id = e.user_id', 'inner')
            ->where('lc.deleted_at IS NULL', null, false)
            ->where('lc.certificate_enabled', 1)
            ->where('u.deleted_at IS NULL', null, false)
            ->groupStart()
                ->where('e.certificate_eligible_at IS NOT NULL', null, false)
                ->orWhereIn('e.status', ['completed', 'passed'])
            ->groupEnd()
            ->where("NOT EXISTS (SELECT 1 FROM certificates c WHERE c.source_type = 'learning_enrollment' AND c.source_id = e.id AND c.status = 'issued')", null, false)
            ->where("NOT EXISTS (SELECT 1 FROM approvals ap WHERE ap.resource_type = 'certificate' AND ap.resource_id = e.id AND ap.status IN ('pending', 'rejected'))", null, false)
            ->orderBy('COALESCE(e.certificate_eligible_at, e.passed_at, e.completed_at, e.updated_at)', 'DESC', false)
            ->get()->getResultArray();

        foreach ($eligRows as $r) {
            $eid = (int) $r['enrollment_id'];
            if (isset($byEnrollment[$eid])) {
                continue;
            }
            $r['approval_id']    = null;
            $r['approval_notes'] = 'Peserta memenuhi syarat kelulusan kelas dan siap diterbitkan sertifikat.';
            $byEnrollment[$eid]  = $this->formatClassCertificateItem($r, false);
        }

        return array_values($byEnrollment);
    }

    /**
     * @param array<string, mixed> $r
     * @return array<string, mixed>
     */
    private function formatClassCertificateItem(array $r, bool $fromQueue): array
    {
        $eid       = (int) $r['enrollment_id'];
        $createdAt = (string) ($r['req_created_at'] ?: $r['certificate_eligible_at'] ?: $r['completed_at'] ?: date('Y-m-d H:i:s'));
        $scoreStr  = $r['final_score'] !== null && $r['final_score'] !== '' ? ' · Skor ' . number_format((float) $r['final_score'], 1) : '';

        return [
            'key'           => 'class_certificate__' . $eid,
            'tab'           => 'class_certificate',
            'subtype'       => 'class_certificate',
            'type_label'    => 'Sertifikat Kelas',
            'badge_tone'    => 'success',
            'user_id'       => (int) $r['user_id'],
            'user_name'     => (string) ($r['user_name'] ?: $r['username']),
            'user_email'    => (string) ($r['email'] ?: '-'),
            'user_sub'      => strtoupper((string) ($r['profile_type'] ?: 'PUBLIC')) . $scoreStr,
            'summary'       => 'Sertifikat: ' . ($r['class_name'] ?: $r['course_title'] ?: 'Kelas') . ($fromQueue ? ' (Antrean Approval)' : ' (Layak Terbit)'),
            'status_label'  => 'Menunggu Penerbitan',
            'created_at'    => $createdAt,
            'sort_ts'       => strtotime($createdAt) ?: time(),
            'can_revision'  => false,
            'approve_label' => 'Setujui & Terbitkan',
            'meta'          => $r,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchProfileChanges(): array
    {
        $rows = $this->db->table('profile_change_requests pcr')
            ->select("pcr.*, u.name AS user_name, u.username, u.email, u.profile_type")
            ->join('users u', 'u.id = pcr.user_id', 'inner')
            ->where('u.deleted_at IS NULL', null, false)
            ->whereIn('pcr.status', ['submitted', 'in_review'])
            ->orderBy('pcr.created_at', 'DESC')
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $id        = (int) $r['id'];
            $payload   = json_decode((string) ($r['requested_payload'] ?? '{}'), true) ?: [];
            $fieldCnt  = is_array($payload) ? count($payload) : 0;
            $createdAt = (string) ($r['created_at'] ?: date('Y-m-d H:i:s'));
            $out[]     = [
                'key'           => 'profile_change__' . $id,
                'tab'           => 'profile_change',
                'subtype'       => 'profile_change',
                'type_label'    => 'Perubahan Profil',
                'badge_tone'    => 'info',
                'user_id'       => (int) $r['user_id'],
                'user_name'     => (string) ($r['user_name'] ?: $r['username']),
                'user_email'    => (string) ($r['email'] ?: '-'),
                'user_sub'      => strtoupper((string) ($r['profile_type'] ?: 'PUBLIC')),
                'summary'       => 'Ubah ' . $fieldCnt . ' kolom profil' . (! empty($r['reason']) ? ' — ' . mb_strimwidth((string) $r['reason'], 0, 70, '...') : ''),
                'status_label'  => ($r['status'] ?? '') === 'in_review' ? 'Sedang Ditinjau' : 'Menunggu Review',
                'created_at'    => $createdAt,
                'sort_ts'       => strtotime($createdAt) ?: time(),
                'can_revision'  => true,
                'approve_label' => 'Setujui & Terapkan',
                'meta'          => $r,
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchRoleRequests(): array
    {
        $rows = $this->db->table('role_requests rr')
            ->select("rr.*, u.name AS user_name, u.username, u.email, u.profile_type, r.name AS role_name, r.key AS role_key")
            ->join('users u', 'u.id = rr.user_id', 'inner')
            ->join('roles r', 'r.id = rr.requested_role_id', 'left')
            ->where('u.deleted_at IS NULL', null, false)
            ->whereIn('rr.status', ['submitted', 'in_review'])
            ->orderBy('rr.created_at', 'DESC')
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $id        = (int) $r['id'];
            $createdAt = (string) ($r['created_at'] ?: date('Y-m-d H:i:s'));
            $roleName  = (string) ($r['role_name'] ?: $r['role_key'] ?: 'Role Baru');
            $out[]     = [
                'key'           => 'role_request__' . $id,
                'tab'           => 'others',
                'subtype'       => 'role_request',
                'type_label'    => 'Permohonan Role Akses',
                'badge_tone'    => 'secondary',
                'user_id'       => (int) $r['user_id'],
                'user_name'     => (string) ($r['user_name'] ?: $r['username']),
                'user_email'    => (string) ($r['email'] ?: '-'),
                'user_sub'      => strtoupper((string) ($r['profile_type'] ?: 'PUBLIC')),
                'summary'       => 'Ajukan Role: ' . $roleName . (! empty($r['reason']) ? ' · ' . mb_strimwidth((string) $r['reason'], 0, 60, '...') : ''),
                'status_label'  => 'Menunggu Persetujuan',
                'created_at'    => $createdAt,
                'sort_ts'       => strtotime($createdAt) ?: time(),
                'can_revision'  => true,
                'approve_label' => 'Setujui Role',
                'meta'          => $r,
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchProcurementRoles(): array
    {
        $rows = $this->db->table('user_procurement_roles upr')
            ->select("upr.*, u.name AS user_name, u.username, u.email, u.profile_type, pr.name AS role_name, pr.key AS role_key,
                      COALESCE(ou.name, ap.unit_name, '-') AS unit_name")
            ->join('users u', 'u.id = upr.user_id', 'inner')
            ->join('procurement_roles pr', 'pr.id = upr.procurement_role_id', 'left')
            ->join('asn_profiles ap', 'ap.user_id = upr.user_id', 'left')
            ->join('organization_units ou', 'ou.id = ap.organization_unit_id', 'left')
            ->where('u.deleted_at IS NULL', null, false)
            ->where('upr.verification_status', 'pending')
            ->orderBy('upr.created_at', 'DESC')
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $id        = (int) $r['id'];
            $createdAt = (string) ($r['created_at'] ?: $r['assignment_start_at'] ?: date('Y-m-d H:i:s'));
            $out[]     = [
                'key'           => 'procurement_role__' . $id,
                'tab'           => 'procurement_role',
                'subtype'       => 'procurement_role',
                'type_label'    => 'Peran Pengadaan PBJ',
                'badge_tone'    => 'warning',
                'user_id'       => (int) $r['user_id'],
                'user_name'     => (string) ($r['user_name'] ?: $r['username']),
                'user_email'    => (string) ($r['email'] ?: '-'),
                'user_sub'      => strtoupper((string) ($r['profile_type'] ?: 'ASN')) . (! empty($r['unit_name']) && $r['unit_name'] !== '-' ? ' · ' . $r['unit_name'] : ''),
                'summary'       => 'Verifikasi Peran PBJ: ' . ($r['role_name'] ?: 'Pelaku Pengadaan'),
                'status_label'  => 'Menunggu Verifikasi',
                'created_at'    => $createdAt,
                'sort_ts'       => strtotime($createdAt) ?: time(),
                'can_revision'  => false,
                'approve_label' => 'Verifikasi Peran',
                'meta'          => $r,
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchEventWaitlists(): array
    {
        $rows = $this->db->table('event_registrations er')
            ->select("er.*, ev.title AS event_title, ev.start_at, ev.mode, ev.location,
                      COALESCE(u.name, er.guest_name) AS user_name, u.username, COALESCE(u.email, er.guest_email) AS email, u.profile_type")
            ->join('events ev', 'ev.id = er.event_id', 'inner')
            ->join('users u', 'u.id = er.user_id', 'left')
            ->where('ev.deleted_at IS NULL', null, false)
            ->groupStart()
                ->where('er.user_id IS NULL', null, false)
                ->orWhere('u.deleted_at IS NULL', null, false)
            ->groupEnd()
            ->whereIn('er.status', EventRegistrationStatus::PENDING_RAW)
            ->orderBy('er.created_at', 'DESC')
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $id        = (int) $r['id'];
            $createdAt = (string) ($r['registered_at'] ?: $r['created_at'] ?: date('Y-m-d H:i:s'));
            $isGuestWl = (int) ($r['user_id'] ?? 0) <= 0;
            $out[]     = [
                'key'           => 'event_waitlist__' . $id,
                'tab'           => 'others',
                'subtype'       => 'event_waitlist',
                'type_label'    => 'Waitlist Event PBJ',
                'badge_tone'    => 'info',
                'user_id'       => (int) ($r['user_id'] ?? 0),
                'user_name'     => (string) ($r['user_name'] ?: ($r['username'] ?? 'Peserta Manual')),
                'user_email'    => (string) ($r['email'] ?: ($r['guest_phone'] ?: '-')),
                'user_sub'      => $isGuestWl ? 'NON-AKUN' : strtoupper((string) ($r['profile_type'] ?: 'PUBLIC')),
                'summary'       => 'Event: ' . ($r['event_title'] ?: 'Agenda PBJ'),
                'status_label'  => 'Antrean Waitlist',
                'created_at'    => $createdAt,
                'sort_ts'       => strtotime($createdAt) ?: time(),
                'can_revision'  => false,
                'approve_label' => 'Terima ke Event',
                'meta'          => $r,
            ];
        }

        return $out;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchEventCertificates(): array
    {
        $byReg = [];

        $apRows = $this->db->table('approvals a')
            ->select("a.id AS approval_id, a.resource_id AS reg_id, a.notes AS approval_notes, a.created_at AS req_created_at,
                      er.event_id, er.user_id, er.status AS reg_status, ev.title AS event_title, ev.start_at, ev.mode,
                      u.name AS user_name, u.username, u.email, u.profile_type")
            ->join('event_registrations er', 'er.id = a.resource_id', 'inner')
            ->join('events ev', 'ev.id = er.event_id', 'inner')
            ->join('users u', 'u.id = er.user_id', 'inner')
            ->where('a.resource_type', 'certificate')
            ->where('a.requested_action', 'issue_certificate')
            ->where('a.status', 'pending')
            ->where('ev.deleted_at IS NULL', null, false)
            ->where('u.deleted_at IS NULL', null, false)
            ->like('a.notes', '[source:event_registration]')
            ->where("NOT EXISTS (SELECT 1 FROM certificates c WHERE c.source_type = 'event_registration' AND c.source_id = er.id AND c.status = 'issued')", null, false)
            ->get()->getResultArray();

        foreach ($apRows as $r) {
            $rid = (int) $r['reg_id'];
            $byReg[$rid] = $this->formatEventCertItem($r);
        }

        $eligRows = $this->db->table('event_registrations er')
            ->select("er.id AS reg_id, er.event_id, er.user_id, er.status AS reg_status, ev.title AS event_title, ev.start_at, ev.mode,
                      att.recorded_at AS req_created_at, u.name AS user_name, u.username, u.email, u.profile_type")
            ->join('events ev', 'ev.id = er.event_id', 'inner')
            ->join('attendances att', 'att.event_registration_id = er.id AND att.status = "present"', 'inner')
            ->join('users u', 'u.id = er.user_id', 'inner')
            ->where('ev.deleted_at IS NULL', null, false)
            ->where('ev.certificate_enabled', 1)
            ->where('u.deleted_at IS NULL', null, false)
            ->whereIn('er.status', EventRegistrationStatus::ACCESS_RAW)
            ->where("NOT EXISTS (SELECT 1 FROM certificates c WHERE c.source_type = 'event_registration' AND c.source_id = er.id AND c.status = 'issued')", null, false)
            ->where("NOT EXISTS (SELECT 1 FROM approvals ap WHERE ap.resource_type = 'certificate' AND ap.resource_id = er.id AND ap.status IN ('pending', 'rejected'))", null, false)
            ->get()->getResultArray();

        foreach ($eligRows as $r) {
            $rid = (int) $r['reg_id'];
            if (isset($byReg[$rid])) {
                continue;
            }
            $r['approval_id']    = null;
            $r['approval_notes'] = 'Peserta telah hadir pada event & memenuhi syarat penerbitan sertifikat.';
            $byReg[$rid]         = $this->formatEventCertItem($r);
        }

        return array_values($byReg);
    }

    /**
     * @param array<string, mixed> $r
     * @return array<string, mixed>
     */
    private function formatEventCertItem(array $r): array
    {
        $rid       = (int) $r['reg_id'];
        $createdAt = (string) ($r['req_created_at'] ?? '');
        if ($createdAt === '' || str_starts_with($createdAt, '0000-00-00')) {
            $createdAt = (string) ($r['start_at'] ?: date('Y-m-d H:i:s'));
        }

        return [
            'key'           => 'event_certificate__' . $rid,
            'tab'           => 'event_certificate',
            'subtype'       => 'event_certificate',
            'type_label'    => 'Sertifikat Event PBJ',
            'badge_tone'    => 'success',
            'user_id'       => (int) $r['user_id'],
            'user_name'     => (string) ($r['user_name'] ?: $r['username']),
            'user_email'    => (string) ($r['email'] ?: '-'),
            'user_sub'      => strtoupper((string) ($r['profile_type'] ?: 'PUBLIC')),
            'summary'       => 'Sertifikat Event: ' . ($r['event_title'] ?: 'Agenda PBJ'),
            'status_label'  => 'Menunggu Terbit Sertifikat',
            'created_at'    => $createdAt,
            'sort_ts'       => strtotime($createdAt) ?: time(),
            'can_revision'  => false,
            'approve_label' => 'Setujui & Terbitkan',
            'meta'          => $r,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function fetchGenericApprovals(): array
    {
        $rows = $this->db->table('approvals a')
            ->select("a.*, u.name AS user_name, u.username, u.email, u.profile_type")
            ->join('users u', 'u.id = a.requested_by', 'left')
            ->where('a.status', 'pending')
            ->whereNotIn('a.resource_type', ['certificate', 'user_registration', 'profile_verification'])
            ->where('(u.id IS NULL OR u.deleted_at IS NULL)', null, false)
            ->orderBy('a.created_at', 'DESC')
            ->get()->getResultArray();

        $out = [];
        foreach ($rows as $r) {
            $id        = (int) $r['id'];
            $createdAt = (string) ($r['created_at'] ?: date('Y-m-d H:i:s'));
            $out[]     = [
                'key'           => 'generic_approval__' . $id,
                'tab'           => 'others',
                'subtype'       => 'generic_approval',
                'type_label'    => ucwords(str_replace(['_', '-'], ' ', (string) ($r['resource_type'] ?: 'Sistem'))),
                'badge_tone'    => 'dark',
                'user_id'       => (int) ($r['requested_by'] ?? 0),
                'user_name'     => (string) ($r['user_name'] ?: $r['username'] ?: 'Permohonan Sistem'),
                'user_email'    => (string) ($r['email'] ?: '-'),
                'user_sub'      => strtoupper((string) ($r['profile_type'] ?: 'SISTEM')),
                'summary'       => trim((string) ($r['notes'] ?: ($r['requested_action'] . ' #' . $r['resource_id']))),
                'status_label'  => 'Menunggu Persetujuan',
                'created_at'    => $createdAt,
                'sort_ts'       => strtotime($createdAt) ?: time(),
                'can_revision'  => false,
                'approve_label' => 'Setujui',
                'meta'          => $r,
            ];
        }

        return $out;
    }

    // =========================================================================
    // PROFILE SNAPSHOT & REQUEST CONTEXT FOR MODAL POPUP
    // =========================================================================

    /**
     * Snapshot profil akun lengkap untuk Admin (tanpa masking + link detail user).
     *
     * @return array<string, mixed>|null
     */
    private function buildUserProfileSnapshot(int $userId): ?array
    {
        $user = $this->db->table('users u')
            ->select("u.id, u.name, u.username, u.email, u.phone, u.profile_type, u.account_status, u.email_verified_at, u.created_at,
                      GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ', ') AS roles")
            ->join('user_roles ur', "ur.user_id = u.id AND ur.status = 'active'", 'left')
            ->join('roles r', 'r.id = ur.role_id', 'left')
            ->where('u.id', $userId)
            ->where('u.deleted_at IS NULL', null, false)
            ->groupBy('u.id')
            ->get()->getRowArray();

        if (! $user) {
            return null;
        }

        $profile = $this->db->table('user_profiles up')
            ->select('up.*, wp.nama AS province_name, wr.nama AS regency_name, wd.nama AS district_name, wv.nama AS village_name')
            ->join('wilayah wp', 'wp.kode = up.province_code', 'left')
            ->join('wilayah wr', 'wr.kode = up.regency_code', 'left')
            ->join('wilayah wd', 'wd.kode = up.district_code', 'left')
            ->join('wilayah wv', 'wv.kode = up.village_code', 'left')
            ->where('up.user_id', $userId)
            ->get()->getRowArray() ?: [];

        $profileType = strtolower((string) ($user['profile_type'] ?? 'public'));
        $typeLabel   = match ($profileType) {
            'asn'      => 'Aparatur Sipil Negara (ASN)',
            'provider' => 'Penyedia Barang/Jasa',
            'academic' => 'Akademisi / Praktisi',
            default    => 'Masyarakat Umum',
        };
        $detailTable = match ($profileType) {
            'asn'      => 'asn_profiles',
            'provider' => 'provider_profiles',
            'academic' => 'academic_profiles',
            default    => 'public_profiles',
        };
        $detailRow = $this->db->tableExists($detailTable)
            ? ($this->db->table($detailTable)->where('user_id', $userId)->get()->getRowArray() ?: [])
            : [];

        $specificDetails = [];
        if ($profileType === 'asn') {
            $instName = trim((string) ($detailRow['unit_name'] ?? ''));
            if ($instName === '' && ! empty($detailRow['organization_unit_id'])) {
                $org = $this->db->table('organization_units')->select('name')->where('id', (int) $detailRow['organization_unit_id'])->get()->getRowArray();
                $instName = (string) ($org['name'] ?? '');
            }
            $pbjRows = $this->db->table('user_procurement_roles upr')
                ->select('pr.name, upr.verification_status')
                ->join('procurement_roles pr', 'pr.id = upr.procurement_role_id', 'left')
                ->where('upr.user_id', $userId)
                ->get()->getResultArray();
            $pbjNames = array_map(static fn (array $x): string => ($x['name'] ?? '') . ' (' . ($x['verification_status'] ?? 'pending') . ')', $pbjRows);

            $specificDetails = [
                ['label' => 'NIP / NIPPPK', 'value' => (string) ($detailRow['employee_identifier'] ?? '-')],
                ['label' => 'Status Kepegawaian', 'value' => strtoupper(str_replace('_', ' ', (string) ($detailRow['employment_status'] ?? '-')))],
                ['label' => 'Instansi / OPD', 'value' => $instName !== '' ? $instName : '-'],
                ['label' => 'Jabatan', 'value' => (string) ($detailRow['position_name'] ?? '-')],
                ['label' => 'Pangkat / Golongan', 'value' => trim((string) ($detailRow['rank_grade'] ?? '')) ?: '-'],
                ['label' => 'Peran Pengadaan (PBJ)', 'value' => $pbjNames !== [] ? implode(', ', $pbjNames) : '-'],
            ];
        } elseif ($profileType === 'provider') {
            $specificDetails = [
                ['label' => 'Nama Badan Usaha', 'value' => (string) ($detailRow['business_name'] ?? '-')],
                ['label' => 'Bentuk Usaha', 'value' => (string) ($detailRow['business_form'] ?? '-')],
                ['label' => 'NIB', 'value' => (string) ($detailRow['business_identifier'] ?? '-')],
                ['label' => 'NPWP', 'value' => (string) ($detailRow['tax_identifier'] ?? '-')],
                ['label' => 'Penanggung Jawab', 'value' => (string) ($detailRow['responsible_person'] ?? '-')],
                ['label' => 'Bidang Usaha', 'value' => (string) ($detailRow['business_sector'] ?? '-')],
            ];
        } elseif ($profileType === 'academic') {
            $specificDetails = [
                ['label' => 'Institusi', 'value' => (string) ($detailRow['institution_name'] ?? '-')],
                ['label' => 'NIDN / NIP / NIM', 'value' => (string) ($detailRow['professional_identifier'] ?? '-')],
                ['label' => 'Peran Akademik', 'value' => (string) ($detailRow['academic_role'] ?? '-')],
                ['label' => 'Fakultas / Prodi', 'value' => (string) ($detailRow['department'] ?? '-')],
            ];
        } else {
            $specificDetails = [
                ['label' => 'NIK', 'value' => (string) ($detailRow['national_identifier'] ?? '-')],
                ['label' => 'Status Pekerjaan', 'value' => (string) ($detailRow['occupation_status'] ?? '-')],
                ['label' => 'Organisasi / Komunitas', 'value' => (string) ($detailRow['organization_name'] ?? '-')],
            ];
        }

        $wilayahParts = array_filter([
            $profile['village_name'] ?? '',
            $profile['district_name'] ?? '',
            $profile['regency_name'] ?? '',
            $profile['province_name'] ?? '',
        ]);
        $addressLine = trim((string) ($profile['address_line'] ?? ''));
        if ($addressLine === '' || $addressLine === 'Alamat belum diatur') {
            $addressLine = '-';
        }

        $stRaw = strtolower((string) ($user['account_status'] ?? 'active'));
        $statusMap = [
            'active'               => ['label' => 'Aktif', 'tone' => 'success'],
            'pending_approval'     => ['label' => 'Menunggu Persetujuan', 'tone' => 'warning'],
            'pending_verification' => ['label' => 'Menunggu Verifikasi', 'tone' => 'warning'],
            'submitted'            => ['label' => 'Menunggu Review', 'tone' => 'warning'],
            'revision_required'    => ['label' => 'Perlu Revisi', 'tone' => 'info'],
            'rejected'             => ['label' => 'Ditolak', 'tone' => 'danger'],
            'suspended'            => ['label' => 'Ditangguhkan', 'tone' => 'danger'],
        ];
        $stInfo = $statusMap[$stRaw] ?? ['label' => ucwords(str_replace('_', ' ', $stRaw)), 'tone' => 'secondary'];

        return [
            'user' => [
                'id'                 => (int) $user['id'],
                'name'               => (string) ($user['name'] ?? '-'),
                'username'           => (string) ($user['username'] ?? '-'),
                'email'              => (string) ($user['email'] ?? '-'),
                'phone'              => (string) ($user['phone'] ?? '-'),
                'profile_type'       => $profileType,
                'profile_type_label' => $typeLabel,
                'account_status'     => $stRaw,
                'status_label'       => $stInfo['label'],
                'status_tone'        => $stInfo['tone'],
                'roles'              => array_values(array_filter(array_map('trim', explode(',', (string) ($user['roles'] ?? ''))))),
                'joined_at'          => ! empty($user['created_at']) ? date('d M Y, H:i', strtotime((string) $user['created_at'])) : '-',
            ],
            'location' => [
                'region'  => ! empty($wilayahParts) ? implode(', ', $wilayahParts) : '-',
                'address' => $addressLine,
            ],
            'details' => $specificDetails,
            'stats'   => [
                'enrolled'  => (int) $this->db->table('enrollments')->where('user_id', $userId)->countAllResults(),
                'completed' => (int) $this->db->table('enrollments')->where('user_id', $userId)->where('passed_at IS NOT NULL', null, false)->countAllResults(),
                'certs'     => (int) $this->db->table('certificates')->where('user_id', $userId)->where('status', 'issued')->countAllResults(),
            ],
            'admin_detail_url' => route_to('workspace.admin.access.users.detail', $userId),
        ];
    }

    /**
     * Konteks detail permohonan approval + perbandingan diff bila perubahan profil.
     *
     * @param array<string, mixed> $matched
     * @return array<string, mixed>
     */
    private function buildRequestDetailContext(string $type, int $id, array $matched, bool $isSuperAdmin, int $actorId = 0): array
    {
        $meta      = (array) ($matched['meta'] ?? []);
        $fields    = [];
        $diffRows  = [];
        $sourceUrl = null;
        $notes     = '';
        $reason    = '';

        switch ($type) {
            case 'user_registration':
                $fields = [
                    ['label' => 'Jenis Permohonan', 'value' => 'Verifikasi & Aktivasi Akun Pengguna Baru'],
                    ['label' => 'Tipe Verifikasi', 'value' => strtoupper((string) ($meta['verification_type'] ?? 'Registrasi Akun'))],
                    ['label' => 'Status Akun Saat Ini', 'value' => ucwords(str_replace('_', ' ', (string) ($meta['account_status'] ?? 'pending')))],
                    ['label' => 'Instansi / Organisasi', 'value' => (string) (($meta['org_name'] ?? '') ?: '-')],
                ];
                $sourceUrl = route_to('workspace.admin.access.users.detail', $id);
                break;

            case 'class_enrollment':
                $fields = [
                    ['label' => 'Program', 'value' => (string) ($meta['program_title'] ?? '-')],
                    ['label' => 'Course / Materi', 'value' => (string) ($meta['course_title'] ?? '-')],
                    ['label' => 'Kelas Pelatihan', 'value' => (string) ($meta['class_name'] ?? '-') . (! empty($meta['class_code']) ? ' (' . $meta['class_code'] . ')' : '')],
                    ['label' => 'Metode Belajar', 'value' => ucfirst(str_replace('_', ' ', (string) ($meta['learning_method'] ?? 'daring')))],
                    ['label' => 'Jadwal Kelas', 'value' => $this->fmtDateTime((string) ($meta['start_at'] ?? ''))],
                    ['label' => 'Tanggal Daftar', 'value' => $this->fmtDateTime((string) ($matched['created_at'] ?? ''))],
                ];
                if (! empty($meta['class_id'])) {
                    $sourceUrl = route_to('workspace.admin.learning.classes.detail', (int) $meta['class_id']) . '?tab=peserta';
                }
                break;

            case 'class_certificate':
                $score = $meta['final_score'] !== null && $meta['final_score'] !== '' ? number_format((float) $meta['final_score'], 2) . ' / 100' : '—';
                $fields = [
                    ['label' => 'Course / Materi', 'value' => (string) ($meta['course_title'] ?? '-')],
                    ['label' => 'Kelas Pelatihan', 'value' => (string) ($meta['class_name'] ?? '-') . (! empty($meta['class_code']) ? ' (' . $meta['class_code'] . ')' : '')],
                    ['label' => 'Nilai Akhir', 'value' => $score],
                    ['label' => 'Tanggal Lulus / Layak', 'value' => $this->fmtDateTime((string) ($meta['passed_at'] ?: $meta['certificate_eligible_at'] ?: $meta['completed_at'] ?: ''))],
                    ['label' => 'Sumber Antrean', 'value' => ! empty($meta['approval_id']) ? 'Tiket Approval #' . (int) $meta['approval_id'] : 'Kelulusan Kelas (Otomatis Siap Terbit)'],
                ];
                $notes = (string) ($meta['approval_notes'] ?? '');
                if (! empty($meta['class_id'])) {
                    $sourceUrl = route_to('workspace.admin.learning.classes.detail', (int) $meta['class_id']);
                }
                break;

            case 'event_certificate':
                $fields = [
                    ['label' => 'Judul Event PBJ', 'value' => (string) ($meta['event_title'] ?? '-')],
                    ['label' => 'Mode Event', 'value' => ucfirst((string) ($meta['mode'] ?? '-'))],
                    ['label' => 'Status Kehadiran', 'value' => 'Hadir (Tervalidasi)'],
                    ['label' => 'Sumber Antrean', 'value' => ! empty($meta['approval_id']) ? 'Tiket Approval #' . (int) $meta['approval_id'] : 'Kehadiran Event (Siap Terbit)'],
                ];
                $notes = (string) ($meta['approval_notes'] ?? '');
                if (! empty($meta['event_id'])) {
                    $sourceUrl = route_to('workspace.admin.events.detail', (int) $meta['event_id']);
                }
                break;

            case 'event_waitlist':
                $fields = [
                    ['label' => 'Judul Event PBJ', 'value' => (string) ($meta['event_title'] ?? '-')],
                    ['label' => 'Mode / Lokasi', 'value' => trim((string) (($meta['mode'] ?? '') . ' · ' . ($meta['location'] ?? '-')))],
                    ['label' => 'Jadwal Mulai', 'value' => $this->fmtDateTime((string) ($meta['start_at'] ?? ''))],
                    ['label' => 'Waktu Pendaftaran', 'value' => $this->fmtDateTime((string) ($matched['created_at'] ?? ''))],
                ];
                $notes = (string) ($meta['status_reason'] ?? '');
                if (! empty($meta['event_id'])) {
                    $sourceUrl = route_to('workspace.admin.events.detail', (int) $meta['event_id']) . '?tab=peserta';
                }
                break;

            case 'profile_change':
                $payload  = json_decode((string) ($meta['requested_payload'] ?? '{}'), true) ?: [];
                $diffRows = $this->buildProfileChangeDiff((int) ($matched['user_id'] ?? 0), is_array($payload) ? $payload : []);
                $reason   = (string) ($meta['reason'] ?? '');
                $fields   = [
                    ['label' => 'ID Permohonan', 'value' => '#' . $id],
                    ['label' => 'Jumlah Kolom Diubah', 'value' => count($diffRows) . ' atribut profil'],
                    ['label' => 'Waktu Pengajuan', 'value' => $this->fmtDateTime((string) ($matched['created_at'] ?? ''))],
                ];
                $sourceUrl = route_to('workspace.admin.access.change-requests.detail', $id);
                break;

            case 'role_request':
                $reason = (string) ($meta['reason'] ?? '');
                $fields = [
                    ['label' => 'Role yang Diajukan', 'value' => (string) ($meta['role_name'] ?: $meta['role_key'] ?: '-')],
                    ['label' => 'Status', 'value' => ucwords(str_replace('_', ' ', (string) ($meta['status'] ?? 'submitted')))],
                    ['label' => 'Waktu Pengajuan', 'value' => $this->fmtDateTime((string) ($matched['created_at'] ?? ''))],
                ];
                $sourceUrl = route_to('workspace.admin.access.role-requests');
                break;

            case 'procurement_role':
                $fields = [
                    ['label' => 'Peran Pengadaan Diajukan', 'value' => (string) ($meta['role_name'] ?? '-')],
                    ['label' => 'Unit / OPD', 'value' => (string) ($meta['unit_name'] ?? '-')],
                    ['label' => 'Tanggal Penugasan', 'value' => $this->fmtDateTime((string) ($matched['created_at'] ?? ''))],
                ];
                $sourceUrl = route_to('workspace.admin.access.procurement');
                break;

            case 'generic_approval':
                $fields = [
                    ['label' => 'Tipe Resource', 'value' => (string) ($meta['resource_type'] ?? '-')],
                    ['label' => 'ID Objek', 'value' => '#' . (int) ($meta['resource_id'] ?? 0)],
                    ['label' => 'Aksi Diminta', 'value' => (string) ($meta['requested_action'] ?? '-')],
                ];
                $notes = (string) ($meta['notes'] ?? '');
                break;
        }

        $targetUid   = (int) ($matched['user_id'] ?? 0);
        $selfBlocked = ! $isSuperAdmin && $actorId > 0 && $targetUid > 0 && $targetUid === $actorId && in_array($type, ['role_request', 'user_registration', 'generic_approval'], true);

        return [
            'key'           => $matched['key'],
            'type_label'    => $matched['type_label'],
            'badge_tone'    => $matched['badge_tone'],
            'status_label'  => $matched['status_label'],
            'submitted_at'  => $this->fmtDateTime((string) ($matched['created_at'] ?? '')),
            'fields'        => $fields,
            'diff_rows'     => $diffRows,
            'reason'        => $reason,
            'notes'         => $notes,
            'source_url'    => $sourceUrl,
            'self_blocked'  => $selfBlocked,
            'capabilities'  => [
                'approve'       => ! $selfBlocked,
                'approve_label' => (string) ($matched['approve_label'] ?? 'Setujui'),
                'reject'        => true,
                'revision'      => ! empty($matched['can_revision']),
            ],
            'action_urls'   => [
                'approve'  => route_to('workspace.admin.approval-hub.approve', $matched['key']),
                'reject'   => route_to('workspace.admin.approval-hub.reject', $matched['key']),
                'revision' => route_to('workspace.admin.approval-hub.revision', $matched['key']),
            ],
        ];
    }

    /**
     * Susun tabel diff data profil sebelum vs sesudah untuk Perubahan Profil.
     *
     * @param array<string, mixed> $payload
     * @return list<array{field: string, label: string, before: string, after: string}>
     */
    private function buildProfileChangeDiff(int $userId, array $payload): array
    {
        if ($userId < 1 || $payload === []) {
            return [];
        }

        $userRow = $this->db->table('users')->where('id', $userId)->get()->getRowArray() ?: [];
        $upRow   = $this->db->table('user_profiles')->where('user_id', $userId)->get()->getRowArray() ?: [];
        $typeTbl = match (strtolower((string) ($userRow['profile_type'] ?? 'public'))) {
            'asn' => 'asn_profiles', 'provider' => 'provider_profiles', 'academic' => 'academic_profiles', default => 'public_profiles',
        };
        $specRow = $this->db->tableExists($typeTbl) ? ($this->db->table($typeTbl)->where('user_id', $userId)->get()->getRowArray() ?: []) : [];
        $current = array_merge($userRow, $upRow, $specRow);

        $labels = [
            'name' => 'Nama Lengkap', 'full_name' => 'Nama Lengkap', 'email' => 'Email', 'phone' => 'No. HP / WA',
            'username' => 'Username', 'address_line' => 'Alamat', 'province_code' => 'Kode Provinsi',
            'regency_code' => 'Kode Kab/Kota', 'district_code' => 'Kode Kecamatan', 'village_code' => 'Kode Kelurahan',
            'employee_identifier' => 'NIP / NIPPPK', 'unit_name' => 'Instansi / Unit Kerja', 'organization_unit_id' => 'OPD Resmi',
            'position_name' => 'Jabatan', 'rank_grade' => 'Pangkat / Golongan', 'employment_status' => 'Status Kepegawaian',
            'business_name' => 'Nama Badan Usaha', 'business_form' => 'Bentuk Usaha', 'business_identifier' => 'NIB',
            'tax_identifier' => 'NPWP', 'responsible_person' => 'Penanggung Jawab', 'business_sector' => 'Bidang Usaha',
            'institution_name' => 'Nama Institusi', 'professional_identifier' => 'NIDN / NIP / NIM',
            'academic_role' => 'Peran Akademik', 'department' => 'Fakultas / Prodi',
            'national_identifier' => 'NIK', 'occupation_status' => 'Pekerjaan', 'organization_name' => 'Organisasi / Komunitas',
        ];

        $diffs = [];
        foreach ($payload as $k => $afterVal) {
            if (is_array($afterVal)) {
                $afterStr = implode(', ', array_filter(array_map('strval', $afterVal)));
            } else {
                $afterStr = trim((string) $afterVal);
            }
            $beforeRaw = $current[$k] ?? ($k === 'full_name' ? ($current['name'] ?? '') : '');
            $beforeStr = is_array($beforeRaw) ? implode(', ', $beforeRaw) : trim((string) $beforeRaw);

            $diffs[] = [
                'field'  => (string) $k,
                'label'  => $labels[$k] ?? ucwords(str_replace('_', ' ', (string) $k)),
                'before' => $beforeStr !== '' ? $beforeStr : '—',
                'after'  => $afterStr !== '' ? $afterStr : '—',
            ];
        }

        return $diffs;
    }

    // =========================================================================
    // HELPERS
    // =========================================================================

    private function issueOrSyncCertificate(string $sourceType, int $sourceId, int $actorId, string $notes): string
    {
        $existingIssued = $this->db->table('certificates')
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('status', 'issued')
            ->get()->getRowArray();

        if ($existingIssued) {
            $certNumber = (string) ($existingIssued['certificate_number'] ?? 'BGW-CERT');
        } else {
            $generator = new CertificateGenerator();
            $result = $generator->generateDirect($sourceType, $sourceId, $actorId, ['reissue_revoked' => true]);
            $certNumber = (string) ($result['certificate_number'] ?? 'BGW-CERT');
        }

        $this->closePendingApprovals(['certificate'], $sourceId, 'approved', $actorId, $notes . " (Sertifikat {$certNumber})");
        $this->audit->log($actorId, 'certificate.approval.issue', 'certificates', $sourceType, $sourceId, ['certificate_number' => $certNumber]);

        return $certNumber;
    }

    /**
     * @param list<string> $resourceTypes
     */
    private function closePendingApprovals(array $resourceTypes, int $resourceId, string $status, int $actorId, string $note): void
    {
        $now = date('Y-m-d H:i:s');
        $upd = [
            'status'      => $status,
            'reviewed_by' => $actorId,
            'reviewed_at' => $now,
            'updated_at'  => $now,
        ];
        if ($status === 'rejected') {
            $upd['reason'] = $note;
        } else {
            $upd['notes'] = $note;
        }

        $this->db->table('approvals')
            ->whereIn('resource_type', $resourceTypes)
            ->where('resource_id', $resourceId)
            ->where('status', 'pending')
            ->update($upd);
    }

    /**
     * @return array{0: string, 1: int}|null
     */
    private function parseKey(string $itemKey): ?array
    {
        if (! preg_match('/^([a-z_]+)__(\d+)$/', trim($itemKey), $m)) {
            return null;
        }
        $id = (int) $m[2];
        return $id > 0 ? [$m[1], $id] : null;
    }

    private function fmtDateTime(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '' || str_starts_with($raw, '0000-00-00')) {
            return '-';
        }
        $ts = strtotime($raw);
        return $ts ? date('d M Y, H:i', $ts) : $raw;
    }

    /**
     * @param array<string, mixed> $meta
     */
    private function notifySafe(int $userId, string $type, string $title, string $message, array $meta = []): void
    {
        if ($userId < 1) {
            return;
        }
        try {
            (new NotificationService($this->db))->send($userId, $type, $title, $message, $meta);
        } catch (\Throwable) {
        }
    }

    // =========================================================================
    // NORMALISASI & PEMBERSIHAN DATA DUMMY / YATIM APPROVAL (TANPA MIGRASI DB)
    // =========================================================================

    /**
     * Hitung ringkas anomali data dummy/yatim pada Peran Pengadaan & antrean approval.
     *
     * @return array{procurement_orphans: int, procurement_duplicates: int, approval_orphans: int, profile_orphans: int, stale_verifs: int, total: int}
     */
    public function getOrphanDiagnostics(): array
    {
        $procOrphans = (int) $this->db->query("
            SELECT COUNT(*) AS c
            FROM user_procurement_roles upr
            LEFT JOIN users u ON u.id = upr.user_id
            LEFT JOIN procurement_roles pr ON pr.id = upr.procurement_role_id
            WHERE u.id IS NULL OR u.deleted_at IS NOT NULL OR u.account_status = 'rejected' OR pr.id IS NULL
        ")->getRowArray()['c'];

        $procDupes = (int) $this->db->query("
            SELECT COALESCE(SUM(cnt - 1), 0) AS c
            FROM (
                SELECT COUNT(*) AS cnt
                FROM user_procurement_roles
                GROUP BY user_id, procurement_role_id
                HAVING cnt > 1
            ) t
        ")->getRowArray()['c'];

        $apCertOrphans = (int) $this->db->query("
            SELECT COUNT(*) AS c
            FROM approvals a
            WHERE a.status = 'pending' AND a.resource_type = 'certificate'
              AND NOT EXISTS (
                  SELECT 1 FROM enrollments e
                  JOIN learning_classes lc ON lc.id = e.class_id AND lc.deleted_at IS NULL
                  JOIN users u ON u.id = e.user_id AND u.deleted_at IS NULL
                  WHERE e.id = a.resource_id
              )
              AND NOT EXISTS (
                  SELECT 1 FROM event_registrations er
                  JOIN events ev ON ev.id = er.event_id AND ev.deleted_at IS NULL
                  JOIN users u ON u.id = er.user_id AND u.deleted_at IS NULL
                  WHERE er.id = a.resource_id
              )
        ")->getRowArray()['c'];

        $apUserOrphans = (int) $this->db->query("
            SELECT COUNT(*) AS c
            FROM approvals a
            LEFT JOIN users u ON u.id = a.resource_id
            WHERE a.status = 'pending'
              AND a.resource_type IN ('user_registration', 'profile_verification')
              AND (u.id IS NULL OR u.deleted_at IS NOT NULL)
        ")->getRowArray()['c'];

        $profOrphans = (int) $this->db->query("
            SELECT
              (SELECT COUNT(*) FROM profile_verifications pv LEFT JOIN users u ON u.id = pv.user_id WHERE u.id IS NULL OR u.deleted_at IS NOT NULL)
            + (SELECT COUNT(*) FROM profile_change_requests pcr LEFT JOIN users u ON u.id = pcr.user_id WHERE u.id IS NULL OR u.deleted_at IS NOT NULL)
            + (SELECT COUNT(*) FROM role_requests rr LEFT JOIN users u ON u.id = rr.user_id WHERE u.id IS NULL OR u.deleted_at IS NOT NULL) AS c
        ")->getRowArray()['c'];

        $staleVerifs = (int) $this->db->query("
            SELECT COUNT(*) AS c
            FROM profile_verifications pv
            JOIN users u ON u.id = pv.user_id
            WHERE u.deleted_at IS NULL AND u.account_status = 'active' AND pv.status IN ('pending', 'in_review')
        ")->getRowArray()['c'];

        $approvalOrphans = $apCertOrphans + $apUserOrphans;
        $total           = $procOrphans + $procDupes + $approvalOrphans + $profOrphans + $staleVerifs;

        return [
            'procurement_orphans'    => $procOrphans,
            'procurement_duplicates' => $procDupes,
            'approval_orphans'       => $approvalOrphans,
            'profile_orphans'        => $profOrphans,
            'stale_verifs'           => $staleVerifs,
            'total'                  => $total,
        ];
    }

    /**
     * Normalisasi & bersihkan data dummy/yatim pada Verifikasi Peran Pengadaan PBJ serta antrean approval.
     * Memeriksa apakah setiap entri cocok dengan user aktif yang valid; bila tidak ada usernya -> hapus permanen.
     *
     * @return array{procurement_removed: int, procurement_dupes_removed: int, approval_orphans_removed: int, profile_orphans_removed: int, enrollment_orphans_removed: int, stale_verifs_synced: int, total_cleaned: int}
     */
    public function normalizeAndCleanOrphans(int $actorId): array
    {
        $now = date('Y-m-d H:i:s');

        // 1. Bersihkan user_procurement_roles yang tidak punya user valid / user deleted / rejected / role tidak valid
        $orphanProcRows = $this->db->query("
            SELECT upr.id
            FROM user_procurement_roles upr
            LEFT JOIN users u ON u.id = upr.user_id
            LEFT JOIN procurement_roles pr ON pr.id = upr.procurement_role_id
            WHERE u.id IS NULL OR u.deleted_at IS NOT NULL OR u.account_status = 'rejected' OR pr.id IS NULL
        ")->getResultArray();
        $orphanProcIds = array_values(array_filter(array_map(static fn (array $r): int => (int) ($r['id'] ?? 0), $orphanProcRows)));
        $procRemoved   = 0;
        if ($orphanProcIds !== []) {
            $this->db->table('user_procurement_roles')->whereIn('id', $orphanProcIds)->delete();
            $procRemoved = count($orphanProcIds);
        }

        // 2. Bersihkan duplikat (user_id, procurement_role_id) - simpan verified atau id terbaru
        $dupeGroups = $this->db->query("
            SELECT user_id, procurement_role_id
            FROM user_procurement_roles
            GROUP BY user_id, procurement_role_id
            HAVING COUNT(*) > 1
        ")->getResultArray();
        $dupeRemoved = 0;
        foreach ($dupeGroups as $dg) {
            $rows = $this->db->table('user_procurement_roles')
                ->where('user_id', (int) $dg['user_id'])
                ->where('procurement_role_id', (int) $dg['procurement_role_id'])
                ->orderBy("FIELD(verification_status, 'verified', 'pending', 'rejected')", 'ASC', false)
                ->orderBy('id', 'DESC')
                ->get()->getResultArray();
            if (count($rows) > 1) {
                $dropIds = array_map(static fn (array $x): int => (int) $x['id'], array_slice($rows, 1));
                $this->db->table('user_procurement_roles')->whereIn('id', $dropIds)->delete();
                $dupeRemoved += count($dropIds);
            }
        }

        // 3. Bersihkan antrean pending `approvals` yatim (sertifikat/user/registrasi yang objek atau user-nya hilang)
        $orphanApRows = $this->db->query("
            SELECT a.id
            FROM approvals a
            WHERE a.status = 'pending' AND a.resource_type = 'certificate'
              AND NOT EXISTS (
                  SELECT 1 FROM enrollments e
                  JOIN learning_classes lc ON lc.id = e.class_id AND lc.deleted_at IS NULL
                  JOIN users u ON u.id = e.user_id AND u.deleted_at IS NULL
                  WHERE e.id = a.resource_id
              )
              AND NOT EXISTS (
                  SELECT 1 FROM event_registrations er
                  JOIN events ev ON ev.id = er.event_id AND ev.deleted_at IS NULL
                  JOIN users u ON u.id = er.user_id AND u.deleted_at IS NULL
                  WHERE er.id = a.resource_id
              )
        ")->getResultArray();
        $orphanApUserRows = $this->db->query("
            SELECT a.id
            FROM approvals a
            LEFT JOIN users u ON u.id = a.resource_id
            WHERE a.status = 'pending'
              AND a.resource_type IN ('user_registration', 'profile_verification')
              AND (u.id IS NULL OR u.deleted_at IS NOT NULL)
        ")->getResultArray();
        $orphanApIds = array_values(array_unique(array_filter(array_merge(
            array_map(static fn (array $r): int => (int) ($r['id'] ?? 0), $orphanApRows),
            array_map(static fn (array $r): int => (int) ($r['id'] ?? 0), $orphanApUserRows)
        ))));
        $apRemoved = 0;
        if ($orphanApIds !== []) {
            $this->db->table('approvals')->whereIn('id', $orphanApIds)->delete();
            $apRemoved = count($orphanApIds);
        }

        // 4. Bersihkan profile_verifications / profile_change_requests / role_requests yatim tanpa user
        $profRemoved = 0;
        foreach (['profile_verifications', 'profile_change_requests', 'role_requests'] as $tbl) {
            $rows = $this->db->query("
                SELECT t.id FROM `{$tbl}` t
                LEFT JOIN users u ON u.id = t.user_id
                WHERE u.id IS NULL OR u.deleted_at IS NOT NULL
            ")->getResultArray();
            $ids = array_values(array_filter(array_map(static fn (array $r): int => (int) ($r['id'] ?? 0), $rows)));
            if ($ids !== []) {
                $this->db->table($tbl)->whereIn('id', $ids)->delete();
                $profRemoved += count($ids);
            }
        }

        // 5. Bersihkan enrollment / event_registration pending yang user/kelas/event induknya hilang
        $enrRemoved = 0;
        $enrOrph = $this->db->query("
            SELECT e.id FROM enrollments e
            LEFT JOIN users u ON u.id = e.user_id
            LEFT JOIN learning_classes lc ON lc.id = e.class_id
            WHERE e.status IN ('pending', 'waiting', 'submitted')
              AND (u.id IS NULL OR u.deleted_at IS NOT NULL OR lc.id IS NULL OR lc.deleted_at IS NOT NULL)
        ")->getResultArray();
        $enrIds = array_values(array_filter(array_map(static fn (array $r): int => (int) ($r['id'] ?? 0), $enrOrph)));
        if ($enrIds !== []) {
            $this->db->table('enrollments')->whereIn('id', $enrIds)->delete();
            $enrRemoved += count($enrIds);
        }

        $erOrph = $this->db->query("
            SELECT er.id FROM event_registrations er
            LEFT JOIN users u ON u.id = er.user_id
            LEFT JOIN events ev ON ev.id = er.event_id
            WHERE er.status IN ('waitlisted', 'waitlist', 'waiting', 'pending')
              AND (u.id IS NULL OR u.deleted_at IS NOT NULL OR ev.id IS NULL OR ev.deleted_at IS NOT NULL)
        ")->getResultArray();
        $erIds = array_values(array_filter(array_map(static fn (array $r): int => (int) ($r['id'] ?? 0), $erOrph)));
        if ($erIds !== []) {
            $this->db->table('event_registrations')->whereIn('id', $erIds)->delete();
            $enrRemoved += count($erIds);
        }

        // 6. Sinkronkan profile_verifications yang tertinggal pending padahal akun user sudah active
        $staleRows = $this->db->query("
            SELECT pv.id FROM profile_verifications pv
            JOIN users u ON u.id = pv.user_id
            WHERE u.deleted_at IS NULL AND u.account_status = 'active' AND pv.status IN ('pending', 'in_review')
        ")->getResultArray();
        $staleIds = array_values(array_filter(array_map(static fn (array $r): int => (int) ($r['id'] ?? 0), $staleRows)));
        $staleSynced = 0;
        if ($staleIds !== []) {
            $this->db->table('profile_verifications')->whereIn('id', $staleIds)->update([
                'status'      => 'approved',
                'reviewed_by' => $actorId,
                'reviewed_at' => $now,
                'notes'       => 'Disinkronkan otomatis oleh Normalisasi Approval Hub.',
                'updated_at'  => $now,
            ]);
            $staleSynced = count($staleIds);
        }

        $totalCleaned = $procRemoved + $dupeRemoved + $apRemoved + $profRemoved + $enrRemoved + $staleSynced;

        $summary = [
            'procurement_removed'       => $procRemoved,
            'procurement_dupes_removed' => $dupeRemoved,
            'approval_orphans_removed'  => $apRemoved,
            'profile_orphans_removed'   => $profRemoved,
            'enrollment_orphans_removed'=> $enrRemoved,
            'stale_verifs_synced'       => $staleSynced,
            'total_cleaned'             => $totalCleaned,
        ];

        $this->audit->log($actorId, 'approval_hub.normalize_clean', 'approvals', 'system', 0, $summary);

        return $summary;
    }
}
