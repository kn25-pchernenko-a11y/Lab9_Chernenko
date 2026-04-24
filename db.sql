CREATE DATABASE IF NOT EXISTS hotel_booking
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE hotel_booking;

DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS rooms;

CREATE TABLE rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  capacity INT NOT NULL,
  status ENUM('Ready', 'Cleanup', 'Dirty') NOT NULL DEFAULT 'Ready'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  room_id INT NOT NULL,
  guest_name VARCHAR(120) NOT NULL,
  start_date DATE NOT NULL,
  end_date DATE NOT NULL,
  status ENUM('New', 'Confirmed', 'Arrived', 'CheckedOut', 'Expired') NOT NULL DEFAULT 'New',
  paid TINYINT UNSIGNED NOT NULL DEFAULT 0,
  note TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_bookings_room FOREIGN KEY (room_id) REFERENCES rooms(id)
    ON DELETE CASCADE ON UPDATE CASCADE,
  INDEX idx_room_dates (room_id, start_date, end_date),
  INDEX idx_dates (start_date, end_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO rooms (name, capacity, status) VALUES
('Room 1', 2, 'Dirty'),
('Room 2', 2, 'Cleanup'),
('Room 3', 2, 'Ready'),
('Room 4', 4, 'Ready'),
('Room 5', 1, 'Ready');

INSERT INTO bookings (room_id, guest_name, start_date, end_date, status, paid, note) VALUES
(1, 'Mrs. García', '2017-01-04', '2017-01-12', 'Arrived', 0, 'Early check-in'),
(2, 'Mr. Jones', '2017-01-01', '2017-01-06', 'CheckedOut', 100, NULL),
(2, 'Mr. Schwartz', '2017-01-06', '2017-01-12', 'Confirmed', 50, NULL),
(3, 'Mr. Gray', '2017-01-03', '2017-01-11', 'Expired', 0, NULL),
(4, 'Mrs. Nguyen', '2017-01-09', '2017-01-15', 'New', 0, NULL);
