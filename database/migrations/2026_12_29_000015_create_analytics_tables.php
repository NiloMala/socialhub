<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('account_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('social_account_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            $table->unsignedBigInteger('followers')->nullable();
            $table->unsignedBigInteger('following')->nullable();
            $table->unsignedBigInteger('posts_count')->nullable();
            $table->unique(['social_account_id', 'day']);
        });

        Schema::create('post_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('post_target_id')->constrained()->cascadeOnDelete();
            $table->date('day');
            // Nomes originais da rede; null = a rede não informou.
            foreach (['likes', 'replies', 'reposts', 'quotes', 'bookmarks'] as $metric) {
                $table->unsignedBigInteger($metric)->nullable();
            }
            $table->unique(['post_target_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_snapshots');
        Schema::dropIfExists('account_snapshots');
    }
};
