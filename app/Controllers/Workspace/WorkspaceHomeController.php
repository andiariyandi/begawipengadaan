<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;

class WorkspaceHomeController extends BaseController
{
    public function index()
    {
        $role = $this->workspaceRole();

        if ($role === 'super_administrator' || $role === 'administrator' || $role === 'admin') {
            return redirect()->to(route_to('workspace.admin.home'));
        }
        if ($role === 'trainer') {
            return redirect()->to(route_to('workspace.trainer.home'));
        }

        return $this->renderWorkspace('dashboard');
    }

    public function section(string $section)
    {
        return $this->renderWorkspace($section);
    }

    public function activity()
    {
        $userId = $this->userId();
        $role = $this->workspaceRole();
        $db = db_connect();

        $logs = $db->table('audit_logs')
            ->where('actor_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->limit(50)
            ->get()->getResultArray();

        return view('main/workspace/pages/aktivitas', [
            'title'          => 'Aktivitas Saya | Workspace BegawiPengadaan',
            'pageTitle'      => 'Aktivitas Saya',
            'breadcrumbTail' => [['label' => 'Aktivitas Saya']],
            'userName'       => (string) (session()->get('name') ?: 'Pengguna BegawiPengadaan'),
            'primaryRole'    => $role,
            'roleLabel'      => $this->roleLabel($role),
            'logs'           => $logs,
        ]);
    }

    /**
     * Endpoint API Command Palette (Ctrl + K) - Quick Spotlight Search.
     * Pencarian instan lintas navigasi, kelas pembelajaran, event & agenda, serta regulasi.
     */
    public function spotlightSearch()
    {
        $role = $this->workspaceRole();
        $q = trim((string) ($this->request->getGet('q') ?? ''));
        $db = db_connect();

        $categories = [];

        // 1. Navigasi & Menu Cepat berdasarkan Hak Akses Role
        $navShortcuts = [
            [
                'title'    => 'Dashboard Workspace',
                'subtitle' => 'Halaman utama ringkasan ruang kerja personal',
                'url'      => route_to('workspace.home'),
                'icon'     => 'fas fa-home',
                'badge'    => 'Umum',
                'roles'    => ['participant', 'trainer', 'administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Kelas Saya (Pembelajaran)',
                'subtitle' => 'Daftar seluruh kelas yang sedang aktif atau telah selesai',
                'url'      => route_to('workspace.participant.classes'),
                'icon'     => 'fas fa-book-reader',
                'badge'    => 'Peserta',
                'roles'    => ['participant', 'administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Katalog Arena Belajar PBJ',
                'subtitle' => 'Jelajahi dan daftar program pelatihan pengadaan barang/jasa',
                'url'      => site_url('arena-belajar'),
                'icon'     => 'fas fa-graduation-cap',
                'badge'    => 'Katalog',
                'roles'    => ['participant', 'trainer', 'administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Transkrip Nilai Akademik PBJ',
                'subtitle' => 'Rekapitulasi pencapaian nilai, kuis, tugas, dan sertifikat',
                'url'      => route_to('workspace.participant.classes'),
                'icon'     => 'fas fa-file-invoice',
                'badge'    => 'Nilai',
                'roles'    => ['participant', 'administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Event & Agenda PBJ Saya',
                'subtitle' => 'Webinar, Bimtek, dan Workshop PBJ terdaftar',
                'url'      => route_to('workspace.participant.events'),
                'icon'     => 'fas fa-calendar-check',
                'badge'    => 'Agenda',
                'roles'    => ['participant', 'administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Sertifikat Digital Saya',
                'subtitle' => 'Unduh dan cetak e-sertifikat ber-QR resmi Pemprov Lampung',
                'url'      => route_to('workspace.participant.certificates'),
                'icon'     => 'fas fa-award',
                'badge'    => 'Sertifikat',
                'roles'    => ['participant', 'administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Konsultasi & Helpdesk PBJ',
                'subtitle' => 'Layanan bantuan dua arah dengan tim Biro PBJ',
                'url'      => route_to('workspace.consultation.index'),
                'icon'     => 'fas fa-comments',
                'badge'    => 'Bantuan',
                'roles'    => ['participant', 'trainer', 'administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Profil & Pengaturan Akun',
                'subtitle' => 'Kelola identitas ASN, Penyedia, NIP/NIK, dan kata sandi',
                'url'      => route_to('workspace.profile.index'),
                'icon'     => 'fas fa-user-cog',
                'badge'    => 'Akun',
                'roles'    => ['participant', 'trainer', 'administrator', 'super_administrator'],
            ],
            // Trainer Shortcuts (khusus Pengajar)
            [
                'title'    => 'Ruang Pengajar / Kelas Diampu',
                'subtitle' => 'Manajemen materi, kuis, tugas, dan buku nilai kelas yang ditugaskan',
                'url'      => route_to('workspace.trainer.home'),
                'icon'     => 'fas fa-chalkboard-teacher',
                'badge'    => 'Trainer',
                'roles'    => ['trainer', 'instructor'],
            ],
            [
                'title'    => 'Buku Nilai Kelas (Gradebook Matrix)',
                'subtitle' => 'Rekapitulasi nilai dan ekspor CSV kelas bimbingan',
                'url'      => route_to('workspace.trainer.home'),
                'icon'     => 'fas fa-table',
                'badge'    => 'Trainer',
                'roles'    => ['trainer', 'instructor'],
            ],
            // Admin Manajemen Akses & Landing
            [
                'title'    => 'Manajemen Akses & Pengguna',
                'subtitle' => 'Kelola pengguna, verifikasi akun, perubahan profil, OPD & peran',
                'url'      => route_to('workspace.admin.access.users'),
                'icon'     => 'fas fa-users-cog',
                'badge'    => 'Administrator',
                'roles'    => ['administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Kelola Landing Page',
                'subtitle' => 'Atur slider hero, popup pengumuman, profil lembaga & banner portal',
                'url'      => route_to('workspace.admin.landing'),
                'icon'     => 'fas fa-globe-asia',
                'badge'    => 'Administrator',
                'roles'    => ['administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Kelola Sertifikat & Batch Progress',
                'subtitle' => 'Desain template PDF, penerbitan batch per kelas/event, dan arsip sertifikat',
                'url'      => route_to('workspace.admin.certificates'),
                'icon'     => 'fas fa-stamp',
                'badge'    => 'Administrator',
                'roles'    => ['administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Kelola Berita & Informasi PBJ',
                'subtitle' => 'Tulis artikel, atur berita headline slider, dan manajemen kategori landing',
                'url'      => route_to('workspace.admin.news'),
                'icon'     => 'fas fa-newspaper',
                'badge'    => 'Admin Berita',
                'roles'    => ['admin_berita', 'administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Kelola Arena Belajar PBJ',
                'subtitle' => 'Program, course, kelas & kurikulum pelatihan pengadaan',
                'url'      => route_to('workspace.admin.learning'),
                'icon'     => 'fas fa-graduation-cap',
                'badge'    => 'Admin Arena Belajar',
                'roles'    => ['admin_arenabelajar', 'administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Kelola Event & Agenda PBJ',
                'subtitle' => 'Kelola acara, rundown, materi, presensi QR, dan peserta event',
                'url'      => route_to('workspace.admin.events'),
                'icon'     => 'fas fa-calendar-alt',
                'badge'    => 'Admin Event',
                'roles'    => ['admin_event', 'administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Kelola Regulasi PBJ',
                'subtitle' => 'Manajemen dokumen regulasi, cover kategori, relasi silsilah & tahapan pengadaan',
                'url'      => route_to('workspace.admin.regulations'),
                'icon'     => 'fas fa-gavel',
                'badge'    => 'Admin Regulasi',
                'roles'    => ['admin_regulasi', 'administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Kelola Bunga Rampai PBJ',
                'subtitle' => 'Studio pengetahuan terpadu: artikel, studi kasus, FAQ, template dokumen & media visual',
                'url'      => route_to('workspace.admin.knowledge'),
                'icon'     => 'fas fa-book-reader',
                'badge'    => 'Admin Bunga Rampai',
                'roles'    => ['admin_bungarampai', 'admin_knowledge', 'administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Portal Regulasi & Tata Kelola PBJ',
                'subtitle' => 'Akses regulasi PBJ nasional, Lampung, SOP internal, dan salinan kerja konsolidasi',
                'url'      => route_to('workspace.regulations'),
                'icon'     => 'fas fa-balance-scale',
                'badge'    => 'Referensi PBJ',
                'roles'    => '*',
            ],
            // Executive Admin
            [
                'title'    => 'Pusat Kendali Eksekutif Workspace',
                'subtitle' => 'Executive health radar dan tata kelola ekosistem PBJ',
                'url'      => route_to('workspace.admin.home'),
                'icon'     => 'fas fa-crown',
                'badge'    => 'Eksekutif',
                'roles'    => ['administrator', 'super_administrator'],
            ],
            [
                'title'    => 'Dashboard Utama Administrasi (WowDash)',
                'subtitle' => 'Akses panel administrator penuh BegawiPengadaan',
                'url'      => route_to('dashboard.home'),
                'icon'     => 'fas fa-tachometer-alt',
                'badge'    => 'Admin',
                'roles'    => ['administrator', 'super_administrator'],
            ],
        ];

        // Saring menu navigasi berdasarkan seluruh peran sesi dan kata kunci
        $sessionRoles = array_map(static fn ($r): string => strtolower(trim((string) $r)), (array) session()->get('roles'));
        if (empty($sessionRoles)) {
            $sessionRoles = [$role];
        }
        if (in_array('admin', $sessionRoles, true)) {
            $sessionRoles[] = 'administrator';
        }
        $matchedNav = [];
        foreach ($navShortcuts as $item) {
            if ($item['roles'] !== '*' && empty(array_intersect($sessionRoles, (array) $item['roles']))) {
                continue;
            }
            if ($q !== '') {
                $match = (stripos($item['title'], $q) !== false)
                    || (stripos($item['subtitle'], $q) !== false)
                    || (stripos($item['badge'], $q) !== false);
                if (! $match) {
                    continue;
                }
            }
            $matchedNav[] = $item;
        }

        try {
            $uidSpot = (int) (session()->get('user_id') ?: session()->get('id') ?: 0);
            if (\App\Services\Workspace\MonitoringRupAccessHelper::canAccess($uidSpot, $sessionRoles)) {
                $monItem = [
                    'title'    => 'Monitoring RUP (Biro PBJ)',
                    'subtitle' => 'In-App Browser Monitoring RUP Terisolasi Biro PBJ Setda Provinsi Lampung',
                    'url'      => route_to('workspace.monitoring-rup.index'),
                    'icon'     => 'fas fa-desktop',
                    'badge'    => 'Biro PBJ',
                ];
                if ($q === '' || stripos($monItem['title'] . ' ' . $monItem['subtitle'] . ' ' . $monItem['badge'], $q) !== false) {
                    $matchedNav[] = $monItem;
                }
            }
        } catch (\Throwable) {
        }

        if (! empty($matchedNav)) {
            $categories[] = [
                'name'  => 'Navigasi & Menu Cepat',
                'icon'  => 'fas fa-compass',
                'items' => array_slice($matchedNav, 0, 8),
            ];
        }

        // 2. Kelas Pembelajaran Aktif
        $classQuery = $db->table('learning_classes lc')
            ->select('lc.id, lc.name AS class_name, lc.code AS class_code, lc.learning_method, courses.title AS course_title')
            ->join('courses', 'courses.id = lc.course_id')
            ->whereIn('lc.status', ['active', 'scheduled', 'ongoing', 'published', 'open']);

        if ($q !== '') {
            $classQuery->groupStart()
                ->like('lc.name', $q)
                ->orLike('lc.code', $q)
                ->orLike('courses.title', $q)
                ->groupEnd();
        }
        $matchedClasses = $classQuery->orderBy('lc.id', 'DESC')->limit(5)->get()->getResultArray();

        if (! empty($matchedClasses)) {
            $classItems = [];
            foreach ($matchedClasses as $mc) {
                $targetUrl = match ($role) {
                    'trainer'   => route_to('workspace.trainer.class.detail', (string) $mc['id']),
                    'admin', 'administrator', 'super_administrator' => route_to('workspace.admin.learning.classes.detail', (int) $mc['id']),
                    default     => route_to('workspace.participant.class.detail', (string) $mc['id']),
                };
                $classItems[] = [
                    'title'    => $mc['class_name'],
                    'subtitle' => ($mc['course_title'] ?? '') . ' (' . ($mc['class_code'] ?? '') . ')',
                    'url'      => $targetUrl,
                    'icon'     => 'fas fa-graduation-cap',
                    'badge'    => strtoupper((string) ($mc['learning_method'] ?? 'Kelas')),
                ];
            }
            $categories[] = [
                'name'  => 'Kelas Pembelajaran',
                'icon'  => 'fas fa-chalkboard',
                'items' => $classItems,
            ];
        }

        // 3. Event & Agenda Kegiatan
        $spotUid        = (int) session()->get('user_id');
        $spotAuth       = new \App\Services\Identity\AuthorizationService();
        $isSpotEvAdmin  = $spotAuth->isFullAdmin() || $spotAuth->canAccessWorkspaceModule('events');
        $eventQuery     = $db->table('events e')
            ->select('e.id, e.title, e.slug, e.mode, e.start_at, e.location, e.event_category, e.meeting_access_type, e.visibility')
            ->where('e.deleted_at IS NULL', null, false)
            ->whereIn('e.status', ['open_registration', 'coming_soon', 'published', 'ongoing']);

        if (! $isSpotEvAdmin) {
            if ($spotUid > 0) {
                $eventQuery->where(
                    "(e.visibility IN ('public', 'internal')
                      OR EXISTS (SELECT 1 FROM event_registrations er WHERE er.event_id = e.id AND er.user_id = {$spotUid} AND er.status NOT IN ('cancelled','rejected','no_show'))
                      OR EXISTS (SELECT 1 FROM meeting_invitations mi WHERE mi.event_id = e.id AND mi.target_type = 'user' AND mi.user_id = {$spotUid})
                      OR EXISTS (SELECT 1 FROM meeting_invitations mi INNER JOIN asn_profiles ap ON ap.organization_unit_id = mi.organization_unit_id WHERE mi.event_id = e.id AND mi.target_type = 'opd' AND ap.user_id = {$spotUid}))",
                    null,
                    false
                );
            } else {
                $eventQuery->where('e.visibility', 'public');
            }
        }

        if ($q !== '') {
            $eventQuery->groupStart()
                ->like('e.title', $q)
                ->orGroupStart()
                    ->where("(e.event_category != 'rapat' OR COALESCE(e.meeting_access_type, 'open') != 'closed')", null, false)
                    ->like('e.location', $q)
                ->groupEnd()
                ->groupEnd();
        }
        $matchedEvents = $eventQuery->orderBy('e.start_at', 'ASC')->limit(4)->get()->getResultArray();

        if (! empty($matchedEvents)) {
            $spotMonths = [1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'];
            $eventItems = [];
            foreach ($matchedEvents as $ev) {
                $isClosedMtgSpot = ($ev['event_category'] ?? 'event') === 'rapat'
                    && ($ev['meeting_access_type'] ?? 'open') === 'closed'
                    && ! $isSpotEvAdmin;
                $spotLoc = $isClosedMtgSpot ? 'Lokasi Dilindungi (Butuh Kode/QR)' : (($ev['location'] ?? '') ?: 'Online');
                $stTs    = ! empty($ev['start_at']) ? strtotime((string) $ev['start_at']) : false;
                $stStr   = $stTs ? (date('d', $stTs) . ' ' . ($spotMonths[(int) date('n', $stTs)] ?? date('M', $stTs)) . ' ' . date('Y, H:i', $stTs) . ' WIB') : 'Terjadwal';
                $eventItems[] = [
                    'title'    => $ev['title'],
                    'subtitle' => $stStr . ' • ' . $spotLoc,
                    'url'      => site_url('event/' . ($ev['slug'] ?: $ev['id'])),
                    'icon'     => 'fas fa-calendar-alt',
                    'badge'    => ($ev['event_category'] ?? 'event') === 'rapat' ? 'RAPAT' : strtoupper((string) ($ev['mode'] ?? 'Agenda')),
                ];
            }
            $categories[] = [
                'name'  => 'Event & Agenda PBJ',
                'icon'  => 'fas fa-calendar-day',
                'items' => $eventItems,
            ];
        }

        // 4. Regulasi PBJ & Dokumen Acuan (Publik + Internal, serta Terbatas untuk Admin/Pengelola Regulasi)
        if ($q !== '') {
            $authSpot         = new \App\Services\Identity\AuthorizationService();
            $spotRoles        = $authSpot->normalizeRoles();
            $spotVisibilities = ($authSpot->isFullAdmin($spotRoles) || $authSpot->canAccessWorkspaceModule('regulations', $spotRoles))
                ? ['public', 'internal', 'restricted']
                : ['public', 'internal'];

            $regQuery = $db->table('regulations r')
                ->select('r.id, r.slug, r.title, r.document_number, r.document_code, r.visibility, rc.name AS category_name')
                ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
                ->where('r.deleted_at', null)
                ->where('r.workflow_status', 'published')
                ->whereIn('r.visibility', $spotVisibilities)
                ->groupStart()
                ->like('r.title', $q)
                ->orLike('r.document_number', $q)
                ->orLike('r.document_code', $q)
                ->orLike('r.keywords', $q)
                ->groupEnd()
                ->limit(4)
                ->get()->getResultArray();

            if (! empty($regQuery)) {
                $regItems = [];
                foreach ($regQuery as $reg) {
                    $visTag = ($reg['visibility'] ?? 'public') === 'internal' ? 'Internal' : (($reg['visibility'] ?? 'public') === 'restricted' ? 'Terbatas' : 'Regulasi');
                    $regItems[] = [
                        'title'    => ($reg['document_number'] ? $reg['document_number'] . ' - ' : '') . $reg['title'],
                        'subtitle' => 'Kategori: ' . ($reg['category_name'] ?: 'Regulasi PBJ') . (! empty($reg['document_code']) ? ' · ' . $reg['document_code'] : ''),
                        'url'      => route_to('workspace.regulations.detail', $reg['slug'] ?: $reg['id']),
                        'icon'     => 'fas fa-balance-scale',
                        'badge'    => $visTag,
                    ];
                }
                $categories[] = [
                    'name'  => 'Regulasi & Dokumen Acuan',
                    'icon'  => 'fas fa-file-alt',
                    'items' => $regItems,
                ];
            }

            // 5. Bunga Rampai PBJ (Artikel, Studi Kasus, Template, FAQ)
            if ($db->tableExists('knowledge_articles')) {
                $kaRows = $db->table('knowledge_articles')
                    ->select('id, type, title, slug, summary')
                    ->where('status', 'published')
                    ->where('deleted_at', null)
                    ->groupStart()
                    ->like('title', $q)
                    ->orLike('summary', $q)
                    ->groupEnd()
                    ->limit(3)
                    ->get()->getResultArray();

                if (! empty($kaRows)) {
                    $kaItems = [];
                    foreach ($kaRows as $ka) {
                        $t = (string) ($ka['type'] ?? 'article');
                        $seg = match ($t) {
                            'case_study' => 'studi-kasus/' . ($ka['slug'] ?: $ka['id']),
                            'template'   => 'template-dokumen/' . ($ka['slug'] ?: $ka['id']),
                            'faq'        => 'faq#krCatFaq_' . (int) $ka['id'],
                            default      => 'artikel/' . ($ka['slug'] ?: $ka['id']),
                        };
                        $kaItems[] = [
                            'title'    => $ka['title'],
                            'subtitle' => mb_strimwidth(strip_tags((string) ($ka['summary'] ?? '')), 0, 80, '...') ?: 'Bunga Rampai PBJ',
                            'url'      => site_url('bunga-rampai/' . $seg),
                            'icon'     => 'fas fa-book-reader',
                            'badge'    => 'Bunga Rampai',
                        ];
                    }
                    $categories[] = [
                        'name'  => 'Bunga Rampai PBJ',
                        'icon'  => 'fas fa-book-reader',
                        'items' => $kaItems,
                    ];
                }
            }
        }

        $totalCount = 0;
        foreach ($categories as $cat) {
            $totalCount += count($cat['items']);
        }

        return $this->response->setJSON([
            'status'     => 'success',
            'query'      => $q,
            'categories' => $categories,
            'totalCount' => $totalCount,
        ]);
    }

    private function renderWorkspace(string $section)
    {
        $section = $this->normalizeSection($section);
        if ($section === 'bookmark') {
            return redirect()->to(route_to('workspace.bookmarks.index'));
        }
        $role = $this->workspaceRole();
        $userId = $this->userId();
        $db = db_connect();

        $view = $section === 'dashboard' ? 'home' : $section;
        $dashboardData = [];

        if ($section === 'dashboard') {
            $dashboardData = $this->fetchRoleDashboardData($role, $userId, $db);
        }

        return view('main/workspace/pages/' . $view, array_merge([
            'title'          => ucfirst($section) . ' | Workspace BegawiPengadaan',
            'pageTitle'      => ucfirst($section) . ' Workspace',
            'userName'       => (string) (session()->get('name') ?: 'Pengguna BegawiPengadaan'),
            'roles'          => [$role],
            'primaryRole'    => $role,
            'roleLabel'      => $this->roleLabel($role),
            'menuItems'      => $this->menuItems($role),
            'sectionContent' => $this->sectionContent($section),
        ], $dashboardData));
    }

    private function fetchRoleDashboardData(string $role, int $userId, $db): array
    {
        $cards = [];
        $recentClasses = [];
        $recentActivities = [];
        $recentTasks = [];

        if ($role === 'participant') {
            // Participant Real KPIs
            $enrolledCount = $db->table('enrollments')
                ->where('user_id', $userId)
                ->where('status', 'active')
                ->countAllResults();

            $completedCount = $db->table('enrollments')
                ->where('user_id', $userId)
                ->where('status', 'completed')
                ->countAllResults();

            $certCount = $db->table('certificates')
                ->where('user_id', $userId)
                ->where('status', 'issued')
                ->countAllResults();

            $eventCount = $db->table('event_registrations')
                ->where('user_id', $userId)
                ->countAllResults();

            $completedLessonsCount = $db->table('learning_progress lp')
                ->join('enrollments e', 'e.id = lp.enrollment_id')
                ->where('e.user_id', $userId)
                ->where('lp.status', 'completed')
                ->countAllResults();

            $cards = [
                ['title' => 'Kelas Aktif', 'value' => sprintf('%02d', $enrolledCount), 'meta' => 'pembelajaran sedang diikuti', 'icon' => 'fas fa-graduation-cap'],
                ['title' => 'Materi Selesai', 'value' => sprintf('%02d', $completedLessonsCount), 'meta' => 'lesson telah diselesaikan', 'icon' => 'fas fa-book-reader'],
                ['title' => 'Sertifikat Terbit', 'value' => sprintf('%02d', $certCount), 'meta' => 'pencapaian kompetensi', 'icon' => 'fas fa-award'],
                ['title' => 'Event Terdaftar', 'value' => sprintf('%02d', $eventCount), 'meta' => 'agenda kegiatan & pelatihan', 'icon' => 'fas fa-calendar-alt'],
            ];

            // User Account info
            $userAccount = $db->table('users')
                ->select('id, name, username, email, phone, profile_type, account_status')
                ->where('id', $userId)
                ->get()->getRowArray() ?: [];

            // Recent Enrolled Classes
            $recentClasses = $db->table('enrollments e')
                ->select('e.id AS enrollment_id, e.class_id, e.status AS enrollment_status, e.final_score, lc.code AS class_code, lc.name AS class_name, lc.passing_grade, lc.learning_method, lc.location_or_link, lc.description AS class_description, lc.target_audience AS class_target_audience, lc.start_at, lc.end_at, courses.title AS course_title, courses.slug AS course_slug, courses.level AS course_level, courses.duration_minutes, courses.cover_url AS course_cover_url, fa.path AS cover_path, (SELECT COUNT(*) FROM learning_modules lm WHERE lm.class_id = lc.id) AS module_count')
                ->join('learning_classes lc', 'lc.id = e.class_id')
                ->join('courses', 'courses.id = lc.course_id')
                ->join('file_assets fa', 'fa.id = courses.cover_file_id', 'left')
                ->where('e.user_id', $userId)
                ->orderBy('e.updated_at', 'DESC')
                ->limit(16)
                ->get()->getResultArray();

            $enrollmentIds = array_map(static fn($r) => (int) $r['enrollment_id'], $recentClasses);
            $progressMap = [];
            if ($enrollmentIds !== []) {
                $progRows = $db->table('learning_progress')
                    ->select('enrollment_id, progress_percent')
                    ->whereIn('enrollment_id', $enrollmentIds)
                    ->get()->getResultArray();
                $counts = [];
                foreach ($progRows as $p) {
                    $eid = (int) $p['enrollment_id'];
                    $progressMap[$eid] = ($progressMap[$eid] ?? 0.0) + (float) ($p['progress_percent'] ?? 0);
                    $counts[$eid] = ($counts[$eid] ?? 0) + 1;
                }
                foreach ($progressMap as $eid => $sum) {
                    $progressMap[$eid] = $counts[$eid] > 0 ? round($sum / $counts[$eid], 1) : 0.0;
                }
            }
            foreach ($recentClasses as &$cl) {
                $eid = (int) $cl['enrollment_id'];
                $cl['progress_percent'] = $progressMap[$eid] ?? (($cl['enrollment_status'] ?? '') === 'completed' ? 100 : 0);
            }
            unset($cl);

            // Active Class to Resume
            $resumeClass = null;
            foreach ($recentClasses as $rc) {
                if (($rc['enrollment_status'] ?? '') === 'active' && ($rc['progress_percent'] ?? 0) < 100) {
                    $resumeClass = $rc;
                    break;
                }
            }
            if ($resumeClass === null && ! empty($recentClasses)) {
                $resumeClass = $recentClasses[0];
            }

            // Recent Tasks with submission status
            $recentTasks = $db->table('assignments a')
                ->select('a.id, a.class_id, a.title, a.due_at, lc.name AS class_name, sub.status AS submission_status, sub.score AS submission_score')
                ->join('learning_classes lc', 'lc.id = a.class_id')
                ->join('enrollments e', 'e.class_id = lc.id AND e.user_id = ' . (int) $userId)
                ->join('assignment_submissions sub', 'sub.assignment_id = a.id AND sub.enrollment_id = e.id', 'left')
                ->where('a.status', 'published')
                ->orderBy('a.due_at', 'ASC')
                ->limit(16)
                ->get()->getResultArray();

            // Registered Events
            $myEvents = $db->table('event_registrations er')
                ->select('er.*, ev.title AS event_title, ev.slug AS event_slug, ev.start_at, ev.end_at, ev.location, ev.mode AS delivery_mode, ev.meeting_url, a.status AS attendance_status')
                ->join('events ev', 'ev.id = er.event_id')
                ->join('attendances a', 'a.event_registration_id = er.id', 'left')
                ->where('er.user_id', $userId)
                ->orderBy('ev.start_at', 'DESC')
                ->limit(12)
                ->get()->getResultArray();

            // Certificates
            $myCertificates = $db->table('certificates c')
                ->select('c.*, lc.name AS class_name, ev.title AS event_title')
                ->join('learning_classes lc', 'lc.id = c.source_id AND c.source_type = \'learning_enrollment\'', 'left')
                ->join('event_registrations er', 'er.id = c.source_id AND c.source_type IN (\'event_registration\', \'event_attendance\')', 'left')
                ->join('events ev', 'ev.id = er.event_id', 'left')
                ->where('c.user_id', $userId)
                ->where('c.status', 'issued')
                ->orderBy('c.issued_at', 'DESC')
                ->limit(12)
                ->get()->getResultArray();

            // Recent Quizzes / Assessments
            $recentQuizzes = [];
            $enrolledClassIds = array_map(static fn($r) => (int) ($r['class_id'] ?? 0), $recentClasses);
            if ($enrolledClassIds !== []) {
                $recentQuizzes = $db->table('quizzes q')
                    ->select('q.id, q.class_id, q.title, q.type, lc.passing_grade, lc.name AS class_name, (SELECT MAX(qa.score) FROM quiz_attempts qa JOIN enrollments e2 ON e2.id = qa.enrollment_id WHERE qa.quiz_id = q.id AND e2.user_id = ' . (int) $userId . ') AS highest_score')
                    ->join('learning_classes lc', 'lc.id = q.class_id')
                    ->whereIn('q.class_id', $enrolledClassIds)
                    ->where('q.status', 'published')
                    ->orderBy('q.id', 'DESC')
                    ->limit(12)
                    ->get()->getResultArray();
            }

            // Consolidated Calendar Schedule & Deadlines (Learning, Tasks & Events)
            $calendarEvents = [];
            foreach ($recentClasses as $cl) {
                if (! empty($cl['start_at'])) {
                    $d = date('Y-m-d', strtotime($cl['start_at']));
                    $calendarEvents[] = [
                        'date'  => $d,
                        'time'  => date('H:i', strtotime($cl['start_at'])),
                        'type'  => 'class',
                        'badge' => 'Kelas Dimulai',
                        'title' => $cl['class_name'] ?? 'Kelas Pembelajaran',
                        'meta'  => $cl['course_title'] ?? '',
                        'url'   => route_to('workspace.participant.class.detail', (string) $cl['class_id']),
                    ];
                }
                if (! empty($cl['end_at'])) {
                    $d = date('Y-m-d', strtotime($cl['end_at']));
                    $calendarEvents[] = [
                        'date'  => $d,
                        'time'  => date('H:i', strtotime($cl['end_at'])),
                        'type'  => 'class',
                        'badge' => 'Batas Akhir Kelas',
                        'title' => $cl['class_name'] ?? 'Kelas Pembelajaran',
                        'meta'  => $cl['course_title'] ?? '',
                        'url'   => route_to('workspace.participant.class.detail', (string) $cl['class_id']),
                    ];
                }
            }
            foreach ($recentTasks as $task) {
                if (! empty($task['due_at'])) {
                    $d = date('Y-m-d', strtotime($task['due_at']));
                    $calendarEvents[] = [
                        'date'  => $d,
                        'time'  => date('H:i', strtotime($task['due_at'])),
                        'type'  => 'task',
                        'badge' => 'Batas Tugas',
                        'title' => $task['title'],
                        'meta'  => $task['class_name'] ?? '',
                        'url'   => route_to('workspace.participant.assignments', (string) $task['class_id']),
                    ];
                }
            }
            foreach ($myEvents as $ev) {
                if (! empty($ev['start_at'])) {
                    $d = date('Y-m-d', strtotime($ev['start_at']));
                    $calendarEvents[] = [
                        'date'  => $d,
                        'time'  => date('H:i', strtotime($ev['start_at'])),
                        'type'  => 'event',
                        'badge' => 'Agenda Acara',
                        'title' => $ev['event_title'],
                        'meta'  => ($ev['delivery_mode'] ?? 'Online') . ' • ' . (date('H:i', strtotime($ev['start_at'])) . ' WIB'),
                        'url'   => site_url('workspace/peserta/event-saya/' . ($ev['event_slug'] ?: $ev['event_id'])),
                    ];
                }
            }
            usort($calendarEvents, static fn($a, $b) => strcmp($a['date'], $b['date']));
        }

        // Recent Audit Activities for current actor
        $recentActivities = $db->table('audit_logs')
            ->where('actor_id', $userId)
            ->orderBy('created_at', 'DESC')
            ->limit(20)
            ->get()->getResultArray();

        return [
            'kpiCards'          => $cards,
            'recentClasses'     => $recentClasses,
            'resumeClass'       => $resumeClass ?? null,
            'userAccount'       => $userAccount ?? [],
            'recentTasks'       => $recentTasks,
            'recentQuizzes'     => $recentQuizzes ?? [],
            'recentActivities'  => $recentActivities,
            'myEvents'          => $myEvents ?? [],
            'myCertificates'    => $myCertificates ?? [],
            'calendarEvents'    => $calendarEvents ?? [],
        ];
    }

    private function userId(): int
    {
        $id = (int) session()->get('user_id');
        if ($id > 0) {
            return $id;
        }
        $first = db_connect()->table('users')->select('id')->orderBy('id', 'ASC')->get()->getRowArray();
        return $first ? (int) $first['id'] : 1;
    }

    private function workspaceRole(): string
    {
        $roles = (array) session()->get('roles');

        if (in_array('super_administrator', $roles, true) || in_array('super_administrator', $roles, true)) {
            return 'super_administrator';
        }
        if (in_array('administrator', $roles, true) || in_array('admin', $roles, true)) {
            return 'admin';
        }
        if (in_array('trainer', $roles, true) || in_array('instructor', $roles, true)) {
            return 'trainer';
        }

        return 'participant';
    }

    private function roleLabel(string $role): string
    {
        return [
            'super_administrator' => 'Super Administrator',
            'administrator'       => 'Administrator',
            'trainer'             => 'Pengajar',
            'participant'         => 'Peserta',
        ][$role] ?? 'Pengguna';
    }

    private function normalizeSection(string $section): string
    {
        $allowed = [
            'dashboard',
            'pembelajaran',
            'tugas',
            'penilaian',
            'bookmark',
            'notifikasi',
            'profil',
            'aktivitas',
        ];

        return in_array($section, $allowed, true) ? $section : 'dashboard';
    }

    private function menuItems(string $role): array
    {
        return [];
    }

    private function sectionContent(string $section): array
    {
        $content = [
            'dashboard' => [
                'eyebrow'     => 'Ringkasan Workspace',
                'title'       => 'Dashboard Workspace',
                'description' => 'Pantau pembelajaran, tugas, dan aktivitas personal Anda dari satu ruang kerja terpadu.',
            ],
            'pembelajaran' => [
                'eyebrow'     => 'Area Pembelajaran',
                'title'       => 'Pembelajaran Saya',
                'description' => 'Temukan program, course, kelas, dan materi yang sedang Anda ikuti.',
            ],
            'tugas' => [
                'eyebrow'     => 'Aktivitas Belajar',
                'title'       => 'Tugas Pembelajaran',
                'description' => 'Daftar tugas dan aktivitas yang perlu Anda kerjakan dan perhatikan.',
            ],
            'penilaian' => [
                'eyebrow'     => 'Aktivitas Belajar',
                'title'       => 'Penilaian & Evaluasi',
                'description' => 'Ringkasan penilaian pre-test, quiz, tugas, dan kelulusan pembelajaran Anda.',
            ],
            'bookmark' => [
                'eyebrow'     => 'Personal',
                'title'       => 'Bookmark Saya',
                'description' => 'Konten dan referensi yang Anda simpan untuk dibaca kembali.',
            ],
            'notifikasi' => [
                'eyebrow'     => 'Pusat Informasi',
                'title'       => 'Notifikasi',
                'description' => 'Informasi terbaru terkait aktivitas Workspace Anda.',
            ],
            'profil' => [
                'eyebrow'     => 'Personal',
                'title'       => 'Profil Workspace',
                'description' => 'Kelola informasi dan preferensi personal Anda.',
            ],
            'aktivitas' => [
                'eyebrow'     => 'Riwayat Aktivitas',
                'title'       => 'Aktivitas Terakhir',
                'description' => 'Jejak aktivitas Workspace yang tercatat untuk pengguna.',
            ],
        ];

        return $content[$section] ?? $content['dashboard'];
    }

    /**
     * Endpoint JSON Pop-up Detail Profil User pada DataTable Workspace.
     */
    public function userProfilePopup(int $targetUserId)
    {
        $actorId = $this->userId();
        if ($actorId <= 0) {
            return $this->response->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => 'Sesi login telah berakhir. Silakan masuk kembali.',
            ]);
        }

        if ($targetUserId <= 0) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'ID pengguna tidak valid.',
            ]);
        }

        $actorRole  = strtolower($this->workspaceRole());
        $actorRoles = array_map('strtolower', (array) session()->get('roles'));
        $isAdmin    = in_array($actorRole, ['super_administrator', 'administrator', 'admin'], true)
            || ! empty(array_intersect(['super_administrator', 'administrator', 'admin'], $actorRoles));
        $authPopup  = new \App\Services\Identity\AuthorizationService();
        $isPrefixAdmin = $authPopup->isPrefixAdmin($actorRoles);
        $isTrainer  = ($actorRole === 'trainer')
            || in_array('trainer', $actorRoles, true)
            || in_array('instructor', $actorRoles, true);
        $isPriv     = $isAdmin || $isPrefixAdmin;
        $isSelf     = ($targetUserId === $actorId);
        // Admin, Admin Partikel, Trainer, dan diri sendiri boleh melihat seluruh data tanpa mask; selain itu wajib di-mask
        $canViewUnmasked = $isPriv || $isTrainer || $isSelf;

        $db = db_connect();
        $user = $db->table('users u')
            ->select('u.id, u.name, u.username, u.email, u.phone, u.profile_type, u.account_status, u.email_verified_at, u.created_at, GROUP_CONCAT(DISTINCT r.name ORDER BY r.name SEPARATOR ", ") AS roles, GROUP_CONCAT(DISTINCT r.key ORDER BY r.key SEPARATOR ",") AS role_keys')
            ->join('user_roles ur', 'ur.user_id = u.id AND ur.status = "active"', 'left')
            ->join('roles r', 'r.id = ur.role_id', 'left')
            ->where('u.id', $targetUserId)
            ->where('u.deleted_at IS NULL')
            ->groupBy('u.id')
            ->get()->getRowArray();

        if (! $user) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Data pengguna tidak ditemukan.',
            ]);
        }

        $targetRoleKeys = array_filter(array_map('strtolower', explode(',', (string) ($user['role_keys'] ?? ''))));
        $targetIsTrainer = in_array('trainer', $targetRoleKeys, true) || in_array('instructor', $targetRoleKeys, true);

        // Authorization boundary: Self, Admin/Operator, Trainer (teaching target or peer trainer), or Trainer target
        $allowed = $isSelf || $isPriv || $targetIsTrainer;
        if (! $allowed && $actorRole === 'trainer') {
            $shared = $db->table('enrollments e')
                ->join('class_trainers ct', 'ct.class_id = e.class_id AND ct.status = \'active\'', 'inner')
                ->where('e.user_id', $targetUserId)
                ->where('ct.user_id', $actorId)
                ->countAllResults();
            if ($shared > 0) {
                $allowed = true;
            }
        }

        if (! $allowed) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Anda tidak memiliki otorisasi untuk melihat detail profil pengguna ini.',
            ]);
        }

        $profile = $db->table('user_profiles up')
            ->select('up.*, wp.nama AS province_name, wr.nama AS regency_name, wd.nama AS district_name, wv.nama AS village_name')
            ->join('wilayah wp', 'wp.kode = up.province_code', 'left')
            ->join('wilayah wr', 'wr.kode = up.regency_code', 'left')
            ->join('wilayah wd', 'wd.kode = up.district_code', 'left')
            ->join('wilayah wv', 'wv.kode = up.village_code', 'left')
            ->where('up.user_id', $targetUserId)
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

        $detailRow = $db->tableExists($detailTable)
            ? ($db->table($detailTable)->where('user_id', $targetUserId)->get()->getRowArray() ?: [])
            : [];

        $decodeJsonStr = static function ($val): string {
            if (is_array($val)) {
                return implode(', ', array_filter(array_map('strval', $val)));
            }
            $s = trim((string) ($val ?? ''));
            if ($s !== '' && str_starts_with($s, '[')) {
                $arr = json_decode($s, true);
                if (is_array($arr)) {
                    return implode(', ', array_filter(array_map('strval', $arr)));
                }
            }
            return $s;
        };

        $maskSecret = static function (?string $raw): string {
            $val = trim((string) ($raw ?? ''));
            if ($val === '') {
                return '-';
            }
            $len = strlen($val);
            if ($len <= 6) {
                return str_repeat('*', $len);
            }
            return substr($val, 0, 4) . str_repeat('*', max(4, $len - 6)) . substr($val, -2);
        };

        $specificDetails = [];
        if ($profileType === 'asn') {
            $instName = trim((string) ($detailRow['unit_name'] ?? ''));
            if ($instName === '' && ! empty($detailRow['organization_unit_id']) && $db->tableExists('organization_units')) {
                $org = $db->table('organization_units')->select('name')->where('id', (int) $detailRow['organization_unit_id'])->get()->getRowArray();
                $instName = (string) ($org['name'] ?? '');
            }
            if ($instName === '') {
                $instName = (string) ($detailRow['institution_name'] ?? '');
            }
            $pbjRoles = '';
            if ($db->tableExists('user_procurement_roles') && $db->tableExists('procurement_roles')) {
                $prRows = $db->table('user_procurement_roles upr')
                    ->select('pr.name')
                    ->join('procurement_roles pr', 'pr.id = upr.procurement_role_id', 'left')
                    ->where('upr.user_id', $targetUserId)
                    ->get()->getResultArray();
                $pbjRoles = implode(', ', array_filter(array_column($prRows, 'name')));
            }

            $nipVal = trim((string) ($detailRow['employee_identifier'] ?? ''));
            if ($nipVal !== '' && ! $canViewUnmasked) {
                $nipVal = $maskSecret($nipVal);
            }

            $specificDetails = [
                ['label' => 'NIP / NIPPPK', 'value' => $nipVal !== '' ? $nipVal : '-'],
                ['label' => 'Status Kepegawaian', 'value' => strtoupper(str_replace('_', ' ', (string) ($detailRow['employment_status'] ?? '-')))],
                ['label' => 'Instansi / OPD', 'value' => $instName !== '' ? $instName : '-'],
                ['label' => 'Jabatan', 'value' => (string) ($detailRow['position_name'] ?? '-')],
                ['label' => 'Pangkat / Golongan', 'value' => trim((string) ($detailRow['rank_grade'] ?? '')) ?: '-'],
                ['label' => 'Peran Pengadaan (PBJ)', 'value' => $pbjRoles !== '' ? $pbjRoles : '-'],
            ];
        } elseif ($profileType === 'provider') {
            $npwp = trim((string) ($detailRow['tax_identifier'] ?? ''));
            if ($npwp !== '' && ! $canViewUnmasked) {
                $npwp = $maskSecret($npwp);
            }
            $specificDetails = [
                ['label' => 'Nama Badan Usaha', 'value' => (string) ($detailRow['business_name'] ?? '-')],
                ['label' => 'Bentuk Usaha', 'value' => (string) ($detailRow['business_form'] ?? '-')],
                ['label' => 'NIB', 'value' => (string) ($detailRow['business_identifier'] ?? '-')],
                ['label' => 'NPWP', 'value' => $npwp !== '' ? $npwp : '-'],
                ['label' => 'Penanggung Jawab', 'value' => (string) ($detailRow['responsible_person'] ?? '-')],
                ['label' => 'Bidang Usaha / KBLI', 'value' => (string) ($detailRow['business_sector'] ?? '-')],
            ];
        } elseif ($profileType === 'academic') {
            $nidnVal = trim((string) ($detailRow['professional_identifier'] ?? ''));
            if ($nidnVal !== '' && ! $canViewUnmasked) {
                $nidnVal = $maskSecret($nidnVal);
            }
            $specificDetails = [
                ['label' => 'Nama Institusi', 'value' => (string) ($detailRow['institution_name'] ?? '-')],
                ['label' => 'NIDN / NIP / NIM', 'value' => $nidnVal !== '' ? $nidnVal : '-'],
                ['label' => 'Peran Akademik', 'value' => (string) ($detailRow['academic_role'] ?? '-')],
                ['label' => 'Fakultas / Prodi', 'value' => (string) ($detailRow['department'] ?? '-')],
                ['label' => 'Bidang Keahlian', 'value' => $decodeJsonStr($detailRow['expertise'] ?? '') ?: '-'],
            ];
        } else {
            $nik = trim((string) ($detailRow['national_identifier'] ?? ''));
            if ($nik !== '' && ! $canViewUnmasked) {
                $nik = $maskSecret($nik);
            }
            $specificDetails = [
                ['label' => 'NIK', 'value' => $nik !== '' ? $nik : '-'],
                ['label' => 'Status Pekerjaan', 'value' => (string) ($detailRow['occupation_status'] ?? '-')],
                ['label' => 'Organisasi / Komunitas', 'value' => (string) ($detailRow['organization_name'] ?? '-')],
                ['label' => 'Bidang Minat PBJ', 'value' => $decodeJsonStr($detailRow['interest_areas'] ?? '') ?: '-'],
            ];
        }

        // Learning / Teaching summary
        $enrolledCount  = (int) $db->table('enrollments')->where('user_id', $targetUserId)->countAllResults();
        $completedCount = (int) $db->table('enrollments')->where('user_id', $targetUserId)->where('passed_at IS NOT NULL', null, false)->countAllResults();
        $certCount      = (int) $db->table('certificates')->where('user_id', $targetUserId)->where('status', 'issued')->countAllResults();
        $teachingCount  = $targetIsTrainer
            ? (int) $db->table('class_trainers')->where('user_id', $targetUserId)->where('status', 'active')->countAllResults()
            : 0;

        $wilayahParts = array_filter([
            $profile['village_name'] ?? '',
            $profile['district_name'] ?? '',
            $profile['regency_name'] ?? '',
            $profile['province_name'] ?? '',
        ]);
        $addressLine = trim((string) ($profile['address_line'] ?? ''));
        if ($addressLine === 'Alamat belum diatur') {
            $addressLine = '';
        }

        $displayEmail = (string) ($user['email'] ?? '-');
        $displayPhone = (string) ($user['phone'] ?? '-');
        $displayAddress = $addressLine !== '' ? $addressLine : '-';

        if (! $canViewUnmasked) {
            if ($displayEmail !== '-' && str_contains($displayEmail, '@')) {
                [$local, $domain] = explode('@', $displayEmail, 2);
                $displayEmail = (strlen($local) > 2 ? substr($local, 0, 2) . str_repeat('*', max(3, strlen($local) - 2)) : '**') . '@' . $domain;
            }
            if ($displayPhone !== '-' && trim($displayPhone) !== '') {
                $displayPhone = $maskSecret($displayPhone);
            }
            if ($displayAddress !== '-') {
                $displayAddress = 'Alamat dirahasiakan';
            }
        }

        $stRaw = strtolower((string) ($user['account_status'] ?? 'active'));
        $statusMap = [
            'active'               => ['label' => 'Aktif', 'tone' => 'success'],
            'pending_approval'     => ['label' => 'Menunggu Persetujuan', 'tone' => 'warning'],
            'pending_verification' => ['label' => 'Menunggu Verifikasi', 'tone' => 'warning'],
            'revision_required'    => ['label' => 'Perlu Revisi', 'tone' => 'danger'],
            'suspended'            => ['label' => 'Ditangguhkan', 'tone' => 'danger'],
            'inactive'             => ['label' => 'Nonaktif', 'tone' => 'secondary'],
        ];
        $stInfo = $statusMap[$stRaw] ?? ['label' => ucwords(str_replace('_', ' ', $stRaw)), 'tone' => 'secondary'];

        return $this->response->setJSON([
            'success' => true,
            'data'    => [
                'user' => [
                    'id'                 => (int) $user['id'],
                    'name'               => (string) ($user['name'] ?? '-'),
                    'username'           => (string) ($user['username'] ?? '-'),
                    'email'              => $displayEmail,
                    'phone'              => $displayPhone,
                    'profile_type'       => $profileType,
                    'profile_type_label' => $typeLabel,
                    'account_status'     => $stRaw,
                    'status_label'       => $stInfo['label'],
                    'status_tone'        => $stInfo['tone'],
                    'roles'              => array_values(array_filter(array_map('trim', explode(',', (string) ($user['roles'] ?? ''))))),
                    'joined_at'          => ! empty($user['created_at']) ? date('d M Y', strtotime($user['created_at'])) : '-',
                    'email_verified'     => ! empty($user['email_verified_at']),
                ],
                'location' => [
                    'region'  => ! empty($wilayahParts) ? implode(', ', $wilayahParts) : '-',
                    'address' => $displayAddress,
                ],
                'details' => $specificDetails,
                'stats'   => [
                    'enrolled'  => $enrolledCount,
                    'completed' => $completedCount,
                    'certs'     => $certCount,
                    'teaching'  => $teachingCount,
                ],
                'admin_detail_url' => $isAdmin ? route_to('workspace.admin.access.users.detail', (int) $user['id']) : null,
            ],
        ]);
    }
}
