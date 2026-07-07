<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->enum('client_approval_status', ['Pendente', 'Aprovado', 'Rejeitado'])->default('Pendente')->after('status');
            $table->timestamp('approved_at')->nullable()->after('client_approval_status');
        });
    }

    public function down(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn(['client_approval_status', 'approved_at']);
        });
    }
};
