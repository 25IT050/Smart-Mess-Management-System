
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("student");

$user_id = $_SESSION["user_id"];

// Get student's college
$stmt = $conn->prepare(
    "SELECT college_id FROM users
     WHERE user_id = ? AND role = 'student'"
);
$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    die("Student account not found.");
}

$college_id = (int)$student["college_id"];

// Get announcements for student's college
$query = $conn->prepare(
    "SELECT a.title, a.message, a.created_at,
            u.full_name AS posted_by
     FROM announcements a
     LEFT JOIN users u ON a.created_by = u.user_id
     WHERE a.college_id = ?
     ORDER BY a.created_at DESC"
);

$query->bind_param("i", $college_id);
$query->execute();
$announcements = $query->get_result();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Announcements</title>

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
    max-width: 900px;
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

.announcement {
    background: white;
    padding: 22px;
    margin-top: 20px;
    border-radius: 12px;
    border-left: 5px solid #254d3c;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.announcement h2 {
    margin-top: 0;
    color: #254d3c;
}

.message {
    line-height: 1.7;
    white-space: normal;
}

.meta {
    color: #777;
    font-size: 13px;
    margin-top: 15px;
}

.empty {
    background: white;
    text-align: center;
    padding: 40px;
    margin-top: 25px;
    border-radius: 12px;
    color: #777;
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Announcements</h1>
        <a href="dashboard.php" class="back">← Dashboard</a>
    </div>

    <?php if ($announcements->num_rows > 0) { ?>

        <?php while ($a = $announcements->fetch_assoc()) { ?>

            <div class="announcement">

                <h2><?= e($a["title"]) ?></h2>

                <div class="message">
                    <?= nl2br(e($a["message"])) ?>
                </div>

                <div class="meta">
                    Posted by: <?= e($a["posted_by"] ?? "Mess Contractor") ?>
                    <br>
                    Date: <?= e($a["created_at"]) ?>
                </div>

            </div>

        <?php } ?>

    <?php } else { ?>

        <div class="empty">
            <h2>No Announcements Yet</h2>
            <p>Important mess updates will appear here.</p>
        </div>

    <?php } ?>

</div>

</body>
</html>
