
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("student");

$user_id = $_SESSION["user_id"];
$message = "";
$error = "";

// Get student's college
$stmt = $conn->prepare(
    "SELECT college_id FROM users WHERE user_id = ? AND role = 'student'"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student account not found.");
}

$college_id = (int)$student["college_id"];

// Submit complaint
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $subject = trim($_POST["subject"] ?? "");
    $description = trim($_POST["description"] ?? "");

    if ($subject === "" || $description === "") {
        $error = "Please fill all fields.";
    } else {

        $insert = $conn->prepare(
            "INSERT INTO complaints
             (college_id, user_id, subject, description)
             VALUES (?, ?, ?, ?)"
        );

        $insert->bind_param(
            "iiss",
            $college_id,
            $user_id,
            $subject,
            $description
        );

        if ($insert->execute()) {
            header("Location: complaints.php?success=1");
            exit;
        } else {
            $error = "Complaint could not be submitted.";
        }
    }
}

if (isset($_GET["success"])) {
    $message = "Your complaint has been submitted successfully!";
}

// Get student's complaints
$list = $conn->prepare(
    "SELECT complaint_id, subject, description,
            status, admin_response, created_at
     FROM complaints
     WHERE user_id = ? AND college_id = ?
     ORDER BY created_at DESC"
);

$list->bind_param("ii", $user_id, $college_id);
$list->execute();
$complaints = $list->get_result();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Complaints</title>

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
    max-width: 950px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

h1 {
    color: #254d3c;
}

.back, button {
    background: #254d3c;
    color: white;
    padding: 11px 17px;
    border: none;
    border-radius: 7px;
    text-decoration: none;
    cursor: pointer;
}

.card {
    background: white;
    padding: 22px;
    margin-top: 22px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

label {
    display: block;
    font-weight: bold;
    margin: 15px 0 7px;
}

input, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 7px;
    font-family: Arial, sans-serif;
}

textarea {
    min-height: 120px;
    resize: vertical;
}

.success {
    background: #e1f4e7;
    color: #24623b;
    padding: 12px;
    border-radius: 7px;
}

.error {
    background: #ffe5e5;
    color: #a22;
    padding: 12px;
    border-radius: 7px;
}

.complaint {
    background: white;
    padding: 20px;
    margin-top: 15px;
    border-radius: 10px;
    border-left: 5px solid #254d3c;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    background: #fff0c2;
    color: #795900;
    font-size: 13px;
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

.muted {
    color: #777;
    font-size: 13px;
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>My Complaints</h1>
        <a href="dashboard.php" class="back">← Dashboard</a>
    </div>

    <div class="card">

        <h2>Submit a Complaint</h2>

        <?php if ($message) { ?>
            <p class="success"><?= e($message) ?></p>
        <?php } ?>

        <?php if ($error) { ?>
            <p class="error"><?= e($error) ?></p>
        <?php } ?>

        <form method="POST">

            <label>Complaint Subject</label>
            <input type="text"
                   name="subject"
                   maxlength="150"
                   placeholder="Enter complaint subject"
                   required>

            <label>Complaint Description</label>
            <textarea name="description"
                      placeholder="Explain your complaint..."
                      required></textarea>

            <br><br>

            <button type="submit">Submit Complaint</button>

        </form>

    </div>

    <h2 style="margin-top:30px;">My Previous Complaints</h2>

    <?php if ($complaints->num_rows > 0) { ?>

        <?php while ($c = $complaints->fetch_assoc()) {

            $status = strtolower($c["status"]);
        ?>

            <div class="complaint">

                <h3><?= e($c["subject"]) ?></h3>

                <p><?= nl2br(e($c["description"])) ?></p>

                <p>
                    <strong>Status:</strong>

                    <span class="status <?= e($status) ?>">
                        <?= e(ucwords(str_replace("_", " ", $status))) ?>
                    </span>
                </p>

                <?php if (!empty($c["admin_response"])) { ?>
                    <p>
                        <strong>Response:</strong><br>
                        <?= nl2br(e($c["admin_response"])) ?>
                    </p>
                <?php } ?>

                <p class="muted">
                    Submitted: <?= e($c["created_at"]) ?>
                </p>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="card">
            <p>No complaints submitted yet.</p>
        </div>

    <?php } ?>

</div>

</body>
</html>
