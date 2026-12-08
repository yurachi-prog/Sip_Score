-- Sip Score: A Cafe, Coffee and Food Rating System
-- MySQL Database Schema & Seed Data (Compatible with XAMPP / MariaDB / MySQL 8+)

CREATE DATABASE IF NOT EXISTS `sip_score`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `sip_score`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `comments`;
DROP TABLE IF EXISTS `reviews`;
DROP TABLE IF EXISTS `menu_items`;
DROP TABLE IF EXISTS `cafes`;
DROP TABLE IF EXISTS `users`;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Users table (Customers & Business Owners)
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `role` ENUM('customer', 'owner') NOT NULL DEFAULT 'customer',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_username` (`username`),
  UNIQUE KEY `uq_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Cafes table
CREATE TABLE `cafes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `owner_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `location` VARCHAR(160) NOT NULL,
  `category` VARCHAR(60) NOT NULL,
  `description` TEXT NOT NULL,
  `opening_hours` VARCHAR(80) NOT NULL DEFAULT '08:00 AM - 10:00 PM',
  `price_range` ENUM('$', '$$', '$$$') NOT NULL DEFAULT '$$',
  `accent_color` ENUM('cyan', 'magenta', 'amber', 'lime') NOT NULL DEFAULT 'cyan',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cafes_owner` (`owner_id`),
  KEY `idx_cafes_category` (`category`),
  CONSTRAINT `fk_cafes_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Menu Items table (Each cafe can have coffee, food, pastries, etc.)
CREATE TABLE `menu_items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cafe_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(120) NOT NULL,
  `category` ENUM('Coffee', 'Signature Drinks', 'Matcha & Tea', 'Pastries', 'Food') NOT NULL DEFAULT 'Coffee',
  `price` DECIMAL(8,2) NOT NULL DEFAULT 0.00,
  `description` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_menu_cafe` (`cafe_id`),
  CONSTRAINT `fk_menu_cafe` FOREIGN KEY (`cafe_id`) REFERENCES `cafes` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Ratings & Reviews table (Supports both overall cafe ratings & specific menu item ratings)
CREATE TABLE `reviews` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `cafe_id` INT UNSIGNED NOT NULL,
  `menu_item_id` INT UNSIGNED DEFAULT NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `title` VARCHAR(120) NOT NULL,
  `comment` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_reviews_cafe` (`cafe_id`),
  KEY `idx_reviews_menu_item` (`menu_item_id`),
  KEY `idx_reviews_user` (`user_id`),
  CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_cafe` FOREIGN KEY (`cafe_id`) REFERENCES `cafes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_reviews_menu_item` FOREIGN KEY (`menu_item_id`) REFERENCES `menu_items` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Comments table (Community replies & business owner responses on reviews)
CREATE TABLE `comments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `review_id` INT UNSIGNED NOT NULL,
  `user_id` INT UNSIGNED NOT NULL,
  `body` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_comments_review` (`review_id`),
  KEY `idx_comments_user` (`user_id`),
  CONSTRAINT `fk_comments_review` FOREIGN KEY (`review_id`) REFERENCES `reviews` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_comments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =========================================================================
-- SEED DATA (Demo password for all seeded accounts: password)
-- =========================================================================

