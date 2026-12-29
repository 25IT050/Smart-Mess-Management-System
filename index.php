
<?php

require_once "config/database.php";
require_once "config/auth.php";

$error = "";

if (isLoggedIn()) {

    if (hasRole("owner")) {
        header("Location: owner/dashboard.php");
        exit;
    } elseif (hasRole("contractor")) {
        header("Location: contractor/dashboard.php");
        exit;
    } elseif (hasRole("admin")) {
        header("Location: admin/dashboard.php");
        exit;
    } elseif (hasRole("student")) {
        header("Location: student/dashboard.php");
        exit;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $password = $_POST["password"] ?? "";

    if ($email === "" || $password === "") {

        $error = "Please enter email and password.";

    } else {

        $stmt = $conn->prepare(
            "SELECT user_id, university_id, full_name,
                    email, password, role
             FROM users
             WHERE email = ? AND status = 'active'
             LIMIT 1"
        );

        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {

            if (password_verify($password, $user["password"])) {

                session_regenerate_id(true);

                $_SESSION["user_id"] = $user["user_id"];
                $_SESSION["full_name"] = $user["full_name"];
                $_SESSION["email"] = $user["email"];
                $_SESSION["role"] = $user["role"];
                $_SESSION["university_id"] = $user["university_id"];

                if ($user["role"] === "owner") {
                    header("Location: owner/dashboard.php");
                    exit;
                } elseif ($user["role"] === "contractor") {
                    header("Location: contractor/dashboard.php");
                    exit;
                } elseif ($user["role"] === "admin") {
                    header("Location: admin/dashboard.php");
                    exit;
                } elseif ($user["role"] === "student") {
                    header("Location: student/dashboard.php");
                    exit;
                } else {
                    $error = "Invalid user role.";
                }

            } else {
                $error = "Invalid email or password.";
            }

        } else {
            $error = "Invalid email or password.";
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

<title>Smart Mess | Home</title>

<style>

* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
}

body {
    font-family: Arial, sans-serif;
    background: #f7f8f5;
    color: #26352f;
}

.navbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 20px 8%;
    background: white;
    box-shadow: 0 2px 10px rgba(0,0,0,0.05);
}

.logo {
    font-size: 27px;
    font-weight: bold;
    color: #287a65;
}

.nav-links a {
    text-decoration: none;
    color: #26352f;
    margin-left: 25px;
    font-weight: bold;
}

.hero {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 40px;
    padding: 75px 8%;
    flex-wrap: wrap;
}

.hero-content {
    flex: 1;
    min-width: 280px;
}

.hero-content h1 {
    font-size: 48px;
    margin-bottom: 20px;
    line-height: 1.2;
}

.hero-content h1 span {
    color: #287a65;
}

.hero-content p {
    color: #66736d;
    line-height: 1.8;
    margin-bottom: 25px;
    font-size: 17px;
}

.hero-image {
    flex: 1;
    min-width: 280px;
}

.hero-image img {
    width: 100%;
    border-radius: 18px;
    height: 340px;
    object-fit: cover;
}

.btn {
    display: inline-block;
    padding: 13px 25px;
    background: #287a65;
    color: white;
    text-decoration: none;
    border-radius: 7px;
    margin-right: 10px;
    font-weight: bold;
}

.btn:hover {
    background: #1e5e4d;
}

.btn-outline {
    background: white;
    color: #287a65;
    border: 1px solid #287a65;
}

.features {
    padding: 55px 8%;
    background: white;
    text-align: center;
}

.features h2 {
    font-size: 30px;
    margin-bottom: 35px;
}

.feature-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 22px;
}

.feature {
    background: #f7f8f5;
    padding: 28px 20px;
    border-radius: 12px;
}

.feature h3 {
    color: #287a65;
    margin-bottom: 12px;
}

.feature p {
    color: #66736d;
    line-height: 1.6;
}

.login-section {
    padding: 65px 20px;
    background: #eaf2ed;
}

.login-box {
    max-width: 430px;
    margin: auto;
    background: white;
    padding: 35px;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0,0,0,0.06);
}

