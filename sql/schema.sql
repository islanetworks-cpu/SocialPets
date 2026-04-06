-- SocialPets — Schema MySQL
-- Red social para animales con e-commerce, foro y mensajeria

CREATE DATABASE IF NOT EXISTS socialpets CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE socialpets;

-- ══════════════════════════════════════════════════════════════
-- USUARIOS
-- ══════════════════════════════════════════════════════════════

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) UNIQUE NOT NULL,
  email VARCHAR(150) UNIQUE NOT NULL,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) DEFAULT '',
  bio TEXT,
  avatar VARCHAR(255) DEFAULT 'default.png',
  cover_photo VARCHAR(255) DEFAULT '',
  location VARCHAR(100) DEFAULT '',
  website VARCHAR(200) DEFAULT '',
  phone VARCHAR(20) DEFAULT '',
  is_verified TINYINT(1) DEFAULT 0,
  is_admin TINYINT(1) DEFAULT 0,
  is_seller TINYINT(1) DEFAULT 0,
  reset_token VARCHAR(100) DEFAULT NULL,
  reset_expires DATETIME DEFAULT NULL,
  last_login DATETIME DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_username (username),
  INDEX idx_email (email)
) ENGINE=InnoDB;

-- ══════════════════════════════════════════════════════════════
-- MASCOTAS
-- ══════════════════════════════════════════════════════════════

CREATE TABLE pets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  name VARCHAR(100) NOT NULL,
  species VARCHAR(50) NOT NULL, -- perro, gato, ave, reptil, pez, roedor, otro
  breed VARCHAR(100) DEFAULT '',
  age_years INT DEFAULT 0,
  age_months INT DEFAULT 0,
  weight_kg DECIMAL(5,2) DEFAULT NULL,
  bio TEXT,
  photo VARCHAR(255) DEFAULT 'default_pet.png',
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user (user_id),
  INDEX idx_species (species)
) ENGINE=InnoDB;

-- ══════════════════════════════════════════════════════════════
-- SEGUIDORES
-- ══════════════════════════════════════════════════════════════

CREATE TABLE follows (
  id INT AUTO_INCREMENT PRIMARY KEY,
  follower_id INT NOT NULL,
  following_id INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (follower_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (following_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY unique_follow (follower_id, following_id),
  INDEX idx_follower (follower_id),
  INDEX idx_following (following_id)
) ENGINE=InnoDB;

-- ══════════════════════════════════════════════════════════════
-- POSTS (Feed tipo Instagram)
-- ══════════════════════════════════════════════════════════════

CREATE TABLE posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  pet_id INT DEFAULT NULL,
  caption TEXT,
  image VARCHAR(255) DEFAULT '',
  video VARCHAR(255) DEFAULT '',
  location VARCHAR(100) DEFAULT '',
  likes_count INT DEFAULT 0,
  comments_count INT DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (pet_id) REFERENCES pets(id) ON DELETE SET NULL,
  INDEX idx_user (user_id),
  INDEX idx_created (created_at DESC)
) ENGINE=InnoDB;

CREATE TABLE post_likes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY unique_like (post_id, user_id)
) ENGINE=InnoDB;

CREATE TABLE post_comments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  parent_id INT DEFAULT NULL,
  content TEXT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (parent_id) REFERENCES post_comments(id) ON DELETE CASCADE,
  INDEX idx_post (post_id)
) ENGINE=InnoDB;

CREATE TABLE post_saves (
  id INT AUTO_INCREMENT PRIMARY KEY,
  post_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY unique_save (post_id, user_id)
) ENGINE=InnoDB;

-- ══════════════════════════════════════════════════════════════
-- STORIES (24h)
-- ══════════════════════════════════════════════════════════════

CREATE TABLE stories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  image VARCHAR(255) NOT NULL,
  caption VARCHAR(500) DEFAULT '',
  views_count INT DEFAULT 0,
  expires_at DATETIME NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user (user_id),
  INDEX idx_expires (expires_at)
) ENGINE=InnoDB;

CREATE TABLE story_views (
  id INT AUTO_INCREMENT PRIMARY KEY,
  story_id INT NOT NULL,
  user_id INT NOT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (story_id) REFERENCES stories(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY unique_view (story_id, user_id)
) ENGINE=InnoDB;

-- ══════════════════════════════════════════════════════════════
-- HASHTAGS
-- ══════════════════════════════════════════════════════════════

CREATE TABLE hashtags (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) UNIQUE NOT NULL,
  posts_count INT DEFAULT 0,
  INDEX idx_name (name)
) ENGINE=InnoDB;

CREATE TABLE post_hashtags (
  post_id INT NOT NULL,
  hashtag_id INT NOT NULL,
  PRIMARY KEY (post_id, hashtag_id),
  FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
  FOREIGN KEY (hashtag_id) REFERENCES hashtags(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ══════════════════════════════════════════════════════════════
-- MENSAJERIA PRIVADA
-- ══════════════════════════════════════════════════════════════

CREATE TABLE conversations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user1_id INT NOT NULL,
  user2_id INT NOT NULL,
  last_message_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user1_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (user2_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY unique_conv (user1_id, user2_id),
  INDEX idx_last (last_message_at DESC)
) ENGINE=InnoDB;

CREATE TABLE messages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  conversation_id INT NOT NULL,
  sender_id INT NOT NULL,
  content TEXT,
  attachment VARCHAR(255) DEFAULT '',
  attachment_type VARCHAR(20) DEFAULT '', -- image, file
  is_read TINYINT(1) DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (conversation_id) REFERENCES conversations(id) ON DELETE CASCADE,
  FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_conv (conversation_id, created_at)
) ENGINE=InnoDB;

-- ══════════════════════════════════════════════════════════════
-- NOTIFICACIONES
-- ══════════════════════════════════════════════════════════════

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  from_user_id INT DEFAULT NULL,
  type VARCHAR(30) NOT NULL, -- like, comment, follow, message, order
  reference_id INT DEFAULT NULL,
  content VARCHAR(255) DEFAULT '',
  is_read TINYINT(1) DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_user (user_id, is_read, created_at DESC)
) ENGINE=InnoDB;

