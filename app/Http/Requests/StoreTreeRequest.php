<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTreeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'seed_type_id' => [
                'required',
                'integer',
                // Solo las semillas iniciales se plantan libremente; las demás salen de la tienda.
                Rule::exists('seed_types', 'id')->where('is_starter', true),
            ],
        ];
    }
}
