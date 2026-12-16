<?php

namespace App\Controllers\Landing;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Private and public file streamer for file_assets rows with RBAC authorization & zero-404 fallback support.
 */
class FileController extends Controller
{
    public function show($id): ResponseInterface
    {
        $id = (int) $id;
        $db = db_connect();

        $userId = (int) (session()->get('user_id') ?: 0);
        $isLoggedIn = (bool) (session()->get('isLoggedIn') || session()->get('logged_in') || $userId > 0);
        $roles = [];
        if ($isLoggedIn && $userId > 0) {
            $userStatus = $db->table('users')
                ->select('account_status')
                ->where('id', $userId)
                ->where('deleted_at', null)
                ->get()->getRowArray();
            if (! $userStatus || ($userStatus['account_status'] ?? 'active') !== 'active') {
                $isLoggedIn = false;
                $userId     = 0;
            } else {
                $dbRoles = $db->table('user_roles ur')
                    ->select('r.key, r.name')
                    ->join('roles r', 'r.id = ur.role_id', 'inner')
                    ->where('ur.user_id', $userId)
                    ->where('ur.status', 'active')
                    ->get()->getResultArray();
                $roles = array_values(array_filter(array_unique(array_map(
                    static fn (array $r): string => strtolower(trim((string) ($r['key'] ?: $r['name'] ?: ''))),
                    $dbRoles
                ))));
                if (empty($roles)) {
                    $hasAnyRoleRows = $db->table('user_roles')->where('user_id', $userId)->countAllResults() > 0;
                    if (! $hasAnyRoleRows) {
                        $roles = array_values(array_filter(array_unique(array_merge(
                            (array) (session()->get('roles') ?: []),
                            [(string) (session()->get('role') ?: '')]
                        ))));
                    }
                }
            }
        }

        // C-1: Hanya aset publik yang sah, berstatus available, dan belum dihapus yang boleh diakses publik
        $publicRow = $id > 0 ? $db->table('file_assets')
            ->where('id', $id)
            ->where('visibility', 'public')
            ->where('lifecycle_status', 'available')
            ->where('deleted_at', null)
            ->get()->getRowArray() : null;

        $row = null;
        if ($publicRow) {
            $resType = (string) ($publicRow['resource_type'] ?? '');
            $requiresPrivateCheck = in_array($resType, ['event_assessment', 'event_rundown'], true);
            $isUnpublishedRegAsset = false;
            if (in_array($resType, ['regulations', 'regulations/consolidated'], true)) {
                $regId = (int) ($publicRow['resource_id'] ?? 0);
                if ($regId > 0) {
                    $regPub = $db->table('regulations')
                        ->select('workflow_status, visibility, deleted_at')
                        ->where('id', $regId)
                        ->get()->getRowArray();
                    if (! $regPub || ($regPub['workflow_status'] ?? '') !== 'published' || ($regPub['visibility'] ?? '') !== 'public' || ! empty($regPub['deleted_at'])) {
                        $isUnpublishedRegAsset = true;
                    }
                }
            }
            if (! $requiresPrivateCheck && ! $isUnpublishedRegAsset) {
                $row = $publicRow;
            } elseif ($isLoggedIn && $this->isAuthorizedForFile($publicRow, $userId, $roles)) {
                $row = $publicRow;
            } else {
                return $this->response
                    ->setStatusCode(404)
                    ->setHeader('Content-Type', 'text/plain')
                    ->setBody('Aset berkas tidak ditemukan atau belum dipublikasikan.');
            }
        } else {
            // Cari apakah berkas terdaftar di database
            $asset = $id > 0 ? $db->table('file_assets')
                ->where('id', $id)
                ->where('lifecycle_status', 'available')
                ->where('deleted_at', null)
                ->get()->getRowArray() : null;

            if ($asset && $isLoggedIn && $this->isAuthorizedForFile($asset, $userId, $roles)) {
                $row = $asset;
            } elseif ($asset) {
                // Aset terdaftar dengan status restricted / internal namun tidak memiliki otorisasi akses
                return $this->response
                    ->setStatusCode(404)
                    ->setHeader('Content-Type', 'text/plain')
                    ->setBody('Aset berkas tidak ditemukan atau tidak tersedia untuk publik.');
            }
        }

        $fullPath = $row ? $this->resolveSafePath((string) ($row['path'] ?? '')) : null;
        $mime = $row['mime_type'] ?? null;
        $originalName = str_replace(['"', "'", "\r", "\n", "\t", '/', '\\'], '_', (string) ($row['original_name'] ?? ('file_' . $id)));
        $isDownload = (bool) ($this->request->getGet('download'));
        $isStrict   = (bool) ($this->request->getGet('strict'));
        $resType    = (string) ($row['resource_type'] ?? '');

        // If physical file exists and is strictly contained, stream it (with HTTP Range 206 support)
        if ($fullPath !== null && is_file($fullPath)) {
            if (empty($mime)) {
                $mime = mime_content_type($fullPath) ?: 'application/octet-stream';
            }

            if ($isDownload && in_array($resType, ['regulations', 'regulations/consolidated'], true) && ! empty($row['resource_id'])) {
                $ua    = (string) ($this->request->getUserAgent()->getAgentString());
                $isBot = $ua !== '' && (bool) preg_match('/Googlebot|bingbot|Slurp|DuckDuckBot|Baiduspider|YandexBot|SemrushBot|AhrefsBot|crawler|spider|\bbot\b/i', $ua);
                if (! $isBot) {
                    try {
                        $db->table('regulation_downloads')->insert([
                            'regulation_id' => (int) $row['resource_id'],
                            'version_id'    => null,
                            'file_id'       => $id,
                            'user_id'       => $userId > 0 ? $userId : null,
                            'access_type'   => 'admin_studio',
                            'created_at'    => date('Y-m-d H:i:s'),
                        ]);
                    } catch (\Throwable) {
                    }
                }
            }

            $etag        = null;
            $cacheMaxAge = 0;
            if (! $isDownload && $resType === 'regulation_category_icon') {
                $mtime       = (int) (@filemtime($fullPath) ?: 0);
                $fsize       = (int) (@filesize($fullPath) ?: 0);
                $etag        = '"catcov-' . $id . '-' . $mtime . '-' . $fsize . '"';
                $cacheMaxAge = 86400;
            } elseif (! $isDownload && in_array($resType, ['regulations', 'regulations/consolidated'], true)) {
                $mtime       = (int) (@filemtime($fullPath) ?: 0);
                $fsize       = (int) (@filesize($fullPath) ?: 0);
                $etag        = '"regf-' . $id . '-' . $mtime . '-' . $fsize . '"';
                $cacheMaxAge = 300;
            }

            $safeInlineMimes = [
                'application/pdf',
                'application/x-pdf',
                'image/png',
                'image/jpeg',
                'image/pjpeg',
                'image/webp',
                'image/gif',
                'video/mp4',
                'video/quicktime',
            ];
            if (! $isDownload && in_array($resType, ['event_material', 'meeting_documentation'], true) && ! in_array(strtolower((string) $mime), $safeInlineMimes, true)) {
                $isDownload = true;
            }

            return \App\Libraries\HttpFileStreamer::stream(
                $this->request,
                $this->response,
                $fullPath,
                (string) $mime,
                $originalName,
                $isDownload,
                $etag,
                $cacheMaxAge
            );
        }

        // --- FALLBACK LOGIC ---
        $isPdf = ($mime === 'application/pdf') || (isset($row['extension']) && strtolower((string) $row['extension']) === 'pdf');

        if ($isStrict || $isPdf || in_array($resType, ['regulations', 'regulations/consolidated', 'regulation_category_icon'], true)) {
            return $this->response
                ->setStatusCode(404)
                ->setHeader('Content-Type', 'text/plain')
                ->setBody('Berkas dokumen atau gambar tidak tersedia di penyimpanan.');
        }

        // Image fallback: prefer real JPEG asset if available
        $fallbackJpg = FCPATH . 'assets/main/images/blog/blog-2-1.jpg';
        if (is_file($fallbackJpg)) {
            return $this->response
                ->setStatusCode(200)
                ->setHeader('Content-Type', 'image/jpeg')
                ->setHeader('Content-Disposition', 'inline; filename="placeholder.jpg"')
                ->setBody(file_get_contents($fallbackJpg));
        }

        // Standalone SVG fallback
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="600" height="400" viewBox="0 0 600 400">'
            . '<rect width="100%" height="100%" fill="#1e293b"/>'
            . '<text x="50%" y="45%" fill="#94a3b8" font-family="system-ui,sans-serif" font-size="20" font-weight="600" text-anchor="middle">BegawiPengadaan</text>'
            . '<text x="50%" y="55%" fill="#64748b" font-family="system-ui,sans-serif" font-size="14" text-anchor="middle">Aset Media Terproteksi</text>'
            . '</svg>';

        return $this->response
            ->setStatusCode(200)
            ->setHeader('Content-Type', 'image/svg+xml')
            ->setHeader('Content-Disposition', 'inline; filename="placeholder.svg"')
            ->setBody($svg);
    }

