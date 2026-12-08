<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Venue;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Penghapusan venue beserta lapangan dan media yang menempel padanya.
 *
 * Venue yang sudah memiliki riwayat transaksi (booking/penarikan) tidak
 * diizinkan dihapus agar data keuangan dan riwayat operasional tetap utuh.
 */
class VenueDeletionService
{
    public function __construct(private MediaStorage $media)
    {
    }

    /**
     * Hapus venue, seluruh lapangannya, dan file gambarnya.
     *
     * @throws ValidationException jika venue masih memiliki riwayat transaksi
     */
    public function delete(Venue $venue): void
    {
        $this->ensureCanBeDeleted($venue);

        DB::transaction(function () use ($venue) {
            $venue->loadMissing('lapangans');

            foreach ($venue->lapangans as $lapangan) {
                foreach ((array) ($lapangan->foto_gallery ?? []) as $path) {
                    $this->media->delete($path);
                }

                $this->media->delete($lapangan->foto);

                $lapangan->delete();
            }

            foreach ((array) ($venue->gallery ?? []) as $path) {
                $this->media->delete($path);
            }

            $this->media->delete($venue->photo);

            $venue->delete();
        });
    }

    /**
     * Pastikan venue aman untuk dihapus.
     *
     * @throws ValidationException
     */
    public function ensureCanBeDeleted(Venue $venue): void
    {
        $hasBookings = Booking::query()
            ->whereHas('lapangan', fn ($query) => $query->where('venue_id', $venue->id))
            ->exists();

        if ($hasBookings) {
            throw ValidationException::withMessages([
                'venue' => 'Venue tidak dapat dihapus karena sudah memiliki riwayat booking. Silakan nonaktifkan venue jika tidak ingin ditampilkan lagi.',
            ]);
        }

        if ($venue->withdrawals()->exists()) {
            throw ValidationException::withMessages([
                'venue' => 'Venue tidak dapat dihapus karena sudah memiliki riwayat penarikan saldo.',
            ]);
        }
    }
}
