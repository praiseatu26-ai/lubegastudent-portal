
<?php
session_start();
require_once __DIR__ . "/db.php";

// Only Super Admin and Admin can access this dashboard
if (
    !isset($_SESSION["staff_id"]) ||
    !isset($_SESSION["staff_role"]) ||
    !in_array($_SESSION["staff_role"], ["Super Admin", "Admin"], true)
) {
    header("Location: staff_login.php");
    exit;
}

$role = $_SESSION["staff_role"];
$staffName = $_SESSION["staff_name"] ?? "Administrator";

// Count saved records
function getCount($conn, $table) {
    $allowedTables = ["students", "courses", "timetable"];

    if (!in_array($table, $allowedTables, true)) {
        return 0;
    }

    $result = $conn->query("SELECT COUNT(*) AS total FROM `$table`");

    if ($result) {
        return (int)$result->fetch_assoc()["total"];
    }

    return 0;
}

$studentCount = getCount($conn, "students");
$courseCount = getCount($conn, "courses");
$timetableCount = getCount($conn, "timetable");

// All portal sections and dashboards
$menu = [
    "Dashboard" => "index.php",
    "Students" => "students.php",
    "Results" => "results.php",
    "Courses" => "courses.php",
    "Timetable" => "timetable.php",
    "Programme Fees" => "programme_fees.php",
    "Student Payments" => "student_payments.php",
    "Accounts Dashboard" => "accounts_dashboard.php",
    "Clinical Placement" => "clinical_placement.php",
    "Clinical Officer Dashboard" => "clinical_officer_dashboard.php",
    "Announcements" => "announcements.php",
    "User Management" => "user_management.php",
    "Academic Registrar Dashboard" => "academic_registrar.php",
    "IT Department Dashboard" => "it_teacher_dashboard.php",
    "Teacher Dashboard" => "teacher_dashboard.php",
    "Logout" => "logout.php"
];

