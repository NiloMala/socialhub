<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('app_notifications', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('user_id')->constrained()->cascadeOnDelete();
            $table->ulid('workspace_id')->nullable();
            $table->string('type', 40);
            $table->string('title', 190);
            $table->string('body', 500)->nullable();
            $table->string('link', 255)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->index(['organization_id', 'user_id', 'read_at', 'created_at'], 'app_notifications_inbox_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
    }
};
