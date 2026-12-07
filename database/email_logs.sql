USE spa_booking;

CREATE TABLE IF NOT EXISTS email_logs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_id INT DEFAULT NULL,
    to_email VARCHAR(150) NOT NULL,
    subject VARCHAR(255) NOT NULL,
    body_html MEDIUMTEXT,
    type VARCHAR(50) DEFAULT 'general',
    status ENUM('logged','sent','failed') DEFAULT 'logged',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email_logs_type (type),
    INDEX idx_email_logs_created (created_at)
) ENGINE=InnoDB;
