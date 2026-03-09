-- RUN THIS SQL IN YOUR DATABASE TO SETUP VOUCHER TYPES AND TEST USER

-- 1. Insert Voucher Types (if not exist)
INSERT INTO voucher_types (voucher_type_id, type_name, type_code) VALUES
(1, 'Receipt', 'RV'),
(2, 'Payment', 'PV'),
(3, 'Journal', 'JV'),
(4, 'Contra', 'CV')
ON DUPLICATE KEY UPDATE type_name=type_name;

-- 2. Insert Test User
-- Username: admin
-- Password: password
INSERT INTO users (username, password, full_name, user_type) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin User', 'Admin')
ON DUPLICATE KEY UPDATE username=username;

-- Done! Now you can login with:
-- Username: admin
-- Password: password
