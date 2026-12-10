<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePresensiManualRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        return [
            'karyawan_id' => ['required', 'integer', 'exists:karyawan,id'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'jam_masuk' => ['required', 'date_format:H:i'],
            'jam_keluar' => ['nullable', 'date_format:H:i', 'after:jam_masuk'],
            'alasan_koreksi' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.before_or_equal' => 'Presensi manual tidak bisa untuk tanggal yang belum terjadi.',
            'jam_keluar.after' => 'Jam keluar harus setelah jam masuk.',
            'alasan_koreksi.required' => 'Tulis alasan, mis. "Lupa check in, dikonfirmasi atasan".',
        ];
    }
}
