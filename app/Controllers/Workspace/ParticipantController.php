<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Services\LearningService;
use Throwable;

class ParticipantController extends BaseController
{
    private LearningService $learning;

    public function initController(\CodeIgniter\HTTP\RequestInterface $request, \CodeIgniter\HTTP\ResponseInterface $response, \Psr\Log\LoggerInterface $logger): void
    {
        parent::initController($request, $response, $logger);
        $this->learning = new LearningService();
    }

    public function index()
    {
        return redirect()->to(route_to('workspace.home'));
    }

    public function enroll(int $classId)
    {
        return $this->runAction(fn() => $this->learning->enroll($this->userId(), $classId), 'Enrollment berhasil dikirim.');
    }

    public function myClasses()
    {
        $userId = $this->userId();
        $db = db_connect();

        $items = $db->table('enrollments e')
            ->select('
                e.id AS enrollment_id,
                e.class_id,
                e.status AS enrollment_status,
                e.enrolled_at,
                e.activated_at,
                e.cancelled_at,
                e.completed_at,
                e.final_score,
                e.passed_at,
                e.certificate_eligible_at,
                e.withdrawn_at,
                lc.code AS class_code,
                lc.name AS class_name,
                lc.status AS class_status,
                lc.learning_method,
                lc.location_or_link,
                lc.description AS class_description,
                lc.target_audience AS class_target_audience,
                lc.start_at,
                lc.end_at,
                lc.capacity,
                lc.passing_grade,
                lc.certificate_enabled,
                lc.created_at AS class_created_at,
                courses.title AS course_title,
                courses.slug AS course_slug,
                courses.level AS course_level,
                courses.duration_minutes,
                courses.summary AS course_summary,
                courses.description AS course_description,
                courses.cover_url AS course_cover_url,
                courses.target_audience AS course_target_audience,
                courses.learning_objectives AS course_learning_objectives,
                courses.prerequisites AS course_prerequisites,
                programs.title AS program_title,
                programs.slug AS program_slug,
                programs.cover_url AS program_cover_url,
                lc.cover_url AS class_cover_url,
                lfa.path AS class_cover_path,
                fa.path AS cover_path,
                cert.id AS certificate_id,
                cert.certificate_number,
                cert.status AS certificate_status,
                cert.issued_at AS certificate_issued_at
            ')
            ->join('learning_classes lc', 'lc.id = e.class_id')
            ->join('courses', 'courses.id = lc.course_id')
            ->join('programs', 'programs.id = courses.program_id', 'left')
            ->join('file_assets lfa', 'lfa.id = lc.cover_file_id', 'left')
            ->join('file_assets fa', 'fa.id = courses.cover_file_id', 'left')
            ->join('certificates cert', 'cert.source_type = "learning_enrollment" AND cert.source_id = e.id', 'left')
            ->where('e.user_id', $userId)
            ->orderBy('COALESCE(lc.start_at, lc.created_at, e.enrolled_at)', 'DESC', false)
            ->orderBy('lc.id', 'DESC')
            ->get()->getResultArray();

        $classIds = array_values(array_unique(array_map(static fn($r): int => (int) ($r['class_id'] ?? 0), $items)));
        $prefetchedMap = $this->prefetchClassLearningData($classIds, $userId);

        $activeClasses = [];
        $completedClasses = [];
        $pendingClasses = [];
        $issuedCertsCount = 0;

        foreach ($items as &$row) {
            $classId = (int) $row['class_id'];
            $state = $this->resolveClassLearningState($classId, $userId, $prefetchedMap[$classId] ?? null);
            $row['state'] = $state;

            // Shortcut fields for easy access in views
            $row['state_code']               = $state['stateCode'];
            $row['cta']                      = $state['cta'];
            $row['current_step']             = $state['current_step'];
            $row['pre_test']                 = $state['pre_test'];
            $row['post_test']                = $state['post_test'];
            $row['modules']                  = $state['modules'];
            $row['all_lessons_count']        = $state['all_lessons_count'];
            $row['completed_lessons_count']  = $state['completed_lessons_count'];
            $row['overall_percent']          = $state['overall_percent'];
            $row['is_passed']                = $state['is_passed'];
            $row['trainers']                 = $state['trainers'];

            // Harmonize certificate info
            if (! empty($state['certificate'])) {
                $row['certificate_id']        = $state['certificate']['id'];
                $row['certificate_number']    = $state['certificate']['certificate_number'];
                $row['certificate_status']    = $state['certificate']['status'];
                $row['certificate_issued_at'] = $state['certificate']['issued_at'] ?? $row['certificate_issued_at'];
            }

            // Backward compatibility progress_summary for existing tests/views
            $row['progress_summary'] = [
                'completed' => (int) $state['completed_lessons_count'],
                'total'     => (int) $state['all_lessons_count'],
                'percent'   => (float) $state['overall_percent'],
            ];

            if (($row['certificate_status'] ?? '') === 'issued') {
                $issuedCertsCount++;
            }

            $eStatus = (string) ($row['enrollment_status'] ?? 'pending');
            if ($eStatus === 'active') {
                $activeClasses[] = $row;
            } elseif ($eStatus === 'completed') {
                $completedClasses[] = $row;
            } elseif ($eStatus === 'pending') {
                $pendingClasses[] = $row;
            }
        }
        unset($row);

        $summary = [
            'pending'             => count($pendingClasses),
            'active'              => count($activeClasses),
            'completed'           => count($completedClasses),
            'cancelled'           => 0,
            'withdrawn'           => 0,
            'issued_certificates' => $issuedCertsCount,
        ];
        foreach ($items as $row) {
            $key = (string) ($row['enrollment_status'] ?? '');
            if (in_array($key, ['cancelled', 'withdrawn'], true)) {
                $summary[$key]++;
            }
        }

        return view('main/workspace/pages/kelas_saya', [
            'pageTitle'        => 'Pembelajaran & Kelas Saya',
            'breadcrumbTail'   => [['label' => 'Kelas Saya']],
            'enrollments'      => $items,
            'activeClasses'    => $activeClasses,
            'completedClasses' => $completedClasses,
            'pendingClasses'   => $pendingClasses,
            'summary'          => $summary,
            'sectionContent'   => [
                'eyebrow'     => 'Arena Belajar & Kompetensi',
                'title'       => 'Pembelajaran & Kelas Saya',
                'description' => 'Kelola seluruh proses pembelajaran Anda dari awal pendaftaran, materi modul, kuis bab, tugas praktik, ujian akhir, hingga sertifikat kelulusan resmi.',
                'cards'       => [
                    [
                        'title' => 'Kelas Aktif',
                        'value' => sprintf('%02d', count($activeClasses)),
                        'meta'  => 'sedang dipelajari',
                        'icon'  => 'fas fa-book-reader',
                    ],
                    [
                        'title' => 'Kelas Selesai',
                        'value' => sprintf('%02d', count($completedClasses)),
                        'meta'  => 'tuntas & lulus',
                        'icon'  => 'fas fa-graduation-cap',
                    ],
                    [
                        'title' => 'Sertifikat Terbit',
                        'value' => sprintf('%02d', $issuedCertsCount),
                        'meta'  => 'resmi terverifikasi',
                        'icon'  => 'fas fa-award',
                    ],
                    [
                        'title' => 'Menunggu Approval',
                        'value' => sprintf('%02d', count($pendingClasses)),
                        'meta'  => 'dalam antrean operator',
                        'icon'  => 'fas fa-user-clock',
                    ],
                ],
            ],
        ]);
    }

    public function classDetail(string $classId)
    {
        $userId = $this->userId();
        $classIdInt = (int) $classId;
        if ($classIdInt <= 0 || ! is_numeric($classId)) {
            $classRow = db_connect()->table('learning_classes')->select('id')->where('code', $classId)->get()->getRowArray();
            if ($classRow) {
                $classIdInt = (int) $classRow['id'];
            }
        }
        $state = $this->resolveClassLearningState($classIdInt, $userId);

        return view('main/workspace/pages/detail_kelas', [
            'pageTitle'      => ($state['class']['name'] ?? 'Detail Kelas'),
            'breadcrumbTail' => [
                ['label' => 'Kelas Saya', 'url' => route_to('workspace.participant.classes')],
                ['label' => $state['class']['name'] ?? 'Detail Kelas'],
            ],
            'state'          => $state,
            'classContext'   => $state['class'],
            'trainers'       => $state['trainers'],
            'enrollment'     => $state['enrollment'],
            'modules'        => $state['modules'],
            'cta'            => $state['cta'],
            'progressInfo'   => [
                'total'     => $state['all_lessons_count'],
                'completed' => $state['completed_lessons_count'],
                'percent'   => $state['overall_percent'],
            ],
        ]);
    }

    public function transcript(string $classId)
    {
        $userId = $this->userId();
        $classIdInt = (int) $classId;
        if ($classIdInt <= 0 || ! is_numeric($classId)) {
            $classRow = db_connect()->table('learning_classes')->select('id')->where('code', $classId)->get()->getRowArray();
            if ($classRow) {
                $classIdInt = (int) $classRow['id'];
            }
        }

        $state = $this->resolveClassLearningState($classIdInt, $userId);
        $db = db_connect();

        // Must be at least enrolled (active, completed, passed, etc.)
        if (empty($state['enrollment']) || in_array($state['enrollmentStatus'], ['not_enrolled', 'pending'], true)) {
            return redirect()->to(route_to('workspace.participant.class.detail', (string) $classIdInt))
                ->with('error', 'Transkrip nilai hanya dapat diakses oleh peserta yang terdaftar aktif atau telah menyelesaikan kelas.');
        }

        // Student Profile Data
        $student = $db->table('users')
            ->select('id, name, username, email, phone, profile_type')
            ->where('id', $userId)
            ->get()->getRowArray() ?: [];

        $student['instansi'] = '-';
        $student['nip']      = '-';
        $student['nik']      = '-';

        if ($db->tableExists('asn_profiles')) {
            $asn = $db->table('asn_profiles')->where('user_id', $userId)->get()->getRowArray() ?: [];
            if (! empty($asn['institution_name'])) $student['instansi'] = $asn['institution_name'];
            if (! empty($asn['nip'])) $student['nip'] = $asn['nip'];
            if (! empty($asn['nik'])) $student['nik'] = $asn['nik'];
        }
        if ($student['instansi'] === '-' && $db->tableExists('public_profiles')) {
            $pub = $db->table('public_profiles')->where('user_id', $userId)->get()->getRowArray() ?: [];
            if (! empty($pub['institution_name'])) $student['instansi'] = $pub['institution_name'];
            if (! empty($pub['nik'])) $student['nik'] = $pub['nik'];
        }
        if ($student['instansi'] === '-' && $db->tableExists('user_profiles')) {
            $uprof = $db->table('user_profiles')->where('user_id', $userId)->get()->getRowArray() ?: [];
            if (! empty($uprof['organization'])) $student['instansi'] = $uprof['organization'];
        }

        $enrollment = $state['enrollment'];
        $class = $state['class'];
        $modules = $state['modules'];
        $trainers = $state['trainers'];
        $preTest = $state['pre_test'];
        $postTest = $state['post_test'];

        // Compute Detailed Breakdown
        // 1. Quizzes (Passing Grade terkunci 70.0 untuk evaluasi kuis)
        $quizScores = [];
        $quizRows = [];
        foreach ($modules as $mIdx => $mod) {
            if (! empty($mod['quiz'])) {
                $q = $mod['quiz'];
                $highestScore = isset($q['attempt']['score']) ? (float) $q['attempt']['score'] : null;
                if ($highestScore !== null) {
                    $quizScores[] = $highestScore;
                }
                $quizRows[] = [
                    'module_title'  => $mod['title'] ?? ('Modul ' . ($mIdx + 1)),
                    'title'         => $q['title'] ?? ('Kuis Modul ' . ($mIdx + 1)),
                    'passing_grade' => 70.0,
                    'attempts'      => (int) ($q['attempts_count'] ?? 0),
                    'score'         => $highestScore,
                    'status'        => $highestScore !== null && $highestScore >= 70.0 ? 'Lulus' : ($highestScore !== null ? 'Belum Memenuhi' : 'Belum Dikerjakan'),
                ];
            }
        }

        // 2. Assignments (Passing Grade terkunci 70.0 untuk evaluasi tugas)
        $asgScores = [];
        $asgRows = [];
        foreach ($modules as $mIdx => $mod) {
            if (! empty($mod['assignment'])) {
                $asg = $mod['assignment'];
                $asgScore = isset($asg['submission']['score']) ? (float) $asg['submission']['score'] : null;
                if ($asgScore !== null) {
                    $asgScores[] = $asgScore;
                }
                $asgRows[] = [
                    'module_title'  => $mod['title'] ?? ('Modul ' . ($mIdx + 1)),
                    'title'         => $asg['title'] ?? ('Tugas Modul ' . ($mIdx + 1)),
                    'due_at'        => $asg['due_at'] ?? null,
                    'submitted_at'  => $asg['submission']['submitted_at'] ?? null,
                    'score'         => $asgScore,
                    'feedback'      => $asg['submission']['feedback'] ?? null,
                    'passing_grade' => 70.0,
                    'status'        => isset($asg['submission']['status']) ? ucfirst($asg['submission']['status']) : 'Belum Dikirim',
                ];
            }
        }

        // Weights: Standar Kurikulum PBJ: Post-test dikunci di 60%
        $wPost = 60.0;
        $hasQuiz = ! empty($quizRows);
        $hasAsg  = ! empty($asgRows);

        if ($hasQuiz && $hasAsg) {
            $wAsg = (float) ($class['assignment_weight'] ?? 20.0);
            if ($wAsg <= 0 || $wAsg > 40.0) {
                $wAsg = 20.0;
            }
            $wQuiz = max(0.0, 100.0 - $wPost - $wAsg);
        } elseif ($hasQuiz && ! $hasAsg) {
            $wQuiz = 40.0;
            $wAsg  = 0.0;
        } elseif (! $hasQuiz && $hasAsg) {
            $wQuiz = 0.0;
            $wAsg  = 40.0;
        } else {
            $wQuiz = 0.0;
            $wAsg  = 0.0;
        }
        $totalWeight = 100.0;

        // Rata-rata kuis dan tugas (jika lebih dari 1, diambil rata-rata dari skor terbaik masing-masing)
        $avgQuiz = ! empty($quizScores) ? (array_sum($quizScores) / count($quizScores)) : 0.0;
        $avgAsg  = ! empty($asgScores) ? (array_sum($asgScores) / count($asgScores)) : 0.0;
        $postScore = isset($postTest['attempt']['score']) ? (float) $postTest['attempt']['score'] : 0.0;

        // Jika kelas tidak ada kuis dan tidak ada tugas:
        if (! $hasQuiz && ! $hasAsg) {
            $calcFinalScore = $postScore;
        } else {
            $calcFinalScore = ($avgQuiz * ($wQuiz / 100.0)) + ($avgAsg * ($wAsg / 100.0)) + ($postScore * ($wPost / 100.0));
            $calcFinalScore = round($calcFinalScore, 2);
        }

        // Canonical final score from database if stored and completed
        $finalScore = $enrollment['final_score'] !== null ? (float) $enrollment['final_score'] : $calcFinalScore;

        // Predicate
        $predicate = 'Belum Memenuhi Syarat';
        $gradeLetter = 'E';
        $passingGrade = (float) ($class['passing_grade'] ?? 70.0);
        $isPassed = ($finalScore >= $passingGrade) && (! empty($enrollment['passed_at']) || $enrollment['status'] === 'completed');

        if ($finalScore >= 90.0) {
            $predicate = 'Sangat Memuaskan';
            $gradeLetter = 'A';
        } elseif ($finalScore >= 80.0) {
            $predicate = 'Memuaskan (Baik Sekali)';
            $gradeLetter = 'B';
        } elseif ($finalScore >= $passingGrade) {
            $predicate = 'Baik / Lulus';
            $gradeLetter = 'C';
        } elseif ($finalScore >= 55.0) {
            $predicate = 'Cukup';
            $gradeLetter = 'D';
        }

        // Certificate if exists
        $certificate = null;
        if (! empty($state['certificate'])) {
            $certificate = $state['certificate'];
        } else {
            $certificate = $db->table('certificates')
                ->where('source_type', 'learning_enrollment')
                ->where('source_id', (int) $enrollment['id'])
                ->where('status', 'issued')
                ->get()->getRowArray();
        }

        return view('main/workspace/pages/transkrip_nilai', [
            'pageTitle'        => 'Transkrip Nilai Akademik | ' . ($class['name'] ?? 'Kelas PBJ'),
            'hideSidebar'      => false,
            'breadcrumbTail'   => [
                ['label' => 'Kelas Saya', 'url' => route_to('workspace.participant.classes')],
                ['label' => $class['name'] ?? 'Detail Kelas', 'url' => route_to('workspace.participant.class.detail', (string) $classIdInt)],
                ['label' => 'Transkrip Akademik'],
            ],
            'state'            => $state,
            'student'          => $student,
            'class'            => $class,
            'trainers'         => $trainers,
            'enrollment'       => $enrollment,
            'preTest'          => $preTest,
            'postTest'         => $postTest,
            'quizRows'         => $quizRows,
            'asgRows'          => $asgRows,
            'avgQuiz'          => round($avgQuiz, 2),
            'avgAsg'           => round($avgAsg, 2),
            'postScore'        => round($postScore, 2),
            'wQuiz'            => $wQuiz,
            'wAsg'             => $wAsg,
            'wPost'            => $wPost,
            'finalScore'       => $finalScore,
            'gradeLetter'      => $gradeLetter,
            'predicate'        => $predicate,
            'isPassed'         => $isPassed,
            'certificate'      => $certificate,
        ]);
    }

    public function study(string $classId)
    {
        $userId = $this->userId();
        $classIdInt = (int) $classId;
        if ($classIdInt <= 0 || ! is_numeric($classId)) {
            $classRow = db_connect()->table('learning_classes')->select('id')->where('code', $classId)->get()->getRowArray();
            if ($classRow) {
                $classIdInt = (int) $classRow['id'];
            }
        }
        $state = $this->resolveClassLearningState($classIdInt, $userId);

        if ($state['enrollmentStatus'] === 'pending') {
            return redirect()->to(route_to('workspace.participant.class.detail', (string) $classIdInt))
                ->with('error', 'Kelas belum aktif. Selesaikan persetujuan pendaftaran terlebih dahulu.');
        }

        // Support explicit selection via query parameters
        $reqLessonId = (int) ($this->request->getGet('lesson') ?: 0);
        if ($reqLessonId > 0) {
            return $this->lessonDetail((string) $reqLessonId);
        }

        $reqQuizId = (int) ($this->request->getGet('quiz') ?: 0);
        if ($reqQuizId > 0) {
            return redirect()->to(route_to('workspace.participant.quiz.take', (string) $reqQuizId));
        }

        $reqAsgId = (int) ($this->request->getGet('assignment') ?: 0);
        if ($reqAsgId > 0) {
            return redirect()->to(route_to('workspace.participant.assignment.submission', (string) $classIdInt) . '?assignment_id=' . $reqAsgId);
        }

        // Enforce Pre-Test gate: if pre-test exists and is not completed, guide to pre-test
        if ($state['pre_test']['exists'] && ! $state['pre_test']['completed']) {
            return redirect()->to(route_to('workspace.participant.quiz.take', (string) $state['pre_test']['quiz']['id']))
                ->with('info', 'Silakan selesaikan Pre-Test terlebih dahulu sebelum memulai materi pembelajaran.');
        }

        $activeType = $state['current_step']['type'] ?? 'overview';
        $activeItem = $state['current_step']['item'] ?? null;

        // If no explicit overview is requested and the active item is not a lesson (e.g. overview or null),
        // fallback to displaying the first available lesson so the learning room presents real curriculum content
        if (($activeType === 'overview' || $activeItem === null) && $this->request->getGet('overview') !== '1') {
            foreach ($state['modules'] as $mod) {
                if (! empty($mod['lessons'])) {
                    $activeType = 'lesson';
                    $activeItem = $mod['lessons'][0];
                    break;
                }
            }
        }

        // If the current or fallback step is a lesson and no explicit overview is requested, open that lesson in learning room
        if ($activeType === 'lesson' && ! empty($activeItem['id']) && $this->request->getGet('overview') !== '1') {
            return $this->lessonDetail((string) $activeItem['id']);
        }

        // Renders unified Learning Room without forcing redirects out to quiz/post-test
        return view('main/workspace/pages/belajar', [
            'pageTitle'      => 'Learning Room | ' . ($state['class']['name'] ?? 'Kelas'),
            'hideSidebar'    => true,
            'breadcrumbTail' => [
                ['label' => 'Kelas Saya', 'url' => route_to('workspace.participant.classes')],
                ['label' => $state['class']['name'] ?? 'Kelas', 'url' => route_to('workspace.participant.class.detail', (string) $classIdInt)],
                ['label' => 'Belajar'],
            ],
            'state'          => $state,
            'activeType'     => $activeType,
            'activeItem'     => $activeItem,
            'classContext'   => $state['class'],
            'trainers'       => $state['trainers'],
            'enrollment'     => $state['enrollment'],
            'modules'        => $state['modules'],
            'progressInfo'   => [
                'total'     => $state['all_lessons_count'],
                'completed' => $state['completed_lessons_count'],
                'percent'   => $state['overall_percent'],
            ],
        ]);
    }

    public function lessonDetail(string $lessonId)
    {
        $userId = $this->userId();
        $db = db_connect();
        $lessonIdInt = (int) $lessonId;

        $lesson = $db->table('lessons l')
            ->select('l.*, m.id AS module_id, m.title AS module_title, m.class_id AS class_id, m.sort_order AS module_order')
            ->join('learning_modules m', 'm.id = l.module_id')
            ->where('l.id', $lessonIdInt)
            ->where('l.status', 'published')
            ->where('m.status', 'published')
            ->get()->getRowArray();

        if (! $lesson) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Materi lesson tidak ditemukan atau belum dipublikasikan.');
        }

        $classIdInt = (int) $lesson['class_id'];
        $state = $this->resolveClassLearningState($classIdInt, $userId);

        if ($state['enrollmentStatus'] !== 'active' && $state['enrollmentStatus'] !== 'completed') {
            return redirect()->to(route_to('workspace.participant.class.detail', (string) $classIdInt))
                ->with('error', 'Pendaftaran kelas belum aktif.');
        }

        // Enforce Pre-Test gate
        if ($state['pre_test']['exists'] && ! $state['pre_test']['completed']) {
            return redirect()->to(route_to('workspace.participant.quiz.take', (string) $state['pre_test']['quiz']['id']))
                ->with('warning', 'Anda wajib menyelesaikan Pre-Test terlebih dahulu sebelum mengakses materi modul.');
        }

        // Check if this lesson is unlocked or already completed
        $isUnlocked = false;
        foreach ($state['modules'] as $mod) {
            foreach ($mod['lessons'] as $les) {
                if ((int) $les['id'] === $lessonIdInt) {
                    $isUnlocked = ! empty($les['is_unlocked']) || ! empty($les['is_completed']);
                    break 2;
                }
            }
        }

        if (! $isUnlocked) {
            $hasProg = (bool) $db->table('learning_progress')
                ->where(['lesson_id' => $lessonIdInt, 'enrollment_id' => (int) ($state['enrollment']['id'] ?? 0)])
                ->countAllResults();
            if ($hasProg || ! empty($state['post_test']['completed']) || $state['enrollmentStatus'] === 'completed') {
                $isUnlocked = true;
            }
        }

        if (! $isUnlocked && $state['enrollmentStatus'] !== 'completed') {
            return redirect()->to(route_to('workspace.participant.class.detail', (string) $classIdInt))
                ->with('error', 'Materi ini masih terkunci. Silakan selesaikan materi dan quiz modul sebelumnya terlebih dahulu.');
        }

        // Auto-start lesson progress
        try {
            $this->learning->startLesson($userId, $lessonIdInt);
        } catch (Throwable $e) {
            log_message('error', 'lessonDetail startLesson failed: {message}', ['message' => $e->getMessage()]);
        }

        // Find sibling lessons for navigation
        $allLessons = [];
        foreach ($state['modules'] as $mod) {
            foreach ($mod['lessons'] as $les) {
                $allLessons[] = $les;
            }
        }
        $prevLesson = null;
        $nextLesson = null;
        $totalL = count($allLessons);
        for ($i = 0; $i < $totalL; $i++) {
            if ((int) $allLessons[$i]['id'] === $lessonIdInt) {
                if ($i > 0) {
                    $prevLesson = $allLessons[$i - 1];
                }
                if ($i + 1 < $totalL) {
                    $nextLesson = $allLessons[$i + 1];
                }
                break;
            }
        }

        $fileAsset = null;
        if (! empty($lesson['file_id'])) {
            $fileAsset = $db->table('file_assets')->where('id', (int) $lesson['file_id'])->get()->getRowArray();
        }

        return view('main/workspace/pages/belajar', [
            'pageTitle'      => $lesson['title'] . ' | ' . ($state['class']['name'] ?? 'Learning Room'),
            'hideSidebar'    => true,
            'breadcrumbTail' => [
                ['label' => 'Kelas Saya', 'url' => route_to('workspace.participant.classes')],
                ['label' => $state['class']['name'] ?? 'Kelas', 'url' => route_to('workspace.participant.class.detail', (string) $classIdInt)],
                ['label' => 'Belajar', 'url' => route_to('workspace.participant.study', (string) $classIdInt)],
                ['label' => $lesson['title']],
            ],
            'state'          => $state,
            'activeType'     => 'lesson',
            'activeItem'     => $lesson,
            'fileAsset'      => $fileAsset,
            'prevLesson'     => $prevLesson,
            'nextLesson'     => $nextLesson,
            'classContext'   => $state['class'],
            'trainers'       => $state['trainers'],
            'enrollment'     => $state['enrollment'],
            'modules'        => $state['modules'],
            'progressInfo'   => [
                'total'     => $state['all_lessons_count'],
                'completed' => $state['completed_lessons_count'],
                'percent'   => $state['overall_percent'],
            ],
        ]);
    }

