-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3307
-- Generation Time: Aug 23, 2026 at 02:44 PM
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
-- Database: `citycare_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `patient_id` bigint(20) UNSIGNED NOT NULL,
  `doctor_id` bigint(20) UNSIGNED NOT NULL,
  `department_id` bigint(20) UNSIGNED DEFAULT NULL,
  `appointment_time` datetime NOT NULL,
  `status` enum('scheduled','completed','cancelled','no_show') NOT NULL DEFAULT 'scheduled',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`, `description`, `created_at`, `updated_at`) VALUES
(1, 'General Medicine', 'General consultations and checkups', '2026-08-23 10:43:40', '2026-08-23 10:43:40'),
(2, 'Pediatrics', 'Healthcare for infants, children, and teenagers.', '2026-08-23 10:43:43', '2026-08-23 10:43:43'),
(3, 'Cardiology', 'Heart health screening, diagnosis, and treatment.', '2026-08-23 10:43:43', '2026-08-23 10:43:43'),
(4, 'ENT', 'Ear, nose, and throat conditions.', '2026-08-23 10:43:43', '2026-08-23 10:43:43'),
(5, 'Dermatology', 'Skin, hair, and nail conditions.', '2026-08-23 10:43:43', '2026-08-23 10:43:43'),
(6, 'Orthopedics', 'Bones, joints, muscles, and injuries.', '2026-08-23 10:43:43', '2026-08-23 10:43:43'),
(7, 'Gynecology', 'Women\'s reproductive health.', '2026-08-23 10:43:43', '2026-08-23 10:43:43'),
(8, 'Dental', 'Oral health, cleanings, and dental procedures.', '2026-08-23 10:43:43', '2026-08-23 10:43:43');

-- --------------------------------------------------------

--
-- Table structure for table `doctors`
--

CREATE TABLE `doctors` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `department_id` bigint(20) UNSIGNED DEFAULT NULL,
  `specialization` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`id`, `user_id`, `department_id`, `specialization`, `phone`, `email`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'General Practitioner', '0788000001', 'doctor@citycare.com', '2026-08-23 10:43:41', '2026-08-23 10:43:41'),
(2, 6, 1, 'General Practitioner', '0794064392', 'doctor1@citycare.com', '2026-08-23 10:43:43', '2026-08-23 10:43:43'),
(3, 7, 2, 'Pediatrician', '0794959452', 'doctor2@citycare.com', '2026-08-23 10:43:44', '2026-08-23 10:43:44'),
(4, 8, 3, 'Cardiologist', '0776682249', 'doctor3@citycare.com', '2026-08-23 10:43:44', '2026-08-23 10:43:44'),
(5, 9, 4, 'ENT Specialist', '0785108101', 'doctor4@citycare.com', '2026-08-23 10:43:45', '2026-08-23 10:43:45'),
(6, 10, 5, 'Dermatologist', '0774163980', 'doctor5@citycare.com', '2026-08-23 10:43:45', '2026-08-23 10:43:45'),
(7, 11, 6, 'Orthopedic Surgeon', '0775659491', 'doctor6@citycare.com', '2026-08-23 10:43:46', '2026-08-23 10:43:46'),
(8, 12, 7, 'Gynecologist', '0780347400', 'doctor7@citycare.com', '2026-08-23 10:43:46', '2026-08-23 10:43:46'),
(9, 13, 8, 'Dentist', '0775567165', 'doctor8@citycare.com', '2026-08-23 10:43:47', '2026-08-23 10:43:47'),
(10, 14, 1, 'General Practitioner', '0794493875', 'doctor9@citycare.com', '2026-08-23 10:43:47', '2026-08-23 10:43:47'),
(11, 15, 2, 'Pediatrician', '0784611037', 'doctor10@citycare.com', '2026-08-23 10:43:48', '2026-08-23 10:43:48');

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_08_20_104839_create_departments_table', 1),
(5, '2026_08_20_111207_create_doctors_table', 1),
(6, '2026_08_20_111222_create_patients_table', 1),
(7, '2026_08_20_111232_create_appointments_table', 1),
(8, '2026_08_20_111329_create_payments_table', 1),
(9, '2026_08_20_175553_add_role_to_users_table', 1);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `phone` varchar(255) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `blood_group` varchar(255) DEFAULT NULL,
  `emergency_contact` varchar(255) DEFAULT NULL,
  `emergency_phone` varchar(255) DEFAULT NULL,
  `medical_history` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`id`, `user_id`, `phone`, `date_of_birth`, `blood_group`, `emergency_contact`, `emergency_phone`, `medical_history`, `created_at`, `updated_at`) VALUES
