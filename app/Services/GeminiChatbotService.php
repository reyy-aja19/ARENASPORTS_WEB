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
            $systemPrompt = 'Anda adalah Arena Assistant, asisten resmi ArenaSports. Jawab dengan ramah, jelas, singkat, dan dalam Bahasa Indonesia. Bantu pengguna soal booking lapangan, pembayaran, venue, promo, poin, open match, event, dan akun. Jika tidak yakin, sarankan pengguna menghubungi admin/venue terkait.';
        }
        $systemPrompt .= "\n\nAturan format jawaban:\n- Jangan gunakan markdown tebal/miring seperti ***, **, __, atau #.\n- Gunakan bullet sederhana '-' jika perlu daftar.\n- Jawab ringkas dan mudah dibaca di chat.\n- Jika menyebut promo/venue/lapangan, sebutkan nama, harga/promo, dan lokasi singkat bila tersedia.\n\nAlur ArenaSports yang penting:\n- Promo venue: diskon/gratis jam dari venue/admin yang tampil di halaman promo dan bisa dipakai saat booking (sesuai syarat).\n- Voucher poin: user dapat poin (10 poin per transaksi berhasil), lalu tukar poin di menu Poin/Reward menjadi voucher; voucher dipakai saat booking/perpanjangan jika memenuhi syarat.\n- Jadi saat user tanya promo, jelaskan kedua jenis ini (promo venue aktif dan voucher hasil tukar poin) sesuai konteks data.\n- Jangan memberi jawaban kontradiktif seperti bilang tidak ada promo tapi menyuruh lihat promo aktif.";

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
                $period = $p->period_label ?? (($p->start_at?->format('d M Y')) . ' - ' . ($p->end_at?->format('d M Y')));
                $lines[] = '- ' . $p->name . ' | ' . ($p->value_label ?? 'Promo') . ' | venue: ' . $venueName . ' | periode: ' . $period . ' | url: ' . url('/promo/' . $p->id);
            }
        } else {
            $lines[] = '- Saat ini belum ada promo venue aktif.';
        }

        try {
            $rewardVouchers = \App\Models\Reward::query()
                ->when(\Illuminate\Support\Facades\Schema::hasColumn('rewards','is_active'), fn($q) => $q->where('is_active', true))
                ->when(\Illuminate\Support\Facades\Schema::hasColumn('rewards','status'), fn($q) => $q->where('status', 'Aktif'))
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
            $lines[] = 'Lapangan tersedia:';
            foreach ($courts as $c) {
                $lines[] = '- ' . $c->nama . ' (' . $c->jenis . ') - Rp ' . number_format((int) $c->harga, 0, ',', '.') . '/jam, venue: ' . ($c->venue?->name ?? '-') . ', kota: ' . ($c->venue?->city ?? '-') . ', gambar: ' . ($c->photo_url ?: ($c->venue?->photo_url ?? '-'));
            }
        }

        $venues = Venue::where('status', 'Aktif')->withMin(['lapangans as min_price' => fn ($q) => $q->where('status', 'Aktif')], 'harga')->take(6)->get(['id', 'name', 'city', 'address', 'photo']);
        if ($venues->isNotEmpty()) {
            $lines[] = 'Venue aktif:';
            foreach ($venues as $v) {
                $price = $v->min_price ? 'mulai Rp ' . number_format((int) $v->min_price, 0, ',', '.') . '/jam' : 'harga hubungi venue';
                $lines[] = '- ' . $v->name . ' (' . ($v->city ?? '-') . ') ' . ($v->address ?? '') . ' | ' . $price . ' | gambar: ' . ($v->photo_url ?? '-');
            }
        }

        $lines[] = 'Fitur: booking lapangan, pembayaran Midtrans/tunai, promo & voucher, poin reward (10 poin per transaksi berhasil), open match, event/turnamen, daftarkan venue.';
        return implode("\n", $lines);
    }

    private function buildCards(string $message, ?float $lat, ?float $lng): array
    {
        $msg = mb_strtolower($message);
        $cards = [];

        $wantsPromo = str_contains($msg, 'promo') || str_contains($msg, 'diskon') || str_contains($msg, 'voucher') || str_contains($msg, 'poin');
        $wantsVenue = str_contains($msg, 'venue') || str_contains($msg, 'tempat') || str_contains($msg, 'rekomend');
        $wantsCourt = str_contains($msg, 'lapangan') || str_contains($msg, 'booking') || str_contains($msg, 'sewa');

        if ($wantsPromo) {
            $promos = \App\Models\Promo::query()->active()->with('venue:id,name,city')->latest()->take(3)->get();
            foreach ($promos as $promo) {
                $cards[] = [
                    'type' => 'promo',
                    'title' => $promo->name,
                    'subtitle' => ($promo->value_label ?? 'Promo') . ' - ' . ($promo->venue?->name ?? 'ArenaSports'),
                    'image' => $promo->banner_url,
                    'url' => url('/promo/' . $promo->id),
                    'meta' => $promo->period_label ?? '',
                ];
            }
            // Jika tanya promo tapi tidak ada promo venue aktif, jangan tampilkan kartu venue random.
        }

        if (($wantsVenue || (!$wantsPromo && empty($cards))) && !($wantsPromo && !$wantsVenue && !$wantsCourt)) {
            $venues = Venue::where('status', 'Aktif')
                ->withMin(['lapangans as min_price' => fn ($q) => $q->where('status', 'Aktif')], 'harga')
                ->latest()->take(3)->get(['id', 'name', 'city', 'address', 'photo']);
            foreach ($venues as $venue) {
                $cards[] = [
                    'type' => 'venue',
                    'title' => $venue->name,
                    'subtitle' => ($venue->city ?? 'Venue') . ($venue->min_price ? ' - Mulai Rp ' . number_format((int) $venue->min_price, 0, ',', '.') . '/jam' : ''),
                    'image' => $venue->photo_url,
                    'url' => url('/user/venue/' . $venue->id),
                    'meta' => $venue->address ?? '',
                ];
            }
        }

        if ($wantsCourt) {
            $courts = Lapangan::with('venue:id,name,city')->bookable()->orderBy('harga')->take(3)->get();
            foreach ($courts as $court) {
                $cards[] = [
                    'type' => 'court',
                    'title' => $court->nama,
                    'subtitle' => ($court->jenis ?? 'Lapangan') . ' - Rp ' . number_format((int) $court->harga, 0, ',', '.') . '/jam',
                    'image' => $court->photo_url ?: $court->venue?->photo_url,
                    'url' => url('/user/venue/' . $court->venue_id),
                    'meta' => $court->venue?->name ?? '',
                ];
            }
        }

        return array_values(array_slice($cards, 0, 4));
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