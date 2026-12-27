CREATE TABLE products (
    sku VARCHAR(40) PRIMARY KEY,
    quantity INTEGER NOT NULL
);

CREATE TABLE orders (
    marketplace VARCHAR(20) NOT NULL,
    order_id VARCHAR(60) NOT NULL,
    PRIMARY KEY (marketplace, order_id)
);
