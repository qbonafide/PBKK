<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->karyawan !== null;
    }

    public function rules(): array
    {
        return [
            'no_hp' => ['nullable', 'string', 'regex:/^\+?[0-9 \-]{8,20}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, atau tanda hubung (8–20 karakter).',
        ];
    }
}
