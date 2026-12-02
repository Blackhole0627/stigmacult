<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Records when a professional accepted the signup documents and which version
     * of each one (the page's last update), as the membership agreement requires.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('legal_accepted_at')->nullable()->after('locale');
            $table->json('legal_versions')->nullable()->after('legal_accepted_at');  // {"membership": "2026-12-02T10:00:00+00:00", ...}
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['legal_accepted_at', 'legal_versions']);
        });
    }
};
