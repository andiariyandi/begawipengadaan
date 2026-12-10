<?php

namespace App\Services\Regulation;

use CodeIgniter\Database\ConnectionInterface;

/**
 * Layanan Pemantauan Berkala & Generator Laporan Ekspor DIREL PBJ (CSV, XLSX Native, HTML/PDF).
 * Zero external XLSX library dependency (memakai OOXML ZipArchive standar PHP).
 */
class RegulationReportService
{
    private ConnectionInterface $db;

    public function __construct()
    {
        $this->db = db_connect();
    }

    /**
     * Hitung antrean pemantauan (Bagian XI Rancangan):
     * - Perlu verifikasi / perlu tinjau ulang
     * - Tautan sumber resmi kosong atau rusak (HTTP >= 400)
     * - Mendekati / melewati akhir masa berlaku (`expired_at`)
     * - Status dicabut/diganti/diubah belum memiliki relasi pengganti atau belum diarsipkan
     *
     * @return array<string, mixed>
     */
    public function getMonitoringQueues(): array
    {
        $baseSelect = 'r.id, r.document_code, r.document_number, r.document_year, r.title, r.legal_status, r.workflow_status,
                       r.verification_status, r.official_source_url, r.source_http_status, r.source_checked_at,
                       r.expired_at, r.owner_unit, rc.name AS category_name, rc.code AS category_code, rc.is_archive_bucket';

        $needVerification = $this->db->table('regulations r')
            ->select($baseSelect)
            ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
            ->where('r.deleted_at', null)
            ->where('r.workflow_status !=', 'archived')
            ->whereIn('r.verification_status', ['unverified', 'needs_review'])
            ->orderBy('r.updated_at', 'DESC')
            ->get()->getResultArray();

        $brokenLinks = $this->db->table('regulations r')
            ->select($baseSelect)
            ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
            ->where('r.deleted_at', null)
            ->where('r.workflow_status !=', 'archived')
            ->groupStart()
                ->where('r.verification_status', 'broken_link')
                ->orWhere('r.source_http_status >=', 400)
                ->orGroupStart()
                    ->where('r.document_nature', 'statutory')
                    ->groupStart()
                        ->where('r.official_source_url IS NULL', null, false)
                        ->orWhere('r.official_source_url', '')
                    ->groupEnd()
                ->groupEnd()
            ->groupEnd()
            ->orderBy('r.updated_at', 'DESC')
            ->get()->getResultArray();

        $thresholdDate = date('Y-m-d H:i:s', strtotime('+90 days'));
        $expiringSoon = $this->db->table('regulations r')
            ->select($baseSelect)
            ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
            ->where('r.deleted_at', null)
            ->where('r.workflow_status !=', 'archived')
            ->where('r.expired_at IS NOT NULL', null, false)
            ->where('r.expired_at <=', $thresholdDate)
            ->whereNotIn('r.legal_status', RegulationService::ARCHIVE_LEGAL_STATUSES)
            ->orderBy('r.expired_at', 'ASC')
            ->get()->getResultArray();

        $needsRelationOrArchive = $this->db->table('regulations r')
            ->select($baseSelect)
            ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
            ->where('r.deleted_at', null)
            ->whereIn('r.legal_status', ['revoked', 'replaced'])
            ->where('NOT EXISTS (SELECT 1 FROM regulation_relations rr WHERE (rr.source_regulation_id = r.id OR rr.target_regulation_id = r.id) AND rr.relation_type IN ("revokes","revoked_by","replaces","replaced_by","superseded_by"))', null, false)
            ->orderBy('r.updated_at', 'DESC')
            ->get()->getResultArray();

        $uniqueIds = array_unique(array_merge(
            array_column($needVerification, 'id'),
            array_column($brokenLinks, 'id'),
            array_column($expiringSoon, 'id'),
            array_column($needsRelationOrArchive, 'id')
        ));

        return [
            'needVerification'       => $needVerification,
            'brokenLinks'            => $brokenLinks,
            'expiringSoon'           => $expiringSoon,
            'needsRelationOrArchive' => $needsRelationOrArchive,
            'counts'                 => [
                'need_verification' => count($needVerification),
                'broken_links'      => count($brokenLinks),
                'expiring_soon'     => count($expiringSoon),
                'needs_relation'    => count($needsRelationOrArchive),
                'total'             => count($uniqueIds),
            ],
        ];
    }

