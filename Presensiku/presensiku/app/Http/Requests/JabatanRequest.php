<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JabatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100', Rule::unique('jabatan', 'nama')->ignore($this->route('jabatan'))],
        ];
    }

    public function messages(): array
    {
        return ['nama.unique' => 'Jabatan dengan nama ini sudah ada.'];
    }
}
