<?php
declare(strict_types=1);

/**
 * Lost and Found Management System (LFMS) - RESTful API Router & Controllers
 *
 * Base URL (XAMPP): http://localhost/lfms
 * Endpoints:
 *   POST   /api/auth/login
 *   POST   /api/auth/logout
 *   POST   /api/users/register
 *   GET    /api/users/me
 *   GET    /api/categories
 *   GET    /api/items
 *   POST   /api/items
 *   GET    /api/items/{id}
 *   PATCH  /api/items/{id}
 *   PATCH  /api/items/{id}/verify
 *   DELETE /api/items/{id}
 *   GET    /api/dashboard/summary
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/helpers.php';

init_api_headers();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$route  = resolve_api_route();
$pdo    = get_db_connection();

// ============================================================================
// Route Dispatching
// ============================================================================

// Root API status endpoint: GET /api
if ($route === '') {
    if ($method !== 'GET') {
        header('Allow: GET');
        send_error('Method not allowed', 405);
    }
    send_json([
        'name'    => 'Lost and Found Management System (LFMS) RESTful API',
        'version' => '1.0.0',
        'status'  => 'running'
    ]);
}

// 1. Auth: POST /api/auth/login
if ($route === 'auth/login') {
    assert_method($method, ['POST']);
    handle_login($pdo);
}

// 2. Auth: POST /api/auth/logout
if ($route === 'auth/logout') {
    assert_method($method, ['POST']);
    handle_logout($pdo);
}

// 3. Users: POST /api/users/register
if ($route === 'users/register') {
    assert_method($method, ['POST']);
    handle_register($pdo);
}

// 4. Users: GET /api/users/me
if ($route === 'users/me') {
    assert_method($method, ['GET']);
    handle_current_user($pdo);
}

// 5. Categories: GET /api/categories
if ($route === 'categories') {
    assert_method($method, ['GET']);
    handle_list_categories($pdo);
}

// 6. Dashboard: GET /api/dashboard/summary
if ($route === 'dashboard/summary') {
    assert_method($method, ['GET']);
    handle_dashboard_summary($pdo);
}

// 7 & 8. Items collection: GET /api/items | POST /api/items
if ($route === 'items') {
    assert_method($method, ['GET', 'POST']);
    if ($method === 'GET') {
        handle_list_items($pdo);
    }
    handle_create_item($pdo);
}

// 9. Verify item: PATCH /api/items/{id}/verify
if (preg_match('#^items/([^/]+)/verify$#', $route, $matches)) {
    assert_method($method, ['PATCH']);
    $itemId = parse_positive_id($matches[1]);
    handle_verify_item($pdo, $itemId);
}

// 10, 11 & 12. Single item: GET | PATCH | DELETE /api/items/{id}
if (preg_match('#^items/([^/]+)$#', $route, $matches)) {
    assert_method($method, ['GET', 'PATCH', 'DELETE']);
    $itemId = parse_positive_id($matches[1]);
    if ($method === 'GET') {
        handle_get_item($pdo, $itemId);
    }
    if ($method === 'PATCH') {
        handle_update_item($pdo, $itemId);
    }
    handle_delete_item($pdo, $itemId);
}

// Unmatched endpoint
send_error('Endpoint not found', 404);

// ============================================================================
// Routing & Utility Functions
// ============================================================================

function resolve_api_route(): string
{
    $uriPath   = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

    if ($scriptDir !== '/' && $scriptDir !== '.' && str_starts_with($uriPath, $scriptDir)) {
        $route = substr($uriPath, strlen($scriptDir));
    } elseif (preg_match('#(?:^|/)api(?:/(.*))?$#', $uriPath, $m)) {
        $route = $m[1] ?? '';
    } else {
        $route = $uriPath;
    }

    $route = trim($route, '/');
    if ($route === 'index.php') {
        return '';
    }
    if (str_starts_with($route, 'index.php/')) {
        $route = trim(substr($route, strlen('index.php/')), '/');
    }
    return $route;
}

function assert_method(string $actual, array $allowed): void
{
    if (!in_array($actual, $allowed, true)) {
        header('Allow: ' . implode(', ', $allowed));
        send_error(
            sprintf('Method %s is not allowed for this endpoint. Allowed: %s', $actual, implode(', ', $allowed)),
            405
        );
    }
}

function parse_positive_id(string $raw): int
{
    if (!ctype_digit($raw) || (int)$raw <= 0) {
        send_error('Invalid resource ID. ID must be a positive integer.', 400);
    }
    return (int)$raw;
}

function format_item_row(array $row): array
{
    return [
        'item_id'             => (int)$row['item_id'],
        'item_name'           => $row['item_name'],
        'description'         => $row['description'],
        'location'            => $row['location'],
        'date_reported'       => $row['date_reported'],
        'contact_info'        => $row['contact_info'],
        'item_type'           => $row['item_type'],
        'status'              => $row['status'],
        'verification_status' => $row['verification_status'],
        'user_id'             => (int)$row['user_id'],
        'reporter_name'       => $row['reporter_name'] ?? null,
        'reporter_school_id'  => $row['reporter_school_id'] ?? null,
        'category_id'         => (int)$row['category_id'],
        'category_name'       => $row['category_name'] ?? null,
        'created_at'          => $row['created_at'],
    ];
}

function fetch_item_by_id(PDO $pdo, int $itemId): ?array
{
    $stmt = $pdo->prepare(
        'SELECT i.*, c.category_name, u.full_name AS reporter_name, u.school_id AS reporter_school_id
         FROM items i
         INNER JOIN categories c ON c.category_id = i.category_id
         INNER JOIN users u ON u.user_id = i.user_id
         WHERE i.item_id = :id
         LIMIT 1'
    );
    $stmt->execute(['id' => $itemId]);
    $row = $stmt->fetch();
    return $row ? format_item_row($row) : null;
}

// ============================================================================
// Endpoint Handlers
// ============================================================================

/**
 * POST /api/users/register
 * Registers a new student user account.
 */
