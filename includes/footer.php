</main>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a href="<?= SITE_URL ?>/index.php" class="logo" style="color:#f7f2e9">
                <span class="logo-mark">✦</span>
                <span class="logo-text">
                    <small>Maison de Beauté</small>
                    <strong>LOTUS SPA</strong>
                </span>
            </a>
            <p>Không gian trị liệu im lặng giữa Sài Gòn. Sen, đá nóng Himalaya, vàng 24K và những nghi thức được soạn riêng cho từng làn da.</p>
            <form class="newsletter" action="<?= pageUrl('bantin.php') ?>" method="post">
                <input type="email" name="email" required placeholder="Email nhận nhật ký theo mùa">
                <button type="submit">Gửi</button>
            </form>
        </div>
        <div>
            <h4>Khám phá</h4>
            <a href="<?= pageUrl('gioithieu.php') ?>">Câu chuyện</a>
            <a href="<?= pageUrl('khampha/doingu.php') ?>">Đội ngũ</a>
            <a href="<?= pageUrl('khampha/khonggian.php') ?>">Không gian</a>
            <a href="<?= pageUrl('nhatky/') ?>">Nhật ký sắc đẹp</a>
            <a href="<?= pageUrl('khampha/thanhvien.php') ?>">Thành viên</a>
            <a href="<?= pageUrl('khampha/quatang.php') ?>">Thẻ quà tặng</a>
        </div>
        <div>
            <h4>Dịch vụ</h4>
            <a href="<?= pageUrl('dichvu/') ?>">Menu trị liệu</a>
            <a href="<?= pageUrl('dichvu/goi.php') ?>">Gói liệu trình</a>
            <a href="<?= pageUrl('dat-lich.php') ?>">Đặt lịch online</a>
            <a href="<?= SITE_URL ?>/khachhang/dangky.php">Tạo tài khoản</a>
            <a href="<?= pageUrl('lienhe.php') ?>">Liên hệ concierge</a>
        </div>
        <div>
            <h4>Maison</h4>
            <p>123 Đường Hoa Sen, Quận 1<br>TP. Hồ Chí Minh</p>
            <p>1900 1234 · cskh@spa.vn</p>
            <p>08:00 — 21:00<br>Mở cửa cả tuần, kể cả lễ</p>
        </div>
    </div>
    <div class="container footer-bottom">
        <span>&copy; <?= date('Y') ?> <?= SITE_NAME ?>. Mọi quyền được bảo lưu.</span>
        <span>Trải nghiệm sang trọng · Đặt lịch trước 2 giờ</span>
    </div>
</footer>

<div id="chat-widget">
    <button id="chat-toggle-btn" aria-label="Mở chat hỗ trợ">✦</button>
    <div id="chat-box" class="hidden">
        <div class="chat-header">
            <span>Concierge AI — <?= SITE_NAME ?></span>
            <button id="chat-close-btn" type="button">&times;</button>
        </div>
        <div id="chat-messages"></div>
        <div class="chat-input-area">
            <input type="text" id="chat-input" placeholder="Hỏi về liệu trình, giờ trống, giá...">
            <button type="button" id="chat-send-btn">Gửi</button>
        </div>
    </div>
</div>
<button type="button" class="to-top" id="to-top" aria-label="Lên đầu trang">↑</button>
<div class="lightbox" id="lightbox">
    <button type="button" id="lightbox-close" aria-label="Đóng">×</button>
    <img alt="">
</div>

<script>window.SITE_URL_JS = "<?= SITE_URL ?>";</script>
<script src="<?= SITE_URL ?>/assets/js/chatbot.js"></script>
<script src="<?= SITE_URL ?>/assets/js/main.js"></script>
</body>
</html>
