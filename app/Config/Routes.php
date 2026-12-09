<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */

$routes->group('', ['namespace' => 'App\Controllers\Landing'], static function ($routes) {
    $routes->get('/', 'HomeController::index', ['as' => 'public.home']);
    $routes->get('file/(:segment)', 'FileController::show/$1', ['as' => 'public.file.show']);
    $routes->get('tentang', 'HomeController::about', ['as' => 'public.about']);
    $routes->get('kontak', 'HomeController::contact', ['as' => 'public.contact']);
    $routes->post('kontak', 'HomeController::sendContact', ['as' => 'public.contact.send']);
    $routes->get('survei-kepuasan', 'HomeController::survey', ['as' => 'public.survey']);
    $routes->get('survei-kepuasan/captcha', 'HomeController::refreshSurveyCaptcha', ['as' => 'public.survey.captcha']);
    $routes->post('survei-kepuasan', 'HomeController::submitSurvey', ['as' => 'public.survey.submit']);
    $routes->post('newsletter/subscribe', 'HomeController::subscribeNewsletter', ['as' => 'public.newsletter.subscribe']);


    $routes->group('arena-belajar', static function ($routes) {
        $routes->get('/', 'ArenaBelajarController::index', ['as' => 'public.learning.index']);
        $routes->get('program', 'ArenaBelajarController::programs', ['as' => 'public.learning.programs']);
        $routes->get('program/(:segment)', 'ArenaBelajarController::programDetail/$1', ['as' => 'public.learning.program.detail']);
        $routes->get('course', 'ArenaBelajarController::courses', ['as' => 'public.learning.courses']);
        $routes->get('course/(:segment)', 'ArenaBelajarController::courseDetail/$1', ['as' => 'public.learning.course.detail']);
        $routes->get('kelas', 'ArenaBelajarController::classes', ['as' => 'public.learning.classes']);
        $routes->get('kelas/(:segment)', 'ArenaBelajarController::classDetail/$1', ['as' => 'public.learning.class.detail']);
        $routes->post('kelas/(:segment)/daftar', 'ArenaBelajarController::enroll/$1');
        $routes->get('pengajar', 'ArenaBelajarController::trainers', ['as' => 'public.learning.trainers']);
        $routes->get('pengajar/(:segment)', 'ArenaBelajarController::trainerDetail/$1', ['as' => 'public.learning.trainer.detail']);
    });

    $routes->group('bunga-rampai', static function ($routes) {
        $routes->get('/', 'BungaRampaiController::index', ['as' => 'public.knowledge.index']);
        $routes->get('artikel', 'BungaRampaiController::articles', ['as' => 'public.knowledge.articles']);
        $routes->get('artikel/(:segment)', 'BungaRampaiController::articleDetail/$1', ['as' => 'public.knowledge.article.detail']);
        $routes->get('faq', 'BungaRampaiController::faqs', ['as' => 'public.knowledge.faqs']);
        $routes->get('studi-kasus', 'BungaRampaiController::caseStudies', ['as' => 'public.knowledge.case-studies']);
        $routes->get('studi-kasus/(:segment)', 'BungaRampaiController::caseStudyDetail/$1', ['as' => 'public.knowledge.case-study.detail']);
        $routes->get('template-dokumen', 'BungaRampaiController::templates', ['as' => 'public.knowledge.templates']);
        $routes->get('template-dokumen/(:segment)', 'BungaRampaiController::templateDetail/$1', ['as' => 'public.knowledge.templates.detail']);
        $routes->get('template-dokumen/(:segment)/unduh', 'BungaRampaiController::templateDownload/$1', ['as' => 'public.knowledge.templates.download']);
        $routes->get('multimedia', 'BungaRampaiController::multimedia', ['as' => 'public.knowledge.multimedia']);
        $routes->get('media', 'BungaRampaiController::media', ['as' => 'public.knowledge.media']);
        $routes->get('video', 'BungaRampaiController::videos', ['as' => 'public.knowledge.videos']);
        $routes->get('galeri', 'BungaRampaiController::gallery', ['as' => 'public.knowledge.gallery']);
    });

    $routes->group('regulasi', static function ($routes) {
        $routes->get('/', 'RegulationPublicController::index', ['as' => 'public.regulations.index']);
        $routes->get('kategori/(:segment)', 'RegulationPublicController::category/$1', ['as' => 'public.regulations.category']);
        $routes->get('(:segment)/versi', 'RegulationPublicController::versions/$1', ['as' => 'public.regulations.versions']);
        $routes->get('(:segment)/relasi', 'RegulationPublicController::relations/$1', ['as' => 'public.regulations.relations']);
        $routes->get('(:segment)/preview', 'RegulationPublicController::preview/$1', ['as' => 'public.regulations.preview']);
        $routes->get('(:segment)/unduh', 'RegulationPublicController::download/$1', ['as' => 'public.regulations.download']);
        $routes->get('(:segment)', 'RegulationPublicController::detail/$1', ['as' => 'public.regulations.detail']);
    });

    $routes->group('berita', static function ($routes) {
        $routes->get('/', 'NewsPublicController::index', ['as' => 'public.news.index']);
        $routes->get('kategori/(:segment)', 'NewsPublicController::category/$1', ['as' => 'public.news.category']);
        $routes->get('(:segment)', 'NewsPublicController::detail/$1', ['as' => 'public.news.detail']);
    });

    $routes->group('event', static function ($routes) {
        $routes->get('/', 'EventPublicController::index', ['as' => 'public.events.index']);
        $routes->get('agenda', 'EventPublicController::agenda', ['as' => 'public.events.agenda']);
        $routes->get('kalender', 'EventPublicController::calendar', ['as' => 'public.events.calendar']);
        $routes->get('(:segment)/presensi', 'EventPublicController::checkinByQr/$1', ['as' => 'public.events.checkin-qr']);
        $routes->get('(:segment)/kalender.ics', 'EventPublicController::downloadIcs/$1', ['as' => 'public.events.ics']);
        $routes->get('(:segment)', 'EventPublicController::detail/$1', ['as' => 'public.events.detail']);
        $routes->post('(:segment)/daftar', 'EventPublicController::register/$1', ['as' => 'public.events.register']);
    });

    $routes->group('statistik', static function ($routes) {
        $routes->get('/', 'StatisticPublicController::index', ['as' => 'public.statistics.index']);
        $routes->get('pembelajaran', 'StatisticPublicController::learning', ['as' => 'public.statistics.learning']);
        $routes->get('event', 'StatisticPublicController::events', ['as' => 'public.statistics.events']);
        $routes->get('kompetensi', 'StatisticPublicController::competency', ['as' => 'public.statistics.competency']);
        $routes->get('survei-kepuasan', 'StatisticPublicController::satisfactionSurvey', ['as' => 'public.statistics.survey']);
    });
    $routes->get('survei-kepuasan/hasil', 'StatisticPublicController::satisfactionSurvey', ['as' => 'public.survey.results']);

    $routes->group('verifikasi-sertifikat', static function ($routes) {
        $routes->get('/', 'CertificateVerificationController::index', ['as' => 'public.certificate.verify']);
        $routes->match(['GET', 'POST'], 'hasil', 'CertificateVerificationController::result', ['as' => 'public.certificate.verify.result']);
        $routes->get('(:any)', 'CertificateVerificationController::detail/$1', ['as' => 'public.certificate.verify.detail']);
    });
});

$routes->post('bookmark/toggle', 'BookmarkController::toggle', ['as' => 'public.bookmark.toggle']);

// Public QR verification route. Token tidak boleh mengandung slash.
// {token} adalah token klar hasil QR Code â€” di-hash (sha256) lalu di-lookup.
$routes->get('verify/certificate/(:segment)', 'Landing\\CertificateVerificationController::detail/$1', ['as' => 'public.certificate.verify.qr']);

// Friendly Root URL Aliases for Authentication
$routes->get('masuk', static fn() => redirect()->to(site_url('dashboard/masuk')));
$routes->get('login', static fn() => redirect()->to(site_url('dashboard/masuk')));
$routes->get('daftar', static fn() => redirect()->to(site_url('dashboard/daftar')));
$routes->get('register', static fn() => redirect()->to(site_url('dashboard/daftar')));
$routes->get('lupa-kata-sandi', static fn() => redirect()->to(site_url('dashboard/lupa-kata-sandi')));
$routes->get('lupa-password', static fn() => redirect()->to(site_url('dashboard/lupa-kata-sandi')));
$routes->get('lupa-sandi', static fn() => redirect()->to(site_url('dashboard/lupa-kata-sandi')));

// Backward-compatibility & direct reset links
$routes->get('lupa-sandi/reset/(:segment)', '\App\Controllers\Dashboard\Auth\PasswordController::resetForm/$1');
$routes->post('lupa-sandi/reset/(:segment)', '\App\Controllers\Dashboard\Auth\PasswordController::updatePassword/$1');
$routes->get('reset-kata-sandi/(:segment)', '\App\Controllers\Dashboard\Auth\PasswordController::resetForm/$1');
$routes->post('reset-kata-sandi/(:segment)', '\App\Controllers\Dashboard\Auth\PasswordController::updatePassword/$1');

// Auth boundary is unified on App\Controllers\Dashboard\Auth â€” see dashboard group below.
// Legacy App\Controllers\Auth namespace is no longer mounted.