function handle_register(PDO $pdo): void
{
    $body    = read_json_body(true);
    $errors  = [];

    $fullName = trim((string)($body['full_name'] ?? ''));
    $schoolId = trim((string)($body['school_id'] ?? ''));
    $email    = strtolower(trim((string)($body['email'] ?? '')));
    $password = (string)($body['password'] ?? '');

    if ($fullName === '') {
        $errors['full_name'] = 'Full name is required';
    } elseif (mb_strlen($fullName) > 150) {
        $errors['full_name'] = 'Full name must not exceed 150 characters';
    }

    if ($schoolId === '') {
        $errors['school_id'] = 'School ID is required';
    } elseif (mb_strlen($schoolId) > 50) {
        $errors['school_id'] = 'School ID must not exceed 50 characters';
    }

    if ($email === '') {
        $errors['email'] = 'Email address is required';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors['email'] = 'Provide a valid email address';
    }

    if ($password === '') {
        $errors['password'] = 'Password is required';
    } elseif (strlen($password) < 6) {
        $errors['password'] = 'Password must be at least 6 characters long';
    }

    if (!empty($errors)) {
        send_error('Validation failed', 422, $errors);
    }

    // Check for duplicate email (409 Conflict)
    $check = $pdo->prepare('SELECT user_id FROM users WHERE email = :email LIMIT 1');
    $check->execute(['email' => $email]);
    if ($check->fetch()) {
        send_error('An account with this email address already exists', 409, [
            'email' => 'Email is already registered'
        ]);
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    $insert = $pdo->prepare(
        'INSERT INTO users (full_name, school_id, email, password_hash, role)
         VALUES (:full_name, :school_id, :email, :password_hash, :role)'
    );
    $insert->execute([
        'full_name'     => $fullName,
        'school_id'     => $schoolId,
        'email'         => $email,
        'password_hash' => $passwordHash,
        'role'          => 'student',
    ]);

    $userId = (int)$pdo->lastInsertId();

    send_json([
        'message' => 'User account created successfully',
        'user'    => [
            'user_id'   => $userId,
            'full_name' => $fullName,
            'school_id' => $schoolId,
            'email'     => $email,
            'role'      => 'student',
        ]
    ], 201);
}

/**
 * POST /api/auth/login
 * Verifies user credentials and issues a 24-hour API token.
 */
function handle_login(PDO $pdo): void
{
    $body   = read_json_body(true);
    $errors = [];

    $email    = strtolower(trim((string)($body['email'] ?? '')));
    $password = (string)($body['password'] ?? '');

    if ($email === '') {
        $errors['email'] = 'Email address is required';
    }
    if ($password === '') {
        $errors['password'] = 'Password is required';
    }
    if (!empty($errors)) {
        send_error('Validation failed', 422, $errors);
    }

    $stmt = $pdo->prepare(
        'SELECT user_id, full_name, school_id, email, password_hash, role
         FROM users
         WHERE email = :email
         LIMIT 1'
    );
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, (string)$user['password_hash'])) {
        send_error('Invalid email or password', 401);
    }

    $token     = bin2hex(random_bytes(32));
    $expiresAt = date('Y-m-d H:i:s', time() + 86400); // 24 hours

    $upd = $pdo->prepare(
        'UPDATE users
         SET api_token = :token, token_expires_at = :expires_at
         WHERE user_id = :user_id'
    );
    $upd->execute([
        'token'      => $token,
        'expires_at' => $expiresAt,
        'user_id'    => $user['user_id'],
    ]);

    send_json([
        'message'    => 'Login successful',
        'token'      => $token,
        'expires_at' => $expiresAt,
        'user'       => [
            'user_id'   => (int)$user['user_id'],
            'full_name' => $user['full_name'],
            'school_id' => $user['school_id'],
            'email'     => $user['email'],
            'role'      => $user['role'],
        ]
    ], 200);
}

