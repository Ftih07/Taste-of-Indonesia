<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

/**
 * Create or update a product from the seller dashboard.
 */
class ProductRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'price' => 'required|numeric|min:0|max:100000',
            'serving' => 'nullable|string|max:255',
            'desc' => 'nullable|string|max:5000',
            'max_distance' => 'nullable|numeric|min:1',
            'stock' => 'required|integer|min:0',
            'weight' => 'nullable|numeric|min:0',
            'length' => 'nullable|numeric|min:0',
            'width' => 'nullable|numeric|min:0',
            'height' => 'nullable|numeric|min:0',
            'option_groups' => 'array',
            'option_groups.*' => ['integer', $this->ownedByBusiness('product_option_groups')],
            'categories' => 'array',
            'categories.*' => ['integer', $this->ownedByBusiness('categories')],

        ];
    }

    /**
     * The id exists in $table and belongs to the signed-in seller's business,
     * so a seller cannot attach another business's option groups or categories.
     */
    private function ownedByBusiness(string $table): Exists
    {
        return Rule::exists($table, 'id')->where('business_id', $this->user()->business?->id);
    }
}
