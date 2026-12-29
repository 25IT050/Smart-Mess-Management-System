
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("contractor");

$university_id = $_SESSION['university_id'];
$message = "";
$error = "";

// Update payment status
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $payment_id = (int)($_POST['payment_id'] ?? 0);
    $new_status = $_POST['payment_status'] ?? "";

    if (!in_array($new_status, ['pending', 'paid', 'failed'], true)) {
        $error = "Invalid payment status.";
    } else {
        $stmt = $conn->prepare(
            "UPDATE payments p
             JOIN colleges c ON p.college_id = c.college_id
             SET p.payment_status = ?
             WHERE p.payment_id = ?
             AND c.university_id = ?"
        );

        $stmt->bind_param(
            "sii",
            $new_status,
            $payment_id,
            $university_id
        );

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            $message = "Payment status updated.";
        } else {
            $error = "Unable to update payment.";
        }
    }
}

// Filters
$college_filter = (int)($_GET['college_id'] ?? 0);
$status_filter = $_GET['status'] ?? "";

if (!in_array($status_filter, ['pending', 'paid', 'failed'], true)) {
    $status_filter = "";
}

// Fetch colleges
$collegeQuery = $conn->prepare(
    "SELECT college_id, college_name
     FROM colleges
     WHERE university_id = ?
     ORDER BY college_name"
);
$collegeQuery->bind_param("i", $university_id);
$collegeQuery->execute();
$colleges = $collegeQuery->get_result();

// Fetch payments
$sql = "SELECT p.*, u.full_name, s.enrollment_no,
               c.college_name, f.semester
        FROM payments p
        JOIN students s ON p.student_id = s.student_id
        JOIN users u ON s.user_id = u.user_id
        JOIN colleges c ON p.college_id = c.college_id
        LEFT JOIN fee_structure f ON p.fee_id = f.fee_id
        WHERE c.university_id = ?";

$params = [$university_id];
$types = "i";

if ($college_filter > 0) {
    $sql .= " AND p.college_id = ?";
    $params[] = $college_filter;
    $types .= "i";
}

if ($status_filter !== "") {
    $sql .= " AND p.payment_status = ?";
    $params[] = $status_filter;
    $types .= "s";
}

$sql .= " ORDER BY p.created_at DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$payments = $stmt->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Payments</title>

    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f6fa;
            padding: 25px;
        }

        .container {
            max-width: 1100px;
            margin: auto;
        }

        .card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }

        th {
            background: #e9f3ef;
        }

        select, button {
            padding: 9px;
            margin: 4px;
        }

        button {
            background: #287a65;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .paid { color: green; font-weight: bold; }
        .pending { color: orange; font-weight: bold; }
        .failed { color: red; font-weight: bold; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>

<body>

<div class="container">

    <h2>Payment Management</h2>

    <?php if ($message): ?>
        <p class="success"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <div class="card">
        <h3>Filter Payments</h3>

        <form method="GET">

            <select name="college_id">
                <option value="0">All Colleges</option>

                <?php while ($c = $colleges->fetch_assoc()): ?>
                    <option value="<?= (int)$c['college_id'] ?>"
                        <?= $college_filter == $c['college_id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($c['college_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <select name="status">
                <option value="">All Status</option>
                <option value="pending" <?= $status_filter === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="paid" <?= $status_filter === 'paid' ? 'selected' : '' ?>>Paid</option>
                <option value="failed" <?= $status_filter === 'failed' ? 'selected' : '' ?>>Failed</option>
            </select>

            <button type="submit">Apply Filter</button>
        </form>
    </div>

    <div class="card">
        <h3>Student Payment Records</h3>

        <table>
            <tr>
                <th>Student</th>
                <th>Enrollment</th>
                <th>College</th>
                <th>Semester</th>
                <th>Amount</th>
                <th>Method</th>
                <th>Transaction ID</th>
                <th>Date</th>
                <th>Status</th>
                <th>Update</th>
            </tr>

            <?php if ($payments->num_rows > 0): ?>

                <?php while ($p = $payments->fetch_assoc()): ?>

                    <tr>
                        <td><?= htmlspecialchars($p['full_name']) ?></td>

                        <td><?= htmlspecialchars($p['enrollment_no']) ?></td>

                        <td><?= htmlspecialchars($p['college_name']) ?></td>

                        <td>
                            <?= $p['semester'] !== null
                                ? (int)$p['semester']
                                : 'N/A' ?>
                        </td>

                        <td>₹<?= number_format((float)$p['amount'], 2) ?></td>

                        <td><?= htmlspecialchars($p['payment_method'] ?? 'N/A') ?></td>

                        <td><?= htmlspecialchars($p['transaction_id'] ?? 'N/A') ?></td>

                        <td><?= htmlspecialchars($p['payment_date'] ?? 'N/A') ?></td>

                        <td class="<?= htmlspecialchars($p['payment_status']) ?>">
                            <?= ucfirst(htmlspecialchars($p['payment_status'])) ?>
                        </td>

                        <td>
                            <form method="POST">
                                <input type="hidden" name="payment_id"
                                       value="<?= (int)$p['payment_id'] ?>">

                                <select name="payment_status">
                                    <option value="pending"
                                        <?= $p['payment_status'] === 'pending' ? 'selected' : '' ?>>
                                        Pending
                                    </option>

                                    <option value="paid"
                                        <?= $p['payment_status'] === 'paid' ? 'selected' : '' ?>>
                                        Paid
                                    </option>

                                    <option value="failed"
                                        <?= $p['payment_status'] === 'failed' ? 'selected' : '' ?>>
                                        Failed
                                    </option>
                                </select>

                                <button type="submit">Update</button>
                            </form>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="10">No payment records found.</td>
                </tr>

            <?php endif; ?>

        </table>
    </div>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
