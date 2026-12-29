<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $scope = function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('workspace_id')->constrained()->cascadeOnDelete();
        };

        Schema::create('creators', function (Blueprint $table) use ($scope) {
            $scope($table);
            $table->string('name', 120);
            $table->string('email', 190)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('location', 120)->nullable();
            $table->json('niches')->nullable();
            $table->json('handles')->nullable();
            $table->unsignedBigInteger('audience_size')->nullable();
            $table->string('status', 12);
            $table->string('commission_type', 10);
            // percent: centésimos de por cento; fixed: centavos por conversão.
            $table->unsignedInteger('commission_value')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('campaigns', function (Blueprint $table) use ($scope) {
            $scope($table);
            $table->foreignUlid('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->string('type', 20);
            $table->string('objective', 1000)->nullable();
            $table->string('product', 190)->nullable();
            $table->string('target_audience', 1000)->nullable();
            $table->unsignedBigInteger('budget_cents')->nullable();
            $table->unsignedBigInteger('revenue_goal_cents')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('status', 12);
            $table->timestamps();
        });

        Schema::create('campaign_creators', function (Blueprint $table) {
            $table->foreignUlid('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('creator_id')->constrained()->cascadeOnDelete();
            $table->text('briefing')->nullable();
            $table->unsignedBigInteger('fee_cents')->default(0);
            $table->timestamp('created_at');
            $table->primary(['campaign_id', 'creator_id']);
        });

        Schema::create('creator_deliverables', function (Blueprint $table) use ($scope) {
            $scope($table);
            $table->foreignUlid('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('creator_id')->constrained()->cascadeOnDelete();
            $table->string('title', 190);
            $table->date('due_on')->nullable();
            $table->string('status', 12);
            $table->string('url', 1000)->nullable();
            $table->timestamps();
        });

        Schema::create('tracking_links', function (Blueprint $table) use ($scope) {
            $scope($table);
            $table->foreignUlid('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('creator_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code', 12)->unique();
            $table->string('target_url', 1000);
            $table->string('coupon', 40)->nullable();
            $table->unsignedBigInteger('clicks')->default(0);
            $table->timestamps();
        });

        Schema::create('conversions', function (Blueprint $table) use ($scope) {
            $scope($table);
            $table->foreignUlid('campaign_id')->constrained()->cascadeOnDelete();
            $table->foreignUlid('creator_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUlid('tracking_link_id')->nullable()->constrained()->nullOnDelete();
            $table->string('external_id', 100);
            $table->unsignedBigInteger('amount_cents');
            // Calculada no registro: mudar o contrato do creator não altera o passado.
            $table->unsignedBigInteger('commission_cents');
            $table->dateTime('occurred_at');
            $table->timestamps();
            $table->unique(['organization_id', 'external_id']);
        });

        Schema::table('posts', fn (Blueprint $table) => $table->foreignUlid('campaign_id')->nullable()->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $table) => $table->dropConstrainedForeignId('campaign_id'));
        foreach (['conversions', 'tracking_links', 'creator_deliverables', 'campaign_creators', 'campaigns', 'creators'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
