SET NAMES utf8mb4;
SET time_zone = '+07:00';

-- Admin account
-- password (plain for current app fallback): admin123
INSERT INTO users (id, name, email, phone, username, password, role, status, created_at, updated_at) VALUES
(1, 'System Admin', 'admin@local.test', '0900000000', 'admin', 'admin123', 'admin', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
name = VALUES(name),
email = VALUES(email),
phone = VALUES(phone),
username = VALUES(username),
password = VALUES(password),
role = VALUES(role),
status = VALUES(status),
updated_at = NOW();

-- Genres (loaiphim -> genres)
INSERT INTO genres (id, name, description, status, created_at, updated_at) VALUES
(1, 'Kinh Dị', NULL, 1, NOW(), NOW()),
(2, 'Ngôn Tình', NULL, 1, NOW(), NOW()),
(3, 'Hài', NULL, 1, NOW(), NOW()),
(5, 'Ca nhạc', NULL, 1, NOW(), NOW()),
(8, 'Cổ Trang', NULL, 1, NOW(), NOW()),
(9, 'Hoạt Hình', NULL, 1, NOW(), NOW()),
(13, 'Hành Động', NULL, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
name = VALUES(name),
updated_at = NOW();

-- Cinemas / Rooms base seed for showtimes mapping
INSERT INTO cinemas (id, name, address, city, status, created_at, updated_at) VALUES
(1, 'CGV Landmark 81', '208 Nguyen Huu Canh, Binh Thanh', 'Ho Chi Minh', 1, NOW(), NOW()),
(2, 'BHD Star Pham Hung', 'Phan Huy Ich, Go Vap', 'Ho Chi Minh', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
name = VALUES(name),
address = VALUES(address),
city = VALUES(city),
status = VALUES(status),
updated_at = NOW();

INSERT INTO rooms (id, cinema_id, name, capacity, status, created_at, updated_at) VALUES
(1, 1, 'Phong 1', 120, 1, NOW(), NOW()),
(2, 1, 'Phong 2', 120, 1, NOW(), NOW()),
(10, 2, 'Phong 10', 180, 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
cinema_id = VALUES(cinema_id),
name = VALUES(name),
capacity = VALUES(capacity),
status = VALUES(status),
updated_at = NOW();

-- Movies (phim -> movies)
INSERT INTO movies (id, genre_id, name, director, actors, thumbnail, description, release_date, duration, country, age_rating, trailer_url, status, created_at, updated_at) VALUES
(5, 13, 'CUU', 'Justine Triet', 'Sandra Huller, Swann Arlaud, Milo Machado-Graner', 'sndhp_007c_g_vie-vn_68.58x101.6_.jpg', 'Se ra sao neu ban mac ket tren dao hoang voi tay sep dang ghet sau khi tro thanh nhung nguoi song sot duy nhat trong mot vu roi may bay? Bo qua hiem khich de cung sinh ton hay tiep tuc mang chuyen cu ra khoi, cau chuyen se duoc bat mi trong CUU - mot tac pham hai den tu nha 20th Century Studios se ra mat 30.01.2026', '2026-01-30', 113, 'Anh', 18, 'https://www.youtube.com/embed/dZdtN-Tce78', 1, NOW(), NOW()),
(6, 9, 'Bup be', 'Scott Cawthon', 'Scott Cawthon, Leon Riskin, Allen Simpson', 'Nam dem kinh hoang.jpg', 'Scott Cawthon, Leon Riskin, Allen Simpson', '2026-12-14', 123, 'Trung Quoc', 16, 'https://www.youtube.com/embed/RdW5xbBhDfk', 1, NOW(), NOW()),
(7, 13, 'DOI CAM LANG: AC MONG TRONG SUONG', 'Nguyen Quang Dung', 'Tran Thanh, Nguyen Trinh Hoan, Nguyen Tri Vien', '1200x1800-silent-hill.jpg', 'Sau khi nhan duoc la thu bi an tu nguoi ban gai da mat, James Sunderland cam thay bi thu hut boi thi tran Silent Hill va quyet dinh dat chan den do, mot thi tran tung quen thuoc nay da chim trong bong toi. Hang loat nhung thuc the quai quy nhu Kim Tu Thap Do, Y Ta Quy dang cho doi anh ta.', '2026-01-23', 106, 'Viet Nam', 13, 'https://www.youtube.com/embed/hktzirCnJmQ', 1, NOW(), NOW()),
(8, 2, 'THE MARVELS', 'Nia DaCosta', 'Brie Larson, Samuel L. Jackson, Zawe Ashton', 'Biet doi Marvels.jpg', 'Carol Danvers bi vuong vao suc manh cua Kamala Khan va Monica Rambeau, buoc ho phai hop tac voi nhau de cuu vu tru.', '2026-11-09', 233, 'My', 13, 'https://www.youtube.com/embed/rX1znA4na5I', 1, NOW(), NOW()),
(22, 3, 'QUY LUN TINH NGHICH: DONG TAM HIEP NHAC', 'Walt Dohrn, Tim Heitz', 'Anna Kendrick, Zooey Deschanel, Justin Timberlake', 'wolfoo va hon dao ky bi.jpg', 'Su xuat hien dot ngot cua John Dory, anh trai that lac da lau cua Branch mo ra qua khu bi mat duoc che giau bay lau nay cua Branch. Do la qua khu ve mot ban nhac co ten BroZone tung rat noi tieng nhung da tan ra.', '2026-11-23', 85, 'My', 6, 'https://www.youtube.com/embed/izi44lM_HSo', 1, NOW(), NOW()),
(24, 1, 'CHUA TE CUA NHUNG CHIEC NHAN - SU TRO VE CUA NHA VUA', 'Peter Jackson', 'Elijah Wood, Viggo Mortensen, Ian McKellen', 'la.jpg', 'Chuong cuoi cung cua loat phim Chua Te Cua Nhung Chiec Nhan mang toi tran chien cuoi cung giua thien va ac cung tuong lai cua Trung Dia.', '2026-12-26', 125, 'An Do', 18, 'https://www.youtube.com/embed/4qhMENRhQxo', 1, NOW(), NOW()),
(25, 13, 'BO GIA TRO LAI', 'Nam Dae-jung', 'Kang Ha-neul, Jung So-min, Kim Sun-young', 'bgtl-poster_doc.jpg', 'Bo phim ke ve ong Dang, mot trinh sat ngam buoc phai dan than vao mot cuoc chien khoc liet khi con gai ong, Yen, bat ngo bi bat coc.', '2026-12-20', 95, 'Han Quoc', 16, 'https://www.youtube.com/embed/081I7DXNknc', 1, NOW(), NOW()),
(26, 13, 'LINH TRUONG', 'Tran Huu Tan', 'Hoang Ha, Vo Dien Gia Huy, Huynh Thanh Truc', 'prm_miniteaser_700x1000.jpg', 'Khi ki nghi cua nhom ban bong hoa con ac mong kinh hoang ve noi so va ban nang sinh ton.', '2026-01-23', 89, 'Viet Nam', 18, 'https://www.youtube.com/embed/Ac5PuRpFeRU', 1, NOW(), NOW()),
(27, 1, 'HAM CA MAP', 'Victor Vu', 'Kaity Nguyen, Thuan Nguyen', 'jaw_imax_700x1000.jpg', 'Sau su co mot nguoi phu nu tre bi ca map sat hai khi dang boi gan bai tam cua thi tran du lich Amity.', '2026-01-23', 124, 'Viet Nam', 16, 'https://www.youtube.com/embed/TtS_V55VcxA', 1, NOW(), NOW()),
(29, 8, 'Bay Vien Ngoc Rong Sieu Cap: Sieu Anh Hung', 'Tokuda', 'Masako Nozawa, Toshio Furukawa, Yuko Minaguchi', 'poster.jpg', 'Doi quan Ruy Bang Do da bi Son Goku tieu diet. The nhung, nhung ke ke nghiep cua chung da tao ra hai chien binh Android moi la Gamma 1 va Gamma 2.', '2026-12-23', 128, 'Nhat Ban', 12, 'https://www.youtube.com/embed/cQoNi0BVkj8', 1, NOW(), NOW()),
(30, 13, 'BANG CHUNG SINH TU', 'Sam Wrench', 'Taylor Swift', '350x495-mercy.jpg', 'Phim lay boi canh tuong lai, khi xa hoi van hanh toa an Mercy - mot he thong xet xu do AI dieu khien.', '2026-01-23', 100, 'My', 12, 'https://www.youtube.com/embed/cwLAor_smGw', 1, NOW(), NOW()),
(31, 9, 'WONKA', 'Paul King', 'Timothee Chalamet, Hugh Grant, Rowan Atkinson', '700x1000_22_.jpg', 'WONKA ke cau chuyen ky dieu ve hanh trinh cua nha phat minh, ao thuat gia va nha san xuat socola vi dai nhat the gioi.', '2026-12-17', 116, 'Anh', 13, 'https://www.youtube.com/embed/1JHj4hc5MEI', 1, NOW(), NOW()),
(33, 13, 'AVATAR 3: LUA VA TRO TAN', 'vfdv', 'df', 'cgv_350x495_1_2.jpg', 'Avatar: Lua Va Tro Tan lay boi canh mot nam sau khi gia dinh Sully dinh cu tai bo toc Metkayina.', '2026-12-21', 197, 'dfb', 32, 'https://www.youtube.com/embed/L3t9jW4eRAs', 1, NOW(), NOW()),
(38, 13, 'TIEU YEU QUAI NUI LANG LANG', 'Shui Yu', 'Ziping Chen, Yang Lu, Wenliang Dong', '350x495-nobodu_1.jpg', 'Giua the dao ma ke manh lam vua, mot nhom tieu yeu quai vo danh va tam thuong da quyet tam hop luc thay doi so phan.', '2026-01-23', 118, 'Trung Quoc', 0, 'https://www.youtube.com/watch?v=D6vLPsyMSUY', 1, NOW(), NOW())
ON DUPLICATE KEY UPDATE
genre_id = VALUES(genre_id),
name = VALUES(name),
director = VALUES(director),
actors = VALUES(actors),
thumbnail = VALUES(thumbnail),
description = VALUES(description),
release_date = VALUES(release_date),
duration = VALUES(duration),
country = VALUES(country),
age_rating = VALUES(age_rating),
trailer_url = VALUES(trailer_url),
status = VALUES(status),
updated_at = NOW();

DROP TEMPORARY TABLE IF EXISTS tmp_khung_gio_chieu;
CREATE TEMPORARY TABLE tmp_khung_gio_chieu (
  id INT PRIMARY KEY,
  id_lich_chieu INT NOT NULL,
  id_phong INT NOT NULL,
  thoi_gian_chieu TIME NOT NULL
);

INSERT INTO tmp_khung_gio_chieu (id, id_lich_chieu, id_phong, thoi_gian_chieu) VALUES
(6, 10, 1, '23:15:00'),
(7, 11, 1, '23:15:00'),
(8, 10, 2, '17:00:00'),
(9, 11, 2, '17:00:00'),
(10, 14, 1, '23:15:00'),
(11, 14, 1, '12:00:00'),
(12, 13, 1, '00:00:00'),
(13, 11, 1, '22:00:00'),
(14, 15, 1, '22:00:00'),
(15, 17, 1, '00:00:00'),
(16, 17, 2, '21:00:00'),
(17, 16, 1, '19:00:00'),
(18, 16, 2, '21:00:00'),
(19, 21, 2, '23:15:00'),
(20, 21, 1, '21:00:00'),
(21, 22, 1, '17:00:00'),
(22, 22, 2, '21:00:00'),
(23, 23, 2, '17:00:00'),
(24, 23, 2, '21:00:00'),
(25, 24, 1, '12:00:00'),
(26, 24, 1, '21:00:00'),
(29, 27, 2, '10:00:00'),
(30, 26, 2, '10:00:00'),
(31, 26, 2, '12:00:00'),
(32, 26, 2, '22:50:00'),
(33, 26, 1, '22:30:00'),
(34, 26, 2, '04:00:00'),
(36, 25, 1, '22:00:00'),
(39, 29, 10, '06:00:00'),
(40, 15, 10, '15:00:00'),
(41, 30, 10, '03:00:00'),
(42, 30, 1, '16:34:00'),
(44, 31, 2, '16:09:00'),
(45, 31, 10, '19:12:00'),
(46, 31, 1, '16:12:00'),
(47, 31, 1, '22:12:00'),
(48, 32, 2, '17:08:00'),
(49, 32, 2, '17:12:00'),
(50, 33, 1, '17:08:00'),
(51, 34, 1, '15:09:00'),
(52, 35, 1, '18:39:00'),
(53, 36, 1, '19:46:00'),
(54, 37, 2, '23:11:00'),
(55, 38, 1, '21:11:00'),
(56, 39, 2, '20:11:00'),
(57, 40, 1, '19:18:00'),
(58, 40, 1, '12:38:00'),
(59, 40, 2, '11:38:00'),
(60, 46, 1, '18:39:00'),
(61, 46, 1, '18:39:00'),
(62, 47, 1, '08:47:00');

-- Showtimes (khung_gio_chieu -> showtimes)
-- Quy uoc map:
-- id_lich_chieu trung id movie thi dung movie do.
-- neu khong ton tai thi fallback movie_id = 5.
-- room_id=10 -> cinema_id=2, con lai cinema_id=1.
INSERT IGNORE INTO showtimes (
  id, movie_id, cinema_id, room_id, show_date, show_time, start_at, end_at, status, created_at, updated_at
)
SELECT
  kgc.id,
  COALESCE(m.id, 5) AS movie_id,
  CASE WHEN kgc.id_phong = 10 THEN 2 ELSE 1 END AS cinema_id,
  kgc.id_phong AS room_id,
  COALESCE(m.release_date, '2026-12-01') AS show_date,
  kgc.thoi_gian_chieu AS show_time,
  TIMESTAMP(COALESCE(m.release_date, '2026-12-01'), kgc.thoi_gian_chieu) AS start_at,
  DATE_ADD(TIMESTAMP(COALESCE(m.release_date, '2026-12-01'), kgc.thoi_gian_chieu), INTERVAL COALESCE(m.duration, 120) MINUTE) AS end_at,
  1 AS status,
  NOW(),
  NOW()
FROM tmp_khung_gio_chieu kgc
LEFT JOIN movies m ON m.id = kgc.id_lich_chieu;

DROP TEMPORARY TABLE IF EXISTS tmp_khung_gio_chieu;

-- Add showtimes for today and tomorrow for all active movies (seed for chatting)
SET @today = CURDATE();
SET @tomorrow = DATE_ADD(CURDATE(), INTERVAL 1 DAY);

-- Ensure each movie has at least 1 showtime for today and 1 for tomorrow (deterministic)
INSERT IGNORE INTO showtimes (
  movie_id, cinema_id, room_id, show_date, show_time, start_at, end_at, status, created_at, updated_at
)
SELECT
  m.id AS movie_id,
  1 AS cinema_id,
  1 AS room_id,
  @today AS show_date,
  ADDTIME('10:00:00', SEC_TO_TIME((m.id % 600) * 60)) AS show_time,
  TIMESTAMP(@today, ADDTIME('10:00:00', SEC_TO_TIME((m.id % 600) * 60))) AS start_at,
  DATE_ADD(
    TIMESTAMP(@today, ADDTIME('10:00:00', SEC_TO_TIME((m.id % 600) * 60))),
    INTERVAL COALESCE(m.duration, 120) MINUTE
  ) AS end_at,
  1 AS status,
  NOW(),
  NOW()
FROM movies m
WHERE m.status = 1;

INSERT IGNORE INTO showtimes (
  movie_id, cinema_id, room_id, show_date, show_time, start_at, end_at, status, created_at, updated_at
)
SELECT
  m.id AS movie_id,
  1 AS cinema_id,
  1 AS room_id,
  @tomorrow AS show_date,
  ADDTIME('10:00:00', SEC_TO_TIME((m.id % 600) * 60)) AS show_time,
  TIMESTAMP(@tomorrow, ADDTIME('10:00:00', SEC_TO_TIME((m.id % 600) * 60))) AS start_at,
  DATE_ADD(
    TIMESTAMP(@tomorrow, ADDTIME('10:00:00', SEC_TO_TIME((m.id % 600) * 60))),
    INTERVAL COALESCE(m.duration, 120) MINUTE
  ) AS end_at,
  1 AS status,
  NOW(),
  NOW()
FROM movies m
WHERE m.status = 1;

-- Seats seed for all showtimes (run after showtimes exist)
DROP TEMPORARY TABLE IF EXISTS tmp_seed_seat_numbers;
CREATE TEMPORARY TABLE tmp_seed_seat_numbers (
  seat_number VARCHAR(20) PRIMARY KEY,
  seat_type VARCHAR(20) NOT NULL,
  seat_price INT NOT NULL
);

INSERT INTO tmp_seed_seat_numbers (seat_number, seat_type, seat_price) VALUES
('A1', 'STANDARD', 70000), ('A2', 'STANDARD', 70000), ('A3', 'STANDARD', 70000), ('A4', 'STANDARD', 70000), ('A5', 'STANDARD', 70000),
('A6', 'STANDARD', 70000), ('A7', 'STANDARD', 70000), ('A8', 'STANDARD', 70000), ('A9', 'STANDARD', 70000), ('A10', 'STANDARD', 70000),
('B1', 'VIP', 90000), ('B2', 'VIP', 90000), ('B3', 'VIP', 90000), ('B4', 'VIP', 90000), ('B5', 'VIP', 90000),
('B6', 'VIP', 90000), ('B7', 'VIP', 90000), ('B8', 'VIP', 90000), ('B9', 'VIP', 90000), ('B10', 'VIP', 90000);

INSERT IGNORE INTO seats (
  showtime_id, seat_number, seat_type, price, status, booked_by_user_id, booked_at, version, created_at, updated_at
)
SELECT
  st.id AS showtime_id,
  ss.seat_number,
  ss.seat_type,
  ss.seat_price,
  'AVAILABLE',
  NULL,
  NULL,
  0,
  NOW(),
  NOW()
FROM showtimes st
CROSS JOIN tmp_seed_seat_numbers ss;

DROP TEMPORARY TABLE IF EXISTS tmp_seed_seat_numbers;
