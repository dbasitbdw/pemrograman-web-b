<?php require ROOT_PATH . '/app/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between mb-3">
    <h2>Sampah Barang</h2>
    <a class="btn btn-outline-secondary" href="<?= base_url('items') ?>">Kembali</a>
</div>

<table class="table table-striped">
    <tr>
        <th>Kode</th>
        <th>Nama</th>
        <th>Dihapus</th>
        <th>Aksi</th>
    </tr>
    <?php foreach ($items['data'] as $row): ?>
        <tr>
            <td><?= e($row['code']) ?></td>
            <td><?= e($row['name']) ?></td>
            <td><?= tanggal($row['deleted_at'], true) ?></td>
            <td>
                <form method="post" action="<?= base_url('items/restore/' . $row['id']) ?>">
                    <?= csrf_field() ?>
                    <button class="btn btn-sm btn-success">Pulihkan</button>
                </form>
            </td>
        </tr>
    <?php endforeach; ?>
</table>

<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>
