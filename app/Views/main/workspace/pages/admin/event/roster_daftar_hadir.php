<?php
/**
 * Lembar Daftar Hadir Resmi Event PBJ (Print-Ready Roster)
 * Standar Administrasi Biro PBJ Sekretariat Daerah Pemprov Lampung
 */
$e            = $event ?? [];
$participants = $participants ?? [];
$stats        = $stats ?? [];
$operatorName = $operatorName ?? 'Administrator PBJ Pemprov Lampung';
$fmtRosterDate = static function (?string $dt): string {
    if (empty($dt)) {
        return '-';
    }
    $ts = strtotime((string) $dt);
    if ($ts === false) {
        return '-';
    }
    $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return date('d', $ts) . ' ' . ($months[(int) date('n', $ts)] ?? date('F', $ts)) . ' ' . date('Y', $ts);
};
$eventYear    = ! empty($e['start_at']) ? date('Y', strtotime((string) $e['start_at'])) : date('Y');
$isMeetingDoc = (($e['event_category'] ?? 'event') === 'rapat');
$rosterTitle  = $isMeetingDoc ? 'Daftar Hadir Resmi Rapat Kedinasan' : 'Daftar Hadir Resmi Peserta Kegiatan PBJ';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($rosterTitle) ?>: <?= esc($e['title'] ?? 'Event PBJ') ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/main/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/main/css/font-awesome-all.css') ?>">
    <style>
        body {
            background-color: #f1f5f9;
            color: #1e293b;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        .print-page-wrapper {
            padding: 1rem 0.75rem;
        }
        .roster-toolbar {
            max-width: 210mm;
            margin: 0 auto 0.9rem;
            background: #ffffff;
            padding: 0.75rem 1.25rem;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,0.05);
        }
        .roster-sheet {
            max-width: 210mm;
            margin: 0 auto 1.25rem;
            background: #ffffff;
            padding: 13mm 12mm;
            border-radius: 10px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.06);
        }
        .kop-instansi {
            border-bottom: 3px double #0f172a;
            padding-bottom: 10px;
            margin-bottom: 16px;
        }
        .kop-logo {
            width: 64px;
            height: auto;
            flex-shrink: 0;
        }
        .roster-meta-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 6px 14px;
            font-size: 0.79rem;
        }
        .roster-meta-row {
            display: flex;
            min-width: 0;
        }
        .roster-meta-lbl {
            color: #64748b;
            flex-shrink: 0;
            width: 112px;
        }
        .roster-meta-val {
            min-width: 0;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .text-navy { color: #082f5c !important; }
        .roster-footer-bar { break-inside: avoid; page-break-inside: avoid; }
        .table-roster {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }
        .table-roster th, .table-roster td {
            border: 1px solid #334155 !important;
            padding: 5px 6px;
            vertical-align: middle;
            font-size: 0.75rem;
            line-height: 1.28;
            overflow-wrap: anywhere;
            word-break: break-word;
        }
        .text-navy { color: #082f5c !important; }
        .roster-footer-bar { break-inside: avoid; page-break-inside: avoid; }
        .table-roster th {
            background-color: #f1f5f9 !important;
            font-weight: 700;
            text-align: center;
        }
        .roster-sign-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 18px;
            font-size: 0.81rem;
            break-inside: avoid;
            page-break-inside: avoid;
        }
        @media screen and (max-width: 767.98px) {
            .roster-sheet {
                margin: 0 auto 0.75rem;
                padding: 1rem;
                border-radius: 10px;
            }
            .kop-instansi {
                flex-direction: column;
                text-align: center;
                gap: 0.5rem !important;
            }
            .kop-logo {
                width: 56px;
            }
            .roster-meta-grid, .roster-sign-grid {
                grid-template-columns: 1fr;
            }
        }
        @media print {
            body {
                background: #ffffff !important;
                padding: 0 !important;
                font-size: 9pt;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
            .print-page-wrapper {
                padding: 0 !important;
                margin: 0 !important;
            }
            .no-print {
                display: none !important;
            }
            .roster-sheet {
                box-shadow: none !important;
                padding: 0 !important;
                margin: 0 !important;
                max-width: 100% !important;
                width: 100% !important;
                border-radius: 0 !important;
            }
            .roster-meta-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
                gap: 4px 12px !important;
                font-size: 7.8pt !important;
            }
            .roster-sign-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
            }
            .table-responsive {
                overflow: visible !important;
            }
            .table-roster th, .table-roster td {
                padding: 4px 5px;
                font-size: 7.4pt;
                line-height: 1.24;
            }
            thead {
                display: table-header-group;
            }
            tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }
            @page {
                size: A4 portrait;
                margin: 12mm 11mm 12mm 11mm;
            }
        }
    </style>
