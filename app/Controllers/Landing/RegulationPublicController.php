<?php

namespace App\Controllers\Landing;

use App\Controllers\BaseController;
use App\Services\AuditService;
use App\Services\Regulation\RegulationPublicService;

/**
 * Public landing controller for Regulasi PBJ.
 *
 * All public-facing queries go through RegulationPublicService so the
 * listing filter and the statistics counters stay in sync (BUG-003).
 *
 * Bug-fix summary:
 *   BUG-001  detail() crashed on CASE+? positional binding — replaced
 *             relations() with two simple direction queries.
 *   BUG-002  search now LIKE's title, document_number, summary, issuer_name
 *             and the result actually filters.
 *   BUG-003  stats derive from same scope, no more "counter=0 but list has rows".
 *   BUG-004  invalid slug / invalid category return 404 (not silent redirect).
 *   BUG-005  download() inserts regulation_downloads, validates stream path,
 *             sends Content-Type from file_assets.mime_type (octet-stream fallback).
 *   BUG-006  preview() streams the current version file inline (no DB write).
 *   BUG-007  versions() returns paginated history (delegates to service).
 *   BUG-008  relations() returns both directions with friendly label.
 *   BUG-009  slug uniqueness already enforced by regulation_categories.slug
 *             UNIQUE; regulation slug column has UNIQUE index too.
 *   BUG-010  every view receives pre-sanitized arrays; foreach loops are guarded
 *             by `empty()` checks.
 */
class RegulationPublicController extends BaseController
{
    public function __construct(
        private readonly RegulationPublicService $svc = new RegulationPublicService(),
    ) {
        $this->request = service('request');
    }

    public function initController(
        \CodeIgniter\HTTP\RequestInterface $request,
        \CodeIgniter\HTTP\ResponseInterface $response,
        \Psr\Log\LoggerInterface $logger
    ) {
        parent::initController($request, $response, $logger);

        if ($this->request->getMethod() === 'GET' && ! $this->request->isAJAX() && ! is_cli()) {
            try {
                (new \App\Services\VisitorStatisticService())->recordHit('regulasi');
            } catch (\Throwable) {
            }
        }
    }

