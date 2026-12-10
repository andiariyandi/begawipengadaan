<?php

namespace App\Services\Regulation;

use App\Models\Regulation\RegulationModel;
use App\Models\Regulation\RegulationVersionModel;
use App\Services\AuditService;

/**
 * Regulation service: orchestrates CRUD + workflow lifecycle.
 *
 * Workflow states (CLAUDE.md §20):
 *   draft → submitted → in_review → approved → published → archived
 *              └──────────→ revision_required → (back to) submitted
 *              └──────────→ rejected
 *
 * Every state change writes audit_logs AND workflow_transitions.
 * File upload goes through file_assets table (no direct filesystem paths).
 */
class RegulationService
{
    public const ALLOWED_WORKFLOW_STATUSES = [
        'draft', 'submitted', 'in_review', 'approved',
        'published', 'rejected', 'revision_required', 'archived',
    ];

    public const TRANSITION_RULES = [
        'draft'             => ['submitted', 'archived'],
        // Izinkan review, approve langsung, penolakan, permintaan revisi, atau arsip dari status submitted
        'submitted'         => ['in_review', 'approved', 'rejected', 'revision_required', 'archived'],
        'in_review'         => ['approved', 'rejected', 'revision_required'],
        'revision_required' => ['submitted', 'archived'],
        'approved'          => ['published', 'archived'],
        'published'         => ['archived'],
        'rejected'          => ['archived'],
        'archived'          => ['draft', 'published'],
    ];

    public const DOCUMENT_TYPES = [
        'perpres'      => 'Peraturan Presiden',
        'uu_pp'        => 'Undang-Undang / Perppu / PP',
        'perlem_lkpp'  => 'Peraturan LKPP',
        'permen'       => 'Peraturan Menteri / Lembaga Teknis',
        'perda'        => 'Peraturan Daerah Provinsi Lampung',
        'pergub'       => 'Peraturan Gubernur Lampung',
        'keputusan'    => 'Keputusan (Keppres / Kep. LKPP / Kepgub / Internal)',
        'surat_edaran' => 'Surat Edaran / Instruksi',
        'sop'          => 'Standar Operasional Prosedur (SOP)',
        'pedoman'      => 'Pedoman / Panduan Teknis / Juknis',
        'template'     => 'Standar / Template / Formulir / Contoh Dokumen',
        'putusan'      => 'Putusan Pengadilan / Putusan KPPU / Yurisprudensi',
        'hasil_audit'  => 'Hasil Audit / Evaluasi / Probity',
        'kajian_hukum' => 'Kajian Hukum / Pendapat Hukum',
        'peraturan'    => 'Peraturan Perundang-undangan Lainnya',
    ];

    public const DOCUMENT_NATURES = [
        'statutory'   => 'Peraturan Mengikat',
        'operational' => 'Kebijakan Internal / SOP',
        'technical'   => 'Pedoman / Standar / Template Kerja',
        'compliance'  => 'Pengawasan / Putusan / Kajian',
    ];

    public const OWNER_UNITS = [
        'pengelolaan_pbj'    => 'Bagian Pengelolaan Pengadaan Barang & Jasa',
        'lpse'               => 'Bagian Pengelolaan Layanan Pengadaan Secara Elektronik (LPSE)',
        'pembinaan_advokasi' => 'Bagian Pembinaan & Advokasi PBJ',
        'lintas_unit'        => 'Lintas Bagian / Sekretariat Biro PBJ',
        'eksternal'          => 'Penerbit Eksternal / Referensi Umum',
    ];

    public const APPLICATION_SCOPES = [
        'nasional'        => 'Nasional',
        'pemprov_lampung' => 'Pemerintah Provinsi Lampung',
        'internal_biro'   => 'Internal Biro PBJ Setda Lampung',
    ];

    public const ARCHIVE_LEGAL_STATUSES = [
        'revoked', 'dicabut', 'replaced', 'historical', 'superseded',
        'not_applicable', 'expired', 'kedaluwarsa',
    ];

    public const LEGAL_STATUSES = [
        'active'            => 'Berlaku',
        'amended'           => 'Telah Diubah',
        'revoked'           => 'Dicabut',
        'replaced'          => 'Diganti',
        'not_applicable'    => 'Tidak Berlaku',
        'not_yet_effective' => 'Belum Berlaku',
        'expired'           => 'Kedaluwarsa',
        'historical'        => 'Arsip / Historis',
        'under_review'      => 'Dalam Peninjauan',
    ];

    public const ADMIN_DOC_STATUSES = [
        'active'       => 'Aktif',
        'inactive'     => 'Tidak Aktif',
        'superseded'   => 'Digantikan Versi Baru',
        'under_review' => 'Dalam Peninjauan',
        'expired'      => 'Kedaluwarsa',
        'historical'   => 'Arsip',
    ];

    public const VERIFICATION_STATUSES = [
        'unverified'   => 'Perlu Verifikasi',
        'verified'     => 'Terverifikasi Resmi',
        'needs_review' => 'Perlu Tinjau Ulang',
        'broken_link'  => 'Tautan Sumber Bermasalah',
    ];

    public const RELATION_TYPES = [
        'amends'              => 'Mengubah',
        'amended_by'          => 'Diubah oleh',
        'revokes'             => 'Mencabut',
        'revoked_by'          => 'Dicabut oleh',
        'replaces'            => 'Menggantikan',
        'replaced_by'         => 'Digantikan oleh',
        'superseded_by'       => 'Digantikan oleh',
        'implements'          => 'Melaksanakan',
        'implemented_by'      => 'Dilaksanakan oleh',
        'legal_basis_for'     => 'Menjadi dasar hukum bagi',
        'based_on'            => 'Berdasarkan hukum dari',
        'technical_guide_for' => 'Menjadi pedoman teknis bagi',
        'guided_by'           => 'Berpedoman teknis pada',
        'transitional_of'     => 'Memiliki ketentuan peralihan untuk',
        'has_transitional'    => 'Diatur ketentuan peralihan oleh',
        'references'          => 'Terkait dengan / Merujuk',
        'referenced_by'       => 'Dirujuk / Terkait oleh',
        'supplements'         => 'Melengkapi',
        'supplemented_by'     => 'Dilengkapi oleh',
    ];

    public const CATEGORY_SLUG_ALIASES = [
        'undang-undang'             => 'landasan-hukum-nasional',
        'peraturan-presiden'        => 'regulasi-induk-pbj',
        'peraturan-lkpp'            => 'regulasi-teknis-lkpp',
        'peraturan-daerah-gubernur' => 'regulasi-pemprov-lampung',
        'keputusan-gubernur-lkpp'   => 'regulasi-pemprov-lampung',
        'surat-edaran'              => 'regulasi-teknis-lkpp',
        'standar-dokumen-pemilihan' => 'pedoman-standar-dokumen-teknis',
    ];

    public function __construct(
        private readonly RegulationModel $regulations = new RegulationModel(),
        private readonly RegulationVersionModel $versions = new RegulationVersionModel(),
        private readonly AuditService $audit = new AuditService(),
    ) {}

    // ---------- CRUD ----------

    public function create(array $data, ?int $actorId = null): int
    {
        $rawSlug                     = trim((string) ($data['slug'] ?? ''));
        $slugSource                  = $rawSlug !== '' ? $rawSlug : trim((string) (($data['document_number'] ?? '') . ' ' . ($data['title'] ?? '')));
        $data['slug']                = $this->generateSlug($slugSource !== '' ? $slugSource : (string) ($data['title'] ?? 'regulasi'));
        $data['workflow_status']     = $data['workflow_status'] ?? 'draft';
        $data['legal_status']        = $data['legal_status'] ?? 'active';
        $data['verification_status'] = $data['verification_status'] ?? 'unverified';
        $data['document_type']       = $data['document_type'] ?? 'peraturan';
        $data['document_nature']     = $data['document_nature'] ?? self::inferNatureFromType((string) $data['document_type']);
        $data['application_scope']   = $data['application_scope'] ?? 'pemprov_lampung';
        $data['visibility']          = $data['visibility'] ?? 'internal';
        $data['created_by']          = $actorId;
        $data['updated_by']          = $actorId;

        $id = (int) $this->regulations->insert($data, true);
        if ($id > 0 && empty($data['document_code'])) {
            $code = sprintf('REG-PBJ-%06d', $id);
            $this->regulations->update($id, ['document_code' => $code]);
        }
        $this->writeTransition('regulation', $id, null, $data['workflow_status'], 'regulation.create', $actorId, null, null, ['title' => $data['title']]);
        $this->audit->log($actorId, 'regulation.create', 'regulations', 'regulation', $id, ['title' => $data['title']]);
        self::invalidatePublicCache();
        return $id;
    }

    public static function inferNatureFromType(string $documentType): string
    {
        return match ($documentType) {
            'sop'                                   => 'operational',
            'pedoman', 'template'                   => 'technical',
            'putusan', 'hasil_audit', 'kajian_hukum'=> 'compliance',
            default                                 => 'statutory',
        };
    }

    public function verifyDocument(int $id, string $verificationStatus, ?string $notes = null, ?int $actorId = null): bool
    {
        $current = $this->regulations->find($id);
        if (! $current) {
            return false;
        }
        if (! array_key_exists($verificationStatus, self::VERIFICATION_STATUSES)) {
            $verificationStatus = 'verified';
        }
        $now = date('Y-m-d H:i:s');
        $ok  = (bool) $this->regulations->update($id, [
            'verification_status' => $verificationStatus,
            'verified_by'         => $actorId,
            'verified_at'         => $now,
            'verification_notes'  => $notes,
            'updated_by'          => $actorId,
        ]);
        if ($ok) {
            $this->writeTransition('regulation', $id, null, null, 'regulation.verify', $actorId, null, $notes, [
                'from_verif' => $current['verification_status'] ?? 'unverified',
                'to_verif'   => $verificationStatus,
            ]);
            $this->audit->log($actorId, 'regulation.verify', 'regulations', 'regulation', $id, [
                'from'  => $current['verification_status'] ?? 'unverified',
                'to'    => $verificationStatus,
                'notes' => $notes,
            ]);
            self::invalidatePublicCache();
        }
        return $ok;
    }

