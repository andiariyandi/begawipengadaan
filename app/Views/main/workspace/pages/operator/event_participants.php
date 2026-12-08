<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$event        = $event ?? [];
$participants = $participants ?? [];
$m            = $attendanceMetrics ?? [
    'total'            => count($participants),
    'pending_approval' => 0,
    'approved'         => 0,
    'present'          => 0,
    'excused'          => 0,
    'absent'           => 0,
    'unrecorded'       => count($participants),
    'attendance_rate'  => 0.0,
    'quota'            => (int) ($event['quota'] ?? $event['capacity'] ?? 0),
];
$pendingApprovalCount = (int) ($m['pending_approval'] ?? 0);

$opAttOpen          = ! empty($event['attendance_open_at']) && strtotime((string) $event['attendance_open_at']) <= time();
$opAttClosed        = ! empty($event['attendance_close_at']) && strtotime((string) $event['attendance_close_at']) <= time();
$isOpPresensiActive = ! empty($event['attendance_code']) && $opAttOpen && ! $opAttClosed;
$opAttState         = $isOpPresensiActive ? 'open' : ($opAttClosed ? 'closed' : 'not_open');
$opEid              = (int) ($event['id'] ?? 0);
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($event['title'] ?? 'Peserta Event') ?></h1>
                <p class="wsp-hero__desc">
                    <?= esc(ucfirst((string) ($event['type'] ?? 'Webinar'))) ?> &middot; <?= esc(ucfirst((string) ($event['mode'] ?? 'Online'))) ?>
                    &middot; <?= ! empty($event['start_at']) ? date('d M Y, H:i', strtotime($event['start_at'])) : '-' ?>
                    <?php if ($isOpPresensiActive): ?>
                        &middot; Kode Presensi: <strong class="font-monospace text-warning"><?= esc($event['attendance_code']) ?></strong>
                    <?php endif; ?>
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Pendaftar <strong><?= (int) $m['total'] ?><?= $m['quota'] > 0 ? '/' . $m['quota'] : '' ?></strong></span>
                    <span class="wsp-hero__metric">Pending <strong><?= $pendingApprovalCount ?></strong></span>
                    <span class="wsp-hero__metric">Disetujui <strong><?= (int) ($m['approved'] ?? 0) ?></strong></span>
                    <span class="wsp-hero__metric">Hadir <strong><?= (int) $m['present'] ?> (<?= (float) $m['attendance_rate'] ?>%)</strong></span>
                    <span class="wsp-hero__metric">Izin <strong><?= (int) $m['excused'] ?></strong></span>
                    <span class="wsp-hero__metric">Absen/Belum <strong><?= (int) $m['absent'] ?>/<?= (int) $m['unrecorded'] ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <?php if ($pendingApprovalCount > 0): ?>
                    <form action="<?= route_to('workspace.operator.events.registration.bulk', (string) ($event['id'] ?? 0)) ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <input type="hidden" name="bulk_action" value="approve_all_pending">
                        <button type="submit" class="wsp-hero__btn wsp-hero__btn--accent border-0"
                                data-confirm="Setujui seluruh <?= $pendingApprovalCount ?> pendaftaran peserta yang masih menunggu persetujuan?"
                                data-title="Setujui Semua Pendaftaran Pending"
                                data-type="success"
                                data-btn-text="Ya, Setujui Semua">
                            <iconify-icon icon="solar:check-read-bold-duotone"></iconify-icon>
                            <span>Setujui Pending (<?= $pendingApprovalCount ?>)</span>
                        </button>
                    </form>
                <?php endif; ?>
                <?php if (! empty($event['attendance_code'])): ?>
                    <button type="button" class="wsp-hero__btn wsp-hero__btn--accent border-0" data-bs-toggle="modal" data-bs-target="#wsEventPresenterModal">
                        <iconify-icon icon="solar:qr-code-bold-duotone"></iconify-icon>
                        <span>Presenter QR</span>
                    </button>
                <?php endif; ?>
                <?php if (! $isOpPresensiActive): ?>
                    <form action="<?= route_to('workspace.operator.events.attendance.open', $opEid) ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="wsp-hero__btn border-0 bg-success text-white">
                            <iconify-icon icon="solar:door-open-bold-duotone"></iconify-icon>
                            <span>Buka Presensi</span>
                        </button>
                    </form>
                <?php else: ?>
                    <form action="<?= route_to('workspace.operator.events.attendance.close', $opEid) ?>" method="post" class="m-0">
                        <?= csrf_field() ?>
                        <button type="submit" class="wsp-hero__btn border-0 bg-warning text-dark">
                            <iconify-icon icon="solar:lock-keyhole-bold-duotone"></iconify-icon>
                            <span>Tutup Presensi</span>
                        </button>
                    </form>
                <?php endif; ?>
                <a href="<?= route_to('workspace.operator.events.roster.print', (string) $opEid) ?>" target="_blank" class="wsp-hero__btn">
                    <iconify-icon icon="solar:printer-bold-duotone"></iconify-icon>
                    <span>Cetak Daftar Hadir</span>
                </a>
                <a href="<?= route_to('workspace.operator.events') ?>" class="wsp-hero__btn">
                    <iconify-icon icon="solar:arrow-left-linear"></iconify-icon>
                    <span>Daftar Event</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Attendance Rate Compact Strip -->
    <section class="wsp-panel py-2 px-3">
        <div class="d-flex justify-content-between align-items-center mb-1">
            <span class="small fw-bold text-navy"><i class="fas fa-tachometer-alt text-primary me-1"></i>Rasio Kehadiran Live</span>
            <strong class="small text-success"><?= (float) $m['attendance_rate'] ?>% Hadir Terverifikasi</strong>
        </div>
        <div class="progress rounded-pill" style="height: 8px;">
            <div class="progress-bar bg-success rounded-pill" role="progressbar" style="width: <?= (float) $m['attendance_rate'] ?>%" aria-valuenow="<?= (float) $m['attendance_rate'] ?>" aria-valuemin="0" aria-valuemax="100"></div>
        </div>
    </section>

    <!-- 3. Unified Category Tabs Bar -->
    <div class="wsp-unified-bar">
        <ul class="nav wsp-tabs w-100" id="wsParticipantFilterGroup">
            <li class="nav-item">
                <button type="button" class="nav-link active" data-filter="all">Semua <span class="wsp-tab-count"><?= count($participants) ?></span></button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link" data-filter="pending">Pending <span class="wsp-tab-count"><?= $pendingApprovalCount ?></span></button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link" data-filter="present">Hadir <span class="wsp-tab-count"><?= (int) $m['present'] ?></span></button>
            </li>
            <li class="nav-item">
                <button type="button" class="nav-link" data-filter="rejected">Ditolak/Batal</button>
            </li>
        </ul>
    </div>

    <!-- 4. Participants Table Panel -->
    <section class="wsp-panel">
        <div class="table-responsive">
            <table id="wsEventParticipantsTable" class="table table-hover align-middle mb-0 ws-mob-card-table" data-export-title="Daftar Peserta dan Presensi Event <?= esc($event['title'] ?? '') ?>" style="font-size: 0.85rem;">
                <thead class="table-light text-navy">
                    <tr>
                        <th class="text-center" style="width: 38px;">#</th>
                        <th>Peserta / Trainer</th>
                        <th>Peran</th>
                        <th>Instansi &amp; Jabatan</th>
                        <th>Approval</th>
                        <th>Pre / Post</th>
                        <th>Presensi</th>
                        <th class="text-end" data-no-sort="true">Aksi Cepat</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($participants === []): ?>
                        <tr><td colspan="8" class="text-center py-4 text-muted small">Belum ada peserta atau trainer yang mendaftar pada event ini.</td></tr>
                    <?php else: ?>
                        <?php $submissionByUserId = $submissionByUserId ?? []; ?>
                        <?php foreach ($participants as $idx => $p): ?>
                            <?php
                            $st           = $p['attendance_status'] ?? null;
                            $canonical    = \App\Services\Communication\EventRegistrationStatus::fromRow($p);
                            $isPending    = ($canonical === \App\Services\Communication\EventRegistrationStatus::WAITLIST);
                            $isClosedReg  = in_array($canonical, [\App\Services\Communication\EventRegistrationStatus::CANCELLED, \App\Services\Communication\EventRegistrationStatus::NO_SHOW], true) && ! \App\Services\Communication\EventRegistrationStatus::hasAccess($p['status'] ?? '');
                            $roleBadge    = $p['role_badge'] ?? 'Peserta';
                            $rowFilterCat = $isPending ? 'pending' : ($st === 'present' ? 'present' : (in_array($canonical, [\App\Services\Communication\EventRegistrationStatus::CANCELLED, \App\Services\Communication\EventRegistrationStatus::NO_SHOW], true) ? 'rejected' : 'approved'));
                            $uSub         = $submissionByUserId[(int) ($p['user_id'] ?? 0)] ?? null;
                            ?>
                            <tr data-category="<?= $rowFilterCat ?>">
                                <td data-label="No" class="text-center text-muted"><?= $idx + 1 ?></td>
                                <td data-label="Peserta">
                                    <?php $evUid = (int) ($p['user_id'] ?? 0); ?>
                                    <?php if ($evUid > 0): ?>
                                        <button type="button" class="ws-user-trigger d-block text-start" data-ws-user-id="<?= $evUid ?>" title="Lihat Detail Profil">
                                            <?= esc($p['user_name']) ?> <i class="fas fa-id-card ws-user-trigger-caret"></i>
                                        </button>
                                    <?php else: ?>
                                        <strong class="text-navy small d-block"><?= esc($p['user_name']) ?></strong>
                                    <?php endif; ?>
                                    <span class="text-muted" style="font-size: 11px;"><?= esc($p['user_email']) ?></span>
                                </td>
                                <td data-label="Peran">
                                    <span class="badge <?= $roleBadge === 'Trainer' ? 'bg-info-subtle text-info-emphasis' : 'bg-light text-dark border' ?> rounded-pill px-2 py-1">
                                        <?= esc($roleBadge) ?>
                                    </span>
                                </td>
                                <td data-label="Instansi">
                                    <span class="d-block fw-semibold text-navy"><?= esc($p['institution'] ?? '-') ?></span>
                                    <small class="text-muted"><?= esc($p['position'] ?? '-') ?></small>
                                </td>
                                <td data-label="Approval">
                                    <span class="badge <?= esc(\App\Services\Communication\EventRegistrationStatus::badgeClass($canonical), 'attr') ?> rounded-pill px-2 py-1">
                                        <?= esc(\App\Services\Communication\EventRegistrationStatus::shortLabel($canonical)) ?>
                                    </span>
                                </td>
                                <td data-label="Pre / Post" class="small text-nowrap">
                                    <?php if ($uSub): ?>
                                        <span class="badge bg-light text-dark border">Pre: <?= $uSub['pre_score'] !== null ? (int) $uSub['pre_score'] : '-' ?></span>
                                        <span class="badge <?= ! empty($uSub['post_passed']) ? 'bg-success-subtle text-success' : 'bg-light text-dark border' ?>">Post: <?= $uSub['post_score'] !== null ? (int) $uSub['post_score'] : '-' ?></span>
                                    <?php else: ?>
                                        <span class="text-muted">-</span>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Presensi">
                                    <?php if ($st === 'present'): ?>
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">Hadir</span>
                                        <?php if (! empty($p['attendance_recorded_at'])): ?>
                                            <small class="text-muted d-block" style="font-size: 10.5px;"><?= date('H:i', strtotime($p['attendance_recorded_at'])) ?> WIB</small>
                                        <?php endif; ?>
                                    <?php elseif ($st === 'excused'): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1">Izin</span>
                                    <?php elseif ($st === 'absent'): ?>
                                        <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-1">Absen</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-muted border rounded-pill px-2 py-1">Belum</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end ws-mob-cell-actions">
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <?php if ($isPending): ?>
                                            <form action="<?= route_to('workspace.operator.events.registration.approve', (string) $p['id']) ?>" method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-success py-1 px-2 rounded-pill">Approve</button>
                                            </form>
                                            <form action="<?= route_to('workspace.operator.events.registration.reject', (string) $p['id']) ?>" method="post" class="d-inline">
                                                <?= csrf_field() ?>
                                                <button type="submit" class="btn btn-sm btn-outline-danger py-1 px-2 rounded-pill"
                                                        data-confirm="Tolak pendaftaran peserta <?= esc($p['user_name']) ?> pada event ini?"
                                                        data-title="Tolak Pendaftaran Event"
                                                        data-type="danger"
                                                        data-btn-text="Ya, Tolak">Tolak</button>
                                            </form>
                                        <?php endif; ?>

                                        <?php if (! $isClosedReg): ?>
                                            <div class="btn-group btn-group-sm" role="group">
                                                <form action="<?= route_to('workspace.operator.events.registration.attendance', (string) $p['id']) ?>" method="post" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="status" value="present">
                                                    <button type="submit" class="btn btn-sm <?= $st === 'present' ? 'btn-success' : 'btn-outline-success' ?> py-1 px-2">Hadir</button>
                                                </form>
                                                <form action="<?= route_to('workspace.operator.events.registration.attendance', (string) $p['id']) ?>" method="post" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="status" value="excused">
                                                    <button type="submit" class="btn btn-sm <?= $st === 'excused' ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?> py-1 px-2">Izin</button>
                                                </form>
                                                <form action="<?= route_to('workspace.operator.events.registration.attendance', (string) $p['id']) ?>" method="post" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="status" value="absent">
                                                    <button type="submit" class="btn btn-sm <?= $st === 'absent' ? 'btn-danger' : 'btn-outline-danger' ?> py-1 px-2">Absen</button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?= view('main/workspace/pages/admin/event/_presenter_modal', [
    'event'              => $event,
    'attCode'            => (string) ($event['attendance_code'] ?? ''),
    'attendanceState'    => $opAttState,
    'attendanceSnapshot' => $attendanceSnapshot ?? [],
    'checkinDirectUrl'   => $checkinDirectUrl ?? '',
    'presenterQrDataUri' => $presenterQrDataUri ?? '',
    'liveStatsUrl'       => route_to('workspace.operator.events.attendance.live', $opEid),
    'jpValue'            => (int) ($assessmentConfig['jp'] ?? 4),
]) ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var table = document.getElementById('wsEventParticipantsTable');
    var filterButtons = document.querySelectorAll('#wsParticipantFilterGroup button');
    if (!table || filterButtons.length === 0) return;

    filterButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            filterButtons.forEach(function(b) { b.classList.remove('active'); });
            btn.classList.add('active');
            var activeCat = btn.dataset.filter || 'all';

            table.querySelectorAll('tbody tr[data-category]').forEach(function(row) {
                var cat = row.dataset.category || 'all';
                row.dataset.wsExtHidden = (activeCat === 'all' || cat === activeCat) ? '0' : '1';
            });
            table.dispatchEvent(new CustomEvent('ws:refresh'));
        });
    });
});
</script>
<?= $this->endSection() ?>
