<?php

$config = require __DIR__ . '/config.php';

$dsn = "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4";

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO(
        $dsn,
        $config['db_user'],
        $config['db_pass'],
        $options
    );
} catch (PDOException $e) {
    error_log('Erro de conexão com o banco: '.$e->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados.');
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
        'path' => '/',
    ]);

    session_start();
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function logged() {
    return !empty($_SESSION['user']);
}

function admin() {
    return logged() && $_SESSION['user']['role'] === 'admin';
}

function require_login() {
    if (!logged()) {
        header('Location: login.php');
        exit;
    }
}

function csrf_field() {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    echo '<input type="hidden" name="csrf" value="'.h($_SESSION['csrf']).'">';
}

function check_csrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Sessão expirada. Volte e tente novamente.');
    }
}
