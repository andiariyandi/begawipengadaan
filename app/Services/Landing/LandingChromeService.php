<?php

namespace App\Services\Landing;

use App\Services\NotificationService;

/**
 * Shared request-scoped helper service for Landing Page chrome, role resolution,
 * notification state deduplication, CMS popups, and safe HTML rendering.
 */
class LandingChromeService
{
    /** @var array<string, array> */
    private static array $chromeMemo = [];

    /** @var array<int, array> */
    private static array $surveyProfileMemo = [];

    private static ?array $helpdeskTopicsMemo = null;
    private static ?array $announcementsMemo = null;
    /** @var array<string, array> */
    private static array $pageBannerMemo = [];
    private static ?array $featureHighlightsMemo = null;

    /**
     * Clears static request-scoped memos (mainly for long-running CLI workers/tests).
     */
    public static function reset(): void
    {
        self::$chromeMemo = [];
        self::$surveyProfileMemo = [];
        self::$helpdeskTopicsMemo = null;
        self::$announcementsMemo = null;
        self::$pageBannerMemo = [];
        self::$featureHighlightsMemo = null;
    }

    /**
     * Resolves authenticated user identity, role label, workspace landing URL,
     * and unread/latest notifications once per HTTP request & session identity.
     */
    public static function resolveUserChrome(): array
    {
        $session    = session();
        $isLoggedIn = $session->get('isLoggedIn') === true && (int) ($session->get('user_id') ?: 0) > 0;
        $userId     = $isLoggedIn ? (int) $session->get('user_id') : 0;
        $roles      = $isLoggedIn ? (array) ($session->get('roles') ?: []) : [];
        $userName   = trim((string) ($session->get('name') ?: $session->get('username') ?: 'Pengguna'));

        $memoKey = $userId . '|' . md5(json_encode($roles) . '|' . $userName . '|' . ($session->get('dashboard_access') ? '1' : '0'));
        if (isset(self::$chromeMemo[$memoKey]) && ! is_cli()) {
            return self::$chromeMemo[$memoKey];
        }

        $roleLabel = match (true) {
            in_array('super_administrator', $roles, true) => 'Super Admin',
            in_array('administrator', $roles, true)       => 'Admin',
            in_array('admin_arenabelajar', $roles, true)  => 'Admin Arena Belajar',
            in_array('admin_pembelajaran', $roles, true)  => 'Admin Pembelajaran',
            in_array('admin_event', $roles, true)         => 'Admin Event',
            in_array('operator', $roles, true)            => 'Operator',
            in_array('trainer', $roles, true)             => 'Pengajar',
            default                                       => 'Peserta',
        };

        $isAdmin = in_array('super_administrator', $roles, true) || in_array('administrator', $roles, true);
        $isOperatorDesk = in_array('operator', $roles, true)
            || in_array('admin_arenabelajar', $roles, true)
            || in_array('admin_pembelajaran', $roles, true)
            || in_array('admin_event', $roles, true);

        $workspaceHome = match (true) {
            $isAdmin                       => route_to('workspace.admin.home'),
            $isOperatorDesk                => route_to('workspace.operator.home'),
            in_array('trainer', $roles, true) => route_to('workspace.trainer.home'),
            default                        => route_to('workspace.home'),
        };

        $hasDashboardAccess = (bool) $session->get('dashboard_access') || $isAdmin;

        $unreadCount  = 0;
        $latestNotifs = [];
        if ($isLoggedIn && $userId > 0) {
            try {
                $notifService = new NotificationService();
                $unreadCount  = (int) $notifService->unreadCount($userId, $roles);
                $latestNotifs = $notifService->getUserNotifications($userId, 5, false, $roles);
            } catch (\Throwable) {
                $unreadCount  = 0;
                $latestNotifs = [];
            }
        }

        $result = [
            'isLoggedIn'         => $isLoggedIn,
            'userId'             => $userId,
            'roles'              => $roles,
            'userName'           => $userName,
            'accountInitial'     => strtoupper(mb_substr($userName, 0, 1, 'UTF-8')),
            'roleLabel'          => $roleLabel,
            'workspaceHome'      => $workspaceHome,
            'hasDashboardAccess' => $hasDashboardAccess,
            'unreadCount'        => $unreadCount,
            'latestNotifs'       => $latestNotifs,
        ];

        self::$chromeMemo[$memoKey] = $result;
        return $result;
    }