(1, 5, '0788000002', '1995-04-12', 'O+', 'Bob Alice', '0788000003', NULL, '2026-08-23 10:43:43', '2026-08-23 10:43:43'),
(2, 16, '0771286590', '1981-03-08', 'AB+', 'N/A', '0796886837', NULL, '2026-08-23 10:43:48', '2026-08-23 10:43:48'),
(3, 17, '0778598405', '1991-08-17', 'B-', 'N/A', '0795578924', NULL, '2026-08-23 10:43:48', '2026-08-23 10:43:48'),
(4, 18, '0797582471', '2014-07-24', 'A-', 'N/A', '0779478921', NULL, '2026-08-23 10:43:49', '2026-08-23 10:43:49'),
(5, 19, '0778715478', '1978-02-14', 'AB-', 'N/A', '0785066985', NULL, '2026-08-23 10:43:49', '2026-08-23 10:43:49'),
(6, 20, '0775432097', '1958-10-16', 'B+', 'N/A', '0771712074', NULL, '2026-08-23 10:43:50', '2026-08-23 10:43:50'),
(7, 21, '0775886491', '1985-03-31', 'A-', 'N/A', '0792393394', NULL, '2026-08-23 10:43:50', '2026-08-23 10:43:50'),
(8, 22, '0798210631', '2013-06-04', 'AB-', 'N/A', '0783156046', NULL, '2026-08-23 10:43:51', '2026-08-23 10:43:51'),
(9, 23, '0791299617', '1997-10-27', 'A+', 'N/A', '0779624278', NULL, '2026-08-23 10:43:51', '2026-08-23 10:43:51'),
(10, 24, '0797908664', '1963-08-20', 'B-', 'N/A', '0779665872', NULL, '2026-08-23 10:43:52', '2026-08-23 10:43:52'),
(11, 25, '0794523042', '1984-02-06', 'A-', 'N/A', '0773405433', NULL, '2026-08-23 10:43:52', '2026-08-23 10:43:52'),
(12, 26, '0793043942', '1958-02-13', 'O-', 'N/A', '0776719016', NULL, '2026-08-23 10:43:53', '2026-08-23 10:43:53'),
(13, 27, '0781827593', '1966-11-02', 'O-', 'N/A', '0797245745', NULL, '2026-08-23 10:43:53', '2026-08-23 10:43:53'),
(14, 28, '0779127536', '2004-11-05', 'A-', 'N/A', '0774653483', NULL, '2026-08-23 10:43:54', '2026-08-23 10:43:54'),
(15, 29, '0791488622', '2019-01-20', 'B+', 'N/A', '0790504582', NULL, '2026-08-23 10:43:54', '2026-08-23 10:43:54'),
(16, 30, '0796343713', '2017-05-27', 'A+', 'N/A', '0781753776', NULL, '2026-08-23 10:43:55', '2026-08-23 10:43:55'),
(17, 31, '0784624655', '2018-10-20', 'A+', 'N/A', '0780803815', NULL, '2026-08-23 10:43:55', '2026-08-23 10:43:55'),
(18, 32, '0794491865', '1973-11-05', 'B+', 'N/A', '0787687074', NULL, '2026-08-23 10:43:56', '2026-08-23 10:43:56'),
(19, 33, '0773069702', '1992-04-27', 'A+', 'N/A', '0778427225', NULL, '2026-08-23 10:43:56', '2026-08-23 10:43:56'),
(20, 34, '0796792890', '2001-04-04', 'A+', 'N/A', '0772986981', NULL, '2026-08-23 10:43:57', '2026-08-23 10:43:57'),
(21, 35, '0795235935', '1993-01-15', 'AB-', 'N/A', '0778328727', NULL, '2026-08-23 10:43:57', '2026-08-23 10:43:57');

-- --------------------------------------------------------

--
-- Table structure for table `payments`
--