/**
 * POST /api/auth/logout
 * Invalidates the active login token.
 */
function handle_logout(PDO $pdo): void
{
    $user = require_auth($pdo);
    // Validate optional body if caller sent one
    read_json_body(false);

    $stmt = $pdo->prepare(
        'UPDATE users
         SET api_token = NULL, token_expires_at = NULL
         WHERE user_id = :user_id'
    );
    $stmt->execute(['user_id' => $user['user_id']]);

    send_json(['message' => 'Logged out successfully'], 200);
}

/**
 * GET /api/users/me
 * Returns the profile of the currently logged-in user.
 */
function handle_current_user(PDO $pdo): void
{
    $user = require_auth($pdo);
    send_json([
        'user_id'    => (int)$user['user_id'],
        'full_name'  => $user['full_name'],
        'school_id'  => $user['school_id'],
        'email'      => $user['email'],
        'role'       => $user['role'],
        'created_at' => $user['created_at'],
    ], 200);
}

/**
 * GET /api/categories
 * Retrieves all item categories.
 */
function handle_list_categories(PDO $pdo): void
{
    require_auth($pdo);

    $stmt = $pdo->query('SELECT category_id, category_name FROM categories ORDER BY category_id ASC');
    $rows = $stmt->fetchAll();

    $categories = array_map(static fn(array $r): array => [
        'category_id'   => (int)$r['category_id'],
        'category_name' => $r['category_name'],
    ], $rows);

    send_json(['categories' => $categories], 200);
}

/**
 * POST /api/items
 * Creates a new lost or found item report.
 * Lost reports start as "pending"; Found reports are automatically "verified".
 */
