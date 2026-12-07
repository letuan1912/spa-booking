-- Patch Google OAuth cho bang customers
-- Chay 1 lan: C:/xampp/mysql/bin/mysql -u root spa_booking < database/google_oauth.sql
-- hoac import qua phpMyAdmin

-- Them google_id + avatar (bo qua loi neu da ton tai)
ALTER TABLE customers ADD COLUMN google_id VARCHAR(64) DEFAULT NULL AFTER email;
ALTER TABLE customers ADD COLUMN avatar VARCHAR(255) DEFAULT NULL AFTER password;
ALTER TABLE customers ADD UNIQUE KEY uniq_google_id (google_id);
ALTER TABLE customers MODIFY password VARCHAR(255) DEFAULT NULL;
ALTER TABLE customers MODIFY phone VARCHAR(20) DEFAULT NULL;
