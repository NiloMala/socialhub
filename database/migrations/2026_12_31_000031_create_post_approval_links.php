<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_approval_links', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('post_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('created_by')->constrained('users')->cascadeOnDelete();
            // Só o hash: quem lê o banco não consegue abrir o link.
            $table->string('token_hash', 64)->unique();
            // Versão do conteúdo que foi enviada: se o post mudar, o link deixa de valer.
            $table->string('content_hash', 64);
            $table->timestamp('publish_at')->nullable();
            $table->timestamp('expires_at');
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision', 16)->nullable();
            $table->string('approver_name', 80)->nullable();
            $table->string('comment', 500)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_approval_links');
    }
};
