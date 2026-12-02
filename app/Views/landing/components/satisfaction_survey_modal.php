<?php
$isUserLoggedIn  = session()->get('isLoggedIn') === true;
$loggedUserId    = (int) (session()->get('user_id') ?: 0);
$loggedUserName  = trim((string) (session()->get('name') ?: session()->get('username') ?: ''));
$loggedUserEmail = trim((string) (session()->get('email') ?: ''));
$loggedUserPhone = trim((string) (session()->get('phone') ?: ''));
$loggedUserAgency = '';
$loggedUserRoles = (array) session()->get('roles');

$defaultRoleVal = '';
if ($isUserLoggedIn && $loggedUserId > 0) {
    try {
        $dbModal = \Config\Database::connect();
        $uRow = $dbModal->table('users')
            ->select('profile_type')
            ->where('id', $loggedUserId)
            ->get()->getRowArray();
        $profileType = (string) ($uRow['profile_type'] ?? '');

        if ($profileType === 'provider') {
            $pRow = $dbModal->table('provider_profiles')->select('business_name')->where('user_id', $loggedUserId)->get()->getRowArray();
            $loggedUserAgency = trim((string) ($pRow['business_name'] ?? ''));
            $defaultRoleVal   = 'Penyedia Barang / Jasa (Vendor / Rekanan / UMKM)';
        } elseif ($profileType === 'academic') {
            $aRow = $dbModal->table('academic_profiles')->select('institution_name')->where('user_id', $loggedUserId)->get()->getRowArray();
            $loggedUserAgency = trim((string) ($aRow['institution_name'] ?? ''));
            $defaultRoleVal   = 'Akademisi / Mahasiswa / Peneliti';
        } elseif ($profileType === 'asn') {
            $asnRow = $dbModal->table('asn_profiles ap')
                ->select('ap.unit_name, ou.name AS org_name')
                ->join('organization_units ou', 'ou.id = ap.organization_unit_id', 'left')
                ->where('ap.user_id', $loggedUserId)
                ->get()->getRowArray();
            $loggedUserAgency = trim((string) (($asnRow['org_name'] ?? '') ?: ($asnRow['unit_name'] ?? '')));

            $procRoles = $dbModal->table('user_procurement_roles upr')
                ->select('pr.key')
                ->join('procurement_roles pr', 'pr.id = upr.procurement_role_id', 'left')
                ->where('upr.user_id', $loggedUserId)
                ->get()->getResultArray();
            $procKeys = array_map(static fn($r) => strtolower((string) ($r['key'] ?? '')), $procRoles);

            if (in_array('ppk', $procKeys, true) || in_array('pejabat_pengadaan', $procKeys, true)) {
                $defaultRoleVal = 'Pejabat Pembuat Komitmen (PPK) / Pejabat Pengadaan';
            } elseif (in_array('pokja', $procKeys, true) || in_array('pokja_pemilihan', $procKeys, true)) {
                $defaultRoleVal = 'Pokja Pemilihan / Biro Pengadaan UKPBJ';
            } elseif (in_array('apip', $procKeys, true) || in_array('auditor', $loggedUserRoles, true)) {
                $defaultRoleVal = 'Pengawas / APIP / Inspektorat / Auditor';
            } else {
                $defaultRoleVal = 'ASN OPD Perangkat Daerah Pemprov Lampung';
            }
        } elseif ($profileType === 'public') {
            $pubRow = $dbModal->table('public_profiles')->select('occupation')->where('user_id', $loggedUserId)->get()->getRowArray();
            $loggedUserAgency = trim((string) ($pubRow['occupation'] ?? ''));
            $defaultRoleVal   = 'Masyarakat Umum / Pengguna Lainnya';
        }

        if ($defaultRoleVal === '') {
            if (in_array('auditor', $loggedUserRoles, true) || in_array('apip', $loggedUserRoles, true)) {
                $defaultRoleVal = 'Pengawas / APIP / Inspektorat / Auditor';
            } elseif (in_array('super_administrator', $loggedUserRoles, true) || in_array('administrator', $loggedUserRoles, true) || in_array('operator', $loggedUserRoles, true)) {
                $defaultRoleVal = 'Pokja Pemilihan / Biro Pengadaan UKPBJ';
            }
        }
    } catch (\Throwable) {
        // Fallback aman di lingkungan tanpa DB aktif
    }
}

