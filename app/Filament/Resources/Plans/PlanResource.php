<?php

namespace App\Filament\Resources\Plans;

use App\Filament\Resources\Plans\Pages\CreatePlan;
use App\Filament\Resources\Plans\Pages\EditPlan;
use App\Filament\Resources\Plans\Pages\ListPlans;
use App\Filament\Support\Translations;
use App\Models\Location;
use App\Models\Plan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Paid plans per country. Paying a plan buys one listing period; prices can
 * change at any time without touching periods already paid.
 */
class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|UnitEnum|null $navigationGroup = 'Perfis e contas';

    protected static ?string $modelLabel = 'plano';

    protected static ?string $pluralModelLabel = 'Planos';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?int $navigationSort = 3;

    /** @return array<string, string> */
    public static function countries(): array
    {
        return Location::query()->where('type', 'country')->orderBy('sort_order')->get()
            ->mapWithKeys(fn (Location $country) => [$country->country_code => $country->label('pt_BR')])
            ->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Plano')->columns(3)->schema([
                Select::make('country_code')->label('País')->options(fn () => self::countries())->required()->live()
                    ->afterStateUpdated(fn (?string $state, Set $set) => $set('currency', config('stigmacult.currencies.'.$state, 'EUR'))),
                Select::make('currency')->label('Moeda')->options(['EUR' => 'EUR (€)', 'BRL' => 'BRL (R$)', 'USD' => 'USD ($)'])->required()->default('EUR'),
                TextInput::make('months')->label('Duração (meses)')->numeric()->integer()->minValue(1)->maxValue(36)->required()->default(12),
                TextInput::make('price_cents')->label('Preço')->numeric()->minValue(1)->required()
                    ->prefix(fn ($get) => $get('currency'))
                    ->formatStateUsing(fn ($state) => $state !== null ? number_format($state / 100, 2, '.', '') : null)
                    ->dehydrateStateUsing(fn ($state) => (int) round(((float) str_replace(',', '.', (string) $state)) * 100))
                    ->helperText('Valor total do período, ex.: 190.00'),
                TextInput::make('sort_order')->label('Ordem')->numeric()->default(0),
                Toggle::make('is_active')->label('Ativo')->default(true)->inline(false)
                    ->helperText('Planos inativos não aparecem para novos pagamentos.'),
            ]),
            Section::make('Nome em cada idioma')->schema([Translations::tabs('name', 'Nome')]),
            Section::make('Descrição curta (opcional)')->collapsed()->schema([Translations::tabs('description', 'Descrição', required: [], textarea: true)]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('country_code')
            ->columns([
                TextColumn::make('country_code')->label('País')->badge(),
                TextColumn::make('name')->label('Nome')->state(fn (Plan $record) => $record->label('pt_BR')),
                TextColumn::make('months')->label('Duração')->formatStateUsing(fn ($state) => $state == 1 ? '1 mês' : $state.' meses'),
                TextColumn::make('price_cents')->label('Preço')->state(fn (Plan $record) => $record->priceLabel('pt_BR')),
                TextColumn::make('subscriptions_count')->label('Pagamentos')->counts('subscriptions'),
                IconColumn::make('is_active')->label('Ativo')->boolean(),
            ])
            ->filters([SelectFilter::make('country_code')->label('País')->options(fn () => self::countries())])
            ->recordActions([EditAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPlans::route('/'),
            'create' => CreatePlan::route('/create'),
            'edit' => EditPlan::route('/{record}/edit'),
        ];
    }
}
