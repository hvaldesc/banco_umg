<?php
require_once __DIR__.'/../app/config.php';
require_once __DIR__.'/../app/helpers.php';
require_once __DIR__.'/../app/db.php';
require_once __DIR__.'/../app/auth.php';
require_once __DIR__.'/../app/csrf.php';

$p = $_GET['p'] ?? 'login_user';

function render($view) {
  include __DIR__.'/../views/partials/header.php';
  include __DIR__.'/../views/'.$view;
  include __DIR__.'/../views/partials/footer.php';
}

switch ($p) {
  case 'login_admin': render('admin/login.php'); break;
  case 'login_cashier': render('cashier/login.php'); break;
  case 'login_user': render('user/login.php'); break;
  case 'register_user': render('register_user.php'); break;
  case 'admin_panel': render('admin/panel.php'); break;
  case 'admin_cashiers': render('admin/cashiers.php'); break;
  case 'admin_monitor': render('admin/monitor.php'); break;
  case 'cashier_panel': render('cashier/panel.php'); break;
  case 'cashier_create': render('cashier/create.php'); break;
  case 'cashier_deposit': render('cashier/deposit.php'); break;
  case 'cashier_withdraw': render('cashier/withdraw.php'); break;
  case 'user_panel': render('user/panel.php'); break;
  case 'user_third': render('user/third.php'); break;
  case 'user_transfer': render('user/transfer.php'); break;
  case 'user_statement': render('user/statement.php'); break;

  case 'do_login':
    csrf_check();
    $email = $_POST['email'] ?? '';
    $pass  = $_POST['password'] ?? '';
    $role  = $_POST['role'] ?? '';
    if (login($email, $pass, $role)) {
        if ($role==='admin') header('Location: /app.php?p=admin_panel');
        elseif ($role==='cashier') header('Location: /app.php?p=cashier_panel');
        else header('Location: /app.php?p=user_panel');
        exit;
    }
    flash_set('err','Credenciales inválidas o usuario bloqueado.');
    header('Location: /app.php?p=login_'.$role);
    break;

  case 'logout':
    logout();
    header('Location: /index.html');
    break;

  case 'do_register_user':
    csrf_check();
    $acc = trim($_POST['account_no'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $dpi = trim($_POST['dpi'] ?? '');
    $p1 = $_POST['password'] ?? '';
    $p2 = $_POST['password2'] ?? '';
    if ($p1 !== $p2) { flash_set('err','Las contraseñas no coinciden'); header('Location:/app.php?p=register_user'); break; }
    try{
      $stmt = db()->prepare("CALL sp_register_user(?,?,?,?)");
      $stmt->execute([$acc,$email,$dpi,password_hash($p1, PASSWORD_BCRYPT)]);
      flash_set('ok','Usuario creado. Ahora puede iniciar sesión.');
    } catch (Exception $e) {
      flash_set('err','No se pudo registrar: '.$e->getMessage());
    }
    header('Location:/app.php?p=register_user');
    break;

  case 'admin_add_cashier':
    require_role(ROLE_ADMIN);
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $p1 = $_POST['password'] ?? '';
    $p2 = $_POST['password2'] ?? '';
    if ($p1 !== $p2) { flash_set('err','Las contraseñas no coinciden'); header('Location:/app.php?p=admin_cashiers'); break; }
    $stmt = db()->prepare("INSERT INTO users(full_name,email,password_hash,role,blocked) VALUES(?,?,?,?,0)");
    $stmt->execute([$name,$email,password_hash($p1,PASSWORD_BCRYPT),'cashier']);
    flash_set('ok','Cajero creado');
    header('Location:/app.php?p=admin_cashiers');
    break;

  case 'admin_toggle_cashier':
    require_role(ROLE_ADMIN);
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    $u = db()->prepare("SELECT blocked FROM users WHERE id=? AND role='cashier'");
    $u->execute([$id]);
    $cur = $u->fetch();
    if ($cur){
      $new = $cur['blocked'] ? 0 : 1;
      $stmt = db()->prepare("UPDATE users SET blocked=? WHERE id=?");
      $stmt->execute([$new,$id]);
      flash_set('ok','Estado actualizado');
    }
    header('Location:/app.php?p=admin_cashiers');
    break;

  case 'do_cashier_create':
    require_role(ROLE_CASHIER);
    csrf_check();
    $name = trim($_POST['name'] ?? '');
    $account_no = trim($_POST['account_no'] ?? '');
    $dpi = trim($_POST['dpi'] ?? '');
    $initial = (float)($_POST['initial'] ?? 0);
    try{
      $st = db()->prepare("CALL sp_create_account(?,?,?,?)");
      $st->execute([$name,$account_no,$dpi,$initial]);
      flash_set('ok','Cuenta creada');
    } catch(Exception $e){ flash_set('err','Error: '.$e->getMessage()); }
    header('Location:/app.php?p=cashier_panel'); break;

  case 'do_cashier_deposit':
    require_role(ROLE_CASHIER);
    csrf_check();
    $account_no = trim($_POST['account_no'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    try{
      $st = db()->prepare("CALL sp_deposit(?,?)");
      $st->execute([$account_no,$amount]);
      flash_set('ok','Depósito realizado');
    } catch(Exception $e){ flash_set('err','Error: '.$e->getMessage()); }
    header('Location:/app.php?p=cashier_deposit'); break;

  case 'do_cashier_withdraw':
    require_role(ROLE_CASHIER);
    csrf_check();
    $account_no = trim($_POST['account_no'] ?? '');
    $amount = (float)($_POST['amount'] ?? 0);
    try{
      $st = db()->prepare("CALL sp_withdraw(?,?)");
      $st->execute([$account_no,$amount]);
      flash_set('ok','Retiro realizado');
    } catch(Exception $e){ flash_set('err','Error: '.$e->getMessage()); }
    header('Location:/app.php?p=cashier_withdraw'); break;

  case 'do_user_add_third':
    require_role(ROLE_USER);
    csrf_check();
    $account_no = trim($_POST['account_no'] ?? '');
    $max_amount = (float)($_POST['max_amount'] ?? 0);
    $max_tx_day = (int)($_POST['max_tx_day'] ?? 0);
    $alias = trim($_POST['alias'] ?? '');
    try{
      $st = db()->prepare("CALL sp_add_third(?,?,?,?,?)");
      $st->execute([$_SESSION['uid'],$account_no,$alias,$max_amount,$max_tx_day]);
      flash_set('ok','Tercero agregado');
    } catch(Exception $e){ flash_set('err','Error: '.$e->getMessage()); }
    header('Location:/app.php?p=user_third'); break;

  case 'do_user_transfer':
    require_role(ROLE_USER);
    csrf_check();
    $third_id = (int)($_POST['third_id'] ?? 0);
    $amount = (float)($_POST['amount'] ?? 0);
    try{
      $st = db()->prepare("CALL sp_transfer(?,?,?)");
      $st->execute([$_SESSION['uid'],$third_id,$amount]);
      flash_set('ok','Transferencia realizada');
    } catch(Exception $e){ flash_set('err','Error: '.$e->getMessage()); }
    header('Location:/app.php?p=user_transfer'); break;

  default: http_response_code(404); echo "No encontrado"; break;
}
