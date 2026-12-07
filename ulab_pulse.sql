-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 07, 2026 at 07:12 PM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.5.13

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ulab_pulse`
--

-- --------------------------------------------------------

--
-- Table structure for table `clubs`
--

CREATE TABLE `clubs` (
  `club_id` int(11) NOT NULL,
  `club_name` varchar(120) NOT NULL,
  `description` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `clubs`
--

INSERT INTO `clubs` (`club_id`, `club_name`, `description`) VALUES
(1, 'ULAB Business Club', 'ব্যবসায়িক নেটওয়ার্কিং, গ্রুমিং ও উদ্যোক্তা বিষয়ক কার্যক্রম।'),
(2, 'ULAB Computer Programming Club', 'প্রোগ্রামিং, টেকনোলজি ও প্রজেক্টভিত্তিক শেখা।'),
(3, 'ULAB Field Sports Club', 'বিভিন্ন ইনডোর ও আউটডোর খেলাধুলা এবং টুর্নামেন্ট।'),
(4, 'ULAB Film Club', 'চলচ্চিত্র নির্মাণ ও সিনেমা সংস্কৃতি চর্চা।'),
(5, 'ULAB Language Club', 'ইংরেজি ভাষা দক্ষতা উন্নয়ন, ওয়ার্কশপ ও সৃজনশীল আয়োজন।'),
(6, 'ULAB Media Club', 'গণমাধ্যম ও যোগাযোগ বিষয়ক কার্যক্রম।'),
(7, 'ULAB Nutrition and Wellness Club', 'পুষ্টি, মানসিক স্বাস্থ্য ও শারীরিক সুস্থতা নিয়ে সচেতনতা ও কার্যক্রম।'),
(8, 'ULAB Shangskriti Shangshad', 'সাংস্কৃতিক অনুষ্ঠান ও চর্চা।'),
(9, 'ULAB Social Welfare Club', 'সমাজসেবা ও কমিউনিটি উন্নয়নমূলক উদ্যোগ।'),
(10, 'Theatre ULAB', 'নাট্যচর্চা, অভিনয় ও সামাজিক সচেতনতামূলক প্রযোজনা।'),
(11, 'ULAB Sustainable Development Club (USDC)', 'টেকসই উন্নয়ন, পরিবেশ ও গ্রিন ইনিশিয়েটিভ।'),
(12, 'ULAB YES Club', 'সুশাসন, নৈতিকতা ও দুর্নীতিবিরোধী সচেতনতা।'),
(13, 'ULAB Literary Society', 'সাহিত্যচর্চা ও বিভিন্ন জ্ঞানভিত্তিক আলোচনা।'),
(14, 'ULAB Rotaract Club', 'নেতৃত্ব বিকাশ ও কমিউনিটি সার্ভিস।'),
(15, 'ULAB Model United Nations Association', 'মডেল ইউএন সেশন, কূটনীতি ও পাবলিক স্পিকিং।'),
(16, 'ULAB Digital Marketing Club (UDMC)', 'ডিজিটাল মার্কেটিং, এসইও, কনটেন্ট ও সোশ্যাল মিডিয়া স্কিল।'),
(17, 'ULAB 1971 History Club', '১৯৭১-এর মুক্তিযুদ্ধ ও জাতীয় ইতিহাস চর্চা।'),
(18, 'ULAB Kaleidoscope Club', 'বৈচিত্র্য, সহনশীলতা ও বহুত্ববাদ বিষয়ক কার্যক্রম।'),
(19, 'ULAB Adventure Club', 'ট্রেকিং, ক্যাম্পিং, আউটডোর স্কিল ও প্রকৃতি ভ্রমণ।');

-- --------------------------------------------------------

--
-- Table structure for table `events`
--

CREATE TABLE `events` (
  `event_id` int(11) NOT NULL,
  `club_id` int(11) NOT NULL,
  `title` varchar(150) NOT NULL,
  `category` enum('Tech','Culture','Career','Sports','Workshop') NOT NULL,
  `description` text NOT NULL,
  `event_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `venue` varchar(120) NOT NULL,
  `total_seats` int(11) NOT NULL,
  `event_type` enum('Individual','Team') DEFAULT 'Individual',
  `min_team_size` int(11) DEFAULT 1,
  `max_team_size` int(11) DEFAULT 1,
  `resource_link` varchar(255) DEFAULT NULL,
  `created_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `events`
--

INSERT INTO `events` (`event_id`, `club_id`, `title`, `category`, `description`, `event_date`, `start_time`, `end_time`, `venue`, `total_seats`, `event_type`, `min_team_size`, `max_team_size`, `resource_link`, `created_by`) VALUES
(1, 2, 'ULAB Hackathon 2027', 'Tech', '12 hours, real problems, free food. Teams of 3-4 build prototypes judged by industry mentors.', '2026-12-10', '10:00:00', '18:00:00', 'Permanent Campus Auditorium, Level 8', 80, 'Team', 3, 4, NULL, 1),
(2, 1, 'Resume & LinkedIn Clinic', 'Career', 'Bring your CV and get live feedback from alumni working in Dhaka top firms.', '2026-12-12', '15:00:00', '17:00:00', 'Room 701, Permanent Campus', 40, 'Individual', 1, 1, NULL, 1),
(3, 3, 'Intra-ULAB Football Cup', 'Sports', 'Department vs department. Register as a spectator and get your supporter band.', '2026-12-15', '16:30:00', '19:00:00', 'Permanent Campus Playground', 120, 'Individual', 1, 1, NULL, 1),
(4, 8, 'Pohela Boishakh Cultural Night', 'Culture', 'Music, dance and poetry celebrating Bangla heritage with student performers.', '2026-12-19', '18:00:00', '21:00:00', 'Open Stage, Permanent Campus', 200, 'Individual', 1, 1, NULL, 1),
(5, 2, 'Intro to React Workshop', 'Workshop', 'Hands-on session: build and deploy your first React app. Bring a laptop.', '2026-12-23', '11:00:00', '13:30:00', 'Lab 504, Permanent Campus', 30, 'Individual', 1, 1, NULL, 1),
(6, 2, 'AI & the Future of Work Seminar', 'Tech', 'Industry speakers on how AI is changing software careers in Bangladesh.', '2026-12-28', '14:00:00', '16:00:00', 'Seminar Hall, Permanent Campus', 150, 'Individual', 1, 1, NULL, 1);

-- --------------------------------------------------------

--
-- Table structure for table `registrations`
--

CREATE TABLE `registrations` (
  `reg_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `team_name` varchar(80) DEFAULT NULL,
  `status` enum('confirmed','waitlisted','cancelled') DEFAULT 'confirmed',
  `qr_token` varchar(64) NOT NULL,
  `checked_in` tinyint(1) DEFAULT 0,
  `registered_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `registrations`
--

INSERT INTO `registrations` (`reg_id`, `event_id`, `user_id`, `team_name`, `status`, `qr_token`, `checked_in`, `registered_at`) VALUES
(1, 6, 4, NULL, 'confirmed', 'B46EF3DBD35D', 0, '2026-12-07 18:03:50'),
(2, 6, 1, NULL, 'confirmed', '5AE3FF1D25D6', 0, '2026-12-07 18:08:29');

-- --------------------------------------------------------

--
-- Table structure for table `student_routines`
--

CREATE TABLE `student_routines` (
  `routine_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `course_code` varchar(20) NOT NULL,
  `day_of_week` enum('Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `student_routines`
--

INSERT INTO `student_routines` (`routine_id`, `user_id`, `course_code`, `day_of_week`, `start_time`, `end_time`) VALUES
(1, 4, 'CSE3120', 'Tuesday', '13:40:00', '15:00:00'),
(2, 1, 'CSE3120', 'Tuesday', '13:40:00', '15:14:00');

-- --------------------------------------------------------

--
-- Table structure for table `teammate_posts`
--

CREATE TABLE `teammate_posts` (
  `post_id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `skills_offered` varchar(150) NOT NULL,
  `skills_needed` varchar(150) NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `ulab_id` varchar(15) NOT NULL,
  `email` varchar(100) NOT NULL,
  `department` enum('CSE','EEE','BBA','MSJ','English','Bangla','ESS') NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('student','organizer') DEFAULT 'student',
  `pulse_points` int(11) DEFAULT 0,
  `privacy_consent` tinyint(1) DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `ulab_id`, `email`, `department`, `password_hash`, `role`, `pulse_points`, `privacy_consent`, `created_at`) VALUES
(1, 'Rafia Haque Arpita', '223014206', 'rafia.haque.cse@ulab.edu.bd', 'CSE', '$2y$12$6DOhKy6Yv8J9dqY2S9bn0eK1U/k8F0fJifsXR2HJln3TWDl5L2eHK', 'organizer', 130, 1, '2026-12-07 17:04:26'),
(3, 'ULAB Student (223)', '223', '223@ulab.edu.bd', 'CSE', '$2y$12$S2elayfaCNND.yI6zbwRb.heFgzcTDSRh0HI9FTAHgeJPjSHM/8KS', 'organizer', 0, 1, '2026-12-07 17:56:42'),
(4, 'ULAB Student (nnnnn)', 'nnnnn', 'nnnnn@ulab.edu.bd', 'CSE', '$2y$12$nRrg0mniIneHxUCm9O43Huz.ycuw7o8Zmy3lXYuxLvR.cS8drr91.', 'organizer', 10, 1, '2026-12-07 17:57:04');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `clubs`
--
ALTER TABLE `clubs`
  ADD PRIMARY KEY (`club_id`),
  ADD UNIQUE KEY `club_name` (`club_name`);

--
-- Indexes for table `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`event_id`),
  ADD KEY `club_id` (`club_id`),
  ADD KEY `created_by` (`created_by`);

--
-- Indexes for table `registrations`
--
ALTER TABLE `registrations`
  ADD PRIMARY KEY (`reg_id`),
  ADD UNIQUE KEY `qr_token` (`qr_token`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `student_routines`
--
ALTER TABLE `student_routines`
  ADD PRIMARY KEY (`routine_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `teammate_posts`
--
ALTER TABLE `teammate_posts`
  ADD PRIMARY KEY (`post_id`),
  ADD KEY `event_id` (`event_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `ulab_id` (`ulab_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `clubs`
--
ALTER TABLE `clubs`
  MODIFY `club_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `events`
--
ALTER TABLE `events`
  MODIFY `event_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `registrations`
--
ALTER TABLE `registrations`
  MODIFY `reg_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `student_routines`
--
ALTER TABLE `student_routines`
  MODIFY `routine_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `teammate_posts`
--
ALTER TABLE `teammate_posts`
  MODIFY `post_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `events`
--
ALTER TABLE `events`
  ADD CONSTRAINT `events_ibfk_1` FOREIGN KEY (`club_id`) REFERENCES `clubs` (`club_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `events_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `registrations`
--
ALTER TABLE `registrations`
  ADD CONSTRAINT `registrations_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `registrations_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `student_routines`
--
ALTER TABLE `student_routines`
  ADD CONSTRAINT `student_routines_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;

--
-- Constraints for table `teammate_posts`
--
ALTER TABLE `teammate_posts`
  ADD CONSTRAINT `teammate_posts_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `teammate_posts_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
