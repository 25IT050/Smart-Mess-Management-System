
<?php
require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("admin");

$university_id = $_SESSION['university_id'];
$college_id = $_SESSION['college_id'] ?? 0;

// Fetch college information
$collegeQuery = $conn->prepare(
    "SELECT college_name FROM colleges
     WHERE college_id = ? AND university_id = ?"
);
$collegeQuery->bind_param("ii", $college_id, $university_id);
$collegeQuery->execute();
$college = $collegeQuery->get_result()->fetch_assoc();

if (!$college) {
    die("College information not found.");
}

// Count students
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM students
     WHERE EXISTS (
         SELECT 1 FROM users u
         WHERE u.user_id = students.user_id
         AND u.college_id = ?
     )"
);
$stmt->bind_param("i", $college_id);
$stmt->execute();
$total_students = $stmt->get_result()->fetch_assoc()['total'];

// Count complaints
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM complaints
     WHERE college_id = ?"
);
$stmt->bind_param("i", $college_id);
$stmt->execute();
$total_complaints = $stmt->get_result()->fetch_assoc()['total'];

// Pending complaints
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM complaints
     WHERE college_id = ? AND status = 'pending'"
);
$stmt->bind_param("i", $college_id);
$stmt->execute();
$pending_complaints = $stmt->get_result()->fetch_assoc()['total'];

// Count meal bookings
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM meal_bookings
     WHERE college_id = ?"
);
$stmt->bind_param("i", $college_id);
$stmt->execute();
$total_bookings = $stmt->get_result()->fetch_assoc()['total'];

// Count announcements
$stmt = $conn->prepare(
    "SELECT COUNT(*) AS total
     FROM announcements
     WHERE college_id = ?"
);
$stmt->bind_param("i", $college_id);
$stmt->execute();
$total_announcements = $stmt->get_result()->fetch_assoc()['total'];

?>

<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f6f8;
        }

        .sidebar {
            width: 240px;
            height: 100vh;
            background: #263b35;
            color: white;
            position: fixed;
            padding: 25px 18px;
        }

        .sidebar h2 {
            margin-bottom: 35px;
        }

        .sidebar a {
            display: block;
            color: white;
            text-decoration: none;
            padding: 13px;
            margin-bottom: 8px;
            border-radius: 6px;
        }

        .sidebar a:hover {
            background: #3e6255;
        }

        .main {
            margin-left: 240px;
            padding: 30px;
        }

        .header {
            background: white;
            padding: 22px;
            border-radius: 10px;
            margin-bottom: 25px;
        }

        .cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
            gap: 20px;
        }

        .card {
            background: white;
            padding: 25px;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }

        .card h3 {
            color: #555;
            font-size: 15px;
        }

        .number {
            font-size: 30px;
            font-weight: bold;
            color: #287a65;
        }

        .welcome {
            color: #666;
        }

        @media(max-width: 700px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main {
                margin-left: 0;
                padding: 15px;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">

    <h2>Admin Panel</h2>

    <a href="dashboard.php">Dashboard</a>
    <a href="students.php">Manage Students</a>
    <a href="complaints.php">Manage Complaints</a>
    <a href="bookings.php">Meal Bookings</a>
    <a href="announcements.php">Announcements</a>
    <a href="../logout.php">Logout</a>

</div>

<div class="main">

    <div class="header">

        <h2>Welcome, <?= htmlspecialchars($_SESSION['full_name']) ?>!</h2>

        <p class="welcome">
            <?= htmlspecialchars($college['college_name']) ?> |
            Admin Dashboard
        </p>

    </div>

    <h2>Dashboard Overview</h2>

    <div class="cards">

        <div class="card">
            <h3>Total Students</h3>
            <div class="number"><?= $total_students ?></div>
        </div>

        <div class="card">
            <h3>Total Complaints</h3>
            <div class="number"><?= $total_complaints ?></div>
        </div>

        <div class="card">
            <h3>Pending Complaints</h3>
            <div class="number"><?= $pending_complaints ?></div>
        </div>

        <div class="card">
            <h3>Total Meal Bookings</h3>
            <div class="number"><?= $total_bookings ?></div>
        </div>

        <div class="card">
            <h3>Announcements</h3>
            <div class="number"><?= $total_announcements ?></div>
        </div>

    </div>

</div>

</body>
</html>
