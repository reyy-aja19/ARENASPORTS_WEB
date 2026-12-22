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

        // Pertanyaan katalog (promo, harga, buka/tutup, jarak, rating, ketersediaan)
        // dijawab deterministik langsung dari database agar akurat dan cepat.
        try {
            $catalogAnswer = app(ChatbotCatalogService::class)->answer($message, $lat, $lng);
            if ($catalogAnswer !== null) {
                return $this->result($catalogAnswer['reply'], $catalogAnswer['cards']);
            }
        } catch (\Throwable $e) {
            Log::warning('Chatbot catalog error', ['message' => $e->getMessage()]);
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
        $systemPrompt .= "\n\nAturan format jawaban:\n- Jangan gunakan markdown tebal/miring seperti ***, **, __, atau #.\n- Gunakan bullet sederhana '-' jika perlu daftar.\n- Jawab ringkas, akurat, dan mudah dibaca di chat.\n- Jangan menyebut refund/pengembalian dana.\n- Jika pertanyaan bukan tentang rekomendasi venue/lapangan, jangan menyarankan atau menampilkan daftar lapangan.\n- Jika menyebut promo/venue/lapangan, hanya gunakan data yang ada di konteks.
- Pertanyaan promo, harga termurah/termahal, venue/lapangan buka atau tutup, terdekat/terjauh, rating, dan ketersediaan sudah dijawab dari data katalog; jangan mengarang angka, jarak, jam buka, atau promo.
- Jika pengguna menanyakan lokasi terdekat/terjauh tetapi koordinatnya tidak tersedia, minta pengguna mengaktifkan izin lokasi atau menyebutkan kota/area.
- Waktu saat ini dalam WIB tercantum di konteks; gunakan sebagai acuan status buka/tutup.\n\nAlur bisnis ArenaSports (gunakan sebagai acuan):\n- Booking: user pilih venue/lapangan, pilih tanggal & jam yang tersedia, cek ringkasan harga, lalu konfirmasi booking.\n- Promo saat booking: sistem otomatis menerapkan promo aktif terbaik yang memenuhi syarat (diskon/gratis jam/harga khusus/paket, sesuai periode, hari, jam, kuota, minimal durasi/transaksi, dan cakupan venue/lapangan). User juga bisa memakai voucher hasil tukar poin jika memenuhi syarat.\n- Pembayaran booking: bisa Midtrans (pembayaran online, status diperbarui otomatis) atau Tunai/Cash (bayar ke pengelola venue, lalu admin venue mengonfirmasi pembayaran). Booking Midtrans yang belum dibayar bisa kedaluwarsa otomatis.\n- Pembatalan: user hanya bisa membatalkan booking yang belum lunas. Booking yang sudah lunas tidak bisa dibatalkan dari aplikasi.\n- Reschedule: hanya untuk booking lunas, diajukan user, tanpa biaya tambahan, durasi tetap sama, dan menunggu persetujuan admin venue. Sistem menolak jika jam baru bentrok atau melewati jam operasional.\n- Perpanjangan jam: bisa diajukan dari detail booking lunas sebelum waktu main dimulai; biaya mengikuti harga/aturan lapangan; bisa memakai voucher gratis jam jika memenuhi syarat.\n- Ulasan/rating: bisa dikirim setelah booking lunas dan waktu bermain selesai, 1 ulasan per booking.\n- Poin: user mendapat 10 poin untuk setiap transaksi booking/perpanjangan yang berhasil/lunas. Poin bisa ditukar di menu Poin/Reward menjadi voucher.\n- Promo: ada 2 jenis. (1) Promo venue/platform aktif yang dikelola admin venue atau superadmin (bisa promo venue tertentu atau promo global multi-venue). (2) Voucher hasil tukar poin (dipakai saat booking/perpanjangan jika memenuhi syarat).\n- Open Match: user bisa buat/gabung open match dari booking lunas; kontak WhatsApp hanya muncul jika pembuat mengisi nomor.\n- Event/Turnamen: user bisa lihat dan daftar event yang tersedia.\n- Daftar venue: pemilik venue mengajukan pendaftaran venue melalui menu Daftarkan Venue, lalu menunggu verifikasi superadmin.\n- Penarikan saldo venue: admin venue mengajukan penarikan saldo (minimal Rp 10.000) ke rekening/e-wallet, lalu superadmin memverifikasi/menandai dibayar atau menolak dengan alasan.\n- Peran pengelola: admin venue mengelola venue/lapangan/booking/promo miliknya; superadmin mengelola platform, verifikasi venue, dan verifikasi penarikan.
- Status ketersediaan: status lapangan/venue mengikuti jam operasional WIB. Jika di luar jam operasional (belum buka/sudah tutup, termasuk tutup 00:00 sebagai akhir hari), tampilkan/status dianggap Tutup; jika sedang perbaikan tetap tampil Perbaikan.
- Open match: pembuat match (host) bisa membatalkan open match sebelum selesai; peserta yang sudah join bisa batal ikut (leave) sebelum match dimulai sehingga slot kembali tersedia. Match yang dibatalkan berstatus Dibatalkan.
- PIN akun: user bisa buat PIN 6 digit untuk keamanan akun dan bisa reset/lupa PIN melalui verifikasi sesuai alur aplikasi.";

        $context = $this->buildContext($lat, $lng);
        $cards = [];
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
                    'maxOutputTokens' => 800,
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
        $lines[] = 'Waktu sekarang (WIB): ' . now('Asia/Jakarta')->translatedFormat('l, d F Y H:i');
        $lines[] = $lat !== null && $lng !== null
            ? 'Koordinat pengguna tersedia (lat ' . $lat . ', lng ' . $lng . '); gunakan untuk menghitung jarak bila relevan.'
            : 'Koordinat pengguna tidak tersedia; jangan mengarang jarak.';

        $promos = \App\Models\Promo::query()->active()->with(['venue:id,name,city', 'venues:id,name'])->orderByDesc('priority')->take(10)->get()->unique('id');
        $lines[] = 'Promo venue aktif:';
        if ($promos->isNotEmpty()) {
            foreach ($promos as $p) {
                $lines[] = '- ' . $p->name . ' | ' . ($p->value_label ?? 'Promo') . ' | venue: ' . $p->venue_label . ' | periode: ' . $p->period_label . ' | hari: ' . $p->days_label . ' | jam: ' . $p->time_label . ' | url: ' . url('/promo/' . $p->id);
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

        $pricing = app(CourtPricingService::class);
        $courts = Lapangan::with(['venue', 'priceRules'])->bookable()->get()
            ->map(function (Lapangan $court) use ($pricing) {
                $court->effective_min_price = $pricing->minimumPrice($court);
                $court->venue_open_now = $court->venue ? (bool) $court->venue->is_open_now : true;
                return $court;
            })
            ->sortBy('effective_min_price')
            ->take(10);
        if ($courts->isNotEmpty()) {
            $lines[] = 'Lapangan tersedia (urut termurah):';
            foreach ($courts as $c) {
                $lines[] = '- ' . $c->nama . ' (' . $c->jenis . ') - Rp ' . number_format((int) $c->effective_min_price, 0, ',', '.') . '/jam, venue: ' . ($c->venue?->name ?? '-') . ', kota: ' . ($c->venue?->city ?? '-') . ', status: ' . ($c->venue_open_now ? 'Buka sekarang' : 'Tutup sekarang') . ' (' . ($c->venue?->operating_hours_text ?? '-') . '), url: ' . url('/user/venue/' . $c->venue_id);
            }
        }

        $venues = Venue::where('status', 'Aktif')->get();
        if ($venues->isNotEmpty()) {
            $lines[] = 'Venue aktif:';
            foreach ($venues->take(15) as $v) {
                $lines[] = '- ' . $v->name . ' (' . ($v->city ?? '-') . ') ' . ($v->address ?? '') . ' | ' . ($v->is_open_now ? 'Buka sekarang' : 'Tutup sekarang') . ' | jam: ' . $v->operating_hours_text . ' | hari: ' . $v->operating_days_text . ' | url: ' . url('/user/venue/' . $v->id);
            }
        }

        $lines[] = 'Fitur utama: booking lapangan, promo otomatis saat booking, pembayaran Midtrans/tunai, pembatalan booking belum lunas, reschedule booking lunas (perlu persetujuan admin venue), perpanjangan jam, voucher poin, poin reward (10 poin per transaksi berhasil), ulasan setelah selesai, open match, event/turnamen, daftarkan venue, penarikan saldo venue.';
        return implode("\n", $lines);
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