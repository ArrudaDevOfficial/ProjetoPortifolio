<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comment extends Model
{
    public $timestamps = false;

    const CREATED_AT = 'created_at';
    const UPDATED_AT = null;

    protected $fillable = [
        'task_id',
        'employee_id',
        'body',
        'is_client_visible',
    ];

    protected $casts = [
        'is_client_visible' => 'boolean',
        'created_at'        => 'datetime',
    ];

    // O comentário pertence a uma tarefa
    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    // O comentário pertence a um funcionário
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}