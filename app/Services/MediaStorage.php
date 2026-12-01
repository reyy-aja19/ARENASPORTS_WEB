<?php

namespace App\Services;

use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Penyimpanan media terpusat.
 *
 * Jika kredensial Cloudinary tersedia, gambar diunggah ke Cloudinary sehingga
 * tetap ada meskipun container aplikasi (mis. Railway) di-deploy ulang.
 * Jika belum dikonfigurasi, penyimpanan jatuh kembali ke disk lokal seperti
 * perilaku sebelumnya agar pengembangan lokal tetap berjalan.
 */
class MediaStorage
{
    /**
     * Alasan terakhir kenapa upload Cloudinary gagal. Dipakai untuk
     * menampilkan peringatan ke admin agar tidak perlu membaca log server.
     */
    public static ?string $lastError = null;

    public function cloudinaryConfigured(): bool
    {
        return $this->credentialSets() !== [];
    }

    /**
     * Semua set kredensial Cloudinary yang tersedia, sesuai prioritas.
     *
     * CLOUDINARY_URL diutamakan karena berisi satu set utuh dari dashboard.
     * Variabel terpisah tetap dipakai sebagai cadangan, dan saat upload
     * aplikasi mencoba semuanya agar tidak gagal hanya karena salah satu
     * nilai (mis. cloud name) keliru.
     *
     * @return array<int, array{cloudName: string, apiKey: string, apiSecret: string, source: string}>
     */
    private function credentialSets(): array
    {
        $sets = [];

        $url = trim((string) config('services.cloudinary.url', ''));

        if ($url !== '') {
            $parts = parse_url($url);

            if (
                is_array($parts)
                && ! empty($parts['host'])
                && ! empty($parts['user'])
                && ! empty($parts['pass'])
                && ! str_contains($parts['host'], '<')
            ) {
                $sets[] = [
                    'cloudName' => $parts['host'],
                    'apiKey' => urldecode($parts['user']),
                    'apiSecret' => urldecode($parts['pass']),
                    'source' => 'url',
                ];
            }
        }

        $cloudName = trim((string) config('services.cloudinary.cloud_name', ''));
        $apiKey = trim((string) config('services.cloudinary.api_key', ''));
        $apiSecret = trim((string) config('services.cloudinary.api_secret', ''));

        if ($cloudName !== '' && $apiKey !== '' && $apiSecret !== '') {
            $sets[] = [
                'cloudName' => $cloudName,
                'apiKey' => $apiKey,
                'apiSecret' => $apiSecret,
                'source' => 'env',
            ];
        }

        // Buang set yang benar-benar sama agar tidak mengunggah dua kali.
        $unique = [];

        foreach ($sets as $set) {
            $key = strtolower($set['cloudName']) . '|' . $set['apiKey'] . '|' . sha1($set['apiSecret']);

            if (! isset($unique[$key])) {
                $unique[$key] = $set;
            }
        }

        return array_values($unique);
    }

    /**
     * Ringkasan konfigurasi untuk halaman diagnosa admin.
     *
     * @return array{
     *     configured: bool,
     *     cloud_name: ?string,
     *     source: ?string,
     *     url_cloud_name: ?string,
     *     env_cloud_name: ?string,
     *     mismatch: bool,
     *     sets: array<int, array{source: string, cloud_name: string}>,
     *     env: array<string, bool>,
     *     missing: array<int, string>
     * }
     */
    public function configStatus(): array
    {
        $url = trim((string) config('services.cloudinary.url', ''));
        $cloudName = trim((string) config('services.cloudinary.cloud_name', ''));
        $apiKey = trim((string) config('services.cloudinary.api_key', ''));
        $apiSecret = trim((string) config('services.cloudinary.api_secret', ''));

        $sets = $this->credentialSets();
        $active = $sets[0] ?? null;

        $urlCloudName = null;

        if ($url !== '') {
            $parts = parse_url($url);

            if (is_array($parts) && ! empty($parts['host'])) {
                $urlCloudName = $parts['host'];
            }
        }

        $missing = [];

        if ($active === null) {
            if ($url !== '' && $urlCloudName === null) {
                $missing[] = 'CLOUDINARY_URL (format tidak valid, harus cloudinary://KEY:SECRET@CLOUD_NAME)';
            } elseif ($url === '' && $cloudName === '') {
                $missing[] = 'CLOUDINARY_URL atau CLOUDINARY_CLOUD_NAME';
            }
            if ($url === '' && $apiKey === '') {
                $missing[] = 'CLOUDINARY_API_KEY';
            }
            if ($url === '' && $apiSecret === '') {
                $missing[] = 'CLOUDINARY_API_SECRET';
            }
        }

        return [
            'configured' => $active !== null,
            'cloud_name' => $active['cloudName'] ?? null,
            'source' => $active['source'] ?? null,
            'url_cloud_name' => $urlCloudName,
            'env_cloud_name' => $cloudName !== '' ? $cloudName : null,
            'mismatch' => $urlCloudName !== null
                && $cloudName !== ''
                && strcasecmp($urlCloudName, $cloudName) !== 0,
            'sets' => array_map(
                fn (array $set) => [
                    'source' => $set['source'],
                    'cloud_name' => $set['cloudName'],
                ],
                $sets
            ),
            'env' => [
                'CLOUDINARY_URL' => $url !== '',
                'CLOUDINARY_CLOUD_NAME' => $cloudName !== '',
                'CLOUDINARY_API_KEY' => $apiKey !== '',
                'CLOUDINARY_API_SECRET' => $apiSecret !== '',
            ],
            'missing' => $missing,
        ];
    }

