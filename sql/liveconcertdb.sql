

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `liveconcertdb`
--

-- --------------------------------------------------------

--
-- Table structure for table `access_logs`
--

CREATE TABLE `access_logs` (
  `id_access_log` int(11) NOT NULL,
  `users_id_user` int(11) NOT NULL,
  `live_streams_id_stream` int(11) NOT NULL,
  `access_granted_at` datetime DEFAULT current_timestamp(),
  `access_expires_at` datetime NOT NULL,
  `payment_id` int(11) NOT NULL,
  `access_status` enum('active','expired','revoked') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `artists`
--

CREATE TABLE `artists` (
  `id_artist` int(11) NOT NULL,
  `users_id_user` int(11) NOT NULL,
  `artist_name` varchar(100) NOT NULL,
  `genre` varchar(100) NOT NULL,
  `verified` tinyint(1) DEFAULT 0,
  `banner_image` varchar(255) DEFAULT 'default_banner.jpg'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `artists`
--

INSERT INTO `artists` (`id_artist`, `users_id_user`, `artist_name`, `genre`, `verified`, `banner_image`) VALUES
(1, 2, 'The Rockers', 'Rock', 1, 'default_banner.jpg'),
(2, 4, 'Melanie Martinez', 'pop', 0, 'default_banner.jpg'),
(3, 5, 'Fav17', 'RockPop', 0, 'default_banner.jpg'),
(4, 6, 'Los Bandalos Chinos', 'RockPop', 0, 'uploads/banners/banner_4_1780984143.jpeg');

-- --------------------------------------------------------

--
-- Table structure for table `chat_messages`
--

CREATE TABLE `chat_messages` (
  `id_message` int(11) NOT NULL,
  `message` text NOT NULL,
  `sent_at` datetime DEFAULT current_timestamp(),
  `live_streams_id_stream` int(11) NOT NULL,
  `users_id_user` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `follows`
--

CREATE TABLE `follows` (
  `id_follow` int(11) NOT NULL,
  `followed_at` datetime DEFAULT current_timestamp(),
  `artists_id_artist` int(11) NOT NULL,
  `users_id_user` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `follows`
--

INSERT INTO `follows` (`id_follow`, `followed_at`, `artists_id_artist`, `users_id_user`) VALUES
(1, '2026-06-08 23:28:10', 1, 3),
(2, '2026-06-08 23:31:54', 3, 3),
(3, '2026-06-08 23:56:58', 4, 3),
(4, '2026-06-09 00:33:54', 4, 7);

-- --------------------------------------------------------

--
-- Table structure for table `live_streams`
--

CREATE TABLE `live_streams` (
  `id_stream` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `start_time` datetime DEFAULT NULL,
  `end_time` datetime DEFAULT NULL,
  `stream_url` varchar(500) NOT NULL,
  `cover_image` varchar(500) DEFAULT NULL,
  `status` enum('upcoming','live','ended') DEFAULT 'upcoming',
  `views` int(11) DEFAULT 0,
  `stream_key` varchar(50) NOT NULL,
  `artists_id_artist` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `live_streams`
--

INSERT INTO `live_streams` (`id_stream`, `title`, `description`, `start_time`, `end_time`, `stream_url`, `cover_image`, `status`, `views`, `stream_key`, `artists_id_artist`) VALUES
(1, 'Concierto en vivo desde el estudio', 'Disfruta del mejor rock', '2026-06-08 13:47:22', '2026-06-08 15:47:22', 'https://test-streams.mux.dev/x36xhzz/x36xhzz.m3u8', NULL, 'live', 0, '', 1),
(2, 'cry baby', 'holi prueba', '2026-06-09 04:52:49', '2026-06-09 06:52:49', 'https://www.youtube.com/watch?v=v742oCBECdQ&amp;list=RDv742oCBECdQ&amp;start_radio=1', NULL, 'ended', 0, '', 2),
(3, 'PRUEBA', 'HG', '2026-06-09 05:15:21', '2026-06-09 07:15:21', 'https://www.youtube.com/watch?v=v742oCBECdQ&amp;list=RDv742oCBECdQ&amp;start_radio=1', 'uploads/streams/stream_1780974921_c1b5e7e4.jpg', 'ended', 0, '', 2),
(4, '12345678', 'SDFGHJKL;', '2026-06-09 08:29:03', '2026-06-09 10:29:03', 'https://www.youtube.com/watch?v=v742oCBECdQ&amp;list=RDv742oCBECdQ&amp;start_radio=1', 'uploads/streams/stream_1780986543_8d3b14b9.jpg', 'live', 3, '313d117ebe885730', 4);

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id_payment` int(11) NOT NULL,
  `users_id_user` int(11) NOT NULL,
  `subscription_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_date` datetime DEFAULT current_timestamp(),
  `payment_status` enum('pending','completed','failed') DEFAULT 'pending',
  `payment_method_id` int(11) NOT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `payment_type` enum('subscription','one_time') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `payment_methods`
--

CREATE TABLE `payment_methods` (
  `id_payment_method` int(11) NOT NULL,
  `users_id_user` int(11) NOT NULL,
  `card_last4` varchar(4) NOT NULL,
  `card_brand` varchar(50) NOT NULL,
  `expiry_month` int(11) NOT NULL,
  `expiry_year` int(11) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `card_holder_name` varchar(100) NOT NULL DEFAULT 'Usuario',
  `is_default` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `payment_methods`
--

INSERT INTO `payment_methods` (`id_payment_method`, `users_id_user`, `card_last4`, `card_brand`, `expiry_month`, `expiry_year`, `is_active`, `created_at`, `card_holder_name`, `is_default`) VALUES
(1, 3, '3456', 'Visa', 12, 2029, 1, '2026-06-09 00:18:21', 'vale', 1),
(2, 7, '4562', 'Visa', 2, 2028, 1, '2026-06-09 00:31:21', 'ALE', 1);

-- --------------------------------------------------------

--
-- Table structure for table `posts`
--

CREATE TABLE `posts` (
  `id_post` int(11) NOT NULL,
  `content` text NOT NULL,
  `media_url` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `artists_id_artist` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `subscriptions`
--

CREATE TABLE `subscriptions` (
  `id_subscription` int(11) NOT NULL,
  `plan_type` enum('monthly','yearly') NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('active','expired','cancelled') DEFAULT 'active',
  `users_id_user` int(11) NOT NULL,
  `payment_method_id` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `subscriptions`
--

INSERT INTO `subscriptions` (`id_subscription`, `plan_type`, `start_date`, `end_date`, `status`, `users_id_user`, `payment_method_id`) VALUES
(1, 'monthly', '2026-06-08', '2026-07-08', 'active', 1, NULL),
(2, 'yearly', '2026-06-09', '2027-06-09', 'active', 3, NULL),
(3, 'monthly', '2026-06-09', '2026-07-09', 'active', 7, 2);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id_user` int(11) NOT NULL,
  `username` varchar(30) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('fan','artist') NOT NULL,
  `profile_picture` varchar(255) DEFAULT 'default.jpg',
  `bio` text DEFAULT NULL,
  `birth_date` date DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id_user`, `username`, `email`, `password_hash`, `role`, `profile_picture`, `bio`, `birth_date`, `created_at`) VALUES
(1, 'rockfan', 'fan@example.com', 'pass123', 'fan', 'default.jpg', 'Amante del rock en vivo', NULL, '2026-06-08 13:47:22'),
(2, 'rockstar', 'artist@example.com', 'pass123', 'artist', 'default.jpg', 'Músico profesional de rock', NULL, '2026-06-08 13:47:22'),
(3, 'valeleuwu28', 'valele@gmail.com', '$2y$10$S9DCBl0THOS2L7j.oKeqHuXwTInUdpeHlA5aWo7ilqcx0sFcxMmnu', 'fan', 'uploads/avatars/avatar_3_1780984651.jpeg', 'sdx', NULL, '2026-06-08 14:32:45'),
(4, 'Melanie Martinez', 'melanie@gmail.com', '$2y$10$ZKUTRyCnj.TzFADrfqnjuOncuKWdcPzujsxlGJLh.n8OuDDcggBFW', 'artist', 'uploads/avatars/avatar_4_1780987025.png', 'hola', NULL, '2026-06-08 20:38:15'),
(5, 'Fabian67', 'fabian@gmail.com', '$2y$10$9EO6YQ7C2knQ258GY2AJeOtS.WEcEfYFvINIsnN7mxe4WLSFiDIXO', 'artist', 'default.jpg', 'me gusta la musica xd', NULL, '2026-06-08 22:22:49'),
(6, 'BACHI', 'bach@gmail.com', '$2y$10$pdj47r.bAuIqwrat4qvbauEsj0415seS7qUK3lhdKoR2J2SARkGSi', 'artist', 'uploads/avatars/avatar_6a27a664bc1b4_1780983396.jpg', '', NULL, '2026-06-08 23:36:36'),
(7, 'ale', 'ale@gmail.com', '$2y$10$pb8uJ9s..VPxYMSO6trQ2.PrvKmy5Th.6t7fxsOX1dPCD41NXjc2e', 'fan', 'uploads/avatars/avatar_6a27b22e0f5c8_1780986414.jpeg', 'amo a mi ratona', '2003-07-17', '2026-06-09 00:26:54');

-- --------------------------------------------------------

--
-- Table structure for table `vod_videos`
--

CREATE TABLE `vod_videos` (
  `id_vod_video` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `video_url` varchar(500) NOT NULL,
  `views` int(11) NOT NULL DEFAULT 0,
  `cover_image` varchar(500) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `artists_id_artist` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `vod_videos`
--

INSERT INTO `vod_videos` (`id_vod_video`, `title`, `description`, `video_url`, `views`, `cover_image`, `created_at`, `artists_id_artist`) VALUES
(1, 'Rock Fest 2025 - Grabación completa', 'El mejor festival del año', 'https://test-streams.mux.dev/x36xhzz/x36xhzz.m3u8', 0, NULL, '2026-06-08 13:47:22', 1),
(2, 'CRY BABY', 'pruebita', 'https://www.youtube.com/watch?v=v742oCBECdQ&amp;list=RDv742oCBECdQ&amp;start_radio=1', 0, 'uploads/vods/vod_1780974340_34de0a02.jpeg', '2026-06-08 21:05:40', 2),
(3, 'fabis', 'sadas', 'https://www.youtube.com/watch?v=ay1wB-2npMQ&amp;list=RDay1wB-2npMQ&amp;start_radio=1', 0, 'uploads/streams/vod_cover_1780979314_dcfbdb1d.png', '2026-06-08 22:28:34', 3),
(5, 'prueba', '', 'uploads/videos_direct/6a28d23d3b114_lv_7542157978250579253_202510052144321.mp4', 1, 'uploads/streams/vod_cover_1781060157_ae8eb10b.jpg', '2026-06-09 20:55:57', 2);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `access_logs`
--
ALTER TABLE `access_logs`
  ADD PRIMARY KEY (`id_access_log`),
  ADD KEY `users_id_user` (`users_id_user`),
  ADD KEY `live_streams_id_stream` (`live_streams_id_stream`),
  ADD KEY `payment_id` (`payment_id`);

--
-- Indexes for table `artists`
--
ALTER TABLE `artists`
  ADD PRIMARY KEY (`id_artist`),
  ADD KEY `users_id_user` (`users_id_user`);

--
-- Indexes for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD PRIMARY KEY (`id_message`),
  ADD KEY `live_streams_id_stream` (`live_streams_id_stream`),
  ADD KEY `users_id_user` (`users_id_user`);

--
-- Indexes for table `follows`
--
ALTER TABLE `follows`
  ADD PRIMARY KEY (`id_follow`),
  ADD UNIQUE KEY `unique_follow` (`users_id_user`,`artists_id_artist`),
  ADD KEY `artists_id_artist` (`artists_id_artist`);

--
-- Indexes for table `live_streams`
--
ALTER TABLE `live_streams`
  ADD PRIMARY KEY (`id_stream`),
  ADD KEY `artists_id_artist` (`artists_id_artist`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id_payment`),
  ADD UNIQUE KEY `transaction_id` (`transaction_id`),
  ADD KEY `users_id_user` (`users_id_user`),
  ADD KEY `subscription_id` (`subscription_id`),
  ADD KEY `payment_method_id` (`payment_method_id`);

--
-- Indexes for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD PRIMARY KEY (`id_payment_method`),
  ADD KEY `users_id_user` (`users_id_user`);

--
-- Indexes for table `posts`
--
ALTER TABLE `posts`
  ADD PRIMARY KEY (`id_post`),
  ADD KEY `artists_id_artist` (`artists_id_artist`);

--
-- Indexes for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD PRIMARY KEY (`id_subscription`),
  ADD KEY `users_id_user` (`users_id_user`),
  ADD KEY `payment_method_id` (`payment_method_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id_user`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vod_videos`
--
ALTER TABLE `vod_videos`
  ADD PRIMARY KEY (`id_vod_video`),
  ADD KEY `artists_id_artist` (`artists_id_artist`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `access_logs`
--
ALTER TABLE `access_logs`
  MODIFY `id_access_log` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `artists`
--
ALTER TABLE `artists`
  MODIFY `id_artist` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `chat_messages`
--
ALTER TABLE `chat_messages`
  MODIFY `id_message` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `follows`
--
ALTER TABLE `follows`
  MODIFY `id_follow` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `live_streams`
--
ALTER TABLE `live_streams`
  MODIFY `id_stream` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id_payment` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `payment_methods`
--
ALTER TABLE `payment_methods`
  MODIFY `id_payment_method` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `posts`
--
ALTER TABLE `posts`
  MODIFY `id_post` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `subscriptions`
--
ALTER TABLE `subscriptions`
  MODIFY `id_subscription` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id_user` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `vod_videos`
--
ALTER TABLE `vod_videos`
  MODIFY `id_vod_video` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `access_logs`
--
ALTER TABLE `access_logs`
  ADD CONSTRAINT `access_logs_ibfk_1` FOREIGN KEY (`users_id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `access_logs_ibfk_2` FOREIGN KEY (`live_streams_id_stream`) REFERENCES `live_streams` (`id_stream`) ON DELETE CASCADE,
  ADD CONSTRAINT `access_logs_ibfk_3` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id_payment`) ON DELETE CASCADE;

--
-- Constraints for table `artists`
--
ALTER TABLE `artists`
  ADD CONSTRAINT `artists_ibfk_1` FOREIGN KEY (`users_id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `chat_messages`
--
ALTER TABLE `chat_messages`
  ADD CONSTRAINT `chat_messages_ibfk_1` FOREIGN KEY (`live_streams_id_stream`) REFERENCES `live_streams` (`id_stream`) ON DELETE CASCADE,
  ADD CONSTRAINT `chat_messages_ibfk_2` FOREIGN KEY (`users_id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `follows`
--
ALTER TABLE `follows`
  ADD CONSTRAINT `follows_ibfk_1` FOREIGN KEY (`artists_id_artist`) REFERENCES `artists` (`id_artist`) ON DELETE CASCADE,
  ADD CONSTRAINT `follows_ibfk_2` FOREIGN KEY (`users_id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `live_streams`
--
ALTER TABLE `live_streams`
  ADD CONSTRAINT `live_streams_ibfk_1` FOREIGN KEY (`artists_id_artist`) REFERENCES `artists` (`id_artist`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`users_id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`subscription_id`) REFERENCES `subscriptions` (`id_subscription`) ON DELETE SET NULL,
  ADD CONSTRAINT `payments_ibfk_3` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id_payment_method`);

--
-- Constraints for table `payment_methods`
--
ALTER TABLE `payment_methods`
  ADD CONSTRAINT `payment_methods_ibfk_1` FOREIGN KEY (`users_id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE;

--
-- Constraints for table `posts`
--
ALTER TABLE `posts`
  ADD CONSTRAINT `posts_ibfk_1` FOREIGN KEY (`artists_id_artist`) REFERENCES `artists` (`id_artist`) ON DELETE CASCADE;

--
-- Constraints for table `subscriptions`
--
ALTER TABLE `subscriptions`
  ADD CONSTRAINT `subscriptions_ibfk_1` FOREIGN KEY (`users_id_user`) REFERENCES `users` (`id_user`) ON DELETE CASCADE,
  ADD CONSTRAINT `subscriptions_ibfk_2` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id_payment_method`),
  ADD CONSTRAINT `subscriptions_ibfk_3` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id_payment_method`),
  ADD CONSTRAINT `subscriptions_ibfk_4` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`id_payment_method`);

--
-- Constraints for table `vod_videos`
--
ALTER TABLE `vod_videos`
  ADD CONSTRAINT `vod_videos_ibfk_1` FOREIGN KEY (`artists_id_artist`) REFERENCES `artists` (`id_artist`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
