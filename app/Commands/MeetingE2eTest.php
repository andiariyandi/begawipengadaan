<?php

namespace App\Commands;

use App\Controllers\Landing\EventPublicController;
use App\Controllers\Workspace\AdminEventController;
use App\Controllers\Workspace\ParticipantController;
use App\Services\Communication\CommunicationService;
use App\Services\Communication\MeetingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class MeetingE2eTest extends BaseCommand
{
    protected $group       = 'Testing';
    protected $name        = 'meeting:e2e:test';
    protected $description = 'End-to-end verification for Rapat Kedinasan integrated module (open/closed, QR/code, User+OPD invites, manual roster order, polling, notulen, RTL, print views)';

    private int $passed = 0;
    private int $failed = 0;

    public function run(array $params): int
    {
        CLI::write('==================================================================', 'cyan');
        CLI::write('   RAPAT KEDINASAN TERINTEGRASI — END-TO-END VERIFICATION SUITE   ', 'cyan');
        CLI::write('==================================================================', 'cyan');
        CLI::newLine();

        $db          = db_connect();
        $comm        = new CommunicationService();
        $meetingSvc  = new MeetingService($db);
        $now         = date('Y-m-d H:i:s');
        $ts          = time() . '_' . random_int(100, 999);
        $createdUids = [];
        $eventId     = 0;
        $dupEventId  = 0;
        $otherMtgId  = 0;

        try {
            $adminRow = $db->table('users')->where('deleted_at IS NULL')->where('account_status', 'active')->orderBy('id', 'ASC')->get()->getRowArray();
            $adminId  = (int) ($adminRow['id'] ?? 1);
            $opdRow   = $db->table('organization_units')->where('is_active', 1)->orderBy('id', 'ASC')->get()->getRowArray();
            $opdId    = (int) ($opdRow['id'] ?? 6);

            // Buat 3 user uji sementara:
            // User A: diundang individu
            // User B: diundang lewat OPD ($opdId)
            // User C: tidak diundang (non-undangan)
            $createTestUser = static function (string $prefix, string $profileType = 'asn', ?int $unitId = null) use ($db, $now, $ts, &$createdUids): int {
                $db->table('users')->insert([
                    'username'       => $prefix . '_' . $ts,
                    'name'           => strtoupper($prefix) . ' Rapat Uji ' . $ts,
                    'email'          => $prefix . '_' . $ts . '@example.com',
                    'password_hash'  => password_hash('Secret123!', PASSWORD_BCRYPT),
                    'phone'          => '08120000' . random_int(100, 999),
                    'profile_type'   => $profileType,
                    'account_status' => 'active',
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
                $uid = (int) $db->insertID();
                $createdUids[] = $uid;

                if ($profileType === 'asn') {
                    $db->table('asn_profiles')->insert([
                        'user_id'              => $uid,
                        'organization_unit_id' => $unitId,
                        'employee_identifier'  => '19900101202001' . random_int(1000, 9999),
                        'origin_type'          => 'pemprov_lampung',
                        'institution_name'     => $unitId ? 'OPD Terundang Uji' : 'Unit Eksternal Uji',
                        'position_name'        => 'Analis Pengadaan Uji',
                        'created_at'           => $now,
                        'updated_at'           => $now,
                    ]);
                }

                return $uid;
            };

            $userA = $createTestUser('mtg_user_a', 'asn', null);
            $userB = $createTestUser('mtg_user_b', 'asn', $opdId);
            $userC = $createTestUser('mtg_user_c', 'public', null);

            // TEST 1: Buat Rapat Kedinasan Tertutup tanpa sertifikat + sync undangan User & OPD
            $eventId = $comm->createEvent([
                'title'                    => 'Rakor Evaluasi PBJ E2E ' . $ts,
                'event_category'           => 'rapat',
                'type'                     => 'rapat_koordinasi',
                'organizer_name'           => 'Biro Pengadaan Barang dan Jasa Setda Provinsi Lampung',
                'meeting_access_type'      => 'closed',
                'meeting_leader_name'      => 'Kepala Biro PBJ Uji',
                'meeting_secretary_name'   => 'Notulis PBJ Uji',
                'meeting_purpose'          => 'Menyamakan persepsi paket strategis daerah.',
                'mode'                     => 'hybrid',
                'status'                   => 'open_registration',
                'visibility'               => 'public',
                'summary'                  => 'Rakor E2E Uji Tertutup.',
                'description'              => 'Pembahasan paket pengadaan.',
                'start_at'                 => date('Y-m-d H:i:s', strtotime('-30 minutes')),
                'end_at'                   => date('Y-m-d H:i:s', strtotime('+2 hours')),
                'location'                 => 'Ruang Rapat Biro PBJ',
                'meeting_url'              => 'https://zoom.us/j/9988776655',
                'certificate_enabled'      => 1, // Harus dipaksa 0 untuk Rapat Kedinasan
                'sync_meeting_invitations' => 1,
                'invite_user_ids'          => [$userA],
                'invite_opd_ids'           => [$opdId],
            ], $adminId);

            $event = $db->table('events')->where('id', $eventId)->get()->getRowArray();
            $this->assert($event !== null && $eventId > 0, 'Rapat Kedinasan berhasil dibuat di database');
            $this->assert(($event['event_category'] ?? '') === 'rapat', 'event_category tersimpan sebagai "rapat"');
            $this->assert((int) ($event['certificate_enabled'] ?? 1) === 0, 'certificate_enabled otomatis dinonaktifkan (0) pada Rapat Kedinasan');
            $this->assert(! empty($event['meeting_code']) && ! empty($event['meeting_qr_token']), 'Kode Rapat dan QR Token tergenerate otomatis');

            // TEST 2: Verifikasi tampilan Katalog Publik & Gerbang Tertutup
            $siteUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'event?kategori=rapat');
            $req     = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $siteUri, null, new \CodeIgniter\HTTP\UserAgent());
            $req->setGlobal('get', ['kategori' => 'rapat']);
            \Config\Services::injectMock('request', $req);
            $pubCtrl = new EventPublicController();
            $pubCtrl->initController($req, service('response'), service('logger'));
            $catalogHtml = $pubCtrl->index();
            $this->assert(str_contains($catalogHtml, $event['title']), 'Rapat tertutup tetap tampil pada katalog publik /event');
            $this->assert(str_contains($catalogHtml, 'Butuh Kode'), 'Label "Butuh Kode" tampil di kartu katalog rapat tertutup');

            session()->remove('meeting_unlocked_' . $eventId);
            $detailUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'event/' . $event['slug']);
            $detailReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $detailUri, null, new \CodeIgniter\HTTP\UserAgent());
            \Config\Services::injectMock('request', $detailReq);
            $pubCtrl2 = new EventPublicController();
            $pubCtrl2->initController($detailReq, service('response'), service('logger'));
            $lockedHtml = $pubCtrl2->detail($event['slug']);
            $this->assert(str_contains($lockedHtml, 'Gerbang Rapat Tertutup'), 'Halaman detail rapat tertutup menampilkan Gerbang Kode Rapat saat belum verifikasi');
            $this->assert(! str_contains($lockedHtml, 'Menyamakan persepsi paket strategis daerah.'), 'Tujuan & rincian rapat tertutup disembunyikan sebelum verifikasi kode/QR');

            // TEST 3: Verifikasi Kredensial Kode & QR + Check-in User A (By User), User B (By OPD), User C (Non-Undangan)
            $this->assert($meetingSvc->verifyMeetingCode($event, (string) $event['meeting_code']), 'Validasi Kode Rapat akurat');
            $this->assert($meetingSvc->verifyQrToken($event, (string) $event['meeting_qr_token']), 'Validasi QR Token akurat');

            $resA = $meetingSvc->enterMeeting($event, $userA, 'qr');
            $this->assert(($resA['status'] ?? '') === 'entered' && ($resA['invitation_status'] ?? '') === 'invited_user', 'User A (undangan individu via QR) otomatis masuk & hadir (invited_user)');

            sleep(1);
            $resB = $meetingSvc->enterMeeting($event, $userB, 'code');
            $this->assert(($resB['status'] ?? '') === 'entered' && ($resB['invitation_status'] ?? '') === 'invited_opd', 'User B (anggota OPD diundang via Kode) otomatis masuk & hadir (invited_opd)');

            $resC1 = $meetingSvc->enterMeeting($event, $userC, 'code');
            $this->assert(($resC1['status'] ?? '') === 'needs_uninvited_form', 'User C (non-undangan) memicu pop-up formulir alasan keikutsertaan');

            $resC2 = $meetingSvc->enterMeeting($event, $userC, 'code', [
                'representation_type'    => 'additional',
                'attendance_institution' => 'Inspektorat Daerah',
                'attendance_position'    => 'Auditor Madya',
                'participation_reason'   => 'Pendampingan audit keterbukaan proses pengadaan.',
                'participant_note'       => 'Surat Tugas Uji #99',
            ]);
            $this->assert(($resC2['status'] ?? '') === 'entered' && ($resC2['invitation_status'] ?? '') === 'uninvited', 'User C langsung diterima & hadir dengan penanda status uninvited setelah isi form alasan');

            // TEST 4: Live Attendance & Pengurutan Daftar Hadir Manual + Timestamp
            $live = $meetingSvc->getLiveMeetingSummary($eventId);
            $this->assert((int) ($live['total_present'] ?? 0) === 3, 'Live Attendance menghitung total 3 peserta hadir');
            $this->assert((int) ($live['uninvited_present_count'] ?? 0) === 1, 'Live Attendance memisahkan 1 peserta non-undangan');

            $regCId = (int) ($resC2['registration_id'] ?? 0);
            $meetingSvc->saveManualOrders($eventId, [$regCId => 1], $adminId);
            $ordered = $meetingSvc->listOrderedParticipants($eventId);
            $this->assert(count($ordered) === 3 && (int) ($ordered[0]['user_id'] ?? 0) === $userC, 'Urutan manual #1 menempatkan User C di baris pertama');
            $this->assert((int) ($ordered[1]['user_id'] ?? 0) === $userA && (int) ($ordered[2]['user_id'] ?? 0) === $userB, 'Peserta tanpa urutan manual (User A -> User B) otomatis terurut berdasar waktu hadir');

            // TEST 5: Polling Keputusan Rapat + Vote + Hasil
            $pollId = $meetingSvc->createPoll($eventId, 'Setujui Jadwal Penayangan RUP?', ['Setuju Januari', 'Tunda Februari'], false, false, 'open', null, $adminId);
            $polls  = $meetingSvc->listPollsWithResults($eventId);
            $opt1Id = (int) ($polls[0]['options'][0]['id'] ?? 0);
            $meetingSvc->castVote($eventId, $pollId, $userA, [$opt1Id]);
            $meetingSvc->castVote($eventId, $pollId, $userB, [$opt1Id]);
            $pollsAfter = $meetingSvc->listPollsWithResults($eventId, $userA);
            $this->assert((int) ($pollsAfter[0]['options'][0]['vote_count'] ?? 0) === 2 && (float) ($pollsAfter[0]['options'][0]['percentage'] ?? 0) === 100.0, 'Hasil voting polling (2 suara = 100%) terhitung akurat');

            // TEST 6: Notulen, Berita Acara, Matriks RTL & Checklist 3 Fase
            $meetingSvc->saveMinutes($eventId, [
                'status'             => 'published',
                'leader_name'        => 'Kepala Biro PBJ Uji',
                'secretary_name'     => 'Notulis PBJ Uji',
                'summary_conclusion' => 'Seluruh OPD sepakat mempercepat upload RUP.',
                'formal_decisions'   => '1. Tenggat pengisian RUP paling lambat pekan ke-2.',
                'ba_enabled'         => 1,
                'ba_number'          => 'BA/001/PBJ/2026',
                'ba_date'            => date('Y-m-d'),
                'ba_notes'           => 'Berita acara kesepakatan rapat.',
                'discussions'        => [
                    ['topic' => 'Evaluasi RUP', 'presenter' => 'Kabag Pengelolaan PBJ', 'notes' => 'Diskusi berjalan lancar', 'decision' => 'Finalisasi segera'],
                ],
            ], $adminId);

            $rtlId = $meetingSvc->saveActionItem($eventId, [
                'title'                    => 'Finalisasi Rekap Paket Strategis',
                'pic_organization_unit_id' => $opdId,
                'due_date'                 => date('Y-m-d', strtotime('+7 days')),
                'progress_status'          => 'in_progress',
            ], null, $adminId);
            $this->assert($rtlId > 0, 'Item Matriks RTL berhasil disimpan');

            $chk = $meetingSvc->getAdministrativeChecklist($eventId);
            $this->assert(! empty($chk['phases']['before']['items'][2]['done']), 'Checklist Sebelum Rapat: Daftar Undangan tercentang otomatis');
            $this->assert(! empty($chk['phases']['during']['items'][0]['done']), 'Checklist Saat Rapat: Daftar Hadir tercentang otomatis');
            $this->assert(! empty($chk['phases']['after']['items'][2]['done']), 'Checklist Setelah Rapat: Matriks RTL tercentang otomatis');

            // TEST 7: Render View Cetak Dokumen Administrasi Rapat (Daftar Hadir + Notulen + Laporan Lengkap)
            $printHtml = view('main/workspace/pages/admin/event/print_meeting_document', [
                'docType'      => 'laporan_lengkap',
                'event'        => $event,
                'rundownItems' => [],
                'invitations'  => $meetingSvc->listInvitations($eventId),
                'participants' => $ordered,
                'liveSummary'  => $live,
                'polls'        => $pollsAfter,
                'materials'    => [],
                'docs'         => [],
                'minutes'      => $meetingSvc->getMinutes($eventId, $event),
                'rtlItems'     => $meetingSvc->listActionItems($eventId),
                'checklist'    => $chk,
                'operatorName' => 'Penguji Sistem',
            ]);
            $this->assert(str_contains($printHtml, 'Laporan Pelaksanaan Rapat Kedinasan Terpadu') && str_contains($printHtml, 'Finalisasi Rekap Paket Strategis'), 'Render dokumen cetak Bundel Laporan Lengkap memuat daftar hadir, notulen, polling & RTL');

            // TEST 8: Workspace Quick Check-In dengan Kode Rapat (submitAttendanceCode) untuk anggota OPD (userD)
            $userD = $createTestUser('mtg_user_d', 'asn', $opdId);
            session()->set([
                'isLoggedIn' => true,
                'user_id'    => $userD,
                'roles'      => ['peserta'],
            ]);
            $codeUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/peserta/presensi-kode');
            $codeReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $codeUri, null, new \CodeIgniter\HTTP\UserAgent());
            $codeReq->setMethod('post');
            $codeReq->setGlobal('post', ['attendance_code' => (string) $event['meeting_code']]);
            \Config\Services::injectMock('request', $codeReq);
            $partCtrl = new ParticipantController();
            $partCtrl->initController($codeReq, service('response'), service('logger'));
            $partCtrl->submitAttendanceCode();
            $regD = $db->table('event_registrations')
                ->where('event_id', $eventId)
                ->where('user_id', $userD)
                ->get()->getRowArray();
            $attD = $regD ? $db->table('attendances')->where('event_registration_id', (int) $regD['id'])->get()->getRowArray() : null;
            $this->assert($regD !== null && $attD !== null && ($regD['invitation_status'] ?? '') === 'invited_opd', 'submitAttendanceCode() menerima Kode Rapat & mencatat kehadiran peserta OPD');

            // TEST 9: Salin Hasil Polling ke Keputusan Notulen (AdminEventController::copyPollToMinutes)
            session()->set([
                'isLoggedIn' => true,
                'user_id'    => $adminId,
                'roles'      => ['administrator'],
            ]);
            $copyUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/event/' . $eventId . '/meeting/polls/' . $pollId . '/copy-minutes');
            $copyReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $copyUri, null, new \CodeIgniter\HTTP\UserAgent());
            $copyReq->setMethod('post');
            \Config\Services::injectMock('request', $copyReq);
            $adminCtrl = new AdminEventController();
            $adminCtrl->initController($copyReq, service('response'), service('logger'));
            $adminCtrl->copyPollToMinutes($eventId, $pollId);
            $minAfterPoll = $meetingSvc->getMinutes($eventId, $event);
            $this->assert(str_contains((string) ($minAfterPoll['formal_decisions'] ?? ''), '[Hasil Polling] Setujui Jadwal Penayangan RUP?'), 'copyPollToMinutes() menyalin rekap hasil polling ke Keputusan Notulen');

            // TEST 10: Update Progres RTL oleh PIC Anggota OPD (ParticipantController::updateMeetingRtlProgress)
            session()->set([
                'isLoggedIn' => true,
                'user_id'    => $userB,
                'roles'      => ['peserta'],
            ]);
            $rtlUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/peserta/event-saya/' . $event['slug'] . '/rtl/progres');
            $rtlReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $rtlUri, null, new \CodeIgniter\HTTP\UserAgent());
            $rtlReq->setMethod('post');
            $rtlReq->setGlobal('post', [
                'item_id'         => (string) $rtlId,
                'progress_status' => 'completed',
                'progress_note'   => 'Rekap RUP sudah diunggah lengkap di SIRUP.',
            ]);
            \Config\Services::injectMock('request', $rtlReq);
            $partCtrl2 = new ParticipantController();
            $partCtrl2->initController($rtlReq, service('response'), service('logger'));
            $partCtrl2->updateMeetingRtlProgress((string) $event['slug']);
            $rtlUpdated = $db->table('meeting_action_items')->where('id', $rtlId)->get()->getRowArray();
            $this->assert(($rtlUpdated['progress_status'] ?? '') === 'completed' && ($rtlUpdated['progress_note'] ?? '') === 'Rekap RUP sudah diunggah lengkap di SIRUP.', 'PIC anggota OPD berhasil memperbarui progres RTL menjadi Selesai + catatan');

            // TEST 11: Duplikasi Rapat Kedinasan mempertahankan field rapat & undangan dengan kode baru (AdminEventController::duplicateEvent)
            session()->set([
                'isLoggedIn' => true,
                'user_id'    => $adminId,
                'roles'      => ['administrator'],
            ]);
            $dupUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/event/' . $eventId . '/duplicate');
            $dupReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $dupUri, null, new \CodeIgniter\HTTP\UserAgent());
            $dupReq->setMethod('post');
            \Config\Services::injectMock('request', $dupReq);
            $adminCtrl2 = new AdminEventController();
            $adminCtrl2->initController($dupReq, service('response'), service('logger'));
            $adminCtrl2->duplicateEvent($eventId);
            $dupRow = $db->table('events')
                ->where('title', '[Salinan] ' . $event['title'])
                ->orderBy('id', 'DESC')
                ->get()->getRowArray();
            $dupEventId = (int) ($dupRow['id'] ?? 0);
            $dupInvCnt  = $dupEventId > 0 ? (int) $db->table('meeting_invitations')->where('event_id', $dupEventId)->countAllResults() : 0;
            $this->assert(
                $dupRow !== null
                && ($dupRow['event_category'] ?? '') === 'rapat'
                && (int) ($dupRow['certificate_enabled'] ?? 1) === 0
                && ! empty($dupRow['meeting_code'])
                && $dupRow['meeting_code'] !== $event['meeting_code']
                && $dupRow['meeting_qr_token'] !== $event['meeting_qr_token']
                && $dupInvCnt === 2,
                'duplicateEvent() menyalin Rapat Kedinasan, undangan User+OPD, menonaktifkan sertifikat & menghasilkan kode/QR baru'
            );

            // TEST 12: Format Tipe & Modal Share Caption Rapat vs Event Umum
            $this->assert(MeetingService::formatTypeLabel('rapat_evaluasi') === 'Rapat Evaluasi', 'MeetingService::formatTypeLabel() memetakan tipe Rapat Evaluasi');
            $rapatShareHtml = view('landing/components/_event_share_caption_modal', ['event' => $event, 'modalId' => 'testCapRapat']);
            $eventShareHtml = view('landing/components/_event_share_caption_modal', ['event' => [
                'id' => 999999, 'title' => 'Webinar PBJ Test', 'slug' => 'webinar-test',
                'event_category' => 'event', 'mode' => 'online', 'start_at' => $event['start_at'], 'end_at' => $event['end_at'],
            ], 'modalId' => 'testCapEvent']);
            $this->assert(
                str_contains($rapatShareHtml, '[UNDANGAN / INFO RAPAT KEDINASAN]')
                && ! str_contains($rapatShareHtml, (string) $event['meeting_code'])
                && str_contains($eventShareHtml, '[INFO EVENT]'),
                'Modal Share Caption memakai templat [UNDANGAN / INFO RAPAT KEDINASAN] tanpa membocorkan kode rapat & menjaga [INFO EVENT]'
            );

            // TEST 13: Pastikan event_form hanya merender 1 blok #wsRapatConfigPanel (tidak duplikat)
            session()->set([
                'isLoggedIn' => true,
                'user_id'    => $adminId,
                'roles'      => ['administrator'],
            ]);
            $formUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/event/' . $eventId . '/ubah');
            $formReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $formUri, null, new \CodeIgniter\HTTP\UserAgent());
            \Config\Services::injectMock('request', $formReq);
            $adminCtrlForm = new AdminEventController();
            $adminCtrlForm->initController($formReq, service('response'), service('logger'));
            $formHtml = $adminCtrlForm->eventForm($eventId);
            $this->assert(substr_count($formHtml, 'id="wsRapatConfigPanel"') === 1, 'event_form.php hanya merender tepat 1 panel #wsRapatConfigPanel tanpa duplikasi');

            // TEST 14: Validasi keunikan meeting_code manual antar rapat aktif
            $dupCodeCaught = false;
            try {
                $comm->createEvent([
                    'title'               => 'Rapat Uji Kode Duplikat ' . $ts,
                    'event_category'      => 'rapat',
                    'type'                => 'rapat_internal',
                    'meeting_access_type' => 'closed',
                    'meeting_code'        => (string) $event['meeting_code'],
                    'start_at'            => date('Y-m-d H:i:s', strtotime('+1 day')),
                    'end_at'              => date('Y-m-d H:i:s', strtotime('+1 day +2 hours')),
                ], $adminId);
            } catch (\InvalidArgumentException $e) {
                $dupCodeCaught = str_contains($e->getMessage(), 'sudah digunakan');
            }
            $this->assert($dupCodeCaught, 'CommunicationService menolak meeting_code manual yang duplikat dengan rapat aktif lain');

            // TEST 15: Privasi Rapat Tertutup di ICS & Halaman Detail Sebelum Verifikasi
            session()->set([
                'isLoggedIn' => false,
                'user_id'    => 0,
                'roles'      => [],
            ]);
            session()->remove('meeting_unlocked_' . $eventId);
            $icsUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'event/' . $event['slug'] . '/kalender.ics');
            $icsReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $icsUri, null, new \CodeIgniter\HTTP\UserAgent());
            \Config\Services::injectMock('request', $icsReq);
            $pubIcsCtrl = new EventPublicController();
            $pubIcsCtrl->initController($icsReq, service('response'), service('logger'));
            $icsResp = $pubIcsCtrl->downloadIcs((string) $event['slug']);
            $icsBody = (string) $icsResp->getBody();
            $this->assert(
                str_contains($icsBody, 'BEGIN:VCALENDAR')
                && ! str_contains($icsBody, 'Rakor E2E Uji Tertutup.')
                && ! str_contains($icsBody, 'Ruang Rapat Biro PBJ')
                && str_contains($icsBody, 'Dilindungi'),
                'downloadIcs() menyamarkan ringkasan dan lokasi rapat tertutup sebelum verifikasi Kode/QR'
            );

            $lockedDetailUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'event/' . $event['slug']);
            $lockedDetailReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $lockedDetailUri, null, new \CodeIgniter\HTTP\UserAgent());
            \Config\Services::injectMock('request', $lockedDetailReq);
            $pubLockedCtrl = new EventPublicController();
            $pubLockedCtrl->initController($lockedDetailReq, service('response'), service('logger'));
            $lockedDetailHtml = (string) $pubLockedCtrl->detail((string) $event['slug']);
            $this->assert(
                ! str_contains($lockedDetailHtml, 'Rakor E2E Uji Tertutup.')
                && ! str_contains($lockedDetailHtml, 'Ruang Rapat Biro PBJ')
                && str_contains($lockedDetailHtml, 'Daftar pemateri dibuka setelah kode/QR terverifikasi'),
                'Landing event_detail menyembunyikan summary, lokasi spesifik, dan pemateri saat rapat tertutup belum unlocked'
            );

            // TEST 16: Modal Caption Studio Admin dapat menyertakan Kode Rapat + Notifikasi Terbit Notulen & RTL
            $adminCapHtml = view('landing/components/_event_share_caption_modal', [
                'event'                   => $event,
                'modalId'                 => 'testAdminCapRapat',
                'allowIncludeMeetingCode' => true,
            ]);
            $this->assert(str_contains($adminCapHtml, 'evt-cap-code-toggle') && str_contains($adminCapHtml, (string) $event['meeting_code']), 'Modal Caption Studio Admin mendukung toggle sertakan Kode Rapat');

            session()->set([
                'isLoggedIn' => true,
                'user_id'    => $adminId,
                'roles'      => ['administrator'],
            ]);
            $minPostUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/event/' . $eventId . '/notulen/simpan');
            $minPostReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $minPostUri, null, new \CodeIgniter\HTTP\UserAgent());
            $minPostReq->setMethod('post');
            $minPostReq->setGlobal('post', [
                'status'              => 'published',
                'summary_conclusion'  => 'Kesimpulan final terpublikasi.',
                'formal_decisions'    => 'Keputusan final terpublikasi.',
                'notify_participants' => '1',
            ]);
            \Config\Services::injectMock('request', $minPostReq);
            $adminCtrlMin = new AdminEventController();
            $adminCtrlMin->initController($minPostReq, service('response'), service('logger'));
            $adminCtrlMin->saveMeetingMinutes($eventId);
            $notifMinCnt = $db->table('notifications')
                ->where('user_id', $userA)
                ->where('type', 'meeting_minutes_published')
                ->countAllResults();
            $this->assert($notifMinCnt > 0, 'saveMeetingMinutes() dengan notify_participants=1 mengirim notifikasi terbit notulen & RTL');

            // TEST 17: Trainer Route Redirect Parity + Dokumentasi PDF di Workspace Peserta
            session()->set([
                'isLoggedIn' => true,
                'user_id'    => $userA,
                'roles'      => ['trainer'],
            ]);
            $trVoteUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/trainer/event-saya/' . $event['slug'] . '/polling/vote');
            $trVoteReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $trVoteUri, null, new \CodeIgniter\HTTP\UserAgent());
            $trVoteReq->setMethod('post');
            $trVoteReq->setGlobal('post', ['poll_id' => (string) $pollId, 'option_id' => (string) $opt1Id]);
            \Config\Services::injectMock('request', $trVoteReq);
            $partTrainerCtrl = new ParticipantController();
            $partTrainerCtrl->initController($trVoteReq, service('response'), service('logger'));
            $trResp = $partTrainerCtrl->voteMeetingPoll((string) $event['slug']);
            $trLoc  = (string) ($trResp->getHeaderLine('Location') ?: '');
            $this->assert(str_contains($trLoc, 'workspace/trainer/event-saya/' . $event['slug']), 'voteMeetingPoll() mempertahankan konteks URL Trainer');

            $pdfDocAssetId = $db->table('file_assets')->insert([
                'disk'             => 'local',
                'path'             => 'uploads/events/documentation/sample-test.pdf',
                'original_name'    => 'notulen-scan.pdf',
                'stored_name'      => 'sample-test.pdf',
                'extension'        => 'pdf',
                'mime_type'        => 'application/pdf',
                'size_bytes'       => 1024,
                'visibility'       => 'restricted',
                'lifecycle_status' => 'available',
                'resource_type'    => 'meeting_documentation',
                'resource_id'      => $eventId,
                'uploaded_by'      => $adminId,
                'metadata'         => json_encode(['caption' => 'Lampiran Berita Acara PDF']),
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);
            $this->assert((bool) $pdfDocAssetId, 'Sample lampiran dokumentasi PDF uji tersimpan sementara');
            $detailPdfHtml = view('main/workspace/pages/detail_event', [
                'pageTitle'              => $event['title'],
                'event'                  => $event,
                'isMeeting'              => true,
                'meetingPolls'           => $pollsAfter,
                'meetingMinutes'         => $meetingSvc->getMinutes($eventId, $event),
                'meetingDocs'            => $meetingSvc->listMeetingDocumentation($eventId),
                'meetingRtlItems'        => $meetingSvc->listActionItems($eventId),
                'userOpdId'              => $opdId,
                'registration'           => ['id' => 1, 'status' => 'registered', 'registered_at' => $now],
                'isRegistrationApproved' => true,
                'attendance'             => ['status' => 'present', 'recorded_at' => $now],
                'certificate'            => null,
                'hasAttended'            => true,
                'isPresensiActive'       => false,
                'isPresensiClosed'       => false,
                'isPresensiNotOpenYet'   => false,
                'eventState'             => 'ongoing',
                'materials'              => [],
                'assessmentConfig'       => [],
                'meetingPlatform'        => ['label' => 'Zoom Meeting', 'noun' => 'Zoom Meeting', 'button' => 'Gabung Zoom'],
                'preTestAttempt'         => null,
                'postTestAttempt'        => null,
                'selfPacedProgress'      => [],
                'rundownItems'           => [],
            ]);
            $this->assert(str_contains($detailPdfHtml, 'DOKUMEN PDF') && ! str_contains($detailPdfHtml, '<img src="' . site_url('file/')), 'detail_event merender kartu ikon DOKUMEN PDF untuk lampiran non-gambar (bukan broken img)');

            // TEST 18: Validasi format/duplikat regenerateMeetingCredentials() & snapshot Mode Proyektor QR Rapat
            $regenErrFormat = false;
            try {
                $meetingSvc->regenerateMeetingCredentials($eventId, 'x1', $adminId);
            } catch (\InvalidArgumentException $e) {
                $regenErrFormat = true;
            }
            $this->assert($regenErrFormat, 'regenerateMeetingCredentials() menolak custom_code < 4 karakter');

            $otherMtgId = $comm->createEvent([
                'title'               => 'Rapat Pembanding Kode Unik ' . $ts,
                'event_category'      => 'rapat',
                'type'                => 'rapat_internal',
                'meeting_access_type' => 'closed',
                'meeting_code'        => 'RPT-UNIK99',
                'start_at'            => date('Y-m-d H:i:s', strtotime('+1 day')),
                'end_at'              => date('Y-m-d H:i:s', strtotime('+1 day +2 hours')),
            ], $adminId);
            $regenErrDup = false;
            try {
                $meetingSvc->regenerateMeetingCredentials($eventId, 'RPT-UNIK99', $adminId);
            } catch (\InvalidArgumentException $e) {
                $regenErrDup = str_contains($e->getMessage(), 'sudah digunakan');
            }
            if ($otherMtgId > 0) {
                $db->table('events')->where('id', $otherMtgId)->delete();
            }
            $this->assert($regenErrDup, 'regenerateMeetingCredentials() menolak custom_code yang bentrok dengan rapat lain');

            session()->set([
                'isLoggedIn' => true,
                'user_id'    => $adminId,
                'roles'      => ['administrator'],
            ]);
            $userInvitedNotYet = $createTestUser('mtg_user_e', 'asn', null);
            $meetingSvc->addInvitation($eventId, 'user', $userInvitedNotYet, 'Sekretaris Tim Uji', null, null, $adminId);
            $liveUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/event/' . $eventId . '/presensi/live');
            $liveReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $liveUri, null, new \CodeIgniter\HTTP\UserAgent());
            \Config\Services::injectMock('request', $liveReq);
            $adminCtrlLive = new AdminEventController();
            $adminCtrlLive->initController($liveReq, service('response'), service('logger'));
            $liveJsonResp = $adminCtrlLive->attendanceLiveStats($eventId);
            $liveJsonData = json_decode((string) $liveJsonResp->getBody(), true) ?: [];
            $unattNames   = implode(' | ', array_column((array) ($liveJsonData['unattended_list'] ?? []), 'name'));
            $this->assert(
                ! empty($liveJsonData['is_open'])
                && str_contains($unattNames, 'MTG_USER_E'),
                'attendanceLiveStats() untuk Rapat mempertahankan is_open=true & memuat target undangan belum hadir di Proyektor QR'
            );

            // TEST 19: searchMeetingInviteUsers() & penyimpanan role_label inline
            $srchUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/event/undangan/cari-user?q=mtg_user_e');
            $srchReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $srchUri, null, new \CodeIgniter\HTTP\UserAgent());
            $srchReq->setGlobal('get', ['q' => 'mtg_user_e']);
            \Config\Services::injectMock('request', $srchReq);
            $adminCtrlSrch = new AdminEventController();
            $adminCtrlSrch->initController($srchReq, service('response'), service('logger'));
            $srchResp = $adminCtrlSrch->searchMeetingInviteUsers();
            $srchData = json_decode((string) $srchResp->getBody(), true) ?: [];
            $this->assert(
                ! empty($srchData['success']) && count((array) ($srchData['users'] ?? [])) >= 1,
                'searchMeetingInviteUsers() mengembalikan akun uji melalui endpoint AJAX'
            );

            $meetingSvc->syncInvitations($eventId, [$userA, $userInvitedNotYet], [$opdId], ['user_' . $userA => 'Ketua Tim PBJ'], $adminId);
            $invAfterRole = $meetingSvc->listInvitations($eventId);
            $roleFound    = false;
            foreach ($invAfterRole as $ir) {
                if ((int) ($ir['user_id'] ?? 0) === $userA && ($ir['role_label'] ?? '') === 'Ketua Tim PBJ') {
                    $roleFound = true;
                }
            }
            $this->assert($roleFound, 'syncInvitations() menyimpan & mempertahankan role_label khusus peserta undangan');

            // TEST 20: Print Ringkasan Notulen Peserta (gagal saat draft, sukses saat published) & wsExtHidden Admin Index
            $meetingSvc->saveMinutes($eventId, ['status' => 'draft'], $adminId);
            session()->set([
                'isLoggedIn' => true,
                'user_id'    => $userA,
                'roles'      => ['peserta'],
            ]);
            $prUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/peserta/event-saya/' . $event['slug'] . '/hasil-rapat/cetak');
            $prReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $prUri, null, new \CodeIgniter\HTTP\UserAgent());
            \Config\Services::injectMock('request', $prReq);
            $partPrintDraft = new ParticipantController();
            $partPrintDraft->initController($prReq, service('response'), service('logger'));
            $draftPrResp = $partPrintDraft->printMeetingSummary((string) $event['slug']);
            $this->assert($draftPrResp instanceof \CodeIgniter\HTTP\RedirectResponse, 'printMeetingSummary() menolak akses cetak saat notulen masih draft');

            $meetingSvc->saveMinutes($eventId, ['status' => 'published', 'summary_conclusion' => 'Kesimpulan cetak peserta OK.'], $adminId);
            $partPrintPub = new ParticipantController();
            $partPrintPub->initController($prReq, service('response'), service('logger'));
            $pubPrHtml = (string) $partPrintPub->printMeetingSummary((string) $event['slug']);
            $this->assert(
                str_contains($pubPrHtml, 'Ringkasan Notulen &amp; Tindak Lanjut Rapat')
                && str_contains($pubPrHtml, 'Kesimpulan cetak peserta OK.'),
                'printMeetingSummary() merender cetakan Notulen & RTL khusus peserta saat berstatus published'
            );

            session()->set([
                'isLoggedIn' => true,
                'user_id'    => $adminId,
                'roles'      => ['administrator'],
            ]);
            $idxUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'workspace/admin/event');
            $idxReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $idxUri, null, new \CodeIgniter\HTTP\UserAgent());
            \Config\Services::injectMock('request', $idxReq);
            $adminCtrlIdx = new AdminEventController();
            $adminCtrlIdx->initController($idxReq, service('response'), service('logger'));
            $idxHtml = $adminCtrlIdx->index();
            $this->assert(str_contains($idxHtml, 'wsExtHidden') && str_contains($idxHtml, 'ws:refresh'), 'admin/event/index.php memakai wsExtHidden + ws:refresh untuk filter kategori terintegrasi paginasi');

            // TEST 21: Keamanan & Akses Tertutup (blok /daftar, rejected lock, masking katalog, hide meeting_code di PDF peserta, FileController)
            $this->assert(
                ! str_contains($catalogHtml, 'Rakor E2E Uji Tertutup.') && ! str_contains($catalogHtml, 'Ruang Rapat Biro PBJ'),
                'Katalog publik menyamarkan ringkasan dan lokasi rapat tertutup'
            );
            $this->assert(
                ! str_contains($pubPrHtml, (string) $event['meeting_code']),
                'Cetak ringkasan rapat peserta tidak membocorkan meeting_code rapat tertutup'
            );

            $userF = $createTestUser('mtg_user_f', 'asn', $opdId);
            $regBypassBefore = $db->table('event_registrations')->where(['event_id' => $eventId, 'user_id' => $userF])->countAllResults();
            session()->set(['isLoggedIn' => true, 'user_id' => $userF, 'roles' => ['peserta']]);
            $regPostUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'event/' . $event['slug'] . '/daftar');
            $regPostReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $regPostUri, null, new \CodeIgniter\HTTP\UserAgent());
            $regPostReq->setMethod('post');
            \Config\Services::injectMock('request', $regPostReq);
            $pubBypassCtrl = new EventPublicController();
            $pubBypassCtrl->initController($regPostReq, service('response'), service('logger'));
            $pubBypassCtrl->register((string) $event['slug']);
            $regBypassAfter = $db->table('event_registrations')->where(['event_id' => $eventId, 'user_id' => $userF])->countAllResults();
            $this->assert($regBypassBefore === 0 && $regBypassAfter === 0, 'POST /event/{slug}/daftar menolak pendaftaran langsung pada Rapat Kedinasan');

            $rejTestRes = null;
            $db->table('event_registrations')->where(['event_id' => $eventId, 'user_id' => $userC])->update(['status' => 'rejected']);
            $rejTestRes = $meetingSvc->enterMeeting($event, $userC, 'code');
            $userCAfter = $db->table('event_registrations')->where(['event_id' => $eventId, 'user_id' => $userC])->get()->getRowArray();
            $this->assert(($rejTestRes['status'] ?? '') === 'rejected' && ($userCAfter['status'] ?? '') === 'rejected', 'enterMeeting() menolak peserta berstatus rejected dan tidak menimpa status');

            $db->table('file_assets')->insert([
                'disk' => 'local', 'path' => 'uploads/events/dummy_assess.json', 'original_name' => 'dummy_assess.json',
                'stored_name' => 'dummy_assess.json', 'extension' => 'json', 'mime_type' => 'application/json',
                'size_bytes' => 10, 'visibility' => 'restricted', 'lifecycle_status' => 'available',
                'resource_type' => 'event_assessment', 'resource_id' => $eventId,
                'created_at' => date('Y-m-d H:i:s'), 'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $dummyAssessId = (int) $db->insertID();
            session()->set(['isLoggedIn' => true, 'user_id' => $userA, 'roles' => ['peserta']]);
            $fileUri = new \CodeIgniter\HTTP\SiteURI(config('App'), 'file/' . $dummyAssessId);
            $fileReq = new \CodeIgniter\HTTP\IncomingRequest(config('App'), $fileUri, null, new \CodeIgniter\HTTP\UserAgent());
            \Config\Services::injectMock('request', $fileReq);
            $fileCtrl = new \App\Controllers\Landing\FileController();
            $fileCtrl->initController($fileReq, service('response'), service('logger'));
            $fileResp = $fileCtrl->show($dummyAssessId);
            $this->assert($fileResp->getStatusCode() === 404, 'FileController menolak unduhan event_assessment untuk peserta terdaftar');
            $db->table('file_assets')->where('id', $dummyAssessId)->delete();

            // TEST 22: Clear discussions + disable BA/report, status archived, blok sertifikat rapat, tanggal Indonesia
            $meetingSvc->saveMinutes($eventId, [
                'status'                => 'published',
                'ba_enabled'            => '0',
                'report_enabled'        => '0',
                'discussions_submitted' => '1',
                'summary_conclusion'    => 'Uji clear discussion & disable BA OK.',
            ], $adminId);
            $minAfter = $meetingSvc->getMinutes($eventId, $event);
            $this->assert((int) $minAfter['ba_enabled'] === 0 && (int) $minAfter['report_enabled'] === 0 && $minAfter['discussion_list'] === [], 'saveMinutes() mendukung nonaktif ba_enabled/report_enabled & hapus semua topik diskusi');

            $comm->updateEvent($dupEventId, ['meeting_access_type' => 'open', 'status' => 'finished'], $adminId);
            $openClearedEv = $db->table('events')->where('id', $dupEventId)->get()->getRowArray();
            $this->assert(
                ($openClearedEv['status'] ?? '') === 'finished'
                && ($openClearedEv['meeting_access_type'] ?? '') === 'open'
                && empty($openClearedEv['meeting_code'])
                && empty($openClearedEv['meeting_code_hash']),
                'CommunicationService membersihkan meeting_code usang saat rapat diubah dari tertutup ke terbuka'
            );

            $certBlocked = false;
            try {
                $comm->batchGenerateEventCertificates($eventId, $adminId);
            } catch (\RuntimeException $re) {
                $certBlocked = true;
            }
            $this->assert($certBlocked, 'batchGenerateEventCertificates() memblokir penerbitan sertifikat untuk Rapat Kedinasan');

            $idMonths = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
            $curIdMonth = $idMonths[(int) date('n') - 1] ?? 'Desember';
            $this->assert(str_contains($pubPrHtml, $curIdMonth), 'Dokumen cetak rapat menggunakan penanggalan bulan bahasa Indonesia (' . $curIdMonth . ')');
        } catch (\Throwable $e) {
            $this->failed++;
            CLI::error('[EXCEPTION] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
        } finally {
            // Auto-cleanup data uji agar database tetap bersih
            foreach ([$eventId, $dupEventId, $otherMtgId] as $cleanEvId) {
                if ($cleanEvId > 0) {
                    $regIds = array_column($db->table('event_registrations')->select('id')->where('event_id', $cleanEvId)->get()->getResultArray(), 'id');
                    if ($regIds !== []) {
                        $db->table('attendances')->whereIn('event_registration_id', $regIds)->delete();
                        $db->table('event_registrations')->whereIn('id', $regIds)->delete();
                    }
                    $db->table('file_assets')->where('resource_type', 'meeting_documentation')->where('resource_id', $cleanEvId)->delete();
                    $db->table('events')->where('id', $cleanEvId)->delete();
                }
            }
            if ($createdUids !== []) {
                $db->table('notifications')->whereIn('user_id', $createdUids)->delete();
                $db->table('asn_profiles')->whereIn('user_id', $createdUids)->delete();
                $db->table('users')->whereIn('id', $createdUids)->delete();
            }
            if (session_status() === PHP_SESSION_ACTIVE) {
                session()->destroy();
            }
        }

        CLI::newLine();
        CLI::write("HASIL: {$this->passed} PASS, {$this->failed} FAIL", $this->failed === 0 ? 'green' : 'red');

        return $this->failed === 0 ? EXIT_SUCCESS : EXIT_ERROR;
    }

    private function assert(bool $condition, string $label): void
    {
        if ($condition) {
            $this->passed++;
            CLI::write('  [PASS] ' . $label, 'green');
        } else {
            $this->failed++;
            CLI::write('  [FAIL] ' . $label, 'red');
        }
    }
}
