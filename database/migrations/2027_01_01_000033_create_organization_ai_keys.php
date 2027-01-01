<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('organization_ai_keys', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('provider', 16);
            // Criptografada com a chave da aplicação; nunca volta para a tela.
            $table->text('api_key');
            $table->string('hint', 8);
            $table->timestamps();

            $table->unique(['organization_id', 'provider']);
        });

        Schema::table('ai_generations', function (Blueprint $table) {
            // Gerada com a chave do cliente: não gasta a cota nem o dinheiro da plataforma.
            $table->boolean('own_key')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('ai_generations', fn (Blueprint $table) => $table->dropColumn('own_key'));
        Schema::dropIfExists('organization_ai_keys');
    }
};