$routes->group('workspace', ['namespace' => 'App\Controllers\Workspace'], static function ($routes) {
    $routes->get('/', 'WorkspaceHomeController::index', ['as' => 'workspace.home']);
    $routes->get('section/(:segment)', 'WorkspaceHomeController::section/$1', ['as' => 'workspace.section']);
    $routes->get('aktivitas', 'WorkspaceHomeController::activity', ['as' => 'workspace.activity']);
    $routes->get('search/spotlight', 'WorkspaceHomeController::spotlightSearch', ['as' => 'workspace.search.spotlight']);
    $routes->get('user-profile/(:num)', 'WorkspaceHomeController::userProfilePopup/$1', ['as' => 'workspace.user.profile-popup']);

    // Layanan Konsultasi & Ticketing Dua Arah (Helpdesk)
    $routes->group('konsultasi', static function ($routes) {
        $routes->get('/', 'ConsultationController::index', ['as' => 'workspace.consultation.index']);
        $routes->get('buat', 'ConsultationController::create', ['as' => 'workspace.consultation.create']);
        $routes->post('buat', 'ConsultationController::store', ['as' => 'workspace.consultation.store']);
        $routes->get('detail/(:segment)', 'ConsultationController::detail/$1', ['as' => 'workspace.consultation.detail']);
        $routes->post('detail/(:segment)/balas', 'ConsultationController::reply/$1', ['as' => 'workspace.consultation.reply']);
        $routes->post('detail/(:segment)/selesai', 'ConsultationController::resolve/$1', ['as' => 'workspace.consultation.resolve']);
        $routes->get('(:segment)', 'ConsultationController::detail/$1');
    });
    $routes->get('notifikasi', 'NotificationController::index', ['as' => 'workspace.notifications']);
    $routes->get('notifikasi-api/feed', 'NotificationController::feed', ['as' => 'workspace.notifications.feed']);
    $routes->get('notifikasi/(:segment)', 'NotificationController::detail/$1', ['as' => 'workspace.notifications.detail']);
    $routes->post('notifikasi/(:segment)/baca', 'NotificationController::markAsRead/$1', ['as' => 'workspace.notifications.read']);
    $routes->post('notifikasi/baca-semua', 'NotificationController::markAllAsRead', ['as' => 'workspace.notifications.read-all']);

    $routes->group('bookmark', static function ($routes) {
        $routes->get('/', 'BookmarkController::index', ['as' => 'workspace.bookmarks.index']);
        $routes->get('pembelajaran', 'BookmarkController::learning', ['as' => 'workspace.bookmarks.learning']);
        $routes->get('bunga-rampai', 'BookmarkController::knowledge', ['as' => 'workspace.bookmarks.knowledge']);
        $routes->get('regulasi', 'BookmarkController::regulations', ['as' => 'workspace.bookmarks.regulations']);
        $routes->get('komunikasi', 'BookmarkController::communication', ['as' => 'workspace.bookmarks.communication']);
        $routes->get('sertifikat', 'BookmarkController::certificates', ['as' => 'workspace.bookmarks.certificates']);
        $routes->post('/', 'BookmarkController::remove', ['as' => 'workspace.bookmarks.remove']);
    });

    // Workspace profile â€” migrated from /profil/* (route-contract.md Â§6.3).
    $routes->group('profil', static function ($routes) {
        $routes->get('/',                  'ProfileController::index',           ['as' => 'workspace.profile.index']);
        $routes->get('akun',               'ProfileController::account',         ['as' => 'workspace.profile.account']);
        $routes->get('asn',                'ProfileController::asn',             ['as' => 'workspace.profile.asn']);
        $routes->get('penyedia',           'ProfileController::provider',        ['as' => 'workspace.profile.provider']);
        $routes->get('akademik',           'ProfileController::academic',        ['as' => 'workspace.profile.academic']);
        $routes->get('masyarakat',         'ProfileController::public',          ['as' => 'workspace.profile.public']);
        $routes->get('peran-pengadaan',    'ProfileController::procurementRoles',['as' => 'workspace.profile.procurement-roles']);
        $routes->get('pengajuan-role',     'RoleRequestController::index',       ['as' => 'workspace.profile.role-requests']);
        $routes->get('pengajuan-role/baru','RoleRequestController::create',      ['as' => 'workspace.profile.role-requests.create']);
        $routes->post('pengajuan-role',    'RoleRequestController::store',       ['as' => 'workspace.profile.role-requests.store']);
        $routes->post('ubah',              'ProfileController::update',          ['as' => 'workspace.profile.update']);
        $routes->post('kata-sandi',        'ProfileController::updatePassword',  ['as' => 'workspace.profile.password.update']);
    });

    $routes->group('peserta', static function ($routes) {
        $routes->get('/', 'ParticipantController::index', ['as' => 'workspace.participant.home']);
        $routes->get('kelas-saya', 'ParticipantController::myClasses', ['as' => 'workspace.participant.classes']);
        $routes->get('tugas', 'ParticipantController::allAssignments', ['as' => 'workspace.participant.all-assignments']);
        $routes->get('assessment', 'ParticipantController::allAssessments', ['as' => 'workspace.participant.all-assessments']);
        $routes->get('event-saya', 'ParticipantController::myEvents', ['as' => 'workspace.participant.events']);
        $routes->get('event-saya/(:segment)', 'ParticipantController::eventDetail/$1', ['as' => 'workspace.participant.event.detail']);
        $routes->post('event-saya/(:segment)/quiz/submit', 'ParticipantController::submitEventQuiz/$1', ['as' => 'workspace.participant.event.quiz.submit']);
        $routes->get('event-saya/(:segment)/materi/(:num)/download', 'ParticipantController::downloadEventMaterial/$1/$2', ['as' => 'workspace.participant.event.material.download']);
        $routes->post('event-saya/(:segment)/klaim-sertifikat-mandiri', 'ParticipantController::claimSelfPacedCertificate/$1', ['as' => 'workspace.participant.event.claim-certificate']);
        $routes->post('event-saya/(:segment)/batal', 'ParticipantController::cancelEventRegistration/$1', ['as' => 'workspace.participant.event.cancel']);
        $routes->get('event/(:segment)', 'ParticipantController::eventDetail/$1');
        $routes->get('presensi-saya', 'ParticipantController::myAttendance', ['as' => 'workspace.participant.attendance']);
        $routes->post('presensi/checkin', 'ParticipantController::submitAttendanceCode', ['as' => 'workspace.participant.attendance.checkin']);
        $routes->get('kelas/(:segment)', 'ParticipantController::classDetail/$1', ['as' => 'workspace.participant.class.detail']);
        $routes->get('kelas/(:segment)/belajar', 'ParticipantController::study/$1', ['as' => 'workspace.participant.study']);
        $routes->get('lesson/(:segment)', 'ParticipantController::lessonDetail/$1', ['as' => 'workspace.participant.lesson.detail']);
        $routes->get('kelas/(:segment)/progres', 'ParticipantController::progress/$1', ['as' => 'workspace.participant.progress']);
        $routes->get('kelas/(:segment)/transkrip', 'ParticipantController::transcript/$1', ['as' => 'workspace.participant.transcript']);
        $routes->get('kelas/(:segment)/pre-test', 'ParticipantController::preTest/$1', ['as' => 'workspace.participant.pre-test']);
        $routes->get('kelas/(:segment)/pre-test/hasil', 'ParticipantController::preTestResult/$1', ['as' => 'workspace.participant.pre-test.result']);
        $routes->get('kelas/(:segment)/quiz', 'ParticipantController::quiz/$1', ['as' => 'workspace.participant.quiz']);
        $routes->get('kelas/(:segment)/quiz/hasil', 'ParticipantController::quizResult/$1', ['as' => 'workspace.participant.quiz.result']);
        $routes->get('quiz/(:segment)', 'ParticipantController::takeQuiz/$1', ['as' => 'workspace.participant.quiz.take']);
        $routes->get('kelas/(:segment)/tugas', 'ParticipantController::assignments/$1', ['as' => 'workspace.participant.assignments']);
        $routes->get('kelas/(:segment)/tugas/kirim', 'ParticipantController::assignmentSubmission/$1', ['as' => 'workspace.participant.assignment.submission']);
        $routes->get('kelas/(:segment)/tugas/revisi', 'ParticipantController::assignmentRevision/$1', ['as' => 'workspace.participant.assignment.revision']);
        $routes->get('kelas/(:segment)/post-test', 'ParticipantController::postTest/$1', ['as' => 'workspace.participant.post-test']);
        $routes->get('kelas/(:segment)/post-test/hasil', 'ParticipantController::postTestResult/$1', ['as' => 'workspace.participant.post-test.result']);
        $routes->get('kelas/(:segment)/feedback', 'ParticipantController::feedback/$1', ['as' => 'workspace.participant.feedback']);
        $routes->post('kelas/(:segment)/daftar', 'ParticipantController::enroll/$1', ['as' => 'workspace.participant.enroll']);
        $routes->post('kelas/(:segment)/tugas/kirim', 'ParticipantController::submitAssignment/$1', ['as' => 'workspace.participant.assignment.submit']);
        $routes->post('kelas/(:segment)/feedback', 'ParticipantController::submitFeedback/$1', ['as' => 'workspace.participant.feedback.submit']);
        $routes->post('lesson/(:segment)/mulai', 'ParticipantController::startLesson/$1', ['as' => 'workspace.participant.lesson.start']);
        $routes->post('lesson/(:segment)/selesai', 'ParticipantController::completeLesson/$1', ['as' => 'workspace.participant.lesson.complete']);
        $routes->post('quiz/(:segment)/mulai', 'ParticipantController::startQuiz/$1', ['as' => 'workspace.participant.quiz.start']);
        $routes->post('quiz/attempt/(:segment)/kirim', 'ParticipantController::submitQuiz/$1', ['as' => 'workspace.participant.quiz.submit']);
        $routes->get('sertifikat', 'ParticipantController::certificates', ['as' => 'workspace.participant.certificates']);
        $routes->get('sertifikat/(:segment)', 'ParticipantController::certificateDetail/$1', ['as' => 'workspace.participant.certificate.detail']);
        $routes->get('sertifikat/(:segment)/unduh', '\App\Controllers\Certificate\CertificateDownloadController::download/$1', ['as' => 'workspace.participant.certificate.download']);
    });

    $routes->group('trainer', static function ($routes) {
        $routes->get('/', 'TrainerController::index', ['as' => 'workspace.trainer.home']);
        $routes->get('kelas-saya', 'TrainerController::myClasses', ['as' => 'workspace.trainer.classes']);
        $routes->get('materi', 'TrainerController::allMaterials', ['as' => 'workspace.trainer.all-materials']);
        $routes->get('assessment', 'TrainerController::allQuizzes', ['as' => 'workspace.trainer.all-quizzes']);
        $routes->get('peserta', 'TrainerController::allParticipants', ['as' => 'workspace.trainer.all-participants']);
        $routes->get('progres', 'TrainerController::allProgress', ['as' => 'workspace.trainer.all-progress']);
        $routes->get('kelas/(:segment)', 'TrainerController::classDetail/$1', ['as' => 'workspace.trainer.class.detail']);
        $routes->get('kelas/(:segment)/edit', 'TrainerController::editClass/$1', ['as' => 'workspace.trainer.class.edit']);
        $routes->post('kelas/(:segment)/edit', 'TrainerController::updateClass/$1', ['as' => 'workspace.trainer.class.update']);
        $routes->get('kelas/(:segment)/peserta', 'TrainerController::participants/$1', ['as' => 'workspace.trainer.participants']);
        $routes->post('kelas/(:segment)/peserta/(:segment)/approve', 'TrainerController::approveParticipant/$1/$2', ['as' => 'workspace.trainer.participant.approve']);
        $routes->post('kelas/(:segment)/peserta/(:segment)/reject', 'TrainerController::rejectParticipant/$1/$2', ['as' => 'workspace.trainer.participant.reject']);
        $routes->post('kelas/(:segment)/peserta/(:segment)/kick', 'TrainerController::kickParticipant/$1/$2', ['as' => 'workspace.trainer.participant.kick']);
        $routes->post('kelas/(:segment)/peserta/(:segment)/reactivate', 'TrainerController::reactivateParticipant/$1/$2', ['as' => 'workspace.trainer.participant.reactivate']);
        $routes->get('kelas/(:segment)/peserta/(:segment)', 'TrainerController::participantDetail/$1/$2', ['as' => 'workspace.trainer.participant.detail']);
        $routes->post('kelas/(:segment)/peserta/(:segment)/feedback', 'TrainerController::submitParticipantFeedback/$1/$2', ['as' => 'workspace.trainer.participant.feedback']);
        $routes->get('kelas/(:segment)/materi', 'TrainerController::materials/$1', ['as' => 'workspace.trainer.materials']);
        $routes->get('kelas/(:segment)/modul', 'TrainerController::modules/$1', ['as' => 'workspace.trainer.modules']);
        $routes->get('kelas/(:segment)/modul/tambah', 'TrainerController::createModule/$1', ['as' => 'workspace.trainer.module.create']);
        $routes->post('kelas/(:segment)/modul/tambah', 'TrainerController::createModule/$1');
        $routes->get('kelas/(:segment)/modul/(:segment)/ubah', 'TrainerController::editModule/$1/$2', ['as' => 'workspace.trainer.module.edit']);
        $routes->post('kelas/(:segment)/modul/(:segment)/ubah', 'TrainerController::editModule/$1/$2');
        $routes->post('kelas/(:segment)/modul/(:segment)/hapus', 'TrainerController::deleteModule/$1/$2', ['as' => 'workspace.trainer.module.delete']);
        $routes->post('kelas/(:segment)/modul/(:segment)/toggle-status', 'TrainerController::toggleModuleStatus/$1/$2', ['as' => 'workspace.trainer.module.toggle-status']);
        $routes->get('kelas/(:segment)/modul/(:segment)/lesson/tambah', 'TrainerController::createLesson/$1/$2', ['as' => 'workspace.trainer.lesson.create']);
        $routes->post('kelas/(:segment)/modul/(:segment)/lesson/tambah', 'TrainerController::createLesson/$1/$2');
        $routes->get('kelas/(:segment)/lesson/(:segment)/ubah', 'TrainerController::editLesson/$1/$2', ['as' => 'workspace.trainer.lesson.edit']);
        $routes->post('kelas/(:segment)/lesson/(:segment)/ubah', 'TrainerController::editLesson/$1/$2');
        $routes->post('kelas/(:segment)/lesson/(:segment)/hapus', 'TrainerController::deleteLesson/$1/$2', ['as' => 'workspace.trainer.lesson.delete']);
        $routes->post('kelas/(:segment)/lesson/(:segment)/toggle-status', 'TrainerController::toggleLessonStatus/$1/$2', ['as' => 'workspace.trainer.lesson.toggle-status']);
        $routes->get('kelas/(:segment)/quiz', 'TrainerController::quizzes/$1', ['as' => 'workspace.trainer.quizzes']);
        $routes->get('kelas/(:segment)/quiz/tambah', 'TrainerController::createQuiz/$1', ['as' => 'workspace.trainer.quiz.create']);
        $routes->post('kelas/(:segment)/quiz/tambah', 'TrainerController::createQuiz/$1');
        $routes->get('kelas/(:segment)/quiz/(:segment)/soal', 'TrainerController::editQuiz/$1/$2', ['as' => 'workspace.trainer.quiz.edit']);
        $routes->post('kelas/(:segment)/quiz/(:segment)/soal', 'TrainerController::editQuiz/$1/$2');
        $routes->get('kelas/(:segment)/quiz/(:segment)/soal/tambah', 'TrainerController::addQuestion/$1/$2', ['as' => 'workspace.trainer.question.create']);
        $routes->post('kelas/(:segment)/quiz/(:segment)/soal/tambah', 'TrainerController::addQuestion/$1/$2');
        $routes->get('kelas/(:segment)/quiz/(:segment)/soal/template', 'TrainerController::downloadQuestionTemplate/$1/$2', ['as' => 'workspace.trainer.quiz.question.template']);
        $routes->post('kelas/(:segment)/quiz/(:segment)/soal/import', 'TrainerController::importQuestions/$1/$2', ['as' => 'workspace.trainer.quiz.question.import']);
        $routes->post('kelas/(:segment)/quiz/(:segment)/soal/(:segment)/hapus', 'TrainerController::deleteQuestion/$1/$2/$3', ['as' => 'workspace.trainer.question.delete']);
        $routes->get('kelas/(:segment)/quiz/(:segment)/hasil', 'TrainerController::quizAttempts/$1/$2', ['as' => 'workspace.trainer.quiz.attempts']);
        $routes->get('kelas/(:segment)/tugas', 'TrainerController::assignments/$1', ['as' => 'workspace.trainer.assignments']);
        $routes->get('kelas/(:segment)/tugas/tambah', 'TrainerController::createAssignment/$1', ['as' => 'workspace.trainer.assignment.create']);
        $routes->post('kelas/(:segment)/tugas/tambah', 'TrainerController::createAssignment/$1');
        $routes->get('kelas/(:segment)/tugas/(:segment)/ubah', 'TrainerController::editAssignment/$1/$2', ['as' => 'workspace.trainer.assignment.edit']);
        $routes->post('kelas/(:segment)/tugas/(:segment)/ubah', 'TrainerController::editAssignment/$1/$2');
        $routes->post('kelas/(:segment)/tugas/(:segment)/hapus', 'TrainerController::deleteAssignment/$1/$2', ['as' => 'workspace.trainer.assignment.delete']);
        $routes->get('submissions', 'TrainerController::allSubmissions', ['as' => 'workspace.trainer.all-submissions']);
        $routes->get('kelas/(:segment)/tugas/(:segment)/submissions', 'TrainerController::assignmentSubmissions/$1/$2', ['as' => 'workspace.trainer.assignment.submissions']);
        $routes->get('submission/(:segment)/review', 'TrainerController::reviewSubmission/$1', ['as' => 'workspace.trainer.submission.review']);
        $routes->post('submission/(:segment)/review', 'TrainerController::submitReviewSubmission/$1', ['as' => 'workspace.trainer.submission.review.submit']);
        $routes->get('kelas/(:segment)/progres', 'TrainerController::progress/$1', ['as' => 'workspace.trainer.progress']);
        $routes->get('kelas/(:segment)/gradebook/export', 'TrainerController::exportGradebook/$1', ['as' => 'workspace.trainer.class.gradebook.export']);
        $routes->get('event-saya', 'ParticipantController::myEvents', ['as' => 'workspace.trainer.events']);
        $routes->get('event-saya/(:segment)', 'ParticipantController::eventDetail/$1', ['as' => 'workspace.trainer.event.detail']);
        $routes->get('presensi-saya', 'ParticipantController::myAttendance', ['as' => 'workspace.trainer.attendance']);
    });

    $routes->group('operator', static function ($routes) {
        $routes->get('/', 'OperatorController::index', ['as' => 'workspace.operator.home']);
        $routes->get('approval', 'OperatorController::approvals', ['as' => 'workspace.operator.approvals']);
        $routes->post('approval/bulk', 'OperatorController::bulkApproval', ['as' => 'workspace.operator.approvals.bulk']);
        $routes->post('approval/(:segment)/setujui', 'OperatorController::approveApproval/$1', ['as' => 'workspace.operator.approvals.approve']);
        $routes->post('approval/(:segment)/tolak', 'OperatorController::rejectApproval/$1', ['as' => 'workspace.operator.approvals.reject']);
        $routes->get('verifikasi-profil', 'OperatorController::profileVerifications', ['as' => 'workspace.operator.profile-verifications']);
        $routes->post('verifikasi-profil/bulk', 'OperatorController::bulkProfileVerification', ['as' => 'workspace.operator.profile-verifications.bulk']);
        $routes->post('verifikasi-profil/(:segment)/setujui', 'OperatorController::approveVerification/$1', ['as' => 'workspace.operator.profile-verifications.approve']);
        $routes->post('verifikasi-profil/(:segment)/tolak', 'OperatorController::rejectVerification/$1', ['as' => 'workspace.operator.profile-verifications.reject']);
        $routes->get('perubahan-profil', 'OperatorController::profileChangeRequests', ['as' => 'workspace.operator.profile-change-requests']);
        $routes->get('perubahan-profil/(:segment)', 'OperatorController::profileChangeRequestDetail/$1', ['as' => 'workspace.operator.profile-change-requests.detail']);
        $routes->post('perubahan-profil/(:segment)/setujui', 'OperatorController::approveProfileChangeRequest/$1', ['as' => 'workspace.operator.profile-change-requests.approve']);
        $routes->post('perubahan-profil/(:segment)/tolak', 'OperatorController::rejectProfileChangeRequest/$1', ['as' => 'workspace.operator.profile-change-requests.reject']);
        $routes->post('perubahan-profil/(:segment)/revisi', 'OperatorController::revisionProfileChangeRequest/$1', ['as' => 'workspace.operator.profile-change-requests.revision']);
        $routes->get('penugasan-trainer', 'OperatorController::classTrainers', ['as' => 'workspace.operator.class-trainers']);
        $routes->post('penugasan-trainer/assign', 'OperatorController::assignTrainer', ['as' => 'workspace.operator.class-trainers.assign']);
        $routes->post('penugasan-trainer/revoke', 'OperatorController::revokeTrainer', ['as' => 'workspace.operator.class-trainers.revoke']);
        $routes->get('event', 'OperatorController::events', ['as' => 'workspace.operator.events']);
        $routes->post('event/penugasan-trainer', 'OperatorController::assignEventTrainer', ['as' => 'workspace.operator.events.assign-trainer']);
        $routes->get('event/(:segment)/peserta', 'OperatorController::eventParticipants/$1', ['as' => 'workspace.operator.events.participants']);
        $routes->get('event/(:segment)/peserta/cetak', 'OperatorController::printEventRoster/$1', ['as' => 'workspace.operator.events.roster.print']);
        $routes->get('event/(:num)/presensi/live', 'OperatorController::attendanceLiveStats/$1', ['as' => 'workspace.operator.events.attendance.live']);
        $routes->post('event/(:num)/presensi/buka', 'OperatorController::openEventAttendance/$1', ['as' => 'workspace.operator.events.attendance.open']);
        $routes->post('event/(:num)/presensi/tutup', 'OperatorController::closeEventAttendance/$1', ['as' => 'workspace.operator.events.attendance.close']);
        $routes->post('event/(:segment)/registrasi/bulk', 'OperatorController::bulkEventRegistration/$1', ['as' => 'workspace.operator.events.registration.bulk']);
        $routes->post('event/registrasi/(:segment)/approve', 'OperatorController::approveEventRegistration/$1', ['as' => 'workspace.operator.events.registration.approve']);
        $routes->post('event/registrasi/(:segment)/reject', 'OperatorController::rejectEventRegistration/$1', ['as' => 'workspace.operator.events.registration.reject']);
        $routes->post('event/registrasi/(:segment)/presensi', 'OperatorController::recordEventAttendance/$1', ['as' => 'workspace.operator.events.registration.attendance']);
        $routes->get('kehadiran', 'OperatorController::attendance', ['as' => 'workspace.operator.attendance']);
        $routes->post('kehadiran/(:segment)/update', 'OperatorController::updateAttendance/$1', ['as' => 'workspace.operator.attendance.update']);
        $routes->get('monitoring-pembelajaran', 'OperatorController::learningMonitoring', ['as' => 'workspace.operator.learning-monitoring']);
        $routes->get('verifikasi-sertifikat', 'OperatorController::certificateVerification', ['as' => 'workspace.operator.certificates']);
        $routes->get('enrollment', 'OperatorController::enrollments', ['as' => 'workspace.operator.enrollments']);
        $routes->post('enrollment/(:segment)/aktifkan', 'OperatorController::activateEnrollment/$1', ['as' => 'workspace.operator.enrollments.activate']);
        $routes->post('enrollment/(:segment)/override-nilai', 'OperatorController::overrideEnrollmentScore/$1', ['as' => 'workspace.operator.enrollments.override-score']);
        $routes->get('evaluasi', 'OperatorController::evaluations', ['as' => 'workspace.operator.evaluations']);
        $routes->get('evaluasi/submission/(:segment)', 'OperatorController::reviewSubmission/$1', ['as' => 'workspace.operator.submission.review']);
        $routes->post('evaluasi/submission/(:segment)/override', 'OperatorController::overrideSubmission/$1', ['as' => 'workspace.operator.submission.override']);
        $routes->get('monitoring-aktivitas', 'OperatorController::activityMonitoring', ['as' => 'workspace.operator.activity-monitoring']);
    });

    $routes->group('admin', static function ($routes) {
        $routes->get('/', 'AdminWorkspaceController::index', ['as' => 'workspace.admin.home']);

        // 1. Kelola Landing Page (Admin & Super Admin Only via WorkspaceAuthFilter)
        $routes->group('landing', static function ($routes) {
            $routes->get('/', 'AdminLandingController::index', ['as' => 'workspace.admin.landing']);
            $routes->get('slider', 'AdminLandingController::sliders', ['as' => 'workspace.admin.landing.sliders']);
            $routes->post('slider/simpan', 'AdminLandingController::saveSlider', ['as' => 'workspace.admin.landing.sliders.save']);
            $routes->post('slider/(:num)/toggle', 'AdminLandingController::toggleSlider/$1', ['as' => 'workspace.admin.landing.sliders.toggle']);
            $routes->post('slider/(:num)/duplikat', 'AdminLandingController::duplicateSlider/$1', ['as' => 'workspace.admin.landing.sliders.duplicate']);
            $routes->post('slider/(:num)/hapus', 'AdminLandingController::deleteSlider/$1', ['as' => 'workspace.admin.landing.sliders.delete']);

            $routes->get('pengumuman', 'AdminLandingController::announcements', ['as' => 'workspace.admin.landing.announcements']);
            $routes->post('pengumuman/pengaturan', 'AdminLandingController::saveAnnouncementSettings', ['as' => 'workspace.admin.landing.announcements.settings']);
            $routes->post('pengumuman/simpan', 'AdminLandingController::saveAnnouncement', ['as' => 'workspace.admin.landing.announcements.save']);
            $routes->post('pengumuman/(:num)/toggle', 'AdminLandingController::toggleAnnouncement/$1', ['as' => 'workspace.admin.landing.announcements.toggle']);
            $routes->post('pengumuman/(:num)/hapus', 'AdminLandingController::deleteAnnouncement/$1', ['as' => 'workspace.admin.landing.announcements.delete']);

            $routes->get('profil-lembaga', 'AdminLandingController::institutionProfile', ['as' => 'workspace.admin.landing.profile']);
            $routes->post('profil-lembaga/simpan', 'AdminLandingController::saveInstitutionProfile', ['as' => 'workspace.admin.landing.profile.save']);

            $routes->get('banner-halaman', 'AdminLandingController::pageBanners', ['as' => 'workspace.admin.landing.banners']);
            $routes->post('banner-halaman/simpan', 'AdminLandingController::savePageBanner', ['as' => 'workspace.admin.landing.banners.save']);

            $routes->get('pilar-hierarki', 'AdminLandingController::highlights', ['as' => 'workspace.admin.landing.highlights']);
            $routes->post('pilar-hierarki/simpan', 'AdminLandingController::saveHighlight', ['as' => 'workspace.admin.landing.highlights.save']);
            $routes->post('pilar-hierarki/(:num)/toggle', 'AdminLandingController::toggleHighlight/$1', ['as' => 'workspace.admin.landing.highlights.toggle']);
            $routes->post('pilar-hierarki/(:num)/hapus', 'AdminLandingController::deleteHighlight/$1', ['as' => 'workspace.admin.landing.highlights.delete']);

            $routes->get('portal-eksternal', 'AdminLandingController::portals', ['as' => 'workspace.admin.landing.portals']);
            $routes->post('portal-eksternal/simpan', 'AdminLandingController::savePortal', ['as' => 'workspace.admin.landing.portals.save']);
            $routes->post('portal-eksternal/(:num)/toggle', 'AdminLandingController::togglePortal/$1', ['as' => 'workspace.admin.landing.portals.toggle']);
            $routes->post('portal-eksternal/(:num)/hapus', 'AdminLandingController::deletePortal/$1', ['as' => 'workspace.admin.landing.portals.delete']);

            $routes->get('testimoni', 'AdminLandingController::testimonials', ['as' => 'workspace.admin.landing.testimonials']);
            $routes->post('testimoni/simpan', 'AdminLandingController::saveTestimonial', ['as' => 'workspace.admin.landing.testimonials.save']);
            $routes->post('testimoni/(:num)/toggle', 'AdminLandingController::toggleTestimonial/$1', ['as' => 'workspace.admin.landing.testimonials.toggle']);
            $routes->post('testimoni/(:num)/hapus', 'AdminLandingController::deleteTestimonial/$1', ['as' => 'workspace.admin.landing.testimonials.delete']);

            $routes->get('tim', 'AdminLandingController::teamMembers', ['as' => 'workspace.admin.landing.team']);
            $routes->post('tim/simpan', 'AdminLandingController::saveTeamMember', ['as' => 'workspace.admin.landing.team.save']);
            $routes->post('tim/(:num)/toggle', 'AdminLandingController::toggleTeamMember/$1', ['as' => 'workspace.admin.landing.team.toggle']);
            $routes->post('tim/(:num)/hapus', 'AdminLandingController::deleteTeamMember/$1', ['as' => 'workspace.admin.landing.team.delete']);

            $routes->get('helpdesk', 'AdminLandingController::helpdesk', ['as' => 'workspace.admin.landing.helpdesk']);
            $routes->post('helpdesk/pengaturan', 'AdminLandingController::saveHelpdeskSettings', ['as' => 'workspace.admin.landing.helpdesk.settings']);
            $routes->post('helpdesk/topik/simpan', 'AdminLandingController::saveHelpdeskTopic', ['as' => 'workspace.admin.landing.helpdesk.topic.save']);
            $routes->post('helpdesk/topik/(:num)/toggle', 'AdminLandingController::toggleHelpdeskTopic/$1', ['as' => 'workspace.admin.landing.helpdesk.topic.toggle']);
            $routes->post('helpdesk/topik/(:num)/hapus', 'AdminLandingController::deleteHelpdeskTopic/$1', ['as' => 'workspace.admin.landing.helpdesk.topic.delete']);

            $routes->get('sorotan-carousel', 'AdminLandingController::spotlight', ['as' => 'workspace.admin.landing.spotlight']);
            $routes->post('sorotan-carousel/toggle', 'AdminLandingController::toggleSpotlight', ['as' => 'workspace.admin.landing.spotlight.toggle']);
            $routes->post('sorotan-carousel/order', 'AdminLandingController::orderSpotlight', ['as' => 'workspace.admin.landing.spotlight.order']);
            $routes->post('sorotan-carousel/pengaturan', 'AdminLandingController::saveSpotlightSettings', ['as' => 'workspace.admin.landing.spotlight.settings']);
            $routes->post('sorotan-carousel/bulk', 'AdminLandingController::bulkSpotlight', ['as' => 'workspace.admin.landing.spotlight.bulk']);
        });

        // 2. Manajemen Akses, Pengguna, Verifikasi, OPD & Peran Pengadaan (Admin & Super Admin Only)
        $routes->group('akses', static function ($routes) {
            $routes->get('/', 'AdminAccessController::users', ['as' => 'workspace.admin.access']);
            $routes->get('pengguna', 'AdminAccessController::users', ['as' => 'workspace.admin.access.users']);
            $routes->get('pengguna/tambah', 'AdminAccessController::userForm', ['as' => 'workspace.admin.access.users.create']);
            $routes->post('pengguna/simpan', 'AdminAccessController::saveUser', ['as' => 'workspace.admin.access.users.save']);
            $routes->get('pengguna/(:num)/ubah', 'AdminAccessController::userForm/$1', ['as' => 'workspace.admin.access.users.edit']);
            $routes->get('pengguna/(:num)', 'AdminAccessController::userDetail/$1', ['as' => 'workspace.admin.access.users.detail']);
            $routes->post('pengguna/(:num)/aktifkan', 'AdminAccessController::activateUser/$1', ['as' => 'workspace.admin.access.users.activate']);
            $routes->post('pengguna/(:num)/tolak', 'AdminAccessController::rejectUser/$1', ['as' => 'workspace.admin.access.users.reject']);
            $routes->post('pengguna/(:num)/revisi', 'AdminAccessController::revisionUser/$1', ['as' => 'workspace.admin.access.users.revision']);
            $routes->post('pengguna/(:num)/suspend', 'AdminAccessController::suspendUser/$1', ['as' => 'workspace.admin.access.users.suspend']);
            $routes->post('pengguna/(:num)/reset-password', 'AdminAccessController::resetPassword/$1', ['as' => 'workspace.admin.access.users.reset-password']);
            $routes->post('pengguna/(:num)/roles', 'AdminAccessController::syncUserRoles/$1', ['as' => 'workspace.admin.access.users.roles']);
            $routes->post('pengguna/(:num)/peran-pengadaan', 'AdminAccessController::assignUserProcurementRole/$1', ['as' => 'workspace.admin.access.users.procurement-assign']);
            $routes->post('pengguna/(:num)/hapus', 'AdminAccessController::deleteUser/$1', ['as' => 'workspace.admin.access.users.delete']);
            $routes->post('pengguna/bulk-verifikasi', 'AdminAccessController::bulkVerification', ['as' => 'workspace.admin.access.users.bulk-verif']);

            $routes->get('verifikasi-profil', 'AdminAccessController::verifications', ['as' => 'workspace.admin.access.verifications']);
            $routes->post('verifikasi-profil/(:num)/setujui', 'AdminAccessController::approveVerification/$1', ['as' => 'workspace.admin.access.verifications.approve']);
            $routes->post('verifikasi-profil/(:num)/tolak', 'AdminAccessController::rejectVerification/$1', ['as' => 'workspace.admin.access.verifications.reject']);
            $routes->post('verifikasi-profil/(:num)/revisi', 'AdminAccessController::revisionVerification/$1', ['as' => 'workspace.admin.access.verifications.revision']);

            $routes->get('perubahan-profil', 'AdminAccessController::changeRequests', ['as' => 'workspace.admin.access.change-requests']);
            $routes->get('perubahan-profil/(:num)', 'AdminAccessController::changeRequestDetail/$1', ['as' => 'workspace.admin.access.change-requests.detail']);
            $routes->post('perubahan-profil/(:num)/setujui', 'AdminAccessController::approveChangeRequest/$1', ['as' => 'workspace.admin.access.change-requests.approve']);
            $routes->post('perubahan-profil/(:num)/tolak', 'AdminAccessController::rejectChangeRequest/$1', ['as' => 'workspace.admin.access.change-requests.reject']);
            $routes->post('perubahan-profil/(:num)/revisi', 'AdminAccessController::revisionChangeRequest/$1', ['as' => 'workspace.admin.access.change-requests.revision']);

            $routes->get('opd', 'AdminAccessController::organizations', ['as' => 'workspace.admin.access.opd']);
            $routes->post('opd/simpan', 'AdminAccessController::saveOrganization', ['as' => 'workspace.admin.access.opd.save']);
            $routes->post('opd/(:num)/toggle', 'AdminAccessController::toggleOrganization/$1', ['as' => 'workspace.admin.access.opd.toggle']);
            $routes->post('opd/reconcile-asn', 'AdminAccessController::reconcileAsnOpd', ['as' => 'workspace.admin.access.opd.reconcile']);

            $routes->get('peran-pengadaan', 'AdminAccessController::procurementRoles', ['as' => 'workspace.admin.access.procurement']);
            $routes->post('peran-pengadaan/simpan', 'AdminAccessController::saveProcurementRole', ['as' => 'workspace.admin.access.procurement.save']);
            $routes->post('peran-pengadaan/(:num)/toggle', 'AdminAccessController::toggleProcurementRole/$1', ['as' => 'workspace.admin.access.procurement.toggle']);
            $routes->post('peran-pengadaan/(:num)/hapus', 'AdminAccessController::deleteProcurementRole/$1', ['as' => 'workspace.admin.access.procurement.delete']);
            $routes->post('peran-pengadaan/penugasan/simpan', 'AdminAccessController::storeProcurementAssignment', ['as' => 'workspace.admin.access.procurement.assign']);
            $routes->post('peran-pengadaan/penugasan/(:num)/verifikasi', 'AdminAccessController::verifyProcurementAssignment/$1', ['as' => 'workspace.admin.access.procurement.verify']);

            $routes->get('permohonan-role', 'AdminAccessController::roleRequests', ['as' => 'workspace.admin.access.role-requests']);
            $routes->post('permohonan-role/(:num)/setujui', 'AdminAccessController::approveRoleRequest/$1', ['as' => 'workspace.admin.access.role-requests.approve']);
            $routes->post('permohonan-role/(:num)/tolak', 'AdminAccessController::rejectRoleRequest/$1', ['as' => 'workspace.admin.access.role-requests.reject']);
            $routes->post('permohonan-role/(:num)/revisi', 'AdminAccessController::revisionRoleRequest/$1', ['as' => 'workspace.admin.access.role-requests.revision']);

            $routes->get('role', 'AdminAccessController::rolesMatrix', ['as' => 'workspace.admin.access.roles']);
            $routes->post('role/simpan', 'AdminAccessController::saveRole', ['as' => 'workspace.admin.access.roles.save']);
            $routes->post('role/matrix', 'AdminAccessController::syncRoleMatrix', ['as' => 'workspace.admin.access.roles.matrix']);
            $routes->post('role/(:num)/hapus', 'AdminAccessController::deleteRole/$1', ['as' => 'workspace.admin.access.roles.delete']);

            $routes->post('rekonsiliasi', 'AdminAccessController::reconcileIntegrity', ['as' => 'workspace.admin.access.reconcile']);
        });

        // 3. Kelola Arena Belajar (Program, Course, Kelas, Materi, Quiz, Tugas - Admin & Super Admin Only)
        $routes->group('pembelajaran', static function ($routes) {
            $routes->get('/', 'AdminLearningController::index', ['as' => 'workspace.admin.learning']);
            $routes->post('rekonsiliasi', 'AdminLearningController::reconcileIntegrity', ['as' => 'workspace.admin.learning.reconcile']);

            // Program
            $routes->get('program', 'AdminLearningController::programs', ['as' => 'workspace.admin.learning.programs']);
            $routes->get('program/tambah', 'AdminLearningController::programForm', ['as' => 'workspace.admin.learning.programs.create']);
            $routes->get('program/(:num)/ubah', 'AdminLearningController::programForm/$1', ['as' => 'workspace.admin.learning.programs.edit']);
            $routes->post('program/simpan', 'AdminLearningController::saveProgram', ['as' => 'workspace.admin.learning.programs.save']);
            $routes->post('program/(:num)/toggle', 'AdminLearningController::toggleProgramStatus/$1', ['as' => 'workspace.admin.learning.programs.toggle']);
            $routes->post('program/(:num)/hapus', 'AdminLearningController::deleteProgram/$1', ['as' => 'workspace.admin.learning.programs.delete']);

            // Course
            $routes->get('course', 'AdminLearningController::courses', ['as' => 'workspace.admin.learning.courses']);
            $routes->get('course/tambah', 'AdminLearningController::courseForm', ['as' => 'workspace.admin.learning.courses.create']);
            $routes->get('course/(:num)/ubah', 'AdminLearningController::courseForm/$1', ['as' => 'workspace.admin.learning.courses.edit']);
            $routes->post('course/simpan', 'AdminLearningController::saveCourse', ['as' => 'workspace.admin.learning.courses.save']);
            $routes->post('course/(:num)/toggle', 'AdminLearningController::toggleCourseStatus/$1', ['as' => 'workspace.admin.learning.courses.toggle']);
            $routes->post('course/(:num)/hapus', 'AdminLearningController::deleteCourse/$1', ['as' => 'workspace.admin.learning.courses.delete']);

            // Kelas / Batch + Studio Kurikulum Admin
            $routes->get('kelas', 'AdminLearningController::classes', ['as' => 'workspace.admin.learning.classes']);
            $routes->get('kelas/tambah', 'AdminLearningController::classForm', ['as' => 'workspace.admin.learning.classes.create']);
            $routes->get('kelas/(:num)/ubah', 'AdminLearningController::classForm/$1', ['as' => 'workspace.admin.learning.classes.edit']);
            $routes->post('kelas/simpan', 'AdminLearningController::saveClass', ['as' => 'workspace.admin.learning.classes.save']);
            $routes->post('kelas/(:num)/duplikat', 'AdminLearningController::duplicateClass/$1', ['as' => 'workspace.admin.learning.classes.duplicate']);
            $routes->post('kelas/(:num)/hapus', 'AdminLearningController::deleteClass/$1', ['as' => 'workspace.admin.learning.classes.delete']);
            $routes->get('kelas/(:num)', 'AdminLearningController::classDetail/$1', ['as' => 'workspace.admin.learning.classes.detail']);

            // Trainer, Enrollment, Modul, Lesson, Quiz, Soal, Tugas di Kelas Admin
            $routes->post('kelas/(:num)/trainer/assign', 'AdminLearningController::assignTrainer/$1', ['as' => 'workspace.admin.learning.classes.trainer.assign']);
            $routes->post('kelas/(:num)/trainer/(:num)/cabut', 'AdminLearningController::revokeTrainer/$1/$2', ['as' => 'workspace.admin.learning.classes.trainer.revoke']);

            $routes->post('kelas/(:num)/peserta/tambah', 'AdminLearningController::addEnrollment/$1', ['as' => 'workspace.admin.learning.classes.enrollment.add']);
            $routes->post('kelas/(:num)/peserta/(:num)/status', 'AdminLearningController::updateEnrollmentStatus/$1/$2', ['as' => 'workspace.admin.learning.classes.enrollment.status']);

            $routes->post('kelas/(:num)/modul/simpan', 'AdminLearningController::saveModule/$1', ['as' => 'workspace.admin.learning.classes.module.save']);
            $routes->post('kelas/(:num)/modul/(:num)/toggle', 'AdminLearningController::toggleModule/$1/$2', ['as' => 'workspace.admin.learning.classes.module.toggle']);
            $routes->post('kelas/(:num)/modul/(:num)/hapus', 'AdminLearningController::deleteModule/$1/$2', ['as' => 'workspace.admin.learning.classes.module.delete']);

            $routes->post('kelas/(:num)/lesson/simpan', 'AdminLearningController::saveLesson/$1', ['as' => 'workspace.admin.learning.classes.lesson.save']);
            $routes->post('kelas/(:num)/lesson/(:num)/toggle', 'AdminLearningController::toggleLesson/$1/$2', ['as' => 'workspace.admin.learning.classes.lesson.toggle']);
            $routes->post('kelas/(:num)/lesson/(:num)/hapus', 'AdminLearningController::deleteLesson/$1/$2', ['as' => 'workspace.admin.learning.classes.lesson.delete']);

            $routes->post('kelas/(:num)/quiz/simpan', 'AdminLearningController::saveQuiz/$1', ['as' => 'workspace.admin.learning.classes.quiz.save']);
            $routes->post('kelas/(:num)/quiz/(:num)/toggle', 'AdminLearningController::toggleQuiz/$1/$2', ['as' => 'workspace.admin.learning.classes.quiz.toggle']);
            $routes->post('kelas/(:num)/quiz/(:num)/hapus', 'AdminLearningController::deleteQuiz/$1/$2', ['as' => 'workspace.admin.learning.classes.quiz.delete']);
            $routes->get('kelas/(:num)/quiz/(:num)', 'AdminLearningController::quizDetail/$1/$2', ['as' => 'workspace.admin.learning.classes.quiz.detail']);
            $routes->get('kelas/(:num)/quiz/(:num)/soal/template', 'AdminLearningController::downloadQuestionTemplate/$1/$2', ['as' => 'workspace.admin.learning.classes.quiz.template']);
            $routes->post('kelas/(:num)/quiz/(:num)/soal/import', 'AdminLearningController::importQuestions/$1/$2', ['as' => 'workspace.admin.learning.classes.quiz.import']);
            $routes->post('kelas/(:num)/quiz/(:num)/soal/simpan', 'AdminLearningController::saveQuestion/$1/$2', ['as' => 'workspace.admin.learning.classes.quiz.question.save']);
            $routes->post('kelas/(:num)/quiz/(:num)/soal/(:num)/hapus', 'AdminLearningController::deleteQuestion/$1/$2/$3', ['as' => 'workspace.admin.learning.classes.quiz.question.delete']);

            $routes->post('kelas/(:num)/tugas/simpan', 'AdminLearningController::saveAssignment/$1', ['as' => 'workspace.admin.learning.classes.assignment.save']);
            $routes->post('kelas/(:num)/tugas/(:num)/hapus', 'AdminLearningController::deleteAssignment/$1/$2', ['as' => 'workspace.admin.learning.classes.assignment.delete']);
            $routes->post('kelas/(:num)/submisi/(:num)/nilai', 'AdminLearningController::gradeSubmission/$1/$2', ['as' => 'workspace.admin.learning.classes.submission.grade']);
        });

        // 4. Kelola Event PBJ (Admin & Super Admin Only)
        $routes->group('event', static function ($routes) {
            $routes->get('/', 'AdminEventController::index', ['as' => 'workspace.admin.events']);
            $routes->post('rekonsiliasi', 'AdminEventController::reconcileIntegrity', ['as' => 'workspace.admin.events.reconcile']);
            $routes->get('tambah', 'AdminEventController::eventForm', ['as' => 'workspace.admin.events.create']);
            $routes->get('(:num)/ubah', 'AdminEventController::eventForm/$1', ['as' => 'workspace.admin.events.edit']);
            $routes->post('simpan', 'AdminEventController::saveEvent', ['as' => 'workspace.admin.events.save']);
            $routes->post('(:num)/status', 'AdminEventController::updateStatus/$1', ['as' => 'workspace.admin.events.status']);
            $routes->post('(:num)/toggle-unggulan', 'AdminEventController::toggleFeatured/$1', ['as' => 'workspace.admin.events.toggle-featured']);
            $routes->post('(:num)/duplikat', 'AdminEventController::duplicateEvent/$1', ['as' => 'workspace.admin.events.duplicate']);
            $routes->post('(:num)/hapus', 'AdminEventController::deleteEvent/$1', ['as' => 'workspace.admin.events.delete']);
            $routes->get('(:num)', 'AdminEventController::detail/$1', ['as' => 'workspace.admin.events.detail']);
            $routes->post('(:num)/peserta/bulk-approve', 'AdminEventController::bulkApproveWaitlist/$1', ['as' => 'workspace.admin.events.peserta.bulk-approve']);
            $routes->post('(:num)/peserta/bulk-hadir', 'AdminEventController::bulkRecordAttendance/$1', ['as' => 'workspace.admin.events.peserta.bulk-attendance']);
            $routes->post('(:num)/peserta/tambah', 'AdminEventController::addParticipant/$1', ['as' => 'workspace.admin.events.peserta.add']);
            $routes->get('(:num)/peserta/cari-user', 'AdminEventController::searchAvailableUsers/$1', ['as' => 'workspace.admin.events.peserta.search-users']);
            $routes->get('(:num)/peserta/cetak', 'AdminEventController::printRoster/$1', ['as' => 'workspace.admin.events.roster.print']);
            $routes->get('(:num)/peserta/ekspor-csv', 'AdminEventController::exportParticipantsCsv/$1', ['as' => 'workspace.admin.events.peserta.export-csv']);

            $routes->post('(:num)/rundown', 'AdminEventController::saveRundown/$1', ['as' => 'workspace.admin.events.rundown']);
            $routes->post('(:num)/materi/upload', 'AdminEventController::uploadMaterial/$1', ['as' => 'workspace.admin.events.material.upload']);
            $routes->post('(:num)/materi/(:num)/ubah', 'AdminEventController::updateMaterial/$1/$2', ['as' => 'workspace.admin.events.material.update']);
            $routes->post('(:num)/materi/(:num)/hapus', 'AdminEventController::deleteMaterial/$1/$2', ['as' => 'workspace.admin.events.material.delete']);
            $routes->post('(:num)/assessment', 'AdminEventController::saveAssessment/$1', ['as' => 'workspace.admin.events.assessment']);

            $routes->get('(:num)/presensi/live', 'AdminEventController::attendanceLiveStats/$1', ['as' => 'workspace.admin.events.attendance.live']);
            $routes->post('(:num)/presensi/generate', 'AdminEventController::generateAttendanceCode/$1', ['as' => 'workspace.admin.events.attendance.generate']);
            $routes->post('(:num)/presensi/jadwal', 'AdminEventController::saveAttendanceSchedule/$1', ['as' => 'workspace.admin.events.attendance.schedule']);
            $routes->post('(:num)/presensi/ingatkan', 'AdminEventController::sendAttendanceReminder/$1', ['as' => 'workspace.admin.events.attendance.remind']);
            $routes->post('(:num)/presensi/buka', 'AdminEventController::openAttendance/$1', ['as' => 'workspace.admin.events.attendance.open']);
            $routes->post('(:num)/presensi/tutup', 'AdminEventController::closeAttendance/$1', ['as' => 'workspace.admin.events.attendance.close']);

            $routes->post('(:num)/peserta/(:num)/status', 'AdminEventController::updateRegistrationStatus/$1/$2', ['as' => 'workspace.admin.events.registration.status']);
            $routes->post('(:num)/peserta/(:num)/hadir', 'AdminEventController::recordAttendance/$1/$2', ['as' => 'workspace.admin.events.registration.attendance']);
        });

        // 6. Kelola Berita & Kategori PBJ (Admin & Super Admin Only)
        $routes->group('berita', static function ($routes) {
            $routes->get('/', 'AdminNewsController::index', ['as' => 'workspace.admin.news']);
            $routes->post('rekonsiliasi', 'AdminNewsController::reconcileIntegrity', ['as' => 'workspace.admin.news.reconcile']);
            $routes->get('tambah', 'AdminNewsController::newsForm', ['as' => 'workspace.admin.news.create']);
            $routes->get('(:num)/ubah', 'AdminNewsController::newsForm/$1', ['as' => 'workspace.admin.news.edit']);
            $routes->post('simpan', 'AdminNewsController::saveNews', ['as' => 'workspace.admin.news.save']);
            $routes->post('(:num)/toggle-status', 'AdminNewsController::toggleStatus/$1', ['as' => 'workspace.admin.news.toggle-status']);
            $routes->post('(:num)/toggle-unggulan', 'AdminNewsController::toggleSpotlight/$1', ['as' => 'workspace.admin.news.toggle-spotlight']);
            $routes->post('(:num)/hapus', 'AdminNewsController::deleteNews/$1', ['as' => 'workspace.admin.news.delete']);

            $routes->get('kategori', 'AdminNewsController::categories', ['as' => 'workspace.admin.news.categories']);
            $routes->post('kategori/simpan', 'AdminNewsController::saveCategory', ['as' => 'workspace.admin.news.categories.save']);
            $routes->post('kategori/(:num)/toggle', 'AdminNewsController::toggleCategory/$1', ['as' => 'workspace.admin.news.categories.toggle']);
            $routes->post('kategori/(:num)/hapus', 'AdminNewsController::deleteCategory/$1', ['as' => 'workspace.admin.news.categories.delete']);
        });

        // 7. Kelola Sertifikat Terpadu: Arsip, Desain Template Visual & Batch Progress (Admin & Super Admin Only)
        $routes->group('sertifikat', static function ($routes) {
            $routes->get('/', 'AdminCertificateController::index', ['as' => 'workspace.admin.certificates']);
            $routes->post('verifikasi/cari', 'AdminCertificateController::verifyLookup', ['as' => 'workspace.admin.certificates.verify']);

            $routes->get('batch', 'AdminCertificateController::batch', ['as' => 'workspace.admin.certificates.batch']);
            $routes->post('batch/learning', 'AdminCertificateController::processLearningBatch', ['as' => 'workspace.admin.certificates.batch.learning']);
            $routes->post('batch/event', 'AdminCertificateController::processEventBatch', ['as' => 'workspace.admin.certificates.batch.event']);

            $routes->get('template', 'AdminCertificateController::templates', ['as' => 'workspace.admin.certificates.templates']);
            $routes->get('template/tambah', 'AdminCertificateController::templateForm', ['as' => 'workspace.admin.certificates.templates.create']);
            $routes->get('template/(:num)/ubah', 'AdminCertificateController::templateForm/$1', ['as' => 'workspace.admin.certificates.templates.edit']);
            $routes->post('template/simpan', 'AdminCertificateController::saveTemplate', ['as' => 'workspace.admin.certificates.templates.save']);
            $routes->post('template/inspect-pdf', 'AdminCertificateController::inspectPdf', ['as' => 'workspace.admin.certificates.templates.inspect-pdf']);
            $routes->post('template/live-preview-pdf', 'AdminCertificateController::livePreviewPdf', ['as' => 'workspace.admin.certificates.templates.live-preview-pdf']);
            $routes->get('template/(:num)/background-file', 'AdminCertificateController::serveBackgroundFile/$1', ['as' => 'workspace.admin.certificates.templates.background-file']);
            $routes->get('template/(:num)/preview-pdf', 'AdminCertificateController::previewTemplatePdf/$1', ['as' => 'workspace.admin.certificates.templates.preview-pdf']);
            $routes->post('template/(:num)/aktifkan', 'AdminCertificateController::toggleTemplate/$1/1', ['as' => 'workspace.admin.certificates.templates.activate']);
            $routes->post('template/(:num)/nonaktifkan', 'AdminCertificateController::toggleTemplate/$1/0', ['as' => 'workspace.admin.certificates.templates.deactivate']);
            $routes->post('template/(:num)/hapus', 'AdminCertificateController::deleteTemplate/$1', ['as' => 'workspace.admin.certificates.templates.delete']);

            $routes->get('(:num)', 'AdminCertificateController::detail/$1', ['as' => 'workspace.admin.certificates.detail']);
            $routes->get('(:num)/preview', 'AdminCertificateController::previewPdf/$1', ['as' => 'workspace.admin.certificates.preview']);
            $routes->get('(:num)/unduh', '\App\Controllers\Certificate\CertificateDownloadController::download/$1', ['as' => 'workspace.admin.certificates.download']);
            $routes->post('(:num)/cabut', 'AdminCertificateController::revoke/$1', ['as' => 'workspace.admin.certificates.revoke']);
            $routes->post('(:num)/hapus-requeue', 'AdminCertificateController::deleteAndRequeue/$1', ['as' => 'workspace.admin.certificates.delete-requeue']);
        });

        // 8. Kelola Regulasi PBJ (Admin & Super Admin Only)
        $routes->group('regulasi', static function ($routes) {
            $routes->get('/', 'AdminRegulationController::index', ['as' => 'workspace.admin.regulations']);
            $routes->post('rekonsiliasi', 'AdminRegulationController::reconcileIntegrity', ['as' => 'workspace.admin.regulations.reconcile']);
            $routes->get('tambah', 'AdminRegulationController::create', ['as' => 'workspace.admin.regulations.create']);
            $routes->post('simpan', 'AdminRegulationController::save', ['as' => 'workspace.admin.regulations.save']);
            $routes->get('(:num)/ubah', 'AdminRegulationController::edit/$1', ['as' => 'workspace.admin.regulations.edit']);
            $routes->post('(:num)/workflow', 'AdminRegulationController::workflow/$1', ['as' => 'workspace.admin.regulations.workflow']);
            $routes->post('(:num)/toggle-unggulan', 'AdminRegulationController::toggleFeatured/$1', ['as' => 'workspace.admin.regulations.toggle-featured']);
            $routes->post('(:num)/hapus', 'AdminRegulationController::delete/$1', ['as' => 'workspace.admin.regulations.delete']);
            $routes->post('(:num)/versi/simpan', 'AdminRegulationController::addVersion/$1', ['as' => 'workspace.admin.regulations.version.save']);
            $routes->post('(:num)/versi/aktif', 'AdminRegulationController::setCurrentVersion/$1', ['as' => 'workspace.admin.regulations.version.current']);
            $routes->post('(:num)/kompetensi/tambah', 'AdminRegulationController::attachCompetency/$1', ['as' => 'workspace.admin.regulations.competency.attach']);
            $routes->post('(:num)/kompetensi/(:num)/hapus', 'AdminRegulationController::detachCompetency/$1/$2', ['as' => 'workspace.admin.regulations.competency.detach']);

            $routes->get('kategori', 'AdminRegulationController::categories', ['as' => 'workspace.admin.regulations.categories']);
            $routes->post('kategori/simpan', 'AdminRegulationController::saveCategory', ['as' => 'workspace.admin.regulations.categories.save']);
            $routes->post('kategori/(:num)/toggle', 'AdminRegulationController::toggleCategory/$1', ['as' => 'workspace.admin.regulations.categories.toggle']);
            $routes->post('kategori/(:num)/hapus', 'AdminRegulationController::deleteCategory/$1', ['as' => 'workspace.admin.regulations.categories.delete']);

            $routes->get('relasi', 'AdminRegulationController::relations', ['as' => 'workspace.admin.regulations.relations']);
            $routes->post('relasi/simpan', 'AdminRegulationController::saveRelation', ['as' => 'workspace.admin.regulations.relations.save']);
            $routes->post('relasi/(:num)/hapus', 'AdminRegulationController::deleteRelation/$1', ['as' => 'workspace.admin.regulations.relations.delete']);

            $routes->get('tahapan', 'AdminRegulationController::stages', ['as' => 'workspace.admin.regulations.stages']);
            $routes->post('tahapan/simpan', 'AdminRegulationController::saveStage', ['as' => 'workspace.admin.regulations.stages.save']);
            $routes->post('tahapan/(:num)/toggle', 'AdminRegulationController::toggleStage/$1', ['as' => 'workspace.admin.regulations.stages.toggle']);
            $routes->post('tahapan/(:num)/hapus', 'AdminRegulationController::deleteStage/$1', ['as' => 'workspace.admin.regulations.stages.delete']);

            $routes->get('kompetensi', 'AdminRegulationController::competencies', ['as' => 'workspace.admin.regulations.competencies']);
            $routes->post('kompetensi/simpan', 'AdminRegulationController::saveCompetency', ['as' => 'workspace.admin.regulations.competencies.save']);
            $routes->post('kompetensi/(:num)/toggle', 'AdminRegulationController::toggleCompetency/$1', ['as' => 'workspace.admin.regulations.competencies.toggle']);
            $routes->post('kompetensi/(:num)/hapus', 'AdminRegulationController::deleteCompetency/$1', ['as' => 'workspace.admin.regulations.competencies.delete']);

            $routes->get('log-unduhan', 'AdminRegulationController::downloadLogs', ['as' => 'workspace.admin.regulations.download-logs']);
            $routes->get('(:num)', 'AdminRegulationController::detail/$1', ['as' => 'workspace.admin.regulations.detail']);
        });

        // 9. Kelola Bunga Rampai & Manajemen Pengetahuan (Admin & Super Admin Only)
        $routes->group('bunga-rampai', static function ($routes) {
            $routes->get('/', 'AdminKnowledgeController::index', ['as' => 'workspace.admin.knowledge']);
            $routes->post('rekonsiliasi', 'AdminKnowledgeController::reconcileIntegrity', ['as' => 'workspace.admin.knowledge.reconcile']);
            $routes->get('tambah', 'AdminKnowledgeController::create', ['as' => 'workspace.admin.knowledge.create']);
            $routes->post('simpan', 'AdminKnowledgeController::save', ['as' => 'workspace.admin.knowledge.save']);
            $routes->get('(:num)/ubah', 'AdminKnowledgeController::edit/$1', ['as' => 'workspace.admin.knowledge.edit']);
            $routes->post('(:num)/toggle-status', 'AdminKnowledgeController::toggleStatus/$1', ['as' => 'workspace.admin.knowledge.toggle-status']);
            $routes->post('(:num)/toggle-unggulan', 'AdminKnowledgeController::toggleFeatured/$1', ['as' => 'workspace.admin.knowledge.toggle-featured']);
            $routes->post('(:num)/hapus', 'AdminKnowledgeController::delete/$1', ['as' => 'workspace.admin.knowledge.delete']);

            $routes->get('media', 'AdminKnowledgeController::media', ['as' => 'workspace.admin.knowledge.media']);
            $routes->post('media/simpan', 'AdminKnowledgeController::saveMedia', ['as' => 'workspace.admin.knowledge.media.save']);
            $routes->post('media/(:num)/toggle-unggulan', 'AdminKnowledgeController::toggleMediaFeatured/$1', ['as' => 'workspace.admin.knowledge.media.toggle-featured']);
            $routes->post('media/(:num)/hapus', 'AdminKnowledgeController::deleteMedia/$1', ['as' => 'workspace.admin.knowledge.media.delete']);

            $routes->get('kategori', 'AdminKnowledgeController::categories', ['as' => 'workspace.admin.knowledge.categories']);
            $routes->post('kategori/simpan', 'AdminKnowledgeController::saveCategory', ['as' => 'workspace.admin.knowledge.categories.save']);
            $routes->post('kategori/(:num)/toggle', 'AdminKnowledgeController::toggleCategory/$1', ['as' => 'workspace.admin.knowledge.categories.toggle']);
            $routes->post('kategori/(:num)/hapus', 'AdminKnowledgeController::deleteCategory/$1', ['as' => 'workspace.admin.knowledge.categories.delete']);

            $routes->get('tagar', 'AdminKnowledgeController::tags', ['as' => 'workspace.admin.knowledge.tags']);
            $routes->post('tagar/simpan', 'AdminKnowledgeController::saveTag', ['as' => 'workspace.admin.knowledge.tags.save']);
            $routes->post('tagar/(:num)/hapus', 'AdminKnowledgeController::deleteTag/$1', ['as' => 'workspace.admin.knowledge.tags.delete']);
        });
    });

    // Universal SIRUP Compliance Engine v3.1 (Audit RUP Otomatis)
    $routes->group('audit-rup', static function ($routes) {
        $routes->get('/', 'RupAuditController::index', ['as' => 'workspace.rup-audit.index']);
        $routes->post('upload', 'RupAuditController::upload', ['as' => 'workspace.rup-audit.upload']);
        $routes->get('detail/(:segment)', 'RupAuditController::detail/$1', ['as' => 'workspace.rup-audit.detail']);
        $routes->get('api-row-detail/(:num)', 'RupAuditController::apiRowDetail/$1', ['as' => 'workspace.rup-audit.api-row-detail']);
        $routes->get('export-excel/(:segment)', 'RupAuditController::exportExcel/$1', ['as' => 'workspace.rup-audit.export-excel']);
        $routes->get('export-pdf/(:segment)/(:any)', 'RupAuditController::exportPdf/$1/$2', ['as' => 'workspace.rup-audit.export-pdf']);
        $routes->post('delete/(:segment)', 'RupAuditController::deleteBatch/$1', ['as' => 'workspace.rup-audit.delete']);
    });
});

