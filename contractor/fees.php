
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("contractor");

$university_id = $_SESSION['university_id'];
$message = "";
$error = "";

// Get colleges under contractor's university
$collegeQuery = $conn->prepare(
    "SELECT college_id, college_name FROM colleges
     WHERE university_id = ? ORDER BY college_name"
);
$collegeQuery->bind_param("i", $university_id);
$collegeQuery->execute();
$colleges = $collegeQuery->get_result();

// Add or update fee
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $college_id = (int)($_POST['college_id'] ?? 0);
    $admission_year = (int)($_POST['admission_year'] ?? 0);
    $semester = (int)($_POST['semester'] ?? 0);
    $fee_amount = (float)($_POST['fee_amount'] ?? 0);
    $due_date = $_POST['due_date'] ?? "";

    // Verify college belongs to this university
    $check = $conn->prepare(
        "SELECT college_id FROM colleges
         WHERE college_id = ? AND university_id = ?"
    );
    $check->bind_param("ii", $college_id, $university_id);
    $check->execute();

    if ($check->get_result()->num_rows === 0) {
        $error = "Invalid college selected.";
    } elseif (
        $admission_year < 2000 ||
        $semester < 1 || $semester > 8 ||
        $fee_amount <= 0 ||
        $due_date === ""
    ) {
        $error = "Please enter valid fee details.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO fee_structure
             (college_id, admission_year, semester, fee_amount, due_date)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE
             fee_amount = VALUES(fee_amount),
             due_date = VALUES(due_date)"
        );

        $stmt->bind_param(
            "iiids",
            $college_id,
            $admission_year,
            $semester,
            $fee_amount,
            $due_date
        );

        if ($stmt->execute()) {
            $message = "Semester fee saved successfully!";
        } else {
            $error = "Unable to save fee: " . $stmt->error;
        }
    }
}

// Fetch fee records
$list = $conn->prepare(
    "SELECT f.*, c.college_name
     FROM fee_structure f
     JOIN colleges c ON f.college_id = c.college_id
     WHERE c.university_id = ?
     ORDER BY f.admission_year DESC, f.semester ASC"
);
$list->bind_param("i", $university_id);
$list->execute();
$fees = $list->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Semester Fees</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f6fa;
            padding: 25px;
        }
        .container {
            max-width: 950px;
            margin: auto;
        }
        .card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 22px;
        }
        input, select {
            width: 100%;
            padding: 11px;
            margin: 8px 0 15px;
            box-sizing: border-box;
        }
        button {
            background: #287a65;
            color: white;
            padding: 11px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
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
        th { background: #e9f3ef; }
        .success { color: green; }
        .error { color: red; }
    </style>
</head>
<body>

<div class="container">

    <h2>Semester Fee Management</h2>

    <div class="card">
        <h3>Set Student Semester Fee</h3>

        <?php if ($message): ?>
            <p class="success"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <form method="POST">

            <label>Select College</label>
            <select name="college_id" required>
                <option value="">Choose College</option>
                <?php while ($c = $colleges->fetch_assoc()): ?>
                    <option value="<?= (int)$c['college_id'] ?>">
                        <?= htmlspecialchars($c['college_name']) ?>
                    </option>
                <?php endwhile; ?>
            </select>

            <label>Admission Year</label>
            <input type="number" name="admission_year"
                   min="2000" max="2100" placeholder="2025" required>

            <label>Semester</label>
            <select name="semester" required>
                <option value="">Select Semester</option>
                <?php for ($i = 1; $i <= 8; $i++): ?>
                    <option value="<?= $i ?>">
                        Semester <?= $i ?>
                    </option>
                <?php endfor; ?>
            </select>

            <label>Fee Amount (₹)</label>
            <input type="number" name="fee_amount"
                   min="1" step="0.01" placeholder="15000" required>

            <label>Due Date</label>
            <input type="date" name="due_date" required>

            <button type="submit">Save Fee</button>
        </form>
    </div>

    <div class="card">
        <h3>Existing Semester Fees</h3>

        <table>
            <tr>
                <th>College</th>
                <th>Admission Year</th>
                <th>Semester</th>
                <th>Amount</th>
                <th>Due Date</th>
            </tr>

            <?php if ($fees->num_rows > 0): ?>
                <?php while ($f = $fees->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($f['college_name']) ?></td>
                        <td><?= (int)$f['admission_year'] ?></td>
                        <td><?= (int)$f['semester'] ?></td>
                        <td>₹<?= number_format((float)$f['fee_amount'], 2) ?></td>
                        <td><?= htmlspecialchars($f['due_date']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No fee records available.</td>
                </tr>
            <?php endif; ?>
        </table>
    </div>

    <a href="dashboard.php">Back to Dashboard</a>

</div>
</body>
</html>
