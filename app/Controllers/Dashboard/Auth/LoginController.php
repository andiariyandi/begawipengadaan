<?php

namespace App\Controllers\Dashboard\Auth;

use App\Controllers\BaseController;
use App\Services\Identity\AuthenticationService;
use App\Services\Identity\AuthorizationService;

class LoginController extends BaseController
{
    public function index()
    {
        if (session()->get('isLoggedIn')) {
            $pendingRedirect = (string) session()->get('redirect_url');
            if ($pendingRedirect !== '' && (str_starts_with($pendingRedirect, site_url()) || str_starts_with($pendingRedirect, '/'))) {
                session()->remove('redirect_url');
                return redirect()->to($pendingRedirect);
            }

            $loggedRoles = (array) session()->get('roles');
            $authService = new AuthorizationService();

            // 1. Super Administrator & Administrator penuh
            $isFullAdmin = in_array('super_administrator', $loggedRoles, true)
                || in_array('administrator', $loggedRoles, true);

            // 2. Hak akses dashboard yang masih aktif (peran manajemen Akses/Sertifikat/Sistem non-partikel)
            $hasDashboardAccess = $isFullAdmin || $authService->hasDashboardAccess();

            if ($isFullAdmin) {
                return redirect()->to(site_url('dashboard'));
            }

            if ($hasDashboardAccess) {
                $targetRoute = $authService->getFirstAllowedDashboardRoute();
                return redirect()->to(site_url($targetRoute));
            }

            // 3. Admin Partikel Workspace (admin_regulasi, admin_arenabelajar, admin_berita, admin_event, admin_bungarampai)
            $wsAdminTarget = $authService->getFirstAllowedWorkspaceAdminRoute($loggedRoles);
            if ($wsAdminTarget !== null) {
                return redirect()->to(site_url($wsAdminTarget));
            }

            // 4. Trainer (Pengajar)
            if (in_array('trainer', $loggedRoles, true) || in_array('instructor', $loggedRoles, true)) {
                return redirect()->to(route_to('workspace.trainer.home'));
            }

            // 5. Peserta / Default Workspace
            return redirect()->to(route_to('workspace.home'));
        }

        return view('dashboard/auth/login', [
            'title'           => 'Masuk | BegawiPengadaan',
            'pageTitle'       => 'Masuk ke Akun Anda',
            'pageDescription' => 'Silakan masukkan email dan kata sandi untuk mengakses layanan BegawiPengadaan.',
        ]);
    }

