<?php

namespace App\Filament\Resources\TaxonomyDimensions;

use App\Filament\Resources\TaxonomyDimensions\Pages\CreateTaxonomyDimension;
use App\Filament\Resources\TaxonomyDimensions\Pages\EditTaxonomyDimension;
use App\Filament\Resources\TaxonomyDimensions\Pages\ListTaxonomyDimensions;
use App\Filament\Resources\TaxonomyTerms\TaxonomyTermResource;
use App\Filament\Support\Translations;
use App\Models\TaxonomyDimension;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Dimensions group the master base items (styles, techniques, piercings...).
 * A new professional category is a new entity with its own dimensions.
 */
class TaxonomyDimensionResource extends Resource
{
    protected static ?string $model = TaxonomyDimension::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Base mestra';

    protected static ?string $modelLabel = 'dimensão';

    protected static ?string $pluralModelLabel = 'Dimensões';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'key';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(3)->schema([
                Select::make('entity')->label('Entidade')->options(TaxonomyTermResource::ENTITIES)->required()->disabledOn('edit'),
                TextInput::make('key')->label('Chave interna')->required()->alphaDash()->maxLength(64)->disabledOn('edit')
                    ->helperText('Ex.: styles, techniques. Não muda depois de criada.'),
                TextInput::make('sort_order')->label('Ordem')->numeric()->default(0),
                TextInput::make('max_selections')->label('Máximo de opções por perfil')->numeric()->minValue(1)
                    ->helperText('Vazio = sem limite. Ex.: especialidades do tatuador = 3.'),
                Toggle::make('is_active')->label('Ativa')->default(true)->inline(false),
            ]),
            Section::make('Nome em cada idioma')->schema([Translations::tabs('name', 'Nome')]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('entity')->label('Entidade')->badge()
                    ->formatStateUsing(fn ($state) => TaxonomyTermResource::ENTITIES[$state] ?? $state),
                TextColumn::make('name')->label('Nome')->state(fn (TaxonomyDimension $r) => $r->label('pt_BR')),
                TextColumn::make('key')->label('Chave')->fontFamily('mono')->size('sm'),
                TextColumn::make('active_count')->label('Itens ativos')
                    ->state(fn (TaxonomyDimension $r) => $r->terms()->where('status', 'active')->count()),
                TextColumn::make('max_selections')->label('Máximo')->placeholder('—'),
                IconColumn::make('is_active')->label('Ativa')->boolean(),
            ])
            ->filters([SelectFilter::make('entity')->label('Entidade')->options(TaxonomyTermResource::ENTITIES)])
            ->recordActions([EditAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTaxonomyDimensions::route('/'),
            'create' => CreateTaxonomyDimension::route('/create'),
            'edit' => EditTaxonomyDimension::route('/{record}/edit'),
        ];
    }
}
