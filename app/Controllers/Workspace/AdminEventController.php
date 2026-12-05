<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Models\Communication\EventModel;
use App\Services\AuditService;
use App\Services\Communication\CommunicationService;
use App\Services\Communication\EventRegistrationStatus;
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

    public function __construct()
    {
        $this->db         = db_connect();
        $this->audit      = new AuditService();
        $this->comm       = new CommunicationService();
        $this->events     = new EventModel();
        $this->assessment = new EventAssessmentService();
        $this->rundown    = new EventRundownService();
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
                redirect()->to(site_url('workspace'))->with('error', 'Akses ditolak: Modul Kelola Event PBJ hanya untuk Administrator dan Super Administrator.')
            );
        }
        return $userId;
    }

    private function baseViewData(string $title, array $breadcrumbTail = []): array
    {
        return [
            'pageTitle'       => $title . ' | Workspace Admin',
            'breadcrumbTitle' => $title,
            'breadcrumbTail'  => array_merge(
                [
                    ['label' => 'Admin', 'url' => route_to('workspace.admin.home')],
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
            ->select('e.*, fa.path AS cover_path,
                      (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.id AND er.status IN ("registered","confirmed","promoted","attended","present","completed")) AS registered_count,
                      (SELECT COUNT(*) FROM event_registrations er WHERE er.event_id = e.id AND er.status IN ("waitlisted","waitlist","waiting","pending")) AS waitlist_count,
                      (SELECT COUNT(*) FROM event_registrations er LEFT JOIN attendances a ON a.event_registration_id = er.id WHERE er.event_id = e.id AND (a.status = "present" OR er.status IN ("attended","present","completed"))) AS attended_count')
            ->join('file_assets fa', 'fa.id = e.cover_file_id AND fa.deleted_at IS NULL', 'left')
            ->where('e.deleted_at IS NULL')
            ->orderBy('e.is_featured', 'DESC')
            ->orderBy('COALESCE(e.start_at, e.created_at)', 'DESC', false)
            ->orderBy('e.id', 'DESC')
            ->get()->getResultArray();

        $summary = [
            'total'             => count($events),
            'open_registration' => 0,
            'coming_soon'       => 0,
            'finished'          => 0,
            'draft'             => 0,
            'registrations'     => 0,
            'attended'          => 0,
        ];
        $anomalies = [
            'missing_reg_open'        => 0,
            'missing_reg_close'       => 0,
            'reg_close_after_end'     => 0,
            'cert_without_attendance' => 0,
        ];

        foreach ($events as $ev) {
            $st = (string) ($ev['status'] ?? 'draft');
            if ($st === 'open_registration') {
                $summary['open_registration']++;
            } elseif ($st === 'coming_soon') {
                $summary['coming_soon']++;
            } elseif ($st === 'finished') {
                $summary['finished']++;
            } elseif ($st === 'draft') {
                $summary['draft']++;
            }
            $summary['registrations'] += (int) ($ev['registered_count'] ?? 0);
            $summary['attended']      += (int) ($ev['attended_count'] ?? 0);

            if (empty($ev['registration_open_at'])) {
                $anomalies['missing_reg_open']++;
            }
            if (empty($ev['registration_close_at'])) {
                $anomalies['missing_reg_close']++;
            }
            if (! empty($ev['registration_close_at']) && ! empty($ev['end_at']) && strtotime((string) $ev['registration_close_at']) > strtotime((string) $ev['end_at'])) {
                $anomalies['reg_close_after_end']++;
            }
            if (! empty($ev['certificate_enabled']) && empty($ev['attendance_code'])) {
                $anomalies['cert_without_attendance']++;
            }
        }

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
            $startAt = ! empty($ev['start_at']) ? (string) $ev['start_at'] : (! empty($ev['created_at']) ? (string) $ev['created_at'] : $now);
            $endAt   = ! empty($ev['end_at']) ? (string) $ev['end_at'] : $startAt;
            if (strtotime($endAt) < strtotime($startAt)) {
                $endAt = $startAt;
                $upd['end_at'] = $endAt;
            }

            $regOpen  = ! empty($ev['registration_open_at']) ? (string) $ev['registration_open_at'] : null;
            $regClose = ! empty($ev['registration_close_at']) ? (string) $ev['registration_close_at'] : null;

            if ($regClose === null) {
                $regClose = $endAt;
                $upd['registration_close_at'] = $regClose;
            } elseif (strtotime($regClose) > strtotime($endAt)) {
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
                $code = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
                $upd['attendance_code']      = $code;
                $upd['attendance_code_hash'] = hash('sha256', $code);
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
            'message' => "Berhasil menormalisasi {$fixed} agenda event (jendela pendaftaran &amp; kode presensi sertifikat).",
            'badge'   => 'Zero Migration Sync',
        ]);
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

        if ($id !== null && $id > 0) {
            $event = $this->events->detail($id);
            if (! $event || ! empty($event['deleted_at'])) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
            }
            $rundownItems     = $this->rundown->getRundown($id, $event);
            $assessmentConfig = $this->assessment->getAssessmentConfig($id);
        } else {
            $assessmentConfig = $this->assessment->getAssessmentConfig(0);
        }

        return view('main/workspace/pages/admin/event/event_form', array_merge(
            $this->baseViewData($event ? 'Ubah Event PBJ' : 'Buat Event PBJ Baru', [
                ['label' => $event ? 'Ubah #' . $id : 'Tambah Event', 'url' => ''],
            ]),
            compact('event', 'rundownItems', 'assessmentConfig')
        ));
    }

    public function saveEvent()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;

        if (! $this->validate([
            'title'    => 'required|max_length[255]',
            'start_at' => 'required',
            'end_at'   => 'required',
        ])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $payload = [
            'title'                 => trim((string) $this->request->getPost('title')),
            'type'                  => trim((string) ($this->request->getPost('type') ?: 'webinar')),
            'mode'                  => trim((string) ($this->request->getPost('mode') ?: 'online')),
            'status'                => trim((string) ($this->request->getPost('status') ?: 'open_registration')),
            'visibility'            => trim((string) ($this->request->getPost('visibility') ?: 'public')),
            'summary'               => trim((string) $this->request->getPost('summary')),
            'description'           => (string) $this->request->getPost('description'),
            'start_at'              => (string) $this->request->getPost('start_at'),
            'end_at'                => (string) $this->request->getPost('end_at'),
            'location'              => trim((string) $this->request->getPost('location')),
            'meeting_url'           => trim((string) $this->request->getPost('meeting_url')),
            'registration_open_at'  => (string) $this->request->getPost('registration_open_at'),
            'registration_close_at' => (string) $this->request->getPost('registration_close_at'),
            'capacity'              => $this->request->getPost('capacity'),
            'waitlist_enabled'      => $this->request->getPost('waitlist_enabled') ? 1 : 0,
            'certificate_enabled'   => $this->request->getPost('certificate_enabled') ? 1 : 0,
            'is_featured'           => $this->request->getPost('is_featured') ? 1 : 0,
            'cancellation_reason'   => trim((string) $this->request->getPost('cancellation_reason')),
            'cover_file'            => $this->request->getFile('cover_image'),
        ];

        $rundownJson = trim((string) $this->request->getPost('rundown_data'));
        if ($rundownJson !== '') {
            $payload['rundown_data'] = $rundownJson;
        } elseif (is_array($this->request->getPost('rundown'))) {
            $payload['rundown'] = $this->request->getPost('rundown');
        }

        try {
            if ($isEdit) {
                $ok = $this->comm->updateEvent($id, $payload, $actorId);
                if (! $ok) {
                    return redirect()->back()->withInput()->with('error', 'Event tidak ditemukan atau gagal diperbarui.');
                }
                $this->comm->reconcileEventCapacityAndWaitlist($id);
                $savedId = $id;
            } else {
                $savedId = $this->comm->createEvent($payload, $actorId);
            }

            if ($this->request->getPost('jp') !== null) {
                $currentCfg = $this->assessment->getAssessmentConfig($savedId);
                $currentCfg['jp'] = max(1, min(120, (int) $this->request->getPost('jp')));
                $this->assessment->saveAssessmentConfig($savedId, $currentCfg, $actorId);
            }

            return redirect()->to(route_to('workspace.admin.events.detail', $savedId))->with('ws_status_modal', [
                'type'    => 'success',
                'title'   => $isEdit ? 'Event Diperbarui' : 'Event Baru Diterbitkan',
                'message' => 'Data event &amp; jendela pendaftaran berhasil disimpan. Kelola rundown, materi tayang, kuis, presensi &amp; peserta di studio event.',
                'badge'   => 'Event PBJ',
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

        $activeTab = trim((string) ($this->request->getGet('tab') ?: 'overview'));
        if (! in_array($activeTab, ['overview', 'rundown', 'materi', 'assessment', 'presensi', 'peserta'], true)) {
            $activeTab = 'overview';
        }

        $rundownItems     = $this->rundown->getRundown($id, $event);
        $materials        = $this->assessment->getMaterials($id);
        $assessmentConfig = $this->assessment->getAssessmentConfig($id);
        $assessmentStats  = $this->assessment->getAssessmentStats($id);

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
            'total'     => count($registrations),
            'confirmed' => 0,
            'waitlist'  => 0,
            'attended'  => 0,
            'no_show'   => 0,
            'cancelled' => 0,
            'certified' => 0,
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
        $checkinDirectUrl  = $attendanceCode !== ''
            ? site_url('event/' . rawurlencode((string) ($event['slug'] ?? '')) . '/presensi?code=' . urlencode($attendanceCode))
            : '';
        $presenterQrDataUri = '';
        if ($checkinDirectUrl !== '') {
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

        $attendanceSnapshot = $this->buildAttendanceSnapshot($id, $event, $registrations);

        return view('main/workspace/pages/admin/event/detail', array_merge(
            $this->baseViewData('Studio Event: ' . $event['title'], [
                ['label' => $event['title'], 'url' => ''],
            ]),
            compact(
                'event',
                'activeTab',
                'rundownItems',
                'materials',
                'assessmentConfig',
                'assessmentStats',
                'registrations',
                'regStats',
                'checkinDirectUrl',
                'presenterQrDataUri',
                'attendanceState',
                'attendanceSnapshot'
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

        return $this->response->setJSON($this->buildAttendanceSnapshot($id, $event));
    }

    private function buildAttendanceSnapshot(int $eventId, array $event, ?array $preloadedRegs = null): array
    {
        $rows = $preloadedRegs ?? $this->db->table('event_registrations er')
            ->select('er.id, er.status, er.promoted_at, er.registered_at, u.name AS user_name, a.status AS attendance_status, a.recorded_at AS checked_in_at')
            ->join('users u', 'u.id = er.user_id', 'left')
            ->join('attendances a', 'a.event_registration_id = er.id', 'left')
            ->where('er.event_id', $eventId)
            ->orderBy('a.recorded_at', 'DESC')
            ->orderBy('u.name', 'ASC')
            ->get()->getResultArray();

        $attendedList   = [];
        $unattendedList = [];

        foreach ($rows as $row) {
            $canonical = $row['canonical_status'] ?? EventRegistrationStatus::fromRow($row);
            if (! in_array($canonical, [EventRegistrationStatus::CONFIRMED, EventRegistrationStatus::PROMOTED, EventRegistrationStatus::ATTENDED], true)) {
                continue;
            }
            $displayName = trim((string) ($row['user_name'] ?? '')) ?: ('Peserta #' . (int) $row['id']);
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
        usort($unattendedList, static fn(array $a, array $b): int => strcasecmp($a['name'], $b['name']));

        $attendedTotal   = count($attendedList);
        $unattendedTotal = count($unattendedList);
        $confirmedTotal  = $attendedTotal + $unattendedTotal;
        $percent         = $confirmedTotal > 0 ? (int) round(($attendedTotal / $confirmedTotal) * 100) : 0;

        $nowTs     = time();
        $openAt    = ! empty($event['attendance_open_at']) ? strtotime((string) $event['attendance_open_at']) : null;
        $closeAt   = ! empty($event['attendance_close_at']) ? strtotime((string) $event['attendance_close_at']) : null;
        $isOpen    = ($openAt !== null && $openAt <= $nowTs && ($closeAt === null || $closeAt > $nowTs));

        $topAttId  = $attendedList[0]['id'] ?? 0;
        $signature = $confirmedTotal . ':' . $attendedTotal . ':' . $topAttId . ':' . ($isOpen ? '1' : '0');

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

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=rundown')->with('success', 'Susunan acara / rundown event berhasil disimpan.');
    }

    public function uploadMaterial(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $file    = $this->request->getFile('material_file');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Pilih file materi (PDF, PPTX, DOCX, XLSX) yang valid.');
        }

        $fileId = $this->assessment->uploadMaterial($id, $file, [
            'title'    => (string) $this->request->getPost('title'),
            'speaker'  => (string) $this->request->getPost('speaker'),
            'notes'    => (string) $this->request->getPost('notes'),
            'category' => (string) ($this->request->getPost('category') ?: 'materi_tayang'),
        ], $actorId);

        if ($fileId === null) {
            return redirect()->back()->with('error', 'Format file tidak didukung. Gunakan PDF, PPT, PPTX, DOC, DOCX, XLS, atau XLSX.');
        }

        $this->audit->log($actorId, 'event.material.upload', 'file_assets', 'event', $id, ['file_id' => $fileId]);
        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=materi')->with('success', 'Materi tayang event berhasil diunggah.');
    }

    public function deleteMaterial(int $id, int $fileId)
    {
        $actorId = $this->assertAdminOnly();
        $this->assessment->deleteMaterial($fileId, $id);
        $this->audit->log($actorId, 'event.material.delete', 'file_assets', 'event', $id, ['file_id' => $fileId]);
        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=materi')->with('success', 'Materi event berhasil dihapus.');
    }

    public function saveAssessment(int $id)
    {
        $actorId = $this->assertAdminOnly();

        $preData  = json_decode((string) $this->request->getPost('pre_test_data'), true);
        $postData = json_decode((string) $this->request->getPost('post_test_data'), true);
        $spData   = json_decode((string) $this->request->getPost('self_paced_data'), true);

        $config = [
            'jp'        => (int) ($this->request->getPost('jp') ?: 4),
            'pre_test'  => is_array($preData) ? $preData : [],
            'post_test' => is_array($postData) ? $postData : [],
            'self_paced' => is_array($spData) ? $spData : [],
        ];

        $this->assessment->saveAssessmentConfig($id, $config, $actorId);
        $this->audit->log($actorId, 'event.assessment.save', 'file_assets', 'event', $id, ['jp' => $config['jp']]);

        return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=assessment')->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Konfigurasi Evaluasi &amp; JP Disimpan',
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
            'message' => "Kode presensi baru untuk event ini adalah: <strong>{$code}</strong>.",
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

    public function updateRegistrationStatus(int $id, int $regId)
    {
        $actorId = $this->assertAdminOnly();
        $status  = trim((string) $this->request->getPost('status'));
        $reason  = trim((string) $this->request->getPost('reason'));

        try {
            $ok = $this->comm->updateRegistrationStatus($regId, $status, $actorId, $reason ?: null);
            if (! $ok) {
                return redirect()->back()->with('error', 'Data registrasi peserta tidak ditemukan atau gagal diperbarui.');
            }
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=peserta')->with('success', 'Status registrasi peserta diperbarui.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function recordAttendance(int $id, int $regId)
    {
        $actorId = $this->assertAdminOnly();
        $status  = trim((string) ($this->request->getPost('attendance_status') ?: 'present'));
        $notes   = trim((string) $this->request->getPost('notes'));

        try {
            $this->comm->recordAttendance($regId, $status, $actorId, $notes ?: null);
            return redirect()->to(route_to('workspace.admin.events.detail', $id) . '?tab=peserta')->with('success', 'Kehadiran peserta tercatat.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal mencatat kehadiran: ' . $e->getMessage());
        }
    }
}
