<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskColumn extends Model
{
    protected $fillable = [
        'project_id',
        'title',
        'position',
    ];

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class, 'column_id')->orderBy('position');
    }
}
