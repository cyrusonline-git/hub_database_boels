<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\TweeStaps;
use App\Support\Inloggen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Tweede stap bij het inloggen: de 6-cijferige code uit de Wachtwoorden-app (of een herstelcode). */
class TweeStapsLoginController extends Controller
{
    private function wachtend(Request $request): ?array
    {
        $w = $request->session()->get(Inloggen::SESSIE);

        return is_array($w) && time() - (int) ($w['t'] ?? 0) < 300 ? $w : null;   // 5 minuten geldig
    }

    public function toon(Request $request)
    {
        if (! $this->wachtend($request)) {
            $request->session()->forget(Inloggen::SESSIE);

            return redirect('/login')->with('status', 'Log opnieuw in.');
        }

        return response()->view('auth.tweestaps-code')->header('Cache-Control', 'no-store');
    }

    public function controleer(Request $request)
    {
        $w = $this->wachtend($request);
        if (! $w) {
            $request->session()->forget(Inloggen::SESSIE);

            return redirect('/login')->with('status', 'Dat duurde te lang. Log opnieuw in.');
        }
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        $user = User::find($w['id']);
        if (! $user || ! $user->active || ! TweeStaps::controleerGebruiker($user, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'Deze code klopt niet (of is al gebruikt). Probeer de volgende code.']);
        }
        $request->session()->forget(Inloggen::SESSIE);
        Auth::login($user, (bool) $w['onthoud']);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $r = redirect()->intended($w['naar'] ?: '/launcher');

        return ! empty($w['melding']) ? $r->with('status', $w['melding']) : $r;
    }
}
