<?php
require 'db.php';
require 'auth.php';
require_role('player');

function mins($hm)  { [$h, $m] = explode(':', $hm); return (int)$h * 60 + (int)$m; }
function hm($t)     { return substr($t, 0, 5); }
function fmt24($m)  { return sprintf('%02d:%02d', intdiv($m, 60), $m % 60); }
function fmt12($m)  { return date('g:i A', mktime(intdiv($m, 60), $m % 60)); }

$err = '';
$msg = '';
$q        = trim($_GET['q'] ?? '');
$venue_id = (int)($_GET['venue_id'] ?? 0);
$date     = $_GET['date'] ?? date('Y-m-d');

if (isset($_GET['booked'])) {
    $msg = "Booking confirmed! Reference no: " . $_GET['booked'];
}

/* ---------- MAG-BOOK (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $court_id = (int)($_POST['court_id'] ?? 0);
    $bdate    = $_POST['date'] ?? '';
    $start    = $_POST['start'] ?? '';
    $venue_id = (int)($_POST['venue_id'] ?? 0);
    $date     = $bdate;

    $d = DateTime::createFromFormat('Y-m-d', $bdate);
    if (!$d || $d->format('Y-m-d') !== $bdate || $bdate < date('Y-m-d') || !preg_match('/^\d{2}:\d{2}$/', $start)) {
        $err = "Invalid booking details.";
    } else {
        $stmt = $pdo->prepare(
            "SELECT court_id, venue_id, court_name, rate_per_hour, open_time, close_time
             FROM courts WHERE court_id = ? AND status = 'active'"
        );
        $stmt->execute([$court_id]);
        $court = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$court) {
            $err = "Court not found.";
        } else {
            $sm  = mins($start);
            $em  = $sm + 60;
            $end = fmt24($em);

            if ($sm < mins(hm($court['open_time'])) || $em > mins(hm($court['close_time']))) {
                $err = "That time is outside the court's opening hours.";
            } elseif ($bdate === date('Y-m-d') && $sm <= mins(date('H:i'))) {
                $err = "That time has already passed.";
            } else {
                try {
                    $pdo->beginTransaction();

                    $stmt = $pdo->prepare(
                        "SELECT COUNT(*) FROM blocked_hours
                         WHERE venue_id = ? AND block_date = ?
                           AND (court_id = ? OR court_id IS NULL)
                           AND start_time < ? AND end_time > ?"
                    );
                    $stmt->execute([$court['venue_id'], $bdate, $court_id, $end, $start]);
                    $blocked = $stmt->fetchColumn();

                    $stmt = $pdo->prepare(
                        "SELECT COUNT(*) FROM bookings WITH (UPDLOCK, HOLDLOCK)
                         WHERE court_id = ? AND booking_date = ? AND status = 'confirmed'
                           AND start_time < ? AND end_time > ?"
                    );
                    $stmt->execute([$court_id, $bdate, $end, $start]);
                    $taken = $stmt->fetchColumn();

                    if ($blocked > 0) {
                        $pdo->rollBack();
                        $err = "Sorry, that time is blocked by the venue.";
                    } elseif ($taken > 0) {
                        $pdo->rollBack();
                        $err = "Sorry, that slot was just booked by someone else.";
                    } else {
                        do {
                            $ref = 'DB-' . date('Ymd', strtotime($bdate)) . '-' . random_int(1000, 9999);
                            $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE reference_no = ?");
                            $stmt->execute([$ref]);
                        } while ($stmt->fetchColumn() > 0);

                        $stmt = $pdo->prepare(
                            "INSERT INTO bookings (user_id, court_id, booking_date, start_time, end_time, total_price, reference_no)
                             OUTPUT INSERTED.booking_id
                             VALUES (?, ?, ?, ?, ?, ?, ?)"
                        );
                        $stmt->execute([$_SESSION['user_id'], $court_id, $bdate, $start, $end, $court['rate_per_hour'], $ref]);
                        $booking_id = $stmt->fetchColumn();

                        $stmt = $pdo->prepare(
                            "INSERT INTO receipts (reference_no, user_id, booking_id, amount) VALUES (?, ?, ?, ?)"
                        );
                        $stmt->execute([$ref, $_SESSION['user_id'], $booking_id, $court['rate_per_hour']]);

                        $pdo->commit();
                        header("Location: booking.php?booked=" . urlencode($ref));
                        exit;
                    }
                } catch (PDOException $e) {
                    if ($pdo->inTransaction()) { $pdo->rollBack(); }
                    $err = "Something went wrong. Please try again.";
                    
                }
            }
        }
    }
}

$d = DateTime::createFromFormat('Y-m-d', $date);
if (!$d || $d->format('Y-m-d') !== $date || $date < date('Y-m-d')) { $date = date('Y-m-d'); }

$stmt = $pdo->prepare(
    "SELECT venue_id, venue_name, location FROM venues
     WHERE (? = '' OR venue_name LIKE ? OR location LIKE ?)
     ORDER BY venue_name"
);
$stmt->execute([$q, "%$q%", "%$q%"]);
$venues = $stmt->fetchAll(PDO::FETCH_ASSOC);

$courts = [];
if ($venue_id > 0) {
    $stmt = $pdo->prepare(
        "SELECT court_id, court_name, court_type, rate_per_hour, open_time, close_time
         FROM courts WHERE venue_id = ? AND status = 'active' ORDER BY court_name"
    );
    $stmt->execute([$venue_id]);
    $courts = $stmt->fetchAll(PDO::FETCH_ASSOC);

    foreach ($courts as $i => $c) {
        $busy = [];

        $s = $pdo->prepare(
            "SELECT start_time, end_time FROM bookings
             WHERE court_id = ? AND booking_date = ? AND status = 'confirmed'"
        );
        $s->execute([$c['court_id'], $date]);
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $busy[] = [mins(hm($r['start_time'])), mins(hm($r['end_time']))];
        }

        $s = $pdo->prepare(
            "SELECT start_time, end_time FROM blocked_hours
             WHERE venue_id = ? AND block_date = ? AND (court_id = ? OR court_id IS NULL)"
        );
        $s->execute([$venue_id, $date, $c['court_id']]);
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $busy[] = [mins(hm($r['start_time'])), mins(hm($r['end_time']))];
        }

        $slots = [];
        $now = ($date === date('Y-m-d')) ? mins(date('H:i')) : -1;
        for ($m = mins(hm($c['open_time'])); $m + 60 <= mins(hm($c['close_time'])); $m += 60) {
            $free = ($m > $now);
            foreach ($busy as [$bs, $be]) {
                if ($bs < $m + 60 && $be > $m) { $free = false; break; }
            }
            $slots[] = ['start' => fmt24($m), 'label' => fmt12($m), 'free' => $free];
        }
        $courts[$i]['slots'] = $slots;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Book a Court | Dink &amp; Bow</title>
<style>
  body { font-family: Arial, sans-serif; max-width: 900px; margin: 24px auto; padding: 0 16px; }
  .ok  { color: #5f7a5c; font-weight: bold; }
  .bad { color: #b3394a; font-weight: bold; }
  .court { border: 1px solid #f4c6d3; border-radius: 12px; padding: 16px; margin: 16px 0; }
  .slot { padding: 8px 14px; margin: 4px; border-radius: 999px; border: 2px solid #8f3d5c; background: #fff; cursor: pointer; }
  .slot:disabled { opacity: .4; text-decoration: line-through; cursor: not-allowed; border-color: #ccc; }
</style>
</head>
<body>
  <p>
    Hello, <?= htmlspecialchars($_SESSION['name']) ?> |
    <a href="dashboard.php">My Dashboard</a> |
    <a href="open_play.php">Open Play</a> |
    <a href="logout.php">Logout</a>
  </p>

  <h1>Book a Court</h1>

  <?php if ($msg !== ''): ?><p class="ok"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
  <?php if ($err !== ''): ?><p class="bad"><?= htmlspecialchars($err) ?></p><?php endif; ?>

  <form method="get" action="booking.php">
    <p>
      <label>Search venue or location<br>
        <input type="text" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="e.g. Dasmariñas">
      </label>
      <button type="submit">Search</button>
    </p>
  </form>

  <form method="get" action="booking.php">
    <input type="hidden" name="q" value="<?= htmlspecialchars($q) ?>">
    <p>
      <label>Venue<br>
        <select name="venue_id">
          <option value="0">-- Select a venue --</option>
          <?php foreach ($venues as $v): ?>
            <option value="<?= $v['venue_id'] ?>" <?= $v['venue_id'] == $venue_id ? 'selected' : '' ?>>
              <?= htmlspecialchars($v['venue_name'] . ' (' . $v['location'] . ')') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Date<br>
        <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" min="<?= date('Y-m-d') ?>">
      </label>
      <button type="submit">Show available slots</button>
    </p>
  </form>

  <?php if ($venue_id > 0 && !$courts): ?>
    <p>No active courts for this venue yet.</p>
  <?php endif; ?>

  <?php foreach ($courts as $c): ?>
    <div class="court">
      <h3><?= htmlspecialchars($c['court_name']) ?>
        <small>(<?= htmlspecialchars($c['court_type'] ?? '') ?>) &middot; ₱<?= number_format($c['rate_per_hour'], 2) ?> per hour</small>
      </h3>
      <form method="post" action="booking.php">
        <input type="hidden" name="court_id" value="<?= $c['court_id'] ?>">
        <input type="hidden" name="venue_id" value="<?= $venue_id ?>">
        <input type="hidden" name="date" value="<?= htmlspecialchars($date) ?>">
        <?php foreach ($c['slots'] as $s): ?>
          <button class="slot" type="submit" name="start" value="<?= $s['start'] ?>" <?= $s['free'] ? '' : 'disabled' ?>>
            <?= $s['label'] ?>
          </button>
        <?php endforeach; ?>
      </form>
    </div>
  <?php endforeach; ?>
</body>
</html>
