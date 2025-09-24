<?php require_once __DIR__.'/../../app/auth.php'; require_role(ROLE_ADMIN); require_once __DIR__.'/../../app/db.php'; ?>
<div class="card">
  <h2>Gestión de usuarios de cajero</h2>
  <form method="post" action="/index.php?p=admin_add_cashier">
    <h3>Agregar cajero</h3>
    <?php require_once __DIR__.'/../../app/csrf.php'; echo csrf_field(); ?>
    <label>Nombre Completo</label><input name="name" required>
    <label>Usuario (correo)</label><input type="email" name="email" required>
    <label>Clave</label><input type="password" name="password" required>
    <label>Confirmación de clave</label><input type="password" name="password2" required>
    <button type="submit">Crear</button>
  </form>
</div>
<div class="card">
  <h3>Listado de cajeros</h3>
  <table class="table">
    <tr><th>ID</th><th>Nombre</th><th>Email</th><th>Estado</th><th>Acciones</th></tr>
    <?php
      $rs = db()->query("SELECT id, full_name, email, blocked FROM users WHERE role='cashier' ORDER BY id DESC");
      foreach ($rs as $row): ?>
      <tr>
        <td><?php echo (int)$row['id']; ?></td>
        <td><?php echo e($row['full_name']); ?></td>
        <td><?php echo e($row['email']); ?></td>
        <td><?php echo $row['blocked'] ? 'Bloqueado' : 'Activo'; ?></td>
        <td>
          <form method="post" action="/index.php?p=admin_toggle_cashier" style="display:inline">
            <?php require __DIR__.'/../../app/csrf.php'; echo csrf_field(); ?>
            <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
            <button type="submit"><?php echo $row['blocked'] ? 'Desbloquear':'Bloquear'; ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
