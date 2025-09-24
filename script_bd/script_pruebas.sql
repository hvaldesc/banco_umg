-- SCRIPT PARA VALIDAR CUENTA + DPI
SET @num_cuenta := '0123456789';
SET @dpi        := '2497317020101';

-- Salidas
SET @ok := NULL; 
SET @msg := NULL; 
SET @cuenta_id := NULL;

SET NAMES utf8mb4 COLLATE utf8mb4_0900_ai_ci;
-- o:
SET collation_connection = 'utf8mb4_0900_ai_ci';

CALL sp_validar_cuenta_dpi(@num_cuenta, @dpi, @ok, @msg, @cuenta_id);

-- Ver resultado
SELECT @ok AS ok,           -- 1 = válido, 0 = inválido
       @msg AS mensaje,
       @cuenta_id AS cuenta_id;  -- id interno de la cuenta si ok=1


-- CREACION DE CUENTA Y DEPOSITO INICIAL
SET @nombre_cuenta := 'Nancy Valdés';
SET @num_cuenta    := '0123456789';    -- Debe ser único
SET @dpi           := '2497317020101';
SET @monto_inicial := 500.00;

-- Salidas
SET @ok := NULL; 
SET @msg := NULL;

CALL sp_cajero_crear_cuenta(@nombre_cuenta, @num_cuenta, @dpi, @monto_inicial, @ok, @msg);

-- Ver resultado
SELECT @ok AS ok, @msg AS mensaje;

-- (Opcional) Comprobar
SELECT * FROM cuentas WHERE numero_cuenta = @num_cuenta;
SELECT * FROM movimientos 
 WHERE cuenta_id = (SELECT id FROM cuentas WHERE numero_cuenta=@num_cuenta)
 ORDER BY id DESC;



-- DEPÓSITO A CUENTA
SET @num_cuenta := '0123456789';
SET @monto      := 250.00;
SET @ref        := 'Depósito por ventanilla';

-- Salidas
SET @ok := NULL; 
SET @msg := NULL;

CALL sp_cajero_deposito(@num_cuenta, @monto, @ref, @ok, @msg);

-- Ver resultado
SELECT @ok AS ok, @msg AS mensaje;

-- (Opcional) Comprobar
SELECT * FROM cuentas WHERE numero_cuenta=@num_cuenta;
SELECT * FROM movimientos
 WHERE cuenta_id=(SELECT id FROM cuentas WHERE numero_cuenta=@num_cuenta)
 ORDER BY id DESC;


-- RETIRO
SET @num_cuenta := '0123456789';
SET @monto      := 1000.00;
SET @ref        := 'Retiro en caja';

-- Salidas
SET @ok := NULL; 
SET @msg := NULL;

CALL sp_cajero_retiro(@num_cuenta, @monto, @ref, @ok, @msg);

-- Ver resultado
SELECT @ok AS ok, @msg AS mensaje;

-- (Opcional) Comprobar
SELECT * FROM cuentas;

SELECT * FROM movimientos
 WHERE cuenta_id=(SELECT id FROM cuentas WHERE numero_cuenta=@num_cuenta)
 ORDER BY id DESC;


select * from usuarios


update usuarios
   set password_hash = 'awH37jRnV5m/KjSii5795eoiKhz+WdUMIbyP4dshF8I='
 where id = 11;
 
 select * from cuentas_terceros
 
 update cuentas_terceros
    set monto_max = 1000,
        max_diarias = 5000
  where id = 2
 
 
 SELECT DATABASE() AS db;
SHOW PROCEDURE STATUS WHERE Db = 'banco_umg' AND Name = 'sp_usuario_transferir';
SHOW CREATE PROCEDURE banco_umg.sp_usuario_transferir\G

select * from usuarios
update usuarios 
   set correo = 'mvaldes@miumg.edu.gt'
 where id=2
 
 select * from cuentas
 select * from movimientos
 
 usuario1@gmail.com
 Usuario123
 
 usuario2@gmail.com
 Usuario123
 
 usuario3@gmail.com
 Usuario123
 
 
 select * from cuentas
 
 update cuentas
   set dpi = '3002965410101'
 where id = 1
 
 
 select * from usuarios