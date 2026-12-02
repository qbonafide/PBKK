<?php

namespace App\Controllers\Admin;

use App\Exceptions\BusinessException;
use App\Services\PaymentService;
use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;

/** Data pembayaran + verifikasi manual + log callback. */
class PaymentController extends AdminBaseController
{
    public function index(): string
    {
        $db     = db_connect();
        $status = (string) $this->request->getGet('status');
        $search = trim((string) $this->request->getGet('q'));

        $b = $db->table('payments p')
            ->select('p.*, b.booking_code, b.customer_name, b.event_id, b.status booking_status, (SELECT COUNT(*) FROM payment_logs l WHERE l.payment_id = p.id AND l.signature_valid = 1) valid_logs')
            ->join('bookings b', 'b.id = p.booking_id')->orderBy('p.id', 'DESC');
        $this->scope($b, 'b.event_id');
        if (in_array($status, ['pending', 'paid', 'failed', 'expired', 'refunded'], true)) {
            $b->where('p.payment_status', $status);
        }
        if ($search !== '') {
            $b->groupStart()->like('p.payment_reference', $search)->orLike('b.booking_code', $search)->orLike('b.customer_name', $search)->groupEnd();
        }

        $page  = max(1, (int) $this->request->getGet('page'));
        $total = (clone $b)->countAllResults(false);
        $rows  = $b->limit(20, ($page - 1) * 20)->get()->getResultArray();

        $today = $this->scope($db->table('payments p')->join('bookings b', 'b.id = p.booking_id'), 'b.event_id')
            ->select('COUNT(*) n, COALESCE(SUM(p.amount),0) amt')->where('p.payment_status', 'paid')->where('p.paid_at >=', date('Y-m-d'))->get()->getRowArray();
        $pending = $this->scope($db->table('payments p')->join('bookings b', 'b.id = p.booking_id'), 'b.event_id')
            ->select('COUNT(*) n, COALESCE(SUM(p.amount),0) amt')->where('p.payment_status', 'pending')->get()->getRowArray();
        $last30 = $this->scope($db->table('payments p')->join('bookings b', 'b.id = p.booking_id'), 'b.event_id')
            ->select("SUM(p.payment_status = 'paid' OR p.payment_status = 'refunded') ok, SUM(p.payment_status IN ('failed','expired')) bad")->where('p.created_at >=', date('Y-m-d', strtotime('-30 days')))->get()->getRowArray();
        $rate = ($last30['ok'] + $last30['bad']) > 0 ? round($last30['ok'] / ($last30['ok'] + $last30['bad']) * 100, 1) : 0;

        return view('admin/payments', [
            'title'   => 'Pembayaran',
            'list'    => $rows,
            'stats'   => ['today' => $today, 'pending' => $pending, 'bad' => (int) $last30['bad'], 'rate' => $rate],
            'status'  => $status,
            'q'       => $search,
            'page'    => $page,
            'pages'   => max(1, (int) ceil($total / 20)),
            'total'   => $total,
        ]);
    }

    /** Konfirmasi manual (opsional, PRD 4.5) — hanya untuk pembayaran pending. */
    public function verify(int $id): RedirectResponse
    {
        $p = $this->paymentOr404($id);
        if ($p['payment_status'] !== 'pending') {
            return redirect()->back()->with('error', 'Pembayaran ini tidak dalam status menunggu.');
        }
        try {
            (new PaymentService())->settleBooking((int) $p['booking_id'], $id, auth_id());
        } catch (BusinessException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->back()->with('toast', 'Pembayaran diverifikasi. E-ticket diterbitkan.');
    }

    public function logs(int $id): ResponseInterface
    {
        $this->paymentOr404($id);
        $logs = db_connect()->table('payment_logs')->where('payment_id', $id)->orderBy('id')->get()->getResultArray();

        return $this->response->setJSON(array_map(static fn ($l) => [
            'event_id' => $l['gateway_event_id'] ?? '(ditolak)', 'signature_valid' => (bool) $l['signature_valid'], 'result' => $l['result'],
            'processed_at' => $l['processed_at'], 'payload' => json_decode($l['payload'], true),
        ], $logs));
    }

    private function paymentOr404(int $id): array
    {
        $p = db_connect()->table('payments p')->select('p.*, b.event_id')->join('bookings b', 'b.id = p.booking_id')->where('p.id', $id)->get()->getRowArray()
            ?? throw PageNotFoundException::forPageNotFound();
        $this->eventOr404((int) $p['event_id']);

        return $p;
    }
}
