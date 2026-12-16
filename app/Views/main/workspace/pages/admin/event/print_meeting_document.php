<?php
/**
 * Print-Ready Dokumen Administrasi Rapat Kedinasan
 * Mendukung: agenda, undangan, notulen, berita_acara, rtl, dokumentasi, laporan_lengkap
 */
$e            = $event ?? [];
$docType      = $docType ?? 'notulen';
$rundownItems = $rundownItems ?? [];
$invitations  = $invitations ?? [];
$participants = $participants ?? [];
$liveSummary  = $liveSummary ?? [];
$polls        = $polls ?? [];
$materials    = $materials ?? [];
$docs         = $docs ?? [];
$minutes      = $minutes ?? [];
$rtlItems     = $rtlItems ?? [];
$operatorName = $operatorName ?? 'Administrator PBJ';
$isMeetingDoc = (($e['event_category'] ?? 'event') === 'rapat');
$eventYear    = ! empty($e['start_at']) ? date('Y', strtotime((string) $e['start_at'])) : date('Y');

$docTitle = match ($docType) {
    'agenda'            => $isMeetingDoc ? 'Agenda & Susunan Acara Rapat Kedinasan' : 'Agenda & Susunan Acara Kegiatan PBJ',
    'undangan'          => 'Daftar Peserta Diundang Resmi',
    'notulen'           => 'Notulen & Kesimpulan Rapat Kedinasan',
    'ringkasan_peserta' => 'Ringkasan Notulen & Tindak Lanjut Rapat',
    'berita_acara'      => 'Berita Acara Hasil Rapat Kedinasan',
    'rtl'               => 'Matriks Rencana Tindak Lanjut (RTL) Rapat',
    'dokumentasi'       => 'Lampiran Dokumentasi Kegiatan Rapat',
    'laporan_lengkap'   => 'Laporan Pelaksanaan Rapat Kedinasan Terpadu',
    default             => $isMeetingDoc ? 'Dokumen Rapat Kedinasan' : 'Dokumen Kegiatan PBJ',
};

