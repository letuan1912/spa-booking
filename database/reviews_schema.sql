-- =========================================================
-- REVIEW SYSTEM - DATABASE SCHEMA
-- =========================================================
USE spa_booking;

-- --------------------------------------------------------
-- Bảng đánh giá dịch vụ
-- --------------------------------------------------------
CREATE TABLE service_reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id INT NOT NULL,
    customer_id INT NOT NULL,
    appointment_id INT DEFAULT NULL,

    -- Đánh giá tổng thể
    overall_rating TINYINT NOT NULL CHECK (overall_rating BETWEEN 1 AND 5),

    -- Đánh giá chi tiết (JSON: {"chat_luong_dich_vu":5, "tay_nghe":5, ...})
    criteria_ratings JSON DEFAULT NULL,

    -- Nội dung đánh giá
    content TEXT DEFAULT NULL,

    -- Hình ảnh (JSON array: ["filename1.jpg", "filename2.jpg"])
    images JSON DEFAULT NULL,

    -- Trạng thái
    status ENUM('pending','approved','rejected') DEFAULT 'approved',
    is_verified TINYINT(1) DEFAULT 0, -- Đã sử dụng dịch vụ (có appointment completed)

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE SET NULL,

    -- Mỗi khách chỉ đánh giá 1 lần cho 1 dịch vụ
    UNIQUE KEY unique_customer_service (customer_id, service_id),
    INDEX idx_service_status (service_id, status, created_at DESC)
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng ảnh đính kèm đánh giá
-- --------------------------------------------------------
CREATE TABLE review_images (
    id INT AUTO_INCREMENT PRIMARY KEY,
    review_id INT NOT NULL,
    image_path VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (review_id) REFERENCES service_reviews(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng like đánh giá
-- --------------------------------------------------------
CREATE TABLE review_likes (
    review_id INT NOT NULL,
    customer_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (review_id, customer_id),
    FOREIGN KEY (review_id) REFERENCES service_reviews(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Bảng trả lời đánh giá (admin hoặc khách hàng khác)
-- --------------------------------------------------------
CREATE TABLE review_replies (
    id INT AUTO_INCREMENT PRIMARY KEY,
    review_id INT NOT NULL,
    customer_id INT DEFAULT NULL,
    admin_id INT DEFAULT NULL,
    reply_text TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    FOREIGN KEY (review_id) REFERENCES service_reviews(id) ON DELETE CASCADE,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,

    -- Hoặc customer hoặc admin
    CHECK ((customer_id IS NOT NULL AND admin_id IS NULL) OR (customer_id IS NULL AND admin_id IS NOT NULL))
) ENGINE=InnoDB;

-- --------------------------------------------------------
-- Index để tối ưu query
-- --------------------------------------------------------
CREATE INDEX idx_service_reviews_service ON service_reviews(service_id, status, created_at DESC);
CREATE INDEX idx_service_reviews_customer ON service_reviews(customer_id);
CREATE INDEX idx_service_reviews_verified ON service_reviews(is_verified_purchase);

-- --------------------------------------------------------
-- Dữ liệu mẫu
-- --------------------------------------------------------
-- Giả sử có customer_id=1 và service_id=1 (Chăm sóc da cơ bản)
INSERT INTO service_reviews (service_id, customer_id, appointment_id, overall_rating, quality_rating, skill_rating, service_attitude_rating, hygiene_rating, space_rating, price_rating, effectiveness_rating, review_text, is_verified_purchase) VALUES
(1, 1, NULL, 5, 5, 5, 5, 5, 4, 4, 5, 'Dịch vụ tuyệt vời! Làn da mình cải thiện rõ rệt sau liệu trình. Chị làm rất nhẹ nhàng và tư vấn nhiệt tình. Không gian spa sang trọng, sạch sẽ. Sẽ quay lại lần sau.', 1),
(1, 2, NULL, 4, 4, 5, 4, 5, 4, 3, 4, 'Tay nghề chị rất tốt, da mình mịn hẳn. Giá hơi cao một chút nhưng chất lượng xứng đáng.', 1),
(1, 3, NULL, 5, 5, 4, 5, 5, 5, 5, 5, 'Spa này là top 1 mình từng trải nghiệm tại Sài Gòn. Không gian đẹp, nhân viên nhiệt tình, kỹ thuật chuyên nghiệp. 10 điểm!', 1),
(2, 1, NULL, 5, 5, 5, 5, 4, 5, 5, 5, 'Massage rất đã, hết mỏi người luôn. Sẽ giới thiệu bạn bè đến.', 1),
(2, 4, NULL, 4, 4, 4, 5, 4, 4, 4, 4, 'Trải nghiệm tốt, giá cả hợp lý. Nhân viên thân thiện.', 1);

-- Thêm ảnh mẫu cho review đầu tiên
INSERT INTO review_images (review_id, image_path) VALUES
(1, 'review_1_1.jpg'),
(1, 'review_1_2.jpg');

-- Thêm likes mẫu
INSERT INTO review_likes (review_id, customer_id) VALUES
(1, 2),
(1, 3),
(1, 4),
(3, 1);
