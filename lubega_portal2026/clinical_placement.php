
<?php
require_once __DIR__ . "/db.php";

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Create security token
if (empty($_SESSION['clinical_csrf'])) {
    $_SESSION['clinical_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['clinical_csrf'];

$message = "";
$messageType = "success";

// Safe output
function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Placement status
function placementStatus($start, $end) {
    $today = date('Y-m-d');

    if ($end < $today) {
        return "Completed";
    }

    if ($start > $today) {
        return "Upcoming";
    }

    return "On Placement";
}

// Default form values
$editId = 0;
$studentName = "";
$htin = "";
$course = "";
$facility = "";
$ward = "";
$placementTime = "";
$shift = "";
$startDate = "";
$endDate = "";

// Handle form submissions
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST['csrf_token']) ||
        !hash_equals($csrfToken, $_POST['csrf_token'])
    ) {
        die("Invalid request. Refresh the page and try again.");
    }

    $action = $_POST['action'] ?? '';

    // DELETE RECORD
    if ($action === "delete") {

        $deleteId = (int)($_POST['id'] ?? 0);

        if ($deleteId > 0) {
            $stmt = $conn->prepare(
                "DELETE FROM clinical_placement WHERE id = ?"
            );

            $stmt->bind_param("i", $deleteId);

            if ($stmt->execute()) {
                header("Location: clinical_placement.php?deleted=1");
                exit;
            } else {
                $message = "Unable to delete the placement record.";
                $messageType = "error";
            }

            $stmt->close();
        }
    }

    // SAVE OR UPDATE RECORD
    if ($action === "save") {

        $editId = (int)($_POST['id'] ?? 0);

        $studentName = trim($_POST['student_name'] ?? '');
        $htin = trim($_POST['htin'] ?? '');
        $course = trim($_POST['course'] ?? '');
        $facility = trim($_POST['facility'] ?? '');
        $ward = trim($_POST['ward'] ?? '');
        $placementTime = trim($_POST['placement_time'] ?? '');
        $shift = trim($_POST['shift'] ?? '');
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';

        if (
            $studentName === '' ||
            $htin === '' ||
            $course === '' ||
            $facility === '' ||
            $ward === '' ||
            $placementTime === '' ||
            $shift === '' ||
            $startDate === '' ||
            $endDate === ''
        ) {
            $message = "Please fill in all required fields.";
            $messageType = "error";

        } elseif (!in_array($shift, ['Day', 'Evening', 'Night'], true)) {

            $message = "Please select a valid shift.";
            $messageType = "error";

        } elseif (
            !DateTime::createFromFormat('Y-m-d', $startDate) ||
            !DateTime::createFromFormat('Y-m-d', $endDate)
        ) {

            $message = "Please enter valid placement dates.";
            $messageType = "error";

        } elseif ($endDate < $startDate) {

            $message = "End date cannot be earlier than start date.";
            $messageType = "error";

        } else {

            if ($editId > 0) {

                $stmt = $conn->prepare("
                    UPDATE clinical_placement SET
                        student_name = ?,
                        htin = ?,
                        course = ?,
                        facility = ?,
                        ward = ?,
                        placement_time = ?,
                        shift = ?,
                        start_date = ?,
                        end_date = ?
                    WHERE id = ?
                ");

                $stmt->bind_param(
                    "sssssssssi",
                    $studentName,
                    $htin,
                    $course,
                    $facility,
                    $ward,
                    $placementTime,
                    $shift,
                    $startDate,
                    $endDate,
                    $editId
                );

                if ($stmt->execute()) {
                    header("Location: clinical_placement.php?updated=1");
                    exit;
                } else {
                    $message = "Unable to update the placement record.";
                    $messageType = "error";
                }

                $stmt->close();

            } else {

                $stmt = $conn->prepare("
                    INSERT INTO clinical_placement (
                        student_name,
                        htin,
                        course,
                        facility,
                        ward,
                        placement_time,
                        shift,
                        start_date,
                        end_date
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "sssssssss",
                    $studentName,
                    $htin,
                    $course,
                    $facility,
                    $ward,
                    $placementTime,
                    $shift,
                    $startDate,
                    $endDate
                );

                if ($stmt->execute()) {
                    header("Location: clinical_placement.php?saved=1");
                    exit;
                } else {
                    $message = "Unable to save the placement record.";
                    $messageType = "error";
                }

                $stmt->close();
            }
        }
    }
}

// Success messages
if (isset($_GET['saved'])) {
    $message = "Student clinical placement registered successfully.";
}

if (isset($_GET['updated'])) {
    $message = "Clinical placement record updated successfully.";
}

if (isset($_GET['deleted'])) {
    $message = "Clinical placement record deleted successfully.";
}

// LOAD RECORD FOR EDITING
if (isset($_GET['edit'])) {

    $editId = (int)$_GET['edit'];

    $stmt = $conn->prepare(
        "SELECT * FROM clinical_placement WHERE id = ?"
    );

    $stmt->bind_param("i", $editId);
    $stmt->execute();

    $result = $stmt->get_result();

    if ($record = $result->fetch_assoc()) {

        $studentName = $record['student_name'];
        $htin = $record['htin'];
        $course = $record['course'];
        $facility = $record['facility'];
        $ward = $record['ward'];
        $placementTime = $record['placement_time'];
        $shift = $record['shift'];
        $startDate = $record['start_date'];
        $endDate = $record['end_date'];

    } else {
        $message = "Placement record not found.";
        $messageType = "error";
        $editId = 0;
    }

    $stmt->close();
}

// GET ALL RECORDS
$placements = $conn->query("
    SELECT * FROM clinical_placement
    ORDER BY id DESC
");

?>

<!DOCTYPE html>
<html lang="en">

<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Clinical Placement Management</title>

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

/* HEADER */

.header {
    background: #650d24;
    color: white;
    padding: 22px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.header h1 {
    margin: 0 0 8px;
}

.header p {
    margin: 0;
}

.logout {
    display: inline-block;
    background: #168044;
    color: white;
    padding: 12px 22px;
    text-decoration: none;
    border-radius: 5px;
    font-weight: bold;
}

.logout:hover {
    background: #106333;
}

/* MAIN CONTENT */

.container {
    max-width: 1250px;
    margin: 25px auto;
    padding: 15px;
}

.navigation {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 20px;
}

.back-link {
    color: #650d24;
    text-decoration: none;
    font-weight: bold;
}

/* CARDS */

.card {
    background: white;
    padding: 25px;
    margin-bottom: 25px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.card h2 {
    color: #650d24;
    margin-top: 0;
}

/* MESSAGES */

.message {
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.success {
    background: #d9f2e3;
    color: #106333;
}

.error {
    background: #f8d7da;
    color: #842029;
}

/* FORM */

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 7px;
    font-weight: bold;
    color: #444;
}

.form-group input,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 14px;
}

.form-group input:focus,
.form-group select:focus {
    outline: none;
    border-color: #168044;
}

.buttons {
    margin-top: 22px;
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}

button,
.btn {
    padding: 12px 20px;
    border: none;
    border-radius: 5px;
    background: #168044;
    color: white;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
}

button:hover,
.btn:hover {
    background: #106333;
}

.cancel {
    background: #777;
}

/* RECORDS TABLE */

.table-container {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1100px;
}

th,
td {
    padding: 12px;
    border: 1px solid #ddd;
    text-align: left;
    font-size: 13px;
}

th {
    background: #650d24;
    color: white;
}

tr:nth-child(even) {
    background: #f8f8f8;
}

.edit-btn {
    background: #168044;
    color: white;
    padding: 7px 11px;
    border-radius: 4px;
    text-decoration: none;
    display: inline-block;
}

.delete-btn {
    background: #b42332;
    color: white;
    padding: 7px 11px;
    border: none;
    border-radius: 4px;
    cursor: pointer;
}

.action-buttons {
    display: flex;
    gap: 7px;
}

.status {
    font-weight: bold;
    color: #168044;
}

/* MOBILE */

@media(max-width: 700px) {

    .form-grid {
        grid-template-columns: 1fr;
    }

    .container {
        padding: 10px;
    }

    .card {
        padding: 17px;
    }

    .header {
        padding: 17px;
    }
}

</style>

</head>

<body>

<!-- HEADER -->

<div class="header">

    <div>
        <h1>Clinical Placement Management</h1>
        <p>Lubega Institute of Nursing and Health Professionals</p>
        <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
    </div>

    <a href="logout.php" class="logout">
        Logout
    </a>

</div>

<div class="container">

    <!-- NAVIGATION -->

    <div class="navigation">

        <a href="clinical_officer_dashboard.php" class="back-link">
            ← Back to Clinical Officer Dashboard
        </a>

    </div>

    <?php if ($message !== ""): ?>

        <div class="message <?php echo e($messageType); ?>">
            <?php echo e($message); ?>
        </div>

    <?php endif; ?>

    <!-- REGISTRATION FORM -->

    <div class="card">

        <h2>
            <?php
            echo $editId > 0
                ? "Edit Clinical Placement"
                : "Register Student for Clinical Placement";
            ?>
        </h2>

        <form method="POST" action="clinical_placement.php">

            <input type="hidden" name="csrf_token"
                   value="<?php echo e($csrfToken); ?>">

            <input type="hidden" name="action" value="save">

            <input type="hidden" name="id"
                   value="<?php echo $editId; ?>">

            <div class="form-grid">

                <div class="form-group">
                    <label>Student Name *</label>
                    <input type="text" name="student_name"
                           value="<?php echo e($studentName); ?>"
                           placeholder="Enter student's full name" required>
                </div>

                <div class="form-group">
                    <label>HTIN / Student Number *</label>
                    <input type="text" name="htin"
                           value="<?php echo e($htin); ?>"
                           placeholder="Enter student number" required>
                </div>

                <div class="form-group">
                    <label>Course / Programme *</label>
                    <input type="text" name="course"
                           value="<?php echo e($course); ?>"
                           placeholder="Enter course or programme" required>
                </div>

                <div class="form-group">
                    <label>Hospital / Clinical Facility *</label>
                    <input type="text" name="facility"
                           value="<?php echo e($facility); ?>"
                           placeholder="Enter hospital or facility" required>
                </div>

                <div class="form-group">
                    <label>Ward *</label>
                    <input type="text" name="ward"
                           value="<?php echo e($ward); ?>"
                           placeholder="Enter ward name" required>
                </div>

                <div class="form-group">
                    <label>Placement Time *</label>
                    <input type="text" name="placement_time"
                           value="<?php echo e($placementTime); ?>"
                           placeholder="e.g. 7:00 AM - 7:00 PM" required>
                </div>

                <div class="form-group">
                    <label>Shift *</label>
                    <select name="shift" required>

                        <option value="">Select Shift</option>

                        <option value="Day"
                            <?php echo $shift === 'Day' ? 'selected' : ''; ?>>
                            Day
                        </option>

                        <option value="Evening"
                            <?php echo $shift === 'Evening' ? 'selected' : ''; ?>>
                            Evening
                        </option>

                        <option value="Night"
                            <?php echo $shift === 'Night' ? 'selected' : ''; ?>>
                            Night
                        </option>

                    </select>
                </div>

                <div class="form-group">
                    <label>Placement Start Date *</label>
                    <input type="date" name="start_date"
                           value="<?php echo e($startDate); ?>" required>
                </div>

                <div class="form-group">
                    <label>Placement End Date *</label>
                    <input type="date" name="end_date"
                           value="<?php echo e($endDate); ?>" required>
                </div>

            </div>

            <div class="buttons">

                <button type="submit">
                    <?php
                    echo $editId > 0
                        ? "Update Placement"
                        : "Save Placement";
                    ?>
                </button>

                <?php if ($editId > 0): ?>

                    <a href="clinical_placement.php" class="btn cancel">
                        Cancel Editing
                    </a>

                <?php endif; ?>

            </div>

        </form>

    </div>

    <!-- SAVED RECORDS -->

    <div class="card">

        <h2>Registered Clinical Placement Students</h2>

        <div class="table-container">

            <table>

                <thead>

                    <tr>
                        <th>No.</th>
                        <th>Student Name</th>
                        <th>HTIN</th>
                        <th>Course</th>
                        <th>Facility</th>
                        <th>Ward</th>
                        <th>Time</th>
                        <th>Shift</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>

                </thead>

                <tbody>

                <?php if ($placements && $placements->num_rows > 0): ?>

                    <?php $number = 1; ?>

                    <?php while ($row = $placements->fetch_assoc()): ?>

                        <tr>

                            <td><?php echo $number++; ?></td>

                            <td><?php echo e($row['student_name']); ?></td>

                            <td><?php echo e($row['htin']); ?></td>

                            <td><?php echo e($row['course']); ?></td>

                            <td><?php echo e($row['facility']); ?></td>

                            <td><?php echo e($row['ward']); ?></td>

                            <td><?php echo e($row['placement_time']); ?></td>

                            <td><?php echo e($row['shift']); ?></td>

                            <td><?php echo e($row['start_date']); ?></td>

                            <td><?php echo e($row['end_date']); ?></td>

                            <td class="status">
                                <?php
                                echo e(placementStatus(
                                    $row['start_date'],
                                    $row['end_date']
                                ));
                                ?>
                            </td>

                            <td>

                                <div class="action-buttons">

                                    <a class="edit-btn"
                                       href="clinical_placement.php?edit=<?php echo (int)$row['id']; ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          action="clinical_placement.php"
                                          onsubmit="return confirm('Are you sure you want to delete this placement record?');">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?php echo e($csrfToken); ?>">

                                        <input type="hidden"
                                               name="action"
                                               value="delete">

                                        <input type="hidden"
                                               name="id"
                                               value="<?php echo (int)$row['id']; ?>">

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
                        <td colspan="12" style="text-align:center;">
                            No clinical placement records have been registered yet.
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
