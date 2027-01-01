<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_tasks', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('created_by')->constrained('users')->cascadeOnDelete();
            // Preenchido quando o recado foi escrito por um assistente, e não por uma pessoa.
            $table->string('created_by_agent', 80)->nullable();
            // Nome da conexão que deve fazer; null é "quem puder".
            $table->string('assignee', 80)->nullable();
            $table->string('title', 120);
            $table->text('instructions')->nullable();
            $table->string('status', 16)->default('open');
            $table->timestamp('due_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['organization_id', 'workspace_id', 'status']);
        });

        Schema::create('agent_task_messages', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('agent_task_id')->constrained('agent_tasks')->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->string('agent_name', 80)->nullable();
            $table->text('body');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_task_messages');
        Schema::dropIfExists('agent_tasks');
    }
};
