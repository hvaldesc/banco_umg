<?php
// views/partials/header.php
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Banco UMG</title>
  <link rel="stylesheet" href="/assets/styles.css">
</head>
<body>
<header class="header">
  <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/5/50/UMG_logo.png/120px-UMG_logo.png" alt="logo">
  <h1>Banco UMG</h1>
  <nav class="nav">
    <a href="/index.html">Inicio</a>
    <a href="/app.php?p=login_admin">Admin</a>
    <a href="/app.php?p=login_cashier">Cajero</a>
    <a href="/app.php?p=login_user">Usuario</a>
    <a href="/app.php?p=register_user">Registro</a>
  </nav>
</header>
<div class="container">
<?php if ($f = flash_get()): ?>
  <div class="alert <?php echo $f['type'] === 'ok' ? 'ok':'err'; ?>"><?php echo e($f['msg']); ?></div>
<?php endif; ?>
