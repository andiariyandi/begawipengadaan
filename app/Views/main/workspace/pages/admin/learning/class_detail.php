<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/learning/_nav', ['activeLearningTab' => 'class_detail', 'class' => $class]) ?>

<?php
$classId = (int) $class['id'];
$tabs = [
    ['key' => 'overview', 'label' => 'Ringkasan Kelas', 'icon' => 'fas fa-info-circle'],
    ['key' => 'materi',   'label' => 'Modul & Materi (' . count($modules) . ')', 'icon' => 'fas fa-book'],
    ['key' => 'quiz',     'label' => 'Pre-Test, Quiz & Post-Test (' . count($quizzes) . ')', 'icon' => 'fas fa-tasks'],
    ['key' => 'tugas',    'label' => 'Tugas & Penilaian (' . count($assignments) . ')', 'icon' => 'fas fa-clipboard-check'],
    ['key' => 'peserta',  'label' => 'Peserta (' . count($participants) . ')', 'icon' => 'fas fa-user-graduate'],
    ['key' => 'trainer',  'label' => 'Trainer (' . count($trainers) . ')', 'icon' => 'fas fa-chalkboard-teacher'],
];
?>

<div class="wsh-panel p-3 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <span class="badge bg-primary text-white"><?= esc($class['code']) ?></span>
                <span class="badge bg-light text-dark border"><?= esc($class['program_title'] ?? 'Program') ?></span>
                <span class="badge bg-info-subtle text-info"><?= esc($class['course_title'] ?? 'Course') ?></span>
            </div>
            <h1 class="h5 fw-bold text-navy mb-0"><?= esc($class['name']) ?></h1>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a href="<?= route_to('workspace.admin.learning.classes.edit', $classId) ?>" class="btn btn-sm btn-outline-primary rounded-3">
                <i class="fas fa-edit me-1"></i>Ubah Pengaturan Kelas
            </a>
            <a href="<?= site_url('arena-belajar/course/' . ($class['course_slug'] ?? '')) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-info rounded-3">
                <i class="fas fa-external-link-alt me-1"></i>Pratinjau Course
            </a>
            <a href="<?= route_to('workspace.admin.learning.classes') ?>" class="btn btn-sm btn-light border rounded-3">
                <i class="fas fa-arrow-left me-1"></i>Semua Kelas
            </a>
        </div>
    </div>

    <nav class="ws-cms-tabbar__scroll" aria-label="Tab Studio Kelas">
        <?php foreach ($tabs as $tb): ?>
            <a href="<?= route_to('workspace.admin.learning.classes.detail', $classId) . '?tab=' . $tb['key'] ?>"
               class="btn btn-sm ws-cms-tabbar__item <?= $activeTab === $tb['key'] ? 'btn-primary fw-semibold' : 'btn-light text-dark' ?> rounded-3">
                <i class="<?= esc($tb['icon'], 'attr') ?> me-1"></i><?= esc($tb['label']) ?>
            </a>
        <?php endforeach; ?>
    </nav>
</div>

<?php if ($activeTab === 'overview'): ?>
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="wsh-panel p-4 h-100">
                <h2 class="h6 fw-bold text-navy mb-2">Informasi &amp; Tahapan Batch</h2>
                <p class="small text-muted mb-3"><?= nl2br(esc((string) ($plainDescription ?: 'Belum ada deskripsi khusus batch.'))) ?></p>
                <h3 class="small fw-bold text-uppercase text-muted mb-2">Tahapan Belajar (<?= count($batchStages) ?> Langkah)</h3>
                <div class="list-group list-group-flush">
                    <?php foreach ($batchStages as $stg): ?>
                        <div class="list-group-item px-0">
                            <div class="fw-semibold text-navy"><?= (int) ($stg['number'] ?? 1) ?>. <?= esc($stg['title'] ?? '-') ?></div>
                            <div class="small text-muted"><?= esc($stg['description'] ?? '') ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="wsh-panel p-4 h-100">
                <h2 class="h6 fw-bold text-navy mb-3">Parameter Akademik</h2>
                <ul class="list-unstyled small mb-0 d-flex flex-column gap-2">
                    <li class="d-flex justify-content-between"><span>Status</span><strong class="text-capitalize"><?= esc($class['status']) ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Metode</span><strong class="text-uppercase"><?= esc($class['learning_method'] ?? 'online') ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Passing Grade</span><strong><?= number_format((float) ($class['passing_grade'] ?? 70), 1) ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Bobot Quiz / Tugas / Post</span><strong><?= (int) ($class['quiz_weight'] ?? 20) ?> / <?= (int) ($class['assignment_weight'] ?? 20) ?> / <?= (int) ($class['post_test_weight'] ?? 60) ?>%</strong></li>
                    <li class="d-flex justify-content-between"><span>Buka Daftar</span><strong><?= ! empty($class['registration_open_at']) ? date('d M Y H:i', strtotime((string) $class['registration_open_at'])) : '-' ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Tutup Daftar</span><strong><?= ! empty($class['registration_close_at']) ? date('d M Y H:i', strtotime((string) $class['registration_close_at'])) : '-' ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Mulai Kelas</span><strong><?= ! empty($class['start_at']) ? date('d M Y', strtotime((string) $class['start_at'])) : '-' ?></strong></li>
                    <li class="d-flex justify-content-between"><span>Selesai Kelas</span><strong><?= ! empty($class['end_at']) ? date('d M Y', strtotime((string) $class['end_at'])) : '-' ?></strong></li>
                </ul>
            </div>
        </div>
    </div>

