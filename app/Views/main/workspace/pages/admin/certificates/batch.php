<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?= view('main/workspace/pages/admin/certificates/_nav', ['activeCertTab' => 'batch']) ?>

<style>
#begawiBatchProgressModal .bg-primary-600 { background-color: #2563eb !important; color: #fff !important; }
#begawiBatchProgressModal .bg-success-600,
#begawiBatchProgressModal .btn-success-600 { background-color: #16a34a !important; color: #fff !important; border-color: #16a34a !important; }
#begawiBatchProgressModal .btn-primary-600 { background-color: #2563eb !important; color: #fff !important; border-color: #2563eb !important; }
#begawiBatchProgressModal .bg-danger-600 { background-color: #dc2626 !important; color: #fff !important; }
#begawiBatchProgressModal .bg-neutral-50 { background-color: #f8fafc !important; }
#begawiBatchProgressModal .bg-neutral-100 { background-color: #f1f5f9 !important; }
#begawiBatchProgressModal .bg-success-50 { background-color: #ecfdf5 !important; }
#begawiBatchProgressModal .bg-warning-50 { background-color: #fffbeb !important; }
#begawiBatchProgressModal .bg-danger-50 { background-color: #fef2f2 !important; }
#begawiBatchProgressModal .text-success-main, #begawiBatchProgressModal .text-success-600 { color: #16a34a !important; }
#begawiBatchProgressModal .text-warning-main, #begawiBatchProgressModal .text-warning-600 { color: #d97706 !important; }
#begawiBatchProgressModal .text-danger-main, #begawiBatchProgressModal .text-danger-600 { color: #dc2626 !important; }
#begawiBatchProgressModal .text-primary-light { color: #0f172a !important; }
#begawiBatchProgressModal .text-secondary-light { color: #64748b !important; }
#begawiBatchProgressModal .radius-8 { border-radius: 0.5rem !important; }
#begawiBatchProgressModal .radius-12 { border-radius: 0.85rem !important; }
#begawiBatchProgressModal .p-12 { padding: 0.75rem !important; }
#begawiBatchProgressModal .p-16 { padding: 1rem !important; }
#begawiBatchProgressModal .p-24 { padding: 1.5rem !important; }
#begawiBatchProgressModal .text-2xs { font-size: 0.68rem !important; }
</style>

