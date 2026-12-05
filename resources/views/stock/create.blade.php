<x-app-layout :title="'Stock · ' . $product->name">
    <a href="{{ route('products.show', $product) }}" class="mb-4 inline-flex items-center gap-2 text-sm text-muted hover:text-fg"><x-icon name="arrow-left" class="h-4 w-4" />{{ $product->name }}</a>
    <x-page-header title="Restock or adjust" :eyebrow="$product->name" description="Every change is written to the movement history with your name and the reason." />

    <div class="grid gap-6 lg:grid-cols-3" x-data="stockForm" data-mode="{{ old('mode', 'in') === 'adjust' ? 'adjust' : 'in' }}" data-qty="{{ (int) old('quantity', 0) }}" data-current="{{ $product->quantity }}">
        <form method="POST" action="{{ route('stock.store', $product) }}" class="card card-pad space-y-6 lg:col-span-2">
            @csrf
            <fieldset>
                <legend class="label">What happened?</legend>
                <div class="mt-2 grid gap-3 sm:grid-cols-2">
                    <label class="flex cursor-pointer gap-3 rounded-xl border p-4 transition" :class="mode === 'in' ? 'border-accent bg-accent/10' : 'border-line hover:border-line-strong'">
                        <input type="radio" name="mode" value="in" x-model="mode" class="mt-1 border-line-strong bg-well text-accent focus:ring-accent/40 focus:ring-offset-white">
                        <span><span class="block font-semibold text-fg">Goods received</span><span class="block text-sm text-muted">Add units from a delivery.</span></span>
                    </label>
                    <label class="flex cursor-pointer gap-3 rounded-xl border p-4 transition" :class="mode === 'adjust' ? 'border-accent bg-accent/10' : 'border-line hover:border-line-strong'">
                        <input type="radio" name="mode" value="adjust" x-model="mode" class="mt-1 border-line-strong bg-well text-accent focus:ring-accent/40 focus:ring-offset-white">
                        <span><span class="block font-semibold text-fg">Stock count</span><span class="block text-sm text-muted">Set the quantity you counted (damage, loss, stocktake).</span></span>
                    </label>
                </div>
            </fieldset>

            <div>
                <label for="f-quantity" class="label" x-text="mode === 'in' ? 'Units received' : 'Counted quantity'">Quantity</label>
                <input id="f-quantity" name="quantity" type="number" min="0" step="1" required x-model.number="qty"
                       class="input max-w-xs @error('quantity') input-error @enderror" @error('quantity') aria-invalid="true" aria-describedby="q-err" @enderror>
                @error('quantity')<p id="q-err" class="field-error">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="f-reason" class="label">Reason</label>
                <input id="f-reason" name="reason" maxlength="255" value="{{ old('reason') }}" class="input" placeholder="e.g. Supplier delivery #4521, damaged in transit">
            </div>

            <div class="flex gap-2">
                <button class="btn-primary">Save movement</button>
                <a href="{{ route('products.show', $product) }}" class="btn-ghost">Cancel</a>
            </div>
        </form>

        <aside class="card card-pad" aria-live="polite">
            <p class="eyebrow">Preview</p>
            <div class="mt-4 flex items-end gap-4">
                <div><p class="text-sm text-muted">Now</p><p class="figure">{{ $product->quantity }}</p></div>
                <x-icon name="arrow-right" class="mb-3 h-5 w-5 text-accent" />
                <div><p class="text-sm text-muted">After</p><p class="figure text-accent" x-text="after">{{ $product->quantity }}</p></div>
            </div>
            <p class="mt-4 text-sm text-muted">Minimum level: {{ $product->min_stock }} units.</p>
        </aside>
    </div>
</x-app-layout>
