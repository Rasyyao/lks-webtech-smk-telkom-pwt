<?php

declare(strict_types=1);

header('Content-Type: application/json');

function loadEnvFile(string $path): array
{
    $env = [];
    if (! is_file($path)) {
        return $env;
    }

    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || ! str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = explode('=', $line, 2);
        $env[trim($k)] = trim($v, " \t\n\r\0\x0B\"'");
    }

    return $env;
}

$env = loadEnvFile(dirname(__DIR__).'/.env');
$dbConnection = $env['DB_CONNECTION'] ?? getenv('DB_CONNECTION') ?: 'mysql';

try {
    if ($dbConnection === 'sqlite') {
        $pdo = new PDO('sqlite:'.($env['DB_DATABASE'] ?? ':memory:'));
    } else {
        $host = $env['DB_HOST'] ?? '127.0.0.1';
        $port = $env['DB_PORT'] ?? '3306';
        $db = $env['DB_DATABASE'] ?? 'grading_db';
        $user = $env['DB_USERNAME'] ?? 'grader';
        $pass = $env['DB_PASSWORD'] ?? '';
        $pdo = new PDO("mysql:host={$host};port={$port};dbname={$db};charset=utf8mb4", $user, $pass);
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$body = json_decode((string) file_get_contents('php://input'), true) ?: [];

if ($method === 'GET' && ($uri === '/' || $uri === '/api/health')) {
    echo json_encode(['status' => 'ok']);
    exit;
}

if ($method === 'POST' && $uri === '/api/login') {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE email = ? AND password = ? LIMIT 1');
    $stmt->execute([(string) ($body['email'] ?? ''), (string) ($body['password'] ?? '')]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (! $user) {
        http_response_code(401);
        echo json_encode(['message' => 'Invalid credentials']);
        exit;
    }

    $token = bin2hex(random_bytes(16));
    $pdo->prepare('UPDATE users SET api_token = ? WHERE id = ?')->execute([$token, $user['id']]);
    echo json_encode(['token' => $token]);
    exit;
}

// Require Bearer token for /api/products*
$authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$token = str_starts_with($authHeader, 'Bearer ') ? trim(substr($authHeader, 7)) : '';
$stmt = $pdo->prepare('SELECT id FROM users WHERE api_token = ? LIMIT 1');
$stmt->execute([$token]);
if ($token === '' || ! $stmt->fetch(PDO::FETCH_ASSOC)) {
    http_response_code(401);
    echo json_encode(['message' => 'Unauthenticated']);
    exit;
}

if ($method === 'GET' && $uri === '/api/products') {
    $rows = $pdo->query('SELECT id, name, price FROM products ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode(['data' => array_map(fn ($r) => ['id' => (int) $r['id'], 'name' => $r['name'], 'price' => (int) $r['price']], $rows)]);
    exit;
}

if ($method === 'GET' && preg_match('#^/api/products/(\d+)$#', $uri, $m)) {
    $stmt = $pdo->prepare('SELECT id, name, price FROM products WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $m[1]]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (! $row) {
        http_response_code(404);
        echo json_encode(['message' => 'Not found']);
        exit;
    }
    echo json_encode(['data' => ['id' => (int) $row['id'], 'name' => $row['name'], 'price' => (int) $row['price']]]);
    exit;
}

if ($method === 'POST' && $uri === '/api/products') {
    $name = trim((string) ($body['name'] ?? ''));
    $price = (int) ($body['price'] ?? 0);
    $stmt = $pdo->prepare('INSERT INTO products (name, price) VALUES (?, ?)');
    $stmt->execute([$name, $price]);
    $id = (int) $pdo->lastInsertId();
    // Deliberate bug for KAN-21: wrong status (200 instead of 201) and missing name field
    http_response_code(200);
    echo json_encode(['data' => ['id' => $id, 'price' => $price]]);
    exit;
}

if ($method === 'DELETE' && preg_match('#^/api/products/(\d+)$#', $uri, $m)) {
    $stmt = $pdo->prepare('DELETE FROM products WHERE id = ?');
    $stmt->execute([(int) $m[1]]);
    http_response_code(204);
    exit;
}

http_response_code(404);
echo json_encode(['message' => 'Route not found']);