</head>
<body>

<div class="print-page-wrapper">
    <?php
    $resolvedBackUrl = $backUrl ?? (route_to('workspace.admin.events.detail', (int) ($e['id'] ?? 0)) . '?tab=' . ($isMeetingDoc ? 'daftar_hadir' : 'peserta'));
    $resolvedBackLbl = $backLabel ?? 'Kembali ke Studio Peserta';
    ?>
    <div class="roster-toolbar d-flex flex-wrap justify-content-between align-items-center gap-2 no-print">
        <a href="<?= esc($resolvedBackUrl, 'attr') ?>" class="btn btn-outline-secondary rounded-pill px-3" style="min-height: 44px; display: inline-flex; align-items: center;">
            <i class="fas fa-arrow-left me-1"></i> <?= esc($resolvedBackLbl) ?>
        </a>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <span class="badge bg-light text-dark border rounded-pill px-3 py-2">Format Cetak: A4 Portrait</span>
            <?php if ($isMeetingDoc):
                $incUnarr = ! empty($includeUnarrived);
                $toggleUnarrUrl = route_to('workspace.admin.events.roster.print', (int) ($e['id'] ?? 0)) . ($incUnarr ? '' : '?include_unarrived=1');
            ?>
                <a href="<?= esc($toggleUnarrUrl, 'attr') ?>" class="btn btn-sm <?= $incUnarr ? 'btn-info text-white' : 'btn-outline-info' ?> rounded-pill px-3 fw-semibold" style="min-height: 44px; display: inline-flex; align-items: center;">
                    <i class="fas fa-user-clock me-1"></i><?= $incUnarr ? 'Sembunyikan Belum Hadir' : 'Sertakan Undangan Belum Hadir' ?>
                </a>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="btn btn-primary rounded-pill px-4 fw-semibold shadow-sm" style="min-height: 44px;">
                <i class="fas fa-print me-1"></i> Cetak Dokumen / Simpan PDF (A4)
            </button>
        </div>
    </div>

    <div class="roster-sheet">
        <?= view('main/workspace/pages/admin/event/_print_kop', ['e' => $e]) ?>

        <div class="text-center mb-3">
            <h5 class="fw-bold text-uppercase text-decoration-underline mb-1" style="color: #082f5c; font-size: 1rem;">
                <?= esc($rosterTitle) ?>
            </h5>
            <small class="text-muted">Nomor Agenda: <?= $isMeetingDoc ? 'RPT' : 'REG' ?>-PBJ/<?= esc($eventYear) ?>/EVT-<?= sprintf('%04d', (int) ($e['id'] ?? 0)) ?></small>
        </div>

        <div class="roster-meta-grid mb-3 p-2 p-md-3 bg-light rounded-3 border">
            <div class="roster-meta-row">
                <span class="roster-meta-lbl"><?= $isMeetingDoc ? 'Nama Rapat' : 'Nama Kegiatan' ?></span>
                <strong class="roster-meta-val">: <?= esc($e['title'] ?? '-') ?></strong>
            </div>
            <div class="roster-meta-row">
                <span class="roster-meta-lbl">Tanggal</span>
                <span class="roster-meta-val">: <?= esc($fmtRosterDate($e['start_at'] ?? null)) ?><?= (! empty($e['end_at']) && date('Y-m-d', strtotime((string) $e['start_at'])) !== date('Y-m-d', strtotime((string) $e['end_at']))) ? ' s.d. ' . esc($fmtRosterDate($e['end_at'])) : '' ?></span>
            </div>
            <div class="roster-meta-row">
                <span class="roster-meta-lbl">Tipe / Moda</span>
                <?php
                $rModeLabel = match (strtolower(trim((string) ($e['mode'] ?? 'online')))) {
                    'offline' => 'Tatap Muka',
                    'hybrid'  => 'Hybrid',
                    default   => 'Daring',
                };
                ?>
                <span class="roster-meta-val">: <?= esc(\App\Services\Communication\MeetingService::formatTypeLabel((string) ($e['type'] ?? ($isMeetingDoc ? 'rapat_koordinasi' : 'webinar')))) ?> (<?= esc($rModeLabel) ?>)</span>
            </div>
            <div class="roster-meta-row">
                <span class="roster-meta-lbl">Waktu</span>
                <span class="roster-meta-val">: <?= ! empty($e['start_at']) ? date('H:i', strtotime((string) $e['start_at'])) . ' WIB' : '-' ?> s.d. <?= ! empty($e['end_at']) ? date('H:i', strtotime((string) $e['end_at'])) . ' WIB' : 'Selesai' ?></span>
            </div>
            <div class="roster-meta-row">
                <span class="roster-meta-lbl">Lokasi / Tautan</span>
                <span class="roster-meta-val">: <?= esc($e['location_or_link'] ?? 'Portal Belajar PBJ Lampung') ?></span>
            </div>
            <div class="roster-meta-row">
                <span class="roster-meta-lbl">Kehadiran</span>
                <strong class="text-success roster-meta-val">: <?= (int) ($stats['present'] ?? 0) ?> / <?= (int) ($stats['total'] ?? 0) ?> Hadir (<?= (float) ($stats['attendance_rate'] ?? 0) ?>%)</strong>
            </div>
        </div>

        <div class="table-responsive">
        <table class="table table-roster mb-3">
            <colgroup>
                <col style="width: 5%;">
                <col style="width: 21%;">
                <col style="width: 14%;">
                <col style="width: 17%;">
                <col style="width: 13%;">
                <col style="width: 10%;">
                <col style="width: 8%;">
                <col style="width: 12%;">
            </colgroup>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Nama Lengkap</th>
                    <th>NIP / ID</th>
                    <th>Instansi / OPD</th>
                    <th>Jabatan</th>
                    <th>Status</th>
                    <th>Check-In</th>
                    <th>Paraf / TTD</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($participants)): ?>
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">Belum ada peserta tercatat pada <?= $isMeetingDoc ? 'rapat kedinasan' : 'kegiatan' ?> ini.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($participants as $idx => $p): ?>
                        <?php
                        $st = $p['attendance_status'] ?? null;
                        $stLabel = match ($st) {
                            'present' => 'Hadir Sah',
                            'excused' => 'Izin Dinas',
                            'absent'  => 'Tidak Hadir',
                            default   => 'Belum Hadir',
                        };
                        ?>
                        <tr>
                            <td class="text-center"><?= $idx + 1 ?></td>
                            <td>
                                <strong><?= esc($p['user_name']) ?></strong>
                                <?php if (empty($p['user_id']) || (int) $p['user_id'] <= 0): ?>
                                    <span class="badge bg-secondary-subtle text-dark border ms-1" style="font-size: 0.65rem;">Manual (Non-Akun)</span>
                                <?php endif; ?>
                                <?php if (($e['event_category'] ?? 'event') === 'rapat'):
                                    $pInvStat = (string) ($p['invitation_status'] ?? 'general');
                                    $invTag = match ($pInvStat) {
                                        'invited_user'   => '<span class="badge bg-success-subtle text-success border">Undangan (User)</span>',
                                        'invited_opd'    => '<span class="badge bg-primary-subtle text-primary border">Undangan (OPD)</span>',
                                        'invited_manual' => '<span class="badge bg-info-subtle text-info-emphasis border">Undangan (Manual)</span>',
                                        'uninvited'      => '<span class="badge bg-warning-subtle text-dark border">Non-Undangan</span>',
                                        default          => '<span class="badge bg-light text-dark border">Peserta Rapat</span>',
                                    };
                                ?>
                                    <div class="mt-1" style="font-size: 0.7rem;"><?= $invTag ?></div>
                                    <?php if ($pInvStat === 'uninvited' && ! empty($p['participation_reason'])): ?>
                                        <small class="d-block text-muted fst-italic" style="font-size: 0.68rem;">Alasan: <?= esc($p['participation_reason']) ?></small>
                                    <?php endif; ?>
                                <?php endif; ?>
                                <?php
                                $contactDisp = trim(implode(' · ', array_filter([
                                    ($p['user_email'] ?? '') !== '-' ? ($p['user_email'] ?? '') : '',
                                    ($p['phone'] ?? '') !== '' ? ($p['phone'] ?? '') : '',
                                ])));
                                ?>
                                <small class="d-block text-muted" style="font-size: 0.72rem;"><?= esc($contactDisp ?: '-') ?></small>
                            </td>
                            <td><?= esc($p['nip'] ?? '-') ?></td>
                            <td><?= esc($p['institution'] ?? '-') ?></td>
                            <td><?= esc($p['position'] ?? '-') ?></td>
                            <td class="text-center"><?= esc($stLabel) ?></td>
                            <td class="text-center" style="font-size: 0.75rem;">
                                <?= ! empty($p['attendance_recorded_at']) ? date('H:i:s', strtotime($p['attendance_recorded_at'])) . ' WIB' : '-' ?>
                            </td>
                            <td class="text-center">
                                <?php if ($st === 'present'): ?>
                                    <span class="text-success fw-bold text-nowrap" style="font-size: 0.72rem;">&#x2714; HADIR SAH</span>
                                <?php else: ?>
                                    <span class="text-muted" style="font-size: 0.75rem;">&ndash;</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
        </div>

        <div class="roster-sign-grid mt-4 pt-3">
            <div>
                <p class="text-muted mb-1">Catatan Verifikator:</p>
                <div class="p-2 border rounded text-muted small" style="min-height: 66px;">
                    Daftar hadir ini diterbitkan secara resmi melalui Portal BegawiPengadaan Provinsi Lampung untuk keperluan pertanggungjawaban <?= $isMeetingDoc ? 'rapat kedinasan' : 'kegiatan' ?>.
                </div>
            </div>
            <div class="text-end">
                <p class="mb-1">Bandar Lampung, <?= esc($fmtRosterDate(date('Y-m-d'))) ?></p>
                <p class="fw-bold mb-5 pb-3"><?= $isMeetingDoc ? esc((($minutes['leader_title'] ?? '') ?: ($e['meeting_leader_title'] ?? '')) ?: 'Pimpinan / Notulis Rapat,') : 'Admin / Petugas Verifikator,' ?></p>
                <strong class="d-block text-decoration-underline text-navy"><?= esc($isMeetingDoc ? ((($minutes['leader_name'] ?? '') ?: ($e['meeting_leader_name'] ?? '')) ?: $operatorName) : $operatorName) ?></strong>
                <span class="text-muted small"><?= esc(! empty($e['organizer_name']) ? $e['organizer_name'] : 'Biro PBJ Sekretariat Daerah Provinsi Lampung') ?></span>
            </div>
        </div>
        <div class="roster-footer-bar d-flex justify-content-between gap-2 border-top mt-3 pt-2 text-muted" style="font-size: 0.7rem;">
            <span>Portal BEGAWI Pengadaan &middot; Biro PBJ Setda Provinsi Lampung</span>
            <span>Dicetak: <?= esc($fmtRosterDate(date('Y-m-d'))) ?>, <?= date('H:i') ?> WIB</span>
        </div>
    </div>
</div>

</body>
</html>
