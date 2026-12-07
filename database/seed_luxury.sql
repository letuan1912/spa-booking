USE spa_booking;

INSERT INTO admins (username, email, password, full_name, role) VALUES
('admin', 'admin@lotusspa.local', '$2y$10$U25wXiV6kDWB1AuiHW0sI.QMMywg6RyLV08PuCDnj58VhcRLihqVe', 'Quản trị viên', 'super_admin'),
('staff', 'staff@lotusspa.local', '$2y$10$2ESkRWrO4wPpUhLJLBw3Ge46j6z.4HnFx3JzufprWMopGJyO.GzLi', 'Nhân viên quản trị', 'staff')
ON DUPLICATE KEY UPDATE
    email = VALUES(email),
    password = VALUES(password),
    full_name = VALUES(full_name),
    role = VALUES(role);

CREATE TABLE IF NOT EXISTS contact_messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(20) DEFAULT NULL,
    subject VARCHAR(200) DEFAULT NULL,
    message TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS subscribers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(150) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO service_categories (id, name, slug) VALUES
(1, 'Chăm sóc da mặt', 'cham-soc-da-mat'),
(2, 'Massage toàn thân', 'massage-toan-than'),
(3, 'Chăm sóc móng', 'cham-soc-mong'),
(4, 'Chăm sóc cơ thể', 'cham-soc-co-the'),
(5, 'Liệu pháp hương', 'lieu-phap-huong'),
(6, 'Dành cho cặp đôi', 'danh-cho-cap-doi')
ON DUPLICATE KEY UPDATE name = VALUES(name), slug = VALUES(slug);

INSERT INTO services (id, category_id, name, slug, description, duration_minutes, price, image, status) VALUES
(1, 1, 'Chăm sóc da cơ bản', 'cham-soc-da-co-ban',
 'Làm sạch sâu, massage mặt bạch ngọc, đắp mặt nạ dưỡng ẩm. Phù hợp da mệt mỏi, lần đầu đến Maison.',
 60, 350000, 'https://images.unsplash.com/photo-1570172616993-54ff1e5f4d8a?auto=format&fit=crop&w=1200&q=80', 'active'),
(2, 2, 'Massage thư giãn toàn thân', 'massage-thu-gian',
 'Dầu trầm và hoa sen, thao tác chậm 90 phút giúp hạ nhịp tim, giải phóng vai gáy dân văn phòng.',
 90, 500000, 'https://images.unsplash.com/photo-1600334089648-b0d9d3028eb2?auto=format&fit=crop&w=1200&q=80', 'active'),
(3, 3, 'Chăm sóc móng Signature', 'cham-soc-mong',
 'Ngâm thảo mộc, cắt tỉa, sơn gel bền màu. Kết thúc bằng dầu cuticle hoa nhài.',
 45, 250000, 'https://images.unsplash.com/photo-1610992015732-2449b76344bc?auto=format&fit=crop&w=1200&q=80', 'active'),
(4, 1, 'Gold Facial 24K', 'gold-facial-24k',
 'Huyết thanh vàng 24K, ánh sáng vàng và massage lifting. Da căng mướt, phù hợp trước sự kiện.',
 75, 1250000, 'https://images.unsplash.com/photo-1487412947147-5cebf100ffc2?auto=format&fit=crop&w=1200&q=80', 'active'),
(5, 1, 'Peel sinh học rau má', 'peel-sinh-hoc',
 'Enzyme đu đủ + rau má, không downtime. Phục hồi da sau nắng, mụn ẩn, lỗ chân lông.',
 45, 690000, 'https://images.unsplash.com/photo-1515377905703-c4788e51af15?auto=format&fit=crop&w=1200&q=80', 'active'),
(6, 2, 'Hot Stone Himalaya', 'hot-stone-himalaya',
 'Đá bazan 40–42°C đặt dọc sống lưng, vai, đùi. Trị liệu sâu cho người mất ngủ, đau cơ.',
 75, 780000, 'https://images.unsplash.com/photo-1544161515-4ab6ce6db874?auto=format&fit=crop&w=1200&q=80', 'active'),
(7, 2, 'Thai Stretch trị liệu', 'thai-stretch',
 'Kéo giãn yoga Thái kết hợp dầu sả. Giải phóng hông, cột sống — không dùng lực mạnh.',
 90, 720000, 'https://images.unsplash.com/photo-1519824145371-296894a0daa9?auto=format&fit=crop&w=1200&q=80', 'active'),
(8, 4, 'Body wrap tảo biển', 'body-wrap-tao-bien',
 'Tảo Nha Trang, muối hồng và khăn nóng. Detox nhẹ, làm mịn da body trước chuyến đi.',
 60, 850000, 'https://images.unsplash.com/photo-1540555700478-4be289fbecef?auto=format&fit=crop&w=1200&q=80', 'active'),
