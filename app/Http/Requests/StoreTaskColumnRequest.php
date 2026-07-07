<?php

namespace App\Http\Requests;

class StoreTaskColumnRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        return true; // gated by the role:admin,manager route middleware
    }

    public function rules(): array
    {
        return [
            'project_id' => ['nullable', 'required_without:board_id', 'prohibits:board_id', 'exists:projects,id'],
            'board_id' => ['nullable', 'required_without:project_id', 'exists:boards,id'],
            'title' => ['required', 'string', 'max:255'],
            'color' => ['nullable', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ];
    }
}
