<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 190)->nullable();
            $table->text('text');
            $table->string('link', 1000)->nullable();
            $table->json('utm')->nullable();
            $table->string('status', 24);
            $table->dateTime('scheduled_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'workspace_id', 'status']);
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create('post_media', function (Blueprint $table) {
            $table->foreignUlid('post_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('media_id')->constrained('media_assets')->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->primary(['post_id', 'media_id']);
        });

        Schema::create('post_targets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('post_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('social_account_id')->constrained()->cascadeOnDelete();
            $table->text('text')->nullable();
            $table->string('status', 24);
            $table->string('record_key', 20)->nullable();
            $table->string('external_id', 500)->nullable();
            $table->string('external_url', 500)->nullable();
            $table->string('error_code', 60)->nullable();
            $table->string('error_message', 500)->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->dateTime('next_attempt_at')->nullable();
            $table->dateTime('published_at')->nullable();
            $table->timestamps();
            $table->unique(['post_id', 'social_account_id']);
            $table->index(['status', 'next_attempt_at']);
        });

        // Histórico de aprovação e de execução.
        Schema::create('post_events', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('post_id')->constrained()->cascadeOnDelete();
            $table->ulid('post_target_id')->nullable();
            $table->ulid('user_id')->nullable();
            $table->string('type', 30);
            $table->string('message', 500)->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['post_id', 'created_at']);
        });

        Schema::create('content_templates', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->text('text');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['content_templates', 'post_events', 'post_targets', 'post_media', 'posts'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
