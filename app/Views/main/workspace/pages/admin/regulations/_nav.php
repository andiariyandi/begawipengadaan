<?php
$activeRegTab = $activeRegTab ?? 'index';
$regTabs = [
    ['key' => 'index',        'label' => 'Daftar Regulasi',      'url' => route_to('workspace.admin.regulations'),              'icon' => 'fas fa-balance-scale'],
    ['key' => 'create',       'label' => 'Tambah Regulasi',      'url' => route_to('workspace.admin.regulations.create'),       'icon' => 'fas fa-plus-circle'],
    ['key' => 'categories',   'label' => 'Kategori & Cover',     'url' => route_to('workspace.admin.regulations.categories'),   'icon' => 'fas fa-folder-open'],
    ['key' => 'relations',    'label' => 'Relasi Silsilah',      'url' => route_to('workspace.admin.regulations.relations'),    'icon' => 'fas fa-project-diagram'],
    ['key' => 'stages',       'label' => 'Tahapan PBJ',          'url' => route_to('workspace.admin.regulations.stages'),       'icon' => 'fas fa-stream'],
    ['key' => 'competencies', 'label' => 'Kompetensi',           'url' => route_to('workspace.admin.regulations.competencies'), 'icon' => 'fas fa-medal'],
    ['key' => 'monitoring',   'label' => 'Pemantauan & Laporan', 'url' => route_to('workspace.admin.regulations.monitoring'),   'icon' => 'fas fa-clipboard-check'],
    ['key' => 'logs',         'label' => 'Log Unduhan',          'url' => route_to('workspace.admin.regulations.download-logs'),'icon' => 'fas fa-download'],
    ['key' => 'portal',       'label' => 'Portal Internal',      'url' => route_to('workspace.regulations'),                    'icon' => 'fas fa-book-open'],
];
?>
<div class="wsh-panel p-2 mb-3">
    <div class="ws-cms-tabbar">
        <button type="button" class="ws-cms-tabbar__navbtn d-none d-md-inline-flex" data-tab-scroll="-1" aria-label="Geser tab ke kiri">
            <i class="fas fa-chevron-left"></i>
        </button>
        <nav class="ws-cms-tabbar__scroll" aria-label="Navigasi Kelola Regulasi PBJ" id="wsRegTabScroll">
            <?php foreach ($regTabs as $t): ?>
                <a href="<?= esc($t['url'], 'attr') ?>"
                   class="btn btn-sm ws-cms-tabbar__item <?= $activeRegTab === $t['key'] ? 'btn-primary fw-semibold' : 'btn-light text-dark' ?> rounded-3">
                    <i class="<?= esc($t['icon'], 'attr') ?> me-1"></i><?= esc($t['label']) ?>
                </a>
            <?php endforeach; ?>
            <?php if ($activeRegTab === 'edit' && ! empty($item['id'])): ?>
                <span class="btn btn-sm ws-cms-tabbar__item btn-primary fw-semibold rounded-3">
                    <i class="fas fa-edit me-1"></i>Ubah Regulasi #<?= (int) $item['id'] ?>
                </span>
            <?php elseif ($activeRegTab === 'detail' && ! empty($item['id'])): ?>
                <span class="btn btn-sm ws-cms-tabbar__item btn-primary fw-semibold rounded-3">
                    <i class="fas fa-eye me-1"></i>Detail #<?= (int) $item['id'] ?>
                </span>
            <?php endif; ?>
        </nav>
        <button type="button" class="ws-cms-tabbar__navbtn d-none d-md-inline-flex" data-tab-scroll="1" aria-label="Geser tab ke kanan">
            <i class="fas fa-chevron-right"></i>
        </button>
        <a href="<?= site_url('regulasi') ?>" target="_blank" rel="noopener noreferrer"
           class="btn btn-sm btn-outline-primary rounded-3 px-2.5 fw-semibold flex-shrink-0 text-nowrap ws-cms-tabbar__portal">
            <i class="fas fa-external-link-alt me-1"></i><span class="d-none d-sm-inline">Portal Publik</span><span class="d-sm-none">Publik</span>
        </a>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var nav = document.getElementById('wsRegTabScroll');
    if (!nav) return;
    var active = nav.querySelector('.btn-primary');
    if (active && typeof active.scrollIntoView === 'function') {
        active.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'center' });
    }
    var wrap = nav.closest('.ws-cms-tabbar');
    if (wrap) {
        wrap.querySelectorAll('.ws-cms-tabbar__navbtn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var dir = parseInt(btn.getAttribute('data-tab-scroll') || '1', 10);
                nav.scrollBy({ left: dir * 220, behavior: 'smooth' });
            });
        });
    }
});
</script>
