@php
    $isAdmin = auth()->user()->isAdmin();
    $money = fn ($v) => '$' . number_format($v, 2);
    $hour = now()->hour;
    $greeting = 'Good ' . ($hour < 12 ? 'morning' : ($hour < 18 ? 'afternoon' : 'evening')) . ', ' . strtok(auth()->user()->name, ' ');
    $statusCounts = collect($statusCounts ?? [])->map(fn ($n) => (int) $n)->all();
    $statusTotal = max(1, array_sum($statusCounts));
    $statusTone = ['pending' => 'bg-accent-bright', 'processing' => 'bg-fg', 'completed' => 'bg-success', 'cancelled' => 'bg-line-strong'];
@endphp
<x-app-layout title="Overview">
    <x-page-header :title="$greeting"
                   :description="$isAdmin ? 'Stay on top of your stock, orders and restocking.' : 'Your orders and the items that are running low.'">
        <x-slot:actions>
            <span class="glass hidden h-10 items-center gap-2 rounded-full px-4 text-sm text-muted shadow-card sm:inline-flex">
                <x-icon name="history" class="h-4 w-4" />{{ now()->format('l, j F') }}
            </span>
        </x-slot:actions>
    </x-page-header>

    {{-- Row 1: balance, highlight tiles, revenue chart --}}
    <div class="stagger grid gap-4 lg:grid-cols-12">
        {{-- Stock value --}}
        <section class="card lift card-pad flex flex-col lg:col-span-4" aria-labelledby="value-title">
            <div class="flex items-center justify-between">
                <h2 id="value-title" class="eyebrow">{{ $isAdmin ? 'Total stock value' : 'Products available' }}</h2>
                <span class="rounded-full bg-well px-2.5 py-1 text-xs font-medium text-muted">{{ number_format($kpis['units']) }} units</span>
            </div>
            @if ($isAdmin)
                <p class="mt-3 text-[2.4rem] font-semibold leading-none tabular-nums tracking-[-0.04em]" data-count="{{ $kpis['stock_value'] }}" data-format="money">{{ $money($kpis['stock_value']) }}</p>
            @else
                <p class="mt-3 text-[2.4rem] font-semibold leading-none tabular-nums tracking-[-0.04em]" data-count="{{ $kpis['products'] }}">{{ $kpis['products'] }}</p>
            @endif
            <p class="mt-2 text-sm text-muted">Across {{ $kpis['products'] }} products in {{ $byCategory->count() }} categories</p>

            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('orders.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />New order</a>
                @if ($isAdmin)
                    <a href="{{ route('products.create') }}" class="btn-secondary"><x-icon name="box" class="h-4 w-4" />Add product</a>
                @else
                    <a href="{{ route('products.index') }}" class="btn-secondary"><x-icon name="box" class="h-4 w-4" />Browse</a>
                @endif
            </div>

            @if ($byCategory->isNotEmpty())
                <div class="mt-auto grid grid-cols-3 gap-2 pt-5">
                    @foreach ($byCategory->sortByDesc('units')->take(3) as $c)
                        <div class="rounded-2xl bg-white/45 ring-1 ring-white/70 px-3 py-2.5">
                            <p class="truncate text-xs text-muted">{{ $c->name }}</p>
                            <p class="mt-0.5 text-sm font-semibold tabular-nums">{{ number_format($c->units) }}</p>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Highlight tiles --}}
        <section class="grid grid-cols-2 gap-4 lg:col-span-4" aria-label="Key figures">
            <a href="{{ route('products.index', ['stock' => 'low']) }}" class="flame lift group relative flex flex-col overflow-hidden p-5">
                <span class="absolute -right-6 -top-6 h-24 w-24 rounded-full border-[14px] border-white/10" aria-hidden="true"></span>
                <div class="flex items-center justify-between">
                    <span class="text-sm font-medium">Low stock</span>
                    <span class="grid h-8 w-8 place-items-center rounded-full bg-white/20 transition group-hover:rotate-45"><x-icon name="arrow-up" class="h-4 w-4 rotate-45" /></span>
                </div>
                <p class="mt-auto pt-6 text-4xl font-semibold tabular-nums tracking-[-0.04em]" data-count="{{ $kpis['low_stock'] }}">{{ $kpis['low_stock'] }}</p>
                <p class="text-sm">below their minimum</p>
            </a>
            @php
                $tiles = [
                    ['Out of stock', $kpis['out_of_stock'], 'int', 'cannot be ordered', route('products.index', ['stock' => 'out']), 'box'],
                    [$isAdmin ? 'Open orders' : 'My open orders', $kpis['pending'], 'int', 'pending or processing', route('orders.index'), 'cart'],
                    $isAdmin
                        ? ['Revenue', $kpis['revenue'], 'compact', 'from completed orders', route('orders.index', ['status' => 'completed']), 'trend']
                        : ['My orders', $kpis['orders'], 'int', 'placed in total', route('orders.index'), 'cart'],
                ];
            @endphp
            @foreach ($tiles as [$label, $value, $format, $sub, $href, $icon])
                <a href="{{ $href }}" class="card lift group flex flex-col p-5">
                    <div class="flex items-center justify-between">
                        <span class="text-sm font-medium text-muted">{{ $label }}</span>
                        <span class="grid h-8 w-8 place-items-center rounded-full bg-well text-fg transition group-hover:bg-fg group-hover:text-white"><x-icon :name="$icon" class="h-4 w-4" /></span>
                    </div>
                    <p class="mt-auto pt-6 text-3xl font-semibold tabular-nums tracking-[-0.04em]" data-count="{{ $value }}" data-format="{{ $format }}">
                        {{ $format === 'compact' ? '$' . (abs($value) >= 1000 ? number_format($value / 1000, 1) . 'K' : number_format($value, 0)) : number_format($value) }}
                    </p>
                    <p class="text-sm text-muted">{{ $sub }}</p>
                </a>
            @endforeach
        </section>

        {{-- Revenue chart --}}
        <section class="card lift card-pad flex flex-col lg:col-span-4" aria-labelledby="trend-title">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <h2 id="trend-title" class="eyebrow">{{ $isAdmin ? 'Revenue' : 'My orders' }}</h2>
                    <p class="mt-1 text-2xl font-semibold tabular-nums tracking-[-0.03em]">
                        @if ($isAdmin){{ $money(collect($months)->sum('revenue')) }}@else{{ collect($months)->sum('orders') }} orders @endif
                    </p>
                </div>
                <span class="rounded-full bg-well px-2.5 py-1 text-xs font-medium text-muted">6 months</span>
            </div>
            <div class="mt-4 h-56 flex-1">
                <canvas data-chart="trend" data-values="{{ json_encode(['labels' => array_column($months, 'label'), 'revenue' => array_column($months, 'revenue'), 'orders' => array_column($months, 'orders')]) }}"
                        role="img" aria-label="Bar and line chart of revenue and orders per month for the last six months"></canvas>
            </div>
            <table class="sr-only">
                <caption>Revenue and orders per month</caption>
                <tr><th>Month</th><th>Revenue</th><th>Orders</th></tr>
                @foreach ($months as $m)<tr><td>{{ $m['label'] }}</td><td>{{ $money($m['revenue']) }}</td><td>{{ $m['orders'] }}</td></tr>@endforeach
            </table>
        </section>
    </div>

    {{-- Row 2: recent orders and restocking --}}
    <div class="stagger mt-4 grid gap-4 lg:grid-cols-12">
        <section class="card card-pad lg:col-span-8" aria-labelledby="orders-title">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 id="orders-title" class="card-title">Recent orders</h2>
                <a href="{{ route('orders.index') }}" class="btn-secondary btn-sm">View all<x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
            </div>
            @if (! empty($statusCounts) && array_sum($statusCounts) > 0)
                <div class="mt-4 flex h-2 gap-1 overflow-hidden rounded-full" role="presentation">
                    @foreach ($statusCounts as $s => $n)
                        @if ($n > 0)<span class="grow-x {{ $statusTone[$s] ?? 'bg-line' }} rounded-full" style="width: {{ $n / $statusTotal * 100 }}%"></span>@endif
                    @endforeach
                </div>
                <ul class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted">
                    @foreach ($statusCounts as $s => $n)
                        <li class="flex items-center gap-1.5"><span class="h-2 w-2 rounded-full {{ $statusTone[$s] ?? 'bg-line' }}"></span>{{ ucfirst($s) }} <span class="font-semibold text-fg">{{ $n }}</span></li>
                    @endforeach
                </ul>
            @endif
            <div class="table-wrap mt-3">
                <table class="table">
                    <thead><tr><th scope="col">Order</th><th scope="col">Placed by</th><th scope="col">When</th><th scope="col" class="text-right">Total</th><th scope="col">Status</th></tr></thead>
                    <tbody>
                        @forelse ($recentOrders as $o)
                            <tr>
                                <td><a href="{{ route('orders.show', $o) }}" class="font-medium text-fg underline-offset-4 hover:underline">{{ $o->getDisplayName() }}</a></td>
                                <td class="text-muted">{{ $o->user?->name }}</td>
                                <td class="whitespace-nowrap text-muted">{{ $o->created_at->diffForHumans() }}</td>
                                <td class="text-right font-medium tabular-nums">{{ $money($o->total_amount) }}</td>
                                <td><x-status-badge :status="$o->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><x-empty-state icon="cart" title="No orders yet" /></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card card-pad lg:col-span-4" aria-labelledby="low-title">
            <div class="flex items-center justify-between">
                <h2 id="low-title" class="card-title">Needs restocking</h2>
                <a href="{{ route('products.index', ['stock' => 'low']) }}" class="text-sm font-semibold text-accent hover:text-accent-hover">View all</a>
            </div>
            <ul class="mt-3 space-y-1">
                @forelse ($lowStock as $p)
                    @php($pct = $p->min_stock > 0 ? min(100, round($p->quantity / $p->min_stock * 100)) : 100)
                    <li>
                        <a href="{{ $isAdmin ? route('stock.create', $p) : route('products.show', $p) }}" class="block rounded-2xl px-3 py-2.5 transition hover:bg-white/80">
                            <div class="flex items-center justify-between gap-3">
                                <span class="truncate text-sm font-medium text-fg">{{ $p->name }}</span>
                                <span class="shrink-0 text-sm tabular-nums {{ $p->quantity <= 0 ? 'text-danger' : 'text-muted' }}">{{ $p->quantity }} / {{ $p->min_stock }}</span>
                            </div>
                            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-well" role="presentation">
                                <div class="grow-x h-full rounded-full {{ $p->quantity <= 0 ? 'bg-danger' : 'bg-accent-bright' }}" style="width: {{ max(3, $pct) }}%"></div>
                            </div>
                        </a>
                    </li>
                @empty
                    <x-empty-state icon="check" title="All stocked" text="Every product is at or above its minimum." />
                @endforelse
            </ul>
        </section>
    </div>

    {{-- Row 3: movements and category split --}}
    <div class="stagger mt-4 grid gap-4 lg:grid-cols-12">
        @if ($isAdmin)
            <section class="card card-pad lg:col-span-8" aria-labelledby="mov-title">
                <div class="flex items-center justify-between">
                    <h2 id="mov-title" class="card-title">Stock movements</h2>
                    <a href="{{ route('stock.index') }}" class="btn-secondary btn-sm">Journal<x-icon name="arrow-right" class="h-3.5 w-3.5" /></a>
                </div>
                <ul class="mt-3 grid gap-1 sm:grid-cols-2">
                    @forelse ($movements as $m)
                        <li class="flex items-center gap-3 rounded-2xl px-3 py-2.5 transition hover:bg-white/80">
                            <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full {{ $m->quantity >= 0 ? 'bg-success/10 text-success' : 'bg-fg text-white' }}">
                                <x-icon :name="$m->quantity >= 0 ? 'arrow-down' : 'arrow-up'" class="h-4 w-4" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-sm font-medium text-fg">{{ $m->product?->name }}</span>
                                <span class="block truncate text-xs text-muted">{{ $m->reason }} · {{ $m->created_at->diffForHumans() }}</span>
                            </span>
                            <span class="text-sm font-semibold tabular-nums {{ $m->quantity >= 0 ? 'text-success' : 'text-fg' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</span>
                        </li>
                    @empty
                        <li class="sm:col-span-2"><x-empty-state icon="history" title="No movements yet" /></li>
                    @endforelse
                </ul>
            </section>
        @endif

        <section class="card card-pad lg:col-span-4" aria-labelledby="cat-title">
            <h2 id="cat-title" class="card-title">Units by category</h2>
            <p class="text-sm text-muted">Where your stock sits</p>
            @if ($byCategory->isEmpty())
                <x-empty-state icon="layers" title="No stock yet" text="Add products to see the split." />
            @else
                <div class="mt-4 h-60">
                    <canvas data-chart="doughnut" data-values="{{ json_encode(['labels' => $byCategory->pluck('name'), 'values' => $byCategory->pluck('units')->map(fn ($v) => (int) $v)]) }}"
                            role="img" aria-label="Doughnut chart of units in stock by category: {{ $byCategory->map(fn ($c) => $c->name . ' ' . (int) $c->units)->join(', ') }}"></canvas>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
