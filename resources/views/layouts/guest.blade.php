<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F4F3F0">
    <title>{{ $title ?? 'Sign in' }} · ANNISTOCK</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="guest min-h-full">
    {{-- Page backdrop: warm colour fields, a fine dot grid and film grain. --}}
    <div class="guest-backdrop" aria-hidden="true">
        <span class="orb orb-a"></span><span class="orb orb-b"></span><span class="orb orb-c"></span>
        <span class="dots"></span><span class="grain"></span>
    </div>

    <div class="min-h-[100dvh] p-2.5 sm:p-4 lg:p-5">
        {{-- One stage: the rendered 3D loop fills it and the sign-in card floats inside it. --}}
        <div class="stage rise relative isolate overflow-hidden rounded-[28px] lg:h-[calc(100dvh-2.5rem)] lg:min-h-[520px] lg:rounded-[36px]">
            <video class="stage-media" muted loop playsinline preload="metadata" aria-hidden="true" data-stage-video
                   poster="{{ asset('media/login-wide-poster.webp') }}"
                   data-wide="{{ asset('media/login-wide') }}" data-tall="{{ asset('media/login-loop') }}"
                   data-wide-poster="{{ asset('media/login-wide-poster.webp') }}" data-tall-poster="{{ asset('media/login-poster.webp') }}"></video>
            <div class="stage-shade" aria-hidden="true"></div>

            {{-- Floating cards: illustration only, not real data. --}}
            <div class="pointer-events-none absolute inset-0 hidden lg:block" aria-hidden="true">
                <div class="float-card float-1" style="left:5%; top:44%">
                    <span class="chip-icon bg-success/15 text-success"><x-icon name="arrow-down" class="h-4 w-4" /></span>
                    <div><p class="text-[13px] text-muted">Goods received</p><p class="font-semibold text-fg">+24 units</p></div>
                </div>
                <div class="float-card float-2 hidden xl:flex" style="left:40%; top:57%">
                    <span class="chip-icon bg-accent/15 text-accent"><x-icon name="alert" class="h-4 w-4" /></span>
                    <div class="w-36"><p class="text-[13px] text-muted">Low stock</p>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-line"><span class="meter block h-full w-[28%] rounded-full bg-accent"></span></div></div>
                </div>
                <div class="float-card float-3" style="left:17%; top:15%">
                    <span class="chip-icon bg-fg text-white"><x-icon name="check" class="h-4 w-4" /></span>
                    <div><p class="text-[13px] text-muted">Order PO-1049</p><p class="font-semibold text-fg">Completed</p></div>
                </div>
            </div>

            <div class="stage-grid relative grid gap-6 p-4 sm:p-7 lg:h-full lg:grid-cols-[minmax(0,1fr)_minmax(380px,440px)] lg:gap-10 lg:p-10 xl:pr-14">
                <div class="flex flex-col">
                    <div class="flex items-center justify-between gap-3">
                        <span class="glass-pill px-3 py-2"><x-logo /></span>
                        <span class="glass-pill hidden items-center gap-2 px-3.5 py-2 text-sm font-medium text-fg sm:inline-flex lg:hidden">
                            <span class="live-dot" aria-hidden="true"></span> Stock in sync
                        </span>
                    </div>
                    {{-- Room for the scene on phones and tablets. --}}
                    <div class="h-56 sm:h-64 lg:hidden" aria-hidden="true"></div>

                    <div class="mt-auto hidden lg:block">
                        <p class="headline text-fg">
                            <span class="line"><span style="animation-delay:.15s">Every unit counted.</span></span>
                            <span class="line"><span style="animation-delay:.3s">Every move <em class="not-italic text-accent">on record.</em></span></span>
                        </p>
                        <p class="rise mt-4 max-w-md text-[17px] text-muted" style="animation-delay:.45s">Stock, orders and restocking for small shops, in one calm place.</p>
                    </div>
                </div>

                <div class="flex flex-col justify-center">
                    <span class="sync-pill glass-pill mb-4 hidden items-center gap-2 self-end px-3.5 py-2 text-sm font-medium text-fg lg:inline-flex">
                        <span class="live-dot" aria-hidden="true"></span> Stock in sync
                    </span>
                    <main class="signin-card rise relative w-full p-6 sm:p-9" style="animation-delay:.2s">
                        {{ $slot }}
                    </main>
                    <p class="guest-foot mt-4 text-center text-[13px] text-muted lg:text-right">&copy; {{ date('Y') }} ANNISTOCK · Built for small shops</p>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
