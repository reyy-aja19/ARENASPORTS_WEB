<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\OpenMatch;
use App\Models\OpenMatchParticipant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserParticipationCancellationTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_user_can_cancel_event_registration_before_start_and_register_again(): void
    {
        Notification::fake();
        Carbon::setTestNow('2026-03-10 09:00:00');
        $user = $this->makeUser('event-user');
        $organizer = $this->makeUser('organizer', 'venue_admin');
        $event = $this->makeEvent($organizer, Carbon::now()->addDay());
        $registration = $this->makeEventRegistration($event, $user);

        $this->withSession($this->userSession($user))
            ->get(route('user.events.detail', $event))
            ->assertOk()
            ->assertSee('Batalkan Pendaftaran');

        $this->withSession($this->userSession($user))
            ->delete(route('user.events.cancel', $event))
            ->assertRedirect();

        $this->assertDatabaseHas('event_registrations', [
            'id' => $registration->id,
            'status' => EventRegistration::STATUS_CANCELLED,
        ]);
        $this->assertSame(0, $event->fresh()->registration_count);

        $this->withSession($this->userSession($user))
            ->post(route('user.events.register', $event), [
                'captain_name' => $user->name,
                'captain_phone' => '08123456789',
                'agree' => '1',
            ])
            ->assertRedirect();

        $this->assertSame(1, $event->fresh()->registration_count);
        $this->assertDatabaseCount('event_registrations', 2);
    }

    public function test_event_registration_cannot_be_cancelled_after_start(): void
    {
        Carbon::setTestNow('2026-03-10 11:00:00');
        $user = $this->makeUser('late-event-user');
        $event = $this->makeEvent($this->makeUser('late-organizer', 'venue_admin'), Carbon::now()->subHour());
        $registration = $this->makeEventRegistration($event, $user);

        $this->withSession($this->userSession($user))
            ->delete(route('user.events.cancel', $event))
            ->assertRedirect();

        $this->assertDatabaseHas('event_registrations', [
            'id' => $registration->id,
            'status' => 'Baru',
        ]);

        $this->withSession($this->userSession($user))
            ->get(route('user.events.detail', $event))
            ->assertOk()
            ->assertSee('Event sudah dimulai sehingga pendaftaran tidak dapat dibatalkan.')
            ->assertDontSee('Daftar Sekarang');
    }

    public function test_user_can_leave_open_match_before_start_and_reopen_its_slot(): void
    {
        Notification::fake();
        Carbon::setTestNow('2026-03-10 09:00:00');
        $host = $this->makeUser('match-host');
        $user = $this->makeUser('match-user');
        $match = $this->makeOpenMatch(Carbon::now()->addDay(), OpenMatch::STATUS_PENUH, 2, 2);
        $this->makeMatchParticipant($match, $host, 'Host');
        $this->makeMatchParticipant($match, $user, 'Lawan');

        $this->withSession($this->userSession($user))
            ->get(route('user.openmatches.detail', $match))
            ->assertOk()
            ->assertSee('Batalkan Keikutsertaan');

        $this->withSession($this->userSession($user))
            ->delete(route('user.openmatches.leave', $match))
            ->assertRedirect();

        $this->assertDatabaseMissing('open_match_participants', [
            'open_match_id' => $match->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('open_matches', [
            'id' => $match->id,
            'jumlah_bergabung' => 1,
            'status' => OpenMatch::STATUS_OPEN,
        ]);
    }

    public function test_open_match_cannot_be_cancelled_after_start(): void
    {
        Carbon::setTestNow('2026-03-10 11:00:00');
        $host = $this->makeUser('started-match-host');
        $user = $this->makeUser('started-match-user');
        $match = $this->makeOpenMatch(Carbon::now()->subHour(), OpenMatch::STATUS_OPEN, 4, 2);
        $this->makeMatchParticipant($match, $host, 'Host');
        $this->makeMatchParticipant($match, $user, 'Lawan');

        $this->withSession($this->userSession($user))
            ->delete(route('user.openmatches.leave', $match))
            ->assertRedirect();

        $this->assertDatabaseHas('open_match_participants', [
            'open_match_id' => $match->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('open_matches', [
            'id' => $match->id,
            'jumlah_bergabung' => 2,
            'status' => OpenMatch::STATUS_OPEN,
        ]);
    }

    public function test_api_user_can_cancel_open_match_before_start(): void
    {
        Notification::fake();
        Carbon::setTestNow('2026-03-10 09:00:00');
        $user = $this->makeUser('api-match-user');
        $host = $this->makeUser('api-match-host');
        $match = $this->makeOpenMatch(Carbon::now()->addDay(), OpenMatch::STATUS_OPEN, 2, 2);
        $this->makeMatchParticipant($match, $host, 'Host');
        $this->makeMatchParticipant($match, $user, 'Lawan');

        $login = $this->postJson('/api/auth/login', [
            'identifier' => $user->email,
            'password' => 'password123',
        ])->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$login->json('data.token'))
            ->deleteJson('/api/open-matches/'.$match->id.'/join')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('open_match_participants', [
            'open_match_id' => $match->id,
            'user_id' => $user->id,
        ]);
        $this->assertDatabaseHas('open_matches', [
            'id' => $match->id,
            'jumlah_bergabung' => 1,
        ]);
    }

    public function test_api_user_can_cancel_event_registration_before_start(): void
    {
        Notification::fake();
        Carbon::setTestNow('2026-03-10 09:00:00');
        $user = $this->makeUser('api-event-user');
        $organizer = $this->makeUser('api-event-organizer', 'venue_admin');
        $event = $this->makeEvent($organizer, Carbon::now()->addDay());
        $registration = $this->makeEventRegistration($event, $user);

        $login = $this->postJson('/api/auth/login', [
            'identifier' => $user->email,
            'password' => 'password123',
        ])->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$login->json('data.token'))
            ->deleteJson('/api/events/'.$event->id.'/register')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.event.is_registered', false);

        $this->assertDatabaseHas('event_registrations', [
            'id' => $registration->id,
            'status' => EventRegistration::STATUS_CANCELLED,
        ]);
    }

    public function test_api_cancellation_is_restricted_to_user_accounts(): void
    {
        Carbon::setTestNow('2026-03-10 09:00:00');
        $admin = $this->makeUser('api-role-user');
        $organizer = $this->makeUser('api-restricted-organizer', 'venue_admin');
        $event = $this->makeEvent($organizer, Carbon::now()->addDay());
        $user = $this->makeUser('api-registered-user');
        $registration = $this->makeEventRegistration($event, $user);

        $login = $this->postJson('/api/auth/login', [
            'identifier' => $admin->email,
            'password' => 'password123',
        ])->assertOk();
        $admin->update(['role' => 'venue_admin']);

        $this->withHeader('Authorization', 'Bearer '.$login->json('data.token'))
            ->deleteJson('/api/events/'.$event->id.'/register')
            ->assertForbidden();

        $this->assertDatabaseHas('event_registrations', [
            'id' => $registration->id,
            'status' => 'Baru',
        ]);
    }

    private function makeUser(string $prefix, string $role = 'user'): User
    {
        return User::create([
            'name' => $prefix,
            'email' => $prefix.'@example.test',
            'password' => Hash::make('password123'),
            'role' => $role,
            'status' => 'Aktif',
            'points' => 0,
        ]);
    }

    private function userSession(User $user): array
    {
        return [
            'admin_logged_in' => true,
            'admin_user_id' => $user->id,
            'admin_role' => 'user',
        ];
    }

    private function makeEvent(User $organizer, Carbon $startsAt): Event
    {
        return Event::create([
            'title' => 'Test Event',
            'jenis' => 'Futsal',
            'registration_type' => Event::REGISTRATION_INDIVIDU,
            'tanggal' => $startsAt->toDateString(),
            'start_time' => $startsAt->format('H:i'),
            'end_time' => $startsAt->copy()->addHours(2)->format('H:i'),
            'lokasi' => 'Test Venue',
            'kuota' => 10,
            'registration_fee' => 10000,
            'status' => Event::STATUS_PUBLIKASI,
            'created_by' => $organizer->id,
        ]);
    }

    private function makeEventRegistration(Event $event, User $user): EventRegistration
    {
        return EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'registration_type' => Event::REGISTRATION_INDIVIDU,
            'team_name' => $user->name,
            'captain_name' => $user->name,
            'captain_phone' => '08123456789',
            'member_count' => 1,
            'status' => 'Baru',
        ]);
    }

    private function makeOpenMatch(Carbon $startsAt, string $status, int $capacity, int $joined): OpenMatch
    {
        return OpenMatch::create([
            'title' => 'Test Match',
            'jenis' => 'Futsal',
            'registration_type' => OpenMatch::REGISTRATION_INDIVIDU,
            'tanggal' => $startsAt->toDateString(),
            'start_time' => $startsAt->format('H:i'),
            'end_time' => $startsAt->copy()->addHour()->format('H:i'),
            'jumlah_pemain' => $capacity,
            'jumlah_bergabung' => $joined,
            'status' => $status,
        ]);
    }

    private function makeMatchParticipant(OpenMatch $match, User $user, string $role): void
    {
        OpenMatchParticipant::create([
            'open_match_id' => $match->id,
            'user_id' => $user->id,
            'role' => $role,
            'member_count' => 1,
        ]);
    }
}