    public function attemptLogin()
    {
        $rules = [
            'email'    => 'required|valid_email|max_length[150]',
            'password' => 'required|max_length[255]',
        ];

        $messages = [
            'email' => [
                'required'    => 'Alamat email wajib diisi.',
                'valid_email' => 'Format alamat email tidak valid.',
            ],
            'password' => [
                'required' => 'Kata sandi akun wajib diisi.',
            ],
        ];

        $postData = (array) ($this->request->getPost() ?: $_POST);

        // Anti-Bot Honeypot trap
        if (! empty($postData['website_url'])) {
            return redirect()->back()->withInput()->with('error', 'Permintaan masuk tidak valid.');
        }

        // Simple Math Captcha verification
        $userCaptcha = trim((string) ($postData['captcha_answer'] ?? ''));
        $expectedCaptcha = session()->get('login_captcha_answer');
        if ($expectedCaptcha !== null && ($userCaptcha === '' || ! ctype_digit($userCaptcha) || (int) $userCaptcha !== (int) $expectedCaptcha)) {
            session()->remove('login_captcha_answer');
            return redirect()->back()->withInput()->with('error', 'Jawaban verifikasi keamanan (captcha matematika) belum tepat. Silakan hitung kembali.');
        }

        if (! $this->validateData($postData, $rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }
        session()->remove('login_captcha_answer');

        $email    = strtolower(trim((string) ($postData['email'] ?? '')));
        $password = (string) ($postData['password'] ?? '');

        // Failed-attempt-only dual-tier throttling: peek with cost=0 before authenticate(),
        // consume tokens only on wrong credentials, and clear account bucket on success.
        $throttler          = service('throttler');
        $ip                 = $this->request->getIPAddress();
        $ipThrottleKey      = 'auth_login_ip_' . md5($ip);
        $accountThrottleKey = 'auth_login_' . md5($ip . '_' . $email);
        $maxIpFailures      = 60;
        $maxAccountFailures = max(5, (int) setting('security.max_login_attempts', 5));

        if ($throttler->check($ipThrottleKey, $maxIpFailures, 60, 0) === false) {
            $waitSec = max(1, $throttler->getTokenTime());
            return redirect()->back()->withInput()->with('error', "Terlalu banyak percobaan masuk gagal dari jaringan Anda. Silakan tunggu {$waitSec} detik.");
        }
        if ($throttler->check($accountThrottleKey, $maxAccountFailures, 60, 0) === false) {
            $waitSec = max(1, $throttler->getTokenTime());
            return redirect()->back()->withInput()->with('error', "Terlalu banyak percobaan kata sandi salah untuk akun ini. Silakan tunggu {$waitSec} detik.");
        }

        $result = (new AuthenticationService())->authenticate($email, $password);

        if (! $result['ok']) {
            if ($result['reason'] === 'inactive_account') {
                $pendingUserId = (int) ($result['user']['id'] ?? 0);
                if ($pendingUserId > 0) {
                    session()->setFlashdata('pending_user_id', $pendingUserId);
                }
                return redirect()->to(site_url('dashboard/status-akun'));
            }

            $throttler->check($ipThrottleKey, $maxIpFailures, 60, 1);
            $throttler->check($accountThrottleKey, $maxAccountFailures, 60, 1);

            return redirect()->back()->withInput()->with('error', 'Email atau kata sandi salah.');
        }

        $throttler->remove($accountThrottleKey);

        // Process Remember Me
        if (! empty($postData['remember']) && session_status() === PHP_SESSION_ACTIVE && ! is_cli()) {
            setcookie(
                session_name(),
                session_id(),
                [
                    'expires'  => time() + (30 * 86400),
                    'path'     => '/',
                    'domain'   => '',
                    'secure'   => (bool) (config('App')->cookieSecure ?? false),
                    'httponly' => true,
                    'samesite' => 'Lax',
                ]
            );
        }

        $loggedRoles = (array) session()->get('roles');
        $userName    = (string) session()->get('name');
        $authService = new AuthorizationService();

        // Cek jika terdapat target redirection yang disimpan (misal: scan QR presensi, registrasi event, atau Mode Buku Interaktif)
        $redirectUrl = (string) session()->get('redirect_url');
        if ($redirectUrl !== '') {
            session()->remove('redirect_url');
            $isSafeRedirect = str_starts_with($redirectUrl, site_url())
                || str_starts_with($redirectUrl, base_url())
                || (str_starts_with($redirectUrl, '/') && ! str_starts_with($redirectUrl, '//'));
            if ($isSafeRedirect) {
                // Gunakan flash 'info' saat membuka Mode Interaktif agar modal feedback tidak bertabrakan dengan overlay reader
                $flashKey = str_contains($redirectUrl, 'mode=interaktif') ? 'info' : 'success';
                return redirect()->to($redirectUrl)->with($flashKey, 'Berhasil masuk sebagai ' . $userName . '.');
            }
        }

        // 1. Super Administrator & Administrator penuh (Dasbor Eksekutif Steril)
        $isFullAdmin = in_array('super_administrator', $loggedRoles, true)
            || in_array('administrator', $loggedRoles, true);

        if ($isFullAdmin) {
            return redirect()->to(site_url('dashboard'))->with('success', 'Berhasil masuk sebagai ' . $userName . '.');
        }

        // 2. Seluruh peran lainnya (admin_{...}, trainer, peserta)
        // Memiliki peran dasar melekat sebagai Peserta dan direct login masuk ke Workspace
        return redirect()->to(route_to('workspace.home'))->with('success', 'Berhasil masuk sebagai ' . $userName . '.');
    }

    public function logout()
    {
        (new AuthenticationService())->logout();

        return redirect()->to(site_url('dashboard/masuk'))->with('message', 'Anda telah keluar dari akun.');
    }

    public function logoutPreview()
    {
        return $this->logout();
    }
}
