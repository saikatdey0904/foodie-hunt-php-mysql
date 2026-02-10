-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Feb 10, 2026 at 07:08 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `foodie_hunt`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `password`, `profile_image`) VALUES
(5, 'Saikat Dey', '$2y$10$DGxXHgKJZnviQyPtup4c6u2mlTFrZna/MsOc3LS8tk0YC3/dDKqCW', 'admin_profiles/69897389db9e6.png');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`) VALUES
(7, 'Indian Thali', 'indian_thali'),
(8, 'Chicken Curry', 'chicken_curry'),
(9, 'Desserts', 'desserts'),
(10, 'Noodles', 'noodles'),
(11, 'Pasta', 'pasta'),
(12, 'Burger', 'burger'),
(13, 'Biriyani', 'biriyani');

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `customer_addresses`
--

CREATE TABLE `customer_addresses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `address_line1` varchar(255) NOT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `landmark` varchar(255) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `postal_code` varchar(20) NOT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `is_primary` tinyint(1) DEFAULT 0,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customer_addresses`
--

INSERT INTO `customer_addresses` (`id`, `user_id`, `address_line1`, `address_line2`, `landmark`, `city`, `postal_code`, `contact_number`, `is_primary`, `is_default`, `created_at`, `updated_at`) VALUES
(4, 6, 'Shyambazar, Bokultala Bazar', NULL, 'Bokultala Bazar', 'Hooghly, West Bengal', '712122', '8597565181', 0, 1, '2026-02-10 02:47:29', '2026-02-10 02:47:29');

-- --------------------------------------------------------

--
-- Table structure for table `deliverx_sync_logs`
--

CREATE TABLE `deliverx_sync_logs` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `tracking_id` varchar(120) DEFAULT NULL,
  `action` varchar(32) NOT NULL,
  `status` enum('pending','in_progress','failed','success') NOT NULL DEFAULT 'pending',
  `attempts` int(11) NOT NULL DEFAULT 0,
  `last_error` text DEFAULT NULL,
  `next_attempt_at` datetime DEFAULT NULL,
  `payload` longtext DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gallery`
--

CREATE TABLE `gallery` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `gallery_images`
--

