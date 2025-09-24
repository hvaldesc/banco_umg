-- === Crear base de datos (ejecuta todo este script en Workbench) ===
DROP DATABASE IF EXISTS banco_umg;
CREATE DATABASE banco_umg
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE banco_umg;
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 1) Cuentas
DROP TABLE IF EXISTS cuentas;
CREATE TABLE cuentas (
  id             BIGINT AUTO_INCREMENT PRIMARY KEY,
  numero_cuenta  VARCHAR(20)  NOT NULL,
  nombre_cuenta  VARCHAR(120) NOT NULL,
  dpi            VARCHAR(20)  NOT NULL,
  saldo          DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  estado         CHAR(1) NOT NULL DEFAULT 'V',
  creado_en      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_cuentas_numero (numero_cuenta),
  CHECK (estado IN ('V','I','C')),
  CHECK (saldo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2) Usuarios (ya con la FK a cuentas)
DROP TABLE IF EXISTS usuarios;
CREATE TABLE usuarios (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nombre   VARCHAR(80)  NOT NULL,
  apellido VARCHAR(80)  NOT NULL,
  correo   VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  rol ENUM('admin','cajero','usuario') NOT NULL DEFAULT 'usuario',
  estado CHAR(1) NOT NULL DEFAULT 'V',
  cuenta_id BIGINT NULL,
  creado_en TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_usuarios_correo (correo),
  UNIQUE KEY uq_usuarios_cuenta (cuenta_id),
  CONSTRAINT fk_usuarios_cuenta
    FOREIGN KEY (cuenta_id) REFERENCES cuentas(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CHECK (estado IN ('V','I','C'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3) Movimientos
DROP TABLE IF EXISTS movimientos;
CREATE TABLE movimientos (
  id              BIGINT AUTO_INCREMENT PRIMARY KEY,
  cuenta_id       BIGINT NOT NULL,
  tipo            ENUM('DEP','RET') NOT NULL,
  monto           DECIMAL(14,2) NOT NULL,
  saldo_anterior  DECIMAL(14,2) NOT NULL,
  saldo_nuevo     DECIMAL(14,2) NOT NULL,
  referencia      VARCHAR(180) NULL,
  creado_en       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_mov_cuenta
    FOREIGN KEY (cuenta_id) REFERENCES cuentas(id)
    ON UPDATE CASCADE ON DELETE RESTRICT,
  CHECK (monto > 0),
  CHECK (saldo_nuevo >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Cuentas de terceros
DROP TABLE IF EXISTS cuentas_terceros;
CREATE TABLE cuentas_terceros (
  id BIGINT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  usuario_id INT NOT NULL,
  cuenta_id  BIGINT NOT NULL,
  alias      VARCHAR(80) NOT NULL,
  monto_max  DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  max_diarias INT NOT NULL DEFAULT 0,
  creado_en  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_usuario_cuenta_tercero (usuario_id, cuenta_id),
  CONSTRAINT fk_ct_user   FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
    ON UPDATE CASCADE ON DELETE CASCADE,
  CONSTRAINT fk_ct_cuenta FOREIGN KEY (cuenta_id)  REFERENCES cuentas(id)
    ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
