<?php
$adminAuth->requireLogin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$adminAuth->verifyCsrf($_POST['csrf_token'] ?? null)) {
        http_response_code(403);
        echo "Invalid CSRF token.";
        exit();
    }
    $adminAuth->logout();
}

header("Location: /admin/login");
exit();