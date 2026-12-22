<?php

class ApiAuth
{
    public static function requireUser(): array
    {
        $header = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? '');
        if ($header === '' && function_exists('getallheaders')) {
            foreach (getallheaders() as $key => $value) {
                if (strtolower($key) === 'authorization') {
                    $header = $value;
                    break;
                }
            }
        }

        if (!preg_match('/^Bearer\s+(.+)$/i', trim($header), $matches)) {
            self::fail(401, 'Token API tidak ditemukan.');
        }

        $model = new ApiToken();
        $user = $model->findUserByToken(trim($matches[1]));
        if (!$user) {
            self::fail(401, 'Token API tidak valid atau sudah dicabut.');
        }

        $model->touch((int) $user['token_id']);
        unset($user['token_id']);
        return $user;
    }

    public static function fail(int $status, string $message): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }
}
