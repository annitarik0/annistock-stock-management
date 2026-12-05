<x-app-layout title="Profile">
    <x-page-header title="Your profile" eyebrow="Account" description="Update your details, photo and password." />
    <div class="grid gap-6 lg:grid-cols-3">
        <section class="card card-pad text-center" aria-labelledby="photo-title">
            <h2 id="photo-title" class="sr-only">Photo</h2>
            <div class="flex justify-center"><x-avatar :user="$user" size="h-24 w-24 text-2xl" /></div>
            <p class="mt-4 font-semibold tracking-tight text-xl text-fg">{{ $user->name }}</p>
            <p class="text-sm capitalize text-muted">{{ $user->role }}</p>
            <form method="POST" action="{{ route('profile.update-image') }}" enctype="multipart/form-data" class="mt-5 space-y-3 text-left">
                @csrf
                <label for="f-photo" class="label">Change photo</label>
                <input id="f-photo" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp" required class="block w-full text-sm text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-raised file:px-3 file:py-2 file:text-sm file:font-semibold file:text-fg">
                @error('image')<p class="field-error">{{ $message }}</p>@enderror
                <button class="btn-secondary btn-sm w-full">Upload</button>
            </form>
        </section>

        <div class="space-y-6 lg:col-span-2">
            <form method="POST" action="{{ route('profile.update') }}" class="card card-pad space-y-5">
                @csrf @method('PATCH')
                <h2 class="card-title">Details</h2>
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-field name="name" label="Name" :value="$user->name" required autocomplete="name" />
                    <x-field name="email" type="email" label="Email" :value="$user->email" required autocomplete="email" />
                    <div class="sm:col-span-2 sm:max-w-xs">
                        <label for="f-email-pw" class="label">Current password</label>
                        <input id="f-email-pw" name="current_password" type="password" autocomplete="current-password" class="input @error('current_password') input-error @enderror" aria-describedby="email-pw-hint">
                        @error('current_password')<p class="field-error">{{ $message }}</p>@else<p id="email-pw-hint" class="hint">Only needed to change your email.</p>@enderror
                    </div>
                </div>
                <button class="btn-primary">Save details</button>
            </form>

            <form method="POST" action="{{ route('password.update') }}" class="card card-pad space-y-5">
                @csrf @method('PUT')
                <h2 class="card-title">Password</h2>
                @if (session('status') === 'password-updated')<p class="text-sm text-success" role="status">Password updated.</p>@endif
                <div>
                    <label for="f-current" class="label">Current password</label>
                    <input id="f-current" name="current_password" type="password" autocomplete="current-password" class="input @if ($errors->updatePassword->has('current_password')) input-error @endif">
                    @if ($errors->updatePassword->has('current_password'))<p class="field-error">{{ $errors->updatePassword->first('current_password') }}</p>@endif
                </div>
                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="f-new" class="label">New password</label>
                        <input id="f-new" name="password" type="password" autocomplete="new-password" class="input @if ($errors->updatePassword->has('password')) input-error @endif" aria-describedby="pw-hint">
                        @if ($errors->updatePassword->has('password'))<p class="field-error">{{ $errors->updatePassword->first('password') }}</p>@else<p id="pw-hint" class="hint">10+ characters, mixed case, a number and a symbol.</p>@endif
                    </div>
                    <div>
                        <label for="f-confirm" class="label">Confirm new password</label>
                        <input id="f-confirm" name="password_confirmation" type="password" autocomplete="new-password" class="input">
                    </div>
                </div>
                <button class="btn-primary">Update password</button>
            </form>

            @if ($user->isOwner())
                <section class="card card-pad space-y-2">
                    <h2 class="card-title flex items-center gap-2"><x-icon name="shield" class="h-4 w-4" />Owner account</h2>
                    <p class="text-sm text-muted">You are the principal admin. This account keeps the shop running, so it cannot be deleted or turned into an employee.</p>
                </section>
            @elseif ($user->isAdmin())
                <form method="POST" action="{{ route('profile.destroy') }}" class="card card-pad space-y-4 border-danger/40" data-confirm="Delete your account permanently?">
                    @csrf @method('DELETE')
                    <h2 class="card-title text-danger">Delete account</h2>
                    <p class="text-sm text-muted">This removes your account and your orders. The last admin cannot be deleted.</p>
                    <div class="max-w-xs">
                        <label for="f-del" class="label">Confirm with your password</label>
                        <input id="f-del" name="password" type="password" required autocomplete="current-password" class="input">
                        @if ($errors->userDeletion->has('password'))<p class="field-error">{{ $errors->userDeletion->first('password') }}</p>@endif
                    </div>
                    <button class="btn-danger">Delete my account</button>
                </form>
            @endif
        </div>
    </div>
</x-app-layout>
