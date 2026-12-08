<?php

namespace App\Commands;

use App\Controllers\Landing\EventPublicController;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use CodeIgniter\Exceptions\PageNotFoundException;

class EventLandingTest extends BaseCommand
{
    protected $group       = 'Testing';
    protected $name        = 'event:landing:test';
    protected $description = 'Comprehensive test suite for the redesigned BegawiPengadaan Event & Agenda Landing Page';
    protected $usage       = 'event:landing:test';

    private int $passed = 0;
    private int $failed = 0;

    public function run(array $params): int
    {
        CLI::write("==================================================================", "cyan");
        CLI::write("    BEGAWIPBJ EVENT & AGENDA LANDING — COMPREHENSIVE TEST SUITE   ", "cyan");
        CLI::write("==================================================================", "cyan");
        CLI::newLine();

        // 1. Test Event Index Rendering
        $html = '';
        $this->testModule("Event Controller Index Execution", function () use (&$html) {
            $siteUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'event');
            $request = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $siteUri, null, new \CodeIgniter\HTTP\UserAgent());
            \Config\Services::injectMock('request', $request);

            $controller = new EventPublicController();
            $controller->initController($request, service('response'), service('logger'));

            $html = $controller->index();
            $this->assert(is_string($html) && strlen($html) > 1000, "Event index HTML output produced and length > 1000 chars");
        });

        // 2. Test Hero Banner & Search
        $this->testModule("Hero Banner, Search & Breadcrumb", function () use ($html) {
            $this->assert(str_contains($html, 'Galeri Event') || str_contains($html, 'Agenda'), "Editorial gallery header title present");
            $this->assert(str_contains($html, 'Pengadaan Barang') || str_contains($html, 'PBJ') || str_contains($html, 'Lampung'), "Hero subtitle present");
            $this->assert(str_contains($html, 'evt-inline-search'), "Hero search form present");
            $this->assert(str_contains($html, 'Beranda'), "Breadcrumb beranda present");
        });

        // 3. Test Live Header Summary Stats
        $this->testModule("Live Header Summary Stats", function () use ($html) {
            $this->assert(str_contains($html, 'agenda'), "Total Events summary counter present");
            $this->assert(str_contains($html, 'dibuka'), "Open Registration summary link present");
            $this->assert(str_contains($html, 'evt-gal-head__count'), "Header stats container present");
        });

        // 4. Test View Mode Tabs & Dropdown Filters
        $this->testModule("View Mode Tabs & Filter Dropdowns", function () use ($html) {
            $this->assert(str_contains($html, 'Galeri'), "Gallery view tab present");
            $this->assert(str_contains($html, 'Mendatang'), "Upcoming agenda tab present");
            $this->assert(str_contains($html, 'Kalender'), "Calendar tab present");
            $this->assert(str_contains($html, 'evt-dd-btn'), "Filter dropdown controls present");
        });

        // 5. Test Agenda & Calendar Routes
        $this->testModule("Agenda & Calendar Route Execution", function () {
            $siteUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'event/agenda');
            $request = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $siteUri, null, new \CodeIgniter\HTTP\UserAgent());
            \Config\Services::injectMock('request', $request);

            $controller = new EventPublicController();
            $controller->initController($request, service('response'), service('logger'));

            $agendaHtml = $controller->agenda();
            $this->assert(is_string($agendaHtml) && strlen($agendaHtml) > 1000, "Agenda page rendered");

            $calHtml = $controller->calendar();
            $this->assert(is_string($calHtml) && strlen($calHtml) > 1000, "Calendar page rendered");
            $this->assert(str_contains($calHtml, 'Kalender Kegiatan'), "Calendar title rendered");
        });

        // 6. Test Event Detail Page Rendering
        $this->testModule("Event Detail Page Execution (/event/{slug})", function () {
            $db = db_connect();
            $event = $db->table('events')->where('visibility', 'public')->where('deleted_at', null)->get()->getRowArray();
            $this->assert(! empty($event), "At least one public event found in DB");

            $siteUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'event/' . $event['slug']);
            $request = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $siteUri, null, new \CodeIgniter\HTTP\UserAgent());
            \Config\Services::injectMock('request', $request);

            $controller = new EventPublicController();
            $controller->initController($request, service('response'), service('logger'));

            $detailHtml = $controller->detail($event['slug']);
            $this->assert(is_string($detailHtml) && strlen($detailHtml) > 1000, "Detail page rendered");
            $this->assert(str_contains($detailHtml, esc($event['title'])), "Event title present in detail view");
            $this->assert(str_contains($detailHtml, 'Susunan Acara'), "Rundown section present");
            $this->assert(str_contains($detailHtml, 'evt-registration-box') || str_contains($detailHtml, 'Daftar Sekarang'), "Registration widget present");
            $this->assert(str_contains($detailHtml, 'Narasumber'), "Speakers section present");
            $this->assert(str_contains($detailHtml, 'Fasilitas Peserta'), "Facilities section present");
        });

        // 7. Test 404 Exception Handling for Invalid Slugs
        $this->testModule("404 Exception Handling for Invalid Event Slugs", function () {
            $siteUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'event/non-existent-event-slug');
            $request = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $siteUri, null, new \CodeIgniter\HTTP\UserAgent());
            \Config\Services::injectMock('request', $request);

            $controller = new EventPublicController();
            $controller->initController($request, service('response'), service('logger'));

            $caught = false;
            try {
                $controller->detail('non-existent-event-slug-xyz');
            } catch (PageNotFoundException $e) {
                $caught = true;
            }
            $this->assert($caught, "PageNotFoundException thrown for invalid event slug");
        });

        // 8. Test Navigation Header Link for Event & Agenda
        $this->testModule("Navigation Header Link & Catalog Sub-Routes for Event", function () use ($html) {
            $headerFile  = APPPATH . 'Views/landing/components/header.php';
            $content     = file_get_contents($headerFile);
            $decodedHtml = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $this->assert(str_contains($content, "site_url('event')") && str_contains($content, 'Event &amp; Agenda'), "Header Event & Agenda navigation link present");
            $this->assert(str_contains($decodedHtml, 'event/agenda'), "Agenda Mendatang tab link present in catalog");
            $this->assert(str_contains($decodedHtml, 'event/kalender'), "Kalender Kegiatan tab link present in catalog");
            $this->assert(str_contains($decodedHtml, 'tipe=webinar') || str_contains($html, 'Webinar'), "Event type filter option present");
        });

        // 9. Test Registration Window Independence from Event Execution Schedule (start_at/end_at vs registration_open_at/close_at)
        $this->testModule("Registration Window Independence (Post-Event Open & Pre-Event Closed)", function () {
            $db = db_connect();
            $comm = new \App\Services\Communication\CommunicationService();
            $ts = time();
            $adminId = (int) ($db->table('users')->select('id')->orderBy('id', 'ASC')->get()->getRowArray()['id'] ?? 1);

            $pastEventId = 0;
            $futureEventClosedId = 0;
            try {
                // Case A: Past event (end_at < now) with Self-Paced active (extended_until in future)
                $pastEventId = $comm->createEvent([
                    'title'                 => 'Uji Pendaftaran Pasca Acara ' . $ts,
                    'type'                  => 'webinar',
                    'mode'                  => 'online',
                    'status'                => 'finished',
                    'visibility'            => 'public',
                    'start_at'              => date('Y-m-d H:i:s', strtotime('-2 days')),
                    'end_at'                => date('Y-m-d H:i:s', strtotime('-1 day')),
                    'registration_open_at'  => date('Y-m-d H:i:s', strtotime('-3 days')),
                    'registration_close_at' => date('Y-m-d H:i:s', strtotime('-1 day')),
                    'capacity'              => 50,
                ], $adminId);
                (new \App\Services\EventAssessmentService())->saveAssessmentConfig($pastEventId, [
                    'jp'         => 4,
                    'self_paced' => [
                        'enabled'        => true,
                        'extended_until' => date('Y-m-d H:i:s', strtotime('+7 days')),
                    ],
                ], $adminId);
                $pastEvt = $db->table('events')->where('id', $pastEventId)->get()->getRowArray();

                // Case B: Event tomorrow (start_at > now), registration_close_at already expired
                $futureEventClosedId = $comm->createEvent([
                    'title'                 => 'Uji Tutup Pendaftaran Pra Acara ' . $ts,
                    'type'                  => 'webinar',
                    'mode'                  => 'online',
                    'status'                => 'open_registration',
                    'visibility'            => 'public',
                    'start_at'              => date('Y-m-d H:i:s', strtotime('+2 days')),
                    'end_at'                => date('Y-m-d H:i:s', strtotime('+3 days')),
                    'registration_open_at'  => date('Y-m-d H:i:s', strtotime('-3 days')),
                    'registration_close_at' => date('Y-m-d H:i:s', strtotime('-1 hour')),
                    'capacity'              => 50,
                ], $adminId);
                $futureEvt = $db->table('events')->where('id', $futureEventClosedId)->get()->getRowArray();

                $siteUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'event/' . $pastEvt['slug']);
                $reqGet = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $siteUri, null, new \CodeIgniter\HTTP\UserAgent());
                \Config\Services::injectMock('request', $reqGet);
                session()->set(['isLoggedIn' => true, 'user_id' => $adminId]);

                $ctrlA = new EventPublicController();
                $ctrlA->initController($reqGet, service('response'), service('logger'));
                $htmlA = $ctrlA->detail($pastEvt['slug']);
                $this->assert(str_contains($htmlA, 'Daftar Sekarang (Gratis)') || str_contains($htmlA, 'Pembelajaran Mandiri'), "Past self-paced event renders Register button");

                $reqPost = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $siteUri, null, new \CodeIgniter\HTTP\UserAgent());
                $reqPost->setMethod('POST');
                \Config\Services::injectMock('request', $reqPost);
                $ctrlPostA = new EventPublicController();
                $ctrlPostA->initController($reqPost, service('response'), service('logger'));
                $ctrlPostA->register($pastEvt['slug']);
                $regA = $db->table('event_registrations')->where(['event_id' => $pastEventId, 'user_id' => $adminId])->get()->getRowArray();
                $this->assert($regA !== null && $regA['status'] === 'registered', "Past self-paced event accepts registration into DB");

                $ctrlB = new EventPublicController();
                $ctrlB->initController($reqGet, service('response'), service('logger'));
                $htmlB = $ctrlB->detail($futureEvt['slug']);
                $this->assert(str_contains($htmlB, 'Pendaftaran Ditutup') && ! str_contains($htmlB, 'Daftar Sekarang (Gratis)'), "Upcoming event with expired registration_close_at shows Closed banner");

                $ctrlPostB = new EventPublicController();
                $ctrlPostB->initController($reqPost, service('response'), service('logger'));
                $ctrlPostB->register($futureEvt['slug']);
                $regB = $db->table('event_registrations')->where(['event_id' => $futureEventClosedId, 'user_id' => $adminId])->get()->getRowArray();
                $this->assert($regB === null, "Upcoming event with expired registration_close_at blocks registration");
            } finally {
                if ($pastEventId) {
                    $db->table('file_assets')->where('resource_id', $pastEventId)->whereIn('resource_type', ['event_assessment', 'event_material', 'event_rundown'])->delete();
                    $db->table('event_registrations')->where('event_id', $pastEventId)->delete();
                    $db->table('events')->where('id', $pastEventId)->delete();
                }
                if ($futureEventClosedId) {
                    $db->table('event_registrations')->where('event_id', $futureEventClosedId)->delete();
                    $db->table('events')->where('id', $futureEventClosedId)->delete();
                }
                session()->set(['isLoggedIn' => false, 'user_id' => null]);
            }
        });

        CLI::newLine();
        CLI::write("==================================================================", "cyan");
        CLI::write("   TEST RESULTS: {$this->passed} PASSED, {$this->failed} FAILED", $this->failed === 0 ? "green" : "red");
        CLI::write("==================================================================", "cyan");

        return $this->failed === 0 ? 0 : 1;
    }

    private function testModule(string $name, callable $callback): void
    {
        try {
            $callback();
            $this->passed++;
            CLI::write("  [PASS] {$name}", "green");
        } catch (\Throwable $e) {
            $this->failed++;
            CLI::write("  [FAIL] {$name} - " . $e->getMessage(), "red");
        }
    }

    private function assert(bool $condition, string $message): void
    {
        if (! $condition) {
            throw new \RuntimeException($message);
        }
    }
}
