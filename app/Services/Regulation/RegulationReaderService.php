<?php

namespace App\Services\Regulation;

use App\Models\Knowledge\BookmarkModel;
use App\Services\Identity\AuthorizationService;

/**
 * Service untuk DIREL PBJ Interactive Book Reader:
 * - Mengelola anotasi/penanda resmi (public/locked dari Admin & admin_regulasi)
 *   dan catatan/bookmark halaman privat per pengguna.
 * - Mengelola progres membaca terakhir, tema baca, dan counter view regulasi.
 */
class RegulationReaderService
{
    public const ANNOTATION_TYPES = [
        'note'      => 'Catatan Telaah',
        'bab'       => 'Penanda Bab / Pasal',
        'bookmark'  => 'Bookmark Halaman',
        'hyperlink' => 'Hyperlink Rujukan',
        'info'      => 'Info Resmi Regulasi',
    ];

    public const COLOR_TAGS = [
        'navy'    => 'Biru Resmi',
        'emerald' => 'Hijau Berlaku',
        'amber'   => 'Kuning Penting',
        'rose'    => 'Merah Kritis',
        'indigo'  => 'Ungu Kajian',
    ];

    public const THEMES     = ['paper', 'sepia', 'dark'];
    public const VIEW_MODES = ['scroll', 'single', 'spread'];

    public static function canManagePublicNotes(?array $userRoles = null): bool
    {
        $auth = new AuthorizationService();
        $norm = $auth->normalizeRoles($userRoles);

        return $auth->isFullAdmin($norm) || $auth->canAccessWorkspaceModule('regulations', $norm);
    }

    public static function isSafeReaderLinkUrl(?string $url): bool
    {
        $u = trim((string) $url);
        if ($u === '') {
            return true;
        }
        if (str_starts_with($u, '/') && ! str_starts_with($u, '//')) {
            return ! preg_match('/[\x00-\x1F\x7F]/', $u);
        }

        return RegulationService::isSafeExternalUrl($u);
    }

    /**
     * Verifikasi sesi aktif langsung ke database (`account_status = 'active'`) dan muat role terkini
     * agar akun yang dibekukan atau dicabut haknya tidak dapat memakai sesi lama di endpoint publik.
     *
     * @return array{user_id:int,roles:array<int,string>,is_manager:bool}
     */
    public static function resolveActiveSessionUser(): array
    {
        $userId = (int) (session()->get('user_id') ?: 0);
        if ($userId < 1 || ! session()->get('isLoggedIn')) {
            return ['user_id' => 0, 'roles' => [], 'is_manager' => false];
        }

        $db   = db_connect();
        $user = $db->table('users')
            ->select('account_status')
            ->where('id', $userId)
            ->where('deleted_at', null)
            ->get()->getRowArray();

        if (! $user || ($user['account_status'] ?? 'active') !== 'active') {
            return ['user_id' => 0, 'roles' => [], 'is_manager' => false];
        }

        $roleRows = $db->table('user_roles ur')
            ->select('r.name')
            ->join('roles r', 'r.id = ur.role_id', 'inner')
            ->where('ur.user_id', $userId)
            ->get()->getResultArray();
        $roles = array_values(array_filter(array_unique(array_column($roleRows, 'name'))));
        if (empty($roles)) {
            $roles = (array) (session()->get('roles') ?: []);
        }

        return [
            'user_id'    => $userId,
            'roles'      => $roles,
            'is_manager' => self::canManagePublicNotes($roles),
        ];
    }

