
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("owner");

$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $university_name = trim($_POST["university_name"]);
    $university_code = strtoupper(trim($_POST["university_code"]));
    $email = trim($_POST["email"]);
    $address = trim($_POST["address"]);

    if ($university_name === "" || $university_code === "") {
        $message = "University name and code are required.";
        $messageType = "error";
    } else {

        $sql = "INSERT INTO universities
                (university_name, university_code, email, address)
                VALUES (?, ?, ?, ?)";

        $stmt = $conn->prepare($sql);
        $stmt->bind_param(
            "ssss",
            $university_name,
            $university_code,
            $email,
            $address
        );

        if ($stmt->execute()) {
            $message = "University registered successfully!";
            $messageType = "success";
        } else {
            if ($conn->errno === 1062 || $stmt->errno === 1062) {
                $message = "This university code already exists.";
            } else {
                $message = "Error: " . $stmt->error;
            }
            $messageType = "error";
        }

        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register University | Smart Mess</title>

    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: Arial, sans-serif;
        }

        body {
            background: #FFF8ED;
            padding: 30px;
            color: #333;
        }

        .container {
            max-width: 600px;
            margin: 40px auto;
            background: white;
            padding: 30px;
            border-radius: 14px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.08);
        }

        h2 {
            color: #287A4B;
            margin-bottom: 10px;
        }

        p {
            color: #777;
            margin-bottom: 25px;
        }

        label {
            display: block;
            margin: 16px 0 7px;
            font-weight: bold;
        }

        input, textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
            font-size: 15px;
        }

        textarea {
            resize: vertical;
            min-height: 90px;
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

    <h2>Register University</h2>
    <p>Add a new university to Smart Mess Management System.</p>

    <?php if ($message !== ""): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <label>University Name *</label>
        <input
            type="text"
            name="university_name"
            placeholder="Enter university name"
            required
        >

        <label>University Code *</label>
        <input
            type="text"
            name="university_code"
            placeholder="Example: CHARUSAT"
            required
        >

        <label>Email</label>
        <input
            type="email"
            name="email"
            placeholder="university@example.com"
        >

        <label>Address</label>
        <textarea
            name="address"
            placeholder="Enter university address"
        ></textarea>

        <button type="submit">Register University</button>

    </form>

    <a href="dashboard.php" class="back">
        ← Back to Dashboard
    </a>

</div>

</body>
</html>
