<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Services\AuditService;
use App\Services\LandingImageUploadService;
use App\Services\SystemSettingService;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Manajemen Konten & Pengaturan Landing Page di dalam Workspace.
 * Terbatas EKSKLUSIF untuk role 'administrator' & 'super_administrator'.
 */
class AdminLandingController extends BaseController
{
    private ConnectionInterface $db;
    private AuditService $audit;
    private SystemSettingService $settings;

    public const HIGHLIGHT_SECTIONS = [
        'pilar_begawi'        => ['name' => '5 Pilar Ekosistem Begawi', 'color' => '#0c5aa6', 'icon' => 'solar:layers-bold'],
        'budaya_patik'        => ['name' => '5 Budaya Kerja PATIK', 'color' => '#0284c7', 'icon' => 'solar:medal-ribbons-star-bold'],
        'hierarki_hukum'      => ['name' => '4 Hierarki Hukum PBJ', 'color' => '#10b981', 'icon' => 'solar:scale-bold'],
        'roadmap_lkpp'        => ['name' => '4 Level Roadmap LKPP', 'color' => '#f59e0b', 'icon' => 'solar:diploma-verified-bold'],
        'keamanan_sertifikat' => ['name' => '4 Pilar Keamanan Sertifikat', 'color' => '#6366f1', 'icon' => 'solar:shield-check-bold'],
    ];

    public const PAGE_BANNER_LABELS = [
        'about'              => 'Tentang Kami',
        'learning'           => 'Arena Belajar',
        'knowledge'          => 'Bunga Rampai',
        'regulation'         => 'Regulasi PBJ',
        'news'               => 'Berita PBJ',
        'events'             => 'Event & Agenda',
        'statistics'         => 'Statistik Publik',
        'certificate_verify' => 'Verifikasi Sertifikat',
        'contact'            => 'Kontak & Helpdesk',
        'survey'             => 'Survei Kepuasan (IKM)',
    ];

    /**
     * Peta elemen banner/CTA yang benar-benar tampil di tiap halaman publik (tanpa background gambar).
     */
    public const PAGE_BANNER_CAPABILITIES = [
        'about'              => ['badge' => true,  'search' => false, 'cta_box' => true,  'cta_btns' => true,  'note' => 'Badge tampil di kartu Zona Integritas kanan hero; Blok CTA tampil di bagian bawah halaman.'],
        'learning'           => ['badge' => false, 'search' => true,  'cta_box' => true,  'cta_btns' => true,  'note' => 'Menampilkan Judul Hero, Subjudul, Placeholder Cari Arena Belajar, serta Blok CTA Bawah.'],
        'knowledge'          => ['badge' => false, 'search' => true,  'cta_box' => true,  'cta_btns' => true,  'note' => 'Menampilkan Judul Hero, Subjudul, Placeholder Cari Bunga Rampai, serta Blok CTA Bawah.'],
        'regulation'         => ['badge' => false, 'search' => true,  'cta_box' => false, 'cta_btns' => false, 'note' => 'Menampilkan Judul Hero, Subjudul, dan Placeholder Pencarian Regulasi (tanpa badge hero & tanpa blok CTA bawah).'],
        'news'               => ['badge' => false, 'search' => true,  'cta_box' => true,  'cta_btns' => true,  'note' => 'Menampilkan Judul Hero, Subjudul, Placeholder Cari Berita, serta Blok CTA PPID di bagian bawah.'],
        'events'             => ['badge' => false, 'search' => true,  'cta_box' => false, 'cta_btns' => false, 'note' => 'Menampilkan Judul Hero, Subjudul, dan Placeholder Pencarian Agenda (tanpa badge hero & tanpa blok CTA bawah).'],
        'statistics'         => ['badge' => false, 'search' => false, 'cta_box' => true,  'cta_btns' => true,  'note' => 'Menampilkan Judul Hero, Subjudul, serta Blok CTA Bawah (tanpa badge hero & tanpa kotak pencarian).'],
        'certificate_verify' => ['badge' => true,  'search' => true,  'cta_box' => true,  'cta_btns' => true,  'note' => 'Menampilkan lengkap Eyebrow Badge, Judul Hero, Subjudul, Placeholder Cari Sertifikat, dan Blok CTA Bawah.'],
        'contact'            => ['badge' => true,  'search' => false, 'cta_box' => false, 'cta_btns' => false, 'note' => 'Menampilkan Eyebrow Badge, Judul Hero, dan Subjudul (tanpa kotak pencarian & tanpa blok CTA bawah).'],
        'survey'             => ['badge' => true,  'search' => false, 'cta_box' => false, 'cta_btns' => false, 'note' => 'Halaman Survei (/survei-kepuasan) hanya menampilkan Eyebrow Badge, Judul Hero, dan Subjudul Hero (tanpa pencarian & tanpa blok CTA bawah).'],
    ];

    public function __construct()
    {
        $this->db       = db_connect();
        $this->audit    = new AuditService();
        $this->settings = new SystemSettingService();
    }

