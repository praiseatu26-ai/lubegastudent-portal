
<?php
session_start();
require_once __DIR__ . "/db.php";

// ACCESS CONTROL
$staffId = $_SESSION['staff_id'] ?? null;
$currentRole = trim($_SESSION['staff_role'] ?? $_SESSION['role'] ?? '');

$allowedRoles = ['Super Admin', 'Admin', 'Academic Registrar'];

if (empty($staffId) || !in_array(strtolower($currentRole), array_map('strtolower', $allowedRoles), true)) {
    header("Location: staff_login.php");
    exit;
}

$dashboardLink = strtolower($currentRole) === 'academic registrar'
    ? 'academic_registrar.php'
    : 'index.php';

// SECURITY TOKEN
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function clean($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$error = "";

$form = [
    "id" => "",
    "level_of_study" => "",
    "class_day" => "",
    "time_slot" => "",
    "subject" => "",
    "lecturer" => "",
    "set_name" => ""
];

$levels = ["Certificate", "Diploma", "Bachelor's"];

$days = [
    "Monday", "Tuesday", "Wednesday", "Thursday",
    "Friday", "Saturday", "Sunday"
];

// HANDLE FORM SUBMISSIONS
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $token = $_POST['csrf_token'] ?? '';

    if (!is_string($token) || !hash_equals($_SESSION['csrf_token'], $token)) {

        $error = "Invalid request. Please refresh the page.";

    } else {

        $action = $_POST['action'] ?? '';

        // DELETE
        if ($action === "delete") {

            $id = (int)($_POST['id'] ?? 0);

            if ($id > 0) {
                $stmt = $conn->prepare("DELETE FROM timetable WHERE id = ?");
                $stmt->bind_param("i", $id);

                if ($stmt->execute()) {
                    $stmt->close();
                    header("Location: timetable.php?deleted=1");
                    exit;
                }

                $error = "Unable to delete timetable entry.";
                $stmt->close();

            } else {
                $error = "Invalid timetable record.";
            }
        }

        // SAVE OR UPDATE
        if ($action === "save") {

            $id = (int)($_POST['id'] ?? 0);

            $form['id'] = $id;
            $form['level_of_study'] = trim($_POST['level_of_study'] ?? '');
            $form['class_day'] = trim($_POST['class_day'] ?? '');
            $form['time_slot'] = trim($_POST['time_slot'] ?? '');
            $form['subject'] = trim($_POST['subject'] ?? '');
            $form['lecturer'] = trim($_POST['lecturer'] ?? '');
            $form['set_name'] = trim($_POST['set_name'] ?? '');

            if (
                $form['level_of_study'] === '' ||
                $form['class_day'] === '' ||
                $form['time_slot'] === '' ||
                $form['subject'] === '' ||
                $form['lecturer'] === '' ||
                $form['set_name'] === ''
            ) {

                $error = "Please fill in all the fields.";

            } elseif (
                !in_array($form['level_of_study'], $levels, true) ||
                !in_array($form['class_day'], $days, true)
            ) {

                $error = "Please select valid options.";

            } else {

                if ($id > 0) {

                    $stmt = $conn->prepare(
                        "UPDATE timetable SET
                            level_of_study = ?,
                            class_day = ?,
                            time_slot = ?,
                            subject = ?,
                            lecturer = ?,
                            set_name = ?
                         WHERE id = ?"
                    );

                    $stmt->bind_param(
                        "ssssssi",
                        $form['level_of_study'],
                        $form['class_day'],
                        $form['time_slot'],
                        $form['subject'],
                        $form['lecturer'],
                        $form['set_name'],
                        $id
                    );

                } else {

                    $stmt = $conn->prepare(
                        "INSERT INTO timetable
                        (level_of_study, class_day, time_slot, subject, lecturer, set_name)
                        VALUES (?, ?, ?, ?, ?, ?)"
                    );

                    $stmt->bind_param(
                        "ssssss",
                        $form['level_of_study'],
                        $form['class_day'],
                        $form['time_slot'],
                        $form['subject'],
                        $form['lecturer'],
                        $form['set_name']
                    );
                }

                if ($stmt->execute()) {
                    $stmt->close();
                    header("Location: timetable.php?saved=1");
                    exit;
                }

                $error = "Unable to save timetable entry. Please try again.";
                $stmt->close();
            }
        }
    }
}

