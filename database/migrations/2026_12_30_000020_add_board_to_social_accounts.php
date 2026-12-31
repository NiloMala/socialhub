<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pasta do Pinterest onde a conta publica.
        Schema::table('social_accounts', fn (Blueprint $table) => $table->string('board_id', 40)->nullable());
    }

    public function down(): void
    {
        Schema::table('social_accounts', fn (Blueprint $table) => $table->dropColumn('board_id'));
    }
};
