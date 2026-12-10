-- MiniShop — PHPLab03
-- Chạy toàn bộ file này trong phpMyAdmin (tab SQL) hoặc:
--   mysql -u root -p < database/schema.sql
 
CREATE DATABASE IF NOT EXISTS phplab03_minishop
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE phplab03_minishop;
 
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS users;
 
-- Bảng người dùng: KHÔNG có cột password, chỉ lưu bản băm.
CREATE TABLE users (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username      VARCHAR(30)  NOT NULL UNIQUE,
  email         VARCHAR(120) NOT NULL UNIQUE,
  full_name     VARCHAR(100) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','user') NOT NULL DEFAULT 'user',
  avatar        VARCHAR(100) NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
 
CREATE TABLE products (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(120) NOT NULL,
  price       INT UNSIGNED NOT NULL,          -- đơn vị: đồng
  qty         INT UNSIGNED NOT NULL DEFAULT 0,
  image       VARCHAR(100) NULL,              -- tên file ngẫu nhiên trong uploads/products
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_user FOREIGN KEY (created_by)
    REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;
 
-- Tài khoản mẫu (chỉ dùng để học):
--   admin   / Admin@123    (role admin)
--   student / Student@123  (role user)
INSERT INTO users (username, email, full_name, password_hash, role) VALUES
 ('admin',   'admin@minishop.local',   'Quản trị viên', '$2y$10$VVq/J8X3kX0uE79cXQyIE.1REOf8VRq15P0.VZkeuJyy2FL3ysLXi', 'admin'),
 ('student', 'student@minishop.local', 'Nguyễn Văn An', '$2y$10$eURdaH/XX5O4Wf/BZgFoT.b2IQYlRss7kCyINPF4l.tIUNhghE7Wm', 'user');
 
INSERT INTO products (name, price, qty, created_by) VALUES
 ('Bàn phím cơ K87',          890000, 12, 1),
 ('Chuột không dây M330',     350000, 30, 1),
 ('Tai nghe Bluetooth H2',   1250000,  8, 1),
 ('Webcam Full HD C920',     1590000,  5, 1),
 ('Ổ cứng SSD 512GB',        1150000, 20, 1),
 ('Đế tản nhiệt laptop',      290000, 15, 1),
 ('Hub USB-C 6 in 1',         520000, 25, 1),
 ('Loa mini Bluetooth S1',    450000,  0, 1);