    public function progress(string $classId)
    {
        $this->userId();
        $items = db_connect()->table('learning_progress lp')
            ->select('lessons.title, lp.status, lp.progress_percent')
            ->join('lessons', 'lessons.id = lp.lesson_id')
            ->join('enrollments e', 'e.id = lp.enrollment_id')
            ->where(['e.user_id' => session()->get('user_id'), 'e.class_id' => $classId])
            ->orderBy('lessons.sort_order')->get()->getResultArray();

        return $this->learningPage('Progress Belajar', 'Kemajuan lesson pada kelas yang Anda ikuti.', array_map(
            static fn(array $item): string => ($item['title'] ?? '-') . ' · ' . ($item['status'] ?? '-') . ' · ' . ($item['progress_percent'] ?? 0) . '%',
            $items
        ));
    }

    public function preTest(string $classId)
    {
        $this->userId();
        $quiz = db_connect()->table('quizzes')
            ->where(['class_id' => (int) $classId, 'type' => 'pre_test', 'status' => 'published'])
            ->get()->getRowArray();
        if ($quiz) {
            return redirect()->to(route_to('workspace.participant.quiz.take', (string) $quiz['id']));
        }
        return redirect()->to(route_to('workspace.participant.study', $classId))
            ->with('info', 'Kelas ini tidak memiliki Pre-Test.');
    }

    public function quiz(string $classId)
    {
        return redirect()->to(route_to('workspace.participant.study', $classId));
    }

    public function postTest(string $classId)
    {
        $this->userId();
        $quiz = db_connect()->table('quizzes')
            ->where(['class_id' => (int) $classId, 'type' => 'post_test', 'status' => 'published'])
            ->get()->getRowArray();
        if ($quiz) {
            return redirect()->to(route_to('workspace.participant.quiz.take', (string) $quiz['id']));
        }
        return redirect()->to(route_to('workspace.participant.study', $classId))
            ->with('info', 'Kelas ini tidak memiliki Post-Test.');
    }

    public function preTestResult(string $classId)
    {
        return $this->preTest($classId);
    }

    public function quizResult(string $classId)
    {
        return $this->quiz($classId);
    }

    public function postTestResult(string $classId)
    {
        return $this->postTest($classId);
    }

    public function assignments(string $classId)
    {
        $userId = $this->userId();
        $classIdInt = (int) $classId;
        $db = db_connect();

        $state = $this->resolveClassLearningState($classIdInt, $userId);
        $enrollment = $state['enrollment'] ?? $db->table('enrollments')->where(['class_id' => $classIdInt, 'user_id' => $userId])->get()->getRowArray();
        $assignments = $db->table('assignments')->where('class_id', $classIdInt)->where('status', 'published')->orderBy('due_at', 'ASC')->get()->getResultArray();

        $assignmentsList = [];
        $activeCount = 0;
        $gradedCount = 0;
        $lockedCount = 0;

        foreach ($assignments as $asg) {
            $aid = (int) $asg['id'];
            $sub = null;
            $bestSub = null;
            if ($enrollment) {
                $allSubs = $db->table('assignment_submissions')
                    ->where(['assignment_id' => $aid, 'enrollment_id' => $enrollment['id']])
                    ->orderBy('attempt_number', 'ASC')
                    ->get()->getResultArray();
                if (! empty($allSubs)) {
                    $sub = end($allSubs); // latest submission
                    foreach ($allSubs as $sRow) {
                        if ($sRow['score'] !== null) {
                            if ($bestSub === null || (float) $sRow['score'] > (float) $bestSub['score']) {
                                $bestSub = $sRow;
                            }
                        }
                    }
                }
            }

            $status = $sub['status'] ?? 'not_submitted';
            $label = match ($status) {
                'graded'            => 'Telah Dinilai',
                'submitted'         => 'Telah Dikumpulkan',
                'revision_required' => 'Perlu Revisi',
                'in_review'         => 'Sedang Diperiksa',
                default             => 'Belum Mengumpulkan',
            };

            // Check lock status based on learning progress
            $isUnlocked = true;
            $lockReason = '';

            if ($state) {
                if ($state['enrollmentStatus'] !== 'active' && $state['enrollmentStatus'] !== 'completed') {
                    $isUnlocked = false;
                    $lockReason = 'Pendaftaran kelas belum aktif.';
                } elseif ($state['stateCode'] === 'pre_test_required') {
                    $isUnlocked = false;
                    $lockReason = 'Wajib menyelesaikan Pre-Test kelas terlebih dahulu.';
                } else {
                    $foundMod = null;
                    foreach ($state['modules'] as $mod) {
                        if (! empty($mod['assignment']) && (int) $mod['assignment']['id'] === $aid) {
                            $foundMod = $mod;
                            break;
                        }
                    }
                    if ($foundMod !== null) {
                        $isUnlocked = (bool) $foundMod['assignment']['is_unlocked'];
                        if (! $isUnlocked) {
                            if (! $foundMod['is_unlocked']) {
                                $lockReason = 'Selesaikan modul sebelumnya terlebih dahulu.';
                            } else {
                                $lockReason = 'Selesaikan materi pada modul ini terlebih dahulu.';
                            }
                        }
                    }
                }
            }

            if ($status === 'graded') {
                $gradedCount++;
            } elseif (! $isUnlocked) {
                $lockedCount++;
            } else {
                $activeCount++;
            }

            $asg['class_name'] = $state['class']['name'] ?? '';
            $asg['submission_status'] = $status;
            $asg['submission_status_label'] = $label;
            $asg['score'] = $bestSub['score'] ?? ($sub['score'] ?? null);
            $asg['is_unlocked'] = $isUnlocked;
            $asg['lock_reason'] = $lockReason;
            $asg['study_url'] = route_to('workspace.participant.study', (string) $classIdInt);
            $asg['submit_url'] = site_url('workspace/peserta/kelas/' . $classIdInt . '/tugas/kirim?assignment_id=' . $aid);
            $assignmentsList[] = $asg;
        }

        return view('main/workspace/pages/tugas', [
            'pageTitle'       => 'Tugas Kelas',
            'assignmentsList' => $assignmentsList,
            'sectionContent'  => [
                'eyebrow'     => 'Aktivitas Belajar',
                'title'       => 'Tugas Kelas',
                'description' => 'Daftar penugasan dan status pengumpulan untuk kelas ini mengikuti alur kurikulum.',
                'cards'       => [
                    ['title' => 'Tugas Terbuka', 'value' => sprintf('%02d', $activeCount), 'meta' => 'siap dikerjakan/direvisi'],
                    ['title' => 'Terkunci', 'value' => sprintf('%02d', $lockedCount), 'meta' => 'mengikuti progress modul'],
                    ['title' => 'Telah Dinilai', 'value' => sprintf('%02d', $gradedCount), 'meta' => 'tugas selesai dinilai'],
                ],
                'items'       => [],
            ],
        ]);
    }

    public function allAssignments()
    {
        $userId = $this->userId();
        $db = db_connect();

        $assignments = $db->table('assignments a')
            ->select('a.*, lc.name AS class_name, lc.code AS class_code, e.id AS enrollment_id')
            ->join('learning_classes lc', 'lc.id = a.class_id')
            ->join('enrollments e', 'e.class_id = lc.id AND e.user_id = ' . (int) $userId)
            ->where('a.status', 'published')
            ->orderBy('a.due_at', 'ASC')
            ->get()->getResultArray();

        $asgClassIds = array_values(array_unique(array_map(static fn($a): int => (int) ($a['class_id'] ?? 0), $assignments)));
        $prefetchedMap = $this->prefetchClassLearningData($asgClassIds, $userId);

        $classStates = [];
        foreach ($asgClassIds as $cid) {
            $classStates[$cid] = $this->resolveClassLearningState($cid, $userId, $prefetchedMap[$cid] ?? null);
        }

        $assignmentsList = [];
        $activeCount = 0;
        $gradedCount = 0;
        $lockedCount = 0;
        foreach ($assignments as $asg) {
            $cid = (int) $asg['class_id'];
            $aid = (int) $asg['id'];
            $state = $classStates[$cid] ?? null;

            $asgSubs = $prefetchedMap[$cid]['assignmentSubmissionsByAsgId'][$aid] ?? [];
            $sub = ! empty($asgSubs) ? $asgSubs[count($asgSubs) - 1] : null;

            $status = $sub['status'] ?? 'not_submitted';
            $label = match ($status) {
                'graded'            => 'Telah Dinilai',
                'submitted'         => 'Telah Dikumpulkan',
                'revision_required' => 'Perlu Revisi',
                'in_review'         => 'Sedang Diperiksa',
                default             => 'Belum Mengumpulkan',
            };

            // Check lock status based on learning progress
            $isUnlocked = true;
            $lockReason = '';

            if ($state) {
                if ($state['enrollmentStatus'] !== 'active' && $state['enrollmentStatus'] !== 'completed') {
                    $isUnlocked = false;
                    $lockReason = 'Pendaftaran kelas belum aktif.';
                } elseif ($state['stateCode'] === 'pre_test_required') {
                    $isUnlocked = false;
                    $lockReason = 'Wajib menyelesaikan Pre-Test kelas terlebih dahulu.';
                } else {
                    $foundMod = null;
                    foreach ($state['modules'] as $mod) {
                        if (! empty($mod['assignment']) && (int) $mod['assignment']['id'] === $aid) {
                            $foundMod = $mod;
                            break;
                        }
                    }
                    if ($foundMod !== null) {
                        $isUnlocked = (bool) $foundMod['assignment']['is_unlocked'];
                        if (! $isUnlocked) {
                            if (! $foundMod['is_unlocked']) {
                                $lockReason = 'Selesaikan modul sebelumnya terlebih dahulu.';
                            } else {
                                $lockReason = 'Selesaikan materi pada modul ini terlebih dahulu.';
                            }
                        }
                    }
                }
            }

            if ($status === 'graded') {
                $gradedCount++;
            } elseif (! $isUnlocked) {
                $lockedCount++;
            } else {
                $activeCount++;
            }

            $asg['submission_status'] = $status;
            $asg['submission_status_label'] = $label;
            $asg['score'] = $sub['score'] ?? null;
            $asg['is_unlocked'] = $isUnlocked;
            $asg['lock_reason'] = $lockReason;
            $asg['study_url'] = route_to('workspace.participant.study', (string) $cid);
            $asg['submit_url'] = site_url('workspace/peserta/kelas/' . $cid . '/tugas/kirim?assignment_id=' . $aid);
            $assignmentsList[] = $asg;
        }

        return view('main/workspace/pages/tugas', [
            'pageTitle'       => 'Tugas Saya',
            'assignmentsList' => $assignmentsList,
            'sectionContent'  => [
                'eyebrow'     => 'Aktivitas Belajar',
                'title'       => 'Tugas Saya',
                'description' => 'Daftar seluruh tugas dari kelas pembelajaran Anda yang terbuka mengikuti alur kurikulum.',
                'cards'       => [
                    ['title' => 'Tugas Terbuka', 'value' => sprintf('%02d', $activeCount), 'meta' => 'siap dikerjakan/direvisi'],
                    ['title' => 'Terkunci', 'value' => sprintf('%02d', $lockedCount), 'meta' => 'mengikuti progress modul'],
                    ['title' => 'Telah Dinilai', 'value' => sprintf('%02d', $gradedCount), 'meta' => 'tugas selesai dinilai'],
                ],
                'items'       => [],
            ],
        ]);
    }

    public function allAssessments()
    {
        $userId = $this->userId();
        $db = db_connect();

        $quizzes = $db->table('quizzes q')
            ->select('q.*, lc.name AS class_name, lc.code AS class_code, e.id AS enrollment_id')
            ->join('learning_classes lc', 'lc.id = q.class_id')
            ->join('enrollments e', 'e.class_id = lc.id AND e.user_id = ' . (int) $userId)
            ->where('q.status', 'published')
            ->orderBy('q.type', 'ASC')
            ->orderBy('q.id', 'ASC')
            ->get()->getResultArray();

        $qzClassIds = array_values(array_unique(array_map(static fn($q): int => (int) ($q['class_id'] ?? 0), $quizzes)));
        $prefetchedMap = $this->prefetchClassLearningData($qzClassIds, $userId);

        $classStates = [];
        foreach ($qzClassIds as $cid) {
            $classStates[$cid] = $this->resolveClassLearningState($cid, $userId, $prefetchedMap[$cid] ?? null);
        }

        $assessmentsList = [];
        $completedCount = 0;
        $pendingCount = 0;
        $lockedCount = 0;
        foreach ($quizzes as $quiz) {
            $cid = (int) $quiz['class_id'];
            $qid = (int) $quiz['id'];
            $qType = (string) $quiz['type'];
            $state = $classStates[$cid] ?? null;

            $qAttempts = $prefetchedMap[$cid]['allQuizAttemptsByQuizId'][$qid] ?? [];
            $attempt = ! empty($qAttempts) ? $qAttempts[0] : null;

            $status = $attempt['status'] ?? 'not_started';
            $isCompleted = in_array($status, ['submitted', 'graded', 'passed', 'completed'], true);

            // Compute lock status based on learning progress
            $isUnlocked = true;
            $lockReason = '';

            if ($state) {
                if ($state['enrollmentStatus'] !== 'active' && $state['enrollmentStatus'] !== 'completed') {
                    $isUnlocked = false;
                    $lockReason = 'Pendaftaran kelas belum aktif.';
                } elseif ($qType === 'pre_test') {
                    $isUnlocked = true;
                } elseif ($state['stateCode'] === 'pre_test_required') {
                    $isUnlocked = false;
                    $lockReason = 'Wajib menyelesaikan Pre-Test kelas terlebih dahulu.';
                } elseif ($qType === 'post_test') {
                    $allModulesDone = true;
                    foreach ($state['modules'] as $mod) {
                        if (! $mod['is_completed']) {
                            $allModulesDone = false;
                            break;
                        }
                    }
                    $isUnlocked = $allModulesDone || $state['enrollmentStatus'] === 'completed';
                    if (! $isUnlocked) {
                        $lockReason = 'Selesaikan seluruh modul pembelajaran untuk membuka Post-Test.';
                    }
                } else { // lesson_quiz
                    $foundMod = null;
                    foreach ($state['modules'] as $mod) {
                        if (! empty($mod['quiz']) && (int) $mod['quiz']['id'] === $qid) {
                            $foundMod = $mod;
                            break;
                        }
                    }
                    if ($foundMod !== null) {
                        $isUnlocked = (bool) $foundMod['quiz']['is_unlocked'];
                        if (! $isUnlocked) {
                            if (! $foundMod['is_unlocked']) {
                                $lockReason = 'Selesaikan modul sebelumnya terlebih dahulu.';
                            } else {
                                $lockReason = 'Selesaikan seluruh materi pada modul ini untuk membuka kuis.';
                            }
                        }
                    }
                }
            }

            if ($isCompleted) {
                $completedCount++;
            } elseif (! $isUnlocked) {
                $lockedCount++;
            } else {
                $pendingCount++;
            }

            $quiz['attempt_status'] = $status;
            $quiz['score'] = $attempt['score'] ?? null;
            $quiz['attempt_id'] = $attempt['id'] ?? null;
            $quiz['is_unlocked'] = $isUnlocked;
            $quiz['is_completed'] = $isCompleted;
            $quiz['lock_reason'] = $lockReason;
            $quiz['study_url'] = route_to('workspace.participant.study', (string) $cid);
            $quiz['take_url'] = route_to('workspace.participant.quiz.take', (string) $qid);
            $assessmentsList[] = $quiz;
        }

        return view('main/workspace/pages/assessment', [
            'pageTitle'        => 'Assessment Saya',
            'assessmentsList'  => $assessmentsList,
            'summary'          => [
                'total'     => count($assessmentsList),
                'completed' => $completedCount,
                'pending'   => $pendingCount,
                'locked'    => $lockedCount,
            ],
            'sectionContent'   => [
                'eyebrow'     => 'Evaluasi Pembelajaran',
                'title'       => 'Assessment Saya',
                'description' => 'Pre-test, Quiz modul, dan Post-test yang terbuka secara bertahap mengikuti kemajuan belajar Anda.',
                'cards'       => [
                    ['title' => 'Siap Dikerjakan', 'value' => sprintf('%02d', $pendingCount), 'meta' => 'terbuka & aktif'],
                    ['title' => 'Terkunci', 'value' => sprintf('%02d', $lockedCount), 'meta' => 'mengikuti alur modul'],
                    ['title' => 'Selesai Dikerjakan', 'value' => sprintf('%02d', $completedCount), 'meta' => 'telah diselesaikan'],
                ],
            ],
        ]);
    }

    private function isTrainerEventContext(): bool
    {
        $uri = ltrim(preg_replace('#^index\.php/?#', '', trim(uri_string(), '/')) ?? '', '/');
        if (str_starts_with($uri, 'workspace/trainer')) {
            return true;
        }
        $referer = (string) $this->request->getHeaderLine('Referer');
        return str_contains($referer, '/workspace/trainer/');
    }

    private function eventDetailRedirectUrl(array $event): string
    {
        $key = (string) ($event['slug'] ?: $event['id']);
        return route_to($this->isTrainerEventContext() ? 'workspace.trainer.event.detail' : 'workspace.participant.event.detail', $key);
    }

