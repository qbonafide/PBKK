<?php

namespace App\Controllers\Admin;

use App\Libraries\Present;
use App\Models\ActivityLogModel;
use App\Models\EventModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/** Kelola pengguna & role (FR-005, FR-007). */
class UserController extends AdminBaseController
{
    private const ROLE_ID = ['admin' => 1, 'organizer' => 2, 'officer' => 3, 'customer' => 4];

    public function index(): string
    {
        $model  = model(UserModel::class);
        $q      = $model->withRole()->orderBy('users.id', 'ASC');
        $role   = (string) $this->request->getGet('role');
        $status = (string) $this->request->getGet('status');
        $search = trim((string) $this->request->getGet('q'));
        if (isset(self::ROLE_ID[$role])) {
            $q->where('roles.role_name', $role);
        }
        if (in_array($status, ['active', 'inactive'], true)) {
            $q->where('users.status', $status);
        }
        if ($search !== '') {
            $q->groupStart()->like('users.name', $search)->orLike('users.email', $search)->groupEnd();
        }
        $rows = $q->paginate(20);

        $counts = db_connect()->query('SELECT r.role_name, COUNT(u.id) n FROM roles r LEFT JOIN users u ON u.role_id = r.id AND u.deleted_at IS NULL GROUP BY r.id')->getResultArray();

        // Penugasan petugas ke acara
        $assign = [];
        foreach (db_connect()->table('event_officers')->get()->getResultArray() as $a) {
            $assign[$a['officer_id']][] = (int) $a['event_id'];
        }

        return view('admin/users', [
            'title'  => 'Pengguna',
            'users'  => array_map(static fn ($u) => Present::user($u) + ['events' => $assign[$u['id']] ?? []], $rows),
            'pager'  => $model->pager,
            'roles'  => Present::ROLES,
            'counts' => array_column($counts, 'n', 'role_name'),
            'events' => array_map(static fn ($e) => ['id' => (int) $e['id'], 'name' => $e['event_name']], model(EventModel::class)->where('status !=', 'archived')->orderBy('event_date', 'DESC')->findAll()),
            'f'      => ['role' => $role, 'status' => $status, 'q' => $search],
        ]);
    }

    public function save(): RedirectResponse
    {
        $id   = (int) $this->request->getPost('id');
        $pass = (string) $this->request->getPost('password');
        if (! $this->validate([
            'name'     => 'required|min_length[3]|max_length[120]',
            'email'    => "required|valid_email|is_unique[users.email,id,{$id}]",
            'phone'    => 'permit_empty|regex_match[/^[0-9+\-\s]{8,20}$/]',
            'role'     => 'required|in_list[admin,organizer,officer,customer]',
            'password' => $id ? 'permit_empty|min_length[8]' : 'required|min_length[8]',
        ], [
            'name'     => ['required' => 'Nama wajib diisi.'],
            'email'    => ['required' => 'Email wajib diisi.', 'valid_email' => 'Email tidak valid.', 'is_unique' => 'Email sudah dipakai pengguna lain.'],
            'password' => ['required' => 'Password wajib diisi untuk pengguna baru.', 'min_length' => 'Password minimal 8 karakter.'],
        ])) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }
        if ($id === auth_id() && $this->request->getPost('role') !== 'admin') {
            return redirect()->back()->with('error', 'Kamu tidak bisa menurunkan role akunmu sendiri.');
        }

        $data = [
            'name'    => trim((string) $this->request->getPost('name')),
            'email'   => strtolower(trim((string) $this->request->getPost('email'))),
            'phone'   => trim((string) $this->request->getPost('phone')) ?: null,
            'role_id' => self::ROLE_ID[$this->request->getPost('role')],
        ];
        if ($pass !== '') {
            $data['password'] = password_hash($pass, PASSWORD_DEFAULT);
        }

        $model = model(UserModel::class);
        if ($id) {
            $model->update($id, $data);
        } else {
            $id = (int) $model->insert($data + ['status' => 'active']);
        }

        // Penugasan acara untuk Ticket Officer
        $db = db_connect();
        $db->table('event_officers')->where('officer_id', $id)->delete();
        if ($this->request->getPost('role') === 'officer') {
            foreach (array_unique(array_map('intval', (array) $this->request->getPost('events'))) as $ev) {
                $db->table('event_officers')->insert(['event_id' => $ev, 'officer_id' => $id, 'assigned_at' => date('Y-m-d H:i:s')]);
            }
        }
        model(ActivityLogModel::class)->record(auth_id(), 'user.save', 'Menyimpan pengguna ' . $data['email']);

        return redirect()->to(url_to('admin.users'))->with('toast', 'Pengguna disimpan.');
    }

    public function toggle(int $id): RedirectResponse
    {
        if ($id === auth_id()) {
            return redirect()->back()->with('error', 'Kamu tidak bisa menonaktifkan akunmu sendiri.');
        }
        $u = model(UserModel::class)->find($id);
        if (! $u) {
            return redirect()->back()->with('error', 'Pengguna tidak ditemukan.');
        }
        $new = $u['status'] === 'active' ? 'inactive' : 'active';
        model(UserModel::class)->update($id, ['status' => $new]);
        model(ActivityLogModel::class)->record(auth_id(), 'user.toggle', ($new === 'active' ? 'Mengaktifkan ' : 'Menonaktifkan ') . $u['email']);

        return redirect()->back()->with('toast', $new === 'active' ? 'Akun diaktifkan.' : 'Akun dinonaktifkan.');
    }
}
