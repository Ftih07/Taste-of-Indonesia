<?php

namespace App\Filament\Resources;

use App\Filament\Resources\UserResource\Pages;
use App\Filament\Support\DeletionGuard;
use App\Models\Business;
use App\Models\User;
use App\Services\ChatService;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Actions\Action;
use Filament\Tables\Table;

class UserResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $navigationGroup = 'User Management';

    protected static ?string $navigationLabel = 'Users';

    public static function getNavigationBadge(): ?string
    {
        return User::count();
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Name')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('email')
                    ->label('Email')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('roles.name')
                    ->label('Roles')
                    ->badge()
                    ->separator(', ')
                    ->colors([
                        'primary' => 'customer',
                        'success' => 'seller',
                        'warning' => 'partner',
                        'danger' => 'admin',
                        'gray' => 'superadmin',
                        'purple' => 'courier',
                    ]),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('role')
                    ->relationship('roles', 'name')
                    ->label('Role'),
            ])
            ->actions([
                Action::make('setPartner')
                    ->label('Assign Partner')
                    ->icon('heroicon-o-user-plus')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(
                        fn (User $record) => $record->hasRole('customer') &&
                            ! $record->hasRole('seller') &&
                            ! $record->hasRole('partner')
                    )
                    ->action(function (User $record) {
                        $record->removeRole('customer');
                        $record->addRole('partner');

                        $chat = ChatService::withSupport($record->id);

                        if ($chat) {
                            ChatService::sendMessage(
                                $chat->id,
                                User::supportAgent()->id,
                                'Selamat! Kamu sudah di-assign sebagai partner. Silakan cek dashboard kamu.',
                                'system'
                            );
                        }
                    }),

                Action::make('removePartner')
                    ->label('Remove Partner')
                    ->icon('heroicon-o-user-minus')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (User $record) => $record->hasRole('partner'))
                    ->action(function (User $record) {
                        $record->removeRole('partner');
                        $record->addRole('customer'); // opsional
                    }),

                Tables\Actions\DeleteAction::make()
                    ->before(DeletionGuard::single(fn (User $user) => static::deletionBlocker($user)))
                    ->requiresConfirmation()
                    ->color('danger')
                    ->icon('heroicon-o-trash'),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->before(DeletionGuard::bulk(fn (User $user) => static::deletionBlocker($user))),
            ]);
    }

    /**
     * Why this record cannot be deleted, or null when it can.
     */
    public static function deletionBlocker(User $user): ?string
    {
        return match (true) {
            $user->orders()->exists() => "{$user->name} has orders, which must be kept.",
            Business::withTrashed()->where('user_id', $user->id)->exists() => "{$user->name} owns a business. Revoke the ownership first.",
            default => null,
        };
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListUsers::route('/'),
        ];
    }
}
