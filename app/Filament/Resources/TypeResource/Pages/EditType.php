<?php

namespace App\Filament\Resources\TypeResource\Pages;

use App\Filament\Resources\TypeResource;
use App\Filament\Support\DeletionGuard;
use App\Models\Type;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditType extends EditRecord
{
    protected static string $resource = TypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(DeletionGuard::single(fn (Type $type) => TypeResource::deletionBlocker($type))),
        ];
    }
}
