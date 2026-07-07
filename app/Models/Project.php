<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Project extends Model
{
    use HasFactory;

    protected $fillable = [
        'client_id',
        'title',
        'description',
        'start_date',
        'end_date',
        'status',
        'client_approval_status',
        'approved_at',
    ];

    protected $casts = [
        'start_date'  => 'date',
        'end_date'    => 'date',
        'approved_at' => 'datetime',
    ];

    // Um projeto pertence a um cliente
    public function client()
    {
        return $this->belongsTo(Client::class);
    }

    // Um projeto tem muitas atribuições de funcionários
    public function assignments()
    {
        return $this->hasMany(ProjectAssignment::class);
    }

    // Atalho para buscar os funcionários do projeto via atribuições
    public function employees()
    {
        return $this->belongsToMany(Employee::class, 'project_assignments')
                    ->withPivot('role_in_project', 'is_responsible');
    }

    // Retorna o funcionário responsável principal
    public function responsible()
    {
        return $this->employees()->wherePivot('is_responsible', true)->first();
    }

    // Um projeto tem muitas tarefas
    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function taskColumns()
    {
        return $this->hasMany(TaskColumn::class);
    }
}