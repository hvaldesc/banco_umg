<?php require_once __DIR__.'/../../app/auth.php'; require_role(ROLE_CASHIER); require_once __DIR__.'/../../app/csrf.php'; csrf_check(); ?>
<div class="card">
  <h2>Crear cuenta monetaria</h2>
  <form method="post" action="/index.php?p=do_cashier_create">
    <?php echo csrf_field(); ?>
    <label>Nombre de la cuenta</label><input name="name" required>
    <label>No. Cuenta</label><input name="account_no" required>
    <label>DPI</label><input name="dpi" required>
    <label>Monto inicial</label><input name="initial" type="number" step="0.01" min="0" required>
    <button>Crear</button>
  </form>
</div>
