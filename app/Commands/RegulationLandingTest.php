<?php

namespace App\Commands;

use App\Controllers\Landing\RegulationPublicController;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class RegulationLandingTest extends BaseCommand
{
    protected $group       = 'Testing';
    protected $name        = 'regulation:test';
    protected $description = 'Comprehensive test suite for Regulasi landing pages, category filtering, detail pages, and download flow.';
    protected $usage       = 'regulation:test';

    public function run(array $params): int
    {
        CLI::write('==================================================================', 'yellow');
        CLI::write('     TEST SUITE: REGULASI PBJ LANDING, CATALOG & DETAIL SYSTEM    ', 'yellow');
        CLI::write('==================================================================', 'yellow');
        CLI::newLine();

        $passed = 0;
        $failed = 0;
        $controller = new RegulationPublicController();

        // 1. Index Page
        CLI::write('>>> TEST 1: Main Regulation Index (/regulasi)', 'cyan');
        try {
            $_GET = [];
            $html = $controller->index();
            $passed++;
            CLI::write('  [OK] Index rendered successfully, length: ' . strlen($html), 'green');
        } catch (\Throwable $e) {
            $failed++;
            CLI::error('  [FAIL] Index error: ' . $e->getMessage());
        }

        // 2. Database Stats
        $db = db_connect();
        $totalRegs = $db->table('regulations')->countAllResults();
        $totalCats = $db->table('regulation_categories')->countAllResults();
        CLI::write("  [INFO] DB Regulations: {$totalRegs}, Categories: {$totalCats}", 'yellow');

        $cats = $db->table('regulation_categories')->get()->getResultArray();
        CLI::write("Categories (" . count($cats) . "):", 'white');
        foreach ($cats as $c) {
            CLI::write("  - [ID: {$c['id']}] {$c['name']} (slug: {$c['slug']})", 'white');
        }

        $stages = $db->table('procurement_stages')->get()->getResultArray();
        CLI::write("Procurement Stages (" . count($stages) . "):", 'white');
        foreach ($stages as $st) {
            CLI::write("  - [ID: {$st['id']}] {$st['name']} (slug: " . ($st['slug'] ?? '-') . ")", 'white');
        }

        $competencies = $db->table('competencies')->get()->getResultArray();
        CLI::write("Competencies (" . count($competencies) . "):", 'white');
        foreach ($competencies as $co) {
            CLI::write("  - [ID: {$co['id']}] [{$co['key']}] {$co['name']}", 'white');
        }

        $sample = $db->table('regulations')->where('deleted_at', null)->where('workflow_status', 'published')->where('visibility', 'public')->get()->getRowArray();
        if ($sample) {
            CLI::write(">>> TEST 2: Detail Regulation (/regulasi/{$sample['slug']})", 'cyan');
            try {
                $detailHtml = $controller->detail($sample['slug']);
                $passed++;
                CLI::write("  [OK] Detail rendered for slug: {$sample['slug']}", 'green');
            } catch (\Throwable $e) {
                $failed++;
                CLI::error('  [FAIL] Detail error: ' . $e->getMessage());
            }

            CLI::write(">>> TEST 3: Version History (/regulasi/{$sample['slug']}/versi)", 'cyan');
            try {
                $versionsHtml = $controller->versions($sample['slug']);
                $passed++;
                CLI::write("  [OK] Versions rendered for slug: {$sample['slug']}", 'green');
            } catch (\Throwable $e) {
                $failed++;
                CLI::error('  [FAIL] Versions error: ' . $e->getMessage());
            }

            CLI::write(">>> TEST 4: Relations (/regulasi/{$sample['slug']}/relasi)", 'cyan');
            try {
                $relationsHtml = $controller->relations($sample['slug']);
                $passed++;
                CLI::write("  [OK] Relations rendered for slug: {$sample['slug']}", 'green');
            } catch (\Throwable $e) {
                $failed++;
                CLI::error('  [FAIL] Relations error: ' . $e->getMessage());
            }
        }

        $sampleCat = $db->table('regulation_categories')->where('is_active', 1)->get()->getRowArray();
        if ($sampleCat) {
            CLI::write(">>> TEST 5: Category Filter (/regulasi/kategori/{$sampleCat['slug']})", 'cyan');
            try {
                $_GET = [];
                $catHtml = $controller->category($sampleCat['slug']);
                $passed++;
                CLI::write("  [OK] Category rendered for slug: {$sampleCat['slug']}", 'green');
            } catch (\Throwable $e) {
                $failed++;
                CLI::error('  [FAIL] Category error: ' . $e->getMessage());
            }
        }

        // 6. Gallery Featured Ordering, Dynamic Category Covers & Mobile Bar Verification (No Hero Carousel)
        CLI::write(">>> TEST 6: Clean Gallery Layout, Category Cover & Mobile Appbar Verification", 'cyan');
        try {
            $_GET = [];
            $indexHtml = $controller->index();
            $noHeroCarousel = ! str_contains($indexHtml, 'id="regulationHeadlineCarousel"') && ! str_contains($indexHtml, 'carousel-indicators');
            $hasMobileBar   = str_contains($indexHtml, 'evt-mob-appbar');
            $hasGalleryGrid = str_contains($indexHtml, 'evt-gal-grid');
            $hasSafeModal   = str_contains($indexHtml, 'bootstrap.Modal.getInstance(modalEl)') || ! str_contains($indexHtml, 'bootstrap.Modal.getOrCreateInstance');

            if ($noHeroCarousel && $hasMobileBar && $hasGalleryGrid && $hasSafeModal) {
                $passed++;
                CLI::write("  [OK] Clean Regulasi gallery (zero hero carousel), category covers & mobile appbar verified 100%", 'green');
            } else {
                $failed++;
                CLI::error("  [FAIL] Gallery check failed: noHero={$noHeroCarousel}, mobBar={$hasMobileBar}, grid={$hasGalleryGrid}, safeModal={$hasSafeModal}");
            }
        } catch (\Throwable $e) {
            $failed++;
            CLI::error('  [FAIL] Gallery check error: ' . $e->getMessage());
        }

        // 7. Regulation Settings & Service Verification
        CLI::write(">>> TEST 7: Regulation Settings & Service Integration", 'cyan');
        try {
            $settingService = new \App\Services\SystemSettingService();
            $mode  = $settingService->get('regulation.spotlight_mode', 'all');
            $limit = (int) $settingService->get('regulation.spotlight_limit', 6);

            $pubSvc = new \App\Services\Regulation\RegulationPublicService();
            $spotlights = $pubSvc->spotlightRegulations($mode, $limit);

            $settingController = new \App\Controllers\Admin\SettingController();
            $adminSettingsHtml = $settingController->regulation();

            if (! empty($adminSettingsHtml) && is_array($spotlights)) {
                $passed++;
                CLI::write("  [OK] Regulation settings loaded (mode: {$mode}, limit: {$limit}) and admin form rendered successfully", 'green');
            } else {
                $failed++;
                CLI::error("  [FAIL] Regulation settings check failed");
            }
        } catch (\Throwable $e) {
            $failed++;
            CLI::error('  [FAIL] Settings test error: ' . $e->getMessage());
        }

        // 8. Audit Enhancements: Landing Filters, SSRF Guard, Visibility Isolation & Reports
        CLI::write(">>> TEST 8: Audit Enhancements (Landing Filters, SSRF, File Privacy, Reports)", 'cyan');
        try {
            $pubSvc    = new \App\Services\Regulation\RegulationPublicService();
            $regSvc    = new \App\Services\Regulation\RegulationService();
            $reportSvc = new \App\Services\Regulation\RegulationReportService();

            // 8a. SSRF guard
            $ssrfOk = ! $regSvc->isSafeExternalUrl('http://127.0.0.1/secret')
                && ! $regSvc->isSafeExternalUrl('http://169.254.169.254/latest/meta-data/')
                && ! $regSvc->isSafeExternalUrl('file:///etc/passwd')
                && $regSvc->isSafeExternalUrl('https://jdih.lkpp.go.id/peraturan');

            // 8b. Landing filters (owner_unit, verification_status, include_archive)
            $filteredActive  = $pubSvc->list(1, 10, null, null, null, null, null, 'newest', null, 'biro_pbj', null, 'verified', false, ['public']);
            $filteredArchive = $pubSvc->list(1, 10, null, null, 'revoked', null, null, 'newest', null, null, null, null, true, ['public']);

            // 8c. Landing filter drawer & active chips markup
            $uri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'regulasi');
            $req = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), $uri, null, new \CodeIgniter\HTTP\UserAgent()))
                ->withMethod('GET');
            $req->setGlobal('get', ['verification_status' => 'verified', 'include_archive' => '1']);
            \Config\Services::injectMock('request', $req);
            $filterCtrl = new RegulationPublicController();
            $filterCtrl->initController($req, \Config\Services::response(), \Config\Services::logger());
            $filteredHtml = $filterCtrl->index();
            $hasDrawerAndChips = str_contains($filteredHtml, 'regMobileFilterDrawer')
                && str_contains($filteredHtml, 'reg-active-chip')
                && str_contains($filteredHtml, 'Termasuk Arsip Historis')
                && str_contains($filteredHtml, 'Verifikasi:');

            // 8d. Report filters + CSV/XLSX/PDF export verification
            $filteredReportRows = $reportSvc->queryForReport(['workflow_status' => 'published', 'visibility' => 'public']);
            $formulaSampleRow   = [
                'id'                  => 999,
                'document_code'       => '=CMD()',
                'category_code'       => '01',
                'category_name'       => 'Regulasi Induk',
                'subcategory'         => '-',
                'document_type'       => 'perpres',
                'document_number'     => '@12/2021',
                'title'               => '+FormulaTest',
                'document_year'       => 2026,
                'issuer_name'         => 'LKPP',
                'owner_unit'          => 'biro_pbj',
                'application_scope'   => 'regional_lampung',
                'stage_names'         => 'Perencanaan',
                'legal_status'        => 'active',
                'verification_status' => 'verified',
                'verified_at'         => '2026-01-01',
                'workflow_status'     => 'published',
                'visibility'          => 'public',
                'official_source_url' => 'https://jdih.lkpp.go.id',
                'download_count'      => 3,
            ];
            $pdfSourceRows = array_merge([$formulaSampleRow], array_slice($filteredReportRows, 0, 2));
            $reportTable   = $reportSvc->buildReportTable($pdfSourceRows);
            $csv           = $reportSvc->toCsv($reportTable);
            $csvOk         = str_starts_with($csv, "\xEF\xBB\xBF") && str_contains($csv, "'=CMD()") && str_contains($csv, "'+FormulaTest") && str_contains($csv, "'@12/2021");
            $xlsxPath      = $reportSvc->toXlsxTempFile($reportTable);
            $xlsxOk        = false;
            if ($xlsxPath && is_file($xlsxPath)) {
                $za = new \ZipArchive();
                if ($za->open($xlsxPath) === true) {
                    $sheet  = $za->getFromName('xl/worksheets/sheet1.xml') ?: '';
                    $styles = $za->getFromName('xl/styles.xml') ?: '';
                    $xlsxOk = str_contains($sheet, '&apos;=CMD()') && str_contains($sheet, '<cols>') && str_contains($styles, 'wrapText="1"');
                    $za->close();
                }
                @unlink($xlsxPath);
            }
            $pdfOk = str_starts_with($reportSvc->toPdfBytes($pdfSourceRows), '%PDF-');

            // 8e. FileController privacy check for non-public regulations
            $privacyOk = true;
            $nonPubFile = $db->table('regulations r')
                ->select('f.*')
                ->join('regulation_versions rv', 'rv.id = r.current_version_id', 'left')
                ->join('file_assets f', 'f.id = COALESCE(rv.file_id, r.consolidated_file_id)', 'inner', false)
                ->whereIn('r.visibility', ['internal', 'restricted'])
                ->where('r.deleted_at', null)
                ->get()->getRowArray();
            if ($nonPubFile) {
                $fc = new \App\Controllers\Landing\FileController();
                $rm = new \ReflectionMethod($fc, 'isAuthorizedForFile');
                $rm->setAccessible(true);
                $privacyOk = ! $rm->invoke($fc, $nonPubFile, 0, []);
            }

            if ($ssrfOk && isset($filteredActive['items']) && isset($filteredArchive['items']) && $hasDrawerAndChips && $csvOk && $xlsxOk && $pdfOk && $privacyOk) {
                $passed++;
                CLI::write("  [OK] SSRF guard, Landing filters (drawer + chips), CSV/XLSX/PDF exports & file privacy verified", 'green');
            } else {
                $failed++;
                CLI::error("  [FAIL] Phase 1-4 audit enhancement check failed (ssrf={$ssrfOk}, drawer={$hasDrawerAndChips}, csv={$csvOk}, xlsx={$xlsxOk}, pdf={$pdfOk}, priv={$privacyOk})");
            }
        } catch (\Throwable $e) {
            $failed++;
            CLI::error('  [FAIL] Enhancement check error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        }

        // 9. Workspace Portal Regulasi Internal (/workspace/regulasi & detail)
        CLI::write(">>> TEST 9: Workspace Portal Regulasi Internal", 'cyan');
        try {
            session()->set([
                'user_id'        => 1,
                'username'       => 'test_admin_portal',
                'name'           => 'Test Admin Portal',
                'email'          => 'admin@begawipengadaan.test',
                'isLoggedIn'     => true,
                'account_status' => 'active',
                'roles'          => ['administrator'],
            ]);

            $wsUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/regulasi');
            $wsReq = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), $wsUri, null, new \CodeIgniter\HTTP\UserAgent()))
                ->withMethod('GET');
            $wsReq->setGlobal('get', ['visibility' => 'internal']);
            \Config\Services::injectMock('request', $wsReq);
            $wsCtrl = new \App\Controllers\Workspace\WorkspaceRegulationController();
            $wsCtrl->initController($wsReq, \Config\Services::response(), \Config\Services::logger());
            $wsIndexHtml = $wsCtrl->index();

            $wsDetailOk = true;
            if ($sample) {
                $wsDetailHtml = $wsCtrl->detail($sample['slug']);
                $wsDetailOk   = str_contains($wsDetailHtml, 'ws-reg-pdf-frame') && str_contains($wsDetailHtml, 'Silsilah');
            }

            $hasTabBar = str_contains($wsIndexHtml, 'ws-cms-tabbar');
            $hasHero   = str_contains($wsIndexHtml, 'wsh-hero');
            if ($hasTabBar && $hasHero && $wsDetailOk) {
                $passed++;
                CLI::write("  [OK] Workspace Portal Regulasi index + detail + inline PDF tab verified", 'green');
            } else {
                $failed++;
                CLI::error("  [FAIL] Workspace Portal Regulasi check failed (tab={$hasTabBar}, hero={$hasHero}, detail={$wsDetailOk})");
            }
        } catch (\Throwable $e) {
            $failed++;
            CLI::error('  [FAIL] Workspace Portal Regulasi error: ' . $e->getMessage());
        }

        // 10. Regression Checks Tahap 2 (Schema Constraints, File Privacy, Admin Studio & Workflow Transitions)
        CLI::write(">>> TEST 10: Regression Tahap 2 (Schema, Draft Privacy, Admin Studio Views)", 'cyan');
        try {
            $db     = db_connect();
            $regSvc = new \App\Services\Regulation\RegulationService();

            // 10a. Insert temporary draft regulation with legal_status='replaced' + workflow_transition + unlinkable file_asset, then cleanup
            $firstCat  = $db->table('regulation_categories')->orderBy('id', 'ASC')->get()->getRowArray();
            $catId     = (int) ($firstCat['id'] ?? 1);
            $firstUser = $db->table('users')->orderBy('id', 'ASC')->get()->getRowArray();
            $actorId   = (int) ($firstUser['id'] ?? 0);
            $tmpCode   = 'TEST-REGR-' . substr(bin2hex(random_bytes(4)), 0, 6);
            $tmpId     = (int) $regSvc->create([
                'category_id'     => $catId,
                'document_code'   => $tmpCode,
                'document_number' => 'UJI/REGR/' . time(),
                'document_year'   => (int) date('Y'),
                'title'           => 'Uji Regresi Skema Status Replaced & Workflow Transition',
                'issuer_name'     => 'Tester BEGAWI',
                'legal_status'    => 'replaced',
                'workflow_status' => 'draft',
                'visibility'      => 'public',
            ], $actorId);

            $relOk = false;
            $trOk  = false;
            $draftPrivOk = true;
            if ($tmpId > 0) {
                $tmpAssetId = 0;
                $relId      = 0;
                try {
                    $regSvc->recordWorkflowTransition($tmpId, 'draft', 'in_review', 'regulation.test', $actorId, 'Uji transisi workflow');
                    $trCount = (int) $db->table('workflow_transitions')
                        ->where('resource_type', 'regulation')
                        ->where('resource_id', $tmpId)
                        ->countAllResults();
                    $trOk = $trCount > 0;

                    if ($sample && (int) $sample['id'] !== $tmpId) {
                        $relModel = new \App\Models\Regulation\RegulationRelationModel();
                        $relId    = (int) $relModel->insert([
                            'source_regulation_id' => $tmpId,
                            'target_regulation_id' => (int) $sample['id'],
                            'relation_type'        => 'legal_basis_for',
                            'notes'                => 'Uji constraint legal_basis_for',
                            'created_at'           => date('Y-m-d H:i:s'),
                        ], true);
                        $relOk = $relId > 0;
                    } else {
                        $relOk = true;
                    }

                    // Draft asset privacy check
                    $insertedAsset = $db->table('file_assets')->insert([
                        'disk'             => 'local',
                        'resource_type'    => 'regulations',
                        'resource_id'      => $tmpId,
                        'path'             => 'uploads/regulations/test_draft_missing.pdf',
                        'original_name'    => 'test_draft_missing.pdf',
                        'stored_name'      => 'test_draft_missing.pdf',
                        'extension'        => 'pdf',
                        'mime_type'        => 'application/pdf',
                        'size_bytes'       => 1024,
                        'visibility'       => 'public',
                        'lifecycle_status' => 'available',
                        'uploaded_by'      => $actorId > 0 ? $actorId : null,
                        'created_at'       => date('Y-m-d H:i:s'),
                    ]);
                    $tmpAssetId = $insertedAsset ? (int) $db->insertID() : 0;
                    if ($tmpAssetId > 0) {
                        $tmpAssetRow = $db->table('file_assets')->where('id', $tmpAssetId)->get()->getRowArray() ?? [];
                        session()->remove(['user_id', 'isLoggedIn', 'roles', 'role', 'account_status', 'username', 'name', 'email']);
                        $fcUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'file/' . $tmpAssetId);
                        $fcReq = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), $fcUri, null, new \CodeIgniter\HTTP\UserAgent()))
                            ->withMethod('GET');
                        \Config\Services::injectMock('request', $fcReq);
                        $fc = new \App\Controllers\Landing\FileController();
                        $fc->initController($fcReq, \Config\Services::response(), \Config\Services::logger());
                        $fcResp = $fc->show((string) $tmpAssetId);
                        $rm = new \ReflectionMethod($fc, 'isAuthorizedForFile');
                        $rm->setAccessible(true);
                        $draftPrivOk = $tmpAssetRow !== []
                            && $fcResp->getStatusCode() === 404
                            && ! $rm->invoke($fc, $tmpAssetRow, 0, []);
                    } else {
                        $draftPrivOk = false;
                    }
                } finally {
                    if ($relId > 0) {
                        $db->table('regulation_relations')->where('id', $relId)->delete();
                    }
                    if ($tmpAssetId > 0) {
                        $db->table('file_assets')->where('id', $tmpAssetId)->delete();
                    }
                    $db->table('workflow_transitions')->where('resource_type', 'regulation')->where('resource_id', $tmpId)->delete();
                    $db->table('audit_logs')->where('resource_type', 'regulation')->where('resource_id', $tmpId)->delete();
                    $db->table('regulations')->where('id', $tmpId)->delete();
                }
            }

            // 10b. Admin Studio Views render smoke check (index, create, monitoring, downloadLogs, detail)
            session()->set([
                'user_id'        => $actorId > 0 ? $actorId : 1,
                'username'       => 'test_super_admin',
                'name'           => 'Test Super Admin',
                'email'          => 'admin@begawipengadaan.test',
                'isLoggedIn'     => true,
                'account_status' => 'active',
                'roles'          => ['super_administrator'],
            ]);
            $admUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/regulasi');
            $admReq = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), $admUri, null, new \CodeIgniter\HTTP\UserAgent()))
                ->withMethod('GET');
            \Config\Services::injectMock('request', $admReq);
            $admCtrl = new \App\Controllers\Workspace\AdminRegulationController();
            $admCtrl->initController($admReq, \Config\Services::response(), \Config\Services::logger());

            $admIdxHtml = (string) $admCtrl->index();
            $admCrtHtml = (string) $admCtrl->create();
            $admMonHtml = (string) $admCtrl->monitoring();
            $admLogHtml = (string) $admCtrl->downloadLogs();
            $admDetHtml = $sample ? (string) $admCtrl->detail((int) $sample['id']) : 'Audit &amp; Riwayat Workflow';

            $adminViewsOk = str_contains($admIdxHtml, 'wsAdminRegFilterCollapse')
                && str_contains($admIdxHtml, 'data-nofilter="1"')
                && str_contains($admCrtHtml, 'wsBtnPreviewSourceUrl')
                && str_contains($admMonHtml, 'monKeyword')
                && str_contains($admLogHtml, 'dlAccessType')
                && str_contains($admDetHtml, 'Audit &amp; Riwayat Workflow');

            if ($tmpId > 0 && $relOk && $trOk && $draftPrivOk && $adminViewsOk) {
                $passed++;
                CLI::write("  [OK] Schema constraints (replaced, legal_basis_for), workflow transition, draft privacy & Admin Studio views verified", 'green');
            } else {
                $failed++;
                CLI::error("  [FAIL] Regression Tahap 2 check failed (tmpId={$tmpId}, rel={$relOk}, tr={$trOk}, draftPriv={$draftPrivOk}, adminViews={$adminViewsOk})");
            }
        } catch (\Throwable $e) {
            $failed++;
            CLI::error('  [FAIL] Regression Tahap 2 error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        }

        // 11. SEO Infrastructure (Sitemap, Robots, Meta Canonical/OG, JSON-LD, SERP Preview & Competency Filter)
        CLI::write(">>> TEST 11: SEO Infra, Sitemap, Schema.org, SERP Preview & Competency Filter", 'cyan');
        try {
            $seoUri  = new \CodeIgniter\HTTP\SiteURI(config('App'), 'sitemap.xml');
            $seoReq  = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), $seoUri, null, new \CodeIgniter\HTTP\UserAgent()))->withMethod('GET');
            \Config\Services::injectMock('request', $seoReq);
            $seoCtrl = new \App\Controllers\Landing\SeoController();
            $seoCtrl->initController($seoReq, \Config\Services::response(), \Config\Services::logger());
            $sitemapResp = $seoCtrl->sitemap();
            $sitemapXml  = (string) $sitemapResp->getBody();
            $sitemapOk   = str_contains($sitemapXml, '<urlset') && str_contains($sitemapXml, '/regulasi');

            $robotsPath = FCPATH . 'robots.txt';
            $robotsTxt  = is_file($robotsPath) ? (string) file_get_contents($robotsPath) : '';
            $robotsOk   = str_contains($robotsTxt, 'Disallow: /workspace/') && str_contains($robotsTxt, 'Sitemap:');

            $pubSeoReq  = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\SiteURI(config('App'), 'regulasi'), null, new \CodeIgniter\HTTP\UserAgent()))->withMethod('GET');
            \Config\Services::injectMock('request', $pubSeoReq);
            $pubCtrl = new RegulationPublicController();
            $pubCtrl->initController($pubSeoReq, \Config\Services::response(), \Config\Services::logger());
            $pubIdxHtml = (string) $pubCtrl->index();
            $pubSeoOk   = str_contains($pubIdxHtml, '<link rel="canonical"')
                && str_contains($pubIdxHtml, 'property="og:url"')
                && str_contains($pubIdxHtml, 'CollectionPage')
                && str_contains($pubIdxHtml, 'BreadcrumbList')
                && str_contains($pubIdxHtml, 'SearchAction');

            $detSeoOk = true;
            if ($sample) {
                $pubDetReq = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\SiteURI(config('App'), 'regulasi/' . $sample['slug']), null, new \CodeIgniter\HTTP\UserAgent()))->withMethod('GET');
                \Config\Services::injectMock('request', $pubDetReq);
                $pubDetCtrl = new RegulationPublicController();
                $pubDetCtrl->initController($pubDetReq, \Config\Services::response(), \Config\Services::logger());
                $pubDetHtml = (string) $pubDetCtrl->detail((string) $sample['slug']);
                $detSeoOk   = str_contains($pubDetHtml, '"Legislation"')
                    && str_contains($pubDetHtml, '"BreadcrumbList"')
                    && str_contains($pubDetHtml, 'legislationLegalForce')
                    && str_contains($pubDetHtml, 'og:url');
            }

            $pubSvcComp = new \App\Services\Regulation\RegulationPublicService();
            $compSample = $db->table('competencies')->where('is_active', 1)->get()->getRowArray();
            $compFilterRes = $pubSvcComp->list(1, 5, null, null, null, null, null, 'newest', null, null, null, null, true, ['public'], null, $compSample ? (int) $compSample['id'] : 999999);
            $compFilterOk  = isset($compFilterRes['items']) && is_array($compFilterRes['items']);

            $admSerpReq = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/regulasi/tambah'), null, new \CodeIgniter\HTTP\UserAgent()))->withMethod('GET');
            \Config\Services::injectMock('request', $admSerpReq);
            $admSerpCtrl = new \App\Controllers\Workspace\AdminRegulationController();
            $admSerpCtrl->initController($admSerpReq, \Config\Services::response(), \Config\Services::logger());
            $admSerpHtml = (string) $admSerpCtrl->create();
            $admLogsHtml = (string) $admSerpCtrl->downloadLogs();
            $admSerpOk   = str_contains($admSerpHtml, 'wsSerpTitle')
                && str_contains($admSerpHtml, 'wsRegSlugInp')
                && str_contains($admLogsHtml, 'public_download');

            if ($sitemapOk && $robotsOk && $pubSeoOk && $detSeoOk && $compFilterOk && $admSerpOk) {
                $passed++;
                CLI::write('  [OK] Sitemap XML, robots.txt, SEO meta/JSON-LD, competency filter & Admin SERP preview verified', 'green');
            } else {
                $failed++;
                CLI::error("  [FAIL] SEO & Integration check failed (sitemap={$sitemapOk}, robots={$robotsOk}, pubSeo={$pubSeoOk}, detSeo={$detSeoOk}, compFilter={$compFilterOk}, admSerp={$admSerpOk})");
            }
        } catch (\Throwable $e) {
            $failed++;
            CLI::error('  [FAIL] Test 11 SEO error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        }

        // 12. DIREL PBJ Interactive Reader (Login Gate, Public Bawaan Admin vs Private User & View Counter)
        CLI::write(">>> TEST 12: Interactive Reader (Login Gate, Admin Public vs User Private & View Counter)", 'cyan');
        $createdAnnIds = [];
        try {
            $readerOk = true;
            if ($sample) {
                $regId   = (int) $sample['id'];
                $regSlug = (string) $sample['slug'];
                $rSvc    = new \App\Services\Regulation\RegulationReaderService();

                // 12a. Guest access blocked (401) & interactiveGate redirects with ?mode=interaktif
                session()->remove(['user_id', 'isLoggedIn', 'roles']);
                $guestReq = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\SiteURI(config('App'), 'regulasi/' . $regSlug . '/reader/state'), null, new \CodeIgniter\HTTP\UserAgent()))->withMethod('GET');
                \Config\Services::injectMock('request', $guestReq);
                $gCtrl = new RegulationPublicController();
                $gCtrl->initController($guestReq, \Config\Services::response(), \Config\Services::logger());
                $guestStateResp = $gCtrl->readerState($regSlug);
                $guestBlockedOk = $guestStateResp->getStatusCode() === 401;

                $gateResp = $gCtrl->interactiveGate($regSlug);
                $gateOk   = $gateResp->getStatusCode() >= 300 && str_contains((string) session()->get('redirect_url'), '?mode=interaktif');

                // 12b. View counter increment
                $beforeViews = (int) ($db->table('regulations')->select('view_count')->where('id', $regId)->get()->getRowArray()['view_count'] ?? 0);
                session()->remove('reg_viewed_ts_' . $regId);
                $afterViews = $rSvc->incrementViewCount($regId, $beforeViews, 'Mozilla/5.0 Chrome/120.0');
                $viewIncOk  = $afterViews === ($beforeViews + 1);
                // Restore original view_count cleanly so test doesn't pollute real metrics
                $db->table('regulations')->where('id', $regId)->update(['view_count' => $beforeViews]);

                // 12c. Admin (`admin_regulasi`) creates public locked guide; regular user (`peserta`) cannot delete it & creates private item
                $adminUserId = (int) ($sample['created_by'] ?? 14) ?: 14;
                $pesertaId   = 999991;
                $pubRes = $rSvc->saveAnnotation($regId, $adminUserId, true, [
                    'scope'       => 'public',
                    'item_type'   => 'bab',
                    'source_mode' => 'main',
                    'page_number' => 2,
                    'title'       => 'QA Test Bab II Panduan Resmi',
                    'note'        => 'Catatan bawaan admin regulasi',
                    'link_url'    => 'https://jdih.lkpp.go.id/',
                    'link_label'  => 'Portal JDIH',
                ]);
                $pubAnnId = (int) ($pubRes['saved_id'] ?? 0);
                if ($pubAnnId > 0) $createdAnnIds[] = $pubAnnId;

                $privRes = $rSvc->saveAnnotation($regId, $pesertaId, false, [
                    'scope'       => 'public', // Harus dipaksa jadi private untuk user biasa!
                    'item_type'   => 'note',
                    'source_mode' => 'main',
                    'page_number' => 3,
                    'title'       => 'QA Test Catatan Privat User',
                    'note'        => 'Catatan pribadi user biasa',
                ]);
                $privAnnId = (int) ($privRes['saved_id'] ?? 0);
                if ($privAnnId > 0) $createdAnnIds[] = $privAnnId;

                $userState = $rSvc->getState($regId, $pesertaId, false);
                $foundPub  = array_values(array_filter($userState['public_items'], static fn ($x) => (int) $x['id'] === $pubAnnId));
                $foundPrv  = array_values(array_filter($userState['private_items'], static fn ($x) => (int) $x['id'] === $privAnnId));
                $rbacAnnOk = ! empty($foundPub) && $foundPub[0]['is_locked'] === true && $foundPub[0]['can_delete'] === false
                    && ! empty($foundPrv) && $foundPrv[0]['scope'] === 'private' && $foundPrv[0]['can_delete'] === true;

                // User mencoba menghapus item public harus gagal dengan exception
                $deleteBlocked = false;
                try {
                    $rSvc->deleteAnnotation($regId, $pubAnnId, $pesertaId, false);
                } catch (\RuntimeException $re) {
                    $deleteBlocked = true;
                }

                // Detail page markup contains interactive button + view counter
                $detViewReq = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\SiteURI(config('App'), 'regulasi/' . $regSlug), null, new \CodeIgniter\HTTP\UserAgent()))->withMethod('GET');
                \Config\Services::injectMock('request', $detViewReq);
                $detCtrl = new RegulationPublicController();
                $detCtrl->initController($detViewReq, \Config\Services::response(), \Config\Services::logger());
                $detMarkup = (string) $detCtrl->detail($regSlug);
                $markupOk  = str_contains($detMarkup, 'Lihat Mode Interaktif')
                    && str_contains($detMarkup, 'regInteractiveReader')
                    && str_contains($detMarkup, 'rrToastContainer')
                    && str_contains($detMarkup, 'rrSelectionQuoteBtn')
                    && str_contains($detMarkup, 'rrTocFilterInput')
                    && str_contains($detMarkup, 'rrSideTypeChips')
                    && str_contains($detMarkup, 'rrLoaderError')
                    && str_contains($detMarkup, 'rrSheetBar')
                    && str_contains($detMarkup, 'rrAddRegTabBtn')
                    && str_contains($detMarkup, 'rrPickerModal')
                    && str_contains($detMarkup, 'rrPickerSearchInput')
                    && str_contains($detMarkup, 'rrPickerList')
                    && str_contains($detMarkup, 'x dilihat');

                // 12d. Admin overview, Studio ?tab=interaktif CRUD view, scope preservation & HTTP 206 Range streaming
                $admOv = $rSvc->adminOverview($regId);
                $admOvOk = is_array($admOv['public_items'] ?? null)
                    && array_key_exists('public_count', $admOv)
                    && array_key_exists('private_count', $admOv)
                    && array_key_exists('progress_count', $admOv);

                // Manager editing own private note without passing `scope` must keep `scope = 'private'`
                $mgrPrivRes = $rSvc->saveAnnotation($regId, $adminUserId, true, [
                    'scope'       => 'private',
                    'item_type'   => 'note',
                    'source_mode' => 'main',
                    'page_number' => 1,
                    'title'       => 'QA Private Note Manager',
                ]);
                $mgrPrivId = (int) ($mgrPrivRes['saved_id'] ?? 0);
                if ($mgrPrivId > 0) $createdAnnIds[] = $mgrPrivId;
                $rSvc->saveAnnotation($regId, $adminUserId, true, [
                    'id'          => $mgrPrivId,
                    'page_number' => 2,
                    'title'       => 'QA Private Note Manager Edited',
                ]);
                $editedRow = $db->table('regulation_reader_annotations')->where('id', $mgrPrivId)->get()->getRowArray();
                $scopeKeepOk = $editedRow && ($editedRow['scope'] ?? '') === 'private';

                // HTTP 206 Range streaming verification
                $tmpPdf = WRITEPATH . 'uploads/qa_range_probe_' . uniqid() . '.pdf';
                @file_put_contents($tmpPdf, '%PDF-1.4 qa range stream probe payload');
                $rangeOk = false;
                try {
                    $rngReq = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\SiteURI(config('App'), 'file/probe'), null, new \CodeIgniter\HTTP\UserAgent()))->withMethod('GET');
                    $rngReq->setHeader('Range', 'bytes=0-4');
                    $rngResp = \App\Libraries\HttpFileStreamer::stream($rngReq, \Config\Services::response(config('App'), false), $tmpPdf, 'application/pdf', 'probe.pdf', false);
                    $rangeOk = $rngResp->getStatusCode() === 206
                        && $rngResp->getHeaderLine('Accept-Ranges') === 'bytes'
                        && str_starts_with($rngResp->getHeaderLine('Content-Range'), 'bytes 0-4/')
                        && (string) $rngResp->getBody() === '%PDF-';
                } finally {
                    @unlink($tmpPdf);
                }

                session()->set([
                    'user_id'        => $adminUserId,
                    'username'       => 'test_admin_reg',
                    'name'           => 'Test Admin Regulasi',
                    'email'          => 'regadmin@begawipengadaan.test',
                    'isLoggedIn'     => true,
                    'account_status' => 'active',
                    'roles'          => ['admin_regulasi'],
                ]);
                $admIntUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/regulasi/' . $regId);
                $admIntReq = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), $admIntUri, null, new \CodeIgniter\HTTP\UserAgent()))->withMethod('GET');
                $admIntReq->setGlobal('get', ['tab' => 'interaktif']);
                \Config\Services::injectMock('request', $admIntReq);
                $admIntCtrl = new \App\Controllers\Workspace\AdminRegulationController();
                $admIntCtrl->initController($admIntReq, \Config\Services::response(), \Config\Services::logger());
                $admIntHtml = (string) $admIntCtrl->detail($regId);
                $admIntOk   = str_contains($admIntHtml, 'wsRegGuideModal')
                    && str_contains($admIntHtml, 'Panduan Resmi Mode Buku Interaktif')
                    && str_contains($admIntHtml, 'QA Test Bab II Panduan Resmi')
                    && str_contains($admIntHtml, 'Mode Buku Interaktif (Panduan Resmi)')
                    && str_contains($admIntHtml, "onclick=\"openInteractiveRegReader('");

                // 12e. Multi-tab catalog picker query (landing, workspace, admin) & search filter
                $catLanding = $rSvc->catalogForInteractivePicker($adminUserId, '', ['public'], 'landing', false, 20);
                $catWs      = $rSvc->catalogForInteractivePicker($adminUserId, (string) ($sample['document_number'] ?? ''), ['public', 'internal'], 'workspace', false, 20);
                $catAdm     = $rSvc->catalogForInteractivePicker($adminUserId, '', ['public', 'internal', 'restricted'], 'admin', true, 20);
                $catOk      = is_array($catLanding) && is_array($catWs) && is_array($catAdm) && ! empty($catAdm)
                    && ! empty($catAdm[0]['endpoints']['catalog'])
                    && ! empty($catAdm[0]['pdf_sources']);

                $readerOk = $guestBlockedOk && $gateOk && $viewIncOk && $rbacAnnOk && $deleteBlocked && $markupOk && $admOvOk && $scopeKeepOk && $rangeOk && $admIntOk && $catOk;
                if (! $readerOk) {
                    CLI::error("  [DETAIL] guestBlocked={$guestBlockedOk}, gate={$gateOk}, viewInc={$viewIncOk}, rbacAnn={$rbacAnnOk}, delBlock={$deleteBlocked}, markup={$markupOk}, admOv={$admOvOk}, scopeKeep={$scopeKeepOk}, range={$rangeOk}, admInt={$admIntOk}, catOk={$catOk}");
                }
            }

            if ($readerOk) {
                $passed++;
                CLI::write('  [OK] Interactive Reader (login gate, public locked vs private user notes, view_count & UI) verified', 'green');
            } else {
                $failed++;
                CLI::error('  [FAIL] Interactive Reader check failed.');
            }
        } catch (\Throwable $e) {
            $failed++;
            CLI::error('  [FAIL] Test 12 error: ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        } finally {
            if (! empty($createdAnnIds)) {
                $db->table('regulation_reader_annotations')->whereIn('id', $createdAnnIds)->delete();
            }
        }

        CLI::newLine();
        CLI::write("==================================================================", 'yellow');
        CLI::write("TEST RESULTS: {$passed} Passed, {$failed} Failed", $failed > 0 ? 'red' : 'green');
        CLI::write("==================================================================", 'yellow');

        return $failed > 0 ? 1 : 0;
    }
}
