<?php

namespace Tests\Feature;

use App\Models\OpenMatch;
use App\Models\OpenMatchMessage;
use App\Models\OpenMatchParticipant;
use App\Models\User;
use App\Notifications\ArenaUserNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class OpenMatchChatNotificationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_web_chat_notifies_other_match_participants_but_not_sender(): void
    {
        Notification::fake();
        Carbon::setTestNow('2026-03-10 09:00:00');
        [$match, $sender, $host, $otherPlayer] = $this->createMatchWithParticipants('web-chat');

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $sender->id,
            'admin_role' => 'user',
        ])->post(route('user.openmatches.chat.send', $match), [
            'message' => 'Mulai pemanasan ya',
        ])->assertRedirect(route('user.openmatches.chat', $match));

        $message = OpenMatchMessage::where('open_match_id', $match->id)->firstOrFail();
        $this->assertNotificationSentTo($host, $match, $message);
        $this->assertNotificationSentTo($otherPlayer, $match, $message);
        Notification::assertNotSentTo($sender, ArenaUserNotification::class);
    }

    public function test_api_chat_notifies_other_match_participants_but_not_sender(): void
    {
        Notification::fake();
        Carbon::setTestNow('2026-03-10 09:00:00');
        [$match, $sender, $host, $otherPlayer] = $this->createMatchWithParticipants('api-chat');

        $login = $this->postJson('/api/auth/login', [
            'identifier' => $sender->email,
            'password' => 'password123',
        ])->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$login->json('data.token'))
            ->postJson('/api/open-matches/'.$match->id.'/messages', [
                'message' => 'Sampai jumpa di lapangan',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true);

        $message = OpenMatchMessage::where('open_match_id', $match->id)->firstOrFail();
        $this->assertNotificationSentTo($host, $match, $message);
        $this->assertNotificationSentTo($otherPlayer, $match, $message);
        Notification::assertNotSentTo($sender, ArenaUserNotification::class);
    }

    public function test_chat_notification_is_saved_immediately_without_a_queue_worker(): void
    {
        Queue::fake();
        Carbon::setTestNow('2026-03-10 09:00:00');
        [$match, $sender, $host] = $this->createMatchWithParticipants('immediate-chat');

        $this->withSession([
            'admin_logged_in' => true,
            'admin_user_id' => $sender->id,
            'admin_role' => 'user',
        ])->post(route('user.openmatches.chat.send', $match), [
            'message' => 'Pesan harus langsung tersimpan',
        ])->assertRedirect();

        $notification = $host->notifications()->firstOrFail();

        $this->assertSame(1, $host->unreadNotifications()->count());
        $this->assertSame(0, $sender->notifications()->count());
        $this->assertSame(route('user.openmatches.chat', $match, false), $notification->data['url']);
        $this->assertSame('open_match_message', $notification->data['data']['action']);
    }

    /**
     * @return array{OpenMatch, User, User, User}
     */
    private function createMatchWithParticipants(string $prefix): array
    {
        $sender = $this->makeUser($prefix.'-sender');
        $host = $this->makeUser($prefix.'-host');
        $otherPlayer = $this->makeUser($prefix.'-other');
        $startsAt = Carbon::now()->addDay();

        $match = OpenMatch::create([
            'title' => 'Chat Test Match',
            'jenis' => 'Futsal',
            'registration_type' => OpenMatch::REGISTRATION_INDIVIDU,
            'tanggal' => $startsAt->toDateString(),
            'start_time' => $startsAt->format('H:i'),
            'end_time' => $startsAt->copy()->addHour()->format('H:i'),
            'jumlah_pemain' => 3,
            'jumlah_bergabung' => 3,
            'status' => OpenMatch::STATUS_PENUH,
        ]);

        $this->addParticipant($match, $sender, 'Lawan');
        $this->addParticipant($match, $host, 'Host');
        $this->addParticipant($match, $otherPlayer, 'Lawan');

        return [$match, $sender, $host, $otherPlayer];
    }

    private function makeUser(string $prefix): User
    {
        return User::create([
            'name' => $prefix,
            'email' => $prefix.'@example.test',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => 'Aktif',
            'points' => 0,
        ]);
    }

    private function addParticipant(OpenMatch $match, User $user, string $role): void
    {
        OpenMatchParticipant::create([
            'open_match_id' => $match->id,
            'user_id' => $user->id,
            'role' => $role,
            'member_count' => 1,
        ]);
    }

    private function assertNotificationSentTo(User $recipient, OpenMatch $match, OpenMatchMessage $message): void
    {
        Notification::assertSentTo($recipient, ArenaUserNotification::class, function (ArenaUserNotification $notification) use ($match, $message) {
            return $notification->title === 'Pesan baru di Open Match'
                && $notification->url === route('user.openmatches.chat', $match, false)
                && ($notification->data['action'] ?? null) === 'open_match_message'
                && ($notification->data['open_match_id'] ?? null) === (string) $match->id
                && ($notification->data['message_id'] ?? null) === (string) $message->id;
        });
    }
}
