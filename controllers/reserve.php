<?php

$concertId = (int) ($_POST['concert_id'] ?? 0);
$fullName  = (string) ($_POST['full_name'] ?? '');
$email     = (string) ($_POST['email'] ?? '');
$seatIds   = $_POST['seat_ids'] ?? [];

$_SESSION['old_customer'] = [
    'full_name' => $fullName,
    'email'     => $email,
];

try {
    $orderId = $ticketService->reserveSeatsForClient($fullName, $email, $concertId, (array) $seatIds);
    unset($_SESSION['old_customer']);
    $_SESSION['flash_notice'] = "Seats reserved! Order #$orderId is pending payment.";
    header("Location: /order?id=" . $orderId);
    exit();
} catch (SeatAlreadyTakenException $e) {
    http_response_code(409);
    $_SESSION['flash_error'] = $e->getMessage();
    header("Location: /concert?id=" . $concertId);
    exit();
} catch (Throwable $e) {
    http_response_code(400);
    $_SESSION['flash_error'] = $e->getMessage();
    header("Location: /concert?id=" . $concertId);
    exit();
}