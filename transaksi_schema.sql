CREATE TABLE IF NOT EXISTS sales (
    id_sale INT NOT NULL AUTO_INCREMENT,
    id_user INT NOT NULL,
    subtotal BIGINT UNSIGNED NOT NULL,
    discount_amount BIGINT UNSIGNED NOT NULL DEFAULT 0,
    total_amount BIGINT UNSIGNED NOT NULL,
    payment_method ENUM('cash', 'qris') NOT NULL DEFAULT 'cash',
    paid_amount BIGINT UNSIGNED NOT NULL,
    change_amount BIGINT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id_sale),
    KEY idx_sales_user_date (id_user, created_at),
    CONSTRAINT fk_sales_user
        FOREIGN KEY (id_user) REFERENCES users (id_user)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS sale_items (
    id_sale_item INT NOT NULL AUTO_INCREMENT,
    id_sale INT NOT NULL,
    id_product INT NOT NULL,
    product_name VARCHAR(100) NOT NULL,
    unit_price BIGINT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    line_total BIGINT UNSIGNED NOT NULL,
    PRIMARY KEY (id_sale_item),
    KEY idx_sale_items_sale (id_sale),
    CONSTRAINT fk_sale_items_sale
        FOREIGN KEY (id_sale) REFERENCES sales (id_sale)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