function handle_create_item(PDO $pdo): void
{
    $user   = require_auth($pdo);
    $body   = read_json_body(true);
    $errors = [];

    $itemName     = trim((string)($body['item_name'] ?? ''));
    $description  = trim((string)($body['description'] ?? ''));
    $itemType     = strtolower(trim((string)($body['item_type'] ?? '')));
    $location     = trim((string)($body['location'] ?? ''));
    $dateReported = trim((string)($body['date_reported'] ?? ''));
    $contactInfo  = trim((string)($body['contact_info'] ?? ''));
    $rawCategory  = $body['category_id'] ?? null;

    if ($itemName === '') {
        $errors['item_name'] = 'Item name is required';
    } elseif (mb_strlen($itemName) > 150) {
        $errors['item_name'] = 'Item name must not exceed 150 characters';
    }

    if ($description === '') {
        $errors['description'] = 'Description is required';
    }

    if ($itemType === '') {
        $errors['item_type'] = 'Item type is required (lost or found)';
    } elseif (!in_array($itemType, ['lost', 'found'], true)) {
        $errors['item_type'] = 'Item type must be either "lost" or "found"';
    }

    if ($location === '') {
        $errors['location'] = 'Location is required';
    } elseif (mb_strlen($location) > 200) {
        $errors['location'] = 'Location must not exceed 200 characters';
    }

    if ($dateReported === '') {
        $errors['date_reported'] = 'Date reported is required (YYYY-MM-DD)';
    } elseif (!is_valid_date($dateReported)) {
        $errors['date_reported'] = 'Date reported must be a valid date in YYYY-MM-DD format';
    }

    if ($contactInfo === '') {
        $errors['contact_info'] = 'Contact information is required';
    } elseif (mb_strlen($contactInfo) > 150) {
        $errors['contact_info'] = 'Contact information must not exceed 150 characters';
    }

    $categoryId = 0;
    if ($rawCategory === null || $rawCategory === '') {
        $errors['category_id'] = 'Category is required';
    } elseif (!is_int($rawCategory) && !(is_string($rawCategory) && ctype_digit($rawCategory))) {
        $errors['category_id'] = 'Category ID must be a positive integer';
    } else {
        $categoryId = (int)$rawCategory;
        if (!category_exists($pdo, $categoryId)) {
            $errors['category_id'] = 'Selected category does not exist';
        }
    }

    if (!empty($errors)) {
        send_error('Validation failed', 422, $errors);
    }

    $verificationStatus = ($itemType === 'found') ? 'verified' : 'pending';

    $stmt = $pdo->prepare(
        'INSERT INTO items (
            item_name, description, location, date_reported, contact_info,
            item_type, status, verification_status, user_id, category_id
         ) VALUES (
            :item_name, :description, :location, :date_reported, :contact_info,
            :item_type, :status, :verification_status, :user_id, :category_id
         )'
    );
    $stmt->execute([
        'item_name'           => $itemName,
        'description'         => $description,
        'location'            => $location,
        'date_reported'       => $dateReported,
        'contact_info'        => $contactInfo,
        'item_type'           => $itemType,
        'status'              => 'open',
        'verification_status' => $verificationStatus,
        'user_id'             => $user['user_id'],
        'category_id'         => $categoryId,
    ]);

    $itemId  = (int)$pdo->lastInsertId();
    $message = ($verificationStatus === 'pending')
        ? 'Item report submitted and waiting for admin verification'
        : 'Found item report submitted and published';

    send_json([
        'message'             => $message,
        'item_id'             => $itemId,
        'verification_status' => $verificationStatus,
    ], 201);
}

/**
 * GET /api/items
 * Retrieves verified item reports (plus own pending reports for students, or all reports for admins).
 * Supports filters: type, status, category_id, verification_status, mine, q, page, limit.
 */
