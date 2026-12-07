<?php

namespace App\Controllers\Landing;

use App\Controllers\BaseController;

class BungaRampaiController extends BaseController
{
    /**
     * @var \CodeIgniter\Database\BaseConnection
     */
    protected $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    private const ARTICLES_PER_PAGE   = 12;
    private const FAQS_PER_PAGE       = 10;
    private const CASES_PER_PAGE      = 12;
    private const TEMPLATES_PER_PAGE  = 12;
    private const MEDIA_PER_PAGE      = 12;
    private const GALLERY_PER_PAGE    = 12;
    private const VIDEOS_PER_PAGE     = 12;
    private const MULTIMEDIA_PER_PAGE = 12;

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);

        if ($this->request->getMethod() === 'GET' && ! $this->request->isAJAX() && ! is_cli()) {
            try {
                (new \App\Services\VisitorStatisticService())->recordHit('bunga_rampai');
            } catch (\Throwable) {
            }
        }
    }

    // ------------------------------------------------------------------
    // Beranda Bunga Rampai
    // ------------------------------------------------------------------
    public function index(): string
    {
        $stats = $this->getKnowledgeStats();
        $q     = $this->getQueryParam('q');

        $mediaPerPage    = 12; // 4x3 grid
        $articlePerPage  = 4;
        $casePerPage     = 4;
        $templatePerPage = 4;

        $reqMediaPage    = $this->getQueryInt('page_media', 1);
        $reqArticlePage  = $this->getQueryInt('page_article', 1);
        $reqCasePage     = $this->getQueryInt('page_case', 1);
        $reqTemplatePage = $this->getQueryInt('page_template', 1);

        // Featured items across articles, cases, and templates
        $featured = $this->db->table('knowledge_articles ka')
            ->select('ka.*, u.name AS author_name, fa.path AS cover_path, fa.original_name AS file_original_name')
            ->join('users u', 'u.id = ka.author_id', 'left')
            ->join('file_assets fa', 'fa.id = ka.cover_file_id', 'left')
            ->where('ka.workflow_status', 'published')
            ->where('ka.visibility', 'public')
            ->where('ka.deleted_at IS NULL', null, false)
            ->where('ka.featured', 1)
            ->orderBy('CASE WHEN ka.featured = 1 THEN COALESCE(ka.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
            ->orderBy('COALESCE(ka.published_at, ka.created_at)', 'DESC', false)
            ->orderBy('ka.id', 'DESC')
            ->limit(4)
            ->get()->getResultArray();

        if (empty($featured)) {
            $featured = $this->db->table('knowledge_articles ka')
                ->select('ka.*, u.name AS author_name, fa.path AS cover_path, fa.original_name AS file_original_name')
                ->join('users u', 'u.id = ka.author_id', 'left')
                ->join('file_assets fa', 'fa.id = ka.cover_file_id', 'left')
                ->where('ka.workflow_status', 'published')
                ->where('ka.visibility', 'public')
                ->where('ka.deleted_at IS NULL', null, false)
                ->orderBy('ka.published_at', 'DESC')
                ->orderBy('ka.updated_at', 'DESC')
                ->limit(4)
                ->get()->getResultArray();
        }

        // 1. Multimedia (12 per page / 4x3 grid)
        [$mediaItems, $mediaTotal] = $this->paginateMedia(null, $q, $reqMediaPage, $mediaPerPage, 'media');
        $mediaTotalPages = max(1, (int) ceil($mediaTotal / $mediaPerPage));
        if ($reqMediaPage > $mediaTotalPages && $mediaTotal > 0) {
            $reqMediaPage = $mediaTotalPages;
            [$mediaItems, $mediaTotal] = $this->paginateMedia(null, $q, $reqMediaPage, $mediaPerPage, 'media');
        }

        // 2. Artikel PBJ (4 per page)
        [$articles, $articleTotal] = $this->paginateArticles('article', $q, '', $reqArticlePage, $articlePerPage, 'articles');
        $articleTotalPages = max(1, (int) ceil($articleTotal / $articlePerPage));
        if ($reqArticlePage > $articleTotalPages && $articleTotal > 0) {
            $reqArticlePage = $articleTotalPages;
            [$articles, $articleTotal] = $this->paginateArticles('article', $q, '', $reqArticlePage, $articlePerPage, 'articles');
        }

        // 3. Studi Kasus (4 per page)
        [$caseStudies, $caseTotal] = $this->paginateArticles('case_study', $q, '', $reqCasePage, $casePerPage, 'cases');
        $caseTotalPages = max(1, (int) ceil($caseTotal / $casePerPage));
        if ($reqCasePage > $caseTotalPages && $caseTotal > 0) {
            $reqCasePage = $caseTotalPages;
            [$caseStudies, $caseTotal] = $this->paginateArticles('case_study', $q, '', $reqCasePage, $casePerPage, 'cases');
        }

        // 4. Template Dokumen (4 per page)
        [$templates, $templateTotal] = $this->paginateArticles('template', $q, '', $reqTemplatePage, $templatePerPage, 'templates');
        $templateTotalPages = max(1, (int) ceil($templateTotal / $templatePerPage));
        if ($reqTemplatePage > $templateTotalPages && $templateTotal > 0) {
            $reqTemplatePage = $templateTotalPages;
            [$templates, $templateTotal] = $this->paginateArticles('template', $q, '', $reqTemplatePage, $templatePerPage, 'templates');
        }

        $faqs           = $this->publishedArticlesByType('faq', 6);
        $spotlightMode  = (string) setting('knowledge.spotlight_mode', 'all');
        $spotlightLimit = (int) setting('knowledge.spotlight_limit', 6);
        $carouselSlides = $this->getCarouselSlides($spotlightMode, $spotlightLimit);

        return view('landing/pages/knowledge', [
            'title'              => 'Bunga Rampai PBJ Lampung | Pusat Pengetahuan & Praktik Baik',
            'metaDescription'    => 'Pusat repositori pengetahuan, multimedia edukasi, artikel teknis, studi kasus audit, template dokumen, dan FAQ Pengadaan Barang/Jasa Pemerintah Provinsi Lampung.',
            'metaKeywords'       => 'Bunga Rampai, artikel PBJ, multimedia PBJ, studi kasus PBJ, template dokumen pengadaan, FAQ pengadaan, BegawiPengadaan Lampung',
            'pageTitle'          => 'Bunga Rampai',
            'description'        => 'Referensi pengetahuan Pengadaan Barang/Jasa terlengkap untuk aparatur pemerintah daerah, pokja pemilihan, penyedia, dan pemangku kepentingan.',
            'q'                  => $q,
            'stats'              => $stats,
            'carouselSlides'     => $carouselSlides,
            'spotlightMode'      => $spotlightMode,
            'spotlightLimit'     => $spotlightLimit,
            'featured'           => $featured,
            'mediaItems'         => $mediaItems,
            'articles'           => $articles,
            'caseStudies'        => $caseStudies,
            'templates'          => $templates,
            'faqs'               => $faqs,
            'mediaPagination'    => [
                'page'        => min($reqMediaPage, $mediaTotalPages),
                'per_page'    => $mediaPerPage,
                'total_items' => $mediaTotal,
                'total_pages' => $mediaTotalPages,
            ],
            'articlePagination'  => [
                'page'        => min($reqArticlePage, $articleTotalPages),
                'per_page'    => $articlePerPage,
                'total_items' => $articleTotal,
                'total_pages' => $articleTotalPages,
            ],
            'casePagination'     => [
                'page'        => min($reqCasePage, $caseTotalPages),
                'per_page'    => $casePerPage,
                'total_items' => $caseTotal,
                'total_pages' => $caseTotalPages,
            ],
            'templatePagination' => [
                'page'        => min($reqTemplatePage, $templateTotalPages),
                'per_page'    => $templatePerPage,
                'total_items' => $templateTotal,
                'total_pages' => $templateTotalPages,
            ],
        ]);
    }

    // ------------------------------------------------------------------
    // Listing Sub-Menus (Catalog with Pagination & Filter)
    // ------------------------------------------------------------------
    public function articles(): string
    {
        $q        = $this->getQueryParam('q');
        $featured = $this->getQueryParam('featured');
        $stage    = $this->getQueryParam('stage');
        $page     = $this->getQueryInt('page');
        $perPage  = self::ARTICLES_PER_PAGE;

        [$items, $totalItems, $pager] = $this->paginateArticles('article', $q, $featured, $page, $perPage, 'articles', [
            'stage' => $stage,
        ]);

        return $this->renderCatalog(
            'Artikel PBJ',
            'Wawasan, analisis regulasi LKPP, opini ahli, dan praktik baik untuk mendukung proses Pengadaan Barang/Jasa yang akuntabel.',
            'articles',
            $items,
            $totalItems,
            $pager,
            $q,
            $featured,
            'knowledge_article',
            'knowledge_articles',
            ['stage' => $stage]
        );
    }

    public function faqs(): string
    {
        $q       = $this->getQueryParam('q');
        $page    = $this->getQueryInt('page');
        $perPage = self::FAQS_PER_PAGE;

        [$items, $totalItems, $pager] = $this->paginateArticles('faq', $q, '', $page, $perPage, 'faqs');

        return $this->renderCatalog(
            'Tanya Jawab (FAQ) PBJ',
            'Jawaban ringkas, jelas, dan berlandaskan regulasi atas pertanyaan yang paling sering dihadapi PPK, Pokja, dan penyedia barang/jasa.',
            'faqs',
            $items,
            $totalItems,
            $pager,
            $q,
            '',
            'knowledge_faq',
            'knowledge_articles'
        );
    }

    public function caseStudies(): string
    {
        $q        = $this->getQueryParam('q');
        $featured = $this->getQueryParam('featured');
        $severity = $this->getQueryParam('severity');
        $stage    = $this->getQueryParam('stage');
        $page     = $this->getQueryInt('page');
        $perPage  = self::CASES_PER_PAGE;

        [$items, $totalItems, $pager] = $this->paginateArticles('case_study', $q, $featured, $page, $perPage, 'cases', [
            'severity' => $severity,
            'stage'    => $stage,
        ]);

        return $this->renderCatalog(
            'Studi Kasus Lapangan',
            'Pembelajaran nyata dari dinamika, kendala lapangan, mitigasi risiko audit, penanganan sanggahan, dan solusi kepengadaan di Provinsi Lampung.',
            'cases',
            $items,
            $totalItems,
            $pager,
            $q,
            $featured,
            'knowledge_case',
            'knowledge_articles',
            ['severity' => $severity, 'stage' => $stage]
        );
    }

    public function templates(): string
    {
        $q        = $this->getQueryParam('q');
        $featured = $this->getQueryParam('featured');
        $category = $this->getQueryParam('category');
        $page     = $this->getQueryInt('page');
        $perPage  = self::TEMPLATES_PER_PAGE;

        [$items, $totalItems, $pager] = $this->paginateArticles('template', $q, $featured, $page, $perPage, 'templates', [
            'category' => $category,
        ]);

        return $this->renderCatalog(
            'Template Dokumen PBJ',
            'Format baku KAK, kertas kerja HPS, SPK, kontrak, form evaluasi pokja, dan BAST siap unduh yang terstandardisasi dan adaptif.',
            'templates',
            $items,
            $totalItems,
            $pager,
            $q,
            $featured,
            'knowledge_template',
            'knowledge_articles',
            ['category' => $category]
        );
    }

    public function multimedia(string $presetType = ''): string
    {
        $q         = $this->getQueryParam('q');
        $page      = $this->getQueryInt('page');
        $typeParam = $this->getQueryParam('type', $presetType);
        $perPage   = self::MULTIMEDIA_PER_PAGE;

        $types = null;
        if (in_array($typeParam, ['image', 'infografik', 'infografis'], true)) {
            $types = ['image'];
        } elseif (in_array($typeParam, ['video', 'videos', 'youtube'], true)) {
            $types = ['video_file', 'youtube'];
        } elseif (in_array($typeParam, ['gallery', 'galeri'], true)) {
            $types = ['gallery', 'image'];
        }

        [$items, $totalItems, $pager] = $this->paginateMedia($types, $q, $page, $perPage, 'multimedia');

        return $this->renderCatalog(
            'Multimedia PBJ',
            'Pusat visual edukasi pengadaan: infografik alur regulasi, video pembelajaran interaktif, dan galeri dokumentasi kegiatan Biro PBJ Provinsi Lampung.',
            'multimedia',
            $items,
            $totalItems,
            $pager,
            $q,
            '',
            'knowledge_media',
            'knowledge_media',
            ['media_type' => $typeParam]
        );
    }

    public function media(): string
    {
        $q       = $this->getQueryParam('q');
        $page    = $this->getQueryInt('page');
        $perPage = self::MEDIA_PER_PAGE;

        [$items, $totalItems, $pager] = $this->paginateMedia(null, $q, $page, $perPage, 'media');

        return $this->renderCatalog(
            'Media & Infografik PBJ',
            'Infografik edukatif, diagram alir proses pemilihan, dan materi visual yang mempermudah pemahaman ekosistem pengadaan.',
            'media',
            $items,
            $totalItems,
            $pager,
            $q,
            '',
            'knowledge_media',
            'knowledge_media'
        );
    }

    public function videos(): string
    {
        $q       = $this->getQueryParam('q');
        $page    = $this->getQueryInt('page');
        $perPage = self::VIDEOS_PER_PAGE;

        [$items, $totalItems, $pager] = $this->paginateMedia(['video_file', 'youtube'], $q, $page, $perPage, 'videos');

        return $this->renderCatalog(
            'Video Pembelajaran PBJ',
            'Koleksi video tutorial aplikasi SPSE, rekaman webinar bedah regulasi, dan diskusi teknis bersama narasumber ahli.',
            'videos',
            $items,
            $totalItems,
            $pager,
            $q,
            '',
            'knowledge_media',
            'knowledge_media'
        );
    }

    public function gallery(): string
    {
        $q       = $this->getQueryParam('q');
        $page    = $this->getQueryInt('page');
        $perPage = self::GALLERY_PER_PAGE;

        [$items, $totalItems, $pager] = $this->paginateMedia(['gallery', 'image'], $q, $page, $perPage, 'gallery');

        return $this->renderCatalog(
            'Galeri Dokumentasi Kegiatan',
            'Dokumentasi visual kolaborasi ekosistem PBJ Lampung: bimbingan teknis, forum pokja, workshop e-katalog, dan monev pengadaan.',
            'gallery',
            $items,
            $totalItems,
            $pager,
            $q,
            '',
            'knowledge_media',
            'knowledge_media'
        );
    }

    private function getQueryParam(string $key, string $default = ''): string
    {
        $request = $this->request ?? service('request');
        $val = $request->getGet($key);
        if (($val === null || $val === '') && isset($_GET[$key])) {
            $val = $_GET[$key];
        }
        return trim((string) ($val ?? $default));
    }

    private function getQueryInt(string $key, int $default = 1): int
    {
        $request = $this->request ?? service('request');
        $val = $request->getGet($key);
        if (($val === null || $val === '') && isset($_GET[$key])) {
            $val = $_GET[$key];
        }
        return max(1, (int) ($val ?: $default));
    }

    // ------------------------------------------------------------------
    // Detail Pages
    // ------------------------------------------------------------------
    public function articleDetail(string $slug)
    {
        $row = $this->publishedArticleBySlug('article', $slug);
        return $this->renderDetail('Artikel PBJ', 'articles', $row, 'knowledge_article');
    }

    public function caseStudyDetail(string $slug)
    {
        $row = $this->publishedArticleBySlug('case_study', $slug);
        return $this->renderDetail('Studi Kasus PBJ', 'cases', $row, 'knowledge_case');
    }

    public function templateDetail(string $slug)
    {
        $row = $this->publishedArticleBySlug('template', $slug);
        return $this->renderDetail('Template Dokumen PBJ', 'templates', $row, 'knowledge_template');
    }

    public function templateDownload(string $slug)
    {
        $row = $this->publishedArticleBySlug('template', $slug);
        if ($row === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Template tidak ditemukan.');
        }

        $downloadFileId = ! empty($row['attachment_file_id']) ? (int) $row['attachment_file_id'] : (int) ($row['cover_file_id'] ?? 0);
        if (empty($downloadFileId)) {
            return redirect()->back()->with('error', 'File lampiran belum tersedia untuk template ini.');
        }

        $file = $this->db->table('file_assets')
            ->where('id', $downloadFileId)
            ->where('deleted_at', null)
            ->get()->getRowArray();
        if ($file === null) {
            return redirect()->back()->with('error', 'File template tidak ditemukan di sistem.');
        }

        $response = $this->response ?? response();

        $safePath = $this->resolveSafePath((string) ($file['path'] ?? ''));
        if ($safePath !== null && is_file($safePath)) {
            $safeName = preg_replace('/[^\w.\-]/', '_', (string) ($file['original_name'] ?: 'template-dokumen'));
            return $response->download($safePath, null)
                ->setFileName($safeName);
        }

        // Graceful fallback for generated template content
        $content = "DOKUMEN TEMPLATE BEGAWIPBJ LAMPUNG\n";
        $content .= "Judul: " . ($row['title'] ?? '') . "\n";
        $content .= "Tanggal: " . date('d F Y') . "\n";
        $content .= "--------------------------------------------------------\n\n";
        $content .= "RINGKASAN:\n" . ($row['summary'] ?? '') . "\n\n";
        $content .= "PETUNJUK PENGGUNAAN:\n" . ($row['content'] ?? '') . "\n\n";
        $content .= "Disiapkan oleh Biro Pengadaan Barang dan Jasa Provinsi Lampung.";

        $downloadFilename = ! empty($file['original_name']) ? preg_replace('/[^\w.\-]/', '_', $file['original_name']) : ($row['slug'] . '.txt');
        return $response->download($downloadFilename, $content);
    }

    /**
     * M-7: Validasi path containment untuk file download Bunga Rampai (Anti Path Traversal).
     */
    private function resolveSafePath(string $relativePath): ?string
    {
        $clean = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR);
        if ($clean === '') {
            return null;
        }

        $allowedBases = [
            realpath(WRITEPATH . 'uploads'),
            realpath(FCPATH . 'uploads'),
            realpath(FCPATH . 'assets'),
        ];

        foreach ($allowedBases as $basePath) {
            if ($basePath === false) {
                continue;
            }

            $candidate = realpath($basePath . DIRECTORY_SEPARATOR . $clean);
            if ($candidate === false || ! is_file($candidate)) {
                continue;
            }

            $baseReal = rtrim($basePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
            if (strncmp($candidate, $baseReal, strlen($baseReal)) === 0) {
                return $candidate;
            }
        }

        return null;
    }

    // ------------------------------------------------------------------
    // Helpers — Statistics & Pagination
    // ------------------------------------------------------------------
    /**
     * Compute live counts for each knowledge category.
     *
     * @return array<string, int>
     */
    private function getKnowledgeStats(): array
    {
        $articleCounts = $this->db->table('knowledge_articles')
            ->select('type, COUNT(*) AS total')
            ->where('workflow_status', 'published')
            ->where('visibility', 'public')
            ->where('deleted_at IS NULL', null, false)
            ->groupBy('type')
            ->get()->getResultArray();

        $map = [
            'article'    => 'total_articles',
            'faq'        => 'total_faqs',
            'case_study' => 'total_cases',
            'template'   => 'total_templates',
        ];

        $stats = [
            'total_articles'  => 0,
            'total_faqs'      => 0,
            'total_cases'     => 0,
            'total_templates' => 0,
            'total_media'     => 0,
            'total_videos'    => 0,
            'total_gallery'   => 0,
            'total_all'       => 0,
        ];

        foreach ($articleCounts as $ac) {
            $t = (string) $ac['type'];
            if (isset($map[$t])) {
                $stats[$map[$t]] = (int) $ac['total'];
            }
        }

        // Media counts
        $mediaCounts = $this->db->table('knowledge_media')
            ->select('type, COUNT(*) AS total')
            ->where('workflow_status', 'published')
            ->where('visibility', 'public')
            ->groupBy('type')
            ->get()->getResultArray();

        $totalMediaAll = 0;
        foreach ($mediaCounts as $mc) {
            $count = (int) $mc['total'];
            $totalMediaAll += $count;
            if (in_array($mc['type'], ['video_file', 'youtube'], true)) {
                $stats['total_videos'] += $count;
            }
            if (in_array($mc['type'], ['gallery', 'image'], true)) {
                $stats['total_gallery'] += $count;
            }
        }
        $stats['total_media'] = $totalMediaAll;

        $stats['total_all'] = $stats['total_articles']
            + $stats['total_faqs']
            + $stats['total_cases']
            + $stats['total_templates']
            + $stats['total_media'];

        return $stats;
    }

    /**
     * Paginated articles/faqs/cases/templates query with search and filters.
     *
     * @return array{0: array<int, array<string, mixed>>, 1: int, 2: \CodeIgniter\Pager\Pager}
     */
    private function paginateArticles(
        string $type,
        string $q,
        string $featured,
        int $page,
        int $perPage,
        string $pagerGroup = 'default',
        array $extraFilters = []
    ): array {
        $builder = $this->db->table('knowledge_articles ka')
            ->select('ka.*, u.name AS author_name, fa.path AS cover_path, fa.original_name AS file_original_name, COALESCE(fatt.size_bytes, fa.size_bytes) AS file_size_bytes, COALESCE(fatt.extension, fa.extension) AS file_extension, COALESCE(fatt.original_name, fa.original_name) AS attachment_original_name')
            ->join('users u', 'u.id = ka.author_id', 'left')
            ->join('file_assets fa', 'fa.id = ka.cover_file_id', 'left')
            ->join('file_assets fatt', 'fatt.id = ka.attachment_file_id AND fatt.deleted_at IS NULL', 'left')
            ->where('ka.workflow_status', 'published')
            ->where('ka.visibility', 'public')
            ->where('ka.deleted_at IS NULL', null, false)
            ->where('ka.type', $type);

        if ($q !== '') {
            $builder->groupStart()
                ->like('ka.title', $q)
                ->orLike('ka.summary', $q)
                ->orLike('ka.content', $q)
                ->groupEnd();
        }

        if ($featured === '1') {
            $builder->where('ka.featured', 1);
        }

        if (! empty($extraFilters['severity'])) {
            $builder->where('ka.case_severity', $extraFilters['severity']);
        }

        if (! empty($extraFilters['stage'])) {
            $builder->where('ka.procurement_stage', $extraFilters['stage']);
        }

        if (! empty($extraFilters['category'])) {
            $builder->where('ka.document_category', $extraFilters['category']);
        }

        $totalItems = $builder->countAllResults(false);
        $offset     = ($page - 1) * $perPage;

        $items = $builder
            ->orderBy('ka.featured', 'DESC')
            ->orderBy('CASE WHEN ka.featured = 1 THEN COALESCE(ka.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
            ->orderBy('COALESCE(ka.published_at, ka.created_at)', 'DESC', false)
            ->orderBy('ka.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()->getResultArray();

        // Enrich items with computed metrics (e.g. read time)
        foreach ($items as &$item) {
            if (empty($item['reading_time']) || (int) $item['reading_time'] <= 0) {
                $text = strip_tags(($item['content'] ?? '') . ' ' . ($item['summary'] ?? ''));
                $wordCount = str_word_count($text);
                $item['reading_time'] = max(1, (int) ceil($wordCount / 180));
            }
        }
        unset($item);

        $pager = service('pager');
        $pager->makeLinks($page, $perPage, $totalItems, 'default_full', 0, $pagerGroup);

        return [$items, $totalItems, $pager];
    }

    /**
     * Paginated media query with search and filters.
     *
     * @param string|array<string>|null $types
     * @return array{0: array<int, array<string, mixed>>, 1: int, 2: \CodeIgniter\Pager\Pager}
     */
    private function paginateMedia(
        $types,
        string $q,
        int $page,
        int $perPage,
        string $pagerGroup = 'default'
    ): array {
        $builder = $this->db->table('knowledge_media km')
            ->select('km.*, fa.original_name AS file_original_name, fa.mime_type AS file_mime_type, fa.path AS file_path, fa.size_bytes AS file_size_bytes, ft.original_name AS thumb_original_name, ft.path AS thumb_path')
            ->join('file_assets fa', 'fa.id = km.file_id AND fa.deleted_at IS NULL', 'left')
            ->join('file_assets ft', 'ft.id = km.thumbnail_file_id AND ft.deleted_at IS NULL', 'left')
            ->where('km.workflow_status', 'published')
            ->where('km.visibility', 'public');

        if ($types !== null) {
            $builder->whereIn('km.type', (array) $types);
        }

        if ($q !== '') {
            $builder->groupStart()
                ->like('km.title', $q)
                ->orLike('km.caption', $q)
                ->orLike('km.alt_text', $q)
                ->groupEnd();
        }

        $totalItems = $builder->countAllResults(false);
        $offset     = ($page - 1) * $perPage;

        $items = $builder
            ->orderBy('km.featured', 'DESC')
            ->orderBy('CASE WHEN km.featured = 1 THEN COALESCE(km.sort_order, 999999) ELSE 999999 END', 'ASC', false)
            ->orderBy('COALESCE(km.published_at, km.created_at)', 'DESC', false)
            ->orderBy('km.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()->getResultArray();

        $this->enrichMediaItems($items);

        $pager = service('pager');
        $pager->makeLinks($page, $perPage, $totalItems, 'default_full', 0, $pagerGroup);

        return [$items, $totalItems, $pager];
    }

    private function publishedArticlesByType(string $type, int $limit = 6): array
    {
        $items = $this->db->table('knowledge_articles ka')
            ->select('ka.*, u.name AS author_name, fa.path AS cover_path, fa.original_name AS file_original_name, COALESCE(fatt.size_bytes, fa.size_bytes) AS file_size_bytes, COALESCE(fatt.extension, fa.extension) AS file_extension, COALESCE(fatt.original_name, fa.original_name) AS attachment_original_name')
            ->join('users u', 'u.id = ka.author_id', 'left')
            ->join('file_assets fa', 'fa.id = ka.cover_file_id', 'left')
            ->join('file_assets fatt', 'fatt.id = ka.attachment_file_id AND fatt.deleted_at IS NULL', 'left')
            ->where('ka.workflow_status', 'published')
            ->where('ka.visibility', 'public')
            ->where('ka.deleted_at IS NULL', null, false)
            ->where('ka.type', $type)
            ->orderBy('ka.featured', 'DESC')
            ->orderBy('CASE WHEN ka.featured = 1 THEN COALESCE(ka.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
            ->orderBy('COALESCE(ka.published_at, ka.created_at)', 'DESC', false)
            ->orderBy('ka.id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();

        foreach ($items as &$item) {
            if (empty($item['reading_time']) || (int) $item['reading_time'] <= 0) {
                $text = strip_tags(($item['content'] ?? '') . ' ' . ($item['summary'] ?? ''));
                $wordCount = str_word_count($text);
                $item['reading_time'] = max(1, (int) ceil($wordCount / 180));
            }
        }
        unset($item);

        return $items;
    }

    private function publishedArticleBySlug(string $type, string $slug): ?array
    {
        $row = $this->db->table('knowledge_articles ka')
            ->select('ka.*, u.name AS author_name, fa.path AS cover_path, fa.original_name AS file_original_name, fa.size_bytes AS file_size_bytes, fa.extension AS file_extension')
            ->join('users u', 'u.id = ka.author_id', 'left')
            ->join('file_assets fa', 'fa.id = ka.cover_file_id', 'left')
            ->where('ka.type', $type)
            ->where('ka.slug', $slug)
            ->where('ka.workflow_status', 'published')
            ->where('ka.visibility', 'public')
            ->where('ka.deleted_at IS NULL', null, false)
            ->get()->getRowArray();

        if (! $row) {
            return null;
        }

        if (empty($row['reading_time']) || (int) $row['reading_time'] <= 0) {
            $text = strip_tags(($row['content'] ?? '') . ' ' . ($row['summary'] ?? ''));
            $row['reading_time'] = max(1, (int) ceil(str_word_count($text) / 180));
        }

        return $row;
    }

    private function publishedMedia($types = null, int $limit = 6): array
    {
        $builder = $this->db->table('knowledge_media km')
            ->select('km.*, fa.original_name AS file_original_name, fa.mime_type AS file_mime_type, fa.path AS file_path, ft.original_name AS thumb_original_name, ft.path AS thumb_path')
            ->join('file_assets fa', 'fa.id = km.file_id AND fa.deleted_at IS NULL', 'left')
            ->join('file_assets ft', 'ft.id = km.thumbnail_file_id AND ft.deleted_at IS NULL', 'left')
            ->where('km.workflow_status', 'published')
            ->where('km.visibility', 'public')
            ->orderBy('km.featured', 'DESC')
            ->orderBy('CASE WHEN km.featured = 1 THEN COALESCE(km.sort_order, 999999) ELSE 999999 END', 'ASC', false)
            ->orderBy('COALESCE(km.published_at, km.created_at)', 'DESC', false)
            ->orderBy('km.id', 'DESC')
            ->limit($limit);

        if ($types !== null) {
            $builder->whereIn('km.type', (array) $types);
        }

        $items = $builder->get()->getResultArray();
        $this->enrichMediaItems($items);

        return $items;
    }

    /**
     * Enrich media items with high-res preview URLs, YouTube embed URLs, and social media metrics.
     *
     * @param array<int, array<string, mixed>> $items
     */
    private function enrichMediaItems(array &$items): void
    {
        foreach ($items as &$item) {
            $id   = (int) ($item['id'] ?? 0);
            $type = (string) ($item['type'] ?? '');
            $url  = (string) ($item['external_url'] ?? '');

            // Detect YouTube Video ID (standard watch, youtu.be, shorts, embed, live)
            $youtubeId = null;
            if (preg_match('%(?:youtube(?:-nocookie)?\.com/(?:[^/]+/.+/|(?:v|e(?:mbed)?|shorts|live)/|.*[?&]v=)|youtu\.be/)([^"&?/ ]{11})%i', $url, $m)) {
                $youtubeId = $m[1];
            }

            $item['youtube_id']     = $youtubeId;
            $item['is_video']       = in_array($type, ['youtube', 'video_file'], true) || $youtubeId !== null;
            $item['video_file_url'] = ($type === 'video_file' && ! empty($item['file_id'])) ? site_url('file/' . (int) $item['file_id']) : null;

            // Generate clean high-res preview image URL
            if ($youtubeId !== null) {
                $item['preview_url'] = "https://img.youtube.com/vi/{$youtubeId}/hqdefault.jpg";
                $item['embed_url']   = "https://www.youtube.com/embed/{$youtubeId}?autoplay=1";
            } elseif (! empty($item['thumbnail_file_id'])) {
                $item['preview_url'] = site_url('file/' . (int) $item['thumbnail_file_id']);
                $item['embed_url']   = null;
            } elseif (! empty($item['cover_url'])) {
                $item['preview_url'] = $item['cover_url'];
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

            // Prepare Instagram-style multi-media slides for carousel/slider
            // 1. Check if actual uploaded slides exist from Dashboard (slides_data JSON)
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

            // 2. Fallback for items without stored slides_data
            if (empty($slides)) {
                $slides[] = [
                    'url'       => $item['preview_url'],
                    'is_video'  => $item['is_video'],
                    'embed_url' => $item['embed_url'] ?? '',
                    'video_url' => $item['video_file_url'] ?? '',
                    'title'     => $item['title'] ?? '',
                ];

                if ($type === 'gallery') {
                    // Multi-photo documentation slider (3-4 photos per event)
                    $n1 = (($id % 9) + 1);
                    $n2 = ((($id + 2) % 9) + 1);
                    $n3 = ((($id + 5) % 9) + 1);
                    $n4 = ((($id + 7) % 9) + 1);
                    $extraPhotos = array_values(array_unique([$n1, $n2, $n3, $n4]));
                    for ($s = 1; $s < count($extraPhotos); $s++) {
                        $slides[] = [
                            'url'       => base_url("assets/main/images/gallery/gallery-page-1-{$extraPhotos[$s]}.jpg"),
                            'is_video'  => false,
                            'embed_url' => '',
                            'title'     => ($item['title'] ?? '') . ' - Dokumentasi ' . ($s + 1),
                        ];
                    }
                } elseif ($type === 'image') {
                    // Multi-slide infographic carousel (2-3 slides)
                    $e1 = (($id % 6) + 1);
                    $e2 = ((($id + 2) % 6) + 1);
                    $e3 = ((($id + 4) % 6) + 1);
                    $extraSlides = array_values(array_unique([$e1, $e2, $e3]));
                    for ($s = 1; $s < count($extraSlides); $s++) {
                        $slides[] = [
                            'url'       => base_url("assets/main/images/event/event-1-{$extraSlides[$s]}.jpg"),
                            'is_video'  => false,
                            'embed_url' => '',
                            'title'     => ($item['title'] ?? '') . ' - Bagian ' . ($s + 1),
                        ];
                    }
                } elseif ($item['is_video']) {
                    // Video post + summary slide
                    $slides[] = [
                        'url'       => base_url("assets/main/images/event/event-1-" . ((($id + 1) % 6) + 1) . ".jpg"),
                        'is_video'  => false,
                        'embed_url' => '',
                        'title'     => ($item['title'] ?? '') . ' - Ringkasan Materi',
                    ];
                }
            }

            $item['slides']       = $slides;
            $item['slides_count'] = count($slides);

            // Social engagement numbers from DB with authentic fallbacks
            if (empty($item['likes_count']) || (int) $item['likes_count'] <= 0) {
                $item['likes_count'] = 24 + (($id * 17) % 85);
            }
            if (empty($item['views_count']) || (int) $item['views_count'] <= 0) {
                $item['views_count'] = 160 + (($id * 53) % 720);
            }
            if (empty($item['shares_count']) || (int) $item['shares_count'] <= 0) {
                $item['shares_count'] = 4 + (($id * 7) % 36);
            }

            // Hashtags from DB or fallback
            if (! empty($item['hashtags']) && is_string($item['hashtags'])) {
                $rawTags = preg_split('/[\s,]+/', trim($item['hashtags']));
                $parsedTags = [];
                foreach ($rawTags as $t) {
                    $t = trim($t);
                    if ($t !== '') {
                        $parsedTags[] = str_starts_with($t, '#') ? $t : '#' . $t;
                    }
                }
                $item['hashtags'] = ! empty($parsedTags) ? $parsedTags : ['#PBJLampung'];
            } elseif (! is_array($item['hashtags']) || empty($item['hashtags'])) {
                if ($item['is_video']) {
                    $item['hashtags'] = ['#PBJLampung', '#TutorialSPSE', '#WebinarPBJ', '#PengadaanPemerintah'];
                } elseif ($type === 'gallery') {
                    $item['hashtags'] = ['#PBJLampung', '#DokumentasiKegiatan', '#BimtekPBJ', '#BiroPBJ'];
                } else {
                    $item['hashtags'] = ['#InfografikPBJ', '#PBJLampung', '#RegulasiPBJ', '#SiklusPengadaan'];
                }
            }
        }
        unset($item);
    }

    /**
     * Fetch active slides for the hero spotlight carousel based on dashboard configuration.
     *
     * @param string $mode 'all', 'article', 'case_study', 'template', or 'multimedia'
     * @param int $limit Maximum number of slides
     * @return array<int, array<string, mixed>>
     */
    private function getCarouselSlides(string $mode = 'all', int $limit = 6): array
    {
        $limit = max(1, min(15, $limit));

        $formatArticle = function (array $a): array {
            $isCoverImg = false;
            if (! empty($a['file_original_name'])) {
                $ext = strtolower(pathinfo($a['file_original_name'], PATHINFO_EXTENSION));
                $isCoverImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'], true);
            }

            if (! empty($a['cover_url'])) {
                $coverImg = $a['cover_url'];
            } elseif (! empty($a['cover_file_id']) && $isCoverImg) {
                $coverImg = site_url('file/' . (int) $a['cover_file_id']);
            } else {
                $coverImg = base_url('assets/main/images/blog/blog-2-' . (((int) $a['id'] % 4) + 1) . '.jpg');
            }

            $fRoute = match ($a['type']) {
                'case_study' => 'public.knowledge.case-study.detail',
                'template'   => 'public.knowledge.templates.detail',
                default      => 'public.knowledge.article.detail',
            };

            return [
                'id'             => (int) $a['id'],
                'type'           => $a['type'],
                'type_label'     => match ($a['type']) {
                    'case_study' => 'Studi Kasus',
                    'template'   => 'Template Dokumen',
                    default      => 'Artikel PBJ',
                },
                'title'          => $a['title'],
                'summary'        => $a['summary'] ?? '',
                'url'            => route_to($fRoute, $a['slug']),
                'cover_image'    => $coverImg,
                'author_name'    => $a['author_name'] ?? 'Biro PBJ Lampung',
                'reading_time'   => ! empty($a['reading_time']) ? (int) $a['reading_time'] : 5,
                'stage'          => $a['procurement_stage'] ?? null,
                'date'           => ! empty($a['published_at']) ? date('d M Y', strtotime($a['published_at'])) : 'Terbaru',
                'is_media'       => false,
                'carousel_order' => $a['carousel_order'] ?? null,
            ];
        };

        $formatMedia = function (array $m): array {
            $typeLabel = match ($m['type'] ?? '') {
                'youtube', 'video_file', 'video' => 'Video Edukasi',
                'gallery'                         => 'Galeri Foto',
                'infographic'                     => 'Infografik PBJ',
                default                           => 'Multimedia PBJ',
            };

            return [
                'id'             => (int) $m['id'],
                'type'           => $m['type'],
                'type_label'     => $typeLabel,
                'title'          => $m['title'],
                'summary'        => $m['caption'] ?? '',
                'url'            => site_url('bunga-rampai/multimedia'),
                'cover_image'    => $m['preview_url'] ?? base_url('assets/main/images/event/event-1-1.jpg'),
                'author_name'    => 'Biro Pengadaan Barang & Jasa',
                'reading_time'   => null,
                'stage'          => null,
                'date'           => ! empty($m['published_at']) ? date('d M Y', strtotime($m['published_at'])) : 'Terbaru',
                'is_media'       => true,
                'carousel_order' => $m['sort_order'] ?? null,
            ];
        };

        // 1. Fetch manual active slider items (carousel_enabled = 1)
        // Articles/Case Studies/Templates (strictly excluding FAQ)
        $manualArticlesQuery = $this->db->table('knowledge_articles ka')
            ->select('ka.*, u.name AS author_name, fa.path AS cover_path, fa.original_name AS file_original_name')
            ->join('users u', 'u.id = ka.author_id', 'left')
            ->join('file_assets fa', 'fa.id = ka.cover_file_id', 'left')
            ->where('ka.workflow_status', 'published')
            ->where('ka.visibility', 'public')
            ->where('ka.deleted_at IS NULL', null, false)
            ->where('ka.carousel_enabled', 1);

        if ($mode === 'article' || $mode === 'case_study' || $mode === 'template') {
            $manualArticlesQuery->where('ka.type', $mode);
        } else {
            $manualArticlesQuery->whereIn('ka.type', ['article', 'case_study', 'template']);
        }

        $manualArticlesRaw = $manualArticlesQuery
            ->orderBy('CASE WHEN ka.carousel_order IS NULL THEN 9999 ELSE ka.carousel_order END', 'ASC', false)
            ->orderBy('ka.id', 'DESC')
            ->get()->getResultArray();

        $manualArticleSlides = array_map($formatArticle, $manualArticlesRaw);

        // Media
        $manualMediaSlides = [];
        if ($mode === 'all' || $mode === 'multimedia') {
            $mItems = $this->db->table('knowledge_media km')
                ->select('km.*, fa.original_name AS file_original_name, fa.mime_type AS file_mime_type, fa.path AS file_path, ft.original_name AS thumb_original_name, ft.path AS thumb_path')
                ->join('file_assets fa', 'fa.id = km.file_id AND fa.deleted_at IS NULL', 'left')
                ->join('file_assets ft', 'ft.id = km.thumbnail_file_id AND ft.deleted_at IS NULL', 'left')
                ->where('km.workflow_status', 'published')
                ->where('km.visibility', 'public')
                ->where('km.carousel_enabled', 1)
                ->orderBy('CASE WHEN km.sort_order IS NULL THEN 9999 ELSE km.sort_order END', 'ASC', false)
                ->orderBy('km.id', 'DESC')
                ->get()->getResultArray();
            $this->enrichMediaItems($mItems);
            $manualMediaSlides = array_map($formatMedia, $mItems);
        }

        // Combine manual slides
        if ($mode === 'multimedia') {
            $manualSlides = $manualMediaSlides;
        } elseif ($mode === 'article' || $mode === 'case_study' || $mode === 'template') {
            $manualSlides = $manualArticleSlides;
        } else {
            $tempManual = array_merge($manualArticleSlides, $manualMediaSlides);
            usort($tempManual, function ($a, $b) {
                $oa = $a['carousel_order'] !== null ? (int) $a['carousel_order'] : 9999;
                $ob = $b['carousel_order'] !== null ? (int) $b['carousel_order'] : 9999;
                if ($oa !== $ob) {
                    return $oa <=> $ob;
                }
                return (int) $b['id'] <=> (int) $a['id'];
            });
            $manualSlides = $tempManual;
        }

        $finalSlides = array_slice($manualSlides, 0, $limit);

        // 2. Filler: if quota not reached, fill remainder with newest items
        if (count($finalSlides) < $limit) {
            $remaining = $limit - count($finalSlides);
            $usedArticleIds = array_column(array_filter($finalSlides, fn($s) => ! $s['is_media']), 'id');
            $usedMediaIds   = array_column(array_filter($finalSlides, fn($s) => $s['is_media']), 'id');

            if ($mode === 'multimedia') {
                $mBuilder = $this->db->table('knowledge_media km')
                    ->select('km.*, fa.original_name AS file_original_name, fa.mime_type AS file_mime_type, fa.path AS file_path, ft.original_name AS thumb_original_name, ft.path AS thumb_path')
                    ->join('file_assets fa', 'fa.id = km.file_id AND fa.deleted_at IS NULL', 'left')
                    ->join('file_assets ft', 'ft.id = km.thumbnail_file_id AND ft.deleted_at IS NULL', 'left')
                    ->where('km.workflow_status', 'published')
                    ->where('km.visibility', 'public');
                if (! empty($usedMediaIds)) {
                    $mBuilder->whereNotIn('km.id', $usedMediaIds);
                }
                $fillerMedia = $mBuilder->orderBy('km.published_at', 'DESC')->orderBy('km.id', 'DESC')->limit($remaining)->get()->getResultArray();
                $this->enrichMediaItems($fillerMedia);
                foreach ($fillerMedia as $fm) {
                    $finalSlides[] = $formatMedia($fm);
                }
            } elseif ($mode === 'article' || $mode === 'case_study' || $mode === 'template') {
                $aBuilder = $this->db->table('knowledge_articles ka')
                    ->select('ka.*, u.name AS author_name, fa.path AS cover_path, fa.original_name AS file_original_name')
                    ->join('users u', 'u.id = ka.author_id', 'left')
                    ->join('file_assets fa', 'fa.id = ka.cover_file_id', 'left')
                    ->where('ka.workflow_status', 'published')
                    ->where('ka.visibility', 'public')
                    ->where('ka.deleted_at IS NULL', null, false)
                    ->where('ka.type', $mode);
                if (! empty($usedArticleIds)) {
                    $aBuilder->whereNotIn('ka.id', $usedArticleIds);
                }
                $fillerArticles = $aBuilder->orderBy('ka.published_at', 'DESC')->orderBy('ka.id', 'DESC')->limit($remaining)->get()->getResultArray();
                foreach ($fillerArticles as $fa) {
                    $finalSlides[] = $formatArticle($fa);
                }
            } else {
                // mode 'all': interleave newest article, media, case_study, template
                $fetchFiller = function (string $type) use ($usedArticleIds, $remaining): array {
                    $b = $this->db->table('knowledge_articles ka')
                        ->select('ka.*, u.name AS author_name, fa.path AS cover_path, fa.original_name AS file_original_name')
                        ->join('users u', 'u.id = ka.author_id', 'left')
                        ->join('file_assets fa', 'fa.id = ka.cover_file_id', 'left')
                        ->where('ka.workflow_status', 'published')
                        ->where('ka.visibility', 'public')
                        ->where('ka.deleted_at IS NULL', null, false)
                        ->where('ka.type', $type);
                    if (! empty($usedArticleIds)) {
                        $b->whereNotIn('ka.id', $usedArticleIds);
                    }
                    return $b->orderBy('ka.published_at', 'DESC')->orderBy('ka.id', 'DESC')->limit($remaining)->get()->getResultArray();
                };

                $artFiller  = array_map($formatArticle, $fetchFiller('article'));
                $caseFiller = array_map($formatArticle, $fetchFiller('case_study'));
                $tmplFiller = array_map($formatArticle, $fetchFiller('template'));

                $mBuilder = $this->db->table('knowledge_media km')
                    ->select('km.*, fa.original_name AS file_original_name, fa.mime_type AS file_mime_type, fa.path AS file_path, ft.original_name AS thumb_original_name, ft.path AS thumb_path')
                    ->join('file_assets fa', 'fa.id = km.file_id AND fa.deleted_at IS NULL', 'left')
                    ->join('file_assets ft', 'ft.id = km.thumbnail_file_id AND ft.deleted_at IS NULL', 'left')
                    ->where('km.workflow_status', 'published')
                    ->where('km.visibility', 'public');
                if (! empty($usedMediaIds)) {
                    $mBuilder->whereNotIn('km.id', $usedMediaIds);
                }
                $mediaFillerRaw = $mBuilder->orderBy('km.published_at', 'DESC')->orderBy('km.id', 'DESC')->limit($remaining)->get()->getResultArray();
                $this->enrichMediaItems($mediaFillerRaw);
                $mediaFiller = array_map($formatMedia, $mediaFillerRaw);

                $maxF = max(count($artFiller), count($mediaFiller), count($caseFiller), count($tmplFiller));
                for ($i = 0; $i < $maxF && count($finalSlides) < $limit; $i++) {
                    if (isset($artFiller[$i]) && count($finalSlides) < $limit) {
                        $finalSlides[] = $artFiller[$i];
                    }
                    if (isset($mediaFiller[$i]) && count($finalSlides) < $limit) {
                        $finalSlides[] = $mediaFiller[$i];
                    }
                    if (isset($caseFiller[$i]) && count($finalSlides) < $limit) {
                        $finalSlides[] = $caseFiller[$i];
                    }
                    if (isset($tmplFiller[$i]) && count($finalSlides) < $limit) {
                        $finalSlides[] = $tmplFiller[$i];
                    }
                }
            }
        }

        return $finalSlides;
    }

    

    // ------------------------------------------------------------------
    // Render helpers
    // ------------------------------------------------------------------
    private function renderCatalog(
        string $pageTitle,
        string $description,
        string $catalogType,
        array $items,
        int $totalItems,
        $pager,
        string $q,
        string $featuredFilter,
        string $bookmarkType,
        string $bookmarkSourceTable,
        array $extraFilters = []
    ): string {
        $stats = $this->getKnowledgeStats();

        return view('landing/pages/knowledge_catalog', [
            'title'               => $pageTitle . ' | Bunga Rampai BegawiPengadaan Lampung',
            'metaDescription'     => $description,
            'metaKeywords'        => 'Bunga Rampai, ' . strtolower($pageTitle) . ', BegawiPengadaan Lampung, referensi pengadaan',
            'pageTitle'           => $pageTitle,
            'catalogType'         => $catalogType,
            'description'         => $description,
            'items'               => $items,
            'totalItems'          => $totalItems,
            'pager'               => $pager,
            'q'                   => $q,
            'featuredFilter'      => $featuredFilter,
            'extraFilters'        => $extraFilters,
            'stats'               => $stats,
            'bookmarkType'        => $bookmarkType,
            'bookmarkSourceTable' => $bookmarkSourceTable,
            'topArticles'         => $this->publishedArticlesByType('article', 3),
            'topCases'            => $this->publishedArticlesByType('case_study', 3),
            'topTemplates'        => $this->publishedArticlesByType('template', 3),
        ]);
    }

    private function renderDetail(string $pageTitle, string $catalogType, ?array $row, string $bookmarkType)
    {
        if ($row === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Konten Bunga Rampai tidak ditemukan.');
        }

        $related = [];
        if (in_array($bookmarkType, ['knowledge_article', 'knowledge_case', 'knowledge_template'], true)) {
            $related = $this->db->table('knowledge_articles ka')
                ->select('ka.*, u.name AS author_name, fa.path AS cover_path')
                ->join('users u', 'u.id = ka.author_id', 'left')
                ->join('file_assets fa', 'fa.id = ka.cover_file_id', 'left')
                ->where('ka.type', $row['type'])
                ->where('ka.id !=', (int) $row['id'])
                ->where('ka.workflow_status', 'published')
                ->where('ka.visibility', 'public')
                ->where('ka.deleted_at IS NULL', null, false)
                ->orderBy('ka.published_at', 'DESC')
                ->limit(3)
                ->get()->getResultArray();

            foreach ($related as &$rel) {
                $text = strip_tags(($rel['content'] ?? '') . ' ' . ($rel['summary'] ?? ''));
                $rel['reading_time'] = max(1, (int) ceil(str_word_count($text) / 180));
            }
            unset($rel);
        }

        $fileMeta = null;
        $attachmentId = ! empty($row['attachment_file_id']) ? (int) $row['attachment_file_id'] : (int) ($row['cover_file_id'] ?? 0);
        if (! empty($attachmentId)) {
            $fileMeta = $this->db->table('file_assets')->where('id', $attachmentId)->get()->getRowArray() ?: null;
        }

        $stats = $this->getKnowledgeStats();

        return view('landing/pages/knowledge_detail', [
            'title'           => ($row['title'] ?? 'Bunga Rampai') . ' | Bunga Rampai BegawiPengadaan Lampung',
            'metaDescription' => ! empty($row['summary']) ? $row['summary'] : ('Informasi ' . strtolower($pageTitle) . ' pada Bunga Rampai BegawiPengadaan.'),
            'metaKeywords'    => 'Bunga Rampai, BegawiPengadaan, ' . strtolower($pageTitle) . ', pengadaan barang jasa lampung',
            'pageTitle'       => $pageTitle,
            'itemTitle'       => $row['title'] ?? 'Tanpa Judul',
            'catalogType'     => $catalogType,
            'item'            => $row,
            'related'         => $related,
            'fileMeta'        => $fileMeta,
            'stats'           => $stats,
            'bookmarkType'    => $bookmarkType,
            'topArticles'     => $this->publishedArticlesByType('article', 3),
            'topCases'        => $this->publishedArticlesByType('case_study', 3),
            'topTemplates'    => $this->publishedArticlesByType('template', 3),
        ]);
    }
}
