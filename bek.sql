-- phpMyAdmin SQL Dump
-- version 5.2.1-1.el8
-- https://www.phpmyadmin.net/
--
-- Хост: localhost
-- Время создания: Янв 05 2026 г., 18:33
-- Версия сервера: 10.6.23-MariaDB-cll-lve
-- Версия PHP: 7.2.24

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `jiz768_salom`
--

-- --------------------------------------------------------

--
-- Структура таблицы `active_sessions`
--

CREATE TABLE `active_sessions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `started_at` datetime NOT NULL,
  `last_activity` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `active_sessions`
--

INSERT INTO `active_sessions` (`id`, `user_id`, `test_id`, `started_at`, `last_activity`) VALUES
(20, 16, 37, '2026-01-04 21:56:21', '2026-01-04 21:56:21');

-- --------------------------------------------------------

--
-- Структура таблицы `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `news`
--

CREATE TABLE `news` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `content` text NOT NULL,
  `image_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `news`
--

INSERT INTO `news` (`id`, `title`, `content`, `image_url`, `created_at`) VALUES
(1, 'Milliy sertifikat imtihonlari uchun yangi testlar yuklandi', 'Endilikda platformamizda A2, B1 va B2 darajalari uchun amaliy testlar mavjud. Har bir test real imtihon shaklida tuzilgan.', 'https://images.unsplash.com/photo-1596495577886-d920f1fb7238?auto=format&fit=crop&q=80&w=800', '2026-01-04 19:23:57'),
(2, 'Listening bo‘limi uchun audio testlar qo‘shildi', 'Tinglab tushunish (Listening) bo‘limi uchun yangi audio fayllar yuklandi. Endi siz milliy sertifikat imtihonining barcha formatini mashq qilishingiz mumkin.', 'https://images.unsplash.com/photo-1522202176988-66273c2fd55f?auto=format&fit=crop&q=80&w=800', '2026-01-04 19:23:57'),
(3, 'AI yordamida test tahlil qilish tizimi ishga tushdi', 'Sun’iy intellekt yordamida siz bajargan testlar avtomatik baholanadi va zaif tomonlaringiz tahlil qilinadi.', 'https://images.unsplash.com/photo-1504384308090-c894fdcc538d?auto=format&fit=crop&q=80&w=800', '2026-01-04 19:23:57'),
(4, 'Yangi “Speaking Practice” bo‘limi ochildi', 'Speaking mashqlarida siz o‘z ovozingizni yozib, platforma orqali baholatishingiz mumkin. Natija darhol ko‘rsatiladi.', 'https://images.unsplash.com/photo-1503676260728-1c00da094a0b?auto=format&fit=crop&q=80&w=800', '2026-01-04 19:23:57'),
(5, 'Yanvar oyida 20% chegirma e’lon qilindi', 'Faol foydalanuvchilar uchun barcha premium test paketlariga 20% chegirma. Chegirma faqat 31-yanvargacha amal qiladi.', 'https://images.unsplash.com/photo-1584697964194-282f0a1cbd3c?auto=format&fit=crop&q=80&w=800', '2026-01-04 19:23:57');

-- --------------------------------------------------------

--
-- Структура таблицы `payments`
--

CREATE TABLE `payments` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `transaction_id` varchar(255) DEFAULT NULL,
  `status` enum('pending','success','failed') DEFAULT 'pending',
  `payment_system` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `questions`
--

CREATE TABLE `questions` (
  `id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `option_a` varchar(255) DEFAULT NULL,
  `option_b` varchar(255) DEFAULT NULL,
  `option_c` varchar(255) DEFAULT NULL,
  `option_d` varchar(255) DEFAULT NULL,
  `correct_option` varchar(10) NOT NULL,
  `difficulty` float DEFAULT 0 COMMENT 'Rash modeli logit qiymati (-3 dan +3 gacha)',
  `type` enum('multiple_choice','text_input') DEFAULT 'multiple_choice',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `questions`
--

