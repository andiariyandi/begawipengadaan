<?php

namespace App\Controllers\Landing;

use App\Controllers\BaseController;
use App\Models\Communication\EventModel;
use App\Services\AuditService;
use App\Services\PublicVisibilityGuard;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\Exceptions\PageNotFoundException;

class EventPublicController extends BaseController
{
    private ConnectionInterface $db;
    private EventModel $eventModel;
    private AuditService $auditService;

    public function __construct()
    {
        $this->db           = db_connect();
        $this->eventModel   = new EventModel();
        $this->auditService = new AuditService();
    }

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);

        if ($this->request->getMethod() === 'GET' && ! $this->request->isAJAX() && ! is_cli()) {
            try {
                (new \App\Services\VisitorStatisticService())->recordHit('event');
            } catch (\Throwable) {
            }
        }
    }

    /**
     * Main Event & Agenda index with filters, pagination, and KPI ribbon
     */
    public function index(): string
    {
        return $this->renderCatalog('all');
    }

    /**
     * Upcoming agenda view
     */
    public function agenda(): string
    {
        return $this->renderCatalog('upcoming');
    }

    /**
     * Monthly calendar / timeline overview
     */
    public function calendar(): string
    {
        return $this->renderCatalog('calendar');
    }

    /**
     * Shared catalog renderer with full pagination and filtering
     */
    private function renderCatalog(string $viewMode = 'all'): string
    {
        $keyword  = trim((string) ($this->request->getGet('q') ?: ''));
        $category = trim((string) ($this->request->getGet('kategori') ?: ''));
        $type     = trim((string) ($this->request->getGet('tipe') ?: $this->request->getGet('type') ?: ''));
        $mode     = trim((string) ($this->request->getGet('mode') ?: ''));
        $timeline = trim((string) ($this->request->getGet('timeline') ?: ''));
        $page     = max(1, (int) ($this->request->getGet('page') ?: 1));
        $perPage  = 16;

        if ($viewMode === 'upcoming') {
            $timeline = 'upcoming';
        }

        $now = date('Y-m-d H:i:s');

        $assessmentSvcForCat = new \App\Services\EventAssessmentService();
        $selfPacedAllIds     = $this->getPublicSelfPacedIds($now);

        $items       = [];
        $totalItems  = 0;
        $totalPages  = 1;
        $currentPage = 1;

        if ($viewMode !== 'calendar') {
            // Base builder for events
            $builder = $this->db->table('events e')
                ->select('e.*, COALESCE(u.name, u.username, "Biro PBJ Setda Lampung") AS creator_name, fa.path AS cover_path')
                ->join('users u', 'u.id = e.created_by', 'left')
                ->join('file_assets fa', 'fa.id = e.cover_file_id AND fa.deleted_at IS NULL', 'left');
            PublicVisibilityGuard::applyPublicEvents($builder, 'e');
            $this->applyCatalogFilters($builder, $type, $mode, $timeline, $keyword, $now, $selfPacedAllIds, $category);

            // Count total matching items
            $countBuilder = clone $builder;
            $totalItems   = (int) $countBuilder->countAllResults(false);
            $totalPages   = max(1, (int) ceil($totalItems / $perPage));
            $currentPage  = min($page, $totalPages);
            $offset       = ($currentPage - 1) * $perPage;

            // Sorting: event unggulan berada di urutan awal galeri, diikuti tanggal terbaru
            $builder->orderBy('e.is_featured', 'DESC')
                ->orderBy('e.start_at', 'DESC')
                ->orderBy('e.id', 'DESC');

            $rawItems = $builder->limit($perPage, $offset)->get()->getResultArray();

            // Batch pre-fetch registration counts (Eliminates N+1 loop)
            $rawEventIds = array_column($rawItems, 'id');
            $regCountMap = [];
            if (! empty($rawEventIds)) {
                $regRows = $this->db->table('event_registrations')
                    ->select('event_id, COUNT(id) AS total')
                    ->whereIn('event_id', $rawEventIds)
                    ->whereIn('status', \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW)
                    ->groupBy('event_id')
                    ->get()->getResultArray();
                foreach ($regRows as $r) {
                    $regCountMap[(int) $r['event_id']] = (int) $r['total'];
                }
            }

            $selfPacedMap = $assessmentSvcForCat->resolveSelfPacedActiveMap($rawItems);
            $platformMap  = $assessmentSvcForCat->resolveMeetingPlatformMap($rawItems);

            // Format event items
            $items = array_map(function ($row) use ($now, $regCountMap, $selfPacedMap, $platformMap) {
            $start = ! empty($row['start_at']) ? strtotime($row['start_at']) : time();
            $end   = ! empty($row['end_at']) ? strtotime($row['end_at']) : $start;

            $regCount = $regCountMap[(int) $row['id']] ?? 0;

            $capacity     = (int) ($row['capacity'] ?? 0);
            $isUnlimited  = ($capacity <= 0);
            $remaining    = $isUnlimited ? null : max(0, $capacity - $regCount);
            $isPast       = strtotime($row['end_at']) < strtotime($now);
            $isSelfPaced  = ! empty($selfPacedMap[(int) $row['id']]);
            $platformMeta = $platformMap[(int) $row['id']] ?? ['noun' => 'Daring / Online'];
            [$isRegOpen]  = $this->computeRegistrationWindowState($row, $isSelfPaced);

            $isMeetingCard = ($row['event_category'] ?? 'event') === 'rapat';
            $isClosedCard  = $isMeetingCard && (($row['meeting_access_type'] ?? 'open') === 'closed');
            return [
                'id'                    => (int) $row['id'],
                'title'                 => $row['title'],
                'slug'                  => $row['slug'],
                'event_category'        => (string) ($row['event_category'] ?? 'event'),
                'meeting_access_type'   => (string) ($row['meeting_access_type'] ?? 'open'),
                'organizer_name'        => (string) ($row['organizer_name'] ?? ''),
                'type'                  => $row['type'],
                'type_label'            => $this->formatTypeLabel($row['type']),
                'mode'                  => $row['mode'],
                'mode_label'            => $this->formatModeLabel($row['mode']),
                'status'                => $row['status'],
                'status_label'          => $this->formatStatusLabel($row['status'], $isPast, $isRegOpen, $isSelfPaced, $row['registration_open_at'] ?? null, $row['registration_close_at'] ?? null),
                'summary'               => $isClosedCard ? 'Rapat kedinasan tertutup. Verifikasi Kode Rapat atau pindai QR Undangan untuk melihat detail.' : ($row['summary'] ?: mb_strimwidth(strip_tags((string) $row['description']), 0, 150, '...')),
                'description'           => $isClosedCard ? '' : $row['description'],
                'start_at'              => $row['start_at'],
                'end_at'                => $row['end_at'],
                'start_date'            => $this->formatShortDateId($start),
                'start_day'             => date('d', $start),
                'start_month'           => $this->formatShortMonthId($start),
                'start_year'            => date('Y', $start),
                'time_range'            => date('H:i', $start) . ' - ' . date('H:i', $end) . ' WIB',
                'location'              => $isClosedCard ? 'Lokasi Dilindungi (Rapat Tertutup)' : ($row['location'] ?: ($row['mode'] === 'online' ? $platformMeta['noun'] : 'Bandar Lampung')),
                'location_raw'          => $isClosedCard ? 'Lokasi Dilindungi' : (string) ($row['location'] ?? ''),
                'platform_label'        => $isClosedCard ? 'Rapat Tertutup' : (string) ($platformMeta['label'] ?? 'Platform Online'),
                'meeting_url'           => $isClosedCard ? '' : ($row['meeting_url'] ?? ''),
                'capacity'              => $capacity,
                'is_unlimited'          => $isUnlimited,
                'registered'            => $regCount,
                'remaining'             => $remaining,
                'is_past'               => $isPast,
                'is_self_paced'         => $isSelfPaced,
                'is_reg_open'           => $isRegOpen,
                'waitlist_enabled'      => (int) ($row['waitlist_enabled'] ?? 0),
                'certificate_enabled'   => (int) ($row['certificate_enabled'] ?? 0),
                'registration_open_at'  => $row['registration_open_at'],
                'registration_close_at' => $row['registration_close_at'],
                'is_featured'           => (int) ($row['is_featured'] ?? 0),
                'cover_url'             => $this->resolveEventCoverUrl(! empty($row['cover_file_id']) ? (int) $row['cover_file_id'] : null, $row['cover_path'] ?? null),
            ];
            }, $rawItems);
        }

        $openStatBuilder = $this->db->table('events e')
            ->where('e.deleted_at', null)
            ->where('e.visibility', 'public');
        $this->applyOpenRegistrationFilter($openStatBuilder, 'e.', $now, $selfPacedAllIds);

        // Live KPI Metrics (strictly authentic database counts, zero dummy data)
        $stats = [
            'total_events'      => (int) $this->db->table('events')->where('deleted_at', null)->where('visibility', 'public')->whereIn('status', ['coming_soon', 'open_registration', 'full', 'finished'])->countAllResults(),
            'upcoming_events'   => (int) $this->db->table('events')->where('deleted_at', null)->where('visibility', 'public')->whereIn('status', ['coming_soon', 'open_registration', 'full'])->where('end_at >=', $now)->countAllResults(),
            'open_registration' => (int) $openStatBuilder->countAllResults(),
            'self_paced_count'  => count($selfPacedAllIds),
            'total_attendees'   => (int) $this->db->table('event_registrations er')->join('events ev', 'ev.id = er.event_id')->where('ev.deleted_at', null)->where('ev.visibility', 'public')->whereIn('er.status', \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW)->countAllResults(),
        ];

        // Type counts for all supported event & meeting types (Optimized via 1 GROUP BY query)
        $allEventTypes = array_merge(
            ['webinar', 'bimtek', 'workshop', 'sosialisasi', 'seminar', 'pelatihan', 'rakor', 'klinik'],
            array_keys(\App\Services\Communication\MeetingService::meetingTypes())
        );
        $typeCounts = array_fill_keys($allEventTypes, 0);
        $typeGroupRows = $this->db->table('events')
            ->select('type, COUNT(id) AS total')
            ->where('deleted_at', null)
            ->where('visibility', 'public')
            ->whereIn('status', ['coming_soon', 'open_registration', 'full', 'finished'])
            ->whereIn('type', $allEventTypes)
            ->groupBy('type')
            ->get()->getResultArray();
        foreach ($typeGroupRows as $tRow) {
            if (isset($typeCounts[$tRow['type']])) {
                $typeCounts[$tRow['type']] = (int) $tRow['total'];
            }
        }

        $upcomingSidebar = [];

        // Calendar grouped events for calendar tab view (prioritise current/upcoming months ascending, archive past months descending)
        $calendarGrouped        = [];
        $calendarArchiveGrouped = [];
        if ($viewMode === 'calendar') {
            $calBuilder = $this->db->table('events e')
                ->select('e.id, e.title, e.slug, e.start_at, e.end_at, e.type, e.event_category, e.meeting_access_type, e.organizer_name, e.mode, e.location, e.meeting_url, e.status, e.capacity, e.waitlist_enabled, e.certificate_enabled, e.registration_open_at, e.registration_close_at');
            PublicVisibilityGuard::applyPublicEvents($calBuilder, 'e');
            $this->applyCatalogFilters($calBuilder, $type, $mode, $timeline, $keyword, $now, $selfPacedAllIds, $category);
            $allCalendarEvents = $calBuilder
                ->orderBy('e.start_at', 'ASC')
                ->get()->getResultArray();

            $calSelfPacedMap = $this->resolveSelfPacedActiveMap($allCalendarEvents);
            $calPlatformMap  = $assessmentSvcForCat->resolveMeetingPlatformMap($allCalendarEvents);

            $idMonths = [
                'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April',
                'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus',
                'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember',
            ];
            $currentMonthYm = date('Y-m');
            $archiveBuckets = [];
            foreach ($allCalendarEvents as $ce) {
                $ceStartTs   = strtotime($ce['start_at']);
                $ceIsPast    = strtotime($ce['end_at']) < strtotime($now);
                $ceSelfPaced = ! empty($calSelfPacedMap[(int) $ce['id']]);
                $cePlatMeta  = $calPlatformMap[(int) $ce['id']] ?? ['noun' => 'Daring / Platform Online'];
                [$ceRegOpen] = $this->computeRegistrationWindowState($ce, $ceSelfPaced);
                $isClosedCal        = (($ce['event_category'] ?? 'event') === 'rapat') && (($ce['meeting_access_type'] ?? 'open') === 'closed');
                $ce['month_short']      = $this->formatShortMonthId($ceStartTs);
                $ce['type_label']       = $this->formatTypeLabel((string) $ce['type']);
                $ce['mode_label']       = $this->formatModeLabel((string) $ce['mode']);
                $ce['location_display'] = $isClosedCal
                    ? 'Lokasi Dilindungi (Rapat Tertutup)'
                    : ($ce['location'] ?: (($ce['mode'] ?? '') === 'online' ? ($cePlatMeta['noun'] ?? 'Daring / Platform Online') : 'Bandar Lampung'));
                if ($isClosedCal) {
                    $ce['meeting_url'] = '';
                }
                $ce['is_past']          = $ceIsPast;
                $ce['is_reg_open']      = $ceRegOpen;
                $ce['is_self_paced']    = $ceSelfPaced;
                $ce['status_label']     = $this->formatStatusLabel((string) $ce['status'], $ceIsPast, $ceRegOpen, $ceSelfPaced, $ce['registration_open_at'] ?? null, $ce['registration_close_at'] ?? null);

                $engMonth = date('F', $ceStartTs);
                $monthKey = ($idMonths[$engMonth] ?? $engMonth) . ' ' . date('Y', $ceStartTs);
                $eventYm  = date('Y-m', $ceStartTs);
                if (! $ceIsPast || $eventYm >= $currentMonthYm) {
                    $calendarGrouped[$monthKey][] = $ce;
                } else {
                    $archiveBuckets[$monthKey][] = $ce;
                }
            }
            if ($archiveBuckets !== []) {
                $calendarArchiveGrouped = array_reverse($archiveBuckets, true);
            }
        }

        $pageTitle = match ($viewMode) {
            'upcoming' => 'Agenda PBJ Mendatang',
            'calendar' => 'Kalender Kegiatan PBJ',
            default    => 'Event & Agenda PBJ Lampung',
        };

        return view('landing/pages/events', [
            'title'            => $pageTitle . ' | BegawiPengadaan Provinsi Lampung',
            'metaDescription'  => 'Jadwal bimbingan teknis, webinar nasional, workshop probity audit, dan agenda kolaborasi pengadaan barang dan jasa Pemerintah Provinsi Lampung.',
            'pageTitle'        => $pageTitle,
            'viewMode'         => $viewMode,
            'items'            => $items,
            'totalItems'       => $totalItems,
            'currentPage'      => $currentPage,
            'totalPages'       => $totalPages,
            'perPage'          => $perPage,
            'keyword'          => $keyword,
            'selectedCategory' => $category,
            'selectedType'     => $type,
            'selectedMode'     => $mode,
            'selectedTimeline' => $timeline,
            'meetingTypes'     => \App\Services\Communication\MeetingService::meetingTypes(),
            'stats'            => $stats,
            'typeCounts'       => $typeCounts,
            'upcomingSidebar'        => $upcomingSidebar,
            'calendarGrouped'        => $calendarGrouped,
            'calendarArchiveGrouped' => $calendarArchiveGrouped,
        ]);
    }

    /**
     * Event Detail page with countdown, rundown, speaker info, and registration widget
     */
    public function detail(string $slug): string|\CodeIgniter\HTTP\RedirectResponse
    {
        $isLoggedIn = (bool) (session()->get('isLoggedIn') || session()->get('logged_in') || (int) session()->get('user_id') > 0);
        $event      = $this->db->table('events e')
            ->select('e.*, COALESCE(u.name, u.username, "Biro Pengadaan Barang dan Jasa Provinsi Lampung") AS creator_name, fa.path AS cover_path')
            ->join('users u', 'u.id = e.created_by', 'left')
            ->join('file_assets fa', 'fa.id = e.cover_file_id AND fa.deleted_at IS NULL', 'left')
            ->where('e.slug', $slug)
            ->where('e.deleted_at', null)
            ->whereIn('e.status', ['coming_soon', 'open_registration', 'full', 'finished', 'cancelled'])
            ->get()
            ->getRowArray();

        if (! $event) {
            throw PageNotFoundException::forPageNotFound('Event atau agenda tidak ditemukan: ' . esc($slug));
        }

        $visibility = strtolower(trim((string) ($event['visibility'] ?? 'public')));
        $authUserId = (int) session()->get('user_id');
        $isMeeting  = \App\Services\Communication\MeetingService::isMeeting($event);
        $meetingAccessType = strtolower(trim((string) ($event['meeting_access_type'] ?? 'open')));
        $meetingSvc = new \App\Services\Communication\MeetingService($this->db);

        if ($visibility === 'internal' && ! $isLoggedIn) {
            session()->set('redirect_url', site_url('event/' . $slug));
            return redirect()->to(route_to('dashboard.auth.login'))
                ->with('error', 'Kegiatan ini bersifat internal ASN/OPD. Silakan masuk terlebih dahulu untuk melihat detail dan mendaftar.');
        }
        if ($visibility === 'restricted') {
            $hasInvitedAccess = $isLoggedIn && $authUserId > 0 && $this->db->table('event_registrations')
                ->where(['event_id' => (int) $event['id'], 'user_id' => $authUserId])
                ->whereNotIn('status', ['cancelled', 'rejected', 'no_show'])
                ->countAllResults() > 0;
            $hasInvitationListMatch = $isMeeting && $isLoggedIn && $authUserId > 0
                && ! empty($meetingSvc->matchUserInvitation((int) $event['id'], $authUserId)['matched']);
            $hasValidQrParam     = $isMeeting && $meetingSvc->verifyQrToken($event, (string) ($this->request->getGet('token') ?: ''));
            $isClosedMeetingGate = $isMeeting && $meetingAccessType === 'closed';
            $authDetEv           = new \App\Services\Identity\AuthorizationService();
            $isEvDetAdmin        = $isLoggedIn && ($authDetEv->isFullAdmin() || $authDetEv->canAccessWorkspaceModule('events'));
            if (! $hasInvitedAccess && ! $hasInvitationListMatch && ! $hasValidQrParam && ! $isClosedMeetingGate && ! $isEvDetAdmin) {
                throw PageNotFoundException::forPageNotFound('Event atau agenda tidak ditemukan: ' . esc($slug));
            }
        } elseif (! in_array($visibility, ['public', 'internal'], true)) {
            throw PageNotFoundException::forPageNotFound('Event atau agenda tidak ditemukan: ' . esc($slug));
        }

        // Token QR Rapat pada URL (atau pending unlock setelah login) membuka gerbang Rapat Tertutup
        $qrTokenParam = trim((string) ($this->request->getGet('token') ?? ''));
        if ($isMeeting && $qrTokenParam !== '' && $meetingSvc->verifyQrToken($event, $qrTokenParam)) {
            $meetingSvc->markMeetingUnlocked($event);
        }
        $pendingUnlock = session()->get('pending_meeting_unlock_' . (int) $event['id']);
        if ($isMeeting && $isLoggedIn && $authUserId > 0 && is_string($pendingUnlock) && $pendingUnlock !== '' && hash_equals($meetingSvc->credentialDigest($event), $pendingUnlock)) {
            $meetingSvc->markMeetingUnlocked($event);
            session()->remove('pending_meeting_unlock_' . (int) $event['id']);
        }

        $now       = time();
        $startTime = ! empty($event['start_at']) ? strtotime($event['start_at']) : $now;
        $endTime   = ! empty($event['end_at']) ? strtotime($event['end_at']) : $startTime;
        $isPast    = $endTime < $now;
        $isOngoing = ($startTime <= $now && $endTime >= $now);

        // Registration count
        $regCount = $this->db->table('event_registrations')
            ->where('event_id', $event['id'])
            ->whereIn('status', \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW)
            ->countAllResults();

        $capacity    = (int) ($event['capacity'] ?? 0);
        $isUnlimited = ($capacity <= 0);
        $remaining   = $isUnlimited ? null : max(0, $capacity - $regCount);

        // Check if user is logged in and already registered
        $userId         = (int) session()->get('user_id');
        $isRegistered   = false;
        $isWaitlisted   = false;
        $isCancelled    = false;
        $isRejected     = false;
        $userRegData    = null;
        $userAttendance = null;

        if ($userId > 0) {
            $userRegData = $this->db->table('event_registrations')
                ->where(['event_id' => $event['id'], 'user_id' => $userId])
                ->get()->getRowArray();
            if ($userRegData) {
                $rawRegSt = strtolower((string) ($userRegData['status'] ?? ''));
                $isRegistered = \App\Services\Communication\EventRegistrationStatus::hasAccess($rawRegSt);
                $isWaitlisted = \App\Services\Communication\EventRegistrationStatus::isPending($rawRegSt);
                $isCancelled  = ($rawRegSt === 'cancelled');
                $isRejected   = in_array($rawRegSt, \App\Services\Communication\EventRegistrationStatus::REJECTED_RAW, true);

                $userAttendance = $this->db->table('attendances')
                    ->where('event_registration_id', $userRegData['id'])
                    ->get()->getRowArray();
            }
        }

        // Susunan Acara (Rundown Kegiatan Dinamis Berbasis Jam)
        $rundownSvc = new \App\Services\EventRundownService();
        $rundownItems = $rundownSvc->getRundown((int) $event['id'], $event);

        // Assessment & Self-Paced Learning Configuration Check
        $assessmentSvc = new \App\Services\EventAssessmentService();
        $assessmentConfig = $assessmentSvc->getAssessmentConfig((int) $event['id']);
        $selfPaced = $assessmentConfig['self_paced'] ?? [];
        $isSelfPacedEnabled = ! empty($selfPaced['enabled']);

        // Check if self-paced learning is valid / extended past real schedule
        $isSelfPacedOpen = false;
        if ($isSelfPacedEnabled && $isPast) {
            if (empty($selfPaced['extended_until']) || strtotime($selfPaced['extended_until']) >= $now) {
                $isSelfPacedOpen = true;
            }
        }

        // System gate strictly evaluates registration_open_at / registration_close_at & status (never blocks solely by end_at)
        $regOpenAt         = ! empty($event['registration_open_at']) ? strtotime($event['registration_open_at']) : null;
        $regCloseAt        = ! empty($event['registration_close_at']) ? strtotime($event['registration_close_at']) : null;
        $isEventCancelled  = strtolower((string) ($event['status'] ?? '')) === 'cancelled';
        [$isRegOpen, $regClosedReason] = $this->computeRegistrationWindowState($event, $isSelfPacedOpen);

        // Attendance / Presensi session active check
        $attOpenAt      = ! empty($event['attendance_open_at']) ? strtotime($event['attendance_open_at']) : null;
        $attCloseAt     = ! empty($event['attendance_close_at']) ? strtotime($event['attendance_close_at']) : null;
        $isPresensiOpen = false;
        if (! empty($event['attendance_code']) && $attOpenAt !== null) {
            if ($attOpenAt <= $now && ($attCloseAt === null || $attCloseAt > $now)) {
                $isPresensiOpen = true;
            }
        }

        // Related upcoming events + fallback recent public events (strictly enforce PublicVisibilityGuard)
        $relatedBuilder = $this->db->table('events e')
            ->select('e.id, e.title, e.slug, e.start_at, e.end_at, e.type, e.mode, e.location, e.cover_file_id, e.certificate_enabled, fa.path AS cover_path')
            ->join('file_assets fa', 'fa.id = e.cover_file_id AND fa.deleted_at IS NULL', 'left')
            ->where('e.id !=', $event['id'])
            ->where('e.end_at >=', date('Y-m-d H:i:s'))
            ->orderBy('e.start_at', 'ASC')
            ->limit(3);
        PublicVisibilityGuard::applyPublicEvents($relatedBuilder, 'e', false);
        $relatedEvents = $relatedBuilder->get()->getResultArray();

        if (count($relatedEvents) < 3) {
            $excludeIds = array_merge([(int) $event['id']], array_column($relatedEvents, 'id'));
            $fallbackBuilder = $this->db->table('events e')
                ->select('e.id, e.title, e.slug, e.start_at, e.end_at, e.type, e.mode, e.location, e.cover_file_id, e.certificate_enabled, fa.path AS cover_path')
                ->join('file_assets fa', 'fa.id = e.cover_file_id AND fa.deleted_at IS NULL', 'left')
                ->whereNotIn('e.id', $excludeIds)
                ->orderBy('e.start_at', 'DESC')
                ->limit(3 - count($relatedEvents));
            PublicVisibilityGuard::applyPublicEvents($fallbackBuilder, 'e', false);
            $relatedEvents = array_merge($relatedEvents, $fallbackBuilder->get()->getResultArray());
        }

        foreach ($relatedEvents as &$relItem) {
            $relTs = ! empty($relItem['start_at']) ? strtotime((string) $relItem['start_at']) : time();
            $relItem['type_label'] = $this->formatTypeLabel((string) ($relItem['type'] ?? ''));
            $relItem['mode_label'] = $this->formatModeLabel((string) ($relItem['mode'] ?? ''));
            $relItem['start_date'] = $this->formatShortDateId($relTs);
            $relItem['cover_url']  = $this->resolveEventCoverUrl(! empty($relItem['cover_file_id']) ? (int) $relItem['cover_file_id'] : null, $relItem['cover_path'] ?? null);
        }
        unset($relItem);

        // Safe resolution of event cover image & dynamic CMS contact info
        $coverUrl        = $this->resolveEventCoverUrl(! empty($event['cover_file_id']) ? (int) $event['cover_file_id'] : null, $event['cover_path'] ?? null);
        $eventMaterials  = $assessmentSvc->getMaterials((int) $event['id']);
        $materialsCount  = count($eventMaterials);
        $virtualBgCount  = count(array_filter($eventMaterials, static fn($m): bool => ($m['category'] ?? '') === 'virtual_background'));
        $meetingPlatform = \App\Services\EventAssessmentService::resolveMeetingPlatformMeta($assessmentConfig, $event['meeting_url'] ?? null);
        $contactEmail    = trim((string) (function_exists('setting') ? setting('organization.email', 'biropbj@lampungprov.go.id') : 'biropbj@lampungprov.go.id')) ?: 'biropbj@lampungprov.go.id';
        $contactPhone    = trim((string) (function_exists('setting') ? setting('helpdesk.wa_phone', setting('organization.phone', '+62 851-1777-9783')) : '+62 851-1777-9783')) ?: '+62 851-1777-9783';

        $meetingUnlocked = ! $isMeeting
            || $meetingAccessType === 'open'
            || $isRegistered
            || $meetingSvc->isMeetingSessionUnlocked($event);

        $activeQrToken       = $qrTokenParam !== '' ? $qrTokenParam : trim((string) (session()->getFlashdata('meeting_qr_token_' . (int) $event['id']) ?? ''));
        $allowExternalGuest  = $isMeeting && \App\Services\Communication\MeetingService::allowsExternalGuestSelfCheckIn($event, $assessmentConfig);
        $guestCheckinReady   = $isMeeting && $allowExternalGuest && ! $isLoggedIn && (bool) session()->getFlashdata('meeting_guest_checkin_ready_' . (int) $event['id']);
        $guestCheckinReceipt = $isMeeting ? session()->getFlashdata('guest_checkin_receipt_' . (int) $event['id']) : null;
        $hasExtendedRegClose = ! empty($event['registration_close_at']) && ($regCloseTsDet = strtotime((string) $event['registration_close_at'])) !== false && $regCloseTsDet >= $now;
        $meetingInvMatch     = ($isMeeting && $isLoggedIn && $userId > 0) ? $meetingSvc->matchUserInvitation((int) $event['id'], $userId) : null;
        $needsUninvitedModal = $isMeeting && (bool) session()->getFlashdata('meeting_needs_uninvited_' . (int) $event['id']);
        $uninvitedModalErr   = $isMeeting ? (string) (session()->getFlashdata('meeting_uninvited_error_' . (int) $event['id']) ?? '') : '';
        $guestModalErr       = $isMeeting ? (string) (session()->getFlashdata('meeting_guest_error_' . (int) $event['id']) ?? '') : '';
        $meetingAccessMethod = (string) (session()->getFlashdata('meeting_access_method_' . (int) $event['id']) ?: ($meetingAccessType === 'closed' ? 'code' : 'open'));
        $meetingInviteCount  = $isMeeting ? (int) $this->db->table('meeting_invitations')->where('event_id', (int) $event['id'])->countAllResults() : 0;

        $isClosedLockedMeta = $isMeeting && $meetingAccessType === 'closed' && ! $meetingUnlocked;
        return view('landing/pages/event_detail', [
            'title'                  => $event['title'] . ' | Event PBJ Lampung',
            'metaDescription'        => $isClosedLockedMeta
                ? ('Agenda rapat kedinasan tertutup pada platform BEGAWI Pengadaan: ' . $event['title'])
                : ($event['summary'] ?: ('Jadwal dan pendaftaran resmi: ' . $event['title'])),
            'pageTitle'              => $event['title'] . ' | Event PBJ Lampung',
            'ogImage'                => $coverUrl,
            'event'                  => $event,
            'coverUrl'               => $coverUrl,
            'materialsCount'         => $materialsCount,
            'virtualBgCount'         => $virtualBgCount,
            'meetingPlatform'        => $meetingPlatform,
            'contactEmail'           => $contactEmail,
            'contactPhone'           => $contactPhone,
            'typeLabel'              => $this->formatTypeLabel($event['type']),
            'modeLabel'              => $this->formatModeLabel($event['mode']),
            'statusLabel'            => $this->formatStatusLabel($event['status'], $isPast, $isRegOpen, $isSelfPacedOpen, $event['registration_open_at'] ?? null, $event['registration_close_at'] ?? null),
            'startTime'              => $startTime,
            'endTime'                => $endTime,
            'isPast'                 => $isPast,
            'isOngoing'              => $isOngoing,
            'isEventCancelled'       => $isEventCancelled,
            'regClosedReason'        => $regClosedReason,
            'registeredCount'        => $regCount,
            'capacity'               => $capacity,
            'isUnlimited'            => $isUnlimited,
            'remainingSeats'         => $remaining,
            'isRegistered'           => $isRegistered,
            'isWaitlisted'           => $isWaitlisted,
            'isCancelled'            => $isCancelled,
            'isRejected'             => $isRejected,
            'userRegData'            => $userRegData,
            'userAttendance'         => $userAttendance,
            'isRegOpen'              => $isRegOpen,
            'regOpenAt'              => $regOpenAt,
            'regCloseAt'             => $regCloseAt,
            'isPresensiOpen'         => $isPresensiOpen,
            'attOpenAt'              => $attOpenAt,
            'attCloseAt'             => $attCloseAt,
            'relatedEvents'          => $relatedEvents,
            'shareUrl'               => site_url('event/' . $event['slug']),
            'isSelfPacedOpen'        => $isSelfPacedOpen,
            'selfPaced'              => $selfPaced,
            'assessmentConfig'       => $assessmentConfig,
            'rundownItems'           => $rundownItems,
            'isMeeting'              => $isMeeting,
            'meetingAccessType'      => $meetingAccessType,
            'meetingUnlocked'        => $meetingUnlocked,
            'meetingInvMatch'        => $meetingInvMatch,
            'needsUninvitedModal'    => $needsUninvitedModal,
            'uninvitedModalErr'      => $uninvitedModalErr,
            'guestModalErr'          => $guestModalErr,
            'activeQrToken'          => $activeQrToken,
            'allowExternalGuest'     => $allowExternalGuest,
            'guestCheckinReady'      => $guestCheckinReady,
            'guestCheckinReceipt'    => $guestCheckinReceipt,
            'hasExtendedRegClose'    => $hasExtendedRegClose,
            'meetingAccessMethod'    => $meetingAccessMethod,
            'meetingInviteCount'     => $meetingInviteCount,
        ]);
    }

    /**
     * Evaluasi apakah pendaftaran masih dibuka secara sistem berdasarkan
     * registration_open_at, registration_close_at, status, dan self-paced.
     * CATATAN PENTING: Waktu pelaksanaan acara (start_at / end_at) bersifat informasional
     * pada detail acara dan TIDAK memblokir pendaftaran bila masa pendaftaran masih buka.
     *
     * @return array{0: bool, 1: string|null} [isRegOpen, closedReasonMessage]
     */
    private function computeRegistrationWindowState(array $event, bool $isSelfPacedActive = false): array
    {
        $status = strtolower((string) ($event['status'] ?? 'draft'));
        if (in_array($status, ['cancelled', 'draft', 'archived'], true)) {
            $label = ($status === 'cancelled') ? 'telah dibatalkan' : 'tidak dibuka untuk umum';
            return [false, "Pendaftaran tidak dapat diproses karena kegiatan ini {$label}."];
        }

        if ($isSelfPacedActive) {
            return [true, null];
        }

        if ($status === 'full' && empty($event['waitlist_enabled'])) {
            return [false, 'Mohon maaf, kuota peserta telah penuh dan waitlist tidak dibuka.'];
        }

        $now        = time();
        $regOpenAt  = ! empty($event['registration_open_at']) ? strtotime((string) $event['registration_open_at']) : null;
        $regCloseAt = ! empty($event['registration_close_at']) ? strtotime((string) $event['registration_close_at']) : null;

        if ($regOpenAt !== null && $now < $regOpenAt) {
            return [false, 'Pendaftaran event ini belum dibuka.'];
        }
        if ($regCloseAt !== null && $now > $regCloseAt) {
            return [false, 'Pendaftaran event ini sudah ditutup.'];
        }

        // Status coming_soon tanpa registration_open_at berarti belum dibuka oleh admin
        if ($status === 'coming_soon' && $regOpenAt === null) {
            return [false, 'Pendaftaran event ini belum dibuka.'];
        }

        // Jika status marked finished dan admin tidak menetapkan registration_close_at di masa depan, anggap selesai
        if ($status === 'finished' && $regCloseAt === null) {
            return [false, 'Pendaftaran kegiatan ini telah ditutup.'];
        }

        return [true, null];
    }

    private function resolveRegistrationEligibility(array $event): array
    {
        $assessmentConfig  = (new \App\Services\EventAssessmentService())->getAssessmentConfig((int) $event['id']);
        $selfPaced         = $assessmentConfig['self_paced'] ?? [];
        $isSelfPacedActive = ! empty($selfPaced['enabled']) && strtotime($event['end_at']) < time()
            && (empty($selfPaced['extended_until']) || strtotime($selfPaced['extended_until']) >= time());

        [$isOpen, $closedMsg] = $this->computeRegistrationWindowState($event, $isSelfPacedActive);
        if (! $isOpen) {
            return [false, $closedMsg ?? 'Pendaftaran event ini sudah ditutup.'];
        }

        return [$isSelfPacedActive, null];
    }

    /**
     * Handle user event registration
     */
    public function register(string $slug)
    {
        $userId = (int) session()->get('user_id');
        if ($userId < 1 || session()->get('isLoggedIn') !== true) {
            session()->set('redirect_url', site_url('event/' . $slug));
            return redirect()->to(route_to('dashboard.auth.login'))->with('error', 'Silakan masuk ke akun Anda terlebih dahulu untuk mendaftar kegiatan ini.');
        }

        $event = $this->db->table('events')
            ->where(['slug' => $slug, 'deleted_at' => null])
            ->whereIn('visibility', ['public', 'internal'])
            ->whereIn('status', ['coming_soon', 'open_registration', 'full', 'finished'])
            ->get()
            ->getRowArray();
        if (! $event) {
            throw PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
        }

        if (\App\Services\Communication\MeetingService::isMeeting($event)) {
            return redirect()->to(site_url('event/' . $slug))
                ->with('info', 'Agenda Rapat Kedinasan menggunakan tombol Masuk Rapat atau Kode/QR Rapat.');
        }

        // H-3: Cegah pendaftaran jika event dibatalkan, draft, atau diarsipkan
        if (in_array(($event['status'] ?? ''), ['cancelled', 'draft', 'archived'], true)) {
            $statusLabel = ($event['status'] === 'cancelled') ? 'telah dibatalkan' : 'tidak dibuka untuk umum';
            return redirect()->back()->with('error', "Pendaftaran tidak dapat diproses karena kegiatan ini {$statusLabel}.");
        }

        [$isSelfPacedActive, $windowError] = $this->resolveRegistrationEligibility($event);
        if ($windowError !== null) {
            return redirect()->back()->with('error', $windowError);
        }

        $now = date('Y-m-d H:i:s');
        $this->db->transStart();
        $lockedEvent = $this->db->query('SELECT id, capacity, waitlist_enabled FROM events WHERE id = ? FOR UPDATE', [$event['id']])->getRowArray();
        $existing    = $this->db->table('event_registrations')->where(['event_id' => $event['id'], 'user_id' => $userId])->get()->getRowArray();
        if ($existing && ($existing['status'] ?? '') !== 'cancelled') {
            $this->db->transRollback();
            $msgDup = ($existing['status'] ?? '') === 'rejected'
                ? 'Pendaftaran Anda sebelumnya pada kegiatan ini berstatus ditolak oleh panitia.'
                : 'Anda sudah terdaftar pada kegiatan ini.';
            return redirect()->back()->with('error', $msgDup);
        }

        // M-1: Check capacity & waitlist under transaction
        $currentCount = $this->db->table('event_registrations')->where('event_id', $event['id'])->whereIn('status', \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW)->countAllResults();
        $capacity     = (int) ($lockedEvent['capacity'] ?? $event['capacity'] ?? 0);
        if ($capacity > 0 && $currentCount >= $capacity) {
            if (empty($lockedEvent['waitlist_enabled'] ?? $event['waitlist_enabled'])) {
                $this->db->transRollback();
                return redirect()->back()->with('error', 'Mohon maaf, kuota peserta telah terpenuhi dan antrian waitlist tidak dibuka untuk kegiatan ini.');
            }
            $status = 'waitlisted'; // H-2: Gunakan 'waitlisted' sesuai database check constraint
        } else {
            $status = 'registered';
        }

        if ($existing && ($existing['status'] ?? '') === 'cancelled') {
            $this->db->table('event_registrations')->where('id', (int) $existing['id'])->update([
                'status' => $status, 'registered_at' => $now, 'cancelled_at' => null, 'promoted_at' => null, 'status_reason' => 're_registered', 'updated_at' => $now,
            ]);
            $newRegId = (string) $existing['id'];
        } else {
            $this->db->table('event_registrations')->insert([
                'event_id' => $event['id'], 'user_id' => $userId, 'status' => $status, 'registered_at' => $now, 'created_at' => $now, 'updated_at' => $now,
            ]);
            $newRegId = (string) $this->db->insertID();
        }

        // M-8: Audit log terpadu dalam alur transaksi pendaftaran event
        try {
            $this->auditService->log($userId, 'event.registered', 'event_registration', $newRegId, null, ['event_id' => $event['id'], 'event_title' => $event['title'], 'status' => $status]);
        } catch (\Throwable $e) {
            log_message('warning', 'Event registration audit log error: {message}', ['message' => $e->getMessage()]);
        }

        $this->db->transComplete();

        if (! $this->db->transStatus()) {
            return redirect()->back()->with('error', 'Gagal memproses pendaftaran event. Silakan coba kembali.');
        }

        // Sinkronisasi status kuota ('full') bila pendaftar baru mengisi kursi terakhir
        if ($capacity > 0 && $status === 'registered' && ($currentCount + 1) >= $capacity) {
            try {
                (new \App\Services\Communication\CommunicationService())->reconcileEventCapacityAndWaitlist((int) $event['id']);
            } catch (\Throwable) {
            }
        }

        // Kirim notifikasi personal ke peserta & shared ke panitia/operator event
        try {
            $userRow = $this->db->table('users')->where('id', $userId)->get()->getRowArray();
            $userName = $userRow['name'] ?? 'Peserta';
            $notifService = new \App\Services\NotificationService($this->db);

            $notifService->send(
                $userId,
                'event_registered',
                'Pendaftaran Event Terkonfirmasi',
                "Selamat! Pendaftaran Anda pada kegiatan '{$event['title']}' telah berhasil.",
                [
                    'event_id' => (int) $event['id'],
                    'url'      => site_url('workspace/peserta/event-saya'),
                ]
            );

            $notifService->sendShared(
                'shared:event:' . $event['id'],
                'event_registration_submitted',
                'Pendaftaran Peserta Event Baru',
                "Peserta {$userName} telah mendaftar pada kegiatan '{$event['title']}'.",
                [
                    'event_id'        => (int) $event['id'],
                    'registration_id' => $newRegId,
                    'user_id'         => $userId,
                    'url'             => route_to('workspace.admin.events.detail', (int) $event['id']) . '?tab=peserta',
                ],
                $userId
            );
        } catch (\Throwable) {
        }

        $postQrCheckinUrl = (string) session()->get('post_register_checkin_url_' . $event['id']);
        if ($postQrCheckinUrl !== '' && $status === 'registered') {
            session()->remove('post_register_checkin_url_' . $event['id']);
            return redirect()->to($postQrCheckinUrl)
                ->with('success', 'Pendaftaran berhasil! Melanjutkan ke proses check-in presensi QR...');
        }

        if ($isSelfPacedActive && $status === 'registered') {
            return redirect()->to(site_url('workspace/peserta/event-saya/' . $event['slug']))
                ->with('success', 'Pendaftaran berhasil! Anda kini terdaftar pada Mode Pembelajaran Mandiri. Simak rekaman sesi dan selesaikan kuis untuk klaim E-Sertifikat resmi.');
        }

        $msg = ($status === 'waitlisted')
            ? 'Kuota utama telah terpenuhi. Anda otomatis tercatat dalam antrian tunggu (waitlist) resmi.'
            : 'Selamat! Pendaftaran Anda berhasil dikonfirmasi. Simpan jadwal pada kalender Anda.';

        return redirect()->back()->with('message', $msg);
    }

    /**
     * Smart QR & Link Check-in Presensi Kegiatan.
     * URL: /event/{slug}/presensi?code={code}
     */
    public function checkinByQr(string $slug)
    {
        $code      = trim((string) ($this->request->getGet('code') ?? ''));
        $targetUrl = site_url('event/' . rawurlencode($slug) . '/presensi' . ($code !== '' ? '?code=' . urlencode($code) : ''));

        // 1. Cek Login: jika belum login, simpan target check-in & arahkan ke halaman login
        $userId = (int) session()->get('user_id');
        if ($userId < 1 || session()->get('isLoggedIn') !== true) {
            session()->set('redirect_url', $targetUrl);
            return redirect()->to(route_to('dashboard.auth.login'))
                ->with('message', 'Silakan masuk ke akun Anda terlebih dahulu. Setelah masuk, sistem otomatis memeriksa pendaftaran dan mencatat kehadiran Anda.');
        }

        // 2. Query Event (publik/internal/restricted & bukan draft/cancelled/archived; keanggotaan diverifikasi di langkah 3)
        $event = $this->db->table('events')
            ->where('slug', $slug)
            ->whereIn('visibility', ['public', 'internal', 'restricted'])
            ->where('deleted_at IS NULL')
            ->get()
            ->getRowArray();

        if (! $event || in_array(($event['status'] ?? ''), ['draft', 'cancelled', 'archived'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kegiatan tidak ditemukan atau tidak aktif.');
        }

        if (\App\Services\Communication\MeetingService::isMeeting($event)) {
            $rawTok   = trim((string) ($this->request->getGet('token') ?? ''));
            $rawCd    = trim((string) ($code ?? ''));
            $token    = $rawTok !== '' ? $rawTok : $rawCd;
            $meetingSvc = new \App\Services\Communication\MeetingService($this->db);
            $evVis    = strtolower((string) ($event['visibility'] ?? 'public'));
            $isByCode = false;
            if ($token !== '' && str_starts_with(strtoupper($token), 'RPT-') && $meetingSvc->verifyMeetingCode($event, $token)) {
                $meetingSvc->markMeetingUnlocked($event);
                $isByCode = true;
            }
            $hasQr = ! $isByCode && $token !== '' && $meetingSvc->verifyQrToken($event, $token);
            if ($hasQr) {
                $meetingSvc->markMeetingUnlocked($event);
            }
            if ($evVis === 'restricted') {
                $isActiveReg = $this->db->table('event_registrations')
                    ->where(['event_id' => (int) $event['id'], 'user_id' => $userId])
                    ->whereNotIn('status', ['cancelled', 'rejected', 'no_show'])
                    ->countAllResults() > 0;
                $isInv = ! empty($meetingSvc->matchUserInvitation((int) $event['id'], $userId)['matched']);
                if (! $isActiveReg && ! $isInv && ! $hasQr && ! $isByCode) {
                    throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Agenda rapat bersifat terbatas dan memerlukan undangan atau QR resmi.');
                }
            }
            return $this->processMeetingAccessFlow($event, $hasQr ? 'qr' : ($isByCode ? 'code' : 'open'), $hasQr ? $token : '');
        }

        $eventId = (int) $event['id'];

        // 3. Cek Status Peserta Event terlebih dahulu:
        //    - Belum terdaftar / dibatalkan / ditolak -> redirect ke detail event landing page untuk daftar
        //    - Waitlist / pending -> redirect ke halaman status peserta event
        $reg = $this->db->table('event_registrations')
            ->where('event_id', $eventId)
            ->where('user_id', $userId)
            ->get()
            ->getRowArray();

        $participantStatusUrl = site_url('workspace/peserta/event-saya/' . $slug);
        $landingDetailUrl     = site_url('event/' . $slug);

        if (! $reg) {
            session()->set('post_register_checkin_url_' . $eventId, $targetUrl);
            return redirect()->to($landingDetailUrl)
                ->with('error', 'Anda belum terdaftar pada kegiatan "' . $event['title'] . '". Silakan klik Daftar Event terlebih dahulu.');
        }

        $regStatusLower = strtolower(trim((string) ($reg['status'] ?? '')));
        if (in_array($regStatusLower, \App\Services\Communication\EventRegistrationStatus::PENDING_RAW, true)) {
            return redirect()->to($participantStatusUrl)
                ->with('error', 'Status pendaftaran Anda masih Waitlist (Menunggu Persetujuan Panitia), sehingga presensi belum dapat dicatat.');
        }

        if (! in_array($regStatusLower, \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW, true)) {
            session()->set('post_register_checkin_url_' . $eventId, $targetUrl);
            $statusMsg = match ($regStatusLower) {
                'cancelled' => 'Pendaftaran Anda pada kegiatan ini sebelumnya dibatalkan. Silakan daftar ulang pada halaman event.',
                'rejected'  => 'Pendaftaran Anda sebelumnya belum disetujui. Silakan periksa detail event pada halaman berikut.',
                default     => 'Anda belum terdaftar aktif pada kegiatan "' . $event['title'] . '". Silakan mendaftar terlebih dahulu.',
            };
            return redirect()->to($landingDetailUrl)->with('error', $statusMsg);
        }

        // 4. Validasi Jendela Waktu Presensi (wajib sedang dibuka) -> arahkan ke status peserta event jika gagal
        $nowTs   = time();
        $openAt  = ! empty($event['attendance_open_at']) ? strtotime((string) $event['attendance_open_at']) : null;
        $closeAt = ! empty($event['attendance_close_at']) ? strtotime((string) $event['attendance_close_at']) : null;
        if ($openAt === null || $openAt > $nowTs) {
            return redirect()->to($participantStatusUrl)
                ->with('error', 'Sesi presensi kegiatan ini belum dibuka oleh panitia.');
        }
        if ($closeAt !== null && $closeAt <= $nowTs) {
            return redirect()->to($participantStatusUrl)
                ->with('error', 'Sesi presensi untuk kegiatan ini sudah ditutup.');
        }

        // 5. Validasi Wajib Kode Presensi (fail-closed)
        $expectedCode = trim((string) ($event['attendance_code'] ?? ''));
        if ($expectedCode === '' || $code === '' || ! hash_equals(strtoupper($expectedCode), strtoupper($code))) {
            return redirect()->to($participantStatusUrl)
                ->with('error', 'Kode presensi QR tidak valid atau tidak disertakan. Silakan scan QR resmi atau masukkan kode presensi melalui halaman ini.');
        }

        // 6. Atomic Upsert Presensi Kehadiran dalam Transaksi Database
        $now   = date('Y-m-d H:i:s');
        $regId = (int) $reg['id'];

        $existingAtt = $this->db->table('attendances')
            ->where('event_registration_id', $regId)
            ->get()
            ->getRowArray();

        if ($existingAtt && in_array(strtolower((string) ($existingAtt['status'] ?? '')), ['present', 'hadir'], true)) {
            return redirect()->to($participantStatusUrl)
                ->with('info', 'Kehadiran Anda pada kegiatan "' . $event['title'] . '" sebelumnya sudah tercatat (Hadir).');
        }

        $this->db->transBegin();
        $attendanceId = 0;
        try {
            if ($existingAtt) {
                $this->db->table('attendances')
                    ->where('id', $existingAtt['id'])
                    ->update([
                        'status'      => 'present',
                        'recorded_by' => $userId,
                        'recorded_at' => $now,
                        'notes'       => 'Hadir via Smart QR Check-in',
                        'updated_at'  => $now,
                    ]);
                $attendanceId = (int) $existingAtt['id'];
            } else {
                $this->db->table('attendances')->insert([
                    'event_registration_id' => $regId,
                    'status'                => 'present',
                    'recorded_by'           => $userId,
                    'recorded_at'           => $now,
                    'notes'                 => 'Hadir via Smart QR Check-in',
                    'created_at'            => $now,
                    'updated_at'            => $now,
                ]);
                $attendanceId = (int) $this->db->insertID();
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return redirect()->to($participantStatusUrl)
                ->with('error', 'Terjadi kesalahan pencatatan presensi: ' . $e->getMessage());
        }

        try {
            $this->auditService->log($userId, 'attendance.checkin_qr', 'attendances', 'event_registration', $regId, ['event_id' => $eventId]);
            (new \App\Services\NotificationService($this->db))->send(
                $userId,
                'event_attendance_confirmed',
                'Presensi Event Terkonfirmasi',
                "Presensi kehadiran Anda pada kegiatan '{$event['title']}' berhasil dicatat via QR dengan status Hadir.",
                [
                    'event_id'        => $eventId,
                    'registration_id' => $regId,
                    'attendance_id'   => $attendanceId,
                    'url'             => site_url('workspace/peserta/presensi-saya'),
                ]
            );
        } catch (\Throwable) {
        }

        return redirect()->to($participantStatusUrl)
            ->with('success', 'Presensi berhasil! Kehadiran Anda pada kegiatan "' . $event['title'] . '" telah tercatat secara resmi.')
            ->with('ws_status_modal', [
                'type'    => 'success',
                'title'   => 'Check-In QR Berhasil!',
                'message' => 'Kehadiran Anda pada agenda "' . $event['title'] . '" telah tercatat secara resmi.',
                'badge'   => 'Hadir (QR)',
            ]);
    }

    /**
     * Pintu masuk QR Code Rapat Kedinasan (/event/{slug}/masuk?token=...).
     * Scan QR langsung melewati input kode rapat dan mencatat kehadiran sekaligus.
     */
    public function enterMeeting(string $slug)
    {
        $token     = trim((string) ($this->request->getGet('token') ?? ''));
        $targetUrl = site_url('event/' . rawurlencode($slug) . '/masuk' . ($token !== '' ? '?token=' . urlencode($token) : ''));

        $event = $this->db->table('events')
            ->where('slug', $slug)
            ->where('deleted_at IS NULL')
            ->get()
            ->getRowArray();

        if (! $event || in_array(($event['status'] ?? ''), ['draft', 'cancelled', 'archived'], true)) {
            throw PageNotFoundException::forPageNotFound('Agenda rapat tidak ditemukan atau belum aktif.');
        }

        $meetingSvc   = new \App\Services\Communication\MeetingService($this->db);
        $accessType   = strtolower(trim((string) ($event['meeting_access_type'] ?? 'open')));
        $visibility   = strtolower(trim((string) ($event['visibility'] ?? 'public')));
        $eventId      = (int) $event['id'];
        $assessmentCfg = (new \App\Services\EventAssessmentService())->getAssessmentConfig($eventId);
        $allowGuest   = \App\Services\Communication\MeetingService::allowsExternalGuestSelfCheckIn($event, $assessmentCfg);

        $userId = (int) session()->get('user_id');
        if ($userId < 1 || session()->get('isLoggedIn') !== true) {
            $hasValidQrGuest = $token !== '' && $meetingSvc->verifyQrToken($event, $token);
            if ($hasValidQrGuest) {
                $meetingSvc->markMeetingUnlocked($event);
                session()->set('pending_meeting_unlock_' . $eventId, $meetingSvc->credentialDigest($event));
            }
            if ($visibility !== 'internal' && $allowGuest && ($accessType === 'open' || $hasValidQrGuest || $meetingSvc->isMeetingSessionUnlocked($event))) {
                $redirDest = site_url('event/' . rawurlencode($slug) . ($token !== '' ? '?token=' . urlencode($token) : ''));
                return redirect()->to($redirDest)
                    ->with('meeting_guest_checkin_ready_' . $eventId, true)
                    ->with('meeting_qr_token_' . $eventId, $token);
            }
            session()->set('redirect_url', $targetUrl);
            return redirect()->to(route_to('dashboard.auth.login'))
                ->with('message', 'Silakan masuk ke akun Anda terlebih dahulu. Sistem akan otomatis memverifikasi daftar undangan dan mencatat kehadiran rapat Anda.');
        }

        $pendingDigest = session()->get('pending_meeting_unlock_' . $eventId);
        $method        = $token !== '' ? 'qr' : 'open';
        if (is_string($pendingDigest) && $pendingDigest !== '' && hash_equals($meetingSvc->credentialDigest($event), $pendingDigest)) {
            $meetingSvc->markMeetingUnlocked($event);
            session()->remove('pending_meeting_unlock_' . $eventId);
            if ($method === 'open') {
                $method = 'code';
            }
        }

        if ($visibility === 'restricted') {
            $hasActiveReg = $this->db->table('event_registrations')
                ->where(['event_id' => $eventId, 'user_id' => $userId])
                ->whereNotIn('status', ['cancelled', 'rejected', 'no_show'])
                ->countAllResults() > 0;
            $hasMatchInv = ! empty($meetingSvc->matchUserInvitation($eventId, $userId)['matched']);
            $hasValidQr  = $token !== '' && $meetingSvc->verifyQrToken($event, $token);
            $hasUnlock   = $meetingSvc->isMeetingSessionUnlocked($event);
            if (! $hasActiveReg && ! $hasMatchInv && ! $hasValidQr && ! ($accessType === 'closed' && $hasUnlock)) {
                throw PageNotFoundException::forPageNotFound('Agenda rapat bersifat terbatas dan memerlukan undangan, Kode Rapat, atau QR resmi.');
            }
        }

        $hasExtendedRegClose = ! empty($event['registration_close_at']) && ($regCloseTsM = strtotime((string) $event['registration_close_at'])) !== false && $regCloseTsM >= time();
        if (strtolower((string) ($event['status'] ?? '')) === 'finished' && ! $hasExtendedRegClose) {
            return redirect()->to(site_url('event/' . $slug))
                ->with('error', 'Agenda rapat ini telah dinyatakan selesai oleh penyelenggara sehingga akses masuk baru ditutup.');
        }

        return $this->processMeetingAccessFlow($event, $method, $token);
    }

    /**
     * Memproses submit Kode Rapat Tertutup atau Formulir Kepesertaan Non-Undangan (/event/{slug}/masuk).
     */
    public function submitMeetingEntry(string $slug)
    {
        $event = $this->db->table('events')
            ->where('slug', $slug)
            ->where('deleted_at IS NULL')
            ->get()
            ->getRowArray();

        if (! $event || in_array(($event['status'] ?? ''), ['draft', 'cancelled', 'archived'], true)) {
            throw PageNotFoundException::forPageNotFound('Agenda rapat tidak ditemukan atau belum aktif.');
        }

        $hasExtendedRegCloseSub = ! empty($event['registration_close_at']) && ($regCloseTsSub = strtotime((string) $event['registration_close_at'])) !== false && $regCloseTsSub >= time();
        if (strtolower((string) ($event['status'] ?? '')) === 'finished' && ! $hasExtendedRegCloseSub) {
            return redirect()->to(site_url('event/' . $slug))
                ->with('error', 'Agenda rapat ini telah dinyatakan selesai oleh penyelenggara sehingga akses masuk baru ditutup.');
        }

        $meetingSvc    = new \App\Services\Communication\MeetingService($this->db);
        $accessType    = strtolower(trim((string) ($event['meeting_access_type'] ?? 'open')));
        $visibility    = strtolower(trim((string) ($event['visibility'] ?? 'public')));
        $rawCode       = trim((string) ($this->request->getPost('meeting_code') ?? ''));
        $token         = trim((string) ($this->request->getPost('qr_token') ?? ''));
        $userId        = (int) session()->get('user_id');
        $eventId       = (int) $event['id'];
        $assessmentCfg = (new \App\Services\EventAssessmentService())->getAssessmentConfig($eventId);
        $allowGuest    = \App\Services\Communication\MeetingService::allowsExternalGuestSelfCheckIn($event, $assessmentCfg);

        if ($userId < 1 || session()->get('isLoggedIn') !== true) {
            if ($this->request->getPost('guest_checkin_submit') === '1') {
                if ($visibility === 'internal' || ! $allowGuest) {
                    return redirect()->to(site_url('event/' . $slug))
                        ->with('error', 'Self check-in tamu non-akun tidak diaktifkan untuk agenda ini. Silakan masuk menggunakan akun BEGAWI.');
                }
                $guestQrValid   = $token !== '' && $meetingSvc->verifyQrToken($event, $token);
                $guestUnlocked  = $accessType === 'open' || $guestQrValid || $meetingSvc->isMeetingSessionUnlocked($event)
                    || ($accessType === 'closed' && $rawCode !== '' && $meetingSvc->verifyMeetingCode($event, $rawCode));
                if (! $guestUnlocked) {
                    return redirect()->to(site_url('event/' . $slug) . '#evt-registration-box')
                        ->with('error', 'Sesi verifikasi Rapat Tertutup tidak valid. Masukkan Kode Rapat atau pindai QR Code terlebih dahulu.');
                }
                if ($visibility === 'restricted' && ! $guestQrValid && ! $meetingSvc->isMeetingSessionUnlocked($event) && $rawCode === '') {
                    throw PageNotFoundException::forPageNotFound('Agenda rapat bersifat terbatas dan memerlukan undangan atau QR resmi.');
                }
                $guestThrottler = \Config\Services::throttler();
                if (! $guestThrottler->check('guest_self_checkin_' . $eventId . '_' . md5($this->request->getIPAddress()), 12, 60)) {
                    return redirect()->to(site_url('event/' . $slug))
                        ->with('error', 'Terlalu banyak percobaan check-in tamu. Harap tunggu 1 menit.');
                }
                $gName = trim((string) ($this->request->getPost('guest_name') ?? ''));
                $gInst = trim((string) ($this->request->getPost('attendance_institution') ?? ''));
                $gPos  = trim((string) ($this->request->getPost('attendance_position') ?? ''));
                if ($gName === '' || $gInst === '') {
                    return redirect()->to(site_url('event/' . rawurlencode($slug) . ($token !== '' ? '?token=' . urlencode($token) : '')))
                        ->withInput()
                        ->with('meeting_guest_checkin_ready_' . $eventId, true)
                        ->with('meeting_qr_token_' . $eventId, $token)
                        ->with('meeting_guest_error_' . $eventId, 'Nama lengkap dan Instansi/Lembaga wajib diisi.');
                }
                if (empty($event['allow_uninvited_access'])) {
                    $manRows = $this->db->table('meeting_invitations')
                        ->where(['event_id' => $eventId, 'target_type' => 'manual'])
                        ->get()->getResultArray();
                    $needleG = mb_strtolower($gName);
                    $foundG  = false;
                    foreach ($manRows as $mr) {
                        if (mb_strtolower(trim((string) ($mr['manual_name'] ?? ''))) === $needleG) {
                            $foundG = true;
                            break;
                        }
                    }
                    if (! $foundG && ! empty($manRows)) {
                        return redirect()->to(site_url('event/' . rawurlencode($slug) . ($token !== '' ? '?token=' . urlencode($token) : '')))
                            ->withInput()
                            ->with('meeting_guest_checkin_ready_' . $eventId, true)
                            ->with('meeting_qr_token_' . $eventId, $token)
                            ->with('meeting_guest_error_' . $eventId, 'Rapat ini hanya menerima peserta pada daftar undangan resmi.');
                    }
                }
                try {
                    $gMethod = $guestQrValid ? 'qr_guest' : ($accessType === 'closed' ? 'code_guest' : 'open_guest');
                    $gRegId  = $meetingSvc->addManualGuestParticipant($eventId, [
                        'guest_name'             => $gName,
                        'attendance_institution' => $gInst,
                        'attendance_position'    => $gPos,
                        'guest_identifier'       => (string) ($this->request->getPost('guest_identifier') ?? ''),
                        'guest_phone'            => (string) ($this->request->getPost('guest_phone') ?? ''),
                        'guest_email'            => (string) ($this->request->getPost('guest_email') ?? ''),
                        'participation_reason'   => (string) ($this->request->getPost('participation_reason') ?? ''),
                        'attendance_status'      => 'present',
                    ], null, $gMethod);
                    $savedGRow = $this->db->table('event_registrations')->where('id', $gRegId)->get()->getRowArray();
                    session()->setFlashdata('guest_checkin_receipt_' . $eventId, [
                        'name'              => $gName,
                        'institution'       => $gInst,
                        'position'          => $gPos,
                        'invitation_status' => (string) ($savedGRow['invitation_status'] ?? 'uninvited'),
                        'recorded_at'       => date('H:i') . ' WIB',
                    ]);
                    return redirect()->to(site_url('event/' . rawurlencode($slug)))
                        ->with('success', 'Kehadiran Anda sebagai Tamu Eksternal atas nama "' . $gName . '" telah dicatat resmi.');
                } catch (\Throwable $e) {
                    return redirect()->to(site_url('event/' . rawurlencode($slug)))
                        ->withInput()
                        ->with('meeting_guest_checkin_ready_' . $eventId, true)
                        ->with('meeting_guest_error_' . $eventId, $e->getMessage());
                }
            }

            if ($accessType === 'closed' && $rawCode !== '') {
                $guestThrottler = \Config\Services::throttler();
                $guestKey       = 'meeting_code_guest_' . $eventId . '_' . md5($this->request->getIPAddress());
                if (! $guestThrottler->check($guestKey, 10, 60)) {
                    return redirect()->to(site_url('event/' . $slug) . '#evt-registration-box')
                        ->with('error', 'Terlalu banyak percobaan Kode Rapat. Harap tunggu 1 menit.');
                }
                if ($meetingSvc->verifyMeetingCode($event, $rawCode)) {
                    $meetingSvc->markMeetingUnlocked($event);
                    session()->set('pending_meeting_unlock_' . $eventId, $meetingSvc->credentialDigest($event));
                    if ($visibility !== 'internal' && $allowGuest) {
                        return redirect()->to(site_url('event/' . rawurlencode($slug)))
                            ->with('meeting_guest_checkin_ready_' . $eventId, true)
                            ->with('info', 'Kode Rapat valid! Pilih masuk menggunakan akun BEGAWI atau isi presensi Tamu Eksternal.');
                    }
                    session()->set('redirect_url', site_url('event/' . rawurlencode($slug) . '/masuk'));
                    return redirect()->to(route_to('dashboard.auth.login'))
                        ->with('message', 'Kode rapat valid. Silakan masuk ke akun Anda agar sistem langsung mencatat kehadiran.');
                }
                return redirect()->to(site_url('event/' . $slug) . '#evt-registration-box')
                    ->withInput()
                    ->with('error', 'Kode Rapat tidak sesuai. Periksa kembali kode dari penyelenggara.');
            }
            session()->set('redirect_url', site_url('event/' . $slug . '/masuk' . ($token !== '' ? '?token=' . urlencode($token) : '')));
            return redirect()->to(route_to('dashboard.auth.login'))
                ->with('message', 'Silakan masuk ke akun Anda untuk melanjutkan verifikasi peserta rapat.');
        }

        $pendingDigest = session()->get('pending_meeting_unlock_' . (int) $event['id']);
        if (is_string($pendingDigest) && $pendingDigest !== '' && hash_equals($meetingSvc->credentialDigest($event), $pendingDigest)) {
            $meetingSvc->markMeetingUnlocked($event);
            session()->remove('pending_meeting_unlock_' . (int) $event['id']);
        }

        $hasValidQr   = $token !== '' && $meetingSvc->verifyQrToken($event, $token);
        if ($hasValidQr) {
            $meetingSvc->markMeetingUnlocked($event);
        }
        $hasActiveRegEntry = $this->db->table('event_registrations')
            ->where(['event_id' => $eventId, 'user_id' => $userId])
            ->whereNotIn('status', ['cancelled', 'rejected', 'no_show'])
            ->countAllResults() > 0;
        $isUnlocked   = $accessType === 'open' || $hasValidQr || $hasActiveRegEntry || $meetingSvc->isMeetingSessionUnlocked($event);

        if ($accessType === 'closed' && ! $isUnlocked) {
            $throttler   = \Config\Services::throttler();
            $throttleKey = 'meeting_code_' . $userId . '_' . md5($this->request->getIPAddress());
            if (! $throttler->check($throttleKey, 10, 60)) {
                return redirect()->to(site_url('event/' . $slug) . '#evt-registration-box')
                    ->with('error', 'Terlalu banyak percobaan Kode Rapat. Harap tunggu 1 menit.');
            }
            if (! $meetingSvc->verifyMeetingCode($event, $rawCode)) {
                return redirect()->to(site_url('event/' . $slug) . '#evt-registration-box')
                    ->withInput()
                    ->with('error', 'Kode Rapat tidak sesuai. Periksa kembali kode dari penyelenggara atau pindai QR Code rapat.');
            }
            $meetingSvc->markMeetingUnlocked($event);
        }

        if ($visibility === 'restricted') {
            $hasActiveReg = $hasActiveRegEntry;
            $hasMatchInv  = ! empty($meetingSvc->matchUserInvitation($eventId, $userId)['matched']);
            $authEvPub    = new \App\Services\Identity\AuthorizationService();
            $isEvPubAdmin = $authEvPub->isFullAdmin() || $authEvPub->canAccessWorkspaceModule('events');
            if (! $hasActiveReg && ! $hasMatchInv && ! $hasValidQr && ! $isEvPubAdmin) {
                throw PageNotFoundException::forPageNotFound('Agenda rapat bersifat terbatas dan memerlukan undangan atau QR resmi.');
            }
        }

        $uninvitedData = [];
        $reason        = trim((string) ($this->request->getPost('participation_reason') ?? ''));
        if ($reason !== '' || $this->request->getPost('uninvited_submit')) {
            if ($reason === '') {
                return redirect()->to(site_url('event/' . $slug))
                    ->withInput()
                    ->with('meeting_needs_uninvited_' . $eventId, true)
                    ->with('meeting_qr_token_' . $eventId, $token)
                    ->with('meeting_uninvited_error_' . $eventId, 'Mohon lengkapi alasan keikutsertaan Anda sebelum masuk ke ruang rapat.');
            }
            $uninvitedData = [
                'representation_type'    => (string) ($this->request->getPost('representation_type') ?: 'additional'),
                'attendance_institution' => (string) ($this->request->getPost('attendance_institution') ?: ''),
                'attendance_position'    => (string) ($this->request->getPost('attendance_position') ?: ''),
                'participation_reason'   => $reason,
                'participant_note'       => (string) ($this->request->getPost('participant_note') ?: ''),
            ];
        }

        $method = $hasValidQr ? 'qr' : ($accessType === 'closed' ? 'code' : 'open');
        return $this->processMeetingAccessFlow($event, $method, $token, $uninvitedData);
    }

    private function processMeetingAccessFlow(array $event, string $method, string $token = '', array $uninvitedData = [])
    {
        $userId     = (int) session()->get('user_id');
        $eventId    = (int) $event['id'];
        $meetingSvc = new \App\Services\Communication\MeetingService($this->db);
        $accessType = strtolower(trim((string) ($event['meeting_access_type'] ?? 'open')));

        // Jika datang lewat QR URL (/masuk?token=...) maka token wajib sah
        if ($method === 'qr') {
            if ($token === '' || ! $meetingSvc->verifyQrToken($event, $token)) {
                // Jika rapat terbuka boleh lanjut, jika rapat tertutup minta kode rapat
                if ($accessType === 'closed') {
                    return redirect()->to(site_url('event/' . $event['slug']))
                        ->with('error', 'Token QR Code rapat tidak valid atau sudah diperbarui. Silakan masukkan Kode Rapat terbaru.');
                }
            } else {
                $meetingSvc->markMeetingUnlocked($event);
            }
        } elseif ($accessType === 'closed' && ! $meetingSvc->isMeetingSessionUnlocked($event)) {
            $hasPreReg = $this->db->table('event_registrations')
                ->where(['event_id' => $eventId, 'user_id' => $userId])
                ->whereNotIn('status', ['cancelled', 'rejected', 'no_show'])
                ->countAllResults() > 0;
            if (! $hasPreReg) {
                return redirect()->to(site_url('event/' . $event['slug']))
                    ->with('error', 'Rapat ini bersifat tertutup. Masukkan Kode Rapat atau pindai QR Code rapat.');
            }
        }

        $result = $meetingSvc->enterMeeting($event, $userId, $method, $uninvitedData);

        if (($result['status'] ?? '') === 'needs_uninvited_form') {
            session()->setFlashdata('meeting_needs_uninvited_' . $eventId, true);
            session()->setFlashdata('meeting_access_method_' . $eventId, $method);
            session()->setFlashdata('meeting_qr_token_' . $eventId, $token);
            return redirect()->to(site_url('event/' . $event['slug']));
        }
        if (($result['status'] ?? '') !== 'entered') {
            return redirect()->to(site_url('event/' . $event['slug']))
                ->with('error', (string) ($result['message'] ?? 'Akses masuk rapat tidak dapat diproses.'));
        }

        $invStat = (string) ($result['invitation_status'] ?? 'general');
        $badgeLabel = match ($invStat) {
            'invited_user' => 'Undangan Resmi (Individu)',
            'invited_opd'  => 'Undangan Resmi (OPD)',
            'uninvited'    => 'Peserta Tambahan (Non-Undangan)',
            default        => 'Hadir Rapat',
        };

        return redirect()->to(site_url('workspace/peserta/event-saya/' . $event['slug']))
            ->with('success', 'Selamat datang! Keikutsertaan dan kehadiran Anda pada "' . $event['title'] . '" telah dicatat otomatis.')
            ->with('ws_status_modal', [
                'type'    => 'success',
                'title'   => 'Berhasil Masuk Ruang Rapat!',
                'message' => 'Kehadiran Anda pada "' . $event['title'] . '" tercatat resmi dengan status: ' . $badgeLabel . '.',
                'badge'   => $badgeLabel,
            ]);
    }

    private function formatTypeLabel(string $type): string
    {
        return \App\Services\Communication\MeetingService::formatTypeLabel($type);
    }

    private function formatModeLabel(string $mode): string
    {
        return match (strtolower($mode)) {
            'online'  => 'Daring (Online)',
            'offline' => 'Tatap Muka (Luring)',
            'hybrid'  => 'Hybrid (Luring & Daring)',
            default   => ucfirst($mode),
        };
    }

    private function formatStatusLabel(string $status, bool $isPast, bool $isRegOpen = false, bool $isSelfPaced = false, ?string $regOpenAt = null, ?string $regCloseAt = null): string
    {
        $st = strtolower(trim($status));
        if ($st === 'cancelled') {
            return 'Dibatalkan';
        }
        if ($st === 'draft') {
            return 'Draf (Belum Dibuka)';
        }
        if ($isPast) {
            if ($isSelfPaced) {
                return 'Pembelajaran Mandiri';
            }
            return $isRegOpen ? 'Acara Selesai · Pendaftaran Buka' : 'Selesai';
        }
        if ($isRegOpen) {
            return $st === 'full' ? 'Kuota Penuh (Waitlist)' : 'Pendaftaran Dibuka';
        }
        $regCloseTs = ! empty($regCloseAt) ? strtotime($regCloseAt) : null;
        if ($regCloseTs !== null && $regCloseTs < time()) {
            return 'Pendaftaran Ditutup';
        }
        return match ($st) {
            'open_registration', 'published' => 'Pendaftaran Dibuka',
            'coming_soon'                    => 'Segera Dibuka',
            'full'                           => 'Kuota Penuh',
            'finished'                       => 'Selesai',
            default                          => 'Terjadwal',
        };
    }

    /**
     * Terapkan filter katalog event publik (dipakai bersama oleh mode Katalog & Kalender).
     */
    private function applyCatalogFilters($builder, string $type, string $mode, string $timeline, string $keyword, string $now, array $selfPacedIds = [], string $category = ''): void
    {
        if (in_array($category, ['event', 'rapat'], true)) {
            $builder->where('e.event_category', $category);
        }
        if ($type !== '') {
            $builder->where('e.type', $type);
        }

        if ($mode !== '') {
            $builder->where('e.mode', $mode);
        }

        if ($timeline === 'upcoming') {
            $builder->where('e.end_at >=', $now);
        } elseif ($timeline === 'past') {
            $builder->where('e.end_at <', $now);
        } elseif ($timeline === 'self_paced') {
            $builder->whereIn('e.id', $selfPacedIds !== [] ? $selfPacedIds : [0]);
        } elseif ($timeline === 'open') {
            $this->applyOpenRegistrationFilter($builder, 'e.', $now, $selfPacedIds);
        }

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('e.title', $keyword)
                ->orGroupStart()
                    ->groupStart()
                        ->where('e.event_category !=', 'rapat')
                        ->orWhere('e.meeting_access_type !=', 'closed')
                    ->groupEnd()
                    ->groupStart()
                        ->like('e.summary', $keyword)
                        ->orLike('e.description', $keyword)
                        ->orLike('e.location', $keyword)
                    ->groupEnd()
                ->groupEnd()
                ->groupEnd();
        }
    }

    /**
     * Predicate SQL pendaftaran terbuka yang identik dengan computeRegistrationWindowState() + self-paced aktif.
     */
    private function applyOpenRegistrationFilter($builder, string $prefix, string $now, array $selfPacedIds = []): void
    {
        $builder->whereIn($prefix . 'status', ['coming_soon', 'open_registration', 'full', 'finished'])
            ->groupStart();

        if ($selfPacedIds !== []) {
            $builder->whereIn($prefix . 'id', $selfPacedIds)->orGroupStart();
        }

        $builder->groupStart()
                ->where($prefix . 'status !=', 'coming_soon')
                ->orWhere($prefix . 'registration_open_at IS NOT NULL', null, false)
            ->groupEnd()
            ->groupStart()
                ->where($prefix . 'status !=', 'full')
                ->orWhere($prefix . 'waitlist_enabled', 1)
            ->groupEnd()
            ->groupStart()
                ->where($prefix . 'status !=', 'finished')
                ->orWhere($prefix . 'registration_close_at IS NOT NULL', null, false)
            ->groupEnd()
            ->groupStart()
                ->where($prefix . 'registration_open_at IS NULL', null, false)
                ->orWhere($prefix . 'registration_open_at <=', $now)
            ->groupEnd()
            ->groupStart()
                ->where($prefix . 'registration_close_at IS NULL', null, false)
                ->orWhere($prefix . 'registration_close_at >=', $now)
            ->groupEnd();

        if ($selfPacedIds !== []) {
            $builder->groupEnd();
        }

        $builder->groupEnd();
    }

    /**
     * Ambil ID event publik lampau yang sedang membuka Pembelajaran Mandiri.
     *
     * @return int[]
     */
    private function getPublicSelfPacedIds(string $now): array
    {
        $pastPublic = $this->db->table('events e')
            ->select('e.id, e.end_at')
            ->where('e.deleted_at', null)
            ->where('e.visibility', 'public')
            ->whereIn('e.status', ['coming_soon', 'open_registration', 'full', 'finished'])
            ->where('e.end_at <', $now)
            ->get()->getResultArray();

        return array_keys($this->resolveSelfPacedActiveMap($pastPublic));
    }

    /**
     * Deteksi batch status Pembelajaran Mandiri aktif pada kumpulan event lampau (tanpa query N+1).
     *
     * @return array<int, bool>
     */
    private function resolveSelfPacedActiveMap(array $rows): array
    {
        return (new \App\Services\EventAssessmentService())->resolveSelfPacedActiveMap($rows);
    }

    private function formatShortMonthId(int $ts): string
    {
        return match ((int) date('n', $ts)) {
            1  => 'Jan',
            2  => 'Feb',
            3  => 'Mar',
            4  => 'Apr',
            5  => 'Mei',
            6  => 'Jun',
            7  => 'Jul',
            8  => 'Agu',
            9  => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
            default => date('M', $ts),
        };
    }

    /**
     * Unduh file undangan kalender (.ics) resmi WIB/UTC.
     */
    public function downloadIcs(string $slug)
    {
        $isLoggedIn = (bool) (session()->get('isLoggedIn') || session()->get('logged_in') || (int) session()->get('user_id') > 0);
        $event      = $this->db->table('events e')
            ->where('e.slug', $slug)
            ->where('e.deleted_at', null)
            ->whereIn('e.status', ['coming_soon', 'open_registration', 'full', 'finished', 'cancelled'])
            ->get()
            ->getRowArray();

        if (! $event) {
            throw PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
        }

        $visibility = strtolower(trim((string) ($event['visibility'] ?? 'public')));
        $userId     = (int) session()->get('user_id');
        if ($visibility === 'internal' && ! $isLoggedIn) {
            session()->set('redirect_url', site_url('event/' . $slug));
            return redirect()->to(route_to('dashboard.auth.login'))
                ->with('error', 'Silakan masuk terlebih dahulu untuk mengunduh jadwal event internal ini.');
        }
        $isMeetingIcs      = \App\Services\Communication\MeetingService::isMeeting($event);
        $meetingAccessIcs  = strtolower(trim((string) ($event['meeting_access_type'] ?? 'open')));
        $qrTokenIcs        = trim((string) ($this->request->getGet('token') ?? ''));
        $isRegisteredIcs   = ($isLoggedIn && $userId > 0) && $this->db->table('event_registrations')
            ->where(['event_id' => (int) $event['id'], 'user_id' => $userId])
            ->whereIn('status', \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW)
            ->countAllResults() > 0;
        $meetingSvc        = new \App\Services\Communication\MeetingService($this->db);
        $hasTokenIcs       = $isMeetingIcs && $qrTokenIcs !== '' && $meetingSvc->verifyQrToken($event, $qrTokenIcs);
        $hasMatchInvIcs    = $isMeetingIcs && $isLoggedIn && $userId > 0 && ! empty($meetingSvc->matchUserInvitation((int) $event['id'], $userId)['matched']);
        $isUnlockedIcs     = $isMeetingIcs && $meetingSvc->isMeetingSessionUnlocked($event);
        $authIcs           = new \App\Services\Identity\AuthorizationService();
        $isEvAdminIcs      = $isLoggedIn && ($authIcs->isFullAdmin() || $authIcs->canAccessWorkspaceModule('events'));

        if ($visibility === 'restricted') {
            $hasAnyRestrictedAccess = $isRegisteredIcs || $hasMatchInvIcs || $hasTokenIcs || $isUnlockedIcs || $isEvAdminIcs;
            if (! $hasAnyRestrictedAccess) {
                throw PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
            }
        }
        if (! in_array($visibility, ['public', 'internal', 'restricted'], true)) {
            throw PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
        }
        $isClosedLockedIcs = $isMeetingIcs
            && $meetingAccessIcs === 'closed'
            && ! $isRegisteredIcs
            && ! $hasTokenIcs
            && ! $meetingSvc->isMeetingSessionUnlocked($event);

        $assessmentSvc = new \App\Services\EventAssessmentService();
        $assCfg        = $assessmentSvc->getAssessmentConfig((int) $event['id']);
        $platformMeta  = \App\Services\EventAssessmentService::resolveMeetingPlatformMeta($assCfg, $event['meeting_url'] ?? null);

        $startTs = ! empty($event['start_at']) ? strtotime((string) $event['start_at']) : time();
        $endTs   = ! empty($event['end_at']) ? strtotime((string) $event['end_at']) : ($startTs + 3600);
        $escapeIcs = static function (string $txt): string {
            $txt = str_replace(['\\', ';', ','], ['\\\\', '\;', '\,'], $txt);
            return str_replace(["\r\n", "\r", "\n"], "\\n", $txt);
        };

        $summary  = $escapeIcs((string) ($event['title'] ?? 'Event PBJ BegawiPengadaan'));
        $descRaw  = $isClosedLockedIcs
            ? 'Agenda rapat kedinasan tertutup. Verifikasi Kode Rapat atau pindai QR Undangan di portal untuk membuka rincian pembahasan.'
            : trim((string) ($event['summary'] ?: strip_tags((string) ($event['description'] ?? ''))));
        $eventUrl = site_url('event/' . $event['slug']);
        $desc     = $escapeIcs(($descRaw !== '' ? $descRaw . "\n\n" : '') . 'Info & Pendaftaran: ' . $eventUrl);
        $loc      = $isClosedLockedIcs
            ? $escapeIcs('Lokasi / Ruang Rapat Dilindungi (Rapat Tertutup)')
            : $escapeIcs((string) ($event['location'] ?: (($event['mode'] ?? '') === 'online' ? ($platformMeta['noun'] ?? 'Daring (Online)') : 'Pemerintah Provinsi Lampung')));
        $uidHost  = parse_url(base_url(), PHP_URL_HOST) ?: 'begawipengadaan.lampungprov.go.id';
        $uid      = 'event-' . (int) $event['id'] . '@' . $uidHost;

        $icsLines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//BegawiPengadaan//Event Kalender PBJ//ID',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:' . $uid,
            'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DTSTART:' . gmdate('Ymd\THis\Z', $startTs),
            'DTEND:' . gmdate('Ymd\THis\Z', $endTs),
            'SUMMARY:' . $summary,
            'DESCRIPTION:' . $desc,
            'LOCATION:' . $loc,
            'URL:' . $eventUrl,
        ];
        if (strtolower((string) ($event['status'] ?? '')) === 'cancelled') {
            $icsLines[] = 'STATUS:CANCELLED';
        }
        $icsLines[] = 'END:VEVENT';
        $icsLines[] = 'END:VCALENDAR';
        $icsLines[] = '';
        $ics = implode("\r\n", $icsLines);

        $safeSlug = preg_replace('/[^a-zA-Z0-9_-]/', '-', (string) $event['slug']) ?: 'event';
        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->setHeader('Content-Disposition', 'attachment; filename="agenda-' . $safeSlug . '.ics"')
            ->setBody($ics);
    }

    private function resolveEventCoverUrl(?int $fileId, ?string $coverPath): ?string
    {
        $coverPath = trim((string) $coverPath);
        if ($coverPath !== '') {
            if (str_starts_with($coverPath, 'http://') || str_starts_with($coverPath, 'https://')) {
                return $coverPath;
            }
            $rel = ltrim($coverPath, '/');
            if (is_file(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel))) {
                return base_url($rel);
            }
        }
        if ($fileId !== null && $fileId > 0) {
            return site_url('file/' . $fileId);
        }
        return $coverPath !== '' ? base_url(ltrim($coverPath, '/')) : null;
    }

    private function formatShortDateId(int $ts): string
    {
        return date('d', $ts) . ' ' . $this->formatShortMonthId($ts) . ' ' . date('Y', $ts);
    }
}