CREATE TABLE `gallery_images` (
  `id` int(11) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `caption` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `gallery_images`
--

INSERT INTO `gallery_images` (`id`, `image_path`, `caption`) VALUES
(1, '6870ee6abf901.jpg', NULL),
(2, '687158d647613.jpg', NULL),
(3, '687158ec8c804.jpg', NULL),
(4, '68715900a57d4.jpg', NULL),
(5, '68715911d7d52.jpg', NULL),
(6, '6871592b6b3c1.jpg', NULL),
(9, '6986c71e5649f.jpg', NULL),
(12, '698869384e2b1.jpg', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `hero_section`
--

CREATE TABLE `hero_section` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) NOT NULL,
  `background_image` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `hero_section`
--

INSERT INTO `hero_section` (`id`, `title`, `subtitle`, `background_image`) VALUES
(1, 'Welcome to Foodie Hunt', 'Where fine flavors meet flawless delivery. Explore curated restaurants, premium cuisines, and enjoy an exceptional food ordering experience.', 'uploads/hero/hero_1770524452.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `image` varchar(255) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `average_rating` decimal(3,2) DEFAULT 0.00,
  `rating_count` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`id`, `name`, `description`, `price`, `image`, `category`, `average_rating`, `rating_count`) VALUES
(8, 'Vegetarian Thali', 'Plate of lamb tikka masala, served with aaloo mattar, lentil.', 149.00, 'barun-ghosh-wClFKcjhNcI-unsplash.jpg', 'indian_thali', 0.00, 0),
(9, 'South Indian Thali', 'Group of Indian Food or Indian Thali, south indian thali.', 135.00, 'zoshua-colah-gep3f7NQzZY-unsplash.jpg', 'indian_thali', 0.00, 0),
(10, 'Indian Thali', 'Indian vegetarian Food Thali or platter includes paneer butter masala.', 160.00, 'barun-ghosh-wClFKcjhNcI-unsplash.jpg', 'indian_thali', 0.00, 0),
(11, 'Indian curry chicken ', 'Indian curry chicken served in white bowl.', 165.00, 'raman-sqcH2q7lkvo-unsplash.jpg', 'chicken_curry', 0.00, 0),
(12, 'Massaman chicken', 'Massaman chicken placed on a wooden table Old brown.', 155.00, 'rimsha-noor-tsQhEvzU6MQ-unsplash.jpg', 'chicken_curry', 0.00, 0),
(13, 'Delicious chicken curry', 'Plate of delicious chicken curry, closeup view.', 170.00, 'tom-dillon-9eIbwtyl4Xs-unsplash.jpg', 'chicken_curry', 0.00, 0),
(14, 'Chicken Tikka Masala ', 'Homemade Chicken Tikka Masala with Rice and Naan.', 180.00, 'sushmita-chatterjee-Xnb826JWdDI-unsplash.jpg', 'chicken_curry', 0.00, 0),
(15, 'Delicious panna cotta', 'Delicious panna cotta with berries. Chocolate cake. ', 80.00, 'delfina-iacub-9ccWRrTcJms-unsplash.jpg', 'desserts', 0.00, 0),
(16, 'Fresh Strawberry', 'Chocolate cake with fresh strawberry. Chocolate cake. ', 75.00, 'imad-786-yrpALsFWiaM-unsplash.jpg', 'desserts', 0.00, 0),
(17, 'Raspberry cake', ' Raspberry cake with chocolate. Chocolate cake. ', 105.00, 'vera-davidova-Sp3KyrXeOzY-unsplash.jpg', 'desserts', 0.00, 0),
(18, 'Red velvet chocolate ', 'A slice of red velvet chocolate cake on white plate.', 110.00, 'anna-tukhfatullina-food-photographer-stylist-Mzy-OjtCI70-unsplash.jpg', 'desserts', 0.00, 0),
(19, 'Veg Hakka Noodles ', 'Popular oriental dish made with noodles and vegetables.', 75.00, 'abhishek-hajare-_3dTLrMwiW8-unsplash - Copy.jpg', 'noodles', 0.00, 0),
(20, 'Noodles asian', 'Vegetable Noodles asian style food close view.', 80.00, 'natalie-behn-2eVu7_gBnV0-unsplash.jpg', 'noodles', 0.00, 0),
(21, 'Schezwan Noodles', 'Schezwan Noodles or vegetable Hakka Noodles.', 95.00, 'shania-pinnata-Qj1c7SdmZtQ-unsplash.jpg', 'noodles', 0.00, 0),
(22, 'Tomato and Lime', 'Fried noodles asian style with vegetables.', 115.00, 'sorin-popa-XAxvKp0tdwU-unsplash.jpg', 'noodles', 0.00, 0),
(23, 'Pasta penne', 'Pasta penne with roasted tomato, sauce, mozzarella cheese.', 80.00, 'orkun-orcan-w0GyGNyGo6Y-unsplash.jpg', 'pasta', 0.00, 0),
(24, 'Pasta with meat', 'Pasta with meat, tomato sauce and vegetables on white background.', 120.00, 'farhad-ibrahimzade-KpOl9jV2aJM-unsplash.jpg', 'pasta', 0.00, 0),
(25, 'Cheeseburger', 'Cheeseburger with tomato and lettuce on wooden plank.', 129.00, 'erik-odiin-F_xGk7V0Xbc-unsplash.jpg', 'burger', 0.00, 0),
(26, 'Hamburger', 'Tasty cheeseburger or hamburger, glass of cola and french.', 90.00, 'jakub-kapusnak-4hgYULBzVEE-unsplash.jpg', 'burger', 0.00, 0),
(27, 'burgers with meat', '21 burger on a black background for the menu.', 150.00, 'andrey-grodz-UOkVnSC4JfE-unsplash.jpg', 'burger', 0.00, 0),
(28, 'Cutlet breaded', 'Cutlet breaded hamburger with cutlet breaded.', 90.00, 'niklas-rhose-FlmXvqlD-nI-unsplash.jpg', 'burger', 0.00, 0),
(29, 'Chicken biryani', 'Chicken biryani or biriyani served in plate isolated.', 110.00, 'download.jpeg', 'biriyani', 0.00, 0),
(30, 'Biryani rice', 'Biryani rice dish Beautiful Indian rice dish.', 120.00, 'plate-biryani-with-bunch-spices-it.jpg', 'biriyani', 0.00, 0),
(31, 'Dum biriyani', 'Indian chicken dum biriyani', 149.00, 'traditional-chicken-biryani-served-brass-600nw-2622739739.webp', 'biriyani', 0.00, 0),
(32, 'Authentic Biryani', 'authentic indian chicken biryani with onion raita', 139.00, 'shreyak-singh-0j4bisyPo3M-unsplash.jpg', 'biriyani', 0.00, 0),
(33, 'Penne pasta ', 'Penne pasta with chili sauce arrabiata', 69.00, 'engin-akyurt-X4QCAodTlh0-unsplash.jpg', 'pasta', 0.00, 0),
(34, 'Pasta with tomato', 'Penne pasta with tomato / arrabiata sauce', 65.00, 'emanuel-ekstrom-qxvhDhjFy4o-unsplash.jpg', 'pasta', 0.00, 0);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `order_id` varchar(30) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rider_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `delivery_charge` decimal(10,2) DEFAULT 40.00,
  `order_time` datetime NOT NULL DEFAULT current_timestamp(),
  `expected_delivery_time` datetime NOT NULL,
  `delivery_status` varchar(50) NOT NULL DEFAULT 'Order Placed',
  `payment_method` varchar(64) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `status` varchar(50) DEFAULT 'order_placed',
  `payment_id` varchar(100) DEFAULT NULL COMMENT 'Razorpay payment ID',
  `delivery_address` text DEFAULT NULL COMMENT 'Full delivery address',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `customer_id`, `order_id`, `user_id`, `rider_id`, `total_amount`, `delivery_charge`, `order_time`, `expected_delivery_time`, `delivery_status`, `payment_method`, `created_at`, `status`, `payment_id`, `delivery_address`, `updated_at`) VALUES
