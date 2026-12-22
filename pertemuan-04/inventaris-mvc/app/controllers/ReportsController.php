<?php

class ReportsController extends Controller
{
    public function __construct()
    {
        $this->requireLogin();
    }

    public function index(): void
    {
        $this->authorize('reports.view');
        $filters = $this->filters();
        $transactions = $this->model('Transaction');

        $this->view('reports/index', [
            'title' => 'Laporan',
            'filters' => $filters,
            'categories' => $this->model('Category')->all(),
            'items' => $this->model('Item')->report($filters),
            'transactions' => $transactions->report($filters['from'], $filters['to'], $filters['type']),
            'summary' => $transactions->summary($filters['from'], $filters['to']),
        ]);
    }

    public function exportItems(): void
    {
        $this->authorize('reports.export');
        $filters = $this->filters();
        $rows = array_map(static function (array $row): array {
            return [
                $row['code'],
                $row['name'],
                $row['category_name'] ?? '-',
                $row['quantity'],
                $row['unit'],
                $row['price'],
                !empty($row['entry_date'])
                    ? date('d/m/Y', strtotime($row['entry_date'])) . ' WIB'
                    : '-',
            ];
        }, $this->model('Item')->report($filters));

        Csv::download(
            'laporan-stok-' . date('Ymd-His') . '.csv',
            ['Kode', 'Nama Barang', 'Kategori', 'Stok', 'Satuan', 'Harga', 'Tanggal Masuk'],
            $rows
        );
    }

    public function exportTransactions(): void
    {
        $this->authorize('reports.export');
        $filters = $this->filters();
        $rows = array_map(static function (array $row): array {
            return [
                date('d/m/Y H:i:s', strtotime($row['created_at'])) . ' WIB',
                $row['item_code'] ?? '-',
                $row['item_name'] ?? '-',
                $row['type'],
                $row['quantity'],
                $row['user_name'] ?? '-',
                $row['notes'] ?? '-',
            ];
        }, $this->model('Transaction')->report($filters['from'], $filters['to'], $filters['type']));

        Csv::download(
            'laporan-transaksi-' . date('Ymd-His') . '.csv',
            ['Waktu', 'Kode Barang', 'Nama Barang', 'Tipe', 'Qty', 'Petugas', 'Catatan'],
            $rows
        );
    }

    private function filters(): array
    {
        $from = query_param('from');
        $to = query_param('to');

        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
            $from = date('Y-m-01');
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
            $to = date('Y-m-d');
        }
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        $type = query_param('type');
        return [
            'search' => query_param('search'),
            'category' => query_param('category'),
            'low_stock' => query_param('low_stock') === '1',
            'threshold' => 5,
            'from' => $from,
            'to' => $to,
            'type' => in_array($type, ['IN', 'OUT'], true) ? $type : '',
        ];
    }
}
