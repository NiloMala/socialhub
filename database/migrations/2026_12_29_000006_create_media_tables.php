<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_folders', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->timestamps();
            $table->unique(['workspace_id', 'name']);
        });

        Schema::create('media_assets', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('folder_id')->nullable()->constrained('media_folders')->nullOnDelete();
            $table->foreignUlid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('disk', 40);
            $table->string('path', 255);
            $table->string('thumbnail_path', 255)->nullable();
            $table->string('name', 190);
            $table->string('kind', 10);
            $table->string('mime', 60);
            $table->unsignedBigInteger('size');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->string('sha256', 64);
            $table->ulid('duplicate_of')->nullable();
            $table->string('alt_text', 1000)->nullable();
            $table->json('tags');
            $table->boolean('is_favorite')->default(false);
            $table->timestamps();
            $table->index(['organization_id', 'workspace_id', 'created_at']);
            $table->index(['workspace_id', 'sha256']);
        });

        Schema::table('brand_kits', function (Blueprint $table) {
            $table->foreignUlid('logo_media_id')->nullable()->constrained('media_assets')->nullOnDelete();
            $table->json('reference_media_ids')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('brand_kits', function (Blueprint $table) {
            $table->dropConstrainedForeignId('logo_media_id');
            $table->dropColumn('reference_media_ids');
        });
        Schema::dropIfExists('media_assets');
        Schema::dropIfExists('media_folders');
    }
};
