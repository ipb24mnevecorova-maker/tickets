<?php

class TicketService
{
    private PDO $pdo;

    public function __construct(private Database $db)
    {
        $this->pdo = $db->pdo();
    }

    public function releaseExpiredOrders(): void
    {
        $this->pdo->beginTransaction();
        try {
            $this->db->query(
                "UPDATE Orders
                 SET order_status = 'expired',
                     payment_status = IF(payment_status = 'unpaid', 'failed', payment_status)
                 WHERE order_status = 'pending' AND expires_at <= NOW()"
            );

            $this->db->query(
                "UPDATE ConcertSeats cs
                 JOIN Orders o ON o.id = cs.order_id
                 SET cs.status = 'available',
                     cs.held_until = NULL,
                     cs.order_id = NULL
                 WHERE cs.status = 'held'
                   AND (cs.held_until <= NOW() OR o.order_status IN ('expired', 'failed', 'cancelled'))"
            );

            $this->db->query(
                "DELETE t
                 FROM Tickets t
                 JOIN Orders o ON o.id = t.order_id
                 WHERE t.ticket_status = 'held'
                   AND o.order_status IN ('expired', 'failed', 'cancelled')"
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function findOrCreateCustomer(string $fullName, string $email, bool $manageTransaction = true): int
{
    $fullName = trim($fullName);
    $email = strtolower(trim($email));

    if ($fullName === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException("Please enter a valid full name and email address.");
    }

    $existing = $this->db->query(
        "SELECT id FROM Customers WHERE email = :email",
        ['email' => $email]
    )->fetch();

    if ($existing) {
        $this->db->query(
            "UPDATE Customers SET full_name = :full_name WHERE id = :id",
            ['full_name' => $fullName, 'id' => (int) $existing['id']]
        );
        return (int) $existing['id'];
    }

    $startedHere = $manageTransaction && !$this->pdo->inTransaction();
    if ($startedHere) {
        $this->pdo->beginTransaction();
    }

    try {
        try {
            $this->db->query(
                "INSERT INTO Customers (full_name, email) VALUES (:full_name, :email)",
                ['full_name' => $fullName, 'email' => $email]
            );
            $id = (int) $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            if ((int) ($e->errorInfo[1] ?? 0) !== 1062) {
                throw $e;
            }
            $id = (int) $this->db->query(
                "SELECT id FROM Customers WHERE email = :email FOR UPDATE",
                ['email' => $email]
            )->fetch()['id'];
        }

        if ($startedHere) {
            $this->pdo->commit();
        }
        return $id;
    } catch (Throwable $e) {
        if ($startedHere && $this->pdo->inTransaction()) {
            $this->pdo->rollBack();
        }
        throw $e;
    }
}

    public function getAllConcertsWithAvailability(): array
    {
        $this->releaseExpiredOrders();

        return $this->db->query(
            "SELECT
                c.id,
                c.name,
                c.artist,
                c.date_time,
                v.id AS venue_id,
                v.venue_name,
                v.location,
                v.type AS venue_type,
                v.capacity,
                o.organizer_name,
                COUNT(cs.id) AS total_seats,
                SUM(CASE WHEN cs.status = 'available' THEN 1 ELSE 0 END) AS available_seats,
                SUM(CASE WHEN cs.status = 'held' THEN 1 ELSE 0 END) AS held_seats,
                SUM(CASE WHEN cs.status = 'sold' THEN 1 ELSE 0 END) AS sold_seats
             FROM Concerts c
             JOIN Venue v ON v.id = c.venue_id
             JOIN Organizers o ON o.id = c.organizer_id
             LEFT JOIN ConcertSeats cs ON cs.concert_id = c.id
             GROUP BY c.id, c.name, c.artist, c.date_time, v.id, v.venue_name, v.location, v.type, v.capacity, o.organizer_name
             ORDER BY c.date_time ASC"
        )->fetchAll();
    }

    public function getConcertWithAvailability(int $concertId): ?array
    {
        $this->releaseExpiredOrders();

        $concert = $this->db->query(
            "SELECT
                c.id,
                c.name,
                c.artist,
                c.date_time,
                v.id AS venue_id,
                v.venue_name,
                v.location,
                v.type AS venue_type,
                v.capacity,
                o.organizer_name,
                COUNT(cs.id) AS total_seats,
                SUM(CASE WHEN cs.status = 'available' THEN 1 ELSE 0 END) AS available_seats,
                SUM(CASE WHEN cs.status = 'held' THEN 1 ELSE 0 END) AS held_seats,
                SUM(CASE WHEN cs.status = 'sold' THEN 1 ELSE 0 END) AS sold_seats
             FROM Concerts c
             JOIN Venue v ON v.id = c.venue_id
             JOIN Organizers o ON o.id = c.organizer_id
             LEFT JOIN ConcertSeats cs ON cs.concert_id = c.id
             WHERE c.id = :id
             GROUP BY c.id, c.name, c.artist, c.date_time, v.id, v.venue_name, v.location, v.type, v.capacity, o.organizer_name",
            ['id' => $concertId]
        )->fetch();

        return $concert ?: null;
    }

    public function getConcertSeats(int $concertId): array
    {
        $this->releaseExpiredOrders();

        return $this->db->query(
            "SELECT
                cs.id,
                cs.concert_id,
                cs.seat_id,
                cs.seat_label,
                cs.price,
                cs.status,
                cs.held_until,
                cs.order_id,
                o.order_status,
                o.payment_status
             FROM ConcertSeats cs
             LEFT JOIN Orders o ON o.id = cs.order_id
             WHERE cs.concert_id = :concert_id
             ORDER BY cs.id ASC",
            ['concert_id' => $concertId]
        )->fetchAll();
    }

    public function reserveSeatsForClient(string $fullName, string $email, int $concertId, array $seatIds): int
    {
        $seatIds = array_values(array_unique(array_filter(array_map('intval', $seatIds), fn($id) => $id > 0)));
        if (empty($seatIds)) {
            throw new InvalidArgumentException("Please select at least one seat.");
        }

        $this->releaseExpiredOrders();

        $this->pdo->beginTransaction();
        try {
            $customerId = $this->findOrCreateCustomer($fullName, $email, false);

            $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
            $params = array_merge([$concertId], $seatIds);

            $seats = $this->db->query(
                "SELECT id, concert_id, seat_label, price, status, held_until
                 FROM ConcertSeats
                 WHERE concert_id = ? AND id IN ($placeholders)
                 ORDER BY id ASC
                 FOR UPDATE",
                $params
            )->fetchAll();

            if (count($seats) !== count($seatIds)) {
                throw new RuntimeException("One or more selected seats do not exist for this concert.");
            }

            $totalAmount = 0.00;
            foreach ($seats as $seat) {
                if ($seat['status'] !== 'available') {
                    throw new SeatAlreadyTakenException("Seat \"{$seat['seat_label']}\" is already held or sold.");
                }
                $totalAmount += (float) $seat['price'];
            }

            $this->db->query(
                "INSERT INTO Orders (customer_id, order_status, payment_status, payment_reference, total_amount, created_at, expires_at, paid_at)
                 VALUES (:customer_id, 'pending', 'unpaid', NULL, :total_amount, NOW(), DATE_ADD(NOW(), INTERVAL 10 MINUTE), NULL)",
                [
                    'customer_id'  => $customerId,
                    'total_amount' => round($totalAmount, 2),
                ]
            );
            $orderId = (int) $this->pdo->lastInsertId();

            $updateSeat = $this->pdo->prepare(
                "UPDATE ConcertSeats
                 SET status = 'held',
                     held_until = DATE_ADD(NOW(), INTERVAL 10 MINUTE),
                     order_id = :order_id
                 WHERE id = :seat_id AND concert_id = :concert_id AND status = 'available'"
            );

            $insertTicket = $this->pdo->prepare(
                "INSERT INTO Tickets (order_id, concert_id, concert_seat_id, customer_id, seat, price, ticket_status, purchase_date)
                 VALUES (:order_id, :concert_id, :concert_seat_id, :customer_id, :seat, :price, 'held', NOW())"
            );

            foreach ($seats as $seat) {
                $updateSeat->execute([
                    'order_id'   => $orderId,
                    'seat_id'    => (int) $seat['id'],
                    'concert_id' => $concertId,
                ]);

                if ($updateSeat->rowCount() !== 1) {
                    throw new SeatAlreadyTakenException("Seat \"{$seat['seat_label']}\" was just taken.");
                }

                $insertTicket->execute([
                    'order_id'        => $orderId,
                    'concert_id'      => $concertId,
                    'concert_seat_id' => (int) $seat['id'],
                    'customer_id'     => $customerId,
                    'seat'            => $seat['seat_label'],
                    'price'           => $seat['price'],
                ]);
            }

            $this->pdo->commit();
            return $orderId;
        } catch (PDOException $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }

            $sqlState = $e->errorInfo[0] ?? null;
            $driverCode = $e->errorInfo[1] ?? null;
            if ($sqlState === '23000' && (int) $driverCode === 1062) {
                throw new SeatAlreadyTakenException("One of the selected seats was just taken.");
            }

            throw $e;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function markOrderPaid(int $orderId, ?string $paymentRef = null): bool
    {
        $this->releaseExpiredOrders();

        $this->pdo->beginTransaction();
        try {
            $order = $this->db->query(
                "SELECT id, order_status, payment_status, expires_at
                 FROM Orders
                 WHERE id = :id
                 FOR UPDATE",
                ['id' => $orderId]
            )->fetch();

            if (!$order) {
                $this->pdo->rollBack();
                return false;
            }

            if ($order['order_status'] === 'paid' && $order['payment_status'] === 'paid') {
                $this->pdo->commit();
                return true;
            }

            if ($order['order_status'] !== 'pending' || strtotime($order['expires_at']) <= time()) {
                $this->pdo->rollBack();
                $this->releaseExpiredOrders();
                return false;
            }

            $ref = $paymentRef ?: ('PAY-' . strtoupper(bin2hex(random_bytes(4))));

            $this->db->query(
                "UPDATE Orders
                 SET order_status = 'paid',
                     payment_status = 'paid',
                     payment_reference = :ref,
                     paid_at = NOW()
                 WHERE id = :id",
                ['ref' => $ref, 'id' => $orderId]
            );

            $this->db->query(
                "UPDATE ConcertSeats
                 SET status = 'sold',
                     held_until = NULL
                 WHERE order_id = :order_id",
                ['order_id' => $orderId]
            );

            $this->db->query(
                "UPDATE Tickets
                 SET ticket_status = 'issued',
                     purchase_date = NOW()
                 WHERE order_id = :order_id",
                ['order_id' => $orderId]
            );

            $this->pdo->commit();
            return true;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function releaseOrder(int $orderId, string $newStatus = 'cancelled'): void
    {
        if (!in_array($newStatus, ['failed', 'cancelled', 'expired'], true)) {
            throw new InvalidArgumentException("Invalid order status.");
        }

        $paymentStatus = $newStatus === 'cancelled' ? 'unpaid' : 'failed';

        $this->pdo->beginTransaction();
        try {
            $this->db->query(
                "UPDATE Orders
                 SET order_status = :order_status,
                     payment_status = :payment_status
                 WHERE id = :id AND order_status = 'pending'",
                [
                    'order_status'   => $newStatus,
                    'payment_status' => $paymentStatus,
                    'id'             => $orderId,
                ]
            );

            $this->db->query(
                "UPDATE ConcertSeats
                 SET status = 'available',
                     held_until = NULL,
                     order_id = NULL
                 WHERE order_id = :order_id AND status = 'held'",
                ['order_id' => $orderId]
            );

            $this->db->query(
                "DELETE t
                 FROM Tickets t
                 JOIN Orders o ON o.id = t.order_id
                 WHERE o.id = :id AND o.order_status IN ('expired', 'failed', 'cancelled')",
                ['id' => $orderId]
            );

            $this->pdo->commit();
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function getOrder(int $orderId): ?array
    {
        $this->releaseExpiredOrders();

        $order = $this->db->query(
            "SELECT o.*, c.full_name, c.email
             FROM Orders o
             JOIN Customers c ON c.id = o.customer_id
             WHERE o.id = :id",
            ['id' => $orderId]
        )->fetch();

        if (!$order) {
            return null;
        }

        $order['tickets'] = $this->db->query(
            "SELECT t.id AS ticket_id, t.seat, t.price, t.ticket_status, t.purchase_date,
                    co.name AS concert_name, co.artist, co.date_time
             FROM Tickets t
             JOIN Concerts co ON co.id = t.concert_id
             WHERE t.order_id = :order_id
             ORDER BY t.id ASC",
            ['order_id' => $orderId]
        )->fetchAll();

        return $order;
    }

    public function createOrganizer(string $name): int
    {
        $name = trim($name);
        if ($name === '') {
            throw new InvalidArgumentException("Organizer name is required.");
        }

        $this->pdo->beginTransaction();
        try {
            $this->db->query(
                "INSERT INTO Organizers (organizer_name) VALUES (:name)",
                ['name' => $name]
            );
            $id = (int) $this->pdo->lastInsertId();
            $this->pdo->commit();
            return $id;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function createVenueWithSeats(
        string $venueName,
        string $location,
        string $type,
        int $capacity,
        string $section = 'Main',
        int $rowsCount = 3,
        int $seatsPerRow = 10
    ): int {
        $venueName = trim($venueName);
        $location = trim($location);
        $type = trim($type);
        $section = trim($section) !== '' ? trim($section) : 'Main';

        if ($venueName === '' || $location === '' || $type === '' || $capacity <= 0) {
            throw new InvalidArgumentException("All venue fields are required and capacity must be positive.");
        }
        if ($rowsCount < 1 || $rowsCount > 26 || $seatsPerRow < 1 || $seatsPerRow > 100) {
            throw new InvalidArgumentException("Rows must be 1–26 and seats per row 1–100.");
        }

        $this->pdo->beginTransaction();
        try {
            $this->db->query(
                "INSERT INTO Venue (venue_name, location, type, capacity)
                 VALUES (:venue_name, :location, :type, :capacity)",
                [
                    'venue_name' => $venueName,
                    'location'   => $location,
                    'type'       => $type,
                    'capacity'   => $capacity,
                ]
            );
            $venueId = (int) $this->pdo->lastInsertId();

            $insertSeat = $this->pdo->prepare(
                "INSERT INTO Seats (venue_id, section, row_label, seat_number)
                 VALUES (:venue_id, :section, :row_label, :seat_number)"
            );

            for ($r = 0; $r < $rowsCount; $r++) {
                $rowLabel = chr(65 + $r);
                for ($s = 1; $s <= $seatsPerRow; $s++) {
                    $insertSeat->execute([
                        'venue_id'    => $venueId,
                        'section'     => $section,
                        'row_label'   => $rowLabel,
                        'seat_number' => $s,
                    ]);
                }
            }

            $this->pdo->commit();
            return $venueId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function createConcertWithSeats(
        int $organizerId,
        int $venueId,
        string $name,
        string $artist,
        string $dateTime,
        float $ticketPrice = 30.00
    ): int {
        $name = trim($name);
        $artist = trim($artist);
        $formattedDate = str_replace('T', ' ', trim($dateTime));
        if (strlen($formattedDate) === 16) {
            $formattedDate .= ':00';
        }

        if ($organizerId <= 0 || $venueId <= 0 || $name === '' || $artist === '' || $formattedDate === '') {
            throw new InvalidArgumentException("All concert fields are required.");
        }
        if ($ticketPrice < 0) {
            throw new InvalidArgumentException("Ticket price cannot be negative.");
        }

        $this->pdo->beginTransaction();
        try {
            $this->db->query(
                "INSERT INTO Concerts (organizer_id, venue_id, name, artist, date_time)
                 VALUES (:organizer_id, :venue_id, :name, :artist, :date_time)",
                [
                    'organizer_id' => $organizerId,
                    'venue_id'     => $venueId,
                    'name'         => $name,
                    'artist'       => $artist,
                    'date_time'    => $formattedDate,
                ]
            );
            $concertId = (int) $this->pdo->lastInsertId();

            $venueSeats = $this->db->query(
                "SELECT id, row_label, seat_number FROM Seats WHERE venue_id = :venue_id ORDER BY id ASC",
                ['venue_id' => $venueId]
            )->fetchAll();

            $insertConcertSeat = $this->pdo->prepare(
                "INSERT INTO ConcertSeats (concert_id, seat_id, seat_label, price, status, held_until, order_id)
                 VALUES (:concert_id, :seat_id, :seat_label, :price, 'available', NULL, NULL)"
            );

            foreach ($venueSeats as $vs) {
                $insertConcertSeat->execute([
                    'concert_id' => $concertId,
                    'seat_id'    => (int) $vs['id'],
                    'seat_label' => "Row {$vs['row_label']}, Seat {$vs['seat_number']}",
                    'price'      => round($ticketPrice, 2),
                ]);
            }

            $this->pdo->commit();
            return $concertId;
        } catch (Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $e;
        }
    }

    public function getRecentOrders(int $limit = 15): array
    {
        $this->releaseExpiredOrders();

        return $this->db->query(
            "SELECT o.*, c.full_name, c.email,
                    GROUP_CONCAT(t.seat ORDER BY t.id SEPARATOR '; ') AS seats_list
             FROM Orders o
             JOIN Customers c ON c.id = o.customer_id
             LEFT JOIN Tickets t ON t.order_id = o.id
             GROUP BY o.id, o.customer_id, o.order_status, o.payment_status, o.payment_reference,
                      o.total_amount, o.created_at, o.expires_at, o.paid_at, c.full_name, c.email
             ORDER BY o.id DESC
             LIMIT " . max(1, (int) $limit)
        )->fetchAll();
    }
}

class SeatAlreadyTakenException extends RuntimeException {}