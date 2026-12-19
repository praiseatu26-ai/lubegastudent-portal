
<?php
session_start();
require_once __DIR__ . "/db.php";

// STAFF LOGIN CHECK
if (empty($_SESSION['staff_id']) || empty($_SESSION['staff_role'])) {
    header("Location: staff_login.php");
    exit;
}

$role = strtolower(trim($_SESSION['staff_role']));

$allowedRoles = [
    'super admin',
    'admin',
    'academic registrar',
    'it teacher'
];

if (!in_array($role, $allowedRoles, true)) {
    http_response_code(403);
    exit("Access denied. You are not authorised to manage announcements.");
}

// DASHBOARD LINK
$dashboardLink = 'index.php';

if ($role === 'academic registrar') {
    $dashboardLink = 'academic_registrar.php';
} elseif ($role === 'it teacher') {
    $dashboardLink = 'it_teacher_dashboard.php';
}

// SECURITY TOKEN
if (empty($_SESSION['announcement_csrf'])) {
    $_SESSION['announcement_csrf'] = bin2hex(random_bytes(32));
}

$csrfToken = $_SESSION['announcement_csrf'];

function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

$message = "";
$messageType = "success";

$editId = 0;
$title = "";
$announcementMessage = "";
$status = "Draft";

// HANDLE FORM SUBMISSIONS
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $submittedToken = $_POST['csrf_token'] ?? '';

    if (
        !is_string($submittedToken) ||
        !hash_equals($csrfToken, $submittedToken)
    ) {

        $message = "Invalid request. Please refresh the page and try again.";
        $messageType = "error";

    } else {

        $action = $_POST['action'] ?? '';

        // DELETE ANNOUNCEMENT
        if ($action === 'delete') {

            $deleteId = (int)($_POST['id'] ?? 0);

            if ($deleteId <= 0) {

                $message = "Invalid announcement record.";
                $messageType = "error";

            } else {

                $stmt = $conn->prepare(
                    "DELETE FROM announcements WHERE id = ?"
                );

                if ($stmt) {

                    $stmt->bind_param("i", $deleteId);

                    if ($stmt->execute()) {
                        $stmt->close();
                        header("Location: announcements.php?deleted=1");
                        exit;
                    }

                    $message = "Unable to delete announcement.";
                    $messageType = "error";
                    $stmt->close();

                } else {

                    $message = "Database error. Unable to delete announcement.";
                    $messageType = "error";
                }
            }
        }

        // CREATE OR UPDATE ANNOUNCEMENT
        if ($action === 'save') {

            $editId = (int)($_POST['id'] ?? 0);
            $title = trim($_POST['title'] ?? '');
            $announcementMessage = trim($_POST['message'] ?? '');
            $status = $_POST['status'] ?? 'Draft';

            if ($title === '' || $announcementMessage === '') {

                $message = "Please enter the announcement title and message.";
                $messageType = "error";

            } elseif (
                strlen($title) > 200 ||
                !in_array($status, ['Draft', 'Published'], true)
            ) {

                $message = "Please check the title length and announcement status.";
                $messageType = "error";

            } else {

                if ($editId > 0) {

                    // UPDATE EXISTING ANNOUNCEMENT
                    $stmt = $conn->prepare(
                        "UPDATE announcements
                         SET title = ?, message = ?, status = ?
                         WHERE id = ?"
                    );

                    if ($stmt) {

                        $stmt->bind_param(
                            "sssi",
                            $title,
                            $announcementMessage,
                            $status,
                            $editId
                        );

                        if ($stmt->execute()) {
                            $stmt->close();
                            header("Location: announcements.php?updated=1");
                            exit;
                        }

                        $message = "Unable to update announcement.";
                        $messageType = "error";
                        $stmt->close();

                    } else {

                        $message = "Database error. Unable to update announcement.";
                        $messageType = "error";
                    }

                } else {

                    // CREATE NEW ANNOUNCEMENT
                    $postedBy = trim($_SESSION['staff_name'] ?? '');

                    if ($postedBy === '') {
                        $postedBy = $_SESSION['staff_role'];
                    }

                    $stmt = $conn->prepare(
                        "INSERT INTO announcements
                         (title, message, posted_by, status)
                         VALUES (?, ?, ?, ?)"
                    );

                    if ($stmt) {

                        $stmt->bind_param(
                            "ssss",
                            $title,
                            $announcementMessage,
                            $postedBy,
                            $status
                        );

                        if ($stmt->execute()) {
                            $stmt->close();
                            header("Location: announcements.php?saved=1");
                            exit;
                        }

                        $message = "Unable to save announcement.";
                        $messageType = "error";
                        $stmt->close();

                    } else {

                        $message = "Database error. Unable to save announcement.";
                        $messageType = "error";
                    }
                }
            }
        }
    }
}

