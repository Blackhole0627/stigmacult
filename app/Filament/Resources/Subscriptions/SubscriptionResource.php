<?php

namespace App\Filament\Resources\Subscriptions;

use App\Filament\Resources\Subscriptions\Pages\CreateSubscription;
use App\Filament\Resources\Subscriptions\Pages\EditSubscription;
use App\Filament\Resources\Subscriptions\Pages\ListSubscriptions;
use App\Models\Subscription;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Number;
use UnitEnum;

/**
 * Subscription periods. In Milestone 1 the admin grants free, founder or partner
 * periods by hand; Stripe payments are added in Milestone 3 on the same table.
 */
class SubscriptionResource extends Resource
{
    protected static ?string $model = Subscription::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCreditCard;

    protected static string|UnitEnum|null $navigationGroup = 'Perfis e contas';

    protected static ?string $modelLabel = 'assinatura';

    protected static ?string $pluralModelLabel = 'Assinaturas';

    protected static ?int $navigationSort = 2;

    public const KINDS = ['paid' => 'Paga', 'free' => 'Gratuita', 'founder' => 'Fundador', 'partner' => 'Parceiro'];

    public const STATUSES = ['active' => 'Ativa', 'cancelled' => 'Cancelada', 'refunded' => 'Reembolsada'];

    public static function grantFields(bool $withProfile = false): array
    {
        return array_values(array_filter([
            $withProfile ? Select::make('profile_id')->label('Perfil')->relationship('profile', 'name')->searchable()->required() : null,
            Select::make('kind')->label('Tipo')->options(self::KINDS)->default('free')->required(),
            Select::make('status')->label('Estado')->options(self::STATUSES)->default('active')->required(),
            DateTimePicker::make('starts_at')->label('Início')->default(now())->required(),
            DateTimePicker::make('ends_at')->label('Fim')->default(now()->addYear())->required()->after('starts_at'),
            TextInput::make('reason')->label('Motivo')->required()->maxLength(255)
                ->helperText('Obrigatório para períodos concedidos à mão (ex.: fundador, parceria, compensação).'),
        ]));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(self::grantFields(withProfile: true))->columns(2);
    }

    public static function subscriptionTable(Table $table, bool $withProfile = true): Table
    {
        return $table
            ->defaultSort('ends_at', 'desc')
            ->columns(array_values(array_filter([
                $withProfile ? TextColumn::make('profile.name')->label('Perfil')->searchable() : null,
                TextColumn::make('kind')->label('Tipo')->badge()->formatStateUsing(fn ($s) => self::KINDS[$s] ?? $s),
                TextColumn::make('source')->label('Origem')->formatStateUsing(fn ($s) => $s === 'manual' ? 'Manual' : 'Stripe'),
                TextColumn::make('status')->label('Estado')->badge()->formatStateUsing(fn ($s) => self::STATUSES[$s] ?? $s)
                    ->color(fn (Subscription $r) => $r->status === 'active' && $r->ends_at->isFuture() ? 'success' : 'gray'),
                TextColumn::make('starts_at')->label('Início')->date('d/m/Y')->sortable(),
                TextColumn::make('ends_at')->label('Fim')->date('d/m/Y')->sortable()
                    ->color(fn (Subscription $r) => $r->ends_at->isPast() ? 'danger' : null),
                TextColumn::make('amount_cents')->label('Valor')->placeholder('—')
                    ->state(fn (Subscription $r) => $r->amount_cents !== null ? Number::currency($r->amount_cents / 100, $r->currency ?? 'EUR', 'pt-BR') : null),
                TextColumn::make('plan.name')->label('Plano')->state(fn (Subscription $r) => $r->plan?->label('pt_BR'))->placeholder('—')->toggleable(),
                TextColumn::make('reason')->label('Motivo')->limit(40)->toggleable(),
                TextColumn::make('grantedBy.name')->label('Concedida por')->toggleable(),
            ])))
            ->filters([
                SelectFilter::make('kind')->label('Tipo')->options(self::KINDS),
                Filter::make('current')->label('Só em vigor')->query(fn (Builder $query) => $query->current()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return self::subscriptionTable($table)->recordActions([EditAction::make()])->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSubscriptions::route('/'),
            'create' => CreateSubscription::route('/create'),
            'edit' => EditSubscription::route('/{record}/edit'),
        ];
    }
}
