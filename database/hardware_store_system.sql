-- Multi-Shop Hardware Store Management System SQL Dump
-- Consolidated Schema with Complete Mock Data (Silva, City, Lakmahal)
-- Updated with comprehensive data and fixed schema issues.

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- --------------------------------------------------------
-- Table structure for table `shops`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `shops`;
CREATE TABLE `shops` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `owner_name` varchar(100) DEFAULT NULL,
  `shop_code` varchar(20) NOT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `owner_id` int(11) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `shop_code` (`shop_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `shops` (`id`, `name`, `owner_name`, `shop_code`, `address`, `phone`, `email`, `owner_id`, `status`) VALUES
(3, 'Silva Hardware - Main Branch', 'Mr. Kamal Silva', 'SILVA001', '123 King Street, Matale 01, Sri Lanka', '+94 11 2345678', 'main@silvahardware.com', NULL, 'active'),
(4, 'City Hardware Store', 'Mr. Nimal Perera', 'CITY002', '456 Main Road, Dharmapala Mawatha, Matale 04', '+94 11 8765432', 'info@cityhardware.com', NULL, 'active'),
(5, 'Lakmahal Hardware', 'Mr. Sunil jayasingha', 'LAKMAHAL003', '789 Kandy Road, Matale, Sri Lanka', '+94 81 2234567', 'sales@lakmahalhardware.com', NULL, 'active');

-- --------------------------------------------------------
-- Table structure for table `users`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `role` enum('admin','owner','staff','customer','supplier') NOT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `is_approved` tinyint(1) DEFAULT 0,
  `profile_image` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` timestamp NULL DEFAULT NULL,
  `status` enum('active','inactive','suspended') DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`),
  KEY `shop_id` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Default password for all mock users is 'password123'
INSERT INTO `users` (`id`, `username`, `password`, `full_name`, `email`, `phone`, `role`, `shop_id`, `is_approved`, `status`, `created_at`) VALUES
(1, 'admin', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'System Administrator', 'admin@hardwarestore.com', '0712345678', 'admin', NULL, 1, 'active', '2026-04-30 09:29:49'),
(2, 'owner', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'John Silva', 'owner@hardwarestore.com', '0723456789', 'owner', NULL, 1, 'active', '2026-04-30 09:29:49'),
(3, 'cashier1', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Mary Perera', 'mary@hardwarestore.com', '0734567890', 'staff', NULL, 1, 'active', '2026-04-30 09:29:49'),
(4, 'cashier2', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Nuwan Kumara', 'nuwan@hardwarestore.com', '0734567891', 'staff', NULL, 1, 'active', '2026-04-30 09:29:49'),
(5, 'customer1', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Kamal Rathnayake', 'kamal@gmail.com', '0745678901', 'customer', NULL, 1, 'active', '2026-04-30 09:29:49'),
(6, 'customer2', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Saman Perera', 'saman@gmail.com', '0745678902', 'customer', NULL, 1, 'active', '2026-04-30 09:29:49'),
(7, 'supplier1', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Ceylon Tools Pvt Ltd', 'info@ceylontools.com', '0756789012', 'supplier', NULL, 1, 'active', '2026-04-30 09:29:49'),
(8, 'Bihani', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Bihani Jayathilaka', 'manodyajayathilaka4@gmail.com', '0741220681', 'customer', NULL, 1, 'active', '2026-04-30 15:38:46'),
(13, 'owner1', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Kamal Silva', 'kamal@silvahardware.com', '0723456789', 'owner', NULL, 1, 'active', '2026-04-30 17:31:38'),
(14, 'owner2', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Nimal Perera', 'nimal@cityhardware.com', '0734567890', 'owner', NULL, 1, 'active', '2026-04-30 17:31:38'),
(15, 'staff1', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Mary Perera', 'mary@silvahardware.com', '0745678901', 'staff', NULL, 1, 'active', '2026-04-30 17:31:38'),
(16, 'staff2', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Saman Kumara', 'saman@cityhardware.com', '0756789012', 'staff', NULL, 1, 'active', '2026-04-30 17:31:38'),
(19, 'superadmin', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Super Administrator', 'superadmin@hardware.com', '0712345678', 'admin', NULL, 1, 'active', '2026-04-30 17:53:20'),
(23, 'lakmahal_owner', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Sunil Jayasinghe', 'owner@lakmahalhardware.com', '0778901234', 'owner', 5, 1, 'active', '2026-04-30 17:56:02'),
(24, 'lakmahal_staff1', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Chathurika Silva', 'chathu@lakmahalhardware.com', '0789012345', 'staff', 5, 1, 'active', '2026-04-30 17:56:02'),
(26, 'sandeepani', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'sandeepani Nethma', 'sandee@gmail.com', '0716167737', 'owner', NULL, 0, 'active', '2026-04-30 20:02:05'),
(27, 'silva_owner', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Kamal Silva', 'owner@silvahardware.com', '0712345678', 'owner', 3, 1, 'active', '2026-05-01 04:56:25'),
(28, 'city_owner', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Nimal Perera', 'owner@cityhardware.com', '0723456789', 'owner', 4, 1, 'active', '2026-05-01 04:57:25'),
(33, 'silva_staff2', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Nuwan Kumara', 'nuwan@silvahardware.com', '0756789012', 'staff', 3, 1, 'active', '2026-05-01 05:00:26'),
(35, 'city_staff2', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Amali Perera', 'amali@cityhardware.com', '0778901234', 'staff', 4, 1, 'active', '2026-05-01 05:00:46'),
(38, 'srinath', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'srinath manuwarna', 'sripubudu@gmail.com', '0741220681', 'owner', NULL, 0, 'active', '2026-05-01 05:46:28'),
(47, 'silva_staff1', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Mary Perera', 'mary_perera@silvahardware.com', '0712345678', 'staff', 3, 1, 'active', '2026-05-01 06:49:43'),
(49, 'city_staff1', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Saman Kumara', 'saman_kumara@cityhardware.com', '0734567890', 'staff', 4, 1, 'active', '2026-05-01 06:49:58'),
(52, 'manodya', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'Bihani Manodya', 'Bihamanodya@gmail.com', '0741220681', 'customer', NULL, 1, 'active', '2026-05-01 08:10:49'),
(53, 'sameera', '$2y$10$54kGWEYsUhBt7whaRNs.l.bZvRZ3LVTS.y3oOw2ew7GIpehmEu1TS', 'sameera sandaruwan', 'sameera@gmail.com', '0762345678', 'supplier', NULL, 0, 'active', '2026-05-01 08:39:50');

-- --------------------------------------------------------
-- Table structure for table `admins`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `admins`;
CREATE TABLE `admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `permissions` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `admins` (`id`, `user_id`, `permissions`) VALUES (1, 1, '{\"all\":true}');

-- --------------------------------------------------------
-- Table structure for table `owners`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `owners`;
CREATE TABLE `owners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `store_name` varchar(100) DEFAULT NULL,
  `business_reg_no` varchar(50) DEFAULT NULL,
  `store_address` text DEFAULT NULL,
  `phone_office` varchar(15) DEFAULT NULL,
  `tax_number` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `owners` (`id`, `user_id`, `store_name`, `business_reg_no`, `store_address`, `tax_number`) VALUES
(1, 2, 'Silva Hardware Center', 'BR/2023/12345', '123 Main Street, Colombo', 'TAX123456'),
(2, 27, 'Silva Hardware', NULL, NULL, NULL),
(3, 28, 'City Hardware', NULL, NULL, NULL),
(4, 23, 'Lakmahal Hardware', NULL, NULL, NULL);

-- --------------------------------------------------------
-- Table structure for table `shop_owners`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `shop_owners`;
CREATE TABLE `shop_owners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `permissions` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `shop_id` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `staff`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `staff`;
CREATE TABLE `staff` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `position` varchar(50) DEFAULT NULL,
  `salary` decimal(10,2) DEFAULT NULL,
  `hired_date` date DEFAULT NULL,
  `shift` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `staff` (`id`, `user_id`, `position`, `salary`, `hired_date`, `shift`) VALUES
(1, 3, 'Cashier', 45000.00, '2024-01-15', 'Morning'),
(2, 4, 'Sales Assistant', 40000.00, '2024-02-01', 'Evening'),
(3, 15, 'Silva Staff 1', NULL, '2026-04-30', NULL),
(4, 16, 'City Staff 1', NULL, '2026-04-30', NULL),
(5, 24, 'Lakmahal Staff 1', NULL, '2026-04-30', NULL),
(6, 33, 'Silva Staff 2', NULL, '2026-05-01', NULL),
(7, 35, 'City Staff 2', NULL, '2026-05-01', NULL),
(8, 47, 'Silva Staff 1 (Primary)', NULL, '2026-05-01', NULL),
(9, 49, 'City Staff 1 (Primary)', NULL, '2026-05-01', NULL);

-- --------------------------------------------------------
-- Table structure for table `customers`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `loyalty_points` int(11) DEFAULT 0,
  `total_purchases` decimal(10,2) DEFAULT 0.00,
  `last_purchase_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  KEY `shop_id` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `customers` (`id`, `user_id`, `shop_id`, `name`, `email`, `phone`, `address`, `loyalty_points`, `total_purchases`) VALUES
(1, 5, NULL, 'Kamal Rathnayake', 'kamal@gmail.com', '0745678901', NULL, 150, 25000.00),
(2, 6, NULL, 'Saman Perera', 'saman@gmail.com', '0745678902', NULL, 50, 5000.00),
(3, 52, NULL, 'Bihani Manodya', 'Bihamanodya@gmail.com', '0741220681', '35/49 sappuwatta, palapathwela, matale', 0, 2862.00),
(4, 8, NULL, 'Bihani Jayathilaka', 'manodyajayathilaka4@gmail.com', '0741220681', NULL, 0, 0.00);

-- --------------------------------------------------------
-- Table structure for table `suppliers`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `suppliers`;
CREATE TABLE `suppliers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `supplier_name` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `payment_terms` varchar(50) DEFAULT NULL,
  `bank_details` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `suppliers` (`id`, `user_id`, `supplier_name`, `address`, `contact_person`, `phone`, `email`, `payment_terms`) VALUES
(1, 7, 'Ceylon Tools Pvt Ltd', 'Industrial Zone, Gampaha', 'Mr. Nimal', '0756789012', 'info@ceylontools.com', 'Net 30'),
(3, 53, 'Sameera Sandaruwan', NULL, NULL, '0762345678', 'sameera@gmail.com', NULL);

-- --------------------------------------------------------
-- Table structure for table `categories`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `category_name` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `categories` (`id`, `category_name`, `description`, `status`) VALUES
(1, 'Tools', 'Hand tools, power tools, and tool accessories', 'active'),
(2, 'Electrical', 'Electrical wires, switches, bulbs and electrical items', 'active'),
(3, 'Paints', 'Paint, brushes, rollers and painting accessories', 'active'),
(4, 'Plumbing', 'Pipes, fittings, valves and plumbing materials', 'active'),
(5, 'Hardware', 'Nuts, bolts, screws, nails and hardware items', 'active'),
(6, 'Safety', 'Safety equipment, gloves, helmets and protective gear', 'active'),
(7, 'Building Materials', 'Cement, bricks, sand and construction materials', 'active');

-- --------------------------------------------------------
-- Table structure for table `products`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shop_id` int(11) DEFAULT NULL,
  `product_name` varchar(100) NOT NULL,
  `sku` varchar(50) DEFAULT NULL,
  `barcode` varchar(50) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `buying_price` decimal(10,2) NOT NULL,
  `selling_price` decimal(10,2) NOT NULL,
  `stock_quantity` int(11) DEFAULT 0,
  `reorder_level` int(11) DEFAULT 10,
  `supplier_id` int(11) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `sku` (`sku`),
  KEY `category_id` (`category_id`),
  KEY `supplier_id` (`supplier_id`),
  KEY `shop_id` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `products` (`id`, `shop_id`, `product_name`, `sku`, `barcode`, `category_id`, `buying_price`, `selling_price`, `stock_quantity`, `reorder_level`, `supplier_id`, `description`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 3, 'Hammer - 16oz', 'TOOL001', NULL, 1, 450.00, 650.00, 99, 20, 1, NULL, NULL, 'active', '2026-04-30 09:29:49', '2026-04-30 18:04:56'),
(2, 3, 'Screwdriver Set (6pcs)', 'TOOL002', NULL, 1, 850.00, 1250.00, 50, 10, 1, NULL, NULL, 'active', '2026-04-30 09:29:49', '2026-04-30 18:04:56'),
(3, 3, 'Electrical Wire - 100m', 'ELEC001', NULL, 2, 1200.00, 1800.00, 30, 10, 1, NULL, NULL, 'active', '2026-04-30 09:29:49', '2026-05-01 18:38:11'),
(4, 3, 'LED Bulb - 9W', 'ELEC002', NULL, 2, 180.00, 350.00, 200, 30, 1, NULL, NULL, 'active', '2026-04-30 09:29:49', '2026-05-01 18:38:11'),
(5, 3, 'Cement - 50kg', 'BLD001', NULL, 7, 850.00, 1200.00, 500, 100, 1, NULL, NULL, 'active', '2026-04-30 09:29:49', '2026-05-01 18:38:11'),
(6, 3, 'Paint Brush - 2 inch', 'PAINT001', NULL, 3, 120.00, 250.00, 150, 25, 1, NULL, NULL, 'active', '2026-04-30 09:29:49', '2026-05-01 18:38:11'),
(7, 3, 'Safety Helmet', 'SAF001', NULL, 6, 550.00, 850.00, 75, 15, 1, NULL, NULL, 'active', '2026-04-30 09:29:49', '2026-05-01 18:38:11'),
(8, 3, 'PVC Pipe - 1/2 inch', 'PLU001', NULL, 4, 180.00, 320.00, 300, 50, 1, NULL, NULL, 'active', '2026-04-30 09:29:49', '2026-05-01 18:38:11'),
(13, 4, 'Hammer - 20oz', 'CITY-TOOL-001', NULL, 1, 550.00, 750.00, 80, 15, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(14, 4, 'Power Drill 500W', 'CITY-TOOL-002', NULL, 1, 2500.00, 3500.00, 30, 5, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(15, 4, 'LED Bulb - 12W', 'CITY-ELEC-001', NULL, 2, 250.00, 450.00, 150, 25, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(16, 4, 'Electrical Wire - 50m', 'CITY-ELEC-002', NULL, 2, 650.00, 950.00, 100, 20, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(17, 4, 'Paint Roller Set', 'CITY-PAINT-001', NULL, 3, 400.00, 650.00, 59, 10, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(18, 4, 'Safety Gloves', 'CITY-SAFE-001', NULL, 6, 250.00, 450.00, 200, 30, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(19, 4, 'PVC Pipe - 1 inch', 'CITY-PLU-001', NULL, 4, 350.00, 550.00, 150, 25, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(20, 4, 'Cement - 25kg', 'CITY-BLD-001', NULL, 7, 450.00, 650.00, 298, 50, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-02 16:26:42'),
(21, 5, 'Heavy Duty Hammer', 'LAKMA-TOOL-001', NULL, 1, 650.00, 850.00, 60, 10, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(22, 5, 'Screwdriver Set (12pcs)', 'LAKMA-TOOL-002', NULL, 1, 1200.00, 1800.00, 39, 8, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-02 10:38:02'),
(23, 5, 'LED Bulb - 15W', 'LAKMA-ELEC-001', NULL, 2, 350.00, 550.00, 120, 20, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(24, 5, 'Copper Wire - 100m', 'LAKMA-ELEC-002', NULL, 2, 1800.00, 2500.00, 48, 10, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-02 10:38:02'),
(25, 5, 'Paint Brush Set (5pcs)', 'LAKMA-PAINT-001', NULL, 3, 500.00, 750.00, 80, 15, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(26, 5, 'Safety Helmet Deluxe', 'LAKMA-SAFE-001', NULL, 6, 750.00, 1100.00, 45, 10, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(27, 5, 'PVC Pipe - 2 inch', 'LAKMA-PLU-001', NULL, 4, 550.00, 850.00, 100, 20, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(28, 5, 'Cement - 50kg Premium', 'LAKMA-BLD-001', NULL, 7, 950.00, 1350.00, 198, 40, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-02 10:38:02'),
(29, 5, 'Angle Grinder', 'LAKMA-TOOL-003', NULL, 1, 3500.00, 4500.00, 18, 5, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-02 10:26:39'),
(30, 5, 'Water Pump', 'LAKMA-PLU-002', NULL, 4, 5500.00, 7500.00, 15, 3, 1, NULL, NULL, 'active', '2026-04-30 18:06:08', '2026-05-01 18:38:11'),
(31, 3, 'Hammer - 16oz', 'SILVA-TOOL-001', NULL, 1, 450.00, 650.00, 100, 20, 1, NULL, NULL, 'active', '2026-05-01 05:01:57', '2026-05-01 18:38:11'),
(32, 3, 'Screwdriver Set (6pcs)', 'SILVA-TOOL-002', NULL, 1, 850.00, 1250.00, 50, 10, 1, NULL, NULL, 'active', '2026-05-01 05:01:57', '2026-05-01 18:38:11'),
(33, 3, 'LED Bulb - 9W', 'SILVA-ELEC-001', NULL, 2, 180.00, 350.00, 200, 30, 1, NULL, NULL, 'active', '2026-05-01 05:01:57', '2026-05-01 18:38:11'),
(34, 3, 'Cement - 50kg', 'SILVA-BLD-001', NULL, 7, 850.00, 1200.00, 499, 100, 1, NULL, NULL, 'active', '2026-05-01 05:01:57', '2026-05-01 18:38:11'),
(35, 3, 'Paint Brush - 2 inch', 'SILVA-PAINT-001', NULL, 3, 120.00, 250.00, 150, 25, 1, NULL, NULL, 'active', '2026-05-01 05:01:57', '2026-05-01 18:38:11'),
(44, 3, 'Hammer 16oz', 'SUP-TOOL-001', NULL, 1, 450.00, 750.00, 100, 10, 1, NULL, NULL, 'active', '2026-05-01 09:14:59', '2026-05-01 09:14:59'),
(45, 3, 'LED Bulb 9W', 'SUP-ELEC-001', NULL, 2, 180.00, 350.00, 200, 10, 1, NULL, NULL, 'active', '2026-05-01 09:14:59', '2026-05-01 09:14:59'),
(46, 4, 'Power Drill', 'SUP-TOOL-002', NULL, 1, 2500.00, 3500.00, 50, 10, 1, NULL, NULL, 'active', '2026-05-01 09:14:59', '2026-05-01 09:14:59'),
(47, 5, 'Safety Helmet', 'SUP-SAFE-001', NULL, 6, 550.00, 850.00, 74, 10, 1, NULL, NULL, 'active', '2026-05-01 09:14:59', '2026-05-02 10:38:02'),
(48, 3, 'Cement 50kg SH', 'SH-CMT-001', NULL, 7, 800.00, 1250.00, 150, 50, 1, 'Portland cement', NULL, 'active', '2026-05-01 18:19:43', '2026-05-01 18:19:43'),
(49, 3, 'Steel Rod', 'SH-STL-001', NULL, 5, 450.00, 850.00, 80, 30, 1, 'Construction steel', NULL, 'active', '2026-05-01 18:19:43', '2026-05-01 18:19:43'),
(50, 4, 'Wall Paint 5L', 'CITY-PNT-001', NULL, 3, 1200.00, 2500.00, 50, 10, 1, 'Emulsion paint', NULL, 'active', '2026-05-01 18:19:43', '2026-05-01 18:19:43'),
(51, 4, 'PVC Pipe', 'CITY-PVC-001', NULL, 4, 150.00, 350.00, 400, 100, 1, 'Water pipe', NULL, 'active', '2026-05-01 18:19:43', '2026-05-01 18:19:43'),
(52, 5, 'Paint Brush 2 inch L', 'LAKMA-PNT-001', NULL, 3, 80.00, 180.00, 150, 30, 1, 'Paint brush', NULL, 'active', '2026-05-01 18:19:43', '2026-05-01 18:19:43'),
(53, 5, 'Steel Nails', 'LAKMA-NAIL-001', NULL, 5, 150.00, 280.00, 499, 100, 1, 'Galvanized nails', NULL, 'active', '2026-05-01 18:19:43', '2026-05-02 10:38:02');

-- --------------------------------------------------------
-- Table structure for table `cart`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `cart`;
CREATE TABLE `cart` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT 1,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `orders`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_number` varchar(50) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `order_date` date DEFAULT NULL,
  `expected_delivery` date DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','accepted','rejected','reserved','out_of_stock','shipped','delivered','received','cancelled') DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_number` (`order_number`),
  KEY `supplier_id` (`supplier_id`),
  KEY `created_by` (`created_by`),
  KEY `shop_id` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `orders` (`id`, `order_number`, `supplier_id`, `shop_id`, `created_by`, `order_date`, `total_amount`, `status`, `created_at`) VALUES
(1, 'PO-SAMPLE-001', 1, 3, 1, '2026-05-01', 50000.00, 'received', '2026-05-01 08:00:00');

-- --------------------------------------------------------
-- Table structure for table `order_items`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) GENERATED ALWAYS AS (`quantity` * `price`) STORED,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `sales`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `sales`;
CREATE TABLE `sales` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bill_no` varchar(50) DEFAULT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `invoice_no` varchar(50) NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `staff_id` int(11) DEFAULT NULL,
  `subtotal` decimal(10,2) DEFAULT NULL,
  `discount_type` enum('percentage','fixed') DEFAULT 'fixed',
  `discount_value` decimal(10,2) DEFAULT 0.00,
  `discount_amount` decimal(10,2) DEFAULT 0.00,
  `tax_percentage` decimal(5,2) DEFAULT 0.00,
  `tax_amount` decimal(10,2) DEFAULT 0.00,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `payment_method` enum('cash','card','digital') NOT NULL,
  `payment_status` enum('paid','pending','not_paid','partial') DEFAULT 'paid',
  `sale_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `notes` text DEFAULT NULL,
  `status` enum('pending','completed','cancelled') DEFAULT 'completed',
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoice_no` (`invoice_no`),
  UNIQUE KEY `bill_no` (`bill_no`),
  KEY `customer_id` (`customer_id`),
  KEY `staff_id` (`staff_id`),
  KEY `shop_id` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `sales` (`id`, `bill_no`, `shop_id`, `invoice_no`, `customer_id`, `staff_id`, `subtotal`, `discount_type`, `discount_value`, `discount_amount`, `tax_percentage`, `tax_amount`, `total_amount`, `payment_method`, `payment_status`, `sale_date`, `notes`, `status`) VALUES
(1, NULL, NULL, 'INV-2024-0001', 1, 1, 650.00, 'fixed', 0.00, 0.00, 0.00, 0.00, 650.00, 'cash', 'paid', '2026-04-30 09:29:50', NULL, 'completed'),
(2, NULL, 3, 'INV-SILVA-001', NULL, NULL, NULL, 'fixed', 0.00, 0.00, 0.00, 0.00, 650.00, 'cash', 'paid', '2026-05-01 05:03:16', NULL, 'completed'),
(3, NULL, 3, 'INV-SILVA-002', NULL, NULL, NULL, 'fixed', 0.00, 0.00, 0.00, 0.00, 1250.00, 'card', 'paid', '2026-04-30 05:03:16', NULL, 'completed'),
(4, NULL, 4, 'INV-CITY-001', NULL, NULL, NULL, 'fixed', 0.00, 0.00, 0.00, 0.00, 750.00, 'cash', 'paid', '2026-05-01 05:03:35', NULL, 'completed'),
(5, NULL, 4, 'INV-CITY-002', NULL, NULL, NULL, 'fixed', 0.00, 0.00, 0.00, 0.00, 3500.00, 'digital', 'paid', '2026-04-29 05:03:35', NULL, 'completed'),
(6, NULL, 5, 'INV-LAKMA-001', NULL, NULL, NULL, 'fixed', 0.00, 0.00, 0.00, 0.00, 850.00, 'cash', 'paid', '2026-05-01 05:03:55', NULL, 'completed'),
(7, NULL, 5, 'INV-LAKMA-002', NULL, NULL, NULL, 'fixed', 0.00, 0.00, 0.00, 0.00, 1800.00, 'card', 'paid', '2026-04-30 05:03:55', NULL, 'completed'),
(8, NULL, 3, 'INV-20260501-346', NULL, NULL, 1200.00, 'fixed', 0.00, 0.00, 0.00, 96.00, 1296.00, 'cash', 'paid', '2026-05-01 06:59:45', NULL, 'completed'),
(9, NULL, 5, 'INV-20260501-736', NULL, NULL, 4500.00, 'fixed', 0.00, 0.00, 0.00, 360.00, 4860.00, 'cash', 'paid', '2026-05-01 07:24:20', NULL, 'completed'),
(10, NULL, 5, 'INV-20260501-403', NULL, NULL, 2500.00, 'fixed', 0.00, 0.00, 0.00, 200.00, 2700.00, 'cash', 'paid', '2026-05-01 07:24:28', NULL, 'completed'),
(12, NULL, NULL, 'ORD-20260501-572', 3, NULL, 2650.00, 'fixed', 0.00, 0.00, 0.00, 212.00, 2862.00, 'card', 'paid', '2026-05-01 08:36:09', '35/49 sappuwatta, palapathwela, matale', 'completed'),
(13, NULL, 5, 'INV-20260502-741', NULL, NULL, 4500.00, 'fixed', 0.00, 0.00, 0.00, 360.00, 4860.00, 'cash', 'paid', '2026-05-02 10:26:39', NULL, 'completed'),
(14, NULL, 5, 'INV-20260502-160', NULL, NULL, 6780.00, 'fixed', 0.00, 0.00, 0.00, 542.40, 7322.40, 'cash', 'paid', '2026-05-02 10:38:02', NULL, 'completed'),
(15, NULL, 4, 'INV-20260502-846', NULL, NULL, 650.00, 'fixed', 0.00, 0.00, 0.00, 52.00, 702.00, 'cash', 'paid', '2026-05-02 16:26:42', NULL, 'completed');

-- --------------------------------------------------------
-- Table structure for table `sale_items`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `sale_items`;
CREATE TABLE `sale_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `quantity` int(11) DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `total` decimal(10,2) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_id` (`sale_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `sale_items` (`id`, `sale_id`, `product_id`, `quantity`, `price`, `total`) VALUES
(1, 1, 1, 1, 650.00, 650.00),
(2, 8, 34, 1, 1200.00, 1200.00),
(3, 9, 29, 1, 4500.00, 4500.00),
(4, 10, 24, 1, 2500.00, 2500.00),
(5, 12, 20, 1, 650.00, 650.00),
(6, 12, 17, 1, 650.00, 650.00),
(7, 12, 28, 1, 1350.00, 1350.00),
(8, 13, 29, 1, 4500.00, 4500.00),
(9, 14, 28, 1, 1350.00, 1350.00),
(10, 14, 24, 1, 2500.00, 2500.00),
(11, 14, 47, 1, 850.00, 850.00),
(12, 14, 53, 1, 280.00, 280.00),
(13, 14, 22, 1, 1800.00, 1800.00),
(14, 15, 20, 1, 650.00, 650.00);

