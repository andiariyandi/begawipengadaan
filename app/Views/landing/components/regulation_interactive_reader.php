<?php
/**
 * Shared Component: DIREL PBJ Interactive Book Reader (Fullscreen Modal + Login Gate)
 *
 * Params:
 * - array $regulation
 * - bool $hasMainPdf
 * - bool $hasConsPdf
 * - string $mainPreviewUrl
 * - string $consPreviewUrl
 * - string $mainDownloadUrl
 * - string $consDownloadUrl
 * - string $statusLabel
 * - string $context ('landing' | 'workspace')
 * - bool $autoOpenInteractive (optional)
 */
$hasMainPdf = ! empty($hasMainPdf);
$hasConsPdf = ! empty($hasConsPdf);
if (! $hasMainPdf && ! $hasConsPdf) {
    return;
}

$rid             = (int) ($regulation['id'] ?? 0);
$slug            = (string) ($regulation['slug'] ?? $rid);
$docNumber       = (string) ($regulation['document_number'] ?? 'Dokumen Regulasi');
$docTitle        = (string) ($regulation['title'] ?? '-');
$catName         = (string) ($regulation['category_name'] ?? 'DIREL PBJ');
$statusLabel     = (string) ($statusLabel ?? 'Berlaku');
$context         = in_array((string) ($context ?? 'landing'), ['workspace', 'admin'], true) ? (string) $context : 'landing';
$userId          = (int) (session()->get('user_id') ?: 0);
$isLoggedIn      = (session()->get('isLoggedIn') === true) && $userId > 0;
$canManagePublic = $isLoggedIn && \App\Services\Regulation\RegulationReaderService::canManagePublicNotes();
$defaultSource   = $hasMainPdf ? 'main' : 'consolidated';

$pdfSources = [];
$dlUrls     = [];
if ($hasMainPdf && ! empty($mainPreviewUrl)) {
    $pdfSources['main'] = $mainPreviewUrl;
    $dlUrls['main']     = $mainDownloadUrl ?? $mainPreviewUrl;
}
if ($hasConsPdf && ! empty($consPreviewUrl)) {
    $pdfSources['consolidated'] = $consPreviewUrl;
    $dlUrls['consolidated']     = $consDownloadUrl ?? $consPreviewUrl;
}

if ($context === 'admin') {
    $endpoints = [
        'state'            => site_url('workspace/admin/regulasi/' . $rid . '/reader/state'),
        'save_note'        => site_url('workspace/admin/regulasi/' . $rid . '/reader/notes'),
        'delete_note_base' => site_url('workspace/admin/regulasi/' . $rid . '/reader/notes/__ID__/hapus'),
        'progress'         => site_url('workspace/admin/regulasi/' . $rid . '/reader/progress'),
        'catalog'          => site_url('workspace/admin/regulasi/reader/catalog'),
        'bookmark_toggle'  => route_to('public.bookmark.toggle'),
        'login_gate'       => route_to('dashboard.auth.login'),
    ];
} elseif ($context === 'workspace') {
    $endpoints = [
        'state'            => site_url('workspace/regulasi/' . $rid . '/reader/state'),
        'save_note'        => site_url('workspace/regulasi/' . $rid . '/reader/notes'),
        'delete_note_base' => site_url('workspace/regulasi/' . $rid . '/reader/notes/__ID__/hapus'),
        'progress'         => site_url('workspace/regulasi/' . $rid . '/reader/progress'),
        'catalog'          => site_url('workspace/regulasi/reader/catalog'),
        'bookmark_toggle'  => route_to('public.bookmark.toggle'),
        'login_gate'       => route_to('dashboard.auth.login'),
    ];
} else {
    $endpoints = [
        'state'            => site_url('regulasi/' . $slug . '/reader/state'),
        'save_note'        => site_url('regulasi/' . $slug . '/reader/notes'),
        'delete_note_base' => site_url('regulasi/' . $slug . '/reader/notes/__ID__/hapus'),
        'progress'         => site_url('regulasi/' . $slug . '/reader/progress'),
        'catalog'          => site_url('regulasi/reader/catalog'),
        'bookmark_toggle'  => route_to('public.bookmark.toggle'),
        'login_gate'       => site_url('regulasi/' . $slug . '/mode-interaktif'),
    ];
}

$readerConfig = [
    'context'           => $context,
    'user_id'           => $userId,
    'regulation_id'     => $rid,
    'slug'              => $slug,
    'doc_number'        => $docNumber,
    'title'             => $docTitle,
    'category'          => $catName,
    'status_label'      => $statusLabel,
    'is_logged_in'      => $isLoggedIn,
    'can_manage_public' => $canManagePublic,
    'is_bookmarked'     => ! empty($isBookmarked),
    'default_source'    => $defaultSource,
    'pdf_sources'       => $pdfSources,
    'download_urls'     => $dlUrls,
    'endpoints'         => $endpoints,
    'auto_open'         => ! empty($autoOpenInteractive),
    'csrf'              => [
        'name' => csrf_token(),
        'hash' => csrf_hash(),
    ],
    'pdfjs_url'         => base_url('assets/main/inc/pdfjs/pdf.min.js'),
    'pdfjs_worker_url'  => base_url('assets/main/inc/pdfjs/pdf.worker.min.js'),
    'pdfjs_css_url'     => base_url('assets/main/inc/pdfjs/pdf_viewer.css'),
    'pdfjs_fallback'    => [
        'js'     => 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js',
        'worker' => 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js',
        'css'    => 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf_viewer.min.css',
    ],
];
?>
<link rel="stylesheet" href="<?= base_url('assets/main/css/landing/regulation-interactive-reader.css') ?>?v=<?= file_exists(FCPATH . 'assets/main/css/landing/regulation-interactive-reader.css') ? filemtime(FCPATH . 'assets/main/css/landing/regulation-interactive-reader.css') : '1.0' ?>" />

