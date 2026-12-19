
<?php
session_start();
require_once __DIR__ . "/db.php";

// Only logged-in students can access this dashboard
if (
    !isset($_SESSION["student_id"]) ||
    ($_SESSION["student_role"] ?? "") !== "Student"
) {
    header("Location: student_login.php");
    exit;
}

// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// Get the logged-in student's own information
$student_id = (int) $_SESSION["student_id"];

$stmt = $conn->prepare(
    "SELECT id, htin, surname, given_name, other_name,
            level_of_study, programme, intake, set_name,
            phone_number, email
     FROM students
     WHERE id = ?
     LIMIT 1"
);

if (!$stmt) {
    die("Unable to load student information.");
}

$stmt->bind_param("i", $student_id);
$stmt->execute();

$result = $stmt->get_result();
$student = $result->fetch_assoc();

$stmt->close();

if (!$student) {
    $_SESSION = [];
    session_destroy();

    header("Location: student_login.php");
    exit;
}

$firstName = $student["given_name"];
$fullName = trim(
    $student["given_name"] . " " .
    ($student["other_name"] ?? "") . " " .
    $student["surname"]
);

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Dashboard - Lubega Institute</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f5f7;
    color: #333;
}

/* Header */
.header {
    background: #69001f;
    color: white;
    padding: 20px 30px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.header h2 {
    margin: 0 0 7px;
}

.header p {
    margin: 0;
    font-size: 12px;
    letter-spacing: 1px;
}

.logout {
    background: #087a35;
    color: white;
    padding: 11px 20px;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
}

.logout:hover {
    background: #065d29;
}

/* Main content */
.container {
    max-width: 1200px;
    margin: 30px auto;
    padding: 0 20px;
}

/* Welcome section */
.welcome {
    background: white;
    padding: 30px;
    border-radius: 9px;
    border-left: 6px solid #087a35;
    box-shadow: 0 3px 12px rgba(0,0,0,0.06);
    margin-bottom: 25px;
}

.welcome h1 {
    color: #69001f;
    margin: 0 0 12px;
    font-size: 28px;
}

.welcome p {
    margin: 0;
    color: #666;
    line-height: 1.6;
}

/* Student information */
.section-title {
    color: #69001f;
    margin: 30px 0 15px;
}

.profile {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 15px;
}

.profile-item {
    background: white;
    padding: 18px;
    border-radius: 7px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.profile-item small {
    display: block;
    color: #777;
    margin-bottom: 8px;
}

.profile-item strong {
    color: #69001f;
    font-size: 15px;
    overflow-wrap: anywhere;
}

/* Dashboard menu */
.menu {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
}

.menu-card {
    background: white;
    padding: 23px;
    border-radius: 8px;
    border-bottom: 4px solid #087a35;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    text-decoration: none;
    color: #333;
    transition: 0.2s;
}

.menu-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 5px 14px rgba(0,0,0,0.12);
}

.menu-card h3 {
    color: #69001f;
    margin: 0 0 10px;
    font-size: 18px;
}

.menu-card p {
    color: #666;
    font-size: 13px;
    line-height: 1.5;
    margin: 0;
}

.footer {
    text-align: center;
    padding: 25px;
    margin-top: 40px;
    background: white;
    color: #777;
    font-size: 13px;
}

@media (max-width: 600px) {
    .header {
        padding: 20px;
    }

    .welcome {
        padding: 22px;
    }

    .welcome h1 {
        font-size: 23px;
    }
}
</style>
</head>

<body>

<header class="header">

    <div>
        <h2>LUBEGA INSTITUTE</h2>
        <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
    </div>

    <a href="logout.php" class="logout">LOGOUT</a>

</header>

<main class="container">

    <section class="welcome">

        <h1>Welcome, <?php echo e($firstName); ?>!</h1>

        <p>
            Welcome to your personal student portal.
            You can access your academic information,
            financial records and other student services here.
        </p>

    </section>

    <h2 class="section-title">MY STUDENT INFORMATION</h2>

    <section class="profile">

        <div class="profile-item">
            <small>Full Name</small>
            <strong><?php echo e($fullName); ?></strong>
        </div>

        <div class="profile-item">
            <small>HTIN Number</small>
            <strong><?php echo e($student["htin"]); ?></strong>
        </div>

        <div class="profile-item">
            <small>Level of Study</small>
            <strong><?php echo e($student["level_of_study"]); ?></strong>
        </div>

        <div class="profile-item">
            <small>Programme</small>
            <strong><?php echo e($student["programme"]); ?></strong>
        </div>

        <div class="profile-item">
            <small>Intake</small>
            <strong><?php echo e($student["intake"]); ?></strong>
        </div>

        <div class="profile-item">
            <small>Set</small>
            <strong><?php echo e($student["set_name"]); ?></strong>
        </div>

    </section>

    <h2 class="section-title">MY STUDENT SERVICES</h2>

    <section class="menu">

        <a href="student_profile.php" class="menu-card">
            <h3>My Profile</h3>
            <p>View your personal and registration information.</p>
        </a>

        <a href="student_results.php" class="menu-card">
            <h3>My Results</h3>
            <p>View your examination results and grades.</p>
        </a>

        <a href="student_fees.php" class="menu-card">
            <h3>My Fees</h3>
            <p>View your programme fees and payment records.</p>
        </a>

        <a href="student_timetable.php" class="menu-card">
            <h3>My Timetable</h3>
            <p>View your class timetable and schedules.</p>
        </a>

        <a href="student_placement.php" class="menu-card">
            <h3>My Clinical Placement</h3>
            <p>View your hospital, ward and clinical placement details.</p>
        </a>

        <a href="student_announcements.php" class="menu-card">
            <h3>Announcements</h3>
            <p>Read important school announcements and updates.</p>
        </a>

    </section>

</main>

<footer class="footer">
    &copy; <?php echo date("Y"); ?> Lubega Institute.
    All Rights Reserved.
</footer>

</body>
</html>
