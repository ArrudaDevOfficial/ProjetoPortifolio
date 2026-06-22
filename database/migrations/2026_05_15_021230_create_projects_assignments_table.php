<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('project_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained('projects')->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->string('role_in_project', 100)->nullable();
            $table->boolean('is_responsible')->default(false);
            $table->unique(['project_id', 'employee_id']); // impede duplicatas
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('project_assignments');
    }
};