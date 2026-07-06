<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Client extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'contact_email',
        'contact_phone',
        'drive_link',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Um cliente tem muitos projetos
    public function projects()
    {
        return $this->hasMany(Project::class);
    }
}