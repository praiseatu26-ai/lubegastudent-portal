
<?php
require_once __DIR__ . "/db.php";

$today = date('Y-m-d');

// Placement statistics
$totalQuery = $conn->query("
    SELECT COUNT(*) AS total
    FROM clinical_placement
");

$activeQuery = $conn->query("
    SELECT COUNT(*) AS total
    FROM clinical_placement
    WHERE CURDATE() BETWEEN start_date AND end_date
");

$completedQuery = $conn->query("
    SELECT COUNT(*) AS total
    FROM clinical_placement
    WHERE end_date < CURDATE()
");

$upcomingQuery = $conn->query("
    SELECT COUNT(*) AS total
    FROM clinical_placement
    WHERE start_date > CURDATE()
");

$total = (int)$totalQuery->fetch_assoc()['total'];
$active = (int)$activeQuery->fetch_assoc()['total'];
$completed = (int)$completedQuery->fetch_assoc()['total'];
$upcoming = (int)$upcomingQuery->fetch_assoc()['total'];

// Reports grouped by clinical facility
$facilityReport = $conn->query("
    SELECT facility, COUNT(*) AS total
    FROM clinical_placement
    GROUP BY facility
    ORDER BY total DESC
");

// Reports grouped by course
$courseReport = $conn->query("
    SELECT course, COUNT(*) AS total
    FROM clinical_placement
    GROUP BY course
    ORDER BY total DESC
");

// Detailed placement records
$records = $conn->query("
    SELECT *
    FROM clinical_placement
    ORDER BY start_date DESC, id DESC
");

function getPlacementStatus($start, $end) {
    $today = date('Y-m-d');

    if ($end < $today) {
        return "Completed";
    } elseif ($start > $today) {
        return "Upcoming";
    }

    return "On Placement";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Clinical Placement Reports</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f5f4;
    color: #333;
}

header {
    background: #650d2b;
    color: white;
    padding: 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 10px;
}

header h2 {
    margin: 0;
}

header a {
    background: #168447;
    color: white;
    padding: 10px 16px;
    border-radius: 5px;
    text-decoration: none;
}

.container {
    width: 95%;
    max-width: 1400px;
    margin: 25px auto;
}

.cards {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 18px;
    margin-bottom: 25px;
}

.card {
    background: white;
    padding: 22px;
    border-radius: 8px;
    border-left: 5px solid #168447;
    box-shadow: 0 2px 7px rgba(0,0,0,0.06);
}

.card h3 {
    margin: 0 0 12px;
    font-size: 15px;
    color: #666;
}

.card .number {
    font-size: 30px;
    font-weight: bold;
    color: #650d2b;
}

.section {
    background: white;
    padding: 22px;
    margin-bottom: 25px;
    border-radius: 8px;
}

.section h3 {
    color: #650d2b;
    margin-top: 0;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 650px;
    border-collapse: collapse;
}

th {
    background: #650d2b;
    color: white;
    padding: 12px;
    text-align: left;
}

td {
    padding: 11px;
    border-bottom: 1px solid #ddd;
}

.print-button {
    background: #168447;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 5px;
    cursor: pointer;
    margin-bottom: 20px;
}

.status {
    font-weight: bold;
}

footer {
    text-align: center;
    color: #777;
    padding: 20px;
}

@media print {
    header a,
    .print-button {
        display: none;
    }

    body {
        background: white;
    }

    .container {
        width: 100%;
        margin: 0;
    }

    .section,
    .card {
        box-shadow: none;
        break-inside: avoid;
    }
}
</style>
</head>

<body>

<header>
    <h2>Clinical Placement Reports</h2>
    <a href="clinical_officer_dashboard.php">Back to Dashboard</a>
</header>

<div class="container">

    <button class="print-button" onclick="window.print()">
        Print Placement Report
    </button>

    <div class="section">
        <h3>Placement Report Summary</h3>
        <p>
            Report generated on:
            <strong><?php echo date('d M Y'); ?></strong>
        </p>
    </div>

    <div class="cards">

        <div class="card">
            <h3>Total Placements</h3>
            <div class="number"><?php echo $total; ?></div>
        </div>

        <div class="card">
            <h3>Currently on Placement</h3>
            <div class="number"><?php echo $active; ?></div>
        </div>

        <div class="card">
            <h3>Completed Placements</h3>
            <div class="number"><?php echo $completed; ?></div>
        </div>

        <div class="card">
            <h3>Upcoming Placements</h3>
            <div class="number"><?php echo $upcoming; ?></div>
        </div>

    </div>

    <div class="section">
        <h3>Placements by Clinical Facility</h3>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Hospital / Clinical Facility</th>
                        <th>Total Placements</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($facilityReport && $facilityReport->num_rows > 0): ?>
                    <?php $number = 1; ?>
                    <?php while ($row = $facilityReport->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $number++; ?></td>
                            <td><?php echo htmlspecialchars($row['facility']); ?></td>
                            <td><?php echo (int)$row['total']; ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3">No facility records available.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="section">
        <h3>Placements by Course</h3>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Course</th>
                        <th>Total Placements</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($courseReport && $courseReport->num_rows > 0): ?>
                    <?php $number = 1; ?>
                    <?php while ($row = $courseReport->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $number++; ?></td>
                            <td><?php echo htmlspecialchars($row['course']); ?></td>
                            <td><?php echo (int)$row['total']; ?></td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="3">No course records available.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="section">
        <h3>Detailed Clinical Placement Records</h3>

        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Student Name</th>
                        <th>HTIN</th>
                        <th>Course</th>
                        <th>Facility</th>
                        <th>Ward</th>
                        <th>Shift</th>
                        <th>Start Date</th>
                        <th>End Date</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($records && $records->num_rows > 0): ?>
                    <?php $number = 1; ?>
                    <?php while ($row = $records->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo $number++; ?></td>
                            <td><?php echo htmlspecialchars($row['student_name']); ?></td>
                            <td><?php echo htmlspecialchars($row['htin']); ?></td>
                            <td><?php echo htmlspecialchars($row['course']); ?></td>
                            <td><?php echo htmlspecialchars($row['facility']); ?></td>
                            <td><?php echo htmlspecialchars($row['ward']); ?></td>
                            <td><?php echo htmlspecialchars($row['shift']); ?></td>
                            <td><?php echo htmlspecialchars($row['start_date']); ?></td>
                            <td><?php echo htmlspecialchars($row['end_date']); ?></td>
                            <td class="status">
                                <?php
                                echo getPlacementStatus(
                                    $row['start_date'],
                                    $row['end_date']
                                );
                                ?>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="10">No placement records available.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<footer>
    Lubega Institute of Nursing and Health Professionals
</footer>

</body>
</html>

<?php
$conn->close();
?>
