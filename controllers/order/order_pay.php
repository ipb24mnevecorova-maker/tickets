<?php

$orderId = (int) ($_POST['order_id'] ?? 0);
$action  = $_POST['action'] ?? 'pay';

if ($action === 'fail') {
    $ticketService->releaseOrder($orderId, 'failed');
    $_SESSION['flash_error'] = "Payment failed. Reserved seats have been released.";
} else {
    $paid = $ticketService->markOrderPaid($orderId);
    if ($paid) {
        $_SESSION['flash_notice'] = "Payment confirmed. Tickets have been issued.";
    } else {
        $_SESSION['flash_error'] = "Payment could not be completed because the order expired or is no longer pending.";
    }
}

header("Location: /order?id=" . $orderId);
exit();