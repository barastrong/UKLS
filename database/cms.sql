-- CMS UKLS: pengaturan situs dan status pesanan.
-- Jalankan sekali pada database yang sudah ada: mysql -u <user> -p ukl < database/cms.sql

CREATE TABLE IF NOT EXISTS site_settings (
    setting_key VARCHAR(80) NOT NULL,
    setting_value TEXT NOT NULL,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE topup
    ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending' AFTER payment_method;
