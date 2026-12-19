
<?php
session_start();
require_once __DIR__ . "/db.php";

// Allow Super Admin and IT Teacher
if (
    !isset($_SESSION["staff_id"]) ||
    !in_array($_SESSION["staff_role"] ?? "", ["Super Admin", "IT Teacher"], true)
) {
    header("Location: staff_login.php");
    exit;
}

$role = $_SESSION["staff_role"];
$staffName = $_SESSION["staff_name"] ?? "IT Department";

// Count registered students
$studentCount = 0;
$result = $conn->query("SELECT COUNT(*) AS total FROM students");

if ($result) {
    $studentCount = (int)$result->fetch_assoc()["total"];
}

// Count teacher accounts
$teacherCount = 0;
$tableCheck = $conn->query("SHOW TABLES LIKE 'staff_accounts'");

if ($tableCheck && $tableCheck->num_rows > 0) {
    $teacherResult = $conn->query(
        "SELECT COUNT(*) AS total
         FROM staff_accounts
         WHERE role = 'Teacher'"
    );

    if ($teacherResult) {
        $teacherCount = (int)$teacherResult->fetch_assoc()["total"];
    }
}

// Count student login accounts
$studentAccountCount = 0;
$studentTableCheck = $conn->query("SHOW TABLES LIKE 'student_accounts'");

if ($studentTableCheck && $studentTableCheck->num_rows > 0) {
    $accountResult = $conn->query(
        "SELECT COUNT(*) AS total FROM student_accounts"
    );

    if ($accountResult) {
        $studentAccountCount = (int)$accountResult->fetch_assoc()["total"];
    }
}

// IT Department services
$services = [
    [
        "title" => "Student Registration",
        "description" => "Register new students and update existing student information.",
        "file" => "students.php",
        "button" => "Open Student Registration"
    ],
    [
        "title" => "Student Login Accounts",
        "description" => "Create login accounts for registered students.",
        "file" => "create_student_account.php",
        "button" => "Create Student Accounts"
    ],
    [
        "title" => "Teacher Accounts",
        "description" => "Create individual teacher accounts for examination marks management.",
        "file" => "create_teacher_account.php",
        "button" => "Manage Teacher Accounts"
    ],
    [
        "title" => "Teacher Dashboard",
        "description" => "Access the teacher marks entry and results management area.",
        "file" => "teacher_dashboard.php",
        "button" => "Open Teacher Dashboard"
    ],
    [
        "title" => "Student Records",
        "description" => "View and update registered student information.",
        "file" => "students.php",
        "button" => "View Student Records"
    ],
    [
        "title" => "User Management",
        "description" => "Access portal user and staff account management.",
        "file" => "user_management.php",
        "button" => "Open User Management"
    ]
];
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>IT Department Dashboard - Lubega Institute</title>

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
    min-height: 100vh;
    position: fixed;
    top: 0;
    left: 0;
    background: #650d24;
    padding: 25px 15px;
    color: white;
    overflow-y: auto;
}

.sidebar h2 {
    text-align: center;
    font-size: 21px;
    margin-bottom: 10px;
    line-height: 1.5;
}

.sidebar .role {
    text-align: center;
    color: #e7d9dd;
    font-size: 13px;
    margin-bottom: 30px;
}

.sidebar a {
    display: block;
    padding: 13px;
    margin-bottom: 8px;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #168044;
}

.sidebar a.logout {
    background: #8b1e35;
    margin-top: 20px;
}

.main {
    margin-left: 260px;
    padding: 25px;
}

.topbar {
    background: white;
    padding: 24px;
    border-radius: 8px;
    border-left: 6px solid #168044;
    margin-bottom: 25px;
}

.topbar h1 {
    color: #650d24;
    margin: 0 0 10px;
}

.topbar p {
    margin: 6px 0;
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
    padding: 24px;
    border-radius: 8px;
    border-bottom: 5px solid #168044;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.stat-card h3 {
    color: #650d24;
    margin-top: 0;
    font-size: 15px;
}

.number {
    font-size: 32px;
    font-weight: bold;
    color: #168044;
}

.section-title {
    color: #650d24;
    margin-bottom: 18px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 20px;
}

.card {
    background: white;
    padding: 23px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    border-top: 3px solid #168044;
}

.card h3 {
    color: #650d24;
    margin-top: 0;
    font-size: 17px;
}

.card p {
    line-height: 1.6;
    color: #555;
    min-height: 65px;
    font-size: 14px;
}

.card a {
    display: inline-block;
    background: #168044;
    color: white;
    text-decoration: none;
    padding: 11px 15px;
    border-radius: 5px;
    margin-top: 8px;
    font-size: 13px;
}

.card a:hover {
    background: #106333;
}

.coming-soon {
    display: inline-block;
    color: #777;
    margin-top: 10px;
    font-size: 13px;
}

.footer {
    margin-top: 35px;
    padding: 20px;
    text-align: center;
    color: #777;
    font-size: 13px;
}

@media (max-width: 700px) {
    .sidebar {
        width: 100%;
        min-height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }

    .card p {
        min-height: auto;
    }
}
</style>
</head>

<body>

<div class="sidebar">

    <h2>LUBEGA INSTITUTE</h2>

    <div class="role">
        <?php echo htmlspecialchars($role); ?>
    </div>

    <a href="it_teacher_dashboard.php" class="active">
        Dashboard
    </a>

    <a href="students.php">
        Register Students
    </a>

    <?php if (is_file(__DIR__ . "/create_student_account.php")): ?>
        <a href="create_student_account.php">
            Create Student Accounts
        </a>
    <?php endif; ?>

    <?php if (is_file(__DIR__ . "/create_teacher_account.php")): ?>
        <a href="create_teacher_account.php">
            Create Teacher Accounts
        </a>
    <?php endif; ?>

    <a href="teacher_dashboard.php">
        Teacher Dashboard
    </a>

    <?php if ($role === "Super Admin"): ?>
        <a href="index.php">
            Main Admin Dashboard
        </a>
    <?php endif; ?>

    <a href="logout.php" class="logout">
        Logout
    </a>

</div>

<div class="main">

    <div class="topbar">

        <h1>IT Department Dashboard</h1>

        <p>
            Welcome,
            <?php echo htmlspecialchars($staffName); ?>
        </p>

        <p>ENTER TO LEARN, GO FORTH TO SERVE</p>

    </div>

    <div class="stats">

        <div class="stat-card">
            <h3>Total Registered Students</h3>
            <div class="number">
                <?php echo $studentCount; ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Total Student Accounts</h3>
            <div class="number">
                <?php echo $studentAccountCount; ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Total Teacher Accounts</h3>
            <div class="number">
                <?php echo $teacherCount; ?>
            </div>
        </div>

    </div>

    <h2 class="section-title">IT Department Services</h2>

    <div class="cards">

        <?php foreach ($services as $service): ?>

            <div class="card">

                <h3>
                    <?php echo htmlspecialchars($service["title"]); ?>
                </h3>

                <p>
                    <?php echo htmlspecialchars($service["description"]); ?>
                </p>

                <?php if (is_file(__DIR__ . "/" . $service["file"])): ?>

                    <a href="<?php echo htmlspecialchars($service["file"]); ?>">
                        <?php echo htmlspecialchars($service["button"]); ?>
                    </a>

                <?php else: ?>

                    <span class="coming-soon">
                        Page not yet created
                    </span>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    </div>

    <div class="footer">
        Lubega Institute of Nursing and Health Professionals
    </div>

</div>

</body>
</html>
