<?php require_once __DIR__.'/../../app/csrf.php'; csrf_check(); ?>
<div class="card">
  <h2>Inicio de sesión — Administrador</h2>
  <form method="post" action="/index.php?p=do_login">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="role" value="admin">
    <label>Usuario (correo)</label>
    <input type="email" name="email" required>
    <label>Contraseña</label>
    <input type="password" name="password" required>
    <button type="submit">Ingresar</button>
  </form>
</div>
