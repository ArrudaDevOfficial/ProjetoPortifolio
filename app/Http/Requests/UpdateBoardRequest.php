<?php

namespace App\Http\Requests;

class UpdateBoardRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        return true; // gated by the role:admin,manager route middleware
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }
}
