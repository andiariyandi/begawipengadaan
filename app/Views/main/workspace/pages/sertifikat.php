<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$certificates         = $certificates ?? [];
$eligibilityList      = $eligibilityList ?? [];
$eventEligibilityList = $eventEligibilityList ?? [];

$nonIssuedClasses = array_values(array_filter($eligibilityList, static fn($item) => empty($item['is_issued'])));
$nonIssuedEvents  = array_values(array_filter($eventEligibilityList, static fn($item) => empty($item['is_issued'])));

$issuedCount = 0;
foreach ($certificates as $cRow) {
    if (($cRow['status'] ?? '') === 'issued') {
        $issuedCount++;
    }
}
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($pageTitle ?? 'Sertifikat Saya') ?></h1>
                <p class="wsp-hero__desc">
                    Kelola sertifikat kelulusan resmi yang telah terbit, validasi dokumen, serta pantau progres eligibilitas sertifikat Anda.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Terbit <strong><?= $issuedCount ?></strong></span>
                    <span class="wsp-hero__metric">Proses Kelas <strong><?= count($nonIssuedClasses) ?></strong></span>
                    <span class="wsp-hero__metric">Proses Event <strong><?= count($nonIssuedEvents) ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('public.certificate.verify') ?>" target="_blank" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:shield-check-bold-duotone"></iconify-icon>
                    <span>Verifikasi Publik</span>
                </a>
                <a href="<?= route_to('workspace.participant.classes') ?>" class="wsp-hero__btn">
                    <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                    <span>Kelas Saya</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Unified Single Toolbar -->
    <div class="wsp-unified-bar">
        <ul class="nav wsp-tabs" id="certTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-cert-issued-btn" data-bs-toggle="tab" data-bs-target="#tab-cert-issued" type="button" role="tab">
                    <iconify-icon icon="solar:medal-ribbons-star-bold-duotone"></iconify-icon>
                    <span>Sertifikat Terbit</span>
                    <span class="wsp-tab-count"><?= count($certificates) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-cert-class-btn" data-bs-toggle="tab" data-bs-target="#tab-cert-class" type="button" role="tab">
                    <iconify-icon icon="solar:diploma-bold-duotone"></iconify-icon>
                    <span>Eligibilitas Kelas</span>
                    <span class="wsp-tab-count"><?= count($nonIssuedClasses) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-cert-event-btn" data-bs-toggle="tab" data-bs-target="#tab-cert-event" type="button" role="tab">
                    <iconify-icon icon="solar:calendar-check-bold-duotone"></iconify-icon>
                    <span>Eligibilitas Event</span>
                    <span class="wsp-tab-count"><?= count($nonIssuedEvents) ?></span>
                </button>
            </li>
        </ul>

        <div class="wsp-unified-bar__filters">
            <div class="wsp-search-wrap">
                <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                <input type="text" id="wsCertSearchInput" class="form-control" placeholder="Cari judul atau nomor sertifikat...">
            </div>
            <select id="wsCertSourceSelect" class="form-select wsp-sort-select" aria-label="Filter sumber sertifikat">
                <option value="all" selected>Semua Sumber</option>
                <option value="class">Kelas Pelatihan</option>
                <option value="event">Event &amp; Kegiatan</option>
            </select>
        </div>
    </div>

    <!-- 3. Tab Panes -->
    <div class="tab-content" id="certTabContent">
        <!-- TAB 1: SERTIFIKAT TERBIT -->
        <div class="tab-pane fade show active" id="tab-cert-issued" role="tabpanel">
            <?php if ($certificates === []): ?>
                <div class="wsp-empty-state">
                    <div class="mb-2" style="font-size: 44px; color: #0c5aa6;">
                        <iconify-icon icon="solar:medal-ribbons-star-bold-duotone"></iconify-icon>
                    </div>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Belum Ada Sertifikat Resmi Diterbitkan</h2>
                    <p class="text-muted small mx-auto mb-3" style="max-width: 500px;">
                        Sertifikat diterbitkan setelah Anda menuntaskan 100% materi &amp; evaluasi kelas dengan passing grade terpenuhi atau mengonfirmasi kehadiran event yang menyediakan e-sertifikat.
                    </p>
                    <a href="<?= route_to('workspace.participant.classes') ?>" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        Lihat Pembelajaran Saya
                    </a>
                </div>
            <?php else: ?>
                <div class="wsp-cert-grid ws-paginated-container" data-page-size="9" data-always-paginate="true">
                    <?php foreach ($certificates as $cert): ?>
                        <?php
                        $cat      = (string) ($cert['cert_category'] ?? (! empty($cert['event_title']) ? 'event' : 'class'));
                        $status   = (string) ($cert['status'] ?? 'pending');
                        $titleTxt = $cert['event_title'] ?? $cert['course_title'] ?? $cert['class_name'] ?? 'Kegiatan / Pelatihan PBJ';
                        $subTxt   = ! empty($cert['event_title']) ? 'Event & Kegiatan PBJ' : ($cert['class_name'] ?? 'Kelas Pelatihan');
                        $cardMod  = match ($status) {
                            'issued'  => 'wsp-cert-card wsp-cert-card--issued',
                            'pending' => 'wsp-cert-card wsp-cert-card--pending',
                            default   => 'wsp-cert-card wsp-cert-card--blocked',
                        };
                        $searchBlob = strtolower(trim($titleTxt . ' ' . $subTxt . ' ' . ($cert['certificate_number'] ?? '')));
                        ?>
                        <article class="<?= $cardMod ?> ws-paginated-item ws-cert-card-item"
                                 data-search="<?= esc($searchBlob) ?>"
                                 data-source="<?= esc($cat) ?>">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="badge <?= $cat === 'event' ? 'bg-info-subtle text-info-emphasis' : 'bg-primary-subtle text-primary-emphasis' ?> rounded-pill px-2 py-1" style="font-size: 10.5px;">
                                        <?= $cat === 'event' ? 'Event PBJ' : 'Kelas Pelatihan' ?>
                                    </span>

                                    <?php if ($status === 'issued'): ?>
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 10.5px;">
                                            <i class="bi bi-check-circle-fill me-1"></i> Terbit
                                        </span>
                                    <?php elseif ($status === 'pending'): ?>
                                        <span class="badge bg-warning text-dark rounded-pill px-2 py-1" style="font-size: 10.5px;">
                                            <i class="bi bi-clock-history me-1"></i> Verifikasi
                                        </span>
                                    <?php elseif ($status === 'revoked'): ?>
                                        <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-1" style="font-size: 10.5px;">Dicabut</span>
                                    <?php endif; ?>
                                </div>

                                <h2 class="wsp-task-card__title mb-1"><?= esc($titleTxt) ?></h2>
                                <div class="wsp-task-card__class mb-2" title="<?= esc($subTxt) ?>"><?= esc($subTxt) ?></div>

                                <div class="wsp-cert-no">
                                    <code title="<?= esc($cert['certificate_number']) ?>"><?= esc($cert['certificate_number']) ?></code>
                                    <span class="text-muted flex-shrink-0" style="font-size: 10.5px;">
                                        <?= ! empty($cert['issued_at']) ? esc(date('d M y', strtotime($cert['issued_at']))) : 'Antrean' ?>
                                    </span>
                                </div>
                            </div>

                            <div class="d-flex align-items-center gap-2 pt-2 border-top">
                                <?php if ($status === 'issued'): ?>
                                    <a href="<?= route_to('workspace.participant.certificate.download', $cert['id']) ?>" class="btn btn-primary btn-sm rounded-pill flex-grow-1 fw-semibold">
                                        <i class="fas fa-download me-1"></i> Unduh PDF
                                    </a>
                                <?php endif; ?>
                                <a href="<?= site_url('verifikasi-sertifikat/' . urlencode($cert['certificate_number'])) ?>" target="_blank" class="btn btn-outline-secondary btn-sm rounded-pill <?= $status === 'issued' ? '' : 'flex-grow-1' ?> px-3 fw-semibold">
                                    <i class="fas fa-shield-alt me-1"></i> Validasi
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB 2: ELIGIBILITAS KELAS -->
        <div class="tab-pane fade" id="tab-cert-class" role="tabpanel">
            <?php if ($nonIssuedClasses === []): ?>
                <div class="wsp-empty-state">
                    <h2 class="h6 fw-bold mb-1" style="color: #082f5c;">Tidak Ada Kelas Menunggu Sertifikat</h2>
                    <p class="text-muted small mb-0">Seluruh kelas aktif Anda yang menyediakan sertifikat sudah terbit atau belum dimulai.</p>
                </div>
            <?php else: ?>
                <div class="wsp-cert-grid ws-paginated-container" data-page-size="9" data-always-paginate="true">
                    <?php foreach ($nonIssuedClasses as $enr): ?>
                        <?php
                        $isPending  = ! empty($enr['is_pending_approval']);
                        $isEligible = ! empty($enr['is_eligible']);
                        $cardMod    = $isPending ? 'wsp-cert-card wsp-cert-card--pending' : ($isEligible ? 'wsp-cert-card wsp-cert-card--issued' : 'wsp-cert-card wsp-cert-card--blocked');
                        $searchBlob = strtolower(trim(($enr['class_name'] ?? '') . ' ' . ($enr['class_code'] ?? '') . ' ' . ($enr['course_title'] ?? '')));
                        ?>
                        <article class="<?= $cardMod ?> ws-paginated-item ws-cert-card-item"
                                 data-search="<?= esc($searchBlob) ?>"
                                 data-source="class">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 10.5px;">
                                        <?= esc($enr['class_code']) ?>
                                    </span>

                                    <?php if ($isPending): ?>
                                        <span class="badge bg-info-subtle text-info-emphasis rounded-pill px-2 py-1" style="font-size: 10.5px;">
                                            <i class="bi bi-hourglass-split me-1"></i> Siap Terbit
                                        </span>
                                    <?php elseif ($isEligible): ?>
                                        <span class="badge bg-success text-white rounded-pill px-2 py-1" style="font-size: 10.5px;">
                                            <i class="bi bi-check-circle-fill me-1"></i> Eligible
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger rounded-pill px-2 py-1" style="font-size: 10.5px;">
                                            Belum Memenuhi
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <h2 class="wsp-task-card__title mb-1"><?= esc($enr['class_name']) ?></h2>
                                <div class="wsp-task-card__class mb-2" title="<?= esc($enr['course_title']) ?>"><?= esc($enr['course_title']) ?></div>

                                <div class="wsp-cert-metrics mb-2">
                                    <div class="wsp-cert-metric">
                                        <span>Progres</span>
                                        <strong class="<?= $enr['progress_percent'] >= 100 ? 'text-success' : 'text-dark' ?>"><?= $enr['progress_percent'] ?>%</strong>
                                    </div>
                                    <div class="wsp-cert-metric">
                                        <span>Nilai / Min <?= $enr['passing_grade'] ?></span>
                                        <strong class="<?= $enr['final_score'] >= $enr['passing_grade'] ? 'text-success' : 'text-danger' ?>"><?= $enr['final_score'] ?></strong>
                                    </div>
                                </div>

                                <?php if (! empty($enr['unmet_reasons'])): ?>
                                    <div class="p-2 rounded-3 bg-danger-subtle text-danger small" style="font-size: 11px; line-height: 1.35;">
                                        <i class="bi bi-exclamation-circle me-1"></i><?= esc($enr['unmet_reasons'][0]) ?>
                                        <?php if (count($enr['unmet_reasons']) > 1): ?>
                                            <span>(+<?= count($enr['unmet_reasons']) - 1 ?> syarat lain)</span>
                                        <?php endif; ?>
                                    </div>
                                <?php elseif ($isPending): ?>
                                    <div class="p-2 rounded-3 bg-info-subtle text-info-emphasis small" style="font-size: 11px; line-height: 1.35;">
                                        <i class="bi bi-check-circle me-1"></i> Syarat tuntas. Siap diterbitkan melalui batch sertifikat Admin.
                                    </div>
                                <?php endif; ?>
                            </div>

                            <div class="pt-2 border-top">
                                <a href="<?= route_to('workspace.participant.study', (string) $enr['class_id']) ?>" class="btn btn-primary btn-sm rounded-pill w-100 fw-semibold">
                                    Buka Ruang Belajar <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB 3: ELIGIBILITAS EVENT -->
        <div class="tab-pane fade" id="tab-cert-event" role="tabpanel">
            <?php if ($nonIssuedEvents === []): ?>
                <div class="wsp-empty-state">
                    <h2 class="h6 fw-bold mb-1" style="color: #082f5c;">Tidak Ada Event Menunggu Sertifikat</h2>
                    <p class="text-muted small mb-0">Semua event bersertifikat yang Anda ikuti sudah terbit atau belum terdaftar.</p>
                </div>
            <?php else: ?>
                <div class="wsp-cert-grid ws-paginated-container" data-page-size="9" data-always-paginate="true">
                    <?php foreach ($nonIssuedEvents as $evItem): ?>
                        <?php
                        $isPresent  = ($evItem['attendance_status'] === 'present');
                        $canClaim   = ! empty($evItem['can_claim']);
                        $cardMod    = $isPresent || $canClaim ? 'wsp-cert-card wsp-cert-card--issued' : 'wsp-cert-card wsp-cert-card--blocked';
                        $searchBlob = strtolower(trim(($evItem['event_title'] ?? '') . ' ' . ($evItem['event_type'] ?? '')));
                        ?>
                        <article class="<?= $cardMod ?> ws-paginated-item ws-cert-card-item"
                                 data-search="<?= esc($searchBlob) ?>"
                                 data-source="event">
                            <div class="min-w-0">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                    <span class="badge bg-info-subtle text-info-emphasis rounded-pill px-2 py-1" style="font-size: 10.5px;">
                                        <?= strtoupper(esc($evItem['event_type'] ?? 'EVENT')) ?>
                                    </span>
                                    <?php if ($isPresent): ?>
                                        <span class="badge bg-success text-white rounded-pill px-2 py-1" style="font-size: 10.5px;">
                                            <i class="bi bi-check-circle-fill me-1"></i> Hadir Sah
                                        </span>
                                    <?php elseif ($canClaim): ?>
                                        <span class="badge bg-primary text-white rounded-pill px-2 py-1" style="font-size: 10.5px;">
                                            Siap Diklaim
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2 py-1" style="font-size: 10.5px;">
                                            Belum Hadir
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <h2 class="wsp-task-card__title mb-2"><?= esc($evItem['event_title']) ?></h2>

                                <p class="text-muted small mb-0" style="font-size: 11.5px; line-height: 1.4;">
                                    <?php if ($canClaim): ?>
                                        Syarat sertifikat telah terpenuhi. Buka Ruang Event untuk mengklaim e-sertifikat Anda.
                                    <?php elseif ($isPresent): ?>
                                        Kehadiran terverifikasi. Sertifikat sedang diproses penerbitannya oleh panitia.
                                    <?php else: ?>
                                        Isi presensi kegiatan saat sesi berlangsung atau selesaikan mode mandiri jika dibuka.
                                    <?php endif; ?>
                                </p>
                            </div>

                            <div class="pt-2 border-top">
                                <a href="<?= site_url('workspace/peserta/event-saya/' . esc($evItem['event_slug'])) ?>" class="btn <?= $canClaim ? 'btn-success' : 'btn-outline-primary' ?> btn-sm rounded-pill w-100 fw-semibold">
                                    <?= $canClaim ? 'Klaim E-Sertifikat' : 'Buka Ruang Event' ?> <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('wsCertSearchInput');
    var sourceSelect = document.getElementById('wsCertSourceSelect');
    var tabContent = document.getElementById('certTabContent');

    var currentSearch = '';
    var currentSource = 'all';

    function applyCertFilter() {
        var pane = tabContent ? tabContent.querySelector('.tab-pane.active') : document;
        if (!pane) return;
        var items = pane.querySelectorAll('.ws-cert-card-item');
        var ctrl = pane.querySelector('.ws-pagination-controls');
        if (!items.length) return;

        var isFiltering = (currentSearch !== '' || currentSource !== 'all');
        if (!isFiltering && ctrl) {
            ctrl.style.display = '';
            var activeBtn = ctrl.querySelector('.ws-page-btn.active') || ctrl.querySelector('.ws-page-nav span .ws-page-btn');
            if (activeBtn) {
                items.forEach(function (el) { el.classList.remove('d-none'); });
                activeBtn.click();
            }
            var oldEmpty = pane.querySelector('.ws-filter-empty-alert');
            if (oldEmpty) oldEmpty.remove();
            return;
        }

        if (isFiltering && ctrl) ctrl.style.display = 'none';

        var visible = 0;
        items.forEach(function (el) {
            var hay = (el.getAttribute('data-search') || '').toLowerCase();
            var src = (el.getAttribute('data-source') || 'class').toLowerCase();
            var okSearch = currentSearch === '' || hay.indexOf(currentSearch) !== -1;
            var okSource = currentSource === 'all' || src === currentSource;
            if (okSearch && okSource) {
                el.classList.remove('d-none');
                el.style.display = '';
                visible++;
            } else {
                el.classList.add('d-none');
                el.style.display = 'none';
            }
        });

        var emptyAlert = pane.querySelector('.ws-filter-empty-alert');
        if (visible === 0) {
            if (!emptyAlert) {
                emptyAlert = document.createElement('div');
                emptyAlert.className = 'ws-filter-empty-alert wsp-empty-state mt-2';
                emptyAlert.innerHTML = '<h3 class="h6 fw-bold mb-1" style="color:#082f5c;">Tidak Ada Data yang Cocok</h3><p class="text-muted small mb-0">Ubah kata kunci pencarian atau sumber filter.</p>';
                pane.appendChild(emptyAlert);
            }
        } else if (emptyAlert) {
            emptyAlert.remove();
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            currentSearch = (this.value || '').trim().toLowerCase();
            applyCertFilter();
        });
    }
    if (sourceSelect) {
        sourceSelect.addEventListener('change', function () {
            currentSource = this.value || 'all';
            applyCertFilter();
        });
    }
    document.querySelectorAll('#certTab button[data-bs-toggle="tab"]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function () {
            applyCertFilter();
        });
    });
});
</script>
<?= $this->endSection() ?>
