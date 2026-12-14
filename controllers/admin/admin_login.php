<?php

if ($adminAuth->isLoggedIn()) {
    header("Location: /admin");
    exit();
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = (string) ($_POST['username'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($adminAuth->attemptLogin($username, $password)) {
        $redirect = $_SESSION['admin_redirect_after_login'] ?? '/admin';
        unset($_SESSION['admin_redirect_after_login']);

        // Allow only relative local paths to prevent open redirects
        if (!is_string($redirect) || !str_starts_with($redirect, '/') || str_starts_with($redirect, '//')) {
            $redirect = '/admin';
        }

        header("Location: " . $redirect);
        exit();
    }

    $error = "Invalid username or password.";
}

require "views/admin/admin_login.view.php";