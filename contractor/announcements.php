
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("contractor");

$university_id = $_SESSION['university_id'];
$user_id = $_SESSION['user_id'];

$message = "";
$error = "";

// Add announcement
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['add_announcement'])) {

    $college_id = (int)($_POST['college_id'] ?? 0);
    $title = trim($_POST['title'] ?? "");
    $announcement_message = trim($_POST['message'] ?? "");

    // Verify college belongs to contractor's university
    $check = $conn->prepare(
        "SELECT college_id FROM colleges
         WHERE college_id = ? AND university_id = ?"
    );
    $check->bind_param("ii", $college_id, $university_id);
    $check->execute();

    if ($check->get_result()->num_rows === 0) {
        $error = "Please select a valid college.";
    } elseif ($title === "" || $announcement_message === "") {
        $error = "Please fill all fields.";
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO announcements
             (college_id, title, message, created_by)
             VALUES (?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "issi",
            $college_id,
            $title,
            $announcement_message,
            $user_id
        );

        if ($stmt->execute()) {
            $message = "Announcement published successfully!";
        } else {
            $error = "Unable to publish announcement.";
        }
    }
}

// Delete announcement
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_announcement'])) {

    $announcement_id = (int)($_POST['announcement_id'] ?? 0);

    $stmt = $conn->prepare(
        "DELETE a FROM announcements a
         JOIN colleges c ON a.college_id = c.college_id
         WHERE a.announcement_id = ?
         AND c.university_id = ?"
    );

    $stmt->bind_param("ii", $announcement_id, $university_id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = "Announcement deleted successfully!";
    } else {
        $error = "Unable to delete announcement.";
    }
}

// Fetch colleges
$collegeQuery = $conn->prepare(
    "SELECT college_id, college_name
     FROM colleges
     WHERE university_id = ?
     ORDER BY college_name"
);

$collegeQuery->bind_param("i", $university_id);
$collegeQuery->execute();
$colleges = $collegeQuery->get_result();

// Fetch announcements
$list = $conn->prepare(
    "SELECT a.*, c.college_name
     FROM announcements a
     JOIN colleges c ON a.college_id = c.college_id
     WHERE c.university_id = ?
     ORDER BY a.created_at DESC"
);

$list->bind_param("i", $university_id);
$list->execute();
$announcements = $list->get_result();
?>

<!DOCTYPE html>
<html>
<head>
    <title>Manage Announcements</title>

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

        input, select, textarea {
            width: 100%;
            padding: 11px;
            margin: 8px 0 15px;
            box-sizing: border-box;
        }

        textarea {
            min-height: 120px;
        }

        button {
            background: #287a65;
            color: white;
            padding: 11px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
        }

        .delete-btn {
            background: #c0392b;
        }

        .announcement {
            border-bottom: 1px solid #ddd;
            padding: 15px 0;
        }

        .success { color: green; }
        .error { color: red; }
    </style>
</head>

<body>

<div class="container">

    <h2>Announcements Management</h2>

    <?php if ($message): ?>
        <p class="success"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <?php if ($error): ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <div class="card">

        <h3>Publish New Announcement</h3>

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

            <label>Announcement Title</label>

            <input type="text" name="title"
                   placeholder="Enter announcement title"
                   maxlength="255" required>

            <label>Announcement Message</label>

            <textarea name="message"
                      placeholder="Write announcement..."
                      required></textarea>

            <button type="submit" name="add_announcement">
                Publish Announcement
            </button>

        </form>

    </div>

    <div class="card">

        <h3>All Announcements</h3>

        <?php if ($announcements->num_rows > 0): ?>

            <?php while ($a = $announcements->fetch_assoc()): ?>

                <div class="announcement">

                    <h3><?= htmlspecialchars($a['title']) ?></h3>

                    <p><?= nl2br(htmlspecialchars($a['message'])) ?></p>

                    <small>
                        College: <?= htmlspecialchars($a['college_name']) ?>
                        |
                        Date: <?= htmlspecialchars($a['created_at']) ?>
                    </small>

                    <form method="POST"
                          onsubmit="return confirm('Delete this announcement?');">

                        <input type="hidden" name="announcement_id"
                               value="<?= (int)$a['announcement_id'] ?>">

                        <button type="submit"
                                name="delete_announcement"
                                class="delete-btn">
                            Delete
                        </button>

                    </form>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <p>No announcements available.</p>

        <?php endif; ?>

    </div>

    <a href="dashboard.php">Back to Dashboard</a>

</div>

</body>
</html>
