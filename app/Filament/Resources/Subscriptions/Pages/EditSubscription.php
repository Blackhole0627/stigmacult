<?php

namespace App\Filament\Resources\Subscriptions\Pages;

use App\Filament\Resources\Subscriptions\SubscriptionResource;
use Filament\Resources\Pages\EditRecord;

// No delete: the subscription history is kept. Cancel or refund by changing the status.
class EditSubscription extends EditRecord
{
    protected static string $resource = SubscriptionResource::class;
}
