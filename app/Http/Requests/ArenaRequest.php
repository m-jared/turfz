<?php

namespace App\Http\Requests;

use App\Models\Arena;
use App\Rules\KenyanPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

/**
 * FR-03: name, location (address and map coordinates), description, opening
 * hours, hourly price and up to ten photos.
 */
class ArenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isOwner();
    }

    protected function prepareForValidation(): void
    {
        // The original create form used "price"; accept both names.
        if (! $this->has('price_per_hour') && $this->has('price')) {
            $this->merge(['price_per_hour' => $this->input('price')]);
        }
        foreach (['opens_at', 'closes_at'] as $field) {
            if ($this->filled($field)) {
                $this->merge([$field => substr($this->input($field), 0, 5)]);
            }
        }
    }

    public function rules(): array
    {
        $creating = ! $this->route('arena');
        $kb = config('turfz.max_photo_kb');

        return [
            'name' => ['required', 'string', 'max:50'],
            'capacity' => ['required', 'integer', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:20', new KenyanPhone()],
            'email' => ['required', 'email', 'max:255'],
            'location' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-5,5'],
            'longitude' => ['required', 'numeric', 'between:33,42'],
            'price_per_hour' => ['required', 'numeric', 'min:0', 'max:100000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'opens_at' => ['required', 'date_format:H:i'],
            'closes_at' => ['required', 'date_format:H:i', 'after:opens_at'],
            'lights' => ['required', 'in:yes,no'],
            'image' => [$creating ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$kb}"],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', "max:{$kb}"],
            'instagram' => ['nullable', 'string', 'max:255'],
            'facebook' => ['nullable', 'string', 'max:255'],
            'whatsapp' => ['nullable', 'string', 'max:255'],
            'x_link' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'latitude.required' => 'Pick the turf on the map: choose an area or use your current location to fill in the coordinates.',
            'latitude.between' => 'The coordinates must be in Kenya.',
            'longitude.between' => 'The coordinates must be in Kenya.',
            'image.max' => 'Each photo must be 5 MB or smaller.',
            'photos.*.max' => 'Each photo must be 5 MB or smaller.',
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            /** @var Arena|null $arena */
            $arena = $this->route('arena');
            $max = config('turfz.max_photos');
            $existing = $arena ? $arena->photoCount() : 0;
            $replacingCover = $arena && $arena->main_image && $this->hasFile('image');
            $incoming = count($this->file('photos', [])) + ($this->hasFile('image') && ! $replacingCover ? 1 : 0);

            if ($existing + $incoming > $max) {
                $validator->errors()->add('photos', "A turf can have at most {$max} photos (including the cover). It has {$existing} already.");
            }
        }];
    }
}
