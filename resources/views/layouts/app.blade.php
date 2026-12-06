@php
    $user = auth()->user();
    $isAdmin = $user->isAdmin();
    $nav = $isAdmin ? [
        ['Overview', 'dashboard', 'dashboard', ['dashboard']],
        ['Products', 'products.index', 'box', ['products.*', 'stock.create']],
        ['Orders', 'orders.index', 'cart', ['orders.index', 'orders.show', 'orders.my', 'orders.create']],
        ['Stock', 'stock.index', 'history', ['stock.index']],
        ['Categories', 'categories.index', 'tag', ['categories.*']],
        ['Users', 'users.index', 'users', ['users.*']],
    ] : [
        ['Overview', 'dashboard', 'dashboard', ['dashboard']],
        ['Products', 'products.index', 'box', ['products.*']],
        ['New order', 'orders.create', 'plus', ['orders.create']],
        ['My orders', 'orders.index', 'cart', ['orders.index', 'orders.show', 'orders.my']],
    ];
    $rail = array_values(array_filter([
        ['Search', 'search', 'search', ['search'], [], 'Search products, orders and more'],
        ['New order', 'orders.create', 'cart', ['orders.create'], [], 'Place a new order'],
        $isAdmin ? ['Add product', 'products.create', 'plus', ['products.create'], [], 'Add a product to the catalogue'] : null,
        ['Low stock', 'products.index', 'alert', [], ['stock' => 'low'], 'Products below their minimum'],
        ['Profile', 'profile.edit', 'user', ['profile.*'], [], 'Your account and password'],
    ]));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#F4F3F0">
    <title>{{ $title ? $title . ' · ' : '' }}ANNISTOCK</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-full" x-data="{ nav: false }" @keydown.escape.window="nav = false">
    {{-- Page-load progress: a slim bar of "units" filling in. --}}
    <div class="nav-progress" data-nav-progress aria-hidden="true"><span></span></div>
    <p class="sr-only" role="status" data-nav-status></p>

    @if (session('splash'))
        <x-splash />
    @endif

    <a href="#main" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-fg focus:px-4 focus:py-2 focus:text-white">Skip to content</a>

    {{-- Mobile drawer --}}
    <div x-cloak x-show="nav" x-transition.opacity class="fixed inset-0 z-30 bg-fg/20 backdrop-blur-sm lg:hidden" @click="nav = false"></div>
    <aside id="drawer" x-cloak x-show="nav" x-transition:enter="transition duration-300 ease-out" x-transition:enter-start="-translate-x-full" x-transition:leave="transition duration-200 ease-in" x-transition:leave-end="-translate-x-full"
           class="fixed inset-y-3 left-3 z-40 flex w-72 flex-col rounded-card bg-white/90 p-4 shadow-lift backdrop-blur-xl lg:hidden" aria-label="Main navigation">
        <div class="flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="rounded-full"><x-logo size="sm" /></a>
            <button type="button" class="rail-btn" @click="nav = false" aria-label="Close menu"><x-icon name="x" /></button>
        </div>
        <form action="{{ route('search') }}" method="GET" role="search" class="relative mt-5">
            <label for="drawer-search" class="sr-only">Search</label>
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
            <input id="drawer-search" name="q" type="search" placeholder="Search…" class="input rounded-full pl-9">
        </form>
        <nav class="mt-4 flex-1 space-y-1 overflow-y-auto">
            @foreach ($nav as [$label, $route, $icon, $patterns])
                <a href="{{ route($route) }}" class="nav-link" @if (request()->routeIs(...$patterns)) aria-current="page" @endif>
                    <x-icon :name="$icon" class="h-4 w-4" /><span class="flex-1">{{ $label }}</span>
                    @if ($route === 'products.index' && $shellLowStock > 0)
                        <span class="rounded-full bg-accent-bright/15 px-2 text-xs font-semibold text-accent">{{ $shellLowStock }}</span>
                    @endif
                </a>
            @endforeach
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="border-t border-line pt-3">@csrf
            <button class="nav-link w-full"><x-icon name="logout" class="h-4 w-4" />Sign out</button>
        </form>
    </aside>

    <div class="mx-auto flex min-h-screen max-w-[1440px] flex-col px-3 sm:px-5 lg:px-6">
        {{-- Top bar --}}
        <header class="shell-header rise sticky top-0 z-20 -mx-3 flex h-[72px] items-center gap-3 px-3 sm:-mx-5 sm:px-5 lg:-mx-6 lg:px-6">
            <button type="button" class="rail-btn glass lg:hidden" @click="nav = true" aria-label="Open menu" aria-controls="drawer" :aria-expanded="nav.toString()">
                <x-icon name="menu" />
            </button>
            <a href="{{ route('dashboard') }}" class="glass flex h-11 items-center rounded-full py-1 pl-1 pr-4 shadow-card">
                <x-logo size="sm" class="[&>svg]:h-9 [&>svg]:w-9" />
            </a>

            {{-- Pill navigation --}}
            <nav x-data="pillNav" @mouseleave="reset()" class="glass relative mx-auto hidden h-11 items-center rounded-full p-1 shadow-card lg:flex" aria-label="Main navigation">
                <span aria-hidden="true" class="absolute top-1 h-9 rounded-full bg-fg"
                      :class="instant ? '' : 'transition-all duration-300 ease-[cubic-bezier(.2,.7,.2,1)]'"
                      :style="pillStyle()"></span>
                @foreach ($nav as [$label, $route, $icon, $patterns])
                    <a href="{{ route($route) }}" @mouseenter="moveTo($el)" @focus="moveTo($el)"
                       class="relative z-10 flex h-9 items-center gap-1.5 rounded-full px-4 text-sm font-medium transition-colors duration-300"
                       :class="hot === $el ? 'text-white' : 'text-muted hover:text-fg'"
                       @if (request()->routeIs(...$patterns)) aria-current="page" @endif>
                        {{ $label }}
                        @if ($route === 'products.index' && $shellLowStock > 0)
                            <span class="grid h-5 min-w-[20px] place-items-center rounded-full bg-accent px-1 text-[11px] font-semibold text-white" title="Products low or out of stock">{{ $shellLowStock }}<span class="sr-only"> need restocking</span></span>
                        @endif
                    </a>
                @endforeach
            </nav>

            <div class="ml-auto flex items-center gap-2 lg:ml-0">
                <div class="relative hidden xl:block" x-data="quickSearch" @click.outside="open = false">
                    <form action="{{ route('search') }}" method="GET" role="search">
                        <label for="quick-search" class="sr-only">Search products, orders{{ $isAdmin ? ', categories and users' : '' }}</label>
                        <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 z-10 h-4 w-4 -translate-y-1/2 text-muted" />
                        <input id="quick-search" name="q" type="search" autocomplete="off" placeholder="Search…" x-model="q" @input="fetch()"
                               @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="go()"
                               role="combobox" aria-autocomplete="list" aria-controls="quick-search-list" :aria-expanded="open.toString()" :aria-activedescendant="active >= 0 ? 'qs-' + active : null"
                               class="glass h-11 w-44 rounded-full border-white/80 py-0 pl-10 pr-4 text-sm text-fg shadow-card transition-all duration-300 placeholder:text-muted focus:w-64 focus:border-fg focus:ring-2 focus:ring-fg/10">
                    </form>
                    <ul id="quick-search-list" x-cloak x-show="open" x-transition role="listbox"
                        class="absolute right-0 top-14 z-30 max-h-80 w-80 overflow-y-auto rounded-2xl border border-white/80 bg-white p-1.5 shadow-lift">
                        <template x-for="(r, i) in results" :key="r.url">
                            <li role="option" :id="'qs-' + i" :aria-selected="(i === active).toString()">
                                <a :href="r.url" class="flex items-center gap-3 rounded-xl px-3 py-2 text-sm" :class="i === active ? 'bg-well' : 'hover:bg-well'">
                                    <span class="w-16 shrink-0 text-xs font-semibold text-accent" x-text="r.type"></span>
                                    <span class="min-w-0 flex-1 truncate text-fg" x-text="r.title"></span>
                                    <span class="shrink-0 text-xs text-muted" x-text="r.meta"></span>
                                </a>
                            </li>
                        </template>
                        <template x-if="loading">
                            <li class="space-y-1 p-1" aria-hidden="true">
                                <span class="skeleton-row"></span><span class="skeleton-row"></span><span class="skeleton-row"></span>
                            </li>
                        </template>
                        <li x-show="!loading && !results.length" class="px-3 py-2 text-sm text-muted">No matches</li>
                    </ul>
                </div>

                @if ($isAdmin)
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button" class="glass relative grid h-11 w-11 place-items-center rounded-full text-fg shadow-card transition hover:bg-white" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true"
                                aria-label="Notifications{{ $shellUnread ? ', ' . $shellUnread . ' unread' : '' }}">
                            <x-icon name="bell" class="h-[18px] w-[18px]" />
                            @if ($shellUnread)
                                <span class="absolute right-2.5 top-2.5 h-2 w-2 animate-pulse rounded-full bg-accent-bright ring-2 ring-white"></span>
                            @endif
                        </button>
                        <div x-cloak x-show="open" x-transition.origin.top.right class="absolute right-0 top-14 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-2xl border border-white/80 bg-white shadow-lift">
                            <div class="flex items-center justify-between border-b border-line px-4 py-3">
                                <p class="text-sm font-semibold">Activity</p>
                                @if ($shellUnread)
                                    <form method="POST" action="{{ route('notifications.markAllRead') }}">@csrf
                                        <button class="text-xs font-semibold text-accent hover:text-accent-hover">Mark all read</button>
                                    </form>
                                @endif
                            </div>
                            <ul class="max-h-96 divide-y divide-line/70 overflow-y-auto">
                                @forelse ($shellNotifications as $n)
                                    <li>
                                        <form method="POST" action="{{ route('notifications.read', $n) }}">@csrf
                                        <button type="submit" class="flex w-full gap-3 px-4 py-3 text-left hover:bg-well/70">
                                            <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $n->is_read ? 'bg-line' : 'bg-accent-bright' }}"></span>
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-fg">{{ $n->title ?: 'Update' }}</span>
                                                <span class="block text-sm text-muted">{{ $n->message }}</span>
                                                <span class="mt-0.5 block text-xs text-muted">{{ $n->created_at?->diffForHumans() }}</span>
                                            </span>
                                        </button>
                                        </form>
                                    </li>
                                @empty
                                    <li class="px-4 py-6 text-center text-sm text-muted">Nothing new yet.</li>
                                @endforelse
                            </ul>
                        </div>
                    </div>
                @endif

                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button type="button" class="glass flex h-11 items-center gap-2.5 rounded-full py-1 pl-1 pr-3 shadow-card transition hover:bg-white" @click="open = !open" :aria-expanded="open.toString()" aria-haspopup="true">
                        <x-avatar :user="$user" size="h-9 w-9" />
                        <span class="hidden text-left leading-tight xl:block">
                            <span class="block max-w-[9rem] truncate text-sm font-semibold text-fg">{{ $user->name }}</span>
                            <span class="block text-xs capitalize text-muted">{{ $user->role }}</span>
                        </span>
                        <span class="sr-only">Account menu</span>
                        <x-icon name="chevron-down" class="h-4 w-4 text-muted" />
                    </button>
                    <div x-cloak x-show="open" x-transition.origin.top.right class="absolute right-0 top-14 w-60 rounded-2xl border border-white/80 bg-white p-1.5 shadow-lift">
                        <div class="px-3 py-2">
                            <p class="truncate text-sm font-semibold text-fg">{{ $user->name }}</p>
                            <p class="truncate text-xs text-muted">{{ $user->email }}</p>
                        </div>
                        <div class="my-1 h-px bg-line"></div>
                        <a href="{{ route('profile.edit') }}" class="nav-link"><x-icon name="user" class="h-4 w-4" />Profile</a>
                        <form method="POST" action="{{ route('logout') }}">@csrf
                            <button class="nav-link w-full"><x-icon name="logout" class="h-4 w-4" />Sign out</button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <div class="flex flex-1 gap-5 pb-6 pt-3">
            {{-- Quick-action rail --}}
            {{-- Icon rail: opens into a labelled panel on hover or keyboard focus,
                 with a dark pill that glides to the hovered action. --}}
            <div class="rise sticky top-[88px] z-10 hidden h-fit w-[60px] shrink-0 lg:block">
                <aside x-data="railNav" @mouseleave="reset()" @focusout="onFocusOut()"
                       class="rail" aria-label="Quick actions">
                    <span aria-hidden="true" class="rail-pill" :class="[tone, instant ? 'no-anim' : '']" :style="pillStyle()"></span>
                    @foreach ($rail as $i => [$label, $route, $icon, $patterns, $params, $hint])
                        <a href="{{ route($route, $params) }}" class="rail-link" style="--i: {{ $i }}" aria-label="{{ $label }}: {{ $hint }}"
                           @mouseenter="moveTo($el)" @focus="moveTo($el)" :class="hot === $el && 'is-hot'"
                           @if ($patterns && request()->routeIs(...$patterns)) aria-current="page" @endif>
                            <span class="rail-ico"><x-icon :name="$icon" class="h-[18px] w-[18px]" /></span>
                            <span class="rail-label"><span class="block text-sm font-semibold">{{ $label }}</span><span class="block text-[11px] font-normal opacity-70">{{ $hint }}</span></span>
                        </a>
                    @endforeach
                    <span class="rail-sep" aria-hidden="true"></span>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="rail-link w-full" style="--i: {{ count($rail) }}" data-tone="danger" aria-label="Sign out"
                                @mouseenter="moveTo($el)" @focus="moveTo($el)" :class="hot === $el && 'is-hot'">
                            <span class="rail-ico"><x-icon name="logout" class="h-[18px] w-[18px]" /></span>
                            <span class="rail-label"><span class="block text-sm font-semibold">Sign out</span><span class="block text-[11px] font-normal opacity-70">End this session</span></span>
                        </button>
                    </form>
                </aside>
            </div>

            <main id="main" class="rise min-w-0 flex-1 lg:pr-1" style="animation-delay:60ms" tabindex="-1">
                <x-flash />
                {{ $slot }}
            </main>
        </div>

        <footer class="pb-6 text-xs text-muted">
            <div class="border-t border-line/80 pt-4">ANNISTOCK · Inventory management</div>
        </footer>
    </div>
    @stack('scripts')
</body>
</html>
