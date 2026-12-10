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
        $page           = max(1, (int) ($this->request->getGet('page') ?: 1));
        $categoryId     = (int) ($this->request->getGet('category_id') ?: 0) ?: null;
        $keyword        = trim((string) ($this->request->getGet('q') ?: '')) ?: null;
        $legalStatus    = trim((string) ($this->request->getGet('status') ?: $this->request->getGet('legal_status') ?: '')) ?: null;
        $year           = (int) ($this->request->getGet('year') ?: 0) ?: null;
        $stageId        = (int) ($this->request->getGet('stage_id') ?: 0) ?: null;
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
            $page,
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
            $includeArchive
        );

        $bookmarkedIds = $this->userRegulationBookmarkIds();

        return view('landing/pages/regulation', [
            'title'               => $selectedCatObj
                ? 'Kategori ' . $selectedCatObj['name'] . ' | DIREL PBJ Lampung'
                : 'DIREL PBJ — Direktori Regulasi PBJ Lampung | BegawiPengadaan',
            'metaDescription'     => $selectedCatObj
                ? 'Kumpulan dokumen ' . $selectedCatObj['name'] . ' dalam DIREL PBJ (Direktori Regulasi PBJ) Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung.'
                : 'DIREL PBJ (Direktori Regulasi PBJ) Biro Pengadaan Barang dan Jasa Sekretariat Daerah Provinsi Lampung: Perpres PBJ, PerLKPP, Pergub Lampung, 12 siklus PBJ, riwayat versi, dan naskah resmi.',
            'pageTitle'           => $selectedCatObj ? 'DIREL PBJ · ' . $selectedCatObj['name'] : 'DIREL PBJ (Direktori Regulasi PBJ)',
            'regulations'         => $result['items'],
            'totalRegulations'    => $result['total'],
            'currentPage'         => $result['page'],
            'totalPages'          => $result['totalPages'],
            'perPage'             => $result['perPage'],
            'categories'          => $this->svc->categoriesWithCount(['public'], $includeArchive),
            'stages'              => $this->svc->stages(),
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

        $page            = max(1, (int) ($this->request->getGet('page') ?: 1));
        $keyword         = trim((string) ($this->request->getGet('q') ?: '')) ?: null;
        $legalStatus     = trim((string) ($this->request->getGet('status') ?: $this->request->getGet('legal_status') ?: '')) ?: null;
        $year            = (int) ($this->request->getGet('year') ?: 0) ?: null;
        $stageId         = (int) ($this->request->getGet('stage_id') ?: 0) ?: null;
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
            $page,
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
            $includeArchive
        );

        return view('landing/pages/regulation', [
            'title'               => 'Kategori ' . $category['name'] . ' | DIREL PBJ Lampung',
            'metaDescription'     => 'Kumpulan dokumen ' . $category['name'] . ' pada DIREL PBJ (Direktori Regulasi PBJ) Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung.',
            'pageTitle'           => 'DIREL PBJ · ' . $category['name'],
            'regulations'         => $result['items'],
            'totalRegulations'    => $result['total'],
            'currentPage'         => $result['page'],
            'totalPages'          => $result['totalPages'],
            'perPage'             => $result['perPage'],
            'categories'          => $this->svc->categoriesWithCount(['public'], $includeArchive),
            'stages'              => $this->svc->stages(),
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

        $regId     = (int) $regulation['id'];
        $catCovId  = (int) ($regulation['category_cover_file_id'] ?? 0);
        $ogImage   = $catCovId > 0 ? site_url('file/' . $catCovId) : null;
        $canonUrl  = site_url('regulasi/' . $regulation['slug']);

        return view('landing/pages/regulation_detail', [
            'title'           => ($regulation['document_number'] ?? 'Detail') . ' | DIREL PBJ · Biro PBJ Setda Lampung',
            'metaDescription' => mb_strimwidth((string) ($regulation['title'] . ' — ' . ($regulation['summary'] ?: $regulation['issuer_name'] ?? '')), 0, 160, '...'),
            'ogImage'         => $ogImage,
            'canonicalUrl'    => $canonUrl,
            'pageTitle'       => $regulation['document_number'] ?? 'Detail Regulasi',
            'regulation'      => $regulation,
            'versions'        => $this->svc->versions($regId),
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
            'viewMode'        => 'detail',
        ]);
    }

    public function versions(string $slug)
    {
        $regulation = $this->svc->detail($slug);
        if (! $regulation) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Regulasi tidak ditemukan.');
        }

        $regId    = (int) $regulation['id'];
        $versions = $this->svc->versions($regId);
        $catCovId = (int) ($regulation['category_cover_file_id'] ?? 0);

        return view('landing/pages/regulation_detail', [
            'title'           => 'Riwayat Versi ' . ($regulation['document_number'] ?? '') . ' | BegawiPengadaan',
            'metaDescription' => 'Riwayat versi dan pembaruan naskah resmi ' . ($regulation['document_number'] ?? '') . ' — ' . mb_strimwidth((string) ($regulation['title'] ?? ''), 0, 110, '...'),
            'ogImage'         => $catCovId > 0 ? site_url('file/' . $catCovId) : null,
            'canonicalUrl'    => site_url('regulasi/' . $regulation['slug']),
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
        ]);
    }

    public function relations(string $slug)
    {
        $regulation = $this->svc->detail($slug);
        if (! $regulation) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Regulasi tidak ditemukan.');
        }

        $regId     = (int) $regulation['id'];
        $relations = $this->svc->relations($regId);
        $catCovId  = (int) ($regulation['category_cover_file_id'] ?? 0);

        return view('landing/pages/regulation_detail', [
            'title'           => 'Relasi & Keterkaitan ' . ($regulation['document_number'] ?? '') . ' | BegawiPengadaan',
            'metaDescription' => 'Peta relasi hukum dan keterkaitan norma untuk ' . ($regulation['document_number'] ?? '') . ' — ' . mb_strimwidth((string) ($regulation['title'] ?? ''), 0, 110, '...'),
            'ogImage'         => $catCovId > 0 ? site_url('file/' . $catCovId) : null,
            'canonicalUrl'    => site_url('regulasi/' . $regulation['slug']),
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
        ]);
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
                'mime_type' => $regulation['consolidated_file_mime'] ?? 'application/pdf',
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

        $mime          = ! empty($version['mime_type']) ? $version['mime_type'] : 'application/octet-stream';
        $ext           = ! empty($version['extension']) ? $version['extension'] : pathinfo($fullPath, PATHINFO_EXTENSION);
        $safeDocNumber = preg_replace('/[^\w.\-]/', '_', (string) ($regulation['document_number'] ?? 'preview'));
        $safeExt       = preg_replace('/[^\w]/', '', (string) $ext);
        $inlineName    = $safeDocNumber . ($safeExt !== '' ? '.' . $safeExt : '');

        return $this->response->download($fullPath, null)
            ->setFileName($inlineName)
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'inline; filename="' . $inlineName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff');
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
                'mime_type'      => $regulation['consolidated_file_mime'] ?? 'application/pdf',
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

        // BUG-005: log to regulation_downloads table.
        $userId = session()->get('user_id');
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

        $mime = ! empty($version['mime_type']) ? $version['mime_type'] : 'application/octet-stream';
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
