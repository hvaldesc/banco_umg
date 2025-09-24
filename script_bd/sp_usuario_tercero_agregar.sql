DELIMITER $$

DROP PROCEDURE IF EXISTS sp_usuario_tercero_agregar $$
CREATE PROCEDURE sp_usuario_tercero_agregar(
  IN  p_usuario_id    INT,
  IN  p_numero_cuenta VARCHAR(20),
  IN  p_alias         VARCHAR(80),
  IN  p_monto_max     DECIMAL(14,2),
  IN  p_max_diarias   INT,
  OUT p_ok            TINYINT,
  OUT p_msg           VARCHAR(255),
  OUT p_tercero_id    BIGINT
)
proc: BEGIN
  DECLARE v_cuenta_id BIGINT;
  DECLARE v_estado CHAR(1);
  DECLARE v_mi_cuenta BIGINT;

  SET p_ok = 0; SET p_msg=''; SET p_tercero_id = NULL;

  SELECT cuenta_id INTO v_mi_cuenta
  FROM usuarios WHERE id = p_usuario_id LIMIT 1;

  IF v_mi_cuenta IS NULL THEN
    SET p_msg = 'El usuario no tiene una cuenta asignada.'; LEAVE proc;
  END IF;

  -- Forzamos colación compatible con la tabla CUENTAS
  SELECT id, estado
    INTO v_cuenta_id, v_estado
  FROM cuentas
  WHERE numero_cuenta = p_numero_cuenta COLLATE utf8mb4_0900_ai_ci
  LIMIT 1;

  IF v_cuenta_id IS NULL THEN
    SET p_msg = 'La cuenta indicada no existe.'; LEAVE proc;
  END IF;

  IF v_estado <> 'V' COLLATE utf8mb4_0900_ai_ci THEN
    SET p_msg = 'La cuenta indicada no está vigente.'; LEAVE proc;
  END IF;

  IF v_cuenta_id = v_mi_cuenta THEN
    SET p_msg = 'No puedes agregarte a ti mismo como tercero.'; LEAVE proc;
  END IF;

  IF EXISTS (SELECT 1 FROM cuentas_terceros
             WHERE usuario_id=p_usuario_id AND cuenta_id=v_cuenta_id LIMIT 1) THEN
    SET p_msg = 'La cuenta de tercero ya está registrada.'; LEAVE proc;
  END IF;

  INSERT INTO cuentas_terceros (usuario_id, cuenta_id, alias, monto_max, max_diarias)
  VALUES (p_usuario_id, v_cuenta_id, p_alias, p_monto_max, p_max_diarias);

  SET p_tercero_id = LAST_INSERT_ID();
  SET p_ok = 1; SET p_msg = 'Cuenta de tercero agregada.';
END $$
DELIMITER ;