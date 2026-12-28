-- Canteen Pre-Order System
-- Import this file in phpMyAdmin (XAMPP) to create the database.

CREATE DATABASE IF NOT EXISTS canteen_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE canteen_db;

-- Drop in reverse foreign-key order so this file can be imported again.
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS menu_items;
DROP TABLE IF EXISTS time_slots;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

-- Students and staff share this table. login_id is student ID or staff ID.
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  login_id VARCHAR(30) NOT NULL UNIQUE,
  role ENUM('student', 'staff') NOT NULL DEFAULT 'student',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL
) ENGINE=InnoDB;

-- is_available = 0 means sold out. is_hidden = 1 means staff hid the item.
CREATE TABLE menu_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  image VARCHAR(255) NOT NULL DEFAULT 'default.svg',
  is_veg TINYINT(1) NOT NULL DEFAULT 1,
  is_special TINYINT(1) NOT NULL DEFAULT 0,
  is_available TINYINT(1) NOT NULL DEFAULT 1,
  is_hidden TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT fk_menu_category
    FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

CREATE TABLE time_slots (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slot_time TIME NOT NULL,
  max_orders INT NOT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- token_no starts at 1 each day. UNIQUE stops two orders sharing a token on the same date.
CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  slot_id INT NOT NULL,
  order_date DATE NOT NULL,
  token_no INT NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  status ENUM('Pending', 'Preparing', 'Ready', 'Collected', 'Cancelled') NOT NULL DEFAULT 'Pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uniq_date_token (order_date, token_no),
  CONSTRAINT fk_order_user
    FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_order_slot
    FOREIGN KEY (slot_id) REFERENCES time_slots(id)
) ENGINE=InnoDB;

-- price_at_order stores the price at the time of purchase.
CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  item_id INT NOT NULL,
  quantity INT NOT NULL,
  price_at_order DECIMAL(8,2) NOT NULL,
  CONSTRAINT fk_oi_order
    FOREIGN KEY (order_id) REFERENCES orders(id),
  CONSTRAINT fk_oi_item
    FOREIGN KEY (item_id) REFERENCES menu_items(id)
) ENGINE=InnoDB;

-- One rating per collected order.
CREATE TABLE feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL UNIQUE,
  rating TINYINT NOT NULL,
  comment VARCHAR(500) DEFAULT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_feedback_order
    FOREIGN KEY (order_id) REFERENCES orders(id)
) ENGINE=InnoDB;

-- Sample categories
INSERT INTO categories (name) VALUES
  ('Breakfast'),
  ('Meals'),
  ('Snacks'),
  ('Beverages'),
  ('Desserts');

-- 10 sample menu items. Images are SVG files in uploads/.
INSERT INTO menu_items (category_id, name, price, image, is_veg, is_special, is_available, is_hidden) VALUES
  (1, 'Masala Dosa',        40.00, 'masala-dosa.svg',     1, 1, 1, 0),
  (1, 'Idli Sambar',        30.00, 'idli-sambar.svg',     1, 0, 1, 0),
  (1, 'Veg Poha',           25.00, 'veg-poha.svg',        1, 1, 1, 0),
  (2, 'Veg Thali',          80.00, 'veg-thali.svg',       1, 1, 1, 0),
  (2, 'Chicken Biryani',   120.00, 'chicken-biryani.svg', 0, 1, 1, 0),
  (3, 'Samosa (2 pcs)',     20.00, 'samosa.svg',          1, 0, 1, 0),
  (3, 'Veg Sandwich',       45.00, 'veg-sandwich.svg',    1, 0, 1, 0),
  (4, 'Masala Chai',        15.00, 'masala-chai.svg',     1, 0, 1, 0),
  (4, 'Cold Coffee',        40.00, 'cold-coffee.svg',     1, 0, 0, 0),
  (5, 'Gulab Jamun (2 pcs)',35.00, 'gulab-jamun.svg',     1, 0, 1, 0);

-- Pickup slots. Cold Coffee is sold out above so you can test the disabled card later.
INSERT INTO time_slots (slot_time, max_orders, is_active) VALUES
  ('12:00:00', 20, 1),
  ('12:30:00', 20, 1),
  ('13:00:00', 15, 1),
  ('13:30:00', 15, 1),
  ('14:00:00', 10, 1),
  ('16:00:00', 15, 1),
  ('17:00:00', 15, 1),
  ('18:00:00', 10, 1);
