<?php
declare(strict_types=1);

/**
 * Optional Built-in PHP Dev Server Router
 * Allows running the app directly without Apache:
 *   C:\xampp\php\php.exe -S localhost:8000 router.php
 */

$uriPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Normalize optional /lfms prefix when testing locally
$normalized = preg_replace('#^/lfms(?=/|$)#', '', $uriPath) ?: '/';

if ($normalized === '/' || $normalized === '') {
    header('Location: /frontend/index.html');
    exit;
}

if ($normalized === '/api' || str_starts_with($normalized, '/api/')) {
    require __DIR__ . '/api/index.php';
    return true;
}

$filePath = __DIR__ . str_replace('/', DIRECTORY_SEPARATOR, $normalized);
if (is_file($filePath)) {
    if ($uriPath !== $normalized) {
        $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
        $mimes = [
            'html' => 'text/html; charset=utf-8',
            'css'  => 'text/css; charset=utf-8',
            'js'   => 'application/javascript; charset=utf-8',
            'json' => 'application/json; charset=utf-8',
            'svg'  => 'image/svg+xml',
            'png'  => 'image/png',
        ];
        if (isset($mimes[$ext])) {
            header('Content-Type: ' . $mimes[$ext]);
        }
        readfile($filePath);
        return true;
    }
    return false;
}

http_response_code(404);
header('Content-Type: application/json; charset=utf-8');
echo json_encode(['error' => 'Resource not found']);
return true;
