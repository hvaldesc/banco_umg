
-- schema.sql (MySQL InnoDB)
CREATE DATABASE IF NOT EXISTS banca_en_linea CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE banca_en_linea;

-- Usuarios: admin, cashier, user
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(120) NOT NULL DEFAULT '',
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','cashier','user') NOT NULL,
  blocked TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Cuentas monetarias
CREATE TABLE IF NOT EXISTS accounts (
  account_no VARCHAR(32) PRIMARY KEY,
  account_name VARCHAR(120) NOT NULL,
  dpi VARCHAR(20) NOT NULL,
  balance DECIMAL(14,2) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Relación usuario(cliente) -> cuenta propia (uno a uno)
CREATE TABLE IF NOT EXISTS user_account (
  user_id INT NOT NULL UNIQUE,
  account_no VARCHAR(32) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (account_no) REFERENCES accounts(account_no)
) ENGINE=InnoDB;

-- Cuentas de terceros registradas por cada usuario
CREATE TABLE IF NOT EXISTS third_party_accounts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  target_account_no VARCHAR(32) NOT NULL,
  alias VARCHAR(80) NOT NULL,
  max_amount DECIMAL(14,2) NOT NULL,
  max_tx_per_day INT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (target_account_no) REFERENCES accounts(account_no)
) ENGINE=InnoDB;

-- Transacciones (depósitos, retiros, transferencias)
CREATE TABLE IF NOT EXISTS transactions (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  type ENUM('deposit','withdraw','transfer') NOT NULL,
  account_from VARCHAR(32) NULL,
  account_to VARCHAR(32) NULL,
  amount DECIMAL(14,2) NOT NULL,
  detail VARCHAR(255) NOT NULL DEFAULT '',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (created_at),
  FOREIGN KEY (account_from) REFERENCES accounts(account_no),
  FOREIGN KEY (account_to) REFERENCES accounts(account_no)
) ENGINE=InnoDB;

DELIMITER $$

-- Crear cuenta (cajero)
DROP PROCEDURE IF EXISTS sp_create_account $$
CREATE PROCEDURE sp_create_account(IN p_name VARCHAR(120), IN p_account_no VARCHAR(32), IN p_dpi VARCHAR(20), IN p_initial DECIMAL(14,2))
BEGIN
  IF EXISTS(SELECT 1 FROM accounts WHERE account_no = p_account_no) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cuenta ya existe';
  END IF;
  INSERT INTO accounts(account_no, account_name, dpi, balance) VALUES(p_account_no, p_name, p_dpi, 0);
  IF p_initial > 0 THEN
    UPDATE accounts SET balance = balance + p_initial WHERE account_no = p_account_no;
    INSERT INTO transactions(type, account_from, account_to, amount, detail)
      VALUES('deposit', NULL, p_account_no, p_initial, 'Depósito inicial');
  END IF;
END $$

-- Depósito (cajero)
DROP PROCEDURE IF EXISTS sp_deposit $$
CREATE PROCEDURE sp_deposit(IN p_account_no VARCHAR(32), IN p_amount DECIMAL(14,2))
BEGIN
  IF NOT EXISTS(SELECT 1 FROM accounts WHERE account_no = p_account_no) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cuenta no existe';
  END IF;
  IF p_amount <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Monto inválido';
  END IF;
  START TRANSACTION;
    UPDATE accounts SET balance = balance + p_amount WHERE account_no = p_account_no;
    INSERT INTO transactions(type, account_from, account_to, amount, detail)
      VALUES('deposit', NULL, p_account_no, p_amount, 'Depósito cajero');
  COMMIT;
END $$

-- Retiro (cajero)
DROP PROCEDURE IF EXISTS sp_withdraw $$
CREATE PROCEDURE sp_withdraw(IN p_account_no VARCHAR(32), IN p_amount DECIMAL(14,2))
BEGIN
  DECLARE v_balance DECIMAL(14,2);
  IF NOT EXISTS(SELECT 1 FROM accounts WHERE account_no = p_account_no) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cuenta no existe';
  END IF;
  IF p_amount <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Monto inválido';
  END IF;
  SELECT balance INTO v_balance FROM accounts WHERE account_no = p_account_no FOR UPDATE;
  IF v_balance < p_amount THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Fondos insuficientes';
  END IF;
  START TRANSACTION;
    UPDATE accounts SET balance = balance - p_amount WHERE account_no = p_account_no;
    INSERT INTO transactions(type, account_from, account_to, amount, detail)
      VALUES('withdraw', p_account_no, NULL, p_amount, 'Retiro cajero');
  COMMIT;
END $$

-- Registrar usuario (cliente) validando cuenta y DPI únicos
DROP PROCEDURE IF EXISTS sp_register_user $$
CREATE PROCEDURE sp_register_user(IN p_account_no VARCHAR(32), IN p_email VARCHAR(190), IN p_dpi VARCHAR(20), IN p_password_hash VARCHAR(255))
BEGIN
  DECLARE v_dpi VARCHAR(20);
  IF EXISTS(SELECT 1 FROM users WHERE email = p_email) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Correo ya registrado';
  END IF;
  SELECT dpi INTO v_dpi FROM accounts WHERE account_no = p_account_no;
  IF v_dpi IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cuenta no existe';
  END IF;
  IF v_dpi <> p_dpi THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'DPI no coincide';
  END IF;
  IF EXISTS(SELECT 1 FROM user_account WHERE account_no = p_account_no) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Ya hay un usuario para esta cuenta';
  END IF;
  INSERT INTO users(full_name,email,password_hash,role,blocked) VALUES('', p_email, p_password_hash, 'user', 0);
  INSERT INTO user_account(user_id, account_no) VALUES(LAST_INSERT_ID(), p_account_no);
