<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $normalize = static function (?string $phone): string {
            $digits = preg_replace('/[^0-9]/', '', (string) $phone) ?? '';

            if (str_starts_with($digits, '0')) {
                return '62'.substr($digits, 1);
            }

            return $digits;
        };

        $rows = DB::table('open_matches')
            ->join('bookings', 'bookings.id', '=', 'open_matches.booking_id')
            ->join('users', 'users.id', '=', 'bookings.user_id')
            ->whereNotNull('open_matches.contact_phone')
            ->select('open_matches.id', 'open_matches.contact_phone', 'users.phone as creator_phone')
            ->get();

        foreach ($rows as $row) {
            $contact = $normalize($row->contact_phone);
            $creator = $normalize($row->creator_phone);

            if ($contact !== '' && $contact === $creator) {
                DB::table('open_matches')
                    ->where('id', $row->id)
                    ->update(['contact_phone' => null]);
            }
        }
    }

    public function down(): void
    {
        // Tidak dapat dikembalikan karena data lama memang terisi otomatis.
    }
};