    /**
     * Uji koneksi nyata ke Cloudinary dengan mengunggah gambar 1x1 piksel.
     *
     * @return array{ok: bool, url?: string, error?: string}
     */
    public function testUpload(): array
    {
        self::$lastError = null;

        if (! $this->cloudinaryConfigured()) {
            return [
                'ok' => false,
                'error' => 'Kredensial Cloudinary tidak terbaca oleh aplikasi. '
                    . 'Pastikan variabel ada di service aplikasi, lalu redeploy.',
            ];
        }

        $tmp = tempnam(sys_get_temp_dir(), 'arenasports-cloudinary-');

        if ($tmp === false) {
            return ['ok' => false, 'error' => 'Gagal membuat file uji di server.'];
        }

        $tmp .= '.png';

        // PNG 1x1 transparan yang valid.
        file_put_contents(
            $tmp,
            base64_decode(
                'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
            )
        );

        $url = $this->uploadToCloudinary($tmp, 'arenasports/diagnostics');

        @unlink($tmp);

        if ($url === null) {
            return ['ok' => false, 'error' => self::$lastError ?: 'Tidak diketahui.'];
        }

        $this->delete($url);

        return ['ok' => true, 'url' => $url];
    }

    /**
     * Simpan gambar ke Cloudinary, atau ke disk "public" sebagai fallback.
     */
    public function store(UploadedFile|File|string|null $source, string $folder, ?string $cloudFolder = null): ?string
    {
        if (is_string($source) && preg_match('#^https?://#i', trim($source))) {
            return trim($source);
        }

        $sourcePath = $this->sourcePath($source);

        if ($sourcePath === null) {
            return null;
        }

        if ($this->cloudinaryConfigured()) {
            $url = $this->uploadToCloudinary($sourcePath, $cloudFolder ?? $folder);

            if ($url !== null) {
                return $url;
            }
        } elseif (app()->environment('production')) {
            self::$lastError = 'Kredensial Cloudinary tidak terbaca oleh aplikasi.';
        }

        if ($source instanceof UploadedFile) {
            return $source->store($folder, 'public');
        }

        return Storage::disk('public')->putFile($folder, new File($sourcePath));
    }

    /**
     * Simpan gambar dari form admin. Semua upload baru diarahkan ke disk
     * "public" (storage/app/public) atau Cloudinary, bukan public/uploads,
     * sehingga cukup satu volume Railway untuk menyimpan semuanya.
     */
    public function storeLegacy(UploadedFile $file, string $folder): ?string
    {
        return $this->store($file, $folder);
    }

