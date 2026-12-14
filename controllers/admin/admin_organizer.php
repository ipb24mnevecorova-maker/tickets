<?php
$adminAuth->requireLogin();

if (!$adminAuth->verifyCsrf($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    $_SESSION['flash_error'] = "Invalid security token. Please try again.";
    header("Location: /admin");
    exit();
}

try {
    $ticketService->createOrganizer((string) ($_POST['organizer_name'] ?? ''));
    $_SESSION['flash_notice'] = "Organizer added.";
} catch (Throwable $e) {
    $_SESSION['flash_error'] = $e->getMessage();
}

header("Location: /admin");
exit(); 