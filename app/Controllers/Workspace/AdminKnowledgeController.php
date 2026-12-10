<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Models\Knowledge\ArticleModel;
use App\Models\Knowledge\KnowledgeCategoryModel;
use App\Models\Knowledge\KnowledgeMediaItemModel;
use App\Models\Knowledge\TagModel;
use App\Models\Regulation\ProcurementStageModel;
use App\Services\AuditService;
use App\Services\ContentMediaService;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\HTTP\Exceptions\RedirectException;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Studio Manajemen Bunga Rampai (Knowledge Management) Terpadu di Workspace Admin.
 * Menyatukan pengelolaan Artikel PBJ, Studi Kasus, FAQ, Template Dokumen, Media & Galeri,
 * Kategori Hierarkis, dan Tagar dalam satu controller yang ringkas, mulus, dan konsisten.
 */
class AdminKnowledgeController extends BaseController
{
    public const CONTENT_TYPES = [
        'article'    => 'Artikel PBJ',
        'case_study' => 'Studi Kasus',
        'faq'        => 'Tanya Jawab (FAQ)',
        'template'   => 'Template Dokumen',
    ];

    public const TEMPLATE_CATEGORIES = [
        'KAK & Spesifikasi'     => 'KAK & Spesifikasi (TOR)',
        'HPS & Analisis Pasar'  => 'HPS & Analisis Pasar (EE)',
        'SPK & Kontrak'         => 'SPK & Rancangan Kontrak (SSUK/SSKK)',
        'BAST & Pembayaran'     => 'BAST & Pemeriksaan Hasil',
        'Evaluasi Pokja'        => 'Evaluasi & Kualifikasi Pokja',
        'SCM & Kontrak Kritis'  => 'Surat Peringatan & SCM',
        'Integritas & Kepatuhan'=> 'Pakta Integritas & Kepatuhan',
        'Kendali Administrasi'  => 'Checklist & Kendali Administrasi',
    ];

    public const MEDIA_TYPES = [
        'infographic'   => 'Infografik PBJ',
        'image'         => 'Gambar / Poster',
        'poster'        => 'Poster Sosialisasi',
        'flyer'         => 'Flyer Kegiatan',
        'youtube'       => 'Video YouTube / Podcast',
        'video_file'    => 'Video MP4/WebM',
        'gallery'       => 'Galeri Dokumentasi Kegiatan',
        'social_link'   => 'Tautan Media Sosial',
        'external_link' => 'Tautan Sumber Eksternal',
    ];

    private const WORKFLOW_STATUSES = [
        'published'         => 'Dipublikasikan',
        'draft'             => 'Draft',
        'submitted'         => 'Diajukan',
        'in_review'         => 'Ditinjau',
        'approved'          => 'Disetujui',
        'revision_required' => 'Perlu Revisi',
        'rejected'          => 'Ditolak',
        'archived'          => 'Diarsipkan',
    ];

    private ConnectionInterface $db;
    private AuditService $audit;
    private ArticleModel $articles;
    private KnowledgeMediaItemModel $media;
    private KnowledgeCategoryModel $categories;
    private TagModel $tags;

