<?php
// app/db.php
require_once __DIR__.'/config.php';

function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4';
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $GLOBALS['PDO_OPTIONS']);
    }
    return $pdo;
}
?>
