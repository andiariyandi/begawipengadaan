<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$assessmentsList = $assessmentsList ?? [];
$sectionContent  = $sectionContent ?? [];
$summary         = $summary ?? [];

$pendingList   = [];
$completedList = [];
$lockedList    = [];

foreach ($assessmentsList as $qzItem) {
    $isUnlocked  = ! isset($qzItem['is_unlocked']) || (bool) $qzItem['is_unlocked'];
    $isCompleted = ! empty($qzItem['is_completed']) || ($qzItem['score'] !== null);

    if ($isCompleted) {
        $completedList[] = $qzItem;
    } elseif (! $isUnlocked) {
        $lockedList[] = $qzItem;
    } else {
        $pendingList[] = $qzItem;
    }
}

$renderAssessmentCard = static function (array $qz, int $index): string {
    $type        = (string) ($qz['type'] ?? 'lesson_quiz');
    $isUnlocked  = ! isset($qz['is_unlocked']) || (bool) $qz['is_unlocked'];
    $isCompleted = ! empty($qz['is_completed']) || ($qz['score'] !== null);

    $typeLabel = match ($type) {
        'pre_test'  => 'Pre-Test',
        'post_test' => 'Post-Test',
        default     => 'Quiz',
    };

    $typeBadge = match ($type) {
        'pre_test'  => 'bg-info-subtle text-info-emphasis',
        'post_test' => 'bg-danger-subtle text-danger',
        default     => 'bg-primary-subtle text-primary-emphasis',
    };

    $cardMod = 'wsp-task-card';
    if ($isCompleted) {
        $cardMod .= ' wsp-task-card--done';
    } elseif (! $isUnlocked) {
        $cardMod .= ' wsp-task-card--locked';
    } elseif ($type === 'post_test') {
        $cardMod .= ' wsp-task-card--danger';
    } elseif ($type === 'pre_test') {
        $cardMod .= ' wsp-task-card--info';
    }

    $searchBlob = strtolower(trim(($qz['title'] ?? '') . ' ' . ($qz['class_name'] ?? '') . ' ' . $typeLabel));
    $scoreVal   = $qz['score'] !== null ? (float) $qz['score'] : -1;

    ob_start();
    ?>
    <article class="<?= $cardMod ?> ws-paginated-item ws-assess-card-item"
             data-search="<?= esc($searchBlob) ?>"
             data-type="<?= esc($type) ?>"
             data-order="<?= $index ?>"
             data-id="<?= (int) ($qz['id'] ?? 0) ?>"
             data-score="<?= $scoreVal ?>"
             data-name="<?= esc($qz['title'] ?? '') ?>">
        <div class="min-w-0">
            <div class="wsp-task-card__head mb-2">
                <div class="d-flex align-items-center gap-1 flex-wrap min-w-0">
                    <span class="wsp-task-card__badge <?= $typeBadge ?>">
                        <?= esc($typeLabel) ?>
                    </span>
                    <?php if (! $isUnlocked): ?>
                        <span class="wsp-task-card__badge bg-secondary-subtle text-secondary-emphasis">
                            <i class="fas fa-lock"></i> Terkunci
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($qz['score'] !== null): ?>
                    <span class="wsp-task-card__score">
                        <i class="bi bi-check-circle-fill"></i> <?= esc($qz['score']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if (! empty($qz['class_name'])): ?>
                <div class="wsp-task-card__class" title="<?= esc($qz['class_name']) ?>">
                    <?= esc($qz['class_name']) ?>
                </div>
            <?php endif; ?>

            <h2 class="wsp-task-card__title"><?= esc($qz['title']) ?></h2>

            <?php if (! $isUnlocked): ?>
                <div class="wsp-task-card__lock mt-2">
                    <i class="fas fa-lock mt-1 flex-shrink-0"></i>
                    <span><?= esc($qz['lock_reason'] ?: 'Selesaikan materi prasyarat terlebih dahulu.') ?></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="wsp-task-card__foot">
            <div class="wsp-task-card__meta">
                <span><i class="fas fa-redo me-1"></i> Maks <?= (int) ($qz['attempt_limit'] ?? 1) ?>x</span>
                <span><strong class="<?= ! empty($qz['is_required']) ? 'text-danger' : 'text-secondary' ?>"><?= ! empty($qz['is_required']) ? 'Wajib' : 'Opsional' ?></strong></span>
            </div>

            <?php if (! $isUnlocked): ?>
                <a href="<?= esc($qz['study_url'] ?? route_to('workspace.participant.study', (string) $qz['class_id'])) ?>" class="btn btn-outline-secondary btn-sm w-100">
                    <i class="fas fa-arrow-right me-1"></i> Ruang Belajar
                </a>
            <?php elseif ($isCompleted): ?>
                <a href="<?= esc($qz['take_url'] ?? route_to('workspace.participant.quiz.take', (string) $qz['id'])) ?>" class="btn btn-outline-success btn-sm w-100">
                    <i class="fas fa-check-circle me-1"></i> Lihat Hasil <?= $qz['score'] !== null ? '(' . esc($qz['score']) . ')' : '' ?>
                </a>
            <?php else: ?>
                <a href="<?= esc($qz['take_url'] ?? route_to('workspace.participant.quiz.take', (string) $qz['id'])) ?>" class="btn btn-primary btn-sm w-100">
                    <i class="fas fa-play me-1"></i> Mulai Kerjakan
                </a>
            <?php endif; ?>
        </div>
    </article>
    <?php
    return (string) ob_get_clean();
};
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title"><?= esc($pageTitle ?? 'Assessment Saya') ?></h1>
                <p class="wsp-hero__desc">
                    <?= esc($sectionContent['description'] ?? 'Pre-test, Quiz modul, dan Post-test yang terbuka bertahap mengikuti kemajuan belajar Anda.') ?>
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Siap Dikerjakan <strong><?= (int) ($summary['pending'] ?? count($pendingList)) ?></strong></span>
                    <span class="wsp-hero__metric">Selesai <strong><?= (int) ($summary['completed'] ?? count($completedList)) ?></strong></span>
                    <span class="wsp-hero__metric">Terkunci <strong><?= (int) ($summary['locked'] ?? count($lockedList)) ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.participant.classes') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                    <span>Kelas Saya</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Unified Single Toolbar -->
    <div class="wsp-unified-bar">
        <ul class="nav wsp-tabs" id="assessmentTab" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active" id="tab-semua-as-btn" data-bs-toggle="tab" data-bs-target="#tab-semua-as" type="button" role="tab">
                    <iconify-icon icon="solar:widget-2-bold-duotone"></iconify-icon>
                    <span>Semua</span>
                    <span class="wsp-tab-count"><?= count($assessmentsList) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-aktif-as-btn" data-bs-toggle="tab" data-bs-target="#tab-aktif-as" type="button" role="tab">
                    <iconify-icon icon="solar:play-circle-bold-duotone"></iconify-icon>
                    <span>Siap Dikerjakan</span>
                    <span class="wsp-tab-count"><?= count($pendingList) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-selesai-as-btn" data-bs-toggle="tab" data-bs-target="#tab-selesai-as" type="button" role="tab">
                    <iconify-icon icon="solar:check-circle-bold-duotone"></iconify-icon>
                    <span>Selesai</span>
                    <span class="wsp-tab-count"><?= count($completedList) ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link" id="tab-kunci-as-btn" data-bs-toggle="tab" data-bs-target="#tab-kunci-as" type="button" role="tab">
                    <iconify-icon icon="solar:lock-keyhole-bold-duotone"></iconify-icon>
                    <span>Terkunci</span>
                    <span class="wsp-tab-count"><?= count($lockedList) ?></span>
                </button>
            </li>
        </ul>

        <div class="wsp-unified-bar__filters">
            <div class="wsp-search-wrap">
                <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                <input type="text" id="wsAssessSearchInput" class="form-control" placeholder="Cari kuis atau nama kelas...">
            </div>
            <select id="wsAssessTypeSelect" class="form-select wsp-sort-select" aria-label="Filter jenis assessment">
                <option value="all" selected>Semua Jenis</option>
                <option value="pre_test">Pre-Test</option>
                <option value="lesson_quiz">Quiz</option>
                <option value="post_test">Post-Test</option>
            </select>
            <select id="wsAssessSortSelect" class="form-select wsp-sort-select" aria-label="Urutkan assessment">
                <option value="order-asc" selected>Urutan Kurikulum</option>
                <option value="latest-desc">Terbaru</option>
                <option value="score-desc">Nilai Tertinggi</option>
                <option value="name-asc">Judul (A-Z)</option>
            </select>
        </div>
    </div>

    <!-- 3. Tab Panes -->
    <div class="tab-content" id="assessmentTabContent">
        <div class="tab-pane fade show active" id="tab-semua-as" role="tabpanel">
            <?php if ($assessmentsList === []): ?>
                <div class="wsp-empty-state">
                    <div class="mb-2" style="font-size: 44px; color: #0c5aa6;">
                        <iconify-icon icon="solar:clipboard-list-bold-duotone"></iconify-icon>
                    </div>
                    <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Belum Ada Assessment</h2>
                    <p class="text-muted small mx-auto mb-3" style="max-width: 440px;">
                        Tidak ada Pre-Test, Quiz, atau Post-Test yang tersedia pada kelas aktif Anda.
                    </p>
                    <a href="<?= route_to('workspace.participant.classes') ?>" class="btn btn-primary rounded-pill px-4 fw-semibold">
                        Buka Kelas Saya
                    </a>
                </div>
            <?php else: ?>
                <div class="wsp-task-grid ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($assessmentsList as $idx => $qz): ?>
                        <?= $renderAssessmentCard($qz, $idx) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="tab-aktif-as" role="tabpanel">
            <?php if ($pendingList === []): ?>
                <div class="wsp-empty-state">
                    <h2 class="h6 fw-bold mb-1" style="color: #082f5c;">Tidak Ada Assessment Siap Dikerjakan</h2>
                    <p class="text-muted small mb-0">Assessment yang terbuka akan tampil di sini begitu prasyarat materi terpenuhi.</p>
                </div>
            <?php else: ?>
                <div class="wsp-task-grid ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($pendingList as $idx => $qz): ?>
                        <?= $renderAssessmentCard($qz, $idx) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="tab-selesai-as" role="tabpanel">
            <?php if ($completedList === []): ?>
                <div class="wsp-empty-state">
                    <h2 class="h6 fw-bold mb-1" style="color: #082f5c;">Belum Ada Assessment Selesai</h2>
                    <p class="text-muted small mb-0">Hasil dan skor dari assessment yang telah Anda kerjakan akan muncul di sini.</p>
                </div>
            <?php else: ?>
                <div class="wsp-task-grid ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($completedList as $idx => $qz): ?>
                        <?= $renderAssessmentCard($qz, $idx) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="tab-pane fade" id="tab-kunci-as" role="tabpanel">
            <?php if ($lockedList === []): ?>
                <div class="wsp-empty-state">
                    <h2 class="h6 fw-bold mb-1" style="color: #082f5c;">Tidak Ada Assessment Terkunci</h2>
                    <p class="text-muted small mb-0">Semua assessment kelas Anda sudah terbuka untuk dikerjakan.</p>
                </div>
            <?php else: ?>
                <div class="wsp-task-grid ws-paginated-container" data-page-size="12" data-always-paginate="true">
                    <?php foreach ($lockedList as $idx => $qz): ?>
                        <?= $renderAssessmentCard($qz, $idx) ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('wsAssessSearchInput');
    var typeSelect = document.getElementById('wsAssessTypeSelect');
    var sortSelect = document.getElementById('wsAssessSortSelect');
    var tabContent = document.getElementById('assessmentTabContent');

    var currentSearch = '';
    var currentType = 'all';
    var currentSort = 'order-asc';

    function applyAssessFilter() {
        var pane = tabContent ? tabContent.querySelector('.tab-pane.active') : document;
        if (!pane) return;
        var items = pane.querySelectorAll('.ws-assess-card-item');
        var ctrl = pane.querySelector('.ws-pagination-controls');
        if (!items.length) return;

        var isFiltering = (currentSearch !== '' || currentType !== 'all');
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
            var tp = (el.getAttribute('data-type') || 'lesson_quiz').toLowerCase();
            var okSearch = currentSearch === '' || hay.indexOf(currentSearch) !== -1;
            var okType = currentType === 'all' || tp === currentType;
            if (okSearch && okType) {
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
                emptyAlert.innerHTML = '<h3 class="h6 fw-bold mb-1" style="color:#082f5c;">Tidak Ada Assessment yang Cocok</h3><p class="text-muted small mb-0">Ubah kata kunci pencarian atau filter jenis.</p>';
                pane.appendChild(emptyAlert);
            }
        } else if (emptyAlert) {
            emptyAlert.remove();
        }
    }

    function sortAssess() {
        var pane = tabContent ? tabContent.querySelector('.tab-pane.active') : document;
        if (!pane) return;
        var items = Array.prototype.slice.call(pane.querySelectorAll('.ws-assess-card-item'));
        if (items.length < 2) return;
        var grid = items[0].parentElement;
        if (!grid) return;

        items.sort(function (a, b) {
            if (currentSort === 'latest-desc') {
                return parseInt(b.getAttribute('data-id') || '0', 10) - parseInt(a.getAttribute('data-id') || '0', 10);
            }
            if (currentSort === 'score-desc') {
                return parseFloat(b.getAttribute('data-score') || '-1') - parseFloat(a.getAttribute('data-score') || '-1');
            }
            if (currentSort === 'name-asc') {
                return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
            }
            return parseInt(a.getAttribute('data-order') || '0', 10) - parseInt(b.getAttribute('data-order') || '0', 10);
        });

        items.forEach(function (el) { grid.appendChild(el); });
        grid.dispatchEvent(new CustomEvent('ws:refresh-order'));
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            currentSearch = (this.value || '').trim().toLowerCase();
            applyAssessFilter();
        });
    }
    if (typeSelect) {
        typeSelect.addEventListener('change', function () {
            currentType = this.value || 'all';
            applyAssessFilter();
        });
    }
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            currentSort = this.value || 'order-asc';
            sortAssess();
            applyAssessFilter();
        });
    }
    document.querySelectorAll('#assessmentTab button[data-bs-toggle="tab"]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function () {
            sortAssess();
            applyAssessFilter();
        });
    });
});
</script>
<?= $this->endSection() ?>
