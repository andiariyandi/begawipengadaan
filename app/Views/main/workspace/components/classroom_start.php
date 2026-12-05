<?php
/**
 * Shared One-Screen Classroom Shell Start
 * Renders: Focus floating banner, compact classroom topbar + 5-milestone bar,
 * and collapsible left curriculum rail. Expects $state, $classroomActiveType, $classroomActiveId.
 */
$state               = $state ?? [];
$ctx                 = $state['class'] ?? ($classContext ?? []);
$trainers            = $state['trainers'] ?? [];
$modules             = $state['modules'] ?? [];
$stateCode           = $state['stateCode'] ?? 'in_learning';
$preTest             = $state['pre_test'] ?? [];
$postTest            = $state['post_test'] ?? [];
$pct                 = (float) ($state['overall_percent'] ?? 0);
$doneLessons         = (int) ($state['completed_lessons_count'] ?? 0);
$totalLessons        = (int) ($state['all_lessons_count'] ?? 0);
$classId             = (int) ($ctx['id'] ?? ($classroomClassId ?? 0));
$classroomActiveType = (string) ($classroomActiveType ?? ($activeType ?? 'lesson'));
$classroomActiveId   = (int) ($classroomActiveId ?? ($activeItem['id'] ?? 0));
$classroomCollapseRail = ! empty($classroomCollapseRail);

$learningStages = [];
if (! empty($preTest['exists']) && ! empty($preTest['quiz'])) {
    $learningStages[] = [
        'type'         => 'pre_test',
        'id'           => (int) $preTest['quiz']['id'],
        'title'        => $preTest['quiz']['title'] ?? 'Pre-Test',
        'short_title'  => 'Pre-Test',
        'url'          => route_to('workspace.participant.quiz.take', (string) $preTest['quiz']['id']),
        'is_unlocked'  => true,
        'is_completed' => (bool) ($preTest['completed'] ?? false),
    ];
}

$firstLessonUrl = null;
$activeModuleId = ! empty($activeItem['module_id']) ? (int) $activeItem['module_id'] : 0;
$nextEvalUrl    = null;
$evalCount      = 0;
$evalDoneCount  = 0;

