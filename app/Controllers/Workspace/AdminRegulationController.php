<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Models\Regulation\CompetencyModel;
use App\Models\Regulation\ProcurementStageModel;
use App\Models\Regulation\RegulationCategoryModel;
use App\Models\Regulation\RegulationDownloadLogModel;
use App\Models\Regulation\RegulationModel;
use App\Models\Regulation\RegulationRelationModel;
use App\Models\Regulation\RegulationVersionModel;
use App\Services\AuditService;
use App\Services\FileStorageService;
use App\Services\Regulation\RegulationService;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\HTTP\Exceptions\RedirectException;

/**
 * Manajemen Regulasi PBJ Terpadu di Workspace Admin.
 * Mengadopsi fitur Direktori Regulasi, Kategori (+ Cover Kategori), Relasi Silsilah,
 * Tahapan Siklus PBJ, Kompetensi, Riwayat Versi, dan Log Unduhan dengan pola compact & seamless.
 */
class AdminRegulationController extends BaseController
{
    public const RELATION_TYPES = RegulationService::RELATION_TYPES;

    public const LEGAL_STATUSES = RegulationService::LEGAL_STATUSES;

    public const VERIFICATION_STATUSES = RegulationService::VERIFICATION_STATUSES;

    public const CORE_CATEGORY_SLUGS = [
        '01' => 'landasan-hukum-nasional',
        '02' => 'regulasi-induk-pbj',
        '03' => 'regulasi-teknis-lkpp',
        '04' => 'regulasi-kementerian-lembaga',
        '05' => 'regulasi-pemprov-lampung',
        '06' => 'kebijakan-operasional-biro-pbj',
        '07' => 'pedoman-standar-dokumen-teknis',
        '08' => 'pengawasan-kepatuhan-penyelesaian',
        '09' => 'arsip-regulasi-historis',
    ];

    public const CORE_STAGE_KEYS = [
        'GOV', 'PLAN', 'PREP', 'SWAKELOLA', 'SELECT', 'EPURCHASE',
        'CONTRACT', 'HANDOVER', 'AUDIT', 'ADVOCACY', 'LPSE', 'SPECIAL',
    ];

    public const INVERSE_RELATION_MAP = [
        'amends'              => 'amended_by',
        'amended_by'          => 'amends',
        'revokes'             => 'revoked_by',
        'revoked_by'          => 'revokes',
        'replaces'            => 'replaced_by',
        'replaced_by'         => 'replaces',
        'superseded_by'       => 'replaces',
        'implements'          => 'implemented_by',
        'implemented_by'      => 'implements',
        'legal_basis_for'     => 'based_on',
        'based_on'            => 'legal_basis_for',
        'technical_guide_for' => 'guided_by',
        'guided_by'           => 'technical_guide_for',
        'transitional_of'     => 'has_transitional',
        'has_transitional'    => 'transitional_of',
        'references'          => 'referenced_by',
        'referenced_by'       => 'references',
        'supplements'         => 'supplemented_by',
        'supplemented_by'     => 'supplements',
    ];

    public const WORKFLOW_LABELS = [
        'draft'             => 'Draft',
        'submitted'         => 'Diajukan Review',
        'in_review'         => 'Sedang Ditinjau',
        'revision_required' => 'Perlu Revisi',
        'approved'          => 'Disetujui',
        'published'         => 'Dipublikasikan',
        'rejected'          => 'Ditolak',
        'archived'          => 'Diarsipkan',
    ];

    private const MAX_DOC_BYTES   = 20 * 1024 * 1024; // 20 MB
    private const MAX_COVER_BYTES = 2 * 1024 * 1024;  // 2 MB

    private ConnectionInterface $db;
    private AuditService $audit;
    private RegulationModel $regulations;
    private RegulationCategoryModel $categories;
    private RegulationVersionModel $versions;
    private RegulationRelationModel $relations;
    private ProcurementStageModel $stages;
    private CompetencyModel $competencies;
    private RegulationService $service;

    public function __construct()
    {
        $this->db           = db_connect();
        $this->audit        = new AuditService();
        $this->regulations  = new RegulationModel();
        $this->categories   = new RegulationCategoryModel();
        $this->versions     = new RegulationVersionModel();
        $this->relations    = new RegulationRelationModel();
        $this->stages       = new ProcurementStageModel();
        $this->competencies = new CompetencyModel();
        $this->service      = new RegulationService($this->regulations, $this->versions, $this->audit);
    }

    private function assertAdminOnly(): int
    {
        if (session()->get('isLoggedIn') !== true) {
            throw new RedirectException(
                redirect()->to(site_url('dashboard/masuk'))->with('error', 'Silakan masuk terlebih dahulu.')
            );
        }
        $userId = (int) session()->get('user_id');
        $auth   = new \App\Services\Identity\AuthorizationService();
        if ($userId < 1 || ! $auth->canAccessWorkspaceModule('regulations')) {
            throw new RedirectException(
                redirect()->to(site_url('workspace'))->with('error', 'Akses ditolak: Modul Kelola Regulasi PBJ hanya untuk Administrator atau Admin Regulasi.')
            );
        }
        return $userId;
    }

    private function baseViewData(string $title, array $breadcrumbTail = []): array
    {
        $auth      = new \App\Services\Identity\AuthorizationService();
        $rootLabel = $auth->isFullAdmin() ? 'Admin' : 'Workspace';
        $rootUrl   = $auth->isFullAdmin() ? route_to('workspace.admin.home') : route_to('workspace.home');
        return [
            'pageTitle'       => $title . ' | Workspace Admin',
            'breadcrumbTitle' => $title,
            'breadcrumbTail'  => array_merge([['label' => $rootLabel, 'url' => $rootUrl]], $breadcrumbTail),
            'userName'        => (string) (session()->get('name') ?: session()->get('user_name') ?: $auth->resolveWorkspaceRoleLabel()),
        ];
    }

    /**
     * Hitung statistik dan anomali integritas modul Regulasi PBJ.
     */
    private function computeStatsAndIntegrity(): array
    {
        $allCats = $this->categories->listAll();
        $missingCatCover = 0;
        foreach ($allCats as $c) {
            if (empty($c['icon_file_id'])) {
                $missingCatCover++;
            }
        }

        $missingCurrentVer = (int) $this->db->table('regulations')
            ->where('deleted_at', null)
            ->where('workflow_status', 'published')
            ->where('current_version_id', null)
            ->countAllResults();

        $emptyIssuer = (int) $this->db->table('regulations')
            ->where('deleted_at', null)
            ->groupStart()
                ->where('issuer_name', '')
                ->orWhere('issuer_name', null)
            ->groupEnd()
            ->countAllResults();

        $needsReview = (int) $this->db->table('regulations')
            ->where('deleted_at', null)
            ->whereIn('workflow_status', ['submitted', 'in_review', 'revision_required'])
            ->countAllResults();

        $draftCount = (int) $this->db->table('regulations')
            ->where('deleted_at', null)
            ->where('workflow_status', 'draft')
            ->countAllResults();

        $verifiedCount = (int) $this->db->table('regulations')
            ->where('deleted_at', null)
            ->where('verification_status', 'verified')
            ->countAllResults();

        $viewsRow = $this->db->table('regulations')
            ->selectSum('view_count', 'total_views')
            ->where('deleted_at', null)
            ->get()->getRowArray();

        $stats = [
            'total'       => (int) $this->db->table('regulations')->where('deleted_at', null)->countAllResults(),
            'published'   => (int) $this->db->table('regulations')->where('deleted_at', null)->where('workflow_status', 'published')->countAllResults(),
            'draft'       => $draftCount,
            'verified'    => $verifiedCount,
            'featured'    => (int) $this->db->table('regulations')->where('deleted_at', null)->where('is_featured', 1)->countAllResults(),
            'categories'  => count($allCats),
            'stages'      => (int) $this->db->table('procurement_stages')->where('is_active', 1)->countAllResults(),
            'relations'   => (int) $this->db->table('regulation_relations')->countAllResults(),
            'downloads'   => (int) $this->db->table('regulation_downloads')->countAllResults(),
            'views'       => (int) ($viewsRow['total_views'] ?? 0),
            'needs_review'=> $needsReview,
        ];

        $integrity = [
            'categories_missing_cover' => $missingCatCover,
            'missing_current_version'  => $missingCurrentVer,
            'empty_issuer'             => $emptyIssuer,
            'needs_review'             => $needsReview,
            'total'                    => $missingCatCover + $missingCurrentVer + $emptyIssuer,
        ];

        return [$stats, $integrity];
    }

    // =========================================================================
    // 1. DAFTAR REGULASI & REKONSILIASI
    // =========================================================================

    public function index()
    {
        $this->assertAdminOnly();
        $missingCatCover = (int) $this->db->table('regulation_categories')->where('is_active', 1)->where('icon_file_id', null)->countAllResults();
        if ($missingCatCover > 0) {
            RegulationService::ensureCategoryCovers((int) session()->get('user_id'));
        }

        $stageFilter    = (int) ($this->request->getGet('stage_id') ?? 0);
        $catFilter      = (int) ($this->request->getGet('category_id') ?? 0);
        $docTypeFilter  = trim((string) ($this->request->getGet('document_type') ?? ''));
        $ownerFilter    = trim((string) ($this->request->getGet('owner_unit') ?? ''));
        $verifFilter    = trim((string) ($this->request->getGet('verification_status') ?? ''));
        $statusFilter   = trim((string) ($this->request->getGet('legal_status') ?? ''));
        $workflowFilter = trim((string) ($this->request->getGet('workflow_status') ?? ''));
        $visFilter      = trim((string) ($this->request->getGet('visibility') ?? ''));

        $rows = $this->regulations->listForAdmin($catFilter > 0 ? $catFilter : null);
        if ($stageFilter > 0) {
            $attachedIds = array_column(
                $this->db->table('regulation_procurement_stages')
                    ->select('regulation_id')
                    ->where('procurement_stage_id', $stageFilter)
                    ->get()->getResultArray(),
                'regulation_id'
            );
            $attachedMap = array_flip(array_map('intval', $attachedIds));
            $rows = array_values(array_filter($rows, static fn ($r) => isset($attachedMap[(int) $r['id']])));
        }
        if ($docTypeFilter !== '') {
            $rows = array_values(array_filter($rows, static fn ($r) => ($r['document_type'] ?? '') === $docTypeFilter));
        }
        if ($ownerFilter !== '') {
            $rows = array_values(array_filter($rows, static fn ($r) => ($r['owner_unit'] ?? '') === $ownerFilter));
        }
        if ($verifFilter !== '') {
            $rows = array_values(array_filter($rows, static fn ($r) => ($r['verification_status'] ?? 'unverified') === $verifFilter));
        }
        if ($statusFilter !== '') {
            $rows = array_values(array_filter($rows, static fn ($r) => ($r['legal_status'] ?? '') === $statusFilter));
        }
        if ($workflowFilter !== '') {
            $rows = array_values(array_filter($rows, static fn ($r) => ($r['workflow_status'] ?? '') === $workflowFilter));
        }
        if ($visFilter !== '') {
            $rows = array_values(array_filter($rows, static fn ($r) => ($r['visibility'] ?? '') === $visFilter));
        }

        // Lampirkan ringkasan tahapan & hitungan unduhan per regulasi tanpa N+1 query
        $stageMap = [];
        $stageRows = $this->db->table('regulation_procurement_stages rps')
            ->select('rps.regulation_id, ps.name')
            ->join('procurement_stages ps', 'ps.id = rps.procurement_stage_id', 'inner')
            ->orderBy('ps.sort_order', 'ASC')
            ->get()->getResultArray();
        foreach ($stageRows as $sr) {
            $stageMap[(int) $sr['regulation_id']][] = $sr['name'];
        }

        $dlMap = [];
        $dlRows = $this->db->table('regulation_downloads')
            ->select('regulation_id, COUNT(id) AS cnt')
            ->groupBy('regulation_id')
            ->get()->getResultArray();
        foreach ($dlRows as $dr) {
            $dlMap[(int) $dr['regulation_id']] = (int) $dr['cnt'];
        }

        foreach ($rows as &$row) {
            $rid = (int) $row['id'];
            $row['stage_names']    = $stageMap[$rid] ?? [];
            $row['download_count'] = $dlMap[$rid] ?? 0;
        }
        unset($row);

        [$stats, $integrity] = $this->computeStatsAndIntegrity();
        $queues = (new \App\Services\Regulation\RegulationReportService())->getMonitoringQueues();

        return view('main/workspace/pages/admin/regulations/index', array_merge(
            $this->baseViewData('Kelola Regulasi PBJ', [['label' => 'Regulasi PBJ', 'url' => '']]),
            [
                'items'            => $rows,
                'stats'            => $stats,
                'integrity'        => $integrity,
                'categories'       => $this->categories->listAll(),
                'stages'           => $this->stages->orderBy('sort_order', 'ASC')->findAll(),
                'documentTypes'    => RegulationService::DOCUMENT_TYPES,
                'ownerUnits'       => RegulationService::OWNER_UNITS,
                'verifLabels'      => RegulationService::VERIFICATION_STATUSES,
                'filterStage'      => $stageFilter,
                'filterCat'        => $catFilter,
                'filterDocType'    => $docTypeFilter,
                'filterOwner'      => $ownerFilter,
                'filterVerif'      => $verifFilter,
                'filterStatus'     => $statusFilter,
                'filterWorkflow'   => $workflowFilter,
                'filterVis'        => $visFilter,
                'legalLabels'      => self::LEGAL_STATUSES,
                'workflowLabels'   => self::WORKFLOW_LABELS,
                'monitoringCounts' => $queues['counts'] ?? [],
                'taxonomyPending'  => RegulationService::needsTaxonomyNormalization(),
            ]
        ));
    }

