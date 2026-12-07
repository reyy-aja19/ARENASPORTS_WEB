<?php

namespace App\Notifications;

use App\Notifications\Channels\FcmChannel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ArenaUserNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public string $title,
        public string $message,
        public string $url = '/user',
        public string $type = 'info',
        public bool $sendMail = false
    ) {
    }

    public function via(object $notifiable): array
    {
        $channels = ['database', FcmChannel::class];

        // Email hanya untuk notifikasi penting (hemat limit Brevo).
        if ($this->sendMail && !empty($notifiable->email)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    public function toMail(object $notifiable): MailMessage
    {
        $url = $this->url;
        if ($url && !str_starts_with($url, 'http://') && !str_starts_with($url, 'https://')) {
            $url = url($url);
        }

        $mail = (new MailMessage)
            ->subject($this->title . ' - ' . config('app.name', 'ArenaSports'))
            ->greeting('Halo ' . ($notifiable->name ?? 'Pengguna') . ',')
            ->line($this->message);

        if ($url) {
            $mail->action('Buka ArenaSports', $url);
        }

        return $mail->line('Terima kasih telah menggunakan ArenaSports.');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => $this->url,
            'type' => $this->type,
        ];
    }

    public function toFcm(object $notifiable): array
    {
        return [
            'title' => $this->title,
            'body' => $this->message,
            'data' => [
                'type' => $this->type,
                'url' => $this->url,
            ],
        ];
    }
}