<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Wajib login. Menyimpan URL tujuan supaya setelah login kembali ke halaman semula. */
class AuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! session('auth')) {
            if ($request->getMethod() === 'GET') {
                session()->set('intended', current_url() . ($request->getUri()->getQuery() ? '?' . $request->getUri()->getQuery() : ''));
            }

            return redirect()->to(url_to('login'))->with('error', 'Silakan masuk terlebih dahulu.');
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