// /profil/* routes were migrated to /workspace/profil/* (route-contract.md Â§6.3).
// See Workspace group below.

$routes->group('dashboard', ['namespace' => 'App\Controllers\Admin'], static function ($routes) {
    $routes->get('masuk', '\App\Controllers\Dashboard\Auth\LoginController::index', ['as' => 'dashboard.auth.login']);
    $routes->post('masuk', '\App\Controllers\Dashboard\Auth\LoginController::attemptLogin', ['as' => 'dashboard.auth.login.attempt']);
    // Password reset (unified to Dashboard\Auth\PasswordController)
    $routes->get('lupa-kata-sandi', '\App\Controllers\Dashboard\Auth\PasswordController::forgotForm', ['as' => 'dashboard.auth.password.forgot']);
    $routes->post('lupa-kata-sandi', '\App\Controllers\Dashboard\Auth\PasswordController::sendReset', ['as' => 'dashboard.auth.password.send-reset']);
    $routes->get('reset-kata-sandi/(:segment)', '\App\Controllers\Dashboard\Auth\PasswordController::resetForm/$1', ['as' => 'dashboard.auth.password.reset']);
    $routes->post('reset-kata-sandi/(:segment)', '\App\Controllers\Dashboard\Auth\PasswordController::updatePassword/$1', ['as' => 'dashboard.auth.password.update']);

    // Account status (unified to Dashboard\Auth\AccountStatusController)
    $routes->get('status-akun', '\App\Controllers\Dashboard\Auth\AccountStatusController::show', ['as' => 'dashboard.auth.account-status']);
    $routes->post('status-akun/ajukan-revisi', '\App\Controllers\Dashboard\Auth\AccountStatusController::submitRevision', ['as' => 'dashboard.auth.account-status.submit-revision']);

    // NOTE: dashboard/verifikasi/{token} (email verification) is intentionally
    // removed. CLAUDE.md Â§9 forbids email-token gate; account activation goes
    // through admin/operator profile_verifications approval.
    $routes->get('keluar', '\App\Controllers\Dashboard\Auth\LoginController::logoutPreview', ['as' => 'dashboard.auth.logout.preview']);
    $routes->post('keluar', '\App\Controllers\Dashboard\Auth\LoginController::logout', ['as' => 'dashboard.auth.logout']);

    $routes->group('daftar', static function ($routes) {
        // Langkah 1: Akun dasar + tipe profil
        $routes->get('/', '\App\Controllers\Dashboard\Auth\RegisterController::index', ['as' => 'dashboard.auth.register',]);
        $routes->post('/', '\App\Controllers\Dashboard\Auth\RegisterController::attempt', ['as' => 'dashboard.auth.register.attempt',]);

        // Langkah 2: Wilayah dan alamat ringkas
        $routes->get('wilayah', '\App\Controllers\Dashboard\Auth\RegisterController::registerAddress', ['as' => 'dashboard.auth.register.address',]);
        $routes->post('wilayah', '\App\Controllers\Dashboard\Auth\RegisterController::registerAddressAttempt', ['as' => 'dashboard.auth.register.address.attempt',]);
        $routes->get('wilayah/options', '\App\Controllers\Dashboard\Auth\RegisterController::wilayahOptions', ['as' => 'dashboard.auth.register.address.options.root',]);
        $routes->get('wilayah/options/(:segment)', '\App\Controllers\Dashboard\Auth\RegisterController::wilayahOptions/$1', ['as' => 'dashboard.auth.register.address.options',]);

        // Langkah 3: Profil khusus berdasarkan tipe profil
        $routes->get('profil/asn', '\App\Controllers\Dashboard\Auth\RegisterController::registerAsn', ['as' => 'dashboard.auth.register.profile.asn',]);

        $routes->get('profil/penyedia', '\App\Controllers\Dashboard\Auth\RegisterController::registerProvider', ['as' => 'dashboard.auth.register.profile.provider',]);

        $routes->get('profil/akademisi', '\App\Controllers\Dashboard\Auth\RegisterController::registerAcademic', ['as' => 'dashboard.auth.register.profile.academic',]);

        $routes->get('profil/masyarakat', '\App\Controllers\Dashboard\Auth\RegisterController::registerPublic', ['as' => 'dashboard.auth.register.profile.public',]);
        $routes->post('profil/(:segment)', '\App\Controllers\Dashboard\Auth\RegisterController::registerProfileAttempt/$1', ['as' => 'dashboard.auth.register.profile.attempt',]);

        // Langkah 4: Tinjau data dan persetujuan
        $routes->get('tinjau', '\App\Controllers\Dashboard\Auth\RegisterController::registerReview', ['as' => 'dashboard.auth.register.review',]);
        $routes->post('tinjau', '\App\Controllers\Dashboard\Auth\RegisterController::registerReviewAttempt', ['as' => 'dashboard.auth.register.review.attempt',]);

        // Hasil submit UI-only
        $routes->get('berhasil', '\App\Controllers\Dashboard\Auth\RegisterController::registerSuccess', ['as' => 'dashboard.auth.register.success',]);
    });

    $routes->get('/', 'DashboardController::index', ['as' => 'dashboard.home']);

    // Direct approval shortcuts / compatibility
    $routes->get('approvals', 'ApprovalController::index');
    $routes->get('approvals/history', 'ApprovalController::history');
    $routes->get('approvals/(:segment)', 'ApprovalController::detail/$1');
    $routes->match(['GET', 'POST'], 'approvals/(:segment)/approve', 'ApprovalController::approve/$1');
    $routes->match(['GET', 'POST'], 'approvals/(:segment)/reject', 'ApprovalController::reject/$1');

    $routes->group('profile', static function ($routes) {
        $routes->get('/', 'ProfileController::index', ['as' => 'dashboard.profile.index']);
        $routes->get('edit', 'ProfileController::edit', ['as' => 'dashboard.profile.edit']);
        $routes->post('edit', 'ProfileController::update', ['as' => 'dashboard.profile.update']);
        $routes->post('update', 'ProfileController::update', ['as' => 'dashboard.profile.update.alt']);
        $routes->get('password', 'ProfileController::password', ['as' => 'dashboard.profile.password']);
        $routes->post('password', 'ProfileController::updatePassword', ['as' => 'dashboard.profile.password.update']);
        $routes->get('preferences', 'ProfileController::preferences', ['as' => 'dashboard.profile.preferences']);
        $routes->post('preferences', 'ProfileController::updatePreferences', ['as' => 'dashboard.profile.preferences.update']);
    });

    $routes->group('akses', static function ($routes) {
        $routes->get('pengguna', 'UserController::index', ['as' => 'dashboard.access.users']);
        $routes->get('pengguna/tambah', 'UserController::create', ['as' => 'dashboard.access.users.create']);
        $routes->post('pengguna/tambah', 'UserController::store', ['as' => 'dashboard.access.users.store']);
        $routes->post('pengguna', 'UserController::store', ['as' => 'dashboard.access.users.store']);
        $routes->get('pengguna/(:segment)/ubah', 'UserController::edit/$1', ['as' => 'dashboard.access.users.edit']);
        $routes->post('pengguna/(:segment)/ubah', 'UserController::update/$1', ['as' => 'dashboard.access.users.update']);
        $routes->post('pengguna/(:segment)/aktifkan', 'UserController::activate/$1', ['as' => 'dashboard.access.users.activate']);
        $routes->post('pengguna/(:segment)/tolak', 'UserController::reject/$1', ['as' => 'dashboard.access.users.reject']);
        $routes->post('pengguna/(:segment)/suspend', 'UserController::suspend/$1', ['as' => 'dashboard.access.users.suspend']);
        $routes->post('pengguna/(:segment)/reset-password', 'UserController::resetPassword/$1', ['as' => 'dashboard.access.users.reset-password']);
        $routes->post('pengguna/(:segment)/hapus', 'UserController::delete/$1', ['as' => 'dashboard.access.users.delete']);
        $routes->get('pengguna/(:segment)/impact-summary', 'UserController::impactSummary/$1', ['as' => 'dashboard.access.users.impact-summary']);
        $routes->get('pengguna/(:segment)', 'UserController::detail/$1', ['as' => 'dashboard.access.users.detail']);
        $routes->get('verifikasi-profil', 'UserProfileVerificationController::index', ['as' => 'dashboard.access.profile-verifications']);
        $routes->get('verifikasi-profil/(:segment)', 'UserProfileVerificationController::detail/$1', ['as' => 'dashboard.access.profile-verifications.detail']);
        $routes->post('verifikasi-profil/(:segment)/setujui', 'UserProfileVerificationController::approve/$1', ['as' => 'dashboard.access.profile-verifications.approve']);
        $routes->post('verifikasi-profil/(:segment)/tolak', 'UserProfileVerificationController::reject/$1', ['as' => 'dashboard.access.profile-verifications.reject']);
        $routes->post('verifikasi-profil/(:segment)/revisi', 'UserProfileVerificationController::requestRevision/$1', ['as' => 'dashboard.access.profile-verifications.revision']);
        $routes->get('permohonan-perubahan-profil', 'UserProfileVerificationController::changeRequests', ['as' => 'dashboard.access.profile-change-requests']);
        $routes->get('permohonan-perubahan-profil/(:segment)', 'UserProfileVerificationController::changeRequestDetail/$1', ['as' => 'dashboard.access.profile-change-requests.detail']);
        $routes->post('permohonan-perubahan-profil/(:segment)/setujui', 'UserProfileVerificationController::changeApprove/$1', ['as' => 'dashboard.access.profile-change-requests.approve']);
        $routes->post('permohonan-perubahan-profil/(:segment)/tolak', 'UserProfileVerificationController::changeReject/$1', ['as' => 'dashboard.access.profile-change-requests.reject']);
        $routes->post('permohonan-perubahan-profil/(:segment)/revisi', 'UserProfileVerificationController::changeRequestRevision/$1', ['as' => 'dashboard.access.profile-change-requests.revision']);
        $routes->get('role', 'RoleController::index', ['as' => 'dashboard.access.roles']);
        $routes->get('role/tambah', 'RoleController::create', ['as' => 'dashboard.access.roles.create']);
        $routes->post('role/tambah', 'RoleController::store', ['as' => 'dashboard.access.roles.store']);
        $routes->get('role/(:segment)/ubah', 'RoleController::edit/$1', ['as' => 'dashboard.access.roles.edit']);
        $routes->post('role/(:segment)/ubah', 'RoleController::update/$1', ['as' => 'dashboard.access.roles.update']);
        $routes->post('role/(:segment)/hapus', 'RoleController::delete/$1', ['as' => 'dashboard.access.roles.delete']);
        $routes->get('role/matrix', 'RoleController::matrix', ['as' => 'dashboard.access.roles.matrix']);
        $routes->post('role/matrix', 'RoleController::syncMatrix', ['as' => 'dashboard.access.roles.matrix.sync']);
        $routes->get('role/(:segment)', 'RoleController::detail/$1', ['as' => 'dashboard.access.roles.detail']);
        $routes->get('permission', 'PermissionController::index', ['as' => 'dashboard.access.permissions']);
        $routes->post('permission/sync-katalog', 'PermissionController::syncCatalog', ['as' => 'dashboard.access.permissions.syncCatalog']);
        $routes->post('permission/import', 'PermissionController::import', ['as' => 'dashboard.access.permissions.import']);
        $routes->get('permission/tambah', 'PermissionController::create', ['as' => 'dashboard.access.permissions.create']);
        $routes->post('permission/tambah', 'PermissionController::store', ['as' => 'dashboard.access.permissions.store']);
        $routes->post('permission/(:segment)/ubah', 'PermissionController::update/$1', ['as' => 'dashboard.access.permissions.update']);
        $routes->post('permission/(:segment)/nonaktifkan', 'PermissionController::deactivate/$1', ['as' => 'dashboard.access.permissions.deactivate']);
        $routes->post('permission/(:segment)/aktifkan', 'PermissionController::activate/$1', ['as' => 'dashboard.access.permissions.activate']);
        $routes->post('permission/(:segment)/grant-role', 'PermissionController::grantRole/$1', ['as' => 'dashboard.access.permissions.grantRole']);
        $routes->post('permission/(:segment)/revoke-role/(:segment)', 'PermissionController::revokeRole/$1/$2', ['as' => 'dashboard.access.permissions.revokeRole']);
        $routes->post('permission/(:segment)/hapus', 'PermissionController::delete/$1', ['as' => 'dashboard.access.permissions.delete']);
        $routes->get('permission/(:segment)', 'PermissionController::detail/$1', ['as' => 'dashboard.access.permissions.detail']);
        $routes->get('permohonan-role', 'RoleRequestReviewController::index', ['as' => 'dashboard.access.role-requests']);
        $routes->get('permohonan-role/(:segment)', 'RoleRequestReviewController::detail/$1', ['as' => 'dashboard.access.role-requests.detail']);
        $routes->post('permohonan-role/(:segment)/setujui', 'RoleRequestReviewController::approve/$1', ['as' => 'dashboard.access.role-requests.approve']);
        $routes->post('permohonan-role/(:segment)/tolak', 'RoleRequestReviewController::reject/$1', ['as' => 'dashboard.access.role-requests.reject']);
        $routes->post('permohonan-role/(:segment)/revisi', 'RoleRequestReviewController::requestRevision/$1', ['as' => 'dashboard.access.role-requests.revision']);
        $routes->get('unit-organisasi', 'OrganizationController::index', ['as' => 'dashboard.access.organization-units']);
        $routes->get('unit-organisasi/tambah', 'OrganizationController::create', ['as' => 'dashboard.access.organization-units.create']);
        $routes->post('unit-organisasi/tambah', 'OrganizationController::store', ['as' => 'dashboard.access.organization-units.store']);
        $routes->get('unit-organisasi/(:segment)/ubah', 'OrganizationController::edit/$1', ['as' => 'dashboard.access.organization-units.edit']);
        $routes->post('unit-organisasi/(:segment)/ubah', 'OrganizationController::update/$1', ['as' => 'dashboard.access.organization-units.update']);
        $routes->post('unit-organisasi/(:segment)/nonaktifkan', 'OrganizationController::deactivate/$1', ['as' => 'dashboard.access.organization-units.deactivate']);
        $routes->post('unit-organisasi/(:segment)/aktifkan', 'OrganizationController::activate/$1', ['as' => 'dashboard.access.organization-units.activate']);
        $routes->get('unit-organisasi/(:segment)', 'OrganizationController::detail/$1', ['as' => 'dashboard.access.organization-units.detail']);
        $routes->get('peran-pengadaan', 'ProcurementRoleController::index', ['as' => 'dashboard.access.procurement-roles']);
        $routes->get('peran-pengadaan/tambah', 'ProcurementRoleController::create', ['as' => 'dashboard.access.procurement-roles.create']);
        $routes->post('peran-pengadaan/tambah', 'ProcurementRoleController::store', ['as' => 'dashboard.access.procurement-roles.store']);
        $routes->get('peran-pengadaan/(:segment)/ubah', 'ProcurementRoleController::edit/$1', ['as' => 'dashboard.access.procurement-roles.edit']);
        $routes->post('peran-pengadaan/(:segment)/ubah', 'ProcurementRoleController::update/$1', ['as' => 'dashboard.access.procurement-roles.update']);
        $routes->post('peran-pengadaan/(:segment)/nonaktifkan', 'ProcurementRoleController::deactivate/$1', ['as' => 'dashboard.access.procurement-roles.deactivate']);
        $routes->post('peran-pengadaan/(:segment)/aktifkan', 'ProcurementRoleController::activate/$1', ['as' => 'dashboard.access.procurement-roles.activate']);
        $routes->post('peran-pengadaan/(:segment)/hapus', 'ProcurementRoleController::delete/$1', ['as' => 'dashboard.access.procurement-roles.delete']);
        $routes->get('penugasan-pengadaan', 'ProcurementRoleController::assignments', ['as' => 'dashboard.access.procurement-assignments']);
        $routes->post('penugasan-pengadaan', 'ProcurementRoleController::storeAssignment', ['as' => 'dashboard.access.procurement-assignments.store']);
        $routes->post('penugasan-pengadaan/(:segment)/verifikasi', 'ProcurementRoleController::verifyAssignment/$1', ['as' => 'dashboard.access.procurement-assignments.verify']);
        $routes->get('peran-pengadaan/(:segment)', 'ProcurementRoleController::detail/$1', ['as' => 'dashboard.access.procurement-roles.detail']);

        // Audit akses (per spec: /dashboard/akses/audit)
        $routes->group('audit', static function ($routes) {
            $routes->get('/', 'AuditController::index', ['as' => 'dashboard.access.audit']);
            $routes->get('export', 'AuditController::exportCsv', ['as' => 'dashboard.access.audit.export']);
            $routes->get('(:segment)', 'AuditController::detail/$1', ['as' => 'dashboard.access.audit.detail']);
        });
    });

    $routes->group('pembelajaran', ['namespace' => 'App\Controllers\Learning'], static function ($routes) {
        $routes->addRedirect('pengajar', 'dashboard/pembelajaran/kelas');
        // 1. Overview
        $routes->get('', 'LearningOverviewController::index', ['as' => 'dashboard.learning.overview']);

        // 2. Program
        $routes->get('program', 'ProgramController::index', ['as' => 'dashboard.learning.programs']);
        $routes->post('program', 'ProgramController::store', ['as' => 'dashboard.learning.programs.store']);
        $routes->get('program/tambah', 'ProgramController::create', ['as' => 'dashboard.learning.programs.create']);
        $routes->get('program/(:segment)/ubah', 'ProgramController::edit/$1', ['as' => 'dashboard.learning.programs.edit']);
        $routes->post('program/(:segment)/ubah', 'ProgramController::update/$1', ['as' => 'dashboard.learning.programs.update']);
        $routes->post('program/(:segment)/hapus', 'ProgramController::delete/$1', ['as' => 'dashboard.learning.programs.delete']);
        $routes->get('program/(:segment)', 'ProgramController::detail/$1', ['as' => 'dashboard.learning.programs.detail']);

        // 3. Course
        $routes->get('course', 'CourseController::index', ['as' => 'dashboard.learning.courses']);
        $routes->post('course', 'CourseController::store', ['as' => 'dashboard.learning.courses.store']);
        $routes->get('course/tambah', 'CourseController::create', ['as' => 'dashboard.learning.courses.create']);
        $routes->get('course/(:segment)/ubah', 'CourseController::edit/$1', ['as' => 'dashboard.learning.courses.edit']);
        $routes->post('course/(:segment)/ubah', 'CourseController::update/$1', ['as' => 'dashboard.learning.courses.update']);
        $routes->post('course/(:segment)/hapus', 'CourseController::delete/$1', ['as' => 'dashboard.learning.courses.delete']);
        $routes->get('course/(:segment)', 'CourseController::detail/$1', ['as' => 'dashboard.learning.courses.detail']);

        // 4. Class / Batch
        $routes->get('kelas', 'LearningClassController::index', ['as' => 'dashboard.learning.classes']);
        $routes->post('kelas', 'LearningClassController::store', ['as' => 'dashboard.learning.classes.store']);
        $routes->get('kelas/tambah', 'LearningClassController::create', ['as' => 'dashboard.learning.classes.create']);
        $routes->get('kelas/(:segment)/ubah', 'LearningClassController::edit/$1', ['as' => 'dashboard.learning.classes.edit']);
        $routes->post('kelas/(:segment)/ubah', 'LearningClassController::update/$1', ['as' => 'dashboard.learning.classes.update']);
        $routes->post('kelas/(:segment)/hapus', 'LearningClassController::delete/$1', ['as' => 'dashboard.learning.classes.delete']);
        $routes->get('kelas/(:segment)', 'LearningClassController::detail/$1', ['as' => 'dashboard.learning.classes.detail']);
        $routes->post('kelas/(:segment)/trainer', 'LearningClassController::assignTrainer/$1', ['as' => 'dashboard.learning.classes.assign-trainer']);
        $routes->post('kelas/(:segment)/trainer/(:segment)/cabut', 'LearningClassController::revokeTrainer/$1/$2', ['as' => 'dashboard.learning.classes.revoke-trainer']);
        $routes->post('kelas/(:segment)/duplikasi', 'LearningClassController::duplicateBatch/$1', ['as' => 'dashboard.learning.classes.duplicate']);
        $routes->get('kelas/(:segment)/gradebook/export', 'LearningClassController::exportGradebook/$1', ['as' => 'dashboard.learning.classes.gradebook.export']);

        // 5. Trainer Assignment
        $routes->get('trainer', 'TrainerAssignmentController::index', ['as' => 'dashboard.learning.trainers']);
        $routes->post('trainer/assign', 'TrainerAssignmentController::assign', ['as' => 'dashboard.learning.trainers.assign']);
        $routes->post('trainer/(:segment)/(:segment)/cabut', 'TrainerAssignmentController::revoke/$1/$2', ['as' => 'dashboard.learning.trainers.revoke']);

        // 6. Peserta & Enrollment
        $routes->get('enrollment', 'EnrollmentController::index', ['as' => 'dashboard.learning.enrollments']);
        $routes->get('enrollment/(:segment)', 'EnrollmentController::detail/$1', ['as' => 'dashboard.learning.enrollments.detail']);
        $routes->post('enrollment/tambah', 'EnrollmentController::store', ['as' => 'dashboard.learning.enrollments.store']);
        $routes->post('enrollment/(:segment)/approve', 'EnrollmentController::approve/$1', ['as' => 'dashboard.learning.enrollments.approve']);
        $routes->post('enrollment/(:segment)/reject', 'EnrollmentController::reject/$1', ['as' => 'dashboard.learning.enrollments.reject']);
        $routes->post('enrollment/(:segment)/status', 'EnrollmentController::status/$1', ['as' => 'dashboard.learning.enrollments.status']);
        $routes->post('enrollment/(:segment)/hapus', 'EnrollmentController::delete/$1', ['as' => 'dashboard.learning.enrollments.delete']);

        // 7. Curriculum Management
        $routes->get('kurikulum', 'CurriculumController::index', ['as' => 'dashboard.learning.curriculum']);
        $routes->get('kurikulum/kelas/(:segment)', 'CurriculumController::index/$1', ['as' => 'dashboard.learning.curriculum.class']);
        $routes->post('kurikulum/modul', 'CurriculumController::storeModule', ['as' => 'dashboard.learning.curriculum.module.store']);
        $routes->post('kurikulum/modul/(:segment)/ubah', 'CurriculumController::updateModule/$1', ['as' => 'dashboard.learning.curriculum.module.update']);
        $routes->post('kurikulum/modul/(:segment)/hapus', 'CurriculumController::deleteModule/$1', ['as' => 'dashboard.learning.curriculum.module.delete']);
        $routes->post('kurikulum/lesson', 'CurriculumController::storeLesson', ['as' => 'dashboard.learning.curriculum.lesson.store']);
        $routes->post('kurikulum/lesson/(:segment)/ubah', 'CurriculumController::updateLesson/$1', ['as' => 'dashboard.learning.curriculum.lesson.update']);
        $routes->post('kurikulum/lesson/(:segment)/hapus', 'CurriculumController::deleteLesson/$1', ['as' => 'dashboard.learning.curriculum.lesson.delete']);

        // Quiz (Pre-Test, Post-Test, Module Quiz)
        $routes->post('kurikulum/quiz', 'CurriculumController::storeQuiz', ['as' => 'dashboard.learning.curriculum.quiz.store']);
        $routes->post('kurikulum/quiz/(:segment)/ubah', 'CurriculumController::updateQuiz/$1', ['as' => 'dashboard.learning.curriculum.quiz.update']);
        $routes->post('kurikulum/quiz/(:segment)/toggle', 'CurriculumController::toggleQuizStatus/$1', ['as' => 'dashboard.learning.curriculum.quiz.toggle']);
        $routes->post('kurikulum/quiz/(:segment)/hapus', 'CurriculumController::deleteQuiz/$1', ['as' => 'dashboard.learning.curriculum.quiz.delete']);

        // Soal & Pilihan (Question & Options)
        $routes->get('kurikulum/quiz/(:segment)/soal/template', 'CurriculumController::downloadQuestionTemplate/$1', ['as' => 'dashboard.learning.curriculum.question.template']);
        $routes->post('kurikulum/quiz/(:segment)/soal/import', 'CurriculumController::importQuestions/$1', ['as' => 'dashboard.learning.curriculum.question.import']);
        $routes->post('kurikulum/soal', 'CurriculumController::storeQuestion', ['as' => 'dashboard.learning.curriculum.question.store']);
        $routes->post('kurikulum/soal/(:segment)/ubah', 'CurriculumController::updateQuestion/$1', ['as' => 'dashboard.learning.curriculum.question.update']);
        $routes->post('kurikulum/soal/(:segment)/hapus', 'CurriculumController::deleteQuestion/$1', ['as' => 'dashboard.learning.curriculum.question.delete']);

        // Assignment / Tugas
        $routes->post('kurikulum/tugas', 'CurriculumController::storeAssignment', ['as' => 'dashboard.learning.curriculum.assignment.store']);
        $routes->post('kurikulum/tugas/(:segment)/ubah', 'CurriculumController::updateAssignment/$1', ['as' => 'dashboard.learning.curriculum.assignment.update']);
        $routes->post('kurikulum/tugas/(:segment)/hapus', 'CurriculumController::deleteAssignment/$1', ['as' => 'dashboard.learning.curriculum.assignment.delete']);

        // Legacy module and lesson routes
        $routes->get('materi-modul', 'ModuleController::index', ['as' => 'dashboard.learning.modules']);
        $routes->post('materi-modul', 'ModuleController::store', ['as' => 'dashboard.learning.modules.store']);
        $routes->get('materi-modul/tambah', 'ModuleController::create', ['as' => 'dashboard.learning.modules.create']);
        $routes->get('materi-modul/(:segment)/ubah', 'ModuleController::edit/$1', ['as' => 'dashboard.learning.modules.edit']);
        $routes->post('materi-modul/(:segment)/ubah', 'ModuleController::update/$1', ['as' => 'dashboard.learning.modules.update']);
        $routes->get('materi-modul/(:segment)', 'ModuleController::detail/$1', ['as' => 'dashboard.learning.modules.detail']);
        $routes->get('lesson', 'LessonController::index', ['as' => 'dashboard.learning.lessons']);
        $routes->post('lesson', 'LessonController::store', ['as' => 'dashboard.learning.lessons.store']);
        $routes->get('lesson/tambah', 'LessonController::create', ['as' => 'dashboard.learning.lessons.create']);
        $routes->get('lesson/(:segment)/ubah', 'LessonController::edit/$1', ['as' => 'dashboard.learning.lessons.edit']);
        $routes->post('lesson/(:segment)/ubah', 'LessonController::update/$1', ['as' => 'dashboard.learning.lessons.update']);
        $routes->get('lesson/(:segment)', 'LessonController::detail/$1', ['as' => 'dashboard.learning.lessons.detail']);

        // 8. Assessment
        $routes->get('assessment', 'AssessmentManagementController::index', ['as' => 'dashboard.learning.assessments']);
        $routes->get('assessment/quiz/(:segment)/soal/template', 'AssessmentManagementController::downloadQuestionTemplate/$1', ['as' => 'dashboard.learning.assessments.quiz.question.template']);
        $routes->post('assessment/quiz/(:segment)/soal/import', 'AssessmentManagementController::importQuestions/$1', ['as' => 'dashboard.learning.assessments.quiz.question.import']);
        $routes->post('assessment/quiz', 'AssessmentManagementController::storeQuiz', ['as' => 'dashboard.learning.assessments.quiz.store']);
        $routes->post('assessment/quiz/(:segment)/ubah', 'AssessmentManagementController::updateQuiz/$1', ['as' => 'dashboard.learning.assessments.quiz.update']);
        $routes->post('assessment/quiz/(:segment)/toggle', 'AssessmentManagementController::toggleQuizStatus/$1', ['as' => 'dashboard.learning.assessments.quiz.toggle']);
        $routes->post('assessment/quiz/(:segment)/hapus', 'AssessmentManagementController::deleteQuiz/$1', ['as' => 'dashboard.learning.assessments.quiz.delete']);
        $routes->post('assessment/assignment', 'AssessmentManagementController::storeAssignment', ['as' => 'dashboard.learning.assessments.assignment.store']);
        $routes->post('assessment/assignment/(:segment)/ubah', 'AssessmentManagementController::updateAssignment/$1', ['as' => 'dashboard.learning.assessments.assignment.update']);
        $routes->post('assessment/assignment/(:segment)/hapus', 'AssessmentManagementController::deleteAssignment/$1', ['as' => 'dashboard.learning.assessments.assignment.delete']);
        $routes->post('assessment/submission/(:segment)/nilai', 'AssessmentManagementController::gradeSubmission/$1', ['as' => 'dashboard.learning.assessments.submission.grade']);
        $routes->get('assessment/bank-soal', 'AssessmentManagementController::questionBank', ['as' => 'dashboard.learning.question-bank']);
        $routes->get('assessment/pre-test', 'PreTestController::index', ['as' => 'dashboard.learning.pre-tests']);
        $routes->get('assessment/quiz', 'QuizController::index', ['as' => 'dashboard.learning.quizzes']);
        $routes->get('assessment/post-test', 'PostTestController::index', ['as' => 'dashboard.learning.post-tests']);
        $routes->get('penilaian', 'GradingController::index', ['as' => 'dashboard.learning.gradings']);
        $routes->get('penilaian/(:segment)', 'GradingController::detail/$1', ['as' => 'dashboard.learning.gradings.detail']);
        $routes->post('penilaian/(:segment)/nilai', 'GradingController::grade/$1', ['as' => 'dashboard.learning.gradings.grade']);

        // 9. Learning Progress
        $routes->get('progres', 'ProgressMonitoringController::index', ['as' => 'dashboard.learning.progress']);
        $routes->get('progres/detail/(:segment)', 'ProgressMonitoringController::detail/$1', ['as' => 'dashboard.learning.progress.detail']);
        $routes->get('progres-kelulusan', 'ProgressMonitoringController::index', ['as' => 'dashboard.learning.progress-completion']);
        $routes->get('feedback-peserta', 'StudyController::feedback', ['as' => 'dashboard.learning.participant-feedback']);

        // 10. Certificate Eligibility
        $routes->get('kelayakan-sertifikat', 'CertificateEligibilityController::index', ['as' => 'dashboard.learning.certificate-eligibility']);
        $routes->post('kelayakan-sertifikat/generate/(:segment)', 'CertificateEligibilityController::generate/$1', ['as' => 'dashboard.learning.certificate-eligibility.generate']);
        $routes->post('kelayakan-sertifikat/batch-generate', 'CertificateEligibilityController::batchGenerate', ['as' => 'dashboard.learning.certificate-eligibility.batch-generate']);

        // 11. Reports
        $routes->get('laporan', 'LearningReportController::index', ['as' => 'dashboard.learning.reports']);
    });

    $routes->group('bunga-rampai', ['namespace' => 'App\Controllers\Knowledge'], static function ($routes) {
        $routes->addRedirect('carousel', 'dashboard/landing/sorotan-carousel');
        $routes->get('', 'KnowledgeOverviewController::index', ['as' => 'dashboard.knowledge.overview']);

        $routes->get('artikel', 'ArticleController::index', ['as' => 'dashboard.knowledge.articles']);
        $routes->get('artikel/tambah', 'ArticleController::create', ['as' => 'dashboard.knowledge.articles.create']);
        $routes->post('artikel/tambah', 'ArticleController::store');
        $routes->get('artikel/(:segment)/ubah', 'ArticleController::edit/$1', ['as' => 'dashboard.knowledge.articles.edit']);
        $routes->post('artikel/(:segment)/ubah', 'ArticleController::update/$1');
        $routes->get('artikel/(:segment)', 'ArticleController::detail/$1', ['as' => 'dashboard.knowledge.articles.detail']);
        $routes->post('artikel/(:segment)/hapus', 'ArticleController::delete/$1', ['as' => 'dashboard.knowledge.articles.delete']);

        $routes->get('faq', 'FaqController::index', ['as' => 'dashboard.knowledge.faqs']);
        $routes->get('faq/tambah', 'FaqController::create', ['as' => 'dashboard.knowledge.faqs.create']);
        $routes->post('faq/tambah', 'FaqController::store');
        $routes->get('faq/(:segment)/ubah', 'FaqController::edit/$1', ['as' => 'dashboard.knowledge.faqs.edit']);
        $routes->post('faq/(:segment)/ubah', 'FaqController::update/$1');
        $routes->get('faq/(:segment)', 'FaqController::detail/$1', ['as' => 'dashboard.knowledge.faqs.detail']);
        $routes->post('faq/(:segment)/hapus', 'FaqController::delete/$1', ['as' => 'dashboard.knowledge.faqs.delete']);

        $routes->get('studi-kasus', 'CaseStudyController::index', ['as' => 'dashboard.knowledge.case-studies']);
        $routes->get('studi-kasus/tambah', 'CaseStudyController::create', ['as' => 'dashboard.knowledge.case-studies.create']);
        $routes->post('studi-kasus/tambah', 'CaseStudyController::store');
        $routes->get('studi-kasus/(:segment)/ubah', 'CaseStudyController::edit/$1', ['as' => 'dashboard.knowledge.case-studies.edit']);
        $routes->post('studi-kasus/(:segment)/ubah', 'CaseStudyController::update/$1');
        $routes->get('studi-kasus/(:segment)', 'CaseStudyController::detail/$1', ['as' => 'dashboard.knowledge.case-studies.detail']);
        $routes->post('studi-kasus/(:segment)/hapus', 'CaseStudyController::delete/$1', ['as' => 'dashboard.knowledge.case-studies.delete']);

        $routes->get('template-dokumen', 'DocumentTemplateController::index', ['as' => 'dashboard.knowledge.document-templates']);
        $routes->get('template-dokumen/tambah', 'DocumentTemplateController::create', ['as' => 'dashboard.knowledge.document-templates.create']);
        $routes->post('template-dokumen/tambah', 'DocumentTemplateController::store');
        $routes->get('template-dokumen/(:segment)/ubah', 'DocumentTemplateController::edit/$1', ['as' => 'dashboard.knowledge.document-templates.edit']);
        $routes->post('template-dokumen/(:segment)/ubah', 'DocumentTemplateController::update/$1');
        $routes->get('template-dokumen/(:segment)', 'DocumentTemplateController::detail/$1', ['as' => 'dashboard.knowledge.document-templates.detail']);
        $routes->post('template-dokumen/(:segment)/hapus', 'DocumentTemplateController::delete/$1', ['as' => 'dashboard.knowledge.document-templates.delete']);

        $routes->get('media-galeri', 'KnowledgeMediaController::index', ['as' => 'dashboard.knowledge.media-gallery']);
        $routes->get('media', 'KnowledgeMediaController::infographics', ['as' => 'dashboard.knowledge.media']);
        $routes->get('video', 'KnowledgeMediaController::videos', ['as' => 'dashboard.knowledge.videos']);
        $routes->get('galeri', 'KnowledgeMediaController::gallery', ['as' => 'dashboard.knowledge.gallery']);
        $routes->get('media-galeri/tambah', 'KnowledgeMediaController::create', ['as' => 'dashboard.knowledge.media-gallery.create']);
        $routes->post('media-galeri/tambah', 'KnowledgeMediaController::store');
        $routes->get('media-galeri/(:segment)/ubah', 'KnowledgeMediaController::edit/$1', ['as' => 'dashboard.knowledge.media-gallery.edit']);
        $routes->post('media-galeri/(:segment)/ubah', 'KnowledgeMediaController::update/$1');
        $routes->get('media-galeri/(:segment)', 'KnowledgeMediaController::detail/$1', ['as' => 'dashboard.knowledge.media-gallery.detail']);
        $routes->post('media-galeri/(:segment)/hapus', 'KnowledgeMediaController::delete/$1', ['as' => 'dashboard.knowledge.media-gallery.delete']);

        $routes->get('item-media', 'KnowledgeMediaItemController::index', ['as' => 'dashboard.knowledge.media-items']);
        $routes->get('item-media/(:segment)', 'KnowledgeMediaItemController::detail/$1', ['as' => 'dashboard.knowledge.media-items.detail']);

        $routes->get('carousel-konten-unggulan', 'KnowledgeCarouselController::index', ['as' => 'dashboard.knowledge.carousel']);
        $routes->get('carousel-konten-unggulan/tambah', 'KnowledgeCarouselController::create', ['as' => 'dashboard.knowledge.carousel.create']);
        $routes->post('carousel-konten-unggulan/tambah', 'KnowledgeCarouselController::store');
        $routes->post('carousel-konten-unggulan/(:segment)/(:segment)/nonaktifkan', 'KnowledgeCarouselController::disable/$1/$2', ['as' => 'dashboard.knowledge.carousel.disable-item']);
        $routes->post('carousel-konten-unggulan/(:segment)/nonaktifkan', 'KnowledgeCarouselController::disable/$1', ['as' => 'dashboard.knowledge.carousel.disable']);

        $routes->get('kategori', 'CategoryController::index', ['as' => 'dashboard.knowledge.categories']);
        $routes->get('kategori/tambah', 'CategoryController::create', ['as' => 'dashboard.knowledge.categories.create']);
        $routes->post('kategori/tambah', 'CategoryController::store');
        $routes->get('kategori/(:segment)/ubah', 'CategoryController::edit/$1', ['as' => 'dashboard.knowledge.categories.edit']);
        $routes->post('kategori/(:segment)/ubah', 'CategoryController::update/$1');
        $routes->post('kategori/(:segment)/hapus', 'CategoryController::delete/$1', ['as' => 'dashboard.knowledge.categories.delete']);

        $routes->get('tag', 'TagController::index', ['as' => 'dashboard.knowledge.tags']);
        $routes->get('tag/tambah', 'TagController::create', ['as' => 'dashboard.knowledge.tags.create']);
        $routes->post('tag/tambah', 'TagController::store');
        $routes->get('tag/(:segment)/ubah', 'TagController::edit/$1', ['as' => 'dashboard.knowledge.tags.edit']);
        $routes->post('tag/(:segment)/ubah', 'TagController::update/$1');
        $routes->post('tag/(:segment)/hapus', 'TagController::delete/$1', ['as' => 'dashboard.knowledge.tags.delete']);

        $routes->get('bookmark', 'BookmarkController::index', ['as' => 'dashboard.knowledge.bookmarks']);
    });

    $routes->group('regulasi', ['namespace' => 'App\Controllers\Admin'], static function ($routes) {
        $routes->get('', 'RegulationController::index', ['as' => 'dashboard.regulations.root']);
        $routes->get('/', 'RegulationController::index');

        // CRUD Regulation
        $routes->get('dokumen', 'RegulationController::index', ['as' => 'dashboard.regulations.index']);
        $routes->get('dokumen/tambah', 'RegulationController::create', ['as' => 'dashboard.regulations.create']);
        $routes->post('dokumen', 'RegulationController::store', ['as' => 'dashboard.regulations.store']);
        $routes->get('dokumen/(:segment)/ubah', 'RegulationController::edit/$1', ['as' => 'dashboard.regulations.edit']);
        $routes->post('dokumen/(:segment)/ubah', 'RegulationController::update/$1', ['as' => 'dashboard.regulations.update']);
        $routes->get('dokumen/(:segment)', 'RegulationController::show/$1', ['as' => 'dashboard.regulations.detail']);
        $routes->post('dokumen/(:segment)/hapus', 'RegulationController::delete/$1', ['as' => 'dashboard.regulations.delete']);

        // Workflow actions
        $routes->post('dokumen/(:segment)/submit', 'RegulationController::submitReview/$1', ['as' => 'dashboard.regulations.submit']);
        $routes->post('dokumen/(:segment)/approve', 'RegulationController::approve/$1', ['as' => 'dashboard.regulations.approve']);
        $routes->post('dokumen/(:segment)/reject', 'RegulationController::reject/$1', ['as' => 'dashboard.regulations.reject']);
        $routes->post('dokumen/(:segment)/revision', 'RegulationController::requestRevision/$1', ['as' => 'dashboard.regulations.revision']);
        $routes->post('dokumen/(:segment)/publish', 'RegulationController::publish/$1', ['as' => 'dashboard.regulations.publish']);

        // Version upload + set-current
        $routes->post('dokumen/(:segment)/versi', 'RegulationController::addVersion/$1', ['as' => 'dashboard.regulations.version.add']);
        $routes->post('dokumen/(:segment)/versi/current', 'RegulationController::setCurrentVersion/$1', ['as' => 'dashboard.regulations.version.current']);

        // Competency attach
        $routes->post('dokumen/(:segment)/kompetensi', 'RegulationController::attachCompetency/$1', ['as' => 'dashboard.regulations.competency.attach']);

        // Categories
        $routes->get('kategori', 'RegulationController::categories', ['as' => 'dashboard.regulations.categories']);
        $routes->get('kategori/tambah', 'RegulationController::categoryCreate', ['as' => 'dashboard.regulations.categories.create']);
        $routes->post('kategori/tambah', 'RegulationController::categoryStore', ['as' => 'dashboard.regulations.categories.store']);
        $routes->get('kategori/(:segment)/ubah', 'RegulationController::categoryEdit/$1', ['as' => 'dashboard.regulations.categories.edit']);
        $routes->post('kategori/(:segment)/ubah', 'RegulationController::categoryUpdate/$1', ['as' => 'dashboard.regulations.categories.update']);
        $routes->post('kategori/(:segment)/hapus', 'RegulationController::categoryDelete/$1', ['as' => 'dashboard.regulations.categories.delete']);
        $routes->post('kategori/(:segment)/toggle', 'RegulationController::categoryToggle/$1', ['as' => 'dashboard.regulations.categories.toggle']);
        $routes->get('kategori/(:segment)', 'RegulationController::categoryShow/$1', ['as' => 'dashboard.regulations.categories.detail']);

        // Versions list/detail
        $routes->get('versi', 'RegulationController::versions', ['as' => 'dashboard.regulations.versions']);
        $routes->get('versi/(:segment)', 'RegulationController::versionShow/$1', ['as' => 'dashboard.regulations.versions.detail']);

        // Relations
        $routes->get('relasi', 'RegulationController::relations', ['as' => 'dashboard.regulations.relations']);
        $routes->get('relasi/tambah', 'RegulationController::relationCreate', ['as' => 'dashboard.regulations.relations.create']);
        $routes->post('relasi/tambah', 'RegulationController::relationStore', ['as' => 'dashboard.regulations.relations.store']);
        $routes->get('relasi/(:segment)', 'RegulationController::relationShow/$1', ['as' => 'dashboard.regulations.relations.detail']);
        $routes->post('relasi/(:segment)/hapus', 'RegulationController::relationDelete/$1', ['as' => 'dashboard.regulations.relations.delete']);

        // Procurement stages
        $routes->get('tahapan-pbj', 'RegulationController::procurementStages', ['as' => 'dashboard.regulations.procurement-stages']);
        $routes->get('tahapan-pbj/tambah', 'RegulationController::procurementStageCreate', ['as' => 'dashboard.regulations.procurement-stages.create']);
        $routes->post('tahapan-pbj/tambah', 'RegulationController::procurementStageStore', ['as' => 'dashboard.regulations.procurement-stages.store']);
        $routes->get('tahapan-pbj/(:segment)/ubah', 'RegulationController::procurementStageEdit/$1', ['as' => 'dashboard.regulations.procurement-stages.edit']);
        $routes->post('tahapan-pbj/(:segment)/ubah', 'RegulationController::procurementStageUpdate/$1', ['as' => 'dashboard.regulations.procurement-stages.update']);
        $routes->post('tahapan-pbj/(:segment)/hapus', 'RegulationController::procurementStageDelete/$1', ['as' => 'dashboard.regulations.procurement-stages.delete']);
        $routes->post('tahapan-pbj/(:segment)/toggle', 'RegulationController::procurementStageToggle/$1', ['as' => 'dashboard.regulations.procurement-stages.toggle']);

        // Competencies
        $routes->get('kompetensi-terkait', 'RegulationController::competencies', ['as' => 'dashboard.regulations.competencies']);
        $routes->get('kompetensi/tambah', 'RegulationController::competencyCreate', ['as' => 'dashboard.regulations.competencies.create']);
        $routes->post('kompetensi/tambah', 'RegulationController::competencyStore', ['as' => 'dashboard.regulations.competencies.store']);
        $routes->get('kompetensi/(:segment)/ubah', 'RegulationController::competencyEdit/$1', ['as' => 'dashboard.regulations.competencies.edit']);
        $routes->post('kompetensi/(:segment)/ubah', 'RegulationController::competencyUpdate/$1', ['as' => 'dashboard.regulations.competencies.update']);
        $routes->post('kompetensi/(:segment)/hapus', 'RegulationController::competencyDelete/$1', ['as' => 'dashboard.regulations.competencies.delete']);
        $routes->post('kompetensi/(:segment)/toggle', 'RegulationController::competencyToggle/$1', ['as' => 'dashboard.regulations.competencies.toggle']);
        $routes->post('kompetensi-terkait/(:segment)/hapus', 'RegulationController::competencyDelete/$1');
        $routes->post('kompetensi-terkait/(:segment)/toggle', 'RegulationController::competencyToggle/$1');

        // Download logs
        $routes->get('log-download', 'RegulationController::downloadLogs', ['as' => 'dashboard.regulations.download-logs']);
    });

    $routes->group('komunikasi', ['namespace' => 'App\Controllers\Communication'], static function ($routes) {
        $routes->get('berita', 'NewsController::index', ['as' => 'dashboard.communication.news']);
        $routes->get('berita/tambah', 'NewsController::create', ['as' => 'dashboard.communication.news.create']);
        $routes->post('berita/tambah', 'NewsController::store');
        $routes->get('berita/(:segment)/ubah', 'NewsController::edit/$1', ['as' => 'dashboard.communication.news.edit']);
        $routes->post('berita/(:segment)/ubah', 'NewsController::update/$1');
        $routes->get('berita/(:segment)', 'NewsController::detail/$1', ['as' => 'dashboard.communication.news.detail']);
        $routes->post('berita/(:segment)/hapus', 'NewsController::delete/$1', ['as' => 'dashboard.communication.news.delete']);

        $routes->get('kategori-berita', 'NewsController::categories', ['as' => 'dashboard.communication.news-categories']);
        $routes->get('kategori-berita/tambah', 'NewsController::categoryCreate', ['as' => 'dashboard.communication.news-categories.create']);
        $routes->post('kategori-berita/tambah', 'NewsController::categoryStore');
        $routes->get('kategori-berita/(:segment)/ubah', 'NewsController::categoryEdit/$1', ['as' => 'dashboard.communication.news-categories.edit']);
        $routes->post('kategori-berita/(:segment)/ubah', 'NewsController::categoryUpdate/$1');
        $routes->post('kategori-berita/(:segment)/hapus', 'NewsController::categoryDelete/$1');

        $routes->get('event-agenda', 'EventController::index', ['as' => 'dashboard.communication.events']);
        $routes->get('event-agenda/tambah', 'EventController::create', ['as' => 'dashboard.communication.events.create']);
        $routes->post('event-agenda/tambah', 'EventController::store');
        $routes->get('event-agenda/(:segment)/ubah', 'EventController::edit/$1', ['as' => 'dashboard.communication.events.edit']);
        $routes->post('event-agenda/(:segment)/ubah', 'EventController::update/$1');
        $routes->get('event-agenda/(:segment)', 'EventController::detail/$1', ['as' => 'dashboard.communication.events.detail']);
        $routes->post('event-agenda/(:segment)/generate-kode-presensi', 'EventController::generateAttendanceCode/$1', ['as' => 'dashboard.communication.events.generate-attendance-code']);
        $routes->post('event-agenda/(:segment)/buka-presensi', 'EventController::openAttendance/$1', ['as' => 'dashboard.communication.events.open-attendance']);
        $routes->post('event-agenda/(:segment)/tutup-presensi', 'EventController::closeAttendance/$1', ['as' => 'dashboard.communication.events.close-attendance']);
        $routes->post('event-agenda/(:segment)/batch-certificates', 'EventController::batchCertificates/$1', ['as' => 'dashboard.communication.events.batch-certificates']);
        $routes->post('event-agenda/(:segment)/materi/upload', 'EventController::uploadMaterial/$1', ['as' => 'dashboard.communication.events.upload-material']);
        $routes->post('event-agenda/(:segment)/materi/(:num)/hapus', 'EventController::deleteMaterial/$1/$2', ['as' => 'dashboard.communication.events.delete-material']);
        $routes->post('event-agenda/(:segment)/assessment', 'EventController::saveAssessment/$1', ['as' => 'dashboard.communication.events.save-assessment']);
        $routes->post('event-agenda/(:segment)/hapus', 'EventController::delete/$1', ['as' => 'dashboard.communication.events.delete']);

        $routes->get('registrasi-event', 'EventRegistrationController::index', ['as' => 'dashboard.communication.event-registrations']);
        $routes->get('registrasi-event/(:segment)', 'EventRegistrationController::detail/$1', ['as' => 'dashboard.communication.event-registrations.detail']);
        $routes->post('registrasi-event/(:segment)/status', 'EventRegistrationController::updateStatus/$1');

        $routes->get('kehadiran', 'AttendanceController::index', ['as' => 'dashboard.communication.attendance']);
        $routes->post('kehadiran/(:segment)/catatan', 'AttendanceController::record/$1');

        $routes->get('waitlist-pembatalan', 'EventRegistrationController::waitlistAndCancellation', ['as' => 'dashboard.communication.waitlist-cancellations']);
        // Pesan Masuk (Inbox)
        $routes->get('pesan-masuk', '\App\Controllers\Admin\Communication\ContactMessageController::index', ['as' => 'dashboard.communication.inbox']);
        $routes->get('pesan-masuk/detail/(:segment)', '\App\Controllers\Admin\Communication\ContactMessageController::detail/$1', ['as' => 'dashboard.communication.inbox.detail']);
        $routes->post('pesan-masuk/reply/(:segment)', '\App\Controllers\Admin\Communication\ContactMessageController::reply/$1', ['as' => 'dashboard.communication.inbox.reply']);
        $routes->post('pesan-masuk/update-status/(:segment)', '\App\Controllers\Admin\Communication\ContactMessageController::updateStatus/$1', ['as' => 'dashboard.communication.inbox.update-status']);
        $routes->match(['GET', 'POST'], 'pesan-masuk/hapus/(:segment)', '\App\Controllers\Admin\Communication\ContactMessageController::delete/$1', ['as' => 'dashboard.communication.inbox.delete']);

        // WhatsApp Helpdesk Widget
        $routes->addRedirect('helpdesk', 'dashboard/komunikasi/whatsapp-widget');
        $routes->get('whatsapp-widget', '\App\Controllers\Admin\Communication\HelpdeskWidgetController::index', ['as' => 'dashboard.communication.helpdesk']);
        $routes->post('whatsapp-widget/pengaturan', '\App\Controllers\Admin\Communication\HelpdeskWidgetController::saveSettings', ['as' => 'dashboard.communication.helpdesk.settings']);
        $routes->post('whatsapp-widget/simpan-topic', '\App\Controllers\Admin\Communication\HelpdeskWidgetController::storeTopic', ['as' => 'dashboard.communication.helpdesk.topic.store']);
        $routes->post('whatsapp-widget/ubah-topic/(:segment)', '\App\Controllers\Admin\Communication\HelpdeskWidgetController::updateTopic/$1', ['as' => 'dashboard.communication.helpdesk.topic.update']);
        $routes->match(['GET', 'POST'], 'whatsapp-widget/hapus-topic/(:segment)', '\App\Controllers\Admin\Communication\HelpdeskWidgetController::deleteTopic/$1', ['as' => 'dashboard.communication.helpdesk.topic.delete']);
        $routes->match(['GET', 'POST'], 'whatsapp-widget/toggle-topic/(:segment)', '\App\Controllers\Admin\Communication\HelpdeskWidgetController::toggleTopic/$1', ['as' => 'dashboard.communication.helpdesk.topic.toggle']);

        // Newsletter
        $routes->get('newsletter', '\App\Controllers\Admin\Communication\NewsletterController::index', ['as' => 'dashboard.communication.newsletter']);
        $routes->get('newsletter/export', '\App\Controllers\Admin\Communication\NewsletterController::exportCsv', ['as' => 'dashboard.communication.newsletter.export']);
        $routes->match(['GET', 'POST'], 'newsletter/hapus/(:segment)', '\App\Controllers\Admin\Communication\NewsletterController::delete/$1', ['as' => 'dashboard.communication.newsletter.delete']);

        // Pusat Siaran Email (Manual Admin Control)
        $routes->get('email', '\App\Controllers\Admin\Communication\EmailBroadcastController::index', ['as' => 'dashboard.communication.email']);
        $routes->post('email/broadcast', '\App\Controllers\Admin\Communication\EmailBroadcastController::sendBroadcast', ['as' => 'dashboard.communication.email.broadcast']);
        $routes->post('email/send-one', '\App\Controllers\Admin\Communication\EmailBroadcastController::sendOne', ['as' => 'dashboard.communication.email.send-one']);
        $routes->post('email/dispatch-item/(:num)', '\App\Controllers\Admin\Communication\EmailBroadcastController::dispatchItem/$1', ['as' => 'dashboard.communication.email.dispatch-item']);
        $routes->post('email/dispatch-ready', '\App\Controllers\Admin\Communication\EmailBroadcastController::dispatchReady', ['as' => 'dashboard.communication.email.dispatch-ready']);
        $routes->post('email/retry/(:num)', '\App\Controllers\Admin\Communication\EmailBroadcastController::retry/$1', ['as' => 'dashboard.communication.email.retry']);
        $routes->post('email/delete/(:num)', '\App\Controllers\Admin\Communication\EmailBroadcastController::delete/$1', ['as' => 'dashboard.communication.email.delete']);
        $routes->get('email/count-audience', '\App\Controllers\Admin\Communication\EmailBroadcastController::countAudience', ['as' => 'dashboard.communication.email.count-audience']);
        $routes->post('email/preview', '\App\Controllers\Admin\Communication\EmailBroadcastController::preview', ['as' => 'dashboard.communication.email.preview']);
    });


    $routes->group('sertifikat', ['namespace' => 'App\Controllers\Certificate'], static function ($routes) {
        // 1. Overview Sertifikat
        $routes->get('/', 'CertificateController::overview', ['as' => 'dashboard.certificates.overview']);
        $routes->get('overview', 'CertificateController::overview');

        // 2. Learning Certificate
        $routes->get('learning', 'CertificateLearningController::index', ['as' => 'dashboard.certificates.learning']);
        $routes->get('learning/kelas/(:segment)', 'CertificateLearningController::classDetail/$1', ['as' => 'dashboard.certificates.learning.class-detail']);
        $routes->post('learning/issue/(:segment)', 'CertificateLearningController::issueSingle/$1', ['as' => 'dashboard.certificates.learning.issue-single']);
        $routes->post('learning/kelas/(:segment)/batch', 'CertificateLearningController::issueClassBatch/$1', ['as' => 'dashboard.certificates.learning.issue-batch']);

        // 3. Event / Agenda Certificate
        $routes->get('event', 'CertificateEventController::index', ['as' => 'dashboard.certificates.events']);
        $routes->get('event/(:segment)', 'CertificateEventController::detail/$1', ['as' => 'dashboard.certificates.events.detail']);
        $routes->post('event/issue/(:segment)', 'CertificateEventController::issueSingle/$1', ['as' => 'dashboard.certificates.events.issue-single']);
        $routes->post('event/(:segment)/batch', 'CertificateEventController::issueBatch/$1', ['as' => 'dashboard.certificates.events.issue-batch']);
        // Event approval compatibility
        $routes->get('pengajuan-event', 'CertificateEventController::select', ['as' => 'dashboard.certificates.event-approval']);
        $routes->get('pengajuan-event/(:segment)/preview', 'CertificateEventController::preview/$1', ['as' => 'dashboard.certificates.event-approval.preview']);
        $routes->post('pengajuan-event/(:segment)/generate', 'CertificateEventController::generate/$1', ['as' => 'dashboard.certificates.event-approval.generate']);

        // 4. Batch Generation
        $routes->get('batch', 'CertificateBatchController::index', ['as' => 'dashboard.certificates.batch']);
        $routes->post('batch/learning', 'CertificateBatchController::processLearningBatch', ['as' => 'dashboard.certificates.batch.learning']);
        $routes->post('batch/event', 'CertificateBatchController::processEventBatch', ['as' => 'dashboard.certificates.batch.event']);

        // 5. Template Sertifikat
        $routes->get('template', 'CertificateTemplateController::index', ['as' => 'dashboard.certificates.templates']);
        $routes->get('template/tambah', 'CertificateTemplateController::create', ['as' => 'dashboard.certificates.templates.create']);
        $routes->post('template/simpan', 'CertificateTemplateController::store', ['as' => 'dashboard.certificates.templates.store']);
        $routes->post('template/inspect-pdf', 'CertificateTemplateController::inspectPdf', ['as' => 'dashboard.certificates.templates.inspect-pdf']);
        $routes->post('template/live-preview-pdf', 'CertificateTemplateController::livePreviewPdf', ['as' => 'dashboard.certificates.templates.live-preview-pdf']);
        $routes->get('template/(:segment)/background-file', 'CertificateTemplateController::serveBackgroundFile/$1', ['as' => 'dashboard.certificates.templates.background-file']);
        $routes->get('template/(:segment)/preview', 'CertificateTemplateController::preview/$1', ['as' => 'dashboard.certificates.templates.preview']);
        $routes->get('template/(:segment)/preview-pdf', 'CertificateTemplateController::previewPdf/$1', ['as' => 'dashboard.certificates.templates.preview-pdf']);
        $routes->get('template/(:segment)/ubah', 'CertificateTemplateController::edit/$1', ['as' => 'dashboard.certificates.templates.edit']);
        $routes->post('template/(:segment)/ubah', 'CertificateTemplateController::update/$1', ['as' => 'dashboard.certificates.templates.update']);
        $routes->post('template/(:segment)/aktifkan', 'CertificateTemplateController::activate/$1', ['as' => 'dashboard.certificates.templates.activate']);
        $routes->post('template/(:segment)/nonaktifkan', 'CertificateTemplateController::deactivate/$1', ['as' => 'dashboard.certificates.templates.deactivate']);
        $routes->get('template/(:segment)', 'CertificateTemplateController::detail/$1', ['as' => 'dashboard.certificates.templates.detail']);

        // 6. Verification (Internal Dashboard)
        $routes->get('verifikasi', 'CertificateController::verification', ['as' => 'dashboard.certificates.verification']);
        $routes->get('verification', 'CertificateController::verification');
        $routes->post('verifikasi/cari', 'CertificateController::checkVerification', ['as' => 'dashboard.certificates.verification.check']);

        // 7. Riwayat Sertifikat (Archive)
        $routes->get('riwayat', 'CertificateController::riwayat', ['as' => 'dashboard.certificates.riwayat']);
        $routes->get('index', 'CertificateController::riwayat', ['as' => 'dashboard.certificates.index']);

        // Legacy / Approval Queue compatibility
        $routes->get('approval', '\App\Controllers\Admin\ApprovalController::index', ['as' => 'dashboard.certificates.approvals']);
        $routes->get('approval/(:segment)', '\App\Controllers\Admin\ApprovalController::detail/$1', ['as' => 'dashboard.certificates.approvals.detail']);
        $routes->match(['GET', 'POST'], 'approval/(:segment)/terbitkan', '\App\Controllers\Admin\ApprovalController::approve/$1', ['as' => 'dashboard.certificates.approvals.issue']);
        $routes->match(['GET', 'POST'], 'approval/(:segment)/tolak', '\App\Controllers\Admin\ApprovalController::reject/$1', ['as' => 'dashboard.certificates.approvals.reject']);

        // Certificate Operations (detail, edit, revoke, download)
        $routes->get('(:segment)/ubah', 'CertificateController::edit/$1', ['as' => 'dashboard.certificates.edit']);
        $routes->post('(:segment)/ubah', 'CertificateController::update/$1');
        $routes->post('(:segment)/cabut', 'CertificateController::revoke/$1', ['as' => 'dashboard.certificates.revoke']);
        $routes->post('(:segment)/hapus-dan-requeue', 'CertificateController::deleteAndRequeue/$1', ['as' => 'dashboard.certificates.delete-requeue']);
        $routes->get('(:segment)/unduh', 'CertificateDownloadController::download/$1', ['as' => 'dashboard.certificates.download']);
        $routes->get('(:segment)/preview', 'CertificateController::preview/$1', ['as' => 'dashboard.certificates.preview']);
        $routes->get('(:segment)', 'CertificateController::detail/$1', ['as' => 'dashboard.certificates.detail']);
    });

    $routes->group('intelligence', ['namespace' => 'App\Controllers\Intelligence'], static function ($routes) {
        $routes->get('/', 'IntelligenceDashboardController::index', ['as' => 'dashboard.intelligence.home']);
        $routes->get('opd-unit', 'OpdController::index', ['as' => 'dashboard.intelligence.organization-units']);
        $routes->match(['GET', 'POST'], 'opd-unit/tambah', 'OpdController::create', ['as' => 'dashboard.intelligence.organization-units.create']);
        $routes->get('opd-unit/(:segment)', 'OpdController::detail/$1', ['as' => 'dashboard.intelligence.organization-units.detail']);
        $routes->get('sdm-jf-ppbj', 'JfPpbjController::index', ['as' => 'dashboard.intelligence.personnel']);
        $routes->match(['GET', 'POST'], 'sdm-jf-ppbj/tambah', 'JfPpbjController::create', ['as' => 'dashboard.intelligence.personnel.create']);
        $routes->get('sdm-jf-ppbj/(:segment)', 'JfPpbjController::detail/$1', ['as' => 'dashboard.intelligence.personnel.detail']);
        $routes->get('riwayat-jf-ppbj', 'JfPpbjController::histories', ['as' => 'dashboard.intelligence.personnel-histories']);
        $routes->get('jenjang-jf-ppbj', 'JfPpbjController::levels', ['as' => 'dashboard.intelligence.personnel-levels']);
        $routes->get('sertifikat-kompetensi', 'CompetencyCertificateController::index', ['as' => 'dashboard.intelligence.competency-certificates']);
        $routes->match(['GET', 'POST'], 'sertifikat-kompetensi/tambah', 'CompetencyCertificateController::create', ['as' => 'dashboard.intelligence.competency-certificates.create']);
        $routes->get('sertifikat-kompetensi/(:segment)', 'CompetencyCertificateController::detail/$1', ['as' => 'dashboard.intelligence.competency-certificates.detail']);
        $routes->get('jenis-sertifikat-kompetensi', 'CompetencyCertificateController::types', ['as' => 'dashboard.intelligence.competency-certificate-types']);
        $routes->get('gap-kompetensi', 'IntelligenceDashboardController::competencyGap', ['as' => 'dashboard.intelligence.competency-gap']);
        $routes->post('gap-kompetensi/snapshot', 'IntelligenceDashboardController::generateSnapshot', ['as' => 'dashboard.intelligence.competency-gap.snapshot']);
    });

    $routes->group('laporan', static function ($routes) {
        $routes->get('pembelajaran', 'DashboardController::learningReport', ['as' => 'dashboard.reports.learning']);
        $routes->get('event', 'DashboardController::eventReport', ['as' => 'dashboard.reports.events']);
        $routes->get('sertifikat', 'DashboardController::certificateReport', ['as' => 'dashboard.reports.certificates']);
        $routes->get('kompetensi', 'DashboardController::competencyReport', ['as' => 'dashboard.reports.competency']);
        $routes->get('pengguna', 'DashboardController::userReport', ['as' => 'dashboard.reports.users']);
        $routes->get('riwayat-export', 'DashboardController::exportHistory', ['as' => 'dashboard.reports.export-history']);
        $routes->get('export/(:segment)', 'DashboardController::exportReport/$1', ['as' => 'dashboard.reports.export.download']);
    });

    $routes->group('landing', ['namespace' => 'App\Controllers\Admin\Landing'], static function ($routes) {
        $routes->get('/', static fn() => redirect()->to(site_url('dashboard/landing/slider')), ['as' => 'dashboard.landing.index']);
        $routes->addRedirect('carousel', 'dashboard/landing/sorotan-carousel');
        // Pusat Manajemen Carousel & Sorotan Terpusat (Arena, Bunga Rampai, Regulasi, Berita, Event)
        $routes->get('sorotan-carousel', 'SpotlightHubController::index', ['as' => 'dashboard.landing.spotlight_hub']);
        $routes->post('sorotan-carousel/toggle', 'SpotlightHubController::toggle', ['as' => 'dashboard.landing.spotlight_hub.toggle']);
        $routes->post('sorotan-carousel/update-order', 'SpotlightHubController::updateOrder', ['as' => 'dashboard.landing.spotlight_hub.order']);
        $routes->post('sorotan-carousel/pengaturan', 'SpotlightHubController::saveSettings', ['as' => 'dashboard.landing.spotlight_hub.settings']);
        $routes->get('sorotan-carousel/search-available', 'SpotlightHubController::searchAvailable', ['as' => 'dashboard.landing.spotlight_hub.search']);
        $routes->post('sorotan-carousel/bulk-action', 'SpotlightHubController::bulkAction', ['as' => 'dashboard.landing.spotlight_hub.bulk']);

        // Slider & Hero
        $routes->get('slider', 'SliderController::index', ['as' => 'dashboard.landing.sliders']);
        $routes->get('slider/tambah', 'SliderController::create', ['as' => 'dashboard.landing.sliders.create']);
        $routes->post('slider/simpan', 'SliderController::store', ['as' => 'dashboard.landing.sliders.store']);
        $routes->get('slider/ubah/(:segment)', 'SliderController::edit/$1', ['as' => 'dashboard.landing.sliders.edit']);
        $routes->post('slider/ubah/(:segment)', 'SliderController::update/$1', ['as' => 'dashboard.landing.sliders.update']);
        $routes->get('slider/edit/(:segment)', 'SliderController::edit/$1', ['as' => 'dashboard.landing.sliders.edit_alias']);
        $routes->post('slider/edit/(:segment)', 'SliderController::update/$1', ['as' => 'dashboard.landing.sliders.update_alias']);
        $routes->match(['GET', 'POST'], 'slider/duplikat/(:segment)', 'SliderController::duplicate/$1', ['as' => 'dashboard.landing.sliders.duplicate']);
        $routes->post('slider/update-order', 'SliderController::updateOrder', ['as' => 'dashboard.landing.sliders.order']);
        $routes->match(['GET', 'POST'], 'slider/hapus/(:segment)', 'SliderController::delete/$1', ['as' => 'dashboard.landing.sliders.delete']);
        $routes->match(['GET', 'POST'], 'slider/toggle/(:segment)', 'SliderController::toggle/$1', ['as' => 'dashboard.landing.sliders.toggle']);

        // Popup Pengumuman & Promo
        $routes->get('pengumuman', 'AnnouncementController::index', ['as' => 'dashboard.landing.announcements']);
        $routes->post('pengumuman/pengaturan', 'AnnouncementController::saveSettings', ['as' => 'dashboard.landing.announcements.settings']);
        $routes->get('pengumuman/tambah', 'AnnouncementController::create', ['as' => 'dashboard.landing.announcements.create']);
        $routes->post('pengumuman/simpan', 'AnnouncementController::store', ['as' => 'dashboard.landing.announcements.store']);
        $routes->get('pengumuman/ubah/(:segment)', 'AnnouncementController::edit/$1', ['as' => 'dashboard.landing.announcements.edit']);
        $routes->post('pengumuman/ubah/(:segment)', 'AnnouncementController::update/$1', ['as' => 'dashboard.landing.announcements.update']);
        $routes->get('pengumuman/edit/(:segment)', 'AnnouncementController::edit/$1', ['as' => 'dashboard.landing.announcements.edit_alias']);
        $routes->post('pengumuman/edit/(:segment)', 'AnnouncementController::update/$1', ['as' => 'dashboard.landing.announcements.update_alias']);
        $routes->match(['GET', 'POST'], 'pengumuman/duplikat/(:segment)', 'AnnouncementController::duplicate/$1', ['as' => 'dashboard.landing.announcements.duplicate']);
        $routes->post('pengumuman/update-order', 'AnnouncementController::updateOrder', ['as' => 'dashboard.landing.announcements.order']);
        $routes->match(['GET', 'POST'], 'pengumuman/hapus/(:segment)', 'AnnouncementController::delete/$1', ['as' => 'dashboard.landing.announcements.delete']);
        $routes->match(['GET', 'POST'], 'pengumuman/toggle/(:segment)', 'AnnouncementController::toggle/$1', ['as' => 'dashboard.landing.announcements.toggle']);

        // Profil Lembaga, Visi Misi, Filosofi
        $routes->get('profil-lembaga', 'InstitutionProfileController::index', ['as' => 'dashboard.landing.profile']);
        $routes->post('profil-lembaga', 'InstitutionProfileController::save', ['as' => 'dashboard.landing.profile.save']);
        $routes->match(['GET', 'POST'], 'profil-lembaga/reset', 'InstitutionProfileController::resetDefault', ['as' => 'dashboard.landing.profile.reset']);

        // Pilar, Budaya, Hierarki, Roadmap
        $routes->get('pilar-hierarki', 'HighlightFeatureController::index', ['as' => 'dashboard.landing.highlights']);
        $routes->get('pilar-hierarki/tambah', 'HighlightFeatureController::create', ['as' => 'dashboard.landing.highlights.create']);
        $routes->post('pilar-hierarki/simpan', 'HighlightFeatureController::store', ['as' => 'dashboard.landing.highlights.store']);
        $routes->get('pilar-hierarki/ubah/(:segment)', 'HighlightFeatureController::edit/$1', ['as' => 'dashboard.landing.highlights.edit']);
        $routes->post('pilar-hierarki/ubah/(:segment)', 'HighlightFeatureController::update/$1', ['as' => 'dashboard.landing.highlights.update']);
        $routes->get('pilar-hierarki/edit/(:segment)', 'HighlightFeatureController::edit/$1', ['as' => 'dashboard.landing.highlights.edit_alias']);
        $routes->post('pilar-hierarki/edit/(:segment)', 'HighlightFeatureController::update/$1', ['as' => 'dashboard.landing.highlights.update_alias']);
        $routes->match(['GET', 'POST'], 'pilar-hierarki/duplikat/(:segment)', 'HighlightFeatureController::duplicate/$1', ['as' => 'dashboard.landing.highlights.duplicate']);
        $routes->post('pilar-hierarki/update-order', 'HighlightFeatureController::updateOrder', ['as' => 'dashboard.landing.highlights.order']);
        $routes->match(['GET', 'POST'], 'pilar-hierarki/muat-rekomendasi/(:segment)', 'HighlightFeatureController::seedRecommendations/$1', ['as' => 'dashboard.landing.highlights.recommendations']);
        $routes->match(['GET', 'POST'], 'pilar-hierarki/hapus/(:segment)', 'HighlightFeatureController::delete/$1', ['as' => 'dashboard.landing.highlights.delete']);
        $routes->match(['GET', 'POST'], 'pilar-hierarki/toggle/(:segment)', 'HighlightFeatureController::toggle/$1', ['as' => 'dashboard.landing.highlights.toggle']);

        // Portal Eksternal
        $routes->get('portal-eksternal', 'ExternalPortalController::index', ['as' => 'dashboard.landing.portals']);
        $routes->get('portal-eksternal/tambah', 'ExternalPortalController::create', ['as' => 'dashboard.landing.portals.create']);
        $routes->post('portal-eksternal/simpan', 'ExternalPortalController::store', ['as' => 'dashboard.landing.portals.store']);
        $routes->get('portal-eksternal/ubah/(:segment)', 'ExternalPortalController::edit/$1', ['as' => 'dashboard.landing.portals.edit']);
        $routes->post('portal-eksternal/ubah/(:segment)', 'ExternalPortalController::update/$1', ['as' => 'dashboard.landing.portals.update']);
        $routes->get('portal-eksternal/edit/(:segment)', 'ExternalPortalController::edit/$1', ['as' => 'dashboard.landing.portals.edit_alias']);
        $routes->post('portal-eksternal/edit/(:segment)', 'ExternalPortalController::update/$1', ['as' => 'dashboard.landing.portals.update_alias']);
        $routes->match(['GET', 'POST'], 'portal-eksternal/duplikat/(:segment)', 'ExternalPortalController::duplicate/$1', ['as' => 'dashboard.landing.portals.duplicate']);
        $routes->post('portal-eksternal/update-order', 'ExternalPortalController::updateOrder', ['as' => 'dashboard.landing.portals.order']);
        $routes->match(['GET', 'POST'], 'portal-eksternal/muat-rekomendasi', 'ExternalPortalController::seedRecommendations', ['as' => 'dashboard.landing.portals.recommendations']);
        $routes->match(['GET', 'POST'], 'portal-eksternal/hapus/(:segment)', 'ExternalPortalController::delete/$1', ['as' => 'dashboard.landing.portals.delete']);
        $routes->match(['GET', 'POST'], 'portal-eksternal/toggle/(:segment)', 'ExternalPortalController::toggle/$1', ['as' => 'dashboard.landing.portals.toggle']);

        // Testimoni Pengguna
        $routes->get('testimoni', 'TestimonialController::index', ['as' => 'dashboard.landing.testimonials']);
        $routes->get('testimoni/tambah', 'TestimonialController::create', ['as' => 'dashboard.landing.testimonials.create']);
        $routes->post('testimoni/simpan', 'TestimonialController::store', ['as' => 'dashboard.landing.testimonials.store']);
        $routes->get('testimoni/ubah/(:segment)', 'TestimonialController::edit/$1', ['as' => 'dashboard.landing.testimonials.edit']);
        $routes->get('testimoni/edit/(:segment)', 'TestimonialController::edit/$1');
        $routes->post('testimoni/ubah/(:segment)', 'TestimonialController::update/$1', ['as' => 'dashboard.landing.testimonials.update']);
        $routes->post('testimoni/edit/(:segment)', 'TestimonialController::update/$1');
        $routes->match(['GET', 'POST'], 'testimoni/duplikat/(:segment)', 'TestimonialController::duplicate/$1', ['as' => 'dashboard.landing.testimonials.duplicate']);
        $routes->post('testimoni/update-order', 'TestimonialController::updateOrder', ['as' => 'dashboard.landing.testimonials.update-order']);
        $routes->match(['GET', 'POST'], 'testimoni/muat-rekomendasi', 'TestimonialController::seedRecommendations', ['as' => 'dashboard.landing.testimonials.recommendations']);
        $routes->match(['GET', 'POST'], 'testimoni/hapus/(:segment)', 'TestimonialController::delete/$1', ['as' => 'dashboard.landing.testimonials.delete']);
        $routes->match(['GET', 'POST'], 'testimoni/toggle/(:segment)', 'TestimonialController::toggle/$1', ['as' => 'dashboard.landing.testimonials.toggle']);

        // Tim Inovator
        $routes->get('tim', 'TeamMemberController::index', ['as' => 'dashboard.landing.team']);
        $routes->get('tim/tambah', 'TeamMemberController::create', ['as' => 'dashboard.landing.team.create']);
        $routes->post('tim/simpan', 'TeamMemberController::store', ['as' => 'dashboard.landing.team.store']);
        $routes->get('tim/ubah/(:segment)', 'TeamMemberController::edit/$1', ['as' => 'dashboard.landing.team.edit']);
        $routes->get('tim/edit/(:segment)', 'TeamMemberController::edit/$1');
        $routes->post('tim/ubah/(:segment)', 'TeamMemberController::update/$1', ['as' => 'dashboard.landing.team.update']);
        $routes->post('tim/edit/(:segment)', 'TeamMemberController::update/$1');
        $routes->match(['GET', 'POST'], 'tim/duplikat/(:segment)', 'TeamMemberController::duplicate/$1', ['as' => 'dashboard.landing.team.duplicate']);
        $routes->post('tim/update-order', 'TeamMemberController::updateOrder', ['as' => 'dashboard.landing.team.update-order']);
        $routes->match(['GET', 'POST'], 'tim/muat-rekomendasi', 'TeamMemberController::seedRecommendations', ['as' => 'dashboard.landing.team.recommendations']);
        $routes->match(['GET', 'POST'], 'tim/hapus/(:segment)', 'TeamMemberController::delete/$1', ['as' => 'dashboard.landing.team.delete']);
        $routes->match(['GET', 'POST'], 'tim/toggle/(:segment)', 'TeamMemberController::toggle/$1', ['as' => 'dashboard.landing.team.toggle']);

        // Banner Halaman dialihkan ke Sorotan & Carousel terpusat
        $routes->addRedirect('banner-halaman', 'dashboard/landing/sorotan-carousel');
        $routes->addRedirect('banner-halaman/(:any)', 'dashboard/landing/sorotan-carousel');

        // Kategori Layanan dialihkan ke beranda kelola landing page
        $routes->addRedirect('kategori-layanan', 'dashboard/landing');
        $routes->addRedirect('kategori-layanan/(:any)', 'dashboard/landing');
    });

    $routes->group('survei-kepuasan', ['namespace' => 'App\Controllers\Admin\Survey'], static function ($routes) {
        $routes->get('/', 'SatisfactionSurveyAdminController::index', ['as' => 'dashboard.survey.index']);
        $routes->get('hasil', 'SatisfactionSurveyAdminController::index');
        $routes->get('export', 'SatisfactionSurveyAdminController::exportCsv', ['as' => 'dashboard.survey.export']);
        $routes->post('update-aspect/(:num)', 'SatisfactionSurveyAdminController::updateAspect/$1', ['as' => 'dashboard.survey.aspect.update']);
        $routes->post('hapus/(:num)', 'SatisfactionSurveyAdminController::deleteResponse/$1', ['as' => 'dashboard.survey.response.delete']);
        $routes->post('hapus-massal', 'SatisfactionSurveyAdminController::bulkDelete', ['as' => 'dashboard.survey.response.bulk-delete']);
    });

    $routes->group('sistem', static function ($routes) {

        $routes->get('approval', 'ApprovalController::index', ['as' => 'dashboard.system.approvals']);
        $routes->get('approval/riwayat', 'ApprovalController::history', ['as' => 'dashboard.system.approvals.history']);
        $routes->post('approval/bulk', 'ApprovalController::bulk', ['as' => 'dashboard.system.approvals.bulk']);
        $routes->match(['GET', 'POST'], 'approval/(:segment)/setujui', 'ApprovalController::approve/$1', ['as' => 'dashboard.system.approvals.approve']);
        $routes->match(['GET', 'POST'], 'approval/(:segment)/tolak', 'ApprovalController::reject/$1', ['as' => 'dashboard.system.approvals.reject']);
        $routes->get('approval/(:segment)', 'ApprovalController::detail/$1', ['as' => 'dashboard.system.approvals.detail']);

        $routes->get('audit-trail', 'AuditController::index', ['as' => 'dashboard.system.audit-trail']);
        $routes->get('audit-trail/export', 'AuditController::exportCsv', ['as' => 'dashboard.system.audit-trail.export']);
        $routes->get('audit-trail/(:segment)', 'AuditController::detail/$1', ['as' => 'dashboard.system.audit-trail.detail']);
        $routes->get('notifikasi', 'NotificationController::index', ['as' => 'dashboard.system.notifications']);
        $routes->get('notifikasi/export', 'NotificationController::exportCsv', ['as' => 'dashboard.system.notifications.export']);
        $routes->get('notifikasi/(:segment)', 'NotificationController::detail/$1', ['as' => 'dashboard.system.notifications.detail']);
        $routes->post('notifikasi/kirim', 'NotificationController::sendBroadcast', ['as' => 'dashboard.system.notifications.send']);
        $routes->post('notifikasi/(:segment)/baca', 'NotificationController::markAsRead/$1', ['as' => 'dashboard.system.notifications.read']);
        $routes->post('notifikasi/baca-semua', 'NotificationController::markAllAsRead', ['as' => 'dashboard.system.notifications.read-all']);
        $routes->post('notifikasi/(:segment)/hapus', 'NotificationController::delete/$1', ['as' => 'dashboard.system.notifications.delete']);
        $routes->get('notifikasi-api/feed', 'NotificationController::feed', ['as' => 'dashboard.system.notifications.feed']);

        $routes->get('pengaturan', 'SettingController::index', ['as' => 'dashboard.system.settings']);
        $routes->get('pengaturan-umum', 'SettingController::general', ['as' => 'dashboard.system.settings.general']);
        $routes->get('pengaturan-organisasi', 'SettingController::organization', ['as' => 'dashboard.system.settings.organization']);
        $routes->get('pengaturan-pembelajaran', 'SettingController::learning', ['as' => 'dashboard.system.settings.learning']);
        $routes->get('pengaturan-bunga-rampai', 'SettingController::knowledge', ['as' => 'dashboard.system.settings.knowledge']);
        $routes->get('pengaturan-regulasi', 'SettingController::regulation', ['as' => 'dashboard.system.settings.regulation']);
        $routes->get('pengaturan-berita', 'SettingController::news', ['as' => 'dashboard.system.settings.news']);
        $routes->get('pengaturan-event', 'SettingController::event', ['as' => 'dashboard.system.settings.event']);
        $routes->get('pengaturan-sertifikat', 'SettingController::certificate', ['as' => 'dashboard.system.settings.certificate']);
        $routes->get('pengaturan-notifikasi', 'SettingController::notification', ['as' => 'dashboard.system.settings.notification']);
        $routes->post('pengaturan-notifikasi/test-email', 'SettingController::testEmail', ['as' => 'dashboard.system.settings.notification.test']);
        $routes->get('pengaturan-integrasi', 'SettingController::integration', ['as' => 'dashboard.system.settings.integration']);
        $routes->get('pengaturan-keamanan', 'SettingController::security', ['as' => 'dashboard.system.settings.security']);
        $routes->get('maintenance', 'SettingController::maintenance', ['as' => 'dashboard.system.maintenance']);
        $routes->get('statistik-kunjungan', 'VisitorStatisticAdminController::index', ['as' => 'dashboard.system.visitor_stats']);
        $routes->post('statistik-kunjungan', 'VisitorStatisticAdminController::update', ['as' => 'dashboard.system.visitor_stats.update']);
        $routes->post('statistik-kunjungan/reset', 'VisitorStatisticAdminController::resetData', ['as' => 'dashboard.system.visitor_stats.reset']);
        $routes->post('statistik-kunjungan/reset-today', 'VisitorStatisticAdminController::resetToday', ['as' => 'dashboard.system.visitor_stats.reset_today']);
        $routes->get('statistik-trafik', 'VisitorStatisticAdminController::index');
        $routes->get('visitor-stats', 'VisitorStatisticAdminController::index');
        $routes->get('pengaturan/(:segment)', 'SettingController::groupView/$1');
        $routes->post('pengaturan/(:segment)', 'SettingController::save/$1', ['as' => 'dashboard.system.settings.save']);
        $routes->get('settings', 'SettingController::index');
        $routes->get('settings/(:segment)', 'SettingController::groupView/$1');
        $routes->post('settings/(:segment)', 'SettingController::save/$1');
    });

    // Compatibility aliases for settings under dashboard/settings/* and dashboard/pengaturan/*
    $routes->get('pengaturan', 'SettingController::index');
    $routes->get('pengaturan/(:segment)', 'SettingController::groupView/$1');
    $routes->post('pengaturan/(:segment)', 'SettingController::save/$1');
    $routes->get('settings', 'SettingController::index');
    $routes->get('settings/general', 'SettingController::general');
    $routes->get('settings/organization', 'SettingController::organization');
    $routes->get('settings/learning', 'SettingController::learning');
    $routes->get('settings/knowledge', 'SettingController::knowledge');
    $routes->get('settings/regulation', 'SettingController::regulation');
    $routes->get('settings/news', 'SettingController::news');
    $routes->get('settings/event', 'SettingController::event');
    $routes->get('settings/certificate', 'SettingController::certificate');
    $routes->get('settings/notification', 'SettingController::notification');
    $routes->get('settings/integration', 'SettingController::integration');
    $routes->get('settings/security', 'SettingController::security');
    $routes->get('settings/maintenance', 'SettingController::maintenance');
    $routes->get('settings/(:segment)', 'SettingController::groupView/$1');
    $routes->post('settings/(:segment)', 'SettingController::save/$1');
});

$routes->get('pratinjau/403', 'Landing\HomeController::forbiddenPreview', ['as' => 'preview.403']);
$routes->get('pratinjau/404', 'Landing\HomeController::notFoundPreview', ['as' => 'preview.404']);
$routes->get('pratinjau/500', 'Landing\HomeController::serverErrorPreview', ['as' => 'preview.500']);
