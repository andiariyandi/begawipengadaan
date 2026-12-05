<?php
$activeCmsTab = $activeCmsTab ?? 'index';
$cmsTabs = [
    ['key' => 'index',         'label' => 'Ringkasan',        'url' => route_to('workspace.admin.landing'),               'icon' => 'fas fa-layer-group'],
    ['key' => 'sliders',       'label' => 'Slider Hero',      'url' => route_to('workspace.admin.landing.sliders'),       'icon' => 'fas fa-images'],
    ['key' => 'announcements', 'label' => 'Pengumuman',       'url' => route_to('workspace.admin.landing.announcements'), 'icon' => 'fas fa-bullhorn'],
    ['key' => 'profile',       'label' => 'Profil Lembaga',   'url' => route_to('workspace.admin.landing.profile'),       'icon' => 'fas fa-landmark'],
    ['key' => 'banners',       'label' => 'Banner Halaman',   'url' => route_to('workspace.admin.landing.banners'),       'icon' => 'fas fa-flag'],
    ['key' => 'highlights',    'label' => 'Pilar & Hierarki', 'url' => route_to('workspace.admin.landing.highlights'),    'icon' => 'fas fa-cubes'],
    ['key' => 'portals',       'label' => 'Portal Mitra',     'url' => route_to('workspace.admin.landing.portals'),       'icon' => 'fas fa-external-link-alt'],
    ['key' => 'testimonials',  'label' => 'Testimoni',        'url' => route_to('workspace.admin.landing.testimonials'),  'icon' => 'fas fa-comments'],
    ['key' => 'team',          'label' => 'Tim Inovator',     'url' => route_to('workspace.admin.landing.team'),          'icon' => 'fas fa-user-friends'],
    ['key' => 'helpdesk',      'label' => 'Helpdesk WA',      'url' => route_to('workspace.admin.landing.helpdesk'),      'icon' => 'fab fa-whatsapp'],
    ['key' => 'spotlight',     'label' => 'Item Unggulan',    'url' => route_to('workspace.admin.landing.spotlight'),     'icon' => 'fas fa-star'],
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
    gap: 0.25rem;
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
    font-size: 0.74rem;
    padding: 0.34rem 0.62rem;
    line-height: 1.25;
}
</style>
<div class="wsh-panel p-2 mb-3">
    <div class="ws-cms-tabbar">
        <nav class="ws-cms-tabbar__scroll" aria-label="Navigasi Kelola Landing Page" id="wsCmsTabScroll">
            <?php foreach ($cmsTabs as $t): ?>
                <a href="<?= esc($t['url'], 'attr') ?>"
                   class="btn btn-sm ws-cms-tabbar__item <?= $activeCmsTab === $t['key'] ? 'btn-primary fw-semibold' : 'btn-light text-dark' ?> rounded-3">
                    <i class="<?= esc($t['icon'], 'attr') ?> me-1"></i><?= esc($t['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>
        <a href="<?= site_url('/') ?>" target="_blank" rel="noopener noreferrer"
           class="btn btn-sm btn-outline-primary rounded-3 px-2.5 fw-semibold flex-shrink-0 text-nowrap"
           style="font-size: 0.74rem; white-space: nowrap;">
            <i class="fas fa-external-link-alt me-1"></i>Pratinjau Portal
        </a>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var nav = document.getElementById('wsCmsTabScroll');
    if (!nav) return;
    var active = nav.querySelector('.btn-primary');
    if (active && typeof active.scrollIntoView === 'function') {
        active.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'center' });
    }
});
</script>
