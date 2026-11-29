<?php

namespace App\Filament\Resources\Profiles\RelationManagers;

use App\Models\Association;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Professional <-> studio links of a profile, with history. The admin can end an active link.
 */
class AssociationsRelationManager extends RelationManager
{
    protected static string $relationship = 'associations';

    protected static ?string $title = 'Vínculos com estúdios / artistas';

    public const STATUSES = ['pending' => 'Pendente', 'active' => 'Ativo', 'declined' => 'Recusado', 'cancelled' => 'Cancelado', 'ended' => 'Encerrado'];

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return $ownerRecord->status !== 'draft';
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('updated_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['professional', 'studio', 'requestedBy']))
            ->columns([
                TextColumn::make('other')->label('Com')
                    ->state(fn (Association $record) => $record->counterpart($this->getOwnerRecord())->name),
                TextColumn::make('requestedBy.name')->label('Pedido por'),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn ($state) => self::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'active' => 'success', 'pending' => 'warning', default => 'gray'
                    }),
                TextColumn::make('created_at')->label('Pedido em')->date('d/m/Y'),
                TextColumn::make('responded_at')->label('Respondido')->date('d/m/Y')->placeholder('—'),
                TextColumn::make('ended_at')->label('Encerrado')->date('d/m/Y')->placeholder('—'),
            ])
            ->recordActions([
                Action::make('end')->label('Encerrar')->icon('heroicon-o-link-slash')->color('danger')
                    ->visible(fn (Association $record) => $record->status === 'active')
                    ->requiresConfirmation()
                    ->action(fn (Association $record) => $record->end()),
            ]);
    }
}