    /**
     * Resolves profile agency & default IKM survey role for a logged-in user.
     */
    public static function getSurveyProfileContext(int $userId, array $roles): array
    {
        if ($userId <= 0) {
            return ['agency' => '', 'defaultRole' => ''];
        }
        if (isset(self::$surveyProfileMemo[$userId])) {
            return self::$surveyProfileMemo[$userId];
        }

        $agency      = '';
        $defaultRole = '';

        try {
            $dbModal = \Config\Database::connect();
            $uRow = $dbModal->table('users')
                ->select('profile_type')
                ->where('id', $userId)
                ->get()->getRowArray();
            $profileType = (string) ($uRow['profile_type'] ?? '');

            if ($profileType === 'provider') {
                $pRow = $dbModal->table('provider_profiles')->select('business_name')->where('user_id', $userId)->get()->getRowArray();
                $agency      = trim((string) ($pRow['business_name'] ?? ''));
                $defaultRole = 'Penyedia Barang / Jasa (Vendor / Rekanan / UMKM)';
            } elseif ($profileType === 'academic') {
                $aRow = $dbModal->table('academic_profiles')->select('institution_name')->where('user_id', $userId)->get()->getRowArray();
                $agency      = trim((string) ($aRow['institution_name'] ?? ''));
                $defaultRole = 'Akademisi / Mahasiswa / Peneliti';
            } elseif ($profileType === 'asn') {
                $asnRow = $dbModal->table('asn_profiles ap')
                    ->select('ap.unit_name, ou.name AS org_name')
                    ->join('organization_units ou', 'ou.id = ap.organization_unit_id', 'left')
                    ->where('ap.user_id', $userId)
                    ->get()->getRowArray();
                $agency = trim((string) (($asnRow['org_name'] ?? '') ?: ($asnRow['unit_name'] ?? '')));

                $procRoles = $dbModal->table('user_procurement_roles upr')
                    ->select('pr.key')
                    ->join('procurement_roles pr', 'pr.id = upr.procurement_role_id', 'left')
                    ->where('upr.user_id', $userId)
                    ->get()->getResultArray();
                $procKeys = array_map(static fn($r) => strtolower((string) ($r['key'] ?? '')), $procRoles);

                if (in_array('ppk', $procKeys, true) || in_array('pejabat_pengadaan', $procKeys, true)) {
                    $defaultRole = 'Pejabat Pembuat Komitmen (PPK) / Pejabat Pengadaan';
                } elseif (in_array('pokja', $procKeys, true) || in_array('pokja_pemilihan', $procKeys, true)) {
                    $defaultRole = 'Pokja Pemilihan / Biro Pengadaan UKPBJ';
                } elseif (in_array('apip', $procKeys, true) || in_array('auditor', $roles, true)) {
                    $defaultRole = 'Pengawas / APIP / Inspektorat / Auditor';
                } else {
                    $defaultRole = 'ASN OPD Perangkat Daerah Pemprov Lampung';
                }
            } elseif ($profileType === 'public') {
                $pubRow = $dbModal->table('public_profiles')
                    ->select('occupation_status, organization_name')
                    ->where('user_id', $userId)
                    ->get()->getRowArray();
                $agency      = trim((string) (($pubRow['organization_name'] ?? '') ?: ($pubRow['occupation_status'] ?? '')));
                $defaultRole = 'Masyarakat Umum / Pengguna Lainnya';
            }

            if ($defaultRole === '') {
                if (in_array('auditor', $roles, true) || in_array('apip', $roles, true)) {
                    $defaultRole = 'Pengawas / APIP / Inspektorat / Auditor';
                } elseif (
                    in_array('super_administrator', $roles, true)
                    || in_array('administrator', $roles, true)
                    || in_array('operator', $roles, true)
                    || in_array('admin_arenabelajar', $roles, true)
                    || in_array('admin_pembelajaran', $roles, true)
                    || in_array('admin_event', $roles, true)
                ) {
                    $defaultRole = 'Pokja Pemilihan / Biro Pengadaan UKPBJ';
                }
            }
        } catch (\Throwable) {
            // Safe fallback when profile tables are incomplete
        }

        self::$surveyProfileMemo[$userId] = ['agency' => $agency, 'defaultRole' => $defaultRole];
        return self::$surveyProfileMemo[$userId];
    }

    /**
     * Fetches active helpdesk topics once per request.
     */
    public static function getHelpdeskTopics(): array
    {
        if (self::$helpdeskTopicsMemo !== null) {
            return self::$helpdeskTopicsMemo;
        }
        try {
            self::$helpdeskTopicsMemo = \Config\Database::connect()
                ->table('helpdesk_topics')
                ->where('is_active', 1)
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable) {
            self::$helpdeskTopicsMemo = [];
        }
        return self::$helpdeskTopicsMemo;
    }

