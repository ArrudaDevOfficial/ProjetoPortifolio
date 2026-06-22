<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\TaskTimeEstimate;

class TaskTimeEstimateSeeder extends Seeder
{
    public function run(): void
    {
        TaskTimeEstimate::updateOrCreate(['content_type' => 'Post'],  ['estimated_hours' => 4]);
        TaskTimeEstimate::updateOrCreate(['content_type' => 'Story'], ['estimated_hours' => 2]);
        TaskTimeEstimate::updateOrCreate(['content_type' => 'Video'], ['estimated_hours' => 8]);
    }
}