<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Models\Communication\NewsCategoryModel;
use App\Models\Communication\NewsModel;
use App\Services\AuditService;
use App\Services\Communication\CommunicationService;
use CodeIgniter\Database\ConnectionInterface;

/**
 * Manajemen Berita & Kategori PBJ Terpadu di Workspace (Admin & Super Admin Only).
 */
class AdminNewsController extends BaseController
{
    private ConnectionInterface $db;
    private AuditService $audit;
    private CommunicationService $comm;
    private NewsModel $news;
    private NewsCategoryModel $categories;

    public function __construct()
    {
        $this->db         = db_connect();
        $this->audit      = new AuditService();
        $this->comm       = new CommunicationService();
        $this->news       = new NewsModel();
        $this->categories = new NewsCategoryModel();
    }

    private function assertAdminOnly(): int
    {
        if (session()->get('isLoggedIn') !== true) {
            throw new \CodeIgniter\HTTP\Exceptions\RedirectException(
                redirect()->to(site_url('dashboard/masuk'))->with('error', 'Silakan masuk terlebih dahulu.')
            );
        }
        $userId = (int) session()->get('user_id');
        $auth   = new \App\Services\Identity\AuthorizationService();
        if ($userId < 1 || ! $auth->canAccessWorkspaceModule('news')) {
            throw new \CodeIgniter\HTTP\Exceptions\RedirectException(
                redirect()->to(site_url('workspace'))->with('error', 'Akses ditolak: Modul Kelola Berita hanya untuk Administrator atau Admin Berita.')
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
            'breadcrumbTail'  => array_merge(
                [
                    ['label' => $rootLabel, 'url' => $rootUrl],
                    ['label' => 'Berita PBJ', 'url' => route_to('workspace.admin.news')],
                ],
                $breadcrumbTail
            ),
            'userName' => (string) (session()->get('name') ?: session()->get('username') ?: 'Administrator'),
        ];
    }

    // =========================================================================
    // 1. DAFTAR BERITA, SUMMARY & DETEKSI ANOMALI
    // =========================================================================
    public function index()
    {
        $this->assertAdminOnly();

        $items = $this->db->table('news n')
            ->select('n.*, nc.name AS category_name, nc.slug AS category_slug,
                      COALESCE(u.name, u.username, "Redaksi Begawi") AS author_name,
                      fa.path AS cover_path')
            ->join('news_categories nc', 'nc.id = n.category_id', 'left')
            ->join('users u', 'u.id = n.author_id', 'left')
            ->join('file_assets fa', 'fa.id = n.cover_file_id AND fa.deleted_at IS NULL', 'left')
            ->where('n.deleted_at IS NULL')
            ->orderBy('n.is_featured', 'DESC')
            ->orderBy('CASE WHEN n.is_featured = 1 THEN COALESCE(n.carousel_order, 999999) ELSE 999999 END', 'ASC', false)
            ->orderBy('COALESCE(n.published_at, n.created_at)', 'DESC', false)
            ->orderBy('n.id', 'DESC')
            ->get()->getResultArray();

        $summary = [
            'total'       => count($items),
            'published'   => 0,
            'draft'       => 0,
            'in_review'   => 0,
            'featured'    => 0,
            'carousel'    => 0,
            'total_views' => 0,
            'categories'  => (int) $this->db->table('news_categories')->where('is_active', 1)->countAllResults(),
        ];
        $anomalies = [
            'missing_cover'    => 0,
            'missing_category' => 0,
            'pub_no_date'      => 0,
            'carousel_no_ord'  => 0,
        ];

        foreach ($items as $row) {
            $ws = (string) ($row['workflow_status'] ?? 'draft');
            if ($ws === 'published') {
                $summary['published']++;
                if (empty($row['published_at'])) {
                    $anomalies['pub_no_date']++;
                }
            } elseif (in_array($ws, ['in_review', 'submitted'], true)) {
                $summary['in_review']++;
            } else {
                $summary['draft']++;
            }
            if (! empty($row['is_featured'])) {
                $summary['featured']++;
            }
            if (! empty($row['carousel_enabled'])) {
                $summary['carousel']++;
                if (empty($row['carousel_order'])) {
                    $anomalies['carousel_no_ord']++;
                }
            }
            if (empty($row['cover_file_id'])) {
                $anomalies['missing_cover']++;
            }
            if (empty($row['category_id'])) {
                $anomalies['missing_category']++;
            }
            $summary['total_views'] += (int) ($row['view_count'] ?? 0);
        }

        return view('main/workspace/pages/admin/news/index', array_merge(
            $this->baseViewData('Pusat Kelola Berita PBJ'),
            compact('items', 'summary', 'anomalies')
        ));
    }

    public function reconcileIntegrity()
    {
        $actorId = $this->assertAdminOnly();
        $now     = date('Y-m-d H:i:s');
        $fixed   = 0;

        $rows = $this->db->table('news')->where('deleted_at IS NULL')->get()->getResultArray();
        $nextCarouselOrder = 1;
        foreach ($rows as $r) {
            if (! empty($r['carousel_order']) && (int) $r['carousel_order'] >= $nextCarouselOrder) {
                $nextCarouselOrder = (int) $r['carousel_order'] + 1;
            }
        }

        foreach ($rows as $r) {
            $upd = [];
            if (($r['workflow_status'] ?? '') === 'published' && empty($r['published_at'])) {
                $upd['published_at'] = ! empty($r['created_at']) ? $r['created_at'] : $now;
            }
            if (! empty($r['carousel_enabled']) && empty($r['carousel_order'])) {
                $upd['carousel_order'] = $nextCarouselOrder++;
            }
            if (empty($r['visibility'])) {
                $upd['visibility'] = 'public';
            }
            if ($upd !== []) {
                $upd['updated_at'] = $now;
                $this->db->table('news')->where('id', (int) $r['id'])->update($upd);
                $fixed++;
            }
        }

        $this->audit->log($actorId, 'news.integrity.reconcile', 'news', 'system', null, ['fixed' => $fixed]);

        return redirect()->back()->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Rekonsiliasi Berita Selesai',
            'message' => "Berhasil menyelaraskan {$fixed} berita (tanggal terbit, visibilitas &amp; urutan carousel).",
            'badge'   => 'Zero Migration Sync',
        ]);
    }

