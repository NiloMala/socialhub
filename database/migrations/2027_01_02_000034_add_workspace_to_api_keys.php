<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Sem chave estrangeira de propósito: apagar o workspace não pode esvaziar o campo
        // (chave sem workspace vê todos). Nulo só nas chaves criadas antes desta migração.
        Schema::table('api_keys', function (Blueprint $table) {
            $table->ulid('workspace_id')->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropIndex(['workspace_id']);
            $table->dropColumn('workspace_id');
        });
    }
};