    /**
     * Ambil dataset regulasi terfilter untuk laporan & ekspor.
     *
     * @param array<string, mixed> $filters
     * @return array<int, array<string, mixed>>
     */
    public function queryForReport(array $filters = []): array
    {
        $b = $this->db->table('regulations r')
            ->select('r.*, rc.code AS category_code, rc.name AS category_name,
                      u_ver.name AS verifier_name,
                      COALESCE(dl.dl_count, 0) AS download_count,
                      GROUP_CONCAT(DISTINCT ps.name ORDER BY ps.sort_order SEPARATOR "; ") AS stage_names', false)
            ->join('regulation_categories rc', 'rc.id = r.category_id', 'left')
            ->join('users u_ver', 'u_ver.id = r.verified_by', 'left')
            ->join('regulation_procurement_stages rps', 'rps.regulation_id = r.id', 'left')
            ->join('procurement_stages ps', 'ps.id = rps.procurement_stage_id', 'left')
            ->join('(SELECT regulation_id, COUNT(id) AS dl_count FROM regulation_downloads GROUP BY regulation_id) dl', 'dl.regulation_id = r.id', 'left')
            ->where('r.deleted_at', null);

        if (! empty($filters['category_id'])) {
            $b->where('r.category_id', (int) $filters['category_id']);
        }
        if (! empty($filters['document_type'])) {
            $b->where('r.document_type', (string) $filters['document_type']);
        }
        if (! empty($filters['legal_status'])) {
            $b->where('r.legal_status', (string) $filters['legal_status']);
        }
        if (! empty($filters['verification_status'])) {
            $b->where('r.verification_status', (string) $filters['verification_status']);
        }
        if (! empty($filters['owner_unit'])) {
            $b->where('r.owner_unit', (string) $filters['owner_unit']);
        }
        if (! empty($filters['workflow_status'])) {
            $b->where('r.workflow_status', (string) $filters['workflow_status']);
        }
        if (! empty($filters['visibility'])) {
            $b->where('r.visibility', (string) $filters['visibility']);
        }
        if (! empty($filters['year'])) {
            $b->where('r.document_year', (int) $filters['year']);
        }
        if (! empty($filters['stage_id'])) {
            $sid = (int) $filters['stage_id'];
            $b->where("EXISTS (SELECT 1 FROM regulation_procurement_stages rps2 WHERE rps2.regulation_id = r.id AND rps2.procurement_stage_id = {$sid})", null, false);
        }
        if (! empty($filters['keyword'])) {
            $kw = (string) $filters['keyword'];
            $b->groupStart()
                ->like('r.title', $kw)
                ->orLike('r.document_number', $kw)
                ->orLike('r.document_code', $kw)
                ->orLike('r.issuer_name', $kw)
                ->groupEnd();
        }

        return $b->groupBy('r.id')
            ->orderBy('rc.sort_order', 'ASC')
            ->orderBy('r.document_year', 'DESC')
            ->orderBy('r.id', 'DESC')
            ->get()->getResultArray();
    }

    /**
     * Format baris siap ekspor untuk CSV / XLSX / PDF.
     *
     * @param array<int, array<string, mixed>> $rows
     * @return array<int, array<int, string>>
     */
    public function buildReportTable(array $rows): array
    {
        $headers = [
            'ID Dokumen', 'Kode Kategori', 'Kategori Utama', 'Subkategori',
            'Jenis Dokumen', 'Nomor Dokumen', 'Judul Resmi', 'Tahun', 'Penerbit',
            'Unit Pengampu', 'Wilayah Penerapan', 'Siklus PBJ',
            'Status Hukum/Adm', 'Status Verifikasi', 'Tgl Verifikasi',
            'Status Workflow', 'Visibilitas', 'URL Sumber Resmi', 'Unduhan',
        ];

        $out = [$headers];
        $wfLabels = [
            'draft' => 'Draft', 'submitted' => 'Diajukan', 'in_review' => 'Ditinjau',
            'approved' => 'Disetujui', 'published' => 'Dipublikasikan',
            'revision_required' => 'Perlu Revisi', 'rejected' => 'Ditolak', 'archived' => 'Diarsipkan',
        ];
        $visLabels = ['public' => 'Publik', 'internal' => 'Internal Workspace', 'restricted' => 'Terbatas Admin'];

        foreach ($rows as $r) {
            $docTypeLbl = RegulationService::DOCUMENT_TYPES[$r['document_type'] ?? ''] ?? ($r['document_type'] ?? '-');
            $unitLbl    = RegulationService::OWNER_UNITS[$r['owner_unit'] ?? ''] ?? ($r['owner_unit'] ?: '-');
            $scopeLbl   = RegulationService::APPLICATION_SCOPES[$r['application_scope'] ?? ''] ?? ($r['application_scope'] ?: '-');
            $legalLbl   = RegulationService::LEGAL_STATUSES[$r['legal_status'] ?? ''] ?? ($r['legal_status'] ?? '-');
            $verifLbl   = RegulationService::VERIFICATION_STATUSES[$r['verification_status'] ?? ''] ?? ($r['verification_status'] ?? 'Perlu Verifikasi');
            $wfLbl      = $wfLabels[$r['workflow_status'] ?? ''] ?? ($r['workflow_status'] ?? 'draft');
            $visLbl     = $visLabels[$r['visibility'] ?? ''] ?? ($r['visibility'] ?? 'internal');

            $out[] = [
                (string) ($r['document_code'] ?: ('REG-PBJ-' . str_pad((string) $r['id'], 6, '0', STR_PAD_LEFT))),
                (string) ($r['category_code'] ?? '-'),
                (string) ($r['category_name'] ?? '-'),
                (string) ($r['subcategory'] ?? '-'),
                (string) $docTypeLbl,
                (string) ($r['document_number'] ?? '-'),
                (string) ($r['title'] ?? '-'),
                (string) ($r['document_year'] ?? '-'),
                (string) ($r['issuer_name'] ?? '-'),
                (string) $unitLbl,
                (string) $scopeLbl,
                (string) ($r['stage_names'] ?: '-'),
                (string) $legalLbl,
                (string) $verifLbl,
                ! empty($r['verified_at']) ? date('d-m-Y', strtotime((string) $r['verified_at'])) : '-',
                (string) $wfLbl,
                (string) $visLbl,
                (string) ($r['official_source_url'] ?: '-'),
                (string) ((int) ($r['download_count'] ?? 0)),
            ];
        }

        return $out;
    }

    /**
     * Hasilkan string CSV dengan UTF-8 BOM.
     *
     * @param array<int, array<int, string>> $table
     */
    public function toCsv(array $table): string
    {
        $fp = fopen('php://temp', 'r+b');
        fwrite($fp, "\xEF\xBB\xBF");
        foreach ($table as $line) {
            $safeLine = array_map(static function ($cell): string {
                $s = (string) $cell;
                if ($s !== '' && $s !== '-' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    return "'" . $s;
                }
                return $s;
            }, $line);
            fputcsv($fp, $safeLine);
        }
        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);
        return $csv;
    }

