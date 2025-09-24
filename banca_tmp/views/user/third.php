<?php require_once __DIR__.'/../../app/auth.php'; require_role(ROLE_USER); require_once __DIR__.'/../../app/csrf.php'; csrf_check(); require_once __DIR__.'/../../app/db.php'; ?>
<div class="card">
  <h2>Agregar cuenta de tercero</h2>
  <form method="post" action="/index.php?p=do_user_add_third">
    <?php echo csrf_field(); ?>
    <label>No. Cuenta</label><input name="account_no" required>
    <label>Monto máximo por transferencia</label><input name="max_amount" type="number" step="0.01" min="0.01" required>
    <label>Cantidad máxima de transacciones diarias</label><input name="max_tx_day" type="number" min="1" required>
    <label>Alias</label><input name="alias" required>
    <button>Guardar</button>
  </form>
</div>
<div class="card">
  <h3>Mis terceros</h3>
  <table class="table">
    <tr><th>Alias</th><th>Cuenta</th><th>Máx Q</th><th>Máx/día</th></tr>
    <?php
      $stmt = db()->prepare("SELECT t.alias, t.target_account_no, t.max_amount, t.max_tx_per_day FROM third_party_accounts t WHERE t.user_id = ? ORDER BY t.id DESC");
      $stmt->execute([$_SESSION['uid']]);
      foreach ($stmt as $r): ?>
      <tr>
        <td><?php echo e($r['alias']); ?></td>
        <td><?php echo e($r['target_account_no']); ?></td>
        <td><?php echo number_format($r['max_amount'],2); ?></td>
        <td><?php echo (int)$r['max_tx_per_day']; ?></td>
      </tr>
    <?php endforeach; ?>
  </table>
</div>