-- ══════════════════════════════════════════════════════════════
-- E-COMMERCE
-- ══════════════════════════════════════════════════════════════

CREATE TABLE product_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) UNIQUE NOT NULL,
  icon VARCHAR(10) DEFAULT '',
  parent_id INT DEFAULT NULL,
  FOREIGN KEY (parent_id) REFERENCES product_categories(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  seller_id INT NOT NULL,
  category_id INT DEFAULT NULL,
  name VARCHAR(200) NOT NULL,
  slug VARCHAR(200) NOT NULL,
  description TEXT,
  price DECIMAL(10,2) NOT NULL,
  sale_price DECIMAL(10,2) DEFAULT NULL,
  stock INT DEFAULT 0,
  image VARCHAR(255) DEFAULT '',
  images TEXT, -- JSON array de imagenes extra
  species_target VARCHAR(50) DEFAULT '', -- perro, gato, todos...
  rating_avg DECIMAL(3,2) DEFAULT 0,
  rating_count INT DEFAULT 0,
  sales_count INT DEFAULT 0,
  is_active TINYINT(1) DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (seller_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (category_id) REFERENCES product_categories(id) ON DELETE SET NULL,
  INDEX idx_category (category_id),
  INDEX idx_seller (seller_id),
  INDEX idx_species (species_target),
  INDEX idx_price (price)
) ENGINE=InnoDB;

CREATE TABLE product_reviews (
  id INT AUTO_INCREMENT PRIMARY KEY,
  product_id INT NOT NULL,
  user_id INT NOT NULL,
  rating TINYINT NOT NULL, -- 1-5
  comment TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  UNIQUE KEY unique_review (product_id, user_id)
) ENGINE=InnoDB;

CREATE TABLE cart_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT DEFAULT 1,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE,
  UNIQUE KEY unique_cart (user_id, product_id)
) ENGINE=InnoDB;

CREATE TABLE orders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  total DECIMAL(10,2) NOT NULL,
  status VARCHAR(20) DEFAULT 'pending', -- pending, paid, shipped, delivered, cancelled
  shipping_name VARCHAR(100) DEFAULT '',
  shipping_address TEXT,
  shipping_phone VARCHAR(20) DEFAULT '',
  payment_method VARCHAR(30) DEFAULT '',
  notes TEXT,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_user (user_id),
  INDEX idx_status (status)
) ENGINE=InnoDB;

CREATE TABLE order_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  order_id INT NOT NULL,
  product_id INT NOT NULL,
  quantity INT NOT NULL,
  price DECIMAL(10,2) NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ══════════════════════════════════════════════════════════════
-- FORO DE AYUDA
-- ══════════════════════════════════════════════════════════════

CREATE TABLE forum_categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  slug VARCHAR(100) UNIQUE NOT NULL,
  description VARCHAR(255) DEFAULT '',
  icon VARCHAR(10) DEFAULT '',
  topics_count INT DEFAULT 0,
  sort_order INT DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE forum_topics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  user_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  content TEXT NOT NULL,
  is_pinned TINYINT(1) DEFAULT 0,
  is_solved TINYINT(1) DEFAULT 0,
  views_count INT DEFAULT 0,
  replies_count INT DEFAULT 0,
  last_reply_at DATETIME DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES forum_categories(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_category (category_id, is_pinned DESC, last_reply_at DESC)
) ENGINE=InnoDB;

CREATE TABLE forum_replies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  topic_id INT NOT NULL,
  user_id INT NOT NULL,
  content TEXT NOT NULL,
  is_solution TINYINT(1) DEFAULT 0,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (topic_id) REFERENCES forum_topics(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  INDEX idx_topic (topic_id)
) ENGINE=InnoDB;

-- ══════════════════════════════════════════════════════════════
-- DATOS INICIALES
-- ══════════════════════════════════════════════════════════════

INSERT INTO product_categories (name, slug, icon) VALUES
('Alimentacion', 'alimentacion', '🍖'),
('Juguetes', 'juguetes', '🎾'),
('Accesorios', 'accesorios', '🎀'),
('Salud', 'salud', '💊'),
('Higiene', 'higiene', '🛁'),
('Camas y casetas', 'camas-casetas', '🏠'),
('Ropa', 'ropa', '👕'),
('Transporte', 'transporte', '🧳');

INSERT INTO forum_categories (name, slug, description, icon, sort_order) VALUES
('Salud y veterinaria', 'salud', 'Consultas sobre salud de tus mascotas', '🏥', 1),
('Alimentacion', 'alimentacion', 'Dietas, piensos y nutricion', '🍽️', 2),
('Comportamiento', 'comportamiento', 'Educacion y conducta animal', '🧠', 3),
('Adopcion', 'adopcion', 'Animales en busca de hogar', '❤️', 4),
('Razas y cria', 'razas', 'Informacion sobre razas', '🐾', 5),
('Soporte tecnico', 'soporte', 'Ayuda con la plataforma', '🔧', 6);
