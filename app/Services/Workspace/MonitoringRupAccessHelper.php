<?php

namespace App\Services\Workspace;

/**
 * Helper otorisasi ketat & penyedia gateway tersembunyi untuk menu Monitoring RUP.
 * Hanya dapat diakses oleh Full Admin dan PNS aktif Pemprov Lampung pada OPD
 * Biro Pengadaan Barang dan Jasa Sekretariat Daerah Provinsi Lampung (kode BPPBJ).
 */
class MonitoringRupAccessHelper
{
    public const BIRO_PBJ_CODE = 'BPPBJ';

    /**
     * Endpoint Apps Script disimpan terenkode di sisi server agar URL asli
     * tidak terekspos di view HTML, JavaScript klien, atau rute publik.
     */
    private const ENCODED_SCRIPT_ENDPOINT = 'aHR0cHM6Ly9zY3JpcHQuZ29vZ2xlLmNvbS9tYWNyb3Mvcy9BS2Z5Y2J6UGFkVFlFT1c2SEk1STd1QVJpUFhaRFZuVWlzTUFZeVVlY3BjZjgxWDl5aTlNVWYyT0pYbndaQlhuSU1raVhvNnlBUS9leGVj';

    private const SESSION_LAUNCH_KEY = 'monitoring_rup_launch_token';

    /**
     * Memeriksa apakah peran pengguna termasuk Full Administrator sistem.
     */
    public static function isFullAdmin(?array $roles = null): bool
    {
        $session         = session();
        $userRoles       = $roles ?? (array) ($session->get('roles') ?: []);
        $normalizedRoles = array_map(static fn ($r): string => strtolower(trim((string) $r)), $userRoles);

        return in_array('super_administrator', $normalizedRoles, true)
            || in_array('administrator', $normalizedRoles, true)
            || in_array('admin', $normalizedRoles, true);
    }

    /**
     * Memeriksa apakah pengguna aktif berwenang mengakses Monitoring RUP.
     */
    public static function canAccess(?int $userId = null, ?array $roles = null): bool
    {
        $session = session();
        $uid     = $userId ?? (int) ($session->get('user_id') ?: $session->get('id') ?: 0);
        if ($uid <= 0) {
            return false;
        }

        $db   = \Config\Database::connect();
        $user = $db->table('users')
            ->select('id, account_status')
            ->where('id', $uid)
            ->where('deleted_at IS NULL')
            ->get()
            ->getRowArray();

        if (! $user || ($user['account_status'] ?? '') !== 'active') {
            return false;
        }

        if (self::isFullAdmin($roles)) {
            return true;
        }

        // Isolasi ketat: PNS Pemprov Lampung aktif pada OPD Biro PBJ Setda Provinsi Lampung
        $asn = $db->table('asn_profiles')->where('user_id', $uid)->get()->getRowArray();
        if (! $asn) {
            return false;
        }

        if (strtolower(trim((string) ($asn['origin_type'] ?? ''))) !== 'pemprov_lampung') {
            return false;
        }

        if (strtolower(trim((string) ($asn['employment_status'] ?? ''))) !== 'pns') {
            return false;
        }

        if (empty($asn['organization_unit_id'])) {
            return false;
        }

        $opd = $db->table('organization_units')
            ->select('id, code, name, is_active')
            ->where('id', (int) $asn['organization_unit_id'])
            ->get()
            ->getRowArray();

        if (! $opd || (int) ($opd['is_active'] ?? 0) !== 1) {
            return false;
        }

        $opdCode = strtoupper(trim((string) ($opd['code'] ?? '')));
        $opdName = strtolower(trim((string) ($opd['name'] ?? '')));

        return $opdCode === self::BIRO_PBJ_CODE
            || $opdName === 'biro pengadaan barang dan jasa'
            || str_contains($opdName, 'biro pengadaan barang dan jasa');
    }

    public static function getAccessDeniedMessage(): string
    {
        return 'Akses ditolak: Fitur Monitoring RUP khusus bagi PNS OPD Biro Pengadaan Barang dan Jasa Sekretariat Daerah Provinsi Lampung.';
    }

    /**
     * Mengambil URL Apps Script hanya di sisi server saat gateway melakukan redirect terotorisasi.
     */
    public static function getScriptTargetUrl(): string
    {
        $envUrl = trim((string) env('MONITORING_RUP_SCRIPT_URL', ''));
        if ($envUrl !== '' && str_starts_with($envUrl, 'https://')) {
            return $envUrl;
        }

        $decoded = base64_decode(self::ENCODED_SCRIPT_ENDPOINT, true);
        return is_string($decoded) ? $decoded : '';
    }

    /**
     * Menerbitkan token sekali pakai jangka pendek untuk memuat iframe tanpa menaruh URL eksternal di DOM.
     */
    public static function issueLaunchToken(int $userId): string
    {
        $token = bin2hex(random_bytes(24));
        session()->set(self::SESSION_LAUNCH_KEY, [
            'token'      => $token,
            'user_id'    => $userId,
            'expires_at' => time() + 90,
        ]);

        return $token;
    }

    /**
     * Memvalidasi dan langsung menghanguskan token sekali pakai saat iframe meminta gateway.
     */
    public static function consumeLaunchToken(string $token, int $userId): bool
    {
        $payload = session()->get(self::SESSION_LAUNCH_KEY);
        session()->remove(self::SESSION_LAUNCH_KEY);

        if (! is_array($payload) || empty($payload['token'])) {
            return false;
        }

        if ((int) ($payload['user_id'] ?? 0) !== $userId) {
            return false;
        }

        if ((int) ($payload['expires_at'] ?? 0) < time()) {
            return false;
        }

        return hash_equals((string) $payload['token'], $token);
    }
}
