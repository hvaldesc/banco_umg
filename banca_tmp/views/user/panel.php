<?php require_once __DIR__.'/../../app/auth.php'; require_role(ROLE_USER); ?>
<div class="card">
  <h2>Panel de Usuario</h2>
  <p>
    <a class="btn" href="/index.php?p=user_third">Cuentas de terceros</a>
    <a class="btn" href="/index.php?p=user_transfer">Transferir</a>
    <a class="btn" href="/index.php?p=user_statement">Estado de cuenta</a>
    <a class="btn" href="/index.php?p=logout">Salir</a>
  </p>
</div>
