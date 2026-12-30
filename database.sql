-- Barber Shop Booking Management System database
CREATE DATABASE IF NOT EXISTS barbershop CHARACTER SET utf8mb4;
USE barbershop;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  first_name VARCHAR(50) NOT NULL,
  last_name VARCHAR(50) NOT NULL,
  sex ENUM('Male','Female') NOT NULL,
  username VARCHAR(30) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  picture VARCHAR(100) DEFAULT NULL,
  user_type ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
  status ENUM('active','not active') NOT NULL DEFAULT 'active',
  remember_token VARCHAR(64) DEFAULT NULL
);

CREATE TABLE services (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  price DECIMAL(8,2) NOT NULL,
  duration INT NOT NULL,
  description TEXT NOT NULL
);

CREATE TABLE barbers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  specialty VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  photo VARCHAR(100) DEFAULT NULL
);

CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  service_id INT NOT NULL,
  barber_id INT NOT NULL,
  booking_date DATE NOT NULL,
  booking_time TIME NOT NULL,
  status ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
  FOREIGN KEY (barber_id) REFERENCES barbers(id) ON DELETE CASCADE
);

-- Public pages shown in the horizontal navigation
CREATE TABLE pages (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(60) NOT NULL,
  content TEXT NOT NULL
);

-- Boxes shown in the left sidebar
CREATE TABLE sidebar (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(60) NOT NULL,
  content TEXT NOT NULL
);

-- Header and footer text
CREATE TABLE settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  site_name VARCHAR(100) NOT NULL,
  tagline VARCHAR(150) NOT NULL,
  footer VARCHAR(150) NOT NULL
);

INSERT INTO users (first_name,last_name,sex,username,password,phone,email,user_type,status) VALUES
('System','Admin','Male','admin','$2y$10$WTfhjpP5qgWrS0SP41yU4el3Bq3MFGgPwsKozZVMluyskcOeIgkUa','610000000','admin@barbershop.com','admin','active');
INSERT INTO services (name,price,duration,description) VALUES
('Haircut',5.00,30,'Classic or modern haircut.'),
('Beard Trim',3.00,15,'Shape and trim your beard.'),
('Hair + Beard',7.00,45,'Full grooming package.'),
('Kids Cut',4.00,25,'Haircut for children.');
INSERT INTO barbers (name,specialty,phone) VALUES
('Ahmed Ali','Fade specialist','611111111'),
('Yusuf Hassan','Beard styling','612222222');
INSERT INTO pages (title,content) VALUES
('Home','Welcome to our barber shop. Choose a service, pick a barber and book your time online.'),
('About','We are a modern barber shop focused on clean work and on-time service.'),
('Contact','Location: Mogadishu, Somalia. Phone: 610000000.');
INSERT INTO sidebar (title,content) VALUES
('Opening Hours','Saturday - Thursday: 8:00 AM - 9:00 PM\nFriday: 2:00 PM - 9:00 PM'),
('Offer','Book Hair + Beard and save $1.');
INSERT INTO settings (site_name,tagline,footer) VALUES
('Barber Shop Booking Management System','Look sharp, book online','Copyright 2026 Barber Shop. All rights reserved.');
