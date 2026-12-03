<?php
require 'db.php';
require 'auth.php';
require_role('manager');

$uid = $_SESSION['user_id'];
$err = '';
$msg = '';

function e($s)       { return htmlspecialchars((string)$s); }
function d($date)    { return date('D, M j, Y', strtotime($date)); }
function t($time)    { return date('g:i A', strtotime(substr($time, 0, 5))); }
function hm($time)   { return substr($time, 0, 5); }
function valid_date($s) { $x = DateTime::createFromFormat('Y-m-d', $s); return $x && $x->format('Y-m-d') === $s; }
function valid_time($s) { return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $s); }
function back($vid, $m) { header("Location: manager.php?venue_id=" . (int)$vid . "&m=" . $m); exit; }

$types  = ['Outdoor', 'Indoor', 'Covered'];
$levels = ['Beginner', 'Intermediate', 'Advanced'];

$messages = [
    'court_added'     => 'Court added.',
    'court_updated'   => 'Court updated.',
    'session_added'   => 'Open Play session created.',
    'session_updated' => 'Open Play session updated.',
    'session_deleted' => 'Open Play session deleted.',
    'session_cancelled' => 'Session had players, so it was cancelled instead of deleted.',
    'block_added'     => 'Hours blocked.',
    'block_removed'   => 'Block removed.',
];
if (isset($_GET['m']) && isset($messages[$_GET['m']])) { $msg = $messages[$_GET['m']]; }

$stmt = $pdo->prepare("SELECT venue_id, venue_name, location FROM venues WHERE manager_id = ? ORDER BY venue_id");
$stmt->execute([$uid]);
$myVenues = $stmt->fetchAll(PDO::FETCH_ASSOC);

if (!$myVenues) {
    echo "<p>You have no venue yet. <a href='logout.php'>Logout</a></p>";
    exit;
}

