<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProsperityExpoSentEmailResource\Pages;
use App\Jobs\SendProsperityExpoInvitation;
use App\Models\ProsperityExpoSentEmail;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Collection;

class ProsperityExpoSentEmailResource extends Resource
{
    protected static ?string $model = ProsperityExpoSentEmail::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Prosperity Expo';

    public static function form(Form $form): Form
    {
        return $form->schema([
            TextInput::make('recipient_name'),
            TextInput::make('email')->email()->required(),
            TextInput::make('company_brand'),
            TextInput::make('participant_type'),
            TextInput::make('link'),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('recipient_name'),
                TextColumn::make('email'),
                TextColumn::make('sent_at')->dateTime(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\Action::make('sendEmail')
                    ->label('Send Email')
                    ->color('success')
                    ->action(function ($record) {
                        SendProsperityExpoInvitation::dispatch($record);

                        Notification::make()->success()->title('Invitation queued')->send();
                    }),
            ])
            ->filters([
                TernaryFilter::make('sent_at')
                    ->label('Email Status')
                    ->trueLabel('Sent')
                    ->falseLabel('Not Sent')
                    ->nullable()
                    ->queries(
                        true: fn ($query) => $query->whereNotNull('sent_at'),
                        false: fn ($query) => $query->whereNull('sent_at'),
                        blank: fn ($query) => $query,
                    ),
            ])
            ->bulkActions([
                Tables\Actions\BulkAction::make('sendSelectedEmails')
                    ->label('Send Selected Emails')
                    ->icon('heroicon-o-paper-airplane')
                    ->color('success')
                    ->requiresConfirmation()
                    ->action(function (Collection $records) {
                        $records->each(fn ($record) => SendProsperityExpoInvitation::dispatch($record));

                        Notification::make()->success()->title("{$records->count()} invitations queued")
                            ->body('They are sent in the background; the Sent column fills in as each one goes out.')
                            ->send();
                    })
                    ->deselectRecordsAfterCompletion(),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProsperityExpoSentEmails::route('/'),
            'create' => Pages\CreateProsperityExpoSentEmail::route('/create'),
            'edit' => Pages\EditProsperityExpoSentEmail::route('/{record}/edit'),
        ];
    }

    /**
     * Get navigation badge (show count of participants)
     * This method displays the total number of participants next to the navigation item in the sidebar.
     */
    public static function getNavigationBadge(): ?string
    {
        // Counts all records in the associated model's table.
        return static::getModel()::count();
    }
}
