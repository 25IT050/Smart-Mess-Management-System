
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("student");

$user_id = $_SESSION["user_id"];

// Get student details
$stmt = $conn->prepare("
    SELECT u.full_name, u.email, s.enrollment_no,
           s.department, s.current_semester, c.college_name
    FROM users u
    JOIN students s ON u.user_id = s.user_id
    LEFT JOIN colleges c ON u.college_id = c.college_id
    WHERE u.user_id = ?
");

$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$student = $result->fetch_assoc();

if (!$student) {
    die("Student profile not found. Please contact the administrator.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard | Smart Mess</title>

    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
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

        .navbar h2 {
            font-size: 23px;
        }

        .logout {
            background: #e45b5b;
            color: white;
            padding: 10px 18px;
            text-decoration: none;
            border-radius: 6px;
        }

        .container {
            width: 90%;
            max-width: 1150px;
            margin: 35px auto;
        }

        .welcome {
            margin-bottom: 25px;
        }

        .welcome h1 {
            font-size: 28px;
            margin-bottom: 8px;
        }

        .profile {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 30px;
            box-shadow: 0 2px 10px #0000000c;
        }

        .profile h3 {
            margin-bottom: 15px;
            color: #263b58;
        }

        .profile-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .profile-item {
            background: #f4f6fb;
            padding: 13px;
            border-radius: 7px;
        }

        .profile-item strong {
            display: block;
            font-size: 13px;
            color: #718096;
            margin-bottom: 6px;
        }

        .section-title {
            margin-bottom: 18px;
            color: #263b58;
        }

        .dashboard-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            text-decoration: none;
            color: #263238;
            box-shadow: 0 2px 10px #0000000c;
            transition: 0.2s;
            border: 1px solid #edf0f5;
        }

        .card:hover {
            transform: translateY(-4px);
            box-shadow: 0 5px 18px #00000018;
        }

        .card .icon {
            font-size: 30px;
            margin-bottom: 15px;
        }

        .card h3 {
            margin-bottom: 9px;
            color: #263b58;
        }

        .card p {
            color: #718096;
            font-size: 14px;
            line-height: 1.5;
        }

        footer {
            text-align: center;
            padding: 25px;
            margin-top: 40px;
            color: #718096;
        }

        @media(max-width: 600px) {
            .navbar {
                padding: 17px 5%;
            }

            .navbar h2 {
                font-size: 18px;
            }

            .welcome h1 {
                font-size: 23px;
            }
        }
    </style>
</head>

<body>

<header class="navbar">
    <h2>Smart Mess</h2>
    <a href="../logout.php" class="logout">Logout</a>
</header>

<main class="container">

    <section class="welcome">
        <h1>Welcome, <?php echo htmlspecialchars($student["full_name"]); ?>!</h1>
        <p>Manage your mess activities from your dashboard.</p>
    </section>

    <section class="profile">
        <h3>Student Information</h3>

        <div class="profile-grid">

            <div class="profile-item">
                <strong>Enrollment Number</strong>
                <?php echo htmlspecialchars($student["enrollment_no"]); ?>
            </div>

            <div class="profile-item">
                <strong>Department</strong>
                <?php echo htmlspecialchars($student["department"]); ?>
            </div>

            <div class="profile-item">
                <strong>Semester</strong>
                <?php echo htmlspecialchars($student["current_semester"] ?? "Not updated"); ?>
            </div>

            <div class="profile-item">
                <strong>College</strong>
                <?php echo htmlspecialchars($student["college_name"] ?? "Not assigned"); ?>
            </div>

        </div>
    </section>

    <h2 class="section-title">Student Services</h2>

    <section class="dashboard-grid">

        <a href="meal_booking.php" class="card">
            <div class="icon">🍽️</div>
            <h3>Meal Booking</h3>
            <p>Book breakfast, lunch and dinner for your preferred dates.</p>
        </a>

        <a href="view_menu.php" class="card">
            <div class="icon">📋</div>
            <h3>View Menu</h3>
            <p>Check daily meals and upcoming mess menus.</p>
        </a>

        <a href="feedback.php" class="card">
            <div class="icon">⭐</div>
            <h3>Weekly Feedback</h3>
            <p>Share your feedback about food quality and mess services.</p>
        </a>

        <a href="complaints.php" class="card">
            <div class="icon">📝</div>
            <h3>Complaints</h3>
            <p>Submit complaints and check their status.</p>
        </a>

        <a href="fees.php" class="card">
            <div class="icon">💳</div>
            <h3>Semester Fees</h3>
            <p>View your semester mess fee details.</p>
        </a>

        <a href="payment_history.php" class="card">
            <div class="icon">📄</div>
            <h3>Payment History</h3>
            <p>View your previous payment records.</p>
        </a>

        <a href="announcements.php" class="card">
            <div class="icon">📢</div>
            <h3>Announcements</h3>
            <p>Read important mess announcements.</p>
        </a>

    </section>

</main>

<footer>
    Smart Mess Management System
</footer>

</body>
</html>
