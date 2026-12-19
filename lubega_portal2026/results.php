
<?php
session_start();
require_once __DIR__ . "/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ACCESS CONTROL
if (
    empty($_SESSION["staff_id"]) ||
    !in_array(
        $_SESSION["staff_role"] ?? "",
        ["Super Admin", "Admin", "Academic Registrar"],
        true
    )
) {
    header("Location: staff_login.php");
    exit;
}

$role = $_SESSION["staff_role"];
$dashboardLink = ($role === "Academic Registrar")
    ? "academic_registrar.php"
    : "index.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function clean($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

// OFFICIAL LUBEGA GRADING SCALE
function calculateGrade($score) {
    if ($score < 50) return ["point" => 0.0, "grade" => "F"];
    if ($score < 55) return ["point" => 2.0, "grade" => "D"];
    if ($score < 60) return ["point" => 2.5, "grade" => "D+"];
    if ($score < 65) return ["point" => 3.0, "grade" => "C"];
    if ($score < 70) return ["point" => 3.5, "grade" => "C+"];
    if ($score < 75) return ["point" => 4.0, "grade" => "B"];
    if ($score < 80) return ["point" => 4.5, "grade" => "B+"];
    return ["point" => 5.0, "grade" => "A"];
}

$message = "";
$error = "";
$edit_result = null;

// SAVE OR UPDATE RESULT
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        empty($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please refresh the page.";

    } else {

        $student_id = (int)($_POST["student_id"] ?? 0);
        $course_code = strtoupper(trim($_POST["course_code"] ?? ""));
        $subject = trim($_POST["subject"] ?? "");
        $score = filter_var(
            $_POST["percentage_score"] ?? null,
            FILTER_VALIDATE_FLOAT
        );
        $result_id = (int)($_POST["result_id"] ?? 0);

        if (
            $student_id <= 0 ||
            $course_code === "" ||
            $subject === "" ||
            $score === false ||
            $score < 0 ||
            $score > 100
        ) {
            $error = "Please select a student, complete all fields and enter a score between 0 and 100.";

        } else {

            $check = $conn->prepare(
                "SELECT id FROM students WHERE id = ?"
            );
            $check->bind_param("i", $student_id);
            $check->execute();

            $studentExists = $check->get_result()->num_rows > 0;
            $check->close();

            if (!$studentExists) {
                $error = "The selected student could not be found.";

            } else {

                $grade = calculateGrade((float)$score);
                $percentage = (float)$score;
                $point = (float)$grade["point"];
                $alpha = $grade["grade"];

                try {

                    if ($result_id > 0) {

                        $stmt = $conn->prepare(
                            "UPDATE results
                             SET student_id = ?,
                                 course_code = ?,
                                 subject = ?,
                                 percentage_score = ?,
                                 grade_point = ?,
                                 alpha_grade = ?
                             WHERE id = ?"
                        );

                        $stmt->bind_param(
                            "issddsi",
                            $student_id,
                            $course_code,
                            $subject,
                            $percentage,
                            $point,
                            $alpha,
                            $result_id
                        );

                        $stmt->execute();
                        $stmt->close();

                        header("Location: results.php?updated=1");
                        exit;

                    } else {

                        $stmt = $conn->prepare(
                            "INSERT INTO results
                             (student_id, course_code, subject,
                              percentage_score, grade_point, alpha_grade)
                             VALUES (?, ?, ?, ?, ?, ?)"
                        );

                        $stmt->bind_param(
                            "issdds",
                            $student_id,
                            $course_code,
                            $subject,
                            $percentage,
                            $point,
                            $alpha
                        );

                        $stmt->execute();
                        $stmt->close();

                        header("Location: results.php?saved=1");
                        exit;
                    }

                } catch (Throwable $e) {
                    $error = "Could not save the result. Please check the details and try again.";
                }
            }
        }
    }
}

