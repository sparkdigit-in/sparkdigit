
<?php
session_start();

if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

require_once "../config/database.php";

// CSRF protection
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$csrf = $_SESSION['csrf_token'];

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Available statuses
$statuses = [
    'new',
    'contacted',
    'in_progress',
    'completed'
];

$message = '';

try {

    // UPDATE STATUS / DELETE ENQUIRY
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        if (
            !isset($_POST['csrf_token']) ||
            !hash_equals($csrf, $_POST['csrf_token'])
        ) {
            die("Invalid request. Please refresh the page.");
        }

        $action = $_POST['action'] ?? '';
        $id = filter_var($_POST['id'] ?? '', FILTER_VALIDATE_INT);

        if (!$id || $id < 1) {
            die("Invalid enquiry ID.");
        }

        if ($action === 'update_status') {

            $status = $_POST['status'] ?? '';

            if (!in_array($status, $statuses, true)) {
                die("Invalid status.");
            }

            $stmt = $conn->prepare(
                "UPDATE enquiries SET status = :status WHERE id = :id"
            );

            $stmt->execute([
                ':status' => $status,
                ':id' => $id
            ]);

            $_SESSION['flash'] = "Enquiry status updated successfully!";

        } elseif ($action === 'delete') {

            $stmt = $conn->prepare(
                "DELETE FROM enquiries WHERE id = :id"
            );

            $stmt->execute([':id' => $id]);

            $_SESSION['flash'] = "Enquiry deleted successfully!";

        }

        header("Location: enquiries.php");
        exit;
    }

    // FLASH MESSAGE
    $message = $_SESSION['flash'] ?? '';
    unset($_SESSION['flash']);

    // SEARCH AND FILTER
    $search = trim($_GET['search'] ?? '');
    $filterStatus = $_GET['status'] ?? '';

    $sql = "SELECT * FROM enquiries WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $sql .= " AND (
            name LIKE :search1
            OR email LIKE :search2
            OR phone LIKE :search3
            OR service LIKE :search4
        )";

        $term = "%$search%";

        $params[':search1'] = $term;
        $params[':search2'] = $term;
        $params[':search3'] = $term;
        $params[':search4'] = $term;
    }

    if ($filterStatus !== '' && in_array($filterStatus, $statuses, true)) {
        $sql .= " AND status = :status";
        $params[':status'] = $filterStatus;
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    $enquiries = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // TOTAL ENQUIRIES
    $total = (int)$conn->query(
        "SELECT COUNT(*) FROM enquiries"
    )->fetchColumn();

    // NEW ENQUIRIES
    $newCount = (int)$conn->query(
        "SELECT COUNT(*) FROM enquiries WHERE status = 'new'"
    )->fetchColumn();

} catch (PDOException $ex) {
    die("Something went wrong. Please check your database configuration.");
}

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Enquiry Management | Spark Digits</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f5f0ea;
    color: #35262b;
}

/* HEADER */

