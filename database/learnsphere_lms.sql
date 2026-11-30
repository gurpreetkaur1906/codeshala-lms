-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: learnsphere_lms
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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
-- Current Database: `learnsphere_lms`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `learnsphere_lms` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `learnsphere_lms`;

--
-- Table structure for table `activity_days`
--

DROP TABLE IF EXISTS `activity_days`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_days` (
  `user_id` int(10) unsigned NOT NULL,
  `day` date NOT NULL,
  PRIMARY KEY (`user_id`,`day`),
  CONSTRAINT `activity_days_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_days`
--

LOCK TABLES `activity_days` WRITE;
/*!40000 ALTER TABLE `activity_days` DISABLE KEYS */;
INSERT INTO `activity_days` VALUES (6,'2026-11-14'),(6,'2026-11-15'),(6,'2026-11-16'),(6,'2026-11-18'),(6,'2026-11-22'),(6,'2026-11-27');
/*!40000 ALTER TABLE `activity_days` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `announcements`
--

DROP TABLE IF EXISTS `announcements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `announcements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL,
  `body` text NOT NULL,
  `course_id` int(10) unsigned DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `course_id` (`course_id`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `announcements_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `announcements_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `announcements`
--

LOCK TABLES `announcements` WRITE;
/*!40000 ALTER TABLE `announcements` DISABLE KEYS */;
/*!40000 ALTER TABLE `announcements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attempt_answers`
--

DROP TABLE IF EXISTS `attempt_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attempt_answers` (
  `attempt_question_id` int(10) unsigned NOT NULL,
  `selected_option_id` int(10) unsigned NOT NULL,
  `saved_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`attempt_question_id`,`selected_option_id`),
  CONSTRAINT `attempt_answers_ibfk_1` FOREIGN KEY (`attempt_question_id`) REFERENCES `attempt_questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attempt_answers`
--

