<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Employee extends Authenticatable
{
    use HasFactory;

    protected $fillable = [
        'name',
        'role',
        'email',
        'password',
        'is_active',
    ];

    protected $hidden = [
        'password',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'password'  => 'hashed',
    ];

    // Verifica se o funcionário é admin
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    // Um funcionário tem muitas atribuições em projetos
    public function projectAssignments()
    {
        return $this->hasMany(ProjectAssignment::class);
    }

    // Um funcionário tem muitas tarefas
    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    // Um funcionário tem muitos comentários
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    // Um funcionário tem muito histórico de alterações
    public function history()
    {
        return $this->hasMany(History::class);
    }
}