<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('organization_members', function (Blueprint $table) {
            $table->boolean('all_workspaces')->default(true);
        });

        Schema::create('member_workspace', function (Blueprint $table) {
            $table->foreignUlid('member_id')->constrained('organization_members')->cascadeOnDelete();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
            $table->primary(['member_id', 'workspace_id']);
        });

        Schema::create('organization_invitations', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('invited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email', 190);
            $table->string('role', 40);
            $table->boolean('all_workspaces');
            $table->json('workspace_ids');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->index(['organization_id', 'email']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('organization_invitations');
        Schema::dropIfExists('member_workspace');
        Schema::table('organization_members', function (Blueprint $table) {
            $table->dropColumn('all_workspaces');
        });
    }
};
