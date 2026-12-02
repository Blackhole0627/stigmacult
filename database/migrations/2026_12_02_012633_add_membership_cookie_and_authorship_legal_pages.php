<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Three more documents from the client's legal pack: cookie policy, the professional
     * membership agreement and the authorship statement (the last two are accepted at signup).
     */
    private const PAGES = [
        ['cookies', 'politica-de-cookies', ['pt_BR' => 'Política de cookies', 'pt_PT' => 'Política de cookies', 'en' => 'Cookie policy'], 4],
        ['membership', 'contrato-de-adesao', ['pt_BR' => 'Contrato de adesão profissional', 'pt_PT' => 'Contrato de adesão profissional', 'en' => 'Professional membership agreement'], 5],
        ['authorship', 'declaracao-de-autoria', ['pt_BR' => 'Declaração de autoria e responsabilidade', 'pt_PT' => 'Declaração de autoria e responsabilidade', 'en' => 'Authorship and responsibility statement'], 6],
    ];

    public function up(): void
    {
        foreach (self::PAGES as [$key, $slug, $title, $sortOrder]) {
            if (DB::table('legal_pages')->where('key', $key)->exists()) {
                continue;
            }
            DB::table('legal_pages')->insert([
                'key' => $key,
                'slug' => $slug,
                'title' => json_encode($title, JSON_UNESCAPED_UNICODE),
                'sort_order' => $sortOrder,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('legal_pages')->whereIn('key', array_column(self::PAGES, 0))->delete();
    }
};
