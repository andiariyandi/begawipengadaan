<?php

namespace App\Services\Communication;

use App\Models\Communication\EventAttendanceModel;
use App\Models\Communication\EventModel;
use App\Models\Communication\EventRegistrationModel;
use App\Models\Communication\NewsCategoryModel;
use App\Models\Communication\NewsModel;
use App\Services\AuditService;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Communication service: handles create/update/delete for news, categories,
 * events, registrations, attendance, with audit logging and a file upload
 * helper that writes through file_assets.
 */
class CommunicationService
{
    public function __construct(
        private readonly NewsModel $news = new NewsModel(),
        private readonly NewsCategoryModel $newsCategories = new NewsCategoryModel(),
        private readonly EventModel $events = new EventModel(),
        private readonly EventRegistrationModel $registrations = new EventRegistrationModel(),
        private readonly EventAttendanceModel $attendance = new EventAttendanceModel(),
        private readonly AuditService $audit = new AuditService(),
    ) {}

    // C-2: Anti Stored-XSS Sanitizer untuk konten publik
    private function sanitizeHtmlContent(string $raw): string
    {
        $processed = \App\Services\ContentMediaService::processInlineImages($raw, 'news');
        $clean = strip_tags($processed, '<p><br><b><strong><i><em><u><a><img><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><code><pre><hr>');
        $clean = preg_replace('/\s+on[a-z]+\s*=\s*(["\'][^"\']*["\']|[^\s>]+)/i', '', $clean);
        return preg_replace('/\b(href)\s*=\s*["\']\s*(javascript|data):[^"\']*["\']/i', '$1="#"', $clean);
    }

    // ============== NEWS ==============

    public function createNews(array $data, ?int $actorId = null): int
    {
        $now        = date('Y-m-d H:i:s');
        $title      = trim((string) ($data['title'] ?? ''));
        $customSlug = trim((string) ($data['slug'] ?? ''));
        $payload    = [
            'category_id'     => ! empty($data['category_id']) ? (int) $data['category_id'] : null,
            'title'           => $title,
            'slug'            => $this->news->generateUniqueSlug($customSlug !== '' ? $customSlug : ($title !== '' ? $title : 'berita')),
            'summary'         => (string) ($data['summary'] ?? ''),
            'reading_time'    => ! empty($data['reading_time']) ? trim((string) $data['reading_time']) : null,
            'tags'            => ! empty($data['tags']) ? trim((string) $data['tags']) : null,
            'content'         => $this->sanitizeHtmlContent((string) ($data['content'] ?? '')),
            'source_name'     => ! empty($data['source_name']) ? trim((string) $data['source_name']) : null,
            'source_url'      => ! empty($data['source_url']) ? trim((string) $data['source_url']) : null,
            'cover_caption'   => ! empty($data['cover_caption']) ? trim((string) $data['cover_caption']) : null,
            'is_featured'     => ! empty($data['is_featured']) ? 1 : 0,
            'carousel_enabled'=> ! empty($data['carousel_enabled']) ? 1 : 0,
            'carousel_order'  => ! empty($data['carousel_order']) ? (int) $data['carousel_order'] : null,
            'workflow_status' => (string) ($data['workflow_status'] ?? 'draft'),
            'visibility'      => (string) ($data['visibility'] ?? 'public'),
            'author_id'       => $actorId,
            'scheduled_at'    => $this->parseDateTime($data['scheduled_at'] ?? null),
        ];
        if (! empty($data['cover_file'])) {
            $fileId = $this->storeFile($data['cover_file'], 'news_cover', $actorId);
            if ($fileId) {
                $payload['cover_file_id'] = $fileId;
            }
        }
        if (($payload['workflow_status'] ?? '') === 'published') {
            $payload['published_at'] = ! empty($data['published_at']) ? $this->parseDateTime($data['published_at']) : $now;
            $payload['published_by'] = $actorId;
        }
        $payload['created_at'] = $now;
        $payload['updated_at'] = $now;

        $id = (int) $this->news->insert($payload, true);
        $this->audit->log($actorId, 'news.create', 'news', 'news', $id, ['title' => $payload['title']]);
        return $id;
    }

    public function updateNews(int $id, array $data, ?int $actorId = null): bool
    {
        $current = $this->news->find($id);
        if (! $current) {
            return false;
        }
        $title      = trim((string) ($data['title'] ?? ''));
        $customSlug = trim((string) ($data['slug'] ?? ''));
        $newSlug    = (string) ($current['slug'] ?? '');
        if ($customSlug !== '' && $customSlug !== $newSlug) {
            $newSlug = $this->news->generateUniqueSlug($customSlug, $id);
        } elseif ($title !== '' && $title !== ($current['title'] ?? '')) {
            $newSlug = $this->news->generateUniqueSlug($title, $id);
        }

        $payload = [
            'category_id'     => ! empty($data['category_id']) ? (int) $data['category_id'] : null,
            'title'           => $title,
            'slug'            => $newSlug,
            'summary'         => (string) ($data['summary'] ?? ''),
            'reading_time'    => ! empty($data['reading_time']) ? trim((string) $data['reading_time']) : null,
            'tags'            => ! empty($data['tags']) ? trim((string) $data['tags']) : null,
            'content'         => $this->sanitizeHtmlContent((string) ($data['content'] ?? '')),
            'source_name'     => ! empty($data['source_name']) ? trim((string) $data['source_name']) : null,
            'source_url'      => ! empty($data['source_url']) ? trim((string) $data['source_url']) : null,
            'cover_caption'   => ! empty($data['cover_caption']) ? trim((string) $data['cover_caption']) : null,
            'is_featured'     => ! empty($data['is_featured']) ? 1 : 0,
            'carousel_enabled'=> ! empty($data['carousel_enabled']) ? 1 : 0,
            'carousel_order'  => ! empty($data['carousel_order']) ? (int) $data['carousel_order'] : null,
            'workflow_status' => (string) ($data['workflow_status'] ?? 'draft'),
            'visibility'      => (string) ($data['visibility'] ?? 'public'),
            'scheduled_at'    => $this->parseDateTime($data['scheduled_at'] ?? null),
            'updated_at'      => date('Y-m-d H:i:s'),
        ];
        if (! empty($data['remove_cover'])) {
            $payload['cover_file_id'] = null;
        }
        if (! empty($data['cover_file'])) {
            $fileId = $this->storeFile($data['cover_file'], 'news_cover', $actorId);
            if ($fileId) {
                $payload['cover_file_id'] = $fileId;
            }
        }
        if (! empty($data['published_at'])) {
            $payload['published_at'] = $this->parseDateTime($data['published_at']);
        } elseif (($payload['workflow_status'] ?? '') === 'published' && empty($current['published_at'])) {
            $payload['published_at'] = date('Y-m-d H:i:s');
            $payload['published_by'] = $actorId;
        }
        $ok = (bool) $this->news->update($id, $payload);
        if ($ok) {
            $this->audit->log($actorId, 'news.update', 'news', 'news', $id);
        }
        return $ok;
    }

    public function deleteNews(int $id, ?int $actorId = null): bool
    {
        $ok = (bool) $this->news->delete($id);
        if ($ok) {
            $this->audit->log($actorId, 'news.delete', 'news', 'news', $id);
        }
        return $ok;
    }

    // ============== CATEGORIES ==============