    /**
     * Ambil state lengkap reader untuk user login pada regulasi tertentu:
     * - Anotasi publik bawaan admin/admin_regulasi (is_locked = 1, read-only bagi user biasa)
     * - Anotasi/bookmark privat milik user tersebut
     * - Progres & preferensi baca terakhir
     */
    public function getState(int $regulationId, int $userId, bool $isManager): array
    {
        $db   = db_connect();
        $rows = $db->table('regulation_reader_annotations rra')
            ->select('rra.*, COALESCE(NULLIF(u.name, \'\'), u.username, \'Admin DIREL PBJ\') AS author_name', false)
            ->join('users u', 'u.id = rra.user_id', 'left')
            ->where('rra.regulation_id', $regulationId)
            ->groupStart()
                ->where('rra.scope', 'public')
                ->orGroupStart()
                    ->where('rra.scope', 'private')
                    ->where('rra.user_id', $userId)
                ->groupEnd()
            ->groupEnd()
            ->orderBy("CASE WHEN rra.scope = 'public' THEN 0 ELSE 1 END", 'ASC', false)
            ->orderBy('rra.sort_order', 'ASC')
            ->orderBy('rra.page_number', 'ASC')
            ->orderBy('rra.id', 'ASC')
            ->get()->getResultArray();

        $publicItems  = [];
        $privateItems = [];
        foreach ($rows as $row) {
            $isPublic = ($row['scope'] ?? 'private') === 'public';
            $isLocked = $isPublic || ! empty($row['is_locked']);
            $canMutate = $isPublic ? $isManager : ((int) ($row['user_id'] ?? 0) === $userId);

            $formatted = [
                'id'          => (int) $row['id'],
                'regulation_id' => (int) $row['regulation_id'],
                'user_id'     => ! empty($row['user_id']) ? (int) $row['user_id'] : null,
                'author_name' => (string) ($row['author_name'] ?? 'Admin DIREL PBJ'),
                'scope'       => $isPublic ? 'public' : 'private',
                'item_type'   => (string) ($row['item_type'] ?? 'note'),
                'source_mode' => (string) ($row['source_mode'] ?? 'main'),
                'page_number' => max(1, (int) ($row['page_number'] ?? 1)),
                'title'       => (string) ($row['title'] ?? ''),
                'note'        => (string) ($row['note'] ?? ''),
                'link_url'    => (string) ($row['link_url'] ?? ''),
                'link_label'  => (string) ($row['link_label'] ?? ''),
                'color_tag'   => (string) ($row['color_tag'] ?? 'navy'),
                'sort_order'  => (int) ($row['sort_order'] ?? 0),
                'is_locked'   => $isLocked,
                'can_edit'    => $canMutate,
                'can_delete'  => $canMutate,
                'created_at'  => (string) ($row['created_at'] ?? ''),
                'updated_at'  => (string) ($row['updated_at'] ?? ''),
            ];

            if ($isPublic) {
                $publicItems[] = $formatted;
            } else {
                $privateItems[] = $formatted;
            }
        }

        $prog = $db->table('regulation_reader_progress')
            ->where('regulation_id', $regulationId)
            ->where('user_id', $userId)
            ->get()->getRowArray();
        $prog = is_array($prog) ? $prog : [];

        $isBookmarked = false;
        try {
            $isBookmarked = (new BookmarkModel())->exists($userId, 'regulation', $regulationId);
        } catch (\Throwable) {
        }

        return [
            'can_manage_public' => $isManager,
            'is_bookmarked'     => $isBookmarked,
            'public_items'      => $publicItems,
            'private_items'     => $privateItems,
            'progress'          => [
                'last_page'   => max(1, (int) ($prog['last_page'] ?? 1)),
                'total_pages' => max(0, (int) ($prog['total_pages'] ?? 0)),
                'last_source' => in_array($ls = (string) ($prog['last_source'] ?? 'main'), ['main', 'consolidated'], true) ? $ls : 'main',
                'theme'       => in_array($th = (string) ($prog['theme'] ?? 'paper'), self::THEMES, true) ? $th : 'paper',
                'view_mode'   => in_array($vm = (string) ($prog['view_mode'] ?? 'single'), self::VIEW_MODES, true) ? $vm : 'single',
            ],
        ];
    }