(59, NULL, 'DELX6823', 6, NULL, 165.00, 40.00, '2026-02-10 08:17:51', '0000-00-00 00:00:00', 'Order Placed', 'cod', '2026-02-10 08:17:51', 'order_placed', '', '0', '2026-02-10 02:47:51');

-- --------------------------------------------------------

--
-- Table structure for table `order_delivery_ratings`
--

CREATE TABLE `order_delivery_ratings` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `feedback` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `menu_item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `menu_item_id`, `quantity`, `price`, `created_at`) VALUES
(21, 59, 9, 1, 135.00, '2026-02-10 02:47:51');

-- --------------------------------------------------------

--
-- Table structure for table `order_ratings`
--

CREATE TABLE `order_ratings` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `menu_item_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `review` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `riders`
--

CREATE TABLE `riders` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(15) NOT NULL,
  `address` text DEFAULT NULL,
  `bike_number` varchar(20) DEFAULT NULL,
  `bike_type` varchar(50) DEFAULT NULL,
  `bike_model` varchar(100) DEFAULT NULL,
  `bike_image` varchar(255) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `license_number` varchar(50) DEFAULT NULL,
  `license_expiry` date DEFAULT NULL,
  `aadhar_number` varchar(12) DEFAULT NULL,
  `status` enum('active','inactive','on-leave') DEFAULT 'active',
  `rating` decimal(3,2) DEFAULT 0.00,
  `total_deliveries` int(11) DEFAULT 0,
  `current_location` varchar(255) DEFAULT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `is_available` tinyint(1) DEFAULT 1,
  `availability_status` enum('available','busy','offline') DEFAULT 'offline',
  `emergency_contact` varchar(15) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `account_number` varchar(20) DEFAULT NULL,
  `ifsc_code` varchar(11) DEFAULT NULL,
  `joining_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `rider_deliveries`
--

CREATE TABLE `rider_deliveries` (
  `id` int(11) NOT NULL,
  `rider_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `picked_up_at` timestamp NULL DEFAULT NULL,
  `delivered_at` timestamp NULL DEFAULT NULL,
  `delivery_status` varchar(50) DEFAULT 'assigned',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `city` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password`, `profile_image`, `created_at`, `updated_at`, `city`, `postal_code`, `address`) VALUES
(6, 'Riku Dey', 'dey.riku2004@gmail.com', '8597565181', '$2y$10$e3t49foJiMCkW6n4WT6Gae3ykAtGxhn7YMkwIVc4q96ImFYLpcJ/u', 'profile_1770615461_698972a532fe9.jpg', '2026-02-09 05:37:41', '2026-02-10 02:47:29', 'Hooghly, West Bengal', '712122', 'Shyambazar, Bokultala Bazar');

-- --------------------------------------------------------

--
-- Table structure for table `user_activity_log`
--

CREATE TABLE `user_activity_log` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(50) NOT NULL,
  `details` text DEFAULT NULL,
  `old_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`old_data`)),
  `new_data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`new_data`)),
  `ip_address` varchar(50) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `user_activity_log`
--

INSERT INTO `user_activity_log` (`id`, `user_id`, `action`, `details`, `old_data`, `new_data`, `ip_address`, `user_agent`, `timestamp`) VALUES
(14, 6, 'PROFILE_UPDATE', 'User updated profile details', '{\"name\":\"Riku Dey\",\"email\":\"dey.riku2004@gmail.com\",\"phone\":\"8597565181\",\"profile_image\":\"profile_1770615461_698972a532fe9.jpg\"}', '{\"name\":\"Riku Dey fgjfgh\",\"email\":\"dey.riku2004@gmail.com\",\"phone\":\"8597565181\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '2026-02-09 05:52:34'),
(15, 6, 'PROFILE_UPDATE', 'User updated profile details', '{\"name\":\"Riku Dey fgjfgh\",\"email\":\"dey.riku2004@gmail.com\",\"phone\":\"8597565181\",\"profile_image\":\"profile_1770615461_698972a532fe9.jpg\"}', '{\"name\":\"Riku Dey\",\"email\":\"dey.riku2004@gmail.com\",\"phone\":\"8597565181\"}', '::1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/144.0.0.0 Safari/537.36 Edg/144.0.0.0', '2026-02-09 05:52:47');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `customer_addresses`
--
ALTER TABLE `customer_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_default` (`is_default`),
  ADD KEY `idx_user_default` (`user_id`,`is_default`);

--
-- Indexes for table `deliverx_sync_logs`
--
ALTER TABLE `deliverx_sync_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `tracking_id` (`tracking_id`),
  ADD KEY `status` (`status`),
  ADD KEY `next_attempt_at` (`next_attempt_at`);