    // =========================================================================
    // 2. FORM TAMBAH / UBAH BERITA
    // =========================================================================
    public function newsForm(?int $id = null)
    {
        $this->assertAdminOnly();
        $item = null;
        if ($id !== null && $id > 0) {
            $item = $this->news->detail($id);
            if (! $item) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Berita tidak ditemukan.');
            }
        }
        $categories = $this->categories->where('is_active', 1)->orderBy('name', 'ASC')->findAll();

        return view('main/workspace/pages/admin/news/form', array_merge(
            $this->baseViewData($item ? 'Ubah Berita' : 'Tulis Berita Baru', [
                ['label' => $item ? 'Ubah #' . $id : 'Tulis Berita', 'url' => ''],
            ]),
            compact('item', 'categories')
        ));
    }

    public function saveNews()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;

        if (! $this->validate(['title' => 'required|max_length[255]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $coverFile = $this->request->getFile('cover_image');
        if ($coverFile && $coverFile->isValid() && ! $coverFile->hasMoved()) {
            $mime = strtolower((string) $coverFile->getMimeType());
            if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'], true)) {
                return redirect()->back()->withInput()->with('error', 'Format gambar cover harus JPG, PNG, atau WEBP.');
            }
            if ($coverFile->getSize() > 5242880) {
                return redirect()->back()->withInput()->with('error', 'Ukuran gambar cover maksimal 5 MB.');
            }
        } else {
            $coverFile = null;
        }

        $post                    = $this->request->getPost();
        $post['cover_file']      = $coverFile;
        $post['is_featured']     = $this->request->getPost('is_featured') ? 1 : 0;
        $post['carousel_enabled'] = $this->request->getPost('carousel_enabled') ? 1 : 0;
        $post['remove_cover']    = $this->request->getPost('remove_cover') ? 1 : 0;
        $post['workflow_status'] = in_array((string) $this->request->getPost('workflow_status'), ['draft', 'in_review', 'published', 'archived'], true)
            ? (string) $this->request->getPost('workflow_status')
            : 'draft';
        $post['visibility'] = in_array((string) $this->request->getPost('visibility'), ['public', 'internal'], true)
            ? (string) $this->request->getPost('visibility')
            : 'public';

        try {
            if ($isEdit) {
                $ok = $this->comm->updateNews($id, $post, $actorId);
                if (! $ok) {
                    return redirect()->back()->withInput()->with('error', 'Berita tidak ditemukan atau gagal diperbarui.');
                }
            } else {
                $this->comm->createNews($post, $actorId);
            }

            return redirect()->to(route_to('workspace.admin.news'))->with('ws_status_modal', [
                'type'    => 'success',
                'title'   => $isEdit ? 'Berita Diperbarui' : 'Berita Baru Tersimpan',
                'message' => 'Artikel berita "' . esc($post['title']) . '" berhasil disimpan dan langsung tersinkron ke Portal Berita.',
                'badge'   => strtoupper($post['workflow_status']),
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', 'Gagal menyimpan berita: ' . $e->getMessage());
        }
    }

    public function toggleStatus(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->news->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Berita tidak ditemukan.');
        }

        $next = ($row['workflow_status'] ?? '') === 'published' ? 'draft' : 'published';
        $upd  = [
            'workflow_status' => $next,
            'updated_at'      => date('Y-m-d H:i:s'),
        ];
        if ($next === 'published' && empty($row['published_at'])) {
            $upd['published_at'] = date('Y-m-d H:i:s');
            $upd['published_by'] = $actorId;
        }

        $this->db->table('news')->where('id', $id)->update($upd);
        $this->audit->log($actorId, 'news.toggle_status', 'news', 'news', $id, ['status' => $next]);

        return redirect()->back()->with('success', 'Status publikasi berita diubah menjadi ' . strtoupper($next) . '.');
    }

    public function toggleSpotlight(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->news->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Berita tidak ditemukan.');
        }

        $next = ! empty($row['is_featured']) ? 0 : 1;
        $this->db->table('news')->where('id', $id)->update([
            'is_featured'      => $next,
            'carousel_enabled' => $next,
            'updated_at'       => date('Y-m-d H:i:s'),
        ]);
        $this->audit->log($actorId, 'news.toggle_spotlight', 'news', 'news', $id, ['is_featured' => $next]);

        return redirect()->back()->with('success', $next ? 'Berita ditetapkan sebagai Berita Unggulan & Hero Carousel.' : 'Berita dilepas dari sorotan utama.');
    }

    public function deleteNews(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $this->comm->deleteNews($id, $actorId);
        return redirect()->to(route_to('workspace.admin.news'))->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Berita Dihapus',
            'message' => 'Artikel berita berhasil dihapus (soft-delete).',
            'badge'   => 'Terarsip',
        ]);
    }

    // =========================================================================
    // 3. KELOLA KATEGORI BERITA
    // =========================================================================
    public function categories()
    {
        $this->assertAdminOnly();
        $items = $this->categories->listAllWithCount();

        return view('main/workspace/pages/admin/news/categories', array_merge(
            $this->baseViewData('Kategori Berita PBJ', [['label' => 'Kategori', 'url' => '']]),
            ['categories' => $items]
        ));
    }

    public function saveCategory()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $name    = trim((string) $this->request->getPost('name'));
        if ($name === '') {
            return redirect()->back()->with('error', 'Nama kategori berita wajib diisi.');
        }

        $payload = [
            'name'        => $name,
            'slug'        => trim((string) $this->request->getPost('slug')),
            'description' => trim((string) $this->request->getPost('description')),
            'is_active'   => $this->request->getPost('is_active') ? 1 : 0,
        ];

        try {
            if ($id > 0) {
                $this->comm->updateCategory($id, $payload, $actorId);
            } else {
                $this->comm->createCategory($payload, $actorId);
            }
            return redirect()->to(route_to('workspace.admin.news.categories'))->with('ws_status_modal', [
                'type'    => 'success',
                'title'   => $id > 0 ? 'Kategori Diperbarui' : 'Kategori Ditambahkan',
                'message' => "Kategori berita \"{$name}\" berhasil disimpan.",
                'badge'   => 'Kategori PBJ',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal menyimpan kategori: ' . $e->getMessage());
        }
    }

    public function toggleCategory(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->categories->find($id);
        if ($row) {
            $next = ! empty($row['is_active']) ? 0 : 1;
            $this->categories->update($id, ['is_active' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
            $this->audit->log($actorId, 'news_category.toggle', 'news_categories', 'news_category', $id, ['is_active' => $next]);
        }
        return redirect()->to(route_to('workspace.admin.news.categories'))->with('success', 'Status kategori diperbarui.');
    }

    public function deleteCategory(int $id)
    {
        $actorId = $this->assertAdminOnly();
        try {
            $this->comm->deleteCategory($id, $actorId);
            return redirect()->to(route_to('workspace.admin.news.categories'))->with('success', 'Kategori berita berhasil dihapus.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
