<?php
class Upload {
    private const ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    public static function image(array $file, string $subdir = 'items'): string {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;
        if ($error === UPLOAD_ERR_NO_FILE) throw new RuntimeException('Tidak ada berkas yang diunggah.');
        if ($error !== UPLOAD_ERR_OK) throw new RuntimeException('Berkas gagal diunggah.');
        if (($file['size'] ?? 0) > UPLOAD_MAX_BYTES) throw new RuntimeException('Ukuran berkas melebihi batas.');
        if (!is_uploaded_file($file['tmp_name'] ?? '') || !class_exists('finfo')) throw new RuntimeException('Berkas tidak valid.');
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!isset(self::ALLOWED[$mime]) || @getimagesize($file['tmp_name']) === false) throw new RuntimeException('Format berkas harus JPG, PNG, atau WEBP.');
        $filename = bin2hex(random_bytes(16)) . '.' . self::ALLOWED[$mime];
        $relative = 'uploads/' . trim($subdir, '/') . '/' . $filename;
        $dir = ROOT_PATH . '/public/uploads/' . trim($subdir, '/');
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) throw new RuntimeException('Folder unggahan tidak dapat dibuat.');
        if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) throw new RuntimeException('Gagal menyimpan berkas unggahan.');
        @chmod($dir . '/' . $filename, 0644); return $relative;
    }
    public static function remove(?string $relative): void {
        if (!$relative) return;
        $path = realpath(ROOT_PATH . '/public/' . ltrim($relative, '/'));
        $base = realpath(ROOT_PATH . '/public/uploads');
        if ($path && $base && str_starts_with($path, $base) && is_file($path)) @unlink($path);
    }
}
