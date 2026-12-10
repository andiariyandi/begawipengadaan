<?= $this->extend('main/workspace/layouts/workspace') ?>
<?= $this->section('content') ?>

<?php
$rid           = (int) $item['id'];
$activeTab     = $activeTab ?? 'ringkasan';
$catCoverId    = (int) ($item['category_cover_file_id'] ?? 0);
$wf            = (string) ($item['workflow_status'] ?? 'draft');
$leg           = (string) ($item['legal_status'] ?? 'active');
$versions      = $item['versions'] ?? [];
$stages        = $item['stages'] ?? [];
$attachedComps = $attachedComps ?? [];
$availableComps= $availableComps ?? [];
$regRelations  = $regRelations ?? [];
$otherRegs     = $otherRegs ?? [];
$transitions   = $transitions ?? [];
$visLabelsMap  = [
    'public'     => 'Publik',
    'internal'   => 'Internal Workspace',
    'restricted' => 'Terbatas Admin',
];
$visBadgeNote  = $visLabelsMap[(string) ($item['visibility'] ?? 'public')] ?? 'Terbatas';
$curVerRow = null;
foreach ($versions as $verCand) {
    if (! empty($verCand['is_current'])) {
        $curVerRow = $verCand;
        break;
    }
}
if ($curVerRow === null && ! empty($versions)) {
    $curVerRow = $versions[0];
}
$mainFileIdAdm = ! empty($item['current_file_id']) ? (int) $item['current_file_id'] : (int) ($curVerRow['file_id'] ?? 0);
$mainPathAdm   = (string) ($curVerRow['file_path'] ?? ($curVerRow['path'] ?? ''));
$mainExtAdm    = strtolower((string) ($curVerRow['file_ext'] ?? ($curVerRow['extension'] ?? pathinfo($mainPathAdm, PATHINFO_EXTENSION))));
$mainMimeAdm   = strtolower((string) ($curVerRow['file_mime'] ?? ($curVerRow['mime_type'] ?? '')));
$hasMainPdfAdm = $mainFileIdAdm > 0 && ($mainExtAdm === 'pdf' || $mainMimeAdm === 'application/pdf');
$consExtAdm    = ! empty($consolidatedFile['extension']) ? strtolower((string) $consolidatedFile['extension']) : (! empty($consolidatedFile['path']) ? strtolower((string) pathinfo((string) $consolidatedFile['path'], PATHINFO_EXTENSION)) : '');
$consMimeAdm   = strtolower((string) ($consolidatedFile['mime_type'] ?? ''));
$hasConsPdfAdm = ! empty($consolidatedFile['id']) && ($consExtAdm === 'pdf' || $consMimeAdm === 'application/pdf');
?>

<?= view('main/workspace/pages/admin/regulations/_nav', ['activeRegTab' => 'detail', 'item' => $item]) ?>