$vid = (int)($_POST['venue_id'] ?? $_GET['venue_id'] ?? 0);
if (!in_array($vid, array_column($myVenues, 'venue_id'))) { $vid = (int)$myVenues[0]['venue_id']; }
$venueName = '';
foreach ($myVenues as $v) { if ($v['venue_id'] == $vid) { $venueName = $v['venue_name']; } }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['action'] ?? '';
    try {

        if ($a === 'add_court' || $a === 'edit_court') {
            $name   = trim($_POST['court_name'] ?? '');
            $type   = $_POST['court_type'] ?? '';
            $rate   = $_POST['rate'] ?? '';
            $open   = $_POST['open_time'] ?? '';
            $close  = $_POST['close_time'] ?? '';
            $status = $_POST['status'] ?? 'active';

            if ($name === '' || !in_array($type, $types) || !is_numeric($rate) || $rate < 0
                || !valid_time($open) || !valid_time($close) || $close <= $open
                || !in_array($status, ['active', 'inactive'])) {
                $err = "Please check the court details.";
            } elseif ($a === 'add_court') {
                $stmt = $pdo->prepare(
                    "INSERT INTO courts (venue_id, court_name, court_type, rate_per_hour, open_time, close_time)
                     VALUES (?, ?, ?, ?, ?, ?)"
                );
                $stmt->execute([$vid, $name, $type, $rate, $open, $close]);
                back($vid, 'court_added');
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE courts SET court_name = ?, court_type = ?, rate_per_hour = ?,
                                       open_time = ?, close_time = ?, status = ?
                     WHERE court_id = ? AND venue_id = ?"
                );
                $stmt->execute([$name, $type, $rate, $open, $close, $status, (int)$_POST['court_id'], $vid]);
                back($vid, 'court_updated');
            }
        }

        if ($a === 'add_session' || $a === 'edit_session') {
            $title = trim($_POST['title'] ?? '');
            $date  = $_POST['session_date'] ?? '';
            $start = $_POST['start_time'] ?? '';
            $end   = $_POST['end_time'] ?? '';
            $level = $_POST['skill_level'] ?? '';
            $slots = (int)($_POST['total_slots'] ?? 0);
            $price = $_POST['price'] ?? '';
            if (!in_array($level, $levels)) { $level = null; }

            if ($title === '' || !valid_date($date) || !valid_time($start) || !valid_time($end) || $end <= $start
                || $slots < 1 || $slots > 100 || !is_numeric($price) || $price < 0) {
                $err = "Please check the session details.";
            } elseif ($a === 'add_session') {
                if ($date < date('Y-m-d')) {
                    $err = "The date cannot be in the past.";
                } else {
                    $stmt = $pdo->prepare(
                        "INSERT INTO open_play_sessions (venue_id, title, session_date, start_time, end_time, skill_level, total_slots, price_per_slot)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $stmt->execute([$vid, $title, $date, $start, $end, $level, $slots, $price]);
                    back($vid, 'session_added');
                }
            } else {
                $sid = (int)($_POST['session_id'] ?? 0);
                $stmt = $pdo->prepare(
                    "SELECT ISNULL(SUM(slots_taken), 0) FROM open_play_players WHERE session_id = ? AND status = 'joined'"
                );
                $stmt->execute([$sid]);
                $joined = (int)$stmt->fetchColumn();

                if ($slots < $joined) {
                    $err = "Total slots cannot be lower than the $joined slot(s) already taken.";
                } else {
                    $stmt = $pdo->prepare(
                        "UPDATE open_play_sessions
                         SET title = ?, session_date = ?, start_time = ?, end_time = ?,
                             skill_level = ?, total_slots = ?, price_per_slot = ?
                         WHERE session_id = ? AND venue_id = ?"
                    );
                    $stmt->execute([$title, $date, $start, $end, $level, $slots, $price, $sid, $vid]);
                    back($vid, 'session_updated');
                }
            }
        }

        if ($a === 'delete_session') {
            $sid = (int)($_POST['session_id'] ?? 0);

            $stmt = $pdo->prepare("SELECT COUNT(*) FROM open_play_sessions WHERE session_id = ? AND venue_id = ?");
            $stmt->execute([$sid, $vid]);
            if ($stmt->fetchColumn() > 0) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM open_play_players WHERE session_id = ?");
                $stmt->execute([$sid]);
                if ($stmt->fetchColumn() == 0) {
                    $stmt = $pdo->prepare("DELETE FROM open_play_sessions WHERE session_id = ? AND venue_id = ?");
                    $stmt->execute([$sid, $vid]);
                    back($vid, 'session_deleted');
                } else {
                    $stmt = $pdo->prepare("UPDATE open_play_sessions SET status = 'cancelled' WHERE session_id = ? AND venue_id = ?");
                    $stmt->execute([$sid, $vid]);
                    back($vid, 'session_cancelled');
                }
            }
        }

        if ($a === 'add_block') {
            $cid    = (int)($_POST['court_id'] ?? 0);   
            $date   = $_POST['block_date'] ?? '';
            $start  = $_POST['start_time'] ?? '';
            $end    = $_POST['end_time'] ?? '';
            $reason = trim($_POST['reason'] ?? '');

            if (!valid_date($date) || $date < date('Y-m-d') || !valid_time($start) || !valid_time($end) || $end <= $start) {
                $err = "Please check the date and time.";
            } else {
                if ($cid > 0) {
                    $stmt = $pdo->prepare("SELECT COUNT(*) FROM courts WHERE court_id = ? AND venue_id = ?");
                    $stmt->execute([$cid, $vid]);
                    if ($stmt->fetchColumn() == 0) { $err = "Court not found."; }
                }
                if ($err === '') {
                    $stmt = $pdo->prepare(
                        "SELECT COUNT(*) FROM bookings b JOIN courts c ON c.court_id = b.court_id
                         WHERE c.venue_id = ? AND (? = 0 OR c.court_id = ?)
                           AND b.booking_date = ? AND b.status = 'confirmed'
                           AND b.start_time < ? AND b.end_time > ?"
                    );
                    $stmt->execute([$vid, $cid, $cid, $date, $end, $start]);
                    if ($stmt->fetchColumn() > 0) {
                        $err = "There are confirmed bookings in that time range. Cancel them first.";
                    } else {
                        $stmt = $pdo->prepare(
                            "INSERT INTO blocked_hours (venue_id, court_id, block_date, start_time, end_time, reason)
                             VALUES (?, ?, ?, ?, ?, ?)"
                        );
                        $stmt->execute([$vid, $cid > 0 ? $cid : null, $date, $start, $end, $reason !== '' ? $reason : null]);
                        back($vid, 'block_added');
                    }
                }
            }
        }

        if ($a === 'delete_block') {
            $stmt = $pdo->prepare("DELETE FROM blocked_hours WHERE block_id = ? AND venue_id = ?");
            $stmt->execute([(int)($_POST['block_id'] ?? 0), $vid]);
            back($vid, 'block_removed');
        }

    } catch (PDOException $ex) {
        $err = "Something went wrong. Please try again.";
       
    }
}

