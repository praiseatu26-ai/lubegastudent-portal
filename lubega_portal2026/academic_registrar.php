
<?php
session_start();
require_once __DIR__ . "/db.php";

// Check Academic Registrar login
$role = $_SESSION["staff_role"] ?? "";

if (
    empty($_SESSION["staff_id"]) ||
    !in_array($role, ["Academic Registrar", "Super Admin"], true)
) {
    header("Location: staff_login.php");
    exit;
}

$staffName = $_SESSION["staff_name"] ?? "Academic Registrar";

// Get total students
$studentCount = 0;
$result = $conn->query("SELECT COUNT(*) AS total FROM students");

if ($result) {
    $studentCount = (int)$result->fetch_assoc()["total"];
}

// Get total courses
$courseCount = 0;
$result = $conn->query("SELECT COUNT(*) AS total FROM courses");

if ($result) {
    $courseCount = (int)$result->fetch_assoc()["total"];
}

// Registrar menu
$menu = [
    "Dashboard" => "academic_registrar.php",
    "Students" => "students.php",
    "Courses" => "courses.php",
    "Timetable" => "timetable.php",
    "Results" => "results.php"
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Academic Registrar Dashboard</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f5;
    color: #333;
}

.sidebar {
    width: 250px;
    min-height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: #650d24;
    padding: 25px 15px;
    color: white;
}

.sidebar h2 {
    text-align: center;
    font-size: 21px;
    margin-bottom: 12px;
}

.sidebar .motto {
    text-align: center;
    font-size: 11px;
    line-height: 1.5;
    margin-bottom: 30px;
}

.sidebar a {
    display: block;
    padding: 14px;
    margin-bottom: 8px;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-size: 15px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #168044;
}

.sidebar .logout {
    background: #168044;
    margin-top: 30px;
    text-align: center;
}

.sidebar .logout:hover {
    background: #106333;
}

.main {
    margin-left: 250px;
    padding: 25px;
}

.topbar {
    background: white;
    padding: 20px;
    border-radius: 8px;
    border-left: 6px solid #168044;
    margin-bottom: 25px;
}

.topbar h1 {
    color: #650d24;
    margin: 0 0 8px;
}

.topbar p {
    margin: 0;
    color: #666;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 8px;
    border-bottom: 5px solid #168044;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.stat-card h3 {
    color: #650d24;
    margin-top: 0;
}

.stat-card .number {
    font-size: 32px;
    font-weight: bold;
    color: #168044;
}

.section-title {
    color: #650d24;
    margin-bottom: 18px;
}

.quick-links {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 18px;
}

.quick-card {
    background: white;
    padding: 22px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.quick-card h3 {
    color: #650d24;
    margin-top: 0;
}

.quick-card a {
    display: inline-block;
    background: #168044;
    color: white;
    text-decoration: none;
    padding: 10px 18px;
    border-radius: 5px;
    margin-top: 8px;
}

.quick-card a:hover {
    background: #106333;
}

@media (max-width: 700px) {
    .sidebar {
        width: 100%;
        min-height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
    }
}
</style>
</head>

<body>

<div class="sidebar">

    <h2>LUBEGA INSTITUTE</h2>

    <div class="motto">
        ENTER TO LEARN,<br>
        GO FORTH TO SERVE
    </div>

    <?php foreach ($menu as $name => $file): ?>

        <a href="<?php echo htmlspecialchars($file); ?>"
           class="<?php echo $file === "academic_registrar.php" ? "active" : ""; ?>">

            <?php echo htmlspecialchars($name); ?>

        </a>

    <?php endforeach; ?>

    <a href="logout.php" class="logout"
       onclick="return confirm('Are you sure you want to logout?');">
        Logout
    </a>

</div>

<div class="main">

    <div class="topbar">

        <h1>Academic Registrar Dashboard</h1>

        <p>
            Welcome, <?php echo htmlspecialchars($staffName); ?>
        </p>

        <p>ENTER TO LEARN, GO FORTH TO SERVE</p>

    </div>

    <div class="stats">

        <div class="stat-card">
            <h3>Total Students</h3>

            <div class="number">
                <?php echo $studentCount; ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Total Courses</h3>

            <div class="number">
                <?php echo $courseCount; ?>
            </div>
        </div>

    </div>

    <h2 class="section-title">Quick Access</h2>

    <div class="quick-links">

        <div class="quick-card">
            <h3>Students</h3>
            <a href="students.php">Open Students</a>
        </div>

        <div class="quick-card">
            <h3>Courses</h3>
            <a href="courses.php">Open Courses</a>
        </div>

        <div class="quick-card">
            <h3>Timetable</h3>
            <a href="timetable.php">Open Timetable</a>
        </div>

        <div class="quick-card">
            <h3>Results</h3>
            <a href="results.php">Open Results</a>
        </div>

    </div>

</div>

</body>
</html>
