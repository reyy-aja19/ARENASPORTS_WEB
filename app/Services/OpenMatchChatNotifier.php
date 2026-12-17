<?php

namespace App\Services;

use App\Models\OpenMatch;
use App\Models\OpenMatchMessage;
use App\Models\User;
use App\Notifications\ArenaUserNotification;
use App\Notifications\Channels\FcmChannel;

class OpenMatchChatNotifier
{
    public function notifyOtherParticipants(
        OpenMatch $openMatch,
        User $sender,
        OpenMatchMessage $message
    ): void {
        $participants = $openMatch->participantRecords()
            ->with('user')
            ->where('user_id', '!=', $sender->id)
            ->get();

        foreach ($participants as $participant) {
            $recipient = $participant->user;
            if (! $recipient) {
                continue;
            }

            $notification = new ArenaUserNotification(
                'Pesan baru di Open Match',
                $sender->name.' mengirim pesan di '.$openMatch->title.'.',
                route('user.openmatches.chat', $openMatch, false),
                'open_match',
                false,
                [
                    'action' => 'open_match_message',
                    'reference_id' => (string) $message->id,
                    'open_match_id' => (string) $openMatch->id,
                    'message_id' => (string) $message->id,
                ]
            );

            $recipient->notifyNow($notification, ['database']);
            $recipient->notify(new ArenaUserNotification(
                $notification->title,
                $notification->message,
                $notification->url,
                $notification->type,
                false,
                $notification->data,
                [FcmChannel::class]
            ));
        }
    }
}
