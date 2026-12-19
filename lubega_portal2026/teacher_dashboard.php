
<?php
session_start();
require_once __DIR__ . "/db.php";

if (
    empty($_SESSION["staff_id"]) ||
    !isset($_SESSION["staff_role"]) ||
    $_SESSION["staff_role"] !== "Teacher"
) {
    header("Location: staff_login.php");
    exit;
}

$teacherName = $_SESSION["staff_name"] ?? "Teacher";
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Teacher Dashboard - Lubega Institute</title>

<style>
* { box-sizing: border-box; }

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
    margin-bottom: 35px;
}

.sidebar a {
    display: block;
    padding: 14px;
    margin-bottom: 8px;
    color: white;
    text-decoration: none;
    border-radius: 6px;
}

.sidebar a.active,
.sidebar a:hover {
    background: #168044;
}

.main {
    margin-left: 250px;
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
    margin: 0 0 10px;
}

.topbar p {
    margin: 6px 0;
    color: #666;
}

.section-title {
    color: #650d24;
    margin: 25px 0 18px;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 20px;
}

.card {
    background: white;
    padding: 24px;
    border-radius: 8px;
    border-bottom: 5px solid #168044;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.card h3 {
    color: #650d24;
    margin-top: 0;
}

.card p {
    color: #555;
    line-height: 1.6;
}

.card a {
    display: inline-block;
    background: #168044;
    color: white;
    padding: 11px 15px;
    border-radius: 5px;
    text-decoration: none;
    margin-top: 10px;
}

.card a:hover {
    background: #106535;
}

.status {
    display: inline-block;
    padding: 7px 11px;
    background: #e8f5ec;
    color: #168044;
    border-radius: 5px;
    font-size: 13px;
}

.notice {
    background: white;
    padding: 20px;
    border-left: 5px solid #650d24;
    border-radius: 6px;
    margin-top: 25px;
    line-height: 1.6;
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

    <a href="teacher_dashboard.php" class="active">Dashboard</a>
    <a href="logout.php">Logout</a>
</div>

<div class="main">

    <div class="topbar">
        <h1>Teacher Dashboard</h1>

        <p>
            Welcome,
            <?php echo htmlspecialchars($teacherName); ?>
        </p>

        <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
    </div>

    <h2 class="section-title">Examination Management</h2>

    <div class="cards">

        <!-- SUBJECTS, PROGRAMMES AND CLASSES -->
        <div class="card">
            <h3>Subjects, Programmes and Classes</h3>
            <p>
                View registered subjects, course codes,
                programmes, levels and student sets.
            </p>
            <a href="teacher_subjects.php">Open Module</a>
        </div>

        <!-- ENTER STUDENTS' MARKS -->
        <div class="card">
            <h3>Enter Students' Marks</h3>
            <p>
                Enter examination marks manually for
                students.
            </p>
            <a href="teacher_marks.php">Open Module</a>
        </div>

        <!-- UPLOAD EXCEL MARKS -->
        <div class="card">
            <h3>Upload Excel Marks</h3>
            <p>
                Upload examination marks using an Excel
                spreadsheet.
            </p>
            <span class="status">Under Development</span>
        </div>

        <!-- PUBLISH RESULTS -->
        <div class="card">
            <h3>Review and Publish Results</h3>
            <p>
                Review recorded student marks, check grades,
                and publish results so students can view them.
            </p>
            <a href="teacher_publish_results.php">
                Review and Publish
            </a>
        </div>

    </div>

    <div class="notice">
        <strong>Important:</strong>
        Students will only be able to view their own
        published results.
    </div>

</div>

</body>
</html>
