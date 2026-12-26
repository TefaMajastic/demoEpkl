<?php

namespace App\Http\Controllers\Dudi;

use App\Http\Controllers\Controller;
use App\Services\Dudi\DudiAccessService;
use App\Support\InputSanitizer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Menangani akses cepat Portal DUDI via Magic Link (tautan WA) + PIN 6 digit pribadi
 * dengan rate-limiting anti brute-force dan sesi remember jangka panjang.
 */
class MagicLinkAuthController extends Controller
{
    public function __construct(private readonly DudiAccessService $accessService)
    {
    }

    public function show(string $token): Response|RedirectResponse
    {
        $mentor = $this->accessService->resolveByPlainToken($token);

        if (! $mentor) {
            return Inertia::render('Dudi/Access/Enter', [
                'invalid' => true,
                'token' => null,
            ]);
        }

        // Jika mentor sudah login dengan akun yang sama pada perangkat ini, langsung masuk
        if (Auth::check() && (int) Auth::id() === (int) $mentor->id_user) {
            return redirect()->route('dudi.dashboard');
        }

        return Inertia::render('Dudi/Access/Enter', [
            'invalid' => false,
            'token' => $token,
            'needsSetup' => ! $mentor->hasPin(),
            'companyName' => $mentor->perusahaan?->nama_perusahaan ?? 'Perusahaan Mitra',
            'mentorName' => $mentor->nama_pembimbing ?? '',
            'mentorJabatan' => $mentor->jabatan ?? 'Pembimbing Industri',
            'mentorPhone' => $mentor->nomor_telepon ?? '',
        ]);
    }

    public function authenticate(Request $request, string $token): RedirectResponse
    {
        $throttleKey = 'dudi-magic:' . sha1($token . '|' . $request->ip());

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            throw ValidationException::withMessages([
                'pin' => "Terlalu banyak percobaan PIN salah. Silakan coba lagi dalam {$seconds} detik.",
            ]);
        }

        $mentor = $this->accessService->resolveByPlainToken($token);
        if (! $mentor || ! $mentor->user) {
            RateLimiter::hit($throttleKey, 60);
            throw ValidationException::withMessages([
                'pin' => 'Tautan akses tidak valid, sudah kadaluwarsa, atau telah dicabut oleh sekolah.',
            ]);
        }

        if (! $mentor->hasPin()) {
            $request->merge([
                'nomor_telepon' => InputSanitizer::cleanPhone($request->input('nomor_telepon', '')),
            ]);

            // Aktivasi pertama kali: simpan identitas mentor & PIN 6 digit pribadi
            $validated = $request->validate([
                'nama_pembimbing' => ['required', 'string', 'min:2', 'max:100'],
                'jabatan' => ['required', 'string', 'min:2', 'max:100'],
                'nomor_telepon' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s()]+$/'],
                'pin' => ['required', 'digits:6', 'confirmed'],
            ], [
                'nama_pembimbing.required' => 'Nama lengkap pembimbing wajib diisi.',
                'jabatan.required' => 'Jabatan pembimbing wajib diisi.',
                'nomor_telepon.regex' => 'Format nomor telepon hanya boleh berisi angka, spasi, +, -, atau tanda kurung.',
                'pin.required' => 'PIN pribadi 6 digit wajib dibuat.',
                'pin.digits' => 'PIN harus berupa tepat 6 angka.',
                'pin.confirmed' => 'Konfirmasi PIN 6 digit tidak cocok.',
            ]);

            $mentor->update([
                'nama_pembimbing' => InputSanitizer::cleanWhitespace($validated['nama_pembimbing']),
                'jabatan' => InputSanitizer::cleanWhitespace($validated['jabatan']),
                'nomor_telepon' => InputSanitizer::cleanPhone($validated['nomor_telepon'] ?? null) ?? $mentor->nomor_telepon,
                'pin_hash' => Hash::make($validated['pin']),
                'last_accessed_at' => now(),
                'last_accessed_ip' => $request->ip(),
            ]);

            $this->accessService->bindUnassignedPkls($mentor);
        } else {
            // Akses kembali pada perangkat baru: verifikasi PIN 6 digit
            $validated = $request->validate([
                'pin' => ['required', 'digits:6'],
            ], [
                'pin.required' => 'Masukkan PIN pribadi 6 digit Anda.',
                'pin.digits' => 'PIN harus berupa tepat 6 angka.',
            ]);

            if (! Hash::check($validated['pin'], (string) $mentor->pin_hash)) {
                RateLimiter::hit($throttleKey, 60);
                throw ValidationException::withMessages([
                    'pin' => 'PIN 6 digit tidak sesuai. Hubungi Guru Pembimbing / Admin jika lupa PIN.',
                ]);
            }

            $mentor->update([
                'last_accessed_at' => now(),
                'last_accessed_ip' => $request->ip(),
            ]);

            $this->accessService->bindUnassignedPkls($mentor);
        }

        RateLimiter::clear($throttleKey);

        Auth::guard('web')->login($mentor->user, true);
        $request->session()->regenerate();

        return redirect()->route('dudi.dashboard')
            ->with('success', "Selamat datang, {$mentor->nama_pembimbing}! Perangkat Anda telah diingat.");
    }
}
