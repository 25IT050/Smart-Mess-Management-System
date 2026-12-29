
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("owner");

$message = "";
$messageType = "";

$universities = $conn->query(
    "SELECT university_id, university_name, university_code
     FROM universities
     WHERE status = 'active'
     ORDER BY university_name"
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"]);
    $email = trim($_POST["email"]);
    $password = $_POST["password"];
    $university_id = (int)$_POST["university_id"];

    if (
        $full_name === "" ||
        $email === "" ||
        $password === "" ||
        $university_id <= 0
    ) {
        $message = "Please fill all required fields.";
        $messageType = "error";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $message = "Enter a valid email address.";
        $messageType = "error";

    } elseif (strlen($password) < 8) {

        $message = "Password must contain at least 8 characters.";
        $messageType = "error";

    } else {

        $check = $conn->prepare(
            "SELECT university_id FROM universities
             WHERE university_id = ? AND status = 'active'"
        );

        $check->bind_param("i", $university_id);
        $check->execute();

        $valid = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$valid) {

            $message = "Please select a valid university.";
            $messageType = "error";

        } else {

            $hashedPassword = password_hash(
                $password,
                PASSWORD_DEFAULT
            );

            $stmt = $conn->prepare(
                "INSERT INTO users
                (university_id, college_id, full_name, email, password, role)
                VALUES (?, NULL, ?, ?, ?, 'contractor')"
            );

            $stmt->bind_param(
                "isss",
                $university_id,
                $full_name,
                $email,
                $hashedPassword
            );

            if ($stmt->execute()) {

                $message = "Contractor account created successfully!";
                $messageType = "success";

            } elseif ($stmt->errno === 1062) {

                $message = "This email is already registered.";
                $messageType = "error";

            } else {

                $message = "Error: " . $stmt->error;
                $messageType = "error";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Add Contractor | Smart Mess</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    background: #FFF8ED;
    padding: 30px;
    color: #333;
}

.container {
    max-width: 600px;
    margin: 35px auto;
    background: white;
    padding: 30px;
    border-radius: 14px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.08);
}

h2 {
    color: #287A4B;
    margin-bottom: 10px;
}

.subtitle {
    color: #777;
    margin-bottom: 25px;
}

label {
    display: block;
    font-weight: bold;
    margin: 17px 0 7px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
    font-size: 15px;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 24px;
    background: #287A4B;
    color: white;
    border: none;
    border-radius: 7px;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    background: #1e603a;
}

.message {
    padding: 12px;
    border-radius: 7px;
    margin-bottom: 18px;
}

.success {
    background: #e5f6e9;
    color: #216b37;
}

.error {
    background: #ffe8e5;
    color: #b52e20;
}

.back {
    display: inline-block;
    margin-top: 20px;
    color: #287A4B;
    text-decoration: none;
}
</style>
</head>

<body>

<div class="container">

<h2>Add Contractor</h2>

<p class="subtitle">
Assign a contractor to a university.
</p>

<?php if ($message !== ""): ?>
<div class="message <?php echo $messageType; ?>">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<form method="POST">

<label>Contractor Name *</label>
<input type="text" name="full_name"
       placeholder="Enter contractor name" required>

<label>Email Address *</label>
<input type="email" name="email"
       placeholder="Enter email address" required>

<label>Password *</label>
<input type="password" name="password"
       placeholder="Minimum 8 characters"
       minlength="8" required>

<label>Assign University *</label>

<select name="university_id" required>
    <option value="">Select University</option>

    <?php while ($university = $universities->fetch_assoc()): ?>
        <option value="<?php echo $university['university_id']; ?>">
            <?php echo htmlspecialchars(
                $university['university_name'] .
                " (" . $university['university_code'] . ")"
            ); ?>
        </option>
    <?php endwhile; ?>

</select>

<button type="submit">Create Contractor Account</button>

</form>

<a href="dashboard.php" class="back">
← Back to Dashboard
</a>

</div>

</body>
</html>
