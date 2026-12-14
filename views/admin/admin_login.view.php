<?php
$pageTitle = 'Admin login';
require "views/components/header.php";
require "views/components/navbar.php";
?>
<main>
  <div class="container">
    <div class="auth-wrap">
      <div class="card">
        <h1>Admin login</h1>
        <p class="muted">Sign in to manage concerts, venues and orders.</p>

        <?php if (!empty($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if (!empty($notice)): ?>
        <div class="alert alert-notice"><?= htmlspecialchars($notice) ?></div>
        <?php endif; ?>

        <form method="POST" action="/admin/login">
          <div class="field">
            <label for="username">Username</label>
            <input type="text" name="username" id="username" required autofocus>
          </div>
          <div class="field">
            <label for="password">Password</label>
            <input type="password" name="password" id="password" required>
          </div>
          <button type="submit" class="btn btn-block">Log in</button>
        </form>
      </div>
    </div>
  </div>
</main>
</body>
</html>