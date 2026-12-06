@props(['tone' => 'white'])
@php
    // Isometric carton: top, left and right faces. Orange cartons carry the ANNISTOCK "A".
    $f = [
        'white'  => ['#FFFFFF', '#EFE8DE', '#E2D8CA', '#E9DFD1'],
        'orange' => ['#F7966A', '#E0602A', '#B93D0B', '#FFB48E'],
        'ink'    => ['#4A4A52', '#2A2A30', '#18181C', '#5C5C66'],
        'glass'  => ['rgba(255,255,255,.85)', 'rgba(255,255,255,.55)', 'rgba(255,240,230,.45)', 'rgba(255,255,255,.95)'],
    ][$tone] ?? ['#FFFFFF', '#EFE8DE', '#E2D8CA', '#E9DFD1'];
@endphp
<svg {{ $attributes->merge(['viewBox' => '0 0 100 100', 'aria-hidden' => 'true']) }}>
    <polygon points="50,8 92,30 50,52 8,30" fill="{{ $f[0] }}"/>
    <polygon points="8,30 50,52 50,96 8,74" fill="{{ $f[1] }}"/>
    <polygon points="50,52 92,30 92,74 50,96" fill="{{ $f[2] }}"/>
    <polygon points="25,21.1 33,16.9 75,38.9 67,43.1" fill="{{ $f[3] }}"/>
    @if ($tone === 'glass')
        <polyline points="8,30 50,52 92,30" fill="none" stroke="rgba(255,255,255,.95)" stroke-width="1"/>
        <line x1="50" y1="52" x2="50" y2="96" stroke="rgba(255,255,255,.9)" stroke-width="1"/>
    @endif
    @if ($tone === 'orange')
        <g transform="matrix(.42 -.22 0 .44 50 52)">
            <path d="M30 80 50 26 70 80" fill="none" stroke="#fff" stroke-width="9" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="38" y="56" width="24" height="8" rx="4" fill="#fff"/>
        </g>
    @endif
</svg>
