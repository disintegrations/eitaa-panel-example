<?php

namespace App\Http\Requests\Eitaa;

use App\Models\EitaaAccount;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StartEitaaConversationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $account = $this->route('eitaaAccount');

        return $account instanceof EitaaAccount
            && $this->user()?->can('update', $account);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'mode' => ['required', Rule::in(['username', 'phone'])],
            'identifier' => ['required', 'string', 'max:255'],
        ];
    }
}
