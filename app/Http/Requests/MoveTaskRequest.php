<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MoveTaskRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        $task = $this->route('task');

        if (!Gate::allows('access-project', $task->project)) {
            return false;
        }

        $employee = $this->user();
        if (!in_array($employee->role, ['admin', 'manager']) && $task->employee_id !== $employee->id) {
            return false;
        }

        return true;
    }

    public function rules(): array
    {
        $task = $this->route('task');

        return [
            'column_id' => [
                'required',
                Rule::exists('task_columns', 'id')->where('project_id', $task->project_id),
            ],
            'position' => ['required', 'integer', 'min:0'],
        ];
    }
}
