<?php

namespace App\Filament\Resources;

use App\Enums\DiscountType;
use App\Filament\Resources\VoucherResource\Pages;
use App\Models\Voucher;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * Discount vouchers for chosen stores. The store bears the discount: it
 * comes off the order total and so off the store's payout.
 */
class VoucherResource extends Resource
{
    protected static ?string $model = Voucher::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'Orders';

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Section::make('Voucher')
                ->schema([
                    Forms\Components\TextInput::make('code')
                        ->required()
                        ->maxLength(50)
                        ->alphaDash()
                        ->unique(ignoreRecord: true)
                        ->extraInputAttributes(['style' => 'text-transform: uppercase'])
                        ->dehydrateStateUsing(fn (?string $state) => strtoupper(trim((string) $state)))
                        ->helperText('What customers type at checkout, e.g. SELAMATDATANG. Not case-sensitive.'),
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->helperText('Shown to the customer once applied, e.g. "Welcome offer".'),
                    Forms\Components\Textarea::make('description')
                        ->rows(2)
                        ->columnSpanFull()
                        ->helperText('Internal notes (optional).'),
                ])->columns(2),

            Forms\Components\Section::make('Discount')
                ->description('Comes off the items subtotal (not delivery or fees) and is deducted from the store\'s payout.')
                ->schema([
                    Forms\Components\ToggleButtons::make('discount_type')
                        ->options(DiscountType::class)
                        ->default(DiscountType::Percent->value)
                        ->inline()
                        ->live()
                        ->required(),
                    Forms\Components\TextInput::make('discount_value')
                        ->label(fn (Get $get) => self::isPercent($get) ? 'Percentage off' : 'Amount off')
                        ->numeric()
                        ->required()
                        ->minValue(0.01)
                        ->maxValue(fn (Get $get) => self::isPercent($get) ? 100 : null)
                        ->prefix(fn (Get $get) => self::isPercent($get) ? null : 'A$')
                        ->suffix(fn (Get $get) => self::isPercent($get) ? '%' : null),
                    Forms\Components\TextInput::make('max_discount')
                        ->label('Maximum discount')
                        ->numeric()
                        ->minValue(0.01)
                        ->prefix('A$')
                        ->helperText('Optional cap for a percentage.')
                        ->visible(fn (Get $get) => self::isPercent($get)),
                    Forms\Components\TextInput::make('min_subtotal')
                        ->label('Minimum subtotal')
                        ->numeric()
                        ->minValue(0)
                        ->prefix('A$')
                        ->helperText('Optional.'),
                ])->columns(2),

            Forms\Components\Section::make('Where and how often')
                ->schema([
                    Forms\Components\Select::make('businesses')
                        ->label('Stores')
                        ->relationship('businesses', 'name')
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->required()
                        ->columnSpanFull()
                        ->helperText('Only these stores accept the code. Agree it with them first: they bear the discount.'),
                    Forms\Components\DateTimePicker::make('starts_at')
                        ->label('Starts')
                        ->timezone(config('marketplace.timezone'))
                        ->helperText('Empty = straight away.'),
                    Forms\Components\DateTimePicker::make('ends_at')
                        ->label('Ends')
                        ->timezone(config('marketplace.timezone'))
                        ->after('starts_at')
                        ->helperText('Empty = no end date.'),
                    Forms\Components\TextInput::make('usage_limit')
                        ->label('Total uses')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->helperText('All customers together. Empty = unlimited.'),
                    Forms\Components\TextInput::make('per_customer_limit')
                        ->label('Uses per customer')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->default(1)
                        ->required(),
                    Forms\Components\Toggle::make('is_active')
                        ->label('Active')
                        ->default(true)
                        ->helperText('Switch off to stop new uses straight away.'),
                ])->columns(2),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->searchable()->weight('bold')->copyable(),
                Tables\Columns\TextColumn::make('name')->searchable()->limit(30),
                Tables\Columns\TextColumn::make('summary')
                    ->label('Discount')
                    ->getStateUsing(fn (Voucher $record) => $record->summary()),
                Tables\Columns\TextColumn::make('businesses_count')
                    ->label('Stores')
                    ->counts('businesses'),
                Tables\Columns\TextColumn::make('uses_count')
                    ->label('Used')
                    ->counts('uses')
                    ->formatStateUsing(fn (int $state, Voucher $record) => $record->usage_limit ? "{$state} / {$record->usage_limit}" : (string) $state),
                Tables\Columns\TextColumn::make('ends_at')
                    ->label('Ends')
                    ->dateTime('d M Y H:i', config('marketplace.timezone'))
                    ->placeholder('No end')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('is_active')->label('Active'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')->label('Active'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                // Used vouchers stay for the order history: switch them off instead.
                Tables\Actions\DeleteAction::make()
                    ->before(function (Voucher $record, Tables\Actions\DeleteAction $action) {
                        if ($record->orders()->exists()) {
                            Notification::make()->title('This voucher has been used')->body('Switch it off instead, so past orders keep their link to it.')->danger()->send();
                            $action->cancel();
                        }
                    }),
            ]);
    }

    private static function isPercent(Get $get): bool
    {
        $type = $get('discount_type');

        return ($type instanceof DiscountType ? $type->value : $type) !== DiscountType::Fixed->value;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVouchers::route('/'),
            'create' => Pages\CreateVoucher::route('/create'),
            'edit' => Pages\EditVoucher::route('/{record}/edit'),
        ];
    }
}
