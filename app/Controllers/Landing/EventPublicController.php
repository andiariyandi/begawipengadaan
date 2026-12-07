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
        $type     = trim((string) ($this->request->getGet('tipe') ?: $this->request->getGet('type') ?: ''));
        $mode     = trim((string) ($this->request->getGet('mode') ?: ''));
        $timeline = trim((string) ($this->request->getGet('timeline') ?: ''));
        $page     = max(1, (int) ($this->request->getGet('page') ?: 1));
        $perPage  = 16;

        if ($viewMode === 'upcoming' && empty($timeline)) {
            $timeline = 'upcoming';
        }

        $now = date('Y-m-d H:i:s');

        // Base builder for events
        $builder = $this->db->table('events e')
            ->select('e.*, COALESCE(u.name, u.username, "Biro PBJ Setda Lampung") AS creator_name, fa.path AS cover_path')
            ->join('users u', 'u.id = e.created_by', 'left')
            ->join('file_assets fa', 'fa.id = e.cover_file_id', 'left');
        PublicVisibilityGuard::applyPublicEvents($builder, 'e');
        $this->applyCatalogFilters($builder, $type, $mode, $timeline, $keyword, $now);

        // Count total matching items
        $countBuilder = clone $builder;
        $totalItems   = (int) $countBuilder->countAllResults(false);
        $totalPages   = max(1, (int) ceil($totalItems / $perPage));
        $currentPage  = min($page, $totalPages);
        $offset       = ($currentPage - 1) * $perPage;

        // Sorting: item unggulan No. 1 terlebih dahulu, lalu urut berdasarkan tanggal terbaru
        $builder->orderBy('e.is_featured', 'DESC')
            ->orderBy('CASE WHEN e.is_featured = 1 THEN COALESCE(e.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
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
                ->whereIn('status', ['registered', 'attended', 'confirmed', 'promoted'])
                ->groupBy('event_id')
                ->get()->getResultArray();
            foreach ($regRows as $r) {
                $regCountMap[(int) $r['event_id']] = (int) $r['total'];
            }
        }

        $selfPacedMap = $this->resolveSelfPacedActiveMap($rawItems);

        // Format event items
        $items = array_map(function ($row) use ($now, $regCountMap, $selfPacedMap) {
            $start = ! empty($row['start_at']) ? strtotime($row['start_at']) : time();
            $end   = ! empty($row['end_at']) ? strtotime($row['end_at']) : $start;

            $regCount = $regCountMap[(int) $row['id']] ?? 0;

            $capacity     = (int) ($row['capacity'] ?? 0);
            $isUnlimited  = ($capacity <= 0);
            $remaining    = $isUnlimited ? null : max(0, $capacity - $regCount);
            $isPast       = strtotime($row['end_at']) < strtotime($now);
            $isSelfPaced  = ! empty($selfPacedMap[(int) $row['id']]);
            [$isRegOpen]  = $this->computeRegistrationWindowState($row, $isSelfPaced);

            return [
                'id'                    => (int) $row['id'],
                'title'                 => $row['title'],
                'slug'                  => $row['slug'],
                'type'                  => $row['type'],
                'type_label'            => $this->formatTypeLabel($row['type']),
                'mode'                  => $row['mode'],
                'mode_label'            => $this->formatModeLabel($row['mode']),
                'status'                => $row['status'],
                'status_label'          => $this->formatStatusLabel($row['status'], $isPast, $isRegOpen, $isSelfPaced),
                'summary'               => $row['summary'] ?: mb_strimwidth(strip_tags((string) $row['description']), 0, 150, '...'),
                'description'           => $row['description'],
                'start_at'              => $row['start_at'],
                'end_at'                => $row['end_at'],
                'start_date'            => $this->formatShortDateId($start),
                'start_day'             => date('d', $start),
                'start_month'           => $this->formatShortMonthId($start),
                'start_year'            => date('Y', $start),
                'time_range'            => date('H:i', $start) . ' - ' . date('H:i', $end) . ' WIB',
                'location'              => $row['location'] ?: ($row['mode'] === 'online' ? 'Daring via Zoom / Platform Online' : 'Bandar Lampung'),
                'meeting_url'           => $row['meeting_url'] ?? '',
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
                'cover_url'             => ! empty($row['cover_file_id']) ? site_url('file/' . (int) $row['cover_file_id']) : (! empty($row['cover_path']) ? (str_starts_with($row['cover_path'], 'http') ? $row['cover_path'] : base_url($row['cover_path'])) : null),
            ];
        }, $rawItems);

        // Featured Slider Events (respect spotlight_mode & spotlight_limit settings)
        $sliderEvents = [];
        $spotlightMode  = (string) (setting('event.spotlight_mode') ?? 'all');
        $spotlightLimit = (int) (setting('event.spotlight_limit') ?? 5);
        if ($spotlightLimit < 3) {
            $spotlightLimit = 3;
        } elseif ($spotlightLimit > 15) {
            $spotlightLimit = 15;
        }
        if ($currentPage === 1 && empty($keyword) && empty($type) && empty($mode)) {
            $selectCols = 'e.*, COALESCE(u.name, u.username, "Biro PBJ Setda Lampung") AS creator_name, fa.path AS cover_path';

            // 1. Priority 1: Manual active slider events (carousel_enabled = 1)
            $manualBuilder = $this->db->table('events e')
                ->select($selectCols)
                ->join('users u', 'u.id = e.created_by', 'left')
                ->join('file_assets fa', 'fa.id = e.cover_file_id', 'left');
            PublicVisibilityGuard::applyPublicEvents($manualBuilder, 'e');
            $manualBuilder->where('e.carousel_enabled', 1);

            if ($spotlightMode === 'upcoming') {
                $manualBuilder->where('e.end_at >=', $now);
            } elseif ($spotlightMode !== 'all' && ! empty($spotlightMode) && $spotlightMode !== 'featured') {
                $manualBuilder->where('e.type', $spotlightMode);
            }

            $manualEvents = $manualBuilder
                ->orderBy('CASE WHEN e.carousel_order IS NULL THEN 9999 ELSE e.carousel_order END', 'ASC', false)
                ->orderBy('e.id', 'DESC')
                ->limit($spotlightLimit)
                ->get()->getResultArray();

            $sliderRaw = $manualEvents;

            // 2. Priority 2: Fill remaining quota with newest events according to mode
            if (count($sliderRaw) < $spotlightLimit) {
                $remaining = $spotlightLimit - count($sliderRaw);
                $usedIds   = array_column($sliderRaw, 'id');

                $fillerBuilder = $this->db->table('events e')
                    ->select($selectCols)
                    ->join('users u', 'u.id = e.created_by', 'left')
                    ->join('file_assets fa', 'fa.id = e.cover_file_id', 'left');
                PublicVisibilityGuard::applyPublicEvents($fillerBuilder, 'e');

                if (! empty($usedIds)) {
                    $fillerBuilder->whereNotIn('e.id', $usedIds);
                }

                if ($spotlightMode === 'upcoming') {
                    $fillerBuilder->where('e.end_at >=', $now);
                } elseif ($spotlightMode !== 'all' && ! empty($spotlightMode) && $spotlightMode !== 'featured') {
                    $fillerBuilder->where('e.type', $spotlightMode);
                }

                $fillerEvents = $fillerBuilder
                    ->orderBy('CASE WHEN e.status = "open_registration" THEN 0 WHEN e.status = "coming_soon" THEN 1 ELSE 2 END', 'ASC', false)
                    ->orderBy('e.start_at', 'ASC')
                    ->orderBy('e.id', 'DESC')
                    ->limit($remaining)
                    ->get()->getResultArray();

                $sliderRaw = array_merge($sliderRaw, $fillerEvents);
            }

            // Fallback to all published events if specific filter returned empty
            if (empty($sliderRaw) && ! empty($rawItems)) {
                $sliderRaw = array_slice($rawItems, 0, min($spotlightLimit, count($rawItems)));
            }

            // Batch pre-fetch slider registration counts (Eliminates N+1 loop)
            $sliderIds = array_column($sliderRaw, 'id');
            $sliderRegMap = [];
            if (! empty($sliderIds)) {
                $sRows = $this->db->table('event_registrations')
                    ->select('event_id, COUNT(id) AS total')
                    ->whereIn('event_id', $sliderIds)
                    ->whereIn('status', ['registered', 'attended', 'confirmed', 'promoted'])
                    ->groupBy('event_id')
                    ->get()->getResultArray();
                foreach ($sRows as $sr) {
                    $sliderRegMap[(int) $sr['event_id']] = (int) $sr['total'];
                }
            }

            $sliderSelfPacedMap = $this->resolveSelfPacedActiveMap($sliderRaw);

            $sliderEvents = array_map(function ($row) use ($now, $sliderRegMap, $sliderSelfPacedMap) {
                $start = ! empty($row['start_at']) ? strtotime($row['start_at']) : time();
                $end   = ! empty($row['end_at']) ? strtotime($row['end_at']) : $start;

                $regCount = $sliderRegMap[(int) $row['id']] ?? 0;

                $capacity     = (int) ($row['capacity'] ?? 0);
                $isUnlimited  = ($capacity <= 0);
                $remaining    = $isUnlimited ? null : max(0, $capacity - $regCount);
                $isPast       = strtotime($row['end_at']) < strtotime($now);
                $isSelfPaced  = ! empty($sliderSelfPacedMap[(int) $row['id']]);
                [$isRegOpen]  = $this->computeRegistrationWindowState($row, $isSelfPaced);

                $coverUrl = null;
                if (! empty($row['cover_file_id'])) {
                    $coverUrl = site_url('file/' . (int) $row['cover_file_id']);
                } elseif (! empty($row['cover_path'])) {
                    $coverUrl = str_starts_with($row['cover_path'], 'http') ? $row['cover_path'] : base_url($row['cover_path']);
                }

                return [
                    'id'                    => (int) $row['id'],
                    'title'                 => $row['title'],
                    'slug'                  => $row['slug'],
                    'type'                  => $row['type'],
                    'type_label'            => $this->formatTypeLabel($row['type']),
                    'mode'                  => $row['mode'],
                    'mode_label'            => $this->formatModeLabel($row['mode']),
                    'status'                => $row['status'],
                    'status_label'          => $this->formatStatusLabel($row['status'], $isPast, $isRegOpen, $isSelfPaced),
                    'summary'               => $row['summary'] ?: mb_strimwidth(strip_tags((string) $row['description']), 0, 150, '...'),
                    'description'           => $row['description'],
                    'start_at'              => $row['start_at'],
                    'end_at'                => $row['end_at'],
                    'start_date'            => $this->formatShortDateId($start),
                    'start_day'             => date('d', $start),
                    'start_month'           => $this->formatShortMonthId($start),
                    'start_year'            => date('Y', $start),
                    'time_range'            => date('H:i', $start) . ' - ' . date('H:i', $end) . ' WIB',
                    'location'              => $row['location'] ?: ($row['mode'] === 'online' ? 'Daring via Zoom / Platform Online' : 'Bandar Lampung'),
                    'meeting_url'           => $row['meeting_url'] ?? '',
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
                    'cover_url'             => $coverUrl,
                ];
            }, $sliderRaw);
        }

        $spotlightEvent = ! empty($sliderEvents) ? $sliderEvents[0] : null;

        // Live KPI Metrics (strictly authentic database counts, zero dummy data)
        $stats = [
            'total_events'      => (int) $this->db->table('events')->where('deleted_at', null)->where('visibility', 'public')->whereIn('status', ['coming_soon', 'open_registration', 'full', 'finished'])->countAllResults(),
            'upcoming_events'   => (int) $this->db->table('events')->where('deleted_at', null)->where('visibility', 'public')->whereIn('status', ['coming_soon', 'open_registration', 'full'])->where('end_at >=', $now)->countAllResults(),
            'open_registration' => (int) $this->db->table('events')
                ->where('deleted_at', null)
                ->where('visibility', 'public')
                ->groupStart()
                    ->where('status', 'open_registration')
                    ->orGroupStart()
                        ->whereIn('status', ['coming_soon', 'finished'])
                        ->where('registration_close_at IS NOT NULL', null, false)
                        ->where('registration_close_at >=', $now)
                    ->groupEnd()
                ->groupEnd()
                ->groupStart()
                    ->where('registration_open_at IS NULL', null, false)
                    ->orWhere('registration_open_at <=', $now)
                ->groupEnd()
                ->groupStart()
                    ->where('registration_close_at IS NULL', null, false)
                    ->orWhere('registration_close_at >=', $now)
                ->groupEnd()
                ->countAllResults(),
            'total_attendees'   => (int) $this->db->table('event_registrations er')->join('events ev', 'ev.id = er.event_id')->where('ev.deleted_at', null)->where('ev.visibility', 'public')->whereIn('er.status', ['registered', 'attended', 'confirmed', 'promoted'])->countAllResults(),
        ];

        // Type counts for all 8 supported dashboard event types (Optimized via 1 GROUP BY query)
        $allEventTypes = ['webinar', 'bimtek', 'workshop', 'sosialisasi', 'seminar', 'pelatihan', 'rakor', 'klinik'];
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

        // Upcoming Top 3 Events for Sidebar
        $upcomingSidebar = $this->db->table('events e')
            ->select('e.title, e.slug, e.start_at, e.mode, e.type, e.location, e.certificate_enabled')
            ->where('e.deleted_at', null)
            ->where('e.visibility', 'public')
            ->whereIn('e.status', ['coming_soon', 'open_registration', 'full'])
            ->where('e.end_at >=', $now)
            ->orderBy('e.start_at', 'ASC')
            ->limit(3)
            ->get()->getResultArray();

        // Calendar grouped events for calendar tab view (respecting active filters)
        $calendarGrouped = [];
        if ($viewMode === 'calendar') {
            $calBuilder = $this->db->table('events e')
                ->select('e.id, e.title, e.slug, e.start_at, e.end_at, e.type, e.mode, e.location, e.status, e.capacity, e.waitlist_enabled, e.certificate_enabled, e.registration_open_at, e.registration_close_at');
            PublicVisibilityGuard::applyPublicEvents($calBuilder, 'e');
            $this->applyCatalogFilters($calBuilder, $type, $mode, $timeline, $keyword, $now);
            $allCalendarEvents = $calBuilder
                ->orderBy('e.start_at', 'ASC')
                ->get()->getResultArray();

            $calSelfPacedMap = $this->resolveSelfPacedActiveMap($allCalendarEvents);

            $idMonths = [
                'January' => 'Januari', 'February' => 'Februari', 'March' => 'Maret', 'April' => 'April',
                'May' => 'Mei', 'June' => 'Juni', 'July' => 'Juli', 'August' => 'Agustus',
                'September' => 'September', 'October' => 'Oktober', 'November' => 'November', 'December' => 'Desember',
            ];
            foreach ($allCalendarEvents as $ce) {
                $ceStartTs   = strtotime($ce['start_at']);
                $ceIsPast    = strtotime($ce['end_at']) < strtotime($now);
                $ceSelfPaced = ! empty($calSelfPacedMap[(int) $ce['id']]);
                [$ceRegOpen] = $this->computeRegistrationWindowState($ce, $ceSelfPaced);
                $ce['month_short']   = $this->formatShortMonthId($ceStartTs);
                $ce['type_label']    = $this->formatTypeLabel((string) $ce['type']);
                $ce['mode_label']    = $this->formatModeLabel((string) $ce['mode']);
                $ce['is_past']       = $ceIsPast;
                $ce['is_reg_open']   = $ceRegOpen;
                $ce['is_self_paced'] = $ceSelfPaced;
                $ce['status_label']  = $this->formatStatusLabel((string) $ce['status'], $ceIsPast, $ceRegOpen, $ceSelfPaced);

                $engMonth = date('F', $ceStartTs);
                $monthKey = ($idMonths[$engMonth] ?? $engMonth) . ' ' . date('Y', $ceStartTs);
                $calendarGrouped[$monthKey][] = $ce;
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
            'spotlightEvent'   => $spotlightEvent,
            'sliderEvents'     => $sliderEvents,
            'totalItems'       => $totalItems,
            'currentPage'      => $currentPage,
            'totalPages'       => $totalPages,
            'perPage'          => $perPage,
            'keyword'          => $keyword,
            'selectedType'     => $type,
            'selectedMode'     => $mode,
            'selectedTimeline' => $timeline,
            'stats'            => $stats,
            'typeCounts'       => $typeCounts,
            'upcomingSidebar'  => $upcomingSidebar,
            'calendarGrouped'  => $calendarGrouped,
        ]);
    }

    /**
     * Event Detail page with countdown, rundown, speaker info, and registration widget
     */
    public function detail(string $slug): string
    {
        $eventBuilder = $this->db->table('events e')
            ->select('e.*, COALESCE(u.name, u.username, "Biro Pengadaan Barang dan Jasa Provinsi Lampung") AS creator_name, fa.path AS cover_path')
            ->join('users u', 'u.id = e.created_by', 'left')
            ->join('file_assets fa', 'fa.id = e.cover_file_id', 'left')
            ->where('e.slug', $slug)
            ->where('e.visibility', 'public');
        PublicVisibilityGuard::applyPublicEvents($eventBuilder, 'e');
        $event = $eventBuilder->get()->getRowArray();

        if (! $event) {
            throw PageNotFoundException::forPageNotFound('Event atau agenda tidak ditemukan: ' . esc($slug));
        }

        $now       = time();
        $startTime = ! empty($event['start_at']) ? strtotime($event['start_at']) : $now;
        $endTime   = ! empty($event['end_at']) ? strtotime($event['end_at']) : $startTime;
        $isPast    = $endTime < $now;
        $isOngoing = ($startTime <= $now && $endTime >= $now);

        // Registration count
        $regCount = $this->db->table('event_registrations')
            ->where('event_id', $event['id'])
            ->whereIn('status', ['registered', 'attended', 'confirmed', 'promoted'])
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
        $regOpenAt  = ! empty($event['registration_open_at']) ? strtotime($event['registration_open_at']) : null;
        $regCloseAt = ! empty($event['registration_close_at']) ? strtotime($event['registration_close_at']) : null;
        [$isRegOpen] = $this->computeRegistrationWindowState($event, $isSelfPacedOpen);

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
            ->join('file_assets fa', 'fa.id = e.cover_file_id', 'left')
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
                ->join('file_assets fa', 'fa.id = e.cover_file_id', 'left')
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
            $relItem['cover_url']  = ! empty($relItem['cover_file_id'])
                ? site_url('file/' . (int) $relItem['cover_file_id'])
                : (! empty($relItem['cover_path']) ? (str_starts_with($relItem['cover_path'], 'http') ? $relItem['cover_path'] : base_url($relItem['cover_path'])) : null);
        }
        unset($relItem);

        // Safe resolution of event cover image
        $coverUrl = null;
        if (! empty($event['cover_file_id'])) {
            $coverUrl = site_url('file/' . (int) $event['cover_file_id']);
        } elseif (! empty($event['cover_path'])) {
            $coverUrl = str_starts_with($event['cover_path'], 'http') ? $event['cover_path'] : base_url($event['cover_path']);
        }

        return view('landing/pages/event_detail', [
            'title'           => $event['title'] . ' | Event PBJ Lampung',
            'metaDescription' => $event['summary'] ?: ('Jadwal dan pendaftaran resmi: ' . $event['title']),
            'pageTitle'       => 'Detail Event & Agenda',
            'event'           => $event,
            'coverUrl'        => $coverUrl,
            'typeLabel'       => $this->formatTypeLabel($event['type']),
            'modeLabel'       => $this->formatModeLabel($event['mode']),
            'statusLabel'     => $this->formatStatusLabel($event['status'], $isPast, $isRegOpen, $isSelfPacedOpen),
            'startTime'       => $startTime,
            'endTime'         => $endTime,
            'isPast'          => $isPast,
            'isOngoing'       => $isOngoing,
            'registeredCount' => $regCount,
            'capacity'        => $capacity,
            'isUnlimited'     => $isUnlimited,
            'remainingSeats'  => $remaining,
            'isRegistered'    => $isRegistered,
            'isWaitlisted'    => $isWaitlisted,
            'isCancelled'     => $isCancelled,
            'isRejected'      => $isRejected,
            'userRegData'     => $userRegData,
            'userAttendance'  => $userAttendance,
            'isRegOpen'       => $isRegOpen,
            'regOpenAt'       => $regOpenAt,
            'regCloseAt'      => $regCloseAt,
            'isPresensiOpen'  => $isPresensiOpen,
            'attOpenAt'       => $attOpenAt,
            'attCloseAt'      => $attCloseAt,
            'relatedEvents'   => $relatedEvents,
            'shareUrl'        => site_url('event/' . $event['slug']),
            'isSelfPacedOpen' => $isSelfPacedOpen,
            'selfPaced'       => $selfPaced,
            'assessmentConfig' => $assessmentConfig,
            'rundownItems'    => $rundownItems,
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
            return redirect()->to(site_url('masuk'))->with('error', 'Silakan masuk ke akun Anda terlebih dahulu untuk mendaftar kegiatan ini.');
        }

        $event = $this->db->table('events')->where(['slug' => $slug, 'visibility' => 'public', 'deleted_at' => null])->whereIn('status', ['coming_soon', 'open_registration', 'full', 'finished'])->get()->getRowArray();
        if (! $event) {
            throw PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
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
        $currentCount = $this->db->table('event_registrations')->where('event_id', $event['id'])->whereIn('status', ['registered', 'attended', 'confirmed', 'promoted'])->countAllResults();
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
                    'url'             => route_to('workspace.operator.events.participants', (string) $event['id']),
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
            return redirect()->to(site_url('dashboard/masuk'))
                ->with('message', 'Silakan masuk ke akun Anda terlebih dahulu. Setelah masuk, sistem otomatis memeriksa pendaftaran dan mencatat kehadiran Anda.');
        }

        // 2. Query Event (wajib publik/internal & bukan draft/cancelled)
        $event = $this->db->table('events')
            ->where('slug', $slug)
            ->whereIn('visibility', ['public', 'internal'])
            ->where('deleted_at IS NULL')
            ->get()
            ->getRowArray();

        if (! $event || in_array(($event['status'] ?? ''), ['draft', 'cancelled'], true)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kegiatan tidak ditemukan atau tidak aktif.');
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
                ->with('error', 'Anda belum terdaftar pada kegiatan "' . esc($event['title']) . '". Silakan klik Daftar Event terlebih dahulu.');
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
                default     => 'Anda belum terdaftar aktif pada kegiatan "' . esc($event['title']) . '". Silakan mendaftar terlebih dahulu.',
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

        $this->db->transBegin();
        try {
            $att = $this->db->table('attendances')
                ->where('event_registration_id', $regId)
                ->get()
                ->getRowArray();

            if ($att) {
                $this->db->table('attendances')
                    ->where('id', $att['id'])
                    ->update([
                        'status'      => 'present',
                        'recorded_by' => $userId,
                        'recorded_at' => $att['recorded_at'] ?? $now,
                        'notes'       => 'Hadir via Smart QR Check-in',
                        'updated_at'  => $now,
                    ]);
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
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return redirect()->to($participantStatusUrl)
                ->with('error', 'Terjadi kesalahan pencatatan presensi: ' . $e->getMessage());
        }

        try {
            $this->auditService->log($userId, 'attendance.checkin_qr', 'attendances', 'event_registration', $regId, ['event_id' => $eventId]);
        } catch (\Throwable) {
        }

        return redirect()->to($participantStatusUrl)
            ->with('success', 'Presensi berhasil! Kehadiran Anda pada kegiatan "' . esc($event['title']) . '" telah tercatat secara resmi.')
            ->with('ws_status_modal', [
                'type'    => 'success',
                'title'   => 'Check-In QR Berhasil!',
                'message' => 'Kehadiran Anda pada agenda <strong>' . esc($event['title']) . '</strong> telah tercatat secara resmi.',
                'badge'   => 'Hadir (QR)',
            ]);
    }

    private function formatTypeLabel(string $type): string
    {
        return match (strtolower($type)) {
            'webinar'     => 'Webinar',
            'bimtek'      => 'Bimtek',
            'workshop'    => 'Workshop',
            'sosialisasi' => 'Sosialisasi',
            'seminar'     => 'Seminar',
            'pelatihan'   => 'Pelatihan',
            'rakor'       => 'Rapat Koordinasi',
            'klinik'      => 'Klinik Pengadaan',
            default       => ucfirst($type),
        };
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

    private function formatStatusLabel(string $status, bool $isPast, bool $isRegOpen = false, bool $isSelfPaced = false): string
    {
        if ($isPast) {
            if ($isSelfPaced) {
                return 'Pembelajaran Mandiri';
            }
            return $isRegOpen ? 'Acara Selesai · Pendaftaran Buka' : 'Selesai';
        }
        return match (strtolower($status)) {
            'open_registration' => 'Pendaftaran Dibuka',
            'published'         => 'Pendaftaran Dibuka',
            'coming_soon'       => 'Segera Dibuka',
            'full'              => 'Kuota Penuh',
            'finished'          => $isRegOpen ? 'Acara Selesai · Pendaftaran Buka' : 'Selesai',
            'cancelled'         => 'Dibatalkan',
            'draft'             => 'Draf (Belum Dibuka)',
            default             => 'Terjadwal',
        };
    }

    /**
     * Terapkan filter katalog event publik (dipakai bersama oleh mode Katalog & Kalender).
     */
    private function applyCatalogFilters($builder, string $type, string $mode, string $timeline, string $keyword, string $now): void
    {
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
        } elseif ($timeline === 'open') {
            $builder->groupStart()
                ->where('e.status', 'open_registration')
                ->orGroupStart()
                    ->whereIn('e.status', ['coming_soon', 'finished'])
                    ->where('e.registration_close_at IS NOT NULL', null, false)
                    ->where('e.registration_close_at >=', $now)
                ->groupEnd()
            ->groupEnd()
            ->groupStart()
                ->where('e.registration_open_at IS NULL', null, false)
                ->orWhere('e.registration_open_at <=', $now)
            ->groupEnd()
            ->groupStart()
                ->where('e.registration_close_at IS NULL', null, false)
                ->orWhere('e.registration_close_at >=', $now)
            ->groupEnd();
        }

        if ($keyword !== '') {
            $builder->groupStart()
                ->like('e.title', $keyword)
                ->orLike('e.summary', $keyword)
                ->orLike('e.description', $keyword)
                ->orLike('e.location', $keyword)
                ->groupEnd();
        }
    }

    /**
     * Deteksi batch status Pembelajaran Mandiri aktif pada kumpulan event lampau (tanpa query N+1).
     *
     * @return array<int, bool>
     */
    private function resolveSelfPacedActiveMap(array $rows): array
    {
        $now = time();
        $pastIds = [];
        foreach ($rows as $r) {
            $id = (int) ($r['id'] ?? 0);
            $endTs = ! empty($r['end_at']) ? strtotime((string) $r['end_at']) : 0;
            if ($id > 0 && $endTs > 0 && $endTs < $now) {
                $pastIds[] = $id;
            }
        }
        if ($pastIds === []) {
            return [];
        }

        $activeMap = [];
        $assetRows = $this->db->table('file_assets')
            ->select('resource_id, metadata')
            ->where('resource_type', 'event_assessment')
            ->whereIn('resource_id', $pastIds)
            ->where('deleted_at IS NULL')
            ->orderBy('id', 'DESC')
            ->get()->getResultArray();

        $seenIds = [];
        foreach ($assetRows as $ar) {
            $eid = (int) ($ar['resource_id'] ?? 0);
            if ($eid <= 0 || isset($seenIds[$eid])) {
                continue;
            }
            $seenIds[$eid] = true;
            $parsed = is_string($ar['metadata']) ? json_decode($ar['metadata'], true) : $ar['metadata'];
            $sp = is_array($parsed) ? ($parsed['self_paced'] ?? []) : [];
            if (! empty($sp['enabled']) && (empty($sp['extended_until']) || strtotime((string) $sp['extended_until']) >= $now)) {
                $activeMap[$eid] = true;
            }
        }

        foreach ($pastIds as $eid) {
            if (isset($seenIds[$eid])) {
                continue;
            }
            $filePath = WRITEPATH . 'uploads/events/assessments/assessment_' . $eid . '.json';
            if (is_file($filePath)) {
                $parsed = json_decode((string) @file_get_contents($filePath), true);
                $sp = is_array($parsed) ? ($parsed['self_paced'] ?? []) : [];
                if (! empty($sp['enabled']) && (empty($sp['extended_until']) || strtotime((string) $sp['extended_until']) >= $now)) {
                    $activeMap[$eid] = true;
                }
            }
        }

        return $activeMap;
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

    private function formatShortDateId(int $ts): string
    {
        return date('d', $ts) . ' ' . $this->formatShortMonthId($ts) . ' ' . date('Y', $ts);
    }
}
