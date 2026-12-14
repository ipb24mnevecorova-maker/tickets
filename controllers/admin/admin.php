<?php
$adminAuth->requireLogin();

$concerts = $ticketService->getAllConcertsWithAvailability();
$organizers = $db->query("SELECT * FROM Organizers ORDER BY organizer_name ASC")->fetchAll();
$venues = $db->query(
    "SELECT v.*, COUNT(s.id) AS configured_seats
     FROM Venue v
     LEFT JOIN Seats s ON s.venue_id = v.id
     GROUP BY v.id, v.venue_name, v.location, v.type, v.capacity
     ORDER BY v.venue_name ASC"
)->fetchAll();
$recentOrders = $ticketService->getRecentOrders(15);

$error = $_SESSION['flash_error'] ?? null;
$notice = $_SESSION['flash_notice'] ?? null;
unset($_SESSION['flash_error'], $_SESSION['flash_notice']);

require "views/admin/admin.view.php";