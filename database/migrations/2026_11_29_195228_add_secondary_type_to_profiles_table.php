<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A tattoo artist who is also a body piercer (or the other way round) keeps one
     * profile and one subscription: `type` is the main role (it sets the URL), and
     * `secondary_type` the other one, so the profile is listed in both directories.
     */
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('secondary_type', 32)->nullable()->after('type')->index();
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropIndex(['secondary_type']);
            $table->dropColumn('secondary_type');
        });
    }
};
