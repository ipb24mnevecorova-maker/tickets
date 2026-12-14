<?php

class AdminAuth
{
    private const SESSION_KEY = 'admin_authenticated';
    private const CSRF_KEY = 'admin_csrf_token';

    public function __construct(
        private string $adminUsername,
        private string $adminPasswordHash
    ) {}

    public function isLoggedIn(): bool
    {
        return !empty($_SESSION[self::SESSION_KEY]);
    }

    public function requireLogin(): void
    {
        if (!$this->isLoggedIn()) {
            $_SESSION['admin_redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? '/admin';
            header("Location: /admin/login");
            exit();
        }
    }

    public function attemptLogin(string $username, string $password): bool
    {
        $userOk = hash_equals($this->adminUsername, trim($username));
        $passOk = password_verify($password, $this->adminPasswordHash);

        if ($userOk && $passOk) {
            session_regenerate_id(true);
            $_SESSION[self::SESSION_KEY] = true;
            return true;
        }

        return false;
    }

    public function logout(): void
    {
        unset($_SESSION[self::SESSION_KEY], $_SESSION[self::CSRF_KEY]);
        session_regenerate_id(true);
    }

    public function csrfToken(): string
    {
        if (empty($_SESSION[self::CSRF_KEY])) {
            $_SESSION[self::CSRF_KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::CSRF_KEY];
    }

    public function verifyCsrf(?string $token): bool
    {
        if (empty($token) || empty($_SESSION[self::CSRF_KEY])) {
            return false;
        }
        return hash_equals($_SESSION[self::CSRF_KEY], $token);
    }
}