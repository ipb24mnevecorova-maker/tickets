<?php
$adminAuth->requireLogin();

if (!$adminAuth->verifyCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    $_SESSION['flash_error'] = "Invalid security token. Please try again.";
    header("Location: /admin");
    exit();
}

try {
    $ticketService->createVenueWithSeats(
        (string) ($_POST['venue_name'] ?? ''),
        (string) ($_POST['location'] ?? ''),
        (string) ($_POST['type'] ?? ''),
        (int) ($_POST['capacity'] ?? 0),
        (string) ($_POST['section'] ?? 'Main'),
        (int) ($_POST['rows_count'] ?? 3),
        (int) ($_POST['seats_per_row'] ?? 10)
    );
    $_SESSION['flash_notice'] = "Venue and seating layout added.";
} catch (Throwable $e) {
    $_SESSION['flash_error'] = $e->getMessage();
}

header("Location: /admin");
exit();