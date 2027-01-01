<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Uma chave passa a poder ter vários workspaces. "Todos" vira um campo próprio, nunca uma lista vazia. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('api_keys', function (Blueprint $table) {
            $table->boolean('all_workspaces')->default(false);
        });

        Schema::create('api_key_workspace', function (Blueprint $table) {
            $table->ulid('api_key_id');
            $table->ulid('workspace_id')->index();
            $table->primary(['api_key_id', 'workspace_id']);
        });

        // Chave sem workspace é antiga e via todos; as presas continuam só com o delas.
        DB::table('api_keys')->whereNull('workspace_id')->update(['all_workspaces' => true]);

        foreach (DB::table('api_keys')->whereNotNull('workspace_id')->get(['id', 'workspace_id']) as $key) {
            DB::table('api_key_workspace')->insert(['api_key_id' => $key->id, 'workspace_id' => $key->workspace_id]);
        }
    }

    public function down(): void
    {
        // api_keys.workspace_id guarda o primeiro da lista: ao voltar, nenhuma chave restrita vira "todos".
        Schema::dropIfExists('api_key_workspace');
        Schema::table('api_keys', function (Blueprint $table) {
            $table->dropColumn('all_workspaces');
        });
    }
};
