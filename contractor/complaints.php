
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("contractor");

$university_id = (int)$_SESSION["university_id"];
$message = "";
$error = "";

// Update complaint
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $complaint_id = (int)($_POST["complaint_id"] ?? 0);
    $status = $_POST["status"] ?? "";
    $response = trim($_POST["admin_response"] ?? "");

    $allowed_status = [
        "pending",
        "in_progress",
        "resolved",
        "rejected"
    ];

    if (!in_array($status, $allowed_status, true)) {
        $error = "Invalid complaint status.";
    } else {

        // Verify complaint belongs to contractor's university
        $check = $conn->prepare(
            "SELECT c.complaint_id
             FROM complaints c
             JOIN colleges cl ON c.college_id = cl.college_id
             WHERE c.complaint_id = ?
             AND cl.university_id = ?"
        );

        $check->bind_param("ii", $complaint_id, $university_id);
        $check->execute();

        if ($check->get_result()->num_rows === 0) {
            $error = "Complaint not found.";
        } else {

            $update = $conn->prepare(
                "UPDATE complaints
                 SET status = ?, admin_response = ?,
                     updated_at = CURRENT_TIMESTAMP
                 WHERE complaint_id = ?"
            );

            $update->bind_param(
                "ssi",
                $status,
                $response,
                $complaint_id
            );

            if ($update->execute()) {
                header("Location: complaints.php?updated=1");
                exit;
            } else {
                $error = "Could not update complaint.";
            }
        }
    }
}

if (isset($_GET["updated"])) {
    $message = "Complaint updated successfully!";
}

// Filter
$filter = $_GET["status"] ?? "all";

$allowed_filters = [
    "all",
    "pending",
    "in_progress",
    "resolved",
    "rejected"
];

if (!in_array($filter, $allowed_filters, true)) {
    $filter = "all";
}

// Get complaints
$sql = "
    SELECT c.complaint_id, c.subject, c.description,
           c.status, c.admin_response, c.created_at,
           u.full_name, cl.college_name
    FROM complaints c
    JOIN users u ON c.user_id = u.user_id
    JOIN colleges cl ON c.college_id = cl.college_id
    WHERE cl.university_id = ?
";

if ($filter !== "all") {
    $sql .= " AND c.status = ?";
}

$sql .= " ORDER BY c.created_at DESC";

if ($filter !== "all") {
    $query = $conn->prepare($sql);
    $query->bind_param("is", $university_id, $filter);
} else {
    $query = $conn->prepare($sql);
    $query->bind_param("i", $university_id);
}

$query->execute();
$complaints = $query->get_result();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Complaints</title>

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
    max-width: 1100px;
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
    padding: 11px 16px;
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

.complaint {
    background: white;
    padding: 22px;
    margin-top: 18px;
    border-radius: 12px;
    border-left: 5px solid #254d3c;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

label {
    display: block;
    font-weight: bold;
    margin: 12px 0 7px;
}

select, textarea {
    width: 100%;
    padding: 11px;
    border: 1px solid #ccc;
    border-radius: 7px;
}

textarea {
    min-height: 85px;
    resize: vertical;
}

button {
    margin-top: 13px;
    padding: 11px 18px;
    background: #254d3c;
    color: white;
    border: none;
    border-radius: 7px;
    cursor: pointer;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    background: #fff0c2;
    color: #795900;
}

.in_progress {
    background: #dcecff;
    color: #18558a;
}

.resolved {
    background: #ddf4e3;
    color: #24623b;
}

.rejected {
    background: #ffe1e1;
    color: #9b2424;
}

.success {
    background: #ddf4e3;
    color: #24623b;
    padding: 12px;
    border-radius: 7px;
}

.error {
    background: #ffe1e1;
    color: #9b2424;
    padding: 12px;
    border-radius: 7px;
}

.muted {
    color: #777;
    font-size: 13px;
}

</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Manage Complaints</h1>
        <a href="dashboard.php" class="back">← Dashboard</a>
    </div>

    <?php if ($message) { ?>
        <p class="success"><?= e($message) ?></p>
    <?php } ?>

    <?php if ($error) { ?>
        <p class="error"><?= e($error) ?></p>
    <?php } ?>

    <div class="card">

        <h2>Filter Complaints</h2>

        <form method="GET">

            <label>Complaint Status</label>

            <select name="status">
                <option value="all" <?= $filter === "all" ? "selected" : "" ?>>
                    All Complaints
                </option>

                <option value="pending" <?= $filter === "pending" ? "selected" : "" ?>>
                    Pending
                </option>

                <option value="in_progress" <?= $filter === "in_progress" ? "selected" : "" ?>>
                    In Progress
                </option>

                <option value="resolved" <?= $filter === "resolved" ? "selected" : "" ?>>
                    Resolved
                </option>

                <option value="rejected" <?= $filter === "rejected" ? "selected" : "" ?>>
                    Rejected
                </option>
            </select>

            <button type="submit">Apply Filter</button>

        </form>

    </div>

    <h2 style="margin-top:30px;">Student Complaints</h2>

    <?php if ($complaints->num_rows > 0) { ?>

        <?php while ($c = $complaints->fetch_assoc()) {

            $status = strtolower($c["status"]);
        ?>

            <div class="complaint">

                <h3><?= e($c["subject"]) ?></h3>

                <p>
                    <strong>Student:</strong>
                    <?= e($c["full_name"]) ?>
                </p>

                <p>
                    <strong>College:</strong>
                    <?= e($c["college_name"]) ?>
                </p>

                <p>
                    <?= nl2br(e($c["description"])) ?>
                </p>

                <p>
                    <strong>Current Status:</strong>

                    <span class="status <?= e($status) ?>">
                        <?= e(ucwords(str_replace("_", " ", $status))) ?>
                    </span>
                </p>

                <p class="muted">
                    Submitted: <?= e($c["created_at"]) ?>
                </p>

                <form method="POST">

                    <input type="hidden"
                           name="complaint_id"
                           value="<?= (int)$c["complaint_id"] ?>">

                    <label>Update Status</label>

                    <select name="status">
                        <option value="pending"
                            <?= $status === "pending" ? "selected" : "" ?>>
                            Pending
                        </option>

                        <option value="in_progress"
                            <?= $status === "in_progress" ? "selected" : "" ?>>
                            In Progress
                        </option>

                        <option value="resolved"
                            <?= $status === "resolved" ? "selected" : "" ?>>
                            Resolved
                        </option>

                        <option value="rejected"
                            <?= $status === "rejected" ? "selected" : "" ?>>
                            Rejected
                        </option>
                    </select>

                    <label>Response to Student</label>

                    <textarea name="admin_response"
                        placeholder="Write your response..."><?= e($c["admin_response"] ?? "") ?></textarea>

                    <button type="submit">Update Complaint</button>

                </form>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="card">
            <h3>No Complaints Found</h3>
            <p>No complaints available for this filter.</p>
        </div>

    <?php } ?>

</div>

</body>
</html>
