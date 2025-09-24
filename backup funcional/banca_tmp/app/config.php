<?php
// app/config.php
// Ajusta estos valores a tu entorno
define('DB_HOST', 'localhost');
define('DB_NAME', 'banca_en_linea');
define('DB_USER', 'root');
define('DB_PASS', '');

// Opciones de PDO seguras
$PDO_OPTIONS = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

// Roles
const ROLE_ADMIN = 'admin';
const ROLE_CASHIER = 'cashier';
const ROLE_USER = 'user';

// Inicia sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
