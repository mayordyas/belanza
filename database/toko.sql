/*
SQLyog Community v12.4.0 (64 bit)
MySQL - 10.4.32-MariaDB : Database - toko
*********************************************************************
*/

/*!40101 SET NAMES utf8 */;

/*!40101 SET SQL_MODE=''*/;

/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
CREATE DATABASE /*!32312 IF NOT EXISTS*/`toko` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `toko`;

/*Table structure for table `categories` */

DROP TABLE IF EXISTS `categories`;

CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `categories` */

insert  into `categories`(`id`,`name`,`description`,`created_at`) values 
(1,'Aksesoris','Produk elektronik dan gadget','2025-09-23 13:27:08'),
(2,'Kaos','Pakaian dan aksesoris','2025-09-23 13:27:08'),
(3,'Celana','Peralatan rumah tangga','2025-09-23 13:27:08'),
(4,'Kemeja','Peralatan dan perlengkapan olahraga','2025-09-23 13:27:08'),
(5,'Jaket','Buku dan majalah','2025-09-23 13:27:08');

/*Table structure for table `contact_messages` */

DROP TABLE IF EXISTS `contact_messages`;

CREATE TABLE `contact_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(500) NOT NULL,
  `message` text NOT NULL,
  `status` enum('unread','read','replied') DEFAULT 'unread',
  `admin_reply` text DEFAULT NULL,
  `replied_by` int(11) DEFAULT NULL,
  `replied_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `replied_by` (`replied_by`),
  CONSTRAINT `contact_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `contact_messages_ibfk_2` FOREIGN KEY (`replied_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `contact_messages` */

insert  into `contact_messages`(`id`,`user_id`,`name`,`email`,`subject`,`message`,`status`,`admin_reply`,`replied_by`,`replied_at`,`created_at`) values 
(1,6,'blek','blek@gmail.com','Keluhan Pesanan','bang ini toko offline nya ada ga?','replied','belum ada bang, do\'a in aja segera ada ya',4,'2025-10-20 15:17:44','2025-10-20 15:16:00'),
(6,6,'blek','blek@gmail.com','Keluhan Pesanan','semoga cepet ada store offline nya bang','read',NULL,NULL,NULL,'2025-10-20 15:18:15'),
(8,6,'blek','blek@gmail.com','Pertanyaan Produk','barang nya jelek sekali','replied','oawdadadawd',4,'2025-10-27 13:55:13','2025-10-20 15:19:41');

/*Table structure for table `notifications` */

DROP TABLE IF EXISTS `notifications`;

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_user_notif` (`user_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `notifications` */

insert  into `notifications`(`id`,`user_id`,`title`,`message`,`link`,`is_read`,`created_at`) values 
(1,6,'Status Pesanan Diperbarui','Pesanan #10 kini berstatus Processing','../pages/orders.php',0,'2025-10-20 14:36:24'),
(2,6,'Status Pesanan Diperbarui','Pesanan #10 kini berstatus Processing','../pages/orders.php',0,'2025-10-20 14:36:49'),
(3,6,'Status Pesanan Diperbarui','Pesanan #10 kini berstatus Processing','../pages/orders.php',0,'2025-10-20 14:37:24');

/*Table structure for table `order_items` */

DROP TABLE IF EXISTS `order_items`;

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `size` varchar(10) DEFAULT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_order` (`order_id`),
  KEY `fk_product` (`product_id`),
  CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `order_items` */

insert  into `order_items`(`id`,`order_id`,`product_id`,`size`,`quantity`,`price`,`subtotal`) values 
(1,1,1,NULL,1,3500000.00,3500000.00),
(2,1,3,NULL,1,75000.00,75000.00),
(3,2,3,NULL,2,75000.00,150000.00),
(4,2,4,NULL,1,150000.00,150000.00),
(7,4,2,NULL,1,15000000.00,15000000.00),
(8,7,2,NULL,1,15000000.00,15000000.00),
(9,8,2,NULL,2,15000000.00,30000000.00),
(10,8,1,NULL,1,3500000.00,3500000.00),
(11,8,3,NULL,1,75000.00,75000.00),
(12,9,1,NULL,7,3500000.00,24500000.00),
(13,10,1,NULL,1,3500000.00,3500000.00),
(14,10,4,NULL,1,150000.00,150000.00),
(17,13,1,NULL,1,3500000.00,3500000.00),
(18,13,3,NULL,1,75000.00,75000.00),
(19,14,1,NULL,1,3500000.00,3500000.00),
(20,14,3,NULL,1,75000.00,75000.00),
(21,15,3,NULL,1,75000.00,75000.00),
(22,16,1,NULL,1,3500000.00,3500000.00),
(23,17,3,NULL,1,75000.00,75000.00),
(24,18,3,NULL,2,75000.00,150000.00),
(25,19,7,NULL,1,650000.00,650000.00),
(26,20,7,NULL,1,650000.00,650000.00),
(27,21,3,NULL,1,75000.00,75000.00),
(28,22,3,NULL,1,75000.00,75000.00),
(29,23,19,NULL,1,284050.00,284050.00),
(30,24,20,'M',1,284050.00,284050.00),
(31,25,20,'L',1,284050.00,284050.00),
(32,25,19,'L',1,284050.00,284050.00);

/*Table structure for table `order_status_history` */

DROP TABLE IF EXISTS `order_status_history`;

CREATE TABLE `order_status_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `status` enum('pending','processing','shipped','delivered','cancelled') NOT NULL,
  `note` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_order_history` (`order_id`),
  KEY `fk_user_history` (`created_by`),
  CONSTRAINT `order_status_history_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_status_history_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `order_status_history` */

/*Table structure for table `orders` */

DROP TABLE IF EXISTS `orders`;

CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  `shipping_address` text NOT NULL,
  `payment_method` varchar(50) DEFAULT NULL,
  `payment_status` enum('UNPAID','PAID','EXPIRED') DEFAULT 'UNPAID',
  `qris_ref` varchar(100) DEFAULT NULL,
  `qris_qr` text DEFAULT NULL,
  `qris_expired_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_user` (`user_id`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `orders` */

insert  into `orders`(`id`,`user_id`,`total_amount`,`status`,`shipping_address`,`payment_method`,`payment_status`,`qris_ref`,`qris_qr`,`qris_expired_at`,`paid_at`,`order_date`,`updated_at`) values 
(1,2,3575000.00,'processing','Jl. Merdeka No. 123, Jakarta','Bank Transfer','UNPAID',NULL,NULL,NULL,NULL,'2025-09-23 13:27:08','2025-09-23 13:27:08'),
(2,3,225000.00,'delivered','Jl. Sudirman No. 456, Bandung','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-09-23 13:27:08','2025-09-23 13:27:08'),
(4,5,15015000.00,'processing','Bandung, Bandung, Bali 40393, Bandung, Kalimantan Timur 40393\nCatatan: asd','QRIS','UNPAID',NULL,NULL,NULL,NULL,'2025-09-23 13:37:20','2025-09-23 19:06:36'),
(7,5,15015000.00,'delivered','Bandung, Bandung, Bali 40393, Bandung, Kalimantan Timur 40393, Bandung, Sumatera Barat 40393\nCatatan: awdsd','QRIS','UNPAID','QR00000007250923085347','ORDER:7|AMOUNT:15015000|REF:QR00000007250923085347','2025-09-24 08:53:47',NULL,'2025-09-23 13:53:47','2025-09-23 19:04:33'),
(8,2,33595000.00,'delivered','Jl. Merdeka No. 123, Jakarta, Bandung, Sumatera Barat 40393\nCatatan: kont','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-09-29 17:13:40','2025-09-29 17:15:50'),
(9,2,24520000.00,'shipped','Jl. Merdeka No. 123, Jakarta, Bandung, Sumatera Barat 40393, Bandung, Sumatera Barat 40393\nCatatan: awodikjds','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-09-29 17:17:20','2025-09-29 17:18:39'),
(10,6,3670000.00,'shipped','Bandung, Bandung, Sumatera Barat 40393\nCatatan: awdawd','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-18 01:04:49','2025-10-20 14:55:14'),
(13,6,3595000.00,'pending','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,  ','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-20 15:39:42','2025-10-20 15:39:42'),
(14,6,3595000.00,'pending','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,  ','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-20 15:40:45','2025-10-20 15:40:45'),
(15,6,95000.00,'pending','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-21 21:12:28','2025-10-21 21:12:28'),
(16,6,3520000.00,'pending','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-21 21:17:26','2025-10-21 21:17:26'),
(17,6,95000.00,'pending','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-23 20:28:26','2025-10-23 20:28:26'),
(18,6,170000.00,'pending','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-24 08:00:33','2025-10-24 08:00:33'),
(19,6,670000.00,'cancelled','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-24 08:04:10','2025-10-24 08:05:00'),
(20,6,670000.00,'pending','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-24 08:06:25','2025-10-24 08:06:25'),
(21,6,95000.00,'pending','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-24 08:07:46','2025-10-24 08:07:46'),
(22,6,95000.00,'pending','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-24 08:08:20','2025-10-24 08:08:20'),
(23,6,304050.00,'delivered','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-25 11:10:12','2025-10-25 21:12:10'),
(24,6,304050.00,'cancelled','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-25 20:55:47','2025-10-25 20:57:42'),
(25,6,588100.00,'processing','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,','COD','UNPAID',NULL,NULL,NULL,NULL,'2025-10-27 13:52:29','2025-10-27 13:54:14');

/*Table structure for table `products` */

DROP TABLE IF EXISTS `products`;

CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `category_id` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_category` (`category_id`),
  CONSTRAINT `products_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `products` */

insert  into `products`(`id`,`name`,`description`,`price`,`stock`,`category_id`,`image`,`status`,`created_at`,`updated_at`) values 
(1,'Greenlight Men\'s Webbing Belt Dress to Impress OL-040425','Greenlight Sabuk Pria\r\nCelana kedodoran bisa bikin penampilanmu kurang oke? Saatnya upgrade gaya dengan sabuk dari Greenlight! Bukan hanya untuk menjaga celana tetap pas, sabuk ini juga jadi aksesoris fashion yang bikin outfit kamu makin standout. Terbuat dari material webbing yang kuat dan awet, sabuk ini cocok dipakai setiap hari, baik untuk ke kampus, ngopi santai, sampai jalan-jalan sore. Desainnya yang kekinian dan versatile bikin mudah dipadu padankan dengan berbagai look favoritmu. Tambah sentuhan keren di gaya kamu bareng sabuk dari Greenlight!\r\n\r\nDetail\r\nProduk Original Greenlight \r\nBahan: Webbing\r\nWarna: Hitam\r\n\r\nCatatan\r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan gambar maupun kondisi gadget saat melihat gambar ini.',99000.00,10,1,'uploads/products/product_68fc4824a8c9e.jpeg','active','2025-09-23 13:27:08','2025-10-25 10:46:44'),
(2,'Moutley Trucker Hat Polyester Originals OL-030925','Moutley Trucker Hat\r\nLengkapi outfit stylishmu dengan Topi Originals dari Moutley, aksesoris sempurna untuk membuat tampilanmu semakin on-point! Jaring di bagian belakang memastikan sirkulasi udara yang baik, sehingga kamu tetap merasa sejuk meskipun dipakai di cuaca panas. Memiliki desain modern yang simpel namun berkarakter, memberikan sentuhan kekinian yang akan membuatmu semakin standout di keramaian. Dengan bahan yang ringan dan nyaman, Topi Originals cocok dipadukan dengan berbagai gaya casual sehari-hari. Tampil keren dan tetap nyaman dengan Topi Originals dari Moutley, pilihan tepat untuk melengkapi gaya stylishmu!\r\n\r\nDetail\r\nProduk Original Moutley\r\nTrucker Hat\r\nBahan: Polyester\r\nWarna: Hitam\r\n\r\nUkuran:\r\nLingkar Kepala 56-68 cm\r\nPanjang Visor 7 cm\r\nKedalaman Topi 12 cm\r\n\r\nCatatan:\r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',159200.00,10,1,'uploads/products/product_68fc48a2759a4.jpeg','active','2025-09-23 13:27:08','2025-10-25 10:48:50'),
(3,'3Second Men\'s T-Shirt Short Sleeve Regular Fit Cotton Sporty Mixmax 450325','3Second Kaos Pria\r\nKamu suka dengan gaya sporty yang stylish, chic, dan tetap nyaman? Kaos Mixmax dari 3Second ini bisa jadi teman setiamu dalam setiap kesempatan! Kaos yang terbuat dari bahan katun ini sangat nyaman digunakan seharian karena terasa lembut di kulit, breathable, dan juga dapat menyerap keringat dengan baik. Cocok untuk kamu gunakan saat olahraga ringan, jalan-jalan di akhir pekan, atau sekedar bersantai di rumah. Desainnya yang timeless dan classic, bikin kaos ini mudah dipadu-padankan dan bikin penampilan makin modis. Step up your gaming style with the Mixmax Tee, now!\r\n\r\nDetail \r\nProduk Original 3Second \r\n-- Sporty Look Collection --\r\nRegular Fit\r\nBahan: Katun \r\nWarna: \r\n> Black Beauty (Hitam)\r\n\r\nUkuran\r\nS : Lebar Dada 52 cm, Panjang Badan 71 cm, Panjang Tangan 22 cm\r\nM : Lebar Dada 54 cm, Panjang Badan 73 cm, Panjang Tangan 23 cm\r\nL : Lebar Dada 56 cm, Panjang Badan 75 cm, Panjang Tangan 24 cm\r\nXL : Lebar Dada 58 cm, Panjang Badan 77 cm, Panjang Tangan 25 cm\r\nXXL : Lebar Dada 60 cm, Panjang Badan 79 cm, Panjang Tangan 26 cm\r\n\r\nCatatan \r\nToleransi Ukuran (-+) 1-3 cm \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',169000.00,10,2,'uploads/products/product_68fb8e55b7226.jpeg','active','2025-09-23 13:27:08','2025-10-24 21:42:53'),
(4,'Moutley Men\'s T-Shirt Short Sleeve Oversized Fit Cotton 20s Box OL-090425','Moutley Kaos Pria\r\nKalau kamu harus menampilkan outfit keren yang tetap terasa nyaman sepanjang hari, kaos dari Moutley ini solusi tepatnya! Kaos berbahan katun 20s yang sejuk, lembut, dan nyaman ini siap nemenin berbagai aktivitas harianmu. Cocok untuk dipakai saat nyantai di rumah, hangout bareng temen, sampai pergi ngantor atau kuliah. Mix and match kaos berdesain minimalis yet stylish ini dengan bawahan dan aksesoris andalanmu, outfit kamu jadi makin standout! Dengan fitting oversized yang bikin kamu tampil trendy setiap saat. Get it now and take your style to the next level!\r\n\r\nDetail\r\nProduk Original Moutley\r\nOversized Fit\r\nBahan: Katun 20s\r\nSablon: Plastisol\r\nWarna: Hitam\r\n\r\nUkuran:\r\nS : Lebar Dada 56 cm, Panjang Badan 71 cm, Panjang Tangan 23 cm\r\nM : Lebar Dada 57 cm, Panjang Badan 73 cm, Panjang Tangan 24 cm\r\nL : Lebar Dada 59 cm, Panjang Badan 75 cm, Panjang Tangan 25 cm\r\nXL : Lebar Dada 61 cm, Panjang Badan 77 cm, Panjang Tangan 26 cm\r\n\r\nCatatan \r\nToleransi Ukuran (-+) 1-3 cm \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini\r\n\r\nMoutley @All Rights Reserved',131450.00,10,2,'uploads/products/product_68fb8e6ed78c1.jpeg','active','2025-09-23 13:27:08','2025-10-24 21:43:01'),
(5,'3Second Men\'s T-Shirt Short Sleeve Relaxed Fit Cotton Sporty Mace 200325','3Second Kaos Pria\r\nTunjukkan gaya kecemu dengan Kaos Mace dari 3Second yang nyaman, desainnya minimalis, tapi tetap effortlessly stylish! Terbuat dari bahan berkualitas tinggi, kaos ini memberikan kenyamanan sepanjang hari. Dengan desain logo script yang simple namun menarik, kaos ini menambahkan sentuhan modern pada penampilanmu tanpa usaha yang berlebihan. Gunakan dengan jogger pants untuk gaya sporty yang chic, atau dengan celana jeans untuk tampilan casual yang menarik. Jadikan Kaos Mace sebagai pakaian andalanmu untuk tampilan yang cool dan super nyaman!\r\n\r\nDetail \r\nProduk Original 3Second \r\n-- Sporty Look Collection --\r\nRelaxed Fit\r\nBahan: Katun \r\nWarna: \r\n> Bright White (Putih)\r\n\r\nUkuran\r\nXS : Lebar Dada 55 cm, Panjang Badan 68 cm, Panjang Tangan 21 cm\r\nS : Lebar Dada 57 cm, Panjang Badan 70 cm, Panjang Tangan 22 cm\r\nM : Lebar Dada 59 cm, Panjang Badan 72 cm, Panjang Tangan 23 cm\r\nL : Lebar Dada 61 cm, Panjang Badan 74 cm, Panjang Tangan 24 cm\r\nXL : Lebar Dada 63 cm, Panjang Badan 76 cm, Panjang Tangan 25 cm\r\n\r\nCatatan \r\nToleransi Ukuran (-+) 1-3 cm \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',199000.00,10,2,'uploads/products/product_68fb8ec738853.jpeg','active','2025-09-23 13:27:08','2025-10-24 21:43:07'),
(6,'3Second Men\'s T-Shirt Short Sleeve Regular Fit Cotton Sporty Ferone 120325','3Second Kaos Pria\r\nKalau kamu mencari kaos yang sporty, stylish, dan tetap nyaman dipakai, Kaos Ferone dari 3Second adalah pilihan yang tepat! Dibuat dari bahan katun berkualitas, kaos ini memberikan kenyamanan ekstra, dengan tekstur yang lembut di kulit, breathable, dan mampu menyerap keringat dengan baik. Cocok untuk berbagai aktivitas, mulai dari olahraga ringan, jalan-jalan santai, hingga bersantai di rumah. Desainnya yang timeless dan klasik membuatnya mudah dipadukan dengan berbagai outfit, menciptakan tampilan yang effortlessly stylish. Bawa gaya sporty-mu ke level berikutnya dengan Kaos Ferone ini!\r\n\r\nDetail \r\nProduk Original 3Second \r\n-- Sporty Look Collection --\r\nRegular Fit\r\nBahan: Katun \r\nWarna: \r\n> Dark Sapphire (Biru Tua)\r\n\r\nUkuran\r\nS : Lebar Dada 52 cm, Panjang Badan 71 cm, Panjang Tangan 22 cm\r\nM : Lebar Dada 54 cm, Panjang Badan 73 cm, Panjang Tangan 23 cm\r\nL : Lebar Dada 56 cm, Panjang Badan 75 cm, Panjang Tangan 24 cm\r\nXL : Lebar Dada 58 cm, Panjang Badan 77 cm, Panjang Tangan 25 cm\r\nXXL : Lebar Dada 60 cm, Panjang Badan 79 cm, Panjang Tangan 26 cm\r\n\r\nCatatan \r\nToleransi Ukuran (-+) 1-3 cm \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',175500.00,10,2,'uploads/products/product_68fb8eb82e84f.jpeg','active','2025-09-23 13:27:08','2025-10-24 21:43:14'),
(7,'3Second Men\'s Baseball Cap Logo Wasley HP-050725','3Second Topi Pria - Baseball Cap\r\nTopi Wasley dari 3Second ini gak cuma lindungin kepala kamu dari teriknya matahari, tapi juga bisa jadi statement outfit yang keren! Baseball cap dengan desain logo yang minimalis namun stylish ini terbuat dari bahan katun yang dapat menyerap keringat dengan baik, jadi sangat nyaman digunakan. Tinggal mix and match dengan outfit apapun, dan kamu siap pergi ke luar dengan tampilan standout and awesome! Lengkapi koleksi aksesoris penunjang gaya kece kamu dengan Topi Wasley!\r\n\r\nDetail\r\nProduk Original 3Second\r\nBahan: Katun\r\nWarna: \r\n> Hijau\r\n\r\nUkuran:\r\nLingkar Kepala 56-67 cm\r\nPanjang Visor 7 cm\r\nKedalaman Topi 12 cm\r\n\r\nCatatan:\r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',132050.00,10,1,'uploads/products/product_68fc4854e4678.jpeg','active','2025-09-23 13:27:08','2025-10-25 10:47:32'),
(8,'3Second Women\'s T-Shirt Short Sleeve Regular Fit Cotton Monet 140225','3Second Kaos Wanita\r\nTunjukkan kepercayaan dirimu dengan sentuhan bold and chic yang ditawarkan Kaos Monet ini! Kaos yang hadir dengan desain aesthetic typography dan ilustrasi cherry yang melambangkan energi, keberanian, dan self-love. Terbuat dari bahan katun premium yang lembut, breathable, dan nyaman dipakai sepanjang hari. Dengan potongan regular yang memberikan tampilan effortless stylish, Kaos Monet cocok untuk dipadukan dengan berbagai outfit favoritmu. Jadilah pusat perhatian dan ekspresikan gayamu dengan Kaos Monet dari 3Second! \r\n\r\nDetail\r\nProduk Original 3Second\r\nRegular Fit\r\nBahan: Katun\r\nWarna: \r\n> Fanta (Pink)\r\n\r\nUkuran\r\nS : Lebar Dada 45 cm, Panjang Badan 58 cm, Panjang Tangan 19.5 cm\r\nM : Lebar Dada 47 cm, Panjang Badan 60 cm, Panjang Tangan 20.5 cm\r\nL : Lebar Dada 49 cm, Panjang Badan 62 cm, Panjang Tangan 21.5 cm\r\nXL : Lebar Dada 51 cm, Panjang Badan 64 cm, Panjang Tangan 22.5 cm\r\n\r\nCatatan\r\nToleransi Ukuran (-+) 1-3 cm  \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',111200.00,10,2,'uploads/products/product_68fb8eaa8dba5.jpeg','active','2025-09-23 13:27:08','2025-10-24 21:43:24'),
(9,'Moutley Snapback Hat Canvas Leisure OL-050925','Moutley Snapback Hat\r\nLindungi kepala saat cuaca sedang panas sambil terlihat lebih trendy dengan Topi Leisure dari Moutley ini! Topi yang terbuat dari bahan kanvas ini dapat menyerap keringat dengan baik dan terasa sejuk saat dipakai. Dengan desain yang unik dan kekinian, penampilan jadi makin standout. Topi Leisure wajib ada di koleksi aksesoris yang menemani hari-harimu. Bawa pulang sekarang dan siap-siap tampil keren maksimal!\r\n\r\nDetail\r\nProduk Original Moutley\r\nSnapback Hat\r\nBahan: Kanvas\r\nWarna: Abu-Abu\r\n\r\nUkuran:\r\nLingkar Kepala 56-68 cm\r\nPanjang Visor 7 cm\r\nKedalaman Topi 12 cm\r\n\r\nCatatan:\r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',191200.00,10,1,'uploads/products/product_68fc487e7bb4f.jpeg','active','2025-09-23 13:27:08','2025-10-25 10:48:14'),
(11,'Moutley Trucker Hat Polyester Death OL-040925','Moutley Trucker Hat\r\nLengkapi outfit stylishmu dengan Topi Death dari Moutley, aksesoris sempurna untuk membuat tampilanmu semakin on-point! Jaring di bagian belakang memastikan sirkulasi udara yang baik, sehingga kamu tetap merasa sejuk meskipun dipakai di cuaca panas. Memiliki desain modern yang simpel namun berkarakter, memberikan sentuhan kekinian yang akan membuatmu semakin standout di keramaian. Dengan bahan yang ringan dan nyaman, Topi Death cocok dipadukan dengan berbagai gaya casual sehari-hari. Tampil keren dan tetap nyaman dengan Topi Death dari Moutley, pilihan tepat untuk melengkapi gaya stylishmu!\r\n\r\nDetail\r\nProduk Original Moutley\r\nTrucker Hat\r\nBahan: Polyester\r\nWarna: Hitam\r\n\r\nUkuran:\r\nLingkar Kepala 56-68 cm\r\nPanjang Visor 7 cm\r\nKedalaman Topi 12 cm\r\n\r\nCatatan:\r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',147200.00,10,1,'uploads/products/product_68fc492f4553e.jpeg','active','2025-10-25 10:51:11','2025-10-25 10:51:11'),
(12,'3Second Men\'s Jacket Crewneck Sweatshirt Regular Fit Fleece Logo Script Blitz HP-100125','3Second Jaket Pria \r\nCek Jaket Blitz dari 3Second ini jika kamu mencari jaket stylish yang tetap terasa nyaman! Didesain dengan gaya yang trendy dan modern, dengan kualitas yang oke, jaket ini bakal jadi jaket tempur kamu saat cuaca sedang tidak menentu! Dengan pilihan warna yang bold dan versatile, membuatnya cocok jadi teman setia saat hangout atau jalan-jalan. Dibuat dengan teliti menggunakan bahan polyester fleece yang lembut, hangat, dan nyaman, jaket ini siap nemenin setiap aktivitasmu dengan penuh gaya. Jadi, siap-siap tampil standout sepanjang hari dengan Jaket Blitz yang keren ini!\r\n\r\nDetail\r\nProduk Original 3Second \r\nCrewneck Sweatshirt\r\nRegular Fit\r\nBahan: Polyester Fleece\r\nWarna: \r\n> Brick Orange\r\n\r\nUkuran\r\nS : Lebar Dada 58 cm, Panjang Badan 68 cm, Panjang Tangan 60 cm\r\nM : Lebar Dada 60 cm, Panjang Badan 70 cm, Panjang Tangan 61 cm\r\nL : Lebar Dada 62 cm, Panjang Badan 72 cm, Panjang Tangan 62 cm\r\nXL : Lebar Dada 64 cm, Panjang Badan 74 cm, Panjang Tangan 63 cm\r\n\r\nCatatan\r\nToleransi Ukuran (-+) 1-3 cm  \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',189050.00,10,5,'uploads/products/product_68fc49fbc4bfb.jpeg','active','2025-10-25 10:54:35','2025-10-25 10:54:35'),
(13,'Greenlight Voyager Men\'s WorkwearJacket Regular Fit Cotton Twill Nexus HP-030525','Greenlight Voyager Jaket Pria\r\nCari jaket yang stylish dan nyaman? Yuk, cek Jaket Nexus dari Greenlight Voyager! Didesain dengan workwear jacket yang trendi dengan kualitas oke, jaket ini bakal jadi andalan kamu untuk cuaca yang tidak menentu! Jaket ini pas banget buat jadi teman setia saat hangout, jalan-jalan, atau berkendara roda dua. Jadi, siap-siap buat tambah gaya ke koleksi pakaianmu dengan Jaket Nexus yang keren ini!\r\n\r\nDetail \r\nProduk Original Greenlight Voyager  \r\nWorkwearJacket\r\nRegular Fit\r\nBahan: Katun Twill\r\nWarna: Hitam\r\n\r\nUkuran:\r\nS : Lebar Dada 56 cm, Panjang Badan 68 cm, Panjang Tangan 62 cm\r\nM : Lebar Dada 58 cm, Panjang Badan 70 cm, Panjang Tangan 63 cm\r\nL : Lebar Dada 60 cm, Panjang Badan 72 cm, Panjang Tangan 64 cm\r\nXL : Lebar Dada 62 cm, Panjang Badan 74 cm, Panjang Tangan 65 cm\r\n\r\nCatatan\r\nToleransi Ukuran (-+) 1-3 cm  \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',365550.00,10,5,'uploads/products/product_68fc4a1e2c679.jpeg','active','2025-10-25 10:55:10','2025-10-25 10:55:10'),
(14,'Greenlight Men\'s Bomber Jacket Regular Fit Polyester Lunox HP-030725','Greenlight Jaket Pria\r\nSampe kapan punya outer yang biasa aja dan gak nyaman dipakai? Dengan Jaket Lunox dari Greenlight, kamu bisa tampil makin modis dan nyaman seharian! Jaket bomber dengan desain timeless ini cocok untuk berbagai kesempatan, mulai dari nongkrong bareng temen hingga berkendara roda dua. Terbuat dari bahan berkualitas yang tahan lama, jaket ini cocok jadi jaket tempur harianmu. Yuk, langsung bawa pulang Jaket Lunox yang bikin penampilan makin stylish ini!\r\n\r\nDetail\r\nProduk Original Greenlight\r\nBomber Jacket\r\nRegular Fit\r\nBahan: Polyester\r\nWarna: \r\n> Hitam\r\n\r\nUkuran\r\nS : Lebar Dada 56 cm, Panjang Badan 68 cm, Panjang Tangan 62 cm\r\nM : Lebar Dada 58 cm, Panjang Badan 70 cm, Panjang Tangan 63 cm\r\nL : Lebar Dada 60 cm, Panjang Badan 72 cm, Panjang Tangan 64 cm\r\nXL : Lebar Dada 62 cm, Panjang Badan 74 cm, Panjang Tangan 65 cm\r\n\r\nCatatan \r\nToleransi Ukuran (-+) 1-3 cm \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',284050.00,10,5,'uploads/products/product_68fc4ba948aa6.jpeg','active','2025-10-25 10:55:32','2025-10-25 11:01:45'),
(15,'Greenlight Men\'s Coach Jacket Regular Fit Polyester Aniston HP-070725','Greenlight Jaket Pria\r\nTampil effortless dengan Jaket Aniston dari Greenlight! Jaket model coach jacket ini hadir dengan desain simpel namun tetap modern, cocok banget buat kamu yang ingin tampil stylish tanpa ribet. Terbuat dari bahan polyester yang ringan namun tahan lama, jaket ini nyaman digunakan untuk berbagai aktivitas harian. Dengan potongan regular fit, Jaket Aniston mudah dipadukan dengan outfit kasual hingga semi-formal. Tambahkan ke koleksimu sekarang, dan siap-siap tampil makin keren dengan jaket yang versatile dan penuh gaya ini!\r\n\r\nDetail \r\nProduk Original Greenlight\r\nCoach Jacket\r\nRegular Fit\r\nBahan: Polyester\r\nWarna: \r\n> Hitam\r\n\r\nUkuran:\r\nS : Lebar Dada 58 cm, Panjang Badan 68 cm, Panjang Tangan 60 cm\r\nM : Lebar Dada 60 cm, Panjang Badan 70 cm, Panjang Tangan 61 cm\r\nL : Lebar Dada 62 cm, Panjang Badan 72 cm, Panjang Tangan 62 cm\r\nXL : Lebar Dada 64 cm, Panjang Badan 74 cm, Panjang Tangan 63 cm\r\n\r\nCatatan\r\nToleransi Ukuran (-+) 1-3 cm  \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',255550.00,10,5,'uploads/products/product_68fc4b9dedae4.jpeg','active','2025-10-25 10:56:05','2025-10-25 11:01:33'),
(16,'Greenlight Men\'s Bomber Jacket Regular Fit Polyester Lunox HP-040725','Greenlight Jaket Pria\r\nSampe kapan punya outer yang biasa aja dan gak nyaman dipakai? Dengan Jaket Lunox dari Greenlight, kamu bisa tampil makin modis dan nyaman seharian! Jaket bomber dengan desain timeless ini cocok untuk berbagai kesempatan, mulai dari nongkrong bareng temen hingga berkendara roda dua. Terbuat dari bahan berkualitas yang tahan lama, jaket ini cocok jadi jaket tempur harianmu. Yuk, langsung bawa pulang Jaket Lunox yang bikin penampilan makin stylish ini!\r\n\r\nDetail\r\nProduk Original Greenlight\r\nBomber Jacket\r\nRegular Fit\r\nBahan: Polyester\r\nWarna: \r\n> Hijau\r\n\r\nUkuran\r\nS : Lebar Dada 56 cm, Panjang Badan 68 cm, Panjang Tangan 62 cm\r\nM : Lebar Dada 58 cm, Panjang Badan 70 cm, Panjang Tangan 63 cm\r\nL : Lebar Dada 60 cm, Panjang Badan 72 cm, Panjang Tangan 64 cm\r\nXL : Lebar Dada 62 cm, Panjang Badan 74 cm, Panjang Tangan 65 cm\r\n\r\nCatatan \r\nToleransi Ukuran (-+) 1-3 cm \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',284050.00,10,5,'uploads/products/product_68fc4b8b92048.jpeg','active','2025-10-25 10:56:31','2025-10-25 11:01:15'),
(17,'Greenlight Men\'s Bomber Jacket Regular Fit Taslan Max OL-030925','Greenlight Jaket Pria\r\nLengkapi penampilanmu dengan Jaket Max yang berbahan taslan yang stylish dan tahan lama. Dirancang dengan potongan bomber klasik, jaket ini memberikan kesan kasual yang modern dan penuh gaya. Bahan taslan yang tahan angin membuat jaket ini nyaman dipakai dalam berbagai cuaca dan kesempatan, cocok dipakai ketika berkendara atau hangout di malam hari. Hadir dalam warna netral yang versatile dan mudah dipadu padankan dengan berbagai jenis pakaian, baik itu celana jeans, cargo, atau jogger pants. Dilengkapi dengan resleting depan dan kantong samping yang praktis, jaket bomber ini menawarkan kenyamanan dan fungsionalitas. Jadikan Jaket Max bagian dari koleksi sehari-harimu!\r\n\r\nDetail\r\nProduk Original Greenlight \r\nBomber Jacket\r\nRegular Fit\r\nBahan: Taslan \r\nWarna: Hitam\r\n\r\nUkuran\r\nS: Lebar Dada 56 cm, Panjang Badan 64 cm, Panjang Tangan 74 cm\r\nM: Lebar Dada 58 cm, Panjang Badan 66 cm, Panjang Tangan 75  cm\r\nL: Lebar Dada 60 cm, Panjang Badan 68 cm, Panjang Tangan 76 cm\r\nXL: Lebar Dada 62 cm, Panjang Badan 70 cm, Panjang Tangan 77 cm\r\n\r\nCatatan\r\nToleransi Ukuran (-+) 1-3 cm  \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',329000.00,10,5,'uploads/products/product_68fc4aad8ee11.jpeg','active','2025-10-25 10:57:33','2025-10-25 10:57:33'),
(18,'Greenlight Men\'s Bomber Jacket Regular Fit Taslan Max OL-040925','Greenlight Jaket Pria\r\nLengkapi penampilanmu dengan Jaket Max yang berbahan taslan yang stylish dan tahan lama. Dirancang dengan potongan bomber klasik, jaket ini memberikan kesan kasual yang modern dan penuh gaya. Bahan taslan yang tahan angin membuat jaket ini nyaman dipakai dalam berbagai cuaca dan kesempatan, cocok dipakai ketika berkendara atau hangout di malam hari. Hadir dalam warna netral yang versatile dan mudah dipadu padankan dengan berbagai jenis pakaian, baik itu celana jeans, cargo, atau jogger pants. Dilengkapi dengan resleting depan dan kantong samping yang praktis, jaket bomber ini menawarkan kenyamanan dan fungsionalitas. Jadikan Jaket Max bagian dari koleksi sehari-harimu!\r\n\r\nDetail\r\nProduk Original Greenlight \r\nBomber Jacket\r\nRegular Fit\r\nBahan: Taslan \r\nWarna: Navy (Biru Tua)\r\n\r\nUkuran\r\nS: Lebar Dada 56 cm, Panjang Badan 64 cm, Panjang Tangan 74 cm\r\nM: Lebar Dada 58 cm, Panjang Badan 66 cm, Panjang Tangan 75  cm\r\nL: Lebar Dada 60 cm, Panjang Badan 68 cm, Panjang Tangan 76 cm\r\nXL: Lebar Dada 62 cm, Panjang Badan 70 cm, Panjang Tangan 77 cm\r\n\r\nCatatan\r\nToleransi Ukuran (-+) 1-3 cm  \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',329000.00,10,5,'uploads/products/product_68fc4ae4558db.jpeg','active','2025-10-25 10:58:28','2025-10-25 10:58:28'),
(19,'3Second Hoodie Jacket Otis Logo Embroidered H030224','3Second Jaket Hoodie\r\nCari jaket yang stylish dan nyaman? Yuk, cek Jaket Hoodie dari 3Second! Didesain dengan gaya yang trendi dan kualitas yang oke, jaket ini bakal jadi andalan kamu untuk cuaca yang tidak menentu! Dengan hoodie yang memberikan perlindungan tambahan untuk kepalamu, jaket ini pas banget buat jadi teman setia saat hangout atau jalan-jalan. Bahan berkualitas dan detail yang cermat membuatnya cocok buat aktivitas sehari-hari. Jadi, siap-siap buat tambah gaya ke koleksi pakaianmu dengan Jaket Hoodie 3Second yang keren ini!\r\nDetail\r\nProduk Original 3Second\r\nBahan: Fleece Katun, Polyester\r\nHoodie Jaket Regular Fit\r\nBordir Logo\r\nWarna: Jet Black (Hitam)\r\n\r\nUkuran\r\nS : Lebar Dada 58 cm, Panjang Badan 64 cm, Panjang Tangan 60 cm\r\nM : Lebar Dada 60 cm, Panjang Badan 66 cm, Panjang Tangan 61 cm\r\nL : Lebar Dada 62 cm, Panjang Badan 68 cm, Panjang Tangan 62 cm\r\nXL : Lebar Dada 64 cm, Panjang Badan 70 cm, Panjang Tangan 63 cm\r\n\r\nCatatan\r\nToleransi Ukuran (-+) 1-3 cm\r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan gambar maupun kondisi gadget saat melihat gambar ini',284050.00,9,5,'uploads/products/product_68fc4b09a2163.jpeg','active','2025-10-25 10:59:05','2025-10-27 13:52:29'),
(20,'3Second Hoodie Jacket Otis Logo Embroidered H050224','3Second Jaket Hoodie\r\nCari jaket yang stylish dan nyaman? Yuk, cek Jaket Hoodie dari 3Second! Didesain dengan gaya yang trendi dan kualitas yang oke, jaket ini bakal jadi andalan kamu untuk cuaca yang tidak menentu! Dengan hoodie yang memberikan perlindungan tambahan untuk kepalamu, jaket ini pas banget buat jadi teman setia saat hangout atau jalan-jalan. Bahan berkualitas dan detail yang cermat membuatnya cocok buat aktivitas sehari-hari. Jadi, siap-siap buat tambah gaya ke koleksi pakaianmu dengan Jaket Hoodie 3Second yang keren ini!\r\nDetail\r\nProduk Original 3Second\r\nBahan: Fleece Katun, Polyester\r\nHoodie Jaket Regular Fit\r\nBordir Logo\r\nWarna: Dark Shadow (Abu-Abu)\r\n\r\nUkuran\r\nS : Lebar Dada 58 cm, Panjang Badan 64 cm, Panjang Tangan 60 cm\r\nM : Lebar Dada 60 cm, Panjang Badan 66 cm, Panjang Tangan 61 cm\r\nL : Lebar Dada 62 cm, Panjang Badan 68 cm, Panjang Tangan 62 cm\r\nXL : Lebar Dada 64 cm, Panjang Badan 70 cm, Panjang Tangan 63 cm\r\n\r\nCatatan\r\nToleransi Ukuran (-+) 1-3 cm\r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan gambar maupun kondisi gadget saat melihat gambar ini',284050.00,18,5,'uploads/products/product_68fc4b278e137.jpeg','active','2025-10-25 10:59:35','2025-10-27 13:52:29'),
(21,'3Second Men\'s Jacket Crewneck Sweatshirt Regular Fit Fleece Logo Script Blitz H090125','3Second Jaket Pria \r\nCek Jaket Blitz dari 3Second ini jika kamu mencari jaket stylish yang tetap terasa nyaman! Didesain dengan gaya yang trendy dan modern, dengan kualitas yang oke, jaket ini bakal jadi jaket tempur kamu saat cuaca sedang tidak menentu! Dengan pilihan warna yang bold dan versatile, membuatnya cocok jadi teman setia saat hangout atau jalan-jalan. Dibuat dengan teliti menggunakan bahan polyester fleece yang lembut, hangat, dan nyaman, jaket ini siap nemenin setiap aktivitasmu dengan penuh gaya. Jadi, siap-siap tampil standout sepanjang hari dengan Jaket Blitz yang keren ini!\r\n\r\nDetail\r\nProduk Original 3Second \r\nCrewneck Sweatshirt\r\nRegular Fit\r\nBahan: Polyester Fleece\r\nWarna: \r\n> Jet Black (Hitam)\r\n\r\nUkuran\r\nS : Lebar Dada 58 cm, Panjang Badan 68 cm, Panjang Tangan 60 cm\r\nM : Lebar Dada 60 cm, Panjang Badan 70 cm, Panjang Tangan 61 cm\r\nL : Lebar Dada 62 cm, Panjang Badan 72 cm, Panjang Tangan 62 cm\r\nXL : Lebar Dada 64 cm, Panjang Badan 74 cm, Panjang Tangan 63 cm\r\n\r\nCatatan\r\nToleransi Ukuran (-+) 1-3 cm  \r\nWarna mungkin dapat berbeda akibat cahaya saat pengambilan foto maupun kondisi gadget saat melihat foto ini',189050.00,10,5,'uploads/products/product_68fc4b4b51904.jpeg','active','2025-10-25 11:00:11','2025-10-25 11:00:11');

/*Table structure for table `promo_codes` */

DROP TABLE IF EXISTS `promo_codes`;

CREATE TABLE `promo_codes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `discount_type` enum('percentage','fixed') DEFAULT 'percentage',
  `discount_value` decimal(10,2) NOT NULL,
  `min_purchase` decimal(10,2) DEFAULT 0.00,
  `max_usage` int(11) DEFAULT NULL,
  `used_count` int(11) DEFAULT 0,
  `start_date` datetime NOT NULL,
  `end_date` datetime NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `description` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `created_by` (`created_by`),
  CONSTRAINT `promo_codes_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

/*Data for the table `promo_codes` */

insert  into `promo_codes`(`id`,`code`,`discount_type`,`discount_value`,`min_purchase`,`max_usage`,`used_count`,`start_date`,`end_date`,`is_active`,`description`,`created_by`,`created_at`,`updated_at`) values 
(1,'DISKON10','percentage',10.00,50000.00,100,0,'2025-10-20 15:26:41','2025-11-19 15:26:41',1,'Diskon 10% untuk pembelian minimal Rp 50.000',NULL,'2025-10-20 15:26:41','2025-10-20 15:26:41'),
(2,'WELCOME','percentage',15.00,100000.00,50,0,'2025-10-20 15:26:41','2025-12-19 15:26:41',1,'Diskon 15% untuk member baru, min. pembelian Rp 100.000',NULL,'2025-10-20 15:26:41','2025-10-20 15:26:41'),
(3,'NEWUSER','percentage',20.00,0.00,NULL,0,'2025-10-20 15:26:41','2026-01-18 15:26:41',1,'Diskon 20% untuk pengguna baru',NULL,'2025-10-20 15:26:41','2025-10-20 15:26:41'),
(4,'GRATIS50K','fixed',50000.00,200000.00,20,0,'2025-10-20 15:26:41','2025-11-19 15:26:41',1,'Potongan Rp 50.000 untuk pembelian minimal Rp 200.000',NULL,'2025-10-20 15:26:41','2025-10-20 15:26:41'),
(10,'DIAZGANTENG','percentage',15.00,100000.00,50,0,'2025-10-20 17:44:06','2025-12-19 17:44:06',1,'Diskon 15% untuk member baru, min. pembelian Rp 100.000',NULL,'2025-10-20 17:44:06','2025-10-20 17:44:06'),
(17,'PROMO13','percentage',100.00,0.00,2,0,'2025-10-21 16:16:57','2025-10-22 16:16:57',1,'CEPAT GUNAKAN PROMO INI',NULL,'2025-10-21 21:16:57','2025-10-21 21:16:57');

/*Table structure for table `users` */

DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  `role` enum('admin','customer') DEFAULT 'customer',
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

/*Data for the table `users` */

insert  into `users`(`id`,`username`,`email`,`password`,`full_name`,`phone`,`address`,`profile_photo`,`role`,`status`,`created_at`,`updated_at`) values 
(1,'admin','admin@tokoonline.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Administrator','08123456789','Jakarta, Indonesia',NULL,'admin','active','2025-09-23 13:27:08','2025-09-23 13:27:08'),
(2,'customer1','john@email.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','John Doe','081234567890','Jl. Merdeka No. 123, Jakarta, Bandung, Sumatera Barat 40393, Bandung, Sumatera Barat 40393',NULL,'customer','active','2025-09-23 13:27:08','2025-09-29 17:17:20'),
(3,'customer2','jane@email.com','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Jane Smith','081234567891','Jl. Sudirman No. 456, Bandung',NULL,'customer','active','2025-09-23 13:27:08','2025-09-23 13:27:08'),
(4,'dyas','mayordyas@gmail.com','$2y$10$qU3ZO7Nt13pv54qYz.QLgObI1ieS9./C4/2y0i5VEd0RgFL560Bne','Diaz Muhamad','083820644675','Bandung','uploads/profile_photos/profile_4_68f60f2f865c0.jpg','admin','active','2025-09-23 13:29:08','2025-10-20 17:30:07'),
(5,'diaz','diazmuhamad2011@gmail.com','$2y$10$idSbFPrNHB/SGcz3uX3Qo.fNwwX5edG3kndi8F2161o/GHy0ywdwO','Diaz Muhamad','083820498837','Bandung, Bandung, Bali 40393, Bandung, Kalimantan Timur 40393, Bandung, Sumatera Barat 40393',NULL,'customer','active','2025-09-23 13:30:54','2025-09-23 13:53:47'),
(6,'blek','blek@gmail.com','$2y$10$p7xHfOtoi/hF1CSx1CKFKODrN6LGYFtgBV./sKp4zcvUXaB6/Fm16','blek','83820635978','Kota Bandung, Jawa Barat, Cileunyi, 40372, ,','uploads/profile_photos/profile_6_68f6102cd361e.jpg','customer','active','2025-10-18 01:04:25','2025-10-20 17:34:20');

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;
