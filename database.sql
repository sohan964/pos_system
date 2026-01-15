-- POS System Database Structure
-- Created for Bangladeshi POS System with BDT currency


-- Admin users table
CREATE TABLE IF NOT EXISTS admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    phone VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Categories table
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Products table
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(200) NOT NULL,
    description TEXT,
    category_id INT,
    purchase_price DECIMAL(10, 2) NOT NULL,
    selling_price DECIMAL(10, 2) NOT NULL,
    stock_quantity INT DEFAULT 0,
    min_stock_level INT DEFAULT 10,
    barcode VARCHAR(50) UNIQUE,
    image VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
);

-- Customers table
CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(100),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Sales table
CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(50) UNIQUE NOT NULL,
    customer_id INT,
    admin_id INT,
    subtotal DECIMAL(10, 2) NOT NULL,
    discount DECIMAL(10, 2) DEFAULT 0,
    tax DECIMAL(10, 2) DEFAULT 0,
    total_amount DECIMAL(10, 2) NOT NULL,
    paid_amount DECIMAL(10, 2) NOT NULL,
    due_amount DECIMAL(10, 2) DEFAULT 0,
    payment_method ENUM('cash', 'card', 'mobile_banking', 'other') DEFAULT 'cash',
    payment_status ENUM('paid', 'partial', 'due') DEFAULT 'paid',
    sale_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    notes TEXT,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE SET NULL
);

-- Sale details table
CREATE TABLE IF NOT EXISTS sale_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10, 2) NOT NULL,
    total_price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Stock movements table for tracking inventory
CREATE TABLE IF NOT EXISTS stock_movements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    movement_type ENUM('purchase', 'sale', 'adjustment', 'return') NOT NULL,
    quantity INT NOT NULL,
    reference_id INT,
    notes TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
);

-- Insert default admin user (password: admin123)
INSERT INTO admins (username, password, full_name, email, phone) VALUES
('admin', '$2y$10$dD6CeGgENUOU3/2mK2cSa.pwrC7SPes4qW5l12Sj4M3tTB.L7CsZ2', 'System Administrator', 'admin@pos.com', '01712345678');

-- Insert some default categories
INSERT INTO categories (name, description) VALUES 
('Electronics', 'Electronic devices and accessories'),
('Clothing', 'Clothing and fashion items'),
('Food & Beverages', 'Food items and drinks'),
('Stationery', 'Office and school supplies'),
('Home & Living', 'Home appliances and decor');

-- Insert some sample products
INSERT INTO products (name, description, category_id, purchase_price, selling_price, stock_quantity, barcode) VALUES 
('Smartphone', 'Latest Android smartphone', 1, 15000.00, 18000.00, 50, 'SM001'),
('Laptop', 'Business laptop', 1, 45000.00, 52000.00, 25, 'LP001'),
('T-Shirt', 'Cotton t-shirt', 2, 300.00, 450.00, 100, 'TS001'),
('Jeans', 'Denim jeans', 2, 800.00, 1200.00, 75, 'JN001'),
('Soft Drink', 'Carbonated soft drink', 3, 25.00, 35.00, 200, 'SD001'),
('Notebook', 'A4 notebook', 4, 40.00, 60.00, 150, 'NB001'),
('Table Lamp', 'LED table lamp', 5, 800.00, 1200.00, 30, 'TL001');

-- Insert some sample customers
INSERT INTO customers (name, phone, email, address) VALUES 
('Rahim Ahmed', '01812345678', 'rahim@email.com', 'Dhaka, Bangladesh'),
('Karim Khan', '01987654321', 'karim@email.com', 'Chittagong, Bangladesh'),
('Fatema Begum', '01623456789', 'fatema@email.com', 'Sylhet, Bangladesh');