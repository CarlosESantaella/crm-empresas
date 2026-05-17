<?php

namespace App\Http\Requests;

use App\Enums\PhoneStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('companies', 'name'),
            ],
            'sectors' => ['array'],
            'sectors.*' => ['integer', 'exists:sectors,id'],
            'phones' => ['array'],
            'phones.*.number' => ['required', 'string', 'max:50'],
            'phones.*.contact_name' => ['nullable', 'string', 'max:255'],
            'phones.*.position' => ['nullable', 'string', 'max:255'],
            'phones.*.status' => ['required', Rule::enum(PhoneStatus::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'name' => 'nombre de la compañía',
            'phones.*.number' => 'número de teléfono',
            'phones.*.contact_name' => 'nombre de contacto',
            'phones.*.position' => 'cargo',
            'phones.*.status' => 'estado del teléfono',
        ];
    }
}
