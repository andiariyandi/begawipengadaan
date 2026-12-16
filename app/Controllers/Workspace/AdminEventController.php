<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Models\Communication\EventModel;
use App\Services\AuditService;
use App\Services\Communication\CommunicationService;
use App\Services\Communication\EventRegistrationStatus;
use App\Services\Communication\MeetingService;
use App\Services\EventAssessmentService;
use App\Services\EventRundownService;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Manajemen Event PBJ Terpadu di Workspace (Admin & Super Admin Only).
 * Mencakup CRUD Event, Rundown Acara, Materi Tayang, Konfigurasi Pre-Test / Post-Test / Self-Paced,
 * Kontrol Presensi & Kode Kehadiran, Manajemen Peserta / Waitlist, Serta Penerbitan Batch E-Sertifikat.
 */
class AdminEventController extends BaseController
{
    private ConnectionInterface $db;
    private AuditService $audit;
    private CommunicationService $comm;
    private EventModel $events;
    private EventAssessmentService $assessment;
    private EventRundownService $rundown;
    private MeetingService $meeting;

    public function __construct()
    {
        $this->db         = db_connect();
        $this->audit      = new AuditService();
        $this->comm       = new CommunicationService();
        $this->events     = new EventModel();
        $this->assessment = new EventAssessmentService();
        $this->rundown    = new EventRundownService();
        $this->meeting    = new MeetingService($this->db);
    }

    private function assertAdminOnly(): int
    {
        if (session()->get('isLoggedIn') !== true) {
            throw new \CodeIgniter\HTTP\Exceptions\RedirectException(
                redirect()->to(site_url('dashboard/masuk'))->with('error', 'Silakan masuk terlebih dahulu.')
            );
        }
        $userId = (int) session()->get('user_id');
        $auth   = new \App\Services\Identity\AuthorizationService();
        if ($userId < 1 || ! $auth->canAccessWorkspaceModule('events')) {
            throw new \CodeIgniter\HTTP\Exceptions\RedirectException(
                redirect()->to(site_url('workspace'))->with('error', 'Akses ditolak: Modul Kelola Event PBJ hanya untuk Administrator atau Admin Event.')
            );
        }
        return $userId;
    }

    private function baseViewData(string $title, array $breadcrumbTail = []): array
    {
        $auth      = new \App\Services\Identity\AuthorizationService();
        $rootLabel = $auth->isFullAdmin() ? 'Admin' : 'Workspace';
        $rootUrl   = $auth->isFullAdmin() ? route_to('workspace.admin.home') : route_to('workspace.home');
        return [
            'pageTitle'       => $title . ' | Workspace Admin',
            'breadcrumbTitle' => $title,
            'breadcrumbTail'  => array_merge(
                [
                    ['label' => $rootLabel, 'url' => $rootUrl],
                    ['label' => 'Event PBJ', 'url' => route_to('workspace.admin.events')],
                ],
                $breadcrumbTail
            ),
            'userName' => (string) (session()->get('name') ?: session()->get('username') ?: 'Administrator'),
        ];
    }

    // =========================================================================
    // 1. DAFTAR EVENT, SUMMARY & DETEKSI ANOMALI
    // =========================================================================
    public function index()
    {
        $this->assertAdminOnly();

        $events = $this->db->table('events e')
            ->select('e.*, fa.path AS cover_path')
            ->join('file_assets fa', 'fa.id = e.cover_file_id AND fa.deleted_at IS NULL', 'left')
            ->where('e.deleted_at IS NULL')
            ->orderBy('e.is_featured', 'DESC')
            ->orderBy('COALESCE(e.start_at, e.created_at)', 'DESC', false)
            ->orderBy('e.id', 'DESC')
            ->get()->getResultArray();

        $eventIds = array_column($events, 'id');
        $aggMap   = [];
        if ($eventIds !== []) {
            $aggRows = $this->db->table('event_registrations er')
                ->select(
                    'er.event_id, '
                    . 'SUM(CASE WHEN er.status IN ("registered","confirmed","promoted","attended","present","completed") THEN 1 ELSE 0 END) AS registered_count, '
                    . 'SUM(CASE WHEN er.status IN ("waitlisted","waitlist","waiting","pending") THEN 1 ELSE 0 END) AS waitlist_count, '
                    . 'SUM(CASE WHEN er.status NOT IN ("cancelled","rejected","no_show") AND (a.status = "present" OR er.status IN ("attended","present","completed")) THEN 1 ELSE 0 END) AS attended_count',
                    false
                )
                ->join('attendances a', 'a.event_registration_id = er.id', 'left')
                ->whereIn('er.event_id', $eventIds)
                ->groupBy('er.event_id')
                ->get()->getResultArray();
            foreach ($aggRows as $ar) {
                $aggMap[(int) $ar['event_id']] = $ar;
            }
        }
        foreach ($events as &$evAggRow) {
            $agg = $aggMap[(int) $evAggRow['id']] ?? null;
            $evAggRow['registered_count'] = (int) ($agg['registered_count'] ?? 0);
            $evAggRow['waitlist_count']   = (int) ($agg['waitlist_count'] ?? 0);
            $evAggRow['attended_count']   = (int) ($agg['attended_count'] ?? 0);
        }
        unset($evAggRow);

        $summary = [
            'total'             => count($events),
            'total_events'      => 0,
            'total_meetings'    => 0,
            'open_registration' => 0,
            'open_live'         => 0,
            'coming_soon'       => 0,
            'finished'          => 0,
            'draft'             => 0,
            'registrations'     => 0,
            'attended'          => 0,
        ];
        $anomalies = [
            'missing_reg_open'        => 0,
            'missing_reg_close'       => 0,
            'cert_without_attendance' => 0,
            'stale_active_status'     => 0,
            'unclosed_attendance'     => 0,
            'attended_uncertified'    => 0,
        ];

        $nowTs = time();
        $selfPacedMap = $this->assessment->resolveSelfPacedActiveMap($events);

        foreach ($events as &$ev) {
            $st      = (string) ($ev['status'] ?? 'draft');
            $endTs   = ! empty($ev['end_at']) ? strtotime((string) $ev['end_at']) : 0;
            $regOpTs = ! empty($ev['registration_open_at']) ? strtotime((string) $ev['registration_open_at']) : null;
            $regClTs = ! empty($ev['registration_close_at']) ? strtotime((string) $ev['registration_close_at']) : null;
            $isPast  = ($endTs > 0 && $endTs < $nowTs);
            $regStillOpen = ($regClTs !== null && $regClTs >= $nowTs);
            $ev['is_stale_active'] = ($isPast && ! $regStillOpen && in_array($st, ['open_registration', 'coming_soon', 'full'], true));
            $ev['is_self_paced_active'] = ! empty($selfPacedMap[(int) $ev['id']]);

            if ($st === 'open_registration') {
                $summary['open_registration']++;
            } elseif ($st === 'coming_soon') {
                $summary['coming_soon']++;
            } elseif ($st === 'finished') {
                $summary['finished']++;
            } elseif ($st === 'draft') {
                $summary['draft']++;
            }

            $isWindowOpenNow = ! in_array($st, ['draft', 'cancelled'], true)
                && ($regOpTs === null || $regOpTs <= $nowTs)
                && ($regClTs === null || $regClTs >= $nowTs)
                && ! ($st === 'coming_soon' && $regOpTs === null)
                && ! ($st === 'finished' && $regClTs === null)
                && ! ($isPast && $regClTs === null);
            $ev['is_reg_open_late'] = ($isPast && $regClTs !== null && $regClTs >= $nowTs && ! in_array($st, ['draft', 'cancelled'], true));
            if ($isWindowOpenNow && $st !== 'full') {
                $summary['open_live']++;
            }

            $summary['registrations'] += (int) ($ev['registered_count'] ?? 0);
            $summary['attended']      += (int) ($ev['attended_count'] ?? 0);

            $isRapatRow = ($ev['event_category'] ?? 'event') === 'rapat';
            if ($isRapatRow) {
                $summary['total_meetings']++;
            } else {
                $summary['total_events']++;
            }

            if (! $isRapatRow && empty($ev['registration_open_at'])) {
                $anomalies['missing_reg_open']++;
            }
            if (! $isRapatRow && empty($ev['registration_close_at'])) {
                $anomalies['missing_reg_close']++;
            }
            if (! $isRapatRow && ! empty($ev['certificate_enabled']) && empty($ev['attendance_code'])) {
                $anomalies['cert_without_attendance']++;
            }
            if ($ev['is_stale_active']) {
                $anomalies['stale_active_status']++;
            }
            if ($isPast && ! $regStillOpen && ! empty($ev['attendance_open_at']) && empty($ev['attendance_close_at'])) {
                $anomalies['unclosed_attendance']++;
            }
        }
        unset($ev);

        $anomalies['attended_uncertified'] = (int) $this->db->table('attendances a')
            ->join('event_registrations er', 'er.id = a.event_registration_id')
            ->join('events e', 'e.id = er.event_id')
            ->join('certificates c', 'c.source_type = "event_registration" AND c.source_id = er.id AND c.status = "issued"', 'left')
            ->where('e.deleted_at IS NULL')
            ->where('e.certificate_enabled', 1)
            ->where('er.user_id IS NOT NULL', null, false)
            ->whereIn('er.status', EventRegistrationStatus::ACCESS_RAW)
            ->where('a.status', 'present')
            ->where('c.id IS NULL', null, false)
            ->countAllResults();

        return view('main/workspace/pages/admin/event/index', array_merge(
            $this->baseViewData('Pusat Kelola Event PBJ'),
            compact('events', 'summary', 'anomalies')
        ));
    }

