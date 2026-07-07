<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('task_columns', function (Blueprint $table) {
            $table->foreignId('project_id')->nullable()->change();
            $table->foreignId('board_id')->nullable()->after('project_id')
                ->constrained('boards')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('task_columns', function (Blueprint $table) {
            $table->dropForeign(['board_id']);
            $table->dropColumn('board_id');
            $table->foreignId('project_id')->nullable(false)->change();
        });
    }
};
