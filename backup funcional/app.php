<?php
// app.php (solo para validar/consultar/guardar)
declare(strict_types=1);
session_start();

/* Evitar cache del navegador (evita que persista lo último escrito) */
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

/* ==== BD ==== */
const DB_HOST = '127.0.0.1';
const DB_NAME = 'banco_umg';
const DB_USER = 'root';
const DB_PASS = 'NancyValdes!1996';
/* ============ */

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
        <p>Placeholder del módulo; aquí iremos agregando funciones.</p>
      </div>';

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
