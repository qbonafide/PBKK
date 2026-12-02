<?php

namespace App\Controllers;

use App\Exceptions\BusinessException;
use App\Libraries\Present;
use App\Models\ActivityLogModel;
use App\Models\BookingItemModel;
use App\Models\BookingModel;
use App\Models\ETicketModel;
use App\Models\PaymentModel;
use App\Models\UserModel;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\TicketService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/** Area pelanggan: tiket, pesanan, pembayaran, profil. Semua data dibatasi milik user yang login. */
class CustomerController extends BaseController
{
    public function dashboard(): RedirectResponse
    {
        return redirect()->to(url_to('customer.tickets'));
    }

    public function tickets(): string
    {
        $rows     = model(ETicketModel::class)->withDetail()->where('bookings.user_id', auth_id())->whereIn('bookings.status', ['paid'])
            ->orderBy('events.event_date', 'ASC')->findAll();
        $upcoming = $past = [];
        foreach ($rows as $r) {
            $t = Present::ticket($r);
            ($t['status'] !== 'valid' || $t['date'] < date('Y-m-d')) ? $past[] = $t : $upcoming[] = $t;
        }
        $past = array_reverse($past);

        $pending = model(BookingModel::class)->where('user_id', auth_id())->where('status', 'pending')->orderBy('id', 'DESC')->first();

        return view('customer/tickets', ['title' => 'Tiket Saya', 'upcoming' => $upcoming, 'past' => $past, 'pending' => $pending ? ['code' => $pending['booking_code']] : null]);
    }

    public function ticket(string $code): string
    {
        $t = Present::ticket($this->ownTicket($code));

        return view('customer/ticket_show', ['title' => 'E-Ticket ' . $code, 't' => $t, 'ev' => $t['event']]);
    }

    public function ticketPdf(string $code): ResponseInterface
    {
        $t = $this->ownTicket($code);

        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="e-ticket-' . $t['ticket_code'] . '.pdf"')
            ->setBody((new TicketService())->pdf([$t]));
    }

    public function bookings(): string
    {
        $filter = (string) $this->request->getGet('status');
        $q      = model(BookingModel::class)->withEvent()->where('bookings.user_id', auth_id())->orderBy('bookings.id', 'DESC');
        if (in_array($filter, ['pending', 'paid', 'expired', 'cancelled', 'refunded'], true)) {
            $q->where('bookings.status', $filter);
        }

        $list = [];
        foreach ($q->findAll() as $b) {
            $list[] = Present::booking($b, model(BookingItemModel::class)->where('booking_id', $b['id'])->findAll());
        }

        return view('customer/bookings', ['title' => 'Riwayat Pesanan', 'bookings' => $list, 'filter' => $filter]);
    }

    public function booking(string $code): string
    {
        $row     = $this->ownBooking($code);
        $booking = Present::booking($row, model(BookingItemModel::class)->where('booking_id', $row['id'])->findAll());
        $payment = model(PaymentModel::class)->where('booking_id', $row['id'])->orderBy('id', 'DESC')->first();
        $tickets = array_map([Present::class, 'ticket'], model(ETicketModel::class)->withDetail()->where('bookings.id', $row['id'])->findAll());

        return view('customer/booking_show', [
            'title'    => 'Pesanan ' . $code,
            'booking'  => $booking,
            'ev'       => $booking['event'],
            'payment'  => $payment,
            'method'   => PaymentService::method((string) ($payment['payment_method'] ?? '')),
            'tickets'  => $tickets,
            'justPaid' => (bool) session('just_paid'),
        ]);
    }