    public function reconcileIntegrity()
    {
        $actorId         = $this->assertAdminOnly();
        $cleanPrevious   = $this->request->getPost('force_covers') === null ? true : (bool) $this->request->getPost('force_covers');
        $generatedCovers = RegulationService::ensureCategoryCovers($actorId, $cleanPrevious, $cleanPrevious);
        RegulationService::invalidatePublicCache();

        // Sinkronkan current_version_id jika kosong tetapi sudah ada file versi
        $regsWithoutVer = $this->db->table('regulations')
            ->select('id')
            ->where('deleted_at', null)
            ->where('current_version_id', null)
            ->get()->getResultArray();

        $fixedVersions = 0;
        foreach ($regsWithoutVer as $r) {
            $latest = $this->db->table('regulation_versions')
                ->where('regulation_id', (int) $r['id'])
                ->orderBy('version_number', 'DESC')
                ->get()->getRowArray();
            if ($latest) {
                $this->versions->setCurrent((int) $r['id'], (int) $latest['id']);
                $fixedVersions++;
            }
        }

        $fixedIssuers = 0;
        $emptyIssuers = $this->db->table('regulations')
            ->select('id')
            ->where('deleted_at', null)
            ->groupStart()->where('issuer_name', '')->orWhere('issuer_name', null)->groupEnd()
            ->get()->getResultArray();
        foreach ($emptyIssuers as $ei) {
            $this->db->table('regulations')->where('id', (int) $ei['id'])->update(['issuer_name' => 'Instansi Pemerintah']);
            $fixedIssuers++;
        }

        $this->audit->log($actorId, 'regulation.reconcile_integrity', 'regulations', 'system', 0, [
            'generated_covers' => $generatedCovers,
            'fixed_versions'   => $fixedVersions,
            'fixed_issuers'    => $fixedIssuers,
        ]);

        return redirect()->back()->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Rekonsiliasi Regulasi Selesai',
            'badge'   => ($generatedCovers + $fixedVersions + $fixedIssuers) . ' Disinkronkan',
            'message' => "Cover kategori dibuat/disinkronkan: {$generatedCovers} | Versi aktif dipulihkan: {$fixedVersions} | Penerbit dirapikan: {$fixedIssuers}.",
        ]);
    }

    /**
     * Tombol Generate Cover & Selaraskan Kategori PBJ:
     * Membersihkan cover lama/yatim, menyelaraskan 9 kategori (01–09) & 12 siklus PBJ,
     * membackfill metadata dokumen, serta membuat ulang cover tematik crisp 1:1 per kategori.
     */
    public function normalizeTaxonomy()
    {
        $actorId = $this->assertAdminOnly();
        $summary = RegulationService::normalizeAndAlignTaxonomy($actorId, true, true);

        // Sekaligus pulihkan versi aktif & penerbit bila ada yang kosong
        $fixedVersions = 0;
        $regsWithoutVer = $this->db->table('regulations')
            ->select('id')
            ->where('deleted_at', null)
            ->where('current_version_id', null)
            ->get()->getResultArray();
        foreach ($regsWithoutVer as $r) {
            $latest = $this->db->table('regulation_versions')
                ->where('regulation_id', (int) $r['id'])
                ->orderBy('version_number', 'DESC')
                ->get()->getRowArray();
            if ($latest) {
                $this->versions->setCurrent((int) $r['id'], (int) $latest['id']);
                $fixedVersions++;
            }
        }

        $fixedIssuers = 0;
        $emptyIssuers = $this->db->table('regulations')
            ->select('id')
            ->where('deleted_at', null)
            ->groupStart()->where('issuer_name', '')->orWhere('issuer_name', null)->groupEnd()
            ->get()->getResultArray();
        foreach ($emptyIssuers as $ei) {
            $this->db->table('regulations')->where('id', (int) $ei['id'])->update(['issuer_name' => 'Instansi Pemerintah']);
            $fixedIssuers++;
        }

        RegulationService::invalidatePublicCache();

        $this->audit->log($actorId, 'regulation.normalize_taxonomy', 'regulations', 'system', 0, array_merge($summary, [
            'fixed_versions' => $fixedVersions,
            'fixed_issuers'  => $fixedIssuers,
        ]));

        return redirect()->back()->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Generate & Penyelarasan Kategori Selesai',
            'badge'   => $summary['categories_aligned'] . ' Kategori · ' . $summary['covers_generated'] . ' Cover',
            'message' => "Cover lama dibersihkan & dibuat ulang: {$summary['covers_generated']} | 9 Kategori (01–09) & {$summary['stages_aligned']} Siklus PBJ diselaraskan | Regulasi diperbarui: {$summary['regulations_updated']} | Versi dipulihkan: {$fixedVersions}.",
        ]);
    }

    // =========================================================================
    // 2. FORM TAMBAH & UBAH REGULASI (COVER DIAMBIL OTOMATIS DARI KATEGORI)
    // =========================================================================

    public function create()
    {
        $this->assertAdminOnly();
        $copyId = (int) ($this->request->getGet('copy_from') ?? 0);
        if ($copyId > 0) {
            $src = $this->regulations->withDetail($copyId);
            if ($src) {
                $compRows = $this->db->table('regulation_competencies')
                    ->where('regulation_id', $copyId)
                    ->get()->getResultArray();
                $prefillStages = array_map('intval', array_column($src['stages'] ?? [], 'procurement_stage_id'));
                $prefillComps  = array_map('intval', array_column($compRows, 'competency_id'));
                unset($src['id'], $src['slug'], $src['document_code'], $src['current_version_id'], $src['current_file_id'], $src['consolidated_file_id']);
                $src['document_number']     = '';
                $src['title']               = mb_strimwidth((string) ($src['title'] ?? ''), 0, 240, '') . ' (Salinan)';
                $src['workflow_status']     = 'draft';
                $src['verification_status'] = 'unverified';
                $src['verification_notes']  = null;
                $src['source_http_status']  = null;
                $src['consolidated_note']   = null;
                $src['verified_by']         = null;
                $src['verified_at']         = null;
                return $this->renderForm($src, $prefillStages, $prefillComps);
            }
        }
        return $this->renderForm(null);
    }

    public function edit(int $id)
    {
        $this->assertAdminOnly();
        $row = $this->regulations->withDetail($id);
        if (! $row) {
            return redirect()->to(route_to('workspace.admin.regulations'))->with('error', 'Dokumen regulasi tidak ditemukan.');
        }
        return $this->renderForm($row);
    }

    private function renderForm(?array $item, array $prefillStages = [], array $prefillComps = [])
    {
        $this->assertAdminOnly();
        $missingCatCover = (int) $this->db->table('regulation_categories')->where('is_active', 1)->where('icon_file_id', null)->countAllResults();
        if ($missingCatCover > 0) {
            RegulationService::ensureCategoryCovers((int) session()->get('user_id'));
        }

        $isEdit = ! empty($item['id']);
        $cats   = $this->categories->listActiveWithCount();

        // Jika saat edit kategori regulasi saat ini nonaktif, tetap tampilkan agar tidak hilang
        if (! empty($item['category_id'])) {
            $catIds = array_column($cats, 'id');
            if (! in_array((int) $item['category_id'], array_map('intval', $catIds), true)) {
                $curCat = $this->categories->find((int) $item['category_id']);
                if ($curCat) {
                    $cats[] = $curCat;
                }
            }
        }

        $activeStages   = $this->stages->listActive();
        $attachedStages = $prefillStages;
        $attachedComps  = $prefillComps;
        if ($isEdit) {
            $attachedStages = array_map('intval', array_column($item['stages'] ?? [], 'procurement_stage_id'));
            $compRows = $this->db->table('regulation_competencies')
                ->where('regulation_id', (int) $item['id'])
                ->get()->getResultArray();
            $attachedComps = array_map('intval', array_column($compRows, 'competency_id'));
        }

        $activeComps = $this->competencies->listActive();
        $title       = $isEdit ? 'Ubah Regulasi: ' . $item['title'] : 'Tambah Regulasi PBJ';

        return view('main/workspace/pages/admin/regulations/form', array_merge(
            $this->baseViewData($title, [
                ['label' => 'Regulasi PBJ', 'url' => route_to('workspace.admin.regulations')],
                ['label' => $isEdit ? 'Ubah Regulasi' : 'Tambah Baru', 'url' => ''],
            ]),
            [
                'item'                 => $item,
                'categories'           => $cats,
                'stages'               => $activeStages,
                'competencies'         => $activeComps,
                'attachedStages'       => $attachedStages,
                'attachedComps'        => $attachedComps,
                'documentTypes'        => RegulationService::DOCUMENT_TYPES,
                'documentNatures'      => RegulationService::DOCUMENT_NATURES,
                'ownerUnits'           => RegulationService::OWNER_UNITS,
                'applicationScopes'    => RegulationService::APPLICATION_SCOPES,
                'legalStatuses'        => self::LEGAL_STATUSES,
                'adminStatuses'        => RegulationService::ADMIN_DOC_STATUSES,
                'verificationStatuses' => RegulationService::VERIFICATION_STATUSES,
                'workflowLabels'       => self::WORKFLOW_LABELS,
            ]
        ));
    }

    public function save()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;
        $existing = $isEdit ? $this->regulations->find($id) : null;
        if ($isEdit && ! $existing) {
            return redirect()->to(route_to('workspace.admin.regulations'))->with('error', 'Data regulasi tidak ditemukan.');
        }

        $legalList = implode(',', array_keys(RegulationService::LEGAL_STATUSES));
        $rules     = [
            'title'               => 'required|min_length[3]|max_length[255]',
            'slug'                => 'permit_empty|max_length[160]',
            'document_code'       => 'permit_empty|max_length[32]',
            'document_number'     => 'required|max_length[255]',
            'document_year'       => 'required|integer|greater_than_equal_to[1945]|less_than_equal_to[2100]',
            'category_id'         => 'required|is_natural_no_zero',
            'subcategory'         => 'permit_empty|max_length[150]',
            'issuer_name'         => 'required|max_length[255]',
            'keywords'            => 'permit_empty|max_length[500]',
            'consolidated_note'   => 'permit_empty|max_length[255]',
            'official_source_url' => 'permit_empty|max_length[2048]',
            'official_date'       => 'permit_empty|valid_date[Y-m-d]',
            'promulgation_date'   => 'permit_empty|valid_date[Y-m-d]',
            'effective_date'      => 'permit_empty|valid_date[Y-m-d]',
            'expired_at'          => 'permit_empty|valid_date[Y-m-d]',
            'legal_status'        => "required|in_list[{$legalList}]",
            'visibility'          => 'required|in_list[public,internal,restricted]',
        ];

        if (! $this->validate($rules)) {
            $errText = implode(' ', array_slice(array_values($this->validator->getErrors()), 0, 3));
            return redirect()->back()->withInput()->with('error', $errText ?: 'Mohon lengkapi seluruh kolom wajib regulasi dengan format yang benar.');
        }

        $categoryId = (int) $this->request->getPost('category_id');
        if (! $this->categories->find($categoryId)) {
            return redirect()->back()->withInput()->with('error', 'Kategori regulasi yang dipilih tidak ditemukan.');
        }

        $docNum  = trim((string) $this->request->getPost('document_number'));
        $docYear = (int) $this->request->getPost('document_year');
        $issuer  = trim((string) $this->request->getPost('issuer_name'));

        // Cek constraint unik (document_number, document_year, issuer_name) termasuk baris ter-soft-delete
        $dupQ = $this->db->table('regulations')
            ->select('id, deleted_at')
            ->where('document_number', $docNum)
            ->where('document_year', $docYear)
            ->where('issuer_name', $issuer);
        if ($isEdit) {
            $dupQ->where('id !=', $id);
        }
        $dupRow = $dupQ->get()->getRowArray();
        if ($dupRow) {
            $extra = ! empty($dupRow['deleted_at']) ? ' (berada pada arsip penghapusan ID #' . (int) $dupRow['id'] . ')' : '';
            return redirect()->back()->withInput()->with('error', "Regulasi dengan nomor \"{$docNum}\" tahun {$docYear} oleh \"{$issuer}\" sudah terdaftar{$extra}.");
        }

        // Validasi berkas dokumen utama & salinan kerja konsolidasi sebelum menulis ke DB
        $docFile = $this->request->getFile('file');
        $hasDoc  = $docFile && $docFile->getError() !== UPLOAD_ERR_NO_FILE;
        if ($hasDoc) {
            $errMsg = $this->validateUploadedDocument($docFile);
            if ($errMsg !== null) {
                return redirect()->back()->withInput()->with('error', $errMsg);
            }
        }

        $consFile = $this->request->getFile('consolidated_file');
        $hasCons  = $consFile && $consFile->getError() !== UPLOAD_ERR_NO_FILE;
        if ($hasCons) {
            $consErr = $this->validateUploadedDocument($consFile);
            if ($consErr !== null) {
                return redirect()->back()->withInput()->with('error', 'Salinan konsolidasi: ' . $consErr);
            }
        }

        $isFeatured = $this->request->getPost('is_featured') ? 1 : 0;
        $priority   = trim((string) $this->request->getPost('priority_order'));
        $orderVal   = $isFeatured ? ($priority !== '' ? max(1, (int) $priority) : (! empty($existing['carousel_order']) ? (int) $existing['carousel_order'] : 1)) : null;

        $workflowStatus = trim((string) $this->request->getPost('workflow_status'));
        if (! in_array($workflowStatus, RegulationService::ALLOWED_WORKFLOW_STATUSES, true)) {
            $workflowStatus = $isEdit ? (string) ($existing['workflow_status'] ?? 'draft') : 'published';
        }

        $legalStatus = trim((string) $this->request->getPost('legal_status'));
        if ($this->request->getPost('move_to_archive') && in_array($legalStatus, ['revoked', 'replaced', 'historical'], true)) {
            $archiveCat = $this->categories->where('is_archive_bucket', 1)->first()
                ?: $this->categories->where('code', '09')->first();
            if (! empty($archiveCat['id'])) {
                $categoryId = (int) $archiveCat['id'];
            }
        }

        $docType = trim((string) $this->request->getPost('document_type'));
        if (! array_key_exists($docType, RegulationService::DOCUMENT_TYPES)) {
            $docType = $isEdit ? (string) ($existing['document_type'] ?: 'peraturan') : 'peraturan';
        }
        $docNature = trim((string) $this->request->getPost('document_nature'));
        if (! array_key_exists($docNature, RegulationService::DOCUMENT_NATURES)) {
            $docNature = $isEdit
                ? (string) ($existing['document_nature'] ?: RegulationService::inferNatureFromType($docType))
                : RegulationService::inferNatureFromType($docType);
        }
        $appScope = trim((string) $this->request->getPost('application_scope'));
        if (! array_key_exists($appScope, RegulationService::APPLICATION_SCOPES)) {
            $appScope = $isEdit ? (string) ($existing['application_scope'] ?: 'pemprov_lampung') : 'pemprov_lampung';
        }

        $verifStatus = trim((string) $this->request->getPost('verification_status'));
        if (! array_key_exists($verifStatus, RegulationService::VERIFICATION_STATUSES)) {
            $verifStatus = $isEdit ? (string) ($existing['verification_status'] ?? 'unverified') : 'unverified';
        }

        $sourceUrl = trim((string) $this->request->getPost('official_source_url'));
        if ($sourceUrl !== '' && ! RegulationService::isSafeExternalUrl($sourceUrl)) {
            return redirect()->back()->withInput()->with('error', 'Tautan Sumber Resmi harus berupa URL http:// atau https:// yang valid.');
        }

        $now        = date('Y-m-d H:i:s');
        $visibility = (string) $this->request->getPost('visibility');
        $rawSlug    = trim((string) $this->request->getPost('slug'));
        $isArchived = $workflowStatus === 'archived';
        $data = [
            'category_id'         => $categoryId,
            'document_code'       => ($dc = trim((string) $this->request->getPost('document_code'))) !== '' ? mb_substr(strtoupper($dc), 0, 32) : ($existing['document_code'] ?? null),
            'title'               => trim((string) $this->request->getPost('title')),
            'document_number'     => $docNum,
            'document_year'       => $docYear,
            'document_type'       => $docType,
            'document_nature'     => $docNature,
            'subcategory'         => ($sc = trim((string) $this->request->getPost('subcategory'))) !== '' ? $sc : null,
            'issuer_name'         => $issuer,
            'owner_unit'          => ($ou = trim((string) $this->request->getPost('owner_unit'))) !== '' ? $ou : null,
            'application_scope'   => $appScope,
            'official_date'       => ($d = trim((string) $this->request->getPost('official_date'))) !== '' ? $d . ' 00:00:00' : null,
            'promulgation_date'   => ($pd = trim((string) $this->request->getPost('promulgation_date'))) !== '' ? $pd . ' 00:00:00' : null,
            'effective_date'      => ($ed = trim((string) $this->request->getPost('effective_date'))) !== '' ? $ed . ' 00:00:00' : null,
            'expired_at'          => ($ex = trim((string) $this->request->getPost('expired_at'))) !== '' ? $ex . ' 00:00:00' : null,
            'summary'             => trim((string) $this->request->getPost('summary')),
            'key_provisions'      => ($kp = trim((string) $this->request->getPost('key_provisions'))) !== '' ? $kp : null,
            'keywords'            => trim((string) $this->request->getPost('keywords')),
            'official_source_url' => $sourceUrl,
            'verification_status' => $verifStatus,
            'verification_notes'  => ($vn = trim((string) $this->request->getPost('verification_notes'))) !== '' ? $vn : null,
            'consolidated_note'   => ($cn = trim((string) $this->request->getPost('consolidated_note'))) !== '' ? $cn : null,
            'legal_status'        => $legalStatus,
            'visibility'          => $visibility,
            'is_featured'         => $isArchived ? 0 : $isFeatured,
            'carousel_enabled'    => 0,
            'carousel_order'      => $isArchived ? null : $orderVal,
            'cover_file_id'       => null,
            'cover_image_path'    => null,
        ];
        if ($isArchived) {
            $data['archived_at'] = ($existing['archived_at'] ?? null) ?: $now;
        }
        if ($rawSlug !== '') {
            $cleanSlug = $this->service->makeUniqueSlug($rawSlug, $isEdit ? $id : null);
            if (! $isEdit || $cleanSlug !== (string) ($existing['slug'] ?? '')) {
                $data['slug'] = $cleanSlug;
            }
        }

        $removeCons = (bool) $this->request->getPost('remove_consolidated') && ! $hasCons;
        if ($isEdit && $removeCons && ! empty($existing['consolidated_file_id'])) {
            $data['consolidated_file_id'] = null;
        }

        if ($verifStatus === 'verified' && (($existing['verification_status'] ?? '') !== 'verified' || empty($existing['verified_at']))) {
            $data['verified_by'] = $actorId;
            $data['verified_at'] = $now;
        } elseif ($verifStatus === 'unverified') {
            $data['verified_by'] = null;
            $data['verified_at'] = null;
        }

        $assetVis = ($workflowStatus === 'published') ? $visibility : ($visibility === 'restricted' ? 'restricted' : 'internal');
        $this->db->transBegin();
        $uploadedIds = [];

        try {
            if ($isEdit) {
                $prevWf = (string) ($existing['workflow_status'] ?? 'draft');
                if ($workflowStatus === 'published' && $prevWf !== 'published') {
                    $data['workflow_status'] = 'published';
                    $data['published_by']    = $actorId;
                    $data['published_at']    = $existing['published_at'] ?: $now;
                } elseif ($workflowStatus !== $prevWf) {
                    $data['workflow_status'] = $workflowStatus;
                }
                $this->service->update($id, $data, $actorId);
                if ($workflowStatus !== $prevWf) {
                    $this->service->recordWorkflowTransition(
                        $id,
                        $prevWf,
                        $workflowStatus,
                        'regulation.form_status_change',
                        $actorId,
                        'Diubah melalui formulir editor regulasi'
                    );
                }
                $regId = $id;
                if ($removeCons && ! empty($existing['consolidated_file_id'])) {
                    $this->softDeleteFileAsset((int) $existing['consolidated_file_id']);
                }
            } else {
                $data['workflow_status'] = $workflowStatus;
                if ($workflowStatus === 'published') {
                    $data['published_by'] = $actorId;
                    $data['published_at'] = $now;
                }
                $regId = $this->service->create($data, $actorId);
            }

            if ($regId < 1) {
                throw new \RuntimeException('Gagal menyimpan entri regulasi ke basis data.');
            }

            if ($hasCons) {
                $upCons = (new FileStorageService())->storeUpload($consFile, 'regulations/consolidated', $regId, $actorId, $assetVis);
                if (empty($upCons['id'])) {
                    throw new \RuntimeException('Gagal mengunggah berkas salinan kerja konsolidasi.');
                }
                $uploadedIds[] = (int) $upCons['id'];
                $oldConsId     = (int) ($existing['consolidated_file_id'] ?? 0);
                $this->regulations->update($regId, ['consolidated_file_id' => (int) $upCons['id']]);
                if ($oldConsId > 0 && $oldConsId !== (int) $upCons['id']) {
                    $this->softDeleteFileAsset($oldConsId);
                }
            }

            // Sinkronisasi Tahapan PBJ & Kompetensi
            $stageIds = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('stages')))));
            $this->db->table('regulation_procurement_stages')->where('regulation_id', $regId)->delete();
            foreach ($stageIds as $sid) {
                $this->db->table('regulation_procurement_stages')->insert([
                    'regulation_id'        => $regId,
                    'procurement_stage_id' => $sid,
                    'created_at'           => $now,
                ]);
            }

            $compIds = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('competencies')))));
            $this->db->table('regulation_competencies')->where('regulation_id', $regId)->delete();
            foreach ($compIds as $cid) {
                $this->db->table('regulation_competencies')->insert([
                    'regulation_id' => $regId,
                    'competency_id' => $cid,
                    'created_at'    => $now,
                ]);
            }

            if ($hasDoc) {
                $up = (new FileStorageService())->storeUpload($docFile, 'regulations', $regId, $actorId, $assetVis);
                if (empty($up['id'])) {
                    throw new \RuntimeException('Gagal menyimpan berkas dokumen utama.');
                }
                $uploadedIds[] = (int) $up['id'];
                $changelog     = trim((string) $this->request->getPost('changelog')) ?: ($isEdit ? 'Pembaruan naskah dokumen' : 'Naskah regulasi awal');
                $verId         = $this->service->addVersion($regId, (int) $up['id'], $changelog, $actorId);
                if ($verId < 1) {
                    throw new \RuntimeException('Gagal mencatat versi dokumen regulasi.');
                }
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            foreach ($uploadedIds as $aid) {
                $this->softDeleteFileAsset($aid);
            }
            return redirect()->back()->withInput()->with('error', $e->getMessage() ?: 'Terjadi kesalahan saat menyimpan regulasi.');
        }

        $this->service->syncAssetVisibility($regId, $assetVis);

        return redirect()->to(route_to('workspace.admin.regulations.detail', $regId))->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => $isEdit ? 'Regulasi Diperbarui' : 'Regulasi Ditambahkan',
            'badge'   => $docNum,
            'message' => 'Data regulasi, tahapan siklus PBJ, dan cover kategori telah disinkronkan.',
        ]);
    }

    private function validateUploadedDocument($file): ?string
    {
        if (! $file->isValid()) {
            $code = $file->getError();
            return $code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE
                ? 'Ukuran dokumen melebihi batas upload server (maks 20 MB).'
                : 'Berkas dokumen gagal diunggah (' . $file->getErrorString() . ').';
        }
        $ext = strtolower((string) $file->getClientExtension());
        if (! in_array($ext, ['pdf', 'doc', 'docx'], true)) {
            return 'Format naskah wajib PDF, DOC, atau DOCX.';
        }
        if ((int) $file->getSize() > self::MAX_DOC_BYTES) {
            return 'Ukuran dokumen maksimal 20 MB.';
        }
        return null;
    }

    // =========================================================================
    // 3. STUDIO DETAIL, WORKFLOW, VERSI, & KOMPETENSI
    // =========================================================================

    public function detail(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->regulations->withDetail($id);
        if (! $row) {
            return redirect()->to(route_to('workspace.admin.regulations'))->with('error', 'Regulasi tidak ditemukan.');
        }

        $activeTab = trim((string) ($this->request->getGet('tab') ?: 'ringkasan'));
        if (! in_array($activeTab, ['ringkasan', 'versi', 'relasi', 'kompetensi', 'interaktif', 'log'], true)) {
            $activeTab = 'ringkasan';
        }

        $attachedComps = $this->db->table('regulation_competencies rc')
            ->select('c.id, c.key, c.name, c.description')
            ->join('competencies c', 'c.id = rc.competency_id', 'inner')
            ->where('rc.regulation_id', $id)
            ->orderBy('c.name', 'ASC')
            ->get()->getResultArray();
        $attachedCompIds = array_map(static fn ($c) => (int) $c['id'], $attachedComps);

        $availableComps = array_values(array_filter(
            $this->competencies->listActive(),
            static fn ($c) => ! in_array((int) $c['id'], $attachedCompIds, true)
        ));

        $regRelations = $this->relations->listForAdmin($id);
        $downloads    = $this->db->table('regulation_downloads rd')
            ->select('rd.*, rv.version_number, u.name AS user_name, u.username AS user_username, u.email AS user_email')
            ->join('regulation_versions rv', 'rv.id = rd.version_id', 'left')
            ->join('users u', 'u.id = rd.user_id', 'left')
            ->where('rd.regulation_id', $id)
            ->orderBy('rd.created_at', 'DESC')
            ->limit(100)
            ->get()->getResultArray();

        $transitions = $this->db->table('workflow_transitions wt')
            ->select('wt.*, u.name AS actor_name, u.username AS actor_username')
            ->join('users u', 'u.id = wt.actor_id', 'left')
            ->where('wt.resource_type', 'regulation')
            ->where('wt.resource_id', $id)
            ->orderBy('wt.created_at', 'DESC')
            ->limit(50)
            ->get()->getResultArray();

        $allOtherRegs = [];
        if ($activeTab === 'relasi') {
            $allOtherRegs = array_values(array_filter(
                $this->regulations->listAll(),
                static fn ($r) => (int) $r['id'] !== $id
            ));
        }

        $consolidatedFile = null;
        if (! empty($row['consolidated_file_id'])) {
            $consolidatedFile = $this->db->table('file_assets')
                ->where('id', (int) $row['consolidated_file_id'])
                ->where('deleted_at', null)
                ->get()->getRowArray();
        }

        $totalDownloads = (int) $this->db->table('regulation_downloads')
            ->where('regulation_id', $id)
            ->countAllResults();

        $isBookmarked = false;
        if ($actorId > 0) {
            try {
                $isBookmarked = (new \App\Models\Knowledge\BookmarkModel())->exists($actorId, 'regulation', $id);
            } catch (\Throwable) {
                $isBookmarked = false;
            }
        }

        return view('main/workspace/pages/admin/regulations/detail', array_merge(
            $this->baseViewData('Detail Regulasi', [
                ['label' => 'Regulasi PBJ', 'url' => route_to('workspace.admin.regulations')],
                ['label' => (string) ($row['document_number'] ?: 'Detail'), 'url' => ''],
            ]),
            [
                'item'                => $row,
                'activeTab'           => $activeTab,
                'attachedComps'       => $attachedComps,
                'availableComps'      => $availableComps,
                'regRelations'        => $regRelations,
                'otherRegs'           => $allOtherRegs,
                'downloads'           => $downloads,
                'totalDownloads'      => $totalDownloads,
                'transitions'         => $transitions,
                'consolidatedFile'    => $consolidatedFile,
                'relationTypes'       => self::RELATION_TYPES,
                'legalLabels'         => self::LEGAL_STATUSES,
                'verifLabels'         => RegulationService::VERIFICATION_STATUSES,
                'documentTypes'       => RegulationService::DOCUMENT_TYPES,
                'documentNatures'     => RegulationService::DOCUMENT_NATURES,
                'ownerUnits'          => RegulationService::OWNER_UNITS,
                'applicationScopes'   => RegulationService::APPLICATION_SCOPES,
                'workflowLabels'      => self::WORKFLOW_LABELS,
                'readerOverview'      => (new \App\Services\Regulation\RegulationReaderService())->adminOverview($id, $activeTab === 'interaktif'),
                'readerTypes'         => \App\Services\Regulation\RegulationReaderService::ANNOTATION_TYPES,
                'readerColors'        => \App\Services\Regulation\RegulationReaderService::COLOR_TAGS,
                'isBookmarked'        => $isBookmarked,
                'autoOpenInteractive' => trim((string) $this->request->getGet('mode')) === 'interaktif',
            ]
        ));
    }

    public function workflow(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $action  = trim((string) $this->request->getPost('action'));
        $notes   = trim((string) $this->request->getPost('notes'));

        try {
            $ok = match ($action) {
                'submit'   => $this->service->submitReview($id, $actorId, $notes ?: null),
                'approve'  => $this->service->approve($id, $actorId, $notes ?: null),
                'publish'  => $this->service->publish($id, $actorId),
                'revision' => $this->service->requestRevision($id, $notes ?: 'Mohon periksa ulang kelengkapan metadata regulasi.', $actorId),
                'reject'   => $this->service->reject($id, $notes ?: 'Tidak memenuhi kriteria publikasi.', $actorId),
                'archive'  => $this->service->archive($id, $actorId, $notes ?: null),
                'restore'  => $this->service->restore($id, $actorId, $notes ?: null),
                default    => false,
            };
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        if (! $ok) {
            return redirect()->back()->with('error', 'Transisi status regulasi tidak valid untuk kondisi saat ini.');
        }

        if ($updatedRow = $this->regulations->find($id)) {
            $wfNow    = (string) ($updatedRow['workflow_status'] ?? 'draft');
            $visNow   = (string) ($updatedRow['visibility'] ?? 'internal');
            $assetVis = ($wfNow === 'published') ? $visNow : ($visNow === 'restricted' ? 'restricted' : 'internal');
            $this->service->syncAssetVisibility($id, $assetVis);
        }

        return redirect()->back()->with('success', 'Status workflow regulasi berhasil diperbarui.');
    }

    public function toggleFeatured(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->regulations->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Regulasi tidak ditemukan.');
        }

        $next = ! empty($row['is_featured']) ? 0 : 1;
        if ($next === 1) {
            $this->db->table('regulations')
                ->where('id !=', $id)
                ->where('is_featured', 1)
                ->where('carousel_order IS NOT NULL', null, false)
                ->set('carousel_order', 'carousel_order + 1', false)
                ->update();
            $this->regulations->update($id, [
                'is_featured'      => 1,
                'carousel_enabled' => 0,
                'carousel_order'   => 1,
            ]);
            $msg = 'Regulasi ditandai sebagai Unggulan (#1 di galeri publik).';
        } else {
            $this->regulations->update($id, [
                'is_featured'      => 0,
                'carousel_enabled' => 0,
                'carousel_order'   => null,
            ]);
            $msg = 'Status Unggulan regulasi dinonaktifkan.';
        }

        RegulationService::invalidatePublicCache();
        $this->audit->log($actorId, 'regulation.toggle_featured', 'regulations', 'regulation', $id, ['is_featured' => $next]);
        return redirect()->back()->with('success', $msg);
    }

    public function delete(int $id)
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->service->delete($id, $actorId)) {
            return redirect()->to(route_to('workspace.admin.regulations'))->with('error', 'Regulasi tidak ditemukan.');
        }
        return redirect()->to(route_to('workspace.admin.regulations'))->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Regulasi Dihapus',
            'badge'   => 'ID #' . $id,
            'message' => 'Dokumen regulasi telah dihapus secara aman (soft delete) dan ditarik dari tampilan publik.',
        ]);
    }

    public function addVersion(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $reg     = $this->regulations->find($id);
        if (! $reg) {
            return redirect()->back()->with('error', 'Regulasi tidak ditemukan.');
        }

        $file = $this->request->getFile('file');
        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return redirect()->back()->with('error', 'Pilih berkas PDF/DOC/DOCX untuk versi baru.');
        }
        if ($err = $this->validateUploadedDocument($file)) {
            return redirect()->back()->with('error', $err);
        }

        $rawVis  = (string) ($reg['visibility'] ?? 'internal');
        $fileVis = (($reg['workflow_status'] ?? 'draft') === 'published') ? $rawVis : ($rawVis === 'restricted' ? 'restricted' : 'internal');
        try {
            $up = (new FileStorageService())->storeUpload($file, 'regulations', $id, $actorId, $fileVis);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage() ?: 'Berkas gagal diproses atau format MIME tidak sesuai.');
        }
        if (empty($up['id'])) {
            return redirect()->back()->with('error', 'Gagal menyimpan berkas versi baru.');
        }

        $changelog = trim((string) $this->request->getPost('changelog')) ?: 'Pembaruan dokumen regulasi';
        $verId     = $this->service->addVersion($id, (int) $up['id'], $changelog, $actorId);
        if ($verId < 1) {
            $this->softDeleteFileAsset((int) $up['id']);
            return redirect()->back()->with('error', 'Gagal mencatat metadata versi baru.');
        }

        return redirect()->to(route_to('workspace.admin.regulations.detail', $id) . '?tab=versi')
            ->with('success', 'Versi baru berhasil diunggah dan dijadikan naskah aktif.');
    }

    public function setCurrentVersion(int $id)
    {
        $actorId   = $this->assertAdminOnly();
        $versionId = (int) $this->request->getPost('version_id');
        if ($versionId < 1 || ! $this->service->setCurrentVersion($id, $versionId, $actorId)) {
            return redirect()->back()->with('error', 'Versi dokumen tidak valid.');
        }
        return redirect()->to(route_to('workspace.admin.regulations.detail', $id) . '?tab=versi')
            ->with('success', 'Versi aktif regulasi berhasil diubah.');
    }

    public function deleteVersion(int $id, int $versionId)
    {
        $actorId = $this->assertAdminOnly();
        $ver     = $this->versions->where('id', $versionId)->where('regulation_id', $id)->first();
        if (! $ver) {
            return redirect()->back()->with('error', 'Versi dokumen tidak ditemukan.');
        }
        if (! empty($ver['is_current'])) {
            return redirect()->back()->with('error', 'Versi yang sedang aktif tidak dapat dihapus. Aktifkan versi lain terlebih dahulu.');
        }
        $this->versions->delete($versionId);
        if (! empty($ver['file_id'])) {
            $this->softDeleteFileAsset((int) $ver['file_id']);
        }
        RegulationService::invalidatePublicCache();
        $this->audit->log($actorId, 'regulation.version.delete', 'regulation_versions', 'regulation_version', $versionId, ['regulation_id' => $id]);
        return redirect()->to(route_to('workspace.admin.regulations.detail', $id) . '?tab=versi')
            ->with('success', 'Riwayat versi dokumen berhasil dihapus.');
    }

    public function attachCompetency(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $compId  = (int) $this->request->getPost('competency_id');
        if ($compId < 1) {
            return redirect()->back()->with('error', 'Pilih kompetensi terlebih dahulu.');
        }

        $exists = $this->db->table('regulation_competencies')
            ->where('regulation_id', $id)
            ->where('competency_id', $compId)
            ->countAllResults() > 0;
        if ($exists) {
            return redirect()->to(route_to('workspace.admin.regulations.detail', $id) . '?tab=kompetensi')
                ->with('info', 'Kompetensi tersebut sudah tertaut ke regulasi ini.');
        }

        $this->db->table('regulation_competencies')->insert([
            'regulation_id' => $id,
            'competency_id' => $compId,
            'created_at'    => date('Y-m-d H:i:s'),
        ]);
        $this->audit->log($actorId, 'regulation.competency.attach', 'regulation_competencies', 'regulation', $id, ['competency_id' => $compId]);

        return redirect()->to(route_to('workspace.admin.regulations.detail', $id) . '?tab=kompetensi')
            ->with('success', 'Kompetensi terkait berhasil ditambahkan.');
    }

    public function detachCompetency(int $id, int $compId)
    {
        $actorId = $this->assertAdminOnly();
        $this->db->table('regulation_competencies')
            ->where('regulation_id', $id)
            ->where('competency_id', $compId)
            ->delete();
        $this->audit->log($actorId, 'regulation.competency.detach', 'regulation_competencies', 'regulation', $id, ['competency_id' => $compId]);

        return redirect()->to(route_to('workspace.admin.regulations.detail', $id) . '?tab=kompetensi')
            ->with('success', 'Tautan kompetensi dilepas dari regulasi.');
    }

    // =========================================================================
    // 4. KATEGORI REGULASI & COVER KATEGORI (icon_file_id)
    // =========================================================================

    public function categories()
    {
        $this->assertAdminOnly();
        $missingCatCover = (int) $this->db->table('regulation_categories')->where('is_active', 1)->where('icon_file_id', null)->countAllResults();
        if ($missingCatCover > 0) {
            RegulationService::ensureCategoryCovers((int) session()->get('user_id'));
        }

        return view('main/workspace/pages/admin/regulations/categories', array_merge(
            $this->baseViewData('Kategori & Cover Regulasi', [
                ['label' => 'Regulasi PBJ', 'url' => route_to('workspace.admin.regulations')],
                ['label' => 'Kategori & Cover', 'url' => ''],
            ]),
            [
                'categories'        => $this->categories->listAll(),
                'coreCategorySlugs' => array_values(self::CORE_CATEGORY_SLUGS),
            ]
        ));
    }

    public function saveCategory()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;
        $existing = $isEdit ? $this->categories->find($id) : null;
        if ($isEdit && ! $existing) {
            return redirect()->back()->with('error', 'Kategori regulasi tidak ditemukan.');
        }

        $isCoreCat = $isEdit && in_array((string) ($existing['slug'] ?? ''), self::CORE_CATEGORY_SLUGS, true);

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '' || mb_strlen($name) > 255) {
            return redirect()->back()->withInput()->with('error', 'Nama kategori wajib diisi (maks 255 karakter).');
        }

        $rawSlug = trim((string) $this->request->getPost('slug'));
        $slug    = $isCoreCat
            ? (string) $existing['slug']
            : url_title($rawSlug !== '' ? $rawSlug : $name, '-', true);
        if ($slug === '') {
            $slug = 'kategori-' . time();
        }
        $base = $slug;
        $idx  = 1;
        while ($this->categories->where('slug', $slug)->where('id !=', $id)->countAllResults() > 0) {
            $slug = $base . '-' . (++$idx);
        }

        $code = $isCoreCat
            ? (string) ($existing['code'] ?? '')
            : (($cc = trim((string) $this->request->getPost('code'))) !== '' ? mb_substr(strtoupper($cc), 0, 8) : ($existing['code'] ?? null));
        if ($code !== null && $code !== '') {
            $dupCode = $this->db->table('regulation_categories')->where('code', $code)->where('id !=', $id)->countAllResults() > 0;
            if ($dupCode) {
                return redirect()->back()->withInput()->with('error', "Kode kategori \"{$code}\" sudah digunakan oleh kategori lain.");
            }
        }

        $iconClass = trim((string) $this->request->getPost('icon_class')) ?: 'solar:document-outline';

        // Validasi cover kategori (disimpan ke icon_file_id, JPG/PNG/WEBP maks 2 MB)
        $coverFile = $this->request->getFile('cover_file');
        $hasCover  = $coverFile && $coverFile->getError() !== UPLOAD_ERR_NO_FILE;
        if ($hasCover) {
            if (! $coverFile->isValid()) {
                return redirect()->back()->withInput()->with('error', 'Berkas cover kategori gagal diunggah.');
            }
            $ext = strtolower((string) $coverFile->getClientExtension());
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return redirect()->back()->withInput()->with('error', 'Cover kategori wajib berformat JPG, PNG, atau WEBP.');
            }
            if ((int) $coverFile->getSize() > self::MAX_COVER_BYTES) {
                return redirect()->back()->withInput()->with('error', 'Ukuran cover kategori maksimal 2 MB.');
            }
        }

        if ($isCoreCat) {
            $isArchiveBucket = ($existing['slug'] ?? '') === 'arsip-regulasi-historis' ? 1 : 0;
        } else {
            $isArchiveBucket = $this->request->getPost('is_archive_bucket') ? 1 : 0;
        }

        $payload = [
            'code'              => $code !== '' ? $code : null,
            'sort_order'        => ($so = trim((string) $this->request->getPost('sort_order'))) !== '' ? max(0, (int) $so) : ($existing['sort_order'] ?? 0),
            'name'              => $name,
            'slug'              => $slug,
            'icon_class'        => $iconClass,
            'description'       => trim((string) $this->request->getPost('description')),
            'is_archive_bucket' => $isArchiveBucket,
            'is_active'         => $isCoreCat ? 1 : ($this->request->getPost('is_active') ? 1 : 0),
        ];

        $oldFileId = (int) ($existing['icon_file_id'] ?? 0);
        if ($this->request->getPost('remove_cover') && ! $hasCover) {
            $payload['icon_file_id'] = null;
        }

        if ($isEdit) {
            $this->categories->update($id, $payload);
            $catId = $id;
        } else {
            $catId = (int) $this->categories->insert($payload, true);
        }

        if ($hasCover && $catId > 0) {
            try {
                $up = (new FileStorageService())->storeUpload($coverFile, 'regulations/categories', $catId, $actorId, 'public');
                if (! empty($up['id'])) {
                    $this->categories->update($catId, ['icon_file_id' => (int) $up['id']]);
                    if ($oldFileId > 0) {
                        $this->softDeleteFileAsset($oldFileId);
                    }
                }
            } catch (\Throwable $e) {
                return redirect()->to(route_to('workspace.admin.regulations.categories'))
                    ->with('warning', 'Kategori tersimpan, namun unggahan cover gagal: ' . $e->getMessage());
            }
        } elseif (! empty($payload) && array_key_exists('icon_file_id', $payload) && $payload['icon_file_id'] === null && $oldFileId > 0) {
            $this->softDeleteFileAsset($oldFileId);
        }

        // Pastikan kategori baru yang tidak diupload cover manual tetap mendapat cover default
        RegulationService::ensureCategoryCovers($actorId);
        RegulationService::invalidatePublicCache();

        $this->audit->log($actorId, $isEdit ? 'regulation.category.update' : 'regulation.category.create', 'regulation_categories', 'regulation_category', $catId, ['slug' => $slug]);
        return redirect()->to(route_to('workspace.admin.regulations.categories'))->with('success', 'Kategori dan cover regulasi berhasil disimpan.');
    }

    public function toggleCategory(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->categories->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Kategori tidak ditemukan.');
        }
        if (in_array((string) ($row['slug'] ?? ''), self::CORE_CATEGORY_SLUGS, true) && ! empty($row['is_active'])) {
            return redirect()->back()->with('error', 'Kategori inti sistem (01–09) harus tetap aktif agar taksonomi publik terjaga.');
        }
        $next = ! empty($row['is_active']) ? 0 : 1;
        $this->categories->update($id, ['is_active' => $next]);
        RegulationService::invalidatePublicCache();
        $this->audit->log($actorId, 'regulation.category.toggle', 'regulation_categories', 'regulation_category', $id, ['is_active' => $next]);
        return redirect()->back()->with('success', 'Status kategori diperbarui.');
    }

    public function deleteCategory(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->categories->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Kategori tidak ditemukan.');
        }
        if (in_array((string) ($row['slug'] ?? ''), self::CORE_CATEGORY_SLUGS, true)) {
            return redirect()->back()->with('error', 'Kategori inti sistem (01–09) tidak dapat dihapus.');
        }
        $usedCount = (int) $this->db->table('regulations')->where('category_id', $id)->where('deleted_at', null)->countAllResults();
        if ($usedCount > 0) {
            return redirect()->back()->with('error', "Kategori masih digunakan oleh {$usedCount} regulasi aktif. Pindahkan kategori regulasi tersebut terlebih dahulu.");
        }
        $softDeletedUsed = (int) $this->db->table('regulations')->where('category_id', $id)->countAllResults();
        if ($softDeletedUsed > 0) {
            $fallbackCat = $this->categories->where('is_archive_bucket', 1)->first() ?: $this->categories->where('id !=', $id)->first();
            if ($fallbackCat) {
                $this->db->table('regulations')->where('category_id', $id)->update(['category_id' => (int) $fallbackCat['id']]);
            }
        }
        if (! empty($row['icon_file_id'])) {
            $this->softDeleteFileAsset((int) $row['icon_file_id']);
        }
        $this->categories->delete($id);
        RegulationService::invalidatePublicCache();
        $this->audit->log($actorId, 'regulation.category.delete', 'regulation_categories', 'regulation_category', $id);
        return redirect()->back()->with('success', 'Kategori regulasi dihapus.');
    }

    // =========================================================================
    // 5. RELASI SILSILAH REGULASI (CRUD LENGKAP + EDIT)
    // =========================================================================

    public function relations()
    {
        $this->assertAdminOnly();
        $regFilter = (int) ($this->request->getGet('regulation_id') ?? 0);

        return view('main/workspace/pages/admin/regulations/relations', array_merge(
            $this->baseViewData('Relasi Silsilah Regulasi', [
                ['label' => 'Regulasi PBJ', 'url' => route_to('workspace.admin.regulations')],
                ['label' => 'Relasi Silsilah', 'url' => ''],
            ]),
            [
                'relations'     => $this->relations->listForAdmin($regFilter > 0 ? $regFilter : null),
                'regOptions'    => $this->regulations->listAll(),
                'relationTypes' => self::RELATION_TYPES,
                'filterRegId'   => $regFilter,
            ]
        ));
    }

    public function saveRelation()
    {
        $actorId  = $this->assertAdminOnly();
        $id       = (int) $this->request->getPost('id');
        $isEdit   = $id > 0;
        $srcId    = (int) $this->request->getPost('source_regulation_id');
        $tgtId    = (int) $this->request->getPost('target_regulation_id');
        $relType  = trim((string) $this->request->getPost('relation_type'));
        $notes    = trim((string) $this->request->getPost('notes'));

        if ($srcId < 1 || $tgtId < 1 || $srcId === $tgtId) {
            return redirect()->back()->with('error', 'Regulasi sumber dan target harus dipilih serta tidak boleh sama.');
        }
        if (! array_key_exists($relType, self::RELATION_TYPES)) {
            return redirect()->back()->with('error', 'Tipe relasi regulasi tidak valid.');
        }

        $srcReg = $this->db->table('regulations')->select('id, document_number, legal_status')->where('id', $srcId)->where('deleted_at', null)->get()->getRowArray();
        $tgtReg = $this->db->table('regulations')->select('id, document_number, legal_status')->where('id', $tgtId)->where('deleted_at', null)->get()->getRowArray();
        if (! $srcReg || ! $tgtReg) {
            return redirect()->back()->with('error', 'Regulasi sumber atau target sudah dihapus / tidak ditemukan.');
        }

        $dupQ = $this->db->table('regulation_relations')
            ->where('source_regulation_id', $srcId)
            ->where('target_regulation_id', $tgtId)
            ->where('relation_type', $relType);
        if ($isEdit) {
            $dupQ->where('id !=', $id);
        }
        if ($dupQ->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kombinasi relasi antar kedua regulasi tersebut sudah tercatat.');
        }

        $inverseType = self::INVERSE_RELATION_MAP[$relType] ?? null;
        if ($inverseType !== null) {
            $invQ = $this->db->table('regulation_relations')
                ->where('source_regulation_id', $tgtId)
                ->where('target_regulation_id', $srcId)
                ->where('relation_type', $inverseType);
            if ($isEdit) {
                $invQ->where('id !=', $id);
            }
            if ($invQ->countAllResults() > 0) {
                return redirect()->back()->with('error', 'Relasi timbal balik yang setara sudah tercatat dari arah sebaliknya (sistem otomatis menampilkannya dua arah).');
            }
        }

        $payload = [
            'source_regulation_id' => $srcId,
            'target_regulation_id' => $tgtId,
            'relation_type'        => $relType,
            'notes'                => $notes !== '' ? $notes : null,
        ];

        $this->db->transBegin();
        try {
            if ($isEdit) {
                if (! $this->relations->find($id)) {
                    $this->db->transRollback();
                    return redirect()->back()->with('error', 'Data relasi tidak ditemukan.');
                }
                $this->relations->update($id, $payload);
                $relId = $id;
                $msg   = 'Relasi silsilah regulasi diperbarui.';
            } else {
                $payload['created_by'] = $actorId;
                $payload['created_at'] = date('Y-m-d H:i:s');
                $relId = (int) $this->relations->insert($payload, true);
                $msg   = 'Relasi silsilah regulasi berhasil ditambahkan.';
            }

            // Opsional: sinkronkan status hukum & arsip dokumen terdampak (mendukung 2 arah relasi)
            if ($this->request->getPost('sync_target_status') && in_array($relType, ['revokes', 'replaces', 'amends', 'revoked_by', 'replaced_by', 'superseded_by', 'amended_by'], true)) {
                $isReverse   = in_array($relType, ['revoked_by', 'replaced_by', 'superseded_by', 'amended_by'], true);
                $affectedId  = $isReverse ? $srcId : $tgtId;
                $nextLegal   = match ($relType) {
                    'revokes', 'revoked_by'                    => 'revoked',
                    'replaces', 'replaced_by', 'superseded_by' => 'replaced',
                    default                                    => 'amended',
                };
                $tgtUpd = ['legal_status' => $nextLegal];
                if (in_array($nextLegal, ['revoked', 'replaced'], true)) {
                    $archCat = $this->categories->where('is_archive_bucket', 1)->first() ?: $this->categories->where('code', '09')->first();
                    if (! empty($archCat['id'])) {
                        $tgtUpd['category_id'] = (int) $archCat['id'];
                    }
                }
                $this->service->update($affectedId, $tgtUpd, $actorId);
                $msg .= $isReverse
                    ? ' Status hukum regulasi sumber turut diselaraskan.'
                    : ' Status hukum regulasi target turut diperbarui.';
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return redirect()->back()->with('error', 'Gagal menyimpan relasi silsilah: ' . $e->getMessage());
        }

        RegulationService::invalidatePublicCache();
        $this->audit->log($actorId, $isEdit ? 'regulation.relation.update' : 'regulation.relation.create', 'regulation_relations', 'regulation_relation', $relId, ['type' => $relType]);

        $redirectTo = trim((string) $this->request->getPost('redirect_to'));
        if ($redirectTo !== '' && str_starts_with($redirectTo, site_url('workspace/admin/regulasi'))) {
            return redirect()->to($redirectTo)->with('success', $msg);
        }
        return redirect()->to(route_to('workspace.admin.regulations.relations'))->with('success', $msg);
    }

    public function deleteRelation(int $id)
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->relations->find($id)) {
            return redirect()->back()->with('error', 'Relasi tidak ditemukan.');
        }
        $this->relations->delete($id);
        RegulationService::invalidatePublicCache();
        $this->audit->log($actorId, 'regulation.relation.delete', 'regulation_relations', 'regulation_relation', $id);
        return redirect()->back()->with('success', 'Relasi silsilah regulasi dihapus.');
    }

    // =========================================================================
    // 6. TAHAPAN SIKLUS PBJ (BUG-FIX is_active & editable key)
    // =========================================================================

    public function stages()
    {
        $this->assertAdminOnly();

        $stageRows = $this->stages->orderBy('sort_order', 'ASC')->orderBy('id', 'ASC')->findAll();
        $counts    = [];
        $cRows     = $this->db->table('regulation_procurement_stages rps')
            ->select('rps.procurement_stage_id, COUNT(DISTINCT rps.regulation_id) AS cnt')
            ->join('regulations r', 'r.id = rps.regulation_id AND r.deleted_at IS NULL', 'inner')
            ->groupBy('rps.procurement_stage_id')
            ->get()->getResultArray();
        foreach ($cRows as $cr) {
            $counts[(int) $cr['procurement_stage_id']] = (int) $cr['cnt'];
        }
        foreach ($stageRows as &$st) {
            $st['regulation_count'] = $counts[(int) $st['id']] ?? 0;
        }
        unset($st);

        return view('main/workspace/pages/admin/regulations/stages', array_merge(
            $this->baseViewData('Tahapan Siklus PBJ', [
                ['label' => 'Regulasi PBJ', 'url' => route_to('workspace.admin.regulations')],
                ['label' => 'Tahapan PBJ', 'url' => ''],
            ]),
            [
                'stages'        => $stageRows,
                'coreStageKeys' => self::CORE_STAGE_KEYS,
            ]
        ));
    }

    public function saveStage()
    {
        $actorId  = $this->assertAdminOnly();
        $id       = (int) $this->request->getPost('id');
        $isEdit   = $id > 0;
        $existing = $isEdit ? $this->stages->find($id) : null;
        if ($isEdit && ! $existing) {
            return redirect()->back()->with('error', 'Tahapan PBJ tidak ditemukan.');
        }

        $isCoreStage = $isEdit && in_array((string) ($existing['key'] ?? ''), self::CORE_STAGE_KEYS, true);
        $key         = $isCoreStage
            ? (string) $existing['key']
            : strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', trim((string) $this->request->getPost('key'))));
        $name        = trim((string) $this->request->getPost('name'));
        if ($key === '' || $name === '') {
            return redirect()->back()->with('error', 'Kode (Key) dan Nama Tahapan PBJ wajib diisi.');
        }

        $dup = $this->db->table('procurement_stages')->where('key', $key)->where('id !=', $id)->countAllResults() > 0;
        if ($dup) {
            return redirect()->back()->with('error', "Kode tahapan \"{$key}\" sudah digunakan.");
        }

        $payload = [
            'key'         => $key,
            'name'        => $name,
            'description' => trim((string) $this->request->getPost('description')),
            'sort_order'  => max(0, (int) $this->request->getPost('sort_order')),
            'is_active'   => $isCoreStage ? 1 : ($this->request->getPost('is_active') ? 1 : 0),
        ];

        if ($isEdit) {
            $this->stages->update($id, $payload);
            $stageId = $id;
        } else {
            $stageId = (int) $this->stages->insert($payload, true);
        }

        RegulationService::invalidatePublicCache();
        $this->audit->log($actorId, $isEdit ? 'regulation.stage.update' : 'regulation.stage.create', 'procurement_stages', 'procurement_stage', $stageId, ['key' => $key]);
        return redirect()->to(route_to('workspace.admin.regulations.stages'))->with('success', 'Tahapan siklus PBJ berhasil disimpan.');
    }

    public function toggleStage(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->stages->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Tahapan PBJ tidak ditemukan.');
        }
        if (in_array((string) ($row['key'] ?? ''), self::CORE_STAGE_KEYS, true) && ! empty($row['is_active'])) {
            return redirect()->back()->with('error', '12 Tahapan Siklus PBJ inti tidak dapat dinonaktifkan.');
        }
        $next = ! empty($row['is_active']) ? 0 : 1;
        $this->stages->update($id, ['is_active' => $next]);
        RegulationService::invalidatePublicCache();
        $this->audit->log($actorId, 'regulation.stage.toggle', 'procurement_stages', 'procurement_stage', $id, ['is_active' => $next]);
        return redirect()->back()->with('success', 'Status tahapan PBJ diperbarui.');
    }

    public function deleteStage(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->stages->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Tahapan PBJ tidak ditemukan.');
        }
        if (in_array((string) ($row['key'] ?? ''), self::CORE_STAGE_KEYS, true)) {
            return redirect()->back()->with('error', '12 Tahapan Siklus PBJ inti tidak dapat dihapus.');
        }
        $used = (int) $this->db->table('regulation_procurement_stages rps')
            ->join('regulations r', 'r.id = rps.regulation_id AND r.deleted_at IS NULL', 'inner')
            ->where('rps.procurement_stage_id', $id)
            ->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('error', "Tahapan PBJ masih tertaut ke {$used} regulasi aktif.");
        }
        $this->db->table('regulation_procurement_stages')->where('procurement_stage_id', $id)->delete();
        $this->stages->delete($id);
        RegulationService::invalidatePublicCache();
        $this->audit->log($actorId, 'regulation.stage.delete', 'procurement_stages', 'procurement_stage', $id);
        return redirect()->back()->with('success', 'Tahapan PBJ berhasil dihapus.');
    }

    // =========================================================================
    // 7. KOMPETENSI PBJ TERKAIT (BUG-FIX is_active & editable key)
    // =========================================================================

    public function competencies()
    {
        $this->assertAdminOnly();
        $rows = $this->competencies->orderBy('name', 'ASC')->findAll();
        $counts = [];
        $cRows  = $this->db->table('regulation_competencies rc')
            ->select('rc.competency_id, COUNT(DISTINCT rc.regulation_id) AS cnt')
            ->join('regulations r', 'r.id = rc.regulation_id AND r.deleted_at IS NULL', 'inner')
            ->groupBy('rc.competency_id')
            ->get()->getResultArray();
        foreach ($cRows as $cr) {
            $counts[(int) $cr['competency_id']] = (int) $cr['cnt'];
        }
        foreach ($rows as &$r) {
            $r['regulation_count'] = $counts[(int) $r['id']] ?? 0;
        }
        unset($r);

        return view('main/workspace/pages/admin/regulations/competencies', array_merge(
            $this->baseViewData('Kompetensi Regulasi PBJ', [
                ['label' => 'Regulasi PBJ', 'url' => route_to('workspace.admin.regulations')],
                ['label' => 'Kompetensi PBJ', 'url' => ''],
            ]),
            ['competencies' => $rows]
        ));
    }

    public function saveCompetency()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;
        if ($isEdit && ! $this->competencies->find($id)) {
            return redirect()->back()->with('error', 'Kompetensi tidak ditemukan.');
        }

        $key  = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', trim((string) $this->request->getPost('key'))));
        $name = trim((string) $this->request->getPost('name'));
        if ($key === '' || $name === '') {
            return redirect()->back()->with('error', 'Kode dan Nama Kompetensi wajib diisi.');
        }

        $dup = $this->db->table('competencies')->where('key', $key)->where('id !=', $id)->countAllResults() > 0;
        if ($dup) {
            return redirect()->back()->with('error', "Kode kompetensi \"{$key}\" sudah digunakan.");
        }

        $payload = [
            'key'         => $key,
            'name'        => $name,
            'description' => trim((string) $this->request->getPost('description')),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ];

        if ($isEdit) {
            $this->competencies->update($id, $payload);
            $compId = $id;
        } else {
            $compId = (int) $this->competencies->insert($payload, true);
        }

        $this->audit->log($actorId, $isEdit ? 'regulation.competency.update' : 'regulation.competency.create', 'competencies', 'competency', $compId, ['key' => $key]);
        return redirect()->to(route_to('workspace.admin.regulations.competencies'))->with('success', 'Kompetensi regulasi berhasil disimpan.');
    }

    public function toggleCompetency(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->competencies->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Kompetensi tidak ditemukan.');
        }
        $next = ! empty($row['is_active']) ? 0 : 1;
        $this->competencies->update($id, ['is_active' => $next]);
        $this->audit->log($actorId, 'regulation.competency.toggle', 'competencies', 'competency', $id, ['is_active' => $next]);
        return redirect()->back()->with('success', 'Status kompetensi diperbarui.');
    }

    public function deleteCompetency(int $id)
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->competencies->find($id)) {
            return redirect()->back()->with('error', 'Kompetensi tidak ditemukan.');
        }
        $used = (int) $this->db->table('regulation_competencies rc')
            ->join('regulations r', 'r.id = rc.regulation_id AND r.deleted_at IS NULL', 'inner')
            ->where('rc.competency_id', $id)
            ->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('error', "Kompetensi masih tertaut ke {$used} regulasi aktif. Lepas tautannya terlebih dahulu.");
        }
        $this->db->table('regulation_competencies')->where('competency_id', $id)->delete();
        $this->competencies->delete($id);
        $this->audit->log($actorId, 'regulation.competency.delete', 'competencies', 'competency', $id);
        return redirect()->back()->with('success', 'Kompetensi berhasil dihapus.');
    }

    // =========================================================================
    // 8. LOG UNDUHAN, VERIFIKASI, PEMANTAUAN, & EKSPOR LAPORAN
    // =========================================================================

    public function verify(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->regulations->find($id);
        if (! $row) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Regulasi tidak ditemukan.']);
            }
            return redirect()->back()->with('error', 'Regulasi tidak ditemukan.');
        }

        $verifStatus = trim((string) $this->request->getPost('verification_status'));
        $notes       = trim((string) $this->request->getPost('verification_notes'));
        if (! array_key_exists($verifStatus, RegulationService::VERIFICATION_STATUSES)) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Status verifikasi tidak valid.']);
            }
            return redirect()->back()->with('error', 'Status verifikasi tidak valid.');
        }

        $this->service->verifyDocument($id, $verifStatus, $notes !== '' ? $notes : null, $actorId);
        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'ok'                  => true,
                'verification_status' => $verifStatus,
                'label'               => RegulationService::VERIFICATION_STATUSES[$verifStatus] ?? $verifStatus,
                'message'             => 'Status verifikasi sumber resmi regulasi berhasil diperbarui.',
                'csrf_hash'           => csrf_hash(),
            ]);
        }
        return redirect()->back()->with('success', 'Status verifikasi sumber resmi regulasi berhasil diperbarui.');
    }

    public function checkSourceLink(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $res     = $this->service->checkOfficialSourceLink($id, $actorId);
        if ($this->request->isAJAX()) {
            $updated = $this->regulations->find($id);
            $vs      = (string) ($updated['verification_status'] ?? 'unverified');
            return $this->response->setJSON([
                'ok'                  => ! empty($res['ok']),
                'status'              => (int) ($res['status'] ?? 0),
                'message'             => (string) ($res['message'] ?? ''),
                'verification_status' => $vs,
                'verification_label'  => RegulationService::VERIFICATION_STATUSES[$vs] ?? $vs,
                'csrf_hash'           => csrf_hash(),
            ]);
        }
        if (empty($res['ok'])) {
            return redirect()->back()->with('warning', 'Pengecekan tautan resmi: ' . ($res['message'] ?? 'Gagal mengakses URL sumber resmi.') . (! empty($res['status']) ? ' (HTTP ' . (int) $res['status'] . ')' : ''));
        }
        return redirect()->back()->with('success', 'Tautan sumber resmi merespons HTTP ' . (int) ($res['status'] ?? 200) . ' OK.');
    }

    public function monitoring()
    {
        $this->assertAdminOnly();
        $reportSvc = new \App\Services\Regulation\RegulationReportService();
        $queues    = $reportSvc->getMonitoringQueues();

        $activeQueue = trim((string) ($this->request->getGet('queue') ?: 'need_verification'));
        if (! in_array($activeQueue, ['need_verification', 'broken_links', 'expiring_soon', 'needs_relation'], true)) {
            $activeQueue = 'need_verification';
        }

        return view('main/workspace/pages/admin/regulations/monitoring', array_merge(
            $this->baseViewData('Pemantauan & Laporan Regulasi PBJ', [
                ['label' => 'Regulasi PBJ', 'url' => route_to('workspace.admin.regulations')],
                ['label' => 'Pemantauan & Laporan', 'url' => ''],
            ]),
            [
                'queues'         => $queues,
                'activeQueue'    => $activeQueue,
                'categories'     => $this->categories->listAll(),
                'stages'         => $this->stages->orderBy('sort_order', 'ASC')->findAll(),
                'documentTypes'  => RegulationService::DOCUMENT_TYPES,
                'ownerUnits'     => RegulationService::OWNER_UNITS,
                'legalLabels'    => self::LEGAL_STATUSES,
                'verifLabels'    => RegulationService::VERIFICATION_STATUSES,
                'workflowLabels' => self::WORKFLOW_LABELS,
            ]
        ));
    }

    public function exportReport()
    {
        $actorId = $this->assertAdminOnly();
        $format  = strtolower(trim((string) ($this->request->getGet('format') ?: 'csv')));
        if (! in_array($format, ['csv', 'xlsx', 'pdf'], true)) {
            $format = 'csv';
        }

        $filters = [
            'category_id'         => (int) ($this->request->getGet('category_id') ?: 0),
            'stage_id'            => (int) ($this->request->getGet('stage_id') ?: 0),
            'legal_status'        => trim((string) ($this->request->getGet('legal_status') ?: '')),
            'workflow_status'     => trim((string) ($this->request->getGet('workflow_status') ?: '')),
            'verification_status' => trim((string) ($this->request->getGet('verification_status') ?: '')),
            'document_type'       => trim((string) ($this->request->getGet('document_type') ?: '')),
            'owner_unit'          => trim((string) ($this->request->getGet('owner_unit') ?: '')),
            'visibility'          => trim((string) ($this->request->getGet('visibility') ?: '')),
            'year'                => (int) ($this->request->getGet('year') ?: 0),
            'keyword'             => trim((string) ($this->request->getGet('keyword') ?: '')),
        ];

        $reportSvc = new \App\Services\Regulation\RegulationReportService();
        $rows      = $reportSvc->queryForReport($filters);
        $stamp     = date('Ymd_His');

        $this->audit->log($actorId, 'regulation.report.export', 'regulations', 'regulation_report', null, [
            'format' => $format,
            'count'  => count($rows),
        ]);

        if ($format === 'xlsx') {
            $table   = $reportSvc->buildReportTable($rows);
            $tmpFile = $reportSvc->toXlsxTempFile($table);
            $bytes   = (string) file_get_contents($tmpFile);
            @unlink($tmpFile);

            return $this->response
                ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
                ->setHeader('Content-Disposition', 'attachment; filename="Laporan_Regulasi_PBJ_' . $stamp . '.xlsx"')
                ->setBody($bytes);
        }

        if ($format === 'pdf') {
            $pdfBytes = $reportSvc->toPdfBytes($rows);
            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'attachment; filename="Laporan_Regulasi_PBJ_' . $stamp . '.pdf"')
                ->setBody($pdfBytes);
        }

        $table = $reportSvc->buildReportTable($rows);
        $csv   = $reportSvc->toCsv($table);
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="Laporan_Regulasi_PBJ_' . $stamp . '.csv"')
            ->setBody($csv);
    }

    public function quickUpdate(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->regulations->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Regulasi tidak ditemukan.');
        }

        $upd = [];
        $leg = trim((string) $this->request->getPost('legal_status'));
        if ($leg !== '' && array_key_exists($leg, self::LEGAL_STATUSES)) {
            $upd['legal_status'] = $leg;
            if ($this->request->getPost('move_to_archive') && in_array($leg, ['revoked', 'replaced', 'historical'], true)) {
                $archCat = $this->categories->where('is_archive_bucket', 1)->first() ?: $this->categories->where('code', '09')->first();
                if (! empty($archCat['id'])) {
                    $upd['category_id'] = (int) $archCat['id'];
                }
            }
        }

        $vis = trim((string) $this->request->getPost('visibility'));
        if ($vis !== '' && in_array($vis, ['public', 'internal', 'restricted'], true)) {
            $upd['visibility'] = $vis;
        }

        $wf         = trim((string) $this->request->getPost('workflow_status'));
        $wfChanged  = false;
        $prevWf     = (string) ($row['workflow_status'] ?? 'draft');
        if ($wf !== '' && in_array($wf, RegulationService::ALLOWED_WORKFLOW_STATUSES, true)) {
            if ($wf !== $prevWf) {
                $upd['workflow_status'] = $wf;
                if ($wf === 'published' && empty($row['published_at'])) {
                    $upd['published_by'] = $actorId;
                    $upd['published_at'] = date('Y-m-d H:i:s');
                } elseif ($wf === 'archived') {
                    if (empty($row['archived_at'])) {
                        $upd['archived_at'] = date('Y-m-d H:i:s');
                    }
                    $upd['is_featured']      = 0;
                    $upd['carousel_enabled'] = 0;
                    $upd['carousel_order']   = null;
                }
                $wfChanged = true;
            }
        }

        if (! empty($upd)) {
            $this->service->update($id, $upd, $actorId);
            if ($wfChanged) {
                $this->service->recordWorkflowTransition(
                    $id,
                    $prevWf,
                    $wf,
                    'regulation.quick_status',
                    $actorId,
                    'Pembaruan cepat status dari detail admin'
                );
            }
            $wfEff    = (string) ($upd['workflow_status'] ?? $prevWf);
            $visEff   = (string) ($upd['visibility'] ?? ($row['visibility'] ?? 'internal'));
            $assetVis = ($wfEff === 'published') ? $visEff : ($visEff === 'restricted' ? 'restricted' : 'internal');
            $this->service->syncAssetVisibility($id, $assetVis);
        }

        return redirect()->back()->with('success', 'Status & akses regulasi berhasil diperbarui.');
    }

    public function bulkAction()
    {
        $actorId = $this->assertAdminOnly();
        $ids     = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('ids')))));
        $action  = trim((string) $this->request->getPost('bulk_action'));

        if (empty($ids)) {
            return redirect()->back()->with('warning', 'Pilih minimal satu regulasi terlebih dahulu.');
        }

        $affected = 0;
        $skipped  = 0;
        $now      = date('Y-m-d H:i:s');
        if ($action === 'publish') {
            foreach ($ids as $rid) {
                $cur = $this->regulations->find($rid);
                if (! $cur) {
                    $skipped++;
                    continue;
                }
                if (($cur['workflow_status'] ?? '') === 'published') {
                    $skipped++;
                    continue;
                }
                $didPublish = false;
                try {
                    $didPublish = $this->service->publish($rid, $actorId);
                } catch (\InvalidArgumentException $e) {
                    $didPublish = $this->service->update($rid, [
                        'workflow_status' => 'published',
                        'published_by'    => $actorId,
                        'published_at'    => $cur['published_at'] ?: $now,
                    ], $actorId);
                    if ($didPublish) {
                        $this->service->recordWorkflowTransition(
                            $rid,
                            (string) ($cur['workflow_status'] ?? 'draft'),
                            'published',
                            'regulation.bulk_publish',
                            $actorId,
                            'Publikasi massal oleh Admin Regulasi'
                        );
                    }
                }
                if ($didPublish) {
                    $this->service->syncAssetVisibility($rid, (string) ($cur['visibility'] ?? 'internal'));
                    $affected++;
                } else {
                    $skipped++;
                }
            }
            $msg = "{$affected} regulasi berhasil dipublikasikan" . ($skipped > 0 ? " ({$skipped} dilewati/sudah terbit)." : '.');
        } elseif ($action === 'verify') {
            foreach ($ids as $rid) {
                if ($this->service->verifyDocument($rid, 'verified', 'Verifikasi massal oleh Admin Regulasi.', $actorId)) {
                    $affected++;
                }
            }
            $msg = "{$affected} regulasi ditandai Terverifikasi Sumber Resmi.";
        } elseif ($action === 'archive') {
            $archCat = $this->categories->where('is_archive_bucket', 1)->first() ?: $this->categories->where('code', '09')->first();
            foreach ($ids as $rid) {
                $cur = $this->regulations->find($rid);
                if (! $cur) {
                    $skipped++;
                    continue;
                }
                $upd = [
                    'legal_status'    => 'historical',
                    'workflow_status' => 'archived',
                    'archived_at'     => $cur['archived_at'] ?: $now,
                    'is_featured'     => 0,
                    'carousel_order'  => null,
                ];
                if (! empty($archCat['id'])) {
                    $upd['category_id'] = (int) $archCat['id'];
                }
                if ($this->service->update($rid, $upd, $actorId)) {
                    if (($cur['workflow_status'] ?? '') !== 'archived') {
                        $this->service->recordWorkflowTransition(
                            $rid,
                            (string) ($cur['workflow_status'] ?? 'draft'),
                            'archived',
                            'regulation.bulk_archive',
                            $actorId,
                            'Diarsipkan massal ke Kategori 09 oleh Admin'
                        );
                    }
                    $this->service->syncAssetVisibility($rid, (string) ($cur['visibility'] ?? 'internal'));
                    $affected++;
                }
            }
            $msg = "{$affected} regulasi dipindahkan ke Arsip Historis.";
        } else {
            return redirect()->back()->with('error', 'Aksi massal tidak dikenal.');
        }

        return redirect()->back()->with('success', $msg);
    }

    public function downloadLogs()
    {
        $this->assertAdminOnly();
        $regFilter  = (int) ($this->request->getGet('regulation_id') ?? 0);
        $accessType = trim((string) ($this->request->getGet('access_type') ?? ''));
        $keyword    = trim((string) ($this->request->getGet('q') ?? ''));
        $from       = trim((string) ($this->request->getGet('from') ?? ''));
        $to         = trim((string) ($this->request->getGet('to') ?? ''));

        $validFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) ? $from : null;
        $validTo   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) ? $to : null;
        if ($validFrom && $validTo && $validFrom > $validTo) {
            [$validFrom, $validTo] = [$validTo, $validFrom];
            $from = $validFrom;
            $to   = $validTo;
        }
        if ($accessType !== '' && ! in_array($accessType, ['public_download', 'workspace_internal', 'download', 'preview'], true)) {
            $accessType = '';
        }

        $logModel = new RegulationDownloadLogModel();
        $filters  = [
            'regulation_id' => $regFilter > 0 ? $regFilter : null,
            'access_type'   => $accessType !== '' ? $accessType : null,
            'keyword'       => $keyword !== '' ? $keyword : null,
            'from'          => $validFrom,
            'to'            => $validTo,
        ];
        $totalLogs = $logModel->countFiltered($filters);
        $logs      = $logModel->browse($filters + ['limit' => 500]);

        return view('main/workspace/pages/admin/regulations/download_logs', array_merge(
            $this->baseViewData('Log Unduhan Regulasi', [
                ['label' => 'Regulasi PBJ', 'url' => route_to('workspace.admin.regulations')],
                ['label' => 'Log Unduhan', 'url' => ''],
            ]),
            [
                'logs'             => $logs,
                'totalLogs'        => $totalLogs,
                'regOptions'       => $this->regulations->listAll(),
                'filterRegId'      => $regFilter,
                'filterAccessType' => $accessType,
                'filterKeyword'    => $keyword,
                'filterFrom'       => $from,
                'filterTo'         => $to,
            ]
        ));
    }

    private function softDeleteFileAsset(int $assetId): void
    {
        if ($assetId < 1) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->db->table('file_assets')->where('id', $assetId)->update([
            'lifecycle_status' => 'deleted',
            'deleted_at'       => $now,
            'updated_at'       => $now,
        ]);
    }

    public function readerCatalog()
    {
        $actorId = $this->assertAdminOnly();
        $keyword = trim((string) $this->request->getGet('q'));
        $items   = (new \App\Services\Regulation\RegulationReaderService())
            ->catalogForInteractivePicker($actorId, $keyword, ['public', 'internal', 'restricted'], 'admin', true, 100);

        return $this->response->setJSON([
            'ok'        => true,
            'csrf_hash' => csrf_hash(),
            'items'     => $items,
        ]);
    }

    public function readerState(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->regulations->find($id);
        if (! $row) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Regulasi tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }
        $state = (new \App\Services\Regulation\RegulationReaderService())->getState($id, $actorId, true);

        return $this->response->setJSON([
            'ok'        => true,
            'csrf_hash' => csrf_hash(),
            'data'      => $state,
        ]);
    }

    public function saveReaderNote(int $id)
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->regulations->find($id)) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Regulasi tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }
        $input = $this->request->getJSON(true);
        if (! is_array($input) || empty($input)) {
            $input = (array) $this->request->getPost();
        }
        try {
            $res = (new \App\Services\Regulation\RegulationReaderService())->saveAnnotation($id, $actorId, true, $input);

            return $this->response->setJSON([
                'ok'        => true,
                'csrf_hash' => csrf_hash(),
                'saved_id'  => $res['saved_id'],
                'data'      => $res['state'],
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => $e->getMessage(), 'csrf_hash' => csrf_hash()]);
        } catch (\RuntimeException $e) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => $e->getMessage(), 'csrf_hash' => csrf_hash()]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'message' => 'Gagal menyimpan catatan.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function deleteReaderNote(int $id, int $noteId)
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->regulations->find($id)) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Regulasi tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }
        try {
            $res = (new \App\Services\Regulation\RegulationReaderService())->deleteAnnotation($id, $noteId, $actorId, true);

            return $this->response->setJSON([
                'ok'         => true,
                'csrf_hash'  => csrf_hash(),
                'deleted_id' => $res['deleted_id'],
                'data'       => $res['state'],
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(403)->setJSON(['ok' => false, 'message' => $e->getMessage(), 'csrf_hash' => csrf_hash()]);
        }
    }

    public function saveReaderProgress(int $id)
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->regulations->find($id)) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Regulasi tidak ditemukan.', 'csrf_hash' => csrf_hash()]);
        }
        $input = $this->request->getJSON(true);
        if (! is_array($input) || empty($input)) {
            $input = (array) $this->request->getPost();
        }
        try {
            $prog = (new \App\Services\Regulation\RegulationReaderService())->saveProgress($id, $actorId, $input);

            return $this->response->setJSON([
                'ok'        => true,
                'csrf_hash' => csrf_hash(),
                'progress'  => $prog,
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'message' => 'Gagal menyimpan progres.', 'csrf_hash' => csrf_hash()]);
        }
    }

    public function saveInteractiveGuidePost(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $regRow  = $this->regulations->find($id);
        if (! $regRow) {
            return redirect()->to(route_to('workspace.admin.regulations'))->with('error', 'Regulasi tidak ditemukan.');
        }

        $input          = (array) $this->request->getPost();
        $input['scope'] = 'public';
        $isUpdate       = ! empty($input['id']);
        $srcMode        = (($input['source_mode'] ?? 'main') === 'consolidated') ? 'consolidated' : 'main';
        if ($srcMode === 'consolidated' && empty($regRow['consolidated_file_id'])) {
            return redirect()
                ->to(route_to('workspace.admin.regulations.detail', $id) . '?tab=interaktif')
                ->with('error', 'Naskah konsolidasi belum diunggah untuk regulasi ini. Pilih Naskah Utama atau unggah naskah konsolidasi terlebih dahulu.');
        }

        try {
            (new \App\Services\Regulation\RegulationReaderService())->saveAnnotation($id, $actorId, true, $input);

            return redirect()
                ->to(route_to('workspace.admin.regulations.detail', $id) . '?tab=interaktif')
                ->with('success', $isUpdate ? 'Panduan Interaktif Resmi berhasil diperbarui.' : 'Panduan Interaktif Resmi berhasil ditambahkan.');
        } catch (\Throwable $e) {
            return redirect()
                ->to(route_to('workspace.admin.regulations.detail', $id) . '?tab=interaktif')
                ->with('error', $e->getMessage());
        }
    }

    public function deleteInteractiveGuidePost(int $id, int $noteId)
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->regulations->find($id)) {
            return redirect()->to(route_to('workspace.admin.regulations'))->with('error', 'Regulasi tidak ditemukan.');
        }

        try {
            (new \App\Services\Regulation\RegulationReaderService())->deleteAnnotation($id, $noteId, $actorId, true);

            return redirect()
                ->to(route_to('workspace.admin.regulations.detail', $id) . '?tab=interaktif')
                ->with('success', 'Panduan Interaktif Resmi berhasil dihapus.');
        } catch (\Throwable $e) {
            return redirect()
                ->to(route_to('workspace.admin.regulations.detail', $id) . '?tab=interaktif')
                ->with('error', $e->getMessage());
        }
    }
}
