DELIMITER $$

DROP PROCEDURE IF EXISTS sp_validar_cuenta_dpi $$
CREATE PROCEDURE sp_validar_cuenta_dpi(
  IN  p_numero_cuenta VARCHAR(20),
  IN  p_dpi           VARCHAR(20),
  OUT p_ok            TINYINT,         -- 1 = válido, 0 = inválido
  OUT p_msg           VARCHAR(255),    -- detalle  
  OUT p_cuenta_id     BIGINT           -- devuelve id de la cuenta si es válida
)
proc: BEGIN
  DECLARE v_id BIGINT;
  DECLARE v_dpi VARCHAR(20);
  DECLARE v_estado CHAR(1);
  DECLARE v_ya_asignada INT DEFAULT 0;

  SET p_ok = 0; SET p_msg=''; SET p_cuenta_id = NULL;

  -- 1) ¿existe la cuenta y está vigente?
  SELECT id, dpi, estado
    INTO v_id, v_dpi, v_estado
  FROM cuentas
  WHERE numero_cuenta COLLATE utf8mb4_0900_ai_ci = p_numero_cuenta COLLATE utf8mb4_0900_ai_ci
  LIMIT 1;

  IF v_id IS NULL THEN
    SET p_msg = 'La cuenta no existe';
    LEAVE proc;
  END IF;

  IF v_estado <> 'V' THEN
    SET p_msg = 'La cuenta no está vigente';
    LEAVE proc;
  END IF;

  -- 2) ¿coincide el DPI?
  IF v_dpi COLLATE utf8mb4_0900_ai_ci <> p_dpi COLLATE utf8mb4_0900_ai_ci THEN
    SET p_msg = 'El DPI no coincide con el de la cuenta';
    LEAVE proc;
  END IF;

  -- 3) ¿ya está asignada a un usuario?
  SELECT COUNT(*) INTO v_ya_asignada
  FROM usuarios
  WHERE cuenta_id = v_id;

  IF v_ya_asignada > 0 THEN
    SET p_msg = 'Ya existe un usuario registrado para esa cuenta';
    LEAVE proc;
  END IF;

  -- OK
  SET p_ok = 1;
  SET p_msg = 'Validación correcta';
  SET p_cuenta_id = v_id;
END $$
DELIMITER ;
