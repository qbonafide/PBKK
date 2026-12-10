<?php

namespace App\Http\Requests;

use App\Models\Karyawan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class KaryawanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    public function rules(): array
    {
        /** @var Karyawan|null $karyawan */
        $karyawan = $this->route('karyawan');

        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($karyawan?->user_id)],
            'nip' => ['required', 'string', 'max:20', 'alpha_dash', Rule::unique('karyawan', 'nip')->ignore($karyawan?->id)],
            'no_hp' => ['nullable', 'string', 'regex:/^\+?[0-9 \-]{8,20}$/'],
            'departemen_id' => ['required', 'integer', 'exists:departemen,id'],
            'jabatan_id' => ['required', 'integer', 'exists:jabatan,id'],
            'shift_id' => ['required', 'integer', 'exists:shift,id'],
            'tanggal_bergabung' => ['required', 'date_format:Y-m-d'],
            'jatah_cuti' => ['required', 'integer', 'min:0', 'max:60'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'nip.unique' => 'NIP ini sudah dipakai karyawan lain.',
            'no_hp.regex' => 'Nomor HP hanya boleh berisi angka, spasi, atau tanda hubung (8–20 karakter).',
        ];
    }
}
