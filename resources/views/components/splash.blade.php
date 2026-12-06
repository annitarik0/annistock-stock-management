{{-- Splash after sign-in: three cartons drop onto a shelf, the top one carries the ANNISTOCK "A".
     Pure CSS/SVG. It ends itself through CSS (no script needed) and never takes clicks. --}}
<div class="splash" data-splash role="status">
    <svg class="splash-art" viewBox="0 0 160 132" aria-hidden="true">
        <defs>
            <linearGradient id="splash-orange" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0" stop-color="#F06A35"/><stop offset="1" stop-color="#B93D0B"/>
            </linearGradient>
            <linearGradient id="splash-card" x1="0" y1="0" x2="0" y2="1">
                <stop offset="0" stop-color="#FFFFFF"/><stop offset="1" stop-color="#F1ECE5"/>
            </linearGradient>
        </defs>
        <ellipse class="splash-shadow" cx="80" cy="120" rx="62" ry="5" fill="#1A1A1C" fill-opacity=".07"/>
        <rect class="splash-shelf" x="14" y="112" width="132" height="5" rx="2.5" fill="#E2DBD1"/>
        <g class="splash-box b1">
            <rect x="27" y="72" width="44" height="40" rx="7" fill="url(#splash-card)" stroke="#E4DDD3"/>
            <rect x="45" y="72" width="8" height="40" fill="#EDE5D9"/>
        </g>
        <g class="splash-box b2">
            <rect x="75" y="72" width="58" height="40" rx="7" fill="url(#splash-card)" stroke="#E4DDD3"/>
            <rect x="100" y="72" width="8" height="40" fill="#EDE5D9"/>
        </g>
        <g class="splash-box b3">
            <rect x="55" y="28" width="46" height="44" rx="9" fill="url(#splash-orange)"/>
            <path d="M69.5 62 78 41l8.5 21" stroke="#fff" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
            <rect x="73.2" y="52" width="9.6" height="3" rx="1.5" fill="#fff"/>
            <rect x="71.4" y="56.8" width="13.2" height="3" rx="1.5" fill="#fff" fill-opacity=".75"/>
        </g>
    </svg>
    <p class="splash-word">ANNISTOCK</p>
    <p class="splash-text">Stocking the shelves…</p>
</div>
