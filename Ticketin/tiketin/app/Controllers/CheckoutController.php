<?php

namespace App\Controllers;

use App\Exceptions\BusinessException;
use App\Libraries\Present;
use App\Models\EventModel;
use App\Models\TicketCategoryModel;
use App\Services\BookingService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;

/** Checkout (FR-026 s.d. FR-033). */
class CheckoutController extends BaseController
{
    public function index(string $slug): RedirectResponse|string
    {
        [$row, $ev] = $this->event($slug);

        $picked = (array) $this->request->getGet('t');
        $items  = [];
        foreach ($ev['tiers'] as $t) {
            $qty = (int) ($picked[$t['id']] ?? 0);
            if ($qty > 0 && Present::tierOpen($t)) {
                $avail   = $t['quota'] - $t['sold'] - $t['reserved'];
                $items[] = ['id' => $t['id'], 'name' => $t['name'], 'price' => $t['price'], 'qty' => min($qty, $t['max'], max(0, $avail))];
            }
        }
        $items = array_values(array_filter($items, static fn ($i) => $i['qty'] > 0));

        if (! $items) {
            return redirect()->to(url_to('events.show', $slug) . '#tiket')->with('error', 'Pilih tiket terlebih dahulu.');
        }

        return view('checkout/index', [
            'title'   => 'Checkout',
            'ev'      => $ev,
            'items'   => $items,
            'user'    => auth_user(),
            'methods' => Present::paymentMethods(),
            'fee'     => (float) setting('admin_fee'),
        ]);
    }

    public function store(string $slug): RedirectResponse
    {
        [$row] = $this->event($slug);

        if (! $this->validate([
            'name'   => 'required|min_length[3]|max_length[120]',
            'email'  => 'required|valid_email',
            'phone'  => 'required|regex_match[/^[0-9+\-\s]{8,20}$/]',
            'method' => 'required|alpha_dash',
            'agree'  => 'required',
            'attendees.*.email' => 'permit_empty|valid_email',
        ], [
            'name'   => ['required' => 'Nama pemesan wajib diisi.', 'min_length' => 'Nama minimal 3 karakter.'],
            'email'  => ['required' => 'Email wajib diisi.', 'valid_email' => 'Email pemesan tidak valid.'],
            'phone'  => ['required' => 'Nomor HP wajib diisi.', 'regex_match' => 'Nomor HP tidak valid.'],
            'method' => ['required' => 'Pilih metode pembayaran.'],
            'agree'  => ['required' => 'Kamu perlu menyetujui syarat & ketentuan.'],
            'attendees.*.email' => ['valid_email' => 'Email peserta tidak valid.'],
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $qty       = array_map('intval', (array) $this->request->getPost('qty'));
        // Peserta diindeks 0..n-1 sesuai urutan form; indeks 0 kosong = pakai data pemesan.
        $posted    = (array) $this->request->getPost('attendees');
        $attendees = [];
        for ($i = 0; $i < array_sum($qty); $i++) {
            $attendees[$i] = ['name' => (string) ($posted[$i]['name'] ?? ''), 'email' => (string) ($posted[$i]['email'] ?? '')];
        }
        if ($this->request->getPost('same')) {
            $attendees[0] = ['name' => '', 'email' => ''];
        }

        try {
            $code = (new BookingService())->create(
                auth_id(),
                $row,
                $qty,
                [
                    'name'  => trim((string) $this->request->getPost('name')),
                    'email' => strtolower(trim((string) $this->request->getPost('email'))),
                    'phone' => trim((string) $this->request->getPost('phone')),
                ],
                $attendees,
                (string) $this->request->getPost('method'),
            );
        } catch (BusinessException $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->to(url_to('customer.booking', $code));
    }

    private function event(string $slug): array
    {
        $row = model(EventModel::class)->findPublicBySlug($slug) ?? throw PageNotFoundException::forPageNotFound();

        return [$row, Present::event($row, model(TicketCategoryModel::class)->forEvent((int) $row['id']))];
    }
}