<!-- Modal Syarat Login untuk Mode Baca Interaktif (Landing Guest) -->
<div class="modal fade" id="regInteractiveLoginModal" tabindex="-1" aria-labelledby="regInteractiveLoginLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered lp-cmodal-dialog">
        <div class="modal-content lp-cmodal__content border-0 shadow-lg">
            <div class="lp-cmodal__bar lp-cmodal__bar--primary"></div>
            <div class="modal-header border-0 text-white p-3 px-4" style="background: linear-gradient(135deg, #052244 0%, #0c5aa6 100%);">
                <div class="d-flex align-items-center gap-2">
                    <i class="fas fa-book-reader text-warning fs-5"></i>
                    <h5 class="modal-title fw-bold text-white mb-0" id="regInteractiveLoginLabel">Mode Baca Interaktif DIREL PBJ</h5>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4 bg-white">
                <div class="p-3 rounded-3 bg-primary-subtle border border-primary-subtle mb-3">
                    <div class="fw-bold text-navy mb-1"><i class="fas fa-lock me-1 text-primary"></i>Masuk Akun Diperlukan</div>
                    <p class="small text-dark mb-0">
                        Mode Baca Interaktif menyediakan ruang baca layar penuh pribadi yang dapat menyimpan <strong>bookmark halaman PDF</strong>, <strong>catatan telaah aktif</strong>, serta menelusuri <strong>panduan Bab/Pasal &amp; hyperlink resmi</strong> yang tersinkronisasi langsung dengan akun Anda.
                    </p>
                </div>
                <ul class="list-unstyled small text-secondary d-grid gap-2 mb-0">
                    <li><i class="fas fa-check-circle text-success me-2"></i>Tandai halaman penting &amp; lompat langsung dengan 1 klik</li>
                    <li><i class="fas fa-check-circle text-success me-2"></i>Catat telaah per pasal + tautkan hyperlink referensi pribadi</li>
                    <li><i class="fas fa-check-circle text-success me-2"></i>Lanjutkan otomatis di halaman terakhir yang Anda baca</li>
                </ul>
            </div>
            <div class="modal-footer bg-light border-top p-3 px-4 d-flex flex-wrap justify-content-between gap-2">
                <button type="button" class="btn btn-light border rounded-3 fw-semibold" data-bs-dismiss="modal" style="min-height: 44px;">Nanti Saja</button>
                <a href="<?= esc($endpoints['login_gate'], 'attr') ?>" class="btn btn-primary rounded-3 fw-semibold px-4 d-inline-flex align-items-center gap-2" style="min-height: 44px;">
                    <i class="fas fa-sign-in-alt"></i> Masuk &amp; Buka Mode Interaktif
                </a>
            </div>
        </div>
    </div>
</div>

