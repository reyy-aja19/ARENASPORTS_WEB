<?php

namespace App\Notifications\Channels;

use App\Services\FcmService;
use Illuminate\Notifications\Notification;

class FcmChannel
{
    public function __construct(private FcmService $fcm)
    {
    }

    public function send(object $notifiable, Notification $notification): void
    {
        if (! method_exists($notification, 'toFcm')) {
            return;
        }

        // Push FCM hanya untuk akun role user (mobile app). Admin/venue admin tidak menerima FCM.
        $role = (string) ($notifiable->role ?? '');
        if ($role !== 'user') {
            return;
        }

        $payload = $notification->toFcm($notifiable);
        if (! is_array($payload)) {
            return;
        }

        $title = trim((string) ($payload['title'] ?? ''));
        $body = trim((string) ($payload['body'] ?? $payload['message'] ?? ''));
        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];

        // Jangan kirim push kosong (mencegah notif "ARENASPORTS" tanpa isi).
        if ($title === '' && $body === '') {
            return;
        }
        if ($title === '') {
            $title = 'ARENASPORTS';
        }
        if ($body === '') {
            // Body kosong membuat notifikasi tidak informatif; pakai title sebagai fallback.
            $body = $title;
        }

        if (empty($data)) {
            $data = array_filter([
                'type' => $payload['type'] ?? null,
                'url' => $payload['url'] ?? null,
            ], fn ($v) => $v !== null);
        }

        $this->fcm->sendToUser($notifiable, $title, $body, $data);
    }
}
