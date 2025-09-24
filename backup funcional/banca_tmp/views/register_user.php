<?php require_once __DIR__.'/../app/csrf.php'; csrf_check(); ?>
<div class="card">
  <h2>Registro de nuevo usuario</h2>
  <form method="post" action="/index.php?p=do_register_user">
    <?php echo csrf_field(); ?>
    <label>No. Cuenta Bancaria</label>
    <input type="text" name="account_no" required>
    <label>Correo Electrónico</label>
    <input type="email" name="email" required>
    <label>DPI</label>
    <input type="text" name="dpi" required>
    <label>Contraseña</label>
    <input type="password" name="password" required>
    <label>Confirmación de Contraseña</label>
    <input type="password" name="password2" required>
    <button type="submit">Crear usuario</button>
  </form>
</div>
