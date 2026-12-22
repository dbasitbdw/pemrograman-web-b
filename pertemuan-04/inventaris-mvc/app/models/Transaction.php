<?php
class Transaction extends Model {
    protected string $table = 'transactions';

    public function all(): array {
        return $this->db->query(
            "SELECT t.*, i.code, i.name AS item_name, u.full_name
             FROM transactions t JOIN items i ON i.id = t.item_id
             JOIN users u ON u.id = t.user_id ORDER BY t.created_at DESC"
        )->fetchAll();
    }

    public function recent(int $limit = 5): array {
        $limit = max(1, min($limit, 20));
        return $this->db->query(
            "SELECT t.*, i.code, i.name AS item_name, u.full_name
             FROM transactions t JOIN items i ON i.id = t.item_id
             JOIN users u ON u.id = t.user_id ORDER BY t.created_at DESC LIMIT {$limit}"
        )->fetchAll();
    }

    public function todayCount(): int {
        return (int) $this->db->query(
            'SELECT COUNT(*) FROM transactions WHERE DATE(created_at) = CURDATE()'
        )->fetchColumn();
    }

    public function create(array $data): bool {
        try {
            $this->db->beginTransaction();
            $itemCheck = $this->db->prepare('SELECT id FROM items WHERE id = ? AND deleted_at IS NULL LIMIT 1');
            $itemCheck->execute([(int) $data['item_id']]);
            if (!$itemCheck->fetchColumn()) { $this->db->rollBack(); return false; }
            $this->db->prepare(
                "INSERT INTO transactions (item_id, user_id, type, quantity, notes)
                 VALUES (:item_id, :user_id, :type, :quantity, :notes)"
            )->execute([
                ':item_id' => $data['item_id'], ':user_id' => $data['user_id'],
                ':type' => $data['type'], ':quantity' => $data['quantity'],
                ':notes' => $data['notes'] ?? null,
            ]);
            $operator = $data['type'] === 'IN' ? '+' : '-';
            $this->db->prepare(
                "UPDATE items SET quantity = quantity {$operator} :quantity WHERE id = :item_id"
            )->execute([':quantity' => $data['quantity'], ':item_id' => $data['item_id']]);
            $check = $this->db->prepare('SELECT quantity FROM items WHERE id = :item_id');
            $check->execute([':item_id' => $data['item_id']]);
            $stock = $check->fetchColumn();
            if ($stock === false || (int) $stock < 0) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                return false;
            }
            $this->db->commit();
            return true;
        } catch (PDOException $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            Logger::error('Gagal menyimpan transaksi stok.', ['error' => $e->getMessage(), 'data' => $data]);
            return false;
        }
    }
    public function forItem(int $itemId, int $limit = 20): array {
        $stmt = $this->db->prepare('SELECT t.*, u.full_name AS user_name FROM transactions t LEFT JOIN users u ON u.id = t.user_id WHERE t.item_id = :item_id ORDER BY t.created_at DESC, t.id DESC LIMIT ' . max(1, min($limit, 100)));
        $stmt->execute(['item_id' => $itemId]); return $stmt->fetchAll();
    }
    public function dailyTotals(int $days = 7): array {
        $days = max(1, min(30, $days)); $rows = $this->db->query("SELECT DATE(created_at) day, SUM(CASE WHEN type='IN' THEN quantity ELSE 0 END) total_in, SUM(CASE WHEN type='OUT' THEN quantity ELSE 0 END) total_out FROM transactions WHERE created_at >= (CURDATE() - INTERVAL {$days} DAY) GROUP BY DATE(created_at) ORDER BY day")->fetchAll();
        $map = []; foreach ($rows as $r) $map[$r['day']] = $r; $result = [];
        for ($i = $days - 1; $i >= 0; $i--) { $date = date('Y-m-d', strtotime("-$i day")); $result[] = ['label' => date('d/m', strtotime($date)), 'in' => (int) ($map[$date]['total_in'] ?? 0), 'out' => (int) ($map[$date]['total_out'] ?? 0)]; }
        return $result;
    }
    public function report(string $from = '', string $to = '', string $type = ''): array {
        $where = []; $params = []; if ($from !== '') { $where[] = 't.created_at >= :from'; $params['from'] = $from . ' 00:00:00'; } if ($to !== '') { $where[] = 't.created_at <= :to'; $params['to'] = $to . ' 23:59:59'; } if (in_array($type, ['IN','OUT'], true)) { $where[] = 't.type = :type'; $params['type'] = $type; }
        $stmt = $this->db->prepare('SELECT t.created_at, i.code item_code, i.name item_name, t.type, t.quantity, u.full_name user_name, t.notes FROM transactions t LEFT JOIN items i ON i.id=t.item_id LEFT JOIN users u ON u.id=t.user_id ' . ($where ? 'WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY t.created_at, t.id'); $stmt->execute($params); return $stmt->fetchAll();
    }
    public function summary(string $from = '', string $to = ''): array { $rows = $this->report($from, $to); $result = ['total_in'=>0,'total_out'=>0,'total_rows'=>count($rows)]; foreach ($rows as $r) $result[$r['type'] === 'IN' ? 'total_in' : 'total_out'] += (int) $r['quantity']; return $result; }
}
