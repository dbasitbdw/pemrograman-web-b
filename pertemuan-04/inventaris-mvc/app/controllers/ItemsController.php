<?php

class ItemsController extends Controller
{
    private Item $item;

    public function __construct()
    {
        $this->requireLogin();
        $this->item = $this->model('Item');
    }

    public function index(): void
    {
        $this->authorize('items.view');
        $allowedLimits = [5, 10, 20, 50, 100];
        $limit = (int) query_param('limit', '10');
        $limit = in_array($limit, $allowedLimits, true) ? $limit : 10;
        $page = max(1, (int) query_param('page', '1'));
        $search = query_param('search');
        $category = query_param('category');
        $pagination = $this->item->paginate($limit, $page, $search, $category);

        $this->view('items/index', [
            'title' => 'Data Barang',
            'items' => $pagination['data'],
            'pagination' => $pagination,
            'categories' => $this->model('Category')->all(),
            'search' => $search,
            'categoryId' => $category,
            'limit' => $limit,
        ]);
    }

    public function create(): void
    {
        $this->authorize('items.create');
        $this->view('items/create', [
            'title' => 'Tambah Barang',
            'categories' => $this->model('Category')->all(),
            'item' => ['code' => $this->item->generateCode()],
        ]);
    }

    public function store(): void
    {
        $this->authorize('items.create');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('items');
        }

        $input = post_input();
        if (empty($input['name'])) {
            $this->flash('danger', 'Nama barang wajib diisi.');
            $this->redirect('items/create');
        }

        $data = $this->payload($input);
        if (!empty($_FILES['photo']['name'])) {
            try {
                $data['photo'] = Upload::image($_FILES['photo']);
            } catch (RuntimeException $e) {
                $this->flash('danger', 'Foto gagal diunggah: ' . $e->getMessage());
                $this->redirect('items/create');
            }
        }

        try {
            $this->item->create($data);
            $this->logActivity('item.create', 'item', null, $data['code'] . ' - ' . $data['name']);
            $this->flash('success', 'Barang berhasil ditambahkan.');
        } catch (PDOException $e) {
            Upload::remove($data['photo']);
            $this->flash('danger', 'Barang gagal disimpan.');
        }

        $this->redirect('items');
    }

    public function edit(int $id): void
    {
        $this->authorize('items.update');
        $item = $this->item->find($id);
        if (!$item) {
            $this->redirect('items');
        }

        $this->view('items/edit', [
            'title' => 'Edit Barang',
            'item' => $item,
            'categories' => $this->model('Category')->all(),
        ]);
    }

    public function update(int $id): void
    {
        $this->authorize('items.update');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('items');
        }

        $current = $this->item->find($id);
        if (!$current) {
            $this->redirect('items');
        }

        $input = post_input();
        if (empty($input['name']) || empty($input['code'])) {
            $this->flash('danger', 'Kode dan nama barang wajib diisi.');
            $this->redirect('items/edit/' . $id);
        }

        $data = $this->payload($input);
        $data['photo'] = $current['photo'];
        $newPhoto = null;

        if (!empty($_FILES['photo']['name'])) {
            try {
                $newPhoto = Upload::image($_FILES['photo']);
                $data['photo'] = $newPhoto;
            } catch (RuntimeException $e) {
                $this->flash('danger', 'Foto gagal diunggah: ' . $e->getMessage());
                $this->redirect('items/edit/' . $id);
            }
        } elseif (!empty($input['remove_photo'])) {
            $data['photo'] = null;
        }

        try {
            $this->item->update($id, $data);
            if ($data['photo'] !== $current['photo']) {
                Upload::remove($current['photo']);
            }
            $this->logActivity('item.update', 'item', $id, $data['code'] . ' - ' . $data['name']);
            $this->flash('success', 'Barang berhasil diubah.');
        } catch (PDOException $e) {
            Upload::remove($newPhoto);
            $this->flash('danger', 'Barang gagal diperbarui.');
        }

        $this->redirect('items');
    }

    public function delete(int $id): void
    {
        $this->authorize('items.delete');
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect('items');
        }

        $item = $this->item->find($id);
        if ($item && $this->item->softDelete($id)) {
            $this->logActivity('item.delete', 'item', $id, $item['code'] . ' - ' . $item['name']);
            $this->flash('success', 'Barang dipindahkan ke sampah.');
        } else {
            $this->flash('danger', 'Barang gagal dihapus.');
        }

        $this->redirect('items');
    }

    public function show(?int $id = null): void
    {
        $this->authorize('items.view');
        $item = $id ? $this->item->find($id) : null;
        if (!$item) {
            Security::abort(404, 'Barang tidak ditemukan', 'Barang yang Anda cari tidak ada atau sudah dihapus.');
        }

        $this->view('items/show', [
            'title' => 'Detail Barang',
            'item' => $item,
            'transactions' => $this->model('Transaction')->forItem($id),
        ]);
    }

    public function trash(): void
    {
        $this->authorize('items.restore');
        $pagination = $this->item->paginate(
            10,
            max(1, (int) query_param('page', '1')),
            query_param('search'),
            query_param('category'),
            true
        );

        $this->view('items/trash', [
            'title' => 'Sampah Barang',
            'items' => $pagination,
            'categories' => $this->model('Category')->all(),
            'search' => query_param('search'),
            'category' => query_param('category'),
            'currentLimit' => 10,
        ]);
    }

    public function restore(?int $id = null): void
    {
        $this->authorize('items.restore');
        if (!$id || !$this->item->find($id, true)) {
            $this->flash('danger', 'Barang tidak ditemukan di sampah.');
            $this->redirect('items/trash');
        }

        if ($this->item->restore($id)) {
            $this->logActivity('item.restore', 'item', $id, 'Barang dipulihkan');
            $this->flash('success', 'Barang berhasil dipulihkan.');
        }

        $this->redirect('items/trash');
    }

    private function payload(array $input): array
    {
        return [
            'code' => $input['code'] ?? $this->item->generateCode(),
            'name' => $input['name'] ?? '',
            'category_id' => ($input['category_id'] ?? '') !== '' ? (int) $input['category_id'] : null,
            'quantity' => max(0, (int) ($input['quantity'] ?? 0)),
            'unit' => $input['unit'] ?: 'unit',
            'price' => (float) ($input['price'] ?? 0),
            'entry_date' => ($input['entry_date'] ?? '') !== '' ? $input['entry_date'] : null,
            'description' => $input['description'] ?? '',
            'photo' => null,
        ];
    }
}
