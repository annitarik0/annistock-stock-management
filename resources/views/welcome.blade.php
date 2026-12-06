<!DOCTYPE html>
<html lang="en" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#F4F3F0">
    <title>ANNISTOCK · Stock and inventory for small shops</title>
    <meta name="description" content="ANNISTOCK tracks every product, stock movement and order for small shops, and flags what to reorder before it runs out.">
    <link rel="canonical" href="{{ url('/') }}">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="ANNISTOCK">
    <meta property="og:title" content="ANNISTOCK · Know what's on the shelf before you look">
    <meta property="og:description" content="Stock, orders and restocking for small shops, in one calm place.">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ asset('images/landing/og.jpg') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
    <meta name="twitter:card" content="summary_large_image">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preload" as="image" href="{{ asset('images/landing/dashboard-1600.webp') }}" imagesrcset="{{ asset('images/landing/dashboard-960.webp') }} 960w, {{ asset('images/landing/dashboard-1600.webp') }} 1600w" imagesizes="(min-width: 1280px) 1120px, 92vw">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="landing min-h-full">
    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-fg focus:px-4 focus:py-2 focus:text-white">Skip to content</a>

    <header class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 pt-4 sm:px-6 sm:pt-6">
        <a href="{{ route('home') }}" class="glass-pill px-3 py-2" aria-label="ANNISTOCK home"><x-logo /></a>
        <nav class="glass-pill hidden items-center gap-1 p-1.5 text-sm font-medium md:flex" aria-label="Page sections">
            <a href="#how" class="rounded-full px-4 py-2 text-muted transition hover:bg-white hover:text-fg">How it works</a>
            <a href="#roles" class="rounded-full px-4 py-2 text-muted transition hover:bg-white hover:text-fg">Who it's for</a>
        </nav>
        <a href="{{ route('login') }}" class="btn-primary px-5">Sign in <x-icon name="arrow-right" class="h-4 w-4" /></a>
    </header>

    <main id="main">
        {{-- Hero, in a quiet "stockroom": a dot grid and cartons drifting around the headline. --}}
        <section class="land-hero relative mx-auto max-w-6xl px-4 pb-8 pt-14 text-center sm:px-6 sm:pt-20" aria-labelledby="hero-title">
            <div class="land-room" aria-hidden="true">
                <x-carton tone="orange" class="drift d1" />
                <x-carton tone="white" class="drift d2" />
                <x-carton tone="glass" class="drift d3" />
                <x-carton tone="ink" class="drift d4" />
                <x-carton tone="white" class="drift d5" />
                <x-carton tone="glass" class="drift d6" />
            </div>

            <p class="land-in glass-pill mx-auto items-center gap-2 px-3.5 py-1.5 text-sm font-medium text-fg">
                <span class="live-dot" aria-hidden="true"></span> Inventory for small shops
            </p>
            <h1 id="hero-title" class="land-in mx-auto mt-6 max-w-3xl text-[2.6rem] leading-[1.02] tracking-[-0.045em] sm:text-6xl lg:text-[4.6rem]" style="animation-delay:.08s">
                Know what's on the shelf <span class="land-mark text-accent">before you look.</span>
            </h1>
            <p class="land-in mx-auto mt-5 max-w-xl text-[17px] text-muted sm:text-lg" style="animation-delay:.16s">
                ANNISTOCK records every product, every stock movement and every order, and flags what to reorder before it runs out.
            </p>
            <div class="land-in mt-8 flex flex-wrap items-center justify-center gap-3" style="animation-delay:.24s">
                <a href="{{ route('login') }}" class="btn-primary btn-sheen h-12 px-6 text-[15px]">Sign in to ANNISTOCK <x-icon name="arrow-right" class="h-4 w-4" /></a>
                <a href="#how" class="btn-secondary h-12 px-6 text-[15px]">See how it works</a>
            </div>

            {{-- The real dashboard, standing on a glass shelf with cartons and price tags. --}}
            <div class="land-stage relative mx-auto mb-24 mt-20 max-w-[1120px] sm:mb-28 sm:mt-24">
                <div class="land-shelf-items" aria-hidden="true">
                    <x-carton tone="white" class="sit s1" />
                    <x-carton tone="white" class="sit s2" />
                    <x-carton tone="orange" class="sit s3" />
                </div>
                <div class="land-tag t1" aria-hidden="true"><span class="tag-hole"></span><p class="text-[11px] font-medium uppercase tracking-wider text-muted">Arduino Uno R3</p><p class="text-sm font-semibold text-fg">42 in stock</p></div>
                <div class="land-tag t2 hidden sm:block" aria-hidden="true"><span class="tag-hole"></span><p class="text-[11px] font-medium uppercase tracking-wider text-accent">Reorder</p><p class="text-sm font-semibold text-fg">8 below minimum</p></div>
                <figure class="land-frame card p-2 sm:p-2.5">
                    <img src="{{ asset('images/landing/dashboard-1600.webp') }}"
                         srcset="{{ asset('images/landing/dashboard-960.webp') }} 960w, {{ asset('images/landing/dashboard-1600.webp') }} 1600w"
                         sizes="(min-width: 1280px) 1120px, 92vw" width="1600" height="906" fetchpriority="high" decoding="async"
                         alt="The ANNISTOCK dashboard: total stock value, a low-stock alert for 8 products, open orders, revenue by month and stock health."
                         class="block h-auto w-full rounded-[22px]">
                </figure>
                <div class="land-plank" aria-hidden="true"><span></span><span></span></div>
                <div class="land-chip float-card hidden sm:flex" aria-hidden="true">
                    <span class="chip-icon bg-success/15 text-success"><x-icon name="arrow-down" class="h-4 w-4" /></span>
                    <div class="text-left"><p class="text-[13px] text-muted">Goods received</p><p class="font-semibold text-fg">+24 units</p></div>
                </div>
            </div>
        </section>

        {{-- How it works: three steps, each drawn with the app's own pieces. --}}
        <section id="how" class="mx-auto max-w-6xl scroll-mt-8 px-4 py-20 sm:px-6 sm:py-28" aria-labelledby="how-title">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">How it works</p>
                <h2 id="how-title" class="mt-2 text-3xl leading-tight tracking-[-0.035em] sm:text-[2.75rem]">From delivery to reorder, on one shelf.</h2>
            </div>
            <div class="mt-12 grid gap-4 md:grid-cols-3 md:gap-5">
                <article class="card card-pad flex flex-col" data-reveal>
                    <span class="land-step">01</span>
                    <h3 class="mt-4 text-xl tracking-[-0.02em]">Receive</h3>
                    <p class="mt-2 text-muted">Log a delivery in seconds. Every unit lands in the stock journal with who, when and why.</p>
                    <ul class="mt-6 space-y-2 text-sm" aria-label="Example stock journal">
                        <li class="land-row"><span class="land-qty text-success">+24</span><span class="flex-1 truncate text-fg">Arduino Nano</span><span class="text-muted">Restock</span></li>
                        <li class="land-row"><span class="land-qty text-danger">−3</span><span class="flex-1 truncate text-fg">27" monitor</span><span class="text-muted">PO-1049</span></li>
                        <li class="land-row"><span class="land-qty text-success">+60</span><span class="flex-1 truncate text-fg">A4 paper ream</span><span class="text-muted">Opening</span></li>
                    </ul>
                </article>
                <article class="flame flame-sheen relative flex flex-col overflow-hidden p-5 sm:p-6" data-reveal>
                    <span class="land-step land-step-on">02</span>
                    <h3 class="mt-4 text-xl tracking-[-0.02em] text-white">Watch</h3>
                    <p class="mt-2 text-white/85">Each product has its own minimum. ANNISTOCK flags it before the shelf is empty.</p>
                    <div class="mt-6 space-y-3 text-sm" aria-label="Example stock levels against their minimum">
                        @foreach ([['Sticky notes', 18, 40], ['Jumper wires', 30, 25], ['HDMI cable', 12, 30]] as [$name, $pct, $min])
                            <div>
                                <div class="flex justify-between text-white/90"><span>{{ $name }}</span><span class="tabular-nums">{{ $pct < $min ? 'Low' : 'OK' }}</span></div>
                                <div class="relative mt-1.5 h-2 rounded-full bg-white/20"><span class="land-meter block h-full rounded-full bg-white" style="width: {{ $pct }}%"></span><span class="absolute -top-1 h-4 w-0.5 rounded bg-white/70" style="left: {{ $min }}%" title="Minimum"></span></div>
                            </div>
                        @endforeach
                    </div>
                </article>
                <article class="card card-pad flex flex-col" data-reveal>
                    <span class="land-step">03</span>
                    <h3 class="mt-4 text-xl tracking-[-0.02em]">Order</h3>
                    <p class="mt-2 text-muted">Placing, completing or cancelling an order updates the count, so the numbers never drift.</p>
                    <div class="mt-6 rounded-2xl bg-white/70 p-4 text-sm">
                        <div class="flex items-center justify-between"><span class="font-semibold text-fg">PO-1049</span><span class="rounded-full bg-success/15 px-2.5 py-0.5 text-xs font-semibold text-success">Completed</span></div>
                        <div class="mt-3 flex items-center gap-2 text-muted"><span class="land-dot on"></span>Pending<span class="land-line"></span><span class="land-dot on"></span>Processing<span class="land-line"></span><span class="land-dot on"></span>Done</div>
                        <p class="mt-3 text-muted">27" monitor <span class="ml-1 tabular-nums text-fg">15 → <b>12</b></span></p>
                    </div>
                </article>
            </div>
        </section>

        {{-- Who it's for --}}
        <section id="roles" class="mx-auto max-w-6xl scroll-mt-8 px-4 pb-20 sm:px-6 sm:pb-28" aria-labelledby="roles-title">
            <div class="mx-auto max-w-2xl text-center" data-reveal>
                <p class="eyebrow">Who it's for</p>
                <h2 id="roles-title" class="mt-2 text-3xl leading-tight tracking-[-0.035em] sm:text-[2.75rem]">Admins run the stockroom. Employees just order.</h2>
            </div>
            <div class="mt-12 grid gap-4 md:grid-cols-2 md:gap-5">
                @foreach ([
                    ['shield', 'Admin', 'The owner or manager.', ['Products, categories and users', 'Restock and adjust stock', 'Move orders from pending to done', 'Revenue and the full journal']],
                    ['user', 'Employee', 'Everyone on the shop floor.', ['Search the catalogue', 'Place and track their own orders', "See what's running low", 'Nothing they shouldn\'t touch']],
                ] as [$icon, $role, $who, $can])
                    <article class="card card-pad" data-reveal>
                        <div class="flex items-center gap-3">
                            <span class="grid h-11 w-11 place-items-center rounded-2xl bg-fg text-white"><x-icon :name="$icon" class="h-5 w-5" /></span>
                            <div><h3 class="text-lg tracking-[-0.02em]">{{ $role }}</h3><p class="text-sm text-muted">{{ $who }}</p></div>
                        </div>
                        <ul class="mt-5 grid gap-2 sm:grid-cols-2">
                            @foreach ($can as $item)
                                <li class="flex items-start gap-2 rounded-xl bg-white/60 px-3 py-2.5 text-sm text-fg"><x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0 text-accent" />{{ $item }}</li>
                            @endforeach
                        </ul>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Closing call to action --}}
        <section class="mx-auto max-w-6xl px-4 pb-16 sm:px-6" aria-labelledby="cta-title">
            <div class="land-cta card relative overflow-hidden px-6 py-14 text-center sm:px-12 sm:py-16" data-reveal>
                <div class="land-cta-stack" aria-hidden="true">
                    <x-carton tone="white" class="c1" /><x-carton tone="white" class="c2" /><x-carton tone="orange" class="c3" />
                </div>
                <h2 id="cta-title" class="relative text-3xl tracking-[-0.035em] sm:text-5xl">Your shelves, counted.</h2>
                <p class="relative mx-auto mt-3 max-w-md text-muted">Sign in with the account your administrator gave you.</p>
                <a href="{{ route('login') }}" class="btn-primary btn-sheen relative mt-7 h-12 px-6 text-[15px]">Sign in to ANNISTOCK <x-icon name="arrow-right" class="h-4 w-4" /></a>
            </div>
        </section>
    </main>

    <footer class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-3 px-4 pb-10 text-sm text-muted sm:px-6">
        <x-logo size="sm" />
        <p>&copy; {{ date('Y') }} ANNISTOCK · Stock and orders for small shops</p>
        <a href="{{ route('login') }}" class="font-medium text-fg underline-offset-4 hover:underline">Sign in</a>
    </footer>
</body>
</html>
