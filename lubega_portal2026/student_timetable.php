
<?php
session_start();
require_once __DIR__ . "/db.php";

/* PROTECT STUDENT PAGE */
if (
    !isset($_SESSION["student_id"]) ||
    ($_SESSION["student_role"] ?? "") !== "Student"
) {
    header("Location: student_login.php");
    exit;
}

$student_id = (int)$_SESSION["student_id"];

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

/* GET LOGGED-IN STUDENT DETAILS */
$stmt = $conn->prepare(
    "SELECT id, surname, given_name, other_name,
            htin, level_of_study, programme, intake, set_name
     FROM students
     WHERE id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    session_destroy();
    header("Location: student_login.php");
    exit;
}

/* GET ONLY THIS STUDENT'S LEVEL AND SET TIMETABLE */
$stmt = $conn->prepare(
    "SELECT level_of_study, class_day, time_slot,
            subject, lecturer, set_name
     FROM timetable
     WHERE level_of_study = ?
       AND set_name = ?
     ORDER BY
        FIELD(class_day,
            'Monday',
            'Tuesday',
            'Wednesday',
            'Thursday',
            'Friday',
            'Saturday',
            'Sunday'
        ),
        time_slot ASC"
);

$stmt->bind_param(
    "ss",
    $student["level_of_study"],
    $student["set_name"]
);

$stmt->execute();
$records = $stmt->get_result();

$student_name = trim(
    $student["surname"] . " " .
    $student["given_name"] . " " .
    ($student["other_name"] ?? "")
);
?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Timetable | Lubega Students Portal</title>

<style>

* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f5f3;
    color: #333;
}

header {
    background: #650b24;
    color: white;
    padding: 25px;
}

header h1 {
    margin: 0 0 8px;
}

header p {
    margin: 5px 0;
}

.container {
    max-width: 1100px;
    margin: 25px auto;
    padding: 0 18px;
}

.back {
    display: inline-block;
    margin-top: 15px;
    padding: 11px 16px;
    background: #087b43;
    color: white;
    text-decoration: none;
    border-radius: 5px;
}

.card {
    background: white;
    padding: 24px;
    margin-bottom: 23px;
    border-radius: 9px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.06);
}

h2 {
    color: #650b24;
    margin-top: 0;
}

.student-details p {
    margin: 9px 0;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 650px;
    border-collapse: collapse;
}

th {
    background: #650b24;
    color: white;
    padding: 14px;
    text-align: left;
}

td {
    padding: 13px;
    border-bottom: 1px solid #ddd;
}

tr:hover {
    background: #f7f7f7;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #666;
}

.day-heading {
    color: #087b43;
    margin-top: 25px;
}

@media(max-width: 650px) {
    header h1 {
        font-size: 22px;
    }

    .card {
        padding: 16px;
    }
}

</style>

</head>

<body>

<header>

    <h1>LUBEGA STUDENTS PORTAL</h1>

    <p>MY CLASS TIMETABLE</p>

    <p>ENTER TO LEARN, GO FORTH TO SERVE</p>

    <a href="student_dashboard.php" class="back">
        Back to Student Dashboard
    </a>

</header>

<div class="container">

    <div class="card student-details">

        <h2>My Class Details</h2>

        <p>
            <strong>Student Name:</strong>
            <?= clean($student_name) ?>
        </p>

        <p>
            <strong>HTIN:</strong>
            <?= clean($student["htin"]) ?>
        </p>

        <p>
            <strong>Level of Study:</strong>
            <?= clean($student["level_of_study"]) ?>
        </p>

        <p>
            <strong>Programme:</strong>
            <?= clean($student["programme"]) ?>
        </p>

        <p>
            <strong>Intake:</strong>
            <?= clean($student["intake"]) ?>
        </p>

        <p>
            <strong>Set:</strong>
            <?= clean($student["set_name"]) ?>
        </p>

    </div>

    <div class="card">

        <h2>My Weekly Timetable</h2>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Day</th>
                        <th>Time</th>
                        <th>Subject</th>
                        <th>Lecturer</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($records->num_rows > 0): ?>

                    <?php $number = 1; ?>

                    <?php while ($row = $records->fetch_assoc()): ?>

                        <tr>
                            <td><?= $number++ ?></td>

                            <td>
                                <?= clean($row["class_day"]) ?>
                            </td>

                            <td>
                                <?= clean($row["time_slot"]) ?>
                            </td>

                            <td>
                                <?= clean($row["subject"]) ?>
                            </td>

                            <td>
                                <?= clean($row["lecturer"]) ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="5" class="empty">
                            No timetable has been published for your
                            level of study and set yet. Please contact
                            the Academic Registrar.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>

</body>
</html>
