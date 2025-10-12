-- Database: toko
CREATE DATABASE IF NOT EXISTS `toko` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `toko`;

    -- Tabel: users (gabungan admin dan customers dengan role)
    CREATE TABLE `users` (
      `id` int(11) NOT NULL AUTO_INCREMENT,
      `username` varchar(50) UNIQUE NOT NULL,
      `email` varchar(100) UNIQUE NOT NULL,
      `password` varchar(255) NOT NULL,
      `full_name` varchar(100) NOT NULL,
      `phone` varchar(20),
      `address` text,
      `role` enum('admin','customer') DEFAULT 'customer',
      `status` enum('active','inactive') DEFAULT 'active',
      `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
      `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
      PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel: categories (kategori produk)
CREATE TABLE `categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` text,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel: products (produk)
CREATE TABLE `products` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) DEFAULT 0,
  `category_id` int(11),
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_category` (`category_id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel: customers (pelanggan)
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) UNIQUE NOT NULL,
  `phone` varchar(20),
  `address` text,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel: orders (pesanan)
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11),
  `total_amount` decimal(10,2) NOT NULL,
  `status` enum('pending','processing','shipped','delivered','cancelled') DEFAULT 'pending',
  `shipping_address` text NOT NULL,
  `payment_method` varchar(50),
  `payment_status` enum('UNPAID','PAID','EXPIRED') DEFAULT 'UNPAID',
  `qris_ref` varchar(100) DEFAULT NULL,
  `qris_qr` text DEFAULT NULL,
  `qris_expired_at` datetime DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_user` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel: order_items (detail pesanan)
CREATE TABLE `order_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_order` (`order_id`),
  KEY `fk_product` (`product_id`),
  FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabel: admin (administrator)
CREATE TABLE `admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) UNIQUE NOT NULL,
  `password` varchar(255) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data contoh untuk categories
INSERT INTO `categories` (`name`, `description`) VALUES
('Elektronik', 'Produk elektronik dan gadget'),
('Fashion', 'Pakaian dan aksesoris'),
('Rumah Tangga', 'Peralatan rumah tangga'),
('Olahraga', 'Peralatan dan perlengkapan olahraga'),
('Buku', 'Buku dan majalah');

-- Data contoh untuk products
INSERT INTO `products` (`name`, `description`, `price`, `stock`, `category_id`, `image`, `status`) VALUES
('Smartphone Android', 'Smartphone Android dengan RAM 8GB dan storage 128GB', 3500000.00, 15, 1, 'smartphone.jpg', 'active'),
('Laptop Gaming', 'Laptop gaming dengan processor Intel i7 dan VGA RTX 3060', 15000000.00, 5, 1, 'laptop.jpg', 'active'),
('Kaos Polos', 'Kaos polos berbahan cotton berkualitas tinggi', 75000.00, 50, 2, 'kaos.jpg', 'active'),
('Celana Jeans', 'Celana jeans premium dengan bahan denim berkualitas', 150000.00, 30, 2, 'jeans.jpg', 'active'),
('Rice Cooker', 'Rice cooker digital dengan kapasitas 1.8 liter', 450000.00, 20, 3, 'ricecooker.jpg', 'active'),
('Blender', 'Blender multifungsi dengan pisau stainless steel', 300000.00, 25, 3, 'blender.jpg', 'active'),
('Sepatu Lari', 'Sepatu lari dengan teknologi bantalan udara', 650000.00, 40, 4, 'sepatu.jpg', 'active'),
('Dumbbell Set', 'Set dumbbell adjustable 5-20kg', 800000.00, 10, 4, 'dumbbell.jpg', 'active'),
('Novel Bestseller', 'Novel terlaris tahun ini dengan cerita yang menarik', 85000.00, 100, 5, 'novel.jpg', 'active'),
('Majalah Tech', 'Majalah teknologi terbaru dengan tips dan review gadget', 35000.00, 200, 5, 'majalah.jpg', 'active');

-- Data contoh untuk users (admin dan customer)
INSERT INTO `users` (`username`, `email`, `password`, `full_name`, `phone`, `address`, `role`, `status`) VALUES
('admin', 'admin@tokoonline.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', '08123456789', 'Jakarta, Indonesia', 'admin', 'active'),
('customer1', 'john@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'John Doe', '081234567890', 'Jl. Merdeka No. 123, Jakarta', 'customer', 'active'),
('customer2', 'jane@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jane Smith', '081234567891', 'Jl. Sudirman No. 456, Bandung', 'customer', 'active');
-- Password untuk semua akun: password

-- Data contoh untuk orders
INSERT INTO `orders` (`user_id`, `total_amount`, `status`, `shipping_address`, `payment_method`) VALUES
(2, 3575000.00, 'processing', 'Jl. Merdeka No. 123, Jakarta', 'Bank Transfer'),
(3, 225000.00, 'delivered', 'Jl. Sudirman No. 456, Bandung', 'COD');

-- Data contoh untuk order_items
INSERT INTO `order_items` (`order_id`, `product_id`, `quantity`, `price`, `subtotal`) VALUES
(1, 1, 1, 3500000.00, 3500000.00),
(1, 3, 1, 75000.00, 75000.00),
(2, 3, 2, 75000.00, 150000.00),
(2, 4, 1, 150000.00, 150000.00);