foreach ($modules as $mIdx => $mod) {
    if (! empty($mod['lessons'])) {
        foreach ($mod['lessons'] as $les) {
            $lesUrl = route_to('workspace.participant.lesson.detail', (string) $les['id']);
            if ($firstLessonUrl === null && (! empty($les['is_unlocked']) || ! empty($les['is_completed']))) {
                $firstLessonUrl = $lesUrl;
            }
            if ($classroomActiveType === 'lesson' && $classroomActiveId === (int) $les['id']) {
                $activeModuleId = (int) $mod['id'];
            }
            $learningStages[] = [
                'type'         => 'lesson',
                'id'           => (int) $les['id'],
                'module_id'    => (int) $mod['id'],
                'module_title' => $mod['title'] ?? ('Modul ' . ($mIdx + 1)),
                'title'        => $les['title'],
                'short_title'  => $les['title'],
                'url'          => $lesUrl,
                'is_unlocked'  => (bool) ($les['is_unlocked'] ?? false),
                'is_completed' => (bool) ($les['is_completed'] ?? false),
            ];
        }
    }

    if (! empty($mod['quiz'])) {
        $qUrl = route_to('workspace.participant.quiz.take', (string) $mod['quiz']['id']);
        $evalCount++;
        if (! empty($mod['quiz']['is_completed'])) {
            $evalDoneCount++;
        } elseif ($nextEvalUrl === null && ! empty($mod['quiz']['is_unlocked'])) {
            $nextEvalUrl = $qUrl;
        }
        if ($classroomActiveType === 'quiz' && $classroomActiveId === (int) $mod['quiz']['id']) {
            $activeModuleId = (int) $mod['id'];
            $nextEvalUrl = $qUrl;
        }
        $learningStages[] = [
            'type'         => 'quiz',
            'id'           => (int) $mod['quiz']['id'],
            'module_id'    => (int) $mod['id'],
            'module_title' => $mod['title'] ?? ('Modul ' . ($mIdx + 1)),
            'title'        => 'Kuis: ' . ($mod['quiz']['title'] ?? ('Modul ' . ($mIdx + 1))),
            'short_title'  => 'Kuis Modul ' . ($mIdx + 1),
            'url'          => $qUrl,
            'is_unlocked'  => (bool) ($mod['quiz']['is_unlocked'] ?? false),
            'is_completed' => (bool) ($mod['quiz']['is_completed'] ?? false),
        ];
    }

    if (! empty($mod['assignment'])) {
        $aUrl = route_to('workspace.participant.assignment.submission', (string) $classId) . '?assignment_id=' . (int) $mod['assignment']['id'];
        $evalCount++;
        if (! empty($mod['assignment']['is_submitted'])) {
            $evalDoneCount++;
        } elseif ($nextEvalUrl === null && ! empty($mod['assignment']['is_unlocked'])) {
            $nextEvalUrl = $aUrl;
        }
        if ($classroomActiveType === 'assignment' && $classroomActiveId === (int) $mod['assignment']['id']) {
            $activeModuleId = (int) $mod['id'];
            $nextEvalUrl = $aUrl;
        }
        $learningStages[] = [
            'type'         => 'assignment',
            'id'           => (int) $mod['assignment']['id'],
            'module_id'    => (int) $mod['id'],
            'module_title' => $mod['title'] ?? ('Modul ' . ($mIdx + 1)),
            'title'        => 'Tugas: ' . ($mod['assignment']['title'] ?? ('Modul ' . ($mIdx + 1))),
            'short_title'  => 'Tugas Modul ' . ($mIdx + 1),
            'url'          => $aUrl,
            'is_unlocked'  => (bool) ($mod['assignment']['is_unlocked'] ?? false),
            'is_completed' => (bool) ($mod['assignment']['is_submitted'] ?? false),
        ];
    }
}

if (! empty($postTest['exists']) && ! empty($postTest['quiz'])) {
    $learningStages[] = [
        'type'         => 'post_test',
        'id'           => (int) $postTest['quiz']['id'],
        'title'        => $postTest['quiz']['title'] ?? 'Ujian Akhir (Post-Test)',
        'short_title'  => 'Post-Test Akhir',
        'url'          => route_to('workspace.participant.quiz.take', (string) $postTest['quiz']['id']),
        'is_unlocked'  => (bool) ($postTest['is_unlocked'] ?? false),
        'is_completed' => (bool) ($postTest['completed'] ?? false),
    ];
}

$overviewUrl = route_to('workspace.participant.study', (string) $classId) . '?overview=1';
$isGraduated = in_array($stateCode, ['certificate_issued', 'completed_passed'], true);
$learningStages[] = [
    'type'         => 'overview',
    'id'           => 0,
    'title'        => 'Kelulusan & Sertifikat',
    'short_title'  => 'Kelulusan',
    'url'          => $overviewUrl,
    'is_unlocked'  => true,
    'is_completed' => $isGraduated,
];

$currentStageIndex = -1;
foreach ($learningStages as $sIdx => $stg) {
    if ($stg['type'] === $classroomActiveType) {
        if ($classroomActiveId > 0 && isset($stg['id']) && (int) $stg['id'] > 0 && in_array($classroomActiveType, ['lesson', 'quiz', 'assignment'], true)) {
            if ((int) $stg['id'] === $classroomActiveId) {
                $currentStageIndex = $sIdx;
                break;
            }
        } else {
            $currentStageIndex = $sIdx;
            break;
        }
    }
}

$classroomTotalStages = count($learningStages);
$classroomStageIndex  = $currentStageIndex;
$classroomPrevStage   = ($currentStageIndex > 0) ? $learningStages[$currentStageIndex - 1] : null;
$classroomNextStage   = ($currentStageIndex >= 0 && $currentStageIndex + 1 < $classroomTotalStages) ? $learningStages[$currentStageIndex + 1] : null;
$classroomOverviewUrl = $overviewUrl;
$classroomClassId     = $classId;

