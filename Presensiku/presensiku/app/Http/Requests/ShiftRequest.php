<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ShiftRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:50', Rule::unique('shift', 'nama')->ignore($this->route('shift'))],
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_pulang' => ['required', 'date_format:H:i', 'after:jam_masuk'],
            'toleransi_menit' => ['required', 'integer', 'min:0', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama.unique' => 'Shift dengan nama ini sudah ada.',
            'jam_pulang.after' => 'Jam pulang harus setelah jam masuk (shift lintas tengah malam belum didukung).',
        ];
    }
}
