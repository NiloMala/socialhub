<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Link rastreado por publicação e rede, que leva ao WhatsApp da marca. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('brand_kits', fn (Blueprint $table) => $table->string('whatsapp_number', 15)->nullable());
        Schema::table('posts', fn (Blueprint $table) => $table->string('whatsapp_message', 300)->nullable());

        Schema::table('tracking_links', function (Blueprint $table) {
            // Link de publicação não pertence a campanha.
            $table->foreignUlid('campaign_id')->nullable()->change();
            // Se o destino sumir, o link continua redirecionando: ele já pode estar publicado.
            $table->foreignUlid('post_target_id')->nullable()->unique()->constrained('post_targets')->nullOnDelete();
        });
    }

    /** Desfazer apaga os links de publicação: os já publicados deixam de abrir. */
    public function down(): void
    {
        DB::table('tracking_links')->whereNull('campaign_id')->delete();

        Schema::table('tracking_links', function (Blueprint $table) {
            $table->dropForeign(['post_target_id']);
            $table->dropUnique(['post_target_id']);
            $table->dropColumn('post_target_id');
            $table->foreignUlid('campaign_id')->nullable(false)->change();
        });
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('whatsapp_message'));
        Schema::table('brand_kits', fn (Blueprint $table) => $table->dropColumn('whatsapp_number'));
    }
};