    /**
     * Simpan atau perbarui anotasi interaktif.
     * Hanya admin / admin_regulasi yang dapat membuat/mengubah scope = 'public' (bawaan regulasi).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function saveAnnotation(int $regulationId, int $userId, bool $isManager, array $input): array
    {
        $db         = db_connect();
        $id         = max(0, (int) ($input['id'] ?? 0));
        $pageNumber = max(1, min(99999, (int) ($input['page_number'] ?? 1)));
        $srcRaw     = trim((string) ($input['source_mode'] ?? ''));
        $itemType = array_key_exists((string) ($input['item_type'] ?? ''), self::ANNOTATION_TYPES)
            ? (string) $input['item_type']
            : 'note';
        $colorTag = array_key_exists((string) ($input['color_tag'] ?? ''), self::COLOR_TAGS)
            ? (string) $input['color_tag']
            : 'navy';

        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            $title = 'Penanda Halaman ' . $pageNumber;
        }
        $title = mb_substr($title, 0, 180);

        $note = trim((string) ($input['note'] ?? ''));
        if ($note !== '') {
            $note = mb_substr($note, 0, 4000);
        }

        $linkUrl = trim((string) ($input['link_url'] ?? ''));
        if ($linkUrl !== '' && ! self::isSafeReaderLinkUrl($linkUrl)) {
            throw new \InvalidArgumentException('Tautan hyperlink harus diawali http://, https://, atau path internal yang sah.');
        }
        $linkUrl   = $linkUrl !== '' ? mb_substr($linkUrl, 0, 1000) : null;
        $linkLabel = trim((string) ($input['link_label'] ?? ''));
        $linkLabel = ($linkUrl !== null && $linkLabel !== '') ? mb_substr($linkLabel, 0, 120) : null;
        $sortOrder = max(0, (int) ($input['sort_order'] ?? 0));
        $now       = date('Y-m-d H:i:s');

        $existing = null;
        if ($id > 0) {
            $existing = $db->table('regulation_reader_annotations')
                ->where('id', $id)
                ->where('regulation_id', $regulationId)
                ->get()->getRowArray();

            if (! $existing) {
                throw new \RuntimeException('Anotasi yang ingin diubah tidak ditemukan.');
            }
            $existingPublic = ($existing['scope'] ?? 'private') === 'public' || ! empty($existing['is_locked']);
            if ($existingPublic && ! $isManager) {
                throw new \RuntimeException('Info & penanda bawaan resmi regulasi tidak dapat diubah atau dihapus pengguna.');
            }
            if (! $existingPublic && (int) ($existing['user_id'] ?? 0) !== $userId) {
                throw new \RuntimeException('Anda tidak memiliki izin mengubah catatan pribadi ini.');
            }
        }

        $hasExplicitScope = array_key_exists('scope', $input) && trim((string) $input['scope']) !== '';
        $defaultScope     = $existing ? (string) ($existing['scope'] ?? 'private') : ($isManager ? 'public' : 'private');
        $reqScope         = $hasExplicitScope ? trim((string) $input['scope']) : $defaultScope;
        $scope            = ($isManager && $reqScope === 'public') ? 'public' : 'private';
        $isLocked         = $scope === 'public' ? 1 : 0;
        $defaultSource    = $existing ? (string) ($existing['source_mode'] ?? 'main') : 'main';
        $sourceMode       = in_array($srcRaw !== '' ? $srcRaw : $defaultSource, ['main', 'consolidated'], true)
            ? ($srcRaw !== '' ? $srcRaw : $defaultSource)
            : 'main';

        if ($existing) {
            $db->table('regulation_reader_annotations')->where('id', $id)->update([
                'scope'       => $scope,
                'item_type'   => $itemType,
                'source_mode' => $sourceMode,
                'page_number' => $pageNumber,
                'title'       => $title,
                'note'        => $note !== '' ? $note : null,
                'link_url'    => $linkUrl,
                'link_label'  => $linkLabel,
                'color_tag'   => $colorTag,
                'sort_order'  => $sortOrder,
                'is_locked'   => $isLocked,
                'updated_at'  => $now,
            ]);
            $savedId = $id;
        } else {
            $db->table('regulation_reader_annotations')->insert([
                'regulation_id' => $regulationId,
                'user_id'       => $userId,
                'scope'         => $scope,
                'item_type'     => $itemType,
                'source_mode'   => $sourceMode,
                'page_number'   => $pageNumber,
                'title'         => $title,
                'note'          => $note !== '' ? $note : null,
                'link_url'      => $linkUrl,
                'link_label'    => $linkLabel,
                'color_tag'     => $colorTag,
                'sort_order'    => $sortOrder,
                'is_locked'     => $isLocked,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
            $savedId = (int) $db->insertID();
        }

        if (! empty($input['sync_bookmark'])) {
            try {
                $bm = new BookmarkModel();
                if (! $bm->exists($userId, 'regulation', $regulationId)) {
                    $bm->toggle($userId, 'regulation', $regulationId);
                }
            } catch (\Throwable) {
            }
        }

        return [
            'saved_id' => $savedId,
            'state'    => $this->getState($regulationId, $userId, $isManager),
        ];
    }

    public function deleteAnnotation(int $regulationId, int $annId, int $userId, bool $isManager): array
    {
        $db       = db_connect();
        $existing = $db->table('regulation_reader_annotations')
            ->where('id', $annId)
            ->where('regulation_id', $regulationId)
            ->get()->getRowArray();

        if (! $existing) {
            throw new \RuntimeException('Anotasi tidak ditemukan.');
        }

        $existingPublic = ($existing['scope'] ?? 'private') === 'public' || ! empty($existing['is_locked']);
        if ($existingPublic && ! $isManager) {
            throw new \RuntimeException('Info & penanda bawaan resmi regulasi tidak dapat dihapus.');
        }
        if (! $existingPublic && (int) ($existing['user_id'] ?? 0) !== $userId) {
            throw new \RuntimeException('Anda tidak memiliki izin menghapus catatan ini.');
        }

        $db->table('regulation_reader_annotations')->where('id', $annId)->delete();

        return [
            'deleted_id' => $annId,
            'state'      => $this->getState($regulationId, $userId, $isManager),
        ];
    }

    /**
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function saveProgress(int $regulationId, int $userId, array $input): array
    {
        $db         = db_connect();
        $lastPage   = max(1, min(99999, (int) ($input['last_page'] ?? 1)));
        $totalPages = max(0, min(99999, (int) ($input['total_pages'] ?? 0)));
        $lastSource = in_array((string) ($input['last_source'] ?? 'main'), ['main', 'consolidated'], true) ? (string) $input['last_source'] : 'main';
        $theme      = in_array((string) ($input['theme'] ?? 'paper'), self::THEMES, true) ? (string) $input['theme'] : 'paper';
        $viewMode   = in_array((string) ($input['view_mode'] ?? 'single'), self::VIEW_MODES, true) ? (string) $input['view_mode'] : 'single';
        $now        = date('Y-m-d H:i:s');

        $existing = $db->table('regulation_reader_progress')
            ->where('regulation_id', $regulationId)
            ->where('user_id', $userId)
            ->get()->getRowArray();

        $persistedTotalPages = $totalPages > 0 ? $totalPages : (int) ($existing['total_pages'] ?? 0);

        if ($existing) {
            $db->table('regulation_reader_progress')->where('id', (int) $existing['id'])->update([
                'last_page'   => $lastPage,
                'total_pages' => $persistedTotalPages,
                'last_source' => $lastSource,
                'theme'       => $theme,
                'view_mode'   => $viewMode,
                'updated_at'  => $now,
            ]);
        } else {
            try {
                $db->table('regulation_reader_progress')->insert([
                    'regulation_id' => $regulationId,
                    'user_id'       => $userId,
                    'last_page'     => $lastPage,
                    'total_pages'   => $persistedTotalPages,
                    'last_source'   => $lastSource,
                    'theme'         => $theme,
                    'view_mode'     => $viewMode,
                    'updated_at'    => $now,
                ]);
            } catch (\Throwable) {
                // Handle concurrent first-save race on unique key uk_reg_reader_prog
                $db->table('regulation_reader_progress')
                    ->where('regulation_id', $regulationId)
                    ->where('user_id', $userId)
                    ->update([
                        'last_page'   => $lastPage,
                        'total_pages' => $persistedTotalPages,
                        'last_source' => $lastSource,
                        'theme'       => $theme,
                        'view_mode'   => $viewMode,
                        'updated_at'  => $now,
                    ]);
            }
        }

        return [
            'last_page'   => $lastPage,
            'total_pages' => $persistedTotalPages,
            'last_source' => $lastSource,
            'theme'       => $theme,
            'view_mode'   => $viewMode,
        ];
    }

    /**
     * Tambah counter view regulasi secara atomik dengan perlindungan bot crawler
     * serta throttle sesi (maks 1 hit / 30 menit per regulasi per sesi).
     */
    public function incrementViewCount(int $regulationId, int $currentViews = 0, string $userAgent = ''): int
    {
        if ($regulationId < 1) {
            return $currentViews;
        }
        $uaTrim = trim($userAgent);
        $isBot  = $uaTrim === '' || (bool) preg_match('/Googlebot|bingbot|Slurp|DuckDuckBot|Baiduspider|YandexBot|SemrushBot|AhrefsBot|crawler|spider|\bbot\b/i', $uaTrim);
        if ($isBot) {
            return $currentViews;
        }

        $sessKey = 'reg_viewed_ts_' . $regulationId;
        $lastTs  = (int) (session()->get($sessKey) ?: 0);
        $nowTs   = time();
        if ($lastTs > 0 && ($nowTs - $lastTs) < 1800) {
            return $currentViews;
        }

        try {
            db_connect()->query('UPDATE regulations SET view_count = COALESCE(view_count, 0) + 1 WHERE id = ?', [$regulationId]);
            session()->set($sessKey, $nowTs);
            return $currentViews + 1;
        } catch (\Throwable $e) {
            log_message('warning', '[RegulationReader] incrementViewCount failed: ' . $e->getMessage());
            return $currentViews;
        }
    }

