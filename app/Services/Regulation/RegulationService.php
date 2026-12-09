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
        'archived'          => [],
    ];

    public function __construct(
        private readonly RegulationModel $regulations = new RegulationModel(),
        private readonly RegulationVersionModel $versions = new RegulationVersionModel(),
        private readonly AuditService $audit = new AuditService(),
    ) {}

    // ---------- CRUD ----------

    public function create(array $data, ?int $actorId = null): int
    {
        $data['slug']                = $data['slug'] ?? $this->generateSlug($data['title']);
        $data['workflow_status']     = $data['workflow_status'] ?? 'draft';
        $data['legal_status']        = $data['legal_status'] ?? 'active';
        $data['visibility']          = $data['visibility'] ?? 'internal';
        $data['created_by']          = $actorId;
        $data['updated_by']          = $actorId;

        $id = (int) $this->regulations->insert($data, true);
        $this->writeTransition('regulation', $id, null, $data['workflow_status'], 'regulation.create', $actorId, null, null, ['title' => $data['title']]);
        $this->audit->log($actorId, 'regulation.create', 'regulations', 'regulation', $id, ['title' => $data['title']]);
        return $id;
    }

    public function update(int $id, array $data, ?int $actorId = null): bool
    {
        $current = $this->regulations->find($id);
        if (! $current) {
            return false;
        }
        $data['updated_by'] = $actorId;
        $ok = (bool) $this->regulations->update($id, $data);
        if ($ok) {
            $this->audit->log($actorId, 'regulation.update', 'regulations', 'regulation', $id, array_keys($data));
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
            'updated_by'      => $actorId,
        ]);
        // Soft delete — model uses useSoftDeletes=true.
        $ok = (bool) $this->regulations->delete($id);
        if ($ok) {
            $this->writeTransition('regulation', $id, $current['workflow_status'] ?? null, 'archived', 'regulation.delete', $actorId, null, null);
            $this->audit->log($actorId, 'regulation.delete', 'regulations', 'regulation', $id);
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
            'archived_at' => date('Y-m-d H:i:s'),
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
        }

        return $versionId;
    }

    public function setCurrentVersion(int $regulationId, int $versionId, ?int $actorId = null): bool
    {
        $ok = $this->versions->setCurrent($regulationId, $versionId);
        if ($ok) {
            $this->audit->log($actorId, 'regulation.version.set_current', 'regulation_versions', 'regulation_version', $versionId);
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
        }

        return $ok;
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

    private function generateSlug(string $title): string
    {
        $slug = strtolower(trim($title));
        $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
        $slug = trim($slug, '-');
        if ($slug === '') {
            $slug = 'regulation-' . date('YmdHis');
        }
        // Ensure uniqueness
        $base = $slug;
        $i = 1;
        while ($this->regulations->where('slug', $slug)->first()) {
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
     * Hasilkan & tautkan cover PNG tematik (1200x630) untuk kategori regulasi yang belum memiliki cover.
     * Memanfaatkan kolom eksisting `regulation_categories.icon_file_id` + `file_assets` (Zero Schema-Drift).
     */
    public static function ensureCategoryCovers(?int $actorId = null, bool $force = false): int
    {
        $db   = db_connect();
        $cats = $db->table('regulation_categories')->get()->getResultArray();
        if (empty($cats)) {
            return 0;
        }

        $themes = [
            'undang-undang'             => ['badge' => 'UU RI',      'sub' => 'LANDASAN HUKUM TERTINGGI',   'icon' => 'solar:scale-outline',             'bg1' => [127, 29, 29],  'bg2' => [185, 28, 28],  'accent' => [254, 202, 202]],
            'peraturan-presiden'        => ['badge' => 'PERPRES',    'sub' => 'PAYUNG REGULASI PBJ NASIONAL', 'icon' => 'solar:shield-check-bold-duotone', 'bg1' => [8, 47, 92],    'bg2' => [12, 90, 166],  'accent' => [147, 197, 253]],
            'peraturan-lkpp'            => ['badge' => 'PERLKPP',    'sub' => 'PEDOMAN TEKNIS OPERASIONAL', 'icon' => 'solar:book-bookmark-bold-duotone', 'bg1' => [3, 105, 161],  'bg2' => [14, 165, 233], 'accent' => [186, 230, 253]],
            'peraturan-daerah-gubernur' => ['badge' => 'PERDA/GUB',  'sub' => 'REGULASI DAERAH LAMPUNG',     'icon' => 'solar:buildings-2-bold-duotone',  'bg1' => [6, 95, 70],    'bg2' => [16, 185, 129], 'accent' => [167, 243, 208]],
            'keputusan-gubernur-lkpp'   => ['badge' => 'KEP/SK',     'sub' => 'PENETAPAN RESMI KEBIJAKAN',   'icon' => 'solar:diploma-verified-bold-duotone', 'bg1' => [91, 33, 182],  'bg2' => [124, 58, 237], 'accent' => [221, 214, 254]],
            'surat-edaran'              => ['badge' => 'SE PBJ',     'sub' => 'INSTRUKSI & MITIGASI AUDIT',  'icon' => 'solar:document-text-bold-duotone', 'bg1' => [146, 64, 14],  'bg2' => [217, 119, 6],  'accent' => [253, 230, 138]],
            'standar-dokumen-pemilihan' => ['badge' => 'SDP',        'sub' => 'MODEL DOKUMEN PEMILIHAN',     'icon' => 'solar:folder-with-files-bold-duotone', 'bg1' => [15, 23, 42], 'bg2' => [51, 65, 85],  'accent' => [203, 213, 225]],
        ];
        $defaultTheme = ['badge' => 'REGULASI', 'sub' => 'DOKUMEN HUKUM PBJ', 'icon' => 'solar:document-outline', 'bg1' => [12, 54, 108], 'bg2' => [26, 92, 168], 'accent' => [191, 219, 254]];

        $uploadDir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'regulations' . DIRECTORY_SEPARATOR . 'categories';
        if (! is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $updated = 0;
        $now     = date('Y-m-d H:i:s');

        foreach ($cats as $cat) {
            $catId    = (int) $cat['id'];
            $slug     = (string) ($cat['slug'] ?? 'kategori-' . $catId);
            $theme    = $themes[$slug] ?? $defaultTheme;
            $hasValid = false;

            if (! $force && ! empty($cat['icon_file_id'])) {
                $existingAsset = $db->table('file_assets')
                    ->where('id', (int) $cat['icon_file_id'])
                    ->where('deleted_at', null)
                    ->get()->getRowArray();
                if ($existingAsset && ! empty($existingAsset['path'])) {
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

            $relPath = 'uploads/regulations/categories/' . $fileName;
            $db->table('file_assets')->insert([
                'disk'             => 'local',
                'path'             => $relPath,
                'original_name'    => $fileName,
                'stored_name'      => $fileName,
                'extension'        => 'png',
                'mime_type'        => 'image/png',
                'size_bytes'       => (int) (@filesize($fullPath) ?: 0),
                'visibility'       => 'public',
                'lifecycle_status' => 'available',
                'resource_type'    => 'regulation_category_icon',
                'resource_id'      => $catId,
                'uploaded_by'      => $actorId ?: null,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
            $fileId = (int) $db->insertID();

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
     * Render banner PNG 1200x630 dengan gradien warna kategori & tipografi bersih.
     *
     * @param array<string, mixed> $theme
     */
    private static function renderCategoryCoverPng(string $targetPath, string $categoryName, array $theme): bool
    {
        $w  = 1200;
        $h  = 630;
        $im = @imagecreatetruecolor($w, $h);
        if (! $im) {
            return false;
        }
        imagealphablending($im, true);
        imagesavealpha($im, true);

        [$r1, $g1, $b1] = $theme['bg1'];
        [$r2, $g2, $b2] = $theme['bg2'];
        [$ar, $ag, $ab] = $theme['accent'];

        for ($y = 0; $y < $h; $y++) {
            $t   = $y / max(1, $h - 1);
            $r   = (int) round($r1 + ($r2 - $r1) * $t);
            $g   = (int) round($g1 + ($g2 - $g1) * $t);
            $b   = (int) round($b1 + ($b2 - $b1) * $t);
            $col = imagecolorallocate($im, $r, $g, $b);
            imageline($im, 0, $y, $w, $y, $col);
        }

        $circleCol1 = imagecolorallocatealpha($im, 255, 255, 255, 114);
        $circleCol2 = imagecolorallocatealpha($im, $ar, $ag, $ab, 108);
        imagefilledellipse($im, 1020, 120, 460, 460, $circleCol1);
        imagefilledellipse($im, 1090, 490, 560, 560, $circleCol2);

        $lineCol = imagecolorallocatealpha($im, $ar, $ag, $ab, 92);
        for ($x = 72; $x < 1128; $x += 48) {
            imagefilledellipse($im, $x, 560, 5, 5, $lineCol);
        }

        $white    = imagecolorallocate($im, 255, 255, 255);
        $accent   = imagecolorallocate($im, $ar, $ag, $ab);
        $pillBg   = imagecolorallocatealpha($im, 255, 255, 255, 102);
        $barCol   = imagecolorallocate($im, 245, 158, 11);

        imagefilledrectangle($im, 72, 116, 300, 170, $pillBg);
        imagefilledrectangle($im, 72, 486, 180, 494, $barCol);

        $fontPaths = [
            'C:/Windows/Fonts/segoeuib.ttf',
            'C:/Windows/Fonts/arialbd.ttf',
            'C:/Windows/Fonts/calibrib.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
        ];
        $fontRegPaths = [
            'C:/Windows/Fonts/segoeui.ttf',
            'C:/Windows/Fonts/arial.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
        ];
        $fontBold = null;
        foreach ($fontPaths as $fp) {
            if (is_file($fp)) {
                $fontBold = $fp;
                break;
            }
        }
        $fontReg = $fontBold;
        foreach ($fontRegPaths as $fp) {
            if (is_file($fp)) {
                $fontReg = $fp;
                break;
            }
        }

        $badgeTxt = (string) ($theme['badge'] ?? 'REGULASI');
        $subTxt   = (string) ($theme['sub'] ?? 'DOKUMEN HUKUM PBJ');
        $lines    = explode("\n", wordwrap(trim($categoryName), 26, "\n"));
        $lines    = array_slice($lines, 0, 3);

        if ($fontBold !== null && function_exists('imagettftext')) {
            @imagettftext($im, 16, 0, 92, 151, $white, $fontBold, $badgeTxt);
            @imagettftext($im, 15, 0, 72, 224, $accent, $fontReg ?? $fontBold, $subTxt);
            $yPos = 296;
            foreach ($lines as $ln) {
                @imagettftext($im, 38, 0, 72, $yPos, $white, $fontBold, $ln);
                $yPos += 62;
            }
            @imagettftext($im, 15, 0, 72, 534, $accent, $fontReg ?? $fontBold, 'BIRO PENGADAAN BARANG DAN JASA PROVINSI LAMPUNG · JDIH BEGAWI');
        } else {
            imagestring($im, 5, 92, 134, $badgeTxt, $white);
            imagestring($im, 4, 72, 200, $subTxt, $accent);
            $yPos = 260;
            foreach ($lines as $ln) {
                imagestring($im, 5, 72, $yPos, $ln, $white);
                $yPos += 36;
            }
            imagestring($im, 3, 72, 514, 'BIRO PBJ PROVINSI LAMPUNG - BEGAWIPENGADAAN', $accent);
        }

        $saved = @imagepng($im, $targetPath, 6);
        imagedestroy($im);
        return (bool) $saved;
    }
}