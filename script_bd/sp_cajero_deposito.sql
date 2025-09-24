DELIMITER $$

DROP PROCEDURE IF EXISTS sp_cajero_deposito $$
CREATE PROCEDURE sp_cajero_deposito(
  IN  p_numero_cuenta VARCHAR(20),
  IN  p_monto         DECIMAL(14,2),
  IN  p_referencia    VARCHAR(180),
  OUT p_ok            TINYINT,
  OUT p_msg           VARCHAR(255)
)
proc: BEGIN
  DECLARE v_id BIGINT;
  DECLARE v_saldo DECIMAL(14,2);
  DECLARE v_estado CHAR(1);

  -- variables para diagnosticar el error real
  DECLARE v_sqlstate CHAR(5);
  DECLARE v_errno    INT;
  DECLARE v_text     TEXT;

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    GET DIAGNOSTICS CONDITION 1
      v_sqlstate = RETURNED_SQLSTATE,
      v_errno    = MYSQL_ERRNO,
      v_text     = MESSAGE_TEXT;
    ROLLBACK;
    SET p_ok  = 0;
    SET p_msg = CONCAT('Error interno en depósito [', v_errno, '/', v_sqlstate, ']: ', v_text);
  END;

  SET p_ok = 0; SET p_msg = '';

  IF p_monto <= 0 THEN
    SET p_msg = 'El monto debe ser mayor a 0';
    LEAVE proc;
  END IF;

  START TRANSACTION;

  -- ¡Colación alineada! (cambia por la collation de tus columnas si es distinta)
  SELECT id, saldo, estado
    INTO v_id, v_saldo, v_estado
  FROM cuentas
  WHERE numero_cuenta COLLATE utf8mb4_0900_ai_ci = p_numero_cuenta COLLATE utf8mb4_0900_ai_ci
  FOR UPDATE;

  IF v_id IS NULL THEN
    ROLLBACK; SET p_msg = 'Cuenta no encontrada'; LEAVE proc;
  END IF;

  IF v_estado <> 'V' THEN
    ROLLBACK; SET p_msg = 'La cuenta no está vigente'; LEAVE proc;
  END IF;

  UPDATE cuentas
  SET saldo = v_saldo + p_monto
  WHERE id = v_id;

  INSERT INTO movimientos (cuenta_id, tipo, monto, saldo_anterior, saldo_nuevo, referencia)
  VALUES (v_id, 'DEP', p_monto, v_saldo, v_saldo + p_monto, NULLIF(p_referencia, ''));

  COMMIT;

  SET p_ok = 1;
  SET p_msg = 'Depósito realizado';
END $$
DELIMITER ;
