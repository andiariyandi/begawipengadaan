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
                    <span class="badge bg-success text-white rounded-pill px-2"><?= (int) ($summary['open_live'] ?? 0) ?> Pendaftaran Aktif</span>
                </div>
                <h3 class="wsh-spotlight__title"><?= (int) ($summary['total'] ?? 0) ?> Agenda Event &amp; Rapat</h3>
                <p class="wsh-spotlight__sub">
                    <?= (int) ($summary['total_events'] ?? 0) ?> Event Umum &middot; <?= (int) ($summary['total_meetings'] ?? 0) ?> Rapat Kedinasan &middot; <?= (int) ($summary['attended'] ?? 0) ?> Hadir
                </p>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= route_to('workspace.admin.events.create') ?>" class="wsh-spotlight__cta">
                        <iconify-icon icon="solar:add-circle-bold"></iconify-icon>
                        <span>Buat Event PBJ</span>
                    </a>
                    <a href="<?= route_to('workspace.admin.events.create') ?>?kategori=rapat" class="wsh-spotlight__cta bg-white text-navy">
                        <iconify-icon icon="solar:users-group-rounded-bold-duotone"></iconify-icon>
                        <span>Buat Rapat</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php
$anomTotal = (int) ($anomalies['missing_reg_open'] ?? 0)
    + (int) ($anomalies['missing_reg_close'] ?? 0)
    + (int) ($anomalies['cert_without_attendance'] ?? 0)
    + (int) ($anomalies['stale_active_status'] ?? 0)
    + (int) ($anomalies['unclosed_attendance'] ?? 0);
$eventAuditMetrics = [
    ['label' => 'Event Lampau Belum Finished',      'value' => (int) ($anomalies['stale_active_status'] ?? 0),     'tone' => 'warning'],
    ['label' => 'Presensi Lampau Belum Ditutup',    'value' => (int) ($anomalies['unclosed_attendance'] ?? 0),     'tone' => 'warning'],
    ['label' => 'Buka Daftar Kosong',               'value' => (int) ($anomalies['missing_reg_open'] ?? 0),        'tone' => 'warning'],
    ['label' => 'Tutup Daftar Kosong',              'value' => (int) ($anomalies['missing_reg_close'] ?? 0),       'tone' => 'warning'],
    ['label' => 'Sertifikat Tanpa Kode Presensi',   'value' => (int) ($anomalies['cert_without_attendance'] ?? 0), 'tone' => 'warning'],
];
$eventExtraLink = ((new \App\Services\Identity\AuthorizationService())->isFullAdmin() && (int) ($anomalies['attended_uncertified'] ?? 0) > 0)
    ? [
        'url'   => route_to('workspace.admin.certificates.batch') . '?tab=event',
        'label' => (int) $anomalies['attended_uncertified'] . ' Peserta Hadir Siap Terbit Sertifikat',
        'icon'  => 'fas fa-award',
    ]
    : null;
?>

