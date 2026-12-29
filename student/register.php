
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

$error = "";
$success = "";

$colleges = $conn->query("
    SELECT college_id, college_name, university_id
    FROM colleges
    WHERE status = 'active'
    ORDER BY college_name
");

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $full_name = trim($_POST["full_name"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";
    $enrollment_no = trim($_POST["enrollment_no"] ?? "");
    $department = trim($_POST["department"] ?? "");
    $college_id = (int)($_POST["college_id"] ?? 0);
    $admission_year = (int)($_POST["admission_year"] ?? 0);
    $semester = (int)($_POST["semester"] ?? 0);
    $batch = trim($_POST["batch"] ?? "");

    if (
        $full_name === "" || $email === "" ||
        $password === "" || $enrollment_no === "" ||
        $department === "" || $college_id <= 0 ||
        $admission_year <= 0 || $semester < 1 ||
        $semester > 8
    ) {
        $error = "Please fill all required fields.";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";

    } elseif (strlen($password) < 8) {
        $error = "Password must contain at least 8 characters.";

    } else {

        // Verify selected college
        $check = $conn->prepare("
            SELECT college_id, university_id
            FROM colleges
            WHERE college_id = ? AND status = 'active'
            LIMIT 1
        ");

        $check->bind_param("i", $college_id);
        $check->execute();
        $college = $check->get_result()->fetch_assoc();
        $check->close();

        if (!$college) {
            $error = "Please select a valid college.";

        } else {

            // Check duplicate email
            $check = $conn->prepare("
                SELECT user_id FROM users WHERE email = ?
            ");
            $check->bind_param("s", $email);
            $check->execute();

            if ($check->get_result()->num_rows > 0) {
                $error = "This email is already registered.";
            }

            $check->close();

            if ($error === "") {

                $hashed_password = password_hash(
                    $password,
                    PASSWORD_DEFAULT
                );

                $university_id = (int)$college["university_id"];

                $conn->begin_transaction();

                try {

                    // Create user account
                    $stmt = $conn->prepare("
                        INSERT INTO users
                        (college_id, university_id, full_name,
                         email, password, role, status)
                        VALUES (?, ?, ?, ?, ?, 'student', 'active')
                    ");

                    $stmt->bind_param(
                        "iisss",
                        $college_id,
                        $university_id,
                        $full_name,
                        $email,
                        $hashed_password
                    );

                    if (!$stmt->execute()) {
                        throw new Exception("User registration failed.");
                    }

                    $user_id = $conn->insert_id;
                    $stmt->close();

                    // Create student profile
                    $stmt = $conn->prepare("
                        INSERT INTO students
                        (user_id, enrollment_no, department,
                         admission_year, current_semester, batch)
                        VALUES (?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->bind_param(
                        "isssis",
                        $user_id,
                        $enrollment_no,
                        $department,
                        $admission_year,
                        $semester,
                        $batch
                    );

                    if (!$stmt->execute()) {
                        throw new Exception("Student profile creation failed.");
                    }

                    $stmt->close();

                    $conn->commit();

                    $success = "Registration successful! You can now login.";

                } catch (Exception $e) {

                    $conn->rollback();
                    $error = "Registration failed. Please try again.";
                }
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

    <title>Student Registration | Smart Mess</title>

    <style>
        * {
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            background: #f4f6fb;
            padding: 35px 15px;
            color: #263238;
        }

        .container {
            max-width: 650px;
            margin: auto;
            background: white;
            padding: 30px;
            border-radius: 12px;
            box-shadow: 0 3px 15px #00000012;
        }

        h1 {
            text-align: center;
            color: #263b58;
            margin-bottom: 8px;
        }

        .subtitle {
            text-align: center;
            color: #718096;
            margin-bottom: 25px;
        }

        .form-group {
            margin-bottom: 17px;
        }

        label {
            display: block;
            font-weight: bold;
            margin-bottom: 7px;
        }

        input, select {
            width: 100%;
            padding: 12px;
            border: 1px solid #d6dce5;
            border-radius: 6px;
            font-size: 15px;
        }

        input:focus, select:focus {
            outline: none;
            border-color: #263b58;
        }

        button {
            width: 100%;
            padding: 13px;
            background: #263b58;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 16px;
            cursor: pointer;
            margin-top: 10px;
        }

        button:hover {
            background: #354f73;
        }

        .error {
            background: #ffe5e5;
            color: #b42318;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .success {
            background: #e4f7e9;
            color: #16733a;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 15px;
        }

        .login-link {
            text-align: center;
            margin-top: 20px;
        }

        a {
            color: #263b58;
            font-weight: bold;
        }
    </style>
</head>

<body>

<div class="container">

    <h1>Student Registration</h1>

    <p class="subtitle">Create your Smart Mess account</p>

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

        <div class="form-group">
            <label>Full Name *</label>
            <input type="text" name="full_name"
                   value="<?php echo htmlspecialchars($_POST["full_name"] ?? ""); ?>"
                   required>
        </div>

        <div class="form-group">
            <label>Email Address *</label>
            <input type="email" name="email"
                   value="<?php echo htmlspecialchars($_POST["email"] ?? ""); ?>"
                   required>
        </div>

        <div class="form-group">
            <label>Password *</label>
            <input type="password" name="password"
                   minlength="8" required>
        </div>

        <div class="form-group">
            <label>Enrollment Number *</label>
            <input type="text" name="enrollment_no"
                   value="<?php echo htmlspecialchars($_POST["enrollment_no"] ?? ""); ?>"
                   required>
        </div>

        <div class="form-group">
            <label>College *</label>
            <select name="college_id" required>
                <option value="">Select College</option>

                <?php while ($college = $colleges->fetch_assoc()): ?>
                    <option value="<?php echo $college["college_id"]; ?>"
                        <?php echo (($_POST["college_id"] ?? "") == $college["college_id"]) ? "selected" : ""; ?>>
                        <?php echo htmlspecialchars($college["college_name"]); ?>
                    </option>
                <?php endwhile; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Department *</label>
            <input type="text" name="department"
                   value="<?php echo htmlspecialchars($_POST["department"] ?? ""); ?>"
                   placeholder="e.g. Information Technology"
                   required>
        </div>

        <div class="form-group">
            <label>Admission Year *</label>
            <input type="number" name="admission_year"
                   min="2000" max="2100"
                   value="<?php echo htmlspecialchars($_POST["admission_year"] ?? ""); ?>"
                   required>
        </div>

        <div class="form-group">
            <label>Current Semester *</label>
            <select name="semester" required>
                <option value="">Select Semester</option>
                <?php for ($i = 1; $i <= 8; $i++): ?>
                    <option value="<?php echo $i; ?>"
                        <?php echo (($_POST["semester"] ?? "") == $i) ? "selected" : ""; ?>>
                        Semester <?php echo $i; ?>
                    </option>
                <?php endfor; ?>
            </select>
        </div>

        <div class="form-group">
            <label>Batch</label>
            <input type="text" name="batch"
                   value="<?php echo htmlspecialchars($_POST["batch"] ?? ""); ?>"
                   placeholder="e.g. 2025">
        </div>

        <button type="submit">Create Account</button>

    </form>

    <div class="login-link">
        Already registered?
        <a href="../index.php">Login Here</a>
    </div>

</div>

</body>
</html>
