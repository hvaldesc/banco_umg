
Banco UMG — Proyecto sin JS (HTML/CSS/PHP/MySQL)

1) Crear DB y SPs:
   - Importa schema.sql en MySQL (InnoDB).

2) Configurar credenciales en app/config.php.

3) Servir /public como DocumentRoot (Apache: VirtualHost o XAMPP).
   - URL típica: http://localhost/index.php?p=home

4) Accesos:
   - Admin inicial (cambia el hash en schema.sql por uno real): admin@umg.edu / <tu_clave>
   - Crea cajeros desde Panel Admin.
   - Los usuarios se registran con su cuenta bancaria existente y DPI validado.

5) Seguridad:
   - PDO con prepared statements
   - password_hash (bcrypt)
   - CSRF tokens en formularios
   - Sesiones con regenerate_id

6) Gráfica Admin:
   - CSS-only (sin JS), barras proporcionadas a depósitos/retiros de hoy.

7) Cumplimiento con la guía:
   - Inicio admin/cajero/usuario + registro
   - Gestión cajeros (bloquear/desbloquear/agregar)
   - Cajero: crear cuenta, depósito, retiro
   - Usuario: terceros, transferencias con límites y transaccional, estado de cuenta
   - SPs para todas las operaciones principales


Entrada estática: /public/index.html
Router dinámico: /public/app.php?p=...
