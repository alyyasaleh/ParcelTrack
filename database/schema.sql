-- database/schema.sql  (ParcelTrack Lite - shared by all three modules)
-- Written for MySQL 8.0.16+ or the MariaDB 10.4+ that XAMPP ships (both enforce CHECK). NOT run on a MySQL/MariaDB server by the author: run it yourself and report any error.
-- Run once:  mysql -u root -p < database/schema.sql

CREATE DATABASE IF NOT EXISTS parceltrack CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parceltrack;

DROP TABLE IF EXISTS delivery_proofs;
DROP TABLE IF EXISTS parcel_status_history;
DROP TABLE IF EXISTS parcels;
DROP TABLE IF EXISTS users;

-- Owner: M1 -------------------------------------------------------------
CREATE TABLE users (
    user_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    full_name       VARCHAR(100) NOT NULL,
    username        VARCHAR(30)  NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,                       -- bcrypt hash, never the password
    role            ENUM('seller','rider','admin') NOT NULL,
    is_active       TINYINT(1)   NOT NULL DEFAULT 1,             -- 0 = disabled (policy P1)
    failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,             -- login lockout
    locked_until    DATETIME     NULL,
    created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id),
    UNIQUE KEY uq_users_username (username)
) ENGINE=InnoDB;

-- Owner: M2 (M3 updates rider_id and current_status) --------------------
CREATE TABLE parcels (
    parcel_id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tracking_number   VARCHAR(32)  NOT NULL,
    seller_id         INT UNSIGNED NOT NULL,
    rider_id          INT UNSIGNED NULL,                         -- NULL until the admin assigns a rider
    recipient_name    VARCHAR(100) NOT NULL,
    recipient_phone   VARCHAR(20)  NOT NULL,
    recipient_address VARCHAR(255) NOT NULL,
    weight_kg         DECIMAL(6,2) NOT NULL,
    current_status    ENUM('Registered','Assigned','Out for Delivery','Delivered','Failed') NOT NULL DEFAULT 'Registered',
    PRIMARY KEY (parcel_id),
    UNIQUE KEY uq_parcels_tracking (tracking_number),
    KEY idx_parcels_seller (seller_id),
    KEY idx_parcels_rider (rider_id),
    CONSTRAINT fk_parcels_seller FOREIGN KEY (seller_id) REFERENCES users (user_id) ON DELETE RESTRICT,
    CONSTRAINT fk_parcels_rider  FOREIGN KEY (rider_id)  REFERENCES users (user_id) ON DELETE RESTRICT,
    CONSTRAINT chk_parcels_weight CHECK (weight_kg > 0)
) ENGINE=InnoDB;

-- One row per status change: who changed it and when (M2 writes "Registered", M3 writes the rest)
CREATE TABLE parcel_status_history (
    history_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parcel_id  INT UNSIGNED NOT NULL,
    status     ENUM('Registered','Assigned','Out for Delivery','Delivered','Failed') NOT NULL,
    changed_by INT UNSIGNED NOT NULL,
    changed_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (history_id),
    KEY idx_history_parcel (parcel_id),
    CONSTRAINT fk_history_parcel FOREIGN KEY (parcel_id)  REFERENCES parcels (parcel_id) ON DELETE RESTRICT,
    CONSTRAINT fk_history_user   FOREIGN KEY (changed_by) REFERENCES users (user_id)     ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Owner: M3 -------------------------------------------------------------
CREATE TABLE delivery_proofs (
    proof_id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
    parcel_id       INT UNSIGNED NOT NULL,
    stored_filename VARCHAR(64)  NOT NULL,                       -- random name; the file is in storage/uploads
    file_type       VARCHAR(4)   NOT NULL,                       -- 'jpg' or 'png'
    file_size       INT UNSIGNED NOT NULL,
    uploaded_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (proof_id),
    UNIQUE KEY uq_proofs_parcel (parcel_id),                     -- one photo per parcel
    CONSTRAINT fk_proofs_parcel FOREIGN KEY (parcel_id) REFERENCES parcels (parcel_id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- Least-privilege database account for the web app (run as root, change the password first):
-- CREATE USER 'pt_app'@'localhost' IDENTIFIED BY 'USE_A_LONG_RANDOM_PASSWORD';
-- GRANT SELECT, INSERT, UPDATE ON parceltrack.* TO 'pt_app'@'localhost';
-- FLUSH PRIVILEGES;
