<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/event/_nav', ['activeEventTab' => 'index']) ?>

<section class="wsh-hero wsh-hero--admin mb-4">
    <div class="wsh-hero__grid">
        <div>
            <h1 class="wsh-hero__title">Pusat Kelola Event &amp; Agenda PBJ</h1>
            <p class="wsh-hero__desc mb-0">
                Kelola seluruh agenda Webinar, Bimtek, Workshop, Seminar &amp; Klinik Pengadaan: penjadwalan, rundown acara, materi tayang, Pre/Post-Test &amp; Self-Paced, kontrol kode presensi, waitlist peserta, hingga penerbitan E-Sertifikat massal.
            </p>
        </div>
        <div>
            <div class="wsh-spotlight">
                <div class="wsh-spotlight__top">
                    <span class="wsh-spotlight__eyebrow">
                        <iconify-icon icon="solar:calendar-mark-bold-duotone"></iconify-icon>
                        <span>Operasional Event Live</span>
                    </span>
                    <span class="badge bg-success text-white rounded-pill px-2"><?= (int) ($summary['open_registration'] ?? 0) ?> Buka Daftar</span>
                </div>
                <h3 class="wsh-spotlight__title"><?= (int) ($summary['total'] ?? 0) ?> Agenda Event Terdaftar</h3>
                <p class="wsh-spotlight__sub">
                    <?= (int) ($summary['registrations'] ?? 0) ?> Peserta Disetujui &middot; <?= (int) ($summary['attended'] ?? 0) ?> Hadir
                </p>
                <a href="<?= route_to('workspace.admin.events.create') ?>" class="wsh-spotlight__cta">
                    <iconify-icon icon="solar:add-circle-bold"></iconify-icon>
                    <span>Buat Event PBJ Baru</span>
                </a>
            </div>
        </div>
    </div>
</section>

<?php
$anomTotal = (int) ($anomalies['missing_reg_open'] ?? 0)
    + (int) ($anomalies['missing_reg_close'] ?? 0)
    + (int) ($anomalies['reg_close_after_end'] ?? 0)
    + (int) ($anomalies['cert_without_attendance'] ?? 0);
?>
<div class="wsh-panel p-3 mb-4 border-start border-4 <?= $anomTotal > 0 ? 'border-warning' : 'border-success' ?>">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-1">
                <i class="fas <?= $anomTotal > 0 ? 'fa-exclamation-triangle text-warning' : 'fa-check-circle text-success' ?> me-2"></i>
                Audit Integritas &amp; Jadwal Database Event
            </h2>
            <div class="d-flex flex-wrap gap-2 small">
                <span class="badge <?= ($anomalies['missing_reg_open'] ?? 0) > 0 ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' ?> rounded-pill px-2.5 py-1">
                    Buka Daftar Kosong: <?= (int) ($anomalies['missing_reg_open'] ?? 0) ?>
                </span>
                <span class="badge <?= ($anomalies['missing_reg_close'] ?? 0) > 0 ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' ?> rounded-pill px-2.5 py-1">
                    Tutup Daftar Kosong: <?= (int) ($anomalies['missing_reg_close'] ?? 0) ?>
                </span>
                <span class="badge <?= ($anomalies['reg_close_after_end'] ?? 0) > 0 ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success' ?> rounded-pill px-2.5 py-1">
                    Tutup Daftar Melewati Selesai Acara: <?= (int) ($anomalies['reg_close_after_end'] ?? 0) ?>
                </span>
                <span class="badge <?= ($anomalies['cert_without_attendance'] ?? 0) > 0 ? 'bg-warning-subtle text-warning' : 'bg-success-subtle text-success' ?> rounded-pill px-2.5 py-1">
                    Event Bersertifikat Tanpa Kode Presensi: <?= (int) ($anomalies['cert_without_attendance'] ?? 0) ?>
                </span>
            </div>
        </div>
        <form action="<?= route_to('workspace.admin.events.reconcile') ?>" method="post" class="m-0">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold"
                    data-confirm="Normalisasi seluruh event yang memiliki jendela pendaftaran kosong/melewati akhir acara dan generate kode presensi otomatis untuk event bersertifikat?"
                    data-title="Rekonsiliasi Data Event" data-type="info" data-btn-text="Ya, Rekonsiliasi">
                <i class="fas fa-magic me-1"></i>Rekonsiliasi Jendela &amp; Kode Presensi
            </button>
        </form>
    </div>
