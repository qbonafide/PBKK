<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TolakIzinRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /** I-6: catatan wajib saat menolak. */
    public function rules(): array
    {
        return [
            'catatan' => ['required', 'string', 'min:5', 'max:500'],
        ];
    }

    public function messages(): array
    {
        return [
            'catatan.required' => 'Tulis alasan penolakan supaya karyawan tahu apa yang perlu diperbaiki.',
            'catatan.min' => 'Catatan penolakan minimal 5 karakter.',
        ];
    }
}
