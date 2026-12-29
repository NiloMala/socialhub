<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('social_accounts', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('responsible_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('provider', 30);
            $table->string('external_id', 190);
            $table->string('username', 190);
            $table->string('display_name', 190)->nullable();
            $table->string('avatar_url', 500)->nullable();
            $table->string('auth_method', 30);
            $table->string('status', 20);
            $table->timestamp('connected_at');
            $table->timestamp('last_verified_at')->nullable();
            $table->timestamps();
            $table->unique(['organization_id', 'provider', 'external_id']);
            $table->index(['organization_id', 'workspace_id', 'status']);
        });

        Schema::create('social_account_credentials', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('social_account_id')->unique()->constrained()->cascadeOnDelete();
            $table->text('access_token');
            $table->text('refresh_token');
            $table->string('service_url', 255);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('social_account_credentials');
        Schema::dropIfExists('social_accounts');
    }
};
