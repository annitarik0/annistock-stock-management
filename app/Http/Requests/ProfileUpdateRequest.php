<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\ImageUpload;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            // The email is the login and the password-reset address, so changing it
            // needs the current password.
            'current_password' => [
                Rule::requiredIf(fn () => strtolower((string) $this->input('email')) !== strtolower($this->user()->email)),
                'nullable',
                'current_password',
            ],
            'image' => ['nullable', ...ImageUpload::RULES],
        ];
    }
}
