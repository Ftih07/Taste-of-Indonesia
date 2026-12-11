<?php

namespace App\Filament\Resources\OrderResource\Pages;

use App\Filament\Resources\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    /**
     * Accept / reject here too: admins land on this page from the new-order
     * notification of an admin-managed store.
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('accept')
                ->label('Accept order')
                ->icon('heroicon-o-check')
                ->color('success')
                ->requiresConfirmation()
                ->modalDescription(fn (Order $record) => OrderResource::acceptDescription($record))
                ->action(fn (Order $record) => OrderResource::accept($record))
                ->visible(fn (Order $record) => OrderResource::awaitingAcceptance($record)),

            Action::make('reject')
                ->label('Reject')
                ->icon('heroicon-o-x-mark')
                ->color('danger')
                ->requiresConfirmation()
                ->action(fn (Order $record) => OrderResource::reject($record))
                ->visible(fn (Order $record) => OrderResource::awaitingAcceptance($record)),
        ];
    }
}
