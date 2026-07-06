<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;

class StoreChecklistItemRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('access-project', $this->route('task')->project);
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:255'],
        ];
    }
}