    public function index()
    {
        $rawPage        = max(1, (int) ($this->request->getGet('page') ?: 1));
        $categoryId     = (int) ($this->request->getGet('category_id') ?: 0) ?: null;
        $keyword        = trim((string) ($this->request->getGet('q') ?: '')) ?: null;
        $legalStatus    = trim((string) ($this->request->getGet('status') ?: $this->request->getGet('legal_status') ?: '')) ?: null;
        $year           = (int) ($this->request->getGet('year') ?: 0) ?: null;
        $stageId        = (int) ($this->request->getGet('stage_id') ?: 0) ?: null;
        $competencyId   = (int) ($this->request->getGet('competency_id') ?: 0) ?: null;
        $sort           = trim((string) ($this->request->getGet('sort') ?: 'newest'));
        $documentType   = trim((string) ($this->request->getGet('document_type') ?: '')) ?: null;
        $ownerUnit      = trim((string) ($this->request->getGet('owner_unit') ?: '')) ?: null;
        $issuer         = trim((string) ($this->request->getGet('issuer') ?: '')) ?: null;
        $verifStatus    = trim((string) ($this->request->getGet('verification_status') ?: '')) ?: null;
        $archiveStatuses = \App\Services\Regulation\RegulationService::ARCHIVE_LEGAL_STATUSES;
        $selectedCatObj  = $categoryId ? $this->svc->categoryById($categoryId) : null;
        $includeArchive  = ($this->request->getGet('include_archive') ?? '') === '1'
            || (! empty($selectedCatObj['is_archive_bucket']))
            || in_array($legalStatus, $archiveStatuses, true);

        $result = $this->svc->list(
            $rawPage,
            12,
            $categoryId,
            $keyword,
            $legalStatus,
            $year,
            $stageId,
            $sort,
            $documentType,
            $ownerUnit,
            $issuer,
            $verifStatus,
            $includeArchive,
            ['public'],
            null,
            $competencyId
        );

        $bookmarkedIds = $this->userRegulationBookmarkIds();
        $hasFacetFilter = $keyword !== null || $legalStatus !== null || $year !== null || $stageId !== null || $competencyId !== null
            || $documentType !== null || $ownerUnit !== null || $issuer !== null || $verifStatus !== null
            || ($sort !== '' && $sort !== 'newest') || (($this->request->getGet('include_archive') ?? '') === '1');
        $outOfRangePage = $rawPage > (int) ($result['totalPages'] ?? 1);

        $baseCanon = $selectedCatObj && ! empty($selectedCatObj['slug'])
            ? site_url('regulasi/kategori/' . $selectedCatObj['slug'])
            : site_url('regulasi');
        $canonUrl = ($rawPage > 1 && ! $hasFacetFilter && ! $outOfRangePage)
            ? ($baseCanon . '?page=' . $rawPage)
            : $baseCanon;

        $catCovId  = (int) ($selectedCatObj['icon_file_id'] ?? 0);
        $ogImage   = $catCovId > 0 ? site_url('file/' . $catCovId) : null;
        $seoTitle  = $selectedCatObj
            ? 'Kategori ' . $selectedCatObj['name'] . ' — DIREL PBJ Lampung | BegawiPengadaan'
            : 'DIREL PBJ — Direktori Regulasi PBJ Biro PBJ Provinsi Lampung | BegawiPengadaan';
        $metaDesc  = $selectedCatObj
            ? (! empty($selectedCatObj['description'])
                ? mb_strimwidth(strip_tags((string) $selectedCatObj['description']) . ' | DIREL PBJ Biro PBJ Provinsi Lampung.', 0, 160, '...')
                : 'Kumpulan dokumen ' . $selectedCatObj['name'] . ' dalam DIREL PBJ (Direktori Regulasi PBJ) Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung.')
            : 'DIREL PBJ (Direktori Regulasi PBJ) Biro Pengadaan Barang dan Jasa Sekretariat Daerah Provinsi Lampung: Perpres PBJ, PerLKPP, Pergub Lampung, 12 siklus PBJ, riwayat versi, dan naskah resmi.';
        $metaKw    = ($selectedCatObj ? $selectedCatObj['name'] . ', ' : '')
            . 'DIREL PBJ, Direktori Regulasi PBJ, Biro PBJ Lampung, Perpres Pengadaan, PerLKPP, Peraturan Daerah Lampung';

        return view('landing/pages/regulation', [
            'title'               => $seoTitle,
            'seoTitle'            => $seoTitle,
            'metaDescription'     => $metaDesc,
            'metaKeywords'        => $metaKw,
            'canonicalUrl'        => $canonUrl,
            'ogUrl'               => $canonUrl,
            'ogImage'             => $ogImage,
            'metaRobots'          => ($hasFacetFilter || (int) ($result['total'] ?? 0) === 0 || $outOfRangePage) ? 'noindex, follow' : 'index, follow',
            'pageTitle'           => $selectedCatObj ? 'DIREL PBJ · ' . $selectedCatObj['name'] : 'DIREL PBJ (Direktori Regulasi PBJ)',
            'regulations'         => $result['items'],
            'totalRegulations'    => $result['total'],
            'currentPage'         => $result['page'],
            'totalPages'          => $result['totalPages'],
            'perPage'             => $result['perPage'],
            'categories'          => $this->svc->categoriesWithCount(['public'], $includeArchive),
            'stages'              => $this->svc->stages(),
            'competencies'        => $this->svc->competenciesActive(),
            'stats'               => $this->svc->stats(['public'], $includeArchive),
            'bookmarkedIds'       => $bookmarkedIds,
            'years'               => $this->svc->distinctYears(),
            'issuers'             => $this->svc->distinctIssuers(),
            'documentTypes'       => \App\Services\Regulation\RegulationService::DOCUMENT_TYPES,
            'ownerUnits'          => \App\Services\Regulation\RegulationService::OWNER_UNITS,
            'legalLabels'         => \App\Services\Regulation\RegulationService::LEGAL_STATUSES,
            'verifLabels'         => \App\Services\Regulation\RegulationService::VERIFICATION_STATUSES,
            'keyword'             => $keyword,
            'selectedCategory'    => $categoryId,
            'selectedCategoryObj' => $selectedCatObj,
            'selectedStatus'      => $legalStatus,
            'selectedYear'        => $year,
            'selectedStage'       => $stageId,
            'selectedCompetency'  => $competencyId,
            'selectedSort'        => $sort,
            'selectedDocType'     => $documentType,
            'selectedOwner'       => $ownerUnit,
            'selectedIssuer'      => $issuer,
            'selectedVerif'       => $verifStatus,
            'includeArchive'      => $includeArchive,
        ]);
    }