function handle_list_items(PDO $pdo): void
{
    $user    = require_auth($pdo);
    $isAdmin = ($user['role'] === 'admin');

    $where  = [];
    $params = [];
    $errors = [];

    // Role-based visibility
    if (!$isAdmin) {
        $where[]                    = '(i.verification_status = "verified" OR i.user_id = :viewer_user_id)';
        $params['viewer_user_id']   = $user['user_id'];
    }

    // Filter: mine=1 (only logged-in user's own reports)
    if (isset($_GET['mine']) && in_array(strtolower((string)$_GET['mine']), ['1', 'true', 'yes'], true)) {
        $where[]              = 'i.user_id = :mine_user_id';
        $params['mine_user_id'] = $user['user_id'];
    }

    // Filter: type (lost | found)
    if (isset($_GET['type']) && trim((string)$_GET['type']) !== '') {
        $type = strtolower(trim((string)$_GET['type']));
        if (!in_array($type, ['lost', 'found'], true)) {
            $errors['type'] = 'Filter "type" must be "lost" or "found"';
        } else {
            $where[]        = 'i.item_type = :type';
            $params['type'] = $type;
        }
    }

    // Filter: status (open | claimed | returned)
    if (isset($_GET['status']) && trim((string)$_GET['status']) !== '') {
        $status = strtolower(trim((string)$_GET['status']));
        if (!in_array($status, ['open', 'claimed', 'returned'], true)) {
            $errors['status'] = 'Filter "status" must be "open", "claimed", or "returned"';
        } else {
            $where[]          = 'i.status = :status';
            $params['status'] = $status;
        }
    }

    // Filter: verification_status (pending | verified)
    if (isset($_GET['verification_status']) && trim((string)$_GET['verification_status']) !== '') {
        $vStatus = strtolower(trim((string)$_GET['verification_status']));
        if (!in_array($vStatus, ['pending', 'verified'], true)) {
            $errors['verification_status'] = 'Filter "verification_status" must be "pending" or "verified"';
        } else {
            $where[]                       = 'i.verification_status = :verification_status';
            $params['verification_status'] = $vStatus;
        }
    }

    // Filter: category_id
    if (isset($_GET['category_id']) && trim((string)$_GET['category_id']) !== '') {
        $rawCat = trim((string)$_GET['category_id']);
        if (!ctype_digit($rawCat) || (int)$rawCat <= 0) {
            $errors['category_id'] = 'Filter "category_id" must be a positive integer';
        } else {
            $where[]               = 'i.category_id = :category_id';
            $params['category_id'] = (int)$rawCat;
        }
    }

    // Filter: q (keyword search)
    if (isset($_GET['q']) && trim((string)$_GET['q']) !== '') {
        $keyword           = '%' . trim((string)$_GET['q']) . '%';
        $where[]           = '(i.item_name LIKE :q_name OR i.description LIKE :q_desc OR i.location LIKE :q_loc)';
        $params['q_name']  = $keyword;
        $params['q_desc']  = $keyword;
        $params['q_loc']   = $keyword;
    }

    if (!empty($errors)) {
        send_error('Validation failed', 422, $errors);
    }

    // Pagination: page & limit
    $page  = isset($_GET['page']) && ctype_digit((string)$_GET['page']) && (int)$_GET['page'] > 0
        ? (int)$_GET['page']
        : 1;
    $limit = isset($_GET['limit']) && ctype_digit((string)$_GET['limit']) && (int)$_GET['limit'] > 0
        ? min((int)$_GET['limit'], 100)
        : 20;
    $offset = ($page - 1) * $limit;

    $whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

    // Total count for pagination metadata
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM items i {$whereSql}");
    $countStmt->execute($params);
    $totalRecords = (int)$countStmt->fetchColumn();
    $totalPages   = max(1, (int)ceil($totalRecords / $limit));

    $sql = "SELECT i.*, c.category_name, u.full_name AS reporter_name, u.school_id AS reporter_school_id
            FROM items i
            INNER JOIN categories c ON c.category_id = i.category_id
            INNER JOIN users u ON u.user_id = i.user_id
            {$whereSql}
            ORDER BY i.created_at DESC, i.item_id DESC
            LIMIT :limit OFFSET :offset";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $val) {
        $stmt->bindValue(':' . $key, $val);
    }
    $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $stmt->execute();

    $items = array_map('format_item_row', $stmt->fetchAll());

    send_json([
        'items'      => $items,
        'pagination' => [
            'page'          => $page,
            'limit'         => $limit,
            'total_records' => $totalRecords,
            'total_pages'   => $totalPages,
        ]
    ], 200);
}

/**
 * GET /api/items/{id}
 * Retrieves full details of a single item report.
 */
function handle_get_item(PDO $pdo, int $itemId): void
{
    $user = require_auth($pdo);
    $item = fetch_item_by_id($pdo, $itemId);

    if ($item === null) {
        send_error('Item report not found', 404);
    }

    $isOwner = ($item['user_id'] === $user['user_id']);
    $isAdmin = ($user['role'] === 'admin');

    if ($item['verification_status'] === 'pending' && !$isOwner && !$isAdmin) {
        send_error('Forbidden. This lost-item report is pending admin verification.', 403);
    }

    send_json($item, 200);
}

/**
 * PATCH /api/items/{id}
 * Partially updates item details or status (report owner or administrator).
 * - verification_status and user_id cannot be directly edited here.
 * - If a student owner edits a verified lost-item report, verification_status returns to "pending".
 */
