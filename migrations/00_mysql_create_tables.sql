-- 01
CREATE TABLE SELLERS (
    seller_id VARCHAR(255) PRIMARY KEY,
    store_name VARCHAR(255),
    email VARCHAR(255) UNIQUE,
    latitude DECIMAL(10,8) DEFAULT NULL,
    longitude DECIMAL(10,8) DEFAULT NULL,
    password VARCHAR(255),
    description TEXT,
    rating DECIMAL(3,2),
    tax_number VARCHAR(50),
    official_name VARCHAR(255),
    support_line VARCHAR(255),
    email_verified BOOLEAN DEFAULT FALSE,
    verification_code VARCHAR(255) NULL,
    password_reset_token VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

-- 02
CREATE TABLE USERS (
    user_id VARCHAR(255) PRIMARY KEY,
    first_name VARCHAR(255),
    last_name VARCHAR(255),
    email VARCHAR(255) UNIQUE,
    latitude DECIMAL(10,8) DEFAULT NULL,
    longitude DECIMAL(10,8) DEFAULT NULL,
    password VARCHAR(255),
    phone VARCHAR(15),
    gender VARCHAR(50) DEFAULT NULL,
    full_address VARCHAR(255) DEFAULT NULL,
    role VARCHAR(255),
    email_verified BOOLEAN DEFAULT FALSE,
    verification_code VARCHAR(255) NULL,
    password_reset_token VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

-- 03
CREATE TABLE COUPONS (
    coupon_id INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(50),
    discount_type ENUM('fixed', 'percentage'),
    discount_value DECIMAL(10,2),
    seller_id INT,
    expiration_date TIMESTAMP,
    usage_limit INT,
    used_count INT DEFAULT 0,
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (seller_id) REFERENCES SELLERS(seller_id) ON DELETE SET NULL
);

-- 04
CREATE TABLE CATEGORIES (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255),
    parent_category_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (parent_category_id) REFERENCES CATEGORIES(category_id) ON DELETE SET NULL
);

-- 05
CREATE TABLE CATEGORY_ATTRIBUTES (
    attribute_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT,
    attribute_name VARCHAR(255),
    attribute_description TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (category_id) REFERENCES CATEGORIES(category_id) ON DELETE CASCADE
);

-- 06
CREATE TABLE PRODUCTS (
    product_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255),
    description TEXT,
    original_price DECIMAL(10,2),
    discount_price DECIMAL(10,2) NULL,
    stock_quantity INT,
    category_id INT,
    seller_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (category_id) REFERENCES CATEGORIES(category_id) ON DELETE CASCADE,
    FOREIGN KEY (seller_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE
);

-- 07
CREATE TABLE PRODUCT_ATTRIBUTE_VALUES (
    pav_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    attribute_id INT,
    value VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (product_id) REFERENCES PRODUCTS(product_id) ON DELETE CASCADE,
    FOREIGN KEY (attribute_id) REFERENCES CATEGORY_ATTRIBUTES(attribute_id) ON DELETE CASCADE
);

-- 08
CREATE TABLE PRODUCT_IMAGES (
    image_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    url VARCHAR(255),
    alt_text VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (product_id) REFERENCES PRODUCTS(product_id) ON DELETE CASCADE
);

-- 09
CREATE TABLE ORDERS (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    order_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'delivered', 'cancelled', 'returned'),
    total_price DECIMAL(10,2),
    shipping_address TEXT,
    payment_status VARCHAR(50),
    coupon_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES USERS(user_id) ON DELETE CASCADE,
    FOREIGN KEY (coupon_id) REFERENCES COUPONS(coupon_id) ON DELETE SET NULL
);

