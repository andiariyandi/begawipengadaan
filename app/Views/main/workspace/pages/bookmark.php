<?= $this->extend('main/workspace/layouts/workspace') ?>

<?= $this->section('content') ?>
<?php
$grouped      = $grouped ?? [];
$allGrouped   = $allGrouped ?? $grouped;
$activeFilter = $activeFilter ?? 'all';

$categoryMap = [
    'learning'      => ['program', 'course', 'learning_class'],
    'knowledge'     => ['knowledge_article', 'knowledge_faq', 'knowledge_case', 'knowledge_template', 'knowledge_media'],
    'regulations'   => ['regulation'],
    'communication' => ['news', 'event'],
];

$totalBookmarks = 0;
foreach ($allGrouped as $g) {
    $totalBookmarks += count($g['items'] ?? []);
}

$tabCounts = ['all' => $totalBookmarks];
foreach ($categoryMap as $catKey => $typesList) {
    $sum = 0;
    foreach ($typesList as $tp) {
        $sum += count($allGrouped[$tp]['items'] ?? []);
    }
    $tabCounts[$catKey] = $sum;
}

$flatItems = [];
foreach ($grouped as $type => $group) {
    $groupLabel = (string) ($group['label'] ?? ucfirst((string) $type));
    foreach ($group['items'] ?? [] as $item) {
        $flatItems[] = [
            'type'        => (string) $type,
            'group_label' => $groupLabel,
            'resource_id' => (int) ($item['resource_id'] ?? 0),
            'title'       => (string) ($item['title'] ?? '-'),
            'created_at'  => (string) ($item['created_at'] ?? ''),
            'ts'          => ! empty($item['created_at']) ? (int) strtotime((string) $item['created_at']) : 0,
            'href'        => \App\Models\Knowledge\BookmarkModel::routeFor((string) $type, (int) ($item['resource_id'] ?? 0), true),
        ];
    }
}

usort($flatItems, static fn(array $a, array $b): int => $b['ts'] <=> $a['ts']);

$tabs = [
    'all'           => ['label' => 'Semua Konten',   'route' => route_to('workspace.bookmarks.index'),         'icon' => 'solar:widget-2-bold-duotone'],
    'learning'      => ['label' => 'Arena Belajar',  'route' => route_to('workspace.bookmarks.learning'),      'icon' => 'solar:square-academic-cap-bold-duotone'],
    'knowledge'     => ['label' => 'Bunga Rampai',   'route' => route_to('workspace.bookmarks.knowledge'),     'icon' => 'solar:book-2-bold-duotone'],
    'regulations'   => ['label' => 'Regulasi PBJ',   'route' => route_to('workspace.bookmarks.regulations'),   'icon' => 'solar:scale-bold-duotone'],
    'communication' => ['label' => 'Berita & Event', 'route' => route_to('workspace.bookmarks.communication'), 'icon' => 'solar:calendar-mark-bold-duotone'],
];
?>

