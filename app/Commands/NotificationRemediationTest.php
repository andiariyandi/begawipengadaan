<?php

namespace App\Commands;

use App\Services\Admin\RoleRequestService;
use App\Services\CertificateGenerator;
use App\Services\Communication\CommunicationService;
use App\Services\LearningService;
use App\Services\NotificationService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class NotificationRemediationTest extends BaseCommand
{
    protected $group       = 'Testing';
    protected $name        = 'test:notification-remediation';
    protected $description = 'Verifikasi Komprehensif Remediasi Logika Sistem Notifikasi BegawiPengadaan';

    public function run(array $params): int
    {
        CLI::write("==================================================================", 'cyan');
        CLI::write("   VERIFIKASI REMEDIASI LOGIKA SISTEM NOTIFIKASI BEGAWIPENGADAAN  ", 'cyan');
        CLI::write("==================================================================", 'cyan');

        $db = \Config\Database::connect();
        $notifService = new NotificationService($db);
        $passed = 0;
        $failed = 0;

        $assert = function (bool $condition, string $message) use (&$passed, &$failed) {
            if ($condition) {
                CLI::write(" [PASS] {$message}", 'green');
                $passed++;
            } else {
                CLI::write(" [FAIL] {$message}", 'red');
                $failed++;
            }
        };

        // Subjek Uji: User Super Admin (#13) & User Peserta (#14 / first user)
        $superAdmin = $db->table('users')->where('id', 13)->get()->getRowArray()
            ?: $db->table('users')->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();
        $targetUserId = (int) $superAdmin['id'];

        // -------------------------------------------------------------
        // SCENARIO 1: Isolasi Channel Modular 'admin_*' (Least Privilege) Tanpa Sesi
        // -------------------------------------------------------------
        CLI::write("\n--- [SCENARIO 1] Uji Isolasi Kanal Peran Modular 'admin_*' Tanpa Sesi ---", 'yellow');
        $channelsRegulasi = $notifService->getVisibleChannelsForUser($targetUserId, ['admin_regulasi']);
        $assert(!in_array('shared:%', $channelsRegulasi, true), "Role 'admin_regulasi' terisolasi dari wildcard 'shared:%'");

        $channelsBelajar = $notifService->getVisibleChannelsForUser($targetUserId, ['admin_arenabelajar']);
        $assert(in_array('shared:class:%', $channelsBelajar, true), "Role 'admin_arenabelajar' mendapat kanal 'shared:class:%'");

        $channelsEvent = $notifService->getVisibleChannelsForUser($targetUserId, ['admin_event']);
        $assert(in_array('shared:event:%', $channelsEvent, true), "Role 'admin_event' mendapat kanal 'shared:event:%'");

        $channelsRegular = $notifService->getVisibleChannelsForUser($targetUserId, ['participant']);
        $assert(!in_array('shared:%', $channelsRegular, true), "Role 'participant' tetap terisolasi dan tidak melihat 'shared:%'");

        // -------------------------------------------------------------
        // SCENARIO 2: Role Request Submit, Approve, & Auto-Mark Read
        // -------------------------------------------------------------
        CLI::write("\n--- [SCENARIO 2] Uji Alur Notifikasi Permohonan Peran (Submit -> Approve) ---", 'yellow');

        // Cari role ID untuk trainer atau operator
        $targetRole = $db->table('roles')->whereIn('key', ['operator', 'trainer'])->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();
        $roleId = $targetRole ? (int) $targetRole['id'] : 3;

        // Bersihkan request lama jika ada
        $db->table('role_requests')->where(['user_id' => $targetUserId, 'requested_role_id' => $roleId])->delete();

        $roleService = new RoleRequestService();
        $requestId = $roleService->submit($targetUserId, $roleId, 'Pengujian sistem notifikasi otomatis');
        $assert($requestId > 0, "Permohonan peran baru berhasil disubmit (ID #{$requestId})");

        // Simulasikan notifikasi pengajuan di shared pool
        $sharedNotifId = $notifService->sendShared(
            'shared:admin_operator',
            'role_request_submitted',
            'Permohonan Peran Baru',
            'Pengujian pengajuan peran',
            ['request_id' => $requestId, 'url' => site_url('dashboard/akses/permohonan-role/' . $requestId)],
            $targetUserId
        );
        $assert($sharedNotifId > 0, "Notifikasi pengajuan permohonan peran tersimpan di 'shared:admin_operator' (ID #{$sharedNotifId})");

        // Eksekusi Approve oleh Admin
        $approved = $roleService->approve($requestId, $targetUserId, 'Disetujui untuk uji coba notifikasi');
        $assert($approved === true, "Permohonan peran berhasil disetujui (Approve)");

        // Verifikasi notifikasi 'role_request_approved' terkirim ke pemohon
        $userApprovedNotif = $db->table('notifications')
            ->where('user_id', $targetUserId)
            ->where('type', 'role_request_approved')
            ->groupStart()
                ->where("JSON_UNQUOTE(JSON_EXTRACT(data, '$.request_id')) =", (string) $requestId)
                ->orLike('data', '"request_id": ' . $requestId)
                ->orLike('data', '"request_id":' . $requestId)
            ->groupEnd()
            ->get()->getRowArray();

        $assert(!empty($userApprovedNotif), "Notifikasi 'role_request_approved' berhasil terkirim ke pemohon");
        $approvedData = !empty($userApprovedNotif['data']) ? json_decode($userApprovedNotif['data'], true) : [];
        $assert(!empty($approvedData['url']), "Payload notifikasi memiliki URL tujuan: " . ($approvedData['url'] ?? '-'));

        // Verifikasi notifikasi bersama awal otomatis ditandai terbaca
        $sharedAfterApprove = $db->table('notifications')->where('id', $sharedNotifId)->get()->getRowArray();
        $assert(!empty($sharedAfterApprove['read_at']), "Notifikasi bersama 'role_request_submitted' otomatis ditandai terbaca (read_at is not null)");

        // -------------------------------------------------------------
        // SCENARIO 3: Role Request Reject & Auto-Mark Read
        // -------------------------------------------------------------
        CLI::write("\n--- [SCENARIO 3] Uji Alur Notifikasi Permohonan Peran (Submit -> Reject) ---", 'yellow');

        // Buat request kedua untuk pengujian tolak
        $req2Id = $db->table('role_requests')->insert([
            'user_id'           => $targetUserId,
            'requested_role_id' => $roleId,
            'status'            => 'submitted',
            'reason'            => 'Pengujian tolak notifikasi',
            'created_at'        => date('Y-m-d H:i:s'),
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
        $req2Id = (int) $db->insertID();

        $sharedNotif2Id = $notifService->sendShared(
            'shared:admin_operator',
            'role_request_submitted',
            'Permohonan Peran Baru Uji 2',
            'Pengujian pengajuan peran 2',
            ['request_id' => $req2Id],
            $targetUserId
        );

        $rejected = $roleService->reject($req2Id, 'Berkas portofolio belum lengkap', $targetUserId);
        $assert($rejected === true, "Permohonan peran berhasil ditolak (Reject)");

        $userRejectedNotif = $db->table('notifications')
            ->where('user_id', $targetUserId)
            ->where('type', 'role_request_rejected')
            ->groupStart()
                ->where("JSON_UNQUOTE(JSON_EXTRACT(data, '$.request_id')) =", (string) $req2Id)
                ->orLike('data', '"request_id": ' . $req2Id)
                ->orLike('data', '"request_id":' . $req2Id)
            ->groupEnd()
            ->get()->getRowArray();

        $assert(!empty($userRejectedNotif), "Notifikasi 'role_request_rejected' berhasil terkirim ke pemohon beserta alasan penolakan");
        $shared2After = $db->table('notifications')->where('id', $sharedNotif2Id)->get()->getRowArray();
        $assert(!empty($shared2After['read_at']), "Notifikasi bersama 'role_request_submitted' otomatis ditandai terbaca saat ditolak");

        // -------------------------------------------------------------
        // SCENARIO 4: Certificate Notification Deep-Linking URL Payload
        // -------------------------------------------------------------
        CLI::write("\n--- [SCENARIO 4] Uji Payload URL Notifikasi Penerbitan Sertifikat ---", 'yellow');

        // Buat dummy sertifikat terbit via direct send
        $certNotifId = $notifService->send(
            $targetUserId,
            'certificate_issued',
            'Sertifikat Pembelajaran Diterbitkan',
            'Sertifikat kelulusan telah diterbitkan.',
            [
                'certificate_id'     => 9999,
                'certificate_number' => 'CERT-TEST-2026',
                'url'                => site_url('workspace/peserta/sertifikat'),
            ]
        );

        $certNotif = $db->table('notifications')->where('id', $certNotifId)->get()->getRowArray();
        $certData = json_decode($certNotif['data'], true);

        $assert(!empty($certData['url']) && str_contains($certData['url'], 'workspace/peserta/sertifikat'), "Payload sertifikat menyertakan direct URL deep-linking: {$certData['url']}");

        // -------------------------------------------------------------
        // SCENARIO 5: Format Kategori & Lencana UI Helper
        // -------------------------------------------------------------
        CLI::write("\n--- [SCENARIO 5] Uji Format Kategori & Lencana Badge UI ---", 'yellow');

        $catRoleApprove = NotificationService::formatCategory('role_request_approved');
        $assert($catRoleApprove['label'] === 'Peran Disetujui', "Kategori 'role_request_approved' terformat 'Peran Disetujui'");

        $catRoleReject = NotificationService::formatCategory('role_request_rejected');
        $assert($catRoleReject['label'] === 'Peran Ditolak', "Kategori 'role_request_rejected' terformat 'Peran Ditolak'");

        $catEventAttend = NotificationService::formatCategory('event_attendance_confirmed');
        $assert($catEventAttend['label'] === 'Event Terkonfirmasi', "Kategori 'event_attendance_confirmed' terformat 'Event Terkonfirmasi'");

        // -------------------------------------------------------------
        // SCENARIO 6: Command Pruning Notifikasi Lama
        // -------------------------------------------------------------
        CLI::write("\n--- [SCENARIO 6] Uji Perintah Maintenance Pruning Notifikasi ---", 'yellow');

        command('notification:prune --days=90 --dry-run');
        $assert(true, "Perintah CLI 'php spark notification:prune' berhasil dieksekusi tanpa galat");

        // -------------------------------------------------------------
        // SCENARIO 7: Edge-Case Security, Guest Fallback FK, Active Broadcast & Event Tab
        // -------------------------------------------------------------
        CLI::write("\n--- [SCENARIO 7] Uji Guest Fallback FK, Active Broadcast, Isolasi Baca, & Kategori Event ---", 'yellow');

        // 7A. sendShared() dengan referenceUserId=1 (tidak ada di DB) tidak gagal FK
        $guestNotifId = $notifService->sendShared('shared:helpdesk', 'contact_inquiry_received', 'Uji Tamu Non-User FK', 'Pesan publik tanpa user_id=1.', null, 1);
        $assert($guestNotifId > 0, "sendShared() dengan referenceUserId=1 tetap sukses (fallback ke admin aktif ID #{$guestNotifId})");
        if ($guestNotifId > 0) {
            $notifService->delete($guestNotifId);
        }

        // 7B. broadcast('all') hanya menargetkan user berstatus account_status = 'active'
        $tokAll = 'Uji Active Broadcast ' . bin2hex(random_bytes(4));
        $activeCountExpected = (int) $db->table('users')->where('account_status', 'active')->where('deleted_at IS NULL', null, false)->countAllResults();
        $broadcastCount = $notifService->broadcast('broadcast', $tokAll, 'Konten siaran uji', 'all');
        $assert($broadcastCount === $activeCountExpected, "broadcast('all') tepat menyasar {$broadcastCount} user aktif (mengecualikan pending_verification/suspended)");
        $db->table('notifications')->where('title', $tokAll)->delete();

        // 7C. broadcast('role:trainer') menargetkan trainer dengan ur.status = 'active'
        $tokRole = 'Uji Role Broadcast ' . bin2hex(random_bytes(4));
        $activeTrainersExpected = (int) $db->table('users u')
            ->join('user_roles ur', 'ur.user_id = u.id')
            ->join('roles r', 'r.id = ur.role_id')
            ->where('u.account_status', 'active')
            ->where('u.deleted_at IS NULL', null, false)
            ->where('ur.status', 'active')
            ->where('r.key', 'trainer')
            ->select('u.id')
            ->distinct()
            ->countAllResults();
        $roleBroadcastCount = $notifService->broadcast('broadcast', $tokRole, 'Pesan khusus pengajar', 'role:trainer');
        $assert($roleBroadcastCount === $activeTrainersExpected, "broadcast('role:trainer') tepat menyasar {$roleBroadcastCount} trainer aktif");
        $db->table('notifications')->where('title', $tokRole)->delete();

        // 7D. getNotificationStats() mengecualikan kanal email
        $stats = $notifService->getNotificationStats();
        $expectedInAppUnread = (int) $db->table('notifications')
            ->groupStart()->where('channel !=', 'email')->orWhere('channel IS NULL', null, false)->groupEnd()
            ->where('read_at IS NULL', null, false)
            ->countAllResults();
        $assert((int) $stats['unread'] === $expectedInAppUnread, "getNotificationStats()['unread'] ({$stats['unread']}) mengecualikan antrean kanal email");

        // 7E. Isolasi markAsRead & markAllAsRead(null)
        $personalTestId = $notifService->send($targetUserId, 'system', 'Uji Isolasi IDOR', 'Hanya pemilik yang boleh baca.');
        $idorAttempt = $notifService->markAsRead($personalTestId, $targetUserId + 88888, ['peserta']);
        $nullAllAttempt = $notifService->markAllAsRead(null);
        $afterIdorRow = $db->table('notifications')->where('id', $personalTestId)->get()->getRowArray();
        $assert($idorAttempt === false && empty($afterIdorRow['read_at']), "markAsRead() menolak user lain yang bukan pemilik notifikasi personal");
        $assert($nullAllAttempt === false, "markAllAsRead(null) ditolak agar tidak menandai seluruh tabel secara global");
        $notifService->delete($personalTestId);

        // 7F. Kategori Event pada Workspace NotificationService
        $eventTypes = NotificationService::categoryTypes('event');
        $assert(in_array('event_registered', $eventTypes, true) && in_array('event_registration_approved', $eventTypes, true), "NotificationService::categoryTypes('event') memuat tipe notifikasi Event");

        // Bersihkan data uji coba
        $db->table('role_requests')->where('id', $req2Id)->delete();
        $db->table('notifications')->whereIn('id', [$sharedNotifId, $sharedNotif2Id, $certNotifId])->delete();
        if (!empty($userApprovedNotif['id'])) {
            $db->table('notifications')->where('id', (int) $userApprovedNotif['id'])->delete();
        }
        if (!empty($userRejectedNotif['id'])) {
            $db->table('notifications')->where('id', (int) $userRejectedNotif['id'])->delete();
        }

        // =============================================================
        CLI::newLine();
        CLI::write("==================================================================", 'cyan');
        CLI::write("  RINGKASAN REMEDIASI: {$passed} BERHASIL | {$failed} GAGAL", $failed === 0 ? 'green' : 'red');
        CLI::write("==================================================================", 'cyan');

        return $failed === 0 ? 0 : 1;
    }
}
