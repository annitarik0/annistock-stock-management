<x-guest-layout>
    <p class="text-sm font-medium text-accent">Welcome back</p>
    <h1 class="mt-1.5 text-[2rem] font-semibold leading-tight" style="letter-spacing:-0.035em">Sign in to ANNISTOCK</h1>
    <p class="mt-2 text-muted">Pick up where you left off: stock, orders and restocking.</p>

    @if (session('status'))
        <p class="mt-6 rounded-xl border border-info/40 bg-info/10 px-4 py-3 text-sm text-fg" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}" class="signin-form mt-8 space-y-5" novalidate>
        @csrf
        <div>
            <label for="f-email" class="label">Email</label>
            <div class="input-icon">
                <x-icon name="mail" class="h-[18px] w-[18px]" />
                <input id="f-email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       placeholder="you@company.com"
                       @error('email') aria-invalid="true" aria-describedby="f-email-error" @enderror
                       class="input @error('email') input-error @enderror">
            </div>
            @error('email')<p id="f-email-error" class="field-error">{{ $message }}</p>@enderror
        </div>

        <div x-data="{ show: false }">
            <div class="mb-1.5 flex items-center justify-between">
                <label for="f-password" class="label mb-0">Password</label>
                <a href="{{ route('password.request') }}" class="text-sm font-medium text-accent hover:text-accent-hover">Forgot password?</a>
            </div>
            <div class="input-icon">
                <x-icon name="lock" class="h-[18px] w-[18px]" />
                <input id="f-password" name="password" :type="show ? 'text' : 'password'" type="password" required autocomplete="current-password"
                       class="input pr-12 @error('password') input-error @enderror">
                <button type="button" @click="show = !show" :aria-pressed="show.toString()" aria-controls="f-password"
                        class="absolute right-1.5 top-1/2 grid h-9 w-9 -translate-y-1/2 place-items-center rounded-lg text-muted transition hover:bg-well hover:text-fg">
                    <span class="sr-only" x-text="show ? 'Hide password' : 'Show password'">Show password</span>
                    <x-icon name="eye" class="h-[18px] w-[18px]" x-show="!show" />
                    <x-icon name="eye-off" class="h-[18px] w-[18px]" x-show="show" x-cloak />
                </button>
            </div>
            @error('password')<p class="field-error">{{ $message }}</p>@enderror
        </div>

        <label class="flex items-center gap-2.5 text-sm text-muted">
            <input type="checkbox" name="remember" class="h-4 w-4 rounded border-line-strong bg-well text-accent focus:ring-accent/40 focus:ring-offset-white">
            Keep me signed in
        </label>

        <button class="btn-primary btn-sheen w-full text-[15px]">Sign in <x-icon name="arrow-right" class="h-4 w-4" /></button>
    </form>

    <p class="signin-note mt-6 text-center text-[13px] text-muted">No account yet? Accounts are created by an administrator.</p>
</x-guest-layout>