    /**
     * Ringkasan panduan resmi & metrik penggunaan Mode Buku Interaktif untuk Admin Studio.
     */
    public function adminOverview(int $regulationId, bool $includeItems = true): array
    {
        if ($regulationId < 1) {
            return ['public_items' => [], 'public_count' => 0, 'private_count' => 0, 'progress_count' => 0];
        }

        $db          = db_connect();
        $publicItems = [];
        if ($includeItems) {
            $rows = $db->table('regulation_reader_annotations rra')
                ->select('rra.*, COALESCE(NULLIF(u.name, \'\'), u.username, \'Admin DIREL PBJ\') AS author_name', false)
                ->join('users u', 'u.id = rra.user_id', 'left')
                ->where('rra.regulation_id', $regulationId)
                ->where('rra.scope', 'public')
                ->orderBy('rra.sort_order', 'ASC')
                ->orderBy('rra.page_number', 'ASC')
                ->orderBy('rra.id', 'ASC')
                ->get()->getResultArray();

            foreach ($rows as $row) {
                $publicItems[] = [
                    'id'            => (int) $row['id'],
                    'regulation_id' => (int) $row['regulation_id'],
                    'user_id'       => ! empty($row['user_id']) ? (int) $row['user_id'] : null,
                    'author_name'   => (string) ($row['author_name'] ?? 'Admin DIREL PBJ'),
                    'scope'         => 'public',
                    'item_type'     => (string) ($row['item_type'] ?? 'note'),
                    'source_mode'   => (string) ($row['source_mode'] ?? 'main'),
                    'page_number'   => max(1, (int) ($row['page_number'] ?? 1)),
                    'title'         => (string) ($row['title'] ?? ''),
                    'note'          => (string) ($row['note'] ?? ''),
                    'link_url'      => (string) ($row['link_url'] ?? ''),
                    'link_label'    => (string) ($row['link_label'] ?? ''),
                    'color_tag'     => (string) ($row['color_tag'] ?? 'navy'),
                    'sort_order'    => (int) ($row['sort_order'] ?? 0),
                    'is_locked'     => true,
                    'created_at'    => (string) ($row['created_at'] ?? ''),
                    'updated_at'    => (string) ($row['updated_at'] ?? ''),
                ];
            }
            $publicCount = count($publicItems);
        } else {
            $publicCount = (int) $db->table('regulation_reader_annotations')
                ->where('regulation_id', $regulationId)
                ->where('scope', 'public')
                ->countAllResults();
        }

        $privateCount = (int) $db->table('regulation_reader_annotations')
            ->where('regulation_id', $regulationId)
            ->where('scope', 'private')
            ->countAllResults();

        $progressCount = (int) $db->table('regulation_reader_progress')
            ->where('regulation_id', $regulationId)
            ->countAllResults();

        return [
            'public_items'   => $publicItems,
            'public_count'   => $publicCount,
            'private_count'  => $privateCount,
            'progress_count' => $progressCount,
        ];
    }

