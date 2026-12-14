<?php
$isAdmin = isset($adminAuth) && $adminAuth->isLoggedIn();
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
?>
<header class="navbar">
  <div class="container navbar-inner">
    <a class="brand" href="/">Ticket<span>Hub</span></a>
    <nav class="nav-links">
      <a href="/" class="<?= $currentPath === '/' ? 'active' : '' ?>">Concerts</a>
      <?php if ($isAdmin): ?>
        <a href="/admin" class="<?= $currentPath === '/admin' ? 'active' : '' ?>">Admin</a>
        <form method="POST" action="/admin/logout" class="inline-form">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($adminAuth->csrfToken()) ?>">
          <button type="submit" class="btn btn-ghost btn-sm">Log out</button>
        </form>
      <?php else: ?>
        <a href="/admin/login" class="<?= $currentPath === '/admin/login' ? 'active' : '' ?>">Admin login</a>
      <?php endif; ?>
    </nav>
  </div>
</header>