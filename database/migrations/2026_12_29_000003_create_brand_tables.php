<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('brands', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('description', 500)->nullable();
            $table->string('website', 255)->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['organization_id', 'workspace_id', 'name']);
        });

        Schema::create('brand_kits', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('brand_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('institutional_description')->nullable();
            $table->text('target_audience')->nullable();
            $table->text('tone_of_voice')->nullable();
            foreach (['differentials', 'products', 'colors', 'fonts', 'recommended_words', 'forbidden_words', 'approved_examples'] as $column) {
                $table->json($column)->nullable();
            }
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('brand_kits');
        Schema::dropIfExists('brands');
    }
};
