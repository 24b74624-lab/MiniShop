<?php
if (session_status() === PHP_SESSION_NONE) {
    session_name('minishop_session');
    session_start();
}
date_default_timezone_set('Asia/Almaty');

// Project URL works both from the main page and /admin pages.
$documentRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
$projectPath = realpath(__DIR__) ?: __DIR__;
$relativePath = $documentRoot !== '' ? substr($projectPath, strlen($documentRoot)) : '';
define('APP_BASE_URL', rtrim(str_replace('\\', '/', $relativePath), '/'));

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $host = '127.0.0.1';
        $port = '3306';
        $database = 'mini_shop';
        $username = 'root';
        $password = '';
        $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";
        $pdo = new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function out(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function user(): ?array {
    return $_SESSION['user'] ?? null;
}

function login_required(): array {
    $current = user();
    if (!$current) out(['error' => 'Алдымен аккаунтыңызға кіріңіз.'], 401);
    return $current;
}

function admin_required(): array {
    $current = login_required();
    if (($current['role'] ?? 'user') !== 'admin') {
        out(['error' => 'Бұл бөлім тек әкімшіге арналған.'], 403);
    }
    return $current;
}

function strv($value, int $length = 255): string {
    return is_string($value) ? mb_substr(trim($value), 0, $length) : '';
}