// SUCCESS MESSAGES
if (isset($_GET['saved'])) {
    $message = "Announcement saved successfully.";
    $messageType = "success";
}

if (isset($_GET['updated'])) {
    $message = "Announcement updated successfully.";
    $messageType = "success";
}

if (isset($_GET['deleted'])) {
    $message = "Announcement deleted successfully.";
    $messageType = "success";
}

// LOAD ANNOUNCEMENT FOR EDITING
if (
    $_SERVER['REQUEST_METHOD'] !== 'POST' &&
    isset($_GET['edit'])
) {

    $editId = (int)$_GET['edit'];

    if ($editId > 0) {

        $stmt = $conn->prepare(
            "SELECT id, title, message, status
             FROM announcements
             WHERE id = ?"
        );

        if ($stmt) {

            $stmt->bind_param("i", $editId);
            $stmt->execute();

            $result = $stmt->get_result();

            if ($record = $result->fetch_assoc()) {

                $title = $record['title'];
                $announcementMessage = $record['message'];
                $status = $record['status'];

            } else {

                $message = "Announcement not found.";
                $messageType = "error";
                $editId = 0;
            }

            $stmt->close();

        } else {

            $message = "Unable to load announcement.";
            $messageType = "error";
            $editId = 0;
        }

    } else {

        $message = "Invalid announcement record.";
        $messageType = "error";
        $editId = 0;
    }
}

// LOAD ALL ANNOUNCEMENTS
$announcements = $conn->query(
    "SELECT *
     FROM announcements
     ORDER BY created_at DESC, id DESC"
);

if (!$announcements) {
    die("Unable to load announcements. Please check the database.");
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Announcements Management | Lubega Institute</title>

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
    margin: 5px 0;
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

.container {
    max-width: 1200px;
    margin: 25px auto;
    padding: 15px;
}

.navigation {
    margin-bottom: 20px;
}

.back-link {
    color: #650d24;
    text-decoration: none;
    font-weight: bold;
}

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

.form-group {
    margin-bottom: 18px;
}

.form-group label {
    display: block;
    margin-bottom: 7px;
    font-weight: bold;
}

.form-group input,
.form-group textarea,
.form-group select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 14px;
    font-family: Arial, sans-serif;
}

.form-group textarea {
    min-height: 150px;
    resize: vertical;
}

.form-group input:focus,
.form-group textarea:focus,
.form-group select:focus {
    outline: none;
    border-color: #168044;
}

.buttons {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
    margin-top: 20px;
}

button, .btn {
    padding: 12px 20px;
    border: none;
    border-radius: 5px;
    background: #168044;
    color: white;
    cursor: pointer;
    text-decoration: none;
    font-size: 14px;
}

button:hover, .btn:hover {
    background: #106333;
}

.cancel {
    background: #777;
}

.table-container {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 12px;
    border: 1px solid #ddd;
    text-align: left;
    font-size: 13px;
    vertical-align: top;
}

th {
    background: #650d24;
    color: white;
}

tr:nth-child(even) {
    background: #f8f8f8;
}

.status {
    font-weight: bold;
}

.published {
    color: #168044;
}

.draft {
    color: #b7791f;
}

.action-buttons {
    display: flex;
    gap: 7px;
    align-items: center;
}

.edit-btn {
    background: #168044;
    color: white;
    padding: 7px 11px;
    border-radius: 4px;
    text-decoration: none;
}

