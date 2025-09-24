DELIMITER $$

DROP PROCEDURE IF EXISTS sp_admin_cajero_crear $$
CREATE PROCEDURE sp_admin_cajero_crear(
  IN  p_nombre        VARCHAR(80),
  IN  p_apellido      VARCHAR(80),
  IN  p_usuario       VARCHAR(120),    -- correo
  IN  p_password_hash VARCHAR(255),    -- ya viene hasheado desde PHP
  OUT p_ok            TINYINT,
  OUT p_msg           VARCHAR(255)
)
proc:BEGIN
  DECLARE v_exists INT DEFAULT 0;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN ROLLBACK; SET p_ok=0; SET p_msg='Error interno al crear cajero'; END;

  SET p_ok=0; SET p_msg='';

  IF p_nombre='' OR p_apellido='' OR p_usuario='' OR p_password_hash='' THEN
    SET p_msg='Datos obligatorios faltantes'; LEAVE proc;
  END IF;

  START TRANSACTION;
  SELECT COUNT(*) INTO v_exists FROM usuarios WHERE correo=p_usuario FOR UPDATE;
  IF v_exists>0 THEN ROLLBACK; SET p_msg='Ya existe un usuario con ese correo'; LEAVE proc; END IF;

  INSERT INTO usuarios(nombre,apellido,correo,password_hash,rol,estado)
  VALUES(p_nombre,p_apellido,p_usuario,p_password_hash,'cajero','V');

  COMMIT; SET p_ok=1; SET p_msg='Cajero creado';
END $$
DELIMITER ;
