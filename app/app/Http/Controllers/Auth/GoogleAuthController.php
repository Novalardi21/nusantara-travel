<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Member;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Socialite\AbstractUser;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\InvalidStateException;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirectResponse;

class GoogleAuthController extends Controller
{
    public function redirect(Request $request): SymfonyRedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return $this->googleError($request, 'Login Google belum dikonfigurasi.');
        }

        return Socialite::driver('google')->redirect();
    }

    public function callback(Request $request): RedirectResponse
    {
        if ($request->filled('error')) {
            return $this->googleError($request, 'Login Google dibatalkan.');
        }

        try {
            $googleUser = Socialite::driver('google')->user();
        } catch (InvalidStateException) {
            return $this->googleError($request, 'Sesi login Google kedaluwarsa. Silakan coba lagi.');
        }

        if (! $googleUser instanceof AbstractUser) {
            return $this->googleError($request, 'Respons login Google tidak valid.');
        }

        $email = $googleUser->getEmail();
        $rawUser = $googleUser->getRaw();
        $verified = filter_var(
            $rawUser['email_verified'] ?? $rawUser['verified_email'] ?? false,
            FILTER_VALIDATE_BOOLEAN
        );

        if (! $googleUser->getId() || ! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ! $verified) {
            return $this->googleError($request, 'Google tidak memberikan email terverifikasi untuk akun ini.');
        }

        $googleId = (string) $googleUser->getId();
        $email = strtolower($email);
        $member = $request->user('member');
        $googleOwner = Member::where('google_id', $googleId)->first();

        if ($member) {
            if ($googleOwner && (int) $googleOwner->getKey() !== (int) $member->getKey()) {
                return $this->googleError($request, 'Akun Google ini sudah tertaut ke akun member lain.');
            }

            if ($member->google_id && $member->google_id !== $googleId) {
                return $this->googleError($request, 'Akun member ini sudah tertaut ke akun Google lain.');
            }

            $emailOwner = Member::where('email', $email)
                ->where('id_member', '!=', $member->getKey())
                ->exists();

            if ($emailOwner) {
                return $this->googleError($request, 'Email Google ini sudah digunakan akun member lain.');
            }

            $member->forceFill(['google_id' => $googleId, 'email' => $email])->save();

            return redirect()->route('profile')->with('status', 'Akun Google berhasil ditautkan.');
        }

        if ($googleOwner) {
            Auth::guard('member')->login($googleOwner);
            $request->session()->regenerate();

            return redirect()->route('booking');
        }

        if (Member::where('email', $email)->exists()) {
            return $this->googleError($request, 'Email ini sudah digunakan. Masuk dengan akun member lalu tautkan Google dari halaman profil.');
        }

        $request->session()->put('google.pending_member', [
            'google_id' => $googleId,
            'email' => $email,
            'nama' => Str::limit(trim((string) $googleUser->getName()), 100, ''),
        ]);
        $request->session()->regenerate();

        return redirect()->route('google.profile.create');
    }

    public function completeProfile(Request $request): View|RedirectResponse
    {
        $pending = $request->session()->get('google.pending_member');

        if (! is_array($pending) || ! isset($pending['google_id'], $pending['email'])) {
            return redirect()->route('login')->withErrors(['google' => 'Sesi pendaftaran Google tidak ditemukan. Silakan mulai lagi.']);
        }

        return view('pages.auth.google-profile', ['googleProfile' => $pending]);
    }

    public function storeProfile(Request $request): RedirectResponse
    {
        $pending = $request->session()->get('google.pending_member');

        if (! is_array($pending) || ! isset($pending['google_id'], $pending['email'])) {
            return redirect()->route('login')->withErrors(['google' => 'Sesi pendaftaran Google tidak ditemukan. Silakan mulai lagi.']);
        }

        if (Member::where('email', $pending['email'])->exists()) {
            $request->session()->forget('google.pending_member');

            return redirect()->route('login')->withErrors(['google' => 'Email ini sudah digunakan. Masuk dengan akun member lalu tautkan Google dari halaman profil.']);
        }

        $input = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:100'],
            'telepon' => ['required', 'string', 'regex:/^\+?[0-9]{8,19}$/D', 'max:20'],
            'jen_kelamin' => ['required', Rule::in(['L', 'P'])],
            'username' => [
                'bail',
                'required',
                'string',
                'min:4',
                'max:20',
                'regex:/^[A-Za-z0-9_.-]+$/D',
                Rule::unique('member', 'username'),
                Rule::unique('operator_loket', 'user'),
            ],
        ]);

        try {
            $member = DB::transaction(fn (): Member => Member::create([
                ...$input,
                'email' => $pending['email'],
                'google_id' => $pending['google_id'],
                'google_only' => true,
                'password' => Hash::make(Str::random(64)),
            ]));
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages([
                'username' => 'Username atau email sudah digunakan. Silakan periksa kembali.',
            ]);
        }

        $request->session()->forget('google.pending_member');
        Auth::guard('member')->login($member);
        $request->session()->regenerate();

        return redirect()->route('booking');
    }

    private function googleError(Request $request, string $message): RedirectResponse
    {
        return redirect()
            ->route($request->user('member') ? 'profile' : 'login')
            ->withErrors(['google' => $message]);
    }
}