INSERT INTO `questions` (`id`, `test_id`, `question_text`, `image_path`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `difficulty`, `type`, `created_at`, `updated_at`) VALUES
(1, 32, '<p>s</p>', '', 'a', 'b', 'c', 'd', '', 0, 'multiple_choice', '2025-12-19 13:02:39', NULL),
(2, 32, '<p>s</p>', '', 'a', 'b', 'c', 'd', 'b', 0, 'multiple_choice', '2025-12-19 13:02:49', NULL),
(3, 32, '<p>s</p>', '', 'a', 'b', 'c', 'd', 'a', 0, 'multiple_choice', '2025-12-19 13:05:32', NULL),
(9, 29, '<p><img src=\"data:image/png;base64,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\" data-filename=\"image.png\" style=\"width: 376.974px;\"><br></p>', '', 'A', 'B', 'C', 'D', 'b', 0, 'multiple_choice', '2025-12-25 20:47:18', NULL),
(11, 29, '<p>Salomcha</p>', '', NULL, NULL, NULL, NULL, 'bb', 0, 'text_input', '2025-12-25 20:51:59', '2026-01-03 11:38:49'),
(14, 34, '<p>aaa</p>', '', 'a', 'b', 'c', 'd', 'b', 0, 'multiple_choice', '2026-01-02 14:14:46', NULL),
(15, 35, 'a', NULL, 'a', 'b', 'c', 'd', 'a', 0, 'multiple_choice', '2026-01-03 10:01:19', '2026-01-03 10:01:19'),
(17, 38, '<p><img src=\"data:image/png;base64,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\" data-filename=\"image.png\" style=\"width: 375.384px;\"><br></p>', 'uploads/q_69594bd51db6e0.57248417.png', '16', '15', '12', '31', 'b', 0, 'multiple_choice', '2026-01-03 20:03:17', NULL),
(18, 38, '<p><br></p>', 'uploads/q_69594c19d6b206.85057887.png', '3,1(3)', '3,1(2)', '2,1(3)', '2,1(2)', 'b', 0, 'multiple_choice', '2026-01-03 20:04:25', NULL),
(19, 38, '<p>Do‘kon 3 kunda jami 175 kg kartoshka sotdi. Agar ikkinchi kun uchinchi kunga nisbatan 1,5 marta ko‘p,\r\nbirinchi kun esa ikkinchi kunga nisbatan 2,4 marta kam kartoshka sotgan bo‘lsa, do‘kon birinchi kun\r\nnecha kilogramm kartoshka sotgan?</p>', '', '35', '44', '56', '27', 'c', 0, 'multiple_choice', '2026-01-03 20:05:14', NULL),
(20, 38, '<p>Xonaga eni hamda bo‘yi 2,4 m va 4 m bo‘lgan gilam to‘shalgan. Agar xonaning eni hamda bo‘yi 4 m va\r\n6 m bo‘lsa, xona yuzining necha foizini gilam egallagan?</p>', '', '55', '40', '60', '45', 'a', 0, 'multiple_choice', '2026-01-03 20:05:49', NULL),
(21, 38, '<p><br></p>', 'uploads/q_69594c96df4de0.30890711.png', '7', '14', '11', '22', 'a', 0, 'multiple_choice', '2026-01-03 20:06:30', NULL),
(22, 38, '<p><br></p>', 'uploads/q_69594ccf204666.39889692.png', 'a<b<c', 'c<b<a', 'b<a<c', 'c<a<b', 'c', 0, 'multiple_choice', '2026-01-03 20:07:27', NULL),
(23, 38, '<p><br></p>', 'uploads/q_69594d1dd9c531.15904359.png', '25', '35', '30', '20', 'c', 0, 'multiple_choice', '2026-01-03 20:08:45', NULL),
(24, 38, '<p><br></p>', 'uploads/q_69594d4dbab669.43812791.png', '8 yoki 16', '6 yoki 36', '2 yoki 32', '4 yoki 64', 'b', 0, 'multiple_choice', '2026-01-03 20:09:33', NULL),
(25, 38, '<p><br></p>', 'uploads/q_69594d782d1248.73523899.png', '35', '25', '30', '40', 'c', 0, 'multiple_choice', '2026-01-03 20:10:16', NULL),
(26, 38, '<p><br></p>', 'uploads/q_69594da72e8d31.27921601.png', '288', '48', '−48', '144', 'c', 0, 'multiple_choice', '2026-01-03 20:11:03', NULL),
(27, 38, '<p>Tenglama nechta haqiqiy ildizga ega?</p>', 'uploads/q_69594e05cac047.22934376.png', NULL, NULL, NULL, NULL, '3', 0, 'text_input', '2026-01-03 20:12:37', NULL),
(28, 38, '<p>Tenglamaning haqiqiy ildizlari ko‘paytmasini toping.</p><p><br></p>', 'uploads/q_69594e400af8d9.18077388.png', NULL, NULL, NULL, NULL, '3', 0, 'text_input', '2026-01-03 20:13:36', NULL),
(30, 37, '<p>dew</p>', '', 'a', 'b', 'c', 'd', 'b', 0, 'multiple_choice', '2026-01-04 20:55:20', NULL),
(32, 37, '<p>aaaa</p>', '', NULL, NULL, NULL, NULL, 'x', 0, 'text_input', '2026-01-04 21:05:36', NULL),
(33, 35, '<p>salom</p>', '', NULL, NULL, NULL, NULL, '\\ln\\left(x', 0, 'text_input', '2026-01-04 21:22:28', NULL),
(34, 39, '<p>a</p>', '', NULL, NULL, NULL, NULL, '2^{x}', 0, 'text_input', '2026-01-04 21:31:37', NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `results`
--

CREATE TABLE `results` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `score` int(11) NOT NULL,
  `total_questions` int(11) NOT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `grade` varchar(5) DEFAULT NULL,
  `rasch_score` float DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `results`
--

INSERT INTO `results` (`id`, `user_id`, `test_id`, `score`, `total_questions`, `created_at`, `grade`, `rasch_score`) VALUES
(32, 13, 34, 1, 1, '2026-01-02 11:15:20', NULL, NULL),
(33, 10, 34, 1, 1, '2026-01-02 16:27:05', NULL, NULL),
(34, 13, 29, 3, 5, '2026-01-02 16:32:56', 'C+', 0.41),
(35, 10, 38, 4, 12, '2026-01-04 17:22:46', 'C', -0.69),
(37, 16, 35, 1, 2, '2026-01-04 18:24:26', NULL, NULL);

-- --------------------------------------------------------

--
-- Структура таблицы `subjects`
--

CREATE TABLE `subjects` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `subjects`
--

INSERT INTO `subjects` (`id`, `name`) VALUES
(1, 'Matematika'),
(2, 'Fizika'),
(3, 'Kimyo'),
(4, 'Biologiya'),
(5, 'Ona tili va Adabiyot'),
(6, 'Tarix');

-- --------------------------------------------------------

--
-- Структура таблицы `tests`
--

CREATE TABLE `tests` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `subject` varchar(50) NOT NULL,
  `test_code` varchar(50) NOT NULL,
  `duration` int(11) DEFAULT 60,
  `price` decimal(15,2) NOT NULL DEFAULT 0.00,
  `start_date` datetime DEFAULT NULL,
  `end_date` datetime DEFAULT NULL,
  `status` enum('active','upcoming','finished') DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `created_by` int(11) DEFAULT NULL,
  `subject_id` int(11) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `count_closed` int(11) DEFAULT 0,
  `count_open` int(11) DEFAULT 0,
  `is_rasch` tinyint(1) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `tests`
--

INSERT INTO `tests` (`id`, `title`, `subject`, `test_code`, `duration`, `price`, `start_date`, `end_date`, `status`, `created_at`, `created_by`, `subject_id`, `description`, `count_closed`, `count_open`, `is_rasch`) VALUES
(29, 'Fizika | de', '', '694384', 120, 0.00, NULL, NULL, 'active', '2025-12-13 04:32:39', 1, 2, 'de', 2, 2, 1),
(34, 'Fizika | Assalomu alaykum', '', '908302', 120, 0.00, NULL, NULL, 'active', '2026-01-02 11:10:24', 11, 2, 'Assalomu alaykum', 5, 5, 0),
(35, 'b', '', '792883', 40, 0.00, NULL, NULL, 'active', '2026-01-02 17:10:07', 16, NULL, NULL, 0, 0, 0),
(37, 'Matematika | q', '', '862946', 2, 0.00, NULL, NULL, 'active', '2026-01-03 06:51:40', 16, 1, 'q', 5, 5, 1),
(38, 'Matematika | Salom', '', '549541', 120, 0.00, NULL, NULL, 'active', '2026-01-03 17:02:16', 1, 1, 'Salom', 32, 5, 1);

-- --------------------------------------------------------

--
-- Структура таблицы `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(15,2) NOT NULL,
  `type` enum('deposit','expense') NOT NULL COMMENT 'deposit=kirim, expense=chiqim',
  `description` varchar(255) NOT NULL,
  `admin_comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `status` enum('pending','paid','canceled') DEFAULT 'paid',
  `payment_method` varchar(50) DEFAULT 'system',
  `transaction_id` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Структура таблицы `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `login` varchar(100) NOT NULL,
  `gender` enum('Erkak','Ayol') NOT NULL,
  `birth_date` date NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin','teacher') DEFAULT 'user',
  `balance` decimal(15,2) NOT NULL DEFAULT 0.00,
  `avatar` varchar(255) DEFAULT 'default_avatar.png',
  `level` varchar(50) DEFAULT 'Boshlang''ich',
  `global_score` float DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Дамп данных таблицы `users`
--

INSERT INTO `users` (`id`, `name`, `login`, `gender`, `birth_date`, `password`, `role`, `balance`, `avatar`, `level`, `global_score`) VALUES
(1, 'Bobur', 'Bobur', 'Erkak', '2005-02-01', 'Boburbek', 'admin', 305000.00, 'avatar_2_1764841645.jpg', 'Boshlang\'ich', 0),
(3, 'ss', 's', 'Erkak', '1221-03-12', '12345', 'user', 0.00, 'default_avatar.png', 'Boshlang\'ich', 0),
(5, 'Bek', 'bek', '', '2005-05-20', 'Bobur', 'user', 0.00, 'default_avatar.png', 'Boshlang\'ich', 0),
(9, 'Bekko', 'Bekko', 'Erkak', '1212-12-12', 'Bekko', 'user', 0.00, 'default_avatar.png', 'Boshlang\'ich', 0),
(10, 'Bobur', '12345', 'Erkak', '2001-04-20', '12345', 'user', 0.00, 'default_avatar.png', 'Boshlang\'ich', 0),
(11, 'asd', 'de', 'Erkak', '3432-12-31', '$2y$10$0/TilPbX7K4bk8tTdR3BYO/avmgyDq//52AK0o9iYx1dSuIbfMD4S', 'teacher', 0.00, 'default_avatar.png', 'Boshlang\'ich', 0),
(12, 'Quvonch', 'turobovquvonch607@gmail.com', 'Erkak', '0034-02-11', '12345678', 'user', 35000.00, 'default_avatar.png', 'Boshlang\'ich', 0),
(13, 'Asliddin', 'asliddin', 'Erkak', '0005-02-11', 'asliddin11', 'user', 0.00, 'default_avatar.png', 'Boshlang\'ich', 0),
(14, 'Gulshanoy ', 'salom', 'Erkak', '2025-08-06', 'salom', 'teacher', 0.00, 'default_avatar.png', 'Boshlang\'ich', 0),
(15, 'Gulshanoy', '66', 'Erkak', '2025-09-27', '$2y$10$omFvhww8il8QK2dl84/9dOhPQFuFnch/JbMghWYLEOnjQhCup8gA.', 'teacher', 0.00, 'default_avatar.png', 'Boshlang\'ich', 0),
(16, 'Coder', 'ggggg', 'Erkak', '3542-12-04', 'ggggg', 'teacher', 0.00, 'default_avatar.png', 'Boshlang\'ich', 0),
(17, 'Guli', '123456', 'Ayol', '1983-04-25', '123456', 'user', 0.00, 'default_avatar.png', 'Boshlang\'ich', 0),
(18, 'Bekko', 'Babir', 'Erkak', '2026-01-05', '12345678', 'user', 0.00, 'default_avatar.png', 'Boshlang\'ich', 0);

-- --------------------------------------------------------

--
-- Структура таблицы `user_purchases`
--

CREATE TABLE `user_purchases` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `test_id` int(11) NOT NULL,
  `price_paid` decimal(15,2) NOT NULL,
  `purchase_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `active_sessions`
--
ALTER TABLE `active_sessions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_session` (`user_id`,`test_id`);

--
-- Индексы таблицы `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `news`
--
ALTER TABLE `news`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `transaction_id` (`transaction_id`);

--
-- Индексы таблицы `questions`
--
ALTER TABLE `questions`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `results`
--
ALTER TABLE `results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `results_user_fk` (`user_id`),
  ADD KEY `results_test_fk` (`test_id`);

--
-- Индексы таблицы `subjects`
--
ALTER TABLE `subjects`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `tests`
--
ALTER TABLE `tests`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Индексы таблицы `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `login` (`login`);

--
-- Индексы таблицы `user_purchases`
--
ALTER TABLE `user_purchases`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `test_id` (`test_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `active_sessions`
--
ALTER TABLE `active_sessions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT для таблицы `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `news`
--
ALTER TABLE `news`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблицы `questions`
--
ALTER TABLE `questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=35;

--
-- AUTO_INCREMENT для таблицы `results`
--
ALTER TABLE `results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=41;

--
-- AUTO_INCREMENT для таблицы `subjects`
--
ALTER TABLE `subjects`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `tests`
--
ALTER TABLE `tests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT для таблицы `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT для таблицы `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT для таблицы `user_purchases`
--
ALTER TABLE `user_purchases`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `results`
--
ALTER TABLE `results`
  ADD CONSTRAINT `results_test_fk` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `results_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ограничения внешнего ключа таблицы `user_purchases`
--
ALTER TABLE `user_purchases`
  ADD CONSTRAINT `purchases_test_fk` FOREIGN KEY (`test_id`) REFERENCES `tests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `purchases_user_fk` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