    /**
     * Hapus media, baik yang tersimpan di Cloudinary maupun di disk lokal.
     */
    public function delete(?string $value): void
    {
        $value = trim((string) $value);

        if ($value === '') {
            return;
        }

        if (preg_match('#^https?://#i', $value)) {
            $parsed = $this->parseCloudinaryUrl($value);

            if ($parsed === null) {
                return;
            }

            foreach ($this->credentialSets() as $config) {
                if (strcasecmp($config['cloudName'], $parsed['cloud']) === 0) {
                    $this->destroyCloudinary($config, $parsed['publicId']);
                }
            }

            return;
        }

        $path = ltrim(str_replace('\\', '/', $value), '/');

        do {
            $previous = $path;

            foreach (['public/storage/', 'storage/', 'public/'] as $prefix) {
                if (str_starts_with($path, $prefix)) {
                    $path = substr($path, strlen($prefix));
                    break;
                }
            }
        } while ($path !== $previous);

        if ($path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        if ($path !== '' && is_file(public_path($path))) {
            @unlink(public_path($path));
        }
    }

    private function sourcePath(UploadedFile|File|string|null $source): ?string
    {
        if ($source instanceof UploadedFile || $source instanceof File) {
            return $source->getRealPath() ?: $source->getPathname();
        }

        if (is_string($source)) {
            $source = trim($source);

            if ($source === '' || preg_match('#^https?://#i', $source)) {
                return null;
            }

            if (is_file($source)) {
                return $source;
            }
        }

        return null;
    }

    private function uploadToCloudinary(string $sourcePath, string $folder): ?string
    {
        $sets = $this->credentialSets();

        if ($sets === []) {
            self::$lastError = 'Kredensial Cloudinary tidak lengkap.';

            return null;
        }

        if (! is_file($sourcePath)) {
            self::$lastError = 'File sumber tidak ditemukan di server.';

            return null;
        }

        $errors = [];

        foreach ($sets as $config) {
            $result = $this->sendUpload($sourcePath, $folder, $config);

            if (! empty($result['url'])) {
                return $result['url'];
            }

            $errors[] = strtoupper($config['source'])
                . ' (' . $config['cloudName'] . '): '
                . ($result['error'] ?? 'gagal');
        }

        self::$lastError = implode(' | ', $errors);

        return null;
    }

    /**
     * @param array{cloudName: string, apiKey: string, apiSecret: string, source: string} $config
     * @return array{url?: string, error?: string}
     */
    private function sendUpload(string $sourcePath, string $folder, array $config): array
    {
        $folder = trim($folder, '/');
        $timestamp = time();
        $params = ['folder' => $folder, 'timestamp' => $timestamp];
        ksort($params);
        $signature = sha1($this->signatureBase($params) . $config['apiSecret']);

        $handle = null;

        try {
            $handle = fopen($sourcePath, 'r');

            if ($handle === false) {
                return ['error' => 'File tidak bisa dibaca.'];
            }

            $response = Http::timeout(30)
                ->attach('file', $handle, basename($sourcePath))
                ->post("https://api.cloudinary.com/v1_1/{$config['cloudName']}/image/upload", [
                    'api_key' => $config['apiKey'],
                    'timestamp' => $timestamp,
                    'signature' => $signature,
                    'folder' => $folder,
                ]);

            if ($response->successful()) {
                $url = $response->json('secure_url');

                if (is_string($url) && $url !== '') {
                    return ['url' => $url];
                }

                return ['error' => 'Cloudinary tidak mengembalikan secure_url.'];
            }

            Log::warning('Upload gambar ke Cloudinary gagal.', [
                'cloud' => $config['cloudName'],
                'status' => $response->status(),
                'body' => Str::limit($response->body(), 500),
            ]);

            return [
                'error' => 'HTTP ' . $response->status() . ': ' . Str::limit($response->body(), 300),
            ];
        } catch (\Throwable $e) {
            return ['error' => 'Koneksi gagal: ' . $e->getMessage()];
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }
    }

    /**
     * @param array{cloudName: string, apiKey: string, apiSecret: string, source: string} $config
     */
    private function destroyCloudinary(array $config, string $publicId): void
    {
        $timestamp = time();
        $params = ['public_id' => $publicId, 'timestamp' => $timestamp];
        ksort($params);
        $signature = sha1($this->signatureBase($params) . $config['apiSecret']);

        try {
            $response = Http::asForm()->timeout(15)
                ->post("https://api.cloudinary.com/v1_1/{$config['cloudName']}/image/destroy", [
                    'api_key' => $config['apiKey'],
                    'timestamp' => $timestamp,
                    'signature' => $signature,
                    'public_id' => $publicId,
                ]);

            if (! $response->successful()) {
                Log::warning('Hapus aset Cloudinary gagal.', [
                    'cloud' => $config['cloudName'],
                    'status' => $response->status(),
                    'body' => Str::limit($response->body(), 300),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Exception saat menghapus aset Cloudinary: ' . $e->getMessage());
        }
    }

    /**
     * Ambil nama cloud dan public_id dari URL Cloudinary.
     *
     * @return array{cloud: string, publicId: string}|null
     */
    private function parseCloudinaryUrl(string $url): ?array
    {
        if (! preg_match('#^https?://res\.cloudinary\.com/([^/]+)/(?:image|raw|video)/upload/(.+)$#i', $url, $matches)) {
            return null;
        }

        $cloud = $matches[1];
        $path = preg_replace('/[?#].*$/', '', $matches[2]);

        if ($path === null || $path === '') {
            return null;
        }

        if (preg_match('#(?:^|/)v\d+/#', $path, $version, PREG_OFFSET_CAPTURE)) {
            $path = substr($path, $version[0][1] + strlen($version[0][0]));
        } else {
            $segments = explode('/', $path);

            if (count($segments) > 1 && preg_match('/^(?:[a-z]{1,3}_|s--)/', $segments[0])) {
                array_shift($segments);
            }

            $path = implode('/', $segments);
        }

        $path = preg_replace('/\.[a-z0-9]+$/i', '', $path);

        if ($path === null || $path === '') {
            return null;
        }

        return ['cloud' => $cloud, 'publicId' => $path];
    }

    /**
     * @param array<string, int|string> $params
     */
    private function signatureBase(array $params): string
    {
        return collect($params)
            ->map(fn ($value, $key) => "{$key}={$value}")
            ->implode('&');
    }
}