<!-- Header Banner dengan Cover Kategori -->
<div class="wsh-panel overflow-hidden mb-3">
    <div class="row g-0 align-items-stretch">
        <div class="col-12 col-md-4 col-lg-3 bg-light border-bottom border-md-bottom-0 border-md-end">
            <div class="h-100 d-flex align-items-center justify-content-center" style="min-height: 150px; max-height: 220px;">
                <?php if ($catCoverId > 0): ?>
                    <img src="<?= site_url('file/' . $catCoverId) ?>" alt="Cover Kategori" class="w-100 h-100 object-fit-cover">
                <?php else: ?>
                    <div class="text-center text-muted p-3">
                        <iconify-icon icon="<?= esc($item['category_icon_class'] ?? 'solar:document-outline', 'attr') ?>" class="text-primary fs-1"></iconify-icon>
                        <div class="small fw-semibold mt-1"><?= esc($item['category_name'] ?? 'Regulasi') ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-12 col-md-8 col-lg-9 p-3 p-md-4 d-flex flex-column justify-content-between gap-2">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <?php if (! empty($item['document_code'])): ?>
                        <span class="badge bg-dark text-white"><?= esc($item['document_code']) ?></span>
                    <?php endif; ?>
                    <span class="badge bg-primary-subtle text-primary"><?= esc($item['category_name'] ?? 'Kategori') ?></span>
                    <span class="badge bg-success-subtle text-success"><?= esc($legalLabels[$leg] ?? $leg) ?></span>
                    <span class="badge bg-info-subtle text-info-emphasis"><?= esc($workflowLabels[$wf] ?? $wf) ?></span>
                    <?php
                    $verStatus = (string) ($item['verification_status'] ?? 'unverified');
                    $verBadge  = match ($verStatus) {
                        'verified'     => 'bg-success text-white',
                        'needs_review' => 'bg-warning text-dark',
                        'broken_link'  => 'bg-danger text-white',
                        default        => 'bg-secondary-subtle text-secondary',
                    };
                    ?>
                    <span id="wsDetailVerifBadge" class="badge <?= $verBadge ?>"><i class="fas fa-shield-alt me-1"></i><?= esc(($verifLabels ?? [])[$verStatus] ?? $verStatus) ?></span>
                    <span class="badge bg-light text-dark border"><i class="fas fa-lock-open me-1"></i><?= esc($visBadgeNote) ?></span>
                    <?php if (! empty($item['is_featured'])): ?>
                        <span class="badge bg-warning text-dark"><i class="fas fa-star me-1"></i>Unggulan #<?= (int) ($item['carousel_order'] ?? 1) ?></span>
                    <?php endif; ?>
                </div>
                <h1 class="h5 fw-bold text-navy mb-1"><?= esc($item['document_number']) ?> — <?= esc($item['title']) ?></h1>
                <div class="small text-muted">
                    <i class="fas fa-landmark me-1"></i><?= esc($item['issuer_name']) ?>
                    <?php if (! empty($item['owner_unit'])): ?> &middot; <?= esc(($ownerUnits ?? [])[$item['owner_unit']] ?? $item['owner_unit']) ?><?php endif; ?>
                    &middot; Tahun <?= (int) $item['document_year'] ?> &middot; <?= number_format((int) ($item['view_count'] ?? 0)) ?>x dilihat &middot; <?= number_format((int) ($totalDownloads ?? count($downloads))) ?> total unduhan
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pt-2 border-top ws-reg-mob-actions">
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= route_to('workspace.admin.regulations.edit', $rid) ?>" class="btn btn-sm btn-outline-warning rounded-3 fw-semibold">
                        <i class="fas fa-edit me-1"></i>Ubah Metadata
                    </a>
                    <a href="<?= route_to('workspace.admin.regulations.create') . '?copy_from=' . $rid ?>" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold">
                        <i class="fas fa-copy me-1"></i>Duplikat
                    </a>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsRegQuickModal">
                        <i class="fas fa-sliders-h me-1"></i>Status Cepat
                    </button>
                    <?php if (! empty($item['current_file_id'])): ?>
                        <a href="<?= site_url('file/' . (int) $item['current_file_id']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold">
                            <i class="fas fa-file-pdf me-1"></i>Buka Naskah v<?= (int) ($item['current_version_number'] ?? 1) ?>
                        </a>
                    <?php endif; ?>
                    <?php if ($wf === 'published' && ($item['visibility'] ?? '') === 'public'): ?>
                        <a href="<?= site_url('regulasi/' . $item['slug']) ?>" target="_blank" class="btn btn-sm btn-outline-success rounded-3 fw-semibold">
                            <i class="fas fa-external-link-alt me-1"></i>Portal Publik
                        </a>
                    <?php endif; ?>
                    <a href="<?= route_to('workspace.regulations.detail', $item['slug']) ?>" class="btn btn-sm btn-outline-dark rounded-3 fw-semibold">
                        <i class="fas fa-book-open me-1"></i>Portal Internal
                    </a>
                    <?php if ($hasMainPdfAdm || $hasConsPdfAdm): ?>
                        <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" style="background: linear-gradient(135deg, #082f5c 0%, #0c5aa6 100%); border-color: #082f5c;" onclick="openInteractiveRegReader()" title="Buka Mode Buku Interaktif &amp; atur panduan/Bab/Hyperlink resmi bawaan regulasi">
                            <i class="fas fa-book-reader text-warning me-1"></i>Mode Buku Interaktif (Panduan Resmi)
                        </button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm btn-outline-info rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsRegVerifyModal">
                        <i class="fas fa-shield-alt me-1"></i>Verifikasi Sumber
                    </button>
                    <?php if (! empty($item['official_source_url'])): ?>
                        <form id="wsCheckSourceLinkForm" action="<?= route_to('workspace.admin.regulations.check-link', $rid) ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" id="wsCheckSourceLinkBtn" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold">
                                <i class="fas fa-link me-1"></i>Cek Tautan Resmi
                            </button>
                        </form>
                    <?php endif; ?>
                </div>

                <!-- Workflow Action Buttons -->
                <div class="d-flex flex-wrap gap-1">
                    <?php if (in_array($wf, ['draft', 'revision_required'], true)): ?>
                        <form action="<?= route_to('workspace.admin.regulations.workflow', $rid) ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="submit">
                            <button type="submit" class="btn btn-sm btn-info text-white rounded-3 fw-semibold">
                                <i class="fas fa-paper-plane me-1"></i><?= $wf === 'revision_required' ? 'Submit Ulang' : 'Ajukan Review' ?>
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if (in_array($wf, ['submitted', 'in_review'], true)): ?>
                        <form action="<?= route_to('workspace.admin.regulations.workflow', $rid) ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="approve">
                            <button type="submit" class="btn btn-sm btn-primary rounded-3 fw-semibold">
                                <i class="fas fa-check me-1"></i>Setujui
                            </button>
                        </form>
                        <button type="button" class="btn btn-sm btn-warning text-dark rounded-3 fw-semibold" onclick="wsOpenRegNoteModal('revision', 'Minta Revisi Regulasi')">
                            <i class="fas fa-undo me-1"></i>Minta Revisi
                        </button>
                        <button type="button" class="btn btn-sm btn-danger rounded-3 fw-semibold" onclick="wsOpenRegNoteModal('reject', 'Tolak Regulasi')">
                            <i class="fas fa-times-circle me-1"></i>Tolak
                        </button>
                    <?php endif; ?>
                    <?php if ($wf === 'approved'): ?>
                        <form action="<?= route_to('workspace.admin.regulations.workflow', $rid) ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="publish">
                            <button type="submit" class="btn btn-sm btn-success rounded-3 fw-semibold">
                                <i class="fas fa-globe me-1"></i>Publikasikan
                            </button>
                        </form>
                    <?php endif; ?>
                    <?php if (in_array($wf, ['draft', 'submitted', 'revision_required', 'approved', 'published', 'rejected'], true)): ?>
                        <form action="<?= route_to('workspace.admin.regulations.workflow', $rid) ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="archive">
                            <button type="submit" class="btn btn-sm btn-outline-secondary rounded-3"
                                    data-confirm="Arsipkan regulasi ini dari tampilan aktif?" data-title="Arsipkan" data-type="warning" data-btn-text="Arsipkan">
                                <i class="fas fa-archive"></i>
                            </button>
                        </form>
                    <?php elseif ($wf === 'archived'): ?>
                        <form action="<?= route_to('workspace.admin.regulations.workflow', $rid) ?>" method="post" class="d-inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="restore">
                            <button type="submit" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold"
                                    data-confirm="Pulihkan regulasi ini dari arsip ke status Draft agar dapat ditinjau atau diterbitkan kembali?" data-title="Pulihkan ke Draft" data-type="info" data-btn-text="Pulihkan">
                                <i class="fas fa-undo me-1"></i>Pulihkan ke Draft
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Studio Detail Sub-Tabs -->
<div class="wsh-panel p-2 mb-3">
    <div class="ws-cms-tabbar__scroll">
        <?php
        $readerOv       = $readerOverview ?? ['public_items' => [], 'public_count' => 0, 'private_count' => 0, 'progress_count' => 0];
        $readerPubItems = is_array($readerOv['public_items'] ?? null) ? $readerOv['public_items'] : [];
        $readerPubTotal = (int) ($readerOv['public_count'] ?? count($readerPubItems));
        $readerTypesMap = $readerTypes ?? \App\Services\Regulation\RegulationReaderService::ANNOTATION_TYPES;
        $readerColorMap = $readerColors ?? \App\Services\Regulation\RegulationReaderService::COLOR_TAGS;
        $subTabs = [
            'ringkasan'  => ['label' => 'Ringkasan & Tahapan', 'icon' => 'fas fa-info-circle'],
            'versi'      => ['label' => 'Riwayat Versi (' . count($versions) . ')', 'icon' => 'fas fa-history'],
            'relasi'     => ['label' => 'Relasi Silsilah (' . count($regRelations) . ')', 'icon' => 'fas fa-project-diagram'],
            'kompetensi' => ['label' => 'Kompetensi (' . count($attachedComps) . ')', 'icon' => 'fas fa-medal'],
            'interaktif' => ['label' => 'Panduan Interaktif (' . $readerPubTotal . ')', 'icon' => 'fas fa-book-reader'],
            'log'        => ['label' => 'Log Unduhan (' . (int) ($totalDownloads ?? count($downloads)) . ')', 'icon' => 'fas fa-download'],
        ];
        foreach ($subTabs as $sk => $st):
        ?>
            <a href="<?= route_to('workspace.admin.regulations.detail', $rid) . '?tab=' . $sk ?>"
               class="btn btn-sm ws-cms-tabbar__item <?= $activeTab === $sk ? 'btn-primary fw-semibold' : 'btn-light text-dark' ?> rounded-3">
                <i class="<?= esc($st['icon'], 'attr') ?> me-1"></i><?= esc($st['label']) ?>
            </a>
        <?php endforeach; ?>
    </div>
</div>

<?php if ($activeTab === 'ringkasan'): ?>
    <div class="row g-3">
        <div class="col-12 col-lg-8">
            <div class="wsh-panel p-3 p-md-4 mb-3">
                <h2 class="h6 fw-bold text-navy mb-2">Ringkasan Muatan Regulasi</h2>
                <p class="text-dark mb-3" style="white-space: pre-line;"><?= esc((string) ($item['summary'] ?: 'Belum ada ringkasan.')) ?></p>

                <?php if (! empty($item['key_provisions'])): ?>
                    <div class="p-3 rounded-3 bg-primary-subtle border border-primary-subtle mb-3">
                        <div class="small fw-bold text-navy mb-1"><i class="fas fa-bookmark me-1"></i>Pasal / Ketentuan / Lampiran Penting</div>
                        <div class="small text-dark" style="white-space: pre-line;"><?= esc((string) $item['key_provisions']) ?></div>
                    </div>
                <?php endif; ?>

                <div class="row g-2 small mb-3">
                    <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Jenis &amp; Sifat:</strong> <?= esc(($documentTypes ?? [])[$item['document_type'] ?? ''] ?? ($item['document_type'] ?: '-')) ?> (<?= esc(($documentNatures ?? [])[$item['document_nature'] ?? ''] ?? ($item['document_nature'] ?: '-')) ?>)</div></div>
                    <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Subkategori / Unit:</strong> <?= esc((string) ($item['subcategory'] ?: '-')) ?> &middot; <?= esc(($ownerUnits ?? [])[$item['owner_unit'] ?? ''] ?? ($item['owner_unit'] ?: '-')) ?></div></div>
                    <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Tanggal Ditetapkan:</strong> <?= ! empty($item['official_date']) ? date('d M Y', strtotime((string) $item['official_date'])) : '-' ?></div></div>
                    <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Diundangkan / Berlaku:</strong> <?= ! empty($item['promulgation_date']) ? date('d M Y', strtotime((string) $item['promulgation_date'])) : '-' ?> / <?= ! empty($item['effective_date']) ? date('d M Y', strtotime((string) $item['effective_date'])) : '-' ?></div></div>
                    <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Cakupan / Berakhir:</strong> <?= esc(($applicationScopes ?? [])[$item['application_scope'] ?? ''] ?? ($item['application_scope'] ?: '-')) ?> / <?= ! empty($item['expired_at']) ? date('d M Y', strtotime((string) $item['expired_at'])) : '-' ?></div></div>
                    <div class="col-sm-6"><div class="p-2 rounded-3 bg-light"><strong>Sumber Resmi:</strong>
                        <?php if (\App\Services\Regulation\RegulationService::isSafeExternalUrl($item['official_source_url'] ?? null)): ?>
                            <a href="<?= esc((string) $item['official_source_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer">Buka Tautan</a>
                            <span id="wsDetailHttpStatus">
                            <?php if (! empty($item['source_http_status'])): ?>
                                <span class="badge <?= (int) $item['source_http_status'] < 400 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' ?> ms-1">HTTP <?= (int) $item['source_http_status'] ?></span>
                            <?php endif; ?>
                            </span>
                        <?php else: ?>-<?php endif; ?>
                    </div></div>
                </div>
                <?php if (in_array($leg, ['amended', 'revoked', 'replaced'], true) && empty($regRelations)): ?>
                    <div class="alert alert-warning border-0 rounded-3 py-2 px-3 small d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <span><i class="fas fa-exclamation-circle me-1"></i>Regulasi berstatus <strong><?= esc($legalLabels[$leg] ?? $leg) ?></strong> ini belum memiliki relasi silsilah hukum.</span>
                        <a href="<?= route_to('workspace.admin.regulations.detail', $rid) . '?tab=relasi' ?>" class="btn btn-sm btn-warning text-dark fw-semibold rounded-2">Tautkan Relasi Sekarang</a>
                    </div>
                <?php endif; ?>

                <?php if (! empty($consolidatedFile) || ! empty($item['consolidated_note'])): ?>
                    <div class="p-3 rounded-3 border bg-light-subtle d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                        <div>
                            <div class="small fw-bold text-navy"><i class="fas fa-layer-group text-info me-1"></i>Naskah Konsolidasi / Salinan Kerja</div>
                            <div class="small text-muted"><?= esc((string) ($item['consolidated_note'] ?: 'Salinan kerja konsolidasi tersedia')) ?></div>
                        </div>
                        <?php if (! empty($consolidatedFile['id'])): ?>
                            <a href="<?= site_url('file/' . (int) $consolidatedFile['id']) ?>" target="_blank" class="btn btn-sm btn-info text-white rounded-3 fw-semibold">
                                <i class="fas fa-download me-1"></i>Buka Salinan Kerja
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <div id="wsDetailVerifSummary" class="p-3 rounded-3 border bg-light small">
                    <div class="fw-bold text-navy mb-1"><i class="fas fa-shield-alt text-success me-1"></i>Jejak Verifikasi Sumber Resmi</div>
                    <div>Status: <strong id="wsDetailVerifText"><?= esc(($verifLabels ?? [])[$item['verification_status'] ?? 'unverified'] ?? 'Belum Diverifikasi') ?></strong>
                        <?php if (! empty($item['verified_at'])): ?> &middot; Diverifikasi <?= date('d M Y H:i', strtotime((string) $item['verified_at'])) ?><?php endif; ?>
                        <?php if (! empty($item['source_checked_at'])): ?> &middot; Cek link <?= date('d M Y H:i', strtotime((string) $item['source_checked_at'])) ?><?php endif; ?>
                    </div>
                    <div id="wsDetailLinkResult" class="mt-1 d-none"></div>
                    <?php if (! empty($item['verification_notes'])): ?>
                        <div class="text-muted mt-1"><?= esc((string) $item['verification_notes']) ?></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-4">
            <div class="wsh-panel p-3 mb-3">
                <h2 class="h6 fw-bold text-navy mb-2">Tahapan Siklus PBJ (<?= count($stages) ?>)</h2>
                <?php if (empty($stages)): ?>
                    <p class="small text-muted mb-0">Belum ditautkan ke tahapan PBJ mana pun.</p>
                <?php else: foreach ($stages as $st): ?>
                    <div class="p-2 rounded-3 border bg-light-subtle mb-2">
                        <div class="small fw-bold text-navy"><?= esc($st['name']) ?></div>
                        <?php if (! empty($st['description'])): ?>
                            <div class="text-muted" style="font-size: 0.74rem;"><?= esc($st['description']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; endif; ?>
            </div>
            <div class="wsh-panel p-3">
                <h2 class="h6 fw-bold text-navy mb-2"><i class="fas fa-stream text-primary me-1"></i>Audit &amp; Riwayat Workflow (<?= count($transitions) ?>)</h2>
                <?php if (empty($transitions)): ?>
                    <p class="small text-muted mb-0">Belum ada catatan transisi workflow.</p>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2" style="max-height: 360px; overflow-y: auto;">
                        <?php foreach ($transitions as $tr):
                            $trActorName = (string) ($tr['actor_name'] ?: ($tr['actor_username'] ?? ''));
                            $fromLbl     = $workflowLabels[$tr['from_state'] ?? ''] ?? ($tr['from_state'] ?: '-');
                            $toLbl       = $workflowLabels[$tr['to_state'] ?? ''] ?? ($tr['to_state'] ?: '-');
                        ?>
                            <div class="p-2 rounded-3 border bg-light-subtle small">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
                                    <span class="fw-bold text-navy"><?= esc($fromLbl) ?> &rarr; <?= esc($toLbl) ?></span>
                                    <span class="text-muted" style="font-size: 0.7rem;"><?= ! empty($tr['created_at']) ? date('d M Y H:i', strtotime((string) $tr['created_at'])) : '-' ?></span>
                                </div>
                                <?php $trNote = trim((string) ($tr['notes'] ?? $tr['note'] ?? $tr['reason'] ?? '')); ?>
                                <?php if ($trNote !== ''): ?>
                                    <div class="text-dark mb-1" style="font-size: 0.78rem;"><?= esc($trNote) ?></div>
                                <?php endif; ?>
                                <?php if (! empty($tr['actor_id']) && $trActorName !== ''): ?>
                                    <button type="button" class="ws-user-trigger border-0 bg-transparent p-0 text-decoration-none fw-semibold text-primary text-start" style="font-size: 0.74rem;" data-ws-user-id="<?= (int) $tr['actor_id'] ?>">
                                        <i class="fas fa-user-circle me-1"></i><?= esc($trActorName) ?>
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

<?php elseif ($activeTab === 'versi'): ?>
    <div class="wsh-panel p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-0">Riwayat Versi Naskah Dokumen</h2>
                <p class="small text-muted mb-0">Unggah pembaruan naskah PDF/DOC/DOCX (maks 20 MB, visibilitas mengikuti regulasi: <strong><?= esc($visBadgeNote) ?></strong>).</p>
            </div>
            <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsRegVersionModal">
                <i class="fas fa-upload me-1"></i>Unggah Versi Baru
            </button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 ws-mob-card-table ws-no-datatable">
                <thead>
                    <tr>
                        <th>Versi</th>
                        <th>Berkas</th>
                        <th>Catatan Perubahan</th>
                        <th>Diunggah</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($versions)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada berkas naskah regulasi.</td></tr>
                    <?php else: foreach ($versions as $v): ?>
                        <tr>
                            <td data-label="Versi">
                                <span class="badge bg-primary-subtle text-primary">v<?= (int) $v['version_number'] ?></span>
                                <?php if (! empty($v['is_current'])): ?>
                                    <span class="badge bg-success ms-1">Aktif</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Berkas">
                                <div class="small fw-semibold text-navy"><?= esc($v['file_original_name'] ?: ('Dokumen #' . (int) $v['file_id'])) ?></div>
                                <?php $verFileExt = (string) ($v['file_ext'] ?? ($v['extension'] ?? '')); ?>
                                <div class="small text-muted">
                                    <?= number_format(((float) ($v['file_size'] ?? 0)) / 1024, 0) ?> KB
                                    <?php if ($verFileExt !== ''): ?> &middot; <?= esc(strtoupper($verFileExt)) ?><?php endif; ?>
                                </div>
                            </td>
                            <td data-label="Catatan" class="small"><?= esc($v['changelog'] ?: '-') ?></td>
                            <td data-label="Tanggal" class="small text-muted"><?= date('d M Y H:i', strtotime((string) $v['created_at'])) ?></td>
                            <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                                <?php if (! empty($v['file_id'])): ?>
                                    <a href="<?= site_url('file/' . (int) $v['file_id']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-2" title="Buka Berkas"><i class="fas fa-eye"></i></a>
                                <?php endif; ?>
                                <?php if (empty($v['is_current'])): ?>
                                    <form action="<?= route_to('workspace.admin.regulations.version.current', $rid) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="version_id" value="<?= (int) $v['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-success rounded-2">Jadikan Aktif</button>
                                    </form>
                                    <form action="<?= route_to('workspace.admin.regulations.version.delete', $rid, (int) $v['id']) ?>" method="post" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-2" title="Hapus Versi"
                                                data-confirm="Hapus versi v<?= (int) $v['version_number'] ?> dari riwayat naskah regulasi ini?"
                                                data-title="Hapus Versi Naskah" data-type="danger" data-btn-text="Ya, Hapus">
                                            <i class="fas fa-trash-alt"></i>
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

<?php elseif ($activeTab === 'relasi'): ?>
    <div class="wsh-panel p-3">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-0">Relasi Silsilah Regulasi</h2>
                <p class="small text-muted mb-0">Hubungan mencabut, mengubah, melaksanakan, atau merujuk terhadap peraturan lain.</p>
            </div>
            <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" data-bs-toggle="modal" data-bs-target="#wsRegAddRelationModal">
                <i class="fas fa-plus me-1"></i>Tambah Relasi Baru
            </button>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0 ws-mob-card-table ws-no-datatable">
                <thead>
                    <tr>
                        <th>Sumber</th>
                        <th>Jenis Hubungan</th>
                        <th>Target</th>
                        <th>Catatan</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($regRelations)): ?>
                        <tr><td colspan="5" class="text-center text-muted py-4">Belum ada relasi silsilah tercatat.</td></tr>
                    <?php else: foreach ($regRelations as $rel): ?>
                        <tr>
                            <td data-label="Sumber">
                                <a href="<?= route_to('workspace.admin.regulations.detail', (int) $rel['source_regulation_id']) ?>" class="small fw-bold text-navy text-decoration-none d-block"><?= esc($rel['source_number']) ?></a>
                                <div class="small text-muted"><?= esc(mb_strimwidth((string) $rel['source_title'], 0, 50, '...')) ?></div>
                            </td>
                            <td data-label="Jenis">
                                <span class="badge bg-info-subtle text-info-emphasis"><?= esc($relationTypes[$rel['relation_type']] ?? $rel['relation_type']) ?></span>
                                <div class="text-muted mt-1" style="font-size: 0.7rem;">
                                    <?= (int) $rel['source_regulation_id'] === $rid ? '<i class="fas fa-arrow-right text-primary me-1"></i>Keluar' : '<i class="fas fa-arrow-left text-secondary me-1"></i>Masuk' ?>
                                </div>
                            </td>
                            <td data-label="Target">
                                <a href="<?= route_to('workspace.admin.regulations.detail', (int) $rel['target_regulation_id']) ?>" class="small fw-bold text-navy text-decoration-none d-block"><?= esc($rel['target_number']) ?></a>
                                <div class="small text-muted"><?= esc(mb_strimwidth((string) $rel['target_title'], 0, 50, '...')) ?></div>
                            </td>
                            <td data-label="Catatan" class="small text-muted"><?= esc((string) ($rel['notes'] ?: '-')) ?></td>
                            <td data-label="Aksi" class="text-end text-nowrap ws-mob-cell-actions">
                                <a href="<?= route_to('workspace.admin.regulations.relations') . '?regulation_id=' . $rid ?>" class="btn btn-sm btn-outline-primary rounded-2" title="Kelola / Edit Relasi">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <form action="<?= route_to('workspace.admin.regulations.relations.delete', $rel['id']) ?>" method="post" class="d-inline">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-2"
                                            data-confirm="Hapus relasi hukum ini?" data-title="Hapus Relasi" data-type="danger" data-btn-text="Hapus">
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

<?php elseif ($activeTab === 'kompetensi'): ?>
    <div class="wsh-panel p-3">
        <div class="row g-3 align-items-start">
            <div class="col-12 col-lg-7">
                <h2 class="h6 fw-bold text-navy mb-2">Kompetensi PBJ Terhubung (<?= count($attachedComps) ?>)</h2>
                <?php if (empty($attachedComps)): ?>
                    <p class="small text-muted">Belum ada kompetensi tertaut pada regulasi ini.</p>
                <?php else: foreach ($attachedComps as $ac): ?>
                    <div class="d-flex align-items-center justify-content-between gap-2 p-2 rounded-3 border bg-light-subtle mb-2">
                        <div>
                            <div class="small fw-bold text-navy"><?= esc($ac['name']) ?></div>
                            <code class="small text-muted"><?= esc($ac['key']) ?></code>
                        </div>
                        <form action="<?= route_to('workspace.admin.regulations.competency.detach', $rid, $ac['id']) ?>" method="post">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-2"
                                    data-confirm="Lepas kompetensi &quot;<?= esc($ac['name'], 'attr') ?>&quot;?" data-title="Lepas Kompetensi" data-type="warning" data-btn-text="Lepas">
                                <i class="fas fa-unlink"></i>
                            </button>
                        </form>
                    </div>
                <?php endforeach; endif; ?>
            </div>
            <div class="col-12 col-lg-5">
                <div class="p-3 rounded-3 border bg-light-subtle">
                    <h3 class="h6 fw-bold text-navy mb-2">Tautkan Kompetensi Tambahan</h3>
                    <?php if (empty($availableComps)): ?>
                        <p class="small text-muted mb-0">Seluruh kompetensi aktif sudah tertaut, atau kelola kompetensi baru di tab <a href="<?= route_to('workspace.admin.regulations.competencies') ?>">Kompetensi</a>.</p>
                    <?php else: ?>
                        <form action="<?= route_to('workspace.admin.regulations.competency.attach', $rid) ?>" method="post">
                            <?= csrf_field() ?>
                            <select name="competency_id" class="form-select ws-ev-touch-input mb-2" required>
                                <option value="">— Pilih Kompetensi —</option>
                                <?php foreach ($availableComps as $av): ?>
                                    <option value="<?= (int) $av['id'] ?>">[<?= esc($av['key']) ?>] <?= esc($av['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-sm btn-primary rounded-3 fw-semibold w-100">
                                <i class="fas fa-link me-1"></i>Tautkan Kompetensi
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

<?php elseif ($activeTab === 'log'): ?>
    <div class="wsh-panel p-3">
        <h2 class="h6 fw-bold text-navy mb-2">Riwayat Log Unduhan Dokumen</h2>
        <div class="table-responsive">
            <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="10" data-ws-title="Log Unduhan Regulasi #<?= $rid ?>">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Pengguna / Pengunjung</th>
                        <th>Versi</th>
                        <th>Tipe Akses</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($downloads)): ?>
                        <tr><td colspan="4" class="text-center text-muted py-4">Belum ada log unduhan.</td></tr>
                    <?php else: foreach ($downloads as $dl): ?>
                        <tr>
                            <td data-label="Waktu" data-order="<?= esc($dl['created_at'], 'attr') ?>" class="small"><?= date('d M Y H:i', strtotime((string) $dl['created_at'])) ?></td>
                            <td data-label="Pengguna" class="small">
                                <?php $dlUserLabel = (string) ($dl['user_name'] ?: ($dl['user_username'] ?? '')); ?>
                                <?php if (! empty($dl['user_id']) && $dlUserLabel !== ''): ?>
                                    <button type="button" class="ws-user-trigger border-0 bg-transparent p-0 text-decoration-none fw-semibold text-navy text-start" data-ws-user-id="<?= (int) $dl['user_id'] ?>">
                                        <i class="fas fa-user-circle me-1 text-primary"></i><?= esc($dlUserLabel) ?>
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted">Tamu Publik</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Versi" class="small"><?= ! empty($dl['version_number']) ? 'v' . (int) $dl['version_number'] : '-' ?></td>
                            <td data-label="Akses"><span class="badge bg-light text-dark border"><?= esc($dl['access_type']) ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php elseif ($activeTab === 'interaktif'): ?>
    <?php
        $guideColorClassMap = [
            'navy'    => 'bg-primary-subtle text-primary border-primary-subtle',
            'emerald' => 'bg-success-subtle text-success border-success-subtle',
            'amber'   => 'bg-warning-subtle text-warning border-warning-subtle',
            'rose'    => 'bg-danger-subtle text-danger border-danger-subtle',
            'indigo'  => 'bg-info-subtle text-info border-info-subtle',
        ];
    ?>
    <div class="ws-section-card p-3 p-md-4">
        <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-navy mb-1">Panduan Resmi Mode Buku Interaktif (Publik)</h2>
                <div class="small text-muted">Penanda Bab/Pasal, catatan telaah, &amp; hyperlink resmi di sini tampil otomatis untuk seluruh pembaca dan terkunci agar tidak dapat diubah/dihapus peserta.</div>
            </div>
            <div class="d-flex flex-wrap gap-2 ws-reg-mob-actions">
                <?php if ($hasMainPdfAdm || $hasConsPdfAdm): ?>
                    <button type="button" class="btn btn-sm btn-outline-primary rounded-3 fw-semibold" onclick="openInteractiveRegReader('<?= $hasConsPdfAdm && ! $hasMainPdfAdm ? 'consolidated' : 'main' ?>')">
                        <i class="fas fa-book-open me-1"></i>Buka Mode Interaktif
                    </button>
                <?php endif; ?>
                <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" data-ws-guide-add="1">
                    <i class="fas fa-plus me-1"></i>Tambah Panduan / Bab / Link
                </button>
            </div>
        </div>

        <div class="row g-2 g-md-3 mb-3">
            <div class="col-4">
                <div class="border rounded-3 p-2 p-md-3 bg-light h-100">
                    <div class="small text-muted">Panduan Resmi</div>
                    <div class="h5 fw-bold text-navy mb-0"><?= $readerPubTotal ?></div>
                </div>
            </div>
            <div class="col-4">
                <div class="border rounded-3 p-2 p-md-3 bg-light h-100">
                    <div class="small text-muted">Catatan Privat User</div>
                    <div class="h5 fw-bold text-primary mb-0"><?= (int) ($readerOv['private_count'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-4">
                <div class="border rounded-3 p-2 p-md-3 bg-light h-100">
                    <div class="small text-muted">Pembaca Aktif</div>
                    <div class="h5 fw-bold text-success mb-0"><?= (int) ($readerOv['progress_count'] ?? 0) ?></div>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0 ws-mob-card-table" data-page-size="10" data-ws-title="Panduan Interaktif Regulasi #<?= $rid ?>">
                <thead>
                    <tr>
                        <th>Hal.</th>
                        <th>Urut</th>
                        <th>Jenis &amp; Sumber</th>
                        <th>Judul, Catatan &amp; Hyperlink</th>
                        <th>Kurator</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($readerPubItems)): ?>
                        <tr><td colspan="6" class="text-center text-muted py-4">Belum ada panduan resmi bawaan regulasi. Klik &ldquo;Tambah Panduan / Bab / Link&rdquo; atau kelola langsung dari Mode Interaktif.</td></tr>
                    <?php else: foreach ($readerPubItems as $gi): ?>
                        <?php
                            $gType  = (string) ($gi['item_type'] ?? 'note');
                            $gColor = (string) ($gi['color_tag'] ?? 'navy');
                            $gSrc   = (string) ($gi['source_mode'] ?? 'main');
                            $gBadge = $guideColorClassMap[$gColor] ?? $guideColorClassMap['navy'];
                            $gPayload = json_encode([
                                'id'          => (int) $gi['id'],
                                'page_number' => (int) $gi['page_number'],
                                'source_mode' => $gSrc,
                                'item_type'   => $gType,
                                'color_tag'   => $gColor,
                                'sort_order'  => (int) $gi['sort_order'],
                                'title'       => (string) $gi['title'],
                                'note'        => (string) $gi['note'],
                                'link_url'    => (string) $gi['link_url'],
                                'link_label'  => (string) $gi['link_label'],
                            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        ?>
                        <tr>
                            <td data-label="Halaman" data-order="<?= (int) $gi['page_number'] ?>">
                                <span class="badge bg-dark text-white">Hal. <?= (int) $gi['page_number'] ?></span>
                            </td>
                            <td data-label="Urutan" data-order="<?= (int) $gi['sort_order'] ?>" class="small fw-semibold text-muted">#<?= (int) $gi['sort_order'] ?></td>
                            <td data-label="Jenis &amp; Sumber">
                                <span class="badge border <?= esc($gBadge, 'attr') ?> mb-1"><?= esc($readerTypesMap[$gType] ?? $gType) ?></span>
                                <div class="small text-muted"><?= $gSrc === 'consolidated' ? 'Naskah Konsolidasi' : 'Naskah Utama' ?></div>
                            </td>
                            <td data-label="Isi Panduan">
                                <div class="fw-bold text-navy small"><?= esc($gi['title']) ?></div>
                                <?php if (! empty($gi['note'])): ?>
                                    <div class="small text-muted mt-1"><?= nl2br(esc(mb_strimwidth((string) $gi['note'], 0, 220, '...'))) ?></div>
                                <?php endif; ?>
                                <?php if (! empty($gi['link_url'])): ?>
                                    <div class="small mt-1">
                                        <a href="<?= esc($gi['link_url'], 'attr') ?>" target="_blank" rel="noopener noreferrer" class="text-decoration-none">
                                            <i class="fas fa-link me-1"></i><?= esc($gi['link_label'] ?: $gi['link_url']) ?>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td data-label="Kurator" class="small text-muted">
                                <i class="fas fa-lock text-warning me-1" title="Resmi &amp; Terkunci"></i><?= esc($gi['author_name'] ?: 'Admin DIREL PBJ') ?>
                            </td>
                            <td data-label="Aksi" class="text-end text-nowrap">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-3 me-1" data-ws-guide-edit="<?= esc((string) $gPayload, 'attr') ?>" title="Edit Panduan">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <form action="<?= route_to('workspace.admin.regulations.reader.guide.delete', $rid, (int) $gi['id']) ?>" method="post" class="d-inline"
                                    data-confirm="Hapus panduan resmi &quot;<?= esc($gi['title'], 'attr') ?>&quot; dari Mode Buku Interaktif?" data-title="Hapus Panduan Resmi" data-type="danger" data-btn-text="Hapus">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="btn btn-sm btn-outline-danger rounded-3" title="Hapus Panduan">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- Modal Catatan Revisi / Penolakan -->
<div class="modal fade" id="wsRegNoteModal" tabindex="-1" aria-labelledby="wsRegNoteTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.regulations.workflow', $rid) ?>" method="post" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="action" id="wsRegNoteAction" value="revision">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="wsRegNoteTitle">Minta Revisi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <label for="wsRegNoteTextarea" class="form-label small fw-bold">Catatan Perbaikan <span class="text-danger">*</span></label>
                <textarea id="wsRegNoteTextarea" name="notes" rows="4" class="form-control ws-ev-touch-input" required placeholder="Tuliskan catatan perbaikan yang diperlukan..."></textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" id="wsRegNoteSubmitBtn" class="btn btn-warning text-dark fw-semibold rounded-3">Kirim Catatan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Unggah Versi Baru -->
<div class="modal fade" id="wsRegVersionModal" tabindex="-1" aria-labelledby="wsRegVersionTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form id="wsRegVersionForm" action="<?= route_to('workspace.admin.regulations.version.save', $rid) ?>" method="post" enctype="multipart/form-data" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="wsRegVersionTitle">Unggah Versi Naskah Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="wsRegVersionFile" class="form-label small fw-bold">Berkas PDF/DOC/DOCX (Maks 20 MB) <span class="text-danger">*</span></label>
                    <input id="wsRegVersionFile" type="file" name="file" class="form-control ws-ev-touch-input" accept=".pdf,.doc,.docx" required>
                    <div id="wsRegVersionSizeErr" class="small text-danger mt-1 d-none">Ukuran berkas melebihi batas maksimum 20 MB.</div>
                </div>
                <div>
                    <label for="wsRegVersionChangelog" class="form-label small fw-bold">Catatan Perubahan (Changelog)</label>
                    <textarea id="wsRegVersionChangelog" name="changelog" rows="3" class="form-control ws-ev-touch-input" placeholder="Contoh: Konsolidasi lampiran resmi..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold rounded-3">Unggah Versi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Tambah Relasi dari Detail -->
<div class="modal fade" id="wsRegAddRelationModal" tabindex="-1" aria-labelledby="wsRegAddRelTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.regulations.relations.save') ?>" method="post" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="source_regulation_id" value="<?= $rid ?>">
            <input type="hidden" name="redirect_to" value="<?= esc(route_to('workspace.admin.regulations.detail', $rid) . '?tab=relasi', 'attr') ?>">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="wsRegAddRelTitle">Tambah Relasi Silsilah</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="rrDetailType" class="form-label small fw-bold">Jenis Hubungan <span class="text-danger">*</span></label>
                    <select id="rrDetailType" name="relation_type" class="form-select ws-ev-touch-input" required>
                        <?php foreach ($relationTypes as $rk => $rl): ?>
                            <option value="<?= esc($rk, 'attr') ?>"><?= esc($rl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label for="rrDetailTarget" class="form-label small fw-bold">Regulasi Target <span class="text-danger">*</span></label>
                    <input type="search" id="rrDetailSearch" class="form-control form-control-sm ws-ev-touch-input mb-2" placeholder="Cari nomor atau judul regulasi target...">
                    <select id="rrDetailTarget" name="target_regulation_id" class="form-select ws-ev-touch-input" required>
                        <option value="">— Pilih Regulasi Target —</option>
                        <?php foreach ($otherRegs as $or): ?>
                            <option value="<?= (int) $or['id'] ?>"><?= esc($or['document_number']) ?> — <?= esc(mb_strimwidth((string) $or['title'], 0, 70, '...')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-check mb-3" id="rrDetailSyncWrap">
                    <input class="form-check-input" type="checkbox" name="sync_target_status" id="rrDetailSyncTarget" value="1">
                    <label class="form-check-label small" for="rrDetailSyncTarget">Sinkronkan otomatis status hukum regulasi target (Dicabut / Diubah / Diganti)</label>
                </div>
                <div>
                    <label for="rrDetailNotes" class="form-label small fw-bold">Catatan Penjelasan</label>
                    <textarea id="rrDetailNotes" name="notes" rows="3" class="form-control ws-ev-touch-input" placeholder="Contoh: Melaksanakan Pasal 91 ayat (2)..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold rounded-3">Simpan Relasi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Verifikasi Sumber Resmi -->
<div class="modal fade" id="wsRegVerifyModal" tabindex="-1" aria-labelledby="wsRegVerifyTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.regulations.verify', $rid) ?>" method="post" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="wsRegVerifyTitle">Verifikasi Sumber Resmi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Status Verifikasi <span class="text-danger">*</span></label>
                    <select name="verification_status" class="form-select ws-ev-touch-input" required>
                        <?php foreach (($verifLabels ?? []) as $vk => $vl): ?>
                            <option value="<?= esc($vk, 'attr') ?>" <?= ($item['verification_status'] ?? 'unverified') === $vk ? 'selected' : '' ?>><?= esc($vl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="form-label small fw-bold">Catatan Verifikasi</label>
                    <textarea name="verification_notes" rows="3" class="form-control ws-ev-touch-input" placeholder="Contoh: Diverifikasi sesuai JDIH LKPP / JDIH Lampung..."><?= esc((string) ($item['verification_notes'] ?? '')) ?></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold rounded-3">Simpan Verifikasi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Panduan Mode Buku Interaktif Resmi (CRUD) -->
<div class="modal fade" id="wsRegGuideModal" tabindex="-1" aria-labelledby="wsRegGuideModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.regulations.reader.guide.save', $rid) ?>" method="post" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="wsRegGuideId" value="">
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="wsRegGuideModalTitle">Tambah Panduan Interaktif Resmi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info py-2 px-3 small mb-3">
                    <i class="fas fa-globe me-1"></i>Panduan ini berstatus <strong>Resmi &amp; Publik</strong>: tampil langsung di Mode Buku Interaktif bagi seluruh pengguna dan tidak dapat diubah/dihapus peserta biasa.
                </div>
                <div class="row g-2 g-md-3 mb-3">
                    <div class="col-6 col-md-3">
                        <label for="wsRegGuidePage" class="form-label small fw-bold">Nomor Halaman <span class="text-danger">*</span></label>
                        <input type="number" min="1" max="99999" name="page_number" id="wsRegGuidePage" class="form-control ws-ev-touch-input" value="1" required>
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="wsRegGuideOrder" class="form-label small fw-bold">Urutan Tampil</label>
                        <input type="number" min="0" max="9999" name="sort_order" id="wsRegGuideOrder" class="form-control ws-ev-touch-input" value="0">
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="wsRegGuideSource" class="form-label small fw-bold">Naskah Target</label>
                        <select name="source_mode" id="wsRegGuideSource" class="form-select ws-ev-touch-input">
                            <option value="main">Naskah Utama<?= $hasMainPdfAdm ? ' (PDF Aktif)' : '' ?></option>
                            <option value="consolidated" <?= empty($consolidatedFile['id']) ? 'disabled' : '' ?>>Naskah Konsolidasi<?= empty($consolidatedFile['id']) ? ' (Belum Diunggah)' : ($hasConsPdfAdm ? ' (PDF)' : '') ?></option>
                        </select>
                    </div>
                </div>
                <div class="row g-2 g-md-3 mb-3">
                    <div class="col-12 col-md-6">
                        <label for="wsRegGuideType" class="form-label small fw-bold">Jenis Penanda <span class="text-danger">*</span></label>
                        <select name="item_type" id="wsRegGuideType" class="form-select ws-ev-touch-input" required>
                            <?php foreach ($readerTypesMap as $tk => $tl): ?>
                                <option value="<?= esc($tk, 'attr') ?>"><?= esc($tl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="wsRegGuideColor" class="form-label small fw-bold">Warna Tag</label>
                        <select name="color_tag" id="wsRegGuideColor" class="form-select ws-ev-touch-input">
                            <?php foreach ($readerColorMap as $ck => $cl): ?>
                                <option value="<?= esc($ck, 'attr') ?>"><?= esc($cl) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label for="wsRegGuideTitle" class="form-label small fw-bold">Judul Bab / Penanda / Info <span class="text-danger">*</span></label>
                    <input type="text" maxlength="180" name="title" id="wsRegGuideTitle" class="form-control ws-ev-touch-input" required placeholder="Contoh: Bab III Pelaku Pengadaan (Pasal 8-17)">
                </div>
                <div class="mb-3">
                    <label for="wsRegGuideNote" class="form-label small fw-bold">Uraian Catatan Telaah</label>
                    <textarea name="note" id="wsRegGuideNote" rows="3" maxlength="5000" class="form-control ws-ev-touch-input" placeholder="Ringkasan ketentuan penting atau panduan bagi pembaca pada halaman ini..."></textarea>
                </div>
                <div class="row g-2 g-md-3">
                    <div class="col-12 col-md-7">
                        <label for="wsRegGuideLinkUrl" class="form-label small fw-bold">Hyperlink Rujukan (Opsional)</label>
                        <input type="text" maxlength="1000" name="link_url" id="wsRegGuideLinkUrl" class="form-control ws-ev-touch-input" placeholder="https://... atau /regulasi/...">
                    </div>
                    <div class="col-12 col-md-5">
                        <label for="wsRegGuideLinkLabel" class="form-label small fw-bold">Label Tautan</label>
                        <input type="text" maxlength="120" name="link_label" id="wsRegGuideLinkLabel" class="form-control ws-ev-touch-input" placeholder="Buka Dokumen Rujukan">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold rounded-3"><i class="fas fa-save me-1"></i>Simpan Panduan Resmi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Status Cepat Regulasi -->
<div class="modal fade" id="wsRegQuickModal" tabindex="-1" aria-labelledby="wsRegQuickTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form action="<?= route_to('workspace.admin.regulations.quick-update', $rid) ?>" method="post" class="modal-content border-0 shadow">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h5 class="modal-title fw-bold text-navy" id="wsRegQuickTitle">Pengaturan Status Cepat</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Status Hukum / Legalitas</label>
                    <select name="legal_status" class="form-select ws-ev-touch-input">
                        <?php foreach ($legalLabels as $lk => $ll): ?>
                            <option value="<?= esc($lk, 'attr') ?>" <?= $leg === $lk ? 'selected' : '' ?>><?= esc($ll) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-check mb-3">
                    <input class="form-check-input" type="checkbox" name="move_to_archive" id="wsQuickMoveArch" value="1">
                    <label class="form-check-label small" for="wsQuickMoveArch">Jika Dicabut/Diganti/Historis, pindahkan ke Kategori 09 (Arsip)</label>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Visibilitas Akses Dokumen &amp; Berkas</label>
                    <select name="visibility" class="form-select ws-ev-touch-input">
                        <option value="public" <?= ($item['visibility'] ?? '') === 'public' ? 'selected' : '' ?>>Publik (Portal Terbuka)</option>
                        <option value="internal" <?= ($item['visibility'] ?? '') === 'internal' ? 'selected' : '' ?>>Internal (Pengguna Login Workspace)</option>
                        <option value="restricted" <?= ($item['visibility'] ?? '') === 'restricted' ? 'selected' : '' ?>>Terbatas (Admin / Operator)</option>
                    </select>
                </div>
                <div>
                    <label class="form-label small fw-bold">Status Workflow</label>
                    <select name="workflow_status" class="form-select ws-ev-touch-input">
                        <?php foreach ($workflowLabels as $wk => $wl): ?>
                            <option value="<?= esc($wk, 'attr') ?>" <?= $wf === $wk ? 'selected' : '' ?>><?= esc($wl) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold rounded-3">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
window.wsOpenRegNoteModal = function (action, title) {
    var actionEl = document.getElementById('wsRegNoteAction');
    var titleEl  = document.getElementById('wsRegNoteTitle');
    var noteEl   = document.getElementById('wsRegNoteTextarea');
    var btnEl    = document.getElementById('wsRegNoteSubmitBtn');
    if (actionEl) actionEl.value = action;
    if (titleEl) titleEl.textContent = title;
    if (noteEl) noteEl.value = '';
    if (btnEl) {
        btnEl.className = (action === 'reject')
            ? 'btn btn-danger fw-semibold rounded-3'
            : 'btn btn-warning text-dark fw-semibold rounded-3';
    }
    bootstrap.Modal.getOrCreateInstance(document.getElementById('wsRegNoteModal')).show();
};

document.addEventListener('DOMContentLoaded', function () {
    // 1. Client-side max 20MB check on Version Upload Modal
    var verInput = document.getElementById('wsRegVersionFile');
    var verErr   = document.getElementById('wsRegVersionSizeErr');
    var verForm  = document.getElementById('wsRegVersionForm');
    if (verInput && verForm) {
        var checkVerSize = function () {
            var f = verInput.files && verInput.files[0];
            var tooBig = !!(f && f.size > 20 * 1024 * 1024);
            if (verErr) verErr.classList.toggle('d-none', !tooBig);
            return !tooBig;
        };
        verInput.addEventListener('change', checkVerSize);
        verForm.addEventListener('submit', function (e) {
            if (!checkVerSize()) {
                e.preventDefault();
                verInput.focus();
            }
        });
    }

    // 2. Detail Add Relation live search & status sync toggle
    var rrSearch  = document.getElementById('rrDetailSearch');
    var rrSelect  = document.getElementById('rrDetailTarget');
    var rrType    = document.getElementById('rrDetailType');
    var rrSyncWrp = document.getElementById('rrDetailSyncWrap');
    var rrSyncChk = document.getElementById('rrDetailSyncTarget');
    if (rrSearch && rrSelect) {
        var rrOptionsCache = Array.prototype.slice.call(rrSelect.options).map(function (o) {
            return { value: o.value, text: o.textContent };
        });
        rrSearch.addEventListener('input', function () {
            var q = (rrSearch.value || '').toLowerCase().trim();
            var cur = rrSelect.value;
            rrSelect.innerHTML = '';
            rrOptionsCache.forEach(function (item) {
                if (item.value === '' || !q || item.text.toLowerCase().indexOf(q) !== -1) {
                    var opt = document.createElement('option');
                    opt.value = item.value;
                    opt.textContent = item.text;
                    if (item.value === cur) opt.selected = true;
                    rrSelect.appendChild(opt);
                }
            });
        });
    }
    var activeSubTab = document.querySelector('.ws-cms-tabbar__item.btn-primary');
    if (activeSubTab && typeof activeSubTab.scrollIntoView === 'function') {
        activeSubTab.scrollIntoView({ behavior: 'auto', block: 'nearest', inline: 'center' });
    }

    var syncDetailWrap = function () {
        if (!rrType || !rrSyncWrp) return;
        var allow = ['revokes', 'amends', 'replaces', 'revoked_by', 'amended_by', 'replaced_by'].indexOf(rrType.value) !== -1;
        rrSyncWrp.classList.toggle('d-none', !allow);
        if (!allow && rrSyncChk) rrSyncChk.checked = false;
    };
    rrType && rrType.addEventListener('change', syncDetailWrap);
    var relModal = document.getElementById('wsRegAddRelationModal');
    relModal && relModal.addEventListener('show.bs.modal', function () {
        if (rrSearch) { rrSearch.value = ''; rrSearch.dispatchEvent(new Event('input')); }
        if (rrSyncChk) rrSyncChk.checked = false;
        syncDetailWrap();
    });
    syncDetailWrap();

    // 3. AJAX Check Official Source URL without reloading page
    var linkForm = document.getElementById('wsCheckSourceLinkForm');
    var linkBtn  = document.getElementById('wsCheckSourceLinkBtn');
    if (linkForm && linkBtn) {
        linkForm.addEventListener('submit', function (e) {
            e.preventDefault();
            var origHtml = linkBtn.innerHTML;
            linkBtn.disabled = true;
            linkBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status"></span>Memeriksa...';
            fetch(linkForm.action, {
                method: 'POST',
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(linkForm)
            })
            .then(function (r) { return r.json(); })
            .then(function (data) {
                if (data.csrf_hash) {
                    document.querySelectorAll('input[name="<?= csrf_token() ?>"]').forEach(function (el) {
                        el.value = data.csrf_hash;
                    });
                }
                var httpEl = document.getElementById('wsDetailHttpStatus');
                if (httpEl && data.status > 0) {
                    var okCode = data.status < 400;
                    httpEl.innerHTML = '<span class="badge ' + (okCode ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger') + ' ms-1">HTTP ' + data.status + '</span>';
                }
                var badgeEl = document.getElementById('wsDetailVerifBadge');
                if (badgeEl && data.verification_label) {
                    var cls = data.verification_status === 'verified' ? 'bg-success text-white' : (data.verification_status === 'broken_link' ? 'bg-danger text-white' : (data.verification_status === 'needs_review' ? 'bg-warning text-dark' : 'bg-secondary-subtle text-secondary'));
                    badgeEl.className = 'badge ' + cls;
                    badgeEl.innerHTML = '<i class="fas fa-shield-alt me-1"></i>' + data.verification_label;
                }
                var txtEl = document.getElementById('wsDetailVerifText');
                if (txtEl && data.verification_label) txtEl.textContent = data.verification_label;
                var resEl = document.getElementById('wsDetailLinkResult');
                if (resEl) {
                    resEl.className = 'mt-1 small fw-semibold ' + (data.ok ? 'text-success' : 'text-danger');
                    resEl.textContent = (data.ok ? 'Tautan aktif (HTTP ' + (data.status || 200) + ').' : (data.message || 'Gagal menjangkau tautan sumber resmi.'));
                }
            })
            .catch(function () {
                linkForm.submit();
            })
            .finally(function () {
                linkBtn.disabled = false;
                linkBtn.innerHTML = origHtml;
            });
        });
    }
    // 4. Interactive Guide Studio Modal (Create & Edit CRUD)
    var guideModalEl = document.getElementById('wsRegGuideModal');
    if (guideModalEl) {
        var gmTitle   = document.getElementById('wsRegGuideModalTitle');
        var gmId      = document.getElementById('wsRegGuideId');
        var gmPage    = document.getElementById('wsRegGuidePage');
        var gmOrder   = document.getElementById('wsRegGuideOrder');
        var gmSrc     = document.getElementById('wsRegGuideSource');
        var gmType    = document.getElementById('wsRegGuideType');
        var gmColor   = document.getElementById('wsRegGuideColor');
        var gmHeading = document.getElementById('wsRegGuideTitle');
        var gmNote    = document.getElementById('wsRegGuideNote');
        var gmUrl     = document.getElementById('wsRegGuideLinkUrl');
        var gmLabel   = document.getElementById('wsRegGuideLinkLabel');

        var openGuideModal = function (data) {
            data = data || {};
            if (gmTitle) gmTitle.textContent = data.id ? 'Edit Panduan Interaktif Resmi' : 'Tambah Panduan Interaktif Resmi';
            if (gmId) gmId.value = data.id ? String(data.id) : '';
            if (gmPage) gmPage.value = String(data.page_number || 1);
            if (gmOrder) gmOrder.value = String(data.sort_order != null ? data.sort_order : 0);
            if (gmSrc) gmSrc.value = data.source_mode || '<?= $hasConsPdfAdm && ! $hasMainPdfAdm ? 'consolidated' : 'main' ?>';
            if (gmType) gmType.value = data.item_type || 'bab';
            if (gmColor) gmColor.value = data.color_tag || 'navy';
            if (gmHeading) gmHeading.value = data.title || '';
            if (gmNote) gmNote.value = data.note || '';
            if (gmUrl) gmUrl.value = data.link_url || '';
            if (gmLabel) gmLabel.value = data.link_label || '';
            bootstrap.Modal.getOrCreateInstance(guideModalEl).show();
        };

        document.querySelectorAll('[data-ws-guide-add]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                openGuideModal({});
            });
        });

        document.addEventListener('click', function (ev) {
            var editBtn = ev.target && ev.target.closest ? ev.target.closest('[data-ws-guide-edit]') : null;
            if (!editBtn) return;
            try {
                var parsed = JSON.parse(editBtn.getAttribute('data-ws-guide-edit') || '{}');
                openGuideModal(parsed);
            } catch (err) {
                openGuideModal({});
            }
        });
    }
});
</script>

<?php if ($hasMainPdfAdm || $hasConsPdfAdm): ?>
    <?= view('landing/components/regulation_interactive_reader', [
        'regulation'          => $item,
        'hasMainPdf'          => $hasMainPdfAdm,
        'hasConsPdf'          => $hasConsPdfAdm,
        'mainPreviewUrl'      => $mainFileIdAdm > 0 ? site_url('file/' . $mainFileIdAdm) : '',
        'consPreviewUrl'      => ! empty($consolidatedFile['id']) ? site_url('file/' . (int) $consolidatedFile['id']) : '',
        'mainDownloadUrl'     => $mainFileIdAdm > 0 ? site_url('file/' . $mainFileIdAdm . '?download=1') : '',
        'consDownloadUrl'     => ! empty($consolidatedFile['id']) ? site_url('file/' . (int) $consolidatedFile['id'] . '?download=1') : '',
        'statusLabel'         => $legalLabels[$leg] ?? $leg,
        'context'             => 'admin',
        'isBookmarked'        => (bool) ($isBookmarked ?? false),
        'autoOpenInteractive' => (bool) ($autoOpenInteractive ?? false),
    ]) ?>
<?php endif; ?>

<?= $this->endSection() ?>
