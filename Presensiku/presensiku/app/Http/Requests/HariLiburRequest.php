<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HariLiburRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'tanggal' => ['required', 'date_format:Y-m-d', Rule::unique('hari_libur', 'tanggal')->ignore($this->route('hariLibur'))],
            'keterangan' => ['required', 'string', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return ['tanggal.unique' => 'Tanggal ini sudah terdaftar sebagai hari libur.'];
    }
}
