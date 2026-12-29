
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("contractor");

$university_id = (int)$_SESSION["university_id"];
$contractor_id = (int)$_SESSION["user_id"];

$message = "";
$error = "";

// Delete menu
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_id"])) {

    $delete_id = (int)$_POST["delete_id"];

    $stmt = $conn->prepare(
        "DELETE FROM menus
         WHERE menu_id = ? AND university_id = ?"
    );

    $stmt->bind_param("ii", $delete_id, $university_id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = "Menu deleted successfully!";
    } else {
        $error = "Unable to delete menu.";
    }

    $stmt->close();
}

// Save or update menu
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_menu"])) {

    $menu_id = (int)($_POST["menu_id"] ?? 0);
    $meal_type = $_POST["meal_type"] ?? "";
    $menu_date = $_POST["menu_date"] ?? "";
    $menu_items = trim($_POST["menu_items"] ?? "");

    $allowed_meals = ["breakfast", "lunch", "dinner"];

    $date_object = DateTime::createFromFormat("Y-m-d", $menu_date);

    if (
        !in_array($meal_type, $allowed_meals, true) ||
        !$date_object ||
        $date_object->format("Y-m-d") !== $menu_date ||
        $menu_items === ""
    ) {
        $error = "Please fill all fields correctly.";

    } elseif ($menu_id > 0) {

        // Update existing university menu
        $stmt = $conn->prepare(
            "UPDATE menus
             SET meal_type = ?,
                 menu_date = ?,
                 menu_items = ?,
                 updated_by = ?
             WHERE menu_id = ?
             AND university_id = ?"
        );

        $stmt->bind_param(
            "sssiii",
            $meal_type,
            $menu_date,
            $menu_items,
            $contractor_id,
            $menu_id,
            $university_id
        );

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            $message = "Menu updated successfully!";
        } else {
            $error = "Unable to update menu.";
        }

        $stmt->close();

    } else {

        // Check existing university menu
        $check = $conn->prepare(
            "SELECT menu_id
             FROM menus
             WHERE university_id = ?
             AND meal_type = ?
             AND menu_date = ?
             LIMIT 1"
        );

        $check->bind_param(
            "iss",
            $university_id,
            $meal_type,
            $menu_date
        );

        $check->execute();
        $existing = $check->get_result()->fetch_assoc();
        $check->close();

        if ($existing) {

            // Update existing menu
            $stmt = $conn->prepare(
                "UPDATE menus
                 SET menu_items = ?, updated_by = ?
                 WHERE menu_id = ? AND university_id = ?"
            );

            $stmt->bind_param(
                "siii",
                $menu_items,
                $contractor_id,
                $existing["menu_id"],
                $university_id
            );

            if ($stmt->execute()) {
                $message = "Menu updated successfully!";
            } else {
                $error = "Unable to update menu.";
            }

            $stmt->close();

        } else {

            // Get one existing college for legacy college_id
            $collegeQuery = $conn->prepare(
                "SELECT college_id
                 FROM colleges
                 WHERE university_id = ?
                 ORDER BY college_id
                 LIMIT 1"
            );

            $collegeQuery->bind_param("i", $university_id);
            $collegeQuery->execute();

            $college = $collegeQuery->get_result()->fetch_assoc();
            $collegeQuery->close();

            if (!$college) {
                $error = "No college registered under this university.";

            } else {

                // Save menu at university level
                $stmt = $conn->prepare(
                    "INSERT INTO menus
                    (university_id, college_id, meal_type,
                     menu_date, menu_items, updated_by)
                    VALUES (?, ?, ?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "iisssi",
                    $university_id,
                    $college["college_id"],
                    $meal_type,
                    $menu_date,
                    $menu_items,
                    $contractor_id
                );

                if ($stmt->execute()) {
                    $message = "Menu added successfully!";
                } else {
                    $error = "Unable to add menu.";
                }

                $stmt->close();
            }
        }
    }
}

// Fetch menu for editing
$edit_menu = null;

if (isset($_GET["edit"])) {

    $edit_id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT *
         FROM menus
         WHERE menu_id = ? AND university_id = ?"
    );

    $stmt->bind_param("ii", $edit_id, $university_id);
    $stmt->execute();

    $edit_menu = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// Fetch all university menus
