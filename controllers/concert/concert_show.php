<?php

$concertId = (int) ($_GET['id'] ?? 0);
$concert = $ticketService->getConcertWithAvailability($concertId);

if (!$concert) {
    http_response_code(404);
    require "controllers/404.php";
    exit();
}

$seats = $ticketService->getConcertSeats($concertId);

$error = $_SESSION['flash_error'] ?? null;
$notice = $_SESSION['flash_notice'] ?? null;
$oldCustomer = $_SESSION['old_customer'] ?? ['full_name' => '', 'email' => ''];
unset($_SESSION['flash_error'], $_SESSION['flash_notice'], $_SESSION['old_customer']);

require "views/concert/concert_show.view.php";