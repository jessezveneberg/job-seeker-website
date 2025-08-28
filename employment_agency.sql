-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3307
-- Час створення: Чрв 08 2025 р., 06:13
-- Версія сервера: 8.0.30
-- Версія PHP: 8.0.22

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База даних: `employment_agency`
--

-- --------------------------------------------------------

--
-- Структура таблиці `applications`
--

CREATE TABLE `applications` (
  `id` int NOT NULL,
  `vacancy_id` int NOT NULL,
  `candidate_id` int NOT NULL,
  `application_date` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `status` enum('pending','reviewed','accepted','rejected') DEFAULT 'pending',
  `cover_letter` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп даних таблиці `applications`
--

INSERT INTO `applications` (`id`, `vacancy_id`, `candidate_id`, `application_date`, `status`, `cover_letter`) VALUES
(1, 2, 2, '2025-06-08 02:07:52', 'reviewed', '4кекеке');

-- --------------------------------------------------------

--
-- Структура таблиці `candidates`
--

CREATE TABLE `candidates` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `birth_date` date DEFAULT NULL,
  `summary` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп даних таблиці `candidates`
--

INSERT INTO `candidates` (`id`, `user_id`, `birth_date`, `summary`) VALUES
(2, 2, '2025-06-08', 'Люблю працювати');

-- --------------------------------------------------------

--
-- Структура таблиці `educations`
--

CREATE TABLE `educations` (
  `id` int NOT NULL,
  `candidate_id` int NOT NULL,
  `institution_name` varchar(100) NOT NULL,
  `degree` varchar(100) DEFAULT NULL,
  `major` varchar(100) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `description` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп даних таблиці `educations`
--

INSERT INTO `educations` (`id`, `candidate_id`, `institution_name`, `degree`, `major`, `start_date`, `end_date`, `description`) VALUES
(1, 2, 'Український державний університет науки і технологій', 'Немає', 'Технічна', '2025-06-11', '2025-06-29', 'Здобув бакалавра');

-- --------------------------------------------------------

--
-- Структура таблиці `employees`
--

CREATE TABLE `employees` (
  `id` int NOT NULL,
  `candidate_id` int NOT NULL,
  `employer_id` int NOT NULL,
  `position_id` int NOT NULL,
  `hire_date` date NOT NULL,
  `termination_date` date DEFAULT NULL,
  `salary` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп даних таблиці `employees`
--

INSERT INTO `employees` (`id`, `candidate_id`, `employer_id`, `position_id`, `hire_date`, `termination_date`, `salary`) VALUES
(1, 2, 1, 1, '2025-06-08', NULL, '555434');

-- --------------------------------------------------------

--
-- Структура таблиці `employers`
--

CREATE TABLE `employers` (
  `id` int NOT NULL,
  `user_id` int NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `company_description` text,
  `company_address` text,
  `company_website` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп даних таблиці `employers`
--

INSERT INTO `employers` (`id`, `user_id`, `company_name`, `company_description`, `company_address`, `company_website`) VALUES
(1, 4, 'CompTech', 'Комп\\\'ютерна компанія', 'м.Київ', 'https://www.google.com/');

-- --------------------------------------------------------

--
-- Структура таблиці `feedbacks`
--

CREATE TABLE `feedbacks` (
  `id` int NOT NULL,
  `interview_id` int DEFAULT NULL,
  `candidate_id` int NOT NULL,
  `employer_id` int NOT NULL,
  `rating` int DEFAULT NULL,
  `comment` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ;

--
-- Дамп даних таблиці `feedbacks`
--

INSERT INTO `feedbacks` (`id`, `interview_id`, `candidate_id`, `employer_id`, `rating`, `comment`, `created_at`) VALUES
(3, 3, 2, 1, 1, '0', '2025-06-08 03:12:33');

-- --------------------------------------------------------

--
-- Структура таблиці `interviews`
--

CREATE TABLE `interviews` (
  `id` int NOT NULL,
  `application_id` int NOT NULL,
  `interview_date` datetime NOT NULL,
  `location` varchar(255) NOT NULL,
  `format` enum('online','in_person') DEFAULT 'in_person',
  `notes` text,
  `status` enum('scheduled','completed','canceled') DEFAULT 'scheduled'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп даних таблиці `interviews`
--

INSERT INTO `interviews` (`id`, `application_id`, `interview_date`, `location`, `format`, `notes`, `status`) VALUES
(1, 1, '2025-06-13 05:39:00', 'Інтернет', 'in_person', '', 'completed'),
(2, 1, '2025-06-08 03:52:00', 'Інтернет', 'in_person', '', 'scheduled'),
(3, 1, '2025-06-08 05:59:00', 'Україна', 'in_person', '', 'completed'),
(4, 1, '2025-06-08 06:01:00', 'Інтернет', 'in_person', '', 'completed');

-- --------------------------------------------------------

--
-- Структура таблиці `positions`
--

CREATE TABLE `positions` (
  `id` int NOT NULL,
  `title` varchar(100) NOT NULL,
  `description` text,
  `category` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп даних таблиці `positions`
--

INSERT INTO `positions` (`id`, `title`, `description`, `category`) VALUES
(1, 'Розробник Python', 'Розробка backend-додатків', 'IT');

-- --------------------------------------------------------

--
-- Структура таблиці `users`
--

CREATE TABLE `users` (
  `id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(100) NOT NULL,
  `user_type` enum('candidate','employer','admin') NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп даних таблиці `users`
--

INSERT INTO `users` (`id`, `username`, `password`, `email`, `user_type`, `full_name`, `phone`, `created_at`) VALUES
(2, 'user1', '$2y$10$394ek/HxpOdb.nMPg13nwOyYuDVXPU5lWyKjX.gs/twwStIH2RDfu', 'user1@gmail.com', 'candidate', 'Іван Петренко', '077654545467', '2025-06-08 00:55:48'),
(3, 'admin_user', '$2y$10$5sezqUybt0AVRv.Ir1vAHeIUg77TJwywbAcvWcB4cVGMqX22A3RaK', 'admin@example.com', 'admin', 'Admin Ivanov', '+380671234500', '2025-06-01 06:00:00'),
(4, 'robotodatel', '$2y$10$LPR9v3TvEweJFNV4KI6DzuYm4dEi/KgImI9OEeK8BsaL/7AowvBHO', 'robotodatel@gmail.com', 'employer', 'robotodatel\\\' robotodatel\\\'', '07788548', '2025-06-08 01:21:38');

-- --------------------------------------------------------

--
-- Структура таблиці `vacancies`
--

CREATE TABLE `vacancies` (
  `id` int NOT NULL,
  `employer_id` int NOT NULL,
  `position_id` int NOT NULL,
  `description` text NOT NULL,
  `requirements` text NOT NULL,
  `salary` varchar(50) DEFAULT NULL,
  `location` varchar(100) DEFAULT NULL,
  `status` enum('active','inactive','filled') DEFAULT 'active',
  `posted_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп даних таблиці `vacancies`
--

INSERT INTO `vacancies` (`id`, `employer_id`, `position_id`, `description`, `requirements`, `salary`, `location`, `status`, `posted_at`) VALUES
(2, 1, 1, 'Робота', 'Працьовитий', '1000', 'Україна', 'active', '2025-06-08 01:39:10');

-- --------------------------------------------------------

--
-- Структура таблиці `work_experiences`
--

CREATE TABLE `work_experiences` (
  `id` int NOT NULL,
  `candidate_id` int NOT NULL,
  `company_name` varchar(100) NOT NULL,
  `position` varchar(100) NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `responsibilities` text
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Дамп даних таблиці `work_experiences`
--

INSERT INTO `work_experiences` (`id`, `candidate_id`, `company_name`, `position`, `start_date`, `end_date`, `responsibilities`) VALUES
(1, 2, 'Компанія 1', 'Співробітник', '2025-06-13', '2025-06-29', 'Виконував свою роботу непогано');

--
-- Індекси збережених таблиць
--

--
-- Індекси таблиці `applications`
--
ALTER TABLE `applications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `vacancy_id` (`vacancy_id`),
  ADD KEY `candidate_id` (`candidate_id`);

--
-- Індекси таблиці `candidates`
--
ALTER TABLE `candidates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Індекси таблиці `educations`
--
ALTER TABLE `educations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `candidate_id` (`candidate_id`);

--
-- Індекси таблиці `employees`
--
ALTER TABLE `employees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `candidate_id` (`candidate_id`),
  ADD KEY `employer_id` (`employer_id`),
  ADD KEY `position_id` (`position_id`);

--
-- Індекси таблиці `employers`
--
ALTER TABLE `employers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Індекси таблиці `feedbacks`
--
ALTER TABLE `feedbacks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `interview_id` (`interview_id`),
  ADD KEY `candidate_id` (`candidate_id`),
  ADD KEY `employer_id` (`employer_id`);

--
-- Індекси таблиці `interviews`
--
ALTER TABLE `interviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `application_id` (`application_id`);

--
-- Індекси таблиці `positions`
--
ALTER TABLE `positions`
  ADD PRIMARY KEY (`id`);

--
-- Індекси таблиці `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Індекси таблиці `vacancies`
--
ALTER TABLE `vacancies`
  ADD PRIMARY KEY (`id`),
  ADD KEY `employer_id` (`employer_id`),
  ADD KEY `position_id` (`position_id`);

--
-- Індекси таблиці `work_experiences`
--
ALTER TABLE `work_experiences`
  ADD PRIMARY KEY (`id`),
  ADD KEY `candidate_id` (`candidate_id`);

--
-- AUTO_INCREMENT для збережених таблиць
--

--
-- AUTO_INCREMENT для таблиці `applications`
--
ALTER TABLE `applications`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблиці `candidates`
--
ALTER TABLE `candidates`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблиці `educations`
--
ALTER TABLE `educations`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблиці `employees`
--
ALTER TABLE `employees`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблиці `employers`
--
ALTER TABLE `employers`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблиці `feedbacks`
--
ALTER TABLE `feedbacks`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT для таблиці `interviews`
--
ALTER TABLE `interviews`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблиці `positions`
--
ALTER TABLE `positions`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT для таблиці `users`
--
ALTER TABLE `users`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT для таблиці `vacancies`
--
ALTER TABLE `vacancies`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT для таблиці `work_experiences`
--
ALTER TABLE `work_experiences`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Обмеження зовнішнього ключа збережених таблиць
--

--
-- Обмеження зовнішнього ключа таблиці `applications`
--
ALTER TABLE `applications`
  ADD CONSTRAINT `applications_ibfk_1` FOREIGN KEY (`vacancy_id`) REFERENCES `vacancies` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `applications_ibfk_2` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `candidates`
--
ALTER TABLE `candidates`
  ADD CONSTRAINT `candidates_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `educations`
--
ALTER TABLE `educations`
  ADD CONSTRAINT `educations_ibfk_1` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `employees`
--
ALTER TABLE `employees`
  ADD CONSTRAINT `employees_ibfk_1` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `employees_ibfk_2` FOREIGN KEY (`employer_id`) REFERENCES `employers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `employees_ibfk_3` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`) ON DELETE RESTRICT;

--
-- Обмеження зовнішнього ключа таблиці `employers`
--
ALTER TABLE `employers`
  ADD CONSTRAINT `employers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `feedbacks`
--
ALTER TABLE `feedbacks`
  ADD CONSTRAINT `feedbacks_ibfk_1` FOREIGN KEY (`interview_id`) REFERENCES `interviews` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `feedbacks_ibfk_2` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `feedbacks_ibfk_3` FOREIGN KEY (`employer_id`) REFERENCES `employers` (`id`) ON DELETE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `interviews`
--
ALTER TABLE `interviews`
  ADD CONSTRAINT `interviews_ibfk_1` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE;

--
-- Обмеження зовнішнього ключа таблиці `vacancies`
--
ALTER TABLE `vacancies`
  ADD CONSTRAINT `vacancies_ibfk_1` FOREIGN KEY (`employer_id`) REFERENCES `employers` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vacancies_ibfk_2` FOREIGN KEY (`position_id`) REFERENCES `positions` (`id`) ON DELETE RESTRICT;

--
-- Обмеження зовнішнього ключа таблиці `work_experiences`
--
ALTER TABLE `work_experiences`
  ADD CONSTRAINT `work_experiences_ibfk_1` FOREIGN KEY (`candidate_id`) REFERENCES `candidates` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