    /**
     * Pembatasan ketat hanya untuk Administrator & Super Administrator (bukan admin_* partikel).
     */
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
                redirect()->to(site_url('workspace'))->with('error', 'Akses ditolak: Modul Kelola Landing Page khusus Administrator dan Super Administrator.')
            );
        }
        return $userId;
    }

    private function baseViewData(string $title, array $breadcrumbTail = []): array
    {
        $roles = (array) session()->get('roles');
        return [
            'pageTitle'      => $title . ' | Workspace Admin',
            'breadcrumbTitle'=> $title,
            'breadcrumbTail' => array_merge(
                [
                    ['label' => 'Admin', 'url' => route_to('workspace.admin.home')],
                    ['label' => 'Kelola Landing', 'url' => route_to('workspace.admin.landing')],
                ],
                $breadcrumbTail
            ),
            'userName'       => (string) (session()->get('name') ?: session()->get('username') ?: 'Administrator'),
            'isSuperAdmin'   => in_array('super_administrator', $roles, true),
        ];
    }

    // =========================================================================
    // 1. HUB RINGKASAN KELOLA LANDING PAGE
    // =========================================================================
    public function index()
    {
        $this->assertAdminOnly();
        $allSettings = $this->settings->getAll();

        $summary = [
            'sliders_active'       => (int) $this->db->table('home_sliders')->where('is_active', 1)->countAllResults(),
            'sliders_total'        => (int) $this->db->table('home_sliders')->countAllResults(),
            'announcements_active' => (int) $this->db->table('site_announcements')->where('is_active', 1)->countAllResults(),
            'announcements_total'  => (int) $this->db->table('site_announcements')->countAllResults(),
            'popup_enabled'        => ($allSettings['announcement']['popup_enabled'] ?? '1') === '1',
            'banners_total'        => (int) $this->db->table('page_banners')->countAllResults(),
            'highlights_active'    => (int) $this->db->table('feature_highlights')->where('is_active', 1)->countAllResults(),
            'highlights_total'     => (int) $this->db->table('feature_highlights')->countAllResults(),
            'portals_active'       => (int) $this->db->table('external_portals')->where('is_active', 1)->countAllResults(),
            'portals_total'        => (int) $this->db->table('external_portals')->countAllResults(),
            'testimonials_active'  => (int) $this->db->table('testimonials')->where('is_active', 1)->countAllResults(),
            'testimonials_total'   => (int) $this->db->table('testimonials')->countAllResults(),
            'team_active'          => (int) $this->db->table('team_members')->where('is_active', 1)->countAllResults(),
            'team_total'           => (int) $this->db->table('team_members')->countAllResults(),
            'helpdesk_topics'      => (int) $this->db->table('helpdesk_topics')->where('is_active', 1)->countAllResults(),
            'wa_enabled'           => ($allSettings['helpdesk']['wa_enabled'] ?? '1') === '1',
            'spotlight_count'      => (int) $this->db->table('programs')->where('featured', 1)->countAllResults()
                + (int) $this->db->table('courses')->where('featured', 1)->countAllResults()
                + (int) $this->db->table('learning_classes')->where('featured', 1)->countAllResults()
                + (int) $this->db->table('knowledge_articles')->where('featured', 1)->countAllResults()
                + (int) $this->db->table('knowledge_media')->where('featured', 1)->countAllResults()
                + (int) $this->db->table('regulations')->where('is_featured', 1)->countAllResults()
                + (int) $this->db->table('news')->where('is_featured', 1)->countAllResults()
                + (int) $this->db->table('events')->where('is_featured', 1)->countAllResults(),
        ];

        return view('main/workspace/pages/admin/landing/index', array_merge(
            $this->baseViewData('Pusat Kelola Landing Page'),
            [
                'breadcrumbTail' => [['label' => 'Admin', 'url' => route_to('workspace.admin.home')], ['label' => 'Kelola Landing', 'url' => '']],
                'summary'        => $summary,
                'org'            => $allSettings['organization'] ?? [],
            ]
        ));
    }

    // =========================================================================
    // 2. HERO SLIDERS (home_sliders)
    // =========================================================================
    public function sliders()
    {
        $this->assertAdminOnly();
        $sliders = $this->db->table('home_sliders')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $nextOrder = (int) (($this->db->table('home_sliders')->selectMax('sort_order', 'm')->get()->getRowArray()['m'] ?? 0)) + 1;

        return view('main/workspace/pages/admin/landing/sliders', array_merge(
            $this->baseViewData('Slider & Hero Beranda', [['label' => 'Slider Hero', 'url' => '']]),
            ['sliders' => $sliders, 'nextOrder' => $nextOrder]
        ));
    }

    public function saveSlider()
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->validate(['title' => 'required|max_length[255]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id       = (int) $this->request->getPost('id');
        $existing = $id > 0 ? $this->db->table('home_sliders')->where('id', $id)->get()->getRowArray() : null;
        $imageUrl = trim((string) ($this->request->getPost('image_url') ?: ($existing['image_url'] ?? 'assets/main/images/backgrounds/slider-1-1.png')));
        $uploaded = LandingImageUploadService::upload($this->request->getFile('image_file'), 'sliders', $imageUrl, 'home_slider');
        if (! empty($uploaded)) {
            $imageUrl = $uploaded;
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'badge_text'            => trim((string) $this->request->getPost('badge_text')),
            'title'                 => trim((string) $this->request->getPost('title')),
            'subtitle'              => trim((string) $this->request->getPost('subtitle')),
            'image_url'             => $imageUrl ?: 'assets/main/images/backgrounds/slider-1-1.png',
            'button_text'           => trim((string) $this->request->getPost('button_text')),
            'button_url'            => trim((string) $this->request->getPost('button_url')),
            'secondary_button_text' => trim((string) $this->request->getPost('secondary_button_text')),
            'secondary_button_url'  => trim((string) $this->request->getPost('secondary_button_url')),
            'sort_order'            => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'is_active'             => $this->request->getPost('is_active') ? 1 : 0,
            'updated_at'            => $now,
        ];

        if ($existing) {
            $this->db->table('home_sliders')->where('id', $id)->update($data);
            $this->audit->log($actorId, 'landing.slider.updated', 'landing', 'home_sliders', $id, $data);
            $msg = 'Slide hero beranda berhasil diperbarui.';
        } else {
            $data['created_at'] = $now;
            $this->db->table('home_sliders')->insert($data);
            $newId = (int) $this->db->insertID();
            $this->audit->log($actorId, 'landing.slider.created', 'landing', 'home_sliders', $newId, $data);
            $msg = 'Slide hero beranda baru berhasil ditambahkan.';
        }

        return redirect()->to(route_to('workspace.admin.landing.sliders'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Tersimpan', 'message' => $msg, 'badge' => 'Slider Hero',
        ]);
    }

    public function toggleSlider(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('home_sliders')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Slide tidak ditemukan.');
        }
        $next = ! empty($row['is_active']) ? 0 : 1;
        $this->db->table('home_sliders')->where('id', $id)->update(['is_active' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
        $this->audit->log($actorId, 'landing.slider.toggled', 'landing', 'home_sliders', $id, ['is_active' => $next]);
        return redirect()->to(route_to('workspace.admin.landing.sliders'))->with('success', 'Status slide diubah menjadi ' . ($next ? 'Aktif' : 'Nonaktif') . '.');
    }

    public function duplicateSlider(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('home_sliders')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Slide tidak ditemukan.');
        }
        $max = (int) (($this->db->table('home_sliders')->selectMax('sort_order', 'm')->get()->getRowArray()['m'] ?? 0)) + 1;
        $now = date('Y-m-d H:i:s');
        unset($row['id']);
        $row['title']      = '[Salinan] ' . $row['title'];
        $row['sort_order'] = $max;
        $row['is_active']  = 0;
        $row['created_at'] = $now;
        $row['updated_at'] = $now;
        $this->db->table('home_sliders')->insert($row);
        $this->audit->log($actorId, 'landing.slider.duplicated', 'landing', 'home_sliders', (int) $this->db->insertID(), $row);
        return redirect()->to(route_to('workspace.admin.landing.sliders'))->with('success', 'Slide berhasil diduplikasi sebagai draf nonaktif.');
    }

    public function deleteSlider(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('home_sliders')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $this->db->table('home_sliders')->where('id', $id)->delete();
            $this->audit->log($actorId, 'landing.slider.deleted', 'landing', 'home_sliders', $id, $row);
        }
        return redirect()->to(route_to('workspace.admin.landing.sliders'))->with('success', 'Slide hero berhasil dihapus.');
    }

    // =========================================================================
    // 3. POPUP PENGUMUMAN (site_announcements + announcement settings)
    // =========================================================================
    private function buildAnnouncementSources(): array
    {
        $resolveImg = static function (?string $relOrUrl, ?int $fileId, string $fallback): string {
            $relOrUrl = trim((string) $relOrUrl);
            if ($relOrUrl !== '') {
                if (str_starts_with($relOrUrl, 'http://') || str_starts_with($relOrUrl, 'https://')) {
                    return $relOrUrl;
                }
                $cleanRel = ltrim($relOrUrl, '/');
                if (is_file(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel))) {
                    return $cleanRel;
                }
            }
            if ($fileId !== null && $fileId > 0) {
                return 'index.php/file/' . $fileId;
            }
            if ($relOrUrl !== '') {
                return ltrim($relOrUrl, '/');
            }
            return $fallback;
        };
        $toPreview = static function (string $imgVal): string {
            $imgVal = trim($imgVal);
            if (str_starts_with($imgVal, 'http://') || str_starts_with($imgVal, 'https://')) {
                return $imgVal;
            }
            $clean = ltrim($imgVal, '/');
            if (preg_match('#^(?:index\.php/)?file/(\d+)$#', $clean, $m)) {
                return site_url('file/' . $m[1]);
            }
            return base_url($clean);
        };
        $today = date('Y-m-d');
        $nowTs = time();

        $sources = [
            'class'      => [],
            'event'      => [],
            'regulation' => [],
            'news'       => [],
            'media'      => [],
        ];

        // 1. Kelas Pelatihan PBJ
        $classes = $this->db->table('learning_classes lc')
            ->select('lc.id, lc.code, lc.name, lc.description, lc.learning_method, lc.location_or_link, lc.start_at, lc.end_at, lc.registration_close_at, lc.cover_file_id, lc.cover_url, c.title AS course_title, c.cover_file_id AS c_file_id, c.cover_url AS c_url')
            ->join('courses c', 'c.id = lc.course_id', 'left')
            ->where('lc.deleted_at IS NULL', null, false)
            ->whereIn('lc.status', ['scheduled', 'active', 'open', 'published', 'ongoing'])
            ->orderBy('COALESCE(lc.start_at, lc.created_at)', 'DESC', false)
            ->orderBy('lc.id', 'DESC')
            ->limit(25)
            ->get()->getResultArray();

        foreach ($classes as $r) {
            $cid      = (int) $r['id'];
            $img      = $resolveImg($r['cover_url'] ?: $r['c_url'], ! empty($r['cover_file_id']) ? (int) $r['cover_file_id'] : (! empty($r['c_file_id']) ? (int) $r['c_file_id'] : null), 'assets/main/images/event/event-1-' . (($cid % 6) + 1) . '.jpg');
            $closeTs  = ! empty($r['registration_close_at']) ? strtotime((string) $r['registration_close_at']) : (! empty($r['end_at']) ? strtotime((string) $r['end_at']) : 0);
            $isOpen   = $closeTs === 0 || $closeTs >= $nowTs;
            $parts    = array_filter([
                ! empty($r['course_title']) ? 'Materi: ' . $r['course_title'] : null,
                ! empty($r['start_at']) ? 'Jadwal: ' . date('d M Y', strtotime((string) $r['start_at'])) : null,
                ! empty($r['learning_method']) ? 'Metode: ' . ucfirst((string) $r['learning_method']) : null,
                ! empty($r['registration_close_at']) ? 'Batas daftar: ' . date('d M Y', strtotime((string) $r['registration_close_at'])) : null,
            ]);
            $plainDesc = trim(strip_tags((string) ($r['description'] ?? '')));
            $desc      = $parts ? implode(' · ', $parts) : mb_strimwidth($plainDesc, 0, 200, '...');
            $endSuggest = $closeTs >= $nowTs ? date('Y-m-d', $closeTs) : '';

            $sources['class'][] = [
                'id'          => $cid,
                'source'      => 'class',
                'title'       => (string) $r['name'],
                'meta'        => ($r['code'] ?? '-') . (! empty($r['start_at']) ? ' · ' . date('d M Y', strtotime((string) $r['start_at'])) : ''),
                'badge_label' => $isOpen ? 'PENDAFTARAN KELAS DIBUKA' : 'KELAS PELATIHAN PBJ',
                'description' => mb_strimwidth($desc, 0, 220, '...'),
                'image_url'   => $img,
                'preview_src' => $toPreview($img),
                'cta_label'   => $isOpen ? 'Daftar Kelas Ini' : 'Lihat Detail Kelas',
                'cta_url'     => 'arena-belajar/kelas/' . $r['code'],
                'cta_presets' => ['Daftar Kelas Ini', 'Lihat Detail Kelas', 'Lihat Jadwal Kelas'],
                'start_date'  => $today,
                'end_date'    => $endSuggest,
            ];
        }

        // 2. Event & Agenda PBJ
        $events = $this->db->table('events e')
            ->select('e.id, e.title, e.slug, e.type, e.mode, e.start_at, e.end_at, e.registration_close_at, e.location, e.summary, e.description, e.cover_file_id, fa.path AS cover_path')
            ->join('file_assets fa', 'fa.id = e.cover_file_id AND fa.deleted_at IS NULL', 'left')
            ->where('e.deleted_at IS NULL', null, false)
            ->where('e.visibility', 'public')
            ->orderBy('COALESCE(e.start_at, e.created_at)', 'DESC', false)
            ->orderBy('e.id', 'DESC')
            ->limit(25)
            ->get()->getResultArray();

        foreach ($events as $r) {
            $eid     = (int) $r['id'];
            $img     = $resolveImg($r['cover_path'] ?? null, ! empty($r['cover_file_id']) ? (int) $r['cover_file_id'] : null, 'assets/main/images/event/event-1-' . (($eid % 6) + 1) . '.jpg');
            $endTs   = ! empty($r['end_at']) ? strtotime((string) $r['end_at']) : (! empty($r['start_at']) ? strtotime((string) $r['start_at']) : 0);
            $closeTs = ! empty($r['registration_close_at']) ? strtotime((string) $r['registration_close_at']) : $endTs;
            $isOpen  = $closeTs >= $nowTs;
            $rawSum  = trim(strip_tags((string) ($r['summary'] ?: $r['description'] ?: '')));
            $metaLine = array_filter([
                ! empty($r['start_at']) ? date('d M Y H:i', strtotime((string) $r['start_at'])) . ' WIB' : null,
                ! empty($r['location']) ? $r['location'] : ucfirst((string) ($r['mode'] ?? '')),
            ]);
            $desc = ($metaLine ? implode(' · ', $metaLine) . '. ' : '') . $rawSum;

            $sources['event'][] = [
                'id'          => $eid,
                'source'      => 'event',
                'title'       => (string) $r['title'],
                'meta'        => ucfirst((string) ($r['type'] ?? 'Event')) . (! empty($r['start_at']) ? ' · ' . date('d M Y', strtotime((string) $r['start_at'])) : ''),
                'badge_label' => 'AGENDA ' . strtoupper((string) ($r['type'] ?: 'EVENT PBJ')),
                'description' => mb_strimwidth($desc, 0, 220, '...'),
                'image_url'   => $img,
                'preview_src' => $toPreview($img),
                'cta_label'   => $isOpen ? 'Daftar Sekarang' : 'Lihat Jadwal & Detail',
                'cta_url'     => 'event/' . $r['slug'],
                'cta_presets' => ['Daftar Sekarang', 'Lihat Jadwal', 'Lihat Detail Event'],
                'start_date'  => $today,
                'end_date'    => $endTs >= $nowTs ? date('Y-m-d', $endTs) : '',
            ];
        }

        // 3. Regulasi PBJ
        $regs = $this->db->table('regulations r')
            ->select('r.id, r.title, r.slug, r.document_number, r.document_year, r.issuer_name, r.summary, r.cover_file_id, r.cover_image_path, fa.path AS cover_path')
            ->join('file_assets fa', 'fa.id = r.cover_file_id AND fa.deleted_at IS NULL', 'left')
            ->where('r.deleted_at IS NULL', null, false)
            ->where('r.workflow_status', 'published')
            ->where('r.visibility', 'public')
            ->orderBy('COALESCE(r.published_at, r.official_date, r.created_at)', 'DESC', false)
            ->orderBy('r.id', 'DESC')
            ->limit(25)
            ->get()->getResultArray();

        foreach ($regs as $r) {
            $rid  = (int) $r['id'];
            $img  = $resolveImg($r['cover_image_path'] ?: ($r['cover_path'] ?? null), ! empty($r['cover_file_id']) ? (int) $r['cover_file_id'] : null, 'assets/main/images/blog/blog-1-' . (($rid % 3) + 1) . '.jpg');
            $desc = trim(($r['issuer_name'] ? $r['issuer_name'] . '. ' : '') . strip_tags((string) ($r['summary'] ?? '')));

            $sources['regulation'][] = [
                'id'          => $rid,
                'source'      => 'regulation',
                'title'       => (! empty($r['document_number']) ? $r['document_number'] . ' — ' : '') . (string) $r['title'],
                'meta'        => trim((string) ($r['document_number'] ?? 'Regulasi')) . ' (' . ($r['document_year'] ?: '-') . ')',
                'badge_label' => 'REGULASI PBJ' . (! empty($r['document_year']) ? ' ' . $r['document_year'] : ''),
                'description' => mb_strimwidth($desc, 0, 220, '...'),
                'image_url'   => $img,
                'preview_src' => $toPreview($img),
                'cta_label'   => 'Baca Regulasi',
                'cta_url'     => 'regulasi/' . $r['slug'],
                'cta_presets' => ['Baca Regulasi', 'Lihat Detail Regulasi', 'Unduh Naskah'],
                'start_date'  => $today,
                'end_date'    => '',
            ];
        }

        // 4. Berita PBJ
        $newsRows = $this->db->table('news n')
            ->select('n.id, n.title, n.slug, n.summary, n.content, n.published_at, n.cover_file_id, fa.path AS cover_path')
            ->join('file_assets fa', 'fa.id = n.cover_file_id AND fa.deleted_at IS NULL', 'left')
            ->where('n.deleted_at IS NULL', null, false)
            ->where('n.workflow_status', 'published')
            ->where('n.visibility', 'public')
            ->orderBy('COALESCE(n.published_at, n.created_at)', 'DESC', false)
            ->orderBy('n.id', 'DESC')
            ->limit(25)
            ->get()->getResultArray();

        foreach ($newsRows as $r) {
            $nid  = (int) $r['id'];
            $img  = $resolveImg($r['cover_path'] ?? null, ! empty($r['cover_file_id']) ? (int) $r['cover_file_id'] : null, 'assets/main/images/blog/blog-2-' . (($nid % 9) + 1) . '.jpg');
            $desc = trim(strip_tags((string) ($r['summary'] ?: $r['content'] ?: '')));

            $sources['news'][] = [
                'id'          => $nid,
                'source'      => 'news',
                'title'       => (string) $r['title'],
                'meta'        => ! empty($r['published_at']) ? date('d M Y', strtotime((string) $r['published_at'])) : 'Terbit',
                'badge_label' => 'BERITA PBJ TERKINI',
                'description' => mb_strimwidth($desc, 0, 220, '...'),
                'image_url'   => $img,
                'preview_src' => $toPreview($img),
                'cta_label'   => 'Baca Selengkapnya',
                'cta_url'     => 'berita/' . $r['slug'],
                'cta_presets' => ['Baca Selengkapnya', 'Lihat Detail Berita'],
                'start_date'  => $today,
                'end_date'    => '',
            ];
        }

        // 5. Bunga Rampai (Khusus Media Grafis: type IN ['image', 'gallery'])
        $mediaRows = $this->db->table('knowledge_media km')
            ->select('km.id, km.type, km.title, km.caption, km.location, km.event_date, km.file_id, km.thumbnail_file_id, km.cover_url, km.slides_data, km.published_at, fa.path AS file_path, ft.path AS thumb_path')
            ->join('file_assets fa', 'fa.id = km.file_id AND fa.deleted_at IS NULL', 'left')
            ->join('file_assets ft', 'ft.id = km.thumbnail_file_id AND ft.deleted_at IS NULL', 'left')
            ->where('km.workflow_status', 'published')
            ->where('km.visibility', 'public')
            ->whereIn('km.type', ['image', 'gallery'])
            ->orderBy('COALESCE(km.published_at, km.created_at)', 'DESC', false)
            ->orderBy('km.id', 'DESC')
            ->limit(25)
            ->get()->getResultArray();

        foreach ($mediaRows as $r) {
            $mid      = (int) $r['id'];
            $isGal    = ($r['type'] ?? '') === 'gallery';
            $slideUrl = '';
            if (! empty($r['slides_data'])) {
                $parsed = is_string($r['slides_data']) ? json_decode($r['slides_data'], true) : $r['slides_data'];
                if (is_array($parsed) && ! empty($parsed[0])) {
                    $s0       = $parsed[0];
                    $slideUrl = $s0['url'] ?? (! empty($s0['file_id']) ? site_url('file/' . (int) $s0['file_id']) : '');
                }
            }
            $fallback = $isGal
                ? 'assets/main/images/gallery/gallery-page-1-' . (($mid % 9) + 1) . '.jpg'
                : 'assets/main/images/event/event-1-' . (($mid % 6) + 1) . '.jpg';

            if (! empty($r['thumbnail_file_id'])) {
                $img = 'file/' . (int) $r['thumbnail_file_id'];
            } elseif (! empty($r['cover_url'])) {
                $img = (string) $r['cover_url'];
            } elseif (! empty($r['file_id'])) {
                $img = 'file/' . (int) $r['file_id'];
            } elseif ($slideUrl !== '') {
                $img = $slideUrl;
            } elseif (! empty($r['thumb_path'])) {
                $img = (string) $r['thumb_path'];
            } elseif (! empty($r['file_path'])) {
                $img = (string) $r['file_path'];
            } else {
                $img = $fallback;
            }

            $desc = trim(strip_tags((string) ($r['caption'] ?? '')));
            if (! empty($r['location'])) {
                $desc = $r['location'] . ($desc !== '' ? '. ' . $desc : '');
            }

            $sources['media'][] = [
                'id'          => $mid,
                'source'      => 'media',
                'title'       => (string) $r['title'],
                'meta'        => ($isGal ? 'Galeri Foto' : 'Infografis') . (! empty($r['published_at']) ? ' · ' . date('d M Y', strtotime((string) $r['published_at'])) : ''),
                'badge_label' => $isGal ? 'GALERI GRAFIS PBJ' : 'INFOGRAFIS PBJ',
                'description' => mb_strimwidth($desc, 0, 220, '...'),
                'image_url'   => $img,
                'preview_src' => $toPreview($img),
                'cta_label'   => $isGal ? 'Lihat Galeri' : 'Lihat Infografis',
                'cta_url'     => $isGal ? 'bunga-rampai/galeri' : 'bunga-rampai/media',
                'cta_presets' => $isGal ? ['Lihat Galeri', 'Jelajahi Media Grafis', 'Lihat Detail'] : ['Lihat Infografis', 'Lihat Media Grafis', 'Lihat Detail'],
                'start_date'  => $today,
                'end_date'    => '',
            ];
        }

        return $sources;
    }

    public function announcements()
    {
        $this->assertAdminOnly();
        $items = $this->db->table('site_announcements')->orderBy('sort_order', 'ASC')->orderBy('id', 'DESC')->get()->getResultArray();
        $annSettings = $this->settings->getGroup('announcement');

        return view('main/workspace/pages/admin/landing/announcements', array_merge(
            $this->baseViewData('Popup Pengumuman Beranda', [['label' => 'Pengumuman', 'url' => '']]),
            [
                'items'         => $items,
                'popupEnabled'  => ($annSettings['popup_enabled'] ?? '1') === '1',
                'popupBadge'    => (string) ($annSettings['popup_badge'] ?? 'PENGUMUMAN RESMI PBJ PROVINSI LAMPUNG'),
                'sourceCatalog' => $this->buildAnnouncementSources(),
            ]
        ));
    }

    public function saveAnnouncementSettings()
    {
        $actorId = $this->assertAdminOnly();
        $data = [
            'popup_enabled' => $this->request->getPost('popup_enabled') ? '1' : '0',
            'popup_badge'   => trim((string) $this->request->getPost('popup_badge')) ?: 'PENGUMUMAN RESMI PBJ PROVINSI LAMPUNG',
        ];
        $this->settings->saveGroup('announcement', $data);
        $this->audit->log($actorId, 'landing.announcement.settings', 'site_settings', 'announcement', null, $data);
        return redirect()->to(route_to('workspace.admin.landing.announcements'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Pengaturan Disimpan', 'message' => 'Konfigurasi modal popup beranda telah diperbarui.', 'badge' => 'Popup Promo',
        ]);
    }

    public function saveAnnouncement()
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->validate(['title' => 'required|max_length[255]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id       = (int) $this->request->getPost('id');
        $existing = $id > 0 ? $this->db->table('site_announcements')->where('id', $id)->get()->getRowArray() : null;
        $imageUrl = trim((string) ($this->request->getPost('image_url') ?: ($existing['image_url'] ?? 'assets/main/images/event/event-details-top-img-1.jpg')));
        $uploaded = LandingImageUploadService::upload($this->request->getFile('image_file'), 'announcements', $imageUrl, 'site_announcement');
        if (! empty($uploaded)) {
            $imageUrl = $uploaded;
        }

        $startDate = trim((string) $this->request->getPost('start_date'));
        $endDate   = trim((string) $this->request->getPost('end_date'));
        $now       = date('Y-m-d H:i:s');

        $data = [
            'badge_label' => trim((string) ($this->request->getPost('badge_label') ?: 'PENGUMUMAN RESMI')),
            'title'       => trim((string) $this->request->getPost('title')),
            'description' => trim((string) $this->request->getPost('description')),
            'image_url'   => $imageUrl ?: 'assets/main/images/event/event-details-top-img-1.jpg',
            'cta_label'   => trim((string) ($this->request->getPost('cta_label') ?: 'Lihat Detail')),
            'cta_url'     => trim((string) ($this->request->getPost('cta_url') ?: 'event')),
            'start_date'  => $startDate !== '' ? $startDate : null,
            'end_date'    => $endDate !== '' ? $endDate : null,
            'sort_order'  => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
            'updated_at'  => $now,
        ];

        if ($existing) {
            $this->db->table('site_announcements')->where('id', $id)->update($data);
            $this->audit->log($actorId, 'landing.announcement.updated', 'site_announcements', 'site_announcement', $id, $data);
            $msg = 'Slide pengumuman berhasil diperbarui.';
        } else {
            $data['created_at'] = $now;
            $this->db->table('site_announcements')->insert($data);
            $this->audit->log($actorId, 'landing.announcement.created', 'site_announcements', 'site_announcement', (int) $this->db->insertID(), $data);
            $msg = 'Slide pengumuman baru berhasil ditambahkan.';
        }

        return redirect()->to(route_to('workspace.admin.landing.announcements'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Tersimpan', 'message' => $msg, 'badge' => 'Pengumuman',
        ]);
    }

    public function toggleAnnouncement(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('site_announcements')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Pengumuman tidak ditemukan.');
        }
        $next = ! empty($row['is_active']) ? 0 : 1;
        $this->db->table('site_announcements')->where('id', $id)->update(['is_active' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
        $this->audit->log($actorId, 'landing.announcement.toggled', 'site_announcements', 'site_announcement', $id, ['is_active' => $next]);
        return redirect()->to(route_to('workspace.admin.landing.announcements'))->with('success', 'Status pengumuman diperbarui.');
    }

    public function deleteAnnouncement(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('site_announcements')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $this->db->table('site_announcements')->where('id', $id)->delete();
            $this->audit->log($actorId, 'landing.announcement.deleted', 'site_announcements', 'site_announcement', $id, $row);
        }
        return redirect()->to(route_to('workspace.admin.landing.announcements'))->with('success', 'Slide pengumuman dihapus.');
    }

    // =========================================================================
    // 4. PROFIL LEMBAGA & PENGATURAN SITUS (site_settings)
    // =========================================================================
    public function institutionProfile()
    {
        $this->assertAdminOnly();
        $all = $this->settings->getAll();
        $missions = json_decode((string) ($all['vision_mission']['mission_items'] ?? '[]'), true);
        if (! is_array($missions)) {
            $missions = array_filter(array_map('trim', explode("\n", (string) ($all['vision_mission']['mission_items'] ?? ''))));
        }

        return view('main/workspace/pages/admin/landing/profile', array_merge(
            $this->baseViewData('Profil Lembaga & Pengaturan Situs', [['label' => 'Profil Lembaga', 'url' => '']]),
            [
                'general'       => $all['general'] ?? [],
                'organization'  => $all['organization'] ?? [],
                'social'        => $all['social'] ?? [],
                'footer'        => $all['footer'] ?? [],
                'visionMission' => $all['vision_mission'] ?? [],
                'philosophy'    => $all['philosophy'] ?? [],
                'pledge'        => $all['pledge'] ?? [],
                'missionRaw'    => implode("\n", $missions),
            ]
        ));
    }

    public function saveInstitutionProfile()
    {
        $actorId = $this->assertAdminOnly();
        $post    = $this->request->getPost();

        if (isset($post['organization']) && is_array($post['organization'])) {
            $org = $post['organization'];

            $currLogo = (string) $this->settings->get('organization', 'logo_url', 'assets/main/images/resources/logo-1.png');
            $upLogo   = LandingImageUploadService::upload($this->request->getFile('logo_file'), 'profile', trim((string) ($org['logo_url'] ?? '')) ?: $currLogo, 'institution_logo');
            $org['logo_url'] = $upLogo ?: (trim((string) ($org['logo_url'] ?? '')) ?: $currLogo);

            $currFooterLogo = (string) $this->settings->get('organization', 'logo_footer_url', 'assets/main/images/resources/site-footer-logo-2.png');
            $upFooterLogo   = LandingImageUploadService::upload($this->request->getFile('logo_footer_file'), 'profile', trim((string) ($org['logo_footer_url'] ?? '')) ?: $currFooterLogo, 'institution_footer_logo');
            $org['logo_footer_url'] = $upFooterLogo ?: (trim((string) ($org['logo_footer_url'] ?? '')) ?: $currFooterLogo);

            $currSeal = (string) $this->settings->get('organization', 'seal_url', 'assets/main/images/resources/seal-prov-lampung.png');
            $upSeal   = LandingImageUploadService::upload($this->request->getFile('seal_file'), 'profile', trim((string) ($org['seal_url'] ?? '')) ?: $currSeal, 'institution_seal');
            $org['seal_url'] = $upSeal ?: (trim((string) ($org['seal_url'] ?? '')) ?: $currSeal);

            if (! empty($post['vision_mission']['vision_statement'])) {
                $org['vision'] = trim((string) $post['vision_mission']['vision_statement']);
            }
            if (! empty($post['pledge']['maklumat_pelayanan'])) {
                $org['service_pledge'] = trim((string) $post['pledge']['maklumat_pelayanan']);
            }
            $this->settings->saveGroup('organization', $org);
        }

        foreach (['general', 'social', 'footer', 'philosophy', 'pledge'] as $grp) {
            if (isset($post[$grp]) && is_array($post[$grp])) {
                $this->settings->saveGroup($grp, $post[$grp]);
            }
        }

        if (isset($post['vision_mission']) && is_array($post['vision_mission'])) {
            $vm = $post['vision_mission'];
            if (isset($vm['mission_items_raw'])) {
                $lines = array_values(array_filter(array_map('trim', explode("\n", (string) $vm['mission_items_raw']))));
                $vm['mission_items'] = json_encode($lines, JSON_UNESCAPED_UNICODE);
                unset($vm['mission_items_raw']);
            }
            $this->settings->saveGroup('vision_mission', $vm);
        }

        $this->audit->log($actorId, 'landing.profile.updated', 'site_settings', 'organization', null, ['updated_groups' => array_keys($post)]);
        return redirect()->to(route_to('workspace.admin.landing.profile'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Profil Lembaga Disimpan', 'message' => 'Seluruh pengaturan identitas lembaga, visi-misi, kontak, dan footer telah disinkronkan ke Landing Page.', 'badge' => 'Site Settings',
        ]);
    }

    // =========================================================================
    // 5. BANNER & CTA 10 HALAMAN PUBLIK (page_banners — Tanpa Gambar)
    // =========================================================================
    public function pageBanners()
    {
        $this->assertAdminOnly();
        $banners = $this->db->table('page_banners')->orderBy('id', 'ASC')->get()->getResultArray();
        return view('main/workspace/pages/admin/landing/banners', array_merge(
            $this->baseViewData('Banner & CTA Halaman Publik', [['label' => 'Banner Halaman', 'url' => '']]),
            [
                'banners'          => $banners,
                'pageLabels'       => self::PAGE_BANNER_LABELS,
                'pageCapabilities' => self::PAGE_BANNER_CAPABILITIES,
            ]
        ));
    }

    public function savePageBanner()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $row     = $this->db->table('page_banners')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Banner halaman tidak ditemukan.');
        }

        $pKey = (string) ($row['page_key'] ?? '');
        $caps = self::PAGE_BANNER_CAPABILITIES[$pKey] ?? ['badge' => true, 'search' => true, 'cta_box' => true, 'cta_btns' => true];

        $data = [
            'hero_title'    => strip_tags(trim((string) $this->request->getPost('hero_title')), '<span><br><strong><em>'),
            'hero_subtitle' => trim((string) $this->request->getPost('hero_subtitle')),
            'updated_at'    => date('Y-m-d H:i:s'),
        ];

        if (! empty($caps['badge'])) {
            $data['hero_badge'] = trim((string) $this->request->getPost('hero_badge'));
        }
        if (! empty($caps['search'])) {
            $data['search_placeholder'] = trim((string) $this->request->getPost('search_placeholder')) ?: null;
        }
        if (! empty($caps['cta_box'])) {
            $data['cta_badge'] = trim((string) $this->request->getPost('cta_badge')) ?: null;
            $data['cta_title'] = trim((string) $this->request->getPost('cta_title')) ?: null;
            $data['cta_lead']  = trim((string) $this->request->getPost('cta_lead')) ?: null;
        }
        if (! empty($caps['cta_btns'])) {
            $data['cta_primary_btn_text']   = trim((string) $this->request->getPost('cta_primary_btn_text')) ?: null;
            $data['cta_primary_btn_url']    = trim((string) $this->request->getPost('cta_primary_btn_url')) ?: null;
            $data['cta_secondary_btn_text'] = trim((string) $this->request->getPost('cta_secondary_btn_text')) ?: null;
            $data['cta_secondary_btn_url']  = trim((string) $this->request->getPost('cta_secondary_btn_url')) ?: null;
        }

        $this->db->table('page_banners')->where('id', $id)->update($data);
        $this->audit->log($actorId, 'landing.banner.updated', 'page_banners', 'page_banner', $id, $data);

        return redirect()->to(route_to('workspace.admin.landing.banners'))->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Banner Halaman Diperbarui',
            'message' => 'Teks Hero & CTA untuk "' . (self::PAGE_BANNER_LABELS[$pKey] ?? $pKey) . '" berhasil disimpan dan langsung aktif di Landing Page.',
            'badge'   => strtoupper($pKey),
        ]);
    }

    // =========================================================================
    // 6. PILAR, BUDAYA PATIK, HIERARKI HUKUM, ROADMAP & KEAMANAN (feature_highlights)
    // =========================================================================
    public function highlights()
    {
        $this->assertAdminOnly();
        $section = trim((string) $this->request->getGet('section')) ?: 'pilar_begawi';
        if (! array_key_exists($section, self::HIGHLIGHT_SECTIONS)) {
            $section = 'pilar_begawi';
        }
        $all = $this->db->table('feature_highlights')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $counts = [];
        foreach (array_keys(self::HIGHLIGHT_SECTIONS) as $k) {
            $counts[$k] = count(array_filter($all, static fn($r) => ($r['section_key'] ?? '') === $k));
        }
        $items = array_values(array_filter($all, static fn($r) => ($r['section_key'] ?? '') === $section));

        return view('main/workspace/pages/admin/landing/highlights', array_merge(
            $this->baseViewData('Pilar, Budaya & Hierarki', [['label' => 'Pilar & Hierarki', 'url' => '']]),
            [
                'sections'       => self::HIGHLIGHT_SECTIONS,
                'currentSection' => $section,
                'counts'         => $counts,
                'items'          => $items,
            ]
        ));
    }

    public function saveHighlight()
    {
        $actorId = $this->assertAdminOnly();
        $section = trim((string) $this->request->getPost('section_key')) ?: 'pilar_begawi';
        if (! array_key_exists($section, self::HIGHLIGHT_SECTIONS)) {
            $section = 'pilar_begawi';
        }
        if (! $this->validate(['title' => 'required|max_length[255]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id   = (int) $this->request->getPost('id');
        $now  = date('Y-m-d H:i:s');
        $meta = self::HIGHLIGHT_SECTIONS[$section];
        $data = [
            'section_key' => $section,
            'code'        => trim((string) $this->request->getPost('code')) ?: null,
            'title'       => trim((string) $this->request->getPost('title')),
            'subtitle'    => trim((string) $this->request->getPost('subtitle')) ?: null,
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'icon_class'  => trim((string) $this->request->getPost('icon_class')) ?: $meta['icon'],
            'badge_text'  => trim((string) $this->request->getPost('badge_text')) ?: null,
            'color_hex'   => trim((string) $this->request->getPost('color_hex')) ?: $meta['color'],
            'link_url'    => trim((string) $this->request->getPost('link_url')) ?: null,
            'sort_order'  => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
            'updated_at'  => $now,
        ];

        if ($id > 0) {
            $this->db->table('feature_highlights')->where('id', $id)->update($data);
            $this->audit->log($actorId, 'landing.highlight.updated', 'feature_highlights', 'feature_highlight', $id, $data);
        } else {
            $data['created_at'] = $now;
            $this->db->table('feature_highlights')->insert($data);
            $this->audit->log($actorId, 'landing.highlight.created', 'feature_highlights', 'feature_highlight', (int) $this->db->insertID(), $data);
        }

        return redirect()->to(route_to('workspace.admin.landing.highlights') . '?section=' . urlencode($section))
            ->with('ws_status_modal', ['type' => 'success', 'title' => 'Tersimpan', 'message' => 'Item highlight berhasil disimpan.', 'badge' => $meta['name']]);
    }

    public function toggleHighlight(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('feature_highlights')->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Item tidak ditemukan.');
        }
        $next = ! empty($row['is_active']) ? 0 : 1;
        $this->db->table('feature_highlights')->where('id', $id)->update(['is_active' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
        $this->audit->log($actorId, 'landing.highlight.toggled', 'feature_highlights', 'feature_highlight', $id, ['is_active' => $next]);
        return redirect()->to(route_to('workspace.admin.landing.highlights') . '?section=' . urlencode((string) $row['section_key']))
            ->with('success', 'Status item highlight diperbarui.');
    }

    public function deleteHighlight(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('feature_highlights')->where('id', $id)->get()->getRowArray();
        $sec = $row['section_key'] ?? 'pilar_begawi';
        if ($row) {
            $this->db->table('feature_highlights')->where('id', $id)->delete();
            $this->audit->log($actorId, 'landing.highlight.deleted', 'feature_highlights', 'feature_highlight', $id, $row);
        }
        return redirect()->to(route_to('workspace.admin.landing.highlights') . '?section=' . urlencode((string) $sec))
            ->with('success', 'Item highlight berhasil dihapus.');
    }

    // =========================================================================
    // 7. PORTAL EKSTERNAL (external_portals)
    // =========================================================================
    public function portals()
    {
        $this->assertAdminOnly();
        $portals = $this->db->table('external_portals')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        return view('main/workspace/pages/admin/landing/portals', array_merge(
            $this->baseViewData('Portal Eksternal Ekosistem', [['label' => 'Portal Eksternal', 'url' => '']]),
            ['portals' => $portals]
        ));
    }

    public function savePortal()
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->validate(['name' => 'required|max_length[150]', 'url' => 'required|max_length[255]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id       = (int) $this->request->getPost('id');
        $existing = $id > 0 ? $this->db->table('external_portals')->where('id', $id)->get()->getRowArray() : null;
        $logoUrl  = trim((string) ($this->request->getPost('logo_url') ?: ($existing['logo_url'] ?? 'solar:server-square-bold')));
        $uploaded = LandingImageUploadService::upload($this->request->getFile('logo_file'), 'portals', $logoUrl, 'external_portal');
        if (! empty($uploaded)) {
            $logoUrl = $uploaded;
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'name'        => trim((string) $this->request->getPost('name')),
            'acronym'     => trim((string) $this->request->getPost('acronym')),
            'category'    => trim((string) ($this->request->getPost('category') ?: 'nasional')),
            'description' => trim((string) $this->request->getPost('description')),
            'url'         => trim((string) $this->request->getPost('url')),
            'logo_url'    => $logoUrl ?: 'solar:server-square-bold',
            'sort_order'  => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
            'updated_at'  => $now,
        ];

        if ($existing) {
            $this->db->table('external_portals')->where('id', $id)->update($data);
            $this->audit->log($actorId, 'landing.portal.updated', 'external_portals', 'external_portal', $id, $data);
        } else {
            $data['created_at'] = $now;
            $this->db->table('external_portals')->insert($data);
            $this->audit->log($actorId, 'landing.portal.created', 'external_portals', 'external_portal', (int) $this->db->insertID(), $data);
        }

        return redirect()->to(route_to('workspace.admin.landing.portals'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Tersimpan', 'message' => 'Data portal eksternal berhasil disimpan.', 'badge' => 'Portal Mitra',
        ]);
    }

    public function togglePortal(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('external_portals')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $next = ! empty($row['is_active']) ? 0 : 1;
            $this->db->table('external_portals')->where('id', $id)->update(['is_active' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
            $this->audit->log($actorId, 'landing.portal.toggled', 'external_portals', 'external_portal', $id, ['is_active' => $next]);
        }
        return redirect()->to(route_to('workspace.admin.landing.portals'))->with('success', 'Status portal diperbarui.');
    }

    public function deletePortal(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('external_portals')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $this->db->table('external_portals')->where('id', $id)->delete();
            $this->audit->log($actorId, 'landing.portal.deleted', 'external_portals', 'external_portal', $id, $row);
        }
        return redirect()->to(route_to('workspace.admin.landing.portals'))->with('success', 'Portal eksternal dihapus.');
    }

    // =========================================================================
    // 8. TESTIMONI PENGGUNA (testimonials)
    // =========================================================================
    public function testimonials()
    {
        $this->assertAdminOnly();
        $items = $this->db->table('testimonials')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        return view('main/workspace/pages/admin/landing/testimonials', array_merge(
            $this->baseViewData('Testimoni Pengguna', [['label' => 'Testimoni', 'url' => '']]),
            ['items' => $items]
        ));
    }

    public function saveTestimonial()
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->validate(['name' => 'required|max_length[150]', 'quote' => 'required'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id       = (int) $this->request->getPost('id');
        $existing = $id > 0 ? $this->db->table('testimonials')->where('id', $id)->get()->getRowArray() : null;
        $avatar   = trim((string) ($this->request->getPost('avatar_url') ?: ($existing['avatar_url'] ?? 'assets/main/images/testimonial/testimonial-1-1.jpg')));
        $uploaded = LandingImageUploadService::upload($this->request->getFile('avatar_file'), 'testimonials', $avatar, 'user_testimonial');
        if (! empty($uploaded)) {
            $avatar = $uploaded;
        }

        $rating = max(1, min(5, (int) ($this->request->getPost('rating') ?: 5)));
        $now    = date('Y-m-d H:i:s');
        $data   = [
            'name'             => trim((string) $this->request->getPost('name')),
            'role_title'       => trim((string) $this->request->getPost('role_title')),
            'organization'     => trim((string) $this->request->getPost('organization')),
            'avatar_url'       => $avatar ?: 'assets/main/images/testimonial/testimonial-1-1.jpg',
            'rating'           => $rating,
            'quote'            => trim((string) $this->request->getPost('quote')),
            'impact_statement' => trim((string) $this->request->getPost('impact_statement')),
            'category'         => trim((string) ($this->request->getPost('category') ?: 'opd')),
            'sort_order'       => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'is_active'        => $this->request->getPost('is_active') ? 1 : 0,
            'updated_at'       => $now,
        ];

        if ($existing) {
            $this->db->table('testimonials')->where('id', $id)->update($data);
            $this->audit->log($actorId, 'landing.testimonial.updated', 'testimonials', 'testimonial', $id, $data);
        } else {
            $data['created_at'] = $now;
            $this->db->table('testimonials')->insert($data);
            $this->audit->log($actorId, 'landing.testimonial.created', 'testimonials', 'testimonial', (int) $this->db->insertID(), $data);
        }

        return redirect()->to(route_to('workspace.admin.landing.testimonials'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Tersimpan', 'message' => 'Testimoni pengguna berhasil disimpan.', 'badge' => 'Testimoni',
        ]);
    }

    public function toggleTestimonial(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('testimonials')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $next = ! empty($row['is_active']) ? 0 : 1;
            $this->db->table('testimonials')->where('id', $id)->update(['is_active' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
            $this->audit->log($actorId, 'landing.testimonial.toggled', 'testimonials', 'testimonial', $id, ['is_active' => $next]);
        }
        return redirect()->to(route_to('workspace.admin.landing.testimonials'))->with('success', 'Status testimoni diperbarui.');
    }

    public function deleteTestimonial(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('testimonials')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $this->db->table('testimonials')->where('id', $id)->delete();
            $this->audit->log($actorId, 'landing.testimonial.deleted', 'testimonials', 'testimonial', $id, $row);
        }
        return redirect()->to(route_to('workspace.admin.landing.testimonials'))->with('success', 'Testimoni dihapus.');
    }

    // =========================================================================
    // 9. TIM INOVATOR (team_members)
    // =========================================================================
    public function teamMembers()
    {
        $this->assertAdminOnly();
        $members = $this->db->table('team_members')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        return view('main/workspace/pages/admin/landing/team', array_merge(
            $this->baseViewData('Tim Inovator & Pembina', [['label' => 'Tim Inovator', 'url' => '']]),
            ['members' => $members]
        ));
    }

    public function saveTeamMember()
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->validate(['name' => 'required|max_length[150]', 'role_title' => 'required|max_length[150]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $id       = (int) $this->request->getPost('id');
        $existing = $id > 0 ? $this->db->table('team_members')->where('id', $id)->get()->getRowArray() : null;
        $photoUrl = trim((string) ($this->request->getPost('photo_url') ?: ($existing['photo_url'] ?? 'assets/main/images/team/team-1-1.jpg')));
        $uploaded = LandingImageUploadService::upload($this->request->getFile('photo_file'), 'team', $photoUrl, 'team_member');
        if (! empty($uploaded)) {
            $photoUrl = $uploaded;
        }

        $badge = trim((string) $this->request->getPost('badge')) ?: 'Kolaborator';
        $now   = date('Y-m-d H:i:s');
        $data  = [
            'name'         => trim((string) $this->request->getPost('name')),
            'role_title'   => trim((string) $this->request->getPost('role_title')),
            'nip'          => trim((string) $this->request->getPost('nip')),
            'category'     => trim((string) ($this->request->getPost('category') ?: 'pembina')),
            'photo_url'    => $photoUrl ?: 'assets/main/images/team/team-1-1.jpg',
            'bio'          => trim((string) $this->request->getPost('bio')),
            'social_links' => json_encode(['badge' => $badge], JSON_UNESCAPED_UNICODE),
            'sort_order'   => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'is_active'    => $this->request->getPost('is_active') ? 1 : 0,
            'updated_at'   => $now,
        ];

        if ($existing) {
            $this->db->table('team_members')->where('id', $id)->update($data);
            $this->audit->log($actorId, 'landing.team.updated', 'team_members', 'team_member', $id, $data);
        } else {
            $data['created_at'] = $now;
            $this->db->table('team_members')->insert($data);
            $this->audit->log($actorId, 'landing.team.created', 'team_members', 'team_member', (int) $this->db->insertID(), $data);
        }

        return redirect()->to(route_to('workspace.admin.landing.team'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Tersimpan', 'message' => 'Data anggota tim berhasil disimpan.', 'badge' => 'Tim Inovator',
        ]);
    }

    public function toggleTeamMember(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('team_members')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $next = ! empty($row['is_active']) ? 0 : 1;
            $this->db->table('team_members')->where('id', $id)->update(['is_active' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
            $this->audit->log($actorId, 'landing.team.toggled', 'team_members', 'team_member', $id, ['is_active' => $next]);
        }
        return redirect()->to(route_to('workspace.admin.landing.team'))->with('success', 'Status anggota tim diperbarui.');
    }

    public function deleteTeamMember(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('team_members')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $this->db->table('team_members')->where('id', $id)->delete();
            $this->audit->log($actorId, 'landing.team.deleted', 'team_members', 'team_member', $id, $row);
        }
        return redirect()->to(route_to('workspace.admin.landing.team'))->with('success', 'Anggota tim dihapus.');
    }

    // =========================================================================
    // 10. WIDGET WHATSAPP HELPDESK (helpdesk.* + helpdesk_topics)
    // =========================================================================
    public function helpdesk()
    {
        $this->assertAdminOnly();
        $topics   = $this->db->table('helpdesk_topics')->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->get()->getResultArray();
        $settings = $this->settings->getGroup('helpdesk');

        return view('main/workspace/pages/admin/landing/helpdesk', array_merge(
            $this->baseViewData('Widget WhatsApp Helpdesk', [['label' => 'Helpdesk WA', 'url' => '']]),
            ['topics' => $topics, 'settings' => $settings]
        ));
    }

    public function saveHelpdeskSettings()
    {
        $actorId = $this->assertAdminOnly();
        $data = [
            'wa_enabled'      => $this->request->getPost('wa_enabled') ? '1' : '0',
            'wa_phone'        => preg_replace('/[^0-9]/', '', (string) $this->request->getPost('wa_phone')),
            'wa_title'        => trim((string) $this->request->getPost('wa_title')) ?: 'Helpdesk BegawiPengadaan',
            'wa_subtitle'     => trim((string) $this->request->getPost('wa_subtitle')) ?: 'Biro PBJ Prov. Lampung',
            'wa_teaser_text'  => trim((string) $this->request->getPost('wa_teaser_text')),
            'wa_welcome_text' => trim((string) $this->request->getPost('wa_welcome_text')),
        ];
        $this->settings->saveGroup('helpdesk', $data);
        $this->audit->log($actorId, 'landing.helpdesk.settings', 'site_settings', 'helpdesk', null, $data);
        return redirect()->to(route_to('workspace.admin.landing.helpdesk'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Pengaturan Disimpan', 'message' => 'Pengaturan widget floating WhatsApp Helpdesk berhasil diperbarui.', 'badge' => 'WhatsApp Widget',
        ]);
    }

    public function saveHelpdeskTopic()
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->validate(['topic_title' => 'required|max_length[150]', 'default_message' => 'required'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        $id   = (int) $this->request->getPost('id');
        $now  = date('Y-m-d H:i:s');
        $data = [
            'topic_title'     => trim((string) $this->request->getPost('topic_title')),
            'default_message' => trim((string) $this->request->getPost('default_message')),
            'icon_class'      => trim((string) $this->request->getPost('icon_class')) ?: 'solar:chat-round-dots-bold',
            'sort_order'      => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'is_active'       => $this->request->getPost('is_active') ? 1 : 0,
            'updated_at'      => $now,
        ];
        if ($id > 0) {
            $this->db->table('helpdesk_topics')->where('id', $id)->update($data);
            $this->audit->log($actorId, 'landing.helpdesk_topic.updated', 'helpdesk_topics', 'helpdesk_topic', $id, $data);
        } else {
            $data['created_at'] = $now;
            $this->db->table('helpdesk_topics')->insert($data);
            $this->audit->log($actorId, 'landing.helpdesk_topic.created', 'helpdesk_topics', 'helpdesk_topic', (int) $this->db->insertID(), $data);
        }
        return redirect()->to(route_to('workspace.admin.landing.helpdesk'))->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Topik Disimpan', 'message' => 'Topik cepat Helpdesk WhatsApp berhasil disimpan.', 'badge' => 'Helpdesk Topics',
        ]);
    }

    public function toggleHelpdeskTopic(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('helpdesk_topics')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $next = ! empty($row['is_active']) ? 0 : 1;
            $this->db->table('helpdesk_topics')->where('id', $id)->update(['is_active' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
            $this->audit->log($actorId, 'landing.helpdesk_topic.toggled', 'helpdesk_topics', 'helpdesk_topic', $id, ['is_active' => $next]);
        }
        return redirect()->to(route_to('workspace.admin.landing.helpdesk'))->with('success', 'Status topik WhatsApp diperbarui.');
    }

    public function deleteHelpdeskTopic(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row = $this->db->table('helpdesk_topics')->where('id', $id)->get()->getRowArray();
        if ($row) {
            $this->db->table('helpdesk_topics')->where('id', $id)->delete();
            $this->audit->log($actorId, 'landing.helpdesk_topic.deleted', 'helpdesk_topics', 'helpdesk_topic', $id, $row);
        }
        return redirect()->to(route_to('workspace.admin.landing.helpdesk'))->with('success', 'Topik cepat dihapus.');
    }

    // =========================================================================
    // 11. ITEM UNGGULAN & HERO CAROUSEL BERITA
    // =========================================================================
    private function resolveSpotlightMeta(string $feature): ?array
    {
        return match ($feature) {
            'program'           => ['table' => 'programs', 'feat' => 'featured', 'order' => 'carousel_order', 'has_carousel' => false],
            'course'            => ['table' => 'courses', 'feat' => 'featured', 'order' => 'carousel_order', 'has_carousel' => false],
            'class'             => ['table' => 'learning_classes', 'feat' => 'featured', 'order' => 'carousel_order', 'has_carousel' => false],
            'knowledge_article' => ['table' => 'knowledge_articles', 'feat' => 'featured', 'order' => 'carousel_order', 'has_carousel' => false],
            'knowledge_media'   => ['table' => 'knowledge_media', 'feat' => 'featured', 'order' => 'sort_order', 'has_carousel' => false],
            'regulation'        => ['table' => 'regulations', 'feat' => 'is_featured', 'order' => 'carousel_order', 'has_carousel' => false],
            'news'              => ['table' => 'news', 'feat' => 'is_featured', 'order' => 'carousel_order', 'has_carousel' => true],
            'event'             => ['table' => 'events', 'feat' => 'is_featured', 'order' => 'carousel_order', 'has_carousel' => false],
            default             => null,
        };
    }

    /**
     * Dorong item yang baru diaktifkan ke urutan No. 1 dan geser prioritas aktif lainnya (+1).
     */
    private function promoteSpotlightOrderToFirst(string $table, string $orderCol, int $activeId, ?string $extraColsUpdate = null): void
    {
        $now = date('Y-m-d H:i:s');
        $hasUpdatedAt = $this->db->fieldExists('updated_at', $table);

        $this->db->transStart();
        $this->db->table($table)
            ->where('id !=', $activeId)
            ->where("{$orderCol} IS NOT NULL", null, false)
            ->where("{$orderCol} >=", 1)
            ->set($orderCol, "{$orderCol} + 1", false)
            ->update();

        $upd = [$orderCol => 1];
        if ($hasUpdatedAt) {
            $upd['updated_at'] = $now;
        }
        $this->db->table($table)->where('id', $activeId)->update($upd);
        $this->db->transComplete();
    }

    public function spotlight()
    {
        $this->assertAdminOnly();
        $tab = trim((string) ($this->request->getGet('tab') ?: 'arena'));
        if (! in_array($tab, ['arena', 'knowledge', 'regulation', 'news', 'event'], true)) {
            $tab = 'arena';
        }

        $items = [];
        if ($tab === 'arena') {
            foreach ($this->db->table('programs')->where('deleted_at IS NULL')->where('status', 'published')->orderBy('featured', 'DESC')->orderBy('CASE WHEN featured = 1 THEN COALESCE(carousel_order, 999999) ELSE 999999 END', 'ASC', false)->orderBy('COALESCE(published_at, created_at)', 'DESC', false)->orderBy('id', 'DESC')->limit(80)->get()->getResultArray() as $r) {
                $items[] = ['feature' => 'program', 'type' => 'Program', 'id' => (int) $r['id'], 'title' => $r['title'], 'sub' => ($r['slug'] ?? '-') . (! empty($r['published_at']) ? ' · ' . date('d M Y', strtotime((string) $r['published_at'])) : ''), 'carousel_enabled' => 0, 'featured' => (int) ($r['featured'] ?? 0), 'order' => $r['carousel_order'] ?? null];
            }
            foreach ($this->db->table('courses')->where('deleted_at IS NULL')->where('status', 'published')->orderBy('featured', 'DESC')->orderBy('CASE WHEN featured = 1 THEN COALESCE(carousel_order, 999999) ELSE 999999 END', 'ASC', false)->orderBy('COALESCE(published_at, created_at)', 'DESC', false)->orderBy('id', 'DESC')->limit(100)->get()->getResultArray() as $r) {
                $items[] = ['feature' => 'course', 'type' => 'Course', 'id' => (int) $r['id'], 'title' => $r['title'], 'sub' => ($r['slug'] ?? '-') . (! empty($r['published_at']) ? ' · ' . date('d M Y', strtotime((string) $r['published_at'])) : ''), 'carousel_enabled' => 0, 'featured' => (int) ($r['featured'] ?? 0), 'order' => $r['carousel_order'] ?? null];
            }
            foreach ($this->db->table('learning_classes')->where('deleted_at IS NULL')->whereIn('status', ['scheduled', 'active', 'open', 'published', 'ongoing'])->orderBy('featured', 'DESC')->orderBy('CASE WHEN featured = 1 THEN COALESCE(carousel_order, 999999) ELSE 999999 END', 'ASC', false)->orderBy('COALESCE(start_at, created_at)', 'DESC', false)->orderBy('id', 'DESC')->limit(100)->get()->getResultArray() as $r) {
                $items[] = ['feature' => 'class', 'type' => 'Kelas/Batch', 'id' => (int) $r['id'], 'title' => $r['name'], 'sub' => ($r['code'] ?? '-') . (! empty($r['start_at']) ? ' · ' . date('d M Y', strtotime((string) $r['start_at'])) : ''), 'carousel_enabled' => 0, 'featured' => (int) ($r['featured'] ?? 0), 'order' => $r['carousel_order'] ?? null];
            }
        } elseif ($tab === 'knowledge') {
            foreach ($this->db->table('knowledge_articles')->where('deleted_at IS NULL')->where('workflow_status', 'published')->where('visibility', 'public')->orderBy('featured', 'DESC')->orderBy('CASE WHEN featured = 1 THEN COALESCE(carousel_order, 999999) ELSE 999999 END', 'ASC', false)->orderBy('COALESCE(published_at, created_at)', 'DESC', false)->orderBy('id', 'DESC')->limit(120)->get()->getResultArray() as $r) {
                $items[] = ['feature' => 'knowledge_article', 'type' => ucfirst((string) ($r['type'] ?? 'artikel')), 'id' => (int) $r['id'], 'title' => $r['title'], 'sub' => ($r['slug'] ?? '-') . (! empty($r['published_at']) ? ' · ' . date('d M Y', strtotime((string) $r['published_at'])) : ''), 'carousel_enabled' => 0, 'featured' => (int) ($r['featured'] ?? 0), 'order' => $r['carousel_order'] ?? null];
            }
            foreach ($this->db->table('knowledge_media')->where('workflow_status', 'published')->where('visibility', 'public')->orderBy('featured', 'DESC')->orderBy('CASE WHEN featured = 1 THEN COALESCE(sort_order, 999999) ELSE 999999 END', 'ASC', false)->orderBy('COALESCE(published_at, created_at)', 'DESC', false)->orderBy('id', 'DESC')->limit(80)->get()->getResultArray() as $r) {
                $items[] = ['feature' => 'knowledge_media', 'type' => 'Galeri ' . ucfirst((string) ($r['type'] ?? 'media')), 'id' => (int) $r['id'], 'title' => $r['title'], 'sub' => (! empty($r['published_at']) ? date('d M Y', strtotime((string) $r['published_at'])) : (! empty($r['created_at']) ? date('d M Y', strtotime((string) $r['created_at'])) : '-')), 'carousel_enabled' => 0, 'featured' => (int) ($r['featured'] ?? 0), 'order' => $r['sort_order'] ?? null];
            }
        } elseif ($tab === 'regulation') {
            foreach ($this->db->table('regulations')->where('deleted_at IS NULL')->where('workflow_status', 'published')->where('visibility', 'public')->orderBy('is_featured', 'DESC')->orderBy('CASE WHEN is_featured = 1 THEN COALESCE(carousel_order, 999999) ELSE 999999 END', 'ASC', false)->orderBy('COALESCE(published_at, official_date, created_at)', 'DESC', false)->orderBy('id', 'DESC')->limit(150)->get()->getResultArray() as $r) {
                $items[] = ['feature' => 'regulation', 'type' => 'Regulasi', 'id' => (int) $r['id'], 'title' => $r['title'], 'sub' => trim((string) ($r['document_number'] ?? '')) . ' (' . ($r['document_year'] ?? '-') . ')', 'carousel_enabled' => 0, 'featured' => (int) ($r['is_featured'] ?? 0), 'order' => $r['carousel_order'] ?? null];
            }
        } elseif ($tab === 'news') {
            foreach ($this->db->table('news')->where('deleted_at IS NULL')->where('workflow_status', 'published')->where('visibility', 'public')->orderBy('is_featured', 'DESC')->orderBy('carousel_enabled', 'DESC')->orderBy('CASE WHEN (is_featured = 1 OR carousel_enabled = 1) THEN COALESCE(carousel_order, 999999) ELSE 999999 END', 'ASC', false)->orderBy('COALESCE(published_at, created_at)', 'DESC', false)->orderBy('id', 'DESC')->limit(150)->get()->getResultArray() as $r) {
                $items[] = ['feature' => 'news', 'type' => 'Berita', 'id' => (int) $r['id'], 'title' => $r['title'], 'sub' => $r['published_at'] ? date('d M Y', strtotime((string) $r['published_at'])) : '-', 'carousel_enabled' => (int) ($r['carousel_enabled'] ?? 0), 'featured' => (int) ($r['is_featured'] ?? 0), 'order' => $r['carousel_order'] ?? null];
            }
        } else {
            foreach ($this->db->table('events')->where('deleted_at IS NULL')->where('visibility', 'public')->orderBy('is_featured', 'DESC')->orderBy('CASE WHEN is_featured = 1 THEN COALESCE(carousel_order, 999999) ELSE 999999 END', 'ASC', false)->orderBy('COALESCE(start_at, created_at)', 'DESC', false)->orderBy('id', 'DESC')->limit(150)->get()->getResultArray() as $r) {
                $items[] = ['feature' => 'event', 'type' => 'Event', 'id' => (int) $r['id'], 'title' => $r['title'], 'sub' => $r['start_at'] ? date('d M Y', strtotime((string) $r['start_at'])) : '-', 'carousel_enabled' => 0, 'featured' => (int) ($r['is_featured'] ?? 0), 'order' => $r['carousel_order'] ?? null];
            }
        }

        $groupMap         = ['arena' => 'learning', 'knowledge' => 'knowledge', 'regulation' => 'regulation', 'news' => 'news', 'event' => 'event'];
        $cfgGroup         = $groupMap[$tab];
        $cfg              = $this->settings->getGroup($cfgGroup);
        $supportsCarousel = ($tab === 'news');

        return view('main/workspace/pages/admin/landing/spotlight', array_merge(
            $this->baseViewData('Item Unggulan & Hero Berita', [['label' => 'Item Unggulan', 'url' => '']]),
            [
                'tab'              => $tab,
                'cfgGroup'         => $cfgGroup,
                'cfg'              => $cfg,
                'items'            => $items,
                'supportsCarousel' => $supportsCarousel,
            ]
        ));
    }

    public function toggleSpotlight()
    {
        $actorId = $this->assertAdminOnly();
        $feature = trim((string) $this->request->getPost('feature'));
        $id      = (int) $this->request->getPost('id');
        $field   = trim((string) $this->request->getPost('field')); // featured | carousel (news only)
        $meta    = $this->resolveSpotlightMeta($feature);
        if (! $meta || $id < 1) {
            return redirect()->back()->with('error', 'Target item unggulan tidak valid.');
        }

        // Selain Berita, hero carousel sudah dieliminasi — selalu pakai mode Item Unggulan
        $isCarouselToggle = ($field === 'carousel' && ! empty($meta['has_carousel']));
        $col              = $isCarouselToggle ? 'carousel_enabled' : $meta['feat'];

        $row = $this->db->table($meta['table'])->where('id', $id)->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Data item tidak ditemukan.');
        }

        $next   = ! empty($row[$col]) ? 0 : 1;
        $update = [$col => $next];
        if ($this->db->fieldExists('updated_at', $meta['table'])) {
            $update['updated_at'] = date('Y-m-d H:i:s');
        }

        if ($next === 1) {
            $this->db->table($meta['table'])->where('id', $id)->update($update);
            // Ketika diaktifkan, item/produk langsung menjadi No. Urut Pertama (#1)
            $this->promoteSpotlightOrderToFirst($meta['table'], $meta['order'], $id);
            $labelTxt = $isCarouselToggle ? 'Hero Carousel Berita' : 'Item Unggulan';
            $msg      = "{$labelTxt} diaktifkan dan otomatis menempati No. Urut Pertama (#1).";
        } else {
            // Jika tidak lagi aktif unggulan (maupun carousel pada news), bersihkan order
            $stillFeatured = $isCarouselToggle ? ! empty($row[$meta['feat']]) : false;
            $stillCarousel = (! $isCarouselToggle && ! empty($meta['has_carousel'])) ? ! empty($row['carousel_enabled']) : false;
            if (! $stillFeatured && ! $stillCarousel) {
                $update[$meta['order']] = null;
            }
            $this->db->table($meta['table'])->where('id', $id)->update($update);
            $labelTxt = $isCarouselToggle ? 'Hero Carousel Berita' : 'Item Unggulan';
            $msg      = "{$labelTxt} dinonaktifkan.";
        }

        $this->audit->log($actorId, 'landing.spotlight.toggled', $meta['table'], $col, $id, ['new' => $next, 'order' => $next === 1 ? 1 : null]);
        return redirect()->back()->with('success', $msg);
    }

    public function orderSpotlight()
    {
        $actorId = $this->assertAdminOnly();
        $feature = trim((string) $this->request->getPost('feature'));
        $id      = (int) $this->request->getPost('id');
        $rawOrd  = trim((string) $this->request->getPost('order'));
        $order   = $rawOrd !== '' ? max(1, (int) $rawOrd) : null;
        $meta    = $this->resolveSpotlightMeta($feature);
        if (! $meta || $id < 1) {
            return redirect()->back()->with('error', 'Target item tidak valid.');
        }
        $update = [$meta['order'] => $order];
        if ($this->db->fieldExists('updated_at', $meta['table'])) {
            $update['updated_at'] = date('Y-m-d H:i:s');
        }
        $this->db->table($meta['table'])->where('id', $id)->update($update);
        $this->audit->log($actorId, 'landing.spotlight.reordered', $meta['table'], $meta['order'], $id, ['order' => $order]);
        return redirect()->back()->with('success', 'Urutan prioritas item unggulan diperbarui.');
    }

    public function saveSpotlightSettings()
    {
        $actorId = $this->assertAdminOnly();
        $group   = trim((string) $this->request->getPost('group'));
        if (! in_array($group, ['learning', 'knowledge', 'regulation', 'news', 'event'], true)) {
            return redirect()->back()->with('error', 'Grup pengaturan tidak valid.');
        }
        $mode    = trim((string) $this->request->getPost('spotlight_mode'));
        $allowed = ($group === 'news') ? ['all', 'featured_only', 'carousel_only'] : ['all', 'featured_only'];
        if (! in_array($mode, $allowed, true)) {
            $mode = ($group !== 'news' && $mode === 'carousel_only') ? 'featured_only' : 'all';
        }
        $limit = max(3, min(15, (int) ($this->request->getPost('spotlight_limit') ?: 6)));
        $this->settings->saveGroup($group, ['spotlight_mode' => $mode, 'spotlight_limit' => (string) $limit]);
        $this->audit->log($actorId, 'landing.spotlight.settings', 'site_settings', $group, null, ['mode' => $mode, 'limit' => $limit]);
        return redirect()->back()->with('ws_status_modal', [
            'type' => 'success', 'title' => 'Pengaturan Disimpan', 'message' => 'Mode prioritas & batas tampil modul ' . ucfirst($group) . ' berhasil disimpan.', 'badge' => 'Item Unggulan',
        ]);
    }

    public function bulkSpotlight()
    {
        $actorId = $this->assertAdminOnly();
        $tab     = trim((string) $this->request->getPost('tab'));
        $action  = trim((string) $this->request->getPost('action'));
        $map = [
            'arena'      => ['program', 'course', 'class'],
            'knowledge'  => ['knowledge_article', 'knowledge_media'],
            'regulation' => ['regulation'],
            'news'       => ['news'],
            'event'      => ['event'],
        ];
        if (! isset($map[$tab]) || ! in_array($action, ['disable_all_featured', 'disable_all_carousel', 'reset_order'], true)) {
            return redirect()->back()->with('error', 'Parameter aksi massal tidak valid.');
        }
        foreach ($map[$tab] as $feat) {
            $meta = $this->resolveSpotlightMeta($feat);
            if (! $meta) {
                continue;
            }
            if ($action === 'disable_all_featured') {
                $upd = [$meta['feat'] => 0, $meta['order'] => null];
            } elseif ($action === 'disable_all_carousel' && ! empty($meta['has_carousel'])) {
                $upd = ['carousel_enabled' => 0];
            } else {
                $upd = [$meta['order'] => null];
            }
            if ($this->db->fieldExists('updated_at', $meta['table'])) {
                $upd['updated_at'] = date('Y-m-d H:i:s');
            }
            $this->db->table($meta['table'])->update($upd);
        }
        $this->audit->log($actorId, 'landing.spotlight.bulk_' . $action, 'landing', $tab, null, ['tab' => $tab]);
        return redirect()->back()->with('ws_status_modal', [
            'type' => 'info', 'title' => 'Aksi Massal Selesai', 'message' => 'Reset item unggulan pada tab ' . ucfirst($tab) . ' berhasil diterapkan.', 'badge' => 'Item Unggulan',
        ]);
    }
}
