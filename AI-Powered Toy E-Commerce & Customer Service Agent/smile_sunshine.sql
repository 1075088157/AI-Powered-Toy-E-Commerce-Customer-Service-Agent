

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

SET NAMES utf8mb4;

CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `email_verified` tinyint(1) NOT NULL DEFAULT 0,
  `verify_token` varchar(64) DEFAULT NULL,
  `token_expires_at` datetime DEFAULT NULL,
  `last_verify_sent_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_customers_verify_token` (`verify_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `salespersons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `employee_id` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `is_active` tinyint(1) NOT NULL DEFAULT 0,
  `invite_token` varchar(64) DEFAULT NULL,
  `invite_expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `employee_id` (`employee_id`),
  KEY `idx_salespersons_invite_token` (`invite_token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `toys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `stock` int(11) NOT NULL DEFAULT 100,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `toy_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `custom_details` text DEFAULT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `status` enum('pending','confirmed','shipped','delivered') DEFAULT 'pending',
  `quote_requested` tinyint(1) DEFAULT 0,
  `quote_amount` decimal(10,2) DEFAULT NULL,
  `estimated_delivery` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `toy_id` (`toy_id`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`toy_id`) REFERENCES `toys` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `wishlist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `toy_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `custom_details` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `toy_id` (`toy_id`),
  CONSTRAINT `wishlist_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `wishlist_ibfk_2` FOREIGN KEY (`toy_id`) REFERENCES `toys` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


INSERT INTO `toys` (`id`, `name`, `description`, `price`, `image_url`, `created_at`, `stock`) VALUES
(37, 'Building Blocks Set', 'Creative construction blocks that inspire children''s creativity', 59.99, 'https://img1.baidu.com/it/u=2306710216,1083977274&fm=253&fmt=auto&app=138&f=JPEG?w=500&h=500', '2025-11-02 08:08:35', 100),
(38, 'Science Experiment Kit', 'Fun science experiments that make children love science', 45.99, 'https://t14.baidu.com/it/u=2904407603,1127831650&fm=224&app=112&f=JPEG?w=500&h=500', '2025-11-02 08:08:35', 100),
(39, 'Art Supplies', 'Specialized drawing tool set for children', 29.99, 'https://img2.baidu.com/it/u=1368020808,1197940068&fm=253&fmt=auto&app=138&f=JPEG?w=500&h=500', '2025-11-02 08:08:35', 100),
(40, 'Music Toy', 'Children''s electronic keyboard that cultivates musical interest', 39.99, 'https://img1.baidu.com/it/u=3936378523,2151258550&fm=253&fmt=auto&app=138&f=JPEG?w=500&h=500', '2025-11-02 08:08:35', 100),
(41, 'Puzzle Game', 'Educational puzzle that trains children''s observation skills', 24.99, 'https://t15.baidu.com/it/u=1211743099,995481853&fm=224&app=112&f=JPEG?w=500&h=471', '2025-11-02 08:08:35', 100),
(42, 'Outdoor Sports Toy', 'Children''s soccer ball that promotes physical development', 34.99, 'https://img1.baidu.com/it/u=3526804506,3035744086&fm=253&fmt=auto&app=138&f=JPEG?w=500&h=500', '2025-11-02 08:08:35', 100),
(43, 'Plush Toy', 'Cute animal plush toy', 19.99, 'https://img1.baidu.com/it/u=2467054070,2835414232&fm=253&fmt=auto&app=138&f=JPEG?w=500&h=500', '2025-11-02 08:08:35', 100),
(44, 'Board Game', 'Children''s board game that develops strategic thinking', 32.99, 'https://img0.baidu.com/it/u=3165376587,366417342&fm=253&fmt=auto&app=138&f=JPEG?w=681&h=500', '2025-11-02 08:08:35', 100),
(45, 'Electronic Learning Tablet', 'Interactive learning tablet that combines education and entertainment', 79.99, 'https://img0.baidu.com/it/u=2131943384,1422671511&fm=253&fmt=auto&app=138&f=JPEG?w=889&h=500', '2025-11-02 08:08:35', 100),
(46, 'Building Blocks Set', 'Colorful building blocks for creative construction play', 49.99, 'https://img1.baidu.com/it/u=1771423751,3770014698&fm=253&fmt=auto&app=138&f=JPEG?w=500&h=500', '2025-11-03 08:32:21', 100),
(47, 'Remote Control Car', 'High-speed RC car with realistic features and controls', 59.99, 'https://img2.baidu.com/it/u=391468456,1597412477&fm=253&fmt=auto&app=138&f=JPEG?w=608&h=456', '2025-11-03 08:32:21', 100),
(48, 'Educational Tablet', 'Interactive learning tablet with educational games', 69.99, 'https://img2.baidu.com/it/u=3442094342,1791311269&fm=253&fmt=auto&app=138&f=JPEG?w=558&h=500', '2025-11-03 08:32:21', 100),
(49, 'Dinosaur Playset', 'Realistic dinosaur figures with prehistoric environment', 39.99, 'https://t15.baidu.com/it/u=3592358668,1359280890&fm=224&app=112&f=JPEG?w=500&h=500', '2025-11-03 08:32:21', 100),
(50, 'Doctor Play Set', 'Medical role play kit with doctor tools and accessories', 29.99, 'https://img2.baidu.com/it/u=3601297453,3191118544&fm=253&fmt=auto&app=138&f=JPEG?w=747&h=500', '2025-11-03 08:32:21', 100),
(51, 'Magic Kit', 'Magic tricks set for aspiring young magicians', 24.99, 'https://img2.baidu.com/it/u=3583013660,1917226436&fm=253&fmt=auto&app=138&f=JPEG?w=647&h=500', '2025-11-03 08:32:21', 100),
(52, 'Water Gun', 'Super soaker water gun for outdoor summer fun', 19.99, 'https://img1.baidu.com/it/u=2530464422,2447540640&fm=253&fmt=auto&app=120&f=JPEG?w=500&h=500', '2025-11-03 08:32:21', 100),
(53, 'Princess Castle', 'Beautiful princess castle with accessories and figures', 79.99, 'https://img2.baidu.com/it/u=2287155475,1228049301&fm=253&fmt=auto&app=138&f=JPEG?w=500&h=500', '2025-11-03 08:32:21', 100),
(54, 'Train Set', 'Wooden train set with tracks and locomotive', 64.99, 'https://img2.baidu.com/it/u=3743490734,1416997197&fm=253&fmt=auto&app=138&f=JPEG?w=500&h=500', '2025-11-03 08:32:21', 100),
(55, 'Balance Bike', 'Children balance bike for learning to ride', 89.99, 'https://img1.baidu.com/it/u=147987134,3481485730&fm=253&fmt=auto&app=138&f=JPEG?w=500&h=500', '2025-11-03 08:32:21', 100),
(56, 'Play Kitchen', 'Miniature kitchen set with cooking accessories', 99.99, 'https://img0.baidu.com/it/u=2733617425,3644759393&fm=253&fmt=auto&app=120&f=PNG?w=480&h=480', '2025-11-03 08:32:21', 100),
(57, 'Art Easel', 'Double-sided art easel for drawing and painting', 54.99, 'https://t15.baidu.com/it/u=2144111348,2944942061&fm=224&app=112&f=JPEG?w=500&h=500', '2025-11-03 08:32:21', 100),
(58, 'Stuffed Animal Set', 'Soft plush animal collection for cuddling', 34.99, 'https://img0.baidu.com/it/u=3096770796,996563285&fm=253&fmt=auto&app=138&f=JPEG?w=500&h=500', '2025-11-03 08:32:21', 100),
(59, 'Marble Run', 'Creative marble run construction set', 44.99, 'https://img1.baidu.com/it/u=1993807636,3290973136&fm=253&fmt=auto&app=138&f=JPEG?w=500&h=500', '2025-11-03 08:32:21', 100),
(60, 'Walkie Talkies', 'Children walkie talkies for communication games', 29.99, 'https://t13.baidu.com/it/u=3641680606,3554300586&fm=224&app=112&f=JPEG?w=500&h=500', '2025-11-03 08:32:21', 100),
(61, 'Telescope', 'Educational telescope for young astronomers', 79.99, 'https://img2.baidu.com/it/u=1984531717,3212739346&fm=253&fmt=auto&app=120&f=JPEG?w=500&h=500', '2025-11-03 08:32:21', 100),
(62, 'Jigsaw Puzzle', '100-piece jigsaw puzzle with colorful image', 18.99, 'https://img0.baidu.com/it/u=2181443351,2685841388&fm=253&fmt=auto&app=138&f=JPEG?w=500&h=625', '2025-11-03 08:32:21', 100),
(63, 'Play Dough Set', 'Creative play dough with molds and tools', 22.99, 'https://t15.baidu.com/it/u=1888585882,1369487502&fm=224&app=112&f=JPEG?w=500&h=500', '2025-11-03 08:32:21', 100),
(64, 'Solar Robot Kit', 'DIY solar powered robot kit, teaches kids about renewable energy.', 32.99, 'https://th.bing.com/th/id/OIP.lZfXExniSST1GxUHAwUPqgHaGL?w=245&h=205&c=7&r=0&o=7&pid=1.7&rm=3', '2026-12-04 11:08:38', 100);

COMMIT;