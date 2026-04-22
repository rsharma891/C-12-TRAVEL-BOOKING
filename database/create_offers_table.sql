-- Create offers table
CREATE TABLE IF NOT EXISTS `offers` (
  `offer_id` int NOT NULL AUTO_INCREMENT,
  `offer_code` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `description` text,
  `discount_type` enum('percentage','fixed') DEFAULT 'percentage',
  `discount_value` decimal(10,2) NOT NULL,
  `min_amount` decimal(10,2) DEFAULT '0.00',
  `max_discount` decimal(10,2) DEFAULT NULL,
  `valid_from` date NOT NULL,
  `valid_until` date NOT NULL,
  `usage_limit` int DEFAULT NULL,
  `used_count` int DEFAULT '0',
  `is_active` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`offer_id`),
  UNIQUE KEY `offer_code` (`offer_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Insert sample offers
INSERT INTO `offers` (`offer_code`, `title`, `description`, `discount_type`, `discount_value`, `min_amount`, `max_discount`, `valid_from`, `valid_until`, `usage_limit`, `is_active`) VALUES
('WELCOME50', 'Welcome Offer', 'Get 50% off on your first booking', 'percentage', 50.00, 500.00, 500.00, '2026-03-01', '2026-12-31', 100, 1),
('FLAT200', 'Flat ₹200 Off', 'Flat ₹200 discount on bookings above ₹1000', 'fixed', 200.00, 1000.00, NULL, '2026-03-01', '2026-12-31', NULL, 1),
('SUMMER25', 'Summer Special', '25% off on all bookings', 'percentage', 25.00, 0.00, 1000.00, '2026-04-01', '2026-06-30', 500, 1);
