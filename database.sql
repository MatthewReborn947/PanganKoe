-- PanganKoe - database.sql (MySQL/MariaDB, XAMPP). Impor lewat phpMyAdmin.
-- Nilai gizi resep adalah estimasi awal; admin dapat mengubahnya lewat halaman Admin.
CREATE DATABASE IF NOT EXISTS pangankoe CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE pangankoe;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS chat_logs, meal_plan_items, meal_plans, recipe_ingredients, recipes, ingredients, preferences, family_members, users;
SET FOREIGN_KEY_CHECKS=1;

-- A: akun & role
CREATE TABLE users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('user','admin') NOT NULL DEFAULT 'user',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- B: anggota keluarga (kalori dihitung dari BMR x faktor aktivitas)
CREATE TABLE family_members (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  name VARCHAR(100) NOT NULL,
  gender ENUM('L','P') NOT NULL,
  age TINYINT UNSIGNED NOT NULL,
  height SMALLINT UNSIGNED NOT NULL,
  weight DECIMAL(5,1) NOT NULL,
  activity DECIMAL(4,3) NOT NULL DEFAULT 1.550,
  bmr INT UNSIGNED NOT NULL,
  kcal INT UNSIGNED NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- B: preferensi (1 baris per user). allergies = daftar kode dipisah koma.
CREATE TABLE preferences (
  user_id INT UNSIGNED PRIMARY KEY,
  diet ENUM('umum','halal','vegetarian','vegan') NOT NULL DEFAULT 'halal',
  allergies VARCHAR(255) NOT NULL DEFAULT '',
  budget INT UNSIGNED NOT NULL DEFAULT 750000,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- E: bahan (harga per satuan; allergen = kode alergi atau NULL)
CREATE TABLE ingredients (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  category VARCHAR(40) NOT NULL,
  unit VARCHAR(20) NOT NULL,
  unit_price INT UNSIGNED NOT NULL,
  allergen VARCHAR(20) NULL
) ENGINE=InnoDB;

-- E: resep (price = per porsi, dihitung otomatis dari bahan)
CREATE TABLE recipes (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(150) NOT NULL,
  meal_type ENUM('breakfast','lunch','dinner','snack') NOT NULL,
  diet_tag ENUM('halal','vegetarian','vegan') NOT NULL DEFAULT 'halal',
  calories SMALLINT UNSIGNED NOT NULL,
  protein SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  carbs SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  fat SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  price INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE recipe_ingredients (
  recipe_id INT UNSIGNED NOT NULL,
  ingredient_id INT UNSIGNED NOT NULL,
  qty DECIMAL(8,2) NOT NULL,
  PRIMARY KEY (recipe_id, ingredient_id),
  FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE,
  FOREIGN KEY (ingredient_id) REFERENCES ingredients(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- C: meal plan 7 hari
CREATE TABLE meal_plans (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  week_start DATE NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_user_week (user_id, week_start),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE meal_plan_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  plan_id INT UNSIGNED NOT NULL,
  day_date DATE NOT NULL,
  meal_type ENUM('breakfast','lunch','dinner','snack') NOT NULL,
  recipe_id INT UNSIGNED NOT NULL,
  is_done TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (plan_id) REFERENCES meal_plans(id) ON DELETE CASCADE,
  FOREIGN KEY (recipe_id) REFERENCES recipes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- D: riwayat chat (juga dasar kuota harian)
CREATE TABLE chat_logs (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id INT UNSIGNED NOT NULL,
  message TEXT NOT NULL,
  reply TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  KEY idx_user_day (user_id, created_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Akun admin awal: admin@pangankoe.id / admin123 (ganti setelah login pertama)
INSERT INTO users (name,email,password_hash,role) VALUES ('Admin','admin@pangankoe.id','$2y$10$toZF63k6ECWb281CKbAA8ekRFaZ9MK5qdD3thaxX7U.WEKncPs03O','admin');

INSERT INTO ingredients (name,category,unit,unit_price,allergen) VALUES
('Dada ayam','Protein','g',40,NULL),
('Daging sapi','Protein','g',120,NULL),
('Ikan kembung','Protein','g',35,'ikan'),
('Telur ayam','Protein','butir',2200,'telur'),
('Tahu putih','Protein','potong',1000,'kedelai'),
('Tempe','Protein','papan',6000,'kedelai'),
('Udang','Protein','g',90,'udang'),
('Beras','Karbohidrat','g',14,NULL),
('Oatmeal','Karbohidrat','g',30,'gluten'),
('Roti gandum','Karbohidrat','lembar',2000,'gluten'),
('Bayam','Sayuran','ikat',4000,NULL),
('Kangkung','Sayuran','ikat',4000,NULL),
('Brokoli','Sayuran','buah',12000,NULL),
('Wortel','Sayuran','buah',2500,NULL),
('Jamur tiram','Sayuran','g',25,NULL),
('Pisang','Buah','buah',1500,NULL),
('Kacang tanah','Protein','g',30,'kacang'),
('Kacang hijau','Protein','g',25,NULL),
('Singkong','Karbohidrat','g',6,NULL),
('Jagung manis','Sayuran','tongkol',4000,NULL),
('Susu cair','Lainnya','ml',18,'susu'),
('Yogurt','Lainnya','g',25,'susu'),
('Bawang putih','Bumbu','siung',500,NULL),
('Bawang merah','Bumbu','siung',700,NULL),
('Minyak goreng','Bumbu','ml',18,NULL),
('Ketan hitam','Karbohidrat','g',20,NULL),
('Tomat','Sayuran','buah',1500,NULL),
('Santan','Bumbu','ml',15,NULL);

INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Bubur Ayam','breakfast','halal',350,20,45,9,4000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Dada ayam'),60), (@r,(SELECT id FROM ingredients WHERE name='Beras'),60), (@r,(SELECT id FROM ingredients WHERE name='Bawang putih'),1), (@r,(SELECT id FROM ingredients WHERE name='Minyak goreng'),5);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Telur Dadar dan Nasi','breakfast','vegetarian',380,16,48,13,6500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Telur ayam'),2), (@r,(SELECT id FROM ingredients WHERE name='Beras'),80), (@r,(SELECT id FROM ingredients WHERE name='Bawang merah'),1), (@r,(SELECT id FROM ingredients WHERE name='Minyak goreng'),10);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Oatmeal Pisang','breakfast','vegetarian',330,10,58,7,7000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Oatmeal'),60), (@r,(SELECT id FROM ingredients WHERE name='Pisang'),2), (@r,(SELECT id FROM ingredients WHERE name='Susu cair'),100);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Oatmeal Pisang Vegan','breakfast','vegan',300,8,56,6,5000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Oatmeal'),60), (@r,(SELECT id FROM ingredients WHERE name='Pisang'),2);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Roti Gandum Telur','breakfast','vegetarian',360,17,38,15,8500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Roti gandum'),2), (@r,(SELECT id FROM ingredients WHERE name='Telur ayam'),2), (@r,(SELECT id FROM ingredients WHERE name='Minyak goreng'),5);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Bubur Kacang Hijau','breakfast','vegan',300,12,52,5,2500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Kacang hijau'),60), (@r,(SELECT id FROM ingredients WHERE name='Santan'),40), (@r,(SELECT id FROM ingredients WHERE name='Ketan hitam'),20);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Nasi Uduk Tempe','breakfast','vegan',410,15,56,14,9000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Beras'),90), (@r,(SELECT id FROM ingredients WHERE name='Tempe'),1), (@r,(SELECT id FROM ingredients WHERE name='Santan'),50), (@r,(SELECT id FROM ingredients WHERE name='Bawang merah'),1);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Pecel Sayur Tempe','lunch','vegan',520,20,62,20,13000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Beras'),100), (@r,(SELECT id FROM ingredients WHERE name='Tempe'),1), (@r,(SELECT id FROM ingredients WHERE name='Bayam'),0.5), (@r,(SELECT id FROM ingredients WHERE name='Kacang tanah'),30), (@r,(SELECT id FROM ingredients WHERE name='Wortel'),1);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Ikan Kembung Bakar','lunch','halal',540,38,52,18,8500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Ikan kembung'),150), (@r,(SELECT id FROM ingredients WHERE name='Beras'),100), (@r,(SELECT id FROM ingredients WHERE name='Tomat'),1), (@r,(SELECT id FROM ingredients WHERE name='Minyak goreng'),5);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Gado-gado','lunch','vegetarian',500,20,50,25,11000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Tahu putih'),2), (@r,(SELECT id FROM ingredients WHERE name='Telur ayam'),1), (@r,(SELECT id FROM ingredients WHERE name='Kacang tanah'),40), (@r,(SELECT id FROM ingredients WHERE name='Kangkung'),0.5), (@r,(SELECT id FROM ingredients WHERE name='Wortel'),1), (@r,(SELECT id FROM ingredients WHERE name='Beras'),60);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Soto Ayam Bening','lunch','halal',510,35,55,16,10000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Dada ayam'),120), (@r,(SELECT id FROM ingredients WHERE name='Beras'),100), (@r,(SELECT id FROM ingredients WHERE name='Wortel'),1), (@r,(SELECT id FROM ingredients WHERE name='Bawang putih'),2);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Ayam Panggang Nasi','lunch','halal',560,42,58,17,9000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Dada ayam'),150), (@r,(SELECT id FROM ingredients WHERE name='Beras'),110), (@r,(SELECT id FROM ingredients WHERE name='Bawang putih'),2), (@r,(SELECT id FROM ingredients WHERE name='Minyak goreng'),5);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Capcay Udang','lunch','halal',480,30,50,16,20000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Udang'),100), (@r,(SELECT id FROM ingredients WHERE name='Brokoli'),0.5), (@r,(SELECT id FROM ingredients WHERE name='Wortel'),1), (@r,(SELECT id FROM ingredients WHERE name='Beras'),80), (@r,(SELECT id FROM ingredients WHERE name='Bawang putih'),2);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Nasi Liwet Tempe Orek','lunch','vegan',530,19,70,18,13000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Beras'),120), (@r,(SELECT id FROM ingredients WHERE name='Tempe'),1.5), (@r,(SELECT id FROM ingredients WHERE name='Bawang merah'),2), (@r,(SELECT id FROM ingredients WHERE name='Santan'),30);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Sup Jagung Wortel Nasi','lunch','vegan',430,10,78,7,11500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Beras'),110), (@r,(SELECT id FROM ingredients WHERE name='Jagung manis'),1), (@r,(SELECT id FROM ingredients WHERE name='Wortel'),1), (@r,(SELECT id FROM ingredients WHERE name='Bayam'),0.5), (@r,(SELECT id FROM ingredients WHERE name='Bawang putih'),2);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Rendang Sapi dan Nasi','lunch','halal',600,40,55,24,16500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Daging sapi'),100), (@r,(SELECT id FROM ingredients WHERE name='Beras'),100), (@r,(SELECT id FROM ingredients WHERE name='Santan'),60), (@r,(SELECT id FROM ingredients WHERE name='Bawang merah'),3);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Sop Ayam Bening','dinner','halal',420,32,38,14,9500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Dada ayam'),120), (@r,(SELECT id FROM ingredients WHERE name='Wortel'),1), (@r,(SELECT id FROM ingredients WHERE name='Bawang putih'),2), (@r,(SELECT id FROM ingredients WHERE name='Beras'),60);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Tumis Kangkung Tahu','dinner','vegan',360,17,34,16,9500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Kangkung'),1), (@r,(SELECT id FROM ingredients WHERE name='Tahu putih'),3), (@r,(SELECT id FROM ingredients WHERE name='Bawang putih'),2), (@r,(SELECT id FROM ingredients WHERE name='Minyak goreng'),10), (@r,(SELECT id FROM ingredients WHERE name='Beras'),70);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Nasi Tim Ayam Jamur','dinner','halal',450,30,52,12,8500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Dada ayam'),100), (@r,(SELECT id FROM ingredients WHERE name='Jamur tiram'),80), (@r,(SELECT id FROM ingredients WHERE name='Beras'),100), (@r,(SELECT id FROM ingredients WHERE name='Bawang putih'),2);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Pepes Tahu Tempe','dinner','vegan',390,22,36,16,10500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Tahu putih'),2), (@r,(SELECT id FROM ingredients WHERE name='Tempe'),1), (@r,(SELECT id FROM ingredients WHERE name='Bawang merah'),2), (@r,(SELECT id FROM ingredients WHERE name='Beras'),70);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Sup Sayur Bening','dinner','vegan',280,8,46,6,10000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Wortel'),2), (@r,(SELECT id FROM ingredients WHERE name='Bayam'),0.5), (@r,(SELECT id FROM ingredients WHERE name='Jagung manis'),0.5), (@r,(SELECT id FROM ingredients WHERE name='Beras'),60);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Pindang Ikan','dinner','halal',400,34,38,13,9500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Ikan kembung'),150), (@r,(SELECT id FROM ingredients WHERE name='Beras'),80), (@r,(SELECT id FROM ingredients WHERE name='Tomat'),1), (@r,(SELECT id FROM ingredients WHERE name='Bawang merah'),2);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Orak-arik Telur Brokoli','dinner','vegetarian',370,20,32,18,12000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Telur ayam'),2), (@r,(SELECT id FROM ingredients WHERE name='Brokoli'),0.5), (@r,(SELECT id FROM ingredients WHERE name='Beras'),70), (@r,(SELECT id FROM ingredients WHERE name='Minyak goreng'),8);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Tumis Tahu Brokoli Jamur','dinner','vegan',400,20,40,15,13000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Tahu putih'),3), (@r,(SELECT id FROM ingredients WHERE name='Brokoli'),0.5), (@r,(SELECT id FROM ingredients WHERE name='Jamur tiram'),60), (@r,(SELECT id FROM ingredients WHERE name='Beras'),80), (@r,(SELECT id FROM ingredients WHERE name='Bawang putih'),2);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Pisang Rebus','snack','vegan',120,1,30,0,3000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Pisang'),2);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Kacang Rebus','snack','vegan',150,7,10,10,1500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Kacang tanah'),50);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Jagung Rebus','snack','vegan',130,4,28,2,4000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Jagung manis'),1);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Singkong Rebus','snack','vegan',160,2,38,0,1000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Singkong'),120);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Yogurt Buah','snack','vegetarian',110,5,18,2,4000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Yogurt'),100), (@r,(SELECT id FROM ingredients WHERE name='Pisang'),1);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Tempe Mendoan','snack','vegan',180,10,12,11,6500);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Tempe'),1), (@r,(SELECT id FROM ingredients WHERE name='Minyak goreng'),15);
INSERT INTO recipes (title,meal_type,diet_tag,calories,protein,carbs,fat,price) VALUES ('Tahu Rebus','snack','vegan',100,9,3,6,2000);
SET @r=LAST_INSERT_ID();
INSERT INTO recipe_ingredients (recipe_id,ingredient_id,qty) VALUES (@r,(SELECT id FROM ingredients WHERE name='Tahu putih'),2);