// LOAD RECORD FOR EDITING
if ($_SERVER["REQUEST_METHOD"] !== "POST" && isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    if ($id > 0) {

        $stmt = $conn->prepare("SELECT * FROM timetable WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();

        $result = $stmt->get_result();

        if ($record = $result->fetch_assoc()) {
            $form = $record;
        } else {
            $error = "Timetable entry not found.";
        }

        $stmt->close();
    }
}

// GET ALL TIMETABLE RECORDS
$records = $conn->query("SELECT * FROM timetable ORDER BY id DESC");

if (!$records) {
    die("Unable to load timetable records.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Timetable Management | Lubega Institute</title>

<style>
* { box-sizing: border-box; }

body {
    margin: 0;
    padding: 20px;
    font-family: Arial, sans-serif;
    background: #f4f6f5;
    color: #333;
}

.header {
    background: #650d24;
    color: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.header h1 { margin: 0 0 8px; }
.header p { margin: 5px 0; }

.navigation { margin-bottom: 20px; }

.navigation a {
    display: inline-block;
    background: #168044;
    color: white;
    text-decoration: none;
    padding: 11px 17px;
    border-radius: 5px;
    margin: 4px;
}

.navigation a:hover { background: #106333; }

.container {
    background: white;
    padding: 25px;
    border-radius: 8px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

h2 {
    color: #650d24;
    margin-top: 0;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

.field label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
}

.field input, .field select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

.field input:focus, .field select:focus {
    outline: none;
    border-color: #168044;
}

.save-btn {
    background: #168044;
    color: white;
    border: none;
    padding: 13px 25px;
    border-radius: 5px;
    cursor: pointer;
    margin-top: 20px;
    font-size: 15px;
}

.save-btn:hover { background: #106333; }

.cancel-btn {
    display: inline-block;
    background: #777;
    color: white;
    text-decoration: none;
    padding: 12px 18px;
    border-radius: 5px;
    margin-left: 8px;
}

.message {
    padding: 13px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.success {
    background: #d9f2e2;
    color: #146534;
}

.error {
    background: #f8dddd;
    color: #9b1c1c;
}

.table-wrap { overflow-x: auto; }

table {
    width: 100%;
    min-width: 850px;
    border-collapse: collapse;
}

th {
    background: #650d24;
    color: white;
    padding: 14px;
    text-align: left;
}

td {
    padding: 13px;
    border-bottom: 1px solid #ddd;
}

tr:hover { background: #f7f7f7; }

.edit-btn, .delete-btn {
    display: inline-block;
    padding: 8px 12px;
    border-radius: 4px;
    color: white;
    text-decoration: none;
    border: none;
    cursor: pointer;
    font-size: 13px;
}

.edit-btn { background: #168044; }
.delete-btn { background: #b42332; }
.delete-form { display: inline; }

@media(max-width: 650px) {
    body { padding: 10px; }
    .form-grid { grid-template-columns: 1fr; }
    .container { padding: 15px; }
}
</style>
</head>

<body>

<div class="header">
    <h1>Timetable Management</h1>
    <p>LUBEGA INSTITUTE OF NURSING AND HEALTH PROFESSIONALS</p>
    <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
</div>

<div class="navigation">
    <a href="<?php echo clean($dashboardLink); ?>">Back to Dashboard</a>
</div>

<div class="container">

    <h2>
        <?php echo !empty($form['id']) ? "Edit Timetable Entry" : "Add Timetable Entry"; ?>
    </h2>

    <?php if (isset($_GET['saved'])): ?>
        <div class="message success">Timetable entry saved successfully.</div>
    <?php endif; ?>

    <?php if (isset($_GET['deleted'])): ?>
        <div class="message success">Timetable entry deleted successfully.</div>
    <?php endif; ?>

    <?php if ($error !== ""): ?>
        <div class="message error"><?php echo clean($error); ?></div>
    <?php endif; ?>

    <form method="POST" action="timetable.php">

        <input type="hidden" name="csrf_token" value="<?php echo clean($_SESSION['csrf_token']); ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?php echo clean($form['id']); ?>">

        <div class="form-grid">

            <div class="field">
                <label>Level of Study</label>
                <select name="level_of_study" required>
                    <option value="">Select Level</option>
                    <?php foreach ($levels as $level): ?>
                        <option value="<?php echo clean($level); ?>"
                            <?php echo $form['level_of_study'] === $level ? 'selected' : ''; ?>>
                            <?php echo clean($level); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label>Day</label>
                <select name="class_day" required>
                    <option value="">Select Day</option>
                    <?php foreach ($days as $day): ?>
                        <option value="<?php echo clean($day); ?>"
                            <?php echo $form['class_day'] === $day ? 'selected' : ''; ?>>
                            <?php echo clean($day); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label>Time</label>
                <input type="text" name="time_slot"
                    placeholder="e.g. 8:00 AM - 10:00 AM"
                    value="<?php echo clean($form['time_slot']); ?>" required>
            </div>

            <div class="field">
                <label>Subject</label>
                <input type="text" name="subject"
                    placeholder="Enter subject"
                    value="<?php echo clean($form['subject']); ?>" required>
            </div>

            <div class="field">
                <label>Lecturer</label>
                <input type="text" name="lecturer"
                    placeholder="Enter lecturer name"
                    value="<?php echo clean($form['lecturer']); ?>" required>
            </div>

            <div class="field">
                <label>Set</label>
                <input type="text" name="set_name"
                    placeholder="e.g. LLA, 10B, 5B"
                    value="<?php echo clean($form['set_name']); ?>" required>
            </div>

        </div>

        <button type="submit" class="save-btn">
            <?php echo !empty($form['id']) ? "Update Timetable" : "Save Timetable"; ?>
        </button>

        <?php if (!empty($form['id'])): ?>
            <a href="timetable.php" class="cancel-btn">Cancel Edit</a>
        <?php endif; ?>

    </form>
</div>

<div class="container">

    <h2>Saved Timetable Records</h2>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>No.</th>
                    <th>Level of Study</th>
                    <th>Day</th>
                    <th>Time</th>
                    <th>Subject</th>
                    <th>Lecturer</th>
                    <th>Set</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($records->num_rows > 0): ?>
                    <?php $number = 1; ?>

                    <?php while ($row = $records->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $number++; ?></td>
                            <td><?php echo clean($row['level_of_study']); ?></td>
                            <td><?php echo clean($row['class_day']); ?></td>
                            <td><?php echo clean($row['time_slot']); ?></td>
                            <td><?php echo clean($row['subject']); ?></td>
                            <td><?php echo clean($row['lecturer']); ?></td>
                            <td><?php echo clean($row['set_name']); ?></td>
                            <td>
                                <a class="edit-btn"
                                   href="timetable.php?edit=<?php echo (int)$row['id']; ?>">
                                    Edit
                                </a>

                                <form method="POST" action="timetable.php"
                                      class="delete-form"
                                      onsubmit="return confirm('Are you sure you want to delete this timetable entry?');">

                                    <input type="hidden" name="csrf_token"
                                           value="<?php echo clean($_SESSION['csrf_token']); ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id"
                                           value="<?php echo (int)$row['id']; ?>">

                                    <button type="submit" class="delete-btn">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align:center;">
                            No timetable records have been added yet.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</body>
</html>
