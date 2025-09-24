<?php require_once __DIR__.'/../../app/auth.php'; require_role(ROLE_CASHIER); require_once __DIR__.'/../../app/csrf.php'; csrf_check(); ?>
<div class="card">
  <h2>Depósito</h2>
  <form method="post" action="/index.php?p=do_cashier_deposit">
    <?php echo csrf_field(); ?>
    <label>No. Cuenta</label><input name="account_no" required>
    <label>Cantidad a depositar</label><input name="amount" type="number" step="0.01" min="0.01" required>
    <button>Depositar</button>
  </form>
</div>
