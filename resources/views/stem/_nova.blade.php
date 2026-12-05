{{-- Stemassistent Nova (Wim 06-12-2026), fase 1. Vars: $novaNaam, $dashUrl. Alleen voor beheerders ingevoegd. --}}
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
    .nova-typ { display: flex; gap: 6px; padding: 0 16px 12px; }
    .nova-typ input { flex: 1; min-width: 0; background: #171c24; border: 1px solid rgba(148,163,184,.2); color: #eef2f6; border-radius: 12px; padding: 8px 10px; font: inherit; font-size: 14px; }
    @media (prefers-reduced-motion: reduce) { .nova-knop.actief { animation: none; } .nova-paneel { transition: none; } }
</style>
@endpush

<button type="button" class="nova-knop" id="novaKnop" aria-label="{{ $novaNaam }} openen" title="{{ $novaNaam }}: praat met CORE"></button>
<div class="nova-paneel" id="novaPaneel" hidden role="dialog" aria-label="Stemassistent {{ $novaNaam }}">
    <div class="nova-kop">
        <span class="naam">{{ strtoupper($novaNaam) }}</span>
        <span class="status"><span class="stip" id="novaStip"></span><span id="novaStatus">Klaar</span></span>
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

@push('scripts')
<script>
(function () {
    const NAAM = @json($novaNaam), DASH = @json(rtrim((string) $dashUrl, '/')), CORE = @json(url('/'));
    const SPREEK_URL = @json(route('stem.spreek')), FEITEN_URL = @json(route('stem.feiten'));
    // Alle dashboardonderdelen bij naam te openen ("open dashboard", "ga naar planbord", "toon AVI")
    const ONDERDELEN = @json(collect(\App\Support\DashboardTegels::catalogus())->map(fn ($t) => ['label' => $t[0], 'pad' => $t[2]])->values());
    const CSRF = document.querySelector('meta[name=csrf-token]')?.content || '';
    const $ = (id) => document.getElementById(id);
    const stil = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const knop = $('novaKnop'), paneel = $('novaPaneel');
    let modus = 'rust', gesprek = false, scherm = null, opvolgTot = 0;

    // ---------- Bol ----------
    const doek = $('novaBol'), ctx = doek.getContext('2d');
    let energie = 0, niveau = 0, t0 = performance.now();
    function maat() { const r = doek.getBoundingClientRect(), d = Math.min(2, devicePixelRatio || 1); doek.width = Math.max(1, r.width * d); doek.height = Math.max(1, r.height * d); }
    new ResizeObserver(maat).observe(doek);
    function teken(nu) {
        if (!paneel.hidden) {
            const w = doek.width, h = doek.height, cx = w / 2, cy = h / 2, basis = Math.min(w, h) * 0.24, t = (nu - t0) / 1000;
            const doel = modus === 'spreekt' ? 0.25 + niveau * 1.6 : modus === 'luistert' ? 0.22 + 0.1 * Math.sin(t * 2.4) : 0.07 + 0.04 * Math.sin(t * 1.1);
            energie += (Math.min(1.2, doel) - energie) * 0.18;
            const k = modus === 'luistert' ? '90,200,250' : '255,106,19';
            ctx.clearRect(0, 0, w, h);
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
        requestAnimationFrame(teken);
    }
    requestAnimationFrame(teken);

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
    function audio() {
        if (ac) return ac;
        ac = new (window.AudioContext || window.webkitAudioContext)();
        const uit = ac.createGain(); uit.gain.value = 1; uit.connect(ac.destination);
        analyser = ac.createAnalyser(); analyser.fftSize = 512; uit.connect(analyser);
        const glans = ac.createBiquadFilter(); glans.type = 'peaking'; glans.frequency.value = 3200; glans.Q.value = 1.1; glans.gain.value = 3.5;
        const droog = ac.createGain(); droog.gain.value = 0.9; glans.connect(droog); droog.connect(uit);
        // dubbel randje (korte gemoduleerde vertraging)
        const vert = ac.createDelay(0.05); vert.delayTime.value = 0.011; const vg = ac.createGain(); vg.gain.value = 0.22;
        const lfo = ac.createOscillator(), diep = ac.createGain(); lfo.frequency.value = 0.3; diep.gain.value = 0.0018; lfo.connect(diep); diep.connect(vert.delayTime); lfo.start();
        glans.connect(vert); vert.connect(vg); vg.connect(uit);
        // korte "controlekamer"-galm
        const len = Math.floor(ac.sampleRate * 0.55), imp = ac.createBuffer(2, len, ac.sampleRate);
        for (let c = 0; c < 2; c++) { const d = imp.getChannelData(c); for (let i = 0; i < len; i++) d[i] = (Math.random() * 2 - 1) * Math.pow(1 - i / len, 3.2); }
        const galm = ac.createConvolver(); galm.buffer = imp; const gg = ac.createGain(); gg.gain.value = 0.14; glans.connect(galm); galm.connect(gg); gg.connect(uit);
        keten = glans;
        return ac;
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
    async function spreek(tekst) {
        toonZin('nova', tekst);
        stopLuisteren();
        zetModus('spreekt', 'Denkt na');
        try {
            const r = await fetch(SPREEK_URL, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF, 'Accept': 'audio/mpeg, application/json' }, body: JSON.stringify({ tekst }) });
            if (!r.ok) { const j = await r.json().catch(() => ({})); throw new Error(j.fout || ('Fout ' + r.status)); }
            const c = audio(); if (c.state === 'suspended') await c.resume();
            const buf = await c.decodeAudioData(await r.arrayBuffer());
            if (bron) try { bron.stop(); } catch (e) {}
            bron = c.createBufferSource(); bron.buffer = buf; bron.connect(keten);
            const data = new Uint8Array(analyser.frequencyBinCount);
            const meet = () => { if (modus !== 'spreekt') { niveau = 0; return; } analyser.getByteTimeDomainData(data); let s = 0; for (const x of data) s += Math.abs(x - 128); niveau = s / data.length / 40; requestAnimationFrame(meet); };
            zetModus('spreekt'); requestAnimationFrame(meet);
            await new Promise((klaar) => { bron.onended = klaar; bron.start(); });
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
    if (!SR) { $('novaPraat').disabled = true; $('novaGesprek').disabled = true; $('novaVoet').textContent = 'Praten werkt in Chrome of Edge. Je kunt hieronder ook typen.'; }
    function maakHerkenner() {
        const h = new SR(); h.lang = 'nl-NL'; h.interimResults = true; h.continuous = true; h.maxAlternatives = 1;
        h.onresult = (ev) => {
            let tussen = '', definitief = '';
            for (let i = ev.resultIndex; i < ev.results.length; i++) { const t = ev.results[i][0].transcript; ev.results[i].isFinal ? definitief += t : tussen += t; }
            if (tussen) toonZin('jij', tussen);
            if (definitief.trim()) verwerkSpraak(definitief.trim());
        };
        h.onend = () => { luistertNu = false; if (modus === 'luistert') zetModus('rust'); if (gesprek && modus !== 'spreekt') setTimeout(() => startLuisteren(true), 250); };
        h.onerror = (e) => {
            if (e.error === 'not-allowed' || e.error === 'service-not-allowed') { gesprek = false; $('novaGesprek').classList.remove('aan'); $('novaGesprek').textContent = 'Gesprek aan'; $('novaVoet').textContent = 'De microfoon is geweigerd. Sta hem toe via het slotje in de adresbalk, of typ je opdracht.'; }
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
        if (!opdracht) { spreek('Ja?'); return; }
        toonZin('jij', opdracht);
        if (!gesprek) stopLuisteren();
        voerUit(opdracht);
    }

    // ---------- Scherm openen in een tweede venster ----------
    function open(url, wat) {
        if (scherm && !scherm.closed) { try { scherm.location.href = url; scherm.focus(); } catch (e) { scherm = window.open(url, 'nova_scherm'); } }
        else scherm = window.open(url, 'nova_scherm');
        if (!scherm) { $('novaVoet').innerHTML = ''; const a = document.createElement('a'); a.href = url; a.target = 'nova_scherm'; a.rel = 'noopener'; a.textContent = 'Open ' + wat; $('novaVoet').append('Je browser hield het venster tegen. ', a); }
    }

    // Bij een klik alvast het tweede venster klaarzetten: na spraak (zonder klik) zou de browser een nieuw venster tegenhouden
    function zorgScherm() {
        if (scherm && !scherm.closed) return;
        scherm = window.open('', 'nova_scherm');
        if (scherm) { try { if (scherm.location.href === 'about:blank') { scherm.document.title = NAAM + ' · scherm'; scherm.document.body.innerHTML = '<p style="font:16px system-ui;color:#666;padding:32px">Hier opent ' + NAAM + ' de schermen. Zet dit venster op je tweede scherm.</p>'; } } catch (e) {} window.focus(); }
    }

    // ---------- Opdrachten ----------
    let feiten = null;
    async function haalFeiten() { if (feiten) return feiten; const r = await fetch(FEITEN_URL, { headers: { Accept: 'application/json' } }); feiten = r.ok ? await r.json() : {}; setTimeout(() => feiten = null, 300000); return feiten; }
    const meervoud = (n, een, veel) => n === 1 ? een : veel;
    async function voerUit(zin) {
        $('novaVoet').textContent = 'Gehoord: "' + zin + '"';
        const z = zin.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''), cijfers = z.replace(/(\d)[\s.,\-]+(?=\d)/g, '$1'), nr = (cijfers.match(/\d{6,}/) || [])[0];
        try {
            if (/^(stop|slaap|ga slapen|gesprek uit|dat was (het|alles)|hou op)\b/.test(z)) { zetGesprek(false); return spreek('Begrepen. Ik luister niet meer.'); }
            if (nr && DASH) { open(`${DASH}/voorraad/${nr}`, 'voorraadcheck'); return spreek(`Natuurlijk. De voorraadcheck voor ${nr.split('').join(' ')} staat open.`); }
            if (/werkplaatsbord|werkplaats.*(bord|scherm|open|toon|laat)|(open|toon).*werkplaats/.test(z) && DASH) { open(`${DASH}/werkplaats`, 'het werkplaatsbord'); return spreek('Het werkplaatsbord staat open.'); }
            if (/werkplaats|nakijk|na te kijken|onderhoud|repara|sleutel/.test(z)) { const f = await haalFeiten(); const n = f.werkplaats_7d ?? 0; return spreek(n ? `De werkplaats moet de komende zeven dagen nog ${n} ${meervoud(n, 'machine', 'machines')} nakijken, verdeeld over ${f.werkplaats_contracten} ${meervoud(f.werkplaats_contracten, 'contract', 'contracten')}.` : 'De werkplaats hoeft de komende zeven dagen niets na te kijken voor de orders. Alles is direct te picken.'); }
            if (/mijn werk/.test(z) && DASH) { open(`${DASH}/werkplaats/mijn`, 'mijn werk'); return spreek('Hier is het werk van vandaag.'); }
            if (/(hoeveel|aantal|wat|welke).*(order|ordes|lever|levering|weg|uitlever)|orders? (van )?(vandaag|morgen)|(vandaag|morgen).*(order|lever|weg)/.test(z)) { const f = await haalFeiten(); if (/morgen/.test(z)) return spreek(`Morgen ${f.morgen === 1 ? 'staat er één order' : 'staan er ' + (f.morgen ?? 0) + ' orders'} gepland.`); return spreek(`Vandaag ${f.vandaag === 1 ? 'staat er één order' : 'staan er ' + (f.vandaag ?? 0) + ' orders'} om te leveren. ${f.vandaag_volledig ?? 0} daarvan ${meervoud(f.vandaag_volledig ?? 0, 'is', 'zijn')} volledig gepickt en ${f.geleverd ?? 0} ${meervoud(f.geleverd ?? 0, 'is', 'zijn')} al geleverd.`); }
            if (/ophaal|ophalen|op te halen|retour|afgemeld/.test(z)) { if (/open|toon|laat/.test(z) && DASH) { open(`${DASH}/in-huur/ophalen`, 'de ophaallijst'); return spreek('De ophaallijst staat open.'); } const f = await haalFeiten(); return spreek(`Er ${f.ophalen === 1 ? 'staat één ophaling' : 'staan ' + (f.ophalen ?? 0) + ' ophalingen'} open${f.ophalen_te_laat ? ', waarvan ' + f.ophalen_te_laat + ' te laat' : ''}.`); }
            if (/planning|planbord|plannen/.test(z) && DASH) { open(`${DASH}/${/planbord/.test(z) ? 'planbord' : 'planning'}`, 'de planning'); return spreek(/planbord/.test(z) ? 'Het planbord staat open.' : /morgen/.test(z) ? 'De planning staat open. Kies bovenaan morgen.' : 'De planning staat open.'); }
            if (/vloot/.test(z) && DASH) { open(`${DASH}/vloot${/trend/.test(z) ? '/trend' : ''}`, 'de vloot'); return spreek(/trend/.test(z) ? 'De vloottrend staat open.' : 'De vlootmeters staan open.'); }
            if (/stockplanner|tekort/.test(z) && DASH) { open(`${DASH}/voorraad/planner`, 'de stockplanner'); return spreek('De stockplanner staat open.'); }
            if (/in huur/.test(z) && /(open|toon|laat|ga naar)/.test(z) && DASH) { open(`${DASH}/in-huur`, 'in huur'); return spreek('Het overzicht van alles in huur staat open.'); }
            if (/zoek|klant|vind/.test(z)) { const q = zin.replace(/.*?(zoek( naar)?|vind)\s*/i, '').replace(/^(de |een )?klant\s*/i, '').trim(); if (q) { open(`${CORE}/admin/klanten?q=${encodeURIComponent(q)}`, 'de klanten'); return spreek(`Ik zoek naar ${q}.`); } }
            if (/contract/.test(z) && /(hoeveel|aantal|hoe veel)/.test(z)) { const f = await haalFeiten(); if (/factuur|gefactureerd/.test(z)) return spreek(`${f.factuurrun ?? 0} contracten vallen uit de factuurrun, waarvan ${f.factuurrun_zonder_reden ?? 0} zonder reden.`); return spreek(`Er staan ${f.in_huur_contracten ?? 0} contracten in huur, bij ${f.in_huur_klanten ?? 0} klanten. ${f.factuurrun ?? 0} daarvan vallen uit de factuurrun.`); }
            if (/klant/.test(z) && /(hoeveel|aantal)/.test(z)) { const f = await haalFeiten(); return spreek(`Er hebben ${f.in_huur_klanten ?? 0} klanten materieel in huur.`); }
            if (/factuurrun|niet gefactureerd/.test(z)) { if (/open|toon|laat|ga naar/.test(z) && DASH) { open(`${DASH}/factuurrun`, 'de factuurrun'); return spreek('De factuurrun staat open.'); } const f = await haalFeiten(); return spreek(`${f.factuurrun ?? 0} contracten vallen uit de factuurrun, waarvan ${f.factuurrun_zonder_reden ?? 0} zonder reden.`); }
            if (/(open|toon|laat|ga naar|start|naar)/.test(z) && DASH) {
                if (/dashboard|startscherm|mijn start/.test(z) && !/werkplaats/.test(z)) { open(`${DASH}/`, 'het dashboard'); return spreek('Het dashboard staat open.'); }
                const hit = ONDERDELEN.slice().sort((a, b) => b.label.length - a.label.length).find(o => z.includes(o.label.toLowerCase()) || o.label.toLowerCase().split(' ').filter(w => w.length > 3).every(w => z.includes(w)));
                if (hit) { open(DASH + hit.pad, hit.label); return spreek(`${hit.label} staat open.`); }
                if (/core|startpagina|launcher/.test(z)) { window.location.href = CORE + '/launcher'; return; }
            }
            if (/hoe laat|tijd/.test(z)) return spreek('Het is ' + new Date().toLocaleTimeString('nl-NL', { hour: '2-digit', minute: '2-digit' }) + '.');
            if (/^(hallo|hoi|hey|hee|goedemorgen|goedemiddag|goedenavond|goeiemorgen)\b/.test(z)) return spreek('Goedendag, Wim. Waarmee kan ik helpen?');
            if (/wat kun je|help/.test(z)) return spreek('Ik open elk onderdeel van het dashboard bij naam, zoals de planning, de voorraadcheck met een nummer, het werkplaatsbord of de factuurrun. En ik vertel hoeveel orders er vandaag en morgen weg moeten, hoeveel contracten er in huur staan, wat er opgehaald moet worden en wat de werkplaats moet nakijken.');
            return spreek('Ik hoorde: ' + zin + '. Dat ken ik nog niet. Zeg bijvoorbeeld: hoeveel orders vandaag, of open voorraadcheck gevolgd door het nummer.');
        } catch (e) { return spreek('Dat lukte niet. Probeer het zo nog eens.'); }
    }

    // ---------- Bediening ----------
    function zetGesprek(aan) {
        gesprek = aan;
        $('novaGesprek').classList.toggle('aan', aan); $('novaGesprek').textContent = aan ? 'Gesprek uit' : 'Gesprek aan';
        knop.classList.toggle('actief', aan);
        if (aan) { startLuisteren(); } else { stopLuisteren(); zetModus('rust'); }
    }
    knop.addEventListener('click', () => {
        paneel.hidden = !paneel.hidden; audio();
        if (!paneel.hidden) maat();
    });
    $('novaSluit').addEventListener('click', () => { paneel.hidden = true; });
    $('novaPraat').addEventListener('click', () => {
        audio(); zorgScherm();
        if (modus === 'luistert' && !gesprek) { stopLuisteren(); zetModus('rust'); return; }
        if (bron) try { bron.stop(); } catch (e) {}
        eenmalig = true; startLuisteren();
    });
    $('novaGesprek').addEventListener('click', () => { audio(); if (!gesprek) zorgScherm(); zetGesprek(!gesprek); if (gesprek) spreek(`${NAAM} luistert. Begin je zin met ${NAAM}.`); });
    $('novaInvoer').addEventListener('keydown', (e) => { if (e.key === 'Enter' && e.target.value.trim()) { audio(); const z = e.target.value.trim().replace(new RegExp('^' + NAAM + '[,.!]?\\s*', 'i'), ''); e.target.value = ''; toonZin('jij', z); voerUit(z); } });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !paneel.hidden) { if (bron) try { bron.stop(); } catch (x) {} if (gesprek) zetGesprek(false); } });
})();
</script>
@endpush
