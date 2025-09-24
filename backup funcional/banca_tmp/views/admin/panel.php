<?php require_once __DIR__.'/../../app/auth.php'; require_role(ROLE_ADMIN); ?>
<div class="card">
  <h2>Panel de Administrador</h2>
  <p><a class="btn" href="/index.php?p=admin_cashiers">Gestión de cajeros</a>
     <a class="btn" href="/index.php?p=admin_monitor">Monitor de transferencias</a>
     <a class="btn" href="/index.php?p=logout">Salir</a></p>
</div>
