<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Services\AuditService;
use App\Services\Regulation\RegulationPublicService;
use App\Services\Regulation\RegulationService;
use CodeIgniter\Exceptions\PageNotFoundException;

/**
 * Portal Regulasi PBJ Internal & Publik di dalam Workspace.
 * Melayani dokumen publik, internal (SOP, pedoman teknis, salinan kerja, kebijakan internal),
 * serta dokumen terbatas (khusus Admin & Operator).
 */
class WorkspaceRegulationController extends BaseController
{
    private RegulationPublicService $svc;

    public function __construct()
    {
        $this->svc = new RegulationPublicService();
    }

    /**
     * Visibilitas regulasi yang diizinkan untuk pengguna Workspace saat ini.
     *
     * @return list<string>
     */
    private function allowedVisibilities(): array
    {
        $auth         = new \App\Services\Identity\AuthorizationService();
        $isPrivileged = $auth->isFullAdmin() || $auth->canAccessWorkspaceModule('regulations');

        return $isPrivileged
            ? ['public', 'internal', 'restricted']
            : ['public', 'internal'];
    }

    private function canManageRegulations(): bool
    {
        $auth = new \App\Services\Identity\AuthorizationService();
        return $auth->isFullAdmin() || $auth->canAccessWorkspaceModule('regulations');
    }

    public function index()
    {
        $userId = (int) session()->get('user_id');
        if ($userId < 1) {
            return redirect()->to('/dashboard/masuk')->with('error', 'Silakan masuk untuk mengakses Portal Regulasi Internal.');
        }

        $visibilities     = $this->allowedVisibilities();
        $page             = max(1, (int) ($this->request->getGet('page') ?: 1));
        $categoryId       = (int) ($this->request->getGet('category_id') ?: 0) ?: null;
        $keyword          = trim((string) ($this->request->getGet('q') ?: '')) ?: null;
        $legalStatus      = trim((string) ($this->request->getGet('status') ?: $this->request->getGet('legal_status') ?: '')) ?: null;
        $year             = (int) ($this->request->getGet('year') ?: 0) ?: null;
        $stageId          = (int) ($this->request->getGet('stage_id') ?: 0) ?: null;
        $competencyId     = (int) ($this->request->getGet('competency_id') ?: 0) ?: null;
        $sort             = trim((string) ($this->request->getGet('sort') ?: 'newest'));
        $documentType     = trim((string) ($this->request->getGet('document_type') ?: '')) ?: null;
        $ownerUnit        = trim((string) ($this->request->getGet('owner_unit') ?: '')) ?: null;
        $issuer           = trim((string) ($this->request->getGet('issuer') ?: '')) ?: null;
        $verifStatus      = trim((string) ($this->request->getGet('verification_status') ?: '')) ?: null;
        $visibilityParam  = trim((string) ($this->request->getGet('visibility') ?: ''));
        $visibilityFilter = in_array($visibilityParam, $visibilities, true) ? $visibilityParam : null;
        $archiveStatuses = RegulationService::ARCHIVE_LEGAL_STATUSES;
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
            $includeArchive,
            $visibilities,
            $visibilityFilter,
            $competencyId
        );

        $bmRows        = db_connect()->table('bookmarks')->select('bookmarkable_id')->where('user_id', $userId)->where('bookmarkable_type', 'regulation')->get()->getResultArray();
        $bookmarkedIds = array_map('intval', array_column($bmRows, 'bookmarkable_id'));

