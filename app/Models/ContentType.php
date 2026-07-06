<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContentType extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'estimated_hours', 'is_active'];

    protected $casts = [
        'estimated_hours' => 'decimal:2',
        'is_active'       => 'boolean',
    ];

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }
}