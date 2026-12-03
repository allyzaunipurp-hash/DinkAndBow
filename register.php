<?php
require 'db.php';

$error = '';
$full_name = $email = $venue_name = $location = '';
$role = 'player';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name  = trim($_POST['full_name'] ?? '');
    $email      = trim($_POST['email'] ?? '');
    $password   = $_POST['password'] ?? '';
    $confirm    = $_POST['confirm'] ?? '';
    $role       = $_POST['role'] ?? 'player';
    $venue_name = trim($_POST['venue_name'] ?? '');
    $location   = trim($_POST['venue_location'] ?? '');
    if ($location === '') { $location = 'Dasmariñas'; }

    if ($full_name === '' || $email === '' || $password === '') {
        $error = "Please fill in all fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } elseif (!in_array($role, ['player', 'manager'])) {
        $error = "Invalid role.";
    } elseif ($role === 'manager' && $venue_name === '') {
        $error = "Venue name is required for managers.";
    } else {
        $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $error = "Email is already registered.";
        } else {
            try {
                $pdo->beginTransaction();

                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "INSERT INTO users (full_name, email, password, role)
                     OUTPUT INSERTED.user_id
                     VALUES (?, ?, ?, ?)"
                );
                $stmt->execute([$full_name, $email, $hash, $role]);
                $new_id = $stmt->fetchColumn();

                if ($role === 'manager') {
                    $stmt = $pdo->prepare(
                        "INSERT INTO venues (manager_id, venue_name, location) VALUES (?, ?, ?)"
                    );
                    $stmt->execute([$new_id, $venue_name, $location]);
                }

                $pdo->commit();
                header("Location: login.php?registered=1");
                exit;
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) { $pdo->rollBack(); }
                $error = "Something went wrong. Please try again.";
              
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register | Dink &amp; Bow</title>
</head>
<body>
  <h1>Register</h1>

  <?php if ($error !== ''): ?>
    <p style="color:#b3394a;font-weight:bold"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <form method="post" action="register.php">
    <p>
      <label><input type="radio" name="role" value="player" <?= $role === 'player' ? 'checked' : '' ?>> Player</label>
      <label><input type="radio" name="role" value="manager" <?= $role === 'manager' ? 'checked' : '' ?>> Venue Manager</label>
    </p>
    <p><label>Full name<br><input type="text" name="full_name" value="<?= htmlspecialchars($full_name) ?>"></label></p>
    <p><label>Email<br><input type="email" name="email" value="<?= htmlspecialchars($email) ?>"></label></p>
    <p><label>Password<br><input type="password" name="password"></label></p>
    <p><label>Confirm password<br><input type="password" name="confirm"></label></p>
    <p><label>Venue name (Venue Managers only)<br><input type="text" name="venue_name" value="<?= htmlspecialchars($venue_name) ?>"></label></p>
    <p><label>Venue location (Venue Managers only)<br><input type="text" name="venue_location" placeholder="Dasmariñas" value="<?= htmlspecialchars($location) ?>"></label></p>
    <button type="submit">Create account</button>
  </form>

  <p>Already have an account? <a href="login.php">Login</a></p>
</body>
</html>
