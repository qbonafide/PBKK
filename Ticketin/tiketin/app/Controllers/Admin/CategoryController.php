<?php

namespace App\Controllers\Admin;

use App\Libraries\Present;
use App\Models\ActivityLogModel;
use App\Models\EventCategoryModel;
use CodeIgniter\HTTP\RedirectResponse;

/** Kategori acara (admin). */
class CategoryController extends AdminBaseController
{
    public const ICONS = ['music', 'presentation', 'graduation-cap', 'tent', 'users-round', 'trophy', 'palette', 'utensils', 'mic-vocal', 'heart-handshake', 'tag'];

    public function index(): string
    {
        $rows = model(EventCategoryModel::class)
            ->select('event_categories.*, (SELECT COUNT(*) FROM events e WHERE e.category_id = event_categories.id AND e.deleted_at IS NULL) AS events')
            ->orderBy('id')->findAll();

        return view('admin/categories', [
            'title'      => 'Kategori Acara',
            'categories' => array_map([Present::class, 'category'], $rows, array_keys($rows)),
            'icons'      => self::ICONS,
        ]);
    }

    public function save(): RedirectResponse
    {
        $id = (int) $this->request->getPost('id');
        if (! $this->validate([
            'category_name' => "required|max_length[80]|is_unique[event_categories.category_name,id,{$id}]",
            'description'   => 'permit_empty|max_length[255]',
            'icon'          => 'required|in_list[' . implode(',', self::ICONS) . ']',
        ], ['category_name' => ['required' => 'Nama kategori wajib diisi.', 'is_unique' => 'Nama kategori sudah dipakai.']])) {
            return redirect()->back()->with('error', implode(' ', $this->validator->getErrors()));
        }

        $name  = trim((string) $this->request->getPost('category_name'));
        $model = model(EventCategoryModel::class);
        $slug  = url_title($name, '-', true);
        if ($model->withDeleted()->where('slug', $slug)->where('id !=', $id)->countAllResults()) {
            $slug .= '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        }
        $data = ['category_name' => $name, 'slug' => $slug, 'icon' => $this->request->getPost('icon'), 'description' => trim((string) $this->request->getPost('description')) ?: null];

        $id ? $model->update($id, $data) : $model->insert($data);
        model(ActivityLogModel::class)->record(auth_id(), 'category.save', ($id ? 'Mengubah' : 'Menambah') . ' kategori ' . $name);

        return redirect()->to(url_to('admin.categories'))->with('toast', $id ? 'Kategori diperbarui.' : 'Kategori ditambahkan.');
    }

    public function delete(int $id): RedirectResponse
    {
        if (db_connect()->table('events')->where('category_id', $id)->where('deleted_at', null)->countAllResults() > 0) {
            return redirect()->back()->with('error', 'Kategori masih dipakai oleh acara sehingga tidak dapat dihapus.');
        }
        model(EventCategoryModel::class)->delete($id);

        return redirect()->back()->with('toast', 'Kategori dihapus.');
    }
}
