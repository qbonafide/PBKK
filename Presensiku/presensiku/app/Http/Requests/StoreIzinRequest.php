<?php

namespace App\Http\Requests;

use App\Enums\JenisIzin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreIzinRequest extends FormRequest
{
    /** Rentang maksimal 14 hari kalender. */
    public const MAKS_HARI = 14;

    public function authorize(): bool
    {
        return $this->user()?->karyawan !== null;
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::enum(JenisIzin::class)],
            'tanggal_mulai' => ['required', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'alasan' => ['required', 'string', 'min:10', 'max:500'],
            'lampiran' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis.required' => 'Pilih jenis pengajuan: izin, sakit, atau cuti.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai harus sama dengan atau setelah tanggal mulai.',
            'alasan.min' => 'Alasan minimal 10 karakter. Tulis sedikit lebih jelas.',
            'lampiran.mimes' => 'Lampiran harus berupa JPG, PNG, atau PDF.',
            'lampiran.max' => 'Ukuran lampiran maksimal 2 MB.',
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->hasAny(['tanggal_mulai', 'tanggal_selesai'])) {
                    return;
                }
                $mulai = Carbon::parse($this->input('tanggal_mulai'));
                $selesai = Carbon::parse($this->input('tanggal_selesai'));
                if ($mulai->diffInDays($selesai) + 1 > self::MAKS_HARI) {
                    $validator->errors()->add('tanggal_selesai', 'Rentang pengajuan maksimal 14 hari kalender dari tanggal mulai.');
                }
            },
        ];
    }
}