    public function __construct()
    {
        $this->db         = db_connect();
        $this->audit      = new AuditService();
        $this->articles   = new ArticleModel();
        $this->media      = new KnowledgeMediaItemModel();
        $this->categories = new KnowledgeCategoryModel();
        $this->tags       = new TagModel();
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
        if ($userId < 1 || ! $auth->canAccessWorkspaceModule('knowledge')) {
            throw new RedirectException(
                redirect()->to(site_url('workspace'))->with('error', 'Akses ditolak: Modul Kelola Bunga Rampai hanya untuk Administrator atau Admin Bunga Rampai.')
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

    private function computeStatsAndIntegrity(): array
    {
        $countType = function (string $type): int {
            return (int) $this->db->table('knowledge_articles')
                ->where('type', $type)
                ->where('deleted_at', null)
                ->countAllResults();
        };

        $publishedPublic = (int) $this->db->table('knowledge_articles')
            ->where('deleted_at', null)
            ->where('workflow_status', 'published')
            ->where('visibility', 'public')
            ->countAllResults();

        $featuredTotal = (int) $this->db->table('knowledge_articles')
            ->where('deleted_at', null)
            ->where('featured', 1)
            ->countAllResults()
            + (int) $this->db->table('knowledge_media')->where('featured', 1)->countAllResults();

        // Audit anomali data
        $noCategoryCount = (int) $this->db->table('knowledge_articles ka')
            ->where('ka.deleted_at', null)
            ->where('ka.workflow_status', 'published')
            ->where('NOT EXISTS (SELECT 1 FROM knowledge_article_categories kac WHERE kac.article_id = ka.id)', null, false)
            ->countAllResults();

        $templateCoverOverlap = (int) $this->db->table('knowledge_articles')
            ->where('type', 'template')
            ->where('deleted_at', null)
            ->where('attachment_file_id', null)
            ->where('cover_file_id IS NOT NULL', null, false)
            ->countAllResults();

        $publishedInternal = (int) $this->db->table('knowledge_articles')
            ->where('deleted_at', null)
            ->where('workflow_status', 'published')
            ->where('visibility !=', 'public')
            ->countAllResults();

        $carouselResidue = (int) $this->db->table('knowledge_articles')
            ->where('deleted_at', null)
            ->where('carousel_enabled', 1)
            ->countAllResults()
            + (int) $this->db->table('knowledge_media')->where('carousel_enabled', 1)->countAllResults();

        $stats = [
            'articles'     => $countType('article'),
            'case_studies' => $countType('case_study'),
            'faqs'         => $countType('faq'),
            'templates'    => $countType('template'),
            'media'        => (int) $this->db->table('knowledge_media')->countAllResults(),
            'published'    => $publishedPublic,
            'featured'     => $featuredTotal,
            'categories'   => (int) $this->db->table('knowledge_categories')->where('is_active', 1)->countAllResults(),
            'tags'         => (int) $this->db->table('knowledge_tags')->countAllResults(),
        ];

        $integrity = [
            'no_category'            => $noCategoryCount,
            'template_cover_overlap' => $templateCoverOverlap,
            'published_internal'     => $publishedInternal,
            'carousel_residue'       => $carouselResidue,
            'total'                  => $templateCoverOverlap + $publishedInternal + $carouselResidue,
        ];

        return [$stats, $integrity];
    }

    // =========================================================================
    // 1. STUDIO KONTEN BUNGA RAMPAI (ARTIKEL, STUDI KASUS, FAQ, TEMPLATE)
    // =========================================================================

    public function index()
    {
        $this->assertAdminOnly();
        $tab = trim((string) ($this->request->getGet('tab') ?: 'all'));
        if ($tab !== 'all' && ! array_key_exists($tab, self::CONTENT_TYPES)) {
            $tab = 'all';
        }

        $items = $this->articles->listArticles($tab === 'all' ? null : $tab);

        // Lampirkan kategori tiap konten dalam 1 query agar bebas N+1
        $catRows = $this->db->table('knowledge_article_categories kac')
            ->select('kac.article_id, kc.name')
            ->join('knowledge_categories kc', 'kc.id = kac.category_id', 'inner')
            ->get()->getResultArray();
        $catMap = [];
        foreach ($catRows as $cr) {
            $catMap[(int) $cr['article_id']][] = $cr['name'];
        }
        foreach ($items as &$it) {
            $it['category_names'] = $catMap[(int) $it['id']] ?? [];
        }
        unset($it);

        [$stats, $integrity] = $this->computeStatsAndIntegrity();

        return view('main/workspace/pages/admin/knowledge/index', array_merge(
            $this->baseViewData('Kelola Bunga Rampai PBJ', [['label' => 'Bunga Rampai', 'url' => '']]),
            [
                'items'          => $items,
                'activeTypeTab'  => $tab,
                'contentTypes'   => self::CONTENT_TYPES,
                'workflowLabels' => self::WORKFLOW_STATUSES,
                'stats'          => $stats,
                'integrity'      => $integrity,
            ]
        ));
    }

    public function reconcileIntegrity()
    {
        $actorId = $this->assertAdminOnly();
        $now     = date('Y-m-d H:i:s');

        // 1. Pisahkan berkas dokumen non-gambar template yang masih menempel di cover_file_id -> attachment_file_id
        $legacyTpls = $this->db->table('knowledge_articles ka')
            ->select('ka.id, ka.cover_file_id, fa.extension')
            ->join('file_assets fa', 'fa.id = ka.cover_file_id', 'left')
            ->where('ka.type', 'template')
            ->where('ka.deleted_at', null)
            ->where('ka.attachment_file_id', null)
            ->where('ka.cover_file_id IS NOT NULL', null, false)
            ->get()->getResultArray();

        $fixedTemplates = 0;
        foreach ($legacyTpls as $lt) {
            $ext   = strtolower((string) ($lt['extension'] ?? ''));
            $isImg = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
            $upd   = ['attachment_file_id' => (int) $lt['cover_file_id'], 'updated_at' => $now];
            if (! $isImg) {
                $upd['cover_file_id'] = null;
                $upd['cover_url']     = null;
            }
            $this->db->table('knowledge_articles')->where('id', (int) $lt['id'])->update($upd);
            $fixedTemplates++;
        }

        // 2. Pastikan konten published default terlihat di portal (kecuali sengaja restricted)
        $fixedVisibility = $this->db->table('knowledge_articles')
            ->where('deleted_at', null)
            ->where('workflow_status', 'published')
            ->where('visibility', 'internal')
            ->update(['visibility' => 'public', 'updated_at' => $now]);
        $visCount = $this->db->affectedRows();

        // 3. Bersihkan residu carousel_enabled (konsep carousel dihapus dari Bunga Rampai; unggulan tetap pakai `featured`)
        $this->db->table('knowledge_articles')->where('carousel_enabled', 1)->update(['carousel_enabled' => 0]);
        $c1 = $this->db->affectedRows();
        $this->db->table('knowledge_media')->where('carousel_enabled', 1)->update(['carousel_enabled' => 0]);
        $c2 = $this->db->affectedRows();

        $this->audit->log($actorId, 'knowledge.reconcile_integrity', 'knowledge_articles', 'system', 0, [
            'fixed_templates'  => $fixedTemplates,
            'fixed_visibility' => $visCount,
            'cleared_carousel' => $c1 + $c2,
        ]);

        return redirect()->back()->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Rekonsiliasi Bunga Rampai Selesai',
            'badge'   => ($fixedTemplates + $visCount + $c1 + $c2) . ' Dirapikan',
            'message' => "Lampiran template dipisahkan: {$fixedTemplates} | Visibilitas terbit disinkronkan: {$visCount} | Residu carousel dibersihkan: " . ($c1 + $c2) . '.',
        ]);
    }

    public function create()
    {
        $type = trim((string) ($this->request->getGet('type') ?: 'article'));
        if (! array_key_exists($type, self::CONTENT_TYPES)) {
            $type = 'article';
        }
        return $this->renderForm(null, $type);
    }

    public function edit(int $id)
    {
        $row = $this->articles->detail($id);
        if (! $row) {
            return redirect()->to(route_to('workspace.admin.knowledge'))->with('error', 'Konten Bunga Rampai tidak ditemukan.');
        }
        return $this->renderForm($row, (string) ($row['type'] ?? 'article'));
    }

    private function renderForm(?array $item, string $defaultType)
    {
        $this->assertAdminOnly();
        $isEdit = $item !== null;
        $type   = $isEdit ? (string) ($item['type'] ?? $defaultType) : $defaultType;

        $stageList = (new ProcurementStageModel())->listActive();
        $selectedCats = $isEdit ? array_map(static fn ($c) => (int) $c['id'], $item['categories'] ?? []) : [];
        $selectedTags = $isEdit ? implode(', ', array_map(static fn ($t) => (string) $t['name'], $item['tags'] ?? [])) : '';

        // Deteksi lampiran template (memisahkan attachment vs cover gambar)
        $templateFileMeta = null;
        if ($isEdit && $type === 'template') {
            $attId = (int) ($item['attachment_file_id'] ?? 0);
            if ($attId < 1 && ! empty($item['cover_file_id'])) {
                $ext = strtolower((string) pathinfo((string) ($item['cover_original_name'] ?? ''), PATHINFO_EXTENSION));
                if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    $attId = (int) $item['cover_file_id'];
                }
            }
            if ($attId > 0) {
                $templateFileMeta = $this->db->table('file_assets')->where('id', $attId)->where('deleted_at', null)->get()->getRowArray();
            }
        }

        $title = $isEdit ? 'Ubah Konten: ' . $item['title'] : 'Tambah ' . (self::CONTENT_TYPES[$type] ?? 'Konten Bunga Rampai');

        return view('main/workspace/pages/admin/knowledge/form', array_merge(
            $this->baseViewData($title, [
                ['label' => 'Bunga Rampai', 'url' => route_to('workspace.admin.knowledge')],
                ['label' => $isEdit ? 'Ubah Konten' : 'Tambah Baru', 'url' => ''],
            ]),
            [
                'item'               => $item,
                'defaultType'        => $type,
                'contentTypes'       => self::CONTENT_TYPES,
                'templateCategories' => self::TEMPLATE_CATEGORIES,
                'workflowLabels'     => self::WORKFLOW_STATUSES,
                'stages'             => $stageList,
                'categories'         => $this->categories->activeFlat(),
                'selectedCats'       => $selectedCats,
                'selectedTags'       => $selectedTags,
                'templateFileMeta'   => $templateFileMeta,
            ]
        ));
    }