    public function receipt(string $code): ResponseInterface
    {
        $row = $this->ownBooking($code);
        if (! in_array($row['status'], ['paid', 'refunded'], true)) {
            throw PageNotFoundException::forPageNotFound();
        }
        $html = view('pdf/receipt', [
            'b'       => Present::booking($row, model(BookingItemModel::class)->where('booking_id', $row['id'])->findAll()),
            'payment' => model(PaymentModel::class)->where('booking_id', $row['id'])->where('payment_status !=', 'failed')->orderBy('id', 'DESC')->first(),
        ]);
        $pdf = new \Dompdf\Dompdf(['defaultFont' => 'Helvetica']);
        $pdf->loadHtml($html);
        $pdf->setPaper('A5');
        $pdf->render();

        return $this->response->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'attachment; filename="bukti-' . $code . '.pdf"')->setBody($pdf->output());
    }

    public function cancel(string $code): RedirectResponse
    {
        $row = $this->ownBooking($code);
        try {
            (new BookingService())->cancel((int) $row['id'], auth_id());
        } catch (BusinessException $e) {
            return $this->back($e->getMessage(), 'error');
        }

        return redirect()->to(url_to('customer.booking', $code))->with('toast', 'Pesanan dibatalkan dan tiket dikembalikan ke stok.');
    }

    /** SANDBOX: simulasikan payment gateway mengirim notifikasi pembayaran berhasil. */
    public function simulatePayment(string $code): RedirectResponse
    {
        $row = $this->ownBooking($code);
        try {
            $result = (new PaymentService())->simulatePaid($row);
        } catch (BusinessException $e) {
            return $this->back($e->getMessage(), 'error');
        }
        if (! in_array($result, ['paid', 'already_paid'], true)) {
            return $this->back('Verifikasi pembayaran gagal: ' . $result, 'error');
        }

        return redirect()->to(url_to('customer.booking', $code))->with('just_paid', true);
    }

    public function profile(): string
    {
        $user = model(UserModel::class)->find(auth_id());

        return view('customer/profile', [
            'title'      => 'Profil',
            'user'       => ['name' => $user['name'], 'email' => $user['email'], 'phone' => $user['phone'], 'joined' => $user['created_at']],
            'stats'      => db_connect()->query("SELECT
                    SUM(t.status = 'valid' AND e.event_date >= CURDATE()) active,
                    SUM(t.status = 'used') attended
                FROM e_tickets t JOIN booking_items i ON i.id = t.booking_item_id JOIN bookings b ON b.id = i.booking_id JOIN events e ON e.id = b.event_id
                WHERE b.user_id = ? AND b.status = 'paid'", [auth_id()])->getRowArray(),
        ]);
    }

    public function updateProfile(): RedirectResponse
    {
        if (! $this->validate([
            'name'  => 'required|min_length[3]|max_length[120]',
            'phone' => 'permit_empty|regex_match[/^[0-9+\-\s]{8,20}$/]',
        ], ['name' => ['required' => 'Nama wajib diisi.', 'min_length' => 'Nama minimal 3 karakter.'], 'phone' => ['regex_match' => 'Nomor HP tidak valid.']])) {
            return $this->back(implode(' ', $this->validator->getErrors()), 'error');
        }

        $data = ['name' => trim((string) $this->request->getPost('name')), 'phone' => trim((string) $this->request->getPost('phone')) ?: null];
        model(UserModel::class)->update(auth_id(), $data);
        session()->set('auth', array_merge(auth_user(), $data));
        model(ActivityLogModel::class)->record(auth_id(), 'profile.update', 'Memperbarui profil');

        return $this->back('Profil berhasil diperbarui.');
    }

    public function updatePassword(): RedirectResponse
    {
        $user = model(UserModel::class)->find(auth_id());
        if (! password_verify((string) $this->request->getPost('current'), $user['password'])) {
            return $this->back('Password saat ini salah.', 'error');
        }
        if (! $this->validate([
            'password' => 'required|min_length[8]|regex_match[/(?=.*[A-Za-z])(?=.*\d)/]',
            'confirm'  => 'matches[password]',
        ], ['password' => ['required' => 'Password baru wajib diisi.', 'min_length' => 'Password minimal 8 karakter.', 'regex_match' => 'Password harus kombinasi huruf dan angka.'], 'confirm' => ['matches' => 'Konfirmasi password tidak sama.']])) {
            return $this->back(implode(' ', $this->validator->getErrors()), 'error');
        }

        model(UserModel::class)->update(auth_id(), ['password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT)]);
        model(ActivityLogModel::class)->record(auth_id(), 'profile.password', 'Mengubah password');

        return redirect()->back()->with('toast', 'Password berhasil diubah.');
    }

    private function ownBooking(string $code): array
    {
        $row = model(BookingModel::class)->withEvent()->where('bookings.booking_code', $code)->where('bookings.user_id', auth_id())->first();

        return $row ?? throw PageNotFoundException::forPageNotFound();
    }

    private function ownTicket(string $code): array
    {
        $row = model(ETicketModel::class)->withDetail()->where('e_tickets.ticket_code', $code)->where('bookings.user_id', auth_id())->first();

        return $row ?? throw PageNotFoundException::forPageNotFound();
    }
}
