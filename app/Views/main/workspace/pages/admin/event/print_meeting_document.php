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

$docTitle = match ($docType) {
    'agenda'            => 'Agenda & Susunan Acara Rapat Kedinasan',
    'undangan'          => 'Daftar Peserta Diundang Resmi',
    'notulen'           => 'Notulen & Kesimpulan Rapat Kedinasan',
    'ringkasan_peserta' => 'Ringkasan Notulen & Tindak Lanjut Rapat',
    'berita_acara'      => 'Berita Acara Hasil Rapat Kedinasan',
    'rtl'               => 'Matriks Rencana Tindak Lanjut (RTL) Rapat',
    'dokumentasi'       => 'Lampiran Dokumentasi Kegiatan Rapat',
    'laporan_lengkap'   => 'Laporan Pelaksanaan Rapat Kedinasan Terpadu',
    default             => 'Dokumen Rapat Kedinasan',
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
$isLandscape = in_array($docType, ['rtl'], true);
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
        body { background-color: #f8fafc; color: #1e293b; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .doc-sheet { max-width: 1000px; margin: 1.5rem auto; background: #fff; padding: 2.5rem 3rem; border-radius: 12px; box-shadow: 0 4px 20px rgba(0,0,0,0.06); }
        .kop-instansi { border-bottom: 3px double #0f172a; padding-bottom: 12px; margin-bottom: 22px; }
        .kop-logo { width: 76px; height: auto; }
        .table-official th, .table-official td { border: 1px solid #334155 !important; padding: 7px 9px; vertical-align: top; font-size: 0.84rem; }
        .table-official th { background-color: #f1f5f9 !important; font-weight: 700; }
        .section-heading { font-size: 0.95rem; font-weight: 700; color: #082f5c; border-left: 4px solid #082f5c; padding-left: 10px; margin: 18px 0 10px; text-transform: uppercase; break-after: avoid; page-break-after: avoid; }
        .page-break-before { page-break-before: always; break-before: page; }
        .doc-card-avoid { break-inside: avoid; page-break-inside: avoid; }
        @media print {
            body { background: #fff !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .no-print { display: none !important; }
            .doc-sheet { box-shadow: none !important; padding: 0 !important; margin: 0 !important; max-width: 100% !important; border-radius: 0 !important; }
            .table-responsive { overflow: visible !important; }
            thead { display: table-header-group; }
            tr { break-inside: avoid; page-break-inside: avoid; }
            @page { size: A4 <?= $isLandscape ? 'landscape' : 'portrait' ?>; margin: 14mm 12mm; }
        }
    </style>
</head>
<body>
<div class="container-fluid py-3">
    <div class="doc-sheet py-3 px-4 mb-3 d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
        <a href="<?= esc($resolvedBackUrl, 'attr') ?>" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="fas fa-arrow-left me-1"></i> <?= esc($resolvedBackLbl) ?>
        </a>
        <div class="d-flex flex-wrap gap-2">
            <?php if (! $isPartView): ?>
                <a href="<?= route_to('workspace.admin.events.roster.print', $eventId) ?>" class="btn btn-outline-primary rounded-pill px-3">Daftar Hadir</a>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="btn btn-primary rounded-pill px-4 fw-semibold">
                <i class="fas fa-print me-1"></i> Cetak / Simpan PDF
            </button>
        </div>
    </div>

    <div class="doc-sheet">
        <div class="kop-instansi d-flex align-items-center gap-4">
            <img src="<?= base_url('assets/main/images/logo/lampung.png') ?>" alt="Logo Pemprov Lampung" class="kop-logo" onerror="this.onerror=null;this.src='https://upload.wikimedia.org/wikipedia/commons/d/dd/Lampung_coa.png';">
            <div class="text-center flex-grow-1">
                <h6 class="text-uppercase fw-bold mb-0 text-muted" style="letter-spacing: 1px; font-size: 0.85rem;">Pemerintah Provinsi Lampung</h6>
                <h4 class="text-uppercase fw-bold mb-0" style="color: #082f5c;">Sekretariat Daerah</h4>
                <h5 class="text-uppercase fw-bold mb-1" style="color: #082f5c;"><?= esc(! empty($e['organizer_name']) ? $e['organizer_name'] : 'Biro Pengadaan Barang dan Jasa') ?></h5>
                <p class="mb-0 small text-muted" style="font-size: 0.74rem;">Jl. Wolter Monginsidi No. 69, Bandar Lampung &middot; Portal Resmi BEGAWI Pengadaan</p>
            </div>
        </div>

        <div class="text-center mb-4">
            <h5 class="fw-bold text-uppercase text-decoration-underline mb-1" style="color: #082f5c;"><?= esc($docTitle) ?></h5>
            <small class="text-muted"><?= (empty($isParticipantView) && ! empty($e['meeting_code'])) ? 'Kode Akses Rapat: ' . esc((string) $e['meeting_code']) : 'Referensi Rapat: #' . sprintf('%04d', $eventId) . '/' . date('Y') ?></small>
        </div>

        <!-- Blok Info Dasar Rapat -->
        <table class="table table-bordered table-sm mb-4 small" style="border-color: #cbd5e1;">
            <tbody>
                <tr>
                    <th class="bg-light" style="width: 22%;">Nama / Jenis Rapat</th>
                    <td style="width: 34%;"><strong><?= esc($e['title'] ?? '-') ?></strong> (<?= esc(\App\Services\Communication\MeetingService::formatTypeLabel((string) ($e['type'] ?? 'rapat_koordinasi'))) ?>)</td>
                    <th class="bg-light" style="width: 18%;">Tanggal &amp; Jam</th>
                    <td><?= esc($fmtDateId($e['start_at'] ?? null, true)) ?> s.d. <?= ! empty($e['end_at']) ? date('H:i', strtotime((string) $e['end_at'])) : '-' ?> WIB</td>
                </tr>
                <tr>
                    <th class="bg-light">Penyelenggara</th>
                    <td><?= esc(! empty($e['organizer_name']) ? $e['organizer_name'] : 'Biro PBJ Setda Provinsi Lampung') ?></td>
                    <th class="bg-light">Lokasi / Ruang</th>
                    <td><?= esc(($e['location'] ?? '') ?: (($e['meeting_url'] ?? '') ?: 'Ruang Rapat Daring/Offline')) ?></td>
                </tr>
                <tr>
                    <th class="bg-light">Pimpinan Rapat</th>
                    <td><?= esc((($minutes['leader_name'] ?? '') ?: ($e['meeting_leader_name'] ?? '')) ?: '-') ?></td>
                    <th class="bg-light">Notulis / Sekretaris</th>
                    <td><?= esc((($minutes['secretary_name'] ?? '') ?: ($e['meeting_secretary_name'] ?? '')) ?: $operatorName) ?></td>
                </tr>
                <?php if (! empty($e['meeting_purpose'])): ?>
                    <tr>
                        <th class="bg-light">Tujuan Rapat</th>
                        <td colspan="3"><?= nl2br(esc((string) $e['meeting_purpose'])) ?></td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if (in_array($docType, ['agenda', 'laporan_lengkap'], true)): ?>
            <div class="section-heading">Susunan Acara / Agenda Rapat</div>
            <table class="table table-official w-100 mb-3">
                <thead>
                    <tr><th width="45">No</th><th width="130">Waktu (WIB)</th><th>Uraian Agenda</th><th width="190">Pembicara / Pemandu</th></tr>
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
            <table class="table table-official w-100 mb-3">
                <thead>
                    <tr><th width="45">No</th><th width="150">Kategori Target</th><th>Nama Pengguna / Perangkat Daerah</th><th>Instansi / Keterangan</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($invitations)): ?>
                        <tr><td colspan="4" class="text-center text-muted">Rapat terbuka / tidak menetapkan daftar undangan khusus.</td></tr>
                    <?php else: foreach ($invitations as $i => $inv): ?>
                        <tr>
                            <td class="text-center"><?= $i + 1 ?></td>
                            <td><?= ($inv['target_type'] ?? '') === 'opd' ? 'Perangkat Daerah (OPD)' : 'Individu (User)' ?></td>
                            <td><strong><?= esc(($inv['target_type'] ?? '') === 'opd' ? ($inv['opd_name'] ?? '-') : ($inv['user_name'] ?? $inv['username'] ?? '-')) ?></strong></td>
                            <td>
                                <?php if (($inv['target_type'] ?? '') === 'opd'): ?>
                                    <?= esc(($inv['role_label'] ?? '') ?: 'Perwakilan OPD') ?>
                                <?php else: ?>
                                    <?= esc(($inv['user_opd_name'] ?? '') ?: (($inv['user_institution'] ?? '') ?: ($inv['email'] ?? '-'))) ?>
                                    <?php if (! empty($inv['role_label'])): ?>
                                        <span class="text-muted"> &middot; Peran: <?= esc((string) $inv['role_label']) ?></span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if ($docType === 'laporan_lengkap'): ?>
            <div class="section-heading">Daftar Hadir Peserta Resmi (<?= (int) ($liveSummary['total_present'] ?? 0) ?> Hadir dari <?= (int) ($liveSummary['total_registered'] ?? count($participants)) ?> Tercatat)</div>
            <table class="table table-official w-100 mb-3">
                <thead>
                    <tr><th width="45">No</th><th>Nama Lengkap</th><th>Instansi / OPD &amp; Jabatan</th><th>Status Undangan</th><th>Kehadiran &amp; Waktu</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($participants)): ?>
                        <tr><td colspan="5" class="text-center text-muted">Belum ada peserta hadir.</td></tr>
                    <?php else: foreach ($participants as $idx => $pr):
                        $invTxt = match ($pr['invitation_status'] ?? 'general') {
                            'invited_user' => 'Undangan (User)',
                            'invited_opd'  => 'Undangan (OPD)',
                            'uninvited'    => 'Non-Undangan' . (! empty($pr['participation_reason']) ? ' — ' . $pr['participation_reason'] : ''),
                            default        => 'Peserta Rapat',
                        };
                        $attStatusText = match (strtolower((string) ($pr['attendance_status'] ?? ''))) {
                            'present' => 'Hadir',
                            'excused' => 'Izin',
                            'absent'  => 'Tidak Hadir',
                            default   => 'Terdaftar',
                        };
                    ?>
                        <tr>
                            <td class="text-center"><?= $idx + 1 ?></td>
                            <td><strong><?= esc($pr['user_full_name'] ?: $pr['username']) ?></strong></td>
                            <td><?= esc($pr['resolved_instansi'] ?? '-') ?><?= ! empty($pr['resolved_jabatan']) && $pr['resolved_jabatan'] !== '-' ? ' · ' . esc($pr['resolved_jabatan']) : '' ?></td>
                            <td><?= esc($invTxt) ?></td>
                            <td class="text-center font-monospace"><?= esc($attStatusText) ?><?= ! empty($pr['attendance_recorded_at']) ? ' · ' . date('H:i:s', strtotime((string) $pr['attendance_recorded_at'])) : '' ?></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <?php if (in_array($docType, ['notulen', 'laporan_lengkap', 'ringkasan_peserta'], true)): ?>
            <div class="section-heading">Notulen, Pembahasan &amp; Keputusan Rapat</div>
            <?php if (! empty($minutes['opening_note'])): ?>
                <p class="small mb-2"><strong>Pengantar Rapat:</strong><br><?= nl2br(esc((string) $minutes['opening_note'])) ?></p>
            <?php endif; ?>
            <?php if (! empty($minutes['discussion_list'])): ?>
                <table class="table table-official w-100 mb-3">
                    <thead>
                        <tr><th width="45">No</th><th width="200">Pokok Bahasan</th><th>Catatan Pembahasan</th><th width="240">Keputusan / Arahan</th></tr>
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
            <div class="p-3 rounded-3 border bg-light mb-3 small doc-card-avoid">
                <div class="mb-2"><strong>Kesimpulan Rapat:</strong><br><?= nl2br(esc((string) ($minutes['summary_conclusion'] ?: '-'))) ?></div>
                <div><strong>Keputusan Rapat:</strong><br><?= nl2br(esc((string) ($minutes['formal_decisions'] ?: '-'))) ?></div>
            </div>
            <?php if (! empty($minutes['report_summary'])): ?>
                <div class="p-3 rounded-3 border mb-3 small doc-card-avoid">
                    <strong>Ringkasan Laporan Pelaksanaan Rapat:</strong><br><?= nl2br(esc((string) $minutes['report_summary'])) ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <?php if (in_array($docType, ['berita_acara', 'laporan_lengkap', 'ringkasan_peserta'], true) && ($docType === 'berita_acara' || ! empty($minutes['ba_enabled']))): ?>
            <div class="section-heading">Berita Acara Rapat</div>
            <div class="p-3 border rounded-3 mb-3 small doc-card-avoid">
                <div class="mb-2">
                    <strong>Nomor Berita Acara:</strong> <?= esc($minutes['ba_number'] ?: 'BA-RAPAT/PBJ/' . date('Y') . '/' . $eventId) ?>
                    &middot; <strong>Tanggal:</strong> <?= esc(! empty($minutes['ba_date']) ? $fmtDateId((string) $minutes['ba_date']) : $fmtDateId(date('Y-m-d'))) ?>
                </div>
                <div><?= nl2br(esc((string) ($minutes['ba_notes'] ?: ($minutes['formal_decisions'] ?: 'Para peserta rapat menyepakati hasil pembahasan dan keputusan sebagaimana tercantum dalam notulen rapat ini.')))) ?></div>
                <?php $baSigs = $minutes['signatory_list'] ?? []; ?>
                <?php if (! empty($baSigs)): ?>
                    <div class="row g-3 mt-3 pt-2 border-top">
                        <?php foreach ($baSigs as $sig): ?>
                            <div class="col-6 col-md-4 doc-card-avoid">
                                <div class="text-muted small"><?= esc(($sig['role'] ?? '') ?: 'Saksi / Pihak Penandatangan') ?></div>
                                <div class="mt-4 pt-2 fw-bold text-decoration-underline"><?= esc(($sig['name'] ?? '') ?: '....................') ?></div>
                                <?php if (! empty($sig['nip'])): ?><div class="text-muted" style="font-size: 0.76rem;">NIP. <?= esc((string) $sig['nip']) ?></div><?php endif; ?>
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
            <table class="table table-official w-100 mb-3">
                <thead>
                    <tr><th width="45">No</th><th>Rencana Tindak Lanjut &amp; Uraian</th><th width="200">Penanggung Jawab (PIC)</th><th width="110">Target Selesai</th><th width="110">Status</th></tr>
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
                <div class="section-heading">Lampiran Dokumentasi &amp; Rekaman Rapat</div>
                <?php if ($imgDocs === [] && $otherDocs === [] && $recPrintLinks === []): ?>
                    <p class="small text-muted">Belum ada foto atau berkas dokumentasi dilampirkan.</p>
                <?php endif; ?>
                <?php if ($imgDocs !== []): ?>
                    <div class="row g-3 mb-3">
                        <?php foreach ($imgDocs as $doc): ?>
                            <div class="col-6 col-md-4 doc-card-avoid">
                                <div class="border rounded-2 overflow-hidden">
                                    <img src="<?= esc(site_url('file/' . (int) $doc['id']), 'attr') ?>" alt="<?= esc($doc['caption'], 'attr') ?>" style="width:100%; height:170px; object-fit:cover;">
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
                            <li><strong>Tautan Rekaman (<?= esc($rl['platform'] ?? 'Video') ?>):</strong> <?= esc($rl['title'] ?? 'Rekaman Rapat') ?> &mdash; <span class="font-monospace"><?= esc($rl['url'] ?? '') ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            <?php endif; ?>
        <?php endif; ?>

        <div class="row mt-5 pt-3 doc-card-avoid" style="font-size: 0.85rem;">
            <div class="col-6">
                <p class="mb-1">Mengetahui,</p>
                <p class="fw-bold mb-5 pb-4"><?= esc((($minutes['leader_title'] ?? '') ?: ($e['meeting_leader_title'] ?? '')) ?: 'Pimpinan Rapat') ?></p>
                <strong class="d-block text-decoration-underline"><?= esc((($minutes['leader_name'] ?? '') ?: ($e['meeting_leader_name'] ?? '')) ?: '..............................') ?></strong>
            </div>
            <div class="col-6 text-end">
                <p class="mb-1">Bandar Lampung, <?= esc($fmtDateId(date('Y-m-d'))) ?></p>
                <p class="fw-bold mb-5 pb-4"><?= esc((($minutes['secretary_title'] ?? '') ?: ($e['meeting_secretary_title'] ?? '')) ?: 'Notulis / Sekretaris Rapat') ?></p>
                <strong class="d-block text-decoration-underline"><?= esc((($minutes['secretary_name'] ?? '') ?: ($e['meeting_secretary_name'] ?? '')) ?: $operatorName) ?></strong>
            </div>
        </div>
    </div>
</div>
</body>
</html>
