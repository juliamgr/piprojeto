-- Importar no banco principal APÓS agricultores-marketplace.sql e produtos-regioes.sql.
SET NAMES utf8mb4;
SET @agro_description_sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE products ADD COLUMN description TEXT NULL', 'SELECT 1')
 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='description');
PREPARE agro_description_stmt FROM @agro_description_sql;
EXECUTE agro_description_stmt;
DEALLOCATE PREPARE agro_description_stmt;
CREATE TABLE IF NOT EXISTS agro_farmer_favorites (
 user_id INT UNSIGNED NOT NULL,
 profile_id INT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(user_id,profile_id),
 INDEX idx_agro_favorite_profile(profile_id),
 CONSTRAINT fk_agro_favorite_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
 CONSTRAINT fk_agro_favorite_profile FOREIGN KEY(profile_id) REFERENCES agro_farmer_profiles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
