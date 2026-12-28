{{-- Stemassistent Nova (Wim 06-12-2026), fase 1. Vars: $novaNaam, $dashUrl, $ingebed (vast HUD-blok i.p.v. zwevende knop + popup). Alleen beheerders. --}}
@php($ingebed = $ingebed ?? false)
@php($novaOnderdelen = collect(\App\Support\DashboardTegels::catalogus())->map(fn ($t) => ['label' => $t[0], 'pad' => $t[2]])->values())
@php($novaApps = auth()->user()->applications()->filter(fn ($a) => $a->url && $a->slug !== 'dashboard')->map(fn ($a) => ['naam' => $a->name, 'slug' => (string) $a->slug, 'url' => str_starts_with((string) $a->url, '/') ? url($a->url) : $a->url])->values())
@php($novaLinks = \App\Models\QuickLink::where('active', true)->orderBy('sort_order')->get(['title', 'url'])->map(fn ($l) => ['naam' => $l->title, 'url' => $l->url])->values())
@php($novaEffect = \App\Models\CoreInstelling::waarde('nova_effect', 'strak'))
@php($novaDash = rtrim((string) $dashUrl, '/'))
@push('styles')
<style>
    .nova-knop { position: fixed; right: max(20px, env(safe-area-inset-right, 0px)); bottom: calc(max(20px, env(safe-area-inset-bottom, 0px)) + 76px); z-index: 1060; width: 56px; height: 56px; border-radius: 50%; border: 0; cursor: pointer;
        background: radial-gradient(circle at 35% 30%, #fff 0%, #ffb27a 18%, #ff6a13 55%, #b34000 100%); box-shadow: 0 6px 24px rgba(255,106,19,.45), 0 0 0 1px rgba(255,255,255,.4) inset; transition: transform .12s ease-out; }
    .nova-knop:hover { transform: scale(1.05); } .nova-knop:active { transform: scale(.96); }
    .nova-knop.actief { animation: nova-adem 2.4s ease-in-out infinite; }
    @keyframes nova-adem { 0%,100% { box-shadow: 0 6px 24px rgba(255,106,19,.45); } 50% { box-shadow: 0 6px 34px rgba(255,106,19,.85); } }
    .nova-paneel { position: fixed; right: max(20px, env(safe-area-inset-right, 0px)); bottom: calc(max(20px, env(safe-area-inset-bottom, 0px)) + 144px); z-index: 1060; width: min(380px, calc(100vw - 40px));
        background: rgba(10,13,18,.94); -webkit-backdrop-filter: blur(20px) saturate(160%); backdrop-filter: blur(20px) saturate(160%); color: #eef2f6; border-radius: 22px; box-shadow: 0 24px 60px rgba(0,0,0,.45), 0 0 0 1px rgba(255,255,255,.08) inset;
        font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "Inter", "Segoe UI", system-ui, sans-serif; overflow: hidden; transform-origin: bottom right; transition: opacity .2s ease, transform .25s cubic-bezier(.32,.72,0,1); }
    .nova-paneel[hidden] { display: block !important; opacity: 0; transform: scale(.94) translateY(8px); pointer-events: none; }
    .nova-kop { display: flex; align-items: center; justify-content: space-between; padding: 14px 16px 0; }
    .nova-kop .naam { font-weight: 700; letter-spacing: .12em; font-size: 13px; color: #9aa6b4; }
    .nova-kop .status { font-size: 12px; color: #9aa6b4; display: flex; align-items: center; gap: 6px; }
    .nova-kop .stip { width: 8px; height: 8px; border-radius: 50%; background: #64707e; }
    .nova-kop .stip.luistert { background: #5ac8fa; box-shadow: 0 0 10px #5ac8fa; } .nova-kop .stip.spreekt { background: #ff6a13; box-shadow: 0 0 10px #ff6a13; }
    .nova-kop .nova-taal { font-size: 11px; font-weight: 700; letter-spacing: .08em; border: 1px solid rgba(148,163,184,.3); border-radius: 999px; padding: 3px 9px; margin-left: auto; margin-right: 6px; color: #eef2f6; }
    .nova-kop button { background: none; border: 0; color: #9aa6b4; font-size: 18px; line-height: 1; cursor: pointer; padding: 4px 6px; }
    .nova-bol { display: block; width: 100%; height: 190px; }
    .nova-tekst { padding: 0 18px; min-height: 64px; font-size: 15px; line-height: 1.45; text-wrap: balance; }
    .nova-tekst .wie { color: #ff8a3d; font-weight: 600; margin-right: 6px; }
    .nova-tekst .jij { color: #5ac8fa; }
    .nova-bediening { display: flex; gap: 8px; padding: 14px 16px 10px; flex-wrap: wrap; }
    .nova-bediening button { flex: 1; border: 1px solid rgba(148,163,184,.2); background: #171c24; color: #eef2f6; border-radius: 999px; padding: 10px 12px; font: inherit; font-size: 14px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; gap: 6px; transition: transform .1s ease-out; }
    .nova-bediening button:active { transform: scale(.97); }
    .nova-bediening button.aan { background: #5ac8fa; border-color: #5ac8fa; color: #00131c; }
    .nova-bediening button.oranje { background: #ff6a13; border-color: #ff6a13; color: #170800; }
    .nova-voet { padding: 0 16px 14px; font-size: 12px; color: #64707e; }
    .nova-voet a { color: #ff8a3d; }
    .nova-voet a.nova-open { display: inline-block; margin-top: 6px; padding: 7px 14px; border-radius: 10px; background: #ff6600; color: #fff; font-weight: 600; font-size: 13px; text-decoration: none; }
    .nova-typ { display: flex; gap: 6px; padding: 0 16px 12px; }
    .nova-typ input { flex: 1; min-width: 0; background: #171c24; border: 1px solid rgba(148,163,184,.2); color: #eef2f6; border-radius: 12px; padding: 8px 10px; font: inherit; font-size: 14px; }
    /* Vast HUD-blok op de startpagina (Wim 06-12-2026): controlekamer-look, geen popup */
    .nova-hud { position: relative; display: flex; align-items: center; gap: 18px; padding: 14px 20px 14px 14px; margin-bottom: 14px; border-radius: 22px; overflow: hidden; color: #eef2f6;
        background: radial-gradient(130% 160% at 0% 50%, #1b2230 0%, #0b0e14 55%, #07090d 100%); box-shadow: 0 14px 34px rgba(0,0,0,.22), inset 0 0 0 1px rgba(255,140,60,.22);
        font-family: -apple-system, BlinkMacSystemFont, "SF Pro Text", "Inter", "Segoe UI", system-ui, sans-serif; }
    .nova-hud::before { content: ""; position: absolute; inset: 0; pointer-events: none; opacity: .55;
        background-image: linear-gradient(rgba(255,140,60,.07) 1px, transparent 1px), linear-gradient(90deg, rgba(255,140,60,.07) 1px, transparent 1px); background-size: 22px 22px;
        -webkit-mask-image: radial-gradient(ellipse at 15% 50%, #000 0%, transparent 75%); mask-image: radial-gradient(ellipse at 15% 50%, #000 0%, transparent 75%); }
    .nova-hud::after { content: ""; position: absolute; left: 0; right: 0; top: 0; height: 2px; background: linear-gradient(90deg, transparent, rgba(255,140,60,.9), transparent); box-shadow: 0 0 12px rgba(255,140,60,.55); animation: nova-scan 5s linear infinite; pointer-events: none; }
    @keyframes nova-scan { 0% { transform: translateY(0); opacity: 0; } 10% { opacity: 1; } 90% { opacity: 1; } 100% { transform: translateY(150px); opacity: 0; } }
    .nova-hud .nova-bol { flex: none; width: 150px; height: 150px; position: relative; z-index: 1; }
    .nova-hud-rechts { position: relative; z-index: 1; flex: 1; min-width: 0; display: grid; gap: 8px; }
    .nova-hud .nova-kop { padding: 0; gap: 10px; justify-content: flex-start; }
    .nova-hud .nova-kop .naam { color: #ff8a3d; font-size: 12px; letter-spacing: .28em; }
    .nova-hud .sys { font: 600 11px/1 "SF Mono", ui-monospace, Menlo, Consolas, monospace; color: #64707e; letter-spacing: .12em; text-transform: uppercase; }
    .nova-hud .nova-tekst { padding: 0; min-height: 0; font-size: 17px; font-weight: 500; letter-spacing: -.01em; }
    .nova-hud .nova-groet { font-size: 22px; font-weight: 700; letter-spacing: -.02em; margin: 0; line-height: 1.15; }
    .nova-hud .nova-bediening { padding: 2px 0 0; }
    .nova-hud .nova-bediening button { flex: 0 0 auto; padding: 8px 16px; }
    .nova-hud .nova-typ { padding: 0; } .nova-hud .nova-typ input { background: rgba(23,28,36,.8); }
    .nova-hud .nova-voet { padding: 0; }
    .nova-hud .nova-schakel { width: 16px; height: 16px; padding: 0; border-radius: 50%; border: 0; cursor: pointer; flex: none; margin-left: 4px;
        background: radial-gradient(circle at 35% 30%, #c9d1db, #64707e 60%, #3a424d); box-shadow: 0 0 0 3px rgba(100,112,126,.18); transition: box-shadow .3s ease, background .3s ease; }
    .nova-hud .nova-schakel:hover { box-shadow: 0 0 0 5px rgba(255,140,60,.18); }
    .nova-hud .nova-schakel.aan { background: radial-gradient(circle at 35% 30%, #fff, #ffb27a 25%, #ff6a13 65%, #b34000); animation: nova-schakel 1.8s ease-in-out infinite; }
    .nova-hud .nova-schakel:focus-visible { outline: 2px solid #5ac8fa; outline-offset: 3px; }
    @keyframes nova-schakel { 0%, 100% { box-shadow: 0 0 0 3px rgba(255,106,19,.25), 0 0 10px rgba(255,106,19,.5); } 50% { box-shadow: 0 0 0 6px rgba(255,106,19,.12), 0 0 18px rgba(255,106,19,.8); } }
    .nova-hud .nova-taal { margin-left: auto; }
    .nova-hud .nova-balk { display: block; width: min(100%, 420px); height: 0; opacity: 0; transition: height .45s cubic-bezier(.32,.72,0,1), opacity .45s ease; }
    .nova-hud .nova-balk.aan { height: 36px; opacity: 1; }
    @media (prefers-reduced-motion: reduce) { .nova-hud .nova-balk { transition: none; } }
    .nova-hud .status { display: none; }   /* luisteren/spreken zie je alleen aan de bol */
    .nova-hud .nova-tekst:has(#novaZin:empty) { display: none; }
    @media (max-width: 640px) { .nova-hud { flex-direction: column; align-items: stretch; } .nova-hud .nova-bol { width: 100%; height: 150px; } }
    @media (prefers-reduced-motion: reduce) { .nova-hud::after { animation: none; display: none; } }
    @media (prefers-reduced-motion: reduce) { .nova-knop.actief { animation: none; } .nova-paneel { transition: none; } }
</style>
@endpush

@if($ingebed)
<section class="nova-hud" id="novaPaneel" aria-label="Stemassistent {{ $novaNaam }}">
    <canvas class="nova-bol" id="novaBol" aria-hidden="true"></canvas>
    <div class="nova-hud-rechts">
        <div class="nova-kop">
            <span class="naam">{{ strtoupper($novaNaam) }}</span>
            <span class="status"><span class="stip" id="novaStip"></span><span id="novaStatus">Klaar</span></span>
            <span class="sys" id="novaSys">CORE · online · {{ now()->format('H:i') }}</span>
            <button type="button" id="novaTaal" class="nova-taal" title="Taal wisselen / switch language">NL</button>
            <button type="button" id="novaGesprek" class="nova-schakel" title="Gesprek aan/uit — begin je zin met '{{ $novaNaam }}'" aria-label="Gesprek aan" aria-pressed="false"></button>
        </div>
        @php($uur = (int) now()->format('G'))
        <p class="nova-groet">{{ $uur < 12 ? 'Goedemorgen' : ($uur < 18 ? 'Goedemiddag' : 'Goedenavond') }}, {{ explode(' ', auth()->user()->name)[0] }}.</p>
        <canvas class="nova-balk" id="novaBalk" aria-hidden="true"></canvas>
        <div class="nova-tekst" id="novaTekst" aria-live="polite"><span class="wie">{{ $novaNaam }}</span><span id="novaZin"></span></div>
        <div class="nova-voet" id="novaVoet">{{ \Illuminate\Support\Str::ucfirst(now()->locale('nl')->translatedFormat('l j F')) }}</div>
    </div>
</section>
@else
<button type="button" class="nova-knop" id="novaKnop" aria-label="{{ $novaNaam }} openen" title="{{ $novaNaam }}: praat met CORE"></button>
<div class="nova-paneel" id="novaPaneel" hidden role="dialog" aria-label="Stemassistent {{ $novaNaam }}">
    <div class="nova-kop">
        <span class="naam">{{ strtoupper($novaNaam) }}</span>
        <span class="status"><span class="stip" id="novaStip"></span><span id="novaStatus">Klaar</span></span>
        <button type="button" id="novaTaal" class="nova-taal" title="Taal wisselen / switch language">NL</button>
        <button type="button" id="novaSluit" aria-label="Sluiten">×</button>
    </div>
    <canvas class="nova-bol" id="novaBol" aria-hidden="true"></canvas>
    <div class="nova-tekst" id="novaTekst" aria-live="polite"><span class="wie">{{ $novaNaam }}</span><span id="novaZin">Goedendag. Zeg wat je wilt openen of weten.</span></div>
    <div class="nova-bediening">
        <button type="button" id="novaPraat" title="Klik, spreek één opdracht in"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="9" y="2" width="6" height="12" rx="3"/><path d="M5 10a7 7 0 0 0 14 0M12 17v5"/></svg>Praat</button>
        <button type="button" id="novaGesprek" title="Blijft luisteren; begin je zin met '{{ $novaNaam }}'">Gesprek aan</button>
    </div>
    <div class="nova-typ"><input type="text" id="novaInvoer" placeholder="Of typ: open voorraadcheck 7590021413" aria-label="Opdracht typen"></div>
    <div class="nova-voet" id="novaVoet">Schermen openen in een tweede venster, zodat {{ $novaNaam }} blijft luisteren.</div>
</div>
@endif

@push('scripts')
<script>
(function () {
    const NAAM = @json($novaNaam), DASH = @json($novaDash), CORE = @json(url('/'));
    const SPREEK_URL = @json(route('stem.spreek')), FEITEN_URL = @json(route('stem.feiten')), ZOEK_URL = @json(route('stem.zoek')), DENK_URL = @json(route('stem.denk')), BRIEFING_URL = @json(route('stem.briefing')), BREIN = @json(app(\App\Services\Stem\NovaClaude::class)->beschikbaar());
    // Alle dashboardonderdelen bij naam te openen ("open dashboard", "ga naar planbord", "toon AVI")
    const ONDERDELEN = @json($novaOnderdelen);
    // CORE-applicaties van deze gebruiker ("open de schade-app", "ga naar offertes") — Wim 06-12-2026
    const APPS = @json($novaApps);
    // Handige links / tools uit de linkerkolom van de startpagina ("open de kabelcalculator")
    const LINKS = @json($novaLinks);
    const CSRF = document.querySelector('meta[name=csrf-token]')?.content || '';
    const $ = (id) => document.getElementById(id);
    const stil = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const knop = $('novaKnop'), paneel = $('novaPaneel'), INGEBED = @json($ingebed);
    let modus = 'rust', gesprek = false, scherm = null, opvolgTot = 0;

    // ---------- Bol ----------
    const doek = $('novaBol'), ctx = doek.getContext('2d');
    let energie = 0, niveau = 0, t0 = performance.now();
    function maat() { const r = doek.getBoundingClientRect(), d = Math.min(2, devicePixelRatio || 1); doek.width = Math.max(1, r.width * d); doek.height = Math.max(1, r.height * d); }
    new ResizeObserver(maat).observe(doek);
    function teken(nu) {
        if (!paneel.hidden) {
            const w = doek.width, h = doek.height, cx = w / 2, cy = h / 2, t = (nu - t0) / 1000;
            const doel = modus === 'spreekt' ? 0.25 + niveau * 1.6 : modus === 'luistert' ? 0.22 + 0.1 * Math.sin(t * 2.4) : 0.07 + 0.04 * Math.sin(t * 1.1);
            energie += (Math.min(1.2, doel) - energie) * (INGEBED ? 0.06 : 0.18);
            const k = modus === 'luistert' ? '90,200,250' : '255,106,19';
            ctx.clearRect(0, 0, w, h);
            if (INGEBED) {
                // Rustig (Wim 06-12-2026): de bol ademt langzaam (±6 s), af en toe een zachte lichtgolf naar buiten. Geen draaiende lijnen.
                const basis = Math.min(w, h) * 0.2, adem = stil ? 0 : Math.sin(t * Math.PI * 2 / 6.5), schaal = 1 + adem * 0.06 + energie * 0.1;
                const g = ctx.createRadialGradient(cx, cy, basis * 0.3, cx, cy, basis * (2.1 + adem * 0.25 + energie * 0.5));
                g.addColorStop(0, `rgba(${k},${0.28 + adem * 0.06 + energie * 0.25})`); g.addColorStop(1, 'rgba(0,0,0,0)'); ctx.fillStyle = g; ctx.fillRect(0, 0, w, h);
                if (!stil) {
                    const periode = modus === 'spreekt' ? 2.6 : modus === 'luistert' ? 3.5 : 5.5;
                    for (let q = 0; q < 2; q++) {
                        const f = ((t / periode) + q / 2) % 1, r = basis * (1.15 + f * 1.25);
                        ctx.beginPath(); ctx.arc(cx, cy, r, 0, Math.PI * 2);
                        ctx.strokeStyle = `rgba(${k},${(1 - f) * (0.35 + energie * 0.3)})`; ctx.lineWidth = Math.max(1, basis * 0.025 * (1 - f) + 0.5); ctx.stroke();
                    }
                }
                ctx.beginPath(); ctx.arc(cx, cy, basis * 1.18 * schaal, 0, Math.PI * 2); ctx.strokeStyle = `rgba(${k},0.22)`; ctx.lineWidth = 1; ctx.stroke();
                const kern = ctx.createRadialGradient(cx - basis * .25, cy - basis * .3, basis * .1, cx, cy, basis * schaal);
                kern.addColorStop(0, '#fff'); kern.addColorStop(.25, `rgb(${k})`); kern.addColorStop(1, `rgba(${k},.15)`);
                ctx.beginPath(); ctx.arc(cx, cy, basis * schaal, 0, Math.PI * 2); ctx.fillStyle = kern; ctx.fill();
            } else {
                const basis = Math.min(w, h) * 0.24;
                const g = ctx.createRadialGradient(cx, cy, basis * 0.2, cx, cy, basis * (2.4 + energie));
                g.addColorStop(0, `rgba(${k},${0.32 + energie * 0.3})`); g.addColorStop(1, 'rgba(0,0,0,0)'); ctx.fillStyle = g; ctx.fillRect(0, 0, w, h);
                for (let i = 0; i < 3; i++) {
                    ctx.beginPath();
                    for (let p = 0; p <= 90; p++) {
                        const a = p / 90 * Math.PI * 2, golf = stil ? 0 : Math.sin(a * (3 + i) + t * (1.5 + i * .6)) * basis * .07 * (energie * 2 + .2), r = basis * (1.16 + i * .3) + golf;
                        p ? ctx.lineTo(cx + Math.cos(a) * r, cy + Math.sin(a) * r) : ctx.moveTo(cx + Math.cos(a) * r, cy + Math.sin(a) * r);
                    }
                    ctx.strokeStyle = `rgba(${k},${.5 - i * .14})`; ctx.lineWidth = Math.max(1, basis * .02); ctx.stroke();
                }
                const kern = ctx.createRadialGradient(cx - basis * .25, cy - basis * .3, basis * .1, cx, cy, basis * (1 + energie * .12));
                kern.addColorStop(0, '#fff'); kern.addColorStop(.25, `rgb(${k})`); kern.addColorStop(1, `rgba(${k},.15)`);
                ctx.beginPath(); ctx.arc(cx, cy, basis * (1 + energie * .12), 0, Math.PI * 2); ctx.fillStyle = kern; ctx.fill();
            }
        }
        requestAnimationFrame(teken);
    }
    requestAnimationFrame(teken);

    // Spraakbalkjes (equalizer) onder de groet: alleen zichtbaar als Nova praat — Wim 06-12-2026
    const balk = $('novaBalk'), bctx = balk ? balk.getContext('2d') : null;
    let balkNiv = new Array(28).fill(0), balkData = null;
    function tekenBalk() {
        if (bctx) {
            const actief = modus === 'spreekt' && analyser;
            balk.classList.toggle('aan', actief || balkNiv.some((v) => v > 0.02));
            if (balk.classList.contains('aan')) {
                const d = Math.min(2, devicePixelRatio || 1), W = balk.clientWidth * d, H = 36 * d;
                if (balk.width !== W || balk.height !== H) { balk.width = W; balk.height = H; }
                if (actief) { balkData = balkData || new Uint8Array(analyser.frequencyBinCount); analyser.getByteFrequencyData(balkData); }
                const n = balkNiv.length, half = n / 2;
                for (let i = 0; i < n; i++) {
                    // gespiegeld vanuit het midden; lage tonen in het midden, hogere naar buiten (stembereik ±80–4000 Hz)
                    const afstand = Math.abs(i - (n - 1) / 2) / half, bin = 2 + Math.floor(afstand * 46);
                    const doel = actief ? Math.pow((balkData[bin] || 0) / 255, 1.4) * (1 - afstand * 0.35) : 0;
                    balkNiv[i] += (doel - balkNiv[i]) * (doel > balkNiv[i] ? 0.45 : 0.12);
                }
                bctx.clearRect(0, 0, W, H);
                const bw = W / n, breed = Math.max(2 * d, bw * 0.42);
                for (let i = 0; i < n; i++) {
                    const hb = Math.max(2 * d, balkNiv[i] * H), x = i * bw + (bw - breed) / 2, y = (H - hb) / 2;
                    const gr = bctx.createLinearGradient(0, y, 0, y + hb); gr.addColorStop(0, 'rgba(255,178,122,.95)'); gr.addColorStop(.5, 'rgba(255,106,19,.95)'); gr.addColorStop(1, 'rgba(255,178,122,.95)');
                    bctx.fillStyle = gr; bctx.beginPath();
                    if (bctx.roundRect) bctx.roundRect(x, y, breed, hb, breed / 2); else bctx.rect(x, y, breed, hb);
                    bctx.fill();
                }
            }
        }
        requestAnimationFrame(tekenBalk);
    }
    if (bctx) requestAnimationFrame(tekenBalk);

    function zetModus(m, tekst) {
        modus = m;
        $('novaStip').className = 'stip ' + (m === 'spreekt' ? 'spreekt' : m === 'luistert' ? 'luistert' : '');
        $('novaStatus').textContent = tekst || (m === 'spreekt' ? 'Spreekt' : m === 'luistert' ? 'Luistert' : (gesprek ? 'Gesprek aan' : 'Klaar'));
    }
    function toonZin(wie, tekst) {
        const z = $('novaZin'), w = $('novaTekst').querySelector('.wie');
        w.textContent = wie === 'jij' ? 'Jij' : NAAM; w.className = 'wie' + (wie === 'jij' ? ' jij' : ''); z.textContent = tekst;
    }

    // ---------- Geluid: stem met subtiel computereffect + signaaltonen ----------
    let ac = null, keten = null, analyser = null;
    // Effect per instelling (Beheer → Stemassistent): licht | strak | computer
    const EFFECT = @json($novaEffect);
    const ketens = {};
    function audio() {
        if (ac) return ac;
        ac = new (window.AudioContext || window.webkitAudioContext)();
        const uit = ac.createGain(); uit.gain.value = 1; uit.connect(ac.destination);
        analyser = ac.createAnalyser(); analyser.fftSize = 512; analyser.smoothingTimeConstant = 0.7; uit.connect(analyser);
        ac.__uit = uit;
        keten = maakKeten(EFFECT);
        return ac;
    }
    // Eén effectketen per soort (geen | licht | strak | computer), hergebruikt
    function maakKeten(effect) {
        if (ketens[effect]) return ketens[effect];
        const uit = ac.__uit;
        const P = { licht: { lo: 60, hi: 12000, glans: 3, mod: 0, rand: .18, galm: .14, galmLen: .55 },
                    strak: { lo: 140, hi: 8500, glans: 5, mod: .1, rand: .2, galm: .09, galmLen: .35 },
                    computer: { lo: 220, hi: 6500, glans: 7, mod: .28, rand: .3, galm: .12, galmLen: .3 } }[effect] || null;
        const ingang = ac.createGain();
        if (!P) { ingang.connect(uit); return ketens[effect] = ingang; }
        // strak en gelijkmatig: compressor als laatste schakel
        const comp = ac.createDynamicsCompressor(); comp.threshold.value = -24; comp.knee.value = 6; comp.ratio.value = 4; comp.attack.value = .003; comp.release.value = .12;
        const naComp = ac.createGain(); naComp.gain.value = 1.35; comp.connect(naComp); naComp.connect(uit);
        // boordcomputer-band: lage en hoge tonen iets weg, presence omhoog
        const hp = ac.createBiquadFilter(); hp.type = 'highpass'; hp.frequency.value = P.lo; hp.Q.value = .7;
        const lp = ac.createBiquadFilter(); lp.type = 'lowpass'; lp.frequency.value = P.hi; lp.Q.value = .7;
        const glans = ac.createBiquadFilter(); glans.type = 'peaking'; glans.frequency.value = 3000; glans.Q.value = 1.2; glans.gain.value = P.glans;
        ingang.connect(hp); hp.connect(lp); lp.connect(glans);
        const droog = ac.createGain(); droog.gain.value = .9; glans.connect(droog); droog.connect(comp);
        if (P.mod > 0) {   // metalen glans: subtiele ringmodulatie
            const ring = ac.createGain(); ring.gain.value = 0; const draag = ac.createOscillator(); draag.frequency.value = 52; draag.connect(ring.gain); draag.start();
            const nat = ac.createGain(); nat.gain.value = P.mod; glans.connect(ring); ring.connect(nat); nat.connect(comp);
        }
        const vert = ac.createDelay(.05); vert.delayTime.value = .009; const vg = ac.createGain(); vg.gain.value = P.rand;   // dubbel randje
        const lfo = ac.createOscillator(), diep = ac.createGain(); lfo.frequency.value = .3; diep.gain.value = .0015; lfo.connect(diep); diep.connect(vert.delayTime); lfo.start();
        glans.connect(vert); vert.connect(vg); vg.connect(comp);
        const len = Math.floor(ac.sampleRate * P.galmLen), imp = ac.createBuffer(2, len, ac.sampleRate);   // korte controlekamer-galm
        for (let c = 0; c < 2; c++) { const d = imp.getChannelData(c); for (let n = 0; n < len; n++) d[n] = (Math.random() * 2 - 1) * Math.pow(1 - n / len, 3.5); }
        const galm = ac.createConvolver(); galm.buffer = imp; const gg = ac.createGain(); gg.gain.value = P.galm; glans.connect(galm); galm.connect(gg); gg.connect(comp);
        return ketens[effect] = ingang;
    }
    function toon(soort) {
        try {
            const c = audio(), nu = c.currentTime, o = c.createOscillator(), v = c.createGain();
            const [a, b] = soort === 'start' ? [660, 990] : [990, 620];
            o.type = 'sine'; o.frequency.setValueAtTime(a, nu); o.frequency.exponentialRampToValueAtTime(b, nu + .15);
            v.gain.setValueAtTime(.0001, nu); v.gain.exponentialRampToValueAtTime(.1, nu + .02); v.gain.exponentialRampToValueAtTime(.0001, nu + .3);
            o.connect(v); v.connect(c.destination); o.start(nu); o.stop(nu + .32);
        } catch (e) {}
    }
    let bron = null;
    // Getallen uitschrijven voor de stem (het meertalige model leest cijfers soms in de verkeerde taal) — Wim 06-12-2026
    function getalNL(n) {
        const een = ['nul', 'een', 'twee', 'drie', 'vier', 'vijf', 'zes', 'zeven', 'acht', 'negen', 'tien', 'elf', 'twaalf', 'dertien', 'veertien', 'vijftien', 'zestien', 'zeventien', 'achttien', 'negentien'];
        const tien = ['', '', 'twintig', 'dertig', 'veertig', 'vijftig', 'zestig', 'zeventig', 'tachtig', 'negentig'];
        const onder100 = (x) => x < 20 ? een[x] : (x % 10 ? een[x % 10] + (/[e]$/.test(een[x % 10]) ? 'ën' : 'en') + tien[Math.floor(x / 10)] : tien[x / 10]);
        const onder1000 = (x) => { const h = Math.floor(x / 100), r = x % 100; return (h ? (h > 1 ? een[h] : '') + 'honderd' : '') + (r ? onder100(r) : (h ? '' : 'nul')); };
        if (n === 0) return 'nul';
        if (n >= 1e9) return String(n);
        const mil = Math.floor(n / 1e6), dz = Math.floor((n % 1e6) / 1000), rest = n % 1000, delen = [];
        if (mil) delen.push((mil > 1 ? onder1000(mil) + ' ' : 'één ') + 'miljoen');
        if (dz) delen.push((dz > 1 ? onder1000(dz) : '') + 'duizend');
        if (rest) delen.push(onder1000(rest));
        const uit = delen.join(' ');
        return uit === 'een' ? 'één' : uit;
    }
    function getalEN(n) {
        const een = ['zero', 'one', 'two', 'three', 'four', 'five', 'six', 'seven', 'eight', 'nine', 'ten', 'eleven', 'twelve', 'thirteen', 'fourteen', 'fifteen', 'sixteen', 'seventeen', 'eighteen', 'nineteen'];
        const tien = ['', '', 'twenty', 'thirty', 'forty', 'fifty', 'sixty', 'seventy', 'eighty', 'ninety'];
        const onder100 = (x) => x < 20 ? een[x] : tien[Math.floor(x / 10)] + (x % 10 ? '-' + een[x % 10] : '');
        const onder1000 = (x) => { const h = Math.floor(x / 100), r = x % 100; return [h ? een[h] + ' hundred' : '', r ? (h ? 'and ' : '') + onder100(r) : ''].filter(Boolean).join(' ') || 'zero'; };
        if (n >= 1e9) return String(n);
        const mil = Math.floor(n / 1e6), dz = Math.floor((n % 1e6) / 1000), rest = n % 1000, delen = [];
        if (mil) delen.push(onder1000(mil) + ' million'); if (dz) delen.push(onder1000(dz) + ' thousand'); if (rest || !delen.length) delen.push(onder1000(rest));
        return delen.join(' ');
    }
    function voorStem(tekst) {
        const woord = (n) => (TAAL === 'en' ? getalEN : getalNL)(n);
        return tekst
            .replace(/\b(\d{1,2}):(\d{2})\b/g, (m, u, mi) => TAAL === 'en' ? woord(+u) + (+mi ? ' ' + woord(+mi) : " o'clock") : woord(+u) + ' uur' + (+mi ? ' ' + woord(+mi) : ''))
            .replace(/\b\d{1,3}(\.\d{3})+\b/g, (m) => m.replace(/\./g, ''))   // 21.534 → 21534
            .replace(/\b\d+\b/g, (m) => m.length > 9 ? m.split('').map((c) => woord(+c)).join(' ') : woord(parseInt(m, 10)));
    }

    let geblokkeerd = null, chromeGemeld = false;
    // Haal één stuk op als mp3 (de server bewaart elk stuk; een bekend stuk kost geen credits)
    async function haalClip(tekst, stemOpties) {
        const r = await fetch(SPREEK_URL, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'audio/mpeg, application/json' }, body: JSON.stringify(Object.assign({ tekst: voorStem(tekst) }, stemOpties || {})) });
        if (!r.ok) { const j = await r.json().catch(() => ({})); throw new Error(j.fout || ('Fout ' + r.status)); }
        return audio().decodeAudioData(await r.arrayBuffer());
    }
    // Stilte aan begin en eind wegknippen, zodat losse stukken (tekst + getal) vloeiend achter elkaar klinken
    function knip(buf, marge) {
        const d = buf.getChannelData(0), drempel = 0.012, m = Math.floor(buf.sampleRate * marge);
        let b = 0, e = d.length - 1;
        while (b < e && Math.abs(d[b]) < drempel) b++;
        while (e > b && Math.abs(d[e]) < drempel) e--;
        b = Math.max(0, b - m); e = Math.min(d.length, e + m);
        if (e - b < 10) return buf;
        const uit = audio().createBuffer(buf.numberOfChannels, e - b, buf.sampleRate);
        for (let k = 0; k < buf.numberOfChannels; k++) uit.copyToChannel(buf.getChannelData(k).subarray(b, e), k);
        return uit;
    }
    // Terugval (Wim 07-12-2026): lukt ElevenLabs niet (tegoed op, storing), dan spreekt Nova met de gratis stem van Chrome
    function chromeStem(tekst) {
        return new Promise((klaar) => {
            if (!window.speechSynthesis) return klaar();
            speechSynthesis.cancel();
            const u = new SpeechSynthesisUtterance(tekst), taal = TAAL === 'en' ? 'en' : 'nl';
            const stemmen = speechSynthesis.getVoices().filter((v) => v.lang.toLowerCase().startsWith(taal));
            u.voice = stemmen.find((v) => /google/i.test(v.name)) || stemmen.find((v) => /nl-NL|en-GB/i.test(v.lang)) || stemmen[0] || null;
            u.lang = u.voice ? u.voice.lang : (taal === 'en' ? 'en-GB' : 'nl-NL'); u.rate = 1.05;
            let tik = null;
            u.onstart = () => { zetModus('spreekt'); tik = setInterval(() => { niveau = 0.15 + Math.random() * 0.35; }, 90); };
            u.onend = u.onerror = () => { clearInterval(tik); niveau = 0; klaar(); };
            speechSynthesis.speak(u);
        });
    }
    if (window.speechSynthesis) speechSynthesis.getVoices();   // stemmenlijst alvast laden

    // tekst = één zin, of een lijst stukken (de dagstart: vaste tekst + getallen apart)
    async function spreek(tekst, opties = {}) {
        // Kon het tabblad niet openen (Chrome blokkeert vensters zonder klik)? Zeg dan dat er een knop staat.
        if (geblokkeerd && Date.now() < geblokkeerd.tot) { tekst = t(`Klik op de knop om ${geblokkeerd.wat} te openen.`, `Click the button to open ${geblokkeerd.wat}.`); geblokkeerd = null; }
        const delen = Array.isArray(tekst) ? tekst.filter((x) => String(x).trim()) : [tekst];
        const heel = delen.join(' ');
        if (!Array.isArray(tekst)) toonZin('nova', heel);
        stopLuisteren();
        zetModus('spreekt', 'Denkt na');
        try {
            let buffers;
            try {
                buffers = await Promise.all(delen.map((d) => haalClip(d, opties.stem)));
            } catch (e) {
                // ElevenLabs lukt niet → Chrome-stem
                if (!chromeGemeld || opties.stem) $('novaVoet').textContent = t('Stem: ', 'Voice: ') + e.message + t(' Ik gebruik nu de stem van Chrome.', ' Using the Chrome voice for now.');
                chromeGemeld = true;
                bron = { stop: () => { if (window.speechSynthesis) speechSynthesis.cancel(); } };
                await chromeStem(heel);
                return;
            }
            const c = audio(); if (c.state === 'suspended') await c.resume();
            if (delen.length > 1) buffers = buffers.map((b, i) => knip(b, i === delen.length - 1 ? 0.25 : 0.06));
            if (bron) try { bron.stop(); } catch (e) {}
            if (window.speechSynthesis) speechSynthesis.cancel();
            const uit = opties.effect ? maakKeten(opties.effect) : keten;
            const data = new Uint8Array(analyser.frequencyBinCount);
            const meet = () => { if (modus !== 'spreekt') { niveau = 0; return; } analyser.getByteTimeDomainData(data); let s = 0; for (const x of data) s += Math.abs(x - 128); niveau = s / data.length / 40; requestAnimationFrame(meet); };
            zetModus('spreekt'); requestAnimationFrame(meet);
            // Alle stukken naadloos achter elkaar inplannen op de audioklok
            let t0 = c.currentTime + 0.03, laatste = null; const alle = [];
            for (const b of buffers) {
                const s = c.createBufferSource(); s.buffer = b; s.connect(uit); s.start(t0); t0 += b.duration; laatste = s; alle.push(s);
            }
            bron = { stop: () => alle.forEach((s) => { try { s.stop(); } catch (e) {} }) };
            await new Promise((klaar) => { laatste.onended = klaar; });
        } catch (e) {
            $('novaVoet').textContent = 'Stem: ' + e.message;
        } finally {
            zetModus('rust'); niveau = 0;
            opvolgTot = Date.now() + 8000;   // even zonder naam vervolgvragen
            if (gesprek) startLuisteren(true);
        }
    }

    // ---------- Luisteren (Chrome spraakherkenning) ----------
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    let herk = null, luistertNu = false, eenmalig = false;
    if (!SR) { if ($('novaPraat')) $('novaPraat').disabled = true; $('novaGesprek').disabled = true; $('novaVoet').textContent = 'Praten werkt in Chrome of Edge. Je kunt hieronder ook typen.'; }
    function maakHerkenner() {
        const h = new SR(); h.lang = TAAL === 'en' ? 'en-GB' : 'nl-NL'; h.interimResults = true; h.continuous = true; h.maxAlternatives = 1;
        h.onresult = (ev) => {
            let tussen = '', definitief = '';
            for (let i = ev.resultIndex; i < ev.results.length; i++) { const t = ev.results[i][0].transcript; ev.results[i].isFinal ? definitief += t : tussen += t; }
            if (tussen) toonZin('jij', tussen);
            if (definitief.trim()) verwerkSpraak(definitief.trim());
        };
        h.onend = () => { luistertNu = false; if (modus === 'luistert') zetModus('rust'); if (gesprek && modus !== 'spreekt') setTimeout(() => startLuisteren(true), 250); };
        h.onerror = (e) => {
            if (e.error === 'not-allowed' || e.error === 'service-not-allowed') { gesprek = false; $('novaGesprek').classList.remove('aan'); if (!INGEBED) $('novaGesprek').textContent = 'Gesprek aan'; $('novaVoet').textContent = 'De microfoon is geweigerd. Sta hem toe via het slotje in de adresbalk, of typ je opdracht.'; }
        };
        return h;
    }
    function startLuisteren(stilStart) {
        if (!SR || luistertNu) return;
        herk = herk || maakHerkenner();
        try { herk.start(); luistertNu = true; zetModus('luistert', gesprek ? 'Luistert · zeg "' + NAAM + '"' : 'Luistert'); if (!stilStart) toon('start'); } catch (e) {}
    }
    function stopLuisteren() { if (herk && luistertNu) { try { herk.stop(); } catch (e) {} } luistertNu = false; }
    function verwerkSpraak(zin) {
        const naamRe = new RegExp('^\\s*(hé |hey |hoi |oké |ok )?' + NAAM.toLowerCase() + '[,.!]?\\s*', 'i');
        const metNaam = naamRe.test(zin.toLowerCase());
        if (gesprek && !eenmalig && !metNaam && Date.now() > opvolgTot) { toonZin('jij', zin + '  (zeg "' + NAAM + '" ervoor)'); return; }
        eenmalig = false;
        const opdracht = zin.replace(naamRe, '').trim();
        if (!opdracht) { spreek(t('Ja?', 'Yes?')); return; }
        toonZin('jij', opdracht);
        if (!gesprek) stopLuisteren();
        voerUit(opdracht);
    }

    // ---------- Scherm openen in een tweede venster ----------
    function open(url, wat) {
        if (scherm && !scherm.closed) { try { scherm.location.href = url; scherm.focus(); } catch (e) { scherm = window.open(url, 'nova_scherm'); } }
        else scherm = window.open(url, 'nova_scherm');
        if (!scherm) {
            // Chrome houdt een venster zonder klik tegen: toon een knop (eenmalig "pop-ups toestaan" in Chrome lost dit op)
            $('novaVoet').innerHTML = ''; const a = document.createElement('a'); a.href = url; a.target = 'nova_scherm'; a.rel = 'noopener'; a.className = 'nova-open'; a.textContent = 'Open ' + wat;
            a.addEventListener('click', () => { setTimeout(() => { $('novaVoet').innerHTML = ''; }, 300); });
            $('novaVoet').append(a);
            geblokkeerd = { wat, tot: Date.now() + 2000 };
            return false;
        }
        return true;
    }

    // Bij een klik alvast het tweede venster klaarzetten: na spraak (zonder klik) zou de browser een nieuw venster tegenhouden
    function zorgScherm() {
        if (scherm && !scherm.closed) return;
        scherm = window.open('', 'nova_scherm');
        if (scherm) { try { if (scherm.location.href === 'about:blank') { scherm.document.title = NAAM + ' · scherm'; scherm.document.body.innerHTML = '<p style="font:16px system-ui;color:#666;padding:32px">Hier opent ' + NAAM + ' de schermen. Zet dit venster op je tweede scherm.</p>'; } } catch (e) {} window.focus(); }
    }

    // ---------- Taal (NL / EN) ----------
    let TAAL = 'nl'; try { TAAL = localStorage.getItem('nova_taal') || 'nl'; } catch (e) {}
    const t = (nl, en) => TAAL === 'en' ? en : nl;

    // ---------- Opdrachten: de bedoeling herkennen aan trefwoorden, niet aan exacte zinnen ----------
    let feiten = null;
    async function haalFeiten() { if (feiten) return feiten; const r = await fetch(FEITEN_URL, { headers: { Accept: 'application/json' } }); feiten = r.ok ? await r.json() : {}; setTimeout(() => feiten = null, 300000); return feiten; }
    async function zoek(soort, q) { const r = await fetch(ZOEK_URL + '?soort=' + soort + '&q=' + encodeURIComponent(q), { headers: { Accept: 'application/json' } }); return r.ok ? ((await r.json()).resultaten || []) : []; }
    const mv = (n, een, veel) => (n === 1 ? een : veel);
    const VRAAG = /\b(hoeveel|hoe veel|aantal|welke|wat|wanneer|is er|zijn er|hebben we|staan er|how many|how much|what|which|when|is there|are there|do we have)\b/;
    const OPEN = /\b(open|openen|opstarten|toon|tonen|laat|ga naar|naar|start|starten|show|go to|bring up|pull up|display|launch)\b/;
    const MORGEN = /\b(morgen|tomorrow)\b/, WEEK = /\b(week|komende dagen|coming days)\b/;
    const norm = (s) => s.toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/[?!.,;:"']/g, ' ').replace(/\s+/g, ' ').trim();
    const cijfersUit = (s) => String(s || '').replace(/[^\d+]/g, '').replace(/^\+31/, '0').split('').join(' ');
    function geleden(moment) {
        if (!moment) return t('nog nooit', 'never');
        const min = Math.round((Date.now() - new Date(moment.replace(' ', 'T')).getTime()) / 60000);
        if (min < 60) return t(`${min} minuten geleden`, `${min} minutes ago`);
        const u = Math.round(min / 60); if (u < 48) return t(`${u} uur geleden`, `${u} hours ago`);
        return t(`${Math.round(u / 24)} dagen geleden`, `${Math.round(u / 24)} days ago`);
    }

    // CORE-applicatie of handige link bij naam (voorrang op onderwerpen als "scanner" of "retour")
    function appOfLink(z) {
        const kern = (txt) => norm(txt).replace(/\b(boels|app|applicatie|de|het|een|tool|tools|link)\b/g, ' ').replace(/[-_()]/g, ' ').replace(/\s+/g, ' ').trim();
        const zs = z.replace(/[\s-]/g, ''), heelWoord = (w) => new RegExp('\\b' + w + '\\b').test(z);
        const woorden = (n) => n.split(' ').filter((w) => w.length > 4 && !/^(aanvraagtool|aanvragen|industrial|rental|management)$/.test(w));
        const lijst = APPS.map((a) => ({ naam: a.naam, url: a.url, sleutel: kern(a.naam), slug: (a.slug || '').replace(/[-_]/g, '') })).concat(LINKS.map((l) => ({ naam: l.naam, url: l.url, sleutel: kern(l.naam), slug: '' })));
        return lijst.find((x) => x.sleutel && zs.includes(x.sleutel.replace(/ /g, '')))
            || lijst.find((x) => x.slug && x.slug.length > 3 && zs.includes(x.slug))
            || lijst.find((x) => { const w = woorden(x.sleutel); return w.length && w.every((y) => z.includes(y)); })
            || lijst.find((x) => { const eerste = x.sleutel.split(' ')[0]; return eerste && eerste.length >= 3 && heelWoord(eerste); })
            || null;
    }

    // ---------- Brein (Claude Haiku via CORE): voor vragen die Nova zelf niet kent ----------
    const gesprekGeheugen = [];
    async function denk(zin) {
        zetModus('denkt', t('Even kijken…', 'Let me check…'));
        spreek(t('Even kijken.', 'Let me check.'));
        let d = null;
        try {
            const r = await fetch(DENK_URL, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '' },
                body: JSON.stringify({ vraag: zin, taal: TAAL, geschiedenis: gesprekGeheugen.slice(-6) }) });
            d = r.ok ? await r.json() : null;
        } catch (e) {}
        if (!d || !d.antwoord) return null;
        gesprekGeheugen.push({ rol: 'user', tekst: zin }, { rol: 'assistant', tekst: d.antwoord });
        if (bron) try { bron.stop(); } catch (e) {}
        return spreek(d.antwoord);
    }
    const ADVIES = /(waarom|advies|adviseer|aanraden|nodig voor|wat heb ik nodig|welke? .*(moet|kies|nodig)|vergelijk|combineer|bereken|verband|tegelijk|zowel|en ook|als .* dan|which .* need|recommend|compare|why)/;

    async function voerUit(zin) {
        $('novaVoet').textContent = t('Gehoord: ', 'Heard: ') + '"' + zin + '"';
        const z = norm(zin), cijfers = z.replace(/(\d)[\s\-]+(?=\d)/g, '$1'), nr = (cijfers.match(/\d{6,}/) || [])[0];
        const f = () => haalFeiten();
        try {
            // Gesprek / beleefdheid
            if (/^(stop|slaap|ga slapen|gesprek uit|dat was (het|alles)|hou op|stop listening|thats all|go to sleep)\b/.test(z)) { zetGesprek(false); return spreek(t('Begrepen. Ik luister niet meer.', 'Understood. I have stopped listening.')); }
            // CLAUDE IS STANDAARD (Wim 06-12-2026): alles gaat naar het brein, behalve een expliciete opdracht
            // ("open …", "start …", "ga naar …", "toon …"). Die opent Nova zelf, direct.
            const OPDRACHT = /^(open|opent|start|ga naar|toon|laat (me )?(het |de )?\w+ zien|show|go to|launch)\b/;
            if (BREIN && !OPDRACHT.test(z)) { const a = await denk(zin); if (a !== null) return a; }

            if (/^(dank|bedankt|thanks|thank you|top|mooi|prima|cheers)\b/.test(z)) return spreek(t('Graag gedaan.', "You're welcome."));
            if (/^(hallo|hoi|hey|hee|goedemorgen|goedemiddag|goedenavond|goeiemorgen|hello|hi|good morning|good afternoon)\b/.test(z)) return spreek(t('Goedendag, Wim. Waarmee kan ik helpen?', 'Good day, Wim. How can I help?'));
            if (/(wat kun je|wat kan je|help|what can you do)/.test(z)) return spreek(t(
                'Ik open elk onderdeel van het dashboard, alle applicaties en handige links in CORE, en de voorraadcheck bij een nummer. Je kunt me vragen naar orders van vandaag, morgen of deze week, wat er nog gepickt moet worden, ophalingen, contracten en klanten in huur, de factuurrun, ontbrekende PO-nummers, de vloot en wat er beschikbaar is, wat de werkplaats moet nakijken, wanneer de data is bijgewerkt, en het telefoonnummer van een collega.',
                'I can open any part of the dashboard, every CORE application and useful link, and the stock check for a number. Ask me about orders for today, tomorrow or this week, what still needs picking, collections, contracts and customers on hire, the invoice run, missing PO numbers, the fleet and what is available, what the workshop needs to check, when the data was updated, or a colleague\'s phone number.'));
            if (/\b(hoe laat|tijd|what time)\b/.test(z)) return spreek(t('Het is ', 'It is ') + new Date().toLocaleTimeString(TAAL === 'en' ? 'en-GB' : 'nl-NL', { hour: '2-digit', minute: '2-digit' }) + '.');
            if (/\b(welke dag|datum|what day|date)\b/.test(z)) return spreek(t('Het is ', 'It is ') + new Date().toLocaleDateString(TAAL === 'en' ? 'en-GB' : 'nl-NL', { weekday: 'long', day: 'numeric', month: 'long' }) + '.');

            // Vragen gaan METEEN naar het brein (Claude Haiku); alleen opdrachten ("open …") handelt Nova hieronder zelf af
            if (BREIN && VRAAG.test(z) && !(OPEN.test(z) && !VRAAG.test(z))) { const a = await denk(zin); if (a !== null) return a; }

            // Nummer genoemd → voorraadcheck (contract of project)
            if (nr && DASH) { open(`${DASH}/voorraad/${nr}`, 'voorraadcheck'); return spreek(t(`De voorraadcheck voor ${nr.split('').join(' ')} staat open.`, `The stock check for ${nr.split('').join(' ')} is open.`)); }

            // Applicatie of handige link openen
            if (OPEN.test(z) || /\b(app|applicatie|tool|calculator)\b/.test(z)) {
                const doel = appOfLink(z);
                if (doel) { open(doel.url, doel.naam); return spreek(t(`${doel.naam} staat open.`, `${doel.naam} is open.`)); }
            }

            // Collega opzoeken (telefoon / mail)
            const contact = z.match(/(?:nummer|telefoon(?:nummer)?|mobiel|mailadres|mail|email|e mail|contact(?:gegevens)?|phone(?: number)?|number|email address)\s+(?:van|of|from|voor)\s+(.+)$/) || z.match(/^(?:bel|wie is|call|who is)\s+(.+)$/);
            if (contact) {
                const naam = contact[1].trim(), r = await zoek('medewerker', naam);
                if (!r.length) return spreek(t(`Ik kan geen collega ${naam} vinden.`, `I can't find a colleague called ${naam}.`));
                const m = r[0], wat = [m.function, m.depot].filter(Boolean).join(', ');
                if (/mail/.test(z)) return spreek(m.email ? t(`Het mailadres van ${m.name} is ${m.email}.`, `${m.name}'s email address is ${m.email}.`) : t(`Van ${m.name} heb ik geen mailadres.`, `I don't have an email address for ${m.name}.`));
                return spreek(m.phone ? t(`${m.name}${wat ? ', ' + wat : ''}. Telefoon: ${cijfersUit(m.phone)}.`, `${m.name}${wat ? ', ' + wat : ''}. Phone: ${cijfersUit(m.phone)}.`) : t(`Van ${m.name} heb ik geen telefoonnummer.`, `I don't have a phone number for ${m.name}.`));
            }

            // Werkplaats
            if (/(werkplaatsbord|workshop board)/.test(z) || (OPEN.test(z) && /(werkplaats|workshop)/.test(z) && !VRAAG.test(z))) { open(`${DASH}/werkplaats`, 'het werkplaatsbord'); return spreek(t('Het werkplaatsbord staat open.', 'The workshop board is open.')); }
            if (/(mijn werk|my work)/.test(z)) { open(`${DASH}/werkplaats/mijn`, 'mijn werk'); return spreek(t('Hier is het werk van vandaag.', "Here is today's work.")); }
            if (/(werkplaats|nakijk|na te kijken|keuren|workshop|to check|inspect)/.test(z)) {
                const x = await f(), n = x.werkplaats_7d ?? 0;
                return spreek(n ? t(`De werkplaats moet de komende zeven dagen nog ${n} ${mv(n, 'machine', 'machines')} nakijken, voor ${x.werkplaats_contracten} ${mv(x.werkplaats_contracten, 'contract', 'contracten')}.`, `The workshop needs to check ${n} ${mv(n, 'machine', 'machines')} for ${x.werkplaats_contracten} ${mv(x.werkplaats_contracten, 'contract', 'contracts')} over the next seven days.`)
                    : t('De werkplaats hoeft de komende zeven dagen niets na te kijken voor de orders.', 'The workshop has nothing to check for orders in the next seven days.'));
            }

            // Pickstand
            if (/(pick|gepickt|klaarzet|klaargezet|klaar staan|ready)/.test(z) && !OPEN.test(z)) {
                const x = await f(), open_ = Math.max(0, (x.vandaag ?? 0) - (x.vandaag_volledig ?? 0));
                return spreek(t(`Van de ${x.vandaag ?? 0} orders van vandaag ${mv(x.vandaag_volledig ?? 0, 'is', 'zijn')} er ${x.vandaag_volledig ?? 0} volledig gepickt. Nog ${open_} te doen.`, `Of today's ${x.vandaag ?? 0} orders, ${x.vandaag_volledig ?? 0} ${mv(x.vandaag_volledig ?? 0, 'is', 'are')} fully picked. ${open_} still to do.`));
            }

            // Orders / leveringen
            if (/(order|ordes|lever|bezorg|uitlever|deliver|shipment)/.test(z) && !/\b(po|referentie|reference|scanner)\b/.test(z) && !(OPEN.test(z) && /(planning|planbord)/.test(z))) {
                const x = await f();
                if (MORGEN.test(z)) return spreek(t(`Morgen ${x.morgen === 1 ? 'staat er één order' : 'staan er ' + (x.morgen ?? 0) + ' orders'} gepland.`, `${x.morgen ?? 0} ${mv(x.morgen ?? 0, 'order is', 'orders are')} planned for tomorrow.`));
                if (WEEK.test(z)) return spreek(t(`De komende zeven dagen staan er ${x.week_orders ?? 0} orders gepland.`, `${x.week_orders ?? 0} orders are planned for the next seven days.`));
                return spreek(t(`Vandaag ${x.vandaag === 1 ? 'staat er één order' : 'staan er ' + (x.vandaag ?? 0) + ' orders'} om te leveren. ${x.vandaag_volledig ?? 0} ${mv(x.vandaag_volledig ?? 0, 'is', 'zijn')} volledig gepickt en ${x.geleverd ?? 0} ${mv(x.geleverd ?? 0, 'is', 'zijn')} al geleverd.`,
                    `${x.vandaag ?? 0} ${mv(x.vandaag ?? 0, 'order is', 'orders are')} due for delivery today. ${x.vandaag_volledig ?? 0} fully picked and ${x.geleverd ?? 0} already delivered.`));
            }

            // Ophalen
            if (/(ophaal|ophalen|opgehaald|op te halen|haal|retour|afgemeld|collect|pick up|pickup|return)/.test(z)) {
                if (OPEN.test(z) && !VRAAG.test(z)) { open(`${DASH}/in-huur/ophalen`, 'de ophaallijst'); return spreek(t('De ophaallijst staat open.', 'The collection list is open.')); }
                const x = await f();
                return spreek(t(`Er ${x.ophalen === 1 ? 'staat één ophaling' : 'staan ' + (x.ophalen ?? 0) + ' ophalingen'} open${x.ophalen_te_laat ? ', waarvan ' + x.ophalen_te_laat + ' te laat' : ''}.`, `${x.ophalen ?? 0} ${mv(x.ophalen ?? 0, 'collection is', 'collections are')} open${x.ophalen_te_laat ? ', ' + x.ophalen_te_laat + ' of them late' : ''}.`));
            }

            // Factuurrun / PO / scanner
            if (/(factuurrun|niet gefactureerd|gefactureerd|invoice run|not invoiced)/.test(z)) {
                if (OPEN.test(z) && !VRAAG.test(z)) { open(`${DASH}/factuurrun`, 'de factuurrun'); return spreek(t('De factuurrun staat open.', 'The invoice run is open.')); }
                const x = await f();
                return spreek(t(`${x.factuurrun ?? 0} contracten vallen uit de factuurrun, waarvan ${x.factuurrun_zonder_reden ?? 0} zonder reden.`, `${x.factuurrun ?? 0} contracts are outside the invoice run, ${x.factuurrun_zonder_reden ?? 0} of them without a reason.`));
            }
            if (/\b(po|po nummer|referentie|reference|klantreferentie)\b/.test(z)) {
                if (OPEN.test(z) && !VRAAG.test(z)) { open(`${DASH}/referenties`, 'PO-bewaking'); return spreek(t('PO-bewaking staat open.', 'PO monitoring is open.')); }
                const x = await f(); return spreek(t(`Bij ${x.referentie_ontbreekt ?? 0} orders deze week ontbreekt een klantreferentie of PO-nummer.`, `${x.referentie_ontbreekt ?? 0} orders this week are missing a customer reference or PO number.`));
            }
            if (/(scanner|niet op de scanner)/.test(z)) { const x = await f(); return spreek(t(`${x.niet_op_scanner ?? 0} orders staan nog niet op de scanner.`, `${x.niet_op_scanner ?? 0} orders are not on the scanner yet.`)); }

            // Contracten / klanten in huur
            if (/(contract)/.test(z) && !OPEN.test(z)) { const x = await f(); return spreek(t(`Er staan ${x.in_huur_contracten ?? 0} contracten in huur, bij ${x.in_huur_klanten ?? 0} klanten. ${x.factuurrun ?? 0} vallen uit de factuurrun.`, `${x.in_huur_contracten ?? 0} contracts are on hire with ${x.in_huur_klanten ?? 0} customers. ${x.factuurrun ?? 0} are outside the invoice run.`)); }
            if (/(klant|customer)/.test(z) && VRAAG.test(z) && /(hoeveel|aantal|how many)/.test(z)) { const x = await f(); return spreek(t(`${x.in_huur_klanten ?? 0} klanten hebben materieel in huur.`, `${x.in_huur_klanten ?? 0} customers have equipment on hire.`)); }

            // Data actueel?
            if (/(upload|bijgewerkt|actueel|ververst|vernieuwd|updated|up to date|refreshed)/.test(z)) {
                const x = await f(), u = x.uploads || {};
                const sleutel = Object.keys(u).find(k => z.includes(k) || z.includes(norm(u[k].label || '')));
                if (sleutel) return spreek(t(`${u[sleutel].label} is ${geleden(u[sleutel].moment)} bijgewerkt.`, `${u[sleutel].label} was updated ${geleden(u[sleutel].moment)}.`));
                const oud = Object.values(u).filter(v => v.verouderd).map(v => v.label);
                return spreek(oud.length ? t(`Verouderd: ${oud.join(', ')}. De rest is actueel.`, `Out of date: ${oud.join(', ')}. Everything else is current.`) : t('Alle data is actueel.', 'All data is up to date.'));
            }

            // Advies- en combinatievragen: meteen naar het brein (als dat is ingesteld)
            if (BREIN && ADVIES.test(z) && !OPEN.test(z)) { const a = await denk(zin); if (a !== null) return a; }

            // Vloot / materieel beschikbaar
            if (/(vloot|bezetting|machines|materieel|beschikbaar|op voorraad|vrij|in onderhoud|in reparatie|fleet|occupancy|available|in stock|equipment)/.test(z) && !(OPEN.test(z) && !VRAAG.test(z))) {
                const item = z.replace(/\b(hoeveel|hoe veel|aantal|zijn er|is er|hebben we|staan er|nog|er|op voorraad|beschikbaar|vrij|in|het|depot|de|een|van|onze|we|hebben|wij|staat|staan|is|zijn|how many|are|there|do|have|available|in stock|free|the|of|our|we|what|wat|welke|hoe|druk|vloot|fleet|bezetting|occupancy|machines|materieel|equipment|onderhoud|reparatie|maintenance|repair|nova)\b/g, ' ').replace(/\s+/g, ' ').trim();
                if (item.length >= 3) {
                    for (const q of [...new Set([item, item.replace(/(en|s)$/, ''), item.replace(/en$/, '').replace(/([aeiou])([^aeiou])$/, '$1$1$2'), item.replace(/n$/, '')])]) {
                        const r = await zoek('vloot', q);
                        if (r.length) { const m = r[0]; return spreek(t(`${m.omschrijving}: ${m.beschikbaar} beschikbaar, ${m.verhuurd} verhuurd, ${m.onderhoud} in onderhoud${m.reparatie ? ' en ' + m.reparatie + ' in reparatie' : ''}.${r.length > 1 ? ' Er zijn nog meer soorten met die naam.' : ''}`, `${m.omschrijving}: ${m.beschikbaar} available, ${m.verhuurd} on hire, ${m.onderhoud} in maintenance${m.reparatie ? ' and ' + m.reparatie + ' in repair' : ''}.${r.length > 1 ? ' There are more types with that name.' : ''}`)); }
                    }
                    { const a = await denk(zin); if (a !== null) return a; }
                    return spreek(t(`Ik vind geen materieel dat ${item} heet in de vloot.`, `I can't find equipment called ${item} in the fleet.`));
                }
                const x = await f(), v = x.vloot || {};
                if (/(onderhoud|maintenance)/.test(z)) return spreek(t(`${v.onderhoud ?? 0} machines staan in onderhoud.`, `${v.onderhoud ?? 0} machines are in maintenance.`));
                if (/(reparatie|repair)/.test(z)) return spreek(t(`${v.reparatie ?? 0} machines staan in reparatie.`, `${v.reparatie ?? 0} machines are in repair.`));
                return spreek(t(`De vloot in het depot telt ${v.totaal ?? 0} machines. ${v.verhuurd ?? 0} verhuurd, dat is ${v.bezetting ?? 0} procent bezetting. ${v.beschikbaar ?? 0} beschikbaar, ${v.onderhoud ?? 0} in onderhoud.`, `The depot fleet has ${v.totaal ?? 0} machines. ${v.verhuurd ?? 0} on hire, which is ${v.bezetting ?? 0} percent occupancy. ${v.beschikbaar ?? 0} available, ${v.onderhoud ?? 0} in maintenance.`));
            }

            // Klant zoeken
            const klant = z.match(/(?:zoek|vind|find|search for|look up)\s+(?:de |een |naar |for )?(?:klant |customer )?(.+)$/) || z.match(/(?:klant|customer)\s+(.+)$/);
            if (klant) {
                const q = klant[1].trim(), r = await zoek('klant', q);
                if (r.length) { open(r[0].url, r[0].naam); return spreek(t(`${r[0].naam}${r[0].plaats ? ' in ' + r[0].plaats : ''} staat open.`, `${r[0].naam}${r[0].plaats ? ' in ' + r[0].plaats : ''} is open.`)); }
                open(`${CORE}/admin/klanten?q=${encodeURIComponent(q)}`, 'klanten'); return spreek(t(`Ik zoek naar ${q}.`, `Searching for ${q}.`));
            }

            // Onderdeel openen bij naam
            if (DASH) {
                const EXTRA = [['planbord', '/planbord', 'Planbord'], ['planning', '/planning', 'Planning'], ['stockplanner', '/voorraad/planner', 'Stockplanner'], ['tekort', '/voorraad/planner', 'Stockplanner'], ['trend', '/vloot/trend', 'Vloottrend'], ['in huur', '/in-huur', 'In huur'], ['on hire', '/in-huur', 'In huur'], ['avi', '/in-huur/avi', 'AVI'], ['weekhuur', '/in-huur/avi', 'AVI'], ['team', '/team', 'Acties per persoon'], ['acties', '/team', 'Acties per persoon'], ['management', '/overzicht', 'Managementoverzicht'], ['cijfers', '/overzicht', 'Managementoverzicht'], ['voorraadcheck', '/voorraad', 'Voorraadcheck'], ['stock check', '/voorraad', 'Voorraadcheck'], ['vloot', '/vloot', 'Vlootmeters'], ['fleet', '/vloot', 'Vlootmeters'], ['planning', '/planning', 'Planning'], ['dashboard', '/', 'Dashboard'], ['startscherm', '/', 'Dashboard']];
                const hit = ONDERDELEN.slice().sort((a, b) => b.label.length - a.label.length).find(o => z.includes(norm(o.label))) || (EXTRA.find(([w]) => z.includes(w)) ? (([w, pad, label]) => ({ pad, label }))(EXTRA.find(([w]) => z.includes(w))) : null);
                if (hit) { open(DASH + hit.pad, hit.label); return spreek(t(`${hit.label} staat open.`, `${hit.label} is open.`)); }
            }
            if (/(core|startpagina|launcher|home)/.test(z) && OPEN.test(z)) { window.location.href = CORE + '/launcher'; return; }

            { const a = await denk(zin); if (a !== null) return a; }
            return spreek(t(`Ik hoorde: ${zin}. Dat kan ik nog niet. Vraag me bijvoorbeeld hoeveel orders er vandaag zijn, of wat ik kan.`, `I heard: ${zin}. I can't do that yet. Ask me, for example, how many orders there are today, or what I can do.`));
        } catch (e) { return spreek(t('Dat lukte niet. Probeer het zo nog eens.', "That didn't work. Please try again in a moment.")); }
    }

    // ---------- Bediening ----------
    function zetGesprek(aan) {
        gesprek = aan;
        $('novaGesprek').classList.toggle('aan', aan); $('novaGesprek').setAttribute('aria-pressed', aan ? 'true' : 'false'); if (!INGEBED) $('novaGesprek').textContent = aan ? t('Gesprek uit', 'Conversation off') : t('Gesprek aan', 'Conversation on');
        knop?.classList.toggle('actief', aan);
        if (aan) { startLuisteren(); } else { stopLuisteren(); zetModus('rust'); }
    }
    knop?.addEventListener('click', () => {
        paneel.hidden = !paneel.hidden; audio();
        if (!paneel.hidden) maat();
    });
    $('novaSluit')?.addEventListener('click', () => { paneel.hidden = true; });
    function zetTaal(nieuw) {
        TAAL = nieuw; try { localStorage.setItem('nova_taal', TAAL); } catch (e) {}
        $('novaTaal').textContent = TAAL.toUpperCase();
        if ($('novaPraat')) $('novaPraat').lastChild.textContent = t('Praat', 'Talk');
        if (!gesprek && !INGEBED) $('novaGesprek').textContent = t('Gesprek aan', 'Conversation on');
        if ($('novaInvoer')) $('novaInvoer').placeholder = t('Of typ: hoeveel orders vandaag?', 'Or type: how many orders today?');
        const lopend = luistertNu; stopLuisteren(); herk = null; if (lopend && gesprek) setTimeout(() => startLuisteren(true), 300);
    }
    // ---------- Briefing: eerste bezoek van de dag op de startpagina (alleen als aangezet in Beheer → Stemassistent, Wim 28-12-2026) ----------
    (async () => {
        if (!INGEBED || !@json(\App\Models\CoreInstelling::waarde('nova_dagstart', '0') === '1')) return;
        const vandaag = new Date().toISOString().slice(0, 10);
        try { if (localStorage.getItem('nova_briefing') === vandaag) return; } catch (e) {}
        let tekst = null, delen = null;
        try { const r = await fetch(BRIEFING_URL, { headers: { Accept: 'application/json' } }); const j = r.ok ? await r.json() : {}; tekst = j.tekst || null; delen = j.delen || null; } catch (e) {}
        if (!tekst) return;
        try { localStorage.setItem('nova_briefing', vandaag); } catch (e) {}
        toonZin('nova', tekst);
        const speel = () => { audio(); spreek(delen && delen.length ? delen : tekst); };
        // Chrome speelt pas geluid na een klik of toets: lukt het niet meteen, dan bij je eerste klik op de pagina
        const proef = new (window.AudioContext || window.webkitAudioContext)();
        const mag = proef.state === 'running'; proef.close();
        if (mag) { speel(); return; }
        $('novaVoet').textContent = t('Klik ergens op de pagina om de ochtendbriefing te horen.', 'Click anywhere on the page to hear the briefing.');
        const een = () => { document.removeEventListener('pointerdown', een, true); document.removeEventListener('keydown', een, true); speel(); };
        document.addEventListener('pointerdown', een, true); document.addEventListener('keydown', een, true);
    })();

    $('novaTaal').addEventListener('click', () => { zetTaal(TAAL === 'nl' ? 'en' : 'nl'); if (!INGEBED) spreek(t('Ik spreek nu Nederlands.', 'I will speak English now.')); });
    zetTaal(TAAL);
    window.novaTest = (tekst, stem, effect) => { audio(); return spreek(tekst, { stem, effect }); };
    if ($('novaSys')) setInterval(() => { $('novaSys').textContent = 'CORE · online · ' + new Date().toLocaleTimeString('nl-NL', { hour: '2-digit', minute: '2-digit' }); }, 20000);
    $('novaPraat')?.addEventListener('click', () => {
        audio();
        if (modus === 'luistert' && !gesprek) { stopLuisteren(); zetModus('rust'); return; }
        if (bron) try { bron.stop(); } catch (e) {}
        eenmalig = true; startLuisteren();
    });
    $('novaGesprek').addEventListener('click', () => { audio(); zetGesprek(!gesprek); if (gesprek && !INGEBED) spreek(t(`${NAAM} luistert. Begin je zin met ${NAAM}.`, `${NAAM} is listening. Start your sentence with ${NAAM}.`)); });
    $('novaInvoer')?.addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.value.trim()) { audio(); const z = e.target.value.trim().replace(new RegExp('^' + NAAM + '[,.!]?\\s*', 'i'), ''); e.target.value = ''; toonZin('jij', z); voerUit(z); } });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !paneel.hidden) { if (bron) try { bron.stop(); } catch (x) {} if (gesprek) zetGesprek(false); } });
})();
</script>
@endpush