    /**
     * Validasi URL eksternal resmi (hanya http/https; opsional blokir IPv4/IPv6 privat/reserved via DNS).
     */
    public static function isSafeExternalUrl(?string $url, bool $resolveDns = false): bool
    {
        $u = trim((string) $url);
        if ($u === '' || ! filter_var($u, FILTER_VALIDATE_URL)) {
            return false;
        }
        $scheme = strtolower((string) (parse_url($u, PHP_URL_SCHEME) ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            return false;
        }
        $host = strtolower(trim((string) (parse_url($u, PHP_URL_HOST) ?? ''), '[]'));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            return false;
        }
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return (bool) filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }
        if ($resolveDns) {
            foreach (@gethostbynamel($host) ?: [] as $ip) {
                if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    return false;
                }
            }
            if (function_exists('dns_get_record')) {
                foreach (@dns_get_record($host, DNS_AAAA) ?: [] as $rec) {
                    $ip6 = (string) ($rec['ipv6'] ?? '');
                    if ($ip6 !== '' && ! filter_var($ip6, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                        return false;
                    }
                }
            }
        }
        return true;
    }

    public function syncAssetVisibility(int $regulationId, string $visibility): void
    {
        if (! in_array($visibility, ['public', 'internal', 'restricted'], true)) {
            return;
        }
        $db     = db_connect();
        $regRow = $this->regulations->find($regulationId);
        $isPub  = ($regRow['workflow_status'] ?? 'draft') === 'published' && empty($regRow['deleted_at']);
        $effectiveFileVis = $isPub ? $visibility : ($visibility === 'restricted' ? 'restricted' : 'internal');

        $fileIds = array_column(
            $db->table('regulation_versions')->select('file_id')->where('regulation_id', $regulationId)->get()->getResultArray(),
            'file_id'
        );
        if (! empty($regRow['consolidated_file_id'])) {
            $fileIds[] = (int) $regRow['consolidated_file_id'];
        }
        $fileIds = array_values(array_unique(array_filter(array_map('intval', $fileIds))));
        if (! empty($fileIds)) {
            $db->table('file_assets')
                ->whereIn('id', $fileIds)
                ->where('deleted_at', null)
                ->update(['visibility' => $effectiveFileVis, 'updated_at' => date('Y-m-d H:i:s')]);
        }
    }

    public function checkOfficialSourceLink(int $id, ?int $actorId = null): array
    {
        $current = $this->regulations->find($id);
        if (! $current) {
            return ['ok' => false, 'status' => 0, 'message' => 'Regulasi tidak ditemukan.'];
        }
        $url = trim((string) ($current['official_source_url'] ?? ''));
        if (! self::isSafeExternalUrl($url, true)) {
            return ['ok' => false, 'status' => 0, 'message' => 'URL sumber resmi harus berupa tautan http/https publik yang valid (jaringan privat/lokal dilarang).'];
        }

        $httpCode = 0;
        if (function_exists('curl_init')) {
            $protoMask = defined('CURLPROTO_HTTP') && defined('CURLPROTO_HTTPS') ? (CURLPROTO_HTTP | CURLPROTO_HTTPS) : null;
            $probe     = static function (string $targetUrl, bool $headOnly) use ($protoMask): int {
                $curr = $targetUrl;
                for ($hop = 0; $hop <= 3; $hop++) {
                    if (! RegulationService::isSafeExternalUrl($curr, true)) {
                        return 0;
                    }
                    $ch   = curl_init($curr);
                    $opts = [
                        CURLOPT_NOBODY         => $headOnly,
                        CURLOPT_HTTPGET        => ! $headOnly,
                        CURLOPT_FOLLOWLOCATION => false,
                        CURLOPT_TIMEOUT        => 6,
                        CURLOPT_CONNECTTIMEOUT => 4,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_HEADER         => true,
                        CURLOPT_SSL_VERIFYPEER => true,
                        CURLOPT_SSL_VERIFYHOST => 2,
                        CURLOPT_USERAGENT      => 'BegawiPengadaan-DIREL-Check/1.0',
                    ];
                    if (! $headOnly) {
                        $opts[CURLOPT_HTTPHEADER] = ['Range: bytes=0-0'];
                    }
                    if ($protoMask !== null) {
                        $opts[CURLOPT_PROTOCOLS] = $protoMask;
                    }
                    curl_setopt_array($ch, $opts);
                    $raw  = (string) curl_exec($ch);
                    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    $redir = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
                    curl_close($ch);

                    if ($code >= 300 && $code < 400 && $hop < 3) {
                        if ($redir === '' && preg_match('/^Location:\s*(.+)$/mi', $raw, $m)) {
                            $redir = trim($m[1]);
                        }
                        if ($redir !== '') {
                            if (str_starts_with($redir, '/')) {
                                $p = parse_url($curr);
                                $redir = ($p['scheme'] ?? 'https') . '://' . ($p['host'] ?? '') . (! empty($p['port']) ? ':' . $p['port'] : '') . $redir;
                            }
                            $curr = $redir;
                            continue;
                        }
                    }
                    return $code;
                }
                return 0;
            };

            $httpCode = $probe($url, true);
            if (in_array($httpCode, [0, 403, 405, 501], true)) {
                $getHttpCode = $probe($url, false);
                if ($getHttpCode > 0) {
                    $httpCode = $getHttpCode;
                }
            }
        }

        $now = date('Y-m-d H:i:s');
        $upd = [
            'source_checked_at'  => $now,
            'source_http_status' => $httpCode > 0 ? $httpCode : null,
        ];
        if (in_array($httpCode, [403, 405, 429], true)) {
            $upd['verification_status'] = 'needs_review';
        } elseif ($httpCode >= 400 || $httpCode === 0) {
            $upd['verification_status'] = 'broken_link';
        } elseif (($current['verification_status'] ?? '') === 'broken_link' && $httpCode >= 200 && $httpCode < 400) {
            $upd['verification_status'] = 'needs_review';
        }
        $this->regulations->update($id, $upd);
        $this->audit->log($actorId, 'regulation.source_check', 'regulations', 'regulation', $id, ['http_status' => $httpCode]);
        self::invalidatePublicCache();

        return [
            'ok'      => $httpCode >= 200 && $httpCode < 400,
            'status'  => $httpCode,
            'message' => $httpCode >= 200 && $httpCode < 400
                ? "Tautan sumber resmi merespons aktif (HTTP {$httpCode})."
                : ($httpCode > 0 ? "Tautan mengembalikan status HTTP {$httpCode}." : 'Gagal terhubung ke server sumber atau mengarah ke tujuan terlarang.'),
        ];
    }

    public function update(int $id, array $data, ?int $actorId = null): bool
    {
        $current = $this->regulations->find($id);
        if (! $current) {
            return false;
        }
        if (array_key_exists('document_type', $data) && empty($data['document_type'])) {
            $data['document_type'] = $current['document_type'] ?: 'peraturan';
        }
        if (array_key_exists('document_nature', $data) && empty($data['document_nature'])) {
            $data['document_nature'] = $current['document_nature'] ?: self::inferNatureFromType((string) ($data['document_type'] ?? $current['document_type'] ?? 'peraturan'));
        }
        if (array_key_exists('application_scope', $data) && empty($data['application_scope'])) {
            $data['application_scope'] = $current['application_scope'] ?: 'pemprov_lampung';
        }
        $data['updated_by'] = $actorId;
        $ok = (bool) $this->regulations->update($id, $data);
        if ($ok) {
            $this->audit->log($actorId, 'regulation.update', 'regulations', 'regulation', $id, array_keys($data));
            self::invalidatePublicCache();
        }
        return $ok;
    }

    public function delete(int $id, ?int $actorId = null): bool
    {
        $current = $this->regulations->find($id);
        if (! $current) {
            return false;
        }
        $now = date('Y-m-d H:i:s');
        $this->regulations->update($id, [
            'workflow_status' => 'archived',
            'archived_at'     => $current['archived_at'] ?? $now,
            'is_featured'     => 0,
            'carousel_order'  => null,
            'updated_by'      => $actorId,
        ]);
        // Soft delete — model uses useSoftDeletes=true.
        $ok = (bool) $this->regulations->delete($id);
        if ($ok) {
            $this->syncAssetVisibility($id, 'internal');
            $this->writeTransition('regulation', $id, $current['workflow_status'] ?? null, 'archived', 'regulation.delete', $actorId, null, null);
            $this->audit->log($actorId, 'regulation.delete', 'regulations', 'regulation', $id);
            self::invalidatePublicCache();
        }
        return $ok;
    }

    // ---------- Workflow transitions ----------

    public function submitReview(int $id, ?int $actorId = null, ?string $notes = null): bool
    {
        return $this->transition($id, 'submitted', 'regulation.submit', $actorId, $notes);
    }

    public function approve(int $id, ?int $actorId = null, ?string $notes = null): bool
    {
        $current = $this->regulations->find($id);
        if (! $current) {
            return false;
        }
        return $this->transition($id, 'approved', 'regulation.approve', $actorId, $notes, [
            'reviewed_by' => $actorId,
            'reviewed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function reject(int $id, string $reason, ?int $actorId = null): bool
    {
        if (trim($reason) === '') {
            throw new \InvalidArgumentException('Alasan penolakan wajib diisi.');
        }
        $current = $this->regulations->find($id);
        if (! $current) {
            return false;
        }
        return $this->transition($id, 'rejected', 'regulation.reject', $actorId, $reason, [
            'reviewed_by' => $actorId,
            'reviewed_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function requestRevision(int $id, string $note, ?int $actorId = null): bool
    {
        if (trim($note) === '') {
            throw new \InvalidArgumentException('Catatan revisi wajib diisi.');
        }
        return $this->transition($id, 'revision_required', 'regulation.revision', $actorId, $note);
    }

    public function publish(int $id, ?int $actorId = null): bool
    {
        $current = $this->regulations->find($id);
        if (! $current) {
            return false;
        }
        return $this->transition($id, 'published', 'regulation.publish', $actorId, null, [
            'published_by' => $actorId,
            'published_at' => date('Y-m-d H:i:s'),
        ]);
    }

    public function archive(int $id, ?int $actorId = null, ?string $notes = null): bool
    {
        $current = $this->regulations->find($id);
        if (! $current) {
            return false;
        }
        return $this->transition($id, 'archived', 'regulation.archive', $actorId, $notes, [
            'archived_at'      => date('Y-m-d H:i:s'),
            'is_featured'      => 0,
            'carousel_enabled' => 0,
            'carousel_order'   => null,
        ]);
    }

    public function restore(int $id, ?int $actorId = null, ?string $notes = null): bool
    {
        $current = $this->regulations->find($id);
        if (! $current) {
            return false;
        }
        return $this->transition($id, 'draft', 'regulation.restore', $actorId, $notes ?: 'Dikembalikan dari arsip ke draft', [
            'archived_at' => null,
        ]);
    }

    // ---------- Versions ----------

    public function addVersion(int $regulationId, int $fileAssetId, ?string $changelog, ?int $actorId = null): int
    {
        $nextNumber = $this->versions->latestVersionNumber($regulationId) + 1;
        $now = date('Y-m-d H:i:s');

        $ok = $this->versions->insert([
            'regulation_id'  => $regulationId,
            'version_number' => $nextNumber,
            'file_id'        => $fileAssetId,
            'changelog'      => $changelog,
            'is_current'     => 0,
            'uploaded_by'    => $actorId,
            'created_at'     => $now,
        ]);
        if (! $ok) {
            return 0;
        }
        $versionId = (int) $this->versions->insertID();

        if ($versionId > 0) {
            // Auto-set as current version (single most recent is current)
            $this->versions->setCurrent($regulationId, $versionId);
            $this->writeTransition('regulation', $regulationId, null, null, 'regulation.version.add', $actorId, null, $changelog, [
                'version_id'    => $versionId,
                'version_number' => $nextNumber,
                'file_id'       => $fileAssetId,
            ]);
            $this->audit->log($actorId, 'regulation.version.add', 'regulation_versions', 'regulation_version', $versionId, [
                'regulation_id' => $regulationId,
                'version_number' => $nextNumber,
            ]);
            self::invalidatePublicCache();
        }

        return $versionId;
    }

    public function setCurrentVersion(int $regulationId, int $versionId, ?int $actorId = null): bool
    {
        $ok = $this->versions->setCurrent($regulationId, $versionId);
        if ($ok) {
            $this->audit->log($actorId, 'regulation.version.set_current', 'regulation_versions', 'regulation_version', $versionId);
            self::invalidatePublicCache();
        }
        return $ok;
    }

    // ---------- Helpers ----------

    /**
     * Validate transition against TRANSITION_RULES and execute.
     */
    private function transition(int $id, string $toState, string $action, ?int $actorId, ?string $reason = null, array $extraUpdate = []): bool
    {
        if (! in_array($toState, self::ALLOWED_WORKFLOW_STATUSES, true)) {
            throw new \InvalidArgumentException("Status workflow tidak valid: {$toState}");
        }

        $current = $this->regulations->find($id);
        if (! $current) {
            return false;
        }

        $fromState = (string) ($current['workflow_status'] ?? 'draft');
        if (! in_array($toState, self::TRANSITION_RULES[$fromState] ?? [], true)) {
            throw new \InvalidArgumentException("Transisi {$fromState} → {$toState} tidak diizinkan.");
        }

        $update = ['workflow_status' => $toState] + $extraUpdate;
        $ok = (bool) $this->regulations->update($id, $update);

        if ($ok) {
            $this->writeTransition('regulation', $id, $fromState, $toState, $action, $actorId, $reason);
            $this->audit->log($actorId, $action, 'regulations', 'regulation', $id, [
                'from' => $fromState,
                'to'   => $toState,
            ]);
            self::invalidatePublicCache();
        }

        return $ok;
    }

    public static function cacheVersion(): int
    {
        try {
            $v = (int) (cache('reg_pub_cache_ver') ?: 0);
            if ($v <= 0) {
                $v = 1;
                cache()->save('reg_pub_cache_ver', $v, 86400);
            }
            return $v;
        } catch (\Throwable $e) {
            return 1;
        }
    }

    public static function invalidatePublicCache(): void
    {
        try {
            $next = ((int) (cache('reg_pub_cache_ver') ?: 1)) + 1;
            cache()->save('reg_pub_cache_ver', $next, 86400);
        } catch (\Throwable $e) {
            // Non-blocking cache invalidation
        }
    }

    public function recordWorkflowTransition(
        int $regulationId,
        ?string $fromState,
        string $toState,
        string $action,
        ?int $actorId,
        ?string $notes = null,
    ): void {
        $this->writeTransition('regulation', $regulationId, $fromState, $toState, $action, $actorId, null, $notes);
    }

    private function writeTransition(
        string $resourceType,
        int $resourceId,
        ?string $fromState,
        ?string $toState,
        string $action,
        ?int $actorId,
        ?string $reason,
        ?string $notes = null,
        ?array $metadata = null,
    ): void {
        try {
            // For non-transition events (e.g. version.add) both from_state and
            // to_state may be null. workflow_transitions.to_state is NOT NULL
            // so fall back to the current workflow_status, and if even that is
            // null, use a sentinel 'unknown' value.
            $resolvedTo = $toState ?? $fromState;
            if ($resolvedTo === null || $resolvedTo === '') {
                $row = $this->regulations->select('workflow_status')->find($resourceId);
                $resolvedTo = $row['workflow_status'] ?? 'unknown';
            }
            db_connect()->table('workflow_transitions')->insert([
                'resource_type' => $resourceType,
                'resource_id'   => $resourceId,
                'from_state'    => $fromState,
                'to_state'      => $resolvedTo,
                'action'        => $action,
                'actor_id'      => $actorId,
                'actor_type'    => 'user',
                'reason'        => $reason,
                'notes'         => $notes,
                'metadata'      => $metadata ? json_encode($metadata, JSON_THROW_ON_ERROR) : null,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('warning', '[Regulation] workflow_transitions insert failed: ' . $e->getMessage());
        }
    }

    public function makeUniqueSlug(string $source, ?int $ignoreId = null): string
    {
        return $this->generateSlug($source, $ignoreId);
    }

    private function generateSlug(string $title, ?int $ignoreId = null): string
    {
        $slug = strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        if (strlen($slug) > 140) {
            $slug = rtrim(substr($slug, 0, 140), '-');
        }
        if ($slug === '') {
            $slug = 'regulation-' . date('YmdHis');
        }
        // Ensure uniqueness
        $base = $slug;
        $i = 1;
        while (true) {
            $q = $this->regulations->withDeleted()->where('slug', $slug);
            if ($ignoreId !== null && $ignoreId > 0) {
                $q->where('id !=', $ignoreId);
            }
            if (! $q->first()) {
                break;
            }
            $slug = $base . '-' . (++$i);
        }
        return $slug;
    }

    /**
     * Resolve URL cover efektif dari kategori regulasi (`icon_file_id`).
     * Tetap memeriksa fallback legacy `cover_file_id` / `cover_image_path` hanya bila cover kategori kosong.
     */
    public static function resolveCategoryCoverUrl(array $row): ?string
    {
        if (! empty($row['category_cover_file_id'])) {
            return site_url('file/' . (int) $row['category_cover_file_id']);
        }
        if (! empty($row['icon_file_id'])) {
            return site_url('file/' . (int) $row['icon_file_id']);
        }
        if (! empty($row['cover_file_id'])) {
            return site_url('file/' . (int) $row['cover_file_id']);
        }
        if (! empty($row['cover_image_path'])) {
            return base_url(ltrim((string) $row['cover_image_path'], '/'));
        }
        return null;
    }

    /**
     * Periksa apakah taksonomi 01..09, 12 siklus PBJ, dan metadata kode regulasi pada server sudah ternormalisasi.
     *
     * @return array<string, int|bool>
     */
    public static function needsTaxonomyNormalization(): array
    {
        $db = db_connect();
        $missingCodes = 0;
        if ($db->fieldExists('code', 'regulation_categories')) {
            $activeCoded = (int) $db->table('regulation_categories')
                ->where('is_active', 1)
                ->whereIn('code', ['01', '02', '03', '04', '05', '06', '07', '08', '09'])
                ->countAllResults();
            $missingCodes = max(0, 9 - $activeCoded);
        } else {
            $missingCodes = 9;
        }

        $cycleCount    = (int) $db->table('procurement_stages')->where('is_active', 1)->whereIn('key', ['GOV', 'PLAN', 'PREP', 'SWAKELOLA', 'SELECT', 'EPURCHASE', 'CONTRACT', 'HANDOVER', 'AUDIT', 'ADVOCACY', 'LPSE', 'SPECIAL'])->countAllResults();
        $missingStages = max(0, 12 - $cycleCount);

        $missingRegMeta = 0;
        if ($db->fieldExists('document_code', 'regulations')) {
            $missingRegMeta = (int) $db->table('regulations')
                ->where('deleted_at', null)
                ->groupStart()
                    ->where('document_code', null)
                    ->orWhere('document_code', '')
                ->groupEnd()
                ->countAllResults();
        }

        $total = $missingCodes + $missingStages + $missingRegMeta;

        return [
            'needs_sync'       => $total > 0,
            'missing_codes'    => $missingCodes,
            'missing_stages'   => $missingStages,
            'missing_reg_meta' => $missingRegMeta,
            'total_issues'     => $total,
        ];
    }

    /**
     * Normalisasi taksonomi regulasi PBJ Lampung secara idempoten (aman dijalankan berulang kali di server):
     * - Menyelaraskan 9 kategori utama (01..09) dan migrasi aman dari kategori pecahan legacy
     * - Menyelaraskan 12 siklus PBJ (procurement_stages)
     * - Backfill document_code, document_type, nature, owner_unit, scope, dan verifikasi sumber resmi untuk kolom yang masih kosong
     * - Memastikan seluruh kategori memiliki cover PNG valid di server
     *
     * @return array<string, int>
     */
    /**
     * Normalisasi & selaraskan taksonomi kategori (01–09), 12 siklus PBJ, metadata dokumen eksisting,
     * serta (opsional) pembersihan & regenerasi cover kategori secara universal (1 cover/kategori).
     */
    public static function normalizeAndAlignTaxonomy(
        ?int $actorId = null,
        bool $regenerateCovers = false,
        bool $cleanPreviousCovers = false
    ): array {
        $db  = db_connect();
        $now = date('Y-m-d H:i:s');

        $targetCategories = [
            ['code' => '01', 'sort_order' => 1, 'slug' => 'landasan-hukum-nasional',          'legacy_slug' => 'undang-undang',              'name' => 'Landasan Hukum Nasional',                       'icon_class' => 'solar:scale-bold-duotone',              'is_archive_bucket' => 0, 'description' => 'Peraturan umum pemerintahan, keuangan negara/daerah, kewenangan pejabat, perbendaharaan, serta pengawasan.'],
            ['code' => '02', 'sort_order' => 2, 'slug' => 'regulasi-induk-pbj',               'legacy_slug' => 'peraturan-presiden',         'name' => 'Regulasi Induk & Kebijakan Nasional PBJ',       'icon_class' => 'solar:shield-check-bold-duotone',       'is_archive_bucket' => 0, 'description' => 'Regulasi payung dan kebijakan nasional (Perpres PBJ, Inpres PDN/UMK, KPBU) yang langsung mengatur PBJ Pemerintah.'],
            ['code' => '03', 'sort_order' => 3, 'slug' => 'regulasi-teknis-lkpp',             'legacy_slug' => 'peraturan-lkpp',             'name' => 'Regulasi Teknis LKPP',                          'icon_class' => 'solar:book-bookmark-bold-duotone',      'is_archive_bucket' => 0, 'description' => 'Peraturan LKPP (Perlem), Keputusan Kepala/Deputi LKPP, Surat Edaran LKPP, dan petunjuk teknis pengadaan.'],
            ['code' => '04', 'sort_order' => 4, 'slug' => 'regulasi-kementerian-lembaga',     'legacy_slug' => null,                         'name' => 'Regulasi Kementerian & Lembaga Teknis',         'icon_class' => 'solar:buildings-bold-duotone',          'is_archive_bucket' => 0, 'description' => 'Peraturan sektoral Kemenkeu, Kemendagri, KemenPU, Kemenperin, Kemenkes, Komdigi, Bappenas yang relevan dengan PBJ daerah.'],
            ['code' => '05', 'sort_order' => 5, 'slug' => 'regulasi-pemprov-lampung',         'legacy_slug' => 'peraturan-daerah-gubernur',  'name' => 'Regulasi Pemerintah Provinsi Lampung',          'icon_class' => 'solar:city-bold-duotone',               'is_archive_bucket' => 0, 'description' => 'Perda, Pergub, Kepgub, Instruksi/SE Gubernur & Sekda Lampung, serta Standar Harga Satuan (SSH/HSPK/ASB) daerah.'],
            ['code' => '06', 'sort_order' => 6, 'slug' => 'kebijakan-operasional-biro-pbj',   'legacy_slug' => null,                         'name' => 'Kebijakan Operasional Biro PBJ',                'icon_class' => 'solar:clipboard-check-bold-duotone',    'is_archive_bucket' => 0, 'description' => 'SOP internal Biro PBJ Setda Lampung, instruksi kerja, tata kelola layanan LPSE, pembinaan, dan surat tugas.'],
            ['code' => '07', 'sort_order' => 7, 'slug' => 'pedoman-standar-dokumen-teknis',   'legacy_slug' => 'standar-dokumen-pemilihan',  'name' => 'Pedoman, Standar & Dokumen Teknis',             'icon_class' => 'solar:folder-with-files-bold-duotone',  'is_archive_bucket' => 0, 'description' => 'Standar Dokumen Pemilihan (SDP), KAK, Spesifikasi, template kontrak SSUK/SSKK, formulir kerja, checklist & standar teknis.'],
            ['code' => '08', 'sort_order' => 8, 'slug' => 'pengawasan-kepatuhan-penyelesaian', 'legacy_slug' => null,                        'name' => 'Pengawasan, Kepatuhan & Penyelesaian Permasalahan', 'icon_class' => 'solar:verified-check-bold-duotone', 'is_archive_bucket' => 0, 'description' => 'Pedoman BPK/BPKP/APIP, pencegahan korupsi, persaingan usaha KPPU, probity audit, sanggah, dan putusan/kajian hukum.'],
            ['code' => '09', 'sort_order' => 9, 'slug' => 'arsip-regulasi-historis',          'legacy_slug' => null,                         'name' => 'Arsip Regulasi & Dokumen Historis',             'icon_class' => 'solar:archive-bold-duotone',            'is_archive_bucket' => 1, 'description' => 'Dokumentasi peraturan yang telah dicabut, diganti, atau berakhir masa berlakunya untuk penelusuran sejarah dan pemeriksaan.'],
        ];

        $catIdByCode = [];
        foreach ($targetCategories as $tc) {
            $row = $db->table('regulation_categories')->where('slug', $tc['slug'])->get()->getRowArray();
            if (! $row && ! empty($tc['legacy_slug'])) {
                $row = $db->table('regulation_categories')->where('slug', $tc['legacy_slug'])->get()->getRowArray();
            }

            $payload = [
                'code'              => $tc['code'],
                'sort_order'        => $tc['sort_order'],
                'slug'              => $tc['slug'],
                'name'              => $tc['name'],
                'icon_class'        => $tc['icon_class'],
                'is_archive_bucket' => $tc['is_archive_bucket'],
                'description'       => $tc['description'],
                'is_active'         => 1,
                'updated_at'        => $now,
            ];

            if ($row) {
                $db->table('regulation_categories')->where('id', (int) $row['id'])->update($payload);
                $catIdByCode[$tc['code']] = (int) $row['id'];
            } else {
                $payload['created_at'] = $now;
                $db->table('regulation_categories')->insert($payload);
                $catIdByCode[$tc['code']] = (int) $db->insertID();
            }
        }

        // Migrasikan kategori pecahan lama (jika masih aktif) ke rumah utamanya tanpa menghapus regulasi
        if (! empty($catIdByCode['03'])) {
            $seCat = $db->table('regulation_categories')->where('slug', 'surat-edaran')->where('is_active', 1)->get()->getRowArray();
            if ($seCat) {
                $db->table('regulations')
                    ->where('category_id', (int) $seCat['id'])
                    ->update(['category_id' => $catIdByCode['03'], 'document_type' => 'surat_edaran', 'updated_at' => $now]);
                $db->table('regulation_categories')->where('id', (int) $seCat['id'])->update(['is_active' => 0, 'sort_order' => 99, 'updated_at' => $now]);
            }
        }
        $kepCat = $db->table('regulation_categories')->where('slug', 'keputusan-gubernur-lkpp')->where('is_active', 1)->get()->getRowArray();
        if ($kepCat) {
            if (! empty($catIdByCode['05'])) {
                $db->table('regulations')
                    ->where('category_id', (int) $kepCat['id'])
                    ->update(['category_id' => $catIdByCode['05'], 'document_type' => 'keputusan', 'updated_at' => $now]);
            }
            $db->table('regulation_categories')->where('id', (int) $kepCat['id'])->update(['is_active' => 0, 'sort_order' => 98, 'updated_at' => $now]);
        }

        // 12 Siklus PBJ (procurement_stages)
        $cycles = [
            ['key' => 'GOV',       'sort_order' => 1,  'name' => 'Kebijakan, Kelembagaan & Tata Kelola PBJ', 'description' => 'Organisasi, tugas fungsi UKPBJ, SDM & kompetensi PBJ, kewenangan pejabat, serta tata kelola kelembagaan.'],
            ['key' => 'PLAN',      'sort_order' => 2,  'name' => 'Perencanaan Pengadaan',                    'description' => 'Identifikasi kebutuhan, penyusunan rencana, konsolidasi, pemaketan, dan penyusunan RUP (SiRUP).'],
            ['key' => 'PREP',      'sort_order' => 3,  'name' => 'Persiapan Pengadaan',                      'description' => 'Penyusunan Spesifikasi Teknis/KAK, Harga Perkiraan Sendiri (HPS), rancangan kontrak, dan metode pengadaan.'],
            ['key' => 'SWAKELOLA', 'sort_order' => 4,  'name' => 'Persiapan & Pelaksanaan Swakelola',        'description' => 'Penetapan tipe swakelola (Tipe I–IV), tim penyelenggara, rencana kegiatan, dan serah terima swakelola.'],
            ['key' => 'SELECT',    'sort_order' => 5,  'name' => 'Pemilihan Penyedia',                       'description' => 'Pengadaan Langsung, Penunjukan Langsung, Tender, Tender Cepat, Seleksi, dan evaluasi penawaran.'],
            ['key' => 'EPURCHASE', 'sort_order' => 6,  'name' => 'E-Purchasing & Katalog Elektronik',        'description' => 'Katalog elektronik, toko daring, negosiasi harga, mini kompetisi, dan transaksi elektronik.'],
            ['key' => 'CONTRACT',  'sort_order' => 7,  'name' => 'Pengelolaan Kontrak',                      'description' => 'SPPBJ, penandatanganan kontrak, jaminan, pembayaran, adendum, denda, dan pemutusan kontrak.'],
            ['key' => 'HANDOVER',  'sort_order' => 8,  'name' => 'Pelaksanaan, Pemeriksaan & Serah Terima',  'description' => 'Pengendalian mutu, pengujian hasil pekerjaan, BAST, pembayaran akhir, dan evaluasi kinerja penyedia.'],
            ['key' => 'AUDIT',     'sort_order' => 9,  'name' => 'Pengawasan, Pengaduan & Evaluasi',         'description' => 'Audit APIP/BPK/BPKP, probity audit, pengendalian risiko, penanganan sanggah/pengaduan, dan penilaian kinerja.'],
            ['key' => 'ADVOCACY',  'sort_order' => 10, 'name' => 'Pembinaan, Advokasi & Konsultasi',         'description' => 'Bimbingan teknis, konsultasi regulasi, pendampingan OPD, advokasi permasalahan kontrak, dan peningkatan kompetensi.'],
            ['key' => 'LPSE',      'sort_order' => 11, 'name' => 'Layanan Pengadaan Secara Elektronik',      'description' => 'Tata kelola SPSE, layanan pengguna LPSE, keamanan informasi, integrasi data, dan dukungan teknis sistem.'],
            ['key' => 'SPECIAL',   'sort_order' => 12, 'name' => 'Pengadaan Khusus',                         'description' => 'Pengadaan darurat bencana, pinjaman/hibah luar negeri (PHLN), KPBU, pengadaan desa, dan rezim khusus lainnya.'],
        ];
        foreach ($cycles as $cy) {
            $ex = $db->table('procurement_stages')->where('key', $cy['key'])->get()->getRowArray();
            $p  = [
                'key'         => $cy['key'],
                'name'        => $cy['name'],
                'description' => $cy['description'],
                'sort_order'  => $cy['sort_order'],
                'is_active'   => 1,
                'updated_at'  => $now,
            ];
            if ($ex) {
                $db->table('procurement_stages')->where('id', (int) $ex['id'])->update($p);
            } else {
                $p['created_at'] = $now;
                $db->table('procurement_stages')->insert($p);
            }
        }

        // Backfill metadata yang masih kosong pada regulasi eksisting (tidak menimpa pengisian manual admin)
        $existingRegs = $db->table('regulations')->where('deleted_at', null)->get()->getResultArray();
        $verifierId   = $actorId ?: null;
        if (! $verifierId) {
            $adminUser  = $db->table('users')->orderBy('id', 'ASC')->get()->getRowArray();
            $verifierId = $adminUser ? (int) $adminUser['id'] : null;
        }

        $regsUpdated = 0;
        foreach ($existingRegs as $reg) {
            $rid   = (int) $reg['id'];
            $docNo = (string) ($reg['document_number'] ?? '');
            $upd   = [];

            if (empty($reg['document_code'])) {
                $upd['document_code'] = sprintf('REG-PBJ-%06d', $rid);
            }

            $docType = 'peraturan';
            $scope   = 'nasional';
            $unit    = 'pengelolaan_pbj';
            $subcat  = null;

            if (stripos($docNo, 'Perpres') !== false) {
                $docType = 'perpres';
                $subcat  = 'Peraturan Presiden PBJ';
            } elseif (stripos($docNo, 'UU ') !== false || stripos($docNo, 'Undang-Undang') !== false) {
                $docType = 'uu_pp';
                $subcat  = 'Keuangan & Perbendaharaan Negara';
                $unit    = 'lintas_unit';
            } elseif (stripos($docNo, 'Surat Edaran') !== false) {
                $docType = 'surat_edaran';
                $subcat  = 'Surat Edaran LKPP';
            } elseif (stripos($docNo, 'Peraturan LKPP') !== false) {
                $docType = 'perlem_lkpp';
                if (stripos((string) $reg['title'], 'Katalog') !== false || stripos((string) $reg['title'], 'Toko Daring') !== false) {
                    $subcat = 'E-Purchasing & Katalog Elektronik';
                } elseif (stripos((string) $reg['title'], 'Swakelola') !== false) {
                    $subcat = 'Swakelola';
                } elseif (stripos((string) $reg['title'], 'Pengadaan Melalui Penyedia') !== false) {
                    $subcat = 'Persiapan & Pemilihan Penyedia';
                } elseif (stripos((string) $reg['title'], 'Pembinaan') !== false) {
                    $subcat = 'Pembinaan SDM & Kelembagaan';
                    $unit   = 'pembinaan_advokasi';
                }
            } elseif (stripos($docNo, 'Pergub Lampung') !== false) {
                $docType = 'pergub';
                $scope   = 'pemprov_lampung';
                $subcat  = 'Peraturan Gubernur Lampung';
            }

            if (($reg['legal_status'] ?? '') === 'revoked' && ! empty($catIdByCode['09']) && (int) ($reg['category_id'] ?? 0) !== $catIdByCode['09']) {
                $upd['category_id'] = $catIdByCode['09'];
                $subcat             = $subcat ?: 'Regulasi Dicabut';
            }

            if (empty($reg['document_type']) || $reg['document_type'] === 'peraturan') {
                if ($docType !== 'peraturan' || empty($reg['document_type'])) {
                    $upd['document_type']   = $docType;
                    $upd['document_nature'] = self::inferNatureFromType($docType);
                }
            }
            if (empty($reg['document_nature'])) {
                $upd['document_nature'] = self::inferNatureFromType((string) ($upd['document_type'] ?? $reg['document_type'] ?? $docType));
            }
            if (empty($reg['application_scope'])) {
                $upd['application_scope'] = $scope;
            }
            if (empty($reg['owner_unit'])) {
                $upd['owner_unit'] = $unit;
            }
            if ($subcat !== null && empty($reg['subcategory'])) {
                $upd['subcategory'] = $subcat;
            }
            if (empty($reg['issuer_name'])) {
                $upd['issuer_name'] = 'Instansi Pemerintah';
            }

            if (! empty($upd)) {
                $upd['updated_at'] = $now;
                $db->table('regulations')->where('id', $rid)->update($upd);
                $regsUpdated++;
            }
        }

        $coversGenerated = self::ensureCategoryCovers($verifierId, $regenerateCovers || $cleanPreviousCovers, $cleanPreviousCovers);
        self::invalidatePublicCache();

        return [
            'categories_aligned'  => count($targetCategories),
            'stages_aligned'      => count($cycles),
            'regulations_updated' => $regsUpdated,
            'covers_generated'    => $coversGenerated,
        ];
    }

    /**
     * Hasilkan & tautkan cover PNG tematik ringan (800x450 / 16:9, reuse tunggal per kategori)
     * untuk kategori regulasi DIREL PBJ Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung.
     * Memanfaatkan kolom eksisting `regulation_categories.icon_file_id` + `file_assets` (Zero Schema-Drift).
     */
    public static function ensureCategoryCovers(?int $actorId = null, bool $force = false, bool $cleanPrevious = false): int
    {
        $db   = db_connect();
        $cats = $db->table('regulation_categories')->get()->getResultArray();
        if (empty($cats)) {
            return 0;
        }

        $uploadDir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'regulations' . DIRECTORY_SEPARATOR . 'categories';
        if (! is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $now = date('Y-m-d H:i:s');

        if ($cleanPrevious) {
            // 1. Hapus seluruh file PNG cover kategori lama di disk agar tidak ada sisa desain/font lama
            $oldFiles = @glob($uploadDir . DIRECTORY_SEPARATOR . '*.png');
            if (is_array($oldFiles)) {
                foreach ($oldFiles as $oldFile) {
                    if (is_file($oldFile)) {
                        @unlink($oldFile);
                    }
                }
            }

            // 2. Lepas icon_file_id kategori nonaktif & tandai deleted semua asset icon yatim/nonaktif
            $activeCatIds = [];
            foreach ($cats as $c) {
                if ((int) ($c['is_active'] ?? 1) === 1) {
                    $activeCatIds[] = (int) $c['id'];
                }
            }

            $db->table('regulation_categories')
                ->where('is_active', 0)
                ->update(['icon_file_id' => null, 'updated_at' => $now]);

            $oldIconAssets = $db->table('file_assets')
                ->where('resource_type', 'regulation_category_icon')
                ->where('deleted_at', null)
                ->get()->getResultArray();
            foreach ($oldIconAssets as $oa) {
                $resId = (int) ($oa['resource_id'] ?? 0);
                if (! in_array($resId, $activeCatIds, true)) {
                    $db->table('file_assets')->where('id', (int) $oa['id'])->update([
                        'lifecycle_status' => 'deleted',
                        'deleted_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                }
            }

            // 3. Pastikan regulasi menggunakan konsep universal (reuse cover kategori, tanpa cover duplikat per item)
            if ($db->fieldExists('cover_file_id', 'regulations')) {
                $db->table('regulations')
                    ->where('cover_file_id !=', null)
                    ->update(['cover_file_id' => null, 'updated_at' => $now]);
            }
            if ($db->fieldExists('cover_image_path', 'regulations')) {
                $db->table('regulations')
                    ->groupStart()->where('cover_image_path !=', null)->where('cover_image_path !=', '')->groupEnd()
                    ->update(['cover_image_path' => null, 'updated_at' => $now]);
            }
        }

        $themes = [
            // 9 Kategori Utama Sistem Pengelolaan Regulasi PBJ Lampung (DIREL PBJ)
            'landasan-hukum-nasional'           => ['badge' => '01 · HUKUM',     'sub' => 'LANDASAN HUKUM NASIONAL',        'icon' => 'solar:scale-bold-duotone',              'motif' => 'scales',        'bg1' => [110, 22, 30],  'bg2' => [175, 29, 38],  'accent' => [254, 215, 170]],
            'regulasi-induk-pbj'                => ['badge' => '02 · INDUK PBJ', 'sub' => 'REGULASI INDUK NASIONAL PBJ',    'icon' => 'solar:shield-check-bold-duotone',       'motif' => 'shield',        'bg1' => [8, 42, 88],    'bg2' => [16, 88, 162],  'accent' => [186, 230, 253]],
            'regulasi-teknis-lkpp'              => ['badge' => '03 · LKPP',      'sub' => 'REGULASI TEKNIS LKPP',           'icon' => 'solar:book-bookmark-bold-duotone',      'motif' => 'gear_book',     'bg1' => [7, 89, 133],   'bg2' => [14, 145, 204], 'accent' => [186, 230, 253]],
            'regulasi-kementerian-lembaga'      => ['badge' => '04 · SEKTORAL',  'sub' => 'KEMENTERIAN & LEMBAGA TEKNIS',   'icon' => 'solar:buildings-bold-duotone',          'motif' => 'buildings',     'bg1' => [55, 48, 163],  'bg2' => [91, 88, 220],  'accent' => [224, 231, 255]],
            'regulasi-pemprov-lampung'          => ['badge' => '05 · LAMPUNG',   'sub' => 'PRODUK HUKUM PEMPROV LAMPUNG',   'icon' => 'solar:city-bold-duotone',               'motif' => 'siger_lampung', 'bg1' => [6, 78, 59],    'bg2' => [13, 148, 108], 'accent' => [253, 230, 138]],
            'kebijakan-operasional-biro-pbj'    => ['badge' => '06 · BIRO PBJ',  'sub' => 'KEBIJAKAN OPERASIONAL INTERNAL', 'icon' => 'solar:clipboard-check-bold-duotone',    'motif' => 'clipboard',     'bg1' => [76, 29, 149],  'bg2' => [118, 56, 219], 'accent' => [233, 213, 255]],
            'pedoman-standar-dokumen-teknis'    => ['badge' => '07 · TEKNIS',    'sub' => 'PEDOMAN & DOKUMEN TEKNIS PBJ',   'icon' => 'solar:folder-with-files-bold-duotone',  'motif' => 'blueprint',     'bg1' => [15, 23, 42],   'bg2' => [46, 61, 84],   'accent' => [203, 213, 225]],
            'pengawasan-kepatuhan-penyelesaian' => ['badge' => '08 · KEPATUHAN', 'sub' => 'PENGAWASAN & PENYELESAIAN',      'icon' => 'solar:verified-check-bold-duotone',     'motif' => 'audit_lens',    'bg1' => [124, 52, 12],  'bg2' => [194, 98, 14],  'accent' => [254, 240, 138]],
            'arsip-regulasi-historis'           => ['badge' => '09 · ARSIP',     'sub' => 'ARSIP & DOKUMEN HISTORIS',       'icon' => 'solar:archive-bold-duotone',            'motif' => 'archive',       'bg1' => [45, 55, 72],   'bg2' => [92, 103, 120], 'accent' => [226, 232, 240]],
            // Alias slug legacy
            'undang-undang'                     => ['badge' => '01 · HUKUM',     'sub' => 'LANDASAN HUKUM TERTINGGI',       'icon' => 'solar:scale-bold-duotone',              'motif' => 'scales',        'bg1' => [110, 22, 30],  'bg2' => [175, 29, 38],  'accent' => [254, 215, 170]],
            'peraturan-presiden'                => ['badge' => '02 · PERPRES',   'sub' => 'PAYUNG REGULASI PBJ NASIONAL',   'icon' => 'solar:shield-check-bold-duotone',       'motif' => 'shield',        'bg1' => [8, 42, 88],    'bg2' => [16, 88, 162],  'accent' => [186, 230, 253]],
            'peraturan-lkpp'                    => ['badge' => '03 · PERLKPP',   'sub' => 'PEDOMAN TEKNIS OPERASIONAL',     'icon' => 'solar:book-bookmark-bold-duotone',      'motif' => 'gear_book',     'bg1' => [7, 89, 133],   'bg2' => [14, 145, 204], 'accent' => [186, 230, 253]],
            'peraturan-daerah-gubernur'         => ['badge' => '05 · PERDA/GUB', 'sub' => 'REGULASI DAERAH LAMPUNG',        'icon' => 'solar:city-bold-duotone',               'motif' => 'siger_lampung', 'bg1' => [6, 78, 59],    'bg2' => [13, 148, 108], 'accent' => [253, 230, 138]],
            'keputusan-gubernur-lkpp'           => ['badge' => 'KEP/SK',         'sub' => 'PENETAPAN RESMI KEBIJAKAN',      'icon' => 'solar:diploma-verified-bold-duotone',   'motif' => 'clipboard',     'bg1' => [76, 29, 149],  'bg2' => [118, 56, 219], 'accent' => [233, 213, 255]],
            'surat-edaran'                      => ['badge' => 'SE PBJ',         'sub' => 'INSTRUKSI & MITIGASI AUDIT',     'icon' => 'solar:document-text-bold-duotone',      'motif' => 'blueprint',     'bg1' => [124, 52, 12],  'bg2' => [194, 98, 14],  'accent' => [254, 240, 138]],
            'standar-dokumen-pemilihan'         => ['badge' => '07 · SDP',       'sub' => 'MODEL DOKUMEN PEMILIHAN',        'icon' => 'solar:folder-with-files-bold-duotone',  'motif' => 'blueprint',     'bg1' => [15, 23, 42],   'bg2' => [46, 61, 84],   'accent' => [203, 213, 225]],
        ];
        $defaultTheme = ['badge' => 'DIREL PBJ', 'sub' => 'DOKUMEN HUKUM PBJ', 'icon' => 'solar:document-outline', 'motif' => 'scales', 'bg1' => [12, 54, 108], 'bg2' => [26, 92, 168], 'accent' => [191, 219, 254]];

        $updated = 0;

        foreach ($cats as $cat) {
            if ((int) ($cat['is_active'] ?? 1) !== 1) {
                continue;
            }
            $catId    = (int) $cat['id'];
            $slug     = (string) ($cat['slug'] ?? 'kategori-' . $catId);
            $theme    = self::resolveCategoryTheme($slug, (string) ($cat['name'] ?? ''), $themes, $defaultTheme);
            $existingAsset = null;
            $hasValid      = false;

            if (! empty($cat['icon_file_id'])) {
                $existingAsset = $db->table('file_assets')
                    ->where('id', (int) $cat['icon_file_id'])
                    ->where('deleted_at', null)
                    ->get()->getRowArray();
                if (! $force && $existingAsset && ! empty($existingAsset['path'])) {
                    $phys = WRITEPATH . str_replace('/', DIRECTORY_SEPARATOR, ltrim((string) $existingAsset['path'], '/'));
                    $hasValid = is_file($phys);
                }
            }

            if ($hasValid) {
                if (($cat['icon_class'] ?? '') === 'solar:document-outline' && $theme['icon'] !== 'solar:document-outline') {
                    $db->table('regulation_categories')->where('id', $catId)->update(['icon_class' => $theme['icon'], 'updated_at' => $now]);
                }
                continue;
            }

            if (! extension_loaded('gd')) {
                continue;
            }

            $fileName = 'cat_cover_' . preg_replace('/[^a-z0-9\-_]/', '_', $slug) . '.png';
            $fullPath = $uploadDir . DIRECTORY_SEPARATOR . $fileName;
            if (! self::renderCategoryCoverPng($fullPath, (string) ($cat['name'] ?? 'Regulasi PBJ'), $theme)) {
                continue;
            }

            $relPath   = 'uploads/regulations/categories/' . $fileName;
            $sizeBytes = (int) (@filesize($fullPath) ?: 0);

            // Reuse tunggal baris file_assets kategori jika path identik (menghindari duplikat aset saat regenerasi)
            if ($existingAsset && ($existingAsset['path'] ?? '') === $relPath) {
                $fileId = (int) $existingAsset['id'];
                $db->table('file_assets')->where('id', $fileId)->update([
                    'size_bytes'       => $sizeBytes,
                    'mime_type'        => 'image/png',
                    'extension'        => 'png',
                    'lifecycle_status' => 'available',
                    'updated_at'       => $now,
                ]);
            } else {
                $db->table('file_assets')->insert([
                    'disk'             => 'local',
                    'path'             => $relPath,
                    'original_name'    => $fileName,
                    'stored_name'      => $fileName,
                    'extension'        => 'png',
                    'mime_type'        => 'image/png',
                    'size_bytes'       => $sizeBytes,
                    'visibility'       => 'public',
                    'lifecycle_status' => 'available',
                    'resource_type'    => 'regulation_category_icon',
                    'resource_id'      => $catId,
                    'uploaded_by'      => $actorId ?: null,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
                $fileId = (int) $db->insertID();

                $oldIconId = (int) ($cat['icon_file_id'] ?? 0);
                if ($oldIconId > 0 && $oldIconId !== $fileId) {
                    $db->table('file_assets')->where('id', $oldIconId)->update([
                        'lifecycle_status' => 'deleted',
                        'deleted_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                }
            }

            $upd = ['icon_file_id' => $fileId, 'updated_at' => $now];
            if (empty($cat['icon_class']) || $cat['icon_class'] === 'solar:document-outline') {
                $upd['icon_class'] = $theme['icon'];
            }
            $db->table('regulation_categories')->where('id', $catId)->update($upd);
            $updated++;
        }

        return $updated;
    }

    /**
     * Render banner PNG ringan 800x450 (rasio 16:9) dengan supersampling 2x,
     * identitas Biro PBJ Setda Provinsi Lampung, DIREL PBJ, dan emblem tematik per kategori.
     *
     * @param array<string, mixed> $theme
     */
    private static function renderCategoryCoverPng(string $targetPath, string $categoryName, array $theme): bool
    {
        $wOut = 800;
        $hOut = 450;
        $w    = 1600;
        $h    = 900;
        $im   = @imagecreatetruecolor($w, $h);
        if (! $im) {
            return false;
        }
        imagealphablending($im, true);
        imagesavealpha($im, true);

        [$r1, $g1, $b1] = $theme['bg1'];
        [$r2, $g2, $b2] = $theme['bg2'];
        [$ar, $ag, $ab] = $theme['accent'];

        // 1. Gradien utama halus atas-bawah dengan aksen diagonal lembut
        for ($y = 0; $y < $h; $y++) {
            $t   = $y / max(1, $h - 1);
            $r   = (int) round($r1 + ($r2 - $r1) * $t);
            $g   = (int) round($g1 + ($g2 - $g1) * $t);
            $b   = (int) round($b1 + ($b2 - $b1) * $t);
            $col = imagecolorallocate($im, $r, $g, $b);
            imageline($im, 0, $y, $w, $y, $col);
        }

        // 2. Elemen geometris arsitektural & garis security tipis pada latar belakang
        $orbGlow  = imagecolorallocatealpha($im, 255, 255, 255, 118);
        $orbAcc   = imagecolorallocatealpha($im, $ar, $ag, $ab, 114);
        $gridDot  = imagecolorallocatealpha($im, $ar, $ag, $ab, 102);
        $ringSoft = imagecolorallocatealpha($im, 255, 255, 255, 112);

        imagefilledellipse($im, 1290, 410, 760, 760, $orbGlow);
        imagefilledellipse($im, 1440, 120, 440, 440, $orbAcc);
        imagefilledellipse($im, 160, 820, 420, 420, $orbAcc);

        imagesetthickness($im, 2);
        imagearc($im, 1290, 410, 620, 620, 0, 360, $ringSoft);
        imagearc($im, 1290, 410, 500, 500, 0, 360, $ringSoft);

        // Matriks titik arsitektural di sisi kanan atas dan bawah
        for ($gx = 980; $gx <= 1520; $gx += 42) {
            for ($gy = 70; $gy <= 220; $gy += 42) {
                imagefilledellipse($im, $gx, $gy, 5, 5, $gridDot);
            }
        }

        // 3. Panel Emblem Tematik di Sisi Kanan (Rounded Card + Emblem Unik Kategori)
        $cardBg     = imagecolorallocatealpha($im, 15, 23, 42, 92);
        $cardBorder = imagecolorallocatealpha($im, $ar, $ag, $ab, 80);
        self::drawRoundedRect($im, 1040, 180, 1500, 670, 44, $cardBg);
        self::drawRoundedRectBorder($im, 1040, 180, 1500, 670, 44, $cardBorder, 3);
        self::drawCategoryMotif($im, (string) ($theme['motif'] ?? 'scales'), 1270, 425, $theme['accent']);

        // 4. Palet Warna Teks & Aksen Emas Lampung
        $white    = imagecolorallocate($im, 255, 255, 255);
        $softText = imagecolorallocatealpha($im, 255, 255, 255, 22);
        $accent   = imagecolorallocate($im, $ar, $ag, $ab);
        $gold     = imagecolorallocate($im, 245, 180, 40);
        $pillBg   = imagecolorallocatealpha($im, 10, 22, 44, 68);
        $footerBg = imagecolorallocatealpha($im, 6, 18, 38, 64);

        // 5. Header Instansi Resmi di Kiri Atas
        imagefilledrectangle($im, 96, 86, 108, 158, $gold);

        // Prioritaskan font TTF bawaan repositori (public/assets/main/fonts/) agar hasil identik antara lokal & server deploy,
        // lalu lanjut ke font vendor/ dan font OS apabila diperlukan.
        $publicFonts  = (defined('FCPATH') ? rtrim(FCPATH, '/\\') : rtrim(ROOTPATH, '/\\') . '/public') . '/assets/main/fonts/';
        $vendorDompdf = rtrim(ROOTPATH, '/\\') . '/vendor/dompdf/dompdf/lib/fonts/';
        $vendorQrFont = rtrim(ROOTPATH, '/\\') . '/vendor/endroid/qr-code/assets/open_sans.ttf';

        $fontPaths = [
            $publicFonts . 'direl-sans-bold.ttf',
            $publicFonts . 'direl-sans.ttf',
            $vendorDompdf . 'DejaVuSans-Bold.ttf',
            $vendorDompdf . 'DejaVuSans.ttf',
            $vendorQrFont,
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            'C:/Windows/Fonts/segoeuib.ttf',
            'C:/Windows/Fonts/arialbd.ttf',
            'C:/Windows/Fonts/calibrib.ttf',
        ];
        $fontRegPaths = [
            $publicFonts . 'direl-sans.ttf',
            $publicFonts . 'direl-sans-bold.ttf',
            $vendorDompdf . 'DejaVuSans.ttf',
            $vendorQrFont,
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
            'C:/Windows/Fonts/segoeui.ttf',
            'C:/Windows/Fonts/arial.ttf',
        ];

        $canTtf   = function_exists('imagettftext') && function_exists('imagettfbbox');
        $fontBold = null;
        if ($canTtf) {
            foreach ($fontPaths as $fp) {
                if (is_file($fp) && @imagettfbbox(18, 0, $fp, 'PBJ') !== false) {
                    $fontBold = $fp;
                    break;
                }
            }
        }
        $fontReg = $fontBold;
        if ($canTtf) {
            foreach ($fontRegPaths as $fp) {
                if (is_file($fp) && @imagettfbbox(18, 0, $fp, 'PBJ') !== false) {
                    $fontReg = $fp;
                    break;
                }
            }
        }

        $badgeTxt = (string) ($theme['badge'] ?? 'DIREL PBJ');
        $subTxt   = (string) ($theme['sub'] ?? 'DOKUMEN HUKUM PBJ');
        $lines    = explode("\n", wordwrap(trim($categoryName), 22, "\n"));
        $lines    = array_slice($lines, 0, 3);

        $pillRight = 340;
        if ($fontBold !== null) {
            $bbox = @imagettfbbox(21, 0, $fontBold, $badgeTxt);
            if (is_array($bbox)) {
                $txtW      = abs((int) ($bbox[2] - $bbox[0]));
                $pillRight = max(240, min(920, 96 + $txtW + 58));
            }
        } else {
            $approxBadge = self::sanitizeBitmapAscii($badgeTxt);
            $approxW     = (int) round(strlen($approxBadge) * (imagefontwidth(5) + 1) * 2.7);
            $pillRight   = max(260, min(920, 96 + $approxW + 56));
        }
        self::drawRoundedRect($im, 96, 206, $pillRight, 274, 22, $pillBg);
        self::drawRoundedRectBorder($im, 96, 206, $pillRight, 274, 22, $cardBorder, 2);

        // 6. Footer DIREL PBJ (Pita Instansi Bawah)
        imagefilledrectangle($im, 0, 788, $w, $h, $footerBg);
        imagefilledrectangle($im, 0, 788, $w, 792, $gold);

        if ($fontBold !== null) {
            @imagettftext($im, 21, 0, 128, 114, $white, $fontBold, 'BIRO PENGADAAN BARANG DAN JASA');
            @imagettftext($im, 17, 0, 128, 149, $accent, $fontReg ?? $fontBold, 'SEKRETARIAT DAERAH PROVINSI LAMPUNG');

            @imagettftext($im, 21, 0, 125, 250, $white, $fontBold, $badgeTxt);
            @imagettftext($im, 19, 0, 96, 342, $accent, $fontBold, $subTxt);

            $titleSize = count($lines) >= 3 ? 44 : 52;
            $maxTitleW = 900;
            foreach ($lines as $ln) {
                while ($titleSize > 30) {
                    $tb = @imagettfbbox($titleSize, 0, $fontBold, $ln);
                    if (! is_array($tb) || abs((int) ($tb[2] - $tb[0])) <= $maxTitleW) {
                        break;
                    }
                    $titleSize -= 2;
                }
            }
            $lineStep = (int) round($titleSize * 1.52);
            $yPos     = 426;
            foreach ($lines as $ln) {
                @imagettftext($im, $titleSize, 0, 96, $yPos, $white, $fontBold, $ln);
                $yPos += $lineStep;
            }
            // Garis aksen emas dinamis tepat di bawah judul kategori
            $barY = min(726, $yPos - 18);
            imagefilledrectangle($im, 96, $barY, 276, $barY + 10, $gold);

            $footLeftSize = 20;
            $fb           = @imagettfbbox($footLeftSize, 0, $fontBold, 'DIREL PBJ');
            $footSubX     = 96 + (is_array($fb) ? abs((int) ($fb[2] - $fb[0])) + 22 : 168);
            @imagettftext($im, $footLeftSize, 0, 96, 855, $gold, $fontBold, 'DIREL PBJ');
            @imagettftext($im, 18, 0, $footSubX, 855, $softText, $fontReg ?? $fontBold, '|   DIREKTORI REGULASI PBJ PROVINSI LAMPUNG');
        } else {
            // Fallback skala bitmap GD tebal & proporsional apabila FreeType tidak dikompilasi ke PHP GD
            self::drawScaledBitmapText($im, 5, 128, 88, 'BIRO PENGADAAN BARANG DAN JASA', $white, 2.7, true);
            self::drawScaledBitmapText($im, 4, 128, 134, 'SEKRETARIAT DAERAH PROVINSI LAMPUNG', $accent, 2.2, false);
            self::drawScaledBitmapText($im, 5, 125, 220, $badgeTxt, $white, 2.7, true);
            self::drawScaledBitmapText($im, 5, 96, 314, $subTxt, $accent, 2.4, true);

            $titleScale = count($lines) >= 3 ? 4.6 : 5.5;
            foreach ($lines as $ln) {
                $len = max(1, strlen(self::sanitizeBitmapAscii($ln)));
                while ($titleScale > 3.6 && ($len * (imagefontwidth(5) + 1) * $titleScale) > 900) {
                    $titleScale -= 0.3;
                }
            }
            $lineStep = (int) round(imagefontheight(5) * $titleScale * 1.24);
            $yPos     = 378;
            foreach ($lines as $ln) {
                self::drawScaledBitmapText($im, 5, 96, $yPos, $ln, $white, $titleScale, true);
                $yPos += $lineStep;
            }
            $barY = min(726, $yPos + 14);
            imagefilledrectangle($im, 96, $barY, 276, $barY + 10, $gold);
            self::drawScaledBitmapText($im, 5, 96, 826, 'DIREL PBJ  |  DIREKTORI REGULASI PBJ PROVINSI LAMPUNG', $gold, 2.4, true);
        }

        // Downsample 2x supersampled canvas ke 800x450 untuk gradien mulus & ukuran PNG ringan
        $out = @imagecreatetruecolor($wOut, $hOut);
        if (! $out) {
            imagedestroy($im);
            return false;
        }
        imagealphablending($out, true);
        imagesavealpha($out, true);
        imagecopyresampled($out, $im, 0, 0, 0, 0, $wOut, $hOut, $w, $h);
        imagedestroy($im);

        $saved = @imagepng($out, $targetPath, 9);
        imagedestroy($out);
        return (bool) $saved;
    }

    /**
     * Resolusi tema warna & motif representatif untuk slug/nama kategori apa pun (termasuk kategori kustom).
     *
     * @param array<string, array<string, mixed>> $themes
     * @param array<string, mixed> $defaultTheme
     * @return array<string, mixed>
     */
    private static function resolveCategoryTheme(string $slug, string $name, array $themes, array $defaultTheme): array
    {
        if (isset($themes[$slug])) {
            return $themes[$slug];
        }

        $hay = strtolower($slug . ' ' . $name);
        if (str_contains($hay, 'edaran')) {
            return $themes['surat-edaran'];
        }
        if (str_contains($hay, 'keputusan')) {
            return $themes['keputusan-gubernur-lkpp'];
        }
        if (str_contains($hay, 'lampung') || str_contains($hay, 'pergub') || str_contains($hay, 'perda')) {
            return $themes['regulasi-pemprov-lampung'];
        }
        if (str_contains($hay, 'lkpp')) {
            return $themes['regulasi-teknis-lkpp'];
        }
        if (str_contains($hay, 'biro') || str_contains($hay, 'sop') || str_contains($hay, 'operasional')) {
            return $themes['kebijakan-operasional-biro-pbj'];
        }
        if (str_contains($hay, 'pedoman') || str_contains($hay, 'standar') || str_contains($hay, 'dokumen')) {
            return $themes['pedoman-standar-dokumen-teknis'];
        }
        if (str_contains($hay, 'pengawasan') || str_contains($hay, 'kepatuhan') || str_contains($hay, 'audit')) {
            return $themes['pengawasan-kepatuhan-penyelesaian'];
        }
        if (str_contains($hay, 'arsip') || str_contains($hay, 'historis')) {
            return $themes['arsip-regulasi-historis'];
        }
        if (str_contains($hay, 'kementerian') || str_contains($hay, 'lembaga')) {
            return $themes['regulasi-kementerian-lembaga'];
        }
        if (str_contains($hay, 'induk') || str_contains($hay, 'presiden') || str_contains($hay, 'perpres')) {
            return $themes['regulasi-induk-pbj'];
        }
        if (str_contains($hay, 'undang') || str_contains($hay, 'hukum')) {
            return $themes['landasan-hukum-nasional'];
        }

        return $defaultTheme;
    }

    /**
     * Normalisasi string UTF-8 menjadi ASCII bersih untuk font bitmap GD (menghindari mojibake "Â·").
     */
    private static function sanitizeBitmapAscii(string $text): string
    {
        $clean = strtr($text, [
            '·' => '-',
            '•' => '-',
            '–' => '-',
            '—' => '-',
            '’' => "'",
            '‘' => "'",
            '“' => '"',
            '”' => '"',
        ]);
        $ascii = @preg_replace('/[^\x20-\x7E]/', ' ', $clean);

        return trim((string) ($ascii !== null ? $ascii : $clean));
    }

    /**
     * Render teks bitmap GD terskala besar & tebal apabila ekstensi FreeType tidak tersedia pada server.
     */
    private static function drawScaledBitmapText($im, int $fontIdx, int $x, int $y, string $text, int $color, float $scale, bool $bold = true): void
    {
        $clean = self::sanitizeBitmapAscii($text);
        $len   = strlen($clean);
        if ($len === 0) {
            return;
        }
        $cw = imagefontwidth($fontIdx);
        $ch = imagefontheight($fontIdx);
        $sw = max(1, ($cw * $len) + ($bold ? 1 : 0));
        $sh = max(1, $ch);

        $tmp = @imagecreatetruecolor($sw, $sh);
        if (! $tmp) {
            imagestring($im, $fontIdx, $x, $y, $clean, $color);
            return;
        }
        imagealphablending($tmp, false);
        imagesavealpha($tmp, true);
        $trans = imagecolorallocatealpha($tmp, 0, 0, 0, 127);
        imagefill($tmp, 0, 0, $trans);

        $rgb = imagecolorsforindex($im, $color);
        $fg  = imagecolorallocatealpha($tmp, $rgb['red'], $rgb['green'], $rgb['blue'], $rgb['alpha'] ?? 0);
        imagestring($tmp, $fontIdx, 0, 0, $clean, $fg);
        if ($bold) {
            imagestring($tmp, $fontIdx, 1, 0, $clean, $fg);
        }

        $dw = (int) round($sw * $scale);
        $dh = (int) round($sh * $scale);
        imagecopyresampled($im, $tmp, $x, $y, 0, 0, $dw, $dh, $sw, $sh);
        imagedestroy($tmp);
    }

    /**
     * Gambar kotak sudut membulat scanline per-baris agar piksel transparan tidak tumpang-tindih.
     */
    private static function drawRoundedRect($im, int $x1, int $y1, int $x2, int $y2, int $r, int $color): void
    {
        $r = max(0, min($r, (int) floor(($x2 - $x1) / 2), (int) floor(($y2 - $y1) / 2)));
        for ($y = $y1; $y <= $y2; $y++) {
            $inset = 0;
            if ($y < $y1 + $r) {
                $dy    = ($y1 + $r) - $y;
                $inset = $r - (int) round(sqrt(max(0, ($r * $r) - ($dy * $dy))));
            } elseif ($y > $y2 - $r) {
                $dy    = $y - ($y2 - $r);
                $inset = $r - (int) round(sqrt(max(0, ($r * $r) - ($dy * $dy))));
            }
            imageline($im, $x1 + $inset, $y, $x2 - $inset, $y, $color);
        }
    }

    /**
     * Gambar garis tepi kotak sudut membulat pada kanvas GD.
     */
    private static function drawRoundedRectBorder($im, int $x1, int $y1, int $x2, int $y2, int $r, int $color, int $thickness = 2): void
    {
        imagesetthickness($im, $thickness);
        imageline($im, $x1 + $r, $y1, $x2 - $r, $y1, $color);
        imageline($im, $x1 + $r, $y2, $x2 - $r, $y2, $color);
        imageline($im, $x1, $y1 + $r, $x1, $y2 - $r, $color);
        imageline($im, $x2, $y1 + $r, $x2, $y2 - $r, $color);
        $d = $r * 2;
        imagearc($im, $x1 + $r, $y1 + $r, $d, $d, 180, 270, $color);
        imagearc($im, $x2 - $r, $y1 + $r, $d, $d, 270, 360, $color);
        imagearc($im, $x2 - $r, $y2 - $r, $d, $d, 0, 90, $color);
        imagearc($im, $x1 + $r, $y2 - $r, $d, $d, 90, 180, $color);
    }

    /**
     * Gambar ilustrasi emblem representatif sesuai jenis kategori regulasi PBJ.
     *
     * @param array{0:int, 1:int, 2:int} $accentRgb
     */
    private static function drawCategoryMotif($im, string $motif, int $cx, int $cy, array $accentRgb): void
    {
        [$ar, $ag, $ab] = $accentRgb;
        $white = imagecolorallocate($im, 255, 255, 255);
        $gold  = imagecolorallocate($im, 245, 180, 40);
        $acc   = imagecolorallocate($im, $ar, $ag, $ab);
        $soft  = imagecolorallocatealpha($im, 255, 255, 255, 78);
        $dark  = imagecolorallocatealpha($im, 15, 23, 42, 48);

        imagesetthickness($im, 6);

        switch ($motif) {
            case 'scales': // 01 Landasan Hukum Nasional: Neraca Hukum & Kitab UU
                imagefilledrectangle($im, $cx - 88, $cy + 98, $cx + 88, $cy + 118, $gold);
                imagefilledrectangle($im, $cx - 42, $cy + 80, $cx + 42, $cy + 98, $white);
                imagefilledrectangle($im, $cx - 8, $cy - 98, $cx + 8, $cy + 82, $white);
                imagefilledellipse($im, $cx, $cy - 108, 28, 28, $gold);
                imagefilledrectangle($im, $cx - 115, $cy - 86, $cx + 115, $cy - 74, $white);
                foreach ([-100, 100] as $dx) {
                    $px = $cx + $dx;
                    imageline($im, $px, $cy - 74, $px - 44, $cy + 20, $acc);
                    imageline($im, $px, $cy - 74, $px + 44, $cy + 20, $acc);
                    imagefilledarc($im, $px, $cy + 20, 96, 46, 0, 180, $gold, IMG_ARC_PIE);
                }
                break;

            case 'shield': // 02 Regulasi Induk Nasional PBJ: Perisai Negara + Centang Kebijakan
                imagefilledpolygon($im, [
                    $cx - 105, $cy - 118,
                    $cx + 105, $cy - 118,
                    $cx + 105, $cy - 10,
                    $cx, $cy + 128,
                    $cx - 105, $cy - 10,
                ], $white);
                imagefilledpolygon($im, [
                    $cx - 84, $cy - 96,
                    $cx + 84, $cy - 96,
                    $cx + 84, $cy - 18,
                    $cx, $cy + 98,
                    $cx - 84, $cy - 18,
                ], $dark);
                imagefilledrectangle($im, $cx - 64, $cy - 72, $cx + 64, $cy - 54, $gold);
                imagesetthickness($im, 14);
                imageline($im, $cx - 42, $cy + 4, $cx - 10, $cy + 38, $gold);
                imageline($im, $cx - 10, $cy + 38, $cx + 50, $cy - 28, $gold);
                break;

            case 'gear_book': // 03 Regulasi Teknis LKPP: Kitab Pedoman + Roda Gigi Teknis
                imagefilledellipse($im, $cx, $cy - 48, 108, 108, $gold);
                for ($deg = 0; $deg < 360; $deg += 45) {
                    $rad = deg2rad($deg);
                    $gx  = (int) round($cx + cos($rad) * 62);
                    $gy  = (int) round(($cy - 48) + sin($rad) * 62);
                    imagefilledellipse($im, $gx, $gy, 26, 26, $gold);
                }
                imagefilledellipse($im, $cx, $cy - 48, 46, 46, $dark);
                self::drawRoundedRect($im, $cx - 118, $cy + 8, $cx - 4, $cy + 116, 12, $white);
                self::drawRoundedRect($im, $cx + 4, $cy + 8, $cx + 118, $cy + 116, 12, $acc);
                imagefilledrectangle($im, $cx - 4, $cy + 14, $cx + 4, $cy + 116, $gold);
                for ($row = 0; $row < 3; $row++) {
                    $ry = $cy + 32 + ($row * 24);
                    imagefilledrectangle($im, $cx - 96, $ry, $cx - 24, $ry + 8, $dark);
                    imagefilledrectangle($im, $cx + 24, $ry, $cx + 96, $ry + 8, $dark);
                }
                break;

            case 'buildings': // 04 Kementerian & Lembaga Teknis: Kompleks Gedung K/L
                imagefilledrectangle($im, $cx - 122, $cy + 104, $cx + 122, $cy + 118, $gold);
                imagefilledrectangle($im, $cx - 112, $cy - 18, $cx - 48, $cy + 104, $acc);
                imagefilledrectangle($im, $cx + 48, $cy - 18, $cx + 112, $cy + 104, $acc);
                imagefilledrectangle($im, $cx - 42, $cy - 92, $cx + 42, $cy + 104, $white);
                imagefilledpolygon($im, [$cx - 52, $cy - 92, $cx, $cy - 130, $cx + 52, $cy - 92], $gold);
                for ($wy = -68; $wy <= 64; $wy += 32) {
                    imagefilledrectangle($im, $cx - 24, $cy + $wy, $cx - 6, $cy + $wy + 16, $dark);
                    imagefilledrectangle($im, $cx + 6, $cy + $wy, $cx + 24, $cy + $wy + 16, $dark);
                }
                foreach ([-88, 72] as $bx) {
                    for ($wy = 6; $wy <= 70; $wy += 30) {
                        imagefilledrectangle($im, $cx + $bx, $cy + $wy, $cx + $bx + 18, $cy + $wy + 14, $dark);
                    }
                }
                break;

            case 'siger_lampung': // 05 Regulasi Pemprov Lampung: Mahkota Siger Khas Lampung + Gulungan Perda
                imagefilledpolygon($im, [
                    $cx - 124, $cy + 26,
                    $cx - 102, $cy - 44,
                    $cx - 72, $cy - 12,
                    $cx - 48, $cy - 86,
                    $cx - 22, $cy - 28,
                    $cx, $cy - 122,
                    $cx + 22, $cy - 28,
                    $cx + 48, $cy - 86,
                    $cx + 72, $cy - 12,
                    $cx + 102, $cy - 44,
                    $cx + 124, $cy + 26,
                ], $gold);
                imagefilledrectangle($im, $cx - 124, $cy + 26, $cx + 124, $cy + 46, $white);
                foreach ([-78, -38, 0, 38, 78] as $sx) {
                    imagefilledellipse($im, $cx + $sx, $cy + 36, 12, 12, $gold);
                }
                self::drawRoundedRect($im, $cx - 98, $cy + 62, $cx + 98, $cy + 116, 14, $white);
                imagefilledrectangle($im, $cx - 74, $cy + 78, $cx + 74, $cy + 88, $dark);
                imagefilledrectangle($im, $cx - 74, $cy + 96, $cx + 46, $cy + 104, $acc);
                break;

            case 'clipboard': // 06 Kebijakan Operasional Biro PBJ: Papan SOP & Stempel
                self::drawRoundedRect($im, $cx - 88, $cy - 98, $cx + 88, $cy + 120, 22, $white);
                self::drawRoundedRect($im, $cx - 42, $cy - 122, $cx + 42, $cy - 82, 14, $gold);
                for ($row = 0; $row < 3; $row++) {
                    $ry = $cy - 44 + ($row * 44);
                    imagefilledellipse($im, $cx - 46, $ry + 8, 22, 22, $gold);
                    imagefilledrectangle($im, $cx - 20, $ry, $cx + 62, $ry + 14, $dark);
                }
                imagefilledellipse($im, $cx + 62, $cy + 86, 62, 62, $gold);
                imagefilledellipse($im, $cx + 62, $cy + 86, 40, 40, $dark);
                break;

            case 'blueprint': // 07 Pedoman, Standar & Dokumen Teknis: Lembaran Standar + Mistar Teknis
                self::drawRoundedRect($im, $cx - 70, $cy - 114, $cx + 102, $cy + 94, 18, $soft);
                self::drawRoundedRect($im, $cx - 96, $cy - 90, $cx + 76, $cy + 118, 18, $white);
                imagefilledrectangle($im, $cx - 70, $cy - 54, $cx + 48, $cy - 38, $gold);
                for ($row = 0; $row < 4; $row++) {
                    $ry = $cy - 14 + ($row * 28);
                    imagefilledrectangle($im, $cx - 70, $ry, $cx + ($row === 3 ? 12 : 48), $ry + 11, $dark);
                }
                imagefilledpolygon($im, [
                    $cx + 22, $cy + 118,
                    $cx + 112, $cy + 118,
                    $cx + 112, $cy + 28,
                ], $gold);
                break;

            case 'audit_lens': // 08 Pengawasan, Kepatuhan & Penyelesaian: Kaca Pembesar Probity
                self::drawRoundedRect($im, $cx - 96, $cy - 108, $cx + 66, $cy + 112, 18, $soft);
                for ($row = 0; $row < 4; $row++) {
                    $ry = $cy - 74 + ($row * 34);
                    imagefilledrectangle($im, $cx - 68, $ry, $cx + 32, $ry + 12, $white);
                }
                imagefilledellipse($im, $cx + 28, $cy + 12, 136, 136, $gold);
                imagefilledellipse($im, $cx + 28, $cy + 12, 102, 102, $dark);
                imagesetthickness($im, 14);
                imageline($im, $cx + 74, $cy + 58, $cx + 118, $cy + 108, $gold);
                imageline($im, $cx + 2, $cy + 14, $cx + 22, $cy + 34, $white);
                imageline($im, $cx + 22, $cy + 34, $cx + 58, $cy - 8, $white);
                break;

            case 'archive': // 09 Arsip Regulasi & Dokumen Historis: Boks Arsip + Segel Waktu
            default:
                self::drawRoundedRect($im, $cx - 106, $cy - 42, $cx + 106, $cy + 114, 18, $white);
                self::drawRoundedRect($im, $cx - 118, $cy - 82, $cx + 118, $cy - 32, 14, $gold);
                self::drawRoundedRect($im, $cx - 44, $cy + 16, $cx + 44, $cy + 46, 10, $dark);
                imagefilledellipse($im, $cx + 74, $cy - 78, 72, 72, $white);
                imagefilledellipse($im, $cx + 74, $cy - 78, 52, 52, $dark);
                imagesetthickness($im, 7);
                imageline($im, $cx + 74, $cy - 78, $cx + 74, $cy - 98, $gold);
                imageline($im, $cx + 74, $cy - 78, $cx + 90, $cy - 78, $gold);
                break;
        }
    }
}