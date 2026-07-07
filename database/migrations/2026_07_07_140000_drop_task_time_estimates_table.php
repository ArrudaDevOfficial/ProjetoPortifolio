<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('task_time_estimates');
    }

    public function down(): void
    {
        Schema::create('task_time_estimates', function (Blueprint $table) {
            $table->id();
            $table->string('content_type');
            $table->unsignedInteger('estimated_hours');
            $table->timestamps();
        });
    }
};
