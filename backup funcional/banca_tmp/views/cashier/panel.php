<?php require_once __DIR__.'/../../app/auth.php'; require_role(ROLE_CASHIER); ?>
<div class="card">
  <h2>Panel de Cajero</h2>
  <p>
    <a class="btn" href="/index.php?p=cashier_create">Crear cuenta</a>
    <a class="btn" href="/index.php?p=cashier_deposit">Depósito</a>
    <a class="btn" href="/index.php?p=cashier_withdraw">Retiro</a>
    <a class="btn" href="/index.php?p=logout">Salir</a>
  </p>
</div>