$GLOBALS['__ws_cls_nav'] = [
    'prevStage'   => $classroomPrevStage,
    'nextStage'   => $classroomNextStage,
    'stageIndex'  => $classroomStageIndex,
    'totalStages' => $classroomTotalStages,
    'overviewUrl' => $overviewUrl,
    'modulUrl'    => $firstLessonUrl ?? route_to('workspace.participant.study', (string) $classId),
    'classId'     => $classId,
];

$preExists   = ! empty($preTest['exists']) && ! empty($preTest['quiz']);
$preDone     = ! empty($preTest['completed']);
$preUrl      = $preExists ? route_to('workspace.participant.quiz.take', (string) $preTest['quiz']['id']) : null;

$modulesDone      = $totalLessons > 0 && $doneLessons >= $totalLessons;
$classroomModulUrl = $firstLessonUrl ?? route_to('workspace.participant.study', (string) $classId);

$evalAllDone = $evalCount > 0 && $evalDoneCount >= $evalCount;
$postExists  = ! empty($postTest['exists']) && ! empty($postTest['quiz']);
$postPassed  = ! empty($postTest['is_passed']);
$postDone    = ! empty($postTest['completed']);
$postOpen    = ! empty($postTest['is_unlocked']) || $postDone;
$postUrl     = ($postExists && $postOpen) ? route_to('workspace.participant.quiz.take', (string) $postTest['quiz']['id']) : null;

$lessonContentTypeLabel = static function (string $ct): string {
    return match (strtolower($ct)) {
        'video'    => 'Video',
        'document' => 'PDF',
        'link'     => 'Tautan',
        default    => 'Bacaan',
    };
};

$lessonContentTypeIcon = static function (string $ct): string {
    return match (strtolower($ct)) {
        'video'    => 'solar:play-circle-bold-duotone',
        'document' => 'solar:file-text-bold-duotone',
        'link'     => 'solar:link-circle-bold-duotone',
        default    => 'solar:document-text-bold-duotone',
    };
};
?>

<!-- FOCUS / ZEN FLOATING BAR -->
<div class="ws-focus-banner" id="wsFocusFloatingBanner">
    <div class="d-flex align-items-center gap-2 min-w-0">
        <iconify-icon icon="solar:eye-bold-duotone" class="text-warning fs-5 flex-shrink-0"></iconify-icon>
        <span class="small text-white text-truncate fw-semibold" style="max-width: 440px;">
            <?= esc($ctx['name'] ?? 'Ruang Belajar') ?>
        </span>
    </div>
    <button type="button" class="btn btn-sm btn-light rounded-pill px-3 py-1 fw-bold text-navy flex-shrink-0" id="btnExitFocusMode">
        Keluar Fokus (Esc)
    </button>
</div>

