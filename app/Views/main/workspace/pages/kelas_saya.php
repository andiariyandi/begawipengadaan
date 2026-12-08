<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$enrollments      = $enrollments ?? [];
$completedClasses = $completedClasses ?? [];
$pendingClasses   = $pendingClasses ?? [];
$summary          = $summary ?? ['pending' => 0, 'active' => 0, 'completed' => 0, 'cancelled' => 0, 'withdrawn' => 0, 'issued_certificates' => 0];

$fmtLatestTs = static function (array $row): int {
    foreach ([$row['start_at'] ?? null, $row['class_created_at'] ?? null, $row['enrolled_at'] ?? null] as $dt) {
        if (! empty($dt) && is_string($dt)) {
            $ts = strtotime($dt);
            if ($ts !== false) {
                return $ts;
            }
        }
    }
    return (int) ($row['class_id'] ?? 0);
};

$statusBadge = static function (string $status): array {
    return match ($status) {
        'active'    => ['label' => 'Aktif',             'class' => 'bg-success text-white'],
        'completed' => ['label' => 'Selesai',           'class' => 'bg-primary text-white'],
        'pending'   => ['label' => 'Menunggu Approval', 'class' => 'bg-warning text-dark'],
        'withdrawn' => ['label' => 'Dibatalkan',        'class' => 'bg-secondary text-white'],
        default     => ['label' => 'Ditolak',           'class' => 'bg-danger text-white'],
    };
};

$levelLabel = static function (?string $level): string {
    return match (strtolower((string) $level)) {
        'basic', '1'        => 'Dasar',
        'intermediate', '2' => 'Menengah',
        'advanced', '3'     => 'Lanjutan',
        default             => 'Umum',
    };
};

$fmtCover = static function ($row): string {
    $candidates = [
        $row['class_cover_url'] ?? null,
        $row['class_cover_path'] ?? null,
        $row['cover_url'] ?? null,
        $row['course_cover_url'] ?? null,
        $row['cover_path'] ?? null,
    ];
    foreach ($candidates as $cand) {
        if (! empty($cand) && is_string($cand)) {
            $cand = trim($cand);
            if ($cand === '') {
                continue;
            }
            if (str_starts_with($cand, 'http://') || str_starts_with($cand, 'https://')) {
                return $cand;
            }
            $rel = ltrim($cand, '/');
            if (preg_match('#^(?:index\.php/)?file/(\d+)$#', $rel, $m)) {
                return site_url('file/' . $m[1]);
            }
            return base_url($rel);
        }
    }
    return base_url('assets/main/images/resources/course-details-img-1.jpg');
};

$methodBadge = static function (?string $method): array {
    return match (strtolower((string) $method)) {
        'offline', 'tatap_muka' => [
            'label' => 'Tatap Muka',
            'class' => 'bg-success text-white',
            'icon'  => 'solar:users-group-rounded-bold-duotone',
        ],
        'hybrid' => [
            'label' => 'Hybrid',
            'class' => 'bg-purple text-white',
            'icon'  => 'solar:shuffle-bold-duotone',
        ],
        default => [
            'label' => 'Online',
            'class' => 'bg-primary text-white',
            'icon'  => 'solar:laptop-bold-duotone',
        ],
    };
};