    /**
     * Hasilkan file XLSX OOXML murni menggunakan ZipArchive.
     *
     * @param array<int, array<int, string>> $table
     */
    public function toXlsxTempFile(array $table): string
    {
        $baseTmp = tempnam(sys_get_temp_dir(), 'reg_rpt_');
        $tmpPath = $baseTmp . '.xlsx';
        if ($baseTmp && is_file($baseTmp)) {
            @unlink($baseTmp);
        }
        $zip     = new \ZipArchive();
        if ($zip->open($tmpPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Gagal membuat arsip XLSX.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Laporan Regulasi PBJ" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');

        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="10"/><name val="Calibri"/></font><font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill><patternFill patternType="solid"><fgColor rgb="FF0C5AA6"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1"><alignment wrapText="1" vertical="top"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment wrapText="1" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>');

        $colWidths = [16, 10, 26, 22, 22, 26, 40, 8, 26, 28, 24, 30, 16, 18, 14, 14, 12, 32, 10];
        $colsXml   = '<cols>';
        foreach ($colWidths as $idx => $w) {
            $colNum   = $idx + 1;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $w . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetXml = '<?xml version="1.0" encoding="UTF-8"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">' . $colsXml . '<sheetData>';
        foreach ($table as $rIdx => $row) {
            $rNum = $rIdx + 1;
            $sheetXml .= '<row r="' . $rNum . '">';
            foreach ($row as $cIdx => $val) {
                $colRef = $this->colLetter((int) $cIdx) . $rNum;
                $style  = $rIdx === 0 ? ' s="1"' : ' s="0"';
                $rawStr = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', (string) $val) ?? '';
                if ($rIdx > 0 && $rawStr !== '' && $rawStr !== '-' && in_array($rawStr[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                    $rawStr = "'" . $rawStr;
                }
                $safe   = htmlspecialchars($rawStr, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $sheetXml .= '<c r="' . $colRef . '" t="inlineStr"' . $style . '><is><t>' . $safe . '</t></is></c>';
            }
            $sheetXml .= '</row>';
        }
        $sheetXml .= '</sheetData></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
        $zip->close();

        return $tmpPath;
    }

    /**
     * Hasilkan PDF Laporan Pengelolaan Regulasi Biro PBJ menggunakan Dompdf.
     *
     * @param array<int, array<string, mixed>> $rows
     */
    public function toPdfBytes(array $rows): string
    {
        $html = '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><style>'
            . 'body{font-family:DejaVu Sans,Arial,sans-serif;font-size:8px;color:#1e293b;}'
            . 'h1{font-size:13px;margin:0 0 3px;color:#082f5c;}'
            . '.sub{font-size:9px;color:#475569;margin-bottom:10px;}'
            . 'table{width:100%;border-collapse:collapse;table-layout:fixed;}'
            . 'th{background:#082f5c;color:#fff;padding:5px 4px;text-align:left;font-size:7.3px;word-wrap:break-word;}'
            . 'td{border:1px solid #cbd5e1;padding:4px;vertical-align:top;font-size:7.2px;word-wrap:break-word;overflow-wrap:break-word;}'
            . 'tr:nth-child(even) td{background:#f8fafc;}'
            . '</style></head><body>'
            . '<h1>Laporan Pengelolaan DIREL PBJ (Direktori Regulasi PBJ)</h1>'
            . '<div class="sub">Pemerintah Provinsi Lampung &bull; Biro Pengadaan Barang &amp; Jasa Setda &bull; Dicetak: ' . date('d M Y H:i') . ' WIB &bull; Total: ' . count($rows) . ' Dokumen</div>'
            . '<table><colgroup>'
            . '<col style="width:8%"><col style="width:11%"><col style="width:8%"><col style="width:22%"><col style="width:12%"><col style="width:12%"><col style="width:10%"><col style="width:10%"><col style="width:7%">'
            . '</colgroup><thead><tr>'
            . '<th>ID</th><th>Kategori</th><th>Jenis</th><th>Nomor &amp; Judul Resmi</th><th>Penerbit &amp; Unit</th><th>Siklus PBJ</th><th>Status &amp; Akses</th><th>Verifikasi</th><th>Unduh</th>'
            . '</tr></thead><tbody>';

        foreach ($rows as $r) {
            $docCode = $r['document_code'] ?: ('REG-PBJ-' . str_pad((string) $r['id'], 6, '0', STR_PAD_LEFT));
            $type    = RegulationService::DOCUMENT_TYPES[$r['document_type'] ?? ''] ?? ($r['document_type'] ?? '-');
            $unit    = RegulationService::OWNER_UNITS[$r['owner_unit'] ?? ''] ?? ($r['owner_unit'] ?: '-');
            $legal   = RegulationService::LEGAL_STATUSES[$r['legal_status'] ?? ''] ?? ($r['legal_status'] ?? '-');
            $verif   = RegulationService::VERIFICATION_STATUSES[$r['verification_status'] ?? ''] ?? 'Perlu Verifikasi';
            $vis     = $r['visibility'] ?? 'internal';
            $wf      = $r['workflow_status'] ?? 'draft';
            $stages  = mb_strimwidth((string) ($r['stage_names'] ?: '-'), 0, 110, '...');
            $html   .= '<tr>'
                . '<td>' . htmlspecialchars((string) $docCode) . '</td>'
                . '<td>' . htmlspecialchars(($r['category_code'] ? $r['category_code'] . '. ' : '') . ($r['category_name'] ?? '-')) . '</td>'
                . '<td>' . htmlspecialchars((string) $type) . '</td>'
                . '<td><strong>' . htmlspecialchars((string) ($r['document_number'] ?? '-')) . '</strong><br>' . htmlspecialchars(mb_strimwidth((string) ($r['title'] ?? '-'), 0, 160, '...')) . '</td>'
                . '<td>' . htmlspecialchars((string) ($r['issuer_name'] ?? '-')) . ' (' . htmlspecialchars((string) ($r['document_year'] ?? '-')) . ')<br><small>' . htmlspecialchars(mb_strimwidth((string) $unit, 0, 42, '...')) . '</small></td>'
                . '<td>' . htmlspecialchars($stages) . '</td>'
                . '<td>' . htmlspecialchars((string) $legal) . '<br><small>' . htmlspecialchars((string) $wf . ' / ' . $vis) . '</small></td>'
                . '<td>' . htmlspecialchars((string) $verif) . (! empty($r['official_source_url']) ? ' (Sumber Resmi)' : '') . '</td>'
                . '<td>' . (int) ($r['download_count'] ?? 0) . 'x</td>'
                . '</tr>';
        }
        $html .= '</tbody></table></body></html>';

        $dompdf = new \Dompdf\Dompdf(['isRemoteEnabled' => false]);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        return $dompdf->output();
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        $n      = $index;
        while ($n >= 0) {
            $letter = chr(65 + ($n % 26)) . $letter;
            $n      = intdiv($n, 26) - 1;
        }
        return $letter;
    }
}
