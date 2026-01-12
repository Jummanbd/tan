-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Jan 09, 2026 at 11:44 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `test_restaurantsix_menu`
--

-- --------------------------------------------------------

--
-- Table structure for table `admin_users`
--

CREATE TABLE `admin_users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('super_admin','admin','manager','staff','support') DEFAULT 'staff',
  `is_active` tinyint(1) DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admin_users`
--

INSERT INTO `admin_users` (`id`, `username`, `email`, `password_hash`, `full_name`, `role`, `is_active`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'admin', 'admin@restaurantsix.com', '$argon2id$v=19$m=131072,t=4,p=3$MkFNTzRIVkdnaXd5VENnTA$1ogb5dtb6mq1LbZ5jil5wT49SOfg9rH4KIl/VDyCiTI', 'Super Administrator', 'super_admin', 1, '2026-01-09 18:03:12', '2026-01-07 23:24:59', '2026-01-09 10:03:12'),
(2, 'manager', 'manager@restaurantsix.com', '$argon2id$v=19$m=131072,t=4,p=3$TU5jeVBWOFBveVZpVGpTUQ$LQ7xyv9h0iB6xx0K4dbkoZh4syrSOmIozA6mvbtBTVM', 'Restaurant Manager', 'manager', 1, NULL, '2026-01-07 23:24:59', '2026-01-07 23:24:59'),
(3, 'staff', 'staff@restaurantsix.com', '$argon2id$v=19$m=131072,t=4,p=3$cHpaRmxLVTVkRlplRFVTbw$ghYgtFyq6wtyghhKkWiNkNYz/2jo5+TqExopW+IRPlQ', 'Restaurant Staff', 'staff', 1, NULL, '2026-01-07 23:24:59', '2026-01-07 23:25:33'),
(4, 'superadmin', 'admin@restaurant.com', '$argon2id$v=19$m=131072,t=4,p=3$Wkhab1R6Z3Y4LjRwcmgvWQ$3Gx+AcXGvaC9TJfbgejg1II+UV4irm55HI/VCD+HCe0', '', '', 1, '2026-01-09 10:25:02', '2026-01-09 10:23:30', '2026-01-09 10:25:02'),
(5, 'moderator', 'mod@restaurant.com', '$argon2id$v=19$m=131072,t=4,p=3$enR2VVVyN2xxNjIvSE1ndg$CNqEPJZqb/a8/dNqzRwsxDrrWIW2xmmbn+si53H1XnY', '', '', 1, NULL, '2026-01-09 10:23:31', '2026-01-09 10:23:31');

-- --------------------------------------------------------

--
-- Table structure for table `cart_items`
--

CREATE TABLE `cart_items` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `customizations` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`customizations`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `cart_items`
--

INSERT INTO `cart_items` (`id`, `user_id`, `item_id`, `quantity`, `customizations`, `created_at`, `updated_at`) VALUES
(23, 1, 7, 1, '[]', '2026-01-09 17:11:43', '2026-01-09 17:11:43');

-- --------------------------------------------------------

--
-- Table structure for table `contact_submissions`
--

CREATE TABLE `contact_submissions` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_resolved` tinyint(1) DEFAULT 0,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `delivery_staff`
--

CREATE TABLE `delivery_staff` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `is_available` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `zone_id` int(11) DEFAULT NULL,
  `assigned_orders_today` int(11) DEFAULT 0,
  `completed_orders_today` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delivery_staff`
--

