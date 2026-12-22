<?php require ROOT_PATH . '/app/views/layouts/header.php'; ?>

<h2>Laporan</h2>

<form class="row g-2 mb-3">
    <div class="col">
        <input type="date" name="from" class="form-control" value="<?= e($filters['from']) ?>">
    </div>
    <div class="col">
        <input type="date" name="to" class="form-control" value="<?= e($filters['to']) ?>">
    </div>
    <div class="col">
        <select name="type" class="form-select">
            <option value="">Semua tipe</option>
            <option value="IN" <?= $filters['type'] === 'IN' ? 'selected' : '' ?>>IN</option>
            <option value="OUT" <?= $filters['type'] === 'OUT' ? 'selected' : '' ?>>OUT</option>
        </select>
    </div>
    <div class="col">
        <button class="btn btn-primary">Filter</button>
    </div>
</form>

<p>
    Transaksi: <?= e($summary['total_rows']) ?> ·
    Masuk: <?= e($summary['total_in']) ?> ·
    Keluar: <?= e($summary['total_out']) ?>
</p>

<?php if (can('reports.export')): ?>
    <a class="btn btn-outline-success" href="<?= base_url('reports/exportItems?' . http_build_query($filters)) ?>">
        Export Stok CSV
    </a>
    <a class="btn btn-outline-success" href="<?= base_url('reports/exportTransactions?' . http_build_query($filters)) ?>">
        Export Transaksi CSV
    </a>
<?php endif; ?>

<h4 class="mt-4">Stok</h4>
<table class="table">
    <tr>
        <th>Kode</th>
        <th>Nama</th>
        <th>Stok</th>
        <th>Harga</th>
    </tr>
    <?php foreach ($items as $row): ?>
        <tr>
            <td><?= e($row['code']) ?></td>
            <td><?= e($row['name']) ?></td>
            <td><?= e($row['quantity'] . ' ' . $row['unit']) ?></td>
            <td><?= rupiah($row['price']) ?></td>
        </tr>
    <?php endforeach; ?>
</table>

<?php require ROOT_PATH . '/app/views/layouts/footer.php'; ?>
