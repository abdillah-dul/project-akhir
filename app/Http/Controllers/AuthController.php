<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;

class AuthController extends Controller
{
    public function showLoginForm(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => __('auth.failed')])
                ->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->route(Auth::user()->isAdmin() ? 'admin.dashboard' : 'home');
    }

    public function showRegistrationForm(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', PasswordRule::min(8), 'confirmed'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'Pelanggan',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (TransportExceptionInterface $exception) {
            Log::warning('Registration password reset email could not be sent.', [
                'exception' => $exception::class,
            ]);

            return redirect()->route('home')->with(
                'status',
                'Akun berhasil dibuat, tetapi email reset password gagal dikirim. Silakan minta tautan baru melalui halaman Lupa password.'
            );
        }

        if ($status === Password::RESET_LINK_SENT) {
            return redirect()->route('home')
                ->with('status', 'Akun berhasil dibuat. Tautan reset password telah dikirim ke email Anda.');
        }

        return redirect()->route('home')->withErrors(['email' => __($status)]);
    }

    public function redirectToGoogle(Request $request): RedirectResponse
    {
        $googleConfig = $this->googleConfig();

        if ($googleConfig === null) {
            return $this->googleLoginError(
                'Login Google belum dikonfigurasi. Isi GOOGLE_CLIENT_ID, GOOGLE_CLIENT_SECRET, dan GOOGLE_REDIRECT_URI.'
            );
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id' => $googleConfig['client_id'],
            'redirect_uri' => $googleConfig['redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away('https://accounts.google.com/o/oauth2/v2/auth?'.$query);
    }

    public function handleGoogleCallback(Request $request): RedirectResponse
    {
        $expectedState = $request->session()->pull('google_oauth_state');
        $state = $request->query('state');

        if (! is_string($expectedState) || ! is_string($state) || ! hash_equals($expectedState, $state)) {
            return $this->googleLoginError('Sesi login Google tidak valid atau kedaluwarsa. Silakan coba kembali.');
        }

        if ($request->query('error')) {
            return $this->googleLoginError('Login Google dibatalkan.');
        }

        $code = $request->query('code');

        if (! is_string($code) || $code === '') {
            return $this->googleLoginError('Google tidak mengirim kode login. Silakan coba kembali.');
        }

        $googleConfig = $this->googleConfig();

        if ($googleConfig === null) {
            return $this->googleLoginError('Konfigurasi Login Google belum lengkap.');
        }

        try {
            $tokenResponse = Http::asForm()
                ->acceptJson()
                ->post('https://oauth2.googleapis.com/token', [
                    'code' => $code,
                    'client_id' => $googleConfig['client_id'],
                    'client_secret' => $googleConfig['client_secret'],
                    'redirect_uri' => $googleConfig['redirect_uri'],
                    'grant_type' => 'authorization_code',
                ]);

            if (! $tokenResponse->successful()) {
                Log::warning('Google OAuth token exchange failed.', ['status' => $tokenResponse->status()]);

                return $this->googleLoginError('Google menolak proses login. Periksa konfigurasi OAuth.');
            }

            $accessToken = $tokenResponse->json('access_token');

            if (! is_string($accessToken) || $accessToken === '') {
                Log::warning('Google OAuth token response did not include an access token.');

                return $this->googleLoginError('Google tidak dapat memverifikasi login. Silakan coba kembali.');
            }

            $profileResponse = Http::acceptJson()
                ->withToken($accessToken)
                ->get('https://openidconnect.googleapis.com/v1/userinfo');
        } catch (ConnectionException $exception) {
            Log::warning('Google OAuth request could not reach Google.', ['message' => $exception->getMessage()]);

            return $this->googleLoginError('Google sedang tidak dapat dihubungi. Silakan coba lagi.');
        }

        if (! $profileResponse->successful()) {
            Log::warning('Google OAuth user profile request failed.', ['status' => $profileResponse->status()]);

            return $this->googleLoginError('Google tidak dapat memverifikasi login. Silakan coba kembali.');
        }

        $profile = $profileResponse->json();
        $googleId = is_array($profile) ? ($profile['sub'] ?? null) : null;
        $email = is_array($profile) ? ($profile['email'] ?? null) : null;
        $name = is_array($profile) ? ($profile['name'] ?? null) : null;
        $emailVerified = is_array($profile) ? ($profile['email_verified'] ?? false) : false;

        if (
            ! is_string($googleId) || $googleId === ''
            || ! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || strlen($email) > 255 || $emailVerified !== true
        ) {
            return $this->googleLoginError('Akun Google harus memiliki alamat email terverifikasi untuk login.');
        }

        $email = strtolower($email);
        $user = User::query()->where('google_id', $googleId)->first();

        if ($user === null) {
            $matchingUsers = User::query()
                ->whereRaw('LOWER(email) = ?', [$email])
                ->limit(2)
                ->get();

            if ($matchingUsers->count() > 1) {
                return $this->googleLoginError('Akun dengan alamat email ini perlu diperiksa sebelum login Google.');
            }

            $user = $matchingUsers->first();

            if ($user !== null && $user->google_id !== null && $user->google_id !== $googleId) {
                return $this->googleLoginError('Alamat email tersebut sudah terhubung ke akun Google lain.');
            }

            if ($user !== null) {
                $user->forceFill([
                    'google_id' => $googleId,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            } else {
                $user = new User;
                $user->forceFill([
                    'name' => is_string($name) && trim($name) !== ''
                        ? Str::limit(trim($name), 255, '')
                        : Str::before($email, '@'),
                    'email' => $email,
                    'password' => Str::random(64),
                    'google_id' => $googleId,
                    'email_verified_at' => now(),
                    'role' => 'Pelanggan',
                ]);
                $user->save();
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'home');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    public function showForgotPasswordForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $status = Password::sendResetLink($request->only('email'));

        if ($status === Password::RESET_LINK_SENT) {
            return back()->with('status', __($status));
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }

    public function showResetPasswordForm(string $token, Request $request): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => $request->query('email'),
        ]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', PasswordRule::min(8), 'confirmed'],
        ]);

        $status = Password::reset(
            $data,
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')->with('status', __($status));
        }

        return back()->withInput($request->only('email'))
            ->withErrors(['email' => __($status)]);
    }

    /**
     * @return array{client_id: string, client_secret: string, redirect_uri: string}|null
     */
    private function googleConfig(): ?array
    {
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');
        $redirectUri = config('services.google.redirect') ?: route('login.google.callback');

        if (
            ! is_string($clientId) || trim($clientId) === ''
            || ! is_string($clientSecret) || trim($clientSecret) === ''
            || ! is_string($redirectUri) || trim($redirectUri) === ''
        ) {
            return null;
        }

        return [
            'client_id' => $clientId,
            'client_secret' => $clientSecret,
            'redirect_uri' => $redirectUri,
        ];
    }

    private function googleLoginError(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
