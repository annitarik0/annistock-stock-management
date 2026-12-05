<x-guest-layout>
    <h1 class="text-3xl font-semibold">Reset your password</h1>
    @if (! $enabled)
    <p class="mt-2 text-muted">Password reset by email is not available on this site. Ask an administrator to set a new password for you.</p>
    @else
    <p class="mt-2 text-muted">Enter your email and we will send you a link to choose a new password.</p>

    @if (session('status'))
        <p class="mt-6 rounded-lg border border-success/40 bg-success/10 px-4 py-3 text-sm text-fg" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5">
        @csrf
        <x-field name="email" type="email" label="Email" autocomplete="email" autofocus required />
        <button class="btn-primary w-full">Send reset link</button>
    </form>
    @endif
    <a href="{{ route('login') }}" class="mt-8 inline-flex items-center gap-2 text-sm font-medium text-accent hover:text-accent-hover"><x-icon name="arrow-left" class="h-4 w-4" />Back to sign in</a>
</x-guest-layout>