    public function save()
    {
        $actorId  = $this->assertAdminOnly();
        $id       = (int) $this->request->getPost('id');
        $isEdit   = $id > 0;
        $existing = $isEdit ? $this->articles->detail($id) : null;
        if ($isEdit && ! $existing) {
            return redirect()->to(route_to('workspace.admin.knowledge'))->with('error', 'Konten tidak ditemukan.');
        }

        $type = trim((string) ($this->request->getPost('type') ?: ($existing['type'] ?? 'article')));
        if (! array_key_exists($type, self::CONTENT_TYPES)) {
            return redirect()->back()->withInput()->with('error', 'Tipe konten Bunga Rampai tidak valid.');
        }

        $rules = [
            'title'           => 'required|min_length[3]|max_length[255]',
            'workflow_status' => 'required|in_list[draft,submitted,in_review,approved,published,revision_required,rejected,archived]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', 'Judul minimal 3 karakter dan status publikasi wajib valid.');
        }

        $title   = trim((string) $this->request->getPost('title'));
        $status  = (string) $this->request->getPost('workflow_status');
        $vis     = trim((string) ($this->request->getPost('visibility') ?: 'public'));
        if (! in_array($vis, ['public', 'internal', 'restricted'], true)) {
            $vis = 'public';
        }

        $rawContent   = (string) $this->request->getPost('content');
        $cleanContent = $type === 'article'
            ? ContentMediaService::processInlineImages($rawContent, 'articles')
            : $rawContent;

        $featured = $this->request->getPost('featured') ? 1 : 0;
        $prioRaw  = trim((string) $this->request->getPost('priority_order'));
        $prioVal  = $featured ? ($prioRaw !== '' ? max(1, (int) $prioRaw) : (! empty($existing['carousel_order']) ? (int) $existing['carousel_order'] : 1)) : null;

