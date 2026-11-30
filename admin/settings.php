
<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

$adminId = (int) $_SESSION['admin_id'];
$message = "";
$error = "";

if (empty($_SESSION['settings_csrf'])) {
    $_SESSION['settings_csrf'] = bin2hex(random_bytes(32));
}

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Get admin details
$stmt = $conn->prepare(
    "SELECT id, username, email, password_hash
     FROM admins WHERE id = :id LIMIT 1"
);
$stmt->execute([':id' => $adminId]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$admin) {
    session_destroy();
    header("Location: login.php");
    exit;
}

// Get notification preferences
$stmt = $conn->prepare(
    "SELECT new_enquiry_notifications, email_notifications
     FROM admin_settings WHERE admin_id = :id"
);
$stmt->execute([':id' => $adminId]);
$preferences = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
    'new_enquiry_notifications' => 1,
    'email_notifications' => 0
];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    if (!hash_equals(
        $_SESSION['settings_csrf'],
        $_POST['csrf_token'] ?? ''
    )) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $action = $_POST['action'] ?? '';

        // 1. Update Profile
        if ($action === 'profile') {
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');

            if ($username === '' || strlen($username) > 100) {
                $error = "Please enter a valid username.";
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = "Please enter a valid email address.";
            } elseif (strlen($email) > 150) {
                $error = "Email address is too long.";
            } else {
                try {
                    $stmt = $conn->prepare(
                        "UPDATE admins
                         SET username = :username, email = :email
                         WHERE id = :id"
                    );

                    $stmt->execute([
                        ':username' => $username,
                        ':email' => $email,
                        ':id' => $adminId
                    ]);

                    $_SESSION['admin_username'] = $username;
                    $admin['username'] = $username;
                    $admin['email'] = $email;

                    $message = "Profile updated successfully.";

                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $error = "Username or email is already in use.";
                    } else {
                        $error = "Unable to update profile.";
                        error_log($e->getMessage());
                    }
                }
            }
        }

        // 2. Change Password
        elseif ($action === 'password') {
            $current = $_POST['current_password'] ?? '';
            $new = $_POST['new_password'] ?? '';
            $confirm = $_POST['confirm_password'] ?? '';

            if (!password_verify($current, $admin['password_hash'])) {
                $error = "Current password is incorrect.";
            } elseif (strlen($new) < 8) {
                $error = "New password must be at least 8 characters.";
            } elseif ($new !== $confirm) {
                $error = "New passwords do not match.";
            } else {
                $hash = password_hash($new, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "UPDATE admins SET password_hash = :hash WHERE id = :id"
                );
                $stmt->execute([
                    ':hash' => $hash,
                    ':id' => $adminId
                ]);

                $admin['password_hash'] = $hash;
                session_regenerate_id(true);

                $message = "Password changed successfully.";
            }
        }

        // 3. Save Notification Preferences
        elseif ($action === 'notifications') {
            $newEnquiry = isset($_POST['new_enquiry']) ? 1 : 0;
            $emailNotifications = isset($_POST['email_notifications']) ? 1 : 0;

            $stmt = $conn->prepare(
                "INSERT INTO admin_settings
                    (admin_id, new_enquiry_notifications, email_notifications)
                 VALUES (:id, :new_enquiry, :email_notifications)
                 ON DUPLICATE KEY UPDATE
                    new_enquiry_notifications = VALUES(new_enquiry_notifications),
                    email_notifications = VALUES(email_notifications)"
            );

            $stmt->execute([
                ':id' => $adminId,
                ':new_enquiry' => $newEnquiry,
                ':email_notifications' => $emailNotifications
            ]);

            $preferences = [
                'new_enquiry_notifications' => $newEnquiry,
                'email_notifications' => $emailNotifications
            ];

            $message = "Notification preferences saved.";
        }

        else {
            $error = "Invalid settings request.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Settings | Spark Digits</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #f5f0eb;
    color: #30252a;
}

