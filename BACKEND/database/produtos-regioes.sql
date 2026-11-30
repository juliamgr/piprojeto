-- Importe no banco principal, após agricultores-marketplace.sql.
-- Aditiva e repetível: não altera os produtos existentes.
CREATE TABLE IF NOT EXISTS agro_product_delivery_areas (
    product_id INT UNSIGNED NOT NULL,
    city_ibge INT UNSIGNED NOT NULL,
    PRIMARY KEY (product_id, city_ibge),
    INDEX idx_agro_product_area_city (city_ibge),
    CONSTRAINT fk_agro_product_area_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
    CONSTRAINT fk_agro_product_area_city FOREIGN KEY (city_ibge) REFERENCES agro_cities(ibge_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
