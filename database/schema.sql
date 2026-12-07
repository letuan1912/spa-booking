-- =========================================================
-- SPA BOOKING SYSTEM - DATABASE SCHEMA
-- =========================================================
CREATE DATABASE IF NOT EXISTS spa_booking CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE spa_booking;

-- --------------------------------------------------------
-- Bảng admin (quản trị viên)
-- --------------------------------------------------------
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(150) DEFAULT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    role ENUM('super_admin','staff') DEFAULT 'staff',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng khách hàng
-- --------------------------------------------------------
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    phone VARCHAR(20) NOT NULL,
    password VARCHAR(255) NOT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    status ENUM('active','blocked') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng danh mục dịch vụ
-- --------------------------------------------------------
CREATE TABLE service_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    slug VARCHAR(120) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng dịch vụ spa
-- --------------------------------------------------------
CREATE TABLE services (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT DEFAULT NULL,
    name VARCHAR(150) NOT NULL,
    slug VARCHAR(180) NOT NULL UNIQUE,
    description TEXT,
    duration_minutes INT NOT NULL DEFAULT 60,
    price DECIMAL(12,2) NOT NULL DEFAULT 0,
    image VARCHAR(255) DEFAULT NULL,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng nhân viên / kỹ thuật viên
-- --------------------------------------------------------
CREATE TABLE staff (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    email VARCHAR(150),
    avatar VARCHAR(255) DEFAULT NULL,
    bio TEXT,
    status ENUM('active','inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Dịch vụ mà từng nhân viên có thể thực hiện
CREATE TABLE staff_services (
    staff_id INT NOT NULL,
    service_id INT NOT NULL,
    PRIMARY KEY (staff_id, service_id),
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Lịch làm việc nhân viên (giờ mở cửa theo thứ trong tuần)
-- --------------------------------------------------------
CREATE TABLE staff_schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    weekday TINYINT NOT NULL, -- 0=CN,1=T2...6=T7
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng lịch hẹn
-- --------------------------------------------------------
CREATE TABLE appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT NOT NULL,
    service_id INT NOT NULL,
    staff_id INT DEFAULT NULL,
    appointment_date DATE NOT NULL,
    appointment_time TIME NOT NULL,
    duration_minutes INT NOT NULL DEFAULT 60,
    status ENUM('pending','confirmed','completed','cancelled') DEFAULT 'pending',
    payment_status ENUM('unpaid','paid','refunded') DEFAULT 'unpaid',
    note TEXT,
    reminder_sent TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id),
    FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng thanh toán
-- --------------------------------------------------------
CREATE TABLE payments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    appointment_id INT NOT NULL,
    amount DECIMAL(12,2) NOT NULL,
    method ENUM('vnpay','momo','cash') DEFAULT 'vnpay',
    transaction_code VARCHAR(100) DEFAULT NULL,
    status ENUM('pending','success','failed') DEFAULT 'pending',
    paid_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng lịch sử chat với AI
-- --------------------------------------------------------
CREATE TABLE chat_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    session_id VARCHAR(100) NOT NULL,
    customer_id INT DEFAULT NULL,
    sender ENUM('user','ai') NOT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Dữ liệu mẫu
-- --------------------------------------------------------
INSERT INTO admins (username, email, password, full_name, role) VALUES
('admin', 'admin@lotusspa.local', '', 'Quản trị viên', 'super_admin'),
('staff', 'staff@lotusspa.local', '', 'Nhân viên quản trị', 'staff');
-- Tài khoản mẫu không có mật khẩu mặc định. Đặt password hash riêng trước khi đăng nhập.

INSERT INTO service_categories (name, slug) VALUES
('Chăm sóc da mặt', 'cham-soc-da-mat'),
('Massage toàn thân', 'massage-toan-than'),
('Chăm sóc móng', 'cham-soc-mong');

INSERT INTO services (category_id, name, slug, description, duration_minutes, price) VALUES
(1, 'Chăm sóc da cơ bản', 'cham-soc-da-co-ban', 'Làm sạch sâu, dưỡng ẩm cho da mặt', 60, 350000),
(2, 'Massage thư giãn toàn thân', 'massage-thu-gian', 'Massage giảm căng thẳng, phục hồi năng lượng', 90, 500000),
(3, 'Chăm sóc móng tay/chân', 'cham-soc-mong', 'Cắt tỉa, sơn gel móng tay chân', 45, 250000);

INSERT INTO staff (full_name, phone, email, bio) VALUES
('Nguyễn Thị Lan', '0901234567', 'lan@spa.vn', 'Chuyên viên chăm sóc da 5 năm kinh nghiệm'),
('Trần Văn Minh', '0912345678', 'minh@spa.vn', 'Chuyên viên massage trị liệu');

INSERT INTO staff_services (staff_id, service_id) VALUES (1,1),(2,2),(1,3),(2,3);

INSERT INTO staff_schedule (staff_id, weekday, start_time, end_time) VALUES
(1,1,'08:00:00','17:00:00'),(1,2,'08:00:00','17:00:00'),(1,3,'08:00:00','17:00:00'),
(1,4,'08:00:00','17:00:00'),(1,5,'08:00:00','17:00:00'),
(2,1,'09:00:00','18:00:00'),(2,2,'09:00:00','18:00:00'),(2,3,'09:00:00','18:00:00'),
(2,4,'09:00:00','18:00:00'),(2,5,'09:00:00','18:00:00'),(2,6,'09:00:00','13:00:00');
