-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: db
-- Generation Time: Nov 30, 2026 at 03:41 AM
-- Server version: 8.0.46
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `appdb`
--

-- --------------------------------------------------------

--
-- Table structure for table `alternativas`
--

CREATE TABLE `alternativas` (
  `id` bigint UNSIGNED NOT NULL,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci,
  `vida_util` int UNSIGNED NOT NULL,
  `porcentaje_salvamento` decimal(7,4) NOT NULL,
  `costos_anuales` decimal(14,2) NOT NULL,
  `ingresos_anuales` decimal(14,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `cotizaciones`
--

CREATE TABLE `cotizaciones` (
  `id` bigint UNSIGNED NOT NULL,
  `alternativa_id` bigint UNSIGNED NOT NULL,
  `codigo` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `proveedor` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `monto` decimal(14,2) NOT NULL,
  `tipo_fuente` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fecha` date DEFAULT NULL,
  `condicion` text COLLATE utf8mb4_unicode_ci,
  `archivo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `historial`
--

CREATE TABLE `historial` (
  `id` bigint UNSIGNED NOT NULL,
  `fecha` timestamp NOT NULL,
  `actor_id` bigint UNSIGNED NOT NULL,
  `actor_nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entidad` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `registro_id` bigint UNSIGNED NOT NULL,
  `referencia` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `campo` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `anterior` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nuevo` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `historial`
--

INSERT INTO `historial` (`id`, `fecha`, `actor_id`, `actor_nombre`, `entidad`, `registro_id`, `referencia`, `campo`, `anterior`, `nuevo`) VALUES
(1, '2026-11-30 03:06:00', 1, 'Fernando', 'users', 2, 'Bairon Leví Gomez Velazquez', 'Rol administrador', 'Sin asignar', 'Asignado'),
(2, '2026-11-30 03:11:21', 1, 'Fernando', 'users', 3, 'Alejandro Solano', 'Rol encargado_registro', 'Sin asignar', 'Asignado'),
(3, '2026-11-30 03:16:48', 1, 'Fernando', 'users', 4, 'Miriam Castillo', 'Rol evaluador_economico', 'Sin asignar', 'Asignado'),
(4, '2026-11-30 03:22:45', 1, 'Fernando', 'users', 6, 'Ariana Flores', 'Rol administrador', 'Sin asignar', 'Asignado');

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint UNSIGNED NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint UNSIGNED NOT NULL,
  `reserved_at` int UNSIGNED DEFAULT NULL,
  `available_at` int UNSIGNED NOT NULL,
  `created_at` int UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `migrations`
--

CREATE TABLE `migrations` (
  `id` int UNSIGNED NOT NULL,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_11_25_020354_create_alternativas_table', 1),
(5, '2026_11_25_020404_create_cotizaciones_table', 1),
(6, '2026_11_28_000000_create_rbac_tables', 2),
(7, '2026_11_29_000000_agregar_permiso_crear_usuarios', 3),
(8, '2026_11_30_000001_create_historial_table', 4);

-- --------------------------------------------------------

--
-- Table structure for table `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `permisos`
--

CREATE TABLE `permisos` (
  `id` bigint UNSIGNED NOT NULL,
  `codigo` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permisos`
--

INSERT INTO `permisos` (`id`, `codigo`, `nombre`, `descripcion`) VALUES
(1, 'alternativas.ver', 'Consultar alternativas', NULL),
(2, 'alternativas.crear', 'Crear alternativas', NULL),
(3, 'alternativas.editar', 'Editar alternativas', NULL),
(4, 'alternativas.eliminar', 'Eliminar alternativas', NULL),
(5, 'cotizaciones.ver', 'Consultar cotizaciones y sus evidencias', NULL),
(6, 'cotizaciones.crear', 'Crear cotizaciones', NULL),
(7, 'cotizaciones.editar', 'Editar cotizaciones', NULL),
(8, 'cotizaciones.eliminar', 'Eliminar cotizaciones', NULL),
(9, 'matematica.ver', 'Consultar matemática financiera', NULL),
(10, 'matematica.calcular', 'Ejecutar cálculos de matemática financiera', NULL),
(11, 'evaluacion.ver', 'Consultar evaluación económica', NULL),
(12, 'evaluacion.calcular', 'Calcular indicadores de evaluación económica', NULL),
(13, 'depreciacion.ver', 'Consultar depreciación', NULL),
(14, 'depreciacion.calcular', 'Calcular depreciación', NULL),
(15, 'impuestos.ver', 'Consultar impuestos', NULL),
(16, 'impuestos.calcular', 'Calcular impuestos', NULL),
(17, 'reemplazo.ver', 'Consultar reemplazo', NULL),
(18, 'reemplazo.calcular', 'Calcular reemplazo', NULL),
(19, 'usuarios.ver', 'Consultar usuarios y sus roles', NULL),
(20, 'roles.ver', 'Consultar roles y sus permisos', NULL),
(21, 'permisos.ver', 'Consultar el catálogo de permisos', NULL),
(22, 'usuarios.asignar_roles', 'Asignar roles a usuarios', NULL),
(23, 'usuarios.retirar_roles', 'Retirar roles a usuarios', NULL),
(24, 'roles.asignar_permisos', 'Asignar permisos a roles', NULL),
(25, 'roles.retirar_permisos', 'Retirar permisos a roles', NULL),
(26, 'usuarios.crear', 'Crear cuentas de usuario', NULL),
(27, 'historial.ver', 'Consultar el historial de cambios', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `permiso_role`
--

CREATE TABLE `permiso_role` (
  `permiso_id` bigint UNSIGNED NOT NULL,
  `role_id` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `permiso_role`
--

INSERT INTO `permiso_role` (`permiso_id`, `role_id`) VALUES
(1, 1),
(2, 1),
(3, 1),
(4, 1),
(5, 1),
(6, 1),
(7, 1),
(8, 1),
(9, 1),
(10, 1),
(11, 1),
(12, 1),
(13, 1),
(14, 1),
(15, 1),
(16, 1),
(17, 1),
(18, 1),
(19, 1),
(20, 1),
(21, 1),
(22, 1),
(23, 1),
(24, 1),
(25, 1),
(26, 1),
(27, 1),
(1, 2),
(2, 2),
(3, 2),
(5, 2),
(6, 2),
(7, 2),
(1, 3),
(5, 3),
(9, 3),
(10, 3),
(11, 3),
(12, 3),
(13, 3),
(14, 3),
(15, 3),
(16, 3),
(17, 3),
(18, 3);

-- --------------------------------------------------------

--
-- Table structure for table `roles`
--

CREATE TABLE `roles` (
  `id` bigint UNSIGNED NOT NULL,
  `codigo` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `nombre` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `descripcion` text COLLATE utf8mb4_unicode_ci
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `roles`
--

INSERT INTO `roles` (`id`, `codigo`, `nombre`, `descripcion`) VALUES
(1, 'administrador', 'Administrador', NULL),
(2, 'encargado_registro', 'Encargado de registro', NULL),
(3, 'evaluador_economico', 'Evaluador económico', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `role_user`
--

CREATE TABLE `role_user` (
  `user_id` bigint UNSIGNED NOT NULL,
  `role_id` bigint UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `role_user`
--

INSERT INTO `role_user` (`user_id`, `role_id`) VALUES
(1, 1),
(2, 1),
(6, 1),
(3, 2),
(4, 3);

-- --------------------------------------------------------

--
-- Table structure for table `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sessions`
--

INSERT INTO `sessions` (`id`, `user_id`, `ip_address`, `user_agent`, `payload`, `last_activity`) VALUES
('3MdkLYQIVZzKyw7v3Z8U1ZW24eRdCJSwAIggb5Vt', 1, '172.18.0.1', 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36', 'YTo2OntzOjY6Il90b2tlbiI7czo0MDoibTJsQ0VFaHVVM21LQzdTZ1k1ZXpIWGY2bDVlaDh5c01yUmFMTDc1YyI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDE6Imh0dHA6Ly9sb2NhbGhvc3Q6ODA4MC9hZG1pbi9wYW5lbC9yb2xlcy8xIjtzOjU6InJvdXRlIjtzOjk6InBhbmVsLnJvbCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjE7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjUxYTliZjgzMDU5OTlmZmI3MzZhODgxOTgwMDIyOGExZjEwNmFjNDAzM2M0ZWVjMTgzMTdkZDJlNzE3NjlkNTMiO3M6NjoicHJldmlhIjthOjE6e2k6MTthOjU6e3M6NToiYWN0b3IiO2k6MTtzOjU6InRva2VuIjtzOjQwOiJ4c0JzNFZKRklYZHNzcklzekNhaGFhTmxiUXRFOG82UGRES0ZnMjdNIjtzOjc6ImFncmVnYXIiO2E6MDp7fXM6NzoicmV0aXJhciI7YToyNzp7aTowO2k6MjtpOjE7aTozO2k6MjtpOjQ7aTozO2k6MTtpOjQ7aTo2O2k6NTtpOjc7aTo2O2k6ODtpOjc7aTo1O2k6ODtpOjE0O2k6OTtpOjEzO2k6MTA7aToxMjtpOjExO2k6MTE7aToxMjtpOjI3O2k6MTM7aToxNjtpOjE0O2k6MTU7aToxNTtpOjEwO2k6MTY7aTo5O2k6MTc7aToyMTtpOjE4O2k6MTg7aToxOTtpOjE3O2k6MjA7aToyNDtpOjIxO2k6MjU7aToyMjtpOjIwO2k6MjM7aToyMjtpOjI0O2k6MjY7aToyNTtpOjIzO2k6MjY7aToxOTt9czo3OiJpbXBhY3RvIjthOjQ6e3M6ODoidXN1YXJpb3MiO2k6MztzOjc6ImFncmVnYXIiO2E6MDp7fXM6NzoicmV0aXJhciI7YToyNzp7aTowO2E6NTp7czoyOiJpZCI7aToyO3M6NjoiY29kaWdvIjtzOjE4OiJhbHRlcm5hdGl2YXMuY3JlYXIiO3M6Njoibm9tYnJlIjtzOjE4OiJDcmVhciBhbHRlcm5hdGl2YXMiO3M6NzoicGllcmRlbiI7aTozO3M6OToiY29uc2VydmFuIjtpOjA7fWk6MTthOjU6e3M6MjoiaWQiO2k6MztzOjY6ImNvZGlnbyI7czoxOToiYWx0ZXJuYXRpdmFzLmVkaXRhciI7czo2OiJub21icmUiO3M6MTk6IkVkaXRhciBhbHRlcm5hdGl2YXMiO3M6NzoicGllcmRlbiI7aTozO3M6OToiY29uc2VydmFuIjtpOjA7fWk6MjthOjU6e3M6MjoiaWQiO2k6NDtzOjY6ImNvZGlnbyI7czoyMToiYWx0ZXJuYXRpdmFzLmVsaW1pbmFyIjtzOjY6Im5vbWJyZSI7czoyMToiRWxpbWluYXIgYWx0ZXJuYXRpdmFzIjtzOjc6InBpZXJkZW4iO2k6MztzOjk6ImNvbnNlcnZhbiI7aTowO31pOjM7YTo1OntzOjI6ImlkIjtpOjE7czo2OiJjb2RpZ28iO3M6MTY6ImFsdGVybmF0aXZhcy52ZXIiO3M6Njoibm9tYnJlIjtzOjIyOiJDb25zdWx0YXIgYWx0ZXJuYXRpdmFzIjtzOjc6InBpZXJkZW4iO2k6MztzOjk6ImNvbnNlcnZhbiI7aTowO31pOjQ7YTo1OntzOjI6ImlkIjtpOjY7czo2OiJjb2RpZ28iO3M6MTg6ImNvdGl6YWNpb25lcy5jcmVhciI7czo2OiJub21icmUiO3M6MTg6IkNyZWFyIGNvdGl6YWNpb25lcyI7czo3OiJwaWVyZGVuIjtpOjM7czo5OiJjb25zZXJ2YW4iO2k6MDt9aTo1O2E6NTp7czoyOiJpZCI7aTo3O3M6NjoiY29kaWdvIjtzOjE5OiJjb3RpemFjaW9uZXMuZWRpdGFyIjtzOjY6Im5vbWJyZSI7czoxOToiRWRpdGFyIGNvdGl6YWNpb25lcyI7czo3OiJwaWVyZGVuIjtpOjM7czo5OiJjb25zZXJ2YW4iO2k6MDt9aTo2O2E6NTp7czoyOiJpZCI7aTo4O3M6NjoiY29kaWdvIjtzOjIxOiJjb3RpemFjaW9uZXMuZWxpbWluYXIiO3M6Njoibm9tYnJlIjtzOjIxOiJFbGltaW5hciBjb3RpemFjaW9uZXMiO3M6NzoicGllcmRlbiI7aTozO3M6OToiY29uc2VydmFuIjtpOjA7fWk6NzthOjU6e3M6MjoiaWQiO2k6NTtzOjY6ImNvZGlnbyI7czoxNjoiY290aXphY2lvbmVzLnZlciI7czo2OiJub21icmUiO3M6Mzk6IkNvbnN1bHRhciBjb3RpemFjaW9uZXMgeSBzdXMgZXZpZGVuY2lhcyI7czo3OiJwaWVyZGVuIjtpOjM7czo5OiJjb25zZXJ2YW4iO2k6MDt9aTo4O2E6NTp7czoyOiJpZCI7aToxNDtzOjY6ImNvZGlnbyI7czoyMToiZGVwcmVjaWFjaW9uLmNhbGN1bGFyIjtzOjY6Im5vbWJyZSI7czoyMjoiQ2FsY3VsYXIgZGVwcmVjaWFjacOzbiI7czo3OiJwaWVyZGVuIjtpOjM7czo5OiJjb25zZXJ2YW4iO2k6MDt9aTo5O2E6NTp7czoyOiJpZCI7aToxMztzOjY6ImNvZGlnbyI7czoxNjoiZGVwcmVjaWFjaW9uLnZlciI7czo2OiJub21icmUiO3M6MjM6IkNvbnN1bHRhciBkZXByZWNpYWNpw7NuIjtzOjc6InBpZXJkZW4iO2k6MztzOjk6ImNvbnNlcnZhbiI7aTowO31pOjEwO2E6NTp7czoyOiJpZCI7aToxMjtzOjY6ImNvZGlnbyI7czoxOToiZXZhbHVhY2lvbi5jYWxjdWxhciI7czo2OiJub21icmUiO3M6NDY6IkNhbGN1bGFyIGluZGljYWRvcmVzIGRlIGV2YWx1YWNpw7NuIGVjb27Ds21pY2EiO3M6NzoicGllcmRlbiI7aTozO3M6OToiY29uc2VydmFuIjtpOjA7fWk6MTE7YTo1OntzOjI6ImlkIjtpOjExO3M6NjoiY29kaWdvIjtzOjE0OiJldmFsdWFjaW9uLnZlciI7czo2OiJub21icmUiO3M6MzI6IkNvbnN1bHRhciBldmFsdWFjacOzbiBlY29uw7NtaWNhIjtzOjc6InBpZXJkZW4iO2k6MztzOjk6ImNvbnNlcnZhbiI7aTowO31pOjEyO2E6NTp7czoyOiJpZCI7aToyNztzOjY6ImNvZGlnbyI7czoxMzoiaGlzdG9yaWFsLnZlciI7czo2OiJub21icmUiO3M6MzM6IkNvbnN1bHRhciBlbCBoaXN0b3JpYWwgZGUgY2FtYmlvcyI7czo3OiJwaWVyZGVuIjtpOjM7czo5OiJjb25zZXJ2YW4iO2k6MDt9aToxMzthOjU6e3M6MjoiaWQiO2k6MTY7czo2OiJjb2RpZ28iO3M6MTg6ImltcHVlc3Rvcy5jYWxjdWxhciI7czo2OiJub21icmUiO3M6MTg6IkNhbGN1bGFyIGltcHVlc3RvcyI7czo3OiJwaWVyZGVuIjtpOjM7czo5OiJjb25zZXJ2YW4iO2k6MDt9aToxNDthOjU6e3M6MjoiaWQiO2k6MTU7czo2OiJjb2RpZ28iO3M6MTM6ImltcHVlc3Rvcy52ZXIiO3M6Njoibm9tYnJlIjtzOjE5OiJDb25zdWx0YXIgaW1wdWVzdG9zIjtzOjc6InBpZXJkZW4iO2k6MztzOjk6ImNvbnNlcnZhbiI7aTowO31pOjE1O2E6NTp7czoyOiJpZCI7aToxMDtzOjY6ImNvZGlnbyI7czoxOToibWF0ZW1hdGljYS5jYWxjdWxhciI7czo2OiJub21icmUiO3M6NDQ6IkVqZWN1dGFyIGPDoWxjdWxvcyBkZSBtYXRlbcOhdGljYSBmaW5hbmNpZXJhIjtzOjc6InBpZXJkZW4iO2k6MztzOjk6ImNvbnNlcnZhbiI7aTowO31pOjE2O2E6NTp7czoyOiJpZCI7aTo5O3M6NjoiY29kaWdvIjtzOjE0OiJtYXRlbWF0aWNhLnZlciI7czo2OiJub21icmUiO3M6MzI6IkNvbnN1bHRhciBtYXRlbcOhdGljYSBmaW5hbmNpZXJhIjtzOjc6InBpZXJkZW4iO2k6MztzOjk6ImNvbnNlcnZhbiI7aTowO31pOjE3O2E6NTp7czoyOiJpZCI7aToyMTtzOjY6ImNvZGlnbyI7czoxMjoicGVybWlzb3MudmVyIjtzOjY6Im5vbWJyZSI7czozNDoiQ29uc3VsdGFyIGVsIGNhdMOhbG9nbyBkZSBwZXJtaXNvcyI7czo3OiJwaWVyZGVuIjtpOjM7czo5OiJjb25zZXJ2YW4iO2k6MDt9aToxODthOjU6e3M6MjoiaWQiO2k6MTg7czo2OiJjb2RpZ28iO3M6MTg6InJlZW1wbGF6by5jYWxjdWxhciI7czo2OiJub21icmUiO3M6MTg6IkNhbGN1bGFyIHJlZW1wbGF6byI7czo3OiJwaWVyZGVuIjtpOjM7czo5OiJjb25zZXJ2YW4iO2k6MDt9aToxOTthOjU6e3M6MjoiaWQiO2k6MTc7czo2OiJjb2RpZ28iO3M6MTM6InJlZW1wbGF6by52ZXIiO3M6Njoibm9tYnJlIjtzOjE5OiJDb25zdWx0YXIgcmVlbXBsYXpvIjtzOjc6InBpZXJkZW4iO2k6MztzOjk6ImNvbnNlcnZhbiI7aTowO31pOjIwO2E6NTp7czoyOiJpZCI7aToyNDtzOjY6ImNvZGlnbyI7czoyMjoicm9sZXMuYXNpZ25hcl9wZXJtaXNvcyI7czo2OiJub21icmUiO3M6MjQ6IkFzaWduYXIgcGVybWlzb3MgYSByb2xlcyI7czo3OiJwaWVyZGVuIjtpOjM7czo5OiJjb25zZXJ2YW4iO2k6MDt9aToyMTthOjU6e3M6MjoiaWQiO2k6MjU7czo2OiJjb2RpZ28iO3M6MjI6InJvbGVzLnJldGlyYXJfcGVybWlzb3MiO3M6Njoibm9tYnJlIjtzOjI0OiJSZXRpcmFyIHBlcm1pc29zIGEgcm9sZXMiO3M6NzoicGllcmRlbiI7aTozO3M6OToiY29uc2VydmFuIjtpOjA7fWk6MjI7YTo1OntzOjI6ImlkIjtpOjIwO3M6NjoiY29kaWdvIjtzOjk6InJvbGVzLnZlciI7czo2OiJub21icmUiO3M6MzA6IkNvbnN1bHRhciByb2xlcyB5IHN1cyBwZXJtaXNvcyI7czo3OiJwaWVyZGVuIjtpOjM7czo5OiJjb25zZXJ2YW4iO2k6MDt9aToyMzthOjU6e3M6MjoiaWQiO2k6MjI7czo2OiJjb2RpZ28iO3M6MjI6InVzdWFyaW9zLmFzaWduYXJfcm9sZXMiO3M6Njoibm9tYnJlIjtzOjI0OiJBc2lnbmFyIHJvbGVzIGEgdXN1YXJpb3MiO3M6NzoicGllcmRlbiI7aTozO3M6OToiY29uc2VydmFuIjtpOjA7fWk6MjQ7YTo1OntzOjI6ImlkIjtpOjI2O3M6NjoiY29kaWdvIjtzOjE0OiJ1c3Vhcmlvcy5jcmVhciI7czo2OiJub21icmUiO3M6MjQ6IkNyZWFyIGN1ZW50YXMgZGUgdXN1YXJpbyI7czo3OiJwaWVyZGVuIjtpOjM7czo5OiJjb25zZXJ2YW4iO2k6MDt9aToyNTthOjU6e3M6MjoiaWQiO2k6MjM7czo2OiJjb2RpZ28iO3M6MjI6InVzdWFyaW9zLnJldGlyYXJfcm9sZXMiO3M6Njoibm9tYnJlIjtzOjI0OiJSZXRpcmFyIHJvbGVzIGEgdXN1YXJpb3MiO3M6NzoicGllcmRlbiI7aTozO3M6OToiY29uc2VydmFuIjtpOjA7fWk6MjY7YTo1OntzOjI6ImlkIjtpOjE5O3M6NjoiY29kaWdvIjtzOjEyOiJ1c3Vhcmlvcy52ZXIiO3M6Njoibm9tYnJlIjtzOjMwOiJDb25zdWx0YXIgdXN1YXJpb3MgeSBzdXMgcm9sZXMiO3M6NzoicGllcmRlbiI7aTozO3M6OToiY29uc2VydmFuIjtpOjA7fX1zOjY6Imh1ZWxsYSI7czo2NDoiYzViOWQ3NTg4ZmNkNzZlZTI5ODUyZDBiZTU5MDI1NWExNzk1NDM2MGVmNGU0MzQxODIzOGM0YmI0NmNkMjU4MiI7fX19fQ==', 1796009983);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint UNSIGNED NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Fernando', 'jc400511@gmail.com', NULL, '$2y$12$l7uw36uhF/j9f.C/LPwr9ew.Rc/whkGVR43Ii.56MpNi5d8LSLi9S', NULL, '2026-11-28 18:19:33', '2026-11-28 18:19:33'),
(2, 'Bairon Leví Gomez Velazquez', 'gairongomez@gmail.com', NULL, '$2y$12$k4un3MMgHqhvJkvbknFZ5eOjY6Upz0P/g46b.AmeJvh2lsnWh4kEO', NULL, '2026-11-30 03:02:04', '2026-11-30 03:02:04'),
(3, 'Alejandro Solano', 'alejandro2007@gmail.com', NULL, '$2y$12$to8DRXplbrhcIt90DUnRvOkWMrNTR69OY/yjjyGfimj5q.55hw1S.', NULL, '2026-11-30 03:11:03', '2026-11-30 03:11:03'),
(4, 'Miriam Castillo', 'miriamcastill67@gmail.com', NULL, '$2y$12$3xIw3bb8nmFIQEPaO2nxoOjVg3RvBWimQFaMGKjQPs7WclUVnR6GO', NULL, '2026-11-30 03:15:56', '2026-11-30 03:15:56'),
(6, 'Ariana Flores', 'arianaflores123@gmail.com', NULL, '$2y$12$0K9zCxsAhlh16SZ4FyWRJulGRZjM5Ie.USC6eDW1iqocbs9T/9mzq', NULL, '2026-11-30 03:22:18', '2026-11-30 03:22:18');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `alternativas`
--
ALTER TABLE `alternativas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `alternativas_codigo_unique` (`codigo`);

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
-- Indexes for table `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `cotizaciones_codigo_unique` (`codigo`),
  ADD KEY `cotizaciones_alternativa_id_foreign` (`alternativa_id`);

--
-- Indexes for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`);

--
-- Indexes for table `historial`
--
ALTER TABLE `historial`
  ADD PRIMARY KEY (`id`);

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
-- Indexes for table `permisos`
--
ALTER TABLE `permisos`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `permisos_codigo_unique` (`codigo`);

--
-- Indexes for table `permiso_role`
--
ALTER TABLE `permiso_role`
  ADD PRIMARY KEY (`permiso_id`,`role_id`),
  ADD KEY `permiso_role_role_id_foreign` (`role_id`);

--
-- Indexes for table `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `roles_codigo_unique` (`codigo`);

--
-- Indexes for table `role_user`
--
ALTER TABLE `role_user`
  ADD PRIMARY KEY (`user_id`,`role_id`),
  ADD KEY `role_user_role_id_foreign` (`role_id`);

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
-- AUTO_INCREMENT for table `alternativas`
--
ALTER TABLE `alternativas`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `cotizaciones`
--
ALTER TABLE `cotizaciones`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `historial`
--
ALTER TABLE `historial`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `permisos`
--
ALTER TABLE `permisos`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `roles`
--
ALTER TABLE `roles`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cotizaciones`
--
ALTER TABLE `cotizaciones`
  ADD CONSTRAINT `cotizaciones_alternativa_id_foreign` FOREIGN KEY (`alternativa_id`) REFERENCES `alternativas` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `permiso_role`
--
ALTER TABLE `permiso_role`
  ADD CONSTRAINT `permiso_role_permiso_id_foreign` FOREIGN KEY (`permiso_id`) REFERENCES `permisos` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `permiso_role_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `role_user`
--
ALTER TABLE `role_user`
  ADD CONSTRAINT `role_user_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `role_user_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
