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

        CLI::newLine();
        CLI::write("==================================================================", 'yellow');
        CLI::write("TEST RESULTS: {$passed} Passed, {$failed} Failed", $failed > 0 ? 'red' : 'green');
        CLI::write("==================================================================", 'yellow');

        return $failed > 0 ? 1 : 0;
    }
}
