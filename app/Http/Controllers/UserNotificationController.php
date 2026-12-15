<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserNotificationController extends Controller
{
    private function currentUser(Request $request): User
    {
        return User::findOrFail($request->session()->get('admin_user_id'));
    }

    public function index(Request $request): View
    {
        $user = $this->currentUser($request);
        $notifications = $user->notifications()->latest()->paginate(15);

        return view('user.notifications', compact('user', 'notifications'));
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $user = $this->currentUser($request);

        // Hanya notifikasi milik akun yang sedang login yang dapat dibaca.
        $item = $user->notifications()->where('id', $notification)->firstOrFail();
        $item->markAsRead();

        return redirect($this->resolveUserNotificationUrl($item->data['url'] ?? null));
    }

    /**
     * Pastikan tautan notifikasi selalu menuju halaman user yang benar-benar ada.
     * Notifikasi lama menyimpan /profile yang kini 404; dipetakan ke profil user.
     */
    private function resolveUserNotificationUrl(mixed $url): string
    {
        $fallback = route('user.home', [], false);

        if (! is_string($url) || trim($url) === '') {
            return $fallback;
        }

        $url = trim($url);

        // Cegah redirect ke alamat eksternal/protocol-relative.
        if (! str_starts_with($url, '/') || str_starts_with($url, '//')) {
            return $fallback;
        }

        $path = parse_url($url, PHP_URL_PATH) ?: '/';
        $path = '/' . ltrim($path, '/');

        // Alias lama area user.
        $aliases = [
            '/profile' => route('user.profile', [], false),
            '/user/profile' => route('user.profile', [], false),
            '/user/profil' => route('user.profile', [], false),
            '/user/dashboard' => route('user.home', [], false),
            '/user/home' => route('user.home', [], false),
            '/user/notifikasi' => route('user.notifications', [], false),
        ];

        foreach ($aliases as $from => $to) {
            if ($path === $from) {
                return $to;
            }
        }

        // Notifikasi admin tidak boleh membawa user ke area admin.
        if (str_starts_with($path, '/admin')) {
            return $fallback;
        }

        // Pastikan path benar-benar cocok dengan route yang terdaftar.
        try {
            app('router')->getRoutes()->match(\Illuminate\Http\Request::create($path, 'GET'));

            return $url;
        } catch (\Throwable $e) {
            return $fallback;
        }
    }

    /** Tandai notifikasi sebagai sudah dibaca tanpa membuka tautan tujuannya. */
    public function markRead(Request $request, string $notification): RedirectResponse
    {
        $user = $this->currentUser($request);
        $item = $user->notifications()->where('id', $notification)->firstOrFail();

        if ($item->read_at === null) {
            $item->markAsRead();
        }

        return back()->with('success', 'Notifikasi berhasil ditandai sudah dibaca.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);

        $user->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi sudah ditandai dibaca.');
    }

    public function delete(Request $request, string $notification): RedirectResponse
    {
        $user = $this->currentUser($request);
        $user->notifications()->where('id', $notification)->delete();

        return back()->with('success', 'Notifikasi berhasil dihapus.');
    }

    public function clear(Request $request): RedirectResponse
    {
        $user = $this->currentUser($request);

        // Menghapus hanya notifikasi milik user yang sedang login.
        $deleted = $user->notifications()->delete();

        return redirect()
            ->route('user.notifications')
            ->with('success', $deleted > 0
                ? 'Semua notifikasi berhasil dibersihkan.'
                : 'Tidak ada notifikasi untuk dibersihkan.');
    }

    public function apiNotifications(Request $request)
    {
        // Jika endpoint dibuka langsung di browser (bukan AJAX/fetch), arahkan ke halaman notifikasi.
        if (! $request->expectsJson() && ! $request->ajax()) {
            return redirect()->route('user.notifications');
        }

        $userId = $request->session()->get('admin_user_id');
        $user = $userId ? User::find($userId) : null;

        if (!$user) {
            return response()->json(['unreadCount' => 0, 'notifications' => []], 401);
        }

        $unreadCount = $user->unreadNotifications()->count();
        $notifications = $user->notifications()->latest()->take(5)->get()->map(function ($n) {
            return [
                'id' => $n->id,
                'title' => $n->data['title'] ?? 'Notifikasi ArenaSports',
                'message' => $n->data['message'] ?? '',
                'time' => optional($n->created_at)->diffForHumans(),
                'is_read' => $n->read_at !== null,
                'read_url' => route('user.notifications.read', $n->id),
            ];
        });

        return response()->json([
            'unreadCount' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }
}
