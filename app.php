<?php
// app.php (solo para validar/consultar/guardar)
declare(strict_types=1);
session_start();

/* Evitar cache del navegador (evita que persista lo último escrito) */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

/* ==== BD ==== */
/*const DB_HOST = '127.0.0.1';
const DB_NAME = 'banco_umg';
const DB_USER = 'root';
const DB_PASS = 'NancyValdes!1996';*/
/* ============ */
/*
const PASS_KEY = 'banca_umg';

function hash_pw(string $plain): string {
  // hash binario -> base64 (44 chars)
  return base64_encode(hash_hmac('sha256', $plain, PASS_KEY, true));
}
function verify_pw(string $plain, string $stored): bool {
  return hash_pw($plain) === $stored;
}

function pdo(): PDO {
  static $pdo;
  if ($pdo) return $pdo;
  $pdo = new PDO(
    'mysql:host='.DB_HOST.';dbname='.DB_NAME.';charset=utf8mb4',
    DB_USER, DB_PASS,
    [
      PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES => false,
    ]
  );
  return $pdo;
}*/

/* ==== BD (Railway) ==== */
const DB_HOST = 'interchange.proxy.rlwy.net';
const DB_PORT = 47470;                 // <- puerto va separado
const DB_NAME = 'banco_umg';
const DB_USER = 'root';                // (o el usuario que te dio Railway)
const DB_PASS = 'GsVHdcZDjEBJEKgVrNffKuYOZuXcLFwG';
/* ====================== */

const PASS_KEY = 'banca_umg';

function hash_pw(string $plain): string {
  // HMAC-SHA256 binario -> base64 (44 chars)
  return base64_encode(hash_hmac('sha256', $plain, PASS_KEY, true));
}
function verify_pw(string $plain, string $stored): bool {
  return hash_pw($plain) === $stored;
}

function pdo(): PDO {
  static $pdo;
  if ($pdo) return $pdo;

  $dsn = 'mysql:host='.DB_HOST.';port='.DB_PORT.';dbname='.DB_NAME.';charset=utf8mb4';

  $pdo = new PDO(
    $dsn,
    DB_USER,
    DB_PASS,
    [
      PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
      PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
      PDO::ATTR_EMULATE_PREPARES   => false,
      PDO::ATTR_TIMEOUT            => 10,           // opcional: timeout de conexión
    ]
  );
  return $pdo;
}


// Si no hay sesión con el rol pedido, devolvemos al modal del rol en index.html
function guard(string $rol): void {
  if (!isset($_SESSION['uid']) || ($_SESSION['rol'] ?? '') !== $rol) {
    header('Location: index.html#login-'.($rol==='admin'?'admin':($rol==='cajero'?'cajero':'usuario')));
    exit;
  }
}

$p = $_GET['p'] ?? 'home';

