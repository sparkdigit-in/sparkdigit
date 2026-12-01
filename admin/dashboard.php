
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once __DIR__ . "/../config/database.php";

function h($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

$username = $_SESSION['admin_username'] ?? 'Admin';
$avatarLetter = strtoupper(substr($username, 0, 1));

// ------------------------------------
// DASHBOARD STATISTICS
// ------------------------------------

$totalEnquiries = (int)$conn->query(
    "SELECT COUNT(*) FROM enquiries"
)->fetchColumn();

$newEnquiries = (int)$conn->query(
    "SELECT COUNT(*) FROM enquiries
     WHERE LOWER(status) = 'new'"
)->fetchColumn();

$completedEnquiries = (int)$conn->query(
    "SELECT COUNT(*) FROM enquiries
     WHERE LOWER(status) = 'completed'"
)->fetchColumn();

$pendingEnquiries = (int)$conn->query(
    "SELECT COUNT(*) FROM enquiries
     WHERE COALESCE(LOWER(status), 'new') <> 'completed'"
)->fetchColumn();

// ------------------------------------
// LAST SIX MONTHS ANALYTICS
// ------------------------------------

$monthlyStmt = $conn->prepare("
    SELECT
        DATE_FORMAT(created_at, '%Y-%m') AS month_key,
        COUNT(*) AS total
    FROM enquiries
    WHERE created_at >= DATE_SUB(
        DATE_FORMAT(CURDATE(), '%Y-%m-01'),
        INTERVAL 5 MONTH
    )
    GROUP BY DATE_FORMAT(created_at, '%Y-%m')
    ORDER BY month_key
");

$monthlyStmt->execute();
$monthlyRows = $monthlyStmt->fetchAll(PDO::FETCH_ASSOC);

$monthlyData = [];

foreach ($monthlyRows as $row) {
    $monthlyData[$row['month_key']] = (int)$row['total'];
}

$months = [];
$maxCount = 0;

$currentMonth = new DateTimeImmutable('first day of this month');

for ($i = 5; $i >= 0; $i--) {
    $date = $currentMonth->modify("-$i months");
    $key = $date->format('Y-m');

    $count = $monthlyData[$key] ?? 0;

    $months[] = [
        'label' => $date->format('M'),
        'count' => $count
    ];

    $maxCount = max($maxCount, $count);

}

// SERVICE-WISE ANALYTICS

$serviceStmt = $conn->prepare("
    SELECT service, COUNT(*) AS total
    FROM enquiries
    GROUP BY service
    ORDER BY total DESC
");

$serviceStmt->execute();
$serviceData = $serviceStmt->fetchAll(PDO::FETCH_ASSOC);


// STATUS-WISE ANALYTICS

$statusStmt = $conn->prepare("
    SELECT status, COUNT(*) AS total
    FROM enquiries
    GROUP BY status
    ORDER BY total DESC
");

$statusStmt->execute();
$statusData = $statusStmt->fetchAll(PDO::FETCH_ASSOC);



// ------------------------------------
// RECENT FIVE ENQUIRIES
// ------------------------------------

$recentStmt = $conn->prepare("
    SELECT id, name, email, service, status, created_at
    FROM enquiries
    ORDER BY created_at DESC, id DESC
    LIMIT 5
");

$recentStmt->execute();
$recentEnquiries = $recentStmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Admin Dashboard | Spark Digits</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

:root {
    --maroon: #852638;
    --maroon-dark: #67202f;
    --cream: #f7f2ed;
    --white: #ffffff;
    --text: #30252a;
    --muted: #8b8585;
    --border: #eee8e4;
}

body {
    font-family: Arial, sans-serif;
    background: var(--cream);
    color: var(--text);
}

/* SIDEBAR */

.sidebar {
    width: 260px;
    height: 100vh;
    background: var(--maroon-dark);
    color: white;
    position: fixed;
    top: 0;
    left: 0;
    padding: 30px 20px;
    z-index: 100;
    transition: .35s ease;
    overflow-y: auto;
}

.brand {
    font-size: 23px;
    font-weight: 800;
    letter-spacing: 1px;
    padding: 5px 10px 35px;
}

.brand span {
    color: #edc6cc;
}

.menu-title {
    color: #d6aeb6;
    font-size: 11px;
    letter-spacing: 2px;
    margin: 15px 10px;
}

.nav-link {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 14px 15px;
    margin: 7px 0;
    color: #f5e7e9;
    text-decoration: none;
    border-radius: 10px;
    transition: .3s;
    font-size: 14px;
}

.nav-link:hover,
.nav-link.active {
    background: rgba(255,255,255,.15);
    transform: translateX(5px);
}

.nav-icon {
    font-size: 19px;
    width: 24px;
}

/* MAIN */

.main {
    margin-left: 260px;
    min-height: 100vh;
}

/* TOPBAR */

.topbar {
    min-height: 85px;
    background: white;
    padding: 15px 35px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
    box-shadow: 0 3px 15px #00000008;
}

.topbar h2 {
    font-size: 19px;
}

.profile {
    display: flex;
    align-items: center;
    gap: 12px;
}

.avatar {
    width: 42px;
    height: 42px;
    background: var(--maroon);
    color: white;
    border-radius: 50%;
    display: grid;
    place-items: center;
    font-weight: bold;
}

.profile small {
    color: var(--muted);
    display: inline-block;
    margin-top: 4px;
}

/* CONTENT */

.content {
    padding: 35px;
    animation: fadeUp .7s ease;
}

.welcome h1 {
    font-size: 29px;
    margin-bottom: 10px;
}

.welcome p {
    color: var(--muted);
    font-size: 14px;
}

/* STATISTICS */

.stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-top: 30px;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 15px;
    box-shadow: 0 5px 20px #00000006;
    transition: .3s;
    border: 1px solid var(--border);
}

.stat-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 30px #85263815;
}

.stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
}

.stat-icon {
    width: 43px;
    height: 43px;
    flex-shrink: 0;
    border-radius: 12px;
    background: #f8e9ec;
    display: grid;
    place-items: center;
    font-size: 20px;
}

.stat-card h3 {
    font-size: 28px;
    margin: 20px 0 8px;
}

.stat-card p {
    color: var(--muted);
    font-size: 13px;
}

/* PANELS */

.panel {
    background: white;
    padding: 25px;
    border-radius: 16px;
    box-shadow: 0 5px 20px #00000006;
    margin-top: 25px;
    border: 1px solid var(--border);
}

.panel h3 {
    font-size: 17px;
    margin-bottom: 8px;
}

.panel-subtitle {
    font-size: 12px;
    color: var(--muted);
}

/* ANALYTICS CHART */

.chart {
    height: 220px;
    display: flex;
    align-items: end;
    justify-content: space-around;
    gap: 15px;
    padding: 25px 5px 0;
    border-bottom: 1px solid #eee;
    margin-top: 10px;
}

.bar-group {
    height: 100%;
    flex: 1;
    display: flex;
    align-items: end;
    justify-content: center;
}

.bar {
    width: 35px;
    max-width: 80%;
    min-height: 3px;
    background: var(--maroon);
    border-radius: 7px 7px 0 0;
    transition: height .7s ease;
    animation: grow 1s ease backwards;
}

.bar:hover {
    background: #b45b6e;
}

.chart-labels {
    display: flex;
    justify-content: space-around;
    gap: 10px;
    color: var(--muted);
    font-size: 11px;
    padding-top: 12px;
    text-align: center;
}

.chart-labels span {
    flex: 1;
}

/* SERVICE & STATUS ANALYTICS */

.analytics-item {
    margin-top: 22px;
}

.analytics-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 9px;
    font-size: 13px;
    gap: 10px;
}

.analytics-info span {
    color: var(--text);
}

.analytics-info strong {
    color: var(--maroon);
}

.analytics-track {
    width: 100%;
    height: 9px;
    background: #f1e9e6;
    border-radius: 20px;
    overflow: hidden;
}

.analytics-fill {
    height: 100%;
    background: linear-gradient(
        90deg,
        var(--maroon-dark),
        var(--maroon)
    );
    border-radius: 20px;
    transition: width .8s ease;
}

/* Reduce Analytics White Box Size */

#service-analytics,
#status-analytics {
    padding: 18px 20px;
}

