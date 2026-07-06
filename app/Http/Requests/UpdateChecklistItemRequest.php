<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class UpdateChecklistItemRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access-project', $this->route('item')->task->project);
    }

    public function rules(): array
    {
        return [
            'is_done' => ['sometimes', 'boolean'],
            'description' => ['sometimes', 'string', 'max:255'],
        ];
    }
}
