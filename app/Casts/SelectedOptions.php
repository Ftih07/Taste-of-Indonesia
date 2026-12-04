<?php

namespace App\Casts;

use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Selected product options stored on cart and order lines.
 *
 * Older rows were saved double-encoded (a JSON string inside JSON), so
 * reading decodes until it gets an array. Writing always stores plain JSON.
 *
 * @implements CastsAttributes<array<int, mixed>|null, array<int, mixed>|string|null>
 */
class SelectedOptions implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?array
    {
        for ($i = 0; is_string($value) && $i < 3; $i++) {
            $value = json_decode($value, true);
        }

        return is_array($value) && $value !== [] ? $value : null;
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        if (is_string($value)) {
            $value = $this->get($model, $key, $value, $attributes);
        }

        return empty($value) ? null : json_encode($value);
    }
}
