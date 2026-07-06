<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Task extends Model
{
    use HasFactory;

    protected $fillable = [
        'project_id',
        'employee_id',
        'title',
        'description',
        'content_type_id',
        'due_date',
        'drive_link',
        'client_approval_status',
        'client_feedback',
        'approved_at',
        'published_at',
        'column_id',
        'position',
    ];

    protected $casts = [
        'due_date'    => 'date',
        'approved_at' => 'datetime',
        'published_at'=> 'datetime',
    ];

    // A tarefa pertence a um projeto
    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function column()
    {
        return $this->belongsTo(TaskColumn::class, 'column_id');
    }

    public function checklistItems()
    {
        return $this->hasMany(TaskChecklistItem::class)->orderBy('position');
    }

    public function contentType()
{
    return $this->belongsTo(ContentType::class);
}

    // A tarefa pertence a um funcionário responsável
    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }

    // A tarefa tem muitos comentários
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    // A tarefa tem muito histórico de alterações
    public function history()
    {
        return $this->hasMany(History::class);
    }
}