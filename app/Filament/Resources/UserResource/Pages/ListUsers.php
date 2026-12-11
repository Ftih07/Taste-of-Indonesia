<?php

namespace App\Filament\Resources\UserResource\Pages;

use App\Filament\Resources\UserResource;
use App\Models\User;
use Filament\Actions;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Validation\Rules\Password;

class ListUsers extends ListRecords
{
    protected static string $resource = UserResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Delivery partners (Indonesian export partners) get their own login for /partner.
            Actions\Action::make('createPartner')
                ->label('New delivery partner')
                ->icon('heroicon-o-truck')
                ->form([
                    TextInput::make('name')->label('Company or contact name')->required()->maxLength(255),
                    TextInput::make('email')->email()->required()->maxLength(255)->unique(User::class, 'email'),
                    TextInput::make('password')->password()->revealable()->required()->rule(Password::defaults())
                        ->helperText('Share it with the partner; they can change it with "Forgot password?" on /partner/login.'),
                ])
                ->action(function (array $data) {
                    $partner = User::create([
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'password' => $data['password'],
                    ]);
                    $partner->forceFill(['email_verified_at' => now()])->save();
                    $partner->addRole('partner');

                    Notification::make()
                        ->title("{$partner->name} can now sign in at /partner/login")
                        ->success()
                        ->send();
                }),
        ];
    }
}