<div class="wsp-shell">
    <!-- 1. Compact Hero -->
    <section class="wsp-hero">
        <div class="wsp-hero__inner">
            <div class="wsp-hero__main">
                <h1 class="wsp-hero__title">Bookmark Saya</h1>
                <p class="wsp-hero__desc">
                    Koleksi konten tersimpan dari Arena Belajar, Bunga Rampai, Regulasi PBJ, Berita, dan Event.
                </p>
                <div class="wsp-hero__metrics">
                    <span class="wsp-hero__metric">Total Tersimpan <strong><?= $totalBookmarks ?></strong></span>
                    <span class="wsp-hero__metric">Ditampilkan <strong><?= count($flatItems) ?></strong></span>
                </div>
            </div>
            <div class="wsp-hero__aside">
                <a href="<?= route_to('workspace.participant.classes') ?>" class="wsp-hero__btn wsp-hero__btn--accent">
                    <iconify-icon icon="solar:book-bookmark-bold-duotone"></iconify-icon>
                    <span>Kelas Saya</span>
                </a>
                <a href="<?= route_to('workspace.regulations') ?>" class="wsp-hero__btn">
                    <iconify-icon icon="solar:scale-bold-duotone"></iconify-icon>
                    <span>Regulasi PBJ</span>
                </a>
            </div>
        </div>
    </section>

    <!-- 2. Unified Toolbar -->
    <div class="wsp-unified-bar">
        <ul class="nav wsp-tabs" role="tablist">
            <?php foreach ($tabs as $key => $tab): ?>
                <?php $isActive = ($activeFilter === $key); ?>
                <li class="nav-item">
                    <a href="<?= esc($tab['route']) ?>" class="nav-link <?= $isActive ? 'active' : '' ?>">
                        <iconify-icon icon="<?= esc($tab['icon']) ?>"></iconify-icon>
                        <span><?= esc($tab['label']) ?></span>
                        <span class="wsp-tab-count"><?= (int) ($tabCounts[$key] ?? 0) ?></span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="wsp-unified-bar__filters">
            <div class="wsp-search-wrap">
                <iconify-icon icon="solar:magnifer-linear"></iconify-icon>
                <input type="text" id="wsBookmarkSearchInput" class="form-control" placeholder="Cari judul atau kategori bookmark...">
            </div>
            <select id="wsBookmarkSortSelect" class="form-select wsp-sort-select" aria-label="Urutkan bookmark">
                <option value="latest-desc" selected>Terbaru Disimpan</option>
                <option value="name-asc">Judul (A-Z)</option>
                <option value="oldest-asc">Terlama Disimpan</option>
            </select>
        </div>
    </div>

    <!-- 3. Bookmark Grid (4x3 Compact Cards) -->
    <?php if ($flatItems === []): ?>
        <div class="wsp-empty-state">
            <div class="mb-2" style="font-size: 44px; color: #0c5aa6;">
                <iconify-icon icon="solar:bookmark-circle-bold-duotone"></iconify-icon>
            </div>
            <h2 class="h5 fw-bold mb-1" style="color: #082f5c;">Belum Ada Bookmark pada Kategori Ini</h2>
            <p class="text-muted small mx-auto mb-0" style="max-width: 460px;">
                Buka halaman artikel, regulasi, berita, event, atau kelas lalu klik tombol <strong>Simpan</strong> untuk menambahkannya di sini.
            </p>
        </div>
    <?php else: ?>
        <div id="wsBookmarkGrid" class="wsp-task-grid ws-paginated-container" data-page-size="12" data-always-paginate="true">
            <?php foreach ($flatItems as $bm): ?>
                <?php
                $cardMod = match (true) {
                    in_array($bm['type'], ['learning_class', 'course', 'program'], true) => 'wsp-task-card',
                    $bm['type'] === 'regulation'                                         => 'wsp-task-card wsp-task-card--warn',
                    in_array($bm['type'], ['news', 'event'], true)                       => 'wsp-task-card wsp-task-card--info',
                    default                                                              => 'wsp-task-card wsp-task-card--done',
                };
                $searchBlob = strtolower(trim($bm['title'] . ' ' . $bm['group_label'] . ' #' . $bm['resource_id']));
                ?>
                <article class="<?= $cardMod ?> ws-paginated-item ws-bm-card-item"
                         data-search="<?= esc($searchBlob) ?>"
                         data-ts="<?= $bm['ts'] ?>"
                         data-name="<?= esc($bm['title']) ?>">
                    <div class="min-w-0">
                        <div class="wsp-task-card__head mb-2">
                            <span class="wsp-task-card__badge bg-primary-subtle text-primary-emphasis">
                                <?= esc($bm['group_label']) ?>
                            </span>
                            <span class="text-muted" style="font-size: 10.5px;">#<?= $bm['resource_id'] ?></span>
                        </div>

                        <h2 class="wsp-task-card__title">
                            <?php if ($bm['href'] !== null): ?>
                                <a href="<?= esc($bm['href']) ?>" class="text-decoration-none text-reset"><?= esc($bm['title']) ?></a>
                            <?php else: ?>
                                <?= esc($bm['title']) ?>
                            <?php endif; ?>
                        </h2>
                    </div>

                    <div class="wsp-task-card__foot">
                        <div class="wsp-task-card__meta">
                            <span><i class="far fa-clock me-1"></i> Disimpan</span>
                            <strong class="text-dark"><?= ! empty($bm['created_at']) ? esc(date('d M Y', strtotime($bm['created_at']))) : '-' ?></strong>
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <?php if ($bm['href'] !== null): ?>
                                <?php if (($bm['type'] ?? '') === 'regulation'): ?>
                                    <a href="<?= esc($bm['href']) . '?mode=interaktif' ?>" class="btn btn-outline-primary btn-sm px-3" title="Buka Mode Buku Interaktif">
                                        <i class="fas fa-book-reader"></i>
                                    </a>
                                <?php endif; ?>
                                <a href="<?= esc($bm['href']) ?>" class="btn btn-primary btn-sm flex-grow-1">
                                    <i class="fas fa-external-link-alt me-1"></i> Buka
                                </a>
                            <?php else: ?>
                                <span class="btn btn-outline-secondary btn-sm flex-grow-1 disabled">Tersimpan</span>
                            <?php endif; ?>

                            <form method="post" action="<?= route_to('workspace.bookmarks.remove') ?>" class="m-0">
                                <?= csrf_field() ?>
                                <input type="hidden" name="type" value="<?= esc($bm['type']) ?>">
                                <input type="hidden" name="id" value="<?= $bm['resource_id'] ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm px-3" title="Hapus bookmark"
                                        data-confirm="Apakah Anda yakin ingin menghapus item ini dari daftar bookmark tersimpan?"
                                        data-title="Hapus Bookmark"
                                        data-type="danger"
                                        data-btn-text="Ya, Hapus">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </form>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchInput = document.getElementById('wsBookmarkSearchInput');
    var sortSelect = document.getElementById('wsBookmarkSortSelect');
    var grid = document.getElementById('wsBookmarkGrid');
    if (!grid) return;

    var currentSearch = '';
    var currentSort = 'latest-desc';

    function applyBmFilter() {
        var items = grid.querySelectorAll('.ws-bm-card-item');
        var ctrl = grid.querySelector('.ws-pagination-controls') || (grid.nextElementSibling && grid.nextElementSibling.classList.contains('ws-pagination-controls') ? grid.nextElementSibling : null);
        if (!items.length) return;

        if (currentSearch === '' && ctrl) {
            ctrl.style.display = '';
            var activeBtn = ctrl.querySelector('.ws-page-btn.active') || ctrl.querySelector('.ws-page-nav span .ws-page-btn');
            if (activeBtn) {
                items.forEach(function (el) { el.classList.remove('d-none'); });
                activeBtn.click();
            }
            var oldEmpty = grid.parentElement.querySelector('.ws-filter-empty-alert');
            if (oldEmpty) oldEmpty.remove();
            return;
        }

        if (currentSearch !== '' && ctrl) ctrl.style.display = 'none';

        var visible = 0;
        items.forEach(function (el) {
            var hay = (el.getAttribute('data-search') || '').toLowerCase();
            if (currentSearch === '' || hay.indexOf(currentSearch) !== -1) {
                el.classList.remove('d-none');
                el.style.display = '';
                visible++;
            } else {
                el.classList.add('d-none');
                el.style.display = 'none';
            }
        });

        var emptyAlert = grid.parentElement.querySelector('.ws-filter-empty-alert');
        if (visible === 0) {
            if (!emptyAlert) {
                emptyAlert = document.createElement('div');
                emptyAlert.className = 'ws-filter-empty-alert wsp-empty-state mt-2';
                emptyAlert.innerHTML = '<h3 class="h6 fw-bold mb-1" style="color:#082f5c;">Tidak Ada Bookmark yang Cocok</h3><p class="text-muted small mb-0">Ubah kata kunci pencarian Anda.</p>';
                grid.parentElement.appendChild(emptyAlert);
            }
        } else if (emptyAlert) {
            emptyAlert.remove();
        }
    }

    function sortBm() {
        var items = Array.prototype.slice.call(grid.querySelectorAll('.ws-bm-card-item'));
        if (items.length < 2) return;
        items.sort(function (a, b) {
            if (currentSort === 'oldest-asc') {
                return parseInt(a.getAttribute('data-ts') || '0', 10) - parseInt(b.getAttribute('data-ts') || '0', 10);
            }
            if (currentSort === 'name-asc') {
                return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
            }
            return parseInt(b.getAttribute('data-ts') || '0', 10) - parseInt(a.getAttribute('data-ts') || '0', 10);
        });
        items.forEach(function (el) { grid.appendChild(el); });
        grid.dispatchEvent(new CustomEvent('ws:refresh-order'));
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            currentSearch = (this.value || '').trim().toLowerCase();
            applyBmFilter();
        });
    }
    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            currentSort = this.value || 'latest-desc';
            sortBm();
            applyBmFilter();
        });
    }
});
</script>
<?= $this->endSection() ?>
