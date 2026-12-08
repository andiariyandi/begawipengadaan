<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/certificates/_nav', ['activeCertTab' => 'index']) ?>

<?php
$pendingTotal = (int) ($summary['learning_pending'] ?? 0) + (int) ($summary['event_pending'] ?? 0);
?>

<section class="wsh-hero wsh-hero--admin mb-4">
    <div class="wsh-hero__grid">
        <div>
            <h1 class="wsh-hero__title">Pusat Kelola E-Sertifikat PBJ</h1>
            <p class="wsh-hero__desc mb-0">
                Pengelolaan terpadu E-Sertifikat BegawiPengadaan: perancangan visual template &amp; placeholder PDF, penerbitan batch bertahap (*progress-based*) per Kelas/Event, verifikasi keaslian nomor/QR, serta arsip sertifikat resmi.
            </p>
        </div>
        <div>
            <div class="wsh-spotlight">
                <div class="wsh-spotlight__top">
                    <span class="wsh-spotlight__eyebrow">
                        <iconify-icon icon="solar:diploma-verified-bold-duotone"></iconify-icon>
                        <span>Siap Terbit Terpadu</span>
                    </span>
                    <span class="badge <?= $pendingTotal > 0 ? 'bg-warning text-dark' : 'bg-success text-white' ?> rounded-pill px-2">
                        <?= $pendingTotal ?> Antrean Batch
                    </span>
                </div>
                <h3 class="wsh-spotlight__title"><?= number_format((int) ($summary['total_issued'] ?? 0)) ?> Sertifikat Aktif</h3>
                <p class="wsh-spotlight__sub">
                    Kelas siap terbit: <?= (int) ($summary['learning_pending'] ?? 0) ?> &middot; Event hadir siap terbit: <?= (int) ($summary['event_pending'] ?? 0) ?>
                </p>
                <a href="<?= route_to('workspace.admin.certificates.batch') ?>" class="wsh-spotlight__cta">
                    <iconify-icon icon="solar:bolt-circle-bold"></iconify-icon>
                    <span>Buka Penerbitan Batch (Progress)</span>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Bar Verifikasi Cepat + Pintasan Template -->
<div class="wsh-panel p-3 mb-4">
    <div class="row g-2 align-items-center">
        <div class="col-lg-8">
            <form action="<?= route_to('workspace.admin.certificates.verify') ?>" method="post" class="d-flex flex-wrap gap-2">
                <?= csrf_field() ?>
                <div class="input-group input-group-sm flex-grow-1">
                    <span class="input-group-text bg-white"><i class="fas fa-search text-primary"></i></span>
                    <input type="text" name="search_query" class="form-control" required
                           value="<?= esc((string) ($verifyResult['query'] ?? ''), 'attr') ?>"
                           placeholder="Verifikasi cepat: masukkan Nomor Sertifikat (mis. SERT-00035/...) atau Token QR...">
                    <button type="submit" class="btn btn-primary fw-semibold px-3">Periksa Keaslian</button>
                </div>
            </form>
        </div>
        <div class="col-lg-4 d-flex justify-content-lg-end gap-2">
            <a href="<?= route_to('workspace.admin.certificates.templates') ?>" class="btn btn-sm btn-outline-primary rounded-3">
                <i class="fas fa-paint-brush me-1"></i>Template (<?= (int) ($summary['templates_active'] ?? 0) ?>)
            </a>
            <a href="<?= route_to('workspace.admin.certificates.batch') ?>" class="btn btn-sm btn-success rounded-3 fw-semibold">
                <i class="fas fa-bolt me-1"></i>Terbitkan Batch
            </a>
        </div>
    </div>

    <?php if (! empty($verifyResult)): ?>
        <div class="mt-3 p-3 rounded-3 border <?= ! empty($verifyResult['found']) ? 'bg-success-subtle border-success' : 'bg-danger-subtle border-danger' ?>">
            <?php if (! empty($verifyResult['found']) && ! empty($verifyResult['cert'])):
                $vc = $verifyResult['cert'];
            ?>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div class="small">
                        <span class="badge bg-success text-white me-1">TERVERIFIKASI</span>
                        <strong class="font-monospace text-navy"><?= esc($vc['certificate_number']) ?></strong>
                        &middot; <?= esc($vc['holder_name'] ?? '-') ?>
                        &middot; Status: <strong><?= esc(strtoupper((string) ($vc['status'] ?? 'issued'))) ?></strong>
                    </div>
                    <a href="<?= route_to('workspace.admin.certificates.detail', $vc['id']) ?>" class="btn btn-xs btn-primary rounded-2 py-1 px-2 small">
                        Buka Detail &amp; PDF
                    </a>
                </div>
            <?php else: ?>
                <div class="small text-danger fw-semibold">
                    <i class="fas fa-times-circle me-1"></i>Sertifikat dengan nomor / token "<?= esc((string) ($verifyResult['query'] ?? '')) ?>" tidak ditemukan di database.
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>

