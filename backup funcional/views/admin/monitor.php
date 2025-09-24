<?php require_once __DIR__.'/../../app/auth.php'; require_role(ROLE_ADMIN); require_once __DIR__.'/../../app/db.php'; ?>
<div class="card">
  <h2>Monitor (hoy)</h2>
  <?php
    $today = date('Y-m-d');
    $q = db()->prepare("CALL sp_admin_stats(?)");
    $q->execute([$today]);
    $stats = $q->fetch();
    $q->closeCursor();
    $q2 = db()->prepare("CALL sp_admin_sums(?)");
    $q2->execute([$today]);
    $sums = $q2->fetch();
    $q2->closeCursor();
    $dep = (float)($sums['total_deposits'] ?? 0);
    $wit = (float)($sums['total_withdrawals'] ?? 0);
    $max = max(1.0, $dep, $wit);
    $dep_w = (int)round(($dep/$max)*100);
    $wit_w = (int)round(($wit/$max)*100);
  ?>
  <div class="row">
    <div class="card">
      <p>Cuentas creadas hoy: <strong><?php echo (int)($stats['accounts_today'] ?? 0); ?></strong></p>
      <p>Clientes registrados hoy: <strong><?php echo (int)($stats['users_today'] ?? 0); ?></strong></p>
      <p>Transacciones hoy: <strong><?php echo (int)($stats['tx_today'] ?? 0); ?></strong></p>
      <p>Depósitos: <strong><?php echo (int)($stats['deposits_today'] ?? 0); ?></strong></p>
      <p>Retiros: <strong><?php echo (int)($stats['withdrawals_today'] ?? 0); ?></strong></p>
    </div>
    <div class="card">
      <h3>Depósitos vs Retiros (Q)</h3>
      <p>Depósitos Q<?php echo number_format($dep,2); ?></p>
      <div class="bar" style="width: <?php echo $dep_w; ?>%"></div>
      <p>Retiros Q<?php echo number_format($wit,2); ?></p>
      <div class="bar" style="width: <?php echo $wit_w; ?>%"></div>
      <p class="small">Gráfica generada solo con CSS (sin JS)</p>
    </div>
  </div>
</div>