function handle_update_item(PDO $pdo, int $itemId): void
{
    $user = require_auth($pdo);
    $item = fetch_item_by_id($pdo, $itemId);

    if ($item === null) {
        send_error('Item report not found', 404);
    }

    $isOwner = ($item['user_id'] === $user['user_id']);
    $isAdmin = ($user['role'] === 'admin');

    if (!$isOwner && !$isAdmin) {
        send_error('Forbidden. You can only update your own item reports.', 403);
    }

    $body   = read_json_body(true);
    $errors = [];

    if (array_key_exists('verification_status', $body)) {
        $errors['verification_status'] = 'Verification status cannot be modified here; use PATCH /api/items/{id}/verify';
    }
    if (array_key_exists('user_id', $body)) {
        $errors['user_id'] = 'Reporter (user_id) cannot be modified';
    }

    $updates = [];
    $params  = ['item_id' => $itemId];

    if (array_key_exists('item_name', $body)) {
        $val = trim((string)$body['item_name']);
        if ($val === '') {
            $errors['item_name'] = 'Item name cannot be empty';
        } elseif (mb_strlen($val) > 150) {
            $errors['item_name'] = 'Item name must not exceed 150 characters';
        } else {
            $updates[]           = 'item_name = :item_name';
            $params['item_name'] = $val;
        }
    }

    if (array_key_exists('description', $body)) {
        $val = trim((string)$body['description']);
        if ($val === '') {
            $errors['description'] = 'Description cannot be empty';
        } else {
            $updates[]             = 'description = :description';
            $params['description'] = $val;
        }
    }

    if (array_key_exists('location', $body)) {
        $val = trim((string)$body['location']);
        if ($val === '') {
            $errors['location'] = 'Location cannot be empty';
        } elseif (mb_strlen($val) > 200) {
            $errors['location'] = 'Location must not exceed 200 characters';
        } else {
            $updates[]          = 'location = :location';
            $params['location'] = $val;
        }
    }

    if (array_key_exists('date_reported', $body)) {
        $val = trim((string)$body['date_reported']);
        if (!is_valid_date($val)) {
            $errors['date_reported'] = 'Date reported must be a valid date in YYYY-MM-DD format';
        } else {
            $updates[]               = 'date_reported = :date_reported';
            $params['date_reported'] = $val;
        }
    }

    if (array_key_exists('contact_info', $body)) {
        $val = trim((string)$body['contact_info']);
        if ($val === '') {
            $errors['contact_info'] = 'Contact information cannot be empty';
        } elseif (mb_strlen($val) > 150) {
            $errors['contact_info'] = 'Contact information must not exceed 150 characters';
        } else {
            $updates[]              = 'contact_info = :contact_info';
            $params['contact_info'] = $val;
        }
    }

    $newType = $item['item_type'];
    if (array_key_exists('item_type', $body)) {
        $val = strtolower(trim((string)$body['item_type']));
        if (!in_array($val, ['lost', 'found'], true)) {
            $errors['item_type'] = 'Item type must be either "lost" or "found"';
        } else {
            $newType               = $val;
            $updates[]             = 'item_type = :item_type';
            $params['item_type']   = $val;
        }
    }

    if (array_key_exists('status', $body)) {
        $val = strtolower(trim((string)$body['status']));
        if (!in_array($val, ['open', 'claimed', 'returned'], true)) {
            $errors['status'] = 'Status must be "open", "claimed", or "returned"';
        } else {
            $updates[]        = 'status = :status';
            $params['status'] = $val;
        }
    }

    if (array_key_exists('category_id', $body)) {
        $rawCat = $body['category_id'];
        if (!is_int($rawCat) && !(is_string($rawCat) && ctype_digit($rawCat))) {
            $errors['category_id'] = 'Category ID must be a positive integer';
        } else {
            $catId = (int)$rawCat;
            if (!category_exists($pdo, $catId)) {
                $errors['category_id'] = 'Selected category does not exist';
            } else {
                $updates[]             = 'category_id = :category_id';
                $params['category_id'] = $catId;
            }
        }
    }

    if (!empty($errors)) {
        send_error('Validation failed', 422, $errors);
    }

    if (empty($updates)) {
        send_error('Validation failed', 422, [
            'body' => 'Provide at least one updatable field (item_name, description, location, date_reported, contact_info, item_type, status, category_id)'
        ]);
    }

    // Re-verification rule (Section 6.5):
    // Found items are always verified; if a student owner edits a lost-item report, reset to pending.
    if ($newType === 'found') {
        $updates[]                     = 'verification_status = :verification_status';
        $params['verification_status'] = 'verified';
    } elseif (!$isAdmin && $newType === 'lost') {
        $updates[]                     = 'verification_status = :verification_status';
        $params['verification_status'] = 'pending';
    }

    $sql  = 'UPDATE items SET ' . implode(', ', $updates) . ' WHERE item_id = :item_id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $updatedItem = fetch_item_by_id($pdo, $itemId);

    send_json([
        'message'             => 'Item report updated successfully',
        'item_id'             => $itemId,
        'verification_status' => $updatedItem['verification_status'],
        'item'                => $updatedItem,
    ], 200);
}

