-- MINASA E-COMMERCE (v2: cart + stock + customers + invoice)
-- phpMyAdmin > Import e ei file upload korle database + sob table toiri hobe.
-- Age v1 import kore thakle: phpMyAdmin e minasa_db DROP kore abar ei file import koro.

CREATE DATABASE IF NOT EXISTS minasa_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE minasa_db;

CREATE TABLE IF NOT EXISTS admins (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Customer account (registration / login)
CREATE TABLE IF NOT EXISTS customers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  phone VARCHAR(30) NOT NULL,
  address TEXT NULL,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_code VARCHAR(60) NOT NULL UNIQUE,
  name VARCHAR(200) NOT NULL,
  description TEXT NULL,
  price DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,               -- stock management
  category_id INT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id)
    REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_images (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  image_url VARCHAR(500) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_images_product FOREIGN KEY (product_id)
    REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Order header: ek order e onek item thakte pare (order_items)
CREATE TABLE IF NOT EXISTS orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT NULL,                        -- guest order hole NULL
  customer_name VARCHAR(150) NOT NULL,
  customer_phone VARCHAR(30) NOT NULL,
  customer_address TEXT NOT NULL,
  subtotal DECIMAL(10,2) NOT NULL DEFAULT 0,
  delivery_charge DECIMAL(10,2) NOT NULL DEFAULT 0,
  total_amount DECIMAL(10,2) NOT NULL DEFAULT 0,
  status ENUM('new','confirmed','shipped','done','cancelled') NOT NULL DEFAULT 'new',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id)
    REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NULL,
  product_code VARCHAR(60) NOT NULL,           -- order er somoyer copy (product pore delete/edit hole-o invoice thik thake)
  product_name VARCHAR(200) NOT NULL,
  unit_price DECIMAL(10,2) NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  line_total DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_orderitems_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS store_settings (
  id INT PRIMARY KEY DEFAULT 1,
  delivery_charge DECIMAL(10,2) NOT NULL DEFAULT 60,
  delivery_message TEXT NULL,
  hero_title VARCHAR(255) NULL,
  hero_subtitle TEXT NULL,
  hero_image_url VARCHAR(500) NULL
) ENGINE=InnoDB;

INSERT IGNORE INTO store_settings (id, delivery_charge, delivery_message, hero_title, hero_subtitle)
VALUES (1, 60,
  'Delivery charge: ৳60 (inside Dhaka). We will confirm exact charge for your area when we contact you.',
  'আপনার পছন্দের পণ্য, এক জায়গায়',
  'Browse, add to cart, and place your order.');

CREATE TABLE IF NOT EXISTS offer_pages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(120) NOT NULL UNIQUE,
  title VARCHAR(200) NOT NULL,
  banner_text VARCHAR(255) NULL,
  banner_color VARCHAR(20) DEFAULT '#3f1d61',
  banner_text_color VARCHAR(20) DEFAULT '#ffffff',
  tag VARCHAR(80) NULL,
  footer_text TEXT NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS offer_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  offer_page_id INT NOT NULL,
  product_id INT NOT NULL,
  offer_price DECIMAL(10,2) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  CONSTRAINT fk_offeritems_page FOREIGN KEY (offer_page_id) REFERENCES offer_pages(id) ON DELETE CASCADE,
  CONSTRAINT fk_offeritems_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;
