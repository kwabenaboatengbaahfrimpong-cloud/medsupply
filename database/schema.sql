-- AI contribution: Codex designed the schema and persistence relationships.
CREATE TABLE IF NOT EXISTS ms_users (
    id {{id}},
    name VARCHAR(100) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL,
    business_name VARCHAR(120),
    licence VARCHAR(80),
    business_status VARCHAR(20) NOT NULL DEFAULT 'none'
);
CREATE TABLE IF NOT EXISTS ms_products (
    id {{id}},
    name VARCHAR(120) NOT NULL,
    category VARCHAR(50) NOT NULL,
    description VARCHAR(500) NOT NULL,
    pack VARCHAR(60) NOT NULL,
    price INTEGER NOT NULL,
    bulk_price INTEGER NOT NULL,
    bulk_min INTEGER NOT NULL,
    stock INTEGER NOT NULL,
    expiry VARCHAR(10),
    active INTEGER NOT NULL DEFAULT 1
);
CREATE TABLE IF NOT EXISTS ms_orders (
    id {{id}},
    reference VARCHAR(24) NOT NULL UNIQUE,
    user_id {{fk}} NOT NULL,
    subtotal INTEGER NOT NULL,
    delivery INTEGER NOT NULL,
    total INTEGER NOT NULL,
    address VARCHAR(240) NOT NULL,
    payment_method VARCHAR(20) NOT NULL,
    payment_status VARCHAR(20) NOT NULL,
    status VARCHAR(30) NOT NULL,
    created_at VARCHAR(30) NOT NULL,
    FOREIGN KEY (user_id) REFERENCES ms_users(id)
);
CREATE TABLE IF NOT EXISTS ms_order_items (
    order_id {{fk}} NOT NULL,
    product_id {{fk}} NOT NULL,
    product_name VARCHAR(120) NOT NULL,
    quantity INTEGER NOT NULL,
    price INTEGER NOT NULL,
    PRIMARY KEY (order_id, product_id),
    FOREIGN KEY (order_id) REFERENCES ms_orders(id),
    FOREIGN KEY (product_id) REFERENCES ms_products(id)
);
CREATE TABLE IF NOT EXISTS ms_order_events (
    id {{id}},
    order_id {{fk}} NOT NULL,
    status VARCHAR(30) NOT NULL,
    occurred_at VARCHAR(30) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES ms_orders(id)
);
CREATE TABLE IF NOT EXISTS ms_product_media (
    product_id {{fk}} PRIMARY KEY,
    asset_key VARCHAR(40) NOT NULL,
    FOREIGN KEY (product_id) REFERENCES ms_products(id)
);
