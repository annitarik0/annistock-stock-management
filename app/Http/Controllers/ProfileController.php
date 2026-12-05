<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProfileUpdateRequest;
use App\Models\User;
use App\Support\ImageUpload;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        return view('profile.edit', [
            'user' => $request->user(),
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $user = $request->user();
        $user->fill($request->safe()->only(['name', 'email']));

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        if ($request->hasFile('image')) {
            $this->replaceImage($user, $request->file('image'));
        }

        $user->save();

        return Redirect::route('profile.edit')->with('success', 'Profile updated successfully.');
    }

    /**
     * Update the user's profile image.
     */
    public function updateImage(Request $request): RedirectResponse
    {
        $request->validate([
            'image' => ['required', ...ImageUpload::RULES],
        ]);

        $user = $request->user();
        $this->replaceImage($user, $request->file('image'));
        $user->save();

        return Redirect::route('profile.edit')->with('success', 'Profile image updated successfully.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        // Only allow admin users to delete their accounts
        if (! $request->user()->isAdmin()) {
            return Redirect::route('profile.edit')
                ->with('error', 'You do not have permission to delete your account.');
        }

        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        if ($user->isOwner()) {
            return Redirect::route('profile.edit')
                ->with('error', 'The owner account cannot be deleted.');
        }

        if (User::where('role', 'admin')->count() <= 1) {
            return Redirect::route('profile.edit')
                ->with('error', 'You are the last admin, so this account cannot be deleted.');
        }

        ImageUpload::delete($user->image);

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/')->with('success', 'Your account has been deleted.');
    }

    private function replaceImage(User $user, UploadedFile $file): void
    {
        ImageUpload::delete($user->image);
        $user->image = ImageUpload::store($file, 'profile_images');
    }
}