/* Reduce Analytics Box Width */

#service-analytics,
#status-analytics {
    width: 100%;

    margin-right: auto;
}


/* Service & Status Boxes Side by Side */

.analytics-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
    align-items: stretch;
}

.analytics-grid .panel {
    margin-top: 15px;
    width: 100%;
    height: 100%;
    box-sizing: border-box;
}

@media(max-width: 800px) {
    .analytics-grid {
        grid-template-columns: 1fr;
    }
}

/* RECENT ENQUIRIES TABLE */

.table-wrapper {
    width: 100%;
    overflow-x: auto;
    margin-top: 20px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 15px 12px;
    text-align: left;
    border-bottom: 1px solid #f0ece9;
    font-size: 13px;
}

th {
    color: #777;
    font-size: 12px;
    background: #faf7f5;
}

td {
    color: var(--text);
}

.status {
    display: inline-block;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: bold;
    background: #f1eeee;
    color: #555;
    white-space: nowrap;
}

.status-new {
    background: #fff1d8;
    color: #956000;
}

.status-completed {
    background: #e6f6eb;
    color: #23733c;
}

.status-contacted {
    background: #e7efff;
    color: #315caa;
}

.status-in_progress {
    background: #f2e8ff;
    color: #7141a5;
}

.empty {
    padding: 25px;
    text-align: center;
    color: var(--muted);
}

