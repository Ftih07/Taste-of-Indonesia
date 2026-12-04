<?php

namespace App\Filament\Support;

use Closure;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/**
 * Hooks for Filament delete actions: cancel the delete with a notification
 * instead of hitting a RESTRICT foreign key (which would show a 500).
 *
 *   DeleteAction::make()->before(DeletionGuard::single(fn (Type $t) => ...))
 *   DeleteBulkAction::make()->before(DeletionGuard::bulk(fn (Type $t) => ...))
 *
 * The callback returns a reason the record cannot be deleted, or null.
 */
class DeletionGuard
{
    /**
     * @template TModel of Model
     *
     * @param  Closure(TModel): ?string  $reason
     */
    public static function single(Closure $reason): Closure
    {
        return function (Model $record, $action) use ($reason): void {
            $message = $reason($record);

            if ($message !== null) {
                Notification::make()->danger()->title('Cannot delete')->body($message)->send();
                $action->cancel();
            }
        };
    }

    /**
     * @template TModel of Model
     *
     * @param  Closure(TModel): ?string  $reason
     */
    public static function bulk(Closure $reason): Closure
    {
        return function (Collection $records, $action) use ($reason): void {
            foreach ($records as $record) {
                $message = $reason($record);

                if ($message !== null) {
                    Notification::make()->danger()->title('Nothing was deleted')->body($message)->send();
                    $action->cancel();
                }
            }
        };
    }
}
