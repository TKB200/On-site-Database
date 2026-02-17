<?php
require_once 'config.php';

$error = "";
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username === ADMIN_USER && $password === ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        header("Location: admin_dashboard.php");
        exit;
    } else {
        $error = "Invalid credentials!";
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - DB Manager</title>
    <link rel="stylesheet" href="styles.css">
</head>

<body style="display: flex; align-items: center; justify-content: center; min-height: 100vh; background: #eef2f7;">
    <div class="card animate-fade" style="width: 100%; max-width: 400px;">
        <h2 style="text-align: center; margin-bottom: 2rem; color: var(--primary-color);">Admin Verification</h2>

        <?php if ($error): ?>
            <div class="status-msg status-error" style="display: block;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form action="admin_login.php" method="POST">
            <div class="form-group">
                <label>Username</label>
                <input type="text" name="username" required placeholder="Enter username">
            </div>
            <div class="form-group">
                <label>Password</label>
                <input type="password" name="password" required placeholder="Enter password">
            </div>
            <button type="submit" class="admin-btn" style="width: 100%;">Login to Dashboard</button>
        </form>
        <p style="text-align: center; margin-top: 1rem;"><a href="index.php"
                style="text-decoration: none; color: #777; font-size: 0.9rem;">&larr; Back to Home</a></p>
    </div>
</body>

</html>