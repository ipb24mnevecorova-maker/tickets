<?php
$adminAuth->requireLogin();

if (!$adminAuth->verifyCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    $_SESSION['flash_error'] = "Invalid security token. Please try again.";
    header("Location: /admin");
    exit();
}

try {
    $ticketService->createConcertWithSeats(
        (int) ($_POST['organizer_id'] ?? 0),
        (int) ($_POST['venue_id'] ?? 0),
        (string) ($_POST['name'] ?? ''),
        (string) ($_POST['artist'] ?? ''),
        (string) ($_POST['date_time'] ?? ''),
        (float) ($_POST['ticket_price'] ?? 30.00)
    );
    $_SESSION['flash_notice'] = "Concert created and seats opened for sale.";
} catch (Throwable $e) {
    $_SESSION['flash_error'] = $e->getMessage();
}

header("Location: /admin");
exit();