<?php
$kpis = [
    ['title' => 'Pendaftaran Aktif Kini', 'val' => (int) ($summary['open_live'] ?? 0), 'sub' => (int) ($summary['coming_soon'] ?? 0) . ' coming soon · ' . (int) ($summary['draft'] ?? 0) . ' draft', 'ico' => 'solar:calendar-add-bold-duotone', 'tone' => 'is-emerald'],
    ['title' => 'Event Selesai', 'val' => (int) ($summary['finished'] ?? 0), 'sub' => (int) ($anomalies['stale_active_status'] ?? 0) . ' lampau perlu sinkronisasi', 'ico' => 'solar:verified-check-bold-duotone', 'tone' => ''],
    ['title' => 'Total Peserta Terdaftar', 'val' => (int) ($summary['registrations'] ?? 0), 'sub' => 'Akumulasi peserta terverifikasi', 'ico' => 'solar:users-group-rounded-bold-duotone', 'tone' => 'is-sky'],
    ['title' => 'Kehadiran Tercatat', 'val' => (int) ($summary['attended'] ?? 0), 'sub' => 'Peserta berstatus Hadir (present)', 'ico' => 'solar:qr-code-bold-duotone', 'tone' => 'is-amber'],
];
?>
<div class="row g-2 g-md-3 mb-4">
    <?php foreach ($kpis as $k): ?>
        <div class="col-6 col-xl-3">
            <div class="wsh-panel p-2 p-md-3 h-100 d-flex align-items-center gap-2 gap-md-3">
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
            <h2 class="h6 fw-bold text-navy mb-0">Daftar Seluruh Event &amp; Rapat PBJ (<?= count($events ?? []) ?> Agenda)</h2>
            <p class="small text-muted mb-0">Urutan: Unggulan &rarr; Tanggal Terbaru. Gunakan tombol kategori di bawah atau cari di tabel untuk memfilter.</p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div class="btn-group btn-group-sm" role="group" aria-label="Filter Kategori Agenda">
                <button type="button" class="btn btn-primary fw-semibold ws-ev-cat-filter active" data-cat="all">Semua (<?= count($events ?? []) ?>)</button>
                <button type="button" class="btn btn-outline-primary fw-semibold ws-ev-cat-filter" data-cat="event">Event (<?= (int) ($summary['total_events'] ?? 0) ?>)</button>
                <button type="button" class="btn btn-outline-primary fw-semibold ws-ev-cat-filter" data-cat="rapat">Rapat (<?= (int) ($summary['total_meetings'] ?? 0) ?>)</button>
            </div>
            <?= view('main/workspace/components/_audit_integritas_modal', [
                'modalId'         => 'wsAuditEventModal',
                'title'           => 'Audit Integritas & Jadwal Database Event',
                'subtitle'        => 'Pemeriksaan status event, jendela pendaftaran, sesi presensi, dan kode sertifikat.',
                'buttonLabel'     => 'Audit Integritas',
                'anomTotal'       => $anomTotal,
                'metrics'         => $eventAuditMetrics,
                'extraLink'       => $eventExtraLink,
                'reconcileAction' => route_to('workspace.admin.events.reconcile'),
                'reconcileLabel'  => 'Rekonsiliasi Status, Jendela & Presensi',
                'reconcileNote'   => 'Normalisasi status event lampau yang jendela daftarnya berakhir menjadi Finished, tutup sesi presensi lewat jadwal, isi jendela kosong, dan generate kode presensi otomatis tanpa memangkas jendela pendaftaran susulan.',
            ]) ?>
            <div class="d-flex flex-wrap gap-2">
                <a href="<?= route_to('workspace.admin.events.create') . '?kategori=rapat' ?>" class="btn btn-sm btn-outline-primary bg-white text-primary rounded-3 fw-semibold">
                    <i class="fas fa-handshake me-1"></i>Buat Rapat Kedinasan
                </a>
                <a href="<?= route_to('workspace.admin.events.create') ?>" class="btn btn-sm btn-primary rounded-3">
                    <i class="fas fa-plus me-1"></i>Buat Event Baru
                </a>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-mob-card-table" id="wsEvAdminTable" data-page-size="10" data-ws-title="Daftar Event dan Agenda PBJ">
            <thead>
                <tr>
                    <th width="78" data-nosort="1" class="no-sort no-export">Sampul</th>
                    <th>Judul Event</th>
                    <th>Tipe &amp; Moda</th>
                    <th>Jadwal &amp; Pendaftaran</th>
                    <th>Peserta / Kode</th>
                    <th>Status</th>
                    <th class="text-end" width="220">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($events)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-4">Belum ada agenda event.</td></tr>
                <?php else: foreach ($events as $ev):
                    $fallbackCover = base_url('assets/main/images/event/event-details-top-img-1.jpg');
                    $cover = $fallbackCover;
                    if (! empty($ev['cover_path'])) {
                        $rel = ltrim((string) $ev['cover_path'], '/');
                        if (is_file(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel))) {
                            $cover = base_url($rel);
                        } elseif (! empty($ev['cover_file_id'])) {
                            $cover = site_url('file/' . (int) $ev['cover_file_id']);
                        }
                    } elseif (! empty($ev['cover_file_id'])) {
                        $cover = site_url('file/' . (int) $ev['cover_file_id']);
                    }
                    $st = (string) ($ev['status'] ?? 'draft');
                    $badgeCls = match ($st) {
                        'open_registration' => 'bg-success-subtle text-success',
                        'coming_soon'       => 'bg-info-subtle text-info',
                        'full'              => 'bg-warning-subtle text-warning',
                        'finished'          => 'bg-primary-subtle text-primary',
                        'cancelled'         => 'bg-danger-subtle text-danger',
                        default             => 'bg-secondary-subtle text-secondary',
                    };
                    $searchKey = strtolower(($ev['title'] ?? '') . ' ' . ($ev['location'] ?? '') . ' ' . ($ev['attendance_code'] ?? ''));
                ?>
                    <tr class="ws-ev-admin-row" data-category="<?= esc(($ev['event_category'] ?? 'event') === 'rapat' ? 'rapat' : 'event', 'attr') ?>">
                        <td data-label="Sampul" class="no-export">
                            <img src="<?= esc($cover) ?>" alt="<?= esc($ev['title'], 'attr') ?>"
                                 class="rounded-3 border" style="width:68px; height:46px; object-fit:cover;"
                                 onerror="this.onerror=null;this.src='<?= esc($fallbackCover, 'js') ?>';">
                        </td>
                        <td data-label="Judul Event">
                            <div class="fw-bold text-navy">
                                <?php $isRowMeeting = ($ev['event_category'] ?? 'event') === 'rapat'; ?>
                                <?php if ($isRowMeeting): ?>
                                    <span class="badge bg-indigo-subtle text-primary border border-primary-subtle me-1"><i class="fas fa-handshake me-1"></i>Rapat Kedinasan</span>
                                <?php endif; ?>
                                <?= esc($ev['title']) ?>
                                <?php if (! empty($ev['is_featured'])): ?>
                                    <span class="badge bg-warning text-dark ms-1" title="Diprioritaskan di urutan awal galeri"><i class="fas fa-star"></i> Unggulan</span>
                                <?php endif; ?>
                            </div>
                            <?php if (! empty($ev['location'])): ?>
                                <div class="small text-muted text-truncate" style="max-width: 340px;"><i class="fas fa-map-marker-alt me-1 text-secondary"></i><?= esc($ev['location']) ?></div>
                            <?php endif; ?>
                            <div class="d-flex flex-wrap gap-2 mt-1" style="font-size: 11px;">
                                <?php if ($isRowMeeting): ?>
                                    <?php if (($ev['meeting_access_type'] ?? 'open') === 'closed'): ?>
                                        <span class="text-warning-emphasis fw-semibold"><i class="fas fa-lock me-1"></i>Tertutup (Kode Rapat)</span>
                                    <?php else: ?>
                                        <span class="text-primary fw-semibold"><i class="fas fa-door-open me-1"></i>Rapat Terbuka</span>
                                    <?php endif; ?>
                                <?php elseif (! empty($ev['certificate_enabled'])): ?>
                                    <span class="text-success fw-semibold"><i class="fas fa-certificate me-1"></i>E-Sertifikat</span>
                                <?php endif; ?>
                                <?php if (($ev['visibility'] ?? 'public') === 'internal'): ?>
                                    <span class="text-primary fw-semibold"><i class="fas fa-building me-1"></i>Internal ASN</span>
                                <?php elseif (($ev['visibility'] ?? 'public') === 'restricted'): ?>
                                    <span class="text-secondary fw-semibold"><i class="fas fa-lock me-1"></i>Terbatas</span>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td data-label="Tipe &amp; Moda">
                            <span class="badge bg-light text-dark border text-uppercase"><?= esc(\App\Services\Communication\MeetingService::formatTypeLabel((string) ($ev['type'] ?? 'webinar'))) ?></span>
                            <span class="badge bg-info-subtle text-info text-uppercase"><?= esc($ev['mode'] ?? 'online') ?></span>
                        </td>
                        <td data-label="Jadwal &amp; Pendaftaran" class="small text-muted" data-order="<?= ! empty($ev['start_at']) ? strtotime((string) $ev['start_at']) : 0 ?>">
                            <div><strong>Acara:</strong> <?= ! empty($ev['start_at']) ? date('d M Y H:i', strtotime((string) $ev['start_at'])) : '-' ?></div>
                            <?php if ($isRowMeeting): ?>
                                <div><span class="text-primary fw-semibold"><i class="fas fa-key me-1"></i>Akses via QR / Kode Rapat</span></div>
                            <?php else: ?>
                                <div><strong>Daftar:</strong>
                                    <?= ! empty($ev['registration_open_at']) ? date('d M y', strtotime((string) $ev['registration_open_at'])) : '<span class="text-danger">Kosong</span>' ?>
                                    &ndash;
                                    <?= ! empty($ev['registration_close_at']) ? date('d M y', strtotime((string) $ev['registration_close_at'])) : '<span class="text-danger">Kosong</span>' ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Peserta / Kode" class="small" data-order="<?= (int) ($ev['registered_count'] ?? 0) ?>">
                            <span class="badge bg-primary-subtle text-primary">
                                <?= (int) ($ev['registered_count'] ?? 0) ?><?= ! empty($ev['capacity']) ? ' / ' . (int) $ev['capacity'] : '' ?> terdaftar
                            </span>
                            <?php if ((int) ($ev['waitlist_count'] ?? 0) > 0): ?>
                                <span class="badge bg-warning-subtle text-warning"><?= (int) $ev['waitlist_count'] ?> waitlist</span>
                            <?php endif; ?>
                            <?php if ($isRowMeeting): ?>
                                <?php if (! empty($ev['meeting_code'])): ?>
                                    <div class="mt-1">Kode Rapat: <code><?= esc($ev['meeting_code']) ?></code></div>
                                <?php endif; ?>
                            <?php elseif (! empty($ev['attendance_code'])):
                                $evOpen  = ! empty($ev['attendance_open_at']) ? strtotime((string) $ev['attendance_open_at']) : null;
                                $evClose = ! empty($ev['attendance_close_at']) ? strtotime((string) $ev['attendance_close_at']) : null;
                                $evOpenNow = ($evOpen !== null && $evOpen <= time() && ($evClose === null || $evClose > time()));
                            ?>
                                <div class="mt-1"><code><?= esc($ev['attendance_code']) ?></code> <?= $evOpenNow ? '<span class="badge bg-success text-white">Buka</span>' : '' ?></div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Status">
                            <?php
                            $stLabelId = match ($st) {
                                'open_registration', 'published' => $isRowMeeting ? 'Rapat Aktif' : 'Pendaftaran Dibuka',
                                'coming_soon'                    => 'Coming Soon',
                                'full'                           => $isRowMeeting ? 'Kapasitas Penuh' : 'Kuota Penuh',
                                'finished'                       => 'Selesai',
                                'cancelled'                      => 'Dibatalkan',
                                default                          => 'Draft',
                            };
                            ?>
                            <span class="badge <?= $badgeCls ?>"><?= esc($stLabelId) ?></span>
                            <?php if (! empty($ev['is_reg_open_late'])): ?>
                                <div class="mt-1"><span class="badge bg-success-subtle text-success"><i class="fas fa-user-plus me-1"></i>Susulan Buka</span></div>
                            <?php elseif (! empty($ev['is_stale_active'])): ?>
                                <div class="mt-1"><span class="badge bg-warning-subtle text-warning"><i class="fas fa-clock me-1"></i>Jadwal Lewat</span></div>
                            <?php endif; ?>
                            <?php if (! empty($ev['is_self_paced_active'])): ?>
                                <div class="mt-1"><span class="badge bg-info-subtle text-info"><i class="fas fa-play-circle me-1"></i>Mandiri</span></div>
                            <?php endif; ?>
                        </td>
                        <td data-label="Aksi" class="text-end text-nowrap ws-ev-admin-actions">
                            <form action="<?= route_to('workspace.admin.events.toggle-featured', $ev['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit"
                                        class="btn btn-sm <?= ! empty($ev['is_featured']) ? 'btn-warning text-dark' : 'btn-outline-warning text-dark' ?> rounded-2"
                                        title="<?= ! empty($ev['is_featured']) ? 'Lepas Status Unggulan' : 'Jadikan Event Unggulan (Prioritas Urutan Galeri)' ?>">
                                    <i class="fas fa-star"></i>
                                </button>
                            </form>
                            <a href="<?= route_to('workspace.admin.events.detail', $ev['id']) ?>" class="btn btn-sm btn-primary rounded-2" title="Studio Event">
                                <i class="fas fa-sliders-h me-1"></i>Studio
                            </a>
                            <a href="<?= route_to('workspace.admin.events.edit', $ev['id']) ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Ubah Info">
                                <i class="fas fa-edit"></i>
                            </a>
                            <form action="<?= route_to('workspace.admin.events.duplicate', $ev['id']) ?>" method="post" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-secondary rounded-2" title="Duplikat Event ke Draft"
                                        data-confirm="Duplikat event &quot;<?= esc($ev['title'], 'attr') ?>&quot; beserta rundown &amp; evaluasinya sebagai Draft baru?"
                                        data-title="Duplikat Event" data-type="info" data-btn-text="Ya, Duplikat">
                                    <i class="fas fa-clone"></i>
                                </button>
                            </form>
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
<script>
document.addEventListener('DOMContentLoaded', function () {
    var filterBtns = document.querySelectorAll('.ws-ev-cat-filter');
    var adminRows = document.querySelectorAll('#wsEvAdminTable tbody .ws-ev-admin-row');
    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var cat = btn.dataset.cat || 'all';
            filterBtns.forEach(function (b) {
                var isAct = (b === btn);
                b.classList.toggle('btn-primary', isAct);
                b.classList.toggle('btn-outline-primary', !isAct);
                b.classList.toggle('active', isAct);
            });
            adminRows.forEach(function (row) {
                var rCat = row.dataset.category || 'event';
                row.dataset.wsExtHidden = (cat === 'all' || rCat === cat) ? '' : '1';
            });
            var tbl = document.getElementById('wsEvAdminTable');
            if (tbl) {
                tbl.dispatchEvent(new CustomEvent('ws:refresh'));
            }
        });
    });
});
</script>

<?= $this->endSection() ?>