header {
    background: #641f30;
    color: white;
    padding: 22px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

header h2 {
    margin: 0;
}

header a {
    color: white;
    text-decoration: none;
}

.container {
    max-width: 950px;
    margin: 35px auto;
    padding: 0 20px;
}

.intro {
    margin-bottom: 25px;
}

.intro p {
    color: #777;
}

.card {
    background: white;
    padding: 28px;
    border-radius: 15px;
    margin-bottom: 22px;
    box-shadow: 0 5px 20px rgba(0,0,0,.04);
}

.card h2 {
    margin-top: 0;
    color: #641f30;
}

.card-description {
    color: #777;
    font-size: 14px;
    margin-bottom: 22px;
}

label {
    display: block;
    font-weight: bold;
    margin: 16px 0 8px;
}

input[type="text"],
input[type="email"],
input[type="password"] {
    width: 100%;
    padding: 13px;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 15px;
}

input:focus {
    outline: none;
    border-color: #852638;
    box-shadow: 0 0 0 3px #85263815;
}

button {
    margin-top: 20px;
    padding: 13px 22px;
    background: #852638;
    color: white;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
}

button:hover {
    background: #641f30;
}

.notice {
    padding: 14px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.success {
    background: #e8f7ed;
    color: #176b36;
}

.error {
    background: #fff0f0;
    color: #b42318;
}

.check-row {
    display: flex;
    align-items: center;
    gap: 12px;
    margin: 18px 0;
}

.check-row input {
    width: 18px;
    height: 18px;
    accent-color: #852638;
}

.check-row label {
    margin: 0;
    font-weight: normal;
}

.security-info {
    background: #f8e9ed;
    border-radius: 10px;
    padding: 18px;
    line-height: 1.8;
}

.back-link {
    display: inline-block;
    margin-bottom: 20px;
    color: #852638;
    text-decoration: none;
    font-weight: bold;
}

@media(max-width:600px) {
    .card {
        padding: 20px;
    }

    header {
        padding: 18px;
    }
}
</style>
</head>

<body>

<header>
    <h2>SPARK DIGITS</h2>
    <a href="dashboard.php">Dashboard</a>
</header>

<div class="container">

    <a class="back-link" href="dashboard.php">← Back to Dashboard</a>

    <div class="intro">
        <h1>Admin Settings</h1>
        <p>Manage your profile, password, notifications and security.</p>
    </div>

    <?php if ($message): ?>
        <div class="notice success"><?= h($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="notice error"><?= h($error) ?></div>
    <?php endif; ?>

    <!-- 1. PROFILE -->
    <div class="card">
        <h2>1. Admin Profile</h2>
        <p class="card-description">Update your admin username and email address.</p>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['settings_csrf']) ?>">
            <input type="hidden" name="action" value="profile">

            <label>Username</label>
            <input type="text" name="username"
                   maxlength="100" required
                   value="<?= h($admin['username']) ?>">

            <label>Email Address</label>
            <input type="email" name="email"
                   maxlength="150" required
                   value="<?= h($admin['email']) ?>">

            <button type="submit">Save Profile</button>
        </form>
    </div>

    <!-- 2. PASSWORD -->
    <div class="card">
        <h2>2. Change Password</h2>
        <p class="card-description">Use your current password to create a new password.</p>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['settings_csrf']) ?>">
            <input type="hidden" name="action" value="password">

            <label>Current Password</label>
            <input type="password" name="current_password" required>

            <label>New Password</label>
            <input type="password" name="new_password"
                   minlength="8" required>

            <label>Confirm New Password</label>
            <input type="password" name="confirm_password"
                   minlength="8" required>

            <button type="submit">Change Password</button>
        </form>
    </div>

    <!-- 3. NOTIFICATIONS -->
    <div class="card">
        <h2>3. Notification Settings</h2>
        <p class="card-description">Choose which notification preferences you want to save.</p>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['settings_csrf']) ?>">
            <input type="hidden" name="action" value="notifications">

            <div class="check-row">
                <input type="checkbox" id="new_enquiry"
                       name="new_enquiry" value="1"
                       <?= $preferences['new_enquiry_notifications'] ? 'checked' : '' ?>>
                <label for="new_enquiry">New Enquiry Notifications</label>
            </div>

            <div class="check-row">
                <input type="checkbox" id="email_notifications"
                       name="email_notifications" value="1"
                       <?= $preferences['email_notifications'] ? 'checked' : '' ?>>
                <label for="email_notifications">Email Notification Preference</label>
            </div>

            <button type="submit">Save Notifications</button>
        </form>

        <p class="card-description">
            These preferences are saved in your database.
            Actual email delivery requires email service configuration.
        </p>
    </div>

    <!-- 4. SECURITY -->
    <div class="card">
        <h2>4. Security Settings</h2>
        <p class="card-description">Review your admin account security information.</p>

        <div class="security-info">
            <strong>Account ID:</strong> <?= h($admin['id']) ?><br>
            <strong>Login Protection:</strong> Password verification enabled<br>
            <strong>Password Storage:</strong> Secure password hash<br>
            <strong>Session Protection:</strong> Session ID regeneration enabled at login
        </div>

        <p class="card-description">
            Always log out when you finish using the admin panel,
            especially on a shared computer.
        </p>

        <a class="back-link" href="logout.php">Logout from Admin Panel</a>
    </div>

</div>

</body>
</html>
