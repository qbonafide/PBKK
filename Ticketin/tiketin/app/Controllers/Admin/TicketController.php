<?php

namespace App\Controllers\Admin;

use App\Libraries\Present;
use App\Models\ActivityLogModel;
use App\Models\TicketCategoryModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/** Kategori tiket: harga, kuota, periode penjualan (FR-018 s.d. FR-025). */
class TicketController extends AdminBaseController
{
    public function index(int $eventId): string
    {
        $ev = $this->eventOr404($eventId);

        return view('admin/events/tickets', [
            'title' => 'Kategori Tiket',
            'ev'    => Present::event($ev, model(TicketCategoryModel::class)->forEvent($eventId)),
        ]);
    }

    /** Tambah atau ubah (jika ada id). */
    public function save(int $eventId): RedirectResponse
    {
        $this->eventOr404($eventId);
        $id   = (int) $this->request->getPost('id');
        $tier = $id ? $this->tierOr404($id) : null;
        if ($tier && (int) $tier['event_id'] !== $eventId) {
            throw PageNotFoundException::forPageNotFound();
        }

        $minQuota = $tier ? (int) $tier['sold_qty'] + (int) $tier['reserved_qty'] : 1;
        if (! $this->validate([
            'ticket_name'   => 'required|max_length[80]',
            'description'   => 'permit_empty|max_length[255]',
            'price'         => 'required|numeric|greater_than_equal_to[0]',
            'quota'         => "required|is_natural_no_zero|greater_than_equal_to[{$minQuota}]",
            'max_per_order' => 'required|is_natural_no_zero|less_than_equal_to[20]',
            'sale_start'    => 'permit_empty|valid_date[Y-m-d]',
            'sale_end'      => 'permit_empty|valid_date[Y-m-d]',
        ], [
            'ticket_name'   => ['required' => 'Nama kategori wajib diisi.'],
            'price'         => ['required' => 'Harga wajib diisi.', 'numeric' => 'Harga harus angka.', 'greater_than_equal_to' => 'Harga tidak boleh negatif.'],
            'quota'         => ['required' => 'Kuota wajib diisi.', 'is_natural_no_zero' => 'Kuota minimal 1.', 'greater_than_equal_to' => "Kuota tidak boleh lebih kecil dari tiket yang sudah terjual/direservasi ({$minQuota})."],
            'max_per_order' => ['less_than_equal_to' => 'Maksimal 20 tiket per pesanan.'],
        ])) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $p     = $this->request->getPost();
        $start = $p['sale_start'] ?: null;
        $end   = $p['sale_end'] ?: null;
        if ($start && $end && $end < $start) {
            return redirect()->back()->with('error', 'Tanggal akhir penjualan harus setelah tanggal mulai.');
        }

        $data = [
            'event_id'      => $eventId,
            'ticket_name'   => trim($p['ticket_name']),
            'description'   => trim((string) $p['description']) ?: null,
            'price'         => (float) $p['price'],
            'quota'         => (int) $p['quota'],
            'max_per_order' => (int) $p['max_per_order'],
            'sale_start'    => $start ? $start . ' 00:00:00' : null,
            'sale_end'      => $end ? $end . ' 23:59:59' : null,
        ];

        $model = model(TicketCategoryModel::class);
        $tier ? $model->update($id, $data) : $model->insert($data + ['status' => 'active']);
        model(ActivityLogModel::class)->record(auth_id(), 'ticket.save', ($tier ? 'Mengubah' : 'Menambah') . ' kategori tiket ' . $data['ticket_name']);

        return redirect()->to(url_to('admin.events.tickets', $eventId))->with('toast', 'Kategori tiket disimpan.');
    }

    public function toggle(int $id): RedirectResponse
    {
        $t = $this->tierOr404($id);
        model(TicketCategoryModel::class)->update($id, ['status' => $t['status'] === 'active' ? 'inactive' : 'active']);

        return redirect()->back()->with('toast', $t['status'] === 'active' ? 'Penjualan kategori tiket dihentikan.' : 'Kategori tiket diaktifkan.');
    }

    public function delete(int $id): RedirectResponse
    {
        $t = $this->tierOr404($id);
        if (db_connect()->table('booking_items')->where('ticket_category_id', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kategori ini sudah memiliki transaksi. Nonaktifkan saja agar histori tetap utuh.');
        }
        model(TicketCategoryModel::class)->delete($id);

        return redirect()->back()->with('toast', 'Kategori tiket dihapus.');
    }

    private function tierOr404(int $id): array
    {
        $t = model(TicketCategoryModel::class)->find($id) ?? throw PageNotFoundException::forPageNotFound();
        $this->eventOr404((int) $t['event_id']);

        return $t;
    }
}
