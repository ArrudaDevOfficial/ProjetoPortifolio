<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProjectAssignment extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'project_id',
        'employee_id',
        'role_in_project',
        'is_responsible',
    ];

    protected $casts = [
        'is_responsible' => 'boolean',
    ];

    // A atribuição pertence a um projeto
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    // A atribuição pertence a um funcionário
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}