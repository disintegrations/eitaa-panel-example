<?php

namespace App\Http\Requests\Eitaa;

use App\Models\EitaaAccountLoginAttempt;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CompleteEitaaAccountSignupRequest extends FormRequest
{
    public function authorize(): bool
    {
        $attempt = $this->route('eitaaAccountLoginAttempt');

        return $attempt instanceof EitaaAccountLoginAttempt
            && $this->user()?->is($attempt->user);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:32'],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}
