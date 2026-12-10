<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Models\Learning\CourseModel;
use App\Models\Learning\LearningClassModel;
use App\Models\Learning\ProgramModel;
use App\Services\AuditService;
use App\Services\Learning\QuizQuestionImportService;
use CodeIgniter\Database\ConnectionInterface;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Manajemen Arena Belajar Terpadu di Workspace (Admin & Super Admin Only).
 * Mencakup Program, Course, Kelas/Batch, Materi (Modul & Lesson), Quiz & Bank Soal,
 * Tugas & Penilaian, Enrollment Peserta, Penugasan Trainer, serta Rekonsiliasi Data.
 */
class AdminLearningController extends BaseController
{
    private ConnectionInterface $db;
    private AuditService $audit;

    public function __construct()
    {
        $this->db    = db_connect();
        $this->audit = new AuditService();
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
        if ($userId < 1 || ! $auth->canAccessWorkspaceModule('learning')) {
            throw new \CodeIgniter\HTTP\Exceptions\RedirectException(
                redirect()->to(site_url('workspace'))->with('error', 'Akses ditolak: Modul Kelola Arena Belajar hanya untuk Administrator atau Admin Arena Belajar.')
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
                    ['label' => 'Arena Belajar', 'url' => route_to('workspace.admin.learning')],
                ],
                $breadcrumbTail
            ),
            'userName' => (string) (session()->get('name') ?: session()->get('username') ?: $auth->resolveWorkspaceRoleLabel()),
        ];
    }

    private function makeUniqueSlug(string $table, string $sourceText, ?int $ignoreId = null): string
    {
        $base = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', trim($sourceText)), '-'));
        if ($base === '') {
            $base = $table . '-' . date('YmdHis');
        }
        $slug    = $base;
        $counter = 2;
        while (true) {
            $b = $this->db->table($table)->where('slug', $slug);
            if ($ignoreId !== null && $ignoreId > 0) {
                $b->where('id !=', $ignoreId);
            }
            if ($b->countAllResults() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $counter++;
        }
    }

    private function storeCoverImage(?UploadedFile $file, string $subFolder, string $resourceType, int $actorId): array
    {
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return ['url' => null, 'file_id' => null, 'error' => null];
        }
        $mime    = strtolower((string) $file->getMimeType());
        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg'];
        if (! in_array($mime, $allowed, true)) {
            return ['url' => null, 'file_id' => null, 'error' => 'Format gambar sampul harus JPG, PNG, atau WEBP.'];
        }
        if ($file->getSize() > 3145728) {
            return ['url' => null, 'file_id' => null, 'error' => 'Ukuran gambar sampul maksimal 3 MB.'];
        }
        $targetDir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'learning' . DIRECTORY_SEPARATOR . $subFolder;
        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }
        $storedName = $file->getRandomName();
        if (! $file->move($targetDir, $storedName)) {
            return ['url' => null, 'file_id' => null, 'error' => 'Gagal menyimpan file gambar ke server.'];
        }
        $relPath = 'uploads/learning/' . $subFolder . '/' . $storedName;
        $now     = date('Y-m-d H:i:s');
        $this->db->table('file_assets')->insert([
            'disk'             => 'local',
            'path'             => $relPath,
            'original_name'    => $file->getClientName() ?: $storedName,
            'stored_name'      => $storedName,
            'extension'        => strtolower($file->getClientExtension() ?: 'png'),
            'mime_type'        => $mime,
            'size_bytes'       => (int) ($file->getSize() ?: 0),
            'visibility'       => 'public',
            'lifecycle_status' => 'available',
            'resource_type'    => $resourceType,
            'resource_id'      => null,
            'uploaded_by'      => $actorId,
            'available_at'     => $now,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);
        return ['url' => $relPath, 'file_id' => (int) $this->db->insertID(), 'error' => null];
    }

    private function listExistingCoverFiles(string $subFolder): array
    {
        $dir = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'learning' . DIRECTORY_SEPARATOR . $subFolder;
        if (! is_dir($dir)) {
            return [];
        }
        $files = @scandir($dir) ?: [];
        $relList = [];
        foreach ($files as $fn) {
            if ($fn === '.' || $fn === '..' || str_starts_with($fn, '.')) {
                continue;
            }
            $ext = strtolower(pathinfo($fn, PATHINFO_EXTENSION));
            if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                continue;
            }
            $full = $dir . DIRECTORY_SEPARATOR . $fn;
            if (! is_file($full) || filesize($full) < 100) {
                continue;
            }
            $relList[] = 'uploads/learning/' . $subFolder . '/' . $fn;
        }
        rsort($relList);
        if ($relList === []) {
            return [];
        }
        $assetMap = [];
        $rows = $this->db->table('file_assets')->select('id, path')->whereIn('path', $relList)->where('deleted_at IS NULL')->get()->getResultArray();
        foreach ($rows as $r) {
            $assetMap[(string) $r['path']] = (int) $r['id'];
        }
        $out = [];
        foreach (array_slice($relList, 0, 24) as $rel) {
            $out[] = [
                'rel_path' => $rel,
                'filename' => basename($rel),
                'file_id'  => $assetMap[$rel] ?? null,
                'url'      => base_url($rel),
            ];
        }
        return $out;
    }

    private function resolveCoverSelection(?UploadedFile $file, string $subFolder, string $resourceType, int $actorId, ?array $existing): array
    {
        $upload = $this->storeCoverImage($file, $subFolder, $resourceType, $actorId);
        if ($upload['error'] !== null) {
            return ['cover_url' => null, 'cover_file_id' => null, 'error' => $upload['error']];
        }
        if ($upload['url'] !== null) {
            return ['cover_url' => $upload['url'], 'cover_file_id' => $upload['file_id'], 'error' => null];
        }
        if ($this->request->getPost('remove_cover') === '1') {
            return ['cover_url' => null, 'cover_file_id' => null, 'error' => null];
        }

        $posted = trim((string) $this->request->getPost('cover_url'));
        if ($posted === '') {
            return [
                'cover_url'     => $existing['cover_url'] ?? null,
                'cover_file_id' => $existing['cover_file_id'] ?? null,
                'error'         => null,
            ];
        }

        $baseUrlHost = rtrim(base_url('/'), '/') . '/';
        if (str_starts_with($posted, $baseUrlHost)) {
            $posted = substr($posted, strlen($baseUrlHost));
        }

        if (preg_match('#^(?:https?://[^/]+/)?(?:index\.php/)?file/(\d+)$#', ltrim($posted, '/'), $m)) {
            $fid   = (int) $m[1];
            $asset = $this->db->table('file_assets')->where('id', $fid)->where('deleted_at IS NULL')->get()->getRowArray();
            return [
                'cover_url'     => ($asset && ! empty($asset['path'])) ? (string) $asset['path'] : ('index.php/file/' . $fid),
                'cover_file_id' => $asset ? $fid : null,
                'error'         => null,
            ];
        }

        $cleanRel = str_starts_with($posted, 'http://') || str_starts_with($posted, 'https://') ? $posted : ltrim($posted, '/');
        if ($cleanRel === ($existing['cover_url'] ?? '') && ! empty($existing['cover_file_id'])) {
            return ['cover_url' => $cleanRel, 'cover_file_id' => (int) $existing['cover_file_id'], 'error' => null];
        }

        $fileId = null;
        if (! str_starts_with($cleanRel, 'http')) {
            $asset = $this->db->table('file_assets')->select('id')->where('path', $cleanRel)->where('deleted_at IS NULL')->get()->getRowArray();
            if ($asset) {
                $fileId = (int) $asset['id'];
            } else {
                $phys = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $cleanRel);
                if (is_file($phys)) {
                    $now  = date('Y-m-d H:i:s');
                    $mime = @mime_content_type($phys) ?: 'image/png';
                    $this->db->table('file_assets')->insert([
                        'disk'             => 'local',
                        'path'             => $cleanRel,
                        'original_name'    => basename($phys),
                        'stored_name'      => basename($phys),
                        'extension'        => strtolower(pathinfo($phys, PATHINFO_EXTENSION) ?: 'png'),
                        'mime_type'        => $mime,
                        'size_bytes'       => (int) (@filesize($phys) ?: 0),
                        'visibility'       => 'public',
                        'lifecycle_status' => 'available',
                        'resource_type'    => $resourceType,
                        'resource_id'      => $existing ? (int) $existing['id'] : null,
                        'uploaded_by'      => $actorId,
                        'available_at'     => $now,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                    $fileId = (int) $this->db->insertID();
                }
            }
        }

        return ['cover_url' => $cleanRel, 'cover_file_id' => $fileId, 'error' => null];
    }

    // =========================================================================
    // 1. HUB RINGKASAN & INTEGRITAS ARENA BELAJAR
    // =========================================================================
    public function index()
    {
        $this->assertAdminOnly();

        $summary = [
            'programs_total'     => (int) $this->db->table('programs')->where('deleted_at IS NULL')->countAllResults(),
            'programs_published' => (int) $this->db->table('programs')->where('deleted_at IS NULL')->where('status', 'published')->countAllResults(),
            'courses_total'      => (int) $this->db->table('courses')->where('deleted_at IS NULL')->countAllResults(),
            'courses_published'  => (int) $this->db->table('courses')->where('deleted_at IS NULL')->where('status', 'published')->countAllResults(),
            'classes_total'      => (int) $this->db->table('learning_classes')->where('deleted_at IS NULL')->countAllResults(),
            'classes_active'     => (int) $this->db->table('learning_classes')->where('deleted_at IS NULL')->whereIn('status', ['scheduled', 'active', 'open', 'published', 'ongoing'])->countAllResults(),
            'enrollments_total'  => (int) $this->db->table('enrollments')->whereIn('status', ['active', 'completed', 'pending'])->countAllResults(),
            'modules_total'      => (int) $this->db->table('learning_modules')->countAllResults(),
            'lessons_total'      => (int) $this->db->table('lessons')->countAllResults(),
            'quizzes_total'      => (int) $this->db->table('quizzes')->countAllResults(),
            'assignments_total'  => (int) $this->db->table('assignments')->countAllResults(),
            'trainers_active'    => (int) $this->db->table('class_trainers')->where('status', 'active')->countAllResults(),
        ];

        $anomalies = [
            'missing_reg_window' => (int) $this->db->table('learning_classes')->where('deleted_at IS NULL')->groupStart()->where('registration_open_at IS NULL')->orWhere('registration_close_at IS NULL')->groupEnd()->countAllResults(),
            'classes_no_trainer' => (int) $this->db->query("SELECT COUNT(*) c FROM learning_classes lc WHERE lc.deleted_at IS NULL AND NOT EXISTS (SELECT 1 FROM class_trainers ct WHERE ct.class_id = lc.id AND ct.status = 'active')")->getRowArray()['c'],
            'quizzes_no_q'       => (int) $this->db->query("SELECT COUNT(*) c FROM quizzes q LEFT JOIN quiz_questions qq ON qq.quiz_id = q.id WHERE qq.id IS NULL")->getRowArray()['c'],
        ];

        $recentClasses = $this->db->table('learning_classes lc')
            ->select('lc.*, c.title AS course_title,
                      (SELECT COUNT(*) FROM enrollments e WHERE e.class_id = lc.id AND e.status IN ("pending","active","completed")) AS student_count,
                      (SELECT COUNT(*) FROM class_trainers ct WHERE ct.class_id = lc.id AND ct.status = "active") AS trainer_count')
            ->join('courses c', 'c.id = lc.course_id', 'left')
            ->where('lc.deleted_at IS NULL')
            ->orderBy('lc.created_at', 'DESC')
            ->limit(8)
            ->get()->getResultArray();

        return view('main/workspace/pages/admin/learning/index', array_merge(
            $this->baseViewData('Hub Kelola Arena Belajar'),
            compact('summary', 'anomalies', 'recentClasses')
        ));
    }

    public function reconcileIntegrity()
    {
        $actorId = $this->assertAdminOnly();
        $now     = date('Y-m-d H:i:s');
        $fixed   = 0;

        foreach (['programs', 'courses', 'learning_classes'] as $tbl) {
            $rows = $this->db->table($tbl)->where('deleted_at IS NULL')->get()->getResultArray();
            foreach ($rows as $row) {
                $upd = [];
                if ($tbl === 'learning_classes') {
                    if (empty($row['registration_open_at'])) {
                        $upd['registration_open_at'] = ! empty($row['created_at']) ? $row['created_at'] : $now;
                    }
                    if (empty($row['registration_close_at'])) {
                        $upd['registration_close_at'] = ! empty($row['end_at']) ? $row['end_at'] : (! empty($row['start_at']) ? $row['start_at'] : date('Y-m-d 23:59:59', strtotime('+14 days')));
                    }
                }
                if (empty($row['cover_url']) && ! empty($row['cover_file_id'])) {
                    $fa = $this->db->table('file_assets')->select('path')->where('id', (int) $row['cover_file_id'])->get()->getRowArray();
                    if ($fa && ! empty($fa['path'])) {
                        $upd['cover_url'] = $fa['path'];
                    }
                } elseif (! empty($row['cover_url']) && empty($row['cover_file_id']) && ! str_starts_with((string) $row['cover_url'], 'http')) {
                    $relPath = ltrim((string) $row['cover_url'], '/');
                    $fa      = $this->db->table('file_assets')->select('id')->where('path', $relPath)->where('deleted_at IS NULL')->get()->getRowArray();
                    if ($fa) {
                        $upd['cover_file_id'] = (int) $fa['id'];
                    } else {
                        $phys = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relPath);
                        if (is_file($phys)) {
                            $mime = @mime_content_type($phys) ?: 'image/png';
                            $this->db->table('file_assets')->insert([
                                'owner_user_id'    => $actorId,
                                'visibility'       => 'public',
                                'storage_driver'   => 'local',
                                'path'             => $relPath,
                                'original_name'    => basename($relPath),
                                'mime_type'        => $mime,
                                'size_bytes'       => (int) @filesize($phys),
                                'lifecycle_status' => 'available',
                                'created_at'       => $now,
                                'updated_at'       => $now,
                            ]);
                            $upd['cover_file_id'] = (int) $this->db->insertID();
                        }
                    }
                }
                if ($upd !== []) {
                    $upd['updated_at'] = $now;
                    $this->db->table($tbl)->where('id', (int) $row['id'])->update($upd);
                    $fixed++;
                }
            }
        }

        $this->audit->log($actorId, 'learning.integrity.reconcile', 'learning_classes', 'system', null, ['fixed' => $fixed]);

        return redirect()->back()->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Rekonsiliasi Arena Belajar Selesai',
            'message' => "Berhasil menyelaraskan {$fixed} kelas dengan jendela pendaftaran dan metadata cover lengkap.",
            'badge'   => 'Zero Migration Sync',
        ]);
    }

    // =========================================================================
    // 2. KELOLA PROGRAM PEMBELAJARAN (programs)
    // =========================================================================
    public function programs()
    {
        $this->assertAdminOnly();
        $programs = $this->db->table('programs p')
            ->select('p.*,
                      (SELECT COUNT(*) FROM courses c WHERE c.program_id = p.id AND c.deleted_at IS NULL) AS course_count,
                      (SELECT COUNT(*) FROM learning_classes lc JOIN courses c ON c.id = lc.course_id WHERE c.program_id = p.id AND c.deleted_at IS NULL AND lc.deleted_at IS NULL) AS class_count')
            ->where('p.deleted_at IS NULL')
            ->orderBy('p.featured', 'DESC')
            ->orderBy('p.created_at', 'DESC')
            ->get()->getResultArray();

        return view('main/workspace/pages/admin/learning/programs', array_merge(
            $this->baseViewData('Kelola Program Pembelajaran', [['label' => 'Program', 'url' => '']]),
            ['programs' => $programs]
        ));
    }

    public function programForm(?int $id = null)
    {
        $this->assertAdminOnly();
        $program = null;
        if ($id !== null && $id > 0) {
            $program = $this->db->table('programs')->where('id', $id)->where('deleted_at IS NULL')->get()->getRowArray();
            if (! $program) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Program tidak ditemukan.');
            }
        }
        return view('main/workspace/pages/admin/learning/program_form', array_merge(
            $this->baseViewData($program ? 'Ubah Program' : 'Tambah Program Baru', [
                ['label' => 'Program', 'url' => route_to('workspace.admin.learning.programs')],
                ['label' => $program ? 'Ubah #' . $id : 'Tambah', 'url' => ''],
            ]),
            [
                'program'        => $program,
                'existingCovers' => $this->listExistingCoverFiles('programs'),
            ]
        ));
    }

    public function saveProgram()
    {
        $actorId = $this->assertAdminOnly();
        $id      = (int) $this->request->getPost('id');
        $isEdit  = $id > 0;
        $existing = $isEdit ? $this->db->table('programs')->where('id', $id)->where('deleted_at IS NULL')->get()->getRowArray() : null;
        if ($isEdit && ! $existing) {
            return redirect()->to(route_to('workspace.admin.learning.programs'))->with('error', 'Program tidak ditemukan.');
        }

        if (! $this->validate(['title' => 'required|max_length[255]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $cover = $this->resolveCoverSelection($this->request->getFile('cover_image'), 'programs', 'program_cover', $actorId, $existing);
        if ($cover['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $cover['error']);
        }

        $title      = trim((string) $this->request->getPost('title'));
        $rawSlug    = trim((string) $this->request->getPost('slug'));
        $slug       = $this->makeUniqueSlug('programs', $rawSlug !== '' ? $rawSlug : $title, $isEdit ? $id : null);
        $status     = in_array((string) $this->request->getPost('status'), ['draft', 'published', 'archived'], true) ? (string) $this->request->getPost('status') : 'draft';
        $visibility = in_array((string) $this->request->getPost('visibility'), ['public', 'internal'], true) ? (string) $this->request->getPost('visibility') : 'public';
        $now        = date('Y-m-d H:i:s');

        $data = [
            'title'               => $title,
            'slug'                => $slug,
            'summary'             => trim((string) $this->request->getPost('summary')) ?: null,
            'description'         => trim((string) $this->request->getPost('description')) ?: null,
            'target_audience'     => trim((string) $this->request->getPost('target_audience')) ?: null,
            'prerequisites'       => trim((string) $this->request->getPost('prerequisites')) ?: null,
            'learning_objectives' => trim((string) $this->request->getPost('learning_objectives')) ?: null,
            'status'              => $status,
            'visibility'          => $visibility,
            'featured'            => $this->request->getPost('featured') ? 1 : 0,
            'cover_url'           => $cover['cover_url'],
            'cover_file_id'       => $cover['cover_file_id'],
            'updated_by'          => $actorId,
            'updated_at'          => $now,
        ];
        if ($status === 'published' && empty($existing['published_at'])) {
            $data['published_by'] = $actorId;
            $data['published_at'] = $now;
        }

        if ($isEdit) {
            $this->db->table('programs')->where('id', $id)->update($data);
            $this->audit->log($actorId, 'learning.program.update', 'programs', 'program', $id);
        } else {
            $data['created_by'] = $actorId;
            $data['created_at'] = $now;
            $this->db->table('programs')->insert($data);
            $id = (int) $this->db->insertID();
            $this->audit->log($actorId, 'learning.program.create', 'programs', 'program', $id);
        }

        return redirect()->to(route_to('workspace.admin.learning.programs'))->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => $isEdit ? 'Program Diperbarui' : 'Program Baru Ditambahkan',
            'message' => "Program \"{$title}\" berhasil disimpan dan langsung tersinkron ke Arena Belajar.",
            'badge'   => 'Program PBJ',
        ]);
    }

    public function toggleProgramStatus(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->db->table('programs')->where('id', $id)->where('deleted_at IS NULL')->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Program tidak ditemukan.');
        }
        $next = ($row['status'] ?? '') === 'published' ? 'draft' : 'published';
        $upd  = ['status' => $next, 'updated_by' => $actorId, 'updated_at' => date('Y-m-d H:i:s')];
        if ($next === 'published' && empty($row['published_at'])) {
            $upd['published_by'] = $actorId;
            $upd['published_at'] = date('Y-m-d H:i:s');
        }
        $this->db->table('programs')->where('id', $id)->update($upd);
        $this->audit->log($actorId, 'learning.program.toggle', 'programs', 'program', $id, ['status' => $next]);
        return redirect()->back()->with('success', 'Status program diubah menjadi ' . ucfirst($next) . '.');
    }

    public function deleteProgram(int $id)
    {
        $actorId     = $this->assertAdminOnly();
        $courseCount = (int) $this->db->table('courses')->where('program_id', $id)->where('deleted_at IS NULL')->countAllResults();
        if ($courseCount > 0) {
            return redirect()->back()->with('error', "Tidak dapat menghapus program karena masih memiliki {$courseCount} course aktif.");
        }
        (new ProgramModel())->delete($id);
        $this->audit->log($actorId, 'learning.program.delete', 'programs', 'program', $id);
        return redirect()->to(route_to('workspace.admin.learning.programs'))->with('ws_status_modal', [
            'type' => 'warning', 'title' => 'Program Dihapus', 'message' => 'Data program telah dihapus dari daftar aktif.', 'badge' => 'Program PBJ',
        ]);
    }

    // =========================================================================
    // 3. KELOLA COURSE / KURIKULUM (courses)
    // =========================================================================
    public function courses()
    {
        $this->assertAdminOnly();
        $courses = $this->db->table('courses c')
            ->select('c.*, p.title AS program_title,
                      (SELECT COUNT(*) FROM learning_classes lc WHERE lc.course_id = c.id AND lc.deleted_at IS NULL) AS class_count,
                      (SELECT COUNT(DISTINCT e.user_id) FROM enrollments e JOIN learning_classes lc ON lc.id = e.class_id WHERE lc.course_id = c.id AND lc.deleted_at IS NULL) AS student_count')
            ->join('programs p', 'p.id = c.program_id', 'left')
            ->where('c.deleted_at IS NULL')
            ->orderBy('c.featured', 'DESC')
            ->orderBy('c.created_at', 'DESC')
            ->get()->getResultArray();

        return view('main/workspace/pages/admin/learning/courses', array_merge(
            $this->baseViewData('Kelola Course & Mata Diklat', [['label' => 'Course', 'url' => '']]),
            ['courses' => $courses]
        ));
    }

    public function courseForm(?int $id = null)
    {
        $this->assertAdminOnly();
        $course = null;
        if ($id !== null && $id > 0) {
            $course = $this->db->table('courses')->where('id', $id)->where('deleted_at IS NULL')->get()->getRowArray();
            if (! $course) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Course tidak ditemukan.');
            }
        }
        $programs       = $this->db->table('programs')->where('deleted_at IS NULL')->orderBy('title', 'ASC')->get()->getResultArray();
        $existingCovers = $this->listExistingCoverFiles('courses');

        return view('main/workspace/pages/admin/learning/course_form', array_merge(
            $this->baseViewData($course ? 'Ubah Course' : 'Tambah Course Baru', [
                ['label' => 'Course', 'url' => route_to('workspace.admin.learning.courses')],
                ['label' => $course ? 'Ubah #' . $id : 'Tambah', 'url' => ''],
            ]),
            compact('course', 'programs', 'existingCovers')
        ));
    }

    public function saveCourse()
    {
        $actorId  = $this->assertAdminOnly();
        $id       = (int) $this->request->getPost('id');
        $isEdit   = $id > 0;
        $existing = $isEdit ? $this->db->table('courses')->where('id', $id)->where('deleted_at IS NULL')->get()->getRowArray() : null;
        if ($isEdit && ! $existing) {
            return redirect()->to(route_to('workspace.admin.learning.courses'))->with('error', 'Course tidak ditemukan.');
        }

        if (! $this->validate(['program_id' => 'required|is_natural_no_zero', 'title' => 'required|max_length[255]'])) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $cover = $this->resolveCoverSelection($this->request->getFile('cover_image'), 'courses', 'course_cover', $actorId, $existing);
        if ($cover['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $cover['error']);
        }

        $title      = trim((string) $this->request->getPost('title'));
        $rawSlug    = trim((string) $this->request->getPost('slug'));
        $slug       = $this->makeUniqueSlug('courses', $rawSlug !== '' ? $rawSlug : $title, $isEdit ? $id : null);
        $status     = in_array((string) $this->request->getPost('status'), ['draft', 'published', 'archived'], true) ? (string) $this->request->getPost('status') : 'draft';
        $visibility = in_array((string) $this->request->getPost('visibility'), ['public', 'internal'], true) ? (string) $this->request->getPost('visibility') : 'public';
        $jpPost     = $this->request->getPost('jp');
        $durPost    = $this->request->getPost('duration_minutes');
        $duration   = ($jpPost !== null && $jpPost !== '') ? max(1, (int) $jpPost) * 45 : ($durPost ? max(1, (int) $durPost) : 180);
        $now        = date('Y-m-d H:i:s');

        $data = [
            'program_id'          => (int) $this->request->getPost('program_id'),
            'title'               => $title,
            'slug'                => $slug,
            'summary'             => trim((string) $this->request->getPost('summary')) ?: null,
            'description'         => trim((string) $this->request->getPost('description')) ?: null,
            'target_audience'     => trim((string) $this->request->getPost('target_audience')) ?: null,
            'prerequisites'       => trim((string) $this->request->getPost('prerequisites')) ?: null,
            'learning_objectives' => trim((string) $this->request->getPost('learning_objectives')) ?: null,
            'level'               => trim((string) ($this->request->getPost('level') ?: 'dasar')),
            'duration_minutes'    => $duration,
            'status'              => $status,
            'visibility'          => $visibility,
            'featured'            => $this->request->getPost('featured') ? 1 : 0,
            'cover_url'           => $cover['cover_url'],
            'cover_file_id'       => $cover['cover_file_id'],
            'updated_by'          => $actorId,
            'updated_at'          => $now,
        ];
        if ($status === 'published' && empty($existing['published_at'])) {
            $data['published_by'] = $actorId;
            $data['published_at'] = $now;
        }

        if ($isEdit) {
            $this->db->table('courses')->where('id', $id)->update($data);
            $this->audit->log($actorId, 'learning.course.update', 'courses', 'course', $id);
        } else {
            $data['created_by'] = $actorId;
            $data['created_at'] = $now;
            $this->db->table('courses')->insert($data);
            $id = (int) $this->db->insertID();
            $this->audit->log($actorId, 'learning.course.create', 'courses', 'course', $id);
        }

        return redirect()->to(route_to('workspace.admin.learning.courses'))->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => $isEdit ? 'Course Diperbarui' : 'Course Baru Ditambahkan',
            'message' => "Course \"{$title}\" berhasil disimpan.",
            'badge'   => 'Course PBJ',
        ]);
    }

    public function toggleCourseStatus(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->db->table('courses')->where('id', $id)->where('deleted_at IS NULL')->get()->getRowArray();
        if (! $row) {
            return redirect()->back()->with('error', 'Course tidak ditemukan.');
        }
        $next = ($row['status'] ?? '') === 'published' ? 'draft' : 'published';
        $upd  = ['status' => $next, 'updated_by' => $actorId, 'updated_at' => date('Y-m-d H:i:s')];
        if ($next === 'published' && empty($row['published_at'])) {
            $upd['published_by'] = $actorId;
            $upd['published_at'] = date('Y-m-d H:i:s');
        }
        $this->db->table('courses')->where('id', $id)->update($upd);
        $this->audit->log($actorId, 'learning.course.toggle', 'courses', 'course', $id, ['status' => $next]);
        return redirect()->back()->with('success', 'Status course diubah menjadi ' . ucfirst($next) . '.');
    }

    public function deleteCourse(int $id)
    {
        $actorId    = $this->assertAdminOnly();
        $classCount = (int) $this->db->table('learning_classes')->where('course_id', $id)->where('deleted_at IS NULL')->countAllResults();
        if ($classCount > 0) {
            return redirect()->back()->with('error', "Tidak dapat menghapus course karena masih memiliki {$classCount} kelas aktif.");
        }
        (new CourseModel())->delete($id);
        $this->audit->log($actorId, 'learning.course.delete', 'courses', 'course', $id);
        return redirect()->to(route_to('workspace.admin.learning.courses'))->with('ws_status_modal', [
            'type' => 'warning', 'title' => 'Course Dihapus', 'message' => 'Data course berhasil dihapus dari daftar aktif.', 'badge' => 'Course PBJ',
        ]);
    }

    // =========================================================================
    // 4. KELOLA KELAS & BATCH + STUDIO KURIKULUM ADMIN
    // =========================================================================
    public function classes()
    {
        $this->assertAdminOnly();
        $classes = $this->db->table('learning_classes lc')
            ->select('lc.*, c.title AS course_title,
                      (SELECT GROUP_CONCAT(u.name SEPARATOR ", ") FROM class_trainers ct JOIN users u ON u.id = ct.user_id WHERE ct.class_id = lc.id AND ct.status = "active") AS trainer_names,
                      (SELECT COUNT(*) FROM enrollments e WHERE e.class_id = lc.id AND e.status IN ("pending","active","completed")) AS student_count,
                      (SELECT COUNT(*) FROM learning_modules m WHERE m.class_id = lc.id) AS module_count,
                      (SELECT COUNT(*) FROM quizzes q WHERE q.class_id = lc.id) AS quiz_count,
                      (SELECT COUNT(*) FROM assignments a WHERE a.class_id = lc.id) AS assignment_count')
            ->join('courses c', 'c.id = lc.course_id', 'left')
            ->where('lc.deleted_at IS NULL')
            ->orderBy('lc.featured', 'DESC')
            ->orderBy('COALESCE(lc.start_at, lc.created_at)', 'DESC', false)
            ->orderBy('lc.id', 'DESC')
            ->get()->getResultArray();

        return view('main/workspace/pages/admin/learning/classes', array_merge(
            $this->baseViewData('Kelola Kelas & Batch Pembelajaran', [['label' => 'Kelas & Batch', 'url' => '']]),
            ['classes' => $classes]
        ));
    }

    public function classForm(?int $id = null)
    {
        $this->assertAdminOnly();
        $class  = null;
        $parsed = ['description' => '', 'stages' => default_batch_stages(), 'stages_subtitle' => 'Alur pengerjaan yang harus dilalui oleh peserta selama periode kelas berlangsung:', 'custom_duration_minutes' => null];
        if ($id !== null && $id > 0) {
            $class = $this->db->table('learning_classes')->where('id', $id)->where('deleted_at IS NULL')->get()->getRowArray();
            if (! $class) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kelas tidak ditemukan.');
            }
            $parsed = parse_class_batch_data($class['description'] ?? '');
        }
        $courses = $this->db->table('courses')->where('deleted_at IS NULL')->orderBy('title', 'ASC')->get()->getResultArray();

        return view('main/workspace/pages/admin/learning/class_form', array_merge(
            $this->baseViewData($class ? 'Ubah Kelas / Batch' : 'Buat Kelas / Batch Baru', [
                ['label' => 'Kelas & Batch', 'url' => route_to('workspace.admin.learning.classes')],
                ['label' => $class ? 'Ubah #' . $id : 'Tambah', 'url' => ''],
            ]),
            [
                'class'               => $class,
                'courses'             => $courses,
                'plainDescription'    => $parsed['description'],
                'batchStages'         => $parsed['stages'],
                'batchStagesSubtitle' => $parsed['stages_subtitle'],
                'customDuration'      => $parsed['custom_duration_minutes'],
                'existingCovers'      => $this->listExistingCoverFiles('classes'),
            ]
        ));
    }

    public function saveClass()
    {
        $actorId  = $this->assertAdminOnly();
        $id       = (int) $this->request->getPost('id');
        $isEdit   = $id > 0;
        $existing = $isEdit ? $this->db->table('learning_classes')->where('id', $id)->where('deleted_at IS NULL')->get()->getRowArray() : null;
        if ($isEdit && ! $existing) {
            return redirect()->to(route_to('workspace.admin.learning.classes'))->with('error', 'Kelas tidak ditemukan.');
        }

        $rules = [
            'course_id' => 'required|is_natural_no_zero',
            'code'      => $isEdit ? "required|max_length[64]|is_unique[learning_classes.code,id,{$id}]" : 'required|max_length[64]|is_unique[learning_classes.code]',
            'name'      => 'required|max_length[255]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $parseDt = static function (?string $v): ?string {
            $v = trim((string) $v);
            if ($v === '') {
                return null;
            }
            $ts = strtotime($v);
            return $ts !== false ? date('Y-m-d H:i:s', $ts) : null;
        };

        $regOpen  = $parseDt($this->request->getPost('registration_open_at'));
        $regClose = $parseDt($this->request->getPost('registration_close_at'));
        $startAt  = $parseDt($this->request->getPost('start_at'));
        $endAt    = $parseDt($this->request->getPost('end_at'));

        if ($regOpen && $regClose && strtotime($regClose) < strtotime($regOpen)) {
            return redirect()->back()->withInput()->with('error', 'Tanggal tutup pendaftaran tidak boleh lebih awal dari tanggal buka pendaftaran.');
        }
        if ($startAt && $endAt && strtotime($endAt) < strtotime($startAt)) {
            return redirect()->back()->withInput()->with('error', 'Tanggal selesai kelas tidak boleh lebih awal dari tanggal mulai.');
        }

        $quizW     = (float) ($this->request->getPost('quiz_weight') ?? 40);
        $assignW   = (float) ($this->request->getPost('assignment_weight') ?? 0);
        $postTestW = (float) ($this->request->getPost('post_test_weight') ?? 60);
        if (abs($postTestW - 60.0) > 0.01 || abs(($quizW + $assignW + $postTestW) - 100.0) > 0.01) {
            return redirect()->back()->withInput()->with('error', 'Standar kurikulum PBJ mewajibkan Bobot Post-Test = 60% dan total (Kuis + Tugas + Post-Test) = 100%.');
        }

        $cover = $this->resolveCoverSelection($this->request->getFile('cover_image'), 'classes', 'class_cover', $actorId, $existing);
        if ($cover['error'] !== null) {
            return redirect()->back()->withInput()->with('error', $cover['error']);
        }

        $rawStages     = (array) ($this->request->getPost('batch_stages') ?: []);
        $cleanedStages = [];
        foreach ($rawStages as $stg) {
            if (! is_array($stg)) {
                continue;
            }
            $t = trim((string) ($stg['title'] ?? ''));
            $d = trim((string) ($stg['description'] ?? ''));
            if ($t !== '' || $d !== '') {
                $cleanedStages[] = ['number' => count($cleanedStages) + 1, 'title' => $t, 'description' => $d];
            }
        }
        $customDuration = $this->request->getPost('custom_duration_minutes') ? (int) $this->request->getPost('custom_duration_minutes') : null;
        $packedDesc     = build_class_batch_description(
            trim((string) $this->request->getPost('description')),
            $cleanedStages,
            trim((string) $this->request->getPost('batch_stages_subtitle')),
            $customDuration
        );

        $status = strtolower(trim((string) ($this->request->getPost('status') ?: 'scheduled')));
        if (! in_array($status, ['draft', 'scheduled', 'active', 'completed'], true)) {
            $status = 'scheduled';
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'course_id'             => (int) $this->request->getPost('course_id'),
            'code'                  => strtoupper(trim((string) $this->request->getPost('code'))),
            'name'                  => trim((string) $this->request->getPost('name')),
            'description'           => $packedDesc,
            'status'                => $status,
            'featured'              => $this->request->getPost('featured') ? 1 : 0,
            'learning_method'       => in_array((string) $this->request->getPost('learning_method'), ['online', 'offline', 'hybrid'], true) ? (string) $this->request->getPost('learning_method') : 'online',
            'location_or_link'      => trim((string) $this->request->getPost('location_or_link')) ?: null,
            'target_audience'       => trim((string) $this->request->getPost('target_audience')) ?: null,
            'registration_open_at'  => $regOpen,
            'registration_close_at' => $regClose,
            'start_at'              => $startAt,
            'end_at'                => $endAt,
            'capacity'              => $this->request->getPost('capacity') !== '' ? max(0, (int) $this->request->getPost('capacity')) : null,
            'certificate_enabled'   => $this->request->getPost('certificate_enabled') ? 1 : 0,
            'passing_grade'         => max(0, min(100, (float) ($this->request->getPost('passing_grade') ?: 70))),
            'quiz_weight'           => $quizW,
            'assignment_weight'     => $assignW,
            'post_test_weight'      => $postTestW,
            'cover_url'             => $cover['cover_url'],
            'cover_file_id'         => $cover['cover_file_id'],
            'updated_by'            => $actorId,
            'updated_at'            => $now,
        ];

        if ($isEdit) {
            $this->db->table('learning_classes')->where('id', $id)->update($data);
            $savedId = $id;
            $this->audit->log($actorId, 'learning.class.update', 'learning_classes', 'learning_class', $savedId);
        } else {
            $data['created_by'] = $actorId;
            $data['created_at'] = $now;
            $this->db->table('learning_classes')->insert($data);
            $savedId = (int) $this->db->insertID();
            $this->audit->log($actorId, 'learning.class.create', 'learning_classes', 'learning_class', $savedId);
        }

        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $savedId))->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => $isEdit ? 'Kelas Diperbarui' : 'Kelas Baru Dibuat',
            'message' => 'Data kelas & parameter kurikulum tersimpan. Kelola Modul, Materi, Quiz, Tugas, Trainer, dan Peserta langsung di halaman ini.',
            'badge'   => $data['code'],
        ]);
    }

    public function duplicateClass(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $source  = $this->db->table('learning_classes')->where('id', $id)->where('deleted_at IS NULL')->get()->getRowArray();
        if (! $source) {
            return redirect()->back()->with('error', 'Kelas sumber tidak ditemukan.');
        }

        $now     = date('Y-m-d H:i:s');
        $newCode = $source['code'] . '-COPY-' . date('His');
        unset($source['id']);
        $source['code']       = $newCode;
        $source['name']       = $source['name'] . ' (Salinan)';
        $source['status']     = 'draft';
        $source['featured']   = 0;
        $source['created_by'] = $actorId;
        $source['updated_by'] = $actorId;
        $source['created_at'] = $now;
        $source['updated_at'] = $now;

        $this->db->transStart();
        $this->db->table('learning_classes')->insert($source);
        $newClassId = (int) $this->db->insertID();

        $lessonMap = [];
        $modules   = $this->db->table('learning_modules')->where('class_id', $id)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        foreach ($modules as $mod) {
            $oldModId = (int) $mod['id'];
            unset($mod['id']);
            $mod['class_id']   = $newClassId;
            $mod['created_at'] = $now;
            $mod['updated_at'] = $now;
            $this->db->table('learning_modules')->insert($mod);
            $newModId = (int) $this->db->insertID();

            $lessons = $this->db->table('lessons')->where('module_id', $oldModId)->orderBy('sort_order', 'ASC')->get()->getResultArray();
            foreach ($lessons as $ls) {
                $oldLessonId = (int) $ls['id'];
                unset($ls['id']);
                $ls['module_id']  = $newModId;
                $ls['slug']       = $this->makeUniqueSlug('lessons', $ls['title']);
                $ls['created_by'] = $actorId;
                $ls['created_at'] = $now;
                $ls['updated_at'] = $now;
                $this->db->table('lessons')->insert($ls);
                $lessonMap[$oldLessonId] = (int) $this->db->insertID();
            }
        }

        $quizzes = $this->db->table('quizzes')->where('class_id', $id)->get()->getResultArray();
        foreach ($quizzes as $qz) {
            $oldQzId = (int) $qz['id'];
            unset($qz['id']);
            $qz['class_id']   = $newClassId;
            $qz['lesson_id']  = ! empty($qz['lesson_id']) ? ($lessonMap[(int) $qz['lesson_id']] ?? null) : null;
            $qz['created_at'] = $now;
            $qz['updated_at'] = $now;
            $this->db->table('quizzes')->insert($qz);
            $newQzId = (int) $this->db->insertID();

            $questions = $this->db->table('quiz_questions')->where('quiz_id', $oldQzId)->get()->getResultArray();
            foreach ($questions as $qq) {
                $oldQId = (int) $qq['id'];
                unset($qq['id']);
                $qq['quiz_id']    = $newQzId;
                $qq['created_at'] = $now;
                $qq['updated_at'] = $now;
                $this->db->table('quiz_questions')->insert($qq);
                $newQId = (int) $this->db->insertID();

                $opts = $this->db->table('quiz_options')->where('question_id', $oldQId)->get()->getResultArray();
                foreach ($opts as $op) {
                    unset($op['id']);
                    $op['question_id'] = $newQId;
                    $op['created_at']  = $now;
                    $op['updated_at']  = $now;
                    $this->db->table('quiz_options')->insert($op);
                }
            }
        }

        $assignments = $this->db->table('assignments')->where('class_id', $id)->get()->getResultArray();
        foreach ($assignments as $asg) {
            unset($asg['id']);
            $asg['class_id']   = $newClassId;
            $asg['lesson_id']  = ! empty($asg['lesson_id']) ? ($lessonMap[(int) $asg['lesson_id']] ?? null) : null;
            $asg['created_by'] = $actorId;
            $asg['created_at'] = $now;
            $asg['updated_at'] = $now;
            $this->db->table('assignments')->insert($asg);
        }
        $this->db->transComplete();

        $this->audit->log($actorId, 'learning.class.duplicate', 'learning_classes', 'learning_class', $newClassId, ['source_id' => $id]);

        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $newClassId))->with('ws_status_modal', [
            'type'    => 'success',
            'title'   => 'Batch Kelas Diduplikasi',
            'message' => "Kelas, modul, materi, kuis/soal, dan tugas berhasil disalin menjadi draft {$newCode}.",
            'badge'   => 'Duplikat Batch',
        ]);
    }

    public function deleteClass(int $id)
    {
        $actorId  = $this->assertAdminOnly();
        $enrCount = (int) $this->db->table('enrollments')->where('class_id', $id)->whereIn('status', ['pending', 'active', 'completed'])->countAllResults();
        if ($enrCount > 0) {
            return redirect()->back()->with('error', "Tidak dapat menghapus kelas karena sudah memiliki {$enrCount} peserta terdaftar.");
        }
        $this->db->table('class_trainers')->where('class_id', $id)->delete();
        (new LearningClassModel())->delete($id);
        $this->audit->log($actorId, 'learning.class.delete', 'learning_classes', 'learning_class', $id);
        return redirect()->to(route_to('workspace.admin.learning.classes'))->with('ws_status_modal', [
            'type' => 'warning', 'title' => 'Kelas Dihapus', 'message' => 'Kelas berhasil dihapus dari daftar aktif.', 'badge' => 'Kelas PBJ',
        ]);
    }

    // =========================================================================
    // 5. STUDIO KURIKULUM KELAS ADMIN (MATERI, QUIZ, TUGAS, PESERTA, TRAINER)
    // =========================================================================
    public function classDetail(int $classId)
    {
        $this->assertAdminOnly();
        $class = $this->db->table('learning_classes lc')
            ->select('lc.*, c.title AS course_title, c.slug AS course_slug, p.title AS program_title')
            ->join('courses c', 'c.id = lc.course_id', 'left')
            ->join('programs p', 'p.id = c.program_id', 'left')
            ->where('lc.id', $classId)
            ->where('lc.deleted_at IS NULL')
            ->get()->getRowArray();

        if (! $class) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kelas tidak ditemukan.');
        }

        $activeTab = trim((string) ($this->request->getGet('tab') ?: 'overview'));
        if (! in_array($activeTab, ['overview', 'materi', 'quiz', 'tugas', 'peserta', 'trainer'], true)) {
            $activeTab = 'overview';
        }

        $parsed = parse_class_batch_data($class['description'] ?? '');

        $modules = $this->db->table('learning_modules')->where('class_id', $classId)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $lessons = [];
        if ($modules !== []) {
            $modIds  = array_column($modules, 'id');
            $lessons = $this->db->table('lessons l')
                ->select('l.*, fa.original_name AS file_original_name, fa.size_bytes AS file_size_bytes')
                ->join('file_assets fa', 'fa.id = l.file_id AND fa.deleted_at IS NULL', 'left')
                ->whereIn('l.module_id', $modIds)
                ->orderBy('l.sort_order', 'ASC')
                ->get()->getResultArray();
        }
        $modulesWithLessons = [];
        foreach ($modules as $mod) {
            $mid                = (int) $mod['id'];
            $mod['lessons']     = array_values(array_filter($lessons, static fn($l) => (int) $l['module_id'] === $mid));
            $modulesWithLessons[] = $mod;
        }

        $quizzes = $this->db->table('quizzes q')
            ->select('q.*, l.title AS lesson_title,
                      (SELECT COUNT(*) FROM quiz_questions qq WHERE qq.quiz_id = q.id) AS question_count,
                      (SELECT COUNT(*) FROM quiz_attempts qa WHERE qa.quiz_id = q.id) AS attempt_count')
            ->join('lessons l', 'l.id = q.lesson_id', 'left')
            ->where('q.class_id', $classId)
            ->orderBy('q.type', 'ASC')
            ->orderBy('q.id', 'ASC')
            ->get()->getResultArray();

        $assignments = $this->db->table('assignments a')
            ->select('a.*, l.title AS lesson_title,
                      (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id = a.id) AS submission_count')
            ->join('lessons l', 'l.id = a.lesson_id', 'left')
            ->where('a.class_id', $classId)
            ->orderBy('a.id', 'ASC')
            ->get()->getResultArray();

        $submissions = $this->db->table('assignment_submissions s')
            ->select('s.*, a.title AS assignment_title, u.name AS student_name, u.email AS student_email')
            ->join('assignments a', 'a.id = s.assignment_id')
            ->join('enrollments e', 'e.id = s.enrollment_id')
            ->join('users u', 'u.id = e.user_id')
            ->where('a.class_id', $classId)
            ->orderBy('s.submitted_at', 'DESC')
            ->get()->getResultArray();

        $participants = $this->db->table('enrollments e')
            ->select('e.*, u.name AS user_name, u.username, u.email AS user_email, cert.certificate_number')
            ->join('users u', 'u.id = e.user_id')
            ->join('certificates cert', 'cert.source_type = "learning_enrollment" AND cert.source_id = e.id AND cert.status = "issued"', 'left')
            ->where('e.class_id', $classId)
            ->orderBy('e.enrolled_at', 'DESC')
            ->get()->getResultArray();

        $trainers = $this->db->table('class_trainers ct')
            ->select('ct.*, u.name, u.username, u.email')
            ->join('users u', 'u.id = ct.user_id')
            ->where('ct.class_id', $classId)
            ->orderBy('ct.status', 'ASC')
            ->orderBy('u.name', 'ASC')
            ->get()->getResultArray();

        $trainerCandidates = $this->db->table('user_roles ur')
            ->select('u.id, u.name, u.username, u.email')
            ->join('roles r', 'r.id = ur.role_id')
            ->join('users u', 'u.id = ur.user_id')
            ->where('ur.status', 'active')
            ->where('r.`key`', 'trainer')
            ->where('u.account_status', 'active')
            ->where('u.deleted_at IS NULL')
            ->orderBy('u.name', 'ASC')
            ->get()->getResultArray();

        $participantCandidates = $this->db->table('users')
            ->select('id, name, username, email')
            ->where('deleted_at IS NULL')
            ->where('account_status', 'active')
            ->orderBy('name', 'ASC')
            ->limit(300)
            ->get()->getResultArray();

        return view('main/workspace/pages/admin/learning/class_detail', array_merge(
            $this->baseViewData('Studio Kelas: ' . $class['name'], [
                ['label' => 'Kelas & Batch', 'url' => route_to('workspace.admin.learning.classes')],
                ['label' => $class['code'], 'url' => ''],
            ]),
            [
                'class'                 => $class,
                'plainDescription'      => $parsed['description'],
                'batchStages'           => $parsed['stages'],
                'activeTab'             => $activeTab,
                'modules'               => $modulesWithLessons,
                'lessons'               => $lessons,
                'quizzes'               => $quizzes,
                'assignments'           => $assignments,
                'submissions'           => $submissions,
                'participants'          => $participants,
                'trainers'              => $trainers,
                'trainerCandidates'     => $trainerCandidates,
                'participantCandidates' => $participantCandidates,
            ]
        ));
    }

    public function assignTrainer(int $classId)
    {
        $actorId   = $this->assertAdminOnly();
        $trainerId = (int) $this->request->getPost('trainer_user_id');
        $role      = in_array((string) $this->request->getPost('role'), ['primary', 'co_trainer', 'guest'], true) ? (string) $this->request->getPost('role') : 'primary';

        if ($trainerId < 1) {
            return redirect()->back()->with('error', 'Pilih trainer terlebih dahulu.');
        }

        $this->db->table('class_trainers')->replace([
            'class_id'    => $classId,
            'user_id'     => $trainerId,
            'assigned_by' => $actorId,
            'assigned_at' => date('Y-m-d H:i:s'),
            'status'      => 'active',
            'role'        => $role,
        ]);
        $this->audit->log($actorId, 'learning.class.trainer.assign', 'class_trainers', 'learning_class', $classId, ['trainer_id' => $trainerId, 'role' => $role]);

        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=trainer')->with('success', 'Trainer berhasil ditugaskan ke kelas.');
    }

    public function revokeTrainer(int $classId, int $trainerId)
    {
        $actorId = $this->assertAdminOnly();
        $this->db->table('class_trainers')->where(['class_id' => $classId, 'user_id' => $trainerId])->update(['status' => 'revoked']);
        $this->audit->log($actorId, 'learning.class.trainer.revoke', 'class_trainers', 'learning_class', $classId, ['trainer_id' => $trainerId]);
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=trainer')->with('success', 'Penugasan trainer dicabut.');
    }

    public function addEnrollment(int $classId)
    {
        $actorId = $this->assertAdminOnly();
        $userId  = (int) $this->request->getPost('user_id');
        if ($userId < 1) {
            return redirect()->back()->with('error', 'Pilih peserta terlebih dahulu.');
        }
        $exists = $this->db->table('enrollments')->where(['class_id' => $classId, 'user_id' => $userId])->get()->getRowArray();
        $now    = date('Y-m-d H:i:s');
        if ($exists) {
            $this->db->table('enrollments')->where('id', $exists['id'])->update([
                'status'       => 'active',
                'activated_at' => $now,
                'updated_at'   => $now,
            ]);
        } else {
            $this->db->table('enrollments')->insert([
                'class_id'     => $classId,
                'user_id'      => $userId,
                'status'       => 'active',
                'enrolled_at'  => $now,
                'activated_at' => $now,
                'created_at'   => $now,
                'updated_at'   => $now,
            ]);
        }
        $this->audit->log($actorId, 'learning.class.enrollment.add', 'enrollments', 'learning_class', $classId, ['user_id' => $userId]);
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=peserta')->with('success', 'Peserta berhasil didaftarkan dan diaktifkan.');
    }

    public function updateEnrollmentStatus(int $classId, int $enrollmentId)
    {
        $actorId = $this->assertAdminOnly();
        $status  = trim((string) $this->request->getPost('status'));
        if (! in_array($status, ['pending', 'active', 'completed', 'withdrawn', 'cancelled'], true)) {
            return redirect()->back()->with('error', 'Status enrollment tidak valid.');
        }
        $now = date('Y-m-d H:i:s');
        $upd = ['status' => $status, 'updated_at' => $now];
        if ($status === 'active') {
            $upd['activated_at'] = $now;
        } elseif ($status === 'completed') {
            $upd['completed_at'] = $now;
        } elseif ($status === 'cancelled') {
            $upd['cancelled_at'] = $now;
        }
        $this->db->table('enrollments')->where(['id' => $enrollmentId, 'class_id' => $classId])->update($upd);
        $this->audit->log($actorId, 'learning.class.enrollment.status', 'enrollments', 'enrollment', $enrollmentId, ['status' => $status]);
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=peserta')->with('success', 'Status peserta diperbarui.');
    }

    // ---- MODUL ----
    public function saveModule(int $classId)
    {
        $actorId = $this->assertAdminOnly();
        $modId   = (int) $this->request->getPost('id');
        $title   = trim((string) $this->request->getPost('title'));
        if ($title === '') {
            return redirect()->back()->with('error', 'Judul modul wajib diisi.');
        }
        $now  = date('Y-m-d H:i:s');
        $data = [
            'class_id'    => $classId,
            'title'       => $title,
            'description' => trim((string) $this->request->getPost('description')) ?: null,
            'sort_order'  => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'is_required' => $this->request->getPost('is_required') ? 1 : 0,
            'status'      => in_array((string) $this->request->getPost('status'), ['draft', 'published'], true) ? (string) $this->request->getPost('status') : 'published',
            'updated_at'  => $now,
        ];
        if ($modId > 0) {
            $this->db->table('learning_modules')->where(['id' => $modId, 'class_id' => $classId])->update($data);
        } else {
            $data['created_at'] = $now;
            $this->db->table('learning_modules')->insert($data);
        }
        $this->audit->log($actorId, 'learning.module.save', 'learning_modules', 'learning_class', $classId);
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=materi')->with('success', 'Modul pembelajaran berhasil disimpan.');
    }

    public function toggleModule(int $classId, int $modId)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->db->table('learning_modules')->where(['id' => $modId, 'class_id' => $classId])->get()->getRowArray();
        if ($row) {
            $next = ($row['status'] ?? '') === 'published' ? 'draft' : 'published';
            $this->db->table('learning_modules')->where('id', $modId)->update(['status' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
            $this->audit->log($actorId, 'learning.module.toggle', 'learning_modules', 'learning_module', $modId, ['status' => $next]);
        }
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=materi')->with('success', 'Status modul diperbarui.');
    }

    public function deleteModule(int $classId, int $modId)
    {
        $actorId     = $this->assertAdminOnly();
        $lessonCount = (int) $this->db->table('lessons')->where('module_id', $modId)->countAllResults();
        if ($lessonCount > 0) {
            return redirect()->back()->with('error', "Hapus terlebih dahulu {$lessonCount} materi di dalam modul ini.");
        }
        $this->db->table('learning_modules')->where(['id' => $modId, 'class_id' => $classId])->delete();
        $this->audit->log($actorId, 'learning.module.delete', 'learning_modules', 'learning_module', $modId);
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=materi')->with('success', 'Modul berhasil dihapus.');
    }

    // ---- LESSON / MATERI ----
    public function saveLesson(int $classId)
    {
        $actorId     = $this->assertAdminOnly();
        $lessonId    = (int) $this->request->getPost('id');
        $moduleId    = (int) $this->request->getPost('module_id');
        $title       = trim((string) $this->request->getPost('title'));
        $contentType = (string) ($this->request->getPost('content_type') ?: 'text');

        if ($title === '' || $moduleId < 1 || ! in_array($contentType, ['text', 'document', 'video', 'link'], true)) {
            return redirect()->back()->with('error', 'Modul, judul materi, dan tipe konten wajib valid.');
        }

        $mod = $this->db->table('learning_modules')->where(['id' => $moduleId, 'class_id' => $classId])->get()->getRowArray();
        if (! $mod) {
            return redirect()->back()->with('error', 'Modul bukan bagian dari kelas ini.');
        }

        $existing = $lessonId > 0 ? $this->db->table('lessons')->where('id', $lessonId)->get()->getRowArray() : null;
        $fileId   = $existing ? ((int) ($existing['file_id'] ?? 0) ?: null) : null;
        $now      = date('Y-m-d H:i:s');

        $pdfFile = $this->request->getFile('pdf_file');
        if ($contentType === 'document' && $pdfFile && $pdfFile->isValid() && ! $pdfFile->hasMoved()) {
            $ext  = strtolower((string) $pdfFile->getClientExtension());
            $mime = (string) $pdfFile->getMimeType();
            if ($ext !== 'pdf' && $mime !== 'application/pdf') {
                return redirect()->back()->with('error', 'File materi dokumen harus berformat PDF (.pdf).');
            }
            $uploadDir = WRITEPATH . 'uploads/lessons/';
            if (! is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
            }
            $storedName = $pdfFile->getRandomName();
            if (! $pdfFile->move($uploadDir, $storedName)) {
                return redirect()->back()->with('error', 'Gagal mengunggah dokumen materi PDF.');
            }
            $this->db->table('file_assets')->insert([
                'disk'             => 'local',
                'path'             => 'uploads/lessons/' . $storedName,
                'original_name'    => $pdfFile->getClientName() ?: $storedName,
                'stored_name'      => $storedName,
                'extension'        => 'pdf',
                'mime_type'        => 'application/pdf',
                'size_bytes'       => (int) ($pdfFile->getSize() ?: 0),
                'visibility'       => 'internal',
                'lifecycle_status' => 'available',
                'resource_type'    => 'lesson_document',
                'resource_id'      => null,
                'uploaded_by'      => $actorId,
                'available_at'     => $now,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
            $fileId = (int) $this->db->insertID();
        }

        $data = [
            'module_id'    => $moduleId,
            'title'        => $title,
            'slug'         => $existing ? $existing['slug'] : $this->makeUniqueSlug('lessons', $title),
            'content_type' => $contentType,
            'content'      => (string) $this->request->getPost('content'),
            'file_id'      => $contentType === 'document' ? $fileId : null,
            'external_url' => in_array($contentType, ['video', 'link'], true) ? (trim((string) $this->request->getPost('external_url')) ?: null) : null,
            'sort_order'   => max(1, (int) ($this->request->getPost('sort_order') ?: 1)),
            'is_required'  => $this->request->getPost('is_required') ? 1 : 0,
            'status'       => in_array((string) $this->request->getPost('status'), ['draft', 'published'], true) ? (string) $this->request->getPost('status') : 'published',
            'visibility'   => in_array((string) $this->request->getPost('visibility'), ['internal', 'public', 'restricted'], true) ? (string) $this->request->getPost('visibility') : 'internal',
            'updated_by'   => $actorId,
            'updated_at'   => $now,
        ];

        if ($existing) {
            $this->db->table('lessons')->where('id', $lessonId)->update($data);
        } else {
            $data['created_by'] = $actorId;
            $data['created_at'] = $now;
            $this->db->table('lessons')->insert($data);
        }

        $this->audit->log($actorId, 'learning.lesson.save', 'lessons', 'learning_class', $classId);
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=materi')->with('success', 'Materi / Lesson berhasil disimpan.');
    }

    public function toggleLesson(int $classId, int $lessonId)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->db->table('lessons l')->select('l.*')->join('learning_modules m', 'm.id = l.module_id')->where(['l.id' => $lessonId, 'm.class_id' => $classId])->get()->getRowArray();
        if ($row) {
            $next = ($row['status'] ?? '') === 'published' ? 'draft' : 'published';
            $this->db->table('lessons')->where('id', $lessonId)->update(['status' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
            $this->audit->log($actorId, 'learning.lesson.toggle', 'lessons', 'lesson', $lessonId, ['status' => $next]);
        }
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=materi')->with('success', 'Status materi diperbarui.');
    }

    public function deleteLesson(int $classId, int $lessonId)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->db->table('lessons l')->select('l.id')->join('learning_modules m', 'm.id = l.module_id')->where(['l.id' => $lessonId, 'm.class_id' => $classId])->get()->getRowArray();
        if ($row) {
            $this->db->table('lessons')->where('id', $lessonId)->delete();
            $this->audit->log($actorId, 'learning.lesson.delete', 'lessons', 'lesson', $lessonId);
        }
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=materi')->with('success', 'Materi berhasil dihapus.');
    }

    // ---- QUIZ & BANK SOAL ----
    private function syncPreTestsTable(int $classId, string $status, int $attemptLimit): void
    {
        $now    = date('Y-m-d H:i:s');
        $exists = $this->db->table('pre_tests')->where('class_id', $classId)->get()->getRowArray();
        $row    = ['is_enabled' => $status === 'published' ? 1 : 0, 'attempt_limit' => $attemptLimit, 'status' => $status, 'updated_at' => $now];
        if ($exists) {
            $this->db->table('pre_tests')->where('class_id', $classId)->update($row);
        } else {
            $row['class_id']   = $classId;
            $row['created_at'] = $now;
            $this->db->table('pre_tests')->insert($row);
        }
    }

    public function saveQuiz(int $classId)
    {
        $actorId  = $this->assertAdminOnly();
        $quizId   = (int) $this->request->getPost('id');
        $type     = (string) ($this->request->getPost('type') ?: 'lesson_quiz');
        $title    = trim((string) $this->request->getPost('title'));
        $status   = in_array((string) $this->request->getPost('status'), ['draft', 'published'], true) ? (string) $this->request->getPost('status') : 'published';
        $attempts = max(1, (int) ($this->request->getPost('attempt_limit') ?: 1));
        $durPost  = $this->request->getPost('duration_minutes');
        $duration = ($durPost !== null && $durPost !== '') ? max(0, (int) $durPost) : null;
        $lessonId = $type === 'lesson_quiz' ? ((int) $this->request->getPost('lesson_id') ?: null) : null;

        if ($title === '' || ! in_array($type, ['pre_test', 'lesson_quiz', 'post_test'], true)) {
            return redirect()->back()->with('error', 'Judul dan tipe kuis wajib valid.');
        }

        if ($quizId === 0 && in_array($type, ['pre_test', 'post_test'], true)) {
            $dup = $this->db->table('quizzes')->where(['class_id' => $classId, 'type' => $type])->countAllResults();
            if ($dup > 0) {
                return redirect()->back()->with('error', strtoupper(str_replace('_', '-', $type)) . ' untuk kelas ini sudah ada. Silakan ubah kuis yang ada.');
            }
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'class_id'         => $classId,
            'lesson_id'        => $lessonId,
            'type'             => $type,
            'title'            => $title,
            'instructions'     => trim((string) $this->request->getPost('instructions')) ?: null,
            'attempt_limit'    => $attempts,
            'duration_minutes' => $duration,
            'is_required'      => $this->request->getPost('is_required') ? 1 : 0,
            'status'           => $status,
            'updated_at'       => $now,
        ];

        if ($quizId > 0) {
            $this->db->table('quizzes')->where(['id' => $quizId, 'class_id' => $classId])->update($data);
        } else {
            $data['created_at'] = $now;
            $this->db->table('quizzes')->insert($data);
            $quizId = (int) $this->db->insertID();
        }
        if ($type === 'pre_test') {
            $this->syncPreTestsTable($classId, $status, $attempts);
        }

        $this->audit->log($actorId, 'learning.quiz.save', 'quizzes', 'quiz', $quizId);
        return redirect()->to(route_to('workspace.admin.learning.classes.quiz.detail', $classId, $quizId))->with('success', 'Kuis tersimpan. Kelola butir soal pada halaman ini.');
    }

    public function toggleQuiz(int $classId, int $quizId)
    {
        $actorId = $this->assertAdminOnly();
        $qz      = $this->db->table('quizzes')->where(['id' => $quizId, 'class_id' => $classId])->get()->getRowArray();
        if ($qz) {
            $next = ($qz['status'] ?? '') === 'published' ? 'draft' : 'published';
            $this->db->table('quizzes')->where('id', $quizId)->update(['status' => $next, 'updated_at' => date('Y-m-d H:i:s')]);
            if (($qz['type'] ?? '') === 'pre_test') {
                $this->syncPreTestsTable($classId, $next, (int) ($qz['attempt_limit'] ?? 1));
            }
            $this->audit->log($actorId, 'learning.quiz.toggle', 'quizzes', 'quiz', $quizId, ['status' => $next]);
        }
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=quiz')->with('success', 'Status kuis diperbarui.');
    }

    public function deleteQuiz(int $classId, int $quizId)
    {
        $actorId = $this->assertAdminOnly();
        $qz      = $this->db->table('quizzes')->where(['id' => $quizId, 'class_id' => $classId])->get()->getRowArray();
        if (! $qz) {
            return redirect()->back()->with('error', 'Kuis tidak ditemukan.');
        }
        $attempts = (int) $this->db->table('quiz_attempts')->where('quiz_id', $quizId)->countAllResults();
        if ($attempts > 0) {
            return redirect()->back()->with('error', "Kuis sudah dikerjakan oleh peserta ({$attempts} percobaan) sehingga tidak dapat dihapus.");
        }
        $qIds = array_column($this->db->table('quiz_questions')->select('id')->where('quiz_id', $quizId)->get()->getResultArray(), 'id');
        if ($qIds !== []) {
            $this->db->table('quiz_options')->whereIn('question_id', $qIds)->delete();
            $this->db->table('quiz_questions')->where('quiz_id', $quizId)->delete();
        }
        $this->db->table('quizzes')->where('id', $quizId)->delete();
        if (($qz['type'] ?? '') === 'pre_test') {
            $this->syncPreTestsTable($classId, 'draft', 1);
        }
        $this->audit->log($actorId, 'learning.quiz.delete', 'quizzes', 'quiz', $quizId);
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=quiz')->with('success', 'Kuis beserta soal berhasil dihapus.');
    }

    public function quizDetail(int $classId, int $quizId)
    {
        $this->assertAdminOnly();
        $class = $this->db->table('learning_classes')->where(['id' => $classId, 'deleted_at IS NULL' => null])->get()->getRowArray();
        $quiz  = $this->db->table('quizzes')->where(['id' => $quizId, 'class_id' => $classId])->get()->getRowArray();
        if (! $class || ! $quiz) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Data kuis atau kelas tidak ditemukan.');
        }

        $questions = $this->db->table('quiz_questions')->where('quiz_id', $quizId)->orderBy('sort_order', 'ASC')->get()->getResultArray();
        $options   = [];
        if ($questions !== []) {
            $opts = $this->db->table('quiz_options')->whereIn('question_id', array_column($questions, 'id'))->orderBy('sort_order', 'ASC')->get()->getResultArray();
            foreach ($opts as $o) {
                $options[(int) $o['question_id']][] = $o;
            }
        }

        return view('main/workspace/pages/admin/learning/quiz_detail', array_merge(
            $this->baseViewData('Bank Soal: ' . $quiz['title'], [
                ['label' => 'Kelas & Batch', 'url' => route_to('workspace.admin.learning.classes')],
                ['label' => $class['code'], 'url' => route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=quiz'],
                ['label' => 'Soal Kuis', 'url' => ''],
            ]),
            ['class' => $class, 'quiz' => $quiz, 'questions' => $questions, 'optionsByQuestion' => $options]
        ));
    }

    public function downloadQuestionTemplate(int $classId, int $quizId)
    {
        $this->assertAdminOnly();
        $csv = (new QuizQuestionImportService())->generateTemplateCsv();
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="template_soal_admin_pbj.csv"')
            ->setBody($csv);
    }

    public function importQuestions(int $classId, int $quizId)
    {
        $actorId = $this->assertAdminOnly();
        $quiz    = $this->db->table('quizzes')->where(['id' => $quizId, 'class_id' => $classId])->get()->getRowArray();
        if (! $quiz) {
            return redirect()->back()->with('error', 'Kuis tidak ditemukan.');
        }
        $file = $this->request->getFile('question_file');
        if (! $file || ! $file->isValid()) {
            return redirect()->back()->with('error', 'Pilih file soal (.csv atau .xlsx) yang valid.');
        }
        $ext = strtolower((string) $file->getClientExtension());
        if (! in_array($ext, ['csv', 'xlsx', 'txt'], true)) {
            return redirect()->back()->with('error', 'Format file harus .csv atau .xlsx.');
        }
        try {
            $svc   = new QuizQuestionImportService();
            $parsed = $svc->parseFile($file->getTempName(), $ext);
            $count  = $svc->importQuestionsToQuiz($quizId, $parsed);
            $this->audit->log($actorId, 'learning.quiz.import', 'quiz_questions', 'quiz', $quizId, ['count' => $count]);
            return redirect()->to(route_to('workspace.admin.learning.classes.quiz.detail', $classId, $quizId))->with('ws_status_modal', [
                'type' => 'success', 'title' => 'Impor Soal Berhasil', 'message' => "Berhasil mengimpor {$count} butir soal pilihan ganda ke kuis.", 'badge' => 'Bank Soal',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal mengimpor soal: ' . $e->getMessage());
        }
    }

    public function saveQuestion(int $classId, int $quizId)
    {
        $actorId = $this->assertAdminOnly();
        $prompt  = trim((string) $this->request->getPost('prompt'));
        $options = array_values(array_filter(array_map('trim', (array) $this->request->getPost('options')), static fn($o) => $o !== ''));
        $correct = (int) $this->request->getPost('correct_option');
        if ($prompt === '' || count($options) < 2 || $correct < 0 || $correct >= count($options)) {
            return redirect()->back()->withInput()->with('error', 'Pertanyaan, minimal 2 opsi jawaban, dan penanda jawaban benar wajib lengkap.');
        }

        $now      = date('Y-m-d H:i:s');
        $maxOrder = (int) ($this->db->table('quiz_questions')->selectMax('sort_order')->where('quiz_id', $quizId)->get()->getRowArray()['sort_order'] ?? 0);
        $this->db->table('quiz_questions')->insert([
            'quiz_id'     => $quizId,
            'type'        => 'multiple_choice',
            'prompt'      => $prompt,
            'points'      => max(0.01, (float) ($this->request->getPost('points') ?: 1)),
            'sort_order'  => $maxOrder + 1,
            'explanation' => trim((string) $this->request->getPost('explanation')) ?: null,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        $qId = (int) $this->db->insertID();
        foreach ($options as $idx => $optText) {
            $this->db->table('quiz_options')->insert([
                'question_id' => $qId,
                'option_text' => $optText,
                'is_correct'  => $idx === $correct ? 1 : 0,
                'sort_order'  => $idx + 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ]);
        }
        $this->audit->log($actorId, 'learning.quiz.question.create', 'quiz_questions', 'quiz', $quizId);
        return redirect()->to(route_to('workspace.admin.learning.classes.quiz.detail', $classId, $quizId))->with('success', 'Butir soal berhasil ditambahkan.');
    }

    public function deleteQuestion(int $classId, int $quizId, int $questionId)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->db->table('quiz_questions')->where(['id' => $questionId, 'quiz_id' => $quizId])->get()->getRowArray();
        if ($row) {
            $this->db->table('quiz_options')->where('question_id', $questionId)->delete();
            $this->db->table('quiz_questions')->where('id', $questionId)->delete();
            $this->audit->log($actorId, 'learning.quiz.question.delete', 'quiz_questions', 'quiz_question', $questionId);
        }
        return redirect()->to(route_to('workspace.admin.learning.classes.quiz.detail', $classId, $quizId))->with('success', 'Butir soal berhasil dihapus.');
    }

    // ---- TUGAS & REVIEW SUBMISI ----
    public function saveAssignment(int $classId)
    {
        $actorId = $this->assertAdminOnly();
        $asgId   = (int) $this->request->getPost('id');
        $title   = trim((string) $this->request->getPost('title'));
        if ($title === '') {
            return redirect()->back()->with('error', 'Judul tugas wajib diisi.');
        }
        $duePost = trim((string) $this->request->getPost('due_at'));
        $dueAt   = $duePost !== '' && strtotime($duePost) !== false ? date('Y-m-d H:i:s', strtotime($duePost)) : null;
        $now     = date('Y-m-d H:i:s');

        $data = [
            'class_id'            => $classId,
            'lesson_id'           => (int) $this->request->getPost('lesson_id') ?: null,
            'title'               => $title,
            'instructions'        => trim((string) $this->request->getPost('instructions')) ?: null,
            'due_at'              => $dueAt,
            'is_required'         => $this->request->getPost('is_required') ? 1 : 0,
            'max_attempts'        => max(1, (int) ($this->request->getPost('max_attempts') ?: 1)),
            'allowed_mimes'       => trim((string) ($this->request->getPost('allowed_mimes') ?: 'application/pdf')),
            'max_file_size_bytes' => max(1048576, (int) ($this->request->getPost('max_file_size_mb') ?: 5) * 1048576),
            'status'              => in_array((string) $this->request->getPost('status'), ['draft', 'published'], true) ? (string) $this->request->getPost('status') : 'published',
            'updated_by'          => $actorId,
            'updated_at'          => $now,
        ];
        if ($asgId > 0) {
            $this->db->table('assignments')->where(['id' => $asgId, 'class_id' => $classId])->update($data);
        } else {
            $data['created_by'] = $actorId;
            $data['created_at'] = $now;
            $this->db->table('assignments')->insert($data);
        }
        $this->audit->log($actorId, 'learning.assignment.save', 'assignments', 'learning_class', $classId);
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=tugas')->with('success', 'Tugas kelas berhasil disimpan.');
    }

    public function deleteAssignment(int $classId, int $asgId)
    {
        $actorId = $this->assertAdminOnly();
        $subs    = (int) $this->db->table('assignment_submissions')->where('assignment_id', $asgId)->countAllResults();
        if ($subs > 0) {
            return redirect()->back()->with('error', "Tugas sudah memiliki {$subs} pengumpulan peserta sehingga tidak dapat dihapus.");
        }
        $this->db->table('assignments')->where(['id' => $asgId, 'class_id' => $classId])->delete();
        $this->audit->log($actorId, 'learning.assignment.delete', 'assignments', 'assignment', $asgId);
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=tugas')->with('success', 'Tugas berhasil dihapus.');
    }

    public function gradeSubmission(int $classId, int $subId)
    {
        $actorId = $this->assertAdminOnly();
        $score   = max(0, min(100, (float) $this->request->getPost('score')));
        $fb      = trim((string) $this->request->getPost('feedback'));
        $this->db->table('assignment_submissions')->where('id', $subId)->update([
            'score'      => $score,
            'feedback'   => $fb ?: null,
            'status'     => 'graded',
            'graded_by'  => $actorId,
            'graded_at'  => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->audit->log($actorId, 'learning.submission.grade', 'assignment_submissions', 'submission', $subId, ['score' => $score]);
        return redirect()->to(route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=tugas')->with('success', 'Nilai tugas peserta berhasil disimpan.');
    }
}
