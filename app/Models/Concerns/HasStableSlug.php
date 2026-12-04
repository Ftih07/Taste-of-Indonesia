<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * A unique slug generated once, on create. It does not follow later
 * renames: public URLs, search results and printed QR codes keep working.
 */
trait HasStableSlug
{
    /**
     * The text the slug is generated from (e.g. the title or name).
     */
    abstract protected function slugSource(): string;

    public static function bootHasStableSlug(): void
    {
        static::creating(function (self $model) {
            if (blank($model->getAttribute('slug'))) {
                $model->setAttribute('slug', static::uniqueSlug($model->slugSource()));
            }
        });
    }

    public static function uniqueSlug(string $source): string
    {
        $base = Str::slug($source) ?: Str::lower(Str::random(8));
        $slug = $base;

        // Include soft-deleted rows: the unique index covers them too.
        for ($i = 2; static::query()->withoutGlobalScopes()->where('slug', $slug)->exists(); $i++) {
            $slug = "{$base}-{$i}";
        }

        return $slug;
    }
}