/**
 * PATCH /api/items/{id}/verify
 * Marks a pending lost-item report as verified (administrator only).
 */
function handle_verify_item(PDO $pdo, int $itemId): void
{
    $user = require_auth($pdo);
    require_admin($user);
    read_json_body(false);

    $item = fetch_item_by_id($pdo, $itemId);
    if ($item === null) {
        send_error('Item report not found', 404);
    }

    if ($item['item_type'] === 'found') {
        send_error('Validation failed', 422, [
            'item_type' => 'Found-item reports are automatically verified and cannot be manually verified'
        ]);
    }

    if ($item['verification_status'] === 'verified') {
        send_error('Validation failed', 422, [
            'verification_status' => 'Item report is already verified'
        ]);
    }

    $stmt = $pdo->prepare(
        'UPDATE items SET verification_status = "verified" WHERE item_id = :id'
    );
    $stmt->execute(['id' => $itemId]);

    send_json([
        'message'             => 'Item report verified',
        'item_id'             => $itemId,
        'verification_status' => 'verified',
    ], 200);
}

/**
 * DELETE /api/items/{id}
 * Deletes an item report (report owner or administrator).
 */
function handle_delete_item(PDO $pdo, int $itemId): void
{
    $user = require_auth($pdo);
    $item = fetch_item_by_id($pdo, $itemId);

    if ($item === null) {
        send_error('Item report not found', 404);
    }

    $isOwner = ($item['user_id'] === $user['user_id']);
    $isAdmin = ($user['role'] === 'admin');

    if (!$isOwner && !$isAdmin) {
        send_error('Forbidden. You can only delete your own item reports.', 403);
    }

    $stmt = $pdo->prepare('DELETE FROM items WHERE item_id = :id');
    $stmt->execute(['id' => $itemId]);

    send_json([
        'message' => 'Item report deleted'
    ], 200);
}

/**
 * GET /api/dashboard/summary
 * Retrieves aggregated counts per type, status, pending verifications, and recent reports (admin only).
 */
function handle_dashboard_summary(PDO $pdo): void
{
    $user = require_auth($pdo);
    require_admin($user);

    $countsStmt = $pdo->query(
        'SELECT
            COUNT(*) AS total,
            COALESCE(SUM(item_type = "lost"), 0) AS lost,
            COALESCE(SUM(item_type = "found"), 0) AS found,
            COALESCE(SUM(status = "open"), 0) AS open_count,
            COALESCE(SUM(status = "claimed"), 0) AS claimed,
            COALESCE(SUM(status = "returned"), 0) AS returned,
            COALESCE(SUM(verification_status = "pending"), 0) AS pending
         FROM items'
    );
    $counts = $countsStmt->fetch();

    $recentStmt = $pdo->query(
        'SELECT i.*, c.category_name, u.full_name AS reporter_name, u.school_id AS reporter_school_id
         FROM items i
         INNER JOIN categories c ON c.category_id = i.category_id
         INNER JOIN users u ON u.user_id = i.user_id
         ORDER BY i.created_at DESC, i.item_id DESC
         LIMIT 5'
    );
    $recentItems = array_map('format_item_row', $recentStmt->fetchAll());

    send_json([
        'total'        => (int)($counts['total'] ?? 0),
        'lost'         => (int)($counts['lost'] ?? 0),
        'found'        => (int)($counts['found'] ?? 0),
        'open'         => (int)($counts['open_count'] ?? 0),
        'claimed'      => (int)($counts['claimed'] ?? 0),
        'returned'     => (int)($counts['returned'] ?? 0),
        'pending'      => (int)($counts['pending'] ?? 0),
        'recent_items' => $recentItems,
    ], 200);
}
