<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Event extends Model
{
    protected $fillable = [
        'employee_id',
        'title',
        'description',
        'type',
        'starts_at',
        'ends_at',
        'color',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at'   => 'datetime',
    ];

    public function employee()
    {
        return $this->belongsTo(Employee::class);
    }
}