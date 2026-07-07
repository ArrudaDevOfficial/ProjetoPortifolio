<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskColumn extends Model
{
    protected $fillable = [
        'project_id',
        'board_id',
        'title',
        'color',
        'position',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function board()
    {
        return $this->belongsTo(Board::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'column_id')->orderBy('position');
    }
}