    public function myEvents()
    {
        $userId = $this->userId();
        $db = db_connect();

        $events = $db->table('event_registrations er')
            ->select('
                er.id AS registration_id,
                er.status AS registration_status,
                er.invitation_status,
                er.registered_at,
                e.id AS event_id,
                e.title,
                e.slug,
                e.type,
                e.event_category,
                e.meeting_access_type,
                e.organizer_name,
                e.mode,
                e.status AS event_status,
                e.start_at,
                e.end_at,
                e.location,
                e.meeting_url,
                e.cover_file_id,
                e.certificate_enabled,
                e.attendance_code,
                e.attendance_open_at,
                e.attendance_close_at,
                e.cancellation_reason,
                e.summary,
                e.created_at AS event_created_at,
                fa.path AS cover_path,
                u.name AS creator_name,
                a.id AS attendance_id,
                a.status AS attendance_status,
                a.recorded_at AS attendance_recorded_at,
                c.id AS certificate_id,
                c.certificate_number,
                c.status AS certificate_status
            ')
            ->join('events e', 'e.id = er.event_id')
            ->join('file_assets fa', 'fa.id = e.cover_file_id AND fa.deleted_at IS NULL', 'left')
            ->join('users u', 'u.id = e.created_by', 'left')
            ->join('attendances a', 'a.event_registration_id = er.id', 'left')
            ->join('certificates c', 'c.source_type = \'event_registration\' AND c.source_id = er.id AND c.status = \'issued\'', 'left')
            ->where('er.user_id', $userId)
            ->where('e.deleted_at IS NULL')
            ->orderBy('COALESCE(e.start_at, e.created_at, er.registered_at)', 'DESC', false)
            ->orderBy('e.id', 'DESC')
            ->get()->getResultArray();

        $now = time();
        $activeEvents = [];
        $historyEvents = [];
        $pendingEvents = [];
        $attendanceEvents = [];
        $openAttendanceEvents = [];
        $certificateEvents = [];
        $pendingApprovalCount = 0;
        $assessmentSvcForMy = new \App\Services\EventAssessmentService();
        $selfPacedMap = $assessmentSvcForMy->resolveSelfPacedActiveMap($events);
        $platformMap  = $assessmentSvcForMy->resolveMeetingPlatformMap($events);

        foreach ($events as &$ev) {
            $startAt = ! empty($ev['start_at']) ? strtotime($ev['start_at']) : $now;
            $endAt = ! empty($ev['end_at']) ? strtotime($ev['end_at']) : ($startAt + 3600);
            $attOpenAt = ! empty($ev['attendance_open_at']) ? strtotime((string) $ev['attendance_open_at']) : null;
            $attCloseAt = ! empty($ev['attendance_close_at']) ? strtotime((string) $ev['attendance_close_at']) : null;

            $regStatus = strtolower((string) ($ev['registration_status'] ?? 'registered'));
            $isApproved = in_array($regStatus, ['registered', 'confirmed', 'attended', 'present', 'completed', 'promoted'], true);
            $isPendingApproval = in_array($regStatus, ['waitlisted', 'waitlist', 'waiting', 'pending'], true);

            $evStatusLower    = strtolower((string) ($ev['event_status'] ?? ''));
            $isEventCancelled = ($evStatusLower === 'cancelled');
            $isEventBlocked   = in_array($evStatusLower, ['cancelled', 'draft', 'archived'], true);
            $hasAttended      = (! empty($ev['attendance_status']) && in_array(strtolower($ev['attendance_status']), ['present', 'hadir'], true));
            $isFinished       = ($evStatusLower === 'finished' || $endAt < $now);
            $isOngoing        = (! $isEventCancelled && ! $isFinished && $startAt <= $now && $endAt >= $now);
            $isUpcoming       = (! $isEventCancelled && ! $isFinished && ! $isOngoing);
            $isSelfPacedActive = (! $isEventBlocked && ! empty($selfPacedMap[(int) ($ev['event_id'] ?? 0)]));

            $hasAttCode       = trim((string) ($ev['attendance_code'] ?? '')) !== '';
            $isPresensiActive = (! $isEventBlocked && $hasAttCode && $attOpenAt !== null && $attOpenAt <= $now && ($attCloseAt === null || $attCloseAt > $now));
            $isPresensiClosed = ($isEventCancelled || ($closeAt = $attCloseAt) !== null && $closeAt <= $now);

            $coverUrl = null;
            if (! empty($ev['cover_path'])) {
                $rel = ltrim((string) $ev['cover_path'], '/');
                if (is_file(rtrim(FCPATH, '/\\') . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel))) {
                    $coverUrl = base_url($rel);
                }
            }
            if ($coverUrl === null && ! empty($ev['cover_file_id'])) {
                $coverUrl = site_url('file/' . (int) $ev['cover_file_id']);
            } elseif ($coverUrl === null && ! empty($ev['cover_path'])) {
                $coverUrl = str_starts_with((string) $ev['cover_path'], 'http') ? $ev['cover_path'] : base_url($ev['cover_path']);
            }
            $ev['cover_url'] = $coverUrl;

            $ev['is_approved'] = $isApproved;
            $ev['is_pending_approval'] = $isPendingApproval;
            $ev['is_event_cancelled'] = $isEventCancelled;
            $ev['is_self_paced_active'] = $isSelfPacedActive;
            $ev['has_attended'] = $hasAttended;
            $ev['is_finished'] = $isFinished;
            $ev['is_ongoing'] = $isOngoing;
            $ev['is_upcoming'] = $isUpcoming;
            $ev['is_presensi_active'] = (! $isEventCancelled && $isPresensiActive);
            $ev['is_presensi_closed'] = $isPresensiClosed;
            $pm = $platformMap[(int) ($ev['event_id'] ?? 0)] ?? null;
            $ev['platform_label'] = (string) ($pm['label'] ?? 'Platform Online');
            $ev['platform_noun']  = (string) ($pm['noun'] ?? 'Daring via Platform Online');

            $isCancelledOrRejected   = in_array($regStatus, ['cancelled', 'rejected', 'no_show'], true);
            $hasPendingSelfPaced     = ($isApproved && ! $isEventCancelled && ! $isCancelledOrRejected && $isSelfPacedActive && ! empty($ev['certificate_enabled']) && empty($ev['certificate_id']));
            $hasOpenLateAttendance   = ($isApproved && ! $isEventCancelled && ! $isCancelledOrRejected && $isPresensiActive && ! $hasAttended);

            if ($isPendingApproval && ! $isEventCancelled && ! $isFinished) {
                $pendingApprovalCount++;
                $pendingEvents[] = $ev;
            }
            if (($isFinished && ! $hasPendingSelfPaced && ! $hasOpenLateAttendance) || $isEventCancelled || $isCancelledOrRejected) {
                $historyEvents[] = $ev;
            } else {
                $activeEvents[] = $ev;
            }

            if ($isApproved && ! $isEventCancelled && $isPresensiActive && ! $hasAttended) {
                $openAttendanceEvents[] = $ev;
            }

            if ($hasAttended) {
                $attendanceEvents[] = $ev;
            }

            if (! empty($ev['certificate_status']) && $ev['certificate_status'] === 'issued') {
                $certificateEvents[] = $ev;
            }
        }
        unset($ev);

        $registeredEvIds = array_values(array_filter(array_map(static fn($e) => (int) ($e['event_id'] ?? 0), $events)));
        $invitedPendingMeetings = [];
        if ($db->tableExists('meeting_invitations')) {
            $asnRow = $db->table('asn_profiles')->select('organization_unit_id')->where('user_id', $userId)->get()->getRowArray();
            $opdId  = (int) ($asnRow['organization_unit_id'] ?? 0);
            $nowStrInv   = date('Y-m-d H:i:s');
            $pastGrace   = date('Y-m-d H:i:s', strtotime('-12 hours'));
            $invQ        = $db->table('events e')
                ->select('e.*, MAX(mi.target_type) AS invited_via, MAX(mi.role_label) AS role_label')
                ->join('meeting_invitations mi', 'mi.event_id = e.id', 'inner')
                ->where('e.deleted_at IS NULL')
                ->whereNotIn('e.status', ['draft', 'cancelled', 'archived'])
                ->groupStart()
                    ->where('e.status !=', 'finished')
                    ->orGroupStart()
                        ->where('e.registration_close_at IS NOT NULL', null, false)
                        ->where('e.registration_close_at >=', $nowStrInv)
                    ->groupEnd()
                ->groupEnd()
                ->groupStart()
                    ->where('e.end_at IS NULL', null, false)
                    ->orWhere('e.end_at >=', $pastGrace)
                    ->orGroupStart()
                        ->where('e.registration_close_at IS NOT NULL', null, false)
                        ->where('e.registration_close_at >=', $nowStrInv)
                    ->groupEnd()
                ->groupEnd()
                ->groupStart()
                    ->groupStart()->where('mi.target_type', 'user')->where('mi.user_id', $userId)->groupEnd();
            if ($opdId > 0) {
                $invQ->orGroupStart()->where('mi.target_type', 'opd')->where('mi.organization_unit_id', $opdId)->groupEnd();
            }
            $invQ->groupEnd()->orderBy('e.start_at', 'DESC')->groupBy('e.id');
            if ($registeredEvIds !== []) {
                $invQ->whereNotIn('e.id', $registeredEvIds);
            }
            $invitedPendingMeetings = $invQ->get()->getResultArray();
        }

        return view('main/workspace/pages/event_saya', [
            'pageTitle'             => 'Event Saya',
            'breadcrumbTail'        => [['label' => 'Event Saya']],
            'events'                => $events,
            'invitedPendingMeetings'=> $invitedPendingMeetings,
            'activeEvents'          => $activeEvents,
            'historyEvents'         => $historyEvents,
            'pendingEvents'         => $pendingEvents,
            'attendanceEvents'      => $attendanceEvents,
            'openAttendanceEvents'  => $openAttendanceEvents,
            'certificateEvents'     => $certificateEvents,
            'summary'            => [
                'total'            => count($events),
                'active'           => count($activeEvents),
                'pending_approval' => $pendingApprovalCount,
                'history'          => count($historyEvents),
                'attended'         => count($attendanceEvents),
                'certificates'     => count($certificateEvents),
            ],
            'sectionContent'     => [
                'eyebrow'     => 'Kegiatan & Pelatihan',
                'title'       => 'Event & Agenda Saya',
                'description' => 'Daftar seminar, workshop, webinar, dan bimbingan teknis yang Anda ikuti (Peserta & Trainer).',
                'cards'       => [
                    ['title' => 'Total Terdaftar', 'value' => sprintf('%02d', count($events)), 'meta' => 'event terdaftar'],
                    ['title' => 'Event Aktif', 'value' => sprintf('%02d', count($activeEvents)), 'meta' => 'siap diikuti'],
                    ['title' => 'Menunggu Approval', 'value' => sprintf('%02d', $pendingApprovalCount), 'meta' => 'menunggu konfirmasi panitia'],
                    ['title' => 'Sertifikat Terbit', 'value' => sprintf('%02d', count($certificateEvents)), 'meta' => 'sertifikat resmi'],
                ],
            ],
        ]);
    }

    public function eventDetail(string $idOrSlug)
    {
        $userId = $this->userId();
        $db = db_connect();

        $query = $db->table('events e')
            ->select('e.*, fa.path AS cover_path, u.name AS creator_name, u.email AS creator_email')
            ->join('file_assets fa', 'fa.id = e.cover_file_id AND fa.deleted_at IS NULL', 'left')
            ->join('users u', 'u.id = e.created_by', 'left')
            ->where('e.deleted_at IS NULL');

        if (is_numeric($idOrSlug)) {
            $query->where('e.id', (int) $idOrSlug);
        } else {
            $query->where('e.slug', $idOrSlug);
        }

        $event = $query->get()->getRowArray();
        if (! $event) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
        }

        $eventId = (int) $event['id'];

        // Get participant registration
        $registration = $db->table('event_registrations')
            ->where(['event_id' => $eventId, 'user_id' => $userId])
            ->get()->getRowArray();

        if (! $registration) {
            return redirect()->to(site_url('event/' . ($event['slug'] ?: $event['id'])))
                ->with('info', 'Anda belum terdaftar pada event ini. Silakan mendaftar terlebih dahulu.');
        }

        // Get attendance
        $attendance = $db->table('attendances')
            ->where('event_registration_id', (int) $registration['id'])
            ->get()->getRowArray();

        // Get certificate (issued)
        $certificate = $db->table('certificates')
            ->where('source_type', 'event_registration')
            ->where('source_id', (int) $registration['id'])
            ->where('status', 'issued')
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        // Presensi states
        $now = time();
        $openAt = ! empty($event['attendance_open_at']) ? strtotime((string) $event['attendance_open_at']) : null;
        $closeAt = ! empty($event['attendance_close_at']) ? strtotime((string) $event['attendance_close_at']) : null;

        $evStatusLower    = strtolower((string) ($event['status'] ?? ''));
        $isEventCancelled = ($evStatusLower === 'cancelled');
        $isEventBlocked   = in_array($evStatusLower, ['cancelled', 'draft', 'archived'], true);
        $hasAttCode       = trim((string) ($event['attendance_code'] ?? '')) !== '';
        $isPresensiActive = (! $isEventBlocked && $hasAttCode && $openAt !== null && $openAt <= $now && ($closeAt === null || $closeAt > $now));
        $isPresensiClosed = ($isEventCancelled || ($closeAt !== null && $closeAt <= $now));
        $isPresensiNotOpenYet = (! $isEventCancelled && ($openAt === null || $openAt > $now));

        $hasAttended = ($attendance && in_array(strtolower($attendance['status']), ['present', 'hadir'], true));

        // Event schedule state
        $startAt = ! empty($event['start_at']) ? strtotime($event['start_at']) : $now;
        $endAt = ! empty($event['end_at']) ? strtotime($event['end_at']) : ($startAt + 3600);

        $eventState = 'upcoming'; // Belum Dimulai
        if ($isEventCancelled) {
            $eventState = 'cancelled';
        } elseif ($event['status'] === 'finished' || $endAt < $now) {
            $eventState = 'finished'; // Selesai
        } elseif ($startAt <= $now && $endAt >= $now) {
            $eventState = 'ongoing'; // Berlangsung
        }

        $assessmentSvc = new \App\Services\EventAssessmentService();
        $materials = $assessmentSvc->getMaterials($eventId);
        $assessmentConfig = $assessmentSvc->getAssessmentConfig($eventId);
        $meetingPlatform = \App\Services\EventAssessmentService::resolveMeetingPlatformMeta($assessmentConfig, $event['meeting_url'] ?? null);
        $preTestAttempt = $assessmentSvc->getUserAttempt($eventId, $userId, 'pre_test');
        $postTestAttempt = $assessmentSvc->getUserAttempt($eventId, $userId, 'post_test');
        $selfPacedProgress = $assessmentSvc->getSelfPacedProgress($eventId, $userId, (int) $registration['id'], $eventState === 'finished');

        $regStatusLower = strtolower((string) ($registration['status'] ?? 'registered'));
        $isRegistrationApproved = in_array($regStatusLower, \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW, true);
        $rundownItems = (new \App\Services\EventRundownService())->getRundown($eventId, $event);
        $backRoute = $this->isTrainerEventContext() ? 'workspace.trainer.events' : 'workspace.participant.events';

        $isMeeting       = \App\Services\Communication\MeetingService::isMeeting($event);
        $meetingPolls    = [];
        $meetingMinutes  = [];
        $meetingDocs     = [];
        $meetingRtlItems = [];
        $userOpdId       = 0;
        if ($isMeeting) {
            $meetingSvc = new \App\Services\Communication\MeetingService($db);
            if ($isRegistrationApproved && ! in_array($evStatusLower, ['draft', 'archived'], true)) {
                $meetingPolls    = $meetingSvc->listPollsWithResults($eventId, $userId, false);
                $meetingMinutes  = $meetingSvc->getMinutes($eventId, $event);
                $meetingDocs     = $meetingSvc->listMeetingDocumentation($eventId);
                $meetingRtlItems = $meetingSvc->listActionItems($eventId);
            }
            $asnRow    = $db->table('asn_profiles')->select('organization_unit_id')->where('user_id', $userId)->get()->getRowArray();
            $userOpdId = (int) ($asnRow['organization_unit_id'] ?? 0);
        }

