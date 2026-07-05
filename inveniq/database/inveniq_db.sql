-- ============================================================
-- InvenIQ — AI Powered Inventory Intelligence Tool
-- Database schema + dummy data
-- Import this file in phpMyAdmin into a NEW database named: inveniq_db
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS ai_predictions;
DROP TABLE IF EXISTS sales;
DROP TABLE IF EXISTS inventory_transactions;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------
-- users
-- -----------------------------
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin','manager','staff') NOT NULL DEFAULT 'staff',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Passwords below are bcrypt hashes (work with PHP password_verify)
-- admin@inveniq.local  / admin123
-- manager@inveniq.local / manager123
INSERT INTO users (name,email,password,role) VALUES
('Admin','admin@inveniq.local','$2b$10$voEIMAzZcQ/ewFX/8AuWQ.SnsB.8rZ8L/U.0jKEFmyGK7Ek7mJ7oy','admin'),
('Store Manager','manager@inveniq.local','$2b$10$8pD8p4YzE31y7oFqJ3A5kOBX0Nk7ISlE7sFK4w8MyBTBWgbHwiF0q','manager');

-- -----------------------------
-- categories
-- -----------------------------
CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  description VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO categories (name,description) VALUES
('Electronics','Phones, accessories, gadgets'),
('Apparel','Clothing & accessories'),
('Groceries','Daily essentials & food items'),
('Stationery','Office and study supplies'),
('Home & Kitchen','Household products'),
('Health & Beauty','Personal care');

-- -----------------------------
-- suppliers
-- -----------------------------
CREATE TABLE suppliers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(150) DEFAULT NULL,
  phone VARCHAR(40) DEFAULT NULL,
  address VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO suppliers (name,email,phone,address) VALUES
('Acme Distributors','sales@acme.io','+91 98100 11111','Mumbai'),
('Nova Wholesale','contact@nova.co','+91 98200 22222','Bengaluru'),
('Globex Traders','hello@globex.in','+91 98300 33333','Delhi'),
('Initech Supply','team@initech.com','+91 98400 44444','Hyderabad');

-- -----------------------------
-- products
-- -----------------------------
CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  sku VARCHAR(60) NOT NULL UNIQUE,
  barcode VARCHAR(60) DEFAULT NULL,
  category_id INT DEFAULT NULL,
  supplier_id INT DEFAULT NULL,
  cost_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  sell_price DECIMAL(10,2) NOT NULL DEFAULT 0,
  stock INT NOT NULL DEFAULT 0,
  reorder_level INT NOT NULL DEFAULT 5,
  max_threshold INT NOT NULL DEFAULT 100,
  warehouse VARCHAR(60) DEFAULT 'Main',
  expiry_date DATE DEFAULT NULL,
  image VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT NULL,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO products (name,sku,barcode,category_id,supplier_id,cost_price,sell_price,stock,reorder_level,max_threshold,warehouse) VALUES
('Wireless Earbuds Pro','SKU-EAR-001','890011110001',1,1,1200,1999,8,10,80,'Main'),
('USB-C Fast Charger 25W','SKU-CHG-002','890011110002',1,2,400,799,55,15,120,'Main'),
('Bluetooth Speaker Mini','SKU-SPK-003','890011110003',1,1,900,1599,3,8,60,'Main'),
('Cotton T-Shirt (M)','SKU-TSH-101','890011110101',2,3,180,499,42,20,200,'Main'),
('Denim Jeans (32)','SKU-JEA-102','890011110102',2,3,650,1499,12,10,80,'Main'),
('Athletic Socks (3-pk)','SKU-SOC-103','890011110103',2,3,90,249,210,30,150,'Main'),
('Basmati Rice 5kg','SKU-RIC-201','890011110201',3,4,420,599,28,10,100,'Main'),
('Olive Oil 1L','SKU-OIL-202','890011110202',3,4,520,799,6,8,40,'Main'),
('Roasted Coffee Beans 500g','SKU-COF-203','890011110203',3,2,380,650,18,10,60,'Main'),
('A5 Notebook','SKU-NTB-301','890011110301',4,2,40,99,140,40,300,'Main'),
('Ballpoint Pen (10-pk)','SKU-PEN-302','890011110302',4,2,55,149,80,30,250,'Main'),
('Desk Organizer','SKU-DSK-303','890011110303',4,1,210,499,4,5,40,'Main'),
('Stainless Steel Bottle','SKU-BTL-401','890011110401',5,3,180,449,33,15,90,'Main'),
('Non-stick Frying Pan','SKU-PAN-402','890011110402',5,1,520,999,9,8,40,'Main'),
('LED Desk Lamp','SKU-LMP-403','890011110403',5,2,380,849,15,10,60,'Main');

