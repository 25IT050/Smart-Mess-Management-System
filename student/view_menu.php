

<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("student");

$user_id = (int)$_SESSION["user_id"];

// Get student's university
$stmt = $conn->prepare("
    SELECT university_id
    FROM users
    WHERE user_id = ? AND role = 'student'
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();

$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student || empty($student["university_id"])) {
    die("Your university is not assigned. Please contact the administrator.");
}

$university_id = (int)$student["university_id"];

// Selected date (default: today)
$selected_date = $_GET["date"] ?? date("Y-m-d");

$date_object = DateTime::createFromFormat("Y-m-d", $selected_date);

if (!$date_object || $date_object->format("Y-m-d") !== $selected_date) {
    $selected_date = date("Y-m-d");
}

// Fetch common university mess menu
$stmt = $conn->prepare("
    SELECT meal_type, menu_items, menu_date
    FROM menus
    WHERE university_id = ? AND menu_date = ?
    ORDER BY FIELD(meal_type, 'breakfast', 'lunch', 'dinner')
");

$stmt->bind_param("is", $university_id, $selected_date);
$stmt->execute();

$result = $stmt->get_result();

$menus = [];

while ($row = $result->fetch_assoc()) {
    $menus[$row["meal_type"]] = $row["menu_items"];
}

$stmt->close();
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>View Menu | Smart Mess</title>

<style>

* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #f4f6fb;
    color: #263238;
}

.navbar {
    background: #263b58;
    color: white;
    padding: 20px 5%;
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.navbar a {
    color: white;
    text-decoration: none;
}

.container {
    width: 90%;
    max-width: 1000px;
    margin: 35px auto;
}

.heading {
    margin-bottom: 25px;
}

.heading h1 {
    color: #263b58;
}

.date-box {
    background: white;
    padding: 20px;
    border-radius: 10px;
    margin-bottom: 25px;
}

.date-box form {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    align-items: center;
}

input[type="date"] {
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 6px;
}

button {
    padding: 11px 20px;
    background: #263b58;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

.menu-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
    gap: 20px;
}

.menu-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    box-shadow: 0 2px 10px #0000000c;
    border-top: 4px solid #e7a84b;
}

.menu-card h2 {
    color: #263b58;
    margin-top: 0;
    text-transform: capitalize;
}

.menu-items {
    color: #555;
    line-height: 1.8;
    white-space: pre-wrap;
    overflow-wrap: anywhere;
}

.empty {
    background: white;
    padding: 25px;
    border-radius: 10px;
    text-align: center;
    color: #777;
}

.back {
    display: inline-block;
    margin-top: 25px;
    color: #263b58;
    text-decoration: none;
    font-weight: bold;
}

</style>

</head>

<body>

<header class="navbar">
    <h2>Smart Mess</h2>
    <a href="dashboard.php">Dashboard</a>
</header>

<main class="container">

    <div class="heading">
        <h1>Today's Mess Menu</h1>
        <p>Check breakfast, lunch and dinner menus.</p>
    </div>

    <div class="date-box">

        <form method="GET">

            <label for="date">Select Date:</label>

            <input
                type="date"
                id="date"
                name="date"
                value="<?php echo htmlspecialchars($selected_date); ?>"
                required
            >

            <button type="submit">View Menu</button>

        </form>

    </div>

    <?php if (count($menus) > 0): ?>

        <div class="menu-grid">

            <?php foreach ($menus as $meal_type => $menu_items): ?>

                <div class="menu-card">

                    <h2>
                        <?php echo htmlspecialchars($meal_type); ?>
                    </h2>

                    <div class="menu-items">
                        <?php echo htmlspecialchars($menu_items); ?>
                    </div>

                </div>

            <?php endforeach; ?>

        </div>

    <?php else: ?>

        <div class="empty">
            <h3>No Menu Available</h3>
            <p>
                Contractor has not published any menu
                for <?php echo htmlspecialchars($selected_date); ?>.
            </p>
        </div>

    <?php endif; ?>

    <a href="dashboard.php" class="back">
        ← Back to Dashboard
    </a>

</main>

</body>
</html>