INSERT INTO `delivery_staff` (`id`, `name`, `phone`, `email`, `is_available`, `created_at`, `updated_at`, `zone_id`, `assigned_orders_today`, `completed_orders_today`) VALUES
(1, 'Raj Kumar', '9876543210', 'raj@restaurant.com', 1, '2026-01-07 23:34:21', '2026-01-08 00:29:02', NULL, 0, 0),
(2, 'Amit Singh', '9876543211', 'amit@restaurant.com', 1, '2026-01-07 23:34:21', '2026-01-07 23:34:21', NULL, 0, 0),
(3, 'Vikram Patel', '9876543212', 'vikram@restaurant.com', 1, '2026-01-07 23:34:21', '2026-01-07 23:34:21', NULL, 0, 0),
(4, 'Sanjay Gupta', '9876543213', 'sanjay@restaurant.com', 1, '2026-01-07 23:34:21', '2026-01-07 23:34:21', NULL, 0, 0),
(5, 'John Doe', '555-0101', 'john@delivery.com', 1, '2026-01-09 11:21:04', '2026-01-09 11:21:04', NULL, 0, 0),
(6, 'Jane Smith', '555-0102', 'jane@delivery.com', 1, '2026-01-09 11:21:04', '2026-01-09 11:21:04', NULL, 0, 0),
(7, 'Mike Johnson', '555-0103', 'mike@delivery.com', 1, '2026-01-09 11:21:04', '2026-01-09 11:21:04', NULL, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `delivery_tracking`
--

CREATE TABLE `delivery_tracking` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `delivery_staff_id` int(11) NOT NULL,
  `status` enum('assigned','accepted','picked_up','on_way','arrived','completed','failed') DEFAULT 'assigned',
  `location_lat` decimal(10,8) DEFAULT NULL,
  `location_lng` decimal(10,8) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `delivery_tracking`
--

INSERT INTO `delivery_tracking` (`id`, `order_id`, `delivery_staff_id`, `status`, `location_lat`, `location_lng`, `notes`, `timestamp`) VALUES
(1, 2, 1, 'on_way', NULL, NULL, 'Status updated to out_for_delivery', '2026-01-08 00:30:55'),
(2, 2, 1, 'completed', NULL, NULL, 'Status updated to completed', '2026-01-08 00:31:16'),
(3, 2, 1, 'completed', NULL, NULL, 'Status updated to completed', '2026-01-08 00:40:53'),
(4, 1, 1, 'accepted', NULL, NULL, 'Order accepted by delivery staff', '2026-01-08 00:46:35'),
(5, 1, 1, 'on_way', 19.07600000, 72.87770000, NULL, '2026-01-08 00:46:59'),
(6, 1, 1, 'picked_up', NULL, NULL, 'Order picked up from restaurant', '2026-01-08 00:48:13'),
(7, 1, 1, 'completed', NULL, NULL, 'Status updated to completed', '2026-01-08 00:55:22'),
(8, 1, 1, 'completed', NULL, NULL, 'Status updated to completed', '2026-01-08 00:59:55'),
(9, 1, 1, 'completed', NULL, NULL, 'Status updated to completed', '2026-01-08 01:23:27');

-- --------------------------------------------------------

--
-- Table structure for table `delivery_zones`
--

CREATE TABLE `delivery_zones` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `delivery_charge` decimal(10,2) DEFAULT 0.00,
  `estimated_time` int(11) DEFAULT 30,
  `area_coverage` text DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `gallery`
--

CREATE TABLE `gallery` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(500) NOT NULL,
  `gallery_type` enum('food','restaurant','event','promotion') DEFAULT 'food',
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp(),
  `success` tinyint(1) DEFAULT 0,
  `user_agent` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `menu_categories`
--

CREATE TABLE `menu_categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `parent_id` int(11) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_categories`
--

INSERT INTO `menu_categories` (`id`, `name`, `description`, `image_url`, `parent_id`, `sort_order`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Starters', 'Begin your meal with our delicious appetizers', NULL, 3, 1, 1, '2026-01-07 21:06:45', '2026-01-07 23:59:47'),
(2, 'Main Course', 'Hearty and satisfying main dishes', NULL, 4, 2, 1, '2026-01-07 21:06:45', '2026-01-08 00:00:01'),
(3, 'Drinks', 'Refreshing beverages and drinks', NULL, NULL, 3, 1, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(4, 'Desserts', 'Sweet endings to your perfect meal', NULL, NULL, 4, 1, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(5, 'Vegetarian', 'Meat-free appetizers', NULL, 1, 1, 1, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(6, 'Non-Vegetarian', 'Meat-based appetizers', NULL, 1, 2, 1, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(7, 'Indian', 'Traditional Indian main dishes', NULL, 2, 1, 1, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(8, 'Chinese', 'Chinese cuisine specialties', NULL, 2, 2, 1, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(9, 'Continental', 'Western-style main courses', NULL, 2, 3, 1, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(10, 'Soft Drinks', 'Non-alcoholic beverages', NULL, 3, 1, 1, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(11, 'Hot Beverages', 'Coffee, tea, and hot drinks', NULL, 3, 2, 1, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(12, 'Cakes', 'Various cake varieties', NULL, 4, 1, 1, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(13, 'Ice Creams', 'Frozen desserts', NULL, 4, 2, 1, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(16, 'tanvir ', '', NULL, NULL, 0, 1, '2026-01-09 17:01:37', '2026-01-09 17:01:37'),
(17, 'jumman', '', NULL, 16, 0, 1, '2026-01-09 17:01:53', '2026-01-09 17:01:53');

-- --------------------------------------------------------

--
-- Table structure for table `menu_items`
--

CREATE TABLE `menu_items` (
  `id` int(11) NOT NULL,
  `category_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `original_price` decimal(10,2) DEFAULT NULL,
  `image_url` varchar(500) DEFAULT NULL,
  `food_type` enum('veg','non-veg','vegan') NOT NULL,
  `is_available` tinyint(1) DEFAULT 1,
  `is_featured` tinyint(1) DEFAULT 0,
  `allergens` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`allergens`)),
  `nutritional_info` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`nutritional_info`)),
  `preparation_time` int(11) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `menu_items`
--

INSERT INTO `menu_items` (`id`, `category_id`, `name`, `description`, `price`, `original_price`, `image_url`, `food_type`, `is_available`, `is_featured`, `allergens`, `nutritional_info`, `preparation_time`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 1, 'Spring Rolls', 'Crispy vegetable spring rolls with sweet chili sauce', 6.99, NULL, NULL, 'veg', 1, 1, NULL, NULL, NULL, 0, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(2, 1, 'Chicken Wings', 'Spicy chicken wings with blue cheese dip', 8.99, NULL, NULL, 'non-veg', 1, 0, NULL, NULL, NULL, 0, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(3, 2, 'Grilled Salmon', 'Fresh Atlantic salmon with herbs and lemon', 18.99, NULL, NULL, 'non-veg', 1, 1, NULL, NULL, NULL, 0, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(4, 2, 'Vegetable Pasta', 'Creamy pasta with seasonal vegetables', 14.99, NULL, NULL, 'veg', 1, 0, NULL, NULL, NULL, 0, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(5, 3, 'Fresh Lime Soda', 'Refreshing lime soda with mint', 3.99, NULL, NULL, 'veg', 1, 0, NULL, NULL, NULL, 0, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(6, 3, 'Mango Shake', 'Thick and creamy mango milkshake', 5.99, NULL, NULL, 'veg', 1, 1, NULL, NULL, NULL, 0, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(7, 4, 'Chocolate Cake', 'Rich chocolate cake with vanilla frosting', 6.99, NULL, NULL, 'veg', 1, 1, NULL, NULL, NULL, 0, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(8, 4, 'Ice Cream Sundae', 'Vanilla ice cream with chocolate sauce and nuts', 4.99, NULL, NULL, 'veg', 1, 0, NULL, NULL, NULL, 0, '2026-01-07 21:06:45', '2026-01-07 21:06:45'),
(12, 12, 'NDHHCDHH', 'Printers in the 1500s scrambled the words from Cicero\'s \"De Finibus Bonorum et Malorum\'\' after mixing the words in each sentence. The familiar \"lorem ipsum dolor sit amet\" text emerged when 16th-century printers adapted Cicero\'s original work, beginning with the phrase \"dolor sit amet consectetur.\"\r\n\r\nThey abbreviated \"dolorem\" (meaning \"pain\") to \"lorem,\" which carries no meaning in Latin. \"Ipsum\" translates to \"itself,\" and the text frequently includes phrases such as \"consectetur adipiscing elit\" and \"ut labore et dolore.\" These Latin fragments, derived from Cicero\'s philosophical treatise, were rearranged to create the standard dummy text that has become a fundamental tool in design and typography across generations.\r\n\r\nThe short answer is that lorem ipsum text doesn\'t actually \"say\" anything meaningful. It\'s deliberately scrambled Latin that doesn\'t form coherent sentences. While it comes from Cicero\'s \"De Finibus Bonorum et Malorum,\" the text has been modified so extensively that it\'s nonsensical.\r\n\r\nWhy scrambled text? That\'s exactly the point. By using text that\'s unreadable but maintains the general pattern of regular writing — including normal word length, spacing, and punctuation — designers can focus on the visual elements of a layout without the actual content getting in the way. The pseudo-Latin appearance gives it a natural feel while ensuring it won\'t distract from the design itself.', 10.00, 0.00, '', 'non-veg', 1, 0, NULL, NULL, 30, 0, '2026-01-09 16:59:28', '2026-01-09 16:59:28');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `notification_type` enum('order','offer','system','promotion') DEFAULT 'system',
  `is_read` tinyint(1) DEFAULT 0,
  `action_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `offers`
--

CREATE TABLE `offers` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `discount_type` enum('percentage','fixed') NOT NULL,
  `discount_value` decimal(10,2) NOT NULL,
  `min_order_amount` decimal(10,2) DEFAULT NULL,
  `max_discount_amount` decimal(10,2) DEFAULT NULL,
  `applicable_items` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`applicable_items`)),
  `start_date` timestamp NULL DEFAULT NULL,
  `end_date` timestamp NULL DEFAULT NULL,
  `usage_limit` int(11) DEFAULT NULL,
  `usage_count` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `image_url` varchar(500) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_number` varchar(50) NOT NULL,
  `user_id` int(11) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `discount_amount` decimal(10,2) DEFAULT 0.00,
  `delivery_fee` decimal(10,2) DEFAULT 0.00,
  `tax_amount` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL,
  `order_status` enum('pending','confirmed','preparing','ready','out_for_delivery','delivered','cancelled') DEFAULT 'pending',
  `payment_status` enum('pending','paid','failed','refunded') DEFAULT 'pending',
  `payment_method` enum('cod','online','card_on_delivery') NOT NULL,
  `delivery_address_id` int(11) NOT NULL,
  `estimated_delivery_time` timestamp NULL DEFAULT NULL,
  `actual_delivery_time` timestamp NULL DEFAULT NULL,
  `special_instructions` text DEFAULT NULL,
  `delivery_partner_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `delivery_staff_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_number`, `user_id`, `subtotal`, `discount_amount`, `delivery_fee`, `tax_amount`, `total_amount`, `order_status`, `payment_status`, `payment_method`, `delivery_address_id`, `estimated_delivery_time`, `actual_delivery_time`, `special_instructions`, `delivery_partner_id`, `created_at`, `updated_at`, `delivery_staff_id`) VALUES
(14, 'ORD202601C3DD', 1, 5.99, 0.00, 2.99, 0.48, 9.46, 'cancelled', 'pending', 'cod', 1, NULL, NULL, '', NULL, '2026-01-09 13:13:04', '2026-01-09 16:16:00', NULL),
(15, 'ORD2026B4E0E2', 1, 15.96, 0.00, 2.99, 1.28, 20.23, 'out_for_delivery', 'pending', 'card_on_delivery', 1, NULL, NULL, '', 1, '2026-01-09 16:45:15', '2026-01-09 16:49:44', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `customizations` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`customizations`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `item_id`, `quantity`, `unit_price`, `total_price`, `customizations`, `created_at`) VALUES
(13, 14, 6, 1, 5.99, 5.99, '[]', '2026-01-09 13:13:04'),
(14, 15, 5, 4, 3.99, 15.96, '[]', '2026-01-09 16:45:15');

-- --------------------------------------------------------

--
-- Table structure for table `order_status_history`
--

CREATE TABLE `order_status_history` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `old_status` varchar(20) DEFAULT NULL,
  `new_status` varchar(20) NOT NULL,
  `notes` text DEFAULT NULL,
  `changed_by_admin_id` int(11) DEFAULT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_tracking`
--

CREATE TABLE `order_tracking` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `status` varchar(50) NOT NULL,
  `timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
  `location_lat` decimal(10,8) DEFAULT NULL,
  `location_lng` decimal(11,8) DEFAULT NULL,
  `notes` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_tracking`
--

INSERT INTO `order_tracking` (`id`, `order_id`, `status`, `timestamp`, `location_lat`, `location_lng`, `notes`) VALUES
(13, 14, 'pending', '2026-01-09 13:13:04', NULL, NULL, 'Order received'),
(14, 15, 'pending', '2026-01-09 16:45:15', NULL, NULL, 'Order received');

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token` varchar(255) NOT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `is_used` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_transactions`
--

CREATE TABLE `payment_transactions` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `payment_method` varchar(20) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `gateway_response` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `item_id` int(11) DEFAULT NULL,
  `rating` int(11) NOT NULL CHECK (`rating` >= 1 and `rating` <= 5),
  `comment` text DEFAULT NULL,
  `is_approved` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `email_verified` tinyint(1) DEFAULT 0,
  `phone_verified` tinyint(1) DEFAULT 0,
  `account_status` enum('active','inactive','suspended') DEFAULT 'active',
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `phone`, `password_hash`, `email_verified`, `phone_verified`, `account_status`, `last_login`, `created_at`, `updated_at`) VALUES
(1, 'Jumman Ahmed', 'jummanbd@gmail.com', '01744998866', '$2y$10$bb83Oc4VKOo8dQdYgYqxnOsiGE.e39A58WId8LrmCHfQ2wcpkCCg2', 0, 0, 'active', '2026-01-09 20:20:46', '2026-01-07 21:10:18', '2026-01-09 20:20:46'),
(2, 'Tanvir', 'tanvierbd@gmail.com', '01744889870', '$2y$10$LRJfZW816L81Vj/9p/n1a.YLKT717xuFZ2X/RQ3c8iD6KYcV5/84.', 0, 0, 'active', NULL, '2026-01-07 23:09:21', '2026-01-07 23:09:21'),
(3, 'Tanvir', 'tanbd@gmail.com', '01744889875', '$2y$10$zIzgKxHkFNOtubXsqBU8o.xl.erS/sf6hVA2xHnjBNMoIZDtHIFV.', 0, 0, 'active', '2026-01-07 23:12:14', '2026-01-07 23:11:57', '2026-01-07 23:12:14'),
(4, 'Salman', 'salmanbd@gmail.com', '01744889699', '$2y$10$4J9PD5DK5CrNRX5MmTt4BOhS/5fqzh3SMkdSJzM9EW2niP/XLMSdO', 0, 0, 'active', '2026-01-08 00:52:44', '2026-01-08 00:52:34', '2026-01-08 00:52:44');

-- --------------------------------------------------------

--
-- Table structure for table `user_addresses`
--

CREATE TABLE `user_addresses` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `address_type` enum('home','office','other') DEFAULT 'home',
  `address_line1` varchar(255) NOT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `state` varchar(100) NOT NULL,
  `postal_code` varchar(20) NOT NULL,
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL,
  `delivery_instructions` text DEFAULT NULL,
  `is_default` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_addresses`
--

INSERT INTO `user_addresses` (`id`, `user_id`, `address_type`, `address_line1`, `address_line2`, `city`, `state`, `postal_code`, `latitude`, `longitude`, `delivery_instructions`, `is_default`, `created_at`, `updated_at`) VALUES
(1, 1, 'home', 'Jagannathpur', 'Jagannathpur', 'sylhet', 'sylhet', '3060', 24.89493000, 91.86870000, 'go fast', 1, '2026-01-07 22:26:25', '2026-01-08 01:13:24'),
(2, 3, 'home', 'Jagannathpur', 'Jagannathpur', 'sylhet', 'sylhet', '3060', NULL, NULL, 'go fast', 1, '2026-01-07 23:14:01', '2026-01-07 23:14:01'),
(3, 4, 'office', 'Sylhet', 'Sylhet', 'sylhet', 'sylhet', '3060', NULL, NULL, 'come fast', 1, '2026-01-08 00:53:53', '2026-01-08 00:53:53');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admin_users`
--
ALTER TABLE `admin_users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_username` (`username`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_role` (`role`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_item` (`item_id`);

--
-- Indexes for table `contact_submissions`
--
ALTER TABLE `contact_submissions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_resolved` (`is_resolved`);

--
-- Indexes for table `delivery_staff`
--
ALTER TABLE `delivery_staff`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `phone` (`phone`),
  ADD KEY `idx_phone` (`phone`),
  ADD KEY `idx_available` (`is_available`),
  ADD KEY `zone_id` (`zone_id`);

--
-- Indexes for table `delivery_tracking`
--
ALTER TABLE `delivery_tracking`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order` (`order_id`),
  ADD KEY `idx_staff` (`delivery_staff_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_timestamp` (`timestamp`);

--
-- Indexes for table `delivery_zones`
--
ALTER TABLE `delivery_zones`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_active` (`is_active`);

--
-- Indexes for table `gallery`
--
ALTER TABLE `gallery`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_type` (`gallery_type`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_sort` (`sort_order`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_ip` (`ip_address`),
  ADD KEY `idx_time` (`attempt_time`);

--
-- Indexes for table `menu_categories`
--
ALTER TABLE `menu_categories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_sort` (`sort_order`),
  ADD KEY `idx_parent` (`parent_id`);

--
-- Indexes for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_category` (`category_id`),
  ADD KEY `idx_available` (`is_available`),
  ADD KEY `idx_featured` (`is_featured`),
  ADD KEY `idx_food_type` (`food_type`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_read` (`is_read`),
  ADD KEY `idx_type` (`notification_type`);

--
-- Indexes for table `offers`
--
ALTER TABLE `offers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_active` (`is_active`),
  ADD KEY `idx_dates` (`start_date`,`end_date`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_number` (`order_number`),
  ADD KEY `delivery_address_id` (`delivery_address_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_status` (`order_status`),
  ADD KEY `idx_payment_status` (`payment_status`),
  ADD KEY `idx_created` (`created_at`),
  ADD KEY `idx_order_number` (`order_number`),
  ADD KEY `idx_delivery_staff_id` (`delivery_staff_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order` (`order_id`),
  ADD KEY `idx_item` (`item_id`);

--
-- Indexes for table `order_status_history`
--
ALTER TABLE `order_status_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order` (`order_id`),
  ADD KEY `idx_admin` (`changed_by_admin_id`);

--
-- Indexes for table `order_tracking`
--
ALTER TABLE `order_tracking`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order` (`order_id`),
  ADD KEY `idx_timestamp` (`timestamp`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `token` (`token`),
  ADD KEY `idx_token` (`token`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_expires` (`expires_at`);

--
-- Indexes for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order` (`order_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_transaction` (`transaction_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order` (`order_id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_item` (`item_id`),
  ADD KEY `idx_approved` (`is_approved`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `phone` (`phone`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_phone` (`phone`),
  ADD KEY `idx_status` (`account_status`);

--
-- Indexes for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user` (`user_id`),
  ADD KEY `idx_default` (`is_default`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admin_users`
--
ALTER TABLE `admin_users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `contact_submissions`
--
ALTER TABLE `contact_submissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `delivery_staff`
--
ALTER TABLE `delivery_staff`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `delivery_tracking`
--
ALTER TABLE `delivery_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `delivery_zones`
--
ALTER TABLE `delivery_zones`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `gallery`
--
ALTER TABLE `gallery`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `menu_categories`
--
ALTER TABLE `menu_categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `menu_items`
--
ALTER TABLE `menu_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `offers`
--
ALTER TABLE `offers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `order_status_history`
--
ALTER TABLE `order_status_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_tracking`
--
ALTER TABLE `order_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `user_addresses`
--
ALTER TABLE `user_addresses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `cart_items_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `cart_items_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `delivery_staff`
--
ALTER TABLE `delivery_staff`
  ADD CONSTRAINT `delivery_staff_ibfk_1` FOREIGN KEY (`zone_id`) REFERENCES `delivery_zones` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `menu_categories`
--
ALTER TABLE `menu_categories`
  ADD CONSTRAINT `menu_categories_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `menu_categories` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `menu_items`
--
ALTER TABLE `menu_items`
  ADD CONSTRAINT `menu_items_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `menu_categories` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`delivery_address_id`) REFERENCES `user_addresses` (`id`);

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `menu_items` (`id`);

--
-- Constraints for table `order_status_history`
--
ALTER TABLE `order_status_history`
  ADD CONSTRAINT `order_status_history_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_status_history_ibfk_2` FOREIGN KEY (`changed_by_admin_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_tracking`
--
ALTER TABLE `order_tracking`
  ADD CONSTRAINT `order_tracking_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD CONSTRAINT `password_reset_tokens_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payment_transactions`
--
ALTER TABLE `payment_transactions`
  ADD CONSTRAINT `payment_transactions_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`item_id`) REFERENCES `menu_items` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `user_addresses`
--
ALTER TABLE `user_addresses`
  ADD CONSTRAINT `user_addresses_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