-- 10
CREATE TABLE ORDER_ITEMS (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT,
    price DECIMAL(10,2),
    created_at TIMESTAMP,
    updated_at TIMESTAMP,
    deleted_at TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES ORDERS(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES PRODUCTS(product_id) ON DELETE CASCADE
);

-- 11
CREATE TABLE PAYMENTS (
    payment_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    amount DECIMAL(10,2) NOT NULL CHECK (amount >= 0),
    payment_method ENUM('credit_card', 'paypal', 'bank_transfer', 'other') NOT NULL,
    payment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    status ENUM('pending', 'completed', 'failed', 'refunded') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (order_id) REFERENCES ORDERS(order_id) ON DELETE CASCADE
);

-- 12
CREATE TABLE REVIEWS (
    review_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NOT NULL,
    user_id INT NOT NULL,
    rating INT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (product_id) REFERENCES PRODUCTS(product_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES USERS(user_id) ON DELETE CASCADE
);

-- 13
CREATE TABLE ADDRESSES (
    address_id INT AUTO_INCREMENT PRIMARY KEY,
    owner_type ENUM('USER', 'SELLER'),
    owner_id INT,
    province VARCHAR(255),
    district VARCHAR(255),
    street VARCHAR(255),
    neighborhood VARCHAR(255),
    building_number VARCHAR(50),
    full_address VARCHAR(255) GENERATED ALWAYS AS (CONCAT(street, ', ', neighborhood, ', ', district, ', ', province)) STORED,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL
);

-- 14
CREATE TABLE SHOPPING_CART (
    cart_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES USERS(user_id) ON DELETE CASCADE
);

-- 15
CREATE TABLE CART_ITEMS (
    cart_item_id INT AUTO_INCREMENT PRIMARY KEY,
    cart_id INT,
    product_id INT,
    quantity INT,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (cart_id) REFERENCES SHOPPING_CART(cart_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES PRODUCTS(product_id) ON DELETE CASCADE
);

-- 16
CREATE TABLE WISHLISTS (
    wishlist_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (user_id) REFERENCES USERS(user_id) ON DELETE CASCADE
);

-- 17
CREATE TABLE WISHLIST_ITEMS (
    wishlist_item_id INT AUTO_INCREMENT PRIMARY KEY,
    wishlist_id INT,
    product_id INT,
    added_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (wishlist_id) REFERENCES WISHLISTS(wishlist_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES PRODUCTS(product_id) ON DELETE CASCADE
);

-- 18
CREATE TABLE SELLER_QUESTIONS (
    question_id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT,
    asker_id INT,
    content TEXT,
    answer TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    answer_date TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (seller_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE,
    FOREIGN KEY (asker_id) REFERENCES USERS(user_id) ON DELETE CASCADE
);

-- 19
CREATE TABLE SUPPORT_QUESTIONS (
    support_question_id INT AUTO_INCREMENT PRIMARY KEY,
    asker_type VARCHAR(255) CHECK (asker_type IN ('USER', 'SELLER')),
    asker_id INT,
    question_content TEXT,
    answer_content TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    answered_at TIMESTAMP NULL,
    status VARCHAR(255) CHECK (status IN ('open', 'closed')),
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (asker_id) REFERENCES USERS(user_id) ON DELETE CASCADE,
    FOREIGN KEY (asker_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE
);

-- 20
CREATE TABLE RETURN_REQUESTS (
    return_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    quantity INT,
    reason TEXT,
    status VARCHAR(255) CHECK (status IN ('requested', 'approved', 'rejected', 'completed')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (order_id) REFERENCES ORDERS(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES PRODUCTS(product_id) ON DELETE CASCADE
);

-- 21
CREATE TABLE COMPLAINTS (
    complaint_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT,
    product_id INT,
    user_id INT,
    complaint_text TEXT,
    status VARCHAR(255) CHECK (status IN ('open', 'in_review', 'resolved', 'rejected')),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (order_id) REFERENCES ORDERS(order_id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES PRODUCTS(product_id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES USERS(user_id) ON DELETE CASCADE
);

-- 22
CREATE TABLE SELLER_FINANCIAL_SUMMARY (
    summary_id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT,
    total_sales DECIMAL(10,2),
    total_commission DECIMAL(10,2),
    total_payments DECIMAL(10,2),
    last_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (seller_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE
);

-- 23
CREATE TABLE MESSAGES (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    sender_type VARCHAR(255) CHECK (sender_type IN ('USER', 'SELLER')),
    sender_id INT,
    receiver_type VARCHAR(255) CHECK (receiver_type IN ('USER', 'SELLER')),
    receiver_id INT,
    message_content TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (sender_id) REFERENCES USERS(user_id) ON DELETE CASCADE,
    FOREIGN KEY (sender_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES USERS(user_id) ON DELETE CASCADE,
    FOREIGN KEY (receiver_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE
);

-- 24
CREATE TABLE NOTIFICATIONS (
    notification_id INT AUTO_INCREMENT PRIMARY KEY,
    recipient_type VARCHAR(255) CHECK (recipient_type IN ('USER', 'SELLER')),
    recipient_id INT,
    notification_text TEXT,
    is_read BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (recipient_id) REFERENCES USERS(user_id) ON DELETE CASCADE,
    FOREIGN KEY (recipient_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE
);

-- 25
CREATE TABLE ORDER_STATISTICS (
    stat_id INT AUTO_INCREMENT PRIMARY KEY,
    seller_id INT,
    total_orders INT DEFAULT 0,
    pending_delivery INT DEFAULT 0,
    delivered_orders INT DEFAULT 0,
    cancelled_orders INT DEFAULT 0,
    returned_orders INT DEFAULT 0,
    complaint_count INT DEFAULT 0,
    computed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (seller_id) REFERENCES SELLERS(seller_id) ON DELETE CASCADE
);

-- 26
CREATE TABLE INVENTORY (
    inventory_id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT,
    current_stock INT DEFAULT 0,
    reserved_stock INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (product_id) REFERENCES PRODUCTS(product_id) ON DELETE CASCADE
);

-- 27
CREATE TABLE STOCK_MOVEMENTS (
    movement_id INT AUTO_INCREMENT PRIMARY KEY,
    inventory_id INT,
    movement_type VARCHAR(255) CHECK (movement_type IN ('IN', 'OUT', 'RESERVE', 'RELEASE')),
    quantity INT,
    note TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at TIMESTAMP NULL,
    FOREIGN KEY (inventory_id) REFERENCES INVENTORY(inventory_id) ON DELETE CASCADE
);