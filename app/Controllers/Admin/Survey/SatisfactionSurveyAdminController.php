<?php

namespace App\Controllers\Admin\Survey;

use App\Controllers\BaseController;
use App\Models\SatisfactionSurveyModel;
use App\Services\AuditService;
use App\Services\Identity\AuthorizationService;

class SatisfactionSurveyAdminController extends BaseController
{
    private $db;

    public function __construct()
    {
        $this->db = \Config\Database::connect();
    }

    private function canManage(): bool
    {
        $auth = new AuthorizationService();
        return $auth->isSuperAdmin() || $auth->isAdmin() || $auth->can('survey.manage');
    }

    private function canExport(): bool
    {
        $auth = new AuthorizationService();
        return $auth->isSuperAdmin() || $auth->isAdmin() || $auth->canAny(['survey.manage', 'reports.export']);
    }

    private function forbidResponse(string $message)
    {
        if ($this->request->isAJAX()) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'  => 'error',
                'message' => $message,
            ]);
        }

        return $this->response->setStatusCode(403)->setBody(
            view('dashboard/errors/403', ['message' => $message])
        );
    }

    public function index()
    {
        $req = $this->request ?? service('request');

        $filterYear    = (int) ($req->getGet('tahun') ?: 0);
        $filterQuarter = (int) ($req->getGet('triwulan') ?: 0);
        $filterRole    = trim((string) ($req->getGet('peran') ?? ''));
        $filterRating  = (int) ($req->getGet('rating') ?: 0);
        $keyword       = trim((string) ($req->getGet('q') ?? ''));

        $yearArg    = $filterYear > 0 ? $filterYear : null;
        $quarterArg = ($filterQuarter >= 1 && $filterQuarter <= 4) ? $filterQuarter : null;

        // 1. Single Source of Truth IKM Analytics (identik dengan Portal Publik)
        $surveyModel = new SatisfactionSurveyModel();
        $analytics   = $surveyModel->getPublicSurveyResults($yearArg, $quarterArg);

        $panrbElements      = $analytics['panrb_elements'] ?? [];
        $totalResponses     = (int) ($analytics['total_responses'] ?? 0);
        $ikmScore           = (float) ($analytics['ikm_konversi'] ?? 0.0);
        $totalNrrTertimbang = (float) ($analytics['total_nrr_tertimbang'] ?? 0.0);
        $avgTotal           = (float) ($analytics['avg_weighted_5'] ?? $analytics['avg_overall'] ?? 0.0);
        $activeWeightTotal  = (float) ($analytics['active_weight_total'] ?? 100.0);
        $predicate          = $analytics['predicate'] ?? ['grade' => '-', 'label' => 'Belum Ada Penilaian', 'class' => 'secondary'];

        $mutuKategori     = $predicate['grade'] ?? '-';
        $kinerjaPelayanan = $predicate['label'] ?? 'Belum Ada Penilaian';
        $mutuBadgeClass   = match ($mutuKategori) {
            'A'     => 'bg-success-50 text-success-600 border border-success-200',
            'B'     => 'bg-primary-50 text-primary-600 border border-primary-200',
            'C'     => 'bg-warning-50 text-warning-600 border border-warning-200',
            'D'     => 'bg-danger-50 text-danger-600 border border-danger-200',
            default => 'bg-neutral-100 text-secondary-light border border-neutral-200',
        };

        $avgPersyaratan = (float) ($panrbElements['u1']['nrr'] ?? 0.0);
        $avgSistem      = (float) ($panrbElements['u2']['nrr'] ?? 0.0);
        $avgLayanan     = (float) ($panrbElements['u3']['nrr'] ?? 0.0);
        $avgMateri      = (float) ($panrbElements['u4']['nrr'] ?? 0.0);
        $ikmScale4      = $totalNrrTertimbang;

        // 2. Fetch raw survey_aspects for aspect management table
        $aspects = $this->db->table('survey_aspects')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        // 3. Available years & distinct roles for filter dropdowns
        $availableYears = [];
        try {
            $yearRows = $this->db->table('satisfaction_surveys')
                ->select('DISTINCT YEAR(created_at) AS yr', false)
                ->where('created_at IS NOT NULL', null, false)
                ->orderBy('yr', 'DESC')
                ->get()->getResultArray();
            foreach ($yearRows as $yrRow) {
                $y = (int) ($yrRow['yr'] ?? 0);
                if ($y > 0) {
                    $availableYears[] = $y;
                }
            }
        } catch (\Throwable) {
        }
        if (empty($availableYears)) {
            $availableYears[] = (int) date('Y');
        }

        $availableRoles = [];
        try {
            $roleRows = $this->db->table('satisfaction_surveys')
                ->select('DISTINCT respondent_role', false)
                ->where('respondent_role IS NOT NULL', null, false)
                ->where('respondent_role !=', '')
                ->orderBy('respondent_role', 'ASC')
                ->get()->getResultArray();
            $availableRoles = array_column($roleRows, 'respondent_role');
        } catch (\Throwable) {
        }

        // 4. Server-Side Paginated Responses (eliminates O(N) full-table memory/DOM spike)
        $listModel = new SatisfactionSurveyModel();
        if ($yearArg !== null) {
            $listModel->where('YEAR(created_at)', $yearArg);
        }
        if ($quarterArg !== null) {
            $listModel->where('QUARTER(created_at)', $quarterArg);
        }
        if ($filterRole !== '') {
            $listModel->where('respondent_role', $filterRole);
        }
        if ($filterRating >= 1 && $filterRating <= 5) {
            $listModel->where('rating_overall', $filterRating);
        }
        if ($keyword !== '') {
            $listModel->groupStart()
                ->like('ticket_number', $keyword)
                ->orLike('respondent_name', $keyword)
                ->orLike('respondent_institution', $keyword)
                ->orLike('feedback', $keyword)
                ->groupEnd();
        }

        $responses        = $listModel->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->paginate(15, 'survey_responses');
        $pager            = $listModel->pager;
        $filteredTotal    = (int) ($pager ? $pager->getTotal('survey_responses') : count($responses));

        return view('dashboard/survey/index', [
            'title'             => 'Survei Kepuasan (IKM) | Dashboard BegawiPengadaan',
            'pageTitle'         => 'Survei Kepuasan Masyarakat (IKM)',
            'activeMenu'        => 'survey',
            'activeSubmenu'     => 'index',
            'responses'         => $responses,
            'pager'             => $pager,
            'filteredTotal'     => $filteredTotal,
            'totalResponses'    => $totalResponses,
            'avgTotal'          => $avgTotal,
            'avgPersyaratan'    => $avgPersyaratan,
            'avgSistem'         => $avgSistem,
            'avgLayanan'        => $avgLayanan,
            'avgMateri'         => $avgMateri,
            'ikmScore'          => $ikmScore,
            'ikmScale4'         => $ikmScale4,
            'activeWeightTotal' => $activeWeightTotal,
            'mutuKategori'      => $mutuKategori,
            'kinerjaPelayanan'  => $kinerjaPelayanan,
            'mutuBadgeClass'    => $mutuBadgeClass,
            'panrbElements'     => $panrbElements,
            'aspects'           => $aspects,
            'rolesCount'        => $analytics['roles'] ?? [],
            'availableYears'    => $availableYears,
            'availableRoles'    => $availableRoles,
            'filters'           => [
                'tahun'    => $filterYear,
                'triwulan' => $filterQuarter,
                'peran'    => $filterRole,
                'rating'   => $filterRating,
                'q'        => $keyword,
            ],
            'canManageSurvey'   => $this->canManage(),
            'canExportSurvey'   => $this->canExport(),
        ]);
    }

    /**
     * Cegah CSV Formula Injection pada Excel / LibreOffice Calc.
     */
    private function sanitizeCsvCell(mixed $value): string
    {
        $str = (string) $value;
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
            return "'" . $str;
        }
        return $str;
    }

    public function exportCsv()
    {
        if (! $this->canExport()) {
            return $this->forbidResponse('Anda tidak memiliki izin mengekspor data responden survei (membutuhkan izin survey.manage atau reports.export).');
        }

        $req           = $this->request ?? service('request');
        $filterYear    = (int) ($req->getGet('tahun') ?: 0);
        $filterQuarter = (int) ($req->getGet('triwulan') ?: 0);
        $filterRole    = trim((string) ($req->getGet('peran') ?? ''));
        $filterRating  = (int) ($req->getGet('rating') ?: 0);
        $keyword       = trim((string) ($req->getGet('q') ?? ''));

        $builder = $this->db->table('satisfaction_surveys');
        if ($filterYear > 0) {
            $builder->where('YEAR(created_at)', $filterYear);
        }
        if ($filterQuarter >= 1 && $filterQuarter <= 4) {
            $builder->where('QUARTER(created_at)', $filterQuarter);
        }
        if ($filterRole !== '') {
            $builder->where('respondent_role', $filterRole);
        }
        if ($filterRating >= 1 && $filterRating <= 5) {
            $builder->where('rating_overall', $filterRating);
        }
        if ($keyword !== '') {
            $builder->groupStart()
                ->like('ticket_number', $keyword)
                ->orLike('respondent_name', $keyword)
                ->orLike('respondent_institution', $keyword)
                ->orLike('feedback', $keyword)
                ->groupEnd();
        }

        $responses = $builder->orderBy('created_at', 'DESC')->orderBy('id', 'DESC')->get()->getResultArray();
        $filename  = 'laporan_ikm_begawipbj_' . date('Ymd_His') . '.csv';

        $handle = fopen('php://temp', 'r+');
        fputs($handle, "\xEF\xBB\xBF");
        fputcsv($handle, [
            'ID',
            'No. Registrasi Tiket',
            'Rating Keseluruhan (1-5)',
            'Nilai Akses Portal (1-5)',
            'Nilai Regulasi Dokumen (1-5)',
            'Nilai Pembelajaran (1-5)',
            'Nilai Helpdesk (1-5)',
            'Peran Responden',
            'Status Anonim',
            'Nama Responden',
            'Instansi / Perusahaan',
            'Kontak Responden',
            'Kritik & Masukan Saran',
            'Rekomendasi',
            'Alamat IP',
            'Perangkat / User Agent',
            'Waktu Pengisian',
        ]);

        foreach ($responses as $row) {
            $isAnon = (int) ($row['is_anonymous'] ?? 1) === 1;
            fputcsv($handle, [
                $row['id'],
                $this->sanitizeCsvCell($row['ticket_number'] ?? ''),
                $row['rating_overall'] ?? 5,
                $row['service_access_rating'] ?? '',
                $row['service_regulation_rating'] ?? '',
                $row['service_learning_rating'] ?? '',
                $row['service_helpdesk_rating'] ?? '',
                $this->sanitizeCsvCell($row['respondent_role'] ?? ''),
                $isAnon ? 'Ya (Anonim)' : 'Tidak',
                $this->sanitizeCsvCell($isAnon ? 'Anonim' : ($row['respondent_name'] ?? '')),
                $this->sanitizeCsvCell($isAnon ? '-' : ($row['respondent_institution'] ?? '')),
                $this->sanitizeCsvCell($isAnon ? '-' : ($row['respondent_contact'] ?? '')),
                $this->sanitizeCsvCell($row['feedback'] ?? ''),
                $this->sanitizeCsvCell($row['recommendation'] ?? ''),
                $this->sanitizeCsvCell($row['ip_address'] ?? ''),
                $this->sanitizeCsvCell($row['user_agent'] ?? ''),
                $row['created_at'] ?? '',
            ]);
        }

        rewind($handle);
        $csvContent = stream_get_contents($handle);
        fclose($handle);

        try {
            $actorId = (int) (session()->get('user_id') ?: 0);
            (new AuditService())->log(
                $actorId ?: null,
                'survey.exported_csv',
                'survey',
                'satisfaction_surveys',
                0,
                ['total_exported' => count($responses), 'filename' => $filename]
            );
        } catch (\Throwable) {
        }

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Expires', '0')
            ->setBody((string) $csvContent);
    }

    public function updateAspect($id)
    {
        if (! $this->canManage()) {
            return $this->forbidResponse('Anda tidak memiliki izin mengelola dimensi aspek survei.');
        }

        $aspectId = (int) $id;
        $aspect   = $aspectId > 0 ? $this->db->table('survey_aspects')->where('id', $aspectId)->get()->getRowArray() : null;
        if (! $aspect) {
            return redirect()->to('dashboard/survei-kepuasan')->with('error', 'Dimensi aspek tidak ditemukan.');
        }

        $rules = [
            'title'       => 'required|min_length[3]|max_length[150]',
            'description' => 'permit_empty|max_length[1000]',
            'weight'      => 'required|numeric|greater_than_equal_to[0]|less_than_equal_to[100]',
        ];
        if (! $this->validate($rules)) {
            return redirect()->to('dashboard/survei-kepuasan')
                ->with('error', 'Gagal memperbarui dimensi aspek: ' . implode(' ', $this->validator->getErrors()));
        }

        $data = [
            'title'       => trim((string) $this->request->getPost('title')),
            'description' => trim((string) $this->request->getPost('description')),
            'weight'      => round((float) $this->request->getPost('weight'), 2),
            'is_active'   => ((string) $this->request->getPost('is_active')) === '1' ? 1 : 0,
            'updated_at'  => date('Y-m-d H:i:s'),
        ];

        $this->db->table('survey_aspects')->where('id', $aspectId)->update($data);

        try {
            $actorId = (int) (session()->get('user_id') ?: 0);
            (new AuditService())->log(
                $actorId ?: null,
                'survey.aspect_updated',
                'survey',
                'survey_aspects',
                $aspectId,
                [
                    'aspect_key' => $aspect['aspect_key'],
                    'before'     => [
                        'title'     => $aspect['title'],
                        'weight'    => $aspect['weight'],
                        'is_active' => $aspect['is_active'],
                    ],
                    'after'      => [
                        'title'     => $data['title'],
                        'weight'    => $data['weight'],
                        'is_active' => $data['is_active'],
                    ],
                ]
            );
        } catch (\Throwable) {
        }

        return redirect()->to('dashboard/survei-kepuasan')->with('success', 'Dimensi aspek survei berhasil diperbarui.');
    }

    public function deleteResponse($id)
    {
        if (! $this->canManage()) {
            return $this->forbidResponse('Anda tidak memiliki izin menghapus data responden survei.');
        }

        $surveyId = (int) $id;
        $survey   = $surveyId > 0 ? $this->db->table('satisfaction_surveys')->where('id', $surveyId)->get()->getRowArray() : null;
        if (! $survey) {
            return redirect()->to('dashboard/survei-kepuasan')->with('error', 'Data responden tidak ditemukan.');
        }

        $this->db->transStart();
        try {
            $this->db->table('satisfaction_surveys')->where('id', $surveyId)->delete();
            $actorId = (int) (session()->get('user_id') ?: 0);
            (new AuditService())->log(
                $actorId ?: null,
                'survey.response_deleted',
                'survey',
                'satisfaction_surveys',
                $surveyId,
                ['ticket_number' => $survey['ticket_number'] ?? '', 'respondent' => $survey['respondent_name'] ?? 'Anonim']
            );
            $this->db->transComplete();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Survey single delete failed: ' . $e->getMessage());
            return redirect()->to('dashboard/survei-kepuasan')->with('error', 'Gagal menghapus data responden.');
        }

        return redirect()->to('dashboard/survei-kepuasan')->with('success', 'Data responden berhasil dihapus.');
    }

    /**
     * Manajemen Hapus Massal (Bulk Delete) data responden survei secara atomik dan teraudit.
     */
    public function bulkDelete()
    {
        if (! $this->canManage()) {
            return $this->forbidResponse('Anda tidak memiliki izin menghapus data responden survei secara massal.');
        }

        $rawIds = $this->request->getPost('ids');
        if (! is_array($rawIds) || empty($rawIds)) {
            return redirect()->back()->with('error', 'Pilih minimal satu data responden yang ingin dihapus.');
        }

        $validIds = array_values(array_unique(array_filter(array_map('intval', $rawIds), static fn(int $id): bool => $id > 0)));
        if (empty($validIds)) {
            return redirect()->back()->with('error', 'Daftar ID responden yang dipilih tidak valid.');
        }

        if (count($validIds) > 500) {
            return redirect()->back()->with('error', 'Maksimal 500 data responden dapat dihapus dalam satu kali proses bulk.');
        }

        $existingRows = $this->db->table('satisfaction_surveys')
            ->select('id, ticket_number')
            ->whereIn('id', $validIds)
            ->get()->getResultArray();

        if (empty($existingRows)) {
            return redirect()->back()->with('error', 'Data responden yang dipilih tidak ditemukan atau sudah terhapus.');
        }

        $foundIds = array_map(static fn($r) => (int) $r['id'], $existingRows);
        $tickets  = array_column($existingRows, 'ticket_number');

        $this->db->transStart();
        try {
            $this->db->table('satisfaction_surveys')->whereIn('id', $foundIds)->delete();
            $affected = count($foundIds);

            $actorId = (int) (session()->get('user_id') ?: 0);
            (new AuditService())->log(
                $actorId ?: null,
                'survey.response_bulk_deleted',
                'survey',
                'satisfaction_surveys',
                0,
                [
                    'deleted_count' => $affected,
                    'deleted_ids'   => $foundIds,
                    'tickets'       => array_slice($tickets, 0, 50),
                ]
            );
            $this->db->transComplete();

            if ($this->db->transStatus() === false) {
                throw new \RuntimeException('Transaksi bulk delete gagal commit.');
            }
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', 'Survey bulk delete failed: ' . $e->getMessage());
            return redirect()->back()->with('error', 'Terjadi kesalahan sistem saat menghapus data survei secara massal.');
        }

        return redirect()->to('dashboard/survei-kepuasan')
            ->with('success', count($foundIds) . ' data responden survei berhasil dihapus secara massal.');
    }
}
