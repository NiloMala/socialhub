<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('automations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('brand_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('autonomy', 12);
            $table->text('instructions');
            $table->json('account_ids')->nullable();
            $table->unsignedTinyInteger('quantity');
            $table->json('days');
            $table->string('time', 5)->nullable();
            $table->boolean('active')->default(false);
            $table->dateTime('next_run_at')->nullable();
            $table->timestamps();
            $table->index(['active', 'next_run_at']);
        });

        Schema::create('automation_runs', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('automation_id')->constrained()->cascadeOnDelete();
            $table->string('status', 12);
            $table->json('result')->nullable();
            $table->string('error', 500)->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('automation_runs');
        Schema::dropIfExists('automations');
    }
};
