<?php
$activeCertTab = $activeCertTab ?? 'index';
$certTabs = [
    ['key' => 'index',     'label' => 'Arsip & Verifikasi',         'url' => route_to('workspace.admin.certificates'),           'icon' => 'fas fa-award'],
    ['key' => 'batch',     'label' => 'Penerbitan Batch (Progress)', 'url' => route_to('workspace.admin.certificates.batch'),     'icon' => 'fas fa-bolt'],
    ['key' => 'templates', 'label' => 'Desain Template',            'url' => route_to('workspace.admin.certificates.templates'), 'icon' => 'fas fa-paint-brush'],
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
    padding: 0.36rem 0.68rem;
    line-height: 1.25;
}
</style>
<div class="wsh-panel p-2 mb-3">
    <div class="ws-cms-tabbar">
        <nav class="ws-cms-tabbar__scroll" aria-label="Navigasi Kelola Sertifikat" id="wsCertTabScroll">
            <?php foreach ($certTabs as $t): ?>
                <a href="<?= esc($t['url'], 'attr') ?>"
                   class="btn btn-sm ws-cms-tabbar__item <?= $activeCertTab === $t['key'] ? 'btn-primary fw-semibold' : 'btn-light text-dark' ?> rounded-3">
                    <i class="<?= esc($t['icon'], 'attr') ?> me-1"></i><?= esc($t['label']) ?>
                </a>
            <?php endforeach; ?>
            <?php if ($activeCertTab === 'detail' && ! empty($certificate['id'])): ?>
                <span class="btn btn-sm ws-cms-tabbar__item btn-primary fw-semibold rounded-3">
                    <i class="fas fa-certificate me-1"></i>Detail #<?= (int) $certificate['id'] ?>
                </span>
            <?php elseif ($activeCertTab === 'template_form'): ?>
                <span class="btn btn-sm ws-cms-tabbar__item btn-primary fw-semibold rounded-3">
                    <i class="fas fa-magic me-1"></i>Editor Template &amp; Placeholder
                </span>
            <?php endif; ?>
        </nav>
        <a href="<?= site_url('verifikasi-sertifikat') ?>" target="_blank" rel="noopener noreferrer"
           class="btn btn-sm btn-outline-primary rounded-3 px-2.5 fw-semibold flex-shrink-0 text-nowrap"
           style="font-size: 0.74rem; white-space: nowrap;">
            <i class="fas fa-external-link-alt me-1"></i>Verifikasi Publik
        </a>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var nav = document.getElementById('wsCertTabScroll');
    if (!nav) return;
    var active = nav.querySelector('.btn-primary');
    if (active && typeof active.scrollIntoView === 'function') {
        active.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'center' });
    }
});
</script>
