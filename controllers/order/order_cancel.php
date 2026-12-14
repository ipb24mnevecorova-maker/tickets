<?php

$orderId = (int) ($_POST['order_id'] ?? 0);
$ticketService->releaseOrder($orderId, 'cancelled');
$_SESSION['flash_notice'] = "Order cancelled and seats released.";

header("Location: /order?id=" . $orderId);
exit();