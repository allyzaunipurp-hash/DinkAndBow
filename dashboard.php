<?php
require 'db.php';
require 'auth.php';
require_role('player');

$uid = $_SESSION['user_id'];
$msg = '';

function d($date) { return date('D, M j, Y', strtotime($date)); }
function t($time) { return date('g:i A', strtotime(substr($time, 0, 5))); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'cancel_booking') {
        $stmt = $pdo->prepare(
            "UPDATE bookings SET status = 'cancelled'
             WHERE booking_id = ? AND user_id = ? AND status = 'confirmed'"
        );
        $stmt->execute([(int)($_POST['booking_id'] ?? 0), $uid]);
        header("Location: dashboard.php?m=cancelled");
        exit;
    }

    if ($action === 'leave_play') {
        $stmt = $pdo->prepare(
            "UPDATE open_play_players SET status = 'left'
             WHERE id = ? AND user_id = ? AND status = 'joined'"
        );
        $stmt->execute([(int)($_POST['id'] ?? 0), $uid]);
        header("Location: dashboard.php?m=left");
        exit;
    }
}

if (($_GET['m'] ?? '') === 'cancelled') { $msg = "Your booking was cancelled."; }
if (($_GET['m'] ?? '') === 'left')      { $msg = "You left the Open Play session."; }

$stmt = $pdo->prepare(
    "SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, b.total_price, b.reference_no,
            c.court_name, v.venue_name
     FROM bookings b
     JOIN courts c ON c.court_id = b.court_id
     JOIN venues v ON v.venue_id = c.venue_id
     WHERE b.user_id = ? AND b.status = 'confirmed'
       AND (b.booking_date > CAST(GETDATE() AS date)
            OR (b.booking_date = CAST(GETDATE() AS date) AND b.end_time > CAST(GETDATE() AS time)))
     ORDER BY b.booking_date, b.start_time"
);
$stmt->execute([$uid]);
$up_book = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT p.id, p.slots_taken, s.title, s.session_date, s.start_time, s.end_time, v.venue_name
     FROM open_play_players p
     JOIN open_play_sessions s ON s.session_id = p.session_id
     JOIN venues v ON v.venue_id = s.venue_id
     WHERE p.user_id = ? AND p.status = 'joined' AND s.status <> 'cancelled'
       AND (s.session_date > CAST(GETDATE() AS date)
            OR (s.session_date = CAST(GETDATE() AS date) AND s.end_time > CAST(GETDATE() AS time)))
     ORDER BY s.session_date, s.start_time"
);
$stmt->execute([$uid]);
$up_play = $stmt->fetchAll(PDO::FETCH_ASSOC);

$past = [];

$stmt = $pdo->prepare(
    "SELECT b.booking_date, b.start_time, b.end_time, b.total_price, b.status, b.reference_no,
            c.court_name, v.venue_name, r.reference_no AS r_ref, r.amount, r.issued_at
     FROM bookings b
     JOIN courts c ON c.court_id = b.court_id
     JOIN venues v ON v.venue_id = c.venue_id
     LEFT JOIN receipts r ON r.booking_id = b.booking_id
     WHERE b.user_id = ?
       AND NOT (b.status = 'confirmed'
            AND (b.booking_date > CAST(GETDATE() AS date)
                 OR (b.booking_date = CAST(GETDATE() AS date) AND b.end_time > CAST(GETDATE() AS time))))"
);
$stmt->execute([$uid]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $past[] = [
        'date'   => $r['booking_date'],
        'time'   => t($r['start_time']) . ' to ' . t($r['end_time']),
        'type'   => 'Court rental',
        'what'   => $r['court_name'],
        'venue'  => $r['venue_name'],
        'status' => ($r['status'] === 'cancelled') ? 'Cancelled' : 'Completed',
        'ref'    => $r['r_ref'],
        'amount' => $r['amount'],
        'issued' => $r['issued_at'],
    ];
}

$stmt = $pdo->prepare(
    "SELECT p.slots_taken, p.status AS player_status, s.title, s.status AS session_status,
            s.session_date, s.start_time, s.end_time, v.venue_name,
            r.reference_no AS r_ref, r.amount, r.issued_at
     FROM open_play_players p
     JOIN open_play_sessions s ON s.session_id = p.session_id
     JOIN venues v ON v.venue_id = s.venue_id
     LEFT JOIN receipts r ON r.open_play_player_id = p.id
     WHERE p.user_id = ?
       AND NOT (p.status = 'joined' AND s.status <> 'cancelled'
            AND (s.session_date > CAST(GETDATE() AS date)
                 OR (s.session_date = CAST(GETDATE() AS date) AND s.end_time > CAST(GETDATE() AS time))))"
);
$stmt->execute([$uid]);
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
    if ($r['player_status'] === 'left')            { $status = 'Left'; }
    elseif ($r['session_status'] === 'cancelled')  { $status = 'Cancelled'; }
    else                                           { $status = 'Completed'; }

    $past[] = [
        'date'   => $r['session_date'],
        'time'   => t($r['start_time']) . ' to ' . t($r['end_time']),
        'type'   => 'Open Play (' . $r['slots_taken'] . ' slot' . ($r['slots_taken'] > 1 ? 's' : '') . ')',
        'what'   => $r['title'],
        'venue'  => $r['venue_name'],
        'status' => $status,
        'ref'    => $r['r_ref'],
        'amount' => $r['amount'],
        'issued' => $r['issued_at'],
    ];
}

