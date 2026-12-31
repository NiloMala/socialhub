<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Uma conexão autorizada por login (OAuth) é um registro como o das chaves, ligado ao cliente. */
    public function up(): void
    {
        Schema::table('api_keys', fn (Blueprint $table) => $table->uuid('oauth_client_id')->nullable()->index());
    }

    public function down(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropIndex(['oauth_client_id']);
            $table->dropColumn('oauth_client_id');
        });
    }
};
