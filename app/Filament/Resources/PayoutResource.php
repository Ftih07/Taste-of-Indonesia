<?php

namespace App\Filament\Resources;

use App\Enums\PayoutStatus;
use App\Filament\Resources\PayoutResource\Pages;
use App\Models\Business;
use App\Models\Payout;
use App\Support\SellerBalance;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

class PayoutResource extends Resource
{
    protected static ?string $model = Payout::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Reports & Finance';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Select::make('business_id')
                ->label('Business')
                ->relationship('business', 'name')
                ->searchable()
                ->preload()
                ->required()
                ->live()
                // From "Record payout" on the balances table.
                ->default(fn () => request()->integer('business') ?: null)
                ->afterStateUpdated(function (?string $state, Set $set) {
                    $business = $state ? Business::find($state) : null;
                    $set('amount', $business ? number_format(max(0, SellerBalance::for($business)->owed()), 2, '.', '') : null);
                }),

            Placeholder::make('balance')
                ->label('Balance and bank account')
                ->content(fn (Get $get) => self::balanceSummary($get('business_id')))
                ->visible(fn (Get $get) => filled($get('business_id'))),

            TextInput::make('amount')
                ->numeric()
                ->minValue(0.01)
                ->prefix('AUD')
                ->default(function () {
                    $business = request()->integer('business') ? Business::find(request()->integer('business')) : null;

                    return $business ? number_format(max(0, SellerBalance::for($business)->owed()), 2, '.', '') : null;
                })
                ->required(),

            TextInput::make('reference')
                ->label('Bank reference')
                ->maxLength(255)
                ->helperText('The reference on the bank transfer, shown to the store.'),

            Textarea::make('description')
                ->helperText('Optional, shown to the store (e.g. "Orders 1–30 November").'),

            Select::make('status')
                ->options(PayoutStatus::options())
                ->default(PayoutStatus::Pending->value)
                ->helperText('Choose "Sent" once the bank transfer is made: the store is emailed.')
                ->required(),

            DatePicker::make('payout_date')
                ->default(now())
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('payout_date', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('business.name')->label('Business')->searchable(),
                Tables\Columns\TextColumn::make('amount')->money('AUD')->sortable(),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('reference')->placeholder('—')->toggleable(),
                Tables\Columns\TextColumn::make('payout_date')->date()->sortable(),
                Tables\Columns\TextColumn::make('created_at')->dateTime()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->options(PayoutStatus::options()),
            ])
            ->actions([
                Action::make('markSent')
                    ->label('Mark as sent')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->modalDescription('Do this after making the bank transfer. The store is emailed.')
                    ->form([
                        TextInput::make('reference')->label('Bank reference')->maxLength(255),
                        DatePicker::make('payout_date')->default(now())->required(),
                    ])
                    ->action(function (Payout $record, array $data) {
                        $record->update([
                            'status' => PayoutStatus::Paid,
                            'reference' => $data['reference'] ?: $record->reference,
                            'payout_date' => $data['payout_date'],
                        ]);

                        Notification::make()->title('Payout marked as sent')->success()->send();
                    })
                    ->visible(fn (Payout $record) => $record->status === PayoutStatus::Pending),
                Tables\Actions\EditAction::make(),
            ])
            ->headerActions([
                Action::make('export')
                    ->label('Export Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->form([
                        DatePicker::make('from')->label('From date')->native(false),
                        DatePicker::make('to')->label('To date')->native(false),
                    ])
                    ->action(function (array $data) {
                        $params = [];

                        if (! empty($data['from'])) {
                            $params['from'] = Carbon::parse($data['from'])->format('Y-m-d');
                        }
                        if (! empty($data['to'])) {
                            $params['to'] = Carbon::parse($data['to'])->format('Y-m-d');
                        }

                        return redirect()->route('export.payouts', $params);
                    }),
            ]);
    }

    /**
     * What the store is owed and where to send it, for the payout form.
     */
    private static function balanceSummary(?string $businessId): HtmlString
    {
        $business = $businessId ? Business::find($businessId) : null;

        if (! $business) {
            return new HtmlString('');
        }

        $balance = SellerBalance::for($business);
        $money = fn (float $amount) => 'A$'.number_format($amount, 2);
        $bank = $business->hasPayoutDetails()
            ? e($business->payout_account_name).' · BSB '.e($business->payout_bsb).' · Account '.e($business->payout_account_number)
            : '<span style="color:#dc2626">No bank account yet: ask the store to add one under Dashboard → Payouts.</span>';

        return new HtmlString(
            '<div>Owed now: <strong>'.$money($balance->owed()).'</strong> · on the way: '.$money($balance->upcoming)
            .' · scheduled: '.$money($balance->scheduled).' · paid out: '.$money($balance->paidOut).'</div>'
            .'<div style="margin-top:4px">'.$bank.'</div>'
        );
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPayouts::route('/'),
            'create' => Pages\CreatePayout::route('/create'),
            'edit' => Pages\EditPayout::route('/{record}/edit'),
        ];
    }

    public static function getWidgets(): array
    {
        return [PayoutResource\Widgets\StoresOwed::class];
    }
}
