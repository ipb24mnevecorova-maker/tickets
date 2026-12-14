<?php
$pageTitle = 'Upcoming concerts';
require "views/components/header.php";
require "views/components/navbar.php";
?>
<main>
  <div class="container">
    <div class="page-head">
      <h1>Upcoming concerts</h1>
      <p>Pick a concert, choose your seats and get your tickets in minutes.</p>
    </div>

    <?php if (!empty($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($notice)): ?>
    <div class="alert alert-notice"><?= htmlspecialchars($notice) ?></div>
    <?php endif; ?>

    <?php if (empty($concerts)): ?>
      <div class="card empty">No concerts are scheduled yet. Check back soon.</div>
    <?php else: ?>
      <div class="concert-list">
        <?php foreach ($concerts as $concert): ?>
          <?php
          $total = (int) $concert['total_seats'];
          $available = (int) $concert['available_seats'];
          $takenPercent = $total > 0 ? round((($total - $available) / $total) * 100) : 0;
          $timestamp = strtotime($concert['date_time']);
          ?>
          <article class="card concert-card">
            <div class="date-tile">
              <span class="day"><?= date('d', $timestamp) ?></span>
              <span class="month"><?= date('M', $timestamp) ?></span>
            </div>

            <div class="concert-body">
              <h2><?= htmlspecialchars($concert['name']) ?></h2>
              <p class="artist"><?= htmlspecialchars($concert['artist']) ?></p>
              <p class="meta">
                <?= htmlspecialchars($concert['venue_name']) ?>, <?= htmlspecialchars($concert['location']) ?>
                · <?= date('H:i', $timestamp) ?>
                · by <?= htmlspecialchars($concert['organizer_name']) ?>
              </p>
              <div class="meter"><div class="meter-fill" style="width: <?= $takenPercent ?>%"></div></div>
              <p class="meter-label"><?= $available ?> of <?= $total ?> seats available</p>
            </div>

            <div class="concert-action">
              <?php if ($available > 0): ?>
                <a class="btn" href="/concert?id=<?= (int) $concert['id'] ?>">Select seats</a>
              <?php else: ?>
                <a class="btn btn-ghost" href="/concert?id=<?= (int) $concert['id'] ?>">Sold out</a>
              <?php endif; ?>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</main>
</body>
</html>