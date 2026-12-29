<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** As fotos do Facebook vêm em endereços com mais de 500 caracteres. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('social_accounts', fn (Blueprint $table) => $table->string('avatar_url', 2000)->nullable()->change());
    }

    public function down(): void
    {
        Schema::table('social_accounts', fn (Blueprint $table) => $table->string('avatar_url', 500)->nullable()->change());
    }
};
