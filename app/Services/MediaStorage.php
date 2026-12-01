<?php

namespace App\Services;

use Illuminate\Http\File;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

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
        return $this->cloudinaryConfig() !== null;
    }

    /**
     * Ringkasan konfigurasi untuk halaman diagnosa admin.
     *
     * @return array{
     *     configured: bool,
     *     cloud_name: ?string,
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

        $config = $this->cloudinaryConfig();

        $missing = [];

        if ($config === null) {
            if ($url === '' && $cloudName === '') {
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
            'configured' => $config !== null,
            'cloud_name' => $config['cloudName'] ?? ($cloudName !== '' ? $cloudName : null),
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
     * Hasilnya dipakai halaman diagnosa admin.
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
        $png = base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg=='
        );

        file_put_contents($tmp, $png);

        $url = $this->uploadToCloudinary($tmp, 'arenasports/diagnostics');

        @unlink($tmp);

        if ($url === null) {
            return [
                'ok' => false,
                'error' => self::$lastError ?: 'Tidak diketahui.',
            ];
        }

        $publicId = $this->cloudinaryPublicId($url);

        if ($publicId !== null) {
            $this->destroyCloudinary($publicId);
        }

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
            $publicId = $this->cloudinaryPublicId($value);

            if ($publicId !== null) {
                $this->destroyCloudinary($publicId);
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

    /**
     * @return array{cloudName: string, apiKey: string, apiSecret: string}|null
     */
    private function cloudinaryConfig(): ?array
    {
        $cloudName = trim((string) config('services.cloudinary.cloud_name', ''));
        $apiKey = trim((string) config('services.cloudinary.api_key', ''));
        $apiSecret = trim((string) config('services.cloudinary.api_secret', ''));
        $url = trim((string) config('services.cloudinary.url', ''));

        if ($url !== '' && ($cloudName === '' || $apiKey === '' || $apiSecret === '')) {
            $parts = parse_url($url);

            if ($parts && ! empty($parts['host']) && ! empty($parts['user']) && ! empty($parts['pass'])) {
                $cloudName = $cloudName ?: $parts['host'];
                $apiKey = $apiKey ?: urldecode($parts['user']);
                $apiSecret = $apiSecret ?: urldecode($parts['pass']);
            }
        }

        if ($cloudName === '' || $apiKey === '' || $apiSecret === '') {
            return null;
        }

        return [
            'cloudName' => $cloudName,
            'apiKey' => $apiKey,
            'apiSecret' => $apiSecret,
        ];
    }

    private function uploadToCloudinary(string $sourcePath, string $folder): ?string
    {
        $config = $this->cloudinaryConfig();

        if ($config === null) {
            self::$lastError = 'Kredensial Cloudinary tidak lengkap.';

            return null;
        }

        if (! is_file($sourcePath)) {
            self::$lastError = 'File sumber tidak ditemukan di server.';

            return null;
        }

        $folder = trim($folder, '/');
        $timestamp = time();
        $params = ['folder' => $folder, 'timestamp' => $timestamp];
        ksort($params);
        $signature = sha1($this->signatureBase($params) . $config['apiSecret']);

        $handle = null;

        try {
            $handle = fopen($sourcePath, 'r');

            if ($handle === false) {
                return null;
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
                    return $url;
                }

                self::$lastError = 'Cloudinary merespons tanpa secure_url.';
            } else {
                self::$lastError = 'Cloudinary menolak upload (HTTP '
                    . $response->status() . '): '
                    . \Illuminate\Support\Str::limit($response->body(), 300);
            }

            Log::warning('Upload gambar ke Cloudinary gagal, memakai disk lokal.', [
                'status' => $response->status(),
                'body' => \Illuminate\Support\Str::limit($response->body(), 500),
            ]);
        } catch (\Throwable $e) {
            self::$lastError = 'Koneksi ke Cloudinary gagal: ' . $e->getMessage();

            Log::error('Exception saat upload gambar ke Cloudinary: ' . $e->getMessage());
        } finally {
            if (is_resource($handle)) {
                fclose($handle);
            }
        }

        return null;
    }

    private function destroyCloudinary(string $publicId): void
    {
        $config = $this->cloudinaryConfig();

        if ($config === null) {
            return;
        }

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
                    'status' => $response->status(),
                    'body' => \Illuminate\Support\Str::limit($response->body(), 300),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Exception saat menghapus aset Cloudinary: ' . $e->getMessage());
        }
    }

    /**
     * Ambil public_id Cloudinary dari URL agar aset bisa dihapus.
     */
    private function cloudinaryPublicId(string $url): ?string
    {
        $config = $this->cloudinaryConfig();

        if ($config === null) {
            return null;
        }

        if (! preg_match('#^https?://res\.cloudinary\.com/([^/]+)/(?:image|raw|video)/upload/(.+)$#i', $url, $matches)) {
            return null;
        }

        if ($matches[1] !== $config['cloudName']) {
            return null;
        }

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

        return ($path === null || $path === '') ? null : $path;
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
