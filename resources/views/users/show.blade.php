<x-app-layout :title="$user->name">
    <a href="{{ route('users.index') }}" class="mb-4 inline-flex items-center gap-2 text-sm text-muted hover:text-fg"><x-icon name="arrow-left" class="h-4 w-4" />Users</a>
    <div class="mb-7 flex flex-col gap-5 sm:flex-row sm:items-center">
        <x-avatar :user="$user" size="h-16 w-16 text-lg" />
        <div class="flex-1">
            <h1 class="text-3xl font-semibold">{{ $user->name }}</h1>
            <p class="text-muted">{{ $user->email }} · <span class="capitalize">{{ $user->role }}</span> · joined {{ $user->created_at?->format('M Y') }}</p>
        </div>
        @if (! $user->isOwner() || $user->is(auth()->user()))
            <a href="{{ route('users.edit', $user) }}" class="btn-secondary"><x-icon name="edit" class="h-4 w-4" />Edit</a>
        @else
            <span class="badge border-fg bg-fg text-white"><x-icon name="shield" class="h-3.5 w-3.5" />Owner</span>
        @endif
    </div>
    <section class="card card-pad" aria-labelledby="u-orders">
        <h2 id="u-orders" class="card-title">Recent orders <span class="text-muted">({{ $user->orders_count }})</span></h2>
        <ul class="mt-4 divide-y divide-line/60">
            @forelse ($orders as $o)
                <li><a href="{{ route('orders.show', $o) }}" class="flex items-center gap-3 rounded-lg px-2 py-3 hover:bg-raised/50">
                    <span class="flex-1 text-fg">{{ $o->getDisplayName() }} <span class="text-xs text-muted">· {{ $o->created_at->format('d M Y') }}</span></span>
                    <span class="tabular-nums">${{ number_format($o->total_amount, 2) }}</span>
                    <x-status-badge :status="$o->status" />
                </a></li>
            @empty
                <li><x-empty-state icon="cart" title="No orders yet" /></li>
            @endforelse
        </ul>
    </section>
</x-app-layout>
