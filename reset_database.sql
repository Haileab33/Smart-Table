-- Reset Smart Table Restaurant System Database
-- Run this if you have conflicts with the database.sql import

DROP DATABASE IF EXISTS smart_table;
DROP DATABASE IF EXISTS database_db;

CREATE DATABASE IF NOT EXISTS smart_table CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE smart_table;

-- Tables
CREATE TABLE IF NOT EXISTS tables_info (
  id INT PRIMARY KEY AUTO_INCREMENT,
  table_number INT NOT NULL UNIQUE,
  username VARCHAR(20) NOT NULL,
  password VARCHAR(255) NOT NULL,
  status ENUM('available','occupied','cleaning') DEFAULT 'available',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Menu Items
CREATE TABLE IF NOT EXISTS menu_items (
  id INT PRIMARY KEY AUTO_INCREMENT,
  name VARCHAR(100) NOT NULL,
  name_am VARCHAR(100),
  category ENUM('food','drink','dessert') NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  ingredients TEXT,
  ingredients_am TEXT,
  prep_time INT DEFAULT 10,
  description TEXT,
  description_am TEXT,
  available TINYINT(1) DEFAULT 1,
  image_emoji VARCHAR(10) DEFAULT '🍽️',
  image_url VARCHAR(255) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Orders
CREATE TABLE IF NOT EXISTS orders (
  id INT PRIMARY KEY AUTO_INCREMENT,
  table_id INT NOT NULL,
  status ENUM('received','cooking','ready','served','cancelled') DEFAULT 'received',
  total_amount DECIMAL(10,2) DEFAULT 0,
  payment_method ENUM('cbe','telebirr','cash','pending') DEFAULT 'pending',
  payment_status ENUM('unpaid','paid') DEFAULT 'unpaid',
  prep_time_set INT DEFAULT NULL,
  prep_time_start TIMESTAMP NULL,
  notes TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (table_id) REFERENCES tables_info(id)
);

-- Order Items
CREATE TABLE IF NOT EXISTS order_items (
  id INT PRIMARY KEY AUTO_INCREMENT,
  order_id INT NOT NULL,
  menu_item_id INT NOT NULL,
  quantity INT NOT NULL DEFAULT 1,
  unit_price DECIMAL(10,2) NOT NULL,
  special_request VARCHAR(255),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
);

-- Feedback
CREATE TABLE IF NOT EXISTS feedback (
  id INT PRIMARY KEY AUTO_INCREMENT,
  order_id INT NOT NULL,
  table_id INT NOT NULL,
  menu_item_id INT NOT NULL,
  rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
  comment TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id),
  FOREIGN KEY (table_id) REFERENCES tables_info(id),
  FOREIGN KEY (menu_item_id) REFERENCES menu_items(id)
);

-- Notifications
CREATE TABLE IF NOT EXISTS notifications (
  id INT PRIMARY KEY AUTO_INCREMENT,
  table_id INT,
  message VARCHAR(255) NOT NULL,
  message_am VARCHAR(255),
  type ENUM('order','waiter','status','admin') DEFAULT 'admin',
  is_read TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (table_id) REFERENCES tables_info(id)
);

-- Waiter Calls
CREATE TABLE IF NOT EXISTS waiter_calls (
  id INT PRIMARY KEY AUTO_INCREMENT,
  table_id INT NOT NULL,
  status ENUM('pending','acknowledged') DEFAULT 'pending',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (table_id) REFERENCES tables_info(id)
);

-- Admin Users
CREATE TABLE IF NOT EXISTS admin_users (
  id INT PRIMARY KEY AUTO_INCREMENT,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('waiter','manager') DEFAULT 'waiter',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Split Bill
CREATE TABLE IF NOT EXISTS split_bills (
  id INT PRIMARY KEY AUTO_INCREMENT,
  order_id INT NOT NULL,
  split_type ENUM('item','percentage') DEFAULT 'percentage',
  split_data JSON,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (order_id) REFERENCES orders(id)
);

-- =====================
-- SEED DATA
-- =====================

-- Tables (5 tables)
INSERT INTO tables_info (table_number, username, password, status) VALUES
(1, 'table01', 'table01', 'available'),
(2, 'table02', 'table02', 'available'),
(3, 'table03', 'table03', 'available'),
(4, 'table04', 'table04', 'available'),
(5, 'table05', 'table05', 'available');

-- Admin user
INSERT INTO admin_users (username, password, role) VALUES
('waiter', 'admin123', 'waiter'),
('manager', 'manager123', 'manager');

-- Menu Items
INSERT INTO menu_items (name, name_am, category, price, ingredients, ingredients_am, prep_time, description, description_am, image_emoji) VALUES
-- FOOD
('Grilled Ribeye', 'ቀስቃሽ ሪብዬ', 'food', 450.00,
 'Beef ribeye, rosemary, garlic, butter, sea salt, black pepper',
 'የበሬ ሪብዬ፣ ሮዝሜሪ፣ ነጭ ሽንኩርት፣ ቅቤ፣ የባሕር ጨው፣ ጥቁር በርበሬ',
 20, 'Premium cut grilled to perfection', 'በሙሉ ሙቀት የተጠበሰ የፕሪሚየም ስጋ', '🥩'),

('Spaghetti Carbonara', 'ስፓጌቲ ካርቦናራ', 'food', 280.00,
 'Spaghetti, eggs, parmesan, pancetta, black pepper, garlic',
 'ስፓጌቲ፣ እንቁላል፣ ፓርሜዛን፣ ፓንቼታ፣ ጥቁር በርበሬ፣ ነጭ ሽንኩርት',
 15, 'Classic Italian pasta with creamy egg sauce', 'ክሬሚ እንቁላል ሶስ ያለው ክላሲክ ጣሊያናዊ ፓስታ', '🍝'),

('Tibs (Ethiopian Sauté)', 'ጥብስ', 'food', 320.00,
 'Beef or lamb, rosemary, jalapeño, onion, tomato, berbere',
 'የበሬ ወይም ጠቦት፣ ሮዝሜሪ፣ ጃላፔኖ፣ ሽንኩርት፣ ቲማቲም፣ በርበሬ',
 18, 'Pan-seared Ethiopian meat dish with spices', 'ቅመም ያለው ኢትዮጵያዊ ስጋ ምግብ', '🍖'),

('Club Sandwich', 'ክለብ ሳንድዊች', 'food', 220.00,
 'Toasted bread, chicken, bacon, lettuce, tomato, mayo, cheese',
 'ቶስት ዳቦ፣ ዶሮ፣ ቤኮን፣ ሰላጣ፣ ቲማቲም፣ ማዮ፣ ቺዝ',
 12, 'Triple-decker club sandwich served with fries', 'ሦስት ወለል ያለው ሳንድዊች ከፍሬ ካርቶፍ ጋር', '🥪'),

('Shiro with Injera', 'ሽሮ ከእንጀራ ጋር', 'food', 180.00,
 'Ground chickpea, berbere, onion, garlic, clarified butter, injera',
 'ብቅል ሽምብራ፣ በርበሬ፣ ሽንኩርት፣ ነጭ ሽንኩርት፣ ቅቤ፣ እንጀራ',
 10, 'Traditional Ethiopian spiced chickpea stew', 'ባህላዊ ኢትዮጵያዊ ሽምብራ ወጥ', '🫓'),

('Caesar Salad', 'ሳዛር ሰላጣ', 'food', 160.00,
 'Romaine lettuce, croutons, parmesan, anchovy, caesar dressing',
 'ሮሜይን ሰላጣ፣ ክሩቶን፣ ፓርሜዛን፣ አንቾቪ፣ ሳዛር ሾርባ',
 8, 'Fresh classic caesar salad', 'ትኩስ ክላሲክ ሳዛር ሰላጣ', '🥗'),

-- DRINKS
('Fresh Lime Soda', 'ትኩስ ሎሚ ሶዳ', 'drink', 80.00,
 'Fresh lime, soda water, mint leaves, ice, sugar syrup',
 'ትኩስ ሎሚ፣ ሶዳ ውሃ፣ የናና ቅጠሎች፣ በረዶ፣ ሸኮር ሾርባ',
 5, 'Refreshing lime soda with fresh mint', 'ትኩስ ናና ያለው ሎሚ ሶዳ', '🍋'),

('Mango Juice', 'የማንጎ ጭማቂ', 'drink', 90.00,
 'Fresh mango, sugar, water, pinch of salt',
 'ትኩስ ማንጎ፣ ሸኮር፣ ውሃ፣ ጥቂት ጨው',
 5, 'Freshly blended mango juice', 'ትኩስ የማንጎ ጭማቂ', '🥭'),

('Ethiopian Coffee', 'ቡና', 'drink', 60.00,
 'Premium Ethiopian coffee beans, hot water',
 'ፕሪሚየም ኢትዮጵያዊ ቡና ፍሬ፣ ሞቅ ያለ ውሃ',
 8, 'Traditional Ethiopian coffee ceremony style', 'ባህላዊ የቡና ሥነ ሥርዓት ዘዴ', '☕'),

('Smoothie of the Day', 'የቀኑ ስሙዚ', 'drink', 110.00,
 'Seasonal fruits, yogurt, honey, ice',
 'የወቅቱ ፍራፍሬ፣ እርጎ፣ ማር፣ በረዶ',
 7, 'Blended seasonal fresh fruits with yogurt', 'ከእርጎ ጋር የተቀላቀሉ ትኩስ ፍራፍሬ', '🥤'),

-- DESSERTS
('Chocolate Lava Cake', 'የቸኮሌት ኬክ', 'dessert', 150.00,
 'Dark chocolate, butter, eggs, flour, vanilla ice cream',
 'ጥቁር ቸኮሌት፣ ቅቤ፣ እንቁላል፣ ዱቄት፣ ቫኒላ አይስ ክሬም',
 10, 'Warm chocolate cake with molten center', 'ሞቅ ያለ ቸኮሌት ኬክ ከቀለጠ ማዕከል ጋር', '🍫'),

('Baklava', 'ባቅላቫ', 'dessert', 120.00,
 'Phyllo dough, pistachios, walnuts, honey, butter, cinnamon',
 'ፊሎ ዱቄት፣ ፒስታቺዮ፣ ዋልነት፣ ማር፣ ቅቤ፣ ቀረፋ',
 5, 'Crispy layered pastry with nuts and honey', 'ከለውዝ እና ማር ጋር ቅርቅብ ያለ ፓስትሪ', '🍯'),

('Tiramisu', 'ቲራሚሱ', 'dessert', 140.00,
 'Mascarpone, espresso, ladyfingers, cocoa, eggs, sugar',
 'ማስካርፖኔ፣ ኤስፕሬሶ፣ ሌዲፊንገሮች፣ ኮኮ፣ እንቁላል፣ ሸኮር',
 0, 'Classic Italian dessert, served chilled', 'ክላሲክ ጣሊያናዊ ዴዘርት፣ ቀዝቀዝ ያለ', '🍰'),

('Mango Sorbet', 'የማንጎ ሶርቤት', 'dessert', 100.00,
 'Fresh mango, sugar, lime juice, water',
 'ትኩስ ማንጎ፣ ሸኮር፣ የሎሚ ጭማቂ፣ ውሃ',
 5, 'Refreshing dairy-free mango sorbet', 'ወተት ነጻ የማንጎ ሶርቤት', '🍧');
