<?php

namespace App\Http\Requests;

use App\Models\Project;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreQuickTaskRequest extends JsonFormRequest
{
    public function authorize(): bool
    {
        $project = Project::find($this->project_id);

        return $project && Gate::allows('access-project', $project);
    }

    public function rules(): array
    {
        return [
            'project_id' => ['required', 'exists:projects,id'],
            'column_id' => [
                'required',
                Rule::exists('task_columns', 'id')->where('project_id', $this->project_id),
            ],
            'title' => ['required', 'string', 'max:255'],
            'employee_id' => ['required', 'exists:employees,id'],
            'content_type_id' => ['required', 'exists:content_types,id'],
        ];
    }
}