/* QUICK OVERVIEW */

.activity-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 17px 0;
    border-bottom: 1px solid #f0ece9;
}

.activity-item:last-child {
    border: none;
}

.activity-icon {
    width: 40px;
    height: 40px;
    flex-shrink: 0;
    background: #f8e9ec;
    color: var(--maroon);
    display: grid;
    place-items: center;
    border-radius: 10px;
}

.activity-item strong {
    font-size: 13px;
}

.activity-item p {
    font-size: 12px;
    color: var(--muted);
    margin-top: 5px;
}

/* BUTTONS */

.logout {
    background: var(--maroon);
    color: white;
    text-decoration: none;
    padding: 11px 19px;
    border-radius: 8px;
    font-size: 13px;
    transition: .3s;
    white-space: nowrap;
}

.logout:hover {
    background: var(--maroon-dark);
    transform: translateY(-2px);
}

.view-all {
    display: inline-block;
    margin-top: 18px;
    color: var(--maroon);
    text-decoration: none;
    font-weight: bold;
    font-size: 13px;
}

.view-all:hover {
    text-decoration: underline;
}

/* FOOTER */

.footer {
    padding: 25px 35px;
    text-align: center;
    color: var(--muted);
    font-size: 12px;
}

/* ANIMATIONS */

@keyframes fadeUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

@keyframes grow {
    from {
        transform: scaleY(0);
        transform-origin: bottom;
    }
    to {
        transform: scaleY(1);
        transform-origin: bottom;
    }
}

/* MOBILE MENU */

.menu-toggle {
    display: none;
    background: var(--maroon);
    color: white;
    border: none;
    padding: 9px 13px;
    border-radius: 7px;
    cursor: pointer;
    font-size: 18px;
}

