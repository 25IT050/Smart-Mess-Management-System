
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("contractor");

$university_id = $_SESSION["university_id"] ?? 0;
$contractor_id = $_SESSION["user_id"];

// Get university information
$stmt = $conn->prepare(
    "SELECT university_name
     FROM universities
     WHERE university_id = ?"
);
$stmt->bind_param("i", $university_id);
$stmt->execute();
$university = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Today's meal bookings
$today = date("Y-m-d");

$mealCounts = [
    "breakfast" => 0,
    "lunch" => 0,
    "dinner" => 0
];

$stmt = $conn->prepare(
    "SELECT mb.meal_type, COUNT(*) AS total
     FROM meal_bookings mb
     JOIN students s ON mb.student_id = s.student_id
     JOIN users u ON s.user_id = u.user_id
     WHERE u.college_id IN (
         SELECT college_id FROM colleges
         WHERE university_id = ?
     )
     AND mb.meal_date = ?
     AND mb.attendance = 'yes'
     GROUP BY mb.meal_type"
);

$stmt->bind_param("is", $university_id, $today);
$stmt->execute();

$result = $stmt->get_result();

while ($row = $result->fetch_assoc()) {
    $mealCounts[$row["meal_type"]] = $row["total"];
}
$stmt->close();

// Pending complaints
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM complaints c
     JOIN users u ON c.user_id = u.user_id
     WHERE u.college_id IN (
         SELECT college_id FROM colleges
         WHERE university_id = ?
     )
     AND c.status = 'pending'"
);

$stmt->bind_param("i", $university_id);
$stmt->execute();

$complaints = $stmt->get_result()->fetch_assoc()["total"];
$stmt->close();

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Contractor Dashboard | Smart Mess</title>

<style>
* {
    box-sizing: border-box;
    margin: 0;
    padding: 0;
    font-family: Arial, sans-serif;
}

body {
    background: #FFF8ED;
    color: #333;
}

header {
    background: #287A4B;
    color: white;
    padding: 20px 6%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

header h2 {
    font-size: 23px;
}

header a {
    color: white;
    text-decoration: none;
    background: #E76F51;
    padding: 10px 18px;
    border-radius: 7px;
}

.container {
    padding: 35px 6%;
}

.welcome {
    margin-bottom: 30px;
}

.welcome h1 {
    color: #287A4B;
    margin-bottom: 8px;
}

.welcome p {
    color: #777;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 35px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

.stat-card h3 {
    color: #777;
    font-size: 16px;
    margin-bottom: 12px;
}

.stat-card h1 {
    color: #287A4B;
    font-size: 32px;
}

.section-title {
    margin-bottom: 18px;
    color: #287A4B;
}

.menu-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
}

.menu-card {
    background: white;
    padding: 25px;
    border-radius: 12px;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
}

.menu-card h3 {
    color: #E76F51;
    margin-bottom: 12px;
}

.menu-card p {
    color: #777;
}

.menu-card a {
    display: inline-block;
    margin-top: 15px;
    color: #287A4B;
    text-decoration: none;
    font-weight: bold;
}

footer {
    text-align: center;
    padding: 25px;
    color: #777;
}

@media(max-width: 600px) {
    header {
        padding: 18px;
    }

    .container {
        padding: 25px 18px;
    }
}
</style>

</head>

<body>

<header>
    <h2>🍽️ Smart Mess</h2>
    <a href="../logout.php">Logout</a>
</header>

<div class="container">

    <div class="welcome">
        <h1>Welcome, <?php echo htmlspecialchars($_SESSION["full_name"]); ?>!</h1>

        <p>
            <?php echo htmlspecialchars(
                $university["university_name"] ?? "Your University"
            ); ?>
            | Contractor Dashboard
        </p>
    </div>

    <h2 class="section-title">Today's Meal Overview</h2>

    <div class="stats">

        <div class="stat-card">
            <h3>🌅 Breakfast</h3>
            <h1><?php echo $mealCounts["breakfast"]; ?></h1>
            <p>Expected students</p>
        </div>

        <div class="stat-card">
            <h3>☀️ Lunch</h3>
            <h1><?php echo $mealCounts["lunch"]; ?></h1>
            <p>Expected students</p>
        </div>

        <div class="stat-card">
            <h3>🌙 Dinner</h3>
            <h1><?php echo $mealCounts["dinner"]; ?></h1>
            <p>Expected students</p>
        </div>

        <div class="stat-card">
            <h3>📋 Pending Complaints</h3>
            <h1><?php echo $complaints; ?></h1>
            <p>Need attention</p>
        </div>

    </div>

    <h2 class="section-title">Mess Management</h2>

    <div class="menu-grid">

        <div class="menu-card">
            <h3>🍛 Manage Menu</h3>
            <p>Add and update breakfast, lunch and dinner menus.</p>
            <a href="manage_menu.php">Manage Menu →</a>
        </div>

        <div class="menu-card">
            <h3>📅 Meal Bookings</h3>
            <p>View students' expected meal attendance.</p>
            <a href="meal_bookings.php">View Bookings →</a>
        </div>

        <div class="menu-card">
            <h3>⭐ Student Feedback</h3>
            <p>Understand student opinions about food quality.</p>
            <a href="feedback.php">View Feedback →</a>
        </div>

        <div class="menu-card">
            <h3>📋 Complaints</h3>
            <p>Review and manage student complaints.</p>
            <a href="complaints.php">Manage Complaints →</a>
        </div>

        <div class="menu-card">
            <h3>💰 Fee & Payments</h3>
            <p>Check semester fee and payment records.</p>
            <a href="payments.php">View Payments →</a>
        </div>

        <div class="menu-card">
            <h3>📢 Announcements</h3>
            <p>Share important updates with students.</p>
            <a href="announcements.php">Manage Announcements →</a>
        </div>

    </div>

</div>

<footer>
    Smart Mess Management System © <?php echo date("Y"); ?>
</footer>

</body>
</html>