usort($past, fn($a, $b) => strcmp($b['date'], $a['date']));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Dashboard | Dink &amp; Bow</title>
<style>
  body { font-family: Arial, sans-serif; max-width: 1000px; margin: 24px auto; padding: 0 16px; }
  .ok { color: #5f7a5c; font-weight: bold; }
  .two { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
  .card { border: 1px solid #f4c6d3; border-radius: 12px; padding: 16px; margin-bottom: 20px; }
  .row { display: flex; justify-content: space-between; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid #f4c6d3; }
  .row:last-child { border-bottom: none; }
  small { color: #7a5563; }
  table { width: 100%; border-collapse: collapse; font-size: .92rem; }
  th, td { text-align: left; padding: 8px; border-bottom: 1px solid #f4c6d3; vertical-align: top; }
  .receipt { margin-top: 6px; padding: 8px 12px; background: #fdf1f4; border: 2px dashed #d98aa4; border-radius: 8px; }
  button { cursor: pointer; }
  @media (max-width: 700px) { .two { grid-template-columns: 1fr; } }
</style>
</head>
<body>
  <p>
    Hello, <?= htmlspecialchars($_SESSION['name']) ?> |
    <a href="booking.php">Book a Court</a> |
    <a href="open_play.php">Open Play</a> |
    <a href="logout.php">Logout</a>
  </p>

  <h1>My Dashboard</h1>
  <?php if ($msg !== ''): ?><p class="ok"><?= htmlspecialchars($msg) ?></p><?php endif; ?>

  <div class="two">
    <div class="card">
      <h2>Upcoming Court Reservations</h2>
      <?php if (!$up_book): ?><p><small>No upcoming court reservations.</small></p><?php endif; ?>
      <?php foreach ($up_book as $b): ?>
        <div class="row">
          <div>
            <strong><?= htmlspecialchars($b['venue_name']) ?> &middot; <?= htmlspecialchars($b['court_name']) ?></strong><br>
            <small><?= d($b['booking_date']) ?> &middot; <?= t($b['start_time']) ?> to <?= t($b['end_time']) ?></small><br>
            <small>Ref: <?= htmlspecialchars($b['reference_no']) ?> &middot; ₱<?= number_format($b['total_price'], 2) ?></small>
          </div>
          <form method="post" onsubmit="return confirm('Cancel this booking?');">
            <input type="hidden" name="action" value="cancel_booking">
            <input type="hidden" name="booking_id" value="<?= $b['booking_id'] ?>">
            <button type="submit">Cancel</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card">
      <h2>Joined Open Play</h2>
      <?php if (!$up_play): ?><p><small>You have not joined any upcoming Open Play.</small></p><?php endif; ?>
      <?php foreach ($up_play as $p): ?>
        <div class="row">
          <div>
            <strong><?= htmlspecialchars($p['title']) ?> &middot; <?= $p['slots_taken'] ?> slot<?= $p['slots_taken'] > 1 ? 's' : '' ?></strong><br>
            <small><?= htmlspecialchars($p['venue_name']) ?></small><br>
            <small><?= d($p['session_date']) ?> &middot; <?= t($p['start_time']) ?> to <?= t($p['end_time']) ?></small>
          </div>
          <form method="post" onsubmit="return confirm('Leave this session?');">
            <input type="hidden" name="action" value="leave_play">
            <input type="hidden" name="id" value="<?= $p['id'] ?>">
            <button type="submit">Leave</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="card">
    <h2>Past Activity</h2>
    <?php if (!$past): ?><p><small>No past activity yet.</small></p><?php else: ?>
    <table>
      <thead><tr><th>Date</th><th>Type</th><th>Details</th><th>Status</th><th>Receipt</th></tr></thead>
      <tbody>
      <?php foreach ($past as $a): ?>
        <tr>
          <td><?= d($a['date']) ?><br><small><?= $a['time'] ?></small></td>
          <td><?= htmlspecialchars($a['type']) ?></td>
          <td><?= htmlspecialchars($a['what']) ?><br><small><?= htmlspecialchars($a['venue']) ?></small></td>
          <td><?= $a['status'] ?></td>
          <td>
            <?php if ($a['ref']): ?>
              <details>
                <summary>View receipt</summary>
                <div class="receipt">
                  Receipt no: <strong><?= htmlspecialchars($a['ref']) ?></strong><br>
                  <?= htmlspecialchars($a['what']) ?> (<?= htmlspecialchars($a['type']) ?>)<br>
                  Amount: ₱<?= number_format($a['amount'], 2) ?><br>
                  Issued: <?= date('M j, Y g:i A', strtotime($a['issued'])) ?>
                </div>
              </details>
            <?php else: ?>
              <small>No receipt</small>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</body>
</html>