-- --------------------------------------------------------
-- Table structure for table `feedback`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `feedback`;
CREATE TABLE `feedback` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) DEFAULT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `product_id` int(11) DEFAULT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` between 1 and 5),
  `message` text DEFAULT NULL,
  `complaint` text DEFAULT NULL,
  `response` text DEFAULT NULL,
  `status` enum('pending','responded','resolved') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `responded_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `shop_id` (`shop_id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `feedback` (`id`, `customer_id`, `product_id`, `rating`, `message`, `complaint`, `response`, `status`, `created_at`, `responded_at`) VALUES
(1, 1, NULL, 5, 'Excellent service and quality products!', NULL, NULL, 'responded', '2026-04-30 09:29:50', NULL);

-- --------------------------------------------------------
-- Table structure for table `low_stock_alerts`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `low_stock_alerts`;
CREATE TABLE `low_stock_alerts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `product_id` int(11) DEFAULT NULL,
  `current_stock` int(11) DEFAULT NULL,
  `reorder_level` int(11) DEFAULT NULL,
  `alert_sent` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `product_id` (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `low_stock_alerts` (`id`, `product_id`, `current_stock`, `reorder_level`, `alert_sent`, `created_at`) VALUES
(1, 2, 50, 10, 0, '2026-04-30 09:29:50');

-- --------------------------------------------------------
-- Table structure for table `return_requests`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `return_requests`;
CREATE TABLE `return_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sale_id` int(11) NOT NULL,
  `invoice_no` varchar(100) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `reason` varchar(255) NOT NULL,
  `additional_details` text DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('pending','approved','rejected','completed') DEFAULT 'pending',
  `admin_notes` text DEFAULT NULL,
  `request_date` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_invoice_no` (`invoice_no`),
  KEY `idx_status` (`status`),
  KEY `idx_customer_id` (`customer_id`),
  KEY `sale_id` (`sale_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `notifications`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `notifications`;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `shop_id` int(11) DEFAULT NULL,
  `title` varchar(100) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `type` enum('order','stock','feedback','promotion','system') DEFAULT 'system',
  `is_read` tinyint(1) DEFAULT 0,
  `related_table` varchar(50) DEFAULT NULL,
  `related_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `shop_id` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `notifications` (`id`, `user_id`, `title`, `message`, `type`, `is_read`, `created_at`) VALUES
(1, 2, 'Welcome!', 'Welcome to Smart Hardware Store System', 'system', 0, '2026-04-30 09:29:50'),
(2, 3, 'Welcome!', 'Your staff account has been created', 'system', 0, '2026-04-30 09:29:50');

-- --------------------------------------------------------
-- Table structure for table `shop_settings`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `shop_settings`;
CREATE TABLE `shop_settings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shop_id` int(11) DEFAULT NULL,
  `tax_rate` decimal(5,2) DEFAULT 0.00,
  `currency` varchar(10) DEFAULT 'LKR',
  `receipt_footer` text DEFAULT NULL,
  `notification_email` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `shop_id` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Table structure for table `supplier_payments`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `supplier_payments`;
CREATE TABLE `supplier_payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_id` int(11) NOT NULL,
  `order_number` varchar(50) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` date NOT NULL,
  `payment_method` enum('cash','bank_transfer','cheque','digital') DEFAULT 'bank_transfer',
  `status` enum('pending','completed','cancelled') DEFAULT 'pending',
  `reference_no` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_supplier_id` (`supplier_id`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `supplier_payments` (`id`, `supplier_id`, `order_number`, `amount`, `payment_date`, `payment_method`, `status`, `reference_no`, `notes`, `created_at`) VALUES
(1, 1, 'PO-SAMPLE-001', 50000.00, '2026-05-01', 'bank_transfer', 'completed', NULL, NULL, '2026-05-01 08:55:50');

-- --------------------------------------------------------
-- Table structure for table `system_logs`
-- --------------------------------------------------------

DROP TABLE IF EXISTS `system_logs`;
CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `shop_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `action` varchar(100) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `shop_id` (`shop_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------
-- Add Foreign Key Constraints
-- --------------------------------------------------------

ALTER TABLE `users` ADD CONSTRAINT `users_fk_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL;
ALTER TABLE `admins` ADD CONSTRAINT `admins_fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `owners` ADD CONSTRAINT `owners_fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `staff` ADD CONSTRAINT `staff_fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `customers` ADD CONSTRAINT `customers_fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `customers` ADD CONSTRAINT `customers_fk_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL;
ALTER TABLE `suppliers` ADD CONSTRAINT `suppliers_fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `products` ADD CONSTRAINT `products_fk_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;
ALTER TABLE `products` ADD CONSTRAINT `products_fk_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);
ALTER TABLE `products` ADD CONSTRAINT `products_fk_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`);
ALTER TABLE `sales` ADD CONSTRAINT `sales_fk_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;
ALTER TABLE `sales` ADD CONSTRAINT `sales_fk_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`);
ALTER TABLE `sales` ADD CONSTRAINT `sales_fk_staff` FOREIGN KEY (`staff_id`) REFERENCES `staff` (`id`);
ALTER TABLE `sale_items` ADD CONSTRAINT `sale_items_fk_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE CASCADE;
ALTER TABLE `sale_items` ADD CONSTRAINT `sale_items_fk_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);
ALTER TABLE `orders` ADD CONSTRAINT `orders_fk_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL;
ALTER TABLE `orders` ADD CONSTRAINT `orders_fk_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`);
ALTER TABLE `orders` ADD CONSTRAINT `orders_fk_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);
ALTER TABLE `order_items` ADD CONSTRAINT `order_items_fk_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;
ALTER TABLE `order_items` ADD CONSTRAINT `order_items_fk_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);
ALTER TABLE `notifications` ADD CONSTRAINT `notifications_fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
ALTER TABLE `feedback` ADD CONSTRAINT `feedback_fk_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`);
ALTER TABLE `feedback` ADD CONSTRAINT `feedback_fk_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`);
ALTER TABLE `feedback` ADD CONSTRAINT `feedback_fk_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;
ALTER TABLE `shop_settings` ADD CONSTRAINT `shop_settings_fk_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE CASCADE;
ALTER TABLE `supplier_payments` ADD CONSTRAINT `supplier_payments_fk_supplier` FOREIGN KEY (`supplier_id`) REFERENCES `suppliers` (`id`) ON DELETE CASCADE;
ALTER TABLE `cart` ADD CONSTRAINT `cart_fk_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`);
ALTER TABLE `cart` ADD CONSTRAINT `cart_fk_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);
ALTER TABLE `low_stock_alerts` ADD CONSTRAINT `low_stock_alerts_fk_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`);
ALTER TABLE `shop_owners` ADD CONSTRAINT `shop_owners_fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
ALTER TABLE `shop_owners` ADD CONSTRAINT `shop_owners_fk_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`);
ALTER TABLE `return_requests` ADD CONSTRAINT `return_requests_fk_sale` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`);
ALTER TABLE `return_requests` ADD CONSTRAINT `return_requests_fk_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`);
ALTER TABLE `system_logs` ADD CONSTRAINT `system_logs_fk_shop` FOREIGN KEY (`shop_id`) REFERENCES `shops` (`id`) ON DELETE SET NULL;
ALTER TABLE `system_logs` ADD CONSTRAINT `system_logs_fk_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

COMMIT;
