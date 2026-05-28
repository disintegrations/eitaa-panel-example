<?php

namespace App\Http\Requests\Eitaa;

use App\Models\EitaaConversation;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class SendEitaaMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        $conversation = $this->route('eitaaConversation');

        return $conversation instanceof EitaaConversation
            && $this->user()?->can('update', $conversation);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:4096'],
        ];
    }
}
