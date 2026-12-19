
<?php
session_start();
require_once __DIR__ . "/db.php";

// Protect student page
if (
    !isset($_SESSION['student_id']) ||
    ($_SESSION['student_role'] ?? '') !== 'Student'
) {
    header("Location: student_login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Determine placement status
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

$studentId = (int)$_SESSION['student_id'];

// Get logged-in student's HTIN
$stmt = $conn->prepare("
    SELECT id, htin, surname, given_name, other_name
    FROM students
    WHERE id = ?
    LIMIT 1
");

$stmt->bind_param("i", $studentId);
$stmt->execute();

$studentResult = $stmt->get_result();
$student = $studentResult->fetch_assoc();
$stmt->close();

if (!$student) {
    session_unset();
    session_destroy();
    header("Location: student_login.php");
    exit;
}

$studentName = trim(
    $student['given_name'] . " " .
    ($student['other_name'] ?? '') . " " .
    $student['surname']
);

$htin = $student['htin'];

// Fetch only this student's placements
$stmt = $conn->prepare("
    SELECT
        student_name,
        htin,
        course,
        facility,
        ward,
        placement_time,
        shift,
        start_date,
        end_date
    FROM clinical_placement
    WHERE htin = ?
    ORDER BY start_date DESC, id DESC
");

$stmt->bind_param("s", $htin);
$stmt->execute();

$placements = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Clinical Placement</title>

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
    margin: 25px auto;
    padding: 15px;
}

.back-link {
    display: inline-block;
    margin-bottom: 20px;
    color: #650d24;
    text-decoration: none;
    font-weight: bold;
}

.card {
    background: white;
    padding: 25px;
    margin-bottom: 22px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.card h2 {
    color: #650d24;
    margin-top: 0;
}

.student-info {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.info-item {
    background: #f7f7f7;
    padding: 14px;
    border-radius: 5px;
}

.info-item strong {
    display: block;
    color: #650d24;
    margin-bottom: 6px;
}

.table-container {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 950px;
    border-collapse: collapse;
}

th, td {
    padding: 13px;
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

.status {
    font-weight: bold;
}

.completed {
    color: #168044;
}

.upcoming {
    color: #b7791f;
}

.ongoing {
    color: #075985;
}

.empty {
    background: #fff3cd;
    color: #664d03;
    padding: 18px;
    border-radius: 5px;
}

@media(max-width: 650px) {
    .student-info {
        grid-template-columns: 1fr;
    }

    .card {
        padding: 17px;
    }
}
</style>
</head>

<body>

<div class="header">
    <h1>My Clinical Placement</h1>
    <p>Lubega Institute of Nursing and Health Professionals</p>
    <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
</div>

<div class="container">

    <a href="student_dashboard.php" class="back-link">
        ← Back to Student Dashboard
    </a>

    <div class="card">
        <h2>Student Information</h2>

        <div class="student-info">
            <div class="info-item">
                <strong>Student Name</strong>
                <?php echo e($studentName); ?>
            </div>

            <div class="info-item">
                <strong>HTIN / Student Number</strong>
                <?php echo e($htin); ?>
            </div>
        </div>
    </div>

    <div class="card">
        <h2>My Clinical Placement Records</h2>

        <?php if ($placements->num_rows > 0): ?>

            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Course</th>
                            <th>Hospital / Facility</th>
                            <th>Ward</th>
                            <th>Placement Time</th>
                            <th>Shift</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php $number = 1; ?>

                    <?php while ($row = $placements->fetch_assoc()): ?>

                        <?php
                        $status = placementStatus(
                            $row['start_date'],
                            $row['end_date']
                        );

                        $statusClass = 'ongoing';

                        if ($status === 'Completed') {
                            $statusClass = 'completed';
                        } elseif ($status === 'Upcoming') {
                            $statusClass = 'upcoming';
                        }
                        ?>

                        <tr>
                            <td><?php echo $number++; ?></td>
                            <td><?php echo e($row['course']); ?></td>
                            <td><?php echo e($row['facility']); ?></td>
                            <td><?php echo e($row['ward']); ?></td>
                            <td><?php echo e($row['placement_time']); ?></td>
                            <td><?php echo e($row['shift']); ?></td>
                            <td><?php echo e($row['start_date']); ?></td>
                            <td><?php echo e($row['end_date']); ?></td>
                            <td class="status <?php echo e($statusClass); ?>">
                                <?php echo e($status); ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

        <?php else: ?>

            <div class="empty">
                No clinical placement has been registered for your HTIN yet.
                Please contact the Clinical Officer for assistance.
            </div>

        <?php endif; ?>
    </div>

</div>

</body>
</html>

<?php
$stmt->close();
?>
