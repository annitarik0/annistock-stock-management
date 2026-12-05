@php($editing = $user->exists)
<x-app-layout :title="$editing ? 'Edit ' . $user->name : 'Add user'">
    <a href="{{ route('users.index') }}" class="mb-4 inline-flex items-center gap-2 text-sm text-muted hover:text-fg"><x-icon name="arrow-left" class="h-4 w-4" />Users</a>
    <x-page-header :title="$editing ? 'Edit user' : 'Add user'" eyebrow="Administration" />

    <form method="POST" action="{{ $editing ? route('users.update', $user) : route('users.store') }}" enctype="multipart/form-data" class="grid gap-6 lg:grid-cols-3">
        @csrf
        @if ($editing) @method('PUT') @endif
        <section class="card card-pad space-y-5 lg:col-span-2">
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="name" label="Full name" :value="$user->name" required maxlength="255" autocomplete="off" />
                <x-field name="email" type="email" label="Email" :value="$user->email" required autocomplete="off" />
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-field name="password" type="password" :label="$editing ? 'New password' : 'Password'" :required="! $editing" autocomplete="new-password"
                         hint="{{ $editing ? 'Leave empty to keep the current password. ' : '' }}10+ characters with upper and lower case, a number and a symbol." />
                <x-field name="password_confirmation" type="password" label="Confirm password" :required="! $editing" autocomplete="new-password" />
            </div>
        </section>
        <section class="card card-pad space-y-5">
            @if ($user->isOwner())
                <input type="hidden" name="role" value="admin">
                <div class="flex items-start gap-3 rounded-2xl bg-fg/[.04] p-4 ring-1 ring-line">
                    <x-icon name="shield" class="mt-0.5 h-5 w-5 shrink-0 text-fg" />
                    <p class="text-sm text-muted"><span class="block font-semibold text-fg">Owner account</span>The principal admin. It always stays an admin and cannot be deleted.</p>
                </div>
            @else
            <fieldset>
                <legend class="label">Role</legend>
                <div class="mt-2 space-y-2">
                    @foreach (['employee' => 'Browses products and places orders.', 'admin' => 'Full access to stock, orders and users.'] as $role => $desc)
                        <label class="flex cursor-pointer gap-3 rounded-xl border border-line p-3 has-[:checked]:border-accent has-[:checked]:bg-accent/10">
                            <input type="radio" name="role" value="{{ $role }}" @checked(old('role', $user->role ?? 'employee') === $role) class="mt-1 border-line-strong bg-well text-accent focus:ring-accent/40 focus:ring-offset-white">
                            <span><span class="block font-semibold capitalize text-fg">{{ $role }}</span><span class="block text-sm text-muted">{{ $desc }}</span></span>
                        </label>
                    @endforeach
                </div>
                @error('role')<p class="field-error">{{ $message }}</p>@enderror
            </fieldset>
            @endif
            <div>
                <label for="f-image" class="label">Photo</label>
                <input id="f-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="block w-full text-sm text-muted file:mr-3 file:rounded-lg file:border-0 file:bg-raised file:px-3 file:py-2 file:text-sm file:font-semibold file:text-fg">
                @error('image')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-2 pt-2">
                <button class="btn-primary flex-1">{{ $editing ? 'Save changes' : 'Create user' }}</button>
                <a href="{{ route('users.index') }}" class="btn-ghost">Cancel</a>
            </div>
        </section>
    </form>

    @if ($editing && ! $user->is(auth()->user()) && ! $user->isOwner())
        <form method="POST" action="{{ route('users.destroy', $user) }}" class="mt-6" onsubmit="return confirm('Delete {{ addslashes($user->name) }}? Their orders are deleted too.')">
            @csrf @method('DELETE')
            <button class="btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" />Delete user</button>
        </form>
    @endif
</x-app-layout>
