<?php
use App\Services\Landing\LandingChromeService;
$chrome = LandingChromeService::resolveUserChrome();
$isUserLoggedIn   = $chrome['isLoggedIn'];
$loggedUserId     = $chrome['userId'];
$loggedUserName   = trim((string) (session()->get('name') ?: session()->get('username') ?: ''));
$loggedUserEmail  = trim((string) (session()->get('email') ?: ''));
$loggedUserPhone  = trim((string) (session()->get('phone') ?: ''));
$loggedUserRoles  = $chrome['roles'];
$surveyProfileCtx = LandingChromeService::getSurveyProfileContext($loggedUserId, $loggedUserRoles);
$loggedUserAgency = $surveyProfileCtx['agency'];
$defaultRoleVal   = $surveyProfileCtx['defaultRole'];

$surveyModelForModal = new \App\Models\SatisfactionSurveyModel();
$modalAspects = $surveyModelForModal->getSurveyAspects(true);
if (empty($modalAspects)) {
    // Jika seluruh aspek dinonaktifkan, gunakan daftar lengkap agar minimal struktur rating tetap valid
    $modalAspects = $surveyModelForModal->getSurveyAspects(false);
}

$roleOptions = \App\Models\SatisfactionSurveyModel::ROLE_OPTIONS;
$lockedRoleVal = $defaultRoleVal !== '' && in_array($defaultRoleVal, $roleOptions, true)
    ? $defaultRoleVal
    : ($roleOptions[count($roleOptions) - 1] ?? 'Masyarakat Umum / Pengguna Lainnya');
