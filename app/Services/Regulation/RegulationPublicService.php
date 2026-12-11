<?php

namespace App\Services\Regulation;

use App\Models\Regulation\CompetencyModel;
use App\Models\Regulation\ProcurementStageModel;
use App\Models\Regulation\RegulationCategoryModel;
use App\Models\Regulation\RegulationModel;

/**
 * Public landing service for Regulasi PBJ.
 *
 * Single source of truth for: listing, stats counters, detail assembly,
 * search. Kept thin — every method returns either plain arrays or null so
 * views never crash on empty data.
 *
 * BUG-003 fix: stats counts come from the same filtered source as listing
 * (published + public + not soft-deleted), not a separate count query.
 */
class RegulationPublicService
{
    public function __construct(
        private readonly RegulationModel $regulations = new RegulationModel(),
        private readonly RegulationCategoryModel $categories = new RegulationCategoryModel(),
        private readonly CompetencyModel $competencies = new CompetencyModel(),
        private readonly ProcurementStageModel $stages = new ProcurementStageModel(),
    ) {}

    /**
     * Public listing with search + category filter + facets + sorting + pagination.
     */
    public function list(
        int $page = 1,
        int $perPage = 9,
        ?int $categoryId = null,
        ?string $keyword = null,
        ?string $legalStatus = null,
        ?int $year = null,
        ?int $stageId = null,
        string $sort = 'newest',
        ?string $documentType = null,
        ?string $ownerUnit = null,
        ?string $issuer = null,
        ?string $verifStatus = null,
        bool $includeArchive = true,
        array $visibilities = ['public'],
        ?string $visibilityFilter = null,
        ?int $competencyId = null
    ): array {
        $db      = db_connect();
        $builder = $db->table('regulations r')
            ->select('r.id, r.document_code, r.title, r.slug, r.document_number, r.document_year,
                      r.document_type, r.document_nature, r.subcategory,
                      r.issuer_name, r.owner_unit, r.application_scope,
                      r.official_date, r.promulgation_date, r.effective_date, r.expired_at,
                      r.summary, r.key_provisions, r.keywords,
                      r.official_source_url, r.legal_status, r.verification_status, r.verified_at,
                      r.workflow_status, r.visibility,
                      r.cover_file_id, r.cover_image_path, r.consolidated_file_id, r.consolidated_note, r.view_count,
                      r.is_featured, r.carousel_enabled, r.carousel_order,
                      r.published_at, r.published_by, r.created_at,
                      rc.id AS category_id, rc.code AS category_code, rc.name AS category_name,
                      rc.slug AS category_slug, rc.is_archive_bucket AS category_is_archive,
                      rc.icon_file_id AS category_cover_file_id, rc.icon_class AS category_icon_class,
                      v.version_number AS current_version_number, v.file_id AS current_file_id,
                      fa.size_bytes AS file_size, fa.extension AS file_ext, fa.mime_type AS file_mime,
                      fa_cons.size_bytes AS consolidated_file_size, fa_cons.extension AS consolidated_file_ext, fa_cons.mime_type AS consolidated_file_mime,
                      COALESCE(rdc.dl_count, 0) AS download_count', false)
            ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
            ->join('regulation_versions v', 'v.id = r.current_version_id', 'left')
            ->join('file_assets fa', "fa.id = v.file_id AND fa.deleted_at IS NULL AND fa.lifecycle_status = 'available'", 'left', false)
            ->join('file_assets fa_cons', "fa_cons.id = r.consolidated_file_id AND fa_cons.deleted_at IS NULL AND fa_cons.lifecycle_status = 'available'", 'left', false)
            ->join('(SELECT regulation_id, COUNT(id) AS dl_count FROM regulation_downloads GROUP BY regulation_id) rdc', 'rdc.regulation_id = r.id', 'left')
            ->where('r.workflow_status', 'published')
            ->whereIn('r.visibility', $visibilities ?: ['public'])
            ->where('r.deleted_at', null);

        if ($visibilityFilter !== null && $visibilityFilter !== '' && in_array($visibilityFilter, $visibilities ?: ['public'], true)) {
            $builder->where('r.visibility', $visibilityFilter);
        }

        if ($categoryId) {
            $builder->where('r.category_id', $categoryId);
        }

        if ($keyword !== null && $keyword !== '') {
            $builder->groupStart()
                ->like('r.title', $keyword)
                ->orLike('r.document_number', $keyword)
                ->orLike('r.document_code', $keyword)
                ->orLike('r.subcategory', $keyword)
                ->orLike('r.summary', $keyword)
                ->orLike('r.key_provisions', $keyword)
                ->orLike('r.keywords', $keyword)
                ->orLike('r.issuer_name', $keyword)
                ->groupEnd();
        }

        if ($legalStatus !== null && $legalStatus !== '') {
            if ($legalStatus === 'active') {
                $builder->whereIn('r.legal_status', ['active', 'berlaku']);
            } elseif ($legalStatus === 'amended') {
                $builder->whereIn('r.legal_status', ['amended', 'diubah']);
            } elseif ($legalStatus === 'revoked') {
                $builder->whereIn('r.legal_status', ['revoked', 'dicabut']);
            } elseif ($legalStatus === 'expired') {
                $builder->whereIn('r.legal_status', ['expired', 'kedaluwarsa']);
            } elseif ($legalStatus === 'unverified') {
                $builder->whereIn('r.verification_status', ['unverified', 'needs_review', 'broken_link']);
            } else {
                $builder->where('r.legal_status', $legalStatus);
            }
        }

        $isSelectedArchiveCat = false;
        if ($categoryId) {
            $catCheck             = $this->categories->select('is_archive_bucket')->find($categoryId);
            $isSelectedArchiveCat = ! empty($catCheck['is_archive_bucket']);
        }

        if (! $includeArchive && ! $isSelectedArchiveCat && ! in_array($legalStatus, RegulationService::ARCHIVE_LEGAL_STATUSES, true)) {
            $builder->where('(rc.is_archive_bucket IS NULL OR rc.is_archive_bucket = 0)', null, false)
                ->whereNotIn('r.legal_status', RegulationService::ARCHIVE_LEGAL_STATUSES);
        }

        if ($documentType !== null && $documentType !== '') {
            $builder->where('r.document_type', $documentType);
        }
        if ($ownerUnit !== null && $ownerUnit !== '') {
            $builder->where('r.owner_unit', $ownerUnit);
        }
        if ($issuer !== null && $issuer !== '') {
            $builder->like('r.issuer_name', $issuer);
        }
        if ($verifStatus !== null && $verifStatus !== '') {
            $builder->where('r.verification_status', $verifStatus);
        }

        if ($year !== null && $year > 0) {
            $builder->where('r.document_year', $year);
        }

        if ($stageId !== null && $stageId > 0) {
            $builder->where("EXISTS (SELECT 1 FROM regulation_procurement_stages rps WHERE rps.regulation_id = r.id AND rps.procurement_stage_id = " . (int) $stageId . ")", null, false);
        }

        if ($competencyId !== null && $competencyId > 0) {
            $builder->where("EXISTS (SELECT 1 FROM regulation_competencies rcomp WHERE rcomp.regulation_id = r.id AND rcomp.competency_id = " . (int) $competencyId . ")", null, false);
        }

        // Sorting: memprioritaskan regulasi unggulan lalu kriteria urut terpilih
        match ($sort) {
            'year_desc' => $builder->orderBy('r.is_featured', 'DESC')->orderBy('r.document_year', 'DESC')->orderBy('r.document_number', 'DESC'),
            'downloads' => $builder->orderBy('download_count', 'DESC')->orderBy('r.published_at', 'DESC'),
            'views'     => $builder->orderBy('r.view_count', 'DESC')->orderBy('r.published_at', 'DESC'),
            'title'     => $builder->orderBy('r.title', 'ASC'),
            'number'    => $builder->orderBy('r.document_number', 'ASC')->orderBy('r.document_year', 'DESC'),
            default     => $builder
                ->orderBy('r.is_featured', 'DESC')
                ->orderBy('CASE WHEN r.is_featured = 1 THEN COALESCE(r.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
                ->orderBy('COALESCE(r.published_at, r.official_date, r.created_at)', 'DESC', false)
                ->orderBy('r.id', 'DESC'),
        };

        $total = (clone $builder)->countAllResults();
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));

        $items = $builder->limit($perPage, ($page - 1) * $perPage)->get()->getResultArray();

        // Attach procurement stages to each regulation item
        if (! empty($items)) {
            $regIds = array_column($items, 'id');
            $stagesRows = $db->table('regulation_procurement_stages rps')
                ->select('rps.regulation_id, ps.id AS stage_id, ps.name AS stage_name')
                ->join('procurement_stages ps', 'ps.id = rps.procurement_stage_id')
                ->whereIn('rps.regulation_id', $regIds)
                ->get()->getResultArray();

            $stageMap = [];
            foreach ($stagesRows as $sr) {
                $stageMap[(int) $sr['regulation_id']][] = [
                    'id'   => (int) $sr['stage_id'],
                    'name' => $sr['stage_name'],
                ];
            }

            foreach ($items as &$it) {
                $it['stages'] = $stageMap[(int) $it['id']] ?? [];
            }
            unset($it);
        }

        return [
            'items'      => $items,
            'total'      => $total,
            'page'       => $page,
            'totalPages' => $totalPages,
            'perPage'    => $perPage,
        ];
    }