<!-- Fullscreen DIREL PBJ Interactive Book Reader -->
<div id="regInteractiveReader"
     class="rr-overlay"
     data-rr-theme="paper"
     data-bs-theme="light"
     role="dialog"
     aria-modal="true"
     aria-hidden="true"
     tabindex="-1"
     aria-label="Ruang Baca Interaktif <?= esc($docNumber, 'attr') ?>"
     data-reader-config="<?= esc(json_encode($readerConfig, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP), 'attr') ?>">

    <button type="button" class="rr-zen-restore" data-rr-action="toggle-zen" title="Keluar dari Mode Fokus" aria-label="Keluar dari Mode Fokus">
        <i class="fas fa-compress-alt"></i> Tampilkan Kontrol
    </button>

    <!-- Top Glass Control Bar -->
    <header class="rr-topbar">
        <div class="rr-top-left">
            <button type="button" class="rr-icon-btn" id="rrSidebarToggleBtn" data-rr-action="toggle-sidebar" aria-expanded="true" title="Buka / Tutup Panel Bookmark &amp; Catatan" aria-label="Panel Kiri Bookmark dan Catatan">
                <i class="fas fa-columns"></i>
            </button>
            <div class="rr-doc-meta">
                <div class="rr-doc-num" id="rrDocNum"><?= esc($docNumber) ?></div>
                <div class="rr-doc-sub">
                    <span id="rrDocCategory"><?= esc($catName) ?></span> &middot;
                    <span id="rrTopPageBadge" aria-live="polite">Hal. 1 / -</span>
                    <span id="rrReadPctBadge" class="badge bg-primary-subtle text-primary ms-1" style="font-size: 10px;">0%</span>
                    <span id="rrTopSectionPill" class="rr-top-sec-pill d-none" role="button" tabindex="0" title="Lihat posisi Bab/Pasal aktif"></span>
                    <span id="rrSessionTimer" class="d-none d-md-inline ms-1" title="Durasi sesi baca"><i class="far fa-clock me-1"></i>00:00</span>
                </div>
            </div>
        </div>

        <div class="rr-top-center">
            <div class="rr-search-box" role="search">
                <button type="button" class="rr-search-mini" data-rr-action="search-go" title="Cari sekarang" aria-label="Cari teks dalam PDF"><i class="fas fa-search"></i></button>
                <input type="search" id="rrPdfSearchInput" placeholder="Cari kata / pasal dalam PDF..." aria-label="Cari dalam PDF">
                <span id="rrPdfSearchCount" class="rr-search-count" aria-live="polite"></span>
                <button type="button" class="rr-search-mini" data-rr-action="search-prev" title="Temuan Sebelumnya" aria-label="Temuan Sebelumnya"><i class="fas fa-chevron-up"></i></button>
                <button type="button" class="rr-search-mini" data-rr-action="search-next" title="Temuan Berikutnya" aria-label="Temuan Berikutnya"><i class="fas fa-chevron-down"></i></button>
            </div>
        </div>

        <div class="rr-top-right">
            <div class="rr-seg d-none <?= ($hasMainPdf && $hasConsPdf) ? 'd-lg-inline-flex' : '' ?>" id="rrSourceSegGroup" role="group" aria-label="Sumber Naskah">
                <button type="button" class="<?= $defaultSource === 'main' ? 'is-active' : '' ?>" aria-pressed="<?= $defaultSource === 'main' ? 'true' : 'false' ?>" data-rr-source="main">Asli</button>
                <button type="button" class="<?= $defaultSource === 'consolidated' ? 'is-active' : '' ?>" aria-pressed="<?= $defaultSource === 'consolidated' ? 'true' : 'false' ?>" data-rr-source="consolidated">Konsolidasi</button>
            </div>

            <div class="rr-seg d-none d-md-inline-flex" role="group" aria-label="Mode Tampilan Halaman">
                <button type="button" aria-pressed="false" data-rr-viewmode="scroll" title="Mode Scroll (1 Halaman Mengalir)"><i class="fas fa-arrows-alt-v"></i> Scroll</button>
                <button type="button" class="is-active" aria-pressed="true" data-rr-viewmode="single" title="Mode Swipe (1 Halaman)"><i class="far fa-file"></i> 1 Hal</button>
                <button type="button" aria-pressed="false" data-rr-viewmode="spread" title="Mode Swipe 2 Halaman (Booklike)"><i class="fas fa-book-open"></i> Buku</button>
            </div>

            <div class="d-none d-sm-inline-flex align-items-center gap-1" role="group" aria-label="Mode Zoom Halaman dan Zoom View">
                <button type="button" class="rr-pill-btn" id="rrZoomModePageBtn" data-rr-action="fit-page" aria-pressed="false" title="Zoom Page: Tampilkan utuh 1 atau 2 halaman dalam layar"><i class="fas fa-compress-arrows-alt"></i> <span class="d-none d-xl-inline">Full Hal</span></button>
                <button type="button" class="rr-pill-btn is-active" id="rrZoomModeWidthBtn" data-rr-action="fit-width" aria-pressed="true" title="Zoom View: Pas lebar layar"><i class="fas fa-arrows-alt-h"></i> <span class="d-none d-xl-inline">Lebar</span></button>
                <button type="button" class="rr-icon-btn" data-rr-action="zoom-out" title="Perkecil Zoom View" aria-label="Perkecil tampilan PDF"><i class="fas fa-search-minus"></i></button>
                <button type="button" class="rr-pill-btn" data-rr-action="zoom-cycle" title="Klik untuk ubah preset Zoom View (75% - 150%)" id="rrZoomLabel" aria-label="Persentase Zoom View">100%</button>
                <button type="button" class="rr-icon-btn" data-rr-action="zoom-in" title="Perbesar Zoom View" aria-label="Perbesar tampilan PDF"><i class="fas fa-search-plus"></i></button>
                <button type="button" class="rr-icon-btn d-none d-md-inline-flex" data-rr-action="rotate" title="Putar 90°" aria-label="Putar halaman 90 derajat"><i class="fas fa-redo"></i></button>
            </div>

            <div class="rr-seg d-none d-sm-inline-flex" role="group" aria-label="Tema Ruang Baca">
                <button type="button" class="is-active" aria-pressed="true" data-rr-theme-btn="paper" title="Tema Terang">Terang</button>
                <button type="button" aria-pressed="false" data-rr-theme-btn="sepia" title="Tema Sepia Nyaman">Sepia</button>
                <button type="button" aria-pressed="false" data-rr-theme-btn="dark" title="Tema Gelap">Malam</button>
            </div>
            <button type="button" class="rr-icon-btn d-sm-none" data-rr-action="cycle-theme" title="Ganti Tema Baca (Terang / Sepia / Malam)" aria-label="Ganti Tema Baca">
                <i class="fas fa-adjust"></i>
            </button>

            <button type="button" class="rr-icon-btn d-none d-md-inline-flex" data-rr-action="copy-page-link" title="Salin Tautan Halaman Ini" aria-label="Salin Tautan Halaman Ini">
                <i class="fas fa-link"></i>
            </button>
            <button type="button" class="rr-icon-btn d-none d-lg-inline-flex" data-rr-action="print" title="Cetak Halaman PDF" aria-label="Cetak Halaman PDF">
                <i class="fas fa-print"></i>
            </button>
            <button type="button" class="rr-icon-btn d-none d-lg-inline-flex" id="rrZenToggleBtn" data-rr-action="toggle-zen" aria-pressed="false" title="Mode Fokus (Zen Reading)" aria-label="Mode Fokus Zen Reading">
                <i class="fas fa-eye-slash"></i>
            </button>
            <button type="button" class="rr-icon-btn d-none d-md-inline-flex" id="rrRulerToggleBtn" data-rr-action="toggle-ruler" aria-pressed="false" title="Garis Pandu Baca Fokus (R)" aria-label="Garis Pandu Baca Fokus">
                <i class="fas fa-ruler-horizontal"></i>
            </button>
            <button type="button" class="rr-icon-btn d-none d-lg-inline-flex" id="rrFullscreenBtn" data-rr-action="fullscreen" aria-pressed="false" title="Layar Penuh Browser" aria-label="Layar Penuh Browser">
                <i class="fas fa-expand"></i>
            </button>
            <button type="button" class="rr-pill-btn d-none d-md-inline-flex" data-rr-action="study-summary" title="Ringkasan &amp; Matriks Catatan Belajar" aria-label="Buka Ringkasan Belajar Regulasi">
                <i class="fas fa-graduation-cap text-primary"></i> <span class="d-none d-xl-inline">Ringkasan</span>
            </button>
            <button type="button" class="rr-icon-btn d-none d-lg-inline-flex" data-rr-action="shortcuts" title="Pintasan Keyboard (?)" aria-label="Pintasan Keyboard">
                <i class="far fa-keyboard"></i>
            </button>
            <a href="<?= esc($dlUrls[$defaultSource] ?? '#', 'attr') ?>" id="rrTopDownloadBtn" rel="nofollow" class="rr-icon-btn" title="Unduh Berkas PDF" aria-label="Unduh Berkas PDF">
                <i class="fas fa-download"></i>
            </a>
            <button type="button" class="rr-pill-btn rr-pill-btn--danger" data-rr-action="close" title="Tutup Ruang Baca (Esc)" aria-label="Tutup Ruang Baca Interaktif">
                <i class="fas fa-times"></i> <span class="d-none d-sm-inline">Tutup</span>
            </button>
        </div>
    </header>

    <div class="rr-progress-track" id="rrProgressTrack" role="slider" tabindex="0" aria-label="Lini masa halaman regulasi" aria-valuemin="1" aria-valuemax="1" aria-valuenow="1">
        <div class="rr-progress-fill" id="rrProgressFill"></div>
        <div class="rr-progress-tip d-none" id="rrProgressTooltip">Hal. 1</div>
    </div>

    <div class="rr-body">
        <div class="rr-mob-backdrop" id="rrMobBackdrop"></div>

        <!-- Left Interactive Panel: Judul, Bookmark Halaman & Catatan Aktif -->
        <aside class="rr-sidebar" id="rrSidebar" aria-label="Panel Navigasi, Bookmark & Catatan">
            <!-- Mobile Sheet Handle & Quick Controls (< 992px) -->
            <div class="rr-mob-sheet-bar d-lg-none">
                <span class="rr-mob-sheet-handle" aria-hidden="true"></span>
                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 w-100">
                    <span class="small fw-bold text-uppercase" style="letter-spacing: 0.04em;">Panel Bookmark &amp; Catatan</span>
                    <div class="d-flex flex-wrap align-items-center gap-1">
                        <?php if ($hasMainPdf && $hasConsPdf): ?>
                            <div class="rr-seg" role="group" aria-label="Sumber Naskah Mobile">
                                <button type="button" class="<?= $defaultSource === 'main' ? 'is-active' : '' ?>" data-rr-source="main">Asli</button>
                                <button type="button" class="<?= $defaultSource === 'consolidated' ? 'is-active' : '' ?>" data-rr-source="consolidated">Konsol.</button>
                            </div>
                        <?php endif; ?>
                        <div class="rr-seg" role="group" aria-label="Mode Baca Mobile">
                            <button type="button" aria-pressed="false" data-rr-viewmode="scroll" title="Scroll 1 Hal">Scroll</button>
                            <button type="button" class="is-active" aria-pressed="true" data-rr-viewmode="single" title="Swipe 1 Hal">1 Hal</button>
                            <button type="button" aria-pressed="false" data-rr-viewmode="spread" title="Swipe 2 Hal Buku">Buku</button>
                        </div>
                        <button type="button" class="rr-pill-btn" data-rr-action="fit-page" data-rr-mob-fitpage="1" title="Zoom Page: Full 1 atau 2 halaman">Full Hal</button>
                        <button type="button" class="rr-icon-btn" data-rr-action="copy-page-link" title="Salin Tautan Halaman Ini" aria-label="Salin Tautan Halaman Ini"><i class="fas fa-link"></i></button>
                        <button type="button" class="rr-icon-btn d-sm-none" data-rr-action="zoom-out" title="Perkecil" aria-label="Perkecil PDF"><i class="fas fa-search-minus"></i></button>
                        <button type="button" class="rr-pill-btn d-sm-none" data-rr-action="fit-width" id="rrMobZoomLabel" title="Zoom View: Pas Lebar" aria-label="Atur skala pas lebar layar" style="min-width: 48px;">100%</button>
                        <button type="button" class="rr-icon-btn d-sm-none" data-rr-action="zoom-in" title="Perbesar" aria-label="Perbesar PDF"><i class="fas fa-search-plus"></i></button>
                        <button type="button" class="rr-icon-btn" data-rr-action="mob-sidebar" title="Tutup Panel" aria-label="Tutup Panel Catatan"><i class="fas fa-times"></i></button>
                    </div>
                </div>
            </div>
            <div class="rr-side-head">
                <div class="rr-side-quick-actions">
                    <button type="button" class="rr-cta-sm rr-cta-sm--primary flex-grow-1" id="rrQuickNoteBtn" title="Tambah catatan pada halaman aktif (N)">
                        <i class="fas fa-pen"></i> + Catat
                    </button>
                    <button type="button" class="rr-cta-sm rr-cta-sm--icon" id="rrQuickBookmarkBtn" title="Tandai halaman aktif 1-klik (B)" aria-label="Tandai halaman aktif">
                        <i class="far fa-bookmark"></i>
                    </button>
                    <button type="button" class="rr-cta-sm rr-cta-sm--icon" id="rrSyncDocBookmarkBtn" title="Simpan regulasi ke Bookmark Akun" aria-label="Simpan regulasi">
                        <i class="fas fa-star"></i>
                    </button>
                    <button type="button" class="rr-cta-sm rr-cta-sm--icon" data-rr-action="copy-notes" title="Salin Semua Catatan" aria-label="Salin seluruh catatan">
                        <i class="far fa-copy"></i>
                    </button>
                    <button type="button" class="rr-cta-sm rr-cta-sm--icon" data-rr-action="export-notes" title="Unduh Buku Catatan (.md)" aria-label="Unduh catatan Markdown">
                        <i class="fas fa-file-export"></i>
                    </button>
                </div>
            </div>

            <!-- Inline Form Penanda / Catatan / Bab / Hyperlink -->
            <div class="rr-composer" id="rrComposer">
                <div class="d-flex align-items-center justify-content-between pb-2 mb-2 border-bottom">
                    <span class="small fw-bold text-uppercase" id="rrCompHeading" style="letter-spacing: 0.04em;">Tambah Penanda / Catatan</span>
                    <button type="button" class="btn btn-sm btn-light border py-0 px-2" id="rrCompCloseX" aria-label="Tutup form" title="Tutup form"><i class="fas fa-times"></i></button>
                </div>
                <form id="rrComposerForm">
                    <input type="hidden" id="rrCompId" value="">
                    <div class="row g-2 mb-2 align-items-end">
                        <div class="col-5">
                            <label for="rrCompPage">Halaman <button type="button" class="btn btn-link p-0 ms-1 small text-decoration-none" id="rrCompSyncActivePage" style="font-size: 10.5px;">(Hal. Aktif)</button></label>
                            <input type="number" id="rrCompPage" class="form-control form-control-sm" min="1" max="99999" required value="1">
                        </div>
                        <div class="col-7">
                            <label for="rrCompSource">Naskah</label>
                            <select id="rrCompSource" class="form-select form-select-sm">
                                <?php if ($hasMainPdf): ?><option value="main">Naskah Resmi</option><?php endif; ?>
                                <?php if ($hasConsPdf): ?><option value="consolidated">Salinan Konsolidasi</option><?php endif; ?>
                            </select>
                        </div>
                    </div>
                    <div class="d-flex flex-wrap gap-1 mb-2" id="rrCompQuickPresets">
                        <button type="button" class="badge bg-light text-dark border text-decoration-none" data-rr-preset="Pasal ">+ Pasal</button>
                        <button type="button" class="badge bg-light text-dark border text-decoration-none" data-rr-preset="BAB ">+ BAB</button>
                        <button type="button" class="badge bg-light text-dark border text-decoration-none" data-rr-preset="Ketentuan Wajib: ">+ Kewajiban</button>
                        <button type="button" class="badge bg-light text-dark border text-decoration-none" data-rr-preset="Pengecualian: ">+ Pengecualian</button>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-7">
                            <label for="rrCompType">Jenis Penanda</label>
                            <select id="rrCompType" class="form-select form-select-sm">
                                <?php foreach (\App\Services\Regulation\RegulationReaderService::ANNOTATION_TYPES as $tk => $tl): ?>
                                    <option value="<?= esc($tk, 'attr') ?>"><?= esc($tl) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-5">
                            <label for="rrCompColor">Warna Tag</label>
                            <select id="rrCompColor" class="form-select form-select-sm d-none">
                                <?php foreach (\App\Services\Regulation\RegulationReaderService::COLOR_TAGS as $ck => $cl): ?>
                                    <option value="<?= esc($ck, 'attr') ?>"><?= esc($cl) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <div class="rr-color-swatches" id="rrCompColorSwatches" role="radiogroup" aria-label="Pilih warna tag catatan">
                                <?php foreach (\App\Services\Regulation\RegulationReaderService::COLOR_TAGS as $ck => $cl): ?>
                                    <button type="button" class="rr-swatch<?= $ck === 'navy' ? ' is-active' : '' ?>" data-rr-swatch="<?= esc($ck, 'attr') ?>" data-color="<?= esc($ck, 'attr') ?>" title="<?= esc($cl, 'attr') ?>" aria-label="<?= esc($cl, 'attr') ?>" aria-checked="<?= $ck === 'navy' ? 'true' : 'false' ?>"></button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="mb-2">
                        <label for="rrCompTitle">Judul Penanda / Bab / Pasal <span class="text-danger">*</span></label>
                        <input type="text" id="rrCompTitle" class="form-control form-control-sm" maxlength="180" required placeholder="Mis. Pasal 38 - Pemilihan Penyedia">
                    </div>
                    <div class="mb-2">
                        <label for="rrCompNote">Catatan / Ringkasan</label>
                        <textarea id="rrCompNote" rows="2" class="form-control form-control-sm" maxlength="4000" placeholder="Catat poin penting, interpretasi, atau rujukan pasal..."></textarea>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col-7">
                            <label for="rrCompLinkUrl">Hyperlink Rujukan (Opsional)</label>
                            <input type="text" id="rrCompLinkUrl" class="form-control form-control-sm" maxlength="1000" placeholder="https://... atau /regulasi/...">
                        </div>
                        <div class="col-5">
                            <label for="rrCompLinkLabel">Label Link</label>
                            <input type="text" id="rrCompLinkLabel" class="form-control form-control-sm" maxlength="120" placeholder="Buka Rujukan">
                        </div>
                    </div>
                    <div class="mb-2 p-2 px-3 rounded-3 border bg-success-subtle d-none" id="rrCompScopeWrap">
                        <div class="form-check form-switch mb-1">
                            <input class="form-check-input ms-0 me-2" type="checkbox" id="rrCompScopePublic" value="1">
                            <label class="form-check-label small fw-bold text-success-emphasis mb-0" for="rrCompScopePublic">
                                Publikasikan sebagai Info Bawaan Resmi (Tampil ke seluruh user, tidak bisa dihapus user)
                            </label>
                        </div>
                        <div class="d-flex align-items-center justify-content-between gap-2 pt-1 border-top border-success-subtle">
                            <label for="rrCompOrder" class="small text-success-emphasis mb-0">Urutan tampil resmi (opsional)</label>
                            <input type="number" id="rrCompOrder" class="form-control form-control-sm" min="0" max="9999" value="0" style="width: 82px;">
                        </div>
                    </div>
                    <div id="rrCompError" class="alert alert-danger py-1 px-2 small mb-2 d-none" role="alert"></div>
                    <div class="d-flex justify-content-end gap-2">
                        <button type="button" class="btn btn-sm btn-light border rounded-3" id="rrCompCancelBtn">Batal</button>
                        <button type="submit" class="btn btn-sm btn-primary rounded-3 fw-semibold" id="rrCompSubmitBtn">Simpan ke Halaman Ini</button>
                    </div>
                </form>
            </div>

            <!-- Sidebar Tabs -->
            <div class="rr-side-tabs" role="tablist">
                <button type="button" class="rr-side-tab is-active" id="rrTabBtnNotes" role="tab" aria-selected="true" aria-controls="rrAnnotationsList" data-rr-sidetab="notes">
                    <i class="fas fa-highlighter"></i> Catatan <span class="rr-tab-badge" id="rrTabNotesCount">0</span>
                </button>
                <button type="button" class="rr-side-tab" id="rrTabBtnToc" role="tab" aria-selected="false" aria-controls="rrTocList" data-rr-sidetab="toc">
                    <i class="fas fa-list-ul"></i> Bab &amp; Pasal <span class="rr-tab-badge" id="rrTabBabCount">0</span>
                </button>
                <button type="button" class="rr-side-tab" id="rrTabBtnThumbs" role="tab" aria-selected="false" aria-controls="rrThumbGrid" data-rr-sidetab="thumbs">
                    <i class="fas fa-th-large"></i> Halaman
                </button>
            </div>

            <!-- Compact Search & Filter Bar (Notes) -->
            <div class="rr-side-filterbar" data-rr-sidepane="notes">
                <input type="search" id="rrSideFilterInput" class="form-control form-control-sm flex-grow-1" placeholder="Cari catatan / kutipan..." aria-label="Cari catatan atau bookmark">
                <button type="button" class="btn btn-sm btn-light border text-nowrap px-2" aria-pressed="false" data-rr-filter="current" title="Tampilkan hanya catatan halaman yang sedang dibuka">Hal. Ini</button>
                <button type="button" class="btn btn-sm btn-outline-secondary px-2" id="rrToggleFilterDrawerBtn" data-rr-action="toggle-filter-drawer" aria-expanded="false" aria-controls="rrSideTypeChips" title="Filter jenis &amp; warna stabilo">
                    <i class="fas fa-sliders-h"></i>
                </button>
                <button type="button" class="btn btn-sm btn-outline-secondary px-2" id="rrSideSortBtn" data-rr-action="toggle-sort" title="Urutkan: Halaman" aria-label="Ubah urutan catatan">
                    <i class="fas fa-sort-numeric-down"></i>
                </button>
            </div>
            <div class="rr-type-chips d-none" id="rrSideTypeChips" data-rr-sidepane="notes" role="group" aria-label="Filter jenis dan warna penanda">
                <button type="button" class="rr-type-chip is-active" data-rr-typefilter="all">Semua</button>
                <button type="button" class="rr-type-chip" data-rr-typefilter="official">Resmi</button>
                <button type="button" class="rr-type-chip" data-rr-typefilter="note">Catatan</button>
                <button type="button" class="rr-type-chip" data-rr-typefilter="bookmark">Bookmark</button>
                <button type="button" class="rr-type-chip" data-rr-typefilter="hyperlink">Link</button>
                <span class="rr-chip-divider" aria-hidden="true"></span>
                <button type="button" class="rr-swatch rr-swatch--mini is-active" data-rr-colorfilter="all" data-color="all" title="Semua warna"></button>
                <?php foreach (\App\Services\Regulation\RegulationReaderService::COLOR_TAGS as $ck => $cl): ?>
                    <button type="button" class="rr-swatch rr-swatch--mini" data-rr-colorfilter="<?= esc($ck, 'attr') ?>" data-color="<?= esc($ck, 'attr') ?>" title="Filter: <?= esc($cl, 'attr') ?>"></button>
                <?php endforeach; ?>
            </div>

            <!-- Sub-filter bar (TOC) -->
            <div class="rr-side-filterbar d-none" data-rr-sidepane="toc">
                <input type="search" id="rrTocFilterInput" class="form-control form-control-sm" placeholder="Cari Bab / Pasal di Daftar Isi..." aria-label="Cari Bab atau Pasal di Daftar Isi">
                <button type="button" id="rrTocAddBtn" class="btn btn-sm btn-primary text-nowrap fw-semibold <?= $canManagePublic ? '' : 'd-none' ?>" data-rr-action="toc-add" title="Tambah Penanda Bab / Pasal Resmi Baru">
                    <i class="fas fa-plus"></i> Bab/Pasal
                </button>
            </div>

            <!-- Scrollable Content Panes -->
            <div class="rr-side-scroll" id="rrSideScroll">
                <div id="rrAnnotationsList" role="tabpanel" aria-labelledby="rrTabBtnNotes" data-rr-sidepane="notes"></div>
                <div id="rrTocList" role="tabpanel" aria-labelledby="rrTabBtnToc" data-rr-sidepane="toc" class="d-none"></div>
                <div id="rrThumbGrid" role="tabpanel" aria-labelledby="rrTabBtnThumbs" data-rr-sidepane="thumbs" class="rr-thumb-grid d-none"></div>
            </div>
        </aside>

        <!-- Right Stage: PDF.js Interactive Book Canvas -->
        <main class="rr-stage">
            <div class="rr-reading-ruler d-none" id="rrReadingRuler" aria-hidden="true"></div>
            <button type="button" class="rr-side-nav rr-side-nav--prev" data-rr-action="prev" title="Halaman Sebelumnya (←)" aria-label="Halaman Sebelumnya">
                <i class="fas fa-chevron-left"></i>
            </button>
            <button type="button" class="rr-side-nav rr-side-nav--next" data-rr-action="next" title="Halaman Berikutnya (→)" aria-label="Halaman Berikutnya">
                <i class="fas fa-chevron-right"></i>
            </button>

            <div class="rr-viewport" id="rrViewport">
                <div class="rr-loader" id="rrLoader">
                    <div id="rrLoaderSpinner">
                        <div class="spinner-border text-primary mb-2" role="status"></div>
                        <div class="small fw-bold">Menyiapkan Ruang Baca Interaktif DIREL PBJ...</div>
                        <div class="small text-muted">Memuat berkas PDF &amp; penanda halaman Anda.</div>
                    </div>
                    <div id="rrLoaderError" class="d-none">
                        <div class="text-danger fw-bold mb-2"><i class="fas fa-exclamation-triangle me-1"></i>Gagal Memuat Dokumen PDF</div>
                        <div class="small text-muted mb-3" id="rrLoaderErrorMsg"></div>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <button type="button" class="btn btn-sm btn-primary rounded-3 fw-semibold" id="rrRetryPdfBtn"><i class="fas fa-redo me-1"></i>Coba Lagi</button>
                            <a href="<?= esc($dlUrls[$defaultSource] ?? '#', 'attr') ?>" id="rrFallbackDlBtn" rel="nofollow" class="btn btn-sm btn-outline-secondary rounded-3 fw-semibold"><i class="fas fa-download me-1"></i>Unduh PDF</a>
                        </div>
                    </div>
                </div>
                <div class="rr-spread" id="rrSpread"></div>
            </div>

            <!-- Floating Text Selection Study Action Bar (Multi-Warna Stabilo 1-klik, Catat, Cari Istilah, Salin) -->
            <div class="rr-quote-bar d-none" id="rrSelectionQuoteBar" role="toolbar" aria-label="Alat stabilo dan kutipan teks">
                <div class="d-inline-flex align-items-center gap-1 px-1" aria-label="Stabilo Cepat">
                    <span class="small text-white-50 d-none d-sm-inline" style="font-size: 11px;"><i class="fas fa-highlighter text-warning me-1"></i>Stabilo:</span>
                    <button type="button" class="rr-swatch rr-swatch--quote" data-rr-ql-color="amber" data-color="amber" title="Stabilo Kuning (Penting)" aria-label="Stabilo Kuning Penting"></button>
                    <button type="button" class="rr-swatch rr-swatch--quote" data-rr-ql-color="emerald" data-color="emerald" title="Stabilo Hijau (Berlaku)" aria-label="Stabilo Hijau Berlaku"></button>
                    <button type="button" class="rr-swatch rr-swatch--quote" data-rr-ql-color="rose" data-color="rose" title="Stabilo Merah (Kritis)" aria-label="Stabilo Merah Kritis"></button>
                    <button type="button" class="rr-swatch rr-swatch--quote" data-rr-ql-color="indigo" data-color="indigo" title="Stabilo Ungu (Kajian)" aria-label="Stabilo Ungu Kajian"></button>
                </div>
                <span class="rr-quote-sep" aria-hidden="true"></span>
                <button type="button" class="rr-quote-bar__btn" id="rrSelectionQuoteBtn" title="Buka form catatan dengan teks kutipan">
                    <i class="fas fa-pen text-info"></i> + Catat
                </button>
                <button type="button" class="rr-quote-bar__btn" id="rrSelectionSearchBtn" title="Cari istilah ini di seluruh regulasi">
                    <i class="fas fa-search text-warning"></i> <span class="d-none d-sm-inline">Cari</span>
                </button>
                <button type="button" class="rr-quote-bar__btn" id="rrSelectionPinBtn" title="Sematkan kutipan ini di sudut layar agar tetap terlihat saat pindah halaman/tab">
                    <i class="fas fa-thumbtack text-success"></i> <span class="d-none d-sm-inline">Pin</span>
                </button>
                <button type="button" class="rr-quote-bar__btn" id="rrSelectionCopyBtn" title="Salin kutipan + sitasi halaman &amp; pasal">
                    <i class="far fa-copy"></i> <span class="d-none d-sm-inline">Salin</span>
                </button>
            </div>

            <!-- Rich Study Summary / Matrix Digest Overlay -->
            <div class="rr-study-modal d-none" id="rrStudyModal" role="dialog" aria-modal="true" aria-label="Ringkasan dan Matriks Belajar Regulasi">
                <div class="rr-study-modal__card">
                    <div class="rr-study-modal__head">
                        <div>
                            <div class="small text-uppercase fw-bold text-primary" style="letter-spacing: 0.05em;">DIREL PBJ Study Workspace</div>
                            <h6 class="fw-bold mb-0"><span id="rrStudyDocNum"><?= esc($docNumber) ?></span> &mdash; Ringkasan &amp; Matriks Belajar</h6>
                        </div>
                        <button type="button" class="btn-close" id="rrStudyCloseBtn" aria-label="Tutup ringkasan belajar"></button>
                    </div>
                    <div class="rr-study-modal__body" id="rrStudyModalBody"></div>
                    <div class="rr-study-modal__foot">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-3" data-rr-action="copy-notes"><i class="far fa-copy me-1"></i>Salin Ringkasan</button>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-3" data-rr-action="export-notes"><i class="fas fa-file-export me-1"></i>Unduh .md</button>
                        <button type="button" class="btn btn-sm btn-primary rounded-3 ms-auto" id="rrStudyCloseBtn2">Lanjut Membaca</button>
                    </div>
                </div>
            </div>

            <!-- Pinned Floating Pasal / Kutipan Reference Card -->
            <div class="rr-ref-pin d-none" id="rrRefPinCard" role="region" aria-label="Rujukan Pasal Disematkan">
                <div class="rr-ref-pin__head">
                    <span class="fw-bold text-primary text-truncate" id="rrRefPinLabel"><i class="fas fa-thumbtack me-1"></i>Rujukan Disematkan</span>
                    <div class="d-flex align-items-center gap-1 flex-shrink-0">
                        <button type="button" class="rr-ref-pin__btn" id="rrRefPinJumpBtn" title="Kembali ke halaman rujukan"><i class="fas fa-location-arrow"></i></button>
                        <button type="button" class="rr-ref-pin__btn" id="rrRefPinCopyBtn" title="Salin rujukan + sitasi"><i class="far fa-copy"></i></button>
                        <button type="button" class="rr-ref-pin__btn" id="rrRefPinCollapseBtn" title="Ciutkan / Bentangkan"><i class="fas fa-chevron-up"></i></button>
                        <button type="button" class="rr-ref-pin__btn text-danger" id="rrRefPinCloseBtn" title="Lepas sematan"><i class="fas fa-times"></i></button>
                    </div>
                </div>
                <div class="rr-ref-pin__body" id="rrRefPinBody"></div>
            </div>

            <!-- Keyboard Shortcuts Popover -->
            <div class="rr-shortcut-card d-none" id="rrShortcutCard" role="region" aria-label="Pintasan Keyboard">
                <div class="d-flex align-items-center justify-content-between mb-2 pb-2 border-bottom">
                    <span class="fw-bold small"><i class="far fa-keyboard me-1 text-primary"></i>Pintasan Ruang Baca</span>
                    <button type="button" class="btn-close btn-sm" id="rrShortcutCloseBtn" aria-label="Tutup pintasan"></button>
                </div>
                <div class="rr-shortcut-grid">
                    <div><kbd>&larr;</kbd> / <kbd>&rarr;</kbd></div><div>Pindah Halaman</div>
                    <div><kbd>Spasi</kbd></div><div>Halaman Berikutnya</div>
                    <div><kbd>Alt</kbd>+<kbd>&larr;</kbd></div><div>Kembali Sebelum Lompatan</div>
                    <div><kbd>B</kbd></div><div>Tandai / Lepas Bookmark</div>
                    <div><kbd>N</kbd></div><div>Catat Halaman Aktif</div>
                    <div><kbd>M</kbd></div><div>Ganti Mode Scroll / 1 Hal / Buku</div>
                    <div><kbd>R</kbd></div><div>Garis Pandu Baca</div>
                    <div><kbd>Ctrl</kbd>+<kbd>F</kbd></div><div>Cari di Dalam PDF</div>
                    <div><kbd>Ctrl</kbd>+<kbd>Scroll</kbd></div><div>Zoom View In / Out</div>
                    <div><kbd>Z</kbd></div><div>Mode Fokus (Zen)</div>
                    <div><kbd>?</kbd> / <kbd>Esc</kbd></div><div>Bantuan / Tutup</div>
                </div>
            </div>

            <!-- Floating Bottom Dock & Contextual Cross-Reference Chips -->
            <div class="rr-dock-wrap">
                <div class="rr-crossref-bar d-none" id="rrCrossRefBar" role="region" aria-label="Rujukan Pasal pada halaman ini"></div>
                <div class="rr-bottom-dock">
                    <button type="button" class="rr-pill-btn d-lg-none" data-rr-action="mob-sidebar" title="Buka Catatan &amp; Bookmark" aria-label="Buka Panel Catatan dan Bookmark">
                        <i class="fas fa-bookmark text-warning"></i> <span id="rrMobNotesCount">0</span>
                    </button>
                    <button type="button" class="rr-icon-btn d-lg-none" data-rr-action="mob-quick-pin" title="Tandai Cepat Halaman Ini" aria-label="Tandai Cepat Halaman Ini">
                        <i class="fas fa-plus text-primary"></i>
                    </button>
                    <button type="button" class="rr-pill-btn d-none" id="rrBackHistoryBtn" data-rr-action="history-back" title="Kembali ke halaman sebelum lompatan (Alt+←)" aria-label="Kembali ke halaman sebelumnya">
                        <i class="fas fa-undo-alt"></i> <span id="rrBackHistoryLbl">Hal. 1</span>
                    </button>
                    <button type="button" class="rr-icon-btn rr-desktop-only" data-rr-action="first" title="Halaman Pertama (Home)" aria-label="Halaman Pertama"><i class="fas fa-step-backward"></i></button>
                    <button type="button" class="rr-icon-btn" data-rr-action="prev" title="Sebelumnya (←)" aria-label="Halaman Sebelumnya"><i class="fas fa-chevron-left"></i></button>
                    <div class="rr-page-jump">
                        <span class="d-none d-sm-inline">Hal.</span>
                        <input type="number" id="rrPageJumpInput" min="1" max="99999" value="1" aria-label="Lompat ke halaman">
                        <span id="rrPageTotalLabel">/ -</span>
                    </div>
                    <button type="button" class="rr-icon-btn" data-rr-action="next" title="Berikutnya (→)" aria-label="Halaman Berikutnya"><i class="fas fa-chevron-right"></i></button>
                    <button type="button" class="rr-icon-btn rr-desktop-only" data-rr-action="last" title="Halaman Terakhir (End)" aria-label="Halaman Terakhir"><i class="fas fa-step-forward"></i></button>
                </div>
            </div>
        </main>
    </div>

    <!-- Bottom Excel-Style Multi-Regulation Tab Bar (Maks. 10 Tab Regulasi) -->
    <footer class="rr-sheet-bar" id="rrSheetBar" role="navigation" aria-label="Tab Regulasi Terbuka">
        <div class="rr-sheet-tabs" id="rrSheetTabs" role="tablist" aria-label="Daftar Regulasi Terbuka"></div>
        <button type="button" class="rr-sheet-add d-none" id="rrSwapLastTabBtn" data-rr-action="swap-last-tab" title="Tukar cepat dengan tab regulasi sebelumnya" aria-label="Tukar tab regulasi sebelumnya">
            <i class="fas fa-exchange-alt"></i>
        </button>
        <button type="button" class="rr-sheet-add" id="rrAddRegTabBtn" data-rr-action="open-reg-picker" title="Tambah regulasi ke ruang baca (Maks. 10 regulasi)">
            <i class="fas fa-plus"></i> <span class="d-none d-sm-inline">Tambah</span>
        </button>
        <div class="rr-sheet-quota" id="rrSheetQuota" title="Jumlah tab regulasi terbuka (Maksimal 10)">1/10</div>
    </footer>

    <!-- Modal Pilih Regulasi untuk Dibuka di Tab Baru -->
    <div class="rr-study-modal d-none" id="rrPickerModal" role="dialog" aria-modal="true" aria-label="Tambah Regulasi ke Studio Baca">
        <div class="rr-study-modal__card rr-picker-card">
            <div class="rr-study-modal__head">
                <div>
                    <div class="small text-uppercase fw-bold text-primary" style="letter-spacing: 0.05em;">Studio Baca Multi-Regulasi</div>
                    <h6 class="fw-bold mb-0">Tambah Regulasi ke Tab <span class="badge bg-primary-subtle text-primary ms-1" id="rrPickerCountBadge">1/10</span></h6>
                </div>
                <button type="button" class="btn-close" id="rrPickerCloseBtn" aria-label="Tutup daftar regulasi"></button>
            </div>
            <div class="rr-picker-searchbar">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-transparent border-end-0"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="rrPickerSearchInput" class="form-control border-start-0" placeholder="Cari nomor peraturan, judul, tahun, atau kategori PBJ..." aria-label="Cari regulasi untuk ditambahkan">
                </div>
                <div class="small text-muted mt-1" id="rrPickerStatusText">Klik regulasi di bawah untuk membuka tab baru tanpa menutup regulasi yang sedang dibaca.</div>
            </div>
            <div class="rr-picker-list" id="rrPickerList"></div>
            <div class="rr-study-modal__foot">
                <span class="small text-muted"><i class="fas fa-layer-group me-1 text-primary"></i>Maksimal 10 regulasi terbuka bersamaan seperti sheet Excel</span>
                <button type="button" class="btn btn-sm btn-secondary rounded-3 ms-auto" id="rrPickerCloseBtn2">Tutup</button>
            </div>
        </div>
    </div>

    <div id="rrToastContainer" class="rr-toast-container" aria-live="polite" aria-atomic="true"></div>
</div>

<script src="<?= base_url('assets/main/js/regulation-interactive-reader.js') ?>?v=<?= file_exists(FCPATH . 'assets/main/js/regulation-interactive-reader.js') ? filemtime(FCPATH . 'assets/main/js/regulation-interactive-reader.js') : '1.0' ?>"></script>
