<?php

namespace App\Filament\Resources\Locations;

use App\Filament\Resources\Locations\Pages\CreateLocation;
use App\Filament\Resources\Locations\Pages\EditLocation;
use App\Filament\Resources\Locations\Pages\ListLocations;
use App\Filament\Support\Translations;
use App\Models\Location;
use App\Support\Text;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Geography managed by the client: add countries, regions and cities, organise
 * the hierarchy and open markets gradually, without code changes.
 */
class LocationResource extends Resource
{
    protected static ?string $model = Location::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    protected static string|UnitEnum|null $navigationGroup = 'Base mestra';

    protected static ?string $modelLabel = 'localização';

    protected static ?string $pluralModelLabel = 'Localizações';

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'code';

    public const TYPES = [
        'country' => 'País',
        'state' => 'Estado',
        'district' => 'Distrito',
        'autonomous_region' => 'Região autónoma',
        'city' => 'Cidade',
        'municipality' => 'Concelho',
    ];

    public const OPEN = ['inherit' => 'Herdar do nível acima', 'open' => 'Aberto', 'closed' => 'Fechado'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Hierarquia')->columns(3)->schema([
                Select::make('type')->label('Tipo')->options(self::TYPES)->required()->live(),
                Select::make('parent_id')->label('Pertence a')
                    ->helperText('País para estados e distritos. Estado ou distrito para cidades.')
                    ->searchable()
                    ->required(fn (Get $get) => $get('type') !== 'country')
                    ->hidden(fn (Get $get) => $get('type') === 'country')
                    ->options(fn () => Location::query()->whereNotIn('type', Location::CITY_TYPES)
                        ->orderBy('depth')->orderBy('name_normalized')->get()
                        ->mapWithKeys(fn (Location $l) => [$l->id => $l->fullLabel('pt_BR').' ('.self::TYPES[$l->type].')'])),
                TextInput::make('country_code')->label('País (ISO)')->length(2)
                    ->required(fn (Get $get) => $get('type') === 'country')
                    ->visible(fn (Get $get) => $get('type') === 'country')
                    ->dehydrateStateUsing(fn (?string $state) => $state ? Str::upper($state) : null),
                TextInput::make('code')->label('Código')->required()->maxLength(64)->unique(ignoreRecord: true)
                    ->helperText('Ex.: PT-D-porto-gondomar ou BR-3550308.'),
                TextInput::make('admin_code')->label('Código administrativo')->maxLength(32)
                    ->helperText('Ex.: SP, código IBGE ou DICO.'),
                TextInput::make('sort_order')->label('Ordem')->numeric()->default(0),
            ]),
            Section::make('Nome em cada idioma')->schema([
                Translations::tabs('name', 'Nome', ['pt_BR', 'pt_PT']),
                TextInput::make('slug')->label('Slug (endereço)')->required()->alphaDash()->maxLength(120)
                    ->helperText('Usado nas páginas de SEO. Só precisa ser único dentro da mesma região.'),
            ]),
            Section::make('Disponibilidade')->columns(2)->schema([
                Toggle::make('is_active')->label('Ativo (aparece nos formulários e filtros)')->default(true),
                Select::make('open_mode')->label('Mercado')
                    ->options(self::OPEN)->default('inherit')->required()
                    ->helperText('Perfis só ficam públicos em mercados abertos. Abra um país inteiro e feche só uma região, se precisar.')
                    ->afterStateHydrated(fn (Set $set, ?Location $record) => $set('open_mode', match ($record?->is_open) {
                        true => 'open', false => 'closed', default => 'inherit',
                    }))
                    ->dehydrated(false),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('depth')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('parent.parent'))
            ->columns([
                TextColumn::make('name')->label('Nome')
                    ->state(fn (Location $r) => $r->label('pt_BR'))
                    ->description(fn (Location $r) => $r->parent ? $r->parent->fullLabel('pt_BR') : null)
                    ->searchable(query: fn (Builder $query, string $search) => $query->where(fn (Builder $inner) => $inner
                        ->where('name_normalized', 'like', '%'.Text::normalize($search).'%')
                        ->orWhere('code', 'like', "%{$search}%"))),
                TextColumn::make('type')->label('Tipo')->badge()->formatStateUsing(fn ($state) => self::TYPES[$state] ?? $state),
                TextColumn::make('country_code')->label('País')->sortable(),
                TextColumn::make('code')->label('Código')->fontFamily('mono')->size('sm')->toggleable(isToggledHiddenByDefault: true),
                ToggleColumn::make('is_active')->label('Ativo'),
                SelectColumn::make('open_mode')->label('Mercado')
                    ->options(self::OPEN)
                    ->state(fn (Location $r) => match ($r->is_open) {
                        true => 'open', false => 'closed', default => 'inherit'
                    })
                    ->updateStateUsing(function (Location $record, string $state) {
                        $record->is_open = match ($state) {
                            'open' => true, 'closed' => false, default => null
                        };
                        $record->save();

                        return $state;
                    })
                    ->selectablePlaceholder(false),
                IconColumn::make('effective_open')->label('Aberto agora')->boolean(),
            ])
            ->filters([
                SelectFilter::make('country_code')->label('País')
                    ->options(fn () => Location::query()->where('type', 'country')->get()->mapWithKeys(fn ($l) => [$l->country_code => $l->label('pt_BR')])),
                SelectFilter::make('type')->label('Tipo')->options(self::TYPES),
                SelectFilter::make('region')->label('Região')->searchable()
                    ->options(fn () => Location::query()->whereIn('type', Location::REGION_TYPES)->with('parent')->orderBy('name_normalized')->get()
                        ->mapWithKeys(fn ($l) => [$l->id => $l->fullLabel('pt_BR')]))
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn ($q, $id) => $q->where('parent_id', $id))),
                TernaryFilter::make('effective_open')->label('Mercado aberto')
                    ->queries(
                        true: fn (Builder $query) => $query->where('effective_open', true),
                        false: fn (Builder $query) => $query->where('effective_open', false),
                    ),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLocations::route('/'),
            'create' => CreateLocation::route('/create'),
            'edit' => EditLocation::route('/{record}/edit'),
        ];
    }
}
