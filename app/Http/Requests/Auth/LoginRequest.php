<?php

namespace App\Http\Requests\Auth;

use App\Enums\Peran;
use App\Support\SandiReset;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Attempt to authenticate the request's credentials.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        // Masuk dengan NIM / NIP / username atau email.
        $login = trim((string) $this->input('login'));
        $kolom = filter_var($login, FILTER_VALIDATE_EMAIL) ? 'email' : 'username';

        if (! Auth::attempt([$kolom => $login, 'password' => $this->input('password'), 'is_active' => true], $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), 60 * max(1, (int) pengaturan('akun.login_kunci_menit')));

            // Pesan "dinonaktifkan" hanya bila sandinya benar, agar penebak sandi tidak tahu akun itu ada.
            $nonaktif = Auth::validate([$kolom => $login, 'password' => $this->input('password'), 'is_active' => false]);

            throw ValidationException::withMessages([
                'login' => $nonaktif ? 'Akun Anda dinonaktifkan. Hubungi Staf Prodi.' : trans('auth.failed'),
            ]);
        }

        if (pengaturan('pemeliharaan.aktif') && ! Auth::user()->hasRole(Peran::Admin->value)) {
            Auth::logout();

            throw ValidationException::withMessages([
                'login' => 'SIMTAMA sedang dalam pemeliharaan. Silakan coba lagi nanti.',
            ]);
        }

        if (SandiReset::kedaluwarsa(Auth::user())) {
            Auth::logout();

            throw ValidationException::withMessages([
                'login' => 'Sandi sementara sudah kedaluwarsa. Hubungi Staf Prodi untuk reset ulang, atau pakai "Lupa kata sandi" bila akun Anda ber-email.',
            ]);
        }

        Auth::user()->forceFill(['last_login_at' => now()])->saveQuietly();

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Ensure the login request is not rate limited.
     *
     * @throws ValidationException
     */
    public function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), max(1, (int) pengaturan('akun.login_maks_salah')))) {
            return;
        }

        event(new Lockout($this));

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            'login' => 'Terlalu banyak salah sandi untuk akun ini. Coba lagi dalam '.max(1, (int) ceil($seconds / 60)).' menit.',
        ]);
    }

    /** Batas salah sandi dihitung per akun (bukan per alamat IP). */
    public function throttleKey(): string
    {
        return 'masuk|'.Str::transliterate(Str::lower(trim((string) $this->input('login'))));
    }
}
