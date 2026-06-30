CREATE DATABASE IF NOT EXISTS wardrobe_tracker
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE wardrobe_tracker;

-- ============================================================
-- USERS
-- ============================================================
CREATE TABLE users (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(100)        NOT NULL,
  email       VARCHAR(150)        NOT NULL UNIQUE,
  password    VARCHAR(255)        NOT NULL,
  avatar      VARCHAR(255)            NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- CATEGORIES (jenis pakaian: Atasan, Celana, Sepatu, dst)
-- ============================================================
CREATE TABLE categories (
  id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name  VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ============================================================
-- CLOTHES
-- ============================================================
CREATE TABLE clothes (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id      INT UNSIGNED     NOT NULL,
  category_id  INT UNSIGNED     NOT NULL,
  name         VARCHAR(150)     NOT NULL,
  brand        VARCHAR(100)         NULL,
  color        VARCHAR(50)          NULL,
  size         VARCHAR(20)          NULL,
  photo        VARCHAR(255)         NULL,
  notes        TEXT                 NULL,
  created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  INDEX idx_clothes_user     (user_id),
  INDEX idx_clothes_category (category_id)
) ENGINE=InnoDB;

-- ============================================================
-- OUTFITS (kombinasi beberapa pakaian)
-- ============================================================
CREATE TABLE outfits (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED  NOT NULL,
  name        VARCHAR(150)  NOT NULL,
  occasion    VARCHAR(100)      NULL,
  notes       TEXT              NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_outfits_user (user_id)
) ENGINE=InnoDB;

-- ============================================================
-- OUTFIT_ITEMS (pakaian yang masuk ke outfit — pivot table)
-- ============================================================
CREATE TABLE outfit_items (
  outfit_id  INT UNSIGNED NOT NULL,
  clothes_id INT UNSIGNED NOT NULL,

  PRIMARY KEY (outfit_id, clothes_id),
  FOREIGN KEY (outfit_id)  REFERENCES outfits(id) ON DELETE CASCADE,
  FOREIGN KEY (clothes_id) REFERENCES clothes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TRIPS (perjalanan)
-- ============================================================
CREATE TABLE trips (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED  NOT NULL,
  name        VARCHAR(150)  NOT NULL,
  destination VARCHAR(150)      NULL,
  start_date  DATE              NULL,
  end_date    DATE              NULL,
  notes       TEXT              NULL,
  created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_trips_user (user_id)
) ENGINE=InnoDB;

-- ============================================================
-- TRIP_OUTFITS (outfit yang dibawa dalam trip — pivot table)
-- ============================================================
CREATE TABLE trip_outfits (
  trip_id    INT UNSIGNED NOT NULL,
  outfit_id  INT UNSIGNED NOT NULL,

  PRIMARY KEY (trip_id, outfit_id),
  FOREIGN KEY (trip_id)   REFERENCES trips(id)   ON DELETE CASCADE,
  FOREIGN KEY (outfit_id) REFERENCES outfits(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- SAMPLE DATA
-- ============================================================
INSERT INTO categories (name) VALUES
  ('Atasan'),
  ('Bawahan'),
  ('Sepatu'),
  ('Aksesoris'),
  ('Jaket / Outer'),
  ('Pakaian Dalam'),
  ('Tas');