        $now     = date('Y-m-d H:i:s');
        $payload = [
            'type'               => $type,
            'title'              => $title,
            'slug'               => $this->articles->generateUniqueSlug($title, $isEdit ? $id : null),
            'summary'            => trim((string) $this->request->getPost('summary')),
            'content'            => $cleanContent,
            'workflow_status'    => $status,
            'visibility'         => $vis,
            'featured'           => $featured,
            'carousel_enabled'   => 0, // Tidak ada carousel konten per item; featured memengaruhi urutan galeri
            'carousel_order'     => $prioVal,
            'reading_time'       => max(1, (int) ($this->request->getPost('reading_time') ?: 5)),
            'source_url'         => trim((string) $this->request->getPost('source_url')) ?: null,
            'organization_unit'  => trim((string) $this->request->getPost('organization_unit')) ?: null,
            'procurement_stage'  => trim((string) $this->request->getPost('procurement_stage')) ?: null,
            'case_severity'      => trim((string) $this->request->getPost('case_severity')) ?: ($type === 'case_study' ? 'medium' : null),
            'resolution_summary' => trim((string) $this->request->getPost('resolution_summary')) ?: null,
            'legal_basis'        => trim((string) $this->request->getPost('legal_basis')) ?: null,
            'sort_order'         => max(0, (int) ($this->request->getPost('sort_order') ?: 0)),
            'document_category'  => trim((string) $this->request->getPost('document_category')) ?: ($type === 'template' ? 'KAK & Spesifikasi' : null),
            'document_version'   => trim((string) $this->request->getPost('document_version')) ?: ($type === 'template' ? 'v1.0' : null),
            'updated_at'         => $now,
        ];

        if ($status === 'published' && empty($existing['published_at'])) {
            $payload['published_at'] = $now;
            $payload['published_by'] = $actorId;
        }
        if ($status === 'archived' && empty($existing['archived_at'])) {
            $payload['archived_at'] = $now;
        }

        // Upload Cover Gambar (hanya gambar valid, terpisah bersih dari attachment template!)
        $coverFile = $this->request->getFile('cover');
        if ($coverFile && $coverFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $coverFile->isValid()) {
                return redirect()->back()->withInput()->with('error', 'Berkas cover gagal diunggah.');
            }
            $cExt = strtolower((string) $coverFile->getClientExtension());
            if (! in_array($cExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return redirect()->back()->withInput()->with('error', 'Cover harus berformat gambar JPG, PNG, atau WEBP.');
            }
            if ((int) $coverFile->getSize() > 3 * 1024 * 1024) {
                return redirect()->back()->withInput()->with('error', 'Ukuran gambar cover maksimal 3 MB.');
            }
            $covId = $this->storeKnowledgeFile($coverFile, 'knowledge_' . $type . '_cover', $actorId);
            if ($covId) {
                $payload['cover_file_id'] = $covId;
                $payload['cover_url']     = site_url('file/' . $covId);
            }
        }

        // Upload Lampiran Template Dokumen (eksklusif ke attachment_file_id)
        $tplFile = $this->request->getFile('template_file');
        if ($type === 'template' && $tplFile && $tplFile->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $tplFile->isValid()) {
                return redirect()->back()->withInput()->with('error', 'Berkas lampiran template gagal diunggah.');
            }
            $tExt = strtolower((string) $tplFile->getClientExtension());
            if (! in_array($tExt, ['docx', 'doc', 'xlsx', 'xls', 'pdf', 'pptx', 'ppt', 'zip'], true)) {
                return redirect()->back()->withInput()->with('error', 'Lampiran template harus berupa DOCX, XLSX, PDF, PPTX, atau ZIP.');
            }
            if ((int) $tplFile->getSize() > 25 * 1024 * 1024) {
                return redirect()->back()->withInput()->with('error', 'Ukuran berkas template maksimal 25 MB.');
            }
            $attId = $this->storeKnowledgeFile($tplFile, 'knowledge_template_file', $actorId);
            if ($attId) {
                $payload['attachment_file_id'] = $attId;
                // Jika template lama masih menyimpan dokumen non-gambar di cover_file_id, bersihkan
                if ($isEdit && empty($payload['cover_file_id']) && ! empty($existing['cover_file_id'])) {
                    $oldCovExt = strtolower((string) pathinfo((string) ($existing['cover_original_name'] ?? ''), PATHINFO_EXTENSION));
                    if (! in_array($oldCovExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                        $payload['cover_file_id'] = null;
                        $payload['cover_url']     = null;
                    }
                }
            }
        }

        if ($isEdit) {
            $this->articles->update($id, $payload);
            $articleId = $id;
        } else {
            $payload['author_id']  = $actorId;
            $payload['created_at'] = $now;
            $this->articles->insert($payload);
            $articleId = (int) $this->articles->getInsertID();
        }

