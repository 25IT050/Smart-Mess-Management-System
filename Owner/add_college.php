
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("owner");

$message = "";
$messageType = "";

$universities = $conn->query(
    "SELECT university_id, university_name
     FROM universities
     WHERE status = 'active'
     ORDER BY university_name"
);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $university_id = (int)$_POST["university_id"];
    $college_name = trim($_POST["college_name"]);
    $college_code = strtoupper(trim($_POST["college_code"]));
    $email = trim($_POST["email"]);
    $phone = trim($_POST["phone"]);
    $address = trim($_POST["address"]);

    if ($university_id <= 0 || $college_name === "" || $college_code === "") {
        $message = "Please fill all required fields.";
        $messageType = "error";
    } else {

        $check = $conn->prepare(
            "SELECT university_id FROM universities
             WHERE university_id = ? AND status = 'active'"
        );
        $check->bind_param("i", $university_id);
        $check->execute();
        $validUniversity = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$validUniversity) {
            $message = "Please select a valid university.";
            $messageType = "error";
        } else {

            $stmt = $conn->prepare(
                "INSERT INTO colleges
                (university_id, college_name, college_code, address, email, phone)
                VALUES (?, ?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "isssss",
                $university_id,
                $college_name,
                $college_code,
                $address,
                $email,
                $phone
            );

            if ($stmt->execute()) {
                $message = "College registered successfully!";
                $messageType = "success";
            } else {
                $message = ($stmt->errno === 1062)
                    ? "College code already exists."
                    : "Error: " . $stmt->error;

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
<title>Register College | Smart Mess</title>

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
    margin: 30px auto;
    padding: 30px;
    background: white;
    border-radius: 14px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.08);
}

h2 {
    color: #287A4B;
    margin-bottom: 10px;
}

p {
    color: #777;
    margin-bottom: 20px;
}

label {
    display: block;
    font-weight: bold;
    margin: 15px 0 7px;
}

input, textarea, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 7px;
    font-size: 15px;
}

textarea {
    min-height: 80px;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 22px;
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
    margin-bottom: 15px;
    border-radius: 7px;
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

<h2>Register College</h2>
<p>Add a college under a registered university.</p>

<?php if ($message !== ""): ?>
<div class="message <?php echo $messageType; ?>">
    <?php echo htmlspecialchars($message); ?>
</div>
<?php endif; ?>

<form method="POST">

<label>Select University *</label>

<select name="university_id" required>
    <option value="">Choose University</option>

    <?php while ($u = $universities->fetch_assoc()): ?>
        <option value="<?php echo $u['university_id']; ?>">
            <?php echo htmlspecialchars($u['university_name']); ?>
        </option>
    <?php endwhile; ?>

</select>

<label>College Name *</label>
<input type="text" name="college_name"
       placeholder="Enter college name" required>

<label>College Code *</label>
<input type="text" name="college_code"
       placeholder="Example: CSPIT" required>

<label>Email</label>
<input type="email" name="email">

<label>Phone</label>
<input type="text" name="phone">

<label>Address</label>
<textarea name="address"
          placeholder="Enter college address"></textarea>

<button type="submit">Register College</button>

</form>

<a href="dashboard.php" class="back">
← Back to Dashboard
</a>

</div>
</body>
</html>
