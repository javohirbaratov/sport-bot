<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Admin panelga kirish uchun 2FA majburiy (TZ 2-bo'lim):
 * sozlanmagan bo'lsa — sozlash sahifasi, sozlangan bo'lsa — har bir sessiyada kod.
 */
class EnsureTwoFactorPassed
{
    public const SESSION_KEY = 'two_factor_passed';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if (! $user->hasTwoFactorEnabled()) {
            return redirect()->route('two-factor.setup');
        }

        if ($request->session()->get(self::SESSION_KEY) !== $user->id) {
            return redirect()->route('two-factor.challenge');
        }

        return $next($request);
    }
}
