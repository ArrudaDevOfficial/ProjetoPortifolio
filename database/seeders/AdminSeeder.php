<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\Employee;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        Employee::create([
            'name'      => 'Administrador',
            'email'     => 'admin@sgt.com',
            'password'  => Hash::make('password'),
            'role'      => 'admin',
            'is_active' => true,
        ]);
    }
}