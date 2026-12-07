CREATE DATABASE IF NOT EXISTS tumbuloka CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE tumbuloka;

CREATE TABLE IF NOT EXISTS users (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('pengguna','admin') NOT NULL DEFAULT 'pengguna',
  garden_initialized TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  id VARCHAR(50) NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(60) NOT NULL,
  icon VARCHAR(24) NOT NULL DEFAULT '🌱',
  PRIMARY KEY (id,user_id),
  CONSTRAINT fk_categories_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS care_types (
  id VARCHAR(50) NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  name VARCHAR(60) NOT NULL,
  description VARCHAR(255) NOT NULL,
  PRIMARY KEY (id,user_id),
  CONSTRAINT fk_care_types_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS plants (
  id VARCHAR(50) NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  category_id VARCHAR(50) NOT NULL,
  name VARCHAR(100) NOT NULL,
  location VARCHAR(120) NOT NULL,
  planted_at DATE NOT NULL,
  condition_text VARCHAR(40) NOT NULL,
  emoji VARCHAR(24) NOT NULL DEFAULT '🌱',
  PRIMARY KEY (id,user_id),
  KEY idx_plants_category (category_id,user_id),
  CONSTRAINT fk_plants_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_plants_category FOREIGN KEY (category_id,user_id) REFERENCES categories(id,user_id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS care_logs (
  id VARCHAR(50) NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL,
  plant_id VARCHAR(50) NOT NULL,
  type_id VARCHAR(50) NOT NULL,
  care_date DATE NOT NULL,
  note TEXT NOT NULL,
  PRIMARY KEY (id,user_id),
  KEY idx_logs_date (user_id,care_date),
  CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_logs_plant FOREIGN KEY (plant_id,user_id) REFERENCES plants(id,user_id) ON DELETE CASCADE,
  CONSTRAINT fk_logs_type FOREIGN KEY (type_id,user_id) REFERENCES care_types(id,user_id) ON DELETE CASCADE
) ENGINE=InnoDB;
