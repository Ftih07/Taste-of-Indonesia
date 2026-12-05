<?php

namespace App\Filament\Resources\PayoutResource\Widgets;

use App\Filament\Resources\PayoutResource;
use App\Models\Business;
use App\Support\SellerBalance;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/**
 * Stores with delivered orders that haven't been paid out yet, largest
 * balance first, with a shortcut to record the transfer.
 */
class StoresOwed extends TableWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Stores owed money';

    /** @var array<int, float>|null */
    private ?array $owed = null;

    public function table(Table $table): Table
    {
        $owed = $this->owed();
        $ids = array_keys($owed);

        return $table
            ->query(Business::query()
                ->whereIn('id', $ids)
                ->when($ids !== [], fn ($query) => $query->orderByRaw('FIELD(id, '.implode(',', $ids).')')))
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Store'),
                Tables\Columns\TextColumn::make('owed')
                    ->label('Owed')
                    ->money('AUD')
                    ->getStateUsing(fn (Business $record) => $owed[$record->id] ?? 0),
                Tables\Columns\IconColumn::make('bank')
                    ->label('Bank account')
                    ->boolean()
                    ->getStateUsing(fn (Business $record) => $record->hasPayoutDetails()),
            ])
            ->actions([
                Tables\Actions\Action::make('pay')
                    ->label('Record payout')
                    ->icon('heroicon-o-banknotes')
                    ->url(fn (Business $record) => PayoutResource::getUrl('create', ['business' => $record->id])),
            ])
            ->paginated(false)
            ->emptyStateHeading('Every store is paid up')
            ->emptyStateDescription('Stores appear here once their delivered orders are worth more than what they have been paid.');
    }

    /**
     * @return array<int, float>
     */
    private function owed(): array
    {
        return $this->owed ??= SellerBalance::owedByBusiness();
    }
}
