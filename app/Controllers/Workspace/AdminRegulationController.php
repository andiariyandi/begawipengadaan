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
    public const RELATION_TYPES = [
        'implements'     => 'Melaksanakan (Turunan dari)',
        'amends'         => 'Mengubah / Revisi',
        'amended_by'     => 'Diubah oleh',
        'revokes'        => 'Mencabut / Membatalkan',
        'revoked_by'     => 'Dicabut oleh',
        'replaces'       => 'Menggantikan',
        'replaced_by'    => 'Digantikan oleh',
        'supplements'    => 'Melengkapi / Menambah',
        'referenced_by'  => 'Dirujuk oleh',
        'references'     => 'Merujuk pada',
    ];

    public const LEGAL_STATUSES = [
        'active'  => 'Berlaku (Aktif)',
        'amended' => 'Diubah Sebagian',
        'revoked' => 'Dicabut',
        'expired' => 'Kedaluwarsa',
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
        $roles  = (array) session()->get('roles');
        if ($userId < 1 || empty(array_intersect(['administrator', 'super_administrator'], $roles))) {
            throw new RedirectException(
                redirect()->to(site_url('workspace'))->with('error', 'Akses ditolak: Modul Kelola Regulasi PBJ hanya untuk Administrator.')
            );
        }
        return $userId;
    }

    private function baseViewData(string $title, array $breadcrumbTail = []): array
    {
        return [
            'pageTitle'       => $title . ' | Workspace Admin',
            'breadcrumbTitle' => $title,
            'breadcrumbTail'  => array_merge([['label' => 'Admin', 'url' => route_to('workspace.admin.home')]], $breadcrumbTail),
            'userName'        => (string) (session()->get('name') ?: session()->get('user_name') ?: 'Administrator'),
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

        $stats = [
            'total'       => (int) $this->db->table('regulations')->where('deleted_at', null)->countAllResults(),
            'published'   => (int) $this->db->table('regulations')->where('deleted_at', null)->where('workflow_status', 'published')->countAllResults(),
            'featured'    => (int) $this->db->table('regulations')->where('deleted_at', null)->where('is_featured', 1)->countAllResults(),
            'categories'  => count($allCats),
            'stages'      => (int) $this->db->table('procurement_stages')->where('is_active', 1)->countAllResults(),
            'relations'   => (int) $this->db->table('regulation_relations')->countAllResults(),
            'downloads'   => (int) $this->db->table('regulation_downloads')->countAllResults(),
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
        RegulationService::ensureCategoryCovers((int) session()->get('user_id'));

        $stageFilter = (int) ($this->request->getGet('stage_id') ?? 0);
        $catFilter   = (int) ($this->request->getGet('category_id') ?? 0);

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

        return view('main/workspace/pages/admin/regulations/index', array_merge(
            $this->baseViewData('Kelola Regulasi PBJ', [['label' => 'Regulasi PBJ', 'url' => '']]),
            [
                'items'         => $rows,
                'stats'         => $stats,
                'integrity'     => $integrity,
                'categories'    => $this->categories->listAll(),
                'stages'        => $this->stages->orderBy('sort_order', 'ASC')->findAll(),
                'filterStage'   => $stageFilter,
                'filterCat'     => $catFilter,
                'legalLabels'   => self::LEGAL_STATUSES,
                'workflowLabels'=> self::WORKFLOW_LABELS,
            ]
        ));
    }

    public function reconcileIntegrity()
    {
        $actorId = $this->assertAdminOnly();
        $generatedCovers = RegulationService::ensureCategoryCovers($actorId);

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

    // =========================================================================
    // 2. FORM TAMBAH & UBAH REGULASI (COVER DIAMBIL OTOMATIS DARI KATEGORI)
    // =========================================================================

    public function create()
    {
        return $this->renderForm(null);
    }

    public function edit(int $id)
    {
        $row = $this->regulations->withDetail($id);
        if (! $row) {
            return redirect()->to(route_to('workspace.admin.regulations'))->with('error', 'Dokumen regulasi tidak ditemukan.');
        }
        return $this->renderForm($row);
    }

    private function renderForm(?array $item)
    {
        $this->assertAdminOnly();
        RegulationService::ensureCategoryCovers((int) session()->get('user_id'));

        $isEdit = $item !== null;
        $cats   = $this->categories->listActiveWithCount();

        // Jika saat edit kategori regulasi saat ini nonaktif, tetap tampilkan agar tidak hilang
        if ($isEdit && ! empty($item['category_id'])) {
            $catIds = array_column($cats, 'id');
            if (! in_array((int) $item['category_id'], array_map('intval', $catIds), true)) {
                $curCat = $this->categories->find((int) $item['category_id']);
                if ($curCat) {
                    $cats[] = $curCat;
                }
            }
        }

        $activeStages = $this->stages->listActive();
        $attachedStages = [];
        $attachedComps  = [];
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
                'item'           => $item,
                'categories'     => $cats,
                'stages'         => $activeStages,
                'competencies'   => $activeComps,
                'attachedStages' => $attachedStages,
                'attachedComps'  => $attachedComps,
                'legalStatuses'  => self::LEGAL_STATUSES,
                'workflowLabels' => self::WORKFLOW_LABELS,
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

        $rules = [
            'title'           => 'required|min_length[3]|max_length[255]',
            'document_number' => 'required|max_length[255]',
            'document_year'   => 'required|integer|greater_than_equal_to[1945]|less_than_equal_to[2100]',
            'category_id'     => 'required|is_natural_no_zero',
            'issuer_name'     => 'required|max_length[255]',
            'legal_status'    => 'required|in_list[active,amended,revoked,expired]',
            'visibility'      => 'required|in_list[public,internal,restricted]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Mohon lengkapi seluruh kolom wajib regulasi (Judul, Nomor, Tahun, Kategori, Penerbit).');
        }

        $docNum  = trim((string) $this->request->getPost('document_number'));
        $docYear = (int) $this->request->getPost('document_year');
        $issuer  = trim((string) $this->request->getPost('issuer_name'));

        // Cek constraint unik (document_number, document_year, issuer_name) sebelum query DB
        $dupQ = $this->db->table('regulations')
            ->where('document_number', $docNum)
            ->where('document_year', $docYear)
            ->where('issuer_name', $issuer)
            ->where('deleted_at', null);
        if ($isEdit) {
            $dupQ->where('id !=', $id);
        }
        if ($dupQ->countAllResults() > 0) {
            return redirect()->back()->withInput()->with('error', "Regulasi dengan nomor \"{$docNum}\" tahun {$docYear} oleh \"{$issuer}\" sudah terdaftar.");
        }

        // Validasi berkas dokumen sebelum menulis ke DB
        $docFile = $this->request->getFile('file');
        $hasDoc  = $docFile && $docFile->getError() !== UPLOAD_ERR_NO_FILE;
        if ($hasDoc) {
            $errMsg = $this->validateUploadedDocument($docFile);
            if ($errMsg !== null) {
                return redirect()->back()->withInput()->with('error', $errMsg);
            }
        }

        $isFeatured = $this->request->getPost('is_featured') ? 1 : 0;
        $priority   = trim((string) $this->request->getPost('priority_order'));
        $orderVal   = $isFeatured ? ($priority !== '' ? max(1, (int) $priority) : (! empty($existing['carousel_order']) ? (int) $existing['carousel_order'] : 1)) : null;

        $workflowStatus = trim((string) $this->request->getPost('workflow_status'));
        if (! in_array($workflowStatus, RegulationService::ALLOWED_WORKFLOW_STATUSES, true)) {
            $workflowStatus = $isEdit ? (string) ($existing['workflow_status'] ?? 'draft') : 'published';
        }

        $data = [
            'category_id'         => (int) $this->request->getPost('category_id'),
            'title'               => trim((string) $this->request->getPost('title')),
            'document_number'     => $docNum,
            'document_year'       => $docYear,
            'issuer_name'         => $issuer,
            'official_date'       => ($d = trim((string) $this->request->getPost('official_date'))) !== '' ? $d : null,
            'effective_date'      => ($d = trim((string) $this->request->getPost('effective_date'))) !== '' ? $d : null,
            'summary'             => trim((string) $this->request->getPost('summary')),
            'keywords'            => trim((string) $this->request->getPost('keywords')),
            'official_source_url' => trim((string) $this->request->getPost('official_source_url')),
            'legal_status'        => (string) $this->request->getPost('legal_status'),
            'visibility'          => (string) $this->request->getPost('visibility'),
            'is_featured'         => $isFeatured,
            'carousel_enabled'    => 0, // Konsep carousel dihapus bersih; unggulan hanya memengaruhi urutan galeri
            'carousel_order'      => $orderVal,
            'cover_file_id'       => null, // Cover regulasi selalu mengikuti Cover Kategori
            'cover_image_path'    => null,
        ];

        $now = date('Y-m-d H:i:s');
        if ($isEdit) {
            if ($workflowStatus === 'published' && ($existing['workflow_status'] ?? '') !== 'published') {
                $data['workflow_status'] = 'published';
                $data['published_by']    = $actorId;
                $data['published_at']    = $existing['published_at'] ?: $now;
            } elseif ($workflowStatus !== ($existing['workflow_status'] ?? '')) {
                $data['workflow_status'] = $workflowStatus;
            }
            $this->service->update($id, $data, $actorId);
            $regId = $id;
        } else {
            $data['workflow_status'] = $workflowStatus;
            if ($workflowStatus === 'published') {
                $data['published_by'] = $actorId;
                $data['published_at'] = $now;
            }
            $regId = $this->service->create($data, $actorId);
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

        // Upload Naskah Dokumen (versi pertama atau versi baru saat edit)
        if ($hasDoc) {
            $up = (new FileStorageService())->storeUpload($docFile, 'regulations', $regId, $actorId, 'public');
            if (! empty($up['id'])) {
                $changelog = trim((string) $this->request->getPost('changelog')) ?: ($isEdit ? 'Pembaruan naskah dokumen' : 'Naskah regulasi awal');
                $this->service->addVersion($regId, (int) $up['id'], $changelog, $actorId);
            }
        }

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
        $this->assertAdminOnly();
        $row = $this->regulations->withDetail($id);
        if (! $row) {
            return redirect()->to(route_to('workspace.admin.regulations'))->with('error', 'Regulasi tidak ditemukan.');
        }

        $activeTab = trim((string) ($this->request->getGet('tab') ?: 'ringkasan'));
        if (! in_array($activeTab, ['ringkasan', 'versi', 'relasi', 'kompetensi', 'log'], true)) {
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
            ->select('rd.*, rv.version_number, u.name AS user_name, u.email AS user_email')
            ->join('regulation_versions rv', 'rv.id = rd.version_id', 'left')
            ->join('users u', 'u.id = rd.user_id', 'left')
            ->where('rd.regulation_id', $id)
            ->orderBy('rd.created_at', 'DESC')
            ->limit(100)
            ->get()->getResultArray();

        $allOtherRegs = array_values(array_filter(
            $this->regulations->listAll(),
            static fn ($r) => (int) $r['id'] !== $id
        ));

        return view('main/workspace/pages/admin/regulations/detail', array_merge(
            $this->baseViewData('Detail Regulasi', [
                ['label' => 'Regulasi PBJ', 'url' => route_to('workspace.admin.regulations')],
                ['label' => (string) ($row['document_number'] ?: 'Detail'), 'url' => ''],
            ]),
            [
                'item'           => $row,
                'activeTab'      => $activeTab,
                'attachedComps'  => $attachedComps,
                'availableComps' => $availableComps,
                'regRelations'   => $regRelations,
                'otherRegs'      => $allOtherRegs,
                'downloads'      => $downloads,
                'relationTypes'  => self::RELATION_TYPES,
                'legalLabels'    => self::LEGAL_STATUSES,
                'workflowLabels' => self::WORKFLOW_LABELS,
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
                default    => false,
            };
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        if (! $ok) {
            return redirect()->back()->with('error', 'Transisi status regulasi tidak valid untuk kondisi saat ini.');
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
            'title'   => 'Regulasi Diarsipkan',
            'badge'   => 'ID #' . $id,
            'message' => 'Dokumen regulasi dipindahkan ke arsip secara aman.',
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

        $up = (new FileStorageService())->storeUpload($file, 'regulations', $id, $actorId, 'public');
        if (empty($up['id'])) {
            return redirect()->back()->with('error', 'Gagal menyimpan berkas versi baru.');
        }

        $changelog = trim((string) $this->request->getPost('changelog')) ?: 'Pembaruan dokumen regulasi';
        $this->service->addVersion($id, (int) $up['id'], $changelog, $actorId);

        return redirect()->to(route_to('workspace.admin.regulations.detail', $id) . '?tab=versi')
            ->with('success', 'Versi baru berhasil diunggah dan dijadikan naskah aktif publik.');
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
        RegulationService::ensureCategoryCovers((int) session()->get('user_id'));

        return view('main/workspace/pages/admin/regulations/categories', array_merge(
            $this->baseViewData('Kategori & Cover Regulasi', [
                ['label' => 'Regulasi PBJ', 'url' => route_to('workspace.admin.regulations')],
                ['label' => 'Kategori & Cover', 'url' => ''],
            ]),
            ['categories' => $this->categories->listAll()]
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

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '' || mb_strlen($name) > 255) {
            return redirect()->back()->withInput()->with('error', 'Nama kategori wajib diisi (maks 255 karakter).');
        }

        $rawSlug = trim((string) $this->request->getPost('slug'));
        $slug    = url_title($rawSlug !== '' ? $rawSlug : $name, '-', true);
        if ($slug === '') {
            $slug = 'kategori-' . time();
        }
        $base = $slug;
        $idx  = 1;
        while ($this->categories->where('slug', $slug)->where('id !=', $id)->countAllResults() > 0) {
            $slug = $base . '-' . (++$idx);
        }

        $iconClass = trim((string) $this->request->getPost('icon_class')) ?: 'solar:document-outline';

        // Validasi cover kategori (disimpan ke icon_file_id, JPG/PNG/WEBP maks 2 MB)
        $coverFile = $this->request->getFile('cover_file');
        $hasCover  = $coverFile && $coverFile->getError() !== UPLOAD_ERR_NO_FILE;
        if ($hasCover) {
            if (! $coverFile->isValid()) {
                return redirect()->back()->with('error', 'Berkas cover kategori gagal diunggah.');
            }
            $ext = strtolower((string) $coverFile->getClientExtension());
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return redirect()->back()->with('error', 'Cover kategori wajib berformat JPG, PNG, atau WEBP.');
            }
            if ((int) $coverFile->getSize() > self::MAX_COVER_BYTES) {
                return redirect()->back()->with('error', 'Ukuran cover kategori maksimal 2 MB.');
            }
        }

        $payload = [
            'name'        => $name,
            'slug'        => $slug,
            'icon_class'  => $iconClass,
            'description' => trim((string) $this->request->getPost('description')),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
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
            $up = (new FileStorageService())->storeUpload($coverFile, 'regulations/categories', $catId, $actorId, 'public');
            if (! empty($up['id'])) {
                $this->categories->update($catId, ['icon_file_id' => (int) $up['id']]);
                if ($oldFileId > 0) {
                    $this->softDeleteFileAsset($oldFileId);
                }
            }
        } elseif (! empty($payload) && array_key_exists('icon_file_id', $payload) && $payload['icon_file_id'] === null && $oldFileId > 0) {
            $this->softDeleteFileAsset($oldFileId);
        }

        // Pastikan kategori baru yang tidak diupload cover manual tetap mendapat cover default
        RegulationService::ensureCategoryCovers($actorId);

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
        $next = ! empty($row['is_active']) ? 0 : 1;
        $this->categories->update($id, ['is_active' => $next]);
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
        $usedCount = (int) $this->db->table('regulations')->where('category_id', $id)->where('deleted_at', null)->countAllResults();
        if ($usedCount > 0) {
            return redirect()->back()->with('error', "Kategori masih digunakan oleh {$usedCount} regulasi aktif. Pindahkan kategori regulasi tersebut terlebih dahulu.");
        }
        if (! empty($row['icon_file_id'])) {
            $this->softDeleteFileAsset((int) $row['icon_file_id']);
        }
        $this->categories->delete($id);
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

        $payload = [
            'source_regulation_id' => $srcId,
            'target_regulation_id' => $tgtId,
            'relation_type'        => $relType,
            'notes'                => $notes !== '' ? $notes : null,
        ];

        if ($isEdit) {
            if (! $this->relations->find($id)) {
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
            ['stages' => $stageRows]
        ));
    }

    public function saveStage()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;
        if ($isEdit && ! $this->stages->find($id)) {
            return redirect()->back()->with('error', 'Tahapan PBJ tidak ditemukan.');
        }

        $key  = strtoupper(preg_replace('/[^A-Za-z0-9_]/', '_', trim((string) $this->request->getPost('key'))));
        $name = trim((string) $this->request->getPost('name'));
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
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ];

        if ($isEdit) {
            $this->stages->update($id, $payload);
            $stageId = $id;
        } else {
            $stageId = (int) $this->stages->insert($payload, true);
        }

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
        $next = ! empty($row['is_active']) ? 0 : 1;
        $this->stages->update($id, ['is_active' => $next]);
        $this->audit->log($actorId, 'regulation.stage.toggle', 'procurement_stages', 'procurement_stage', $id, ['is_active' => $next]);
        return redirect()->back()->with('success', 'Status tahapan PBJ diperbarui.');
    }

    public function deleteStage(int $id)
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->stages->find($id)) {
            return redirect()->back()->with('error', 'Tahapan PBJ tidak ditemukan.');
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
        $used = (int) $this->db->table('regulation_competencies')->where('competency_id', $id)->countAllResults();
        if ($used > 0) {
            return redirect()->back()->with('error', "Kompetensi masih tertaut ke {$used} regulasi. Lepas tautannya terlebih dahulu.");
        }
        $this->competencies->delete($id);
        $this->audit->log($actorId, 'regulation.competency.delete', 'competencies', 'competency', $id);
        return redirect()->back()->with('success', 'Kompetensi berhasil dihapus.');
    }

    // =========================================================================
    // 8. LOG UNDUHAN REGULASI
    // =========================================================================

    public function downloadLogs()
    {
        $this->assertAdminOnly();
        $logs = (new RegulationDownloadLogModel())->browse(['limit' => 500]);

        return view('main/workspace/pages/admin/regulations/download_logs', array_merge(
            $this->baseViewData('Log Unduhan Regulasi', [
                ['label' => 'Regulasi PBJ', 'url' => route_to('workspace.admin.regulations')],
                ['label' => 'Log Unduhan', 'url' => ''],
            ]),
            ['logs' => $logs]
        ));
    }

    private function softDeleteFileAsset(int $assetId): void
    {
        if ($assetId < 1) {
            return;
        }
        $now = date('Y-m-d H:i:s');
        $this->db->table('file_assets')->where('id', $assetId)->update([
            'deleted_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
