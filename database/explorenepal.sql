-- ===========================================================================
--  ExploreNepal - database schema and seed data
--  Target: MySQL 5.7+ / MariaDB 10.x (XAMPP)
--
--  Import through phpMyAdmin:  Import -> choose this file -> Go
--  or from the command line:
--     c:\xampp\mysql\bin\mysql.exe -u root < database\explorenepal.sql
-- ===========================================================================

-- Drop the old database first

CREATE DATABASE IF NOT EXISTS `explorenepal`
    DEFAULT CHARACTER SET utf8mb4
    DEFAULT COLLATE utf8mb4_unicode_ci;

USE `explorenepal`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `interactions`;
DROP TABLE IF EXISTS `routes`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `favorites`;
DROP TABLE IF EXISTS `preferences`;
DROP TABLE IF EXISTS `destinations`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
-- users
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(120) NOT NULL,
    `email`         VARCHAR(190) NOT NULL,
    `username`      VARCHAR(60)  NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role`          ENUM('user','admin') NOT NULL DEFAULT 'user',
    `status`        ENUM('active','suspended') NOT NULL DEFAULT 'active',
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    UNIQUE KEY `uq_users_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- destinations
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `destinations`;
CREATE TABLE `destinations` (
    `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name`               VARCHAR(150) NOT NULL,
    `slug`               VARCHAR(180) NOT NULL,
    `category`           VARCHAR(60)  NOT NULL,          -- trekking, cultural, wildlife, lake, adventure, pilgrimage
    `region`             VARCHAR(60)  NOT NULL,          -- Gandaki, Lumbini, Bagmati, Province 1, Karnali, Sudurpashchim
    `short_description`  VARCHAR(300) NOT NULL,
    `description`        TEXT NOT NULL,
    `location`           VARCHAR(180) NOT NULL,
    `latitude`           DECIMAL(9,6) NULL,
    `longitude`          DECIMAL(9,6) NULL,
    `activities`         VARCHAR(400) NOT NULL,          -- comma-separated
    `best_season`        VARCHAR(120) NOT NULL,
    `suggested_duration` VARCHAR(80)  NOT NULL,          -- e.g. "3-4 days"
    `duration_days`      TINYINT UNSIGNED NOT NULL DEFAULT 3,
    `budget_level`       ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    `difficulty`         ENUM('easy','moderate','challenging') NOT NULL DEFAULT 'easy',
    `image_url`          VARCHAR(500) NOT NULL,
    `rating_avg`         DECIMAL(3,2) NOT NULL DEFAULT 0.00,
    `rating_count`       INT UNSIGNED NOT NULL DEFAULT 0,
    `favorite_count`     INT UNSIGNED NOT NULL DEFAULT 0,
    `view_count`         INT UNSIGNED NOT NULL DEFAULT 0,
    `featured`           TINYINT(1) NOT NULL DEFAULT 0,
    `created_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_destinations_slug` (`slug`),
    KEY `idx_destinations_category` (`category`),
    KEY `idx_destinations_region` (`region`),
    KEY `idx_destinations_budget` (`budget_level`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- user preferences (used by the content-based recommender)
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `preferences`;
CREATE TABLE `preferences` (
    `user_id`    INT UNSIGNED NOT NULL,
    `interests`  VARCHAR(400) NOT NULL DEFAULT '',   -- comma-separated categories/regions
    `budget`     ENUM('low','medium','high') NOT NULL DEFAULT 'medium',
    `duration`   TINYINT UNSIGNED NOT NULL DEFAULT 5, -- preferred trip length in days
    `activities` VARCHAR(400) NOT NULL DEFAULT '',   -- comma-separated
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`user_id`),
    CONSTRAINT `fk_preferences_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- favorites
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `favorites`;
CREATE TABLE `favorites` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`        INT UNSIGNED NOT NULL,
    `destination_id` INT UNSIGNED NOT NULL,
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_favorite` (`user_id`, `destination_id`),
    KEY `idx_favorites_destination` (`destination_id`),
    CONSTRAINT `fk_favorites_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_favorites_destination` FOREIGN KEY (`destination_id`)
        REFERENCES `destinations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- reviews (rating + comment)
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`        INT UNSIGNED NOT NULL,
    `destination_id` INT UNSIGNED NOT NULL,
    `rating`         TINYINT UNSIGNED NOT NULL,          -- 1..5
    `title`          VARCHAR(150) NOT NULL DEFAULT '',
    `comment`        TEXT NOT NULL,
    `status`         ENUM('published','pending','hidden') NOT NULL DEFAULT 'published',
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reviews_destination` (`destination_id`),
    KEY `idx_reviews_user` (`user_id`),
    CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_reviews_destination` FOREIGN KEY (`destination_id`)
        REFERENCES `destinations` (`id`) ON DELETE CASCADE,
    CONSTRAINT `chk_reviews_rating` CHECK (`rating` BETWEEN 1 AND 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- saved routes
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `routes`;
CREATE TABLE `routes` (
    `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`       INT UNSIGNED NULL,                   -- NULL for anonymous plans
    `name`          VARCHAR(150) NOT NULL,
    `start_point`   VARCHAR(150) NOT NULL,
    `end_point`     VARCHAR(150) NOT NULL,
    `stops`         TEXT NOT NULL DEFAULT '',            -- ordered comma-separated stops
    `distance_km`   DECIMAL(7,1) NOT NULL DEFAULT 0,
    `travel_time`   VARCHAR(60) NOT NULL DEFAULT '',
    `estimated_cost` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `notes`         TEXT NOT NULL DEFAULT '',
    `created_at`    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_routes_user` (`user_id`),
    CONSTRAINT `fk_routes_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------------
-- interactions (implicit feedback for the collaborative recommender)
-- type: view | favorite | review | rating
-- ---------------------------------------------------------------------------
DROP TABLE IF EXISTS `interactions`;
CREATE TABLE `interactions` (
    `id`             INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`        INT UNSIGNED NOT NULL,
    `destination_id` INT UNSIGNED NOT NULL,
    `type`           ENUM('view','favorite','review','rating') NOT NULL,
    `weight`         DECIMAL(4,2) NOT NULL DEFAULT 1.00,
    `created_at`     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_interactions_user` (`user_id`),
    KEY `idx_interactions_destination` (`destination_id`),
    CONSTRAINT `fk_interactions_user` FOREIGN KEY (`user_id`)
        REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_interactions_destination` FOREIGN KEY (`destination_id`)
        REFERENCES `destinations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ===========================================================================
--  SEED DATA
-- ===========================================================================

-- Demo accounts.
--   admin@explorenepal.test / admin        -> password: Admin@123   (role: admin)
--   ram@example.com          / ram          -> password: User@123
--   sita@example.com         / sita         -> password: User@123
--   bikas@example.com        / bikas        -> password: User@123
--   gita@example.com         / gita         -> password: User@123
INSERT INTO `users` (`id`,`name`,`email`,`username`,`password_hash`,`role`) VALUES
(1,'ExploreNepal Admin','admin@explorenepal.test','admin','$2y$10$Av3wS7H0NgmnIXaOOYw1a.qhNEf5YMQHLpjbaLUCySvp3.uvpYiLC','admin'),
(2,'Ram Bahadur Thapa','ram@example.com','ram','$2y$10$WMUbdksWSaLXoQ2mO23XFOPzda4k8OGSQj/ze43/HXj1N1lmgYmy6','user'),
(3,'Sita Sharma','sita@example.com','sita','$2y$10$WMUbdksWSaLXoQ2mO23XFOPzda4k8OGSQj/ze43/HXj1N1lmgYmy6','user'),
(4,'Bikas Gurung','bikas@example.com','bikas','$2y$10$WMUbdksWSaLXoQ2mO23XFOPzda4k8OGSQj/ze43/HXj1N1lmgYmy6','user'),
(5,'Gita Adhikari','gita@example.com','gita','$2y$10$WMUbdksWSaLXoQ2mO23XFOPzda4k8OGSQj/ze43/HXj1N1lmgYmy6','user');

INSERT INTO `preferences` (`user_id`,`interests`,`budget`,`duration`,`activities`) VALUES
(2,'trekking,lake,Gandaki','medium',7,'Trekking,Boating,Hiking,Sightseeing'),
(3,'cultural,pilgrimage,Lumbini','low',4,'Sightseeing,Temples,Photography'),
(4,'wildlife,adventure,Chitwan','medium',5,'Jungle Safari,Canoeing,Bird Watching'),
(5,'adventure,lake,Gandaki','high',10,'Paragliding,Trekking,Boating');

INSERT INTO `destinations`
(`id`,`name`,`slug`,`category`,`region`,`short_description`,`description`,`location`,`latitude`,`longitude`,`activities`,`best_season`,`suggested_duration`,`duration_days`,`budget_level`,`difficulty`,`image_url`,`featured`) VALUES
(1,'Pokhara','pokhara','lake','Gandaki',
 'The lakeside city of Nepal, gateway to the Annapurna range and famous for Phewa Lake and paragliding.',
 'Pokhara is Nepal''s second largest city and the country''s undisputed adventure capital. Set beside the calm waters of Phewa Lake with the snow-capped Annapurna and Machhapuchhre peaks rising behind it, the city blends relaxed lakeside cafés with world-class adventure sports. Visitors come for sunrise reflections on the lake, paragliding from Sarangkot, the World Peace Pagoda, Devi''s Fall and the nearby caves. Pokhara is also the main trailhead for the Annapurna Circuit, Annapurna Base Camp and Mardi Himal treks, making it the perfect base for both relaxation and high-altitude adventure.',
 'Pokhara, Gandaki Province, Nepal',28.2096,83.9856,
 'Boating,Paragliding,Hiking,Sightseeing,Cafés,Zip-lining','September to November and March to May','3-4 days',4,'medium','easy',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Phewa%20Lake%20Pokhara%20Nepal%20with%20colorful%20wooden%20boats%20and%20Annapurna%20mountain%20range%20reflected%20in%20calm%20water%20at%20sunrise%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',1),
(2,'Mustang','mustang','cultural','Gandaki',
 'The forbidden kingdom of Lo Manthang, a windswept desert plateau hidden behind the Himalayas.',
 'Mustang (Upper Mustang) is a remote rain-shadow valley that feels like another world. North of the Annapurnas, the landscape turns to eroded ochre cliffs, caves and wind-carved canyons dotted with whitewashed Tibetan-style villages. The walled capital Lo Manthang was the seat of the ancient Kingdom of Lo and remains a living heritage site with a royal palace and centuries-old monasteries such as Thubchen and Jampa. Trekking here passes prayer flags, chortens and apple orchards, offering a rare window into a vanishing Himalayan culture.',
 'Upper Mustang, Gandaki Province, Nepal',29.1899,83.9561,
 'Trekking,Cultural Tours,Monasteries,Jeep Safari,Photography','March to November (rain-shadow region)','7-10 days',9,'high','challenging',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Lo%20Manthang%20walled%20kingdom%20Upper%20Mustang%20Nepal%20ochre%20cliffs%20and%20white%20Tibetan%20style%20village%20under%20deep%20blue%20sky%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',1),
(3,'Chitwan','chitwan','wildlife','Bagmati',
 'Nepal''s first national park and a UNESCO World Heritage site famous for one-horned rhinos and tigers.',
 'Chitwan National Park, a UNESCO World Heritage Site since 1984, protects one of Asia''s finest remaining examples of the Terai lowland ecosystem. Guests explore the tall sal forests and subtropical grasslands by jeep, canoe or on foot with licensed guides, spotting greater one-horned rhinoceros, Bengal tigers, sloth bears, gharial crocodiles and more than 500 species of birds. The surrounding Tharu villages add a rich cultural dimension with traditional stick dancing and mud-house architecture.',
 'Sauraha, Chitwan, Bagmati Province, Nepal',27.5106,84.3621,
 'Jungle Safari,Canoeing,Bird Watching,Tharu Cultural Show,Elephant Breeding Centre','October to March','2-3 days',3,'medium','easy',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Greater%20one%20horned%20rhinoceros%20in%20green%20grassland%20with%20misty%20sal%20forest%20Chitwan%20National%20Park%20Nepal%2C%20wildlife%20photography%2C%20high%20detail&image_size=landscape_4_3',1),
(4,'Lumbini','lumbini','pilgrimage','Lumbini',
 'The birthplace of Lord Buddha and a serene UNESCO World Heritage pilgrimage site.',
 'Lumbini is the birthplace of Siddhartha Gautama, the Lord Buddha, and one of the most sacred pilgrimage sites in the world. The archaeological zone preserves the Maya Devi Temple, the Ashoka Pillar erected in 249 BCE and the ancient bathing pond. Around the Sacred Garden, nations from across the world have built monasteries in diverse architectural styles - Thai, Chinese, Japanese, Korean, German and Myanmar - creating a peaceful international enclave perfect for meditation and reflection.',
 'Rupandehi District, Lumbini Province, Nepal',27.4833,83.2761,
 'Pilgrimage,Meditation,Temples,Museums,Cycling,Sightseeing','October to March','2 days',2,'low','easy',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Maya%20Devi%20Temple%20Lumbini%20Nepal%20birthplace%20of%20Buddha%20with%20sacred%20pond%20and%20monks%20in%20orange%20robes%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',1),
(5,'Kathmandu','kathmandu','cultural','Bagmati',
 'The vibrant capital city, home to UNESCO World Heritage squares, temples and bustling bazaars.',
 'Kathmandu, the capital of Nepal, is a chaotic yet captivating city where ancient temples stand beside bustling markets. The Kathmandu Valley is a UNESCO World Heritage Site containing seven monument zones: Durbar Squares of Kathmandu, Patan and Bhaktapur, the Buddhist stupas of Swayambhunath and Boudhanath, and the Hindu temples of Pashupatinath and Changu Narayan. Visitors wander through narrow alleys of wood-carved windows, sample momo dumplings and Newari cuisine, and use the valley as a base for onward adventures.',
 'Kathmandu, Bagmati Province, Nepal',27.7172,85.3240,
 'Sightseeing,Temples,Heritage Walks,Food Tours,Shopping,Museums','September to April','2-3 days',3,'low','easy',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Boudhanath%20Stupa%20Kathmandu%20Nepal%20with%20prayer%20flags%20and%20Buddhist%20monks%20at%20golden%20hour%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',1),
(6,'Everest Base Camp','everest-base-camp','trekking','Province 1',
 'The legendary trek to the foot of the world''s highest mountain, Sagarmatha (Mount Everest).',
 'The Everest Base Camp trek is the most famous trek in the world. Starting from the mountain airstrip at Lukla, the trail follows the Dudh Koshi river through Sherpa villages - Phakding, Namche Bazaar, Tengboche and Dingboche - climbing steadily to Gorak Shep and Everest Base Camp at 5,364 m. Trekkers pass the Tengboche Monastery, the Khumbu Glacier and Kala Patthar, where sunrise paints Everest, Nuptse and the Khumbu Icefall in gold. Acclimatisation and a good level of fitness are essential.',
 'Khumbu, Solukhumbu District, Province 1, Nepal',28.0026,86.8528,
 'Trekking,Hiking,Mountains,Sherpa Culture,Photography','March to May and October to November','12-14 days',13,'high','challenging',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Mount%20Everest%20and%20Khumbu%20glacier%20view%20from%20Kala%20Patthar%20Nepal%20snow%20peaks%20at%20golden%20sunrise%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',1),
(7,'Bhaktapur','bhaktapur','cultural','Bagmati',
 'A medieval city of red-brick alleys, ancient squares and the finest Newari craftsmanship.',
 'Bhaktapur, the "City of Devotees", is the most intact of the three former royal capitals of the Kathmandu Valley. Its car-free core is a maze of red-brick lanes opening onto Durbar Square, with the 55-Window Palace, the five-tiered Nyatapola Temple and the Golden Gate. The city is famous for wood carving, pottery - fired in the open square of Pottery Square - and for juju dhau, the rich "king curd" dessert. It is an easy half-day trip from Kathmandu.',
 'Bhaktapur, Bagmati Province, Nepal',27.6710,85.4298,
 'Heritage Walks,Pottery,Wood Carving,Food Tours,Photography,Temples','September to April','1 day',1,'low','easy',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Nyatapola%20Temple%20Bhaktapur%20Durbar%20Square%20Nepal%20red%20brick%20Newari%20architecture%20with%20pigeons%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',0),
(8,'Rara Lake','rara-lake','lake','Karnali',
 'Nepal''s largest and deepest lake, a pristine alpine jewel inside Rara National Park.',
 'Rara Lake is the largest lake in Nepal and one of the most beautiful alpine lakes in the Himalayas. Sitting at 2,990 m inside Rara National Park in remote Mugu district, the crystal-clear water changes colour from turquoise to deep blue through the day. The surrounding park protects blue pine, spruce and rhododendron forest, home to red pandas, musk deer and Himalayan black bears. Reaching Rara usually involves a flight to Nepalgunj or Talcha followed by a trek, rewarding those who make the effort with near total solitude.',
 'Mugu District, Karnali Province, Nepal',29.5275,82.0875,
 'Trekking,Boating,Camping,Bird Watching,Nature Walks,Photography','March to May and September to November','5-6 days',5,'medium','moderate',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Rara%20Lake%20Nepal%20turquoise%20alpine%20water%20surrounded%20by%20pine%20forest%20and%20snow%20peaks%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',0),
(9,'Nagarkot','nagarkot','adventure','Bagmati',
 'A hill station famous for panoramic Himalayan sunrise and sunset views near Kathmandu.',
 'Nagarkot, perched at 2,195 m on the eastern rim of the Kathmandu Valley, is Nepal''s classic sunset and sunrise viewpoint. On clear days the panorama stretches from the Annapurnas in the west past Langtang and Ganesh Himal to Mount Everest in the east. Visitors come for short hikes through terraced farmland and pine forest, mountain biking trails, zip-lining and quiet resort stays with terraces facing the peaks. It is a convenient overnight escape from Kathmandu.',
 'Nagarkot, Bhaktapur District, Bagmati Province, Nepal',27.7154,85.5206,
 'Sunrise Views,Hiking,Mountain Biking,Zip-lining,Resorts,Photography','October to March','1-2 days',2,'medium','easy',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Himalayan%20sunrise%20panorama%20from%20Nagarkot%20Nepal%20with%20layered%20blue%20mountain%20ridges%20and%20sea%20of%20clouds%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',0),
(10,'Ghandruk','ghandruk','trekking','Gandaki',
 'A picturesque Gurung village with close-up views of Annapurna South and Machhapuchhre.',
 'Ghandruk is one of the most popular and rewarding short treks from Pokhara. This traditional Gurung village sits on a hillside terrace at 1,940 m with breathtaking close-up views of Annapurna South, Hiunchuli and the sacred fishtail peak Machhapuchhre. The Gurung Museum explains local culture, and stone-paved lanes wind between slate-roofed houses, homestays and terraced fields. It is an ideal introduction to Himalayan trekking for families and first-time visitors.',
 'Ghandruk, Kaski District, Gandaki Province, Nepal',28.3772,83.8072,
 'Trekking,Homestay,Gurung Culture,Hiking,Village Tours,Mountain Views','September to November and March to May','2-3 days',3,'low','moderate',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Ghandruk%20Gurung%20village%20Nepal%20stone%20roofed%20houses%20with%20Annapurna%20South%20and%20Machhapuchhre%20peaks%20behind%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',0),
(11,'Bandipur','bandipur','cultural','Gandaki',
 'A preserved hilltop Newari town with sweeping views and a car-free historic bazaar.',
 'Bandipur is a beautifully preserved hilltop Newari trading town on the Prithvi Highway between Kathmandu and Pokhara. Its car-free bazaar of 18th-century houses, shuttered shops and old inns sits on a ridge at 1,030 m with views over the Marsyangdi valley to the Annapurnas and Manaslu. Visitors explore the silk farm, hike to the Thani Mai temple for sunrise, and descend to the Siddha Gufa, one of the largest caves in Nepal. It is quiet, authentic and refreshingly tourist-light.',
 'Bandipur, Tanahun District, Gandaki Province, Nepal',27.9378,84.4100,
 'Heritage Walks,Hiking,Caves,Sunrise Views,Silk Farm,Photography','October to March','2 days',2,'low','easy',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Bandipur%20Nepal%20car%20free%20Newari%20bazaar%20street%20on%20a%20hilltop%20with%20mountain%20views%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',0),
(12,'Annapurna Base Camp','annapurna-base-camp','trekking','Gandaki',
 'The classic trek through rhododendron forests to the amphitheatre of the Annapurna Sanctuary.',
 'The Annapurna Base Camp trek leads into the Annapurna Sanctuary, a high glacial basin surrounded by a ring of giant peaks including Annapurna I (8,091 m), Machhapuchhre and Annapurna South. The trail climbs through terraced fields, bamboo and rhododendron forest, past hot springs at Jhinu Danda and the village of Chhomrong, to emerge at ABC at 4,130 m. Sunrise from the base camp, when first light strikes Annapurna I, is the highlight of many travellers'' time in Nepal.',
 'Annapurna Sanctuary, Kaski District, Gandaki Province, Nepal',28.5306,83.8781,
 'Trekking,Hiking,Hot Springs,Rhododendron Forest,Mountain Views,Teahouse Stays','March to May and October to November','7-10 days',9,'medium','challenging',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Annapurna%20Base%20Camp%20sanctuary%20Nepal%20with%20Annapurna%20south%20and%20Machhapuchhre%20peaks%20and%20a%20teahouse%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',1),
(13,'Janakpur','janakpur','pilgrimage','Province 2',
 'The ancient city of Mithila, birthplace of Sita and home to the grand Janaki Mandir.',
 'Janakpur is a historic city in the Terai plains and an important Hindu pilgrimage site. It is believed to be the birthplace of Sita and the site of her marriage to Lord Ram, drawing pilgrims to the magnificent Janaki Mandir, an ornate white-and-maroon temple built in the Moghul-Koiri style in 1910. Nearby are the sacred Ram Mandir, Vivah Mandap and a series of ponds and temples. Janakpur is also the cultural heart of Mithila, celebrated for its colourful Madhubani painting tradition.',
 'Janakpur, Dhanusha District, Province 2, Nepal',26.7288,85.9256,
 'Pilgrimage,Temples,Mithila Art,Cultural Tours,Sightseeing,Photography','October to March','2 days',2,'low','easy',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Janaki%20Mandir%20temple%20Janakpur%20Nepal%20ornate%20white%20and%20maroon%20architecture%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',0),
(14,'Ilam','ilam','adventure','Province 1',
 'Nepal''s tea capital, a green hill district of tea gardens, misty ridges and Antu hill.',
 'Ilam, in far eastern Nepal, is the country''s tea capital. Rolling hills are carpeted with manicured tea gardens - the most famous being Kanyam and Ilam Tea Estate - where visitors tour the factories and taste first-flush orthodox tea. The district also offers a warm-water Mai Pokhari pond, the pilgrimage site of Mai Beni, the hilltop viewpoint and antenna at Antu Danda, and Shree Antu sunrise over the Kanchenjunga range. Mild weather and lush greenery make it perfect for walking and cycling.',
 'Ilam, Province 1, Nepal',26.9094,87.9282,
 'Tea Garden Tours,Cycling,Hiking,Sunrise Views,Bird Watching,Sightseeing','October to April','3 days',3,'low','moderate',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Terraced%20green%20tea%20gardens%20of%20Ilam%20Nepal%20in%20morning%20mist%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',0),
(15,'Manaslu Circuit','manaslu-circuit','trekking','Gandaki',
 'A spectacular restricted-area circuit around the world''s eighth-highest mountain.',
 'The Manaslu Circuit is one of Nepal''s greatest treks, circling Manaslu (8,163 m), the "Mountain of the Spirit". The route follows the Budhi Gandaki river from Arughat through gorges and Gurung villages, climbing to the dramatic Larkya La pass at 5,106 m before descending into the Annapurna region. Because it lies in a restricted area, the trek is quieter than Annapurna or Everest, with raw mountain scenery, Tibetan-influenced culture and a true sense of remoteness. A special permit and a licensed guide are required.',
 'Manaslu Conservation Area, Gorkha District, Gandaki Province, Nepal',28.5497,84.5597,
 'Trekking,High Passes,Glaciers,Tibetan Culture,Restricted Area,Mountain Views','March to May and September to November','11-14 days',13,'high','challenging',
 'https://coresg-normal.trae.ai/api/ide/v1/text_to_image?prompt=Manaslu%20mountain%20and%20Larkya%20La%20pass%20Nepal%20with%20trekkers%20and%20prayer%20flags%2C%20travel%20photography%2C%20high%20detail&image_size=landscape_4_3',0);

-- ---------------------------------------------------------------------------
-- Sample favourites, reviews and interactions so the collaborative filter
-- has data to work with out of the box.
-- ---------------------------------------------------------------------------
INSERT INTO `favorites` (`user_id`,`destination_id`) VALUES
(2,1),(2,12),(2,2),
(3,4),(3,13),(3,1),
(4,3),(4,1),(4,12),
(5,1),(5,2),(5,12),(5,6);

INSERT INTO `reviews` (`user_id`,`destination_id`,`rating`,`title`,`comment`,`status`) VALUES
(2,1,5,'Perfect gateway to the Annapurnas','Spent four days in Pokhara and did the Sarangkot sunrise plus paragliding. Phewa Lake at dawn is unforgettable and the lakeside has great food.','published'),
(2,12,5,'Best trek I have done','The rhododendron forests on the way to ABC were in full bloom. Cold at base camp but absolutely worth it.','published'),
(2,2,4,'A different world','Upper Mustang feels like Tibet. Expensive permit but the landscape and Lo Manthang made it worthwhile.','published'),
(3,4,5,'Deeply peaceful','Lumbini is calm and spiritual. Cycling between the monasteries early in the morning was the highlight.','published'),
(3,13,4,'Colourful and historic','The Janaki Mandir is stunning. Loved the Mithila paintings in the local shops.','published'),
(3,1,4,'Relaxing lakeside break','Great place to unwind. Boating on Phewa Lake with the mountains behind is beautiful.','published'),
(4,3,5,'Rhinos everywhere!','Saw six rhinos on the canoe trip. The Tharu cultural show in the evening was a lovely surprise.','published'),
(4,1,4,'Adventure plus chill','Paragliding over Pokhara was amazing. Good mix of adventure and relaxing.','published'),
(4,12,5,'Breathtaking sanctuary','Walking into the Annapurna Sanctuary surrounded by giant peaks is surreal.','published'),
(5,1,5,'My favourite city in Nepal','Paragliding, boating and great cafés. I keep coming back to Pokhara.','published'),
(5,2,5,'Must do before it changes','Upper Mustang is extraordinary. Go while it is still relatively untouched.','published'),
(5,6,5,'A life goal completed','Reached Everest Base Camp after thirteen days. Tough but the most rewarding trek of my life.','published'),
(5,12,5,'Annapurna Sanctuary magic','Sunrise hitting Annapurna I from base camp is a moment I will never forget.','published'),
(2,6,4,'Challenging but incredible','Altitude was tough but the Sherpa villages and Kala Patthar sunrise were spectacular.','published');

INSERT INTO `routes` (`user_id`,`name`,`start_point`,`end_point`,`stops`,`distance_km`,`travel_time`,`estimated_cost`,`notes`) VALUES
(2,'Kathmandu to Pokhara Highlights','Kathmandu','Pokhara','Bandipur,Manakamana,Ghandruk',205.0,'2-3 days by road',18000.00,'Scenic Prithvi Highway drive with a stop in Bandipur and a short trek to Ghandruk.'),
(4,'Chitwan Wildlife Weekend','Kathmandu','Chitwan','Mugling,Sauraha',160.0,'6 hours drive',15000.00,'Two-night safari package with jeep safari and canoe trip.');

INSERT INTO `interactions` (`user_id`,`destination_id`,`type`,`weight`) VALUES
(2,1,'view',1.00),(2,1,'favorite',2.00),(2,1,'rating',1.00),
(2,12,'view',1.00),(2,12,'favorite',2.00),(2,12,'rating',1.00),
(2,2,'view',1.00),(2,2,'rating',0.80),
(2,6,'view',1.00),(2,6,'rating',0.80),
(3,4,'favorite',2.00),(3,4,'rating',1.00),
(3,13,'favorite',2.00),(3,13,'rating',0.80),
(3,1,'favorite',2.00),(3,1,'rating',0.80),
(4,3,'favorite',2.00),(4,3,'rating',1.00),
(4,1,'favorite',2.00),(4,1,'rating',0.80),
(4,12,'favorite',2.00),(4,12,'rating',1.00),
(5,1,'favorite',2.00),(5,1,'rating',1.00),
(5,2,'favorite',2.00),(5,2,'rating',1.00),
(5,12,'favorite',2.00),(5,12,'rating',1.00),
(5,6,'rating',1.00),
(5,3,'view',1.00);

-- Recalculate cached aggregates from the seeded reviews / favourites.
UPDATE `destinations` d
SET d.rating_avg = COALESCE((SELECT ROUND(AVG(r.rating),2) FROM `reviews` r
        WHERE r.destination_id = d.id AND r.status = 'published'), 0),
    d.rating_count = (SELECT COUNT(*) FROM `reviews` r
        WHERE r.destination_id = d.id AND r.status = 'published'),
    d.favorite_count = (SELECT COUNT(*) FROM `favorites` f WHERE f.destination_id = d.id);
