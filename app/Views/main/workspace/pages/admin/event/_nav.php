<?php
$activeEventTab = $activeEventTab ?? 'index';
$eventTabs = [
    ['key' => 'index',  'label' => 'Daftar Event',    'url' => route_to('workspace.admin.events'),        'icon' => 'fas fa-calendar-alt'],
    ['key' => 'create', 'label' => 'Buat Event Baru', 'url' => route_to('workspace.admin.events.create'), 'icon' => 'fas fa-plus-circle'],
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
    -webkit-mask-image: linear-gradient(to right, #000 92%, transparent 100%);
    mask-image: linear-gradient(to right, #000 92%, transparent 100%);
}
.ws-cms-tabbar__scroll::-webkit-scrollbar {
    display: none;
}
.ws-cms-tabbar__item {
    white-space: nowrap;
    flex-shrink: 0;
    font-size: 0.78rem;
    padding: 0.4rem 0.72rem;
    line-height: 1.25;
}
@media (max-width: 767.98px) {
    .ws-cms-tabbar__item {
        min-height: 44px;
        display: inline-flex;
        align-items: center;
        scroll-snap-align: start;
    }
}
</style>
<div class="wsh-panel p-2 mb-3">
    <div class="ws-cms-tabbar">
        <nav class="ws-cms-tabbar__scroll" aria-label="Navigasi Kelola Event PBJ" id="wsEventTabScroll">
            <?php foreach ($eventTabs as $t): ?>
                <a href="<?= esc($t['url'], 'attr') ?>"
                   class="btn btn-sm ws-cms-tabbar__item <?= $activeEventTab === $t['key'] ? 'btn-primary fw-semibold' : 'btn-light text-dark' ?> rounded-3">
                    <i class="<?= esc($t['icon'], 'attr') ?> me-1"></i><?= esc($t['label']) ?>
                </a>
            <?php endforeach; ?>
            <?php if ($activeEventTab === 'detail' && ! empty($event['id'])): ?>
                <span class="btn btn-sm ws-cms-tabbar__item btn-primary fw-semibold rounded-3">
                    <i class="fas fa-sliders-h me-1"></i>Studio Event: <?= esc(mb_strimwidth((string) ($event['title'] ?? '#' . $event['id']), 0, 32, '...')) ?>
                </span>
            <?php elseif ($activeEventTab === 'edit' && ! empty($event['id'])): ?>
                <span class="btn btn-sm ws-cms-tabbar__item btn-primary fw-semibold rounded-3">
                    <i class="fas fa-edit me-1"></i>Ubah: <?= esc(mb_strimwidth((string) ($event['title'] ?? '#' . $event['id']), 0, 32, '...')) ?>
                </span>
            <?php endif; ?>
        </nav>
        <a href="<?= site_url('event') ?>" target="_blank" rel="noopener noreferrer"
           class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold flex-shrink-0 text-nowrap d-inline-flex align-items-center"
           style="font-size: 0.75rem; min-height: 38px; white-space: nowrap;">
            <i class="fas fa-external-link-alt me-1"></i><span class="d-none d-sm-inline">Pratinjau Portal Event</span><span class="d-sm-none">Portal</span>
        </a>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var nav = document.getElementById('wsEventTabScroll');
    if (!nav) return;
    var active = nav.querySelector('.btn-primary');
    if (active && typeof active.scrollIntoView === 'function') {
        active.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'center' });
    }
});
</script>
