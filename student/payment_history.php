
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("student");

$user_id = $_SESSION["user_id"];

// Get student ID
$stmt = $conn->prepare(
    "SELECT student_id FROM students WHERE user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student record not found.");
}

$student_id = (int)$student["student_id"];

// Get payment history
$query = $conn->prepare(
    "SELECT p.amount, p.payment_status,
            p.payment_method, p.transaction_id,
            p.payment_date, f.semester
     FROM payments p
     LEFT JOIN fee_structure f ON p.fee_id = f.fee_id
     WHERE p.student_id = ?
     ORDER BY p.created_at DESC"
);

$query->bind_param("i", $student_id);
$query->execute();
$payments = $query->get_result();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Payment History</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    font-family: Arial, sans-serif;
    background: #f4f6f8;
    color: #263238;
}

.container {
    max-width: 1050px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

h1 {
    color: #254d3c;
}

.back {
    background: #254d3c;
    color: white;
    padding: 10px 16px;
    border-radius: 7px;
    text-decoration: none;
}

.card {
    background: white;
    padding: 22px;
    margin-top: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

table {
    width: 100%;
    border-collapse: collapse;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #e8f2ec;
    color: #254d3c;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    background: #fff0c2;
    color: #795900;
}

.paid {
    background: #ddf4e3;
    color: #24623b;
}

.failed {
    background: #ffe1e1;
    color: #9b2424;
}

.empty {
    text-align: center;
    padding: 35px;
    color: #777;
}

@media(max-width: 700px) {
    .table-wrap {
        overflow-x: auto;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Payment History</h1>
        <a href="dashboard.php" class="back">← Dashboard</a>
    </div>

    <div class="card">

        <h2>My Payments</h2>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>Semester</th>
                        <th>Amount</th>
                        <th>Payment Method</th>
                        <th>Transaction ID</th>
                        <th>Payment Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($payments->num_rows > 0) { ?>

                    <?php while ($p = $payments->fetch_assoc()) {

                        $status = strtolower($p["payment_status"]);
                    ?>

                        <tr>
                            <td>
                                <?= $p["semester"] !== null
                                    ? e($p["semester"])
                                    : "N/A" ?>
                            </td>

                            <td>
                                ₹<?= number_format((float)$p["amount"], 2) ?>
                            </td>

                            <td>
                                <?= e($p["payment_method"] ?: "N/A") ?>
                            </td>

                            <td>
                                <?= e($p["transaction_id"] ?: "N/A") ?>
                            </td>

                            <td>
                                <?= e($p["payment_date"] ?: "N/A") ?>
                            </td>

                            <td>
                                <span class="status <?= e($status) ?>">
                                    <?= e(ucfirst($status)) ?>
                                </span>
                            </td>
                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No payment records found.
                        </td>
                    </tr>

                <?php } ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
