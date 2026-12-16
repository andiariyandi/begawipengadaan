<?php

namespace App\Services\Communication;

use App\Models\Communication\MeetingActionItemModel;
use App\Models\Communication\MeetingInvitationModel;
use App\Models\Communication\MeetingMinuteModel;
use App\Models\Communication\MeetingPollModel;
use App\Services\AuditService;
use App\Services\EventRundownService;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Layanan Domain Manajemen Rapat Kedinasan Terintegrasi.
 *
 * Menangani:
 * - Kategori & kode/QR akses rapat kedinasan (terbuka & tertutup)
 * - Pengaturan daftar undangan multi-mode (By User, By OPD, & gabungan)
 * - Verifikasi undangan + alur non-undangan + check-in satu pintu tanpa kode presensi terpisah
 * - Live Attendance & pengurutan daftar hadir (manual 1, 2, 3... + otomatis timestamp)
 * - Polling keputusan rapat, Dokumentasi kegiatan, Notulen & Berita Acara, serta Matriks RTL
 * - Pelacakan 12 kelengkapan administrasi 3 fase (Sebelum, Saat, & Setelah Rapat)
 */
class MeetingService
{
    public const CATEGORY_EVENT   = 'event';
    public const CATEGORY_MEETING = 'rapat';

    private ConnectionInterface $db;
    private AuditService $audit;
    private MeetingInvitationModel $invitations;
    private MeetingPollModel $polls;
    private MeetingMinuteModel $minutes;
    private MeetingActionItemModel $actionItems;

    public function __construct(?ConnectionInterface $db = null)
    {
        $this->db          = $db ?? db_connect();
        $this->audit       = new AuditService();
        $this->invitations = new MeetingInvitationModel($this->db);
        $this->polls       = new MeetingPollModel($this->db);
        $this->minutes     = new MeetingMinuteModel($this->db);
        $this->actionItems = new MeetingActionItemModel($this->db);
    }

    public static function meetingTypes(): array
    {
        return [
            'rapat_koordinasi' => 'Rapat Koordinasi',
            'rapat_internal'   => 'Rapat Internal',
            'rapat_pimpinan'   => 'Rapat Pimpinan',
            'rapat_evaluasi'   => 'Rapat Evaluasi',
            'rapat_pembahasan' => 'Rapat Pembahasan',
            'rapat_kedinasan'  => 'Rapat Kedinasan Lainnya',
        ];
    }

    public static function materialCategories(): array
    {
        return [
            'surat_undangan'     => 'Surat Undangan Rapat',
            'agenda_susunan'     => 'Agenda / Susunan Acara',
            'materi_paparan'     => 'Materi / Bahan Paparan',
            'dokumen_pendukung'  => 'Dokumen Pendukung / Draf',
            'virtual_background' => 'Virtual Background Rapat',
        ];
    }

    public static function isMeeting(array $event): bool
    {
        return strtolower(trim((string) ($event['event_category'] ?? self::CATEGORY_EVENT))) === self::CATEGORY_MEETING;
    }

    public static function formatTypeLabel(string $type): string
    {
        $meetingTypes = self::meetingTypes();
        if (isset($meetingTypes[$type])) {
            return $meetingTypes[$type];
        }

        return match (strtolower(trim($type))) {
            'webinar'   => 'Webinar',
            'bimtek'    => 'Bimbingan Teknis',
            'workshop'  => 'Workshop',
            'rakor'     => 'Rapat Koordinasi',
            'seminar'   => 'Seminar',
            'pelatihan' => 'Pelatihan',
            'klinik'    => 'Klinik Konsultasi',
            default     => ucwords(str_replace('_', ' ', $type)) ?: 'Kegiatan',
        };
    }