@media(max-width:1100px) {
    .stats {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width:700px) {

    .sidebar {
        transform: translateX(-100%);
    }

    .sidebar.show {
        transform: translateX(0);
    }

    .main {
        margin-left: 0;
    }

    .topbar {
        padding: 15px 18px;
        min-height: 75px;
    }

    .menu-toggle {
        display: block;
    }

    .topbar h2 {
        font-size: 15px;
    }

    .profile-info {
        display: none;
    }

    .content {
        padding: 22px 16px;
    }

    .welcome h1 {
        font-size: 23px;
    }

    .stats {
        gap: 12px;
    }

    .stat-card {
        padding: 16px;
    }

    .stat-card h3 {
        font-size: 23px;
    }

    .stat-card p {
        font-size: 12px;
    }

    .panel {
        padding: 18px;
    }

    .footer {
        padding: 20px;
    }
}

@media(max-width:380px) {
    .stats {
        grid-template-columns: 1fr;
    }

    .logout {
        padding: 9px 12px;
    }
}

</style>
</head>

<body>

<!-- SIDEBAR -->

<aside class="sidebar" id="sidebar">

    <div class="brand">
        SPARK <span>DIGITS</span>
    </div>

    <div class="menu-title">MAIN MENU</div>

    <a href="dashboard.php" class="nav-link active">
        <span class="nav-icon">⌂</span>
        Dashboard
    </a>

    <a href="enquiries.php" class="nav-link">
        <span class="nav-icon">✉</span>
        Enquiries
    </a>

    <a href="#analytics" class="nav-link">
        <span class="nav-icon">▥</span>
        Analytics
    </a>

    <div class="menu-title">SETTINGS</div>

    <a href="settings.php" class="nav-link">
        <span class="nav-icon">⚙</span>
        Settings
    </a>

    <a href="logout.php" class="nav-link">
        <span class="nav-icon">⇥</span>
        Logout
    </a>

</aside>

<!-- MAIN CONTENT -->

<div class="main">

    <header class="topbar">

        <div style="display:flex;align-items:center;gap:15px;">

            <button class="menu-toggle" onclick="toggleMenu()">
                ☰
            </button>

            <h2>Dashboard Overview</h2>

        </div>

        <div class="profile">

            <div class="avatar">
                <?= h($avatarLetter) ?>
            </div>

            <div class="profile-info">
                <strong><?= h($username) ?></strong>
                <br>
                <small>Administrator</small>
            </div>

            <a href="logout.php" class="logout">Logout</a>

        </div>

    </header>

    <main class="content">

        <!-- WELCOME -->

        <section class="welcome">

            <h1>Welcome Back, <?= h($username) ?>!</h1>

            <p>
                Here's what's happening with your Spark Digits website.
            </p>

        </section>

        <!-- LIVE STATISTICS -->

        <section class="stats">

            <div class="stat-card">
                <div class="stat-top">
                    <p>Total Enquiries</p>
                    <div class="stat-icon">✉</div>
                </div>

                <h3><?= $totalEnquiries ?></h3>
                <p>All customer enquiries</p>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <p>New Enquiries</p>
                    <div class="stat-icon">✦</div>
                </div>

                <h3><?= $newEnquiries ?></h3>
                <p>Waiting for review</p>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <p>Pending Enquiries</p>
                    <div class="stat-icon">◷</div>
                </div>

                <h3><?= $pendingEnquiries ?></h3>
                <p>Not yet completed</p>
            </div>

            <div class="stat-card">
                <div class="stat-top">
                    <p>Completed Enquiries</p>
                    <div class="stat-icon">✓</div>
                </div>

                <h3><?= $completedEnquiries ?></h3>
                <p>Successfully completed</p>
            </div>

        </section>

        <!-- ANALYTICS -->

        <section class="panel" id="analytics">

            <h3>Enquiry Analytics</h3>

            <p class="panel-subtitle">
                Actual monthly customer enquiries - Last 6 Months
            </p>

            <div class="chart">

                <?php foreach ($months as $month): ?>

                    <?php
                        $height = $maxCount > 0
                            ? max(3, ($month['count'] / $maxCount) * 100)
                            : 3;
                    ?>

                    <div class="bar-group">

                        <div
                            class="bar"
                            title="<?= $month['count'] ?> enquiries"
                            style="height: <?= $height ?>%;"
                        ></div>

                    </div>

                <?php endforeach; ?>

            </div>

            <div class="chart-labels">

                <?php foreach ($months as $month): ?>

                    <span>
                        <?= h($month['label']) ?>
                        <br>
                        <?= $month['count'] ?>
                    </span>

                <?php endforeach; ?>

            </div>

        </section>


<!-- SERVICE WISE ANALYTICS -->
<div class="analytics-grid">

<section class="panel" id="service-analytics">

    <h3>Service-wise Enquiries</h3>
    <p class="panel-subtitle">
        Customer enquiries by service
    </p>

    <?php
    $maxService = 1;

    foreach ($serviceData as $item) {
        $maxService = max($maxService, (int)$item['total']);
    }
    ?>

    <?php foreach ($serviceData as $item): ?>

        <?php
        $width = ((int)$item['total'] / $maxService) * 100;
        ?>

        <div class="analytics-item">
            <div class="analytics-info">
                <span><?= h($item['service'] ?: 'Other') ?></span>
                <strong><?= (int)$item['total'] ?></strong>
            </div>

            <div class="analytics-track">
                <div class="analytics-fill"
                     style="width: <?= $width ?>%;">
                </div>
            </div>
        </div>

    <?php endforeach; ?>

</section>


<!-- STATUS WISE ANALYTICS -->

<section class="panel" id="status-analytics">

    <h3>Status-wise Enquiries</h3>
    <p class="panel-subtitle">
        Enquiries by current status
    </p>

    <?php
    $maxStatus = 1;

    foreach ($statusData as $item) {
        $maxStatus = max($maxStatus, (int)$item['total']);
    }
    ?>

    <?php foreach ($statusData as $item): ?>

        <?php
        $width = ((int)$item['total'] / $maxStatus) * 100;
        ?>

        <div class="analytics-item">
            <div class="analytics-info">
                <span><?= h($item['status']) ?></span>
                <strong><?= (int)$item['total'] ?></strong>
            </div>

            <div class="analytics-track">
                <div class="analytics-fill"
                    style="width: <?= $width ?>%;">
                </div>
            </div>
        </div>

    <?php endforeach; ?>

</section>

</div>

        <!-- RECENT ENQUIRIES -->

        <section class="panel">

            <h3>Recent Enquiries</h3>

            <p class="panel-subtitle">
                Latest 5 customer enquiries received on your website.
            </p>

            <?php if (count($recentEnquiries) > 0): ?>

                <div class="table-wrapper">

                    <table>

                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Customer</th>
                                <th>Email</th>
                                <th>Service</th>
                                <th>Status</th>
                                <th>Date</th>
                            </tr>
                        </thead>

                        <tbody>

                            <?php foreach ($recentEnquiries as $enquiry): ?>

                                <?php
                                    $status = strtolower(
                                        trim($enquiry['status'] ?? 'new')
                                    );

                                    $statusClass = in_array(
                                        $status,
                                        ['new', 'completed', 'contacted', 'in_progress'],
                                        true
                                    ) ? 'status-' . $status : '';
                                ?>

                                <tr>

                                    <td>#<?= (int)$enquiry['id'] ?></td>

                                    <td><?= h($enquiry['name']) ?></td>

                                    <td><?= h($enquiry['email']) ?></td>

                                    <td><?= h($enquiry['service'] ?: 'N/A') ?></td>

                                    <td>
                                        <span class="status <?= h($statusClass) ?>">
                                            <?= h(ucwords(str_replace('_', ' ', $status))) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?= $enquiry['created_at']
                                            ? h(date('d M Y', strtotime($enquiry['created_at'])))
                                            : 'N/A' ?>
                                    </td>

                                </tr>

                            <?php endforeach; ?>

                        </tbody>

                    </table>

                </div>

            <?php else: ?>

                <div class="empty">
                    No enquiries received yet.
                </div>

            <?php endif; ?>

            <a href="enquiries.php" class="view-all">
                View All Enquiries →
            </a>

        </section>

        <!-- QUICK OVERVIEW -->

        <section class="panel">

            <h3>Quick Overview</h3>

            <p class="panel-subtitle">
                Admin panel information
            </p>

            <div class="activity">

                <div class="activity-item">

                    <div class="activity-icon">✓</div>

                    <div>
                        <strong>Admin Login Active</strong>
                        <p>Your account is authenticated.</p>
                    </div>

                </div>

                <div class="activity-item">

                    <div class="activity-icon">✉</div>

                    <div>
                        <strong>Enquiry Management</strong>
                        <p>Database connected successfully.</p>
                    </div>

                </div>

                <div class="activity-item">

                    <div class="activity-icon">⚙</div>

                    <div>
                        <strong>System Settings</strong>
                        <p>Profile, Password, Notifications and Security settings available.</p>
                    </div>

                </div>

            </div>

            <a href="settings.php" class="view-all">
                Manage Settings →
            </a>

        </section>

    </main>

    <footer class="footer">
        © 2026 Spark Digits. All Rights Reserved.
    </footer>

</div>

<script>

function toggleMenu() {
    document.getElementById("sidebar").classList.toggle("show");
}

// Close mobile sidebar after selecting a menu link
document.querySelectorAll(".sidebar .nav-link").forEach(function(link) {
    link.addEventListener("click", function() {
        document.getElementById("sidebar").classList.remove("show");
    });
});

</script>

</body>
</html>
