DELIMITER $$

DROP PROCEDURE IF EXISTS sp_cajero_crear_cuenta $$
CREATE PROCEDURE sp_cajero_crear_cuenta(
  IN  p_nombre_cuenta VARCHAR(120),
  IN  p_numero_cuenta VARCHAR(20),
  IN  p_dpi           VARCHAR(20),
  IN  p_monto_inicial DECIMAL(14,2),
  OUT p_ok            TINYINT,
  OUT p_msg           VARCHAR(255)
)
proc: BEGIN
  DECLARE v_cuenta_id BIGINT;
  DECLARE v_exists    INT DEFAULT 0;

  -- variables para diagnosticar el error real
  DECLARE v_sqlstate CHAR(5);
  DECLARE v_errno    INT;
  DECLARE v_text     TEXT;

  -- handler de errores (catch)
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    GET DIAGNOSTICS CONDITION 1
      v_sqlstate = RETURNED_SQLSTATE,
      v_errno    = MYSQL_ERRNO,
      v_text     = MESSAGE_TEXT;
    ROLLBACK;
    SET p_ok  = 0;
    SET p_msg = CONCAT('Error interno al crear la cuenta [', v_errno, '/', v_sqlstate, ']: ', v_text);
  END;

  SET p_ok = 0; SET p_msg = '';

  -- validaciones
  IF p_monto_inicial < 0 THEN
    SET p_msg = 'El monto inicial no puede ser negativo';
    LEAVE proc;
  END IF;

  START TRANSACTION;

  -- ¡Colación alineada! Cambia por la collation de tus columnas si es distinta
  SELECT COUNT(*) INTO v_exists
  FROM cuentas
  WHERE numero_cuenta COLLATE utf8mb4_0900_ai_ci = p_numero_cuenta COLLATE utf8mb4_0900_ai_ci
  FOR UPDATE;

  IF v_exists > 0 THEN
    ROLLBACK;
    SET p_msg = 'El número de cuenta ya existe';
    LEAVE proc;
  END IF;

  INSERT INTO cuentas (numero_cuenta, nombre_cuenta, dpi, saldo, estado)
  VALUES (p_numero_cuenta, p_nombre_cuenta, p_dpi, p_monto_inicial, 'V');

  SET v_cuenta_id = LAST_INSERT_ID();

  IF p_monto_inicial > 0 THEN
    INSERT INTO movimientos (cuenta_id, tipo, monto, saldo_anterior, saldo_nuevo, referencia)
    VALUES (v_cuenta_id, 'DEP', p_monto_inicial, 0.00, p_monto_inicial, 'Apertura de cuenta');
  END IF;

  COMMIT;

  SET p_ok = 1;
  SET p_msg = 'Cuenta creada con éxito';
END $$
DELIMITER ;
