<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TypeResource\Pages;
use App\Filament\Support\DeletionGuard;
use App\Models\Type;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

/**
 * TypeResource Class
 *
 * This resource handles CRUD operations for the `Type` model using Filament.
 */
class TypeResource extends Resource
{
    /**
     * @var string|null The associated model for this resource.
     */
    protected static ?string $model = Type::class;

    public static function getNavigationBadge(): ?string
    {
        return Type::count(); // Menampilkan jumlah total data booking
    }

    /**
     * @var string|null The navigation group where this resource will be categorized in the admin panel.
     */
    protected static ?string $navigationGroup = 'Content Management';

    /**
     * @var int|null The sort order of this resource in the navigation.
     */
    protected static ?int $navigationSort = 1;

    /**
     * @var string|null The icon for this resource in the Filament navigation.
     */
    protected static ?string $navigationIcon = 'heroicon-o-adjustments-horizontal';

    /**
     * Define the form schema for creating and editing records.
     */
    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                // Text input field for the business type title
                Forms\Components\TextInput::make('title')
                    ->label('Type Business')
                    ->required()
                    ->maxLength(255),
            ]);
    }

    /**
     * Define the table schema for listing records.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                // Column to display the business type title
                Tables\Columns\TextColumn::make('title')
                    ->label('Type Business')
                    ->sortable()
                    ->searchable(),
            ])
            ->filters([
                // Define table filters here if needed
            ])
            ->actions([
                // View action to display record details
                Tables\Actions\ViewAction::make(),
                // Edit action to modify records
                Tables\Actions\EditAction::make(),
                // Delete action to remove records
                Tables\Actions\DeleteAction::make()
                    ->before(DeletionGuard::single(fn (Type $type) => static::deletionBlocker($type))),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // Bulk delete action
                    Tables\Actions\DeleteBulkAction::make()
                        ->before(DeletionGuard::bulk(fn (Type $type) => static::deletionBlocker($type))),
                ]),
            ]);
    }

    /**
     * Define related resources or models.
     */
    public static function getRelations(): array
    {
        return [
            // Define relationships here if necessary
        ];
    }

    /**
     * Define the pages for this resource.
     */
    /**
     * Why this record cannot be deleted, or null when it can.
     */
    public static function deletionBlocker(Type $type): ?string
    {
        return $type->businesses()->withTrashed()->exists()
            ? "\"{$type->title}\" is used by businesses. Move them to another type first."
            : null;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListTypes::route('/'),
            'create' => Pages\CreateType::route('/create'),
            'edit' => Pages\EditType::route('/{record}/edit'),
        ];
    }
}
