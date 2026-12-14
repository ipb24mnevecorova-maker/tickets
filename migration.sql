DROP TABLE IF EXISTS Tickets;
DROP TABLE IF EXISTS ConcertSeats;
DROP TABLE IF EXISTS Orders;
DROP TABLE IF EXISTS Concerts;
DROP TABLE IF EXISTS Seats;
DROP TABLE IF EXISTS Customers;
DROP TABLE IF EXISTS Venue;
DROP TABLE IF EXISTS Organizers;

CREATE TABLE Organizers (
  id int AUTO_INCREMENT PRIMARY KEY,
  organizer_name varchar(50) NOT NULL
);

CREATE TABLE Venue (  
  id int AUTO_INCREMENT PRIMARY KEY,  
  venue_name varchar(50) NOT NULL,  
  location varchar(50) NOT NULL,  
  type varchar(50) NOT NULL,  
  capacity int NOT NULL CHECK (capacity > 0)
);

CREATE TABLE Seats (
  id int AUTO_INCREMENT PRIMARY KEY,
  venue_id int NOT NULL,
  section varchar(20) NOT NULL,
  row_label varchar(10) NOT NULL,
  seat_number int NOT NULL,
  FOREIGN KEY (venue_id) REFERENCES Venue(id),
  UNIQUE (venue_id, section, row_label, seat_number)
);

CREATE TABLE Customers (  
  id int AUTO_INCREMENT PRIMARY KEY,  
  full_name varchar(50) NOT NULL,  
  email varchar(50) NOT NULL UNIQUE
);

CREATE TABLE Concerts (  
  id int AUTO_INCREMENT PRIMARY KEY,  
  organizer_id int NOT NULL,
  venue_id int NOT NULL,
  name varchar(50) NOT NULL,   
  artist varchar(50) NOT NULL,    
  date_time timestamp NOT NULL,
  FOREIGN KEY (venue_id) REFERENCES Venue(id),
  FOREIGN KEY (organizer_id) REFERENCES Organizers(id)
);

CREATE TABLE Orders (
  id int AUTO_INCREMENT PRIMARY KEY,
  customer_id int NOT NULL,
  order_status ENUM('pending', 'paid', 'failed', 'cancelled', 'expired') NOT NULL,
  payment_status ENUM('unpaid', 'authorized', 'paid', 'failed', 'refunded') NOT NULL,
  payment_reference varchar(100) NULL,
  total_amount decimal(10, 2) NOT NULL,
  created_at timestamp NOT NULL,
  expires_at timestamp NOT NULL,
  paid_at timestamp NULL,
  FOREIGN KEY (customer_id) REFERENCES Customers(id)
);

CREATE TABLE ConcertSeats (
  id int AUTO_INCREMENT PRIMARY KEY,
  concert_id int NOT NULL,
  seat_id int NOT NULL,
  seat_label varchar(50) NOT NULL,
  price decimal(10, 2) NOT NULL,
  status ENUM('available', 'held', 'sold') NOT NULL,
  held_until timestamp NULL,
  order_id int NULL,
  FOREIGN KEY (concert_id) REFERENCES Concerts(id),
  FOREIGN KEY (seat_id) REFERENCES Seats(id),
  FOREIGN KEY (order_id) REFERENCES Orders(id),
  UNIQUE (concert_id, seat_id),
  INDEX (concert_id, status)
);

CREATE TABLE Tickets (  
  id int AUTO_INCREMENT PRIMARY KEY,     
  order_id int NOT NULL,
  concert_id int NOT NULL,
  concert_seat_id int NOT NULL,
  customer_id int NOT NULL,
  seat varchar(50) NOT NULL,  
  price decimal(10, 2) NOT NULL,
  ticket_status ENUM('held', 'issued', 'cancelled', 'refunded') NOT NULL,
  purchase_date timestamp NOT NULL,
  FOREIGN KEY (order_id) REFERENCES Orders(id),
  FOREIGN KEY (concert_id) REFERENCES Concerts(id),
  FOREIGN KEY (concert_seat_id) REFERENCES ConcertSeats(id),
  FOREIGN KEY (customer_id) REFERENCES Customers(id),
  UNIQUE (concert_seat_id)
);

INSERT INTO Organizers (id, organizer_name) VALUES
(1, 'Northern Lights'),
(2, 'Peaks'),
(3, 'The Loud Ones'),
(4, 'Lillies'),
(5, 'Static');

INSERT INTO Venue (id, venue_name, location, type, capacity) VALUES
(1, 'Central Hall', 'Riga, Brivibas 10', 'hall', 1200),
(2, 'Harbor Arena', 'Riga, Ostas iela 5', 'arena', 8000),
(3, 'Old Town Club', 'Riga, Kalku iela 3', 'club', 300),
(4, 'Green Park Stage', 'Jurmala, Parka iela 1', 'open air', 5000),
(5, 'Riverside Theatre', 'Riga, Daugavas krastmala 2','theatre', 650);

