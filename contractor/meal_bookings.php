
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("contractor");

$university_id = (int)$_SESSION["university_id"];

$selected_date = $_GET["date"] ?? date("Y-m-d");
$selected_meal = $_GET["meal"] ?? "all";

$date_object = DateTime::createFromFormat("Y-m-d", $selected_date);

if (!$date_object || $date_object->format("Y-m-d") !== $selected_date) {
    $selected_date = date("Y-m-d");
}

$allowed_meals = ["all", "breakfast", "lunch", "dinner"];

if (!in_array($selected_meal, $allowed_meals, true)) {
    $selected_meal = "all";
}

// Summary
$sql = "
    SELECT
        mb.meal_type,
        COUNT(*) AS total,
        SUM(mb.attendance = 'yes') AS yes_count,
        SUM(mb.attendance = 'no') AS no_count
    FROM meal_bookings mb
    JOIN students s ON mb.student_id = s.student_id
    JOIN users u ON s.user_id = u.user_id
    JOIN colleges c ON u.college_id = c.college_id
    WHERE c.university_id = ?
    AND mb.meal_date = ?
";

if ($selected_meal !== "all") {
    $sql .= " AND mb.meal_type = ?";
}

$sql .= " GROUP BY mb.meal_type";

$stmt = $conn->prepare($sql);

if ($selected_meal === "all") {
    $stmt->bind_param("is", $university_id, $selected_date);
} else {
    $stmt->bind_param("iss", $university_id, $selected_date, $selected_meal);
}

$stmt->execute();
$summary_result = $stmt->get_result();

$summary = [
    "breakfast" => ["total" => 0, "yes" => 0, "no" => 0],
    "lunch" => ["total" => 0, "yes" => 0, "no" => 0],
    "dinner" => ["total" => 0, "yes" => 0, "no" => 0]
];

$total_responses = 0;
$total_yes = 0;
$total_no = 0;

while ($row = $summary_result->fetch_assoc()) {
    $meal = $row["meal_type"];

    $summary[$meal] = [
        "total" => (int)$row["total"],
        "yes" => (int)$row["yes_count"],
        "no" => (int)$row["no_count"]
    ];

    $total_responses += (int)$row["total"];
    $total_yes += (int)$row["yes_count"];
    $total_no += (int)$row["no_count"];
}

$stmt->close();

// Booking details
$sql = "
    SELECT
        u.full_name,
        s.enrollment_no,
        s.department,
        mb.meal_type,
        mb.attendance
    FROM meal_bookings mb
    JOIN students s ON mb.student_id = s.student_id
    JOIN users u ON s.user_id = u.user_id
    JOIN colleges c ON u.college_id = c.college_id
    WHERE c.university_id = ?
    AND mb.meal_date = ?
";

if ($selected_meal !== "all") {
    $sql .= " AND mb.meal_type = ?";
}

$sql .= "
    ORDER BY
    FIELD(mb.meal_type, 'breakfast', 'lunch', 'dinner'),
    u.full_name
";

$stmt = $conn->prepare($sql);

if ($selected_meal === "all") {
    $stmt->bind_param("is", $university_id, $selected_date);
} else {
    $stmt->bind_param("iss", $university_id, $selected_date, $selected_meal);
}

$stmt->execute();
$result = $stmt->get_result();

$meal_names = [
    "breakfast" => "Breakfast",
    "lunch" => "Lunch",
    "dinner" => "Dinner"
];
?>

<!DOCTYPE html>
<html lang="en">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Meal Bookings | Smart Mess</title>

<style>
* {
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f4f6f9;
    margin: 0;
    padding: 30px;
}

