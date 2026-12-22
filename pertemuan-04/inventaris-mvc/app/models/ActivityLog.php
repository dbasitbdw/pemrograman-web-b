<?php

class ActivityLog extends Model
{
    protected string $table = 'activity_logs';

    public function record(
        ?int $userId,
        string $action,
        ?string $entity = null,
        ?int $entityId = null,
        ?string $description = null
    ): void {
        try {
            $statement = $this->db->prepare(
                'INSERT INTO activity_logs (user_id, action, entity, entity_id, description, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $userId,
                $action,
                $entity,
                $entityId,
                $description ? mb_substr($description, 0, 255) : null,
                Security::clientIp(),
            ]);
        } catch (PDOException $e) {
            Logger::error('Activity log failed', ['error' => $e->getMessage()]);
        }
    }

    public function paginate(int $limit = 30, int $page = 1, string $action = ''): array
    {
        $where = $action !== '' ? 'WHERE a.action LIKE :action' : '';
        $params = $action !== '' ? ['action' => $action . '%'] : [];
        $count = $this->db->prepare("SELECT COUNT(*) FROM activity_logs a {$where}");
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $offset = ($page - 1) * $limit;
        $statement = $this->db->prepare(
            "SELECT a.*, u.username, u.full_name
             FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id
             {$where} ORDER BY a.id DESC LIMIT {$limit} OFFSET {$offset}"
        );
        $statement->execute($params);

        return [
            'data' => $statement->fetchAll(),
            'current_page' => $page,
            'total_pages' => (int) ceil($total / $limit),
            'total_data' => $total,
        ];
    }
}
