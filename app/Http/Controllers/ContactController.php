<?php

namespace App\Http\Controllers;

use App\Services\TurnstileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function show(): View
    {
        return view('contact');
    }

    public function send(Request $request, TurnstileService $turnstile): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'contact' => ['required', 'string', 'max:120'],
            'message' => ['required', 'string', 'max:2000'],
            'website' => ['nullable', 'string', 'max:0'],
            'cf-turnstile-response' => ['nullable', 'string'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'contact.required' => 'Email atau nomor WhatsApp wajib diisi.',
            'message.required' => 'Pesan wajib diisi.',
        ]);

        if (!$turnstile->verify($request->input('cf-turnstile-response'), $request->ip())) {
            return back()
                ->withInput($request->except('cf-turnstile-response'))
                ->with('contact_error', 'Verifikasi keamanan gagal. Silakan coba lagi.');
        }

        // Honeypot: bot mengisi field tersembunyi.
        if ($request->filled('website')) {
            return back()->with('contact_success', 'Pesan Anda sudah diterima. Terima kasih.');
        }

        $targetEmail = 'sportsfieldrental@gmail.com';

        $subject = '[ArenaSports Kontak] Pesan dari ' . $validated['name'];
        $body = "Pesan kontak baru dari website ArenaSports\n\n"
            . "Nama: {$validated['name']}\n"
            . "Kontak: {$validated['contact']}\n"
            . "Halaman: " . url()->previous() . "\n"
            . "Waktu: " . now()->format('d M Y H:i:s') . "\n\n"
            . "Pesan:\n{$validated['message']}\n";

        try {
            Mail::raw($body, function ($mail) use ($targetEmail, $subject) {
                $mail->to($targetEmail)->subject($subject);
            });
        } catch (\Throwable $e) {
            Log::warning('Contact email failed', ['error' => $e->getMessage()]);
            return back()
                ->withInput()
                ->with('contact_error', 'Pesan belum dapat dikirim saat ini. Silakan coba lagi beberapa saat lagi.');
        }

        return back()->with('contact_success', 'Terima kasih! Pesan Anda sudah dikirim ke tim ArenaSports.');
    }
}
