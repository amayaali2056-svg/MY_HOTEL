CREATE DATABASE IF NOT EXISTS grand_luxury_hotel CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE grand_luxury_hotel;

SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS guests;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users (
 id INT AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(120) NOT NULL,
 email VARCHAR(190) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role ENUM('admin','manager','receptionist','accountant','staff') NOT NULL DEFAULT 'staff',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE rooms (
 id INT AUTO_INCREMENT PRIMARY KEY,
 room_number VARCHAR(20) NOT NULL UNIQUE,
 room_type VARCHAR(60) NOT NULL,
 floor INT NOT NULL DEFAULT 1,
 price_per_night DECIMAL(10,2) NOT NULL DEFAULT 0,
 capacity INT NOT NULL DEFAULT 2,
 status ENUM('available','occupied','reserved','cleaning','maintenance') NOT NULL DEFAULT 'available',
 description TEXT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE guests (
 id INT AUTO_INCREMENT PRIMARY KEY,
 full_name VARCHAR(160) NOT NULL,
 phone VARCHAR(40) NOT NULL,
 email VARCHAR(190) NULL,
 nationality VARCHAR(80) NULL,
 identity_number VARCHAR(100) NULL,
 address VARCHAR(255) NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE bookings (
 id INT AUTO_INCREMENT PRIMARY KEY,
 guest_id INT NOT NULL,
 room_id INT NOT NULL,
 check_in DATE NOT NULL,
 check_out DATE NOT NULL,
 number_of_guests INT NOT NULL DEFAULT 1,
 total_amount DECIMAL(10,2) NOT NULL,
 status ENUM('confirmed','checked_in','checked_out','cancelled') NOT NULL DEFAULT 'confirmed',
 created_by INT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_booking_guest FOREIGN KEY (guest_id) REFERENCES guests(id),
 CONSTRAINT fk_booking_room FOREIGN KEY (room_id) REFERENCES rooms(id),
 CONSTRAINT fk_booking_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
 INDEX idx_booking_dates (room_id,check_in,check_out,status)
) ENGINE=InnoDB;

CREATE TABLE payments (
 id INT AUTO_INCREMENT PRIMARY KEY,
 booking_id INT NOT NULL,
 amount DECIMAL(10,2) NOT NULL,
 method ENUM('Cash','Mobile Money','Bank Transfer','Card','Other') NOT NULL DEFAULT 'Cash',
 received_by INT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_payment_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
 CONSTRAINT fk_payment_user FOREIGN KEY (received_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Demo administrator. Password is "password".
INSERT INTO users(name,email,password_hash,role) VALUES
('Hotel Administrator','admin@grandhotel.test','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin');

INSERT INTO rooms(room_number,room_type,floor,price_per_night,capacity,status,description) VALUES
('101','Standard',1,45,2,'available','Comfortable standard room'),
('102','Deluxe',1,75,2,'available','Deluxe room with city view'),
('201','Executive',2,110,2,'available','Executive business room'),
('202','Family',2,140,4,'available','Spacious family accommodation'),
('301','Suite',3,220,3,'maintenance','Luxury suite - maintenance demo');

INSERT INTO guests(full_name,phone,email,nationality,address) VALUES
('Ahmed Hassan','+252 61 000 0001','ahmed@example.com','Somali','Mogadishu'),
('Amina Ali','+252 61 000 0002','amina@example.com','Somali','Hargeisa');
