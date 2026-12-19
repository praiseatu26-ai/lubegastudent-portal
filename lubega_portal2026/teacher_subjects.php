
<?php
session_start();
require_once __DIR__ . "/db.php";

// Only logged-in Teachers are allowed
if (
    empty($_SESSION["staff_id"]) ||
    !isset($_SESSION["staff_role"]) ||
    $_SESSION["staff_role"] !== "Teacher"
) {
    header("Location: staff_login.php");
    exit;
}

$teacherName = $_SESSION["staff_name"] ?? "Teacher";

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$sql = "
    SELECT
        c.id,
        c.level_of_study,
        c.programme,
        c.code,
        c.course_name,
        COALESCE(s.student_count, 0) AS student_count,
        COALESCE(s.set_names, '') AS set_names
    FROM courses c
    LEFT JOIN (
        SELECT
            level_of_study,
            programme,
            COUNT(*) AS student_count,
            GROUP_CONCAT(
                DISTINCT set_name
                ORDER BY set_name
                SEPARATOR ', '
            ) AS set_names
        FROM students
        GROUP BY level_of_study, programme
    ) s
      ON s.level_of_study = c.level_of_study
     AND s.programme = c.programme
    ORDER BY c.level_of_study, c.programme, c.course_name
";

$result = $conn->query($sql);
$totalCourses = $result->num_rows;
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Teacher Subjects - Lubega Institute</title>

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

.header {
    background: #650d24;
    color: white;
    padding: 22px;
}

.header h1 {
    margin: 0 0 8px;
}

.header p {
    margin: 5px 0;
}

.container {
    max-width: 1200px;
    margin: auto;
    padding: 25px;
}

.back {
    display: inline-block;
    background: #168044;
    color: white;
    text-decoration: none;
    padding: 11px 18px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.summary {
    background: white;
    padding: 20px;
    border-left: 5px solid #168044;
    border-radius: 7px;
    margin-bottom: 22px;
}

.summary h2 {
    color: #650d24;
    margin: 0 0 8px;
}

.table-wrap {
    overflow-x: auto;
    background: white;
    border-radius: 8px;
    padding: 15px;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th {
    background: #650d24;
    color: white;
    padding: 13px;
    text-align: left;
}

td {
    padding: 13px;
    border-bottom: 1px solid #ddd;
}

tr:hover {
    background: #f2f8f4;
}

.count {
    background: #e5f4e9;
    color: #168044;
    padding: 6px 10px;
    border-radius: 5px;
    font-weight: bold;
}

.empty {
    background: white;
    padding: 25px;
    border-radius: 7px;
    text-align: center;
    color: #650d24;
}

@media(max-width: 600px) {
    .container {
        padding: 12px;
    }
}
</style>
</head>

<body>

<div class="header">
    <h1>Available Subjects and Programmes</h1>
    <p>Welcome, <?php echo e($teacherName); ?></p>
    <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
</div>

<div class="container">

    <a href="teacher_dashboard.php" class="back">
        Back to Teacher Dashboard
    </a>

    <div class="summary">
        <h2>Subject Overview</h2>
        <p>
            Total registered courses:
            <strong><?php echo $totalCourses; ?></strong>
        </p>
        <p>
            All available courses are displayed here.
            Teachers can view subjects across programmes and levels.
        </p>
    </div>

    <?php if ($totalCourses > 0): ?>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Level</th>
                    <th>Programme</th>
                    <th>Course Code</th>
                    <th>Subject Name</th>
                    <th>Students</th>
                    <th>Sets</th>
                </tr>
            </thead>

            <tbody>
            <?php $number = 1; ?>

            <?php while ($course = $result->fetch_assoc()): ?>
                <tr>
                    <td><?php echo $number++; ?></td>
                    <td><?php echo e($course["level_of_study"]); ?></td>
                    <td><?php echo e($course["programme"]); ?></td>
                    <td><?php echo e($course["code"]); ?></td>
                    <td><?php echo e($course["course_name"]); ?></td>
                    <td>
                        <span class="count">
                            <?php echo (int)$course["student_count"]; ?>
                        </span>
                    </td>
                    <td>
                        <?php
                        echo e($course["set_names"] ?: "No set registered");
                        ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <?php else: ?>

    <div class="empty">
        <h3>No courses have been registered yet.</h3>
        <p>Please contact the Academic Registrar to register courses.</p>
    </div>

    <?php endif; ?>

</div>

</body>
</html>
