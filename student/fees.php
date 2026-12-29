
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("student");

$user_id = $_SESSION["user_id"];

// Get student details
$stmt = $conn->prepare(
    "SELECT u.college_id, s.admission_year, s.current_semester
     FROM users u
     JOIN students s ON u.user_id = s.user_id
     WHERE u.user_id = ?"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student record not found.");
}

$college_id = (int)$student["college_id"];
$admission_year = (int)$student["admission_year"];

// Get semester fee structure
$feeQuery = $conn->prepare(
    "SELECT fee_id, admission_year, semester, fee_amount, due_date
     FROM fee_structure
     WHERE college_id = ? AND admission_year = ?
     ORDER BY semester DESC"
);

$feeQuery->bind_param("ii", $college_id, $admission_year);
$feeQuery->execute();
$fees = $feeQuery->get_result();

// Get student payments
$paymentQuery = $conn->prepare(
    "SELECT fee_id, payment_status, payment_date
     FROM payments
     WHERE student_id = (
         SELECT student_id FROM students WHERE user_id = ?
     )"
);
$paymentQuery->bind_param("i", $user_id);
$paymentQuery->execute();
$payments = $paymentQuery->get_result();

$paymentData = [];

while ($p = $payments->fetch_assoc()) {
    $paymentData[$p["fee_id"]] = $p;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mess Fees</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    background: #f4f6f8;
    font-family: Arial, sans-serif;
    color: #263238;
}

.container {
    max-width: 1000px;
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
    padding: 20px;
    margin-top: 20px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

table {
    width: 100%;
    border-collapse: collapse;
    margin-top: 15px;
}

th, td {
    padding: 14px;
    border-bottom: 1px solid #eee;
    text-align: left;
}

th {
    background: #e8f2ec;
    color: #254d3c;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    background: #fff0c2;
    color: #795900;
    font-size: 13px;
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
    padding: 25px;
    text-align: center;
    color: #777;
}

@media(max-width: 650px) {
    .table-wrap {
        overflow-x: auto;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Mess Fees</h1>
        <a href="dashboard.php" class="back">← Dashboard</a>
    </div>

    <div class="card">

        <h2>My Fee Details</h2>

        <p>
            <strong>Admission Year:</strong>
            <?= e($admission_year) ?>
        </p>

        <p>
            <strong>Current Semester:</strong>
            <?= e($student["current_semester"] ?? "Not updated") ?>
        </p>

        <div class="table-wrap">

            <table>
                <thead>
                    <tr>
                        <th>Semester</th>
                        <th>Fee Amount</th>
                        <th>Due Date</th>
                        <th>Payment Status</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($fees->num_rows > 0) { ?>

                    <?php while ($fee = $fees->fetch_assoc()) {

                        $payment = $paymentData[$fee["fee_id"]] ?? null;
                        $status = $payment["payment_status"] ?? "pending";
                    ?>

                        <tr>
                            <td><?= e($fee["semester"]) ?></td>

                            <td>
                                ₹<?= number_format((float)$fee["fee_amount"], 2) ?>
                            </td>

                            <td><?= e($fee["due_date"] ?? "Not specified") ?></td>

                            <td>
                                <span class="status <?= e($status) ?>">
                                    <?= e(ucfirst($status)) ?>
                                </span>
                            </td>
                        </tr>

                    <?php } ?>

                <?php } else { ?>

                    <tr>
                        <td colspan="4" class="empty">
                            No fee structure has been added yet.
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
