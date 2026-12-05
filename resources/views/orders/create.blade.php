@php
    $catalog = $products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'price' => (float) $p->price, 'stock' => $p->quantity, 'category' => $p->category?->name])->values();
    $old = collect(old('product_ids', []))->map(fn ($id, $i) => ['product' => $id, 'qty' => (int) (old('quantities')[$i] ?? 1)])->values();
    if ($old->isEmpty() && request('product')) { $old = collect([['product' => request('product'), 'qty' => 1]]); }
@endphp
<x-app-layout title="New order">
    <a href="{{ route('orders.index') }}" class="mb-4 inline-flex items-center gap-2 text-sm text-muted hover:text-fg"><x-icon name="arrow-left" class="h-4 w-4" />Orders</a>
    <x-page-header title="New order" eyebrow="Orders" description="Items are reserved from stock as soon as the order is placed." />

    @if ($products->isEmpty())
        <div class="card"><x-empty-state icon="box" title="Nothing in stock" text="There are no products available to order right now." /></div>
    @else
        <form method="POST" action="{{ route('orders.store') }}" class="grid gap-6 lg:grid-cols-3" x-data="orderForm" data-products="{{ $catalog->toJson() }}" data-lines="{{ $old->toJson() }}">
            @csrf
            <section class="card card-pad lg:col-span-2" aria-labelledby="lines-title">
                <h2 id="lines-title" class="card-title">Items</h2>
                <ul class="mt-4 space-y-3">
                    <template x-for="(line, i) in lines" :key="i">
                        <li class="grid gap-3 rounded-xl border border-line bg-well/60 p-3 sm:grid-cols-[1fr_7rem_7rem_auto] sm:items-end">
                            <div>
                                <label :for="'p' + i" class="label text-xs">Product</label>
                                <select :id="'p' + i" name="product_ids[]" x-model="line.product" required class="input">
                                    <option value="">Choose a product</option>
                                    <template x-for="p in products" :key="p.id">
                                        <option :value="p.id" :selected="isSelected(p, line)" x-text="optionLabel(p)"></option>
                                    </template>
                                </select>
                            </div>
                            <div>
                                <label :for="'q' + i" class="label text-xs">Quantity</label>
                                <input :id="'q' + i" name="quantities[]" type="number" min="1" step="1" required x-model.number="line.qty"
                                       class="input" :class="over(line) && 'input-error'" :aria-invalid="over(line) ? 'true' : 'false'">
                            </div>
                            <div class="sm:text-right">
                                <span class="label text-xs">Subtotal</span>
                                <span class="block py-2.5 font-semibold tabular-nums text-fg" x-text="money(lineTotal(line))"></span>
                            </div>
                            <button type="button" class="btn-ghost px-2.5" @click="remove(i)" :aria-label="'Remove line ' + (i + 1)"><x-icon name="trash" class="h-4 w-4" /></button>
                            <p x-show="over(line)" class="field-error sm:col-span-4" x-text="stockMessage(line)"></p>
                        </li>
                    </template>
                </ul>
                <button type="button" class="btn-secondary btn-sm mt-4" @click="add()"><x-icon name="plus" class="h-4 w-4" />Add item</button>
            </section>

            <aside class="card card-pad h-fit space-y-5 lg:sticky lg:top-24">
                <x-field name="name" label="Order name" placeholder="e.g. Front desk restock" maxlength="255" hint="Optional. Shown instead of the order number." />
                <div>
                    <label for="f-notes" class="label">Notes</label>
                    <textarea id="f-notes" name="notes" rows="3" maxlength="500" class="input">{{ old('notes') }}</textarea>
                </div>
                <div class="gold-rule"></div>
                <div class="flex items-end justify-between">
                    <span class="text-sm text-muted">Total</span>
                    <span class="figure text-accent" x-text="money(total)" aria-live="polite">$0.00</span>
                </div>
                <button class="btn-primary w-full" :disabled="!canSubmit">Place order</button>
            </aside>
        </form>
    @endif
</x-app-layout>
