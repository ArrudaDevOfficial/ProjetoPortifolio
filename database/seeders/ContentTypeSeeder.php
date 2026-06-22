<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ContentType;

class ContentTypeSeeder extends Seeder
{
    public function run(): void
    {
        ContentType::updateOrCreate(['name' => 'Post'],  ['estimated_hours' => 4]);
        ContentType::updateOrCreate(['name' => 'Story'], ['estimated_hours' => 2]);
        ContentType::updateOrCreate(['name' => 'Video'], ['estimated_hours' => 8]);
    }
}