/* ===== Rutas ===== */
switch ($p) {
  /* --- LOGIN (procesa formulario del modal HTML) --- */
  case 'login_submit':
    $correo   = trim($_POST['correo']   ?? '');
    $password = $_POST['password']      ?? '';
    $rol      = $_POST['rol']           ?? 'usuario';

    if ($correo === '' || $password === '' || !in_array($rol, ['admin','cajero','usuario'], true)) {
      header('Location: index.html#login-'.($rol==='admin'?'admin':($rol==='cajero'?'cajero':'usuario'))); exit;
    }

    $st = pdo()->prepare('SELECT id,nombre,apellido,correo,password_hash,rol,estado
                          FROM usuarios WHERE correo=? AND rol=? LIMIT 1');
    $st->execute([$correo, $rol]);
    $u = $st->fetch();

    $ok = $u && $u['estado']==='V' && verify_pw($password, $u['password_hash']);

    if ($ok) {
      $_SESSION['uid']  = $u['id'];
      $_SESSION['rol']  = $u['rol'];
      $_SESSION['name'] = $u['nombre'].' '.$u['apellido'];
      // Entra al panel según rol
      header('Location: app.php?p=panel_'.($rol==='admin'?'admin':($rol==='cajero'?'cajero':'usuario'))); exit;
    } else {
      echo loginErrorPage($rol); exit;
    }

  /* --- PANELES (protegidos por sesión) --- */
  case 'panel_admin':   guard('admin');   echo panel('Panel de Administración','admin'); break;
  case 'panel_cajero':  guard('cajero');  echo panel('Panel de Cajero','cajero');       break;
  case 'panel_usuario': guard('usuario'); echo panel('Panel de Usuario','usuario');     break;

  /* --- Páginas de cajero --- */
  case 'cajero_apertura': guard('cajero'); echo page_cajero_apertura(); break;
  case 'cajero_deposito': guard('cajero'); echo page_cajero_deposito(); break;
  case 'cajero_retiro':   guard('cajero'); echo page_cajero_retiro();   break;
  case 'user_tercero_add': guard('usuario'); echo page_user_tercero_add(); break;
  case 'user_transfer':    guard('usuario'); echo page_user_transfer();    break;
  case 'user_estado':      guard('usuario'); echo page_user_estado();      break;
  case 'admin_cajeros':   guard('admin'); echo page_admin_cajeros();   break;
  case 'admin_monitor':   guard('admin'); echo page_admin_monitor();   break;
  /* --- LOGOUT --- */
  case 'logout':
    session_unset(); session_destroy();
    header('Location: index.html'); exit;

  /* --- REGISTRO (vista y submit) --- */
  case 'register_user':
    echo registerPage(); break;

  case 'register_submit':
    $nombre   = trim($_POST['nombre']   ?? '');
    $apellido = trim($_POST['apellido'] ?? '');
    $correo   = trim($_POST['correo']   ?? '');
    $dpi      = trim($_POST['dpi']      ?? '');
    $cuenta   = trim($_POST['cuenta']   ?? '');
    $pass1    = $_POST['password']      ?? '';
    $pass2    = $_POST['password2']     ?? '';

    if ($nombre==='' || $apellido==='' || $correo==='' || $dpi==='' || $cuenta==='' || $pass1==='' || $pass2==='') {
      echo registerResult('Todos los campos son obligatorios.', false); exit;
    }
    if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
      echo registerResult('Correo inválido.', false); exit;
    }
    if ($pass1 !== $pass2) {
      echo registerResult('Las contraseñas no coinciden.', false); exit;
    }

    // revisa que no exista correo para que no hayan duplicados
    $st = pdo()->prepare('SELECT 1 FROM usuarios WHERE correo=? LIMIT 1');
    $st->execute([$correo]);
    if ($st->fetch()) { echo registerResult('Ya existe un usuario con ese correo.', false); exit; }

    // === VALIDAR CUENTA + DPI CON SP ===
    $st = pdo()->prepare("CALL sp_validar_cuenta_dpi(?, ?, @ok, @msg, @cid)");
    $st->execute([$cuenta, $dpi]);
    $st->closeCursor(); // necesario para poder hacer otro query luego
    $chk = pdo()->query("SELECT @ok AS ok, @msg AS msg, @cid AS cuenta_id")->fetch();

    if ((int)$chk['ok'] !== 1) {
      echo registerResult($chk['msg'] ?: 'Validación de cuenta/DPI fallida.', false);
      exit;
    }

    $cuentaId = (int)$chk['cuenta_id']; // usarlo en el INSERT
    $hash = hash_pw($pass1);

    $ins  = pdo()->prepare('INSERT INTO usuarios
      (nombre,apellido,correo,password_hash,rol,estado,cuenta_id)
      VALUES (?,?,?,?, "usuario","V", ?)');
    $ins->execute([$nombre,$apellido,$correo,$hash,$cuentaId]);

    echo registerResult('Usuario registrado con éxito. Ya puedes iniciar sesión.', true); exit;

  case 'login_admin':
  case 'login_cashier':
  case 'login_user':
    $rol = $p==='login_admin' ? 'admin' : ($p==='login_cashier' ? 'cajero' : 'usuario');
    echo loginStandalone($rol); break;

  default:
    header('Location: index.html'); exit;
}

/* ====== Vistas con estilo :) ====== */
function layout(string $title, string $body): string {
  return '<!doctype html><html lang="es"><head><meta charset="utf-8"/><meta name="viewport" content="width=device-width,initial-scale=1"/><title>'.$title.'</title><link rel="stylesheet" href="assets/css/style.css">
  <style>
    .page-center{min-height:calc(100vh - 120px);display:grid;place-items:center;padding:16px}
    .modal-card{width:min(520px,92vw);background:#0f172a;color:#e2e8f0;border-radius:16px;padding:24px;box-shadow:0 10px 30px rgba(0,0,0,.35);position:relative;border:1px solid rgba(255,255,255,.06)}
    .modal-card h3{margin:0 0 10px}
    .subtitle{margin:-6px 0 12px;color:#9aa7b6;font-size:.95rem}
    .field{margin-top:12px}
    .field label{display:block;font-size:.9rem;margin-bottom:6px}
    .field input{width:100%;padding:10px 12px;border-radius:10px;border:1px solid #334155;background:#0b1220;color:#e2e8f0}
    .actions{margin-top:16px;display:flex;gap:10px;justify-content:flex-end}
    .btn{padding:10px 14px;border-radius:999px;border:0;cursor:pointer;font-weight:600;text-decoration:none}
    .btn-primary{background:linear-gradient(135deg,#22d3ee,#8b5cf6);color:#fff}
    .btn-ghost{background:transparent;border:1px solid #334155;color:#e2e8f0;text-decoration:none}
  </style></head><body class="wrap">'.$body.'</body></html>';
}

function panel(string $titulo, string $rol): string {
  $name = htmlspecialchars($_SESSION['name'] ?? '', ENT_QUOTES, 'UTF-8');
  $head = '<header class="site-header"><div class="container header-inner">
      <div class="brand"><img src="assets/img/logo.png" class="logo" alt="">
      <div class="brand-text"><h1>Banco UMG</h1><small>'.$titulo.'</small></div></div>
      <nav class="main-nav"><ul><a href="index.html">Inicio</a><a href="app.php?p=logout">Salir</a></ul></nav>
    </div></header>';

  $body = '<main class="wrap"><section class="card"><div class="content">
      <div class="section">
        <h2>'.$titulo.'</h2>
        <p>Bienvenido(a) <strong>'.$name.'</strong>. (Rol: '.$rol.')</p>
        <p>Módulo '.$rol.', podrás realizar tus operaciones en línea</p>
      </div>';

 // Menú  para administrador
  if ($rol === 'admin') {
    $body .= '<div class="section">
      <h3>Operaciones de administrador</h3>
      <div class="cajero-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;margin-top:10px">
        <a class="section" href="app.php?p=admin_cajeros" style="text-decoration:none;display:block">
          <h4 style="margin:0 0 6px">Gestión de cajeros</h4>
          <p class="note">Crear / Bloquear / Desbloquear</p>
        </a>
        <a class="section" href="app.php?p=admin_monitor" style="text-decoration:none;display:block">
          <h4 style="margin:0 0 6px">Monitor del día</h4>
          <p class="note">Cuentas, usuarios y movimientos</p>
        </a>
      </div>
    </div>';
  }


  // Menú para usuario
  if ($rol === 'usuario') {
    $body .= '<div class="section">
      <h3>Operaciones de usuario</h3>
      <div class="cajero-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;margin-top:10px">
        <a class="section" href="app.php?p=user_tercero_add" style="text-decoration:none;display:block">
          <h4 style="margin:0 0 6px">Agregar cuenta de tercero</h4>
          <p class="note">Alias, tope y máximo diario</p>
        </a>
        <a class="section" href="app.php?p=user_transfer" style="text-decoration:none;display:block">
          <h4 style="margin:0 0 6px">Transferir a tercero</h4>
          <p class="note">Selecciona el tercero y el monto</p>
        </a>
        <a class="section" href="app.php?p=user_estado" style="text-decoration:none;display:block">
          <h4 style="margin:0 0 6px">Estado de cuenta</h4>
          <p class="note">Débitos / Créditos</p>
        </a>
      </div>
    </div>';
  }

  // Menú especial para Cajero
  if ($rol === 'cajero') {
    $body .= '<div class="section">
      <h3>Operaciones de cajero</h3>
      <div class="cajero-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:12px;margin-top:10px">
        <a class="section" href="app.php?p=cajero_apertura" style="text-decoration:none;display:block">
          <h4 style="margin:0 0 6px">Apertura de cuenta</h4>
          <p class="note">Crear nueva cuenta bancaria.</p>
        </a>
        <a class="section" href="app.php?p=cajero_deposito" style="text-decoration:none;display:block">
          <h4 style="margin:0 0 6px">Depósito a cuenta</h4>
          <p class="note">Acreditar saldo a una cuenta.</p>
        </a>
        <a class="section" href="app.php?p=cajero_retiro" style="text-decoration:none;display:block">
          <h4 style="margin:0 0 6px">Retiro de cuenta</h4>
          <p class="note">Debitar saldo de una cuenta.</p>
        </a>
      </div>
    </div>';
  }

  $body .= '</div></section></main>';
  return layout($titulo, $head.$body);
}

/* ====== Páginas: Cajero ====== */
function page_cajero_apertura(): string {
  $title = 'Cajero — Apertura de cuenta';
  $alert = '';
  if (isset($_SESSION['flash'])) {
    $f = $_SESSION['flash'];
    $alert = '<p class="subtitle" style="color:'.($f['ok'] ? '#3ddc97' : '#de6b6b').'">'
           . htmlspecialchars($f['msg'] ?? '', ENT_QUOTES, 'UTF-8')
           . '</p>';
    unset($_SESSION['flash']);
  }

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_cuenta = trim($_POST['nombre_cuenta'] ?? '');
    $numero_cuenta = trim($_POST['numero_cuenta'] ?? '');
    $dpi           = trim($_POST['dpi'] ?? '');
    $monto_inicial = (float)($_POST['monto_inicial'] ?? 0);

    if ($nombre_cuenta==='' || $numero_cuenta==='' || $dpi==='') {
      $alert = '<p class="subtitle" style="color:#de6b6b">Todos los campos son obligatorios.</p>';
    } else {
      $st = pdo()->prepare("CALL sp_cajero_crear_cuenta(?, ?, ?, ?, @ok, @msg)");
      $st->execute([$nombre_cuenta, $numero_cuenta, $dpi, $monto_inicial]);
      $st->closeCursor();
      $r = pdo()->query("SELECT @ok AS ok, @msg AS msg")->fetch();
      $ok = (int)$r['ok'] === 1;
      $alert = '<p class="subtitle" style="color:'.($ok?'#3ddc97':'#de6b6b').'">'.htmlspecialchars($r['msg']??'', ENT_QUOTES,'UTF-8').'</p>';
    }
  }

  $head = '<header class="site-header"><div class="container header-inner">
      <div class="brand"><img src="assets/img/logo.png" class="logo" alt="">
      <div class="brand-text"><h1>Banco UMG</h1><small>Apertura de cuenta</small></div></div>
      <nav class="main-nav"><ul><a href="app.php?p=panel_cajero">Menú cajero</a><a href="app.php?p=logout">Salir</a></ul></nav>
    </div></header>';

  $form = '<main class="wrap"><section class="card"><div class="content">
      <div class="modal-card" style="position:static">
        <h3>Apertura de cuenta</h3>'.$alert.'
        <form method="post" autocomplete="off">
          <div class="field"><label>Nombre de la cuenta</label><input name="nombre_cuenta" required></div>
          <div class="field"><label>Número de cuenta</label><input name="numero_cuenta" required></div>
          <div class="field"><label>DPI</label><input name="dpi" inputmode="numeric" autocomplete="off" required></div>
          <div class="field"><label>Monto inicial (Q)</label><input name="monto_inicial" type="number" step="0.01" min="0" value="0.00" required></div>
          <div class="actions">
            <a class="btn btn-ghost" href="app.php?p=panel_cajero">Cancelar</a>
            <button class="btn btn-primary" type="submit">Crear cuenta</button>
          </div>
        </form>
      </div>
    </div></section></main>';

  return layout($title, $head.$form);
}

function page_cajero_deposito(): string {
  $title = 'Cajero — Depósito a cuenta';
  $alert = '';

    if (isset($_SESSION['flash'])) {
    $f = $_SESSION['flash'];
    $alert = '<p class="subtitle" style="color:'.($f['ok'] ? '#3ddc97' : '#de6b6b').'">'
           . htmlspecialchars($f['msg'] ?? '', ENT_QUOTES, 'UTF-8')
           . '</p>';
    unset($_SESSION['flash']);
  }

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero_cuenta = trim($_POST['numero_cuenta'] ?? '');
    $monto         = (float)($_POST['monto'] ?? 0);
    $referencia    = trim($_POST['referencia'] ?? '');

    if ($numero_cuenta==='' || $monto<=0) {
      $alert = '<p class="subtitle" style="color:#de6b6b">Número de cuenta y monto son obligatorios (monto &gt; 0).</p>';
    } else {
      $st = pdo()->prepare("CALL sp_cajero_deposito(?, ?, ?, @ok, @msg)");
      $st->execute([$numero_cuenta, $monto, $referencia]);
      $st->closeCursor();
      $r = pdo()->query("SELECT @ok AS ok, @msg AS msg")->fetch();
      $ok = (int)$r['ok'] === 1;
      $alert = '<p class="subtitle" style="color:'.($ok?'#3ddc97':'#de6b6b').'">'.htmlspecialchars($r['msg']??'', ENT_QUOTES,'UTF-8').'</p>';
    }
  }

  $head = '<header class="site-header"><div class="container header-inner">
      <div class="brand"><img src="assets/img/logo.png" class="logo" alt="">
      <div class="brand-text"><h1>Banco UMG</h1><small>Depósito a cuenta</small></div></div>
      <nav class="main-nav"><ul><a href="app.php?p=panel_cajero">Menú cajero</a><a href="app.php?p=logout">Salir</a></ul></nav>
    </div></header>';

  $form = '<main class="wrap"><section class="card"><div class="content">
      <div class="modal-card" style="position:static">
        <h3>Depósito a cuenta</h3>'.$alert.'
        <form method="post" autocomplete="off">
          <div class="field"><label>Número de cuenta</label><input name="numero_cuenta" required></div>
          <div class="field"><label>Monto (Q)</label><input name="monto" type="number" step="0.01" min="0.01" required></div>
          <div class="field"><label>Referencia (opcional)</label><input name="referencia" maxlength="180"></div>
          <div class="actions">
            <a class="btn btn-ghost" href="app.php?p=panel_cajero">Cancelar</a>
            <button class="btn btn-primary" type="submit">Depositar</button>
          </div>
        </form>
      </div>
    </div></section></main>';

  return layout($title, $head.$form);
}

function page_cajero_retiro(): string {
  $title = 'Cajero — Retiro de cuenta';
  $alert = '';

    if (isset($_SESSION['flash'])) {
    $f = $_SESSION['flash'];
    $alert = '<p class="subtitle" style="color:'.($f['ok'] ? '#3ddc97' : '#de6b6b').'">'
           . htmlspecialchars($f['msg'] ?? '', ENT_QUOTES, 'UTF-8')
           . '</p>';
    unset($_SESSION['flash']);
  }

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $numero_cuenta = trim($_POST['numero_cuenta'] ?? '');
    $monto         = (float)($_POST['monto'] ?? 0);
    $referencia    = trim($_POST['referencia'] ?? '');

    if ($numero_cuenta==='' || $monto<=0) {
      $alert = '<p class="subtitle" style="color:#de6b6b">Número de cuenta y monto son obligatorios (monto &gt; 0).</p>';
    } else {
      $st = pdo()->prepare("CALL sp_cajero_retiro(?, ?, ?, @ok, @msg)");
      $st->execute([$numero_cuenta, $monto, $referencia]);
      $st->closeCursor();
      $r = pdo()->query("SELECT @ok AS ok, @msg AS msg")->fetch();
      $ok = (int)$r['ok'] === 1;
      $alert = '<p class="subtitle" style="color:'.($ok?'#3ddc97':'#de6b6b').'">'.htmlspecialchars($r['msg']??'', ENT_QUOTES,'UTF-8').'</p>';
    }
  }

  $head = '<header class="site-header"><div class="container header-inner">
      <div class="brand"><img src="assets/img/logo.png" class="logo" alt="">
      <div class="brand-text"><h1>Banco UMG</h1><small>Retiro de cuenta</small></div></div>
      <nav class="main-nav"><ul><a href="app.php?p=panel_cajero">Menú cajero</a><a href="app.php?p=logout">Salir</a></ul></nav>
    </div></header>';

  $form = '<main class="wrap"><section class="card"><div class="content">
      <div class="modal-card" style="position:static">
        <h3>Retiro de cuenta</h3>'.$alert.'
        <form method="post" autocomplete="off">
          <div class="field"><label>Número de cuenta</label><input name="numero_cuenta" required></div>
          <div class="field"><label>Monto (Q)</label><input name="monto" type="number" step="0.01" min="0.01" required></div>
          <div class="field"><label>Referencia (opcional)</label><input name="referencia" maxlength="180"></div>
          <div class="actions">
            <a class="btn btn-ghost" href="app.php?p=panel_cajero">Cancelar</a>
            <button class="btn btn-primary" type="submit">Retirar</button>
          </div>
        </form>
      </div>
    </div></section></main>';

  return layout($title, $head.$form);
}

/* ====== Otras vistas ====== */
function loginStandalone(string $rol): string {
  $titulo = $rol==='admin' ? 'Administrador' : ($rol==='cajero' ? 'Cajero' : 'Usuario');
  $body = '<section class="card" style="max-width:520px;margin:40px auto"><div class="content"><h2>Iniciar sesión — '.$titulo.'</h2>
  <form method="post" action="app.php?p=login_submit" autocomplete="off" data-reset-on-open>
    <input type="hidden" name="rol" value="'.$rol.'">
    <div class="field"><label>Correo</label><input name="correo" type="email" autocomplete="off" autocapitalize="off" spellcheck="false" required></div>
    <div class="field" style="margin-top:12px"><label>Contraseña</label><input name="password" type="password" autocomplete="current-password" required></div>
    <div class="actions" style="margin-top:16px;display:flex;gap:10px;justify-content:flex-end"><a class="btn btn-ghost" href="index.html#login-'.$rol.'">Volver</a><button class="btn btn-primary" type="submit">Entrar</button></div>
  </form></div></section>';
  return layout("Login $titulo", $body);
}
function loginErrorPage(string $rol): string {
  $anchor = $rol==='admin' ? '#login-admin' : ($rol==='cajero' ? '#login-cajero' : '#login-usuario');
  $body = '<section class="card" style="max-width:520px;margin:40px auto"><div class="content"><h2>Error de inicio de sesión</h2><p style="color:#de6b6b">Credenciales inválidas o usuario inactivo.</p><p><a class="btn btn-ghost" href="index.html'.$anchor.'">Volver a intentar</a></p></div></section>';
  return layout("Error de Login", $body);
}
function registerPage(): string {
  $body = '
  <section class="page-center">
    <div class="modal-card" role="dialog" aria-labelledby="regTitle">
      <h3 id="regTitle">Registro de nuevo usuario</h3>
      <p class="subtitle">Completa los datos para crear tu acceso.</p>

      <form method="post" action="app.php?p=register_submit" autocomplete="off" data-reset-on-open>
        <div class="field"><label>Nombre</label><input name="nombre" autocomplete="off" required></div>
        <div class="field"><label>Apellido</label><input name="apellido" autocomplete="off" required></div>
        <div class="field"><label>Correo</label><input name="correo" type="email" autocomplete="off" autocapitalize="off" spellcheck="false" required></div>
        <div class="field"><label>No. Cuenta Bancaria</label><input name="cuenta" autocomplete="off" required></div>
        <div class="field"><label>DPI</label><input name="dpi" autocomplete="off" inputmode="numeric" autocorrect="off" spellcheck="false" required></div>
        <div class="field"><label>Contraseña</label><input name="password" type="password" autocomplete="new-password" required></div>
        <div class="field"><label>Confirmar Contraseña</label><input name="password2" type="password" autocomplete="new-password" required></div>

        <div class="actions">
          <a class="btn btn-ghost" href="index.html">Cancelar</a>
          <button class="btn btn-primary" type="submit">Crear usuario</button>
        </div>
      </form>
    </div>
  </section>';
  return layout('Registro de usuario', $body);
}
function registerResult(string $msg, bool $ok): string {
  $hint = $ok
    ? '<a class="btn btn-primary" href="index.html#login-usuario">Ir a iniciar sesión</a>'
    : '<a class="btn btn-ghost" href="app.php?p=register_user">Volver al registro</a>';

  $body = '
  <section class="page-center">
    <div class="modal-card" role="alertdialog" aria-labelledby="resTitle">
      <h3 id="resTitle">Registro</h3>
      <p class="subtitle" style="color:'.($ok ? '#3ddc97' : '#de6b6b').';font-weight:600;margin-top:8px">'.$msg.'</p>
      <div class="actions" style="justify-content:flex-end;margin-top:18px">
        <a class="btn btn-ghost" href="index.html">Inicio</a>
        '.$hint.'
      </div>
    </div>
  </section>';
  return layout('Resultado de registro', $body);
}

function page_user_tercero_add(): string {
  $uid = (int)($_SESSION['uid'] ?? 0);
  $alert = '';

    if (isset($_SESSION['flash'])) {
    $f = $_SESSION['flash'];
    $alert = '<p class="subtitle" style="color:'.($f['ok'] ? '#3ddc97' : '#de6b6b').'">'
           . htmlspecialchars($f['msg'] ?? '', ENT_QUOTES, 'UTF-8')
           . '</p>';
    unset($_SESSION['flash']);
  }

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $num   = trim($_POST['numero_cuenta'] ?? '');
    $alias = trim($_POST['alias'] ?? '');
    $tope  = (float)($_POST['monto_max'] ?? 0);
    $maxd  = (int)($_POST['max_diarias'] ?? 0);

    if ($num==='' || $alias==='') {
      $alert = '<p class="subtitle" style="color:#de6b6b">Número de cuenta y alias son obligatorios.</p>';
    } else {
      $st = pdo()->prepare("CALL sp_usuario_tercero_agregar(?, ?, ?, ?, ?, @ok, @msg, @tid)");
      $st->execute([$uid, $num, $alias, $tope, $maxd]);
      $st->closeCursor();
      $r = pdo()->query("SELECT @ok AS ok, @msg AS msg")->fetch();
      $ok = (int)$r['ok'] === 1;
      $alert = '<p class="subtitle" style="color:'.($ok?'#3ddc97':'#de6b6b').'">'.htmlspecialchars($r['msg']??'',ENT_QUOTES,'UTF-8').'</p>';
    }
  }

  $head = '<header class="site-header"><div class="container header-inner">
      <div class="brand"><img src="assets/img/logo.png" class="logo" alt="">
      <div class="brand-text"><h1>Banco UMG</h1><small>Agregar cuenta de tercero</small></div></div>
      <nav class="main-nav"><ul><a href="app.php?p=panel_usuario">Menú usuario</a><a href="app.php?p=logout">Salir</a></ul></nav>
    </div></header>';

  $form = '<main class="wrap"><section class="card"><div class="content">
    <div class="modal-card" style="position:static">
      <h3>Agregar cuenta de tercero</h3>'.$alert.'
      <form method="post" autocomplete="off">
        <div class="field"><label>No. Cuenta</label><input name="numero_cuenta" required></div>
        <div class="field"><label>Alias</label><input name="alias" required></div>
        <div class="field"><label>Monto máximo por transferencia (Q)</label><input name="monto_max" type="number" step="0.01" min="0" value="0.00"></div>
        <div class="field"><label>Cantidad máxima diaria (0 = sin límite)</label><input name="max_diarias" type="number" min="0" value="0"></div>
        <div class="actions">
          <a class="btn btn-ghost" href="app.php?p=panel_usuario">Cancelar</a>
          <button class="btn btn-primary" type="submit">Agregar</button>
        </div>
      </form>
    </div></div></section></main>';

  return layout('Usuario — Agregar tercero', $head.$form);
}

function page_user_transfer(): string {
  $uid = (int)($_SESSION['uid'] ?? 0);
  $alert = '';

  if (isset($_SESSION['flash'])) {
    $f = $_SESSION['flash'];
    $alert = '<p class="subtitle" style="color:'.($f['ok'] ? '#3ddc97' : '#de6b6b').'">'
           . htmlspecialchars($f['msg'] ?? '', ENT_QUOTES, 'UTF-8')
           . '</p>';
    unset($_SESSION['flash']);
  }
  // obtener lista de terceros del usuario
  $terceros = pdo()->prepare("
    SELECT ct.id, ct.alias, c.numero_cuenta
    FROM cuentas_terceros ct
    JOIN cuentas c ON c.id = ct.cuenta_id
    WHERE ct.usuario_id = ?
    ORDER BY ct.alias
  ");
  $terceros->execute([$uid]);
  $rows = $terceros->fetchAll();

  // Para repoblar el form si hubo POST
  $posted_tercero = (int)($_POST['tercero_id'] ?? 0);
  $posted_monto   = $_POST['monto'] ?? '';

  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tercero_id = (int)($_POST['tercero_id'] ?? 0);
    $monto      = (float)($_POST['monto'] ?? 0);

    if ($tercero_id <= 0 || $monto <= 0) {
      $alert = '<p class="subtitle" style="color:#de6b6b">Selecciona un tercero y un monto &gt; 0.</p>';
    } else {
      // *** LLAMADA CALIFICADA AL SP ***
      $st = pdo()->prepare("CALL `banco_umg`.`sp_usuario_transferir`(?, ?, ?, @ok, @msg)");
      $st->execute([$uid, $tercero_id, $monto]);
      $st->closeCursor();

      $r = pdo()->query("SELECT @ok AS ok, @msg AS msg")->fetch();
      $ok = (int)($r['ok'] ?? 0) === 1;
      $alert = '<p class="subtitle" style="color:'.($ok ? '#3ddc97' : '#de6b6b').'">'.
               htmlspecialchars($r['msg'] ?? '', ENT_QUOTES, 'UTF-8').'</p>';

      // si fue OK, limpia campos
      if ($ok) { $posted_tercero = 0; $posted_monto = ''; }
    }
  }

  $head = '<header class="site-header"><div class="container header-inner">
      <div class="brand"><img src="assets/img/logo.png" class="logo" alt="">
      <div class="brand-text"><h1>Banco UMG</h1><small>Transferir a tercero</small></div></div>
      <nav class="main-nav"><ul><a href="app.php?p=panel_usuario">Menú usuario</a><a href="app.php?p=logout">Salir</a></ul></nav>
    </div></header>';

  // opciones del <select>
  $opts = '';
  foreach ($rows as $r) {
    $sel = ($posted_tercero === (int)$r['id']) ? ' selected' : '';
    $opts .= '<option value="'.$r['id'].'"'.$sel.'>'.
             htmlspecialchars($r['alias'].' — '.$r['numero_cuenta'], ENT_QUOTES, 'UTF-8').
             '</option>';
  }
  if ($opts === '') {
    $opts = '<option value="">(no tienes cuentas de tercero aún)</option>';
  }

  $form = '<main class="wrap"><section class="card"><div class="content">
    <div class="modal-card" style="position:static">
      <h3>Transferencia a tercero</h3>'.$alert.'
      <form method="post" autocomplete="off">
        <div class="field"><label>Cuenta de tercero</label>
          <select name="tercero_id" required style="width:100%;padding:10px;border-radius:10px;border:1px solid #334155;background:#0b1220;color:#e2e8f0">'.$opts.'</select>
        </div>
        <div class="field"><label>Monto (Q)</label>
          <input name="monto" type="number" step="0.01" min="0.01" value="'.htmlspecialchars((string)$posted_monto, ENT_QUOTES, 'UTF-8').'" required>
        </div>
        <div class="actions">
          <a class="btn btn-ghost" href="app.php?p=panel_usuario">Cancelar</a>
          <button class="btn btn-primary" type="submit">Transferir</button>
        </div>
      </form>
    </div></div></section></main>';

  return layout('Usuario — Transferencia', $head.$form);
}


function page_user_estado(): string {
  $uid = (int)($_SESSION['uid'] ?? 0);
  $desde = $_GET['desde'] ?? '';
  $hasta = $_GET['hasta'] ?? '';

  // llamar SP (devuelve resultset)
  $st = pdo()->prepare("CALL sp_usuario_estado_cuenta(?, NULLIF(?,''), NULLIF(?,''))");
  $st->execute([$uid, $desde, $hasta]);
  $rows = $st->fetchAll();
  $st->closeCursor();

  // grid
  $tbody = '';
  foreach ($rows as $r) {
    $tbody .= '<tr>
      <td>'.htmlspecialchars($r['fecha'],ENT_QUOTES,'UTF-8').'</td>
      <td>'.htmlspecialchars($r['descripcion'],ENT_QUOTES,'UTF-8').'</td>
      <td style="text-align:right">'.($r['credito']!==null?number_format((float)$r['credito'],2):'').'</td>
      <td style="text-align:right">'.($r['debito']!==null?number_format((float)$r['debito'],2):'').'</td>
      <td style="text-align:right">'.number_format((float)$r['saldo_nuevo'],2).'</td>
    </tr>';
  }
  if ($tbody==='') $tbody = '<tr><td colspan="5" class="note">Sin movimientos.</td></tr>';

  $head = '<header class="site-header"><div class="container header-inner">
      <div class="brand"><img src="assets/img/logo.png" class="logo" alt="">
      <div class="brand-text"><h1>Banco UMG</h1><small>Estado de cuenta</small></div></div>
      <nav class="main-nav"><ul><a href="app.php?p=panel_usuario">Menú usuario</a><a href="app.php?p=logout">Salir</a></ul></nav>
    </div></header>';

  $table = '<main class="wrap"><section class="card"><div class="content">
    <div class="section">
      <form method="get" class="actions" style="justify-content:flex-start;gap:8px">
        <input type="hidden" name="p" value="user_estado">
        <label>Desde <input type="date" name="desde" value="'.htmlspecialchars($desde,ENT_QUOTES,'UTF-8').'" style="padding:8px;border-radius:8px;border:1px solid #334155;background:#0b1220;color:#e2e8f0"></label>
        <label>Hasta <input type="date" name="hasta" value="'.htmlspecialchars($hasta,ENT_QUOTES,'UTF-8').'" style="padding:8px;border-radius:8px;border:1px solid #334155;background:#0b1220;color:#e2e8f0"></label>
        <button class="btn btn-primary">Filtrar</button>
      </form>
      <div style="overflow:auto;margin-top:10px">
        <table style="width:100%;border-collapse:separate;border-spacing:0 6px">
          <thead>
            <tr>
              <th style="text-align:left;padding:8px">Fecha</th>
              <th style="text-align:left;padding:8px">Desc.</th>
              <th style="text-align:right;padding:8px">Crédito</th>
              <th style="text-align:right;padding:8px">Débito</th>
              <th style="text-align:right;padding:8px">Saldo</th>
            </tr>
          </thead>
          <tbody>'.$tbody.'</tbody>
        </table>
      </div>
    </div>
  </div></section></main>';

  return layout('Usuario — Estado de cuenta', $head.$table);
}

function page_admin_cajeros(): string {
  $title = 'Administrador — Gestión de cajeros';
  $alert = '';

  // Mensaje flash tras redirección (PRG)
  if (isset($_SESSION['flash'])) {
    $f = $_SESSION['flash'];
    $alert = '<p class="subtitle" style="color:'.($f['ok'] ? '#3ddc97' : '#de6b6b').'">'
           . htmlspecialchars($f['msg'] ?? '', ENT_QUOTES, 'UTF-8')
           . '</p>';
    unset($_SESSION['flash']);
  }

  // Acciones (POST)
  if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'create') {
      $nombre   = trim($_POST['nombre']   ?? '');
      $apellido = trim($_POST['apellido'] ?? '');
      $usuario  = trim($_POST['usuario']  ?? '');
      $p1       = $_POST['password']  ?? '';
      $p2       = $_POST['password2'] ?? '';

      if ($nombre==='' || $apellido==='' || $usuario==='' || $p1==='' || $p2==='') {
        $_SESSION['flash'] = ['ok'=>false, 'msg'=>'Todos los campos son obligatorios.'];
        header('Location: app.php?p=admin_cajeros'); exit;
      } elseif (!filter_var($usuario, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['flash'] = ['ok'=>false, 'msg'=>'Usuario debe ser un correo válido.'];
        header('Location: app.php?p=admin_cajeros'); exit;
      } elseif ($p1 !== $p2) {
        $_SESSION['flash'] = ['ok'=>false, 'msg'=>'Las contraseñas no coinciden.'];
        header('Location: app.php?p=admin_cajeros'); exit;
      } else {
        $hash = hash_pw($p1);
        $st = pdo()->prepare("CALL sp_admin_cajero_crear(?, ?, ?, ?, @ok, @msg)");
        $st->execute([$nombre,$apellido,$usuario,$hash]);
        $st->closeCursor();
        $r = pdo()->query("SELECT @ok AS ok, @msg AS msg")->fetch();
        $_SESSION['flash'] = [
          'ok'  => ((int)($r['ok'] ?? 0) === 1),
          'msg' => ($r['msg'] ?? '')
        ];
        header('Location: app.php?p=admin_cajeros'); exit; // PRG
      }

    } elseif (isset($_POST['toggle_id'])) {
      $id = (int)$_POST['toggle_id'];
      $st = pdo()->prepare("CALL sp_admin_cajero_toggle(?, @ok, @msg)");
      $st->execute([$id]);
      $st->closeCursor();
      $r = pdo()->query("SELECT @ok AS ok, @msg AS msg")->fetch();
      $_SESSION['flash'] = [
        'ok'  => ((int)($r['ok'] ?? 0) === 1),
        'msg' => ($r['msg'] ?? '')
      ];
      header('Location: app.php?p=admin_cajeros'); exit; // PRG
    }
  }

  // Listado
  $rows = pdo()->query("SELECT id,nombre,apellido,correo,estado,creado_en
                        FROM usuarios WHERE rol='cajero' ORDER BY creado_en DESC")->fetchAll();

  $head = '<header class="site-header"><div class="container header-inner">
      <div class="brand"><img src="assets/img/logo.png" class="logo" alt="">
      <div class="brand-text"><h1>Banco UMG</h1><small>Gestión de cajeros</small></div></div>
      <nav class="main-nav"><ul><a href="app.php?p=panel_admin">Menú admin</a><a href="app.php?p=logout">Salir</a></ul></nav>
    </div></header>';

  // Tabla
  $tbody = '';
  foreach ($rows as $r) {
    $btn = '<form method="post" style="margin:0">
              <input type="hidden" name="toggle_id" value="'.$r['id'].'">
              <button class="btn" style="padding:.35rem .7rem" type="submit">'.
              ($r['estado']==='V'?'Bloquear':'Desbloquear').'</button>
            </form>';
    $tbody .= '<tr>
      <td>'.htmlspecialchars($r['nombre'].' '.$r['apellido'],ENT_QUOTES,'UTF-8').'</td>
      <td>'.htmlspecialchars($r['correo'],ENT_QUOTES,'UTF-8').'</td>
      <td>'.($r['estado']==='V'?'Vigente':'Inactivo').'</td>
      <td>'.htmlspecialchars($r['creado_en'],ENT_QUOTES,'UTF-8').'</td>
      <td style="text-align:right">'.$btn.'</td>
    </tr>';
  }
  if ($tbody==='') $tbody = '<tr><td colspan="5" class="note">Sin cajeros.</td></tr>';

  $html = '
  <main class="wrap"><section class="card"><div class="content">
    <div class="section">
      <h3>Crear nuevo cajero</h3>'.$alert.'
      <form method="post" autocomplete="off" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:10px">
        <input type="hidden" name="action" value="create">
        <div class="field"><label>Nombre</label><input name="nombre" autocomplete="off" required></div>
        <div class="field"><label>Apellido</label><input name="apellido" autocomplete="off" required></div>
        <div class="field"><label>Usuario (correo)</label><input name="usuario" type="email" autocomplete="off" autocapitalize="off" spellcheck="false" required></div>
        <div class="field"><label>Clave</label><input name="password" type="password" autocomplete="new-password" required></div>
        <div class="field"><label>Confirmación de clave</label><input name="password2" type="password" autocomplete="new-password" required></div>
        <div class="actions" style="grid-column:1/-1;justify-content:flex-end">
          <button class="btn btn-primary">Crear cajero</button>
        </div>
      </form>
    </div>

    <div class="section" style="margin-top:10px">
      <h3>Listado de cajeros</h3>
      <div style="overflow:auto;margin-top:8px">
        <table style="width:100%;border-collapse:separate;border-spacing:0 6px">
          <thead><tr>
            <th style="text-align:left;padding:8px">Nombre</th>
            <th style="text-align:left;padding:8px">Usuario</th>
            <th style="text-align:left;padding:8px">Estado</th>
            <th style="text-align:left;padding:8px">Creado</th>
            <th style="text-align:right;padding:8px">Acción</th>
          </tr></thead>
          <tbody>'.$tbody.'</tbody>
        </table>
      </div>
    </div>
  </div></section></main>';

  return layout($title, $head.$html);
}


function page_admin_monitor(): string {
  $title = 'Administrador — Monitor del día';

  // Llama SP
  $st = pdo()->query("CALL sp_admin_monitor_hoy()");
  $m = $st->fetch(); $st->closeCursor();

  $cuentas  = (int)($m['cuentas_hoy'] ?? 0);
  $users    = (int)($m['usuarios_hoy'] ?? 0);
  $trans    = (int)($m['transacciones_hoy'] ?? 0);
  $deps     = (int)($m['depositos_hoy'] ?? 0);
  $rets     = (int)($m['retiros_hoy'] ?? 0);
  $sumDep   = (float)($m['monto_dep_hoy'] ?? 0);
  $sumRet   = (float)($m['monto_ret_hoy'] ?? 0);

  // Barras proporcionales (sin librerías)
  $maxMonto = max(1.0, $sumDep, $sumRet);
  $wDep = (int)round(($sumDep/$maxMonto)*100);
  $wRet = (int)round(($sumRet/$maxMonto)*100);

  $head = '<header class="site-header"><div class="container header-inner">
      <div class="brand"><img src="assets/img/logo.png" class="logo" alt="">
      <div class="brand-text"><h1>Banco UMG</h1><small>Monitor (hoy)</small></div></div>
      <nav class="main-nav"><ul><a href="app.php?p=panel_admin">Menú admin</a><a href="app.php?p=logout">Salir</a></ul></nav>
    </div></header>';

  $html = '
  <main class="wrap"><section class="card"><div class="content">

    <div class="section">
      <h3>Resumen del día</h3>
      <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-top:8px">
        <div class="section"><strong>Cuentas creadas</strong><div style="font-size:1.6rem;margin-top:6px">'.$cuentas.'</div></div>
        <div class="section"><strong>Usuarios cliente</strong><div style="font-size:1.6rem;margin-top:6px">'.$users.'</div><div class="note">(excluye cajeros)</div></div>
        <div class="section"><strong>Transacciones</strong><div style="font-size:1.6rem;margin-top:6px">'.$trans.'</div></div>
        <div class="section"><strong>Depósitos</strong><div style="font-size:1.6rem;margin-top:6px">'.$deps.'</div></div>
        <div class="section"><strong>Retiros</strong><div style="font-size:1.6rem;margin-top:6px">'.$rets.'</div></div>
      </div>
    </div>

    <div class="section" style="margin-top:10px">
      <h3>Montos de hoy (Q)</h3>
      <div style="margin-top:8px">
        <div class="note">Depósitos: Q'.number_format($sumDep,2).'</div>
        <div style="height:16px;border-radius:999px;background:#0b1220;border:1px solid #334155;overflow:hidden;margin:6px 0 14px">
          <div style="height:100%;width:'.$wDep.'%;background:linear-gradient(90deg,#22d3ee,#8b5cf6)"></div>
        </div>

        <div class="note">Retiros: Q'.number_format($sumRet,2).'</div>
        <div style="height:16px;border-radius:999px;background:#0b1220;border:1px solid #334155;overflow:hidden">
          <div style="height:100%;width:'.$wRet.'%;background:linear-gradient(90deg,#8b5cf6,#22d3ee)"></div>
        </div>
      </div>
    </div>

  </div></section></main>';

  return layout($title, $head.$html);
}

