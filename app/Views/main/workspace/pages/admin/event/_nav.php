<?php
$activeEventTab = $activeEventTab ?? 'index';
$isNavMeeting   = ! empty($event) && ($event['event_category'] ?? 'event') === 'rapat';
$eventTabs = [
    ['key' => 'index',        'label' => 'Daftar Event & Rapat',  'url' => route_to('workspace.admin.events'),                          'icon' => 'fas fa-calendar-alt'],
    ['key' => 'create',       'label' => 'Buat Event Baru',       'url' => route_to('workspace.admin.events.create'),                 'icon' => 'fas fa-plus-circle'],
    ['key' => 'create_rapat', 'label' => 'Buat Rapat Kedinasan',  'url' => route_to('workspace.admin.events.create') . '?kategori=rapat', 'icon' => 'fas fa-handshake'],
];
?>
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
                    <i class="fas fa-sliders-h me-1"></i><?= $isNavMeeting ? 'Studio Rapat:' : 'Studio Event:' ?> <?= esc(mb_strimwidth((string) ($event['title'] ?? '#' . $event['id']), 0, 32, '...')) ?>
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