// DELETE RESULT
if (isset($_GET["delete"])) {

    $token = $_GET["token"] ?? "";

    if (
        $token !== "" &&
        hash_equals($_SESSION["csrf_token"], $token)
    ) {

        $deleteId = (int)$_GET["delete"];

        if ($deleteId > 0) {
            $stmt = $conn->prepare(
                "DELETE FROM results WHERE id = ?"
            );

            $stmt->bind_param("i", $deleteId);
            $stmt->execute();

            $deleted = $stmt->affected_rows;
            $stmt->close();

            if ($deleted > 0) {
                header("Location: results.php?deleted=1");
                exit;
            }

            $error = "Result not found.";
        }

    } else {
        $error = "Invalid delete request.";
    }
}

// LOAD RESULT FOR EDITING
if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    if ($editId > 0) {
        $stmt = $conn->prepare(
            "SELECT * FROM results WHERE id = ?"
        );

        $stmt->bind_param("i", $editId);
        $stmt->execute();

        $edit_result = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }

    if (!$edit_result) {
        $error = "The selected result could not be found.";
    }
}

// LOAD STUDENTS FOR SEARCH
$studentQuery = $conn->query(
    "SELECT id, htin, surname, given_name, other_name, programme
     FROM students
     ORDER BY surname, given_name"
);

$studentList = [];

while ($student = $studentQuery->fetch_assoc()) {

    $studentList[] = [
        "id" => (int)$student["id"],
        "htin" => $student["htin"],
        "surname" => $student["surname"],
        "given_name" => $student["given_name"],
        "other_name" => $student["other_name"] ?? "",
        "programme" => $student["programme"] ?? ""
    ];
}

// LOAD EDITING STUDENT DETAILS
$selectedStudent = null;

if ($edit_result) {

    $selectedId = (int)$edit_result["student_id"];

    $stmt = $conn->prepare(
        "SELECT id, htin, surname, given_name, other_name, programme
         FROM students WHERE id = ?"
    );

    $stmt->bind_param("i", $selectedId);
    $stmt->execute();

    $selectedStudent = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

// LOAD ALL RESULTS
$results = $conn->query(
    "SELECT r.*, s.htin, s.surname, s.given_name,
            s.other_name, s.programme
     FROM results r
     INNER JOIN students s ON r.student_id = s.id
     ORDER BY r.id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Lubega Results Management</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 25px;
    background: #f4f6f4;
    font-family: Arial, sans-serif;
    color: #333;
}

.container {
    max-width: 1250px;
    margin: auto;
}

.header {
    background: #701d35;
    color: white;
    padding: 22px;
    border-radius: 8px;
    margin-bottom: 22px;
}

.header h1 {
    margin: 0 0 8px;
    font-size: 23px;
}

.header p {
    margin: 5px 0;
}

.navigation {
    margin-bottom: 20px;
}

.navigation a {
    display: inline-block;
    padding: 10px 16px;
    background: #176b3a;
    color: white;
    text-decoration: none;
    border-radius: 5px;
}

.panel {
    background: white;
    padding: 22px;
    border-radius: 8px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,.07);
}

.panel h2 {
    color: #701d35;
    margin-top: 0;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
}

