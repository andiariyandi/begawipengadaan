<?php

namespace App\Controllers;

use App\Models\Knowledge\BookmarkModel;

class BookmarkController extends BaseController
{
    /**
     * POST /bookmark/toggle
     * Field form: type (bookmarkable_type), id (bookmarkable_id).
     * Guest: redirect ke login dengan intended URL.
     * Login: toggle insert/delete, redirect back dengan flash.
     */
    public function toggle()
    {
        $isJsonReq = $this->request->isAJAX() || str_contains(strtolower($this->request->getHeaderLine('Content-Type')), 'application/json');
        $json      = $isJsonReq ? ($this->request->getJSON(true) ?: []) : [];
        $type      = (string) ($json['type'] ?? $this->request->getPost('type'));
        $id        = (int) ($json['id'] ?? $this->request->getPost('id'));
        $redirect  = $this->safeRedirectBack();

        if (session()->get('isLoggedIn') !== true) {
            if ($isJsonReq) {
                return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Silakan masuk untuk menyimpan bookmark.', 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->to(route_to('dashboard.auth.login'))
                ->with('error', 'Silakan masuk untuk menyimpan bookmark.');
        }
        $userId = (int) session()->get('user_id');
        if ($userId < 1) {
            if ($isJsonReq) {
                return $this->response->setStatusCode(401)->setJSON(['ok' => false, 'message' => 'Sesi tidak valid.', 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->to(route_to('dashboard.auth.login'))
                ->with('error', 'Sesi tidak valid, silakan masuk ulang.');
        }
        if ($id < 1 || ! array_key_exists($type, BookmarkModel::SUPPORTED_TYPES)) {
            if ($isJsonReq) {
                return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'message' => 'Tipe bookmark tidak dikenali.', 'csrf_hash' => csrf_hash()]);
            }
            return $redirect->with('error', 'Tipe bookmark tidak dikenali.');
        }

        if ($type === 'regulation') {
            $regRow = db_connect()->table('regulations')
                ->select('id, visibility, workflow_status')
                ->where('id', $id)
                ->where('deleted_at', null)
                ->get()->getRowArray();
            $roles     = (array) (session()->get('roles') ?: []);
            $isManager = \App\Services\Regulation\RegulationReaderService::canManagePublicNotes($roles);
            $canView   = $regRow && (
                $isManager || (
                    ($regRow['workflow_status'] ?? '') === 'published'
                    && in_array((string) ($regRow['visibility'] ?? 'public'), ['public', 'internal'], true)
                )
            );
            if (! $canView) {
                if ($isJsonReq) {
                    return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Regulasi tidak ditemukan atau akses dibatasi.', 'csrf_hash' => csrf_hash()]);
                }
                return $redirect->with('error', 'Regulasi tidak ditemukan atau akses dibatasi.');
            }
        }

        try {
            $state = (new BookmarkModel())->toggle($userId, $type, $id);
        } catch (\Throwable $e) {
            log_message('error', '[Bookmark] toggle failed: ' . $e->getMessage());
            if ($isJsonReq) {
                return $this->response->setStatusCode(500)->setJSON(['ok' => false, 'message' => 'Gagal menyimpan bookmark.', 'csrf_hash' => csrf_hash()]);
            }
            return $redirect->with('error', 'Gagal menyimpan bookmark.');
        }
        $label = BookmarkModel::SUPPORTED_TYPES[$type];
        $msg = $state === 'added'
            ? "Ditambahkan ke bookmark: {$label}."
            : "Dihapus dari bookmark: {$label}.";
        if ($isJsonReq) {
            return $this->response->setJSON([
                'ok'         => true,
                'state'      => $state,
                'bookmarked' => $state === 'added',
                'message'    => $msg,
                'csrf_hash'  => csrf_hash(),
            ]);
        }
        return $redirect->with($state === 'added' ? 'success' : 'info', $msg);
    }

    /**
     * Pastikan URL redirect aman (open redirect guard).
     */
    private function safeRedirectBack()
    {
        $fallback  = site_url('/');
        $returnUrl = trim((string) ($this->request->getPost('return_url') ?? ''));
        if ($returnUrl !== '' && (str_starts_with($returnUrl, site_url()) || str_starts_with($returnUrl, base_url()) || (str_starts_with($returnUrl, '/') && ! str_starts_with($returnUrl, '//')))) {
            return redirect()->to($returnUrl);
        }
        $ref = $this->request->getHeaderLine('Referer');
        if ($ref !== '' && (str_starts_with($ref, site_url()) || str_starts_with($ref, base_url()))) {
            return redirect()->to($ref);
        }
        return redirect()->to($fallback);
    }
}