-- Database: coba_balap
-- CREATE DATABASE IF NOT EXISTS coba_balap;
-- USE coba_balap;

-- Table users
CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(100) NOT NULL,
  tgl_lahir DATE,
  umur INT,
  alamat TEXT,
  sandi VARCHAR(255) NOT NULL,
  role VARCHAR(10) DEFAULT 'user',
  coin INT DEFAULT 200,
  points INT DEFAULT 0,
  active_car_id INT
);

-- Migration for existing databases:
-- ALTER TABLE users ADD COLUMN role VARCHAR(10) DEFAULT 'user';
-- UPDATE users SET role = 'user' WHERE role IS NULL;
-- ALTER TABLE users ADD COLUMN points INT DEFAULT 0;

-- Table cars
CREATE TABLE IF NOT EXISTS cars (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  price INT DEFAULT 0,
  color_code VARCHAR(20),
  speed_bonus INT DEFAULT 0,
  image_path VARCHAR(255) NULL
);

-- Migration for existing databases:
-- ALTER TABLE cars ADD COLUMN image_path VARCHAR(255) NULL;

-- Table user_cars
CREATE TABLE IF NOT EXISTS user_cars (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  car_id INT
);

-- Table scores
CREATE TABLE IF NOT EXISTS scores (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT,
  game_type VARCHAR(50),
  wpm INT,
  time_seconds FLOAT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  difficulty VARCHAR(20) DEFAULT 'normal',
  points_earned INT DEFAULT 0,
  is_win TINYINT(1) DEFAULT 1
);

-- Migration for existing databases:
-- ALTER TABLE scores ADD COLUMN difficulty VARCHAR(20) DEFAULT 'normal', ADD COLUMN points_earned INT DEFAULT 0, ADD COLUMN is_win TINYINT(1) DEFAULT 1;

-- 6 legendary Skyline / GT-R cars (ids 1-6, all speed_bonus = 0 / standard collection cars)
INSERT INTO cars (id, name, price, color_code, speed_bonus, image_path) VALUES
(1, 'Skyline KPGC10', 0, '#a8adb3', 0, 'assets/img/car_1.png'),
(2, 'Skyline KPGC110', 500, '#7a2323', 0, 'assets/img/car_2.png'),
(3, 'Skyline R32 Nismo', 800, '#24425e', 0, 'assets/img/car_5.png'),
(4, 'Skyline R33 V-Spec', 1200, '#3a4149', 0, 'assets/img/car_4.png'),
(5, 'Skyline R34 V-Spec II', 2000, '#1d4e9e', 0, 'assets/img/car_3.png'),
(6, 'GT-R R35 Nismo', 2500, '#2f353c', 0, 'assets/img/car_6.png')
ON DUPLICATE KEY UPDATE
  name = VALUES(name),
  price = VALUES(price),
  color_code = VALUES(color_code),
  speed_bonus = VALUES(speed_bonus),
  image_path = VALUES(image_path);

-- Sync: remove legacy cars beyond the 6 standard cars
DELETE FROM user_cars WHERE car_id IN (7, 8);
UPDATE users SET active_car_id = 1 WHERE active_car_id IN (7, 8);
DELETE FROM cars WHERE id IN (7, 8);

-- Default admin account: nama 'admin', password 'admin123' (bcrypt hash below)
INSERT INTO users (nama, sandi, role, coin, active_car_id)
SELECT 'admin', '$2y$10$.MTeDlNn9leCy8bcSwwKu.kP7DnRtlGetIvIhptsy4wvHEmC/zH5a', 'admin', 99999, 1
WHERE NOT EXISTS (SELECT 1 FROM users WHERE nama = 'admin');

UPDATE users
SET sandi = '$2y$10$.MTeDlNn9leCy8bcSwwKu.kP7DnRtlGetIvIhptsy4wvHEmC/zH5a',
    role = 'admin',
    coin = 99999,
    active_car_id = 1
WHERE nama = 'admin';

INSERT IGNORE INTO user_cars (user_id, car_id)
SELECT id, 1 FROM users WHERE nama = 'admin'
AND NOT EXISTS (SELECT 1 FROM user_cars uc WHERE uc.user_id = users.id AND uc.car_id = 1);
