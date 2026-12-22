<?php require ROOT_PATH . '/app/views/layouts/header.php'; ?>

<div class="d-flex justify-content-between mb-3">
    <h2>Detail Barang</h2>
    <a class="btn btn-outline-secondary" href="<?= base_url('items') ?>">Kembali</a>
</div>

<div class="card">
    <div class="card-body">
        <h4><?= e($item['name']) ?></h4>
        <p>
            <code><?= e($item['code']) ?></code> ·
            <?= e($item['category_name'] ?? '-') ?>
        </p>
        <p>
            Stok: <strong><?= e($item['quantity'] . ' ' . $item['unit']) ?></strong> ·
            Harga: <?= rupiah($item['price']) ?>
        </p>

        <?php if ($item['photo']): ?>
            <img src="<?= e(asset($item['photo'])) ?>" style="max-width: 240px" class="rounded mb-3">
        <?php endif; ?>

        <h5>Riwayat Stok</h5>
        <table class="table">
            <tr>
                <th>Waktu</th>
                <th>Tipe</th>
                <th>Qty</th>
                <th>Petugas</th>
            </tr>
            <?php foreach ($transactions as $transaction): ?>
                <tr>
                    <td><?= tanggal($transaction['created_at'], true) ?></td>
                    <td><?= e($transaction['type']) ?></td>
                    <td><?= e($transaction['quantity']) ?></td>
                    <td><?= e($transaction['user_name'] ?? '-') ?></td>
                </tr>
            <?php endforeach; ?>
        </table>
    </div>
</div>

<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>
