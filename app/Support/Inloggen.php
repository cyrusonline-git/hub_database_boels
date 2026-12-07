<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Eén plek voor "wachtwoord is goed, wat nu?" (login, wachtwoord-reset, activatie) — Wim 07-12-2026.
 * Heeft de gebruiker tweestapsverificatie aan, dan is hij nog NIET ingelogd: eerst de code (route login.code).
 */
class Inloggen
{
    public const SESSIE = 'tweestaps_login';

    public static function voltooi(Request $request, User $user, bool $onthoud, string $naar, ?string $melding = null): RedirectResponse
    {
        if ($user->heeftTweeStaps()) {
            if (Auth::check()) {
                Auth::logout();   // vergeet ook een eventuele 'onthoud mij'-cookie
            }
            $request->session()->regenerate();
            $request->session()->put(self::SESSIE, ['id' => $user->id, 'onthoud' => $onthoud, 'naar' => $naar, 'melding' => $melding, 't' => time()]);

            return redirect()->route('login.code');
        }

        if (! Auth::check() || Auth::id() !== $user->id) {
            Auth::login($user, $onthoud);
        }
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $r = redirect()->intended($naar);

        return $melding ? $r->with('status', $melding) : $r;
    }
}
