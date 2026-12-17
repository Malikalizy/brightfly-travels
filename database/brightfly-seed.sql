-- BrightFly Travel — MySQL seed
-- Schema for all 8 tables plus the starting content (32 packages, 4 offers,
-- 8 gallery photos, 31 settings). No admin row: the first page load after
-- import creates one with a random password in data/first-login.txt.
-- Safe to re-run: tables use IF NOT EXISTS, rows use INSERT IGNORE.
-- Import with: mysql -u USER -p DBNAME < brightfly-seed.sql
--          or: phpMyAdmin -> your database -> Import -> choose this file

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

/*M!999999\- enable the sandbox mode */ 
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `activity` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) DEFAULT NULL,
  `action` varchar(120) NOT NULL,
  `detail` varchar(255) NOT NULL DEFAULT '',
  `created_at` varchar(30) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(60) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `name` varchar(120) NOT NULL DEFAULT '',
  `must_change_password` int(11) NOT NULL DEFAULT 1,
  `last_login` varchar(30) DEFAULT NULL,
  `created_at` varchar(30) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `gallery` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL DEFAULT '',
  `image` varchar(255) NOT NULL,
  `active` int(11) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` varchar(30) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `leads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(20) NOT NULL DEFAULT 'signup',
  `name` varchar(120) NOT NULL,
  `email` varchar(160) NOT NULL,
  `phone` varchar(40) NOT NULL DEFAULT '',
  `city` varchar(120) NOT NULL DEFAULT '',
  `destination` varchar(120) NOT NULL DEFAULT '',
  `trip_type` varchar(40) NOT NULL DEFAULT '',
  `travel_date` varchar(40) NOT NULL DEFAULT '',
  `travellers` varchar(40) NOT NULL DEFAULT '',
  `budget` varchar(40) NOT NULL DEFAULT '',
  `message` text DEFAULT NULL,
  `passport` varchar(40) NOT NULL DEFAULT '',
  `status` varchar(20) NOT NULL DEFAULT 'new',
  `source` varchar(60) NOT NULL DEFAULT 'website',
  `ip` varchar(64) NOT NULL DEFAULT '',
  `user_agent` varchar(255) NOT NULL DEFAULT '',
  `sheet_synced` int(11) NOT NULL DEFAULT 0,
  `created_at` varchar(30) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_leads_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `login_attempts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ip` varchar(64) NOT NULL,
  `username` varchar(60) NOT NULL DEFAULT '',
  `ok` int(11) NOT NULL DEFAULT 0,
  `created_at` varchar(30) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `offers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL,
  `subtitle` varchar(255) NOT NULL DEFAULT '',
  `discount_label` varchar(40) NOT NULL DEFAULT '',
  `description` text DEFAULT NULL,
  `image` varchar(255) NOT NULL DEFAULT '',
  `valid_until` varchar(20) DEFAULT NULL,
  `cta_label` varchar(60) NOT NULL DEFAULT 'Enquire now',
  `active` int(11) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` varchar(30) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `packages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(20) NOT NULL DEFAULT 'holiday',
  `name` varchar(160) NOT NULL,
  `region` varchar(80) NOT NULL DEFAULT '',
  `duration` varchar(80) NOT NULL DEFAULT '',
  `route` varchar(160) NOT NULL DEFAULT '',
  `airline` varchar(80) NOT NULL DEFAULT '',
  `price_from` decimal(10,2) NOT NULL DEFAULT 0.00,
  `price_old` decimal(10,2) DEFAULT NULL,
  `badge` varchar(60) NOT NULL DEFAULT '',
  `image` varchar(255) NOT NULL DEFAULT '',
  `highlights` text DEFAULT NULL,
  `featured` int(11) NOT NULL DEFAULT 0,
  `active` int(11) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` varchar(30) NOT NULL,
  `updated_at` varchar(30) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_packages_type` (`type`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE IF NOT EXISTS `settings` (
  `skey` varchar(80) NOT NULL,
  `svalue` text DEFAULT NULL,
  PRIMARY KEY (`skey`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*M!999999\- enable the sandbox mode */ 
SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
INSERT IGNORE INTO `settings` VALUES ('abn','36 620 122 956');
INSERT IGNORE INTO `settings` VALUES ('acn','620 122 956');
INSERT IGNORE INTO `settings` VALUES ('address','New South Wales, Australia');
INSERT IGNORE INTO `settings` VALUES ('admin_notice','');
INSERT IGNORE INTO `settings` VALUES ('currency','AUD');
INSERT IGNORE INTO `settings` VALUES ('email','info@brightfly.com');
INSERT IGNORE INTO `settings` VALUES ('facebook','https://www.facebook.com/share/1HAwbooqBp/');
INSERT IGNORE INTO `settings` VALUES ('favicon','assets/img/logo.png');
INSERT IGNORE INTO `settings` VALUES ('hero_image','assets/img/beach.jpg');
INSERT IGNORE INTO `settings` VALUES ('hero_subtitle','Handpicked holidays, cruises and flight deals from Australia — planned by real people who answer the phone.');
INSERT IGNORE INTO `settings` VALUES ('hero_title','Your Journey Starts Here');
INSERT IGNORE INTO `settings` VALUES ('hours_saturday','10am – 4pm');
INSERT IGNORE INTO `settings` VALUES ('hours_sunday','Closed');
INSERT IGNORE INTO `settings` VALUES ('hours_weekdays','9am – 6pm');
INSERT IGNORE INTO `settings` VALUES ('instagram','');
INSERT IGNORE INTO `settings` VALUES ('logo','assets/img/logo.png');
INSERT IGNORE INTO `settings` VALUES ('phone','+61 000 000 000');
INSERT IGNORE INTO `settings` VALUES ('sheet_id','');
INSERT IGNORE INTO `settings` VALUES ('sheet_last_sync','');
INSERT IGNORE INTO `settings` VALUES ('sheet_mode','off');
INSERT IGNORE INTO `settings` VALUES ('sheet_tab','Leads');
INSERT IGNORE INTO `settings` VALUES ('sheet_webhook_secret','');
INSERT IGNORE INTO `settings` VALUES ('sheet_webhook_url','');
INSERT IGNORE INTO `settings` VALUES ('since','2017');
INSERT IGNORE INTO `settings` VALUES ('site_name','Australia Brightfly Travel');
INSERT IGNORE INTO `settings` VALUES ('tagline','Fly. Sail. Explore.');
INSERT IGNORE INTO `settings` VALUES ('theme_gold','#E0A526');
INSERT IGNORE INTO `settings` VALUES ('theme_sky','#7FB6D9');
INSERT IGNORE INTO `settings` VALUES ('topbar_left','Friendly travel help from Australia');
INSERT IGNORE INTO `settings` VALUES ('topbar_right','Open Monday to Friday · 9am to 6pm');
INSERT IGNORE INTO `settings` VALUES ('whatsapp','+61 000 000 000');
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
INSERT IGNORE INTO `packages` VALUES (1,'holiday','Bali, Indonesia','Asia','5 Nights / 6 Days','','',1299.00,1599.00,'Most booked','assets/img/bali.jpg','[\"Ubud rice terraces\",\"Kuta Beach day\",\"Seminyak sunset dinner\",\"Temple tour\"]',1,1,10,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (2,'holiday','Baku, Azerbaijan','Asia','6 Nights / 7 Days','','',1749.00,NULL,'','assets/img/sea.jpg','[\"Flame Towers\",\"Old City (Icherisheher)\",\"Gobustan mud volcanoes\",\"Caspian Sea walk\"]',0,1,20,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (3,'holiday','Thailand','Asia','6 Nights / 7 Days','','',1399.00,1699.00,'Save $300','assets/img/beach.jpg','[\"Phi Phi Islands boat trip\",\"Floating markets\",\"Grand Palace\",\"Thai cooking class\"]',1,1,30,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (4,'holiday','Vietnam','Asia','7 Nights / 8 Days','','',1499.00,NULL,'','assets/img/sea.jpg','[\"Ha Long Bay cruise\",\"Hoi An old town\",\"Street food tour\",\"Cu Chi Tunnels\"]',0,1,40,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (5,'holiday','Fiji','Pacific','5 Nights / 6 Days','','',1599.00,1899.00,'Family favourite','assets/img/fiji.jpg','[\"Island resort stay\",\"Snorkelling trip\",\"Kava ceremony\",\"Beach day\"]',1,1,50,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (6,'holiday','New Zealand','Pacific','6 Nights / 7 Days','','',1699.00,NULL,'','assets/img/mountain.jpg','[\"Milford Sound\",\"Queenstown adventure sports\",\"Hobbiton tour\",\"Lake Wakatipu\"]',0,1,60,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (7,'holiday','Japan','Asia','8 Nights / 9 Days','','',2499.00,2899.00,'Cherry blossom','assets/img/japan.jpg','[\"Mt Fuji day trip\",\"Kyoto temples\",\"Bullet train ride\",\"Tokyo city tour\"]',1,1,70,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (8,'holiday','Singapore','Asia','4 Nights / 5 Days','','',1099.00,NULL,'','assets/img/singapore.jpg','[\"Gardens by the Bay\",\"Sentosa Island\",\"Marina Bay light show\",\"Night Safari\"]',0,1,80,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (9,'holiday','Malaysia','Asia','6 Nights / 7 Days','','',1199.00,NULL,'','assets/img/beach.jpg','[\"Petronas Towers\",\"Langkawi island hopping\",\"Night markets\",\"Batu Caves\"]',0,1,90,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (10,'holiday','Dubai, UAE','Middle East','5 Nights / 6 Days','','',1899.00,2199.00,'Winter sun','assets/img/dubai.jpg','[\"Burj Khalifa\",\"Desert safari\",\"Palm Jumeirah\",\"Dubai Mall fountain show\"]',0,1,100,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (11,'holiday','Maldives','Asia','5 Nights / 6 Days','','',2299.00,2699.00,'Honeymoon','assets/img/fiji.jpg','[\"Overwater villa\",\"Snorkelling\",\"Private beach dinner\",\"Sunset cruise\"]',0,1,110,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (12,'holiday','Turkey','Europe','8 Nights / 9 Days','','',2099.00,NULL,'','assets/img/turkey.jpg','[\"Cappadocia hot air balloon\",\"Hagia Sophia\",\"Bosphorus cruise\",\"Grand Bazaar\"]',0,1,120,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (13,'cruise','Bali, Indonesia','Cruise','7–10 Nights','Round trip from Singapore','',1149.00,NULL,'','assets/img/cruise.jpg','[\"Island hopping\",\"onboard pools and shows\",\"Benoa Bay stop\",\"sea days to relax\"]',0,1,10,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (14,'cruise','Fiji','Cruise','7 Nights','Round trip from Sydney or Brisbane','',1249.00,NULL,'','assets/img/fiji.jpg','[\"Private island days\",\"snorkelling\",\"water sports\",\"island culture shows\"]',0,1,20,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (15,'cruise','New Zealand','Cruise','12 Nights','Round trip from Sydney','',1799.00,NULL,'','assets/img/mountain.jpg','[\"Milford Sound scenic cruising\",\"Auckland\",\"Bay of Islands\",\"Wellington\"]',0,1,30,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (16,'cruise','Japan','Cruise','10 Nights','Round trip from Tokyo','',1999.00,NULL,'','assets/img/japan.jpg','[\"Mt Fuji views\",\"Kyoto shore trip\",\"cherry blossom season sailings\",\"Osaka\"]',0,1,40,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (17,'cruise','Malaysia','Cruise','5–7 Nights','Round trip from Singapore','',899.00,NULL,'','assets/img/sea.jpg','[\"Penang food tours\",\"Langkawi beaches\",\"Port Klang for Kuala Lumpur\"]',0,1,50,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (18,'cruise','Thailand','Cruise','7 Nights','Round trip from Singapore','',1049.00,NULL,'','assets/img/beach.jpg','[\"Phuket beaches\",\"Bangkok shore trip\",\"Koh Samui\",\"island snorkelling\"]',0,1,60,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (19,'cruise','Vietnam','Cruise','7–10 Nights','Round trip from Singapore','',1099.00,NULL,'','assets/img/sea.jpg','[\"Ha Long Bay\",\"Ho Chi Minh City\",\"Da Nang and Hoi An\",\"Nha Trang\"]',0,1,70,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (20,'cruise','Singapore','Cruise','3–5 Nights','Short getaway cruise','',649.00,NULL,'','assets/img/singapore.jpg','[\"Onboard entertainment\",\"quick escape\",\"family friendly\",\"great for first timers\"]',0,1,80,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (21,'cruise','Dubai, UAE','Cruise','7 Nights','Round trip from Dubai','',1449.00,NULL,'','assets/img/dubai.jpg','[\"Abu Dhabi stop\",\"onboard luxury\",\"desert trip add-ons\",\"warm winter sailing\"]',0,1,90,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (22,'cruise','Maldives','Cruise','7 Nights','Small ship cruise','',1699.00,NULL,'','assets/img/fiji.jpg','[\"Private lagoons\",\"snorkelling every day\",\"all-inclusive dining\",\"sunset decks\"]',0,1,100,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (23,'cruise','Turkey','Cruise','7–10 Nights','Mediterranean cruise calling at Istanbul','',1899.00,NULL,'','assets/img/turkey.jpg','[\"Hagia Sophia shore trip\",\"Bosphorus views\",\"Greek island stops\",\"Grand Bazaar\"]',0,1,110,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (24,'flight','Bali','Flight','Return','Sydney → Bali','Qantas',649.00,922.00,'Up to 30% off','assets/img/bali.jpg','[\"Return airfare\",\"Checked baggage included\",\"Flexible date options\"]',0,1,10,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (25,'flight','Japan','Flight','Return','Sydney → Japan','Qantas',899.00,1277.00,'Up to 30% off','assets/img/japan.jpg','[\"Return airfare\",\"Checked baggage included\",\"Flexible date options\"]',0,1,20,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (26,'flight','New Zealand','Flight','Return','Melbourne → New Zealand','Qantas',429.00,609.00,'Up to 30% off','assets/img/mountain.jpg','[\"Return airfare\",\"Checked baggage included\",\"Flexible date options\"]',0,1,30,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (27,'flight','Fiji','Flight','Return','Brisbane → Fiji','Virgin Australia',559.00,794.00,'Up to 30% off','assets/img/fiji.jpg','[\"Return airfare\",\"Checked baggage included\",\"Flexible date options\"]',0,1,40,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (28,'flight','Bali','Flight','Return','Melbourne → Bali','Virgin Australia',619.00,879.00,'Up to 30% off','assets/img/bali.jpg','[\"Return airfare\",\"Checked baggage included\",\"Flexible date options\"]',0,1,50,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (29,'flight','Thailand','Flight','Return','Melbourne → Thailand','Jetstar Airways',589.00,836.00,'Up to 30% off','assets/img/beach.jpg','[\"Return airfare\",\"Checked baggage included\",\"Flexible date options\"]',0,1,60,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (30,'flight','Vietnam','Flight','Return','Sydney → Vietnam','Jetstar Airways',639.00,907.00,'Up to 30% off','assets/img/sea.jpg','[\"Return airfare\",\"Checked baggage included\",\"Flexible date options\"]',0,1,70,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (31,'flight','Singapore','Flight','Return','Perth → Singapore','Jetstar Airways',499.00,709.00,'Up to 30% off','assets/img/singapore.jpg','[\"Return airfare\",\"Checked baggage included\",\"Flexible date options\"]',0,1,80,'2026-12-17 20:44:37','2026-12-17 20:44:37');
INSERT IGNORE INTO `packages` VALUES (32,'flight','Singapore','Flight','Return','Sydney → Singapore','Qantas',749.00,1064.00,'Up to 30% off','assets/img/singapore.jpg','[\"Return airfare\",\"Checked baggage included\",\"Flexible date options\"]',0,1,90,'2026-12-17 20:44:37','2026-12-17 20:44:37');
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
INSERT IGNORE INTO `offers` VALUES (1,'Cruises — up to 30% off','Sail from Australia and nearby ports','30% OFF','Limited-time savings on selected sailings. Ask us for the best available cabin price on your dates.','assets/img/cruise-offer.jpg','','Cruise',1,1,'2026-12-17 20:44:37');
INSERT IGNORE INTO `offers` VALUES (2,'Flights — up to 30% off','Discounted airline tickets from Australia','UP TO 30% OFF','Discounted fares on Qantas, Virgin Australia and Jetstar routes. Tell us your dates and we will check the lowest fare.','assets/img/flights.jpg','','Flights',1,2,'2026-12-17 20:44:37');
INSERT IGNORE INTO `offers` VALUES (3,'Holiday packages — save $300','Book early and pay less','SAVE $300','Early-bird saving on selected Asia and Pacific holiday packages when you book 60 days ahead.','assets/img/beach.jpg','','Holiday',1,3,'2026-12-17 20:44:37');
INSERT IGNORE INTO `offers` VALUES (4,'Family of four — kids stay free','Selected Fiji and Bali resorts','KIDS FREE','Two adults and two children under 12. Subject to resort availability and travel dates.','assets/img/port.jpg','','Family',1,4,'2026-12-17 20:44:37');
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;
SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
INSERT IGNORE INTO `gallery` VALUES (1,'Island escape','assets/img/fiji.jpg',1,10,'2026-12-17 20:44:37');
INSERT IGNORE INTO `gallery` VALUES (2,'Sunset over the water','assets/img/sea.jpg',1,20,'2026-12-17 20:44:37');
INSERT IGNORE INTO `gallery` VALUES (3,'City lights','assets/img/singapore.jpg',1,30,'2026-12-17 20:44:37');
INSERT IGNORE INTO `gallery` VALUES (4,'Mountain air','assets/img/mountain.jpg',1,40,'2026-12-17 20:44:37');
INSERT IGNORE INTO `gallery` VALUES (5,'Ship days','assets/img/cruise-offer.jpg',1,50,'2026-12-17 20:44:37');
INSERT IGNORE INTO `gallery` VALUES (6,'Poolside','assets/img/pool.jpg',1,60,'2026-12-17 20:44:37');
INSERT IGNORE INTO `gallery` VALUES (7,'Old streets','assets/img/turkey.jpg',1,70,'2026-12-17 20:44:37');
INSERT IGNORE INTO `gallery` VALUES (8,'Desert views','assets/img/dubai.jpg',1,80,'2026-12-17 20:44:37');
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

SET FOREIGN_KEY_CHECKS = 1;
