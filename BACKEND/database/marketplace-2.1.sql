-- AgroLink 2.1: importe no banco principal após as migrações anteriores.
-- Reexecutável; não apaga registros nem altera proprietários automaticamente.
SET NAMES utf8mb4;
SET @agro_sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE products ADD COLUMN agro_moderation_status ENUM(''normal'',''suspenso'',''arquivado'') NOT NULL DEFAULT ''normal''',
 'SELECT 1') FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='agro_moderation_status');
PREPARE agro_stmt FROM @agro_sql;
EXECUTE agro_stmt;
DEALLOCATE PREPARE agro_stmt;
CREATE TABLE IF NOT EXISTS agro_product_moderation (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 product_id INT UNSIGNED NOT NULL,
 admin_id INT UNSIGNED NOT NULL,
 action_code VARCHAR(24) NOT NULL,
 previous_state VARCHAR(20) NOT NULL,
 next_state VARCHAR(20) NOT NULL,
 previous_profile_id INT UNSIGNED NULL,
 next_profile_id INT UNSIGNED NULL,
 note VARCHAR(1000) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_agro_mod_product(product_id,id),
 FOREIGN KEY(product_id) REFERENCES products(id),
 FOREIGN KEY(admin_id) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