    public function createCategory(array $data, ?int $actorId = null): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        $slug = ! empty($data['slug']) ? url_title(strtolower(trim((string) $data['slug'])), '-', true) : $this->newsCategories->generateUniqueSlug($name);
        $isActive = array_key_exists('is_active', $data) ? (! empty($data['is_active']) ? 1 : 0) : 1;
        $id = (int) $this->newsCategories->insert([
            'name'        => $name,
            'slug'        => $slug,
            'description' => (string) ($data['description'] ?? ''),
            'is_active'   => $isActive,
            'created_at'  => date('Y-m-d H:i:s'),
            'updated_at'  => date('Y-m-d H:i:s'),
        ], true);
        $this->audit->log($actorId, 'news_category.create', 'news_categories', 'news_category', $id);
        return $id;
    }

    public function updateCategory(int $id, array $data, ?int $actorId = null): bool
    {
        $name = trim((string) ($data['name'] ?? ''));
        $slug = ! empty($data['slug']) ? url_title(strtolower(trim((string) $data['slug'])), '-', true) : $this->newsCategories->generateUniqueSlug($name !== '' ? $name : 'kategori', $id);
        $isActive = array_key_exists('is_active', $data) ? (! empty($data['is_active']) ? 1 : 0) : 0;
        $ok = (bool) $this->newsCategories->update($id, [
            'name'        => $name,
            'slug'        => $slug,
            'description' => (string) ($data['description'] ?? ''),
            'is_active'   => $isActive,
            'updated_at'  => date('Y-m-d H:i:s'),
        ]);
        if ($ok) {
            $this->audit->log($actorId, 'news_category.update', 'news_categories', 'news_category', $id);
        }
        return $ok;
    }

    public function deleteCategory(int $id, ?int $actorId = null): bool
    {
        $usedCount = (int) $this->news->where('category_id', $id)->countAllResults();
        if ($usedCount > 0) {
            throw new \RuntimeException("Kategori tidak dapat dihapus karena masih digunakan oleh {$usedCount} berita.");
        }
        $ok = (bool) $this->newsCategories->delete($id);
        if ($ok) {
            $this->audit->log($actorId, 'news_category.delete', 'news_categories', 'news_category', $id);
        }
        return $ok;
    }

    // ============== EVENTS ==============

    private function prepareEventPayload(array $data, ?array $current, ?int $actorId): array
    {
        $now  = date('Y-m-d H:i:s');
        $mode = strtolower(trim((string) ($data['mode'] ?? ($current['mode'] ?? 'online'))));
        $type = strtolower(trim((string) ($data['type'] ?? ($current['type'] ?? 'webinar'))));

        if (in_array($type, ['online', 'offline', 'hybrid'], true) && ! in_array($mode, ['online', 'offline', 'hybrid'], true)) {
            $temp = $mode;
            $mode = $type;
            $type = in_array($temp, ['open', 'invitation', 'closed'], true) ? ($current['type'] ?? 'webinar') : $temp;
        }
        if (! in_array($mode, ['online', 'offline', 'hybrid'], true)) {
            $mode = $current['mode'] ?? 'online';
        }

        $validStatuses = ['draft', 'coming_soon', 'open_registration', 'full', 'finished', 'cancelled'];
        $status        = strtolower(trim((string) ($data['status'] ?? ($current['status'] ?? 'draft'))));
        if (in_array($status, ['publish', 'published', 'ongoing'], true)) {
            $status = 'open_registration';
        }
        if (! in_array($status, $validStatuses, true)) {
            $status = $current['status'] ?? 'draft';
        }

        $validVisibilities = ['public', 'internal', 'restricted'];
        $visibility        = strtolower(trim((string) ($data['visibility'] ?? ($current['visibility'] ?? 'public'))));
        if (! in_array($visibility, $validVisibilities, true)) {
            $visibility = $current['visibility'] ?? 'public';
        }

        $title = isset($data['title']) && trim((string) $data['title']) !== ''
            ? trim((string) $data['title'])
            : (string) ($current['title'] ?? '');
        if ($title === '') {
            throw new \InvalidArgumentException('Judul event wajib diisi.');
        }

        $startAt = ($current === null || (array_key_exists('start_at', $data) && $data['start_at'] !== ''))
            ? $this->parseDateTime($data['start_at'] ?? null)
            : ($current['start_at'] ?? null);
        $endAt   = ($current === null || (array_key_exists('end_at', $data) && $data['end_at'] !== ''))
            ? $this->parseDateTime($data['end_at'] ?? null)
            : ($current['end_at'] ?? null);
        if ($startAt === null || $endAt === null) {
            throw new \InvalidArgumentException('Waktu mulai dan waktu selesai acara wajib diisi.');
        }
        if (strtotime($endAt) < strtotime($startAt)) {
            throw new \InvalidArgumentException('Waktu selesai acara tidak boleh lebih awal dari waktu mulai.');
        }

        $regOpenAt  = ($current === null || array_key_exists('registration_open_at', $data))
            ? $this->parseDateTime($data['registration_open_at'] ?? null)
            : ($current['registration_open_at'] ?? null);
        $regCloseAt = ($current === null || array_key_exists('registration_close_at', $data))
            ? $this->parseDateTime($data['registration_close_at'] ?? null)
            : ($current['registration_close_at'] ?? null);
        if ($regOpenAt !== null && $regCloseAt !== null && strtotime($regCloseAt) < strtotime($regOpenAt)) {
            throw new \InvalidArgumentException('Tanggal penutupan pendaftaran tidak boleh lebih awal dari tanggal pembukaan.');
        }

        $eventCategory = strtolower(trim((string) ($data['event_category'] ?? ($current['event_category'] ?? 'event'))));
        if (! in_array($eventCategory, ['event', 'rapat'], true)) {
            $eventCategory = 'event';
        }

        // Jika memilih jenis rapat langsung namun event_category belum diset, otomatis anggap sebagai rapat
        if ($eventCategory === 'event' && isset(MeetingService::meetingTypes()[$type])) {
            $eventCategory = 'rapat';
        }

        $certEnabled = $eventCategory === 'rapat'
            ? 0
            : (array_key_exists('certificate_enabled', $data)
                ? (! empty($data['certificate_enabled']) ? 1 : 0)
                : (int) ($current['certificate_enabled'] ?? 0));

        $meetingAccessType = strtolower(trim((string) ($data['meeting_access_type'] ?? ($current['meeting_access_type'] ?? 'open'))));
        if (! in_array($meetingAccessType, ['open', 'closed'], true)) {
            $meetingAccessType = 'open';
        }

        $meetingQrToken = trim((string) ($current['meeting_qr_token'] ?? ''));
        if ($eventCategory === 'rapat' && $meetingQrToken === '') {
            $meetingQrToken = MeetingService::generateQrToken();
        }

        $meetingCodeRaw  = array_key_exists('meeting_code', $data)
            ? strtoupper(trim((string) $data['meeting_code']))
            : strtoupper(trim((string) ($current['meeting_code'] ?? '')));
        if ($eventCategory !== 'rapat' || $meetingAccessType === 'open') {
            $meetingCodeRaw = '';
        } elseif ($meetingAccessType === 'closed' && $meetingCodeRaw === '') {
            $meetingCodeRaw = MeetingService::generateMeetingCode();
        }
        if ($eventCategory === 'rapat' && $meetingCodeRaw !== '') {
            if (! preg_match('/^[A-Z0-9\-]{4,32}$/', $meetingCodeRaw)) {
                throw new \InvalidArgumentException('Kode rapat harus 4–32 karakter (huruf kapital, angka, atau tanda hubung -).');
            }
            $mCodeHash = hash('sha256', $meetingCodeRaw);
            $dupQ      = db_connect()->table('events')
                ->select('id')
                ->where('deleted_at IS NULL')
                ->groupStart()
                    ->where('meeting_code_hash', $mCodeHash)
                    ->orWhere('UPPER(meeting_code) = ' . db_connect()->escape($meetingCodeRaw), null, false)
                ->groupEnd();
            if ($current !== null && ! empty($current['id'])) {
                $dupQ->where('id !=', (int) $current['id']);
            }
            if ($dupQ->get()->getRowArray()) {
                throw new \InvalidArgumentException("Kode Rapat '{$meetingCodeRaw}' sudah digunakan pada agenda rapat lain. Gunakan kode yang unik atau kosongkan agar dibuat otomatis.");
            }
        }
        $meetingCodeHash = ($meetingCodeRaw !== '') ? hash('sha256', $meetingCodeRaw) : null;

        $organizerDefault = 'Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung';
        $organizerName = array_key_exists('organizer_name', $data)
            ? trim((string) $data['organizer_name'])
            : trim((string) ($current['organizer_name'] ?? ''));
        if ($eventCategory === 'rapat' && $organizerName === '') {
            $organizerName = $organizerDefault;
        }

        $slug = $current === null
            ? $this->events->generateUniqueSlug($title)
            : (($title !== $current['title']) ? $this->events->generateUniqueSlug($title, (int) $current['id']) : $current['slug']);

        $payload = [
            'title'                   => $title,
            'slug'                    => $slug,
            'type'                    => $type !== '' ? $type : ($current['type'] ?? ($eventCategory === 'rapat' ? 'rapat_koordinasi' : 'webinar')),
            'event_category'          => $eventCategory,
            'organizer_name'          => $organizerName !== '' ? $organizerName : null,
            'meeting_access_type'     => $meetingAccessType,
            'meeting_code'            => $meetingCodeRaw !== '' ? $meetingCodeRaw : null,
            'meeting_code_hash'       => $meetingCodeHash,
            'meeting_qr_token'        => $meetingQrToken !== '' ? $meetingQrToken : null,
            'meeting_leader_name'     => array_key_exists('meeting_leader_name', $data) ? (trim((string) $data['meeting_leader_name']) ?: null) : ($current['meeting_leader_name'] ?? null),
            'meeting_leader_title'    => array_key_exists('meeting_leader_title', $data) ? (trim((string) $data['meeting_leader_title']) ?: null) : ($current['meeting_leader_title'] ?? null),
            'meeting_secretary_name'  => array_key_exists('meeting_secretary_name', $data) ? (trim((string) $data['meeting_secretary_name']) ?: null) : ($current['meeting_secretary_name'] ?? null),
            'meeting_secretary_title' => array_key_exists('meeting_secretary_title', $data) ? (trim((string) $data['meeting_secretary_title']) ?: null) : ($current['meeting_secretary_title'] ?? null),
            'allow_uninvited_access'  => 1,
            'mode'                    => $mode,
            'status'                  => $status,
            'visibility'              => $visibility,
            'summary'                 => array_key_exists('summary', $data) ? (string) $data['summary'] : (string) ($current['summary'] ?? ''),
            'meeting_purpose'         => array_key_exists('meeting_purpose', $data) ? (trim((string) $data['meeting_purpose']) ?: null) : ($current['meeting_purpose'] ?? null),
            'description'             => array_key_exists('description', $data) ? (string) $data['description'] : (string) ($current['description'] ?? ''),
            'start_at'                => $startAt,
            'end_at'                  => $endAt,
            'location'                => array_key_exists('location', $data) ? (string) $data['location'] : (string) ($current['location'] ?? ''),
            'meeting_url'             => array_key_exists('meeting_url', $data) ? (string) $data['meeting_url'] : (string) ($current['meeting_url'] ?? ''),
            'registration_open_at'    => $regOpenAt,
            'registration_close_at'   => $regCloseAt,
            'capacity'                => array_key_exists('capacity', $data) ? (($data['capacity'] !== '' && $data['capacity'] !== null) ? max(0, (int) $data['capacity']) : null) : ($current['capacity'] ?? null),
            'waitlist_enabled'        => array_key_exists('waitlist_enabled', $data) ? (! empty($data['waitlist_enabled']) ? 1 : 0) : (int) ($current['waitlist_enabled'] ?? 0),
            'certificate_enabled'     => $certEnabled,
            'is_featured'             => array_key_exists('is_featured', $data) ? (! empty($data['is_featured']) ? 1 : 0) : (int) ($current['is_featured'] ?? 0),
            'carousel_enabled'        => 0,
            'carousel_order'          => null,
            'updated_by'              => ($actorId && $actorId > 0) ? $actorId : ($current['updated_by'] ?? null),
            'updated_at'              => $now,
        ];

        if ($current === null) {
            $payload['created_by'] = ($actorId && $actorId > 0) ? $actorId : null;
            $payload['created_at'] = $now;
        }

        if ($certEnabled === 1 && $eventCategory !== 'rapat' && empty($current['attendance_code'])) {
            $rawCode                        = $this->formatNewAttendanceCode();
            $payload['attendance_code']      = $rawCode;
            $payload['attendance_code_hash'] = hash('sha256', $rawCode);
        }

        if ($status === 'cancelled' && (($current['status'] ?? '') !== 'cancelled')) {
            $payload['cancelled_by']        = ($actorId && $actorId > 0) ? $actorId : null;
            $payload['cancelled_at']        = $now;
            $payload['cancellation_reason'] = trim((string) ($data['cancellation_reason'] ?? 'Dibatalkan oleh Administrator'));
        } elseif ($status === 'cancelled' && ! empty($data['cancellation_reason'])) {
            $payload['cancellation_reason'] = trim((string) $data['cancellation_reason']);
        } elseif ($status !== 'cancelled' && (($current['status'] ?? '') === 'cancelled')) {
            $payload['cancelled_by']        = null;
            $payload['cancelled_at']        = null;
            $payload['cancellation_reason'] = null;
        }

        if (! empty($data['remove_cover'])) {
            $payload['cover_file_id'] = null;
        }

        $uploadedFileId = null;
        if (! empty($data['cover_file'])) {
            $uploadedFileId = $this->storeFile($data['cover_file'], 'event_cover', $actorId);
            if ($uploadedFileId) {
                $payload['cover_file_id'] = $uploadedFileId;
            }
        }

        if (! $uploadedFileId && empty($data['remove_cover']) && ! empty($data['existing_cover_path'])) {
            $resolvedId = $this->resolveExistingCoverAsset((string) $data['existing_cover_path'], 'event_cover', $actorId);
            if ($resolvedId !== null) {
                $payload['cover_file_id'] = $resolvedId;
            }
        }

        return $payload;
    }

    private function resolveExistingCoverAsset(string $rawPath, string $resourceType, ?int $actorId): ?int
    {
        $clean = ltrim(str_replace('\\', '/', trim($rawPath)), '/');
        if ($clean === '' || str_contains($clean, '..') || str_contains($clean, "\0")) {
            return null;
        }
        if (preg_match('#^(?:index\.php/)?file/(\d+)$#', $clean, $m)) {
            $fid = (int) $m[1];
            $exists = db_connect()->table('file_assets')->select('id')->where('id', $fid)->where('deleted_at IS NULL')->get()->getRowArray();
            return $exists ? $fid : null;
        }

        // Batasi hanya pada direktori & ekstensi gambar poster event yang sah (cegah copy file internal ke public/)
        if (! str_starts_with($clean, 'uploads/event_cover/')) {
            return null;
        }
        $ext = strtolower(pathinfo($clean, PATHINFO_EXTENSION));
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
            return null;
        }

        $db    = db_connect();
        $asset = $db->table('file_assets')->where('path', $clean)->where('deleted_at IS NULL')->orderBy('id', 'DESC')->get()->getRowArray();
        $fcRel = rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
        $wrRel = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);

        // Mirror writable <-> public so both base_url() and /file/:id work
        if (! is_file($fcRel) && is_file($wrRel)) {
            $fcDir = dirname($fcRel);
            if (! is_dir($fcDir)) {
                @mkdir($fcDir, 0755, true);
            }
            @copy($wrRel, $fcRel);
        }

        if ($asset) {
            return (int) $asset['id'];
        }

        $phys = is_file($fcRel) ? $fcRel : (is_file($wrRel) ? $wrRel : null);
        if ($phys === null) {
            return null;
        }

        $now = date('Y-m-d H:i:s');
        $db->table('file_assets')->insert([
            'disk'             => 'local',
            'path'             => $clean,
            'original_name'    => basename($clean),
            'stored_name'      => basename($clean),
            'extension'        => strtolower(pathinfo($clean, PATHINFO_EXTENSION) ?: 'png'),
            'mime_type'        => @mime_content_type($phys) ?: 'image/png',
            'size_bytes'       => (int) @filesize($phys),
            'visibility'       => 'public',
            'lifecycle_status' => 'available',
            'resource_type'    => $resourceType,
            'resource_id'      => null,
            'uploaded_by'      => $actorId,
            'available_at'     => $now,
            'created_at'       => $now,
            'updated_at'       => $now,
        ]);

        return (int) $db->insertID() ?: null;
    }

    private function syncEventRundownFromInput(int $eventId, array $data, ?int $actorId): void
    {
        if (isset($data['rundown']) && is_array($data['rundown'])) {
            (new \App\Services\EventRundownService())->saveRundown($eventId, $data['rundown'], $actorId);
        } elseif (array_key_exists('rundown_data', $data) && $data['rundown_data'] !== '' && $data['rundown_data'] !== null) {
            $rundownParsed = is_string($data['rundown_data']) ? json_decode($data['rundown_data'], true) : $data['rundown_data'];
            if (is_array($rundownParsed)) {
                (new \App\Services\EventRundownService())->saveRundown($eventId, $rundownParsed, $actorId);
            }
        }
    }

    private function syncMeetingInvitationsFromInput(int $eventId, array $data, ?int $actorId): void
    {
        if (! empty($data['sync_meeting_invitations'])) {
            $userIds        = is_array($data['invite_user_ids'] ?? null) ? $data['invite_user_ids'] : [];
            $opdIds         = is_array($data['invite_opd_ids'] ?? null) ? $data['invite_opd_ids'] : [];
            $roleLabels     = is_array($data['invite_role_labels'] ?? null) ? $data['invite_role_labels'] : [];
            $manualInvitees = (array_key_exists('invite_manual_submitted', $data) || array_key_exists('invite_manual', $data))
                ? (is_array($data['invite_manual'] ?? null) ? $data['invite_manual'] : [])
                : null;
            (new MeetingService())->syncInvitations($eventId, $userIds, $opdIds, $roleLabels, $actorId, $manualInvitees);
        }
    }

    public function formatNewAttendanceCode(): string
    {
        return 'BGW-EVT-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 5));
    }

    public function createEvent(array $data, ?int $actorId = null): int
    {
        $db = db_connect();
        $db->transStart();
        $payload = $this->prepareEventPayload($data, null, $actorId);
        $id      = (int) $this->events->insert($payload, true);
        $this->syncEventRundownFromInput($id, $data, $actorId);
        $this->syncMeetingInvitationsFromInput($id, $data, $actorId);
        $db->transComplete();
        if ($db->transStatus() === false || $id <= 0) {
            throw new \RuntimeException('Gagal menyimpan data kegiatan baru secara atomik.');
        }
        $this->audit->log($actorId, 'event.create', 'events', 'event', $id);
        return $id;
    }

    public function updateEvent(int $id, array $data, ?int $actorId = null): bool
    {
        $current = $this->events->find($id);
        if (! $current) {
            return false;
        }
        $previousStatus = strtolower(trim((string) ($current['status'] ?? '')));
        $db             = db_connect();
        $db->transStart();
        $payload        = $this->prepareEventPayload($data, $current, $actorId);
        $ok             = (bool) $this->events->update($id, $payload);
        if ($ok) {
            $this->syncEventRundownFromInput($id, $data, $actorId);
            $this->syncMeetingInvitationsFromInput($id, $data, $actorId);
        }
        $db->transComplete();
        if ($db->transStatus() === false) {
            throw new \RuntimeException('Gagal memperbarui data kegiatan secara atomik.');
        }
        if ($ok) {
            $this->audit->log($actorId, 'event.update', 'events', 'event', $id);
            $newStatus = strtolower(trim((string) ($payload['status'] ?? '')));
            if ($previousStatus !== 'cancelled' && $newStatus === 'cancelled') {
                $this->notifyEventCancellation(
                    $id,
                    (string) ($payload['title'] ?? ($current['title'] ?? 'Event')),
                    (string) ($payload['cancellation_reason'] ?? ''),
                    (string) ($payload['slug'] ?? ($current['slug'] ?? ''))
                );
            }
        }
        return $ok;
    }

    /**
     * Kirim notifikasi ke seluruh peserta terdaftar & waitlist saat event dibatalkan Admin.
     */
    private function notifyEventCancellation(int $eventId, string $eventTitle, string $reason = '', string $eventSlug = ''): void
    {
        $db            = db_connect();
        $targetStatuses = array_values(array_unique(array_merge(
            EventRegistrationStatus::ACCESS_RAW,
            EventRegistrationStatus::PENDING_RAW
        )));

        $rows = $db->table('event_registrations')
            ->select('user_id')
            ->where('event_id', $eventId)
            ->where('user_id IS NOT NULL', null, false)
            ->whereIn('status', $targetStatuses)
            ->groupBy('user_id')
            ->get()
            ->getResultArray();

        if (empty($rows)) {
            return;
        }

        $reasonText = trim($reason) !== '' ? ' Alasan: ' . trim($reason) : '';
        $subject    = 'Event Dibatalkan: ' . $eventTitle;
        $body       = "Kegiatan \"{$eventTitle}\" telah dibatalkan oleh panitia/administrator.{$reasonText}";
        $url        = site_url('workspace/peserta/event-saya/' . ($eventSlug !== '' ? $eventSlug : $eventId));

        try {
            $notif = new \App\Services\NotificationService($db);
            foreach ($rows as $row) {
                $uid = (int) ($row['user_id'] ?? 0);
                if ($uid <= 0) {
                    continue;
                }
                $notif->send($uid, 'event_cancelled', $subject, $body, [
                    'event_id' => $eventId,
                    'url'      => $url,
                ]);
            }
        } catch (\Throwable) {
        }
    }

    public function deleteEvent(int $id, ?int $actorId = null): bool
    {
        $current = $this->events->find($id);
        if (! $current) {
            throw new \RuntimeException('Event tidak ditemukan atau sudah dihapus.');
        }

        $this->events->update($id, [
            'is_featured'      => 0,
            'carousel_enabled' => 0,
            'carousel_order'   => null,
            'updated_by'       => ($actorId && $actorId > 0) ? $actorId : null,
        ]);

        $ok = (bool) $this->events->delete($id);
        if ($ok) {
            $this->audit->log($actorId, 'event.delete', 'events', 'event', $id);
        }
        return $ok;
    }

    /**
     * Ubah status registrasi event menggunakan 6 status kanonik
     * (lihat EventRegistrationStatus). Nilai disimpan sesuai CHECK constraint DB:
     *  - waitlist  -> status 'waitlisted'
     *  - confirmed -> status 'registered' (promoted_at dikosongkan, presensi direset)
     *  - promoted  -> status 'registered' + promoted_at
     *  - attended  -> status 'registered' + attendances.present
     *  - no_show   -> jika masih antre: status 'rejected' (ditolak);
     *                 jika sudah disetujui: attendances.absent
     *  - cancelled -> status 'cancelled' + cancelled_at
     */
    public function updateRegistrationStatus(int $id, string $newStatus, ?int $actorId = null, ?string $reason = null): bool
    {
        $key = EventRegistrationStatus::normalizeInput($newStatus);
        if ($key === null) {
            throw new \InvalidArgumentException('Status registrasi tidak valid.');
        }

        $db  = db_connect();
        $reg = $db->table('event_registrations er')
            ->select('er.*, e.title AS event_title, e.slug AS event_slug')
            ->join('events e', 'e.id = er.event_id', 'left')
            ->where('er.id', $id)
            ->get()->getRowArray();
        if (! $reg) {
            throw new \RuntimeException('Registrasi event tidak ditemukan.');
        }

        $now   = date('Y-m-d H:i:s');
        $patch = ['updated_at' => $now];
        $attendanceAction = null; // 'present' | 'absent' | 'reset' | null

        switch ($key) {
            case EventRegistrationStatus::WAITLIST:
                $patch += ['status' => 'waitlisted', 'cancelled_at' => null, 'promoted_at' => null];
                $attendanceAction = 'reset';
                break;
            case EventRegistrationStatus::CONFIRMED:
                $patch += ['status' => 'registered', 'cancelled_at' => null, 'promoted_at' => null];
                $attendanceAction = 'reset';
                break;
            case EventRegistrationStatus::PROMOTED:
                $patch += ['status' => 'registered', 'cancelled_at' => null, 'promoted_at' => $reg['promoted_at'] ?: $now];
                $attendanceAction = 'reset';
                break;
            case EventRegistrationStatus::ATTENDED:
                $patch += ['status' => 'registered', 'cancelled_at' => null];
                $attendanceAction = 'present';
                break;
            case EventRegistrationStatus::NO_SHOW:
                if (EventRegistrationStatus::hasAccess($reg['status'] ?? '')) {
                    $patch += ['status' => 'registered'];
                    $attendanceAction = 'absent';
                } else {
                    $patch += ['status' => 'rejected'];
                }
                break;
            case EventRegistrationStatus::CANCELLED:
                $patch += ['status' => 'cancelled', 'cancelled_at' => $now];
                break;
        }
        if ($reason !== null && trim($reason) !== '') {
            $patch['status_reason'] = trim($reason);
        }

        $db->transStart();
        $db->table('event_registrations')->where('id', $id)->update($patch);

        if ($attendanceAction === 'present' || $attendanceAction === 'absent') {
            $this->writeAttendanceRow($id, $attendanceAction, $actorId, $reason ?: ($attendanceAction === 'present' ? 'Ditandai Hadir oleh petugas' : 'Ditandai Tidak Hadir (No-Show) oleh petugas'));
        } elseif ($attendanceAction === 'reset') {
            $db->table('attendances')->where('event_registration_id', $id)->whereIn('status', ['present', 'absent'])->delete();
        }

        $this->audit->log($actorId, 'event_registration.update', 'event_registrations', 'event_registration', $id, [
            'from' => EventRegistrationStatus::resolve($reg['status'] ?? null),
            'to'   => $key,
        ], $reason);

        // Jika pendaftaran dibatalkan atau ditolak, rekonsiliasi kuota event dan promosikan antrian waitlist
        if (in_array($key, [EventRegistrationStatus::CANCELLED, EventRegistrationStatus::NO_SHOW], true)) {
            $eventId = (int) ($reg['event_id'] ?? 0);
            if ($eventId > 0) {
                $this->reconcileEventCapacityAndWaitlist($eventId);
            }
        }
        $db->transComplete();

        if (! $db->transStatus()) {
            return false;
        }

        $this->notifyRegistrationStatus($reg, $key, $reason);
        return true;
    }

    /**
     * Kirim notifikasi personal kepada pendaftar ketika status berubah.
     */
    private function notifyRegistrationStatus(array $reg, string $key, ?string $reason = null): void
    {
        $title = (string) ($reg['event_title'] ?? 'Event');
        [$type, $subject, $body] = match ($key) {
            EventRegistrationStatus::CONFIRMED => ['event_registration_approved', 'Pendaftaran Event Disetujui', "Pendaftaran Anda pada \"{$title}\" telah disetujui (Terdaftar/Confirmed). Ruang kegiatan kini dapat diakses."],
            EventRegistrationStatus::PROMOTED  => ['event_registration_promoted', 'Dipromosikan dari Waitlist', "Selamat! Anda dipromosikan dari antrian waitlist pada \"{$title}\". Ruang kegiatan kini dapat diakses."],
            EventRegistrationStatus::ATTENDED  => ['event_attendance_present', 'Kehadiran Tercatat', "Kehadiran Anda pada \"{$title}\" telah tercatat (Hadir)."],
            EventRegistrationStatus::NO_SHOW   => ['event_registration_rejected', 'Status Tidak Hadir (No-Show)', "Status Anda pada \"{$title}\" adalah Tidak Hadir (No-Show)." . ($reason ? ' Catatan: ' . $reason : '')],
            EventRegistrationStatus::CANCELLED => ['event_registration_cancelled', 'Pendaftaran Event Dibatalkan', "Pendaftaran Anda pada \"{$title}\" telah dibatalkan." . ($reason ? ' Catatan: ' . $reason : '')],
            default                            => ['event_registration_waitlisted', 'Masuk Antrian Waitlist', "Pendaftaran Anda pada \"{$title}\" berada dalam antrian (Waitlist) menunggu persetujuan panitia."],
        };
        try {
            $targetRef = ! empty($reg['event_slug']) ? (string) $reg['event_slug'] : (string) ((int) $reg['event_id']);
            (new \App\Services\NotificationService(db_connect()))->send(
                (int) $reg['user_id'],
                $type,
                $subject,
                $body,
                ['event_id' => (int) $reg['event_id'], 'url' => site_url('workspace/peserta/event-saya/' . $targetRef)]
            );
        } catch (\Throwable) {
        }
    }

    /**
     * Upsert satu baris attendances (unik per registrasi).
     */
    private function writeAttendanceRow(int $registrationId, string $status, ?int $actorId, ?string $notes): int
    {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');
        $existing = $db->table('attendances')->where('event_registration_id', $registrationId)->get()->getRowArray();
        if ($existing) {
            $db->table('attendances')->where('id', (int) $existing['id'])->update([
                'status'      => $status,
                'recorded_by' => $actorId ?: null,
                'recorded_at' => $now,
                'notes'       => $notes,
                'updated_at'  => $now,
            ]);
            return (int) $existing['id'];
        }
        $db->table('attendances')->insert([
            'event_registration_id' => $registrationId,
            'status'                => $status,
            'recorded_by'           => $actorId ?: null,
            'recorded_at'           => $now,
            'notes'                 => $notes,
            'created_at'            => $now,
            'updated_at'            => $now,
        ]);
        return (int) $db->insertID();
    }

    public function recordAttendance(int $registrationId, string $status, ?int $actorId = null, ?string $notes = null): bool
    {
        if (! in_array($status, ['present', 'absent', 'excused'], true)) {
            throw new \InvalidArgumentException('Status kehadiran tidak valid.');
        }

        // Petugas menandai Hadir untuk pendaftar yang masih antre: otomatis disetujui (registered)
        $reg = $this->registrations->find($registrationId);
        if ($reg) {
            $regStatus = (string) ($reg['status'] ?? '');
            if ($status === 'present' && ! EventRegistrationStatus::hasAccess($regStatus)) {
                if ($regStatus === 'cancelled') {
                    throw new \RuntimeException('Registrasi yang dibatalkan tidak dapat ditandai hadir.');
                }
                $this->registrations->update($registrationId, ['status' => 'registered', 'updated_at' => date('Y-m-d H:i:s')]);
            } elseif (in_array($status, ['absent', 'excused'], true) && ! EventRegistrationStatus::hasAccess($regStatus)) {
                throw new \RuntimeException('Status presensi tidak hadir / izin hanya dapat dicatat untuk peserta yang sudah disetujui.');
            }
        }

        $now = date('Y-m-d H:i:s');
        $existing = $this->attendance->where('event_registration_id', $registrationId)->first();
        if ($existing) {
            $ok = (bool) $this->attendance->update($existing['id'], [
                'status'      => $status,
                'recorded_by' => $actorId,
                'recorded_at' => $now,
                'notes'       => $notes,
                'updated_at'  => $now,
            ]);
            if ($ok) {
                $this->audit->log($actorId, 'attendance.update', 'attendances', 'attendance', (int) $existing['id'], [
                    'registration_id' => $registrationId,
                    'status'          => $status,
                ]);
            }
            return $ok;
        }

        $ok = (bool) $this->attendance->insert([
            'event_registration_id' => $registrationId,
            'status'               => $status,
            'recorded_by'          => $actorId,
            'recorded_at'          => $now,
            'notes'                => $notes,
            'created_at'           => $now,
            'updated_at'           => $now,
        ], true);
        if ($ok) {
            $this->audit->log($actorId, 'attendance.record', 'attendances', 'attendance', (int) $this->attendance->getInsertID(), [
                'registration_id' => $registrationId,
                'status'          => $status,
            ]);
        }
        return $ok;
    }

    public function generateAttendanceCode(int $eventId, ?int $actorId = null): string
    {
        $event = $this->events->find($eventId);
        if (! $event) {
            throw new \RuntimeException('Event tidak ditemukan.');
        }

        // Format kode presensi: BGW-EVT-XXXXX (huruf kapital dan angka)
        $code     = $this->formatNewAttendanceCode();
        $codeHash = hash('sha256', $code);
        $now = date('Y-m-d H:i:s');

        $this->events->update($eventId, [
            'attendance_code'      => $code,
            'attendance_code_hash' => $codeHash,
            'updated_at'           => $now,
        ]);

        $this->audit->log($actorId, 'event.generate_attendance_code', 'events', 'event', $eventId, [
            'code' => $code,
        ]);

        return $code;
    }

    public function openAttendance(int $eventId, ?int $actorId = null): string
    {
        $event = $this->events->find($eventId);
        if (! $event) {
            throw new \RuntimeException('Event tidak ditemukan.');
        }

        $code = $event['attendance_code'] ?? null;
        $now = date('Y-m-d H:i:s');
        $payload = [
            'attendance_open_at'  => $now,
            'attendance_close_at' => null,
            'updated_at'          => $now,
        ];

        if (empty($code)) {
            $code = $this->formatNewAttendanceCode();
            $payload['attendance_code']      = $code;
            $payload['attendance_code_hash'] = hash('sha256', $code);
        }

        $this->events->update($eventId, $payload);

        $this->audit->log($actorId, 'event.open_attendance', 'events', 'event', $eventId, [
            'code'    => $code,
            'open_at' => $now,
        ]);

        return $code;
    }

    public function closeAttendance(int $eventId, ?int $actorId = null): bool
    {
        $event = $this->events->find($eventId);
        if (! $event) {
            throw new \RuntimeException('Event tidak ditemukan.');
        }

        $now = date('Y-m-d H:i:s');
        $ok = (bool) $this->events->update($eventId, [
            'attendance_close_at' => $now,
            'updated_at'          => $now,
        ]);

        if ($ok) {
            $this->audit->log($actorId, 'event.close_attendance', 'events', 'event', $eventId, [
                'close_at' => $now,
            ]);
        }

        return $ok;
    }

    public function validateAndCheckIn(string $rawCode, int $userId): array
    {
        // H-7: Rate-limiting anti brute-force presensi (5 attempts / 60 detik)
        $throttler = \Config\Services::throttler();
        $ip = service('request')->getIPAddress();
        $throttleKey = 'attendance_checkin_' . $userId . '_' . md5($ip);

        if (! $throttler->check($throttleKey, 5, 60)) {
            $this->audit->log(
                $userId,
                'attendance.rate_limited',
                'events',
                'event',
                null,
                ['ip' => $ip, 'user_id' => $userId],
                'Percobaan input kode presensi melebihi batas aman (rate limit).'
            );
            throw new \RuntimeException('Terlalu banyak percobaan kode presensi. Harap tunggu 1 menit sebelum mencoba kembali.');
        }

        $code = trim(strtoupper($rawCode));
        if ($code === '') {
            throw new \RuntimeException('Kode presensi tidak valid atau presensi belum dibuka.');
        }

        $db = db_connect();
        $codeHash = hash('sha256', $code);

        // 1. Kode cocok dengan event (utamakan attendance_code_hash SHA-256, fallback ke attendance_code dengan hash_equals)
        $event = $db->table('events')
            ->where('attendance_code_hash', $codeHash)
            ->where('deleted_at IS NULL')
            ->get()->getRowArray();

        if (! $event) {
            $candidates = $db->table('events')
                ->where('attendance_code', $code)
                ->where('deleted_at IS NULL')
                ->get()->getResultArray();

            foreach ($candidates as $cand) {
                if (! empty($cand['attendance_code']) && hash_equals($cand['attendance_code'], $code)) {
                    $event = $cand;
                    if (empty($event['attendance_code_hash'])) {
                        $db->table('events')->where('id', $event['id'])->update(['attendance_code_hash' => $codeHash]);
                    }
                    break;
                }
            }
        }

        $now = time();
        $openAt = ! empty($event['attendance_open_at']) ? strtotime((string) $event['attendance_open_at']) : null;
        $closeAt = ! empty($event['attendance_close_at']) ? strtotime((string) $event['attendance_close_at']) : null;

        // H-7: Samakan pesan error ketika kode salah, presensi belum dibuka, atau event dibatalkan/draft agar tidak menjadi oracle
        if (! $event || $openAt === null || $openAt > $now || in_array(($event['status'] ?? ''), ['cancelled', 'draft'], true)) {
            throw new \RuntimeException('Kode presensi tidak valid atau presensi belum dibuka.');
        }

        // Presensi sudah ditutup
        if ($closeAt !== null && $closeAt <= $now) {
            throw new \RuntimeException('Sesi presensi untuk kegiatan ini telah ditutup.');
        }

        // 3. Peserta sudah terdaftar dan telah disetujui (Approved / Confirmed)
        $reg = $db->table('event_registrations')
            ->where('event_id', (int) $event['id'])
            ->where('user_id', $userId)
            ->get()->getRowArray();

        if (! $reg || ($reg['status'] ?? '') === 'cancelled') {
            throw new \RuntimeException('Anda belum terdaftar pada event ini atau pendaftaran telah dibatalkan.');
        }

        if (in_array((string) ($reg['status'] ?? ''), EventRegistrationStatus::REJECTED_RAW, true)) {
            throw new \RuntimeException('Pendaftaran Anda pada event ini berstatus Tidak Hadir (No-Show) / ditolak panitia.');
        }

        if (! EventRegistrationStatus::hasAccess($reg['status'] ?? '')) {
            throw new \RuntimeException('Pendaftaran Anda masih berstatus Waitlist (Antrian) dan menunggu persetujuan Panitia/Operator.');
        }

        $registrationId = (int) $reg['id'];

        // 4. Peserta belum melakukan presensi sebelumnya
        $existingAttendance = $db->table('attendances')
            ->where('event_registration_id', $registrationId)
            ->get()->getRowArray();

        if ($existingAttendance && in_array(strtolower($existingAttendance['status']), ['present', 'hadir'], true)) {
            throw new \RuntimeException('Anda sudah melakukan presensi sebelumnya.');
        }

        $nowTime = date('Y-m-d H:i:s');
        $db->transStart();

        if ($existingAttendance) {
            $db->table('attendances')->where('id', $existingAttendance['id'])->update([
                'status'      => 'present',
                'recorded_by' => $userId,
                'recorded_at' => $nowTime,
                'notes'       => 'Presensi mandiri melalui kode sandi: ' . $code,
                'updated_at'  => $nowTime,
            ]);
            $attendanceId = (int) $existingAttendance['id'];
        } else {
            $db->table('attendances')->insert([
                'event_registration_id' => $registrationId,
                'status'                => 'present',
                'recorded_by'           => $userId,
                'recorded_at'           => $nowTime,
                'notes'                 => 'Presensi mandiri melalui kode sandi: ' . $code,
                'created_at'            => $nowTime,
                'updated_at'            => $nowTime,
            ]);
            $attendanceId = (int) $db->insertID();
        }

        $this->audit->log($userId, 'attendance.checkin_code', 'attendances', 'attendance', $attendanceId, [
            'event_id'        => (int) $event['id'],
            'registration_id' => $registrationId,
            'code'            => $code,
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            throw new \RuntimeException('Gagal menyimpan pencatatan presensi ke database.');
        }

        try {
            (new \App\Services\NotificationService($db))->send(
                $userId,
                'event_attendance_confirmed',
                'Presensi Event Terkonfirmasi',
                "Presensi kehadiran Anda pada kegiatan '{$event['title']}' berhasil dicatat dengan status Hadir.",
                [
                    'event_id'        => (int) $event['id'],
                    'registration_id' => $registrationId,
                    'attendance_id'   => $attendanceId,
                    'url'             => site_url('workspace/peserta/presensi-saya'),
                ]
            );
        } catch (\Throwable $e) {
            log_message('warning', 'Event attendance notification failed: ' . $e->getMessage());
        }

        return [
            'event'           => $event,
            'registration'    => $reg,
            'attendance_id'   => $attendanceId,
            'message'         => 'Presensi berhasil dicatat! Kehadiran Anda pada event "' . $event['title'] . '" telah terkonfirmasi.',
        ];
    }

    public function batchGenerateEventCertificates(int $eventId, ?int $actorId = null): array
    {
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }
        @ini_set('max_execution_time', '0');
        @ini_set('memory_limit', '512M');

        $db = db_connect();
        $event = $db->table('events')->where('id', $eventId)->where('deleted_at IS NULL')->get()->getRowArray();
        if (! $event) {
            throw new \RuntimeException('Event tidak ditemukan.');
        }
        if (MeetingService::isMeeting($event) || empty($event['certificate_enabled'])) {
            throw new \RuntimeException('Agenda Rapat Kedinasan atau kegiatan tanpa fasilitas sertifikat tidak dapat diterbitkan sertifikat.');
        }

        // Ambil peserta: event_registrations JOIN attendances DENGAN kondisi attendance.status = 'present'
        $participants = $db->table('event_registrations er')
            ->select('er.id AS registration_id, er.user_id, u.name AS user_name, u.email AS user_email, a.status AS attendance_status')
            ->join('attendances a', 'a.event_registration_id = er.id')
            ->join('users u', 'u.id = er.user_id')
            ->where('er.event_id', $eventId)
            ->whereIn('er.status', EventRegistrationStatus::ACCESS_RAW)
            ->where('a.status', 'present')
            ->orderBy('er.id', 'ASC')
            ->get()->getResultArray();

        $generated = [];
        $generator = new \App\Services\CertificateGenerator();

        foreach ($participants as $p) {
            if (function_exists('set_time_limit')) {
                @set_time_limit(120);
            }
            $regId  = (int) $p['registration_id'];
            $userId = (int) $p['user_id'];

            // Cek apakah sertifikat sudah ada
            $existing = $db->table('certificates')
                ->where('source_type', 'event_registration')
                ->where('source_id', $regId)
                ->get()->getRowArray();

            if ($existing) {
                continue;
            }

            try {
                $issued = $generator->generateDirect('event_registration', $regId, (int) ($actorId ?: 1));
                $generated[] = [
                    'certificate_id'     => $issued['certificate_id'],
                    'certificate_number' => $issued['certificate_number'],
                    'registration_id'    => $regId,
                    'user_id'            => $userId,
                    'user_name'          => $p['user_name'],
                ];
            } catch (\Throwable $e) {
                log_message('error', 'batchGenerateEventCertificates gagal untuk reg #{id}: {msg}', [
                    'id'  => $regId,
                    'msg' => $e->getMessage(),
                ]);
            }
        }

        return $generated;
    }

    /**
     * Stream-uploaded file to writable/uploads/<resource>/ + file_assets row.
     * Returns file_assets.id or null on failure.
     */
    public function storeFile(UploadedFile $file, string $resourceType, ?int $actorId = null): ?int
    {
        if (! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        $dir = WRITEPATH . 'uploads/' . trim($resourceType, '/');
        if (! is_dir($dir) && ! @mkdir($dir, 0755, true) && ! is_dir($dir)) {
            return null;
        }
        $storedName = $file->getRandomName();
        if (! $file->move($dir, $storedName)) {
            return null;
        }

        // Mirror to FCPATH uploads so both direct base_url() and /file/:id route function seamlessly
        $publicDir = FCPATH . 'uploads/' . trim($resourceType, '/');
        if (! is_dir($publicDir)) {
            @mkdir($publicDir, 0755, true);
        }
        @copy($dir . DIRECTORY_SEPARATOR . $storedName, $publicDir . DIRECTORY_SEPARATOR . $storedName);

        $now = date('Y-m-d H:i:s');
        $relativePath = 'uploads/' . trim($resourceType, '/') . '/' . $storedName;
        $ok = db_connect()->table('file_assets')->insert([
            'disk'             => 'local',
            'path'             => $relativePath,
            'original_name'    => $file->getClientName() ?: $storedName,
            'stored_name'      => $storedName,
            'extension'        => $file->getClientExtension() ?: 'bin',
            'mime_type'        => $file->getClientMimeType() ?: 'application/octet-stream',
            'size_bytes'       => (int) ($file->getSize() ?: 0),
            'visibility'       => 'public',
            'lifecycle_status' => 'available',
            'resource_type'    => $resourceType,
            'resource_id'      => null,
            'uploaded_by'      => $actorId,
            'available_at'     => $now,
            'created_at'       => $now,
            'updated_at'       => $now,
        ], true);
        if (! $ok) {
            @unlink($dir . DIRECTORY_SEPARATOR . $storedName);
            return null;
        }
        return (int) db_connect()->insertID();
    }

    private function parseDateTime(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $ts = strtotime($value);
        return $ts === false ? null : date('Y-m-d H:i:s', $ts);
    }

    public function listActiveCategoriesWithCount(): array
    {
        return $this->newsCategories->listAllWithCount();
    }

    public function listActiveEventsForDropdown(): array
    {
        return $this->events->where('deleted_at', null)->orderBy('start_at', 'DESC')->findAll();
    }

    /**
     * Sentralisasi State Machine Kuota Event & Promosi Otomatis Waitlist.
     * Berjalan di dalam transaksi atomik:
     *  - Mempromosikan antrian waitlist teratas (FIFO: ORDER BY id ASC LIMIT 1) menjadi 'registered' jika kuota tersedia.
     *  - Mengubah status event secara otomatis dari 'full' ke 'open_registration' jika pendaftar < kuota (dan sebaliknya ke 'full' jika kuota terpenuhi).
     *
     * @return array{promoted: bool, promoted_registration_id: int|null, event_status: string|null, current_registered: int, quota: int}
     */
    public function reconcileEventCapacityAndWaitlist(int $eventId, bool $preserveManualFull = false): array
    {
        if ($eventId <= 0) {
            return ['promoted' => false, 'promoted_registration_id' => null, 'event_status' => null, 'current_registered' => 0, 'quota' => 0];
        }

        $db = db_connect();
        $db->transStart();

        $event = $db->query('SELECT * FROM events WHERE id = ? AND deleted_at IS NULL FOR UPDATE', [$eventId])->getRowArray();
        if (! $event) {
            $db->transRollback();
            return ['promoted' => false, 'promoted_registration_id' => null, 'event_status' => null, 'current_registered' => 0, 'quota' => 0];
        }

        $quota = (int) ($event['quota'] ?? $event['capacity'] ?? 0);
        $currRegistered = (int) $db->table('event_registrations')
            ->where('event_id', $eventId)
            ->whereIn('status', EventRegistrationStatus::ACCESS_RAW)
            ->countAllResults();

        $eventStatusLower     = strtolower(trim((string) ($event['status'] ?? 'draft')));
        $isPostRegOpenOnFin   = ($eventStatusLower === 'finished' && ! empty($event['registration_close_at']) && strtotime((string) $event['registration_close_at']) >= time());
        if (in_array($eventStatusLower, ['cancelled', 'draft', 'archived'], true) || ($eventStatusLower === 'finished' && ! $isPostRegOpenOnFin)) {
            $db->transComplete();
            return [
                'promoted'                 => false,
                'promoted_count'           => 0,
                'promoted_registration_id' => null,
                'event_status'             => $event['status'],
                'current_registered'       => $currRegistered,
                'quota'                    => $quota,
            ];
        }

        $promotedRegId    = null;
        $promotedRegIds   = [];
        $promotedUserIds  = [];
        $now              = date('Y-m-d H:i:s');

        // Promosikan antrean waitlist FIFO hingga seluruh slot tersedia terpenuhi
        $slotsAvailable = $quota <= 0 ? 500 : max(0, $quota - $currRegistered);
        if ($slotsAvailable > 0) {
            $waitlistedRows = $db->table('event_registrations')
                ->where('event_id', $eventId)
                ->whereIn('status', EventRegistrationStatus::PENDING_RAW)
                ->orderBy('COALESCE(registered_at, created_at) ASC, id ASC', '', false)
                ->limit($slotsAvailable)
                ->get()->getResultArray();

            foreach ($waitlistedRows as $waitlisted) {
                $rid = (int) $waitlisted['id'];
                if ($promotedRegId === null) {
                    $promotedRegId = $rid;
                }
                $promotedRegIds[]  = $rid;
                $promotedUserIds[] = (int) $waitlisted['user_id'];
                $db->table('event_registrations')->where('id', $rid)->update([
                    'status'        => 'registered',
                    'promoted_at'   => $now,
                    'status_reason' => 'promoted_from_waitlist',
                    'updated_at'    => $now,
                ]);
                $currRegistered++;
            }
        }

        // Sinkronisasi status event (open_registration vs full) jika saat ini berstatus open_registration atau full
        $newEventStatus = $event['status'] ?? 'open_registration';
        if (in_array($newEventStatus, ['open_registration', 'full'], true)) {
            if ($quota > 0 && $currRegistered >= $quota) {
                $newEventStatus = 'full';
            } elseif (! $preserveManualFull && ($quota <= 0 || $currRegistered < $quota)) {
                $newEventStatus = 'open_registration';
            }

            if ($newEventStatus !== $event['status']) {
                $db->table('events')->where('id', $eventId)->update([
                    'status'     => $newEventStatus,
                    'updated_at' => $now,
                ]);
            }
        }

        $db->transComplete();

        if ($db->transStatus() !== false && $promotedUserIds !== []) {
            $notif       = new \App\Services\NotificationService($db);
            $evTargetRef = ! empty($event['slug']) ? (string) $event['slug'] : (string) $eventId;
            foreach ($promotedUserIds as $pUid) {
                try {
                    $notif->send(
                        $pUid,
                        'event_registration_approved',
                        'Pendaftaran Event Disetujui (Promosi Waitlist)',
                        'Selamat! Anda telah dipromosikan dari daftar tunggu (Waitlist) dan resmi terdaftar pada event "' . ($event['title'] ?? '') . '".',
                        ['event_id' => $eventId, 'url' => site_url('workspace/peserta/event-saya/' . $evTargetRef)]
                    );
                } catch (\Throwable $e) {
                    log_message('warning', 'Notification failed for waitlist promotion: ' . $e->getMessage());
                }
            }
        }

        return [
            'promoted'                 => $promotedRegId !== null,
            'promoted_count'           => count($promotedRegIds),
            'promoted_registration_id' => $promotedRegId,
            'event_status'             => $newEventStatus,
            'current_registered'       => $currRegistered,
            'quota'                    => $quota,
        ];
    }

}