$quickLinks = [
    "Students" => [
        "description" => "Register, view and manage student records.",
        "file" => "students.php"
    ],
    "Results" => [
        "description" => "Manage examination marks and student results.",
        "file" => "results.php"
    ],
    "Courses" => [
        "description" => "Manage courses and programmes.",
        "file" => "courses.php"
    ],
    "Timetable" => [
        "description" => "Create and manage class timetables.",
        "file" => "timetable.php"
    ],
    "Accounts Dashboard" => [
        "description" => "Manage institute finances and student payments.",
        "file" => "accounts_dashboard.php"
    ],
    "Clinical Placement" => [
        "description" => "Manage student clinical placements.",
        "file" => "clinical_placement.php"
    ],
    "User Management" => [
        "description" => "Manage staff accounts and portal users.",
        "file" => "user_management.php"
    ],
    "Academic Registrar Dashboard" => [
        "description" => "Access academic administration.",
        "file" => "academic_registrar.php"
    ],
    "IT Department Dashboard" => [
        "description" => "Access IT and student account management.",
        "file" => "it_teacher_dashboard.php"
    ],
    "Teacher Dashboard" => [
        "description" => "Access examination and marks management.",
        "file" => "teacher_dashboard.php"
    ],
    "Clinical Officer Dashboard" => [
        "description" => "Access clinical placement administration.",
        "file" => "clinical_officer_dashboard.php"
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Super Admin Dashboard - Lubega Institute</title>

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
    width: 260px;
    height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: #650d24;
    padding: 22px 15px;
    color: white;
    overflow-y: auto;
}

.sidebar h2 {
    text-align: center;
    font-size: 20px;
    margin-bottom: 25px;
    line-height: 1.5;
}

.sidebar .user-role {
    text-align: center;
    color: #e7d9dd;
    font-size: 13px;
    margin-bottom: 22px;
}

.sidebar a {
    display: block;
    padding: 12px;
    margin-bottom: 7px;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-size: 13px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #168044;
}

.sidebar a.logout {
    background: #8b1e35;
    margin-top: 18px;
}

.main {
    margin-left: 260px;
    padding: 25px;
}

.topbar {
    background: white;
    padding: 22px;
    border-radius: 8px;
    border-left: 6px solid #168044;
    margin-bottom: 25px;
}

.topbar h1 {
    color: #650d24;
    margin: 0 0 8px;
}

.topbar p {
    margin: 5px 0;
    color: #666;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 8px;
    border-bottom: 5px solid #168044;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.stat-card h3 {
    color: #650d24;
    margin-top: 0;
    font-size: 16px;
}

.number {
    color: #168044;
    font-size: 32px;
    font-weight: bold;
}

.section-title {
    color: #650d24;
    margin-bottom: 18px;
}

.quick-links {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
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
    font-size: 16px;
}

.quick-card p {
    color: #666;
    font-size: 14px;
    line-height: 1.5;
}

.quick-card a {
    display: inline-block;
    background: #168044;
    color: white;
    text-decoration: none;
    padding: 11px 15px;
    border-radius: 5px;
    margin-top: 8px;
    font-size: 13px;
}

.quick-card a:hover {
    background: #106333;
}

.coming-soon {
    color: #777;
    font-size: 13px;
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

    <h2>LUBEGA INSTITUTE</h2>

    <div class="user-role">
        <?php echo htmlspecialchars($role); ?>
    </div>

    <?php foreach ($menu as $name => $file): ?>

        <?php if (is_file(__DIR__ . "/" . $file)): ?>

            <a
                href="<?php echo htmlspecialchars($file); ?>"
                class="<?php echo $file === "index.php" ? "active" : ""; ?> <?php echo $file === "logout.php" ? "logout" : ""; ?>"
            >
                <?php echo htmlspecialchars($name); ?>
            </a>

        <?php else: ?>

            <a href="#" onclick="return false;"
               style="opacity:0.55; cursor:not-allowed;">
                <?php echo htmlspecialchars($name); ?> - Coming Soon
            </a>

        <?php endif; ?>

    <?php endforeach; ?>

</div>

<div class="main">

    <div class="topbar">

        <h1>
            <?php echo $role === "Super Admin"
                ? "Super Admin Dashboard"
                : "Admin Dashboard"; ?>
        </h1>

        <p>
            Welcome,
            <?php echo htmlspecialchars($staffName); ?>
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

        <div class="stat-card">
            <h3>Timetable Entries</h3>
            <div class="number">
                <?php echo $timetableCount; ?>
            </div>
        </div>

    </div>

    <h2 class="section-title">All Portal Departments and Services</h2>

    <div class="quick-links">

        <?php foreach ($quickLinks as $name => $item): ?>

            <div class="quick-card">

                <h3><?php echo htmlspecialchars($name); ?></h3>

                <p>
                    <?php echo htmlspecialchars($item["description"]); ?>
                </p>

                <?php if (is_file(__DIR__ . "/" . $item["file"])): ?>

                    <a href="<?php echo htmlspecialchars($item["file"]); ?>">
                        Open <?php echo htmlspecialchars($name); ?>
                    </a>

                <?php else: ?>

                    <span class="coming-soon">Page not yet available</span>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

        <div class="quick-card">
            <h3>Programme Fees</h3>
            <p>Set and manage fees for different programmes and intakes.</p>

            <?php if (is_file(__DIR__ . "/programme_fees.php")): ?>
                <a href="programme_fees.php">Manage Programme Fees</a>
            <?php else: ?>
                <span class="coming-soon">Page not yet available</span>
            <?php endif; ?>
        </div>

        <div class="quick-card">
            <h3>Student Payments</h3>
            <p>View and manage student payment records.</p>

            <?php if (is_file(__DIR__ . "/student_payments.php")): ?>
                <a href="student_payments.php">Manage Payments</a>
            <?php else: ?>
                <span class="coming-soon">Page not yet available</span>
            <?php endif; ?>
        </div>

    </div>

</div>

</body>
</html>
