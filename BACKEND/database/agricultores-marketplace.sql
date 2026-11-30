-- AgroLink Marketplace v1 | IMPORTAR NO BANCO PRINCIPAL, junto das tabelas users, admins e products.
-- MIGRAÇÃO ADITIVA: não apaga ou altera contas, pedidos nem produtos existentes.
-- Execute primeiro BACKEND/database/schema.sql caso o banco ainda não tenha as tabelas originais.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS agro_regions (
 id TINYINT UNSIGNED PRIMARY KEY,
 slug VARCHAR(40) NOT NULL UNIQUE,
 name VARCHAR(90) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO agro_regions (id,slug,name) VALUES
(1,'metropolitana','Região Metropolitana'),(2,'serra','Serra Gaúcha'),
(3,'litoral-norte','Litoral Norte'),(4,'norte','Região Norte'),
(5,'sul','Região Sul'),(6,'fronteira','Campanha e Fronteira Oeste'),
(7,'central','Região Central'),(8,'vales','Vales'),(9,'noroeste','Noroeste e Missões')
ON DUPLICATE KEY UPDATE name=VALUES(name);

CREATE TABLE IF NOT EXISTS agro_cities (
 ibge_code INT UNSIGNED PRIMARY KEY,
 name VARCHAR(110) NOT NULL,
 uf CHAR(2) NOT NULL DEFAULT 'RS',
 region_id TINYINT UNSIGNED NOT NULL,
 UNIQUE KEY uq_agro_city_name (name,uf),
 INDEX idx_agro_city_region(region_id),
 CONSTRAINT fk_agro_city_region FOREIGN KEY(region_id) REFERENCES agro_regions(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- Cidades de partida: o importador oficial completa os 497 municípios do RS.
INSERT INTO agro_cities(ibge_code,name,region_id) VALUES
(4314902,'Porto Alegre',1),(4304606,'Canoas',1),(4323002,'Viamão',1),(4309308,'Guaíba',1),
(4309209,'Gravataí',1),(4313409,'Novo Hamburgo',1),(4318705,'São Leopoldo',1),
(4305108,'Caxias do Sul',2),(4302105,'Bento Gonçalves',2),(4307906,'Farroupilha',2),
(4308607,'Garibaldi',2),(4318200,'São Francisco de Paula',2),
(4321501,'Torres',3),(4313508,'Osório',3),(4321600,'Tramandaí',3),
(4304630,'Capão da Canoa',3),(4306551,'Imbé',3),
(4314100,'Passo Fundo',4),(4307005,'Erechim',4),(4308508,'Frederico Westphalen',4),
(4314407,'Pelotas',5),(4315602,'Rio Grande',5),(4318804,'São Lourenço do Sul',5),
(4322400,'Uruguaiana',6),(4317103,'Santana do Livramento',6),
(4301602,'Bagé',6),(4306601,'Dom Pedrito',6),
(4316907,'Santa Maria',7),(4303004,'Cachoeira do Sul',7),
(4316808,'Santa Cruz do Sul',8),(4311403,'Lajeado',8),
(4310207,'Ijuí',9)
ON DUPLICATE KEY UPDATE name=VALUES(name),region_id=VALUES(region_id);

CREATE TABLE IF NOT EXISTS agro_farmer_profiles (
 id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id INT UNSIGNED NOT NULL UNIQUE,
 slug VARCHAR(120) NOT NULL UNIQUE,
 farm_name VARCHAR(120) NOT NULL,
 public_name VARCHAR(120) NOT NULL,
 bio TEXT NOT NULL,
 city_ibge INT UNSIGNED NOT NULL,
 neighborhood VARCHAR(100) NOT NULL DEFAULT '',
 delivery_mode ENUM('entrega','retirada','ambos') NOT NULL DEFAULT 'retirada',
 document_type ENUM('caf','dap','outro','nao_informado') NOT NULL DEFAULT 'nao_informado',
 document_reference VARCHAR(100) NOT NULL DEFAULT '',
 family_declaration TINYINT(1) NOT NULL DEFAULT 0,
 verification_status ENUM('pendente','aprovado','recusado','suspenso') NOT NULL DEFAULT 'pendente',
 review_notes VARCHAR(1000) NOT NULL DEFAULT '',
 reviewed_by INT UNSIGNED NULL,
 reviewed_at DATETIME NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 INDEX idx_agro_profile_status(verification_status,city_ibge),
 CONSTRAINT fk_agro_profile_user FOREIGN KEY (user_id) REFERENCES users(id),
 CONSTRAINT fk_agro_profile_city FOREIGN KEY (city_ibge) REFERENCES agro_cities(ibge_code),
 CONSTRAINT fk_agro_profile_admin FOREIGN KEY (reviewed_by) REFERENCES admins(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agro_delivery_areas (
 profile_id INT UNSIGNED NOT NULL,
 city_ibge INT UNSIGNED NOT NULL,
 PRIMARY KEY(profile_id,city_ibge),
 INDEX idx_agro_area_city(city_ibge),
 CONSTRAINT fk_agro_area_profile FOREIGN KEY(profile_id) REFERENCES agro_farmer_profiles(id) ON DELETE CASCADE,
 CONSTRAINT fk_agro_area_city FOREIGN KEY(city_ibge) REFERENCES agro_cities(ibge_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS agro_verification_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 profile_id INT UNSIGNED NOT NULL,
 admin_id INT UNSIGNED NOT NULL,
 old_status VARCHAR(20) NOT NULL,
 new_status VARCHAR(20) NOT NULL,
 note VARCHAR(1000) NOT NULL DEFAULT '',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(profile_id) REFERENCES agro_farmer_profiles(id),
 FOREIGN KEY(admin_id) REFERENCES admins(id),
 INDEX idx_agro_audit_profile(profile_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vínculo opcional: mantém os produtos antigos sem agricultor associado.
SET @agro_sql = (SELECT IF(COUNT(*)=0,
 'ALTER TABLE products ADD COLUMN agro_profile_id INT UNSIGNED NULL, ADD INDEX idx_agro_product_profile(agro_profile_id), ADD CONSTRAINT fk_agro_product_profile FOREIGN KEY (agro_profile_id) REFERENCES agro_farmer_profiles(id)',
 'SELECT 1') FROM information_schema.COLUMNS
 WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='products' AND COLUMN_NAME='agro_profile_id');
PREPARE agro_stmt FROM @agro_sql;
EXECUTE agro_stmt;
DEALLOCATE PREPARE agro_stmt;
