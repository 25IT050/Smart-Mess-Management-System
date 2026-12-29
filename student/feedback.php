
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("student");

$error = "";
$success = "";

// Get student's college
$user_id = $_SESSION["user_id"];

$stmt = $conn->prepare("
    SELECT college_id
    FROM users
    WHERE user_id = ? AND role = 'student'
    LIMIT 1
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student || empty($student["college_id"])) {
    die("Student college not found.");
}

$college_id = (int)$student["college_id"];

// Current week's Monday
$week_start = date("Y-m-d", strtotime("monday this week"));

$allowed_tags = [
    "taste",
    "temperature",
    "quantity",
    "variety",
    "cleanliness",
    "hygiene",
    "other"
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $rating = (int)($_POST["rating"] ?? 0);
    $comment = trim($_POST["comment"] ?? "");
    $selected_tags = $_POST["tags"] ?? [];

    if ($rating < 1 || $rating > 5) {
        $error = "Please select a rating.";

    } elseif (strlen($comment) > 1000) {
        $error = "Comment cannot exceed 1000 characters.";

    } elseif (!is_array($selected_tags)) {
        $error = "Invalid feedback tags.";

    } else {

        // Validate selected tags
        $selected_tags = array_unique($selected_tags);

        foreach ($selected_tags as $tag) {
            if (!in_array($tag, $allowed_tags, true)) {
                $error = "Invalid feedback tag.";
                break;
            }
        }

        if ($error === "") {

            $conn->begin_transaction();

            try {

                // Save anonymous feedback
                $stmt = $conn->prepare("
                    INSERT INTO feedback
                    (college_id, week_start, rating, comment)
                    VALUES (?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "isis",
                    $college_id,
                    $week_start,
                    $rating,
                    $comment
                );

                if (!$stmt->execute()) {
                    throw new Exception("Feedback could not be saved.");
                }

                $feedback_id = $conn->insert_id;
                $stmt->close();

                // Save feedback tags
                if (!empty($selected_tags)) {

                    $stmt = $conn->prepare("
                        INSERT INTO feedback_tags
                        (feedback_id, tag_name)
                        VALUES (?, ?)
                    ");

                    foreach ($selected_tags as $tag) {

                        $stmt->bind_param("is", $feedback_id, $tag);

                        if (!$stmt->execute()) {
                            throw new Exception("Feedback tags could not be saved.");
                        }
                    }

                    $stmt->close();
                }

                $conn->commit();

                $success = "Thank you! Your anonymous feedback has been submitted.";

            } catch (Exception $e) {

                $conn->rollback();
                $error = "Something went wrong. Please try again.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Weekly Feedback | Smart Mess</title>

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
    max-width: 750px;
    width: 90%;
    margin: 35px auto;
}

.feedback-box {
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 2px 12px #0000000c;
}

h1 {
    color: #263b58;
}

.subtitle {
    color: #718096;
    line-height: 1.6;
}

.section {
    margin-top: 25px;
}

.section h3 {
    color: #263b58;
    margin-bottom: 12px;
}

.rating {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

.rating label {
    background: #f1f3f8;
    padding: 12px 17px;
    border-radius: 7px;
    cursor: pointer;
}

.rating input {
    margin-right: 5px;
}

.tags {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
    gap: 12px;
}

.tags label {
    background: #f1f3f8;
    padding: 12px;
    border-radius: 7px;
    cursor: pointer;
}

textarea {
    width: 100%;
    min-height: 110px;
    padding: 12px;
    border: 1px solid #d6dce5;
    border-radius: 7px;
    resize: vertical;
}

button {
    width: 100%;
    margin-top: 25px;
    padding: 14px;
    background: #263b58;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 16px;
    cursor: pointer;
}

.error, .success {
    padding: 13px;
    border-radius: 7px;
    margin: 15px 0;
}

.error {
    background: #ffe5e5;
    color: #b42318;
}

.success {
    background: #e4f7e9;
    color: #16733a;
}

.back {
    display: inline-block;
    margin-top: 20px;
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

<div class="container">

    <div class="feedback-box">

        <h1>Weekly Feedback ⭐</h1>

        <p class="subtitle">
            Share your experience about this week's mess food.
            Your feedback is anonymous.
        </p>

        <p>
            <strong>Week starting:</strong>
            <?php echo date("d M Y", strtotime($week_start)); ?>
        </p>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ""): ?>
            <div class="success">
                <?php echo htmlspecialchars($success); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <div class="section">

                <h3>1. How was the food overall?</h3>

                <div class="rating">

                    <?php for ($i = 1; $i <= 5; $i++): ?>

                        <label>
                            <input
                                type="radio"
                                name="rating"
                                value="<?php echo $i; ?>"
                                required
                            >
                            <?php echo $i; ?> ⭐
                        </label>

                    <?php endfor; ?>

                </div>

            </div>

            <div class="section">

                <h3>2. What should be improved?</h3>

                <div class="tags">

                    <label>
                        <input type="checkbox" name="tags[]" value="taste">
                        Taste
                    </label>

                    <label>
                        <input type="checkbox" name="tags[]" value="temperature">
                        Temperature
                    </label>

                    <label>
                        <input type="checkbox" name="tags[]" value="quantity">
                        Quantity
                    </label>

                    <label>
                        <input type="checkbox" name="tags[]" value="variety">
                        Variety
                    </label>

                    <label>
                        <input type="checkbox" name="tags[]" value="cleanliness">
                        Cleanliness
                    </label>

                    <label>
                        <input type="checkbox" name="tags[]" value="hygiene">
                        Hygiene
                    </label>

                    <label>
                        <input type="checkbox" name="tags[]" value="other">
                        Other
                    </label>

                </div>

            </div>

            <div class="section">

                <h3>3. Additional Comments (Optional)</h3>

                <textarea
                    name="comment"
                    maxlength="1000"
                    placeholder="Share your suggestions..."
                ></textarea>

            </div>

            <button type="submit">
                Submit Feedback
            </button>

        </form>

    </div>

    <a href="dashboard.php" class="back">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>