    public function reconcileIntegrity()
    {
        $actorId = $this->assertAdminOnly();
        $now     = date('Y-m-d H:i:s');
        $fixed   = 0;

        $rows = $this->db->table('events')->where('deleted_at IS NULL')->get()->getResultArray();
        foreach ($rows as $ev) {
            $upd = [];
            $isRapatRow = ($ev['event_category'] ?? 'event') === 'rapat';
            $startAt = ! empty($ev['start_at']) ? (string) $ev['start_at'] : (! empty($ev['created_at']) ? (string) $ev['created_at'] : $now);
            $endAt   = ! empty($ev['end_at']) ? (string) $ev['end_at'] : $startAt;
            if (strtotime($endAt) < strtotime($startAt)) {
                $endAt = $startAt;
                $upd['end_at'] = $endAt;
            }

            $regOpen  = ! empty($ev['registration_open_at']) ? (string) $ev['registration_open_at'] : null;
            $regClose = ! empty($ev['registration_close_at']) ? (string) $ev['registration_close_at'] : null;

            if (! $isRapatRow) {
                if ($regClose === null) {
                    $regClose = $endAt;
                    $upd['registration_close_at'] = $regClose;
                }

                if ($regOpen === null) {
                    $candidate = ! empty($ev['created_at']) ? (string) $ev['created_at'] : date('Y-m-d H:i:s', strtotime('-7 days', strtotime($startAt)));
                    if (strtotime($candidate) > strtotime($regClose)) {
                        $candidate = $regClose;
                    }
                    $upd['registration_open_at'] = $candidate;
                } elseif (strtotime($regOpen) > strtotime($regClose)) {
                    $upd['registration_open_at'] = $regClose;
                }

                if (! empty($ev['certificate_enabled']) && empty($ev['attendance_code'])) {
                    $code = $this->comm->formatNewAttendanceCode();
                    $upd['attendance_code']      = $code;
                    $upd['attendance_code_hash'] = hash('sha256', $code);
                }
            } else {
                if ((int) ($ev['certificate_enabled'] ?? 0) !== 0) {
                    $upd['certificate_enabled'] = 0;
                }
                if (empty($ev['meeting_qr_token'])) {
                    $upd['meeting_qr_token'] = MeetingService::generateQrToken();
                }
                if (($ev['meeting_access_type'] ?? 'open') === 'closed' && empty($ev['meeting_code'])) {
                    $mCode = $this->meeting->generateUniqueMeetingCode((int) ($ev['id'] ?? 0));
                    $upd['meeting_code']      = $mCode;
                    $upd['meeting_code_hash'] = hash('sha256', $mCode);
                }
            }

            // Tutup sesi presensi otomatis untuk event lampau yang masa pendaftaran susulannya juga telah berakhir
            $isPastEvent  = strtotime($endAt) < strtotime($now);
            $regClosePast = ($regClose === null || strtotime($regClose) <= strtotime($now));
            if ($isPastEvent && $regClosePast && ! empty($ev['attendance_open_at']) && empty($ev['attendance_close_at'])) {
                $attOpenTs = strtotime((string) $ev['attendance_open_at']);
                $upd['attendance_close_at'] = ($attOpenTs !== false && $attOpenTs > strtotime($endAt))
                    ? date('Y-m-d H:i:s', $attOpenTs)
                    : $endAt;
            }

            // Sinkronisasi status operasional event lampau yang masa pendaftarannya sudah berakhir menjadi finished
            $curStatus = (string) ($ev['status'] ?? 'draft');
            if ($isPastEvent && $regClosePast && in_array($curStatus, ['open_registration', 'coming_soon', 'full'], true)) {
                $upd['status'] = 'finished';
            }

            // Sinkronisasi mirror writable/uploads/event_cover -> public/uploads/event_cover agar URL statis & thumbnail konsisten
            if (! empty($ev['cover_file_id'])) {
                $fa = $this->db->table('file_assets')->select('path')->where('id', (int) $ev['cover_file_id'])->where('deleted_at IS NULL')->get()->getRowArray();
                if ($fa && ! empty($fa['path'])) {
                    $rel   = ltrim((string) $fa['path'], '/');
                    $fc    = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                    $wr    = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                    if (! is_file($fc) && is_file($wr)) {
                        if (! is_dir(dirname($fc))) {
                            @mkdir(dirname($fc), 0755, true);
                        }
                        @copy($wr, $fc);
                    }
                }
            }

            if ($upd !== []) {
                $upd['updated_by'] = $actorId;
                $upd['updated_at'] = $now;
                $this->db->table('events')->where('id', (int) $ev['id'])->update($upd);
                $fixed++;
            }
        }

        $this->audit->log($actorId, 'event.integrity.reconcile', 'events', 'system', null, ['fixed' => $fixed]);

        return redirect()->back()->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Rekonsiliasi Integritas Event Selesai',
            'message' => "Berhasil menormalisasi {$fixed} agenda event (status event lampau, jendela pendaftaran, penutupan presensi lewat jadwal & kode presensi sertifikat).",
            'badge'   => 'Zero Migration Sync',
        ]);
    }

    private function listExistingEventCovers(): array
    {
        $paths = [];
        foreach ([FCPATH . 'uploads/event_cover', WRITEPATH . 'uploads/event_cover'] as $dir) {
            if (! is_dir($dir)) {
                continue;
            }
            $files = @scandir($dir) ?: [];
            foreach ($files as $fname) {
                if ($fname === '.' || $fname === '..') {
                    continue;
                }
                $ext = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    continue;
                }
                $rel = 'uploads/event_cover/' . $fname;
                if (! isset($paths[$rel])) {
                    $paths[$rel] = $dir . DIRECTORY_SEPARATOR . $fname;
                }
            }
        }
        if ($paths === []) {
            return [];
        }
        krsort($paths);
        $relKeys  = array_keys($paths);
        $assetMap = [];
        $rows     = $this->db->table('file_assets')->select('id, path')->whereIn('path', $relKeys)->where('deleted_at IS NULL')->get()->getResultArray();
        foreach ($rows as $r) {
            $assetMap[ltrim((string) $r['path'], '/')] = (int) $r['id'];
        }
        $out = [];
        foreach (array_slice($relKeys, 0, 24) as $rel) {
            $fid = $assetMap[$rel] ?? null;
            $fc  = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            $out[] = [
                'rel_path' => $rel,
                'filename' => basename($rel),
                'file_id'  => $fid,
                'url'      => is_file($fc) ? base_url($rel) : ($fid ? site_url('file/' . $fid) : base_url($rel)),
            ];
        }
        return $out;
    }

    // =========================================================================
    // 2. FORM TAMBAH / UBAH EVENT
    // =========================================================================
    public function eventForm(?int $id = null)
    {
        $this->assertAdminOnly();
        $event = null;
        $rundownItems = [];
        $assessmentConfig = null;

        $defaultCapacity        = (int) (function_exists('setting') ? setting('event.default_capacity', 100) : 100);
        $defaultWaitlist        = (int) (function_exists('setting') ? setting('event.waitlist_enabled', 1) : 1);
        $activeRegistrantsCount = 0;

        if ($id !== null && $id > 0) {
            $event = $this->events->detail($id);
            if (! $event || ! empty($event['deleted_at'])) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
            }
            $rundownItems           = $this->rundown->getRundown($id, null);
            $assessmentConfig       = $this->assessment->getAssessmentConfig($id);
            $activeRegistrantsCount = $this->db->table('event_registrations')
                ->where('event_id', $id)
                ->whereIn('status', EventRegistrationStatus::ACCESS_RAW)
                ->countAllResults();
        } else {
            $assessmentConfig = $this->assessment->getAssessmentConfig(0);
        }

        $existingCovers = $this->listExistingEventCovers();
        $selectedCategory = strtolower(trim((string) ($this->request->getGet('kategori') ?: ($event['event_category'] ?? 'event'))));
        if (! in_array($selectedCategory, ['event', 'rapat'], true)) {
            $selectedCategory = 'event';
        }
        $meetingOpds        = $this->meeting->listAllActiveOpdsWithCount();
        $meetingInvitations = ($id !== null && $id > 0) ? $this->meeting->listInvitations($id) : [];
        $meetingTypes       = MeetingService::meetingTypes();
        $invUserIds         = array_values(array_filter(array_map(
            static fn (array $inv): int => (($inv['target_type'] ?? '') === 'user') ? (int) ($inv['user_id'] ?? 0) : 0,
            $meetingInvitations
        )));
        $meetingUsersQ = $this->db->table('users u')
            ->select('u.id, u.name, u.username, u.email, ap.employee_identifier AS nip, ap.position_name, ou.name AS opd_name')
            ->join('asn_profiles ap', 'ap.user_id = u.id', 'left')
            ->join('organization_units ou', 'ou.id = ap.organization_unit_id', 'left')
            ->where('u.deleted_at IS NULL');
        if ($invUserIds !== []) {
            $meetingUsersQ->groupStart()
                ->where('u.account_status', 'active')
                ->orWhereIn('u.id', $invUserIds)
                ->groupEnd();
            $meetingUsersQ->orderBy('FIELD(u.id, ' . implode(',', $invUserIds) . ') > 0 DESC', '', false);
        } else {
            $meetingUsersQ->where('u.account_status', 'active');
        }
        $meetingUsers = $meetingUsersQ
            ->orderBy('u.name', 'ASC')
            ->limit(max(600, count($invUserIds) + 100))
            ->get()->getResultArray();

        $formTitle = $event
            ? (MeetingService::isMeeting($event) ? 'Ubah Rapat Kedinasan' : 'Ubah Event PBJ')
            : ($selectedCategory === 'rapat' ? 'Buat Rapat Kedinasan Baru' : 'Buat Event PBJ Baru');

        return view('main/workspace/pages/admin/event/event_form', array_merge(
            $this->baseViewData($formTitle, [
                ['label' => $event ? 'Ubah #' . $id : ($selectedCategory === 'rapat' ? 'Tambah Rapat' : 'Tambah Event'), 'url' => ''],
            ]),
            compact(
                'event',
                'rundownItems',
                'assessmentConfig',
                'existingCovers',
                'defaultCapacity',
                'defaultWaitlist',
                'activeRegistrantsCount',
                'selectedCategory',
                'meetingOpds',
                'meetingInvitations',
                'meetingTypes',
                'meetingUsers'
            )
        ));
    }

    public function saveEvent()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;

        if (! $this->validate([
            'title'       => 'required|max_length[255]',
            'start_at'    => 'required',
            'end_at'      => 'required',
            'meeting_url' => 'permit_empty|valid_url_strict',
            'cover_image' => 'permit_empty|is_image[cover_image]|max_size[cover_image,5120]|mime_in[cover_image,image/jpg,image/jpeg,image/png,image/webp]',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $payload = [
            'title'                   => trim((string) $this->request->getPost('title')),
            'event_category'          => trim((string) ($this->request->getPost('event_category') ?: 'event')),
            'organizer_name'          => trim((string) $this->request->getPost('organizer_name')),
            'meeting_access_type'     => trim((string) ($this->request->getPost('meeting_access_type') ?: 'open')),
            'meeting_code'            => trim((string) $this->request->getPost('meeting_code')),
            'meeting_leader_name'     => trim((string) $this->request->getPost('meeting_leader_name')),
            'meeting_leader_title'    => trim((string) $this->request->getPost('meeting_leader_title')),
            'meeting_secretary_name'  => trim((string) $this->request->getPost('meeting_secretary_name')),
            'meeting_secretary_title' => trim((string) $this->request->getPost('meeting_secretary_title')),
            'meeting_purpose'         => trim((string) $this->request->getPost('meeting_purpose')),
            'type'                    => trim((string) ($this->request->getPost('type') ?: 'webinar')),
            'mode'                    => trim((string) ($this->request->getPost('mode') ?: 'online')),
            'status'                  => trim((string) ($this->request->getPost('status') ?: 'open_registration')),
            'visibility'              => trim((string) ($this->request->getPost('visibility') ?: 'public')),
            'summary'                 => trim((string) $this->request->getPost('summary')),
            'description'             => (string) $this->request->getPost('description'),
            'start_at'                => (string) $this->request->getPost('start_at'),
            'end_at'                  => (string) $this->request->getPost('end_at'),
            'location'                => trim((string) $this->request->getPost('location')),
            'meeting_url'             => trim((string) $this->request->getPost('meeting_url')),
            'registration_open_at'    => (string) $this->request->getPost('registration_open_at'),
            'registration_close_at'   => (string) $this->request->getPost('registration_close_at'),
            'capacity'                => $this->request->getPost('capacity'),
            'waitlist_enabled'        => $this->request->getPost('waitlist_enabled') ? 1 : 0,
            'certificate_enabled'     => ($this->request->getPost('event_category') === 'rapat') ? 0 : ($this->request->getPost('certificate_enabled') ? 1 : 0),
            'is_featured'             => $this->request->getPost('is_featured') ? 1 : 0,
            'carousel_enabled'        => 0,
            'carousel_order'          => null,
            'cancellation_reason'     => trim((string) $this->request->getPost('cancellation_reason')),
            'remove_cover'            => $this->request->getPost('remove_cover') === '1',
            'existing_cover_path'     => trim((string) $this->request->getPost('existing_cover_path')),
            'cover_file'              => $this->request->getFile('cover_image'),
            'sync_meeting_invitations'=> $this->request->getPost('sync_meeting_invitations') === '1',
            'invite_user_ids'         => (array) ($this->request->getPost('invite_user_ids') ?: []),
            'invite_opd_ids'          => (array) ($this->request->getPost('invite_opd_ids') ?: []),
            'invite_manual_submitted' => $this->request->getPost('invite_manual_submitted') === '1',
            'invite_manual'           => (array) ($this->request->getPost('invite_manual') ?: []),
        ];

        $rundownJson = $this->request->getPost('rundown_data');
        if ($rundownJson !== null && trim((string) $rundownJson) !== '') {
            $payload['rundown_data'] = trim((string) $rundownJson);
        } elseif (is_array($this->request->getPost('rundown'))) {
            $payload['rundown'] = $this->request->getPost('rundown');
        }

        try {
            if ($isEdit) {
                $ok = $this->comm->updateEvent($id, $payload, $actorId);
                if (! $ok) {
                    return redirect()->back()->withInput()->with('error', 'Event tidak ditemukan atau gagal diperbarui.');
                }
                $this->comm->reconcileEventCapacityAndWaitlist($id, strtolower($payload['status']) === 'full');
                $savedId = $id;
            } else {
                $savedId = $this->comm->createEvent($payload, $actorId);
            }

            $isRapatFormInput = strtolower(trim((string) ($payload['event_category'] ?? 'event'))) === 'rapat';
            if ($isRapatFormInput || $this->request->getPost('jp') !== null || $this->request->getPost('meeting_platform') !== null) {
                $currentCfg = $this->assessment->getAssessmentConfig($savedId);
                if ($isRapatFormInput) {
                    $currentCfg['allow_external_guest'] = $this->request->getPost('allow_external_guest') === '1';
                }
                if ($this->request->getPost('jp') !== null) {
                    $currentCfg['jp'] = max(1, min(120, (int) $this->request->getPost('jp')));
                }
                if ($this->request->getPost('meeting_platform') !== null) {
                    $mpVal = trim((string) $this->request->getPost('meeting_platform'));
                    $currentCfg['meeting_platform'] = $mpVal;
                    if ($mpVal !== 'other') {
                        $currentCfg['meeting_platform_label'] = '';
                    } elseif ($this->request->getPost('meeting_platform_label') !== null) {
                        $currentCfg['meeting_platform_label'] = (string) $this->request->getPost('meeting_platform_label');
                    }
                } elseif ($this->request->getPost('meeting_platform_label') !== null) {
                    $currentCfg['meeting_platform_label'] = (string) $this->request->getPost('meeting_platform_label');
                }
                $this->assessment->saveAssessmentConfig($savedId, $currentCfg, $actorId);
            }

            $savedEventRow = $this->events->detail($savedId) ?: $payload;
            $isMtgSaved    = MeetingService::isMeeting($savedEventRow);
            return redirect()->to(route_to('workspace.admin.events.detail', $savedId))->with('ws_status_modal', [
                'type'    => 'success',
                'title'   => $isMtgSaved ? ($isEdit ? 'Rapat Kedinasan Diperbarui' : 'Rapat Kedinasan Diterbitkan') : ($isEdit ? 'Event Diperbarui' : 'Event Baru Diterbitkan'),
                'message' => $isMtgSaved
                    ? 'Pengaturan agenda rapat, akses kode/QR, dan daftar undangan berhasil disimpan. Kelola daftar hadir, polling & notulen di Studio Rapat.'
                    : 'Data event & jendela pendaftaran berhasil disimpan. Kelola rundown, materi tayang, kuis, presensi & peserta di studio event.',
                'badge'   => $isMtgSaved ? 'Rapat Kedinasan' : 'Event PBJ',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function updateStatus(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $status  = trim((string) $this->request->getPost('status'));
        $reason  = trim((string) $this->request->getPost('cancellation_reason'));

        try {
            $ok = $this->comm->updateEvent($id, [
                'status'              => $status,
                'cancellation_reason' => $reason ?: 'Diperbarui oleh Administrator',
            ], $actorId);

            if (! $ok) {
                return redirect()->back()->with('error', 'Event tidak ditemukan.');
            }
            return redirect()->back()->with('success', 'Status event berhasil diperbarui.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal memperbarui status: ' . $e->getMessage());
        }
    }

    public function deleteEvent(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $this->comm->deleteEvent($id, $actorId);
        return redirect()->to(route_to('workspace.admin.events'))->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Event Dihapus',
            'message' => 'Agenda event berhasil dihapus (soft-delete).',
            'badge'   => 'Terarsip',
        ]);
    }

    public function toggleFeatured(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }

        $next = ! empty($event['is_featured']) ? 0 : 1;
        $this->db->table('events')->where('id', $id)->update([
            'is_featured'      => $next,
            'carousel_enabled' => 0,
            'carousel_order'   => null,
            'updated_by'       => $actorId,
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);
        $this->audit->log($actorId, 'event.toggle_featured', 'events', 'event', $id, ['is_featured' => $next]);

        return redirect()->back()->with('success', $next === 1
            ? 'Event "' . ($event['title'] ?? '') . '" ditandai Unggulan (prioritas urutan awal galeri).'
            : 'Status Event Unggulan pada "' . ($event['title'] ?? '') . '" dinonaktifkan.');
    }

    public function duplicateEvent(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $source  = $this->events->detail($id);
        if (! $source || ! empty($source['deleted_at'])) {
            return redirect()->back()->with('error', 'Event sumber tidak ditemukan.');
        }

        $now        = date('Y-m-d H:i:s');
        $title      = '[Salinan] ' . (string) $source['title'];
        $isSrcRapat = MeetingService::isMeeting($source);
        $srcAccess  = strtolower(trim((string) ($source['meeting_access_type'] ?? 'open')));
        $newMCode   = ($isSrcRapat && $srcAccess === 'closed') ? $this->meeting->generateUniqueMeetingCode() : null;
        $payload    = [
            'title'                   => mb_strimwidth($title, 0, 245, '...'),
            'slug'                    => $this->events->generateUniqueSlug($title),
            'type'                    => $source['type'] ?? ($isSrcRapat ? 'rapat_koordinasi' : 'webinar'),
            'event_category'          => $isSrcRapat ? 'rapat' : 'event',
            'organizer_name'          => $source['organizer_name'] ?? null,
            'meeting_access_type'     => $srcAccess ?: 'open',
            'meeting_code'            => $newMCode,
            'meeting_code_hash'       => $newMCode !== null ? hash('sha256', $newMCode) : null,
            'meeting_qr_token'        => $isSrcRapat ? MeetingService::generateQrToken() : null,
            'meeting_leader_name'     => $source['meeting_leader_name'] ?? null,
            'meeting_leader_title'    => $source['meeting_leader_title'] ?? null,
            'meeting_secretary_name'  => $source['meeting_secretary_name'] ?? null,
            'meeting_secretary_title' => $source['meeting_secretary_title'] ?? null,
            'allow_uninvited_access'  => (int) ($source['allow_uninvited_access'] ?? 1),
            'mode'                    => $source['mode'] ?? 'online',
            'status'                  => 'draft',
            'visibility'              => $source['visibility'] ?? 'public',
            'summary'                 => $source['summary'] ?? '',
            'meeting_purpose'         => $source['meeting_purpose'] ?? null,
            'description'             => $source['description'] ?? '',
            'cover_file_id'           => $source['cover_file_id'] ?? null,
            'is_featured'             => 0,
            'carousel_enabled'        => 0,
            'carousel_order'          => null,
            'start_at'                => $source['start_at'] ?? $now,
            'end_at'                  => $source['end_at'] ?? $now,
            'location'                => $source['location'] ?? '',
            'meeting_url'             => $source['meeting_url'] ?? '',
            'registration_open_at'    => $source['registration_open_at'] ?? null,
            'registration_close_at'   => $source['registration_close_at'] ?? null,
            'capacity'                => $source['capacity'] ?? null,
            'waitlist_enabled'        => (int) ($source['waitlist_enabled'] ?? 1),
            'certificate_enabled'     => $isSrcRapat ? 0 : (int) ($source['certificate_enabled'] ?? 1),
            'created_by'              => $actorId,
            'updated_by'              => $actorId,
            'created_at'              => $now,
            'updated_at'              => $now,
        ];

        $newId = (int) $this->events->insert($payload, true);
        if ($newId <= 0) {
            return redirect()->back()->with('error', 'Gagal menduplikasi event.');
        }

        if ($isSrcRapat) {
            $srcInvites = $this->meeting->listInvitations($id);
            $uIds       = [];
            $oIds       = [];
            $rLabels    = [];
            $mList      = [];
            foreach ($srcInvites as $si) {
                $t = (string) ($si['target_type'] ?? 'user');
                if ($t === 'user' && ! empty($si['user_id'])) {
                    $uIds[] = (int) $si['user_id'];
                    if (! empty($si['role_label'])) {
                        $rLabels['user_' . (int) $si['user_id']] = $si['role_label'];
                    }
                } elseif ($t === 'opd' && ! empty($si['organization_unit_id'])) {
                    $oIds[] = (int) $si['organization_unit_id'];
                    if (! empty($si['role_label'])) {
                        $rLabels['opd_' . (int) $si['organization_unit_id']] = $si['role_label'];
                    }
                } elseif ($t === 'manual' && ! empty($si['manual_name'])) {
                    $mList[] = [
                        'name'        => $si['manual_name'],
                        'institution' => $si['manual_institution'] ?? '',
                        'role_label'  => $si['role_label'] ?? '',
                        'contact'     => $si['manual_contact'] ?? '',
                    ];
                }
            }
            if ($uIds !== [] || $oIds !== [] || $mList !== []) {
                $this->meeting->syncInvitations($newId, $uIds, $oIds, $rLabels, $actorId, $mList !== [] ? $mList : null);
            }
        }

        $srcRundown = $this->rundown->getRundown($id, null);
        if ($srcRundown !== []) {
            $this->rundown->saveRundown($newId, $srcRundown, $actorId);
        }
        $srcAssessment = $this->assessment->getAssessmentConfig($id);
        $this->assessment->saveAssessmentConfig($newId, $srcAssessment, $actorId);

        $this->audit->log($actorId, 'event.duplicate', 'events', 'event', $newId, ['source_id' => $id]);

        return redirect()->to(route_to('workspace.admin.events.edit', $newId))->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => $isSrcRapat ? 'Rapat Kedinasan Diduplikasi' : 'Event Diduplikasi',
            'message' => $isSrcRapat
                ? 'Salinan rapat dibuat dalam status Draft beserta daftar undangan, rundown, dan kode/QR baru. Silakan perbarui judul & jadwal.'
                : 'Salinan event dibuat dalam status Draft beserta rundown dan pengaturan evaluasinya. Silakan perbarui judul & jadwal.',
            'badge'   => 'Draft Baru',
        ]);
    }

    // =========================================================================
    // 3. STUDIO DETAIL EVENT (6 TAB TERPADU)
    // =========================================================================
    public function detail(int $id)
    {
        $this->assertAdminOnly();
        $event = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
        }

        $isMeeting = MeetingService::isMeeting($event);
        if ($isMeeting) {
            $event = $this->meeting->ensureMeetingTokens($id) ?: $event;
        }

        $allowedTabs = $isMeeting
            ? ['overview', 'undangan', 'rundown', 'materi', 'daftar_hadir', 'polling', 'dokumentasi', 'notulen']
            : ['overview', 'rundown', 'materi', 'assessment', 'presensi', 'peserta'];

        $activeTab = trim((string) ($this->request->getGet('tab') ?: 'overview'));
        if ($isMeeting && $activeTab === 'peserta') {
            $activeTab = 'daftar_hadir';
        } elseif ($isMeeting && $activeTab === 'presensi') {
            $activeTab = 'daftar_hadir';
        }
        if (! in_array($activeTab, $allowedTabs, true)) {
            $activeTab = 'overview';
        }

        $rundownItems     = ($activeTab === 'rundown' || $activeTab === 'overview') ? $this->rundown->getRundown($id, $event) : [];
        $hasCustomRundown = ($activeTab === 'rundown') ? ($this->db->table('file_assets')
            ->where('resource_type', 'event_rundown')
            ->where('resource_id', $id)
            ->where('deleted_at IS NULL')
            ->countAllResults() > 0) : false;
        $materials             = ($activeTab === 'materi' || $activeTab === 'overview') ? $this->assessment->getMaterials($id) : [];
        $assessmentConfig      = $this->assessment->getAssessmentConfig($id);
        $meetingPlatform       = \App\Services\EventAssessmentService::resolveMeetingPlatformMeta($assessmentConfig, $event['meeting_url'] ?? null);
        $assessmentStats       = (! $isMeeting && in_array($activeTab, ['overview', 'assessment'], true)) ? $this->assessment->getAssessmentStats($id) : [];
        $assessmentSubmissions = (! $isMeeting && in_array($activeTab, ['assessment', 'peserta'], true)) ? $this->assessment->getParticipantSubmissionsSummary($id) : [];
        $submissionByUserId    = [];
        foreach ($assessmentSubmissions as $subRow) {
            $submissionByUserId[(int) $subRow['user_id']] = $subRow;
        }
        $certTemplate          = (! $isMeeting && $activeTab === 'overview') ? (new \App\Models\Certificate\CertificateTemplateModel())->findForEvent($id) : null;

        $registrations = $this->db->table('event_registrations er')
            ->select('er.*, u.name AS user_name, u.username, u.email AS user_email, u.phone AS user_phone,
                      a.status AS attendance_status, a.recorded_at AS checked_in_at, a.notes AS attendance_notes,
                      cert.certificate_number, cert.id AS certificate_id')
            ->join('users u', 'u.id = er.user_id', 'left')
            ->join('attendances a', 'a.event_registration_id = er.id', 'left')
            ->join('certificates cert', 'cert.source_type = "event_registration" AND cert.source_id = er.id AND cert.status = "issued"', 'left')
            ->where('er.event_id', $id)
            ->orderBy('er.registered_at', 'DESC')
            ->get()->getResultArray();

        $regStats = [
            'total'            => count($registrations),
            'confirmed'        => 0,
            'waitlist'         => 0,
            'attended'         => 0,
            'attended_account' => 0,
            'no_show'          => 0,
            'cancelled'        => 0,
            'certified'        => 0,
        ];

        foreach ($registrations as &$reg) {
            $canonical = EventRegistrationStatus::fromRow($reg);
            $reg['canonical_status'] = $canonical;
            if ($canonical === EventRegistrationStatus::CONFIRMED || $canonical === EventRegistrationStatus::PROMOTED) {
                $regStats['confirmed']++;
            } elseif ($canonical === EventRegistrationStatus::WAITLIST) {
                $regStats['waitlist']++;
            } elseif ($canonical === EventRegistrationStatus::ATTENDED) {
                $regStats['attended']++;
                $regStats['confirmed']++;
                if ((int) ($reg['user_id'] ?? 0) > 0) {
                    $regStats['attended_account']++;
                }
            } elseif ($canonical === EventRegistrationStatus::NO_SHOW) {
                $regStats['no_show']++;
            } elseif ($canonical === EventRegistrationStatus::CANCELLED) {
                $regStats['cancelled']++;
            }
            if (! empty($reg['certificate_number'])) {
                $regStats['certified']++;
            }
        }
        unset($reg);

        $attendanceCode    = trim((string) ($event['attendance_code'] ?? ''));
        $meetingEntryUrl   = $isMeeting
            ? site_url('event/' . rawurlencode((string) ($event['slug'] ?? '')) . '/masuk?token=' . urlencode((string) ($event['meeting_qr_token'] ?? '')))
            : '';
        $checkinDirectUrl  = $isMeeting
            ? $meetingEntryUrl
            : ($attendanceCode !== ''
                ? site_url('event/' . rawurlencode((string) ($event['slug'] ?? '')) . '/presensi?code=' . urlencode($attendanceCode))
                : '');
        $presenterQrDataUri = '';
        if ($checkinDirectUrl !== '' && in_array($activeTab, ['overview', 'presensi', 'daftar_hadir'], true)) {
            try {
                $presenterQrDataUri = (new \App\Services\CertificateQrGenerator())->generateUrlDataUri($checkinDirectUrl, 260);
            } catch (\Throwable $e) {
                log_message('warning', 'Presenter QR generation error: ' . $e->getMessage());
            }
        }

        $nowTs     = time();
        $attOpenAt = ! empty($event['attendance_open_at']) ? strtotime((string) $event['attendance_open_at']) : null;
        $attCloseAt = ! empty($event['attendance_close_at']) ? strtotime((string) $event['attendance_close_at']) : null;
        $attendanceState = ($attOpenAt !== null && $attOpenAt <= $nowTs && ($attCloseAt === null || $attCloseAt > $nowTs))
            ? 'open'
            : (($attCloseAt !== null && $attCloseAt <= $nowTs) ? 'closed' : 'not_open');

        $needSnapshotTab    = in_array($activeTab, ['overview', 'presensi', 'daftar_hadir'], true);
        $attendanceSnapshot = (! $isMeeting && $needSnapshotTab) ? $this->buildAttendanceSnapshot($id, $event, $registrations) : [];

        $availableUsers = [];
        if (in_array($activeTab, ['peserta', 'daftar_hadir'], true)) {
            $registeredUserIds = array_values(array_filter(array_map(
                static fn(array $r): int => (($r['status'] ?? '') !== 'cancelled') ? (int) ($r['user_id'] ?? 0) : 0,
                $registrations
            )));
            $availBuilder = $this->db->table('users')
                ->select('id, name, username, email')
                ->where('deleted_at IS NULL')
                ->orderBy('name', 'ASC')
                ->limit(250);
            if ($registeredUserIds !== []) {
                $availBuilder->whereNotIn('id', $registeredUserIds);
            }
            $availableUsers = $availBuilder->get()->getResultArray();
        }

        $meetingChecklist           = ($isMeeting && $activeTab === 'overview') ? $this->meeting->getAdministrativeChecklist($id, $event) : [];
        $meetingInvitations         = ($isMeeting && in_array($activeTab, ['overview', 'undangan'], true)) ? $this->meeting->listInvitations($id) : [];
        $meetingOpds                = ($isMeeting && in_array($activeTab, ['undangan', 'notulen'], true)) ? $this->meeting->listAllActiveOpdsWithCount() : [];
        $meetingLiveSummary         = ($isMeeting && in_array($activeTab, ['overview', 'daftar_hadir'], true)) ? $this->meeting->getLiveMeetingSummary($id) : [];
        $meetingOrderedParticipants = ($isMeeting && $activeTab === 'daftar_hadir') ? $this->meeting->listOrderedParticipants($id) : [];
        if ($isMeeting && $needSnapshotTab) {
            $attendanceSnapshot = $this->buildAttendanceSnapshot($id, $event, $registrations, $meetingLiveSummary);
        }
        $meetingPolls               = ($isMeeting && $activeTab === 'polling') ? $this->meeting->listPollsWithResults($id) : [];
        $meetingDocs                = ($isMeeting && $activeTab === 'dokumentasi') ? $this->meeting->listMeetingDocumentation($id) : [];
        $meetingMinutes             = ($isMeeting && in_array($activeTab, ['dokumentasi', 'notulen'], true)) ? $this->meeting->getMinutes($id, $event) : [];
        $meetingRtlItems            = ($isMeeting && $activeTab === 'notulen') ? $this->meeting->listActionItems($id) : [];
        $meetingAllUsers = [];
        if ($isMeeting && in_array($activeTab, ['undangan', 'notulen'], true)) {
            $studioInvUserIds = array_values(array_filter(array_map(
                static fn (array $inv): int => (($inv['target_type'] ?? '') === 'user') ? (int) ($inv['user_id'] ?? 0) : 0,
                $meetingInvitations
            )));
            $allUsersQ = $this->db->table('users u')
                ->select('u.id, u.name, u.username, u.email, ap.employee_identifier AS nip, ap.position_name, ou.name AS opd_name')
                ->join('asn_profiles ap', 'ap.user_id = u.id', 'left')
                ->join('organization_units ou', 'ou.id = ap.organization_unit_id', 'left')
                ->where('u.deleted_at IS NULL');
            if ($studioInvUserIds !== []) {
                $allUsersQ->groupStart()
                    ->where('u.account_status', 'active')
                    ->orWhereIn('u.id', $studioInvUserIds)
                    ->groupEnd();
                $allUsersQ->orderBy('FIELD(u.id, ' . implode(',', $studioInvUserIds) . ') > 0 DESC', '', false);
            } else {
                $allUsersQ->where('u.account_status', 'active');
            }
            $meetingAllUsers = $allUsersQ
                ->orderBy('u.name', 'ASC')
                ->limit(max(600, count($studioInvUserIds) + 100))
                ->get()->getResultArray();
        }

        return view('main/workspace/pages/admin/event/detail', array_merge(
            $this->baseViewData(($isMeeting ? 'Studio Rapat: ' : 'Studio Event: ') . $event['title'], [
                ['label' => $event['title'], 'url' => ''],
            ]),
            compact(
                'event',
                'isMeeting',
                'activeTab',
                'rundownItems',
                'hasCustomRundown',
                'materials',
                'assessmentConfig',
                'meetingPlatform',
                'assessmentStats',
                'assessmentSubmissions',
                'submissionByUserId',
                'certTemplate',
                'registrations',
                'regStats',
                'meetingEntryUrl',
                'checkinDirectUrl',
                'presenterQrDataUri',
                'attendanceState',
                'attendanceSnapshot',
                'availableUsers',
                'meetingChecklist',
                'meetingInvitations',
                'meetingOpds',
                'meetingLiveSummary',
                'meetingOrderedParticipants',
                'meetingPolls',
                'meetingDocs',
                'meetingMinutes',
                'meetingRtlItems',
                'meetingAllUsers'
            )
        ));
    }

    public function attendanceLiveStats(int $id)
    {
        $this->assertAdminOnly();
        $event = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Event tidak ditemukan.']);
        }

        $isMtg       = MeetingService::isMeeting($event);
        $meetingLive = $isMtg ? $this->meeting->getLiveMeetingSummary($id) : null;
        $snap        = $this->buildAttendanceSnapshot($id, $event, null, $meetingLive);
        if ($isMtg && $meetingLive !== null) {
            $snap['meeting_live'] = $meetingLive;
        }

        return $this->response->setJSON($snap);
    }

    private function buildAttendanceSnapshot(int $eventId, array $event, ?array $preloadedRegs = null, ?array $preloadedMeetingLive = null): array
    {
        $rows = $preloadedRegs ?? $this->db->table('event_registrations er')
            ->select('er.id, er.user_id, er.guest_name, er.status, er.promoted_at, er.registered_at, u.name AS user_name, a.status AS attendance_status, a.recorded_at AS checked_in_at')
            ->join('users u', 'u.id = er.user_id', 'left')
            ->join('attendances a', 'a.event_registration_id = er.id', 'left')
            ->where('er.event_id', $eventId)
            ->orderBy('a.recorded_at', 'DESC')
            ->orderBy('COALESCE(u.name, er.guest_name)', 'ASC', false)
            ->get()->getResultArray();

        $attendedList    = [];
        $unattendedList  = [];
        $seenRegUserIds  = [];

        foreach ($rows as $row) {
            $canonical = $row['canonical_status'] ?? EventRegistrationStatus::fromRow($row);
            if (! in_array($canonical, [EventRegistrationStatus::CONFIRMED, EventRegistrationStatus::PROMOTED, EventRegistrationStatus::ATTENDED], true)) {
                continue;
            }
            if (! empty($row['user_id'])) {
                $seenRegUserIds[(int) $row['user_id']] = true;
            }
            $displayName = trim((string) ($row['user_name'] ?? '')) ?: (trim((string) ($row['guest_name'] ?? '')) ?: ('Peserta #' . (int) $row['id']));
            if ($canonical === EventRegistrationStatus::ATTENDED) {
                $ts = ! empty($row['checked_in_at']) ? strtotime((string) $row['checked_in_at']) : false;
                $attendedList[] = [
                    'id'   => (int) $row['id'],
                    'name' => $displayName,
                    'time' => $ts !== false ? date('H:i', $ts) : '--:--',
                    '_ts'  => $ts !== false ? $ts : 0,
                ];
            } else {
                $unattendedList[] = [
                    'id'   => (int) $row['id'],
                    'name' => $displayName,
                ];
            }
        }

        usort($attendedList, static function (array $a, array $b): int {
            $cmp = $b['_ts'] <=> $a['_ts'];
            return $cmp !== 0 ? $cmp : ($b['id'] <=> $a['id']);
        });
        $attendedList = array_map(static fn(array $it): array => [
            'id'   => $it['id'],
            'name' => $it['name'],
            'time' => $it['time'],
        ], $attendedList);

        $isMeetingEv = MeetingService::isMeeting($event);
        if ($isMeetingEv) {
            $seenManualGuestNames = [];
            foreach ($rows as $row) {
                if ((int) ($row['user_id'] ?? 0) <= 0 && ! empty($row['guest_name'])) {
                    $seenManualGuestNames[mb_strtolower(trim((string) $row['guest_name']))] = true;
                }
            }
            $ml = $preloadedMeetingLive ?? $this->meeting->getLiveMeetingSummary($eventId);
            foreach (($ml['not_arrived_users'] ?? []) as $nu) {
                $nuid     = (int) ($nu['user_id'] ?? 0);
                $isManSrc = ($nu['source'] ?? 'user') === 'manual' || $nuid <= 0;
                if (! $isManSrc && $nuid > 0 && isset($seenRegUserIds[$nuid])) {
                    continue;
                }
                $nuNameKey = mb_strtolower(trim((string) ($nu['name'] ?? '')));
                if ($isManSrc && $nuNameKey !== '' && isset($seenManualGuestNames[$nuNameKey])) {
                    continue;
                }
                $unattendedList[] = [
                    'id'   => $isManSrc ? (9500000 + (int) ($nu['invitation_id'] ?? 0)) : (9000000 + $nuid),
                    'name' => (string) ($nu['name'] ?? '-') . (! empty($nu['institution']) && $nu['institution'] !== '-' ? ' (' . $nu['institution'] . ')' : ''),
                ];
            }
            foreach (($ml['not_arrived_opds'] ?? []) as $no) {
                $unattendedList[] = [
                    'id'   => 8000000 + (int) ($no['organization_unit_id'] ?? 0),
                    'name' => '[OPD] ' . (string) ($no['opd_name'] ?? '-'),
                ];
            }
        }

        usort($unattendedList, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        $attendedTotal   = count($attendedList);
        $unattendedTotal = count($unattendedList);
        $confirmedTotal  = $attendedTotal + $unattendedTotal;
        $percent         = $confirmedTotal > 0 ? (int) round(($attendedTotal / $confirmedTotal) * 100) : 0;

        $nowTs  = time();
        $openAt = ! empty($event['attendance_open_at']) ? strtotime((string) $event['attendance_open_at']) : null;
        $closeAt = ! empty($event['attendance_close_at']) ? strtotime((string) $event['attendance_close_at']) : null;
        $isOpen = $isMeetingEv
            ? ! in_array(strtolower((string) ($event['status'] ?? 'draft')), ['draft', 'cancelled', 'archived', 'finished'], true)
            : ($openAt !== null && $openAt <= $nowTs && ($closeAt === null || $closeAt > $nowTs));

        $topAttId  = $attendedList[0]['id'] ?? 0;
        $signature = $confirmedTotal . ':' . $attendedTotal . ':' . $unattendedTotal . ':' . $topAttId . ':' . ($isOpen ? '1' : '0');

        return [
            'is_open'          => $isOpen,
            'signature'        => $signature,
            'confirmed_total'  => $confirmedTotal,
            'attended_total'   => $attendedTotal,
            'unattended_total' => $unattendedTotal,
            'percent'          => $percent,
            'attended_list'    => $attendedList,
            'unattended_list'  => $unattendedList,
            'server_time'      => date('H:i:s'),
        ];
    }

    public function saveRundown(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }

        $rawData = $this->request->getPost('rundown_data');
        $items   = [];
        if (is_string($rawData) && trim($rawData) !== '') {
            $decoded = json_decode($rawData, true);
            if (is_array($decoded)) {
                $items = $decoded;
            }
        } elseif (is_array($this->request->getPost('rundown'))) {
            $items = (array) $this->request->getPost('rundown');
        }

        $this->rundown->saveRundown($id, $items, $actorId);
        $this->audit->log($actorId, 'event.rundown.save', 'events', 'event', $id, ['count' => count($items)]);

        $msg = count($items) > 0
            ? 'Susunan acara / rundown event berhasil disimpan (' . count($items) . ' sesi).'
            : 'Susunan acara / rundown event dikosongkan.';
        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=rundown')->with('success', $msg);
    }

    public function uploadMaterial(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }

        $file = $this->request->getFile('material_file');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Pilih file bahan agenda (PDF, PPTX, DOCX, XLSX, atau gambar PNG/JPG/WEBP untuk Virtual Background) yang valid.');
        }

        $category = (string) ($this->request->getPost('category') ?: 'materi_tayang');
        $fileId   = $this->assessment->uploadMaterial($id, $file, [
            'title'    => (string) $this->request->getPost('title'),
            'speaker'  => (string) $this->request->getPost('speaker'),
            'notes'    => (string) $this->request->getPost('notes'),
            'category' => $category,
        ], $actorId);

        if ($fileId === null) {
            $errMsg = $category === 'virtual_background'
                ? 'Kategori Virtual Background wajib berupa gambar PNG, JPG, JPEG, atau WEBP (maksimal 20 MB).'
                : 'Format atau ukuran file tidak didukung. Gunakan PDF, PPT, PPTX, DOC, DOCX, XLS, XLSX, atau PNG/JPG/WEBP maksimal 20 MB.';
            return redirect()->back()->with('error', $errMsg);
        }

        $this->audit->log($actorId, 'event.material.upload', 'file_assets', 'event', $id, ['file_id' => $fileId]);
        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=materi')->with('success', 'Materi tayang event berhasil diunggah.');
    }

    public function deleteMaterial(int $id, int $fileId)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }
        $this->assessment->deleteMaterial($fileId, $id);
        $this->audit->log($actorId, 'event.material.delete', 'file_assets', 'event', $id, ['file_id' => $fileId]);
        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=materi')->with('success', 'Materi event berhasil dihapus.');
    }

    public function updateMaterial(int $id, int $fileId)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }
        $ok = $this->assessment->updateMaterialMetadata($fileId, $id, [
            'title'    => (string) $this->request->getPost('title'),
            'speaker'  => (string) $this->request->getPost('speaker'),
            'category' => (string) $this->request->getPost('category'),
            'notes'    => (string) $this->request->getPost('notes'),
        ]);
        if (! $ok) {
            return redirect()->back()->with('error', 'Data materi tidak ditemukan.');
        }
        $this->audit->log($actorId, 'event.material.update', 'file_assets', 'event', $id, ['file_id' => $fileId]);
        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=materi')->with('success', 'Informasi materi event berhasil diperbarui.');
    }

    public function saveAssessment(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }

        $existingCfg = $this->assessment->getAssessmentConfig($id);

        $decodeQuizField = static function (?string $raw, array $fallback): array {
            if ($raw === null || trim($raw) === '') {
                return $fallback;
            }
            $decoded = json_decode($raw, true);
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                return $fallback;
            }
            return $decoded;
        };

        $preRaw  = $this->request->getPost('pre_test_data');
        $postRaw = $this->request->getPost('post_test_data');
        $spRaw   = $this->request->getPost('self_paced_data');

        $config = [
            'jp'                     => max(1, min(120, (int) ($this->request->getPost('jp') ?: ($existingCfg['jp'] ?? 4)))),
            'meeting_platform'       => (string) ($this->request->getPost('meeting_platform') ?? ($existingCfg['meeting_platform'] ?? 'auto')),
            'meeting_platform_label' => (string) ($this->request->getPost('meeting_platform_label') ?? ($existingCfg['meeting_platform_label'] ?? '')),
            'pre_test'               => $decodeQuizField($preRaw !== null ? (string) $preRaw : null, $existingCfg['pre_test'] ?? []),
            'post_test'              => $decodeQuizField($postRaw !== null ? (string) $postRaw : null, $existingCfg['post_test'] ?? []),
            'self_paced'             => $decodeQuizField($spRaw !== null ? (string) $spRaw : null, $existingCfg['self_paced'] ?? []),
        ];

        $this->assessment->saveAssessmentConfig($id, $config, $actorId);
        $this->audit->log($actorId, 'event.assessment.save', 'file_assets', 'event', $id, ['jp' => $config['jp']]);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=assessment')->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Konfigurasi Evaluasi & JP Disimpan',
            'message' => 'Pengaturan JP, Pre-Test, Post-Test, dan Pembelajaran Mandiri (Self-Paced) berhasil disimpan.',
            'badge'   => $config['jp'] . ' JP',
        ]);
    }

    public function generateAttendanceCode(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $code    = $this->comm->generateAttendanceCode($id, $actorId);
        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=presensi')->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Kode Presensi Dibuat',
            'message' => "Kode presensi baru untuk event ini adalah: {$code}.",
            'badge'   => $code,
        ]);
    }

    public function openAttendance(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $code    = $this->comm->openAttendance($id, $actorId);
        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=presensi')->with('success', "Presensi event DIBUKA. Kode aktif: {$code}");
    }

    public function closeAttendance(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $this->comm->closeAttendance($id, $actorId);
        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=presensi')->with('success', 'Presensi event berhasil DITUTUP.');
    }

    public function sendAttendanceReminder(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }

        $targets = $this->db->table('event_registrations er')
            ->select('er.user_id')
            ->join('attendances a', 'a.event_registration_id = er.id', 'left')
            ->where('er.event_id', $id)
            ->whereIn('er.status', EventRegistrationStatus::ACCESS_RAW)
            ->groupStart()
                ->where('a.id IS NULL', null, false)
                ->orWhere('a.status !=', 'present')
            ->groupEnd()
            ->groupBy('er.user_id')
            ->get()->getResultArray();

        if ($targets === []) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=presensi')
                ->with('info', 'Seluruh peserta terdaftar pada event ini sudah tercatat Hadir.');
        }

        $notif = new \App\Services\NotificationService($this->db);
        $code  = trim((string) ($event['attendance_code'] ?? ''));
        $url   = site_url('workspace/peserta/event-saya/' . ($event['slug'] ?: $id) . '#presensi');
        $sent  = 0;

        foreach ($targets as $t) {
            $uid = (int) ($t['user_id'] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            try {
                $notif->send(
                    $uid,
                    'event_attendance_reminder',
                    'Pengingat Presensi Event: ' . (string) ($event['title'] ?? 'Event PBJ'),
                    'Sesi presensi kegiatan "' . (string) ($event['title'] ?? '') . '" sedang dibuka. Silakan isi presensi Anda' . ($code !== '' ? " (Kode: {$code})" : '') . '.',
                    ['event_id' => $id, 'url' => $url]
                );
                $sent++;
            } catch (\Throwable) {
            }
        }

        $this->audit->log($actorId, 'event.attendance.remind', 'events', 'event', $id, ['sent' => $sent]);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=presensi')->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Pengingat Presensi Terkirim',
            'message' => "Notifikasi pengingat check-in telah dikirim ke <strong>{$sent}</strong> peserta yang belum melakukan presensi.",
            'badge'   => "{$sent} Peserta",
        ]);
    }

    public function searchAvailableUsers(int $id)
    {
        $this->assertAdminOnly();
        $event = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'users' => [], 'message' => 'Event tidak ditemukan.']);
        }
        $q = trim((string) $this->request->getGet('q'));

        $registeredRows = $this->db->table('event_registrations')
            ->select('user_id')
            ->where('event_id', $id)
            ->where('status !=', 'cancelled')
            ->get()->getResultArray();
        $excludeIds = array_values(array_filter(array_map(static fn($r): int => (int) ($r['user_id'] ?? 0), $registeredRows)));

        $builder = $this->db->table('users')
            ->select('id, name, username, email')
            ->where('deleted_at IS NULL')
            ->orderBy('name', 'ASC')
            ->limit(40);

        if ($excludeIds !== []) {
            $builder->whereNotIn('id', $excludeIds);
        }
        if ($q !== '') {
            $builder->groupStart()
                ->like('name', $q)
                ->orLike('email', $q)
                ->orLike('username', $q)
                ->groupEnd();
        }

        return $this->response->setJSON([
            'success' => true,
            'users'   => $builder->get()->getResultArray(),
        ]);
    }

    public function searchMeetingInviteUsers()
    {
        $this->assertAdminOnly();
        $q = trim((string) $this->request->getGet('q'));

        $builder = $this->db->table('users u')
            ->select('u.id, u.name, u.username, u.email, ap.employee_identifier AS nip, ap.position_name, ou.name AS opd_name')
            ->join('asn_profiles ap', 'ap.user_id = u.id', 'left')
            ->join('organization_units ou', 'ou.id = ap.organization_unit_id', 'left')
            ->where('u.deleted_at IS NULL')
            ->where('u.account_status', 'active')
            ->orderBy('u.name', 'ASC')
            ->limit(60);

        if ($q !== '') {
            $builder->groupStart()
                ->like('u.name', $q)
                ->orLike('u.email', $q)
                ->orLike('u.username', $q)
                ->orLike('ap.employee_identifier', $q)
                ->orLike('ou.name', $q)
                ->groupEnd();
        }

        return $this->response->setJSON([
            'success' => true,
            'users'   => $builder->get()->getResultArray(),
        ]);
    }

    public function saveAttendanceSchedule(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }

        $parseDt = static function (?string $raw): ?string {
            $raw = trim((string) $raw);
            if ($raw === '') {
                return null;
            }
            $ts = strtotime(str_replace('T', ' ', $raw));
            return $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
        };

        $openAt     = $parseDt((string) $this->request->getPost('attendance_open_at'));
        $closeAt    = $parseDt((string) $this->request->getPost('attendance_close_at'));
        $customCode = strtoupper(trim((string) $this->request->getPost('custom_attendance_code')));

        if ($openAt !== null && $closeAt !== null && strtotime($closeAt) < strtotime($openAt)) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=presensi')
                ->with('error', 'Waktu tutup presensi tidak boleh lebih awal dari waktu buka presensi.');
        }

        $now     = date('Y-m-d H:i:s');
        $payload = [
            'attendance_open_at'  => $openAt,
            'attendance_close_at' => $closeAt,
            'updated_at'          => $now,
        ];

        if ($customCode !== '') {
            if (! preg_match('/^[A-Z0-9\-]{4,32}$/', $customCode)) {
                return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=presensi')
                    ->with('error', 'Kode presensi custom harus 4–32 karakter (huruf kapital, angka, atau tanda hubung -).');
            }
            $codeHash  = hash('sha256', $customCode);
            $duplicate = $this->db->table('events')
                ->select('id')
                ->where('id !=', $id)
                ->where('deleted_at IS NULL')
                ->groupStart()
                ->where('attendance_code', $customCode)
                ->orWhere('attendance_code_hash', $codeHash)
                ->groupEnd()
                ->get()->getRowArray();
            if ($duplicate) {
                return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=presensi')
                    ->with('error', "Kode presensi '{$customCode}' sudah digunakan pada event lain. Gunakan kode yang unik.");
            }
            $payload['attendance_code']      = $customCode;
            $payload['attendance_code_hash'] = $codeHash;
        } elseif ($openAt !== null && empty($event['attendance_code'])) {
            $gen                             = $this->comm->formatNewAttendanceCode();
            $payload['attendance_code']      = $gen;
            $payload['attendance_code_hash'] = hash('sha256', $gen);
        }

        $this->db->table('events')->where('id', $id)->update($payload);
        $this->audit->log($actorId, 'event.attendance_schedule.save', 'events', 'event', $id, [
            'open_at'     => $openAt,
            'close_at'    => $closeAt,
            'custom_code' => $customCode !== '' ? $customCode : null,
        ]);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=presensi')->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Jadwal Presensi Disimpan',
            'message' => 'Jendela jadwal presensi' . ($customCode !== '' ? " dan kode custom {$customCode}" : '') . ' berhasil diperbarui.',
            'badge'   => $payload['attendance_code'] ?? ($event['attendance_code'] ?: 'Terjadwal'),
        ]);
    }

    public function updateRegistrationStatus(int $id, int $regId)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        $regRow  = $this->db->table('event_registrations')->select('id')->where(['id' => $regId, 'event_id' => $id])->get()->getRowArray();
        if (! $regRow) {
            return redirect()->back()->with('error', 'Data registrasi peserta tidak cocok dengan event ini.');
        }

        $redirTab = ($event && MeetingService::isMeeting($event)) ? 'daftar_hadir' : 'peserta';
        $status   = trim((string) $this->request->getPost('status'));
        $reason   = trim((string) $this->request->getPost('reason'));

        try {
            $ok = $this->comm->updateRegistrationStatus($regId, $status, $actorId, $reason ?: null);
            if (! $ok) {
                return redirect()->back()->with('error', 'Data registrasi peserta tidak ditemukan atau gagal diperbarui.');
            }
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)->with('success', 'Status registrasi peserta diperbarui.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function recordAttendance(int $id, int $regId)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        $regRow  = $this->db->table('event_registrations')->select('id')->where(['id' => $regId, 'event_id' => $id])->get()->getRowArray();
        if (! $regRow) {
            return redirect()->back()->with('error', 'Data registrasi peserta tidak cocok dengan event ini.');
        }

        $redirTab = ($event && MeetingService::isMeeting($event)) ? 'daftar_hadir' : 'peserta';
        $status   = trim((string) ($this->request->getPost('attendance_status') ?: 'present'));
        $notes    = trim((string) $this->request->getPost('notes'));

        try {
            $this->comm->recordAttendance($regId, $status, $actorId, $notes ?: null);
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)->with('success', 'Kehadiran peserta tercatat.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal mencatat kehadiran: ' . $e->getMessage());
        }
    }

    public function bulkApproveWaitlist(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }
        $redirTab = MeetingService::isMeeting($event) ? 'daftar_hadir' : 'peserta';
        if (in_array(strtolower((string) ($event['status'] ?? '')), ['cancelled', 'archived'], true)) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
                ->with('error', 'Tidak dapat menyetujui waitlist karena event berstatus dibatalkan atau diarsipkan.');
        }

        $pending = $this->db->table('event_registrations')
            ->where('event_id', $id)
            ->whereIn('status', EventRegistrationStatus::PENDING_RAW)
            ->get()->getResultArray();

        if ($pending === []) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
                ->with('info', 'Tidak ada antrean waitlist yang menunggu persetujuan.');
        }

        $now         = date('Y-m-d H:i:s');
        $count       = 0;
        $notifUserIds = [];

        $this->db->transStart();
        $this->db->query('SELECT id FROM events WHERE id = ? FOR UPDATE', [$id]);
        foreach ($pending as $row) {
            $rid = (int) $row['id'];
            $this->db->table('event_registrations')->where('id', $rid)->update([
                'status'        => 'registered',
                'promoted_at'   => $now,
                'status_reason' => 'bulk_approved_admin',
                'updated_at'    => $now,
            ]);
            if ((int) ($row['user_id'] ?? 0) > 0) {
                $notifUserIds[] = (int) $row['user_id'];
            }
            $count++;
        }
        $this->db->transComplete();

        if ($this->db->transStatus() !== false && $notifUserIds !== []) {
            $notif       = new \App\Services\NotificationService($this->db);
            $evTargetRef = ! empty($event['slug']) ? (string) $event['slug'] : (string) $id;
            foreach ($notifUserIds as $uid) {
                try {
                    $notif->send(
                        $uid,
                        'event_registration_approved',
                        'Pendaftaran Event Disetujui',
                        'Selamat! Pendaftaran Anda pada "' . ($event['title'] ?? '') . '" telah disetujui panitia.',
                        ['event_id' => $id, 'url' => route_to('workspace.participant.event.detail', $evTargetRef)]
                    );
                } catch (\Throwable) {
                }
            }
        }

        try {
            $this->comm->reconcileEventCapacityAndWaitlist($id);
        } catch (\Throwable) {
        }

        $this->audit->log($actorId, 'event_registration.bulk_approve', 'event_registrations', 'event', $id, ['approved_count' => $count]);

        $capLimit = (int) ($event['capacity'] ?? 0);
        $curRegTotal = (int) $this->db->table('event_registrations')
            ->where('event_id', $id)
            ->whereIn('status', EventRegistrationStatus::ACCESS_RAW)
            ->countAllResults();
        $extraNote = ($capLimit > 0 && $curRegTotal > $capLimit)
            ? " (Catatan: total peserta disetujui saat ini {$curRegTotal} melebihi kapasitas awal {$capLimit})."
            : '';

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Waitlist Disetujui',
            'message' => "Berhasil menyetujui {$count} peserta dari antrean waitlist.{$extraNote}",
            'badge'   => "{$count} Peserta",
        ]);
    }

    public function addParticipant(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }
        if (in_array(strtolower((string) ($event['status'] ?? '')), ['cancelled', 'archived'], true)) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=peserta')
                ->with('error', 'Tidak dapat menambahkan peserta karena event berstatus dibatalkan atau diarsipkan.');
        }

        $isMeeting = MeetingService::isMeeting($event);
        $redirTab  = $isMeeting ? 'daftar_hadir' : 'peserta';
        $entryMode = strtolower(trim((string) ($this->request->getPost('entry_mode') ?: 'user')));
        if ($entryMode === 'guest') {
            try {
                $this->meeting->addManualGuestParticipant($id, $this->request->getPost(), $actorId);
                $this->comm->reconcileEventCapacityAndWaitlist($id);
                $guestName = trim((string) $this->request->getPost('guest_name'));
                return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
                    ->with('success', 'Peserta manual "' . $guestName . '" berhasil dicatat ke daftar hadir.');
            } catch (\Throwable $e) {
                return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
                    ->withInput()
                    ->with('error', $e->getMessage());
            }
        }

        $targetUserId = (int) $this->request->getPost('user_id');
        $markPresent  = $this->request->getPost('mark_present') === '1';
        if ($targetUserId <= 0) {
            return redirect()->back()->withInput()->with('error', 'Pilih pengguna yang akan didaftarkan atau gunakan mode Peserta Manual (Non-Akun).');
        }

        $user = $this->db->table('users')->where('id', $targetUserId)->where('deleted_at IS NULL')->get()->getRowArray();
        if (! $user) {
            return redirect()->back()->with('error', 'Akun pengguna tidak ditemukan.');
        }

        $now       = date('Y-m-d H:i:s');
        $invStatus = 'general';
        if ($isMeeting) {
            $mMatch    = $this->meeting->matchUserInvitation($id, $targetUserId);
            $invStatus = (string) ($mMatch['invitation_status'] ?? 'general');
        }
        $existing = $this->db->table('event_registrations')->where(['event_id' => $id, 'user_id' => $targetUserId])->get()->getRowArray();
        if ($existing && in_array(strtolower((string) ($existing['status'] ?? '')), EventRegistrationStatus::ACCESS_RAW, true)) {
            if ($markPresent) {
                try {
                    $this->comm->recordAttendance((int) $existing['id'], 'present', $actorId, 'Ditandai hadir manual oleh Admin');
                    $this->audit->log($actorId, 'event_registration.quick_present', 'attendances', 'event_registration', (int) $existing['id'], ['event_id' => $id, 'user_id' => $targetUserId]);
                    return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
                        ->with('success', 'Kehadiran "' . ($user['name'] ?? '') . '" berhasil ditandai Hadir.');
                } catch (\Throwable) {
                }
            }
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
                ->with('info', 'Pengguna "' . ($user['name'] ?? '') . '" sudah terdaftar pada kegiatan ini.');
        }

        $this->db->transStart();
        $this->db->query('SELECT id FROM events WHERE id = ? FOR UPDATE', [$id]);
        $existing = $this->db->table('event_registrations')
            ->where(['event_id' => $id, 'user_id' => $targetUserId])
            ->get()->getRowArray();
        if ($existing) {
            $regId = (int) $existing['id'];
            $this->db->table('event_registrations')->where('id', $regId)->update([
                'status'            => 'registered',
                'invitation_status' => $invStatus,
                'access_method'     => 'admin',
                'registered_at'     => $now,
                'cancelled_at'      => null,
                'status_reason'     => 'manual_admin_add',
                'updated_at'        => $now,
            ]);
        } else {
            $this->db->table('event_registrations')->insert([
                'event_id'          => $id,
                'user_id'           => $targetUserId,
                'status'            => 'registered',
                'invitation_status' => $invStatus,
                'access_method'     => 'admin',
                'registered_at'     => $now,
                'status_reason'     => 'manual_admin_add',
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
            $regId = (int) $this->db->insertID();
        }
        $this->db->transComplete();

        if ($markPresent && $regId > 0) {
            try {
                $this->comm->recordAttendance($regId, 'present', $actorId, 'Pendaftaran manual & presensi oleh Admin');
            } catch (\Throwable) {
            }
        }
        $this->comm->reconcileEventCapacityAndWaitlist($id);
        $this->audit->log($actorId, 'event_registration.manual_add', 'event_registrations', 'event_registration', $regId, ['event_id' => $id, 'user_id' => $targetUserId, 'mark_present' => $markPresent]);

        $redirTab = $isMeeting ? 'daftar_hadir' : 'peserta';
        $capNote  = '';
        if (! $isMeeting && (int) ($event['capacity'] ?? 0) > 0) {
            $curRegTotal = (int) $this->db->table('event_registrations')
                ->where('event_id', $id)
                ->whereIn('status', EventRegistrationStatus::ACCESS_RAW)
                ->countAllResults();
            if ($curRegTotal > (int) $event['capacity']) {
                $capNote = ' (Catatan: total peserta aktif saat ini ' . $curRegTotal . ' melebihi kapasitas awal ' . (int) $event['capacity'] . ').';
            }
        }
        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
            ->with('success', 'Peserta "' . ($user['name'] ?? '') . '" berhasil didaftarkan.' . $capNote);
    }

    public function updateParticipantManual(int $id, int $regId)
    {
        $actorId  = $this->assertAdminOnly();
        $event    = $this->events->detail($id);
        $redirTab = ($event && MeetingService::isMeeting($event)) ? 'daftar_hadir' : 'peserta';
        try {
            $this->meeting->updateManualGuestParticipant($id, $regId, $this->request->getPost(), $actorId);
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
                ->with('success', 'Data peserta manual non-akun berhasil diperbarui.');
        } catch (\Throwable $e) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
                ->with('error', $e->getMessage());
        }
    }

    public function deleteParticipant(int $id, int $regId)
    {
        $actorId  = $this->assertAdminOnly();
        $event    = $this->events->detail($id);
        $redirTab = ($event && MeetingService::isMeeting($event)) ? 'daftar_hadir' : 'peserta';
        try {
            $this->meeting->removeParticipantRegistration($id, $regId, $actorId);
            $this->comm->reconcileEventCapacityAndWaitlist($id);
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
                ->with('success', 'Entri peserta berhasil dihapus dari daftar.');
        } catch (\Throwable $e) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
                ->with('error', $e->getMessage());
        }
    }

    public function bulkRecordAttendance(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $event   = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }

        $redirTab = MeetingService::isMeeting($event) ? 'daftar_hadir' : 'peserta';
        $regIds   = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('registration_ids')))));
        $status   = trim((string) ($this->request->getPost('bulk_attendance_status') ?: 'present'));
        if (! in_array($status, ['present', 'excused', 'absent'], true)) {
            $status = 'present';
        }
        if ($regIds === []) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
                ->with('error', 'Centang minimal satu peserta terlebih dahulu.');
        }

        $validRegs = $this->db->table('event_registrations')
            ->select('id')
            ->where('event_id', $id)
            ->whereIn('id', $regIds)
            ->get()->getResultArray();

        $processed = 0;
        foreach ($validRegs as $vr) {
            try {
                if ($this->comm->recordAttendance((int) $vr['id'], $status, $actorId, 'Pencatatan presensi massal oleh Admin')) {
                    $processed++;
                }
            } catch (\Throwable) {
            }
        }

        $this->audit->log($actorId, 'attendance.bulk_record', 'events', 'event', $id, ['status' => $status, 'count' => $processed]);
        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=' . $redirTab)
            ->with('success', "Status presensi berhasil diperbarui untuk {$processed} peserta.");
    }

    public function printRoster(int $id)
    {
        $this->assertAdminOnly();
        $event = $this->db->table('events')->where('id', $id)->where('deleted_at IS NULL')->get()->getRowArray();
        if (! $event) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
        }

        $event['location_or_link'] = trim((string) ($event['location'] ?? '')) !== ''
            ? (string) $event['location']
            : (trim((string) ($event['meeting_url'] ?? '')) !== '' ? (string) $event['meeting_url'] : 'Portal Belajar PBJ Lampung');

        $isMtgRoster      = MeetingService::isMeeting($event);
        $includeUnarrived = $isMtgRoster && $this->request->getGet('include_unarrived') === '1';
        $minutesRoster    = $isMtgRoster ? $this->meeting->getMinutes($id, $event) : [];

        if ($isMtgRoster) {
            $participants = $this->meeting->listOrderedParticipants($id);
            foreach ($participants as &$p) {
                $p['user_name']   = trim((string) ($p['user_full_name'] ?? '')) !== '' ? $p['user_full_name'] : ($p['guest_name'] ?: ($p['username'] ?: 'Peserta'));
                $p['user_email']  = trim((string) ($p['email'] ?? '')) !== '' ? $p['email'] : '-';
                $p['phone']       = trim((string) ($p['phone'] ?? ($p['guest_phone'] ?? '')));
                $p['institution'] = $p['resolved_instansi'] ?: '-';
                $p['position']    = $p['resolved_jabatan'] ?: '-';
                $p['nip']         = $p['nip'] ?: ($p['username'] ?: '-');
                $p['recorded_at'] = $p['attendance_recorded_at'] ?? null;
            }
            unset($p);

            if ($includeUnarrived) {
                $mlRoster = $this->meeting->getLiveMeetingSummary($id);
                foreach (($mlRoster['not_arrived_users'] ?? []) as $nu) {
                    $isMan = ($nu['source'] ?? 'user') === 'manual';
                    $participants[] = [
                        'user_id'                => (int) ($nu['user_id'] ?? 0),
                        'user_name'              => (string) ($nu['name'] ?? 'Tamu Undangan'),
                        'user_email'             => '-',
                        'phone'                  => (string) ($nu['contact'] ?? ''),
                        'nip'                    => (string) ($nu['nip'] ?? '-'),
                        'institution'            => (string) ($nu['institution'] ?? '-'),
                        'position'               => (string) ($nu['role_label'] ?? ($nu['position'] ?? '-')),
                        'invitation_status'      => $isMan ? 'invited_manual' : 'invited_user',
                        'attendance_status'      => null,
                        'attendance_recorded_at' => null,
                        'participation_reason'   => '',
                    ];
                }
            }
        } else {
            $participants = $this->db->table('event_registrations er')
                ->select('er.id, er.user_id, er.guest_name, er.guest_identifier, er.guest_email, er.guest_phone, er.attendance_institution, er.attendance_position, er.registered_at, er.status,
                          u.name AS user_name, u.email AS user_email, u.phone AS user_phone, u.username,
                          a.status AS attendance_status, a.recorded_at, a.recorded_at AS attendance_recorded_at,
                          asn.institution_name AS asn_instansi, asn.position_name AS asn_jabatan, asn.employee_identifier AS asn_nip, ou.name AS asn_opd,
                          prov.business_name AS prov_instansi, prov.registrant_position AS prov_jabatan,
                          acad.institution_name AS acad_instansi, acad.role_name AS acad_jabatan,
                          pub.organization_name AS pub_instansi, pub.occupation_status AS pub_jabatan')
                ->join('users u', 'u.id = er.user_id', 'left')
                ->join('attendances a', 'a.event_registration_id = er.id', 'left')
                ->join('asn_profiles asn', 'asn.user_id = u.id', 'left')
                ->join('organization_units ou', 'ou.id = asn.organization_unit_id', 'left')
                ->join('provider_profiles prov', 'prov.user_id = u.id', 'left')
                ->join('academic_profiles acad', 'acad.user_id = u.id', 'left')
                ->join('public_profiles pub', 'pub.user_id = u.id', 'left')
                ->where('er.event_id', $id)
                ->whereNotIn('er.status', ['cancelled', 'rejected'])
                ->orderBy('COALESCE(u.name, er.guest_name, u.username, "") ASC', '', false)
                ->get()->getResultArray();

            foreach ($participants as &$p) {
                $p['user_name']   = trim((string) ($p['user_name'] ?? '')) ?: (trim((string) ($p['guest_name'] ?? '')) ?: ($p['username'] ?: 'Peserta'));
                $p['user_email']  = trim((string) ($p['user_email'] ?? '')) ?: (trim((string) ($p['guest_email'] ?? '')) ?: '-');
                $p['phone']       = trim((string) ($p['user_phone'] ?? '')) ?: trim((string) ($p['guest_phone'] ?? ''));
                $p['institution'] = $p['attendance_institution'] ?: ($p['asn_opd'] ?: ($p['asn_instansi'] ?: ($p['prov_instansi'] ?: ($p['acad_instansi'] ?: ($p['pub_instansi'] ?: '-')))));
                $p['position']    = $p['attendance_position'] ?: ($p['asn_jabatan'] ?: ($p['prov_jabatan'] ?: ($p['acad_jabatan'] ?: ($p['pub_jabatan'] ?: '-'))));
                $p['nip']         = $p['asn_nip'] ?: ($p['guest_identifier'] ?: ($p['username'] ?: '-'));
            }
            unset($p);
        }

        $presentCount    = count(array_filter($participants, static fn($p): bool => ($p['attendance_status'] ?? '') === 'present'));
        $totalRegistered = count($participants);

        return view('main/workspace/pages/admin/event/roster_daftar_hadir', [
            'event'            => $event,
            'participants'     => $participants,
            'minutes'          => $minutesRoster,
            'includeUnarrived' => $includeUnarrived,
            'stats'            => [
                'total'           => $totalRegistered,
                'present'         => $presentCount,
                'attendance_rate' => $totalRegistered > 0 ? round(($presentCount / $totalRegistered) * 100, 1) : 0.0,
                'quota'           => (int) ($event['capacity'] ?? 0),
            ],
            'operatorName'     => (string) (session()->get('name') ?: session()->get('username') ?: 'Administrator PBJ'),
            'backUrl'          => route_to('workspace.admin.events.detail', $id) . '?tab=' . ($isMtgRoster ? 'daftar_hadir' : 'peserta'),
            'backLabel'        => $isMtgRoster ? 'Kembali ke Daftar Hadir Rapat' : 'Kembali ke Studio Peserta',
        ]);
    }

    public function exportParticipantsCsv(int $id)
    {
        $this->assertAdminOnly();
        $event = $this->db->table('events')->where('id', $id)->where('deleted_at IS NULL')->get()->getRowArray();
        if (! $event) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
        }

        $isMeetingExport = MeetingService::isMeeting($event);
        $regBuilder      = $this->db->table('event_registrations er')
            ->select('er.id, er.user_id, er.guest_name, er.guest_identifier, er.guest_email, er.guest_phone, er.registered_at, er.status, er.promoted_at,
                      er.invitation_status, er.attendance_institution, er.attendance_position, er.participation_reason, er.manual_order,
                      u.name AS user_name, u.email AS user_email, u.phone AS user_phone, u.username,
                      a.status AS attendance_status, a.recorded_at AS checked_in_at,
                      cert.certificate_number,
                      asn.institution_name AS asn_instansi, asn.position_name AS asn_jabatan, asn.employee_identifier AS asn_nip, ou.name AS asn_opd,
                      prov.business_name AS prov_instansi, prov.registrant_position AS prov_jabatan,
                      acad.institution_name AS acad_instansi, acad.role_name AS acad_jabatan,
                      pub.organization_name AS pub_instansi, pub.occupation_status AS pub_jabatan')
            ->join('users u', 'u.id = er.user_id', 'left')
            ->join('attendances a', 'a.event_registration_id = er.id', 'left')
            ->join('certificates cert', 'cert.source_type = "event_registration" AND cert.source_id = er.id AND cert.status = "issued"', 'left')
            ->join('asn_profiles asn', 'asn.user_id = u.id', 'left')
            ->join('organization_units ou', 'ou.id = asn.organization_unit_id', 'left')
            ->join('provider_profiles prov', 'prov.user_id = u.id', 'left')
            ->join('academic_profiles acad', 'acad.user_id = u.id', 'left')
            ->join('public_profiles pub', 'pub.user_id = u.id', 'left')
            ->where('er.event_id', $id);
        if ($isMeetingExport) {
            $regBuilder->where('er.status !=', 'cancelled')
                ->orderBy('(er.manual_order IS NULL) ASC, er.manual_order ASC, COALESCE(a.recorded_at, er.registered_at, er.created_at) ASC, er.id ASC', '', false);
        } else {
            $regBuilder->orderBy('er.registered_at', 'DESC');
        }
        $rows = $regBuilder->get()->getResultArray();

        $submissions = $isMeetingExport ? [] : $this->assessment->getParticipantSubmissionsSummary($id);
        $subByUser   = [];
        foreach ($submissions as $s) {
            $subByUser[(int) ($s['user_id'] ?? 0)] = $s;
        }

        $safeCsvCell = static function ($val): string {
            $str = (string) $val;
            if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
                return "'" . $str;
            }
            return $str;
        };

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        if ($isMeetingExport) {
            fputcsv($fh, ['No', 'Tipe Peserta', 'Nama Peserta', 'NIP / Identitas', 'Email', 'No. HP / WA', 'Instansi / OPD', 'Jabatan / Peran', 'Status Undangan', 'Keterangan Non-Undangan', 'Kehadiran', 'Waktu Check-In']);
        } else {
            fputcsv($fh, ['No', 'Tipe Peserta', 'Nama Peserta', 'NIP / Identitas', 'Email', 'No. HP / WA', 'Username', 'Instansi', 'Status Registrasi', 'Kehadiran', 'Waktu Check-In', 'Pre-Test', 'Post-Test', 'Nomor Sertifikat', 'Waktu Daftar']);
        }

        foreach ($rows as $i => $r) {
            $canonical = EventRegistrationStatus::fromRow($r);
            $rUid      = (int) ($r['user_id'] ?? 0);
            $tipePes   = $rUid > 0 ? 'Akun Begawi' : 'Manual (Non-Akun)';
            $inst      = $r['attendance_institution'] ?: ($r['asn_opd'] ?: ($r['asn_instansi'] ?: ($r['prov_instansi'] ?: ($r['acad_instansi'] ?: ($r['pub_instansi'] ?: '-')))));
            $attLabel  = match (strtolower((string) ($r['attendance_status'] ?? ''))) {
                'present' => 'Hadir',
                'excused' => 'Izin',
                'absent'  => 'Tidak Hadir',
                default   => 'Belum',
            };
            $dispName  = trim((string) ($r['user_name'] ?? '')) ?: (trim((string) ($r['guest_name'] ?? '')) ?: ($r['username'] ?: 'Peserta'));
            $dispNip   = trim((string) ($r['asn_nip'] ?? '')) ?: (trim((string) ($r['guest_identifier'] ?? '')) ?: '-');
            $dispEmail = trim((string) ($r['user_email'] ?? '')) ?: (trim((string) ($r['guest_email'] ?? '')) ?: '-');
            $dispPhone = trim((string) ($r['user_phone'] ?? '')) ?: (trim((string) ($r['guest_phone'] ?? '')) ?: '-');
            $jab       = trim((string) ($r['attendance_position'] ?: ($r['asn_jabatan'] ?: ($r['prov_jabatan'] ?: ($r['acad_jabatan'] ?: ($r['pub_jabatan'] ?: '-')))))) ?: '-';
            if ($isMeetingExport) {
                $invStatLabel = match ((string) ($r['invitation_status'] ?? 'general')) {
                    'invited_user'   => 'Undangan Individu',
                    'invited_opd'    => 'Undangan OPD',
                    'invited_manual' => 'Undangan Manual (Non-Akun)',
                    'uninvited'      => 'Non-Undangan',
                    default          => $rUid <= 0 ? 'Peserta Manual (Non-Akun)' : 'Umum',
                };
                fputcsv($fh, [
                    $i + 1,
                    $safeCsvCell($tipePes),
                    $safeCsvCell($dispName),
                    $safeCsvCell($dispNip),
                    $safeCsvCell($dispEmail),
                    $safeCsvCell($dispPhone),
                    $safeCsvCell($inst),
                    $safeCsvCell($jab),
                    $safeCsvCell($invStatLabel),
                    $safeCsvCell($r['participation_reason'] ?? '-'),
                    $attLabel,
                    ! empty($r['checked_in_at']) ? date('Y-m-d H:i', strtotime((string) $r['checked_in_at'])) : '-',
                ]);
            } else {
                $sub  = $rUid > 0 ? ($subByUser[$rUid] ?? null) : null;
                $pre  = ($sub && $sub['pre_score'] !== null) ? (string) ((int) $sub['pre_score']) : '-';
                $post = ($sub && $sub['post_score'] !== null) ? (string) ((int) $sub['post_score']) : '-';
                fputcsv($fh, [
                    $i + 1,
                    $safeCsvCell($tipePes),
                    $safeCsvCell($dispName),
                    $safeCsvCell($dispNip),
                    $safeCsvCell($dispEmail),
                    $safeCsvCell($dispPhone),
                    $safeCsvCell($rUid > 0 ? ($r['username'] ?? '-') : '-'),
                    $safeCsvCell($inst),
                    EventRegistrationStatus::shortLabel($canonical),
                    $attLabel,
                    ! empty($r['checked_in_at']) ? date('Y-m-d H:i', strtotime((string) $r['checked_in_at'])) : '-',
                    $pre,
                    $post,
                    $safeCsvCell($r['certificate_number'] ?? '-'),
                    ! empty($r['registered_at']) ? date('Y-m-d H:i', strtotime((string) $r['registered_at'])) : '-',
                ]);
            }
        }

        rewind($fh);
        $csvContent = (string) stream_get_contents($fh);
        fclose($fh);

        $slug = preg_replace('/[^a-z0-9\-]+/i', '-', (string) ($event['slug'] ?: 'event-' . $id));
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="peserta-' . trim((string) $slug, '-') . '.csv"')
            ->setBody($csvContent);
    }

    // =========================================================================
    // 4. ENDPOINT STUDIO RAPAT KEDINASAN TERINTEGRASI
    // =========================================================================

    public function regenerateMeetingCredentials(int $id)
    {
        $actorId    = $this->assertAdminOnly();
        $customCode = trim((string) ($this->request->getPost('custom_code') ?? ''));
        try {
            $creds = $this->meeting->regenerateMeetingCredentials($id, $customCode !== '' ? $customCode : null, $actorId);
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=daftar_hadir')
                ->with('success', 'Kode Rapat (' . $creds['meeting_code'] . ') dan QR Code Rapat berhasil diperbarui.');
        } catch (\InvalidArgumentException $e) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=daftar_hadir')
                ->with('error', $e->getMessage());
        }
    }

    public function saveMeetingInvitations(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $userIds = (array) ($this->request->getPost('invite_user_ids') ?: []);
        $opdIds  = (array) ($this->request->getPost('invite_opd_ids') ?: []);
        $roles   = (array) ($this->request->getPost('invite_role_labels') ?: []);

        $res = $this->meeting->syncInvitations($id, $userIds, $opdIds, $roles, $actorId);

        $extraMsg = '';
        if ($this->request->getPost('notify_invitees') === '1') {
            $sentCnt  = $this->dispatchMeetingInvitationNotifications($id);
            $extraMsg = " Notifikasi undangan dikirim ke {$sentCnt} akun penerima.";
        }

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=undangan')
            ->with('success', "Daftar undangan disimpan ({$res['user_count']} peserta individu, {$res['opd_count']} OPD, {$res['manual_count']} undangan manual)." . $extraMsg);
    }

    public function addManualInvitation(int $id)
    {
        $actorId = $this->assertAdminOnly();
        try {
            $this->meeting->addManualInvitation($id, $this->request->getPost(), $actorId);
            $name = trim((string) $this->request->getPost('manual_name'));
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=undangan')
                ->with('success', 'Undangan manual "' . $name . '" berhasil ditambahkan ke daftar undangan rapat.');
        } catch (\Throwable $e) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=undangan')
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function updateManualInvitation(int $id, int $invId)
    {
        $actorId = $this->assertAdminOnly();
        try {
            $this->meeting->updateManualInvitation($id, $invId, $this->request->getPost(), $actorId);
            $name = trim((string) $this->request->getPost('manual_name'));
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=undangan')
                ->with('success', 'Entri undangan manual "' . $name . '" berhasil diperbarui.');
        } catch (\Throwable $e) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=undangan')
                ->with('error', $e->getMessage());
        }
    }

    public function sendMeetingInvitationNotifications(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $sentCnt = $this->dispatchMeetingInvitationNotifications($id);
        $this->audit->log($actorId, 'meeting.invitations.notify', 'notifications', 'event', $id, ['sent' => $sentCnt]);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=undangan')
            ->with($sentCnt > 0 ? 'success' : 'info', $sentCnt > 0
                ? "Notifikasi undangan rapat berhasil dikirim ke {$sentCnt} akun terundang (Individu & OPD)."
                : 'Belum ada akun terundang pada daftar undangan untuk dikirim notifikasi.');
    }

    private function dispatchMeetingInvitationNotifications(int $eventId): int
    {
        $event = $this->events->detail($eventId);
        if (! $event) {
            return 0;
        }
        $invitations = $this->meeting->listInvitations($eventId);
        if ($invitations === []) {
            return 0;
        }

        $targetUserIds = [];
        $opdIds        = [];
        foreach ($invitations as $inv) {
            if (($inv['target_type'] ?? '') === 'user' && ! empty($inv['user_id'])) {
                $targetUserIds[] = (int) $inv['user_id'];
            } elseif (($inv['target_type'] ?? '') === 'opd' && ! empty($inv['organization_unit_id'])) {
                $opdIds[] = (int) $inv['organization_unit_id'];
            }
        }
        if ($opdIds !== []) {
            $opdUsers = $this->db->table('asn_profiles ap')
                ->select('ap.user_id')
                ->join('users u', 'u.id = ap.user_id', 'inner')
                ->whereIn('ap.organization_unit_id', array_values(array_unique($opdIds)))
                ->where('u.deleted_at IS NULL')
                ->where('u.account_status', 'active')
                ->get()->getResultArray();
            foreach ($opdUsers as $ou) {
                $targetUserIds[] = (int) $ou['user_id'];
            }
        }
        $targetUserIds = array_values(array_unique(array_filter($targetUserIds, static fn ($v) => $v > 0)));
        if ($targetUserIds === []) {
            return 0;
        }

        $notif    = new \App\Services\NotificationService($this->db);
        $startStr = '-';
        if (! empty($event['start_at']) && ($tsStart = strtotime((string) $event['start_at'])) !== false) {
            $mSh = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
            $startStr = date('d', $tsStart) . ' ' . ($mSh[(int) date('n', $tsStart)] ?? date('M', $tsStart)) . ' ' . date('Y, H:i', $tsStart) . ' WIB';
        }
        $isClosed = ($event['meeting_access_type'] ?? 'open') === 'closed';
        $codeHint = ($isClosed && ! empty($event['meeting_code'])) ? " · Kode Rapat: {$event['meeting_code']}" : '';
        $url      = site_url('event/' . ($event['slug'] ?: $eventId));
        $sent     = 0;

        foreach ($targetUserIds as $uid) {
            try {
                $notif->send(
                    $uid,
                    'meeting_invitation',
                    'Undangan Rapat: ' . (string) ($event['title'] ?? 'Rapat Kedinasan'),
                    "Anda diundang pada agenda \"{$event['title']}\" ({$startStr}){$codeHint}.",
                    ['event_id' => $eventId, 'url' => $url]
                );
                $sent++;
            } catch (\Throwable) {
            }
        }

        return $sent;
    }

    public function copyPollToMinutes(int $id, int $pollId)
    {
        $actorId = $this->assertAdminOnly();
        $polls   = $this->meeting->listPollsWithResults($id);
        $target  = null;
        foreach ($polls as $p) {
            if ((int) ($p['id'] ?? 0) === $pollId) {
                $target = $p;
                break;
            }
        }
        if (! $target) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=polling')
                ->with('error', 'Data polling tidak ditemukan.');
        }

        $lines = ['[Hasil Polling] ' . $target['question'] . ' (Total ' . (int) ($target['total_voters'] ?? 0) . ' pemilih):'];
        foreach ($target['options'] as $opt) {
            $lines[] = '- ' . $opt['label'] . ': ' . (int) $opt['vote_count'] . ' suara (' . (float) $opt['percentage'] . '%)';
        }
        $snippet = implode("\n", $lines);

        $minutes   = $this->meeting->getMinutes($id);
        $existing  = trim((string) ($minutes['formal_decisions'] ?? ''));
        $newText   = $existing !== '' ? ($existing . "\n\n" . $snippet) : $snippet;

        $this->meeting->saveMinutes($id, ['formal_decisions' => $newText], $actorId);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=notulen')
            ->with('success', 'Hasil polling berhasil disalin ke bagian Keputusan Rapat pada Notulen.');
    }

    public function deleteMeetingInvitation(int $id, int $invitationId)
    {
        $this->assertAdminOnly();
        $this->meeting->removeInvitation($id, $invitationId);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=undangan')
            ->with('success', 'Entri undangan dihapus dari daftar.');
    }

    public function saveMeetingManualOrders(int $id)
    {
        $actorId  = $this->assertAdminOnly();
        $orderMap = (array) ($this->request->getPost('manual_orders') ?: []);
        $updated  = $this->meeting->saveManualOrders($id, $orderMap, $actorId);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=daftar_hadir')
            ->with('success', "Urutan daftar hadir untuk {$updated} peserta berhasil disimpan. Peserta tanpa nomor urut manual otomatis ditempatkan di bawahnya sesuai waktu hadir.");
    }

    public function resetMeetingManualOrders(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $this->meeting->resetManualOrders($id, $actorId);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=daftar_hadir')
            ->with('success', 'Semua urutan manual direset ke urutan otomatis berdasarkan waktu kehadiran.');
    }

    public function createMeetingPoll(int $id)
    {
        $actorId = $this->assertAdminOnly();
        try {
            $options = $this->request->getPost('options');
            if (! is_array($options)) {
                $rawText = (string) $this->request->getPost('options_text');
                $options = preg_split('/\r\n|\r|\n/', $rawText) ?: [];
            }
            $this->meeting->createPoll(
                $id,
                (string) $this->request->getPost('question'),
                $options,
                ! empty($this->request->getPost('allow_multiple')),
                ! empty($this->request->getPost('is_anonymous')),
                (string) ($this->request->getPost('status') ?: 'open'),
                (string) $this->request->getPost('description'),
                $actorId
            );
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=polling')
                ->with('success', 'Polling keputusan rapat berhasil dibuat.');
        } catch (\Throwable $e) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=polling')
                ->with('error', $e->getMessage());
        }
    }

    public function updateMeetingPollStatus(int $id, int $pollId)
    {
        $actorId = $this->assertAdminOnly();
        $status  = (string) ($this->request->getPost('status') ?: 'closed');
        $this->meeting->setPollStatus($id, $pollId, $status, $actorId);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=polling')
            ->with('success', 'Status polling berhasil diperbarui.');
    }

    public function deleteMeetingPoll(int $id, int $pollId)
    {
        $actorId = $this->assertAdminOnly();
        $this->meeting->deletePoll($id, $pollId, $actorId);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=polling')
            ->with('success', 'Polling berhasil dihapus.');
    }

    public function uploadMeetingDocumentation(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $files   = $this->request->getFiles();
        $caption = (string) $this->request->getPost('caption');
        $docCat  = (string) ($this->request->getPost('doc_category') ?: 'foto_kegiatan');

        $uploadedCount = 0;
        $skippedCount  = 0;
        $batch = $files['documentation_files'] ?? $this->request->getFileMultiple('documentation_files');
        if (! is_array($batch)) {
            $single = $this->request->getFile('documentation_file');
            $batch  = $single ? [$single] : [];
        }
        foreach ($batch as $f) {
            if (! $f || $f->getError() === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($f->isValid()) {
                $fid = $this->meeting->uploadDocumentation($id, $f, ['caption' => $caption, 'doc_category' => $docCat], $actorId);
                if ($fid !== null) {
                    $uploadedCount++;
                } else {
                    $skippedCount++;
                }
            } else {
                $skippedCount++;
            }
        }

        if ($uploadedCount === 0) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=dokumentasi')
                ->with('error', 'Pilih minimal satu berkas foto/dokumen yang valid (PNG/JPG/WEBP/PDF/MP4/MOV maks 20 MB).');
        }

        $redirect = redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=dokumentasi')
            ->with('success', "{$uploadedCount} berkas dokumentasi rapat berhasil diunggah.");
        if ($skippedCount > 0) {
            $redirect->with('warning', "{$skippedCount} berkas lainnya dilewati karena format MIME/ukuran tidak sesuai.");
        }
        return $redirect;
    }

    public function deleteMeetingDocumentation(int $id, int $fileId)
    {
        $this->assertAdminOnly();
        $this->meeting->deleteDocumentation($fileId, $id);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=dokumentasi')
            ->with('success', 'Dokumentasi berhasil dihapus.');
    }

    public function saveMeetingRecordingLink(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $url     = trim((string) $this->request->getPost('url'));
        $scheme  = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        if ($url === '' || ! filter_var($url, FILTER_VALIDATE_URL) || ! in_array($scheme, ['http', 'https'], true)) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=dokumentasi')
                ->with('error', 'URL tautan rekaman harus menggunakan protokol http:// atau https:// yang valid.');
        }
        $this->meeting->appendRecordingLink(
            $id,
            (string) $this->request->getPost('title'),
            (string) $this->request->getPost('platform'),
            $url,
            $actorId
        );

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=dokumentasi')
            ->with('success', 'Tautan rekaman rapat berhasil ditambahkan.');
    }

    public function deleteMeetingRecordingLink(int $id, int $index)
    {
        $actorId = $this->assertAdminOnly();
        $this->meeting->removeRecordingLink($id, $index, $actorId);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=dokumentasi')
            ->with('success', 'Tautan rekaman berhasil dihapus.');
    }

    public function saveMeetingMinutes(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $post    = (array) $this->request->getPost();
        $this->meeting->saveMinutes($id, $post, $actorId);

        $extraMsg = '';
        if (($post['notify_participants'] ?? '') === '1' && ($post['status'] ?? 'draft') === 'published') {
            $sentCnt  = $this->dispatchMeetingResultNotifications($id);
            $extraMsg = " Notifikasi terbitnya hasil rapat dikirim ke {$sentCnt} peserta/PIC.";
        }

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=notulen')
            ->with('success', 'Notulen, kesimpulan, berita acara, dan ringkasan laporan rapat berhasil disimpan.' . $extraMsg);
    }

    private function dispatchMeetingResultNotifications(int $eventId): int
    {
        $event = $this->events->detail($eventId);
        if (! $event) {
            return 0;
        }
        $targetUserIds = [];
        $regs = $this->db->table('event_registrations')
            ->select('user_id')
            ->where('event_id', $eventId)
            ->whereIn('status', EventRegistrationStatus::ACCESS_RAW)
            ->get()->getResultArray();
        foreach ($regs as $r) {
            $targetUserIds[] = (int) ($r['user_id'] ?? 0);
        }

        $rtlItems = $this->meeting->listActionItems($eventId);
        $opdIds   = [];
        foreach ($rtlItems as $rtl) {
            if (! empty($rtl['pic_user_id'])) {
                $targetUserIds[] = (int) $rtl['pic_user_id'];
            }
            if (! empty($rtl['pic_organization_unit_id'])) {
                $opdIds[] = (int) $rtl['pic_organization_unit_id'];
            }
        }
        if ($opdIds !== []) {
            $opdUsers = $this->db->table('asn_profiles ap')
                ->select('ap.user_id')
                ->join('users u', 'u.id = ap.user_id', 'inner')
                ->whereIn('ap.organization_unit_id', array_values(array_unique($opdIds)))
                ->where('u.deleted_at IS NULL')
                ->where('u.account_status', 'active')
                ->get()->getResultArray();
            foreach ($opdUsers as $ou) {
                $targetUserIds[] = (int) ($ou['user_id'] ?? 0);
            }
        }
        $targetUserIds = array_values(array_unique(array_filter($targetUserIds, static fn ($v) => $v > 0)));
        if ($targetUserIds === []) {
            return 0;
        }

        $notif = new \App\Services\NotificationService($this->db);
        $url   = route_to('workspace.participant.event.detail', (string) ($event['slug'] ?: $eventId)) . '?tab=hasil';
        $sent  = 0;
        foreach ($targetUserIds as $uid) {
            try {
                $notif->send(
                    $uid,
                    'meeting_minutes_published',
                    'Hasil & RTL Rapat Terbit: ' . (string) ($event['title'] ?? 'Rapat Kedinasan'),
                    'Notulen resmi dan matriks tindak lanjut (RTL) untuk rapat "' . ($event['title'] ?? '') . '" telah dipublikasikan.',
                    ['event_id' => $eventId, 'url' => $url]
                );
                $sent++;
            } catch (\Throwable) {
            }
        }

        return $sent;
    }

    public function saveMeetingActionItem(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $itemId  = (int) ($this->request->getPost('item_id') ?: 0);
        try {
            $this->meeting->saveActionItem($id, $this->request->getPost(), $itemId > 0 ? $itemId : null, $actorId);
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=notulen#rtlSection')
                ->with('success', 'Item Matriks Tindak Lanjut (RTL) berhasil disimpan.');
        } catch (\Throwable $e) {
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=notulen#rtlSection')
                ->with('error', $e->getMessage());
        }
    }

    public function updateMeetingActionStatus(int $id, int $itemId)
    {
        $actorId = $this->assertAdminOnly();
        $status  = (string) ($this->request->getPost('progress_status') ?: 'pending');
        $note    = $this->request->getPost('progress_note');
        $this->meeting->updateActionItemStatus($id, $itemId, $status, $note !== null ? (string) $note : null, $actorId);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=notulen#rtlSection')
            ->with('success', 'Progres tindak lanjut diperbarui.');
    }

    public function deleteMeetingActionItem(int $id, int $itemId)
    {
        $actorId = $this->assertAdminOnly();
        $this->meeting->deleteActionItem($id, $itemId, $actorId);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=notulen#rtlSection')
            ->with('success', 'Item RTL berhasil dihapus.');
    }

    public function exportMeetingRtlCsv(int $id)
    {
        $this->assertAdminOnly();
        $event = $this->events->detail($id);
        if (! $event) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Rapat tidak ditemukan.');
        }
        $items = $this->meeting->listActionItems($id);

        $safeCsvCell = static function ($val): string {
            $s = (string) ($val ?? '');
            if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s)) {
                return "'" . $s;
            }
            return $s;
        };

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['No', 'Rencana Tindak Lanjut', 'Uraian', 'Penanggung Jawab (PIC)', 'Target Selesai', 'Status', 'Catatan Progres']);
        foreach ($items as $i => $it) {
            $pic = trim(implode(' / ', array_filter([
                $it['pic_opd_name'] ?? '',
                $it['pic_user_name'] ?? '',
                $it['pic_custom_name'] ?? '',
            ]))) ?: '-';
            $stLbl = match ($it['progress_status'] ?? 'pending') {
                'completed'   => 'Selesai',
                'in_progress' => 'Dalam Proses',
                default       => 'Belum Mulai',
            };
            fputcsv($fh, [
                $i + 1,
                $safeCsvCell($it['title'] ?? ''),
                $safeCsvCell($it['action_description'] ?? ''),
                $safeCsvCell($pic),
                $safeCsvCell($it['due_date'] ?? '-'),
                $safeCsvCell($stLbl),
                $safeCsvCell($it['progress_note'] ?? ''),
            ]);
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        $rtlSlug = trim((string) preg_replace('/[^a-z0-9\-]+/i', '-', (string) ($event['slug'] ?: 'rapat-' . $id)), '-');
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="rtl-' . ($rtlSlug ?: 'rapat-' . $id) . '.csv"')
            ->setBody($csv);
    }

    public function exportMeetingPollsCsv(int $id)
    {
        $this->assertAdminOnly();
        $event = $this->events->detail($id);
        if (! $event) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Rapat tidak ditemukan.');
        }
        $polls = $this->meeting->listPollsWithResults($id, null, true);

        $safeCsvCell = static function ($val): string {
            $s = (string) ($val ?? '');
            if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s)) {
                return "'" . $s;
            }
            return $s;
        };

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, ['No Polling', 'Pertanyaan Polling', 'Status', 'Mode Suara', 'Total Pemilih', 'Opsi Jawaban', 'Jumlah Suara', 'Persentase (%)', 'Daftar Pemilih']);
        foreach ($polls as $pIdx => $pl) {
            $stLbl = ($pl['status'] ?? 'open') === 'open' ? 'Dibuka' : (($pl['status'] ?? '') === 'closed' ? 'Ditutup' : 'Draft');
            $modeLbl = (! empty($pl['is_anonymous']) ? 'Anonim' : 'Terbuka') . (! empty($pl['allow_multiple']) ? ' · Multi-Opsi' : '');
            $options = $pl['options'] ?? [];
            if ($options === []) {
                fputcsv($fh, [$pIdx + 1, $safeCsvCell($pl['question'] ?? ''), $stLbl, $modeLbl, (int) ($pl['total_voters'] ?? 0), '-', 0, 0, '-']);
                continue;
            }
            foreach ($options as $opt) {
                $votersStr = ! empty($pl['is_anonymous'])
                    ? '(Anonim)'
                    : (! empty($opt['voters']) ? implode('; ', (array) $opt['voters']) : '-');
                fputcsv($fh, [
                    $pIdx + 1,
                    $safeCsvCell($pl['question'] ?? ''),
                    $stLbl,
                    $modeLbl,
                    (int) ($pl['total_voters'] ?? 0),
                    $safeCsvCell($opt['label'] ?? ''),
                    (int) ($opt['vote_count'] ?? 0),
                    (float) ($opt['percentage'] ?? 0),
                    $safeCsvCell($votersStr),
                ]);
            }
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);

        $pollSlug = trim((string) preg_replace('/[^a-z0-9\-]+/i', '-', (string) ($event['slug'] ?: 'rapat-' . $id)), '-');
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="polling-' . ($pollSlug ?: 'rapat-' . $id) . '.csv"')
            ->setBody($csv);
    }

    public function printMeetingDocument(int $id, string $docType)
    {
        $this->assertAdminOnly();
        $event = $this->events->detail($id);
        if (! $event || ! empty($event['deleted_at'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kegiatan tidak ditemukan.');
        }

        $docType = strtolower(trim($docType));
        if ($docType === 'daftar_hadir') {
            return $this->printRoster($id);
        }
        if ($docType === 'laporan') {
            $docType = 'laporan_lengkap';
        }

        $validDocs = ['agenda', 'undangan', 'notulen', 'berita_acara', 'rtl', 'dokumentasi', 'laporan_lengkap'];
        if (! in_array($docType, $validDocs, true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Jenis dokumen cetak tidak dikenali.');
        }
        if (! MeetingService::isMeeting($event) && $docType !== 'agenda') {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Dokumen khusus rapat hanya tersedia untuk kategori Rapat Kedinasan.');
        }

        return view('main/workspace/pages/admin/event/print_meeting_document', [
            'docType'      => $docType,
            'event'        => $event,
            'rundownItems' => $this->rundown->getRundown($id, $event),
            'invitations'  => $this->meeting->listInvitations($id),
            'participants' => $this->meeting->listOrderedParticipants($id),
            'liveSummary'  => $this->meeting->getLiveMeetingSummary($id),
            'polls'        => $this->meeting->listPollsWithResults($id),
            'materials'    => $this->meeting->listMeetingMaterials($id),
            'docs'         => $this->meeting->listMeetingDocumentation($id),
            'minutes'      => $this->meeting->getMinutes($id, $event),
            'rtlItems'     => $this->meeting->listActionItems($id),
            'checklist'    => $this->meeting->getAdministrativeChecklist($id, $event),
            'operatorName' => (string) (session()->get('name') ?: session()->get('username') ?: 'Administrator PBJ'),
        ]);
    }
}
