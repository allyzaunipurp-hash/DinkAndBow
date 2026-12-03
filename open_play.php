<?php
require 'db.php';
require 'auth.php';
require_role('player');

$uid = $_SESSION['user_id'];
$err = '';
$msg = '';
$MAX_PER_JOIN = 6;   
function d($date) { return date('D, M j, Y', strtotime($date)); }
function t($time) { return date('g:i A', strtotime(substr($time, 0, 5))); }

$map = [
    'joined'  => 'You joined the session!',
    'updated' => 'Your slots were updated.',
    'left'    => 'You left the session.',
];
if (isset($_GET['m']) && isset($map[$_GET['m']])) { $msg = $map[$_GET['m']]; }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $sid    = (int)($_POST['session_id'] ?? 0);
    $slots  = (int)($_POST['slots'] ?? 1);

    if ($action === 'leave') {
        $stmt = $pdo->prepare(
            "UPDATE open_play_players SET status = 'left'
             WHERE session_id = ? AND user_id = ? AND status = 'joined'"
        );
        $stmt->execute([$sid, $uid]);
        header("Location: open_play.php?m=left");
        exit;
    }

    if ($action === 'join' || $action === 'update') {
        if ($slots < 1 || $slots > $MAX_PER_JOIN) {
            $err = "Please choose 1 to $MAX_PER_JOIN slots.";
        } else {
            try {
                $pdo->beginTransaction();

                $stmt = $pdo->prepare(
                    "SELECT total_slots, price_per_slot, status,
                            CASE WHEN session_date > CAST(GETDATE() AS date)
                                   OR (session_date = CAST(GETDATE() AS date) AND end_time > CAST(GETDATE() AS time))
                                 THEN 1 ELSE 0 END AS upcoming
                     FROM open_play_sessions WITH (UPDLOCK, HOLDLOCK)
                     WHERE session_id = ?"
                );
                $stmt->execute([$sid]);
                $s = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$s || !$s['upcoming'] || !in_array($s['status'], ['open', 'full'])) {
                    $pdo->rollBack();
                    $err = "This session is no longer available.";
                } else {
                    $stmt = $pdo->prepare(
                        "SELECT ISNULL(SUM(slots_taken), 0) FROM open_play_players
                         WHERE session_id = ? AND status = 'joined' AND user_id <> ?"
                    );
                    $stmt->execute([$sid, $uid]);
                    $left = $s['total_slots'] - (int)$stmt->fetchColumn();

                    $stmt = $pdo->prepare("SELECT id, status FROM open_play_players WHERE session_id = ? AND user_id = ?");
                    $stmt->execute([$sid, $uid]);
                    $mine = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($slots > $left) {
                        $pdo->rollBack();
                        $err = ($left > 0) ? "Only $left slot(s) available." : "Sorry, this session is full.";
                    } elseif ($action === 'join' && $mine && $mine['status'] === 'joined') {
                        $pdo->rollBack();
                        $err = "You already joined this session. Use Update slots instead.";
                    } elseif ($action === 'update' && (!$mine || $mine['status'] !== 'joined')) {
                        $pdo->rollBack();
                        $err = "You have not joined this session.";
                    } else {
                        if ($mine && $action === 'update') {
                            $stmt = $pdo->prepare("UPDATE open_play_players SET slots_taken = ? WHERE id = ?");
                            $stmt->execute([$slots, $mine['id']]);
                            $rid = $mine['id'];
                        } elseif ($mine) {
                            $stmt = $pdo->prepare(
                                "UPDATE open_play_players SET slots_taken = ?, status = 'joined', joined_at = GETDATE() WHERE id = ?"
                            );
                            $stmt->execute([$slots, $mine['id']]);
                            $rid = $mine['id'];
                        } else {
                            $stmt = $pdo->prepare(
                                "INSERT INTO open_play_players (session_id, user_id, slots_taken)
                                 OUTPUT INSERTED.id VALUES (?, ?, ?)"
                            );
                            $stmt->execute([$sid, $uid, $slots]);
                            $rid = $stmt->fetchColumn();
                        }

                        $amount = $s['price_per_slot'] * $slots;
                        $stmt = $pdo->prepare("SELECT receipt_id FROM receipts WHERE open_play_player_id = ?");
                        $stmt->execute([$rid]);
                        $rc = $stmt->fetchColumn();

                        if ($rc) {
                            $stmt = $pdo->prepare("UPDATE receipts SET amount = ?, issued_at = GETDATE() WHERE receipt_id = ?");
                            $stmt->execute([$amount, $rc]);
                        } else {
                            do {
                                $ref = 'OP-' . date('Ymd') . '-' . random_int(1000, 9999);
                                $chk = $pdo->prepare("SELECT COUNT(*) FROM receipts WHERE reference_no = ?");
                                $chk->execute([$ref]);
                            } while ($chk->fetchColumn() > 0);

                            $stmt = $pdo->prepare(
                                "INSERT INTO receipts (reference_no, user_id, open_play_player_id, amount) VALUES (?, ?, ?, ?)"
                            );
                            $stmt->execute([$ref, $uid, $rid, $amount]);
                        }

                        $pdo->commit();
                        header("Location: open_play.php?m=" . ($action === 'join' ? 'joined' : 'updated'));
                        exit;
                    }
                }
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                $err = "Something went wrong. Please try again.";
              
            }
        }
    }
}

