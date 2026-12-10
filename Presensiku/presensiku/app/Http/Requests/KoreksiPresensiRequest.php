<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class KoreksiPresensiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_keluar' => ['nullable', 'date_format:H:i', 'after:jam_masuk'],
            'alasan_koreksi' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'jam_keluar.after' => 'Jam keluar harus setelah jam masuk.',
            'alasan_koreksi.required' => 'Tulis alasan koreksi supaya tercatat di jejak audit.',
        ];
    }
}
