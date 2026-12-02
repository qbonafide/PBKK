<?php

namespace App\Filters;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Role-Based Access Control (FR-006).
 * Pemakaian di route: ['filter' => 'role:admin,organizer']
 */
class RoleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $auth = session('auth');
        if (! $auth) {
            return redirect()->to(url_to('login'))->with('error', 'Silakan masuk terlebih dahulu.');
        }

        if ($arguments && ! in_array($auth['role'], $arguments, true)) {
            // Disamarkan sebagai 404 supaya tidak membocorkan keberadaan halaman.
            throw PageNotFoundException::forPageNotFound();
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
