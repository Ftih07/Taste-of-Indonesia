<?php

namespace App\Filament\Resources;

use App\Actions\Orders\ApproveOrder;
use App\Actions\Orders\RefundOrder;
use App\Actions\Orders\RejectOrder;
use App\Enums\DeliveryStatus;
use App\Enums\FulfilledBy;
use App\Enums\PaymentStatus;
use App\Filament\Resources\OrderResource\Pages;
use App\Models\Order;
use App\Models\User;
use App\Services\ChatService;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $navigationLabel = 'Orders';

    protected static ?string $pluralModelLabel = 'Orders';

    protected static ?string $modelLabel = 'Order';

    protected static ?string $navigationGroup = 'Orders';

    public static function getNavigationBadge(): ?string
    {
        return Order::count();
    }

    // 🔹 Method filter query
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['payment', 'refunds'])
            ->whereHas('payment', function ($q) {
                $q->where('status', '!=', 'incomplete');
            });
    }

    public static function form(Forms\Form $form): Forms\Form
    {
        return $form
            ->schema([
                Select::make('partner_id')
                    ->label('Assign Partner')
                    ->relationship('partner', 'name') // pastikan relasi di model Order: partner()
                    ->searchable()
                    ->preload()
                    ->nullable()
                    ->disabled(true),

                Section::make('Order Details')->schema([
                    TextInput::make('order_number')
                        ->disabled()
                        ->label('Order Number'),

                    Select::make('user_id')
                        ->relationship('user', 'name')
                        ->disabled()
                        ->label('Customer'),

                    Select::make('business_id')
                        ->relationship('business', 'name')
                        ->disabled()
                        ->label('Business'),

                    Select::make('payment_id')
                        ->relationship('payment', 'id')
                        ->disabled()
                        ->label('Payment ID'),

                    TextInput::make('subtotal')
                        ->disabled()
                        ->prefix('AUD'),

                    TextInput::make('tax')
                        ->disabled()
                        ->prefix('AUD'),

                    TextInput::make('delivery_fee')
                        ->disabled()
                        ->prefix('AUD'),

                    TextInput::make('order_fee')
                        ->disabled()
                        ->prefix('AUD'),

                    TextInput::make('total_price')
                        ->label('Gross Value')
                        ->disabled()
                        ->prefix('AUD'),

                    TextInput::make('gross_price')
                        ->label('Total Paid Customer')
                        ->disabled()
                        ->prefix('AUD'),

                    TextInput::make('net_payout')
                        ->label('Partner/Seller Net Payout')
                        ->disabled()
                        ->prefix('AUD')
                        ->dehydrated(false) // biar ga dicoba simpan ke DB
                        ->formatStateUsing(fn (?Order $record) => $record ? number_format($record->sellerPayout(), 2) : null),

                    TextInput::make('refunded')
                        ->label('Refunded to customer')
                        ->disabled()
                        ->prefix('AUD')
                        ->dehydrated(false)
                        ->formatStateUsing(fn (?Order $record) => $record ? number_format($record->refundedCents() / 100, 2) : null),

                    DateTimePicker::make('created_at')
                        ->label('Order Date')
                        ->disabled(),
                ])->columns(2),

                Section::make('Shipping Info')->schema([
                    Textarea::make('shipping_address')
                        ->label('Shipping Address')
                        ->rows(3)
                        ->disabled(),

                    TextInput::make('shipping_lat')
                        ->label('Shipping Latitude')
                        ->disabled(),

                    TextInput::make('shipping_lng')
                        ->label('Shipping Longitude')
                        ->disabled(),

                    TextInput::make('delivery_note')
                        ->disabled(),

                    Select::make('delivery_option')
                        ->options([
                            'pickup' => 'Pickup',
                            'delivery' => 'Delivery',
                        ])
                        ->disabled(),

                    TextInput::make('total_weight_actual')
                        ->label('Total Actual Weight (kg)')
                        ->disabled(),

                    TextInput::make('total_volume')
                        ->label('Total Volume (cm³)')
                        ->disabled(),

                    TextInput::make('total_weight_volumetric')
                        ->label('Total Volumetric Weight (kg)')
                        ->disabled(),

                    TextInput::make('chargeable_weight')
                        ->label('Chargeable Weight (kg)')
                        ->disabled(),

                    TextInput::make('shipping_cost')
                        ->label('Shipping Cost (A$)')
                        ->disabled(),

                    Placeholder::make('invoice')
                        ->label('Invoice')
                        ->content(
                            fn ($record) => $record?->invoice_url
                                ? new HtmlString(
                                    '<a href="'.e($record->invoice_url).'" target="_blank" class="underline inline-flex items-center gap-2">📄 <span>Download Invoice</span></a>'
                                )
                                : '-'
                        )
                        ->columnSpan('full'),

                    ToggleButtons::make('delivery_status')
                        ->options(DeliveryStatus::options())
                        ->colors(DeliveryStatus::colors())
                        ->inline()
                        ->label('Delivery Status')
                        // Saving fires OrderStatusChanged, which notifies the customer and partner.
                        ->helperText('The customer and the delivery partner are notified when the order is saved.'),

                ])->columns(2),

                Section::make('Order Items')->schema([
                    Repeater::make('items')
                        ->relationship('items')
                        ->schema([
                            TextInput::make('product_name')
                                ->label('Product')
                                ->disabled()
                                ->afterStateHydrated(function ($component, $state, $record) {
                                    if ($record && $record->product) {
                                        $component->state($record->product->name);
                                    }
                                }),

                            Textarea::make('options')
                                ->label('Options')
                                ->disabled()
                                ->formatStateUsing(fn ($record) => collect($record->options_for_view)
                                    ->flatMap(fn (array $group) => collect($group['items'])->map(
                                        fn (array $option) => "{$group['group_name']} - {$option['name']} (+A$".number_format($option['price'], 2).')'
                                    ))
                                    ->implode("\n"))
                                ->rows(3),

                            TextInput::make('preference_if_unavailable')
                                ->label('Preference if Unavailable')
                                ->disabled(),

                            TextInput::make('note')
                                ->label('Note')
                                ->disabled(),

                            TextInput::make('quantity')
                                ->label('Quantity')
                                ->disabled(),

                            TextInput::make('weight_actual')
                                ->label('Actual Weight (g)')
                                ->disabled()
                                ->formatStateUsing(fn ($state) => $state ? number_format($state * 1000, 0).' g' : '-'),

                            TextInput::make('volume')
                                ->label('Volume (cm³)')
                                ->disabled(),

                            TextInput::make('unit_price')
                                ->label('Unit Price')
                                ->prefix('A$')
                                ->disabled(),

                            TextInput::make('total_price')
                                ->label('Total Price')
                                ->prefix('A$')
                                ->disabled(),
                        ])
                        ->columns(1)
                        ->disableItemCreation()
                        ->disableItemDeletion(),
                ])->columns(1),

                Section::make('Payment Info')->schema([
                    TextInput::make('payment_method')
                        ->label('Payment Method')
                        ->disabled()
                        ->afterStateHydrated(function ($component, $state, $record) {
                            $component->state($record->payment?->payment_method);
                        }),

                    TextInput::make('transaction_id')
                        ->label('Transaction ID')
                        ->disabled()
                        ->afterStateHydrated(function ($component, $state, $record) {
                            $component->state($record->payment?->transaction_id);
                        }),

                    TextInput::make('payment_proof_url')
                        ->label('Proof URL')
                        ->disabled()
                        ->afterStateHydrated(function ($component, $state, $record) {
                            $component->state($record->payment?->payment_proof_url);
                        }),

                    Select::make('payment_status')
                        ->label('Payment Status')
                        ->options(PaymentStatus::options())
                        ->required()
                        ->disabled(true)
                        ->afterStateHydrated(function ($component, $state, $record) {
                            $component->state($record->payment?->status?->value);
                        }),
                ]),
            ]);
    }

    public static function table(Tables\Table $table): Tables\Table
    {
        return $table
            ->columns([
                TextColumn::make('order_number')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('fulfilled_by')
                    ->label('Delivered by')
                    ->placeholder('-'),
                TextColumn::make('partner.name')->label('Partner'),

                TextColumn::make('user.name')
                    ->label('Customer')
                    ->searchable(),

                TextColumn::make('business.name')
                    ->label('Business')
                    ->searchable(),

                // Label and colour come from the DeliveryStatus enum (cast on Order).
                TextColumn::make('delivery_status')
                    ->badge()
                    ->sortable(),

                TextColumn::make('gross_price')
                    ->label('Total Paid Customer')
                    ->money('AUD')
                    ->sortable(),

                TextColumn::make('total_price')
                    ->label('Gross Value')
                    ->sortable()
                    ->money('AUD'),

                // Computed (after refunds), so not sortable.
                TextColumn::make('net_payout')
                    ->label('Partner/Seller Net Payout')
                    ->money('AUD')
                    ->getStateUsing(fn (Order $record) => $record->sellerPayout()),

                TextColumn::make('refunded')
                    ->label('Refunded')
                    ->money('AUD')
                    ->color('danger')
                    ->getStateUsing(fn (Order $record) => $record->refundedCents() > 0 ? $record->refundedCents() / 100 : null)
                    ->placeholder('—')
                    ->toggleable(),

                TextColumn::make('created_at')
                    ->label('Order Date')
                    ->dateTime()
                    ->sortable(),

                TextColumn::make('items')
                    ->label('Products & Options')
                    ->formatStateUsing(function ($record) {
                        $html = '';

                        foreach ($record->items as $item) {
                            $html .= '<strong>'.e($item->product->name).'</strong> ('.$item->quantity.' × A$'.number_format($item->unit_price, 2).')<br>';

                            foreach ($item->options_for_view as $group) {
                                foreach ($group['items'] as $option) {
                                    $html .= '- '.e($option['name']).' (+A$'.number_format($option['price'], 2).')<br>';
                                }
                            }
                            $html .= "<hr style='margin:4px 0'>";
                        }

                        return $html;
                    })
                    ->html() // Penting, agar HTML tampil di table
                    ->sortable(false),

                TextColumn::make('total_weight_actual')
                    ->label('Total Weight')
                    ->formatStateUsing(fn ($state) => $state !== null ? number_format($state, 2).' kg' : '-'),

                TextColumn::make('total_volume')
                    ->label('Total Volume')
                    ->formatStateUsing(
                        fn ($state) => $state !== null ? number_format($state, 0).' cm³' : '-'
                    ),

                TextColumn::make('total_weight_volumetric')
                    ->label('Total Weight Volumetric')
                    ->formatStateUsing(fn ($state) => $state !== null ? number_format($state, 2).' kg' : '-'),

                TextColumn::make('shipping_cost')
                    ->label('Shipping Cost')
                    ->money('AUD'), // ini sudah otomatis A$

                TextColumn::make('shipping_address')
                    ->label('Alamat')
                    ->url(fn ($record) => $record->shipping_lat && $record->shipping_lng
                        ? "https://www.google.com/maps/search/?api=1&query={$record->shipping_lat},{$record->shipping_lng}"
                        : 'https://www.google.com/maps/search/?api=1&query='.urlencode($record->shipping_address))
                    ->openUrlInNewTab()
                    ->formatStateUsing(fn ($state) => $state ?: '-'),

                TextColumn::make('invoice') // nama kolom tidak harus ada di DB; kita set state manual
                    ->label('Invoice')
                    ->getStateUsing(fn ($record) => $record->invoice_url ? '📄 View' : '-')
                    ->url(fn ($record) => $record->invoice_url)
                    ->openUrlInNewTab()
                    ->sortable(false)
                    ->wrap(),
            ])
            ->filters([
                Filter::make('needs_courier')
                    ->label('Waiting for a courier')
                    ->query(fn ($query) => $query->where('fulfilled_by', FulfilledBy::Courier->value)
                        ->whereNull('partner_id')
                        ->where('delivery_status', DeliveryStatus::Confirmed->value)),
                SelectFilter::make('delivery_status')
                    ->options(DeliveryStatus::options()),

                SelectFilter::make('business_id')
                    ->relationship('business', 'name')
                    ->label('Business'),

                Filter::make('created_at')
                    ->form([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                    ])
                    ->query(function ($query, array $data) {
                        return $query
                            ->when($data['from'], fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'], fn ($q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('assignPartner')
                    ->label('Assign Partner')
                    ->icon('heroicon-o-user')
                    ->requiresConfirmation()
                    ->form([
                        Select::make('partner_id')
                            ->relationship(
                                'partner',
                                'name',
                                fn ($query) => $query->whereHas('roles', fn ($q) => $q->where('name', 'partner'))
                            )
                            ->required(),
                    ])
                    ->action(function ($record, array $data) {
                        $record->update(array_filter([
                            'partner_id' => $data['partner_id'],
                            // Handing a confirmed order to a courier moves it to "Courier assigned" (customer is notified).
                            'delivery_status' => $record->delivery_status === DeliveryStatus::Confirmed ? DeliveryStatus::Assigned->value : null,
                        ]));

                        self::messagePartner((int) $data['partner_id'], "Good on ya! Order #{$record->order_number} is now yours to handle.");

                        Notification::make()
                            ->title('Partner assigned successfully')
                            ->success()
                            ->send();
                    })
                    ->visible(fn ($record) => ! $record->partner),

                Tables\Actions\Action::make('removePartner')
                    ->label('Remove Partner')
                    ->icon('heroicon-o-user')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function ($record) {
                        $partner = $record->partner;
                        $record->update(['partner_id' => null]);

                        self::messagePartner($partner->id, "You've been unassigned from Order #{$record->order_number}.");

                        Notification::make()
                            ->title('Partner removed successfully')
                            ->success()
                            ->send();
                    })
                    ->visible(fn ($record) => $record->partner),

                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),

                // Confirm Payment
                Tables\Actions\Action::make('confirmPayment')
                    ->label('Confirm Payment')
                    ->icon('heroicon-o-check')
                    ->color('success')
                    ->requiresConfirmation()
                    ->form(fn (Order $record) => $record->delivery_option === 'delivery' ? [
                        Select::make('fulfilled_by')
                            ->label('Who delivers?')
                            ->options(FulfilledBy::options())
                            ->default(FulfilledBy::Courier->value)
                            ->required(),
                    ] : [])
                    ->action(function (Order $record, array $data) {
                        try {
                            app(ApproveOrder::class)->handle($record, FulfilledBy::tryFrom($data['fulfilled_by'] ?? ''));

                            Notification::make()
                                ->title('Payment confirmed successfully!')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Failed to confirm payment')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->visible(
                        fn (Order $record) => $record->delivery_status === DeliveryStatus::Waiting &&
                            $record->payment?->status === PaymentStatus::Pending
                    ),

                // Cancel Payment
                Tables\Actions\Action::make('cancelPayment')
                    ->label('Cancel Payment')
                    ->icon('heroicon-o-x-mark')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function (Order $record) {
                        try {
                            app(RejectOrder::class)->handle($record);

                            Notification::make()
                                ->title('Payment canceled successfully!')
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Failed to cancel payment')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->visible(
                        fn (Order $record) => $record->delivery_status === DeliveryStatus::Waiting &&
                            $record->payment?->status === PaymentStatus::Pending
                    ),

                Tables\Actions\Action::make('refund')
                    ->label('Refund')
                    ->icon('heroicon-o-receipt-refund')
                    ->color('warning')
                    ->modalDescription(fn (Order $record) => 'The customer paid A$'.number_format($record->chargedCents() / 100, 2)
                        .'; A$'.number_format($record->refundableCents() / 100, 2).' can still be refunded. Refunds come out of the store\'s payout. The customer is emailed.')
                    ->form(fn (Order $record) => [
                        TextInput::make('amount')
                            ->label('Amount')
                            ->prefix('AUD')
                            ->numeric()
                            ->minValue(0.01)
                            ->maxValue($record->refundableCents() / 100)
                            ->default(number_format($record->refundableCents() / 100, 2, '.', ''))
                            ->required(),
                        TextInput::make('reason')
                            ->maxLength(255)
                            ->placeholder('e.g. Item missing from the order'),
                    ])
                    ->action(function (Order $record, array $data) {
                        try {
                            $refund = app(RefundOrder::class)->handle(
                                $record,
                                (int) round((float) $data['amount'] * 100),
                                $data['reason'] ?: null,
                                auth()->user(),
                            );

                            Notification::make()
                                ->title('Refunded A$'.number_format((float) $refund->amount, 2))
                                ->success()
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Refund failed')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->visible(fn (Order $record) => $record->refundableCents() > 0),
            ])
            ->headerActions([
                Tables\Actions\Action::make('export')
                    ->label('Export Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->form([
                        DatePicker::make('from')->label('From'),
                        DatePicker::make('until')->label('Until'),
                        Select::make('business_id')
                            ->label('Business')
                            ->relationship('business', 'name')
                            ->searchable(),
                        Select::make('payment_status')
                            ->options(PaymentStatus::options()),
                        Select::make('delivery_status')
                            ->options(DeliveryStatus::options()),
                    ])
                    ->action(function (array $data) {
                        $params = [];
                        foreach (['from', 'until', 'business_id', 'payment_status', 'delivery_status'] as $field) {
                            if (! empty($data[$field])) {
                                $params[$field] = $data[$field];
                            }
                        }

                        return redirect()->route('export.orders', $params);
                    }),
            ])
            // Orders are financial records: cancel them (Cancel Payment / status) instead of deleting.
            ->bulkActions([]);
    }

    /**
     * System message from the support account to a delivery partner.
     */
    private static function messagePartner(int $partnerId, string $text): void
    {
        $chat = ChatService::withSupport($partnerId);

        if ($chat) {
            ChatService::sendMessage($chat->id, User::supportAgent()->id, $text, 'system');
        }
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListOrders::route('/'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
            'view' => Pages\ViewOrder::route('/{record}'),
        ];
    }
}
