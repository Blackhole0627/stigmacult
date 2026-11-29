<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Terms, privacy policy and legal information, written by the client and
     * edited in the admin. The three pages exist from the start, empty; a page
     * goes public (and into the footer) once it has text.
     */
    public function up(): void
    {
        Schema::create('legal_pages', function (Blueprint $table) {
            $table->id();
            $table->string('key', 32)->unique();      // terms | privacy | legal
            $table->string('slug', 64)->unique();     // URL: /pt-br/legal/{slug}
            $table->json('title');
            $table->json('body')->nullable();         // HTML from the admin editor, per language
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $pages = [
            ['terms', 'termos', ['pt_BR' => 'Termos e condições', 'pt_PT' => 'Termos e condições', 'en' => 'Terms and conditions']],
            ['privacy', 'privacidade', ['pt_BR' => 'Política de privacidade', 'pt_PT' => 'Política de privacidade', 'en' => 'Privacy policy']],
            ['legal', 'informacoes-legais', ['pt_BR' => 'Informações legais', 'pt_PT' => 'Informações legais', 'en' => 'Legal information']],
        ];
        foreach ($pages as $i => [$key, $slug, $title]) {
            DB::table('legal_pages')->insert([
                'key' => $key,
                'slug' => $slug,
                'title' => json_encode($title, JSON_UNESCAPED_UNICODE),
                'sort_order' => $i + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_pages');
    }
};