    public function category(string $slug)
    {
        $category = $this->svc->categoryBySlug($slug);
        if (! $category) {
            // BUG-004: invalid category → 404, NOT silent redirect.
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kategori regulasi tidak ditemukan.');
        }

        // Redirect 301 bila diakses via slug alias legacy agar terindeks ke slug kanonis tunggal
        if (! empty($category['slug']) && $slug !== $category['slug']) {
            $qs = $this->request->getUri()->getQuery();
            return redirect()->to(site_url('regulasi/kategori/' . $category['slug']) . ($qs ? '?' . $qs : ''), 301);
        }

        $rawPage         = max(1, (int) ($this->request->getGet('page') ?: 1));
        $keyword         = trim((string) ($this->request->getGet('q') ?: '')) ?: null;
        $legalStatus     = trim((string) ($this->request->getGet('status') ?: $this->request->getGet('legal_status') ?: '')) ?: null;
        $year            = (int) ($this->request->getGet('year') ?: 0) ?: null;
        $stageId         = (int) ($this->request->getGet('stage_id') ?: 0) ?: null;
        $competencyId    = (int) ($this->request->getGet('competency_id') ?: 0) ?: null;
        $sort            = trim((string) ($this->request->getGet('sort') ?: 'newest'));
        $documentType    = trim((string) ($this->request->getGet('document_type') ?: '')) ?: null;
        $ownerUnit       = trim((string) ($this->request->getGet('owner_unit') ?: '')) ?: null;
        $issuer          = trim((string) ($this->request->getGet('issuer') ?: '')) ?: null;
        $verifStatus     = trim((string) ($this->request->getGet('verification_status') ?: '')) ?: null;
        $archiveStatuses = \App\Services\Regulation\RegulationService::ARCHIVE_LEGAL_STATUSES;
        $includeArchive  = ! empty($category['is_archive_bucket'])
            || ($this->request->getGet('include_archive') ?? '') === '1'
            || in_array($legalStatus, $archiveStatuses, true);

        $result = $this->svc->list(
            $rawPage,
            12,
            (int) $category['id'],
            $keyword,
            $legalStatus,
            $year,
            $stageId,
            $sort,
            $documentType,
            $ownerUnit,
            $issuer,
            $verifStatus,
            $includeArchive,
            ['public'],
            null,
            $competencyId
        );

        $hasFacetFilter = $keyword !== null || $legalStatus !== null || $year !== null || $stageId !== null || $competencyId !== null
            || $documentType !== null || $ownerUnit !== null || $issuer !== null || $verifStatus !== null
            || ($sort !== '' && $sort !== 'newest') || (($this->request->getGet('include_archive') ?? '') === '1');
        $outOfRangePage = $rawPage > (int) ($result['totalPages'] ?? 1);

        $baseCanon = site_url('regulasi/kategori/' . $category['slug']);
        $canonUrl  = ($rawPage > 1 && ! $hasFacetFilter && ! $outOfRangePage) ? ($baseCanon . '?page=' . $rawPage) : $baseCanon;
        $catCovId  = (int) ($category['icon_file_id'] ?? 0);
        $seoTitle  = 'Kategori ' . $category['name'] . ' — DIREL PBJ Lampung | BegawiPengadaan';
        $metaDesc  = ! empty($category['description'])
            ? mb_strimwidth(strip_tags((string) $category['description']) . ' | DIREL PBJ Biro PBJ Provinsi Lampung.', 0, 160, '...')
            : 'Kumpulan dokumen ' . $category['name'] . ' pada DIREL PBJ (Direktori Regulasi PBJ) Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung.';

        return view('landing/pages/regulation', [
            'title'               => $seoTitle,
            'seoTitle'            => $seoTitle,
            'metaDescription'     => $metaDesc,
            'metaKeywords'        => $category['name'] . ', DIREL PBJ, Regulasi PBJ, Biro PBJ Provinsi Lampung',
            'canonicalUrl'        => $canonUrl,
            'ogUrl'               => $canonUrl,
            'ogImage'             => $catCovId > 0 ? site_url('file/' . $catCovId) : null,
            'metaRobots'          => ($hasFacetFilter || (int) ($result['total'] ?? 0) === 0 || $outOfRangePage) ? 'noindex, follow' : 'index, follow',
            'pageTitle'           => 'DIREL PBJ · ' . $category['name'],
            'regulations'         => $result['items'],
            'totalRegulations'    => $result['total'],
            'currentPage'         => $result['page'],
            'totalPages'          => $result['totalPages'],
            'perPage'             => $result['perPage'],
            'categories'          => $this->svc->categoriesWithCount(['public'], $includeArchive),
            'stages'              => $this->svc->stages(),
            'competencies'        => $this->svc->competenciesActive(),
            'stats'               => $this->svc->stats(['public'], $includeArchive),
            'bookmarkedIds'       => $this->userRegulationBookmarkIds(),
            'years'               => $this->svc->distinctYears(),
            'issuers'             => $this->svc->distinctIssuers(),
            'documentTypes'       => \App\Services\Regulation\RegulationService::DOCUMENT_TYPES,
            'ownerUnits'          => \App\Services\Regulation\RegulationService::OWNER_UNITS,
            'legalLabels'         => \App\Services\Regulation\RegulationService::LEGAL_STATUSES,
            'verifLabels'         => \App\Services\Regulation\RegulationService::VERIFICATION_STATUSES,
            'keyword'             => $keyword,
            'selectedCategory'    => (int) $category['id'],
            'selectedCategoryObj' => $category,
            'selectedStatus'      => $legalStatus,
            'selectedYear'        => $year,
            'selectedStage'       => $stageId,
            'selectedCompetency'  => $competencyId,
            'selectedSort'        => $sort,
            'selectedDocType'     => $documentType,
            'selectedOwner'       => $ownerUnit,
            'selectedIssuer'      => $issuer,
            'selectedVerif'       => $verifStatus,
            'includeArchive'      => $includeArchive,
        ]);
    }

