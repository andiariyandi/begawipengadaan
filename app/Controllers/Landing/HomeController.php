<?php

namespace App\Controllers\Landing;

use App\Controllers\BaseController;
use App\Services\PublicVisibilityGuard;

class HomeController extends BaseController
{
    public function index(): string
    {
        $db = db_connect();

        // 1. Ekosistem Live Statistics
        $stats = [
            'total_regulations'           => 0,
            'total_courses'               => 0,
            'total_classes'               => 0,
            'total_events'                => 0,
            'total_knowledge'             => 0,
            'total_media'                 => 0,
            'total_downloads'             => 0,
            'total_users'                 => 0,
            'total_programs'              => 0,
            'total_regulation_categories' => 0,
            'total_knowledge_categories'  => 0,
        ];

        try {
            $regCountBuilder = $db->table('regulations');
            PublicVisibilityGuard::applyPublicWorkflow($regCountBuilder, '');
            $stats['total_regulations'] = (int) $regCountBuilder->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $courseCountBuilder = $db->table('courses');
            PublicVisibilityGuard::applyPublicCourses($courseCountBuilder, '');
            $stats['total_courses'] = (int) $courseCountBuilder->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $classCountBuilder = $db->table('learning_classes lc')
                ->join('courses c', 'c.id = lc.course_id', 'inner')
                ->where('lc.deleted_at', null)
                ->whereIn('lc.status', ['scheduled', 'active']);
            PublicVisibilityGuard::applyPublicCourses($classCountBuilder, 'c');
            $stats['total_classes'] = (int) $classCountBuilder->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $eventCountBuilder = $db->table('events');
            PublicVisibilityGuard::applyPublicEvents($eventCountBuilder, '', false);
            $stats['total_events'] = (int) $eventCountBuilder->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $knowCountBuilder = $db->table('knowledge_articles');
            PublicVisibilityGuard::applyPublicWorkflow($knowCountBuilder, '');
            $stats['total_knowledge'] = (int) $knowCountBuilder->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $stats['total_downloads'] = (int) $db->table('regulation_downloads')->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $stats['total_users'] = (int) $db->table('users')
                ->where('deleted_at', null)
                ->where('account_status', 'active')
                ->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $progCountBuilder = $db->table('programs');
            PublicVisibilityGuard::applyPublicCourses($progCountBuilder, '');
            $stats['total_programs'] = (int) $progCountBuilder->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $stats['total_regulation_categories'] = (int) $db->table('regulation_categories')
                ->where('is_active', 1)
                ->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $stats['total_knowledge_categories'] = (int) $db->table('knowledge_categories')
                ->where('is_active', 1)
                ->countAllResults();
        } catch (\Throwable) {
        }

        // 2. Kelas PBJ Terbaru & Unggulan (Arena Belajar)
        // Maksimal 10 kelas aktif/terjadwal beserta metadata kuota, modul & instruktur (4 card tampil, 10 tersedia di swipe)
        $latestClasses = [];
        try {
            $classBuilder = $db->table('learning_classes lc')
                ->select('lc.*, c.title AS course_title, c.slug AS course_slug, c.level AS course_level,
                          c.duration_minutes AS course_duration_minutes, c.cover_url AS course_cover_url,
                          c.cover_file_id AS course_cover_file_id,
                          p.title AS program_title, p.slug AS program_slug,
                          fa.path AS cover_asset_path, cfa.path AS course_cover_asset_path,
                          (SELECT COUNT(*) FROM enrollments en WHERE en.class_id = lc.id AND en.status IN ("pending", "active", "completed")) AS enrollments_count')
                ->join('courses c', 'c.id = lc.course_id', 'inner')
                ->join('programs p', 'p.id = c.program_id', 'left')
                ->join('file_assets fa', 'fa.id = lc.cover_file_id AND fa.visibility = "public" AND fa.deleted_at IS NULL', 'left')
                ->join('file_assets cfa', 'cfa.id = c.cover_file_id AND cfa.visibility = "public" AND cfa.deleted_at IS NULL', 'left')
                ->where('lc.deleted_at', null)
                ->whereIn('lc.status', ['scheduled', 'active', 'open', 'published', 'ongoing']);
            PublicVisibilityGuard::applyPublicCourses($classBuilder, 'c');
            $latestClasses = $classBuilder
                ->orderBy('lc.featured', 'DESC')
                ->orderBy('CASE WHEN lc.featured = 1 THEN COALESCE(lc.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
                ->orderBy('COALESCE(lc.start_at, lc.created_at)', 'DESC', false)
                ->orderBy('lc.id', 'DESC')
                ->limit(10)
                ->get()->getResultArray();

            if (! empty($latestClasses)) {
                $classIds = array_column($latestClasses, 'id');

                $trainersMap = [];
                $trRows = $db->table('class_trainers ct')
                    ->select('ct.class_id, u.name')
                    ->join('users u', 'u.id = ct.user_id')
                    ->whereIn('ct.class_id', $classIds)
                    ->where('ct.status', 'active')
                    ->where('u.deleted_at IS NULL', null, false)
                    ->orderBy('u.name', 'ASC')
                    ->get()->getResultArray();
                foreach ($trRows as $tr) {
                    $trainersMap[(int) $tr['class_id']][] = $tr['name'];
                }

                $modsMap = [];
                $modRows = $db->table('learning_modules')
                    ->select('class_id, COUNT(*) AS cnt')
                    ->whereIn('class_id', $classIds)
                    ->where('status', 'published')
                    ->groupBy('class_id')
                    ->get()->getResultArray();
                foreach ($modRows as $mr) {
                    $modsMap[(int) $mr['class_id']] = (int) $mr['cnt'];
                }

                foreach ($latestClasses as &$lcItem) {
                    $cid = (int) $lcItem['id'];
                    $enrolled = (int) ($lcItem['enrollments_count'] ?? 0);
                    $cap = (int) ($lcItem['capacity'] ?? 0);
                    $lcItem['trainers'] = $trainersMap[$cid] ?? [];
                    $lcItem['modules_count'] = $modsMap[$cid] ?? 0;
                    $lcItem['remaining_quota'] = $cap > 0 ? max(0, $cap - $enrolled) : null;
                }
                unset($lcItem);
            }
        } catch (\Throwable) {
        }
        $courses = $latestClasses;

        // 3. Bank Naskah Hukum PBJ (Regulasi PBJ)
        // Maksimal 10 Regulasi Terbaru berdasarkan tanggal terbit terkini (published_at DESC, created_at DESC)
        $regulations = [];
        try {
            $regBuilder = $db->table('regulations r')
                ->select('r.*, rc.name AS category_name, rc.slug AS category_slug,
                          v.file_id AS current_file_id,
                          COALESCE(rdc.dl_count, 0) AS downloads_count', false)
                ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
                ->join('regulation_versions v', 'v.id = r.current_version_id', 'left')
                ->join('(SELECT regulation_id, COUNT(*) AS dl_count FROM regulation_downloads GROUP BY regulation_id) rdc', 'rdc.regulation_id = r.id', 'left');
            PublicVisibilityGuard::applyPublicWorkflow($regBuilder, 'r');
            $regulations = $regBuilder
                ->orderBy('r.is_featured', 'DESC')
                ->orderBy('CASE WHEN r.is_featured = 1 THEN COALESCE(r.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
                ->orderBy('COALESCE(r.published_at, r.official_date, r.created_at)', 'DESC', false)
                ->orderBy('r.id', 'DESC')
                ->limit(10)
                ->get()->getResultArray();
        } catch (\Throwable) {
        }

        // 4. Bunga Rampai Pengetahuan (Multi-Pillar Knowledge Hub)
        // Consolidated GROUP BY query for tab counters & 3 latest items per category
        $knowledgeCounts = [
            'articles'    => 0,
            'templates'   => 0,
            'caseStudies' => 0,
            'faqs'        => 0,
        ];
        $articles = [];
        $templates = [];
        $caseStudies = [];
        $faqs = [];
        $mediaItems = [];

        try {
            $countRowsBuilder = $db->table('knowledge_articles')
                ->select('type, COUNT(*) AS cnt');
            PublicVisibilityGuard::applyPublicWorkflow($countRowsBuilder, '');
            $countRows = $countRowsBuilder->groupBy('type')->get()->getResultArray();
            $typeMap = [
                'article'    => 'articles',
                'template'   => 'templates',
                'case_study' => 'caseStudies',
                'faq'        => 'faqs',
            ];
            foreach ($countRows as $cr) {
                $mappedKey = $typeMap[$cr['type'] ?? ''] ?? null;
                if ($mappedKey !== null) {
                    $knowledgeCounts[$mappedKey] = (int) ($cr['cnt'] ?? 0);
                }
            }

            // 3 Artikel Terbaru
            $artBuilder = $db->table('knowledge_articles ka')
                ->select('ka.*, u.name AS author_name, fa.path AS cover_path')
                ->join('users u', 'u.id = ka.author_id', 'left')
                ->join('file_assets fa', 'fa.id = ka.cover_file_id AND fa.visibility = "public" AND fa.deleted_at IS NULL', 'left')
                ->where('ka.type', 'article');
            PublicVisibilityGuard::applyPublicWorkflow($artBuilder, 'ka');
            $articles = $artBuilder
                ->orderBy('ka.featured', 'DESC')
                ->orderBy('CASE WHEN ka.featured = 1 THEN COALESCE(ka.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
                ->orderBy('COALESCE(ka.published_at, ka.created_at)', 'DESC', false)
                ->orderBy('ka.id', 'DESC')
                ->limit(3)
                ->get()->getResultArray();

            // 3 Template Dokumen Terbaru
            $tplBuilder = $db->table('knowledge_articles ka')
                ->select('ka.*, fa.path AS cover_path, fa.mime_type')
                ->join('file_assets fa', 'fa.id = ka.cover_file_id AND fa.visibility = "public" AND fa.deleted_at IS NULL', 'left')
                ->where('ka.type', 'template');
            PublicVisibilityGuard::applyPublicWorkflow($tplBuilder, 'ka');
            $templates = $tplBuilder
                ->orderBy('ka.featured', 'DESC')
                ->orderBy('CASE WHEN ka.featured = 1 THEN COALESCE(ka.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
                ->orderBy('COALESCE(ka.published_at, ka.created_at)', 'DESC', false)
                ->orderBy('ka.id', 'DESC')
                ->limit(3)
                ->get()->getResultArray();

            // 3 Studi Kasus Terbaru
            $csBuilder = $db->table('knowledge_articles ka')
                ->select('ka.*, u.name AS author_name')
                ->join('users u', 'u.id = ka.author_id', 'left')
                ->where('ka.type', 'case_study');
            PublicVisibilityGuard::applyPublicWorkflow($csBuilder, 'ka');
            $caseStudies = $csBuilder
                ->orderBy('ka.featured', 'DESC')
                ->orderBy('CASE WHEN ka.featured = 1 THEN COALESCE(ka.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
                ->orderBy('COALESCE(ka.published_at, ka.created_at)', 'DESC', false)
                ->orderBy('ka.id', 'DESC')
                ->limit(3)
                ->get()->getResultArray();

            // 3 FAQ Terbaru
            $faqBuilder = $db->table('knowledge_articles ka')
                ->where('ka.type', 'faq');
            PublicVisibilityGuard::applyPublicWorkflow($faqBuilder, 'ka');
            $faqs = $faqBuilder
                ->orderBy('ka.id', 'ASC')
                ->limit(3)
                ->get()->getResultArray();

            $stats['total_media'] = (int) $db->table('knowledge_media')
                ->where('workflow_status', 'published')
                ->where('visibility', 'public')
                ->countAllResults();

            $mediaItems = $db->table('knowledge_media km')
                ->select('km.*, fa.path AS file_path, fa.mime_type AS file_mime_type, ft.path AS thumb_path')
                ->join('file_assets fa', 'fa.id = km.file_id AND fa.visibility = "public" AND fa.deleted_at IS NULL', 'left')
                ->join('file_assets ft', 'ft.id = km.thumbnail_file_id AND ft.visibility = "public" AND ft.deleted_at IS NULL', 'left')
                ->where('km.workflow_status', 'published')
                ->where('km.visibility', 'public')
                ->orderBy('km.featured', 'DESC')
                ->orderBy('CASE WHEN km.featured = 1 THEN COALESCE(km.sort_order, 999999) ELSE 999999 END', 'ASC', false)
                ->orderBy('COALESCE(km.published_at, km.created_at)', 'DESC', false)
                ->orderBy('km.id', 'DESC')
                ->limit(10)
                ->get()->getResultArray();
            $this->enrichHomeMediaItems($mediaItems);
        } catch (\Throwable) {
        }

        // 5. Procurement Stages (Tahapan Siklus PBJ) + Jumlah Regulasi Terkait per Tahap
        $stages = [];
        $stageRegCounts = [];
        try {
            $stages = $db->table('procurement_stages')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();

            $stageCountBuilder = $db->table('regulations')
                ->select('stage_id, COUNT(*) AS cnt')
                ->where('stage_id IS NOT NULL', null, false);
            PublicVisibilityGuard::applyPublicWorkflow($stageCountBuilder, '');
            foreach ($stageCountBuilder->groupBy('stage_id')->get()->getResultArray() as $sr) {
                $stageRegCounts[(int) $sr['stage_id']] = (int) $sr['cnt'];
            }
        } catch (\Throwable) {
        }

        // 6. Event, Webinar & Bimtek Terbaru (Matches Event Gallery card details, 4 desktop / max 10 items)
        $upcomingEvents     = [];
        $upcomingEventsNear = [];
        $upcomingEventsFar  = [];
        $nowDatetime        = date('Y-m-d H:i:s');
        $escapedNow         = $db->escape($nowDatetime);

        try {
            $eventBuilder = $db->table('events e')
                ->select('e.*, fa.path AS cover_path, COALESCE(u.name, u.username, "Biro PBJ Setda Lampung") AS creator_name,
                          (SELECT COUNT(er.id) FROM event_registrations er WHERE er.event_id = e.id AND er.status IN ("registered", "attended", "confirmed", "promoted")) AS registered_count')
                ->join('file_assets fa', 'fa.id = e.cover_file_id AND fa.visibility = "public" AND fa.deleted_at IS NULL', 'left')
                ->join('users u', 'u.id = e.created_by', 'left');
            PublicVisibilityGuard::applyPublicEvents($eventBuilder, 'e');
            $rawEvents = $eventBuilder
                ->orderBy('e.is_featured', 'DESC')
                ->orderBy('CASE WHEN e.is_featured = 1 THEN COALESCE(e.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
                ->orderBy('e.start_at', 'DESC')
                ->orderBy('e.id', 'DESC')
                ->limit(10)
                ->get()->getResultArray();

            if (! empty($rawEvents)) {
                $upcomingEvents     = $this->enrichHomeEvents($rawEvents, $db);
                $upcomingEventsNear = array_values(array_filter(
                    $upcomingEvents,
                    static fn (array $item): bool => empty($item['is_past']) || ! empty($item['is_reg_open'])
                ));
            }
        } catch (\Throwable) {
        }

        // 7. Visitor Statistics Tracking
        $visitorStats = [];
        try {
            $visitorService = new \App\Services\VisitorStatisticService();
            $visitorService->recordHit('home');
            $visitorStats = $visitorService->getVisitorStats();
        } catch (\Throwable) {
        }

        // 8. Dynamic Landing Page CMS Data (Sliders, Announcements, Highlights, Portals, Testimonials, Team)
        $sliders = [];
        try {
            $sliders = $db->table('home_sliders')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable) {
        }

        $announcements = \App\Services\Landing\LandingChromeService::getActiveAnnouncements();

        $featureHighlights = \App\Services\Landing\LandingChromeService::getFeatureHighlights();

        $externalPortals = [];
        try {
            $externalPortals = $db->table('external_portals')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable) {
        }

        $testimonials = [];
        try {
            $testimonials = $db->table('testimonials')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable) {
        }

        $teamMembers = [];
        try {
            $teamMembers = $db->table('team_members')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable) {
        }

        return view('landing/home/index', [
            'isHome'            => true,
            'title'             => 'BegawiPengadaan | Platform Bimbingan Edukasi & Gerakan Akselerasi Wawasan PBJ',
            'pageTitle'         => 'BegawiPengadaan | Transformasi Digital Bimbingan Edukasi & Gerakan Akselerasi Wawasan PBJ',
            'metaDescription'   => 'Platform resmi terintegrasi Pembelajaran Pengadaan (Arena Belajar), Repositori Pengetahuan (Bunga Rampai), dan Pusat Regulasi Pengadaan Barang/Jasa Pemerintah Provinsi Lampung.',
            'metaKeywords'      => 'BegawiPengadaan, PBJ Lampung, Biro PBJ Setda Lampung, Arena Belajar, Bunga Rampai, Regulasi PBJ, Pengadaan Barang Jasa Pemerintah, LKPP, Transformasi Digital Bimbingan Edukasi & Gerakan Akselerasi Wawasan PBJ',
            'stats'              => $stats,
            'courses'            => $courses,
            'latestClasses'      => $latestClasses,
            'regulations'        => $regulations,
            'articles'           => $articles,
            'templates'          => $templates,
            'caseStudies'        => $caseStudies,
            'faqs'               => $faqs,
            'knowledgeCounts'    => $knowledgeCounts,
            'mediaItems'         => $mediaItems,
            'stages'             => $stages,
            'stageRegCounts'     => $stageRegCounts,
            'upcomingEvents'     => $upcomingEvents,
            'upcomingEventsNear' => $upcomingEventsNear,
            'upcomingEventsFar'  => $upcomingEventsFar,
            'visitorStats'      => $visitorStats,
            'sliders'           => $sliders,
            'announcements'     => $announcements,
            'featureHighlights' => $featureHighlights,
            'externalPortals'   => $externalPortals,
            'testimonials'      => $testimonials,
            'teamMembers'       => $teamMembers,
        ]);
    }

    public function about(): string
    {
        $db = db_connect();

        $stats = [
            'total_regulations'  => 0,
            'total_courses'      => 0,
            'total_certificates' => 0,
            'total_users'        => 0,
            'total_knowledge'    => 0,
        ];

        try {
            $regStatBuilder = $db->table('regulations');
            PublicVisibilityGuard::applyPublicWorkflow($regStatBuilder, '');
            $stats['total_regulations'] = (int) $regStatBuilder->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $courseStatBuilder = $db->table('courses');
            PublicVisibilityGuard::applyPublicCourses($courseStatBuilder, '');
            $stats['total_courses'] = (int) $courseStatBuilder->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $stats['total_certificates'] = (int) $db->table('certificates')
                ->where('status', 'issued')
                ->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $stats['total_users'] = (int) $db->table('users')
                ->where('deleted_at', null)
                ->where('account_status', 'active')
                ->countAllResults();
        } catch (\Throwable) {
        }

        try {
            $knowStatBuilder = $db->table('knowledge_articles');
            PublicVisibilityGuard::applyPublicWorkflow($knowStatBuilder, '');
            $stats['total_knowledge'] = (int) $knowStatBuilder->countAllResults();
        } catch (\Throwable) {
        }

        $pageBanner = \App\Services\Landing\LandingChromeService::getPageBanner('about');

        $teamMembers = [];
        try {
            $teamMembers = $db->table('team_members')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable) {
        }

        $featureHighlights = \App\Services\Landing\LandingChromeService::getFeatureHighlights();

        return view('landing/pages/about', [
            'title'             => 'Tentang BegawiPengadaan | Biro PBJ Setda Provinsi Lampung',
            'metaDescription'   => 'Profil resmi, visi, misi, nilai budaya kerja PATIK, struktur organisasi, dan 5 pilar ekosistem digital Biro Pengadaan Barang dan Jasa Sekretariat Daerah Provinsi Lampung.',
            'metaKeywords'      => 'tentang BegawiPengadaan, Biro PBJ Lampung, UKPBJ Lampung, pengadaan barang jasa Lampung, visi misi PBJ Lampung',
            'breadcrumbs'       => [
                ['label' => 'Tentang Kami'],
            ],
            'stats'             => $stats,
            'pageBanner'        => $pageBanner,
            'teamMembers'       => $teamMembers,
            'featureHighlights' => $featureHighlights,
        ]);
    }

    public function contact(): string
    {
        $db = db_connect();

        $contactInfo = [
            'phone'          => setting('organization.phone', '(0721) 481103'),
            'whatsapp'       => setting('helpdesk.wa_phone', '+62 851-1777-9783'),
            'whatsapp_link'  => 'https://wa.me/' . preg_replace('/[^0-9]/', '', setting('helpdesk.wa_phone', '6285117779783')) . '?text=' . rawurlencode('Halo Helpdesk Biro PBJ Setda Provinsi Lampung, saya ingin berkonsultasi mengenai: '),
            'email'          => setting('organization.email', 'biropbj@lampungprov.go.id'),
            'email_alt'      => setting('organization.email_alt', 'provlampunglpse@gmail.com'),
            'address'        => setting('organization.address', 'Gedung Biro Pengadaan Barang dan Jasa, Kompleks Kantor Gubernur Provinsi Lampung, Jl. Wolter Monginsidi No. 69, Teluk Betung, Bandar Lampung 35211'),
            'hours_weekday'  => setting('organization.hours_weekday', 'Senin – Kamis: 08.00 – 16.00 WIB'),
            'hours_friday'   => setting('organization.hours_friday', 'Jumat: 08.00 – 16.30 WIB'),
            'hours_weekend'  => setting('organization.hours_weekend', 'Sabtu – Minggu & Hari Libur Nasional: Tutup'),
            'maps_embed_url' => setting('organization.maps_embed_url', 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3971.970891823157!2d105.2570003!3d-5.4388889!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x2e40da4ea912bb29%3A0x633da4b46c645479!2sKantor%20Gubernur%20Lampung!5e0!3m2!1sid!2sid!4v1700000000000'),
            'maps_dir_link'  => setting('organization.maps_dir_link', setting('organization.google_maps_url', 'https://maps.google.com/?q=Kantor+Gubernur+Lampung')),
        ];

        // Align service categories with Workspace Helpdesk categories
        $serviceCategories = \App\Controllers\Workspace\ConsultationController::getCategories();

        $pageBanner = \App\Services\Landing\LandingChromeService::getPageBanner('contact');

        // Fitur Pelacakan Tiket (Lacak Tiket via No. Tiket)
        $trackedTicket = null;
        $trackCode = trim((string) $this->request->getGet('lacak'));
        if ($trackCode !== '') {
            try {
                $ticketRow = $db->table('contact_messages')->where('ticket_number', $trackCode)->get()->getRowArray();
                if ($ticketRow) {
                    $notes = \App\Models\Communication\ContactMessageModel::parseAdminNotes($ticketRow['admin_notes'] ?? null);
                    $ticketRow['public_threads'] = array_values(array_filter($notes['threads'] ?? [], static fn($th) => ($th['channel'] ?? 'portal') !== 'internal'));
                    $ticketRow['parsed_notes']   = $notes;
                    $trackedTicket = $ticketRow;
                }
            } catch (\Throwable) {
            }
        }

        // Generate Simple Math Captcha
        $cNum1 = rand(2, 9);
        $cNum2 = rand(1, 9);
        session()->set('contact_captcha_answer', $cNum1 + $cNum2);
        $captchaQuestion = "{$cNum1} + {$cNum2}";

        return view('landing/pages/contact', [
            'title'             => 'Hubungi Kami & Helpdesk PBJ | Biro Pengadaan Barang dan Jasa Lampung',
            'metaDescription'   => 'Layanan informasi resmi, konsultasi teknis, dan helpdesk LPSE Biro Pengadaan Barang dan Jasa Sekretariat Daerah Provinsi Lampung.',
            'metaKeywords'      => 'kontak BegawiPengadaan, helpdesk LPSE Lampung, biro PBJ Setda Lampung, alamat kantor gubernur lampung',
            'breadcrumbs'       => [
                ['label' => 'Hubungi Kami'],
            ],
            'contact'           => $contactInfo,
            'serviceCategories' => $serviceCategories,
            'pageBanner'        => $pageBanner,
            'trackedTicket'     => $trackedTicket,
            'trackCode'         => $trackCode,
            'captchaQuestion'   => $captchaQuestion,
        ]);
    }

    public function sendContact()
    {
        $throttler = service('throttler');
        $clientIp = $this->request->getIPAddress();
        if ($throttler->check('contact_' . md5($clientIp), 5, 60) === false) {
            return redirect()->back()
                ->withInput()
                ->with('contact_error', 'Terlalu banyak permintaan pengiriman pesan dari perangkat Anda. Silakan tunggu satu menit sebelum mencoba kembali.');
        }

        // Honeypot anti-bot validation
        $honeypot = trim((string) $this->request->getPost('website_url'));
        if ($honeypot !== '') {
            return redirect()->to(site_url('kontak#form-pesan'))->with('contact_error', 'Permintaan pengiriman tidak dapat diproses.');
        }

        // Simple Math Captcha validation
        $userCaptcha = trim((string) $this->request->getPost('captcha_answer'));
        $expectedCaptcha = session()->get('contact_captcha_answer');
        if ($expectedCaptcha !== null && (int) $userCaptcha !== (int) $expectedCaptcha) {
            return redirect()->back()
                ->withInput()
                ->with('contact_error', 'Jawaban verifikasi keamanan (captcha matematika) belum tepat. Silakan hitung kembali.');
        }

        $rules = [
            'name'         => 'required|min_length[3]|max_length[100]',
            'email'        => 'required|valid_email|max_length[150]',
            'phone'        => 'permit_empty|min_length[8]|max_length[20]',
            'organization' => 'permit_empty|max_length[150]',
            'service_type' => 'permit_empty|max_length[100]',
            'subject'      => 'required|min_length[3]|max_length[200]',
            'message'      => 'required|min_length[10]|max_length[3000]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()
                ->withInput()
                ->with('contact_error', 'Mohon lengkapi formulir dengan data yang valid: ' . implode(' ', $this->validator->getErrors()));
        }

        // Simpan ke database contact_messages
        $db = \Config\Database::connect();
        $ticketNumber = 'TKT-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

        $isLoggedIn = session()->get('isLoggedIn') === true;
        $userId     = $isLoggedIn ? (int) session()->get('user_id') : null;
        $senderName = substr((string) $this->request->getPost('name'), 0, 150);

        // Optional attachment upload
        $attachmentData = null;
        $file = $this->request->getFile('attachment');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            $allowedExt = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'jpg', 'jpeg', 'png', 'webp', 'zip', 'rar'];
            $ext = strtolower((string) $file->getClientExtension());
            if (! in_array($ext, $allowedExt, true)) {
                return redirect()->back()->withInput()->with('contact_error', 'Format berkas lampiran tidak didukung. Gunakan PDF, Office, Gambar, atau ZIP.');
            }

            $mimeType = $file->getMimeType();
            $disallowedMimes = ['application/x-php', 'text/x-php', 'application/x-httpd-php', 'application/x-sh', 'application/x-msdos-program', 'application/x-executable'];
            if (in_array(strtolower($mimeType), $disallowedMimes, true) || str_contains($mimeType, 'php') || str_contains($mimeType, 'script')) {
                return redirect()->back()->withInput()->with('contact_error', 'Tipe berkas tidak diizinkan demi alasan keamanan sistem.');
            }

            if ($file->getSize() > 1 * 1024 * 1024) {
                return redirect()->back()->withInput()->with('contact_error', 'Ukuran berkas lampiran maksimal 1 MB.');
            }

            $origName = $file->getClientName();
            $sizeBytes = (int) $file->getSize();
            $newName = 'pub_' . date('YmdHis') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
            $targetDir = WRITEPATH . 'uploads/consultations';
            if (! is_dir($targetDir)) {
                @mkdir($targetDir, 0775, true);
            }
            $file->move($targetDir, $newName);

            $sizeHuman = $sizeBytes >= 1048576
                ? number_format($sizeBytes / 1048576, 2) . ' MB'
                : number_format(max(1, $sizeBytes / 1024), 1) . ' KB';
            $relativePath = 'uploads/consultations/' . $newName;

            $fileAssetId = null;
            try {
                if ($db->tableExists('file_assets')) {
                    $nowH = date('Y-m-d H:i:s');
                    $fullH = WRITEPATH . ltrim($relativePath, '/\\');
                    $fileAssetId = (new \App\Services\FileStorageService())->registerFileAsset([
                        'disk'             => 'local',
                        'path'             => $relativePath,
                        'original_name'    => $origName,
                        'stored_name'      => $newName,
                        'extension'        => strtolower((string) $ext),
                        'mime_type'        => $mimeType,
                        'size_bytes'       => (int) $sizeBytes,
                        'checksum'         => @hash_file('sha256', $fullH) ?: null,
                        'visibility'       => 'restricted',
                        'lifecycle_status' => 'available',
                        'resource_type'    => 'consultation_attachment',
                        'uploaded_by'      => $userId ?: null,
                        'available_at'     => $nowH,
                        'created_at'       => $nowH,
                        'updated_at'       => $nowH,
                    ], $fullH);
                }
            } catch (\Throwable $e) {
                log_message('error', 'Insert file_assets failed in HomeController: ' . $e->getMessage());
            }

            $attachmentData = [
                'file_id'    => $fileAssetId,
                'name'       => $origName,
                'path'       => $relativePath,
                'url'        => $fileAssetId ? site_url('file/' . $fileAssetId) : '',
                'ext'        => strtoupper($ext),
                'mime'       => $mimeType,
                'size_bytes' => $sizeBytes,
                'size_human' => $sizeHuman,
            ];
        }

        $detailLog = 'Tiket konsultasi diajukan melalui portal publik.' . ($isLoggedIn ? ' (Pengguna Terdaftar)' : '');
        if ($attachmentData) {
            $detailLog .= ' Disertai lampiran: ' . $attachmentData['name'];
        }

        $initialNotes = [
            'user_id'       => $userId,
            'priority'      => 'normal',
            'assigned_to'   => null,
            'internal_note' => '',
            'attachments'   => $attachmentData ? [$attachmentData] : [],
            'threads'       => [],
            'logs'          => [
                [
                    'time'       => date('Y-m-d H:i:s'),
                    'actor'      => $senderName,
                    'actor_role' => $isLoggedIn ? 'user' : 'guest',
                    'action'     => 'Tiket Dibuat',
                    'detail'     => $detailLog,
                ],
            ],
        ];

        $insertId = 0;
        $db->transStart();
        try {
            $db->table('contact_messages')->insert([
                'ticket_number'    => $ticketNumber,
                'sender_name'      => $senderName,
                'sender_email'     => substr((string) $this->request->getPost('email'), 0, 150),
                'sender_phone'     => substr((string) $this->request->getPost('phone'), 0, 50),
                'service_category' => substr((string) $this->request->getPost('service_type'), 0, 100),
                'subject'          => substr((string) $this->request->getPost('subject'), 0, 255),
                'message'          => (string) $this->request->getPost('message'),
                'status'           => 'unread',
                'admin_notes'      => json_encode($initialNotes, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'created_at'       => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ]);
            $insertId = (int) $db->insertID();
            if (! empty($fileAssetId) && $insertId > 0) {
                try {
                    $db->table('file_assets')->where('id', (int) $fileAssetId)->update(['resource_id' => $insertId]);
                } catch (\Throwable) {
                }
            }

            // Catat log audit di dalam transaksi
            $auditService = new \App\Services\AuditService();
            $auditService->log($userId, 'contact.inquiry_submitted', 'contact_messages', $ticketNumber, 0, [
                'name'         => substr((string) $this->request->getPost('name'), 0, 100),
                'email'        => substr((string) $this->request->getPost('email'), 0, 100),
                'service_type' => substr((string) $this->request->getPost('service_type'), 0, 100),
                'subject'      => substr((string) $this->request->getPost('subject'), 0, 150),
            ]);
            $db->transComplete();

            if ($db->transStatus()) {
                try {
                    (new \App\Services\NotificationService())->sendShared(
                        'shared:helpdesk',
                        'contact_inquiry_received',
                        "Pesan Masuk Publik Baru #{$ticketNumber}",
                        "Pesan dari {$senderName}: \"" . mb_strimwidth((string) $this->request->getPost('subject'), 0, 100, '...') . "\"",
                        [
                            'ticket_number' => $ticketNumber,
                            'sender_name'   => $senderName,
                            'url'           => site_url('dashboard/komunikasi/pesan-masuk/detail/' . $insertId),
                        ],
                        $userId > 0 ? $userId : null
                    );
                } catch (\Throwable) {
                }
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Contact message save error: ' . $e->getMessage());
        }

        // Refresh captcha for next request
        session()->remove('contact_captcha_answer');

        if ($isLoggedIn) {
            $successMsg = 'Terima kasih! Tiket ' . $ticketNumber . ' berhasil dibuat. Karena Anda telah masuk, Anda dapat melihat riwayat dan saling membalas pesan secara langsung melalui Ruang Kerja (Workspace) Anda.';
            return redirect()->to(site_url('workspace/konsultasi/detail/' . $ticketNumber))->with('success', $successMsg);
        }

        return redirect()->to(site_url('kontak#form-pesan'))
            ->with('contact_success', 'Terima kasih atas pesan Anda! Tiket ' . $ticketNumber . ' berhasil dibuat dan telah diteruskan ke Helpdesk Biro Pengadaan Barang dan Jasa Provinsi Lampung. Anda dapat memantau statusnya di form lacak tiket dengan nomor ' . $ticketNumber . '.');
    }

    public function subscribeNewsletter()
    {
        $throttler = service('throttler');
        $clientIp = $this->request->getIPAddress();
        if ($throttler->check('newsletter_' . md5($clientIp), 5, 60) === false) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(429)->setJSON(['status' => 'error', 'message' => 'Terlalu banyak permintaan. Silakan tunggu beberapa saat lagi.']);
            }
            return redirect()->back()->with('newsletter_error', 'Terlalu banyak permintaan. Silakan tunggu beberapa saat lagi.');
        }

        $email = trim((string) $this->request->getPost('email'));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Alamat email tidak valid.']);
            }
            return redirect()->back()->with('newsletter_error', 'Alamat email tidak valid.');
        }

        $db = \Config\Database::connect();
        $db->transStart();
        try {
            $existing = $db->table('newsletter_subscribers')->where('email', $email)->get()->getRow();
            if (! $existing) {
                $db->table('newsletter_subscribers')->insert([
                    'email'         => $email,
                    'status'        => 'subscribed',
                    'subscribed_at' => date('Y-m-d H:i:s'),
                    'created_at'    => date('Y-m-d H:i:s'),
                    'updated_at'    => date('Y-m-d H:i:s'),
                ]);
            }
            $db->transComplete();
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Newsletter subscribe DB error: ' . $e->getMessage());
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['status' => 'success', 'message' => 'Terima kasih telah berlangganan newsletter BegawiPengadaan!']);
        }
        return redirect()->back()->with('newsletter_success', 'Terima kasih telah berlangganan newsletter BegawiPengadaan!');
    }


    public function survey(): string
    {
        $surveyModel = new \App\Models\SatisfactionSurveyModel();
        $stats = $surveyModel->getAggregateStats();

        $pageBanner = \App\Services\Landing\LandingChromeService::getPageBanner('survey');

        return view('landing/survey/index', [
            'pageTitle'       => 'Survei Kepuasan Pengguna (IKM) | BegawiPengadaan Provinsi Lampung',
            'metaDescription' => 'Survei Kepuasan Masyarakat (IKM) Biro Pengadaan Barang dan Jasa Provinsi Lampung. Sampaikan aspirasi, penilaian, dan evaluasi layanan Anda secara transparan dan akuntabel.',
            'breadcrumbs'     => [
                ['label' => 'Beranda', 'url' => site_url('/')],
                ['label' => 'Survei Kepuasan Pengguna'],
            ],
            'stats'           => $stats,
            'pageBanner'      => $pageBanner,
        ]);
    }

    /**
     * Endpoint JSON untuk menyegarkan tantangan captcha matematika survei secara aman (multi-tab).
     */
    public function refreshSurveyCaptcha()
    {
        $captcha = self::generateSurveyCaptchaChallenge();

        return $this->response->setJSON([
            'success'  => true,
            'token'    => $captcha['token'],
            'question' => $captcha['question'],
        ]);
    }

    /**
     * Membuat tantangan captcha matematika terikat token untuk formulir survei publik/workspace.
     */
    public static function generateSurveyCaptchaChallenge(bool $forceNew = true): array
    {
        $session  = session();
        $captchas = (array) $session->get('survey_captchas');
        $current  = $session->get('survey_captcha_current');

        if (! $forceNew && is_array($current) && ! empty($current['token']) && ! empty($current['question']) && array_key_exists($current['token'], $captchas)) {
            return $current;
        }

        $num1  = random_int(2, 9);
        $num2  = random_int(1, 9);
        $token = bin2hex(random_bytes(8));
        $challenge = [
            'token'    => $token,
            'question' => "{$num1} + {$num2}",
        ];

        $captchas[$token] = $num1 + $num2;
        if (count($captchas) > 15) {
            $captchas = array_slice($captchas, -15, null, true);
        }

        $session->set('survey_captchas', $captchas);
        $session->set('survey_captcha_current', $challenge);
        $session->set('survey_captcha_answer', $num1 + $num2);

        return $challenge;
    }

    public function submitSurvey()
    {
        $wantsJson = $this->request->isAJAX()
            || str_contains(strtolower((string) $this->request->getHeaderLine('Accept')), 'application/json')
            || $this->request->getGet('ajax') === '1';

        $errorResponse = function (int $statusCode, string $message) use ($wantsJson) {
            if ($wantsJson) {
                return $this->response->setStatusCode($statusCode)->setJSON([
                    'success' => false,
                    'message' => $message,
                ]);
            }

            return redirect()->back()->withInput()->with('survey_error', $message)->with('error', $message);
        };

        $throttler = service('throttler');
        $clientIp  = $this->request->getIPAddress();
        if ($throttler->check('survey_' . md5($clientIp), 5, 60) === false) {
            return $errorResponse(429, 'Terlalu banyak pengiriman survei dari perangkat Anda. Silakan tunggu beberapa saat.');
        }

        // 1. Honeypot check for bots
        $honeypot = trim((string) $this->request->getPost('website_url'));
        if ($honeypot !== '') {
            return $errorResponse(422, 'Permintaan pengiriman survei tidak valid (indikasi bot).');
        }

        // 2. Fail-closed Simple Math Captcha verification (token-scoped multi-tab + legacy CLI fallback)
        $isLoggedIn      = session()->get('isLoggedIn') === true;
        $captchaToken    = trim((string) $this->request->getPost('captcha_token'));
        $userCaptcha     = trim((string) $this->request->getPost('captcha_answer'));
        $captchasMap     = (array) session()->get('survey_captchas');
        $expectedCaptcha = null;

        if ($captchaToken !== '' && array_key_exists($captchaToken, $captchasMap)) {
            $expectedCaptcha = $captchasMap[$captchaToken];
        } elseif ($captchaToken === '') {
            $expectedCaptcha = session()->get('survey_captcha_answer');
        }

        if (
            $expectedCaptcha === null
            || $userCaptcha === ''
            || ! preg_match('/^-?\d+$/', $userCaptcha)
            || (int) $userCaptcha !== (int) $expectedCaptcha
        ) {
            return $errorResponse(422, 'Jawaban verifikasi keamanan (captcha matematika) belum tepat atau sesi formulir telah kedaluwarsa. Silakan muat ulang soal dan coba kembali.');
        }

        // 3. Validasi Rating Keseluruhan & Aspek Aktif (tolak nilai di luar 1..5)
        $rawRating = $this->request->getPost('rating_overall');
        if ($rawRating === null || $rawRating === '' || ! is_numeric($rawRating)) {
            return $errorResponse(422, 'Silakan pilih rating kepuasan keseluruhan terlebih dahulu (skala 1–5).');
        }
        $rating = (int) $rawRating;
        if ($rating < 1 || $rating > 5) {
            return $errorResponse(422, 'Nilai rating kepuasan harus berada di antara 1 sampai 5.');
        }

        $surveyModel   = new \App\Models\SatisfactionSurveyModel();
        $activeAspects = $surveyModel->getSurveyAspects(true);
        $activeCols    = array_column($activeAspects, 'input_name');

        $parseAspectRating = static function ($rawVal, int $fallback, bool $isActive) {
            if (! $isActive) {
                return null;
            }
            if ($rawVal === null || $rawVal === '') {
                return $fallback;
            }
            if (! is_numeric($rawVal)) {
                return false;
            }
            $val = (int) $rawVal;
            if ($val < 1 || $val > 5) {
                return false;
            }
            return $val;
        };

        $serviceAccess     = $parseAspectRating($this->request->getPost('service_access_rating'), $rating, in_array('service_access_rating', $activeCols, true) || empty($activeCols));
        $serviceRegulation = $parseAspectRating($this->request->getPost('service_regulation_rating'), $rating, in_array('service_regulation_rating', $activeCols, true) || empty($activeCols));
        $serviceLearning   = $parseAspectRating($this->request->getPost('service_learning_rating'), $rating, in_array('service_learning_rating', $activeCols, true) || empty($activeCols));
        $serviceHelpdesk   = $parseAspectRating($this->request->getPost('service_helpdesk_rating'), $rating, in_array('service_helpdesk_rating', $activeCols, true) || empty($activeCols));

        if ($serviceAccess === false || $serviceRegulation === false || $serviceLearning === false || $serviceHelpdesk === false) {
            return $errorResponse(422, 'Nilai penilaian per aspek harus berada di antara 1 sampai 5 bintang.');
        }

        // 4. Perbaikan bug is_anonymous: checkbox HTML tidak mengirim field saat unchecked jika tanpa hidden input
        $rawAnonymous = $this->request->getPost('is_anonymous');
        if ($rawAnonymous === null) {
            $isAnonymous = ! $isLoggedIn;
        } else {
            $isAnonymous = ! in_array(strtolower(trim((string) $rawAnonymous)), ['0', 'false', 'off', ''], true);
        }

        // 5. Validasi Whitelist Peran & Rekomendasi
        $respondentRole = trim((string) $this->request->getPost('respondent_role'));
        if ($respondentRole === '') {
            return $errorResponse(422, 'Silakan pilih Kategori / Peran Pengguna terlebih dahulu.');
        }
        if (! in_array($respondentRole, \App\Models\SatisfactionSurveyModel::ROLE_OPTIONS, true)) {
            return $errorResponse(422, 'Kategori / Peran Pengguna yang dipilih tidak valid.');
        }

        $recommendation = trim((string) ($this->request->getPost('recommendation') ?: 'Pasti Merekomendasikan'));
        if (! in_array($recommendation, \App\Models\SatisfactionSurveyModel::RECOMMENDATION_OPTIONS, true)) {
            return $errorResponse(422, 'Pilihan rekomendasi layanan tidak valid.');
        }

        // 6. Penanganan aman Identitas & Teks Panjang UTF-8 (mb_substr hingga 5.000 karakter)
        $cleanText = static function (?string $val, int $maxChars): ?string {
            if ($val === null) {
                return null;
            }
            $val = str_replace(["\r\n", "\r"], "\n", $val);
            $val = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $val) ?? $val;
            $val = trim($val);
            if ($val === '') {
                return null;
            }
            return mb_substr($val, 0, $maxChars, 'UTF-8');
        };

        $name        = $isAnonymous ? 'Anonim' : ($cleanText((string) $this->request->getPost('respondent_name'), 150) ?? 'Anonim');
        $institution = $isAnonymous ? null : $cleanText((string) $this->request->getPost('respondent_institution'), 150);
        $contact     = $isAnonymous ? null : $cleanText((string) $this->request->getPost('respondent_contact'), 100);
        $feedback    = $cleanText((string) $this->request->getPost('feedback'), 5000);

        if (! $isLoggedIn && ! $isAnonymous) {
            if ($name === 'Anonim' || $institution === null || $contact === null) {
                return $errorResponse(422, 'Silakan lengkapi Nama Lengkap, Instansi / Perusahaan, dan No. WhatsApp / Email atau pilih opsi Anonim.');
            }
        }

        $ticketNumber = $surveyModel->generateTicketNumber();

        $data = [
            'ticket_number'              => $ticketNumber,
            'rating_overall'             => $rating,
            'service_access_rating'      => $serviceAccess,
            'service_regulation_rating'  => $serviceRegulation,
            'service_learning_rating'    => $serviceLearning,
            'service_helpdesk_rating'    => $serviceHelpdesk,
            'respondent_role'            => mb_substr($respondentRole, 0, 100, 'UTF-8'),
            'is_anonymous'               => $isAnonymous ? 1 : 0,
            'respondent_name'            => $name,
            'respondent_institution'     => $institution,
            'respondent_contact'         => $contact,
            'feedback'                   => $feedback,
            'recommendation'             => mb_substr($recommendation, 0, 50, 'UTF-8'),
            'ip_address'                 => substr((string) $this->request->getIPAddress(), 0, 45),
            'user_agent'                 => mb_substr((string) $this->request->getUserAgent(), 0, 255, 'UTF-8'),
        ];

        $db = \Config\Database::connect();
        $db->transStart();
        try {
            $inserted = $surveyModel->insert($data);
            if ($inserted === false) {
                throw new \RuntimeException('Model insert failed: ' . json_encode($surveyModel->errors()));
            }
            $insertedId = (int) $surveyModel->getInsertID();
            if ($insertedId <= 0) {
                $insertedId = (int) $db->insertID();
            }
            $auditService = new \App\Services\AuditService();
            $actorId = $isLoggedIn ? (int) session()->get('user_id') : null;
            $auditService->log($actorId, 'survey.satisfaction_submitted', 'survey', 'satisfaction_surveys', $insertedId, [
                'ticket_number'   => $ticketNumber,
                'rating_overall'  => $rating,
                'respondent_role' => $respondentRole,
                'is_anonymous'    => $isAnonymous ? 1 : 0,
                'feedback_length' => $feedback !== null ? mb_strlen($feedback, 'UTF-8') : 0,
            ]);
            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaction failed during satisfaction survey commit.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', 'Satisfaction Survey insert error: ' . $e->getMessage());
            return $errorResponse(500, 'Terjadi kesalahan sistem saat menyimpan survei. Silakan coba kembali sesaat lagi.');
        }

        // Consume used captcha & prepare fresh challenge for "Isi Survei Baru"
        if ($captchaToken !== '' && isset($captchasMap[$captchaToken])) {
            unset($captchasMap[$captchaToken]);
            session()->set('survey_captchas', $captchasMap);
        }
        session()->remove('survey_captcha_answer');
        $nextCaptcha = self::generateSurveyCaptchaChallenge();

        $indonesianMonths = [
            'January'   => 'Januari',
            'February'  => 'Februari',
            'March'     => 'Maret',
            'April'     => 'April',
            'May'       => 'Mei',
            'June'      => 'Juni',
            'July'      => 'Juli',
            'August'    => 'Agustus',
            'September' => 'September',
            'October'   => 'Oktober',
            'November'  => 'November',
            'December'  => 'Desember',
        ];
        $formattedDate = strtr(date('d F Y, H:i'), $indonesianMonths) . ' WIB';

        $ratingLabels = [
            1 => 'Sangat Tidak Puas',
            2 => 'Kurang Puas',
            3 => 'Cukup Puas',
            4 => 'Puas',
            5 => 'Sangat Puas',
        ];

        if ($wantsJson) {
            return $this->response->setStatusCode(200)->setJSON([
                'success'         => true,
                'ticket_number'   => $ticketNumber,
                'rating_overall'  => $rating,
                'rating_label'    => $ratingLabels[$rating] ?? 'Puas',
                'respondent_role' => $respondentRole,
                'submitted_at'    => $formattedDate,
                'next_captcha'    => $nextCaptcha,
                'message'         => 'Terima kasih atas partisipasi Anda! Penilaian Anda telah berhasil tercatat dalam Sistem IKM BegawiPengadaan.',
            ]);
        }

        return redirect()->to(site_url('survei-kepuasan'))
            ->with('survey_success', true)
            ->with('ticket_number', $ticketNumber)
            ->with('rating_overall', $rating)
            ->with('rating_label', $ratingLabels[$rating] ?? 'Puas')
            ->with('respondent_role', $respondentRole)
            ->with('submitted_at', $formattedDate);
    }

    public function forbiddenPreview(): string
    {
        return $this->errorPreview(
            'Akses Ditolak',
            'Anda tidak memiliki izin untuk mengakses halaman ini.',
            '403'
        );
    }

    public function notFoundPreview(): string
    {
        return $this->errorPreview(
            'Halaman Tidak Ditemukan',
            'Halaman yang Anda cari tidak tersedia atau telah dipindahkan.',
            '404'
        );
    }

    public function serverErrorPreview(): string
    {
        return $this->errorPreview(
            'Terjadi Gangguan Sistem',
            'Sistem sedang mengalami kendala. Silakan coba kembali beberapa saat lagi.',
            '500'
        );
    }

    private function errorPreview(
        string $pageTitle,
        string $message,
        string $statusCode
    ): string {
        return view('landing/home/error_preview', [
            'title' => $statusCode . ' | ' . $pageTitle . ' | BegawiPengadaan',
            'metaDescription' => $message,
            'pageTitle' => $pageTitle,
            'message' => $message,
            'statusCode' => $statusCode,
        ]);
    }

    /**
     * Lengkapi baris event landing dengan metadata kartu yang konsisten dengan Galeri Event (/event).
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<string, mixed>>
     */
    private function enrichHomeEvents(array $rows, \CodeIgniter\Database\ConnectionInterface $db): array
    {
        $nowTs   = time();
        $pastIds = [];
        foreach ($rows as $row) {
            $eid   = (int) ($row['id'] ?? 0);
            $endTs = ! empty($row['end_at']) ? strtotime((string) $row['end_at']) : 0;
            if ($eid > 0 && $endTs > 0 && $endTs < $nowTs) {
                $pastIds[] = $eid;
            }
        }

        $selfPacedMap = [];
        if ($pastIds !== []) {
            $assetRows = $db->table('file_assets')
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
                $sp     = is_array($parsed) ? ($parsed['self_paced'] ?? []) : [];
                if (! empty($sp['enabled']) && (empty($sp['extended_until']) || strtotime((string) $sp['extended_until']) >= $nowTs)) {
                    $selfPacedMap[$eid] = true;
                }
            }

            foreach ($pastIds as $eid) {
                if (isset($seenIds[$eid])) {
                    continue;
                }
                $filePath = WRITEPATH . 'uploads/events/assessments/assessment_' . $eid . '.json';
                if (is_file($filePath)) {
                    $parsed = json_decode((string) @file_get_contents($filePath), true);
                    $sp     = is_array($parsed) ? ($parsed['self_paced'] ?? []) : [];
                    if (! empty($sp['enabled']) && (empty($sp['extended_until']) || strtotime((string) $sp['extended_until']) >= $nowTs)) {
                        $selfPacedMap[$eid] = true;
                    }
                }
            }
        }

        $shortMonths = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
            7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];

        return array_map(function (array $row) use ($nowTs, $selfPacedMap, $shortMonths): array {
            $startTs      = ! empty($row['start_at']) && $row['start_at'] !== '0000-00-00 00:00:00' ? strtotime((string) $row['start_at']) : $nowTs;
            $endTs        = ! empty($row['end_at']) && $row['end_at'] !== '0000-00-00 00:00:00' ? strtotime((string) $row['end_at']) : $startTs;
            $capacity     = (int) ($row['capacity'] ?? 0);
            $regCount     = (int) ($row['registered_count'] ?? 0);
            $isUnlimited  = ($capacity <= 0);
            $remaining    = $isUnlimited ? null : max(0, $capacity - $regCount);
            $isPast       = $endTs < $nowTs;
            $isSelfPaced  = ! empty($selfPacedMap[(int) ($row['id'] ?? 0)]);
            $status       = strtolower((string) ($row['status'] ?? 'draft'));

            $regOpenAt  = ! empty($row['registration_open_at']) && $row['registration_open_at'] !== '0000-00-00 00:00:00'
                ? strtotime((string) $row['registration_open_at']) : null;
            $regCloseAt = ! empty($row['registration_close_at']) && $row['registration_close_at'] !== '0000-00-00 00:00:00'
                ? strtotime((string) $row['registration_close_at']) : null;

            $isRegOpen = false;
            if (! in_array($status, ['cancelled', 'draft', 'archived'], true)) {
                if ($isSelfPaced) {
                    $isRegOpen = true;
                } elseif (($regOpenAt === null || $nowTs >= $regOpenAt)
                    && ($regCloseAt === null || $nowTs <= $regCloseAt)
                    && ! ($status === 'coming_soon' && $regOpenAt === null)
                    && ! ($status === 'finished' && $regCloseAt === null)) {
                    $isRegOpen = true;
                }
            }

            $typeLabel = match (strtolower((string) ($row['type'] ?? 'webinar'))) {
                'webinar'     => 'Webinar',
                'bimtek'      => 'Bimtek',
                'workshop'    => 'Workshop',
                'sosialisasi' => 'Sosialisasi',
                'seminar'     => 'Seminar',
                'pelatihan'   => 'Pelatihan',
                'rakor'       => 'Rapat Koordinasi',
                'klinik'      => 'Klinik Pengadaan',
                default       => ucfirst((string) ($row['type'] ?? 'Webinar')),
            };

            $mode      = strtolower((string) ($row['mode'] ?? 'online'));
            $modeLabel = match ($mode) {
                'online'  => 'Daring (Online)',
                'offline' => 'Tatap Muka (Luring)',
                'hybrid'  => 'Hybrid (Luring & Daring)',
                default   => ucfirst($mode),
            };

            $coverUrl = null;
            if (! empty($row['cover_file_id'])) {
                $coverUrl = site_url('file/' . (int) $row['cover_file_id']);
            } elseif (! empty($row['cover_path'])) {
                $coverUrl = str_starts_with((string) $row['cover_path'], 'http')
                    ? $row['cover_path']
                    : base_url($row['cover_path']);
            }

            $monthShort = $shortMonths[(int) date('n', $startTs)] ?? date('M', $startTs);

            return [
                'id'                    => (int) ($row['id'] ?? 0),
                'title'                 => (string) ($row['title'] ?? ''),
                'slug'                  => (string) ($row['slug'] ?? ''),
                'type'                  => (string) ($row['type'] ?? 'webinar'),
                'type_label'            => $typeLabel,
                'mode'                  => $mode,
                'mode_label'            => $modeLabel,
                'status'                => $status,
                'summary'               => ! empty($row['summary']) ? (string) $row['summary'] : mb_strimwidth(strip_tags((string) ($row['description'] ?? '')), 0, 150, '...'),
                'start_at'              => $row['start_at'] ?? null,
                'end_at'                => $row['end_at'] ?? null,
                'start_date'            => date('d', $startTs) . ' ' . $monthShort . ' ' . date('Y', $startTs),
                'start_day'             => date('d', $startTs),
                'start_month'           => $monthShort,
                'start_year'            => date('Y', $startTs),
                'time_range'            => date('H:i', $startTs) . ' - ' . date('H:i', $endTs) . ' WIB',
                'location'              => ! empty($row['location']) ? (string) $row['location'] : ($mode === 'online' ? 'Daring via Zoom / Platform Online' : 'Bandar Lampung'),
                'capacity'              => $capacity,
                'is_unlimited'          => $isUnlimited,
                'registered'            => $regCount,
                'remaining'             => $remaining,
                'is_past'               => $isPast,
                'is_self_paced'         => $isSelfPaced,
                'is_reg_open'           => $isRegOpen,
                'waitlist_enabled'      => (int) ($row['waitlist_enabled'] ?? 0),
                'certificate_enabled'   => (int) ($row['certificate_enabled'] ?? 0),
                'registration_open_at'  => $row['registration_open_at'] ?? null,
                'registration_close_at' => $row['registration_close_at'] ?? null,
                'cover_url'             => $coverUrl,
            ];
        }, $rows);
    }

    /**
     * Lengkapi item multimedia/artikel grafis dengan slides multi-gambar, preview URL, dan metrik.
     *
     * @param array<int, array<string, mixed>> $items
     */
    private function enrichHomeMediaItems(array &$items): void
    {
        foreach ($items as &$item) {
            $id   = (int) ($item['id'] ?? 0);
            $type = (string) ($item['type'] ?? 'image');
            $url  = (string) ($item['external_url'] ?? '');

            $youtubeId = null;
            if ($url !== '' && preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?|shorts|live)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $m)) {
                $youtubeId = $m[1];
            }

            $item['youtube_id']     = $youtubeId;
            $item['is_video']       = in_array($type, ['youtube', 'video_file'], true) || $youtubeId !== null;
            $item['video_file_url'] = ($type === 'video_file' && ! empty($item['file_id'])) ? site_url('file/' . (int) $item['file_id']) : null;

            if ($youtubeId !== null) {
                $item['preview_url'] = "https://img.youtube.com/vi/{$youtubeId}/hqdefault.jpg";
                $item['embed_url']   = "https://www.youtube.com/embed/{$youtubeId}?autoplay=1";
            } elseif (! empty($item['thumbnail_file_id'])) {
                $item['preview_url'] = site_url('file/' . (int) $item['thumbnail_file_id']);
                $item['embed_url']   = null;
            } elseif (! empty($item['cover_url'])) {
                $item['preview_url'] = (string) $item['cover_url'];
                $item['embed_url']   = null;
            } elseif (! empty($item['file_id']) && $type !== 'video_file') {
                $item['preview_url'] = site_url('file/' . (int) $item['file_id']);
                $item['embed_url']   = null;
            } elseif ($type === 'gallery') {
                $num = (($id % 9) + 1);
                $item['preview_url'] = base_url("assets/main/images/gallery/gallery-page-1-{$num}.jpg");
                $item['embed_url']   = null;
            } else {
                $num = (($id % 6) + 1);
                $item['preview_url'] = base_url("assets/main/images/event/event-1-{$num}.jpg");
                $item['embed_url']   = null;
            }

            $slides = [];
            if (! empty($item['slides_data'])) {
                $parsedSlides = is_string($item['slides_data']) ? json_decode($item['slides_data'], true) : $item['slides_data'];
                if (is_array($parsedSlides) && ! empty($parsedSlides)) {
                    foreach ($parsedSlides as $sIdx => $pSlide) {
                        $sUrl = $pSlide['url'] ?? (! empty($pSlide['file_id']) ? site_url('file/' . (int) $pSlide['file_id']) : '');
                        if (! empty($sUrl)) {
                            $slides[] = [
                                'url'       => $sUrl,
                                'is_video'  => ! empty($pSlide['is_video']),
                                'embed_url' => $pSlide['embed_url'] ?? '',
                                'title'     => $pSlide['title'] ?? (($item['title'] ?? '') . ' - Slide ' . ($sIdx + 1)),
                            ];
                        }
                    }
                }
            }

            if (empty($slides)) {
                $slides[] = [
                    'url'       => $item['preview_url'],
                    'is_video'  => $item['is_video'],
                    'embed_url' => $item['embed_url'] ?? '',
                    'video_url' => $item['video_file_url'] ?? '',
                    'title'     => $item['title'] ?? '',
                ];

                if ($type === 'gallery') {
                    $extraPhotos = array_values(array_unique([
                        (($id % 9) + 1),
                        ((($id + 2) % 9) + 1),
                        ((($id + 5) % 9) + 1),
                        ((($id + 7) % 9) + 1),
                    ]));
                    for ($s = 1, $cnt = count($extraPhotos); $s < $cnt; $s++) {
                        $slides[] = [
                            'url'       => base_url("assets/main/images/gallery/gallery-page-1-{$extraPhotos[$s]}.jpg"),
                            'is_video'  => false,
                            'embed_url' => '',
                            'title'     => ($item['title'] ?? '') . ' - Dokumentasi ' . ($s + 1),
                        ];
                    }
                } elseif ($type === 'image') {
                    $extraSlides = array_values(array_unique([
                        (($id % 6) + 1),
                        ((($id + 2) % 6) + 1),
                        ((($id + 4) % 6) + 1),
                    ]));
                    for ($s = 1, $cnt = count($extraSlides); $s < $cnt; $s++) {
                        $slides[] = [
                            'url'       => base_url("assets/main/images/event/event-1-{$extraSlides[$s]}.jpg"),
                            'is_video'  => false,
                            'embed_url' => '',
                            'title'     => ($item['title'] ?? '') . ' - Bagian ' . ($s + 1),
                        ];
                    }
                } elseif ($item['is_video']) {
                    $slides[] = [
                        'url'       => base_url('assets/main/images/event/event-1-' . ((($id + 1) % 6) + 1) . '.jpg'),
                        'is_video'  => false,
                        'embed_url' => '',
                        'title'     => ($item['title'] ?? '') . ' - Ringkasan Materi',
                    ];
                }
            }

            $item['slides']       = $slides;
            $item['slides_count'] = count($slides);

            if (empty($item['likes_count']) || (int) $item['likes_count'] <= 0) {
                $item['likes_count'] = 24 + (($id * 17) % 85);
            }
            if (empty($item['views_count']) || (int) $item['views_count'] <= 0) {
                $item['views_count'] = 160 + (($id * 53) % 720);
            }

            if (! empty($item['hashtags']) && is_string($item['hashtags'])) {
                $parsedTags = [];
                foreach (preg_split('/[\s,]+/', trim($item['hashtags'])) as $t) {
                    $t = trim((string) $t);
                    if ($t !== '') {
                        $parsedTags[] = str_starts_with($t, '#') ? $t : '#' . $t;
                    }
                }
                $item['hashtags'] = ! empty($parsedTags) ? $parsedTags : ['#PBJLampung'];
            } elseif (! is_array($item['hashtags']) || empty($item['hashtags'])) {
                if ($item['is_video']) {
                    $item['hashtags'] = ['#PBJLampung', '#TutorialSPSE', '#WebinarPBJ'];
                } elseif ($type === 'gallery') {
                    $item['hashtags'] = ['#PBJLampung', '#DokumentasiKegiatan', '#BiroPBJ'];
                } else {
                    $item['hashtags'] = ['#InfografikPBJ', '#PBJLampung', '#ArtikelGrafis'];
                }
            }
        }
        unset($item);
    }
}
