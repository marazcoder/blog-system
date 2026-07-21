CREATE DATABASE IF NOT EXISTS `blog_system` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci;
USE `blog_system`;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(50) NOT NULL UNIQUE,
    `email` VARCHAR(100) NOT NULL UNIQUE,
    `password` VARCHAR(255) NOT NULL,
    `full_name` VARCHAR(100) NOT NULL,
    `avatar` VARCHAR(255) DEFAULT NULL,
    `role` ENUM('admin','author','user') DEFAULT 'user',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE,
    `description` TEXT DEFAULT NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `posts` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(255) NOT NULL,
    `slug` VARCHAR(255) NOT NULL UNIQUE,
    `content` LONGTEXT NOT NULL,
    `excerpt` TEXT DEFAULT NULL,
    `featured_image` VARCHAR(500) DEFAULT NULL,
    `category_id` INT DEFAULT NULL,
    `author_id` INT NOT NULL,
    `status` ENUM('draft','published') DEFAULT 'draft',
    `views` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL,
    FOREIGN KEY (`author_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `comments` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `post_id` INT NOT NULL,
    `user_id` INT DEFAULT NULL,
    `author_name` VARCHAR(100) DEFAULT NULL,
    `author_email` VARCHAR(100) DEFAULT NULL,
    `content` TEXT NOT NULL,
    `status` ENUM('pending','approved','spam') DEFAULT 'pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `tags` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(50) NOT NULL UNIQUE,
    `slug` VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS `post_tags` (
    `post_id` INT NOT NULL,
    `tag_id` INT NOT NULL,
    PRIMARY KEY (`post_id`, `tag_id`),
    FOREIGN KEY (`post_id`) REFERENCES `posts`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`tag_id`) REFERENCES `tags`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO `users` (`username`, `email`, `password`, `full_name`, `role`) VALUES
('admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin', 'admin'),
('yazar', 'yazar@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Yazar Kullanıcı', 'author');

INSERT INTO `categories` (`name`, `slug`, `description`) VALUES
('Teknoloji', 'teknoloji', 'Teknoloji haberleri'),
('Yazılım', 'yazilim', 'Yazılım geliştirme'),
('Tasarım', 'tasarim', 'UI/UX tasarım');

INSERT INTO `posts` (`title`, `slug`, `content`, `excerpt`, `category_id`, `author_id`, `status`, `views`) VALUES
('PHP 8.4 Yenilikleri', 'php-84-yenilikleri', 'PHP 8.4 ile gelen yeni özellikler...\n\nDetaylı açıklama buraya gelecek.', 'PHP 8.4 yenilikleri', 2, 1, 'published', 156),
('Bootstrap 5 Rehberi', 'bootstrap-5-rehberi', 'Bootstrap 5 ile modern web tasarımları...\n\nDetaylı açıklama buraya gelecek.', 'Bootstrap 5 rehberi', 3, 1, 'published', 243),
('React vs Vue', 'react-vs-vue', 'React ve Vue arasındaki farklar...\n\nDetaylı açıklama buraya gelecek.', 'Frontend çerçeve karşılaştırması', 1, 2, 'published', 312);

INSERT INTO `tags` (`name`, `slug`) VALUES ('PHP', 'php'), ('JavaScript', 'javascript'), ('CSS', 'css'), ('React', 'react'), ('Vue', 'vue');

INSERT INTO `post_tags` (`post_id`, `tag_id`) VALUES (1, 1), (2, 3), (3, 2), (3, 4), (3, 5);

INSERT INTO `comments` (`post_id`, `author_name`, `author_email`, `content`, `status`) VALUES
(1, 'Ahmet', 'ahmet@test.com', 'Harika bir yazı olmuş!', 'approved'),
(1, 'Ayşe', 'ayse@test.com', 'Çok faydalı, teşekkürler.', 'approved'),
(2, 'Mehmet', 'mehmet@test.com', 'Bootstrap 5 gerçekten çok iyi.', 'approved');
