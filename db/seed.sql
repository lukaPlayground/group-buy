-- 계정 비밀번호: password (bcrypt)
INSERT INTO users (email, password, name, role) VALUES
('admin@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'admin'),
('user1@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '홍길동', 'user'),
('user2@demo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '김철수', 'user');

INSERT INTO gb_goods (name, price, image_url) VALUES
('제주 감귤 5kg', 28000, NULL),
('경북 사과 10kg', 45000, NULL),
('완도 전복 1kg', 62000, NULL),
('남해 멸치 500g', 18000, NULL),
('보성 녹차 세트', 35000, NULL);

INSERT INTO gb_settings (cost_rate_max) VALUES (30);

-- 진행중(03) 싱글 바스켓
INSERT INTO gb_baskets (code, goods_no, type, progress, target_qty, current_qty, diy_price, end_at) VALUES
('GB20240101001', 1, 's', '03', 50, 32, 24000, DATE_ADD(NOW(), INTERVAL 7 DAY)),
('GB20240101002', 2, 's', '03', 30, 30, 40000, DATE_ADD(NOW(), INTERVAL 3 DAY)),
('GB20240101003', 3, 'm', '03', 20, 8,  55000, DATE_ADD(NOW(), INTERVAL 14 DAY));

-- 시작대기(01)
INSERT INTO gb_baskets (code, goods_no, type, progress, target_qty, current_qty, diy_price, end_at) VALUES
('GB20240101004', 4, 's', '01', 100, 0, 15000, DATE_ADD(NOW(), INTERVAL 30 DAY));

-- 결제성공(08)
INSERT INTO gb_baskets (code, goods_no, type, progress, target_qty, current_qty, diy_price, end_at) VALUES
('GB20240101005', 5, 's', '08', 40, 40, 30000, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- 신청 내역
INSERT INTO gb_applies (basket_code, mem_no, status, pay_status) VALUES
('GB20240101001', 2, '01', '01'),
('GB20240101002', 2, '01', '02'),
('GB20240101003', 3, '01', '01');
