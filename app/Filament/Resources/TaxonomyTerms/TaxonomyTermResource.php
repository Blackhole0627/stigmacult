<?php

namespace App\Filament\Resources\TaxonomyTerms;

use App\Filament\Resources\TaxonomyTerms\Pages\CreateTaxonomyTerm;
use App\Filament\Resources\TaxonomyTerms\Pages\EditTaxonomyTerm;
use App\Filament\Resources\TaxonomyTerms\Pages\ListTaxonomyTerms;
use App\Filament\Support\Translations;
use App\Models\TaxonomyDimension;
use App\Models\TaxonomyTerm;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class TaxonomyTermResource extends Resource
{
    protected static ?string $model = TaxonomyTerm::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquare3Stack3d;

    protected static string|UnitEnum|null $navigationGroup = 'Base mestra';

    protected static ?string $modelLabel = 'item da base mestra';

    protected static ?string $pluralModelLabel = 'Itens da base mestra';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?string $navigationLabel = 'Itens';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'code';

    public const ENTITIES = [
        'tattoo_artist' => 'Tatuador',
        'body_piercer' => 'Body Piercer',
        'studio' => 'Estúdio',
        'global' => 'Global',
    ];

    public const STATUSES = [
        'active' => 'Ativo',
        'reserved' => 'Reservado (vago)',
        'draft' => 'Rascunho',
        'disabled' => 'Desativado',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Identificação')
                ->description('O código e o UUID nunca mudam. Para tirar um item de uso, mude o estado para Desativado.')
                ->columns(3)
                ->schema([
                    TextInput::make('code')->label('Código')->required()->maxLength(64)
                        ->unique(ignoreRecord: true)
                        ->disabledOn('edit'),
                    TextInput::make('id')->label('UUID')->disabled()->visibleOn('edit'),
                    Select::make('status')->label('Estado')->options(self::STATUSES)->required()->default('active'),
                    Select::make('entity')->label('Entidade')->options(self::ENTITIES)->required()->live()
                        ->disabledOn('edit'),
                    Select::make('dimension_id')->label('Dimensão')->required()->live()
                        ->options(fn (Get $get) => TaxonomyDimension::query()
                            ->when($get('entity'), fn ($q, $e) => $q->where('entity', $e))
                            ->orderBy('sort_order')->get()->mapWithKeys(fn ($d) => [$d->id => $d->label('pt_BR')]))
                        ->disabledOn('edit'),
                    Select::make('parent_id')->label('Item pai')
                        ->helperText('Deixe vazio para um item de topo.')
                        ->searchable()
                        ->options(fn (Get $get, ?TaxonomyTerm $record) => TaxonomyTerm::query()
                            ->where('dimension_id', $get('dimension_id'))
                            ->where('status', '!=', 'reserved')
                            ->when($record, fn ($q) => $q->whereKeyNot($record->id))
                            ->orderBy('sort_order')->get()
                            ->mapWithKeys(fn ($t) => [$t->id => "{$t->code} · {$t->label('pt_BR')}"])),
                    TextInput::make('sort_order')->label('Ordem')->numeric()->default(0),
                    TextInput::make('term_type')->label('Tipo de termo'),
                    TextInput::make('level')->label('Nível')->numeric()->default(1),
                ]),
            Section::make('Nome em cada idioma')->schema([
                Translations::tabs('name', 'Nome', ['pt_BR', 'pt_PT']),
            ]),
            Section::make('Imagem do card')
                ->description('Usada nos cards da página inicial (famílias de estilos e áreas de piercing). Imagem horizontal, sem texto escrito. O nome é colocado por cima pelo site.')
                ->collapsed()
                ->schema([
                    FileUpload::make('image_path')->label('Imagem')->image()->disk('public')->directory('taxonomy')
                        ->maxSize(4096)
                        ->helperText('Se ficar vazio, usa a imagem padrão do sistema, quando houver.'),
                ]),
            Section::make('Endereço (slug) em cada idioma')
                ->description('Se mudar um slug publicado, o endereço antigo vai redirecionar para o novo (301).')
                ->collapsed()
                ->schema([Translations::tabs('slug', 'Slug', [])]),
            Section::make('Regras')->columns(4)->schema([
                Toggle::make('is_selectable')->label('Selecionável no cadastro'),
                Toggle::make('is_filterable')->label('Usável como filtro'),
                Toggle::make('is_public')->label('Visível publicamente'),
                Toggle::make('is_indexable')->label('Indexável SEO'),
                Toggle::make('is_informative')->label('Informativo'),
                Toggle::make('includes_descendants')->label('Inclui descendentes'),
                Toggle::make('needs_legal_review')->label('Revisão legal'),
                Toggle::make('import_mvp')->label('Importar no MVP'),
                Grid::make(2)->columnSpanFull()->schema([
                    Select::make('operator_within')->label('Operador na dimensão')->options(['OR' => 'OR', 'AND' => 'AND']),
                    Select::make('operator_between')->label('Operador entre dimensões')->options(['AND' => 'AND', 'OR' => 'OR']),
                ]),
            ]),
            Section::make('Notas')->collapsed()->schema([
                Textarea::make('notes')->label('Notas técnicas e regras de negócio')->rows(4)->columnSpanFull(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('code')->label('Código')->searchable()->sortable()->fontFamily('mono')->size('sm'),
                TextColumn::make('name')->label('Nome')
                    ->state(fn (TaxonomyTerm $record) => $record->label('pt_BR'))
                    ->description(fn (TaxonomyTerm $record) => $record->parent ? '↳ '.$record->parent->label('pt_BR') : null)
                    ->searchable(query: fn (Builder $query, string $search) => $query->where('name', 'like', "%{$search}%")),
                TextColumn::make('entity')->label('Entidade')->badge()
                    ->formatStateUsing(fn ($state) => self::ENTITIES[$state] ?? $state),
                TextColumn::make('dimension.name')->label('Dimensão')
                    ->state(fn (TaxonomyTerm $record) => $record->dimension?->label('pt_BR'))->toggleable(),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn ($state) => self::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'active' => 'success', 'reserved' => 'gray', 'draft' => 'warning', default => 'danger',
                    }),
                IconColumn::make('is_selectable')->label('Cadastro')->boolean(),
                IconColumn::make('is_filterable')->label('Filtro')->boolean(),
                IconColumn::make('is_public')->label('Público')->boolean()->toggleable(),
                IconColumn::make('is_indexable')->label('SEO')->boolean()->toggleable(),
                TextColumn::make('sort_order')->label('Ordem')->sortable()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('entity')->label('Entidade')->options(self::ENTITIES),
                SelectFilter::make('dimension_id')->label('Dimensão')
                    ->options(fn () => TaxonomyDimension::query()->orderBy('entity')->orderBy('sort_order')->get()
                        ->mapWithKeys(fn ($d) => [$d->id => (self::ENTITIES[$d->entity] ?? $d->entity).' · '.$d->label('pt_BR')])),
                SelectFilter::make('status')->label('Estado')->options(self::STATUSES)->default('active'),
                TernaryFilter::make('is_selectable')->label('Selecionável no cadastro'),
                TernaryFilter::make('is_filterable')->label('Usável como filtro'),
            ])
            ->recordActions([EditAction::make()])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTaxonomyTerms::route('/'),
            'create' => CreateTaxonomyTerm::route('/create'),
            'edit' => EditTaxonomyTerm::route('/{record}/edit'),
        ];
    }
}