(9, 5, 'Aroma Ritual', 'aroma-ritual',
 'Chọn một trong bốn hợp hương (sen, trầm, cam bergamot, oải hương). Massage + xông hơi thảo mộc.',
 80, 690000, 'https://images.unsplash.com/photo-1608571423902-eed4a5ad8108?auto=format&fit=crop&w=1200&q=80', 'active'),
(10, 6, 'Private Couple', 'private-couple',
 'Phòng đôi, bồn thảo dược, hai chuyên viên đồng nhịp. Kèm trà Ô long và hoa tươi.',
 120, 2590000, 'https://images.unsplash.com/photo-1591343395082-e120087628b4?auto=format&fit=crop&w=1200&q=80', 'active'),
(11, 4, 'Foot Ritual thảo mộc', 'foot-ritual',
 'Ngâm chân gừng sả, massage reflexology 40 phút, kết thúc khăn lạnh bạc hà.',
 50, 320000, 'https://images.unsplash.com/photo-1519823551278-64ac92734f1b?auto=format&fit=crop&w=1200&q=80', 'active'),
(12, 1, 'Bridal Glow 3 buổi', 'bridal-glow',
 'Liệu trình cô dâu: phục hồi hàng rào — peel enzyme — gold facial. Soạn theo ngày trọng đại.',
 70, 1490000, 'https://images.unsplash.com/photo-1487412720507-e7ab37603c6f?auto=format&fit=crop&w=1200&q=80', 'active')
ON DUPLICATE KEY UPDATE
    category_id = VALUES(category_id), name = VALUES(name), slug = VALUES(slug),
    description = VALUES(description), duration_minutes = VALUES(duration_minutes),
    price = VALUES(price), image = VALUES(image), status = VALUES(status);

INSERT INTO staff (id, full_name, phone, email, avatar, bio, status) VALUES
(1, 'Nguyễn Thị Lan', '0901234567', 'lan@spa.vn',
 'https://images.unsplash.com/photo-1544005313-94ddf0286df2?auto=format&fit=crop&w=800&q=80',
 'Chuyên viên chăm sóc da 9 năm. Soạn liệu trình theo undertone và hàng rào da, không upsell.', 'active'),
(2, 'Trần Văn Minh', '0912345678', 'minh@spa.vn',
 'https://images.unsplash.com/photo-1500648767791-00dcc994a43e?auto=format&fit=crop&w=800&q=80',
 'Massage trị liệu, Thai stretch. Lực vừa, tập trung vai gáy và thắt lưng dân văn phòng.', 'active'),
(3, 'Lê Hoàng Yến', '0903456789', 'yen@spa.vn',
 'https://images.unsplash.com/photo-1531123897727-8f129e1688ce?auto=format&fit=crop&w=800&q=80',
 'Gold facial & bridal. Từng tu nghiệp Seoul, thao tác lifting nhẹ, da event trong 75 phút.', 'active'),
(4, 'Phạm Quốc Huy', '0914567890', 'huy@spa.vn',
 'https://images.unsplash.com/photo-1506794778202-cad84cf45f1d?auto=format&fit=crop&w=800&q=80',
 'Hot stone Himalaya. Giữ nhiệt đá ổn định, phòng im, nhiều khách ngủ tại giường trị liệu.', 'active'),
(5, 'Võ Minh Châu', '0905678901', 'chau@spa.vn',
 'https://images.unsplash.com/photo-1487412720507-e7ab37603c6f?auto=format&fit=crop&w=800&q=80',
 'Aromatherapist. Pha hợp hương sen–trầm theo trạng thái thần kinh, phụ trách phòng couple.', 'active')
ON DUPLICATE KEY UPDATE
    full_name = VALUES(full_name), phone = VALUES(phone), email = VALUES(email),
    avatar = VALUES(avatar), bio = VALUES(bio), status = VALUES(status);

INSERT IGNORE INTO staff_services (staff_id, service_id) VALUES
(1,1),(1,4),(1,5),(1,12),(1,3),
(2,2),(2,6),(2,7),(2,11),
(3,1),(3,4),(3,5),(3,12),
(4,2),(4,6),(4,7),(4,8),
(5,9),(5,10),(5,8),(5,11),(5,2);

INSERT IGNORE INTO staff_schedule (staff_id, weekday, start_time, end_time) VALUES
(3,1,'09:00:00','18:00:00'),(3,2,'09:00:00','18:00:00'),(3,3,'09:00:00','18:00:00'),
(3,4,'09:00:00','18:00:00'),(3,5,'09:00:00','18:00:00'),(3,6,'10:00:00','16:00:00'),
(4,1,'10:00:00','19:00:00'),(4,2,'10:00:00','19:00:00'),(4,3,'10:00:00','19:00:00'),
(4,4,'10:00:00','19:00:00'),(4,5,'10:00:00','19:00:00'),(4,0,'10:00:00','15:00:00'),
(5,1,'11:00:00','20:00:00'),(5,2,'11:00:00','20:00:00'),(5,3,'11:00:00','20:00:00'),
(5,4,'11:00:00','20:00:00'),(5,5,'11:00:00','20:00:00'),(5,6,'11:00:00','18:00:00');