$stmt = $pdo->prepare("SELECT * FROM courts WHERE venue_id = ? ORDER BY court_name");
$stmt->execute([$vid]);
$courts = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT s.*, ISNULL((SELECT SUM(p.slots_taken) FROM open_play_players p
                         WHERE p.session_id = s.session_id AND p.status = 'joined'), 0) AS taken
     FROM open_play_sessions s WHERE s.venue_id = ? ORDER BY s.session_date DESC, s.start_time"
);
$stmt->execute([$vid]);
$sessions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT b.*, c.court_name FROM blocked_hours b
     LEFT JOIN courts c ON c.court_id = b.court_id
     WHERE b.venue_id = ? AND b.block_date >= CAST(GETDATE() AS date)
     ORDER BY b.block_date, b.start_time"
);
$stmt->execute([$vid]);
$blocks = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare(
    "SELECT TOP 30 b.booking_date, b.start_time, b.end_time, b.reference_no, b.total_price,
            c.court_name, u.full_name
     FROM bookings b
     JOIN courts c ON c.court_id = b.court_id
     JOIN users u ON u.user_id = b.user_id
     WHERE c.venue_id = ? AND b.status = 'confirmed'
       AND (b.booking_date > CAST(GETDATE() AS date)
            OR (b.booking_date = CAST(GETDATE() AS date) AND b.end_time > CAST(GETDATE() AS time)))
     ORDER BY b.booking_date, b.start_time"
);
$stmt->execute([$vid]);
$bookings = $stmt->fetchAll(PDO::FETCH_ASSOC);

$rosterStmt = $pdo->prepare(
    "SELECT u.full_name, p.slots_taken FROM open_play_players p
     JOIN users u ON u.user_id = p.user_id
     WHERE p.session_id = ? AND p.status = 'joined' ORDER BY p.joined_at"
);

