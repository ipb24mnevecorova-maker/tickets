<?php
$pageTitle = 'Admin dashboard';
$csrfToken = $adminAuth->csrfToken();

$totalAvailable = array_sum(array_map('intval', array_column($concerts, 'available_seats')));
$totalHeld = array_sum(array_map('intval', array_column($concerts, 'held_seats')));
$totalSold = array_sum(array_map('intval', array_column($concerts, 'sold_seats')));

require "views/components/header.php";
require "views/components/navbar.php";
?>
<main>
  <div class="container">
    <div class="page-head">
      <h1>Admin dashboard</h1>
      <p>Live availability, orders and records.</p>
    </div>

    <?php if (!empty($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($notice)): ?>
    <div class="alert alert-notice"><?= htmlspecialchars($notice) ?></div>
    <?php endif; ?>

    <div class="stats">
      <div class="card stat"><div class="stat-value"><?= count($concerts) ?></div><div class="stat-label">Concerts</div></div>
      <div class="card stat"><div class="stat-value"><?= $totalAvailable ?></div><div class="stat-label">Seats available</div></div>
      <div class="card stat"><div class="stat-value"><?= $totalHeld ?></div><div class="stat-label">Seats held</div></div>
      <div class="card stat"><div class="stat-value"><?= $totalSold ?></div><div class="stat-label">Seats sold</div></div>
    </div>

    <h2 class="section-title">Live concert availability</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Concert</th>
            <th>Artist</th>
            <th>Venue</th>
            <th>Organizer</th>
            <th>Date</th>
            <th>Available</th>
            <th>Held</th>
            <th>Sold</th>
            <th>Total</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($concerts as $c): ?>
            <tr>
              <td><a href="/concert?id=<?= (int) $c['id'] ?>"><?= htmlspecialchars($c['name']) ?></a></td>
              <td><?= htmlspecialchars($c['artist']) ?></td>
              <td><?= htmlspecialchars($c['venue_name']) ?></td>
              <td><?= htmlspecialchars($c['organizer_name']) ?></td>
              <td><?= htmlspecialchars($c['date_time']) ?></td>
              <td><strong><?= (int) $c['available_seats'] ?></strong></td>
              <td><?= (int) $c['held_seats'] ?></td>
              <td><?= (int) $c['sold_seats'] ?></td>
              <td><?= (int) $c['total_seats'] ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <h2 class="section-title">Add new records</h2>
    <div class="forms-grid">
      <div class="card">
        <h3>Add concert</h3>
        <form method="POST" action="/admin/concert">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <div class="field">
            <label for="c_name">Concert name</label>
            <input type="text" name="name" id="c_name" required>
          </div>
          <div class="field">
            <label for="c_artist">Artist</label>
            <input type="text" name="artist" id="c_artist" required>
          </div>
          <div class="field">
            <label for="c_organizer">Organizer</label>
            <select name="organizer_id" id="c_organizer" required>
              <?php foreach ($organizers as $org): ?>
                <option value="<?= (int) $org['id'] ?>"><?= htmlspecialchars($org['organizer_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="c_venue">Venue</label>
            <select name="venue_id" id="c_venue" required>
              <?php foreach ($venues as $v): ?>
                <option value="<?= (int) $v['id'] ?>">
                  <?= htmlspecialchars($v['venue_name']) ?> (<?= (int) $v['configured_seats'] ?> seats)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="c_date">Date and time</label>
            <input type="datetime-local" name="date_time" id="c_date" required>
          </div>
          <div class="field">
            <label for="c_price">Ticket price (€)</label>
            <input type="number" step="0.01" min="0" name="ticket_price" id="c_price" value="30.00" required>
          </div>
          <button type="submit" class="btn btn-block">Create concert</button>
        </form>
      </div>

      <div class="card">
        <h3>Add venue</h3>
        <form method="POST" action="/admin/venue">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <div class="field">
            <label for="v_name">Venue name</label>
            <input type="text" name="venue_name" id="v_name" required>
          </div>
          <div class="field">
            <label for="v_location">Location</label>
            <input type="text" name="location" id="v_location" required placeholder="Riga, ...">
          </div>
          <div class="field">
            <label for="v_type">Type</label>
            <input type="text" name="type" id="v_type" required placeholder="hall, arena, club...">
          </div>
          <div class="field">
            <label for="v_capacity">Max capacity</label>
            <input type="number" name="capacity" id="v_capacity" min="1" value="300" required>
          </div>
          <div class="field">
            <label for="v_section">Section name</label>
            <input type="text" name="section" id="v_section" value="Main" required>
          </div>
          <div class="field">
            <label for="v_rows">Rows (A–Z, max 26)</label>
            <input type="number" name="rows_count" id="v_rows" min="1" max="26" value="3" required>
          </div>
          <div class="field">
            <label for="v_seats">Seats per row</label>
            <input type="number" name="seats_per_row" id="v_seats" min="1" max="100" value="10" required>
          </div>
          <button type="submit" class="btn btn-block">Create venue</button>
        </form>
      </div>

      <div class="card">
        <h3>Add organizer</h3>
        <form method="POST" action="/admin/organizer">
          <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
          <div class="field">
            <label for="o_name">Organizer name</label>
            <input type="text" name="organizer_name" id="o_name" required>
          </div>
          <button type="submit" class="btn btn-block">Create organizer</button>
        </form>

        <h4 style="margin-top: 24px;">Existing organizers</h4>
        <ul class="plain-list">
          <?php foreach ($organizers as $org): ?>
            <li><?= htmlspecialchars($org['organizer_name']) ?></li>
          <?php endforeach; ?>
        </ul>

        <h4>Existing venues</h4>
        <ul class="plain-list">
          <?php foreach ($venues as $v): ?>
            <li>
              <?= htmlspecialchars($v['venue_name']) ?> — <?= htmlspecialchars($v['location']) ?>
              (<?= (int) $v['configured_seats'] ?> seats)
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </div>

    <h2 class="section-title">Recent orders and payment status</h2>
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Order</th>
            <th>Customer</th>
            <th>Seats</th>
            <th>Total</th>
            <th>Order status</th>
            <th>Payment status</th>
            <th>Expires / paid</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentOrders as $o): ?>
            <tr>
              <td><a href="/order?id=<?= (int) $o['id'] ?>">#<?= (int) $o['id'] ?></a></td>
              <td><?= htmlspecialchars($o['full_name']) ?><br><span class="muted"><?= htmlspecialchars($o['email']) ?></span></td>
              <td><?= htmlspecialchars($o['seats_list'] ?? '—') ?></td>
              <td>€<?= number_format((float) $o['total_amount'], 2) ?></td>
              <td><span class="badge badge-<?= htmlspecialchars($o['order_status']) ?>"><?= htmlspecialchars($o['order_status']) ?></span></td>
              <td><span class="badge badge-<?= htmlspecialchars($o['payment_status']) ?>"><?= htmlspecialchars($o['payment_status']) ?></span></td>
              <td><?= htmlspecialchars($o['paid_at'] ?? $o['expires_at']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</main>
</body>
</html>