<div class="wsh-panel p-3 mb-3">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
        <div>
            <h1 class="h5 fw-bold text-navy mb-0">Penerbitan Batch Sertifikat (Progress Bertahap)</h1>
            <p class="small text-muted mb-0">Terbitkan sertifikat per <strong>Kelas Pembelajaran</strong> atau <strong>Event PBJ</strong> secara bertahap (chunk `5` peserta/siklus) dengan progress bar live bebas timeout.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= route_to('workspace.admin.certificates.batch') . '?tab=learning' ?>"
               class="btn btn-sm rounded-3 <?= $activeTab === 'learning' ? 'btn-primary fw-semibold' : 'btn-light border' ?>">
                <i class="fas fa-graduation-cap me-1"></i>Batch Kelas Pembelajaran
            </a>
            <a href="<?= route_to('workspace.admin.certificates.batch') . '?tab=event' ?>"
               class="btn btn-sm rounded-3 <?= $activeTab === 'event' ? 'btn-primary fw-semibold' : 'btn-light border' ?>">
                <i class="fas fa-calendar-check me-1"></i>Batch Event PBJ
            </a>
        </div>
    </div>

    <?php if ($activeTab === 'learning'): ?>
        <form id="wsBatchLearningForm" class="row g-3 align-items-end">
            <?= csrf_field() ?>
            <div class="col-lg-5">
                <label class="form-label small fw-semibold">Pilih Kelas Pembelajaran <span class="text-danger">*</span></label>
                <select name="class_id" id="wsLearningClassSelect" class="form-select" required>
                    <option value="">-- Pilih Kelas Pembelajaran --</option>
                    <?php foreach ($learningClasses as $lc):
                        $el   = (int) ($lc['total_eligible'] ?? 0);
                        $cert = (int) ($lc['total_certified'] ?? 0);
                        $rev  = (int) ($lc['total_revoked'] ?? 0);
                        $pend = max(0, $el - $cert - $rev);
                    ?>
                        <option value="<?= (int) $lc['id'] ?>"
                                data-title="<?= esc($lc['class_name'], 'attr') ?>"
                                data-enrolled="<?= (int) ($lc['total_enrolled'] ?? 0) ?>"
                                data-eligible="<?= $el ?>"
                                data-certified="<?= $cert ?>"
                                data-revoked="<?= $rev ?>"
                                data-pending="<?= $pend ?>"
                                <?= (int) ($selectedClassId ?? 0) === (int) $lc['id'] ? 'selected' : '' ?>>
                            [<?= esc($lc['code']) ?>] <?= esc($lc['class_name']) ?> &mdash; Baru: <?= $pend ?><?= $rev > 0 ? ", Dicabut: {$rev}" : '' ?> (Terbit: <?= $cert ?>/<?= $el ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-4">
                <label class="form-label small fw-semibold">Template Sertifikat (Opsional / Otomatis Hierarki)</label>
                <select name="template_id" id="wsLearningTemplateSelect" class="form-select">
                    <option value="">Otomatis Sesuai Hierarki Program/Course/Kelas</option>
                    <?php foreach ($learningTemplates as $tpl): ?>
                        <option value="<?= (int) $tpl['id'] ?>"><?= esc($tpl['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3">
                <button type="submit" class="btn btn-primary rounded-3 w-100 fw-semibold">
                    <i class="fas fa-bolt me-1"></i>Mulai Proses Batch
                </button>
            </div>
            <div class="col-12 pt-1">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="wsLearningReissueRevoked" value="1">
                    <label class="form-check-label small text-muted" for="wsLearningReissueRevoked">
                        Terbitkan ulang peserta yang sertifikat sebelumnya berstatus <strong>Dicabut (<code>revoked</code>)</strong> (nomor, QR &amp; PDF baru; status <code>issued</code> tetap dilewati aman)
                    </label>
                </div>
            </div>
        </form>

        <div id="wsLearningPreviewStats" class="row g-2 mt-2 d-none">
            <div class="col-6 col-md-3"><div class="p-2.5 rounded-3 bg-light border text-center"><div class="small text-muted">Total Peserta</div><div class="h5 fw-bold text-navy mb-0" id="lpEnr">0</div></div></div>
            <div class="col-6 col-md-3"><div class="p-2.5 rounded-3 bg-info-subtle text-info text-center"><div class="small">Lulus / Eligible</div><div class="h5 fw-bold mb-0" id="lpElg">0</div></div></div>
            <div class="col-6 col-md-3"><div class="p-2.5 rounded-3 bg-success-subtle text-success text-center"><div class="small">Sudah Terbit</div><div class="h5 fw-bold mb-0" id="lpCer">0</div></div></div>
            <div class="col-6 col-md-3"><div class="p-2.5 rounded-3 bg-warning-subtle text-warning text-center"><div class="small">Siap Baru / <span class="text-danger">Dicabut: <span id="lpRev">0</span></span></div><div class="h5 fw-bold mb-0" id="lpPen">0</div></div></div>
        </div>

    <?php else: ?>
        <form id="wsBatchEventForm" class="row g-3 align-items-end">
            <?= csrf_field() ?>
            <div class="col-lg-5">
                <label class="form-label small fw-semibold">Pilih Event PBJ <span class="text-danger">*</span></label>
                <select name="event_id" id="wsEventSelect" class="form-select" required>
                    <option value="">-- Pilih Event PBJ --</option>
                    <?php foreach ($events as $ev):
                        $pr   = (int) ($ev['total_present'] ?? 0);
                        $cert = (int) ($ev['total_certified'] ?? 0);
                        $rev  = (int) ($ev['total_revoked'] ?? 0);
                        $pend = max(0, $pr - $cert - $rev);
                    ?>
                        <option value="<?= (int) $ev['id'] ?>"
                                data-title="<?= esc($ev['title'], 'attr') ?>"
                                data-registered="<?= (int) ($ev['total_registered'] ?? 0) ?>"
                                data-present="<?= $pr ?>"
                                data-certified="<?= $cert ?>"
                                data-revoked="<?= $rev ?>"
                                data-pending="<?= $pend ?>"
                                <?= (int) ($selectedEventId ?? 0) === (int) $ev['id'] ? 'selected' : '' ?>>
                            <?= esc($ev['title']) ?> &mdash; Baru: <?= $pend ?><?= $rev > 0 ? ", Dicabut: {$rev}" : '' ?> (Hadir: <?= $pr ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-4">
                <label class="form-label small fw-semibold">Template Sertifikat (Opsional / Otomatis 1:1 Event)</label>
                <select name="template_id" id="wsEventTemplateSelect" class="form-select">
                    <option value="">Otomatis Sesuai Pengikatan Event</option>
                    <?php foreach ($eventTemplates as $tpl): ?>
                        <option value="<?= (int) $tpl['id'] ?>"><?= esc($tpl['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-lg-3">
                <button type="submit" class="btn btn-primary rounded-3 w-100 fw-semibold">
                    <i class="fas fa-bolt me-1"></i>Mulai Proses Batch
                </button>
            </div>
            <div class="col-12 pt-1">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="wsEventReissueRevoked" value="1">
                    <label class="form-check-label small text-muted" for="wsEventReissueRevoked">
                        Terbitkan ulang peserta yang sertifikat sebelumnya berstatus <strong>Dicabut (<code>revoked</code>)</strong> (nomor, QR &amp; PDF baru; status <code>issued</code> tetap dilewati aman)
                    </label>
                </div>
            </div>
        </form>

        <div id="wsEventPreviewStats" class="row g-2 mt-2 d-none">
            <div class="col-6 col-md-3"><div class="p-2.5 rounded-3 bg-light border text-center"><div class="small text-muted">Total Terdaftar</div><div class="h5 fw-bold text-navy mb-0" id="epReg">0</div></div></div>
            <div class="col-6 col-md-3"><div class="p-2.5 rounded-3 bg-info-subtle text-info text-center"><div class="small">Tercatat Hadir</div><div class="h5 fw-bold mb-0" id="epPre">0</div></div></div>
            <div class="col-6 col-md-3"><div class="p-2.5 rounded-3 bg-success-subtle text-success text-center"><div class="small">Sudah Terbit</div><div class="h5 fw-bold mb-0" id="epCer">0</div></div></div>
            <div class="col-6 col-md-3"><div class="p-2.5 rounded-3 bg-warning-subtle text-warning text-center"><div class="small">Siap Baru / <span class="text-danger">Dicabut: <span id="epRev">0</span></span></div><div class="h5 fw-bold mb-0" id="epPen">0</div></div></div>
        </div>
    <?php endif; ?>
</div>

<!-- Daftar Antrean Cepat (Kelas / Event yang memiliki peserta siap terbit) -->
<div class="wsh-panel p-3">
    <h2 class="h6 fw-bold text-navy mb-3">
        <?= $activeTab === 'learning' ? 'Daftar Kelas Pembelajaran & Status Sertifikasi' : 'Daftar Event PBJ & Status Sertifikasi' ?>
    </h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th><?= $activeTab === 'learning' ? 'Kelas &amp; Course' : 'Judul Event PBJ' ?></th>
                    <th><?= $activeTab === 'learning' ? 'Peserta / Lulus' : 'Terdaftar / Hadir' ?></th>
                    <th>Sertifikat Terbit</th>
                    <th>Siap Terbit</th>
                    <th class="text-end" width="170">Aksi Cepat</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($activeTab === 'learning'): foreach ($learningClasses as $lc):
                    $el = (int) ($lc['total_eligible'] ?? 0);
                    $cr = (int) ($lc['total_certified'] ?? 0);
                    $rv = (int) ($lc['total_revoked'] ?? 0);
                    $pn = max(0, $el - $cr - $rv);
                ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-navy"><?= esc($lc['class_name']) ?></div>
                            <div class="small text-muted"><code><?= esc($lc['code']) ?></code> &middot; <?= esc($lc['course_title'] ?? '-') ?></div>
                        </td>
                        <td class="small">
                            <span class="badge bg-light text-dark border"><?= (int) ($lc['total_enrolled'] ?? 0) ?> peserta</span>
                            <span class="badge bg-info-subtle text-info"><?= $el ?> lulus</span>
                        </td>
                        <td>
                            <span class="badge bg-success-subtle text-success"><?= $cr ?> terbit</span>
                            <?php if ($rv > 0): ?><span class="badge bg-danger-subtle text-danger"><?= $rv ?> dicabut</span><?php endif; ?>
                        </td>
                        <td><span class="badge <?= $pn > 0 ? 'bg-warning-subtle text-warning fw-bold' : 'bg-secondary-subtle text-secondary' ?>"><?= $pn ?> siap</span></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm <?= ($pn > 0 || $rv > 0) ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-2"
                                    onclick="wsQuickRunLearningBatch(<?= (int) $lc['id'] ?>, '<?= esc($lc['class_name'], 'js') ?>')"
                                    <?= ($pn === 0 && $rv === 0) ? 'disabled' : '' ?>>
                                <i class="fas fa-bolt me-1"></i>Terbitkan (<?= $pn > 0 ? $pn : ($rv . ' ulang') ?>)
                            </button>
                        </td>
                    </tr>
                <?php endforeach; else: foreach ($events as $ev):
                    $pr = (int) ($ev['total_present'] ?? 0);
                    $cr = (int) ($ev['total_certified'] ?? 0);
                    $rv = (int) ($ev['total_revoked'] ?? 0);
                    $pn = max(0, $pr - $cr - $rv);
                ?>
                    <tr>
                        <td>
                            <div class="fw-bold text-navy"><?= esc($ev['title']) ?></div>
                            <div class="small text-muted"><?= ! empty($ev['start_at']) ? date('d M Y', strtotime((string) $ev['start_at'])) : '-' ?></div>
                        </td>
                        <td class="small">
                            <span class="badge bg-light text-dark border"><?= (int) ($ev['total_registered'] ?? 0) ?> daftar</span>
                            <span class="badge bg-info-subtle text-info"><?= $pr ?> hadir</span>
                        </td>
                        <td>
                            <span class="badge bg-success-subtle text-success"><?= $cr ?> terbit</span>
                            <?php if ($rv > 0): ?><span class="badge bg-danger-subtle text-danger"><?= $rv ?> dicabut</span><?php endif; ?>
                        </td>
                        <td><span class="badge <?= $pn > 0 ? 'bg-warning-subtle text-warning fw-bold' : 'bg-secondary-subtle text-secondary' ?>"><?= $pn ?> siap</span></td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm <?= ($pn > 0 || $rv > 0) ? 'btn-primary' : 'btn-outline-secondary' ?> rounded-2"
                                    onclick="wsQuickRunEventBatch(<?= (int) $ev['id'] ?>, '<?= esc($ev['title'], 'js') ?>')"
                                    <?= ($pn === 0 && $rv === 0) ? 'disabled' : '' ?>>
                                <i class="fas fa-bolt me-1"></i>Terbitkan (<?= $pn > 0 ? $pn : ($rv . ' ulang') ?>)
                            </button>
                        </td>
                    </tr>
                <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script src="<?= base_url('assets/main/js/begawi-batch-runner.js') ?>"></script>
<script>
(function () {
    var lSel = document.getElementById('wsLearningClassSelect');
    function syncLearningPreview() {
        var box = document.getElementById('wsLearningPreviewStats');
        if (!lSel || !box) return;
        var opt = lSel.options[lSel.selectedIndex];
        if (!lSel.value || !opt) { box.classList.add('d-none'); return; }
        document.getElementById('lpEnr').textContent = opt.dataset.enrolled || '0';
        document.getElementById('lpElg').textContent = opt.dataset.eligible || '0';
        document.getElementById('lpCer').textContent = opt.dataset.certified || '0';
        document.getElementById('lpPen').textContent = opt.dataset.pending || '0';
        var lpRev = document.getElementById('lpRev');
        if (lpRev) lpRev.textContent = opt.dataset.revoked || '0';
        box.classList.remove('d-none');
    }
    if (lSel) { lSel.addEventListener('change', syncLearningPreview); syncLearningPreview(); }

    var eSel = document.getElementById('wsEventSelect');
    function syncEventPreview() {
        var box = document.getElementById('wsEventPreviewStats');
        if (!eSel || !box) return;
        var opt = eSel.options[eSel.selectedIndex];
        if (!eSel.value || !opt) { box.classList.add('d-none'); return; }
        document.getElementById('epReg').textContent = opt.dataset.registered || '0';
        document.getElementById('epPre').textContent = opt.dataset.present || '0';
        document.getElementById('epCer').textContent = opt.dataset.certified || '0';
        document.getElementById('epPen').textContent = opt.dataset.pending || '0';
        var epRev = document.getElementById('epRev');
        if (epRev) epRev.textContent = opt.dataset.revoked || '0';
        box.classList.remove('d-none');
    }
    if (eSel) { eSel.addEventListener('change', syncEventPreview); syncEventPreview(); }

    function confirmThen(title, msg, fn) {
        if (window.BegawiModal && typeof window.BegawiModal.confirm === 'function') {
            window.BegawiModal.confirm({ type: 'info', title: title, message: msg, btnText: 'Ya, Mulai Batch' })
                .then(function (ok) { if (ok) fn(); });
        } else if (window.confirm(msg)) {
            fn();
        }
    }

    function launchLearningBatch(classId, className, templateId) {
        var reissue = document.getElementById('wsLearningReissueRevoked')?.checked ? '1' : '';
        confirmThen('Mulai Penerbitan Batch Kelas', 'Jalankan penerbitan sertifikat bertahap (progress) untuk kelas "' + className + '"?', function () {
            BegawiBatchRunner.start({
                title: 'Batch Sertifikat: ' + className,
                subtitle: 'Memproses peserta lulus per 5 item (stay-alive progress)...',
                prepareUrl: '<?= route_to('workspace.admin.certificates.batch.learning') ?>',
                prepareData: { class_id: classId, template_id: templateId || '', reissue_revoked: reissue },
                chunkUrl: '<?= route_to('workspace.admin.certificates.batch.learning') ?>',
                chunkDataBuilder: function (chunkIds) {
                    return { action: 'chunk', class_id: classId, template_id: templateId || '', reissue_revoked: reissue, chunk_ids: chunkIds };
                },
                chunkSize: 5,
                onComplete: function () { window.location.reload(); }
            });
        });
    }

    function launchEventBatch(eventId, eventTitle, templateId) {
        var reissue = document.getElementById('wsEventReissueRevoked')?.checked ? '1' : '';
        confirmThen('Mulai Penerbitan Batch Event', 'Jalankan penerbitan sertifikat bertahap (progress) untuk peserta hadir di "' + eventTitle + '"?', function () {
            BegawiBatchRunner.start({
                title: 'Batch Sertifikat: ' + eventTitle,
                subtitle: 'Memproses peserta hadir per 5 item (stay-alive progress)...',
                prepareUrl: '<?= route_to('workspace.admin.certificates.batch.event') ?>',
                prepareData: { event_id: eventId, template_id: templateId || '', reissue_revoked: reissue },
                chunkUrl: '<?= route_to('workspace.admin.certificates.batch.event') ?>',
                chunkDataBuilder: function (chunkIds) {
                    return { action: 'chunk', event_id: eventId, template_id: templateId || '', reissue_revoked: reissue, chunk_ids: chunkIds };
                },
                chunkSize: 5,
                onComplete: function () { window.location.reload(); }
            });
        });
    }

    document.getElementById('wsBatchLearningForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!lSel || !lSel.value) return;
        var title = lSel.options[lSel.selectedIndex]?.dataset.title || 'Kelas';
        var tplId = document.getElementById('wsLearningTemplateSelect')?.value || '';
        launchLearningBatch(lSel.value, title, tplId);
    });

    document.getElementById('wsBatchEventForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        if (!eSel || !eSel.value) return;
        var title = eSel.options[eSel.selectedIndex]?.dataset.title || 'Event';
        var tplId = document.getElementById('wsEventTemplateSelect')?.value || '';
        launchEventBatch(eSel.value, title, tplId);
    });

    window.wsQuickRunLearningBatch = function (id, title) {
        if (lSel) { lSel.value = String(id); syncLearningPreview(); }
        var tplId = document.getElementById('wsLearningTemplateSelect')?.value || '';
        launchLearningBatch(id, title, tplId);
    };
    window.wsQuickRunEventBatch = function (id, title) {
        if (eSel) { eSel.value = String(id); syncEventPreview(); }
        var tplId = document.getElementById('wsEventTemplateSelect')?.value || '';
        launchEventBatch(id, title, tplId);
    };
})();
</script>

<?= $this->endSection() ?>