$upSessions = 0;
foreach ($sessions as $s) {
    if ($s['status'] !== 'cancelled' && $s['session_date'] >= date('Y-m-d')) { $upSessions++; }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manager Dashboard | Dink &amp; Bow</title>
<style>
  body { font-family: Arial, sans-serif; max-width: 1000px; margin: 24px auto; padding: 0 16px; }
  .ok  { color: #5f7a5c; font-weight: bold; }
  .bad { color: #b3394a; font-weight: bold; }
  .card { border: 1px solid #f4c6d3; border-radius: 12px; padding: 16px; margin-bottom: 20px; }
  .stats { display: flex; gap: 16px; flex-wrap: wrap; margin-bottom: 20px; }
  .stat { border: 1px solid #f4c6d3; border-radius: 12px; padding: 12px 20px; text-align: center; }
  .stat b { display: block; font-size: 1.8rem; color: #8f3d5c; }
  table { width: 100%; border-collapse: collapse; font-size: .92rem; }
  th, td { text-align: left; padding: 8px; border-bottom: 1px solid #f4c6d3; vertical-align: top; }
  small { color: #7a5563; }
  .form-row { display: flex; gap: 12px; flex-wrap: wrap; align-items: end; margin-top: 12px; }
  .form-row label { display: block; font-size: .85rem; }
  .form-row input, .form-row select { padding: 6px; }
  details { margin-top: 6px; }
  button { cursor: pointer; }
</style>
</head>
<body>
  <p>Hello, <?= e($_SESSION['name']) ?> | <a href="logout.php">Logout</a></p>
  <h1>Manager Dashboard</h1>

  <?php if (count($myVenues) > 1): ?>
    <form method="get" action="manager.php">
      <label>Venue
        <select name="venue_id" onchange="this.form.submit()">
          <?php foreach ($myVenues as $v): ?>
            <option value="<?= $v['venue_id'] ?>" <?= $v['venue_id'] == $vid ? 'selected' : '' ?>><?= e($v['venue_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </form>
  <?php else: ?>
    <p><strong><?= e($venueName) ?></strong></p>
  <?php endif; ?>

  <?php if ($msg !== ''): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
  <?php if ($err !== ''): ?><p class="bad"><?= e($err) ?></p><?php endif; ?>

  <div class="stats">
    <div class="stat"><b><?= count($bookings) ?></b>Upcoming bookings</div>
    <div class="stat"><b><?= $upSessions ?></b>Open Play sessions</div>
    <div class="stat"><b><?= count($blocks) ?></b>Blocked time ranges</div>
    <div class="stat"><b><?= count($courts) ?></b>Courts</div>
  </div>

  <!-- ================= COURTS ================= -->
  <div class="card">
    <h2>Manage Court Rentals</h2>
    <?php if (!$courts): ?><p><small>No courts yet. Add one below.</small></p><?php endif; ?>
    <?php if ($courts): ?>
    <table>
      <thead><tr><th>Court</th><th>Type</th><th>Rate per hour</th><th>Open hours</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($courts as $c): ?>
        <tr>
          <td><?= e($c['court_name']) ?></td>
          <td><?= e($c['court_type']) ?></td>
          <td>₱<?= number_format($c['rate_per_hour'], 2) ?></td>
          <td><?= t($c['open_time']) ?> to <?= t($c['close_time']) ?></td>
          <td><?= e($c['status']) ?></td>
          <td>
            <details>
              <summary>Edit</summary>
              <form method="post" action="manager.php">
                <input type="hidden" name="action" value="edit_court">
                <input type="hidden" name="venue_id" value="<?= $vid ?>">
                <input type="hidden" name="court_id" value="<?= $c['court_id'] ?>">
                <div class="form-row">
                  <label>Name<br><input type="text" name="court_name" value="<?= e($c['court_name']) ?>"></label>
                  <label>Type<br>
                    <select name="court_type">
                      <?php foreach ($types as $ty): ?><option <?= $ty === $c['court_type'] ? 'selected' : '' ?>><?= $ty ?></option><?php endforeach; ?>
                    </select>
                  </label>
                  <label>Rate (₱)<br><input type="number" step="0.01" min="0" name="rate" value="<?= e($c['rate_per_hour']) ?>"></label>
                  <label>Opens<br><input type="time" name="open_time" value="<?= hm($c['open_time']) ?>"></label>
                  <label>Closes<br><input type="time" name="close_time" value="<?= hm($c['close_time']) ?>"></label>
                  <label>Status<br>
                    <select name="status">
                      <option value="active" <?= $c['status'] === 'active' ? 'selected' : '' ?>>active</option>
                      <option value="inactive" <?= $c['status'] === 'inactive' ? 'selected' : '' ?>>inactive</option>
                    </select>
                  </label>
                  <button type="submit">Save</button>
                </div>
              </form>
            </details>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>

    <h3>Add a court</h3>
    <form method="post" action="manager.php">
      <input type="hidden" name="action" value="add_court">
      <input type="hidden" name="venue_id" value="<?= $vid ?>">
      <div class="form-row">
        <label>Name<br><input type="text" name="court_name" placeholder="Court 3"></label>
        <label>Type<br><select name="court_type"><?php foreach ($types as $ty): ?><option><?= $ty ?></option><?php endforeach; ?></select></label>
        <label>Rate (₱)<br><input type="number" step="0.01" min="0" name="rate" value="350"></label>
        <label>Opens<br><input type="time" name="open_time" value="06:00"></label>
        <label>Closes<br><input type="time" name="close_time" value="22:00"></label>
        <button type="submit">Add court</button>
      </div>
    </form>
    <p><small>To remove a court, set its status to inactive. Players will no longer see it.</small></p>
  </div>

  <!-- ================= OPEN PLAY ================= -->
  <div class="card">
    <h2>Manage Open Play</h2>
    <?php if (!$sessions): ?><p><small>No sessions yet. Create one below.</small></p><?php endif; ?>
    <?php if ($sessions): ?>
    <table>
      <thead><tr><th>Date and time</th><th>Title</th><th>Level</th><th>Slots</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($sessions as $s):
          $rosterStmt->execute([$s['session_id']]);
          $roster = $rosterStmt->fetchAll(PDO::FETCH_ASSOC);
      ?>
        <tr>
          <td><?= d($s['session_date']) ?><br><small><?= t($s['start_time']) ?> to <?= t($s['end_time']) ?></small></td>
          <td><?= e($s['title']) ?><br><small>₱<?= number_format($s['price_per_slot'], 2) ?> per slot</small></td>
          <td><?= e($s['skill_level'] ?? 'All levels') ?></td>
          <td><?= (int)$s['taken'] ?> / <?= $s['total_slots'] ?></td>
          <td><?= e($s['status']) ?></td>
          <td>
            <details>
              <summary>Roster (<?= count($roster) ?>)</summary>
              <ul>
                <?php foreach ($roster as $r): ?><li><?= e($r['full_name']) ?> (<?= $r['slots_taken'] ?>)</li><?php endforeach; ?>
                <?php if (!$roster): ?><li><small>No players yet.</small></li><?php endif; ?>
              </ul>
            </details>
            <details>
              <summary>Edit</summary>
              <form method="post" action="manager.php">
                <input type="hidden" name="action" value="edit_session">
                <input type="hidden" name="venue_id" value="<?= $vid ?>">
                <input type="hidden" name="session_id" value="<?= $s['session_id'] ?>">
                <div class="form-row">
                  <label>Title<br><input type="text" name="title" value="<?= e($s['title']) ?>"></label>
                  <label>Date<br><input type="date" name="session_date" value="<?= e($s['session_date']) ?>"></label>
                  <label>Start<br><input type="time" name="start_time" value="<?= hm($s['start_time']) ?>"></label>
                  <label>End<br><input type="time" name="end_time" value="<?= hm($s['end_time']) ?>"></label>
                  <label>Level<br>
                    <select name="skill_level">
                      <option value="">All levels</option>
                      <?php foreach ($levels as $lv): ?><option <?= $lv === $s['skill_level'] ? 'selected' : '' ?>><?= $lv ?></option><?php endforeach; ?>
                    </select>
                  </label>
                  <label>Total slots<br><input type="number" min="1" max="100" name="total_slots" value="<?= $s['total_slots'] ?>"></label>
                  <label>Price (₱)<br><input type="number" step="0.01" min="0" name="price" value="<?= e($s['price_per_slot']) ?>"></label>
                  <button type="submit">Save</button>
                </div>
              </form>
            </details>
            <form method="post" action="manager.php" onsubmit="return confirm('Delete this session?');" style="margin-top:6px">
              <input type="hidden" name="action" value="delete_session">
              <input type="hidden" name="venue_id" value="<?= $vid ?>">
              <input type="hidden" name="session_id" value="<?= $s['session_id'] ?>">
              <button type="submit">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>

    <h3>Create a session</h3>
    <form method="post" action="manager.php">
      <input type="hidden" name="action" value="add_session">
      <input type="hidden" name="venue_id" value="<?= $vid ?>">
      <div class="form-row">
        <label>Title<br><input type="text" name="title" placeholder="Sunday Social"></label>
        <label>Date<br><input type="date" name="session_date" min="<?= date('Y-m-d') ?>"></label>
        <label>Start<br><input type="time" name="start_time" value="16:00"></label>
        <label>End<br><input type="time" name="end_time" value="18:00"></label>
        <label>Level<br>
          <select name="skill_level"><option value="">All levels</option><?php foreach ($levels as $lv): ?><option><?= $lv ?></option><?php endforeach; ?></select>
        </label>
        <label>Total slots<br><input type="number" min="1" max="100" name="total_slots" value="8"></label>
        <label>Price (₱)<br><input type="number" step="0.01" min="0" name="price" value="150"></label>
        <button type="submit">Create session</button>
      </div>
    </form>
  </div>

  <!-- ================= BLOCKED HOURS ================= -->
  <div class="card">
    <h2>Block Unavailable Hours</h2>
    <?php if (!$blocks): ?><p><small>No blocked hours.</small></p><?php endif; ?>
    <?php if ($blocks): ?>
    <table>
      <thead><tr><th>Court</th><th>Date</th><th>Time</th><th>Reason</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($blocks as $b): ?>
        <tr>
          <td><?= e($b['court_name'] ?? 'All courts') ?></td>
          <td><?= d($b['block_date']) ?></td>
          <td><?= t($b['start_time']) ?> to <?= t($b['end_time']) ?></td>
          <td><?= e($b['reason'] ?? '') ?></td>
          <td>
            <form method="post" action="manager.php">
              <input type="hidden" name="action" value="delete_block">
              <input type="hidden" name="venue_id" value="<?= $vid ?>">
              <input type="hidden" name="block_id" value="<?= $b['block_id'] ?>">
              <button type="submit">Unblock</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>

    <h3>Block hours</h3>
    <form method="post" action="manager.php">
      <input type="hidden" name="action" value="add_block">
      <input type="hidden" name="venue_id" value="<?= $vid ?>">
      <div class="form-row">
        <label>Court<br>
          <select name="court_id">
            <option value="0">All courts</option>
            <?php foreach ($courts as $c): ?><option value="<?= $c['court_id'] ?>"><?= e($c['court_name']) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label>Date<br><input type="date" name="block_date" min="<?= date('Y-m-d') ?>"></label>
        <label>From<br><input type="time" name="start_time" value="08:00"></label>
        <label>To<br><input type="time" name="end_time" value="12:00"></label>
        <label>Reason<br><input type="text" name="reason" placeholder="Maintenance"></label>
        <button type="submit">Block hours</button>
      </div>
    </form>
  </div>

  <!-- ================= UPCOMING BOOKINGS ================= -->
  <div class="card">
    <h2>Upcoming Court Bookings</h2>
    <?php if (!$bookings): ?><p><small>No upcoming bookings.</small></p><?php endif; ?>
    <?php if ($bookings): ?>
    <table>
      <thead><tr><th>Date and time</th><th>Court</th><th>Player</th><th>Reference</th><th>Amount</th></tr></thead>
      <tbody>
      <?php foreach ($bookings as $b): ?>
        <tr>
          <td><?= d($b['booking_date']) ?><br><small><?= t($b['start_time']) ?> to <?= t($b['end_time']) ?></small></td>
          <td><?= e($b['court_name']) ?></td>
          <td><?= e($b['full_name']) ?></td>
          <td><?= e($b['reference_no']) ?></td>
          <td>₱<?= number_format($b['total_price'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</body>
</html>
