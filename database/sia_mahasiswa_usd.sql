/*
SQLyog Community v13.3.1 (64 bit)
MySQL - 10.4.32-MariaDB : Database - sia_mahasiswa_usd
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`sia_mahasiswa_usd` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `sia_mahasiswa_usd`;

/*Table structure for table `bills` */

DROP TABLE IF EXISTS `bills`;

CREATE TABLE `bills` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `description` varchar(150) NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `due_date` date NOT NULL,
  `status` enum('Belum Dibayar','Lunas') NOT NULL DEFAULT 'Belum Dibayar',
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `bills_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `bills` */

insert  into `bills`(`id`,`student_id`,`description`,`amount`,`due_date`,`status`) values 
(1,1,'UKP Semester Gasal 2026/2027',4085000.00,'2026-09-28','Lunas'),
(2,1,'UKT Semester Gasal 2026/2027',2750000.00,'2026-07-30','Lunas'),
(3,1,'Sosial Mahasiswa',40000.00,'2026-07-30','Lunas');

/*Table structure for table `courses` */

DROP TABLE IF EXISTS `courses`;

CREATE TABLE `courses` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(15) NOT NULL,
  `name` varchar(150) NOT NULL,
  `credits` tinyint(4) NOT NULL,
  `lecturer` varchar(120) NOT NULL,
  `day_name` varchar(20) NOT NULL,
  `time_start` time NOT NULL,
  `time_end` time NOT NULL,
  `room` varchar(30) NOT NULL,
  `semester` tinyint(4) NOT NULL DEFAULT 9,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `courses` */

insert  into `courses`(`id`,`code`,`name`,`credits`,`lecturer`,`day_name`,`time_start`,`time_end`,`room`,`semester`) values 
(1,'SDEV202','Pemrograman Perangkat Bergerak',3,'Puspaningtyas Sanjoyo Adi','Senin','10:00:00','12:50:00','LBD C',10),
(2,'INFO118','Proyek Informatika',2,'Prima Rosa','Senin','13:00:00','16:50:00','LBD B',10),
(3,'SDEV207','Desain UI/UX',3,' Iwan Binanto ','Selasa','13:00:00','15:50:00','K. 205',10),
(4,'INTS110','Sistem Rekomendasi',3,'Kartono Pinaryanto','Rabu','07:00:00','09:50:00','K. 206',10),
(5,'MATS32W','Aljabar Linier',2,'Eko Hari Parmadi','Jumat','07:00:00','09:50:00','K. 204',10),
(6,'SNET31W','Internet dan Aplikasinya',3,'Agung','Jumat','10:00:00','12:50:00','Lab. Jar A',10),
(7,'STDL101','Kuliah Kerja Nyata',3,'','Sabtu','18:00:00','20:50:00','-',10);

/*Table structure for table `grades` */

DROP TABLE IF EXISTS `grades`;

CREATE TABLE `grades` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `course_code` varchar(15) NOT NULL,
  `course_name` varchar(150) NOT NULL,
  `credits` tinyint(4) NOT NULL,
  `grade_letter` varchar(2) NOT NULL,
  `grade_point` decimal(3,2) NOT NULL,
  `semester_label` varchar(30) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `grades_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `grades` */

