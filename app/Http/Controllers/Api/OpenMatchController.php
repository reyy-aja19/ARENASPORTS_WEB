<?php

namespace App\Http\Controllers\Api;

use App\Models\Booking;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\OpenMatch;
use App\Models\OpenMatchMessage;
use App\Models\OpenMatchParticipant;
use App\Notifications\ArenaUserNotification;
use App\Services\MediaStorage;
use App\Services\OpenMatchChatNotifier;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OpenMatchController extends BaseApiController
{
    public function index(Request $request)
    {
        $user = $request->user();

        $matches = OpenMatch::with(['booking.lapangan.venue', 'booking.user'])
            ->whereIn('status', ['Open', 'Penuh'])
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->orderBy('start_time')
            ->get()
            ->filter(fn (OpenMatch $match) => ! $match->has_ended)
            ->map(fn (OpenMatch $match) => $this->matchPayload($match, $user))
            ->values();

        $events = Event::with(['creator.venues', 'creator.venue', 'venue', 'activeRegistrations'])
            ->where('status', 'Publikasi')
            ->whereDate('tanggal', '>=', today())
            ->orderBy('tanggal')
            ->get()
            ->map(fn (Event $event) => $this->eventPayload($event, $user))
            ->values();

        $eligible = collect();

        if ($user) {
            $eligible = Booking::with(['lapangan.venue', 'payment'])
                ->where('user_id', $user->id)
                ->whereIn('status', ['DP', 'Lunas'])
                ->whereDate('booking_date', '>=', today())
                ->whereDoesntHave('openMatch', function ($query) {
                    $query->whereIn('status', ['Open', 'Penuh']);
                })
                ->orderBy('booking_date')
                ->get()
                ->filter(fn (Booking $booking) => Carbon::parse(
                    $booking->booking_date?->toDateString().' '.$booking->start_time
                )->isFuture())
                ->map(fn (Booking $booking) => $this->bookingPayload($booking))
                ->values();
        }

        return $this->ok([
            'matches' => $matches,
            'events' => $events,
            'eligible_bookings' => $eligible,
        ]);
    }

    public function show(Request $request, OpenMatch $openMatch)
    {
        $openMatch->load('booking.lapangan.venue');

        return $this->ok([
            'match' => $this->matchPayload($openMatch, $request->user()),
        ]);
    }

    public function store(Request $request)
    {
        $user = $this->currentUser($request);

        $data = $request->validate([
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'title' => ['required', 'string', 'max:255'],
            'registration_type' => ['nullable', 'in:Individu,Kelompok'],
            'host_team_name' => ['nullable', 'required_if:registration_type,Kelompok', 'string', 'max:150'],
            'host_member_count' => ['nullable', 'required_if:registration_type,Kelompok', 'integer', 'min:1', 'max:1000'],
            'jumlah_pemain' => ['required', 'integer', 'min:2', 'max:99'],
            'biaya_mode' => ['nullable', 'in:Gratis,Patungan'],
            'biaya_per_pemain' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'level' => ['nullable', 'string', 'max:50'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'deskripsi' => ['nullable', 'string', 'max:1500'],
            'cover_image_source' => ['nullable', 'in:default,upload'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $registrationType = $data['registration_type'] ?? OpenMatch::REGISTRATION_INDIVIDU;

        $booking = Booking::with('lapangan.venue')
            ->where('id', $data['booking_id'])
            ->where('user_id', $user->id)
            ->whereIn('status', ['DP', 'Lunas'])
            ->whereDate('booking_date', '>=', today())
            ->first();

        if (! $booking || ! Carbon::parse(
            $booking->booking_date?->toDateString().' '.$booking->start_time
        )->isFuture()) {
            return $this->fail(
                'Open Match hanya dapat dibuat dari booking aktif milik sendiri sebelum jam bermain dimulai.',
                422
            );
        }

        if (OpenMatch::where('booking_id', $booking->id)->whereIn('status', ['Open', 'Penuh'])->exists()) {
            return $this->fail('Booking ini sudah memiliki Open Match.', 422);
        }

        $biayaMode = $data['biaya_mode'] ?? ((int) ($data['biaya_per_pemain'] ?? 0) > 0 ? 'Patungan' : 'Gratis');
        $biayaPerPemain = $biayaMode === 'Patungan'
            ? (int) ($data['biaya_per_pemain'] ?? 0)
            : null;

        if ($biayaMode === 'Patungan' && $biayaPerPemain <= 0) {
            $biayaPerPemain = (int) ceil(((int) $booking->total_price) / max(1, (int) $data['jumlah_pemain']));
        }

        $coverPath = null;
        if (($data['cover_image_source'] ?? 'default') === 'upload' && $request->file('cover_image')) {
            $coverPath = app(MediaStorage::class)->store($request->file('cover_image'), 'open-match-covers');
        }

        $match = OpenMatch::create([
            'booking_id' => $booking->id,
            'title' => $data['title'],
            'jenis' => $booking->lapangan?->jenis ?? 'Futsal',
            'registration_type' => $registrationType,
            'tanggal' => $booking->booking_date,
            'start_time' => $booking->start_time,
            'end_time' => $booking->end_time,
            'jumlah_pemain' => $data['jumlah_pemain'],
            'jumlah_bergabung' => 1,
            'deskripsi' => $data['deskripsi'] ?? null,
            'cover_image' => $coverPath,
            'biaya_per_pemain' => $biayaPerPemain,
            'level' => $data['level'] ?? null,
            'contact_phone' => trim((string) ($data['contact_phone'] ?? '')) ?: null,
            'status' => 'Open',
        ]);

        OpenMatchParticipant::insertOrIgnore([
            'open_match_id' => $match->id,
            'user_id' => $user->id,
            'role' => 'Host',
            'team_name' => $registrationType === OpenMatch::REGISTRATION_KELOMPOK
                ? ($data['host_team_name'] ?? null)
                : null,
            'member_count' => $registrationType === OpenMatch::REGISTRATION_KELOMPOK
                ? (int) ($data['host_member_count'] ?? 1)
                : 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $user->notify(new ArenaUserNotification(
            'Open Match Berhasil Dibuat',
            'Open Match '.$match->title.' berhasil dipublikasikan.',
            route('user.openmatches', [], false),
            'open_match',
            false,
            ['reference_id' => (string) $match->id, 'open_match_id' => (string) $match->id, 'action' => 'open_match_created']
        ));

        $match->load('booking.lapangan.venue');

        return $this->ok([
            'match' => $this->matchPayload($match, $user),
        ], 'Open Match berhasil dibuat.', 201);
    }

    public function update(Request $request, OpenMatch $openMatch)
    {
        $user = $this->currentUser($request);
        $openMatch->loadMissing('booking');

        if ((int) $openMatch->booking?->user_id !== (int) $user->id) {
            return $this->fail('Open Match hanya bisa diubah oleh pembuatnya.', 403);
        }

        if ($openMatch->has_ended || in_array($openMatch->status, ['Selesai', 'Dibatalkan'], true)) {
            return $this->fail('Open Match yang sudah selesai/dibatalkan tidak dapat diubah.', 422);
        }

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'registration_type' => ['nullable', 'in:Individu,Kelompok'],
            'host_team_name' => ['nullable', 'required_if:registration_type,Kelompok', 'string', 'max:150'],
            'host_member_count' => ['nullable', 'required_if:registration_type,Kelompok', 'integer', 'min:1', 'max:1000'],
            'jumlah_pemain' => ['required', 'integer', 'min:2', 'max:99'],
            'biaya_mode' => ['nullable', 'in:Gratis,Patungan'],
            'biaya_per_pemain' => ['nullable', 'integer', 'min:0', 'max:10000000'],
            'level' => ['nullable', 'string', 'max:50'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'deskripsi' => ['nullable', 'string', 'max:1500'],
            'cover_image_source' => ['nullable', 'in:default,upload,keep'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $registrationType = $data['registration_type'] ?? ($openMatch->registration_type ?: OpenMatch::REGISTRATION_INDIVIDU);
        $biayaMode = $data['biaya_mode'] ?? ((int) ($data['biaya_per_pemain'] ?? 0) > 0 ? 'Patungan' : 'Gratis');
        $biayaPerPemain = $biayaMode === 'Patungan' ? (int) ($data['biaya_per_pemain'] ?? 0) : null;

        if ($biayaMode === 'Patungan' && $biayaPerPemain <= 0) {
            $total = (int) ($openMatch->booking?->total_price ?? 0);
            $biayaPerPemain = (int) ceil($total / max(1, (int) $data['jumlah_pemain']));
        }

        $coverPath = $openMatch->cover_image;
        $source = $data['cover_image_source'] ?? 'keep';
        if ($source === 'upload' && $request->file('cover_image')) {
            $coverPath = app(MediaStorage::class)->store($request->file('cover_image'), 'open-match-covers');
        } elseif ($source === 'default') {
            $coverPath = null;
        }

        $openMatch->update([
            'title' => $data['title'],
            'registration_type' => $registrationType,
            'jumlah_pemain' => $data['jumlah_pemain'],
            'deskripsi' => $data['deskripsi'] ?? null,
            'cover_image' => $coverPath,
            'biaya_per_pemain' => $biayaPerPemain,
            'level' => $data['level'] ?? null,
            'contact_phone' => trim((string) ($data['contact_phone'] ?? '')) ?: null,
        ]);

        $hostParticipant = OpenMatchParticipant::where('open_match_id', $openMatch->id)
            ->where('user_id', $user->id)
            ->first();
        if ($hostParticipant) {
            $hostParticipant->update([
                'role' => 'Host',
                'team_name' => $registrationType === OpenMatch::REGISTRATION_KELOMPOK ? ($data['host_team_name'] ?? null) : null,
                'member_count' => $registrationType === OpenMatch::REGISTRATION_KELOMPOK ? (int) ($data['host_member_count'] ?? 1) : 1,
            ]);
        }

        if ($openMatch->jumlah_bergabung < $openMatch->jumlah_pemain && $openMatch->status === 'Penuh') {
            $openMatch->update(['status' => 'Open']);
        }

        $openMatch->refresh()->load('booking.lapangan.venue');

        return $this->ok([
            'match' => $this->matchPayload($openMatch, $user),
        ], 'Open Match berhasil diperbarui.');
    }

    public function destroy(Request $request, OpenMatch $openMatch)
    {
        $user = $this->currentUser($request);
        $openMatch->loadMissing('booking');

        if ((int) $openMatch->booking?->user_id !== (int) $user->id) {
            return $this->fail('Open Match hanya bisa dihapus oleh pembuatnya.', 403);
        }

        if ($openMatch->has_ended) {
            return $this->fail('Open Match yang sudah selesai tidak dapat dihapus.', 422);
        }

        $openMatch->update(['status' => 'Dibatalkan']);

        return $this->ok(null, 'Open Match berhasil dibatalkan.');
    }

    public function join(Request $request, OpenMatch $openMatch)
    {
        $user = $this->currentUser($request);

        $data = $request->validate([
            'team_name' => [$openMatch->is_group ? 'required' : 'nullable', 'string', 'max:150'],
            'member_count' => [$openMatch->is_group ? 'required' : 'nullable', 'integer', 'min:1', 'max:1000'],
        ]);

        $matchStart = $openMatch->tanggal && $openMatch->start_time
            ? Carbon::parse($openMatch->tanggal->toDateString().' '.$openMatch->start_time)
            : null;

        if ($openMatch->status !== 'Open' || $openMatch->has_ended || ! $matchStart || ! $matchStart->isFuture()) {
            return $this->fail('Open Match sudah tidak tersedia.', 422);
        }

        $result = DB::transaction(function () use ($openMatch, $user, $data) {
            $match = OpenMatch::whereKey($openMatch->id)->lockForUpdate()->firstOrFail();

            if ($match->has_started || $match->has_ended) {
                return 'started';
            }

            if ($match->status !== 'Open' || $match->jumlah_bergabung >= $match->jumlah_pemain) {
                return 'full';
            }

            $alreadyJoined = DB::table('open_match_participants')
                ->where('open_match_id', $match->id)
                ->where('user_id', $user->id)
                ->exists();

            if ($alreadyJoined) {
                return 'joined';
            }

            OpenMatchParticipant::insertOrIgnore([
                'open_match_id' => $match->id,
                'user_id' => $user->id,
                'role' => 'Lawan',
                'team_name' => $match->is_group ? ($data['team_name'] ?? null) : null,
                'member_count' => $match->is_group ? (int) ($data['member_count'] ?? 1) : 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $match->increment('jumlah_bergabung');
            $match->refresh();

            $becameFull = false;
            if ($match->jumlah_bergabung >= $match->jumlah_pemain) {
                $match->update(['status' => 'Penuh']);
                $becameFull = true;
            }

            $host = Booking::with('user')->find($match->booking_id)?->user;

            if ($host && (int) $host->id !== (int) $user->id) {
                $host->notify(new ArenaUserNotification(
                    'Pemain Baru Bergabung',
                    $user->name.' bergabung dengan Open Match '.$match->title.'.',
                    route('user.openmatches', [], false),
                    'open_match',
                    false,
                    ['reference_id' => (string) $match->id, 'open_match_id' => (string) $match->id, 'action' => 'open_match_joined']
                ));

                if ($becameFull) {
                    $host->notify(new ArenaUserNotification(
                        'Slot Open Match Penuh',
                        'Open Match '.$match->title.' sudah penuh.',
                        route('user.openmatches', [], false),
                        'open_match',
                        false,
                        ['reference_id' => (string) $match->id, 'open_match_id' => (string) $match->id, 'action' => 'open_match_full']
                    ));
                }
            }

            return 'ok';
        });

        if ($result === 'joined') {
            return $this->fail('Kamu sudah bergabung dengan Open Match ini.', 422);
        }

        if ($result === 'started') {
            return $this->fail('Open Match sudah dimulai sehingga tidak dapat diikuti lagi.', 422);
        }

        if ($result === 'full') {
            return $this->fail('Slot '.$openMatch->capacity_label.' sudah penuh.', 422);
        }

        $openMatch->refresh()->load('booking.lapangan.venue');

        return $this->ok([
            'match' => $this->matchPayload($openMatch, $user),
        ], 'Berhasil bergabung ke Open Match.');
    }

    public function leave(Request $request, OpenMatch $openMatch)
    {
        $user = $this->currentUser($request);
        if ($user->role !== 'user') {
            return $this->fail('Endpoint ini hanya tersedia untuk user.', 403);
        }

        $result = DB::transaction(function () use ($openMatch, $user) {
            $match = OpenMatch::whereKey($openMatch->id)->lockForUpdate()->firstOrFail();
            $startsAt = $match->starts_at;

            if (! $startsAt || ! $startsAt->isFuture() || ! in_array($match->status, [
                OpenMatch::STATUS_OPEN,
                OpenMatch::STATUS_PENUH,
            ], true)) {
                return 'started';
            }

            $participant = OpenMatchParticipant::where('open_match_id', $match->id)
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $participant || strcasecmp((string) $participant->role, 'Lawan') !== 0) {
                return 'not_joined';
            }

            $participant->delete();
            $match->jumlah_bergabung = max(1, (int) $match->jumlah_bergabung - 1);
            if ($match->status === OpenMatch::STATUS_PENUH && ! $match->is_full) {
                $match->status = OpenMatch::STATUS_OPEN;
            }
            $match->save();

            return 'ok';
        });

        if ($result === 'started') {
            return $this->fail('Pembatalan hanya dapat dilakukan sebelum Open Match dimulai.', 422);
        }

        if ($result === 'not_joined') {
            return $this->fail('Kamu tidak memiliki pendaftaran aktif pada Open Match ini.', 404);
        }

        $host = OpenMatchParticipant::with('user')
            ->where('open_match_id', $openMatch->id)
            ->whereRaw('LOWER(role) = ?', ['host'])
            ->first()?->user;
        if ($host) {
            $host->notify(new ArenaUserNotification(
                'Pemain Membatalkan Keikutsertaan',
                $user->name.' membatalkan keikutsertaan di Open Match '.$openMatch->title.'.',
                route('user.openmatches', [], false),
                'open_match',
                false,
                ['reference_id' => (string) $openMatch->id, 'open_match_id' => (string) $openMatch->id, 'action' => 'open_match_left']
            ));
        }

        $openMatch->refresh()->load('booking.lapangan.venue');

        return $this->ok([
            'match' => $this->matchPayload($openMatch, $user),
        ], 'Keikutsertaan Open Match berhasil dibatalkan. Jika sudah membayar langsung ke host, hubungi host untuk membahas pengembalian dana.');
    }

    public function messages(Request $request, OpenMatch $openMatch)
    {
        $user = $this->currentUser($request);

        $this->ensureChatAccess($openMatch, $user);

        $after = max(0, (int) $request->query('after', 0));

        $messages = OpenMatchMessage::with('user:id,name,profile_photo')
            ->where('open_match_id', $openMatch->id)
            ->where('id', '>', $after)
            ->orderBy('id')
            ->limit(100)
            ->get()
            ->map(fn (OpenMatchMessage $message) => $this->messagePayload($message))
            ->values();

        return $this->ok([
            'messages' => $messages,
            'last_id' => $messages->last()['id'] ?? $after,
        ]);
    }

    public function sendMessage(
        Request $request,
        OpenMatch $openMatch,
        OpenMatchChatNotifier $chatNotifier
    )
    {
        $user = $this->currentUser($request);

        $this->ensureChatAccess($openMatch, $user);

        $validated = $request->validate([
            'message' => ['nullable', 'string', 'max:2000', 'required_without:attachment'],
            'attachment' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'required_without:message'],
        ]);

        $path = $request->file('attachment')
            ? app(MediaStorage::class)->store($request->file('attachment'), 'open-match-chat')
            : null;

        $message = OpenMatchMessage::create([
            'open_match_id' => $openMatch->id,
            'user_id' => $user->id,
            'message' => trim((string) ($validated['message'] ?? '')),
            'attachment_path' => $path,
            'attachment_name' => $request->file('attachment')?->getClientOriginalName(),
        ]);

        $message->load('user:id,name,profile_photo');

        $chatNotifier->notifyOtherParticipants($openMatch, $user, $message);

        return $this->ok([
            'message' => $this->messagePayload($message),
        ], 'Pesan berhasil dikirim.', 201);
    }

    private function ensureChatAccess(OpenMatch $openMatch, $user): void
    {
        $hostId = (int) Booking::whereKey($openMatch->booking_id)->value('user_id');

        $isParticipant = DB::table('open_match_participants')
            ->where('open_match_id', $openMatch->id)
            ->where('user_id', $user->id)
            ->exists();

        abort_unless(
            $hostId === (int) $user->id || $isParticipant,
            403,
            'Obrolan hanya untuk pembuat pertandingan dan pemain yang sudah bergabung.'
        );
    }

    public function registerEvent(Request $request, Event $event)
    {
        $user = $this->currentUser($request);

        $isTeam = ! $event->is_individual;

        $data = $request->validate([
            'team_name' => [$isTeam ? 'required' : 'nullable', 'string', 'max:150'],
            'captain_name' => ['required', 'string', 'max:150'],
            'captain_phone' => ['required', 'string', 'max:30'],
            'member_count' => [$isTeam ? 'required' : 'nullable', 'integer', 'min:1', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        abort_unless($event->status === 'Publikasi', 404);

        $event->load(['venue', 'creator.venue', 'creator.venues', 'activeRegistrations']);

        if ($event->has_started) {
            return $this->fail('Event ini sudah dimulai.', 422);
        }

        if ($event->registration_deadline && $event->registration_deadline->lt(today())) {
            return $this->fail('Pendaftaran event ini sudah ditutup.', 422);
        }

        if ((int) $event->kuota > 0 && $event->activeRegistrations->count() >= (int) $event->kuota) {
            return $this->fail('Kuota '.$event->quota_unit.' untuk event ini sudah penuh.', 422);
        }

        $alreadyRegistered = $event->activeRegistrations->firstWhere('user_id', $user->id);
        if ($alreadyRegistered) {
            return $this->fail('Kamu sudah mendaftar untuk event ini.', 422);
        }

        $participantName = $isTeam ? $data['team_name'] : $data['captain_name'];

        $registration = EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => $user->id,
            'registration_type' => $event->registration_type,
            'team_name' => $participantName,
            'captain_name' => $data['captain_name'],
            'captain_phone' => $data['captain_phone'],
            'member_count' => $isTeam ? (int) $data['member_count'] : 1,
            'notes' => $data['notes'] ?? null,
            'status' => 'Baru',
        ]);

        $organizerName = $event->creator?->name ?? 'Penyelenggara';
        $phone = $event->whatsapp_number;
        $message = $isTeam
            ? "Halo {$organizerName}, saya {$registration->captain_name} dari tim "
                ."{$registration->team_name}. Saya ingin mendaftar event \"{$event->title}\" "
                ."({$event->jenis}) pada ".optional($event->tanggal)->format('d M Y').'. '
                ."Jumlah anggota: {$registration->member_count} orang. "
                .($registration->notes ? "Catatan: {$registration->notes}. " : '')
                .'Mohon informasi teknis, kelengkapan, dan pembayaran selanjutnya. Terima kasih.'
            : "Halo {$organizerName}, saya {$registration->captain_name}. Saya ingin mendaftar sebagai peserta "
                ."event \"{$event->title}\" ({$event->jenis}) pada ".optional($event->tanggal)->format('d M Y').'. '
                .($registration->notes ? "Catatan: {$registration->notes}. " : '')
                .'Mohon informasi teknis, kelengkapan, dan pembayaran selanjutnya. Terima kasih.';
        $waUrl = $phone
            ? 'https://wa.me/'.$phone.'?text='.urlencode($message)
            : null;

        if ($event->creator) {
            $event->creator->notify(new ArenaUserNotification(
                $isTeam ? 'Pendaftaran Tim Baru' : 'Pendaftaran Peserta Baru',
                ($isTeam ? 'Tim ' : 'Peserta ').$registration->display_name.' mendaftar event '.$event->title.'.',
                route('admin.events.registrations', $event, false),
                'event',
                false,
                ['reference_id' => (string) $event->id, 'event_id' => (string) $event->id, 'registration_id' => (string) $registration->id, 'action' => 'event_registered_admin']
            ));
        }

        $event->unsetRelation('activeRegistrations');
        $event->load('activeRegistrations.user');

        return $this->ok([
            'event' => $this->eventPayload($event, $user),
            'registration' => [
                'id' => (int) $registration->id,
                'registration_type' => $registration->registration_type,
                'team_name' => $registration->team_name,
                'display_name' => $registration->display_name,
                'captain_name' => $registration->captain_name,
                'captain_phone' => $registration->captain_phone,
                'member_count' => (int) $registration->member_count,
                'status' => $registration->status,
            ],
            'whatsapp_url' => $waUrl,
        ], 'Pendaftaran berhasil disimpan. Lanjutkan konfirmasi ke WhatsApp penyelenggara.', 201);
    }

    public function cancelEventRegistration(Request $request, Event $event)
    {
        $user = $this->currentUser($request);
        if ($user->role !== 'user') {
            return $this->fail('Endpoint ini hanya tersedia untuk user.', 403);
        }

        $result = DB::transaction(function () use ($event, $user) {
            $lockedEvent = Event::whereKey($event->id)->lockForUpdate()->firstOrFail();
            if ($lockedEvent->has_started) {
                return 'started';
            }

            $registration = EventRegistration::where('event_id', $lockedEvent->id)
                ->where('user_id', $user->id)
                ->where('status', '!=', EventRegistration::STATUS_CANCELLED)
                ->lockForUpdate()
                ->latest()
                ->first();

            if (! $registration) {
                return 'not_registered';
            }

            $registration->update(['status' => EventRegistration::STATUS_CANCELLED]);

            return 'ok';
        });

        if ($result === 'started') {
            return $this->fail('Pendaftaran hanya dapat dibatalkan sebelum event dimulai.', 422);
        }

        if ($result === 'not_registered') {
            return $this->fail('Kamu tidak memiliki pendaftaran aktif untuk event ini.', 404);
        }

        if ($event->creator) {
            $event->creator->notify(new ArenaUserNotification(
                'Pendaftaran Event Dibatalkan',
                $user->name.' membatalkan pendaftaran pada event '.$event->title.'.',
                route('admin.events.registrations', $event, false),
                'event',
                false,
                ['reference_id' => (string) $event->id, 'event_id' => (string) $event->id, 'action' => 'event_registration_cancelled']
            ));
        }

        $event->unsetRelation('activeRegistrations');
        $event->load('activeRegistrations.user');

        return $this->ok([
            'event' => $this->eventPayload($event, $user),
        ], 'Pendaftaran event berhasil dibatalkan. Jika sudah membayar langsung ke penyelenggara, hubungi penyelenggara untuk membahas pengembalian dana.');
    }

    private function messagePayload(OpenMatchMessage $message): array
    {
        return [
            'id' => (int) $message->id,
            'message' => $message->message,
            'user_id' => (int) $message->user_id,
            'user_name' => $message->user?->name ?? 'Pemain',
            'user_photo_url' => $message->user?->profile_photo_url,
            'created_at' => $message->created_at?->toIso8601String(),
            'time' => $message->created_at?->format('H:i'),
            'attachment_url' => $this->absoluteImage($message->attachment_path),
            'attachment_name' => $message->attachment_name,
        ];
    }
}