        return view('main/workspace/pages/detail_event', [
            'pageTitle'              => $event['title'] . ' | Event Saya',
            'breadcrumbTail'         => [
                ['label' => 'Event Saya', 'url' => route_to($backRoute)],
                ['label' => $event['title']],
            ],
            'event'                  => $event,
            'isMeeting'              => $isMeeting,
            'meetingPolls'           => $meetingPolls,
            'meetingMinutes'         => $meetingMinutes,
            'meetingDocs'            => $meetingDocs,
            'meetingRtlItems'        => $meetingRtlItems,
            'userOpdId'              => $userOpdId,
            'registration'           => $registration,
            'isRegistrationApproved' => $isRegistrationApproved,
            'attendance'             => $attendance,
            'certificate'            => $certificate,
            'hasAttended'            => $hasAttended,
            'isPresensiActive'       => $isPresensiActive,
            'isPresensiClosed'       => $isPresensiClosed,
            'isPresensiNotOpenYet'   => $isPresensiNotOpenYet,
            'eventState'             => $eventState,
            'materials'              => $materials,
            'assessmentConfig'       => $assessmentConfig,
            'meetingPlatform'        => $meetingPlatform,
            'preTestAttempt'         => $preTestAttempt,
            'postTestAttempt'        => $postTestAttempt,
            'selfPacedProgress'      => $selfPacedProgress,
            'rundownItems'           => $rundownItems,
        ]);
    }

    public function voteMeetingPoll(string $idOrSlug)
    {
        $userId = $this->userId();
        $db     = db_connect();
        $q      = $db->table('events')->where('deleted_at IS NULL');
        if (is_numeric($idOrSlug)) {
            $q->where('id', (int) $idOrSlug);
        } else {
            $q->where('slug', $idOrSlug);
        }
        $event = $q->get()->getRowArray();
        if (! $event) {
            return redirect()->back()->with('error', 'Rapat tidak ditemukan.');
        }
        $eventId = (int) $event['id'];
        $reg     = $db->table('event_registrations')
            ->where(['event_id' => $eventId, 'user_id' => $userId])
            ->whereIn('status', \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW)
            ->get()->getRowArray();
        if (! $reg) {
            return redirect()->back()->with('error', 'Hanya peserta rapat terdaftar yang dapat memberikan suara polling.');
        }

        $pollId  = (int) ($this->request->getPost('poll_id') ?: 0);
        $rawOpts = $this->request->getPost('option_ids');
        if (! is_array($rawOpts)) {
            $single = (int) ($this->request->getPost('option_id') ?: 0);
            $rawOpts = $single > 0 ? [$single] : [];
        }

        try {
            (new \App\Services\Communication\MeetingService($db))->castVote($eventId, $pollId, $userId, $rawOpts);
            return redirect()->to($this->eventDetailRedirectUrl($event) . '?tab=polling')
                ->with('success', 'Pilihan suara polling Anda telah tercatat.');
        } catch (\Throwable $e) {
            return redirect()->to($this->eventDetailRedirectUrl($event) . '?tab=polling')
                ->with('error', $e->getMessage());
        }
    }

    public function submitEventQuiz(string $idOrSlug)
    {
        $userId = $this->userId();
        $db = db_connect();

        $query = $db->table('events')->where('deleted_at IS NULL');
        if (is_numeric($idOrSlug)) {
            $query->where('id', (int) $idOrSlug);
        } else {
            $query->where('slug', $idOrSlug);
        }
        $event = $query->get()->getRowArray();
        $isAjaxRequest = $this->request->isAJAX() || $this->request->getHeaderLine('accept') === 'application/json';
        if (! $event) {
            if ($isAjaxRequest) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Event tidak ditemukan.'])->setStatusCode(404);
            }
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }
        $evStatusLower = strtolower(trim((string) ($event['status'] ?? '')));
        if (in_array($evStatusLower, ['cancelled', 'draft', 'archived'], true)) {
            $blockedMsg = 'Kuis tidak dapat dikerjakan karena kegiatan ini tidak aktif atau telah dibatalkan.';
            if ($isAjaxRequest) {
                return $this->response->setJSON(['status' => 'error', 'message' => $blockedMsg])->setStatusCode(403);
            }
            return redirect()->back()->with('error', $blockedMsg);
        }
        $eventId = (int) $event['id'];

        $registration = $db->table('event_registrations')
            ->where(['event_id' => $eventId, 'user_id' => $userId])
            ->get()->getRowArray();

        if (! $registration) {
            if ($isAjaxRequest) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Anda belum terdaftar pada event ini.'])->setStatusCode(403);
            }
            return redirect()->back()->with('error', 'Anda belum terdaftar pada event ini.');
        }

        if (! in_array(strtolower((string) ($registration['status'] ?? '')), ['registered', 'confirmed', 'attended', 'present', 'completed', 'promoted'], true)) {
            $msg = 'Pendaftaran Anda pada event ini masih berstatus Menunggu Persetujuan (Pending Approval) dari Panitia/Operator.';
            if ($this->request->isAJAX() || $this->request->getHeaderLine('accept') === 'application/json') {
                return $this->response->setJSON(['status' => 'error', 'message' => $msg])->setStatusCode(403);
            }
            return redirect()->back()->with('error', $msg);
        }

        $quizType = (string) $this->request->getPost('quiz_type');
        $answers = (array) $this->request->getPost('answers');

        $assessmentSvc = new \App\Services\EventAssessmentService();
        try {
            $result = $assessmentSvc->submitQuizAttempt($eventId, $userId, (int) $registration['id'], $quizType, $answers);

            if ($this->request->isAJAX() || $this->request->getHeaderLine('accept') === 'application/json') {
                return $this->response->setJSON(['status' => 'success', 'data' => $result]);
            }

            $label = $quizType === 'pre_test' ? 'Pre-Test' : 'Post-Test';
            return redirect()->to($this->eventDetailRedirectUrl($event))
                ->with('success', $label . ' berhasil diselesaikan! Skor Anda: ' . $result['score'] . ' / 100.')
                ->with('quiz_result', $result);
        } catch (\Throwable $e) {
            if ($this->request->isAJAX() || $this->request->getHeaderLine('accept') === 'application/json') {
                return $this->response->setJSON(['status' => 'error', 'message' => $e->getMessage()])->setStatusCode(400);
            }
            return redirect()->back()->with('error', 'Gagal memproses kuis: ' . $e->getMessage());
        }
    }

    public function downloadEventMaterial(string $idOrSlug, string $fileId)
    {
        $userId = $this->userId();
        $db = db_connect();

        $query = $db->table('events')->where('deleted_at IS NULL');
        if (is_numeric($idOrSlug)) {
            $query->where('id', (int) $idOrSlug);
        } else {
            $query->where('slug', $idOrSlug);
        }
        $event = $query->get()->getRowArray();
        if (! $event) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Event tidak ditemukan.');
        }
        $eventId = (int) $event['id'];

        // Otorisasi: verifikasi peserta/trainer terdaftar sah & disetujui pada event (kecuali peran pengelola event)
        $userRoles = (array) session()->get('roles');
        $isStaff   = (new \App\Services\Identity\AuthorizationService())->canAccessWorkspaceModule('events', $userRoles);

        if (! $isStaff) {
            $isApproved = $db->table('event_registrations')
                ->where('event_id', $eventId)
                ->where('user_id', $userId)
                ->whereIn('status', ['registered', 'confirmed', 'attended', 'present', 'completed', 'promoted'])
                ->countAllResults() > 0;

            if (! $isApproved) {
                return redirect()->to($this->eventDetailRedirectUrl($event))
                    ->with('error', 'Pendaftaran Anda harus berstatus Disetujui (Approved) oleh Admin Event untuk mengunduh materi event.');
            }
        }

        $file = $db->table('file_assets')
            ->where('id', (int) $fileId)
            ->where('resource_type', 'event_material')
            ->where('resource_id', $eventId)
            ->where('deleted_at IS NULL')
            ->get()->getRowArray();

        if (! $file) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('File materi tidak ditemukan.');
        }

        // Cegah Path Traversal: verifikasi direktori sah (WRITEPATH atau FCPATH uploads)
        $cleanRel = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $file['path']), DIRECTORY_SEPARATOR);
        $fullPath = realpath(WRITEPATH . $cleanRel);
        $baseWritable = realpath(WRITEPATH);
        $baseUploads = realpath(FCPATH . 'uploads');

        if (! $fullPath || ! is_file($fullPath)) {
            $altPath = realpath(FCPATH . $cleanRel);
            if ($altPath && is_file($altPath)) {
                $fullPath = $altPath;
            }
        }

        $baseWritablePrefix = $baseWritable ? (rtrim($baseWritable, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) : '';
        $baseUploadsPrefix  = $baseUploads ? (rtrim($baseUploads, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR) : '';
        $isSafeDir = false;
        if ($fullPath && $baseWritablePrefix !== '' && str_starts_with($fullPath, $baseWritablePrefix)) {
            $isSafeDir = true;
        }
        if ($fullPath && $baseUploadsPrefix !== '' && str_starts_with($fullPath, $baseUploadsPrefix)) {
            $isSafeDir = true;
        }

        if (! $fullPath || ! is_file($fullPath) || ! $isSafeDir) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('File materi tidak ada pada disk server.');
        }

        // Cegah Header Injection: sanitasi nama file
        $origName = basename((string) ($file['original_name'] ?: 'materi-event.' . ($file['extension'] ?? 'pdf')));
        $safeName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $origName);
        if ($safeName === '' || $safeName === '.') {
            $safeName = 'materi-event.pdf';
        }

        $detectedMime = @mime_content_type($fullPath) ?: '';
        $mime = trim((string) ($file['mime_type'] ?? ''));
        if ($mime === '' || $mime === 'application/octet-stream') {
            $mime = $detectedMime !== '' ? $detectedMime : 'application/octet-stream';
        }
        $isInlineRequested   = $this->request->getGet('inline') === '1';
        $isPreviewableInline = ($mime === 'application/pdf' || in_array(strtolower($mime), ['image/png', 'image/jpeg', 'image/pjpeg', 'image/webp', 'image/gif'], true));
        $isDownload          = ! ($isInlineRequested && $isPreviewableInline);

        return \App\Libraries\HttpFileStreamer::stream(
            $this->request,
            $this->response,
            $fullPath,
            $mime,
            $safeName,
            $isDownload
        );
    }

    public function claimSelfPacedCertificate(string $idOrSlug)
    {
        $userId = $this->userId();
        $db = db_connect();

        $query = $db->table('events')->where('deleted_at IS NULL');
        if (is_numeric($idOrSlug)) {
            $query->where('id', (int) $idOrSlug);
        } else {
            $query->where('slug', $idOrSlug);
        }
        $event = $query->get()->getRowArray();
        if (! $event) {
            return redirect()->back()->with('error', 'Event tidak ditemukan.');
        }
        $eventId = (int) $event['id'];

        $registration = $db->table('event_registrations')
            ->where(['event_id' => $eventId, 'user_id' => $userId])
            ->get()->getRowArray();

        if (! $registration) {
            return redirect()->back()->with('error', 'Anda belum terdaftar pada event ini.');
        }

        if (in_array(strtolower((string) ($event['status'] ?? '')), ['cancelled', 'draft', 'archived'], true)) {
            return redirect()->back()->with('error', 'Klaim sertifikat tidak tersedia karena event telah dibatalkan atau tidak aktif.');
        }
        if (empty($event['certificate_enabled'])) {
            return redirect()->back()->with('error', 'Sertifikat tidak diaktifkan pada event ini.');
        }
        if (! \App\Services\Communication\EventRegistrationStatus::hasAccess((string) ($registration['status'] ?? ''))) {
            return redirect()->back()->with('error', 'Akses pendaftaran Anda belum disetujui atau telah dibatalkan.');
        }

        $assessmentSvc = new \App\Services\EventAssessmentService();
        try {
            $result = $assessmentSvc->claimSelfPacedCertificate($eventId, $userId, (int) $registration['id'], $userId);
            return redirect()->to($this->eventDetailRedirectUrl($event))
                ->with('success', 'Selamat! ' . $result['message'] . (! empty($result['certificate_number']) ? ' Nomor Sertifikat: ' . $result['certificate_number'] : ''));
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal klaim sertifikat: ' . $e->getMessage());
        }
    }

    public function cancelEventRegistration(string $idOrSlug)
    {
        $userId = $this->userId();
        $db     = db_connect();

        $query = $db->table('events')->where('deleted_at IS NULL');
        if (is_numeric($idOrSlug)) {
            $query->where('id', (int) $idOrSlug);
        } else {
            $query->where('slug', $idOrSlug);
        }
        $event = $query->get()->getRowArray();
        if (! $event) {
            return redirect()->to(route_to('workspace.participant.events'))->with('error', 'Event tidak ditemukan.');
        }

        $eventId      = (int) $event['id'];
        $registration = $db->table('event_registrations')->where(['event_id' => $eventId, 'user_id' => $userId])->get()->getRowArray();
        if (! $registration) {
            return redirect()->to(route_to('workspace.participant.events'))->with('error', 'Anda tidak memiliki pendaftaran aktif pada event ini.');
        }

        $regStatus = strtolower((string) ($registration['status'] ?? ''));
        if (in_array($regStatus, ['cancelled', 'rejected', 'no_show'], true)) {
            return redirect()->back()->with('error', 'Pendaftaran Anda sudah berstatus nonaktif.');
        }

        $evStatusCancel = strtolower((string) ($event['status'] ?? ''));
        if ($evStatusCancel === 'cancelled') {
            return redirect()->back()->with('error', 'Kegiatan ini telah dibatalkan oleh penyelenggara.');
        }
        $nowTsCancel  = time();
        $evEndTs      = ! empty($event['end_at']) ? strtotime((string) $event['end_at']) : null;
        $regCloseTs   = ! empty($event['registration_close_at']) ? strtotime((string) $event['registration_close_at']) : null;
        $isPostOpen   = ($regCloseTs !== null && $regCloseTs >= $nowTsCancel);
        if (($evStatusCancel === 'finished' || ($evEndTs !== null && $evEndTs < $nowTsCancel)) && ! $isPostOpen) {
            return redirect()->back()->with('error', 'Pembatalan mandiri tidak tersedia setelah agenda berakhir.');
        }

        $att = $db->table('attendances')->where('event_registration_id', (int) $registration['id'])->get()->getRowArray();
        if ($att && in_array(strtolower((string) ($att['status'] ?? '')), ['present', 'hadir'], true)) {
            return redirect()->back()->with('error', 'Kehadiran Anda sudah tercatat, sehingga pendaftaran tidak dapat dibatalkan.');
        }

        $cert = $db->table('certificates')->where(['source_type' => 'event_registration', 'source_id' => (int) $registration['id'], 'status' => 'issued'])->get()->getRowArray();
        if ($cert) {
            return redirect()->back()->with('error', 'E-Sertifikat telah diterbitkan, pendaftaran tidak dapat dibatalkan.');
        }

        try {
            $comm = new \App\Services\Communication\CommunicationService();
            $ok   = $comm->updateRegistrationStatus((int) $registration['id'], 'cancelled', $userId, 'Dibatalkan mandiri oleh peserta');
            if (! $ok) {
                return redirect()->back()->with('error', 'Gagal membatalkan pendaftaran event.');
            }

            $isCancelMtg  = \App\Services\Communication\MeetingService::isMeeting($event);
            $evListRoute  = $this->isTrainerEventContext() ? 'workspace.trainer.events' : 'workspace.participant.events';
            return redirect()->to(route_to($evListRoute))->with('ws_status_modal', [
                'type'    => 'info',
                'title'   => $isCancelMtg ? 'Keikutsertaan Rapat Dibatalkan' : 'Pendaftaran Event Dibatalkan',
                'message' => ($isCancelMtg ? 'Keikutsertaan Anda pada rapat "' : 'Keikutsertaan Anda pada event "') . $event['title'] . '" telah dibatalkan. Kuota otomatis dibuka bagi peserta lain.',
                'badge'   => 'Dibatalkan',
            ]);
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'Gagal membatalkan pendaftaran: ' . $e->getMessage());
        }
    }

    public function myAttendance()
    {
        $userId = $this->userId();
        $db = db_connect();

        $attendances = $db->table('attendances a')
            ->select('a.*, er.status AS registration_status, er.registered_at, e.id AS event_id, e.title AS event_title, e.slug AS event_slug, e.event_category, e.mode AS event_mode, e.type AS event_type, e.start_at, e.end_at, e.location, e.meeting_url')
            ->join('event_registrations er', 'er.id = a.event_registration_id')
            ->join('events e', 'e.id = er.event_id')
            ->where('er.user_id', $userId)
            ->where('e.deleted_at IS NULL')
            ->orderBy('a.recorded_at', 'DESC')
            ->get()->getResultArray();

        $nowSql = date('Y-m-d H:i:s');
        $openAttendanceEvents = $db->table('event_registrations er')
            ->select('e.id AS event_id, e.title, e.slug, e.event_category, e.type, e.mode, e.start_at, e.location, e.meeting_url, a.status AS attendance_status')
            ->join('events e', 'e.id = er.event_id')
            ->join('attendances a', 'a.event_registration_id = er.id', 'left')
            ->where('er.user_id', $userId)
            ->where('e.deleted_at IS NULL')
            ->whereNotIn('e.status', ['cancelled', 'draft', 'archived'])
            ->where('e.attendance_code IS NOT NULL', null, false)
            ->where('e.attendance_code !=', '')
            ->whereIn('er.status', \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW)
            ->where('e.attendance_open_at IS NOT NULL', null, false)
            ->where('e.attendance_open_at <=', $nowSql)
            ->groupStart()
                ->where('e.attendance_close_at IS NULL', null, false)
                ->orWhere('e.attendance_close_at >', $nowSql)
            ->groupEnd()
            ->groupStart()
                ->where('a.id IS NULL', null, false)
                ->orWhere('a.status !=', 'present')
            ->groupEnd()
            ->orderBy('e.start_at', 'DESC')
            ->get()->getResultArray();

        $assessAttSvc   = new \App\Services\EventAssessmentService();
        $attPlatMap     = $assessAttSvc->resolveMeetingPlatformMap($attendances);
        $openAttPlatMap = $assessAttSvc->resolveMeetingPlatformMap($openAttendanceEvents);

        $presentCount = 0;
        foreach ($attendances as &$att) {
            $pm = $attPlatMap[(int) ($att['event_id'] ?? 0)] ?? null;
            $att['platform_label'] = (string) ($pm['label'] ?? 'Platform Online');
            if (in_array(strtolower($att['status']), ['present', 'hadir'], true)) {
                $presentCount++;
            }
        }
        unset($att);

        foreach ($openAttendanceEvents as &$oe) {
            $pm = $openAttPlatMap[(int) ($oe['event_id'] ?? 0)] ?? null;
            $oe['platform_label'] = (string) ($pm['label'] ?? 'Platform Online');
        }
        unset($oe);

        // Sertakan Rapat Kedinasan aktif yang masih belum dicatat hadir oleh user (terdaftar atau diundang)
        $openAttEventIds = array_column($openAttendanceEvents, 'event_id');
        $activeMeetingsQ = $db->table('events e')
            ->select('e.id AS event_id, e.title, e.slug, e.event_category, e.type, e.mode, e.start_at, e.location, e.meeting_url, e.meeting_access_type, a.status AS attendance_status')
            ->join('event_registrations er', 'er.event_id = e.id AND er.user_id = ' . $userId, 'left')
            ->join('attendances a', 'a.event_registration_id = er.id', 'left')
            ->where('e.event_category', 'rapat')
            ->where('e.deleted_at IS NULL')
            ->whereNotIn('e.status', ['draft', 'cancelled', 'archived', 'finished'])
            ->where('e.end_at >=', date('Y-m-d H:i:s', strtotime('-12 hours')))
            ->where('e.start_at <=', date('Y-m-d H:i:s', strtotime('+3 hours')))
            ->groupStart()
                ->where('a.id IS NULL', null, false)
                ->orWhere('a.status !=', 'present')
            ->groupEnd();
        if ($openAttEventIds !== []) {
            $activeMeetingsQ->whereNotIn('e.id', $openAttEventIds);
        }
        if ($db->tableExists('meeting_invitations')) {
            $asnRowAtt = $db->table('asn_profiles')->select('organization_unit_id')->where('user_id', $userId)->get()->getRowArray();
            $opdIdAtt  = (int) ($asnRowAtt['organization_unit_id'] ?? 0);
            $activeMeetingsQ->groupStart()
                ->where('er.id IS NOT NULL', null, false)
                ->orWhere('e.id IN (SELECT mi.event_id FROM meeting_invitations mi WHERE mi.target_type = "user" AND mi.user_id = ' . $userId . ')', null, false);
            if ($opdIdAtt > 0) {
                $activeMeetingsQ->orWhere('e.id IN (SELECT mi.event_id FROM meeting_invitations mi WHERE mi.target_type = "opd" AND mi.organization_unit_id = ' . $opdIdAtt . ')', null, false);
            }
            $activeMeetingsQ->groupEnd();
        } else {
            $activeMeetingsQ->where('er.id IS NOT NULL', null, false);
        }
        $activeMeetingRows = $activeMeetingsQ->orderBy('e.start_at', 'DESC')->get()->getResultArray();
        if ($activeMeetingRows !== []) {
            $mPlatMap = $assessAttSvc->resolveMeetingPlatformMap($activeMeetingRows);
            foreach ($activeMeetingRows as $mr) {
                $pm = $mPlatMap[(int) ($mr['event_id'] ?? 0)] ?? null;
                $mr['platform_label'] = (string) ($pm['label'] ?? 'Platform Online');
                $mr['is_meeting']     = true;
                $mr['entry_url']      = site_url('event/' . ($mr['slug'] ?: $mr['event_id']));
                $openAttendanceEvents[] = $mr;
            }
        }

        return view('main/workspace/pages/presensi_saya', [
            'pageTitle'            => 'Presensi Saya',
            'breadcrumbTail'       => [['label' => 'Presensi Saya']],
            'attendances'          => $attendances,
            'openAttendanceEvents' => $openAttendanceEvents,
            'summary'        => [
                'total'   => count($attendances),
                'present' => $presentCount,
            ],
            'sectionContent' => [
                'eyebrow'     => 'Catatan Kehadiran',
                'title'       => 'Presensi Saya',
                'description' => 'Rekap log presensi dan kehadiran Anda pada event serta pembelajaran.',
                'cards'       => [
                    ['title' => 'Total Catatan', 'value' => sprintf('%02d', count($attendances)), 'meta' => 'sesi kehadiran'],
                    ['title' => 'Hadir Terverifikasi', 'value' => sprintf('%02d', $presentCount), 'meta' => 'kehadiran sah'],
                ],
            ],
        ]);
    }

    public function updateMeetingRtlProgress(string $idOrSlug)
    {
        $userId = $this->userId();
        $db     = db_connect();
        $q      = $db->table('events')->where('deleted_at IS NULL');
        if (is_numeric($idOrSlug)) {
            $q->where('id', (int) $idOrSlug);
        } else {
            $q->where('slug', $idOrSlug);
        }
        $event = $q->get()->getRowArray();
        if (! $event || in_array(strtolower((string) ($event['status'] ?? '')), ['draft', 'cancelled', 'archived'], true)) {
            return redirect()->back()->with('error', 'Rapat tidak ditemukan atau tidak lagi aktif untuk pembaruan progres RTL.');
        }

        $eventId = (int) $event['id'];
        $regOk   = $db->table('event_registrations')
            ->where(['event_id' => $eventId, 'user_id' => $userId])
            ->whereIn('status', \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW)
            ->countAllResults() > 0;
        if (! $regOk) {
            return redirect()->back()->with('error', 'Hanya peserta terdaftar aktif yang dapat memperbarui progres RTL rapat.');
        }
        $itemId  = (int) ($this->request->getPost('item_id') ?: 0);
        $status  = trim((string) ($this->request->getPost('progress_status') ?: 'in_progress'));
        $note    = trim((string) ($this->request->getPost('progress_note') ?: ''));

        $item = $db->table('meeting_action_items')
            ->where('id', $itemId)
            ->where('event_id', $eventId)
            ->get()->getRowArray();
        if (! $item) {
            return redirect()->back()->with('error', 'Item tindak lanjut (RTL) tidak ditemukan.');
        }

        $asnRow    = $db->table('asn_profiles')->select('organization_unit_id')->where('user_id', $userId)->get()->getRowArray();
        $userOpdId = (int) ($asnRow['organization_unit_id'] ?? 0);
        $isPic     = ((int) ($item['pic_user_id'] ?? 0) === $userId)
            || ($userOpdId > 0 && (int) ($item['pic_organization_unit_id'] ?? 0) === $userOpdId);
        if (! $isPic) {
            return redirect()->back()->with('error', 'Anda bukan penanggung jawab (PIC) untuk item RTL ini.');
        }

        $ok = (new \App\Services\Communication\MeetingService($db))->updateActionItemStatus(
            $eventId,
            $itemId,
            $status,
            $note !== '' ? $note : null,
            $userId
        );

        return redirect()->to($this->eventDetailRedirectUrl($event) . '?tab=hasil')
            ->with($ok ? 'success' : 'error', $ok ? 'Progres tindak lanjut berhasil diperbarui.' : 'Gagal memperbarui progres RTL.');
    }

    public function printMeetingSummary(string $idOrSlug)
    {
        $userId = $this->userId();
        $db     = db_connect();
        $q = $db->table('events')
            ->where('deleted_at IS NULL')
            ->whereNotIn('status', ['draft', 'archived']);
        if (is_numeric($idOrSlug)) {
            $q->where('id', (int) $idOrSlug);
        } else {
            $q->where('slug', $idOrSlug);
        }
        $event = $q->get()->getRowArray();
        if (! $event || ! \App\Services\Communication\MeetingService::isMeeting($event)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Agenda rapat tidak ditemukan.');
        }

        $eventId = (int) $event['id'];
        $reg     = $db->table('event_registrations')
            ->where(['event_id' => $eventId, 'user_id' => $userId])
            ->whereIn('status', \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW)
            ->get()->getRowArray();
        $authPrintSum = new \App\Services\Identity\AuthorizationService();
        $canBypassSum = $authPrintSum->isFullAdmin() || $authPrintSum->canAccessWorkspaceModule('events');
        if (! $reg && ! $canBypassSum) {
            return redirect()->to(site_url('event/' . ($event['slug'] ?: $eventId)))
                ->with('error', 'Anda belum terdaftar aktif pada rapat ini.');
        }

        $meetingSvc = new \App\Services\Communication\MeetingService($db);
        $minutes    = $meetingSvc->getMinutes($eventId, $event);
        if (($minutes['status'] ?? 'draft') !== 'published') {
            return redirect()->to($this->eventDetailRedirectUrl($event) . '?tab=hasil')
                ->with('error', 'Notulen resmi rapat belum dipublikasikan oleh Notulis.');
        }

        return view('main/workspace/pages/admin/event/print_meeting_document', [
            'docType'           => 'ringkasan_peserta',
            'isParticipantView' => true,
            'event'             => $event,
            'rundownItems'      => (new \App\Services\EventRundownService())->getRundown($eventId, $event),
            'invitations'       => [],
            'participants'      => [],
            'liveSummary'       => [],
            'polls'             => $meetingSvc->listPollsWithResults($eventId, $userId, false),
            'materials'         => [],
            'docs'              => $meetingSvc->listMeetingDocumentation($eventId),
            'minutes'           => $minutes,
            'rtlItems'          => $meetingSvc->listActionItems($eventId),
            'operatorName'      => (string) (($minutes['secretary_name'] ?? '') ?: ($event['meeting_secretary_name'] ?? 'Notulis Rapat')),
            'backUrl'           => $this->eventDetailRedirectUrl($event) . '?tab=hasil',
            'backLabel'         => 'Kembali ke Ruang Rapat',
        ]);
    }

    public function printEventAgenda(string $idOrSlug)
    {
        $userId = $this->userId();
        $db     = db_connect();
        $q = $db->table('events')
            ->where('deleted_at IS NULL')
            ->whereNotIn('status', ['draft', 'archived']);
        if (is_numeric($idOrSlug)) {
            $q->where('id', (int) $idOrSlug);
        } else {
            $q->where('slug', $idOrSlug);
        }
        $event = $q->get()->getRowArray();
        if (! $event) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Agenda kegiatan tidak ditemukan.');
        }

        $eventId   = (int) $event['id'];
        $isMeeting = \App\Services\Communication\MeetingService::isMeeting($event);
        $userRoles = (array) session()->get('roles');
        $isStaff   = (new \App\Services\Identity\AuthorizationService())->canAccessWorkspaceModule('events', $userRoles);
        if (! $isStaff) {
            $reg = $db->table('event_registrations')
                ->where(['event_id' => $eventId, 'user_id' => $userId])
                ->whereIn('status', \App\Services\Communication\EventRegistrationStatus::ACCESS_RAW)
                ->get()->getRowArray();
            if (! $reg) {
                return redirect()->to(site_url('event/' . ($event['slug'] ?: $eventId)))
                    ->with('error', 'Anda belum terdaftar aktif pada kegiatan ini.');
            }
        }

        $meetingSvc = new \App\Services\Communication\MeetingService($db);
        $minutes    = $isMeeting ? $meetingSvc->getMinutes($eventId, $event) : [];

        return view('main/workspace/pages/admin/event/print_meeting_document', [
            'docType'           => 'agenda',
            'isParticipantView' => true,
            'event'             => $event,
            'rundownItems'      => (new \App\Services\EventRundownService())->getRundown($eventId, $event),
            'invitations'       => [],
            'participants'      => [],
            'liveSummary'       => [],
            'polls'             => [],
            'materials'         => [],
            'docs'              => [],
            'minutes'           => $minutes,
            'rtlItems'          => [],
            'operatorName'      => (string) (($minutes['secretary_name'] ?? '') ?: ($event['meeting_secretary_name'] ?? ($event['organizer_name'] ?? 'Panitia Kegiatan'))),
            'backUrl'           => $this->eventDetailRedirectUrl($event),
            'backLabel'         => $isMeeting ? 'Kembali ke Ruang Rapat' : 'Kembali ke Ruang Event',
        ]);
    }

    public function submitAttendanceCode()
    {
        $userId = $this->userId();
        $code = trim((string) $this->request->getPost('attendance_code'));

        if ($code === '') {
            return redirect()->back()->with('error', 'Silakan masukkan kode presensi event atau kode rapat.');
        }

        $throttler   = \Config\Services::throttler();
        $throttleKey = 'ws_att_code_' . $userId . '_' . md5($this->request->getIPAddress());
        if (! $throttler->check($throttleKey, 10, 60)) {
            return redirect()->back()->with('error', 'Terlalu banyak percobaan kode presensi/rapat. Harap tunggu 1 menit.');
        }

        $db         = db_connect();
        $normCode   = strtoupper($code);
        $codeHash   = hash('sha256', $normCode);
        $nowStr     = date('Y-m-d H:i:s');
        $meetingEvt = $db->table('events')
            ->where('event_category', 'rapat')
            ->where('deleted_at IS NULL')
            ->groupStart()
                ->whereNotIn('status', ['draft', 'cancelled', 'archived', 'finished'])
                ->orGroupStart()
                    ->where('status', 'finished')
                    ->where('registration_close_at IS NOT NULL', null, false)
                    ->where('registration_close_at >=', $nowStr)
                ->groupEnd()
            ->groupEnd()
            ->groupStart()
                ->where('meeting_code_hash', $codeHash)
                ->orWhere('UPPER(meeting_code) = ' . $db->escape($normCode), null, false)
            ->groupEnd()
            ->orderBy('start_at', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()->getRowArray();

        if ($meetingEvt) {
            $meetingSvc = new \App\Services\Communication\MeetingService($db);
            $evAccType  = strtolower((string) ($meetingEvt['meeting_access_type'] ?? 'open'));
            if ($evAccType === 'closed' && $meetingSvc->verifyMeetingCode($meetingEvt, $normCode)) {
                $evVisibility = strtolower((string) ($meetingEvt['visibility'] ?? 'public'));
                if ($evVisibility === 'restricted') {
                    $hasActiveReg = $db->table('event_registrations')
                        ->where(['event_id' => (int) $meetingEvt['id'], 'user_id' => $userId])
                        ->whereNotIn('status', ['cancelled', 'rejected', 'no_show'])
                        ->countAllResults() > 0;
                    $hasMatchInv = ! empty($meetingSvc->matchUserInvitation((int) $meetingEvt['id'], $userId)['matched']);
                    $authSpot    = new \App\Services\Identity\AuthorizationService();
                    $isEvAdmin   = $authSpot->isFullAdmin() || $authSpot->canAccessWorkspaceModule('events');
                    if (! $hasActiveReg && ! $hasMatchInv && ! $isEvAdmin) {
                        return redirect()->back()->with('error', 'Rapat kedinasan ini bersifat terbatas hanya bagi peserta terundang resmi.');
                    }
                }
                $meetingSvc->markMeetingUnlocked($meetingEvt);
                $res = $meetingSvc->enterMeeting($meetingEvt, $userId, 'code');
                if (($res['status'] ?? '') === 'needs_uninvited_form') {
                    session()->setFlashdata('meeting_needs_uninvited_' . (int) $meetingEvt['id'], true);
                    session()->setFlashdata('meeting_access_method_' . (int) $meetingEvt['id'], 'code');
                    return redirect()->to(site_url('event/' . ($meetingEvt['slug'] ?: $meetingEvt['id'])))
                        ->with('info', 'Kode rapat valid! Mohon lengkapi alasan keikutsertaan singkat untuk masuk ke ruang rapat.');
                }
                if (($res['status'] ?? '') !== 'entered') {
                    return redirect()->back()->with('error', (string) ($res['message'] ?? 'Pendaftaran Anda tidak dapat diproses untuk masuk ruang rapat ini.'));
                }
                $detailRoute = $this->isTrainerEventContext() ? 'workspace.trainer.event.detail' : 'workspace.participant.event.detail';
                return redirect()->to(route_to($detailRoute, (string) ($meetingEvt['slug'] ?: $meetingEvt['id'])))
                    ->with('ws_status_modal', [
                        'type'    => 'success',
                        'title'   => 'Berhasil Masuk Ruang Rapat!',
                        'message' => 'Kehadiran Anda pada "' . $meetingEvt['title'] . '" tercatat resmi.',
                        'badge'   => 'Rapat Kedinasan',
                    ]);
            }
        }

        if (str_starts_with($normCode, 'RPT-')) {
            return redirect()->back()->with('error', 'Kode rapat tidak ditemukan, sudah kedaluwarsa, atau rapat telah berakhir.');
        }

        $commService = new \App\Services\Communication\CommunicationService();
        try {
            $result = $commService->validateAndCheckIn($code, $userId);
            $eventTitle  = (string) ($result['event']['title'] ?? 'Event PBJ');
            $eventSlug   = (string) ($result['event']['slug'] ?? ($result['event']['id'] ?? ''));
            $detailRoute = $this->isTrainerEventContext() ? 'workspace.trainer.event.detail' : 'workspace.participant.event.detail';
            return redirect()->back()
                ->with('success', "Presensi berhasil dicatat! Kehadiran Anda pada \"{$eventTitle}\" tercatat Hadir.")
                ->with('ws_status_modal', [
                    'type'       => 'success',
                    'title'      => 'Presensi Berhasil Tercatat!',
                    'message'    => 'Kehadiran Anda pada agenda "' . $eventTitle . '" tercatat resmi pada ' . date('d M Y, H:i') . ' WIB.',
                    'badge'      => 'Hadir Terverifikasi',
                    'actionUrl'  => $eventSlug !== '' ? route_to($detailRoute, $eventSlug) : null,
                    'actionText' => 'Buka Ruang Event',
                ]);
        } catch (\Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function assignmentSubmission(string $classId)
    {
        $userId = $this->userId();
        $classIdInt = (int) $classId;
        $db = db_connect();

        $enrollment = $db->table('enrollments')->where(['class_id' => $classIdInt, 'user_id' => $userId])->get()->getRowArray();
        $assignmentId = (int) ($this->request->getGet('assignment_id') ?: 0);

        $assignmentQuery = $db->table('assignments')
            ->where('class_id', $classIdInt)
            ->where('status', 'published');
        if ($assignmentId > 0) {
            $assignmentQuery->where('id', $assignmentId);
        }
        $assignment = $assignmentQuery->orderBy('id', 'ASC')->get()->getRowArray();

        if (! $assignment) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Tugas tidak ditemukan atau belum dipublikasikan.');
        }

        // Lock check via learning progress state
        $state = $this->resolveClassLearningState($classIdInt, $userId);
        if ($state['enrollmentStatus'] !== 'active' && $state['enrollmentStatus'] !== 'completed') {
            return redirect()->to(route_to('workspace.participant.class.detail', (string) $classIdInt))
                ->with('error', 'Pendaftaran kelas belum aktif.');
        }
        if ($state['stateCode'] === 'pre_test_required') {
            return redirect()->to(route_to('workspace.participant.study', (string) $classIdInt))
                ->with('error', 'Pre-Test wajib dikerjakan terlebih dahulu sebelum mengakses pengumpulan tugas.');
        }
        $foundMod = null;
        foreach ($state['modules'] as $mod) {
            if (! empty($mod['assignment']) && (int) $mod['assignment']['id'] === (int) $assignment['id']) {
                $foundMod = $mod;
                break;
            }
        }
        if ($foundMod !== null && empty($foundMod['assignment']['is_unlocked'])) {
            $lockMsg = ! $foundMod['is_unlocked']
                ? 'Tugas ini masih terkunci. Selesaikan modul sebelumnya terlebih dahulu.'
                : 'Tugas ini masih terkunci. Selesaikan materi pembelajaran pada modul ini terlebih dahulu.';
            return redirect()->to(route_to('workspace.participant.study', (string) $classIdInt))
                ->with('error', $lockMsg);
        }

        $latestSubmission  = null;
        $bestSubmission    = null;
        $highestScore      = null;
        $reviewSubmission  = null;
        $submittedFile     = null;
        $allSubmissions    = [];

        if ($enrollment) {
            $allSubmissions = $db->table('assignment_submissions')
                ->where(['assignment_id' => $assignment['id'], 'enrollment_id' => $enrollment['id']])
                ->orderBy('attempt_number', 'ASC')
                ->get()->getResultArray();

            if (! empty($allSubmissions)) {
                $subIds = array_map(static fn($s): int => (int) $s['id'], $allSubmissions);
                $fileRows = $db->table('assignment_submission_files asf')
                    ->select('asf.submission_id, fa.*')
                    ->join('file_assets fa', 'fa.id = asf.file_id')
                    ->whereIn('asf.submission_id', $subIds)
                    ->get()->getResultArray();
                $filesBySub = [];
                foreach ($fileRows as $fRow) {
                    $filesBySub[(int) $fRow['submission_id']] = $fRow;
                }

                foreach ($allSubmissions as &$sRow) {
                    $sId = (int) $sRow['id'];
                    $sRow['file'] = $filesBySub[$sId] ?? null;
                    if ($sRow['score'] !== null) {
                        $sc = (float) $sRow['score'];
                        if ($highestScore === null || $sc > $highestScore) {
                            $highestScore = $sc;
                            $bestSubmission = $sRow;
                        }
                    }
                }
                unset($sRow);

                $latestSubmission = end($allSubmissions);

                // Cek apakah ada submission tertentu yang diminta untuk ditinjau / direview
                $reqSubId = (int) ($this->request->getGet('submission_id') ?: 0);
                $reqAttemptNum = (int) ($this->request->getGet('attempt') ?: 0);
                if ($reqSubId > 0) {
                    foreach ($allSubmissions as $sRow) {
                        if ((int) $sRow['id'] === $reqSubId) {
                            $reviewSubmission = $sRow;
                            break;
                        }
                    }
                } elseif ($reqAttemptNum > 0) {
                    foreach ($allSubmissions as $sRow) {
                        if ((int) ($sRow['attempt_number'] ?? 0) === $reqAttemptNum) {
                            $reviewSubmission = $sRow;
                            break;
                        }
                    }
                }

                // Default attempt review: ambil nilai tertinggi (best submission) atau attempt terbaru
                if ($reviewSubmission === null) {
                    $reviewSubmission = $bestSubmission ?? $latestSubmission;
                }

                $submittedFile = $reviewSubmission['file'] ?? null;
            }
        }

        $attemptLimit = (int) ($assignment['max_attempts'] ?? 1);
        $attemptCount = count($allSubmissions);
        $remainingAttempts = max(0, $attemptLimit - $attemptCount);

        return view('main/workspace/pages/tugas', [
            'pageTitle'          => 'Pengumpulan Tugas: ' . ($assignment['title'] ?? ''),
            'hideSidebar'        => true,
            'breadcrumbTail'     => [
                ['label' => 'Kelas Saya', 'url' => route_to('workspace.participant.classes')],
                ['label' => $state['class']['name'] ?? 'Kelas', 'url' => route_to('workspace.participant.class.detail', (string) $classIdInt)],
                ['label' => 'Tugas'],
            ],
            'state'              => $state,
            'classContext'       => $state['class'] ?? [],
            'activeAssignment'   => $assignment,
            'latestSubmission'   => $latestSubmission,
            'bestSubmission'     => $bestSubmission,
            'highestScore'       => $highestScore,
            'reviewSubmission'   => $reviewSubmission,
            'allSubmissions'     => $allSubmissions,
            'submittedFile'      => $submittedFile,
            'attemptLimit'       => $attemptLimit,
            'attemptCount'       => $attemptCount,
            'remainingAttempts'  => $remainingAttempts,
            'passingGrade'       => (float) ($state['class']['passing_grade'] ?? 70.0),
            'sectionContent'     => [
                'eyebrow'     => 'Pengumpulan Tugas',
                'description' => 'Kirim laporan atau lembar kerja penugasan pembelajaran.',
            ],
        ]);
    }

    public function assignmentRevision(string $classId)
    {
        return $this->assignmentSubmission($classId);
    }

    public function submitAssignment(string $classId)
    {
        $userId = $this->userId();
        $classIdInt = (int) $classId;

        $assignmentId = (int) $this->request->getPost('assignment_id');
        $content = (string) $this->request->getPost('content');
        if (trim($content) === '') {
            return redirect()->back()->withInput()->with('error', 'Konten jawaban tugas tidak boleh kosong.');
        }

        // Lock check via learning progress state
        $state = $this->resolveClassLearningState($classIdInt, $userId);
        if ($state['enrollmentStatus'] !== 'active' && $state['enrollmentStatus'] !== 'completed') {
            return redirect()->to(route_to('workspace.participant.class.detail', (string) $classIdInt))
                ->with('error', 'Pendaftaran kelas belum aktif.');
        }
        if ($state['stateCode'] === 'pre_test_required') {
            return redirect()->to(route_to('workspace.participant.study', (string) $classIdInt))
                ->with('error', 'Pre-Test wajib dikerjakan terlebih dahulu sebelum mengakses pengumpulan tugas.');
        }
        $foundMod = null;
        foreach ($state['modules'] as $mod) {
            if (! empty($mod['assignment']) && (int) $mod['assignment']['id'] === $assignmentId) {
                $foundMod = $mod;
                break;
            }
        }
        if ($foundMod !== null && empty($foundMod['assignment']['is_unlocked'])) {
            $lockMsg = ! $foundMod['is_unlocked']
                ? 'Tugas ini masih terkunci. Selesaikan modul sebelumnya terlebih dahulu.'
                : 'Tugas ini masih terkunci. Selesaikan materi pembelajaran pada modul ini terlebih dahulu.';
            return redirect()->to(route_to('workspace.participant.study', (string) $classIdInt))
                ->with('error', $lockMsg);
        }

        $fileData = null;
        $file = $this->request->getFile('submission_file');
        if ($file && $file->isValid() && ! $file->hasMoved()) {
            // Validasi ukuran berkas: maksimal 10 MB
            if ($file->getSize() > 10 * 1024 * 1024) {
                return redirect()->back()->withInput()->with('error', 'Ukuran berkas tugas melebihi batas maksimal 10 MB.');
            }

            // Validasi ekstensi yang diizinkan (allowlist)
            $allowedExtensions = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip'];
            $ext = strtolower((string) $file->getClientExtension());
            if (! in_array($ext, $allowedExtensions, true)) {
                return redirect()->back()->withInput()->with('error', 'Format berkas tidak diizinkan. Hanya dokumen PDF, Word, Excel, PowerPoint, atau ZIP yang diperbolehkan.');
            }

            // Filter ekstensi berbahaya
            $dangerousExtensions = ['php', 'phtml', 'phar', 'html', 'htm', 'svg', 'js', 'exe', 'sh', 'bat', 'cmd', 'py', 'cgi', 'pl'];
            if (in_array($ext, $dangerousExtensions, true)) {
                return redirect()->back()->withInput()->with('error', 'Ekstensi berkas berbahaya ditolak oleh sistem keamanan.');
            }

            // Validasi MIME type server-side
            $mime = strtolower((string) $file->getMimeType());
            $dangerousMimes = [
                'text/html', 'text/javascript', 'application/javascript', 'application/x-javascript',
                'application/x-php', 'application/x-httpd-php', 'text/x-php', 'application/x-executable',
                'application/x-sh', 'application/x-bat', 'image/svg+xml',
            ];
            if (in_array($mime, $dangerousMimes, true)) {
                return redirect()->back()->withInput()->with('error', 'Tipe konten (MIME) berkas berbahaya ditolak.');
            }

            $uploadDir = WRITEPATH . 'uploads/assignments/';
            if (! is_dir($uploadDir)) {
                @mkdir($uploadDir, 0775, true);
                @chmod($uploadDir, 0775);
            }
            $newName = $file->getRandomName();
            try {
                $file->move($uploadDir, $newName);
                @chmod($uploadDir . $newName, 0664);
            } catch (\Throwable $e) {
                log_message('error', '[ParticipantController] Assignment move failed: {message}', ['message' => $e->getMessage()]);
                return redirect()->back()->withInput()->with('error', 'Gagal memindahkan berkas tugas: ' . $e->getMessage());
            }
            $fileData = [
                'path'          => 'uploads/assignments/' . $newName,
                'original_name' => $file->getClientName(),
                'mime_type'     => $mime,
                'size_bytes'    => $file->getSize(),
            ];
        }

        try {
            $this->learning->submitAssignment($userId, $classIdInt, $assignmentId, $content, $fileData);
            return redirect()->to(site_url('workspace/peserta/kelas/' . $classId . '/tugas'))
                ->with('message', 'Tugas berhasil dikumpulkan untuk dievaluasi.');
        } catch (Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function feedback(string $classId)
    {
        $userId = $this->userId();
        $classIdInt = (int) $classId;
        $db = db_connect();

        $enrollment = $db->table('enrollments')->where(['class_id' => $classIdInt, 'user_id' => $userId])->get()->getRowArray();
        $existingFeedback = null;
        if ($enrollment) {
            $existingFeedback = $db->table('feedbacks')->where('enrollment_id', $enrollment['id'])->get()->getRowArray();
        }

        $items = [];
        if ($existingFeedback) {
            $items[] = 'Ulasan Anda (Rating ' . ($existingFeedback['rating'] ?? 5) . '/5): "' . ($existingFeedback['comment'] ?? '-') . '"';
        }

        return view('main/workspace/pages/penilaian', [
            'pageTitle'      => 'Feedback Pembelajaran Kelas #' . $classId,
            'sectionContent' => [
                'eyebrow'     => 'Ulasan & Feedback',
                'description' => 'Berikan masukan dan evaluasi untuk penyelenggaraan kelas ini.',
                'cards'       => [
                    ['title' => 'Status Feedback', 'value' => $existingFeedback ? 'Terkirim' : 'Belum Ada', 'meta' => 'partisipasi peserta'],
                ],
                'items'       => $items ?: ['Silakan kirimkan kritik dan saran pembelajaran di bawah ini.'],
            ],
        ]);
    }

    public function submitFeedback(string $classId)
    {
        $userId = $this->userId();
        $classIdInt = (int) $classId;
        $db = db_connect();

        $enrollment = $db->table('enrollments')->where(['class_id' => $classIdInt, 'user_id' => $userId])->get()->getRowArray();
        if (! $enrollment) {
            return redirect()->back()->with('error', 'Anda belum terdaftar pada kelas ini.');
        }

        $rating = (int) ($this->request->getPost('rating') ?: 5);
        $comment = (string) $this->request->getPost('comment');

        if ($rating < 1 || $rating > 5) {
            $rating = 5;
        }

        $now = date('Y-m-d H:i:s');
        $existing = $db->table('feedbacks')->where('enrollment_id', $enrollment['id'])->get()->getRowArray();

        if ($existing) {
            $db->table('feedbacks')->where('id', $existing['id'])->update([
                'rating'       => $rating,
                'comment'      => $comment,
                'status'       => 'submitted',
                'submitted_at' => $now,
                'updated_at'   => $now,
            ]);
        } else {
            $db->table('feedbacks')->insert([
                'enrollment_id' => $enrollment['id'],
                'rating'        => $rating,
                'comment'       => $comment,
                'status'        => 'submitted',
                'submitted_at'  => $now,
                'created_at'    => $now,
                'updated_at'    => $now,
            ]);
        }

        return redirect()->back()->with('message', 'Terima kasih, ulasan pembelajaran Anda telah tersimpan.');
    }

    public function startQuiz(int $quizId)
    {
        try {
            $attemptId = $this->learning->startQuiz($this->userId(), $quizId);
            return redirect()->to(route_to('workspace.participant.quiz.take', $quizId) . '?attempt=' . $attemptId)
                ->with('success', 'Quiz dimulai.');
        } catch (Throwable $e) {
            log_message('error', 'Participant startQuiz failed: {message}', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function takeQuiz(string $quizId)
    {
        $userId = $this->userId();
        $quizId = (int) $quizId;
        $db = db_connect();

        $quiz = $db->table('quizzes')
            ->select('quizzes.*, learning_classes.name AS class_name, learning_classes.code AS class_code')
            ->join('learning_classes', 'learning_classes.id = quizzes.class_id')
            ->where('quizzes.id', $quizId)
            ->where('quizzes.status', 'published')
            ->get()->getRowArray();
        if (! $quiz) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Quiz tidak ditemukan atau belum dipublikasikan.');
        }

        $classId = (int) $quiz['class_id'];
        $state = $this->resolveClassLearningState($classId, $userId);

        if ($state['enrollmentStatus'] !== 'active' && $state['enrollmentStatus'] !== 'completed') {
            return redirect()->to(route_to('workspace.participant.class.detail', (string) $classId))
                ->with('error', 'Pendaftaran kelas belum aktif.');
        }

        $hasAttempt = (bool) $db->table('quiz_attempts')
            ->where(['quiz_id' => $quizId, 'enrollment_id' => (int) ($state['enrollment']['id'] ?? 0)])
            ->countAllResults();

        if ($state['stateCode'] === 'pre_test_required' && $quiz['type'] !== 'pre_test' && ! $hasAttempt) {
            return redirect()->to(route_to('workspace.participant.class.detail', (string) $classId))
                ->with('error', 'Pre-Test wajib dikerjakan terlebih dahulu sebelum mengakses kuis ini.');
        }

        // Gate checks based on quiz type (only for first-time attempt, never block review)
        if (! $hasAttempt && $state['enrollmentStatus'] !== 'completed') {
            if ($quiz['type'] === 'post_test') {
                // Must have completed all modules
                $allDone = true;
                foreach ($state['modules'] as $mod) {
                    if (! $mod['is_completed']) {
                        $allDone = false;
                        break;
                    }
                }
                if (! $allDone) {
                    return redirect()->to(route_to('workspace.participant.class.detail', (string) $classId))
                        ->with('error', 'Post-Test masih terkunci. Anda wajib menyelesaikan seluruh materi dan quiz modul terlebih dahulu.');
                }
            } elseif ($quiz['type'] === 'lesson_quiz') {
                // Find which module this quiz belongs to and check its lessons
                foreach ($state['modules'] as $mod) {
                    if (! empty($mod['quiz']) && (int) $mod['quiz']['id'] === $quizId) {
                        if (! $mod['is_unlocked']) {
                            return redirect()->to(route_to('workspace.participant.class.detail', (string) $classId))
                                ->with('error', 'Modul kuis ini masih terkunci. Selesaikan modul sebelumnya terlebih dahulu.');
                        }
                        foreach ($mod['lessons'] as $les) {
                            if (! $les['is_completed']) {
                                return redirect()->to(route_to('workspace.participant.lesson.detail', (string) $les['id']))
                                    ->with('error', 'Quiz modul ini masih terkunci. Silakan selesaikan seluruh materi pada modul ini terlebih dahulu.');
                            }
                        }
                        break;
                    }
                }
            }
        }

        $enrollment = $state['enrollment'];

        $questions = $db->table('quiz_questions')
            ->where('quiz_id', $quizId)
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();
        $optionsByQuestion = [];
        if ($questions !== []) {
            $rows = $db->table('quiz_options')
                ->whereIn('question_id', array_map(static fn($q): int => (int) $q['id'], $questions))
                ->orderBy('sort_order', 'ASC')
                ->get()->getResultArray();
            foreach ($rows as $row) {
                $optionsByQuestion[(int) $row['question_id']][] = $row;
            }
        }

        $attemptId = (int) ($this->request->getGet('attempt') ?: 0);
        $attempt = null;
        if ($attemptId > 0) {
            $attempt = $db->table('quiz_attempts')
                ->where(['id' => $attemptId, 'enrollment_id' => (int) $enrollment['id'], 'quiz_id' => $quizId])
                ->get()->getRowArray();
        }

        // If no specific attempt requested or attempt was omitted in URL, check for ongoing active attempt
        if ($attempt === null) {
            $attempt = $db->table('quiz_attempts')
                ->where(['quiz_id' => $quizId, 'enrollment_id' => (int) $enrollment['id'], 'status' => 'started'])
                ->orderBy('id', 'DESC')
                ->get()->getRowArray();
        }

        // Timer calculation
        $durationMinutes   = (int) ($quiz['duration_minutes'] ?? 0);
        $remainingSeconds  = null;
        $deadlineTimestamp = null;

        if ($attempt !== null && (string) ($attempt['status'] ?? '') === 'started') {
            if ($durationMinutes > 0 && ! empty($attempt['started_at'])) {
                $startedTimestamp  = strtotime($attempt['started_at']);
                $deadlineTimestamp = $startedTimestamp + ($durationMinutes * 60);
                $remainingSeconds  = $deadlineTimestamp - time();

                // If timer expired while away or on reload
                if ($remainingSeconds <= 0) {
                    try {
                        $this->learning->submitQuiz($userId, (int) $attempt['id'], [], true);
                        return redirect()->to(route_to('workspace.participant.quiz.take', (string) $quizId) . '?attempt=' . $attempt['id'])
                            ->with('error', 'Waktu pengerjaan ujian telah habis. Jawaban Anda telah otomatis dikumpulkan.');
                    } catch (\Throwable $e) {
                        log_message('error', 'Auto-submit on expired timer failed: {message}', ['message' => $e->getMessage()]);
                    }
                }
            }
        }

        $allAttempts = $db->table('quiz_attempts')
            ->where(['quiz_id' => $quizId, 'enrollment_id' => (int) $enrollment['id']])
            ->orderBy('attempt_number', 'ASC')
            ->get()->getResultArray();
        $attemptCount = count($allAttempts);
        $attemptLimit = (int) ($quiz['attempt_limit'] ?? 1);
        $remaining = max(0, $attemptLimit - $attemptCount);

        // Cari skor tertinggi dan attempt terbaik
        $highestScore = null;
        $bestAttempt = null;
        $latest = null;
        if (! empty($allAttempts)) {
            $latest = end($allAttempts);
            foreach ($allAttempts as $att) {
                if (in_array($att['status'], ['graded', 'submitted', 'completed'], true) && $att['score'] !== null) {
                    $s = (float) $att['score'];
                    if ($highestScore === null || $s > $highestScore) {
                        $highestScore = $s;
                        $bestAttempt = $att;
                    }
                }
            }
        }

        // Tentukan attempt mana yang akan ditampilkan lembar review-nya
        $reviewAttempt = null;
        $answersByQuestion = [];
        if ($attempt !== null && (string) ($attempt['status'] ?? '') !== 'started') {
            $reviewAttempt = $attempt;
        } elseif ($bestAttempt !== null) {
            $reviewAttempt = $bestAttempt;
        } elseif ($latest !== null) {
            $reviewAttempt = $latest;
        }

        if ($reviewAttempt !== null) {
            $ansRows = $db->table('quiz_answers')
                ->where('attempt_id', (int) $reviewAttempt['id'])
                ->get()->getResultArray();
            foreach ($ansRows as $aRow) {
                $payload = json_decode((string) ($aRow['answer_payload'] ?? '{}'), true);
                $aRow['selected_option_id'] = $payload['option_id'] ?? null;
                $answersByQuestion[(int) $aRow['question_id']] = $aRow;
            }
        }

        return view('main/workspace/pages/quiz_take', [
            'pageTitle'         => $quiz['title'] ?? 'Quiz',
            'hideSidebar'       => true,
            'breadcrumbTail'    => [
                ['label' => 'Kelas Saya', 'url' => route_to('workspace.participant.classes')],
                ['label' => $quiz['class_name'] ?? 'Kelas', 'url' => route_to('workspace.participant.class.detail', (string) $classId)],
                ['label' => 'Belajar', 'url' => route_to('workspace.participant.study', (string) $classId)],
                ['label' => $quiz['title'] ?? 'Quiz'],
            ],
            'quiz'              => $quiz,
            'questions'         => $questions,
            'optionsByQuestion' => $optionsByQuestion,
            'attempt'           => $attempt,
            'attemptCount'      => $attemptCount,
            'attemptLimit'      => $attemptLimit,
            'latest'            => $latest,
            'remaining'         => $remaining,
            'classContext'      => $state['class'],
            'state'             => $state,
            'durationMinutes'   => $durationMinutes,
            'remainingSeconds'  => $remainingSeconds,
            'deadlineTimestamp' => $deadlineTimestamp,
            'allAttempts'       => $allAttempts,
            'highestScore'      => $highestScore,
            'bestAttempt'       => $bestAttempt,
            'reviewAttempt'     => $reviewAttempt,
            'answersByQuestion' => $answersByQuestion,
            'passingGrade'      => ($quiz['type'] === 'pre_test') ? null : 70.0,
            'isPreTest'         => ($quiz['type'] === 'pre_test'),
        ]);
    }

    public function submitQuiz(int $attemptId)
    {
        $userId = $this->userId();
        $db = db_connect();

        $attempt = $db->table('quiz_attempts')->where('id', $attemptId)->get()->getRowArray();
        if (! $attempt) {
            return redirect()->back()->with('error', 'Data percobaan kuis tidak ditemukan atau tidak dapat diakses.');
        }

        $quiz = $db->table('quizzes')->where('id', (int) $attempt['quiz_id'])->get()->getRowArray();
        if (! $quiz) {
            return redirect()->back()->with('error', 'Data percobaan kuis tidak ditemukan atau tidak dapat diakses.');
        }

        // If attempt was already submitted or graded
        if ((string) ($attempt['status'] ?? '') !== 'started') {
            return redirect()->to(route_to('workspace.participant.quiz.take', (string) $quiz['id']) . '?attempt=' . $attemptId)
                ->with('info', 'Ujian telah selesai dikumpulkan sebelumnya.');
        }
        $classId = (int) $quiz['class_id'];

        try {
            $answers = (array) $this->request->getPost('answers');
            $normalized = [];
            foreach ($answers as $qid => $oid) {
                $normalized[(int) $qid] = (int) $oid;
            }
            $result = $this->learning->submitQuiz($userId, $attemptId, $normalized);
            $score = $result['score'] ?? 0;

            // Re-resolve state to determine intelligent next destination
            $state = $this->resolveClassLearningState($classId, $userId);

            $passingGrade = ($quiz['type'] === 'pre_test') ? null : 70.0;
            $postAttemptsLeft = max(0, (int) ($quiz['attempt_limit'] ?? 1) - (int) $db->table('quiz_attempts')->where(['quiz_id' => (int) $quiz['id'], 'enrollment_id' => (int) $attempt['enrollment_id']])->countAllResults());

            if ($quiz['type'] === 'post_test') {
                if ($score >= 70.0) {
                    $msg = "Selamat! Anda LULUS Post-Test dengan nilai {$score} (Passing Grade: 70). Silakan tinjau pembahasan jawaban di bawah ini.";
                } else {
                    $extraMsg = ($postAttemptsLeft > 0)
                        ? " Anda memiliki sisa {$postAttemptsLeft}x kesempatan coba ulang (re-attempt). Nilai tertinggi Anda akan otomatis disimpan untuk kelulusan kelas."
                        : " Kesempatan percobaan telah habis.";
                    $msg = "Post-Test selesai dengan nilai {$score} (Belum memenuhi passing grade 70).{$extraMsg} Silakan pelajari lembar review di bawah ini.";
                }
            } elseif ($quiz['type'] === 'pre_test') {
                $msg = "Pre-Test diagnostik awal berhasil diselesaikan (Skor: {$score})! Seluruh modul pembelajaran kini telah terbuka. Anda dapat meninjau lembar review di bawah ini atau langsung mempelajari materi.";
            } else {
                if ($score >= 70.0) {
                    $msg = "Selamat! Anda LULUS Kuis Modul dengan nilai {$score} (Passing Grade: 70). Silakan tinjau lembar review dan pembahasan di bawah ini.";
                } else {
                    $extraMsg = ($postAttemptsLeft > 0)
                        ? " Anda masih memiliki sisa {$postAttemptsLeft}x kesempatan coba ulang untuk meningkatkan skor (nilai tertinggi otomatis disimpan)."
                        : " Kesempatan pengerjaan telah habis.";
                    $msg = "Kuis Modul selesai dengan nilai {$score} (Belum memenuhi passing grade 70).{$extraMsg} Silakan pelajari lembar review di bawah ini.";
                }
            }

            return redirect()->to(route_to('workspace.participant.quiz.take', (string) $quiz['id']) . '?attempt=' . $attemptId)
                ->with('success', $msg);
        } catch (Throwable $e) {
            log_message('error', 'submitQuiz failed: {message}', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function startLesson(int $lessonId)
    {
        return $this->runAction(fn() => $this->learning->startLesson($this->userId(), $lessonId), 'Lesson dibuka.');
    }

    public function completeLesson(int $lessonId)
    {
        $userId = $this->userId();
        $db = db_connect();

        $lesson = $db->table('lessons')->where('id', $lessonId)->get()->getRowArray();
        if (! $lesson) {
            return redirect()->back()->with('error', 'Materi tidak ditemukan.');
        }

        $module = $db->table('learning_modules')->where('id', (int) $lesson['module_id'])->get()->getRowArray();
        $classId = (int) ($module['class_id'] ?? 0);

        try {
            $this->learning->completeLesson($userId, $lessonId);

            // Re-resolve state to determine intelligent next destination
            $state = $this->resolveClassLearningState($classId, $userId);

            if ($state['stateCode'] === 'in_learning' && ! empty($state['current_step']['item']['id'])) {
                $nextLessonId = (int) $state['current_step']['item']['id'];
                return redirect()->to(route_to('workspace.participant.lesson.detail', (string) $nextLessonId))
                    ->with('success', 'Materi selesai! Melanjutkan ke materi: ' . esc($state['current_step']['title']));
            }

            if ($state['stateCode'] === 'module_quiz_required' && ! empty($state['current_step']['item']['id'])) {
                $quizId = (int) $state['current_step']['item']['id'];
                return redirect()->to(route_to('workspace.participant.quiz.take', (string) $quizId))
                    ->with('info', 'Materi modul selesai! Silakan selesaikan Quiz Modul untuk membuka modul berikutnya.');
            }

            if ($state['stateCode'] === 'assignment_required' && ! empty($state['current_step']['item']['id'])) {
                $asgId = (int) $state['current_step']['item']['id'];
                return redirect()->to(route_to('workspace.participant.assignment.submission', (string) $classId) . '?assignment_id=' . $asgId)
                    ->with('info', 'Materi modul selesai! Silakan selesaikan tugas mandiri berikut.');
            }

            if ($state['stateCode'] === 'post_test_required' && ! empty($state['current_step']['item']['id'])) {
                $postTestId = (int) $state['current_step']['item']['id'];
                return redirect()->to(route_to('workspace.participant.quiz.take', (string) $postTestId))
                    ->with('success', 'Seluruh modul pembelajaran telah selesai! Silakan selesaikan Post-Test evaluasi akhir.');
            }

            return redirect()->to(route_to('workspace.participant.study', (string) $classId))
                ->with('success', 'Materi selesai dipelajari.');
        } catch (Throwable $e) {
            log_message('error', 'completeLesson failed: {message}', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function certificates()
    {
        $userId = $this->userId();
        $db = db_connect();

        $classCerts = $db->table('certificates c')
            ->select('c.*, lc.name AS class_name, courses.title AS course_title, NULL AS event_title, \'class\' AS cert_category')
            ->join('enrollments e', 'e.id = c.source_id AND c.source_type = \'learning_enrollment\'')
            ->join('learning_classes lc', 'lc.id = e.class_id')
            ->join('courses', 'courses.id = lc.course_id')
            ->where('c.user_id', $userId)
            ->whereIn('c.status', ['pending', 'issued'])
            ->get()->getResultArray();

        $eventCerts = $db->table('certificates c')
            ->select('c.*, NULL AS class_name, NULL AS course_title, e.title AS event_title, \'event\' AS cert_category')
            ->join('event_registrations er', 'er.id = c.source_id AND c.source_type = \'event_registration\'')
            ->join('events e', 'e.id = er.event_id')
            ->where('c.user_id', $userId)
            ->whereIn('c.status', ['pending', 'issued'])
            ->get()->getResultArray();

        $certificates = array_merge($classCerts, $eventCerts);
        usort($certificates, static fn($a, $b) => strtotime((string) ($b['issued_at'] ?: ($b['created_at'] ?? 'now'))) <=> strtotime((string) ($a['issued_at'] ?: ($a['created_at'] ?? 'now'))));

        // Ambil data seluruh pendaftaran kelas peserta untuk memantau status eligibilitas sertifikat
        $enrollmentRows = $db->table('enrollments e')
            ->select('e.*, lc.name AS class_name, lc.code AS class_code, lc.passing_grade, lc.certificate_enabled, courses.title AS course_title')
            ->join('learning_classes lc', 'lc.id = e.class_id')
            ->join('courses', 'courses.id = lc.course_id')
            ->where('e.user_id', $userId)
            ->whereIn('e.status', ['active', 'completed'])
            ->get()->getResultArray();

        $issuedClassEnrollmentIds = array_map('intval', array_filter(array_column($classCerts, 'source_id')));

        $eligibilityList = [];
        foreach ($enrollmentRows as $enr) {
            $enrId = (int) $enr['id'];
            $isIssued = in_array($enrId, $issuedClassEnrollmentIds, true);
            $hasApproval = (bool) $db->table('approvals')->where(['resource_type' => 'certificate', 'resource_id' => $enrId])->countAllResults();

            $prog = $this->learning->calculateEnrollmentProgress($enrId);
            $finalScore = (float) ($enr['final_score'] ?? 0);
            $passingGrade = (float) ($enr['passing_grade'] ?? 70.0);
            $certEnabled = (int) ($enr['certificate_enabled'] ?? 0) === 1;

            $unmetReasons = [];
            if (! $certEnabled) {
                $unmetReasons[] = 'Kelas ini tidak mengaktifkan fitur penerbitan sertifikat.';
            } else {
                if ($prog['overall_percent'] < 100.0) {
                    $unmetReasons[] = 'Kurikulum materi & kuis belum tuntas 100% (saat ini ' . $prog['overall_percent'] . '%).';
                }
                if ($finalScore < $passingGrade) {
                    $unmetReasons[] = 'Nilai akhir (' . number_format($finalScore, 1) . ') belum mencapai batas kelulusan passing grade (' . number_format($passingGrade, 1) . ').';
                }
            }

            $eligibilityList[] = [
                'enrollment_id'       => $enrId,
                'class_id'            => (int) $enr['class_id'],
                'class_name'          => $enr['class_name'],
                'class_code'          => $enr['class_code'],
                'course_title'        => $enr['course_title'],
                'is_cert_enabled'     => $certEnabled,
                'is_issued'           => $isIssued,
                'is_pending_approval' => (! $isIssued && ($enr['certificate_eligible_at'] !== null || $hasApproval)),
                'is_eligible'         => ($certEnabled && $prog['overall_percent'] >= 100.0 && $finalScore >= $passingGrade),
                'final_score'         => $finalScore,
                'passing_grade'       => $passingGrade,
                'progress_percent'    => $prog['overall_percent'],
                'unmet_reasons'       => $unmetReasons,
            ];
        }

        // Ambil data registrasi event peserta yang mengaktifkan sertifikat
        $issuedEventRegistrationIds = array_map('intval', array_filter(array_column($eventCerts, 'source_id')));
        $eventRegRows = $db->table('event_registrations er')
            ->select('er.*, ev.title AS event_title, ev.slug AS event_slug, ev.start_at, ev.end_at, ev.type AS event_type, ev.certificate_enabled, att.status AS attendance_status, att.recorded_at AS attendance_recorded_at')
            ->join('events ev', 'ev.id = er.event_id')
            ->join('attendances att', 'att.event_registration_id = er.id', 'left')
            ->where('er.user_id', $userId)
            ->where('ev.certificate_enabled', 1)
            ->where('er.status !=', 'cancelled')
            ->where('ev.deleted_at IS NULL')
            ->get()->getResultArray();

        $eventEligibilityList = [];
        $assessmentSvc = new \App\Services\EventAssessmentService();
        foreach ($eventRegRows as $er) {
            $erId = (int) $er['id'];
            $evId = (int) $er['event_id'];
            $isIssued = in_array($erId, $issuedEventRegistrationIds, true);
            $isPresent = ($er['attendance_status'] ?? '') === 'present';

            // Evaluasi mode mandiri pasca-acara jika ada
            $spProgress = $assessmentSvc->getSelfPacedProgress($evId, $userId, $erId);
            $isEligible = $isPresent || ! empty($spProgress['is_eligible_for_cert']);

            $eventEligibilityList[] = [
                'registration_id'   => $erId,
                'event_id'          => $evId,
                'event_title'       => $er['event_title'],
                'event_slug'        => $er['event_slug'],
                'event_type'        => $er['event_type'],
                'attendance_status' => $er['attendance_status'] ?? 'belum_hadir',
                'is_issued'         => $isIssued,
                'is_eligible'       => $isEligible,
                'is_self_paced'     => ! empty($spProgress['is_self_paced_enabled']),
                'can_claim'         => (! $isIssued && $isEligible),
            ];
        }

        return view('main/workspace/pages/sertifikat', [
            'title'                => 'Sertifikat Saya | Workspace BegawiPengadaan',
            'pageTitle'            => 'Sertifikat Saya',
            'breadcrumbTail'       => [['label' => 'Sertifikat Saya']],
            'certificates'         => $certificates,
            'eligibilityList'      => $eligibilityList,
            'eventEligibilityList' => $eventEligibilityList,
        ]);
    }

    public function certificateDetail(string $id)
    {
        $userId = $this->userId();
        $db = db_connect();

        $certRow = $db->table('certificates')
            ->where('id', (int) $id)
            ->where('user_id', $userId)
            ->whereIn('status', ['pending', 'issued'])
            ->get()->getRowArray();

        if (! $certRow) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Sertifikat tidak ditemukan.');
        }

        if (($certRow['source_type'] ?? '') === 'event_registration') {
            $certificate = $db->table('certificates c')
                ->select('c.*, NULL AS class_name, NULL AS course_title, e.title AS event_title, \'event\' AS cert_category')
                ->join('event_registrations er', 'er.id = c.source_id AND c.source_type = \'event_registration\'', 'left')
                ->join('events e', 'e.id = er.event_id', 'left')
                ->where('c.id', (int) $id)
                ->where('c.user_id', $userId)
                ->get()->getRowArray();
        } else {
            $certificate = $db->table('certificates c')
                ->select('c.*, lc.name AS class_name, courses.title AS course_title, NULL AS event_title, \'class\' AS cert_category')
                ->join('enrollments e', 'e.id = c.source_id AND c.source_type = \'learning_enrollment\'', 'left')
                ->join('learning_classes lc', 'lc.id = e.class_id', 'left')
                ->join('courses', 'courses.id = lc.course_id', 'left')
                ->where('c.id', (int) $id)
                ->where('c.user_id', $userId)
                ->get()->getRowArray();
        }

        if (! $certificate) {
            $certificate = $certRow;
        }

        return view('main/workspace/pages/sertifikat', [
            'pageTitle'      => 'Detail Sertifikat',
            'breadcrumbTail' => [['label' => 'Sertifikat Saya', 'url' => route_to('workspace.participant.certificates')], ['label' => 'Detail']],
            'title'          => 'Detail Sertifikat | Workspace BegawiPengadaan',
            'certificates'   => [$certificate],
        ]);
    }

    /**
     * Resolves complete modular learning journey state for a participant in a class.
     * Enforces:
     *  1. Pre-test requirement (configurable, blocks modules if uncompleted)
     *  2. Sequential module & lesson unlocking
     *  3. Module quiz requirement (configurable, blocks next module if uncompleted)
     *  4. Module assignment requirement (configurable, optional)
     *  5. Post-test requirement (configurable, unlocked only when all modules completed)
     *  6. Evaluation passing grade & certificate approval pipeline
     *
     * @return array<string, mixed>
     */
    /**
     * Batch pre-fetch seluruh konteks pembelajaran untuk daftar kelas sekaligus guna mengeliminasi N+1 queries.
     *
     * @param list<int> $classIds
     * @return array<int, array<string, mixed>>
     */
    private function prefetchClassLearningData(array $classIds, int $userId): array
    {
        $classIds = array_values(array_unique(array_filter(array_map('intval', $classIds), static fn(int $id): bool => $id > 0)));
        if ($classIds === [] || $userId <= 0) {
            return [];
        }

        $db = db_connect();

        // 1. Classes & Course & Program
        $classRows = $db->table('learning_classes lc')
            ->select('lc.*, lc.cover_url AS class_cover_url, lfa.path AS class_cover_path, courses.title AS course_title, courses.slug AS course_slug, courses.summary AS course_summary, courses.description AS course_description, courses.level AS course_level, courses.duration_minutes, courses.cover_url AS course_cover_url, courses.target_audience AS course_target_audience, courses.learning_objectives AS course_learning_objectives, courses.prerequisites AS course_prerequisites, programs.title AS program_title, programs.slug AS program_slug, programs.cover_url AS program_cover_url, fa.path AS cover_path')
            ->join('courses', 'courses.id = lc.course_id', 'left')
            ->join('programs', 'programs.id = courses.program_id', 'left')
            ->join('file_assets lfa', 'lfa.id = lc.cover_file_id', 'left')
            ->join('file_assets fa', 'fa.id = courses.cover_file_id', 'left')
            ->whereIn('lc.id', $classIds)
            ->get()->getResultArray();

        $out = [];
        foreach ($classRows as $cr) {
            $cid = (int) $cr['id'];
            $out[$cid] = [
                'class'                        => $cr,
                'trainers'                     => [],
                'enrollment'                   => null,
                'preTest'                      => null,
                'postTest'                     => null,
                'lessonQuizzes'                => [],
                'allQuizAttemptsByQuizId'      => [],
                'assignments'                  => [],
                'assignmentSubmissionsByAsgId' => [],
                'modules'                      => [],
                'lessons'                      => [],
                'progressMap'                  => [],
                'certificate'                  => null,
                'approval'                     => null,
            ];
        }
        if ($out === []) {
            return [];
        }

        // 2. Trainers
        $trainerRows = $db->table('class_trainers ct')
            ->select('ct.class_id, ct.user_id, ct.assigned_at, ct.status AS trainer_status, ct.role AS trainer_role, u.name, u.email, u.phone, u.profile_type')
            ->join('users u', 'u.id = ct.user_id')
            ->whereIn('ct.class_id', $classIds)
            ->where('ct.status', 'active')
            ->get()->getResultArray();
        foreach ($trainerRows as $tr) {
            $cid = (int) $tr['class_id'];
            if (isset($out[$cid])) {
                unset($tr['class_id']);
                $out[$cid]['trainers'][] = $tr;
            }
        }

        // 3. Enrollments for this user
        $enrollRows = $db->table('enrollments')
            ->whereIn('class_id', $classIds)
            ->where('user_id', $userId)
            ->get()->getResultArray();
        $enrollmentToClass = [];
        $enrollmentIds     = [];
        foreach ($enrollRows as $er) {
            $cid = (int) $er['class_id'];
            $eid = (int) $er['id'];
            if (isset($out[$cid])) {
                $out[$cid]['enrollment'] = $er;
                $enrollmentToClass[$eid] = $cid;
                $enrollmentIds[]         = $eid;
            }
        }

        // 4. All published quizzes (pre_test, post_test, lesson_quiz)
        $quizRows = $db->table('quizzes q')
            ->select('q.*, l.status AS lesson_status, m.status AS module_status')
            ->join('lessons l', 'l.id = q.lesson_id', 'left')
            ->join('learning_modules m', 'm.id = l.module_id', 'left')
            ->whereIn('q.class_id', $classIds)
            ->where('q.status', 'published')
            ->orderBy('q.id', 'ASC')
            ->get()->getResultArray();
        foreach ($quizRows as $qr) {
            $cid   = (int) $qr['class_id'];
            $qType = (string) ($qr['type'] ?? '');
            if (! isset($out[$cid])) {
                continue;
            }
            $lessonSt = $qr['lesson_status'] ?? null;
            $modSt    = $qr['module_status'] ?? null;
            unset($qr['lesson_status'], $qr['module_status']);

            if ($qType === 'pre_test' && $out[$cid]['preTest'] === null) {
                $out[$cid]['preTest'] = $qr;
            } elseif ($qType === 'post_test' && $out[$cid]['postTest'] === null) {
                $out[$cid]['postTest'] = $qr;
            } elseif ($qType === 'lesson_quiz') {
                if ($qr['lesson_id'] === null || ($lessonSt === 'published' && $modSt === 'published')) {
                    $out[$cid]['lessonQuizzes'][] = $qr;
                }
            }
        }

        // 5. Assignments
        $asgRows = $db->table('assignments a')
            ->select('a.*')
            ->join('lessons l', 'l.id = a.lesson_id', 'left')
            ->join('learning_modules m', 'm.id = l.module_id', 'left')
            ->whereIn('a.class_id', $classIds)
            ->where('a.status', 'published')
            ->groupStart()
                ->where('a.lesson_id IS NULL', null, false)
                ->orGroupStart()
                    ->where('l.status', 'published')
                    ->where('m.status', 'published')
                ->groupEnd()
            ->groupEnd()
            ->orderBy('a.due_at', 'ASC')
            ->orderBy('a.id', 'ASC')
            ->get()->getResultArray();
        foreach ($asgRows as $ar) {
            $cid = (int) $ar['class_id'];
            if (isset($out[$cid])) {
                $out[$cid]['assignments'][] = $ar;
            }
        }

        // 6. Modules & Lessons
        $modRows = $db->table('learning_modules')
            ->whereIn('class_id', $classIds)
            ->where('status', 'published')
            ->orderBy('sort_order', 'ASC')
            ->get()->getResultArray();
        foreach ($modRows as $mr) {
            $cid = (int) $mr['class_id'];
            if (isset($out[$cid])) {
                $out[$cid]['modules'][] = $mr;
            }
        }

        $lessonRows = $db->table('lessons l')
            ->select('l.*, learning_modules.class_id AS mod_class_id, learning_modules.sort_order AS module_order')
            ->join('learning_modules', 'learning_modules.id = l.module_id')
            ->whereIn('learning_modules.class_id', $classIds)
            ->where('l.status', 'published')
            ->where('learning_modules.status', 'published')
            ->orderBy('learning_modules.sort_order', 'ASC')
            ->orderBy('l.sort_order', 'ASC')
            ->get()->getResultArray();
        foreach ($lessonRows as $lr) {
            $cid = (int) $lr['mod_class_id'];
            unset($lr['mod_class_id']);
            if (isset($out[$cid])) {
                $out[$cid]['lessons'][] = $lr;
            }
        }

        // 7. Enrollment-scoped bulk data (quiz_attempts, submissions, learning_progress, certificates, approvals)
        if ($enrollmentIds !== []) {
            $qaRows = $db->table('quiz_attempts')
                ->whereIn('enrollment_id', $enrollmentIds)
                ->orderBy('attempt_number', 'DESC')
                ->get()->getResultArray();
            foreach ($qaRows as $qa) {
                $cid = $enrollmentToClass[(int) $qa['enrollment_id']] ?? 0;
                $qid = (int) $qa['quiz_id'];
                if ($cid > 0 && isset($out[$cid])) {
                    $out[$cid]['allQuizAttemptsByQuizId'][$qid][] = $qa;
                }
            }

            $subRows = $db->table('assignment_submissions')
                ->whereIn('enrollment_id', $enrollmentIds)
                ->orderBy('attempt_number', 'ASC')
                ->get()->getResultArray();
            foreach ($subRows as $sr) {
                $cid = $enrollmentToClass[(int) $sr['enrollment_id']] ?? 0;
                $aid = (int) $sr['assignment_id'];
                if ($cid > 0 && isset($out[$cid])) {
                    $out[$cid]['assignmentSubmissionsByAsgId'][$aid][] = $sr;
                }
            }

            $progRows = $db->table('learning_progress')
                ->select('enrollment_id, lesson_id, status, progress_percent, started_at, completed_at')
                ->whereIn('enrollment_id', $enrollmentIds)
                ->get()->getResultArray();
            foreach ($progRows as $pr) {
                $cid = $enrollmentToClass[(int) $pr['enrollment_id']] ?? 0;
                $lid = (int) $pr['lesson_id'];
                if ($cid > 0 && isset($out[$cid])) {
                    unset($pr['enrollment_id']);
                    $out[$cid]['progressMap'][$lid] = $pr;
                }
            }

            $certRows = $db->table('certificates')
                ->where('source_type', 'learning_enrollment')
                ->whereIn('source_id', $enrollmentIds)
                ->get()->getResultArray();
            foreach ($certRows as $cr) {
                $cid = $enrollmentToClass[(int) $cr['source_id']] ?? 0;
                if ($cid > 0 && isset($out[$cid]) && $out[$cid]['certificate'] === null) {
                    $out[$cid]['certificate'] = $cr;
                }
            }

            $appRows = $db->table('approvals')
                ->where('resource_type', 'certificate')
                ->whereIn('resource_id', $enrollmentIds)
                ->get()->getResultArray();
            foreach ($appRows as $apr) {
                $cid = $enrollmentToClass[(int) $apr['resource_id']] ?? 0;
                if ($cid > 0 && isset($out[$cid]) && $out[$cid]['approval'] === null) {
                    $out[$cid]['approval'] = $apr;
                }
            }
        }

        return $out;
    }

    public function resolveClassLearningState(int $classId, int $userId, ?array $preloaded = null): array
    {
        $db = db_connect();
        $hasPre = is_array($preloaded);

        // 1. Class & Course & Program Context
        if ($hasPre && isset($preloaded['class'])) {
            $class = $preloaded['class'];
        } else {
            $class = $db->table('learning_classes lc')
                ->select('lc.*, lc.cover_url AS class_cover_url, lfa.path AS class_cover_path, courses.title AS course_title, courses.slug AS course_slug, courses.summary AS course_summary, courses.description AS course_description, courses.level AS course_level, courses.duration_minutes, courses.cover_url AS course_cover_url, courses.target_audience AS course_target_audience, courses.learning_objectives AS course_learning_objectives, courses.prerequisites AS course_prerequisites, programs.title AS program_title, programs.slug AS program_slug, programs.cover_url AS program_cover_url, fa.path AS cover_path')
                ->join('courses', 'courses.id = lc.course_id', 'left')
                ->join('programs', 'programs.id = courses.program_id', 'left')
                ->join('file_assets lfa', 'lfa.id = lc.cover_file_id', 'left')
                ->join('file_assets fa', 'fa.id = courses.cover_file_id', 'left')
                ->where('lc.id', $classId)
                ->get()->getRowArray();
        }

        if (! $class) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound('Kelas tidak ditemukan.');
        }

        // 2. Active Trainers
        $trainers = $hasPre
            ? ($preloaded['trainers'] ?? [])
            : $db->table('class_trainers ct')
                ->select('ct.user_id, ct.assigned_at, ct.status AS trainer_status, ct.role AS trainer_role, u.name, u.email, u.phone, u.profile_type')
                ->join('users u', 'u.id = ct.user_id')
                ->where(['ct.class_id' => $classId, 'ct.status' => 'active'])
                ->get()->getResultArray();

        // 3. Participant Enrollment
        $enrollment = $hasPre
            ? ($preloaded['enrollment'] ?? null)
            : $db->table('enrollments')
                ->where(['class_id' => $classId, 'user_id' => $userId])
                ->get()->getRowArray();

        $enrollmentId = $enrollment ? (int) $enrollment['id'] : 0;
        $enrollmentStatus = (string) ($enrollment['status'] ?? 'not_enrolled');

        // 4. Pre-Test & Attempts (Mendukung Nilai Tertinggi & Multi-Attempt)
        $preTest = $hasPre
            ? ($preloaded['preTest'] ?? null)
            : $db->table('quizzes')
                ->where(['class_id' => $classId, 'type' => 'pre_test', 'status' => 'published'])
                ->orderBy('id', 'ASC')
                ->get()->getRowArray();

        $preTestAttempt           = null;
        $preTestBestAttempt       = null;
        $preTestCompleted         = false;
        $preTestAttemptsCount     = 0;
        $preTestLimit             = 1;
        $preTestRemainingAttempts = 0;
        if ($preTest && $enrollmentId > 0) {
            $preTestLimit = (int) ($preTest['attempt_limit'] ?? 1);
            if ($hasPre) {
                $preTestAttempts = array_values(array_filter(
                    $preloaded['allQuizAttemptsByQuizId'][(int) $preTest['id']] ?? [],
                    static fn(array $a): bool => in_array((string) ($a['status'] ?? ''), ['submitted', 'graded', 'passed', 'completed'], true)
                ));
                usort($preTestAttempts, static fn($a, $b) => ((float) ($b['score'] ?? 0) <=> (float) ($a['score'] ?? 0)) ?: ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0)));
            } else {
                $preTestAttempts = $db->table('quiz_attempts')
                    ->where(['quiz_id' => (int) $preTest['id'], 'enrollment_id' => $enrollmentId])
                    ->whereIn('status', ['submitted', 'graded', 'passed', 'completed'])
                    ->orderBy('score', 'DESC')
                    ->get()->getResultArray();
            }
            $preTestAttemptsCount = count($preTestAttempts);
            $preTestRemainingAttempts = max(0, $preTestLimit - $preTestAttemptsCount);
            if (! empty($preTestAttempts)) {
                $preTestBestAttempt = $preTestAttempts[0];
                $preTestCompleted = true;
                $preTestAttempt = $preTestBestAttempt;
            }
        }

        // 5. Post-Test & Attempts (Mendukung Multi-Attempt & Nilai Tertinggi)
        $postTest = $hasPre
            ? ($preloaded['postTest'] ?? null)
            : $db->table('quizzes')
                ->where(['class_id' => $classId, 'type' => 'post_test', 'status' => 'published'])
                ->orderBy('id', 'ASC')
                ->get()->getRowArray();

        $postTestAttempt           = null;
        $postTestBestAttempt       = null;
        $postTestCompleted         = false;
        $postTestAttemptsCount     = 0;
        $postTestLimit             = 1;
        $postTestRemainingAttempts = 0;
        $postTestPassed            = false;

        if ($postTest && $enrollmentId > 0) {
            $postTestLimit = (int) ($postTest['attempt_limit'] ?? 1);
            if ($hasPre) {
                $postTestAttempts = array_values(array_filter(
                    $preloaded['allQuizAttemptsByQuizId'][(int) $postTest['id']] ?? [],
                    static fn(array $a): bool => in_array((string) ($a['status'] ?? ''), ['submitted', 'graded', 'passed', 'completed'], true)
                ));
                usort($postTestAttempts, static fn($a, $b) => ((float) ($b['score'] ?? 0) <=> (float) ($a['score'] ?? 0)) ?: ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0)));
            } else {
                $postTestAttempts = $db->table('quiz_attempts')
                    ->where(['quiz_id' => (int) $postTest['id'], 'enrollment_id' => $enrollmentId])
                    ->whereIn('status', ['submitted', 'graded', 'passed', 'completed'])
                    ->orderBy('score', 'DESC')
                    ->get()->getResultArray();
            }

            $postTestAttemptsCount = count($postTestAttempts);
            $postTestRemainingAttempts = max(0, $postTestLimit - $postTestAttemptsCount);

            if (! empty($postTestAttempts)) {
                $postTestBestAttempt = $postTestAttempts[0]; // Nilai Tertinggi
                $postTestCompleted = true;
                $postTestPassed = ((float) ($postTestBestAttempt['score'] ?? 0) >= 70.0);

                // Latest attempt by attempt_number
                $latestAttempts = $postTestAttempts;
                usort($latestAttempts, static fn($a, $b) => (int) $b['attempt_number'] <=> (int) $a['attempt_number']);
                $postTestAttempt = $latestAttempts[0];
            }
        }

        // 6. Lesson Quizzes & Attempts (Hanya yang berstatus 'published' dan bukan draft)
        $lessonQuizzes = $hasPre
            ? ($preloaded['lessonQuizzes'] ?? [])
            : $db->table('quizzes q')
                ->select('q.*')
                ->join('lessons l', 'l.id = q.lesson_id', 'left')
                ->join('learning_modules m', 'm.id = l.module_id', 'left')
                ->where('q.class_id', $classId)
                ->where('q.type', 'lesson_quiz')
                ->where('q.status', 'published')
                ->groupStart()
                    ->where('q.lesson_id IS NULL', null, false)
                    ->orGroupStart()
                        ->where('l.status', 'published')
                        ->where('m.status', 'published')
                    ->groupEnd()
                ->groupEnd()
                ->orderBy('q.id', 'ASC')
                ->get()->getResultArray();

        $quizAttemptsMap = [];
        if ($lessonQuizzes !== [] && $enrollmentId > 0) {
            if ($hasPre) {
                foreach ($lessonQuizzes as $lq) {
                    $qid = (int) $lq['id'];
                    $valid = array_values(array_filter(
                        $preloaded['allQuizAttemptsByQuizId'][$qid] ?? [],
                        static fn(array $a): bool => in_array((string) ($a['status'] ?? ''), ['submitted', 'graded', 'passed', 'completed'], true)
                    ));
                    if ($valid !== []) {
                        usort($valid, static fn($a, $b) => ((float) ($b['score'] ?? 0) <=> (float) ($a['score'] ?? 0)) ?: ((int) ($a['id'] ?? 0) <=> (int) ($b['id'] ?? 0)));
                        $quizAttemptsMap[$qid] = $valid[0];
                    }
                }
            } else {
                $quizIds = array_map(static fn($q): int => (int) $q['id'], $lessonQuizzes);
                $attempts = $db->table('quiz_attempts')
                    ->where('enrollment_id', $enrollmentId)
                    ->whereIn('quiz_id', $quizIds)
                    ->whereIn('status', ['submitted', 'graded', 'passed', 'completed'])
                    ->orderBy('score', 'DESC')
                    ->get()->getResultArray();
                foreach ($attempts as $att) {
                    $qid = (int) $att['quiz_id'];
                    if (! isset($quizAttemptsMap[$qid])) {
                        $quizAttemptsMap[$qid] = $att;
                    }
                }
            }
        }

        // 7. Assignments & Submissions (Hanya yang berstatus 'published' dan bukan draft)
        $assignments = $hasPre
            ? ($preloaded['assignments'] ?? [])
            : $db->table('assignments a')
                ->select('a.*')
                ->join('lessons l', 'l.id = a.lesson_id', 'left')
                ->join('learning_modules m', 'm.id = l.module_id', 'left')
                ->where('a.class_id', $classId)
                ->where('a.status', 'published')
                ->groupStart()
                    ->where('a.lesson_id IS NULL', null, false)
                    ->orGroupStart()
                        ->where('l.status', 'published')
                        ->where('m.status', 'published')
                    ->groupEnd()
                ->groupEnd()
                ->orderBy('a.due_at', 'ASC')
                ->orderBy('a.id', 'ASC')
                ->get()->getResultArray();

        $assignmentSubmissionsMap = [];
        $assignmentBestSubmissionsMap = [];
        $assignmentAttemptsCountMap = [];
        if ($assignments !== [] && $enrollmentId > 0) {
            if ($hasPre) {
                $subs = [];
                foreach ($assignments as $a) {
                    $aid = (int) $a['id'];
                    foreach ($preloaded['assignmentSubmissionsByAsgId'][$aid] ?? [] as $subRow) {
                        $subs[] = $subRow;
                    }
                }
            } else {
                $asgIds = array_map(static fn($a): int => (int) $a['id'], $assignments);
                $subs = $db->table('assignment_submissions')
                    ->where('enrollment_id', $enrollmentId)
                    ->whereIn('assignment_id', $asgIds)
                    ->orderBy('attempt_number', 'ASC')
                    ->get()->getResultArray();
            }
            foreach ($subs as $sub) {
                $aid = (int) $sub['assignment_id'];
                $assignmentAttemptsCountMap[$aid] = ($assignmentAttemptsCountMap[$aid] ?? 0) + 1;
                $assignmentSubmissionsMap[$aid] = $sub; // latest
                if (! isset($assignmentBestSubmissionsMap[$aid])) {
                    $assignmentBestSubmissionsMap[$aid] = $sub;
                } else {
                    $currBest = $assignmentBestSubmissionsMap[$aid]['score'] !== null ? (float) $assignmentBestSubmissionsMap[$aid]['score'] : -1.0;
                    $thisSc   = $sub['score'] !== null ? (float) $sub['score'] : -1.0;
                    if ($thisSc > $currBest) {
                        $assignmentBestSubmissionsMap[$aid] = $sub;
                    }
                }
            }
        }

        // 8. Modules & Lessons
        $moduleRows = $hasPre
            ? ($preloaded['modules'] ?? [])
            : $db->table('learning_modules m')
                ->select('m.*')
                ->where(['m.class_id' => $classId, 'm.status' => 'published'])
                ->orderBy('m.sort_order', 'ASC')
                ->get()->getResultArray();

        $lessonRows = $hasPre
            ? ($preloaded['lessons'] ?? [])
            : $db->table('lessons l')
                ->select('l.*, learning_modules.sort_order AS module_order')
                ->join('learning_modules', 'learning_modules.id = l.module_id')
                ->where(['learning_modules.class_id' => $classId, 'l.status' => 'published', 'learning_modules.status' => 'published'])
                ->orderBy('learning_modules.sort_order', 'ASC')
                ->orderBy('l.sort_order', 'ASC')
                ->get()->getResultArray();

        $lessonIds = array_map(static fn($l): int => (int) $l['id'], $lessonRows);
        if ($enrollmentId > 0) {
            $progressMap = $hasPre ? ($preloaded['progressMap'] ?? []) : $this->loadProgressMap($enrollmentId, $lessonIds);
        } else {
            $progressMap = [];
        }

        // Build Modules Structure and compute Sequential Unlocking
        $lessonsByModule = [];
        foreach ($lessonRows as $l) {
            $mid = (int) $l['module_id'];
            $lessonsByModule[$mid][] = $l;
        }

        $allLessonsCount = count($lessonRows);
        $completedLessonsCount = 0;
        foreach ($progressMap as $prog) {
            if (($prog['status'] ?? '') === 'completed') {
                $completedLessonsCount++;
            }
        }

        // Pre-Test gate: if pre-test exists and is not completed, modules are locked
        $preTestBlocksModules = ($preTest !== null && ! $preTestCompleted);
        $prevModuleCompleted = ! $preTestBlocksModules;
        $activeItemFound = false;
        $nextActionItem = null;

        // Anti-Bypass Guard: Post-Test adalah wajib kelulusan kurikulum PBJ (60% bobot).
        // Jika pendaftaran tercatat 'completed' namun Post-Test wajib belum pernah diselesaikan,
        // maka status kelulusan tersebut tidak sah (bypass anomali) dan dinormalkan kembali ke 'active'.
        $hasMandatoryPostTest = ($postTest !== null && (int) ($postTest['is_required'] ?? 1) === 1);
        if ($enrollmentStatus === 'completed' && $hasMandatoryPostTest && ! $postTestCompleted) {
            $enrollmentStatus = 'active';
            $isGraduated = false;
            if ($enrollmentId > 0) {
                $db->table('enrollments')->where('id', $enrollmentId)->update([
                    'status'                  => 'active',
                    'final_score'             => null,
                    'passed_at'               => null,
                    'certificate_eligible_at' => null,
                    'completed_at'            => null,
                    'updated_at'              => date('Y-m-d H:i:s'),
                ]);
            }
            if ($enrollment) {
                $enrollment['status'] = 'active';
                $enrollment['final_score'] = null;
                $enrollment['passed_at'] = null;
            }
        } else {
            $isGraduated = ($enrollmentStatus === 'completed' || ! empty($enrollment['passed_at']));
        }
        $hasReachedPostTest = $isGraduated || $postTestCompleted || ($postTestAttemptsCount > 0);

        if (! $isGraduated && ! $hasReachedPostTest && $preTestBlocksModules && $enrollmentStatus === 'active') {
            $activeItemFound = true;
            $nextActionItem = [
                'type'  => 'pre_test',
                'title' => $preTest['title'] ?? 'Pre-Test',
                'item'  => $preTest,
            ];
        }

        $modulesTree = [];
        foreach ($moduleRows as $mIdx => $m) {
            $mid = (int) $m['id'];
            $modLessons = $lessonsByModule[$mid] ?? [];
            $modLessonIds = array_map(static fn($l): int => (int) $l['id'], $modLessons);

            // Match quiz to this module
            $modQuiz = null;
            foreach ($lessonQuizzes as $q) {
                if (! empty($q['lesson_id']) && in_array((int) $q['lesson_id'], $modLessonIds, true)) {
                    $modQuiz = $q;
                    break;
                }
            }
            if ($modQuiz === null && count($lessonQuizzes) > $mIdx && empty($lessonQuizzes[$mIdx]['lesson_id'])) {
                $modQuiz = $lessonQuizzes[$mIdx];
            }

            // Match assignment to this module
            $modAssignment = null;
            foreach ($assignments as $a) {
                if (! empty($a['lesson_id']) && in_array((int) $a['lesson_id'], $modLessonIds, true)) {
                    $modAssignment = $a;
                    break;
                }
            }
            if ($modAssignment === null) {
                $unassignedAssignments = array_values(array_filter($assignments, static fn($a) => empty($a['lesson_id'])));
                $unassignedCount = count($unassignedAssignments);
                if ($unassignedCount > 0) {
                    if ($unassignedCount >= count($moduleRows)) {
                        if (isset($unassignedAssignments[$mIdx])) {
                            $modAssignment = $unassignedAssignments[$mIdx];
                        }
                    } elseif ($mIdx === count($moduleRows) - 1) {
                        // Capstone class-level assignment belongs to the final module
                        $modAssignment = $unassignedAssignments[0];
                    }
                }
            }

            $isModuleUnlocked = $hasReachedPostTest || $isGraduated || ($enrollmentStatus === 'active' && $prevModuleCompleted);
            $moduleLessonsData = [];
            $allModLessonsDone = true;
            $prevLessonDone = true;

            foreach ($modLessons as $l) {
                $lid = (int) $l['id'];
                $prog = $progressMap[$lid] ?? null;
                $pStatus = (string) ($prog['status'] ?? 'not_started');
                $isLessonCompleted = $hasReachedPostTest || $isGraduated || ($pStatus === 'completed');

                $isLessonUnlocked = $hasReachedPostTest || $isGraduated || $isLessonCompleted || ($isModuleUnlocked && $prevLessonDone);
                $isLessonActive = false;

                if (! $isLessonCompleted) {
                    $allModLessonsDone = false;
                    if ($isLessonUnlocked && ! $activeItemFound && $enrollmentStatus === 'active') {
                        $isLessonActive = true;
                        $activeItemFound = true;
                        $nextActionItem = [
                            'type'   => 'lesson',
                            'title'  => $l['title'],
                            'item'   => $l,
                            'module' => $m,
                        ];
                    }
                }

                $moduleLessonsData[] = [
                    'id'           => $lid,
                    'title'        => $l['title'],
                    'content_type' => $l['content_type'],
                    'sort_order'   => (int) $l['sort_order'],
                    'status'       => ($isGraduated || $hasReachedPostTest) ? 'completed' : $pStatus,
                    'is_completed' => $isLessonCompleted,
                    'is_unlocked'  => $isLessonUnlocked,
                    'is_active'    => $isLessonActive,
                    'progress'     => $prog,
                    'raw'          => $l,
                ];

                $prevLessonDone = $isLessonCompleted;
            }

            // Quiz state for this module
            $quizData = null;
            $isQuizCompleted = true;
            if ($modQuiz !== null) {
                $qid = (int) $modQuiz['id'];
                $qAttempt = $quizAttemptsMap[$qid] ?? null;
                $isQuizCompleted = $hasReachedPostTest || $isGraduated || ($qAttempt !== null);
                $isQuizUnlocked = $hasReachedPostTest || $isGraduated || $isQuizCompleted || ($isModuleUnlocked && $allModLessonsDone);
                $isQuizActive = false;

                if (! $isGraduated && ! $hasReachedPostTest && $isQuizUnlocked && ! $isQuizCompleted && ! $activeItemFound && $enrollmentStatus === 'active') {
                    $isQuizActive = true;
                    $activeItemFound = true;
                    $nextActionItem = [
                        'type'   => 'quiz',
                        'title'  => $modQuiz['title'],
                        'item'   => $modQuiz,
                        'module' => $m,
                    ];
                }

                $qScore = ($qAttempt && $qAttempt['score'] !== null) ? (float) $qAttempt['score'] : null;
                $quizData = [
                    'id'           => $qid,
                    'title'        => $modQuiz['title'],
                    'is_required'  => (bool) ($modQuiz['is_required'] ?? 0),
                    'is_unlocked'  => $isQuizUnlocked,
                    'is_completed' => $isQuizCompleted,
                    'is_active'    => $isQuizActive,
                    'attempt'      => $qAttempt,
                    'score'        => $qScore,
                    'is_passed'    => ($qScore !== null && $qScore >= 70.0),
                    'raw'          => $modQuiz,
                ];
            }

            // Assignment state for this module
            $asgData = null;
            $isAsgSatisfied = true;
            if ($modAssignment !== null) {
                $aid = (int) $modAssignment['id'];
                $aSubLatest = $assignmentSubmissionsMap[$aid] ?? null;
                $aSubBest   = $assignmentBestSubmissionsMap[$aid] ?? $aSubLatest;
                $aSubScore  = ($aSubBest && $aSubBest['score'] !== null) ? (float) $aSubBest['score'] : ($aSubLatest && $aSubLatest['score'] !== null ? (float) $aSubLatest['score'] : null);

                $isSubDone = $aSubLatest !== null && in_array($aSubLatest['status'], ['submitted', 'in_review', 'graded'], true);
                $isAsgRequired = (bool) ($modAssignment['is_required'] ?? 0);
                if ($isAsgRequired && ! $isSubDone && ! $isGraduated && ! $hasReachedPostTest) {
                    $isAsgSatisfied = false;
                }
                $isAsgUnlocked = $hasReachedPostTest || $isGraduated || $isSubDone || ($isModuleUnlocked && $allModLessonsDone);
                $isAsgActive = false;

                if (! $isGraduated && ! $hasReachedPostTest && $isAsgUnlocked && ! $isSubDone && ! $activeItemFound && $enrollmentStatus === 'active') {
                    $isAsgActive = true;
                    $activeItemFound = true;
                    $nextActionItem = [
                        'type'   => 'assignment',
                        'title'  => $modAssignment['title'],
                        'item'   => $modAssignment,
                        'module' => $m,
                    ];
                }

                $asgData = [
                    'id'                => $aid,
                    'title'             => $modAssignment['title'],
                    'is_required'       => $isAsgRequired,
                    'is_unlocked'       => $isAsgUnlocked,
                    'is_submitted'      => $isSubDone,
                    'is_active'         => $isAsgActive,
                    'submission'        => $aSubBest ?? $aSubLatest,
                    'latest_submission' => $aSubLatest,
                    'best_submission'   => $aSubBest,
                    'score'             => $aSubScore,
                    'attempts_count'    => $assignmentAttemptsCountMap[$aid] ?? 0,
                    'is_passed'         => ($aSubScore !== null && $aSubScore >= 70.0),
                    'raw'               => $modAssignment,
                ];
            }

            // Modul selesai jika:
            // 1. Sudah lulus atau sudah mencapai tahap review post-test ($hasReachedPostTest)
            // ATAU
            // 2. Dalam progres normal: seluruh materi tuntas DAN kuis modul tuntas DAN tugas disubmit jika ada
            $isModuleCompleted = $hasReachedPostTest || $isGraduated || ($isModuleUnlocked && $allModLessonsDone && $isQuizCompleted && $isAsgSatisfied);

            $modulesTree[] = [
                'id'           => $mid,
                'title'        => $m['title'],
                'sort_order'   => (int) $m['sort_order'],
                'is_unlocked'  => $isModuleUnlocked,
                'is_completed' => $isModuleCompleted,
                'lessons'      => $moduleLessonsData,
                'quiz'         => $quizData,
                'assignment'   => $asgData,
            ];

            // Next module unlocks only when this module is completed!
            $prevModuleCompleted = $isModuleCompleted;
        }

        $allModulesCompleted = $hasReachedPostTest || $isGraduated || ($prevModuleCompleted && ! $preTestBlocksModules);

        // Post-Test Unlocking
        $isPostTestUnlocked = ($hasReachedPostTest || $isGraduated || $allModulesCompleted) && in_array($enrollmentStatus, ['active', 'completed'], true);
        $isPostTestActive = false;
        if ($postTest !== null) {
            if (! $isGraduated && $isPostTestUnlocked && ! $postTestCompleted && ! $activeItemFound && $enrollmentStatus === 'active') {
                $isPostTestActive = true;
                $activeItemFound = true;
                $nextActionItem = [
                    'type'  => 'post_test',
                    'title' => $postTest['title'] ?? 'Post-Test',
                    'item'  => $postTest,
                ];
            }
        }

        // Graduation Evaluation & Certificate Pipeline
        // Aktivitas tuntas jika peserta sudah lulus atau post-test selesai dan seluruh kuota percobaan telah habis
        $postTestFullyExhausted = ($postTest !== null) && ($postTestPassed || ($postTestCompleted && $postTestRemainingAttempts <= 0));
        $isFinishedAllActivities = $isGraduated || ($allModulesCompleted && $postTestFullyExhausted);
        if ($isFinishedAllActivities && $enrollmentStatus === 'active') {
            try {
                $this->learning->evaluateCompletion($enrollmentId);
                $enrollment = $db->table('enrollments')->where('id', $enrollmentId)->get()->getRowArray() ?: $enrollment;
                $enrollmentStatus = (string) ($enrollment['status'] ?? 'active');
            } catch (Throwable $e) {
                log_message('error', 'evaluateCompletion trigger failed: {message}', ['message' => $e->getMessage()]);
            }
        }

        $certificate = null;
        $approval = null;
        if ($enrollmentId > 0) {
            if ($hasPre) {
                $certificate = $preloaded['certificate'] ?? null;
                $approval    = $preloaded['approval'] ?? null;
            } else {
                $certificate = $db->table('certificates')
                    ->where(['source_type' => 'learning_enrollment', 'source_id' => $enrollmentId])
                    ->get()->getRowArray();
                $approval = $db->table('approvals')
                    ->where(['resource_type' => 'certificate', 'resource_id' => $enrollmentId])
                    ->get()->getRowArray();
            }
        }

        $isPassed = ! empty($enrollment['passed_at']) || ((float) ($enrollment['final_score'] ?? 0) >= (float) ($class['passing_grade'] ?? 70.0));
        $certEnabled = (int) ($class['certificate_enabled'] ?? 0) === 1;

        // Synchronize completed lessons count with actual completed lessons in the tree
        $actualCompletedLessons = 0;
        foreach ($modulesTree as $mTree) {
            foreach ($mTree['lessons'] as $les) {
                if (! empty($les['is_completed'])) {
                    $actualCompletedLessons++;
                }
            }
        }
        $completedLessonsCount = $actualCompletedLessons;

        // Compute overall progress summary
        $totalItems = $allLessonsCount;
        $completedItems = $completedLessonsCount;
        if ($preTest) {
            $totalItems++;
            if ($preTestCompleted) {
                $completedItems++;
            }
        }
        if ($postTest) {
            $totalItems++;
            if ($postTestCompleted) {
                $completedItems++;
            }
        }
        foreach ($modulesTree as $mTree) {
            if (! empty($mTree['quiz'])) {
                $totalItems++;
                if ($mTree['quiz']['is_completed']) {
                    $completedItems++;
                }
            }
            if (! empty($mTree['assignment'])) {
                $totalItems++;
                if ($mTree['assignment']['is_submitted']) {
                    $completedItems++;
                }
            }
        }
        if ($isGraduated) {
            $completedItems = $totalItems;
            $overallPercent = 100.0;
        } else {
            $overallPercent = $totalItems > 0 ? round(($completedItems / $totalItems) * 100, 1) : 0.0;
        }

        // Compute State Code and Dynamic Action CTA
        $stateCode = 'in_learning';
        $cta = [];

        if ($enrollmentStatus === 'not_enrolled') {
            $stateCode = 'not_enrolled';
            $classRow  = $class ?? $db->table('learning_classes')->where('id', $classId)->get()->getRowArray() ?: [];
            $resCount  = (int) $db->table('enrollments')->where('class_id', $classId)->whereIn('status', ['pending', 'active', 'completed'])->countAllResults();
            $win       = \App\Services\LearningService::evaluateClassWindow($classRow, $resCount);
            $cta = [
                'label'    => $win['can_enroll'] ? 'Daftar Kelas Ini' : $win['button_label'],
                'url'      => $win['can_enroll'] ? route_to('workspace.participant.enroll', (string) $classId) : '#',
                'method'   => 'POST',
                'type'     => $win['can_enroll'] ? 'enroll' : 'closed',
                'class'    => $win['can_enroll'] ? 'btn btn-primary' : 'btn btn-secondary disabled',
                'disabled' => ! $win['can_enroll'],
            ];
        } elseif ($enrollmentStatus === 'pending') {
            $stateCode = 'enrollment_pending';
            $cta = [
                'label'    => 'Menunggu Persetujuan Operator',
                'url'      => '#',
                'type'     => 'pending',
                'class'    => 'btn btn-secondary disabled',
                'disabled' => true,
            ];
        } elseif ($isGraduated || $isFinishedAllActivities) {
            if ($isPassed) {
                if ($certificate && $certificate['status'] === 'issued') {
                    $stateCode = 'certificate_issued';
                    $cta = [
                        'label'    => 'Unduh Sertifikat',
                        'url'      => route_to('workspace.participant.certificate.download', (string) $certificate['id']),
                        'type'     => 'certificate_download',
                        'class'    => 'btn btn-success',
                        'disabled' => false,
                    ];
                } elseif ($certEnabled) {
                    $stateCode = 'waiting_certificate';
                    $cta = [
                        'label'    => 'Menunggu Persetujuan Sertifikat',
                        'url'      => '#',
                        'type'     => 'certificate_pending',
                        'class'    => 'btn btn-secondary disabled',
                        'disabled' => true,
                    ];
                } else {
                    $stateCode = 'completed_passed';
                    $cta = [
                        'label'    => 'Pembelajaran Selesai (Lulus)',
                        'url'      => route_to('workspace.participant.study', (string) $classId),
                        'type'     => 'completed',
                        'class'    => 'btn btn-success',
                        'disabled' => false,
                    ];
                }
            } else {
                $stateCode = 'completed_failed';
                $cta = [
                    'label'    => 'Lihat Evaluasi & Review Post-Test',
                    'url'      => $postTest ? route_to('workspace.participant.quiz.take', (string) $postTest['id']) : route_to('workspace.participant.study', (string) $classId),
                    'type'     => 'failed',
                    'class'    => 'btn btn-outline-danger fw-semibold',
                    'disabled' => false,
                ];
            }
        } elseif ($preTestBlocksModules) {
            $stateCode = 'pre_test_required';
            $cta = [
                'label'    => 'Mulai Pre-Test',
                'url'      => route_to('workspace.participant.quiz.take', (string) $preTest['id']),
                'type'     => 'pre_test',
                'class'    => 'btn btn-primary',
                'disabled' => false,
            ];
        } elseif ($postTest !== null && $allModulesCompleted && (! $postTestCompleted || (! $postTestPassed && $postTestRemainingAttempts > 0))) {
            $stateCode = ($postTestAttemptsCount > 0) ? 'post_test_reattempt' : 'post_test_required';
            $cta = [
                'label'    => ($postTestAttemptsCount > 0)
                    ? "Coba Ulang Post-Test (Sisa {$postTestRemainingAttempts}x Kesempatan)"
                    : 'Kerjakan Post-Test',
                'url'      => route_to('workspace.participant.quiz.take', (string) $postTest['id']),
                'type'     => 'post_test',
                'class'    => ($postTestAttemptsCount > 0) ? 'btn btn-warning text-dark fw-bold shadow-sm' : 'btn btn-primary',
                'disabled' => false,
            ];
        } elseif ($nextActionItem && $nextActionItem['type'] === 'lesson') {
            $stateCode = 'in_learning';
            $isFirstLesson = ($completedLessonsCount === 0);
            $cta = [
                'label'    => $isFirstLesson ? 'Mulai Kelas' : 'Lanjutkan Belajar: ' . $nextActionItem['title'],
                'url'      => route_to('workspace.participant.lesson.detail', (string) $nextActionItem['item']['id']),
                'type'     => 'lesson',
                'class'    => 'btn btn-primary',
                'disabled' => false,
            ];
        } elseif ($nextActionItem && $nextActionItem['type'] === 'quiz') {
            $stateCode = 'module_quiz_required';
            $cta = [
                'label'    => 'Kerjakan Quiz: ' . $nextActionItem['title'],
                'url'      => route_to('workspace.participant.quiz.take', (string) $nextActionItem['item']['id']),
                'type'     => 'quiz',
                'class'    => 'btn btn-warning text-dark',
                'disabled' => false,
            ];
        } elseif ($nextActionItem && $nextActionItem['type'] === 'assignment') {
            $stateCode = 'assignment_required';
            $cta = [
                'label'    => 'Submit Assignment: ' . $nextActionItem['title'],
                'url'      => route_to('workspace.participant.assignment.submission', (string) $classId) . '?assignment_id=' . $nextActionItem['item']['id'],
                'type'     => 'assignment',
                'class'    => 'btn btn-info text-dark',
                'disabled' => false,
            ];
        }

        return [
            'class'                  => $class,
            'trainers'               => $trainers,
            'enrollment'             => $enrollment,
            'enrollmentStatus'       => $enrollmentStatus,
            'stateCode'              => $stateCode,
            'cta'                    => $cta,
            'current_step'           => $nextActionItem,
            'pre_test'               => [
                'exists'    => $preTest !== null,
                'quiz'      => $preTest,
                'completed' => $preTestCompleted,
                'attempt'   => $preTestAttempt,
            ],
            'post_test'              => [
                'exists'             => $postTest !== null,
                'quiz'               => $postTest,
                'is_unlocked'        => $isPostTestUnlocked,
                'completed'          => $postTestCompleted,
                'attempt'            => $postTestBestAttempt ?? $postTestAttempt, // Nilai Tertinggi yang digunakan!
                'best_attempt'       => $postTestBestAttempt,
                'latest_attempt'     => $postTestAttempt,
                'attempts_count'     => $postTestAttemptsCount,
                'attempt_limit'      => $postTestLimit,
                'remaining_attempts' => $postTestRemainingAttempts,
                'is_passed'          => $postTestPassed,
            ],
            'modules'                => $modulesTree,
            'has_assignments'        => $assignments !== [],
            'assignments'            => $assignments,
            'all_lessons_count'      => $allLessonsCount,
            'completed_lessons_count' => $completedLessonsCount,
            'overall_percent'        => $overallPercent,
            'is_passed'              => $isPassed,
            'certificate'            => $certificate,
            'approval'               => $approval,
            'certificate_enabled'    => $certEnabled,
        ];
    }

    private function userId(): int
    {
        $id = (int) session()->get('user_id');
        if ($id < 1 || session()->get('isLoggedIn') !== true) {
            throw new \RuntimeException('Silakan masuk terlebih dahulu.');
        }
        return $id;
    }

    private function loadProgressMap(int $enrollmentId, array $lessonIds): array
    {
        if ($lessonIds === []) {
            return [];
        }
        $rows = db_connect()->table('learning_progress')
            ->select('lesson_id, status, progress_percent, started_at, completed_at')
            ->where('enrollment_id', $enrollmentId)
            ->whereIn('lesson_id', $lessonIds)
            ->get()->getResultArray();
        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row['lesson_id']] = $row;
        }
        return $map;
    }

    private function loadModuleTree(int $classId, int $enrollmentId): array
    {
        $moduleRows = db_connect()->table('learning_modules m')
            ->select('m.id AS module_id, m.title AS module_title, m.sort_order AS module_order, l.id AS lesson_id, l.title AS lesson_title, l.sort_order AS lesson_order, l.status AS lesson_status')
            ->join('lessons l', 'l.module_id = m.id AND l.status = \'published\'', 'left')
            ->where('m.class_id', $classId)
            ->where('m.status', 'published')
            ->orderBy('m.sort_order', 'ASC')
            ->orderBy('l.sort_order', 'ASC')
            ->get()->getResultArray();

        $lessonIds = [];
        foreach ($moduleRows as $row) {
            if (! empty($row['lesson_id'])) {
                $lessonIds[] = (int) $row['lesson_id'];
            }
        }
        $progressMap = $this->loadProgressMap($enrollmentId, $lessonIds);

        $modules = [];
        foreach ($moduleRows as $row) {
            $mid = (int) ($row['module_id'] ?? 0);
            if ($mid < 1) {
                continue;
            }
            if (! isset($modules[$mid])) {
                $modules[$mid] = [
                    'id'      => $mid,
                    'title'   => (string) ($row['module_title'] ?? 'Modul'),
                    'order'   => (int) ($row['module_order'] ?? 0),
                    'lessons' => [],
                ];
            }
            if (! empty($row['lesson_id'])) {
                $lid = (int) $row['lesson_id'];
                $modules[$mid]['lessons'][] = [
                    'id'    => $lid,
                    'title' => (string) ($row['lesson_title'] ?? ''),
                    'order' => (int) ($row['lesson_order'] ?? 0),
                    'progress' => $progressMap[$lid] ?? null,
                ];
            }
        }
        $tree = array_values($modules);
        usort($tree, static fn(array $a, array $b): int => $a['order'] <=> $b['order']);
        foreach ($tree as &$mod) {
            usort($mod['lessons'], static fn(array $a, array $b): int => $a['order'] <=> $b['order']);
        }
        unset($mod);
        return $tree;
    }

    private function loadClassContext(string $classId): array
    {
        $row = db_connect()->table('learning_classes lc')
            ->select('lc.id, lc.name AS class_name, lc.code AS class_code, courses.title AS course_title, programs.title AS program_title')
            ->join('courses', 'courses.id = lc.course_id', 'left')
            ->join('programs', 'programs.id = courses.program_id', 'left')
            ->where('lc.id', (int) $classId)
            ->get()->getRowArray();
        return $row ?: [];
    }

    private function loadQuizzesForClass(string $classId): array
    {
        return db_connect()->table('quizzes')
            ->select('id, type, title, attempt_limit, is_required, status')
            ->where('class_id', (int) $classId)
            ->where('status', 'published')
            ->orderBy('type', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
    }

    private function summarizeProgress(int $enrollmentId): array
    {
        $rows = db_connect()->table('learning_progress')
            ->select('status, progress_percent')
            ->where('enrollment_id', $enrollmentId)
            ->get()->getResultArray();
        $total = count($rows);
        $completed = 0;
        $inProgress = 0;
        $percentSum = 0.0;
        foreach ($rows as $row) {
            $percentSum += (float) ($row['progress_percent'] ?? 0);
            if (($row['status'] ?? '') === 'completed') {
                $completed++;
            } elseif (($row['status'] ?? '') === 'in_progress') {
                $inProgress++;
            }
        }
        $overall = $total > 0 ? round($percentSum / $total, 2) : 0.0;
        return [
            'total'      => $total,
            'completed'  => $completed,
            'in_progress' => $inProgress,
            'percent'    => $overall,
        ];
    }

    private function learningPage(string $title, string $description, array $items): string
    {
        return view('main/workspace/pages/pembelajaran', [
            'sectionContent' => [
                'eyebrow' => 'Pembelajaran',
                'description' => $description,
                'cards' => [
                    ['title' => 'Item pembelajaran', 'value' => (string) count($items), 'meta' => 'Data dari enrollment aktif Anda'],
                ],
                'items' => $items ?: ['Belum ada data pembelajaran.'],
            ],
            'pageTitle' => $title,
        ]);
    }

    private function assessmentPage(string $title, string $description, string $classId, string $type): string
    {
        $this->userId();
        $items = db_connect()->table('quizzes')
            ->select('title, status, attempt_limit')
            ->where(['class_id' => $classId, 'type' => $type, 'status' => 'published'])
            ->orderBy('id')->get()->getResultArray();

        return view('main/workspace/pages/penilaian', [
            'sectionContent' => [
                'cards' => [['title' => $title, 'value' => (string) count($items), 'meta' => $description]],
                'items' => array_map(static fn(array $item): string => $item['title'] . ' · ' . $item['status'] . ' · ' . $item['attempt_limit'] . ' percobaan', $items) ?: ['Belum tersedia.'],
            ],
        ]);
    }

    private function runAction(callable $action, string $success)
    {
        try {
            $action();
            return redirect()->back()->with('success', $success);
        } catch (Throwable $e) {
            log_message('error', 'Participant learning action failed: {message}', ['message' => $e->getMessage()]);
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }
}
