USE banco_umg;

DELIMITER $$
DROP PROCEDURE IF EXISTS sp_usuario_estado_cuenta $$
CREATE PROCEDURE sp_usuario_estado_cuenta(
  IN p_usuario_id INT,
  IN p_desde DATE,
  IN p_hasta DATE
)
BEGIN
  DECLARE v_cuenta_id BIGINT;
  SELECT cuenta_id INTO v_cuenta_id
  FROM usuarios WHERE id = p_usuario_id LIMIT 1;

  SELECT
    m.creado_en AS fecha,
    CASE WHEN m.tipo='DEP' THEN 'CRE'
         WHEN m.tipo='RET' THEN 'DEB'
         ELSE m.tipo END AS descripcion,
    CASE WHEN m.tipo='DEP' THEN m.monto ELSE NULL END AS credito,
    CASE WHEN m.tipo='RET' THEN m.monto ELSE NULL END AS debito,
    m.saldo_nuevo
  FROM movimientos m
  WHERE m.cuenta_id = v_cuenta_id
    AND (p_desde IS NULL OR DATE(m.creado_en) >= p_desde)
    AND (p_hasta IS NULL OR DATE(m.creado_en) <= p_hasta)
  ORDER BY m.creado_en DESC, m.id DESC;
END $$
DELIMITER ;