<?php elseif ($activeTab === 'materi'): ?>
    <div class="wsh-panel p-3 mb-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h2 class="h6 fw-bold text-navy mb-0">Kurikulum Modul &amp; Materi Pelajaran</h2>
            <p class="small text-muted mb-0">Dukung konten Teks, Dokumen PDF, Video Embed/URL, dan Tautan Referensi.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-sm btn-outline-primary rounded-3" onclick="wsOpenModuleModal(null)">
                <i class="fas fa-folder-plus me-1"></i>Tambah Modul
            </button>
            <?php if ($modules !== []): ?>
                <button type="button" class="btn btn-sm btn-primary rounded-3" onclick="wsOpenLessonModal(null, <?= (int) $modules[0]['id'] ?>)">
                    <i class="fas fa-plus me-1"></i>Tambah Materi
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($modules)): ?>
        <div class="wsh-panel p-4 text-center text-muted">Belum ada modul pembelajaran. Klik <strong>Tambah Modul</strong> untuk memulai penyusunan kurikulum.</div>
    <?php else: foreach ($modules as $mod):
        $modPayload = json_encode($mod, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
    ?>
        <div class="wsh-panel p-3 mb-3">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-2 border-bottom">
                <div>
                    <span class="badge bg-primary-subtle text-primary me-1">Modul #<?= (int) $mod['sort_order'] ?></span>
                    <span class="fw-bold text-navy"><?= esc($mod['title']) ?></span>
                    <span class="badge <?= ($mod['status'] ?? '') === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?> ms-1"><?= esc(ucfirst((string) ($mod['status'] ?? 'draft'))) ?></span>
                </div>
                <div class="d-flex gap-1">
                    <button type="button" class="btn btn-sm btn-primary rounded-2" onclick="wsOpenLessonModal(null, <?= (int) $mod['id'] ?>)">
                        <i class="fas fa-plus me-1"></i>Materi
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenModuleModal(<?= $modPayload ?>)' title="Ubah Modul"><i class="fas fa-edit"></i></button>
                    <form action="<?= route_to('workspace.admin.learning.classes.module.toggle', $classId, $mod['id']) ?>" method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-warning rounded-2" data-confirm="Ubah status modul ini?" data-title="Ubah Status Modul" data-type="warning" data-btn-text="Ya, Ubah">
                            <i class="fas <?= ($mod['status'] ?? '') === 'published' ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                        </button>
                    </form>
                    <form action="<?= route_to('workspace.admin.learning.classes.module.delete', $classId, $mod['id']) ?>" method="post" class="d-inline">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Hapus Modul &quot;<?= esc($mod['title'], 'attr') ?>&quot;?" data-title="Hapus Modul" data-type="danger" data-btn-text="Ya, Hapus">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </form>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th width="50">Urut</th>
                            <th>Judul Materi</th>
                            <th>Tipe &amp; Lampiran</th>
                            <th>Status</th>
                            <th class="text-end" width="140">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($mod['lessons'])): ?>
                            <tr><td colspan="5" class="text-center text-muted py-3 small">Belum ada materi pada modul ini.</td></tr>
                        <?php else: foreach ($mod['lessons'] as $ls):
                            $lsPayload = json_encode($ls, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                        ?>
                            <tr>
                                <td class="fw-bold">#<?= (int) $ls['sort_order'] ?></td>
                                <td class="fw-semibold text-navy"><?= esc($ls['title']) ?></td>
                                <td class="small">
                                    <span class="badge bg-info-subtle text-info text-uppercase"><?= esc($ls['content_type']) ?></span>
                                    <?php if (! empty($ls['file_original_name'])): ?>
                                        <span class="text-muted ms-1"><i class="fas fa-file-pdf text-danger"></i> <?= esc($ls['file_original_name']) ?></span>
                                    <?php elseif (! empty($ls['external_url'])): ?>
                                        <span class="text-muted ms-1"><?= esc(mb_strimwidth((string) $ls['external_url'], 0, 45, '...')) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="badge <?= ($ls['status'] ?? '') === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= esc(ucfirst((string) ($ls['status'] ?? 'draft'))) ?></span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenLessonModal(<?= $lsPayload ?>, <?= (int) $mod['id'] ?>)'><i class="fas fa-edit"></i></button>
                                    <form action="<?= route_to('workspace.admin.learning.classes.lesson.toggle', $classId, $ls['id']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-warning rounded-2" data-confirm="Ubah status materi ini?" data-title="Ubah Status Materi" data-type="warning" data-btn-text="Ya, Ubah">
                                            <i class="fas <?= ($ls['status'] ?? '') === 'published' ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                        </button>
                                    </form>
                                    <form action="<?= route_to('workspace.admin.learning.classes.lesson.delete', $classId, $ls['id']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Hapus materi &quot;<?= esc($ls['title'], 'attr') ?>&quot;?" data-title="Hapus Materi" data-type="danger" data-btn-text="Ya, Hapus">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endforeach; endif; ?>

<?php elseif ($activeTab === 'quiz'): ?>
    <div class="wsh-panel p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-0">Daftar Evaluasi: Pre-Test, Quiz Materi &amp; Post-Test</h2>
                <p class="small text-muted mb-0">Klik <strong>Bank Soal</strong> untuk menambah butir pertanyaan pilihan ganda atau mengimpor CSV/XLSX.</p>
            </div>
            <button type="button" class="btn btn-sm btn-primary rounded-3" onclick="wsOpenQuizModal(null)">
                <i class="fas fa-plus me-1"></i>Tambah Quiz / Tes
            </button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Tipe</th>
                        <th>Judul Kuis</th>
                        <th>Butir Soal &amp; Percobaan</th>
                        <th>Durasi &amp; Batas</th>
                        <th>Status</th>
                        <th class="text-end" width="210">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($quizzes)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada Pre-Test, Quiz, atau Post-Test.</td></tr>
                    <?php else: foreach ($quizzes as $qz):
                        $qzPayload = json_encode($qz, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                        $qt = (string) ($qz['type'] ?? 'lesson_quiz');
                    ?>
                        <tr>
                            <td><span class="badge <?= $qt === 'pre_test' ? 'bg-info-subtle text-info' : ($qt === 'post_test' ? 'bg-primary-subtle text-primary' : 'bg-secondary-subtle text-secondary') ?> text-uppercase"><?= esc(str_replace('_', ' ', $qt)) ?></span></td>
                            <td>
                                <div class="fw-bold text-navy"><?= esc($qz['title']) ?></div>
                                <?php if (! empty($qz['lesson_title'])): ?><div class="small text-muted">Materi: <?= esc($qz['lesson_title']) ?></div><?php endif; ?>
                            </td>
                            <td class="small">
                                <span class="badge <?= (int) ($qz['question_count'] ?? 0) > 0 ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?>"><?= (int) ($qz['question_count'] ?? 0) ?> soal</span>
                                <span class="badge bg-light text-dark border"><?= (int) ($qz['attempt_count'] ?? 0) ?> percobaan</span>
                            </td>
                            <td class="small text-muted">
                                <?= ! empty($qz['duration_minutes']) ? (int) $qz['duration_minutes'] . ' mnt' : 'Bebas' ?> &middot; Maks <?= (int) ($qz['attempt_limit'] ?? 1) ?>x
                            </td>
                            <td><span class="badge <?= ($qz['status'] ?? '') === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= esc(ucfirst((string) ($qz['status'] ?? 'draft'))) ?></span></td>
                            <td class="text-end text-nowrap">
                                <a href="<?= route_to('workspace.admin.learning.classes.quiz.detail', $classId, $qz['id']) ?>" class="btn btn-sm btn-primary rounded-2">
                                    <i class="fas fa-list-ol me-1"></i>Bank Soal
                                </a>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenQuizModal(<?= $qzPayload ?>)'><i class="fas fa-edit"></i></button>
                                <form action="<?= route_to('workspace.admin.learning.classes.quiz.toggle', $classId, $qz['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-warning rounded-2" data-confirm="Ubah status tayang kuis ini?" data-title="Ubah Status Kuis" data-type="warning" data-btn-text="Ya, Ubah">
                                        <i class="fas <?= ($qz['status'] ?? '') === 'published' ? 'fa-eye-slash' : 'fa-eye' ?>"></i>
                                    </button>
                                </form>
                                <form action="<?= route_to('workspace.admin.learning.classes.quiz.delete', $classId, $qz['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Hapus kuis &quot;<?= esc($qz['title'], 'attr') ?>&quot; beserta seluruh butir soal?" data-title="Hapus Kuis" data-type="danger" data-btn-text="Ya, Hapus">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($activeTab === 'tugas'): ?>
    <div class="wsh-panel p-3 mb-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <h2 class="h6 fw-bold text-navy mb-0">Daftar Tugas Kelas</h2>
            <button type="button" class="btn btn-sm btn-primary rounded-3" onclick="wsOpenAssignmentModal(null)">
                <i class="fas fa-plus me-1"></i>Tambah Tugas
            </button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Judul Tugas</th>
                        <th>Materi Terkait</th>
                        <th>Tenggat</th>
                        <th>Pengumpulan</th>
                        <th>Status</th>
                        <th class="text-end" width="130">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($assignments)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-3">Belum ada tugas pada kelas ini.</td></tr>
                    <?php else: foreach ($assignments as $asg):
                        $asgPayload = json_encode($asg, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
                    ?>
                        <tr>
                            <td class="fw-bold text-navy"><?= esc($asg['title']) ?></td>
                            <td class="small text-muted"><?= esc($asg['lesson_title'] ?? 'Tugas Umum Kelas') ?></td>
                            <td class="small text-muted"><?= ! empty($asg['due_at']) ? date('d M Y H:i', strtotime((string) $asg['due_at'])) : 'Tanpa tenggat' ?></td>
                            <td><span class="badge bg-info-subtle text-info"><?= (int) ($asg['submission_count'] ?? 0) ?> submisi</span></td>
                            <td><span class="badge <?= ($asg['status'] ?? '') === 'published' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= esc(ucfirst((string) ($asg['status'] ?? 'draft'))) ?></span></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-2" onclick='wsOpenAssignmentModal(<?= $asgPayload ?>)'><i class="fas fa-edit"></i></button>
                                <form action="<?= route_to('workspace.admin.learning.classes.assignment.delete', $classId, $asg['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" data-confirm="Hapus tugas &quot;<?= esc($asg['title'], 'attr') ?>&quot;?" data-title="Hapus Tugas" data-type="danger" data-btn-text="Ya, Hapus"><i class="fas fa-trash-alt"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="wsh-panel p-3">
        <h2 class="h6 fw-bold text-navy mb-3">Pengumpulan &amp; Penilaian Tugas Peserta</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Peserta</th>
                        <th>Tugas</th>
                        <th>Waktu Kirim</th>
                        <th>Nilai &amp; Status</th>
                        <th class="text-end">Beri Nilai</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($submissions)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">Belum ada pengumpulan tugas peserta.</td></tr>
                    <?php else: foreach ($submissions as $sub): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold text-navy"><?= esc($sub['student_name']) ?></div>
                                <div class="small text-muted"><?= esc($sub['student_email']) ?></div>
                            </td>
                            <td class="small"><?= esc($sub['assignment_title']) ?></td>
                            <td class="small text-muted"><?= ! empty($sub['submitted_at']) ? date('d M Y H:i', strtotime((string) $sub['submitted_at'])) : '-' ?></td>
                            <td class="small">
                                <span class="badge <?= ($sub['status'] ?? '') === 'graded' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning' ?>">
                                    <?= esc(ucfirst((string) ($sub['status'] ?? 'submitted'))) ?><?= isset($sub['score']) && $sub['score'] !== null ? ' · ' . $sub['score'] : '' ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <form action="<?= route_to('workspace.admin.learning.classes.submission.grade', $classId, $sub['id']) ?>" method="post" class="d-inline-flex align-items-center gap-1">
                                    <?= csrf_field() ?>
                                    <input type="number" name="score" step="0.5" min="0" max="100" class="form-control form-control-sm" style="width:78px;" value="<?= esc((string) ($sub['score'] ?? ''), 'attr') ?>" required placeholder="Nilai">
                                    <input type="text" name="feedback" class="form-control form-control-sm" style="width:150px;" value="<?= esc((string) ($sub['feedback'] ?? ''), 'attr') ?>" placeholder="Catatan...">
                                    <button type="submit" class="btn btn-sm btn-primary rounded-2"><i class="fas fa-check"></i></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($activeTab === 'peserta'): ?>
    <div class="wsh-panel p-3 mb-3">
        <form action="<?= route_to('workspace.admin.learning.classes.enrollment.add', $classId) ?>" method="post" class="row g-2 align-items-end">
            <?= csrf_field() ?>
            <div class="col-md-8">
                <label class="form-label small fw-semibold mb-1">Daftarkan Peserta Secara Manual (Aktifkan Langsung)</label>
                <select name="user_id" class="form-select form-select-sm" required>
                    <option value="">-- Pilih Pengguna Aktif --</option>
                    <?php foreach ($participantCandidates as $cand): ?>
                        <option value="<?= (int) $cand['id'] ?>"><?= esc($cand['name']) ?> (<?= esc($cand['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4">
                <button type="submit" class="btn btn-sm btn-primary rounded-3 w-100 fw-semibold">
                    <i class="fas fa-user-plus me-1"></i>Tambahkan ke Kelas
                </button>
            </div>
        </form>
    </div>

    <div class="wsh-panel p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nama Peserta</th>
                        <th>Tanggal Daftar</th>
                        <th>Status</th>
                        <th>Sertifikat</th>
                        <th class="text-end" width="240">Ubah Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($participants)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada peserta terdaftar di kelas ini.</td></tr>
                    <?php else: foreach ($participants as $pt): ?>
                        <tr>
                            <td>
                                <?php $ptUid = (int) ($pt['user_id'] ?? 0); ?>
                                <?php if ($ptUid > 0): ?>
                                    <div role="button" tabindex="0" class="fw-bold text-navy ws-user-trigger d-inline-block" data-ws-user-id="<?= $ptUid ?>"><?= esc($pt['user_name']) ?></div>
                                <?php else: ?>
                                    <div class="fw-bold text-navy"><?= esc($pt['user_name']) ?></div>
                                <?php endif; ?>
                                <div class="small text-muted"><?= esc($pt['user_email']) ?></div>
                            </td>
                            <td class="small text-muted"><?= ! empty($pt['enrolled_at']) ? date('d M Y H:i', strtotime((string) $pt['enrolled_at'])) : '-' ?></td>
                            <td><span class="badge bg-info-subtle text-info text-capitalize"><?= esc($pt['status']) ?></span></td>
                            <td class="small"><?= ! empty($pt['certificate_number']) ? '<span class="badge bg-success-subtle text-success">' . esc($pt['certificate_number']) . '</span>' : '<span class="text-muted">-</span>' ?></td>
                            <td class="text-end">
                                <form action="<?= route_to('workspace.admin.learning.classes.enrollment.status', $classId, $pt['id']) ?>" method="post" class="d-inline-flex gap-1">
                                    <?= csrf_field() ?>
                                    <select name="status" class="form-select form-select-sm" style="width:130px;">
                                        <?php foreach (['pending', 'active', 'completed', 'withdrawn', 'cancelled'] as $est): ?>
                                            <option value="<?= $est ?>" <?= ($pt['status'] ?? '') === $est ? 'selected' : '' ?>><?= ucfirst($est) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit" class="btn btn-sm btn-outline-primary rounded-2" data-confirm="Ubah status kepesertaan menjadi sesuai pilihan?" data-title="Ubah Status Peserta" data-type="warning" data-btn-text="Simpan">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>

<?php elseif ($activeTab === 'trainer'): ?>
    <div class="wsh-panel p-3 mb-3">
        <form action="<?= route_to('workspace.admin.learning.classes.trainer.assign', $classId) ?>" method="post" class="row g-2 align-items-end">
            <?= csrf_field() ?>
            <div class="col-md-6">
                <label class="form-label small fw-semibold mb-1">Tugaskan Pengajar / Widyaiswara</label>
                <select name="trainer_user_id" class="form-select form-select-sm" required>
                    <option value="">-- Pilih Akun Berperan Trainer --</option>
                    <?php foreach ($trainerCandidates as $tc): ?>
                        <option value="<?= (int) $tc['id'] ?>"><?= esc($tc['name']) ?> (<?= esc($tc['email']) ?>)</option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold mb-1">Peran di Kelas</label>
                <select name="role" class="form-select form-select-sm">
                    <option value="primary">Trainer Utama</option>
                    <option value="co_trainer">Co-Trainer / Pendamping</option>
                    <option value="guest">Narasumber Tamu</option>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-sm btn-primary rounded-3 w-100 fw-semibold">
                    <i class="fas fa-user-check me-1"></i>Tugaskan Trainer
                </button>
            </div>
        </form>
    </div>

    <div class="wsh-panel p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Nama Trainer</th>
                        <th>Peran</th>
                        <th>Status Penugasan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($trainers)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada trainer ditugaskan pada kelas ini.</td></tr>
                    <?php else: foreach ($trainers as $tr): ?>
                        <tr>
                            <td>
                                <?php $trUid = (int) ($tr['user_id'] ?? 0); ?>
                                <?php if ($trUid > 0): ?>
                                    <div role="button" tabindex="0" class="fw-bold text-navy ws-user-trigger d-inline-block" data-ws-user-id="<?= $trUid ?>"><?= esc($tr['name']) ?></div>
                                <?php else: ?>
                                    <div class="fw-bold text-navy"><?= esc($tr['name']) ?></div>
                                <?php endif; ?>
                                <div class="small text-muted"><?= esc($tr['email']) ?></div>
                            </td>
                            <td><span class="badge bg-primary-subtle text-primary text-capitalize"><?= esc(str_replace('_', ' ', (string) ($tr['role'] ?? 'primary'))) ?></span></td>
                            <td><span class="badge <?= ($tr['status'] ?? '') === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' ?>"><?= esc(ucfirst((string) ($tr['status'] ?? 'active'))) ?></span></td>
                            <td class="text-end">
                                <?php if (($tr['status'] ?? '') === 'active'): ?>
                                    <form action="<?= route_to('workspace.admin.learning.classes.trainer.revoke', $classId, $tr['user_id']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-2"
                                                data-confirm="Cabut penugasan trainer &quot;<?= esc($tr['name'], 'attr') ?>&quot; dari kelas ini?"
                                                data-title="Cabut Trainer" data-type="danger" data-btn-text="Ya, Cabut">
                                            <i class="fas fa-user-times me-1"></i>Cabut
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Modul -->
<div class="modal fade" id="wsModuleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="<?= route_to('workspace.admin.learning.classes.module.save', $classId) ?>" method="post" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="modId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="modModalTitle">Tambah Modul</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Judul Modul <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="modTitle" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Deskripsi</label>
                    <textarea name="description" id="modDesc" rows="2" class="form-control"></textarea>
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="sort_order" id="modSort" class="form-control" min="1" value="<?= count($modules) + 1 ?>">
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" id="modStatus" class="form-select">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                </div>
                <div class="form-check form-switch mt-3">
                    <input class="form-check-input" type="checkbox" name="is_required" id="modReq" value="1" checked>
                    <label class="form-check-label small" for="modReq">Modul wajib diselesaikan</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold">Simpan Modul</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Materi / Lesson -->
<div class="modal fade" id="wsLessonModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="<?= route_to('workspace.admin.learning.classes.lesson.save', $classId) ?>" method="post" enctype="multipart/form-data" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="lsId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="lsModalTitle">Tambah Materi Pembelajaran</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Modul <span class="text-danger">*</span></label>
                        <select name="module_id" id="lsModId" class="form-select" required>
                            <?php foreach ($modules as $m): ?>
                                <option value="<?= (int) $m['id'] ?>">#<?= (int) $m['sort_order'] ?> - <?= esc($m['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tipe Konten</label>
                        <select name="content_type" id="lsType" class="form-select">
                            <option value="text">Teks / Artikel</option>
                            <option value="document">Dokumen PDF</option>
                            <option value="video">Video (YouTube / URL)</option>
                            <option value="link">Tautan Referensi Eksternal</option>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Judul Materi <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="lsTitle" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Urutan</label>
                        <input type="number" name="sort_order" id="lsSort" class="form-control" min="1" value="1">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Unggah File PDF (Jika Tipe Dokumen PDF)</label>
                        <input type="file" name="pdf_file" class="form-control" accept="application/pdf,.pdf">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">URL Video / Tautan (Jika Tipe Video / Link)</label>
                        <input type="url" name="external_url" id="lsUrl" class="form-control" placeholder="https://...">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Isi Teks / Ringkasan Materi</label>
                        <textarea name="content" id="lsContent" rows="4" class="form-control"></textarea>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" id="lsStatus" class="form-select">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Visibilitas</label>
                        <select name="visibility" id="lsVis" class="form-select">
                            <option value="internal">Internal (Peserta Kelas)</option>
                            <option value="public">Public</option>
                        </select>
                    </div>
                    <div class="col-md-4 d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" name="is_required" id="lsReq" value="1" checked>
                            <label class="form-check-label small" for="lsReq">Materi wajib</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold">Simpan Materi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Quiz -->
<div class="modal fade" id="wsQuizModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="<?= route_to('workspace.admin.learning.classes.quiz.save', $classId) ?>" method="post" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="qzId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="qzModalTitle">Tambah Evaluasi / Quiz</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Tipe Evaluasi</label>
                        <select name="type" id="qzType" class="form-select">
                            <option value="pre_test">Pre-Test (Diagnostik Awal)</option>
                            <option value="lesson_quiz">Quiz Materi (Formatif)</option>
                            <option value="post_test">Post-Test (Evaluasi Akhir 60%)</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Materi Terkait (untuk Quiz Materi)</label>
                        <select name="lesson_id" id="qzLesson" class="form-select">
                            <option value="">-- Tidak terikat materi tertentu --</option>
                            <?php foreach ($lessons as $ls): ?>
                                <option value="<?= (int) $ls['id'] ?>"><?= esc($ls['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Judul Quiz / Tes <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="qzTitle" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Batas Percobaan</label>
                        <input type="number" name="attempt_limit" id="qzAttempt" class="form-control" min="1" value="1">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Durasi (Menit)</label>
                        <input type="number" name="duration_minutes" id="qzDuration" class="form-control" min="0" value="30">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" id="qzStatus" class="form-select">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Instruksi Pengerjaan</label>
                        <textarea name="instructions" id="qzInst" rows="3" class="form-control"></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_required" id="qzReq" value="1" checked>
                            <label class="form-check-label small" for="qzReq">Wajib dikerjakan oleh peserta</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold">Simpan &amp; Kelola Soal</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tugas -->
<div class="modal fade" id="wsAssignmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="<?= route_to('workspace.admin.learning.classes.assignment.save', $classId) ?>" method="post" class="modal-content rounded-4 border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="asgId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="asgModalTitle">Tambah Tugas Kelas</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label small fw-semibold">Judul Tugas <span class="text-danger">*</span></label>
                        <input type="text" name="title" id="asgTitle" class="form-control" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Materi Terkait</label>
                        <select name="lesson_id" id="asgLesson" class="form-select">
                            <option value="">-- Umum Kelas --</option>
                            <?php foreach ($lessons as $ls): ?>
                                <option value="<?= (int) $ls['id'] ?>"><?= esc($ls['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Tenggat Waktu</label>
                        <input type="datetime-local" name="due_at" id="asgDue" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Maks. Kirim Ulang</label>
                        <input type="number" name="max_attempts" id="asgAtt" class="form-control" min="1" value="2">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" id="asgStatus" class="form-select">
                            <option value="published">Published</option>
                            <option value="draft">Draft</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Format MIME Diizinkan</label>
                        <input type="text" name="allowed_mimes" id="asgMime" class="form-control" value="application/pdf">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Ukuran Maksimal (MB)</label>
                        <input type="number" name="max_file_size_mb" id="asgSize" class="form-control" min="1" value="5">
                    </div>
                    <div class="col-12">
                        <label class="form-label small fw-semibold">Instruksi Penugasan</label>
                        <textarea name="instructions" id="asgInst" rows="3" class="form-control"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-3 fw-semibold">Simpan Tugas</button>
            </div>
        </form>
    </div>
</div>

<script>
window.wsOpenModuleModal = function (mod) {
    document.getElementById('modModalTitle').textContent = mod ? 'Ubah Modul' : 'Tambah Modul Baru';
    document.getElementById('modId').value = mod ? mod.id : '';
    document.getElementById('modTitle').value = mod ? (mod.title || '') : '';
    document.getElementById('modDesc').value = mod ? (mod.description || '') : '';
    document.getElementById('modSort').value = mod ? (mod.sort_order || 1) : '<?= count($modules) + 1 ?>';
    document.getElementById('modStatus').value = mod ? (mod.status || 'published') : 'published';
    document.getElementById('modReq').checked = mod ? !!Number(mod.is_required) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsModuleModal')).show();
};

window.wsOpenLessonModal = function (ls, modId) {
    document.getElementById('lsModalTitle').textContent = ls ? 'Ubah Materi' : 'Tambah Materi Baru';
    document.getElementById('lsId').value = ls ? ls.id : '';
    document.getElementById('lsModId').value = ls ? ls.module_id : (modId || '');
    document.getElementById('lsType').value = ls ? (ls.content_type || 'text') : 'text';
    document.getElementById('lsTitle').value = ls ? (ls.title || '') : '';
    document.getElementById('lsSort').value = ls ? (ls.sort_order || 1) : '1';
    document.getElementById('lsUrl').value = ls ? (ls.external_url || '') : '';
    document.getElementById('lsContent').value = ls ? (ls.content || '') : '';
    document.getElementById('lsStatus').value = ls ? (ls.status || 'published') : 'published';
    document.getElementById('lsVis').value = ls ? (ls.visibility || 'internal') : 'internal';
    document.getElementById('lsReq').checked = ls ? !!Number(ls.is_required) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsLessonModal')).show();
};

window.wsOpenQuizModal = function (qz) {
    document.getElementById('qzModalTitle').textContent = qz ? 'Ubah Konfigurasi Quiz' : 'Tambah Quiz / Evaluasi Baru';
    document.getElementById('qzId').value = qz ? qz.id : '';
    document.getElementById('qzType').value = qz ? (qz.type || 'lesson_quiz') : 'lesson_quiz';
    document.getElementById('qzLesson').value = qz && qz.lesson_id ? qz.lesson_id : '';
    document.getElementById('qzTitle').value = qz ? (qz.title || '') : '';
    document.getElementById('qzAttempt').value = qz ? (qz.attempt_limit || 1) : '1';
    document.getElementById('qzDuration').value = qz ? (qz.duration_minutes || 30) : '30';
    document.getElementById('qzStatus').value = qz ? (qz.status || 'published') : 'published';
    document.getElementById('qzInst').value = qz ? (qz.instructions || '') : '';
    document.getElementById('qzReq').checked = qz ? !!Number(qz.is_required) : true;
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsQuizModal')).show();
};

window.wsOpenAssignmentModal = function (asg) {
    document.getElementById('asgModalTitle').textContent = asg ? 'Ubah Tugas Kelas' : 'Tambah Tugas Kelas';
    document.getElementById('asgId').value = asg ? asg.id : '';
    document.getElementById('asgTitle').value = asg ? (asg.title || '') : '';
    document.getElementById('asgLesson').value = asg && asg.lesson_id ? asg.lesson_id : '';
    document.getElementById('asgDue').value = asg && asg.due_at ? String(asg.due_at).replace(' ', 'T').slice(0, 16) : '';
    document.getElementById('asgAtt').value = asg ? (asg.max_attempts || 1) : '2';
    document.getElementById('asgStatus').value = asg ? (asg.status || 'published') : 'published';
    document.getElementById('asgMime').value = asg ? (asg.allowed_mimes || 'application/pdf') : 'application/pdf';
    document.getElementById('asgSize').value = asg && asg.max_file_size_bytes ? Math.max(1, Math.round(asg.max_file_size_bytes / 1048576)) : '5';
    document.getElementById('asgInst').value = asg ? (asg.instructions || '') : '';
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsAssignmentModal')).show();
};
</script>

<?= $this->endSection() ?>