$venue_id = (int)($_GET['venue_id'] ?? 0);
$date     = $_GET['date'] ?? '';
if ($date !== '') {
    $dd = DateTime::createFromFormat('Y-m-d', $date);
    if (!$dd || $dd->format('Y-m-d') !== $date) { $date = ''; }
}

$venues = $pdo->query("SELECT venue_id, venue_name FROM venues ORDER BY venue_name")->fetchAll(PDO::FETCH_ASSOC);

$sql = "SELECT s.session_id, s.title, s.session_date, s.start_time, s.end_time, s.skill_level,
               s.total_slots, s.price_per_slot, v.venue_name, v.location,
               s.total_slots - ISNULL((SELECT SUM(p.slots_taken) FROM open_play_players p
                                       WHERE p.session_id = s.session_id AND p.status = 'joined'), 0) AS slots_left,
               me.slots_taken AS my_slots
        FROM open_play_sessions s
        JOIN venues v ON v.venue_id = s.venue_id
        LEFT JOIN open_play_players me ON me.session_id = s.session_id AND me.user_id = ? AND me.status = 'joined'
        WHERE s.status IN ('open', 'full')
          AND (s.session_date > CAST(GETDATE() AS date)
               OR (s.session_date = CAST(GETDATE() AS date) AND s.end_time > CAST(GETDATE() AS time)))";
