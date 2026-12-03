<?php
require 'db.php';
require 'auth.php';   

$error = '';
$email = '';

if (isset($_SESSION['user_id'])) {
    header("Location: " . ($_SESSION['role'] === 'manager' ? "manager.php" : "dashboard.php"));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '' || $password === '') {
        $error = "Please enter your email and password.";
    } else {
        $stmt = $pdo->prepare("SELECT user_id, full_name, password, role FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['name']    = $user['full_name'];

            header("Location: " . ($user['role'] === 'manager' ? "manager.php" : "dashboard.php"));
            exit;
        } else {
            $error = "Incorrect email or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | Dink &amp; Bow</title>
</head>
<body>
  <h1>Login</h1>

  <?php if (isset($_GET['registered'])): ?>
    <p style="color:#5f7a5c;font-weight:bold">Account created! You can now log in.</p>
  <?php endif; ?>

  <?php if ($error !== ''): ?>
    <p style="color:#b3394a;font-weight:bold"><?= htmlspecialchars($error) ?></p>
  <?php endif; ?>

  <form method="post" action="login.php">
    <p><label>Email<br><input type="email" name="email" value="<?= htmlspecialchars($email) ?>"></label></p>
    <p><label>Password<br><input type="password" name="password"></label></p>
    <button type="submit">Login</button>
  </form>

  <p>New here? <a href="register.php">Create an account</a></p>
</body>
</html>