$renderClassCard = static function (array $item, string $context = 'all') use ($fmtLatestTs, $statusBadge, $levelLabel, $fmtCover, $methodBadge): string {
    $classId      = (int) ($item['class_id'] ?? 0);
    $status       = (string) ($item['enrollment_status'] ?? 'pending');
    $sBadge       = $statusBadge($status);
    $mBadge       = $methodBadge($item['learning_method'] ?? 'online');
    $pct          = (float) ($item['overall_percent'] ?? ($item['progress_summary']['percent'] ?? 0));
    $doneLessons  = (int) ($item['completed_lessons_count'] ?? ($item['progress_summary']['completed'] ?? 0));
    $totalLessons = (int) ($item['all_lessons_count'] ?? ($item['progress_summary']['total'] ?? 0));
    $finalScore   = $item['final_score'] ?? null;
    $isPassed     = ($item['is_passed'] ?? null) !== false && ($finalScore === null || (float) $finalScore >= (float) ($item['passing_grade'] ?? 70));
    $certId       = $item['certificate_id'] ?? null;
    $certNumber   = $item['certificate_number'] ?? null;
    $certStatus   = $item['certificate_status'] ?? null;
    $stateCode    = (string) ($item['state_code'] ?? 'in_learning');
    $cta          = $item['cta'] ?? [];
    $preTest      = $item['pre_test'] ?? [];
    $postTest     = $item['post_test'] ?? [];
    $trainers     = $item['trainers'] ?? [];
    $searchBlob   = strtolower(($item['class_name'] ?? '') . ' ' . ($item['course_title'] ?? '') . ' ' . ($item['class_code'] ?? ''));
    $latestTs     = $fmtLatestTs($item);

    $preDone  = ! empty($preTest['exists']) ? ! empty($preTest['completed']) : true;
    $postDone = ! empty($postTest['exists']) ? ! empty($postTest['completed']) : false;
    $matDone  = $totalLessons > 0 && $doneLessons >= $totalLessons;

    ob_start();
    ?>
    <article class="wsp-class-card ws-paginated-item ws-class-card-item"
             data-title="<?= esc($searchBlob) ?>"
             data-method="<?= esc(strtolower($item['learning_method'] ?? 'online')) ?>"
             data-progress="<?= $status === 'completed' ? 100 : $pct ?>"
             data-latest="<?= $latestTs ?>"
             data-class-id="<?= $classId ?>"
             data-name="<?= esc($item['class_name'] ?? '') ?>">
        <div class="wsp-class-card__cover">
            <img src="<?= $fmtCover($item) ?>"
                 alt="<?= esc($item['course_title'] ?? 'Cover') ?>"
                 onerror="this.onerror=null;this.src='<?= base_url('assets/main/images/resources/course-details-img-1.jpg') ?>';">
            <div class="wsp-class-card__scrim"></div>
            <div class="wsp-class-card__top-tags">
                <?php if ($context === 'completed'): ?>
                    <span class="badge <?= $isPassed ? 'bg-success' : 'bg-danger' ?> text-white rounded-pill px-2 py-1" style="font-size: 10px;">
                        <?= $isPassed ? 'Lulus' : 'Belum PG' ?>
                    </span>
                <?php else: ?>
                    <span class="badge <?= $sBadge['class'] ?> rounded-pill px-2 py-1 fw-bold" style="font-size: 10px;">
                        <?= esc($sBadge['label']) ?>
                    </span>
                <?php endif; ?>
                <span class="badge <?= $mBadge['class'] ?> rounded-pill px-2 py-1 d-inline-flex align-items-center gap-1" style="font-size: 10px;">
                    <iconify-icon icon="<?= $mBadge['icon'] ?>"></iconify-icon>
                    <span><?= esc($mBadge['label']) ?></span>
                </span>
            </div>
            <span class="wsp-class-card__code"><?= esc($item['class_code'] ?? '-') ?></span>
            <?php if ($status === 'completed'): ?>
                <span class="wsp-card-pct-pill">Nilai <?= $finalScore !== null ? number_format((float) $finalScore, 1) : '100' ?></span>
            <?php elseif ($status === 'active'): ?>
                <span class="wsp-card-pct-pill"><?= number_format($pct, 0) ?>%</span>
            <?php endif; ?>
        </div>

        <div class="wsp-class-card__body">
            <div class="min-w-0">
                <h2 class="wsp-class-card__title"><?= esc($item['class_name'] ?? '-') ?></h2>
                <div class="wsp-class-card__course mt-1">
                    <iconify-icon icon="solar:book-open-bold-duotone" class="text-primary flex-shrink-0"></iconify-icon>
                    <span><?= esc($item['course_title'] ?? '-') ?></span>
                </div>
            </div>

            <div class="wsp-card-inline-meta">
                <span>
                    <iconify-icon icon="solar:calendar-linear" class="text-primary"></iconify-icon>
                    <?= ! empty($item['start_at']) ? date('d M y', strtotime($item['start_at'])) : 'Fleksibel' ?>
                </span>
                <?php if (! empty($trainers[0]['name'])): ?>
                    <span class="text-truncate" style="max-width: 115px;">
                        <iconify-icon icon="solar:user-linear" class="text-warning flex-shrink-0"></iconify-icon>
                        <span class="text-truncate"><?= esc($trainers[0]['name']) ?></span>
                    </span>
                <?php else: ?>
                    <span><?= esc($levelLabel($item['course_level'] ?? 'basic')) ?></span>
                <?php endif; ?>
            </div>

            <?php if ($status === 'active'): ?>
                <div class="pt-1">
                    <div class="d-flex align-items-center justify-content-between mb-1" style="font-size: 11px;">
                        <span class="fw-semibold text-dark"><?= $doneLessons ?>/<?= $totalLessons ?> Materi</span>
                        <span class="text-muted">PG <?= (float) ($item['passing_grade'] ?? 70) ?>%</span>
                    </div>
                    <div class="wsp-progress-track" style="height: 5px;">
                        <div class="wsp-progress-fill <?= $pct >= 100 ? 'wsp-progress-fill--done' : '' ?>" style="width: <?= min(100, max(0, $pct)) ?>%;"></div>
                    </div>
                    <div class="wsp-journey-line" aria-label="Tahapan pembelajaran">
                        <span class="wsp-jdot <?= ! empty($preTest['exists']) ? (! empty($preTest['completed']) ? 'wsp-jdot--done' : 'wsp-jdot--active') : 'wsp-jdot--done' ?>" title="1. Pre-Test">
                            <span class="wsp-jdot__dot"><?= (! empty($preTest['exists']) && empty($preTest['completed'])) ? '1' : '✓' ?></span>
                        </span>
                        <span class="wsp-jdot <?= $matDone ? 'wsp-jdot--done' : ($preDone ? 'wsp-jdot--active' : '') ?>" title="2. Materi">
                            <span class="wsp-jdot__dot"><?= $matDone ? '✓' : '2' ?></span>
                        </span>
                        <span class="wsp-jdot <?= $stateCode === 'module_quiz_required' ? 'wsp-jdot--active' : ($matDone ? 'wsp-jdot--done' : '') ?>" title="3. Kuis">
                            <span class="wsp-jdot__dot">3</span>
                        </span>
                        <span class="wsp-jdot <?= $stateCode === 'assignment_required' ? 'wsp-jdot--active' : '' ?>" title="4. Tugas">
                            <span class="wsp-jdot__dot">4</span>
                        </span>
                        <span class="wsp-jdot <?= $postDone ? 'wsp-jdot--done' : (! empty($postTest['is_unlocked']) ? 'wsp-jdot--active' : '') ?>" title="5. Post-Test">
                            <span class="wsp-jdot__dot"><?= $postDone ? '✓' : '5' ?></span>
                        </span>
                    </div>
                </div>
            <?php elseif ($status === 'completed'): ?>
                <div class="small text-muted pt-1" style="font-size: 11px;">
                    <?php if ($certStatus === 'issued' && ! empty($certNumber)): ?>
                        <span class="text-success fw-semibold"><iconify-icon icon="solar:medal-ribbons-star-bold-duotone" class="me-1"></iconify-icon>Sertifikat Terbit</span>
                    <?php else: ?>
                        <span>Selesai <?= ! empty($item['completed_at']) ? date('d M y', strtotime($item['completed_at'])) : (! empty($item['passed_at']) ? date('d M y', strtotime($item['passed_at'])) : '-') ?></span>
                    <?php endif; ?>
                </div>
            <?php elseif ($status === 'pending'): ?>
                <div class="small text-muted pt-1" style="font-size: 11px;">
                    Daftar: <?= ! empty($item['enrolled_at']) ? date('d M y', strtotime($item['enrolled_at'])) : '-' ?>
                </div>
            <?php endif; ?>

            <div class="wsp-class-card__actions">
                <?php if ($status === 'active'): ?>
                    <?php if (! empty($cta['url']) && empty($cta['disabled'])): ?>
                        <a href="<?= esc($cta['url']) ?>" class="btn btn-primary btn-sm flex-grow-1 shadow-xs" title="<?= esc($cta['label'] ?? 'Lanjut Belajar') ?>">
                            <iconify-icon icon="solar:play-bold-duotone"></iconify-icon>
                            <span>Belajar</span>
                        </a>
                    <?php else: ?>
                        <a href="<?= route_to('workspace.participant.study', $classId) ?>" class="btn btn-primary btn-sm flex-grow-1 shadow-xs">
                            <iconify-icon icon="solar:play-bold-duotone"></iconify-icon>
                            <span>Belajar</span>
                        </a>
                    <?php endif; ?>
                    <a href="<?= route_to('workspace.participant.transcript', (string) $classId) ?>" class="btn btn-outline-info btn-sm" title="Rapor PBJ">
                        <iconify-icon icon="solar:document-text-bold-duotone"></iconify-icon>
                    </a>
                    <a href="<?= route_to('workspace.participant.class.detail', $classId) ?>" class="btn btn-outline-secondary btn-sm" title="Detail Kelas">
                        <iconify-icon icon="solar:info-circle-linear"></iconify-icon>
                    </a>
                <?php elseif ($status === 'completed'): ?>
                    <?php if ($certStatus === 'issued' && ! empty($certId)): ?>
                        <a href="<?= route_to('workspace.participant.certificate.download', (string) $certId) ?>" class="btn btn-success btn-sm flex-grow-1">
                            <iconify-icon icon="solar:download-minimalistic-bold-duotone"></iconify-icon>
                            <span>Sertifikat</span>
                        </a>
                    <?php else: ?>
                        <a href="<?= route_to('workspace.participant.class.detail', $classId) ?>" class="btn btn-outline-primary btn-sm flex-grow-1">
                            <span>Detail</span>
                        </a>
                    <?php endif; ?>
                    <a href="<?= route_to('workspace.participant.transcript', (string) $classId) ?>" class="btn btn-outline-info btn-sm" title="Rapor PBJ">
                        <iconify-icon icon="solar:document-text-bold-duotone"></iconify-icon>
                    </a>
                    <a href="<?= route_to('workspace.participant.class.detail', $classId) ?>" class="btn btn-outline-secondary btn-sm" title="Detail Kelas">
                        <iconify-icon icon="solar:info-circle-linear"></iconify-icon>
                    </a>
                <?php else: ?>
                    <a href="<?= route_to('workspace.participant.class.detail', $classId) ?>" class="btn btn-outline-primary btn-sm w-100">
                        <span>Lihat Detail</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </article>
    <?php
    return (string) ob_get_clean();
};
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero Banner -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($pageTitle ?? 'Kelas Saya') ?></h1>
                <p class="wsp-hero__desc">
                    <?= esc($sectionContent['description'] ?? 'Pantau progres belajar, akses ruang kelas interaktif, evaluasi materi & kuis, hingga perolehan sertifikat kelulusan resmi Anda.') ?>
                </p>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= site_url('arena-belajar/kelas') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:compass-bold-duotone"></iconify-icon>
                    <span>Katalog Kelas</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Unified Single Toolbar: Tabs + Search + Method + Sort -->
    <div class="wsp-unified-bar">
        <ul class="nav wsp-tabs" id="kelasTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-semua-btn" data-bs-toggle="tab" data-bs-target="#tab-semua" type="button" role="tab">
                    <iconify-icon icon="solar:widget-2-bold-duotone"></iconify-icon>
                    <span>Semua Kelas</span>
                    <span class="wsp-tab-count"><?= count($enrollments) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-selesai-btn" data-bs-toggle="tab" data-bs-target="#tab-selesai" type="button" role="tab">
                    <iconify-icon icon="solar:cup-star-bold-duotone"></iconify-icon>
                    <span>Selesai</span>
                    <span class="wsp-tab-count"><?= count($completedClasses) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-pending-btn" data-bs-toggle="tab" data-bs-target="#tab-pending" type="button" role="tab">
                    <iconify-icon icon="solar:hourglass-bold-duotone"></iconify-icon>
                    <span>Menunggu Approval</span>
                    <span class="wsp-tab-count"><?= count($pendingClasses) ?></span>
                </button>
            </li>
        </ul>

        <div class="wsp-unified-bar__filters">
            <div class="wsp-search-wrap">
                <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                <input type="text" id="wsClassSearchInput" class="form-control" placeholder="Cari kelas atau kode...">
            </div>
            <select id="wsClassMethodSelect" class="form-select wsp-sort-select" aria-label="Filter metode kelas">
                <option value="all" selected>Semua Metode</option>
                <option value="online">Online LMS</option>
                <option value="offline">Tatap Muka</option>
                <option value="hybrid">Hybrid</option>
            </select>
            <select id="wsClassSortSelect" class="form-select wsp-sort-select" aria-label="Urutkan daftar kelas">
                <option value="latest-desc" selected>Kelas Terbaru</option>
                <option value="progress-desc">Progres Tertinggi</option>
                <option value="name-asc">Nama Kelas (A-Z)</option>
                <option value="progress-asc">Progres Terendah</option>
            </select>
        </div>
    </div>

    <!-- 3. Tab Panes (4 Cards x 3 Rows = 12 Cards/Page) -->
    <div class="tab-content" id="kelasTabContent">
        <!-- TAB 1: SEMUA KELAS (DEFAULT NO FILTER STATUS) -->
        <div class="tab-pane fade show active" id="tab-semua" role="tabpanel">
            <?php if ($enrollments === []): ?>
                <div class="wsp-empty-state">
                    <div class="mb-2" style="font-size: 46px; color: #0c5aa6;">
                        <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                    </div>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Belum Ada Kelas Terdaftar</h2>
                    <p class="text-muted small mx-auto mb-3" style="max-width: 440px;">
                        Mulai perjalanan kompetensi Anda dengan mendaftar pada program pembelajaran atau pelatihan yang tersedia.
                    </p>
                    <a href="<?= site_url('arena-belajar/kelas') ?>" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        Eksplorasi Katalog Kelas
                    </a>
                </div>
            <?php else: ?>
                <div class="wsp-class-grid wsp-class-grid--quad ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($enrollments as $item): ?>
                        <?= $renderClassCard($item, 'all') ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB 2: SELESAI -->
        <div class="tab-pane fade" id="tab-selesai" role="tabpanel">
            <?php if ($completedClasses === []): ?>
                <div class="wsp-empty-state">
                    <div class="mb-2" style="font-size: 46px; color: #059669;">
                        <iconify-icon icon="solar:cup-star-bold-duotone"></iconify-icon>
                    </div>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Belum Ada Kelas Selesai</h2>
                    <p class="text-muted small mb-0">
                        Kelas yang telah tuntas beserta rincian nilai akhir dan sertifikat kelulusan resmi akan tampil di sini.
                    </p>
                </div>
            <?php else: ?>
                <div class="wsp-class-grid wsp-class-grid--quad ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($completedClasses as $item): ?>
                        <?= $renderClassCard($item, 'completed') ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- TAB 3: MENUNGGU APPROVAL -->
        <div class="tab-pane fade" id="tab-pending" role="tabpanel">
            <?php if ($pendingClasses === []): ?>
                <div class="wsp-empty-state">
                    <div class="mb-2" style="font-size: 46px; color: #d97706;">
                        <iconify-icon icon="solar:hourglass-bold-duotone"></iconify-icon>
                    </div>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Tidak Ada Pendaftaran Menunggu Approval</h2>
                    <p class="text-muted small mb-0">Seluruh pengajuan pendaftaran kelas Anda telah diproses.</p>
                </div>
            <?php else: ?>
                <div class="wsp-class-grid wsp-class-grid--quad ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($pendingClasses as $item): ?>
                        <?= $renderClassCard($item, 'pending') ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('wsClassSearchInput');
    const methodSelect = document.getElementById('wsClassMethodSelect');
    const sortSelect = document.getElementById('wsClassSortSelect');
    const tabContent = document.getElementById('kelasTabContent');

    let currentMethod = 'all';
    let currentSearch = '';
    let currentSort = 'latest-desc';

    function filterCards() {
        const activePane = tabContent ? tabContent.querySelector('.tab-pane.active') : document;
        if (!activePane) return;

        const items = activePane.querySelectorAll('.ws-class-card-item');
        const paginationCtrl = activePane.querySelector('.ws-pagination-controls');
        if (!items || items.length === 0) return;

        const isFiltering = (currentSearch !== '' || currentMethod !== 'all');

        if (!isFiltering && paginationCtrl) {
            paginationCtrl.style.display = '';
            const activePageBtn = paginationCtrl.querySelector('.ws-page-btn.active') || paginationCtrl.querySelector('.ws-page-nav span .ws-page-btn');
            if (activePageBtn) {
                items.forEach(item => item.classList.remove('d-none'));
                activePageBtn.click();
            }
            const oldAlert = activePane.querySelector('.ws-filter-empty-alert');
            if (oldAlert) oldAlert.remove();
            return;
        }

        if (isFiltering && paginationCtrl) {
            paginationCtrl.style.display = 'none';
        }

        let visibleCount = 0;
        items.forEach(item => {
            const title = (item.getAttribute('data-title') || '').toLowerCase();
            const method = (item.getAttribute('data-method') || 'online').toLowerCase();
            const matchSearch = currentSearch === '' || title.includes(currentSearch);
            const matchMethod = currentMethod === 'all' || method === currentMethod || (currentMethod === 'offline' && method === 'tatap_muka');

            if (matchSearch && matchMethod) {
                item.classList.remove('d-none');
                item.style.display = '';
                visibleCount++;
            } else {
                item.classList.add('d-none');
                item.style.display = 'none';
            }
        });

        let emptyAlert = activePane.querySelector('.ws-filter-empty-alert');
        if (visibleCount === 0 && items.length > 0) {
            if (!emptyAlert) {
                emptyAlert = document.createElement('div');
                emptyAlert.className = 'ws-filter-empty-alert wsp-empty-state mt-2';
                emptyAlert.innerHTML = '<div class="mb-2" style="font-size: 40px; color: #64748b;"><iconify-icon icon="solar:magnifer-zoom-out-bold-duotone"></iconify-icon></div><h3 class="h6 fw-bold mb-1" style="color: #082f5c;">Tidak Ada Kelas yang Cocok</h3><p class="text-muted small mb-0">Silakan ubah kata kunci pencarian atau filter metode kelas.</p>';
                activePane.appendChild(emptyAlert);
            }
        } else if (emptyAlert) {
            emptyAlert.remove();
        }
    }

    function sortVisibleCards() {
        const activePane = tabContent ? tabContent.querySelector('.tab-pane.active') : document;
        if (!activePane) return;

        const items = Array.from(activePane.querySelectorAll('.ws-class-card-item'));
        if (items.length < 2) return;

        const container = items[0].parentElement;
        if (!container) return;

        items.sort((a, b) => {
            if (currentSort === 'latest-desc') {
                const diffTs = parseInt(b.getAttribute('data-latest') || '0', 10) - parseInt(a.getAttribute('data-latest') || '0', 10);
                if (diffTs !== 0) return diffTs;
                return parseInt(b.getAttribute('data-class-id') || '0', 10) - parseInt(a.getAttribute('data-class-id') || '0', 10);
            }
            if (currentSort === 'progress-desc') {
                return parseFloat(b.getAttribute('data-progress') || '0') - parseFloat(a.getAttribute('data-progress') || '0');
            }
            if (currentSort === 'progress-asc') {
                return parseFloat(a.getAttribute('data-progress') || '0') - parseFloat(b.getAttribute('data-progress') || '0');
            }
            const nameA = (a.getAttribute('data-name') || '').toLowerCase();
            const nameB = (b.getAttribute('data-name') || '').toLowerCase();
            return nameA.localeCompare(nameB);
        });

        items.forEach(item => container.appendChild(item));
        container.dispatchEvent(new CustomEvent('ws:refresh-order'));
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            currentSearch = (this.value || '').trim().toLowerCase();
            filterCards();
        });
    }

    if (methodSelect) {
        methodSelect.addEventListener('change', function () {
            currentMethod = this.value || 'all';
            filterCards();
        });
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            currentSort = this.value;
            sortVisibleCards();
            filterCards();
        });
    }

    document.querySelectorAll('#kelasTab button[data-bs-toggle="tab"]').forEach(tabEl => {
        tabEl.addEventListener('shown.bs.tab', function () {
            sortVisibleCards();
            filterCards();
        });
    });
});
</script>
<?= $this->endSection() ?>
