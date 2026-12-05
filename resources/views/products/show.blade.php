@php($isAdmin = auth()->user()->isAdmin())
<x-app-layout :title="$product->name">
    <a href="{{ route('products.index') }}" class="mb-4 inline-flex items-center gap-2 text-sm text-muted hover:text-fg"><x-icon name="arrow-left" class="h-4 w-4" />Products</a>
    <x-page-header :title="$product->name" :eyebrow="$product->category?->name ?? 'Uncategorised'">
        <x-slot:actions>
            @if ($isAdmin)
                <a href="{{ route('products.edit', $product) }}" class="btn-secondary"><x-icon name="edit" class="h-4 w-4" />Edit</a>
                <a href="{{ route('stock.create', $product) }}" class="btn-primary"><x-icon name="layers" class="h-4 w-4" />Restock or adjust</a>
            @elseif (! $product->isOutOfStock())
                <a href="{{ route('orders.create', ['product' => $product->id]) }}" class="btn-primary"><x-icon name="cart" class="h-4 w-4" />Order this</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card overflow-hidden">
            <div class="grid aspect-[4/3] place-items-center bg-well text-muted">
                @if ($product->image_url)
                    <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="h-full w-full object-cover">
                @else
                    <x-icon name="image" class="h-10 w-10" />
                @endif
            </div>
            <div class="card-pad">
                <p class="eyebrow">Unit price</p>
                <p class="figure mt-1">{{ $product->formatted_price }}</p>
                @if ($product->description)
                    <p class="mt-4 text-sm text-muted">{{ $product->description }}</p>
                @endif
            </div>
        </section>

        <section class="card card-pad lg:col-span-2" aria-labelledby="stock-title">
            <h2 id="stock-title" class="card-title">Stock level</h2>
            @php($pct = $product->min_stock > 0 ? min(100, round($product->quantity / max(1, $product->min_stock * 2) * 100)) : 100)
            <dl class="mt-5 grid grid-cols-2 gap-4 sm:grid-cols-4">
                <div class="rounded-xl bg-well p-4"><dt class="eyebrow">On hand</dt><dd class="figure mt-1 text-2xl">{{ $product->quantity }}</dd></div>
                <div class="rounded-xl bg-well p-4"><dt class="eyebrow">Minimum</dt><dd class="figure mt-1 text-2xl">{{ $product->min_stock }}</dd></div>
                <div class="rounded-xl bg-well p-4"><dt class="eyebrow">Value</dt><dd class="figure mt-1 text-2xl">${{ number_format($product->quantity * $product->price, 0) }}</dd></div>
                <div class="rounded-xl bg-well p-4"><dt class="eyebrow">Status</dt><dd class="mt-2"><x-stock-badge :product="$product" /></dd></div>
            </dl>
            <div class="mt-6">
                <div class="relative h-2.5 overflow-hidden rounded-full bg-well" role="img" aria-label="{{ $product->quantity }} units against a minimum of {{ $product->min_stock }}">
                    <div class="h-full rounded-full {{ $product->stock_status === 'ok' ? 'bg-success' : ($product->stock_status === 'low' ? 'bg-warning' : 'bg-danger') }}" style="width: {{ max(2, $pct) }}%"></div>
                    <div class="absolute inset-y-0 left-1/2 w-0.5 bg-fg/60" title="Minimum"></div>
                </div>
                <p class="mt-2 text-xs text-muted">The line marks the minimum level. Below it, the product shows as low stock.</p>
            </div>
        </section>
    </div>

    @if ($isAdmin && $movements)
        <section class="card card-pad mt-6" aria-labelledby="hist-title">
            <div class="flex items-center justify-between">
                <h2 id="hist-title" class="card-title">Movement history</h2>
                <a href="{{ route('stock.create', $product) }}" class="btn-ghost btn-sm"><x-icon name="plus" class="h-4 w-4" />Record movement</a>
            </div>
            @if ($movements->isEmpty())
                <x-empty-state icon="history" title="No movements recorded" text="Restocks, adjustments and orders will appear here." />
            @else
                <div class="table-wrap mt-4">
                    <table class="table">
                        <thead><tr><th scope="col">Date</th><th scope="col">Type</th><th scope="col">Reason</th><th scope="col">By</th><th scope="col" class="text-right">Change</th><th scope="col" class="text-right">Stock after</th></tr></thead>
                        <tbody>
                            @foreach ($movements as $m)
                                <tr>
                                    <td class="whitespace-nowrap text-muted">{{ $m->created_at->format('d M Y, H:i') }}</td>
                                    <td>@include('stock._type', ['type' => $m->type])</td>
                                    <td class="text-fg">
                                        {{ $m->reason }}
                                        @if ($m->order)<a href="{{ route('orders.show', $m->order) }}" class="ml-1 text-accent underline decoration-accent/50 underline-offset-2 hover:decoration-accent">{{ $m->order->getDisplayName() }}</a>@endif
                                    </td>
                                    <td class="text-muted">{{ $m->user?->name ?? '—' }}</td>
                                    <td class="text-right font-semibold tabular-nums {{ $m->quantity >= 0 ? 'text-success' : 'text-danger' }}">{{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}</td>
                                    <td class="text-right tabular-nums text-fg">{{ $m->stock_after }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="mt-4">{{ $movements->links() }}</div>
            @endif
        </section>

        <form method="POST" action="{{ route('products.destroy', $product) }}" class="mt-6 flex justify-end"
              data-confirm="Delete {{ $product->name }}? This cannot be undone.">
            @csrf @method('DELETE')
            <button class="btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" />Delete product</button>
        </form>
    @endif
</x-app-layout>
