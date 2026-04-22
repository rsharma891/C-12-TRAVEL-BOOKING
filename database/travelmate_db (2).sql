-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Mar 08, 2026 at 10:56 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.28

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `travelmate_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `buses`
--

CREATE TABLE `buses` (
  `id` int NOT NULL,
  `bus_number` varchar(20) DEFAULT NULL,
  `bus_name` varchar(100) DEFAULT NULL,
  `source` varchar(50) DEFAULT NULL,
  `destination` varchar(50) DEFAULT NULL,
  `departure_time` datetime DEFAULT NULL,
  `arrival_time` datetime DEFAULT NULL,
  `seat_type` enum('AC Sleeper','Non AC Sleeper','AC Seater','Non AC Seater') DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `seats_available` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `buses`
--

INSERT INTO `buses` (`id`, `bus_number`, `bus_name`, `source`, `destination`, `departure_time`, `arrival_time`, `seat_type`, `price`, `seats_available`) VALUES
(1, 'GS101', 'Gujarat Travels', 'Ahmedabad', 'Surat', '2026-04-10 09:00:00', '2026-04-10 13:00:00', 'AC Sleeper', 900.00, 40),
(2, 'GJ101', 'Gujarat Travels', 'Ahmedabad', 'Surat', '2026-04-05 09:00:00', '2026-04-05 13:30:00', 'AC Seater', 550.00, 40),
(3, 'GJ102', 'Gujarat Travels', 'Ahmedabad', 'Surat', '2026-04-05 22:00:00', '2026-04-06 03:00:00', 'AC Sleeper', 900.00, 32),
(4, 'VRL201', 'VRL Travels', 'Ahmedabad', 'Mumbai', '2026-04-05 20:00:00', '2026-04-06 06:00:00', 'AC Sleeper', 1200.00, 30),
(5, 'VRL202', 'VRL Travels', 'Ahmedabad', 'Mumbai', '2026-04-05 21:00:00', '2026-04-06 07:00:00', 'Non AC Sleeper', 850.00, 35),
(6, 'GS301', 'GSRTC', 'Ahmedabad', 'Rajkot', '2026-04-05 07:30:00', '2026-04-05 12:00:00', 'Non AC Seater', 350.00, 50),
(7, 'GS302', 'GSRTC', 'Ahmedabad', 'Rajkot', '2026-04-05 16:00:00', '2026-04-05 20:30:00', 'AC Seater', 500.00, 45),
(8, 'RJ401', 'Rajasthan Travels', 'Jaipur', 'Delhi', '2026-04-05 18:00:00', '2026-04-05 23:30:00', 'AC Sleeper', 950.00, 30),
(9, 'RJ402', 'Rajasthan Travels', 'Jaipur', 'Delhi', '2026-04-05 08:00:00', '2026-04-05 13:30:00', 'Non AC Seater', 400.00, 48),
(10, 'MH501', 'Shivneri Travels', 'Pune', 'Mumbai', '2026-04-05 10:00:00', '2026-04-05 14:00:00', 'AC Seater', 600.00, 42),
(11, 'MH502', 'Shivneri Travels', 'Pune', 'Mumbai', '2026-04-05 23:00:00', '2026-04-06 03:30:00', 'AC Sleeper', 1000.00, 28),
(12, 'DL601', 'Delhi Transport', 'Delhi', 'Chandigarh', '2026-04-05 06:00:00', '2026-04-05 11:00:00', 'Non AC Seater', 300.00, 52),
(13, 'DL602', 'Delhi Transport', 'Delhi', 'Chandigarh', '2026-04-05 19:00:00', '2026-04-05 23:30:00', 'AC Seater', 550.00, 40),
(14, 'KA701', 'Karnataka Travels', 'Bangalore', 'Hyderabad', '2026-04-05 21:30:00', '2026-04-06 06:30:00', 'AC Sleeper', 1100.00, 30),
(15, 'KA702', 'Karnataka Travels', 'Bangalore', 'Hyderabad', '2026-04-05 09:00:00', '2026-04-05 18:00:00', 'Non AC Seater', 650.00, 45),
(16, 'TN801', 'Tamil Travels', 'Chennai', 'Coimbatore', '2026-04-05 22:30:00', '2026-04-06 05:30:00', 'AC Sleeper', 950.00, 32),
(17, 'TN802', 'Tamil Travels', 'Chennai', 'Coimbatore', '2026-04-05 08:30:00', '2026-04-05 15:30:00', 'Non AC Seater', 550.00, 48),
(18, 'UP901', 'UP Roadways', 'Lucknow', 'Varanasi', '2026-04-05 07:00:00', '2026-04-05 12:00:00', 'Non AC Seater', 320.00, 50),
(19, 'UP902', 'UP Roadways', 'Lucknow', 'Varanasi', '2026-04-05 20:00:00', '2026-04-06 01:00:00', 'AC Seater', 500.00, 40),
(20, 'WB1001', 'Bengal Travels', 'Kolkata', 'Durgapur', '2026-04-05 09:00:00', '2026-04-05 12:30:00', 'Non AC Seater', 280.00, 45),
(21, 'WB1002', 'Bengal Travels', 'Kolkata', 'Durgapur', '2026-04-05 19:30:00', '2026-04-05 23:00:00', 'AC Seater', 420.00, 40);

-- --------------------------------------------------------

--
-- Table structure for table `bus_bookings`
--

CREATE TABLE `bus_bookings` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `bus_id` int DEFAULT NULL,
  `seat_type` varchar(50) DEFAULT NULL,
  `seats_booked` int DEFAULT NULL,
  `journey_date` date DEFAULT NULL,
  `total_price` decimal(10,2) DEFAULT NULL,
  `booking_status` enum('Pending','Confirmed','Cancelled') DEFAULT NULL,
  `booking_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cabs`
--

CREATE TABLE `cabs` (
  `cab_id` int NOT NULL,
  `cab_name` varchar(255) NOT NULL,
  `driver_name` varchar(255) NOT NULL,
  `price_per_km` decimal(10,2) NOT NULL,
  `available_status` tinyint(1) DEFAULT '1' COMMENT '1 for Available, 0 for Unavailable',
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `cabs`
--

INSERT INTO `cabs` (`cab_id`, `cab_name`, `driver_name`, `price_per_km`, `available_status`, `image`) VALUES
(1, 'Toyota Camry', 'John Doe', 1.50, 1, 'https://images.unsplash.com/photo-1550355291-bbee04a92027?auto=format&fit=crop&w=800&q=80'),
(2, 'Hyundai Creta', 'Jane Smith', 2.00, 1, 'https://images.unsplash.com/photo-1533473359331-0135ef1b58bf?auto=format&fit=crop&w=800&q=80'),
(3, 'Maruti Swift', 'Mike Johnson', 1.00, 1, 'https://images.unsplash.com/photo-1541899481282-d53bffe3c35d?auto=format&fit=crop&w=800&q=80'),
(4, 'Honda City', 'Sarah Wilson', 1.60, 1, 'https://images.unsplash.com/photo-1511919884226-fd3cad34687c?auto=format&fit=crop&w=800&q=80'),
(5, 'Toyota Fortuner', 'Robert Brown', 2.50, 1, 'https://images.unsplash.com/photo-1519641471654-76ce0107ad1b?auto=format&fit=crop&w=800&q=80');

-- --------------------------------------------------------

--
-- Table structure for table `flights`
--

CREATE TABLE `flights` (
  `id` int NOT NULL,
  `flight_number` varchar(20) DEFAULT NULL,
  `airline` varchar(50) DEFAULT NULL,
  `source` varchar(50) DEFAULT NULL,
  `destination` varchar(50) DEFAULT NULL,
  `departure_time` datetime DEFAULT NULL,
  `arrival_time` datetime DEFAULT NULL,
  `seat_type` enum('Economy','Premium Economy','Business','First Class') DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `seats_available` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `flights`
--

INSERT INTO `flights` (`id`, `flight_number`, `airline`, `source`, `destination`, `departure_time`, `arrival_time`, `seat_type`, `price`, `seats_available`) VALUES
(1, 'AI101', 'Air India', 'Delhi', 'Mumbai', '2026-04-10 10:00:00', '2026-04-10 12:00:00', 'Economy', 4500.00, 120),
(2, 'AI101', 'Air India', 'Delhi', 'Mumbai', '2026-04-10 10:00:00', '2026-04-10 12:00:00', 'Business', 9500.00, 20),
(3, 'AI101', 'Air India', 'Delhi', 'Mumbai', '2026-04-05 09:00:00', '2026-04-05 11:10:00', 'Economy', 5200.00, 120),
(4, 'AI101', 'Air India', 'Delhi', 'Mumbai', '2026-04-05 09:00:00', '2026-04-05 11:10:00', 'Business', 12500.00, 25),
(5, '6E202', 'IndiGo', 'Delhi', 'Bangalore', '2026-04-05 14:30:00', '2026-04-05 17:10:00', 'Economy', 6100.00, 150),
(6, '6E203', 'IndiGo', 'Delhi', 'Bangalore', '2026-04-05 14:30:00', '2026-04-05 17:10:00', 'Premium Economy', 8200.00, 60),
(7, 'UK404', 'Vistara', 'Mumbai', 'Kolkata', '2026-04-05 07:00:00', '2026-04-05 09:40:00', 'Economy', 5800.00, 130),
(8, 'UK405', 'Vistara', 'Mumbai', 'Kolkata', '2026-04-05 07:00:00', '2026-04-05 09:40:00', 'Business', 13500.00, 30),
(9, 'SG501', 'SpiceJet', 'Delhi', 'Goa', '2026-04-05 12:20:00', '2026-04-05 15:00:00', 'Economy', 5400.00, 140),
(10, 'SG502', 'SpiceJet', 'Delhi', 'Goa', '2026-04-05 12:20:00', '2026-04-05 15:00:00', 'Premium Economy', 7600.00, 70),
(11, 'AI601', 'Air India', 'Mumbai', 'Chennai', '2026-04-05 16:00:00', '2026-04-05 18:00:00', 'Economy', 4800.00, 160),
(12, 'AI602', 'Air India', 'Mumbai', 'Chennai', '2026-04-05 16:00:00', '2026-04-05 18:00:00', 'Business', 11500.00, 35),
(13, '6E701', 'IndiGo', 'Ahmedabad', 'Delhi', '2026-04-05 06:30:00', '2026-04-05 08:20:00', 'Economy', 4300.00, 150),
(14, '6E702', 'IndiGo', 'Ahmedabad', 'Delhi', '2026-04-05 06:30:00', '2026-04-05 08:20:00', 'Premium Economy', 6500.00, 60),
(15, 'UK801', 'Vistara', 'Delhi', 'Hyderabad', '2026-04-05 18:10:00', '2026-04-05 20:20:00', 'Economy', 5000.00, 140),
(16, 'UK802', 'Vistara', 'Delhi', 'Hyderabad', '2026-04-05 18:10:00', '2026-04-05 20:20:00', 'Business', 12000.00, 30),
(17, 'SG901', 'SpiceJet', 'Bangalore', 'Kolkata', '2026-04-05 11:00:00', '2026-04-05 13:40:00', 'Economy', 5700.00, 135),
(18, 'SG902', 'SpiceJet', 'Bangalore', 'Kolkata', '2026-04-05 11:00:00', '2026-04-05 13:40:00', 'First Class', 15000.00, 12),
(19, 'AI1001', 'Air India', 'Chennai', 'Delhi', '2026-04-05 20:30:00', '2026-04-05 23:30:00', 'Economy', 6200.00, 140),
(20, 'AI1002', 'Air India', 'Chennai', 'Delhi', '2026-04-05 20:30:00', '2026-04-05 23:30:00', 'Business', 13500.00, 25),
(21, '6E1101', 'IndiGo', 'Pune', 'Delhi', '2026-04-05 10:15:00', '2026-04-05 12:20:00', 'Economy', 5100.00, 150),
(22, '6E1102', 'IndiGo', 'Pune', 'Delhi', '2026-04-05 10:15:00', '2026-04-05 12:20:00', 'Premium Economy', 7300.00, 60);

-- --------------------------------------------------------

--
-- Table structure for table `flight_bookings`
--

CREATE TABLE `flight_bookings` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `flight_id` int DEFAULT NULL,
  `seat_type` varchar(50) DEFAULT NULL,
  `seats_booked` int DEFAULT NULL,
  `journey_date` date DEFAULT NULL,
  `total_price` decimal(10,2) DEFAULT NULL,
  `booking_status` enum('Pending','Confirmed','Cancelled') DEFAULT NULL,
  `booking_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hotels`
--

CREATE TABLE `hotels` (
  `hotel_id` int NOT NULL,
  `hotel_name` varchar(255) NOT NULL,
  `location` varchar(255) NOT NULL,
  `description` text,
  `price_per_night` decimal(10,2) NOT NULL,
  `rating` decimal(3,2) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL
) ;

--
-- Dumping data for table `hotels`
--

INSERT INTO `hotels` (`hotel_id`, `hotel_name`, `location`, `description`, `price_per_night`, `rating`, `image`) VALUES
(1, 'Ocean View Resorts', 'Maldives', 'A luxury resort with stunning ocean views and private beaches.', 450.00, 4.50, 'https://images.unsplash.com/photo-1571003123894-1f0594d2b5d9?auto=format&fit=crop&w=800&q=80'),
(2, 'Mountain Retreat', 'Switzerland', 'Cozy mountain cabin perfect for skiing and nature lovers.', 280.00, 4.50, 'https://images.unsplash.com/photo-1502672260266-1c1ef2d93688?auto=format&fit=crop&w=800&q=80'),
(3, 'City Lights Hotel', 'Tokyo', 'Modern hotel in the heart of Tokyo with panoramic city views.', 350.00, 4.50, 'https://images.unsplash.com/photo-1540541338287-41700207dee6?auto=format&fit=crop&w=800&q=80'),
(4, 'Serene Garden Inn', 'Bali', 'Traditional Balinese architecture surrounded by lush tropical gardens.', 120.00, 4.50, 'https://images.unsplash.com/photo-1520250497591-112f2f40a3f4?auto=format&fit=crop&w=800&q=80'),
(5, 'Historic Palace Hotelsss', 'Rajasthan', 'Experience royalty in this beautifully restored historic palace.', 550.00, 4.50, 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?auto=format&fit=crop&w=800&q=80');

-- --------------------------------------------------------

--
-- Table structure for table `hotel_bookings`
--

CREATE TABLE `hotel_bookings` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `hotel_id` int DEFAULT NULL,
  `room_type` varchar(50) DEFAULT NULL,
  `rooms_booked` int DEFAULT NULL,
  `check_in` date DEFAULT NULL,
  `check_out` date DEFAULT NULL,
  `total_price` decimal(10,2) DEFAULT NULL,
  `booking_status` enum('Pending','Confirmed','Cancelled') DEFAULT NULL,
  `booking_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `review_id` int NOT NULL,
  `user_id` int NOT NULL,
  `route_id` int DEFAULT NULL,
  `cab_id` int DEFAULT NULL,
  `hotel_id` int DEFAULT NULL,
  `train_id` int DEFAULT NULL,
  `bus_id` int DEFAULT NULL,
  `flight_id` int DEFAULT NULL,
  `booking_id` int NOT NULL,
  `rating` int NOT NULL,
  `comment` text,
  `review_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ;

-- --------------------------------------------------------

--
-- Table structure for table `routes`
--

CREATE TABLE `routes` (
  `route_id` int NOT NULL,
  `source` varchar(255) NOT NULL,
  `destination` varchar(255) NOT NULL,
  `distance` decimal(10,2) DEFAULT NULL COMMENT 'Distance in kilometers/miles',
  `duration` varchar(50) DEFAULT NULL COMMENT 'Estimated duration, e.g., 2h 30m'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `top_rated_routes`
-- (See below for the actual view)
--
CREATE TABLE `top_rated_routes` (
`average_rating` decimal(13,2)
,`destination` varchar(255)
,`route_id` int
,`source` varchar(255)
);

-- --------------------------------------------------------

--
-- Table structure for table `trains`
--

CREATE TABLE `trains` (
  `id` int NOT NULL,
  `train_number` varchar(20) DEFAULT NULL,
  `train_name` varchar(100) DEFAULT NULL,
  `source` varchar(50) DEFAULT NULL,
  `destination` varchar(50) DEFAULT NULL,
  `departure_time` datetime DEFAULT NULL,
  `arrival_time` datetime DEFAULT NULL,
  `seat_type` enum('AC 1 Tier','AC 2 Tier','AC 3 Tier','Sleeper','General') DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `seats_available` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `trains`
--

INSERT INTO `trains` (`id`, `train_number`, `train_name`, `source`, `destination`, `departure_time`, `arrival_time`, `seat_type`, `price`, `seats_available`) VALUES
(1, '12951', 'Rajdhani Express', 'Delhi', 'Mumbai', '2026-04-10 16:00:00', '2026-04-11 08:00:00', 'AC 2 Tier', 2500.00, 100),
(2, '12951', 'Mumbai Rajdhani Express', 'Delhi', 'Mumbai', '2026-04-10 16:00:00', '2026-04-11 08:00:00', 'AC 1 Tier', 4500.00, 30),
(3, '12951', 'Mumbai Rajdhani Express', 'Delhi', 'Mumbai', '2026-04-10 16:00:00', '2026-04-11 08:00:00', 'AC 2 Tier', 3200.00, 60),
(4, '12951', 'Mumbai Rajdhani Express', 'Delhi', 'Mumbai', '2026-04-10 16:00:00', '2026-04-11 08:00:00', 'AC 3 Tier', 2200.00, 100),
(5, '12952', 'New Delhi Rajdhani', 'Mumbai', 'Delhi', '2026-04-11 16:25:00', '2026-04-12 08:10:00', 'AC 2 Tier', 3100.00, 70),
(6, '12001', 'Bhopal Shatabdi', 'Delhi', 'Bhopal', '2026-04-10 06:00:00', '2026-04-10 14:30:00', 'AC 3 Tier', 1500.00, 120),
(7, '12915', 'Ashram Express', 'Ahmedabad', 'Delhi', '2026-04-10 20:45:00', '2026-04-11 09:30:00', 'Sleeper', 850.00, 300),
(8, '12916', 'Ashram Express', 'Delhi', 'Ahmedabad', '2026-04-11 15:20:00', '2026-04-12 05:00:00', 'Sleeper', 850.00, 280),
(9, '19031', 'Yoga Express', 'Ahmedabad', 'Haridwar', '2026-04-10 10:30:00', '2026-04-11 07:40:00', 'General', 350.00, 500),
(10, '12627', 'Karnataka Express', 'Delhi', 'Bangalore', '2026-04-10 20:20:00', '2026-04-12 05:40:00', 'AC 3 Tier', 2100.00, 150),
(11, '12628', 'Karnataka Express', 'Bangalore', 'Delhi', '2026-04-12 19:20:00', '2026-04-14 05:30:00', 'Sleeper', 950.00, 320),
(12, '12951', 'Rajdhani Express', 'Delhi', 'Mumbai', '2026-04-01 16:00:00', '2026-04-02 08:00:00', 'AC 1 Tier', 4500.00, 25),
(13, '12951', 'Rajdhani Express', 'Delhi', 'Mumbai', '2026-04-01 16:00:00', '2026-04-02 08:00:00', 'AC 2 Tier', 3200.00, 50),
(14, '12951', 'Rajdhani Express', 'Delhi', 'Mumbai', '2026-04-01 16:00:00', '2026-04-02 08:00:00', 'AC 3 Tier', 2200.00, 120),
(15, '12001', 'Shatabdi Express', 'Delhi', 'Chandigarh', '2026-04-01 07:00:00', '2026-04-01 10:30:00', 'AC 2 Tier', 1500.00, 100),
(16, '12001', 'Shatabdi Express', 'Delhi', 'Chandigarh', '2026-04-01 07:00:00', '2026-04-01 10:30:00', 'AC 3 Tier', 1100.00, 150),
(17, '12915', 'Ashram Express', 'Ahmedabad', 'Delhi', '2026-04-01 20:45:00', '2026-04-02 09:30:00', 'Sleeper', 850.00, 300),
(18, '12915', 'Ashram Express', 'Ahmedabad', 'Delhi', '2026-04-01 20:45:00', '2026-04-02 09:30:00', 'AC 3 Tier', 1800.00, 140),
(19, '19031', 'Yoga Express', 'Ahmedabad', 'Haridwar', '2026-04-01 10:30:00', '2026-04-02 07:40:00', 'General', 350.00, 500),
(20, '19031', 'Yoga Express', 'Ahmedabad', 'Haridwar', '2026-04-01 10:30:00', '2026-04-02 07:40:00', 'Sleeper', 900.00, 260),
(21, '12627', 'Karnataka Express', 'Delhi', 'Bangalore', '2026-04-01 20:20:00', '2026-04-03 05:40:00', 'AC 3 Tier', 2100.00, 180),
(22, '12627', 'Karnataka Express', 'Delhi', 'Bangalore', '2026-04-01 20:20:00', '2026-04-03 05:40:00', 'Sleeper', 950.00, 350),
(23, '11057', 'Amritsar Express', 'Delhi', 'Amritsar', '2026-04-01 18:30:00', '2026-04-02 05:30:00', 'Sleeper', 750.00, 300),
(24, '11057', 'Amritsar Express', 'Delhi', 'Amritsar', '2026-04-01 18:30:00', '2026-04-02 05:30:00', 'AC 2 Tier', 2100.00, 80),
(25, '12230', 'Lucknow Mail', 'Delhi', 'Lucknow', '2026-04-01 22:00:00', '2026-04-02 06:45:00', 'AC 3 Tier', 1300.00, 140),
(26, '12230', 'Lucknow Mail', 'Delhi', 'Lucknow', '2026-04-01 22:00:00', '2026-04-02 06:45:00', 'Sleeper', 600.00, 300),
(27, '12860', 'Gitanjali Express', 'Mumbai', 'Kolkata', '2026-04-01 06:00:00', '2026-04-02 13:30:00', 'AC 2 Tier', 2600.00, 90),
(28, '12860', 'Gitanjali Express', 'Mumbai', 'Kolkata', '2026-04-01 06:00:00', '2026-04-02 13:30:00', 'AC 3 Tier', 1800.00, 200),
(29, '12860', 'Gitanjali Express', 'Mumbai', 'Kolkata', '2026-04-01 06:00:00', '2026-04-02 13:30:00', 'Sleeper', 850.00, 420),
(30, '12615', 'Grand Trunk Express', 'Delhi', 'Chennai', '2026-04-01 16:10:00', '2026-04-03 06:00:00', 'AC 2 Tier', 2800.00, 100),
(31, '12615', 'Grand Trunk Express', 'Delhi', 'Chennai', '2026-04-01 16:10:00', '2026-04-03 06:00:00', 'AC 3 Tier', 1900.00, 220),
(32, '12615', 'Grand Trunk Express', 'Delhi', 'Chennai', '2026-04-01 16:10:00', '2026-04-03 06:00:00', 'Sleeper', 900.00, 420),
(33, '12472', 'Swaraj Express', 'Mumbai', 'Jammu', '2026-04-01 11:00:00', '2026-04-02 16:30:00', 'AC 2 Tier', 3100.00, 80),
(34, '12472', 'Swaraj Express', 'Mumbai', 'Jammu', '2026-04-01 11:00:00', '2026-04-02 16:30:00', 'AC 3 Tier', 2200.00, 140),
(35, '12472', 'Swaraj Express', 'Mumbai', 'Jammu', '2026-04-01 11:00:00', '2026-04-02 16:30:00', 'Sleeper', 1100.00, 320),
(36, '12138', 'Punjab Mail', 'Mumbai', 'Firozpur', '2026-04-01 19:35:00', '2026-04-02 23:00:00', 'AC 2 Tier', 3000.00, 90),
(37, '12138', 'Punjab Mail', 'Mumbai', 'Firozpur', '2026-04-01 19:35:00', '2026-04-02 23:00:00', 'AC 3 Tier', 2100.00, 160),
(38, '12138', 'Punjab Mail', 'Mumbai', 'Firozpur', '2026-04-01 19:35:00', '2026-04-02 23:00:00', 'Sleeper', 950.00, 350),
(39, '12259', 'Duronto Express', 'Delhi', 'Sealdah', '2026-04-01 12:30:00', '2026-04-02 09:00:00', 'AC 1 Tier', 5200.00, 30),
(40, '12259', 'Duronto Express', 'Delhi', 'Sealdah', '2026-04-01 12:30:00', '2026-04-02 09:00:00', 'AC 2 Tier', 3500.00, 60),
(41, '12259', 'Duronto Express', 'Delhi', 'Sealdah', '2026-04-01 12:30:00', '2026-04-02 09:00:00', 'AC 3 Tier', 2400.00, 140),
(42, '12723', 'Telangana Express', 'Delhi', 'Hyderabad', '2026-04-01 15:00:00', '2026-04-02 20:00:00', 'AC 2 Tier', 2700.00, 90),
(43, '12723', 'Telangana Express', 'Delhi', 'Hyderabad', '2026-04-01 15:00:00', '2026-04-02 20:00:00', 'AC 3 Tier', 1900.00, 160),
(44, '12723', 'Telangana Express', 'Delhi', 'Hyderabad', '2026-04-01 15:00:00', '2026-04-02 20:00:00', 'Sleeper', 850.00, 420),
(45, '12621', 'Tamil Nadu Express', 'Delhi', 'Chennai', '2026-04-01 22:30:00', '2026-04-03 06:00:00', 'AC 2 Tier', 2900.00, 80),
(46, '12621', 'Tamil Nadu Express', 'Delhi', 'Chennai', '2026-04-01 22:30:00', '2026-04-03 06:00:00', 'AC 3 Tier', 2000.00, 150),
(47, '12621', 'Tamil Nadu Express', 'Delhi', 'Chennai', '2026-04-01 22:30:00', '2026-04-03 06:00:00', 'Sleeper', 950.00, 410),
(48, '12561', 'Swatantrata Express', 'Delhi', 'Jaynagar', '2026-04-05 20:40:00', '2026-04-06 16:00:00', 'Sleeper', 820.00, 350),
(49, '12561', 'Swatantrata Express', 'Delhi', 'Jaynagar', '2026-04-05 20:40:00', '2026-04-06 16:00:00', 'AC 3 Tier', 1850.00, 160),
(50, '12562', 'Swatantrata Express', 'Jaynagar', 'Delhi', '2026-04-06 18:20:00', '2026-04-07 12:30:00', 'AC 2 Tier', 2650.00, 90),
(51, '12190', 'Mahakaushal Express', 'Jabalpur', 'Delhi', '2026-04-05 18:20:00', '2026-04-06 08:10:00', 'Sleeper', 780.00, 310),
(52, '12190', 'Mahakaushal Express', 'Jabalpur', 'Delhi', '2026-04-05 18:20:00', '2026-04-06 08:10:00', 'AC 3 Tier', 1750.00, 140),
(53, '12191', 'Shridham Express', 'Delhi', 'Jabalpur', '2026-04-05 14:30:00', '2026-04-06 05:10:00', 'AC 2 Tier', 2400.00, 85),
(54, '12191', 'Shridham Express', 'Delhi', 'Jabalpur', '2026-04-05 14:30:00', '2026-04-06 05:10:00', 'Sleeper', 820.00, 300),
(55, '12801', 'Purushottam Express', 'Puri', 'Delhi', '2026-04-05 22:15:00', '2026-04-07 06:30:00', 'AC 3 Tier', 1950.00, 150),
(56, '12801', 'Purushottam Express', 'Puri', 'Delhi', '2026-04-05 22:15:00', '2026-04-07 06:30:00', 'Sleeper', 900.00, 380),
(57, '12802', 'Purushottam Express', 'Delhi', 'Puri', '2026-04-06 07:20:00', '2026-04-07 13:50:00', 'AC 2 Tier', 2750.00, 95),
(58, '11077', 'Jhelum Express', 'Pune', 'Jammu', '2026-04-05 17:20:00', '2026-04-07 10:40:00', 'AC 3 Tier', 2100.00, 150),
(59, '11077', 'Jhelum Express', 'Pune', 'Jammu', '2026-04-05 17:20:00', '2026-04-07 10:40:00', 'Sleeper', 980.00, 400),
(60, '11078', 'Jhelum Express', 'Jammu', 'Pune', '2026-04-06 05:30:00', '2026-04-07 22:40:00', 'AC 2 Tier', 2950.00, 85),
(61, '12791', 'Secunderabad Express', 'Hyderabad', 'Danapur', '2026-04-05 10:00:00', '2026-04-06 15:30:00', 'AC 3 Tier', 1800.00, 160),
(62, '12791', 'Secunderabad Express', 'Hyderabad', 'Danapur', '2026-04-05 10:00:00', '2026-04-06 15:30:00', 'Sleeper', 850.00, 360),
(63, '12792', 'Secunderabad Express', 'Danapur', 'Hyderabad', '2026-04-06 12:20:00', '2026-04-07 17:10:00', 'AC 2 Tier', 2600.00, 90),
(64, '12217', 'Kerala Sampark Kranti', 'Chandigarh', 'Kochi', '2026-04-05 09:30:00', '2026-04-06 20:40:00', 'AC 3 Tier', 2300.00, 170),
(65, '12217', 'Kerala Sampark Kranti', 'Chandigarh', 'Kochi', '2026-04-05 09:30:00', '2026-04-06 20:40:00', 'Sleeper', 950.00, 390),
(66, '12218', 'Kerala Sampark Kranti', 'Kochi', 'Chandigarh', '2026-04-06 06:20:00', '2026-04-07 18:30:00', 'AC 2 Tier', 3000.00, 80),
(67, '11449', 'Jabalpur Express', 'Jabalpur', 'Ahmedabad', '2026-04-05 13:40:00', '2026-04-06 06:00:00', 'Sleeper', 780.00, 320),
(68, '11449', 'Jabalpur Express', 'Jabalpur', 'Ahmedabad', '2026-04-05 13:40:00', '2026-04-06 06:00:00', 'AC 3 Tier', 1700.00, 140),
(69, '11450', 'Jabalpur Express', 'Ahmedabad', 'Jabalpur', '2026-04-06 21:30:00', '2026-04-07 13:00:00', 'AC 2 Tier', 2400.00, 85),
(70, '15631', 'Barmer Guwahati Express', 'Barmer', 'Guwahati', '2026-04-05 05:10:00', '2026-04-07 08:30:00', 'AC 3 Tier', 2600.00, 140),
(71, '15631', 'Barmer Guwahati Express', 'Barmer', 'Guwahati', '2026-04-05 05:10:00', '2026-04-07 08:30:00', 'Sleeper', 1100.00, 420),
(72, '77777', 'Final CSRF Test', 'Mumbai', 'Delhi', '2026-03-08 12:00:00', '2026-03-08 20:00:00', 'AC 1 Tier', 1500.00, 50),
(73, '77777', 'Final CSRF Test Updated', 'Mumbai', 'Delhi', '2026-03-08 12:00:00', '2026-03-08 20:00:00', 'AC 1 Tier', 1500.00, 50);

-- --------------------------------------------------------

--
-- Table structure for table `train_bookings`
--

CREATE TABLE `train_bookings` (
  `id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `train_id` int DEFAULT NULL,
  `seat_type` varchar(50) DEFAULT NULL,
  `seats_booked` int DEFAULT NULL,
  `journey_date` date DEFAULT NULL,
  `total_price` decimal(10,2) DEFAULT NULL,
  `booking_status` enum('Pending','Confirmed','Cancelled') DEFAULT NULL,
  `booking_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `name`, `email`, `password`, `role`, `phone`, `created_at`) VALUES
(1, 'Admin', 'admin@travelmate.com', 'Admin123', 'admin', '+917998765432', '2026-02-07 11:55:35'),
(2, 'Ravishankar kumar', 'root142@gmail.com', 'Ravi1234', 'user', NULL, '2026-02-07 12:28:54'),
(3, 'afs', 'ge@gmail.com', 'Ge123456', 'user', '+917998765432', '2026-03-07 11:44:54'),
(4, 'Test User', 'test@example.com', 'Testuser123', 'user', '1234567890', '2026-03-07 14:08:39'),
(5, 'Test User', 'testuser@example.com', 'Password123', 'user', '1234567890', '2026-03-07 16:27:41'),
(6, 'CSRF Tester', 'csrf@tester.com', 'Password123!', 'user', '1234567890', '2026-03-07 16:44:02'),
(7, 'Test User', 'testuser872@example.com', 'AdminPassword123', 'user', '', '2026-03-07 16:48:46'),
(8, 'Raj', 'shyam@gmail.com', 'Sh123456', 'user', '888785575', '2026-03-07 18:11:54');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `buses`
--
ALTER TABLE `buses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `bus_bookings`
--
ALTER TABLE `bus_bookings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `cabs`
--
ALTER TABLE `cabs`
  ADD PRIMARY KEY (`cab_id`);

--
-- Indexes for table `flights`
--
ALTER TABLE `flights`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `flight_bookings`
--
ALTER TABLE `flight_bookings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `hotels`
--
ALTER TABLE `hotels`
  ADD PRIMARY KEY (`hotel_id`);

