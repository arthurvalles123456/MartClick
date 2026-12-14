-- ClickMart E-Commerce Database
CREATE DATABASE IF NOT EXISTS clickmart_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE clickmart_db;

DROP TABLE IF EXISTS product_variants;
DROP TABLE IF EXISTS order_items;
DROP TABLE IF EXISTS inventory_audit;
DROP TABLE IF EXISTS returns;
DROP TABLE IF EXISTS complaints;
DROP TABLE IF EXISTS orders;
DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS promotions;
DROP TABLE IF EXISTS suppliers;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(120) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  name VARCHAR(100) NOT NULL,
  role ENUM('Customer','Seller','Warehouse Staff','Customer Service','Finance','Administrator') NOT NULL,
  phone VARCHAR(30) DEFAULT NULL,
  address TEXT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE suppliers (
  id VARCHAR(20) PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  contact VARCHAR(150),
  lead_time INT DEFAULT 7
);

CREATE TABLE categories (
  id VARCHAR(50) PRIMARY KEY,
  name VARCHAR(100) NOT NULL
);

CREATE TABLE products (
  id VARCHAR(20) PRIMARY KEY,
  sku VARCHAR(30) UNIQUE NOT NULL,
  name VARCHAR(150) NOT NULL,
  category VARCHAR(50) NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  reorder_point INT DEFAULT 10,
  description TEXT,
  image TEXT,
  supplier_id VARCHAR(20),
  active TINYINT(1) DEFAULT 1,
  FOREIGN KEY (supplier_id) REFERENCES suppliers(id)
);

CREATE TABLE orders (
  id VARCHAR(20) PRIMARY KEY,
  customer_id INT NOT NULL,
  customer_name VARCHAR(100) NOT NULL,
  customer_email VARCHAR(120),
  subtotal DECIMAL(10,2) NOT NULL,
  discount DECIMAL(10,2) DEFAULT 0,
  shipping DECIMAL(10,2) DEFAULT 0,
  tax DECIMAL(10,2) DEFAULT 0,
  total DECIMAL(10,2) NOT NULL,
  status VARCHAR(30) NOT NULL DEFAULT 'Pending Payment',
  payment_status VARCHAR(30) NOT NULL DEFAULT 'Pending',
  payment_method VARCHAR(40) DEFAULT NULL,
  shipping_method VARCHAR(30),
  promo_code VARCHAR(30),
  shipping_address TEXT,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (customer_id) REFERENCES users(id)
);

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id VARCHAR(20) NOT NULL,
  product_id VARCHAR(20) NOT NULL,
  name VARCHAR(150) NOT NULL,
  qty INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE inventory_audit (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id VARCHAR(20) NOT NULL,
  product_name VARCHAR(150) NOT NULL,
  type VARCHAR(30) NOT NULL,
  qty_change INT NOT NULL,
  stock_after INT NOT NULL,
  user_name VARCHAR(100) NOT NULL,
  reason TEXT,
  created_at DATETIME NOT NULL,
  FOREIGN KEY (product_id) REFERENCES products(id)
);

CREATE TABLE promotions (
  code VARCHAR(30) PRIMARY KEY,
  type VARCHAR(20) NOT NULL,
  value DECIMAL(10,2) NOT NULL,
  active TINYINT(1) DEFAULT 1,
  description VARCHAR(255)
);

CREATE TABLE complaints (
  id INT AUTO_INCREMENT PRIMARY KEY,
  customer_id INT,
  customer_name VARCHAR(100) NOT NULL,
  order_id VARCHAR(20),
  subject VARCHAR(255) NOT NULL,
  message TEXT,
  status VARCHAR(30) DEFAULT 'Open',
  priority VARCHAR(20) DEFAULT 'Medium',
  assigned_to VARCHAR(100),
  created_at DATETIME NOT NULL
);

CREATE TABLE returns (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id VARCHAR(20),
  customer_name VARCHAR(100) NOT NULL,
  items TEXT,
  reason VARCHAR(255),
  status VARCHAR(30) DEFAULT 'Pending Review',
  refund_amount DECIMAL(10,2) DEFAULT 0,
  created_at DATETIME NOT NULL
);

-- ========== USERS (password = plain for demo; change in production) ==========
-- Customer accounts
INSERT INTO users (email, password, name, role, phone, address) VALUES
('maya@email.com', 'customer123', 'Maya Chen', 'Customer', '09171234567', '145 Oak Street, Portland'),
('noah@email.com', 'customer123', 'Noah Williams', 'Customer', '09189876543', '88 Pine Ave, Seattle');