    /**
     * Statistics counters — derived from the SAME base scope as list()
     * so the counters never disagree with the listing (BUG-003).
     */
    public function stats(array $visibilities = ['public'], bool $includeArchive = true): array
    {
        $vis      = $visibilities ?: ['public'];
        $cacheKey = 'reg_stats_v' . RegulationService::cacheVersion() . '_' . md5(implode(',', $vis) . '_' . ($includeArchive ? '1' : '0'));
        try {
            $cached = cache($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable) {
        }

        $db       = db_connect();
        $fullBase = $db->table('regulations r')
            ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
            ->where('r.workflow_status', 'published')
            ->whereIn('r.visibility', $vis)
            ->where('r.deleted_at', null);

        $revokedCount = (clone $fullBase)->whereIn('r.legal_status', RegulationService::ARCHIVE_LEGAL_STATUSES)->countAllResults();

        $base = clone $fullBase;
        if (! $includeArchive) {
            $base->where('(rc.is_archive_bucket IS NULL OR rc.is_archive_bucket = 0)', null, false)
                ->whereNotIn('r.legal_status', RegulationService::ARCHIVE_LEGAL_STATUSES);
        }

        $totalPublished = (clone $base)->countAllResults();
        $activeCount    = (clone $base)->whereIn('r.legal_status', ['active', 'berlaku'])->countAllResults();
        $amendedCount   = (clone $base)->whereIn('r.legal_status', ['amended', 'diubah'])->countAllResults();
        $verifiedCount  = (clone $base)->where('r.verification_status', 'verified')->countAllResults();
        $unverifiedCnt  = (clone $base)->whereIn('r.verification_status', ['unverified', 'needs_review', 'broken_link'])->countAllResults();

        $dlQuery = $db->table('regulation_downloads rd')
            ->join('regulations r2', 'r2.id = rd.regulation_id', 'inner')
            ->join('regulation_categories rc2', 'rc2.id = r2.category_id', 'left')
            ->where('r2.deleted_at', null)
            ->where('r2.workflow_status', 'published')
            ->whereIn('r2.visibility', $vis);
        if (! $includeArchive) {
            $dlQuery->where('(rc2.is_archive_bucket IS NULL OR rc2.is_archive_bucket = 0)', null, false)
                ->whereNotIn('r2.legal_status', RegulationService::ARCHIVE_LEGAL_STATUSES);
        }
        $dlCount = (int) $dlQuery->countAllResults();

        $viewsRow = (clone $base)->selectSum('r.view_count', 'total_views')->get()->getRowArray();
        $viewSum  = (int) ($viewsRow['total_views'] ?? 0);

        $out = [
            'total'            => $totalPublished,
            'categories'       => (clone $this->categories)->where('is_active', 1)->countAllResults(),
            'published'        => $totalPublished,
            'downloaded'       => $dlCount,
            'total_views'      => $viewSum,
            'active_count'     => $activeCount,
            'amended_count'    => $amendedCount,
            'revoked_count'    => $revokedCount,
            'verified_count'   => $verifiedCount,
            'unverified_count' => $unverifiedCnt,
        ];
        try {
            cache()->save($cacheKey, $out, 300);
        } catch (\Throwable) {
        }
        return $out;
    }

    /**
     * Distinct document years for the filter dropdown.
     */
    public function distinctYears(array $visibilities = ['public']): array
    {
        $vis      = $visibilities ?: ['public'];
        $cacheKey = 'reg_years_v' . RegulationService::cacheVersion() . '_' . md5(implode(',', $vis));
        try {
            $cached = cache($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable) {
        }

        $rows = db_connect()->table('regulations r')
            ->select('r.document_year')
            ->distinct()
            ->where('r.workflow_status', 'published')
            ->whereIn('r.visibility', $vis)
            ->where('r.deleted_at', null)
            ->where('r.document_year IS NOT NULL', null, false)
            ->orderBy('r.document_year', 'DESC')
            ->get()->getResultArray();

        $out = array_values(array_filter(array_column($rows, 'document_year')));
        try {
            cache()->save($cacheKey, $out, 300);
        } catch (\Throwable) {
        }
        return $out;
    }

    /**
     * Distinct issuers for filter dropdown.
     */
    public function distinctIssuers(array $visibilities = ['public']): array
    {
        $vis      = $visibilities ?: ['public'];
        $cacheKey = 'reg_issuers_v' . RegulationService::cacheVersion() . '_' . md5(implode(',', $vis));
        try {
            $cached = cache($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable) {
        }

        $rows = db_connect()->table('regulations r')
            ->select('r.issuer_name')
            ->distinct()
            ->where('r.workflow_status', 'published')
            ->whereIn('r.visibility', $vis)
            ->where('r.deleted_at', null)
            ->where('r.issuer_name IS NOT NULL', null, false)
            ->where('r.issuer_name !=', '')
            ->orderBy('r.issuer_name', 'ASC')
            ->get()->getResultArray();

        $out = array_values(array_filter(array_column($rows, 'issuer_name')));
        try {
            cache()->save($cacheKey, $out, 300);
        } catch (\Throwable) {
        }
        return $out;
    }

    /**
     * Categories with their regulation_count for the 01..09 cards & filter sidebar.
     */
    public function categoriesWithCount(array $visibilities = ['public'], bool $includeArchive = true): array
    {
        $vis      = $visibilities ?: ['public'];
        $cacheKey = 'reg_cats_v' . RegulationService::cacheVersion() . '_' . md5(implode(',', $vis) . '_' . ($includeArchive ? '1' : '0'));
        try {
            $cached = cache($cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        } catch (\Throwable) {
        }

        $visList   = implode(',', array_map(static fn($v) => db_connect()->escape($v), $vis));
        $archList  = implode(',', array_map(static fn($s) => db_connect()->escape($s), RegulationService::ARCHIVE_LEGAL_STATUSES));
        $archCond  = $includeArchive
            ? ''
            : " AND (regulation_categories.is_archive_bucket = 1 OR r.legal_status NOT IN ({$archList}))";

        $out = $this->categories
            ->select('regulation_categories.*, COUNT(r.id) AS regulation_count', false)
            ->join('regulations r',
                "r.category_id = regulation_categories.id AND r.deleted_at IS NULL
                 AND r.workflow_status = 'published' AND r.visibility IN ({$visList}){$archCond}",
                'left')
            ->where('regulation_categories.is_active', 1)
            ->groupBy('regulation_categories.id')
            ->orderBy('CASE WHEN regulation_categories.code IS NULL OR regulation_categories.code = "" THEN 999 ELSE regulation_categories.sort_order END', 'ASC', false)
            ->orderBy('regulation_categories.sort_order', 'ASC')
            ->orderBy('regulation_categories.name', 'ASC')
            ->findAll();

        try {
            cache()->save($cacheKey, $out, 300);
        } catch (\Throwable) {
        }
        return $out;
    }

    public function stages(): array
    {
        return $this->stages->listActive();
    }

    public function competencies(): array
    {
        return $this->competencies->listActive();
    }

    /**
     * Top N regulations by download count (BUG-006 supportive data).
     */
    public function popular(int $limit = 4): array
    {
        return db_connect()->table('regulations r')
            ->select('r.id, r.slug, r.title, r.document_number, r.document_year, r.legal_status,
                      r.issuer_name, r.official_date, r.effective_date, r.summary,
                      r.cover_file_id, r.cover_image_path, r.consolidated_file_id, r.consolidated_note, r.view_count,
                      r.is_featured, r.carousel_enabled, r.carousel_order,
                      rc.name AS category_name, rc.icon_file_id AS category_cover_file_id, rc.icon_class AS category_icon_class,
                      COALESCE(rdc.dl_count, 0) AS download_count', false)
            ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
            ->join('(SELECT regulation_id, COUNT(id) AS dl_count FROM regulation_downloads GROUP BY regulation_id) rdc', 'rdc.regulation_id = r.id', 'left')
            ->where('r.workflow_status', 'published')
            ->where('r.visibility', 'public')
            ->where('r.deleted_at', null)
            ->orderBy('download_count', 'DESC')
            ->orderBy('r.published_at', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }
    /**
     * Ambil regulasi prioritas galeri (unggulan didahulukan, tanpa hero carousel terpisah).
     */
    public function spotlightRegulations(string $mode = 'all', int $limit = 6): array
    {
        $limit = max(1, min(15, $limit));
        $db    = db_connect();

        $builder = $db->table('regulations r')
            ->select('r.id, r.slug, r.title, r.document_number, r.document_year, r.legal_status,
                      r.issuer_name, r.official_date, r.effective_date, r.summary,
                      r.cover_file_id, r.cover_image_path, r.is_featured, r.carousel_order,
                      r.published_at,
                      rc.name AS category_name, rc.slug AS category_slug,
                      rc.icon_file_id AS category_cover_file_id, rc.icon_class AS category_icon_class,
                      COALESCE(rdc.dl_count, 0) AS download_count', false)
            ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
            ->join('(SELECT regulation_id, COUNT(id) AS dl_count FROM regulation_downloads GROUP BY regulation_id) rdc', 'rdc.regulation_id = r.id', 'left')
            ->where('r.workflow_status', 'published')
            ->where('r.visibility', 'public')
            ->where('r.deleted_at', null);

        if ($mode === 'featured' || $mode === 'featured_only') {
            $builder->where('r.is_featured', 1);
        } elseif ($mode !== 'all' && $mode !== '') {
            $builder->where('rc.slug', $mode);
        }

        $results = $builder
            ->orderBy('r.is_featured', 'DESC')
            ->orderBy('CASE WHEN r.is_featured = 1 THEN COALESCE(r.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
            ->orderBy('COALESCE(r.published_at, r.official_date, r.created_at)', 'DESC', false)
            ->orderBy('r.id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();

        if (empty($results) && $mode !== 'all') {
            return $this->spotlightRegulations('all', $limit);
        }

        return $results;
    }

    

    /**
     * Single regulation detail. Returns null if not published+public.
     * Mendukung slug maupun numeric ID (mis. tautan bookmark Workspace).
     */
    public function recentChanges(int $limit = 4, array $visibilities = ['public']): array
    {
        return db_connect()->table('regulations r')
            ->select('r.id, r.slug, r.document_code, r.title, r.document_number, r.document_year, r.legal_status, r.verification_status, rc.name AS category_name, rc.code AS category_code')
            ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
            ->where('r.workflow_status', 'published')
            ->whereIn('r.visibility', $visibilities ?: ['public'])
            ->where('r.deleted_at', null)
            ->whereIn('r.legal_status', ['amended', 'revoked', 'replaced'])
            ->orderBy('COALESCE(r.updated_at, r.published_at, r.created_at)', 'DESC', false)
            ->limit($limit)
            ->get()->getResultArray();
    }

    public function recentVerified(int $limit = 4, array $visibilities = ['public']): array
    {
        return db_connect()->table('regulations r')
            ->select('r.id, r.slug, r.document_code, r.title, r.document_number, r.document_year, r.legal_status, r.verified_at, rc.name AS category_name, rc.code AS category_code')
            ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
            ->where('r.workflow_status', 'published')
            ->whereIn('r.visibility', $visibilities ?: ['public'])
            ->where('r.deleted_at', null)
            ->where('r.verification_status', 'verified')
            ->orderBy('r.verified_at', 'DESC')
            ->orderBy('r.id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    public function detail(string $slug, array $visibilities = ['public']): ?array
    {
        $builder = $this->regulations->select('regulations.*, rc.code AS category_code, rc.name AS category_name, rc.slug AS category_slug,
                                                rc.description AS category_description, rc.is_archive_bucket AS category_is_archive,
                                                rc.icon_file_id AS category_cover_file_id, rc.icon_class AS category_icon_class,
                                                u_ver.name AS verifier_name,
                                                v.version_number AS current_version_number,
                                                v.file_id AS current_file_id,
                                                v.changelog AS current_changelog,
                                                v.created_at AS current_version_created_at,
                                                fa.original_name AS current_file_name,
                                                fa.size_bytes AS current_file_size,
                                                fa.mime_type AS current_file_mime,
                                                fa.extension AS current_file_ext,
                                                fa_cons.original_name AS consolidated_file_name,
                                                fa_cons.size_bytes AS consolidated_file_size,
                                                fa_cons.path AS consolidated_file_path,
                                                fa_cons.mime_type AS consolidated_file_mime')
            ->join('regulation_categories rc', 'rc.id = regulations.category_id', 'left')
            ->join('users u_ver', 'u_ver.id = regulations.verified_by', 'left')
            ->join('regulation_versions v', 'v.id = regulations.current_version_id', 'left')
            ->join('file_assets fa', "fa.id = v.file_id AND fa.deleted_at IS NULL AND fa.lifecycle_status = 'available'", 'left', false)
            ->join('file_assets fa_cons', "fa_cons.id = regulations.consolidated_file_id AND fa_cons.deleted_at IS NULL AND fa_cons.lifecycle_status = 'available'", 'left', false);

        if (ctype_digit($slug)) {
            $builder->where('regulations.id', (int) $slug);
        } else {
            $builder->where('regulations.slug', $slug);
        }

        $regulation = $builder
            ->where('regulations.workflow_status', 'published')
            ->whereIn('regulations.visibility', $visibilities ?: ['public'])
            ->where('regulations.deleted_at', null)
            ->first();

        if ($regulation) {
            $regId = (int) $regulation['id'];
            $db = db_connect();
            $regulation['stages'] = $db->table('regulation_procurement_stages rps')
                ->select('ps.id, ps.key, ps.name, ps.description')
                ->join('procurement_stages ps', 'ps.id = rps.procurement_stage_id')
                ->where('rps.regulation_id', $regId)
                ->orderBy('ps.sort_order', 'ASC')
                ->get()->getResultArray();
            $regulation['download_count'] = (int) $db->table('regulation_downloads')
                ->where('regulation_id', $regId)
                ->countAllResults();
        }

        return $regulation ?: null;
    }

    /**
     * All versions of a regulation (history).
     */
    public function versions(int $regulationId): array
    {
        return db_connect()->table('regulation_versions v')
            ->select('v.*, v.changelog, fa.original_name, fa.size_bytes, fa.mime_type, fa.extension')
            ->join('file_assets fa', "fa.id = v.file_id AND fa.deleted_at IS NULL AND fa.lifecycle_status = 'available'", 'left', false)
            ->where('v.regulation_id', $regulationId)
            ->orderBy('v.version_number', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * All relations for a regulation (both directions).
     * Uses 2 simple queries to avoid CASE-with-? binding issue
     * (BUG-001 root cause was: BaseBuilder cannot bind ? positional inside CASE).
     */
    public function relations(int $regulationId, array $visibilities = ['public']): array
    {
        $db  = db_connect();
        $vis = $visibilities ?: ['public'];

        // Outgoing: source = $regulationId
        $out = $db->table('regulation_relations rr')
            ->select('rr.relation_type, rr.notes, "outgoing" AS direction,
                      r_other.id AS related_id, r_other.slug AS related_slug, r_other.document_code AS related_document_code,
                      r_other.title AS related_title, r_other.document_number AS related_document_number,
                      r_other.legal_status AS related_legal_status, r_other.workflow_status AS related_workflow_status')
            ->join('regulations r_other', 'r_other.id = rr.target_regulation_id', 'left')
            ->where('rr.source_regulation_id', $regulationId)
            ->where('r_other.deleted_at', null)
            ->where('r_other.workflow_status', 'published')
            ->whereIn('r_other.visibility', $vis)
            ->get()->getResultArray();

        // Incoming: target = $regulationId
        $inc = $db->table('regulation_relations rr')
            ->select('rr.relation_type, rr.notes, "incoming" AS direction,
                      r_other.id AS related_id, r_other.slug AS related_slug, r_other.document_code AS related_document_code,
                      r_other.title AS related_title, r_other.document_number AS related_document_number,
                      r_other.legal_status AS related_legal_status, r_other.workflow_status AS related_workflow_status')
            ->join('regulations r_other', 'r_other.id = rr.source_regulation_id', 'left')
            ->where('rr.target_regulation_id', $regulationId)
            ->where('r_other.deleted_at', null)
            ->where('r_other.workflow_status', 'published')
            ->whereIn('r_other.visibility', $vis)
            ->get()->getResultArray();

        return array_merge($out, $inc);
    }

    /**
     * Competencies attached to a regulation via pivot table.
     */
    public function competenciesForRegulation(int $regulationId): array
    {
        return db_connect()->table('regulation_competencies rc')
            ->select('c.id, c.key, c.name')
            ->join('competencies c', 'c.id = rc.competency_id')
            ->where('rc.regulation_id', $regulationId)
            ->get()->getResultArray();
    }

    /**
     * Other regulations in the same category (related sidebar).
     */
    public function relatedRegulations(int $regulationId, int $categoryId, int $limit = 3, array $visibilities = ['public']): array
    {
        return $this->regulations
            ->select('regulations.id, regulations.slug, regulations.document_code, regulations.title, regulations.document_number,
                      regulations.document_year, regulations.issuer_name, regulations.legal_status, regulations.visibility,
                      regulations.cover_file_id, regulations.cover_image_path,
                      rc.name AS category_name, rc.icon_file_id AS category_cover_file_id, rc.icon_class AS category_icon_class,
                      v.version_number AS current_version_number')
            ->join('regulation_categories rc', 'rc.id = regulations.category_id', 'left')
            ->join('regulation_versions v', 'v.id = regulations.current_version_id', 'left')
            ->where('regulations.category_id', $categoryId)
            ->where('regulations.id !=', $regulationId)
            ->where('regulations.workflow_status', 'published')
            ->whereIn('regulations.visibility', $visibilities ?: ['public'])
            ->where('regulations.deleted_at', null)
            ->whereNotIn('regulations.legal_status', RegulationService::ARCHIVE_LEGAL_STATUSES)
            ->orderBy('regulations.is_featured', 'DESC')
            ->orderBy('regulations.published_at', 'DESC')
            ->limit($limit)
            ->findAll();
    }

    /**
     * Lookup the current version + its file_assets row, used by download/preview.
     */
    public function currentVersion(int $regulationId): ?array
    {
        $row = db_connect()->table('regulation_versions v')
            ->select('v.*, fa.id AS file_id, fa.path, fa.original_name, fa.size_bytes, fa.mime_type, fa.extension')
            ->join('file_assets fa', "fa.id = v.file_id AND fa.deleted_at IS NULL AND fa.lifecycle_status = 'available'", 'inner', false)
            ->where('v.regulation_id', $regulationId)
            ->where('v.is_current', 1)
            ->get()->getRowArray();
        return $row ?: null;
    }

    /**
     * Lookup versi spesifik (untuk preview/unduh arsip riwayat versi).
     */
    public function versionById(int $regulationId, int $versionId): ?array
    {
        $row = db_connect()->table('regulation_versions v')
            ->select('v.*, fa.id AS file_id, fa.path, fa.original_name, fa.size_bytes, fa.mime_type, fa.extension')
            ->join('file_assets fa', "fa.id = v.file_id AND fa.deleted_at IS NULL AND fa.lifecycle_status = 'available'", 'inner', false)
            ->where('v.regulation_id', $regulationId)
            ->where('v.id', $versionId)
            ->get()->getRowArray();
        return $row ?: null;
    }

    public function categoryById(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }
        return $this->categories->where('id', $id)->where('is_active', 1)->first() ?: null;
    }

    /**
     * Format tanggal konsisten Bahasa Indonesia (Januari–Desember).
     */
    public static function formatIndonesianDate(?string $dateStr, bool $withTime = false): string
    {
        if (empty($dateStr)) {
            return '-';
        }
        $ts = strtotime($dateStr);
        if (! $ts) {
            return '-';
        }
        static $months = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        $base = date('d', $ts) . ' ' . ($months[(int) date('n', $ts)] ?? date('F', $ts)) . ' ' . date('Y', $ts);
        return $withTime ? $base . ', ' . date('H:i', $ts) : $base;
    }

    /**
     * Daftar kompetensi PBJ aktif untuk filter dropdown katalog.
     *
     * @return list<array<string, mixed>>
     */
    public function competenciesActive(): array
    {
        return $this->competencies
            ->where('is_active', 1)
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    /**
     * Categories list (simple dropdown for filter).
     */
    public function categoriesActive(): array
    {
        return $this->categories
            ->where('is_active', 1)
            ->orderBy('name')
            ->findAll();
    }

    /**
     * Find category by slug — null if not found (BUG-004).
     */
    public function categoryBySlug(string $slug): ?array
    {
        $found = $this->categories
            ->where('slug', $slug)
            ->where('is_active', 1)
            ->first();
        if ($found) {
            return $found;
        }
        $mappedSlug = RegulationService::CATEGORY_SLUG_ALIASES[$slug] ?? null;
        if ($mappedSlug !== null) {
            return $this->categories
                ->where('slug', $mappedSlug)
                ->where('is_active', 1)
                ->first() ?: null;
        }
        return null;
    }
}