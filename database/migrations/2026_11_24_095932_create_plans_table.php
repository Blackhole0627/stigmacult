<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Paid plans per country and currency. Paying a plan buys one period
     * (a row in subscriptions); renewal is a new payment, never a silent charge.
     */
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->char('country_code', 2)->index();
            $table->char('currency', 3);
            $table->json('name');
            $table->json('description')->nullable();
            $table->unsignedSmallInteger('months');
            $table->unsignedInteger('price_cents');
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('subscriptions', function (Blueprint $table) {
            $table->foreignId('plan_id')->nullable()->after('profile_id')->constrained()->nullOnDelete();
            $table->unsignedInteger('amount_cents')->nullable()->after('kind');
            $table->char('currency', 3)->nullable()->after('amount_cents');
        });
    }

    public function down(): void
    {
        Schema::table('subscriptions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
            $table->dropColumn(['amount_cents', 'currency']);
        });

        Schema::dropIfExists('plans');
    }
};
