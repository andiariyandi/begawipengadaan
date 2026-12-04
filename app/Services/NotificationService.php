<?php

namespace App\Services;

use App\Models\NotificationModel;
use CodeIgniter\Database\BaseConnection;

class NotificationService
{
    protected BaseConnection $db;
    protected NotificationModel $model;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db    = $db ?? db_connect();
        $this->model = new NotificationModel();
    }

    /**
     * Periksa apakah kanal notifikasi In-App aktif di Pengaturan Sistem.
     */
    public function isInAppEnabled(): bool
    {
        if (function_exists('setting')) {
            return (string) setting('notification.in_app_enabled', '1') !== '0';
        }
        return true;
    }

    /**
     * Kirim notifikasi internal berbasis database.
     */
    public function send(int $userId, string $type, string $title, ?string $body = null, ?array $data = null, string $channel = 'database'): int
    {
        if ($channel !== 'email' && ! $this->isInAppEnabled()) {
            return 0;
        }
        if ($userId <= 0) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->table('notifications')->insert([
            'user_id'    => $userId,
            'channel'    => $channel,
            'type'       => $type,
            'title'      => $title,
            'body'       => $body,
            'data'       => $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null,
            'read_at'    => null,
            'sent_at'    => $now,
            'created_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * Kirim notifikasi berbagi pakai (shared pool) tanpa duplikasi baris database.
     * Satu baris digunakan bersama oleh seluruh anggota grup wewenang (Super Admin, Admin, Operator, Trainer, dll).
     * Status baca dicatat per petugas di JSON data.read_by_user_ids tanpa menghilangkan tanda belum dibaca rekan pool lain,
     * sedangkan penandaan selesai global (read_at) terjadi saat kasus/permohonan ditindaklanjuti.
     *
     * @param string $channel Contoh: 'shared:admin_operator', 'shared:class:12', 'shared:helpdesk', 'shared:event:3'
     * @param string $type
     * @param string $title
     * @param string|null $body
     * @param array|null $data
     * @param int|null $referenceUserId ID user referensi (pemohon / pendaftar / target). Jika null/tidak valid, fallback ke Admin aktif.
     * @return int ID notifikasi yang tersimpan
     */
    public function sendShared(
        string $channel,
        string $type,
        string $title,
        ?string $body = null,
        ?array $data = null,
        ?int $referenceUserId = null
    ): int {
        if (! $this->isInAppEnabled()) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');
        $userId = ($referenceUserId !== null && $referenceUserId > 0) ? $referenceUserId : 0;

        // Pastikan user_id eksis pada tabel users untuk memenuhi FK constraint notifications_user_id_fk
        $validUser = false;
        if ($userId > 0) {
            $validUser = $this->db->table('users')
                ->select('id')
                ->where('id', $userId)
                ->where('deleted_at IS NULL', null, false)
                ->limit(1)
                ->get()->getRowArray() !== null;
        }

        if (! $validUser) {
            $adminUser = $this->db->table('user_roles ur')
                ->join('roles r', 'r.id = ur.role_id')
                ->join('users u', 'u.id = ur.user_id')
                ->whereIn('r.key', ['super_administrator', 'administrator'])
                ->where('ur.status', 'active')
                ->where('u.account_status', 'active')
                ->where('u.deleted_at IS NULL', null, false)
                ->orderBy('u.id', 'ASC')
                ->select('u.id')
                ->limit(1)
                ->get()->getRowArray();

            if ($adminUser) {
                $userId = (int) $adminUser['id'];
            } else {
                $firstUser = $this->db->table('users')
                    ->select('id')
                    ->where('deleted_at IS NULL', null, false)
                    ->orderBy('id', 'ASC')
                    ->limit(1)
                    ->get()->getRowArray();
                $userId = $firstUser ? (int) $firstUser['id'] : 0;
            }
        }

        if ($userId <= 0) {
            return 0;
        }

        $encodedData = $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null;

        $this->db->table('notifications')->insert([
            'user_id'    => $userId,
            'channel'    => $channel,
            'type'       => $type,
            'title'      => $title,
            'body'       => $body,
            'data'       => $encodedData,
            'read_at'    => null,
            'sent_at'    => $now,
            'created_at' => $now,
        ]);

        return (int) $this->db->insertID();
    }

    /**
     * Broadcast notifikasi ke seluruh pengguna aktif atau berdasarkan profil / role / individu.
     *
     * @param string $type
     * @param string $title
     * @param string|null $body
     * @param string $targetGroup 'all', 'asn', 'provider', 'academic', 'public', 'role:<key>', or 'user'
     * @param int|null $targetUserId
     * @param array|null $data
     * @param string $channel
     * @return int Jumlah notifikasi yang berhasil dikirim
     */
    public function broadcast(
        string $type,
        string $title,
        ?string $body = null,
        string $targetGroup = 'all',
        ?int $targetUserId = null,
        ?array $data = null,
        string $channel = 'database'
    ): int {
        if ($channel !== 'email' && ! $this->isInAppEnabled()) {
            return 0;
        }

        $now = date('Y-m-d H:i:s');

        // Jika target adalah spesifik satu pengguna
        if ($targetGroup === 'user' && $targetUserId) {
            $this->send($targetUserId, $type, $title, $body, $data, $channel);
            return 1;
        }

        // Tentukan query target pengguna aktif saja
        $builder = $this->db->table('users')
            ->select('users.id')
            ->where('users.account_status', 'active')
            ->where('users.deleted_at IS NULL', null, false);

        if (in_array($targetGroup, ['asn', 'provider', 'academic', 'public'], true)) {
            $builder->where('users.profile_type', $targetGroup);
        } elseif (str_starts_with($targetGroup, 'role:')) {
            $roleKey = trim(substr($targetGroup, 5));
            if ($roleKey === '') {
                return 0;
            }
            $builder->join('user_roles ur', 'ur.user_id = users.id')
                ->join('roles r', 'r.id = ur.role_id')
                ->where('ur.status', 'active')
                ->where('r.key', $roleKey)
                ->groupBy('users.id');
        }

        $users = $builder->get()->getResultArray();
        if (empty($users)) {
            return 0;
        }

        $encodedData = $data ? json_encode($data, JSON_UNESCAPED_UNICODE) : null;
        $batch = [];
        $count = 0;

        foreach ($users as $user) {
            $batch[] = [
                'user_id'    => (int) $user['id'],
                'channel'    => $channel,
                'type'       => $type,
                'title'      => $title,
                'body'       => $body,
                'data'       => $encodedData,
                'read_at'    => null,
                'sent_at'    => $now,
                'created_at' => $now,
            ];

            // Insert in chunks of 100 for memory and SQL performance
            if (count($batch) >= 100) {
                $this->db->table('notifications')->insertBatch($batch);
                $count += count($batch);
                $batch = [];
            }
        }

        if (!empty($batch)) {
            $this->db->table('notifications')->insertBatch($batch);
            $count += count($batch);
        }

        return $count;
    }

    /**
     * Dapatkan daftar kanal berbagi pakai (shared pool) yang dapat diakses oleh pengguna berdasarkan perannya.
     */
    public function getVisibleChannelsForUser(int $userId, ?array $roles = null): array
    {
        if ($userId <= 0) {
            return [];
        }

        if ($roles === null) {
            $roles = (array) (session()->get('roles') ?? []);
            if (empty($roles)) {
                $rows = $this->db->table('user_roles ur')
                    ->join('roles r', 'r.id = ur.role_id')
                    ->where('ur.user_id', $userId)
                    ->where('ur.status', 'active')
                    ->select('r.key')
                    ->get()->getResultArray();
                $roles = array_column($rows, 'key');
            }
        }

        $roles = array_values(array_unique(array_filter(array_map(
            static fn($r) => strtolower(trim((string) $r)),
            $roles
        ))));

        $isAdminFull = in_array('super_administrator', $roles, true)
            || in_array('administrator', $roles, true);

        $isAdminPembelajaran = in_array('admin_arenabelajar', $roles, true)
            || in_array('admin_pembelajaran', $roles, true);
        $isAdminEvent        = in_array('admin_event', $roles, true);
        $isAdminHelpdesk     = in_array('admin_komunikasi', $roles, true)
            || in_array('admin_helpdesk', $roles, true);

        $isOperator = in_array('operator', $roles, true);
        $isTrainer  = in_array('trainer', $roles, true);

        $channels = [];

        if ($isAdminFull) {
            // Super Admin & Admin memiliki wewenang memantau seluruh kanal berbagi pakai
            $channels[] = 'shared:%';
        } else {
            if ($isAdminPembelajaran) {
                // Admin Pembelajaran berwenang memantau seluruh kanal kelas pembelajaran
                $channels[] = 'shared:class:%';
            }
            if ($isAdminEvent) {
                // Admin Event berwenang memantau seluruh kanal agenda & event
                $channels[] = 'shared:event:%';
            }
            if ($isAdminHelpdesk) {
                // Admin Komunikasi/Helpdesk berwenang memantau kanal konsultasi publik & helpdesk
                $channels[] = 'shared:helpdesk';
            }

            // Cakupan Penugasan untuk Operator (Assigned Classes & Assigned Events Only)
            if ($isOperator) {
                try {
                    $assignedClasses = $this->db->table('class_trainers')
                        ->select('class_id')
                        ->where(['user_id' => $userId, 'status' => 'active'])
                        ->get()->getResultArray();
                    foreach ($assignedClasses as $ac) {
                        $channels[] = 'shared:class:' . (int) $ac['class_id'];
                    }

                    $assignedEvents = $this->db->table('event_registrations')
                        ->select('event_id')
                        ->where('user_id', $userId)
                        ->whereIn('status', ['operator', 'trainer', 'speaker'])
                        ->get()->getResultArray();
                    foreach ($assignedEvents as $ae) {
                        $channels[] = 'shared:event:' . (int) $ae['event_id'];
                    }

                    $createdEvents = $this->db->table('events')
                        ->select('id')
                        ->where('created_by', $userId)
                        ->where('deleted_at IS NULL')
                        ->get()->getResultArray();
                    foreach ($createdEvents as $ce) {
                        $channels[] = 'shared:event:' . (int) $ce['id'];
                    }
                } catch (\Throwable) {
                }
            }

            // Cakupan Penugasan untuk Trainer (Assigned Classes & Assigned Events Only)
            if ($isTrainer && ! $isAdminPembelajaran) {
                try {
                    $assignedClasses = $this->db->table('class_trainers')
                        ->select('class_id')
                        ->where(['user_id' => $userId, 'status' => 'active'])
                        ->get()->getResultArray();
                    foreach ($assignedClasses as $ac) {
                        $channels[] = 'shared:class:' . (int) $ac['class_id'];
                    }

                    $assignedEvents = $this->db->table('event_registrations')
                        ->select('event_id')
                        ->where('user_id', $userId)
                        ->whereIn('status', ['trainer', 'speaker'])
                        ->get()->getResultArray();
                    foreach ($assignedEvents as $ae) {
                        $channels[] = 'shared:event:' . (int) $ae['event_id'];
                    }
                } catch (\Throwable) {
                }
            }
        }

        return array_values(array_unique($channels));
    }

    /**
     * Terapkan cakupan kepemilikan notifikasi (personal + shared pool yang berhak) ke query builder.
     */
    public function applyUserScope(\CodeIgniter\Database\BaseBuilder $builder, int $userId, ?array $roles = null): \CodeIgniter\Database\BaseBuilder
    {
        // 1. Kecualikan seluruh antrean email dari notifikasi in-app
        $builder->groupStart()
            ->where('notifications.channel !=', 'email')
            ->orWhere('notifications.channel IS NULL', null, false)
            ->groupEnd();

        $channels = $this->getVisibleChannelsForUser($userId, $roles);

        if (empty($channels)) {
            // Pengguna reguler/peserta hanya melihat notifikasi personal miliknya
            $builder->where('notifications.user_id', $userId)
                ->groupStart()
                ->where('notifications.channel NOT LIKE', 'shared:%')
                ->orWhere('notifications.channel IS NULL', null, false)
                ->groupEnd();
        } else {
            // Pengguna dengan hak akses khusus (Admin, Operator, Trainer)
            // HANYA melihat:
            // 1) Notifikasi personal miliknya sendiri (user_id = $userId DAN bukan kanal shared)
            // 2) ATAU notifikasi shared pool yang sah dalam wewenang perannya
            $builder->groupStart();

            // Notifikasi personal milik user bersangkutan
            $builder->groupStart()
                ->where('notifications.user_id', $userId)
                ->groupStart()
                ->where('notifications.channel NOT LIKE', 'shared:%')
                ->orWhere('notifications.channel IS NULL', null, false)
                ->groupEnd()
                ->groupEnd();

            // Ditambah kanal shared pool yang sah dalam wewenang perannya
            foreach ($channels as $chan) {
                if (str_ends_with($chan, '%')) {
                    $builder->orLike('notifications.channel', substr($chan, 0, -1), 'after');
                } else {
                    $builder->orWhere('notifications.channel', $chan);
                }
            }
            $builder->groupEnd();
        }

        return $builder;
    }

    /**
     * Terapkan kondisi status baca untuk baris notifikasi kanal shared:* secara kompatibel lintas MySQL & MariaDB (tanpa CAST AS JSON).
     */
    protected function applySharedReadCondition(\CodeIgniter\Database\BaseBuilder $builder, int $uid, bool $expectRead): \CodeIgniter\Database\BaseBuilder
    {
        $validJsonCond = "notifications.data IS NOT NULL AND TRIM(notifications.data) <> '' AND JSON_VALID(notifications.data) = 1";
        $extractPath   = "JSON_EXTRACT(notifications.data, '$.read_by_user_ids')";
        $containsCond  = "JSON_CONTAINS({$extractPath}, '{$uid}')";

        if ($expectRead) {
            return $builder->groupStart()
                ->where($validJsonCond, null, false)
                ->where("{$extractPath} IS NOT NULL", null, false)
                ->where($containsCond, null, false)
                ->groupEnd();
        }

        return $builder->groupStart()
            ->where('notifications.data IS NULL', null, false)
            ->orWhere("TRIM(notifications.data) = ''", null, false)
            ->orWhere("JSON_VALID(notifications.data) = 0", null, false)
            ->orWhere("{$extractPath} IS NULL", null, false)
            ->orWhere("NOT ({$containsCond})", null, false)
            ->groupEnd();
    }

    /**
     * Terapkan kondisi "belum dibaca" yang akurat per pengguna (termasuk status baca individual pada kanal shared:*).
     */
    protected function applyUnreadFilter(\CodeIgniter\Database\BaseBuilder $builder, int $userId): \CodeIgniter\Database\BaseBuilder
    {
        $uid = max(0, $userId);
        $builder->where('notifications.read_at IS NULL', null, false);

        if ($uid > 0) {
            $builder->groupStart()
                ->where('notifications.channel IS NULL', null, false)
                ->orWhere('notifications.channel NOT LIKE', 'shared:%');
            $builder->orGroupStart();
            $this->applySharedReadCondition($builder, $uid, false);
            $builder->groupEnd();
            $builder->groupEnd();
        }

        return $builder;
    }

    /**
     * Cek apakah sebuah baris notifikasi sudah berstatus dibaca bagi userId tertentu.
     */
    public static function isReadByUser(array $notif, int $userId): bool
    {
        if (! empty($notif['read_at'])) {
            return true;
        }

        $channel = (string) ($notif['channel'] ?? '');
        if ($userId > 0 && str_starts_with($channel, 'shared:')) {
            $data = ! empty($notif['data'])
                ? (is_array($notif['data']) ? $notif['data'] : json_decode((string) $notif['data'], true))
                : [];
            if (is_array($data)) {
                $readIds = array_map('intval', (array) ($data['read_by_user_ids'] ?? []));
                if (in_array($userId, $readIds, true)) {
                    return true;
                }
                if (isset($data['read_by_users'][(string) $userId])) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Periksa apakah pengguna berhak mengakses notifikasi tertentu (personal miliknya atau shared pool wewenangnya).
     */
    public function canUserAccessNotification(array $notif, int $userId, ?array $roles = null): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $channel = (string) ($notif['channel'] ?? 'database');
        if ($channel === 'email') {
            return false;
        }

        if (str_starts_with($channel, 'shared:')) {
            $visible = $this->getVisibleChannelsForUser($userId, $roles);
            foreach ($visible as $chan) {
                if (str_ends_with($chan, '%')) {
                    if (str_starts_with($channel, substr($chan, 0, -1))) {
                        return true;
                    }
                } elseif ($channel === $chan) {
                    return true;
                }
            }
            return false;
        }

        return (int) ($notif['user_id'] ?? 0) === $userId;
    }

    /**
     * Hidrasi flag per-user read state pada daftar notifikasi tanpa memodifikasi database.
     */
    protected function hydrateReadState(array $rows, int $userId): array
    {
        foreach ($rows as &$row) {
            $isRead = self::isReadByUser($row, $userId);
            $row['is_read'] = $isRead;
            if (empty($row['read_at']) && $isRead) {
                $data = ! empty($row['data'])
                    ? (is_array($row['data']) ? $row['data'] : json_decode((string) $row['data'], true))
                    : [];
                $row['read_at'] = $data['read_by_users'][(string) $userId] ?? ($data['read_at_timestamp'] ?? date('Y-m-d H:i:s'));
            }
        }
        unset($row);

        return $rows;
    }

    /**
     * Ambil daftar notifikasi milik pengguna tertentu (termasuk kanal berbagi pakai jika berhak).
     *
     * @param int $userId
     * @param int $limit
     * @param bool $onlyUnread Jika true, hanya ambil notifikasi yang belum dibaca (misal untuk lonceng notifikasi bar)
     * @param array|null $roles
     */
    public function getUserNotifications(int $userId, int $limit = 30, bool $onlyUnread = false, ?array $roles = null): array
    {
        $builder = $this->db->table('notifications');
        $this->applyUserScope($builder, $userId, $roles);

        if ($onlyUnread) {
            $this->applyUnreadFilter($builder, $userId);
        }

        $rows = $builder->orderBy('notifications.created_at', 'DESC')
            ->orderBy('notifications.id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();

        return $this->hydrateReadState($rows, $userId);
    }

    /**
     * Ambil notifikasi sistem terbaru secara global.
     *
     * @param int $limit
     * @param bool $onlyUnread Jika true, hanya ambil notifikasi yang belum dibaca (misal untuk lonceng notifikasi bar)
     */
    public function getRecentNotifications(int $limit = 5, bool $onlyUnread = false): array
    {
        $builder = $this->db->table('notifications')
            ->select('notifications.*, users.name as user_name, users.email as user_email')
            ->join('users', 'users.id = notifications.user_id', 'left')
            ->where('notifications.channel !=', 'email');

        if ($onlyUnread) {
            $builder->where('notifications.read_at IS NULL', null, false);
        }

        return $builder->orderBy('notifications.created_at', 'DESC')
            ->orderBy('notifications.id', 'DESC')
            ->limit($limit)
            ->get()->getResultArray();
    }

    /**
     * Helper privat untuk menerapkan multi-facet filter secara konsisten pada builder notifikasi.
     */
    protected function applyNotificationFilters(\CodeIgniter\Database\BaseBuilder $builder, array $filters): \CodeIgniter\Database\BaseBuilder
    {
        // Filter: pencarian teks (judul, pesan, penerima)
        if (!empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()
                ->like('notifications.title', $q)
                ->orLike('notifications.body', $q)
                ->orLike('users.name', $q)
                ->orLike('users.email', $q)
                ->orLike('users.username', $q)
                ->groupEnd();
        }

        // Filter: kategori / type
        if (!empty($filters['type']) && $filters['type'] !== 'all') {
            $builder->where('notifications.type', $filters['type']);
        }

        // Filter: kanal
        if (!empty($filters['channel']) && $filters['channel'] !== 'all') {
            $builder->where('notifications.channel', $filters['channel']);
        }

        // Filter: status baca
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            if ($filters['status'] === 'unread') {
                $builder->where('notifications.read_at IS NULL', null, false);
            } elseif ($filters['status'] === 'read') {
                $builder->where('notifications.read_at IS NOT NULL', null, false);
            }
        }

        // Filter: tipe profil pengguna
        if (!empty($filters['profile_type']) && $filters['profile_type'] !== 'all') {
            $builder->where('users.profile_type', $filters['profile_type']);
        }

        // Filter: Dari Tanggal (from)
        if (!empty($filters['from'])) {
            $builder->where('notifications.created_at >=', $filters['from'] . ' 00:00:00');
        }

        // Filter: Sampai Tanggal (to)
        if (!empty($filters['to'])) {
            $builder->where('notifications.created_at <=', $filters['to'] . ' 23:59:59');
        }

        return $builder;
    }

    /**
     * Ambil notifikasi terpaginasi untuk panel dashboard administrator dengan filter dinamis dan sorting global server-side.
     */
    public function getAdminNotifications(array $filters = [], int $perPage = 15, int $page = 1): array
    {
        // 1. Count query terisolasi (mencegah reset builder clause)
        $countBuilder = $this->db->table('notifications')
            ->join('users', 'users.id = notifications.user_id', 'left');
        $this->applyNotificationFilters($countBuilder, $filters);
        $total = $countBuilder->countAllResults();

        // 2. Data query terisolasi
        $builder = $this->db->table('notifications')
            ->select('notifications.*, users.name as user_name, users.email as user_email, users.username as user_username, users.profile_type as user_profile_type')
            ->join('users', 'users.id = notifications.user_id', 'left');
        $this->applyNotificationFilters($builder, $filters);

        // Sorting mapping
        $sort = (string) ($filters['sort'] ?? 'created_at');
        $dir  = strtolower((string) ($filters['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';

        $allowedSorts = [
            'created_at' => 'notifications.created_at',
            'recipient'  => 'COALESCE(NULLIF(users.name, ""), users.username, "Pengguna")',
            'title'      => 'notifications.title',
            'type'       => 'notifications.type',
            'channel'    => 'notifications.channel',
            'status'     => '(CASE WHEN notifications.read_at IS NOT NULL THEN 1 ELSE 0 END)',
        ];

        if ($sort === 'recipient') {
            $builder->orderBy('COALESCE(NULLIF(users.name, ""), users.username, "Pengguna")', $dir, false);
        } elseif ($sort === 'status') {
            $builder->orderBy('(CASE WHEN notifications.read_at IS NOT NULL THEN 1 ELSE 0 END)', $dir, false);
        } else {
            $orderCol = $allowedSorts[$sort] ?? 'notifications.created_at';
            $builder->orderBy($orderCol, $dir);
        }

        // Selalu sertakan tie-breaker deterministik ID DESC agar urutan data stabil dan konsisten
        $builder->orderBy('notifications.id', $dir);

        $offset = max(0, ($page - 1) * $perPage);
        $items = $builder->limit($perPage, $offset)
            ->get()->getResultArray();

        return [
            'items'   => $items,
            'total'   => $total,
            'page'    => $page,
            'perPage' => $perPage,
        ];
    }

    /**
     * Ambil metrik statistik notifikasi in-app sistem secara riil (tidak mencampur antrean email).
     */
    public function getNotificationStats(): array
    {
        $today = date('Y-m-d 00:00:00');
        $inAppOnly = static function (\CodeIgniter\Database\BaseBuilder $b): \CodeIgniter\Database\BaseBuilder {
            return $b->groupStart()
                ->where('channel !=', 'email')
                ->orWhere('channel IS NULL', null, false)
                ->groupEnd();
        };

        $total = (int) $inAppOnly($this->db->table('notifications'))->countAllResults();
        $unread = (int) $inAppOnly($this->db->table('notifications'))->where('read_at IS NULL', null, false)->countAllResults();
        $todayCount = (int) $inAppOnly($this->db->table('notifications'))->where('created_at >=', $today)->countAllResults();
        $broadcast = (int) $inAppOnly($this->db->table('notifications'))->whereIn('type', ['broadcast', 'system', 'system_announcement'])->countAllResults();

        return [
            'total'     => $total,
            'unread'    => $unread,
            'today'     => $todayCount,
            'broadcast' => $broadcast,
        ];
    }

    /**
     * Hitung jumlah notifikasi yang belum dibaca (termasuk kanal berbagi pakai jika berhak).
     */
    public function unreadCount(int|array $target, ?array $roles = null): int
    {
        if (is_array($target)) {
            return count(array_filter($target, static fn($item) => empty($item['read_at']) && empty($item['is_read'])));
        }

        $userId = (int) $target;
        if ($userId <= 0) {
            return 0;
        }

        $builder = $this->db->table('notifications');
        $this->applyUserScope($builder, $userId, $roles);
        $this->applyUnreadFilter($builder, $userId);

        return (int) $builder->countAllResults();
    }

    /**
     * Hitung seluruh notifikasi belum dibaca di dalam sistem.
     */
    public function unreadCountAll(): int
    {
        return $this->db->table('notifications')
            ->where('channel !=', 'email')
            ->where('read_at IS NULL', null, false)
            ->countAllResults();
    }

    /**
     * Catat status baca per pengguna pada baris shared:* tanpa mengosongkan unread rekan pool lain.
     */
    protected function recordSharedReadForUser(array $notif, int $userId, ?string $now = null): bool
    {
        $now ??= date('Y-m-d H:i:s');
        $data = ! empty($notif['data'])
            ? (is_array($notif['data']) ? $notif['data'] : json_decode((string) $notif['data'], true))
            : [];
        if (! is_array($data)) {
            $data = [];
        }

        $readIds = array_map('intval', (array) ($data['read_by_user_ids'] ?? []));
        if (! in_array($userId, $readIds, true)) {
            $readIds[] = $userId;
        }
        $data['read_by_user_ids'] = array_values(array_unique($readIds));

        if (! isset($data['read_by_users']) || ! is_array($data['read_by_users'])) {
            $data['read_by_users'] = [];
        }
        $data['read_by_users'][(string) $userId] = $now;
        $data['read_by'] = $userId;
        $data['read_by_name'] = (string) (session()->get('name') ?: session()->get('username') ?: 'Petugas');
        $data['read_at_timestamp'] = $now;

        return (bool) $this->db->table('notifications')
            ->where('id', (int) $notif['id'])
            ->update(['data' => json_encode($data, JSON_UNESCAPED_UNICODE)]);
    }

    /**
     * Tandai satu notifikasi sebagai telah dibaca dengan validasi kepemilikan & isolasi read per pengguna pada kanal shared:*.
     */
    public function markAsRead(int $notificationId, ?int $userId = null, ?array $roles = null): bool
    {
        if ($userId === null || $userId <= 0) {
            return false;
        }

        $notif = $this->db->table('notifications')->where('id', $notificationId)->get()->getRowArray();
        if (! $notif) {
            return false;
        }

        if (! $this->canUserAccessNotification($notif, $userId, $roles)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $channel = (string) ($notif['channel'] ?? 'database');

        if (str_starts_with($channel, 'shared:')) {
            return $this->recordSharedReadForUser($notif, $userId, $now);
        }

        if (! empty($notif['read_at'])) {
            return true;
        }

        return (bool) $this->db->table('notifications')
            ->where('id', $notificationId)
            ->where('user_id', $userId)
            ->update(['read_at' => $now]);
    }

    /**
     * Tandai seluruh notifikasi yang dapat diakses pengguna tertentu sebagai telah dibaca.
     * Wajib memiliki userId yang valid agar tidak mengubah status baca akun lain maupun antrean email.
     */
    public function markAllAsRead(?int $userId = null, ?array $roles = null): bool
    {
        if ($userId === null || $userId <= 0) {
            return false;
        }

        $now = date('Y-m-d H:i:s');

        // 1. Tandai seluruh notifikasi personal milik pengguna ini
        $personalUpdated = (bool) $this->db->table('notifications')
            ->where('user_id', $userId)
            ->where('read_at IS NULL', null, false)
            ->groupStart()
                ->where('channel IS NULL', null, false)
                ->orGroupStart()
                    ->where('channel !=', 'email')
                    ->where('channel NOT LIKE', 'shared:%')
                ->groupEnd()
            ->groupEnd()
            ->update(['read_at' => $now]);

        // 2. Tandai per-user untuk notifikasi shared:* dalam wewenang pengguna ini (tanpa menutup unread rekan pool lain)
        $channels = $this->getVisibleChannelsForUser($userId, $roles);
        if (! empty($channels)) {
            $sb = $this->db->table('notifications')
                ->where('notifications.channel LIKE', 'shared:%')
                ->where('notifications.read_at IS NULL', null, false);
            $sb->groupStart();
            foreach ($channels as $chan) {
                if (str_ends_with($chan, '%')) {
                    $sb->orLike('notifications.channel', substr($chan, 0, -1), 'after');
                } else {
                    $sb->orWhere('notifications.channel', $chan);
                }
            }
            $sb->groupEnd();

            $sharedRows = $sb->get()->getResultArray();
            foreach ($sharedRows as $sr) {
                if (! self::isReadByUser($sr, $userId)) {
                    $this->recordSharedReadForUser($sr, $userId, $now);
                }
            }
        }

        return $personalUpdated;
    }

    /**
     * Hapus notifikasi berdasarkan ID.
     */
    public function delete(int $id): bool
    {
        return (bool) $this->db->table('notifications')->where('id', $id)->delete();
    }

    /**
     * Format relatif waktu Indonesia.
     */
    public static function timeAgo(?string $datetime): string
    {
        if (empty($datetime)) {
            return '-';
        }

        $time = strtotime($datetime);
        if ($time === false) {
            return $datetime;
        }

        $diff = time() - $time;
        if ($diff < 60) {
            return 'Baru saja';
        }
        if ($diff < 3600) {
            $m = (int) floor($diff / 60);
            return $m . ' mnt lalu';
        }
        if ($diff < 86400) {
            $h = (int) floor($diff / 3600);
            return $h . ' jam lalu';
        }
        if ($diff < 604800) {
            $d = (int) floor($diff / 86400);
            return $d . ' hari lalu';
        }

        return date('d M Y', $time);
    }

    /**
     * Kirim notifikasi balasan tiket konsultasi kepada pengguna terdaftar.
     */
    public function notifyTicketReply(int $userId, string $ticketNumber, string $senderName, string $messageSnippet): int
    {
        return $this->send(
            $userId,
            'ticket_reply',
            "Tanggapan Baru untuk Tiket #{$ticketNumber}",
            "{$senderName} telah membalas: \"" . mb_strimwidth($messageSnippet, 0, 110, '...') . "\"",
            [
                'ticket_number' => $ticketNumber,
                'sender_name'   => $senderName,
                'url'           => route_to('workspace.consultation.detail', $ticketNumber),
            ]
        );
    }

    /**
     * Kirim notifikasi penting kepada seluruh Administrator / Super Administrator yang aktif.
     */
    public function notifyAdmins(string $type, string $title, ?string $body = null, ?array $data = null): int
    {
        $adminUsers = $this->db->table('user_roles ur')
            ->join('roles r', 'r.id = ur.role_id')
            ->join('users u', 'u.id = ur.user_id')
            ->whereIn('r.key', ['administrator', 'super_administrator'])
            ->where('ur.status', 'active')
            ->where('u.account_status', 'active')
            ->where('u.deleted_at IS NULL', null, false)
            ->select('DISTINCT(ur.user_id) AS uid', false)
            ->get()->getResultArray();

        $count = 0;
        foreach ($adminUsers as $adm) {
            $sentId = $this->send((int) $adm['uid'], $type, $title, $body, $data);
            if ($sentId > 0) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Pemetaan tunggal tipe notifikasi per kategori untuk konsistensi filter dan KPI counter.
     */
    public static function categoryTypes(string $category): array
    {
        return match ($category) {
            'learning' => [
                'class_enrolled', 'class_reminder', 'lesson_completed', 'assignment_graded',
                'quiz_graded', 'class_enrollment_requested', 'assignment_submitted',
                'class_material_added', 'class_assigned',
            ],
            'consultation' => [
                'ticket_reply', 'ticket_created', 'ticket_closed',
                'ticket_resolved_by_user', 'contact_inquiry_received',
            ],
            'certificate' => [
                'certificate_issued', 'certificate_eligible', 'certificate_revoked',
            ],
            'event' => [
                'event_registered', 'event_registration_submitted', 'event_registration_approved',
                'event_registration_rejected', 'event_registration_promoted', 'event_attendance_present',
                'event_attendance_confirmed', 'event_registration_cancelled', 'event_registration_waitlisted',
                'event_info', 'event_reminder',
            ],
            'system' => [
                'broadcast', 'system', 'system_announcement', 'regulation_info',
                'account_approved', 'account_rejected', 'account_registered', 'account_revision_required',
                'profile_verified', 'profile_change_request', 'profile_change_approved',
                'profile_change_rejected', 'profile_change_revision', 'trainer_verification_request',
                'role_upgrade_request', 'role_request_submitted', 'role_request_approved',
                'role_request_rejected', 'role_request_revision', 'password_reset_requested', 'password_reset',
            ],
            default => [],
        };
    }

    /**
     * Hitung total notifikasi pengguna dengan filter opsional (untuk pagination Workspace).
     */
    public function countUserNotificationsFiltered(int $userId, array $filters = [], ?array $roles = null): int
    {
        $builder = $this->db->table('notifications');
        $this->applyFilteredUserQuery($builder, $userId, $filters, $roles);

        return (int) $builder->countAllResults();
    }

    /**
     * Terapkan filter status & kategori untuk query notifikasi pengguna.
     */
    protected function applyFilteredUserQuery(\CodeIgniter\Database\BaseBuilder $builder, int $userId, array $filters, ?array $roles): void
    {
        $this->applyUserScope($builder, $userId, $roles);

        if (! empty($filters['status'])) {
            if ($filters['status'] === 'unread') {
                $this->applyUnreadFilter($builder, $userId);
            } elseif ($filters['status'] === 'read') {
                $uid = max(0, $userId);
                $builder->groupStart()
                    ->where('notifications.read_at IS NOT NULL', null, false);
                if ($uid > 0) {
                    $builder->orGroupStart()
                        ->where('notifications.channel LIKE', 'shared:%');
                    $this->applySharedReadCondition($builder, $uid, true);
                    $builder->groupEnd();
                }
                $builder->groupEnd();
            }
        }

        if (! empty($filters['category'])) {
            $types = self::categoryTypes((string) $filters['category']);
            if (! empty($types)) {
                $builder->whereIn('notifications.type', $types);
            }
        }
    }

    /**
     * Ambil notifikasi pengguna dengan filter kategori / status (termasuk kanal berbagi pakai jika berhak).
     */
    public function getUserNotificationsFiltered(int $userId, array $filters = [], int $limit = 30, int $offset = 0, ?array $roles = null): array
    {
        $builder = $this->db->table('notifications');
        $this->applyFilteredUserQuery($builder, $userId, $filters, $roles);

        $rows = $builder->orderBy('notifications.created_at', 'DESC')
            ->orderBy('notifications.id', 'DESC')
            ->limit($limit, $offset)
            ->get()->getResultArray();

        return $this->hydrateReadState($rows, $userId);
    }

    /**
     * Format badge kategori notifikasi beserta ikon pendukung.
     */
    public static function formatCategory(string $type): array
    {
        return match ($type) {
            'ticket_reply', 'ticket_created', 'ticket_closed', 'ticket_resolved_by_user' => [
                'label' => 'Konsultasi & Tiket',
                'badge' => 'bg-info-subtle text-info border border-info-subtle',
                'icon'  => 'solar:chat-round-line-bold',
                'fa'    => 'fas fa-comments text-info',
            ],
            'contact_inquiry_received' => [
                'label' => 'Pesan Masuk Publik',
                'badge' => 'bg-info-subtle text-info border border-info-subtle',
                'icon'  => 'solar:letter-bold',
                'fa'    => 'fas fa-envelope text-info',
            ],
            'class_enrolled', 'class_reminder', 'lesson_completed', 'class_material_added', 'class_assigned' => [
                'label' => 'Pembelajaran',
                'badge' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon'  => 'solar:book-bookmark-bold',
                'fa'    => 'fas fa-graduation-cap text-primary',
            ],
            'class_enrollment_requested' => [
                'label' => 'Permohonan Kelas',
                'badge' => 'bg-info-subtle text-info border border-info-subtle',
                'icon'  => 'solar:diploma-bold',
                'fa'    => 'fas fa-graduation-cap text-info',
            ],
            'assignment_graded', 'assignment_submitted', 'quiz_graded' => [
                'label' => 'Tugas & Penilaian',
                'badge' => 'bg-warning-subtle text-warning-main border border-warning-subtle',
                'icon'  => 'solar:diploma-bold',
                'fa'    => 'fas fa-tasks text-warning',
            ],
            'certificate_issued', 'certificate_eligible', 'certificate_revoked' => [
                'label' => 'Penerbitan Sertifikat',
                'badge' => 'bg-success-subtle text-success border border-success-subtle',
                'icon'  => 'solar:verified-check-bold',
                'fa'    => 'fas fa-award text-success',
            ],
            'role_request_approved' => [
                'label' => 'Peran Disetujui',
                'badge' => 'bg-success-subtle text-success border border-success-subtle',
                'icon'  => 'solar:shield-check-bold',
                'fa'    => 'fas fa-user-shield text-success',
            ],
            'account_approved', 'profile_verified' => [
                'label' => 'Akun Disetujui',
                'badge' => 'bg-success-subtle text-success border border-success-subtle',
                'icon'  => 'solar:user-check-bold',
                'fa'    => 'fas fa-user-check text-success',
            ],
            'role_request_rejected' => [
                'label' => 'Peran Ditolak',
                'badge' => 'bg-danger-subtle text-danger-main border border-danger-subtle',
                'icon'  => 'solar:shield-cross-bold',
                'fa'    => 'fas fa-user-shield text-danger',
            ],
            'role_request_revision', 'account_revision_required' => [
                'label' => 'Revisi Data',
                'badge' => 'bg-warning-subtle text-warning-main border border-warning-subtle',
                'icon'  => 'solar:shield-warning-bold',
                'fa'    => 'fas fa-user-edit text-warning',
            ],
            'account_rejected' => [
                'label' => 'Akun Ditolak',
                'badge' => 'bg-danger-subtle text-danger-main border border-danger-subtle',
                'icon'  => 'solar:user-cross-bold',
                'fa'    => 'fas fa-user-times text-danger',
            ],
            'account_registered' => [
                'label' => 'Pendaftaran Akun Baru',
                'badge' => 'bg-warning-subtle text-warning-main border border-warning-subtle',
                'icon'  => 'solar:user-plus-bold',
                'fa'    => 'fas fa-user-plus text-warning',
            ],
            'profile_change_request', 'profile_change_revision' => [
                'label' => 'Perubahan Profil',
                'badge' => 'bg-warning-subtle text-warning-main border border-warning-subtle',
                'icon'  => 'solar:user-id-bold',
                'fa'    => 'fas fa-id-card text-warning',
            ],
            'profile_change_approved' => [
                'label' => 'Profil Disetujui',
                'badge' => 'bg-success-subtle text-success border border-success-subtle',
                'icon'  => 'solar:check-circle-bold',
                'fa'    => 'fas fa-check-circle text-success',
            ],
            'profile_change_rejected' => [
                'label' => 'Profil Ditolak',
                'badge' => 'bg-danger-subtle text-danger-main border border-danger-subtle',
                'icon'  => 'solar:close-circle-bold',
                'fa'    => 'fas fa-times-circle text-danger',
            ],
            'trainer_verification_request' => [
                'label' => 'Verifikasi Trainer',
                'badge' => 'bg-info-subtle text-info border border-info-subtle',
                'icon'  => 'solar:user-speak-bold',
                'fa'    => 'fas fa-chalkboard-teacher text-info',
            ],
            'role_upgrade_request', 'role_request_submitted' => [
                'label' => 'Permohonan Peran',
                'badge' => 'bg-warning-subtle text-warning-main border border-warning-subtle',
                'icon'  => 'solar:shield-warning-bold',
                'fa'    => 'fas fa-user-shield text-warning',
            ],
            'event_registration_approved', 'event_attendance_confirmed', 'event_registration_promoted', 'event_attendance_present' => [
                'label' => 'Event Terkonfirmasi',
                'badge' => 'bg-success-subtle text-success border border-success-subtle',
                'icon'  => 'solar:calendar-mark-bold',
                'fa'    => 'fas fa-calendar-check text-success',
            ],
            'event_registration_rejected', 'event_registration_cancelled' => [
                'label' => 'Pendaftaran Event Ditolak',
                'badge' => 'bg-danger-subtle text-danger-main border border-danger-subtle',
                'icon'  => 'solar:calendar-cross-bold',
                'fa'    => 'fas fa-calendar-times text-danger',
            ],
            'event_info', 'event_reminder', 'event_registered', 'event_registration_submitted', 'event_registration_waitlisted' => [
                'label' => 'Event & Agenda',
                'badge' => 'bg-warning-subtle text-warning-main border border-warning-subtle',
                'icon'  => 'solar:calendar-bold',
                'fa'    => 'fas fa-calendar-alt text-warning',
            ],
            'password_reset_requested', 'password_reset' => [
                'label' => 'Keamanan Akun',
                'badge' => 'bg-warning-subtle text-warning-main border border-warning-subtle',
                'icon'  => 'solar:lock-password-bold',
                'fa'    => 'fas fa-key text-warning',
            ],
            'regulation_info' => [
                'label' => 'Regulasi PBJ',
                'badge' => 'bg-info-subtle text-info border border-info-subtle',
                'icon'  => 'solar:document-text-bold',
                'fa'    => 'fas fa-gavel text-info',
            ],
            'broadcast' => [
                'label' => 'Siaran Pengumuman',
                'badge' => 'bg-primary-subtle text-primary border border-primary-subtle',
                'icon'  => 'solar:megaphone-bold',
                'fa'    => 'fas fa-bullhorn text-primary',
            ],
            'system', 'system_announcement' => [
                'label' => 'Sistem',
                'badge' => 'bg-neutral-200 text-neutral-800 border border-neutral-300',
                'icon'  => 'solar:bell-bing-bold',
                'fa'    => 'fas fa-bell text-secondary',
            ],
            default => [
                'label' => ucfirst(str_replace('_', ' ', $type)),
                'badge' => 'bg-neutral-100 text-neutral-800 border border-neutral-200',
                'icon'  => 'solar:bell-linear',
                'fa'    => 'fas fa-bell text-primary',
            ],
        };
    }
}