    /**
     * Fetches active site announcements within valid date window once per request.
     */
    public static function getActiveAnnouncements(): array
    {
        if (self::$announcementsMemo !== null) {
            return self::$announcementsMemo;
        }
        try {
            $today = date('Y-m-d');
            self::$announcementsMemo = \Config\Database::connect()
                ->table('site_announcements')
                ->where('is_active', 1)
                ->groupStart()
                    ->where('start_date IS NULL', null, false)
                    ->orWhere('start_date <=', $today)
                ->groupEnd()
                ->groupStart()
                    ->where('end_date IS NULL', null, false)
                    ->orWhere('end_date >=', $today)
                ->groupEnd()
                ->orderBy('sort_order', 'ASC')
                ->orderBy('id', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable) {
            self::$announcementsMemo = [];
        }
        return self::$announcementsMemo;
    }

    /**
     * Fetches a page banner by page_key with compatibility aliases (badge_label, title, subtitle).
     */
    public static function getPageBanner(string $pageKey): ?array
    {
        if (array_key_exists($pageKey, self::$pageBannerMemo)) {
            return self::$pageBannerMemo[$pageKey] ?: null;
        }
        try {
            $row = \Config\Database::connect()
                ->table('page_banners')
                ->where('page_key', $pageKey)
                ->get()->getRowArray();
            if ($row) {
                $row['badge_label'] = $row['hero_badge'] ?? '';
                $row['title']       = $row['hero_title'] ?? '';
                $row['subtitle']    = $row['hero_subtitle'] ?? '';
                self::$pageBannerMemo[$pageKey] = $row;
                return $row;
            }
        } catch (\Throwable) {
        }
        self::$pageBannerMemo[$pageKey] = [];
        return null;
    }

    /**
     * Fetches active feature_highlights (all or filtered by section_key) once per request.
     */
    public static function getFeatureHighlights(?string $sectionKey = null): array
    {
        if (self::$featureHighlightsMemo === null) {
            try {
                self::$featureHighlightsMemo = \Config\Database::connect()
                    ->table('feature_highlights')
                    ->where('is_active', 1)
                    ->orderBy('sort_order', 'ASC')
                    ->orderBy('id', 'ASC')
                    ->get()->getResultArray();
            } catch (\Throwable) {
                self::$featureHighlightsMemo = [];
            }
        }
        if ($sectionKey === null) {
            return self::$featureHighlightsMemo;
        }
        return array_values(array_filter(
            self::$featureHighlightsMemo,
            static fn(array $row): bool => ($row['section_key'] ?? '') === $sectionKey
        ));
    }

    /**
     * Strict rich-HTML sanitizer for public news/editorial bodies.
     * Strips inline event handlers, style attributes, and unsafe URL schemes (including unquoted attributes).
     */
    public static function sanitizeRichHtml(string $rawContent): string
    {
        $allowedTags = '<p><br><b><strong><i><em><u><a><ul><ol><li><h1><h2><h3><h4><h5><h6><blockquote><code><pre><hr>';
        $safeHtml = strip_tags($rawContent, $allowedTags);

        if ($safeHtml === strip_tags($safeHtml)) {
            return nl2br(esc($safeHtml));
        }

        if (class_exists(\DOMDocument::class)) {
            $dom = new \DOMDocument();
            $prevErrors = libxml_use_internal_errors(true);
            $wrapped = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>' . $safeHtml . '</body></html>';
            if ($dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD)) {
                $xpath = new \DOMXPath($dom);
                foreach ($xpath->query('//*') as $node) {
                    if (! ($node instanceof \DOMElement)) {
                        continue;
                    }
                    $tag = strtolower($node->tagName);
                    $attrs = [];
                    foreach ($node->attributes as $attr) {
                        $attrs[] = $attr->nodeName;
                    }
                    foreach ($attrs as $attrName) {
                        $lower = strtolower($attrName);
                        if ($tag === 'a' && in_array($lower, ['href', 'title', 'target', 'rel'], true)) {
                            if ($lower === 'href') {
                                $val = trim(html_entity_decode((string) $node->getAttribute('href'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                                $cleanScheme = preg_replace('/[\x00-\x20\s]+/', '', strtolower($val)) ?? '';
                                if (
                                    $cleanScheme === ''
                                    || str_starts_with($cleanScheme, 'javascript:')
                                    || str_starts_with($cleanScheme, 'vbscript:')
                                    || str_starts_with($cleanScheme, 'data:')
                                ) {
                                    $node->setAttribute('href', '#');
                                }
                            } elseif ($lower === 'target') {
                                if ($node->getAttribute('target') === '_blank') {
                                    $node->setAttribute('rel', 'noopener noreferrer');
                                } else {
                                    $node->removeAttribute('target');
                                }
                            }
                            continue;
                        }
                        $node->removeAttribute($attrName);
                    }
                }
                $body = $dom->getElementsByTagName('body')->item(0);
                if ($body !== null) {
                    $out = '';
                    foreach ($body->childNodes as $child) {
                        $out .= $dom->saveHTML($child);
                    }
                    libxml_clear_errors();
                    libxml_use_internal_errors($prevErrors);
                    return $out;
                }
            }
            libxml_clear_errors();
            libxml_use_internal_errors($prevErrors);
        }

        // Conservative fallback if DOMDocument fails
        $safeHtml = preg_replace('/\s+on[a-z0-9_-]+\s*=\s*(["\'][^"\']*["\']|[^\s>]+)/i', '', $safeHtml) ?? $safeHtml;
        $safeHtml = preg_replace('/\b(href|src)\s*=\s*(["\']?)\s*(javascript|vbscript|data):[^\s>"\']*\2/i', '$1="#"', $safeHtml) ?? $safeHtml;
        return $safeHtml;
    }
}
