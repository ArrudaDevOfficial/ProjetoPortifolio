<?php

namespace App\Http\Requests;

use App\Models\TaskColumn;
use Illuminate\Support\Facades\Gate;

class StoreQuickTaskRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        $column = TaskColumn::find($this->column_id);

        if (!$column) {
            return false;
        }

        return Gate::allows('access-project', $column->project);
    }

    public function rules(): array
    {
        $column = TaskColumn::find($this->column_id);
        $isStandalone = $column && $column->board_id !== null;

        return [
            'column_id' => ['required', 'exists:task_columns,id'],
            'title' => ['required', 'string', 'max:255'],
            'employee_id' => ['required', 'exists:employees,id'],
            'content_type_id' => $isStandalone
                ? ['prohibited']
                : ['required', 'exists:content_types,id'],
        ];
    }
}