    public function detail(string $slug)
    {
        $regulation = $this->svc->detail($slug);
        if (! $regulation) {
            // BUG-001: invalid slug → 404, no silent redirect.
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Regulasi tidak ditemukan.');
        }

        // Redirect 301 bila detail diakses memakai ID numerik alih-alih slug kanonis (pertahankan query string mis. ?mode=interaktif)
        if (ctype_digit($slug) && ! empty($regulation['slug']) && $regulation['slug'] !== $slug) {
            $qs    = (string) $this->request->getUri()->getQuery();
            $redir = site_url('regulasi/' . $regulation['slug']) . ($qs !== '' ? '?' . $qs : '');
            return redirect()->to($redir, 301);
        }

        $regId     = (int) $regulation['id'];
        $ua        = ($this->request instanceof \CodeIgniter\HTTP\IncomingRequest) ? (string) $this->request->getUserAgent()->getAgentString() : '';
        $regulation['view_count'] = (new \App\Services\Regulation\RegulationReaderService())
            ->incrementViewCount($regId, (int) ($regulation['view_count'] ?? 0), $ua);

        $seo          = $this->buildRegulationSeoPayload($regulation, 'detail');
        $isBookmarked = false;
        $sessUserId   = (int) (session()->get('user_id') ?: 0);
        if ($sessUserId > 0 && session()->get('isLoggedIn')) {
            try {
                $isBookmarked = (new \App\Models\Knowledge\BookmarkModel())->exists($sessUserId, 'regulation', $regId);
            } catch (\Throwable) {
                $isBookmarked = false;
            }
        }

        return view('landing/pages/regulation_detail', array_merge($seo, [
            'pageTitle'           => $regulation['document_number'] ?? 'Detail Regulasi',
            'regulation'          => $regulation,
            'versions'            => $this->svc->versions($regId),
            'relations'           => $this->svc->relations($regId),
            'competencies'        => $this->svc->competenciesForRegulation($regId),
            'related'             => $this->svc->relatedRegulations($regId, (int) $regulation['category_id']),
            'categories'          => $this->svc->categoriesWithCount(['public'], false),
            'stats'               => $this->svc->stats(['public'], false),
            'documentTypes'       => \App\Services\Regulation\RegulationService::DOCUMENT_TYPES,
            'documentNatures'     => \App\Services\Regulation\RegulationService::DOCUMENT_NATURES,
            'legalLabels'         => \App\Services\Regulation\RegulationService::LEGAL_STATUSES,
            'verifLabels'         => \App\Services\Regulation\RegulationService::VERIFICATION_STATUSES,
            'relationTypes'       => \App\Services\Regulation\RegulationService::RELATION_TYPES,
            'viewMode'            => 'detail',
            'isBookmarked'        => $isBookmarked,
            'autoOpenInteractive' => ($this->request->getGet('mode') === 'interaktif'),
        ]));
    }

    public function versions(string $slug)
    {
        $regulation = $this->svc->detail($slug);
        if (! $regulation) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Regulasi tidak ditemukan.');
        }

        $regId    = (int) $regulation['id'];
        $versions = $this->svc->versions($regId);
        $seo      = $this->buildRegulationSeoPayload($regulation, 'versions');

