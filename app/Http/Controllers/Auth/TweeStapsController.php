<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\TweeStaps;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Account → Tweestapsverificatie: aanzetten (QR voor de Wachtwoorden-app), herstelcodes, uitzetten. */
class TweeStapsController extends Controller
{
    private const NIEUW = 'tweestaps_nieuw_geheim';

    public function toon(Request $request)
    {
        $u = $request->user();
        $geheim = $u->heeftTweeStaps() ? null : $request->session()->get(self::NIEUW);
        $url = $geheim ? TweeStaps::otpauth($u, $geheim) : null;

        return response()->view('auth.tweestaps', [
            'aan' => $u->heeftTweeStaps(),
            'geheim' => $geheim ? trim(chunk_split($geheim, 4, ' ')) : null,
            'otpauth' => $url,
            'qr' => $url ? TweeStaps::qrSvg($url) : null,
            'herstel' => $request->session()->get('tweestaps_herstel'),
            'resterend' => count((array) ($u->two_factor_recovery_codes ?? [])),
        ])->header('Cache-Control', 'no-store');
    }

    public function start(Request $request)
    {
        abort_if($request->user()->heeftTweeStaps(), 422, 'Tweestapsverificatie staat al aan.');
        $request->session()->put(self::NIEUW, TweeStaps::nieuwGeheim());

        return redirect()->route('tweestaps');
    }

    public function bevestig(Request $request)
    {
        $u = $request->user();
        $geheim = $request->session()->get(self::NIEUW);
        abort_unless($geheim && ! $u->heeftTweeStaps(), 422);
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $stap = TweeStaps::controleer($geheim, (string) $request->input('code'));
        if ($stap === null) {
            return back()->withErrors(['code' => 'De code klopt niet. Controleer of de klok van je telefoon goed staat en probeer de volgende code.']);
        }
        [$leesbaar, $hashes] = TweeStaps::herstelcodes();
        $u->forceFill(['two_factor_secret' => $geheim, 'two_factor_confirmed_at' => now(), 'two_factor_last_step' => $stap, 'two_factor_recovery_codes' => $hashes])->save();
        $request->session()->forget(self::NIEUW);

        return redirect()->route('tweestaps')->with('tweestaps_herstel', $leesbaar)->with('status', 'Tweestapsverificatie staat aan.');
    }

    public function herstelcodes(Request $request)
    {
        $u = $request->user();
        abort_unless($u->heeftTweeStaps(), 422);
        $request->validate(['code' => ['required', 'string', 'max:20']]);
        if (! TweeStaps::controleerGebruiker($u, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'De code klopt niet.']);
        }
        [$leesbaar, $hashes] = TweeStaps::herstelcodes();
        $u->forceFill(['two_factor_recovery_codes' => $hashes])->save();

        return redirect()->route('tweestaps')->with('tweestaps_herstel', $leesbaar)->with('status', 'Nieuwe herstelcodes gemaakt; de oude werken niet meer.');
    }

    public function uit(Request $request)
    {
        $u = $request->user();
        $request->validate(['password' => ['required', 'string'], 'code' => ['required', 'string', 'max:20']]);
        if (! Hash::check((string) $request->input('password'), $u->password)) {
            return back()->withErrors(['password' => 'Wachtwoord klopt niet.']);
        }
        if (! TweeStaps::controleerGebruiker($u, (string) $request->input('code'))) {
            return back()->withErrors(['code' => 'De code klopt niet.']);
        }
        $u->forceFill(['two_factor_secret' => null, 'two_factor_confirmed_at' => null, 'two_factor_recovery_codes' => null, 'two_factor_last_step' => null])->save();

        return redirect()->route('tweestaps')->with('status', 'Tweestapsverificatie staat uit.');
    }
}
