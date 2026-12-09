<?php
$activeKnwTab = $activeKnwTab ?? 'all';
$knwTabs = [
    ['key' => 'all',        'label' => 'Semua Konten',   'url' => route_to('workspace.admin.knowledge'),                             'icon' => 'fas fa-th-large'],
    ['key' => 'article',    'label' => 'Artikel PBJ',    'url' => route_to('workspace.admin.knowledge') . '?tab=article',             'icon' => 'fas fa-newspaper'],
    ['key' => 'case_study', 'label' => 'Studi Kasus',    'url' => route_to('workspace.admin.knowledge') . '?tab=case_study',          'icon' => 'fas fa-briefcase'],
    ['key' => 'faq',        'label' => 'FAQ',            'url' => route_to('workspace.admin.knowledge') . '?tab=faq',                 'icon' => 'fas fa-question-circle'],
    ['key' => 'template',   'label' => 'Template Dokumen','url'=> route_to('workspace.admin.knowledge') . '?tab=template',            'icon' => 'fas fa-file-download'],
    ['key' => 'media',      'label' => 'Media & Galeri', 'url' => route_to('workspace.admin.knowledge.media'),                       'icon' => 'fas fa-photo-video'],
    ['key' => 'categories', 'label' => 'Kategori',       'url' => route_to('workspace.admin.knowledge.categories'),                  'icon' => 'fas fa-folder-open'],
    ['key' => 'tags',       'label' => 'Tagar & Topik',  'url' => route_to('workspace.admin.knowledge.tags'),                        'icon' => 'fas fa-tags'],
];
?>
<style>
.ws-cms-tabbar {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    flex-wrap: nowrap;
}
.ws-cms-tabbar__scroll {
    display: flex;
    align-items: center;
    gap: 0.28rem;
    flex-wrap: nowrap;
    flex: 1 1 auto;
    min-width: 0;
    overflow-x: auto;
    overflow-y: hidden;
    scrollbar-width: none;
    -ms-overflow-style: none;
    -webkit-overflow-scrolling: touch;
}
.ws-cms-tabbar__scroll::-webkit-scrollbar {
    display: none;
}
.ws-cms-tabbar__item {
    white-space: nowrap;
    flex-shrink: 0;
    font-size: 0.76rem;
    padding: 0.38rem 0.72rem;
    line-height: 1.25;
}
@media (max-width: 767.98px) {
    .ws-cms-tabbar__item {
        min-height: 44px;
        display: inline-flex;
        align-items: center;
        padding: 0.45rem 0.85rem;
        font-size: 0.8rem;
    }
}
</style>
<div class="wsh-panel p-2 mb-3">
    <div class="ws-cms-tabbar">
        <nav class="ws-cms-tabbar__scroll" aria-label="Navigasi Kelola Bunga Rampai" id="wsKnwTabScroll">
            <?php foreach ($knwTabs as $t): ?>
                <a href="<?= esc($t['url'], 'attr') ?>"
                   class="btn btn-sm ws-cms-tabbar__item <?= $activeKnwTab === $t['key'] ? 'btn-primary fw-semibold' : 'btn-light text-dark' ?> rounded-3">
                    <i class="<?= esc($t['icon'], 'attr') ?> me-1"></i><?= esc($t['label']) ?>
                </a>
            <?php endforeach; ?>
            <?php if ($activeKnwTab === 'create'): ?>
                <span class="btn btn-sm ws-cms-tabbar__item btn-primary fw-semibold rounded-3">
                    <i class="fas fa-plus-circle me-1"></i>Tambah Konten
                </span>
            <?php elseif ($activeKnwTab === 'edit' && ! empty($item['id'])): ?>
                <span class="btn btn-sm ws-cms-tabbar__item btn-primary fw-semibold rounded-3">
                    <i class="fas fa-edit me-1"></i>Ubah Konten #<?= (int) $item['id'] ?>
                </span>
            <?php endif; ?>
        </nav>
        <a href="<?= site_url('bunga-rampai') ?>" target="_blank" rel="noopener noreferrer"
           class="btn btn-sm btn-outline-primary rounded-3 px-2.5 fw-semibold flex-shrink-0 text-nowrap"
           style="font-size: 0.74rem; white-space: nowrap; min-height: 36px; display: inline-flex; align-items: center;">
            <i class="fas fa-external-link-alt me-1"></i><span class="d-none d-sm-inline">Pratinjau Bunga Rampai</span><span class="d-sm-none">Portal</span>
        </a>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var nav = document.getElementById('wsKnwTabScroll');
    if (!nav) return;
    var active = nav.querySelector('.btn-primary');
    if (active && typeof active.scrollIntoView === 'function') {
        active.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'center' });
    }
});
</script>