--
-- Indexes for table `hotel_bookings`
--
ALTER TABLE `hotel_bookings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`review_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `route_id` (`route_id`),
  ADD KEY `fk_reviews_cab` (`cab_id`),
  ADD KEY `fk_reviews_hotel` (`hotel_id`),
  ADD KEY `fk_reviews_booking` (`booking_id`),
  ADD KEY `fk_reviews_train` (`train_id`),
  ADD KEY `fk_reviews_bus` (`bus_id`),
  ADD KEY `fk_reviews_flight` (`flight_id`);

--
-- Indexes for table `routes`
--
ALTER TABLE `routes`
  ADD PRIMARY KEY (`route_id`);

--
-- Indexes for table `trains`
--
ALTER TABLE `trains`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `train_bookings`
--
ALTER TABLE `train_bookings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `buses`
--
ALTER TABLE `buses`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `bus_bookings`
--
ALTER TABLE `bus_bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cabs`
--
ALTER TABLE `cabs`
  MODIFY `cab_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `flights`
--
ALTER TABLE `flights`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `flight_bookings`
--
ALTER TABLE `flight_bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hotels`
--
ALTER TABLE `hotels`
  MODIFY `hotel_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hotel_bookings`
--
ALTER TABLE `hotel_bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `review_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `routes`
--
ALTER TABLE `routes`
  MODIFY `route_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `trains`
--
ALTER TABLE `trains`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=74;

--
-- AUTO_INCREMENT for table `train_bookings`
--
ALTER TABLE `train_bookings`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

-- --------------------------------------------------------

--
-- Structure for view `top_rated_routes`
--
DROP TABLE IF EXISTS `top_rated_routes`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `top_rated_routes`  AS SELECT `r`.`route_id` AS `route_id`, `r`.`source` AS `source`, `r`.`destination` AS `destination`, round(avg(`rev`.`rating`),2) AS `average_rating` FROM (`routes` `r` join `reviews` `rev` on((`r`.`route_id` = `rev`.`route_id`))) GROUP BY `r`.`route_id`, `r`.`source`, `r`.`destination` ORDER BY `average_rating` DESC ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_bus` FOREIGN KEY (`bus_id`) REFERENCES `buses` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_cab` FOREIGN KEY (`cab_id`) REFERENCES `cabs` (`cab_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_flight` FOREIGN KEY (`flight_id`) REFERENCES `flights` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_hotel` FOREIGN KEY (`hotel_id`) REFERENCES `hotels` (`hotel_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_train` FOREIGN KEY (`train_id`) REFERENCES `trains` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`route_id`) REFERENCES `routes` (`route_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
