<?php require_once __DIR__.'/../../app/auth.php'; require_role(ROLE_USER); require_once __DIR__.'/../../app/db.php'; ?>
<div class="card">
  <h2>Estado de cuenta</h2>
  <table class="table">
    <tr><th>Fecha</th><th>Tipo</th><th>Detalle</th><th>Monto (Q)</th></tr>
    <?php
      $st = db()->prepare("CALL sp_account_statement(?)");
      $st->execute([$_SESSION['uid']]);
      foreach ($st as $r): ?>
        <tr>
          <td><?php echo e($r['created_at']); ?></td>
          <td><?php echo e($r['type']); ?></td>
          <td><?php echo e($r['detail']); ?></td>
          <td><?php echo number_format($r['amount'],2); ?></td>
        </tr>
    <?php endforeach; $st->closeCursor(); ?>
  </table>
</div>
