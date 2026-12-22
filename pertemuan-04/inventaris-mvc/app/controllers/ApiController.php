<?php

class ApiController extends Controller
{
    private array $apiUser;

    public function __construct()
    {
        header('Access-Control-Allow-Origin: ' . API_ALLOWED_ORIGIN);
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Authorization, Content-Type');

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
            http_response_code(204);
            exit;
        }

        $this->apiUser = ApiAuth::requireUser();
    }

    public function index(): void
    {
        $this->json([
            'success' => true,
            'data' => [
                'name' => APP_NAME,
                'version' => '2.0',
                'endpoints' => [
                    'GET /api/me', 'GET /api/items', 'GET /api/items/{id}',
                    'POST /api/items', 'POST /api/transactions',
                    'GET /api/dashboard', 'GET /api/lowStock',
                ],
            ],
        ]);
    }

    public function me(): void
    {
        $this->json(['success' => true, 'data' => $this->apiUser]);
    }

    public function items($id = null): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($id === null) {
            if ($method === 'GET') {
                $this->listItems();
            } elseif ($method === 'POST') {
                $this->createItem();
            } else {
                $this->jsonError('Metode tidak didukung.', 405);
            }
            return;
        }

        if ($method !== 'GET') {
            $this->jsonError('Metode tidak didukung.', 405);
        }
        $this->requireApi('items.view');
        $item = $this->model('Item')->find((int) $id);
        if (!$item) {
            $this->jsonError('Barang tidak ditemukan.', 404);
        }

        $this->json([
            'success' => true,
            'data' => $item,
            'history' => $this->model('Transaction')->forItem((int) $id, 10),
        ]);
    }

    public function transactions(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
            $this->jsonError('Metode tidak didukung.', 405);
        }
        $this->requireApi('transactions.create');
        $input = $this->input();
        $itemId = (int) ($input['item_id'] ?? 0);
        $type = strtoupper(trim((string) ($input['type'] ?? '')));
        $quantity = (int) ($input['quantity'] ?? 0);

        if ($itemId < 1 || !in_array($type, ['IN', 'OUT'], true) || $quantity < 1) {
            $this->jsonError('Data tidak valid.', 422);
        }

        $ok = $this->model('Transaction')->create([
            'item_id' => $itemId,
            'user_id' => $this->apiUser['id'],
            'type' => $type,
            'quantity' => $quantity,
            'notes' => trim((string) ($input['notes'] ?? '')) ?: null,
        ]);
        if (!$ok) {
            $this->jsonError('Transaksi gagal atau stok tidak mencukupi.', 422);
        }

        $this->model('ActivityLog')->record(
            (int) $this->apiUser['id'],
            'api.stock.' . strtolower($type),
            'item',
            $itemId,
            $type . ' ' . $quantity . ' unit via API'
        );
        $item = $this->model('Item')->find($itemId);
        $this->json([
            'success' => true,
            'message' => 'Transaksi berhasil dicatat.',
            'data' => [
                'item_id' => $itemId,
                'type' => $type,
                'quantity' => $quantity,
                'stock' => (int) $item['quantity'],
            ],
        ], 201);
    }

    public function dashboard(): void
    {
        $this->requireApi('dashboard.view');
        $item = $this->model('Item');
        $transaction = $this->model('Transaction');
        $this->json(['success' => true, 'data' => [
            'total_items' => $item->totalItems(),
            'total_stock' => $item->totalStock(),
            'total_asset_value' => $item->totalAssetValue(),
            'low_stock_count' => $item->lowStockCount(),
            'today_transactions' => $transaction->todayCount(),
            'daily' => $transaction->dailyTotals(7),
        ]]);
    }

    public function lowStock(): void
    {
        $this->requireApi('reports.view');
        $this->json(['success' => true, 'data' => $this->model('Item')->lowStockItems()]);
    }

    private function listItems(): void
    {
        $this->requireApi('items.view');
        $limit = (int) query_param('limit', (string) API_DEFAULT_LIMIT);
        $limit = in_array($limit, [5, 10, 20, 50, 100], true) ? $limit : API_DEFAULT_LIMIT;
        $pagination = $this->model('Item')->paginate(
            $limit,
            max(1, (int) query_param('page', '1')),
            query_param('search'),
            query_param('category')
        );

        $this->json([
            'success' => true,
            'data' => $pagination['data'],
            'meta' => [
                'current_page' => $pagination['current_page'],
                'total_pages' => $pagination['total_pages'],
                'total_data' => $pagination['total_data'],
                'limit' => $limit,
            ],
        ]);
    }

    private function createItem(): void
    {
        $this->requireApi('items.create');
        $input = $this->input();
        $code = trim((string) ($input['code'] ?? ''));
        $name = trim((string) ($input['name'] ?? ''));
        if ($code === '' || $name === '') {
            $this->jsonError('code dan name wajib diisi.', 422);
        }

        $data = [
            'code' => $code,
            'name' => $name,
            'category_id' => !empty($input['category_id']) ? (int) $input['category_id'] : null,
            'quantity' => max(0, (int) ($input['quantity'] ?? 0)),
            'unit' => trim((string) ($input['unit'] ?? 'unit')) ?: 'unit',
            'price' => max(0, (float) ($input['price'] ?? 0)),
            'entry_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) ($input['entry_date'] ?? ''))
                ? $input['entry_date'] : null,
            'description' => trim((string) ($input['description'] ?? '')),
            'photo' => null,
        ];

        try {
            $this->model('Item')->create($data);
        } catch (PDOException $e) {
            $this->jsonError('Barang gagal disimpan.', 409);
        }

        $this->model('ActivityLog')->record(
            (int) $this->apiUser['id'], 'api.item.create', 'item', null, $code . ' - ' . $name
        );
        $this->json([
            'success' => true,
            'message' => 'Barang berhasil dibuat.',
            'data' => ['code' => $code, 'name' => $name],
        ], 201);
    }

    private function requireApi(string $permission): void
    {
        if (!Middleware::roleCan($this->apiUser['role'] ?? '', $permission)) {
            $this->jsonError('Token tidak memiliki izin.', 403);
        }
    }
}
