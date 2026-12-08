<?php
declare(strict_types=1);

/**
 * Helper functions for JSON responses, input validation, and Bearer token auth.
 */

/**
 * Configures standard CORS and JSON headers, and handles OPTIONS preflight.
 */
function init_api_headers(): void
{
    header('Content-Type: application/json; charset=utf-8');
    header('Access-Control-Allow-Origin: *');
    header('Access-Control-Allow-Methods: GET, POST, PATCH, DELETE, OPTIONS');
    header('Access-Control-Allow-Headers: Content-Type, Authorization');

    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
        http_response_code(204);
        exit;
    }
}

/**
 * Sends a JSON response with an HTTP status code and terminates execution.
 */
function send_json(array $payload, int $statusCode = 200): void
{
    http_response_code($statusCode);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Sends a standardized JSON error response and terminates execution.
 */
function send_error(string $message, int $statusCode, array $details = []): void
{
    $payload = ['error' => $message];
    if (!empty($details)) {
        $payload['details'] = $details;
    }
    send_json($payload, $statusCode);
}

/**
 * Reads and parses a JSON request body.
 * Responds with 400 Bad Request if JSON is missing (when required) or malformed.
 */
function read_json_body(bool $required = true): array
{
    $raw = file_get_contents('php://input');
    $trimmed = $raw !== false ? trim($raw) : '';

    if ($trimmed === '') {
        if ($required) {
            send_error('Request body is empty or missing JSON payload', 400);
        }
        return [];
    }

    $decoded = json_decode($trimmed, true);
    if (json_last_error() !== JSON_ERROR_NONE || !is_array($decoded)) {
        send_error('Malformed JSON in request body', 400);
    }

    return $decoded;
}

/**
 * Extracts the Bearer token from the Authorization request header.
 */
function get_bearer_token(): ?string
{
    $authHeader = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? null;

    if ($authHeader === null && function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $key => $value) {
            if (strcasecmp((string)$key, 'Authorization') === 0) {
                $authHeader = $value;
                break;
            }
        }
    }

    if (!is_string($authHeader) || trim($authHeader) === '') {
        return null;
    }

    if (preg_match('/^Bearer\s+([A-Za-z0-9._\-]+)$/i', trim($authHeader), $matches)) {
        return $matches[1];
    }

    return null;
}

/**
 * Verifies the login token and returns the authenticated user row.
 * Sends 401 Unauthorized if the token is missing, invalid, or expired.
 */
function require_auth(PDO $pdo): array
{
    $token = get_bearer_token();
    if ($token === null) {
        send_error('Authentication required. Provide a valid Bearer token.', 401);
    }

    $stmt = $pdo->prepare(
        'SELECT user_id, full_name, school_id, email, role, token_expires_at, created_at
         FROM users
         WHERE api_token = :token
         LIMIT 1'
    );
    $stmt->execute(['token' => $token]);
    $user = $stmt->fetch();

    if (!$user) {
        send_error('Invalid or unrecognized authentication token', 401);
    }

    if (empty($user['token_expires_at']) || strtotime((string)$user['token_expires_at']) <= time()) {
        send_error('Authentication token has expired. Please log in again.', 401);
    }

    $user['user_id'] = (int)$user['user_id'];
    return $user;
}

/**
 * Ensures the authenticated user holds the admin role.
 */
function require_admin(array $user): void
{
    if (($user['role'] ?? '') !== 'admin') {
        send_error('Forbidden. Administrator privileges are required.', 403);
    }
}

/**
 * Checks whether a string is a valid calendar date in YYYY-MM-DD format.
 */
function is_valid_date(string $date): bool
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $m)) {
        return false;
    }
    return checkdate((int)$m[2], (int)$m[3], (int)$m[1]);
}

/**
 * Checks whether a category_id exists in the categories table.
 */
function category_exists(PDO $pdo, int $categoryId): bool
{
    if ($categoryId <= 0) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT 1 FROM categories WHERE category_id = :id LIMIT 1');
    $stmt->execute(['id' => $categoryId]);
    return (bool)$stmt->fetchColumn();
}
