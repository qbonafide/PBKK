<?php

namespace App\Controllers;

use App\Models\ActivityLogModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/** Registrasi, login, logout, lupa & reset password (FR-001 s.d. FR-004). */
class AuthController extends BaseController
{
    public function login(): string
    {
        return view('auth/login', ['title' => 'Masuk']);
    }

    public function register(): string
    {
        return view('auth/register', ['title' => 'Daftar']);
    }

    public function forgot(): string
    {
        return view('auth/forgot', ['title' => 'Lupa Password']);
    }

    public function attemptLogin(): RedirectResponse
    {
        if (! $this->validate([
            'email'    => 'required|valid_email',
            'password' => 'required',
        ], [
            'email'    => ['required' => 'Email wajib diisi.', 'valid_email' => 'Format email tidak valid.'],
            'password' => ['required' => 'Password wajib diisi.'],
        ])) {
            return redirect()->back()->withInput()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $email = strtolower(trim((string) $this->request->getPost('email')));
        $user  = model(UserModel::class)->findByEmail($email);

        if (! $user || ! password_verify((string) $this->request->getPost('password'), $user['password'])) {
            model(ActivityLogModel::class)->record($user['id'] ?? null, 'auth.failed', 'Login gagal untuk ' . $email);

            return redirect()->back()->withInput()->with('error', 'Email atau password salah.');
        }
        if ($user['status'] !== 'active') {
            return redirect()->back()->withInput()->with('error', 'Akun kamu dinonaktifkan. Hubungi admin.');
        }

        $this->startSession($user);
        model(ActivityLogModel::class)->record((int) $user['id'], 'auth.login', 'Login berhasil');

        $intended = session('intended');
        session()->remove('intended');

        return redirect()->to($intended ?: home_for_role($user['role_name']))->with('toast', 'Selamat datang, ' . strtok($user['name'], ' ') . '!');
    }

    public function attemptRegister(): RedirectResponse
    {
        $rules = [
            'name'     => 'required|min_length[3]|max_length[120]',
            'email'    => 'required|valid_email|max_length[150]|is_unique[users.email]',
            'phone'    => 'permit_empty|regex_match[/^[0-9+\-\s]{8,20}$/]',
            'password' => 'required|min_length[8]|regex_match[/(?=.*[A-Za-z])(?=.*\d)/]',
        ];
        $messages = [
            'name'     => ['required' => 'Nama wajib diisi.', 'min_length' => 'Nama minimal 3 karakter.'],
            'email'    => ['required' => 'Email wajib diisi.', 'valid_email' => 'Format email tidak valid.', 'is_unique' => 'Email sudah terdaftar. Silakan masuk.'],
            'phone'    => ['regex_match' => 'Nomor HP tidak valid.'],
            'password' => ['required' => 'Password wajib diisi.', 'min_length' => 'Password minimal 8 karakter.', 'regex_match' => 'Password harus kombinasi huruf dan angka.'],
        ];
        if (! $this->validate($rules, $messages)) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $users = model(UserModel::class);
        $id    = $users->insert([
            'role_id'  => 4,
            'name'     => trim((string) $this->request->getPost('name')),
            'email'    => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'    => trim((string) $this->request->getPost('phone')) ?: null,
            'password' => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'status'   => 'active',
        ]);
        model(ActivityLogModel::class)->record((int) $id, 'auth.register', 'Registrasi akun');

        $this->startSession($users->withRole()->find($id));

        $intended = session('intended');
        session()->remove('intended');

        return redirect()->to($intended ?: url_to('customer.tickets'))->with('toast', 'Akun berhasil dibuat. Selamat datang!');
    }

    public function logout(): RedirectResponse
    {
        model(ActivityLogModel::class)->record(auth_id(), 'auth.logout', 'Logout');
        session()->destroy();

        return redirect()->to(url_to('home'));
    }

    /**
     * Lupa password: membuat token reset 60 menit.
     * Layanan email belum dikonfigurasi, jadi pada mode development tautan ditampilkan langsung.
     */
    public function sendReset(): RedirectResponse
    {
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $users = model(UserModel::class);
        $user  = $users->where('email', $email)->first();
        $link  = null;

        if ($user && $user['status'] === 'active') {
            $token = bin2hex(random_bytes(32));
            $users->update($user['id'], ['reset_token' => hash('sha256', $token), 'reset_expires' => date('Y-m-d H:i:s', strtotime('+60 minutes'))]);
            $link = url_to('reset', $token);
            log_message('info', 'Tautan reset password untuk {email}: {link}', ['email' => $email, 'link' => $link]);
        }

        // Pesan sama untuk email terdaftar/tidak — mencegah enumerasi akun.
        return redirect()->back()->with('sent', $email)->with('dev_link', ENVIRONMENT === 'development' ? $link : null);
    }

    public function reset(string $token): string|RedirectResponse
    {
        if (! $this->userByToken($token)) {
            return redirect()->to(url_to('forgot'))->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }

        return view('auth/reset', ['title' => 'Buat Password Baru', 'token' => $token]);
    }

    public function doReset(string $token): RedirectResponse
    {
        $user = $this->userByToken($token);
        if (! $user) {
            return redirect()->to(url_to('forgot'))->with('error', 'Tautan reset tidak valid atau sudah kedaluwarsa.');
        }
        if (! $this->validate(['password' => 'required|min_length[8]|regex_match[/(?=.*[A-Za-z])(?=.*\d)/]', 'password_confirm' => 'matches[password]'],
            ['password' => ['min_length' => 'Password minimal 8 karakter.', 'regex_match' => 'Password harus kombinasi huruf dan angka.'], 'password_confirm' => ['matches' => 'Konfirmasi password tidak sama.']])) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        model(UserModel::class)->update($user['id'], [
            'password'      => password_hash((string) $this->request->getPost('password'), PASSWORD_DEFAULT),
            'reset_token'   => null,
            'reset_expires' => null,
        ]);
        model(ActivityLogModel::class)->record((int) $user['id'], 'auth.reset', 'Reset password');

        return redirect()->to(url_to('login'))->with('toast', 'Password berhasil diubah. Silakan masuk.');
    }

    private function userByToken(string $token): ?array
    {
        return model(UserModel::class)->where('reset_token', hash('sha256', $token))->where('reset_expires >=', date('Y-m-d H:i:s'))->first();
    }

    private function startSession(array $user): void
    {
        session()->regenerate(true);
        session()->set('auth', [
            'id'    => (int) $user['id'],
            'name'  => $user['name'],
            'email' => $user['email'],
            'phone' => $user['phone'],
            'role'  => $user['role_name'],
        ]);
        model(UserModel::class)->update($user['id'], ['last_login_at' => date('Y-m-d H:i:s')]);
    }
}
