<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Models\Certificate\CertificateModel;
use App\Models\Certificate\CertificateTemplateModel;
use App\Services\AuditService;
use App\Services\CertificateGenerator;
use App\Services\CertificatePdfGenerator;
use App\Services\CertificatePdfPlaceholderService;
use App\Services\CertificateQrGenerator;
use App\Services\CertificateTemplateRenderer;
use App\Services\Communication\EventRegistrationStatus;
use CodeIgniter\Database\ConnectionInterface;
use RuntimeException;

/**
 * Manajemen Sertifikat Terpadu di Workspace (Admin & Super Admin Only).
 * Menyatukan Arsip & Verifikasi Sertifikat, Desainer Template & Placeholder Interaktif,
 * serta Penerbitan Batch Berbasis Progress (Chunked Stay-Alive) by Kelas & Event.
 */
class AdminCertificateController extends BaseController
{
    private ConnectionInterface $db;
    private AuditService $audit;
    private CertificateModel $certificates;
    private CertificateTemplateModel $templates;
    private CertificateGenerator $generator;

    public function __construct()
    {
        $this->db           = db_connect();
        $this->audit        = new AuditService();
        $this->certificates = new CertificateModel();
        $this->templates    = new CertificateTemplateModel();
        $this->generator    = new CertificateGenerator();
    }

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
                redirect()->to(site_url('workspace'))->with('error', 'Akses ditolak: Modul Kelola Sertifikat hanya untuk Administrator dan Super Administrator.')
            );
        }
        return $userId;
    }

    private function baseViewData(string $title, array $breadcrumbTail = []): array
    {
        return [
            'pageTitle'       => $title . ' | Workspace Admin',
            'breadcrumbTitle' => $title,
            'breadcrumbTail'  => array_merge(
                [
                    ['label' => 'Admin', 'url' => route_to('workspace.admin.home')],
                    ['label' => 'Sertifikat', 'url' => route_to('workspace.admin.certificates')],
                ],
                $breadcrumbTail
            ),
            'userName' => (string) (session()->get('name') ?: session()->get('username') ?: 'Administrator'),
        ];
    }

    // =========================================================================
    // 1. RINGKASAN, ARSIP & VERIFIKASI SERTIFIKAT
    // =========================================================================
    public function index()
    {
        $this->assertAdminOnly();

        $summary = [
            'total_issued'    => (int) $this->db->table('certificates')->where('status', 'issued')->countAllResults(),
            'learning_issued' => (int) $this->db->table('certificates')->where('status', 'issued')->where('source_type', 'learning_enrollment')->countAllResults(),
            'event_issued'    => (int) $this->db->table('certificates')->where('status', 'issued')->where('source_type', 'event_registration')->countAllResults(),
            'revoked'         => (int) $this->db->table('certificates')->where('status', 'revoked')->countAllResults(),
            'templates_active' => (int) $this->db->table('certificate_templates')->where('is_active', 1)->countAllResults(),
            'learning_pending' => (int) $this->db->query("
                SELECT COUNT(DISTINCT e.id) AS c
                FROM enrollments e
                JOIN learning_classes lc ON lc.id = e.class_id AND lc.deleted_at IS NULL AND lc.certificate_enabled = 1
                WHERE (e.certificate_eligible_at IS NOT NULL OR e.status IN ('completed','passed'))
                  AND NOT EXISTS (SELECT 1 FROM certificates c WHERE c.source_type = 'learning_enrollment' AND c.source_id = e.id AND c.status = 'issued')
            ")->getRowArray()['c'],
            'event_pending' => (int) $this->db->query("
                SELECT COUNT(DISTINCT er.id) AS c
                FROM event_registrations er
                JOIN events ev ON ev.id = er.event_id AND ev.deleted_at IS NULL AND ev.certificate_enabled = 1
                JOIN attendances a ON a.event_registration_id = er.id AND a.status = 'present'
                WHERE er.status IN ('registered','confirmed','promoted','attended','present','completed')
                  AND NOT EXISTS (SELECT 1 FROM certificates c WHERE c.source_type = 'event_registration' AND c.source_id = er.id AND c.status = 'issued')
            ")->getRowArray()['c'],
        ];

        $filterStatus = trim((string) $this->request->getGet('status'));
        $filterSource = trim((string) $this->request->getGet('source'));
        $filterQ      = trim((string) $this->request->getGet('q'));
        $page         = max(1, (int) ($this->request->getGet('page') ?: 1));
        $perPage      = 25;

        $builder = $this->db->table('certificates cert')
            ->select([
                'cert.*',
                'u.name AS holder_name',
                'u.email AS holder_email',
                'issuer.name AS issuer_name',
                'tpl.name AS template_name',
                'co.title AS course_title',
                'lc.name AS class_name',
                'ev.title AS event_title',
            ])
            ->join('users u', 'u.id = cert.user_id', 'left')
            ->join('users issuer', 'issuer.id = cert.issued_by', 'left')
            ->join('certificate_templates tpl', 'tpl.id = cert.template_id', 'left')
            ->join('enrollments enr', "enr.id = cert.source_id AND cert.source_type = 'learning_enrollment'", 'left')
            ->join('learning_classes lc', 'lc.id = enr.class_id', 'left')
            ->join('courses co', 'co.id = lc.course_id', 'left')
            ->join('event_registrations evr', "evr.id = cert.source_id AND cert.source_type = 'event_registration'", 'left')
            ->join('events ev', 'ev.id = evr.event_id', 'left');

        if (in_array($filterStatus, ['issued', 'revoked', 'pending', 'expired'], true)) {
            $builder->where('cert.status', $filterStatus);
        }
        if (in_array($filterSource, ['learning_enrollment', 'event_registration'], true)) {
            $builder->where('cert.source_type', $filterSource);
        }
        if ($filterQ !== '') {
            $builder->groupStart()
                ->like('cert.certificate_number', $filterQ)
                ->orLike('u.name', $filterQ)
                ->orLike('u.email', $filterQ)
                ->orLike('co.title', $filterQ)
                ->orLike('lc.name', $filterQ)
                ->orLike('ev.title', $filterQ)
                ->groupEnd();
        }

        $totalFiltered = $builder->countAllResults(false);
        $totalPages    = max(1, (int) ceil($totalFiltered / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
        }
        $offset = ($page - 1) * $perPage;

        $items = $builder
            ->orderBy('COALESCE(cert.issued_at, cert.created_at)', 'DESC', false)
            ->orderBy('cert.id', 'DESC')
            ->limit($perPage, $offset)
            ->get()->getResultArray();

        $pagination = [
            'page'       => $page,
            'per_page'   => $perPage,
            'total'      => $totalFiltered,
            'total_pages' => $totalPages,
            'from'       => $totalFiltered > 0 ? ($offset + 1) : 0,
            'to'         => min($totalFiltered, $offset + count($items)),
        ];

        $verifyResult = session()->getFlashdata('ws_verify_result');

        return view('main/workspace/pages/admin/certificates/index', array_merge(
            $this->baseViewData('Pusat Kelola Sertifikat'),
            compact('summary', 'items', 'filterStatus', 'filterSource', 'filterQ', 'pagination', 'verifyResult')
        ));
    }

    public function verifyLookup()
    {
        $actorId = $this->assertAdminOnly();
        $rawQ    = trim((string) $this->request->getPost('search_query'));
        if ($rawQ === '') {
            return redirect()->back()->with('error', 'Masukkan nomor sertifikat atau token QR untuk diverifikasi.');
        }

        $q = $rawQ;
        // Jika pengguna mem-paste URL QR penuh (/verifikasi-sertifikat/<token> atau /verify/certificate/<token>), ekstrak segmen terakhir
        if (str_contains($rawQ, '://') && preg_match('#/([^/?\#]+)(?:\?.*)?$#', rtrim($rawQ, '/'), $m)) {
            $q = urldecode($m[1]);
        }

        $hash = hash('sha256', $q);
        $row  = $this->db->table('certificates c')
            ->select('c.id')
            ->groupStart()
                ->where('c.certificate_number', $q)
                ->orWhere('c.verification_token_hash', $hash)
                ->orWhere('c.verification_token_hash', strtolower($q))
            ->groupEnd()
            ->get()->getRowArray();

        if (! $row) {
            return redirect()->to(route_to('workspace.admin.certificates'))
                ->with('ws_verify_result', ['found' => false, 'query' => $rawQ]);
        }

        $cert = $this->certificates->withFullDetail((int) $row['id']);
        $this->audit->log($actorId, 'certificate.verified', 'certificates', 'certificate', (int) $row['id'], ['query' => $rawQ]);

        return redirect()->to(route_to('workspace.admin.certificates'))
            ->with('ws_verify_result', ['found' => true, 'query' => $rawQ, 'cert' => $cert]);
    }

    public function detail(int $id)
    {
        $this->assertAdminOnly();
        $cert = $this->certificates->withFullDetail($id);
        if (! $cert) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Sertifikat tidak ditemukan.');
        }

        return view('main/workspace/pages/admin/certificates/detail', array_merge(
            $this->baseViewData('Detail Sertifikat #' . ($cert['certificate_number'] ?? $id), [
                ['label' => $cert['certificate_number'] ?? ('#' . $id), 'url' => ''],
            ]),
            ['certificate' => $cert]
        ));
    }

    public function previewPdf(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $cert    = $this->certificates->withFullDetail($id);
        if (! $cert) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Sertifikat tidak ditemukan.');
        }

        if (! empty($cert['pdf_file_id'])) {
            $fa = $this->db->table('file_assets')->where('id', (int) $cert['pdf_file_id'])->where('deleted_at IS NULL')->get()->getRowArray();
            if ($fa && ! empty($fa['path'])) {
                $full = WRITEPATH . ltrim((string) $fa['path'], '/\\');
                if (is_file($full)) {
                    $bytes = @file_get_contents($full);
                    if ($bytes !== false) {
                        return $this->response
                            ->setHeader('Content-Type', 'application/pdf')
                            ->setHeader('Content-Disposition', 'inline; filename="' . ($fa['original_name'] ?: 'sertifikat.pdf') . '"')
                            ->setBody($bytes);
                    }
                }
            }
        }

        // Regenerate on-the-fly fallback if file missing
        $regen = $this->generator->regeneratePdfForCertificate($id, $actorId, false);
        if (! empty($regen['pdf_bytes'])) {
            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'inline; filename="sertifikat_' . $id . '.pdf"')
                ->setBody($regen['pdf_bytes']);
        }

        throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Berkas PDF sertifikat belum tersedia.');
    }

    public function revoke(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $cert    = $this->certificates->find($id);
        if (! $cert) {
            return redirect()->back()->with('error', 'Sertifikat tidak ditemukan.');
        }
        $reason = trim((string) $this->request->getPost('revocation_reason'));
        if (mb_strlen($reason) < 5) {
            return redirect()->back()->with('error', 'Alasan pencabutan minimal 5 karakter.');
        }

        $this->certificates->update($id, [
            'status'            => 'revoked',
            'revoked_at'        => date('Y-m-d H:i:s'),
            'revoked_by'        => $actorId,
            'revocation_reason' => $reason,
            'updated_at'        => date('Y-m-d H:i:s'),
        ]);
        $this->audit->log($actorId, 'certificate.revoked', 'certificates', 'certificate', $id, ['reason' => $reason]);

        return redirect()->to(route_to('workspace.admin.certificates.detail', $id))->with('ws_status_modal', [
            'type'    => 'warning',
            'title'   => 'Sertifikat Dicabut',
            'message' => 'Status sertifikat telah diubah menjadi Revoked dan tidak lagi valid saat pemindaian QR publik.',
            'badge'   => 'Revoked',
        ]);
    }

    public function deleteAndRequeue(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $cert    = $this->certificates->find($id);
        if (! $cert) {
            return redirect()->back()->with('error', 'Sertifikat tidak ditemukan.');
        }

        $sourceType = (string) ($cert['source_type'] ?? '');
        $sourceId   = (int) ($cert['source_id'] ?? 0);
        $now        = date('Y-m-d H:i:s');

        $this->db->transStart();

        if (! empty($cert['pdf_file_id'])) {
            $fa = $this->db->table('file_assets')->where('id', (int) $cert['pdf_file_id'])->get()->getRowArray();
            if ($fa && ! empty($fa['path'])) {
                $p = WRITEPATH . ltrim((string) $fa['path'], '/\\');
                if (is_file($p)) {
                    @unlink($p);
                }
            }
        }

        $this->db->table('certificates')->where('replaced_by_certificate_id', $id)->update(['replaced_by_certificate_id' => null]);
        $this->db->table('certificates')->where('id', $id)->delete();

        if ($sourceId > 0) {
            if ($sourceType === 'learning_enrollment') {
                $this->db->table('enrollments')->where('id', $sourceId)->update([
                    'certificate_eligible_at' => $now,
                    'status'                  => 'completed',
                    'updated_at'              => $now,
                ]);
            } elseif ($sourceType === 'event_registration') {
                $this->db->table('event_registrations')->where('id', $sourceId)->update([
                    'status'     => 'registered',
                    'updated_at' => $now,
                ]);
            }
        }

        $this->db->transComplete();

        $this->audit->log($actorId, 'certificate.deleted_for_reissue', 'certificates', 'certificate', $id, [
            'source_type' => $sourceType,
            'source_id'   => $sourceId,
        ]);

        $batchUrl = route_to('workspace.admin.certificates.batch') . ($sourceType === 'event_registration' ? '?tab=event' : '?tab=learning');
        return redirect()->to($batchUrl)->with('ws_status_modal', [
            'type'    => 'info',
            'title'   => 'Sertifikat Dihapus & Siap Terbit Ulang',
            'message' => 'Peserta dikembalikan ke daftar siap terbit pada konsol Penerbitan Batch (Progress) tanpa memerlukan approval terpisah.',
            'badge'   => 'Siap Terbit Batch',
        ]);
    }

    // =========================================================================
    // 2. PENERBITAN BATCH BERBASIS PROGRESS (CHUNKED AJAX: KELAS & EVENT)
    // =========================================================================
    public function batch()
    {
        $this->assertAdminOnly();
        $activeTab = (string) ($this->request->getGet('tab') ?: 'learning');
        if (! in_array($activeTab, ['learning', 'event'], true)) {
            $activeTab = 'learning';
        }
        $selectedClassId = (int) $this->request->getGet('class_id');
        $selectedEventId = (int) $this->request->getGet('event_id');

        $learningClasses = $this->db->table('learning_classes lc')
            ->select([
                'lc.id', 'lc.code', 'lc.name AS class_name', 'lc.status AS class_status',
                'co.title AS course_title', 'p.title AS program_title',
                'COUNT(DISTINCT e.id) AS total_enrolled',
                'COUNT(DISTINCT CASE WHEN (e.certificate_eligible_at IS NOT NULL OR e.status IN ("completed","passed")) AND lc.certificate_enabled = 1 THEN e.id END) AS total_eligible',
                'COUNT(DISTINCT CASE WHEN c.id IS NOT NULL AND c.status = "issued" THEN e.id END) AS total_certified',
                'COUNT(DISTINCT CASE WHEN c.id IS NOT NULL AND c.status IN ("revoked","expired") THEN e.id END) AS total_revoked',
            ])
            ->join('courses co', 'co.id = lc.course_id', 'left')
            ->join('programs p', 'p.id = co.program_id', 'left')
            ->join('enrollments e', 'e.class_id = lc.id', 'left')
            ->join('certificates c', 'c.source_type = "learning_enrollment" AND c.source_id = e.id', 'left')
            ->where('lc.deleted_at IS NULL')
            ->groupBy('lc.id')
            ->orderBy('lc.id', 'DESC')
            ->get()->getResultArray();

        $events = $this->db->table('events ev')
            ->select([
                'ev.id', 'ev.title', 'ev.type', 'ev.start_at', 'ev.end_at', 'ev.status AS event_status',
                'COUNT(DISTINCT er.id) AS total_registered',
                'COUNT(DISTINCT CASE WHEN a.status = "present" AND er.status IN ("registered","confirmed","promoted","attended","present","completed") AND ev.certificate_enabled = 1 THEN er.id END) AS total_present',
                'COUNT(DISTINCT CASE WHEN c.id IS NOT NULL AND c.status = "issued" THEN er.id END) AS total_certified',
                'COUNT(DISTINCT CASE WHEN c.id IS NOT NULL AND c.status IN ("revoked","expired") THEN er.id END) AS total_revoked',
            ])
            ->join('event_registrations er', 'er.event_id = ev.id', 'left')
            ->join('attendances a', 'a.event_registration_id = er.id', 'left')
            ->join('certificates c', 'c.source_type = "event_registration" AND c.source_id = er.id', 'left')
            ->where('ev.deleted_at IS NULL')
            ->groupBy('ev.id')
            ->orderBy('COALESCE(ev.start_at, ev.created_at)', 'DESC', false)
            ->get()->getResultArray();

        $learningTemplates = $this->templates->where('is_active', 1)->where('source_type', 'learning')->orderBy('name', 'ASC')->findAll();
        $eventTemplates    = $this->templates->where('is_active', 1)->where('source_type', 'event')->orderBy('name', 'ASC')->findAll();

        return view('main/workspace/pages/admin/certificates/batch', array_merge(
            $this->baseViewData('Penerbitan Batch Sertifikat (Progress)', [['label' => 'Batch Progress', 'url' => '']]),
            compact('activeTab', 'selectedClassId', 'selectedEventId', 'learningClasses', 'events', 'learningTemplates', 'eventTemplates')
        ));
    }

    public function processLearningBatch()
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $actorId        = $this->assertAdminOnly();
        $action         = (string) ($this->request->getPost('action') ?: $this->request->getGet('action'));
        $classId        = (int) $this->request->getPost('class_id');
        $templateId     = (int) $this->request->getPost('template_id');
        $reissueRevoked = in_array((string) $this->request->getPost('reissue_revoked'), ['1', 'true', 'on'], true);

        if ($classId < 1) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'error' => 'Pilih kelas pembelajaran terlebih dahulu.']);
        }

        if ($action === 'prepare') {
            $enrollments = $this->db->table('enrollments e')
                ->distinct()
                ->select('e.id, e.user_id, u.name AS user_name')
                ->join('learning_classes lc', 'lc.id = e.class_id')
                ->join('users u', 'u.id = e.user_id', 'left')
                ->where('e.class_id', $classId)
                ->where('lc.certificate_enabled', 1)
                ->groupStart()
                    ->where('e.certificate_eligible_at IS NOT NULL')
                    ->orWhereIn('e.status', ['completed', 'passed'])
                ->groupEnd()
                ->orderBy('e.id', 'ASC')
                ->get()->getResultArray();

            if ($enrollments === []) {
                return $this->response->setJSON([
                    'ok' => false, 'total' => 0, 'pending_count' => 0, 'items' => [],
                    'error' => 'Belum ada peserta berstatus komplit/lulus pada kelas ini (atau sertifikat kelas belum diaktifkan).',
                ]);
            }

            $enrIds   = array_map(static fn($e) => (int) $e['id'], $enrollments);
            $certRows = $this->db->table('certificates')
                ->select('source_id, status')
                ->where('source_type', 'learning_enrollment')
                ->whereIn('source_id', $enrIds)
                ->get()->getResultArray();

            $certMap = [];
            foreach ($certRows as $cr) {
                $certMap[(int) $cr['source_id']] = (string) ($cr['status'] ?? '');
            }

            $pending = [];
            $already = 0;
            $revoked = 0;
            foreach ($enrollments as $e) {
                $eid   = (int) $e['id'];
                $st    = $certMap[$eid] ?? null;
                if ($st === 'issued') {
                    $already++;
                } elseif (in_array($st, ['revoked', 'expired'], true)) {
                    $revoked++;
                    if ($reissueRevoked) {
                        $pending[] = ['id' => $eid, 'name' => ($e['user_name'] ?: ('Peserta #' . $eid)) . ' [Terbit Ulang]'];
                    }
                } else {
                    $pending[] = ['id' => $eid, 'name' => $e['user_name'] ?: ('Peserta #' . $eid)];
                }
            }

            if ($pending === [] && $revoked > 0 && ! $reissueRevoked) {
                return $this->response->setJSON([
                    'ok'                => false,
                    'total'             => count($enrollments),
                    'pending_count'     => 0,
                    'already_certified' => $already,
                    'revoked_count'     => $revoked,
                    'items'             => [],
                    'error'             => "Semua peserta aktif sudah terbit ({$already}), sementara {$revoked} peserta berstatus Dicabut (revoked). Centang opsi \"Terbitkan ulang sertifikat dicabut\" jika ingin menerbitkan ulang.",
                ]);
            }

            return $this->response->setJSON([
                'ok'                => true,
                'total'             => count($enrollments),
                'pending_count'     => count($pending),
                'already_certified' => $already,
                'revoked_count'     => $revoked,
                'items'             => $pending,
                'chunk_size'        => 5,
            ]);
        }

        if ($action === 'chunk') {
            $chunkIds = array_values(array_filter(array_map('intval', (array) $this->request->getPost('chunk_ids')), static fn($v) => $v > 0));
            if ($chunkIds === []) {
                return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'error' => 'Chunk ID kosong.']);
            }
            $options = [];
            if ($templateId > 0) {
                $options['template_id'] = $templateId;
            }
            if ($reissueRevoked) {
                $options['reissue_revoked'] = true;
            }
            $results = [];
            $okCnt   = 0;
            $skipCnt = 0;
            $failCnt = 0;

            foreach ($chunkIds as $enrId) {
                $row  = $this->db->table('enrollments e')->select('e.id, u.name AS user_name')->join('users u', 'u.id = e.user_id', 'left')->where('e.id', $enrId)->get()->getRowArray();
                $name = $row['user_name'] ?? ('Peserta #' . $enrId);
                $ex   = $this->db->table('certificates')->where(['source_type' => 'learning_enrollment', 'source_id' => $enrId])->get()->getRowArray();
                if ($ex && ($ex['status'] ?? '') === 'issued') {
                    $skipCnt++;
                    $results[] = ['id' => $enrId, 'name' => $name, 'status' => 'skipped', 'cert_number' => $ex['certificate_number'] ?? '-', 'message' => 'Sudah terbit'];
                    continue;
                }
                if ($ex && in_array($ex['status'] ?? '', ['revoked', 'expired'], true) && ! $reissueRevoked) {
                    $skipCnt++;
                    $results[] = ['id' => $enrId, 'name' => $name, 'status' => 'skipped', 'cert_number' => $ex['certificate_number'] ?? '-', 'message' => 'Dilewati (berstatus dicabut)'];
                    continue;
                }
                try {
                    $cert = $this->generator->generateDirect('learning_enrollment', $enrId, $actorId, $options);
                    $okCnt++;
                    $results[] = ['id' => $enrId, 'name' => $name, 'status' => 'success', 'cert_number' => $cert['certificate_number'] ?? '-', 'message' => $ex ? 'Terbit ulang' : 'Terbit'];
                } catch (\Throwable $e) {
                    $failCnt++;
                    $results[] = ['id' => $enrId, 'name' => $name, 'status' => 'failed', 'message' => $e->getMessage()];
                }
            }

            return $this->response->setJSON(['ok' => true, 'processed' => count($results), 'success_count' => $okCnt, 'skipped_count' => $skipCnt, 'failed_count' => $failCnt, 'results' => $results]);
        }

        return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'error' => 'Aksi batch tidak dikenal.']);
    }

    public function processEventBatch()
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $actorId        = $this->assertAdminOnly();
        $action         = (string) ($this->request->getPost('action') ?: $this->request->getGet('action'));
        $eventId        = (int) $this->request->getPost('event_id');
        $templateId     = (int) $this->request->getPost('template_id');
        $reissueRevoked = in_array((string) $this->request->getPost('reissue_revoked'), ['1', 'true', 'on'], true);

        if ($eventId < 1) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'error' => 'Pilih event PBJ terlebih dahulu.']);
        }

        if ($action === 'prepare') {
            $attendees = $this->db->table('event_registrations er')
                ->distinct()
                ->select('er.id, er.user_id, u.name AS user_name')
                ->join('events ev', 'ev.id = er.event_id')
                ->join('attendances a', 'a.event_registration_id = er.id')
                ->join('users u', 'u.id = er.user_id', 'left')
                ->where('er.event_id', $eventId)
                ->where('ev.certificate_enabled', 1)
                ->whereIn('er.status', EventRegistrationStatus::ACCESS_RAW)
                ->where('a.status', 'present')
                ->orderBy('er.id', 'ASC')
                ->get()->getResultArray();

            if ($attendees === []) {
                return $this->response->setJSON([
                    'ok' => false, 'total' => 0, 'pending_count' => 0, 'items' => [],
                    'error' => 'Tidak ada peserta berstatus Hadir (present) pada event ini.',
                ]);
            }

            $regIds   = array_map(static fn($r) => (int) $r['id'], $attendees);
            $certRows = $this->db->table('certificates')
                ->select('source_id, status')
                ->where('source_type', 'event_registration')
                ->whereIn('source_id', $regIds)
                ->get()->getResultArray();

            $certMap = [];
            foreach ($certRows as $cr) {
                $certMap[(int) $cr['source_id']] = (string) ($cr['status'] ?? '');
            }

            $pending = [];
            $already = 0;
            $revoked = 0;
            foreach ($attendees as $r) {
                $rid = (int) $r['id'];
                $st  = $certMap[$rid] ?? null;
                if ($st === 'issued') {
                    $already++;
                } elseif (in_array($st, ['revoked', 'expired'], true)) {
                    $revoked++;
                    if ($reissueRevoked) {
                        $pending[] = ['id' => $rid, 'name' => ($r['user_name'] ?: ('Peserta #' . $rid)) . ' [Terbit Ulang]'];
                    }
                } else {
                    $pending[] = ['id' => $rid, 'name' => $r['user_name'] ?: ('Peserta #' . $rid)];
                }
            }

            if ($pending === [] && $revoked > 0 && ! $reissueRevoked) {
                return $this->response->setJSON([
                    'ok'                => false,
                    'total'             => count($attendees),
                    'pending_count'     => 0,
                    'already_certified' => $already,
                    'revoked_count'     => $revoked,
                    'items'             => [],
                    'error'             => "Semua peserta hadir sudah terbit ({$already}), sementara {$revoked} peserta berstatus Dicabut (revoked). Centang opsi \"Terbitkan ulang sertifikat dicabut\" jika ingin menerbitkan ulang.",
                ]);
            }

            return $this->response->setJSON([
                'ok'                => true,
                'total'             => count($attendees),
                'pending_count'     => count($pending),
                'already_certified' => $already,
                'revoked_count'     => $revoked,
                'items'             => $pending,
                'chunk_size'        => 5,
            ]);
        }

        if ($action === 'chunk') {
            $chunkIds = array_values(array_filter(array_map('intval', (array) $this->request->getPost('chunk_ids')), static fn($v) => $v > 0));
            if ($chunkIds === []) {
                return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'error' => 'Chunk ID kosong.']);
            }
            $options = [];
            if ($templateId > 0) {
                $options['template_id'] = $templateId;
            }
            if ($reissueRevoked) {
                $options['reissue_revoked'] = true;
            }
            $results = [];
            $okCnt   = 0;
            $skipCnt = 0;
            $failCnt = 0;

            foreach ($chunkIds as $regId) {
                $row  = $this->db->table('event_registrations er')->select('er.id, u.name AS user_name')->join('users u', 'u.id = er.user_id', 'left')->where('er.id', $regId)->get()->getRowArray();
                $name = $row['user_name'] ?? ('Peserta #' . $regId);
                $ex   = $this->db->table('certificates')->where(['source_type' => 'event_registration', 'source_id' => $regId])->get()->getRowArray();
                if ($ex && ($ex['status'] ?? '') === 'issued') {
                    $skipCnt++;
                    $results[] = ['id' => $regId, 'name' => $name, 'status' => 'skipped', 'cert_number' => $ex['certificate_number'] ?? '-', 'message' => 'Sudah terbit'];
                    continue;
                }
                if ($ex && in_array($ex['status'] ?? '', ['revoked', 'expired'], true) && ! $reissueRevoked) {
                    $skipCnt++;
                    $results[] = ['id' => $regId, 'name' => $name, 'status' => 'skipped', 'cert_number' => $ex['certificate_number'] ?? '-', 'message' => 'Dilewati (berstatus dicabut)'];
                    continue;
                }
                try {
                    $cert = $this->generator->generateDirect('event_registration', $regId, $actorId, $options);
                    $okCnt++;
                    $results[] = ['id' => $regId, 'name' => $name, 'status' => 'success', 'cert_number' => $cert['certificate_number'] ?? '-', 'message' => $ex ? 'Terbit ulang' : 'Terbit'];
                } catch (\Throwable $e) {
                    $failCnt++;
                    $results[] = ['id' => $regId, 'name' => $name, 'status' => 'failed', 'message' => $e->getMessage()];
                }
            }

            return $this->response->setJSON(['ok' => true, 'processed' => count($results), 'success_count' => $okCnt, 'skipped_count' => $skipCnt, 'failed_count' => $failCnt, 'results' => $results]);
        }

        return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'error' => 'Aksi batch tidak dikenal.']);
    }

    // =========================================================================
    // 3. DESAIN TEMPLATE & PLACEHOLDER INTERAKTIF
    // =========================================================================
    public function templates()
    {
        $this->assertAdminOnly();
        $rawItems = $this->templates->orderBy('is_active', 'DESC')->orderBy('id', 'DESC')->findAll();
        $items    = [];

        foreach ($rawItems as $row) {
            $payload = json_decode((string) ($row['template_payload'] ?? ''), true) ?: [];
            $scope   = $payload['target_scope'] ?? 'global';
            $target  = 'Seluruh Arena Belajar (Default)';
            if ($row['source_type'] === 'event') {
                $evId = (int) ($payload['event_id'] ?? 0);
                if ($evId > 0) {
                    $ev     = $this->db->table('events')->select('title')->where('id', $evId)->get()->getRowArray();
                    $target = $ev ? $ev['title'] : "Event #{$evId}";
                } else {
                    $target = 'Template Event (Belum Diikat)';
                }
            } elseif ($scope === 'program' && ! empty($payload['program_id'])) {
                $p      = $this->db->table('programs')->select('title')->where('id', (int) $payload['program_id'])->get()->getRowArray();
                $target = 'Program: ' . ($p['title'] ?? '#' . $payload['program_id']);
            } elseif ($scope === 'course' && ! empty($payload['course_id'])) {
                $c      = $this->db->table('courses')->select('title')->where('id', (int) $payload['course_id'])->get()->getRowArray();
                $target = 'Course: ' . ($c['title'] ?? '#' . $payload['course_id']);
            } elseif ($scope === 'class' && ! empty($payload['class_id'])) {
                $cl     = $this->db->table('learning_classes')->select('name')->where('id', (int) $payload['class_id'])->get()->getRowArray();
                $target = 'Kelas: ' . ($cl['name'] ?? '#' . $payload['class_id']);
            }
            $row['target_scope']      = $scope;
            $row['target_title']      = $target;
            $row['placeholder_count'] = count((array) ($payload['pdf_placeholders'] ?? []));
            $row['layout_mode']       = (string) ($payload['layout_mode'] ?? 'pdf_placeholders');
            $items[]                  = $row;
        }

        return view('main/workspace/pages/admin/certificates/templates', array_merge(
            $this->baseViewData('Desain Template Sertifikat', [['label' => 'Template', 'url' => '']]),
            ['items' => $items]
        ));
    }

    public function templateForm(?int $id = null)
    {
        $this->assertAdminOnly();
        $item = null;
        if ($id !== null && $id > 0) {
            $item = $this->templates->find($id);
            if (! $item) {
                throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Template sertifikat tidak ditemukan.');
            }
        }

        $hierarchy = $this->loadHierarchyOptions($id);
        $renderer  = new CertificateTemplateRenderer();
        $payload   = $item ? $renderer->decodePayload($item['template_payload'] ?? null) : $this->defaultPayload();

        // Auto-sync PDF background placeholder inspection when editing PDF with empty placeholder map
        if ($item && empty($payload['pdf_placeholders'])) {
            $bgPath = $renderer->getBackgroundPhysicalPath($item);
            if ($bgPath && is_file($bgPath) && strtolower(pathinfo($bgPath, PATHINFO_EXTENSION)) === 'pdf') {
                $insp = (new CertificatePdfPlaceholderService())->inspectPdf($bgPath);
                if (! empty($insp['placeholders'])) {
                    $payload['pdf_placeholders'] = $insp['placeholders'];
                }
                if (! empty($insp['page_width_mm'])) {
                    $payload['page_width_mm']  = $insp['page_width_mm'];
                    $payload['page_height_mm'] = $insp['page_height_mm'];
                }
            }
        }

        $sampleMap             = $this->buildSamplePlaceholderMap($item ?: ['source_type' => 'learning', 'template_payload' => $payload]);
        $availablePlaceholders = CertificateTemplateRenderer::getAvailablePlaceholders();
        $bgPhysical            = $item ? $renderer->getBackgroundPhysicalPath($item) : null;
        $bgExt                 = $bgPhysical ? strtolower(pathinfo($bgPhysical, PATHINFO_EXTENSION)) : '';
        $sampleQrUri           = (new CertificateQrGenerator())->generate(bin2hex(random_bytes(16)));

        return view('main/workspace/pages/admin/certificates/template_form', array_merge(
            $this->baseViewData($item ? 'Desainer Template: ' . $item['name'] : 'Buat Template Sertifikat Baru', [
                ['label' => 'Template', 'url' => route_to('workspace.admin.certificates.templates')],
                ['label' => $item ? 'Ubah #' . $id : 'Tambah', 'url' => ''],
            ]),
            compact('item', 'payload', 'hierarchy', 'sampleMap', 'availablePlaceholders', 'bgExt', 'sampleQrUri')
        ));
    }

    public function saveTemplate()
    {
        $actorId    = $this->assertAdminOnly();
        $templateId = (int) $this->request->getPost('id');
        $isEdit     = $templateId > 0;
        $before     = $isEdit ? $this->templates->find($templateId) : null;
        if ($isEdit && ! $before) {
            return redirect()->to(route_to('workspace.admin.certificates.templates'))->with('error', 'Template tidak ditemukan.');
        }

        try {
            if (! $this->validate(['name' => 'required|max_length[255]', 'source_type' => 'required|in_list[learning,event]'])) {
                throw new RuntimeException('Validasi gagal: ' . implode('; ', $this->validator->getErrors()));
            }

            $sourceType = (string) $this->request->getPost('source_type');
            $payload    = $this->sanitizePayload((array) $this->request->getPost('payload'));

            if ($before) {
                $beforePayload = json_decode((string) ($before['template_payload'] ?? ''), true) ?: [];
                if (empty($payload['background_path']) && ! empty($beforePayload['background_path'])) {
                    $payload['background_path'] = $beforePayload['background_path'];
                }
                if (empty($payload['background_original_name']) && ! empty($beforePayload['background_original_name'])) {
                    $payload['background_original_name'] = $beforePayload['background_original_name'];
                }
            }

            $this->validateScopeAndLock($sourceType, $payload, $isEdit ? $templateId : null);

            $now       = date('Y-m-d H:i:s');
            $bgAssetId = $before ? ($before['background_file_id'] ? (int) $before['background_file_id'] : null) : null;

            if ($this->request->getPost('remove_background') == '1') {
                $bgAssetId = null;
                unset($payload['background_path'], $payload['background_original_name']);
            }

            $bgFile = $this->request->getFile('background_file');
            if ($bgFile && $bgFile->isValid() && ! $bgFile->hasMoved()) {
                $up                                  = $this->handleBackgroundUpload($bgFile, $actorId, $templateId);
                $bgAssetId                           = $up['asset_id'];
                $payload['background_path']          = $up['relative_path'];
                $payload['background_original_name'] = $up['original_name'];

                if ($up['extension'] === 'pdf') {
                    $insp = (new CertificatePdfPlaceholderService())->inspectPdf($up['full_path']);
                    if (! empty($insp['page_width_mm'])) {
                        $payload['page_width_mm']  = $insp['page_width_mm'];
                        $payload['page_height_mm'] = $insp['page_height_mm'];
                    }
                    if (empty($payload['pdf_placeholders']) && ! empty($insp['placeholders'])) {
                        $payload['pdf_placeholders'] = $insp['placeholders'];
                        $payload['layout_mode']      = 'pdf_placeholders';
                    }
                }
            }

            $data = [
                'name'               => trim((string) $this->request->getPost('name')),
                'source_type'        => $sourceType,
                'template_payload'   => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'background_file_id' => $bgAssetId,
                'is_active'          => $this->request->getPost('is_active') ? 1 : 0,
                'updated_by'         => $actorId,
                'updated_at'         => $now,
            ];

            if ($isEdit) {
                $this->db->table('certificate_templates')->where('id', $templateId)->update($data);
                $savedId = $templateId;
                $this->audit->log($actorId, 'certificate_template.updated', 'certificate', 'certificate_template', $savedId);
            } else {
                $data['created_by'] = $actorId;
                $data['created_at'] = $now;
                $this->db->table('certificate_templates')->insert($data);
                $savedId = (int) $this->db->insertID();
                if ($bgAssetId > 0) {
                    $this->db->table('file_assets')->where('id', $bgAssetId)->update(['resource_id' => $savedId]);
                }
                $this->audit->log($actorId, 'certificate_template.created', 'certificate', 'certificate_template', $savedId);
            }

            return redirect()->to(route_to('workspace.admin.certificates.templates.edit', $savedId))->with('ws_status_modal', [
                'type'    => 'success',
                'title'   => $isEdit ? 'Template Diperbarui' : 'Template Baru Disimpan',
                'message' => 'Desain &amp; koordinat placeholder template sertifikat telah tersimpan.',
                'badge'   => count($payload['pdf_placeholders'] ?? []) . ' Placeholder',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function inspectPdf()
    {
        $this->assertAdminOnly();
        try {
            $file       = $this->request->getFile('background_file');
            $templateId = (int) $this->request->getPost('template_id');
            $tempPath   = null;

            if ($file && $file->isValid() && ! $file->hasMoved()) {
                if (strtolower($file->getClientExtension()) !== 'pdf') {
                    return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'File inspeksi harus berformat PDF.']);
                }
                $tempPath = $file->getTempName();
            } elseif ($templateId > 0) {
                $tpl = $this->templates->find($templateId);
                if ($tpl) {
                    $tempPath = (new CertificateTemplateRenderer())->getBackgroundPhysicalPath($tpl);
                }
            }

            if (! $tempPath || ! is_file($tempPath)) {
                return $this->response->setStatusCode(400)->setJSON(['status' => 'error', 'message' => 'File PDF tidak ditemukan untuk diinspeksi.']);
            }

            $insp = (new CertificatePdfPlaceholderService())->inspectPdf($tempPath);

            return $this->response->setJSON([
                'status'         => 'ok',
                'page_width_pt'  => $insp['page_width_pt'],
                'page_height_pt' => $insp['page_height_pt'],
                'page_width_mm'  => $insp['page_width_mm'],
                'page_height_mm' => $insp['page_height_mm'],
                'orientation'    => $insp['orientation'],
                'placeholders'   => $insp['placeholders'],
                'count'          => count($insp['placeholders']),
            ]);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON(['status' => 'error', 'message' => 'Gagal inspeksi PDF: ' . $e->getMessage()]);
        }
    }

    public function livePreviewPdf()
    {
        $this->assertAdminOnly();
        try {
            $sourceType = (string) ($this->request->getPost('source_type') ?: 'learning');
            $templateId = (int) $this->request->getPost('template_id');
            $payload    = $this->sanitizePayload((array) $this->request->getPost('payload'));

            $tempPdfPath = null;
            $cleanupTemp = false;

            $bgFile = $this->request->getFile('background_file');
            if ($bgFile && $bgFile->isValid() && ! $bgFile->hasMoved()) {
                $ext     = strtolower($bgFile->getClientExtension());
                $tempDir = WRITEPATH . 'uploads/certificates/tmp';
                if (! is_dir($tempDir)) {
                    @mkdir($tempDir, 0755, true);
                }
                $tmpName                    = 'live_ws_' . bin2hex(random_bytes(5)) . '.' . $ext;
                $bgFile->move($tempDir, $tmpName);
                $tempPdfPath                = $tempDir . DIRECTORY_SEPARATOR . $tmpName;
                $cleanupTemp                = true;
                $payload['background_path'] = 'uploads/certificates/tmp/' . $tmpName;
            } elseif ($templateId > 0) {
                $existing = $this->templates->find($templateId);
                if ($existing) {
                    $exPayload = json_decode((string) ($existing['template_payload'] ?? ''), true) ?: [];
                    if (! empty($exPayload['background_path'])) {
                        $payload['background_path'] = $exPayload['background_path'];
                    }
                    $tempPdfPath = (new CertificateTemplateRenderer())->getBackgroundPhysicalPath($existing);
                }
            }

            $mockTemplate = [
                'id'                 => $templateId ?: 999,
                'name'               => (string) ($this->request->getPost('name') ?: 'Pratinjau Template Sertifikat'),
                'source_type'        => $sourceType,
                'template_payload'   => $payload,
                'background_file_id' => null,
                'is_active'          => 1,
            ];

            $mockData = $this->buildMockData($mockTemplate);
            $html     = (new CertificateTemplateRenderer())->render($mockData, $mockTemplate);

            $sampleQr = (new CertificateQrGenerator())->generate(bin2hex(random_bytes(32)));
            $qrTag    = '<img alt="QR Sample" src="' . htmlspecialchars($sampleQr, ENT_QUOTES, 'UTF-8') . '" style="width:140px;height:140px;border:1px solid #cbd5e1;padding:4px;background:#fff;" />';
            $html     = str_replace(['<!--CERTIFICATE_QR_PLACEHOLDER-->', '__QR_BLOCK__', '{{qr_code}}', '{{qr_block}}'], $qrTag, $html);

            $pdfBytes = (new CertificatePdfGenerator())->generate($html, $tempPdfPath ?: $mockTemplate);
            if ($cleanupTemp && $tempPdfPath && is_file($tempPdfPath)) {
                @unlink($tempPdfPath);
            }

            return $this->response
                ->setHeader('Content-Type', 'application/pdf')
                ->setHeader('Content-Disposition', 'inline; filename="live_preview_ws.pdf"')
                ->setHeader('Cache-Control', 'no-store')
                ->setBody($pdfBytes);
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setBody('Gagal membuat pratinjau PDF: ' . $e->getMessage());
        }
    }

    public function serveBackgroundFile(int $id)
    {
        $this->assertAdminOnly();
        $tpl = $this->templates->find($id);
        if (! $tpl) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Template tidak ditemukan.');
        }

        $path = (new CertificateTemplateRenderer())->getBackgroundPhysicalPath($tpl);
        if (! $path || ! is_file($path)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('File background template tidak ditemukan.');
        }

        $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'pdf'        => 'application/pdf',
            'png'        => 'image/png',
            'jpg', 'jpeg' => 'image/jpeg',
            default      => 'application/octet-stream',
        };

        return $this->response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Cache-Control', 'private, max-age=300')
            ->setBody((string) file_get_contents($path));
    }

    public function previewTemplatePdf(int $id)
    {
        $this->assertAdminOnly();
        $tpl = $this->templates->find($id);
        if (! $tpl) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Template tidak ditemukan.');
        }

        $mockData = $this->buildMockData($tpl);
        $html     = (new CertificateTemplateRenderer())->render($mockData, $tpl);
        $sampleQr = (new CertificateQrGenerator())->generate(bin2hex(random_bytes(32)));
        $qrTag    = '<img alt="QR Sample" src="' . htmlspecialchars($sampleQr, ENT_QUOTES, 'UTF-8') . '" style="width:140px;height:140px;border:1px solid #cbd5e1;padding:4px;background:#fff;" />';
        $html     = str_replace(['<!--CERTIFICATE_QR_PLACEHOLDER-->', '__QR_BLOCK__', '{{qr_code}}', '{{qr_block}}'], $qrTag, $html);

        $pdfBytes = (new CertificatePdfGenerator())->generate($html, $tpl);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="preview_template_' . $id . '.pdf"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($pdfBytes);
    }

    public function toggleTemplate(int $id, int $active)
    {
        $actorId = $this->assertAdminOnly();
        $row     = $this->templates->find($id);
        if (! $row) {
            return redirect()->back()->with('error', 'Template tidak ditemukan.');
        }

        $flag = $active === 1 ? 1 : 0;
        if ($flag === 1) {
            $payload = json_decode((string) ($row['template_payload'] ?? ''), true) ?: [];
            try {
                $this->validateScopeAndLock((string) $row['source_type'], $payload, $id);
            } catch (RuntimeException $e) {
                return redirect()->back()->with('error', $e->getMessage());
            }
        }

        $this->db->table('certificate_templates')->where('id', $id)->update([
            'is_active'  => $flag,
            'updated_by' => $actorId,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->audit->log($actorId, $flag ? 'certificate_template.activated' : 'certificate_template.deactivated', 'certificate', 'certificate_template', $id);

        return redirect()->to(route_to('workspace.admin.certificates.templates'))
            ->with('success', $flag ? 'Template sertifikat diaktifkan.' : 'Template sertifikat dinonaktifkan.');
    }

    public function deleteTemplate(int $id)
    {
        $actorId = $this->assertAdminOnly();
        $usedCnt = (int) $this->db->table('certificates')->where('template_id', $id)->countAllResults();
        if ($usedCnt > 0) {
            return redirect()->back()->with('error', "Template sudah digunakan oleh {$usedCnt} sertifikat terbit. Nonaktifkan saja bila tidak ingin dipakai lagi.");
        }
        $this->db->table('certificate_templates')->where('id', $id)->delete();
        $this->audit->log($actorId, 'certificate_template.deleted', 'certificate', 'certificate_template', $id);
        return redirect()->to(route_to('workspace.admin.certificates.templates'))->with('success', 'Template berhasil dihapus.');
    }

    // =========================================================================
    // 4. INTERNAL TEMPLATE DESIGNER HELPERS (REUSED LOGIC)
    // =========================================================================
    private function loadHierarchyOptions(?int $excludeId = null): array
    {
        return [
            'programs'       => $this->db->table('programs')->select('id, title')->where('deleted_at IS NULL')->orderBy('title', 'ASC')->get()->getResultArray(),
            'courses'        => $this->db->table('courses')->select('id, program_id, title')->where('deleted_at IS NULL')->orderBy('title', 'ASC')->get()->getResultArray(),
            'classes'        => $this->db->table('learning_classes lc')->select('lc.id, lc.course_id, lc.name, co.program_id, co.title AS course_title')->join('courses co', 'co.id = lc.course_id', 'left')->where('lc.deleted_at IS NULL')->orderBy('lc.name', 'ASC')->get()->getResultArray(),
            'events'         => $this->db->table('events')->select('id, title, type, mode, start_at')->where('deleted_at IS NULL')->orderBy('start_at', 'DESC')->get()->getResultArray(),
            'lockInfo'       => $this->templates->getLearningHierarchyLockInfo($excludeId),
            'assignedEvents' => $this->templates->getAssignedEventMap($excludeId),
        ];
    }

    private function validateScopeAndLock(string $sourceType, array &$payload, ?int $templateId = null): void
    {
        if ($sourceType === 'event') {
            $eventId = (int) ($payload['event_id'] ?? $this->request->getPost('event_id'));
            if ($eventId < 1) {
                throw new RuntimeException('Harap pilih Event / Agenda untuk template sertifikat ini.');
            }
            $ev = $this->db->table('events')->where('id', $eventId)->where('deleted_at IS NULL')->get()->getRowArray();
            if (! $ev) {
                throw new RuntimeException('Event yang dipilih tidak ditemukan.');
            }
            $assigned = $this->templates->getAssignedEventMap($templateId);
            if (isset($assigned[$eventId])) {
                throw new RuntimeException("Event \"{$ev['title']}\" sudah memiliki template aktif (\"{$assigned[$eventId]['template_name']}\").");
            }
            $payload['target_scope'] = 'event';
            $payload['event_id']     = $eventId;
            $payload['event_title']  = $ev['title'];
            $payload['event_type']   = $ev['type'];
            return;
        }

        $scope = (string) ($payload['target_scope'] ?? $this->request->getPost('target_scope') ?? 'global');
        if (! in_array($scope, ['program', 'course', 'class', 'global'], true)) {
            $scope = 'global';
        }
        $lockInfo = $this->templates->getLearningHierarchyLockInfo($templateId);

        if ($scope === 'program') {
            $programId = (int) ($payload['program_id'] ?? $this->request->getPost('program_id'));
            $prog      = $this->db->table('programs')->where('id', $programId)->where('deleted_at IS NULL')->get()->getRowArray();
            if (! $prog) {
                throw new RuntimeException('Program pembelajaran tidak ditemukan.');
            }
            if (isset($lockInfo['locked_programs'][$programId])) {
                throw new RuntimeException("Program \"{$prog['title']}\" sudah memiliki template aktif.");
            }
            $payload['target_scope']  = 'program';
            $payload['program_id']    = $programId;
            $payload['program_title'] = $prog['title'];
            $payload['course_id']     = 0;
            $payload['class_id']      = 0;
            return;
        }

        if ($scope === 'course') {
            $courseId = (int) ($payload['course_id'] ?? $this->request->getPost('course_id'));
            $course   = $this->db->table('courses')->where('id', $courseId)->where('deleted_at IS NULL')->get()->getRowArray();
            if (! $course) {
                throw new RuntimeException('Course pembelajaran tidak ditemukan.');
            }
            $progId = (int) ($course['program_id'] ?? 0);
            if ($progId > 0 && isset($lockInfo['locked_programs'][$progId])) {
                throw new RuntimeException("Course terkunci karena Program induknya sudah memiliki template aktif.");
            }
            if (isset($lockInfo['locked_courses'][$courseId])) {
                throw new RuntimeException("Course \"{$course['title']}\" sudah memiliki template aktif.");
            }
            $payload['target_scope'] = 'course';
            $payload['course_id']    = $courseId;
            $payload['course_title'] = $course['title'];
            $payload['program_id']   = $progId;
            $payload['class_id']     = 0;
            return;
        }

        if ($scope === 'class') {
            $classId = (int) ($payload['class_id'] ?? $this->request->getPost('class_id'));
            $class   = $this->db->table('learning_classes lc')->select('lc.id, lc.course_id, lc.name, co.program_id, co.title AS course_title')->join('courses co', 'co.id = lc.course_id', 'left')->where('lc.id', $classId)->where('lc.deleted_at IS NULL')->get()->getRowArray();
            if (! $class) {
                throw new RuntimeException('Kelas pembelajaran tidak ditemukan.');
            }
            $progId   = (int) ($class['program_id'] ?? 0);
            $courseId = (int) ($class['course_id'] ?? 0);
            if (($progId > 0 && isset($lockInfo['locked_programs'][$progId])) || ($courseId > 0 && isset($lockInfo['locked_courses'][$courseId]))) {
                throw new RuntimeException("Kelas terkunci oleh template Program/Course induknya.");
            }
            if (isset($lockInfo['locked_classes'][$classId])) {
                throw new RuntimeException("Kelas \"{$class['name']}\" sudah memiliki template khusus aktif.");
            }
            $payload['target_scope'] = 'class';
            $payload['class_id']     = $classId;
            $payload['class_name']   = $class['name'];
            $payload['course_id']    = $courseId;
            $payload['program_id']   = $progId;
            return;
        }

        $payload['target_scope'] = 'global';
        $payload['program_id']   = 0;
        $payload['course_id']    = 0;
        $payload['class_id']     = 0;
    }

    private function handleBackgroundUpload($file, int $actorId, int $templateId): array
    {
        $ext = strtolower($file->getClientExtension());
        if (! in_array($ext, ['png', 'jpg', 'jpeg', 'pdf'], true)) {
            throw new RuntimeException('Format file harus PDF, PNG, atau JPG.');
        }

        $targetDir = WRITEPATH . 'uploads/certificates/templates';
        if (! is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $storedName = 'template_' . ($templateId ?: 'new') . '_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
        $file->move($targetDir, $storedName);
        $fullPath     = $targetDir . DIRECTORY_SEPARATOR . $storedName;
        $relativePath = 'uploads/certificates/templates/' . $storedName;
        $now          = date('Y-m-d H:i:s');

        $this->db->table('file_assets')->insert([
            'disk'             => 'local',
            'path'             => $relativePath,
            'original_name'    => $file->getClientName(),
            'stored_name'      => $storedName,
            'extension'        => $ext,
            'mime_type'        => $file->getClientMimeType(),
            'size_bytes'       => (int) @filesize($fullPath),
            'checksum'         => @hash_file('sha256', $fullPath) ?: null,
            'visibility'       => 'public',
            'lifecycle_status' => 'available',
            'resource_type'    => 'certificate_template',
            'resource_id'      => $templateId ?: null,
            'uploaded_by'      => $actorId,
            'available_at'     => $now,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        return [
            'asset_id'      => (int) $this->db->insertID(),
            'relative_path' => $relativePath,
            'full_path'     => $fullPath,
            'original_name' => $file->getClientName(),
            'extension'     => $ext,
        ];
    }

    private function sanitizePayload(array $raw): array
    {
        $rawLayoutMode = (string) ($raw['layout_mode'] ?? 'pdf_placeholders');
        $layoutMode    = in_array($rawLayoutMode, ['pdf_placeholders', 'auto_overlay', 'custom_html'], true)
            ? $rawLayoutMode
            : 'pdf_placeholders';

        $rawPh = [];
        if (! empty($raw['pdf_placeholders_json']) && is_string($raw['pdf_placeholders_json'])) {
            $dec = json_decode($raw['pdf_placeholders_json'], true);
            if (is_array($dec)) {
                $rawPh = $dec;
            }
        } elseif (! empty($raw['pdf_placeholders']) && is_array($raw['pdf_placeholders'])) {
            $rawPh = $raw['pdf_placeholders'];
        }

        $cleanPh = [];
        foreach ($rawPh as $idx => $ph) {
            if (! is_array($ph) || empty($ph['tag'])) {
                continue;
            }
            $tag = trim((string) $ph['tag']);
            if (! str_starts_with($tag, '{{') && $tag !== '__QR_BLOCK__') {
                $tag = '{{' . trim($tag, '{} ') . '}}';
            }
            $key      = trim($tag, '{} ');
            $isQr     = in_array($tag, ['{{qr_code}}', '{{qr_block}}', '__QR_BLOCK__'], true) || ($ph['type'] ?? '') === 'qr';
            $isSig    = in_array($tag, ['{{tanda_tangan}}', '{{stempel_tte}}', '{{segel_digital}}'], true) || ($ph['type'] ?? '') === 'signature';
            $type     = $isQr ? 'qr' : ($isSig ? 'signature' : 'text');
            $isLocked = ! empty($ph['locked']);

            $xPct     = round(max(0.0, min(100.0, (float) ($ph['x_pct'] ?? 50.0))), 2);
            $yPct     = round(max(0.0, min(100.0, (float) ($ph['y_pct'] ?? 50.0))), 2);
            $rawAlign = (string) ($ph['align'] ?? 'center');
            $align    = in_array($rawAlign, ['left', 'center', 'right'], true) ? $rawAlign : 'center';
            $qrSize   = max(40, min(320, (int) ($ph['qr_size'] ?? 80)));

            // Jika posisi dikunci pada tag TTD atau QR, paksakan tetap pada titik paten
            if ($isLocked && $isSig) {
                $xPct  = 64.0;
                $yPct  = 68.0;
                $align = 'left';
            } elseif ($isLocked && $isQr) {
                $xPct   = 9.0;
                $yPct   = 76.0;
                $align  = 'center';
                $qrSize = 80;
            }

            $cleanPh[] = [
                'id'          => (string) ($ph['id'] ?? ('ph_' . ($idx + 1))),
                'tag'         => $tag,
                'key'         => $key,
                'label'       => mb_substr((string) ($ph['label'] ?? $key), 0, 120),
                'type'        => $type,
                'x_pct'       => $xPct,
                'y_pct'       => $yPct,
                'orig_x_pct'  => round(max(0.0, min(100.0, (float) ($ph['orig_x_pct'] ?? $xPct))), 2),
                'orig_y_pct'  => round(max(0.0, min(100.0, (float) ($ph['orig_y_pct'] ?? $yPct))), 2),
                'orig_w_pct'  => round(max(1.0, min(100.0, (float) ($ph['orig_w_pct'] ?? 20.0))), 2),
                'orig_h_pct'  => round(max(1.0, min(50.0, (float) ($ph['orig_h_pct'] ?? 4.5))), 2),
                'font_size'   => max(6, min(96, (int) ($ph['font_size'] ?? 16))),
                'font_weight' => (($ph['font_weight'] ?? 'normal') === 'bold') ? 'bold' : 'normal',
                'color'       => preg_match('/^#[0-9a-fA-F]{3,6}$/', (string) ($ph['color'] ?? '')) ? (string) $ph['color'] : '#0f172a',
                'align'       => $align,
                'mask_bg'     => ! empty($ph['mask_bg']),
                'mask_color'  => preg_match('/^#[0-9a-fA-F]{3,6}$/', (string) ($ph['mask_color'] ?? '')) ? (string) $ph['mask_color'] : '#ffffff',
                'qr_size'     => $qrSize,
                'locked'      => $isLocked,
            ];
        }

        $wMm = (float) ($raw['page_width_mm'] ?? 297.0);
        $hMm = (float) ($raw['page_height_mm'] ?? 210.0);

        $rawTte = (string) ($raw['tte_mode'] ?? 'visual_qr');
        $rawQr  = (string) ($raw['qr_position'] ?? 'right');

        $clean = [
            'layout_mode'      => $layoutMode,
            'pdf_placeholders' => $cleanPh,
            'page_width_mm'    => $wMm > 50 ? round($wMm, 2) : 297.0,
            'page_height_mm'   => $hMm > 50 ? round($hMm, 2) : 210.0,
            'body_html'        => mb_substr((string) ($raw['body_html'] ?? ''), 0, 60000),
            'css'              => mb_substr((string) ($raw['css'] ?? ''), 0, 20000),
            'issuer_name'      => trim((string) ($raw['issuer_name'] ?? '')) ?: 'Pemerintah Provinsi Lampung — Biro Pengadaan Barang dan Jasa',
            'signer_name'      => trim((string) ($raw['signer_name'] ?? '')) ?: 'Ir. S. Hendriyanto, S.T., M.T.',
            'signer_position'  => trim((string) ($raw['signer_position'] ?? '')) ?: 'Kepala Biro Pengadaan Barang dan Jasa',
            'signer_nip'       => trim((string) ($raw['signer_nip'] ?? '')) ?: '19730915 199902 1 001',
            'tte_mode'         => in_array($rawTte, ['visual_qr', 'cryptographic_pades'], true) ? $rawTte : 'visual_qr',
            'qr_position'      => in_array($rawQr, ['right', 'bottom'], true) ? $rawQr : 'right',
            'target_scope'     => $raw['target_scope'] ?? 'global',
            'certificate_code' => in_array(strtoupper(trim((string) ($raw['certificate_code'] ?? ''))), ['AB', 'EV', 'WB', 'BT', 'WS', 'SO', 'SM', 'PL', 'RK', 'KL'], true) ? strtoupper(trim((string) $raw['certificate_code'])) : '',
            'program_id'       => (int) ($raw['program_id'] ?? 0),
            'course_id'        => (int) ($raw['course_id'] ?? 0),
            'class_id'         => (int) ($raw['class_id'] ?? 0),
            'event_id'         => (int) ($raw['event_id'] ?? 0),
        ];

        if (! empty($raw['background_path'])) {
            $clean['background_path'] = (string) $raw['background_path'];
        }
        if (! empty($raw['background_original_name'])) {
            $clean['background_original_name'] = (string) $raw['background_original_name'];
        }

        return $clean;
    }

    private function defaultPayload(): array
    {
        return [
            'layout_mode'      => 'pdf_placeholders',
            'pdf_placeholders' => [],
            'page_width_mm'    => 297.0,
            'page_height_mm'   => 210.0,
            'body_html'        => '',
            'css'              => '',
            'issuer_name'      => 'Pemerintah Provinsi Lampung — Biro Pengadaan Barang dan Jasa',
            'signer_name'      => 'Ir. S. Hendriyanto, S.T., M.T.',
            'signer_position'  => 'Kepala Biro Pengadaan Barang dan Jasa',
            'signer_nip'       => '19730915 199902 1 001',
            'tte_mode'         => 'visual_qr',
            'qr_position'      => 'right',
            'target_scope'     => 'global',
            'certificate_code' => 'AB',
        ];
    }

    private function buildMockData(array $template): array
    {
        $isLearning = ($template['source_type'] ?? 'learning') === 'learning';
        $year       = date('Y');
        $tplPayload = is_array($template['template_payload'] ?? null)
            ? $template['template_payload']
            : (json_decode((string) ($template['template_payload'] ?? ''), true) ?: []);
        $certCode = strtoupper(trim((string) ($tplPayload['certificate_code'] ?? ''))) ?: ($isLearning ? 'AB' : 'WB');
        $certNumber = $isLearning ? "SERT-00035/AB-5/05/{$year}" : "SERT-00021/{$certCode}-1/05/{$year}";

        return [
            'certificate_id'        => 999,
            'certificate_number'    => $certNumber,
            'participant_name'      => 'Ir. Rizky Yulitanto, S.T., M.M.',
            'user_name'             => 'Ir. Rizky Yulitanto, S.T., M.M.',
            'user_email'            => 'peserta@lampungprov.go.id',
            'identity_label'        => 'NIP',
            'identity_number'       => '20000315 202321 1 002',
            'nip'                   => '20000315 202321 1 002',
            'institution_label'     => 'Instansi',
            'institution_name'      => 'Biro Pengadaan Barang dan Jasa Setda Prov. Lampung',
            'instansi'              => 'Biro Pengadaan Barang dan Jasa Setda Prov. Lampung',
            'unit_name'             => 'Bagian Pengelolaan Pengadaan Barang/Jasa',
            'unit_kerja'            => 'Bagian Pengelolaan Pengadaan Barang/Jasa',
            'position_name'         => 'Pengelola Pengadaan PBJ Ahli Muda',
            'jabatan'               => 'Pengelola Pengadaan PBJ Ahli Muda',
            'rank_grade'            => 'Pembina / IV.a',
            'pangkat_golongan'      => 'Pembina / IV.a',
            'tipe_peserta'          => 'Aparatur Sipil Negara (PNS)',
            'certificate_title'     => $isLearning ? 'Pengantar Pengadaan Barang/Jasa Pemerintah (Level 1)' : 'Bimtek Strategi Pengadaan Berkelanjutan & E-Katalog v6',
            'title'                 => $isLearning ? 'Pengantar Pengadaan Barang/Jasa Pemerintah (Level 1)' : 'Bimtek Strategi Pengadaan Berkelanjutan & E-Katalog v6',
            'nama_kelas'            => 'Batch I Tahun Anggaran ' . $year,
            'kode_kelas'            => 'KLS-PBJ-' . $year . '-001',
            'nama_program'          => 'Program Pengembangan Kompetensi PBJ',
            'tingkat_kursus'        => 'Tingkat Dasar (Level 1)',
            'lokasi_kegiatan'       => $isLearning ? 'Portal LMS BegawiPengadaan' : 'Bandar Lampung',
            'metode_kegiatan'       => $isLearning ? 'Daring' : 'Hybrid',
            'activity_type'         => $isLearning ? 'Arena Belajar PBJ' : 'Webinar / Bimtek PBJ',
            'kode_tipe'             => $certCode,
            'id_kegiatan'           => $isLearning ? 5 : 1,
            'jam_pelajaran'         => $isLearning ? '24 JP' : '4 JP',
            'durasi'                => $isLearning ? '1440 Menit' : '240 Menit',
            'final_score'           => '94.5',
            'predicate'             => 'Sangat Baik',
            'issued_at'             => date('Y-m-d H:i:s'),
            'city'                  => 'Bandar Lampung',
            'kota_terbit'           => 'Bandar Lampung',
            'signer_rank'           => 'Pembina Utama Muda / IV.c',
            'penandatangan_pangkat' => 'Pembina Utama Muda / IV.c',
            'event_start_at'        => date('Y-m-d 08:00:00', strtotime('-3 days')),
            'event_end_at'          => date('Y-m-d 16:00:00'),
            'verification_url'      => site_url('verifikasi-sertifikat'),
        ];
    }

    private function buildSamplePlaceholderMap(array $template): array
    {
        $renderer = new CertificateTemplateRenderer();
        $payload  = $renderer->decodePayload($template['template_payload'] ?? null);
        $mockData = $this->buildMockData($template);
        $rawMap   = $renderer->buildPlaceholderMap($mockData, $template, $payload);

        $cleanMap = [];
        foreach ($rawMap as $tag => $val) {
            $cleanMap[$tag] = html_entity_decode($val, ENT_QUOTES, 'UTF-8');
        }
        return $cleanMap;
    }
}