insert  into `grades`(`id`,`student_id`,`course_code`,`course_name`,`credits`,`grade_letter`,`grade_point`,`semester_label`) values 
(1,1,'ALGO101','Algoritma dan Pemrograman',5,'A',4.00,'Semester 1'),
(2,1,'MATH102','Matematika Diskret',3,'B',3.00,'Semester 1'),
(3,1,'CARC102','Sistem Digital',2,'C',2.00,'Semester 1'),
(4,1,'CARC101','Masadepan Informatika',3,'A',4.00,'Semester 1'),
(5,1,'PPKMB001','Pendampingan Mahasiswa Baru 1',0,'',0.00,'Semester 1'),
(6,1,'MATH101','Logika Matematika',2,'B',3.00,'Semester 1'),
(7,1,'BING101','Bahasa Inggris',3,'B',3.00,'Semester 1'),
(8,1,'TEOL101','Pendidikan Agama',2,'B',3.00,'Semester 2'),
(9,1,'KEBN101','Pendidikan Pancasila',2,'A',4.00,'Semester 8'),
(10,1,'ALGO101','Pemrograman Berorientasi Obyek 1',4,'C',2.00,'Semester 2'),
(11,1,'NETW101','Dasar Komputer dan Jaringan',3,'A',4.00,'Semester 2'),
(12,1,'MATH105','Statistika',2,'C',2.00,'Semester 2'),
(13,1,'MATH103','Kalkulus',3,'B',3.00,'Semester 2'),
(14,1,'CARC103','Dasar Komputer dan Sistem Operasi ',3,'B',3.00,'Semester 9'),
(15,1,'PPKMB002','Pendampingan Mahasiswa Baru 2',0,'',0.00,'Semester 2'),
(16,1,'INFO111','Sistem Cerdas',3,'C',2.00,'Semester 3'),
(17,1,'INFO104','Struktur Data Linier',3,'C',2.00,'Semester 3'),
(18,1,'INFO110','Perograman Berorientasi Obyek Lanjut',3,'B+',3.30,'Semester 8'),
(19,1,'INFO112','Internet dan Aplikasinya',3,'C',2.00,'Semester 3'),
(20,1,'RPLN102','Bahasa Query',1,'C',2.00,'Semester 3'),
(21,1,'RPLN101','Konsep dan Desain Basis Data',3,'B',3.00,'Semester 3'),
(22,1,'INFO113','Analisis dan Strategi Algoritma ',3,'C',2.00,'Semester 4'),
(23,1,'RPLN105','Interaksi Manusia dan Komputer',2,'C',2.00,'Semester 4'),
(24,1,'RPLN103','Pemrograman Berbasis Platform',3,'A',4.00,'Semester 9'),
(25,1,'RPLN104','Rekayasa Perangkat Lunak',3,'A-',3.70,'Semester 9'),
(26,1,'INFO114','Komputasi Paralel dan Terdistribusi',2,'D',1.00,'Semester 4'),
(27,1,'INFO109','Struktur Data Non Linier',3,'C',2.00,'Semester 4'),
(28,1,'INFO106','Pemrograman Analisis Data',2,'A',4.00,'Semester 9'),
(29,1,'KEWR101','Kewirausahaan',2,'B+',3.30,'Semester 5'),
(30,1,'INFO115','Pembelajaran Mesin',3,'A-',3.70,'Semester 9'),
(31,1,'INFO116','Manajemen Informasi',3,'A',4.00,'Semester 9'),
(32,1,'INFO117','Kriptografi',3,'A-',3.70,'Semester 8'),
(33,1,'SDEV204','Algoritma Optimasi',3,'C+',2.30,'Semester 6'),
(34,1,'SDEV203','Sistem Pendukung Pengambilan Keputusan',3,'A',4.00,'Semester 8'),
(35,1,'BIND101','Bahasa Indonesia',3,'C+',2.30,'Semester 6'),
(36,1,'ETIK101','Etika Profesi',2,'B+',3.30,'Semester 6'),
(37,1,'FITE102','Teologi Moral',2,'B+',3.30,'Semester 6'),
(38,1,'SDEV201','Administrasi Basis Data',3,'B',3.00,'Semester 8'),
(39,1,'KEBN102','Pendidikan Kewarganegaraan',2,'A-',3.70,'Semester 9'),
(40,1,'INMA109','Analisis Proses Bisnis',3,'A-',4.00,'Semester 9');

/*Table structure for table `help_messages` */

DROP TABLE IF EXISTS `help_messages`;

CREATE TABLE `help_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) NOT NULL,
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `student_id` (`student_id`),
  CONSTRAINT `help_messages_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `help_messages` */

/*Table structure for table `students` */

DROP TABLE IF EXISTS `students`;

CREATE TABLE `students` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nim` varchar(20) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `program` varchar(100) NOT NULL DEFAULT 'Informatika',
  `faculty` varchar(120) NOT NULL DEFAULT 'Fakultas Sains dan Teknologi',
  `email` varchar(150) NOT NULL DEFAULT '215314010@student.usd.ac.id',
  `phone` varchar(30) NOT NULL DEFAULT '0812-3456-7890',
  `address` text NOT NULL,
  `birth_place` varchar(80) NOT NULL DEFAULT 'Yogyakarta',
  `birth_date` date NOT NULL DEFAULT '2003-05-15',
  `entry_year` year(4) NOT NULL DEFAULT 2021,
  `semester` tinyint(4) NOT NULL DEFAULT 9,
  `status` varchar(40) NOT NULL DEFAULT 'Aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `nim` (`nim`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `students` */

insert  into `students`(`id`,`nim`,`password_hash`,`full_name`,`program`,`faculty`,`email`,`phone`,`address`,`birth_place`,`birth_date`,`entry_year`,`semester`,`status`,`created_at`) values 
(1,'215314010','$2y$10$Piv3/vJ8RHorbTobqpc8vuM8OsAmKvsvs.rhViSY2vvzodlnQmzF2','Sirilus Espianto Willy Waskito','Informatika','Fakultas Sains dan Teknologi','willywas45@gmail.com','087847324542','Tambong Wetan Rt. 02 / Rw. 03, Kel. Kalikotes, Kec. kalikotes, Klaten.','Klaten','2003-03-18',2021,10,'Aktif','2026-10-18 12:23:03');

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