</div>

<?php
$kpis = [
    ['title' => 'Pendaftaran Dibuka', 'val' => (int) ($summary['open_registration'] ?? 0), 'sub' => (int) ($summary['coming_soon'] ?? 0) . ' coming soon · ' . (int) ($summary['draft'] ?? 0) . ' draft', 'ico' => 'solar:calendar-add-bold-duotone', 'tone' => 'is-emerald'],
    ['title' => 'Event Selesai', 'val' => (int) ($summary['finished'] ?? 0), 'sub' => 'Dari total ' . (int) ($summary['total'] ?? 0) . ' event', 'ico' => 'solar:verified-check-bold-duotone', 'tone' => ''],
    ['title' => 'Total Peserta Terdaftar', 'val' => (int) ($summary['registrations'] ?? 0), 'sub' => 'Akumulasi peserta terverifikasi', 'ico' => 'solar:users-group-rounded-bold-duotone', 'tone' => 'is-sky'],
    ['title' => 'Kehadiran Tercatat', 'val' => (int) ($summary['attended'] ?? 0), 'sub' => 'Peserta berstatus Hadir (present)', 'ico' => 'solar:qr-code-bold-duotone', 'tone' => 'is-amber'],
];
?>
<div class="row g-3 mb-4">
    <?php foreach ($kpis as $k): ?>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="wsh-panel p-3 h-100 d-flex align-items-center gap-3">
                <div class="wsh-kpi-card__ico <?= esc($k['tone']) ?>" style="flex-shrink:0;">
                    <iconify-icon icon="<?= esc($k['ico']) ?>"></iconify-icon>
                </div>
                <div class="min-w-0">
                    <div class="small text-muted fw-medium"><?= esc($k['title']) ?></div>
                    <div class="h5 fw-bold text-navy mb-0"><?= number_format($k['val']) ?></div>
                    <div class="small text-muted text-truncate"><?= esc($k['sub']) ?></div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0">Daftar Seluruh Event PBJ (Urut: Unggulan #1 &rarr; Tanggal Terbaru)</h2>
            <p class="small text-muted mb-0">Klik <strong>Studio</strong> untuk mengatur Rundown, Materi Tayang, Pre/Post-Test, Presensi, Peserta &amp; Sertifikat.</p>
        </div>
        <a href="<?= route_to('workspace.admin.events.create') ?>" class="btn btn-sm btn-primary rounded-3">
            <i class="fas fa-plus me-1"></i>Buat Event Baru
        </a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th width="78">Sampul</th>
                    <th>Judul Event &amp; Jenis</th>
                    <th>Jadwal &amp; Pendaftaran</th>
                    <th>Peserta / Kode</th>
                    <th>Status</th>
                    <th class="text-end" width="190">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($events)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada agenda event.</td></tr>
                <?php else: foreach ($events as $ev):
                    $cover = ! empty($ev['cover_path'])
                        ? base_url(ltrim((string) $ev['cover_path'], '/'))
                        : base_url('assets/main/images/event/event-details-top-img-1.jpg');
                    $st = (string) ($ev['status'] ?? 'draft');
                    $badgeCls = match ($st) {
                        'open_registration' => 'bg-success-subtle text-success',
                        'coming_soon'       => 'bg-info-subtle text-info',
                        'full'              => 'bg-warning-subtle text-warning',
                        'finished'          => 'bg-primary-subtle text-primary',
                        'cancelled'         => 'bg-danger-subtle text-danger',
                        default             => 'bg-secondary-subtle text-secondary',
                    };
                ?>
                    <tr>
                        <td>
                            <img src="<?= esc($cover, 'attr') ?>" alt="<?= esc($ev['title'], 'attr') ?>"
                                 class="rounded-3 border" style="width:68px; height:46px; object-fit:cover;">
                        </td>
                        <td>
                            <div class="fw-bold text-navy">
                                <?= esc($ev['title']) ?>
                                <?php if (! empty($ev['is_featured'])): ?>
                                    <span class="badge bg-warning text-dark ms-1"><i class="fas fa-star"></i> Unggulan #1</span>
                                <?php endif; ?>
                            </div>
                            <div class="small text-muted">
                                <span class="badge bg-light text-dark border text-uppercase"><?= esc($ev['type'] ?? 'webinar') ?></span>
                                <span class="badge bg-info-subtle text-info text-uppercase"><?= esc($ev['mode'] ?? 'online') ?></span>
                                <?php if (! empty($ev['certificate_enabled'])): ?>
                                    <span class="badge bg-success-subtle text-success"><i class="fas fa-certificate"></i> E-Sertifikat</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="small text-muted">
                            <div><strong>Acara:</strong> <?= ! empty($ev['start_at']) ? date('d M Y H:i', strtotime((string) $ev['start_at'])) : '-' ?></div>
                            <div><strong>Daftar:</strong>
                                <?= ! empty($ev['registration_open_at']) ? date('d M y', strtotime((string) $ev['registration_open_at'])) : '<span class="text-danger">Kosong</span>' ?>
                                &ndash;
                                <?= ! empty($ev['registration_close_at']) ? date('d M y', strtotime((string) $ev['registration_close_at'])) : '<span class="text-danger">Kosong</span>' ?>
                            </div>
                        </td>
                        <td class="small">
                            <span class="badge bg-primary-subtle text-primary">
                                <?= (int) ($ev['registered_count'] ?? 0) ?><?= ! empty($ev['capacity']) ? ' / ' . (int) $ev['capacity'] : '' ?> terdaftar
                            </span>
                            <?php if ((int) ($ev['waitlist_count'] ?? 0) > 0): ?>
                                <span class="badge bg-warning-subtle text-warning"><?= (int) $ev['waitlist_count'] ?> waitlist</span>
                            <?php endif; ?>
                            <?php if (! empty($ev['attendance_code'])):
                                $evOpen  = ! empty($ev['attendance_open_at']) ? strtotime((string) $ev['attendance_open_at']) : null;
                                $evClose = ! empty($ev['attendance_close_at']) ? strtotime((string) $ev['attendance_close_at']) : null;
                                $evOpenNow = ($evOpen !== null && $evOpen <= time() && ($evClose === null || $evClose > time()));
                            ?>
                                <div class="mt-1"><code><?= esc($ev['attendance_code']) ?></code> <?= $evOpenNow ? '<span class="badge bg-success text-white">Buka</span>' : '' ?></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= $badgeCls ?>"><?= esc(str_replace('_', ' ', ucfirst($st))) ?></span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= route_to('workspace.admin.events.detail', $ev['id']) ?>" class="btn btn-sm btn-primary rounded-2" title="Studio Event">
                                <i class="fas fa-sliders-h me-1"></i>Studio
                            </a>
                            <a href="<?= route_to('workspace.admin.events.edit', $ev['id']) ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Ubah Info">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="<?= route_to('workspace.admin.events.delete', $ev['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus"
                                        data-confirm="Hapus event &quot;<?= esc($ev['title'], 'attr') ?>&quot;?"
                                        data-title="Hapus Event" data-type="danger" data-btn-text="Ya, Hapus">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?= $this->endSection() ?>