header {
    background: #652131;
    color: white;
    padding: 22px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.logo {
    font-size: 23px;
    font-weight: bold;
}

.back {
    color: white;
    text-decoration: none;
    background: #852638;
    padding: 11px 18px;
    border-radius: 8px;
}

/* MAIN */

main {
    padding: 30px;
    animation: appear .5s ease;
}

.heading {
    margin-bottom: 25px;
}

.heading h1 {
    margin: 0 0 8px;
    font-size: 29px;
}

.heading p {
    color: #888;
}

/* STATISTICS */

.stats {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

.stat-card {
    background: white;
    padding: 23px;
    border-radius: 15px;
    box-shadow: 0 5px 20px #00000006;
    transition: .3s;
}

.stat-card:hover {
    transform: translateY(-4px);
}

.stat-card p {
    color: #888;
    margin: 0 0 12px;
}

.stat-card h2 {
    margin: 0;
    color: #852638;
    font-size: 29px;
}

/* MAIN CARD */

.card {
    background: white;
    padding: 25px;
    border-radius: 16px;
    box-shadow: 0 5px 20px #00000008;
}

.card h2 {
    margin-top: 0;
}

/* SEARCH */

.filters {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin: 20px 0;
}

.filters input,
.filters select {
    padding: 12px;
    border: 1px solid #e5dce0;
    border-radius: 8px;
    font-size: 14px;
    background: white;
}

.filters input {
    flex: 1;
    min-width: 200px;
}

.btn {
    border: none;
    padding: 11px 17px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
    text-decoration: none;
    font-size: 13px;
}

.primary {
    background: #852638;
    color: white;
}

.secondary {
    background: #f8e9ed;
    color: #852638;
}

.danger {
    background: #fff0f0;
    color: #c62828;
}

.success {
    background: #e8f5e9;
    color: #24733b;
}

/* TABLE */

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1050px;
}

th, td {
    padding: 15px 12px;
    text-align: left;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}

th {
    color: #852638;
    background: #fbf5f5;
}

tr:hover td {
    background: #fffafa;
}

/* STATUS */

.status {
    display: inline-block;
    padding: 7px 12px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
    background: #f8e9ed;
    color: #852638;
    text-transform: capitalize;
}

.status-contacted {
    background: #e8f0ff;
    color: #2458a6;
}

.status-in_progress {
    background: #fff3d9;
    color: #986300;
}

.status-completed {
    background: #e5f5e9;
    color: #24733b;
}

.status-form {
    display: flex;
    gap: 6px;
    align-items: center;
}

.status-form select {
    padding: 8px;
    border: 1px solid #ddd;
    border-radius: 7px;
    max-width: 125px;
}

.actions {
    display: flex;
    gap: 6px;
}

/* ALERT */

.alert {
    padding: 13px 16px;
    background: #e8f5e9;
    color: #24733b;
    border-radius: 8px;
    margin-bottom: 20px;
}

/* EMPTY */

.empty {
    text-align: center;
    padding: 35px;
    color: #888;
}

/* MODAL */

dialog {
    width: 90%;
    max-width: 520px;
    border: none;
    border-radius: 16px;
    padding: 28px;
    box-shadow: 0 15px 50px #00000030;
}

dialog::backdrop {
    background: #00000070;
}

.modal-title {
    color: #852638;
    margin-top: 0;
}

.detail {
    padding: 12px 0;
    border-bottom: 1px solid #eee;
    overflow-wrap: anywhere;
}

.detail strong {
    display: block;
    margin-bottom: 6px;
}

.modal-close {
    margin-top: 20px;
    width: 100%;
}

/* ANIMATION */

@keyframes appear {
    from {
        opacity: 0;
        transform: translateY(15px);
    }

    to {
        opacity: 1;
        transform: translateY(0);
    }
}

/* RESPONSIVE */

@media(max-width: 700px) {

    main {
        padding: 15px;
    }

    .stats {
        grid-template-columns: 1fr;
    }

    .card {
        padding: 16px;
    }

    .heading h1 {
        font-size: 24px;
    }

    header {
        padding: 18px;
    }
}

</style>

</head>

<body>

<header>

    <div class="logo">SPARK DIGITS — ENQUIRIES</div>

    <a href="dashboard.php" class="back">
        ← Dashboard
    </a>

</header>

<main>

    <div class="heading">

        <h1>Enquiry Management</h1>

        <p>Manage your customer enquiries professionally.</p>

    </div>

    <?php if ($message): ?>

        <div class="alert">
            <?= e($message) ?>
        </div>

    <?php endif; ?>


    <!-- STATISTICS -->

    <div class="stats">

        <div class="stat-card">
            <p>Total Enquiries</p>
            <h2><?= $total ?></h2>
        </div>

        <div class="stat-card">
            <p>New Enquiries</p>
            <h2><?= $newCount ?></h2>
        </div>

        <div class="stat-card">
            <p>Showing Results</p>
            <h2><?= count($enquiries) ?></h2>
        </div>

    </div>


    <!-- ENQUIRY TABLE -->

    <div class="card">

        <h2>Customer Enquiries</h2>

        <!-- SEARCH AND FILTER -->

        <form method="GET" class="filters">

            <input
                type="text"
                name="search"
                placeholder="Search name, email, phone or service..."
                value="<?= e($search) ?>"
            >

            <select name="status">

                <option value="">All Status</option>

                <?php foreach ($statuses as $s): ?>

                    <option
                        value="<?= e($s) ?>"
                        <?= $filterStatus === $s ? 'selected' : '' ?>
                    >
                        <?= e(ucwords(str_replace('_', ' ', $s))) ?>
                    </option>

                <?php endforeach; ?>

            </select>

            <button type="submit" class="btn primary">
                Search
            </button>

            <a href="enquiries.php" class="btn secondary">
                Reset
            </a>

        </form>


        <!-- TABLE -->

        <div class="table-wrap">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Service</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Update Status</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if (count($enquiries) > 0): ?>

                    <?php foreach ($enquiries as $row): ?>

                        <tr>

                            <td><?= (int)$row['id'] ?></td>

                            <td><?= e($row['name']) ?></td>

                            <td><?= e($row['email']) ?></td>

                            <td><?= e($row['phone']) ?></td>

                            <td><?= e($row['service']) ?></td>

                            <td>
                                <span class="status status-<?= e($row['status']) ?>">
                                    <?= e(ucwords(str_replace('_', ' ', $row['status']))) ?>
                                </span>
                            </td>

                            <td><?= e($row['created_at']) ?></td>

                            <!-- UPDATE STATUS -->

                            <td>

                                <form method="POST" class="status-form">

                                    <input type="hidden" name="csrf_token"
                                           value="<?= e($csrf) ?>">

                                    <input type="hidden" name="action"
                                           value="update_status">

                                    <input type="hidden" name="id"
                                           value="<?= (int)$row['id'] ?>">

                                    <select name="status">

                                        <?php foreach ($statuses as $s): ?>

                                            <option
                                                value="<?= e($s) ?>"
                                                <?= $row['status'] === $s ? 'selected' : '' ?>
                                            >
                                                <?= e(ucwords(str_replace('_', ' ', $s))) ?>
                                            </option>

                                        <?php endforeach; ?>

                                    </select>

                                    <button class="btn success" type="submit">
                                        Save
                                    </button>

                                </form>

                            </td>

                            <!-- ACTIONS -->

                            <td>

                                <div class="actions">

                                    <button
                                        type="button"
                                        class="btn secondary view-btn"

                                        data-name="<?= e($row['name']) ?>"
                                        data-email="<?= e($row['email']) ?>"
                                        data-phone="<?= e($row['phone']) ?>"
                                        data-service="<?= e($row['service']) ?>"
                                        data-message="<?= e($row['message']) ?>"
                                        data-date="<?= e($row['created_at']) ?>"

                                    >
                                        View
                                    </button>

                                    <form
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this enquiry?');"
                                    >

                                        <input type="hidden" name="csrf_token"
                                               value="<?= e($csrf) ?>">

                                        <input type="hidden" name="action"
                                               value="delete">

                                        <input type="hidden" name="id"
                                               value="<?= (int)$row['id'] ?>">

                                        <button type="submit" class="btn danger">
                                            Delete
                                        </button>

                                    </form>

                                </div>

                            </td>

                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9" class="empty">
                            No enquiries found.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</main>


<!-- VIEW ENQUIRY MODAL -->

<dialog id="viewModal">

    <h2 class="modal-title">Customer Enquiry Details</h2>

    <div class="detail">
        <strong>Customer Name</strong>
        <span id="vName"></span>
    </div>

    <div class="detail">
        <strong>Email</strong>
        <span id="vEmail"></span>
    </div>

    <div class="detail">
        <strong>Phone</strong>
        <span id="vPhone"></span>
    </div>

    <div class="detail">
        <strong>Service</strong>
        <span id="vService"></span>
    </div>

    <div class="detail">
        <strong>Message</strong>
        <span id="vMessage"></span>
    </div>

    <div class="detail">
        <strong>Date</strong>
        <span id="vDate"></span>
    </div>

    <button class="btn primary modal-close" id="closeModal">
        Close
    </button>

</dialog>


<script>

// VIEW ENQUIRY

const modal = document.getElementById('viewModal');

document.querySelectorAll('.view-btn').forEach(button => {

    button.addEventListener('click', function() {

        document.getElementById('vName').textContent =
            this.dataset.name;

        document.getElementById('vEmail').textContent =
            this.dataset.email;

        document.getElementById('vPhone').textContent =
            this.dataset.phone;

        document.getElementById('vService').textContent =
            this.dataset.service;

        document.getElementById('vMessage').textContent =
            this.dataset.message || 'No message available';

        document.getElementById('vDate').textContent =
            this.dataset.date;

        modal.showModal();

    });

});

// CLOSE MODAL

document.getElementById('closeModal').addEventListener('click', () => {
    modal.close();
});

modal.addEventListener('click', event => {
    if (event.target === modal) {
        modal.close();
    }
});

</script>

</body>
</html>
