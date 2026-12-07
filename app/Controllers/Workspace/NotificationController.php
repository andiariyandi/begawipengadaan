<?php

namespace App\Controllers\Workspace;

use App\Controllers\BaseController;
use App\Services\NotificationService;

class NotificationController extends BaseController
{
    private NotificationService $service;

    public function __construct()
    {
        $this->service = new NotificationService();
        $this->request  ??= service('request');
        $this->response ??= service('response');
    }

    public function index()
    {
        return $this->render('Notifikasi', 'Pusat pembaruan pembelajaran, tugas, konsultasi, penilaian, dan sistem.');
    }

    public function detail(string $id)
    {
        $userId  = $this->userId();
        $notifId = (int) $id;
        $roles   = (array) session()->get('roles');
        $visibleChannels = $this->service->getVisibleChannelsForUser($userId, $roles);

        $builder = db_connect()->table('notifications')->where('notifications.id', $notifId);
        $this->service->applyUserScope($builder, $userId, $roles);
        $notif = $builder->get()->getRowArray();

        if (! $notif) {
            return redirect()->to(site_url('workspace/notifikasi'))
                ->with('error', 'Notifikasi tidak ditemukan atau tidak dapat diakses.');
        }

        $this->service->markAsRead($notifId, $userId, $roles);

        $data = !empty($notif['data']) ? (is_array($notif['data']) ? $notif['data'] : json_decode($notif['data'], true)) : [];
        if (!empty($data['url'])) {
            $targetUrl = (string) $data['url'];
            $authService = new \App\Services\Identity\AuthorizationService();
            $path = trim(parse_url($targetUrl, PHP_URL_PATH) ?? '', '/');

            // Jika URL mengarah ke dashboard tapi pengguna tidak berhak akses dashboard
            if (str_starts_with($path, 'dashboard') && ! $authService->hasDashboardAccess()) {
                $hasOperatorAccess = in_array('operator', $roles, true)
                    || in_array('admin_arenabelajar', $roles, true)
                    || in_array('admin_event', $roles, true);

                if (str_contains($path, 'pesan-masuk') || str_contains($path, 'konsultasi')) {
                    $targetUrl = route_to('workspace.consultation.index');
                } elseif ($hasOperatorAccess && preg_match('#(?:profile-change-requests|perubahan-profil)(?:/detail)?/(\d+)#i', $path, $m)) {
                    $targetUrl = route_to('workspace.operator.profile-change-requests.detail', (string) $m[1]);
                } elseif ($hasOperatorAccess && (str_contains($path, 'profile-change-requests') || str_contains($path, 'perubahan-profil'))) {
                    $targetUrl = route_to('workspace.operator.profile-change-requests');
                } elseif ($hasOperatorAccess && str_contains($path, 'verifikasi-profil')) {
                    $targetUrl = route_to('workspace.operator.profile-verifications');
                } elseif ($hasOperatorAccess && str_contains($path, 'approval')) {
                    $targetUrl = route_to('workspace.operator.approvals');
                } elseif (str_contains($path, 'permohonan-role')) {
                    $targetUrl = route_to('workspace.profile.role-requests');
                } else {
                    return redirect()->to(route_to('workspace.notifications'))
                        ->with('message', 'Notifikasi #' . $notifId . ' (' . esc($notif['title']) . ') telah ditandai dibaca.');
                }
            }

            return redirect()->to($targetUrl);
        }

        $notif['is_read'] = true;
        if (empty($notif['read_at'])) {
            $notif['read_at'] = date('Y-m-d H:i:s');
        }

        return $this->render('Detail Notifikasi', 'Informasi rinci terkait notifikasi #' . esc($id) . '.', $notif);
    }

