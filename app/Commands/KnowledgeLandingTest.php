<?php

namespace App\Commands;

use App\Controllers\Landing\BungaRampaiController;
use App\Models\Knowledge\BookmarkModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class KnowledgeLandingTest extends BaseCommand
{
    protected $group       = 'Testing';
    protected $name        = 'knowledge:test';
    protected $description = 'Comprehensive test suite for Bunga Rampai landing pages, catalog pagination, details, download, and bookmark integration.';
    protected $usage       = 'knowledge:test';

    public function run(array $params): int
    {
        CLI::write('==================================================================', 'yellow');
        CLI::write('     TEST SUITE: BUNGA RAMPAI LANDING, CATALOG & BOOKMARK SYSTEM  ', 'yellow');
        CLI::write('==================================================================', 'yellow');
        CLI::newLine();

        $session = service('session');
        $passed  = 0;
        $failed  = 0;

        $controller = new BungaRampaiController();

        // -------------------------------------------------------------
        // TEST 1: Public Guest Browsing (/bunga-rampai)
        // -------------------------------------------------------------
        CLI::write('>>> TEST 1: Public Guest Browsing (/bunga-rampai)', 'cyan');
        $session->set([
            'isLoggedIn' => false,
            'user_id'    => 0,
        ]);

        $htmlGuest = $controller->index();

        $guestChecks = [
            'Section Title'         => 'Bunga Rampai PBJ Lampung',
            'Inline Search Bar'     => 'evt-inline-search',
            'Category Nav Tabs'     => 'kr-gal-tabs',
            'Mobile AppBar'         => 'evt-mob-appbar',
            'Multimedia Hub'        => 'Multimedia &amp; Galeri PBJ',
            'Artikel Terbaru'       => 'Artikel &amp; Opini PBJ',
            'Studi Kasus'           => 'Studi Kasus &amp; Mitigasi Risiko',
            'Template Dokumen'      => 'Template Dokumen PBJ',
            'FAQ Accordion Preview' => 'Tanya Jawab Populer (FAQ PBJ)',
        ];

        foreach ($guestChecks as $label => $needle) {
            if (str_contains($htmlGuest, $needle)) {
                CLI::write("  [OK] Guest Index: {$label} rendered successfully", 'green');
                $passed++;
            } else {
                CLI::write("  [FAIL] Guest Index: {$label} missing", 'red');
                $failed++;
            }
        }

        if (! str_contains($htmlGuest, 'carousel-indicators')) {
            CLI::write('  [OK] Guest Index: Zero per-item hero carousel rendered', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Guest Index: Stale hero carousel indicators detected', 'red');
            $failed++;
        }

        // Verify bookmark button is hidden for guest
        if (! str_contains($htmlGuest, 'class="arena-bookmark-form')) {
            CLI::write('  [OK] Guest Index: Bookmark forms hidden cleanly for public visitor', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Guest Index: Bookmark form visible to unauthenticated visitor', 'red');
            $failed++;
        }

        // -------------------------------------------------------------
        // TEST 2: Logged-in User Browsing with Bookmarks
        // -------------------------------------------------------------
        CLI::write('>>> TEST 2: Logged-in User Browsing with Bookmark Buttons', 'cyan');
        $session->set([
            'isLoggedIn' => true,
            'user_id'    => 14,
            'user_role'  => 'admin',
        ]);

        $htmlAuth = $controller->index();
        if (str_contains($htmlAuth, 'class="arena-bookmark-form')) {
            CLI::write('  [OK] Logged-in Index: Bookmark buttons rendered on showcase cards', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Logged-in Index: Bookmark buttons missing for authenticated user', 'red');
            $failed++;
        }

        // -------------------------------------------------------------
        // TEST 3: Catalog Pages & Filtering
        // -------------------------------------------------------------
        CLI::write('>>> TEST 3: Sub-Menu Catalogs with Pagination & Filtering', 'cyan');

        // Articles catalog
        $htmlArticles = $controller->articles();
        if (str_contains($htmlArticles, 'Artikel &amp; Opini <span>PBJ</span>') && str_contains($htmlArticles, 'Baca')) {
            CLI::write('  [OK] Articles Catalog: Rendered successfully with cards and search', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Articles Catalog: Render failure', 'red');
            $failed++;
        }

        // FAQs catalog
        $htmlFaqs = $controller->faqs();
        if (str_contains($htmlFaqs, 'Tanya Jawab <span>(FAQ) PBJ</span>') && str_contains($htmlFaqs, 'krCatalogFaqAccordion')) {
            CLI::write('  [OK] FAQs Catalog: Rendered successfully with interactive accordions', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] FAQs Catalog: Render failure', 'red');
            $failed++;
        }

        // Case studies catalog
        $htmlCases = $controller->caseStudies();
        if (str_contains($htmlCases, 'Studi Kasus <span>Lapangan</span>')) {
            CLI::write('  [OK] Case Studies Catalog: Rendered successfully with cards', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Case Studies Catalog: Render failure', 'red');
            $failed++;
        }

        // Templates catalog
        $htmlTemplates = $controller->templates();
        if (str_contains($htmlTemplates, 'Template Dokumen <span>PBJ</span>') && str_contains($htmlTemplates, 'Unduh')) {
            CLI::write('  [OK] Templates Catalog: Rendered successfully with download buttons', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Templates Catalog: Render failure', 'red');
            $failed++;
        }

        // Media catalog
        $htmlMedia = $controller->media();
        if (str_contains($htmlMedia, 'Media &amp; Infografik <span>PBJ</span>')) {
            CLI::write('  [OK] Media Catalog: Rendered successfully with infographics', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Media Catalog: Render failure', 'red');
            $failed++;
        }

        // Videos catalog
        $htmlVideos = $controller->videos();
        if (str_contains($htmlVideos, 'Video Pembelajaran <span>PBJ</span>')) {
            CLI::write('  [OK] Videos Catalog: Rendered successfully with video cards', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Videos Catalog: Render failure', 'red');
            $failed++;
        }

        // Gallery catalog
        $htmlGallery = $controller->gallery();
        if (str_contains($htmlGallery, 'Galeri Dokumentasi <span>Kegiatan</span>')) {
            CLI::write('  [OK] Gallery Catalog: Rendered successfully with photo grid', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Gallery Catalog: Render failure', 'red');
            $failed++;
        }

        // Multimedia catalog (Integrated Unified Page)
        $htmlMultimedia = $controller->multimedia();
        if (str_contains($htmlMultimedia, 'Multimedia &amp; Galeri <span>PBJ</span>') && str_contains($htmlMultimedia, 'evt-mob-appbar')) {
            CLI::write('  [OK] Multimedia Catalog: Unified page rendered cleanly with mobile appbar & filters', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Multimedia Catalog: Render failure', 'red');
            $failed++;
        }

        // -------------------------------------------------------------
        // TEST 4: Detail Pages & File Download
        // -------------------------------------------------------------
        CLI::write('>>> TEST 4: Detail Pages & Template File Download', 'cyan');

        $db = db_connect();

        // 4.1 Article Detail
        $sampleArticle = $db->table('knowledge_articles')
            ->where('type', 'article')
            ->where('workflow_status', 'published')
            ->where('visibility', 'public')
            ->where('deleted_at IS NULL', null, false)
            ->get()->getRowArray();

        if ($sampleArticle) {
            $htmlArtDetail = $controller->articleDetail($sampleArticle['slug']);
            if (str_contains($htmlArtDetail, $sampleArticle['title']) && str_contains($htmlArtDetail, 'Referensi Terverifikasi')) {
                CLI::write("  [OK] Article Detail: '{$sampleArticle['title']}' rendered successfully", 'green');
                $passed++;
            } else {
                CLI::write("  [FAIL] Article Detail: Missing title or metadata", 'red');
                $failed++;
            }
        }

        // 4.2 Case Study Detail
        $sampleCase = $db->table('knowledge_articles')
            ->where('type', 'case_study')
            ->where('workflow_status', 'published')
            ->where('visibility', 'public')
            ->where('deleted_at IS NULL', null, false)
            ->get()->getRowArray();

        if ($sampleCase) {
            $htmlCaseDetail = $controller->caseStudyDetail($sampleCase['slug']);
            if (str_contains($htmlCaseDetail, $sampleCase['title']) && str_contains($htmlCaseDetail, 'Ringkasan Materi')) {
                CLI::write("  [OK] Case Study Detail: '{$sampleCase['title']}' rendered successfully", 'green');
                $passed++;
            } else {
                CLI::write("  [FAIL] Case Study Detail: Missing title or summary", 'red');
                $failed++;
            }
        }

        // 4.3 Template Detail
        $sampleTemplate = $db->table('knowledge_articles')
            ->where('type', 'template')
            ->where('workflow_status', 'published')
            ->where('visibility', 'public')
            ->where('deleted_at IS NULL', null, false)
            ->get()->getRowArray();

        if ($sampleTemplate) {
            $htmlTplDetail = $controller->templateDetail($sampleTemplate['slug']);
            if (str_contains($htmlTplDetail, esc($sampleTemplate['title'])) && str_contains($htmlTplDetail, 'Unduh Berkas Template')) {
                CLI::write("  [OK] Template Detail: '{$sampleTemplate['title']}' rendered with Download Widget", 'green');
                $passed++;
            } else {
                CLI::write("  [FAIL] Template Detail: Download widget missing", 'red');
                $failed++;
            }

            // 4.4 Template Download Execution
            $downloadResponse = $controller->templateDownload($sampleTemplate['slug']);
            if ($downloadResponse instanceof \CodeIgniter\HTTP\DownloadResponse) {
                CLI::write("  [OK] Template Download: Successfully returns DownloadResponse for '{$sampleTemplate['slug']}'", 'green');
                $passed++;
            } else {
                CLI::write("  [FAIL] Template Download: Did not return DownloadResponse", 'red');
                $failed++;
            }
        }

        // -------------------------------------------------------------
        // TEST 5: Bookmark Toggle for Knowledge Types
        // -------------------------------------------------------------
        CLI::write('>>> TEST 5: Bookmark Data Layer Toggle Verification', 'cyan');
        $bookmarkModel = new BookmarkModel();
        $testUserId    = 14;

        $typesToTest = [
            'knowledge_article'  => $sampleArticle['id'] ?? 1,
            'knowledge_case'     => $sampleCase['id'] ?? 1,
            'knowledge_template' => $sampleTemplate['id'] ?? 1,
        ];

        foreach ($typesToTest as $type => $id) {
            // Remove first if exists
            $db->table('bookmarks')->where(['user_id' => $testUserId, 'bookmarkable_type' => $type, 'bookmarkable_id' => $id])->delete();

            // Insert
            $db->table('bookmarks')->insert([
                'user_id'           => $testUserId,
                'bookmarkable_type' => $type,
                'bookmarkable_id'   => $id,
                'created_at'        => date('Y-m-d H:i:s'),
            ]);
            $exists = $bookmarkModel->exists($testUserId, $type, $id);

            // Delete
            $db->table('bookmarks')->where(['user_id' => $testUserId, 'bookmarkable_type' => $type, 'bookmarkable_id' => $id])->delete();
            $notExists = ! $bookmarkModel->exists($testUserId, $type, $id);

            if ($exists && $notExists) {
                CLI::write("  [OK] Bookmark Toggle: '{$type}' #{$id} verified", 'green');
                $passed++;
            } else {
                CLI::write("  [FAIL] Bookmark Toggle: '{$type}' toggle failed", 'red');
                $failed++;
            }
        }

        // -------------------------------------------------------------
        // TEST 6: Search Filtering & Pagination Verification
        // -------------------------------------------------------------
        CLI::write('>>> TEST 6: Keyword Search & Pagination Control Verification', 'cyan');

        // 6.1 Query filtering on articles (?q=HPS)
        $_GET['q'] = 'HPS';
        $htmlSearch = $controller->articles();
        if (str_contains($htmlSearch, 'HPS')) {
            CLI::write('  [OK] Query Search: Articles filtered by "HPS" successfully', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Query Search: Articles filtering failed', 'red');
            $failed++;
        }

        // 6.2 Query filtering on templates (?q=KAK)
        $_GET['q'] = 'KAK';
        $htmlTplSearch = $controller->templates();
        if (str_contains($htmlTplSearch, 'KAK')) {
            CLI::write('  [OK] Query Search: Templates filtered by "KAK" successfully', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Query Search: Templates filtering failed', 'red');
            $failed++;
        }

        // 6.3 Empty search query result
        $_GET['q'] = 'xyznonexistentpbjquery123';
        $htmlEmptySearch = $controller->articles();
        if (str_contains($htmlEmptySearch, 'Konten Tidak Ditemukan') && str_contains($htmlEmptySearch, 'Tampilkan Semua')) {
            CLI::write('  [OK] Empty Search: Friendly empty state with reset button displayed', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Empty Search: Expected empty state missing', 'red');
            $failed++;
        }
        unset($_GET['q']);

        // -------------------------------------------------------------
        // TEST 7: Multimedia Galeri PBJ (3:4 & 9:16, Multi-Slide & Full View)
        // -------------------------------------------------------------
        CLI::write('>>> TEST 7: Multimedia Galeri PBJ Ratios (3:4, 9:16), Multi-Slide & Admin UI', 'cyan');

        $sampleSingle = [[
            'id'           => 9001,
            'type'         => 'image',
            'aspect_ratio' => '9:16',
            'title'        => 'Single Story Test',
            'file_id'      => 1355,
            'slides_data'  => null,
        ]];
        \App\Services\ContentMediaService::enrichKnowledgeMediaItems($sampleSingle);
        if ($sampleSingle[0]['aspect_ratio'] === '9:16' && $sampleSingle[0]['slides_count'] === 1) {
            CLI::write('  [OK] ContentMediaService: Single 9:16 uploaded image keeps 1 slide (no synthetic slider)', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] ContentMediaService: Expected aspect 9:16 with slides_count=1', 'red');
            $failed++;
        }

        $sampleMulti = [[
            'id'           => 9002,
            'type'         => 'gallery',
            'aspect_ratio' => 'invalid-ratio',
            'title'        => 'Multi Slide Test',
            'file_id'      => 1355,
            'slides_data'  => json_encode([
                ['file_id' => 1355, 'url' => site_url('file/1355'), 'title' => 'Slide 1'],
                ['file_id' => 1356, 'url' => site_url('file/1356'), 'title' => 'Slide 2'],
            ]),
        ]];
        \App\Services\ContentMediaService::enrichKnowledgeMediaItems($sampleMulti);
        if ($sampleMulti[0]['aspect_ratio'] === '3:4' && $sampleMulti[0]['slides_count'] === 2) {
            CLI::write('  [OK] ContentMediaService: Multi-slide parsed accurately & invalid ratio normalized to 3:4', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] ContentMediaService: Multi-slide or default ratio failed', 'red');
            $failed++;
        }

        $htmlMultimedia = $controller->multimedia();
        if (str_contains($htmlMultimedia, 'kr-media-stage--3x4')
            && str_contains($htmlMultimedia, 'modalRatioBadge')
            && str_contains($htmlMultimedia, 'modalThumbStrip')
            && str_contains($htmlMultimedia, 'krStepCardSlide')) {
            CLI::write('  [OK] Landing Multimedia Gallery: Ratio stages, inline card slider & adaptive Full View modal rendered', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Landing Multimedia Gallery: Ratio stage or Full View slider markup missing', 'red');
            $failed++;
        }

        $session->set([
            'isLoggedIn' => true,
            'user_id'    => 14,
            'roles'      => ['super_administrator'],
        ]);
        $adminCtrl = new \App\Controllers\Workspace\AdminKnowledgeController();
        $adminReq  = (new \CodeIgniter\HTTP\IncomingRequest(config('App'), new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/bunga-rampai/media'), null, new \CodeIgniter\HTTP\UserAgent()))->withMethod('GET');
        \Config\Services::injectMock('request', $adminReq);
        $adminCtrl->initController($adminReq, \Config\Services::response(), \Config\Services::logger());
        $adminMediaHtml = $adminCtrl->media();
        if (str_contains($adminMediaHtml, 'kmRatio3x4')
            && str_contains($adminMediaHtml, 'kmRatio9x16')
            && str_contains($adminMediaHtml, 'kmSlideFiles')
            && str_contains($adminMediaHtml, 'kmPreviewStage')) {
            CLI::write('  [OK] Admin Media Studio: 3:4 & 9:16 selector, multi-image uploader & live preview slider rendered', 'green');
            $passed++;
        } else {
            CLI::write('  [FAIL] Admin Media Studio: Missing ratio selector or preview slider markup', 'red');
            $failed++;
        }

        CLI::newLine();
        CLI::write('==================================================================', 'yellow');
        CLI::write("TEST RESULTS: {$passed} Passed, {$failed} Failed", $failed === 0 ? 'green' : 'red');
        CLI::write('==================================================================', 'yellow');

        return $failed === 0 ? 0 : 1;
    }
}