.delete-btn {
    background: #b42332;
    padding: 7px 11px;
}

@media(max-width: 700px) {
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

<div class="header">

    <div>
        <h1>Announcements Management</h1>
        <p>Lubega Institute of Nursing and Health Professionals</p>
        <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
    </div>

    <a href="logout.php" class="logout">Logout</a>

</div>

<div class="container">

    <div class="navigation">
        <a href="<?php echo e($dashboardLink); ?>" class="back-link">
            Back to Dashboard
        </a>
    </div>

    <?php if ($message !== ''): ?>
        <div class="message <?php echo e($messageType); ?>">
            <?php echo e($message); ?>
        </div>
    <?php endif; ?>

    <div class="card">

        <h2>
            <?php
            echo $editId > 0
                ? 'Edit Announcement'
                : 'Create New Announcement';
            ?>
        </h2>

        <form method="POST" action="announcements.php">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo e($csrfToken); ?>"
            >

            <input type="hidden" name="action" value="save">

            <input
                type="hidden"
                name="id"
                value="<?php echo (int)$editId; ?>"
            >

            <div class="form-group">

                <label>Announcement Title *</label>

                <input
                    type="text"
                    name="title"
                    maxlength="200"
                    value="<?php echo e($title); ?>"
                    placeholder="Enter announcement title"
                    required
                >

            </div>

            <div class="form-group">

                <label>Announcement Message *</label>

                <textarea
                    name="message"
                    placeholder="Write the announcement here..."
                    required
                ><?php echo e($announcementMessage); ?></textarea>

            </div>

            <div class="form-group">

                <label>Announcement Status *</label>

                <select name="status" required>

                    <option value="Draft"
                        <?php echo $status === 'Draft' ? 'selected' : ''; ?>>
                        Save as Draft
                    </option>

                    <option value="Published"
                        <?php echo $status === 'Published' ? 'selected' : ''; ?>>
                        Publish for Students
                    </option>

                </select>

            </div>

            <div class="buttons">

                <button type="submit">
                    <?php
                    echo $editId > 0
                        ? 'Update Announcement'
                        : 'Save Announcement';
                    ?>
                </button>

                <?php if ($editId > 0): ?>
                    <a href="announcements.php" class="btn cancel">
                        Cancel Editing
                    </a>
                <?php endif; ?>

            </div>

        </form>

    </div>

    <div class="card">

        <h2>All Announcements</h2>

        <div class="table-container">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Title</th>
                        <th>Message</th>
                        <th>Posted By</th>
                        <th>Status</th>
                        <th>Date Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($announcements->num_rows > 0): ?>

                    <?php $number = 1; ?>

                    <?php while ($row = $announcements->fetch_assoc()): ?>

                        <tr>

                            <td><?php echo $number++; ?></td>

                            <td><?php echo e($row['title']); ?></td>

                            <td><?php echo nl2br(e($row['message'])); ?></td>

                            <td><?php echo e($row['posted_by']); ?></td>

                            <td class="status <?php
                                echo $row['status'] === 'Published'
                                    ? 'published'
                                    : 'draft';
                            ?>">
                                <?php echo e($row['status']); ?>
                            </td>

                            <td><?php echo e($row['created_at']); ?></td>

                            <td>

                                <div class="action-buttons">

                                    <a
                                        class="edit-btn"
                                        href="announcements.php?edit=<?php echo (int)$row['id']; ?>"
                                    >
                                        Edit
                                    </a>

                                    <form
                                        method="POST"
                                        action="announcements.php"
                                        onsubmit="return confirm('Are you sure you want to delete this announcement?');"
                                    >

                                        <input
                                            type="hidden"
                                            name="csrf_token"
                                            value="<?php echo e($csrfToken); ?>"
                                        >

                                        <input
                                            type="hidden"
                                            name="action"
                                            value="delete"
                                        >

                                        <input
                                            type="hidden"
                                            name="id"
                                            value="<?php echo (int)$row['id']; ?>"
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
                        <td colspan="7" style="text-align:center;">
                            No announcements have been created yet.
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
