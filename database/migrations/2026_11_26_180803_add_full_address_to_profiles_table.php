<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Optional full address of the place where the professional works.
     * `address` stays as the street; city, region and country come from the base city.
     * It shows on the public profile only when `address_public` is on.
     */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('address_number', 20)->nullable()->after('address');
            $table->string('address_complement', 120)->nullable()->after('address_number');
            $table->string('address_neighbourhood', 120)->nullable()->after('address_complement');
            $table->boolean('address_public')->default(false)->after('postal_code');
        });

        // Studios already showed their address publicly.
        DB::table('profiles')->where('type', 'studio')->whereNotNull('address')->update(['address_public' => true]);
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn(['address_number', 'address_complement', 'address_neighbourhood', 'address_public']);
        });
    }
};
