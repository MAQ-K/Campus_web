/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: campus_web
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `campus_web`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `campus_web` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `campus_web`;

--
-- Table structure for table `checklist_items`
--

DROP TABLE IF EXISTS `checklist_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `checklist_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `task_id` int(10) unsigned NOT NULL,
  `text` varchar(300) NOT NULL,
  `is_done` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `task_id` (`task_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `checklist_items_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `checklist_items_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `checklist_items`
--

LOCK TABLES `checklist_items` WRITE;
/*!40000 ALTER TABLE `checklist_items` DISABLE KEYS */;
INSERT INTO `checklist_items` VALUES
(8,115,'Class diagram',1,118),
(9,115,'Final ERD',0,118),
(10,115,'Site map',0,118),
(11,118,'Invite form',1,118),
(12,118,'Copy link button',1,118),
(13,118,'Cancel an invitation',0,118);
/*!40000 ALTER TABLE `checklist_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `course_items`
--

DROP TABLE IF EXISTS `course_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `course_items` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` int(10) unsigned NOT NULL,
  `course_id` int(10) unsigned NOT NULL,
  `type` enum('lecture','section','assignment','extra') NOT NULL DEFAULT 'lecture',
  `title` varchar(200) NOT NULL,
  `body` text NOT NULL,
  `due_at` datetime DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `workspace_id` (`workspace_id`),
  KEY `course_id` (`course_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `course_items_ibfk_1` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_items_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_items_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=147 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `course_items`
--

LOCK TABLES `course_items` WRITE;
/*!40000 ALTER TABLE `course_items` DISABLE KEYS */;
INSERT INTO `course_items` VALUES
(120,1,52,'lecture','Lecture 1: How the web works','HTTP, requests and responses.\nSlides on the drive.',NULL,118),
(121,1,52,'lecture','Lecture 2: PHP basics','',NULL,118),
(122,1,52,'lecture','Lecture 3: Forms and validation','Never trust what the browser sends.',NULL,118),
(123,1,52,'lecture','Lecture 4: Sessions and cookies','Read chapter 7 before the section.',NULL,118),
(124,1,52,'section','Section 2: PDO practice','Bring your laptop with XAMPP installed.',NULL,118),
(125,1,52,'assignment','Assignment 2: CRUD app','Submit on the university system.\nTeams of two.','2026-12-20 23:59:00',118),
(126,1,52,'extra','OWASP Top 10 summary','Good for the exam.',NULL,118),
(127,1,53,'lecture','Lecture 3: Normalisation','1NF, 2NF, 3NF with examples.',NULL,118),
(128,1,53,'lecture','Lecture 4: Transactions','ACID, and what COMMIT really does.',NULL,118),
(129,1,53,'section','Section 3: Writing JOINs','',NULL,118),
(130,1,53,'assignment','ERD for the library case','Draw it by hand or in draw.io.','2026-12-23 23:59:00',118),
(131,1,54,'lecture','Lecture 5: Use case diagrams','',NULL,118),
(132,1,54,'assignment','Phase 2 report','Class diagram, final ERD and site map.','2026-12-27 12:00:00',118),
(133,1,54,'extra','Past exam 2025','With model answers.',NULL,118),
(134,1,55,'lecture','Lecture 6: Normal distribution','',NULL,118),
(135,1,55,'section','Section 5: Problem sheet 3','Questions 1 to 8.',NULL,118),
(136,1,55,'assignment','Quiz 2','In the section, 20 minutes.','2026-12-29 10:00:00',118);
/*!40000 ALTER TABLE `course_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `courses`
--

DROP TABLE IF EXISTS `courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `courses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` int(10) unsigned NOT NULL,
  `code` varchar(20) NOT NULL,
  `name` varchar(150) NOT NULL,
  `instructor` varchar(100) NOT NULL DEFAULT '',
  `created_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `workspace_id` (`workspace_id`,`code`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `courses_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=62 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `courses`
--

LOCK TABLES `courses` WRITE;
/*!40000 ALTER TABLE `courses` DISABLE KEYS */;
INSERT INTO `courses` VALUES
(22,1,'ads','ada','asd',1),
(52,1,'CS301','Web Engineering','Dr. Hany Mahmoud',118),
(53,1,'CS305','Databases II','Dr. Mona Fathy',118),
(54,1,'CS321','Software Engineering','Dr. Ahmed Samir',118),
(55,1,'MA210','Probability and Statistics','Dr. Laila Mostafa',118),
(56,1,'CS350','Operating Systems','Dr. Tamer Nabil',118);
/*!40000 ALTER TABLE `courses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invitations`
--

DROP TABLE IF EXISTS `invitations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `invitations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` int(10) unsigned NOT NULL,
  `email` varchar(190) NOT NULL,
  `role` enum('admin','member') NOT NULL DEFAULT 'member',
  `token_hash` char(64) NOT NULL,
  `invited_by` int(10) unsigned NOT NULL,
  `expires_at` datetime NOT NULL,
  `accepted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `workspace_id` (`workspace_id`),
  KEY `invited_by` (`invited_by`),
  CONSTRAINT `invitations_ibfk_1` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invitations_ibfk_2` FOREIGN KEY (`invited_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invitations`
--

LOCK TABLES `invitations` WRITE;
/*!40000 ALTER TABLE `invitations` DISABLE KEYS */;
INSERT INTO `invitations` VALUES
(18,1,'karim@demo.local','member','9c12252cfaeae88024cc9bf7441e5a548478015e257f3b48ab569c524b3916a7',118,'2026-12-22 23:59:00',NULL);
/*!40000 ALTER TABLE `invitations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `item_files`
--

DROP TABLE IF EXISTS `item_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `item_files` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` int(10) unsigned NOT NULL,
  `item_id` int(10) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `file_name` varchar(64) NOT NULL,
  `size_bytes` int(10) unsigned NOT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `workspace_id` (`workspace_id`),
  KEY `item_id` (`item_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `item_files_ibfk_1` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `item_files_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `course_items` (`id`) ON DELETE CASCADE,
  CONSTRAINT `item_files_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `item_files`
--

LOCK TABLES `item_files` WRITE;
/*!40000 ALTER TABLE `item_files` DISABLE KEYS */;
/*!40000 ALTER TABLE `item_files` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_attempts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `attempted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `email` (`email`,`ip`,`attempted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=234 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `manager_notes`
--

DROP TABLE IF EXISTS `manager_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `manager_notes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` int(10) unsigned NOT NULL,
  `body` varchar(500) NOT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `workspace_id` (`workspace_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `manager_notes_ibfk_1` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `manager_notes_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manager_notes`
--

LOCK TABLES `manager_notes` WRITE;
/*!40000 ALTER TABLE `manager_notes` DISABLE KEYS */;
INSERT INTO `manager_notes` VALUES
(29,1,'Ask Dr. Hany about the discussion date.',118,'2026-12-15 23:59:00'),
(30,1,'Mariam has not signed in yet: check she got the invitation.',121,'2026-12-16 23:59:00');
/*!40000 ALTER TABLE `manager_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `filename` varchar(190) NOT NULL,
  `applied_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`filename`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
('001_create_users.sql','2026-12-09 22:31:02'),
('002_create_workspaces.sql','2026-12-09 22:31:02'),
('003_create_workspace_members.sql','2026-12-09 22:31:02'),
('004_create_invitations.sql','2026-12-09 22:39:49'),
('005_add_avatar_to_users.sql','2026-12-09 22:53:11'),
('006_create_courses.sql','2026-12-09 22:56:33'),
('007_create_course_items.sql','2026-12-09 22:56:33'),
('008_create_projects.sql','2026-12-09 22:59:44'),
('009_create_tasks.sql','2026-12-09 22:59:44'),
('010_add_last_seen_to_users.sql','2026-12-09 23:02:50'),
('011_create_manager_notes.sql','2026-12-09 23:02:50'),
('012_create_login_attempts.sql','2026-12-09 23:02:51'),
('013_add_start_and_archive_to_projects.sql','2026-12-17 01:15:14'),
('014_create_project_members.sql','2026-12-17 01:15:14'),
('015_create_project_requirements.sql','2026-12-17 01:15:14'),
('016_create_phases.sql','2026-12-17 01:15:14'),
('017_add_phase_priority_description_to_tasks.sql','2026-12-17 01:15:14'),
('018_create_checklist_items.sql','2026-12-17 01:15:14'),
('019_create_task_comments.sql','2026-12-17 01:15:14'),
('020_create_project_materials.sql','2026-12-17 01:15:14'),
('021_create_item_files.sql','2026-12-17 01:36:36');
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `phases`
--

DROP TABLE IF EXISTS `phases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phases` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` int(10) unsigned NOT NULL,
  `project_id` int(10) unsigned NOT NULL,
  `position` smallint(5) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `goal` text NOT NULL,
  `starts_on` date DEFAULT NULL,
  `ends_on` date DEFAULT NULL,
  `status` enum('not_started','in_progress','done') NOT NULL DEFAULT 'not_started',
  `created_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `workspace_id` (`workspace_id`),
  KEY `project_id` (`project_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `phases_ibfk_1` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phases_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phases_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phases`
--

LOCK TABLES `phases` WRITE;
/*!40000 ALTER TABLE `phases` DISABLE KEYS */;
INSERT INTO `phases` VALUES
(11,1,46,1,'Requirements','Agree on the pages and the database tables.','2026-11-17','2026-11-24','done',118),
(12,1,46,2,'Design','Wireframes and the design system for every page.','2026-11-25','2026-12-04','done',118),
(13,1,46,3,'Build','All seven pages working, with validation and security.','2026-12-05','2026-12-21','in_progress',118),
(14,1,46,4,'Testing and demo','Automated tests, demo data, and the rehearsal.','2026-12-20','2026-12-27','not_started',118),
(15,1,47,1,'Requirements','What the library needs to keep track of.','2026-12-07','2026-12-14','done',118),
(16,1,47,2,'ERD','','2026-12-15','2026-12-23','in_progress',118),
(17,1,47,3,'SQL scripts','','2026-12-24','2027-01-06','not_started',118);
/*!40000 ALTER TABLE `phases` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_materials`
--

DROP TABLE IF EXISTS `project_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_materials` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` int(10) unsigned NOT NULL,
  `project_id` int(10) unsigned NOT NULL,
  `kind` enum('file','link','note') NOT NULL,
  `folder` varchar(60) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `url` varchar(2000) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `file_name` varchar(64) DEFAULT NULL,
  `size_bytes` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `workspace_id` (`workspace_id`),
  KEY `project_id` (`project_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `project_materials_ibfk_1` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_materials_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_materials_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_materials`
--

LOCK TABLES `project_materials` WRITE;
/*!40000 ALTER TABLE `project_materials` DISABLE KEYS */;
INSERT INTO `project_materials` VALUES
(8,1,46,'link','Design','Figma designs','https://www.figma.com/',NULL,NULL,NULL,118,'2026-12-17 01:26:48'),
(9,1,46,'link','Code','Code repository','https://github.com/',NULL,NULL,NULL,118,'2026-12-17 01:26:48'),
(10,1,46,'note','Meetings','Meeting 3 notes',NULL,'Sara finishes Members by Friday.\nOmar starts on Search.\nNext meeting: Sunday after the lecture.',NULL,NULL,118,'2026-12-17 01:26:48'),
(11,1,46,'note',NULL,'Discussion checklist',NULL,'Laptop charged, XAMPP running.\nDemo data loaded.\nEach of us explains one page.',NULL,NULL,118,'2026-12-17 01:26:48'),
(12,1,47,'link',NULL,'Case description','https://example.com/library-case',NULL,NULL,NULL,118,'2026-12-17 01:26:48');
/*!40000 ALTER TABLE `project_materials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_members`
--

DROP TABLE IF EXISTS `project_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_members` (
  `project_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`project_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `project_members_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_members`
--

LOCK TABLES `project_members` WRITE;
/*!40000 ALTER TABLE `project_members` DISABLE KEYS */;
INSERT INTO `project_members` VALUES
(46,1),
(46,118),
(46,119),
(46,120),
(47,1),
(47,119),
(47,122),
(48,121),
(49,118),
(49,121);
/*!40000 ALTER TABLE `project_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `project_requirements`
--

DROP TABLE IF EXISTS `project_requirements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_requirements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` int(10) unsigned NOT NULL,
  `project_id` int(10) unsigned NOT NULL,
  `text` varchar(300) NOT NULL,
  `is_done` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `workspace_id` (`workspace_id`),
  KEY `project_id` (`project_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `project_requirements_ibfk_1` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_requirements_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_requirements_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `project_requirements`
--

LOCK TABLES `project_requirements` WRITE;
/*!40000 ALTER TABLE `project_requirements` DISABLE KEYS */;
INSERT INTO `project_requirements` VALUES
(9,1,46,'Sign-in with roles (owner, admin, member)',1,118),
(10,1,46,'Create, edit and delete on at least two tables',1,118),
(11,1,46,'Search and filter',1,118),
(12,1,46,'Works on a phone',0,118),
(13,1,46,'Automated tests',0,118),
(14,1,47,'At least 8 tables, all in third normal form',0,118),
(15,1,47,'10 sample queries with JOINs',0,118);
/*!40000 ALTER TABLE `project_requirements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `projects`
--

DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` int(10) unsigned NOT NULL,
  `name` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `status` enum('active','on_hold','done') NOT NULL DEFAULT 'active',
  `starts_on` date DEFAULT NULL,
  `due_on` date DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `archived_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `workspace_id` (`workspace_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `projects_ibfk_1` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `projects_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `projects`
--

LOCK TABLES `projects` WRITE;
/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES
(46,1,'Campus web','The Web Engineering project: a trimmed version of Campus, built step by step and shown at the discussion.\nGoal: every page works on a phone, every form is validated, and the team can explain every line.','active','2026-11-17','2026-12-27',118,NULL),
(47,1,'Library database','Databases II project: design and build the database of a small library.','active','2026-12-07','2027-01-06',118,NULL),
(48,1,'Networks lab report','Waiting for the lab schedule.','on_hold',NULL,NULL,118,NULL),
(49,1,'Mobile app prototype','Last term\'s project, kept for reference.','done','2026-10-18','2026-11-17',118,NULL);
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `task_comments`
--

DROP TABLE IF EXISTS `task_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `task_comments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` int(10) unsigned NOT NULL,
  `task_id` int(10) unsigned NOT NULL,
  `body` text NOT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `workspace_id` (`workspace_id`),
  KEY `task_id` (`task_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `task_comments_ibfk_1` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_comments_ibfk_2` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`) ON DELETE CASCADE,
  CONSTRAINT `task_comments_ibfk_3` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `task_comments`
--

LOCK TABLES `task_comments` WRITE;
/*!40000 ALTER TABLE `task_comments` DISABLE KEYS */;
INSERT INTO `task_comments` VALUES
(6,1,115,'I can proofread it tomorrow evening.',120,'2026-12-17 00:26:48'),
(7,1,118,'The copy button works now.',118,'2026-12-16 23:26:48'),
(8,1,118,'Can we show when the invitation expires?',119,'2026-12-17 00:26:48');
/*!40000 ALTER TABLE `task_comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tasks`
--

DROP TABLE IF EXISTS `tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tasks` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `workspace_id` int(10) unsigned NOT NULL,
  `project_id` int(10) unsigned NOT NULL,
  `phase_id` int(10) unsigned DEFAULT NULL,
  `title` varchar(200) NOT NULL,
  `description` text NOT NULL DEFAULT '',
  `status` enum('todo','done') NOT NULL DEFAULT 'todo',
  `priority` enum('low','normal','high') NOT NULL DEFAULT 'normal',
  `assignee_id` int(10) unsigned DEFAULT NULL,
  `due_at` datetime DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `workspace_id` (`workspace_id`),
  KEY `project_id` (`project_id`),
  KEY `assignee_id` (`assignee_id`),
  KEY `created_by` (`created_by`),
  KEY `phase_id` (`phase_id`),
  CONSTRAINT `tasks_ibfk_1` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tasks_ibfk_2` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tasks_ibfk_3` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tasks_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `tasks_ibfk_5` FOREIGN KEY (`phase_id`) REFERENCES `phases` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=145 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tasks`
--

LOCK TABLES `tasks` WRITE;
/*!40000 ALTER TABLE `tasks` DISABLE KEYS */;
INSERT INTO `tasks` VALUES
(115,1,46,13,'Write the Phase 2 report','Class diagram, final ERD and site map.\nUse the template from the course page.','todo','high',1,'2026-12-16 18:00:00',118),
(116,1,46,13,'Rebuild the diagrams','','todo','normal',1,'2026-12-19 20:00:00',118),
(117,1,46,12,'Design the home page','Hero picture, the open tasks, and the project cards.','done','normal',118,'2026-12-03 23:59:00',118),
(118,1,46,13,'Members page and invites','Invite by email; the link works once and expires after 7 days.','todo','high',118,'2026-12-18 22:00:00',118),
(119,1,46,13,'Write the database migrations','','done','normal',119,'2026-12-06 23:59:00',118),
(120,1,46,13,'Search page','One box for courses, items, projects, tasks and people.','todo','normal',119,'2026-12-21 20:00:00',118),
(121,1,46,14,'Automated tests','','todo','normal',120,'2026-12-22 20:00:00',118),
(122,1,46,11,'Agree on the page list','','done','low',120,'2026-11-23 23:59:00',118),
(123,1,46,14,'Add demo data','','todo','low',NULL,'2026-12-23 23:59:00',118),
(124,1,47,15,'Collect the requirements','','done','normal',119,'2026-12-13 23:59:00',118),
(125,1,47,16,'Draw the ERD','Books, copies, members, loans, fines.','todo','high',119,'2026-12-23 23:00:00',118),
(126,1,47,17,'Write the SQL scripts','','todo','normal',1,'2026-12-29 23:59:00',118),
(127,1,47,17,'Sample queries','','todo','low',122,NULL,118),
(128,1,48,NULL,'Book the lab','','todo','normal',121,NULL,118),
(129,1,49,NULL,'Screens in Figma','','done','normal',118,'2026-11-07 23:59:00',118),
(130,1,49,NULL,'Present the prototype','','done','normal',121,'2026-11-16 23:59:00',118);
/*!40000 ALTER TABLE `tasks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `avatar` varchar(255) NOT NULL DEFAULT '',
  `bio` varchar(300) NOT NULL DEFAULT '',
  `last_seen_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=149 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'MAQ','mohamedalqershabdalstar@gmail.com','$2y$12$C6c/r135b1ZtXfrAnHtwMuvYp612n.n/D1FBIhm0Mg.mXWKd59fMO','','','2026-12-19 23:51:49'),
(118,'Sara Adel','sara@demo.local','$2y$12$IzazsgNmuHAbJtdrsNVfg.CufBJOfpbFs98oUh8wney3PgW.9vX7W','02-pixels.svg','Frontend and design. Ask me about CSS.','2026-12-17 23:39:00'),
(119,'Omar Khaled','omar@demo.local','$2y$12$IzazsgNmuHAbJtdrsNVfg.CufBJOfpbFs98oUh8wney3PgW.9vX7W','03-waves.svg','Databases and SQL.','2026-12-17 21:59:00'),
(120,'Nour Hassan','nour@demo.local','$2y$12$IzazsgNmuHAbJtdrsNVfg.CufBJOfpbFs98oUh8wney3PgW.9vX7W','','Testing and documentation.','2026-12-16 23:59:00'),
(121,'Youssef Ali','youssef@demo.local','$2y$12$IzazsgNmuHAbJtdrsNVfg.CufBJOfpbFs98oUh8wney3PgW.9vX7W','05-peaks.svg','Networks lab lead.','2026-12-17 20:59:00'),
(122,'Mariam Tarek','mariam@demo.local','$2y$12$IzazsgNmuHAbJtdrsNVfg.CufBJOfpbFs98oUh8wney3PgW.9vX7W','06-stripes.svg','',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `workspace_members`
--

DROP TABLE IF EXISTS `workspace_members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `workspace_members` (
  `workspace_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `role` enum('owner','admin','member') NOT NULL DEFAULT 'member',
  `joined_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`workspace_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `workspace_members_ibfk_1` FOREIGN KEY (`workspace_id`) REFERENCES `workspaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `workspace_members_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `workspace_members`
--

LOCK TABLES `workspace_members` WRITE;
/*!40000 ALTER TABLE `workspace_members` DISABLE KEYS */;
INSERT INTO `workspace_members` VALUES
(1,1,'owner','2026-12-09 22:51:38'),
(1,118,'admin','2026-12-03 23:59:00'),
(1,119,'member','2026-11-26 23:59:00'),
(1,120,'member','2026-11-19 23:59:00'),
(1,121,'admin','2026-11-12 23:59:00'),
(1,122,'member','2026-11-05 23:59:00');
/*!40000 ALTER TABLE `workspace_members` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `workspaces`
--

DROP TABLE IF EXISTS `workspaces`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `workspaces` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `workspaces`
--

LOCK TABLES `workspaces` WRITE;
/*!40000 ALTER TABLE `workspaces` DISABLE KEYS */;
INSERT INTO `workspaces` VALUES
(1,'Campus');
/*!40000 ALTER TABLE `workspaces` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'campus_web'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-20  0:11:51
