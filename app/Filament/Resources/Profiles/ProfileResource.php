<?php

namespace App\Filament\Resources\Profiles;

use App\Filament\Resources\Profiles\Pages\CreateProfile;
use App\Filament\Resources\Profiles\Pages\EditProfile;
use App\Filament\Resources\Profiles\Pages\ListProfiles;
use App\Filament\Resources\Profiles\RelationManagers\AssociationsRelationManager;
use App\Filament\Resources\Profiles\RelationManagers\SubscriptionsRelationManager;
use App\Models\Location;
use App\Models\Profile;
use App\Support\Text;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class ProfileResource extends Resource
{
    protected static ?string $model = Profile::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static string|UnitEnum|null $navigationGroup = 'Perfis e contas';

    protected static ?string $modelLabel = 'perfil';

    protected static ?string $pluralModelLabel = 'Perfis';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public const TYPES = ['tattoo_artist' => 'Tatuador', 'body_piercer' => 'Body Piercer', 'studio' => 'Estúdio'];

    public const STATUSES = ['draft' => 'Rascunho', 'published' => 'Publicado', 'suspended' => 'Suspenso'];

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Perfil')->columns(3)->schema([
                TextInput::make('name')->label('Nome público')->required()->maxLength(120),
                Select::make('type')->label('Tipo')->options(self::TYPES)->required()->disabledOn('edit'),
                Select::make('secondary_type')->label('Também atua como')->options(self::TYPES)->placeholder('Não')
                    ->disabled()->dehydrated(false)->visibleOn('edit')
                    ->helperText('O próprio profissional liga ou desliga em Editar perfil.'),
                Select::make('status')->label('Estado')->options(self::STATUSES)->required()
                    ->helperText('Suspenso esconde o perfil mesmo com assinatura ativa.'),
                Select::make('user_id')->label('Conta')->relationship('user', 'email')->searchable()->required(),
                TextInput::make('slug')->label('Slug (endereço)')->required()->alphaDash()->maxLength(120),
                TextInput::make('headline')->label('Frase curta')->maxLength(160),
                Textarea::make('bio')->label('Descrição')->rows(4)->columnSpanFull(),
            ]),
            Section::make('Localização')->columns(2)->schema([
                Select::make('base_location_id')->label('Cidade base')
                    ->searchable()
                    ->getSearchResultsUsing(fn (string $search) => Location::query()->cities()
                        ->where('name_normalized', 'like', Text::normalize($search).'%')
                        ->with('parent.parent')->limit(30)->get()
                        ->mapWithKeys(fn (Location $l) => [$l->id => $l->fullLabel('pt_BR')]))
                    ->getOptionLabelUsing(fn ($value) => Location::find($value)?->fullLabel('pt_BR')),
            ]),
            Section::make('Endereço do local de atendimento')->columns(3)->collapsed()->schema([
                TextInput::make('address')->label('Rua ou avenida')->maxLength(255)->columnSpan(2),
                TextInput::make('address_number')->label('Número')->maxLength(20),
                TextInput::make('address_complement')->label('Complemento')->maxLength(120),
                TextInput::make('address_neighbourhood')->label('Bairro ou freguesia')->maxLength(120),
                TextInput::make('postal_code')->label('CEP ou código postal')->maxLength(16),
                Toggle::make('address_public')->label('Mostrar o endereço completo no perfil público')->columnSpanFull(),
            ]),
            Section::make('Contacto')->columns(3)->schema([
                TextInput::make('whatsapp')->label('WhatsApp')->maxLength(32),
                TextInput::make('phone')->label('Telefone')->maxLength(32),
                TextInput::make('instagram')->label('Instagram')->prefix('@')->maxLength(64),
                TextInput::make('website')->label('Site')->url()->maxLength(255),
                TextInput::make('public_email')->label('Email público')->email()->maxLength(255),
            ]),
            Section::make('Imagens')->columns(2)->collapsed()->schema([
                FileUpload::make('avatar_path')->label('Foto')->image()->disk('public')->directory('avatars')->imageEditor(),
                FileUpload::make('cover_path')->label('Capa')->image()->disk('public')->directory('covers'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'baseLocation.parent.parent']))
            ->columns([
                ImageColumn::make('avatar_path')->label('')->disk('public')->circular()->size(36),
                TextColumn::make('name')->label('Nome')->searchable()->sortable()
                    ->description(fn (Profile $r) => $r->user?->email),
                TextColumn::make('type')->label('Tipo')->badge()
                    ->formatStateUsing(fn ($state, Profile $r) => collect($r->types())->map(fn ($type) => self::TYPES[$type] ?? $type)->implode(' + ')),
                TextColumn::make('baseLocation')->label('Cidade base')
                    ->state(fn (Profile $r) => $r->baseLocation?->fullLabel('pt_BR'))->placeholder('—'),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn ($state) => self::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'published' => 'success', 'suspended' => 'danger', default => 'gray'
                    }),
                IconColumn::make('subscribed')->label('Assinatura')->boolean()
                    ->state(fn (Profile $r) => $r->hasActiveSubscription()),
                IconColumn::make('visible')->label('Público')->boolean()
                    ->state(fn (Profile $r) => $r->isPubliclyVisible()),
                TextColumn::make('completeness')->label('Completo')->suffix('%')->sortable(),
                TextColumn::make('created_at')->label('Criado')->date('d/m/Y')->sortable()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('type')->label('Tipo')->options(self::TYPES)
                    ->query(fn (Builder $query, array $data) => $query->when($data['value'] ?? null, fn (Builder $query, string $type) => $query->ofType($type))),
                SelectFilter::make('status')->label('Estado')->options(self::STATUSES),
                TernaryFilter::make('subscribed')->label('Assinatura ativa')
                    ->queries(
                        true: fn (Builder $query) => $query->whereHas('subscriptions', fn ($s) => $s->current()),
                        false: fn (Builder $query) => $query->whereDoesntHave('subscriptions', fn ($s) => $s->current()),
                    ),
            ])
            ->recordActions([
                Action::make('view')->label('Ver')->icon('heroicon-o-arrow-top-right-on-square')->color('gray')
                    ->url(fn (Profile $r) => $r->publicUrl('pt_BR'))->openUrlInNewTab(),
                EditAction::make(),
            ])
            ->toolbarActions([]);
    }

    public static function getRelations(): array
    {
        return [SubscriptionsRelationManager::class, AssociationsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListProfiles::route('/'),
            'create' => CreateProfile::route('/create'),
            'edit' => EditProfile::route('/{record}/edit'),
        ];
    }
}
