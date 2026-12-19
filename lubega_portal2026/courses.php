
<?php
session_start();
require_once __DIR__ . "/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// SECURITY: Only authorised staff can access Courses Management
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

$currentRole = $_SESSION["staff_role"];

$dashboardLink = ($currentRole === "Academic Registrar")
    ? "academic_registrar.php"
    : "index.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function clean($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

$error = "";

$successMessages = [
    "saved" => "Course registered successfully.",
    "updated" => "Course updated successfully.",
    "deleted" => "Course deleted successfully."
];

// PROCESS FORM SUBMISSIONS
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        empty($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"])
    ) {
        die("Invalid request. Please refresh the page and try again.");
    }

    $action = $_POST["action"] ?? "";

    try {

        // DELETE COURSE
        if ($action === "delete") {

            $id = (int)($_POST["id"] ?? 0);

            if ($id <= 0) {
                throw new Exception("Invalid course selected.");
            }

            $stmt = $conn->prepare("DELETE FROM courses WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();

            if ($stmt->affected_rows === 0) {
                $stmt->close();
                throw new Exception("Course not found.");
            }

            $stmt->close();

            header("Location: courses.php?deleted=1");
            exit;
        }

        // SAVE OR UPDATE COURSE
        if ($action === "save") {

            $id = (int)($_POST["id"] ?? 0);
            $level = trim($_POST["level_of_study"] ?? "");
            $programme = trim($_POST["programme"] ?? "");
            $code = strtoupper(trim($_POST["code"] ?? ""));
            $courseName = trim($_POST["course_name"] ?? "");

            if (
                $level === "" ||
                $programme === "" ||
                $code === "" ||
                $courseName === ""
            ) {
                throw new Exception("Please fill in all the course details.");
            }

            $allowedLevels = ["Certificate", "Diploma", "Bachelor's"];

            if (!in_array($level, $allowedLevels, true)) {
                throw new Exception("Please select a valid level of study.");
            }

            // CHECK DUPLICATE COURSE CODE
            $check = $conn->prepare(
                "SELECT id FROM courses WHERE code = ? AND id != ?"
            );

            $check->bind_param("si", $code, $id);
            $check->execute();

            $duplicate = $check->get_result()->num_rows > 0;
            $check->close();

            if ($duplicate) {
                throw new Exception(
                    "This course code already exists. Please use another code."
                );
            }

            // UPDATE COURSE
            if ($id > 0) {

                $stmt = $conn->prepare(
                    "UPDATE courses
                     SET level_of_study = ?,
                         programme = ?,
                         code = ?,
                         course_name = ?
                     WHERE id = ?"
                );

                $stmt->bind_param(
                    "ssssi",
                    $level,
                    $programme,
                    $code,
                    $courseName,
                    $id
                );

                $stmt->execute();

                if ($stmt->affected_rows === 0) {
                    $stmt->close();

                    // Confirm that the course exists even if nothing changed.
                    $verify = $conn->prepare(
                        "SELECT id FROM courses WHERE id = ?"
                    );
                    $verify->bind_param("i", $id);
                    $verify->execute();
                    $exists = $verify->get_result()->num_rows > 0;
                    $verify->close();

                    if (!$exists) {
                        throw new Exception("Course not found.");
                    }
                } else {
                    $stmt->close();
                }

                if (isset($stmt) && $stmt->errno === 0) {
                    // Statement already closed above where necessary.
                }

                header("Location: courses.php?updated=1");
                exit;
            }

            // REGISTER NEW COURSE
            $stmt = $conn->prepare(
                "INSERT INTO courses
                 (level_of_study, programme, code, course_name)
                 VALUES (?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssss",
                $level,
                $programme,
                $code,
                $courseName
            );

            $stmt->execute();
            $stmt->close();

            header("Location: courses.php?saved=1");
            exit;
        }

    } catch (Throwable $e) {
        $error = $e->getMessage();
    }
}

// LOAD COURSE FOR EDITING
$editCourse = null;

if (isset($_GET["edit"])) {

    $editId = (int)$_GET["edit"];

    if ($editId > 0) {
        $stmt = $conn->prepare(
            "SELECT * FROM courses WHERE id = ?"
        );

        $stmt->bind_param("i", $editId);
        $stmt->execute();

        $editCourse = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }

    if (!$editCourse) {
        $error = "The selected course could not be found.";
    }
}

// LOAD ALL COURSES
$courses = $conn->query(
    "SELECT * FROM courses ORDER BY id DESC"
);

?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Courses Management | Lubega Students Portal</title>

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
            max-width: 1150px;
            margin: auto;
        }

        .header {
            background: #681b38;
            color: white;
            padding: 22px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .header h2 {
            margin: 0 0 8px;
        }

        .header p {
            margin: 0;
        }

        .navigation {
            margin-bottom: 20px;
        }

        .dashboard-btn {
            display: inline-block;
            background: #176b45;
            color: white;
            text-decoration: none;
            padding: 11px 18px;
            border-radius: 5px;
        }

        .form-box,
        .table-box {
            background: white;
            padding: 22px;
            border-radius: 8px;
            margin-bottom: 25px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        h3 {
            color: #681b38;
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

        input,
        select {
            width: 100%;
            padding: 12px;
            border: 1px solid #ccc;
            border-radius: 5px;
            font-size: 15px;
        }

        button,
        .button {
            border: none;
            padding: 11px 18px;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-size: 14px;
        }

        .save-btn,
        .edit-btn {
            background: #176b45;
            color: white;
        }

        .delete-btn {
            background: #681b38;
            color: white;
        }

        .cancel-btn {
            background: #777;
            color: white;
            margin-top: 18px;
        }

        .save-btn {
            margin-top: 18px;
        }

        .message {
            padding: 12px;
            border-radius: 5px;
            margin-bottom: 15px;
        }

        .success {
            background: #e3f4e9;
            color: #176b45;
        }

        .error {
            background: #f8e5e9;
            color: #681b38;
        }

        .table-scroll {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 750px;
        }

        th {
            background: #176b45;
            color: white;
            padding: 13px;
            text-align: left;
        }

        td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
        }

        tr:hover {
            background: #f8f8f8;
        }

        .actions {
            display: flex;
            gap: 7px;
            align-items: center;
        }

        .actions form {
            margin: 0;
        }

        @media (max-width: 650px) {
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
        <h2>Courses Management</h2>
        <p>Lubega Students Portal</p>
        <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
    </div>

    <div class="navigation">
        <a href="<?php echo clean($dashboardLink); ?>" class="dashboard-btn">
            Back to Dashboard
        </a>
    </div>

    <?php foreach ($successMessages as $key => $messageText): ?>
        <?php if (isset($_GET[$key])): ?>
            <div class="message success">
                <?php echo clean($messageText); ?>
            </div>
        <?php endif; ?>
    <?php endforeach; ?>

    <?php if ($error !== ""): ?>
        <div class="message error">
            <?php echo clean($error); ?>
        </div>
    <?php endif; ?>

    <div class="form-box">

        <h3>
            <?php echo $editCourse ? "Edit Course" : "Register New Course"; ?>
        </h3>

        <form method="POST" action="courses.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo clean($_SESSION["csrf_token"]); ?>"
            >

            <input type="hidden" name="action" value="save">

            <input
                type="hidden"
                name="id"
                value="<?php echo clean($editCourse["id"] ?? ""); ?>"
            >

            <div class="form-grid">

                <div>
                    <label>Level of Study</label>

                    <select name="level_of_study" required>
                        <option value="">Select Level of Study</option>

                        <?php
                        $levels = ["Certificate", "Diploma", "Bachelor's"];

                        foreach ($levels as $levelOption):
                        ?>
                            <option
                                value="<?php echo clean($levelOption); ?>"
                                <?php
                                echo (($editCourse["level_of_study"] ?? "") === $levelOption)
                                    ? "selected"
                                    : "";
                                ?>
                            >
                                <?php echo clean($levelOption); ?>
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <div>
                    <label>Programme</label>

                    <input
                        type="text"
                        name="programme"
                        placeholder="Enter programme name"
                        value="<?php echo clean($editCourse["programme"] ?? ""); ?>"
                        required
                    >
                </div>

                <div>
                    <label>Course Code</label>

                    <input
                        type="text"
                        name="code"
                        placeholder="Example: NUR101"
                        value="<?php echo clean($editCourse["code"] ?? ""); ?>"
                        required
                    >
                </div>

                <div>
                    <label>Course Name</label>

                    <input
                        type="text"
                        name="course_name"
                        placeholder="Enter course name"
                        value="<?php echo clean($editCourse["course_name"] ?? ""); ?>"
                        required
                    >
                </div>

            </div>

            <button type="submit" class="save-btn">
                <?php echo $editCourse ? "Update Course" : "Save Course"; ?>
            </button>

            <?php if ($editCourse): ?>
                <a href="courses.php" class="button cancel-btn">
                    Cancel Edit
                </a>
            <?php endif; ?>

        </form>

    </div>

    <div class="table-box">

        <h3>Registered Courses</h3>

        <div class="table-scroll">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Level of Study</th>
                        <th>Programme</th>
                        <th>Course Code</th>
                        <th>Course Name</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($courses && $courses->num_rows > 0): ?>

                    <?php $number = 1; ?>

                    <?php while ($course = $courses->fetch_assoc()): ?>

                        <tr>
                            <td><?php echo $number++; ?></td>

                            <td>
                                <?php echo clean($course["level_of_study"]); ?>
                            </td>

                            <td>
                                <?php echo clean($course["programme"]); ?>
                            </td>

                            <td>
                                <?php echo clean($course["code"]); ?>
                            </td>

                            <td>
                                <?php echo clean($course["course_name"]); ?>
                            </td>

                            <td>
                                <div class="actions">

                                    <a
                                        class="button edit-btn"
                                        href="courses.php?edit=<?php echo (int)$course["id"]; ?>"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="courses.php"
                                        onsubmit="return confirm('Are you sure you want to delete this course?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo clean($_SESSION["csrf_token"]); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?php echo (int)$course["id"]; ?>"
                                        >

                                        <button type="submit" class="delete-btn">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">
                            No courses have been registered yet.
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