.login-box h2 {
    text-align: center;
    margin-bottom: 10px;
}

.login-box .subtitle {
    text-align: center;
    color: #777;
    margin-bottom: 25px;
}

label {
    display: block;
    margin: 15px 0 7px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 6px;
}

.login-box button {
    width: 100%;
    padding: 13px;
    background: #287a65;
    color: white;
    border: none;
    border-radius: 6px;
    margin-top: 22px;
    cursor: pointer;
    font-size: 16px;
}

.error {
    color: #c0392b;
    background: #fdecea;
    padding: 10px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.register-link {
    text-align: center;
    margin-top: 20px;
}

.register-link a {
    color: #287a65;
    font-weight: bold;
}

footer {
    background: #263b35;
    color: white;
    padding: 25px;
    text-align: center;
}

@media(max-width: 650px) {

    .navbar {
        flex-direction: column;
        gap: 15px;
    }

    .nav-links a {
        margin: 8px;
    }

    .hero-content h1 {
        font-size: 36px;
    }

}

</style>

</head>

<body>

<!-- Navigation -->

<nav class="navbar">

    <div class="logo">Smart Mess</div>

    <div class="nav-links">
        <a href="#home">Home</a>
        <a href="#features">Features</a>
        <a href="#login">Login</a>
    </div>

</nav>

<!-- Hero Section -->

<section class="hero" id="home">

    <div class="hero-content">

        <h1>
            Smart Management,
            <span>Better Meals.</span>
        </h1>

        <p>
            A complete digital mess management system
            for students and mess contractors.

            Manage daily menus, meal bookings,
            feedback, complaints and mess services
            from one platform.
        </p>

        <a href="#login" class="btn">Login Now</a>

        <a href="student/register.php" class="btn btn-outline">
            Student Register
        </a>

    </div>

    <div class="hero-image">

        <img
            src="https://images.unsplash.com/photo-1547592180-85f173990554?w=900"
            alt="Fresh food"
        >

    </div>

</section>

<!-- Features -->

<section class="features" id="features">

    <h2>Our Features</h2>

    <div class="feature-grid">

        <div class="feature">
            <h3>🍽 Menu Management</h3>
            <p>View and manage daily breakfast, lunch and dinner menus.</p>
        </div>

        <div class="feature">
            <h3>📅 Meal Booking</h3>
            <p>Students can confirm their daily meal requirements.</p>
        </div>

        <div class="feature">
            <h3>⭐ Feedback</h3>
            <p>Submit anonymous feedback to improve food quality.</p>
        </div>

        <div class="feature">
            <h3>📝 Complaints</h3>
            <p>Submit complaints and check their status.</p>
        </div>

        <div class="feature">
            <h3>💳 Fee Management</h3>
            <p>View semester fees and payment records.</p>
        </div>

        <div class="feature">
            <h3>📢 Announcements</h3>
            <p>Receive important mess announcements.</p>
        </div>

    </div>

</section>

<!-- Login Section -->

<section class="login-section" id="login">

    <div class="login-box">

        <h2>Welcome Back!</h2>

        <p class="subtitle">
            Login to your Smart Mess account
        </p>

        <?php if ($error !== ""): ?>

            <p class="error">
                <?= htmlspecialchars($error) ?>
            </p>

        <?php endif; ?>

        <form method="POST" action="">

            <label>Email Address</label>

            <input
                type="email"
                name="email"
                placeholder="Enter your email"
                required
            >

            <label>Password</label>

            <input
                type="password"
                name="password"
                placeholder="Enter your password"
                required
            >

            <button type="submit">
                Login
            </button>

        </form>

        <div class="register-link">

            New Student?
            <a href="student/register.php">Create Account</a>

        </div>

    </div>

</section>

<!-- Footer -->

<footer>

    <h3>Smart Mess Management System</h3>

    <p>Making mess management simple and efficient.</p>

    <p>© 2026 Smart Mess. All Rights Reserved.</p>

</footer>

</body>
</html>
