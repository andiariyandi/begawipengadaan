<?php

namespace App\Controllers\Dashboard\Auth;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Services\AuditService;

/**
 * Account status page (per CLAUDE.md §9 / route-contract.md §Auth status).
 *
 * Renders the appropriate view based on the active user's account_status.
 * Used after login attempts when account is non-active, and any time the
 * user navigates here directly. View per status:
 *   - pending_verification / submitted / draft      -> account_pending
 *   - revision_required                            -> account_revision_required (with self-service resubmission)
 *   - rejected / inactive / suspended / archived   -> account_rejected
 */
class AccountStatusController extends BaseController
{
    public function show()
    {
        $user = null;
        $userId = 0;

        if (session()->get('isLoggedIn')) {
            $userId = (int) session()->get('user_id');
        } elseif (session()->getFlashdata('pending_user_id')) {
            $userId = (int) session()->getFlashdata('pending_user_id');
            session()->setFlashdata('pending_user_id', $userId);
            session()->set('revision_user_id', $userId);
        } elseif (session()->get('revision_user_id')) {
            $userId = (int) session()->get('revision_user_id');
        }

        if ($userId > 0) {
            $user = (new UserModel())->find($userId);
        }

        if (! $user) {
            session()->remove('revision_user_id');
            return redirect()->to(site_url('dashboard/masuk'))
                ->with('error', 'Silakan masuk terlebih dahulu.');
        }

        $status = $user['account_status'] ?? 'draft';
        $db = db_connect();
        $verification = $db->table('profile_verifications')
            ->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        $userProfile = $db->table('user_profiles')
            ->where('user_id', $userId)
            ->get()->getRowArray();

        $typeTable = match ($user['profile_type'] ?? '') {
            'asn'      => 'asn_profiles',
            'provider' => 'provider_profiles',
            'academic' => 'academic_profiles',
            'public'   => 'public_profiles',
            default    => null,
        };
        $specificProfile = $typeTable
            ? ($db->table($typeTable)->where('user_id', $userId)->get()->getRowArray() ?: [])
            : [];

        return view('dashboard/auth/account_status', [
            'title'           => 'Status Akun | BegawiPengadaan',
            'pageTitle'       => 'Status Akun Anda',
            'pageDescription' => 'Ringkasan status akun dan langkah selanjutnya.',
            'user'            => $user,
            'accountStatus'   => $status,
            'verification'    => $verification,
            'userProfile'     => $userProfile,
            'specificProfile' => $specificProfile,
        ]);
    }

    public function submitRevision()
    {
        $userId = (int) (session()->get('revision_user_id') ?: session()->getFlashdata('pending_user_id') ?: 0);
        if ($userId < 1) {
            return redirect()->to(site_url('dashboard/masuk'))
                ->with('error', 'Sesi perbaikan akun tidak ditemukan atau telah kedaluwarsa. Silakan masuk kembali.');
        }

        $userModel = new UserModel();
        $user = $userModel->find($userId);
        if (! $user || ($user['account_status'] ?? '') !== 'revision_required') {
            return redirect()->to(site_url('dashboard/status-akun'))
                ->with('error', 'Akun ini tidak berada dalam status perlu perbaikan data.');
        }

        $post = (array) ($this->request->getPost() ?: $_POST);
        $name  = trim((string) ($post['name'] ?? $user['name'] ?? ''));
        $phone = preg_replace('/[\s()-]+/', '', trim((string) ($post['phone'] ?? $user['phone'] ?? '')));
        $addressLine = trim((string) ($post['address_line'] ?? ''));
        $revisionReply = trim((string) ($post['revision_reply'] ?? ''));

        if (mb_strlen($name) < 3) {
            session()->setFlashdata('pending_user_id', $userId);
            return redirect()->back()->withInput()->with('error', 'Nama lengkap minimal 3 karakter.');
        }
        if ($phone !== '' && ! preg_match('/^\+?\d{8,16}$/', $phone)) {
            session()->setFlashdata('pending_user_id', $userId);
            return redirect()->back()->withInput()->with('error', 'Format nomor telepon/WhatsApp tidak valid.');
        }

        $db = db_connect();
        $now = date('Y-m-d H:i:s');
        $db->transStart();

        $userModel->skipValidation(true)->update($userId, [
            'name'           => $name,
            'phone'          => $phone ?: $user['phone'],
            'account_status' => 'pending_verification',
            'status_reason'  => $revisionReply !== '' ? ('Perbaikan pendaftar: ' . $revisionReply) : null,
            'updated_at'     => $now,
        ]);

        if ($addressLine !== '') {
            $db->table('user_profiles')
                ->where('user_id', $userId)
                ->update(['address_line' => $addressLine, 'updated_at' => $now]);
        }

        $latestVer = $db->table('profile_verifications')
            ->where('user_id', $userId)
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        if ($latestVer) {
            $newNotes = $revisionReply !== ''
                ? trim(((string) ($latestVer['notes'] ?? '')) . "\n[Balasan Pendaftar " . date('d/m/Y H:i') . "]: " . $revisionReply)
                : ($latestVer['notes'] ?? null);
            $db->table('profile_verifications')
                ->where('id', (int) $latestVer['id'])
                ->update([
                    'status'     => 'pending',
                    'notes'      => $newNotes,
                    'updated_at' => $now,
                ]);
        } else {
            $db->table('profile_verifications')->insert([
                'user_id'           => $userId,
                'verification_type' => 'profile_registration',
                'status'            => 'pending',
                'requested_by'      => $userId,
                'notes'             => $revisionReply !== '' ? $revisionReply : null,
                'created_at'        => $now,
                'updated_at'        => $now,
            ]);
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            session()->setFlashdata('pending_user_id', $userId);
            return redirect()->back()->withInput()->with('error', 'Gagal mengirim pengajuan perbaikan data. Silakan coba lagi.');
        }

        try {
            (new AuditService())->log($userId, 'profile_verification.resubmit', 'users', 'users', $userId, [
                'revision_reply' => $revisionReply,
            ]);
        } catch (\Throwable) {
        }

        session()->setFlashdata('pending_user_id', $userId);
        return redirect()->to(site_url('dashboard/status-akun'))
            ->with('message', 'Perbaikan data profil berhasil dikirim ulang dan masuk antrean verifikasi Operator/Admin.');
    }
}
