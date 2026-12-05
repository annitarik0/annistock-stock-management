<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Throwable;

class PasswordResetLinkController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password', ['enabled' => config('auth.reset_by_email')]);
    }

    /**
     * Always answer the same way, whether or not the email exists.
     */
    public function store(Request $request): RedirectResponse
    {
        // Without a real mailer the link would only land in the log file.
        abort_unless(config('auth.reset_by_email'), 404);

        $request->validate(['email' => ['required', 'email']]);

        try {
            Password::sendResetLink($request->only('email'));
        } catch (Throwable $e) {
            Log::error('Password reset link could not be sent', ['error' => $e->getMessage()]);
        }

        return back()->with('status', 'If an account exists for that email, a reset link is on its way.');
    }
}
