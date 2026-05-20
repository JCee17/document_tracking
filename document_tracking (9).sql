-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 20, 2026 at 06:19 PM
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
-- Database: `document_tracking`
--

-- --------------------------------------------------------

--
-- Table structure for table `blockchain_ledger`
--

CREATE TABLE `blockchain_ledger` (
  `id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `hash_ref` varchar(255) DEFAULT NULL,
  `original_title` varchar(255) DEFAULT NULL,
  `ref_no` varchar(100) DEFAULT NULL,
  `department` varchar(100) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `title` varchar(255) DEFAULT NULL,
  `reference_no` varchar(100) DEFAULT NULL,
  `current_hash` varchar(255) DEFAULT NULL,
  `previous_hash` varchar(255) DEFAULT NULL,
  `action` varchar(50) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Approved',
  `description` text DEFAULT NULL,
  `priority` varchar(50) DEFAULT NULL,
  `ledger_hash` varchar(255) DEFAULT NULL,
  `submitted_by` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blockchain_ledger`
--

INSERT INTO `blockchain_ledger` (`id`, `document_id`, `hash_ref`, `original_title`, `ref_no`, `department`, `file_path`, `created_at`, `title`, `reference_no`, `current_hash`, `previous_hash`, `action`, `status`, `description`, `priority`, `ledger_hash`, `submitted_by`) VALUES
(17, 82, '3c5f09a8732ceb9bbeed5f47348dd5d15fc95880d92753be9462648e9534717b', NULL, NULL, 'Administration', 'doc_6a000e81290bd_1778388609.pdf', '2026-05-10 06:51:04', 'Select', 'REF-6A000E812A052', '29e57267c268b9b3247c5bbd91a6973a339fc4e1eb42b5ad73b1b04e930cb1ba', '0000000000000000000000000000000000000000000000000000000000000000', 'approved', 'Approved', '', 'medium', '803fc8f9d6328a78e1c7dd446b939f381ac82f58937e75d7e9d4920230120a62', 15),
(18, 80, '9820ae718d92359a71cda135b586d1bf2693a850aa5f88b7735dc0d132c9b9e6', NULL, NULL, 'Finance', 'doc_69f7c6606d0e6_1777845856.pdf', '2026-05-10 07:01:53', 'bago', 'REF-69F7C6606EA43', '10cb5604d25258409ce3da518548d1d05e97e52a53c2fc036bf95a788d2f4a27', '3c5f09a8732ceb9bbeed5f47348dd5d15fc95880d92753be9462648e9534717b', 'approved', 'Approved', '', 'medium', '24c3eb193c85b443769f4d592209c6be68ba4ea7830b1152808a531ceecb17fe', 15),
(19, 83, 'e4bca1e24f00ad68a67ff5322ebfe574f835247b713c8c20dbf29ed24f03a81e', NULL, NULL, 'Finance', 'doc_6a00a95ccedd6_1778428252.pdf', '2026-05-10 17:51:55', 'Finance', 'REF-6A00A95CCFBEC', '8463ef2eae7b05a4705e2867a72bdb5316da63f408c20753684a67eab7a0e68c', '9820ae718d92359a71cda135b586d1bf2693a850aa5f88b7735dc0d132c9b9e6', 'approved', 'Approved', '', 'medium', '0071938fe65d09ae38167dbe6b61e5cb09640cf3ed05bebe1376d41df4d5ffc6', 15),
(20, 84, 'ccf48dbb24630e2c6cc5da9daba7293840b3b721e63224dec4ecb14f4ef816d4', NULL, NULL, 'HR Department', 'doc_6a00ad023ec7b_1778429186.pdf', '2026-05-10 18:10:10', 'Financial', 'REF-6A00AD023F89D', 'f2fb32888638ddfbca0483ee106ec96146ecfe413546248499984a96d659f756', 'e4bca1e24f00ad68a67ff5322ebfe574f835247b713c8c20dbf29ed24f03a81e', 'approved', 'Approved', '', 'medium', '0071938fe65d09ae38167dbe6b61e5cb09640cf3ed05bebe1376d41df4d5ffc6', 6),
(21, 85, 'd18ae2fdac89efd5a0e8c92c80c3d04c511fa27ed72b0b7e42d7a80e5d40f504', NULL, NULL, 'Administration', 'doc_6a014bd55c7a1_1778469845.pdf', '2026-05-11 05:24:45', 'q', 'REF-6A014BD55CE02', 'a72ff0e738b9835d8b640ab89cdd42b3ce6e2802d76eec1866be88305d0a1891', 'ccf48dbb24630e2c6cc5da9daba7293840b3b721e63224dec4ecb14f4ef816d4', 'approved', 'Approved', '', 'medium', '0071938fe65d09ae38167dbe6b61e5cb09640cf3ed05bebe1376d41df4d5ffc6', 6),
(22, 86, 'aae57af6e3fe0e4ce3959ad4660da87c0b66b3ce14b4cf943451b2cd35977a77', NULL, NULL, 'Administration', 'doc_6a014d54b97f0_1778470228.pdf', '2026-05-11 05:31:00', 'w', 'REF-6A014D54BD0B7', '44e7f026137b936c25a16ce9260a61011fd595cfad09cfffd1f3e333789d7f2a', 'd18ae2fdac89efd5a0e8c92c80c3d04c511fa27ed72b0b7e42d7a80e5d40f504', 'approved', 'Approved', '', 'medium', '0071938fe65d09ae38167dbe6b61e5cb09640cf3ed05bebe1376d41df4d5ffc6', 6),
(23, 87, 'cc93d255d1e8f754e07fb3d64d2c641a6f6d4c4425bfe78adacbcfc52c3c9e74', NULL, NULL, 'Administration', 'doc_6a014daf817ae_1778470319.pdf', '2026-05-11 05:43:44', 'f', 'REF-6A014DAF81F53', '7e1842a33b843e1040256ccff998cddb0ba62225164a1b9a7c85ee3fcaf1a901', 'aae57af6e3fe0e4ce3959ad4660da87c0b66b3ce14b4cf943451b2cd35977a77', 'approved', 'Approved', '', 'medium', '19cbe25fe00288e758aeade3cbfd4ccff9cc8207f0f57f43f354c4d2b091cdcd', 6),
(24, 88, '5f58e6982f81e66cdeeb8107716e07409e8a6e6355c1c823be03d8d218cc5504', NULL, NULL, 'Administration', 'doc_6a015264b36b9_1778471524.pdf', '2026-05-11 05:53:11', 'test', 'REF-6A015264B4967', '5c9b28024a5a87369778c32e71bc1c5b50a73e571853cd89b69a1d441a3b2954', 'cc93d255d1e8f754e07fb3d64d2c641a6f6d4c4425bfe78adacbcfc52c3c9e74', 'approved', 'Approved', '', 'medium', '0071938fe65d09ae38167dbe6b61e5cb09640cf3ed05bebe1376d41df4d5ffc6', 15);

-- --------------------------------------------------------

--
-- Table structure for table `departments`
--

CREATE TABLE `departments` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `departments`
--

INSERT INTO `departments` (`id`, `name`) VALUES
(5, 'Administration'),
(3, 'Finance'),
(1, 'HR Department'),
(2, 'Logistics'),
(4, 'Operations');

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `reference_no` varchar(50) NOT NULL,
  `description` text DEFAULT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_type` varchar(10) NOT NULL,
  `file_size` int(11) NOT NULL,
  `department` varchar(50) NOT NULL,
  `submitted_by` int(11) NOT NULL,
  `status` enum('For Review','Pending Department Approval','Pending Admin Approval','Approved','Rejected','Released') NOT NULL DEFAULT 'For Review',
  `priority` enum('low','medium','high','urgent') DEFAULT 'medium',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `approved_at` datetime DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL,
  `last_updated` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ledger_hash` varchar(128) DEFAULT NULL,
  `released_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `documents`
--

INSERT INTO `documents` (`id`, `title`, `reference_no`, `description`, `file_path`, `file_type`, `file_size`, `department`, `submitted_by`, `status`, `priority`, `created_at`, `updated_at`, `approved_at`, `rejected_at`, `last_updated`, `ledger_hash`, `released_at`) VALUES
(21, 'fgdfg', 'REF-693EF1E10FF37', '', 'doc_693ef1e105a849.75407155_SAMPLE_TEMPLATE_MOA_OJT.docx', '', 0, 'Finance', 1, 'Approved', 'medium', '2025-12-14 17:20:33', '2025-12-14 17:20:42', '2025-12-15 01:20:42', NULL, '2025-12-14 17:20:42', NULL, NULL),
(22, 'ffdfd', 'REF-693F01942D4AC', '', 'doc_693f01942c66a6.00216553_STRESS_NAKO_.docx', '', 0, 'Finance', 1, 'Approved', 'high', '2025-12-14 18:27:32', '2025-12-14 18:31:58', '2025-12-15 02:31:58', NULL, '2025-12-14 18:31:58', NULL, NULL),
(23, 'knk', 'REF-693F04570FF29', '', 'doc_693f04570fcf59.14202929_STRESS_NAKO_.docx', '', 0, 'Administration', 6, 'Approved', 'medium', '2025-12-14 18:39:19', '2025-12-14 18:54:03', '2025-12-15 02:54:03', NULL, '2025-12-14 18:54:03', NULL, NULL),
(24, 'qqqq', 'REF-693F09E074C47', '', 'doc_693f09e074a1c5.23615693_STRESS_NAKO_.docx', '', 0, 'HR Department', 1, 'Approved', 'urgent', '2025-12-14 19:02:56', '2026-01-27 15:09:04', '2026-01-27 15:09:04', NULL, '2026-01-27 15:09:04', NULL, NULL),
(25, 'aaa', 'REF-6978E695465B8', '', 'doc_6978e6954630b4.13724594_Daxena_Final.pdf', '', 0, 'Administration', 6, 'Rejected', 'medium', '2026-01-27 16:23:49', '2026-01-27 16:25:19', NULL, '2026-01-27 16:25:19', '2026-01-27 16:25:19', NULL, NULL),
(26, 'qewkjfewbhf', 'REF-69969603D035B', '', 'doc_69969603cfda99.27654455_Front_Page.docx', '', 0, 'HR Department', 1, 'Approved', 'medium', '2026-02-19 04:48:03', '2026-04-29 09:50:51', '2026-04-29 09:50:51', NULL, '2026-04-29 09:50:51', NULL, NULL),
(27, 'random', 'REF-6997B7AAF12F8', '', 'doc_6997b7aaf0de40.57341810_Book1.xlsx', '', 0, 'Finance', 1, 'Pending Department Approval', 'medium', '2026-02-20 01:23:54', '2026-02-20 01:23:54', NULL, NULL, '2026-02-20 01:23:54', NULL, NULL),
(28, 'hi', 'REF-699F9DEE2C88F', '', 'doc_699f9dee2b1b68.88044083_DEVELOPMENT_OF_AN_ONLINE_DOCUMENT_TRACKING_SYSTEM_PNP_REGION_4A__ENHANCING_EFFICIENCY_AND_TRANSPARENCY_IN_DOCUMENTS_MANAGEMENT__1_.docx', '', 0, 'Finance', 1, 'Pending Department Approval', 'medium', '2026-02-26 01:12:14', '2026-02-26 01:12:14', NULL, NULL, '2026-02-26 01:12:14', NULL, NULL),
(29, 'thesis', 'REF-699FA0CE383FC', '', 'doc_699fa0ce37d3a5.70960621_Front_Page.docx', '', 0, 'Operations', 1, 'Pending Department Approval', 'medium', '2026-02-26 01:24:30', '2026-02-26 01:24:30', NULL, NULL, '2026-02-26 01:24:30', NULL, NULL),
(30, 'YES', 'REF-699FA33917C71', '', 'doc_699fa3391722d2.01266830_resume.docx', '', 0, 'Finance', 1, 'Pending Department Approval', 'medium', '2026-02-26 01:34:49', '2026-02-26 01:34:49', NULL, NULL, '2026-02-26 01:34:49', '5dd6a20ff80041ef0731bd74500a2d18c59e121a49396b54cc86260413918d08', NULL),
(31, 'Request', 'REF-69A7B7E9423F2', '', 'doc_69a7b7e941b1f7.71039520_Soliza_local_1.docx', '', 0, 'Logistics', 1, 'Pending Department Approval', 'medium', '2026-03-04 04:41:13', '2026-03-04 04:41:13', NULL, NULL, '2026-03-04 04:41:13', 'fe9af4b8884d02483b3cf857c60b779d544d5cf12e5ebfa0121d283e629b6fb7', NULL),
(33, 'Request Letter', 'REF-69A7BC295ED36', '', 'doc_69a7bc295e6eb8.58004502_resume.docx', '', 0, 'HR Department', 1, 'Approved', 'medium', '2026-03-04 04:59:21', '2026-03-04 05:00:02', '2026-03-04 05:00:02', NULL, '2026-03-04 05:00:02', '6e5486c391d9dcc6db74286f552f3df302044fe73b8b22bff38ab3a07ef54254', NULL),
(34, 'Memorandum', 'REF-69A7D86B46A4F', '', 'doc_69a7d86b461bb1.21953558_MOA_OJTProgram_DEPED-SDO_LAGUNA.docx', '', 0, 'HR Department', 1, 'Released', 'medium', '2026-03-04 06:59:55', '2026-04-30 05:00:23', '2026-03-04 07:05:12', NULL, '2026-04-30 05:00:23', '65577eb8e2b76cedc47f0766bba3eacca7a97b26ab6ff6fbf6548606203f5433', '2026-04-30 05:00:23'),
(35, 'dfkjdnfjdfn', 'REF-69A7DBD46C5BE', '', 'doc_69a7dbd46c0544.14101892_resume.docx', '', 0, 'HR Department', 1, 'Approved', 'medium', '2026-03-04 07:14:28', '2026-04-29 09:49:16', '2026-04-29 09:49:16', NULL, '2026-04-29 09:49:16', '5b855594d3b69654daebb2b543b2d01d8398d439a3d233a1edaff646fe609b9f', NULL),
(36, 'bacd', 'REF-69A7DC3A8AC00', '', 'doc_69a7dc3a8a7993.79189945_webinar.docx', '', 0, 'HR Department', 1, 'Approved', 'medium', '2026-03-04 07:16:10', '2026-04-29 09:46:06', '2026-04-29 09:46:06', NULL, '2026-04-29 09:46:06', '14bd9eecddc88bb9dd29134d10a1a5501b443a8c9306856d4c2f47f84853b447', NULL),
(43, 'manuscript', 'REF-69D439675614E', 'hehe', 'doc_69d43967553e56.22744945_SUMMARY-OF-RECOMMENDATIONS-TEMPLATE.pdf', '', 0, 'Administration', 14, 'Approved', 'medium', '2026-04-06 22:53:27', '2026-04-06 22:54:22', '2026-04-06 22:54:22', NULL, '2026-04-06 22:54:22', 'b4c55e393cf4a4e74a1184a6c5509ee38fb0c12547d9f9ac589ab312ba5ccbea', NULL),
(44, 'gryryuj', 'REF-69D452DD12ACC', '', 'doc_69d452dd125537.87802716_02_RC-_Rating_Sheet.pdf', '', 0, 'HR Department', 6, 'Approved', 'medium', '2026-04-07 00:42:05', '2026-04-07 00:44:16', '2026-04-07 00:44:16', NULL, '2026-04-07 00:44:16', '96b5b6b8bec2285e58e1860ce5b7629df0c95d5201856cacbd9c0f9ab3907a9c', NULL),
(45, 'cvhfftutfh', 'REF-69D454C6C85DD', '', 'doc_69d454c6c80554.30055931_SUMMARY-OF-RECOMMENDATIONS-TEMPLATE.pdf', '', 0, 'HR Department', 6, 'Approved', 'medium', '2026-04-07 00:50:14', '2026-04-07 00:51:02', '2026-04-07 00:51:02', NULL, '2026-04-07 00:51:02', '65a85b179cf7760cf287dc8a0afae7ed6df60b2dd097ceeafe38381a24003911', NULL),
(46, '1', 'REF-69D49F50A3F94', '', 'oc_69d49f50a36188.29748932_02_RC-_Rating_Sheet.pdf', '', 0, 'Administration', 15, 'Approved', 'medium', '2026-04-07 06:08:16', '2026-04-07 06:14:38', '2026-04-07 06:09:17', NULL, '2026-04-07 06:14:38', 'c146cb4e735fedeaf41889e431e1b3e97c528ff4c32eccfb715e245eb716a0b4', NULL),
(47, 'memo', 'REF-69D4DF63997F6', '', 'doc_69d4df63992733.91565273_SUMMARY-OF-RECOMMENDATIONS-TEMPLATE.pdf', '', 0, 'HR Department', 1, 'Approved', 'medium', '2026-04-07 10:41:39', '2026-04-29 09:45:45', '2026-04-29 09:45:45', NULL, '2026-04-29 09:45:45', 'd03e3ae2fc4e2060279f4b858a2a768e4bf7c40d54c4af67debf5e5dc27a6394', NULL),
(48, 'letter', 'REF-69D4E90A9CE69', '', 'doc_69d4e90a9ca0b2.43239319_SUMMARY-OF-RECOMMENDATIONS-TEMPLATE.pdf', '', 0, 'HR Department', 1, 'Approved', 'medium', '2026-04-07 11:22:50', '2026-04-29 09:41:58', '2026-04-29 09:41:58', NULL, '2026-04-29 09:41:58', 'cec36da358b135f2dba7e28d0334b95419da7674b36f3434409f2b4ad6222907', NULL),
(49, 'report', 'REF-69D4FAE22EA53', '', 'doc_69d4fae22e5a03.12090446_MELICIO_CHAPTER_3.pdf', '', 0, 'Administration', 15, 'Pending Department Approval', 'medium', '2026-04-07 12:38:58', '2026-04-07 12:38:58', NULL, NULL, '2026-04-07 12:38:58', 'e2a51ea1059b4bed635371011490bd53590c94cdd9e6be41afc3fa147920e573', NULL),
(50, 'request', 'REF-69D506B6B88C6', '', 'doc_69d506b6b80865.96700232_PILA_PASABUY_FINAL_Manuscriptnewwwww.pdf', '', 0, 'Finance', 15, 'Pending Department Approval', 'medium', '2026-04-07 13:29:26', '2026-04-07 13:29:27', NULL, NULL, '2026-04-07 13:29:27', '10bec439dab6646c23093674b9c2e703e02057495b9be95a046171add9bd288c', NULL),
(51, 'reports', 'REF-69D508067D30D', '', 'doc_69d508067cf657.12278752_CCS-APPLICATION-FOR-ORAL-DEFENSE.pdf', '', 0, 'Operations', 15, 'Pending Department Approval', 'medium', '2026-04-07 13:35:02', '2026-04-07 13:35:02', NULL, NULL, '2026-04-07 13:35:02', '4940cf2795946d320d08da41a77eb334f2c1c0ce537c50fc74681dca263fdc13', NULL),
(52, 'request', 'REF-69D78275A5DD1', '', 'doc_69d78275a53029.88074141_Library_Survey.pdf', '', 0, 'Finance', 15, 'Pending Department Approval', 'medium', '2026-04-09 10:41:57', '2026-04-09 13:55:03', NULL, NULL, '2026-04-09 13:55:03', 'f04c94b561718d00d2c4acb9f98c948474dc568c6e5c066f89bdd7bd674618e5', NULL),
(53, 'thesis manuscript', 'REF-69D7B30060890', '', 'doc_69d7b3006013d7.10728454_A_LINEAR_STRUCTURE.pdf', '', 0, 'Finance', 15, 'Pending Department Approval', 'medium', '2026-04-09 14:09:04', '2026-04-09 14:09:04', NULL, NULL, '2026-04-09 14:09:04', '4ce1deae5dfac128da717aeb7001c9d27dbd8abf12771dfaafc50f246caff891', NULL),
(54, 'form', 'REF-69D7B67BA418E', '', 'doc_69d7b67ba3aee6.38264841_MOA_OJTProgram_DEPED-SDO_LAGUNA.pdf', 'pdf', 0, 'Finance', 15, 'Pending Department Approval', 'medium', '2026-04-09 14:23:55', '2026-04-09 14:23:55', NULL, NULL, '2026-04-09 14:23:55', '76a3fdd3c9bf6b6fb2751a5176c3dd9e83daf2eddaa85b31600e84bfd1e05f32', NULL),
(55, 'communication letter', 'REF-69D7B75C81E4D', '', 'doc_69d7b75c8091e3.41361027_online_lspusys_com_print_form_214804.pdf', 'pdf', 0, 'Operations', 15, 'Pending Department Approval', 'medium', '2026-04-09 14:27:40', '2026-04-09 14:27:40', NULL, NULL, '2026-04-09 14:27:40', NULL, NULL),
(56, 'reporting', 'REF-69D7BA02039C0', '', 'doc_69d7ba02033757.90065056_Class_Schedule.pdf', 'pdf', 0, 'Finance', 15, 'Pending Department Approval', 'medium', '2026-04-09 14:38:58', '2026-04-09 14:38:58', NULL, NULL, '2026-04-09 14:38:58', NULL, NULL),
(57, 'incident report', 'REF-69D7BC347F67D', '', 'doc_69d7bc347f0f88.72483266_DEVELOPMENT_OF_AN_ONLINE_DOCUMENT_TRACKING_SYSTEM_PNP_REGION_4A__ENHANCING_EFFICIENCY_AND_TRANSPARENCY_IN_DOCUMENTS_MANAGEMENT.pdf', 'pdf', 0, 'Logistics', 15, 'Pending Department Approval', 'medium', '2026-04-09 14:48:20', '2026-04-09 14:48:20', NULL, NULL, '2026-04-09 14:48:20', NULL, NULL),
(58, 'approval', 'REF-69D7BCB93E05B', '', 'doc_69d7bcb93dc067.23157518_frame.pdf', 'pdf', 0, 'Finance', 15, 'Pending Department Approval', 'medium', '2026-04-09 14:50:33', '2026-04-09 14:50:33', NULL, NULL, '2026-04-09 14:50:33', NULL, NULL),
(59, 'approval sheet', 'REF-69D7BD8244953', '', 'doc_69d7bd824456d0.40158931_CCS_APPLICATION_FOR_ORAL_DEFENSE.pdf', 'pdf', 0, 'Operations', 15, 'Pending Department Approval', 'medium', '2026-04-09 14:53:54', '2026-04-09 14:53:54', NULL, NULL, '2026-04-09 14:53:54', NULL, NULL),
(60, 'request memo', 'REF-69D82D29416A9', '', 'doc_69d82d2940a972.43237970_CCS_Intern_ID_2026.pdf', 'pdf', 0, 'Operations', 15, 'Approved', 'medium', '2026-04-09 22:50:17', '2026-04-30 01:16:51', '2026-04-30 01:16:51', NULL, '2026-04-30 01:16:51', NULL, NULL),
(69, 'test', 'REF-69D832C249258', '', 'doc_69d832c2483011.56087492_Operating_Systems_Basics_certificate_soliza_juliannchris_gmail_com_ced5703c_80ca_47b3_93d7_c41043aee5ad.pdf', 'pdf', 230587, 'Administration', 15, 'Rejected', 'medium', '2026-04-09 23:14:10', '2026-04-30 01:02:36', NULL, '2026-04-30 01:02:36', '2026-04-30 01:02:36', 'e1af50ab0efffaf8a12b199ad94068e8aa8e27fe9a71902d7ce15cb3ff2dc0ff', NULL),
(70, 'memo report', 'REF-69D8600EB180A', '', 'doc_69d8600eb082d5.00888165_Library_Survey__1_.pdf', 'pdf', 1114448, 'Logistics', 15, 'Approved', 'medium', '2026-04-10 02:27:26', '2026-04-30 01:08:49', '2026-04-30 01:08:49', NULL, '2026-04-30 01:08:49', '90013af816048a17ebc4a92a07098318a09e0b40d3aa5424d53d5ab8da0fb9a0', NULL),
(71, 'req test', 'REF-69D861176B7CF', '', 'doc_69d861176b147_1775788311.pdf', 'pdf', 90137, 'Finance', 15, '', 'medium', '2026-04-10 02:31:51', '2026-04-10 02:45:45', NULL, NULL, '2026-04-10 02:45:45', '77d598bd704dc857c72a8aae5d033b221c83c86c2737aa66119ca9067f474e6e', NULL),
(72, 'testing report', 'REF-69D868634578B', '', 'doc_69d8686344e39_1775790179.pdf', 'pdf', 586624, 'Logistics', 15, '', 'medium', '2026-04-10 03:02:59', '2026-04-10 03:02:59', NULL, NULL, '2026-04-10 03:02:59', '129a2e744bc48eb29f248f883ec40d1de7f8a3eb2f1fd0bc254a14af7159c64c', NULL),
(73, 'oppoo', 'REF-69F1CE718A7E4', '', 'doc_69f1ce71898bd_1777454705.pdf', 'pdf', 39791, 'HR Department', 1, 'Approved', 'medium', '2026-04-29 09:25:05', '2026-04-29 09:37:03', '2026-04-29 09:37:03', NULL, '2026-04-29 09:37:03', 'b4f6f3546158d5322064a791e6faa699592e9c5ac4e7f8f06375cce828954e7a', NULL),
(74, 'report ulet', 'REF-69F1D7966D70B', '', 'doc_69f1d7966c427_1777457046.pdf', 'pdf', 1428012, 'Administration', 15, 'Approved', 'medium', '2026-04-29 10:04:06', '2026-04-29 10:05:09', '2026-04-29 10:05:09', NULL, '2026-04-29 10:05:09', '4e6e7905b7f57dcb4aca09ccc48878835ba96677ffa696bcc9b3b1950e453792', NULL),
(75, 'testing', 'REF-69F1DB01515E7', '', 'doc_69f1db0150310_1777457921.pdf', 'pdf', 39791, 'HR Department', 1, 'Approved', 'medium', '2026-04-29 10:18:41', '2026-04-29 10:20:14', '2026-04-29 10:20:14', NULL, '2026-04-29 10:20:14', 'b4f6f3546158d5322064a791e6faa699592e9c5ac4e7f8f06375cce828954e7a', NULL),
(76, 'thesis testing', 'REF-69F1DE6BD1809', '', 'doc_69f1de6bd06f8_1777458795.pdf', 'pdf', 1428012, 'HR Department', 1, 'Approved', 'medium', '2026-04-29 10:33:15', '2026-04-29 10:44:57', '2026-04-29 10:44:57', NULL, '2026-04-29 10:44:57', '4e6e7905b7f57dcb4aca09ccc48878835ba96677ffa696bcc9b3b1950e453792', NULL),
(77, 'normal', 'REF-69F2DE124F5EE', '', 'doc_69f2de124df2f_1777524242.pdf', 'pdf', 1428012, 'Administration', 15, 'Approved', 'medium', '2026-04-30 04:44:02', '2026-04-30 04:46:02', '2026-04-30 04:46:02', NULL, '2026-04-30 04:46:02', '4e6e7905b7f57dcb4aca09ccc48878835ba96677ffa696bcc9b3b1950e453792', NULL),
(78, 'memo', 'REF-69F313CD7BD2D', '', 'doc_69f313cd7aa83_1777537997.pdf', 'pdf', 1114448, 'Finance', 1, 'For Review', 'medium', '2026-04-30 08:33:17', '2026-04-30 08:33:17', NULL, NULL, '2026-04-30 08:33:17', '90013af816048a17ebc4a92a07098318a09e0b40d3aa5424d53d5ab8da0fb9a0', NULL),
(79, 'memo', 'REF-69F31498242B8', '', 'doc_69f314982378f_1777538200.pdf', 'pdf', 1428012, 'HR Department', 1, 'For Review', 'medium', '2026-04-30 08:36:40', '2026-04-30 08:36:40', NULL, NULL, '2026-04-30 08:36:40', '4e6e7905b7f57dcb4aca09ccc48878835ba96677ffa696bcc9b3b1950e453792', NULL),
(80, 'bago', 'REF-69F7C6606EA43', '', 'doc_69f7c6606d0e6_1777845856.pdf', 'pdf', 156898, 'Finance', 15, 'Approved', 'medium', '2026-05-03 22:04:16', '2026-05-10 05:01:53', '2026-05-10 05:01:53', NULL, '2026-05-10 05:01:53', '24c3eb193c85b443769f4d592209c6be68ba4ea7830b1152808a531ceecb17fe', NULL),
(81, 'Cyber Sec Advisory', 'REF-69F85392BAEB5', '', 'doc_69f85392b9c5c_1777882002.pdf', 'pdf', 156898, 'Logistics', 1, 'For Review', 'medium', '2026-05-04 08:06:42', '2026-05-04 08:06:42', NULL, NULL, '2026-05-04 08:06:42', '24c3eb193c85b443769f4d592209c6be68ba4ea7830b1152808a531ceecb17fe', NULL),
(82, 'Select', 'REF-6A000E812A052', '', 'doc_6a000e81290bd_1778388609.pdf', 'pdf', 205458, 'Administration', 15, 'Approved', 'medium', '2026-05-10 04:50:09', '2026-05-10 04:51:04', '2026-05-10 04:51:04', NULL, '2026-05-10 04:51:04', '803fc8f9d6328a78e1c7dd446b939f381ac82f58937e75d7e9d4920230120a62', NULL),
(83, 'Finance', 'REF-6A00A95CCFBEC', '', 'doc_6a00a95ccedd6_1778428252.pdf', 'pdf', 1312882, 'Finance', 15, 'Approved', 'medium', '2026-05-10 15:50:52', '2026-05-10 15:51:55', '2026-05-10 15:51:55', NULL, '2026-05-10 15:51:55', '0071938fe65d09ae38167dbe6b61e5cb09640cf3ed05bebe1376d41df4d5ffc6', NULL),
(84, 'Financial', 'REF-6A00AD023F89D', '', 'doc_6a00ad023ec7b_1778429186.pdf', 'pdf', 1312882, 'HR Department', 6, 'Approved', 'medium', '2026-05-10 16:06:26', '2026-05-10 16:10:10', '2026-05-10 16:10:10', NULL, '2026-05-10 16:10:10', '0071938fe65d09ae38167dbe6b61e5cb09640cf3ed05bebe1376d41df4d5ffc6', NULL),
(85, 'q', 'REF-6A014BD55CE02', '', 'doc_6a014bd55c7a1_1778469845.pdf', 'pdf', 1312882, 'Administration', 6, 'Approved', 'medium', '2026-05-11 03:24:05', '2026-05-11 03:24:45', '2026-05-11 03:24:45', NULL, '2026-05-11 03:24:45', '0071938fe65d09ae38167dbe6b61e5cb09640cf3ed05bebe1376d41df4d5ffc6', NULL),
(86, 'w', 'REF-6A014D54BD0B7', '', 'doc_6a014d54b97f0_1778470228.pdf', 'pdf', 1312882, 'Administration', 6, 'Approved', 'medium', '2026-05-11 03:30:28', '2026-05-11 03:31:00', '2026-05-11 03:31:00', NULL, '2026-05-11 03:31:00', '0071938fe65d09ae38167dbe6b61e5cb09640cf3ed05bebe1376d41df4d5ffc6', NULL),
(87, 'f', 'REF-6A014DAF81F53', '', 'doc_6a014daf817ae_1778470319.pdf', 'pdf', 5315678, 'Administration', 6, 'Approved', 'medium', '2026-05-11 03:31:59', '2026-05-11 03:43:44', '2026-05-11 03:43:44', NULL, '2026-05-11 03:43:44', '19cbe25fe00288e758aeade3cbfd4ccff9cc8207f0f57f43f354c4d2b091cdcd', NULL),
(88, 'test', 'REF-6A015264B4967', '', 'doc_6a015264b36b9_1778471524.pdf', 'pdf', 1312882, 'Administration', 15, 'Approved', 'medium', '2026-05-11 03:52:04', '2026-05-11 03:53:11', '2026-05-11 03:53:11', NULL, '2026-05-11 03:53:11', '0071938fe65d09ae38167dbe6b61e5cb09640cf3ed05bebe1376d41df4d5ffc6', NULL);

--
-- Triggers `documents`
--
DELIMITER $$
CREATE TRIGGER `after_document_update` AFTER UPDATE ON `documents` FOR EACH ROW BEGIN
    -- I-check kung nagbago ang title
    IF OLD.title <> NEW.title THEN
        INSERT INTO document_history (document_id, action, old_value, new_value, changed_by)
        VALUES (NEW.id, 'Updated Title (DB Manual)', OLD.title, NEW.title, 'Database Admin');
    END IF;

    -- I-check kung nagbago ang status
    IF OLD.status <> NEW.status THEN
        INSERT INTO document_history (document_id, action, old_value, new_value, changed_by)
        VALUES (NEW.id, 'Status Changed (DB Manual)', OLD.status, NEW.status, 'Database Admin');
    END IF;
END
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `document_department_sequence`
--

CREATE TABLE `document_department_sequence` (
  `id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `department` varchar(50) NOT NULL,
  `sequence_order` int(11) NOT NULL,
  `approval_status` enum('Pending','Approved','Rejected') DEFAULT 'Pending',
  `approved_at` datetime DEFAULT NULL,
  `rejected_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `document_department_sequence`
--

INSERT INTO `document_department_sequence` (`id`, `document_id`, `department`, `sequence_order`, `approval_status`, `approved_at`, `rejected_at`) VALUES
(24, 21, 'Finance', 1, 'Approved', '2025-12-15 01:20:42', NULL),
(25, 22, 'Finance', 1, 'Approved', '2025-12-15 02:31:58', NULL),
(26, 23, 'Administration', 1, 'Approved', '2025-12-15 02:54:03', NULL),
(27, 24, 'HR Department', 1, 'Approved', '2026-01-27 15:09:04', NULL),
(28, 25, 'Administration', 1, 'Rejected', NULL, '2026-01-27 16:25:19'),
(29, 26, 'HR Department', 1, 'Approved', '2026-04-29 09:50:51', NULL),
(30, 27, 'Finance', 1, 'Pending', NULL, NULL),
(31, 28, 'Finance', 1, 'Pending', NULL, NULL),
(32, 29, 'Operations', 1, 'Pending', NULL, NULL),
(33, 30, 'Finance', 1, 'Pending', NULL, NULL),
(34, 31, 'Logistics', 1, 'Pending', NULL, NULL),
(36, 33, 'HR Department', 1, 'Approved', '2026-03-04 05:00:02', NULL),
(37, 34, 'HR Department', 1, 'Approved', '2026-03-04 07:05:12', NULL),
(38, 35, 'HR Department', 1, 'Approved', '2026-04-29 09:49:16', NULL),
(39, 36, 'HR Department', 1, 'Approved', '2026-04-29 09:46:06', NULL),
(46, 43, 'Administration', 1, 'Approved', '2026-04-06 22:54:22', NULL),
(47, 44, 'HR Department', 1, 'Approved', '2026-04-07 00:44:16', NULL),
(48, 45, 'HR Department', 1, 'Approved', '2026-04-07 00:51:02', NULL),
(49, 46, 'Administration', 1, 'Approved', '2026-04-07 06:09:17', NULL),
(50, 47, 'HR Department', 1, 'Approved', '2026-04-29 09:45:45', NULL),
(51, 48, 'HR Department', 1, 'Approved', '2026-04-29 09:41:58', NULL),
(52, 49, 'Administration', 1, 'Pending', NULL, NULL),
(53, 50, 'Finance', 1, 'Pending', NULL, NULL),
(54, 51, 'Operations', 1, 'Pending', NULL, NULL),
(55, 52, 'Finance', 1, 'Pending', NULL, NULL),
(56, 53, 'Finance', 1, 'Pending', NULL, NULL),
(57, 54, 'Finance', 1, 'Pending', NULL, NULL),
(58, 55, 'Operations', 1, 'Pending', NULL, NULL),
(59, 56, 'Finance', 1, 'Pending', NULL, NULL),
(60, 57, 'Logistics', 1, 'Pending', NULL, NULL),
(61, 58, 'Finance', 1, 'Pending', NULL, NULL),
(62, 59, 'Operations', 1, 'Pending', NULL, NULL),
(63, 60, 'Operations', 1, 'Approved', '2026-04-30 01:16:50', NULL),
(64, 69, 'Administration', 1, 'Rejected', NULL, '2026-04-30 01:02:36'),
(65, 70, 'Logistics', 1, 'Approved', '2026-04-30 01:08:49', NULL),
(66, 71, 'Finance', 1, 'Pending', NULL, NULL),
(67, 72, 'Logistics', 1, 'Pending', NULL, NULL),
(68, 73, 'HR Department', 1, 'Approved', '2026-04-29 09:37:03', NULL),
(69, 74, 'Administration', 1, 'Approved', '2026-04-29 10:05:09', NULL),
(70, 75, 'HR Department', 1, 'Approved', '2026-04-29 10:20:14', NULL),
(71, 76, 'HR Department', 1, 'Approved', '2026-04-29 10:44:57', NULL),
(72, 77, 'Administration', 1, 'Approved', '2026-04-30 04:46:02', NULL),
(73, 78, 'Finance', 1, 'Pending', NULL, NULL),
(74, 79, 'HR Department', 1, 'Pending', NULL, NULL),
(75, 80, 'Finance', 1, 'Approved', '2026-05-10 05:01:53', NULL),
(76, 81, 'Logistics', 1, 'Pending', NULL, NULL),
(77, 82, 'Administration', 1, 'Approved', '2026-05-10 04:51:04', NULL),
(78, 83, 'Finance', 1, 'Approved', '2026-05-10 15:51:55', NULL),
(79, 84, 'HR Department', 1, 'Approved', '2026-05-10 16:10:10', NULL),
(80, 85, 'Administration', 1, 'Approved', '2026-05-11 03:24:45', NULL),
(81, 86, 'Administration', 1, 'Approved', '2026-05-11 03:31:00', NULL),
(82, 87, 'Administration', 1, 'Approved', '2026-05-11 03:43:44', NULL),
(83, 88, 'Administration', 1, 'Approved', '2026-05-11 03:53:11', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `document_files`
--

CREATE TABLE `document_files` (
  `id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `filename` varchar(255) NOT NULL,
  `uploaded_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `document_files`
--

INSERT INTO `document_files` (`id`, `document_id`, `filename`, `uploaded_at`) VALUES
(13, 21, 'doc_693ef1e105a849.75407155_SAMPLE_TEMPLATE_MOA_OJT.docx', '2025-12-15 01:20:33'),
(14, 22, 'doc_693f01942c66a6.00216553_STRESS_NAKO_.docx', '2025-12-15 02:27:32'),
(15, 23, 'doc_693f04570fcf59.14202929_STRESS_NAKO_.docx', '2025-12-15 02:39:19'),
(16, 24, 'doc_693f09e074a1c5.23615693_STRESS_NAKO_.docx', '2025-12-15 03:02:56'),
(17, 25, 'doc_6978e6954630b4.13724594_Daxena_Final.pdf', '2026-01-27 16:23:49'),
(18, 26, 'doc_69969603cfda99.27654455_Front_Page.docx', '2026-02-19 04:48:03'),
(19, 27, 'doc_6997b7aaf0de40.57341810_Book1.xlsx', '2026-02-20 01:23:54'),
(20, 28, 'doc_699f9dee2b1b68.88044083_DEVELOPMENT_OF_AN_ONLINE_DOCUMENT_TRACKING_SYSTEM_PNP_REGION_4A__ENHANCING_EFFICIENCY_AND_TRANSPARENCY_IN_DOCUMENTS_MANAGEMENT__1_.docx', '2026-02-26 01:12:14'),
(21, 29, 'doc_699fa0ce37d3a5.70960621_Front_Page.docx', '2026-02-26 01:24:30'),
(22, 30, 'doc_699fa3391722d2.01266830_resume.docx', '2026-02-26 01:34:49'),
(23, 31, 'doc_69a7b7e941b1f7.71039520_Soliza_local_1.docx', '2026-03-04 04:41:13'),
(25, 33, 'doc_69a7bc295e6eb8.58004502_resume.docx', '2026-03-04 04:59:21'),
(26, 33, '1772607340_071725.xlsx', '2026-03-04 06:55:40'),
(27, 34, 'doc_69a7d86b461bb1.21953558_MOA_OJTProgram_DEPED-SDO_LAGUNA.docx', '2026-03-04 06:59:55'),
(28, 35, 'doc_69a7dbd46c0544.14101892_resume.docx', '2026-03-04 07:14:28'),
(29, 36, 'doc_69a7dc3a8a7993.79189945_webinar.docx', '2026-03-04 07:16:10'),
(30, 36, '1772608597_mailmerge.xlsx', '2026-03-04 07:16:37'),
(41, 43, 'doc_69d43967553e56.22744945_SUMMARY-OF-RECOMMENDATIONS-TEMPLATE.pdf', '2026-04-06 22:53:27'),
(42, 43, '1775516152_02 RC- Rating Sheet.pdf', '2026-04-06 22:55:52'),
(43, 44, 'doc_69d452dd125537.87802716_02_RC-_Rating_Sheet.pdf', '2026-04-07 00:42:05'),
(44, 45, 'doc_69d454c6c80554.30055931_SUMMARY-OF-RECOMMENDATIONS-TEMPLATE.pdf', '2026-04-07 00:50:14'),
(45, 46, 'doc_69d49f50a36188.29748932_02_RC-_Rating_Sheet.pdf', '2026-04-07 06:08:16'),
(46, 46, '1775542528_SUMMARY-OF-RECOMMENDATIONS-TEMPLATE.pdf', '2026-04-07 06:15:28'),
(47, 47, 'doc_69d4df63992733.91565273_SUMMARY-OF-RECOMMENDATIONS-TEMPLATE.pdf', '2026-04-07 10:41:39'),
(48, 48, 'doc_69d4e90a9ca0b2.43239319_SUMMARY-OF-RECOMMENDATIONS-TEMPLATE.pdf', '2026-04-07 11:22:50'),
(49, 49, 'doc_69d4fae22e5a03.12090446_MELICIO_CHAPTER_3.pdf', '2026-04-07 12:38:58'),
(50, 50, 'doc_69d506b6b80865.96700232_PILA_PASABUY_FINAL_Manuscriptnewwwww.pdf', '2026-04-07 13:29:26'),
(51, 51, 'doc_69d508067cf657.12278752_CCS-APPLICATION-FOR-ORAL-DEFENSE.pdf', '2026-04-07 13:35:02'),
(52, 52, 'doc_69d78275a53029.88074141_Library_Survey.pdf', '2026-04-09 10:41:57'),
(53, 53, 'doc_69d7b3006013d7.10728454_A_LINEAR_STRUCTURE.pdf', '2026-04-09 14:09:04'),
(54, 54, 'doc_69d7b67ba3aee6.38264841_MOA_OJTProgram_DEPED-SDO_LAGUNA.pdf', '2026-04-09 14:23:55'),
(55, 55, 'doc_69d7b75c8091e3.41361027_online_lspusys_com_print_form_214804.pdf', '2026-04-09 14:27:40'),
(56, 56, 'doc_69d7ba02033757.90065056_Class_Schedule.pdf', '2026-04-09 14:38:58'),
(57, 57, 'doc_69d7bc347f0f88.72483266_DEVELOPMENT_OF_AN_ONLINE_DOCUMENT_TRACKING_SYSTEM_PNP_REGION_4A__ENHANCING_EFFICIENCY_AND_TRANSPARENCY_IN_DOCUMENTS_MANAGEMENT.pdf', '2026-04-09 14:48:20'),
(58, 58, 'doc_69d7bcb93dc067.23157518_frame.pdf', '2026-04-09 14:50:33'),
(59, 59, 'doc_69d7bd824456d0.40158931_CCS_APPLICATION_FOR_ORAL_DEFENSE.pdf', '2026-04-09 14:53:54'),
(60, 60, 'doc_69d82d2940a972.43237970_CCS_Intern_ID_2026.pdf', '2026-04-09 22:50:17'),
(61, 69, 'doc_69d832c2483011.56087492_Operating_Systems_Basics_certificate_soliza_juliannchris_gmail_com_ced5703c_80ca_47b3_93d7_c41043aee5ad.pdf', '2026-04-09 23:14:10'),
(62, 70, 'doc_69d8600eb082d5.00888165_Library_Survey__1_.pdf', '2026-04-10 02:27:26');

-- --------------------------------------------------------

--
-- Table structure for table `document_history`
--

CREATE TABLE `document_history` (
  `id` int(11) NOT NULL,
  `document_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `changed_by` varchar(100) DEFAULT 'System',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `document_history`
--

INSERT INTO `document_history` (`id`, `document_id`, `action`, `old_value`, `new_value`, `changed_by`, `created_at`) VALUES
(1, 52, 'Updated Title ', 'letter', 'request', 'Database Admin', '2026-04-09 13:55:03'),
(2, 71, 'Updated Title (DB Manual)', 'req memo', 'req test', 'Database Admin', '2026-04-10 02:45:45'),
(3, 73, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-04-29 09:37:03'),
(4, 48, 'Status Changed (DB Manual)', 'Pending Department Approval', 'Approved', 'Database Admin', '2026-04-29 09:41:58'),
(5, 47, 'Status Changed (DB Manual)', 'Pending Department Approval', 'Approved', 'Database Admin', '2026-04-29 09:45:45'),
(6, 36, 'Status Changed (DB Manual)', 'Pending Department Approval', 'Approved', 'Database Admin', '2026-04-29 09:46:06'),
(7, 35, 'Status Changed (DB Manual)', 'Pending Department Approval', 'Approved', 'Database Admin', '2026-04-29 09:49:16'),
(8, 26, 'Status Changed (DB Manual)', 'Pending Department Approval', 'Approved', 'Database Admin', '2026-04-29 09:50:51'),
(9, 74, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-04-29 10:05:09'),
(10, 75, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-04-29 10:20:14'),
(11, 76, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-04-29 10:44:57'),
(12, 69, 'Status Changed (DB Manual)', 'Pending Department Approval', 'Rejected', 'Database Admin', '2026-04-30 01:02:36'),
(13, 70, 'Status Changed (DB Manual)', 'Pending Department Approval', 'Approved', 'Database Admin', '2026-04-30 01:08:49'),
(14, 60, 'Status Changed (DB Manual)', 'Pending Department Approval', 'Approved', 'Database Admin', '2026-04-30 01:16:51'),
(15, 77, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-04-30 04:46:02'),
(16, 34, 'Status Changed (DB Manual)', 'Approved', 'Released', 'Database Admin', '2026-04-30 05:00:23'),
(17, 82, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-05-10 04:51:04'),
(18, 80, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-05-10 05:01:53'),
(19, 83, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-05-10 15:51:55'),
(20, 84, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-05-10 16:10:10'),
(21, 85, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-05-11 03:24:45'),
(22, 86, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-05-11 03:31:00'),
(23, 87, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-05-11 03:43:44'),
(24, 88, 'Status Changed (DB Manual)', 'For Review', 'Approved', 'Database Admin', '2026-05-11 03:53:11');

-- --------------------------------------------------------

--
-- Table structure for table `document_settings`
--

CREATE TABLE `document_settings` (
  `id` int(11) NOT NULL,
  `type` varchar(255) NOT NULL,
  `value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `document_settings`
--

INSERT INTO `document_settings` (`id`, `type`, `value`) VALUES
(1, 'priority', 'High'),
(2, 'priority', 'Medium'),
(3, 'priority', 'Low'),
(4, 'status', 'Pending'),
(5, 'status', 'Approved'),
(6, 'status', 'Rejected'),
(7, 'status', 'In Progress');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `document_id` int(11) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `document_id`, `message`, `is_read`, `created_at`) VALUES
(19, 1, 24, 'Great news! Your document \'qqqq\' has been approved.', 1, '2026-01-27 15:09:04'),
(20, 6, 25, 'Your document \'aaa\' has been rejected. Please review and resubmit if necessary.', 1, '2026-01-27 16:25:19'),
(22, 1, 33, 'Great news! Your document \'Request Letter\' has been approved.', 1, '2026-03-04 05:00:02'),
(23, 1, 34, 'Great news! Your document \'Memorandum\' has been approved.', 1, '2026-03-04 07:05:12'),
(25, 14, 43, 'Great news! Your document \'manuscript\' has been approved.', 1, '2026-04-06 22:54:22'),
(26, 6, 44, 'Great news! Your document \'gryryuj\' has been approved.', 1, '2026-04-07 00:44:16'),
(27, 6, 45, 'Great news! Your document \'cvhfftutfh\' has been approved.', 0, '2026-04-07 00:51:02'),
(28, 15, 46, 'Great news! Your document \'thesis\' has been approved.', 1, '2026-04-07 06:09:17'),
(29, 1, 26, 'Great news! Your document \'qewkjfewbhf\' has been approved.', 1, '2026-04-29 09:50:51'),
(30, 15, 74, 'Great news! Your document \'report ulet\' has been approved.', 0, '2026-04-29 10:05:09'),
(31, 1, 75, 'Great news! Your document \'testing\' has been approved.', 1, '2026-04-29 10:20:14'),
(32, 1, 76, 'Great news! Your document \'thesis testing\' has been approved.', 1, '2026-04-29 10:44:57'),
(33, 15, 69, 'Your document \'test\' has been rejected. Please review and resubmit if necessary.', 0, '2026-04-30 01:02:36'),
(34, 15, 70, 'Great news! Your document \'memo report\' has been approved.', 0, '2026-04-30 01:08:49'),
(35, 15, 60, 'Great news! Your document \'request memo\' has been approved.', 0, '2026-04-30 01:16:51'),
(36, 15, 77, 'Great news! Your document \'normal\' has been approved.', 0, '2026-04-30 04:46:02'),
(37, 1, 34, 'Your document \'Memorandum\' has been released and is ready for pick-up.', 0, '2026-04-30 05:00:23'),
(38, 15, 82, 'Great news! Your document \'Select\' has been approved.', 0, '2026-05-10 04:51:04'),
(39, 15, 80, 'Great news! Your document \'bago\' has been approved.', 0, '2026-05-10 05:01:53'),
(40, 15, 83, 'Great news! Your document \'Finance\' has been approved.', 0, '2026-05-10 15:51:55'),
(41, 6, 84, 'Great news! Your document \'Financial\' has been approved.', 0, '2026-05-10 16:10:10'),
(42, 6, 85, 'Great news! Your document \'q\' has been approved.', 0, '2026-05-11 03:24:45'),
(43, 6, 86, 'Great news! Your document \'w\' has been approved.', 0, '2026-05-11 03:31:00'),
(44, 6, 87, 'Great news! Your document \'f\' has been approved.', 0, '2026-05-11 03:43:44'),
(45, 15, 88, 'Great news! Your document \'test\' has been approved.', 0, '2026-05-11 03:53:11');

-- --------------------------------------------------------

--
-- Table structure for table `password_resets`
--

CREATE TABLE `password_resets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `token_hash` varchar(255) NOT NULL,
  `otp_hash` varchar(255) NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `request_ip` varchar(64) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `password_resets`
--

INSERT INTO `password_resets` (`id`, `user_id`, `token_hash`, `otp_hash`, `expires_at`, `used_at`, `created_at`, `request_ip`) VALUES
(1, 6, '$2y$10$6iuvYYK6YFFkS4JnoyiDSeAWnxUoitQukd/O0r/4U/CFmS9RwFKre', '$2y$10$ZBOZIiSHjsDIbwadDJl8Vu/fnPxa9N0KII.zh3Qz9cNEaYgnvkwny', '2026-01-27 18:15:20', '2026-01-27 17:32:42', '2026-01-27 17:00:20', '::1'),
(2, 6, '$2y$10$UUv6Ni5FEbyTED0k9bpuhOEPzMFVbcSrSLozXXwwpA50GTgi.hEx.', '$2y$10$thpgt9hZDptSBhWr2UdHnOWa.MO5aA26yp.woUPdQZILrgdwdDOkq', '2026-01-27 18:47:42', '2026-01-27 17:33:13', '2026-01-27 17:32:42', '::1'),
(3, 6, '$2y$10$.BLm8/sGNrlpKmLB3sJLy.Tsn0oVKNqMxWm7G/6mxlCMH31ZDsUAm', '$2y$10$1Ws3Q7ssaaz2Km/7fHRt2uEhhQz9Mu.2sKK9ExPAjd5Syhov7Vbte', '2026-01-27 18:48:13', '2026-01-27 17:33:40', '2026-01-27 17:33:13', '::1'),
(4, 6, '$2y$10$jGxE4sHlA9bsTJCz9GR3/eMzwlRQ76xN64JjdnCB4hrojGY32afgq', '$2y$10$FNgUrBiWYKxMp0A1g10tz.Rhnikc6VU40wz/3jsZHf6wkMPUbU6Ze', '2026-01-27 18:48:40', NULL, '2026-01-27 17:33:40', '::1'),
(5, 8, '$argon2id$v=19$m=65536,t=4,p=2$T3cuLmlVLnNobEtDekxKZQ$PVrTQ/UGZ0WYZO/D89UyeCYWqLv9ErXtfTA9jkPEpRU', '$argon2id$v=19$m=65536,t=4,p=2$RURJOHpDVjlNc1BQSXNOVQ$03zKnrKAAGbUwFpmG/WIJszKrOV/GnrEdktX/3qAPwY', '2026-02-26 06:22:01', '2026-02-26 05:07:48', '2026-02-26 05:07:01', '::1'),
(6, 8, '$argon2id$v=19$m=65536,t=4,p=2$MzBuUS5uSVZjYkptT1Y0VQ$03/1HQIjEs6FW/1+fbElxHXtRLfOplRNhnFvbNvvnac', '$argon2id$v=19$m=65536,t=4,p=2$MnRlaTdibk13V0t6OWY2eA$bSDW0F8RqO2dShZYFhd9tgqbHBPVKhJRM92pSbi04us', '2026-02-26 06:22:48', '2026-02-26 05:10:23', '2026-02-26 05:07:48', '::1'),
(7, 8, '$argon2id$v=19$m=65536,t=4,p=2$ZnUzaWdvYWNQRmdFaGRRRg$y/iSIguyz14/oLDcv9FN3UsN8f8yxJbwa+1kYhyCwTE', '$argon2id$v=19$m=65536,t=4,p=2$NWtGZHVQT0ZvaENZT3kxbg$Aig1AdpPGfRFxrhNgRohUtnVB7GXU+h25oIghi9nuuk', '2026-02-26 06:25:23', '2026-02-26 05:11:56', '2026-02-26 05:10:23', '::1'),
(8, 8, '$argon2id$v=19$m=65536,t=4,p=2$Z0dxRlg2aTlKU3J2RENudg$bpnloLSDYzJV9uhR9pw8uQwja7my0623+RFNXDnYOC4', '$argon2id$v=19$m=65536,t=4,p=2$RUFGeDBEVUFzUFF6MnFkdQ$AK2QN5Sc1hrcRgKoT5dRG+dblFkaBd6rmDgvj1GUpXA', '2026-02-26 06:26:57', '2026-02-26 05:12:05', '2026-02-26 05:11:57', '::1'),
(9, 8, '$argon2id$v=19$m=65536,t=4,p=2$YWxoWElCUWRDZC5BVHJLdA$XAOZqAzmyYQ74lT+cCGOpPvETUhAG81MBCVKQ27CVZ0', '$argon2id$v=19$m=65536,t=4,p=2$NlIwRkt2NFNkZWlrQnRwSw$iRPO/aJubt8HWgP1zg9F2F357ZTfxTqVB9osQzfmu3Q', '2026-02-26 06:27:05', '2026-02-26 05:17:09', '2026-02-26 05:12:05', '::1'),
(10, 8, '$argon2id$v=19$m=65536,t=4,p=2$bGJaQkZ0TEVlL1lSNUMxUQ$8zNhb5wcUqLLiWY4LePbAlDwqFTpwDIoidrxxFCYN50', '$argon2id$v=19$m=65536,t=4,p=2$cVJQTmVubmszYTVqaS5SQg$ecvHp1LpFPYECsh1Zkz2I35WeGTwS6HCfx+v26gbAag', '2026-02-26 06:32:10', '2026-02-26 05:17:18', '2026-02-26 05:17:10', '::1'),
(11, 8, '$argon2id$v=19$m=65536,t=4,p=2$NDFNWGFpQmFlR0FZNkpaeA$tuOGYTy8gUrtJpjElMf1R0eRX0D82tbP5LKqj7bLpZA', '$argon2id$v=19$m=65536,t=4,p=2$RjRqRnpNTFJoZjA4RzRyWQ$28iaeQ3ONo6wbhSLgbFq36L7z3jj9vRk1//WXT1lvvI', '2026-02-26 06:32:19', '2026-02-26 05:19:02', '2026-02-26 05:17:19', '::1'),
(12, 8, '$argon2id$v=19$m=65536,t=4,p=2$R1pTLzdHU056TnVSa25hWA$pQm2k33jiD1BXX3jAwe+5uWjgDP169AU0q1l1SrVXaY', '$argon2id$v=19$m=65536,t=4,p=2$TVdVY1Vnc0JFaXhiRnBTOA$JUf1J1XwNL0I/KTPHjNNT/vtuSrBcH/KxtkwVuWUo5E', '2026-02-26 06:34:02', '2026-02-26 05:19:46', '2026-02-26 05:19:03', '::1'),
(13, 8, '$argon2id$v=19$m=65536,t=4,p=2$STVleWZrMGFJZktIODdJVQ$FmpstFTT/P/vEuBXnwIMAU2c2Xlz7xxg4hN0fao7cBY', '$argon2id$v=19$m=65536,t=4,p=2$R3o1RGNIdnFtVlVFY0VEbA$2j9HwvOOHUPTNfzqauaD7ukjbjatWlK3PiPzKCGdztE', '2026-02-26 06:34:46', '2026-02-26 05:25:21', '2026-02-26 05:19:46', '::1'),
(14, 8, '$argon2id$v=19$m=65536,t=4,p=2$OEFISGNSdG55NVdNNGdIdA$zUqjpU4UDu05Kw4Ats8ah90UrhGcD323F1GZi2dFQtw', '$argon2id$v=19$m=65536,t=4,p=2$LmxERTA4WVhRdmJRVlpxYQ$ScrME9So6eZzZBYOnT2PvAgZbVm3UL9RyjcTWXH7nSc', '2026-02-26 06:40:21', '2026-02-26 05:27:42', '2026-02-26 05:25:21', '::1'),
(15, 8, '$argon2id$v=19$m=65536,t=4,p=2$ejhZZUF4OU1yODY5RWZaYg$nefw7AlWKVZvP0k5w5EpArSYIqF7uetrvfLFJKb103E', '$argon2id$v=19$m=65536,t=4,p=2$SUo3SHRNZnMuUlEvN2k3Tg$9ZdbyH9WiY8W0D8pSQW/qcjzkodwQWQ9Mp/fmdZXgn4', '2026-02-26 06:42:42', '2026-02-26 05:29:42', '2026-02-26 05:27:42', '::1'),
(16, 8, '$argon2id$v=19$m=65536,t=4,p=2$eTVoRkJ0R1liYldvblVGbw$PmoOsvp57uOUgYCs+bHUwwLCTPgV1KJrMLVFB/ANq10', '$argon2id$v=19$m=65536,t=4,p=2$YlZLTDZaVVAydnUwYW1HWA$XkOBt4VYorD78Yqw3X7Ikq19ZsIH1TgCUsuWhP36G4A', '2026-02-26 06:44:42', '2026-02-26 05:35:14', '2026-02-26 05:29:42', '::1'),
(17, 8, '$argon2id$v=19$m=65536,t=4,p=2$YlVwLkxaenM0VHQ0TjdxZQ$qAP3UVMwnyTnUFGiF4YpcOE1R4YtlcjlK+yCAbxrH8s', '$argon2id$v=19$m=65536,t=4,p=2$aTFsMzYzYjhNUllZYkxwZg$CVUXAb53uzW7lwh920et87HMQVM0NYZ6g+1e+TjOxOE', '2026-02-26 06:50:14', '2026-02-26 05:37:29', '2026-02-26 05:35:15', '::1'),
(18, 8, '$argon2id$v=19$m=65536,t=4,p=2$aE9rUUhwZVVlQUlUVnZQcQ$Do3ysBq+1skjhjevdNEhVSsaaUCOlXWZlLhrNrJxO6E', '$argon2id$v=19$m=65536,t=4,p=2$RXZQd08zc3l4VnhHMzFXSQ$D7k8TrD1kcTmXXCycNEP10ijX8HgPkHjGZcLw0vrxWo', '2026-02-26 06:52:30', '2026-02-26 05:37:38', '2026-02-26 05:37:30', '::1'),
(19, 8, '$argon2id$v=19$m=65536,t=4,p=2$bFVoSC41U2FJZTUwSzZqdQ$gyOj3d/8vhFxotaLty1SjbzFqioJMwFXJr6r1XQiABI', '$argon2id$v=19$m=65536,t=4,p=2$RU5meWdxR1RXaENzZklhWQ$CLnhhBZuKT3DzROueH5lTClYcPArScQdGKpoiUs8QbQ', '2026-02-26 06:52:39', NULL, '2026-02-26 05:37:39', '::1'),
(20, 14, '$argon2id$v=19$m=65536,t=4,p=2$cDFiRTVVVE44ZXJPTmpaMg$H7pJhLFd3ORuQhh8rjf/jN4CdhLoFq7f40wZqnGlkPc', '$argon2id$v=19$m=65536,t=4,p=2$OW1tOFYuNmlLcGFPZVpPSg$3hByxF/RATyH3er05ynQ3GdH+E7xEdjR3LGHjNvuKAI', '2026-05-10 18:31:08', NULL, '2026-05-10 16:16:08', '::1');

-- --------------------------------------------------------

--
-- Table structure for table `security_logs`
--

CREATE TABLE `security_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `username` varchar(100) NOT NULL,
  `action` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `timestamp` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `security_logs`
--

INSERT INTO `security_logs` (`id`, `user_id`, `username`, `action`, `ip_address`, `timestamp`) VALUES
(1, 6, 'ezer', 'Failed Login', '::1', '2026-01-27 14:20:11'),
(2, 6, 'ezer', 'Failed Login', '::1', '2026-01-27 14:20:18'),
(3, 6, 'ezer', 'Failed Login', '::1', '2026-01-27 14:20:27'),
(4, 6, 'ezer', 'Failed Login', '::1', '2026-01-27 14:20:33'),
(5, 6, 'ezer', 'Failed Login', '::1', '2026-01-27 14:22:01'),
(6, 1, 'admin', 'Login Success', '::1', '2026-01-27 14:26:51'),
(7, 1, 'admin', 'Login Success', '::1', '2026-01-27 14:28:36'),
(8, 6, 'ezer', 'Password Change', '::1', '2026-01-27 15:43:33'),
(9, 6, 'ezer', 'Login Success', '::1', '2026-01-27 15:44:37'),
(10, 1, 'admin', 'Login Success', '::1', '2026-01-27 16:24:01'),
(11, 6, 'ezer', 'Login Success', '::1', '2026-01-27 16:25:34'),
(12, 6, 'ezer', 'Login Success', '::1', '2026-01-27 16:30:07'),
(13, 1, 'admin', 'Login Success', '::1', '2026-01-27 17:01:00'),
(14, 1, 'admin', 'Failed Login', '::1', '2026-02-14 07:18:20'),
(15, 1, 'admin', 'Login Success', '::1', '2026-02-14 07:18:27'),
(16, NULL, 'bhd', 'Failed Login - No User', '::1', '2026-02-14 07:21:18'),
(17, NULL, 'bhd', 'Failed Login - No User', '::1', '2026-02-14 07:25:11'),
(18, NULL, 'bhd', 'Failed Login - No User', '::1', '2026-02-14 07:25:17'),
(19, 1, 'admin', 'Login Success', '::1', '2026-02-19 04:29:18'),
(20, 1, 'admin', 'Login Success', '::1', '2026-02-19 04:47:23'),
(21, 1, 'admin', 'Login Success', '::1', '2026-02-20 01:17:25'),
(22, 1, 'admin', 'Login Success', '::1', '2026-02-21 12:39:40'),
(23, 1, 'admin', 'Login Success', '::1', '2026-02-21 12:55:27'),
(24, 1, 'admin', 'Login Success', '::1', '2026-02-23 05:50:15'),
(25, 1, 'admin', 'Login Success', '::1', '2026-02-23 06:27:53'),
(26, 1, 'admin', 'Failed Login', '::1', '2026-02-24 01:14:53'),
(27, 1, 'admin', 'Login Success', '::1', '2026-02-24 01:15:18'),
(28, 1, 'admin', 'Login Success', '::1', '2026-02-24 05:39:57'),
(29, 1, 'admin', 'Login Success', '::1', '2026-02-26 00:52:22'),
(30, 1, 'admin', 'Login Success', '::1', '2026-02-26 04:48:01'),
(31, 8, 'revz16', 'Failed Login', '::1', '2026-02-26 05:06:36'),
(32, 1, 'admin', 'Login Success', '::1', '2026-02-26 05:40:56'),
(33, 1, 'admin', 'Login Success', '::1', '2026-02-28 09:48:20'),
(34, 1, 'admin', 'Login Success', '::1', '2026-03-04 04:19:28'),
(35, 1, 'admin', 'Login Success', '::1', '2026-03-04 04:32:44'),
(36, 1, 'admin', 'Login Success', '::1', '2026-03-04 04:33:09'),
(37, 1, 'admin', 'Login Success', '::1', '2026-03-04 04:50:56'),
(38, 12, 'revz16', 'Login Success', '::1', '2026-03-04 04:51:51'),
(39, 1, 'admin', 'Login Success', '::1', '2026-03-04 04:57:41'),
(40, 12, 'revz16', 'Login Success', '::1', '2026-03-04 04:59:47'),
(41, 1, 'admin', 'Login Success', '::1', '2026-03-04 06:33:34'),
(42, 1, 'admin', 'Login Success', '::1', '2026-03-04 06:34:44'),
(43, 12, 'revz16', 'Failed Login', '::1', '2026-03-04 07:01:25'),
(44, 12, 'revz16', 'Failed Login', '::1', '2026-03-04 07:01:52'),
(45, 1, 'admin', 'Login Success', '::1', '2026-03-04 07:02:36'),
(46, 12, 'revz16', 'Login Success', '::1', '2026-03-04 07:04:55'),
(47, 1, 'admin', 'Login Success', '::1', '2026-03-04 07:05:45'),
(48, 1, 'admin', 'Login Success', '::1', '2026-03-04 07:53:58'),
(49, 1, 'admin', 'Login Success', '::1', '2026-03-12 01:33:33'),
(50, 1, 'admin', 'Login Success', '::1', '2026-03-18 01:51:20'),
(51, 1, 'admin', 'Login Success', '::1', '2026-03-18 02:01:18'),
(52, 13, 'matt14', 'Failed Login', '::1', '2026-03-18 02:01:46'),
(53, 13, 'matt14', 'Login Success', '::1', '2026-03-18 02:02:17'),
(54, 1, 'admin', 'Login Success', '::1', '2026-03-18 02:02:47'),
(55, 13, 'matt14', 'Login Success', '::1', '2026-03-18 02:03:44'),
(56, 1, 'admin', 'Login Success', '::1', '2026-03-18 02:04:45'),
(57, 13, 'matt14', 'Login Success', '::1', '2026-03-18 02:06:11'),
(58, 1, 'admin', 'Login Success', '::1', '2026-03-18 02:14:06'),
(59, 13, 'matt14', 'Login Success', '::1', '2026-03-18 02:18:42'),
(60, 13, 'matt14', 'Login Success', '::1', '2026-03-18 02:46:29'),
(61, 13, 'matt14', 'Login Success', '::1', '2026-03-18 02:58:49'),
(62, 1, 'admin', 'Login Success', '::1', '2026-03-18 03:05:24'),
(63, 13, 'matt14', 'Login Success', '::1', '2026-03-18 03:07:53'),
(64, 13, 'matt14', 'Login Success', '::1', '2026-03-18 05:49:31'),
(65, 1, 'admin', 'Login Success', '::1', '2026-03-18 08:07:03'),
(66, 1, 'admin', 'Login Success', '::1', '2026-03-31 10:30:21'),
(67, 13, 'matt14', 'Failed Login', '::1', '2026-04-06 22:46:54'),
(68, 1, 'admin', 'Login Success', '::1', '2026-04-06 22:51:50'),
(69, 14, 'Cee12', 'Login Success', '::1', '2026-04-06 22:52:43'),
(70, 1, 'admin', 'Login Success', '::1', '2026-04-06 22:53:56'),
(71, 14, 'Cee12', 'Login Success', '::1', '2026-04-06 22:55:28'),
(72, 1, 'admin', 'Login Success', '::1', '2026-04-06 23:04:54'),
(73, 6, 'ezer', 'Failed Login', '::1', '2026-04-07 00:40:39'),
(74, 6, 'ezer', 'Login Success', '::1', '2026-04-07 00:40:50'),
(75, 1, 'admin', 'Login Success', '::1', '2026-04-07 00:42:38'),
(76, 1, 'admin', 'Login Success', '::1', '2026-04-07 00:42:59'),
(77, 14, 'Cee12', 'Login Success', '::1', '2026-04-07 00:43:49'),
(78, 6, 'ezer', 'Failed Login', '::1', '2026-04-07 00:44:40'),
(79, 6, 'ezer', 'Failed Login', '::1', '2026-04-07 00:45:06'),
(80, 6, 'ezer', 'Failed Login', '::1', '2026-04-07 00:45:39'),
(81, 6, 'ezer', 'Login Success', '::1', '2026-04-07 00:46:04'),
(82, 1, 'admin', 'Login Success', '::1', '2026-04-07 00:47:31'),
(83, 6, 'ezer', 'Login Success', '::1', '2026-04-07 00:49:24'),
(84, 1, 'admin', 'Login Success', '::1', '2026-04-07 00:50:49'),
(85, 6, 'ezer', 'Login Success', '::1', '2026-04-07 00:51:29'),
(86, 1, 'admin', 'Login Success', '::1', '2026-04-07 00:59:45'),
(87, 1, 'admin', 'Failed Login', '::1', '2026-04-07 01:06:47'),
(88, 1, 'admin', 'Login Success', '::1', '2026-04-07 01:07:22'),
(89, 1, 'admin', 'Login Success', '::1', '2026-04-07 06:05:37'),
(90, 15, 'matty', 'Failed Login', '::1', '2026-04-07 06:06:54'),
(91, 15, 'matty', 'Login Success', '::1', '2026-04-07 06:07:22'),
(92, 1, 'admin', 'Login Success', '::1', '2026-04-07 06:08:59'),
(93, 15, 'matty', 'Login Success', '::1', '2026-04-07 06:09:41'),
(94, 1, 'admin', 'Login Success', '::1', '2026-04-07 06:21:13'),
(95, 1, 'admin', 'Login Success', '::1', '2026-04-07 07:15:06'),
(96, 15, 'matty', 'Failed Login', '::1', '2026-04-07 07:15:53'),
(97, 15, 'matty', 'Failed Login', '::1', '2026-04-07 07:16:10'),
(98, 15, 'matty', 'Login Success', '::1', '2026-04-07 07:16:37'),
(99, 15, 'matty', 'Login Success', '::1', '2026-04-07 09:26:59'),
(100, 15, 'matty', 'Failed Login', '::1', '2026-04-07 10:37:25'),
(101, 15, 'matty', 'Login Success', '::1', '2026-04-07 10:37:39'),
(102, 1, 'admin', 'Login Success', '::1', '2026-04-07 10:40:36'),
(103, 15, 'matty', 'Login Success', '::1', '2026-04-07 11:15:19'),
(104, 1, 'admin', 'Login Success', '::1', '2026-04-07 11:17:46'),
(105, 15, 'matty', 'Login Success', '::1', '2026-04-07 11:23:24'),
(106, 15, 'matty', 'Login Success', '::1', '2026-04-07 12:37:06'),
(107, 15, 'matty', 'Login Success', '::1', '2026-04-09 10:14:50'),
(108, 15, 'matty', 'Login Success', '::1', '2026-04-09 11:52:37'),
(109, 15, 'matty', 'Login Success', '::1', '2026-04-09 13:05:34'),
(110, 15, 'matty', 'Login Success', '::1', '2026-04-09 14:07:25'),
(111, NULL, 'matt14', 'Failed Login - No User', '::1', '2026-04-09 22:28:45'),
(112, 15, 'matty', 'Login Success', '::1', '2026-04-09 22:29:04'),
(113, 15, 'matty', 'Login Success', '::1', '2026-04-10 02:21:22'),
(114, 1, 'admin', 'Login Success', '::1', '2026-04-10 04:41:04'),
(115, 15, 'matty', 'Login Success', '::1', '2026-04-10 04:47:28'),
(116, 15, 'matty', 'Login Success', '::1', '2026-04-10 05:44:46'),
(117, 1, 'admin', 'Login Success', '::1', '2026-04-29 09:22:50'),
(118, 15, 'matty', 'Login Success', '::1', '2026-04-29 09:25:39'),
(119, 1, 'admin', 'Login Success', '::1', '2026-04-29 10:04:59'),
(120, 15, 'matty', 'Login Success', '::1', '2026-04-29 10:19:10'),
(121, 1, 'admin', 'Login Success', '::1', '2026-04-29 10:32:42'),
(122, 15, 'matty', 'Failed Login', '::1', '2026-04-29 10:34:00'),
(123, 15, 'matty', 'Login Success', '::1', '2026-04-29 10:34:16'),
(124, 1, 'admin', 'Login Success', '::1', '2026-04-30 00:57:03'),
(125, 15, 'matty', 'Login Success', '::1', '2026-04-30 04:42:44'),
(126, 1, 'admin', 'Login Success', '::1', '2026-04-30 04:45:16'),
(127, 1, 'admin', 'Login Success', '::1', '2026-04-30 08:24:11'),
(128, 1, 'admin', 'Login Success', '::1', '2026-04-30 08:34:53'),
(129, 15, 'matty', 'Login Success', '::1', '2026-04-30 08:37:21'),
(130, NULL, '\" or 1=1 --', 'Failed Login - No User', '::1', '2026-04-30 08:41:57'),
(131, NULL, '\" or 1=1 --', 'Failed Login - No User', '::1', '2026-04-30 08:42:12'),
(132, 1, 'admin', 'Login Success', '::1', '2026-04-30 10:30:42'),
(133, 1, 'admin', 'Login Success', '::1', '2026-05-03 21:53:37'),
(134, 15, 'matty', 'Login Success', '::1', '2026-05-03 22:03:17'),
(135, 6, 'ezer', 'Login Success', '::1', '2026-05-03 22:04:42'),
(136, 1, 'admin', 'Login Success', '::1', '2026-05-04 07:47:20'),
(137, 1, 'admin', 'Failed Login', '::1', '2026-05-04 08:01:45'),
(138, 1, 'admin', 'Login Success', '::1', '2026-05-04 08:01:58'),
(139, 1, 'admin', 'Login Success', '::1', '2026-05-04 13:06:26'),
(140, 1, 'admin', 'Login Success', '::1', '2026-05-04 13:27:17'),
(141, 1, 'admin', 'Login Success', '::1', '2026-05-05 03:43:22'),
(142, 15, 'matty', 'Login Success', '::1', '2026-05-05 03:52:41'),
(143, 1, 'admin', 'Login Success', '::1', '2026-05-05 03:56:38'),
(144, 6, 'ezer', 'Login Success', '::1', '2026-05-05 03:57:53'),
(145, 1, 'admin', 'Login Success', '::1', '2026-05-05 04:06:51'),
(146, 17, 'Cee16', 'Login Success', '::1', '2026-05-05 04:07:50'),
(147, 1, 'admin', 'Login Success', '::1', '2026-05-05 04:14:37'),
(148, 18, 'ezer3', 'Login Success', '::1', '2026-05-05 04:15:24'),
(149, 1, 'admin', 'Login Success', '::1', '2026-05-10 04:43:41'),
(150, 15, 'matty', 'Login Success', '::1', '2026-05-10 04:48:17'),
(151, 1, 'admin', 'Login Success', '::1', '2026-05-10 04:50:42'),
(152, 6, 'ezer', 'Login Success', '::1', '2026-05-10 04:51:57'),
(153, 15, 'matty', 'Login Success', '::1', '2026-05-10 15:50:10'),
(154, 6, 'ezer', 'Login Success', '::1', '2026-05-10 15:51:31'),
(155, 1, 'admin', 'Login Success', '::1', '2026-05-10 15:59:08'),
(156, 6, 'ezer', 'Login Success', '::1', '2026-05-10 16:06:05'),
(157, 15, 'matty', 'Failed Login', '::1', '2026-05-10 16:09:39'),
(158, 15, 'matty', 'Login Success', '::1', '2026-05-10 16:09:51'),
(159, 1, 'admin', 'Login Success', '::1', '2026-05-10 16:10:42'),
(160, 1, 'admin', 'Login Success', '::1', '2026-05-10 22:09:44'),
(161, 1, 'admin', 'Login Success', '::1', '2026-05-11 03:24:32'),
(162, 6, 'ezer', 'Login Success', '::1', '2026-05-11 03:30:10'),
(163, 1, 'admin', 'Login Success', '::1', '2026-05-11 03:30:49'),
(164, 6, 'ezer', 'Login Success', '::1', '2026-05-11 03:31:37'),
(165, 15, 'matty', 'Login Success', '::1', '2026-05-11 03:32:26'),
(166, 1, 'admin', 'Login Success', '::1', '2026-05-11 03:43:13'),
(167, 15, 'matty', 'Login Success', '::1', '2026-05-11 03:51:40'),
(168, 1, 'admin', 'Login Success', '::1', '2026-05-11 03:53:00'),
(169, 15, 'matty', 'Login Success', '::1', '2026-05-11 03:54:00'),
(170, 1, 'admin', 'Login Success', '::1', '2026-05-11 03:55:26');

-- --------------------------------------------------------

--
-- Table structure for table `settings`
--

CREATE TABLE `settings` (
  `id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `description` text DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `settings`
--

INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `description`, `updated_by`, `updated_at`) VALUES
(1, 'max_file_size', '10485760', 'Maximum file size in bytes (10MB)', NULL, '2025-09-08 08:37:56'),
(2, 'allowed_file_types', 'pdf', 'Allowed file extensions', NULL, '2026-05-11 03:21:17'),
(3, 'auto_reference_prefix', 'DOC-2024-', 'Auto-generated reference number prefix', NULL, '2025-09-08 08:37:56'),
(4, 'system_name', 'PNP Region 4A Document Tracking System', 'System name', NULL, '2025-09-08 08:37:56'),
(5, 'departments', 'HR Department,Logistics,Finance,Operations,Administration', 'Available departments', NULL, '2025-09-08 08:37:56');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `role` enum('officer','admin','reviewer') DEFAULT 'officer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('pending','active','inactive') DEFAULT 'pending',
  `department_id` int(11) NOT NULL,
  `verification_code` varchar(10) DEFAULT NULL,
  `email_verified` tinyint(1) DEFAULT 0,
  `failed_attempts` int(11) DEFAULT 0,
  `lock_until` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `username`, `email`, `password`, `full_name`, `role`, `created_at`, `status`, `department_id`, `verification_code`, `email_verified`, `failed_attempts`, `lock_until`) VALUES
(1, 'admin', 'admin.pnpr4a@gmail.com', '$argon2id$v=19$m=65536,t=4,p=2$dDBhLkU5eVkyaFEyU21ocg$hnhhDPguG87X6B08ft11Bva+UrTMxdoMNGNfFCTlt50', 'System Administrator', 'admin', '2025-09-08 08:37:56', 'active', 5, NULL, 0, 0, NULL),
(6, 'ezer', 'ezerjohn0@gmail.com', '$argon2id$v=19$m=65536,t=4,p=2$YUdCcERacFVjRVQ5OUpJMw$qSQ3VfJR0noBes7NXzpGv+9mJzrabkM03mlO2GIEnTU', 'Ezer John', 'officer', '2025-12-14 18:25:38', 'active', 3, NULL, 1, 0, NULL),
(14, 'Cee12', 'soliza.juliannchris@gmail.com', '$argon2id$v=19$m=65536,t=4,p=2$RG5GNUlpUDlqZFh3YmJzag$u/tChBC2ZgZi/4zEWDictxZpZ4PwjjHJX9KI/P+UuxE', 'juliann soliza', 'officer', '2026-04-06 22:49:59', 'active', 1, NULL, 1, 0, NULL),
(15, 'matty', 'sjuliannchristopher@gmail.com', '$argon2id$v=19$m=65536,t=4,p=2$cEFGVFBxNXEwcEtQYnZ0Rg$xSJNPdRxS3d2EU7NN3r9uN8cPqQ7iCDvxLC1bdLWmz8', 'Matt Aizen Silvestre', 'officer', '2026-04-07 06:03:54', 'active', 1, NULL, 1, 0, NULL),
(17, 'Cee16', 'soliza2004@gmail.com', '$argon2id$v=19$m=65536,t=4,p=2$QWFWb0EwUFhYWWhiUUNWMA$g65NESqACTD4IuMPTJ4iCGhmTqO9eGCki62DTbLBWGw', 'Juliann Christopher Soliza', 'officer', '2026-05-05 04:04:38', 'active', 4, NULL, 1, 0, NULL),
(18, 'ezer3', 'jhoreinaangeles07@gmail.com', '$argon2id$v=19$m=65536,t=4,p=2$aUVuZ3RZeUhrYXAwNUpMdw$g27OEFU7rOaY1s1DYnYbhWCpH2zcBNX7VbPBuwx60Xk', 'Ezer John Roa', 'officer', '2026-05-05 04:13:58', 'inactive', 2, NULL, 1, 0, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `blockchain_ledger`
--
ALTER TABLE `blockchain_ledger`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `hash_ref` (`hash_ref`);

--
-- Indexes for table `departments`
--
ALTER TABLE `departments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `reference_no` (`reference_no`),
  ADD KEY `submitted_by` (`submitted_by`);

--
-- Indexes for table `document_department_sequence`
--
ALTER TABLE `document_department_sequence`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_document_department` (`document_id`,`department`);

--
-- Indexes for table `document_files`
--
ALTER TABLE `document_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_id` (`document_id`);

--
-- Indexes for table `document_history`
--
ALTER TABLE `document_history`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `document_settings`
--
ALTER TABLE `document_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `password_resets`
--
ALTER TABLE `password_resets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `expires_at` (`expires_at`);

--
-- Indexes for table `security_logs`
--
ALTER TABLE `security_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_users_department` (`department_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `blockchain_ledger`
--
ALTER TABLE `blockchain_ledger`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `departments`
--
ALTER TABLE `departments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=89;

--
-- AUTO_INCREMENT for table `document_department_sequence`
--
ALTER TABLE `document_department_sequence`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT for table `document_files`
--
ALTER TABLE `document_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=63;

--
-- AUTO_INCREMENT for table `document_history`
--
ALTER TABLE `document_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `document_settings`
--
ALTER TABLE `document_settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=46;

--
-- AUTO_INCREMENT for table `password_resets`
--
ALTER TABLE `password_resets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `security_logs`
--
ALTER TABLE `security_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=171;

--
-- AUTO_INCREMENT for table `settings`
--
ALTER TABLE `settings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `document_department_sequence`
--
ALTER TABLE `document_department_sequence`
  ADD CONSTRAINT `document_department_sequence_ibfk_1` FOREIGN KEY (`document_id`) REFERENCES `documents` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