.container {
    max-width: 1100px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

.header a {
    color: #2563eb;
    text-decoration: none;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 10px;
    margin-bottom: 22px;
    box-shadow: 0 2px 8px #00000010;
}

.filters {
    display: flex;
    gap: 15px;
    align-items: end;
    flex-wrap: wrap;
}

.filters div {
    flex: 1;
    min-width: 180px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input, select {
    width: 100%;
    padding: 11px;
    border: 1px solid #ddd;
    border-radius: 6px;
}

button {
    padding: 12px 22px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
}

.summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
}

.summary-card {
    background: white;
    padding: 20px;
    border-radius: 10px;
    box-shadow: 0 2px 8px #00000010;
}

.summary-card h3 {
    color: #666;
    font-size: 15px;
    margin-top: 0;
}

.summary-card p {
    font-size: 28px;
    font-weight: bold;
    margin: 8px 0;
}

.yes {
    color: #16a34a;
}

.no {
    color: #dc2626;
}

.total {
    color: #2563eb;
}

.meal-summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-top: 22px;
}

.meal-box {
    border: 1px solid #eee;
    padding: 15px;
    border-radius: 8px;
}

.meal-box h3 {
    margin-top: 0;
    color: #2563eb;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 650px;
}

th, td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

th {
    background: #f8fafc;
}

.status {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 13px;
    font-weight: bold;
}

.status-yes {
    background: #dcfce7;
    color: #15803d;
}

.status-no {
    background: #fee2e2;
    color: #dc2626;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #777;
}

@media(max-width:650px) {
    body {
        padding: 15px;
    }

    .summary, .meal-summary {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h2>Meal Bookings</h2>
        <a href="dashboard.php">← Dashboard</a>
    </div>

    <div class="card">

        <h3>Filter Bookings</h3>

        <form method="GET" class="filters">

            <div>
                <label>Select Date</label>
                <input type="date" name="date"
                    value="<?= htmlspecialchars($selected_date) ?>" required>
            </div>

            <div>
                <label>Select Meal</label>
                <select name="meal">
                    <option value="all" <?= $selected_meal === "all" ? "selected" : "" ?>>
                        All Meals
                    </option>

                    <?php foreach ($meal_names as $meal => $name): ?>
                        <option value="<?= $meal ?>"
                            <?= $selected_meal === $meal ? "selected" : "" ?>>
                            <?= $name ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <div>
                <button type="submit">Apply Filter</button>
            </div>

        </form>

    </div>

    <div class="summary">

        <div class="summary-card">
            <h3>Total Responses</h3>
            <p class="total"><?= $total_responses ?></p>
        </div>

        <div class="summary-card">
            <h3>Attending (Yes)</h3>
            <p class="yes"><?= $total_yes ?></p>
        </div>

        <div class="summary-card">
            <h3>Not Attending (No)</h3>
            <p class="no"><?= $total_no ?></p>
        </div>

    </div>

    <?php if ($selected_meal === "all"): ?>

        <div class="meal-summary">

            <?php foreach ($meal_names as $meal => $name): ?>

                <div class="meal-box">

                    <h3><?= $name ?></h3>

                    <p>Total: <strong><?= $summary[$meal]["total"] ?></strong></p>

                    <p class="yes">
                        Yes: <?= $summary[$meal]["yes"] ?>
                    </p>

                    <p class="no">
                        No: <?= $summary[$meal]["no"] ?>
                    </p>

                </div>

            <?php endforeach; ?>

        </div>

    <?php endif; ?>

    <div class="card">

        <h3>Student Booking Details</h3>

        <div class="table-wrapper">

            <table>

                <thead>
                    <tr>
                        <th>Student Name</th>
                        <th>Enrollment No.</th>
                        <th>Department</th>
                        <th>Meal</th>
                        <th>Attendance</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($result->num_rows > 0): ?>

                    <?php while ($booking = $result->fetch_assoc()): ?>

                        <tr>
                            <td><?= htmlspecialchars($booking["full_name"]) ?></td>
                            <td><?= htmlspecialchars($booking["enrollment_no"]) ?></td>
                            <td><?= htmlspecialchars($booking["department"]) ?></td>
                            <td><?= htmlspecialchars($meal_names[$booking["meal_type"]]) ?></td>
                            <td>
                                <span class="status status-<?= htmlspecialchars($booking["attendance"]) ?>">
                                    <?= strtoupper(htmlspecialchars($booking["attendance"])) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No bookings found for this date.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
