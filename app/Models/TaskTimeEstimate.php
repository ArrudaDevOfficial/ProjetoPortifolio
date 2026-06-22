<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskTimeEstimate extends Model
{
    protected $fillable = ['content_type', 'estimated_hours'];

    protected $casts = ['estimated_hours' => 'decimal:2'];
}