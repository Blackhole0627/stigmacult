<?php

namespace App\Filament\Resources\Works;

use App\Filament\Resources\Works\Pages\EditWork;
use App\Filament\Resources\Works\Pages\ListWorks;
use App\Models\Work;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Moderation of portfolio pieces and available projects of every profile.
 */
class WorkResource extends Resource
{
    protected static ?string $model = Work::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Perfis e contas';

    protected static ?string $modelLabel = 'trabalho';

    protected static ?string $pluralModelLabel = 'Portfólio e projetos';

    protected static bool $hasTitleCaseModelLabel = false;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public const KINDS = ['portfolio' => 'Portfólio', 'project' => 'Projeto disponível'];

    public const STATUSES = [
        'published' => 'Publicado',
        'available' => 'Disponível',
        'reserved' => 'Reservado',
        'completed' => 'Feito (movido ao portfólio)',
        'hidden' => 'Oculto',
    ];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Trabalho')->columns(2)->schema([
                TextInput::make('title')->label('Título')->required()->maxLength(120),
                Select::make('status')->label('Estado')->required()
                    ->options(fn (?Work $record) => array_intersect_key(self::STATUSES, array_flip(Work::STATUSES[$record?->kind ?? 'portfolio'])))
                    ->helperText('Oculto tira o item do perfil público sem apagar.'),
                Textarea::make('description')->label('Descrição')->rows(3)->columnSpanFull(),
                TextInput::make('price')->label('Preço')->numeric()->minValue(0)
                    ->visible(fn (?Work $record) => $record?->kind === 'project')
                    ->suffix(fn (?Work $record) => $record?->currency),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['images', 'profile']))
            ->columns([
                ImageColumn::make('thumb')->label('')->disk('public')->imageSize(56)
                    ->state(fn (Work $record) => $record->images->first()?->thumb_path),
                TextColumn::make('title')->label('Título')->searchable()
                    ->description(fn (Work $record) => $record->images->count().' foto(s)'),
                TextColumn::make('profile.name')->label('Perfil')->searchable(),
                TextColumn::make('kind')->label('Área')->badge()->formatStateUsing(fn ($state) => self::KINDS[$state] ?? $state),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn ($state) => self::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'published', 'available' => 'success', 'reserved' => 'warning', default => 'gray'
                    }),
                TextColumn::make('price')->label('Preço')->money(fn (Work $record) => $record->currency ?? 'EUR')->placeholder('—')->toggleable(),
                TextColumn::make('created_at')->label('Criado')->date('d/m/Y')->sortable(),
            ])
            ->filters([
                SelectFilter::make('kind')->label('Área')->options(self::KINDS),
                SelectFilter::make('status')->label('Estado')->options(self::STATUSES),
            ])
            ->recordActions([
                Action::make('hide')->label('Ocultar')->icon('heroicon-o-eye-slash')->color('gray')
                    ->visible(fn (Work $record) => $record->isPublic())
                    ->requiresConfirmation()
                    ->action(fn (Work $record) => $record->update(['status' => 'hidden'])),
                Action::make('view')->label('Ver perfil')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Work $record) => $record->profile->publicUrl('pt_BR'))->openUrlInNewTab(),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWorks::route('/'),
            'edit' => EditWork::route('/{record}/edit'),
        ];
    }
}
