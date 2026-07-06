<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('column_id')->nullable()->after('project_id')
                ->constrained('task_columns')->nullOnDelete();
            $table->unsignedInteger('position')->default(0)->after('column_id');
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['column_id']);
            $table->dropColumn(['column_id', 'position']);
        });
    }
};
