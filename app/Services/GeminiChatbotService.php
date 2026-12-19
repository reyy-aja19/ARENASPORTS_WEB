<?php

namespace App\Services;

use App\Models\ChatbotSetting;
use App\Models\Lapangan;
use App\Models\Venue;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class GeminiChatbotService
{
    public function reply(string $message, ?float $lat = null, ?float $lng = null): array
    {
        $setting = ChatbotSetting::first();
        if ($setting && ! $setting->is_enabled) {
            return $this->result('Maaf, asisten AI sedang tidak aktif. Silakan hubungi admin.');
        }

        $apiKey = (string) config('services.gemini.api_key');
        if ($apiKey === '') {
            return $this->result('Maaf, layanan AI belum dikonfigurasi. Tambahkan GEMINI_API_KEY di file .env.');
        }

        $configuredModel = $setting?->model ?: (string) config('services.gemini.model', 'gemini-flash-lite-latest');
        $configuredModel = preg_replace('/[^a-zA-Z0-9._-]/', '', $configuredModel) ?: 'gemini-flash-lite-latest';

        $systemPrompt = trim((string) ($setting?->system_prompt ?? ''));
        if ($systemPrompt === '') {
            $systemPrompt = 'Anda adalah Arena Assistant, asisten resmi ArenaSports. Jawab dengan ramah, jelas, singkat, dan dalam Bahasa Indonesia. Bantu pengguna soal booking lapangan, pembayaran, venue, promo, poin, open match, event, akun, dan penarikan saldo venue.';
        }
        $systemPrompt .= "\n\nAturan format jawaban:\n- Jangan gunakan markdown tebal/miring seperti ***, **, __, atau #.\n- Gunakan bullet sederhana '-' jika perlu daftar.\n- Jawab ringkas, akurat, dan mudah dibaca di chat.\n- Jangan menyebut refund/pengembalian dana.\n- Jika pertanyaan bukan tentang rekomendasi venue/lapangan, jangan menyarankan atau menampilkan daftar lapangan.\n- Jika menyebut promo/venue/lapangan, hanya gunakan data yang ada di konteks.\n\nAlur bisnis ArenaSports (gunakan sebagai acuan):\n- Booking: user pilih venue/lapangan, pilih tanggal & jam yang tersedia, cek ringkasan harga, lalu konfirmasi booking.\n- Promo saat booking: sistem otomatis menerapkan promo aktif terbaik yang memenuhi syarat (diskon/gratis jam/harga khusus/paket, sesuai periode, hari, jam, kuota, minimal durasi/transaksi, dan cakupan venue/lapangan). User juga bisa memakai voucher hasil tukar poin jika memenuhi syarat.\n- Pembayaran booking: bisa Midtrans (pembayaran online, status diperbarui otomatis) atau Tunai/Cash (bayar ke pengelola venue, lalu admin venue mengonfirmasi pembayaran). Booking Midtrans yang belum dibayar bisa kedaluwarsa otomatis.\n- Pembatalan: user hanya bisa membatalkan booking yang belum lunas. Booking yang sudah lunas tidak bisa dibatalkan dari aplikasi.\n- Reschedule: hanya untuk booking lunas, diajukan user, tanpa biaya tambahan, durasi tetap sama, dan menunggu persetujuan admin venue. Sistem menolak jika jam baru bentrok atau melewati jam operasional.\n- Perpanjangan jam: bisa diajukan dari detail booking lunas sebelum waktu main dimulai; biaya mengikuti harga/aturan lapangan; bisa memakai voucher gratis jam jika memenuhi syarat.\n- Ulasan/rating: bisa dikirim setelah booking lunas dan waktu bermain selesai, 1 ulasan per booking.\n- Poin: user mendapat 10 poin untuk setiap transaksi booking/perpanjangan yang berhasil/lunas. Poin bisa ditukar di menu Poin/Reward menjadi voucher.\n- Promo: ada 2 jenis. (1) Promo venue/platform aktif yang dikelola admin venue atau superadmin (bisa promo venue tertentu atau promo global multi-venue). (2) Voucher hasil tukar poin (dipakai saat booking/perpanjangan jika memenuhi syarat).\n- Open Match: user bisa buat/gabung open match dari booking lunas; kontak WhatsApp hanya muncul jika pembuat mengisi nomor.\n- Event/Turnamen: user bisa lihat dan daftar event yang tersedia.\n- Daftar venue: pemilik venue mengajukan pendaftaran venue melalui menu Daftarkan Venue, lalu menunggu verifikasi superadmin.\n- Penarikan saldo venue: admin venue mengajukan penarikan saldo (minimal Rp 10.000) ke rekening/e-wallet, lalu superadmin memverifikasi/menandai dibayar atau menolak dengan alasan.\n- Peran pengelola: admin venue mengelola venue/lapangan/booking/promo miliknya; superadmin mengelola platform, verifikasi venue, dan verifikasi penarikan.
- Status ketersediaan: status lapangan/venue mengikuti jam operasional WIB. Jika di luar jam operasional (belum buka/sudah tutup, termasuk tutup 00:00 sebagai akhir hari), tampilkan/status dianggap Tutup; jika sedang perbaikan tetap tampil Perbaikan.
- Open match: pembuat match (host) bisa membatalkan open match sebelum selesai; peserta yang sudah join bisa batal ikut (leave) sebelum match dimulai sehingga slot kembali tersedia. Match yang dibatalkan berstatus Dibatalkan.
- PIN akun: user bisa buat PIN 6 digit untuk keamanan akun dan bisa reset/lupa PIN melalui verifikasi sesuai alur aplikasi.";

        $context = $this->buildContext($lat, $lng);
        $cards = $this->buildCards($message, $lat, $lng);
        $prompt = $systemPrompt . "\n\nKonteks data ArenaSports saat ini:\n" . $context . "\n\nPesan pengguna: " . $message . "\n\nJawab secara membantu dan ringkas.";

        $models = array_values(array_unique(array_filter([
            $configuredModel,
            'gemini-flash-lite-latest',
            'gemini-flash-latest',
            'gemini-3.5-flash-lite',
            'gemini-3.5-flash',
            'gemini-2.5-flash',
        ])));

        $lastError = null;
        foreach ($models as $model) {
            $result = $this->callGemini($apiKey, $model, $prompt);
            if ($result['ok'] === true) {
                return $this->result($this->cleanReply($result['text']), $cards);
            }
            $lastError = $result;
            $status = (int) ($result['status'] ?? 0);
            // Retry next model for not-found, unavailable, rate limit, or timeout/network errors.
            if (in_array($status, [404, 429, 503, 0], true)) {
                Log::warning('Gemini model unavailable, trying fallback', ['model' => $model, 'status' => $status]);
                continue;
            }
            break;
        }

        $status = (int) ($lastError['status'] ?? 0);
        $body = (string) ($lastError['body'] ?? '');
        Log::warning('Gemini chatbot error', ['status' => $status, 'body' => $body, 'model' => $configuredModel]);

        if ($status === 400 && str_contains($body, 'API_KEY_INVALID')) {
            return $this->result('Maaf, API key Gemini tidak valid. Silakan periksa GEMINI_API_KEY di pengaturan server.', $cards);
        }
        if ($status === 404) {
            return $this->result('Maaf, model Gemini yang dikonfigurasi tidak tersedia. Coba ganti model di Pengaturan Chatbot Admin (contoh: gemini-flash-lite-latest atau gemini-flash-latest).', $cards);
        }

        return $this->result('Maaf, asisten AI sedang mengalami gangguan. Coba lagi sebentar ya.', $cards);
    }

    private function callGemini(string $apiKey, string $model, string $prompt): array
    {
        try {
            $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";
            $response = Http::timeout(20)->acceptJson()->post($url, [
                'contents' => [
                    [
                        'role' => 'user',
                        'parts' => [['text' => $prompt]],
                    ],
                ],
                'generationConfig' => [
                    'temperature' => 0.4,
                    'maxOutputTokens' => 500,
                ],
            ]);

            if (! $response->successful()) {
                return ['ok' => false, 'status' => $response->status(), 'body' => $response->body()];
            }

            $text = trim((string) data_get($response->json(), 'candidates.0.content.parts.0.text'));
            if ($text === '') {
                return ['ok' => false, 'status' => 200, 'body' => 'empty_text'];
            }

            return ['ok' => true, 'text' => $text];
        } catch (\Throwable $e) {
            Log::error('Gemini chatbot exception', ['message' => $e->getMessage(), 'model' => $model]);
            return ['ok' => false, 'status' => 0, 'body' => $e->getMessage()];
        }
    }

    private function buildContext(?float $lat, ?float $lng): string
    {
        $lines = [];

        $promos = \App\Models\Promo::query()->active()->with(['venue:id,name,city'])->latest()->take(5)->get();
        $lines[] = 'Promo venue aktif:';
        if ($promos->isNotEmpty()) {
            foreach ($promos as $p) {
                $venueName = $p->venue?->name ?? 'Semua venue terpilih';
                $start = $p->start_date?->format('d M Y') ?? 'Sekarang';
                $end = $p->end_date?->format('d M Y') ?? 'Selesai';
                $period = $p->period_label ?? ($start . ' - ' . $end);
                $lines[] = '- ' . $p->name . ' | ' . ($p->value_label ?? 'Promo') . ' | venue: ' . $venueName . ' | periode: ' . $period . ' | url: ' . url('/promo/' . $p->id);
            }
        } else {
            $lines[] = '- Saat ini belum ada promo venue aktif.';
        }

        try {
            $rewardVouchers = \App\Models\Reward::query()
                ->when(\Illuminate\Support\Facades\Schema::hasColumn('rewards', 'is_active'), fn ($q) => $q->where('is_active', true))
                ->when(\Illuminate\Support\Facades\Schema::hasColumn('rewards', 'status'), fn ($q) => $q->where('status', 'Aktif'))
                ->latest()
                ->take(5)
                ->get();
            $lines[] = 'Voucher/reward poin (tukar poin):';
            if ($rewardVouchers->isNotEmpty()) {
                foreach ($rewardVouchers as $r) {
                    $cost = $r->points_required ?? $r->point_cost ?? $r->points ?? null;
                    $lines[] = '- ' . ($r->name ?? 'Reward') . ' | poin: ' . ($cost ?? '-') . ' | tipe: ' . ($r->voucher_type ?? $r->type ?? 'voucher') . ' | nilai: ' . ($r->voucher_value ?? $r->value ?? '-');
                }
            } else {
                $lines[] = '- Belum ada data voucher reward yang bisa ditampilkan.';
            }
        } catch (\Throwable $e) {
            $lines[] = 'Voucher/reward poin: data tidak bisa dimuat saat ini.';
        }

        $courts = Lapangan::with(['venue:id,name,city,address,photo'])->bookable()->orderBy('harga')->take(6)->get();
        if ($courts->isNotEmpty()) {
            $lines[] = 'Lapangan tersedia (gunakan hanya jika user minta rekomendasi/cari lapangan):';
            foreach ($courts as $c) {
                $image = $this->absoluteImageUrl($c->foto_url ?: $c->venue?->photo_url);
                $lines[] = '- ' . $c->nama . ' (' . $c->jenis . ') - Rp ' . number_format((int) $c->harga, 0, ',', '.') . '/jam, venue: ' . ($c->venue?->name ?? '-') . ', kota: ' . ($c->venue?->city ?? '-') . ', url: ' . url('/user/venue/' . $c->venue_id) . ', gambar: ' . ($image ?? '-');
            }
        }

        $venues = Venue::where('status', 'Aktif')->withMin(['lapangans as min_price' => fn ($q) => $q->where('status', 'Aktif')], 'harga')->take(6)->get(['id', 'name', 'city', 'address', 'photo']);
        if ($venues->isNotEmpty()) {
            $lines[] = 'Venue aktif (gunakan hanya jika user minta rekomendasi/cari venue):';
            foreach ($venues as $v) {
                $price = $v->min_price ? 'mulai Rp ' . number_format((int) $v->min_price, 0, ',', '.') . '/jam' : 'harga hubungi venue';
                $image = $this->absoluteImageUrl($v->photo_url);
                $lines[] = '- ' . $v->name . ' (' . ($v->city ?? '-') . ') ' . ($v->address ?? '') . ' | ' . $price . ' | url: ' . url('/user/venue/' . $v->id) . ' | gambar: ' . ($image ?? '-');
            }
        }

        $lines[] = 'Fitur utama: booking lapangan, promo otomatis saat booking, pembayaran Midtrans/tunai, pembatalan booking belum lunas, reschedule booking lunas (perlu persetujuan admin venue), perpanjangan jam, voucher poin, poin reward (10 poin per transaksi berhasil), ulasan setelah selesai, open match, event/turnamen, daftarkan venue, penarikan saldo venue.';
        return implode("\n", $lines);
    }

    private function buildCards(string $message, ?float $lat, ?float $lng): array
    {
        $msg = mb_strtolower(trim($message));
        $cards = [];

        $wantsPromo = str_contains($msg, 'promo') || str_contains($msg, 'diskon') || str_contains($msg, 'voucher') || str_contains($msg, 'kupon');
        $asksRecommendation = str_contains($msg, 'rekomend') || str_contains($msg, 'terdekat')
            || str_contains($msg, 'dekat sini') || str_contains($msg, 'sekitar')
            || str_contains($msg, 'cari lapangan') || str_contains($msg, 'cari venue')
            || str_contains($msg, 'daftar lapangan') || str_contains($msg, 'daftar venue')
            || str_contains($msg, 'list lapangan') || str_contains($msg, 'list venue')
            || str_contains($msg, 'lapangan apa') || str_contains($msg, 'venue apa')
            || str_contains($msg, 'saran lapangan') || str_contains($msg, 'saran venue')
            || str_contains($msg, 'mau main') || str_contains($msg, 'cari tempat');
        $wantsCourtList = $asksRecommendation
            || str_contains($msg, 'lapangan tersedia') || str_contains($msg, 'sewa lapangan')
            || str_contains($msg, 'booking lapangan sekarang')
            || str_contains($msg, 'main futsal') || str_contains($msg, 'main badminton') || str_contains($msg, 'main basket');
        $wantsVenue = $asksRecommendation || str_contains($msg, 'venue tersedia');

        if ($wantsPromo) {
            $promos = \App\Models\Promo::query()->active()->with('venue:id,name,city')->latest()->take(3)->get();
            foreach ($promos as $promo) {
                $image = $this->absoluteImageUrl($promo->banner_url);
                $cards[] = [
                    'type' => 'promo',
                    'id' => (int) $promo->id,
                    'promo_id' => (int) $promo->id,
                    'title' => $promo->name,
                    'name' => $promo->name,
                    'subtitle' => ($promo->value_label ?? 'Promo') . ' - ' . ($promo->venue?->name ?? 'ArenaSports'),
                    'description' => $promo->description ?? '',
                    'image' => $image,
                    'image_url' => $image,
                    'banner_url' => $image,
                    'url' => url('/promo/' . $promo->id),
                    'meta' => $promo->period_label ?? '',
                    'venue_name' => $promo->venue?->name ?? '',
                ];
            }
        }

        // Hanya tampilkan kartu venue/lapangan saat pengguna memang meminta rekomendasi/daftar.
        if ($wantsVenue && ! $wantsPromo) {
            $venues = Venue::where('status', 'Aktif')
                ->withMin(['lapangans as min_price' => fn ($q) => $q->where('status', 'Aktif')], 'harga')
                ->latest()->take(3)->get(['id', 'name', 'city', 'address', 'photo']);
            foreach ($venues as $venue) {
                $image = $this->absoluteImageUrl($venue->photo_url);
                $price = (int) ($venue->min_price ?? 0);
                $cards[] = [
                    'type' => 'venue',
                    'venue_id' => (int) $venue->id,
                    'id' => (int) $venue->id,
                    'name' => $venue->name,
                    'venue_name' => $venue->name,
                    'title' => $venue->name,
                    'subtitle' => ($venue->city ?? 'Venue') . ($price > 0 ? ' - Mulai Rp ' . number_format($price, 0, ',', '.') . '/jam' : ''),
                    'type_label' => 'Venue',
                    'court_type' => 'Venue',
                    'price' => $price,
                    'image' => $image,
                    'image_url' => $image,
                    'venue_address' => $venue->address ?? '',
                    'address' => $venue->address ?? '',
                    'rating' => (float) ($venue->rating ?? 0),
                    'review_count' => (int) ($venue->review_count ?? 0),
                    'distance_km' => null,
                    'url' => url('/user/venue/' . $venue->id),
                    'meta' => $venue->address ?? '',
                ];
            }
        }

        if ($wantsCourtList && ! $wantsPromo) {
            $courts = Lapangan::with('venue:id,name,city,address,photo')->bookable()->orderBy('harga')->take(3)->get();
            foreach ($courts as $court) {
                $image = $this->absoluteImageUrl($court->foto_url ?: $court->venue?->photo_url);
                $price = (int) ($court->harga ?? 0);
                $venueName = $court->venue?->name ?? '';
                $cards[] = [
                    'type' => 'court',
                    'court_id' => (int) $court->id,
                    'id' => (int) $court->id,
                    'venue_id' => (int) $court->venue_id,
                    'name' => $court->nama,
                    'venue_name' => $venueName,
                    'title' => $court->nama,
                    'subtitle' => ($court->jenis ?? 'Lapangan') . ' - Rp ' . number_format($price, 0, ',', '.') . '/jam',
                    'type_label' => $court->jenis ?? 'Lapangan',
                    'court_type' => $court->jenis ?? 'Lapangan',
                    'price' => $price,
                    'image' => $image,
                    'image_url' => $image,
                    'venue_address' => $court->venue?->address ?? '',
                    'address' => $court->venue?->address ?? '',
                    'rating' => (float) ($court->rating ?? 0),
                    'review_count' => (int) ($court->review_count ?? 0),
                    'distance_km' => null,
                    'url' => url('/user/venue/' . $court->venue_id),
                    'meta' => $venueName,
                ];
            }
        }

        return array_values(array_slice($cards, 0, 4));
    }

    private function absoluteImageUrl(?string $path): ?string
    {
        $path = trim((string) $path);
        if ($path === '') {
            return null;
        }

        if (preg_match('/^(?:https?:)?\/\//i', $path) || str_starts_with($path, 'data:')) {
            return $path;
        }

        return url($path);
    }

    private function cleanReply(string $text): string
    {
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/\*{3,}/', '', $text); // remove ***
        $text = preg_replace('/^\s*#{1,6}\s*/m', '', $text); // remove markdown headings
        $text = preg_replace('/\*\*(.*?)\*\*/s', '$1', $text); // bold
        $text = preg_replace('/__(.*?)__/s', '$1', $text); // underline bold
        $text = preg_replace('/`([^`]+)`/', '$1', $text);
        $text = preg_replace('/^\s*[•·▪◦]+\s*/mu', '- ', $text); // normalize bullets
        $text = preg_replace('/\s*[•·▪◦]\s*/u', ' ', $text); // remove inline bullets
        $text = preg_replace("/\n{3,}/", "\n\n", trim($text));
        return trim($text);
    }

    private function result(string $reply, array $cards = []): array
    {
        return [
            'reply' => $this->cleanReply($reply),
            'cards' => array_values($cards),
        ];
    }
}