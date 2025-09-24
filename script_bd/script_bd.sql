-- 1) Eliminar la tabla si existe
-- DROP TABLE IF EXISTS usuarios;
-- 1) Crear tabla de usuarios
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre   VARCHAR(80)  NOT NULL,
  apellido VARCHAR(80)  NOT NULL,
  correo   VARCHAR(120) UNIQUE NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  rol ENUM('admin','cajero','usuario') NOT NULL DEFAULT 'usuario',
  estado CHAR(1) NOT NULL DEFAULT 'V',
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP
                  ON UPDATE CURRENT_TIMESTAMP,
  CHECK (estado IN ('V','I','C'))      -- V=VIGENTE, I=INACTIVO, C=CANCELADO
);

-- 3) Eliminar la tabla si existe
-- DROP TABLE IF EXISTS cuentas;

-- 3.1) Crear tabla de cuentas
CREATE TABLE IF NOT EXISTS cuentas (
  id             BIGINT AUTO_INCREMENT PRIMARY KEY,
  numero_cuenta  VARCHAR(20)  NOT NULL,
  nombre_cuenta  VARCHAR(120) NOT NULL,
  dpi            VARCHAR(20)  NOT NULL,
  saldo          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  estado         CHAR(1) NOT NULL DEFAULT 'V',  -- V=vigente, I=inactivo, C=cancelado
  creado_en      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT uq_cuentas_numero UNIQUE (numero_cuenta),
  CONSTRAINT chk_cuentas_estado CHECK (estado IN ('V','I','C')),
  CONSTRAINT chk_cuentas_saldo  CHECK (saldo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- relacionar cuenta con usuarios
ALTER TABLE usuarios
  ADD COLUMN cuenta_id BIGINT NULL AFTER estado,
  ADD CONSTRAINT fk_usuarios_cuenta
    FOREIGN KEY (cuenta_id) REFERENCES cuentas(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  ADD UNIQUE KEY uq_usuarios_cuenta (cuenta_id);  -- permite múltiples NULL


-- 4) Eliminar la tabla si existe
-- DROP TABLE IF EXISTS movimientos;

-- 4.1) Crear tabla de movimientos
CREATE TABLE IF NOT EXISTS movimientos (
  id              BIGINT AUTO_INCREMENT PRIMARY KEY,
  cuenta_id       BIGINT NOT NULL,
  tipo            ENUM('DEP','RET') NOT NULL,   -- DEP=depósito, RET=retiro
  monto           DECIMAL(14,2) NOT NULL,
  saldo_anterior  DECIMAL(14,2) NOT NULL,
  saldo_nuevo     DECIMAL(14,2) NOT NULL,
  referencia      VARCHAR(180) NULL,
  creado_en       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mov_cuenta
    FOREIGN KEY (cuenta_id) REFERENCES cuentas(id)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT chk_mov_monto CHECK (monto > 0),
  CONSTRAINT chk_mov_saldos CHECK (saldo_nuevo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


-- Tabla de cuentas de terceros por usuario
DROP TABLE IF EXISTS cuentas_terceros;

CREATE TABLE cuentas_terceros (
  id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,            -- coincide con usuarios.id
  cuenta_id  BIGINT NOT NULL,         -- coincide con cuentas.id
  alias      VARCHAR(80) NOT NULL,
  monto_max  DECIMAL(14,2) NOT NULL DEFAULT 0.00,  -- tope por operación
  max_diarias INT NOT NULL DEFAULT 0,              -- 0 = sin límite
  creado_en  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

  UNIQUE KEY uq_usuario_cuenta_tercero (usuario_id, cuenta_id),

  CONSTRAINT fk_ct_user   FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_ct_cuenta FOREIGN KEY (cuenta_id)  REFERENCES cuentas(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
)
ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;



