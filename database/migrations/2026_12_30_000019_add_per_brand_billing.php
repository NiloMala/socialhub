<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('plans', function (Blueprint $table) {
            // price_cents é o mensal; annual_price_cents é o valor por mês no contrato anual.
            $table->unsignedInteger('annual_price_cents')->nullable();
            $table->boolean('per_brand')->default(false);
            $table->json('features')->nullable();
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->string('cycle', 8)->nullable();
            $table->unsignedSmallInteger('brands')->default(1);
            $table->string('provider_id', 64)->nullable()->index();
            $table->unsignedSmallInteger('trial_notice')->default(0);
        });

        Schema::create('billing_payments', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('plan_id')->constrained();
            $table->string('cycle', 8);
            $table->unsignedSmallInteger('brands');
            $table->unsignedInteger('amount_cents');
            $table->string('status', 16)->default('pending');
            $table->string('provider_id', 64)->nullable();
            // Um pagamento do Mercado Pago só vale uma vez.
            $table->string('payment_id', 64)->nullable()->unique();
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });

        // Publicação conta no plano quando é agendada ou publicada, não quando é rascunho.
        Schema::table('posts', function (Blueprint $table) {
            $table->dateTime('billed_at')->nullable()->index();
        });

        $gb = 1024;
        $plans = [
            ['essencial', 'Essencial', 'Para a empresa local que posta toda semana.', 2990, 1990, 7,
                ['social_accounts' => 4, 'posts_per_month' => 90, 'storage_mb' => 5 * $gb, 'ai_generations' => 100, 'members' => 2, 'api_keys' => 2],
                ['kit' => 'words', 'api_publish' => false, 'webhooks' => false]],
            ['pro', 'Pro', 'Para quem posta todo dia e quer o agente trabalhando.', 4490, 2990, 8,
                ['social_accounts' => 8, 'posts_per_month' => 300, 'storage_mb' => 20 * $gb, 'ai_generations' => 500, 'members' => 5, 'api_keys' => 2],
                ['kit' => 'full', 'api_publish' => true, 'webhooks' => false]],
            ['agencia', 'Agência', 'Para agência e quem opera várias marcas.', 5990, 3990, 9,
                ['social_accounts' => 20, 'posts_per_month' => 1000, 'storage_mb' => 100 * $gb, 'ai_generations' => 2000],
                ['kit' => 'full', 'api_publish' => true, 'webhooks' => true]],
        ];

        foreach ($plans as [$slug, $name, $description, $monthly, $annual, $position, $limits, $features]) {
            DB::table('plans')->insert([
                'id' => strtolower((string) Str::ulid()), 'slug' => $slug, 'name' => $name, 'description' => $description,
                'price_cents' => $monthly, 'annual_price_cents' => $annual, 'per_brand' => true, 'public' => true,
                'position' => $position, 'limits' => json_encode($limits), 'features' => json_encode($features),
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->dropColumn('billed_at'));
        Schema::dropIfExists('billing_payments');
        Schema::table('subscriptions', fn (Blueprint $table) => $table->dropColumn(['cycle', 'brands', 'provider_id', 'trial_notice']));
        Schema::table('plans', fn (Blueprint $table) => $table->dropColumn(['annual_price_cents', 'per_brand', 'features']));
    }
};
