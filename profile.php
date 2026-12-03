<?php
require 'db.php';
require 'auth.php';
require_login();

$uid = $_SESSION['user_id'];
$err = '';
$msg = '';

$sports = ['Pickleball', 'Badminton', 'Tennis'];
$levels = ['Beginner', 'Intermediate', 'Advanced'];

function e($s) { return htmlspecialchars((string)$s); }

if (isset($_GET['saved'])) { $msg = "Profile saved."; }

$stmt = $pdo->prepare(
    "SELECT full_name, email, role, avatar_path, preferred_sport, skill_level, location, contact_no
     FROM users WHERE user_id = ?"
);
$stmt->execute([$uid]);
$u = $stmt->fetch(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name    = trim($_POST['full_name'] ?? '');
    $contact = trim($_POST['contact_no'] ?? '');
    $loc     = trim($_POST['location'] ?? '');
    $sport   = $_POST['preferred_sport'] ?? '';
    $level   = $_POST['skill_level'] ?? '';
    $avatar  = $u['avatar_path'];
    $oldAvatar = $u['avatar_path'];

    if ($name === '' || strlen($name) > 100) {
        $err = "Please enter your name (up to 100 characters).";
    } elseif ($contact !== '' && !preg_match('/^[0-9+\-\s]{7,20}$/', $contact)) {
        $err = "Please enter a valid contact number.";
    } elseif (strlen($loc) > 100) {
        $err = "Location is too long.";
    } elseif ($sport !== '' && !in_array($sport, $sports)) {
        $err = "Invalid sport.";
    } elseif ($level !== '' && !in_array($level, $levels)) {
        $err = "Invalid skill level.";
    } else {
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] !== UPLOAD_ERR_NO_FILE) {
            $f = $_FILES['avatar'];
            $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

            if ($f['error'] !== UPLOAD_ERR_OK) {
                $err = "Upload failed. Please try again.";
            } elseif ($f['size'] > 2 * 1024 * 1024) {
                $err = "The image must be 2 MB or smaller.";
            } else {
                $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
                if (!isset($allowed[$mime]) || @getimagesize($f['tmp_name']) === false) {
                    $err = "Only JPG, PNG, or WEBP images are allowed.";
                } else {
                    $dir = __DIR__ . '/uploads/avatars';
                    if (!is_dir($dir)) { mkdir($dir, 0755, true); }

                    $file = 'u' . $uid . '_' . bin2hex(random_bytes(6)) . '.' . $allowed[$mime];
                    if (move_uploaded_file($f['tmp_name'], $dir . '/' . $file)) {
                        $avatar = 'uploads/avatars/' . $file;
                    } else {
                        $err = "Could not save the image.";
                    }
                }
            }
        }

        if ($err === '') {
            try {
                $stmt = $pdo->prepare(
                    "UPDATE users
                     SET full_name = ?, contact_no = ?, location = ?, preferred_sport = ?, skill_level = ?, avatar_path = ?
                     WHERE user_id = ?"
                );
                $stmt->execute([
                    $name,
                    $contact !== '' ? $contact : null,
                    $loc     !== '' ? $loc     : null,
                    $sport   !== '' ? $sport   : null,
                    $level   !== '' ? $level   : null,
                    $avatar,
                    $uid
                ]);

                if ($oldAvatar && $oldAvatar !== $avatar && strpos($oldAvatar, 'uploads/avatars/') === 0) {
                    @unlink(__DIR__ . '/' . $oldAvatar);
                }

                $_SESSION['name'] = $name;
                header("Location: profile.php?saved=1");
                exit;
            } catch (PDOException $ex) {
                $err = "Something went wrong. Please try again.";
            }
        }
    }

    $u['full_name'] = $name;       $u['contact_no'] = $contact;
    $u['location']  = $loc;        $u['preferred_sport'] = $sport;
    $u['skill_level'] = $level;
}

$home = ($u['role'] === 'manager') ? 'manager.php' : 'dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>My Profile | Dink &amp; Bow</title>
<style>
  body { font-family: Arial, sans-serif; max-width: 700px; margin: 24px auto; padding: 0 16px; }
  .ok  { color: #5f7a5c; font-weight: bold; }
  .bad { color: #b3394a; font-weight: bold; }
  .card { border: 1px solid #f4c6d3; border-radius: 12px; padding: 20px; }
  .avatar { width: 110px; height: 110px; border-radius: 50%; object-fit: cover; background: #d98aa4; color: #fff;
            display: flex; align-items: center; justify-content: center; font-size: 2.6rem; margin-bottom: 10px; }
  label { display: block; margin-top: 12px; font-weight: bold; font-size: .9rem; }
  input, select { width: 100%; padding: 8px; box-sizing: border-box; }
  input[readonly] { background: #eee; }
  button { margin-top: 16px; padding: 8px 20px; cursor: pointer; }
  small { color: #7a5563; }
</style>
</head>
<body>
  <p>
    Hello, <?= e($_SESSION['name']) ?> |
    <a href="<?= $home ?>">Dashboard</a> |
    <a href="logout.php">Logout</a>
  </p>

  <h1>My Profile</h1>
  <?php if ($msg !== ''): ?><p class="ok"><?= e($msg) ?></p><?php endif; ?>
  <?php if ($err !== ''): ?><p class="bad"><?= e($err) ?></p><?php endif; ?>

  <div class="card">
    <?php if (!empty($u['avatar_path'])): ?>
      <img class="avatar" src="<?= e($u['avatar_path']) ?>" alt="Your avatar">
    <?php else: ?>
      <div class="avatar"><?= e(strtoupper(substr($u['full_name'], 0, 1))) ?></div>
    <?php endif; ?>
    <p><small>Role: <?= e(ucfirst($u['role'])) ?></small></p>

    <form method="post" action="profile.php" enctype="multipart/form-data">
      <label>Avatar (JPG, PNG, or WEBP, up to 2 MB)
        <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp">
      </label>

      <label>Full name
        <input type="text" name="full_name" maxlength="100" value="<?= e($u['full_name']) ?>">
      </label>

      <label>Email
        <input type="email" value="<?= e($u['email']) ?>" readonly>
      </label>

      <label>Contact number
        <input type="text" name="contact_no" placeholder="09XX XXX XXXX" value="<?= e($u['contact_no']) ?>">
      </label>

      <label>Location
        <input type="text" name="location" placeholder="Dasmariñas" value="<?= e($u['location']) ?>">
      </label>

      <label>Preferred sport
        <select name="preferred_sport">
          <option value="">-- Select --</option>
          <?php foreach ($sports as $s): ?>
            <option <?= $u['preferred_sport'] === $s ? 'selected' : '' ?>><?= $s ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <label>Skill level
        <select name="skill_level">
          <option value="">-- Select --</option>
          <?php foreach ($levels as $l): ?>
            <option <?= $u['skill_level'] === $l ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </label>

      <button type="submit">Save profile</button>
    </form>
  </div>
</body>
</html>
