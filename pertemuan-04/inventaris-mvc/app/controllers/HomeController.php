<?php
class HomeController extends Controller {
    public function __construct() {
        $this->requireLogin();
    }

    public function index(): void {
        $this->authorize('dashboard.view');
        $item = $this->model('Item');
        $transaction = $this->model('Transaction');
        $this->view('dashboard/index', [
            'title' => 'Dashboard',
            'totalItems' => $item->totalItems(),
            'totalCategories' => $this->model('Category')->count(),
            'totalStock' => $item->totalStock(),
            'totalAssetValue' => $item->totalAssetValue(),
            'lowStockCount' => $item->lowStockCount(),
            'lowStockItems' => $item->lowStockItems(),
            'recentTransactions' => $transaction->recent(),
            'todayTransactionCount' => $transaction->todayCount(),
            'todayTransactions' => $transaction->todayCount(),
            'chartLabels' => array_column($transaction->dailyTotals(7), 'label'),
            'chartIn' => array_column($transaction->dailyTotals(7), 'in'),
            'chartOut' => array_column($transaction->dailyTotals(7), 'out'),
            'topItems' => $item->topStock(5),
        ]);
    }
}
