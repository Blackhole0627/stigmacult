<?php

use App\Models\TaxonomyTerm;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Client request: Tooth Gems as a body piercer specialty. It takes the first
     * reserved slot of the layer, so its permanent ID comes from the master base.
     */
    public function up(): void
    {
        $slot = TaxonomyTerm::query()->where('code', 'BP_ESP_RES_01')->where('status', 'reserved')->first();
        $after = TaxonomyTerm::query()->where('code', 'BP_ESP_09')->first();

        if (! $slot) {
            return;
        }

        $slot->setTranslations('name', ['pt_BR' => 'Tooth Gems', 'pt_PT' => 'Tooth Gems', 'en' => 'Tooth Gems'])
            ->setTranslations('slug', ['pt_BR' => 'tooth-gems', 'pt_PT' => 'tooth-gems', 'en' => 'tooth-gems']);

        $slot->forceFill([
            'status' => 'active',
            'status_label' => 'Ativo',
            'term_type' => 'Opção de filtro',
            'is_selectable' => true,
            'is_filterable' => true,
            'is_public' => true,
            'is_indexable' => true,
            'operator_within' => 'OR',
            'operator_between' => 'AND',
            'import_mvp' => true,
            'sort_order' => $after ? $after->sort_order + 1 : $slot->sort_order,
            'notes' => 'Gemas dentárias. Incluído a pedido do cliente (ajustes da fase 1) no lugar da reserva 01.',
        ])->save();
    }

    public function down(): void
    {
        $term = TaxonomyTerm::query()->where('code', 'BP_ESP_RES_01')->first();

        if (! $term) {
            return;
        }

        $term->setTranslations('name', ['pt_BR' => '[VAGO - RESERVA 01]', 'pt_PT' => '[VAGO - RESERVA 01]'])
            ->setTranslations('slug', ['pt_BR' => 'vago-reserva-01', 'pt_PT' => 'vago-reserva-01']);

        $term->forceFill([
            'status' => 'reserved',
            'status_label' => 'Reservado (Vago)',
            'term_type' => 'Reserva',
            'is_selectable' => false,
            'is_filterable' => false,
            'is_public' => false,
            'is_indexable' => false,
            'sort_order' => 237,
            'notes' => 'ID permanente pré-alocado para expansão futura desta camada sem quebra estrutural.',
        ])->save();
    }
};
