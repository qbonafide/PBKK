<?php

namespace App\Controllers\Admin;

use App\Models\ActivityLogModel;
use App\Models\SettingModel;
use CodeIgniter\HTTP\RedirectResponse;

/** Pengaturan aplikasi (admin). */
class SettingController extends AdminBaseController
{
    public function index(): string
    {
        $m = model(SettingModel::class);

        return view('admin/settings', [
            'title' => 'Pengaturan',
            's'     => array_combine(array_keys(SettingModel::DEFAULTS), array_map([$m, 'get'], array_keys(SettingModel::DEFAULTS))),
            'key'   => (string) env('payment.serverKey', ''),
        ]);
    }

    public function save(): RedirectResponse
    {
        if (! $this->validate([
            'app_name'       => 'required|max_length[60]',
            'support_email'  => 'required|valid_email',
            'support_phone'  => 'permit_empty|max_length[30]',
            'payment_expiry' => 'required|is_natural_no_zero|less_than_equal_to[1440]',
            'admin_fee'      => 'required|is_natural',
            'max_per_order'  => 'required|is_natural_no_zero|less_than_equal_to[20]',
        ], [
            'payment_expiry' => ['is_natural_no_zero' => 'Batas waktu pembayaran minimal 1 menit.'],
            'support_email'  => ['valid_email' => 'Email bantuan tidak valid.'],
        ])) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $p = $this->request->getPost();
        foreach (['require_approval', 'notify_eticket', 'notify_reminder', 'notify_h1', 'notify_lowstock'] as $flag) {
            $p[$flag] = empty($p[$flag]) ? '0' : '1';
        }
        model(SettingModel::class)->put($p);
        model(ActivityLogModel::class)->record(auth_id(), 'settings.update', 'Memperbarui pengaturan aplikasi');

        return redirect()->back()->with('toast', 'Pengaturan disimpan.');
    }
}
