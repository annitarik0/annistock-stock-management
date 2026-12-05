<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::withCount('orders')->orderBy('name')->paginate(15);

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['role' => 'employee'])]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(10)->mixedCase()->numbers()->symbols()],
            'role' => ['required', Rule::in(['employee', 'admin'])],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        if ($request->hasFile('image')) {
            $data['image'] = 'storage/' . $request->file('image')->store('profile_images', 'public');
        }

        $user = User::create($data);
        Notification::log('User created', sprintf('%s joined as %s', $user->name, $user->role), 'success', route('users.index', [], false));

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function show(User $user)
    {
        $user->loadCount('orders');
        $orders = $user->orders()->latest()->take(8)->get();

        return view('users.show', compact('user', 'orders'));
    }

    public function edit(Request $request, User $user)
    {
        $this->guardOwner($request, $user);

        return view('users.form', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        $this->guardOwner($request, $user);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'confirmed', Password::min(10)->mixedCase()->numbers()->symbols()],
            'role' => ['required', Rule::in(['employee', 'admin'])],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ]);

        if ($user->isOwner() && $data['role'] !== 'admin') {
            return back()->withErrors(['role' => 'The owner account always stays an admin.'])->withInput();
        }

        if ($user->isAdmin() && $data['role'] !== 'admin' && User::where('role', 'admin')->count() <= 1) {
            return back()->withErrors(['role' => 'At least one admin must remain.'])->withInput();
        }

        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        if ($request->hasFile('image')) {
            $this->deleteImage($user);
            $data['image'] = 'storage/' . $request->file('image')->store('profile_images', 'public');
        }

        $user->update($data);

        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->isOwner()) {
            return back()->with('error', 'The owner account cannot be deleted.');
        }

        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account here.');
        }

        if ($user->isAdmin() && User::where('role', 'admin')->count() <= 1) {
            return back()->with('error', 'At least one admin must remain.');
        }

        $name = $user->name;
        $this->deleteImage($user);
        $user->delete();
        Notification::log('User deleted', sprintf('%s was removed', $name), 'danger');

        return redirect()->route('users.index')->with('success', 'User deleted.');
    }

    /**
     * Only the owner may edit the owner account.
     */
    private function guardOwner(Request $request, User $user): void
    {
        abort_if($user->isOwner() && ! $user->is($request->user()), 403, 'Only the owner can change the owner account.');
    }

    private function deleteImage(User $user): void
    {
        if ($user->image && str_starts_with($user->image, 'storage/')) {
            Storage::disk('public')->delete(substr($user->image, strlen('storage/')));
        }
    }
}
