<?php
/**
 * includes/auth.php
 * Sessions, login/logout, role-based access control, and security helpers
 * (output escaping, CSRF protection, flash messages) shared by every page.
 */
require_once __DIR__ . '/db.php';

/* ------------------------------------------------------------------
 * BASE_URL: the app's web address, e.g. /~mpangilinan/teemudash/
 * Worked out automatically so the same code runs on the personal
 * account and on the teemudash group account without changes.
 * ------------------------------------------------------------------ */
$__appRoot = realpath(dirname(__DIR__));
$__pageDir = realpath(dirname($_SERVER['SCRIPT_FILENAME']));
$__depth   = ($__pageDir === $__appRoot)
           ? 0
           : substr_count(substr($__pageDir, strlen($__appRoot)), '/');
$__url = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
for ($i = 0; $i < $__depth; $i++) {
    $__url = dirname($__url);
}
define('BASE_URL', rtrim($__url, '/') . '/');

/* ------------------------------------------------------------------
 * Session: own cookie name and path so it never collides with other
 * students' PHP apps on the same Artemis server.
 * ------------------------------------------------------------------ */
if (session_status() === PHP_SESSION_NONE) {
    session_name('TEEMUDASH_SID');
    session_set_cookie_params([
        'path'     => BASE_URL,
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,      // JavaScript cannot read the cookie
        'samesite' => 'Lax',
    ]);
    session_start();
}

/** Where each user group lands after logging in. */
const ROLE_HOME = [
    'customer' => 'customer/index.php',
    'employee' => 'employee/index.php',
    'driver'   => 'driver/index.php',
];

/** Escape text before printing it into HTML (prevents XSS). */
function h(?string $s): string {
    return htmlspecialchars($s ?? '', ENT_QUOTES, 'UTF-8');
}

/** Send the browser to another page inside the app and stop. */
function redirect(string $path): never {
    header('Location: ' . BASE_URL . $path);
    exit;
}

/** The logged-in user's session info, or null if nobody is logged in. */
function current_user(): ?array {
    return $_SESSION['user'] ?? null;
}

/**
 * Check an email/password and log the user in.
 * The user's group is found by which table (Customer, RestaurantEmployee,
 * Driver) holds their UserID.
 */
function attempt_login(string $email, string $password): bool {
    $rows = db_select(
        "SELECT u.UserID, u.Name, u.Email, u.Password,
                c.CustomerID, d.DriverID, e.EmployeeID, e.RestaurantID
         FROM `User` u
         LEFT JOIN Customer c           ON c.UserID = u.UserID
         LEFT JOIN Driver d             ON d.UserID = u.UserID
         LEFT JOIN RestaurantEmployee e ON e.UserID = u.UserID
         WHERE u.Email = ?",
        [$email]
    );

    if (!$rows || !password_verify($password, $rows[0]['Password'] ?? '')) {
        return false;
    }
    $u = $rows[0];

    if ($u['CustomerID'])     { $role = 'customer'; }
    elseif ($u['EmployeeID']) { $role = 'employee'; }
    elseif ($u['DriverID'])   { $role = 'driver'; }
    else                      { return false; }   // user with no group

    // Upgrade the hash automatically if PHP's default gets stronger
    if (password_needs_rehash($u['Password'], PASSWORD_DEFAULT)) {
        db_execute("UPDATE `User` SET Password = ? WHERE UserID = ?",
                   [password_hash($password, PASSWORD_DEFAULT), $u['UserID']]);
    }

    session_regenerate_id(true);   // new session ID on login
    $_SESSION['user'] = [
        'user_id'       => (int)$u['UserID'],
        'name'          => $u['Name'],
        'email'         => $u['Email'],
        'role'          => $role,
        'customer_id'   => $u['CustomerID']   ? (int)$u['CustomerID']   : null,
        'employee_id'   => $u['EmployeeID']   ? (int)$u['EmployeeID']   : null,
        'restaurant_id' => $u['RestaurantID'] ? (int)$u['RestaurantID'] : null,
        'driver_id'     => $u['DriverID']     ? (int)$u['DriverID']     : null,
    ];
    return true;
}

/** Log out: clear the session and delete its cookie. */
function logout_user(): void {
    $_SESSION = [];
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], '', $p['secure'], $p['httponly']);
    session_destroy();
}

/** Pages that need any logged-in user call this first. */
function require_login(): array {
    $u = current_user();
    if (!$u) {
        redirect('index.php');
    }
    return $u;
}

/**
 * Pages for specific user groups call this first, e.g. require_role('employee').
 * Anyone else gets a 403 "Access denied" page.
 */
function require_role(string ...$roles): array {
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        $pageTitle = 'Access denied';
        require __DIR__ . '/header.php';
        echo '<section class="card narrow"><h1>Access denied</h1>'
           . '<p>This page is not available for your account type.</p>'
           . '<p><a class="btn" href="' . BASE_URL . ROLE_HOME[$u['role']] . '">Go to my home page</a></p>'
           . '</section>';
        require __DIR__ . '/footer.php';
        exit;
    }
    return $u;
}

/* ---------------- CSRF protection for every POST form ---------------- */
function csrf_token(): string {
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}
function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}
function csrf_check(): void {
    if (!hash_equals(csrf_token(), $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Your session expired. Please go back, refresh the page, and try again.');
    }
}

/* ------------- Flash messages (shown once on the next page) ------------- */
function flash(string $msg, string $type = 'success'): void {
    $_SESSION['flash'][] = ['msg' => $msg, 'type' => $type];
}
function get_flashes(): array {
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}
