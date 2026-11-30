
<?php
require_once __DIR__ . '/../config/database.php';

$username = "admin";
$email = "admin@sparkdigits.com";
$password = "spark@123";

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    $stmt = $conn->prepare(
        "INSERT INTO admins (username, email, password_hash)
         VALUES (:username, :email, :password)"
    );

    $stmt->execute([
        ":username" => $username,
        ":email" => $email,
        ":password" => $hash
    ]);

    echo "Admin account created successfully!";

} catch (PDOException $e) {
    http_response_code(500);
    echo "Admin setup failed. Account may already exist.";
    error_log($e->getMessage());
}
?>
