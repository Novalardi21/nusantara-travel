@props(['target', 'token'])

<div data-captcha-slider data-captcha-target="{{ $target }}" style="display:grid;gap:8px;color:#cbd5e1">
    <section style="padding:14px;border:1px solid #29374d;border-radius:18px;background:#111c2f">
        <header style="display:flex;align-items:center;gap:10px;margin-bottom:12px">
            <svg aria-hidden="true" viewBox="0 0 24 24" width="26" height="26" style="flex:none;color:#39b8fd"><path fill="currentColor" d="M12 2 4 5v6c0 5.2 3.4 9.3 8 11 4.6-1.7 8-5.8 8-11V5l-8-3Zm0 4 4 1.5V11c0 3.1-1.7 5.8-4 7-2.3-1.2-4-3.9-4-7V7.5L12 6Z"/></svg>
            <div style="flex:1;min-width:0">
                <p style="margin:0;color:#89ceff;font-size:13px;font-weight:700">Verifikasi Keamanan</p>
                <p style="margin:3px 0 0;font-size:11px;color:#aab6c8">Geser puzzle untuk melanjutkan</p>
            </div>
            <button type="button" data-captcha-reset aria-label="Ulangi puzzle" style="display:grid;place-items:center;width:32px;height:32px;border:0;border-radius:50%;background:transparent;color:#aab6c8">
                <svg aria-hidden="true" viewBox="0 0 24 24" width="19" height="19" fill="currentColor"><path d="M17.65 6.35A7.95 7.95 0 0 0 12 4a8 8 0 1 0 7.93 9h-2.02A6 6 0 1 1 12 6c1.66 0 3.14.69 4.22 1.78L13 11h7V4l-2.35 2.35Z"/></svg>
            </button>
        </header>

        <div data-captcha-board style="position:relative;height:110px;overflow:hidden;border-radius:12px;background-color:#00557a;background-image:radial-gradient(circle at 22% 48%,rgba(137,206,255,.14) 0 38px,transparent 39px),radial-gradient(circle at 84% 50%,rgba(137,206,255,.14) 0 40px,transparent 41px),linear-gradient(rgba(201,230,255,.1) 1px,transparent 1px),linear-gradient(90deg,rgba(201,230,255,.1) 1px,transparent 1px);background-size:auto,auto,16px 16px,16px 16px">
            <svg data-captcha-hole aria-hidden="true" viewBox="0 0 40 40" width="40" height="40" style="position:absolute;top:50%;left:0;transform:translateY(-50%);filter:drop-shadow(0 1px 2px #062e29)">
                <path d="M4 4h11a5 5 0 1 1 10 0h11v11a5 5 0 1 0 0 10v11H25a5 5 0 1 0-10 0H4V25a5 5 0 1 0 0-10V4Z" fill="rgba(0,30,47,.62)" stroke="rgba(211,228,254,.9)" stroke-width="2" stroke-dasharray="3 2" stroke-linejoin="round"/>
            </svg>
            <svg data-captcha-piece aria-hidden="true" viewBox="0 0 40 40" width="40" height="40" style="position:absolute;top:50%;left:0;transform:translateY(-50%);filter:drop-shadow(0 3px 4px rgba(0,0,0,.4))">
                <path d="M4 4h11a5 5 0 1 1 10 0h11v11a5 5 0 1 0 0 10v11H25a5 5 0 1 0-10 0H4V25a5 5 0 1 0 0-10V4Z" fill="#39b8fd" stroke="#e5f6ff" stroke-width="2" stroke-linejoin="round"/>
                <path d="M15 17h3v-3h4v3h3v4h-3v3h-4v-3h-3z" fill="#eafffb"/>
            </svg>
        </div>

        <p style="margin:10px 0 7px;text-align:center;font-size:11px;font-weight:600;color:#cbd5e1">Geser tombol ke kanan untuk mencocokkan puzzle</p>
        <div data-captcha-track style="position:relative;height:40px;overflow:hidden;border:1px solid #35445c;border-radius:999px;background:#0e192c">
            <div data-captcha-thumb aria-hidden="true" style="position:absolute;top:1px;left:1px;z-index:2;display:grid;place-items:center;width:38px;height:36px;border-radius:999px;background:#006591;color:white;pointer-events:none">
                <svg viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="m12 4-1.41 1.41L16.17 11H4v2h12.17l-5.58 5.59L12 20l8-8z"/></svg>
            </div>
            <input type="range" min="0" max="100" value="0" data-captcha-range aria-label="Geser puzzle ke kanan" style="position:absolute;inset:0;z-index:3;width:100%;height:100%;margin:0;opacity:.001;cursor:grab">
            <span data-captcha-hint aria-hidden="true" style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);white-space:nowrap;font-size:11px;font-weight:600;color:#8995a8;pointer-events:none">Geser panah ke kanan &gt;&gt;</span>
        </div>
        <p data-captcha-status aria-live="polite" style="margin:8px 0 0;text-align:center;font-size:12px;font-weight:600;color:#aab6c8">Verifikasi belum selesai</p>
    </section>

    <input type="hidden" name="captcha_position" data-captcha-position value="0">
    <input type="hidden" name="captcha_token" value="{{ $token }}">
    @error('captcha_position')
        <p style="margin:0;font-size:12px;color:#ba1a1a">{{ $message }}</p>
    @enderror
</div>

<script>
    (() => {
        const slider = document.currentScript.previousElementSibling;
        const board = slider.querySelector('[data-captcha-board]');
        const hole = slider.querySelector('[data-captcha-hole]');
        const piece = slider.querySelector('[data-captcha-piece]');
        const track = slider.querySelector('[data-captcha-track]');
        const thumb = slider.querySelector('[data-captcha-thumb]');
        const range = slider.querySelector('[data-captcha-range]');
        const position = slider.querySelector('[data-captcha-position]');
        const hint = slider.querySelector('[data-captcha-hint]');
        const status = slider.querySelector('[data-captcha-status]');
        const reset = slider.querySelector('[data-captcha-reset]');
        const target = Number(slider.dataset.captchaTarget);

        const updatePuzzle = () => {
            const boardTravel = Math.max(0, board.clientWidth - piece.clientWidth);
            const trackTravel = Math.max(0, track.clientWidth - thumb.clientWidth - 2);
            const value = Number(range.value);
            const matched = Math.abs(value - target) <= 3;

            hole.style.left = `${boardTravel * target / 100}px`;
            piece.style.left = `${boardTravel * value / 100}px`;
            thumb.style.left = `${1 + trackTravel * value / 100}px`;
            position.value = range.value;
            hint.hidden = value !== 0;
            status.textContent = matched ? 'Verifikasi bukan robot berhasil.' : 'Verifikasi belum selesai';
            status.style.color = matched ? '#89ceff' : '#aab6c8';
        };

        range.addEventListener('input', updatePuzzle);
        reset.addEventListener('click', () => {
            range.value = '0';
            updatePuzzle();
        });
        window.addEventListener('resize', updatePuzzle);
        updatePuzzle();
    })();
</script>
