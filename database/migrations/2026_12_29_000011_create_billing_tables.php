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
        Schema::create('plans', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->string('slug', 40)->unique();
            $table->string('name', 60);
            $table->string('description', 500)->nullable();
            $table->unsignedInteger('price_cents')->nullable();
            $table->char('currency', 3)->default('BRL');
            $table->json('limits');
            $table->boolean('public')->default(false);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->ulid('id')->primary();
            $table->foreignUlid('organization_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignUlid('plan_id')->constrained();
            $table->string('status', 12);
            $table->dateTime('trial_ends_at')->nullable();
            $table->dateTime('current_period_end')->nullable();
            $table->dateTime('grace_ends_at')->nullable();
            $table->timestamps();
        });

        // Sem preço nem limite definidos: quem decide é o administrador da plataforma.
        foreach (['free' => 'Free', 'starter' => 'Starter', 'professional' => 'Professional',
            'agency' => 'Agency', 'business' => 'Business', 'enterprise' => 'Enterprise'] as $slug => $name) {
            DB::table('plans')->insert([
                'id' => strtolower((string) Str::ulid()), 'slug' => $slug, 'name' => $name,
                'limits' => '{}', 'position' => DB::table('plans')->count() + 1,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('plans');
    }
};
