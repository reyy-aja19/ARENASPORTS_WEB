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

    /**
     * @param array<string,mixed> $data Extra FCM payload data (reference_id, booking_id, etc.)
     * @param array<int,string>|null $channels Override the default notification channels.
     */
    public function __construct(
        public string $title,
        public string $message,
        public string $url = '/user',
        public string $type = 'info',
        public bool $sendMail = false,
        public array $data = [],
        public ?array $channels = null
    ) {
    }

    public function via(object $notifiable): array
    {
        $channels = $this->channels ?? ['database', FcmChannel::class];

        // Email hanya untuk notifikasi penting (hemat limit Brevo).
        if ($this->sendMail && ! empty($notifiable->email) && ! in_array('mail', $channels, true)) {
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
            'data' => $this->data,
        ];
    }

    public function toFcm(object $notifiable): array
    {
        $payload = array_filter([
            'type' => $this->type,
            'url' => $this->url,
        ], fn ($v) => $v !== null && $v !== '');

        foreach ($this->data as $key => $value) {
            if ($value === null || $value === '') {
                continue;
            }
            $payload[(string) $key] = $value;
        }

        return [
            'title' => $this->title,
            'body' => $this->message,
            'data' => $payload,
        ];
    }
}