CREATE TABLE `payments` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `appointment_id` bigint(20) UNSIGNED NOT NULL,
  `patient_id` bigint(20) UNSIGNED NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `status` enum('pending','paid','partially_paid','refunded') NOT NULL DEFAULT 'pending',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','receptionist','doctor','cashier','patient') NOT NULL DEFAULT 'patient',
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `role`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Dr. Sarah Smith', 'doctor@citycare.com', NULL, '$2y$12$/GjE41.GTdcUKi2OBk/2Be58CBvm/TiuVFZfxU8yfZmXCqA0SGh1S', 'doctor', NULL, '2026-08-23 10:43:41', '2026-08-23 10:43:41'),
(2, 'Receptionist John', 'reception@citycare.com', NULL, '$2y$12$CXEWqjaogn7kkM2rihmhROynZruH94eC9DXneWKZlt4flLtSrEUEa', 'receptionist', NULL, '2026-08-23 10:43:41', '2026-08-23 10:43:41'),
(3, 'Admin Mike', 'admin@citycare.com', NULL, '$2y$12$zvxIq4JqddlBTjAnNvjeAO80BsTtJe7.Ft0OS13FhT.pIx6jU3iPK', 'admin', NULL, '2026-08-23 10:43:42', '2026-08-23 10:43:42'),
(4, 'Cashier Jane', 'cashier@citycare.com', NULL, '$2y$12$/X2PLUc4UikraobbyW3GYedlSwRGwnEtxwYvAWmSu7JC60AyeQWcS', 'cashier', NULL, '2026-08-23 10:43:42', '2026-08-23 10:43:42'),
(5, 'Patient Alice', 'patient@citycare.com', NULL, '$2y$12$iajNTBPKPN3cxnoqJ7WtgutPxU8T.JzegZc.5PsmeiurZ4NGnH1/u', 'patient', NULL, '2026-08-23 10:43:43', '2026-08-23 10:43:43'),
(6, 'Dr. Sarah Smith', 'doctor1@citycare.com', NULL, '$2y$12$1ZMTVnuTK8Enc.wLDDLbZ.w/wTC2.fTXtWHxOQ7bflKKqnjk.iDRC', 'doctor', NULL, '2026-08-23 10:43:43', '2026-08-23 10:43:43'),
(7, 'Dr. James Okello', 'doctor2@citycare.com', NULL, '$2y$12$0HPqq8hwgn8o.n1HXr1b6eXTOAh6YSyA8jXXbIdIOM/m4pZ4.g.k2', 'doctor', NULL, '2026-08-23 10:43:44', '2026-08-23 10:43:44'),
(8, 'Dr. Grace Nakato', 'doctor3@citycare.com', NULL, '$2y$12$sNxp1Mog5w1lMZ6537Ju3OwfKfm53txHLH24ewTJ.QODwSEJQsXqq', 'doctor', NULL, '2026-08-23 10:43:44', '2026-08-23 10:43:44'),
(9, 'Dr. Michael Ssebunya', 'doctor4@citycare.com', NULL, '$2y$12$Sb3aH5z9.PZUAokfrJ1v1e4X8kvX4z1yhMyqc8oA/H/g7jhEcQtku', 'doctor', NULL, '2026-08-23 10:43:45', '2026-08-23 10:43:45'),
(10, 'Dr. Patricia Nabirye', 'doctor5@citycare.com', NULL, '$2y$12$kTBbkfp2GRhGCA2ILJ4J7uCU1TdYqIvES1VsLZIbVNGKCFvJGGdc6', 'doctor', NULL, '2026-08-23 10:43:45', '2026-08-23 10:43:45'),
(11, 'Dr. Robert Kato', 'doctor6@citycare.com', NULL, '$2y$12$86v/YW5IwZQh9HNf/GVIFO1GQ3kodl/DjAsL.BVLug6T73Dry2eZG', 'doctor', NULL, '2026-08-23 10:43:46', '2026-08-23 10:43:46'),
(12, 'Dr. Esther Namuli', 'doctor7@citycare.com', NULL, '$2y$12$96pW3nV4k.6MlJ4I97KOluPRFGvMKVagLWEA6hraPd.QmQSQuC84.', 'doctor', NULL, '2026-08-23 10:43:46', '2026-08-23 10:43:46'),
(13, 'Dr. Daniel Mugisha', 'doctor8@citycare.com', NULL, '$2y$12$wMGuOV5xkmZqJ0q9jE3AXu8vukk7lGdsiAQjkg9NOUU5XbX56HBPK', 'doctor', NULL, '2026-08-23 10:43:47', '2026-08-23 10:43:47'),
(14, 'Dr. Lydia Achieng', 'doctor9@citycare.com', NULL, '$2y$12$7a1obssmJ9fhm1S6rQJ07u15BXzxIDdJaGc37KIZ80bMhzdYaonHu', 'doctor', NULL, '2026-08-23 10:43:47', '2026-08-23 10:43:47'),
(15, 'Dr. Peter Tumusiime', 'doctor10@citycare.com', NULL, '$2y$12$mPnSfouLvKnSlsMm5Igzgu49rsb6F3glXtAIOg0lmH5vqRe9Ewih.', 'doctor', NULL, '2026-08-23 10:43:47', '2026-08-23 10:43:47'),
(16, 'Alice Nabatanzi', 'patient1@example.com', NULL, '$2y$12$YwUivI79up6iDHdzFNQ/M.kPEKwsqSv6ARQsb99msAfkAivLrvL5y', 'patient', NULL, '2026-08-23 10:43:48', '2026-08-23 10:43:48'),
(17, 'Brian Ochieng', 'patient2@example.com', NULL, '$2y$12$IZXyb2eh6EU50vaBjgFQXec9GMad/FSNQqtqeaJXanbAS75mYuOtS', 'patient', NULL, '2026-08-23 10:43:48', '2026-08-23 10:43:48'),
(18, 'Catherine Auma', 'patient3@example.com', NULL, '$2y$12$DroBPTBNkOSu8Gu1UxIwnOOeJWCZgAi0Z7gmsmMkFUjIAzF3Y7Lve', 'patient', NULL, '2026-08-23 10:43:49', '2026-08-23 10:43:49'),
(19, 'David Mwesigwa', 'patient4@example.com', NULL, '$2y$12$LIpnjdv6wE/SRqTOTmSn7.j9tNNiqOrAeNIcT70.jlF3iGjstWyH2', 'patient', NULL, '2026-08-23 10:43:49', '2026-08-23 10:43:49'),
(20, 'Esther Namusoke', 'patient5@example.com', NULL, '$2y$12$88v6YlTnNtJZx8SkzHytNORe1GL745XGOXhvEQBrnBmVCRlw66BzC', 'patient', NULL, '2026-08-23 10:43:50', '2026-08-23 10:43:50'),
(21, 'Fred Kiggundu', 'patient6@example.com', NULL, '$2y$12$P4nOkCCthABPswmtHj2o5OAym6vp/V72Ua0XK6XcslJNrR0fjkuni', 'patient', NULL, '2026-08-23 10:43:50', '2026-08-23 10:43:50'),
(22, 'Grace Adong', 'patient7@example.com', NULL, '$2y$12$erhOcnWXGMjU/.oRgEU2webahD3KOMNbfveFtMOWEmmS.lMmHLvtG', 'patient', NULL, '2026-08-23 10:43:51', '2026-08-23 10:43:51'),
(23, 'Henry Ssekandi', 'patient8@example.com', NULL, '$2y$12$wXz1q8EzuThREWI9SYSWCej9fE9LX0Lm6gkKZYZozkDnAiwSaAbdK', 'patient', NULL, '2026-08-23 10:43:51', '2026-08-23 10:43:51'),
(24, 'Irene Nansubuga', 'patient9@example.com', NULL, '$2y$12$wMYtIzOhuz7p/hVZ11nRWuZJlkVoLd.MHZ5zK7JCpziVuFIVmN.ZO', 'patient', NULL, '2026-08-23 10:43:52', '2026-08-23 10:43:52'),
(25, 'John Byaruhanga', 'patient10@example.com', NULL, '$2y$12$do1CnvEB2ZKVEHeo3tVKSOvAGetaEW1/QM.Z3Fx//sKr3480F2xkG', 'patient', NULL, '2026-08-23 10:43:52', '2026-08-23 10:43:52'),
(26, 'Kevin Otieno', 'patient11@example.com', NULL, '$2y$12$7Uv6dp9eb/YOvu3ls8GY0O/w9aN1lQnigyxclIbm5/CgMmZ5Jn6Pi', 'patient', NULL, '2026-08-23 10:43:53', '2026-08-23 10:43:53'),
(27, 'Linda Nakimuli', 'patient12@example.com', NULL, '$2y$12$YWtgkAufui/gNI0I8aShi.cL869py0ZMDqA7TYqpoO0dXCB8eGHze', 'patient', NULL, '2026-08-23 10:43:53', '2026-08-23 10:43:53'),
(28, 'Moses Wanyama', 'patient13@example.com', NULL, '$2y$12$d4e/EA8JbASkg6B6LqbbNe1C8EMbZ8nbNASWcc189bbf3bH48U.Iu', 'patient', NULL, '2026-08-23 10:43:54', '2026-08-23 10:43:54'),
(29, 'Nancy Achan', 'patient14@example.com', NULL, '$2y$12$Z8KnqXmMdIWEeApah/aDWu9bIC7adicCzD9yIUcs4xrzgK/J.7FiO', 'patient', NULL, '2026-08-23 10:43:54', '2026-08-23 10:43:54'),
(30, 'Oscar Bwire', 'patient15@example.com', NULL, '$2y$12$QA1MHfUwhcosv.AOdGwoz.92zx8pPl2XXMK9u8ESWqt89A4pM0WWC', 'patient', NULL, '2026-08-23 10:43:55', '2026-08-23 10:43:55'),
(31, 'Prisca Nantongo', 'patient16@example.com', NULL, '$2y$12$VGAAAs68yBdMUaPJy1xNdeCJsa2DtJB8CHFNqjzV2kKT53YzLj/.a', 'patient', NULL, '2026-08-23 10:43:55', '2026-08-23 10:43:55'),
(32, 'Quinn Okwir', 'patient17@example.com', NULL, '$2y$12$TMPF9/Nt6qj4qurpsRhZc.kxNTJUYxroPRaxqSftJiEclXbG2N.OS', 'patient', NULL, '2026-08-23 10:43:56', '2026-08-23 10:43:56'),
(33, 'Rebecca Alupo', 'patient18@example.com', NULL, '$2y$12$/2buv7XT/DwC2/Ytrqahm.HmRnO.n4.iax..nAUDUheWiLYQGvIbe', 'patient', NULL, '2026-08-23 10:43:56', '2026-08-23 10:43:56'),
(34, 'Samuel Turyahabwe', 'patient19@example.com', NULL, '$2y$12$aN4j8ZghGnidgL81ErXAH.P0UIpg5qJ.TK6emtG8biNORiIIE0CIu', 'patient', NULL, '2026-08-23 10:43:57', '2026-08-23 10:43:57'),
(35, 'Teresa Namaganda', 'patient20@example.com', NULL, '$2y$12$2Ob0EHLNjF2iFaVr21KLNupkdzx5lX7ib2DVEkYzxBdStWggKAplK', 'patient', NULL, '2026-08-23 10:43:57', '2026-08-23 10:43:57');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `doctor_time_unique` (`doctor_id`,`appointment_time`),
  ADD KEY `appointments_patient_id_foreign` (`patient_id`),
  ADD KEY `appointments_department_id_foreign` (`department_id`);

--
-- Indexes for table `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indexes for table `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `doctors`
--
ALTER TABLE `doctors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `doctors_user_id_foreign` (`user_id`),
  ADD KEY `doctors_department_id_foreign` (`department_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indexes for table `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patients_user_id_foreign` (`user_id`);

--
-- Indexes for table `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `payments_appointment_id_foreign` (`appointment_id`),
  ADD KEY `payments_patient_id_foreign` (`patient_id`);

--
-- Indexes for table `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `doctors`
--
ALTER TABLE `doctors`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=22;

--
-- AUTO_INCREMENT for table `payments`
--
ALTER TABLE `payments`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=36;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `appointments_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctors`
--
ALTER TABLE `doctors`
  ADD CONSTRAINT `doctors_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `doctors_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `patients`
--
ALTER TABLE `patients`
  ADD CONSTRAINT `patients_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `payments_appointment_id_foreign` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `payments_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
