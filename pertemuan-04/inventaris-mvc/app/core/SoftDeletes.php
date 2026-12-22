<?php
trait SoftDeletes {
    public function softDelete(int $id): bool {
        return $this->db->prepare("UPDATE {$this->table} SET deleted_at = NOW() WHERE id = ? AND deleted_at IS NULL")->execute([$id]);
    }
    public function restore(int $id): bool {
        return $this->db->prepare("UPDATE {$this->table} SET deleted_at = NULL WHERE id = ? AND deleted_at IS NOT NULL")->execute([$id]);
    }
}
