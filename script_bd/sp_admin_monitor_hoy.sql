DELIMITER $$

DROP PROCEDURE IF EXISTS sp_admin_monitor_hoy $$
CREATE PROCEDURE sp_admin_monitor_hoy()
BEGIN
  SELECT
    (SELECT COUNT(*) FROM cuentas   WHERE DATE(creado_en)=CURDATE())                                              AS cuentas_hoy,
    (SELECT COUNT(*) FROM usuarios  WHERE rol='usuario' AND DATE(creado_en)=CURDATE())                            AS usuarios_hoy,
    (SELECT COUNT(*) FROM movimientos WHERE DATE(creado_en)=CURDATE())                                            AS transacciones_hoy,
    (SELECT COUNT(*) FROM movimientos WHERE tipo='DEP' AND DATE(creado_en)=CURDATE())                              AS depositos_hoy,
    (SELECT COUNT(*) FROM movimientos WHERE tipo='RET' AND DATE(creado_en)=CURDATE())                              AS retiros_hoy,
    (SELECT IFNULL(SUM(monto),0) FROM movimientos WHERE tipo='DEP' AND DATE(creado_en)=CURDATE())                  AS monto_dep_hoy,
    (SELECT IFNULL(SUM(monto),0) FROM movimientos WHERE tipo='RET' AND DATE(creado_en)=CURDATE())                  AS monto_ret_hoy;
END $$
DELIMITER ;
