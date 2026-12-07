USE spa_booking;

-- Cho phép admin đăng nhập bằng email (ví dụ Gmail) thay vì chỉ username
ALTER TABLE admins ADD COLUMN email VARCHAR(150) DEFAULT NULL AFTER username;
ALTER TABLE admins ADD UNIQUE KEY uq_admins_email (email);

UPDATE admins SET email = 'admin@lotusspa.local' WHERE username = 'admin' AND email IS NULL;