LOCK TABLES `attempt_answers` WRITE;
/*!40000 ALTER TABLE `attempt_answers` DISABLE KEYS */;
INSERT INTO `attempt_answers` VALUES (71,34,'2026-11-15 22:00:14'),(72,22,'2026-11-15 22:00:14'),(73,81,'2026-11-15 22:00:14'),(74,10,'2026-11-15 22:00:14'),(75,65,'2026-11-15 22:00:14'),(75,66,'2026-11-15 22:00:14'),(76,26,'2026-11-15 22:00:14'),(77,69,'2026-11-15 22:00:14'),(77,70,'2026-11-15 22:00:14'),(77,71,'2026-11-15 22:00:14'),(78,54,'2026-11-15 22:00:14'),(79,46,'2026-11-15 22:00:14'),(80,84,'2026-11-15 22:00:14'),(81,77,'2026-11-15 22:00:14'),(81,78,'2026-11-15 22:00:14'),(81,79,'2026-11-15 22:00:14'),(82,2,'2026-11-15 22:00:14'),(83,29,'2026-11-15 22:00:14'),(84,14,'2026-11-15 22:00:14'),(85,50,'2026-11-15 22:00:14'),(86,39,'2026-11-15 22:00:14'),(87,42,'2026-11-15 22:00:14'),(88,20,'2026-11-15 22:00:14'),(89,75,'2026-11-15 22:00:14'),(90,62,'2026-11-15 22:00:14');
/*!40000 ALTER TABLE `attempt_answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attempt_questions`
--

DROP TABLE IF EXISTS `attempt_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `attempt_questions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `attempt_id` int(10) unsigned NOT NULL,
  `question_id` int(10) unsigned DEFAULT NULL,
  `position` int(10) unsigned NOT NULL,
  `question_text` text NOT NULL,
  `marks` int(10) unsigned NOT NULL,
  `options_json` text NOT NULL,
  `qtype` enum('mcq','multi','tf') NOT NULL DEFAULT 'mcq',
  `correct_option_ids` varchar(255) NOT NULL,
  `topic` varchar(120) NOT NULL DEFAULT '',
  `explanation` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_aq` (`attempt_id`,`question_id`),
  CONSTRAINT `attempt_questions_ibfk_1` FOREIGN KEY (`attempt_id`) REFERENCES `exam_attempts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=116 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attempt_questions`
--

LOCK TABLES `attempt_questions` WRITE;
/*!40000 ALTER TABLE `attempt_questions` DISABLE KEYS */;
INSERT INTO `attempt_questions` VALUES (71,5,9,1,'Which loop is best when you do not know the number of repetitions in advance?',1,'[{\"id\":36,\"text\":\"A tuple\"},{\"id\":34,\"text\":\"while loop\"},{\"id\":35,\"text\":\"Neither\"},{\"id\":33,\"text\":\"for loop over range()\"}]','mcq','[34]','Loops','A while loop keeps going until its condition becomes False, so it suits an unknown number of repetitions.'),(72,5,6,2,'Which keyword checks another condition after an if?',1,'[{\"id\":24,\"text\":\"then\"},{\"id\":23,\"text\":\"elseif\"},{\"id\":21,\"text\":\"else if\"},{\"id\":22,\"text\":\"elif\"}]','mcq','[22]','Branching','Python uses elif (short for \"else if\").'),(73,5,21,3,'Python uses indentation to mark which statements belong to a block.',1,'[{\"id\":81,\"text\":\"True\"},{\"id\":82,\"text\":\"False\"}]','tf','[81]','Branching','True. Python uses indentation instead of braces to group statements.'),(74,5,3,4,'What is \"ab\" * 3 in Python?',1,'[{\"id\":11,\"text\":\"Error\"},{\"id\":9,\"text\":\"\\\"ab3\\\"\"},{\"id\":12,\"text\":\"\\\"aaabbb\\\"\"},{\"id\":10,\"text\":\"\\\"ababab\\\"\"}]','mcq','[10]','Strings','Multiplying a string by an integer repeats it: \"ab\" three times is \"ababab\".'),(75,5,17,5,'Which of these are Python loop keywords/statements? (select all that apply)',1,'[{\"id\":66,\"text\":\"while\"},{\"id\":65,\"text\":\"for\"},{\"id\":68,\"text\":\"loop\"},{\"id\":67,\"text\":\"repeat\"}]','multi','[65,66]','Loops','Python has only for and while loops. repeat and loop are not keywords.'),(76,5,7,6,'How many times does for i in range(3): print(i) print?',1,'[{\"id\":28,\"text\":\"Forever\"},{\"id\":25,\"text\":\"2\"},{\"id\":27,\"text\":\"4\"},{\"id\":26,\"text\":\"3\"}]','mcq','[26]','Loops','range(3) yields 0, 1, 2, which is three values, so print runs three times.'),(77,5,18,7,'Which operations work on BOTH strings and lists? (select all that apply)',1,'[{\"id\":69,\"text\":\"Indexing with [i]\"},{\"id\":70,\"text\":\"Slicing with [a:b]\"},{\"id\":72,\"text\":\".append()\"},{\"id\":71,\"text\":\"len()\"}]','multi','[69,70,71]','Strings','Both are sequences, so indexing, slicing and len() work. .append() exists only for lists.'),(78,5,14,8,'The first parameter of a method inside a class is conventionally named:',1,'[{\"id\":54,\"text\":\"self\"},{\"id\":53,\"text\":\"this\"},{\"id\":55,\"text\":\"cls_obj\"},{\"id\":56,\"text\":\"me\"}]','mcq','[54]','Classes','By convention it is called self, and it refers to the object the method is called on.'),(79,5,12,9,'After L = [1, 2, 3]; M = L; M.append(4), what is L?',1,'[{\"id\":46,\"text\":\"[1, 2, 3, 4]\"},{\"id\":48,\"text\":\"Error\"},{\"id\":47,\"text\":\"[4]\"},{\"id\":45,\"text\":\"[1, 2, 3]\"}]','mcq','[46]','Aliasing','M = L makes both names point to the SAME list (aliasing), so appending through M also changes L.'),(80,5,22,10,'A string can be changed in place, e.g. s[0] = \"J\".',1,'[{\"id\":83,\"text\":\"True\"},{\"id\":84,\"text\":\"False\"}]','tf','[84]','Strings','False. Strings are immutable; you must build a new string instead.'),(81,5,20,11,'Which values are treated as False in an if condition? (select all that apply)',1,'[{\"id\":78,\"text\":\"\\\"\\\"\"},{\"id\":77,\"text\":\"0\"},{\"id\":79,\"text\":\"[]\"},{\"id\":80,\"text\":\"\\\"False\\\"\"}]','multi','[77,78,79]','Branching','0, empty strings and empty lists are falsy. \"False\" is a non-empty string, so it is truthy.'),(82,5,1,12,'What does print(type(3.0)) display?',1,'[{\"id\":1,\"text\":\"<class \'int\'>\"},{\"id\":4,\"text\":\"<class \'bool\'>\"},{\"id\":3,\"text\":\"<class \'str\'>\"},{\"id\":2,\"text\":\"<class \'float\'>\"}]','mcq','[2]','Data types','3.0 has a decimal point, so Python stores it as a float.'),(83,5,8,13,'What does range(1, 10, 3) produce?',1,'[{\"id\":30,\"text\":\"1, 3, 6, 9\"},{\"id\":31,\"text\":\"1, 4, 7, 10\"},{\"id\":32,\"text\":\"3, 6, 9\"},{\"id\":29,\"text\":\"1, 4, 7\"}]','mcq','[29]','Loops','Start at 1, step by 3, stop before 10: 1, 4, 7.'),(84,5,4,14,'If s = \"python\", what is s[1]?',1,'[{\"id\":15,\"text\":\"\\\"t\\\"\"},{\"id\":16,\"text\":\"\\\"n\\\"\"},{\"id\":14,\"text\":\"\\\"y\\\"\"},{\"id\":13,\"text\":\"\\\"p\\\"\"}]','mcq','[14]','Strings','Indexing starts at 0, so s[0] is \"p\" and s[1] is \"y\".'),(85,5,13,15,'Which creates an independent copy (clone) of list L?',1,'[{\"id\":51,\"text\":\"M == L\"},{\"id\":50,\"text\":\"M = L[:]\"},{\"id\":52,\"text\":\"M = L.append()\"},{\"id\":49,\"text\":\"M = L\"}]','mcq','[50]','Aliasing','Slicing the whole list, L[:], builds a new list with the same elements.'),(86,5,10,16,'A function with no return statement returns:',1,'[{\"id\":37,\"text\":\"0\"},{\"id\":38,\"text\":\"False\"},{\"id\":39,\"text\":\"None\"},{\"id\":40,\"text\":\"An empty string\"}]','mcq','[39]','Functions','Every Python function returns something. Without return, it returns None.'),(87,5,11,17,'Which of these creates a tuple?',1,'[{\"id\":41,\"text\":\"[1, 2]\"},{\"id\":43,\"text\":\"{1, 2}\"},{\"id\":44,\"text\":\"\\\"1, 2\\\"\"},{\"id\":42,\"text\":\"(1, 2)\"}]','mcq','[42]','Tuples','Parentheses with commas make a tuple. [] is a list and {} is a set or dict.'),(88,5,5,18,'What is len(\"MIT 6.0001\")?',1,'[{\"id\":20,\"text\":\"11\"},{\"id\":17,\"text\":\"8\"},{\"id\":18,\"text\":\"9\"},{\"id\":19,\"text\":\"10\"}]','mcq','[19]','Strings','Count every character, including the space and the dot: M,I,T, ,6,.,0,0,0,1 = 10.'),(89,5,19,19,'Which statements about tuples are true? (select all that apply)',1,'[{\"id\":73,\"text\":\"They are immutable\"},{\"id\":75,\"text\":\"They support .append()\"},{\"id\":76,\"text\":\"They can be unpacked: a, b = (1, 2)\"},{\"id\":74,\"text\":\"They can be indexed\"}]','multi','[73,74,76]','Tuples','Tuples are immutable sequences: you can index and unpack them, but not append to them.'),(90,5,16,20,'Which are valid Python variable names? (select all that apply)',1,'[{\"id\":63,\"text\":\"_count\"},{\"id\":62,\"text\":\"2nd_value\"},{\"id\":64,\"text\":\"for\"},{\"id\":61,\"text\":\"total_sum\"}]','multi','[61,63]','Bindings','Names may contain letters, digits and _, but cannot start with a digit or be a keyword like for.');
/*!40000 ALTER TABLE `attempt_questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `actor_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(80) NOT NULL,
  `subject` varchar(120) NOT NULL,
  `metadata` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `action` (`action`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (2,1,'exam.update','course:4','{\"pass\":60}','2026-11-15 20:52:44'),(3,1,'exam.update','course:4','{\"pass\":60}','2026-11-15 20:53:01'),(10,6,'watch.anomaly','lesson:22','{\"claimed\":2.4,\"allowed\":2.2}','2026-11-15 21:49:46'),(11,6,'certificate.issue','certificate:CS-2026-8B046A0D','{\"attempt\":5}','2026-11-15 22:00:14'),(14,6,'watch.anomaly','lesson:22','{\"claimed\":2.4,\"allowed\":2.2}','2026-11-15 22:12:05');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `categories`
--

DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) NOT NULL,
  `slug` varchar(90) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `categories`
--

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Programming','programming'),(2,'Databases','databases'),(3,'AI & Machine Learning','ai-ml');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `certificates`
--

DROP TABLE IF EXISTS `certificates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `certificates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `certificate_number` varchar(40) NOT NULL,
  `student_id` int(10) unsigned NOT NULL,
  `course_id` int(10) unsigned NOT NULL,
  `exam_attempt_id` int(10) unsigned NOT NULL,
  `issued_at` datetime NOT NULL DEFAULT current_timestamp(),
  `status` enum('active','revoked') NOT NULL DEFAULT 'active',
  `active_key` varchar(40) DEFAULT NULL,
  `revoked_reason` varchar(255) DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `certificate_number` (`certificate_number`),
  UNIQUE KEY `active_key` (`active_key`),
  KEY `student_id` (`student_id`),
  KEY `course_id` (`course_id`),
  KEY `exam_attempt_id` (`exam_attempt_id`),
  CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `certificates_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `certificates_ibfk_3` FOREIGN KEY (`exam_attempt_id`) REFERENCES `exam_attempts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `certificates`
--

LOCK TABLES `certificates` WRITE;
/*!40000 ALTER TABLE `certificates` DISABLE KEYS */;
INSERT INTO `certificates` VALUES (3,'CS-2026-8B046A0D',6,1,5,'2026-11-15 22:00:14','active','6-1',NULL,NULL);
/*!40000 ALTER TABLE `certificates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `course_reviews`
--

DROP TABLE IF EXISTS `course_reviews`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_reviews` (
  `user_id` int(10) unsigned NOT NULL,
  `course_id` int(10) unsigned NOT NULL,
  `rating` tinyint(3) unsigned NOT NULL,
  `body` varchar(1000) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`,`course_id`),
  KEY `course_id` (`course_id`),
  CONSTRAINT `course_reviews_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `course_reviews_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `course_reviews`
--

LOCK TABLES `course_reviews` WRITE;
/*!40000 ALTER TABLE `course_reviews` DISABLE KEYS */;
/*!40000 ALTER TABLE `course_reviews` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `courses`
--

DROP TABLE IF EXISTS `courses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `courses` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(160) NOT NULL,
  `slug` varchar(180) NOT NULL,
  `summary` varchar(300) NOT NULL DEFAULT '',
  `description` text DEFAULT NULL,
  `syllabus` text DEFAULT NULL,
  `thumbnail_path` varchar(255) DEFAULT NULL,
  `cover_theme` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `category_id` int(10) unsigned DEFAULT NULL,
  `grade` varchar(30) NOT NULL DEFAULT '',
  `subject` varchar(80) NOT NULL DEFAULT '',
  `difficulty` enum('beginner','intermediate','advanced') NOT NULL DEFAULT 'beginner',
  `estimated_hours` decimal(5,1) NOT NULL DEFAULT 1.0,
  `status` enum('draft','published','archived') NOT NULL DEFAULT 'draft',
  `featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `certificate_design` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`),
  KEY `category_id` (`category_id`),
  KEY `created_by` (`created_by`),
  KEY `status` (`status`),
  CONSTRAINT `courses_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `courses_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `courses`
--

LOCK TABLES `courses` WRITE;
/*!40000 ALTER TABLE `courses` DISABLE KEYS */;
INSERT INTO `courses` VALUES (1,'Python Programming for Beginners','python-programming-for-beginners','Learn Python step by step with short MIT OpenCourseWare videos: variables, strings, branching, loops, functions, lists and classes.','Short worked examples from MIT\'s 6.0001 Introduction to Computer Science and Programming in Python (MIT OpenCourseWare, CC BY-NC-SA).\nEach required lesson is only 1 to 4 minutes long. The full first lecture is included as an optional deep dive.','Python shell vs editor, and variable bindings\nStrings, comparisons and branching (if/elif/else)\nwhile and for loops\nFunction calls\nTuples, lists, aliasing and mutation\nClasses and methods',NULL,0,1,'','Python','beginner',1.0,'published',1,1,'2026-11-15 20:02:57','2026-11-15 22:03:08',NULL),(2,'Database Management Systems: SQL Essentials','database-management-systems-sql-essentials','Foreign key constraints, SQL joins and an introduction to NoSQL databases, taught by Prof. Parteek Bhatia.','Core relational-database skills: linking tables with foreign keys, combining them with joins, and understanding when NoSQL databases are used instead.\nVideos by Prof. Parteek Bhatia (Simplifying Computer Education), licensed CC BY 3.0. A Hindi explanation of foreign keys is included as an optional lesson.','Primary keys, foreign keys and referential integrity\nON DELETE behaviour between parent and child tables\nInner, outer, cross and self joins\nNoSQL: key-value, document, column-family and graph databases',NULL,4,2,'','DBMS','intermediate',1.0,'published',1,1,'2026-11-15 20:02:57','2026-11-15 20:02:57',NULL),(3,'Machine Learning Fundamentals','machine-learning-fundamentals','Prof. John Guttag\'s MIT lectures on machine learning: feature vectors, distance, clustering and classification.','Three lectures from MIT 6.0002 Introduction to Computational Thinking and Data Science (MIT OpenCourseWare, CC BY-NC-SA).\nYou will learn how ML represents examples as features, how clustering groups unlabelled data, and how classifiers are built and evaluated.','What machine learning is; supervised vs unsupervised learning\nFeature vectors and distance metrics (Euclidean, Manhattan)\nHierarchical and k-means clustering\nClassification with k-nearest neighbours and logistic regression\nAccuracy, sensitivity and specificity',NULL,2,3,'','Machine Learning','intermediate',3.0,'published',1,1,'2026-11-15 20:02:57','2026-11-15 21:13:13',NULL),(4,'Artificial Intelligence','artificial-intelligence','Prof. Patrick Winston\'s famous MIT AI lectures: what AI is, search algorithms, and game playing with minimax and alpha-beta.','Lectures from MIT 6.034 Artificial Intelligence, Fall 2010 (MIT OpenCourseWare, CC BY-NC-SA).\nStart with what AI is, then learn how programs search for solutions and how game-playing programs choose moves.','Definition and scope of AI; generate-and-test\nDepth-first, breadth-first, hill-climbing and beam search\nGame trees, minimax and alpha-beta pruning\nProgressive deepening',NULL,3,3,'','Artificial Intelligence','advanced',3.0,'published',1,1,'2026-11-15 20:02:57','2026-11-15 21:13:13',NULL),(5,'Java Programming: From Basics to OOP','java-programming-basics-to-oop','Set up Java, understand primitive types and random numbers, then build real classes with inheritance and interfaces.','A hands-on Java course built from AP Computer Science lessons by teacher Chris Thiel (licensed CC BY, streamed from the Internet Archive).\nYou will install and use an IDE, debug code, explore how numbers are stored, and design classes the object-oriented way. Interfaces and a full MasterMind project are optional extras.','Writing and running Java with the BlueJ IDE\nUsing a debugger: breakpoints and stepping\nHow large an int can be, and integer overflow\nRandom numbers with Math.random() and java.util.Random\nObjects and classes: a Card class\nInheritance with subclasses and super',NULL,1,1,'','Java','beginner',2.5,'published',1,1,'2026-11-15 21:16:20','2026-11-15 21:16:20',NULL);
/*!40000 ALTER TABLE `courses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `discussions`
--

DROP TABLE IF EXISTS `discussions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `discussions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `lesson_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `parent_id` int(10) unsigned DEFAULT NULL,
  `body` varchar(3000) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `lesson_id` (`lesson_id`,`parent_id`),
  KEY `user_id` (`user_id`),
  KEY `parent_id` (`parent_id`),
  CONSTRAINT `discussions_ibfk_1` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE,
  CONSTRAINT `discussions_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `discussions_ibfk_3` FOREIGN KEY (`parent_id`) REFERENCES `discussions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `discussions`
--

LOCK TABLES `discussions` WRITE;
/*!40000 ALTER TABLE `discussions` DISABLE KEYS */;
INSERT INTO `discussions` VALUES (3,22,6,NULL,'testing','2026-11-15 22:12:05');
/*!40000 ALTER TABLE `discussions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `enrollments`
--

DROP TABLE IF EXISTS `enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `enrollments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `course_id` int(10) unsigned NOT NULL,
  `status` enum('active','removed') NOT NULL DEFAULT 'active',
  `enrolled_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_enroll` (`student_id`,`course_id`),
  KEY `course_id` (`course_id`),
  CONSTRAINT `enrollments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `enrollments_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `enrollments`
--

LOCK TABLES `enrollments` WRITE;
/*!40000 ALTER TABLE `enrollments` DISABLE KEYS */;
INSERT INTO `enrollments` VALUES (7,6,2,'active','2026-11-15 20:59:48'),(10,6,4,'active','2026-11-15 21:49:03'),(11,6,1,'active','2026-11-14 21:40:00');
/*!40000 ALTER TABLE `enrollments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exam_attempts`
--

DROP TABLE IF EXISTS `exam_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_attempts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `exam_id` int(10) unsigned NOT NULL,
  `student_id` int(10) unsigned NOT NULL,
  `attempt_no` int(10) unsigned NOT NULL,
  `started_at` datetime NOT NULL,
  `deadline_at` datetime NOT NULL,
  `submitted_at` datetime DEFAULT NULL,
  `earned_marks` int(10) unsigned DEFAULT NULL,
  `total_marks` int(10) unsigned NOT NULL,
  `percentage` decimal(6,2) DEFAULT NULL,
  `passed` tinyint(1) DEFAULT NULL,
  `status` enum('in_progress','submitted','expired') NOT NULL DEFAULT 'in_progress',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attempt` (`exam_id`,`student_id`,`attempt_no`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `exam_attempts_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `exam_attempts_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exam_attempts`
--

LOCK TABLES `exam_attempts` WRITE;
/*!40000 ALTER TABLE `exam_attempts` DISABLE KEYS */;
INSERT INTO `exam_attempts` VALUES (5,1,6,1,'2026-11-15 22:00:14','2026-11-15 22:30:14','2026-11-15 22:00:14',17,20,85.00,1,'submitted');
/*!40000 ALTER TABLE `exam_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exams`
--

DROP TABLE IF EXISTS `exams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exams` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL DEFAULT 'Final Exam',
  `question_count` int(10) unsigned NOT NULL DEFAULT 20,
  `duration_minutes` int(10) unsigned NOT NULL DEFAULT 30,
  `max_attempts` int(10) unsigned NOT NULL DEFAULT 3,
  `passing_percentage` decimal(5,2) NOT NULL DEFAULT 60.00,
  `shuffle_options` tinyint(1) NOT NULL DEFAULT 1,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `course_id` (`course_id`),
  CONSTRAINT `exams_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exams`
--

LOCK TABLES `exams` WRITE;
/*!40000 ALTER TABLE `exams` DISABLE KEYS */;
INSERT INTO `exams` VALUES (1,1,'Python Programming for Beginners — Final Exam',20,30,3,60.00,1,'active'),(2,2,'Database Management Systems: SQL Essentials — Final Exam',10,15,3,60.00,1,'active'),(3,3,'Machine Learning Fundamentals — Final Exam',10,15,3,60.00,1,'active'),(4,4,'Artificial Intelligence — Final Exam',15,15,3,60.00,1,'active'),(5,5,'Java Programming: From Basics to OOP — Final Exam',15,20,3,60.00,1,'active');
/*!40000 ALTER TABLE `exams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lesson_notes`
--

DROP TABLE IF EXISTS `lesson_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lesson_notes` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `lesson_id` int(10) unsigned NOT NULL,
  `at_second` decimal(10,2) NOT NULL DEFAULT 0.00,
  `body` varchar(2000) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`,`lesson_id`),
  KEY `lesson_id` (`lesson_id`),
  CONSTRAINT `lesson_notes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lesson_notes_ibfk_2` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lesson_notes`
--

LOCK TABLES `lesson_notes` WRITE;
/*!40000 ALTER TABLE `lesson_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `lesson_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lesson_progress`
--

DROP TABLE IF EXISTS `lesson_progress`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lesson_progress` (
  `student_id` int(10) unsigned NOT NULL,
  `lesson_id` int(10) unsigned NOT NULL,
  `content_version` int(10) unsigned NOT NULL,
  `last_position_seconds` decimal(10,2) NOT NULL DEFAULT 0.00,
  `credited_unique_seconds` decimal(10,2) NOT NULL DEFAULT 0.00,
  `completed_at` datetime DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`student_id`,`lesson_id`,`content_version`),
  KEY `lesson_id` (`lesson_id`),
  CONSTRAINT `lesson_progress_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lesson_progress_ibfk_2` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lesson_progress`
--

LOCK TABLES `lesson_progress` WRITE;
/*!40000 ALTER TABLE `lesson_progress` DISABLE KEYS */;
INSERT INTO `lesson_progress` VALUES (6,1,1,80.00,80.00,'2026-11-14 22:05:00','2026-11-14 22:05:00'),(6,2,1,100.00,100.00,'2026-11-14 22:11:30','2026-11-14 22:11:30'),(6,3,1,0.00,53.00,'2026-11-14 22:18:00','2026-11-22 19:45:35'),(6,4,1,65.00,65.00,'2026-11-14 22:24:30','2026-11-14 22:24:30'),(6,5,1,111.00,111.00,'2026-11-14 22:31:00','2026-11-14 22:31:00'),(6,6,1,114.00,114.00,'2026-11-14 22:37:30','2026-11-14 22:37:30'),(6,7,1,154.00,154.00,'2026-11-14 22:44:00','2026-11-14 22:44:00'),(6,8,1,209.00,209.00,'2026-11-14 22:50:30','2026-11-14 22:50:30'),(6,9,1,168.00,168.00,'2026-11-14 22:57:00','2026-11-14 22:57:00'),(6,10,1,114.00,114.00,'2026-11-14 23:03:30','2026-11-14 23:03:30'),(6,11,1,50.00,50.00,'2026-11-14 23:10:00','2026-11-14 23:10:00'),(6,12,1,86.00,86.00,'2026-11-14 23:16:30','2026-11-14 23:16:30'),(6,14,1,98.24,19.81,NULL,'2026-11-27 20:16:40'),(6,15,1,704.69,0.00,NULL,'2026-11-15 21:01:16'),(6,16,1,0.00,0.00,NULL,'2026-11-15 21:01:43'),(6,17,1,589.79,4.57,NULL,'2026-11-15 21:01:42'),(6,22,1,0.00,29.26,NULL,'2026-11-18 10:12:24'),(6,23,1,2804.75,3.93,NULL,'2026-11-15 21:49:56'),(6,24,1,0.00,0.00,NULL,'2026-11-15 21:49:59');
/*!40000 ALTER TABLE `lesson_progress` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lessons`
--

DROP TABLE IF EXISTS `lessons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lessons` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `module_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `description` text DEFAULT NULL,
  `video_path` varchar(255) DEFAULT NULL,
  `video_url` varchar(500) DEFAULT NULL,
  `resource_path` varchar(255) DEFAULT NULL,
  `duration_seconds` int(10) unsigned NOT NULL DEFAULT 0,
  `required` tinyint(1) NOT NULL DEFAULT 1,
  `content_version` int(10) unsigned NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `module_id` (`module_id`),
  CONSTRAINT `lessons_ibfk_1` FOREIGN KEY (`module_id`) REFERENCES `modules` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=35 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lessons`
--

LOCK TABLES `lessons` WRITE;
/*!40000 ALTER TABLE `lessons` DISABLE KEYS */;
INSERT INTO `lessons` VALUES (1,1,'Shell vs. Editor','Running Python interactively vs. writing a program file.',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_01_exercise_01_300k.mp4',NULL,80,1,1,1),(2,1,'Variable Bindings','How names are bound to values, and rebinding.',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_01_exercise_03_300k.mp4',NULL,100,1,1,2),(3,2,'Strings','Creating, indexing and concatenating strings.',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_02_exercise_01_300k.mp4',NULL,53,1,1,1),(4,2,'Branching','if / elif / else decisions.',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_02_exercise_03_300k.mp4',NULL,65,1,1,2),(5,2,'While Loops','Repeating while a condition holds.',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_02_exercise_04_300k.mp4',NULL,111,1,1,3),(6,2,'For Loops','Iterating with range() and over sequences.',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_02_exercise_05_300k.mp4',NULL,114,1,1,4),(7,3,'Function Calls','Defining functions, arguments and return values.',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_04_exercise_01_300k.mp4',NULL,154,1,1,1),(8,3,'Tuples','Immutable sequences and tuple unpacking.',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_05_exercise_01_300k.mp4',NULL,209,1,1,2),(9,3,'Simple Lists','Creating and indexing lists.',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_05_exercise_02_300k.mp4',NULL,168,1,1,3),(10,3,'List Aliasing & Mutation','Why two names can point to the same list.',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_05_exercise_04_300k.mp4',NULL,114,1,1,4),(11,4,'Class Definition','Defining your own type with class.',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_08_exercise_01_300k.mp4',NULL,50,1,1,1),(12,4,'Methods','Functions that belong to a class.',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_08_exercise_03_300k.mp4',NULL,86,1,1,2),(13,4,'Full Lecture 1: What is Computation?','Optional: the complete first MIT lecture (43 min).',NULL,'https://archive.org/download/MIT6.0001F16/MIT6_0001F16_Lecture_01_300k.mp4',NULL,2586,0,1,3),(14,5,'SQL Foreign Key Tutorial','Creating parent/child tables and enforcing referential integrity.',NULL,'https://archive.org/download/youtube-V_zL94zyuYc/V_zL94zyuYc.mp4',NULL,441,1,1,1),(15,5,'Foreign Key Constraint (in Hindi)','Optional: the same concept explained in Hindi.',NULL,'https://archive.org/download/youtube-JMyvVOsCbPw/JMyvVOsCbPw.mp4',NULL,747,0,1,2),(16,6,'SQL Joining of Tables','Combining rows from related tables with joins.',NULL,'https://archive.org/download/youtube-xUJnewKRI_g/xUJnewKRI_g.mp4',NULL,552,1,1,1),(17,7,'NoSQL Introduction','Why NoSQL exists and its main families.',NULL,'https://archive.org/download/youtube-6Pp88Qc1CvE/6Pp88Qc1CvE.mp4',NULL,590,1,1,1),(18,8,'Lecture 11: Introduction to Machine Learning','Features, distance metrics, supervised vs unsupervised learning.',NULL,'https://archive.org/download/MIT6.0002F16/MIT6_0002F16_lec11_300k.mp4',NULL,3090,1,1,1),(19,9,'Lecture 12: Clustering','Hierarchical clustering, linkage metrics and k-means.',NULL,'https://archive.org/download/MIT6.0002F16/MIT6_0002F16_lec12_300k.mp4',NULL,3039,1,1,1),(20,9,'Lecture 13: Classification','k-nearest neighbours, logistic regression and evaluating classifiers.',NULL,'https://archive.org/download/MIT6.0002F16/MIT6_0002F16_lec13_300k.mp4',NULL,2993,1,1,2),(21,9,'Lecture 14: Classification and Statistical Sins','Optional: ROC curves, AUC and common mistakes.',NULL,'https://archive.org/download/MIT6.0002F16/MIT6_0002F16_lec14_300k.mp4',NULL,2965,0,1,3),(22,10,'Lecture 1: Introduction and Scope','What AI is, its history, and the generate-and-test method.',NULL,'https://archive.org/download/MIT6.034F10/MIT6_034F10_lec01_300k.mp4',NULL,2839,1,1,1),(23,11,'Lecture 4: Depth-First, Hill Climbing, Beam','Basic search strategies and their trade-offs.',NULL,'https://archive.org/download/MIT6.034F10/MIT6_034F10_lec04_300k.mp4',NULL,2921,1,1,1),(24,11,'Lecture 6: Games, Minimax, and Alpha-Beta','How game-playing programs choose moves.',NULL,'https://archive.org/download/MIT6.034F10/MIT6_034F10_lec06_300k.mp4',NULL,2896,1,1,2),(25,12,'Lecture 12a: Neural Nets','Optional: how neural networks learn by back-propagation.',NULL,'https://archive.org/download/MIT6.034F10/MIT6_034F10_lec12A_300k.mp4',NULL,3042,0,1,1),(26,13,'Getting Started with BlueJ','Install the tools, create a project and run your first Java class.',NULL,'https://archive.org/download/ChrisThielGettingStartedwithBlueJ/GettingStartedBlueJ.m4v',NULL,755,1,1,1),(27,13,'Using the BlueJ Debugger','Breakpoints, stepping through code and inspecting variables.',NULL,'https://archive.org/download/ChrisThielBlueJDebugger/BlueJDebugger.mp4',NULL,430,1,1,2),(28,14,'Lab: How Big Can an int Be?','Compute powers of 2 to discover the limit of the int type.',NULL,'https://archive.org/download/ChrisThielClassLab1/ClassLab1_512kb.mp4',NULL,678,1,1,1),(29,14,'Lab Solution: int Overflow','Walkthrough of the solution, and what happens past the limit.',NULL,'https://archive.org/download/ChrisThielClassLab1Solution/ClassLab1Solution_512kb.mp4',NULL,234,1,1,2),(30,14,'Random Numbers in Java','Two ways to get random numbers: Math.random() and the Random class.',NULL,'https://archive.org/download/ChrisThielRandomNumbers/RandomNumbers_512kb.mp4',NULL,909,1,1,3),(31,15,'OOP: Building a Card Class','Create and test a playing-card object with fields, a constructor and methods.',NULL,'https://archive.org/download/ChrisThielOOP_Acardclass/ACardClassPart1_512kb.mp4',NULL,1792,1,1,1),(32,15,'Subclasses and Inheritance','Extend a class, reuse code and override behaviour.',NULL,'https://archive.org/download/ChrisThielSubclassesinJava/Subclasses_512kb.mp4',NULL,1343,1,1,2),(33,15,'Interfaces (optional)','Implement Java interfaces that work for any object.',NULL,'https://archive.org/download/ChrisThielInterfacesPart3/InterfacesPart3_512kb.mp4',NULL,1064,0,1,3),(34,16,'Project: MasterMind with Arrays & ArrayList (optional)','Build a full game using arrays and ArrayList.',NULL,'https://archive.org/download/ChrisThielMasterMindGameinJava/MasterMind.mp4',NULL,1754,0,1,1);
/*!40000 ALTER TABLE `lessons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `email` varchar(190) NOT NULL,
  `ip` varchar(45) NOT NULL,
  `attempted_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `email` (`email`,`attempted_at`),
  KEY `ip` (`ip`,`attempted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_days`
--

DROP TABLE IF EXISTS `login_days`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_days` (
  `user_id` int(10) unsigned NOT NULL,
  `day` date NOT NULL,
  `first_seen` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`user_id`,`day`),
  CONSTRAINT `login_days_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_days`
--

LOCK TABLES `login_days` WRITE;
/*!40000 ALTER TABLE `login_days` DISABLE KEYS */;
INSERT INTO `login_days` VALUES (1,'2026-11-15','2026-11-15 22:00:37'),(1,'2026-11-16','2026-11-16 18:16:03'),(1,'2026-11-18','2026-11-18 09:53:08'),(1,'2026-11-19','2026-11-19 17:54:34'),(1,'2026-11-27','2026-11-27 18:30:47'),(6,'2026-11-14','2026-11-14 21:30:00'),(6,'2026-11-15','2026-11-15 21:30:00'),(6,'2026-11-16','2026-11-16 18:16:13'),(6,'2026-11-18','2026-11-18 09:56:45'),(6,'2026-11-22','2026-11-22 19:43:44'),(6,'2026-11-27','2026-11-27 18:30:11');
/*!40000 ALTER TABLE `login_days` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `modules`
--

DROP TABLE IF EXISTS `modules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `modules` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int(10) unsigned NOT NULL,
  `title` varchar(160) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `course_id` (`course_id`),
  CONSTRAINT `modules_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `modules`
--

LOCK TABLES `modules` WRITE;
/*!40000 ALTER TABLE `modules` DISABLE KEYS */;
INSERT INTO `modules` VALUES (1,1,'Getting Started',1),(2,1,'Control Flow',2),(3,1,'Functions & Data Structures',3),(4,1,'Object-Oriented Python',4),(5,2,'Keys & Constraints',1),(6,2,'Querying Multiple Tables',2),(7,2,'Beyond Relational',3),(8,3,'Foundations',1),(9,3,'Unsupervised & Supervised Learning',2),(10,4,'What Is AI?',1),(11,4,'Search',2),(12,4,'Learning',3),(13,5,'Getting Started',1),(14,5,'Numbers in Java',2),(15,5,'Object-Oriented Java',3),(16,5,'Project',4);
/*!40000 ALTER TABLE `modules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `body` varchar(300) NOT NULL,
  `link` varchar(300) NOT NULL DEFAULT '',
  `icon` varchar(40) NOT NULL DEFAULT 'bi-bell',
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`,`read_at`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (5,6,'Congratulations! You earned your certificate for Python Programming for Beginners.','student/certificate.php?no=CS-2026-8B046A0D','bi-award-fill','2026-11-15 22:07:40','2026-11-15 22:00:14');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `question_options`
--

DROP TABLE IF EXISTS `question_options`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `question_options` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `question_id` int(10) unsigned NOT NULL,
  `option_text` varchar(500) NOT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `question_id` (`question_id`),
  CONSTRAINT `question_options_ibfk_1` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=453 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `question_options`
--

LOCK TABLES `question_options` WRITE;
/*!40000 ALTER TABLE `question_options` DISABLE KEYS */;
INSERT INTO `question_options` VALUES (1,1,'<class \'int\'>',0,0),(2,1,'<class \'float\'>',1,1),(3,1,'<class \'str\'>',0,2),(4,1,'<class \'bool\'>',0,3),(5,2,'5',0,0),(6,2,'2',0,1),(7,2,'7',1,2),(8,2,'52',0,3),(9,3,'\"ab3\"',0,0),(10,3,'\"ababab\"',1,1),(11,3,'Error',0,2),(12,3,'\"aaabbb\"',0,3),(13,4,'\"p\"',0,0),(14,4,'\"y\"',1,1),(15,4,'\"t\"',0,2),(16,4,'\"n\"',0,3),(17,5,'8',0,0),(18,5,'9',0,1),(19,5,'10',1,2),(20,5,'11',0,3),(21,6,'else if',0,0),(22,6,'elif',1,1),(23,6,'elseif',0,2),(24,6,'then',0,3),(25,7,'2',0,0),(26,7,'3',1,1),(27,7,'4',0,2),(28,7,'Forever',0,3),(29,8,'1, 4, 7',1,0),(30,8,'1, 3, 6, 9',0,1),(31,8,'1, 4, 7, 10',0,2),(32,8,'3, 6, 9',0,3),(33,9,'for loop over range()',0,0),(34,9,'while loop',1,1),(35,9,'Neither',0,2),(36,9,'A tuple',0,3),(37,10,'0',0,0),(38,10,'False',0,1),(39,10,'None',1,2),(40,10,'An empty string',0,3),(41,11,'[1, 2]',0,0),(42,11,'(1, 2)',1,1),(43,11,'{1, 2}',0,2),(44,11,'\"1, 2\"',0,3),(45,12,'[1, 2, 3]',0,0),(46,12,'[1, 2, 3, 4]',1,1),(47,12,'[4]',0,2),(48,12,'Error',0,3),(49,13,'M = L',0,0),(50,13,'M = L[:]',1,1),(51,13,'M == L',0,2),(52,13,'M = L.append()',0,3),(53,14,'this',0,0),(54,14,'self',1,1),(55,14,'cls_obj',0,2),(56,14,'me',0,3),(57,15,'list',1,0),(58,15,'tuple',0,1),(59,15,'dict',1,2),(60,15,'str',0,3),(61,16,'total_sum',1,0),(62,16,'2nd_value',0,1),(63,16,'_count',1,2),(64,16,'for',0,3),(65,17,'for',1,0),(66,17,'while',1,1),(67,17,'repeat',0,2),(68,17,'loop',0,3),(69,18,'Indexing with [i]',1,0),(70,18,'Slicing with [a:b]',1,1),(71,18,'len()',1,2),(72,18,'.append()',0,3),(73,19,'They are immutable',1,0),(74,19,'They can be indexed',1,1),(75,19,'They support .append()',0,2),(76,19,'They can be unpacked: a, b = (1, 2)',1,3),(77,20,'0',1,0),(78,20,'\"\"',1,1),(79,20,'[]',1,2),(80,20,'\"False\"',0,3),(81,21,'True',1,0),(82,21,'False',0,1),(83,22,'True',0,0),(84,22,'False',1,1),(85,23,'Any column',0,0),(86,23,'The primary (or unique) key',1,1),(87,23,'The index name',0,2),(88,23,'The table name',0,3),(89,24,'Faster queries',0,0),(90,24,'Referential integrity',1,1),(91,24,'Encryption',0,2),(92,24,'Sorting',0,3),(93,25,'Succeed silently',0,0),(94,25,'Be rejected with a constraint error',1,1),(95,25,'Create the parent row automatically',0,2),(96,25,'Delete the parent table',0,3),(97,26,'Be blocked',0,0),(98,26,'Also delete the matching child rows',1,1),(99,26,'Set child keys to 100',0,2),(100,26,'Do nothing',0,3),(101,27,'LEFT OUTER JOIN',0,0),(102,27,'INNER JOIN',1,1),(103,27,'FULL OUTER JOIN',0,2),(104,27,'CROSS JOIN',0,3),(105,28,'Only matching rows',0,0),(106,28,'All rows of the left table, plus matches from the right (NULL where none)',1,1),(107,28,'All rows of the right table only',0,2),(108,28,'No rows',0,3),(109,29,'9',0,0),(110,29,'20',1,1),(111,29,'4',0,2),(112,29,'5',0,3),(113,30,'Self join',1,0),(114,30,'Natural key',0,1),(115,30,'Union',0,2),(116,30,'Trigger',0,3),(117,31,'MySQL',0,0),(118,31,'MongoDB',1,1),(119,31,'Oracle SQL',0,2),(120,31,'SQLite',0,3),(121,32,'Vertically only',0,0),(122,32,'Horizontally across many servers',1,1),(123,32,'Not at all',0,2),(124,32,'Only on one disk',0,3),(125,33,'Key-value',1,0),(126,33,'Document',1,1),(127,33,'Graph',1,2),(128,33,'Spreadsheet',0,3),(129,34,'LEFT',1,0),(130,34,'RIGHT',1,1),(131,34,'FULL',1,2),(132,34,'INNER',0,3),(133,35,'Values must be unique',1,0),(134,35,'It cannot be NULL',1,1),(135,35,'A table can have many primary keys',0,2),(136,35,'It identifies each row',1,3),(137,36,'Flexible / schema-less data',1,0),(138,36,'Easy horizontal scaling',1,1),(139,36,'Handles very large data volumes',1,2),(140,36,'Mandatory fixed schema',0,3),(141,37,'True',1,0),(142,37,'False',0,1),(143,38,'True',1,0),(144,38,'False',0,1),(145,39,'Feature vector',1,0),(146,39,'SQL table',0,1),(147,39,'Compiler',0,2),(148,39,'Web page',0,3),(149,40,'Unsupervised learning',0,0),(150,40,'Supervised learning',1,1),(151,40,'Clustering',0,2),(152,40,'Sorting',0,3),(153,41,'Classification',0,0),(154,41,'Regression',0,1),(155,41,'Clustering',1,2),(156,41,'Compilation',0,3),(157,42,'5',1,0),(158,42,'7',0,1),(159,42,'12',0,2),(160,42,'1',0,3),(161,43,'5',0,0),(162,43,'7',1,1),(163,43,'12',0,2),(164,43,'25',0,3),(165,44,'The number of features',0,0),(166,44,'The number of clusters',1,1),(167,44,'The learning rate',0,2),(168,44,'The number of labels',0,3),(169,45,'A majority vote of its k closest training examples',1,0),(170,45,'Choosing randomly',0,1),(171,45,'Using only the first example',0,2),(172,45,'Sorting the features',0,3),(173,46,'Actual positives correctly identified',1,0),(174,46,'Actual negatives correctly identified',0,1),(175,46,'All predictions that are wrong',0,2),(176,46,'Features used',0,3),(177,47,'So one feature with large units does not dominate the distance',1,0),(178,47,'To delete features',0,1),(179,47,'To add labels',0,2),(180,47,'To make training slower',0,3),(181,48,'Classification',1,0),(182,48,'Regression',1,1),(183,48,'Clustering',0,2),(184,48,'Predicting labels from labelled examples',1,3),(185,49,'k-means',1,0),(186,49,'Hierarchical (agglomerative) clustering',1,1),(187,49,'Logistic regression',0,2),(188,49,'k-nearest neighbours',0,3),(189,50,'Single linkage',1,0),(190,50,'Complete linkage',1,1),(191,50,'Average linkage',1,2),(192,50,'Primary linkage',0,3),(193,51,'Accuracy',1,0),(194,51,'Sensitivity',1,1),(195,51,'Specificity',1,2),(196,51,'Screen resolution',0,3),(197,52,'True',0,0),(198,52,'False',1,1),(199,53,'True',1,0),(200,53,'False',0,1),(201,54,'Breadth-first search',0,0),(202,54,'Depth-first search',1,1),(203,54,'Beam search',0,2),(204,54,'Binary search',0,3),(205,55,'Depth-first search',0,0),(206,55,'Breadth-first search',1,1),(207,55,'Hill climbing',0,2),(208,55,'Minimax',0,3),(209,56,'A random node',0,0),(210,56,'The neighbour that looks closest to the goal',1,1),(211,56,'The deepest node',0,2),(212,56,'The start node',0,3),(213,57,'Keeping only the best w paths at each level',1,0),(214,57,'Searching every node',0,1),(215,57,'Using no heuristic',0,2),(216,57,'Going backwards',0,3),(217,58,'Play randomly',0,0),(218,58,'Play the move that is worst for you',1,1),(219,58,'Always pass',0,2),(220,58,'Copy your moves',0,3),(221,59,'Changes the minimax result',0,0),(222,59,'Skips branches that cannot affect the minimax result',1,1),(223,59,'Searches more nodes than minimax',0,2),(224,59,'Only works for one player',0,3),(225,60,'Progressive (iterative) deepening',1,0),(226,60,'Hill climbing',0,1),(227,60,'Back-propagation',0,2),(228,60,'Clustering',0,3),(229,61,'Produce candidate solutions and check each one',1,0),(230,61,'Write tests before code',0,1),(231,61,'Generate random numbers',0,2),(232,61,'Compile then run',0,3),(233,62,'Depth-first',1,0),(234,62,'Breadth-first',1,1),(235,62,'Hill climbing',1,2),(236,62,'Bubble sort',0,3),(237,63,'Getting stuck on a local maximum',1,0),(238,63,'Plateaus (flat areas)',1,1),(239,63,'Ridges',1,2),(240,63,'Always finding the global best',0,3),(241,64,'It gives the same answer as plain minimax',1,0),(242,64,'It can reduce the number of nodes evaluated',1,1),(243,64,'Good move ordering makes it prune more',1,2),(244,64,'It requires no static evaluation',0,3),(245,65,'Game-playing programs',1,0),(246,65,'Route planning',1,1),(247,65,'Speech recognition',1,2),(248,65,'A plain text editor',0,3),(249,66,'True',0,0),(250,66,'False',1,1),(251,67,'True',1,0),(252,67,'False',0,1),(253,68,'True',1,0),(254,68,'False',0,1),(255,69,'32,767',0,0),(256,69,'2,147,483,647',1,1),(257,69,'9,223,372,036,854,775,807',0,2),(258,69,'There is no limit',0,3),(259,70,'8',0,0),(260,70,'16',0,1),(261,70,'32',1,2),(262,70,'64',0,3),(263,71,'An exception is thrown',0,0),(264,71,'It becomes a long automatically',0,1),(265,71,'It wraps around to −2,147,483,648',1,2),(266,71,'It stays at the maximum',0,3),(267,72,'An int from 0 to 9',0,0),(268,72,'A double from 0.0 (inclusive) up to 1.0 (exclusive)',1,1),(269,72,'A double from 0.0 to 100.0',0,2),(270,72,'A boolean',0,3),(271,73,'(int)(Math.random() * 6)',0,0),(272,73,'(int)(Math.random() * 6) + 1',1,1),(273,73,'(int)(Math.random() * 7)',0,2),(274,73,'Math.random(6)',0,3),(275,74,'1 to 6',0,0),(276,74,'0 to 6',0,1),(277,74,'0 to 5',1,2),(278,74,'1 to 5',0,3),(279,75,'create',0,0),(280,75,'new',1,1),(281,75,'make',0,2),(282,75,'object',0,3),(283,76,'Has the same name as the class and no return type',1,0),(284,76,'Must return void',0,1),(285,76,'Can have any name',0,2),(286,76,'Is called with the keyword build',0,3),(287,77,'implements',0,0),(288,77,'inherits',0,1),(289,77,'extends',1,2),(290,77,'super',0,3),(291,78,'this(...)',0,0),(292,78,'super(...)',1,1),(293,78,'parent(...)',0,2),(294,78,'base(...)',0,3),(295,79,'To make the program faster',0,0),(296,79,'Encapsulation: other classes must use methods to access them',1,1),(297,79,'Because Java requires it',0,2),(298,79,'So they cannot be printed',0,3),(299,80,'Delete the object',0,0),(300,80,'Return a readable String version of the object',1,1),(301,80,'Convert numbers to text',0,2),(302,80,'Compare two objects',0,3),(303,81,'a == b',0,0),(304,81,'a.equals(b)',1,1),(305,81,'a = b',0,2),(306,81,'compare(a, b)',0,3),(307,82,'Machine code for one CPU only',0,0),(308,82,'Bytecode that runs on the Java Virtual Machine',1,1),(309,82,'Python code',0,2),(310,82,'HTML',0,3),(311,83,'0',1,0),(312,83,'1',0,1),(313,83,'-1',0,2),(314,83,'It depends on the array',0,3),(315,84,'int',1,0),(316,84,'double',1,1),(317,84,'boolean',1,2),(318,84,'String',0,3),(319,85,'Encapsulation',1,0),(320,85,'Inheritance',1,1),(321,85,'Polymorphism',1,2),(322,85,'Compilation',0,3),(323,86,'A class can implement more than one interface',1,0),(324,86,'An interface lists methods an implementing class must provide',1,1),(325,86,'You cannot create an interface object with new',1,2),(326,86,'A class can extend several classes at once',0,3),(327,87,'Setting breakpoints',1,0),(328,87,'Stepping line by line',1,1),(329,87,'Inspecting variable values',1,2),(330,87,'Automatically fixing bugs',0,3),(331,88,'It grows automatically as you add items',1,0),(332,88,'It is in the java.util package',1,1),(333,88,'Its size is fixed when created',0,2),(334,88,'You access items with get(index)',1,3),(335,89,'True',0,0),(336,89,'False',1,1),(337,90,'True',0,0),(338,90,'False',1,1),(339,91,'3',0,0),(340,91,'1',1,1),(341,91,'3.33',0,2),(342,91,'0',0,3),(343,92,'str(\"42\")',0,0),(344,92,'int(\"42\")',1,1),(345,92,'float(42)',0,2),(346,92,'num(\"42\")',0,3),(347,93,'\"H\"',0,0),(348,93,'\"o\"',1,1),(349,93,'Error',0,2),(350,93,'\"l\"',0,3),(351,94,'They can hold mixed types',1,0),(352,94,'They are ordered',1,1),(353,94,'They are immutable',0,2),(354,94,'They support .append()',1,3),(355,95,'True',0,0),(356,95,'False',1,1),(357,96,'//',0,0),(358,96,'#',1,1),(359,96,'/*',0,2),(360,96,'--',0,3),(361,97,'INSERT',0,0),(362,97,'SELECT',1,1),(363,97,'UPDATE',0,2),(364,97,'DROP',0,3),(365,98,'ORDER BY',0,0),(366,98,'WHERE',1,1),(367,98,'GROUP BY',0,2),(368,98,'FROM',0,3),(369,99,'INSERT',1,0),(370,99,'UPDATE',1,1),(371,99,'DELETE',1,2),(372,99,'SELECT',0,3),(373,100,'The left table',0,0),(374,100,'The right table',1,1),(375,100,'Neither',0,2),(376,100,'Both, always',0,3),(377,101,'Highly connected data such as social networks',1,0),(378,101,'Storing images only',0,1),(379,101,'Spreadsheets',0,2),(380,101,'Compiling code',0,3),(381,102,'True',1,0),(382,102,'False',0,1),(383,103,'Predicting tomorrow\'s temperature',0,0),(384,103,'Deciding if an email is spam',1,1),(385,103,'Grouping songs by similarity',0,2),(386,103,'Sorting a list',0,3),(387,104,'A random point',0,0),(388,104,'The mean of the points assigned to it',1,1),(389,104,'The origin',0,2),(390,104,'The farthest point',0,3),(391,105,'Actual negatives correctly identified',1,0),(392,105,'Actual positives correctly identified',0,1),(393,105,'Features used',0,2),(394,105,'Clusters found',0,3),(395,106,'More training data',1,0),(396,106,'A simpler model',1,1),(397,106,'Evaluating on held-out test data',1,2),(398,106,'Memorising the training set',0,3),(399,107,'True',1,0),(400,107,'False',0,1),(401,108,'5',1,0),(402,108,'7',0,1),(403,108,'25',0,2),(404,108,'3',0,3),(405,109,'Depth-first',0,0),(406,109,'Breadth-first',1,1),(407,109,'Hill climbing',0,2),(408,109,'Minimax',0,3),(409,110,'Depth-first',1,0),(410,110,'Breadth-first',0,1),(411,110,'Beam',0,2),(412,110,'A*',0,3),(413,111,'Lowest value',0,0),(414,111,'Highest value',1,1),(415,111,'Random value',0,2),(416,111,'First value',0,3),(417,112,'Breadth-first',1,0),(418,112,'Depth-first',1,1),(419,112,'Hill climbing',0,2),(420,112,'British Museum (exhaustive) search',1,3),(421,113,'A guaranteed exact answer',0,0),(422,113,'A rule of thumb estimating how close a state is to the goal',1,1),(423,113,'A type of database',0,2),(424,113,'A sorting algorithm',0,3),(425,114,'True',0,0),(426,114,'False',1,1),(427,115,'public void start()',0,0),(428,115,'public static void main(String[] args)',1,1),(429,115,'static run()',0,2),(430,115,'void init()',0,3),(431,116,'3.5',0,0),(432,116,'3',1,1),(433,116,'4',0,2),(434,116,'3.0',0,3),(435,117,'static',0,0),(436,117,'final',1,1),(437,117,'const',0,2),(438,117,'private',0,3),(439,118,'int[] a = new int[5];',1,0),(440,118,'int a[] = new int[5];',1,1),(441,118,'int a = new int[5];',0,2),(442,118,'int[] a = {0,0,0,0,0};',1,3),(443,119,'True',1,0),(444,119,'False',0,1),(445,120,'java.lang',0,0),(446,120,'java.util',1,1),(447,120,'java.io',0,2),(448,120,'java.net',0,3);
/*!40000 ALTER TABLE `question_options` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `questions`
--

DROP TABLE IF EXISTS `questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `questions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `course_id` int(10) unsigned NOT NULL,
  `topic` varchar(120) NOT NULL DEFAULT '',
  `difficulty` enum('easy','medium','hard') NOT NULL DEFAULT 'medium',
  `type` enum('mcq','multi','tf') NOT NULL DEFAULT 'mcq',
  `question_text` text NOT NULL,
  `marks` int(10) unsigned NOT NULL DEFAULT 1,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `explanation` text DEFAULT NULL,
  `pool` enum('exam','practice') NOT NULL DEFAULT 'exam',
  PRIMARY KEY (`id`),
  KEY `course_id` (`course_id`),
  CONSTRAINT `questions_ibfk_1` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=122 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `questions`
--

LOCK TABLES `questions` WRITE;
/*!40000 ALTER TABLE `questions` DISABLE KEYS */;
INSERT INTO `questions` VALUES (1,1,'Data types','medium','mcq','What does print(type(3.0)) display?',1,'active','3.0 has a decimal point, so Python stores it as a float.','exam'),(2,1,'Bindings','medium','mcq','After x = 5 and then x = x + 2, what is the value of x?',1,'active','The right side is evaluated first (5 + 2 = 7), then the name x is re-bound to 7.','exam'),(3,1,'Strings','medium','mcq','What is \"ab\" * 3 in Python?',1,'active','Multiplying a string by an integer repeats it: \"ab\" three times is \"ababab\".','exam'),(4,1,'Strings','medium','mcq','If s = \"python\", what is s[1]?',1,'active','Indexing starts at 0, so s[0] is \"p\" and s[1] is \"y\".','exam'),(5,1,'Strings','medium','mcq','What is len(\"MIT 6.0001\")?',1,'active','Count every character, including the space and the dot: M,I,T, ,6,.,0,0,0,1 = 10.','exam'),(6,1,'Branching','medium','mcq','Which keyword checks another condition after an if?',1,'active','Python uses elif (short for \"else if\").','exam'),(7,1,'Loops','medium','mcq','How many times does for i in range(3): print(i) print?',1,'active','range(3) yields 0, 1, 2, which is three values, so print runs three times.','exam'),(8,1,'Loops','medium','mcq','What does range(1, 10, 3) produce?',1,'active','Start at 1, step by 3, stop before 10: 1, 4, 7.','exam'),(9,1,'Loops','medium','mcq','Which loop is best when you do not know the number of repetitions in advance?',1,'active','A while loop keeps going until its condition becomes False, so it suits an unknown number of repetitions.','exam'),(10,1,'Functions','medium','mcq','A function with no return statement returns:',1,'active','Every Python function returns something. Without return, it returns None.','exam'),(11,1,'Tuples','medium','mcq','Which of these creates a tuple?',1,'active','Parentheses with commas make a tuple. [] is a list and {} is a set or dict.','exam'),(12,1,'Aliasing','medium','mcq','After L = [1, 2, 3]; M = L; M.append(4), what is L?',1,'active','M = L makes both names point to the SAME list (aliasing), so appending through M also changes L.','exam'),(13,1,'Aliasing','medium','mcq','Which creates an independent copy (clone) of list L?',1,'active','Slicing the whole list, L[:], builds a new list with the same elements.','exam'),(14,1,'Classes','medium','mcq','The first parameter of a method inside a class is conventionally named:',1,'active','By convention it is called self, and it refers to the object the method is called on.','exam'),(15,1,'Data types','hard','multi','Which of these are MUTABLE in Python? (select all that apply)',1,'active','Lists and dicts can be changed in place. Tuples and strings are immutable.','exam'),(16,1,'Bindings','hard','multi','Which are valid Python variable names? (select all that apply)',1,'active','Names may contain letters, digits and _, but cannot start with a digit or be a keyword like for.','exam'),(17,1,'Loops','hard','multi','Which of these are Python loop keywords/statements? (select all that apply)',1,'active','Python has only for and while loops. repeat and loop are not keywords.','exam'),(18,1,'Strings','hard','multi','Which operations work on BOTH strings and lists? (select all that apply)',1,'active','Both are sequences, so indexing, slicing and len() work. .append() exists only for lists.','exam'),(19,1,'Tuples','hard','multi','Which statements about tuples are true? (select all that apply)',1,'active','Tuples are immutable sequences: you can index and unpack them, but not append to them.','exam'),(20,1,'Branching','hard','multi','Which values are treated as False in an if condition? (select all that apply)',1,'active','0, empty strings and empty lists are falsy. \"False\" is a non-empty string, so it is truthy.','exam'),(21,1,'Branching','medium','tf','Python uses indentation to mark which statements belong to a block.',1,'active','True. Python uses indentation instead of braces to group statements.','exam'),(22,1,'Strings','medium','tf','A string can be changed in place, e.g. s[0] = \"J\".',1,'active','False. Strings are immutable; you must build a new string instead.','exam'),(23,2,'Keys','medium','mcq','A foreign key in a child table refers to which key of the parent table?',1,'active','A foreign key points to the parent\'s primary key (or another unique key), linking the two tables.','exam'),(24,2,'Keys','medium','mcq','What does a foreign key constraint enforce?',1,'active','Referential integrity: every child value must exist in the parent table.','exam'),(25,2,'Keys','medium','mcq','Inserting a child row whose foreign key value does not exist in the parent table will:',1,'active','The database rejects it with a constraint violation, so no orphan rows are created.','exam'),(26,2,'Keys','medium','mcq','ON DELETE CASCADE means that deleting a parent row will:',1,'active','CASCADE automatically deletes the dependent child rows too.','exam'),(27,2,'Joins','medium','mcq','Which join returns only rows that have matching values in both tables?',1,'active','An INNER JOIN keeps only the rows where the join condition matches in both tables.','exam'),(28,2,'Joins','medium','mcq','A LEFT OUTER JOIN returns:',1,'active','Every left-table row appears; right-side columns are NULL where there is no match.','exam'),(29,2,'Joins','medium','mcq','A table with 4 rows CROSS JOINed with a table of 5 rows gives how many rows?',1,'active','A cross join is a Cartesian product: 4 × 5 = 20 rows.','exam'),(30,2,'Joins','medium','mcq','Joining a table with itself (e.g. employee and manager in one table) is called a:',1,'active','A self join uses two aliases of the same table.','exam'),(31,2,'NoSQL','medium','mcq','Which is a document-oriented NoSQL database?',1,'active','MongoDB stores JSON-like documents. The others are relational SQL databases.','exam'),(32,2,'NoSQL','medium','mcq','NoSQL databases are typically designed to scale:',1,'active','They usually scale out horizontally by adding more servers.','exam'),(33,2,'NoSQL','hard','multi','Which are main families of NoSQL databases? (select all that apply)',1,'active','The main families are key-value, document, column-family and graph. Spreadsheets are not a database type.','exam'),(34,2,'Joins','hard','multi','Which are types of OUTER join? (select all that apply)',1,'active','LEFT, RIGHT and FULL are outer joins. INNER is not.','exam'),(35,2,'Keys','hard','multi','Which statements about a PRIMARY KEY are true? (select all that apply)',1,'active','A primary key is unique, never NULL, and identifies each row. A table has only ONE primary key, although it can span several columns.','exam'),(36,2,'NoSQL','hard','multi','Which are commonly cited advantages of NoSQL? (select all that apply)',1,'active','NoSQL databases offer flexible schemas, horizontal scaling and big-data handling. A mandatory fixed schema is a relational trait.','exam'),(37,2,'Keys','medium','tf','A foreign key column may contain duplicate values.',1,'active','True. Many child rows can reference the same parent (one-to-many).','exam'),(38,2,'Basics','medium','tf','SQL stands for Structured Query Language.',1,'active','True.','exam'),(39,3,'Features','medium','mcq','In machine learning, an example is usually represented as a:',1,'active','Each example becomes a feature vector: a list of numeric features.','exam'),(40,3,'Basics','medium','mcq','Learning from data where each example has a known label is called:',1,'active','Supervised learning learns a mapping from features to known labels.','exam'),(41,3,'Clustering','medium','mcq','Finding natural groups in unlabelled data is called:',1,'active','Clustering is unsupervised: it groups similar examples without labels.','exam'),(42,3,'Distance','medium','mcq','The Euclidean distance between points (0,0) and (3,4) is:',1,'active','√(3² + 4²) = √25 = 5.','exam'),(43,3,'Distance','medium','mcq','The Manhattan distance between (0,0) and (3,4) is:',1,'active','|3| + |4| = 7, like walking city blocks.','exam'),(44,3,'Clustering','medium','mcq','In k-means clustering, k is:',1,'active','k is the number of clusters (centroids) you ask the algorithm to find.','exam'),(45,3,'Classification','medium','mcq','k-nearest neighbours classifies a new point by:',1,'active','kNN looks at the k closest labelled examples and takes a majority vote.','exam'),(46,3,'Evaluation','medium','mcq','Sensitivity (recall) measures the fraction of:',1,'active','Sensitivity = true positives / all actual positives.','exam'),(47,3,'Features','medium','mcq','Why scale features before measuring distance?',1,'active','Without scaling, a feature measured in large units (e.g. salary) would swamp the others in the distance.','exam'),(48,3,'Basics','hard','multi','Which are supervised learning tasks? (select all that apply)',1,'active','Classification and regression predict known labels. Clustering is unsupervised.','exam'),(49,3,'Clustering','hard','multi','Which are clustering algorithms? (select all that apply)',1,'active','k-means and hierarchical clustering group data. Logistic regression and kNN are classifiers.','exam'),(50,3,'Clustering','hard','multi','Which are linkage metrics in hierarchical clustering? (select all that apply)',1,'active','Single, complete and average linkage define the distance between clusters. \"Primary linkage\" doesn\'t exist.','exam'),(51,3,'Evaluation','hard','multi','Which are measures used to evaluate a classifier? (select all that apply)',1,'active','Accuracy, sensitivity and specificity are all classifier metrics.','exam'),(52,3,'Clustering','medium','tf','k-means always finds the globally best clustering regardless of starting centroids.',1,'active','False. k-means can get stuck in a local optimum, so it is often run several times.','exam'),(53,3,'Evaluation','medium','tf','Accuracy alone can be misleading when classes are very imbalanced.',1,'active','True. If 99% are negative, always guessing \"negative\" scores 99% but finds no positives.','exam'),(54,4,'Search','medium','mcq','Which search strategy explores as deep as possible along one path before backtracking?',1,'active','Depth-first search follows one branch to the end, then backtracks.','exam'),(55,4,'Search','medium','mcq','Which search explores all nodes at the current depth before going deeper?',1,'active','Breadth-first search expands level by level.','exam'),(56,4,'Search','medium','mcq','Hill climbing always moves to:',1,'active','It greedily picks the neighbour with the best heuristic value.','exam'),(57,4,'Search','medium','mcq','Beam search limits the search by:',1,'active','Beam search keeps only the best w partial paths at each level.','exam'),(58,4,'Games','medium','mcq','In a game tree, minimax assumes the opponent will:',1,'active','Minimax assumes a perfect opponent who minimises your score.','exam'),(59,4,'Games','medium','mcq','Alpha-beta pruning:',1,'active','It cuts off branches that cannot change the final decision. The result is identical to minimax.','exam'),(60,4,'Games','medium','mcq','Searching to depth 1, then 2, then 3, so a move is always ready, is called:',1,'active','Progressive (iterative) deepening always has the best move found so far ready.','exam'),(61,4,'Introduction','medium','mcq','\"Generate and test\" means:',1,'active','Generate candidate solutions, then test each one against the goal.','exam'),(62,4,'Search','hard','multi','Which are search methods covered in this course? (select all that apply)',1,'active','Depth-first, breadth-first and hill climbing are search methods. Bubble sort is a sorting algorithm.','exam'),(63,4,'Search','hard','multi','Which are known problems of hill climbing? (select all that apply)',1,'active','Hill climbing can stall on local maxima, plateaus and ridges, so it does NOT always find the global best.','exam'),(64,4,'Games','hard','multi','Which statements about alpha-beta are true? (select all that apply)',1,'active','Alpha-beta gives the same answer as minimax with fewer nodes, and good ordering prunes more. It still needs static evaluation at the leaves.','exam'),(65,4,'Introduction','hard','multi','Which are examples of AI applications? (select all that apply)',1,'active','Games, route planning and speech recognition use AI techniques. A plain text editor does not.','exam'),(66,4,'Search','medium','tf','Depth-first search is guaranteed to find the shortest path.',1,'active','False. DFS returns the first path it reaches, which may be long.','exam'),(67,4,'Search','medium','tf','Breadth-first search finds a path with the fewest steps (when one exists).',1,'active','True. Because it explores level by level, the first path found has the fewest edges.','exam'),(68,4,'Games','medium','tf','IBM Deep Blue, which beat Kasparov at chess, used minimax-style game-tree search.',1,'active','True. Deep Blue (1997) used massive alpha-beta minimax search.','exam'),(69,5,'Primitive types','medium','mcq','What is the largest value an int can hold in Java?',1,'active','An int is 32-bit signed, so its maximum is 2³¹ − 1 = 2,147,483,647.','exam'),(70,5,'Primitive types','medium','mcq','How many bits does a Java int use?',1,'active','Java\'s int is always 32 bits on every platform. long is 64.','exam'),(71,5,'Primitive types','medium','mcq','What happens when you add 1 to Integer.MAX_VALUE?',1,'active','Integer arithmetic overflows silently and wraps around to the minimum value.','exam'),(72,5,'Random numbers','medium','mcq','Math.random() returns:',1,'active','Math.random() gives a double in the range [0.0, 1.0).','exam'),(73,5,'Random numbers','medium','mcq','Which expression gives a random die roll from 1 to 6?',1,'active','Math.random()*6 gives 0.0–5.99…, casting gives 0–5, and +1 shifts it to 1–6.','exam'),(74,5,'Random numbers','medium','mcq','With Random r = new Random(); what range can r.nextInt(6) return?',1,'active','nextInt(n) returns 0 (inclusive) up to n (exclusive): 0 to 5.','exam'),(75,5,'Classes','medium','mcq','Which keyword creates a new object?',1,'active','new allocates the object and calls its constructor, e.g. new Card(...).','exam'),(76,5,'Classes','medium','mcq','A constructor in Java:',1,'active','Constructors share the class name and have no return type, not even void.','exam'),(77,5,'Inheritance','medium','mcq','Which keyword makes a class a subclass of another?',1,'active','class Dog extends Animal { … } declares inheritance.','exam'),(78,5,'Inheritance','medium','mcq','Inside a subclass constructor, how do you call the superclass constructor?',1,'active','super(...) must be the first statement of the subclass constructor.','exam'),(79,5,'Classes','medium','mcq','Why are fields usually declared private?',1,'active','private hides the data; getters and setters control how it is read or changed.','exam'),(80,5,'Classes','medium','mcq','The purpose of overriding toString() is to:',1,'active','System.out.println(obj) calls toString(), so overriding it prints something meaningful.','exam'),(81,5,'Strings','medium','mcq','How should you compare the CONTENTS of two Strings a and b?',1,'active','== compares references (same object?). .equals() compares the characters.','exam'),(82,5,'Basics','medium','mcq','Java source code is compiled into:',1,'active','javac produces .class bytecode, which any JVM can run: \"write once, run anywhere\".','exam'),(83,5,'Arrays','medium','mcq','What is the index of the first element of a Java array?',1,'active','Java arrays are zero-indexed.','exam'),(84,5,'Primitive types','hard','multi','Which of these are PRIMITIVE types in Java? (select all that apply)',1,'active','int, double and boolean are primitives. String is a class (an object type).','exam'),(85,5,'Classes','hard','multi','Which are core principles of object-oriented programming? (select all that apply)',1,'active','Encapsulation, inheritance and polymorphism (plus abstraction) are OOP principles. Compilation is not.','exam'),(86,5,'Inheritance','hard','multi','Which statements about Java interfaces are true? (select all that apply)',1,'active','A class may implement many interfaces but can extend only ONE class.','exam'),(87,5,'Tools','hard','multi','Which are features of a debugger? (select all that apply)',1,'active','A debugger helps you find bugs by pausing and inspecting the program. It never fixes them for you.','exam'),(88,5,'Arrays','hard','multi','Which statements about ArrayList are true? (select all that apply)',1,'active','ArrayList is resizable, lives in java.util and uses get(i). Plain arrays have fixed size.','exam'),(89,5,'Inheritance','medium','tf','Java supports multiple inheritance of classes (one class extending two classes).',1,'active','False. Java allows single class inheritance. Interfaces provide the flexibility instead.','exam'),(90,5,'Strings','medium','tf','String is a primitive type in Java.',1,'active','False. String is a class in java.lang.','exam'),(91,1,'Operators','medium','mcq','What is printed by print(10 % 3)?',1,'active','% is the remainder operator: 10 = 3·3 + 1.','practice'),(92,1,'Data types','medium','mcq','Which converts the string \"42\" into the integer 42?',1,'active','int() parses a string into an integer.','practice'),(93,1,'Strings','medium','mcq','What does \"Hello\"[-1] return?',1,'active','Negative indices count from the end: -1 is the last character.','practice'),(94,1,'Lists','hard','multi','Which statements about lists are true? (select all that apply)',1,'active','Lists are ordered, mutable and can mix types. Only the \"immutable\" statement is false.','practice'),(95,1,'Branching','medium','tf','What is the value of bool([])?',1,'active','An empty list is falsy.','practice'),(96,1,'Basics','medium','mcq','How do you start a single-line comment in Python?',1,'active','Python comments start with #.','practice'),(97,2,'SQL','medium','mcq','Which SQL command reads data from a table?',1,'active','SELECT queries data; the others modify data or structure.','practice'),(98,2,'SQL','medium','mcq','Which clause filters rows in a SELECT?',1,'active','WHERE keeps only rows that match a condition.','practice'),(99,2,'SQL','hard','multi','Which SQL commands change data? (select all that apply)',1,'active','INSERT, UPDATE and DELETE are DML write commands. SELECT only reads.','practice'),(100,2,'Joins','medium','mcq','A RIGHT OUTER JOIN keeps all rows from:',1,'active','It\'s the mirror of LEFT JOIN: every right-table row is kept.','practice'),(101,2,'NoSQL','medium','mcq','Graph databases like Neo4j are best for:',1,'active','Graph databases store nodes and relationships, which suits connected data.','practice'),(102,2,'Keys','medium','tf','A table can have only one primary key.',1,'active','True, although that one key may span several columns (a composite key).','practice'),(103,3,'Basics','medium','mcq','Which is an example of classification?',1,'active','Spam / not spam is a discrete label, so it is classification.','practice'),(104,3,'Clustering','medium','mcq','In k-means, each iteration moves every centroid to:',1,'active','Assign points to the nearest centroid, then move each centroid to its cluster\'s mean.','practice'),(105,3,'Evaluation','medium','mcq','Specificity measures the fraction of:',1,'active','Specificity = true negatives / all actual negatives.','practice'),(106,3,'Basics','hard','multi','Which help reduce overfitting? (select all that apply)',1,'active','More data, simpler models and honest test sets fight overfitting.','practice'),(107,3,'Classification','medium','tf','Choosing k = 1 in kNN makes the classifier very sensitive to noisy points.',1,'active','True. With k=1 a single mislabelled neighbour decides the answer.','practice'),(108,3,'Distance','medium','mcq','Distance between (1,1) and (4,5) using Euclidean distance:',1,'active','√(3² + 4²) = 5.','practice'),(109,4,'Search','medium','mcq','Which search uses a queue (first in, first out)?',1,'active','BFS expands the oldest node first, which is a FIFO queue.','practice'),(110,4,'Search','medium','mcq','Which search typically uses a stack (last in, first out)?',1,'active','DFS expands the newest node first, which is a LIFO stack.','practice'),(111,4,'Games','medium','mcq','In minimax, the MAX player chooses the move with the:',1,'active','MAX maximises and MIN minimises the evaluation.','practice'),(112,4,'Search','hard','multi','Which are uninformed (blind) search methods? (select all that apply)',1,'active','Hill climbing uses a heuristic, so it is informed. The others are blind.','practice'),(113,4,'Search','medium','mcq','A heuristic is:',1,'active','Heuristics guide informed search such as hill climbing and A*.','practice'),(114,4,'Games','medium','tf','Alpha-beta pruning can change which move minimax picks.',1,'active','False. It only skips work; the chosen move is the same.','practice'),(115,5,'Basics','medium','mcq','Which method is the entry point of a Java application?',1,'active','The JVM starts execution at public static void main(String[] args).','practice'),(116,5,'Primitive types','medium','mcq','What does System.out.println(7 / 2) print?',1,'active','Dividing two ints performs integer division, which truncates to 3.','practice'),(117,5,'Basics','medium','mcq','Which keyword prevents a variable from being reassigned?',1,'active','final makes a variable a constant after its first assignment.','practice'),(118,5,'Arrays','hard','multi','Which are valid ways to declare an int array of size 5? (select all that apply)',1,'active','int a = new int[5] is wrong because a must be declared as an array type.','practice'),(119,5,'Inheritance','medium','tf','A subclass inherits the public methods of its superclass.',1,'active','True. That\'s the point of inheritance: reuse without rewriting.','practice'),(120,5,'Arrays','medium','mcq','Which package contains ArrayList?',1,'active','import java.util.ArrayList;','practice');
/*!40000 ALTER TABLE `questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `k` varchar(60) NOT NULL,
  `v` text NOT NULL,
  PRIMARY KEY (`k`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('certificate_design','heritage');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','student') NOT NULL DEFAULT 'student',
  `status` enum('active','blocked') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `bio` varchar(300) NOT NULL DEFAULT '',
  `public_profile` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Site Administrator','admin@admin.com','$2y$10$TXmaErnbM90gDQu7Oqf7Ze6n.XqE2NcBBlopzeHfkJ8XWlq5Njx6K','admin','active','2026-11-15 20:02:56','',1),(6,'Gurpreet Kaur','student@example.com','$2y$10$1EDwoJPuKatnmPk5YMeowebtIQ48m7f/K0JKVk2AcGyU2pa4VU9iu','student','active','2026-11-15 20:59:15','',1);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `watch_coverage_ranges`
--

DROP TABLE IF EXISTS `watch_coverage_ranges`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `watch_coverage_ranges` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `student_id` int(10) unsigned NOT NULL,
  `lesson_id` int(10) unsigned NOT NULL,
  `content_version` int(10) unsigned NOT NULL,
  `start_second` decimal(10,2) NOT NULL,
  `end_second` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`,`lesson_id`,`content_version`),
  KEY `lesson_id` (`lesson_id`),
  CONSTRAINT `watch_coverage_ranges_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `watch_coverage_ranges_ibfk_2` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=590 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `watch_coverage_ranges`
--

LOCK TABLES `watch_coverage_ranges` WRITE;
/*!40000 ALTER TABLE `watch_coverage_ranges` DISABLE KEYS */;
INSERT INTO `watch_coverage_ranges` VALUES (71,6,17,1,581.67,586.24),(117,6,23,1,2800.64,2804.57),(118,6,1,1,0.00,80.00),(119,6,2,1,0.00,100.00),(121,6,4,1,0.00,65.00),(122,6,5,1,0.00,111.00),(123,6,6,1,0.00,114.00),(124,6,7,1,0.00,154.00),(125,6,8,1,0.00,209.00),(126,6,9,1,0.00,168.00),(127,6,10,1,0.00,114.00),(128,6,11,1,0.00,50.00),(129,6,12,1,0.00,86.00),(384,6,22,1,0.00,1.53),(385,6,22,1,168.96,181.39),(386,6,22,1,509.87,511.68),(387,6,22,1,575.66,585.80),(388,6,22,1,2816.48,2819.83),(406,6,3,1,0.00,53.00),(575,6,14,1,0.00,1.49),(576,6,14,1,6.53,7.49),(577,6,14,1,12.20,12.74),(578,6,14,1,29.99,34.19),(579,6,14,1,35.71,42.54),(580,6,14,1,48.35,48.56),(581,6,14,1,49.65,50.92),(582,6,14,1,51.72,52.19),(583,6,14,1,62.71,62.93),(584,6,14,1,67.51,68.50),(585,6,14,1,79.70,79.90),(586,6,14,1,80.57,81.04),(587,6,14,1,87.36,88.11),(588,6,14,1,90.15,90.36),(589,6,14,1,97.12,98.12);
/*!40000 ALTER TABLE `watch_coverage_ranges` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `watch_sessions`
--

DROP TABLE IF EXISTS `watch_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `watch_sessions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `token` char(32) NOT NULL,
  `student_id` int(10) unsigned NOT NULL,
  `lesson_id` int(10) unsigned NOT NULL,
  `content_version` int(10) unsigned NOT NULL,
  `started_at` double NOT NULL,
  `last_event_at` double NOT NULL,
  `credited_seconds` decimal(10,2) NOT NULL DEFAULT 0.00,
  `anomalies` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `token` (`token`),
  KEY `student_id` (`student_id`),
  KEY `lesson_id` (`lesson_id`),
  CONSTRAINT `watch_sessions_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `watch_sessions_ibfk_2` FOREIGN KEY (`lesson_id`) REFERENCES `lessons` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `watch_sessions`
--

LOCK TABLES `watch_sessions` WRITE;
/*!40000 ALTER TABLE `watch_sessions` DISABLE KEYS */;
INSERT INTO `watch_sessions` VALUES (1,'50ce2182afcf80f6f5c14c30fb1f215b',6,14,1,1794756588.3602,1794756658.2994,6.91,0),(2,'e5316276d0e08e48cfe68462076ab563',6,14,1,1794756667.641,1794759242.0547,0.00,0),(3,'a669e3adec66ccb0a62e57dfac707cee',6,15,1,1794756670.8508,1794756706.0595,0.00,0),(4,'70c31d19f1ed31b2dc3d0d77110b0f17',6,16,1,1794756676.789,1794756683.2983,0.00,0),(5,'ba9de6ae87ef18706cabe6b0ac484295',6,17,1,1794756683.2514,1794756702.7298,4.57,0),(6,'d2d3d493002b9342677a57daccbf2632',6,16,1,1794756702.6883,1794756703.4657,0.00,0),(13,'906d7f16ed75d38af8ad5265f203ca78',6,14,1,1794759241.9546,1794759248.4437,0.00,0),(14,'db275e34d4efb30f6aba9bb3a6a6ac6b',6,22,1,1794759543.7026,1794759563.7732,1.53,0),(15,'648b210f0af846431036abfa324bc054',6,22,1,1794759573.541,1794759586.1787,3.35,1),(16,'dafaf26b885c7859f8e9e2aa7ff283f2',6,23,1,1794759585.8963,1794759596.7455,3.93,0),(17,'d584d5cc6e04bf85d9b01a104db17330',6,24,1,1794759596.6458,1794759599.644,0.00,0),(18,'f04dbfb59832b5165480c9aaf5ee98cf',6,24,1,1794759602.795,1794759635.5592,0.00,0),(21,'facf6733c7624c65484512eca6329523',6,22,1,1794760867.4814,1794760925.8379,12.43,1),(22,'cf5258ef66f74d911a364cae809d21ae',6,22,1,1794760925.6197,1794761570.1649,0.00,0),(24,'45f673c52b6b208d791e564fa5ffd51e',6,22,1,1794761586.8166,1794761593.251,0.00,0),(25,'00c1eeee0d4cf3c8784ffbf7c1f98e4c',6,22,1,1794833252.0253,1794833281.903,4.15,0),(26,'bdb5507564d173ee9d216dcf7f0654be',6,22,1,1794833620.8999,1794833632.2169,4.07,0),(27,'d84b6fc562fbab818430ab50c0639fe5',6,22,1,1794833659.2492,1794833725.0342,1.05,0),(28,'70652f27672cb28ad3b9f791de289838',6,22,1,1794833913.374,1794833923.7686,0.00,0),(29,'62e617b51c80d311fe417dcc60e4bd27',6,22,1,1794834320.2623,1794834413.4415,0.00,0),(30,'44b39b67abd0919630c092e30ff8f52d',6,22,1,1794836940.8764,1794836949.0822,0.00,0),(31,'57077a2d7aaca63cb88204d78f9e9e63',6,14,1,1794837185.0618,1794837207.9825,6.07,0),(32,'d25a1c04f5fcc77d313661de424a00fd',6,22,1,1794837210.2004,1794837220.2683,2.68,0),(33,'0eedfd08d6312ffe53b44738c05deda2',6,22,1,1794976888.7592,1794976944.5987,0.00,0),(34,'b71dc96bae3ff6af86b6fd0318a58c59',6,22,1,1794981113.6881,1794981160.0164,0.00,0),(35,'8bf82d9adfcae0da34bf43b5c5a39ee3',6,22,1,1794981365.3445,1794981509.4796,0.00,0),(36,'0504d7fb018d2bce4385b271b4021db2',6,22,1,1794983224.5879,1794983224.5879,0.00,0),(37,'428fb5b08b60ba64e34a03c0ba100e26',6,3,1,1795356898.7423,1795356935.0736,0.00,0),(38,'f74d569779ea74c7b63d297018c9b3ee',6,3,1,1795356974.7807,1795356988.6235,0.00,0),(39,'4fcdc2e2cb05961a6bdb8c0ed18341d5',6,3,1,1795784414.4692,1795784431.6481,0.00,0),(40,'6afbb8d0959ab690d3f289218de814ef',6,14,1,1795790770.5405,1795790892.2843,6.82,0);
/*!40000 ALTER TABLE `watch_sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `xp_events`
--

DROP TABLE IF EXISTS `xp_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `xp_events` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `kind` varchar(40) NOT NULL,
  `ref` varchar(60) NOT NULL,
  `points` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_xp` (`user_id`,`kind`,`ref`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `xp_events_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=207 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `xp_events`
--

LOCK TABLES `xp_events` WRITE;
/*!40000 ALTER TABLE `xp_events` DISABLE KEYS */;
INSERT INTO `xp_events` VALUES (56,6,'daily','2026-11-15',5,'2026-11-15 21:44:02'),(76,6,'lesson','1:v1',20,'2026-11-14 22:05:00'),(77,6,'lesson','2:v1',20,'2026-11-14 22:11:30'),(78,6,'lesson','3:v1',20,'2026-11-14 22:18:00'),(79,6,'lesson','4:v1',20,'2026-11-14 22:24:30'),(80,6,'lesson','5:v1',20,'2026-11-14 22:31:00'),(81,6,'lesson','6:v1',20,'2026-11-14 22:37:30'),(82,6,'lesson','7:v1',20,'2026-11-14 22:44:00'),(83,6,'lesson','8:v1',20,'2026-11-14 22:50:30'),(84,6,'lesson','9:v1',20,'2026-11-14 22:57:00'),(85,6,'lesson','10:v1',20,'2026-11-14 23:03:30'),(86,6,'lesson','11:v1',20,'2026-11-14 23:10:00'),(87,6,'lesson','12:v1',20,'2026-11-14 23:16:30'),(88,6,'daily','2026-11-14',5,'2026-11-14 21:35:00'),(90,6,'attempt','5',10,'2026-11-15 22:00:14'),(91,6,'pass','1',100,'2026-11-15 22:00:14'),(97,6,'doubt','3',3,'2026-11-15 22:12:05'),(131,6,'daily','2026-11-16',5,'2026-11-16 18:17:40'),(164,6,'daily','2026-11-18',5,'2026-11-18 10:12:24'),(180,6,'daily','2026-11-22',5,'2026-11-22 19:45:35'),(188,6,'daily','2026-11-27',5,'2026-11-27 18:30:31');
/*!40000 ALTER TABLE `xp_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'learnsphere_lms'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-11-30 17:50:19
