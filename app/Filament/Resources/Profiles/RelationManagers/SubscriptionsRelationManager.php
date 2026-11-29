<?php

namespace App\Filament\Resources\Profiles\RelationManagers;

use App\Filament\Resources\Subscriptions\SubscriptionResource;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Table;

class SubscriptionsRelationManager extends RelationManager
{
    protected static string $relationship = 'subscriptions';

    protected static ?string $title = 'Assinaturas';

    public function form(Schema $schema): Schema
    {
        return $schema->components(SubscriptionResource::grantFields());
    }

    public function table(Table $table): Table
    {
        return SubscriptionResource::subscriptionTable($table, withProfile: false)
            ->headerActions([
                CreateAction::make()->label('Conceder período')
                    ->mutateDataUsing(fn (array $data) => $data + ['source' => 'manual', 'granted_by' => auth()->id()]),
            ])
            ->recordActions([EditAction::make()]);
    }
}
