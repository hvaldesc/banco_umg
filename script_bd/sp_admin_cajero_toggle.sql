DELIMITER $$

DROP PROCEDURE IF EXISTS sp_admin_cajero_toggle $$
CREATE PROCEDURE sp_admin_cajero_toggle(
  IN  p_cajero_id INT,
  OUT p_ok        TINYINT,
  OUT p_msg       VARCHAR(255)
)
proc:BEGIN
  DECLARE v_estado CHAR(1);
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN ROLLBACK; SET p_ok=0; SET p_msg='Error interno al actualizar estado'; END;

  SET p_ok=0; SET p_msg='';

  START TRANSACTION;
  SELECT estado INTO v_estado FROM usuarios
   WHERE id=p_cajero_id AND rol='cajero' FOR UPDATE;

  IF v_estado IS NULL THEN
    ROLLBACK; SET p_msg='Cajero no encontrado'; LEAVE proc;
  END IF;

  UPDATE usuarios
    SET estado = IF(v_estado='V','I','V')
  WHERE id=p_cajero_id;

  COMMIT; SET p_ok=1;
  SET p_msg = IF(v_estado='V','Cajero bloqueado','Cajero desbloqueado');
END $$
DELIMITER ;
