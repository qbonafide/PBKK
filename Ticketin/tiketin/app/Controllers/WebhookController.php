<?php

namespace App\Controllers;

use App\Exceptions\BusinessException;
use App\Services\PaymentService;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Endpoint callback payment gateway (FR-039, FR-040).
 * Tidak memakai sesi/CSRF; keaslian dicek dengan header X-Signature.
 *
 * Contoh body: {"event_id":"evt-1","reference":"PAY-...","status":"paid","amount":"355000.00"}
 */
class WebhookController extends BaseController
{
    public function payment(): ResponseInterface
    {
        $payload = json_decode((string) $this->request->getBody(), true);
        if (! is_array($payload)) {
            return $this->response->setStatusCode(400)->setJSON(['ok' => false, 'error' => 'invalid_json']);
        }

        try {
            $result = (new PaymentService())->handleNotification($payload, (string) $this->request->getHeaderLine('X-Signature'));
        } catch (BusinessException $e) {
            return $this->response->setStatusCode(422)->setJSON(['ok' => false, 'error' => $e->getMessage()]);
        }

        $status = match ($result) {
            'invalid_signature' => 401,
            'unknown_reference' => 404,
            'amount_mismatch'   => 422,
            default             => 200,
        };

        return $this->response->setStatusCode($status)->setJSON(['ok' => $status === 200, 'result' => $result]);
    }
}