END $$

-- Agregar cuenta de tercero (usuario)
DROP PROCEDURE IF EXISTS sp_add_third $$
CREATE PROCEDURE sp_add_third(IN p_user_id INT, IN p_target VARCHAR(32), IN p_alias VARCHAR(80), IN p_max_amount DECIMAL(14,2), IN p_max_tx INT)
BEGIN
  IF NOT EXISTS(SELECT 1 FROM accounts WHERE account_no = p_target) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Cuenta destino no existe';
  END IF;
  IF p_max_amount <= 0 OR p_max_tx <= 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Límites inválidos';
  END IF;
  INSERT INTO third_party_accounts(user_id, target_account_no, alias, max_amount, max_tx_per_day)
  VALUES(p_user_id, p_target, p_alias, p_max_amount, p_max_tx);
END $$

-- Transferencia a tercero con validaciones y límites por día
DROP PROCEDURE IF EXISTS sp_transfer $$
CREATE PROCEDURE sp_transfer(IN p_user_id INT, IN p_third_id INT, IN p_amount DECIMAL(14,2))
BEGIN
  DECLARE v_from_acc VARCHAR(32);
  DECLARE v_to_acc VARCHAR(32);
  DECLARE v_max_amount DECIMAL(14,2);
  DECLARE v_max_tx INT;
  DECLARE v_balance DECIMAL(14,2);
  DECLARE v_today_count INT;

  IF p_amount <= 0 THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Monto inválido'; END IF;

  SELECT a.account_no INTO v_from_acc
  FROM user_account ua JOIN accounts a ON ua.account_no=a.account_no
  WHERE ua.user_id = p_user_id;

  IF v_from_acc IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Usuario sin cuenta'; END IF;

  SELECT target_account_no, max_amount, max_tx_per_day INTO v_to_acc, v_max_amount, v_max_tx
  FROM third_party_accounts WHERE id = p_third_id AND user_id = p_user_id;

  IF v_to_acc IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Tercero no válido'; END IF;
  IF p_amount > v_max_amount THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Excede monto máximo'; END IF;

  SELECT COUNT(*) INTO v_today_count FROM transactions
  WHERE type='transfer' AND account_from=v_from_acc AND account_to=v_to_acc AND DATE(created_at)=CURRENT_DATE();

  IF v_today_count >= v_max_tx THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Excede cantidad diaria'; END IF;

  SELECT balance INTO v_balance FROM accounts WHERE account_no = v_from_acc FOR UPDATE;
  IF v_balance < p_amount THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='Fondos insuficientes'; END IF;

  START TRANSACTION;
    UPDATE accounts SET balance = balance - p_amount WHERE account_no = v_from_acc;
    UPDATE accounts SET balance = balance + p_amount WHERE account_no = v_to_acc;
    INSERT INTO transactions(type, account_from, account_to, amount, detail)
      VALUES('transfer', v_from_acc, v_to_acc, p_amount, 'Transferencia a tercero');
  COMMIT;
END $$

-- Estado de cuenta por usuario
DROP PROCEDURE IF EXISTS sp_account_statement $$
CREATE PROCEDURE sp_account_statement(IN p_user_id INT)
BEGIN
  DECLARE v_acc VARCHAR(32);
  SELECT account_no INTO v_acc FROM user_account WHERE user_id = p_user_id;
  SELECT created_at, type,
    CASE
      WHEN type='deposit' THEN CONCAT('Depósito a ', account_to)
      WHEN type='withdraw' THEN CONCAT('Retiro de ', account_from)
      WHEN type='transfer' THEN CONCAT('Transferencia ', account_from,' → ',account_to)
      ELSE 'Operación'
    END AS detail,
    CASE
      WHEN type='withdraw' THEN -amount
      WHEN type='transfer' AND account_from=v_acc THEN -amount
      ELSE amount
    END AS amount
  FROM transactions
  WHERE (account_from = v_acc OR account_to = v_acc)
  ORDER BY created_at DESC;
END $$

-- Estadísticas (hoy)
DROP PROCEDURE IF EXISTS sp_admin_stats $$
CREATE PROCEDURE sp_admin_stats(IN p_date DATE)
BEGIN
  SELECT
    (SELECT COUNT(*) FROM accounts WHERE DATE(created_at)=p_date) AS accounts_today,
    (SELECT COUNT(*) FROM users WHERE role='user' AND DATE(created_at)=p_date) AS users_today,
    (SELECT COUNT(*) FROM transactions WHERE DATE(created_at)=p_date) AS tx_today,
    (SELECT COUNT(*) FROM transactions WHERE type='deposit' AND DATE(created_at)=p_date) AS deposits_today,
    (SELECT COUNT(*) FROM transactions WHERE type='withdraw' AND DATE(created_at)=p_date) AS withdrawals_today;
END $$

DROP PROCEDURE IF EXISTS sp_admin_sums $$
CREATE PROCEDURE sp_admin_sums(IN p_date DATE)
BEGIN
  SELECT
    (SELECT IFNULL(SUM(amount),0) FROM transactions WHERE type='deposit'  AND DATE(created_at)=p_date) AS total_deposits,
    (SELECT IFNULL(SUM(amount),0) FROM transactions WHERE type='withdraw' AND DATE(created_at)=p_date) AS total_withdrawals;
END $$

DELIMITER ;

-- Usuario administrador inicial (cambiar clave)
INSERT INTO users(full_name,email,password_hash,role,blocked)
VALUES('Admin','admin@umg.edu', CONCAT('$2y$10$','abcdefghijklmnopqrstuv123456789012345678901234567890'), 'admin', 0)
ON DUPLICATE KEY UPDATE email=email;

-- Nota: Reemplaza el password_hash anterior por uno real generado con PHP password_hash().
