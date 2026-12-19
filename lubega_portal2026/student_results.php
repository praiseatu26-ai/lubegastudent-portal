
<?php
session_start();
require_once __DIR__ . "/db.php";

// Protect the page: students only
if (
    !isset($_SESSION["student_id"]) ||
    ($_SESSION["student_role"] ?? "") !== "Student"
) {
    header("Location: student_login.php");
    exit;
}

header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

$student_id = (int)$_SESSION["student_id"];
$student_name = $_SESSION["student_name"] ?? "Student";

// Retrieve only this student's results
$stmt = $conn->prepare(
    "SELECT course_code, subject, percentage_score,
            grade_point, alpha_grade
     FROM results
     WHERE student_id = ?
     ORDER BY id DESC"
);

if (!$stmt) {
    die("Unable to load results. Please try again later.");
}

$stmt->bind_param("i", $student_id);
$stmt->execute();

$results = $stmt->get_result();

$total_results = $results->num_rows;

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Results - Lubega Institute</title>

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

.header-links {
    display: flex;
    gap: 10px;
}

.header-links a {
    text-decoration: none;
    color: white;
    padding: 11px 17px;
    border-radius: 5px;
    font-weight: bold;
    font-size: 13px;
}

.dashboard-link {
    background: #087a35;
}

.logout {
    background: #444;
}

.container {
    max-width: 1150px;
    margin: 35px auto;
    padding: 0 20px;
}

.page-title {
    color: #69001f;
    margin-bottom: 8px;
}

.intro {
    color: #666;
    line-height: 1.6;
    margin-bottom: 25px;
}

.summary {
    background: white;
    padding: 22px;
    border-radius: 8px;
    border-left: 5px solid #087a35;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.summary h3 {
    color: #69001f;
    margin: 0 0 8px;
}

.summary strong {
    color: #087a35;
    font-size: 24px;
}

.panel {
    background: white;
    padding: 23px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
    margin-bottom: 25px;
}

.panel h2 {
    color: #69001f;
    margin-top: 0;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 650px;
    border-collapse: collapse;
}

th, td {
    padding: 13px;
    border: 1px solid #ddd;
    text-align: left;
}

th {
    background: #69001f;
    color: white;
}

tr:nth-child(even) {
    background: #f7f7f7;
}

.grade {
    font-weight: bold;
    color: #087a35;
}

.empty {
    padding: 25px;
    text-align: center;
    color: #777;
    background: #f8f8f8;
    border-radius: 6px;
    line-height: 1.6;
}

.grading-scale {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(130px, 1fr));
    gap: 12px;
}

.grade-item {
    background: #f8f8f8;
    border-left: 3px solid #087a35;
    padding: 13px;
    border-radius: 5px;
    font-size: 13px;
}

.grade-item strong {
    display: block;
    color: #69001f;
    margin-bottom: 5px;
}

.notice {
    background: #eef8f1;
    border-left: 4px solid #087a35;
    padding: 15px;
    margin-top: 20px;
    border-radius: 4px;
    color: #245b37;
    font-size: 13px;
    line-height: 1.5;
}

.footer {
    text-align: center;
    padding: 25px;
    margin-top: 40px;
    background: white;
    color: #777;
    font-size: 13px;
}

@media(max-width: 600px) {
    .header {
        padding: 20px;
    }

    .panel {
        padding: 15px;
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

    <div class="header-links">

        <a href="student_dashboard.php" class="dashboard-link">
            DASHBOARD
        </a>

        <a href="logout.php" class="logout">
            LOGOUT
        </a>

    </div>

</header>

<main class="container">

    <h1 class="page-title">MY EXAMINATION RESULTS</h1>

    <p class="intro">
        Welcome, <?php echo e($student_name); ?>.
        Below are your examination results.
    </p>

    <section class="summary">

        <h3>My Results Summary</h3>

        <strong><?php echo $total_results; ?></strong>

        <p>Total results available in your account.</p>

    </section>

    <section class="panel">

        <h2>My Academic Results</h2>

        <?php if ($total_results > 0): ?>

            <div class="table-wrap">

                <table>

                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Course Code</th>
                            <th>Subject</th>
                            <th>Marks (%)</th>
                            <th>Grade Point</th>
                            <th>Alpha Grade</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $number = 1;

                    while ($row = $results->fetch_assoc()):
                    ?>

                        <tr>

                            <td><?php echo $number++; ?></td>

                            <td><?php echo e($row["course_code"]); ?></td>

                            <td><?php echo e($row["subject"]); ?></td>

                            <td><?php echo e($row["percentage_score"]); ?></td>

                            <td><?php echo e($row["grade_point"]); ?></td>

                            <td class="grade">
                                <?php echo e($row["alpha_grade"]); ?>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                    </tbody>

                </table>

            </div>

        <?php else: ?>

            <div class="empty">
                <strong>No examination results available yet.</strong>
                <p>
                    Your results will appear here after they have
                    been entered by your teacher or the authorised
                    academic department.
                </p>
            </div>

        <?php endif; ?>

    </section>

    <section class="panel">

        <h2>Official Lubega Grading Scale</h2>

        <div class="grading-scale">

            <div class="grade-item">
                <strong>A - 5.0</strong>
                80–100 marks
            </div>

            <div class="grade-item">
                <strong>B+ - 4.5</strong>
                75–79 marks
            </div>

            <div class="grade-item">
                <strong>B - 4.0</strong>
                70–74 marks
            </div>

            <div class="grade-item">
                <strong>C+ - 3.5</strong>
                65–69 marks
            </div>

            <div class="grade-item">
                <strong>C - 3.0</strong>
                60–64 marks
            </div>

            <div class="grade-item">
                <strong>D+ - 2.5</strong>
                55–59 marks
            </div>

            <div class="grade-item">
                <strong>D - 2.0</strong>
                50–54 marks
            </div>

            <div class="grade-item">
                <strong>F - 0.0</strong>
                0–49 marks
            </div>

        </div>

        <div class="notice">
            These results are retrieved using your student account.
            Other students cannot access your results through this page.
            For any correction, please contact the Academic Registrar.
        </div>

    </section>

</main>

<footer class="footer">
    &copy; <?php echo date("Y"); ?> Lubega Institute.
    All Rights Reserved.
</footer>

</body>
</html>

<?php
$stmt->close();
?>