$params = [$uid];
if ($venue_id > 0) { $sql .= " AND s.venue_id = ?";     $params[] = $venue_id; }
if ($date !== '')  { $sql .= " AND s.session_date = ?"; $params[] = $date; }
$sql .= " ORDER BY s.session_date, s.start_time";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$rosterStmt = $pdo->prepare(
    "SELECT p.user_id, u.full_name, p.slots_taken
     FROM open_play_players p JOIN users u ON u.user_id = p.user_id
     WHERE p.session_id = ? AND p.status = 'joined'
     ORDER BY p.joined_at"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Open Play | Dink &amp; Bow</title>
<style>
  body { font-family: Arial, sans-serif; max-width: 900px; margin: 24px auto; padding: 0 16px; }
  .ok  { color: #5f7a5c; font-weight: bold; }
  .bad { color: #b3394a; font-weight: bold; }
  .card { border: 1px solid #f4c6d3; border-radius: 12px; padding: 16px; margin: 16px 0; }
  .full { color: #b3394a; font-weight: bold; }
  small { color: #7a5563; }
  .me { background: #a9bfa5; border-radius: 99px; padding: 2px 10px; }
  button { cursor: pointer; }
</style>
</head>
<body>
  <p>
    Hello, <?= htmlspecialchars($_SESSION['name']) ?> |
    <a href="booking.php">Book a Court</a> |
    <a href="dashboard.php">My Dashboard</a> |
    <a href="logout.php">Logout</a>
  </p>

  <h1>Open Play</h1>
  <?php if ($msg !== ''): ?><p class="ok"><?= htmlspecialchars($msg) ?></p><?php endif; ?>
  <?php if ($err !== ''): ?><p class="bad"><?= htmlspecialchars($err) ?></p><?php endif; ?>

  <form method="get" action="open_play.php">
    <label>Venue
      <select name="venue_id">
        <option value="0">All venues</option>
        <?php foreach ($venues as $v): ?>
          <option value="<?= $v['venue_id'] ?>" <?= $v['venue_id'] == $venue_id ? 'selected' : '' ?>>
            <?= htmlspecialchars($v['venue_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>
    <label>Date <input type="date" name="date" value="<?= htmlspecialchars($date) ?>"></label>
    <button type="submit">Filter</button>
    <a href="open_play.php">Clear</a>
  </form>

  <?php if (!$sessions): ?><p>No upcoming Open Play sessions found.</p><?php endif; ?>

  <?php foreach ($sessions as $s):
      $left   = (int)$s['slots_left'];
      $mine   = $s['my_slots'];
      $isMine = ($mine !== null);
      $maxOpt = $isMine ? min($left + (int)$mine, $MAX_PER_JOIN) : min($left, $MAX_PER_JOIN);
      $rosterStmt->execute([$s['session_id']]);
      $roster = $rosterStmt->fetchAll(PDO::FETCH_ASSOC);
  ?>
    <div class="card">
      <h3><?= htmlspecialchars($s['title']) ?></h3>
      <p>
        <?= htmlspecialchars($s['venue_name']) ?> (<?= htmlspecialchars($s['location']) ?>)<br>
        <?= d($s['session_date']) ?> &middot; <?= t($s['start_time']) ?> to <?= t($s['end_time']) ?><br>
        Level: <?= htmlspecialchars($s['skill_level'] ?? 'All levels') ?> &middot; ₱<?= number_format($s['price_per_slot'], 2) ?> per slot
      </p>
      <p>
        <?php if ($left > 0): ?>
          <strong><?= $left ?> of <?= $s['total_slots'] ?> slots left</strong>
        <?php else: ?>
          <span class="full">Full (<?= $s['total_slots'] ?> of <?= $s['total_slots'] ?>)</span>
        <?php endif; ?>
        <?php if ($isMine): ?> &middot; <span class="me">You joined: <?= (int)$mine ?> slot<?= $mine > 1 ? 's' : '' ?></span><?php endif; ?>
      </p>

      <details>
        <summary>See registered players (<?= count($roster) ?>)</summary>
        <ul>
          <?php foreach ($roster as $r): ?>
            <li>
              <?= htmlspecialchars($r['full_name']) ?> (<?= $r['slots_taken'] ?>)
              <?= ($r['user_id'] == $uid) ? '<span class="me">You</span>' : '' ?>
            </li>
          <?php endforeach; ?>
          <?php if (!$roster): ?><li><small>No players yet.</small></li><?php endif; ?>
        </ul>
      </details>

      <?php if ($isMine): ?>
        <form method="post" action="open_play.php" style="margin-top:10px">
          <input type="hidden" name="session_id" value="<?= $s['session_id'] ?>">
          <label>Change slots
            <select name="slots">
              <?php for ($i = 1; $i <= $maxOpt; $i++): ?>
                <option value="<?= $i ?>" <?= $i == $mine ? 'selected' : '' ?>><?= $i ?> slot<?= $i > 1 ? 's' : '' ?></option>
              <?php endfor; ?>
            </select>
          </label>
          <button type="submit" name="action" value="update">Update slots</button>
          <button type="submit" name="action" value="leave" onclick="return confirm('Leave this session?');">Leave session</button>
        </form>
      <?php elseif ($left > 0): ?>
        <form method="post" action="open_play.php" style="margin-top:10px">
          <input type="hidden" name="session_id" value="<?= $s['session_id'] ?>">
          <label>Slots
            <select name="slots">
              <?php for ($i = 1; $i <= $maxOpt; $i++): ?>
                <option value="<?= $i ?>"><?= $i ?> slot<?= $i > 1 ? 's' : '' ?></option>
              <?php endfor; ?>
            </select>
          </label>
          <button type="submit" name="action" value="join">Join</button>
        </form>
      <?php else: ?>
        <p><small>This session is full.</small></p>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</body>
</html>