$lockedContactVal = $loggedUserEmail ?: $loggedUserPhone;
$surveyCaptcha = \App\Controllers\Landing\HomeController::generateSurveyCaptchaChallenge(false);
$surveyCaptchaQuestion = $surveyCaptcha['question'];
$surveyCaptchaToken    = $surveyCaptcha['token'];
?>
<!-- Modal Survei Kepuasan Pengguna (IKM) -->
<div class="modal fade modal-survey-kepuasan" id="modalSurveyKepuasan" tabindex="-1" aria-labelledby="modalSurveyKepuasanLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content survey-modal-card">

            <!-- Modal Header -->
            <div class="survey-modal-header">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div class="min-w-0">
                        <h4 class="survey-modal-title" id="modalSurveyKepuasanLabel">
                            <i class="fas fa-clipboard-check text-warning me-2"></i><span>Survei Kepuasan Layanan</span>
                        </h4>
                        <p class="survey-modal-subtitle mb-0">
                            Bantu Biro PBJ Provinsi Lampung mewujudkan tata kelola pengadaan yang transparan dan prima.
                        </p>
                    </div>
                    <button type="button" class="btn-close btn-close-white survey-close-btn flex-shrink-0" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
            </div>

            <!-- Modal Body -->
            <div class="modal-body survey-modal-body" id="surveyModalBodyScroll">

                <!-- Alert Feedback (Error / Validation) -->
                <div id="surveyAlertError" class="alert alert-danger d-none my-2 py-2 px-3 radius-8" role="alert">
                    <div class="d-flex align-items-center">
                        <i class="fas fa-exclamation-circle me-2 fs-5"></i>
                        <span id="surveyAlertErrorMessage" class="small">Terjadi kesalahan. Silakan periksa kembali formulir Anda.</span>
                    </div>
                </div>

                <!-- STATE 1: BEFORE SUBMIT (FORM STATE) -->
                <div id="surveyFormBeforeSubmit" class="survey-state survey-state--active">
                    <form id="surveyKepuasanForm" action="<?= site_url('survei-kepuasan') ?>" method="post" novalidate>
                        <?= csrf_field() ?>
                        <input type="hidden" name="captcha_token" id="surveyCaptchaToken" value="<?= esc($surveyCaptchaToken) ?>">

                        <!-- Anti-Spam Honeypot Field (Invisible to real users) -->
                        <div style="position: absolute; left: -9999px; opacity: 0; pointer-events: none;" aria-hidden="true">
                            <input type="text" name="website_url" tabindex="-1" autocomplete="off" value="">
                        </div>

                        <!-- 1. Kepuasan Keseluruhan (Rating Cards) -->
                        <div class="survey-step-box">
                            <div class="survey-step-header">
                                <span class="survey-step-num">1</span>
                                <div>
                                    <h5 class="survey-step-title">Bagaimana Tingkat Kepuasan Anda Terhadap Layanan BegawiPengadaan?</h5>
                                    <p class="survey-step-desc">Pilih salah satu ikon yang paling menggambarkan pengalaman Anda.</p>
                                </div>
                            </div>

                            <input type="hidden" name="rating_overall" id="surveyRatingOverall" value="5">

                            <div class="survey-emojis-grid">
                                <button type="button" class="survey-emoji-card" data-rating="1">
                                    <span class="survey-emoji-icon">😡</span>
                                    <span class="survey-emoji-stars">★☆☆☆☆</span>
                                    <span class="survey-emoji-text">Sangat Buruk</span>
                                </button>
                                <button type="button" class="survey-emoji-card" data-rating="2">
                                    <span class="survey-emoji-icon">🙁</span>
                                    <span class="survey-emoji-stars">★★☆☆☆</span>
                                    <span class="survey-emoji-text">Kurang Baik</span>
                                </button>
                                <button type="button" class="survey-emoji-card" data-rating="3">
                                    <span class="survey-emoji-icon">😐</span>
                                    <span class="survey-emoji-stars">★★★☆☆</span>
                                    <span class="survey-emoji-text">Cukup Baik</span>
                                </button>
                                <button type="button" class="survey-emoji-card" data-rating="4">
                                    <span class="survey-emoji-icon">😊</span>
                                    <span class="survey-emoji-stars">★★★★☆</span>
                                    <span class="survey-emoji-text">Baik / Puas</span>
                                </button>
                                <button type="button" class="survey-emoji-card active" data-rating="5">
                                    <span class="survey-emoji-icon">🤩</span>
                                    <span class="survey-emoji-stars">★★★★★</span>
                                    <span class="survey-emoji-text">Sangat Puas</span>
                                </button>
                            </div>
                            <div class="survey-rating-feedback text-center mt-2" id="surveyRatingFeedback">
                                <span class="survey-feedback-inline text-success">
                                    <i class="fas fa-check-circle me-1"></i> Dipilih: <strong>5 - Sangat Puas</strong>
                                </span>
                            </div>
                        </div>

                        <!-- 2. Aspek Penilaian Mutu (Dinamis dari tabel survey_aspects) -->
                        <div class="survey-step-box">
                            <div class="survey-step-header">
                                <span class="survey-step-num">2</span>
                                <div>
                                    <h5 class="survey-step-title">Penilaian Aspek Layanan Utama</h5>
                                    <p class="survey-step-desc">Berikan penilaian spesifik untuk masing-masing pilar layanan aktif.</p>
                                </div>
                            </div>

                            <div class="survey-aspects-list">
                                <?php foreach ($modalAspects as $asp): ?>
                                    <div class="survey-aspect-item">
                                        <div class="survey-aspect-info">
                                            <div class="survey-aspect-name">
                                                <i class="<?= esc($asp['fa_icon']) ?> me-2" style="color: <?= esc($asp['color']) ?>;"></i><?= esc($asp['title']) ?>
                                            </div>
                                            <div class="survey-aspect-hint"><?= esc($asp['description']) ?></div>
                                        </div>
                                        <div class="survey-aspect-stars" data-input="<?= esc($asp['input_name']) ?>">
                                            <input type="hidden" name="<?= esc($asp['input_name']) ?>" value="5">
                                            <?php for ($starVal = 1; $starVal <= 5; $starVal++): ?>
                                                <button type="button" class="aspect-star active" data-value="<?= $starVal ?>" title="<?= $starVal ?> Bintang"><i class="fas fa-star"></i></button>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- 3. Profil Responden -->
                        <div class="survey-step-box">
                            <div class="survey-step-header">
                                <span class="survey-step-num">3</span>
                                <div>
                                    <h5 class="survey-step-title">Profil &amp; Kategori Responden</h5>
                                    <p class="survey-step-desc">
                                        <?= $isUserLoggedIn
                                            ? 'Identitas akun Anda terkunci otomatis; Anda dapat memilih mengirim sebagai anonim.'
                                            : 'Pilih kategori pengguna atau aktifkan mode anonim sesuai preferensi Anda.' ?>
                                    </p>
                                </div>
                            </div>

                            <div class="row g-2">
                                <?php if ($isUserLoggedIn): ?>
                                    <!-- User Login: Semua detail pengguna terkunci (readonly summary + hidden values) -->
                                    <input type="hidden" name="respondent_role" id="surveyRespondentRole" value="<?= esc($lockedRoleVal) ?>">
                                    <input type="hidden" name="respondent_name" value="<?= esc($loggedUserName) ?>">
                                    <input type="hidden" name="respondent_institution" value="<?= esc($loggedUserAgency) ?>">
                                    <input type="hidden" name="respondent_contact" value="<?= esc($lockedContactVal) ?>">

                                    <div class="col-12">
                                        <div id="surveyLockedProfileBox" class="p-2 p-md-3 rounded-3 bg-light border">
                                            <div class="d-flex align-items-center justify-content-between gap-2 pb-2 mb-2 border-bottom">
                                                <span class="text-xs fw-bold text-dark">
                                                    <i class="fas fa-lock text-primary me-1"></i> Identitas Akun Terdaftar
                                                </span>
                                                <span id="surveyLockedModeNote" class="text-2xs fw-semibold text-primary">Tampil sesuai akun</span>
                                            </div>
                                            <div class="row g-2 text-xs">
                                                <div class="col-12 col-sm-6">
                                                    <div class="text-muted">Nama Lengkap</div>
                                                    <div class="fw-bold text-dark text-truncate"><?= esc($loggedUserName ?: '-') ?></div>
                                                </div>
                                                <div class="col-12 col-sm-6">
                                                    <div class="text-muted">Kategori / Peran</div>
                                                    <div class="fw-bold text-dark text-truncate"><?= esc($lockedRoleVal) ?></div>
                                                </div>
                                                <div class="col-12 col-sm-6">
                                                    <div class="text-muted">Instansi / Perusahaan</div>
                                                    <div class="fw-semibold text-dark text-truncate"><?= esc($loggedUserAgency ?: '-') ?></div>
                                                </div>
                                                <div class="col-12 col-sm-6">
                                                    <div class="text-muted">Email / Kontak</div>
                                                    <div class="fw-semibold text-dark text-truncate"><?= esc($lockedContactVal ?: '-') ?></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="col-12">
                                        <div class="survey-anonymous-toggle">
                                            <div class="form-check form-switch mb-0">
                                                <input type="hidden" name="is_anonymous" value="0">
                                                <input class="form-check-input" type="checkbox" id="surveyIsAnonymous" name="is_anonymous" value="1">
                                                <label class="form-check-label fw-semibold" for="surveyIsAnonymous">
                                                    <i class="fas fa-user-secret text-secondary me-1"></i> Kirim survei secara Anonim (Identitas dirahasiakan)
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <!-- Tamu (Tidak Login): Default tidak anonim, wajib isi detail kecuali saat memilih anonim -->
                                    <div class="col-12">
                                        <label class="form-label survey-field-label" for="surveyRespondentRole">Kategori / Peran Pengguna <span class="text-danger">*</span></label>
                                        <select class="form-select survey-select ignore" name="respondent_role" id="surveyRespondentRole" required>
                                            <option value="" selected disabled>-- Pilih Kategori / Peran Anda --</option>
                                            <?php foreach ($roleOptions as $rOpt): ?>
                                                <option value="<?= esc($rOpt) ?>"><?= esc($rOpt) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">Silakan pilih kategori / peran Anda terlebih dahulu.</div>
                                    </div>

                                    <div class="col-12">
                                        <div class="survey-anonymous-toggle">
                                            <div class="form-check form-switch mb-0">
                                                <input type="hidden" name="is_anonymous" value="0">
                                                <input class="form-check-input" type="checkbox" id="surveyIsAnonymous" name="is_anonymous" value="1">
                                                <label class="form-check-label fw-semibold" for="surveyIsAnonymous">
                                                    <i class="fas fa-user-secret text-secondary me-1"></i> Kirim survei secara Anonim (Identitas dirahasiakan)
                                                </label>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Field Identitas (Wajib saat tidak login & tidak memilih anonim) -->
                                    <div id="surveyIdentityFields" class="col-12 survey-identity-collapse">
                                        <div class="row g-2 p-2 rounded-3 bg-light border mx-0">
                                            <div class="col-md-6">
                                                <label class="form-label survey-field-label" for="surveyRespondentName">Nama Lengkap <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control survey-guest-detail" id="surveyRespondentName" name="respondent_name" value="" maxlength="150" placeholder="Contoh: Budi Prasetyo, S.T." required>
                                                <div class="invalid-feedback">Silakan isi nama lengkap Anda.</div>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="form-label survey-field-label" for="surveyRespondentInstitution">Instansi / Perusahaan <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control survey-guest-detail" id="surveyRespondentInstitution" name="respondent_institution" value="" maxlength="150" placeholder="Contoh: PT Lampung Konstruksi Utama" required>
                                                <div class="invalid-feedback">Silakan isi nama instansi / perusahaan Anda.</div>
                                            </div>
                                            <div class="col-12">
                                                <label class="form-label survey-field-label" for="surveyRespondentContact">No. WhatsApp / Email <span class="text-danger">*</span></label>
                                                <input type="text" class="form-control survey-guest-detail" id="surveyRespondentContact" name="respondent_contact" value="" maxlength="100" placeholder="Contoh: 0812xxxx atau email@instansi.go.id" required>
                                                <div class="invalid-feedback">Silakan isi No. WhatsApp atau email Anda.</div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- 4. Kritik, Saran & Rekomendasi -->
                        <div class="survey-step-box">
                            <div class="survey-step-header">
                                <span class="survey-step-num">4</span>
                                <div>
                                    <h5 class="survey-step-title">Kritik, Masukan & Rekomendasi</h5>
                                    <p class="survey-step-desc">Tuliskan masukan spesifik untuk peningkatan layanan atau klik label cepat.</p>
                                </div>
                            </div>

                            <!-- Quick Suggestion Tags -->
                            <div class="survey-quick-tags mb-3">
                                <span class="survey-quick-tags__title"><i class="fas fa-tags me-1"></i> Ide Cepat:</span>
                                <button type="button" class="btn-quick-tag" data-text="Materi di Arena Pembelajaran sangat aplikatif dan terstruktur, mohon perbanyak kelas teknis dan simulasi ujian sertifikasi PBJ."><i class="fas fa-graduation-cap me-1 text-primary"></i>+ Arena Pembelajaran</button>
                                <button type="button" class="btn-quick-tag" data-text="Koleksi artikel, studi kasus, dan template dokumen di Bunga Rampai sangat informatif untuk acuan kerja pengadaan."><i class="fas fa-book-open me-1 text-warning"></i>+ Bunga Rampai</button>
                                <button type="button" class="btn-quick-tag" data-text="Agenda pelatihan, webinar, dan bimtek di Event Agenda sangat bermanfaat, mohon kuota peserta dan frekuensi kegiatan diperbanyak."><i class="fas fa-calendar-alt me-1 text-success"></i>+ Event &amp; Agenda</button>
                                <button type="button" class="btn-quick-tag" data-text="Repositori Regulasi PBJ sangat lengkap dan terstruktur, pencarian dokumen hukum serta hierarki aturan mudah diakses."><i class="fas fa-gavel me-1 text-info"></i>+ Regulasi PBJ</button>
                            </div>

                            <div class="mb-3">
                                <label class="form-label survey-field-label">Saran Pengembangan Layanan</label>
                                <textarea class="form-control survey-textarea" name="feedback" id="surveyFeedback" rows="4" placeholder="Tuliskan saran, masukan, atau kendala yang Anda temui selama menggunakan ekosistem BegawiPengadaan..." maxlength="5000"><?= esc((string) old('feedback')) ?></textarea>
                                <div class="d-flex justify-content-between mt-1">
                                    <small class="text-muted"><i class="fas fa-shield-alt text-success me-1"></i> Masukan Anda langsung dievaluasi oleh Tim Penjamin Mutu UKPBJ.</small>
                                    <small class="text-muted"><span id="surveyCharCount"><?= mb_strlen((string) old('feedback'), 'UTF-8') ?></span>/5000</small>
                                </div>
                            </div>

                            <div class="mb-3">
                                <label class="form-label survey-field-label">Apakah Anda akan merekomendasikan BegawiPengadaan ke rekan kerja?</label>
                                <div class="survey-recommend-options">
                                    <label class="survey-radio-card">
                                        <input type="radio" name="recommendation" value="Pasti Merekomendasikan" checked>
                                        <span class="survey-radio-label"><i class="fas fa-thumbs-up text-success me-1"></i> Pasti Merekomendasikan</span>
                                    </label>
                                    <label class="survey-radio-card">
                                        <input type="radio" name="recommendation" value="Mungkin">
                                        <span class="survey-radio-label"><i class="fas fa-meh text-warning me-1"></i> Mungkin</span>
                                    </label>
                                    <label class="survey-radio-card">
                                        <input type="radio" name="recommendation" value="Belum Tentu">
                                        <span class="survey-radio-label"><i class="fas fa-question-circle text-secondary me-1"></i> Belum Tentu</span>
                                    </label>
                                </div>
                            </div>

                            <!-- Verifikasi Keamanan Anti-Spam (Simple Math Captcha) -->
                            <div class="survey-captcha-box p-2 p-md-3 rounded-3 bg-light border mt-2">
                                <div class="row align-items-center g-2">
                                    <div class="col-md-7">
                                        <label class="form-label survey-field-label d-flex align-items-center gap-2 mb-1" for="surveyCaptchaAnswer">
                                            <i class="fas fa-shield-alt text-primary"></i>
                                            <span class="fw-bold text-dark">Verifikasi Keamanan <span class="text-danger">*</span></span>
                                        </label>
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <small class="text-muted">
                                                Hitung:
                                                <strong class="survey-captcha-q font-monospace ms-1" id="surveyCaptchaQuestion"><?= esc($surveyCaptchaQuestion) ?> = ?</strong>
                                            </small>
                                            <button type="button" class="btn btn-xs btn-outline-secondary" id="surveyRefreshCaptchaBtn" title="Ganti soal captcha baru">
                                                <i class="fas fa-sync-alt"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="input-group">
                                            <span class="input-group-text bg-white text-primary border-end-0"><i class="fas fa-calculator"></i></span>
                                            <input type="number" class="form-control font-monospace border-start-0" name="captcha_answer" id="surveyCaptchaAnswer" placeholder="Hasil angka..." required autocomplete="off">
                                            <div class="invalid-feedback">Silakan isi jawaban captcha dengan benar.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Submit Footer Buttons -->
                        <div class="survey-modal-footer">
                            <button type="button" class="btn btn-outline-secondary survey-btn-cancel" data-bs-dismiss="modal">
                                Batal
                            </button>
                            <button type="submit" class="btn btn-primary survey-btn-submit" id="surveyBtnSubmit">
                                <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true" id="surveySubmitSpinner"></span>
                                <i class="fas fa-paper-plane" id="surveySubmitIcon"></i>
                                <span>Kirim Penilaian &amp; Survei</span>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- STATE 2: AFTER SUBMIT (SUCCESS RECEIPT STATE) -->
                <div id="surveySuccessAfterSubmit" class="survey-state survey-state--success d-none">
                    <div class="survey-success-container">

                        <!-- Celebration Animation / Icon -->
                        <div class="survey-success-icon-wrap">
                            <div class="survey-success-icon-ring"></div>
                            <div class="survey-success-icon">
                                <i class="fas fa-check"></i>
                            </div>
                        </div>

                        <h3 class="survey-success-title">Terima Kasih Atas Partisipasi Anda!</h3>
                        <p class="survey-success-subtitle">
                            Aspirasi dan penilaian Anda sangat berharga bagi peningkatan mutu pelayanan pengadaan barang dan jasa Pemerintah Provinsi Lampung.
                        </p>

                        <!-- Receipt Summary Card -->
                        <div class="survey-receipt-card">
                            <div class="survey-receipt-header">
                                <div class="d-flex align-items-center min-w-0">
                                    <div class="survey-receipt-logo-wrap d-flex align-items-center justify-content-center bg-primary text-white rounded-3 me-2 flex-shrink-0" style="width: 36px; height: 36px; min-width: 36px;">
                                        <i class="fas fa-award"></i>
                                    </div>
                                    <div class="text-start min-w-0">
                                        <div class="fw-bold text-dark text-sm">Bukti Survei Kepuasan (IKM)</div>
                                        <small class="text-muted d-block text-truncate">Biro Pengadaan Barang &amp; Jasa Provinsi Lampung</small>
                                    </div>
                                </div>
                                <span class="text-success fw-bold text-xs flex-shrink-0">
                                    <i class="fas fa-check-circle me-1"></i>Tercatat
                                </span>
                            </div>

                            <div class="survey-receipt-body">
                                <div class="row g-2">
                                    <div class="col-6 text-start">
                                        <span class="receipt-label">No. Registrasi Survei:</span>
                                        <div class="receipt-value text-primary fw-bold" id="receiptTicketNumber">IKM-2026-000000</div>
                                    </div>
                                    <div class="col-6 text-end">
                                        <span class="receipt-label">Waktu Pengisian:</span>
                                        <div class="receipt-value" id="receiptSubmittedAt"><?= date('d F Y, H:i') ?> WIB</div>
                                    </div>
                                    <div class="col-6 text-start mt-2">
                                        <span class="receipt-label">Tingkat Kepuasan:</span>
                                        <div class="receipt-value" id="receiptRatingScore">
                                            <span class="text-warning">★★★★★</span> (Sangat Puas)
                                        </div>
                                    </div>
                                    <div class="col-6 text-end mt-2">
                                        <span class="receipt-label">Kategori Pengguna:</span>
                                        <div class="receipt-value text-truncate" id="receiptRespondentRole">Penyedia Barang / Jasa</div>
                                    </div>
                                </div>
                            </div>

                            <div class="survey-receipt-footer">
                                <i class="fas fa-info-circle text-primary me-1"></i>
                                Data survei ini otomatis diintegrasikan dalam rekapitulasi capaian IKM publik triwulan berjalan.
                            </div>
                        </div>

                        <!-- Action Buttons After Submit -->
                        <div class="survey-success-actions">
                            <button type="button" class="btn btn-outline-primary survey-btn-reset" id="surveyBtnFillAgain">
                                <i class="fas fa-redo-alt"></i> Isi Survei Baru
                            </button>
                            <a href="<?= site_url('statistik/survei-kepuasan') ?>" class="btn btn-outline-secondary">
                                <i class="fas fa-chart-bar"></i> Lihat Hasil IKM
                            </a>
                            <button type="button" class="btn btn-primary" data-bs-dismiss="modal">
                                <span>Selesai &amp; Tutup</span>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Satisfaction Survey Controller -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const surveyModal      = document.getElementById('modalSurveyKepuasan');
    const modalBodyScroll  = document.getElementById('surveyModalBodyScroll');
    const surveyForm       = document.getElementById('surveyKepuasanForm');
    const formBefore       = document.getElementById('surveyFormBeforeSubmit');
    const successAfter     = document.getElementById('surveySuccessAfterSubmit');
    const ratingHidden     = document.getElementById('surveyRatingOverall');
    const ratingFeedback   = document.getElementById('surveyRatingFeedback');
    const emojiCards       = document.querySelectorAll('.survey-emoji-card');
    const isAnonymousCheck = document.getElementById('surveyIsAnonymous');
    const identityFields   = document.getElementById('surveyIdentityFields');
    const feedbackTextarea = document.getElementById('surveyFeedback');
    const charCounter      = document.getElementById('surveyCharCount');
    const quickTags        = document.querySelectorAll('.btn-quick-tag');
    const fillAgainBtn     = document.getElementById('surveyBtnFillAgain');
    const submitBtn        = document.getElementById('surveyBtnSubmit');
    const submitSpinner    = document.getElementById('surveySubmitSpinner');
    const submitIcon       = document.getElementById('surveySubmitIcon');
    const captchaTokenEl   = document.getElementById('surveyCaptchaToken');
    const captchaQuestEl   = document.getElementById('surveyCaptchaQuestion');
    const refreshCaptchaBtn= document.getElementById('surveyRefreshCaptchaBtn');

    let latestNextCaptcha = null;
    const captchaEndpoint = '<?= site_url('survei-kepuasan/captcha') ?>';

    const ratingLabels = {
        1: { text: '1 - Sangat Buruk', stars: '★☆☆☆☆', cls: 'text-danger' },
        2: { text: '2 - Kurang Baik', stars: '★★☆☆☆', cls: 'text-warning' },
        3: { text: '3 - Cukup Baik', stars: '★★★☆☆', cls: 'text-primary' },
        4: { text: '4 - Baik / Puas', stars: '★★★★☆', cls: 'text-primary' },
        5: { text: '5 - Sangat Puas', stars: '★★★★★', cls: 'text-success' }
    };

    function syncAllAspectStars(rating) {
        document.querySelectorAll('.survey-aspect-stars').forEach(group => {
            const hiddenInput = group.querySelector('input');
            if (hiddenInput) hiddenInput.value = rating;
            group.querySelectorAll('.aspect-star').forEach((s, idx) => {
                s.classList.toggle('active', idx < rating);
            });
        });
    }

    function applyCaptchaChallenge(ch) {
        if (!ch) return;
        if (captchaTokenEl && ch.token) captchaTokenEl.value = ch.token;
        if (captchaQuestEl && ch.question) captchaQuestEl.textContent = ch.question + ' = ?';
    }

    function fetchFreshCaptcha() {
        return fetch(captchaEndpoint, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(d => {
                if (d && d.success) {
                    applyCaptchaChallenge(d);
                }
            })
            .catch(() => {});
    }

    if (refreshCaptchaBtn) {
        refreshCaptchaBtn.addEventListener('click', function () {
            fetchFreshCaptcha();
        });
    }

    // 1. Emoji Selection Click Handling
    emojiCards.forEach(card => {
        card.addEventListener('click', function () {
            emojiCards.forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            const rating = parseInt(this.getAttribute('data-rating'), 10) || 5;
            ratingHidden.value = rating;
            syncAllAspectStars(rating);

            const info = ratingLabels[rating] || ratingLabels[5];
            ratingFeedback.innerHTML = `<span class="survey-feedback-inline ${info.cls}"><i class="fas fa-check-circle me-1"></i> Dipilih: <strong>${info.text}</strong></span>`;
        });
    });

    // 2. Aspect Stars Interactive Click Handling
    document.querySelectorAll('.survey-aspect-stars').forEach(group => {
        const hiddenInput = group.querySelector('input');
        const stars = group.querySelectorAll('.aspect-star');

        stars.forEach(star => {
            star.addEventListener('click', function () {
                const val = parseInt(this.getAttribute('data-value'), 10);
                if (hiddenInput) hiddenInput.value = val;
                stars.forEach((s, idx) => {
                    s.classList.toggle('active', idx < val);
                });
            });
        });
    });

    // 3. Anonymous Toggle (Guest hides fields & drops required; unchecked = required; Logged-in dims locked box)
    const lockedProfileBox = document.getElementById('surveyLockedProfileBox');
    const lockedModeNote = document.getElementById('surveyLockedModeNote');
    const guestDetailInputs = Array.from(document.querySelectorAll('#surveyIdentityFields .survey-guest-detail'));
    function syncIdentityFieldsVisibility() {
        if (!isAnonymousCheck) return;
        const isAnon = isAnonymousCheck.checked;
        if (identityFields) {
            identityFields.classList.toggle('d-none', isAnon);
            guestDetailInputs.forEach(inp => {
                if (isAnon) {
                    inp.removeAttribute('required');
                    inp.classList.remove('is-invalid');
                } else {
                    inp.setAttribute('required', 'required');
                }
            });
        }
        if (lockedProfileBox && lockedModeNote) {
            lockedProfileBox.classList.toggle('opacity-75', isAnon);
            lockedModeNote.textContent = isAnon ? 'Dikirim sebagai Anonim' : 'Tampil sesuai akun';
            lockedModeNote.classList.toggle('text-muted', isAnon);
            lockedModeNote.classList.toggle('text-primary', !isAnon);
        }
    }
    if (isAnonymousCheck) {
        isAnonymousCheck.addEventListener('change', syncIdentityFieldsVisibility);
        syncIdentityFieldsVisibility();
    }

    // 4. Quick Tags Appending
    quickTags.forEach(tag => {
        tag.addEventListener('click', function () {
            const addText = this.getAttribute('data-text');
            if (!addText || !feedbackTextarea) return;

            let current = feedbackTextarea.value.trim();
            if (current.length > 0) {
                if (!current.includes(addText)) {
                    feedbackTextarea.value = (current + ' ' + addText).slice(0, 5000);
                }
            } else {
                feedbackTextarea.value = addText.slice(0, 5000);
            }

            if (charCounter) {
                charCounter.textContent = feedbackTextarea.value.length;
            }
            feedbackTextarea.focus();
        });
    });

    // 5. Textarea Character Counter
    if (feedbackTextarea && charCounter) {
        feedbackTextarea.addEventListener('input', function () {
            charCounter.textContent = this.value.length;
        });
    }

    // 5.5 Role Select, Guest Detail Inputs & Captcha Validation Helpers
    const roleSelect = surveyForm ? surveyForm.querySelector('[name="respondent_role"]') : null;
    if (roleSelect) {
        roleSelect.addEventListener('change', function () {
            if (this.value.trim()) this.classList.remove('is-invalid');
        });
    }

    guestDetailInputs.forEach(inp => {
        inp.addEventListener('input', function () {
            if (this.value.trim()) this.classList.remove('is-invalid');
        });
    });

    const captchaInput = surveyForm ? surveyForm.querySelector('[name="captcha_answer"]') : null;
    if (captchaInput) {
        captchaInput.addEventListener('input', function () {
            if (this.value.trim()) this.classList.remove('is-invalid');
        });
    }

    // 6. Form Submission (AJAX with Safe Error Scroll & Captcha Auto-Refresh on 422)
    if (surveyForm) {
        surveyForm.addEventListener('submit', function (e) {
            e.preventDefault();

            let firstInvalid = null;

            if (roleSelect && !roleSelect.value.trim()) {
                roleSelect.classList.add('is-invalid');
                if (!firstInvalid) firstInvalid = roleSelect;
            }

            if (guestDetailInputs.length && (!isAnonymousCheck || !isAnonymousCheck.checked)) {
                guestDetailInputs.forEach(inp => {
                    if (!inp.value.trim()) {
                        inp.classList.add('is-invalid');
                        if (!firstInvalid) firstInvalid = inp;
                    }
                });
            }

            if (captchaInput && !captchaInput.value.trim()) {
                captchaInput.classList.add('is-invalid');
                if (!firstInvalid) firstInvalid = captchaInput;
            }

            if (firstInvalid) {
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus();
                if (typeof firstInvalid.reportValidity === 'function') firstInvalid.reportValidity();
                return;
            }

            if (submitBtn) submitBtn.disabled = true;
            if (submitSpinner) submitSpinner.classList.remove('d-none');
            if (submitIcon) submitIcon.classList.add('d-none');

            hideErrorAlert();

            const formData = new FormData(surveyForm);
            const actionUrl = surveyForm.getAttribute('action') || '<?= site_url('survei-kepuasan') ?>';

            fetch(actionUrl, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(async res => {
                let data = null;
                try {
                    data = await res.json();
                } catch (jsonErr) {
                    data = null;
                }

                if (!res.ok || !data || !data.success) {
                    const errorMsg = (data && data.message)
                        ? data.message
                        : ('Gagal mengirim survei (Kode: ' + res.status + '). Silakan muat ulang halaman atau coba kembali.');
                    showErrorAlert(errorMsg);
                    if (res.status === 422 && errorMsg.toLowerCase().includes('captcha')) {
                        fetchFreshCaptcha();
                        if (captchaInput) captchaInput.value = '';
                    }
                    return;
                }

                latestNextCaptcha = data.next_captcha || null;
                hideErrorAlert();
                showSuccessState(data);
            })
            .catch(() => {
                showErrorAlert('Gagal terhubung ke server. Pastikan koneksi internet Anda aktif lalu coba kirim kembali.');
            })
            .finally(() => {
                if (submitBtn) submitBtn.disabled = false;
                if (submitSpinner) submitSpinner.classList.add('d-none');
                if (submitIcon) submitIcon.classList.remove('d-none');
            });
        });
    }

    function showErrorAlert(msg) {
        const cleanMsg = msg || 'Terjadi kesalahan pada formulir survei.';
        if (typeof window.lpShowToast === 'function') {
            window.lpShowToast(cleanMsg, 'error');
        }
        const alertBox = document.getElementById('surveyAlertError');
        const alertMsg = document.getElementById('surveyAlertErrorMessage');
        if (alertBox && alertMsg) {
            alertMsg.textContent = cleanMsg;
            alertBox.classList.remove('d-none');
            if (modalBodyScroll) {
                modalBodyScroll.scrollTo({ top: 0, behavior: 'smooth' });
            } else {
                alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }
    }

    function hideErrorAlert() {
        const alertBox = document.getElementById('surveyAlertError');
        if (alertBox) alertBox.classList.add('d-none');
    }

    function showSuccessState(data) {
        if (!data || !data.success) return;

        const ticketEl = document.getElementById('receiptTicketNumber');
        const timeEl   = document.getElementById('receiptSubmittedAt');
        const ratingEl = document.getElementById('receiptRatingScore');
        const roleEl   = document.getElementById('receiptRespondentRole');

        if (ticketEl) ticketEl.textContent = data.ticket_number || '-';
        if (timeEl) timeEl.textContent = data.submitted_at || (new Date()).toLocaleString('id-ID');
        if (roleEl) roleEl.textContent = data.respondent_role || '-';

        if (ratingEl) {
            const r = parseInt(data.rating_overall, 10) || 5;
            const info = ratingLabels[r] || ratingLabels[5];
            ratingEl.innerHTML = `<span class="text-warning">${info.stars}</span> (${info.text})`;
        }

        if (formBefore) formBefore.classList.add('d-none');
        if (successAfter) {
            successAfter.classList.remove('d-none');
            if (modalBodyScroll) modalBodyScroll.scrollTo({ top: 0, behavior: 'smooth' });
        }
    }

    // 7. Fill Again / Reset Button (Reset bintang aspek, anonim state, & perbarui captcha)
    if (fillAgainBtn) {
        fillAgainBtn.addEventListener('click', function () {
            hideErrorAlert();
            if (surveyForm) surveyForm.reset();

            emojiCards.forEach(c => c.classList.remove('active'));
            const defaultCard = document.querySelector('.survey-emoji-card[data-rating="5"]');
            if (defaultCard) defaultCard.classList.add('active');
            if (ratingHidden) ratingHidden.value = '5';
            syncAllAspectStars(5);

            const info5 = ratingLabels[5];
            if (ratingFeedback) {
                ratingFeedback.innerHTML = `<span class="survey-feedback-inline ${info5.cls}"><i class="fas fa-check-circle me-1"></i> Dipilih: <strong>${info5.text}</strong></span>`;
            }

            syncIdentityFieldsVisibility();

            if (charCounter) charCounter.textContent = '0';
            if (captchaInput) {
                captchaInput.value = '';
                captchaInput.classList.remove('is-invalid');
            }

            if (latestNextCaptcha) {
                applyCaptchaChallenge(latestNextCaptcha);
                latestNextCaptcha = null;
            } else {
                fetchFreshCaptcha();
            }

            if (successAfter) successAfter.classList.add('d-none');
            if (formBefore) {
                formBefore.classList.remove('d-none');
                if (modalBodyScroll) modalBodyScroll.scrollTo({ top: 0, behavior: 'smooth' });
            }
        });
    }

    // 8. Auto-open modal if URL hash is #survei, #modalSurveyKepuasan, or #survei-kepuasan
    if (surveyModal && typeof bootstrap !== 'undefined' && bootstrap.Modal && (window.location.hash === '#survei' || window.location.hash === '#modalSurveyKepuasan' || window.location.hash === '#survei-kepuasan')) {
        const bootstrapModal = (typeof bootstrap.Modal.getInstance === 'function' ? bootstrap.Modal.getInstance(surveyModal) : null)
            || new bootstrap.Modal(surveyModal);
        if (bootstrapModal) bootstrapModal.show();
    }
});
</script>
