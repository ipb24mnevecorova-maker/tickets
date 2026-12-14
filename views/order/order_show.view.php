<?php
$pageTitle = 'Order #' . (int) $order['id'];
require "views/components/header.php";
require "views/components/navbar.php";
?>
<main>
  <div class="container">
    <a class="back-link" href="/">← All concerts</a>

    <div class="page-head">
      <h1>Order #<?= (int) $order['id'] ?></h1>
      <p>
        <span class="badge badge-<?= htmlspecialchars($order['order_status']) ?>"><?= htmlspecialchars($order['order_status']) ?></span>
        <span class="badge badge-<?= htmlspecialchars($order['payment_status']) ?>"><?= htmlspecialchars($order['payment_status']) ?></span>
      </p>
    </div>

    <?php if (!empty($error)): ?>
    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    <?php if (!empty($notice)): ?>
    <div class="alert alert-notice"><?= htmlspecialchars($notice) ?></div>
    <?php endif; ?>

    <div class="order-layout">
      <section class="card">
        <h2>Details</h2>
        <dl class="details">
          <dt>Customer</dt>
          <dd><?= htmlspecialchars($order['full_name']) ?><br><span class="muted"><?= htmlspecialchars($order['email']) ?></span></dd>
          <dt>Total</dt>
          <dd><strong>€<?= number_format((float) $order['total_amount'], 2) ?></strong></dd>
          <dt>Payment ref.</dt>
          <dd><?= htmlspecialchars($order['payment_reference'] ?? '—') ?></dd>
          <dt>Created</dt>
          <dd><?= htmlspecialchars($order['created_at']) ?></dd>
          <dt>Expires</dt>
          <dd><?= htmlspecialchars($order['expires_at']) ?></dd>
          <dt>Paid</dt>
          <dd><?= htmlspecialchars($order['paid_at'] ?? '—') ?></dd>
        </dl>
      </section>

      <section class="card">
        <h2>Tickets</h2>
        <?php if (empty($order['tickets'])): ?>
          <p class="muted">No tickets on this order. The seats were released.</p>
        <?php else: ?>
          <ul class="ticket-list">
            <?php foreach ($order['tickets'] as $ticket): ?>
              <li>
                <div>
                  <div class="ticket-seat"><?= htmlspecialchars($ticket['seat']) ?></div>
                  <div class="ticket-meta">
                    #<?= (int) $ticket['ticket_id'] ?> · <?= htmlspecialchars($ticket['concert_name']) ?> · <?= htmlspecialchars($ticket['date_time']) ?>
                  </div>
                </div>
                <div class="ticket-right">
                  €<?= number_format((float) $ticket['price'], 2) ?><br>
                  <span class="badge badge-<?= htmlspecialchars($ticket['ticket_status']) ?>"><?= htmlspecialchars($ticket['ticket_status']) ?></span>
                </div>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    </div>

    <?php if ($order['order_status'] === 'pending'): ?>
      <div class="actions">
        <form method="POST" action="/order/pay" class="inline-form">
          <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
          <input type="hidden" name="action" value="pay">
          <button type="submit" class="btn btn-ok">Confirm payment</button>
        </form>
        <form method="POST" action="/order/pay" class="inline-form">
          <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
          <input type="hidden" name="action" value="fail">
          <button type="submit" class="btn btn-ghost">Simulate failed payment</button>
        </form>
        <form method="POST" action="/order/cancel" class="inline-form">
          <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
          <button type="submit" class="btn btn-danger">Cancel order</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</main>
</body>
</html>