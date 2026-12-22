<?php
function e($value): string {
return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
function rupiah($value): string {
return 'Rp ' . number_format((float) $value, 0, ',', '.');
}
function base_url(string $path = ''): string {
return BASEURL . '/' . ltrim($path, '/');
}
function csrf_field(): string { return Security::csrfField(); }
function asset(?string $path): string { return $path ? BASEURL . '/' . ltrim($path, '/') : ''; }
function tanggal($value, bool $withTime = false): string {
    if (!$value || ($timestamp = strtotime((string) $value)) === false) return '-';
    return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', $timestamp);
}
function can(string $permission): bool { return Middleware::can($permission); }
function query_param(string $key, string $default = ''): string {
    $value = $_GET[$key] ?? $default; return is_string($value) ? trim($value) : $default;
}
function post_input(): array { return array_map(static fn($v) => is_string($v) ? trim($v) : $v, $_POST); }
function take_flash(): ?array {
    if (empty($_SESSION['flash'])) return null;
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function view_shared_data(): array {
    $url = trim((string) ($_GET['url'] ?? 'home'), '/');
    $navItems = [
        'home' => ['label' => 'Dashboard', 'icon' => 'speedometer2', 'url' => ''],
        'items' => ['label' => 'Barang', 'icon' => 'box', 'url' => 'items'],
        'categories' => ['label' => 'Kategori', 'icon' => 'tags', 'url' => 'categories'],
        'transactions' => ['label' => 'Transaksi', 'icon' => 'arrow-left-right', 'url' => 'transactions'],
        'reports' => ['label' => 'Laporan', 'icon' => 'file-earmark-bar-graph', 'url' => 'reports', 'permission' => 'reports.view'],
        'users' => ['label' => 'Pengguna', 'icon' => 'people', 'url' => 'users', 'permission' => 'users.view'],
        'logs' => ['label' => 'Log', 'icon' => 'journal-text', 'url' => 'logs', 'permission' => 'logs.view'],
    ];
    return [
        'flash' => take_flash(),
        'loggedIn' => Middleware::isLoggedIn(),
        'user' => Middleware::user(),
        'current' => strtolower(explode('/', $url)[0] ?: 'home'),
        'navItems' => array_filter($navItems, static fn(array $nav): bool => !isset($nav['permission']) || Middleware::can($nav['permission'])),
    ];
}
