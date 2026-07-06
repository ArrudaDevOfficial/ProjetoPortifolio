<?php

namespace App\Http\Requests;

class UpdateTaskColumnRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        return true; // gated by the role:admin,manager route middleware
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
        ];
    }
}
