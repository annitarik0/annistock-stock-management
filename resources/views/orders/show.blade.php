@php
    $isAdmin = auth()->user()->isAdmin();
    $labels = ['processing' => 'Start processing', 'completed' => 'Mark completed', 'cancelled' => 'Cancel order'];
    $steps = ['pending', 'processing', 'completed'];
    $reached = $order->status === 'cancelled' ? -1 : array_search($order->status, $steps);
@endphp
<x-app-layout :title="$order->getDisplayName()">
    <a href="{{ route('orders.index') }}" class="mb-4 inline-flex items-center gap-2 text-sm text-muted hover:text-fg"><x-icon name="arrow-left" class="h-4 w-4" />Orders</a>
    <x-page-header :title="$order->getDisplayName()" :eyebrow="'Order #' . $order->id . ' · ' . $order->created_at->format('d M Y, H:i')">
        <x-slot:actions>
            <x-status-badge :status="$order->status" class="px-3 py-1 text-sm" />
            @if ($order->status === 'completed')
                <a href="{{ route('orders.purchase-order', $order) }}" class="btn-secondary" data-no-progress><x-icon name="download" class="h-4 w-4" />Purchase order PDF</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    {{-- Progress --}}
    <ol class="card mb-6 grid grid-cols-3 gap-2 p-4 sm:p-5" aria-label="Order progress">
        @foreach ($steps as $i => $step)
            @php($done = $reached !== false && $reached >= $i)
            <li class="flex items-center gap-3" @if ($order->status === $step) aria-current="step" @endif>
                <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full border text-sm font-semibold {{ $done ? 'border-accent bg-accent text-white' : 'border-line-strong text-muted' }}">
                    @if ($done)<x-icon name="check" class="h-4 w-4" />@else{{ $i + 1 }}@endif
                </span>
                <span class="text-sm font-medium {{ $done ? 'text-fg' : 'text-muted' }}">{{ ucfirst($step) }}</span>
                @if (! $loop->last)<span class="hidden h-px flex-1 sm:block {{ $done && $reached > $i ? 'bg-accent' : 'bg-line' }}"></span>@endif
            </li>
        @endforeach
    </ol>
    @if ($order->status === 'cancelled')
        <p class="-mt-3 mb-6 text-sm text-danger">This order was cancelled and its items were returned to stock.</p>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card card-pad lg:col-span-2" aria-labelledby="items-title">
            <h2 id="items-title" class="card-title">Items</h2>
            <div class="table-wrap mt-4">
                <table class="table">
                    <thead><tr><th scope="col">Product</th><th scope="col" class="text-right">Unit price</th><th scope="col" class="text-right">Qty</th><th scope="col" class="text-right">Subtotal</th></tr></thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            <tr>
                                <td>@if ($item->product)<a href="{{ route('products.show', $item->product) }}" class="font-medium text-fg hover:text-accent">{{ $item->product->name }}</a>@else<span class="text-muted">Removed product</span>@endif</td>
                                <td class="text-right tabular-nums text-muted">${{ number_format($item->price, 2) }}</td>
                                <td class="text-right tabular-nums">{{ $item->quantity }}</td>
                                <td class="text-right font-semibold tabular-nums text-fg">${{ number_format($item->subtotal, 2) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr><td colspan="3" class="px-5 pt-4 text-right text-sm text-muted sm:px-6">Total</td><td class="px-5 pt-4 text-right font-semibold tracking-tight text-2xl tabular-nums text-accent sm:px-6">${{ number_format($order->total_amount, 2) }}</td></tr>
                    </tfoot>
                </table>
            </div>
        </section>

        <aside class="space-y-6">
            <section class="card card-pad" aria-labelledby="details-title">
                <h2 id="details-title" class="card-title">Details</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-muted">Placed by</dt><dd class="text-right text-fg">{{ $order->user?->name ?? '—' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-muted">Created</dt><dd class="text-right text-fg">{{ $order->created_at->format('d M Y, H:i') }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-muted">Last update</dt><dd class="text-right text-fg">{{ $order->updated_at->diffForHumans() }}</dd></div>
                </dl>
                @if ($order->notes)
                    <p class="mt-4 rounded-lg bg-well p-3 text-sm text-muted">{{ $order->notes }}</p>
                @endif
            </section>

            @if ($allowedStatuses)
                <section class="card card-pad" aria-labelledby="actions-title">
                    <h2 id="actions-title" class="card-title">Next step</h2>
                    <p class="mt-1 text-sm text-muted">{{ $isAdmin ? 'Completed and cancelled orders are final.' : 'You can cancel this order while it is pending.' }}</p>
                    <div class="mt-4 space-y-2">
                        @foreach ($allowedStatuses as $next)
                            <form method="POST" action="{{ route('orders.update', $order) }}"
                                  @if ($next === 'cancelled') data-confirm="Cancel this order? Its items go back to stock and this cannot be undone." @endif>
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $next }}">
                                <button class="{{ $next === 'cancelled' ? 'btn-danger' : 'btn-primary' }} w-full">{{ $labels[$next] }}</button>
                            </form>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($isAdmin)
                <form method="POST" action="{{ route('orders.destroy', $order) }}"
                      data-confirm="Delete this order? {{ in_array($order->status, ['pending', 'processing']) ? 'Its items go back to stock.' : 'Stock will not change.' }}">
                    @csrf @method('DELETE')
                    <button class="btn-ghost btn-sm w-full text-danger hover:text-danger"><x-icon name="trash" class="h-4 w-4" />Delete order</button>
                </form>
            @endif
        </aside>
    </div>
</x-app-layout>
