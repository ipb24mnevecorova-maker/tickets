<?php

$orderId = (int) ($_GET['id'] ?? 0);
$order = $ticketService->getOrder($orderId);

if (!$order) {
    http_response_code(404);
    require "controllers/404.php";
    exit();
}

$error = $_SESSION['flash_error'] ?? null;
$notice = $_SESSION['flash_notice'] ?? null;
unset($_SESSION['flash_error'], $_SESSION['flash_notice']);

require "views/order/order_show.view.php";