-- Run this in phpMyAdmin on clickmart_db if you still only see 8 products
USE clickmart_db;

CREATE TABLE IF NOT EXISTS product_variants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id VARCHAR(20) NOT NULL,
  label VARCHAR(80) NOT NULL,
  color_hex VARCHAR(20) DEFAULT '#888888',
  image TEXT,
  stock INT DEFAULT 10
);

-- Clear and re-insert all 20 products
DELETE FROM product_variants;
DELETE FROM products;

INSERT INTO products (id, sku, name, category, price, stock, reorder_point, description, image, supplier_id, active) VALUES
('FW-PK-001', 'FW-PK-001', 'Trail Daypack', 'Bags & packs', 88.00, 45, 10, '22L lightweight water-resistant daypack for everyday trails.', 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=400&h=400&fit=crop', 'SUP-01', 1),
('FW-BT-002', 'FW-BT-002', 'Everyday Bottle', 'Drinkware', 32.00, 80, 15, '750ml double-wall insulated bottle. Keeps drinks cold 24h.', 'https://images.unsplash.com/photo-1602143407151-7111542de6e8?w=400&h=400&fit=crop', 'SUP-02', 1),
('FW-LN-003', 'FW-LN-003', 'Camp Lantern', 'Camp & outdoors', 48.00, 12, 10, 'Rechargeable 300 lumen USB-C lantern, 40h runtime.', 'https://images.unsplash.com/photo-1504280390367-361c6d9f38f4?w=400&h=400&fit=crop', 'SUP-01', 1),
('FW-TT-004', 'FW-TT-004', 'Weekender Tote', 'Bags & packs', 54.00, 30, 8, '18L recycled canvas tote with reinforced handles.', 'https://images.unsplash.com/photo-1590874103328-eac38a683ce7?w=400&h=400&fit=crop', 'SUP-03', 1),
('FW-MG-005', 'FW-MG-005', 'Enamel Camp Mug', 'Drinkware', 18.00, 100, 20, '350ml classic enamel mug, campfire ready.', 'https://images.unsplash.com/photo-1514228742587-6b1558fcca3d?w=400&h=400&fit=crop', 'SUP-02', 1),
('FW-BL-006', 'FW-BL-006', 'Wool Travel Blanket', 'Home & travel', 76.00, 22, 5, '130x180cm soft merino blend, packable.', 'https://images.unsplash.com/photo-1584100936595-c0654b55a2e2?w=400&h=400&fit=crop', 'SUP-03', 1),
('FW-HT-007', 'FW-HT-007', 'Trail Hat', 'Camp & outdoors', 28.00, 55, 12, 'UPF 50+ packable brim hat, one size.', 'https://images.unsplash.com/photo-1521369909029-2afed882baee?w=400&h=400&fit=crop', 'SUP-01', 1),
('FW-ST-008', 'FW-ST-008', 'Stainless Flask', 'Drinkware', 42.00, 35, 10, '500ml leak-proof 18/8 steel flask.', 'https://images.unsplash.com/photo-1571068316344-75bc76f77890?w=400&h=400&fit=crop', 'SUP-02', 1),
('FW-BP-009', 'FW-BP-009', 'Alpine Backpack 40L', 'Bags & packs', 128.00, 28, 8, '40L hiking backpack with rain cover and padded straps.', 'https://images.unsplash.com/photo-1622260614153-03223fb72052?w=400&h=400&fit=crop', 'SUP-01', 1),
('FW-BT-010', 'FW-BT-010', 'Titanium Mug 450ml', 'Drinkware', 36.00, 60, 15, 'Ultra-light titanium camp mug for backpacking.', 'https://images.unsplash.com/photo-1577937927133-66ef06acdf18?w=400&h=400&fit=crop', 'SUP-02', 1),
('FW-TN-011', 'FW-TN-011', '2-Person Trail Tent', 'Camp & outdoors', 189.00, 15, 5, 'Lightweight freestanding tent, packs small.', 'https://images.unsplash.com/photo-1478131143081-80f7f84ca84d?w=400&h=400&fit=crop', 'SUP-01', 1),
('FW-SL-012', 'FW-SL-012', 'Sleeping Bag 0°C', 'Camp & outdoors', 95.00, 20, 6, 'Synthetic fill sleeping bag rated to 0°C.', 'https://images.unsplash.com/photo-1504851149312-7a075b496cc7?w=400&h=400&fit=crop', 'SUP-01', 1),
('FW-CH-013', 'FW-CH-013', 'Camp Chair Foldable', 'Camp & outdoors', 58.00, 35, 10, 'Compact folding chair with carry bag.', 'https://images.unsplash.com/photo-1445307806294-bff7f67ffe93?w=400&h=400&fit=crop', 'SUP-03', 1),
('FW-HD-014', 'FW-HD-014', 'Headlamp 400 Lumen', 'Camp & outdoors', 42.00, 48, 12, 'USB-C rechargeable headlamp with red light mode.', 'https://images.unsplash.com/photo-1533587851505-d119e13fa0d7?w=400&h=400&fit=crop', 'SUP-01', 1),
('FW-PL-015', 'FW-PL-015', 'Insulated Lunch Tote', 'Bags & packs', 39.00, 40, 10, 'Leak-resistant insulated tote for day trips.', 'https://images.unsplash.com/photo-1584917865442-de89df76afd3?w=400&h=400&fit=crop', 'SUP-03', 1),
('FW-WB-016', 'FW-WB-016', 'Merino Wool Socks 3-Pack', 'Home & travel', 29.00, 90, 20, 'Cushioned merino blend socks, anti-odor.', 'https://images.unsplash.com/photo-1586350977771-b3d0bef2a8a6?w=400&h=400&fit=crop', 'SUP-03', 1),
('FW-JK-017', 'FW-JK-017', 'Rain Shell Jacket', 'Camp & outdoors', 112.00, 25, 8, 'Waterproof breathable shell, packable hood.', 'https://images.unsplash.com/photo-1551488831-00ddcb6c6bd3?w=400&h=400&fit=crop', 'SUP-01', 1),
('FW-KM-018', 'FW-KM-018', 'Ceramic Knife Set', 'Home & travel', 64.00, 18, 5, 'Camping ceramic knife pair with sheath.', 'https://images.unsplash.com/photo-1593618998160-e34014e67546?w=400&h=400&fit=crop', 'SUP-02', 1),
('FW-CB-019', 'FW-CB-019', 'Canvas Duffle 35L', 'Bags & packs', 72.00, 22, 7, 'Heavy-duty canvas duffle with leather accents.', 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?w=400&h=400&fit=crop', 'SUP-03', 1),
('FW-TB-020', 'FW-TB-020', 'Travel Toiletry Kit', 'Home & travel', 34.00, 50, 12, 'Hanging toiletry organizer, water-resistant.', 'https://images.unsplash.com/photo-1585659722983-3a675dabf23d?w=400&h=400&fit=crop', 'SUP-03', 1);

-- Variants will be loaded from full database.sql — for full colors run full import