$eventId          = (int) ($e['id'] ?? 0);
$isPartView       = ! empty($isParticipantView);
$backTab          = match ($docType) {
    'agenda'      => 'rundown',
    'undangan'    => 'undangan',
    'dokumentasi' => 'dokumentasi',
    default       => 'notulen',
};
$resolvedBackUrl  = $backUrl ?? (route_to('workspace.admin.events.detail', $eventId) . '?tab=' . $backTab);
$resolvedBackLbl  = $backLabel ?? 'Kembali ke Studio Rapat';
$fmtDateId = static function (?string $dt, bool $withTime = false, bool $shortMonth = false): string {
    if (empty($dt)) {
        return '-';
    }
    $ts = strtotime((string) $dt);
    if ($ts === false) {
        return '-';
    }
    $monthsLong = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $monthsShort = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'];
    $m = (int) date('n', $ts);
    $mStr = $shortMonth ? ($monthsShort[$m] ?? date('M', $ts)) : ($monthsLong[$m] ?? date('F', $ts));
    $base = date('d', $ts) . ' ' . $mStr . ' ' . date('Y', $ts);
    return $withTime ? ($base . ', ' . date('H:i', $ts)) : $base;
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($docTitle) ?> — <?= esc($e['title'] ?? 'Rapat Kedinasan') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/main/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/main/css/font-awesome-all.css') ?>">
    <style>
        body { background-color: #f1f5f9; color: #1e293b; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .print-page-wrapper { padding: 1rem 0.75rem; }
        .doc-sheet { max-width: 210mm; margin: 0 auto 1.25rem; background: #fff; padding: 14mm 14mm; border-radius: 10px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); overflow-wrap: anywhere; word-break: break-word; }
        .doc-toolbar { max-width: 210mm; margin: 0 auto 0.9rem; background: #fff; padding: 0.75rem 1.25rem; border-radius: 10px; box-shadow: 0 2px 12px rgba(0,0,0,0.05); }
        .kop-instansi { border-bottom: 3px double #0f172a; padding-bottom: 10px; margin-bottom: 18px; }
        .kop-logo { width: 64px; height: auto; flex-shrink: 0; }
        .table-meta, .table-official { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .table-meta th, .table-meta td { overflow-wrap: anywhere; word-break: break-word; font-size: 0.81rem; padding: 5px 8px; vertical-align: top; }
        .table-official th, .table-official td { border: 1px solid #334155 !important; padding: 6px 8px; vertical-align: top; font-size: 0.8rem; overflow-wrap: anywhere; word-break: break-word; line-height: 1.35; }
        .table-official th { background-color: #f1f5f9 !important; font-weight: 700; }
        .section-heading { font-size: 0.88rem; font-weight: 700; color: #082f5c; border-left: 4px solid #082f5c; padding-left: 9px; margin: 16px 0 8px; text-transform: uppercase; break-after: avoid; page-break-after: avoid; }
        .page-break-before { page-break-before: always; break-before: page; }
        .doc-card-avoid { break-inside: avoid; page-break-inside: avoid; }
        .print-cols-3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
        .print-cols-2 { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
        .print-doc-photo { width: 100%; height: 120px; object-fit: cover; display: block; }
        .print-footer-note { border-top: 1px dashed #cbd5e1; margin-top: 18px; padding-top: 6px; font-size: 0.72rem; color: #64748b; display: flex; justify-content: space-between; gap: 8px; break-inside: avoid; page-break-inside: avoid; }
        @media screen and (max-width: 767.98px) {
            .doc-sheet { padding: 1rem; border-radius: 8px; }
            .kop-instansi { flex-direction: column; text-align: center; gap: 0.5rem !important; }
            .print-cols-3 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .print-cols-2 { grid-template-columns: 1fr; }
        }
        @media print {
            body { background: #fff !important; font-size: 9.5pt; line-height: 1.35; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .print-page-wrapper { padding: 0 !important; margin: 0 !important; }
            .no-print { display: none !important; }
            .doc-sheet { box-shadow: none !important; padding: 0 !important; margin: 0 !important; max-width: 100% !important; width: 100% !important; border-radius: 0 !important; }
            .table-responsive { overflow: visible !important; }
            .table-official th, .table-official td { padding: 4px 6px; font-size: 8.3pt; }
            .table-meta th, .table-meta td { padding: 4px 6px; font-size: 8.5pt; }
            .print-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; gap: 8px !important; }
            .print-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 16px !important; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; page-break-inside: avoid; }
            @page { size: A4 portrait; margin: 13mm 12mm; }
        }
    </style>
</head>
<body>
<div class="print-page-wrapper">
    <div class="doc-toolbar d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
        <a href="<?= esc($resolvedBackUrl, 'attr') ?>" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="fas fa-arrow-left me-1"></i> <?= esc($resolvedBackLbl) ?>
        </a>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge bg-light text-dark border rounded-pill px-3 py-2">Format Cetak: A4 Portrait</span>
            <?php if (! $isPartView): ?>
                <a href="<?= route_to('workspace.admin.events.roster.print', $eventId) ?>" class="btn btn-outline-primary rounded-pill px-3">Daftar Hadir</a>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="btn btn-primary rounded-pill px-4 fw-semibold">
                <i class="fas fa-print me-1"></i> Cetak / Simpan PDF (A4)
            </button>
        </div>
    </div>

    <div class="doc-sheet">
        <?= view('main/workspace/pages/admin/event/_print_kop', ['e' => $e]) ?>

        <?php $showAccessCodeDoc = empty($isParticipantView) && ! empty($e['meeting_code']) && in_array($docType, ['undangan', 'agenda'], true); ?>
        <div class="text-center mb-3">
            <h5 class="fw-bold text-uppercase text-decoration-underline mb-1" style="color: #082f5c; font-size: 1rem;"><?= esc($docTitle) ?></h5>
            <small class="text-muted"><?= $showAccessCodeDoc ? 'Kode Akses Rapat: ' . esc((string) $e['meeting_code']) . ' &middot; ' : '' ?>Referensi: #<?= sprintf('%04d', $eventId) ?>/<?= esc($eventYear) ?></small>
        </div>

        <!-- Blok Info Dasar Rapat / Kegiatan -->
        <table class="table table-bordered table-sm mb-3 table-meta" style="border-color: #cbd5e1;">
            <colgroup>
                <col style="width: 19%;">
                <col style="width: 31%;">
                <col style="width: 18%;">
                <col style="width: 32%;">
            </colgroup>
            <tbody>
                <tr>
                    <th class="bg-light"><?= $isMeetingDoc ? 'Nama / Jenis Rapat' : 'Nama / Jenis Kegiatan' ?></th>
                    <td><strong><?= esc($e['title'] ?? '-') ?></strong> (<?= esc(\App\Services\Communication\MeetingService::formatTypeLabel((string) ($e['type'] ?? ($isMeetingDoc ? 'rapat_koordinasi' : 'webinar')))) ?>)</td>
                    <th class="bg-light">Tanggal &amp; Jam</th>
                    <?php
                    $isSamePrintDay = ! empty($e['start_at']) && ! empty($e['end_at']) && date('Y-m-d', strtotime((string) $e['start_at'])) === date('Y-m-d', strtotime((string) $e['end_at']));
                    $endTimeText = empty($e['end_at']) ? '-' : ($isSamePrintDay ? date('H:i', strtotime((string) $e['end_at'])) : $fmtDateId($e['end_at'], true));
                    ?>
                    <td><?= esc($fmtDateId($e['start_at'] ?? null, true)) ?> s.d. <?= esc($endTimeText) ?> WIB</td>
                </tr>
                <tr>
                    <th class="bg-light">Penyelenggara</th>
                    <td><?= esc(! empty($e['organizer_name']) ? $e['organizer_name'] : 'Biro PBJ Setda Provinsi Lampung') ?></td>
                    <th class="bg-light">Lokasi / Ruang</th>
                    <td><?= esc(($e['location'] ?? '') ?: (($e['meeting_url'] ?? '') ?: 'Ruang Daring / Portal BEGAWI')) ?></td>
                </tr>
                <?php if ($isMeetingDoc): ?>
                <tr>
                    <th class="bg-light">Pimpinan Rapat</th>
                    <td><?= esc((($minutes['leader_name'] ?? '') ?: ($e['meeting_leader_name'] ?? '')) ?: '-') ?></td>
                    <th class="bg-light">Notulis / Sekretaris</th>
                    <td><?= esc((($minutes['secretary_name'] ?? '') ?: ($e['meeting_secretary_name'] ?? '')) ?: $operatorName) ?></td>
                </tr>
                <?php endif; ?>
                <?php if (! empty($e['meeting_purpose'])): ?>
                    <tr>
                        <th class="bg-light">Tujuan Rapat</th>
                        <td colspan="3"><?= nl2br(esc((string) $e['meeting_purpose'])) ?></td>
                    </tr>
                <?php elseif (! $isMeetingDoc && ! empty($e['summary'])): ?>
                    <tr>
                        <th class="bg-light">Ringkasan Kegiatan</th>
                        <td colspan="3"><?= nl2br(esc((string) $e['summary'])) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if (in_array($docType, ['agenda', 'laporan_lengkap'], true)): ?>
            <div class="section-heading">Susunan Acara / Agenda <?= $isMeetingDoc ? 'Rapat' : 'Kegiatan' ?></div>
            <table class="table table-official mb-3">
                <colgroup>
                    <col style="width: 6%;">
                    <col style="width: 19%;">
                    <col style="width: 47%;">
                    <col style="width: 28%;">
                </colgroup>
                <thead>
                    <tr><th class="text-center">No</th><th class="text-center">Waktu (WIB)</th><th>Uraian Agenda</th><th>Pembicara / Pemandu</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($rundownItems)): ?>
                        <tr><td colspan="4" class="text-center text-muted">Belum ada susunan acara tercatat.</td></tr>
                    <?php else: foreach ($rundownItems as $i => $rd): ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td class="text-center font-monospace"><?= esc($rd['start_time'] ?? '') ?><?= ! empty($rd['end_time']) ? ' – ' . esc($rd['end_time']) : '' ?></td>
                            <td><strong><?= esc($rd['title'] ?? '-') ?></strong><?= ! empty($rd['description']) ? '<div class="small text-muted">' . esc($rd['description']) . '</div>' : '' ?></td>
                            <td><?= esc($rd['speaker'] ?? '-') ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if (in_array($docType, ['undangan', 'laporan_lengkap'], true)): ?>
            <div class="section-heading">Daftar Peserta / OPD yang Diundang Resmi</div>
            <table class="table table-official mb-3">
                <colgroup>
                    <col style="width: 6%;">
                    <col style="width: 21%;">
                    <col style="width: 35%;">
                    <col style="width: 38%;">
                </colgroup>
                <thead>
                    <tr><th class="text-center">No</th><th>Kategori Target</th><th>Nama Pengguna / Perangkat Daerah</th><th>Instansi / Keterangan</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($invitations)): ?>
                        <tr><td colspan="4" class="text-center text-muted"><?= $isMeetingDoc ? 'Rapat terbuka / tidak menetapkan daftar undangan khusus.' : 'Tidak menetapkan daftar undangan khusus.' ?></td></tr>
                    <?php else: foreach ($invitations as $i => $inv):
                        $invType = (string) ($inv['target_type'] ?? 'user');
                    ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td><?= $invType === 'opd' ? 'Perangkat Daerah (OPD)' : ($invType === 'manual' ? 'Manual (Non-Akun)' : 'Individu (User)') ?></td>
                            <td>
                                <strong><?= esc($invType === 'opd' ? ($inv['opd_name'] ?? '-') : ($invType === 'manual' ? ($inv['manual_name'] ?? '-') : ($inv['user_name'] ?? $inv['username'] ?? '-'))) ?></strong>
                            </td>
                            <td>
                                <?php if ($invType === 'opd'): ?>
                                    <?= esc(($inv['role_label'] ?? '') ?: 'Perwakilan OPD') ?>
                                    <?php if (! empty($inv['invited_quota'])): ?>
                                        <span class="text-muted"> &middot; Kuota: <?= (int) $inv['invited_quota'] ?></span>
                                    <?php endif; ?>
                                <?php elseif ($invType === 'manual'): ?>
                                    <?= esc(($inv['manual_institution'] ?? '') ?: '-') ?>
                                    <?php if (! empty($inv['role_label'])): ?>
                                        <span class="text-muted"> &middot; Peran: <?= esc((string) $inv['role_label']) ?></span>
                                    <?php endif; ?>
                                    <?php if (! empty($inv['manual_contact'])): ?>
                                        <span class="text-muted"> &middot; Kontak: <?= esc((string) $inv['manual_contact']) ?></span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <?= esc(($inv['user_opd_name'] ?? '') ?: (($inv['user_institution'] ?? '') ?: ($inv['email'] ?? '-'))) ?>
                                    <?php if (! empty($inv['role_label'])): ?>
                                        <span class="text-muted"> &middot; Peran: <?= esc((string) $inv['role_label']) ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php if (! empty($inv['notes'])): ?>
                                    <div class="small text-muted">Catatan: <?= esc((string) $inv['notes']) ?></div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ($docType === 'laporan_lengkap'): ?>
            <div class="section-heading <?= (! empty($rundownItems) || ! empty($invitations)) ? 'page-break-before' : '' ?>">Daftar Hadir Peserta Resmi (<?= (int) ($liveSummary['total_present'] ?? 0) ?> Hadir dari <?= (int) ($liveSummary['total_registered'] ?? count($participants)) ?> Tercatat)</div>
            <table class="table table-official mb-3">
                <colgroup>
                    <col style="width: 6%;">
                    <col style="width: 24%;">
                    <col style="width: 28%;">
                    <col style="width: 22%;">
                    <col style="width: 20%;">
                </colgroup>
                <thead>
                    <tr><th class="text-center">No</th><th>Nama Lengkap</th><th>Instansi / OPD &amp; Jabatan</th><th>Status Undangan</th><th>Kehadiran &amp; Waktu</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($participants)): ?>
                        <tr><td colspan="5" class="text-center text-muted">Belum ada peserta tercatat.</td></tr>
                    <?php else: foreach ($participants as $idx => $pr):
                        $invTxt = match ($pr['invitation_status'] ?? 'general') {
                            'invited_user'   => 'Undangan (User)',
                            'invited_opd'    => 'Undangan (OPD)',
                            'invited_manual' => 'Undangan (Manual)',
                            'uninvited'      => 'Non-Undangan' . (! empty($pr['participation_reason']) ? ' — ' . $pr['participation_reason'] : ''),
                            default          => 'Peserta Rapat',
                        };
                        $attStatusText = match (strtolower((string) ($pr['attendance_status'] ?? ''))) {
                            'present' => 'Hadir',
                            'excused' => 'Izin',
                            'absent'  => 'Tidak Hadir',
                            default   => 'Terdaftar',
                        };
                        $isGuestRowPr = ! empty($pr['is_guest']) || (int) ($pr['user_id'] ?? 0) <= 0;
                        $prContactTxt = trim(implode(' · ', array_filter([
                            ! empty($pr['nip']) && $pr['nip'] !== '-' ? ('ID: ' . $pr['nip']) : '',
                            $pr['email'] ?? '',
                            $pr['phone'] ?? ($pr['guest_phone'] ?? ''),
                        ])));
                    ?>
                        <tr>
                            <td class="text-center"><?= $idx + 1 ?></td>
                            <td>
                                <strong><?= esc($pr['user_full_name'] ?: ($pr['guest_name'] ?? $pr['username'] ?? '-')) ?></strong>
                                <?php if ($isGuestRowPr): ?>
                                    <span class="text-muted small"> (Manual Non-Akun)</span>
                                <?php endif; ?>
                                <?php if ($prContactTxt !== ''): ?>
                                    <div class="small text-muted"><?= esc($prContactTxt) ?></div>
                                <?php endif; ?>
                            </td>
                            <td><?= esc($pr['resolved_instansi'] ?? '-') ?><?= ! empty($pr['resolved_jabatan']) && $pr['resolved_jabatan'] !== '-' ? ' · ' . esc($pr['resolved_jabatan']) : '' ?></td>
                            <td><?= esc($invTxt) ?></td>
                            <td class="text-center font-monospace"><?= esc($attStatusText) ?><?= ! empty($pr['attendance_recorded_at']) ? ' · ' . date('H:i:s', strtotime((string) $pr['attendance_recorded_at'])) . ' WIB' : '' ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
            <?php
            $unarrOpds  = (array) ($liveSummary['not_arrived_opds'] ?? []);
            $unarrUsers = (array) ($liveSummary['not_arrived_users'] ?? []);
            if ($unarrOpds !== [] || $unarrUsers !== []):
            ?>
                <div class="small text-muted mb-3">
                    <strong>Rekap Undangan Belum Hadir:</strong>
                    <?php
                    $missItems = [];
                    foreach ($unarrOpds as $uo) {
                        $missItems[] = '[OPD] ' . (string) ($uo['opd_name'] ?? '-');
                    }
                    foreach ($unarrUsers as $uu) {
                        $missItems[] = (($uu['source'] ?? '') === 'manual' ? '[Manual] ' : '') . (string) ($uu['name'] ?? '-');
                    }
                    echo esc(implode('; ', $missItems));
                    ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (in_array($docType, ['notulen', 'laporan_lengkap', 'ringkasan_peserta'], true)): ?>
            <div class="section-heading">Notulen, Pembahasan &amp; Keputusan Rapat</div>
            <?php if (! empty($minutes['opening_note'])): ?>
                <p class="small mb-2"><strong>Pengantar Rapat:</strong><br><?= nl2br(esc((string) $minutes['opening_note'])) ?></p>
            <?php endif; ?>
            <?php if (! empty($minutes['discussion_list'])): ?>
                <table class="table table-official mb-3">
                    <colgroup>
                        <col style="width: 6%;">
                        <col style="width: 22%;">
                        <col style="width: 40%;">
                        <col style="width: 32%;">
                    </colgroup>
                    <thead>
                        <tr><th class="text-center">No</th><th>Pokok Bahasan</th><th>Catatan Pembahasan</th><th>Keputusan / Arahan</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($minutes['discussion_list'] as $i => $d): ?>
                            <tr>
                                <td class="text-center"><?= $i + 1 ?></td>
                                <td><strong><?= esc($d['topic'] ?? '-') ?></strong><?= ! empty($d['presenter']) ? '<div class="small text-muted">' . esc($d['presenter']) . '</div>' : '' ?></td>
                                <td><?= nl2br(esc((string) ($d['notes'] ?? '-'))) ?></td>
                                <td><?= nl2br(esc((string) ($d['decision'] ?? '-'))) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="small text-muted fst-italic mb-2">Belum ada rincian topik pembahasan yang dicatat pada notulen.</p>
            <?php endif; ?>
            <div class="p-3 rounded-3 border bg-light mb-3 small">
                <div class="mb-2"><strong>Kesimpulan Rapat:</strong><br><?= nl2br(esc((string) ($minutes['summary_conclusion'] ?: '-'))) ?></div>
                <div><strong>Keputusan Rapat:</strong><br><?= nl2br(esc((string) ($minutes['formal_decisions'] ?: '-'))) ?></div>
            </div>
            <?php if (! empty($minutes['report_summary'])): ?>
                <div class="p-3 rounded-3 border mb-3 small">
                    <strong>Ringkasan Laporan Pelaksanaan Rapat:</strong><br><?= nl2br(esc((string) $minutes['report_summary'])) ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php $baSigs = $minutes['signatory_list'] ?? []; ?>
        <?php if (in_array($docType, ['berita_acara', 'laporan_lengkap', 'ringkasan_peserta'], true) && ($docType === 'berita_acara' || ! empty($minutes['ba_enabled']))): ?>
            <div class="section-heading">Berita Acara Rapat</div>
            <div class="p-3 border rounded-3 mb-3 small">
                <div class="mb-2">
                    <strong>Nomor Berita Acara:</strong> <?= esc($minutes['ba_number'] ?: 'BA-RAPAT/PBJ/' . $eventYear . '/' . $eventId) ?>
                    &middot; <strong>Tanggal:</strong> <?= esc(! empty($minutes['ba_date']) ? $fmtDateId((string) $minutes['ba_date']) : $fmtDateId(date('Y-m-d'))) ?>
                </div>
                <div><?= nl2br(esc((string) ($minutes['ba_notes'] ?: ($minutes['formal_decisions'] ?: 'Para peserta rapat menyepakati hasil pembahasan dan keputusan sebagaimana tercantum dalam notulen rapat ini.')))) ?></div>
                <?php if (! empty($baSigs)): ?>
                    <div class="print-cols-3 mt-3 pt-2 border-top">
                        <?php foreach ($baSigs as $sig): ?>
                            <div class="doc-card-avoid">
                                <div class="text-muted small"><?= esc(($sig['role'] ?? '') ?: 'Saksi / Pihak Penandatangan') ?></div>
                                <div class="mt-4 pt-2 fw-bold text-decoration-underline"><?= esc(($sig['name'] ?? '') ?: '....................') ?></div>
                                <?php if (! empty($sig['nip'])): ?><div class="text-muted" style="font-size: 0.74rem;">NIP. <?= esc((string) $sig['nip']) ?></div><?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php
        $publishedPolls = array_values(array_filter($polls, static fn (array $pl): bool => ($pl['status'] ?? '') !== 'draft'));
        if (! empty($publishedPolls) && in_array($docType, ['laporan_lengkap', 'ringkasan_peserta'], true)): ?>
            <div class="section-heading">Rekapitulasi Polling Keputusan Rapat</div>
            <?php foreach ($publishedPolls as $p): ?>
                <div class="p-2 border rounded-2 mb-2 small doc-card-avoid">
                    <strong><?= esc($p['question']) ?></strong> (Total <?= (int) ($p['total_voters'] ?? 0) ?> pemilih)
                    <ul class="mb-0 mt-1">
                        <?php foreach ($p['options'] as $o): ?>
                            <li><?= esc($o['label']) ?>: <strong><?= (int) $o['vote_count'] ?> suara</strong> (<?= (float) $o['percentage'] ?>%)</li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if (in_array($docType, ['rtl', 'laporan_lengkap', 'ringkasan_peserta'], true)): ?>
            <div class="section-heading">Matriks Rencana Tindak Lanjut (RTL)</div>
            <table class="table table-official mb-3">
                <colgroup>
                    <col style="width: 6%;">
                    <col style="width: 36%;">
                    <col style="width: 28%;">
                    <col style="width: 15%;">
                    <col style="width: 15%;">
                </colgroup>
                <thead>
                    <tr><th class="text-center">No</th><th>Rencana Tindak Lanjut &amp; Uraian</th><th>Penanggung Jawab (PIC)</th><th class="text-center">Target</th><th class="text-center">Status</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($rtlItems)): ?>
                        <tr><td colspan="5" class="text-center text-muted">Belum ada item tindak lanjut tercatat.</td></tr>
                    <?php else: foreach ($rtlItems as $i => $rtl):
                        $picLbl = trim(implode(' / ', array_filter([$rtl['pic_opd_name'] ?? '', $rtl['pic_user_name'] ?? '', $rtl['pic_custom_name'] ?? '']))) ?: '-';
                        $stLbl = match ($rtl['progress_status'] ?? 'pending') {
                            'completed'   => 'Selesai',
                            'in_progress' => 'Dalam Proses',
                            default       => 'Belum Mulai',
                        };
                    ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td><strong><?= esc($rtl['title']) ?></strong><?= ! empty($rtl['action_description']) ? '<div class="small text-muted">' . esc($rtl['action_description']) . '</div>' : '' ?></td>
                            <td><?= esc($picLbl) ?></td>
                            <td class="text-center"><?= esc($fmtDateId($rtl['due_date'] ?? null, false, true)) ?></td>
                            <td class="text-center fw-semibold"><?= esc($stLbl) ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if (in_array($docType, ['dokumentasi', 'laporan_lengkap', 'ringkasan_peserta'], true)):
            $imgDocs   = array_values(array_filter($docs, static fn ($d) => in_array(strtolower((string) ($d['extension'] ?? '')), ['jpg', 'jpeg', 'png', 'webp'], true)));
            $otherDocs = array_values(array_filter($docs, static fn ($d) => ! in_array(strtolower((string) ($d['extension'] ?? '')), ['jpg', 'jpeg', 'png', 'webp'], true)));
            $recPrintLinks = $minutes['recording_list'] ?? [];
        ?>
            <?php if (in_array($docType, ['dokumentasi', 'laporan_lengkap'], true) || $imgDocs !== [] || $otherDocs !== [] || $recPrintLinks !== []): ?>
                <div class="section-heading <?= ($docType === 'laporan_lengkap' && $imgDocs !== []) ? 'page-break-before' : '' ?>">Lampiran Dokumentasi &amp; Rekaman Rapat</div>
                <?php if ($imgDocs === [] && $otherDocs === [] && $recPrintLinks === []): ?>
                    <p class="small text-muted">Belum ada foto atau berkas dokumentasi dilampirkan.</p>
                <?php endif; ?>
                <?php if ($imgDocs !== []): ?>
                    <div class="print-cols-3 mb-3">
                        <?php foreach ($imgDocs as $doc): ?>
                            <div class="doc-card-avoid">
                                <div class="border rounded-2 overflow-hidden">
                                    <img src="<?= esc(site_url('file/' . (int) $doc['id']), 'attr') ?>" alt="<?= esc($doc['caption'], 'attr') ?>" class="print-doc-photo">
                                    <div class="p-2 small text-center bg-light fw-semibold"><?= esc($doc['caption']) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                <?php if ($otherDocs !== []): ?>
                    <ul class="small mb-2">
                        <?php foreach ($otherDocs as $od): ?>
                            <li><strong>[<?= esc(strtoupper((string) ($od['extension'] ?? 'FILE'))) ?>]</strong> <?= esc($od['caption'] ?? $od['original_name'] ?? 'Dokumen Pendukung') ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <?php if ($recPrintLinks !== []): ?>
                    <ul class="small mb-3">
                        <?php foreach ($recPrintLinks as $rl): ?>
                            <li><strong>Tautan Rekaman (<?= esc($rl['platform'] ?? 'Video') ?>):</strong> <?= esc($rl['title'] ?? 'Rekaman Rapat') ?> &mdash; <span class="font-monospace text-break"><?= esc($rl['url'] ?? '') ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>

        <?php
        $skipBottomDualSig = ($docType === 'berita_acara' && ! empty($baSigs));
        $compactSingleSig  = in_array($docType, ['agenda', 'undangan', 'dokumentasi'], true);
        if (! $skipBottomDualSig):
            if ($compactSingleSig):
        ?>
            <div class="mt-4 pt-2 d-flex justify-content-end doc-card-avoid" style="font-size: 0.82rem;">
                <div class="text-end" style="min-width: 240px;">
                    <p class="mb-1">Bandar Lampung, <?= esc($fmtDateId(date('Y-m-d'))) ?></p>
                    <p class="fw-bold mb-4 pb-3"><?= esc($isMeetingDoc ? ((($minutes['secretary_title'] ?? '') ?: ($e['meeting_secretary_title'] ?? '')) ?: 'Notulis / Penyelenggara Rapat') : 'Panitia / Penyelenggara Kegiatan') ?></p>
                    <strong class="d-block text-decoration-underline"><?= esc($isMeetingDoc ? ((($minutes['secretary_name'] ?? '') ?: ($e['meeting_secretary_name'] ?? '')) ?: $operatorName) : (! empty($e['organizer_name']) ? $e['organizer_name'] : $operatorName)) ?></strong>
                </div>
            </div>
        <?php else: ?>
            <div class="print-cols-2 mt-4 pt-3 doc-card-avoid" style="font-size: 0.82rem;">
                <div>
                    <p class="mb-1">Mengetahui,</p>
                    <p class="fw-bold mb-5 pb-3"><?= esc((($minutes['leader_title'] ?? '') ?: ($e['meeting_leader_title'] ?? '')) ?: 'Pimpinan Rapat') ?></p>
                    <strong class="d-block text-decoration-underline"><?= esc((($minutes['leader_name'] ?? '') ?: ($e['meeting_leader_name'] ?? '')) ?: '..............................') ?></strong>
                </div>
                <div class="text-end">
                    <p class="mb-1">Bandar Lampung, <?= esc($fmtDateId(date('Y-m-d'))) ?></p>
                    <p class="fw-bold mb-5 pb-3"><?= esc((($minutes['secretary_title'] ?? '') ?: ($e['meeting_secretary_title'] ?? '')) ?: 'Notulis / Sekretaris Rapat') ?></p>
                    <strong class="d-block text-decoration-underline"><?= esc((($minutes['secretary_name'] ?? '') ?: ($e['meeting_secretary_name'] ?? '')) ?: $operatorName) ?></strong>
                </div>
            </div>
        <?php
            endif;
        endif;
        ?>

        <div class="print-footer-note">
            <span>Portal BEGAWI Pengadaan &middot; Biro PBJ Setda Provinsi Lampung</span>
            <span>Dicetak: <?= esc($fmtDateId(date('Y-m-d H:i'), true)) ?> WIB</span>
        </div>
    </div>
</div>
</body>
</html>
