
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("student");

$user_id = (int)$_SESSION["user_id"];

$message = "";
$error = "";

// Get student and college details
$stmt = $conn->prepare(
    "SELECT s.student_id, u.college_id
     FROM students s
     JOIN users u ON s.user_id = u.user_id
     WHERE s.user_id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    die("Student profile not found. Please contact the administrator.");
}

$student_id = (int)$student["student_id"];
$college_id = (int)$student["college_id"];

// Validate selected date
$selected_date = $_POST["meal_date"] ?? $_GET["date"] ?? date("Y-m-d");

$date_object = DateTime::createFromFormat("Y-m-d", $selected_date);

if (!$date_object || $date_object->format("Y-m-d") !== $selected_date) {
    $selected_date = date("Y-m-d");
}

if ($selected_date < date("Y-m-d")) {
    $selected_date = date("Y-m-d");
}

// Get menus for selected date
function getMenus($conn, $university_id, $selected_date) {
    $stmt = $conn->prepare(
        "SELECT meal_type, menu_items
         FROM menus
         WHERE university_id = ? AND menu_date = ?"
    );

    $stmt->bind_param("is", $university_id, $selected_date);
    $stmt->execute();

    $result = $stmt->get_result();
    $menus = [];

    while ($row = $result->fetch_assoc()) {
        $menus[$row["meal_type"]] = $row["menu_items"];
    }

    $stmt->close();
    return $menus;
}

$university_id = (int)$_SESSION["university_id"];
$menus = getMenus($conn, $university_id, $selected_date);

// Get existing bookings
function getBookings($conn, $student_id, $selected_date) {
    $stmt = $conn->prepare(
        "SELECT meal_type, attendance
         FROM meal_bookings
         WHERE student_id = ? AND meal_date = ?"
    );

    $stmt->bind_param("is", $student_id, $selected_date);
    $stmt->execute();

    $result = $stmt->get_result();
    $bookings = [];

    while ($row = $result->fetch_assoc()) {
        $bookings[$row["meal_type"]] = $row["attendance"];
    }

    $stmt->close();
    return $bookings;
}

$bookings = getBookings($conn, $student_id, $selected_date);

// Save bookings
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_booking"])) {

    $attendance = $_POST["attendance"] ?? [];
    $allowed_meals = ["breakfast", "lunch", "dinner"];

    $valid = true;
    $has_selection = false;

    foreach ($allowed_meals as $meal) {
        if (isset($menus[$meal])) {
            if (!isset($attendance[$meal]) ||
                !in_array($attendance[$meal], ["yes", "no"], true)) {
                $valid = false;
            } else {
                $has_selection = true;
            }
        }
    }

    if (!$has_selection) {
        $error = "No menus are available for this date.";
    } elseif (!$valid) {
        $error = "Please select Yes or No for every available meal.";
    } else {

        $conn->begin_transaction();

        try {
            $save = $conn->prepare(
                "INSERT INTO meal_bookings
                 (college_id, student_id, meal_date, meal_type, attendance)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                 attendance = VALUES(attendance),
                 booking_time = CURRENT_TIMESTAMP"
            );

            foreach ($allowed_meals as $meal) {

                // Save only meals whose menu has been published
                if (!isset($menus[$meal])) {
                    continue;
                }

                $choice = $attendance[$meal];

                $save->bind_param(
                    "iisss",
                    $college_id,
                    $student_id,
                    $selected_date,
                    $meal,
                    $choice
                );

                if (!$save->execute()) {
                    throw new Exception("Booking could not be saved.");
                }
            }

            $save->close();
            $conn->commit();

            $message = "Your meal bookings have been saved successfully!";
            $bookings = getBookings($conn, $student_id, $selected_date);

        } catch (Exception $e) {
            $conn->rollback();
            $error = "Unable to save bookings. Please try again.";
        }
    }
}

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
<title>Meal Booking | Smart Mess</title>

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
    max-width: 850px;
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
    padding: 24px;
    border-radius: 10px;
    margin-bottom: 20px;
    box-shadow: 0 2px 8px #00000010;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 15px;
}

.meal-card {
    border: 1px solid #e5e7eb;
    padding: 18px;
    border-radius: 8px;
    margin-top: 15px;
}

.meal-card h3 {
    margin-top: 0;
    color: #2563eb;
}

.menu-items {
    color: #555;
    line-height: 1.6;
    margin-bottom: 18px;
}

button {
    padding: 12px 22px;
    background: #2563eb;
    color: white;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    margin-top: 20px;
}

.message {
    color: #15803d;
    margin-bottom: 15px;
}

.error {
    color: #dc2626;
    margin-bottom: 15px;
}

.no-menu {
    color: #777;
    margin-top: 20px;
}

@media(max-width:600px) {
    body {
        padding: 15px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h2>Meal Booking</h2>
        <a href="dashboard.php">← Dashboard</a>
    </div>

    <div class="card">

        <h3>Select Meal Date</h3>

        <form method="GET">
            <label>Date</label>

            <input
                type="date"
                name="date"
                min="<?= date("Y-m-d") ?>"
                value="<?= htmlspecialchars($selected_date) ?>"
                required
            >

            <button type="submit">View Menu</button>
        </form>

    </div>

    <div class="card">

        <h3>Your Meal Choices</h3>

        <?php if ($message): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if (empty($menus)): ?>

            <p class="no-menu">
                No menu has been published for this date yet.
            </p>

        <?php else: ?>

            <form method="POST">

                <input
                    type="hidden"
                    name="meal_date"
                    value="<?= htmlspecialchars($selected_date) ?>"
                >

                <?php foreach ($meal_names as $meal => $name): ?>

                    <?php if (isset($menus[$meal])): ?>

                        <div class="meal-card">

                            <h3><?= $name ?></h3>

                            <p class="menu-items">
                                <?= nl2br(htmlspecialchars($menus[$meal])) ?>
                            </p>

                            <label>Will you attend?</label>

                            <select name="attendance[<?= $meal ?>]" required>

                                <option value="">Select Yes or No</option>

                                <option value="yes"
                                    <?= ($bookings[$meal] ?? "") === "yes" ? "selected" : "" ?>>
                                    Yes
                                </option>

                                <option value="no"
                                    <?= ($bookings[$meal] ?? "") === "no" ? "selected" : "" ?>>
                                    No
                                </option>

                            </select>

                        </div>

                    <?php endif; ?>

                <?php endforeach; ?>

                <button type="submit" name="save_booking">
                    Submit Booking
                </button>

            </form>

        <?php endif; ?>

    </div>

</div>

</body>
</html>

<?php
$conn->close();
?>
