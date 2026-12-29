
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("contractor");

$university_id = $_SESSION["university_id"];

// Get colleges under this contractor's university
$collegeQuery = $conn->prepare(
    "SELECT college_id, college_name
     FROM colleges
     WHERE university_id = ?
     ORDER BY college_name"
);
$collegeQuery->bind_param("i", $university_id);
$collegeQuery->execute();
$colleges = $collegeQuery->get_result();

// Selected college and week
$college_id = isset($_GET["college_id"])
    ? (int)$_GET["college_id"] : 0;

$week_start = $_GET["week_start"] ?? date("Y-m-d", strtotime("monday this week"));

if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $week_start)) {
    $week_start = date("Y-m-d", strtotime("monday this week"));
}

// Verify selected college belongs to contractor's university
if ($college_id > 0) {
    $check = $conn->prepare(
        "SELECT college_id FROM colleges
         WHERE college_id = ? AND university_id = ?"
    );
    $check->bind_param("ii", $college_id, $university_id);
    $check->execute();

    if ($check->get_result()->num_rows === 0) {
        $college_id = 0;
    }
}

// Summary
$summarySql = "
    SELECT COUNT(*) AS total,
           ROUND(AVG(rating), 1) AS average_rating
    FROM feedback f
    JOIN colleges c ON f.college_id = c.college_id
    WHERE c.university_id = ?
    AND f.week_start = ?
";

if ($college_id > 0) {
    $summarySql .= " AND f.college_id = ?";
    $summary = $conn->prepare($summarySql);
    $summary->bind_param("isi", $university_id, $week_start, $college_id);
} else {
    $summary = $conn->prepare($summarySql);
    $summary->bind_param("is", $university_id, $week_start);
}

$summary->execute();
$stats = $summary->get_result()->fetch_assoc();

// Feedback list
$listSql = "
    SELECT f.feedback_id, f.rating, f.comment,
           f.submitted_at, c.college_name
    FROM feedback f
    JOIN colleges c ON f.college_id = c.college_id
    WHERE c.university_id = ?
    AND f.week_start = ?
";

if ($college_id > 0) {
    $listSql .= " AND f.college_id = ?";
}

$listSql .= " ORDER BY f.submitted_at DESC";

if ($college_id > 0) {
    $list = $conn->prepare($listSql);
    $list->bind_param("isi", $university_id, $week_start, $college_id);
} else {
    $list = $conn->prepare($listSql);
    $list->bind_param("is", $university_id, $week_start);
}

$list->execute();
$feedbacks = $list->get_result();

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Meal Feedback</title>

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

.header h1 {
    margin: 0;
    color: #254d3c;
}

.back {
    text-decoration: none;
    background: #254d3c;
    color: white;
    padding: 10px 16px;
    border-radius: 7px;
}

.filter, .card, .feedback-card {
    background: white;
    padding: 20px;
    border-radius: 12px;
    margin-top: 22px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.05);
}

.filter form {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    align-items: end;
}

label {
    display: block;
    margin-bottom: 7px;
    font-weight: bold;
}

input, select {
    padding: 10px;
    border: 1px solid #ccc;
    border-radius: 6px;
}

button {
    padding: 11px 18px;
    background: #254d3c;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 18px;
}

.stat h2 {
    font-size: 30px;
    margin: 8px 0;
    color: #254d3c;
}

.stars {
    color: #e5a000;
    font-size: 21px;
    letter-spacing: 2px;
}

.tag {
    display: inline-block;
    padding: 6px 11px;
    margin: 5px 4px 0 0;
    border-radius: 20px;
    background: #e8f2ec;
    color: #254d3c;
    font-size: 13px;
}

.comment {
    margin-top: 12px;
    line-height: 1.6;
}

.muted {
    color: #777;
    font-size: 13px;
}

.feedback-card h3 {
    margin-top: 0;
}

.empty {
    text-align: center;
    padding: 35px;
    color: #777;
    background: white;
    border-radius: 10px;
    margin-top: 20px;
}
</style>
</head>

<body>
<div class="container">

<div class="header">
    <h1>Meal Feedback</h1>
    <a class="back" href="dashboard.php">← Dashboard</a>
</div>

<div class="filter">
    <form method="GET">

        <div>
            <label>College</label>
            <select name="college_id">
                <option value="0">All Colleges</option>

                <?php while ($c = $colleges->fetch_assoc()) { ?>
                    <option value="<?= (int)$c['college_id'] ?>"
                        <?= $college_id == $c['college_id'] ? 'selected' : '' ?>>
                        <?= e($c['college_name']) ?>
                    </option>
                <?php } ?>
            </select>
        </div>

        <div>
            <label>Week Starting</label>
            <input type="date" name="week_start"
                   value="<?= e($week_start) ?>">
        </div>

        <button type="submit">Apply Filter</button>
    </form>
</div>

<div class="stats">

    <div class="card stat">
        <p>Total Feedback</p>
        <h2><?= (int)$stats["total"] ?></h2>
    </div>

    <div class="card stat">
        <p>Average Rating</p>
        <h2>
            <?= $stats["average_rating"] !== null
                ? e($stats["average_rating"]) . "/5"
                : "N/A" ?>
        </h2>
    </div>

</div>

<h2 style="margin-top:30px;">Student Responses</h2>

<?php if ($feedbacks->num_rows > 0) { ?>

    <?php while ($f = $feedbacks->fetch_assoc()) { ?>

        <div class="feedback-card">

            <h3><?= e($f["college_name"]) ?></h3>

            <div class="stars">
                <?= str_repeat("★", (int)$f["rating"]) ?>
                <?= str_repeat("☆", 5 - (int)$f["rating"]) ?>
            </div>

            <p class="muted">
                Submitted: <?= e($f["submitted_at"]) ?>
            </p>

            <div class="comment">
                <strong>Comment:</strong><br>
                <?= $f["comment"] !== null && trim($f["comment"]) !== ""
                    ? nl2br(e($f["comment"]))
                    : "No comment provided." ?>
            </div>

            <?php
            $tagQuery = $conn->prepare(
                "SELECT tag_name FROM feedback_tags
                 WHERE feedback_id = ?"
            );
            $tagQuery->bind_param("i", $f["feedback_id"]);
            $tagQuery->execute();
            $tags = $tagQuery->get_result();
            ?>

            <div style="margin-top:12px;">
                <strong>Feedback Tags:</strong><br>

                <?php if ($tags->num_rows > 0) { ?>
                    <?php while ($tag = $tags->fetch_assoc()) { ?>
                        <span class="tag">
                            <?= e(ucfirst($tag["tag_name"])) ?>
                        </span>
                    <?php } ?>
                <?php } else { ?>
                    <span class="muted">No tags selected.</span>
                <?php } ?>
            </div>

        </div>

    <?php } ?>

<?php } else { ?>

    <div class="empty">
        <h3>No Feedback Found</h3>
        <p>There is no feedback for the selected week.</p>
    </div>

<?php } ?>

</div>
</body>
</html>
