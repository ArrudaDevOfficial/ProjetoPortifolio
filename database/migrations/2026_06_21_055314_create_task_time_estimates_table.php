<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('task_time_estimates', function (Blueprint $table) {
            $table->id();
            $table->enum('content_type', ['Post', 'Story', 'Video'])->unique();
            $table->decimal('estimated_hours', 5, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_time_estimates');
    }
};