<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureTwoFactorPassed;
use App\Models\ActivityLog;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    private const PENDING_SECRET = 'two_factor_pending_secret';

    public function __construct(private Google2FA $google2fa) {}

    public function setup(Request $request): Response|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.challenge');
        }

        $secret = $request->session()->get(self::PENDING_SECRET) ?? $this->google2fa->generateSecretKey();
        $request->session()->put(self::PENDING_SECRET, $secret);

        $url = $this->google2fa->getQRCodeUrl(config('app.name'), $user->email, $secret);
        $svg = (new Writer(new ImageRenderer(new RendererStyle(220, 1), new SvgImageBackEnd)))->writeString($url);

        return Inertia::render('auth/two-factor-setup', [
            'qrSvg' => $svg,
            'secret' => $secret,
        ]);
    }

    public function confirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']]);
        $secret = $request->session()->get(self::PENDING_SECRET);
        $user = $request->user();

        if (! $secret || ! $this->verify($request, $secret)) {
            throw ValidationException::withMessages(['code' => 'Kod noto\'g\'ri. Ilovadagi joriy 6 xonali kodni kiriting.']);
        }

        $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now()])->save();
        $request->session()->forget(self::PENDING_SECRET);
        $request->session()->put(EnsureTwoFactorPassed::SESSION_KEY, $user->id);
        ActivityLog::record('user', $user->id, 'two_factor_enabled', $user);

        return redirect()->intended(route('dashboard'))->with('success', '2FA yoqildi.');
    }

    public function challenge(Request $request): Response|RedirectResponse
    {
        if (! $request->user()->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.setup');
        }

        return Inertia::render('auth/two-factor-challenge');
    }

    public function verifyChallenge(Request $request): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string']]);
        $user = $request->user();
        $key = 'two-factor:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['code' => 'Juda ko\'p urinish. '.RateLimiter::availableIn($key).' soniyadan so\'ng qayta urining.']);
        }

        if (! $this->verify($request, (string) $user->two_factor_secret)) {
            RateLimiter::hit($key, 300);
            throw ValidationException::withMessages(['code' => 'Kod noto\'g\'ri.']);
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();
        $request->session()->put(EnsureTwoFactorPassed::SESSION_KEY, $user->id);

        return redirect()->intended(route('dashboard'));
    }

    private function verify(Request $request, string $secret): bool
    {
        $code = preg_replace('/\D+/', '', (string) $request->input('code'));

        return strlen($code) === 6 && $this->google2fa->verifyKey($secret, $code, 1);
    }
}
