<?php

namespace App\Controllers\Admin;

use App\Libraries\Present;
use App\Models\ActivityLogModel;
use App\Models\EventCategoryModel;
use App\Models\EventModel;
use App\Models\UserModel;
use CodeIgniter\HTTP\RedirectResponse;

/** CRUD acara (FR-008 s.d. FR-015). */
class EventController extends AdminBaseController
{
    public function index(): string
    {
        $status = (string) $this->request->getGet('status');
        $q      = model(EventModel::class)->withStats()->orderBy('events.event_date', 'DESC');
        if ($status === 'archived') {
            $q->where('events.status', 'archived');
        } elseif (in_array($status, ['published', 'draft', 'review'], true)) {
            $q->where('events.status', $status);
        } else {
            $q->where('events.status !=', 'archived');
        }
        if ($s = trim((string) $this->request->getGet('q'))) {
            $q->like('events.event_name', $s);
        }
        if ($c = (int) $this->request->getGet('category')) {
            $q->where('events.category_id', $c);
        }

        $counts = $this->scope(db_connect()->table('events'), 'id')->select('status, COUNT(*) n')->where('deleted_at', null)->groupBy('status')->get()->getResultArray();
        $counts = array_column($counts, 'n', 'status');

        return view('admin/events/index', [
            'title'      => auth_role() === 'organizer' ? 'Acara Saya' : 'Acara',
            'events'     => array_map([Present::class, 'event'], $this->scope($q)->findAll()),
            'categories' => model(EventCategoryModel::class)->findAll(),
            'counts'     => $counts,
            'status'     => $status,
        ]);
    }

    public function new(): string
    {
        return view('admin/events/form', ['title' => 'Buat Acara', 'categories' => model(EventCategoryModel::class)->findAll(), 'organizers' => $this->organizers()]);
    }

