<?php

namespace App\Http\Requests;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;

class UpdateBusinessRequest extends FormRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'type_id' => 'required|exists:types,id',
            'name' => 'required|string|max:255',
            'status_mode' => 'required|in:auto,manual_open,manual_closed',
            'description' => 'nullable|string',
            'meta_keywords' => 'nullable|string|max:500',
            'food_categories' => 'nullable|array',
            'food_categories.*' => 'exists:food_categories,id',
            'logo' => 'nullable|image|max:5120',

            'country' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'address' => 'required|string',
            'location' => 'required|url',
            'iframe_url' => 'nullable|string|max:2048',
            'latitude' => 'nullable|string|max:255',
            'longitude' => 'nullable|string|max:255',

            // Validasi repeater contact
            'contact' => 'nullable|array',
            'contact.*.type' => 'required|string|in:email,wa,telp,telegram',
            'contact.*.details' => 'required|string|max:255',

            'services' => 'nullable|array',
            'services.*' => 'string',

            'menu' => 'nullable|file|max:10240|mimes:pdf,jpeg,png,jpg,webp',

            // Gallery rows: existing ones carry an id; new ones need an image.
            'gallery_data' => 'nullable|array|max:30',
            'gallery_data.*.id' => 'nullable|integer',
            'gallery_data.*.title' => 'nullable|string|max:255',
            'gallery_data.*.image' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',

            'open_hours_keys' => 'nullable|array',
            'open_hours_keys.*' => 'nullable|string|max:100',
            'open_hours_values' => 'nullable|array',
            'open_hours_values.*' => 'nullable|string|max:100',

            'order' => 'nullable|array',
            'order.*.platform' => 'required|string',
            'order.*.link' => 'nullable|url',
            'order.*.name' => 'nullable|string',

            'reserve' => 'nullable|array',
            'reserve.*.platform' => 'required|string',
            'reserve.*.link' => 'nullable|url',
            'reserve.*.name' => 'nullable|string',

            'media_social' => 'nullable|array',
            'media_social.*.platform' => 'required|string',
            'media_social.*.link' => 'required|url',

        ];
    }

    /**
     * Opening hours as {day: "HH:MM - HH:MM"} from the paired key/value
     * inputs; "9.00-17.00" style input is normalised, anything unparsable
     * is kept as typed.
     *
     * @return array<string, string>
     */
    public function openHours(): array
    {
        $openHours = [];
        $keys = $this->input('open_hours_keys', []);
        $values = $this->input('open_hours_values', []);

        foreach ($keys as $i => $key) {
            if (! empty($key)) {
                $rawTime = $values[$i] ?? '';

                if (preg_match('/closed|tutup/i', (string) $rawTime)) {
                    $time = 'Closed';
                } elseif ($rawTime) {
                    try {
                        // Pisahkan open & close time
                        [$open, $close] = array_map('trim', explode('-', $rawTime));

                        // Normalisasi titik ke colon
                        $open = str_replace('.', ':', $open);
                        $close = str_replace('.', ':', $close);

                        // Parse pakai Carbon
                        $openTime = Carbon::parse($open)->format('H:i');
                        $closeTime = Carbon::parse($close)->format('H:i');

                        // Gabung lagi ke format standar
                        $time = $openTime.' - '.$closeTime;
                    } catch (\Exception $e) {
                        $time = $rawTime; // fallback kalau parsing gagal
                    }
                } else {
                    $time = '';
                }

                $openHours[$key] = $time;
            }
        }

        return $openHours;
    }
}