        return view('main/workspace/pages/regulations/index', [
            'pageTitle'            => 'DIREL PBJ — Direktori Regulasi PBJ',
            'breadcrumbTail'       => [['label' => 'DIREL PBJ']],
            'regulations'          => $result['items'],
            'totalRegulations'     => $result['total'],
            'currentPage'          => $result['page'],
            'totalPages'           => $result['totalPages'],
            'categories'           => $this->svc->categoriesWithCount($visibilities, $includeArchive),
            'stages'               => $this->svc->stages(),
            'competencies'         => $this->svc->competenciesActive(),
            'years'                => $this->svc->distinctYears($visibilities),
            'issuers'              => $this->svc->distinctIssuers($visibilities),
            'stats'                => $this->svc->stats($visibilities, $includeArchive),
            'documentTypes'        => RegulationService::DOCUMENT_TYPES,
            'documentNatures'      => RegulationService::DOCUMENT_NATURES,
            'ownerUnits'           => RegulationService::OWNER_UNITS,
            'legalLabels'          => RegulationService::LEGAL_STATUSES,
            'verifLabels'          => RegulationService::VERIFICATION_STATUSES,
            'selectedCategory'     => $categoryId,
            'selectedStage'        => $stageId,
            'selectedCompetency'   => $competencyId,
            'selectedStatus'       => $legalStatus,
            'selectedYear'         => $year,
            'selectedSort'         => $sort,
            'selectedDocType'      => $documentType,
            'selectedOwner'        => $ownerUnit,
            'selectedIssuer'       => $issuer,
            'selectedVerif'        => $verifStatus,
            'selectedVis'          => $visibilityFilter,
            'includeArchive'       => $includeArchive,
            'keyword'              => $keyword,
            'visibilities'         => $visibilities,
            'canManageRegulations' => $this->canManageRegulations(),
            'bookmarkedIds'        => $bookmarkedIds,
        ]);
    }

    public function detail(string $slug)
    {
        $userId = (int) session()->get('user_id');
        if ($userId < 1) {
            return redirect()->to('/dashboard/masuk')->with('error', 'Silakan masuk untuk mengakses detail regulasi.');
        }

        $visibilities = $this->allowedVisibilities();
        $regulation   = $this->svc->detail($slug, $visibilities);
        if (! $regulation) {
            throw PageNotFoundException::forPageNotFound('Regulasi internal tidak ditemukan atau akses dibatasi.');
        }

        $regId     = (int) $regulation['id'];
        $ua        = ($this->request instanceof \CodeIgniter\HTTP\IncomingRequest) ? (string) $this->request->getUserAgent()->getAgentString() : '';
        $regulation['view_count'] = (new \App\Services\Regulation\RegulationReaderService())
            ->incrementViewCount($regId, (int) ($regulation['view_count'] ?? 0), $ua);

        $versions  = $this->svc->versions($regId);
        $relations = $this->svc->relations($regId, $visibilities);
        $related   = $this->svc->relatedRegulations($regId, (int) $regulation['category_id'], 4, $visibilities);

        $consolidatedFile = null;
        if (! empty($regulation['consolidated_file_id'])) {
            $consolidatedFile = [
                'id'        => (int) $regulation['consolidated_file_id'],
                'path'      => (string) ($regulation['consolidated_file_path'] ?? ''),
                'mime_type' => (string) ($regulation['consolidated_file_mime'] ?? ''),
                'size_bytes' => (int) ($regulation['consolidated_file_size'] ?? 0),
            ];
            if ($consolidatedFile['path'] === '') {
                $consolidatedFile = null;
            }
        }

        $isBookmarked = (new \App\Models\Knowledge\BookmarkModel())->exists($userId, 'regulation', $regId);

        // Cari regulasi pengganti / pencabut sesuai arah relasi (direction + relation_type)
        $replacementReg = null;
        foreach ($relations as $relRow) {
            $rDir  = (string) ($relRow['direction'] ?? 'outgoing');
            $rType = (string) ($relRow['relation_type'] ?? '');
            $isReplacement = ($rDir === 'outgoing' && in_array($rType, ['revoked_by', 'replaced_by', 'superseded_by'], true))
                || ($rDir === 'incoming' && in_array($rType, ['revokes', 'replaces'], true));
            if ($isReplacement) {
                $replacementReg = $relRow;
                break;
            }
        }

        return view('main/workspace/pages/regulations/detail', [
            'pageTitle'         => ($regulation['document_number'] ?? 'Detail Regulasi') . ' · DIREL PBJ',
            'breadcrumbTail'    => [
                ['label' => 'DIREL PBJ', 'url' => route_to('workspace.regulations')],
                ['label' => (string) ($regulation['document_number'] ?? 'Detail')],
            ],
            'regulation'        => $regulation,
            'versions'          => $versions,
            'relations'         => $relations,
            'competencies'      => $this->svc->competenciesForRegulation($regId),
            'related'           => $related,
            'consolidatedFile'  => $consolidatedFile,
            'replacementReg'    => $replacementReg,
            'isBookmarked'      => $isBookmarked,
            'autoOpenInteractive' => ($this->request->getGet('mode') === 'interaktif'),
            'relationTypes'     => RegulationService::RELATION_TYPES,
            'legalLabels'       => RegulationService::LEGAL_STATUSES,
            'verifLabels'       => RegulationService::VERIFICATION_STATUSES,
            'documentTypes'     => RegulationService::DOCUMENT_TYPES,
            'documentNatures'   => RegulationService::DOCUMENT_NATURES,
            'ownerUnits'        => RegulationService::OWNER_UNITS,
            'applicationScopes' => RegulationService::APPLICATION_SCOPES,
        ]);
    }

    public function preview(int $id)
    {
        return $this->streamDocument($id, false);
    }

    public function download(int $id)
    {
        return $this->streamDocument($id, true);
    }

    private function streamDocument(int $id, bool $asAttachment)
    {
        $userId = (int) session()->get('user_id');
        if ($userId < 1) {
            return redirect()->to('/dashboard/masuk')->with('error', 'Silakan masuk untuk mengunduh dokumen.');
        }

        $visibilities = $this->allowedVisibilities();
        $db           = db_connect();
        $reg          = $db->table('regulations')
            ->where('id', $id)
            ->where('deleted_at', null)
            ->where('workflow_status', 'published')
            ->whereIn('visibility', $visibilities)
            ->get()->getRowArray();

        if (! $reg) {
            throw PageNotFoundException::forPageNotFound('Dokumen regulasi tidak ditemukan atau Anda tidak memiliki akses.');
        }

        $fileParam = trim((string) ($this->request->getGet('file') ?: ''));
        $versionId = (int) ($this->request->getGet('version_id') ?: 0);

        $fileRow    = null;
        $verIdLog   = null;
        $verNumLog  = '1';

        if ($fileParam === 'consolidated') {
            if (empty($reg['consolidated_file_id'])) {
                if (! $asAttachment) {
                    throw PageNotFoundException::forPageNotFound('Salinan konsolidasi belum tersedia.');
                }
                return redirect()->to(route_to('workspace.regulations.detail', $reg['slug']))->with('error', 'Salinan konsolidasi belum tersedia.');
            }
            $fileRow = $db->table('file_assets')
                ->where('id', (int) $reg['consolidated_file_id'])
                ->where('lifecycle_status', 'available')
                ->where('deleted_at', null)
                ->get()->getRowArray();
            $verNumLog = 'konsolidasi';
        } else {
            $ver = $versionId > 0
                ? $this->svc->versionById($id, $versionId)
                : $this->svc->currentVersion($id);
            if ($ver) {
                $fileRow   = $ver;
                $verIdLog  = (int) ($ver['id'] ?? 0) ?: null;
                $verNumLog = (string) ($ver['version_number'] ?? '1');
            }
        }

        if (! $fileRow || empty($fileRow['path'])) {
            if (! $asAttachment) {
                throw PageNotFoundException::forPageNotFound('Berkas pratinjau belum tersedia.');
            }
            return redirect()->to(route_to('workspace.regulations.detail', $reg['slug']))->with('error', 'Berkas dokumen belum tersedia.');
        }

        $fullPath = $this->resolveSafePath((string) $fileRow['path']);
        if ($fullPath === null || ! is_file($fullPath)) {
            if (! $asAttachment) {
                throw PageNotFoundException::forPageNotFound('Berkas pratinjau tidak ditemukan di server.');
            }
            return redirect()->to(route_to('workspace.regulations.detail', $reg['slug']))->with('error', 'Berkas tidak ditemukan di penyimpanan server.');
        }

        if ($asAttachment) {
            $db->table('regulation_downloads')->insert([
                'regulation_id' => $id,
                'version_id'    => $verIdLog,
                'file_id'       => (int) ($fileRow['file_id'] ?? $fileRow['id'] ?? 0) ?: null,
                'user_id'       => $userId,
                'access_type'   => 'workspace_internal',
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
            try {
                (new AuditService())->log($userId, 'workspace.regulation.download', 'regulations', 'regulation', $id, ['mode' => $verNumLog]);
            } catch (\Throwable) {
            }
        }

        $mime       = ! empty($fileRow['mime_type']) ? (string) $fileRow['mime_type'] : (mime_content_type($fullPath) ?: 'application/octet-stream');
        $ext        = ! empty($fileRow['extension']) ? $fileRow['extension'] : pathinfo($fullPath, PATHINFO_EXTENSION);
        $safeNumber = preg_replace('/[^\w.\-]/', '_', (string) ($reg['document_number'] ?? 'regulasi'));
        $safeExt    = preg_replace('/[^\w]/', '', (string) $ext);
        $filename   = $safeNumber . '-' . $verNumLog . ($safeExt !== '' ? '.' . $safeExt : '');
        $etag       = $asAttachment ? null : ('"regws-' . $id . '-' . ((int) (@filemtime($fullPath) ?: 0)) . '-' . ((int) (@filesize($fullPath) ?: 0)) . '"');

        return \App\Libraries\HttpFileStreamer::stream(
            $this->request,
            $this->response,
            $fullPath,
            $mime,
            $filename,
            $asAttachment,
            $etag,
            $asAttachment ? 0 : 300
        );
    }

    private function resolveSafePath(string $relativePath): ?string
    {
        $basePath  = realpath(WRITEPATH . 'uploads/regulations');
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

    public function readerCatalog()
    {
        $userId = (int) (session()->get('user_id') ?: 0);
        if ($userId < 1 || ! session()->get('isLoggedIn')) {
            return $this->wsReaderError('Silakan masuk terlebih dahulu.', 401);
        }

        $keyword = trim((string) $this->request->getGet('q'));
        $items   = (new \App\Services\Regulation\RegulationReaderService())
            ->catalogForInteractivePicker($userId, $keyword, $this->allowedVisibilities(), 'workspace', false, 80);

        return $this->response->setJSON([
            'ok'        => true,
            'csrf_hash' => csrf_hash(),
            'items'     => $items,
        ]);
    }

    public function readerState(int $id)
    {
        $userId = (int) (session()->get('user_id') ?: 0);
        if ($userId < 1 || ! session()->get('isLoggedIn')) {
            return $this->wsReaderError('Silakan masuk terlebih dahulu.', 401);
        }

        $reg = $this->svc->detail((string) $id, $this->allowedVisibilities());
        if (! $reg) {
            return $this->wsReaderError('Regulasi tidak ditemukan atau akses dibatasi.', 404);
        }

        $isManager = \App\Services\Regulation\RegulationReaderService::canManagePublicNotes();
        $state     = (new \App\Services\Regulation\RegulationReaderService())->getState((int) $reg['id'], $userId, $isManager);

        return $this->response->setJSON([
            'ok'        => true,
            'csrf_hash' => csrf_hash(),
            'data'      => $state,
        ]);
    }

    public function saveReaderNote(int $id)
    {
        $userId = (int) (session()->get('user_id') ?: 0);
        if ($userId < 1 || ! session()->get('isLoggedIn')) {
            return $this->wsReaderError('Sesi berakhir atau belum login.', 401);
        }

        $reg = $this->svc->detail((string) $id, $this->allowedVisibilities());
        if (! $reg) {
            return $this->wsReaderError('Regulasi tidak ditemukan atau akses dibatasi.', 404);
        }

        $input = $this->request->getJSON(true);
        if (! is_array($input) || empty($input)) {
            $input = (array) $this->request->getPost();
        }
        $isManager = \App\Services\Regulation\RegulationReaderService::canManagePublicNotes();

        try {
            $result = (new \App\Services\Regulation\RegulationReaderService())
                ->saveAnnotation((int) $reg['id'], $userId, $isManager, $input);

            return $this->response->setJSON([
                'ok'        => true,
                'csrf_hash' => csrf_hash(),
                'saved_id'  => $result['saved_id'],
                'data'      => $result['state'],
            ]);
        } catch (\InvalidArgumentException $e) {
            return $this->wsReaderError($e->getMessage(), 422);
        } catch (\RuntimeException $e) {
            return $this->wsReaderError($e->getMessage(), 403);
        } catch (\Throwable $e) {
            log_message('error', '[WorkspaceReader] saveReaderNote failed: ' . $e->getMessage());
            return $this->wsReaderError('Gagal menyimpan catatan reader.', 500);
        }
    }

    public function deleteReaderNote(int $id, int $noteId)
    {
        $userId = (int) (session()->get('user_id') ?: 0);
        if ($userId < 1 || ! session()->get('isLoggedIn')) {
            return $this->wsReaderError('Sesi berakhir atau belum login.', 401);
        }

        $reg = $this->svc->detail((string) $id, $this->allowedVisibilities());
        if (! $reg) {
            return $this->wsReaderError('Regulasi tidak ditemukan atau akses dibatasi.', 404);
        }

        $isManager = \App\Services\Regulation\RegulationReaderService::canManagePublicNotes();
        try {
            $result = (new \App\Services\Regulation\RegulationReaderService())
                ->deleteAnnotation((int) $reg['id'], $noteId, $userId, $isManager);

            return $this->response->setJSON([
                'ok'         => true,
                'csrf_hash'  => csrf_hash(),
                'deleted_id' => $result['deleted_id'],
                'data'       => $result['state'],
            ]);
        } catch (\RuntimeException $e) {
            return $this->wsReaderError($e->getMessage(), 403);
        } catch (\Throwable $e) {
            log_message('error', '[WorkspaceReader] deleteReaderNote failed: ' . $e->getMessage());
            return $this->wsReaderError('Gagal menghapus catatan reader.', 500);
        }
    }

    public function saveReaderProgress(int $id)
    {
        $userId = (int) (session()->get('user_id') ?: 0);
        if ($userId < 1 || ! session()->get('isLoggedIn')) {
            return $this->wsReaderError('Sesi berakhir atau belum login.', 401);
        }

        $reg = $this->svc->detail((string) $id, $this->allowedVisibilities());
        if (! $reg) {
            return $this->wsReaderError('Regulasi tidak ditemukan atau akses dibatasi.', 404);
        }

        $input = $this->request->getJSON(true);
        if (! is_array($input) || empty($input)) {
            $input = (array) $this->request->getPost();
        }
        try {
            $prog = (new \App\Services\Regulation\RegulationReaderService())
                ->saveProgress((int) $reg['id'], $userId, $input);

            return $this->response->setJSON([
                'ok'        => true,
                'csrf_hash' => csrf_hash(),
                'progress'  => $prog,
            ]);
        } catch (\Throwable $e) {
            log_message('warning', '[WorkspaceReader] saveReaderProgress failed: ' . $e->getMessage());
            return $this->wsReaderError('Gagal menyimpan progres baca.', 500);
        }
    }

    private function wsReaderError(string $message, int $status = 400)
    {
        return $this->response->setStatusCode($status)->setJSON([
            'ok'        => false,
            'message'   => $message,
            'csrf_hash' => csrf_hash(),
        ]);
    }
}