    public function create(): RedirectResponse
    {
        if (! $this->validate($this->rules(true), $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = $this->payload();
        $data['slug'] = model(EventModel::class)->uniqueSlug($data['event_name']);
        if ($poster = $this->storePoster()) {
            $data['poster'] = $poster;
        }
        $id = model(EventModel::class)->insert($data);
        model(ActivityLogModel::class)->record(auth_id(), 'event.create', 'Membuat acara ' . $data['event_name']);

        return redirect()->to(url_to('admin.events.tickets', $id))->with('toast', 'Acara dibuat. Sekarang tambahkan kategori tiket.');
    }

    public function edit(int $id): string
    {
        $ev = $this->eventOr404($id);

        return view('admin/events/form', [
            'title'      => 'Edit Acara',
            'ev'         => Present::event($ev, model(\App\Models\TicketCategoryModel::class)->forEvent($id)),
            'categories' => model(EventCategoryModel::class)->findAll(),
            'organizers' => $this->organizers(),
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $ev = $this->eventOr404($id);
        if (! $this->validate($this->rules(false), $this->messages())) {
            return redirect()->back()->withInput()->with('errors', $this->validator->getErrors());
        }

        $data = $this->payload($ev);
        if ($data['event_name'] !== $ev['event_name']) {
            $data['slug'] = model(EventModel::class)->uniqueSlug($data['event_name'], $id);
        }
        if ($poster = $this->storePoster()) {
            $data['poster'] = $poster;
            $this->deleteLocalPoster($ev['poster']);
        } elseif ($this->request->getPost('remove_poster')) {
            $data['poster'] = null;
            $this->deleteLocalPoster($ev['poster']);
        }
        model(EventModel::class)->update($id, $data);
        model(ActivityLogModel::class)->record(auth_id(), 'event.update', 'Mengubah acara ' . $data['event_name']);

        return redirect()->to(url_to('admin.events.edit', $id))->with('toast', 'Perubahan acara disimpan.');
    }

    public function archive(int $id): RedirectResponse
    {
        $ev = $this->eventOr404($id);
        model(EventModel::class)->update($id, ['status' => $ev['status'] === 'archived' ? 'draft' : 'archived']);
        model(ActivityLogModel::class)->record(auth_id(), 'event.archive', ($ev['status'] === 'archived' ? 'Memulihkan' : 'Mengarsipkan') . ' acara ' . $ev['event_name']);

        return redirect()->to(url_to('admin.events'))->with('toast', $ev['status'] === 'archived' ? 'Acara dipulihkan sebagai draf.' : 'Acara diarsipkan.');
    }

    /** Hapus (soft delete) hanya jika belum ada transaksi; selain itu sarankan arsip. */
    public function delete(int $id): RedirectResponse
    {
        $ev = $this->eventOr404($id);
        if (db_connect()->table('bookings')->where('event_id', $id)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Acara sudah memiliki transaksi sehingga tidak bisa dihapus. Gunakan Arsipkan.');
        }
        model(EventModel::class)->delete($id);
        model(ActivityLogModel::class)->record(auth_id(), 'event.delete', 'Menghapus acara ' . $ev['event_name']);

        return redirect()->to(url_to('admin.events'))->with('toast', 'Acara dihapus.');
    }

    private function rules(bool $creating): array
    {
        return [
            'event_name'  => 'required|min_length[5]|max_length[160]',
            'category_id' => 'required|is_not_unique[event_categories.id]',
            'description' => 'required|min_length[20]',
            'tagline'     => 'permit_empty|max_length[200]',
            'event_date'  => 'required|valid_date[Y-m-d]',
            'start_time'  => 'required|regex_match[/^\d{2}:\d{2}$/]',
            'end_time'    => 'permit_empty|regex_match[/^\d{2}:\d{2}$/]',
            'venue'       => 'required|max_length[150]',
            'city'        => 'required|max_length[80]',
            'address'     => 'permit_empty|max_length[255]',
            'status'      => 'required|in_list[draft,review,published,archived]',
            'organizer_id' => 'permit_empty|is_natural_no_zero',
            // Validasi upload: ukuran & MIME gambar (PRD 7.3)
            // Catatan: JANGAN pakai permit_empty untuk file — di CI4 itu membuat aturan file dilewati.
            'poster'      => 'max_size[poster,2048]|is_image[poster]|mime_in[poster,image/jpeg,image/png,image/webp]|ext_in[poster,jpg,jpeg,png,webp]',
        ];
    }

    private function messages(): array
    {
        return [
            'event_name'  => ['required' => 'Nama acara wajib diisi.', 'min_length' => 'Nama acara minimal 5 karakter.'],
            'category_id' => ['required' => 'Pilih kategori acara.', 'is_not_unique' => 'Kategori tidak valid.'],
            'description' => ['required' => 'Deskripsi wajib diisi.', 'min_length' => 'Deskripsi minimal 20 karakter.'],
            'event_date'  => ['required' => 'Tanggal acara wajib diisi.', 'valid_date' => 'Tanggal tidak valid.'],
            'start_time'  => ['required' => 'Jam mulai wajib diisi.'],
            'venue'       => ['required' => 'Nama venue wajib diisi.'],
            'city'        => ['required' => 'Kota wajib diisi.'],
            'poster'      => ['max_size' => 'Ukuran poster maksimal 2 MB.', 'is_image' => 'Poster harus berupa gambar.', 'mime_in' => 'Format poster harus JPG, PNG, atau WEBP.', 'ext_in' => 'Format poster harus JPG, PNG, atau WEBP.'],
        ];
    }

    private function payload(?array $current = null): array
    {
        $p      = $this->request->getPost();
        $status = $p['status'];

        // Organizer tidak bisa langsung publish bila persetujuan admin diaktifkan (PRD 5.1).
        if (auth_role() === 'organizer' && $status === 'published' && setting('require_approval') === '1' && ($current['status'] ?? '') !== 'published') {
            $status = 'review';
            session()->setFlashdata('error', 'Acara dikirim untuk direview admin sebelum dipublikasikan.');
        }

        $organizer = auth_role() === 'admin' && ! empty($p['organizer_id']) ? (int) $p['organizer_id'] : ($current['organizer_id'] ?? auth_id());

        return [
            'organizer_id' => $organizer,
            'category_id'  => (int) $p['category_id'],
            'event_name'   => trim($p['event_name']),
            'tagline'      => trim((string) ($p['tagline'] ?? '')) ?: null,
            'description'  => trim($p['description']),
            'event_date'   => $p['event_date'],
            'start_time'   => $p['start_time'],
            'end_time'     => ($p['end_time'] ?? '') ?: null,
            'venue'        => trim($p['venue']),
            'city'         => trim($p['city']),
            'address'      => trim((string) ($p['address'] ?? '')) ?: null,
            'status'       => $status,
            'is_featured'  => auth_role() === 'admin' ? (int) ! empty($p['is_featured']) : (int) ($current['is_featured'] ?? 0),
        ];
    }

    /** Simpan poster dengan nama acak di public/uploads/posters (bukan file executable). */
    private function storePoster(): ?string
    {
        $file = $this->request->getFile('poster');
        if (! $file || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }
        // Lapis kedua: ekstensi ditentukan dari MIME asli (bukan nama file dari klien).
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'][$file->getMimeType()] ?? null;
        if ($ext === null || @getimagesize($file->getTempName()) === false) {
            return null;
        }
        $dir = FCPATH . 'uploads/posters';
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $name = bin2hex(random_bytes(16)) . '.' . $ext;
        $file->move($dir, $name);

        return 'uploads/posters/' . $name;
    }

    private function deleteLocalPoster(?string $poster): void
    {
        if ($poster && str_starts_with($poster, 'uploads/posters/') && is_file(FCPATH . $poster)) {
            @unlink(FCPATH . $poster);
        }
    }

    private function organizers(): array
    {
        return auth_role() === 'admin' ? model(UserModel::class)->where('role_id', 2)->where('status', 'active')->orderBy('name')->findAll() : [];
    }
}
