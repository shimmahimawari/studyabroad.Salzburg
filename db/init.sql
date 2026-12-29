SET NAMES utf8mb4;

CREATE TABLE posts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  type ENUM('diary', 'article', 'travel') NOT NULL,
  title VARCHAR(100) NOT NULL,
  body TEXT NOT NULL,
  image VARCHAR(255),
  post_date DATE NOT NULL
  end_date DATE NULL
);

CREATE TABLE countries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  sort_order INT NOT NULL DEFAULT 0,
  visited_on DATE
);