    public function markAsRead(string $id)
    {
        $userId  = $this->userId();
        $notifId = (int) $id;
        $roles   = (array) session()->get('roles');

        $builder = db_connect()->table('notifications')->where('notifications.id', $notifId);
        $this->service->applyUserScope($builder, $userId, $roles);
        $notif = $builder->get()->getRowArray();

        if (! $notif) {
            if (method_exists($this->request, 'isAJAX') && $this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => 'Notifikasi tidak ditemukan.']);
            }
            return redirect()->back()->with('error', 'Notifikasi tidak ditemukan atau tidak dapat diakses.');
        }

        $this->service->markAsRead($notifId, $userId, $roles);

        if (method_exists($this->request, 'isAJAX') && $this->request->isAJAX()) {
            return $this->response->setJSON(['success' => true, 'message' => 'Notifikasi telah ditandai dibaca.']);
        }

        return redirect()->back()->with('message', 'Notifikasi telah ditandai dibaca.');
    }

    public function markAllAsRead()
    {
        $userId = $this->userId();
        $roles  = (array) session()->get('roles');
        if ($userId > 0) {
            $this->service->markAllAsRead($userId, $roles);
        }

        if (method_exists($this->request, 'isAJAX') && $this->request->isAJAX()) {
            return $this->response->setJSON(['success' => true, 'message' => 'Semua notifikasi telah ditandai dibaca.']);
        }

        return redirect()->back()->with('message', 'Semua notifikasi telah ditandai dibaca.');
    }

    public function feed()
    {
        $userId = $this->userId();
        if ($userId <= 0) {
            return $this->response->setJSON(['success' => false, 'unread' => 0, 'items' => []]);
        }

        $roles  = (array) session()->get('roles');
        $items  = $this->service->getUserNotifications($userId, 5, true, $roles);
        $unread = $this->service->unreadCount($userId, $roles);

        $formattedItems = [];
        foreach ($items as $item) {
            $catInfo   = NotificationService::formatCategory($item['type'] ?? 'system');
            $timeAgo   = NotificationService::timeAgo($item['created_at'] ?? null);
            $itemData  = !empty($item['data']) ? (is_array($item['data']) ? $item['data'] : json_decode($item['data'], true)) : [];
            $targetUrl = !empty($itemData['url']) ? $itemData['url'] : route_to('workspace.notifications');

            $formattedItems[] = [
                'id'         => (int) $item['id'],
                'title'      => (string) ($item['title'] ?? '-'),
                'body'       => (string) ($item['body'] ?? ''),
                'type'       => (string) ($item['type'] ?? 'system'),
                'channel'    => (string) ($item['channel'] ?? 'database'),
                'is_read'    => !empty($item['is_read']) || !empty($item['read_at']),
                'read_at'    => $item['read_at'] ?? null,
                'created_at' => $item['created_at'] ?? null,
                'time_ago'       => $timeAgo,
                'category_label' => $catInfo['label'] ?? 'Sistem',
                'badge'          => $catInfo['badge'] ?? 'bg-primary-subtle text-primary',
                'fa'         => $catInfo['fa'] ?? 'fas fa-bell text-primary',
                'icon'       => $catInfo['icon'] ?? 'solar:bell-bing-bold',
                'url'        => $targetUrl,
            ];
        }

        return $this->response->setJSON([
            'success' => true,
            'unread'  => (int) $unread,
            'items'   => $formattedItems,
        ]);
    }

    private function render(string $title, string $description, ?array $detailItem = null): string
    {
        $userName = (string) (session()->get('name') ?: session()->get('username') ?: 'Pengguna');
        $userId   = $this->userId();
        $roles    = (array) session()->get('roles');

        $primaryRole = in_array('operator', $roles, true) ? 'operator'
            : (in_array('trainer', $roles, true) ? 'trainer' : 'participant');

        $category = trim((string) $this->request->getGet('category'));
        $status   = trim((string) $this->request->getGet('status'));
        $perPage  = 20;
        $page     = max(1, (int) ($this->request->getGet('page') ?: 1));
        $offset   = ($page - 1) * $perPage;

        $notifications = [];
        $unread = 0;
        $totalUserNotifs = 0;
        $totalFiltered = 0;

        if ($userId > 0) {
            $filters = [];
            if ($category !== '') {
                $filters['category'] = $category;
            }
            if ($status !== '') {
                $filters['status'] = $status;
            }

            $totalFiltered   = $this->service->countUserNotificationsFiltered($userId, $filters, $roles);
            $totalPages      = max(1, (int) ceil($totalFiltered / $perPage));
            if ($page > $totalPages) {
                $page = $totalPages;
                $offset = ($page - 1) * $perPage;
            }

            $notifications   = $this->service->getUserNotificationsFiltered($userId, $filters, $perPage, $offset, $roles);
            $unread          = $this->service->unreadCount($userId, $roles);

            $countBuilder = db_connect()->table('notifications');
            $this->service->applyUserScope($countBuilder, $userId, $roles);
            $totalUserNotifs = (int) $countBuilder->countAllResults();
        }

        $totalPages = max(1, (int) ceil($totalFiltered / $perPage));

        $categoryCounts = [
            'all'          => $totalUserNotifs,
            'unread'       => $unread,
            'learning'     => 0,
            'consultation' => 0,
            'certificate'  => 0,
            'event'        => 0,
            'system'       => 0,
        ];

        if ($userId > 0) {
            foreach (['learning', 'consultation', 'certificate', 'event', 'system'] as $catKey) {
                $categoryCounts[$catKey] = $this->service->countUserNotificationsFiltered($userId, ['category' => $catKey], $roles);
            }
        }

        $sectionContent = [
            'eyebrow'     => 'Personal',
            'title'       => $title,
            'description' => $description,
            'cards'       => [
                ['title' => 'Belum Dibaca', 'value' => sprintf('%02d', $unread), 'meta' => 'notifikasi baru'],
                ['title' => 'Total Notifikasi', 'value' => sprintf('%02d', $totalUserNotifs), 'meta' => 'riwayat sistem'],
            ],
            'unread'        => $unread,
            'notifications' => $notifications,
        ];

        return view('main/workspace/pages/notifikasi', [
            'title'           => $title . ' | Workspace BegawiPengadaan',
            'pageTitle'       => $title,
            'userName'        => $userName,
            'roles'           => [$primaryRole],
            'primaryRole'     => $primaryRole,
            'roleLabel'       => ucfirst($primaryRole),
            'menuItems'       => $this->menuItems($primaryRole),
            'sectionContent'  => $sectionContent,
            'currentCategory' => $category,
            'currentStatus'   => $status,
            'categoryCounts'  => $categoryCounts,
            'detailItem'      => $detailItem,
            'pagination'      => [
                'page'       => $page,
                'perPage'    => $perPage,
                'total'      => $totalFiltered,
                'totalPages' => $totalPages,
            ],
        ]);
    }

    private function userId(): int
    {
        return (int) session()->get('user_id');
    }

    private function menuItems(string $role): array
    {
        $workspace = route_to('workspace.home');
        $section = static fn(string $name): string => route_to('workspace.section', $name);

        return match ($role) {
            'trainer' => [
                ['Kelas Saya', route_to('workspace.trainer.classes'), 'fas fa-graduation-cap'],
                ['Materi Pembelajaran', route_to('workspace.trainer.all-materials'), 'fas fa-book'],
                ['Assessment', route_to('workspace.trainer.all-quizzes'), 'fas fa-clipboard-check'],
                ['Peserta', route_to('workspace.trainer.all-participants'), 'fas fa-users'],
                ['Progress Peserta', route_to('workspace.trainer.all-progress'), 'fas fa-chart-line'],
            ],
            'operator' => [
                ['Approval', route_to('workspace.operator.approvals'), 'fas fa-stamp'],
                ['Verifikasi User', route_to('workspace.operator.profile-verifications'), 'fas fa-id-card'],
                ['Kelas & Trainer', route_to('workspace.operator.class-trainers'), 'fas fa-chalkboard-teacher'],
                ['Operasional Event', route_to('workspace.operator.events'), 'fas fa-calendar-alt'],
                ['Presensi', route_to('workspace.operator.attendance'), 'fas fa-user-check'],
                ['Monitoring', route_to('workspace.operator.learning-monitoring'), 'fas fa-chart-line'],
                ['Evaluasi', route_to('workspace.operator.evaluations'), 'fas fa-clipboard-check'],
            ],
            default => [
                ['Pembelajaran Saya', route_to('workspace.participant.classes'), 'fas fa-graduation-cap'],
                ['Tugas', route_to('workspace.participant.all-assignments'), 'fas fa-tasks'],
                ['Assessment', route_to('workspace.participant.all-assessments'), 'fas fa-clipboard-check'],
                ['Event Saya', route_to('workspace.participant.events'), 'fas fa-calendar-alt'],
                ['Presensi Saya', route_to('workspace.participant.attendance'), 'fas fa-user-check'],
                ['Sertifikat Saya', route_to('workspace.participant.certificates'), 'fas fa-award'],
                ['Konsultasi & Tiket', route_to('workspace.consultation.index'), 'fas fa-comments'],
                ['Bookmark', route_to('workspace.bookmarks.index'), 'fas fa-bookmark'],
                ['Notifikasi', route_to('workspace.notifications'), 'fas fa-bell'],
                ['Profil', route_to('workspace.profile.index'), 'fas fa-user-circle'],
            ],
        };
    }
}