$stmt = $conn->prepare(
    "SELECT *
     FROM menus
     WHERE university_id = ?
     ORDER BY menu_date DESC,
     FIELD(meal_type, 'breakfast', 'lunch', 'dinner')"
);

$stmt->bind_param("i", $university_id);
$stmt->execute();

$menus = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manage Menu | Smart Mess</title>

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
    max-width: 950px;
    margin: auto;
}

.header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 25px;
}

a {
    text-decoration: none;
}

.header a {
    color: #2563eb;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px #00000010;
}

label {
    display: block;
    margin: 15px 0 7px;
    font-weight: bold;
}

input, select, textarea {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
    font-size: 15px;
}

textarea {
    resize: vertical;
}

button {
    padding: 10px 17px;
    border: none;
    border-radius: 5px;
    cursor: pointer;
}

.save {
    margin-top: 20px;
    background: #2563eb;
    color: white;
}

.edit {
    background: #e5efff;
    color: #2563eb;
}

.delete {
    background: #fee2e2;
    color: #dc2626;
}

.message {
    color: green;
}

.error {
    color: red;
}

.menu-item {
    padding: 18px 0;
    border-bottom: 1px solid #eee;
}

.meal {
    color: #2563eb;
    font-weight: bold;
    text-transform: capitalize;
}

.date {
    color: #666;
    font-size: 14px;
    margin-top: 5px;
}

.actions {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-top: 12px;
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
        <h2>Manage Daily Menu</h2>
        <a href="dashboard.php">← Dashboard</a>
    </div>

    <div class="card">

        <h3>
            <?= $edit_menu ? "Edit Menu" : "Add New Menu" ?>
        </h3>

        <?php if ($message): ?>
            <p class="message"><?= htmlspecialchars($message) ?></p>
        <?php endif; ?>

        <?php if ($error): ?>
            <p class="error"><?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <?php if (isset($_GET["edit"]) && !$edit_menu): ?>
            <p class="error">Menu not found.</p>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="menu_id"
                value="<?= (int)($edit_menu["menu_id"] ?? 0) ?>">

            <label>Menu Date</label>
            <input type="date" name="menu_date"
                value="<?= htmlspecialchars($edit_menu["menu_date"] ?? date("Y-m-d")) ?>"
                required>

            <label>Meal Type</label>
            <select name="meal_type" required>
                <option value="">Select Meal</option>

                <?php foreach (["breakfast", "lunch", "dinner"] as $meal): ?>
                    <option value="<?= $meal ?>"
                        <?= (($edit_menu["meal_type"] ?? "") === $meal) ? "selected" : "" ?>>
                        <?= ucfirst($meal) ?>
                    </option>
                <?php endforeach; ?>

            </select>

            <label>Menu Items</label>
            <textarea name="menu_items" rows="4"
                placeholder="Example: Roti, Sabji, Dal, Rice..."
                required><?= htmlspecialchars($edit_menu["menu_items"] ?? "") ?></textarea>

            <button class="save" type="submit" name="save_menu">
                <?= $edit_menu ? "Update Menu" : "Save Menu" ?>
            </button>

            <?php if ($edit_menu): ?>
                <a href="manage_menu.php">Cancel</a>
            <?php endif; ?>

        </form>

    </div>

    <div class="card">

        <h3>Existing Menus</h3>

        <?php if ($menus->num_rows > 0): ?>

            <?php while ($menu = $menus->fetch_assoc()): ?>

                <div class="menu-item">

                    <div class="meal">
                        <?= htmlspecialchars($menu["meal_type"]) ?>
                    </div>

                    <div class="date">
                        <?= htmlspecialchars($menu["menu_date"]) ?>
                    </div>

                    <p>
                        <?= nl2br(htmlspecialchars($menu["menu_items"])) ?>
                    </p>

                    <div class="actions">

                        <a class="edit"
                           style="padding:10px 17px;border-radius:5px"
                           href="manage_menu.php?edit=<?= (int)$menu["menu_id"] ?>">
                            Edit
                        </a>

                        <form method="POST"
                              onsubmit="return confirm('Are you sure you want to delete this menu?');">

                            <input type="hidden" name="delete_id"
                                value="<?= (int)$menu["menu_id"] ?>">

                            <button class="delete" type="submit">
                                Delete
                            </button>

                        </form>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>No menus added yet.</p>

        <?php endif; ?>

    </div>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
