<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartemenRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['kode' => strtoupper(trim((string) $this->input('kode')))]);
    }

    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'max:10', 'alpha_dash', Rule::unique('departemen', 'kode')->ignore($this->route('departemen'))],
            'nama' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return ['kode.unique' => 'Kode departemen ini sudah dipakai.'];
    }
}