-- Staff accounts
INSERT INTO users (email, password, name, role) VALUES
('seller@clickmart.com', 'seller123', 'Alex Morgan', 'Seller'),
('warehouse@clickmart.com', 'warehouse123', 'Jordan Lee', 'Warehouse Staff'),
('support@clickmart.com', 'support123', 'Sam Rivera', 'Customer Service'),
('finance@clickmart.com', 'finance123', 'Taylor Kim', 'Finance'),
('admin@clickmart.com', 'admin123', 'Casey Brooks', 'Administrator');

INSERT INTO suppliers VALUES
('SUP-01', 'Northpeak Outdoor Co.', 'supplies@northpeak.com', 7),
('SUP-02', 'Hydrate Labs', 'orders@hydratelabs.com', 5),
('SUP-03', 'Canvas & Co.', 'hello@canvasco.com', 10);

INSERT INTO categories VALUES
('all', 'All products'),
('Bags & packs', 'Bags & packs'),
('Drinkware', 'Drinkware'),
('Camp & outdoors', 'Camp & outdoors'),
('Home & travel', 'Home & travel');

INSERT INTO products (id, sku, name, category, price, stock, reorder_point, description, image, supplier_id) VALUES
('FW-PK-001', 'FW-PK-001', 'Trail Daypack', 'Bags & packs', 1890.00, 45, 10, '22L lightweight water-resistant daypack for everyday trails.', 'https://images.pexels.com/photos/1545998/pexels-photo-1545998.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-01'),
('FW-BT-002', 'FW-BT-002', 'Everyday Bottle', 'Drinkware', 690.00, 80, 15, '750ml double-wall insulated bottle. Keeps drinks cold 24h.', 'https://images.pexels.com/photos/1342529/pexels-photo-1342529.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-02'),
('FW-LN-003', 'FW-LN-003', 'Camp Lantern', 'Camp & outdoors', 1250.00, 12, 10, 'Rechargeable 300 lumen USB-C lantern, 40h runtime.', 'https://images.pexels.com/photos/1123262/pexels-photo-1123262.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-01'),
('FW-TT-004', 'FW-TT-004', 'Weekender Tote', 'Bags & packs', 980.00, 30, 8, '18L recycled canvas tote with reinforced handles.', 'https://images.pexels.com/photos/1152077/pexels-photo-1152077.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-03'),
('FW-MG-005', 'FW-MG-005', 'Enamel Camp Mug', 'Drinkware', 450.00, 100, 20, '350ml classic enamel mug, campfire ready.', 'https://images.pexels.com/photos/302899/pexels-photo-302899.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-02'),
('FW-BL-006', 'FW-BL-006', 'Wool Travel Blanket', 'Home & travel', 1690.00, 22, 5, '130x180cm soft merino blend, packable.', 'https://images.pexels.com/photos/1037995/pexels-photo-1037995.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-03'),
('FW-HT-007', 'FW-HT-007', 'Trail Hat', 'Camp & outdoors', 590.00, 55, 12, 'UPF 50+ packable brim hat, one size.', 'https://images.pexels.com/photos/984619/pexels-photo-984619.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-01'),
('FW-ST-008', 'FW-ST-008', 'Stainless Flask', 'Drinkware', 890.00, 35, 10, '500ml leak-proof 18/8 steel flask.', 'https://images.pexels.com/photos/3735149/pexels-photo-3735149.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-02'),
('FW-BP-009', 'FW-BP-009', 'Alpine Backpack 40L', 'Bags & packs', 3490.00, 28, 8, '40L hiking backpack with rain cover and padded straps.', 'https://images.pexels.com/photos/1365425/pexels-photo-1365425.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-01'),
('FW-BT-010', 'FW-BT-010', 'Titanium Mug 450ml', 'Drinkware', 1190.00, 60, 15, 'Ultra-light titanium camp mug for backpacking.', 'https://images.pexels.com/photos/1251175/pexels-photo-1251175.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-02'),
('FW-TN-011', 'FW-TN-011', '2-Person Trail Tent', 'Camp & outdoors', 4890.00, 15, 5, 'Lightweight freestanding tent, packs small.', 'https://images.pexels.com/photos/2422265/pexels-photo-2422265.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-01'),
('FW-SL-012', 'FW-SL-012', 'Sleeping Bag 0°C', 'Camp & outdoors', 2490.00, 20, 6, 'Synthetic fill sleeping bag rated to 0°C.', 'https://images.pexels.com/photos/1687845/pexels-photo-1687845.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-01'),
('FW-CH-013', 'FW-CH-013', 'Camp Chair Foldable', 'Camp & outdoors', 1590.00, 35, 10, 'Compact folding chair with carry bag.', 'https://images.pexels.com/photos/6271625/pexels-photo-6271625.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-03'),
('FW-HD-014', 'FW-HD-014', 'Headlamp 400 Lumen', 'Camp & outdoors', 990.00, 48, 12, 'USB-C rechargeable headlamp with red light mode.', 'https://images.pexels.com/photos/1090638/pexels-photo-1090638.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-01'),
('FW-PL-015', 'FW-PL-015', 'Insulated Lunch Tote', 'Bags & packs', 790.00, 40, 10, 'Leak-resistant insulated tote for day trips.', 'https://images.pexels.com/photos/934673/pexels-photo-934673.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-03'),
('FW-WB-016', 'FW-WB-016', 'Merino Wool Socks 3-Pack', 'Home & travel', 490.00, 90, 20, 'Cushioned merino blend socks, anti-odor.', 'https://images.pexels.com/photos/7671166/pexels-photo-7671166.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-03'),
('FW-JK-017', 'FW-JK-017', 'Rain Shell Jacket', 'Camp & outdoors', 2890.00, 25, 8, 'Waterproof breathable shell, packable hood.', 'https://images.pexels.com/photos/1183266/pexels-photo-1183266.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-01'),
('FW-KM-018', 'FW-KM-018', 'Ceramic Knife Set', 'Home & travel', 1490.00, 18, 5, 'Camping ceramic knife pair with sheath.', 'https://images.pexels.com/photos/17216357/pexels-photo-17216357.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-02'),
('FW-CB-019', 'FW-CB-019', 'Canvas Duffle 35L', 'Bags & packs', 1890.00, 22, 7, 'Heavy-duty canvas duffle with leather accents.', 'https://images.pexels.com/photos/1008155/pexels-photo-1008155.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-03'),
('FW-TB-020', 'FW-TB-020', 'Travel Toiletry Kit', 'Home & travel', 690.00, 50, 12, 'Hanging toiletry organizer, water-resistant.', 'https://images.pexels.com/photos/3735641/pexels-photo-3735641.jpeg?auto=compress&cs=tinysrgb&w=600&h=600&fit=crop', 'SUP-03');



