<?php
// Shared session, form and database helpers. Keep this file before any HTML output.
if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    $cookieOptions = session_get_cookie_params();
    $cookieOptions['secure'] = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    $cookieOptions['httponly'] = true;
    $cookieOptions['samesite'] = 'Lax';
    session_set_cookie_params($cookieOptions);
    session_start();
}

function h($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function input(array $values, string $key, string $default = ''): string
{
    if (!isset($values[$key]) || !is_scalar($values[$key])) {
        return $default;
    }
    return trim((string) $values[$key]);
}

function redirect(string $url): void
{
    $status = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' ? 303 : 302;
    header('Location: ' . $url, true, $status);
    exit;
}

function require_login(): void
{
    if (empty($_SESSION['email']) || !is_string($_SESSION['email'])) {
        redirect('login.php');
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): void
{
    echo '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $submitted = input($_POST, 'csrf_token');
    return $submitted !== ''
        && isset($_SESSION['csrf_token'])
        && is_string($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $submitted);
}

function set_flash(string $message, string $type = 'success'): void
{
    $types = ['success', 'error', 'info', 'warning'];
    $_SESSION['flash'] = [
        'message' => $message,
        'type' => in_array($type, $types, true) ? $type : 'info',
    ];
}

function take_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return is_array($flash) && isset($flash['message'], $flash['type']) ? $flash : null;
}

function db(): mysqli
{
    static $connection = null;
    if ($connection instanceof mysqli) {
        return $connection;
    }

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    // Reuse the database settings from your original project.
    require __DIR__ . '/../connection.php';
    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new RuntimeException('The database connection could not be created.');
    }
    $conn->set_charset('utf8mb4');
    $connection = $conn;
    return $connection;
}

// Only retain catalogue parameters; never accept an arbitrary redirect URL.
function catalogue_return_url(): string
{
    $query = input($_POST, 'return_query');
    if ($query === '' || strlen($query) > 4096) {
        return 'index.php';
    }

    parse_str($query, $submitted);
    $allowed = ['search', 'search_by', 'category', 'available', 'availability', 'sort', 'view', 'page'];
    $parameters = [];
    foreach ($allowed as $key) {
        $value = input($submitted, $key);
        if ($value !== '' && strlen($value) <= 300) {
            $parameters[$key] = $value;
        }
    }
    if (isset($parameters['page'])) {
        $parameters['page'] = max(1, (int) $parameters['page']);
    }
    return 'index.php' . ($parameters ? '?' . http_build_query($parameters) : '');
}
