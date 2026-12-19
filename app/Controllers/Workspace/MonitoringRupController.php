<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Services\AuditService;
use App\Services\Workspace\MonitoringRupAccessHelper;
use CodeIgniter\HTTP\ResponseInterface;

class MonitoringRupController extends BaseController
{
    protected AuditService $auditLog;

    public function __construct()
    {
        $this->auditLog = new AuditService();
    }

    private function currentUserId(): int
    {
        return (int) (session()->get('user_id') ?: session()->get('id') ?: 0);
    }

    private function checkAccess(bool $jsonOnFail = false): ?ResponseInterface
    {
        if (! MonitoringRupAccessHelper::canAccess($this->currentUserId())) {
            if ($jsonOnFail || $this->request->isAJAX()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'success' => false,
                    'message' => MonitoringRupAccessHelper::getAccessDeniedMessage(),
                ]);
            }

            return redirect()->to(route_to('workspace.home'))
                ->with('error', MonitoringRupAccessHelper::getAccessDeniedMessage());
        }

        return null;
    }

    /**
     * Halaman utama Monitoring RUP (In-App Browser penuh dalam kerangka workspace).
     */
    public function index()
    {
        if ($res = $this->checkAccess()) {
            return $res;
        }

        $uid         = $this->currentUserId();
        $launchToken = MonitoringRupAccessHelper::issueLaunchToken($uid);

        $this->auditLog->log($uid, 'monitoring_rup_open', 'monitoring_rup', null, null, [
            'method' => 'in_app_browser',
        ]);

        return view('main/workspace/pages/monitoring_rup/index', [
            'pageTitle'       => 'Monitoring RUP | Biro PBJ Provinsi Lampung',
            'breadcrumbTitle' => 'Monitoring RUP',
            'breadcrumbTail'  => [
                ['label' => 'Monitoring RUP'],
            ],
            'launchToken'     => $launchToken,
        ]);
    }

    /**
     * Gateway terotorisasi ber-token sekali pakai untuk memuat aplikasi Monitoring RUP
     * tanpa menampilkan URL script asli di HTML/DOM klien.
     */
    public function launch(string $token)
    {
        if (! MonitoringRupAccessHelper::canAccess($this->currentUserId())) {
            return $this->response->setStatusCode(403)->setBody(
                '<!DOCTYPE html><html lang="id"><body style="font-family:sans-serif;padding:24px;color:#b91c1c;">Akses ditolak.</body></html>'
            );
        }

        if (! MonitoringRupAccessHelper::consumeLaunchToken($token, $this->currentUserId())) {
            return $this->response->setStatusCode(403)->setBody(
                '<!DOCTYPE html><html lang="id"><body style="font-family:sans-serif;padding:24px;color:#475569;text-align:center;">Sesi muat ulang telah kedaluwarsa. Silakan klik tombol <strong>Muat Ulang</strong> pada bilah atas Monitoring RUP.</body></html>'
            );
        }

        $targetUrl = MonitoringRupAccessHelper::getScriptTargetUrl();
        if ($targetUrl === '') {
            return $this->response->setStatusCode(500)->setBody(
                '<!DOCTYPE html><html lang="id"><body style="font-family:sans-serif;padding:24px;color:#b91c1c;">Konfigurasi endpoint Monitoring RUP belum tersedia.</body></html>'
            );
        }

        return $this->response
            ->setStatusCode(302)
            ->setHeader('Location', $targetUrl)
            ->setHeader('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->setHeader('Pragma', 'no-cache')
            ->setHeader('Referrer-Policy', 'no-referrer')
            ->setHeader('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Menerbitkan token baru untuk fitur Muat Ulang in-app browser via AJAX.
     */
    public function refreshToken()
    {
        if ($res = $this->checkAccess(true)) {
            return $res;
        }

        $token = MonitoringRupAccessHelper::issueLaunchToken($this->currentUserId());

        return $this->response->setJSON([
            'success'   => true,
            'frame_url' => route_to('workspace.monitoring-rup.launch', $token),
            'csrf_hash' => csrf_hash(),
        ]);
    }
}
