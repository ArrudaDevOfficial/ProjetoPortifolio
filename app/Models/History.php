<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class History extends Model
{
    public $timestamps = false;

    protected $table = 'history'; // força o nome correto da tabela

    const CREATED_AT = 'changed_at';
    const UPDATED_AT = null;

    protected $fillable = [
        'task_id',
        'employee_id',
        'field_changed',
        'old_value',
        'new_value',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
    ];

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
    public function fieldLabel(): string
{
    $labels = [
        'title'                  => 'Título',
        'description'            => 'Descrição',
        'content_type'           => 'Tipo de conteúdo',
        'due_date'                => 'Prazo',
        'client_approval_status' => 'Status de aprovação',
        'client_feedback'        => 'Feedback do cliente',
        'drive_link'             => 'Link do Drive',
        'employee_id'            => 'Funcionário responsável',
        'project_id'             => 'Projeto',
        'status'                 => 'Status',
        'start_date'             => 'Data de início',
        'end_date'               => 'Data de término',
    ];

    return $labels[$this->field_changed] ?? $this->field_changed;
}
}