--
-- Indexes for table `gallery`
--
ALTER TABLE `gallery`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `gallery_images`
--
ALTER TABLE `gallery_images`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hero_section`
--
ALTER TABLE `hero_section`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`),
  ADD KEY `idx_orders_order_id` (`order_id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `idx_orders_user_id` (`user_id`),
  ADD KEY `idx_orders_status` (`delivery_status`),
  ADD KEY `idx_orders_created` (`created_at`),
  ADD KEY `idx_rider_id` (`rider_id`);

--
-- Indexes for table `order_delivery_ratings`
--
ALTER TABLE `order_delivery_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_order_user` (`order_id`,`user_id`),
  ADD KEY `idx_order` (`order_id`),
  ADD KEY `idx_user` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_items_order_id` (`order_id`),
  ADD KEY `idx_order_items_menu_item_id` (`menu_item_id`);

--
-- Indexes for table `order_ratings`
--
ALTER TABLE `order_ratings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_item_rating` (`order_id`,`menu_item_id`,`user_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `menu_item_id` (`menu_item_id`);

--
-- Indexes for table `riders`
--
ALTER TABLE `riders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `phone` (`phone`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `bike_number` (`bike_number`),
  ADD UNIQUE KEY `license_number` (`license_number`);

--
-- Indexes for table `rider_deliveries`
--
ALTER TABLE `rider_deliveries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_rider_id` (`rider_id`),
  ADD KEY `idx_order_id` (`order_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_email` (`email`);

--
-- Indexes for table `user_activity_log`
--
ALTER TABLE `user_activity_log`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_action` (`action`),
  ADD KEY `idx_timestamp` (`timestamp`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `customer_addresses`
--
ALTER TABLE `customer_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `deliverx_sync_logs`
--
ALTER TABLE `deliverx_sync_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `gallery`
--
ALTER TABLE `gallery`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gallery_images`
--
ALTER TABLE `gallery_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `hero_section`
--
ALTER TABLE `hero_section`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=60;

--
-- AUTO_INCREMENT for table `order_delivery_ratings`
--
ALTER TABLE `order_delivery_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `order_ratings`
--
ALTER TABLE `order_ratings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `riders`
--
ALTER TABLE `riders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `rider_deliveries`
--
ALTER TABLE `rider_deliveries`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user_activity_log`
--
ALTER TABLE `user_activity_log`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_customers` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_orders_rider` FOREIGN KEY (`rider_id`) REFERENCES `riders` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_delivery_ratings`
--
ALTER TABLE `order_delivery_ratings`
  ADD CONSTRAINT `fk_rating_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rating_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_ratings`
--
ALTER TABLE `order_ratings`
  ADD CONSTRAINT `order_ratings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_ratings_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_ratings_ibfk_3` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `rider_deliveries`
--
ALTER TABLE `rider_deliveries`
  ADD CONSTRAINT `fk_rider_deliveries_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_rider_deliveries_rider` FOREIGN KEY (`rider_id`) REFERENCES `riders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_activity_log`
--
ALTER TABLE `user_activity_log`
  ADD CONSTRAINT `user_activity_log_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