        $cats = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('categories')))));
        $this->articles->syncCategories($articleId, $cats);

        $tagsRaw  = (string) $this->request->getPost('tags');
        $tagNames = array_values(array_filter(array_map('trim', preg_split('/[,\n]+/', $tagsRaw) ?: [])));
        $this->articles->syncTags($articleId, $tagNames, $this->tags);

        $this->audit->log($actorId, $isEdit ? 'knowledge.update' : 'knowledge.create', 'knowledge_articles', $type, $articleId, ['title' => $title]);

        return redirect()->to(route_to('workspace.admin.knowledge') . '?tab=' . urlencode($type))->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => $isEdit ? 'Konten Diperbarui' : 'Konten Disimpan',
            'badge'   => self::CONTENT_TYPES[$type] ?? 'Bunga Rampai',
            'message' => "Konten \"{$title}\" berhasil disimpan dan disinkronkan.",
        ]);
    }

    public function toggleStatus(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->articles->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Konten tidak ditemukan.');
        }

        $now  = date('Y-m-d H:i:s');
        $next = ($row['workflow_status'] ?? 'draft') === 'published' ? 'draft' : 'published';
        $upd  = ['workflow_status' => $next, 'updated_at' => $now];
        if ($next === 'published') {
            $upd['visibility']   = ($row['visibility'] ?? 'internal') === 'restricted' ? 'restricted' : 'public';
            $upd['published_at'] = $row['published_at'] ?: $now;
            $upd['published_by'] = $row['published_by'] ?: $actorId;
        }
        $this->articles->update($id, $upd);
        $this->audit->log($actorId, 'knowledge.toggle_status', 'knowledge_articles', (string) ($row['type'] ?? 'article'), $id, ['status' => $next]);

        return redirect()->back()->with('success', $next === 'published' ? 'Konten diterbitkan ke portal publik.' : 'Konten dikembalikan ke Draft.');
    }

    public function toggleFeatured(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->articles->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Konten tidak ditemukan.');
        }

        $next = ! empty($row['featured']) ? 0 : 1;
        if ($next === 1) {
            $this->db->table('knowledge_articles')
                ->where('id !=', $id)
                ->where('type', $row['type'] ?? 'article')
                ->where('featured', 1)
                ->where('carousel_order IS NOT NULL', null, false)
                ->set('carousel_order', 'carousel_order + 1', false)
                ->update();
            $this->articles->update($id, [
                'featured'         => 1,
                'carousel_enabled' => 0,
                'carousel_order'   => 1,
            ]);
            $msg = 'Konten ditandai sebagai Unggulan (prioritas atas di galeri publik).';
        } else {
            $this->articles->update($id, [
                'featured'         => 0,
                'carousel_enabled' => 0,
                'carousel_order'   => null,
            ]);
            $msg = 'Status Unggulan konten dinonaktifkan.';
        }

        $this->audit->log($actorId, 'knowledge.toggle_featured', 'knowledge_articles', (string) ($row['type'] ?? 'article'), $id, ['featured' => $next]);
        return redirect()->back()->with('success', $msg);
    }

    public function delete(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->articles->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Konten tidak ditemukan.');
        }
        $this->articles->delete($id);
        $this->audit->log($actorId, 'knowledge.delete', 'knowledge_articles', (string) ($row['type'] ?? 'article'), $id);
        return redirect()->back()->with('success', 'Konten Bunga Rampai diarsipkan.');
    }

    // =========================================================================
    // 2. MEDIA & GALERI PBJ (INFOGRAFIK, VIDEO/YOUTUBE, GALERI FOTO)
    // =========================================================================

    public function media()
    {
        $this->assertAdminOnly();
        $scope = trim((string) ($this->request->getGet('scope') ?: 'all'));

        $builder = $this->db->table('knowledge_media km')
            ->select('km.*, fa.original_name AS file_original_name, fa.mime_type AS file_mime_type, fa.path AS file_path,
                      ft.original_name AS thumb_original_name, ft.path AS thumb_path')
            ->join('file_assets fa', 'fa.id = km.file_id', 'left')
            ->join('file_assets ft', 'ft.id = km.thumbnail_file_id', 'left')
            ->orderBy('km.featured', 'DESC')
            ->orderBy('CASE WHEN km.featured = 1 THEN COALESCE(km.sort_order, 999999) ELSE 999999 END', 'ASC', false)
            ->orderBy('km.updated_at', 'DESC');

        if ($scope === 'infographic') {
            $builder->whereIn('km.type', ['infographic', 'image', 'poster', 'flyer']);
        } elseif ($scope === 'video') {
            $builder->whereIn('km.type', ['youtube', 'video_file', 'video']);
        } elseif ($scope === 'gallery') {
            $builder->where('km.type', 'gallery');
        }

        $items = $builder->get()->getResultArray();

        return view('main/workspace/pages/admin/knowledge/media', array_merge(
            $this->baseViewData('Media & Galeri Bunga Rampai', [
                ['label' => 'Bunga Rampai', 'url' => route_to('workspace.admin.knowledge')],
                ['label' => 'Media & Galeri', 'url' => ''],
            ]),
            [
                'items'          => $items,
                'scope'          => $scope,
                'mediaTypes'     => self::MEDIA_TYPES,
                'aspectRatios'   => ContentMediaService::KNOWLEDGE_MEDIA_RATIOS,
                'workflowLabels' => self::WORKFLOW_STATUSES,
            ]
        ));
    }

    public function saveMedia()
    {
        $actorId  = $this->assertAdminOnly();
        $id       = (int) $this->request->getPost('id');
        $isEdit   = $id > 0;
        $existing = $isEdit ? $this->media->detail($id) : null;
        if ($isEdit && ! $existing) {
            return redirect()->back()->with('error', 'Item media tidak ditemukan.');
        }

        $type = trim((string) ($this->request->getPost('type') ?: 'infographic'));
        if (! array_key_exists($type, self::MEDIA_TYPES)) {
            return redirect()->back()->with('error', 'Tipe format media tidak valid.');
        }

        $aspectRatio = ContentMediaService::normalizeKnowledgeMediaRatio((string) $this->request->getPost('aspect_ratio'));

        $status = trim((string) ($this->request->getPost('workflow_status') ?: 'published'));
        if (! array_key_exists($status, self::WORKFLOW_STATUSES)) {
            $status = 'published';
        }

        $now      = date('Y-m-d H:i:s');
        $featured = $this->request->getPost('featured') ? 1 : 0;
        $payload  = [
            'type'             => $type,
            'aspect_ratio'     => $aspectRatio,
            'title'            => trim((string) $this->request->getPost('title')) ?: 'Media PBJ',
            'caption'          => trim((string) $this->request->getPost('caption')),
            'alt_text'         => trim((string) $this->request->getPost('alt_text')),
            'hashtags'         => trim((string) ($this->request->getPost('hashtags')) ?: '#PBJLampung') ?: null,
            'external_url'     => trim((string) $this->request->getPost('external_url')) ?: null,
            'location'         => trim((string) $this->request->getPost('location')) ?: null,
            'event_date'       => ($ed = trim((string) $this->request->getPost('event_date'))) !== '' ? $ed : null,
            'duration'         => trim((string) $this->request->getPost('duration')) ?: null,
            'workflow_status'  => $status,
            'visibility'       => (string) ($this->request->getPost('visibility') ?: 'public'),
            'sort_order'       => max(0, (int) ($this->request->getPost('sort_order') ?: 0)),
            'featured'         => $featured,
            'carousel_enabled' => 0,
            'updated_at'       => $now,
        ];

        if ($status === 'published' && empty($existing['published_at'])) {
            $payload['published_at'] = $now;
            $payload['published_by'] = $actorId;
        }

        $isVideoType    = in_array($type, ['youtube', 'video_file', 'video'], true);
        $uploadedMainId = null;

        $file = $this->request->getFile('file');
        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE && $file->isValid()) {
            $fExt = strtolower((string) $file->getClientExtension());
            if (in_array($fExt, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'webm'], true)) {
                $fid = $this->storeKnowledgeFile($file, 'media_' . $type, $actorId);
                if ($fid) {
                    $uploadedMainId       = $fid;
                    $payload['file_id']   = $fid;
                    $payload['cover_url'] = site_url('file/' . $fid);
                }
            }
        }

        $thumb = $this->request->getFile('thumbnail');
        if ($thumb && $thumb->getError() !== UPLOAD_ERR_NO_FILE && $thumb->isValid()) {
            $tExt = strtolower((string) $thumb->getClientExtension());
            if (in_array($tExt, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                $tid = $this->storeKnowledgeFile($thumb, 'media_thumb_' . $type, $actorId);
                if ($tid) {
                    $payload['thumbnail_file_id'] = $tid;
                }
            }
        }

        // Kelola multi-slides galeri (preservasi urutan + tambah baru)
        $preservedSlides    = [];
        $existingSlidesPost = $this->request->getPost('existing_slides');
        if (is_string($existingSlidesPost) && trim($existingSlidesPost) !== '') {
            $dec = json_decode($existingSlidesPost, true);
            if (is_array($dec)) {
                foreach ($dec as $slRow) {
                    if (! is_array($slRow)) {
                        continue;
                    }
                    $slUrl = trim((string) ($slRow['url'] ?? ''));
                    $slFid = ! empty($slRow['file_id']) ? (int) $slRow['file_id'] : null;
                    if ($slUrl === '' && ! $slFid) {
                        continue;
                    }
                    $preservedSlides[] = [
                        'file_id'  => $slFid,
                        'url'      => $slFid ? site_url('file/' . $slFid) : $slUrl,
                        'title'    => trim((string) ($slRow['title'] ?? $payload['title'])),
                        'is_video' => ! empty($slRow['is_video']),
                    ];
                }
            }
        } elseif ($isEdit && ! empty($existing['slides_data']) && $existingSlidesPost === null) {
            $dec = json_decode((string) $existing['slides_data'], true);
            if (is_array($dec)) {
                $preservedSlides = $dec;
            }
        }

        $uploadedSlides = [];
        $slideFiles     = (array) $this->request->getFileMultiple('slide_files');
        foreach ($slideFiles as $sf) {
            if ($sf instanceof UploadedFile && $sf->isValid() && ! $sf->hasMoved()) {
                $sExt = strtolower((string) $sf->getClientExtension());
                if (! in_array($sExt, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                    continue;
                }
                $sfId = $this->storeKnowledgeFile($sf, 'media_slide', $actorId);
                if ($sfId) {
                    $uploadedSlides[] = [
                        'file_id'  => $sfId,
                        'url'      => site_url('file/' . $sfId),
                        'title'    => $sf->getClientName() ?: 'Slide',
                        'is_video' => false,
                    ];
                }
            }
        }

        $finalSlides = array_merge($preservedSlides, $uploadedSlides);
        if ($uploadedMainId !== null) {
            $mainSlideEntry = [
                'file_id'  => $uploadedMainId,
                'url'      => site_url('file/' . $uploadedMainId),
                'title'    => $payload['title'],
                'is_video' => $isVideoType,
            ];
            array_unshift($finalSlides, $mainSlideEntry);
        }

        if ($finalSlides !== [] || $isEdit) {
            $payload['slides_data'] = ! empty($finalSlides) ? json_encode($finalSlides, JSON_UNESCAPED_SLASHES) : null;
        }

        // Sinkronkan file_id & cover_url utama dengan Slide 1 untuk media bergambar agar tampilan galeri konsisten
        if (! $isVideoType) {
            if (! empty($finalSlides[0])) {
                if (! empty($finalSlides[0]['file_id'])) {
                    $payload['file_id'] = (int) $finalSlides[0]['file_id'];
                }
                if (! empty($finalSlides[0]['url'])) {
                    $payload['cover_url'] = (string) $finalSlides[0]['url'];
                }
            } elseif ($isEdit && empty($uploadedMainId)) {
                $payload['file_id']   = null;
                $payload['cover_url'] = null;
            }
        } elseif (empty($payload['file_id']) && empty($existing['file_id']) && ! empty($finalSlides[0]['file_id'])) {
            $payload['file_id']   = (int) $finalSlides[0]['file_id'];
            $payload['cover_url'] = $finalSlides[0]['url'] ?? site_url('file/' . (int) $finalSlides[0]['file_id']);
        }

        if ($isEdit) {
            $this->media->update($id, $payload);
            $mediaId = $id;
        } else {
            $payload['created_by'] = $actorId;
            $payload['created_at'] = $now;
            $this->media->insert($payload);
            $mediaId = (int) $this->media->getInsertID();
        }

        $this->audit->log($actorId, $isEdit ? 'knowledge.media.update' : 'knowledge.media.create', 'knowledge_media', $type, $mediaId, ['title' => $payload['title']]);
        return redirect()->to(route_to('workspace.admin.knowledge.media'))->with('success', 'Item Media & Galeri berhasil disimpan.');
    }

    public function toggleMediaFeatured(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->media->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Media tidak ditemukan.');
        }
        $next = ! empty($row['featured']) ? 0 : 1;
        $this->media->update($id, [
            'featured'         => $next,
            'carousel_enabled' => 0,
            'sort_order'       => $next === 1 ? 1 : (int) ($row['sort_order'] ?? 0),
        ]);
        $this->audit->log($actorId, 'knowledge.media.toggle_featured', 'knowledge_media', (string) ($row['type'] ?? 'media'), $id, ['featured' => $next]);
        return redirect()->back()->with('success', $next === 1 ? 'Media dijadikan Unggulan galeri.' : 'Status Unggulan media dimatikan.');
    }

    public function deleteMedia(int $id)
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->media->find($id)) {
            return redirect()->back()->with('error', 'Media tidak ditemukan.');
        }
        $this->media->delete($id);
        $this->audit->log($actorId, 'knowledge.media.delete', 'knowledge_media', 'media', $id);
        return redirect()->back()->with('success', 'Media dihapus dari Bunga Rampai.');
    }

    // =========================================================================
    // 3. KATEGORI & TAGAR BUNGA RAMPAI (MODAL CRUD RINGKAS)
    // =========================================================================

    public function categories()
    {
        $this->assertAdminOnly();
        $rows = $this->categories->activeFlat();
        $cnts = [];
        $q = $this->db->table('knowledge_article_categories kac')
            ->select('kac.category_id, COUNT(DISTINCT kac.article_id) AS cnt')
            ->join('knowledge_articles ka', 'ka.id = kac.article_id AND ka.deleted_at IS NULL', 'inner')
            ->groupBy('kac.category_id')
            ->get()->getResultArray();
        foreach ($q as $r) {
            $cnts[(int) $r['category_id']] = (int) $r['cnt'];
        }

        // Sertakan juga kategori nonaktif agar dapat di-edit/aktifkan kembali
        $allCats = $this->categories->orderBy('sort_order', 'ASC')->orderBy('name', 'ASC')->findAll();
        foreach ($allCats as &$cat) {
            $cat['content_count'] = $cnts[(int) $cat['id']] ?? 0;
        }
        unset($cat);

        return view('main/workspace/pages/admin/knowledge/categories', array_merge(
            $this->baseViewData('Kategori Bunga Rampai', [
                ['label' => 'Bunga Rampai', 'url' => route_to('workspace.admin.knowledge')],
                ['label' => 'Kategori', 'url' => ''],
            ]),
            ['categories' => $allCats, 'flatOptions' => $rows]
        ));
    }

    public function saveCategory()
    {
        $actorId  = $this->assertAdminOnly();
        $id       = (int) $this->request->getPost('id');
        $isEdit   = $id > 0;
        $existing = $isEdit ? $this->categories->find($id) : null;
        if ($isEdit && ! $existing) {
            return redirect()->back()->with('error', 'Kategori tidak ditemukan.');
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama kategori wajib diisi.');
        }

        $rawSlug = trim((string) $this->request->getPost('slug'));
        $slug    = url_title($rawSlug !== '' ? $rawSlug : $name, '-', true);
        if ($slug === '') {
            $slug = 'kategori-' . time();
        }
        $base = $slug;
        $i    = 1;
        while ($this->categories->where('slug', $slug)->where('id !=', $id)->countAllResults() > 0) {
            $slug = $base . '-' . (++$i);
        }

        $parentId = (int) $this->request->getPost('parent_id');
        if ($isEdit && $parentId === $id) {
            $parentId = 0;
        }

        $payload = [
            'parent_id'   => $parentId > 0 ? $parentId : null,
            'name'        => $name,
            'slug'        => $slug,
            'description' => trim((string) $this->request->getPost('description')),
            'sort_order'  => max(0, (int) ($this->request->getPost('sort_order') ?: 0)),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ];

        if ($isEdit) {
            $this->categories->update($id, $payload);
            $catId = $id;
        } else {
            $catId = (int) $this->categories->insert($payload, true);
        }

        $this->audit->log($actorId, $isEdit ? 'knowledge.category.update' : 'knowledge.category.create', 'knowledge_categories', 'category', $catId, ['slug' => $slug]);
        return redirect()->to(route_to('workspace.admin.knowledge.categories'))->with('success', 'Kategori Bunga Rampai disimpan.');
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
        $this->audit->log($actorId, 'knowledge.category.toggle', 'knowledge_categories', 'category', $id, ['is_active' => $next]);
        return redirect()->back()->with('success', 'Status kategori diperbarui.');
    }

    public function deleteCategory(int $id)
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->categories->find($id)) {
            return redirect()->back()->with('error', 'Kategori tidak ditemukan.');
        }
        $this->db->table('knowledge_article_categories')->where('category_id', $id)->delete();
        $this->db->table('knowledge_categories')->where('parent_id', $id)->update(['parent_id' => null]);
        $this->categories->delete($id);
        $this->audit->log($actorId, 'knowledge.category.delete', 'knowledge_categories', 'category', $id);
        return redirect()->back()->with('success', 'Kategori Bunga Rampai dihapus.');
    }

    public function tags()
    {
        $this->assertAdminOnly();
        $tags = $this->tags->orderBy('name', 'ASC')->findAll();
        $cnts = [];
        $q = $this->db->table('knowledge_article_tags kat')
            ->select('kat.tag_id, COUNT(DISTINCT kat.article_id) AS cnt')
            ->join('knowledge_articles ka', 'ka.id = kat.article_id AND ka.deleted_at IS NULL', 'inner')
            ->groupBy('kat.tag_id')
            ->get()->getResultArray();
        foreach ($q as $r) {
            $cnts[(int) $r['tag_id']] = (int) $r['cnt'];
        }
        foreach ($tags as &$t) {
            $t['usage_count'] = $cnts[(int) $t['id']] ?? 0;
        }
        unset($t);

        return view('main/workspace/pages/admin/knowledge/tags', array_merge(
            $this->baseViewData('Tagar & Topik Bunga Rampai', [
                ['label' => 'Bunga Rampai', 'url' => route_to('workspace.admin.knowledge')],
                ['label' => 'Tagar', 'url' => ''],
            ]),
            ['tags' => $tags]
        ));
    }

    public function saveTag()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;
        if ($isEdit && ! $this->tags->find($id)) {
            return redirect()->back()->with('error', 'Tag tidak ditemukan.');
        }

        $name = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama tagar wajib diisi.');
        }

        $slug = url_title($name, '-', true);
        if ($slug === '') {
            $slug = 'tag-' . time();
        }
        $base = $slug;
        $i    = 1;
        while ($this->tags->where('slug', $slug)->where('id !=', $id)->countAllResults() > 0) {
            $slug = $base . '-' . (++$i);
        }

        if ($isEdit) {
            $this->tags->update($id, ['name' => $name, 'slug' => $slug]);
            $tagId = $id;
        } else {
            $tagId = (int) $this->tags->insert(['name' => $name, 'slug' => $slug], true);
        }

        $this->audit->log($actorId, $isEdit ? 'knowledge.tag.update' : 'knowledge.tag.create', 'knowledge_tags', 'tag', $tagId, ['slug' => $slug]);
        return redirect()->to(route_to('workspace.admin.knowledge.tags'))->with('success', 'Tagar Bunga Rampai disimpan.');
    }

    public function deleteTag(int $id)
    {
        $actorId = $this->assertAdminOnly();
        if (! $this->tags->find($id)) {
            return redirect()->back()->with('error', 'Tagar tidak ditemukan.');
        }
        $this->db->table('knowledge_article_tags')->where('tag_id', $id)->delete();
        $this->tags->delete($id);
        $this->audit->log($actorId, 'knowledge.tag.delete', 'knowledge_tags', 'tag', $id);
        return redirect()->back()->with('success', 'Tagar dihapus.');
    }

    // =========================================================================
    // HELPER UPLOAD FILE ASSET BUNGA RAMPAI
    // =========================================================================

    private function storeKnowledgeFile(UploadedFile $file, string $resourceType, int $uploaderId): ?int
    {
        $dir = WRITEPATH . 'uploads/knowledge';
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true)) {
            return null;
        }
        $storedName = $file->getRandomName();
        if (! $file->move($dir, $storedName)) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $this->db->table('file_assets')->insert([
            'disk'             => 'local',
            'path'             => 'uploads/knowledge/' . $storedName,
            'original_name'    => $file->getClientName() ?: $storedName,
            'stored_name'      => $storedName,
            'extension'        => $file->getClientExtension() ?: 'bin',
            'mime_type'        => $file->getClientMimeType() ?: 'application/octet-stream',
            'size_bytes'       => (int) ($file->getSize() ?: 0),
            'visibility'       => 'public',
            'lifecycle_status' => 'available',
            'resource_type'    => $resourceType,
            'uploaded_by'      => $uploaderId ?: null,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        return (int) $this->db->insertID();
    }
}
