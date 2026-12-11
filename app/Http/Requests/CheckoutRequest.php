<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'business_id' => ['required', 'integer', 'exists:businesses,id'],
            'delivery_option' => ['required', 'string', 'in:pickup,delivery'],
            'shipping_address' => ['required_if:delivery_option,delivery', 'nullable', 'string', 'max:500'],
            'shipping_lat' => ['required_if:delivery_option,delivery', 'nullable', 'numeric', 'between:-90,90'],
            'shipping_lng' => ['required_if:delivery_option,delivery', 'nullable', 'numeric', 'between:-180,180'],
            'pickup_business_id' => ['nullable', 'integer'],
            'delivery_note' => ['nullable', 'string', 'max:1000'],
            'voucher_code' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function coordinate(string $key): ?float
    {
        return $this->filled($key) ? (float) $this->input($key) : null;
    }
}
