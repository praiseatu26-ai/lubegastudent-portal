
<?php
session_start();
require_once __DIR__ . "/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if (
    empty($_SESSION['staff_id']) ||
    ($_SESSION['staff_role'] ?? '') !== 'Teacher'
) {
    header("Location: staff_login.php");
    exit;
}

function clean($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = "";
$error = "";

function calculateGrade($score) {
    if ($score < 50) return ["0.0", "F"];
    if ($score < 55) return ["2.0", "D"];
    if ($score < 60) return ["2.5", "D+"];
    if ($score < 65) return ["3.0", "C"];
    if ($score < 70) return ["3.5", "C+"];
    if ($score < 75) return ["4.0", "B"];
    if ($score < 80) return ["4.5", "B+"];
    return ["5.0", "A"];
}

/* SAVE MARKS */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
            throw new Exception("Invalid request. Please refresh the page.");
        }

        $student_id = (int)($_POST['student_id'] ?? 0);
        $course_id = (int)($_POST['course_id'] ?? 0);
        $score = filter_var($_POST['percentage_score'] ?? null, FILTER_VALIDATE_FLOAT);

        if ($student_id <= 0 || $course_id <= 0 || $score === false) {
            throw new Exception("Please select a student, select a course and enter valid marks.");
        }

        if ($score < 0 || $score > 100) {
            throw new Exception("Marks must be between 0 and 100.");
        }

        $studentStmt = $conn->prepare("
            SELECT id, level_of_study, programme
            FROM students
            WHERE id = ?
            LIMIT 1
        ");
        $studentStmt->bind_param("i", $student_id);
        $studentStmt->execute();
        $student = $studentStmt->get_result()->fetch_assoc();

        if (!$student) {
            throw new Exception("Selected student was not found.");
        }

        $courseStmt = $conn->prepare("
            SELECT id, level_of_study, programme, code, course_name
            FROM courses
            WHERE id = ?
            LIMIT 1
        ");
        $courseStmt->bind_param("i", $course_id);
        $courseStmt->execute();
        $course = $courseStmt->get_result()->fetch_assoc();

        if (!$course) {
            throw new Exception("Selected course was not found.");
        }

        if (
            $student['level_of_study'] !== $course['level_of_study'] ||
            $student['programme'] !== $course['programme']
        ) {
            throw new Exception("This student does not belong to the selected course programme.");
        }

        [$grade_point, $alpha_grade] = calculateGrade((float)$score);

        $course_code = $course['code'];
        $subject = $course['course_name'];

        $checkStmt = $conn->prepare("
            SELECT id FROM results
            WHERE student_id = ? AND course_code = ?
            LIMIT 1
        ");
        $checkStmt->bind_param("is", $student_id, $course_code);
        $checkStmt->execute();
        $existing = $checkStmt->get_result()->fetch_assoc();

        if ($existing) {
            $result_id = (int)$existing['id'];

            $updateStmt = $conn->prepare("
                UPDATE results
                SET subject = ?,
                    percentage_score = ?,
                    grade_point = ?,
                    alpha_grade = ?,
                    status = 'Draft'
                WHERE id = ?
            ");
            $updateStmt->bind_param(
                "sddsi",
                $subject,
                $score,
                $grade_point,
                $alpha_grade,
                $result_id
            );
            $updateStmt->execute();

            $message = "Marks updated successfully. The result is saved as Draft.";
        } else {
            $insertStmt = $conn->prepare("
                INSERT INTO results
                (student_id, course_code, subject, percentage_score,
                 grade_point, alpha_grade, status)
                VALUES (?, ?, ?, ?, ?, ?, 'Draft')
            ");
            $insertStmt->bind_param(
                "issdds",
                $student_id,
                $course_code,
                $subject,
                $score,
                $grade_point,
                $alpha_grade
            );
            $insertStmt->execute();

            $message = "Marks saved successfully as Draft.";
        }

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

/* LOAD COURSES */
$courses = [];

$courseResult = $conn->query("
    SELECT id, level_of_study, programme, code, course_name
    FROM courses
    ORDER BY programme, course_name
");

while ($row = $courseResult->fetch_assoc()) {
    $courses[] = $row;
}

/* LOAD STUDENTS */
$students = [];

$studentResult = $conn->query("
    SELECT id, htin, surname, given_name, other_name,
           level_of_study, programme
    FROM students
    ORDER BY surname, given_name
");

while ($row = $studentResult->fetch_assoc()) {
    $students[] = $row;
}

/* RECENT MARKS */
$recentResults = $conn->query("
    SELECT r.id, r.course_code, r.subject, r.percentage_score,
           r.grade_point, r.alpha_grade, r.status,
           s.htin, s.surname, s.given_name, s.other_name
    FROM results r
    INNER JOIN students s ON s.id = r.student_id
    ORDER BY r.id DESC
    LIMIT 50
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Enter Students' Marks</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    padding: 20px;
    font-family: Arial, sans-serif;
    background: #f4f6f8;
    color: #333;
}

.container {
    max-width: 1150px;
    margin: auto;
}

.header {
    background: #650d20;
    color: white;
    padding: 22px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.header h2 {
    margin: 0 0 8px;
}

.dashboard-link {
    display: inline-block;
    margin-top: 14px;
    padding: 10px 16px;
    background: #198754;
    color: white;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
}

.dashboard-link:hover {
    background: #126b40;
}

.panel {
    background: white;
    padding: 22px;
    border-radius: 8px;
    margin-bottom: 22px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.panel h3 {
    color: #650d20;
    margin-top: 0;
}

label {
    display: block;
    font-weight: bold;
    margin: 15px 0 7px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

.search-results {
    border: 1px solid #ddd;
    border-radius: 5px;
    margin-top: 5px;
    max-height: 220px;
    overflow-y: auto;
    display: none;
}

.search-item {
    padding: 11px;
    cursor: pointer;
    border-bottom: 1px solid #eee;
}

.search-item:hover {
    background: #f2e7ea;
}

.selected {
    background: #e8f4ec;
    border: 1px solid #27834b;
    padding: 12px;
    margin-top: 8px;
    border-radius: 5px;
    display: none;
}

button {
    background: #198754;
    color: white;
    border: none;
    padding: 13px 22px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 15px;
    margin-top: 18px;
}

button:hover {
    background: #126b40;
}

.message {
    background: #e1f3e7;
    color: #155d32;
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.error {
    background: #f8dede;
    color: #9b1c1c;
    padding: 12px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th, td {
    padding: 11px;
    border: 1px solid #ddd;
    text-align: left;
}

th {
    background: #650d20;
    color: white;
}

tr:nth-child(even) {
    background: #f8f8f8;
}

.grade-preview {
    background: #f2f5f7;
    padding: 12px;
    margin-top: 12px;
    border-radius: 5px;
    font-weight: bold;
}

.small {
    color: #666;
    font-size: 13px;
}

@media(max-width:600px) {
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
        <h2>Enter Students' Marks</h2>
        <div>Lubega Institute of Nursing and Health Professionals</div>

        <a class="dashboard-link" href="teacher_dashboard.php">
            &#8592; Back to Teacher Dashboard
        </a>
    </div>

    <?php if ($message): ?>
        <div class="message"><?= clean($message) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="error"><?= clean($error) ?></div>
    <?php endif; ?>

    <div class="panel">
        <h3>Record Student Marks</h3>

        <form method="POST" id="marksForm">
            <input type="hidden" name="csrf_token"
                   value="<?= clean($_SESSION['csrf_token']) ?>">

            <input type="hidden" name="student_id" id="student_id">
            <input type="hidden" name="course_id" id="course_id">

            <label>Search Student by Name or HTIN</label>
            <input type="text" id="studentSearch"
                   placeholder="Enter student name or HTIN..."
                   autocomplete="off">

            <div id="studentResults" class="search-results"></div>
            <div id="selectedStudent" class="selected"></div>

            <label>Search Course by Course Name or Course Code</label>
            <input type="text" id="courseSearch"
                   placeholder="Enter course name or course code..."
                   autocomplete="off">

            <div id="courseResults" class="search-results"></div>
            <div id="selectedCourse" class="selected"></div>

            <label>Percentage Score (0–100)</label>
            <input type="number" name="percentage_score"
                   id="percentage_score" min="0" max="100"
                   step="0.01" required placeholder="Enter marks">

            <div class="grade-preview" id="gradePreview">
                Grade will appear here after entering marks.
            </div>

            <button type="submit">Save Marks as Draft</button>
        </form>
    </div>

    <div class="panel">
        <h3>Recent Marks Entered</h3>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>HTIN</th>
                        <th>Course Code</th>
                        <th>Subject</th>
                        <th>Score</th>
                        <th>Grade Point</th>
                        <th>Grade</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($recentResults->num_rows > 0): ?>
                    <?php while ($row = $recentResults->fetch_assoc()): ?>
                        <tr>
                            <td>
                                <?= clean($row['surname'] . ' ' .
                                    $row['given_name'] . ' ' .
                                    $row['other_name']) ?>
                            </td>
                            <td><?= clean($row['htin']) ?></td>
                            <td><?= clean($row['course_code']) ?></td>
                            <td><?= clean($row['subject']) ?></td>
                            <td><?= clean($row['percentage_score']) ?>%</td>
                            <td><?= clean($row['grade_point']) ?></td>
                            <td><?= clean($row['alpha_grade']) ?></td>
                            <td><?= clean($row['status']) ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8">No marks have been entered yet.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>
const students = <?= json_encode($students, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const courses = <?= json_encode($courses, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

const studentSearch = document.getElementById("studentSearch");
const courseSearch = document.getElementById("courseSearch");
const studentResults = document.getElementById("studentResults");
const courseResults = document.getElementById("courseResults");

let selectedStudent = null;
let selectedCourse = null;

function showStudentResults() {
    const term = studentSearch.value.trim().toLowerCase();
    studentResults.innerHTML = "";
    studentResults.style.display = "block";

    if (!term) {
        studentResults.style.display = "none";
        return;
    }

    const matches = students.filter(student => {
        const fullName = [
            student.surname,
            student.given_name,
            student.other_name
        ].join(" ").toLowerCase();

        return fullName.includes(term) ||
               String(student.htin || "").toLowerCase().includes(term);
    });

    if (matches.length === 0) {
        studentResults.innerHTML =
            '<div class="search-item">No matching student found.</div>';
        return;
    }

    matches.slice(0, 30).forEach(student => {
        const item = document.createElement("div");
        item.className = "search-item";

        const name = [
            student.surname,
            student.given_name,
            student.other_name
        ].filter(Boolean).join(" ");

        item.textContent =
            name + " | HTIN: " + student.htin +
            " | " + student.programme;

        item.addEventListener("click", () => {
            selectedStudent = student;
            document.getElementById("student_id").value = student.id;

            document.getElementById("selectedStudent").textContent =
                "Selected Student: " + name +
                " | HTIN: " + student.htin;

            document.getElementById("selectedStudent").style.display = "block";
            studentResults.style.display = "none";
            studentSearch.value = name;
        });

        studentResults.appendChild(item);
    });
}

function showCourseResults() {
    const term = courseSearch.value.trim().toLowerCase();
    courseResults.innerHTML = "";
    courseResults.style.display = "block";

    if (!term) {
        courseResults.style.display = "none";
        return;
    }

    const matches = courses.filter(course =>
        String(course.course_name || "").toLowerCase().includes(term) ||
        String(course.code || "").toLowerCase().includes(term)
    );

    if (matches.length === 0) {
        courseResults.innerHTML =
            '<div class="search-item">No matching course found.</div>';
        return;
    }

    matches.slice(0, 30).forEach(course => {
        const item = document.createElement("div");
        item.className = "search-item";

        item.textContent =
            course.course_name + " (" + course.code + ")" +
            " | " + course.programme +
            " | " + course.level_of_study;

        item.addEventListener("click", () => {
            selectedCourse = course;
            document.getElementById("course_id").value = course.id;

            document.getElementById("selectedCourse").textContent =
                "Selected Course: " + course.course_name +
                " (" + course.code + ")" +
                " | " + course.programme;

            document.getElementById("selectedCourse").style.display = "block";
            courseResults.style.display = "none";
            courseSearch.value = course.course_name;
        });

        courseResults.appendChild(item);
    });
}

studentSearch.addEventListener("input", () => {
    selectedStudent = null;
    document.getElementById("student_id").value = "";
    document.getElementById("selectedStudent").style.display = "none";
    showStudentResults();
});

courseSearch.addEventListener("input", () => {
    selectedCourse = null;
    document.getElementById("course_id").value = "";
    document.getElementById("selectedCourse").style.display = "none";
    showCourseResults();
});

document.getElementById("percentage_score").addEventListener("input", function() {
    const score = Number(this.value);
    const preview = document.getElementById("gradePreview");

    if (this.value === "" || score < 0 || score > 100) {
        preview.textContent = "Enter a score between 0 and 100.";
        return;
    }

    let point, grade;

    if (score < 50) [point, grade] = ["0.0", "F"];
    else if (score < 55) [point, grade] = ["2.0", "D"];
    else if (score < 60) [point, grade] = ["2.5", "D+"];
    else if (score < 65) [point, grade] = ["3.0", "C"];
    else if (score < 70) [point, grade] = ["3.5", "C+"];
    else if (score < 75) [point, grade] = ["4.0", "B"];
    else if (score < 80) [point, grade] = ["4.5", "B+"];
    else [point, grade] = ["5.0", "A"];

    preview.textContent =
        "Grade Point: " + point + " | Alpha Grade: " + grade;
});

document.getElementById("marksForm").addEventListener("submit", function(event) {
    if (!document.getElementById("student_id").value ||
        !document.getElementById("course_id").value) {
        event.preventDefault();
        alert("Please select a student and a course from the search results.");
    }
});
</script>

</body>
</html>
