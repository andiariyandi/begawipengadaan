<?php
$activeLearningTab = $activeLearningTab ?? 'index';
$learningTabs = [
    ['key' => 'index',    'label' => 'Ringkasan',     'url' => route_to('workspace.admin.learning'),          'icon' => 'fas fa-graduation-cap'],
    ['key' => 'programs', 'label' => 'Program',       'url' => route_to('workspace.admin.learning.programs'), 'icon' => 'fas fa-sitemap'],
    ['key' => 'courses',  'label' => 'Course / Diklat', 'url' => route_to('workspace.admin.learning.courses'), 'icon' => 'fas fa-book-open'],
    ['key' => 'classes',  'label' => 'Kelas & Batch', 'url' => route_to('workspace.admin.learning.classes'),  'icon' => 'fas fa-chalkboard-teacher'],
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
        <nav class="ws-cms-tabbar__scroll" aria-label="Navigasi Kelola Arena Belajar" id="wsLearningTabScroll">
            <?php foreach ($learningTabs as $t): ?>
                <a href="<?= esc($t['url'], 'attr') ?>"
                   class="btn btn-sm ws-cms-tabbar__item <?= $activeLearningTab === $t['key'] ? 'btn-primary fw-semibold' : 'btn-light text-dark' ?> rounded-3">
                    <i class="<?= esc($t['icon'], 'attr') ?> me-1"></i><?= esc($t['label']) ?>
                </a>
            <?php endforeach; ?>
            <?php if ($activeLearningTab === 'class_detail' && ! empty($class['id'])): ?>
                <span class="btn btn-sm ws-cms-tabbar__item btn-primary fw-semibold rounded-3">
                    <i class="fas fa-sliders-h me-1"></i>Studio Kelas: <?= esc($class['code'] ?? '#' . $class['id']) ?>
                </span>
            <?php elseif ($activeLearningTab === 'quiz_detail' && ! empty($quiz['title'])): ?>
                <span class="btn btn-sm ws-cms-tabbar__item btn-primary fw-semibold rounded-3">
                    <i class="fas fa-tasks me-1"></i>Bank Soal: <?= esc(mb_strimwidth((string) $quiz['title'], 0, 28, '...')) ?>
                </span>
            <?php endif; ?>
        </nav>
        <a href="<?= site_url('arena-belajar') ?>" target="_blank" rel="noopener noreferrer"
           class="btn btn-sm btn-outline-primary rounded-3 px-2.5 fw-semibold flex-shrink-0 text-nowrap"
           style="font-size: 0.74rem; white-space: nowrap;">
            <i class="fas fa-external-link-alt me-1"></i>Pratinjau Arena Belajar
        </a>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', function () {
    var nav = document.getElementById('wsLearningTabScroll');
    if (!nav) return;
    var active = nav.querySelector('.btn-primary');
    if (active && typeof active.scrollIntoView === 'function') {
        active.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'center' });
    }
});
</script>
