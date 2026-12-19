
<?php
session_start();
require_once __DIR__ . "/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (
    empty($_SESSION["staff_id"]) ||
    ($_SESSION["staff_role"] ?? "") !== "Teacher"
) {
    header("Location: staff_login.php");
    exit;
}

$teacherName = $_SESSION["staff_name"] ?? "Teacher";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

/* PUBLISH INDIVIDUAL RESULT OR ALL DRAFT RESULTS */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        if (
            !hash_equals(
                $_SESSION["csrf_token"],
                $_POST["csrf_token"] ?? ""
            )
        ) {
            throw new Exception("Invalid request. Please refresh the page.");
        }

        $action = $_POST["action"] ?? "";

        if ($action === "publish_one") {
            $result_id = (int)($_POST["result_id"] ?? 0);

            if ($result_id <= 0) {
                throw new Exception("Invalid result selected.");
            }

            $stmt = $conn->prepare("
                UPDATE results
                SET status = 'Published'
                WHERE id = ? AND status = 'Draft'
            ");

            $stmt->bind_param("i", $result_id);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $message = "Result published successfully. The student can now view it.";
            } else {
                $message = "This result was already published or was not found.";
            }
        }

        elseif ($action === "publish_all") {
            $stmt = $conn->prepare("
                UPDATE results
                SET status = 'Published'
                WHERE status = 'Draft'
            ");

            $stmt->execute();

            $publishedCount = $stmt->affected_rows;

            $message = $publishedCount .
                " draft result(s) published successfully. Students can now view them.";
        }

        else {
            throw new Exception("Unknown action.");
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

/* SEARCH RESULTS */
$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $searchTerm = "%" . $search . "%";

    $stmt = $conn->prepare("
        SELECT
            r.id,
            r.student_id,
            r.course_code,
            r.subject,
            r.percentage_score,
            r.grade_point,
            r.alpha_grade,
            r.status,
            s.htin,
            s.surname,
            s.given_name,
            s.other_name
        FROM results r
        INNER JOIN students s ON s.id = r.student_id
        WHERE
            s.surname LIKE ?
            OR s.given_name LIKE ?
            OR s.other_name LIKE ?
            OR s.htin LIKE ?
            OR r.course_code LIKE ?
            OR r.subject LIKE ?
        ORDER BY r.id DESC
    ");

    $stmt->bind_param(
        "ssssss",
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm,
        $searchTerm
    );

    $stmt->execute();
    $results = $stmt->get_result();

} else {
    $results = $conn->query("
        SELECT
            r.id,
            r.student_id,
            r.course_code,
            r.subject,
            r.percentage_score,
            r.grade_point,
            r.alpha_grade,
            r.status,
            s.htin,
            s.surname,
            s.given_name,
            s.other_name
        FROM results r
        INNER JOIN students s ON s.id = r.student_id
        ORDER BY r.id DESC
    ");
}

/* COUNT DRAFT AND PUBLISHED RESULTS */
$countResult = $conn->query("
    SELECT
        SUM(CASE WHEN status = 'Draft' THEN 1 ELSE 0 END) AS draft_count,
        SUM(CASE WHEN status = 'Published' THEN 1 ELSE 0 END) AS published_count
    FROM results
");

$counts = $countResult->fetch_assoc();

$draftCount = (int)($counts["draft_count"] ?? 0);
$publishedCount = (int)($counts["published_count"] ?? 0);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Review and Publish Results</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 20px;
    font-family: Arial, sans-serif;
    background: #f4f6f5;
    color: #333;
}

.container {
    max-width: 1400px;
    margin: auto;
}

.header {
    background: #650d24;
    color: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 25px;
}

.header h1 {
    margin: 0 0 10px;
}

.header p {
    margin: 5px 0;
}

.dashboard-link {
    display: inline-block;
    margin-top: 15px;
    background: #168044;
    color: white;
    padding: 11px 16px;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
}

.dashboard-link:hover {
    background: #106535;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 20px;
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 8px;
    border-left: 5px solid #168044;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
}

.card h3 {
    color: #650d24;
    margin-top: 0;
}

.card .number {
    font-size: 30px;
    font-weight: bold;
    color: #168044;
}

.panel {
    background: white;
    padding: 22px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
    margin-bottom: 25px;
}

.panel h2 {
    color: #650d24;
    margin-top: 0;
}

.message {
    background: #e2f5e8;
    color: #126535;
    padding: 14px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.error {
    background: #f8dddd;
    color: #9b1c1c;
    padding: 14px;
    border-radius: 5px;
    margin-bottom: 20px;
}

.search-form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}

.search-form input {
    flex: 1;
    min-width: 220px;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

button {
    border: none;
    cursor: pointer;
    padding: 11px 15px;
    border-radius: 5px;
    font-size: 14px;
    font-weight: bold;
}

.search-btn {
    background: #650d24;
    color: white;
}

.publish-all-btn {
    background: #168044;
    color: white;
    margin-bottom: 20px;
}

.publish-btn {
    background: #168044;
    color: white;
}

.published-label {
    display: inline-block;
    background: #e2f5e8;
    color: #126535;
    padding: 7px 10px;
    border-radius: 5px;
    font-weight: bold;
}

.draft-label {
    display: inline-block;
    background: #fff1d6;
    color: #9a6500;
    padding: 7px 10px;
    border-radius: 5px;
    font-weight: bold;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 1100px;
    border-collapse: collapse;
}

th, td {
    padding: 12px;
    border: 1px solid #ddd;
    text-align: left;
}

th {
    background: #650d24;
    color: white;
}

tr:nth-child(even) {
    background: #f8f8f8;
}

.no-results {
    padding: 20px;
    text-align: center;
    color: #777;
}

@media(max-width:700px) {
    body {
        padding: 10px;
    }

    .panel {
        padding: 15px;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>Review and Publish Results</h1>

        <p>
            Lubega Institute of Nursing and Health Professionals
        </p>

        <p>
            Welcome, <?= htmlspecialchars($teacherName, ENT_QUOTES, "UTF-8") ?>
        </p>

        <a href="teacher_dashboard.php" class="dashboard-link">
            &#8592; Back to Teacher Dashboard
        </a>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= htmlspecialchars($message, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
        </div>
    <?php endif; ?>

    <div class="cards">

        <div class="card">
            <h3>Draft Results</h3>
            <div class="number"><?= $draftCount ?></div>
            <p>Results waiting to be published.</p>
        </div>

        <div class="card">
            <h3>Published Results</h3>
            <div class="number"><?= $publishedCount ?></div>
            <p>Results already available to students.</p>
        </div>

    </div>

    <div class="panel">

        <h2>Recorded Student Marks</h2>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Search student name, HTIN, course or course code..."
                value="<?= htmlspecialchars($search, ENT_QUOTES, "UTF-8") ?>"
            >

            <button type="submit" class="search-btn">
                Search
            </button>

            <a href="teacher_publish_results.php" class="dashboard-link"
               style="margin-top:0;">
                Clear Search
            </a>

        </form>

        <?php if ($draftCount > 0): ?>

            <form method="POST"
                  onsubmit="return confirm('Are you sure you want to publish ALL draft results? Students will be able to view their results.');">

                <input type="hidden" name="csrf_token"
                       value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

                <input type="hidden" name="action" value="publish_all">

                <button type="submit" class="publish-all-btn">
                    Publish All Draft Results (<?= $draftCount ?>)
                </button>

            </form>

        <?php endif; ?>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>#</th>
                        <th>Student Name</th>
                        <th>HTIN</th>
                        <th>Course Code</th>
                        <th>Subject</th>
                        <th>Score</th>
                        <th>Grade Point</th>
                        <th>Grade</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($results->num_rows > 0): ?>

                    <?php $counter = 1; ?>

                    <?php while ($row = $results->fetch_assoc()): ?>

                        <tr>

                            <td><?= $counter++ ?></td>

                            <td>
                                <?= htmlspecialchars(
                                    trim(
                                        $row["surname"] . " " .
                                        $row["given_name"] . " " .
                                        ($row["other_name"] ?? "")
                                    ),
                                    ENT_QUOTES,
                                    "UTF-8"
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["htin"] ?? "", ENT_QUOTES, "UTF-8") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["course_code"] ?? "", ENT_QUOTES, "UTF-8") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["subject"] ?? "", ENT_QUOTES, "UTF-8") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["percentage_score"] ?? "", ENT_QUOTES, "UTF-8") ?>%
                            </td>

                            <td>
                                <?= htmlspecialchars($row["grade_point"] ?? "", ENT_QUOTES, "UTF-8") ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row["alpha_grade"] ?? "", ENT_QUOTES, "UTF-8") ?>
                            </td>

                            <td>

                                <?php if ($row["status"] === "Published"): ?>

                                    <span class="published-label">
                                        Published
                                    </span>

                                <?php else: ?>

                                    <span class="draft-label">
                                        Draft
                                    </span>

                                <?php endif; ?>

                            </td>

                            <td>

                                <?php if ($row["status"] === "Draft"): ?>

                                    <form method="POST"
                                          onsubmit="return confirm('Publish this student result?');">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= htmlspecialchars($_SESSION["csrf_token"], ENT_QUOTES, "UTF-8") ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="publish_one">

                                        <input type="hidden"
                                               name="result_id"
                                               value="<?= (int)$row["id"] ?>">

                                        <button type="submit" class="publish-btn">
                                            Publish
                                        </button>

                                    </form>

                                <?php else: ?>

                                    <span class="published-label">
                                        Already Published
                                    </span>

                                <?php endif; ?>

                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10" class="no-results">
                            No recorded marks found.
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
