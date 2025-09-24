USE banco_umg;
DELIMITER $$

DROP PROCEDURE IF EXISTS sp_usuario_transferir $$
CREATE PROCEDURE sp_usuario_transferir(
  IN  p_usuario_id  INT,
  IN  p_tercero_id  BIGINT,
  IN  p_monto       DECIMAL(14,2),
  OUT p_ok          TINYINT,
  OUT p_msg         VARCHAR(255)
)
proc: BEGIN
  DECLARE v_origen_id BIGINT;
  DECLARE v_dest_id   BIGINT;
  DECLARE v_num_dest  VARCHAR(20);   -- viene de CUENTAS (en tu caso 0900_ai_ci)
  DECLARE v_num_ori   VARCHAR(20);
  DECLARE v_tope DECIMAL(14,2);
  DECLARE v_maxdia INT;
  DECLARE v_saldo_origen DECIMAL(14,2);
  DECLARE v_saldo_dest   DECIMAL(14,2);
  DECLARE v_estado_dest CHAR(1);

  -- copias convertidas a la colación de MOVIMIENTOS (normalmente utf8mb4_unicode_ci)
  DECLARE v_num_dest_u VARCHAR(20);
  DECLARE v_num_ori_u  VARCHAR(20);
  DECLARE v_hoy INT;

  -- Handler con detalle del error
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    GET DIAGNOSTICS CONDITION 1 @sqlstate = RETURNED_SQLSTATE, @errno = MYSQL_ERRNO, @text = MESSAGE_TEXT;
    ROLLBACK;
    SET p_ok = 0;
    SET p_msg = CONCAT('Error interno en transferencia (', @errno, '): ', @text);
  END;

  SET p_ok=0; SET p_msg='';
  IF p_monto <= 0 THEN SET p_msg='El monto debe ser mayor a 0.'; LEAVE proc; END IF;

  SELECT u.cuenta_id INTO v_origen_id
  FROM usuarios u WHERE u.id = p_usuario_id LIMIT 1;
  IF v_origen_id IS NULL THEN SET p_msg='Tu usuario no tiene cuenta asignada.'; LEAVE proc; END IF;

  SELECT ct.cuenta_id, ct.monto_max, ct.max_diarias
    INTO v_dest_id, v_tope, v_maxdia
  FROM cuentas_terceros ct
  WHERE ct.id = p_tercero_id AND ct.usuario_id = p_usuario_id LIMIT 1;
  IF v_dest_id IS NULL THEN SET p_msg='Tercero no válido.'; LEAVE proc; END IF;

  IF v_tope > 0 AND p_monto > v_tope THEN
    SET p_msg = CONCAT('El monto excede el tope por operación (Q', FORMAT(v_tope,2), ').');
    LEAVE proc;
  END IF;

  SELECT c.numero_cuenta INTO v_num_dest FROM cuentas c WHERE c.id = v_dest_id;
  SELECT c.numero_cuenta INTO v_num_ori  FROM cuentas c WHERE c.id = v_origen_id;

  -- convertir a la colación “de trabajo” (unicode_ci) para concatenar/LIKE sin choques
  SET v_num_dest_u = CONVERT(v_num_dest USING utf8mb4);
  SET v_num_ori_u  = CONVERT(v_num_ori  USING utf8mb4);

  IF v_maxdia > 0 THEN
    SELECT COUNT(*) INTO v_hoy
    FROM movimientos m
    WHERE m.cuenta_id = v_origen_id
      AND m.tipo = 'RET' COLLATE utf8mb4_unicode_ci
      AND DATE(m.creado_en) = CURDATE()
      AND m.referencia COLLATE utf8mb4_unicode_ci
            LIKE CONCAT('TRF OUT a ' COLLATE utf8mb4_unicode_ci, v_num_dest_u, '%');
    IF v_hoy >= v_maxdia THEN
      SET p_msg='Se alcanzó el límite de transferencias diarias para este tercero.'; LEAVE proc;
    END IF;
  END IF;

  START TRANSACTION;

  -- bloqueos consistentes
  IF v_origen_id < v_dest_id THEN
    SELECT saldo INTO v_saldo_origen FROM cuentas WHERE id=v_origen_id FOR UPDATE;
    SELECT saldo, estado INTO v_saldo_dest, v_estado_dest FROM cuentas WHERE id=v_dest_id FOR UPDATE;
  ELSE
    SELECT saldo, estado INTO v_saldo_dest, v_estado_dest FROM cuentas WHERE id=v_dest_id FOR UPDATE;
    SELECT saldo INTO v_saldo_origen FROM cuentas WHERE id=v_origen_id FOR UPDATE;
  END IF;

  IF v_estado_dest <> 'V' COLLATE utf8mb4_0900_ai_ci THEN
    ROLLBACK; SET p_msg='La cuenta destino no está vigente.'; LEAVE proc;
  END IF;

  IF v_saldo_origen < p_monto THEN
    ROLLBACK; SET p_msg='Fondos insuficientes.'; LEAVE proc;
  END IF;

  UPDATE cuentas SET saldo = v_saldo_origen - p_monto WHERE id=v_origen_id;
  INSERT INTO movimientos (cuenta_id, tipo, monto, saldo_anterior, saldo_nuevo, referencia)
  VALUES (v_origen_id, 'RET', p_monto, v_saldo_origen, v_saldo_origen - p_monto,
          CONCAT('TRF OUT a ' COLLATE utf8mb4_unicode_ci, v_num_dest_u));

  UPDATE cuentas SET saldo = v_saldo_dest + p_monto WHERE id=v_dest_id;
  INSERT INTO movimientos (cuenta_id, tipo, monto, saldo_anterior, saldo_nuevo, referencia)
  VALUES (v_dest_id, 'DEP', p_monto, v_saldo_dest, v_saldo_dest + p_monto,
          CONCAT('TRF IN de ' COLLATE utf8mb4_unicode_ci, v_num_ori_u));

  COMMIT;
  SET p_ok=1; SET p_msg='Transferencia realizada.';
END $$
DELIMITER ;
