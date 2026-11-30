
<?php

session_start();

require_once __DIR__ . '/../config/database.php';

// Check admin login
if (empty($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Fetch all enquiries
$stmt = $conn->query("
    SELECT id, name, email, phone, service, message, status, created_at
    FROM enquiries
    ORDER BY created_at DESC
");

$filename = "spark-digits-enquiries-" . date('Y-m-d') . ".csv";

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Excel UTF-8 support
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'ID',
    'Name',
    'Email',
    'Phone',
    'Service',
    'Message',
    'Status',
    'Date'
]);

while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    fputcsv($output, $row);
}

fclose($output);
exit;
