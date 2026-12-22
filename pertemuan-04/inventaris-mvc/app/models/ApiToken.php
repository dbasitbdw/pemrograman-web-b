<?php

class ApiToken extends Model
{
    protected string $table = 'api_tokens';

    public function findUserByToken(string $token): ?array
    {
        $statement = $this->db->prepare(
            'SELECT t.id AS token_id, u.id, u.username, u.full_name, u.role
             FROM api_tokens t
             JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = ? AND u.is_active = 1
             LIMIT 1'
        );
        $statement->execute([Security::hashToken($token)]);
        return $statement->fetch() ?: null;
    }

    public function touch(int $id): void
    {
        $this->db->prepare('UPDATE api_tokens SET last_used_at = NOW() WHERE id = ?')
            ->execute([$id]);
    }

    public function issue(int $userId, string $name = 'default'): string
    {
        $token = 'inv_' . bin2hex(random_bytes(24));
        $this->db->prepare(
            'INSERT INTO api_tokens (user_id, token_hash, name) VALUES (?, ?, ?)'
        )->execute([$userId, Security::hashToken($token), $name]);
        return $token;
    }
}
