<?php require_once __DIR__.'/../../app/auth.php'; require_role(ROLE_USER); require_once __DIR__.'/../../app/csrf.php'; csrf_check(); require_once __DIR__.'/../../app/db.php'; ?>
<div class="card">
  <h2>Transferir a cuenta de tercero</h2>
  <form method="post" action="/index.php?p=do_user_transfer">
    <?php echo csrf_field(); ?>
    <label>Cuenta de tercero</label>
    <select name="third_id" required>
      <option value="">Seleccione...</option>
      <?php
        $st = db()->prepare("SELECT id, alias, target_account_no FROM third_party_accounts WHERE user_id = ? ORDER BY alias");
        $st->execute([$_SESSION['uid']]);
        foreach ($st as $r) {
          echo '<option value="'.(int)$r['id'].'">'.e($r['alias']).' — '.e($r['target_account_no']).'</option>';
        }
      ?>
    </select>
    <label>Monto a transferir</label>
    <input name="amount" type="number" step="0.01" min="0.01" required>
    <button>Transferir</button>
  </form>
</div>
