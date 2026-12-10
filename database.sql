-- =====================================================================
-- Ashesimart database
-- Import this file in phpMyAdmin (Import tab) or with:
--     mysql -u root -p < database.sql
--
-- Tables:
--   users        -> everyone who logs in (buyer, vendor, admin)
--   shops        -> one shop per vendor
--   products     -> items listed by a shop
--   orders       -> one order = one buyer buying from ONE shop
--   order_items  -> the individual products inside an order
--
-- Note: the shopping cart is NOT a table. It is kept in the PHP session
-- ($_SESSION['cart']) until the buyer checks out. Only real orders are saved.
-- =====================================================================

DROP DATABASE IF EXISTS ashesimart;
CREATE DATABASE ashesimart CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE ashesimart;

-- ---------------------------------------------------------------------
-- USERS
-- role decides what each person can do in the app.
-- password_hash stores the result of PHP's password_hash(), never the
-- plain password. It is VARCHAR(255) because PHP recommends that length.
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(100) NOT NULL,
    email         VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role          ENUM('buyer', 'vendor', 'admin') NOT NULL DEFAULT 'buyer',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ---------------------------------------------------------------------
-- SHOPS
-- vendor_id is UNIQUE, so each vendor can own only ONE shop.
-- status: new shops start as 'pending' until an admin approves them.
-- Only 'approved' shops show their products on the storefront.
-- Social links are optional (a vendor may not use all three apps).
-- If a vendor's user account is deleted, their shop is deleted too (CASCADE).
-- ---------------------------------------------------------------------
CREATE TABLE shops (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    vendor_id   INT NOT NULL UNIQUE,
    shop_name   VARCHAR(100) NOT NULL,
    category    VARCHAR(50)  NOT NULL,
    description TEXT,
    image_path  VARCHAR(255) DEFAULT NULL,
    whatsapp    VARCHAR(20)  DEFAULT NULL,   -- phone number, e.g. 233241234567
    instagram   VARCHAR(50)  DEFAULT NULL,   -- username without @
    snapchat    VARCHAR(50)  DEFAULT NULL,   -- username
    status      ENUM('pending', 'approved') NOT NULL DEFAULT 'pending',
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (vendor_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- PRODUCTS
-- price is DECIMAL (not FLOAT) so money values are stored exactly.
-- discount_percent: 0 = no discount, 20 = 20% off.
-- image_path stores the file path (e.g. uploads/abc123.jpg), not the image.
-- If a shop is deleted, its products are deleted too (CASCADE).
-- ---------------------------------------------------------------------
CREATE TABLE products (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    shop_id          INT NOT NULL,
    name             VARCHAR(100) NOT NULL,
    description      TEXT,
    category         VARCHAR(50)   NOT NULL,
    price            DECIMAL(10,2) NOT NULL,
    discount_percent INT NOT NULL DEFAULT 0,
    stock            INT NOT NULL DEFAULT 0,
    image_path       VARCHAR(255) DEFAULT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (shop_id) REFERENCES shops(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- ORDERS
-- Each order belongs to one buyer and one shop. If a buyer's cart has
-- items from two shops, checkout creates two orders, so each vendor
-- can update the status of their own order independently.
-- There is no payment column: payment is arranged on WhatsApp/Instagram/Snapchat.
-- ---------------------------------------------------------------------
CREATE TABLE orders (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    buyer_id     INT NOT NULL,
    shop_id      INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    status       ENUM('Pending', 'Accepted', 'Ready', 'Completed') NOT NULL DEFAULT 'Pending',
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (buyer_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (shop_id)  REFERENCES shops(id) ON DELETE CASCADE
);

-- ---------------------------------------------------------------------
-- ORDER ITEMS
-- We copy product_name and unit_price at the moment of ordering, so the
-- buyer's order history stays correct even if the vendor later changes
-- the price or an admin deletes the product.
-- That is also why product_id uses ON DELETE SET NULL instead of CASCADE.
-- ---------------------------------------------------------------------
CREATE TABLE order_items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    order_id     INT NOT NULL,
    product_id   INT DEFAULT NULL,
    product_name VARCHAR(100)  NOT NULL,
    unit_price   DECIMAL(10,2) NOT NULL,   -- price after discount
    quantity     INT NOT NULL,
    FOREIGN KEY (order_id)   REFERENCES orders(id)   ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
);

-- =====================================================================
-- SAMPLE (SEED) DATA
-- All four accounts use the password:  Password123
-- The long string below is password_hash('Password123', PASSWORD_DEFAULT).
-- =====================================================================

INSERT INTO users (id, full_name, email, password_hash, role) VALUES
(1, 'Site Admin',     'admin@ashesi.edu.gh',       '$2y$10$qT6ht8jbLvqnSAiODNXhlOObOS9KhCkFnfFregBRW3v9scBRGkVNe', 'admin'),
(2, 'Ama Mensah',     'ama.mensah@ashesi.edu.gh',  '$2y$10$qT6ht8jbLvqnSAiODNXhlOObOS9KhCkFnfFregBRW3v9scBRGkVNe', 'vendor'),
(3, 'Kofi Boateng',   'kofi.boateng@ashesi.edu.gh','$2y$10$qT6ht8jbLvqnSAiODNXhlOObOS9KhCkFnfFregBRW3v9scBRGkVNe', 'vendor'),
(4, 'Esi Owusu',      'esi.owusu@ashesi.edu.gh',   '$2y$10$qT6ht8jbLvqnSAiODNXhlOObOS9KhCkFnfFregBRW3v9scBRGkVNe', 'buyer');

INSERT INTO shops (id, vendor_id, shop_name, category, description, whatsapp, instagram, snapchat, status) VALUES
(1, 2, 'Ama''s Kitchen', 'Food',
    'Homemade snacks and drinks delivered around campus.',
    '233241234567', 'amas_kitchen', NULL, 'approved'),
(2, 3, 'Kofi Tech Hub', 'Electronics',
    'Affordable chargers, earphones and laptop accessories.',
    '233201234567', 'kofitechhub', 'kofitech', 'approved');

-- image_path is NULL for seed products; the storefront will show a placeholder image.
INSERT INTO products (shop_id, name, description, category, price, discount_percent, stock) VALUES
(1, 'Chicken Pie',        'Freshly baked chicken pie.',            'Food',        15.00,  0, 30),
(1, 'Sobolo (500ml)',     'Chilled hibiscus drink.',               'Food',         8.00, 10, 50),
(1, 'Chin Chin Pack',     'Crunchy homemade chin chin snack.',     'Food',        10.00,  0, 40),
(2, 'USB-C Charger 25W',  'Fast charger for most Android phones.', 'Electronics', 120.00, 15, 10),
(2, 'Wired Earphones',    'Clear sound with built-in microphone.', 'Electronics', 45.00,  0, 25),
(2, 'Laptop Stand',       'Adjustable aluminium laptop stand.',    'Electronics', 150.00, 20,  5);
