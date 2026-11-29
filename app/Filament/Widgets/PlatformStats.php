<?php

namespace App\Filament\Widgets;

use App\Models\Location;
use App\Models\Profile;
use App\Models\Subscription;
use App\Models\TaxonomyTerm;
use App\Models\Work;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Number;

class PlatformStats extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('Perfis públicos', Profile::query()->publiclyVisible()->count())
                ->description(Profile::count().' perfis no total'),
            Stat::make('Pagamentos online (30 dias)', $this->revenueLabel())
                ->description(Subscription::query()->where('source', 'stripe')->where('status', 'active')->where('created_at', '>=', now()->subDays(30))->count().' pagamentos · vence em 7 dias: '
                    .Subscription::query()->current()->where('ends_at', '<=', now()->addDays(7))->count()),
            Stat::make('Rascunhos', Profile::where('status', 'draft')->count())
                ->description('Cadastros ainda não publicados'),
            Stat::make('Portfólio e projetos', Work::query()->publiclyListed()->count())
                ->description(Work::query()->where('kind', 'project')->whereIn('status', ['available', 'reserved'])->count().' projetos disponíveis'),
            Stat::make('Itens ativos da base mestra', TaxonomyTerm::active()->count())
                ->description(TaxonomyTerm::count().' com reservas e históricos'),
            Stat::make('Cidades em mercados abertos', Location::cities()->where('effective_open', true)->count())
                ->description(Location::cities()->count().' cidades no catálogo'),
        ];
    }

    /** Paid online in the last 30 days, one amount per currency. */
    private function revenueLabel(): string
    {
        $totals = Subscription::query()
            ->where('source', 'stripe')
            ->where('status', 'active')
            ->where('created_at', '>=', now()->subDays(30))
            ->whereNotNull('amount_cents')
            ->selectRaw('currency, SUM(amount_cents) as total')
            ->groupBy('currency')
            ->pluck('total', 'currency');

        if ($totals->isEmpty()) {
            return '0';
        }

        return $totals->map(fn ($total, $currency) => Number::currency($total / 100, $currency ?: 'EUR', 'pt-BR'))->implode(' + ');
    }
}