    /**
     * Daftar katalog regulasi ber-PDF yang dapat dibuka di tab Ruang Baca Interaktif (multi-tab).
     *
     * @param list<string> $visibilities
     * @return list<array<string,mixed>>
     */
    public function catalogForInteractivePicker(
        int $userId,
        string $keyword = '',
        array $visibilities = ['public'],
        string $context = 'landing',
        bool $includeDraft = false,
        int $limit = 80
    ): array {
        $db      = db_connect();
        $context = in_array($context, ['workspace', 'admin'], true) ? $context : 'landing';
        $safeUid = max(0, $userId);
        $limit   = max(1, min(150, $limit));

        $builder = $db->table('regulations r')
            ->select(
                'r.id, r.slug, r.document_number, r.document_code, r.title, r.document_year, r.legal_status, r.visibility, r.workflow_status,
                 r.is_featured, r.consolidated_file_id,
                 rc.name AS category_name,
                 v.file_id AS main_file_id,
                 fa.extension AS main_ext, fa.mime_type AS main_mime,
                 fa_cons.extension AS cons_ext, fa_cons.mime_type AS cons_mime,
                 rp.last_page, rp.last_source, rp.updated_at AS last_read_at',
                false
            )
            ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
            ->join('regulation_versions v', 'v.id = r.current_version_id', 'left')
            ->join('file_assets fa', "fa.id = v.file_id AND fa.deleted_at IS NULL AND fa.lifecycle_status = 'available'", 'left', false)
            ->join('file_assets fa_cons', "fa_cons.id = r.consolidated_file_id AND fa_cons.deleted_at IS NULL AND fa_cons.lifecycle_status = 'available'", 'left', false)
            ->join('regulation_reader_progress rp', "rp.regulation_id = r.id AND rp.user_id = {$safeUid}", 'left', false)
            ->where('r.deleted_at', null);

        if (! $includeDraft) {
            $builder->where('r.workflow_status', 'published');
            $builder->whereIn('r.visibility', $visibilities ?: ['public']);
        }

        // Hanya regulasi yang memiliki setidaknya 1 PDF aktif (naskah utama atau konsolidasi)
        $builder->groupStart()
            ->groupStart()
                ->where('v.file_id IS NOT NULL', null, false)
                ->groupStart()
                    ->where('LOWER(fa.extension)', 'pdf')
                    ->orLike('LOWER(fa.mime_type)', 'pdf')
                ->groupEnd()
            ->groupEnd()
            ->orGroupStart()
                ->where('r.consolidated_file_id IS NOT NULL', null, false)
                ->groupStart()
                    ->where('LOWER(fa_cons.extension)', 'pdf')
                    ->orLike('LOWER(fa_cons.mime_type)', 'pdf')
                ->groupEnd()
            ->groupEnd()
        ->groupEnd();

        $kw = trim($keyword);
        if ($kw !== '') {
            $builder->groupStart()
                ->like('r.document_number', $kw)
                ->orLike('r.title', $kw)
                ->orLike('r.document_code', $kw)
                ->orLike('r.keywords', $kw)
                ->orLike('rc.name', $kw);
            if (ctype_digit($kw)) {
                $builder->orWhere('r.document_year', (int) $kw);
            }
            $builder->groupEnd();
        }

        $rows = $builder
            ->orderBy('CASE WHEN rp.updated_at IS NOT NULL THEN 0 ELSE 1 END', 'ASC', false)
            ->orderBy('rp.updated_at', 'DESC')
            ->orderBy('r.is_featured', 'DESC')
            ->orderBy('r.document_year', 'DESC')
            ->orderBy('r.id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();

        $statusMap = [
            'active'      => 'Berlaku',
            'berlaku'     => 'Berlaku',
            'amended'     => 'Diubah',
            'diubah'      => 'Diubah',
            'revoked'     => 'Dicabut',
            'dicabut'     => 'Dicabut',
            'expired'     => 'Kedaluwarsa',
            'kedaluwarsa' => 'Kedaluwarsa',
        ];

        $catalogUrl = $context === 'admin'
            ? site_url('workspace/admin/regulasi/reader/catalog')
            : ($context === 'workspace' ? site_url('workspace/regulasi/reader/catalog') : site_url('regulasi/reader/catalog'));
        $bookmarkToggleUrl = route_to('public.bookmark.toggle');
        $loginGateBase     = route_to('dashboard.auth.login');

        $out = [];
        foreach ($rows as $row) {
            $rid        = (int) ($row['id'] ?? 0);
            $slug       = (string) ($row['slug'] ?: $rid);
            $mainFileId = (int) ($row['main_file_id'] ?? 0);
            $consFileId = (int) ($row['consolidated_file_id'] ?? 0);
            $hasMainPdf = $mainFileId > 0 && (strtolower((string) ($row['main_ext'] ?? '')) === 'pdf' || str_contains(strtolower((string) ($row['main_mime'] ?? '')), 'pdf'));
            $hasConsPdf = $consFileId > 0 && (strtolower((string) ($row['cons_ext'] ?? '')) === 'pdf' || str_contains(strtolower((string) ($row['cons_mime'] ?? '')), 'pdf'));
            if (! $hasMainPdf && ! $hasConsPdf) {
                continue;
            }

            $pdfSources = [];
            $dlUrls     = [];
            if ($context === 'admin') {
                if ($hasMainPdf) {
                    $pdfSources['main'] = site_url('file/' . $mainFileId);
                    $dlUrls['main']     = site_url('file/' . $mainFileId . '?download=1');
                }
                if ($hasConsPdf) {
                    $pdfSources['consolidated'] = site_url('file/' . $consFileId);
                    $dlUrls['consolidated']     = site_url('file/' . $consFileId . '?download=1');
                }
                $endpoints = [
                    'state'            => site_url('workspace/admin/regulasi/' . $rid . '/reader/state'),
                    'save_note'        => site_url('workspace/admin/regulasi/' . $rid . '/reader/notes'),
                    'delete_note_base' => site_url('workspace/admin/regulasi/' . $rid . '/reader/notes/__ID__/hapus'),
                    'progress'         => site_url('workspace/admin/regulasi/' . $rid . '/reader/progress'),
                    'bookmark_toggle'  => $bookmarkToggleUrl,
                    'login_gate'       => $loginGateBase,
                    'catalog'          => $catalogUrl,
                ];
            } elseif ($context === 'workspace') {
                $wsPreview = site_url('workspace/regulasi/' . $rid . '/preview');
                $wsDl      = site_url('workspace/regulasi/' . $rid . '/unduh');
                if ($hasMainPdf) {
                    $pdfSources['main'] = $wsPreview;
                    $dlUrls['main']     = $wsDl;
                }
                if ($hasConsPdf) {
                    $pdfSources['consolidated'] = $wsPreview . '?file=consolidated';
                    $dlUrls['consolidated']     = $wsDl . '?file=consolidated';
                }
                $endpoints = [
                    'state'            => site_url('workspace/regulasi/' . $rid . '/reader/state'),
                    'save_note'        => site_url('workspace/regulasi/' . $rid . '/reader/notes'),
                    'delete_note_base' => site_url('workspace/regulasi/' . $rid . '/reader/notes/__ID__/hapus'),
                    'progress'         => site_url('workspace/regulasi/' . $rid . '/reader/progress'),
                    'bookmark_toggle'  => $bookmarkToggleUrl,
                    'login_gate'       => $loginGateBase,
                    'catalog'          => $catalogUrl,
                ];
            } else {
                if ($hasMainPdf) {
                    $pdfSources['main'] = site_url('regulasi/' . $slug . '/preview');
                    $dlUrls['main']     = site_url('regulasi/' . $slug . '/unduh');
                }
                if ($hasConsPdf) {
                    $pdfSources['consolidated'] = site_url('regulasi/' . $slug . '/preview?file=consolidated');
                    $dlUrls['consolidated']     = site_url('regulasi/' . $slug . '/unduh?file=consolidated');
                }
                $endpoints = [
                    'state'            => site_url('regulasi/' . $slug . '/reader/state'),
                    'save_note'        => site_url('regulasi/' . $slug . '/reader/notes'),
                    'delete_note_base' => site_url('regulasi/' . $slug . '/reader/notes/__ID__/hapus'),
                    'progress'         => site_url('regulasi/' . $slug . '/reader/progress'),
                    'bookmark_toggle'  => $bookmarkToggleUrl,
                    'login_gate'       => site_url('regulasi/' . $slug . '/mode-interaktif'),
                    'catalog'          => $catalogUrl,
                ];
            }

            $lsKey = strtolower((string) ($row['legal_status'] ?? 'active'));
            $out[] = [
                'regulation_id'  => $rid,
                'slug'           => $slug,
                'doc_number'     => (string) ($row['document_number'] ?: ('Regulasi #' . $rid)),
                'title'          => (string) ($row['title'] ?? '-'),
                'category'       => (string) ($row['category_name'] ?: 'DIREL PBJ'),
                'year'           => (int) ($row['document_year'] ?? 0),
                'status_label'   => $statusMap[$lsKey] ?? 'Berlaku',
                'last_page'      => (int) ($row['last_page'] ?? 0),
                'last_source'    => (string) ($row['last_source'] ?? ''),
                'default_source' => $hasMainPdf ? 'main' : 'consolidated',
                'pdf_sources'    => $pdfSources,
                'download_urls'  => $dlUrls,
                'endpoints'      => $endpoints,
            ];
        }

        return $out;
    }
}
