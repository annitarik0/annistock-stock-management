@php($isAdmin = auth()->user()->isAdmin())
<x-app-layout title="Products">
    <x-page-header title="Products" eyebrow="Catalog" :description="$isAdmin ? 'Everything you stock, with live quantities.' : 'Browse what is in stock and add it to an order.'">
        <x-slot:actions>
            @if ($isAdmin)
                <a href="{{ route('products.create') }}" class="btn-primary"><x-icon name="plus" class="h-4 w-4" />Add product</a>
            @else
                <a href="{{ route('orders.create') }}" class="btn-primary"><x-icon name="cart" class="h-4 w-4" />New order</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Filters --}}
    <form method="GET" action="{{ route('products.index') }}" class="card mb-5 flex flex-col gap-4 p-4 lg:flex-row lg:items-center">
        <nav class="flex flex-wrap gap-2" aria-label="Stock filter">
            @foreach ([null => ['All', $counts['all']], 'available' => ['In stock', null], 'low' => ['Low stock', $counts['low']], 'out' => ['Out of stock', $counts['out']]] as $key => [$label, $count])
                <a href="{{ route('products.index', array_filter(['stock' => $key ?: null, 'category' => $categoryId, 'q' => $term ?: null])) }}"
                   class="chip" @if ($filter === ($key ?: null)) aria-current="true" @endif>
                    {{ $label }}@if (! is_null($count))<span class="tabular-nums">{{ $count }}</span>@endif
                </a>
            @endforeach
        </nav>
        <div class="flex flex-1 flex-col gap-2 sm:flex-row lg:justify-end">
            @if ($filter)<input type="hidden" name="stock" value="{{ $filter }}">@endif
            <label for="p-q" class="sr-only">Search products</label>
            <input id="p-q" name="q" value="{{ $term }}" type="search" placeholder="Search by name" class="input sm:max-w-xs">
            <label for="p-cat" class="sr-only">Category</label>
            <select id="p-cat" name="category" class="input sm:max-w-[13rem]" data-autosubmit>
                <option value="">All categories</option>
                @foreach ($categories as $c)
                    <option value="{{ $c->id }}" @selected($categoryId === $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
            <button class="btn-secondary"><x-icon name="filter" class="h-4 w-4" />Apply</button>
        </div>
    </form>

    @if ($products->isEmpty())
        <div class="card">
            <x-empty-state icon="box" title="No products found" text="Try another filter or search term.">
                @if ($isAdmin)<a href="{{ route('products.create') }}" class="btn-primary">Add a product</a>@endif
            </x-empty-state>
        </div>
    @else
        <ul class="stagger grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($products as $p)
                <li class="card lift group flex flex-col overflow-hidden">
                    <a href="{{ route('products.show', $p) }}" class="flex flex-1 gap-4 p-5">
                        <span class="grid h-16 w-16 shrink-0 place-items-center overflow-hidden rounded-xl border border-line bg-well text-muted">
                            @if ($p->image_url)
                                <img src="{{ $p->image_url }}" alt="" class="h-full w-full object-cover" loading="lazy">
                            @else
                                <x-icon name="box" class="h-6 w-6" />
                            @endif
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-xs font-semibold uppercase tracking-wider text-muted">{{ $p->category?->name ?? 'Uncategorised' }}</span>
                            <span class="mt-0.5 block font-semibold tracking-tight text-lg leading-snug text-fg group-hover:text-accent">{{ $p->name }}</span>
                            <span class="mt-2 block"><x-stock-badge :product="$p" /></span>
                        </span>
                    </a>
                    <div class="flex items-center justify-between border-t border-line px-5 py-3">
                        <span class="font-semibold tracking-tight text-xl tabular-nums text-fg">{{ $p->formatted_price }}</span>
                        @if ($isAdmin)
                            <span class="flex gap-1">
                                <a href="{{ route('stock.create', $p) }}" class="btn-ghost btn-sm">Stock</a>
                                <a href="{{ route('products.edit', $p) }}" class="btn-ghost btn-sm"><x-icon name="edit" class="h-4 w-4" /><span class="sr-only">Edit {{ $p->name }}</span></a>
                            </span>
                        @else
                            <span class="text-xs text-muted">min. {{ $p->min_stock }}</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
        <div class="mt-6">{{ $products->links() }}</div>
    @endif
</x-app-layout>