input {
    width: 100%;
    padding: 11px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

input[readonly] {
    background: #eef3ef;
    font-weight: bold;
    color: #176b3a;
}

button {
    border: none;
    border-radius: 5px;
    padding: 11px 18px;
    cursor: pointer;
    color: white;
    background: #176b3a;
    font-size: 15px;
    margin-top: 18px;
}

button:hover {
    background: #12552e;
}

.cancel {
    background: #666;
    text-decoration: none;
    color: white;
    padding: 11px 18px;
    border-radius: 5px;
    display: inline-block;
    margin-left: 8px;
}

.message {
    padding: 12px;
    background: #d9f2df;
    color: #176b3a;
    border-radius: 5px;
    margin-bottom: 15px;
}

.error {
    padding: 12px;
    background: #f8dddd;
    color: #9b1c1c;
    border-radius: 5px;
    margin-bottom: 15px;
}

/* SEARCHABLE STUDENT FIELD */
.student-search-box {
    position: relative;
}

.student-search-box input {
    border: 2px solid #176b3a;
}

.search-help {
    font-size: 13px;
    color: #666;
    margin-top: 6px;
}

.search-results {
    display: none;
    position: absolute;
    top: 100%;
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #ccc;
    border-radius: 5px;
    max-height: 260px;
    overflow-y: auto;
    z-index: 1000;
    box-shadow: 0 4px 10px rgba(0,0,0,.15);
}

.student-option {
    display: block;
    width: 100%;
    text-align: left;
    margin: 0;
    padding: 12px;
    background: white;
    color: #333;
    border-radius: 0;
    border-bottom: 1px solid #eee;
    font-size: 14px;
}

.student-option:hover {
    background: #e3f4e9;
    color: #176b3a;
}

.selected-student {
    margin-top: 8px;
    padding: 10px;
    background: #e3f4e9;
    color: #176b3a;
    border-radius: 5px;
    font-size: 14px;
    display: none;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 950px;
}

th, td {
    padding: 12px;
    border: 1px solid #ddd;
    text-align: left;
}

th {
    background: #701d35;
    color: white;
}

tr:nth-child(even) {
    background: #f7f7f7;
}

.edit {
    background: #176b3a;
    color: white;
    text-decoration: none;
    padding: 7px 10px;
    border-radius: 4px;
}

.delete {
    background: #a32035;
    color: white;
    text-decoration: none;
    padding: 7px 10px;
    border-radius: 4px;
}

@media(max-width: 650px) {
    body {
        padding: 12px;
    }

    .form-grid {
        grid-template-columns: 1fr;
    }
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h1>LUBEGA INSTITUTE OF NURSING AND HEALTH PROFESSIONALS</h1>
        <p>RESULTS MANAGEMENT</p>
        <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
    </div>

    <div class="navigation">
        <a href="<?= clean($dashboardLink) ?>">
            Back to Dashboard
        </a>
    </div>

    <?php if (isset($_GET["saved"])): ?>
        <div class="message">Result saved successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET["updated"])): ?>
        <div class="message">Result updated successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET["deleted"])): ?>
        <div class="message">Result deleted successfully.</div>
    <?php endif; ?>

    <?php if ($message): ?>
        <div class="message"><?= clean($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= clean($error) ?></div>
    <?php endif; ?>

    <div class="panel">

        <h2>
            <?= $edit_result ? "Edit Student Result" : "Enter Student Results" ?>
        </h2>

        <form method="POST" action="results.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?= clean($_SESSION["csrf_token"]) ?>"
            >

            <input
                type="hidden"
                name="result_id"
                value="<?= (int)($edit_result["id"] ?? 0) ?>"
            >

            <input
                type="hidden"
                name="student_id"
                id="student_id"
                value="<?= (int)($selectedStudent["id"] ?? 0) ?>"
            >

            <div class="form-grid">

                <div class="student-search-box">

                    <label for="student_search">
                        Search Student by Name or HTIN
                    </label>

                    <input
                        type="text"
                        id="student_search"
                        placeholder="Type student name or HTIN..."
                        autocomplete="off"
                        value="<?php
                            if ($selectedStudent) {
                                echo clean(
                                    $selectedStudent["surname"] . " " .
                                    $selectedStudent["given_name"] . " " .
                                    ($selectedStudent["other_name"] ?? "") .
                                    " - " . $selectedStudent["htin"]
                                );
                            }
                        ?>"
                        required
                    >

                    <div class="search-help">
                        Type a name or HTIN, then click the correct student.
                    </div>

                    <div id="search_results" class="search-results"></div>

                    <div id="selected_student" class="selected-student"
                        style="<?= $selectedStudent ? "display:block" : "" ?>">
                        <?php if ($selectedStudent): ?>
                            Selected:
                            <?= clean(
                                $selectedStudent["surname"] . " " .
                                $selectedStudent["given_name"] . " - " .
                                $selectedStudent["htin"]
                            ) ?>
                        <?php endif; ?>
                    </div>

                </div>

                <div>
                    <label>Course Code</label>
                    <input
                        type="text"
                        name="course_code"
                        placeholder="Example: NUR101"
                        required
                        value="<?= clean($edit_result["course_code"] ?? "") ?>"
                    >
                </div>

                <div>
                    <label>Subject</label>
                    <input
                        type="text"
                        name="subject"
                        placeholder="Enter subject"
                        required
                        value="<?= clean($edit_result["subject"] ?? "") ?>"
                    >
                </div>

                <div>
                    <label>Percentage Score (%)</label>
                    <input
                        type="number"
                        id="percentage_score"
                        name="percentage_score"
                        min="0"
                        max="100"
                        step="0.01"
                        required
                        value="<?= clean($edit_result["percentage_score"] ?? "") ?>"
                    >
                </div>

                <div>
                    <label>Grade Point (Automatic)</label>
                    <input
                        type="text"
                        id="grade_point"
                        readonly
                        value="<?= clean($edit_result["grade_point"] ?? "") ?>"
                    >
                </div>

                <div>
                    <label>Alpha Grade (Automatic)</label>
                    <input
                        type="text"
                        id="alpha_grade"
                        readonly
                        value="<?= clean($edit_result["alpha_grade"] ?? "") ?>"
                    >
                </div>

            </div>

            <button type="submit">
                <?= $edit_result ? "Update Result" : "Save Result" ?>
            </button>

            <?php if ($edit_result): ?>
                <a class="cancel" href="results.php">Cancel Edit</a>
            <?php endif; ?>

        </form>

        <p>
            <strong>Official Lubega Grading Scale:</strong><br>
            0–49 = 0.0 F |
            50–54 = 2.0 D |
            55–59 = 2.5 D+ |
            60–64 = 3.0 C |
            65–69 = 3.5 C+ |
            70–74 = 4.0 B |
            75–79 = 4.5 B+ |
            80–100 = 5.0 A
        </p>

    </div>

    <div class="panel">

        <h2>Saved Student Results</h2>

        <div class="table-wrap">

            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Student Name</th>
                        <th>HTIN</th>
                        <th>Programme</th>
                        <th>Course Code</th>
                        <th>Subject</th>
                        <th>Score (%)</th>
                        <th>Grade Point</th>
                        <th>Alpha Grade</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($results->num_rows > 0): ?>

                    <?php $number = 1; ?>

                    <?php while ($row = $results->fetch_assoc()): ?>

                        <tr>
                            <td><?= $number++ ?></td>

                            <td>
                                <?= clean(
                                    $row["surname"] . " " .
                                    $row["given_name"] . " " .
                                    $row["other_name"]
                                ) ?>
                            </td>

                            <td><?= clean($row["htin"]) ?></td>
                            <td><?= clean($row["programme"]) ?></td>
                            <td><?= clean($row["course_code"]) ?></td>
                            <td><?= clean($row["subject"]) ?></td>
                            <td><?= clean($row["percentage_score"]) ?></td>
                            <td><?= clean($row["grade_point"]) ?></td>
                            <td><?= clean($row["alpha_grade"]) ?></td>

                            <td>
                                <a
                                    class="edit"
                                    href="results.php?edit=<?= (int)$row["id"] ?>"
                                >Edit</a>

                                <a
                                    class="delete"
                                    href="results.php?delete=<?= (int)$row["id"] ?>&token=<?= urlencode($_SESSION["csrf_token"]) ?>"
                                    onclick="return confirm('Are you sure you want to delete this result?');"
                                >Delete</a>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="10">No results have been entered yet.</td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>
    </div>

</div>

<script>
// STUDENT SEARCH DATA
const students = <?= json_encode(
    $studentList,
    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
) ?>;

const searchInput = document.getElementById("student_search");
const studentIdInput = document.getElementById("student_id");
const searchResults = document.getElementById("search_results");
const selectedStudentBox = document.getElementById("selected_student");

// SEARCH BY NAME OR HTIN
searchInput.addEventListener("input", function () {

    const term = this.value.trim().toLowerCase();

    // Clear previous selection when the user changes the search text
    studentIdInput.value = "";
    selectedStudentBox.style.display = "none";
    selectedStudentBox.textContent = "";

    searchResults.innerHTML = "";

    if (term.length === 0) {
        searchResults.style.display = "none";
        return;
    }

    const matches = students.filter(function(student) {

        const fullName = (
            student.surname + " " +
            student.given_name + " " +
            student.other_name
        ).toLowerCase();

        return (
            fullName.includes(term) ||
            student.htin.toLowerCase().includes(term) ||
            student.programme.toLowerCase().includes(term)
        );
    });

    if (matches.length === 0) {

        searchResults.innerHTML =
            '<div style="padding:12px;color:#a32035;">No matching student found.</div>';

        searchResults.style.display = "block";
        return;
    }

    matches.slice(0, 30).forEach(function(student) {

        const fullName = (
            student.surname + " " +
            student.given_name + " " +
            student.other_name
        ).trim();

        const button = document.createElement("button");
        button.type = "button";
        button.className = "student-option";

        button.textContent =
            fullName + " | HTIN: " + student.htin +
            " | " + student.programme;

        button.addEventListener("click", function() {

            studentIdInput.value = student.id;
            searchInput.value = fullName + " - " + student.htin;

            selectedStudentBox.textContent =
                "Selected student: " + fullName +
                " | HTIN: " + student.htin;

            selectedStudentBox.style.display = "block";
            searchResults.style.display = "none";
        });

        searchResults.appendChild(button);
    });

    searchResults.style.display = "block";
});

// CLOSE SEARCH RESULTS WHEN CLICKING OUTSIDE
document.addEventListener("click", function(event) {

    if (!event.target.closest(".student-search-box")) {
        searchResults.style.display = "none";
    }
});

// AUTOMATIC GRADE CALCULATION
const scoreInput = document.getElementById("percentage_score");
const pointInput = document.getElementById("grade_point");
const gradeInput = document.getElementById("alpha_grade");

function calculateStudentGrade() {

    const score = parseFloat(scoreInput.value);

    if (isNaN(score) || score < 0 || score > 100) {
        pointInput.value = "";
        gradeInput.value = "";
        return;
    }

    if (score < 50) {
        pointInput.value = "0.0";
        gradeInput.value = "F";
    } else if (score < 55) {
        pointInput.value = "2.0";
        gradeInput.value = "D";
    } else if (score < 60) {
        pointInput.value = "2.5";
        gradeInput.value = "D+";
    } else if (score < 65) {
        pointInput.value = "3.0";
        gradeInput.value = "C";
    } else if (score < 70) {
        pointInput.value = "3.5";
        gradeInput.value = "C+";
    } else if (score < 75) {
        pointInput.value = "4.0";
        gradeInput.value = "B";
    } else if (score < 80) {
        pointInput.value = "4.5";
        gradeInput.value = "B+";
    } else {
        pointInput.value = "5.0";
        gradeInput.value = "A";
    }
}

scoreInput.addEventListener("input", calculateStudentGrade);
calculateStudentGrade();

// PREVENT SUBMISSION WITHOUT SELECTING A REAL STUDENT
document.querySelector("form").addEventListener("submit", function(event) {

    if (!studentIdInput.value) {
        event.preventDefault();
        alert("Please search for and select a registered student before saving marks.");
        searchInput.focus();
    }
});
</script>

</body>
</html>
