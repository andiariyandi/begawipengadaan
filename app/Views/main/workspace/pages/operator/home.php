<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?php
$pendingApprCount = (int) ($stats['pendingApproval'] ?? 0);
$pendingVerifCount = (int) ($stats['userPendingVerif'] ?? 0);
$urgentCount = $pendingApprCount + $pendingVerifCount;
?>

<div class="operator-workspace-home">

    <!-- 1. HERO OPERATIONS COMMAND & QUEUE SPOTLIGHT -->
    <section class="wsh-hero wsh-hero--operator">
        <div class="wsh-hero__grid">
            <div>
                <h1 class="wsh-hero__title">Halo, <?= esc($userName ?? 'Operator') ?>!</h1>
                <p class="wsh-hero__desc">
                    Kelola antrean persetujuan sistem, verifikasi akun peserta baru, penugasan instruktur, dan operasional pelaksanaan event PBJ.
                </p>
            </div>

            <div>
                <?php if ($urgentCount > 0): ?>
                    <div class="wsh-spotlight">
                        <div class="wsh-spotlight__top">
                            <span class="wsh-spotlight__eyebrow">
                                <iconify-icon icon="solar:bell-bing-bold"></iconify-icon>
                                <span>Antrean Prioritas Operasional</span>
                            </span>
                            <span class="badge bg-danger text-white rounded-pill px-2 py-0.5" style="font-size: 11px;">
                                <?= $urgentCount ?> Permohonan
                            </span>
                        </div>
                        <h3 class="wsh-spotlight__title">Verifikasi Akun &amp; Permohonan Approval</h3>
                        <p class="wsh-spotlight__sub">
                            <?= $pendingVerifCount ?> verifikasi profil baru &middot; <?= $pendingApprCount ?> approval menunggu tinjauan
                        </p>
                        <a href="<?= route_to('workspace.operator.approvals') ?>" class="wsh-spotlight__cta">
                            <iconify-icon icon="solar:stamp-bold"></iconify-icon>
                            <span>Tinjau Antrean Sekarang</span>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="wsh-spotlight text-center">
                        <iconify-icon icon="solar:check-circle-bold-duotone" style="font-size: 32px; color: #34d399;"></iconify-icon>
                        <h3 class="wsh-spotlight__title mt-1">Semua Antrean Bersih</h3>
                        <p class="wsh-spotlight__sub">Tidak ada permohonan persetujuan mendesak. Seluruh layanan berjalan normal.</p>
                        <a href="<?= route_to('workspace.operator.class-trainers') ?>" class="wsh-spotlight__cta">
                            <span>Kelola Penugasan Trainer</span>
                            <iconify-icon icon="solar:arrow-right-linear"></iconify-icon>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- 2. 7 KPI OPERASIONAL (COMPACT AUTO-FIT GRID) -->
    <div class="wsh-kpi-grid wsh-kpi-grid--compact">
        <div class="wsh-kpi-card <?= $pendingApprCount > 0 ? 'is-alert' : '' ?>">
            <div class="wsh-kpi-card__ico is-amber">
                <iconify-icon icon="solar:stamp-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Pending Approval</span>
                <div class="wsh-kpi-card__val"><?= sprintf('%02d', $pendingApprCount) ?></div>
            </div>
        </div>

        <div class="wsh-kpi-card <?= $pendingVerifCount > 0 ? 'is-alert' : '' ?>">
            <div class="wsh-kpi-card__ico is-rose">
                <iconify-icon icon="solar:user-id-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Verifikasi User</span>
                <div class="wsh-kpi-card__val"><?= sprintf('%02d', $pendingVerifCount) ?></div>
            </div>
        </div>

        <div class="wsh-kpi-card">
            <div class="wsh-kpi-card__ico">
                <iconify-icon icon="solar:layers-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Kelas Aktif</span>
                <div class="wsh-kpi-card__val"><?= sprintf('%02d', (int) ($stats['activeClasses'] ?? 0)) ?></div>
            </div>
        </div>

        <div class="wsh-kpi-card">
            <div class="wsh-kpi-card__ico is-sky">
                <iconify-icon icon="solar:presentation-graph-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Trainer Bertugas</span>
                <div class="wsh-kpi-card__val"><?= sprintf('%02d', (int) ($stats['activeTrainers'] ?? 0)) ?></div>
            </div>
        </div>

        <div class="wsh-kpi-card">
            <div class="wsh-kpi-card__ico is-emerald">
                <iconify-icon icon="solar:calendar-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Event Aktif</span>
                <div class="wsh-kpi-card__val"><?= sprintf('%02d', (int) ($stats['ongoingEvents'] ?? 0)) ?></div>
            </div>
        </div>

        <div class="wsh-kpi-card">
            <div class="wsh-kpi-card__ico is-slate">
                <iconify-icon icon="solar:user-check-rounded-bold-duotone"></iconify-icon>
            </div>
            <div class="wsh-kpi-card__meta">
                <span class="wsh-kpi-card__label">Presensi Pending</span>
                <div class="wsh-kpi-card__val"><?= sprintf('%02d', (int) ($stats['pendingAttendance'] ?? 0)) ?></div>
            </div>
        </div>
    </div>

    <!-- 3. AKSI CEPAT OPERASIONAL -->
    <div class="wsh-panel mb-4">
        <div class="wsh-panel__head">
            <div>
                <h2 class="wsh-panel__title">
                    <iconify-icon icon="solar:bolt-circle-bold-duotone" style="color: #f59e0b;"></iconify-icon>
                    <span>Aksi Cepat Operasional</span>
                </h2>
                <span class="wsh-panel__sub">Pintasan langsung tugas-tugas inti operasional harian</span>
            </div>
        </div>
        <div class="wsh-actions-grid">
            <a href="<?= route_to('workspace.operator.class-trainers') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico"><iconify-icon icon="solar:presentation-graph-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Assign Trainer</span>
                    <span class="wsh-action-tile__sub">Hubungkan pengajar ke kelas</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.operator.profile-verifications') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-rose"><iconify-icon icon="solar:user-id-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Verifikasi User</span>
                    <span class="wsh-action-tile__sub">Tinjau berkas pendaftar</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.operator.events') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-emerald"><iconify-icon icon="solar:calendar-mark-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Operasional Event</span>
                    <span class="wsh-action-tile__sub">Kelola presensi &amp; jadwal event</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
            <a href="<?= route_to('workspace.operator.evaluations') ?>" class="wsh-action-tile">
                <span class="wsh-action-tile__ico is-amber"><iconify-icon icon="solar:clipboard-check-bold-duotone"></iconify-icon></span>
                <div>
                    <span class="wsh-action-tile__title">Evaluasi &amp; Override</span>
                    <span class="wsh-action-tile__sub">Koreksi nilai &amp; penyesuaian</span>
                </div>
                <iconify-icon icon="solar:alt-arrow-right-linear" class="wsh-action-tile__chev"></iconify-icon>
            </a>
        </div>
    </div>

    <!-- 4. 4 OPERATIONAL FEEDS -->
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-6">
            <div class="wsh-panel mb-4">
                <div class="wsh-panel__head">
                    <div>
                        <h2 class="wsh-panel__title">
                            <iconify-icon icon="solar:stamp-bold-duotone" style="color: #d97706;"></iconify-icon>
                            <span>Approval Terbaru</span>
                        </h2>
                        <span class="wsh-panel__sub">Permohonan persetujuan akun &amp; perubahan status</span>
                    </div>
                    <a href="<?= route_to('workspace.operator.approvals') ?>" class="wsh-panel__link">Lihat Semua</a>
                </div>
                <?php if (empty($recentApprovals)): ?>
                    <div class="wsh-empty">
                        <p class="mb-0 small">Tidak ada permohonan approval terkini.</p>
                    </div>
                <?php else: ?>
                    <div class="ws-paginated-container" data-page-size="5">
                        <?php foreach ($recentApprovals as $appr): ?>
                            <div class="wsh-feed-row ws-paginated-item">
                                <div class="min-w-0">
                                    <strong class="text-navy small d-block text-truncate"><?= esc($appr['requested_action'] ?? '-') ?> &middot; #<?= esc($appr['id']) ?></strong>
                                    <small class="text-muted" style="font-size: 11.5px;">
                                        Pemohon: <strong><?= esc($appr['requester_name'] ?? 'Sistem') ?></strong> &middot; <?= date('d/m/Y H:i', strtotime($appr['created_at'])) ?>
                                    </small>
                                </div>
                                <span class="badge <?= ($appr['status'] === 'approved') ? 'bg-success-subtle text-success' : (($appr['status'] === 'rejected') ? 'bg-danger-subtle text-danger' : 'bg-warning-subtle text-warning-emphasis') ?> rounded-pill px-2.5 py-1 small flex-shrink-0">
                                    <?= esc(ucfirst($appr['status'])) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="wsh-panel">
                <div class="wsh-panel__head">
                    <div>
                        <h2 class="wsh-panel__title">
                            <iconify-icon icon="solar:presentation-graph-bold-duotone"></iconify-icon>
                            <span>Penugasan Trainer Terbaru</span>
                        </h2>
                        <span class="wsh-panel__sub">Riwayat penugasan instruktur ke kelas pembelajaran</span>
                    </div>
                    <a href="<?= route_to('workspace.operator.class-trainers') ?>" class="wsh-panel__link">Kelola Penugasan</a>
                </div>
                <?php if (empty($recentAssignments)): ?>
                    <div class="wsh-empty">
                        <p class="mb-0 small">Belum ada riwayat penugasan trainer.</p>
                    </div>
                <?php else: ?>
                    <div class="ws-paginated-container" data-page-size="5">
                        <?php foreach ($recentAssignments as $asn): ?>
                            <div class="wsh-feed-row ws-paginated-item">
                                <div class="min-w-0">
                                    <strong class="text-navy small d-block text-truncate"><?= esc($asn['trainer_name'] ?? 'Trainer') ?></strong>
                                    <small class="text-muted" style="font-size: 11.5px;">
                                        <?= esc($asn['class_name'] ?? '-') ?> <span class="badge bg-light text-secondary border font-monospace"><?= esc($asn['class_code'] ?? '-') ?></span>
                                    </small>
                                </div>
                                <span class="badge <?= ($asn['status'] === 'active') ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> rounded-pill px-2.5 py-1 small flex-shrink-0">
                                    <?= esc(ucfirst($asn['status'])) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="wsh-panel mb-4">
                <div class="wsh-panel__head">
                    <div>
                        <h2 class="wsh-panel__title">
                            <iconify-icon icon="solar:calendar-bold-duotone" style="color: #059669;"></iconify-icon>
                            <span>Event PBJ Terbaru</span>
                        </h2>
                        <span class="wsh-panel__sub">Agenda kegiatan workshop dan seminar PBJ</span>
                    </div>
                    <a href="<?= route_to('workspace.operator.events') ?>" class="wsh-panel__link">Lihat Event</a>
                </div>
                <?php if (empty($recentEvents)): ?>
                    <div class="wsh-empty">
                        <p class="mb-0 small">Belum ada event yang dijadwalkan.</p>
                    </div>
                <?php else: ?>
                    <div class="ws-paginated-container" data-page-size="5">
                        <?php foreach ($recentEvents as $ev): ?>
                            <div class="wsh-feed-row ws-paginated-item">
                                <div class="min-w-0">
                                    <strong class="text-navy small d-block text-truncate"><?= esc($ev['title']) ?></strong>
                                    <small class="text-muted" style="font-size: 11.5px;">
                                        <?= esc($ev['type'] ?? 'Event') ?> &middot; <?= $ev['start_at'] ? date('d/m/Y H:i', strtotime($ev['start_at'])) : '-' ?> WIB
                                    </small>
                                </div>
                                <span class="badge <?= ($ev['status'] === 'published' || $ev['status'] === 'ongoing') ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' ?> rounded-pill px-2.5 py-1 small flex-shrink-0">
                                    <?= esc(ucfirst($ev['status'])) ?>
                                </span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <div class="wsh-panel">
                <div class="wsh-panel__head">
                    <div>
                        <h2 class="wsh-panel__title">
                            <iconify-icon icon="solar:shield-warning-bold-duotone" style="color: #e11d48;"></iconify-icon>
                            <span>Log Override Terbaru</span>
                        </h2>
                        <span class="wsh-panel__sub">Audit trail penyesuaian khusus dan koreksi operasional</span>
                    </div>
                    <a href="<?= route_to('workspace.operator.evaluations') ?>" class="wsh-panel__link">Lihat Evaluasi</a>
                </div>
                <?php if (empty($recentOverrides)): ?>
                    <div class="wsh-empty">
                        <p class="mb-0 small">Belum ada tindakan override operasional.</p>
                    </div>
                <?php else: ?>
                    <div class="ws-paginated-container" data-page-size="5">
                        <?php foreach ($recentOverrides as $ov): ?>
                            <div class="wsh-feed-row ws-paginated-item">
                                <div class="min-w-0">
                                    <strong class="text-navy small d-block text-truncate"><?= esc($ov['action']) ?> #<?= esc($ov['resource_id'] ?? '-') ?></strong>
                                    <small class="text-muted" style="font-size: 11.5px;">
                                        Operator: <strong><?= esc($ov['actor_name'] ?? 'Sistem') ?></strong> &middot; <?= date('d/m/Y H:i', strtotime($ov['created_at'])) ?>
                                    </small>
                                </div>
                                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2.5 py-1 small flex-shrink-0">Override</span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

</div>

<?= $this->endSection() ?>
