<?php
class User extends Model {
    protected string $table = 'users';

    public function login(string $username, string $password) {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password'])) {
            unset($user['password']);
            return $user;
        }
        return false;
    }

    public function touchLogin(int $id): void
    {
        $stmt = $this->db->prepare("UPDATE users SET last_login_at = NOW() WHERE id = ?");
        $stmt->execute([$id]);
    }
    public function findByUsername(string $username) { $stmt = $this->db->prepare('SELECT id, username, full_name, role FROM users WHERE username = ? AND is_active = 1'); $stmt->execute([$username]); return $stmt->fetch(); }
}