$surveyModelForModal = new \App\Models\SatisfactionSurveyModel();
$modalAspects = $surveyModelForModal->getSurveyAspects(true);
if (empty($modalAspects)) {
    // Jika seluruh aspek dinonaktifkan, gunakan daftar lengkap agar minimal struktur rating tetap valid
    $modalAspects = $surveyModelForModal->getSurveyAspects(false);
}

$roleOptions = \App\Models\SatisfactionSurveyModel::ROLE_OPTIONS;
$surveyCaptcha = \App\Controllers\Landing\HomeController::generateSurveyCaptchaChallenge();
$surveyCaptchaQuestion = $surveyCaptcha['question'];
$surveyCaptchaToken    = $surveyCaptcha['token'];
?>
<!-- Modal Survei Kepuasan Pengguna (IKM) -->
<div class="modal fade modal-survey-kepuasan" id="modalSurveyKepuasan" tabindex="-1" aria-labelledby="modalSurveyKepuasanLabel" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered modal-lg modal-dialog-scrollable">
        <div class="modal-content survey-modal-card">

            <!-- Modal Header -->
            <div class="survey-modal-header">
                <div class="survey-modal-header__badge">
                    <i class="fas fa-award me-1"></i> Indeks Kepuasan Masyarakat (IKM) &bull; PermenPAN-RB No. 14/2017
                </div>
                <div class="d-flex align-items-start justify-content-between">
                    <div>
                        <h4 class="survey-modal-title" id="modalSurveyKepuasanLabel">
                            <i class="fas fa-clipboard-check text-warning me-2"></i>Survei Kepuasan Layanan Pengguna
                        </h4>
                        <p class="survey-modal-subtitle mb-0">
                            Bantu Biro Pengadaan Barang dan Jasa Provinsi Lampung mewujudkan tata kelola PBJ yang transparan, akuntabel, dan prima.
                        </p>
                    </div>
                    <button type="button" class="btn-close btn-close-white survey-close-btn" data-bs-dismiss="modal" aria-label="Tutup"></button>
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
                    <form id="surveyKepuasanForm" action="<?= site_url('survei-kepuasan') ?>" method="post">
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
                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1">
                                    <i class="fas fa-check-circle me-1"></i> Penilaian Dipilih: <strong>5 - Sangat Puas</strong>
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
                                    <h5 class="survey-step-title">Profil & Kategori Responden</h5>
                                    <p class="survey-step-desc">Identitas dapat dirahasiakan (anonim) sesuai preferensi Anda.</p>
                                </div>
                            </div>

                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label survey-field-label">Kategori / Peran Pengguna <span class="text-danger">*</span></label>
                                    <select class="form-select survey-select ignore" name="respondent_role" id="surveyRespondentRole" required>
                                        <option value="" <?= empty($defaultRoleVal) ? 'selected' : '' ?> disabled>-- Pilih Kategori / Peran Anda --</option>
                                        <?php foreach ($roleOptions as $rOpt): ?>
                                            <option value="<?= esc($rOpt) ?>" <?= ($defaultRoleVal === $rOpt) ? 'selected' : '' ?>><?= esc($rOpt) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <div class="invalid-feedback">Silakan pilih kategori / peran Anda terlebih dahulu.</div>
                                </div>

                                <div class="col-12">
                                    <div class="survey-anonymous-toggle">
                                        <div class="form-check form-switch mb-0">
                                            <input type="hidden" name="is_anonymous" value="0">
                                            <input class="form-check-input" type="checkbox" id="surveyIsAnonymous" name="is_anonymous" value="1" <?= $isUserLoggedIn ? '' : 'checked' ?>>
                                            <label class="form-check-label fw-semibold" for="surveyIsAnonymous">
                                                <i class="fas fa-user-secret text-secondary me-1"></i> Kirim survei secara Anonim (Identitas dirahasiakan)
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                <!-- Field Identitas (Collapsible when not anonymous) -->
                                <div id="surveyIdentityFields" class="col-12 survey-identity-collapse <?= $isUserLoggedIn ? '' : 'd-none' ?>">
                                    <div class="row g-3 p-3 rounded-3 bg-light border border-dashed">
                                        <div class="col-md-6">
                                            <label class="form-label survey-field-label">Nama Lengkap</label>
                                            <input type="text" class="form-control" name="respondent_name" value="<?= esc($loggedUserName) ?>" maxlength="150" placeholder="Contoh: Budi Prasetyo, S.T.">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label survey-field-label">Instansi / Perusahaan</label>
                                            <input type="text" class="form-control" name="respondent_institution" value="<?= esc($loggedUserAgency) ?>" maxlength="150" placeholder="Contoh: PT Lampung Konstruksi Utama">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label survey-field-label">No. WhatsApp / Email (Opsional)</label>
                                            <input type="text" class="form-control" name="respondent_contact" value="<?= esc($loggedUserEmail ?: $loggedUserPhone) ?>" maxlength="100" placeholder="Untuk konfirmasi tindak lanjut konsultasi jika berkenan">
                                        </div>
                                    </div>
                                </div>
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
                            <div class="survey-captcha-box p-3 rounded-3 bg-light border border-primary-subtle mt-3">
                                <div class="row align-items-center g-2">
                                    <div class="col-md-7">
                                        <label class="form-label survey-field-label d-flex align-items-center gap-2 mb-1" for="surveyCaptchaAnswer">
                                            <i class="fas fa-shield-alt text-primary fs-5"></i>
                                            <span class="fw-bold text-dark">Verifikasi Keamanan (Captcha Matematika) <span class="text-danger">*</span></span>
                                        </label>
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <small class="text-muted">
                                                Berapa hasil penjumlahan:
                                                <strong class="badge bg-primary text-white font-monospace fs-6 px-2 py-1 ms-1" id="surveyCaptchaQuestion"><?= esc($surveyCaptchaQuestion) ?> = ?</strong>
                                            </small>
                                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="surveyRefreshCaptchaBtn" title="Ganti soal captcha baru" style="font-size: 11px;">
                                                <i class="fas fa-sync-alt"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="input-group">
                                            <span class="input-group-text bg-white text-primary border-end-0"><i class="fas fa-calculator"></i></span>
                                            <input type="number" class="form-control font-monospace border-start-0" name="captcha_answer" id="surveyCaptchaAnswer" placeholder="Ketik hasil angka..." required autocomplete="off">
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
                            <button type="submit" class="thm-btn survey-btn-submit" id="surveyBtnSubmit">
                                <span class="spinner-border spinner-border-sm me-2 d-none" role="status" aria-hidden="true" id="surveySubmitSpinner"></span>
                                <i class="fas fa-paper-plane me-2" id="surveySubmitIcon"></i>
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

                        <span class="survey-success-badge">
                            <i class="fas fa-shield-check me-1"></i> Survei Berhasil Dicatat
                        </span>

                        <h3 class="survey-success-title">Terima Kasih Atas Partisipasi Anda!</h3>
                        <p class="survey-success-subtitle">
                            Aspirasi dan penilaian Anda sangat berharga bagi peningkatan mutu pelayanan pengadaan barang dan jasa Pemerintah Provinsi Lampung.
                        </p>

                        <!-- Receipt Summary Card -->
                        <div class="survey-receipt-card">
                            <div class="survey-receipt-header">
                                <div class="d-flex align-items-center">
                                    <div class="survey-receipt-logo-wrap d-flex align-items-center justify-content-center bg-primary text-white rounded-3 me-2" style="width: 40px; height: 40px; min-width: 40px;">
                                        <i class="fas fa-award fs-5"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="fw-bold text-dark">Bukti Survei Kepuasan (IKM)</div>
                                        <small class="text-muted">Biro Pengadaan Barang & Jasa Provinsi Lampung</small>
                                    </div>
                                </div>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    Status: Terverifikasi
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
                            <button type="button" class="btn btn-outline-primary survey-btn-reset me-2" id="surveyBtnFillAgain">
                                <i class="fas fa-redo-alt me-1"></i> Isi Survei Baru
                            </button>
                            <a href="<?= site_url('statistik/survei-kepuasan') ?>" class="btn btn-outline-secondary me-2">
                                <i class="fas fa-chart-bar me-1"></i> Lihat Hasil IKM Publik
                            </a>
                            <button type="button" class="thm-btn" data-bs-dismiss="modal">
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
        1: { text: '1 - Sangat Buruk', stars: '★☆☆☆☆', badge: 'bg-danger-subtle text-danger border-danger-subtle' },
        2: { text: '2 - Kurang Baik', stars: '★★☆☆☆', badge: 'bg-warning-subtle text-warning border-warning-subtle' },
        3: { text: '3 - Cukup Baik', stars: '★★★☆☆', badge: 'bg-info-subtle text-info border-info-subtle' },
        4: { text: '4 - Baik / Puas', stars: '★★★★☆', badge: 'bg-primary-subtle text-primary border-primary-subtle' },
        5: { text: '5 - Sangat Puas', stars: '★★★★★', badge: 'bg-success-subtle text-success border-success-subtle' }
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
            ratingFeedback.innerHTML = `<span class="badge ${info.badge} border px-3 py-1"><i class="fas fa-check-circle me-1"></i> Penilaian Dipilih: <strong>${info.text}</strong></span>`;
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

    // 3. Anonymous Toggle
    function syncIdentityFieldsVisibility() {
        if (!isAnonymousCheck || !identityFields) return;
        if (isAnonymousCheck.checked) {
            identityFields.classList.add('d-none');
        } else {
            identityFields.classList.remove('d-none');
        }
    }
    if (isAnonymousCheck && identityFields) {
        isAnonymousCheck.addEventListener('change', syncIdentityFieldsVisibility);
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

    // 5.5 Role Select & Captcha Validation Helpers
    const roleSelect = surveyForm ? surveyForm.querySelector('[name="respondent_role"]') : null;
    if (roleSelect) {
        roleSelect.addEventListener('change', function () {
            if (this.value.trim()) this.classList.remove('is-invalid');
        });
    }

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

            if (roleSelect && !roleSelect.value.trim()) {
                roleSelect.classList.add('is-invalid');
                roleSelect.focus();
                roleSelect.reportValidity();
                return;
            }

            if (captchaInput && !captchaInput.value.trim()) {
                captchaInput.classList.add('is-invalid');
                captchaInput.focus();
                captchaInput.reportValidity();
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
        const alertBox = document.getElementById('surveyAlertError');
        const alertMsg = document.getElementById('surveyAlertErrorMessage');
        if (alertBox && alertMsg) {
            alertMsg.textContent = msg || 'Terjadi kesalahan pada formulir survei.';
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
                ratingFeedback.innerHTML = `<span class="badge ${info5.badge} border px-3 py-1"><i class="fas fa-check-circle me-1"></i> Penilaian Dipilih: <strong>${info5.text}</strong></span>`;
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
    if (surveyModal && (window.location.hash === '#survei' || window.location.hash === '#modalSurveyKepuasan' || window.location.hash === '#survei-kepuasan')) {
        const bootstrapModal = bootstrap.Modal.getOrCreateInstance(surveyModal);
        if (bootstrapModal) bootstrapModal.show();
    }
});
</script>
