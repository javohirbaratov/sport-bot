<?php

namespace Tests;

use App\Http\Middleware\EnsureTwoFactorPassed;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use PragmaRX\Google2FA\Google2FA;

abstract class TestCase extends BaseTestCase
{
    /** 2FA sozlangan va shu sessiyada tasdiqlangan admin sifatida kirish. */
    protected function actingAsAdmin(User $user): static
    {
        if (! $user->hasTwoFactorEnabled()) {
            $user->forceFill(['two_factor_secret' => (new Google2FA)->generateSecretKey(), 'two_factor_confirmed_at' => now()])->save();
        }

        return $this->actingAs($user)->withSession([EnsureTwoFactorPassed::SESSION_KEY => $user->id]);
    }
}
