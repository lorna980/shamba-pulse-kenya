CREATE DATABASE IF NOT EXISTS shambapulse_db;
USE shambapulse_db;

CREATE TABLE markets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    market_name VARCHAR(80) NOT NULL,
    county VARCHAR(50) NOT NULL,
    latitude DECIMAL(8, 4) NOT NULL,
    longitude DECIMAL(8, 4) NOT NULL
);

INSERT INTO markets (market_name, county, latitude, longitude) VALUES
('Wakulima Market', 'Nairobi', -1.2864, 36.8172),
('Eldoret Wholesale', 'Uasin Gishu', 0.5143, 35.2698),
('Kongowea Market', 'Mombasa', -4.0435, 39.6682),
('Jubilee Market', 'Kisumu', -0.0917, 34.7680),
('Wakulima Nakuru', 'Nakuru', -0.3031, 36.0800);

CREATE TABLE market_prices (
    id INT AUTO_INCREMENT PRIMARY KEY,
    market_id INT NOT NULL,
    crop_name VARCHAR(80) NOT NULL,
    category ENUM('Cereals', 'Legumes', 'Tubers', 'Horticulture') NOT NULL,
    image_path VARCHAR(255) DEFAULT NULL,
    unit VARCHAR(40) NOT NULL,
    price_kes DECIMAL(10, 2) NOT NULL,
    price_trend ENUM('Up', 'Down', 'Stable') NOT NULL DEFAULT 'Stable',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (market_id) REFERENCES markets(id) ON DELETE CASCADE
);

INSERT INTO market_prices (market_id, crop_name, category, unit, price_kes, price_trend) VALUES
(1, 'Dry White Maize', 'Cereals', '90kg Bag', 4650.00, 'Up'),
(2, 'Dry White Maize', 'Cereals', '90kg Bag', 4100.00, 'Stable'),
(5, 'Dry White Maize', 'Cereals', '90kg Bag', 4350.00, 'Up'),
(1, 'Rosecoco Beans', 'Legumes', '90kg Bag', 9800.00, 'Up'),
(4, 'Rosecoco Beans', 'Legumes', '90kg Bag', 9200.00, 'Down'),
(1, 'Shangi Irish Potatoes', 'Tubers', '50kg Bag', 2800.00, 'Stable'),
(3, 'Shangi Irish Potatoes', 'Tubers', '50kg Bag', 3400.00, 'Up'),
(3, 'Fresh Roma Tomatoes', 'Horticulture', '64kg Crate', 4200.00, 'Up'),
(2, 'Fresh Roma Tomatoes', 'Horticulture', '64kg Crate', 3500.00, 'Down');

CREATE TABLE farmer_listings (
    id INT AUTO_INCREMENT PRIMARY KEY,
    farmer_name VARCHAR(80) NOT NULL,
    phone_number VARCHAR(20) NOT NULL,
    county VARCHAR(50) NOT NULL,
    crop_name VARCHAR(80) NOT NULL,
    quantity_available VARCHAR(50) NOT NULL,
    asking_price_kes DECIMAL(10, 2) NOT NULL,
    photo_path VARCHAR(255) DEFAULT NULL,
    status ENUM('Available', 'Sold') NOT NULL DEFAULT 'Available',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO farmer_listings (farmer_name, phone_number, county, crop_name, quantity_available, asking_price_kes) VALUES
('Kamau Njoroge', '0712345678', 'Nyandarua', 'Shangi Potatoes (Clean)', '45 Bags (50kg)', 2550.00),
('Chebet Kiprop', '0723456789', 'Uasin Gishu', 'Grade 1 Dry Maize', '120 Bags (90kg)', 3950.00),
('Achieng Otieno', '0734567890', 'Kisumu', 'Red Onions (Bulb)', '30 Nets (13kg)', 1400.00);