INSERT INTO Seats (id, venue_id, section, row_label, seat_number) VALUES
(1, 1, 'Main', 'A', 1),
(2, 1, 'Main', 'A', 2),
(3, 1, 'Main', 'A', 3),
(4, 1, 'Main', 'A', 4),
(5, 2, 'Main', 'B', 1),
(6, 2, 'Main', 'B', 2),
(7, 2, 'Main', 'B', 3),
(8, 2, 'Main', 'B', 4),
(9, 3, 'Main', 'C', 1),
(10, 3, 'Main', 'C', 2),
(11, 3, 'Main', 'C', 3),
(12, 3, 'Main', 'C', 4),
(13, 4, 'Main', 'A', 1),
(14, 4, 'Main', 'A', 2),
(15, 5, 'Main', 'A', 1),
(16, 5, 'Main', 'A', 2),
(17, 5, 'Main', 'A', 3),
(18, 5, 'Main', 'A', 4);

INSERT INTO Concerts (id, organizer_id, name, artist, venue_id, date_time) VALUES
(1, 2, 'Winter Lights', 'Northern Echo', 1, '2027-01-15 19:00:00'),
(2, 3, 'Night Drive Tour', 'The Paper Foxes', 2, '2027-02-20 20:00:00'),
(3, 4, 'Small Room Live', 'Mira Lind', 3, '2027-03-05 21:00:00'),
(4, 5, 'Summer Opening', 'Sunset Static', 4, '2027-06-12 18:00:00'),
(5, 1, 'Quiet Evenings', 'Elm & Ash', 5, '2027-04-09 19:30:00');

INSERT INTO Customers (id, full_name, email) VALUES
(1, 'Anna Berzina', 'anna.b@example.com'),
(2, 'Janis Ozols', 'janis.o@example.com'),
(3, 'Liene Kalnina', 'liene.k@example.com'),
(4, 'Peteris Liepa', 'peteris.l@example.com'),
(5, 'Maija Sproge', 'maija.s@example.com');

INSERT INTO Orders (id, customer_id, order_status, payment_status, payment_reference, total_amount, created_at, expires_at, paid_at) VALUES
(1, 1, 'paid', 'paid', 'PAY-001', 60.00, '2026-11-20 14:35:00', '2026-11-20 14:50:00', '2026-11-20 14:37:00'),
(2, 2, 'paid', 'paid', 'PAY-002', 45.00, '2026-11-22 09:10:00', '2026-11-22 09:25:00', '2026-11-22 09:12:00'),
(3, 3, 'pending', 'unpaid', NULL, 20.00, '2026-11-23 18:02:00', '2026-11-23 18:17:00', NULL),
(4, 5, 'paid', 'paid', 'PAY-004', 35.00, '2026-11-25 20:45:00', '2026-11-25 21:00:00', '2026-11-25 20:47:00');

INSERT INTO ConcertSeats (id, concert_id, seat_id, seat_label, price, status, held_until, order_id) VALUES
(1, 1, 1, 'Row A, Seat 1', 30.00, 'available', NULL, NULL),
(2, 1, 2, 'Row A, Seat 2', 30.00, 'sold', NULL, 1),
(3, 1, 3, 'Row A, Seat 3', 30.00, 'sold', NULL, 1),
(4, 1, 4, 'Row A, Seat 4', 30.00, 'available', NULL, NULL),
(5, 2, 5, 'Row B, Seat 1', 45.00, 'available', NULL, NULL),
(6, 2, 6, 'Row B, Seat 2', 45.00, 'available', NULL, NULL),
(7, 2, 7, 'Row B, Seat 3', 45.00, 'sold', NULL, 2),
(8, 2, 8, 'Row B, Seat 4', 45.00, 'available', NULL, NULL),
(9, 3, 9, 'Row C, Seat 1', 20.00, 'held', '2026-11-23 18:17:00', 3),
(10, 3, 10, 'Row C, Seat 2', 20.00, 'available', NULL, NULL),
(11, 3, 11, 'Row C, Seat 3', 20.00, 'available', NULL, NULL),
(12, 3, 12, 'Row C, Seat 4', 20.00, 'available', NULL, NULL),
(13, 4, 13, 'Row A, Seat 1', 30.00, 'available', NULL, NULL),
(14, 4, 14, 'Row A, Seat 2', 30.00, 'available', NULL, NULL),
(15, 5, 15, 'Row A, Seat 1', 35.00, 'available', NULL, NULL),
(16, 5, 16, 'Row A, Seat 2', 35.00, 'available', NULL, NULL),
(17, 5, 17, 'Row A, Seat 3', 35.00, 'available', NULL, NULL),
(18, 5, 18, 'Row A, Seat 4', 35.00, 'sold', NULL, 4);

INSERT INTO Tickets (id, order_id, concert_id, concert_seat_id, customer_id, seat, price, ticket_status, purchase_date) VALUES
(1, 1, 1, 2, 1, 'Row A, Seat 2', 30.00, 'issued', '2026-11-20 14:35:00'),
(2, 1, 1, 3, 1, 'Row A, Seat 3', 30.00, 'issued', '2026-11-20 14:35:00'),
(3, 2, 2, 7, 2, 'Row B, Seat 3', 45.00, 'issued', '2026-11-22 09:10:00'),
(4, 3, 3, 9, 3, 'Row C, Seat 1', 20.00, 'held', '2026-11-23 18:02:00'),
(5, 4, 5, 18, 5, 'Row A, Seat 4', 35.00, 'issued', '2026-11-25 20:45:00');