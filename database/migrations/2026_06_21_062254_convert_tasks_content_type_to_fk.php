<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Adiciona a nova coluna nullable temporariamente
        Schema::table('tasks', function (Blueprint $table) {
            $table->foreignId('content_type_id')->nullable()->after('content_type')->constrained('content_types');
        });

        // 2. Migra os dados existentes do enum para a FK
        $map = DB::table('content_types')->pluck('id', 'name');
        foreach ($map as $name => $id) {
            DB::table('tasks')->where('content_type', $name)->update(['content_type_id' => $id]);
        }

        // 3. Remove a coluna antiga e torna a nova obrigatória
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropColumn('content_type');
            $table->foreignId('content_type_id')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->enum('content_type', ['Post', 'Story', 'Video'])->after('content_type_id')->default('Post');
        });

        $tasks = DB::table('tasks')->join('content_types', 'tasks.content_type_id', '=', 'content_types.id')
            ->select('tasks.id', 'content_types.name')->get();

        foreach ($tasks as $task) {
            DB::table('tasks')->where('id', $task->id)->update(['content_type' => $task->name]);
        }

        Schema::table('tasks', function (Blueprint $table) {
            $table->dropForeign(['content_type_id']);
            $table->dropColumn('content_type_id');
        });
    }
};