    /**
     * Memeriksa otorisasi pengguna terautentikasi untuk mengakses aset non-publik (internal / restricted).
     */
    private function isAuthorizedForFile(array $row, int $userId, array $roles): bool
    {
        if ($userId <= 0) {
            return false;
        }

        // 1. Peran administratif penuh selalu berhak mengakses seluruh berkas domain terkait
        $authSvc = new \App\Services\Identity\AuthorizationService();
        if ($authSvc->isFullAdmin($roles)) {
            return true;
        }

        $resourceType = (string) ($row['resource_type'] ?? '');
        $visibility   = (string) ($row['visibility'] ?? 'restricted');
        $fileId       = (int) ($row['id'] ?? 0);
        $db           = db_connect();

        // 1B. Pengetatan berkas regulasi: cegah kebocoran naskah draft / non-published / terhapus ke user biasa
        if (in_array($resourceType, ['regulations', 'regulations/consolidated'], true)) {
            if ($authSvc->canAccessWorkspaceModule('regulations', $roles)) {
                return true;
            }
            $regId  = (int) ($row['resource_id'] ?? 0);
            $regRow = $regId > 0
                ? $db->table('regulations')->select('workflow_status, visibility, deleted_at')->where('id', $regId)->get()->getRowArray()
                : null;
            if (! $regRow && $fileId > 0) {
                $verRow = $db->table('regulation_versions rv')
                    ->select('r.workflow_status, r.visibility, r.deleted_at')
                    ->join('regulations r', 'r.id = rv.regulation_id', 'inner')
                    ->where('rv.file_id', $fileId)
                    ->get()->getRowArray();
                $regRow = $verRow ?: null;
            }
            if (! $regRow || ! empty($regRow['deleted_at']) || ($regRow['workflow_status'] ?? '') !== 'published') {
                return false;
            }
            $regVis = (string) ($regRow['visibility'] ?? 'internal');
            if ($regVis === 'restricted') {
                return false;
            }
            return in_array($regVis, ['public', 'internal'], true);
        }

        // 2. Berkas berstatus internal (non-regulasi) dapat diakses oleh seluruh pengguna yang login
        if ($visibility === 'internal') {
            return true;
        }

        // 3. Pemilik / pengunggah berkas selalu berhak mengakses berkasnya sendiri
        if (! empty($row['uploaded_by']) && (int) $row['uploaded_by'] === $userId) {
            return true;
        }

        // 4. Aset Materi Lesson Kelas (trainer & peserta harus terikat pada kelasnya)
        if ($resourceType === 'lesson') {

            // Cari keterkaitan lesson dan kelas
            $lesson = $db->table('lessons')->where('file_id', $fileId)->get()->getRowArray();
            if (! $lesson && ! empty($row['resource_id'])) {
                $lesson = $db->table('lessons')->where('id', (int) $row['resource_id'])->get()->getRowArray();
            }

            if ($lesson) {
                $module = $db->table('learning_modules')->where('id', (int) ($lesson['module_id'] ?? 0))->get()->getRowArray();
                $classId = (int) ($module['class_id'] ?? 0);

                if ($classId > 0) {
                    // Cek pendaftaran aktif atau selesai peserta pada kelas ini
                    $isEnrolled = $db->table('enrollments')
                        ->where('class_id', $classId)
                        ->where('user_id', $userId)
                        ->whereIn('status', ['active', 'completed'])
                        ->countAllResults() > 0;

                    if ($isEnrolled) {
                        return true;
                    }

                    // Cek penugasan trainer pada kelas ini
                    $isTrainer = $db->table('class_trainers')
                        ->where('class_id', $classId)
                        ->where('user_id', $userId)
                        ->countAllResults() > 0;

                    if ($isTrainer) {
                        return true;
                    }
                }
            }

            return false;
        }

        // 5. Aset Sertifikat
        if ($resourceType === 'certificate') {
            $cert = $db->table('certificates')
                ->groupStart()
                    ->where('file_id', $fileId)
                    ->orWhere('id', (int) ($row['resource_id'] ?? 0))
                ->groupEnd()
                ->where('user_id', $userId)
                ->get()->getRowArray();

            return $cert !== null;
        }

        // 6. Aset Penugasan & Tugas Peserta (batasi trainer sesuai kelas ampuannya)
        if (in_array($resourceType, ['assignment', 'assignment_submission', 'event_quiz_submission'], true)) {
            if (! empty($row['uploaded_by']) && (int) $row['uploaded_by'] === $userId) {
                return true;
            }
            if ($resourceType === 'event_quiz_submission') {
                return $authSvc->canAccessWorkspaceModule('events', $roles);
            }
            if (in_array('trainer', $roles, true) && $db->tableExists('class_trainers')) {
                $assignmentId = (int) ($row['resource_id'] ?? 0);
                if ($resourceType === 'assignment_submission' && $assignmentId > 0 && $db->tableExists('assignment_submissions')) {
                    $subRow = $db->table('assignment_submissions')->select('assignment_id')->where('id', $assignmentId)->get()->getRowArray();
                    $assignmentId = (int) ($subRow['assignment_id'] ?? $assignmentId);
                }
                if ($assignmentId > 0 && $db->tableExists('assignments')) {
                    $assignRow = $db->table('assignments')->select('class_id')->where('id', $assignmentId)->get()->getRowArray();
                    $classId   = (int) ($assignRow['class_id'] ?? 0);
                    if ($classId > 0) {
                        return $db->table('class_trainers')
                            ->where('class_id', $classId)
                            ->where('user_id', $userId)
                            ->countAllResults() > 0;
                    }
                }
            }

            return false;
        }

        // 7. Aset Konfigurasi Asesmen & Rundown Event (internal sistem; hanya admin modul event)
        if (in_array($resourceType, ['event_assessment', 'event_rundown'], true)) {
            if ($authSvc->canAccessWorkspaceModule('events', $roles)) {
                return true;
            }
            if ($resourceType === 'event_rundown') {
                $eventId = (int) ($row['resource_id'] ?? 0);
                if ($eventId > 0) {
                    $evtRow = $db->table('events')->select('event_category, meeting_access_type, visibility, status, deleted_at')->where('id', $eventId)->get()->getRowArray();
                    if ($evtRow && empty($evtRow['deleted_at']) && ! in_array(($evtRow['status'] ?? ''), ['draft', 'archived'], true)) {
                        if (($evtRow['event_category'] ?? 'event') === 'event' && in_array(($evtRow['visibility'] ?? 'public'), ['public', 'internal'], true)) {
                            return true;
                        }
                        return $db->table('event_registrations')
                            ->where('event_id', $eventId)
                            ->where('user_id', $userId)
                            ->whereIn('status', \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW)
                            ->countAllResults() > 0;
                    }
                }
            }
            return false;
        }

        // 8. Aset Event (Materi / Dokumentasi Rapat Kedinasan)
        if (in_array($resourceType, ['event_material', 'meeting_documentation'], true)) {
            if ($authSvc->canAccessWorkspaceModule('events', $roles)) {
                return true;
            }
            $eventId = (int) ($row['resource_id'] ?? 0);
            if ($eventId > 0) {
                $isRegistered = $db->table('event_registrations')
                    ->where('event_id', $eventId)
                    ->where('user_id', $userId)
                    ->whereIn('status', \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW)
                    ->countAllResults() > 0;

                if ($isRegistered) {
                    return true;
                }

                // Cek rapat: untuk rapat tertutup wajib masuk ruang rapat/registrasi terlebih dahulu
                $evtRow = $db->table('events')->select('event_category, meeting_access_type, status, deleted_at')->where('id', $eventId)->get()->getRowArray();
                $isClosedMeeting = $evtRow
                    && ($evtRow['event_category'] ?? 'event') === 'rapat'
                    && ($evtRow['meeting_access_type'] ?? 'open') === 'closed';

                // Cek apakah pengguna termasuk dalam daftar undangan Rapat Kedinasan (hanya untuk rapat terbuka)
                if (! $isClosedMeeting && $evtRow && empty($evtRow['deleted_at']) && $db->tableExists('meeting_invitations')) {
                    $invDirect = $db->table('meeting_invitations')
                        ->where('event_id', $eventId)
                        ->where('target_type', 'user')
                        ->where('user_id', $userId)
                        ->countAllResults() > 0;
                    if ($invDirect) {
                        return true;
                    }

                    $asn = $db->table('asn_profiles')->select('organization_unit_id')->where('user_id', $userId)->get()->getRowArray();
                    $unitId = (int) ($asn['organization_unit_id'] ?? 0);
                    if ($unitId > 0) {
                        $invOpd = $db->table('meeting_invitations')
                            ->where('event_id', $eventId)
                            ->where('target_type', 'opd')
                            ->where('organization_unit_id', $unitId)
                            ->countAllResults() > 0;
                        if ($invOpd) {
                            return true;
                        }
                    }
                }
            }
        }

        // 8. Aset Lampiran Tiket Konsultasi (hanya pengunggah / pemilik tiket / staff di atas)
        if ($resourceType === 'consultation_attachment') {
            $ticketId = (int) ($row['resource_id'] ?? 0);
            if ($ticketId > 0) {
                $ticket = $db->table('contact_messages')->select('admin_notes')->where('id', $ticketId)->get()->getRowArray();
                $notes = json_decode((string) ($ticket['admin_notes'] ?? '{}'), true);
                if (is_array($notes) && (int) ($notes['user_id'] ?? 0) === $userId) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * C-1: Validasi bahwa path relatif benar-benar berada di dalam direktori penyimpanan yang diizinkan (Anti Path Traversal).
     */
    private function resolveSafePath(string $relativePath): ?string
    {
        $clean = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $relativePath), DIRECTORY_SEPARATOR);
        if ($clean === '') {
            return null;
        }

        $allowedBases = [
            realpath(FCPATH . 'uploads'),
            realpath(WRITEPATH . 'uploads'),
            realpath(FCPATH . 'assets'),
        ];

        // Sebagian path di database diawali dengan 'uploads/', normalkan agar tidak terjadi double 'uploads/uploads/'
        $cleanStrip = ltrim(preg_replace('#^uploads[\\\\/]#i', '', $clean), DIRECTORY_SEPARATOR);

        foreach ($allowedBases as $basePath) {
            if ($basePath === false) {
                continue;
            }

            $baseReal = rtrim($basePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;

            // Uji variasi: tanpa awalan uploads/ jika basis sudah uploads, dan variasi asli $clean
            $subPaths = ($cleanStrip !== $clean && $cleanStrip !== '') ? [$cleanStrip, $clean] : [$clean];

            foreach ($subPaths as $sub) {
                $candidate = realpath($basePath . DIRECTORY_SEPARATOR . $sub);
                if ($candidate === false || ! is_file($candidate)) {
                    continue;
                }

                if (strncmp($candidate, $baseReal, strlen($baseReal)) === 0) {
                    return $candidate;
                }
            }
        }

        return null;
    }
}
