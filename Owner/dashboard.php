
<?php

require_once "../config/database.php";
require_once "../config/auth.php";

requireRole("owner");

// Get total colleges
$collegeResult = $conn->query(
    "SELECT COUNT(*) AS total FROM colleges"
);
$collegeCount = $collegeResult->fetch_assoc()['total'];

// Get total admins
$adminResult = $conn->query(
    "SELECT COUNT(*) AS total FROM users WHERE role = 'admin'"
);
$adminCount = $adminResult->fetch_assoc()['total'];

// Get college list
$colleges = $conn->query(
    "SELECT college_name, college_code, status, created_at
     FROM colleges ORDER BY college_id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Owner Dashboard | Smart Mess</title>
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body>

<header class="topbar">
    <h2>Smart <span>Mess</span></h2>
    <div>
        Welcome, <?php echo htmlspecialchars($_SESSION['full_name']); ?>
        <a href="logout.php" class="logout">Logout</a>
    </div>
</header>

<main class="container">

    <section class="welcome">
        <h1>Owner Dashboard</h1>
        <p>Manage colleges and their mess management systems.</p>
    </section>

    <section class="stats">

        <div class="stat-card orange">
            <h3>Total Colleges</h3>
            <h1><?php echo $collegeCount; ?></h1>
            <p>Registered colleges</p>
        </div>

        <div class="stat-card green">
            <h3>Total Admins</h3>
            <h1><?php echo $adminCount; ?></h1>
            <p>College administrators</p>
        </div>

    </section>

    <section class="actions">
        <h2>Manage Your Platform</h2>

        <a href="add_college.php" class="action-card">
            <span>＋</span>
            <h3>Register College</h3>
            <p>Add a new college to Smart Mess.</p>
        </a>
    </section>

    <section class="college-section">
        <h2>Registered Colleges</h2>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>College Name</th>
                        <th>College Code</th>
                        <th>Status</th>
                        <th>Registration Date</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($colleges && $colleges->num_rows > 0): ?>
                    <?php while ($college = $colleges->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($college['college_name']); ?></td>
                        <td><?php echo htmlspecialchars($college['college_code']); ?></td>
                        <td><?php echo htmlspecialchars($college['status']); ?></td>
                        <td><?php echo htmlspecialchars($college['created_at']); ?></td>
                    </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4">No colleges registered yet.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

</main>

</body>
</html>