    public static function generateMeetingCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code     = 'RPT-';
        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $code;
    }

    public function generateUniqueMeetingCode(?int $ignoreEventId = null): string
    {
        for ($i = 0; $i < 20; $i++) {
            $candidate = self::generateMeetingCode();
            $hash      = hash('sha256', strtoupper($candidate));
            $qb        = $this->db->table('events')
                ->where('deleted_at IS NULL', null, false)
                ->groupStart()
                    ->where('meeting_code_hash', $hash)
                    ->orWhere('UPPER(meeting_code) = ' . $this->db->escape(strtoupper($candidate)), null, false)
                ->groupEnd();
            if ($ignoreEventId !== null && $ignoreEventId > 0) {
                $qb->where('id !=', $ignoreEventId);
            }
            if ($qb->countAllResults() === 0) {
                return $candidate;
            }
        }

        return self::generateMeetingCode() . random_int(10, 99);
    }

    public static function allowsExternalGuestSelfCheckIn(array $event, array $assessmentConfig = []): bool
    {
        if (! self::isMeeting($event)) {
            return false;
        }
        if (array_key_exists('allow_external_guest', $assessmentConfig)) {
            return ! empty($assessmentConfig['allow_external_guest']);
        }

        // Default: aktif pada rapat terbuka agar tamu non-akun bisa langsung konfirmasi hadir, nonaktif by default pada rapat tertutup
        return strtolower(trim((string) ($event['meeting_access_type'] ?? 'open'))) !== 'closed';
    }

    public static function generateQrToken(): string
    {
        return bin2hex(random_bytes(16));
    }

    public function ensureMeetingTokens(int $eventId): array
    {
        $event = $this->db->table('events')->where('id', $eventId)->where('deleted_at IS NULL')->get()->getRowArray();
        if (! $event) {
            return [];
        }

        $updates = [];
        if (empty($event['meeting_qr_token'])) {
            $updates['meeting_qr_token'] = self::generateQrToken();
        }
        if (($event['meeting_access_type'] ?? 'open') === 'closed' && empty($event['meeting_code'])) {
            $code                         = self::generateMeetingCode();
            $updates['meeting_code']      = $code;
            $updates['meeting_code_hash'] = hash('sha256', strtoupper($code));
        }

        if ($updates !== []) {
            $updates['updated_at'] = date('Y-m-d H:i:s');
            $this->db->table('events')->where('id', $eventId)->update($updates);
            $event = array_merge($event, $updates);
        }

        return $event;
    }

    public function regenerateMeetingCredentials(int $eventId, ?string $customCode = null, ?int $actorId = null): array
    {
        $code = strtoupper(trim((string) ($customCode ?? '')));
        if ($code !== '') {
            if (! preg_match('/^[A-Z0-9\-]{4,32}$/', $code)) {
                throw new \InvalidArgumentException('Kode rapat kustom harus 4–32 karakter (huruf kapital, angka, atau tanda hubung -).');
            }
            $codeHash = hash('sha256', $code);
            $dup      = $this->db->table('events')
                ->select('id')
                ->where('id !=', $eventId)
                ->where('deleted_at IS NULL')
                ->groupStart()
                    ->where('meeting_code_hash', $codeHash)
                    ->orWhere('UPPER(meeting_code) = ' . $this->db->escape($code), null, false)
                ->groupEnd()
                ->get()->getRowArray();
            if ($dup) {
                throw new \InvalidArgumentException("Kode Rapat '{$code}' sudah digunakan pada agenda rapat lain. Gunakan kode yang unik.");
            }
        } else {
            for ($attempt = 0; $attempt < 6; $attempt++) {
                $candidate     = self::generateMeetingCode();
                $candidateHash = hash('sha256', $candidate);
                $dupAuto       = $this->db->table('events')
                    ->select('id')
                    ->where('id !=', $eventId)
                    ->where('deleted_at IS NULL')
                    ->groupStart()
                        ->where('meeting_code_hash', $candidateHash)
                        ->orWhere('UPPER(meeting_code) = ' . $this->db->escape($candidate), null, false)
                    ->groupEnd()
                    ->get()->getRowArray();
                if (! $dupAuto) {
                    $code = $candidate;
                    break;
                }
            }
            if ($code === '') {
                $code = self::generateMeetingCode();
            }
        }
        $qrToken = self::generateQrToken();

        $this->db->transStart();
        $this->db->query('SELECT id FROM events WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$eventId]);
        $this->db->table('events')->where('id', $eventId)->update([
            'meeting_code'      => $code,
            'meeting_code_hash' => hash('sha256', $code),
            'meeting_qr_token'  => $qrToken,
            'updated_by'        => $actorId,
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
        $this->db->transComplete();

        $this->audit->log($actorId, 'meeting.credentials.regenerate', 'events', 'event', $eventId, ['code_updated' => true]);

        return ['meeting_code' => $code, 'meeting_qr_token' => $qrToken];
    }

    public function credentialDigest(array $event): string
    {
        return hash('sha256', (string) ($event['meeting_qr_token'] ?? '') . '|' . (string) ($event['meeting_code_hash'] ?? ''));
    }

    public function isMeetingSessionUnlocked(array $event): bool
    {
        $eventId = (int) ($event['id'] ?? 0);
        if ($eventId <= 0) {
            return false;
        }
        $stored = session()->get('meeting_unlocked_' . $eventId);
        if (! is_string($stored) || $stored === '') {
            return false;
        }
        return hash_equals($this->credentialDigest($event), $stored);
    }

    public function markMeetingUnlocked(array $event): void
    {
        $eventId = (int) ($event['id'] ?? 0);
        if ($eventId > 0) {
            session()->set('meeting_unlocked_' . $eventId, $this->credentialDigest($event));
        }
    }

    public function verifyMeetingCode(array $event, string $rawCode): bool
    {
        $candidate = strtoupper(trim($rawCode));
        if ($candidate === '') {
            return false;
        }
        $stored = strtoupper(trim((string) ($event['meeting_code'] ?? '')));
        if ($stored !== '' && hash_equals($stored, $candidate)) {
            return true;
        }
        $hash = (string) ($event['meeting_code_hash'] ?? '');

        return $hash !== '' && hash_equals($hash, hash('sha256', $candidate));
    }

    public function verifyQrToken(array $event, string $token): bool
    {
        $stored = trim((string) ($event['meeting_qr_token'] ?? ''));
        $token  = trim($token);

        return $stored !== '' && $token !== '' && hash_equals($stored, $token);
    }

    // =========================================================================
    // DAFTAR UNDANGAN (BY USER & BY OPD)
    // =========================================================================

    public function listInvitations(int $eventId): array
    {
        return $this->invitations->listByEvent($eventId);
    }

    public function listAllActiveOpdsWithCount(): array
    {
        return $this->db->table('organization_units ou')
            ->select('ou.id, ou.code, ou.name, ou.type, ou.sort_order, COUNT(u.id) AS active_user_count')
            ->join('asn_profiles ap', 'ap.organization_unit_id = ou.id', 'left')
            ->join('users u', 'u.id = ap.user_id AND u.deleted_at IS NULL AND u.account_status = "active"', 'left')
            ->where('ou.is_active', 1)
            ->groupBy('ou.id')
            ->orderBy('ou.sort_order', 'ASC')
            ->orderBy('ou.name', 'ASC')
            ->get()->getResultArray();
    }

    /**
     * Sinkronisasi daftar undangan rapat (menghapus/menambah pilihan user & OPD).
     */
    public function syncInvitations(
        int $eventId,
        array $userIds,
        array $opdIds,
        array $roleLabels = [],
        ?int $actorId = null,
        ?array $manualInvitees = null
    ): array {
        $cleanUsers = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn ($v) => $v > 0)));
        $cleanOpds  = array_values(array_unique(array_filter(array_map('intval', $opdIds), static fn ($v) => $v > 0)));
        $now        = date('Y-m-d H:i:s');

        $this->db->transStart();

        // Hapus user yang tidak lagi terpilih
        $uDel = $this->db->table('meeting_invitations')
            ->where('event_id', $eventId)
            ->where('target_type', 'user');
        if ($cleanUsers !== []) {
            $uDel->whereNotIn('user_id', $cleanUsers);
        }
        $uDel->delete();

        // Hapus OPD yang tidak lagi terpilih
        $oDel = $this->db->table('meeting_invitations')
            ->where('event_id', $eventId)
            ->where('target_type', 'opd');
        if ($cleanOpds !== []) {
            $oDel->whereNotIn('organization_unit_id', $cleanOpds);
        }
        $oDel->delete();

        foreach ($cleanUsers as $uid) {
            $exists = $this->db->table('meeting_invitations')
                ->where('event_id', $eventId)
                ->where('target_type', 'user')
                ->where('user_id', $uid)
                ->get()->getRowArray();
            $role = trim((string) ($roleLabels['user_' . $uid] ?? ($exists['role_label'] ?? 'Peserta Undangan')));
            if ($exists) {
                $this->db->table('meeting_invitations')->where('id', $exists['id'])->update([
                    'role_label' => $role ?: null,
                    'updated_at' => $now,
                ]);
            } else {
                $this->db->table('meeting_invitations')->insert([
                    'event_id'             => $eventId,
                    'target_type'          => 'user',
                    'user_id'              => $uid,
                    'organization_unit_id' => null,
                    'role_label'           => $role ?: null,
                    'invited_by'           => $actorId,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ]);
            }
        }

        foreach ($cleanOpds as $opdId) {
            $exists = $this->db->table('meeting_invitations')
                ->where('event_id', $eventId)
                ->where('target_type', 'opd')
                ->where('organization_unit_id', $opdId)
                ->get()->getRowArray();
            $role = trim((string) ($roleLabels['opd_' . $opdId] ?? ($exists['role_label'] ?? 'Perwakilan OPD')));
            if ($exists) {
                $this->db->table('meeting_invitations')->where('id', $exists['id'])->update([
                    'role_label' => $role ?: null,
                    'updated_at' => $now,
                ]);
            } else {
                $this->db->table('meeting_invitations')->insert([
                    'event_id'             => $eventId,
                    'target_type'          => 'opd',
                    'user_id'              => null,
                    'organization_unit_id' => $opdId,
                    'role_label'           => $role ?: null,
                    'invited_by'           => $actorId,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ]);
            }
        }

        // Perbarui label peran inline bagi undangan manual eksisting
        foreach ($roleLabels as $k => $lbl) {
            if (is_string($k) && str_starts_with($k, 'manual_')) {
                $mId = (int) substr($k, 7);
                if ($mId > 0) {
                    $this->db->table('meeting_invitations')
                        ->where('id', $mId)
                        ->where('event_id', $eventId)
                        ->where('target_type', 'manual')
                        ->update([
                            'role_label' => trim((string) $lbl) ?: null,
                            'updated_at' => $now,
                        ]);
                }
            }
        }

        $manualCount = 0;
        if ($manualInvitees !== null) {
            $this->db->table('meeting_invitations')
                ->where('event_id', $eventId)
                ->where('target_type', 'manual')
                ->delete();

            foreach ($manualInvitees as $miRow) {
                if (! is_array($miRow)) {
                    continue;
                }
                $mName = trim((string) ($miRow['name'] ?? $miRow['manual_name'] ?? ''));
                if ($mName === '') {
                    continue;
                }
                $mInst    = trim((string) ($miRow['institution'] ?? $miRow['manual_institution'] ?? ''));
                $mRole    = trim((string) ($miRow['role_label'] ?? ''));
                $mContact = trim((string) ($miRow['contact'] ?? $miRow['manual_contact'] ?? ''));
                $this->db->table('meeting_invitations')->insert([
                    'event_id'           => $eventId,
                    'target_type'        => 'manual',
                    'user_id'            => null,
                    'organization_unit_id' => null,
                    'manual_name'        => $mName,
                    'manual_institution' => $mInst !== '' ? $mInst : null,
                    'manual_contact'     => $mContact !== '' ? $mContact : null,
                    'role_label'         => $mRole !== '' ? $mRole : 'Tamu Undangan',
                    'invited_by'         => $actorId,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
                $manualCount++;
            }
        } else {
            $manualCount = (int) $this->db->table('meeting_invitations')
                ->where('event_id', $eventId)
                ->where('target_type', 'manual')
                ->countAllResults();
        }

        $this->db->transComplete();

        $this->reconcileParticipantInvitationStatuses($eventId);

        $this->audit->log($actorId, 'meeting.invitations.sync', 'meeting_invitations', 'event', $eventId, [
            'user_count'   => count($cleanUsers),
            'opd_count'    => count($cleanOpds),
            'manual_count' => $manualCount,
        ]);

        return ['user_count' => count($cleanUsers), 'opd_count' => count($cleanOpds), 'manual_count' => $manualCount];
    }

    /**
     * Tambah satu entri target undangan manual (peserta tidak terdaftar di BegawiPengadaan).
     */
    public function addManualInvitation(int $eventId, array $input, ?int $actorId = null): int
    {
        $name = trim((string) ($input['manual_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Nama peserta / pihak yang diundang wajib diisi.');
        }

        $inst    = trim((string) ($input['manual_institution'] ?? ''));
        $role    = trim((string) ($input['role_label'] ?? ''));
        $contact = trim((string) ($input['manual_contact'] ?? ''));
        $notes   = trim((string) ($input['notes'] ?? ''));
        $now     = date('Y-m-d H:i:s');

        $existingManuals = $this->db->table('meeting_invitations')
            ->where('event_id', $eventId)
            ->where('target_type', 'manual')
            ->get()->getResultArray();
        $needle = mb_strtolower($name);
        foreach ($existingManuals as $em) {
            if (mb_strtolower(trim((string) ($em['manual_name'] ?? ''))) === $needle) {
                throw new \InvalidArgumentException('Undangan manual atas nama "' . $name . '" sudah terdaftar dalam daftar undangan.');
            }
        }

        $this->db->table('meeting_invitations')->insert([
            'event_id'             => $eventId,
            'target_type'          => 'manual',
            'user_id'              => null,
            'organization_unit_id' => null,
            'manual_name'          => $name,
            'manual_institution'   => $inst !== '' ? $inst : null,
            'manual_contact'       => $contact !== '' ? $contact : null,
            'role_label'           => $role !== '' ? $role : 'Tamu Undangan',
            'notes'                => $notes !== '' ? $notes : null,
            'invited_by'           => $actorId,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);
        $invId = (int) $this->db->insertID();

        $this->reconcileParticipantInvitationStatuses($eventId);
        $this->audit->log($actorId, 'meeting.invitations.manual_add', 'meeting_invitations', 'meeting_invitation', $invId, ['event_id' => $eventId, 'manual_name' => $name]);

        return $invId;
    }

    public function updateManualInvitation(int $eventId, int $invitationId, array $input, ?int $actorId = null): void
    {
        $row = $this->db->table('meeting_invitations')
            ->where(['id' => $invitationId, 'event_id' => $eventId, 'target_type' => 'manual'])
            ->get()->getRowArray();
        if (! $row) {
            throw new \RuntimeException('Entri undangan manual tidak ditemukan.');
        }

        $name = trim((string) ($input['manual_name'] ?? ''));
        if ($name === '') {
            throw new \InvalidArgumentException('Nama peserta / pihak yang diundang wajib diisi.');
        }

        $others = $this->db->table('meeting_invitations')
            ->where('event_id', $eventId)
            ->where('target_type', 'manual')
            ->where('id !=', $invitationId)
            ->get()->getResultArray();
        $needle = mb_strtolower($name);
        foreach ($others as $ot) {
            if (mb_strtolower(trim((string) ($ot['manual_name'] ?? ''))) === $needle) {
                throw new \InvalidArgumentException('Nama "' . $name . '" sudah digunakan oleh entri undangan manual lain.');
            }
        }

        $inst    = trim((string) ($input['manual_institution'] ?? ''));
        $role    = trim((string) ($input['role_label'] ?? ''));
        $contact = trim((string) ($input['manual_contact'] ?? ''));
        $now     = date('Y-m-d H:i:s');

        $this->db->table('meeting_invitations')->where('id', $invitationId)->update([
            'manual_name'        => $name,
            'manual_institution' => $inst !== '' ? $inst : null,
            'manual_contact'     => $contact !== '' ? $contact : null,
            'role_label'         => $role !== '' ? $role : 'Tamu Undangan',
            'updated_at'         => $now,
        ]);

        $this->reconcileParticipantInvitationStatuses($eventId);
        $this->audit->log($actorId, 'meeting.invitations.manual_update', 'meeting_invitations', 'meeting_invitation', $invitationId, ['event_id' => $eventId, 'manual_name' => $name]);
    }

    /**
     * Tambah atau perbarui peserta manual (tidak memiliki akun terdaftar di BegawiPengadaan).
     */
    public function addManualGuestParticipant(int $eventId, array $input, ?int $actorId = null, string $accessMethod = 'manual_admin'): int
    {
        $guestName = trim((string) ($input['guest_name'] ?? ''));
        if ($guestName === '') {
            throw new \InvalidArgumentException('Nama lengkap peserta manual wajib diisi.');
        }

        $guestId      = trim((string) ($input['guest_identifier'] ?? ''));
        $guestEmail   = trim((string) ($input['guest_email'] ?? ''));
        $guestPhone   = trim((string) ($input['guest_phone'] ?? ''));
        $institution  = trim((string) ($input['attendance_institution'] ?? ''));
        $position     = trim((string) ($input['attendance_position'] ?? ''));
        $reason       = trim((string) ($input['participation_reason'] ?? ''));
        $note         = trim((string) ($input['participant_note'] ?? ''));
        $invStatusReq = strtolower(trim((string) ($input['invitation_status'] ?? 'auto')));
        $defaultAtt   = (($input['mark_present'] ?? '1') === '1') ? 'present' : 'registered';
        $attStatusReq = strtolower(trim((string) ($input['attendance_status'] ?? $defaultAtt)));
        $manualInvId  = (int) ($input['manual_invitation_id'] ?? 0);

        $matchedInv = null;
        if ($manualInvId > 0) {
            $matchedInv = $this->db->table('meeting_invitations')
                ->where('id', $manualInvId)
                ->where('event_id', $eventId)
                ->where('target_type', 'manual')
                ->get()->getRowArray();
        }
        if (! $matchedInv) {
            $manualInvs = $this->db->table('meeting_invitations')
                ->where('event_id', $eventId)
                ->where('target_type', 'manual')
                ->get()->getResultArray();
            $needle = mb_strtolower($guestName);
            foreach ($manualInvs as $mi) {
                if (mb_strtolower(trim((string) ($mi['manual_name'] ?? ''))) === $needle) {
                    $matchedInv = $mi;
                    break;
                }
            }
        }

        if (in_array($invStatusReq, ['invited_manual', 'uninvited', 'general'], true)) {
            $invitationStatus = $invStatusReq;
        } else {
            $totalInv = (int) $this->db->table('meeting_invitations')->where('event_id', $eventId)->countAllResults();
            if ($matchedInv) {
                $invitationStatus = 'invited_manual';
            } elseif ($totalInv > 0) {
                $invitationStatus = 'uninvited';
            } else {
                $invitationStatus = 'general';
            }
        }

        if ($matchedInv) {
            if ($institution === '') {
                $institution = (string) ($matchedInv['manual_institution'] ?? '');
            }
            if ($position === '') {
                $position = (string) ($matchedInv['role_label'] ?? '');
            }
            if ($guestPhone === '' && $guestEmail === '' && ! empty($matchedInv['manual_contact'])) {
                $cRaw = trim((string) $matchedInv['manual_contact']);
                if (str_contains($cRaw, '@') && filter_var($cRaw, FILTER_VALIDATE_EMAIL)) {
                    $guestEmail = $cRaw;
                } else {
                    $guestPhone = $cRaw;
                }
            }
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $evRow = $this->db->query('SELECT id, status, event_category FROM events WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$eventId])->getRowArray();
        if (! $evRow || in_array(strtolower((string) ($evRow['status'] ?? '')), ['cancelled', 'archived'], true)) {
            $this->db->transRollback();
            throw new \RuntimeException('Kegiatan tidak ditemukan atau berstatus dibatalkan/diarsipkan.');
        }

        // Cek duplikasi baris tamu manual non-cancelled pada event yang sama
        $existingGuests = $this->db->table('event_registrations')
            ->where('event_id', $eventId)
            ->where('user_id IS NULL', null, false)
            ->where('status !=', 'cancelled')
            ->get()->getResultArray();
        $matchedGuestReg = null;
        $needleName      = mb_strtolower($guestName);
        foreach ($existingGuests as $eg) {
            $sameName  = mb_strtolower(trim((string) ($eg['guest_name'] ?? ''))) === $needleName;
            $sameId    = $guestId !== '' && trim((string) ($eg['guest_identifier'] ?? '')) === $guestId;
            $sameEmail = $guestEmail !== '' && strcasecmp(trim((string) ($eg['guest_email'] ?? '')), $guestEmail) === 0;
            if ($sameId || $sameEmail || $sameName) {
                $matchedGuestReg = $eg;
                break;
            }
        }

        if ($matchedGuestReg) {
            $regId      = (int) $matchedGuestReg['id'];
            $updateCols = [
                'invitation_status'      => $invitationStatus,
                'representation_type'    => $invitationStatus === 'uninvited' ? 'additional' : 'invited',
                'updated_at'             => $now,
            ];
            if ($institution !== '' && empty($matchedGuestReg['attendance_institution'])) {
                $updateCols['attendance_institution'] = $institution;
            }
            if ($position !== '' && empty($matchedGuestReg['attendance_position'])) {
                $updateCols['attendance_position'] = $position;
            }
            if ($guestId !== '' && empty($matchedGuestReg['guest_identifier'])) {
                $updateCols['guest_identifier'] = $guestId;
            }
            if ($guestEmail !== '' && empty($matchedGuestReg['guest_email'])) {
                $updateCols['guest_email'] = $guestEmail;
            }
            if ($guestPhone !== '' && empty($matchedGuestReg['guest_phone'])) {
                $updateCols['guest_phone'] = $guestPhone;
            }
            if ($reason !== '' && empty($matchedGuestReg['participation_reason'])) {
                $updateCols['participation_reason'] = $reason;
            }
            $this->db->table('event_registrations')->where('id', $regId)->update($updateCols);

            if (in_array($attStatusReq, ['present', 'excused', 'absent'], true)) {
                $exAtt = $this->db->table('attendances')->where('event_registration_id', $regId)->get()->getRowArray();
                if ($exAtt) {
                    $attUpd = ['status' => $attStatusReq, 'updated_at' => $now];
                    if (strtolower((string) ($exAtt['status'] ?? '')) !== $attStatusReq) {
                        $attUpd['recorded_by'] = $actorId;
                        $attUpd['recorded_at'] = $now;
                    }
                    $this->db->table('attendances')->where('id', $exAtt['id'])->update($attUpd);
                } else {
                    $this->db->table('attendances')->insert([
                        'event_registration_id' => $regId,
                        'status'                => $attStatusReq,
                        'recorded_by'           => $actorId,
                        'recorded_at'           => $now,
                        'notes'                 => 'Konfirmasi hadir manual (Non-akun Begawi)',
                        'created_at'            => $now,
                        'updated_at'            => $now,
                    ]);
                }
            }
        } else {
            $this->db->table('event_registrations')->insert([
                'event_id'               => $eventId,
                'user_id'                => null,
                'guest_name'             => $guestName,
                'guest_identifier'       => $guestId !== '' ? $guestId : null,
                'guest_email'            => $guestEmail !== '' ? $guestEmail : null,
                'guest_phone'            => $guestPhone !== '' ? $guestPhone : null,
                'status'                 => 'registered',
                'invitation_status'      => $invitationStatus,
                'representation_type'    => $invitationStatus === 'uninvited' ? 'additional' : 'invited',
                'attendance_institution' => $institution !== '' ? $institution : null,
                'attendance_position'    => $position !== '' ? $position : null,
                'participation_reason'   => $reason !== '' ? $reason : null,
                'participant_note'       => $note !== '' ? $note : null,
                'access_method'          => $accessMethod,
                'status_reason'          => $accessMethod === 'manual_admin' ? 'manual_guest_add' : 'guest_self_checkin',
                'registered_at'          => $now,
                'created_at'             => $now,
                'updated_at'             => $now,
            ]);
            $regId = (int) $this->db->insertID();

            if (in_array($attStatusReq, ['present', 'excused', 'absent'], true)) {
                $this->db->table('attendances')->insert([
                    'event_registration_id' => $regId,
                    'status'                => $attStatusReq,
                    'recorded_by'           => $actorId,
                    'recorded_at'           => $now,
                    'notes'                 => $accessMethod === 'manual_admin'
                        ? 'Input manual Admin (Peserta non-akun Begawi)'
                        : 'Check-in mandiri Tamu Non-Akun via QR/Kode Rapat',
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ]);
            }
        }
        $this->db->transComplete();

        if (! $this->db->transStatus() || $regId <= 0) {
            throw new \RuntimeException('Gagal menyimpan peserta manual ke daftar hadir.');
        }

        $this->audit->log($actorId, 'meeting.guest.add', 'event_registrations', 'event_registration', $regId, [
            'event_id'          => $eventId,
            'guest_name'        => $guestName,
            'invitation_status' => $invitationStatus,
            'attendance_status' => $attStatusReq,
            'updated_existing'  => $matchedGuestReg !== null,
        ]);

        return $regId;
    }

    public function updateManualGuestParticipant(int $eventId, int $regId, array $input, ?int $actorId = null): void
    {
        $row = $this->db->table('event_registrations')
            ->where(['id' => $regId, 'event_id' => $eventId])
            ->where('user_id IS NULL', null, false)
            ->get()->getRowArray();
        if (! $row) {
            throw new \RuntimeException('Data peserta manual non-akun tidak ditemukan.');
        }

        $guestName = trim((string) ($input['guest_name'] ?? ''));
        if ($guestName === '') {
            throw new \InvalidArgumentException('Nama lengkap peserta manual wajib diisi.');
        }

        $invStat = strtolower(trim((string) ($input['invitation_status'] ?? ($row['invitation_status'] ?? 'general'))));
        if (! in_array($invStat, ['invited_manual', 'uninvited', 'general'], true)) {
            $invStat = (string) ($row['invitation_status'] ?? 'general');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('event_registrations')->where('id', $regId)->update([
            'guest_name'             => $guestName,
            'guest_identifier'       => trim((string) ($input['guest_identifier'] ?? '')) ?: null,
            'guest_email'            => trim((string) ($input['guest_email'] ?? '')) ?: null,
            'guest_phone'            => trim((string) ($input['guest_phone'] ?? '')) ?: null,
            'attendance_institution' => trim((string) ($input['attendance_institution'] ?? '')) ?: null,
            'attendance_position'    => trim((string) ($input['attendance_position'] ?? '')) ?: null,
            'participation_reason'   => trim((string) ($input['participation_reason'] ?? '')) ?: null,
            'invitation_status'      => $invStat,
            'representation_type'    => $invStat === 'uninvited' ? 'additional' : 'invited',
            'updated_at'             => $now,
        ]);

        $this->audit->log($actorId, 'meeting.guest.update', 'event_registrations', 'event_registration', $regId, [
            'event_id'   => $eventId,
            'guest_name' => $guestName,
        ]);
    }

    public function removeParticipantRegistration(int $eventId, int $regId, ?int $actorId = null): void
    {
        $row = $this->db->table('event_registrations')
            ->where(['id' => $regId, 'event_id' => $eventId])
            ->get()->getRowArray();
        if (! $row) {
            throw new \RuntimeException('Data kepesertaan tidak ditemukan.');
        }

        $this->db->transStart();
        $this->db->table('attendances')->where('event_registration_id', $regId)->delete();
        $this->db->table('event_registrations')->where('id', $regId)->delete();
        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Gagal menghapus entri peserta dari daftar.');
        }

        $this->audit->log($actorId, 'meeting.participant.remove', 'event_registrations', 'event_registration', $regId, [
            'event_id' => $eventId,
            'is_guest' => empty($row['user_id']),
            'name'     => $row['guest_name'] ?? ('User #' . ($row['user_id'] ?? 0)),
        ]);
    }

    /**
     * Sinkronisasi ulang status undangan (`invitation_status`) peserta terdaftar saat daftar undangan diperbarui.
     */
    public function reconcileParticipantInvitationStatuses(int $eventId): int
    {
        $regs = $this->db->table('event_registrations')
            ->select('id, user_id, guest_name, invitation_status, representation_type')
            ->where('event_id', $eventId)
            ->where('status !=', 'cancelled')
            ->get()->getResultArray();

        $allInvRows = $this->db->table('meeting_invitations')
            ->select('target_type, manual_name')
            ->where('event_id', $eventId)
            ->get()->getResultArray();
        $totalInvCount = count($allInvRows);
        $manualNameSet = [];
        foreach ($allInvRows as $mr) {
            if (($mr['target_type'] ?? '') === 'manual') {
                $k = mb_strtolower(trim((string) ($mr['manual_name'] ?? '')));
                if ($k !== '') {
                    $manualNameSet[$k] = true;
                }
            }
        }

        $updated = 0;
        $now     = date('Y-m-d H:i:s');
        foreach ($regs as $r) {
            $uid = (int) ($r['user_id'] ?? 0);
            if ($uid <= 0) {
                $gName = mb_strtolower(trim((string) ($r['guest_name'] ?? '')));
                $curSt = (string) ($r['invitation_status'] ?? 'general');
                $curRp = (string) ($r['representation_type'] ?? 'invited');
                if ($totalInvCount === 0) {
                    $newSt = 'general';
                    $newRp = 'invited';
                } elseif ($gName !== '' && isset($manualNameSet[$gName])) {
                    $newSt = 'invited_manual';
                    $newRp = 'invited';
                } else {
                    $newSt = 'uninvited';
                    $newRp = 'additional';
                }
                if ($curSt !== $newSt || $curRp !== $newRp) {
                    $this->db->table('event_registrations')
                        ->where('id', (int) $r['id'])
                        ->update([
                            'invitation_status'   => $newSt,
                            'representation_type' => $newRp,
                            'updated_at'          => $now,
                        ]);
                    $updated++;
                }
                continue;
            }
            $match     = $this->matchUserInvitation($eventId, $uid);
            $newStatus = (string) ($match['invitation_status'] ?? 'general');
            if ((string) ($r['invitation_status'] ?? 'general') !== $newStatus) {
                $this->db->table('event_registrations')
                    ->where('id', (int) $r['id'])
                    ->update([
                        'invitation_status' => $newStatus,
                        'updated_at'        => $now,
                    ]);
                $updated++;
            }
        }

        return $updated;
    }

    public function addInvitation(
        int $eventId,
        string $targetType,
        int $targetId,
        ?string $roleLabel = null,
        ?int $quota = null,
        ?string $notes = null,
        ?int $actorId = null
    ): bool {
        if ($targetId <= 0 || ! in_array($targetType, ['user', 'opd'], true)) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        $col = $targetType === 'user' ? 'user_id' : 'organization_unit_id';

        $exists = $this->db->table('meeting_invitations')
            ->where('event_id', $eventId)
            ->where('target_type', $targetType)
            ->where($col, $targetId)
            ->get()->getRowArray();

        $data = [
            'role_label'    => trim((string) $roleLabel) !== '' ? trim((string) $roleLabel) : null,
            'invited_quota' => ($quota !== null && $quota > 0) ? $quota : null,
            'notes'         => trim((string) $notes) !== '' ? trim((string) $notes) : null,
            'updated_at'    => $now,
        ];

        if ($exists) {
            $ok = (bool) $this->db->table('meeting_invitations')->where('id', $exists['id'])->update($data);
        } else {
            $ok = (bool) $this->db->table('meeting_invitations')->insert(array_merge($data, [
                'event_id'             => $eventId,
                'target_type'          => $targetType,
                'user_id'              => $targetType === 'user' ? $targetId : null,
                'organization_unit_id' => $targetType === 'opd' ? $targetId : null,
                'invited_by'           => $actorId,
                'created_at'           => $now,
            ]));
        }
        if ($ok) {
            $this->reconcileParticipantInvitationStatuses($eventId);
        }

        return $ok;
    }

    public function removeInvitation(int $eventId, int $invitationId): bool
    {
        $ok = (bool) $this->db->table('meeting_invitations')
            ->where('id', $invitationId)
            ->where('event_id', $eventId)
            ->delete();
        if ($ok) {
            $this->reconcileParticipantInvitationStatuses($eventId);
        }

        return $ok;
    }

    /**
     * Memeriksa identitas pengguna terhadap daftar undangan Rapat Kedinasan.
     */
    public function matchUserInvitation(int $eventId, int $userId): array
    {
        $user = $this->db->table('users u')
            ->select(
                'u.id, u.name, u.username, u.email, u.phone, u.profile_type, '
                . 'ap.organization_unit_id, ap.employee_identifier AS nip, ap.institution_name, ap.unit_name, ap.position_name, '
                . 'ou.name AS opd_name, ou.code AS opd_code, '
                . 'pp.organization_name AS public_institution, pp.occupation_status AS public_position, '
                . 'pr.business_name AS provider_company, pr.registrant_position AS provider_position, '
                . 'acp.institution_name AS academic_institution, acp.role_name AS academic_position'
            )
            ->join('asn_profiles ap', 'ap.user_id = u.id', 'left')
            ->join('organization_units ou', 'ou.id = ap.organization_unit_id', 'left')
            ->join('public_profiles pp', 'pp.user_id = u.id', 'left')
            ->join('provider_profiles pr', 'pr.user_id = u.id', 'left')
            ->join('academic_profiles acp', 'acp.user_id = u.id', 'left')
            ->where('u.id', $userId)
            ->where('u.deleted_at IS NULL')
            ->get()->getRowArray();

        $opdId = (int) ($user['organization_unit_id'] ?? 0);
        $institution = (string) (
            $user['opd_name']
            ?: $user['institution_name']
            ?: $user['public_institution']
            ?: $user['provider_company']
            ?: $user['academic_institution']
            ?: ($user['unit_name'] ?? '')
        );
        $position = (string) (
            $user['position_name']
            ?: ($user['provider_position'] ?? '')
            ?: ($user['academic_position'] ?? '')
            ?: ($user['public_position'] ?? '')
        );

        $profile = [
            'user_id'     => $userId,
            'name'        => (string) ($user['name'] ?? $user['username'] ?? 'Peserta'),
            'username'    => (string) ($user['username'] ?? ''),
            'email'       => (string) ($user['email'] ?? ''),
            'phone'       => (string) ($user['phone'] ?? ''),
            'nip'         => (string) ($user['nip'] ?? ''),
            'opd_id'      => $opdId,
            'opd_name'    => (string) ($user['opd_name'] ?? ''),
            'institution' => $institution,
            'position'    => $position,
        ];

        $totalInvitations = (int) $this->db->table('meeting_invitations')
            ->where('event_id', $eventId)
            ->countAllResults();

        if ($totalInvitations === 0) {
            return [
                'has_invitation_list' => false,
                'matched'             => true,
                'invitation_status'   => 'general',
                'invitation'          => null,
                'user_profile'        => $profile,
            ];
        }

        // 1. Cocok undangan individu (By User)
        $byUser = $this->db->table('meeting_invitations')
            ->where('event_id', $eventId)
            ->where('target_type', 'user')
            ->where('user_id', $userId)
            ->get()->getRowArray();

        if ($byUser) {
            return [
                'has_invitation_list' => true,
                'matched'             => true,
                'invitation_status'   => 'invited_user',
                'invitation'          => $byUser,
                'user_profile'        => $profile,
            ];
        }

        // 2. Cocok undangan Perangkat Daerah (By OPD)
        if ($opdId > 0) {
            $byOpd = $this->db->table('meeting_invitations mi')
                ->select('mi.*, ou.name AS opd_name')
                ->join('organization_units ou', 'ou.id = mi.organization_unit_id', 'left')
                ->where('mi.event_id', $eventId)
                ->where('mi.target_type', 'opd')
                ->where('mi.organization_unit_id', $opdId)
                ->get()->getRowArray();

            if ($byOpd) {
                return [
                    'has_invitation_list' => true,
                    'matched'             => true,
                    'invitation_status'   => 'invited_opd',
                    'invitation'          => $byOpd,
                    'user_profile'        => $profile,
                ];
            }
        }

        return [
            'has_invitation_list' => true,
            'matched'             => false,
            'invitation_status'   => 'uninvited',
            'invitation'          => null,
            'user_profile'        => $profile,
        ];
    }

    // =========================================================================
    // PINTU MASUK TERINTEGRASI: REGISTRASI + KEHADIRAN SATU LANGKAH
    // =========================================================================

    /**
     * Mencatat akses masuk rapat sekaligus mencatat kehadiran (`present`) secara atomik.
     *
     * Jika pengguna tidak ditemukan pada daftar undangan yang telah ditetapkan dan
     * `$uninvitedData` belum dilengkapi alasan keikutsertaan, fungsi mengembalikan
     * `['status' => 'needs_uninvited_form', ...]` agar UI memunculkan pop-up formulir.
     */
    public function enterMeeting(
        array $event,
        int $userId,
        string $accessMethod = 'open',
        array $uninvitedData = [],
        bool $skipUninvitedPrompt = false
    ): array {
        $eventId = (int) ($event['id'] ?? 0);
        if ($eventId <= 0 || $userId <= 0) {
            throw new \InvalidArgumentException('Data rapat atau pengguna tidak valid.');
        }

        $match = $this->matchUserInvitation($eventId, $userId);
        $now   = date('Y-m-d H:i:s');

        $this->db->transStart();
        $this->db->query('SELECT id FROM events WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$eventId]);
        $existingReg = $this->db->query(
            'SELECT * FROM event_registrations WHERE event_id = ? AND user_id = ? FOR UPDATE',
            [$eventId, $userId]
        )->getRowArray();

        if ($existingReg && in_array(strtolower((string) ($existingReg['status'] ?? '')), EventRegistrationStatus::REJECTED_RAW, true)) {
            $this->db->transRollback();
            return [
                'status'       => 'rejected',
                'message'      => 'Kepesertaan Anda sebelumnya pada agenda rapat ini berstatus ditolak oleh penyelenggara.',
                'match'        => $match,
                'user_profile' => $match['user_profile'],
                'event'        => $event,
            ];
        }

        $invitationStatus = $match['invitation_status'];
        $profile          = $match['user_profile'];

        // Jika pengguna belum ada di daftar undangan (saat daftar undangan aktif) & belum pernah terdaftar sbg uninvited
        $alreadyHasValidReason = $existingReg
            && ! empty($existingReg['participation_reason'])
            && ($existingReg['status'] ?? '') !== 'cancelled';

        if (! $match['matched'] && ! $skipUninvitedPrompt && ! $alreadyHasValidReason) {
            $reason = trim((string) ($uninvitedData['participation_reason'] ?? ''));
            if ($reason === '') {
                $this->db->transRollback();
                return [
                    'status'       => 'needs_uninvited_form',
                    'match'        => $match,
                    'user_profile' => $profile,
                    'event'        => $event,
                ];
            }
        }

        $repType     = trim((string) ($uninvitedData['representation_type'] ?? ''));
        $institution = trim((string) ($uninvitedData['attendance_institution'] ?? ''));
        $position    = trim((string) ($uninvitedData['attendance_position'] ?? ''));
        $reason      = trim((string) ($uninvitedData['participation_reason'] ?? ''));
        $note        = trim((string) ($uninvitedData['participant_note'] ?? ''));

        if ($match['matched']) {
            if ($repType === '') {
                $repType = 'invited';
            }
            if ($institution === '') {
                $institution = $profile['institution'];
            }
            if ($position === '') {
                $position = $profile['position'] ?: (string) ($match['invitation']['role_label'] ?? '');
            }
        } else {
            if ($repType === '') {
                $repType = (string) ($existingReg['representation_type'] ?? 'additional');
            }
            if ($institution === '') {
                $institution = (string) ($existingReg['attendance_institution'] ?? $profile['institution']);
            }
            if ($position === '') {
                $position = (string) ($existingReg['attendance_position'] ?? $profile['position']);
            }
            if ($reason === '') {
                $reason = (string) ($existingReg['participation_reason'] ?? '');
            }
            if ($note === '') {
                $note = (string) ($existingReg['participant_note'] ?? '');
            }
        }

        $methodLabel = match ($accessMethod) {
            'qr'   => 'QR Rapat (Check-In Langsung)',
            'code' => 'Kode Rapat Tertutup',
            'open' => 'Akses Rapat Terbuka',
            default => 'Sistem Rapat Kedinasan',
        };

        $existingAtt = $this->db->table('attendances')
            ->where('event_registration_id', $existingReg ? (int) $existingReg['id'] : 0)
            ->get()->getRowArray();

        $regPayload = [
            'status'                 => 'registered',
            'invitation_status'      => $invitationStatus,
            'representation_type'    => $repType ?: null,
            'attendance_institution' => $institution !== '' ? $institution : null,
            'attendance_position'    => $position !== '' ? $position : null,
            'participation_reason'   => $reason !== '' ? $reason : null,
            'participant_note'       => $note !== '' ? $note : null,
            'cancelled_at'           => null,
            'updated_at'             => $now,
        ];
        if (! $existingAtt || strtolower((string) ($existingAtt['status'] ?? '')) !== 'present') {
            $regPayload['access_method'] = $accessMethod;
        }

        if ($existingReg) {
            $regId = (int) $existingReg['id'];
            if (empty($existingReg['registered_at']) || ($existingReg['status'] ?? '') === 'cancelled') {
                $regPayload['registered_at'] = $now;
            }
            $this->db->table('event_registrations')->where('id', $regId)->update($regPayload);
        } else {
            $regPayload['event_id']      = $eventId;
            $regPayload['user_id']       = $userId;
            $regPayload['registered_at'] = $now;
            $regPayload['created_at']    = $now;
            $this->db->table('event_registrations')->insert($regPayload);
            $regId = (int) $this->db->insertID();
        }

        if (! $existingAtt) {
            $existingAtt = $this->db->table('attendances')
                ->where('event_registration_id', $regId)
                ->get()->getRowArray();
        }

        $attNote = 'Hadir via ' . $methodLabel . ($match['matched'] ? '' : ' [Non-Undangan]');
        if ($existingAtt) {
            $attUpdate = [
                'status'     => 'present',
                'updated_at' => $now,
            ];
            if (strtolower((string) ($existingAtt['status'] ?? '')) !== 'present') {
                $attUpdate['recorded_by'] = $userId;
                $attUpdate['recorded_at'] = $now;
                $attUpdate['notes']       = $attNote;
            }
            $this->db->table('attendances')->where('id', $existingAtt['id'])->update($attUpdate);
            $attId = (int) $existingAtt['id'];
        } else {
            $this->db->table('attendances')->insert([
                'event_registration_id' => $regId,
                'status'                => 'present',
                'recorded_by'           => $userId,
                'recorded_at'           => $now,
                'notes'                 => $attNote,
                'created_at'            => $now,
                'updated_at'            => $now,
            ]);
            $attId = (int) $this->db->insertID();
        }

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            throw new \RuntimeException('Gagal mencatat keikutsertaan dan kehadiran rapat ke database.');
        }

        $this->audit->log($userId, 'meeting.enter', 'event_registrations', 'event', $eventId, [
            'registration_id'   => $regId,
            'attendance_id'     => $attId,
            'access_method'     => $accessMethod,
            'invitation_status' => $invitationStatus,
        ]);

        return [
            'status'            => 'entered',
            'registration_id'   => $regId,
            'attendance_id'     => $attId,
            'invitation_status' => $invitationStatus,
            'match'             => $match,
            'event'             => $event,
        ];
    }

    // =========================================================================
    // LIVE ATTENDANCE & PENGURUTAN DAFTAR HADIR (MANUAL + TIMESTAMP OTOMATIS)
    // =========================================================================

    public function listOrderedParticipants(int $eventId, ?string $invitationFilter = null): array
    {
        $builder = $this->db->table('event_registrations er')
            ->select(
                'er.*, '
                . 'u.username, u.name AS user_full_name, u.email, u.phone, u.profile_type, '
                . 'ap.organization_unit_id AS opd_id, ap.employee_identifier AS nip, ap.position_name AS profile_position, ap.institution_name AS profile_institution, '
                . 'ou.name AS opd_name, ou.code AS opd_code, '
                . 'pp.organization_name AS public_institution, pp.occupation_status AS public_position, '
                . 'pr.business_name AS provider_company, pr.registrant_position AS provider_position, '
                . 'acp.institution_name AS academic_institution, acp.role_name AS academic_position, '
                . 'a.id AS attendance_id, a.status AS attendance_status, a.recorded_at AS attendance_recorded_at, a.notes AS attendance_notes'
            )
            ->join('users u', 'u.id = er.user_id', 'left')
            ->join('asn_profiles ap', 'ap.user_id = u.id', 'left')
            ->join('organization_units ou', 'ou.id = ap.organization_unit_id', 'left')
            ->join('public_profiles pp', 'pp.user_id = u.id', 'left')
            ->join('provider_profiles pr', 'pr.user_id = u.id', 'left')
            ->join('academic_profiles acp', 'acp.user_id = u.id', 'left')
            ->join('attendances a', 'a.event_registration_id = er.id', 'left')
            ->where('er.event_id', $eventId)
            ->where('er.status !=', 'cancelled')
            ->orderBy('(er.manual_order IS NULL)', 'ASC', false)
            ->orderBy('er.manual_order', 'ASC')
            ->orderBy('COALESCE(a.recorded_at, er.registered_at, er.created_at)', 'ASC', false)
            ->orderBy('er.id', 'ASC');

        if ($invitationFilter === 'invited') {
            $builder->whereIn('er.invitation_status', ['invited_user', 'invited_opd', 'invited_manual']);
        } elseif ($invitationFilter === 'uninvited') {
            $builder->where('er.invitation_status', 'uninvited');
        }

        $rows = $builder->get()->getResultArray();

        $seq = 0;
        foreach ($rows as &$r) {
            $seq++;
            $isGuest                = ((int) ($r['user_id'] ?? 0) <= 0);
            $r['effective_order']   = $seq;
            $r['is_guest']          = $isGuest;
            $r['user_full_name']    = trim((string) ($r['user_full_name'] ?? ''))
                ?: (trim((string) ($r['guest_name'] ?? '')) ?: (string) ($r['username'] ?? 'Peserta Eksternal'));
            $r['nip']               = trim((string) ($r['nip'] ?? '')) ?: (string) ($r['guest_identifier'] ?? '');
            $r['email']             = trim((string) ($r['email'] ?? '')) ?: (string) ($r['guest_email'] ?? '');
            $r['phone']             = trim((string) ($r['phone'] ?? '')) ?: (string) ($r['guest_phone'] ?? '');
            $r['resolved_instansi'] = (string) (
                ($r['attendance_institution'] ?? '')
                ?: ($r['opd_name'] ?? '')
                ?: ($r['profile_institution'] ?? '')
                ?: ($r['public_institution'] ?? '')
                ?: ($r['provider_company'] ?? '')
                ?: ($r['academic_institution'] ?? '')
                ?: 'Instansi / Mandiri'
            );
            $r['resolved_jabatan'] = (string) (
                ($r['attendance_position'] ?? '')
                ?: ($r['profile_position'] ?? '')
                ?: ($r['provider_position'] ?? '')
                ?: ($r['academic_position'] ?? '')
                ?: ($r['public_position'] ?? '')
                ?: '-'
            );
        }
        unset($r);

        return $rows;
    }

    /**
     * Menghitung ringkasan Live Attendance real-time (hadir, belum hadir dari daftar undangan, non-undangan).
     */
    public function getLiveMeetingSummary(int $eventId): array
    {
        $invitations  = $this->listInvitations($eventId);
        $participants = $this->listOrderedParticipants($eventId);

        $presentList       = [];
        $presentUserIds    = [];
        $presentManualKeys = [];
        $uninvitedList     = [];
        $invitedPresent    = [];

        foreach ($participants as $p) {
            $uid       = (int) ($p['user_id'] ?? 0);
            $isPresent = strtolower((string) ($p['attendance_status'] ?? '')) === 'present'
                || in_array(strtolower((string) ($p['status'] ?? '')), ['attended', 'present', 'completed'], true);
            $invStat   = (string) ($p['invitation_status'] ?? 'general');

            if ($isPresent) {
                $presentList[] = $p;
                if ($uid > 0) {
                    $presentUserIds[$uid] = true;
                } elseif ($invStat === 'invited_manual' || $invStat === 'general') {
                    $gKey = mb_strtolower(trim((string) ($p['user_full_name'] ?? '')));
                    if ($gKey !== '') {
                        $presentManualKeys[$gKey] = true;
                    }
                }
                if ($invStat === 'uninvited') {
                    $uninvitedList[] = $p;
                } elseif (in_array($invStat, ['invited_user', 'invited_opd', 'invited_manual'], true)) {
                    $invitedPresent[] = $p;
                }
            }
        }

        // Bangun daftar undangan yang belum hadir (individu + manual + OPD)
        $notArrivedUsers    = [];
        $opdTargets         = [];
        $invitedUserMap     = [];
        $invitedManualCount = 0;

        foreach ($invitations as $inv) {
            $tType = (string) ($inv['target_type'] ?? 'user');
            if ($tType === 'user' && ! empty($inv['user_id'])) {
                $uid = (int) $inv['user_id'];
                $invitedUserMap[$uid] = true;
                if (! isset($presentUserIds[$uid])) {
                    $notArrivedUsers[] = [
                        'source'      => 'user',
                        'user_id'     => $uid,
                        'name'        => (string) ($inv['user_name'] ?? $inv['username'] ?? '-'),
                        'nip'         => (string) ($inv['user_nip'] ?? ''),
                        'institution' => (string) ($inv['user_opd_name'] ?? $inv['user_institution'] ?? '-'),
                        'position'    => (string) ($inv['user_position'] ?? ($inv['role_label'] ?? '-')),
                        'role_label'  => (string) ($inv['role_label'] ?? 'Peserta Undangan'),
                    ];
                }
            } elseif ($tType === 'manual' && ! empty($inv['manual_name'])) {
                $invitedManualCount++;
                $mName = trim((string) $inv['manual_name']);
                $mKey  = mb_strtolower($mName);
                if (! isset($presentManualKeys[$mKey])) {
                    $notArrivedUsers[] = [
                        'source'               => 'manual',
                        'invitation_id'        => (int) ($inv['id'] ?? 0),
                        'user_id'              => 0,
                        'name'                 => $mName,
                        'nip'                  => '',
                        'institution'          => (string) ($inv['manual_institution'] ?: 'Tamu / Non-Akun'),
                        'position'             => (string) ($inv['role_label'] ?: '-'),
                        'role_label'           => (string) ($inv['role_label'] ?: 'Tamu Undangan'),
                        'contact'              => (string) ($inv['manual_contact'] ?? ''),
                    ];
                }
            } elseif ($tType === 'opd' && ! empty($inv['organization_unit_id'])) {
                $opdId = (int) $inv['organization_unit_id'];
                // Hitung anggota OPD ini yang sudah hadir
                $arrivedFromOpd = 0;
                foreach ($presentList as $pr) {
                    if ((int) ($pr['opd_id'] ?? 0) === $opdId || strcasecmp((string) ($pr['opd_name'] ?? ''), (string) ($inv['opd_name'] ?? '')) === 0) {
                        $arrivedFromOpd++;
                    }
                }
                $opdTargets[] = [
                    'source'               => 'opd',
                    'organization_unit_id' => $opdId,
                    'opd_name'             => (string) ($inv['opd_name'] ?? '-'),
                    'opd_code'             => (string) ($inv['opd_code'] ?? ''),
                    'role_label'           => (string) ($inv['role_label'] ?? 'Perwakilan OPD'),
                    'member_count'         => (int) ($inv['opd_member_count'] ?? 0),
                    'arrived_count'        => $arrivedFromOpd,
                ];
            }
        }

        $opdsNotArrived = array_values(array_filter($opdTargets, static fn ($o) => (int) ($o['arrived_count'] ?? 0) === 0));

        return [
            'total_registered'       => count($participants),
            'total_present'          => count($presentList),
            'total_invited_targets'  => count($invitations),
            'invited_user_count'     => count($invitedUserMap),
            'invited_manual_count'   => $invitedManualCount,
            'invited_opd_count'      => count($opdTargets),
            'invited_present_count'  => count($invitedPresent),
            'uninvited_present_count'=> count($uninvitedList),
            'not_arrived_user_count' => count($notArrivedUsers),
            'not_arrived_opd_count'  => count($opdsNotArrived),
            'present_list'           => $presentList,
            'uninvited_list'         => $uninvitedList,
            'not_arrived_users'      => $notArrivedUsers,
            'opd_targets'            => $opdTargets,
            'not_arrived_opds'       => $opdsNotArrived,
        ];
    }

    public function saveManualOrders(int $eventId, array $orderMap, ?int $actorId = null): int
    {
        $now     = date('Y-m-d H:i:s');
        $updated = 0;

        $this->db->transStart();
        foreach ($orderMap as $regId => $rawOrder) {
            $rid = (int) $regId;
            if ($rid <= 0) {
                continue;
            }
            $val = ($rawOrder === '' || $rawOrder === null) ? null : max(1, (int) $rawOrder);
            $this->db->table('event_registrations')
                ->where('id', $rid)
                ->where('event_id', $eventId)
                ->update([
                    'manual_order' => $val,
                    'updated_at'   => $now,
                ]);
            if ($this->db->affectedRows() > 0) {
                $updated++;
            }
        }
        $this->db->transComplete();

        if ($this->db->transStatus() !== false && $updated > 0) {
            $this->audit->log($actorId, 'meeting.roster.order', 'event_registrations', 'event', $eventId, ['updated' => $updated]);
        }

        return $updated;
    }

    public function resetManualOrders(int $eventId, ?int $actorId = null): void
    {
        $this->db->table('event_registrations')
            ->where('event_id', $eventId)
            ->update([
                'manual_order' => null,
                'updated_at'   => date('Y-m-d H:i:s'),
            ]);
        $this->audit->log($actorId, 'meeting.roster.order.reset', 'event_registrations', 'event', $eventId);
    }

    // =========================================================================
    // POLLING RAPAT
    // =========================================================================

    public function listPollsWithResults(int $eventId, ?int $viewerUserId = null, bool $includeDraft = true): array
    {
        $pollBuilder = $this->db->table('meeting_polls')
            ->where('event_id', $eventId);
        if (! $includeDraft) {
            $pollBuilder->where('status !=', 'draft');
        }
        $polls = $pollBuilder
            ->orderBy('FIELD(status, "open", "draft", "closed")', '', false)
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        if ($polls === []) {
            return [];
        }

        $pollIds = array_column($polls, 'id');
        $options = $this->db->table('meeting_poll_options')
            ->whereIn('poll_id', $pollIds)
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        $votes = $this->db->table('meeting_poll_votes mpv')
            ->select('mpv.*, u.name AS voter_name')
            ->join('users u', 'u.id = mpv.user_id', 'left')
            ->whereIn('mpv.poll_id', $pollIds)
            ->get()->getResultArray();

        $optByPoll = [];
        foreach ($options as $o) {
            $optByPoll[(int) $o['poll_id']][] = $o;
        }

        $votesByOpt  = [];
        $votersByPoll = [];
        $viewerVotes = [];
        foreach ($votes as $v) {
            $pid = (int) $v['poll_id'];
            $oid = (int) $v['option_id'];
            $uid = (int) $v['user_id'];
            $votesByOpt[$oid][]      = $v;
            $votersByPoll[$pid][$uid] = true;
            if ($viewerUserId !== null && $uid === $viewerUserId) {
                $viewerVotes[$pid][] = $oid;
            }
        }

        foreach ($polls as &$poll) {
            $pid          = (int) $poll['id'];
            $pollOpts     = $optByPoll[$pid] ?? [];
            $totalBallots = 0;
            foreach ($pollOpts as &$opt) {
                $oid          = (int) $opt['id'];
                $optVotes     = $votesByOpt[$oid] ?? [];
                $count        = count($optVotes);
                $totalBallots += $count;
                $opt['vote_count'] = $count;
                $opt['voters']     = ! empty($poll['is_anonymous'])
                    ? []
                    : array_values(array_map(static fn ($row) => (string) ($row['voter_name'] ?? 'Peserta'), $optVotes));
                $opt['voter_items'] = ! empty($poll['is_anonymous'])
                    ? []
                    : array_values(array_map(static fn ($row): array => [
                        'id'   => (int) ($row['user_id'] ?? 0),
                        'name' => (string) ($row['voter_name'] ?? 'Peserta'),
                    ], $optVotes));
            }
            unset($opt);

            foreach ($pollOpts as &$opt) {
                $opt['percentage'] = $totalBallots > 0 ? round(($opt['vote_count'] / $totalBallots) * 100, 1) : 0.0;
            }
            unset($opt);

            $poll['options']        = $pollOpts;
            $poll['total_votes']    = $totalBallots;
            $poll['total_voters']   = count($votersByPoll[$pid] ?? []);
            $poll['viewer_choices'] = $viewerVotes[$pid] ?? [];
        }
        unset($poll);

        return $polls;
    }

    public function createPoll(
        int $eventId,
        string $question,
        array $options,
        bool $allowMultiple = false,
        bool $isAnonymous = false,
        string $status = 'open',
        ?string $description = null,
        ?int $actorId = null
    ): int {
        $question = trim($question);
        if ($question === '') {
            throw new \InvalidArgumentException('Pertanyaan polling wajib diisi.');
        }

        $cleanOptions = [];
        foreach ($options as $opt) {
            $lbl = trim((string) $opt);
            if ($lbl !== '') {
                $cleanOptions[] = $lbl;
            }
        }
        $cleanOptions = array_values(array_unique($cleanOptions));
        if (count($cleanOptions) < 2) {
            throw new \InvalidArgumentException('Polling minimal memiliki 2 pilihan jawaban.');
        }

        $validStatus = in_array($status, ['draft', 'open', 'closed'], true) ? $status : 'open';
        $now         = date('Y-m-d H:i:s');

        $this->db->transStart();
        $this->db->table('meeting_polls')->insert([
            'event_id'       => $eventId,
            'question'       => $question,
            'description'    => trim((string) $description) !== '' ? trim((string) $description) : null,
            'allow_multiple' => $allowMultiple ? 1 : 0,
            'is_anonymous'   => $isAnonymous ? 1 : 0,
            'status'         => $validStatus,
            'created_by'     => $actorId,
            'opened_at'      => $validStatus === 'open' ? $now : null,
            'created_at'     => $now,
            'updated_at'     => $now,
        ]);
        $pollId = (int) $this->db->insertID();

        foreach ($cleanOptions as $idx => $lbl) {
            $this->db->table('meeting_poll_options')->insert([
                'poll_id'    => $pollId,
                'label'      => $lbl,
                'sort_order' => $idx + 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
        $this->db->transComplete();

        $this->audit->log($actorId, 'meeting.poll.create', 'meeting_polls', 'meeting_poll', $pollId, ['event_id' => $eventId]);

        return $pollId;
    }

    public function setPollStatus(int $eventId, int $pollId, string $status, ?int $actorId = null): bool
    {
        if (! in_array($status, ['draft', 'open', 'closed'], true)) {
            return false;
        }
        $now  = date('Y-m-d H:i:s');
        $data = ['status' => $status, 'updated_at' => $now];
        if ($status === 'open') {
            $data['opened_at'] = $now;
        } elseif ($status === 'closed') {
            $data['closed_at'] = $now;
        }

        $ok = (bool) $this->db->table('meeting_polls')
            ->where('id', $pollId)
            ->where('event_id', $eventId)
            ->update($data);

        if ($ok) {
            $this->audit->log($actorId, 'meeting.poll.status', 'meeting_polls', 'meeting_poll', $pollId, ['status' => $status]);
        }

        return $ok;
    }

    public function deletePoll(int $eventId, int $pollId, ?int $actorId = null): bool
    {
        $ok = (bool) $this->db->table('meeting_polls')
            ->where('id', $pollId)
            ->where('event_id', $eventId)
            ->delete();
        if ($ok) {
            $this->audit->log($actorId, 'meeting.poll.delete', 'meeting_polls', 'meeting_poll', $pollId);
        }

        return $ok;
    }

    public function castVote(int $eventId, int $pollId, int $userId, array $optionIds): void
    {
        $cleanOptIds = array_values(array_unique(array_filter(array_map('intval', $optionIds), static fn ($v) => $v > 0)));
        if ($cleanOptIds === []) {
            throw new \InvalidArgumentException('Silakan pilih minimal satu opsi jawaban.');
        }

        $isEligibleReg = $this->db->table('event_registrations')
            ->where('event_id', $eventId)
            ->where('user_id', $userId)
            ->whereIn('status', EventRegistrationStatus::ACCESS_RAW)
            ->countAllResults() > 0;
        if (! $isEligibleReg) {
            throw new \RuntimeException('Hanya peserta terdaftar aktif pada rapat ini yang dapat memberikan suara.');
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $poll = $this->db->query(
            'SELECT * FROM meeting_polls WHERE id = ? AND event_id = ? FOR UPDATE',
            [$pollId, $eventId]
        )->getRowArray();

        if (! $poll) {
            $this->db->transRollback();
            throw new \RuntimeException('Polling tidak ditemukan.');
        }
        if (($poll['status'] ?? '') !== 'open') {
            $this->db->transRollback();
            throw new \RuntimeException('Sesi polling ini sudah ditutup atau belum dibuka.');
        }

        if (empty($poll['allow_multiple']) && count($cleanOptIds) > 1) {
            $cleanOptIds = [$cleanOptIds[0]];
        }

        $validOpts = $this->db->table('meeting_poll_options')
            ->select('id')
            ->where('poll_id', $pollId)
            ->whereIn('id', $cleanOptIds)
            ->get()->getResultArray();
        $validIds = array_column($validOpts, 'id');
        if ($validIds === []) {
            $this->db->transRollback();
            throw new \InvalidArgumentException('Opsi polling tidak valid.');
        }

        $this->db->table('meeting_poll_votes')
            ->where('poll_id', $pollId)
            ->where('user_id', $userId)
            ->delete();

        foreach ($validIds as $oid) {
            $this->db->table('meeting_poll_votes')->insert([
                'poll_id'    => $pollId,
                'option_id'  => (int) $oid,
                'user_id'    => $userId,
                'created_at' => $now,
            ]);
        }
        $this->db->transComplete();

        if ($this->db->transStatus() !== false) {
            $this->audit->log($userId, 'meeting.poll.vote', 'meeting_poll_votes', 'meeting_poll', $pollId, ['option_ids' => $validIds]);
        }
    }

    // =========================================================================
    // NOTULEN, KESIMPULAN, BERITA ACARA & ARSIP HASIL RAPAT
    // =========================================================================

    public function getMinutes(int $eventId, ?array $event = null): array
    {
        $row = $this->db->table('meeting_minutes')->where('event_id', $eventId)->get()->getRowArray();
        if (! $row) {
            $row = [
                'event_id'           => $eventId,
                'status'             => 'draft',
                'leader_name'        => $event['meeting_leader_name'] ?? '',
                'leader_title'       => $event['meeting_leader_title'] ?? 'Pimpinan Rapat',
                'secretary_name'     => $event['meeting_secretary_name'] ?? '',
                'secretary_title'    => $event['meeting_secretary_title'] ?? 'Notulis / Sekretaris Rapat',
                'opening_note'       => '',
                'discussion_items'   => '[]',
                'summary_conclusion' => '',
                'formal_decisions'   => '',
                'ba_enabled'         => 0,
                'ba_number'          => '',
                'ba_date'            => ! empty($event['start_at']) ? date('Y-m-d', strtotime((string) $event['start_at'])) : date('Y-m-d'),
                'ba_notes'           => '',
                'ba_signatories'     => '[]',
                'report_enabled'     => 0,
                'report_summary'     => '',
                'recording_links'    => '[]',
                'published_at'       => null,
            ];
        }

        $row['discussion_list'] = is_string($row['discussion_items'])
            ? (json_decode($row['discussion_items'], true) ?: [])
            : ((array) ($row['discussion_items'] ?? []));
        $row['signatory_list'] = is_string($row['ba_signatories'])
            ? (json_decode($row['ba_signatories'], true) ?: [])
            : ((array) ($row['ba_signatories'] ?? []));
        $row['recording_list'] = is_string($row['recording_links'])
            ? (json_decode($row['recording_links'], true) ?: [])
            : ((array) ($row['recording_links'] ?? []));

        return $row;
    }

    public function saveMinutes(int $eventId, array $input, ?int $actorId = null): void
    {
        $now    = date('Y-m-d H:i:s');
        $exists = $this->db->table('meeting_minutes')->where('event_id', $eventId)->get()->getRowArray();
        $status = (isset($input['status']) && in_array($input['status'], ['draft', 'published'], true))
            ? (string) $input['status']
            : (string) ($exists['status'] ?? 'draft');

        $discussions = [];
        if (isset($input['discussions']) && is_array($input['discussions'])) {
            foreach ($input['discussions'] as $d) {
                $topic = trim((string) ($d['topic'] ?? ''));
                $notes = trim((string) ($d['notes'] ?? ''));
                $dec   = trim((string) ($d['decision'] ?? ''));
                if ($topic === '' && $notes === '' && $dec === '') {
                    continue;
                }
                $discussions[] = [
                    'topic'     => $topic !== '' ? $topic : 'Pembahasan',
                    'presenter' => trim((string) ($d['presenter'] ?? '')),
                    'notes'     => $notes,
                    'decision'  => $dec,
                ];
            }
        } elseif (! empty($input['discussion_items_json'])) {
            $decoded = json_decode((string) $input['discussion_items_json'], true);
            if (is_array($decoded)) {
                foreach ($decoded as $d) {
                    if (! is_array($d)) {
                        continue;
                    }
                    $topic = trim((string) ($d['topic'] ?? ''));
                    $notes = trim((string) ($d['notes'] ?? ''));
                    $dec   = trim((string) ($d['decision'] ?? ''));
                    if ($topic === '' && $notes === '' && $dec === '') {
                        continue;
                    }
                    $discussions[] = [
                        'topic'     => $topic !== '' ? $topic : 'Pembahasan',
                        'presenter' => trim((string) ($d['presenter'] ?? '')),
                        'notes'     => $notes,
                        'decision'  => $dec,
                    ];
                }
            }
        } elseif (! empty($input['discussions_submitted'])) {
            $discussions = [];
        } elseif ($exists) {
            $discussions = json_decode((string) ($exists['discussion_items'] ?? '[]'), true) ?: [];
        }

        $recordings = [];
        if (isset($input['recordings']) && is_array($input['recordings'])) {
            foreach ($input['recordings'] as $rec) {
                if (! is_array($rec)) {
                    continue;
                }
                $url    = trim((string) ($rec['url'] ?? ''));
                $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
                if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
                    continue;
                }
                $recordings[] = [
                    'title'    => trim((string) ($rec['title'] ?? '')) ?: 'Rekaman Pelaksanaan Rapat',
                    'platform' => trim((string) ($rec['platform'] ?? 'Drive / Cloud')),
                    'url'      => $url,
                ];
            }
        } elseif ($exists) {
            $recordings = json_decode((string) ($exists['recording_links'] ?? '[]'), true) ?: [];
        }

        $signatories = [];
        if (isset($input['ba_signatories']) && is_array($input['ba_signatories'])) {
            foreach ($input['ba_signatories'] as $sig) {
                $name = trim((string) ($sig['name'] ?? ''));
                $role = trim((string) ($sig['role'] ?? ''));
                if ($name === '' && $role === '') {
                    continue;
                }
                $signatories[] = ['name' => $name, 'role' => $role, 'nip' => trim((string) ($sig['nip'] ?? ''))];
            }
        } elseif ($exists) {
            $signatories = json_decode((string) ($exists['ba_signatories'] ?? '[]'), true) ?: [];
        }

        $payload = [
            'event_id'           => $eventId,
            'status'             => $status,
            'leader_name'        => array_key_exists('leader_name', $input) ? trim((string) $input['leader_name']) : ($exists['leader_name'] ?? ''),
            'leader_title'       => array_key_exists('leader_title', $input) ? trim((string) $input['leader_title']) : ($exists['leader_title'] ?? ''),
            'secretary_name'     => array_key_exists('secretary_name', $input) ? trim((string) $input['secretary_name']) : ($exists['secretary_name'] ?? ''),
            'secretary_title'    => array_key_exists('secretary_title', $input) ? trim((string) $input['secretary_title']) : ($exists['secretary_title'] ?? ''),
            'opening_note'       => array_key_exists('opening_note', $input) ? trim((string) $input['opening_note']) : ($exists['opening_note'] ?? ''),
            'discussion_items'   => json_encode($discussions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'summary_conclusion' => array_key_exists('summary_conclusion', $input) ? trim((string) $input['summary_conclusion']) : ($exists['summary_conclusion'] ?? ''),
            'formal_decisions'   => array_key_exists('formal_decisions', $input) ? trim((string) $input['formal_decisions']) : ($exists['formal_decisions'] ?? ''),
            'ba_enabled'         => array_key_exists('ba_enabled', $input) ? (! empty($input['ba_enabled']) ? 1 : 0) : (int) ($exists['ba_enabled'] ?? 0),
            'ba_number'          => array_key_exists('ba_number', $input) ? trim((string) $input['ba_number']) : ($exists['ba_number'] ?? ''),
            'ba_date'            => array_key_exists('ba_date', $input) ? (($input['ba_date'] ?: null)) : ($exists['ba_date'] ?? null),
            'ba_notes'           => array_key_exists('ba_notes', $input) ? trim((string) $input['ba_notes']) : ($exists['ba_notes'] ?? ''),
            'ba_signatories'     => json_encode($signatories, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'report_enabled'     => array_key_exists('report_enabled', $input) ? (! empty($input['report_enabled']) ? 1 : 0) : (int) ($exists['report_enabled'] ?? 0),
            'report_summary'     => array_key_exists('report_summary', $input) ? trim((string) $input['report_summary']) : ($exists['report_summary'] ?? ''),
            'recording_links'    => json_encode($recordings, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'published_at'       => ($status === 'published' && empty($exists['published_at'])) ? $now : ($exists['published_at'] ?? null),
            'updated_by'         => $actorId,
            'updated_at'         => $now,
        ];

        if ($exists) {
            $this->db->table('meeting_minutes')->where('id', $exists['id'])->update($payload);
        } else {
            $payload['created_at'] = $now;
            $this->db->table('meeting_minutes')->insert($payload);
        }

        $this->audit->log($actorId, 'meeting.minutes.save', 'meeting_minutes', 'event', $eventId, ['status' => $status]);
    }

    public function appendRecordingLink(int $eventId, string $title, string $platform, string $url, ?int $actorId = null): void
    {
        $minutes    = $this->getMinutes($eventId);
        $recordings = $minutes['recording_list'];
        $recordings[] = [
            'title'    => trim($title) ?: 'Rekaman Rapat',
            'platform' => trim($platform) ?: 'Drive / Cloud',
            'url'      => trim($url),
        ];
        $this->saveMinutes($eventId, ['recordings' => $recordings], $actorId);
    }

    public function removeRecordingLink(int $eventId, int $index, ?int $actorId = null): void
    {
        $minutes    = $this->getMinutes($eventId);
        $recordings = $minutes['recording_list'];
        if (isset($recordings[$index])) {
            array_splice($recordings, $index, 1);
            $this->saveMinutes($eventId, ['recordings' => $recordings], $actorId);
        }
    }

    // =========================================================================
    // MATRIKS TINDAK LANJUT (RTL)
    // =========================================================================

    public function listActionItems(int $eventId): array
    {
        return $this->actionItems->listByEvent($eventId);
    }

    public function saveActionItem(int $eventId, array $input, ?int $itemId = null, ?int $actorId = null): int
    {
        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            throw new \InvalidArgumentException('Judul tindak lanjut wajib diisi.');
        }

        $status = strtolower(trim((string) ($input['progress_status'] ?? 'pending')));
        if (! in_array($status, ['pending', 'in_progress', 'completed'], true)) {
            $status = 'pending';
        }

        $now     = date('Y-m-d H:i:s');
        $payload = [
            'event_id'                 => $eventId,
            'title'                    => $title,
            'action_description'       => trim((string) ($input['action_description'] ?? '')) ?: null,
            'pic_user_id'              => ! empty($input['pic_user_id']) ? (int) $input['pic_user_id'] : null,
            'pic_organization_unit_id' => ! empty($input['pic_organization_unit_id']) ? (int) $input['pic_organization_unit_id'] : null,
            'pic_custom_name'          => trim((string) ($input['pic_custom_name'] ?? '')) ?: null,
            'due_date'                 => ! empty($input['due_date']) ? (string) $input['due_date'] : null,
            'progress_status'          => $status,
            'progress_note'            => trim((string) ($input['progress_note'] ?? '')) ?: null,
            'sort_order'               => max(0, (int) ($input['sort_order'] ?? 0)),
            'updated_at'               => $now,
        ];

        if ($itemId !== null && $itemId > 0) {
            $this->db->table('meeting_action_items')
                ->where('id', $itemId)
                ->where('event_id', $eventId)
                ->update($payload);
            $id = $itemId;
        } else {
            if ($payload['sort_order'] === 0) {
                $maxOrder = (int) ($this->db->table('meeting_action_items')
                    ->selectMax('sort_order')
                    ->where('event_id', $eventId)
                    ->get()->getRowArray()['sort_order'] ?? 0);
                $payload['sort_order'] = $maxOrder + 1;
            }
            $payload['created_by'] = $actorId;
            $payload['created_at'] = $now;
            $this->db->table('meeting_action_items')->insert($payload);
            $id = (int) $this->db->insertID();
        }

        $this->audit->log($actorId, 'meeting.rtl.save', 'meeting_action_items', 'event', $eventId, ['item_id' => $id]);

        return $id;
    }

    public function updateActionItemStatus(int $eventId, int $itemId, string $status, ?string $note = null, ?int $actorId = null): bool
    {
        if (! in_array($status, ['pending', 'in_progress', 'completed'], true)) {
            return false;
        }
        $data = ['progress_status' => $status, 'updated_at' => date('Y-m-d H:i:s')];
        if ($note !== null) {
            $data['progress_note'] = trim($note) !== '' ? trim($note) : null;
        }

        return (bool) $this->db->table('meeting_action_items')
            ->where('id', $itemId)
            ->where('event_id', $eventId)
            ->update($data);
    }

    public function deleteActionItem(int $eventId, int $itemId, ?int $actorId = null): bool
    {
        $ok = (bool) $this->db->table('meeting_action_items')
            ->where('id', $itemId)
            ->where('event_id', $eventId)
            ->delete();
        if ($ok) {
            $this->audit->log($actorId, 'meeting.rtl.delete', 'meeting_action_items', 'event', $eventId, ['item_id' => $itemId]);
        }

        return $ok;
    }

    // =========================================================================
    // DOKUMENTASI & CHECKLIST 12 KELENGKAPAN ADMINISTRASI 3 FASE
    // =========================================================================

    public function listMeetingMaterials(int $eventId): array
    {
        $rows = $this->db->table('file_assets')
            ->where('resource_type', 'event_material')
            ->where('resource_id', $eventId)
            ->where('deleted_at IS NULL')
            ->orderBy('created_at', 'ASC')
            ->get()->getResultArray();

        foreach ($rows as &$r) {
            $meta = json_decode((string) ($r['metadata'] ?? '{}'), true);
            $r['meta']              = is_array($meta) ? $meta : [];
            $cat                    = (string) ($r['meta']['category'] ?? $r['meta']['material_category'] ?? 'materi_paparan');
            if ($cat === 'materi_tayang') {
                $cat = 'materi_paparan';
            }
            $r['material_category'] = $cat;
            $r['display_title']     = (string) ($r['meta']['title'] ?? $r['original_name'] ?? 'Dokumen Rapat');
        }
        unset($r);

        return $rows;
    }

    public function uploadDocumentation(int $eventId, \CodeIgniter\HTTP\Files\UploadedFile $file, array $metadata = [], ?int $actorId = null): ?int
    {
        if (! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        $maxSizeBytes = 20 * 1024 * 1024;
        $sizeBytes    = (int) ($file->getSize() ?: 0);
        if ($sizeBytes <= 0 || $sizeBytes > $maxSizeBytes) {
            return null;
        }

        $ext = strtolower($file->getClientExtension() ?: $file->guessExtension() ?: '');
        $allowedExt = ['png', 'jpg', 'jpeg', 'webp', 'pdf', 'mp4', 'mov'];
        if (! in_array($ext, $allowedExt, true)) {
            return null;
        }

        $tmpPath      = $file->getTempName();
        $detectedMime = '';
        if ($tmpPath !== '' && is_file($tmpPath) && class_exists(\finfo::class)) {
            $finfo        = new \finfo(FILEINFO_MIME_TYPE);
            $detectedMime = strtolower((string) $finfo->file($tmpPath));
        }
        if ($detectedMime === '') {
            $detectedMime = strtolower((string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream'));
        }
        if (in_array($ext, ['png', 'jpg', 'jpeg', 'webp'], true)) {
            $allowedImgMimes = ['image/png', 'image/jpeg', 'image/pjpeg', 'image/webp'];
            if (! in_array($detectedMime, $allowedImgMimes, true)) {
                return null;
            }
        } elseif ($ext === 'pdf') {
            $allowedPdfMimes = ['application/pdf', 'application/x-pdf'];
            $isPdfSignature  = $tmpPath !== '' && is_file($tmpPath) && strncmp((string) @file_get_contents($tmpPath, false, null, 0, 5), '%PDF-', 5) === 0;
            if (! in_array($detectedMime, $allowedPdfMimes, true) && ! ($detectedMime === 'application/octet-stream' && $isPdfSignature)) {
                return null;
            }
            if ($detectedMime === 'application/octet-stream' && $isPdfSignature) {
                $detectedMime = 'application/pdf';
            }
        } elseif (in_array($ext, ['mp4', 'mov'], true)) {
            if (! in_array($detectedMime, ['video/mp4', 'video/quicktime', 'application/mp4'], true)) {
                return null;
            }
        }

        $dir = WRITEPATH . 'uploads/events/documentation';
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return null;
        }

        $storedName = $file->getRandomName();
        if (! $file->move($dir, $storedName)) {
            return null;
        }

        $now  = date('Y-m-d H:i:s');
        $meta = [
            'caption'      => trim((string) ($metadata['caption'] ?? '')) ?: pathinfo($file->getClientName(), PATHINFO_FILENAME),
            'doc_category' => trim((string) ($metadata['doc_category'] ?? 'foto_kegiatan')) ?: 'foto_kegiatan',
            'uploaded_at'  => $now,
        ];

        $this->db->table('file_assets')->insert([
            'disk'             => 'local',
            'path'             => 'uploads/events/documentation/' . $storedName,
            'original_name'    => $file->getClientName() ?: $storedName,
            'stored_name'      => $storedName,
            'extension'        => $ext,
            'mime_type'        => $detectedMime,
            'size_bytes'       => $sizeBytes,
            'visibility'       => 'restricted',
            'lifecycle_status' => 'available',
            'resource_type'    => 'meeting_documentation',
            'resource_id'      => $eventId,
            'uploaded_by'      => ($actorId && $actorId > 0) ? $actorId : null,
            'metadata'         => json_encode($meta, JSON_UNESCAPED_UNICODE),
            'available_at'     => $now,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        return (int) $this->db->insertID() ?: null;
    }

    public function deleteDocumentation(int $fileAssetId, int $eventId): bool
    {
        return (bool) $this->db->table('file_assets')
            ->where('id', $fileAssetId)
            ->where('resource_type', 'meeting_documentation')
            ->where('resource_id', $eventId)
            ->update(['deleted_at' => date('Y-m-d H:i:s')]);
    }

    public function listMeetingDocumentation(int $eventId): array
    {
        $rows = $this->db->table('file_assets')
            ->where('resource_type', 'meeting_documentation')
            ->where('resource_id', $eventId)
            ->where('deleted_at IS NULL')
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();

        foreach ($rows as &$r) {
            $meta               = json_decode((string) ($r['metadata'] ?? '{}'), true);
            $r['meta']          = is_array($meta) ? $meta : [];
            $r['caption']       = (string) ($r['meta']['caption'] ?? $r['meta']['title'] ?? $r['original_name'] ?? 'Dokumentasi Rapat');
            $r['doc_category']  = (string) ($r['meta']['doc_category'] ?? 'foto_kegiatan');
        }
        unset($r);

        return $rows;
    }

    public function getAdministrativeChecklist(int $eventId, ?array $event = null): array
    {
        if ($event === null) {
            $event = $this->db->table('events')->where('id', $eventId)->get()->getRowArray() ?? [];
        }

        $materials   = $this->listMeetingMaterials($eventId);
        $docs        = $this->listMeetingDocumentation($eventId);
        $rundown     = (new EventRundownService())->getRundown($eventId);
        $invitations = $this->listInvitations($eventId);
        $minutes     = $this->getMinutes($eventId, $event);
        $rtlItems    = $this->listActionItems($eventId);

        $presentCount = (int) $this->db->table('event_registrations er')
            ->join('attendances a', 'a.event_registration_id = er.id', 'inner')
            ->where('er.event_id', $eventId)
            ->where('er.status !=', 'cancelled')
            ->where('a.status', 'present')
            ->countAllResults();

        $hasInvLetter = false;
        $hasSlides    = false;
        foreach ($materials as $m) {
            $cat = $m['material_category'] ?? 'materi_paparan';
            if ($cat === 'surat_undangan') {
                $hasInvLetter = true;
            }
            if (in_array($cat, ['materi_paparan', 'dokumen_pendukung'], true)) {
                $hasSlides = true;
            }
        }

        $hasMinutesContent = trim((string) ($minutes['opening_note'] ?? '')) !== ''
            || ! empty($minutes['discussion_list'])
            || trim((string) ($minutes['summary_conclusion'] ?? '')) !== ''
            || trim((string) ($minutes['formal_decisions'] ?? '')) !== '';
        $hasConclusions = trim((string) ($minutes['summary_conclusion'] ?? '')) !== ''
            || trim((string) ($minutes['formal_decisions'] ?? '')) !== '';
        $hasBa = ! empty($minutes['ba_enabled'])
            && (trim((string) ($minutes['ba_number'] ?? '')) !== '' || trim((string) ($minutes['ba_notes'] ?? '')) !== '');
        $hasReport = ! empty($minutes['report_enabled']) || ($hasMinutesContent && $presentCount > 0);

        $phases = [
            'before' => [
                'label' => 'A. Sebelum Rapat',
                'items' => [
                    ['key' => 'surat_undangan', 'label' => 'Surat Undangan Rapat', 'done' => $hasInvLetter, 'tab' => 'materi'],
                    ['key' => 'agenda_rundown', 'label' => 'Agenda atau Susunan Acara', 'done' => count($rundown) > 0, 'tab' => 'rundown'],
                    ['key' => 'daftar_undangan', 'label' => 'Daftar Peserta yang Diundang', 'done' => count($invitations) > 0, 'tab' => 'undangan'],
                    ['key' => 'bahan_rapat', 'label' => 'Bahan atau Materi Rapat', 'done' => count($materials) > 0, 'tab' => 'materi'],
                ],
            ],
            'during' => [
                'label' => 'B. Saat Rapat',
                'items' => [
                    ['key' => 'daftar_hadir', 'label' => 'Daftar Hadir Peserta Resmi', 'done' => $presentCount > 0, 'tab' => 'daftar_hadir'],
                    ['key' => 'notulen_rapat', 'label' => 'Notulen Rapat', 'done' => $hasMinutesContent, 'tab' => 'notulen'],
                    ['key' => 'dokumentasi_foto', 'label' => 'Dokumentasi Foto / Rekaman Kegiatan', 'done' => count($docs) > 0 || ! empty($minutes['recording_list']), 'tab' => 'dokumentasi'],
                    ['key' => 'materi_paparan', 'label' => 'Materi atau Paparan Disampaikan', 'done' => $hasSlides, 'tab' => 'materi'],
                ],
            ],
            'after' => [
                'label' => 'C. Setelah Rapat',
                'items' => [
                    ['key' => 'kesimpulan_hasil', 'label' => 'Kesimpulan dan Hasil Rapat', 'done' => $hasConclusions, 'tab' => 'notulen'],
                    ['key' => 'berita_acara', 'label' => 'Berita Acara Rapat (Opsional)', 'done' => $hasBa, 'tab' => 'notulen'],
                    ['key' => 'matriks_rtl', 'label' => 'Matriks Tindak Lanjut (RTL)', 'done' => count($rtlItems) > 0, 'tab' => 'notulen'],
                    ['key' => 'laporan_rapat', 'label' => 'Laporan Pelaksanaan Rapat', 'done' => $hasReport, 'tab' => 'notulen'],
                ],
            ],
        ];

        $doneCount = 0;
        $totalCount = 0;
        foreach ($phases as &$ph) {
            $phDone = 0;
            foreach ($ph['items'] as $it) {
                $totalCount++;
                if ($it['done']) {
                    $doneCount++;
                    $phDone++;
                }
            }
            $ph['done']  = $phDone;
            $ph['total'] = count($ph['items']);
        }
        unset($ph);

        return [
            'phases'     => $phases,
            'done_count' => $doneCount,
            'total'      => $totalCount,
            'percent'    => $totalCount > 0 ? (int) round(($doneCount / $totalCount) * 100) : 0,
        ];
    }
}
