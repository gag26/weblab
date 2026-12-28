<?php
// Shared helpers used by student, staff and API pages.

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Works from /, /admin, /student and /api, and also from XAMPP's /canteen folder.
function app_base()
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if (in_array(basename($dir), ['admin', 'student', 'api'], true)) {
        $dir = dirname($dir);
    }
    if ($dir === '/' || $dir === '\\' || $dir === '.' || $dir === '') {
        return '/';
    }
    return rtrim($dir, '/') . '/';
}

function url($path)
{
    return app_base() . ltrim($path, '/');
}

function redirect($path)
{
    header('Location: ' . $path);
    exit;
}

function is_logged_in()
{
    return isset($_SESSION['user_id']);
}

function current_role()
{
    return $_SESSION['role'] ?? '';
}

function require_login()
{
    if (!is_logged_in()) {
        redirect(url('login.php'));
    }
}

function require_role($role)
{
    require_login();
    if (current_role() !== $role) {
        redirect(url('index.php'));
    }
}

function redirect_by_role()
{
    if (current_role() === 'staff') {
        redirect(url('admin/index.php'));
    }
    redirect(url('index.php'));
}

function clean_name($name)
{
    return preg_replace('/\s+/', ' ', trim($name));
}

function names_match($a, $b)
{
    return strcasecmp(clean_name($a), clean_name($b)) === 0;
}

function valid_login_id($loginId)
{
    return (bool) preg_match('/^[A-Za-z0-9_-]{2,30}$/', $loginId);
}

function start_user_session($user)
{
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['name'] = $user['name'];
    $_SESSION['login_id'] = $user['login_id'];
    $_SESSION['role'] = $user['role'];
}

// CSRF token: one per session, sent with every form that changes data.
function csrf_token()
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify()
{
    $sent = $_POST['csrf_token'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($sent === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $sent)) {
        http_response_code(403);
        exit('Invalid CSRF token. Go back and try again.');
    }
}

function json_response($data, $code = 200)
{
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function set_flash($type, $message)
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash()
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function today_date()
{
    return date('Y-m-d');
}

function now_time()
{
    return date('H:i:s');
}

function require_api_role($role)
{
    if (!is_logged_in() || current_role() !== $role) {
        json_response(['ok' => false, 'error' => 'Not allowed.'], 401);
    }
}

// Staff can move an order forward, or cancel it before collection.
function allowed_status_change($from, $to)
{
    $map = [
        'Pending' => ['Preparing', 'Cancelled'],
        'Preparing' => ['Ready', 'Cancelled'],
        'Ready' => ['Collected', 'Cancelled'],
    ];
    return isset($map[$from]) && in_array($to, $map[$from], true);
}

function save_uploaded_image($file)
{
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Image upload failed.');
    }
    if ($file['size'] > MAX_IMAGE_SIZE) {
        throw new Exception('Image must be 2 MB or smaller.');
    }

    $info = getimagesize($file['tmp_name']);
    $allowed = [
        IMAGETYPE_JPEG => 'jpg',
        IMAGETYPE_PNG => 'png',
        IMAGETYPE_GIF => 'gif',
        IMAGETYPE_WEBP => 'webp',
    ];
    if ($info === false || !isset($allowed[$info[2]])) {
        throw new Exception('Only JPG, PNG, GIF or WEBP images are allowed.');
    }

    $name = 'item_' . bin2hex(random_bytes(8)) . '.' . $allowed[$info[2]];
    if (!move_uploaded_file($file['tmp_name'], UPLOAD_DIR . $name)) {
        throw new Exception('Could not save the image.');
    }
    return $name;
}
