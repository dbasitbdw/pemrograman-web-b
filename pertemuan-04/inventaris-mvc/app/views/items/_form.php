<?php $value = fn(string $key, $default = '') => e($item[$key] ?? $default); $selectedCategory = $item['category_id'] ?? ''; ?>
<div class="row g-3">
    <div class="col-md-6"><label class="form-label">Kode Barang <span class="text-danger">*</span></label><input type="text" name="code" class="form-control" value="<?= $value('code') ?>" required></div>
    <div class="col-md-6"><label class="form-label">Nama Barang <span class="text-danger">*</span></label><input type="text" name="name" class="form-control" value="<?= $value('name') ?>" required></div>
    <div class="col-md-6"><label class="form-label">Kategori</label><select name="category_id" class="form-select"><option value="">- Pilih Kategori -</option><?php foreach ($categories as $category): ?><option value="<?= e($category['id']) ?>" <?= (string) $selectedCategory === (string) $category['id'] ? 'selected' : '' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-3"><label class="form-label">Jumlah</label><input type="number" name="quantity" class="form-control" min="0" value="<?= $value('quantity', 0) ?>"></div>
    <div class="col-md-3"><label class="form-label">Satuan</label><input type="text" name="unit" class="form-control" placeholder="unit / pcs / box" value="<?= $value('unit', 'unit') ?>"></div>
    <div class="col-md-6"><label class="form-label">Harga Satuan</label><input type="number" name="price" class="form-control" min="0" step="0.01" value="<?= $value('price', 0) ?>"></div>
    <div class="col-md-6"><label class="form-label">Tanggal Masuk</label><input type="date" name="entry_date" class="form-control" value="<?= $value('entry_date') ?>"></div>
    <div class="col-12"><label class="form-label">Keterangan</label><textarea name="description" rows="3" class="form-control"><?= $value('description') ?></textarea></div>
    <div class="col-12"><label class="form-label">Foto Barang</label><input type="file" name="photo" accept="image/jpeg,image/png,image/webp" class="form-control"><small class="text-muted">Format JPG, PNG, atau WEBP. Maksimal 2 MB.</small><?php if (!empty($item['photo'])): ?><div class="mt-2"><img src="<?= e(asset($item['photo'])) ?>" alt="Foto barang" style="width:96px;height:96px;object-fit:cover"><label class="ms-2"><input type="checkbox" name="remove_photo" value="1"> Hapus foto</label></div><?php endif; ?></div>
</div>
