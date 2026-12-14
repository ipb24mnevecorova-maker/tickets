<?php
$pageTitle = $concert['name'];

$rows = [];
foreach ($seats as $seat) {
    [$rowName, $seatName] = array_pad(explode(', ', $seat['seat_label'], 2), 2, '');
    $rows[$rowName][] = [
        'seat'   => $seat,
        'number' => preg_replace('/^Seat\s+/', '', $seatName),
    ];
}

$prices = array_map('floatval', array_column($seats, 'price'));
$minPrice = $prices ? min($prices) : 0;
$timestamp = strtotime($concert['date_time']);

require "views/components/header.php";
require "views/components/navbar.php";
?>
<main>
  <div class="container">
    <a class="back-link" href="/">← All concerts</a>

    <div class="page-head">
      <h1><?= htmlspecialchars($concert['name']) ?></h1>
      <p>
        <strong><?= htmlspecialchars($concert['artist']) ?></strong>
        · <?= htmlspecialchars($concert['venue_name']) ?>, <?= htmlspecialchars($concert['location']) ?>
        · <?= date('d M Y, H:i', $timestamp) ?>
      </p>
    </div>

    <?php if (!empty($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($notice)): ?>
    <div class="alert alert-notice"><?= htmlspecialchars($notice) ?></div>
    <?php endif; ?>

    <form method="POST" action="/reserve" class="show-layout">
      <input type="hidden" name="concert_id" value="<?= (int) $concert['id'] ?>">

      <section class="card">
        <h2>Choose your seats</h2>
        <p class="muted"><?= (int) $concert['available_seats'] ?> of <?= (int) $concert['total_seats'] ?> seats available · from €<?= number_format($minPrice, 2) ?></p>

        <div class="stage">Stage</div>

        <div class="seat-map">
          <?php foreach ($rows as $rowName => $rowSeats): ?>
            <div class="seat-row">
              <div class="seat-row-label"><?= htmlspecialchars($rowName) ?></div>
              <div class="seat-row-seats">
                <?php foreach ($rowSeats as $item): ?>
                  <?php
                  $seat = $item['seat'];
                  $isAvailable = $seat['status'] === 'available';
                  ?>
                  <label class="seat seat-<?= htmlspecialchars($seat['status']) ?>"
                         title="<?= htmlspecialchars($seat['seat_label']) ?> — €<?= number_format((float) $seat['price'], 2) ?><?= $isAvailable ? '' : ' (' . htmlspecialchars($seat['status']) . ')' ?>">
                    <input type="checkbox"
                           <?= $isAvailable ? 'name="seat_ids[]" value="' . (int) $seat['id'] . '"' : 'disabled' ?>
                           data-price="<?= htmlspecialchars((string) $seat['price']) ?>">
                    <span><?= htmlspecialchars($item['number']) ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="legend">
          <span class="legend-item"><span class="legend-dot"></span> Available</span>
          <span class="legend-item"><span class="legend-dot selected"></span> Selected</span>
          <span class="legend-item"><span class="legend-dot held"></span> Held by a buyer</span>
          <span class="legend-item"><span class="legend-dot sold"></span> Sold</span>
        </div>
      </section>

      <aside class="card summary">
        <h2>Your order</h2>

        <div class="field">
          <label for="full_name">Full name</label>
          <input type="text" name="full_name" id="full_name" required
                 value="<?= htmlspecialchars($oldCustomer['full_name']) ?>" placeholder="e.g. Jānis Bērziņš">
        </div>
        <div class="field">
          <label for="email">Email</label>
          <input type="email" name="email" id="email" required
                 value="<?= htmlspecialchars($oldCustomer['email']) ?>" placeholder="janis@example.com">
        </div>

        <div class="summary-line"><span>Seats selected</span><strong id="selected-count">0</strong></div>
        <div class="summary-line total"><span>Total</span><span>€<span id="selected-total">0.00</span></span></div>

        <button type="submit" id="buy-button" class="btn btn-block" disabled>Reserve selected seats</button>
        <p class="muted" style="margin: 12px 0 0; font-size: 0.85rem;">Seats are held for 10 minutes while you complete payment.</p>
      </aside>
    </form>
  </div>
</main>

<script>
  const boxes = document.querySelectorAll('.seat input[type="checkbox"]:not(:disabled)');
  const countEl = document.getElementById('selected-count');
  const totalEl = document.getElementById('selected-total');
  const buyButton = document.getElementById('buy-button');

  function updateSummary() {
    let count = 0;
    let sum = 0;
    boxes.forEach(function (box) {
      if (box.checked) {
        count++;
        sum += parseFloat(box.dataset.price);
      }
    });
    countEl.textContent = count;
    totalEl.textContent = sum.toFixed(2);
    buyButton.disabled = count === 0;
  }

  boxes.forEach(function (box) { box.addEventListener('change', updateSummary); });
  updateSummary();
</script>
</body>
</html>