<div class="wsp-cls">
    <!-- 1. COMPACT CLASSROOM COMMAND HEADER + CENTRALIZED 5-MILESTONE JOURNEY -->
    <header class="wsp-cls-bar">
        <div class="wsp-cls-bar__top">
            <div class="wsp-cls-bar__left">
                <a href="<?= route_to('workspace.participant.class.detail', (string) $classId) ?>"
                   class="wsp-cls-back"
                   title="Kembali ke Detail Kelas"
                   aria-label="Kembali ke Detail Kelas">
                    <iconify-icon icon="solar:arrow-left-linear" class="fs-5"></iconify-icon>
                </a>
                <div class="wsp-cls-title-wrap">
                    <h1 class="wsp-cls-title"><?= esc($ctx['name'] ?? 'Ruang Belajar') ?></h1>
                    <span class="wsp-cls-sub">
                        <?= esc($ctx['course_title'] ?? '-') ?>
                        <?php if (! empty($trainers[0]['name'])): ?>
                            &middot; <?= esc($trainers[0]['name']) ?>
                        <?php endif; ?>
                    </span>
                </div>
            </div>

            <div class="wsp-cls-bar__right">
                <div class="wsp-cls-progress" title="Capaian kurikulum kelas">
                    <span class="fw-bold"><?= $doneLessons ?>/<?= $totalLessons ?></span>
                    <div class="wsp-cls-progress__bar">
                        <div class="wsp-cls-progress__fill" style="width: <?= min(100, max(0, $pct)) ?>%;"></div>
                    </div>
                    <strong class="text-warning"><?= number_format($pct, 0) ?>%</strong>
                </div>

                <button type="button" class="wsp-cls-toolbtn" id="btnToggleClsRail" title="Tampilkan / Sembunyikan Kurikulum">
                    <iconify-icon icon="solar:sidebar-minimalistic-bold-duotone" class="fs-6"></iconify-icon>
                    <span>Kurikulum</span>
                </button>

                <button type="button" class="wsp-cls-toolbtn wsp-cls-toolbtn--accent" id="btnToggleFocusMode" title="Mode Fokus Layar Penuh">
                    <iconify-icon icon="solar:maximize-square-bold-duotone" class="fs-6"></iconify-icon>
                    <span class="d-none d-sm-inline">Fokus</span>
                </button>
            </div>
        </div>

        <!-- Unified Journey Navigation: Pre-Test -> Modul -> Tugas & Kuis -> Post-Test -> Kelulusan -->
        <nav class="wsp-cls-milestones" aria-label="Navigasi Alur Belajar">
            <?php $msPreCls = ($classroomActiveType === 'pre_test' ? 'wsp-cls-ms--active' : ($preDone ? 'wsp-cls-ms--done' : (! $preExists ? 'wsp-cls-ms--locked' : ''))); ?>
            <?php if ($preExists && $preUrl): ?>
                <a href="<?= esc($preUrl) ?>" class="wsp-cls-ms <?= $msPreCls ?>">
                    <span class="wsp-cls-ms__dot"><?= $preDone ? '✓' : '1' ?></span>
                    <span class="wsp-cls-ms__text">
                        <span class="wsp-cls-ms__title">Pre-Test</span>
                        <span class="wsp-cls-ms__meta"><?= $preDone ? 'Skor ' . (float) ($preTest['attempt']['score'] ?? 0) : 'Wajib awal' ?></span>
                    </span>
                </a>
            <?php else: ?>
                <div class="wsp-cls-ms wsp-cls-ms--done">
                    <span class="wsp-cls-ms__dot">✓</span>
                    <span class="wsp-cls-ms__text">
                        <span class="wsp-cls-ms__title">Pre-Test</span>
                        <span class="wsp-cls-ms__meta">Tidak ada</span>
                    </span>
                </div>
            <?php endif; ?>

            <?php $msModCls = ($classroomActiveType === 'lesson' ? 'wsp-cls-ms--active' : ($modulesDone ? 'wsp-cls-ms--done' : '')); ?>
            <a href="<?= esc($classroomModulUrl) ?>" class="wsp-cls-ms <?= $msModCls ?>">
                <span class="wsp-cls-ms__dot"><?= $modulesDone ? '✓' : '2' ?></span>
                <span class="wsp-cls-ms__text">
                    <span class="wsp-cls-ms__title">Modul &amp; Materi</span>
                    <span class="wsp-cls-ms__meta"><?= $doneLessons ?>/<?= $totalLessons ?> selesai</span>
                </span>
            </a>

            <?php $msEvalCls = (in_array($classroomActiveType, ['quiz', 'assignment'], true) ? 'wsp-cls-ms--active' : ($evalAllDone ? 'wsp-cls-ms--done' : ($nextEvalUrl === null && $evalCount > 0 ? 'wsp-cls-ms--locked' : ''))); ?>
            <?php if ($nextEvalUrl !== null): ?>
                <a href="<?= esc($nextEvalUrl) ?>" class="wsp-cls-ms <?= $msEvalCls ?>">
                    <span class="wsp-cls-ms__dot"><?= $evalAllDone ? '✓' : '3' ?></span>
                    <span class="wsp-cls-ms__text">
                        <span class="wsp-cls-ms__title">Kuis &amp; Tugas</span>
                        <span class="wsp-cls-ms__meta"><?= $evalDoneCount ?>/<?= $evalCount ?> selesai</span>
                    </span>
                </a>
            <?php else: ?>
                <div class="wsp-cls-ms <?= $evalCount === 0 ? 'wsp-cls-ms--done' : 'wsp-cls-ms--locked' ?>">
                    <span class="wsp-cls-ms__dot"><?= $evalCount === 0 || $evalAllDone ? '✓' : '3' ?></span>
                    <span class="wsp-cls-ms__text">
                        <span class="wsp-cls-ms__title">Kuis &amp; Tugas</span>
                        <span class="wsp-cls-ms__meta"><?= $evalCount === 0 ? 'Tidak ada' : $evalDoneCount . '/' . $evalCount . ' selesai' ?></span>
                    </span>
                </div>
            <?php endif; ?>

            <?php $msPostCls = ($classroomActiveType === 'post_test' ? 'wsp-cls-ms--active' : ($postPassed ? 'wsp-cls-ms--done' : (! $postOpen ? 'wsp-cls-ms--locked' : ''))); ?>
            <?php if ($postExists && $postUrl): ?>
                <a href="<?= esc($postUrl) ?>" class="wsp-cls-ms <?= $msPostCls ?>">
                    <span class="wsp-cls-ms__dot"><?= $postPassed ? '✓' : '4' ?></span>
                    <span class="wsp-cls-ms__text">
                        <span class="wsp-cls-ms__title">Post-Test</span>
                        <span class="wsp-cls-ms__meta"><?= $postPassed ? 'Lulus ' . (float) ($postTest['attempt']['score'] ?? 0) : ($postDone ? 'Skor ' . (float) ($postTest['attempt']['score'] ?? 0) : 'Siap dikerjakan') ?></span>
                    </span>
                </a>
            <?php else: ?>
                <div class="wsp-cls-ms <?= ! $postExists ? 'wsp-cls-ms--done' : 'wsp-cls-ms--locked' ?>">
                    <span class="wsp-cls-ms__dot"><?= ! $postExists ? '✓' : '4' ?></span>
                    <span class="wsp-cls-ms__text">
                        <span class="wsp-cls-ms__title">Post-Test</span>
                        <span class="wsp-cls-ms__meta"><?= ! $postExists ? 'Tidak ada' : 'Selesaikan modul' ?></span>
                    </span>
                </div>
            <?php endif; ?>

            <?php $msGradCls = ($classroomActiveType === 'overview' ? 'wsp-cls-ms--active' : ($isGraduated ? 'wsp-cls-ms--done' : '')); ?>
            <a href="<?= esc($classroomOverviewUrl) ?>" class="wsp-cls-ms <?= $msGradCls ?>">
                <span class="wsp-cls-ms__dot"><?= $isGraduated ? '✓' : '5' ?></span>
                <span class="wsp-cls-ms__text">
                    <span class="wsp-cls-ms__title">Kelulusan</span>
                    <span class="wsp-cls-ms__meta">
                        <?= $stateCode === 'certificate_issued' ? 'Sertifikat terbit' : ($stateCode === 'waiting_certificate' ? 'Proses approval' : ($isGraduated ? 'Lulus' : 'Ringkasan hasil')) ?>
                    </span>
                </span>
            </a>
        </nav>
    </header>

    <div class="wsp-drawer-backdrop" id="wspDrawerBackdrop"></div>

    <!-- 2. ONE-SCREEN SPLIT LEARNING FRAME -->
    <div class="wsp-cls-frame <?= $classroomCollapseRail ? 'is-rail-collapsed' : '' ?>" id="wspClsFrame">
        <!-- LEFT CURRICULUM RAIL -->
        <aside class="wsp-cls-rail" id="wspClsRail" aria-label="Kurikulum Kelas">
            <div class="wsp-cls-rail__head">
                <h2>Alur Belajar &middot; <?= count($modules) ?> Modul</h2>
                <button type="button" class="btn btn-sm btn-light rounded-circle d-lg-none p-1" id="btnCloseMobileSyllabus" aria-label="Tutup Kurikulum" style="width: 26px; height: 26px;">
                    <iconify-icon icon="solar:close-circle-linear"></iconify-icon>
                </button>
            </div>

            <div class="wsp-cls-rail__scroll">
                <?php if ($preExists): ?>
                    <a href="<?= esc($preUrl) ?>" class="wsp-cls-item <?= $classroomActiveType === 'pre_test' ? 'wsp-cls-item--active' : '' ?>">
                        <span class="wsp-cls-item__left">
                            <iconify-icon icon="<?= $preDone ? 'solar:check-circle-bold-duotone' : 'solar:pen-new-square-bold-duotone' ?>"
                                          class="<?= $preDone ? 'text-success' : 'text-warning' ?> fs-6 flex-shrink-0"></iconify-icon>
                            <span class="wsp-cls-item__title"><?= esc($preTest['quiz']['title'] ?? 'Pre-Test') ?></span>
                        </span>
                        <span class="wsp-cls-item__meta">
                            <?= $preDone ? 'Skor ' . (float) ($preTest['attempt']['score'] ?? 0) : 'Wajib' ?>
                        </span>
                    </a>
                <?php endif; ?>

                <?php foreach ($modules as $mIndex => $mod): ?>
                    <?php
                    $modId         = (int) ($mod['id'] ?? $mIndex);
                    $isActiveMod   = ($activeModuleId > 0 && $activeModuleId === $modId)
                        || ($activeModuleId === 0 && ! empty($mod['is_unlocked']) && empty($mod['is_completed']))
                        || ($activeModuleId === 0 && $mIndex === 0);
                    $collapseId    = 'wspClsMod' . $mIndex;
                    $modLessonDone = 0;
                    $modLessonTot  = ! empty($mod['lessons']) ? count($mod['lessons']) : 0;
                    foreach ($mod['lessons'] ?? [] as $lCheck) {
                        if (! empty($lCheck['is_completed'])) {
                            $modLessonDone++;
                        }
                    }
                    ?>
                    <div class="wsp-cls-mod">
                        <button type="button"
                                class="wsp-cls-mod__toggle"
                                data-bs-toggle="collapse"
                                data-bs-target="#<?= $collapseId ?>"
                                aria-expanded="<?= $isActiveMod ? 'true' : 'false' ?>">
                            <span class="d-flex align-items-center gap-2 min-w-0">
                                <?php if ($mod['is_completed']): ?>
                                    <iconify-icon icon="solar:check-circle-bold-duotone" class="text-success flex-shrink-0 fs-6"></iconify-icon>
                                <?php elseif ($mod['is_unlocked']): ?>
                                    <iconify-icon icon="solar:folder-open-bold-duotone" class="text-primary flex-shrink-0 fs-6"></iconify-icon>
                                <?php else: ?>
                                    <iconify-icon icon="solar:lock-keyhole-linear" class="text-muted flex-shrink-0 fs-6"></iconify-icon>
                                <?php endif; ?>
                                <span class="text-truncate"><?= ($mIndex + 1) ?>. <?= esc($mod['title']) ?></span>
                            </span>
                            <span class="wsp-cls-item__meta flex-shrink-0"><?= $modLessonDone ?>/<?= $modLessonTot ?></span>
                        </button>

                        <div id="<?= $collapseId ?>" class="collapse <?= $isActiveMod ? 'show' : '' ?>">
                            <div class="wsp-cls-mod__list">
                                <?php if (! empty($mod['lessons'])): ?>
                                    <?php foreach ($mod['lessons'] as $les): ?>
                                        <?php
                                        $isCurr   = ($classroomActiveType === 'lesson' && $classroomActiveId === (int) $les['id']);
                                        $canOpen  = ! empty($les['is_unlocked']) || ! empty($les['is_completed']);
                                        $ct       = (string) ($les['content_type'] ?? 'text');
                                        $rowIcon  = ! empty($les['is_completed'])
                                            ? 'solar:check-circle-bold-duotone'
                                            : ($isCurr ? 'solar:play-circle-bold-duotone' : ($canOpen ? $lessonContentTypeIcon($ct) : 'solar:lock-keyhole-linear'));
                                        $iconTone = ! empty($les['is_completed']) ? 'text-success' : ($isCurr ? 'text-primary' : 'text-muted');
                                        ?>
                                        <?php if ($canOpen): ?>
                                            <a href="<?= route_to('workspace.participant.lesson.detail', (string) $les['id']) ?>"
                                               class="wsp-cls-item <?= $isCurr ? 'wsp-cls-item--active' : '' ?>">
                                                <span class="wsp-cls-item__left">
                                                    <iconify-icon icon="<?= $rowIcon ?>" class="<?= $iconTone ?> fs-6 flex-shrink-0"></iconify-icon>
                                                    <span class="wsp-cls-item__title"><?= esc($les['title']) ?></span>
                                                </span>
                                                <span class="wsp-cls-item__meta"><?= $lessonContentTypeLabel($ct) ?></span>
                                            </a>
                                        <?php else: ?>
                                            <div class="wsp-cls-item wsp-cls-item--locked">
                                                <span class="wsp-cls-item__left">
                                                    <iconify-icon icon="<?= $rowIcon ?>" class="text-muted fs-6 flex-shrink-0"></iconify-icon>
                                                    <span class="wsp-cls-item__title"><?= esc($les['title']) ?></span>
                                                </span>
                                                <span class="wsp-cls-item__meta"><?= $lessonContentTypeLabel($ct) ?></span>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                <?php endif; ?>

                                <?php if (! empty($mod['quiz'])): ?>
                                    <?php
                                    $isCurrQuiz = ($classroomActiveType === 'quiz' && $classroomActiveId === (int) $mod['quiz']['id']);
                                    $canQuiz    = ! empty($mod['quiz']['is_unlocked']) || ! empty($mod['quiz']['is_completed']);
                                    ?>
                                    <?php if ($canQuiz): ?>
                                        <a href="<?= route_to('workspace.participant.quiz.take', (string) $mod['quiz']['id']) ?>"
                                           class="wsp-cls-item <?= $isCurrQuiz ? 'wsp-cls-item--active' : '' ?>">
                                            <span class="wsp-cls-item__left">
                                                <iconify-icon icon="<?= ! empty($mod['quiz']['is_completed']) ? 'solar:check-circle-bold-duotone' : 'solar:question-circle-bold-duotone' ?>"
                                                              class="<?= ! empty($mod['quiz']['is_completed']) ? 'text-success' : 'text-warning' ?> fs-6 flex-shrink-0"></iconify-icon>
                                                <span class="wsp-cls-item__title"><?= esc($mod['quiz']['title']) ?></span>
                                            </span>
                                            <span class="wsp-cls-item__meta">
                                                <?= ! empty($mod['quiz']['is_completed']) ? 'Skor ' . (float) ($mod['quiz']['score'] ?? 0) : 'Kuis' ?>
                                            </span>
                                        </a>
                                    <?php else: ?>
                                        <div class="wsp-cls-item wsp-cls-item--locked">
                                            <span class="wsp-cls-item__left">
                                                <iconify-icon icon="solar:lock-keyhole-linear" class="text-muted fs-6 flex-shrink-0"></iconify-icon>
                                                <span class="wsp-cls-item__title"><?= esc($mod['quiz']['title']) ?></span>
                                            </span>
                                            <span class="wsp-cls-item__meta">Kuis</span>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>

                                <?php if (! empty($mod['assignment'])): ?>
                                    <?php $isCurrAsg = ($classroomActiveType === 'assignment' && $classroomActiveId === (int) $mod['assignment']['id']); ?>
                                    <?php if (! empty($mod['assignment']['is_unlocked'])): ?>
                                        <a href="<?= route_to('workspace.participant.assignment.submission', (string) $classId) ?>?assignment_id=<?= (int) $mod['assignment']['id'] ?>"
                                           class="wsp-cls-item <?= $isCurrAsg ? 'wsp-cls-item--active' : '' ?>">
                                            <span class="wsp-cls-item__left">
                                                <iconify-icon icon="<?= ! empty($mod['assignment']['is_submitted']) ? 'solar:check-circle-bold-duotone' : 'solar:document-add-bold-duotone' ?>"
                                                              class="<?= ! empty($mod['assignment']['is_submitted']) ? 'text-success' : 'text-info' ?> fs-6 flex-shrink-0"></iconify-icon>
                                                <span class="wsp-cls-item__title"><?= esc($mod['assignment']['title']) ?></span>
                                            </span>
                                            <span class="wsp-cls-item__meta">
                                                <?= ! empty($mod['assignment']['is_submitted']) ? 'Terkumpul' : 'Tugas' ?>
                                            </span>
                                        </a>
                                    <?php else: ?>
                                        <div class="wsp-cls-item wsp-cls-item--locked">
                                            <span class="wsp-cls-item__left">
                                                <iconify-icon icon="solar:lock-keyhole-linear" class="text-muted fs-6 flex-shrink-0"></iconify-icon>
                                                <span class="wsp-cls-item__title"><?= esc($mod['assignment']['title']) ?></span>
                                            </span>
                                            <span class="wsp-cls-item__meta">Tugas</span>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>

                <?php if ($postExists): ?>
                    <?php
                    $pRem       = (int) ($postTest['remaining_attempts'] ?? 0);
                    $pBestScore = (float) ($postTest['attempt']['score'] ?? 0);
                    ?>
                    <?php if ($postOpen): ?>
                        <a href="<?= esc($postUrl) ?>" class="wsp-cls-item <?= $classroomActiveType === 'post_test' ? 'wsp-cls-item--active' : '' ?>">
                            <span class="wsp-cls-item__left">
                                <iconify-icon icon="<?= $postPassed ? 'solar:check-circle-bold-duotone' : 'solar:cup-star-bold-duotone' ?>"
                                              class="<?= $postPassed ? 'text-success' : 'text-primary' ?> fs-6 flex-shrink-0"></iconify-icon>
                                <span class="wsp-cls-item__title"><?= esc($postTest['quiz']['title'] ?? 'Post-Test') ?></span>
                            </span>
                            <span class="wsp-cls-item__meta">
                                <?= $postPassed ? 'Lulus ' . $pBestScore : ($postDone && $pRem > 0 ? 'Ulang ' . $pRem . 'x' : ($postDone ? 'Skor ' . $pBestScore : 'Siap')) ?>
                            </span>
                        </a>
                    <?php else: ?>
                        <div class="wsp-cls-item wsp-cls-item--locked">
                            <span class="wsp-cls-item__left">
                                <iconify-icon icon="solar:lock-keyhole-linear" class="text-muted fs-6 flex-shrink-0"></iconify-icon>
                                <span class="wsp-cls-item__title"><?= esc($postTest['quiz']['title'] ?? 'Post-Test') ?></span>
                            </span>
                            <span class="wsp-cls-item__meta">Terkunci</span>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <a href="<?= esc($classroomOverviewUrl) ?>" class="wsp-cls-item <?= $classroomActiveType === 'overview' ? 'wsp-cls-item--active' : '' ?>">
                    <span class="wsp-cls-item__left">
                        <iconify-icon icon="solar:medal-ribbons-star-bold-duotone"
                                      class="<?= $isGraduated ? 'text-success' : ($stateCode === 'completed_failed' ? 'text-danger' : 'text-primary') ?> fs-6 flex-shrink-0"></iconify-icon>
                        <span class="wsp-cls-item__title">Kelulusan &amp; Sertifikat</span>
                    </span>
                    <span class="wsp-cls-item__meta">
                        <?= $stateCode === 'certificate_issued' ? 'Terbit' : ($stateCode === 'waiting_certificate' ? 'Approval' : ($isGraduated ? 'Lulus' : 'Ringkasan')) ?>
                    </span>
                </a>
            </div>
        </aside>

        <!-- RIGHT FOCUSED CONTENT STAGE -->
        <main class="wsp-cls-stage">