INSERT INTO `users` (`id`, `username`, `email`, `password_hash`, `role`) VALUES
(1, 'maya_roasts', 'owner@sipscore.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'owner'),
(2, 'alex_brew', 'alex@sipscore.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer'),
(3, 'chloe_eats', 'chloe@sipscore.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'customer');

INSERT INTO `cafes` (`id`, `owner_id`, `name`, `location`, `category`, `description`, `opening_hours`, `price_range`, `accent_color`) VALUES
(1, 1, 'Neon Roast Lab', '428 District Arts Ave, Downtown', 'Specialty Coffee', 'Experimental micro-lot pour-overs, cold-foam espresso tonics, and late-night work booths bathed in soft cyber-amber light.', '07:30 AM - 11:30 PM', '$$', 'cyan'),
(2, 1, 'Velvet Crumb Bakehouse', '19 Blossom Alley, Midtown', 'Artisan Bakery', 'Laminated sourdough croissants, burnt Basque cheesecakes, and creamy oat cortados crafted fresh every morning.', '07:00 AM - 07:00 PM', '$$', 'magenta'),
(3, 1, 'Kuro Matcha & Bites', '88 Lantern Arcade, East Quarter', 'Matcha Bar', 'Ceremonial Uji matcha flights, black sesame waffles, and savory katsu sandos in a calm neon-zen lounge.', '09:00 AM - 10:00 PM', '$$$', 'lime'),
(4, 1, 'Pulse Espresso & Bistro', '305 Harbor Loop, Westside', 'Brunch & Bistro', 'Bold double-ristretto blends paired with all-day truffle brioche, shakshuka skillets, and crispy hash plates.', '08:00 AM - 09:00 PM', '$$', 'amber');

INSERT INTO `menu_items` (`id`, `cafe_id`, `name`, `category`, `price`, `description`) VALUES
(1, 1, 'Cyber Yuzu Espresso Tonic', 'Signature Drinks', 6.50, 'Double Ethiopian espresso layered over sparkling Japanese yuzu tonic and rosemary mist.'),
(2, 1, 'Nitro Velvet Cold Brew', 'Coffee', 5.75, 'Slow-steeped 18-hour single-origin cold brew infused with nitrogen for a cascading crema.'),
(3, 1, 'Truffle Mushroom Flatbread', 'Food', 13.50, 'Crisp artisan dough with roasted cremini, caramelized shallots, and whipped ricotta.'),
(4, 2, 'Caramelized Burnt Basque Slice', 'Pastries', 8.25, 'Custardy vanilla-bean center with a deeply torched caramelized crust.'),
(5, 2, 'Pistachio Rose Croissant', 'Pastries', 6.95, 'Twice-baked flaky croissant filled with roasted Sicilian pistachio frangipane.'),
(6, 2, 'Brown Sugar Oat Cortado', 'Coffee', 5.25, 'Equal parts syrupy espresso and steamed barista oat milk with smoked sea salt.'),
(7, 3, 'First-Harvest Uji Matcha Latte', 'Matcha & Tea', 6.75, 'Hand-whisked ceremonial grade matcha poured over silky chilled milk.'),
(8, 3, 'Black Sesame Mochi Waffle', 'Food', 11.00, 'Crisp mochi-stuffed waffle topped with toasted sesame cream and maple drizzle.'),
(9, 3, 'Yuzu Hojicha Fizz', 'Signature Drinks', 6.25, 'Roasted green tea infusion shaken with citrus zest and sparkling mineral water.'),
(10, 4, 'Smoked Maple Shakerato', 'Signature Drinks', 6.00, 'Chilled double ristretto vigorously shaken with pure smoked maple and orange peel.'),
(11, 4, 'Truffle Egg Brioche Melt', 'Food', 14.50, 'Soft-scrambled organic eggs, aged gruyere, and black truffle aioli on toasted brioche.'),
(12, 4, 'Classic Flat White', 'Coffee', 4.75, 'Velvety microfoam folded into a balanced 18g double espresso shot.');

INSERT INTO `reviews` (`id`, `user_id`, `cafe_id`, `menu_item_id`, `rating`, `title`, `comment`) VALUES
(1, 2, 1, NULL, 5, 'Best late-night pour-over vibe in town', 'Incredible acoustics, super fast Wi-Fi, and baristas who actually dial in their single-origin beans every afternoon.'),
(2, 3, 1, 1, 5, 'Bright, electric, and insanely refreshing', 'The Cyber Yuzu Espresso Tonic tastes like summer in a glass. Zero bitterness and a clean citrus finish.'),
(3, 2, 2, 4, 5, 'Creamiest Basque cheesecake crust', 'Warm slightly-molten center with that signature smoky top. Pairs effortlessly with the oat cortado.'),
(4, 3, 2, NULL, 4, 'Gorgeous pastries, gets busy at 10 AM', 'Arrive early if you want the pistachio croissants! Seating fills up fast on weekends, but the quality is unmatched.'),
(5, 2, 3, 7, 5, 'Authentic umami ceremonial matcha', 'No chalkiness at all—rich vibrant green foam and balanced sweetness without masking the tea notes.'),
(6, 3, 3, 8, 4, 'Chewy mochi texture inside a crisp waffle', 'Loved the nutty black sesame cream. Would love a slightly larger portion for brunch.'),
(7, 2, 4, 11, 5, 'Next-level brunch comfort food', 'The truffle egg brioche melt is ridiculously rich and crisp on the edges. Worth every penny.'),
(8, 3, 4, NULL, 4, 'Great espresso, lively weekend energy', 'Fast table turnaround and consistent shots. Their Smoked Maple Shakerato is my go-to.');

INSERT INTO `comments` (`id`, `review_id`, `user_id`, `body`) VALUES
(1, 1, 1, 'Thanks Alex! We rotate our Ethiopian and Colombian single-origins every Friday—come try the new Gesha next week.'),
(2, 2, 2, 'Totally agree! Asking for light ice makes the yuzu aroma pop even more.'),
(3, 4, 1, 'Appreciate the tip, Chloe! We just added a second morning bake batch at 10:30 AM so croissants stay stocked longer.'),
(4, 5, 3, 'Did you get it iced or hot? The hot whisked version is phenomenal too.'),
(5, 7, 1, 'So glad you loved the brioche melt—our baker makes those loaves fresh at 5 AM daily!');