CREATE TABLE IF NOT EXISTS product_variants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id VARCHAR(20) NOT NULL,
  label VARCHAR(80) NOT NULL,
  color_hex VARCHAR(20) DEFAULT '#888888',
  image TEXT,
  stock INT DEFAULT 10,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

INSERT INTO product_variants (product_id, label, color_hex, image, stock) VALUES
-- Trail Daypack
('FW-PK-001','Forest Green','#2d5a3d','https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=500&h=500&fit=crop',15),
('FW-PK-001','Slate Black','#1a1a1a','https://images.unsplash.com/photo-1622260614153-03223fb72052?w=500&h=500&fit=crop',15),
('FW-PK-001','Sand Beige','#c4a574','https://images.unsplash.com/photo-1590874103328-eac38a683ce7?w=500&h=500&fit=crop',15),
-- Everyday Bottle
('FW-BT-002','Sage Green','#9caf88','https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=500&h=500&fit=crop',25),
('FW-BT-002','Matte Black','#222','https://images.unsplash.com/photo-1571068316344-75bc76f77890?w=500&h=500&fit=crop',25),
('FW-BT-002','Ocean Blue','#3b82f6','https://images.unsplash.com/photo-1523362628745-0c100150b504?w=500&h=500&fit=crop',30),
-- Camp Lantern
('FW-LN-003','Chalk White','#f5f5f0','https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=500&h=500&fit=crop',6),
('FW-LN-003','Olive','#556b2f','https://images.unsplash.com/photo-1533587851505-d119e13fa0d7?w=500&h=500&fit=crop',6),
-- Weekender Tote
('FW-TT-004','Sand','#d2b48c','https://images.unsplash.com/photo-1590874103328-eac38a683ce7?w=500&h=500&fit=crop',15),
('FW-TT-004','Navy','#1e3a5f','https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=500&h=500&fit=crop',15),
-- Enamel Camp Mug
('FW-MG-005','Cream','#f5f0e6','https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?w=500&h=500&fit=crop',30),
('FW-MG-005','Forest Speckle','#3d5c3a','https://images.unsplash.com/photo-1577937927133-66ef06acdf18?w=500&h=500&fit=crop',30),
('FW-MG-005','Red Camp','#b91c1c','https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?w=500&h=500&fit=crop&sat=-50',40),
-- Wool Blanket
('FW-BL-006','Rust','#b7410e','https://images.unsplash.com/photo-1584100936595-c0654b55a2e2?w=500&h=500&fit=crop',10),
('FW-BL-006','Charcoal','#36454f','https://images.unsplash.com/photo-1584100936595-c0654b55a2e2?w=500&h=500&fit=crop',12),
-- Trail Hat
('FW-HT-007','Olive','#6b7c3a','https://images.unsplash.com/photo-1521369909029-2afed882baee?w=500&h=500&fit=crop',25),
('FW-HT-007','Khaki','#c3b091','https://images.unsplash.com/photo-1521369909029-2afed882baee?w=500&h=500&fit=crop',30),
-- Stainless Flask
('FW-ST-008','Matte Black','#1a1a1a','https://images.unsplash.com/photo-1571068316344-75bc76f77890?w=500&h=500&fit=crop',15),
('FW-ST-008','Brushed Steel','#c0c0c0','https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=500&h=500&fit=crop',20),
-- Alpine Backpack
('FW-BP-009','Graphite','#4a4a4a','https://images.unsplash.com/photo-1622260614153-03223fb72052?w=500&h=500&fit=crop',14),
('FW-BP-009','Forest','#2d5a3d','https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=500&h=500&fit=crop',14),
-- Titanium Mug
('FW-BT-010','Natural Titanium','#a8a9ad','https://images.unsplash.com/photo-1577937927133-66ef06acdf18?w=500&h=500&fit=crop',30),
('FW-BT-010','Black Coated','#222','https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?w=500&h=500&fit=crop',30),
-- Tent
('FW-TN-011','Moss Green','#8a9a5b','https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?w=500&h=500&fit=crop',8),
('FW-TN-011','Sandstone','#c2b280','https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=500&h=500&fit=crop',7),
-- Sleeping bag
('FW-SL-012','Navy','#1e3a5f','https://images.unsplash.com/photo-1504851149312-7a075b496cc7?w=500&h=500&fit=crop',10),
('FW-SL-012','Orange','#e67e22','https://images.unsplash.com/photo-1504851149312-7a075b496cc7?w=500&h=500&fit=crop',10),
-- Camp chair
('FW-CH-013','Black','#1a1a1a','https://images.unsplash.com/photo-1445307806294-bff7f67ffe93?w=500&h=500&fit=crop',18),
('FW-CH-013','Olive','#556b2f','https://images.unsplash.com/photo-1445307806294-bff7f67ffe93?w=500&h=500&fit=crop',17),
-- Headlamp
('FW-HD-014','Black','#111','https://images.unsplash.com/photo-1533587851505-d119e13fa0d7?w=500&h=500&fit=crop',24),
('FW-HD-014','Yellow','#f5c542','https://images.unsplash.com/photo-1533587851505-d119e13fa0d7?w=500&h=500&fit=crop',24),
-- Lunch tote
('FW-PL-015','Sage','#9caf88','https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=500&h=500&fit=crop',20),
('FW-PL-015','Charcoal','#36454f','https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=500&h=500&fit=crop',20),
-- Socks
('FW-WB-016','Heather Grey','#9ca3af','https://images.unsplash.com/photo-1586350977771-b3d0bef2a8a6?w=500&h=500&fit=crop',45),
('FW-WB-016','Forest','#3d5c3a','https://images.unsplash.com/photo-1586350977771-b3d0bef2a8a6?w=500&h=500&fit=crop',45),
-- Jacket
('FW-JK-017','Black','#1a1a1a','https://images.unsplash.com/photo-1551488831-00ddcb6c6bd3?w=500&h=500&fit=crop',12),
('FW-JK-017','Olive','#556b2f','https://images.unsplash.com/photo-1551488831-00ddcb6c6bd3?w=500&h=500&fit=crop',13),
-- Knife set
('FW-KM-018','Natural Handle','#c4a574','https://images.unsplash.com/photo-1593618998160-e34014e67546?w=500&h=500&fit=crop',9),
('FW-KM-018','Black Handle','#222','https://images.unsplash.com/photo-1593618998160-e34014e67546?w=500&h=500&fit=crop',9),
-- Duffle
('FW-CB-019','Canvas Tan','#d2b48c','https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=500&h=500&fit=crop',11),
('FW-CB-019','Olive Canvas','#556b2f','https://images.unsplash.com/photo-1622260614153-03223fb72052?w=500&h=500&fit=crop',11),
-- Toiletry
('FW-TB-020','Black','#1a1a1a','https://images.unsplash.com/photo-1585659722983-3a675dabf23d?w=500&h=500&fit=crop',25),
('FW-TB-020','Navy','#1e3a5f','https://images.unsplash.com/photo-1585659722983-3a675dabf23d?w=500&h=500&fit=crop',25);

INSERT INTO promotions VALUES
('WELCOME10', 'percent', 10, 1, '10% off your order'),
('FREESHIP', 'shipping', 0, 1, 'Free standard shipping'),
('SAVE15', 'percent', 15, 0, 'Expired promo');

CREATE TABLE IF NOT EXISTS messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  sender_id INT NOT NULL,
  receiver_id INT NOT NULL,
  body TEXT NOT NULL,
  is_read TINYINT(1) DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (receiver_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX (sender_id),
  INDEX (receiver_id),
  INDEX (created_at)
);