-- -----------------------------
-- inventory_transactions
-- -----------------------------
CREATE TABLE inventory_transactions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  type ENUM('IN','OUT') NOT NULL,
  quantity INT NOT NULL,
  note VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed: ~6 months of OUT transactions to give AI engine data to learn from
INSERT INTO inventory_transactions (product_id,type,quantity,note,created_at) VALUES
(1,'IN',50,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(2,'IN',150,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(3,'IN',40,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(4,'IN',120,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(5,'IN',60,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(6,'IN',300,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(7,'IN',80,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(8,'IN',40,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(9,'IN',60,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(10,'IN',200,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(11,'IN',150,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(12,'IN',30,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(13,'IN',80,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(14,'IN',40,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
(15,'IN',60,'Initial stock', DATE_SUB(NOW(), INTERVAL 180 DAY)),
-- Fast movers
(2,'OUT',5,'Sale',DATE_SUB(NOW(), INTERVAL 120 DAY)),
(2,'OUT',8,'Sale',DATE_SUB(NOW(), INTERVAL 90 DAY)),
(2,'OUT',10,'Sale',DATE_SUB(NOW(), INTERVAL 60 DAY)),
(2,'OUT',12,'Sale',DATE_SUB(NOW(), INTERVAL 30 DAY)),
(2,'OUT',15,'Sale',DATE_SUB(NOW(), INTERVAL 10 DAY)),
(4,'OUT',8,'Sale',DATE_SUB(NOW(), INTERVAL 100 DAY)),
(4,'OUT',12,'Sale',DATE_SUB(NOW(), INTERVAL 70 DAY)),
(4,'OUT',18,'Sale',DATE_SUB(NOW(), INTERVAL 40 DAY)),
(4,'OUT',20,'Sale',DATE_SUB(NOW(), INTERVAL 15 DAY)),
(6,'OUT',20,'Sale',DATE_SUB(NOW(), INTERVAL 80 DAY)),
(6,'OUT',25,'Sale',DATE_SUB(NOW(), INTERVAL 50 DAY)),
(6,'OUT',30,'Sale',DATE_SUB(NOW(), INTERVAL 20 DAY)),
(10,'OUT',15,'Sale',DATE_SUB(NOW(), INTERVAL 100 DAY)),
(10,'OUT',20,'Sale',DATE_SUB(NOW(), INTERVAL 70 DAY)),
(10,'OUT',25,'Sale',DATE_SUB(NOW(), INTERVAL 40 DAY)),
(10,'OUT',30,'Sale',DATE_SUB(NOW(), INTERVAL 10 DAY)),
-- Shortage candidates (heavy outflow → low stock)
(1,'OUT',12,'Sale',DATE_SUB(NOW(), INTERVAL 80 DAY)),
(1,'OUT',15,'Sale',DATE_SUB(NOW(), INTERVAL 45 DAY)),
(1,'OUT',15,'Sale',DATE_SUB(NOW(), INTERVAL 12 DAY)),
(3,'OUT',10,'Sale',DATE_SUB(NOW(), INTERVAL 70 DAY)),
(3,'OUT',12,'Sale',DATE_SUB(NOW(), INTERVAL 35 DAY)),
(3,'OUT',15,'Sale',DATE_SUB(NOW(), INTERVAL 8 DAY)),
(8,'OUT',8,'Sale',DATE_SUB(NOW(), INTERVAL 60 DAY)),
(8,'OUT',12,'Sale',DATE_SUB(NOW(), INTERVAL 30 DAY)),
(8,'OUT',14,'Sale',DATE_SUB(NOW(), INTERVAL 5 DAY)),
(12,'OUT',6,'Sale',DATE_SUB(NOW(), INTERVAL 60 DAY)),
(12,'OUT',10,'Sale',DATE_SUB(NOW(), INTERVAL 30 DAY)),
(12,'OUT',10,'Sale',DATE_SUB(NOW(), INTERVAL 7 DAY)),
-- Steady movers
(5,'OUT',8,'Sale',DATE_SUB(NOW(), INTERVAL 90 DAY)),
(5,'OUT',12,'Sale',DATE_SUB(NOW(), INTERVAL 45 DAY)),
(5,'OUT',8,'Sale',DATE_SUB(NOW(), INTERVAL 15 DAY)),
(7,'OUT',10,'Sale',DATE_SUB(NOW(), INTERVAL 60 DAY)),
(7,'OUT',12,'Sale',DATE_SUB(NOW(), INTERVAL 30 DAY)),
(7,'OUT',10,'Sale',DATE_SUB(NOW(), INTERVAL 5 DAY)),
(9,'OUT',8,'Sale',DATE_SUB(NOW(), INTERVAL 70 DAY)),
(9,'OUT',12,'Sale',DATE_SUB(NOW(), INTERVAL 35 DAY)),
(9,'OUT',12,'Sale',DATE_SUB(NOW(), INTERVAL 10 DAY)),
(13,'OUT',10,'Sale',DATE_SUB(NOW(), INTERVAL 90 DAY)),
(13,'OUT',12,'Sale',DATE_SUB(NOW(), INTERVAL 40 DAY)),
(13,'OUT',15,'Sale',DATE_SUB(NOW(), INTERVAL 10 DAY)),
(14,'OUT',6,'Sale',DATE_SUB(NOW(), INTERVAL 60 DAY)),
(14,'OUT',10,'Sale',DATE_SUB(NOW(), INTERVAL 25 DAY)),
(15,'OUT',8,'Sale',DATE_SUB(NOW(), INTERVAL 50 DAY)),
(15,'OUT',12,'Sale',DATE_SUB(NOW(), INTERVAL 18 DAY)),
-- Dead stock candidate: product 11 has no recent sales (just initial)
(11,'OUT',5,'Sale',DATE_SUB(NOW(), INTERVAL 170 DAY));

-- -----------------------------
-- sales (mirror of OUT transactions for reporting)
-- -----------------------------
CREATE TABLE sales (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  total_amount DECIMAL(12,2) NOT NULL,
  sale_date DATE NOT NULL,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO sales (product_id, quantity, unit_price, total_amount, sale_date)
SELECT t.product_id, t.quantity, p.sell_price, t.quantity * p.sell_price, DATE(t.created_at)
FROM inventory_transactions t JOIN products p ON p.id = t.product_id
WHERE t.type = 'OUT';

-- -----------------------------
-- ai_predictions
-- -----------------------------
CREATE TABLE ai_predictions (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  classification VARCHAR(30) NOT NULL,
  forecast_qty INT NOT NULL DEFAULT 0,
  reorder_qty INT NOT NULL DEFAULT 0,
  confidence INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------
-- notifications
-- -----------------------------
CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(30) NOT NULL,
  message VARCHAR(255) NOT NULL,
  product_id INT DEFAULT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO notifications (type,message,product_id) VALUES
('SHORTAGE','Low stock on Wireless Earbuds Pro — reorder recommended.',1),
('SHORTAGE','Low stock on Bluetooth Speaker Mini — reorder recommended.',3),
('DEAD','Dead stock: Ballpoint Pen (10-pk) has minimal recent sales.',11);
