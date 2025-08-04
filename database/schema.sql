-- E-Pharmacy Database Schema
-- Created: August 3, 2025

CREATE DATABASE IF NOT EXISTS e_pharmacy;
USE e_pharmacy;

-- Users table
CREATE TABLE users (
    user_id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    first_name VARCHAR(50) NOT NULL,
    last_name VARCHAR(50) NOT NULL,
    phone VARCHAR(15),
    address TEXT,
    city VARCHAR(50),
    state VARCHAR(50),
    zip_code VARCHAR(10),
    registration_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    is_active BOOLEAN DEFAULT TRUE
);

-- Categories table
CREATE TABLE categories (
    category_id INT PRIMARY KEY AUTO_INCREMENT,
    category_name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE products (
    product_id INT PRIMARY KEY AUTO_INCREMENT,
    product_name VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT,
    price DECIMAL(10,2) NOT NULL,
    stock_quantity INT DEFAULT 0,
    manufacturer VARCHAR(100),
    expiry_date DATE,
    prescription_required BOOLEAN DEFAULT FALSE,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(category_id)
);

-- Shopping cart table
CREATE TABLE cart (
    cart_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_product (user_id, product_id)
);

-- Orders table
CREATE TABLE orders (
    order_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    order_status ENUM('pending', 'confirmed', 'shipped', 'delivered', 'cancelled') DEFAULT 'pending',
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    delivery_address TEXT,
    payment_method VARCHAR(50),
    FOREIGN KEY (user_id) REFERENCES users(user_id)
);

-- Order items table
CREATE TABLE order_items (
    order_item_id INT PRIMARY KEY AUTO_INCREMENT,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(product_id)
);

-- User sessions table
CREATE TABLE user_sessions (
    session_id VARCHAR(255) PRIMARY KEY,
    user_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    expires_at TIMESTAMP NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE
);

-- Product search history table
CREATE TABLE search_history (
    search_id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    search_term VARCHAR(255) NOT NULL,
    search_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    results_count INT DEFAULT 0,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE SET NULL
);

-- TRIGGERS

-- Update last_login when user logs in
DELIMITER $$
CREATE TRIGGER update_last_login
    AFTER INSERT ON user_sessions
    FOR EACH ROW
BEGIN
    UPDATE users 
    SET last_login = CURRENT_TIMESTAMP 
    WHERE user_id = NEW.user_id;
END$$

-- Update product stock after order
CREATE TRIGGER update_stock_after_order
    AFTER INSERT ON order_items
    FOR EACH ROW
BEGIN
    UPDATE products 
    SET stock_quantity = stock_quantity - NEW.quantity 
    WHERE product_id = NEW.product_id;
END$$

-- Log search history
CREATE TRIGGER log_search_history
    AFTER INSERT ON search_history
    FOR EACH ROW
BEGIN
    -- Clean up old search history (keep only last 100 searches per user)
    DELETE FROM search_history 
    WHERE user_id = NEW.user_id 
    AND search_id NOT IN (
        SELECT search_id FROM (
            SELECT search_id 
            FROM search_history 
            WHERE user_id = NEW.user_id 
            ORDER BY search_date DESC 
            LIMIT 100
        ) AS recent_searches
    );
END$$

DELIMITER ;

-- INDEXES for better performance
CREATE INDEX idx_products_category ON products(category_id);
CREATE INDEX idx_products_name ON products(product_name);
CREATE INDEX idx_cart_user ON cart(user_id);
CREATE INDEX idx_orders_user ON orders(user_id);
CREATE INDEX idx_search_user ON search_history(user_id);
CREATE INDEX idx_products_description ON products(description);

-- Insert sample categories
INSERT INTO categories (category_name, description) VALUES
('Pain Relief', 'Medications for pain management and relief'),
('Antibiotics', 'Antibiotic medications for bacterial infections'),
('Vitamins & Supplements', 'Health supplements and vitamins'),
('Cold & Flu', 'Medications for cold and flu symptoms'),
('Diabetes Care', 'Products for diabetes management'),
('Heart Health', 'Cardiovascular health medications'),
('Skin Care', 'Dermatological products and treatments');

-- Insert sample products
INSERT INTO products (product_name, description, category_id, price, stock_quantity, manufacturer, expiry_date, prescription_required, image_url) VALUES
('Paracetamol 500mg', 'Effective pain relief and fever reducer. Suitable for headaches, muscle pain, and fever.', 1, 12.50, 100, 'PharmaCorp', '2026-12-31', FALSE, 'images/paracetamol.jpg'),
('Ibuprofen 400mg', 'Anti-inflammatory pain reliever for muscle pain, arthritis, and inflammation.', 1, 18.75, 80, 'MediLife', '2026-10-15', FALSE, 'images/ibuprofen.jpg'),
('Amoxicillin 250mg', 'Broad-spectrum antibiotic for bacterial infections including respiratory and urinary tract infections.', 2, 25.00, 50, 'AntibioTech', '2025-08-30', TRUE, 'images/amoxicillin.jpg'),
('Vitamin D3 1000IU', 'Essential vitamin D supplement for bone health and immune system support.', 3, 22.99, 150, 'VitaHealth', '2027-03-20', FALSE, 'images/vitamin_d3.jpg'),
('Multivitamin Complex', 'Complete daily multivitamin with essential vitamins and minerals for overall health.', 3, 35.50, 120, 'NutriPlus', '2026-11-25', FALSE, 'images/multivitamin.jpg'),
('Cough Syrup', 'Effective cough suppressant and expectorant for dry and productive coughs.', 4, 15.25, 75, 'CoughCare', '2025-12-10', FALSE, 'images/cough_syrup.jpg'),
('Metformin 500mg', 'Diabetes medication to control blood sugar levels in type 2 diabetes patients.', 5, 28.00, 60, 'DiabetesCare', '2026-07-18', TRUE, 'images/metformin.jpg'),
('Atorvastatin 20mg', 'Cholesterol-lowering medication for cardiovascular health and heart disease prevention.', 6, 42.75, 40, 'CardioMed', '2026-09-05', TRUE, 'images/atorvastatin.jpg'),
('Hydrocortisone Cream', 'Topical anti-inflammatory cream for eczema, dermatitis, and skin irritation.', 7, 16.80, 90, 'DermaCare', '2025-11-22', FALSE, 'images/hydrocortisone.jpg'),
('Aspirin 75mg', 'Low-dose aspirin for heart attack and stroke prevention. Blood thinner medication.', 6, 8.50, 200, 'HeartGuard', '2027-01-15', FALSE, 'images/aspirin.jpg');

-- Insert sample user (password is 'password123' hashed)
INSERT INTO users (username, email, password, first_name, last_name, phone, address, city, state, zip_code) VALUES
('john_doe', 'john.doe@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John', 'Doe', '+1234567890', '123 Main Street', 'New York', 'NY', '10001'),
('jane_smith', 'jane.smith@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane', 'Smith', '+1987654321', '456 Oak Avenue', 'Los Angeles', 'CA', '90210');