<?php
$kpis = [
    ['title' => 'Total Sertifikat Terbit', 'val' => (int) ($summary['total_issued'] ?? 0), 'sub' => (int) ($summary['revoked'] ?? 0) . ' sertifikat dicabut', 'ico' => 'solar:medal-ribbon-star-bold-duotone', 'tone' => 'is-emerald'],
    ['title' => 'Sertifikat Arena Belajar', 'val' => (int) ($summary['learning_issued'] ?? 0), 'sub' => (int) ($summary['learning_pending'] ?? 0) . ' lulusan belum terbit', 'ico' => 'solar:square-academic-cap-2-bold-duotone', 'tone' => ''],
    ['title' => 'Sertifikat Event PBJ', 'val' => (int) ($summary['event_issued'] ?? 0), 'sub' => (int) ($summary['event_pending'] ?? 0) . ' hadir belum terbit', 'ico' => 'solar:calendar-mark-bold-duotone', 'tone' => 'is-sky'],
    ['title' => 'Template Desain Aktif', 'val' => (int) ($summary['templates_active'] ?? 0), 'sub' => 'Siap digunakan di Batch & Otomatis', 'ico' => 'solar:palette-bold-duotone', 'tone' => 'is-amber'],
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

<?php
$baseUrl = route_to('workspace.admin.certificates');
$buildUrl = static function (array $overrides = []) use ($baseUrl, $filterStatus, $filterSource, $filterQ): string {
    $params = array_filter([
        'status' => array_key_exists('status', $overrides) ? $overrides['status'] : ($filterStatus ?? ''),
        'source' => array_key_exists('source', $overrides) ? $overrides['source'] : ($filterSource ?? ''),
        'q'      => array_key_exists('q', $overrides) ? $overrides['q'] : ($filterQ ?? ''),
        'page'   => $overrides['page'] ?? '',
    ], static fn($v) => $v !== '' && $v !== null);
    return $params === [] ? $baseUrl : ($baseUrl . '?' . http_build_query($params));
};
?>
<div class="wsh-panel p-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0">Arsip Sertifikat Terbit &amp; Dicabut</h2>
            <p class="small text-muted mb-0">
                Diurutkan berdasarkan tanggal terbit terbaru (termasuk terbit ulang).
                <?php if (! empty($pagination['total'])): ?>
                    Menampilkan <strong><?= (int) $pagination['from'] ?>–<?= (int) $pagination['to'] ?></strong> dari <strong><?= number_format((int) $pagination['total']) ?></strong> sertifikat.
                <?php endif; ?>
            </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <form action="<?= $baseUrl ?>" method="get" class="d-flex gap-1">
                <?php if ($filterStatus !== ''): ?><input type="hidden" name="status" value="<?= esc($filterStatus, 'attr') ?>"><?php endif; ?>
                <?php if ($filterSource !== ''): ?><input type="hidden" name="source" value="<?= esc($filterSource, 'attr') ?>"><?php endif; ?>
                <input type="search" name="q" value="<?= esc((string) ($filterQ ?? ''), 'attr') ?>"
                       class="form-control form-control-sm" style="min-width: 210px;"
                       placeholder="Cari nama, nomor, kegiatan...">
                <button type="submit" class="btn btn-sm btn-outline-primary rounded-2"><i class="fas fa-search"></i></button>
                <?php if (($filterQ ?? '') !== ''): ?>
                    <a href="<?= $buildUrl(['q' => '', 'page' => '']) ?>" class="btn btn-sm btn-light border rounded-2" title="Reset pencarian"><i class="fas fa-times"></i></a>
                <?php endif; ?>
            </form>
            <div class="d-flex flex-wrap gap-1 small">
                <a href="<?= $baseUrl ?>" class="btn btn-xs rounded-pill px-2.5 py-1 <?= $filterStatus === '' && $filterSource === '' && ($filterQ ?? '') === '' ? 'btn-primary' : 'btn-light border' ?>">Semua</a>
                <a href="<?= $buildUrl(['status' => $filterStatus === 'issued' ? '' : 'issued', 'page' => '']) ?>" class="btn btn-xs rounded-pill px-2.5 py-1 <?= $filterStatus === 'issued' ? 'btn-success' : 'btn-light border' ?>">Aktif</a>
                <a href="<?= $buildUrl(['status' => $filterStatus === 'revoked' ? '' : 'revoked', 'page' => '']) ?>" class="btn btn-xs rounded-pill px-2.5 py-1 <?= $filterStatus === 'revoked' ? 'btn-danger' : 'btn-light border' ?>">Dicabut</a>
                <a href="<?= $buildUrl(['source' => $filterSource === 'learning_enrollment' ? '' : 'learning_enrollment', 'page' => '']) ?>" class="btn btn-xs rounded-pill px-2.5 py-1 <?= $filterSource === 'learning_enrollment' ? 'btn-info text-white' : 'btn-light border' ?>">Arena Belajar</a>
                <a href="<?= $buildUrl(['source' => $filterSource === 'event_registration' ? '' : 'event_registration', 'page' => '']) ?>" class="btn btn-xs rounded-pill px-2.5 py-1 <?= $filterSource === 'event_registration' ? 'btn-info text-white' : 'btn-light border' ?>">Event PBJ</a>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0 ws-no-datatable">
            <thead>
                <tr>
                    <th>Nomor Sertifikat</th>
                    <th>Pemegang Sertifikat</th>
                    <th>Sumber, Kegiatan &amp; Template</th>
                    <th>Tanggal Terbit</th>
                    <th>Status</th>
                    <th class="text-end" width="160">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($items)): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada arsip sertifikat sesuai filter.</td></tr>
                <?php else: foreach ($items as $c):
                    $isEvent = ($c['source_type'] ?? '') === 'event_registration';
                    $activityTitle = $isEvent
                        ? ($c['event_title'] ?? 'Event PBJ')
                        : ($c['class_name'] ?? ($c['course_title'] ?? 'Kelas Pembelajaran'));
                ?>
                    <tr>
                        <td>
                            <a href="<?= route_to('workspace.admin.certificates.detail', $c['id']) ?>" class="fw-bold font-monospace text-primary text-decoration-none">
                                <?= esc($c['certificate_number']) ?>
                            </a>
                        </td>
                        <td>
                            <?php $certUid = (int) ($c['user_id'] ?? 0); ?>
                            <?php if ($certUid > 0): ?>
                                <div role="button" tabindex="0" class="fw-bold text-navy ws-user-trigger d-inline-block" data-ws-user-id="<?= $certUid ?>"><?= esc($c['holder_name'] ?: '-') ?></div>
                            <?php else: ?>
                                <div class="fw-bold text-navy"><?= esc($c['holder_name'] ?: '-') ?></div>
                            <?php endif; ?>
                            <div class="small text-muted"><?= esc($c['holder_email'] ?? '-') ?></div>
                        </td>
                        <td class="small">
                            <span class="badge <?= $isEvent ? 'bg-info-subtle text-info' : 'bg-primary-subtle text-primary' ?>">
                                <?= $isEvent ? 'Event PBJ' : 'Arena Belajar' ?>
                            </span>
                            <div class="fw-semibold text-navy text-truncate mt-1" style="max-width: 260px;" title="<?= esc($activityTitle, 'attr') ?>">
                                <?= esc($activityTitle) ?>
                            </div>
                            <div class="text-muted text-truncate" style="max-width: 260px; font-size: 0.72rem;">Template: <?= esc($c['template_name'] ?? 'Default Template') ?></div>
                        </td>
                        <td class="small text-muted">
                            <?= ! empty($c['issued_at']) ? date('d M Y H:i', strtotime((string) $c['issued_at'])) : '-' ?>
                        </td>
                        <td>
                            <span class="badge <?= ($c['status'] ?? '') === 'issued' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?>">
                                <?= ($c['status'] ?? '') === 'issued' ? 'Aktif (Issued)' : 'Dicabut (Revoked)' ?>
                            </span>
                        </td>
                        <td class="text-end text-nowrap">
                            <a href="<?= route_to('workspace.admin.certificates.preview', $c['id']) ?>" target="_blank" rel="noopener noreferrer"
                               class="btn btn-sm btn-outline-danger rounded-2" title="Pratinjau PDF">
                                <i class="fas fa-file-pdf"></i>
                            </a>
                            <a href="<?= route_to('workspace.admin.certificates.download', $c['id']) ?>"
                               class="btn btn-sm btn-outline-primary rounded-2" title="Unduh PDF">
                                <i class="fas fa-download"></i>
                            </a>
                            <a href="<?= route_to('workspace.admin.certificates.detail', $c['id']) ?>"
                               class="btn btn-sm btn-primary rounded-2" title="Detail &amp; Kelola">
                                <i class="fas fa-sliders-h"></i>
                            </a>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>

    <?php if (! empty($pagination) && (int) ($pagination['total_pages'] ?? 1) > 1):
        $curP = (int) $pagination['page'];
        $maxP = (int) $pagination['total_pages'];
        $startP = max(1, $curP - 2);
        $endP   = min($maxP, $curP + 2);
    ?>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-3 mt-3 border-top small">
            <span class="text-muted">Halaman <strong><?= $curP ?></strong> dari <strong><?= $maxP ?></strong></span>
            <nav aria-label="Paginasi Arsip Sertifikat">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= $curP <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $buildUrl(['page' => max(1, $curP - 1)]) ?>">&laquo;</a>
                    </li>
                    <?php if ($startP > 1): ?>
                        <li class="page-item"><a class="page-link" href="<?= $buildUrl(['page' => 1]) ?>">1</a></li>
                        <?php if ($startP > 2): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif; ?>
                    <?php endif; ?>
                    <?php for ($p = $startP; $p <= $endP; $p++): ?>
                        <li class="page-item <?= $p === $curP ? 'active' : '' ?>">
                            <a class="page-link" href="<?= $buildUrl(['page' => $p]) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <?php if ($endP < $maxP): ?>
                        <?php if ($endP < $maxP - 1): ?><li class="page-item disabled"><span class="page-link">&hellip;</span></li><?php endif; ?>
                        <li class="page-item"><a class="page-link" href="<?= $buildUrl(['page' => $maxP]) ?>"><?= $maxP ?></a></li>
                    <?php endif; ?>
                    <li class="page-item <?= $curP >= $maxP ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= $buildUrl(['page' => min($maxP, $curP + 1)]) ?>">&raquo;</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?= $this->endSection() ?>
