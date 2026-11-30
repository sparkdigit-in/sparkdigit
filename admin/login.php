
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: dashboard.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare(
        "SELECT id, username, password_hash
         FROM admins WHERE username = :username LIMIT 1"
    );

    $stmt->execute([':username' => $username]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($admin && password_verify($password, $admin['password_hash'])) {

        session_regenerate_id(true);

        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];

        header("Location: dashboard.php");
        exit;

    } else {
        $error = "Incorrect username or password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login | Spark Digits</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #f3eee7;
    font-family: Arial, sans-serif;
    padding: 20px;
}

.login-card {
    background: white;
    width: 100%;
    max-width: 420px;
    padding: 42px;
    border-radius: 18px;
    box-shadow: 0 15px 45px rgba(0,0,0,.09);
}

.logo {
    text-align: center;
    color: #852638;
    font-size: 29px;
    font-weight: bold;
    margin-bottom: 8px;
}

.subtitle {
    text-align: center;
    color: #777;
    margin-bottom: 30px;
}

h2 {
    color: #30252a;
    text-align: center;
}

label {
    display: block;
    margin: 18px 0 8px;
    font-weight: 600;
}

input {
    width: 100%;
    padding: 14px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 15px;
}

button {
    width: 100%;
    padding: 15px;
    margin-top: 25px;
    background: #852638;
    color: white;
    border: none;
    border-radius: 8px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

button:hover {
    background: #69202f;
}

.error {
    background: #fff0f0;
    color: #b42318;
    padding: 12px;
    border-radius: 8px;
    text-align: center;
}

.footer {
    text-align: center;
    color: #888;
    font-size: 12px;
    margin-top: 25px;
}


/* PREMIUM ANIMATIONS */

body {
    background: linear-gradient(
        -45deg,
        #f3eee7,
        #eadde0,
        #f8f3ed,
        #e8dce0
    );
    background-size: 400% 400%;
    animation: backgroundMove 12s ease infinite;
}

@keyframes backgroundMove {
    0% { background-position: 0% 50%; }
    50% { background-position: 100% 50%; }
    100% { background-position: 0% 50%; }
}

/* Login Card Animation */

.login-card {
    animation: cardEntrance 1s ease forwards;
    transition: transform .4s ease, box-shadow .4s ease;
}

.login-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 22px 55px rgba(133, 38, 56, .15);
}

@keyframes cardEntrance {
    from {
        opacity: 0;
        transform: translateY(35px) scale(.96);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Logo Animation */

.logo {
    animation: logoEntrance 1.2s ease;
}

@keyframes logoEntrance {
    from {
        opacity: 0;
        letter-spacing: 8px;
    }
    to {
        opacity: 1;
        letter-spacing: normal;
    }
}

/* Input Animation */

input {
    transition: all .3s ease;
}

input:focus {
    outline: none;
    border-color: #852638;
    box-shadow: 0 0 0 4px rgba(133, 38, 56, .10);
}

/* Button Animation */

button {
    transition: all .3s ease;
    position: relative;
    overflow: hidden;
}

button:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 20px rgba(133, 38, 56, .25);
}

button:active {
    transform: scale(.97);
}

/* Accessibility */

@media (prefers-reduced-motion: reduce) {
    *, *::before, *::after {
        animation: none !important;
        transition: none !important;
    }
}

</style>
</head>

<body>

<div class="login-card">

    <div class="logo">SPARK DIGITS</div>

    <div class="subtitle">Admin Control Panel</div>

    <h2>Welcome Back</h2>

    <p class="subtitle">Sign in to manage your website</p>

    <?php if ($error): ?>
        <div class="error">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>Username</label>
        <input type="text" name="username"
               placeholder="Enter username" required>

        <label>Password</label>
        <input type="password" name="password"
               placeholder="Enter password" required>

        <button type="submit">Sign In</button>

    </form>

    <div class="footer">
        © 2026 Spark Digits. All rights reserved.
    </div>

</div>

</body>
</html>
