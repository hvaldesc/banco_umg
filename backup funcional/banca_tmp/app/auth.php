<?php
// app/auth.php
require_once __DIR__.'/db.php';

function login(string $username, string $password, string $role): bool {
    $sql = "SELECT id, email, password_hash, role, blocked FROM users WHERE email = ? AND role = ? LIMIT 1";
    $stmt = db()->prepare($sql);
    $stmt->execute([$username, $role]);
    $user = $stmt->fetch();
    if (!$user) return false;
    if ($user['blocked']) return false;
    if (password_verify($password, $user['password_hash'])) {
        $_SESSION['uid'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['email'] = $user['email'];
        session_regenerate_id(true);
        return true;
    }
    return false;
}

function redirect_login_for_role(string $role): void {
    $map = [
        'admin' => 'login_admin',
        'cashier' => 'login_cashier',
        'user' => 'login_user',
    ];
    $p = $map[$role] ?? 'home';
    header('Location: /index.php?p='.$p);
    exit;
}

function require_role(string $role): void {
    if (($_SESSION['role'] ?? '') !== $role) {
        redirect_login_for_role($role);
    }
}

function require_login(): void {
    if (!isset($_SESSION['uid'])) {
        header('Location: /index.php?p=home');
        exit;
    }
}

function logout(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}
?>