        return view('landing/pages/regulation_detail', array_merge($seo, [
            'pageTitle'       => 'Riwayat Versi · ' . ($regulation['document_number'] ?? ''),
            'regulation'      => $regulation,
            'versions'        => $versions,
            'relations'       => $this->svc->relations($regId),
            'competencies'    => $this->svc->competenciesForRegulation($regId),
            'related'         => $this->svc->relatedRegulations($regId, (int) $regulation['category_id']),
            'categories'      => $this->svc->categoriesWithCount(['public'], false),
            'stats'           => $this->svc->stats(['public'], false),
            'documentTypes'   => \App\Services\Regulation\RegulationService::DOCUMENT_TYPES,
            'documentNatures' => \App\Services\Regulation\RegulationService::DOCUMENT_NATURES,
            'legalLabels'     => \App\Services\Regulation\RegulationService::LEGAL_STATUSES,
            'verifLabels'     => \App\Services\Regulation\RegulationService::VERIFICATION_STATUSES,
            'relationTypes'   => \App\Services\Regulation\RegulationService::RELATION_TYPES,
            'viewMode'        => 'versions',
        ]));
    }

    public function relations(string $slug)
    {
        $regulation = $this->svc->detail($slug);
        if (! $regulation) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Regulasi tidak ditemukan.');
        }

        $regId     = (int) $regulation['id'];
        $relations = $this->svc->relations($regId);
        $seo       = $this->buildRegulationSeoPayload($regulation, 'relations');

        return view('landing/pages/regulation_detail', array_merge($seo, [
            'pageTitle'       => 'Matriks Relasi · ' . ($regulation['document_number'] ?? ''),
            'regulation'      => $regulation,
            'versions'        => $this->svc->versions($regId),
            'relations'       => $relations,
            'competencies'    => $this->svc->competenciesForRegulation($regId),
            'related'         => $this->svc->relatedRegulations($regId, (int) $regulation['category_id']),
            'categories'      => $this->svc->categoriesWithCount(['public'], false),
            'stats'           => $this->svc->stats(['public'], false),
            'documentTypes'   => \App\Services\Regulation\RegulationService::DOCUMENT_TYPES,
            'documentNatures' => \App\Services\Regulation\RegulationService::DOCUMENT_NATURES,
            'legalLabels'     => \App\Services\Regulation\RegulationService::LEGAL_STATUSES,
            'verifLabels'     => \App\Services\Regulation\RegulationService::VERIFICATION_STATUSES,
            'relationTypes'   => \App\Services\Regulation\RegulationService::RELATION_TYPES,
            'viewMode'        => 'relations',
        ]));
    }

    /**
     * Susun metadata SEO Search Engine + OpenGraph untuk halaman detail/versi/relasi regulasi.
     *
     * @param array<string, mixed> $regulation
     * @return array<string, mixed>
     */
    private function buildRegulationSeoPayload(array $regulation, string $mode = 'detail'): array
    {
        $docNum   = trim((string) ($regulation['document_number'] ?? 'Regulasi PBJ'));
        $docTitle = trim((string) ($regulation['title'] ?? ''));
        $issuer   = trim((string) ($regulation['issuer_name'] ?? 'Pemprov Lampung'));
        $catName  = trim((string) ($regulation['category_name'] ?? 'Regulasi PBJ'));
        $summary  = trim(strip_tags((string) ($regulation['summary'] ?? '')));
        $canonUrl = site_url('regulasi/' . ($regulation['slug'] ?? $regulation['id']));

        $shortTitle = $docTitle !== '' ? mb_strimwidth($docTitle, 0, 72, '...') : $catName;
        $seoTitle   = match ($mode) {
            'versions'  => 'Riwayat Versi ' . $docNum . ': ' . $shortTitle . ' | DIREL PBJ Lampung',
            'relations' => 'Relasi Hukum ' . $docNum . ': ' . $shortTitle . ' | DIREL PBJ Lampung',
            default     => $docNum . ': ' . $shortTitle . ' | DIREL PBJ Lampung',
        };

        $rawDesc = $summary !== ''
            ? ($docNum . ' — ' . $summary)
            : ($docNum . ' tentang ' . $docTitle . ($issuer !== '' ? ' (' . $issuer . ')' : '') . ' pada DIREL PBJ Provinsi Lampung.');
        $metaDesc = match ($mode) {
            'versions'  => 'Riwayat versi & pembaruan naskah resmi ' . $docNum . ' — ' . mb_strimwidth($docTitle, 0, 105, '...'),
            'relations' => 'Peta relasi hukum & keterkaitan norma untuk ' . $docNum . ' — ' . mb_strimwidth($docTitle, 0, 105, '...'),
            default     => mb_strimwidth($rawDesc, 0, 158, '...'),
        };

        $kwParts = array_filter([
            trim((string) ($regulation['keywords'] ?? '')),
            $docNum,
            $catName,
            $issuer,
            ! empty($regulation['document_year']) ? 'Regulasi ' . $regulation['document_year'] : '',
            'DIREL PBJ Lampung, Pengadaan Barang dan Jasa',
        ]);

        $ogImage = null;
        if (! empty($regulation['cover_image_path'])) {
            $p = trim((string) $regulation['cover_image_path']);
            $ogImage = preg_match('#^https?://#i', $p) ? $p : base_url(ltrim($p, '/'));
        } elseif (! empty($regulation['cover_file_id'])) {
            $ogImage = site_url('file/' . (int) $regulation['cover_file_id']);
        } elseif (! empty($regulation['category_cover_file_id'])) {
            $ogImage = site_url('file/' . (int) $regulation['category_cover_file_id']);
        }

        return [
            'title'           => $seoTitle,
            'seoTitle'        => $seoTitle,
            'metaDescription' => $metaDesc,
            'metaKeywords'    => mb_strimwidth(implode(', ', $kwParts), 0, 300, ''),
            'canonicalUrl'    => $canonUrl,
            'ogUrl'           => $canonUrl,
            'ogType'          => 'article',
            'ogImage'         => $ogImage,
            'ogImageAlt'      => $docNum . ($docTitle !== '' ? ' — ' . $docTitle : ''),
            'metaRobots'      => $mode === 'detail' ? 'index, follow' : 'noindex, follow',
        ];
    }

    public function preview(string $slug)
    {
        $regulation = $this->svc->detail($slug);
        if (! $regulation) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Regulasi tidak ditemukan.');
        }

        $fileMode  = trim((string) ($this->request->getGet('file') ?: ''));
        $versionId = (int) ($this->request->getGet('version_id') ?: 0);

        if ($fileMode === 'consolidated') {
            if (empty($regulation['consolidated_file_path'])) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Salinan konsolidasi belum tersedia.');
            }
            $version = [
                'path'      => $regulation['consolidated_file_path'],
                'mime_type' => $regulation['consolidated_file_mime'] ?? '',
                'extension' => pathinfo((string) $regulation['consolidated_file_path'], PATHINFO_EXTENSION),
            ];
        } else {
            $version = $versionId > 0
                ? $this->svc->versionById((int) $regulation['id'], $versionId)
                : $this->svc->currentVersion((int) $regulation['id']);
        }
        if (! $version || empty($version['path'])) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('File pratinjau tidak tersedia.');
        }

        // BUG-006: stream file inline, no DB write (preview ≠ download).
        $fullPath = $this->resolveSafePath((string) $version['path']);
        if ($fullPath === null || ! is_file($fullPath)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('File tidak ditemukan di server.');
        }

        $mime          = ! empty($version['mime_type']) ? (string) $version['mime_type'] : (mime_content_type($fullPath) ?: 'application/octet-stream');
        $ext           = ! empty($version['extension']) ? $version['extension'] : pathinfo($fullPath, PATHINFO_EXTENSION);
        $safeDocNumber = preg_replace('/[^\w.\-]/', '_', (string) ($regulation['document_number'] ?? 'preview'));
        $safeExt       = preg_replace('/[^\w]/', '', (string) $ext);
        $inlineName    = $safeDocNumber . ($safeExt !== '' ? '.' . $safeExt : '');
        $etag          = '"regpub-' . (int) $regulation['id'] . '-' . ((int) (@filemtime($fullPath) ?: 0)) . '-' . ((int) (@filesize($fullPath) ?: 0)) . '"';

        return \App\Libraries\HttpFileStreamer::stream(
            $this->request,
            $this->response,
            $fullPath,
            $mime,
            $inlineName,
            false,
            $etag,
            300
        );
    }

    public function download(string $slug)
    {
        $regulation = $this->svc->detail($slug);
        if (! $regulation) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Regulasi tidak ditemukan.');
        }

        $fileMode  = trim((string) ($this->request->getGet('file') ?: ''));
        $versionId = (int) ($this->request->getGet('version_id') ?: 0);

        if ($fileMode === 'consolidated') {
            if (empty($regulation['consolidated_file_path'])) {
                return redirect()->to(site_url('regulasi/' . $slug))->with('error', 'Salinan konsolidasi belum tersedia.');
            }
            $version = [
                'id'             => null,
                'file_id'        => (int) ($regulation['consolidated_file_id'] ?? 0) ?: null,
                'version_number' => 'konsolidasi',
                'path'           => $regulation['consolidated_file_path'],
                'mime_type'      => $regulation['consolidated_file_mime'] ?? '',
                'extension'      => pathinfo((string) $regulation['consolidated_file_path'], PATHINFO_EXTENSION),
            ];
        } else {
            $version = $versionId > 0
                ? $this->svc->versionById((int) $regulation['id'], $versionId)
                : $this->svc->currentVersion((int) $regulation['id']);
        }
        if (! $version || empty($version['path'])) {
            return redirect()->to(site_url('regulasi/' . $slug))->with('error', 'File tidak tersedia untuk regulasi ini.');
        }

        $fullPath = $this->resolveSafePath((string) $version['path']);
        if ($fullPath === null || ! is_file($fullPath)) {
            return redirect()->to(site_url('regulasi/' . $slug))->with('error', 'File tidak ditemukan di server.');
        }

        // BUG-005: log to regulation_downloads table (hindari polusi hit oleh bot crawler).
        $ua    = (string) $this->request->getUserAgent()->getAgentString();
        $isBot = $ua !== '' && (bool) preg_match('/Googlebot|bingbot|Slurp|DuckDuckBot|Baiduspider|YandexBot|SemrushBot|AhrefsBot|crawler|spider|\bbot\b/i', $ua);

        if (! $isBot) {
            $userId      = session()->get('user_id');
            $downloadLog = [
                'regulation_id' => (int) $regulation['id'],
                'version_id'    => ! empty($version['id']) ? (int) $version['id'] : null,
                'file_id'       => ! empty($version['file_id']) ? (int) $version['file_id'] : null,
                'access_type'   => 'public_download',
                'created_at'    => date('Y-m-d H:i:s'),
            ];
            if (! empty($userId) && (int) $userId > 0) {
                $downloadLog['user_id'] = (int) $userId;
            }
            db_connect()->table('regulation_downloads')->insert($downloadLog);

            try {
                (new AuditService())->log(
                    (int) (session()->get('user_id') ?: 0) ?: null,
                    'public.regulation.download',
                    'regulations',
                    'regulation',
                    (int) $regulation['id'],
                );
            } catch (\Throwable $e) {
                log_message('warning', '[RegulationPublic] audit log failed: ' . $e->getMessage());
            }
        }

        $mime = ! empty($version['mime_type']) ? (string) $version['mime_type'] : (mime_content_type($fullPath) ?: 'application/octet-stream');
        $ext  = ! empty($version['extension']) ? $version['extension'] : pathinfo($fullPath, PATHINFO_EXTENSION);
        $safeDocNumber = preg_replace('/[^\w.\-]/', '_', (string) ($regulation['document_number'] ?? 'regulasi'));
        $safeVersion = preg_replace('/[^\w.\-]/', '_', (string) ($version['version_number'] ?? '1'));
        $safeExt = preg_replace('/[^\w]/', '', (string) $ext);
        $filename = $safeDocNumber . '-v' . $safeVersion . ($safeExt !== '' ? '.' . $safeExt : '');

        return $this->response->download($fullPath, null)
            ->setFileName($filename)
            ->setHeader('Content-Type', $mime)
            ->setHeader('X-Content-Type-Options', 'nosniff');
    }

    /**
     * Pintu masuk wajib login untuk Mode Baca Interaktif DIREL PBJ dari Landing Page.
     */
    public function interactiveGate(string $slug)
    {
        $regulation = $this->svc->detail($slug);
        if (! $regulation) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Regulasi tidak ditemukan.');
        }

        $extraParams = ['mode' => 'interaktif'];
        $halParam    = (int) ($this->request->getGet('hal') ?: 0);
        if ($halParam > 0) {
            $extraParams['hal'] = $halParam;
        }
        $srcParam = trim((string) ($this->request->getGet('sumber') ?: ''));
        if (in_array($srcParam, ['main', 'consolidated'], true)) {
            $extraParams['sumber'] = $srcParam;
        }
        $targetUrl = site_url('regulasi/' . $regulation['slug']) . '?' . http_build_query($extraParams);
        $userId    = (int) (session()->get('user_id') ?: 0);
        if ($userId < 1 || ! session()->get('isLoggedIn')) {
            session()->set('redirect_url', $targetUrl);

            return redirect()->to(route_to('dashboard.auth.login'))
                ->with('info', 'Silakan masuk ke akun Anda terlebih dahulu untuk membuka Mode Baca Interaktif DIREL PBJ serta menyimpan bookmark halaman dan catatan.');
        }

        return redirect()->to($targetUrl);
    }

    public function readerCatalog()
    {
        $sessionUser = \App\Services\Regulation\RegulationReaderService::resolveActiveSessionUser();
        $userId      = (int) $sessionUser['user_id'];
        if ($userId < 1) {
            return $this->readerJsonError('Silakan masuk atau aktifkan akun Anda terlebih dahulu.', 401);
        }

        $keyword = trim((string) $this->request->getGet('q'));
        $items   = (new \App\Services\Regulation\RegulationReaderService())
            ->catalogForInteractivePicker($userId, $keyword, ['public'], 'landing', false, 80);

        return $this->response->setJSON([
            'ok'        => true,
            'csrf_hash' => csrf_hash(),
            'items'     => $items,
        ]);
    }

    public function readerState(string $slug)
    {
        $sessionUser = \App\Services\Regulation\RegulationReaderService::resolveActiveSessionUser();
        $userId      = (int) $sessionUser['user_id'];
        if ($userId < 1) {
            return $this->readerJsonError('Silakan masuk atau aktifkan akun Anda terlebih dahulu untuk mengakses Ruang Baca Interaktif.', 401);
        }

        $regulation = $this->svc->detail($slug);
        if (! $regulation) {
            return $this->readerJsonError('Regulasi tidak ditemukan.', 404);
        }

        $isManager = (bool) $sessionUser['is_manager'];
        $state     = (new \App\Services\Regulation\RegulationReaderService())->getState((int) $regulation['id'], $userId, $isManager);

        return $this->response->setJSON([
            'ok'        => true,
            'csrf_hash' => csrf_hash(),
            'data'      => $state,
        ]);
    }

    public function saveReaderNote(string $slug)
    {
        $sessionUser = \App\Services\Regulation\RegulationReaderService::resolveActiveSessionUser();
        $userId      = (int) $sessionUser['user_id'];
        if ($userId < 1) {
            return $this->readerJsonError('Sesi berakhir, akun nonaktif, atau belum login.', 401);
        }

        $regulation = $this->svc->detail($slug);
        if (! $regulation) {
            return $this->readerJsonError('Regulasi tidak ditemukan.', 404);
        }

        $input     = $this->request->getJSON(true);
        if (! is_array($input) || empty($input)) {
            $input = (array) $this->request->getPost();
        }
        $isManager = (bool) $sessionUser['is_manager'];

        try {
            $result = (new \App\Services\Regulation\RegulationReaderService())
                ->saveAnnotation((int) $regulation['id'], $userId, $isManager, $input);

            return $this->response->setJSON([
                'ok'        => true,
                'csrf_hash' => csrf_hash(),
                'saved_id'  => $result['saved_id'],
                'data'      => $result['state'],
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->readerJsonError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            return $this->readerJsonError($e->getMessage(), 403);
        } catch (\Throwable $e) {
            log_message('error', '[RegulationReader] saveReaderNote failed: ' . $e->getMessage());
            return $this->readerJsonError('Gagal menyimpan catatan reader.', 500);
        }
    }

    public function deleteReaderNote(string $slug, int $noteId)
    {
        $sessionUser = \App\Services\Regulation\RegulationReaderService::resolveActiveSessionUser();
        $userId      = (int) $sessionUser['user_id'];
        if ($userId < 1) {
            return $this->readerJsonError('Sesi berakhir, akun nonaktif, atau belum login.', 401);
        }

        $regulation = $this->svc->detail($slug);
        if (! $regulation) {
            return $this->readerJsonError('Regulasi tidak ditemukan.', 404);
        }

        $isManager = (bool) $sessionUser['is_manager'];
        try {
            $result = (new \App\Services\Regulation\RegulationReaderService())
                ->deleteAnnotation((int) $regulation['id'], $noteId, $userId, $isManager);

            return $this->response->setJSON([
                'ok'         => true,
                'csrf_hash'  => csrf_hash(),
                'deleted_id' => $result['deleted_id'],
                'data'       => $result['state'],
            ]);
        } catch (\RuntimeException $e) {
            return $this->readerJsonError($e->getMessage(), 403);
        } catch (\Throwable $e) {
            log_message('error', '[RegulationReader] deleteReaderNote failed: ' . $e->getMessage());
            return $this->readerJsonError('Gagal menghapus catatan reader.', 500);
        }
    }

    public function saveReaderProgress(string $slug)
    {
        $sessionUser = \App\Services\Regulation\RegulationReaderService::resolveActiveSessionUser();
        $userId      = (int) $sessionUser['user_id'];
        if ($userId < 1) {
            return $this->readerJsonError('Sesi berakhir, akun nonaktif, atau belum login.', 401);
        }

        $regulation = $this->svc->detail($slug);
        if (! $regulation) {
            return $this->readerJsonError('Regulasi tidak ditemukan.', 404);
        }

        $input = $this->request->getJSON(true);
        if (! is_array($input) || empty($input)) {
            $input = (array) $this->request->getPost();
        }

        try {
            $prog = (new \App\Services\Regulation\RegulationReaderService())
                ->saveProgress((int) $regulation['id'], $userId, $input);

            return $this->response->setJSON([
                'ok'        => true,
                'csrf_hash' => csrf_hash(),
                'progress'  => $prog,
            ]);
        } catch (\Throwable $e) {
            log_message('warning', '[RegulationReader] saveReaderProgress failed: ' . $e->getMessage());
            return $this->readerJsonError('Gagal menyimpan progres baca.', 500);
        }
    }

    private function readerJsonError(string $message, int $status = 400)
    {
        return $this->response->setStatusCode($status)->setJSON([
            'ok'        => false,
            'message'   => $message,
            'csrf_hash' => csrf_hash(),
        ]);
    }

    /**
     * Preload bookmark regulation IDs untuk mencegah N+1 query pada galeri.
     *
     * @return list<int>
     */
    private function userRegulationBookmarkIds(): array
    {
        $userId = (int) (session()->get('user_id') ?: 0);
        if ($userId < 1) {
            return [];
        }
        $rows = db_connect()->table('bookmarks')
            ->select('bookmarkable_id')
            ->where('user_id', $userId)
            ->where('bookmarkable_type', 'regulation')
            ->get()->getResultArray();
        return array_map('intval', array_column($rows, 'bookmarkable_id'));
    }

    /**
     * Validate that an upload path resolves under WRITEPATH/uploads to prevent
     * path traversal. Returns the real absolute path or null if unsafe.
     */
    private function resolveSafePath(string $relativePath): ?string
    {
        $basePath = realpath(WRITEPATH . 'uploads/regulations');
        $candidate = realpath(WRITEPATH . ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR));

        if ($basePath === false || $candidate === false) {
            return null;
        }

        $baseReal = rtrim($basePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if (strncmp($candidate, $baseReal, strlen($baseReal)) !== 0) {
            return null;
        }

        return $candidate;
    }
}
