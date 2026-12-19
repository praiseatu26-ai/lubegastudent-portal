
<?php
require_once __DIR__ . "/db.php";
session_start();

$search = trim($_GET['search'] ?? '');

// Search placements
$sql = "SELECT * FROM clinical_placement";
$params = [];
$types = "";

if ($search !== "") {
    $sql .= " WHERE student_name LIKE ? OR htin LIKE ? OR course LIKE ? OR facility LIKE ?";
    $value = "%" . $search . "%";
    $params = [$value, $value, $value, $value];
    $types = "ssss";
}

$sql .= " ORDER BY start_date DESC, id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}

$stmt->execute();
$result = $stmt->get_result();

function placementStatus($start, $end) {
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
<title>View Students on Placement</title>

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
    background: white;
    padding: 22px;
    border-radius: 8px;
}

.search-box {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    flex-wrap: wrap;
}

.search-box input {
    flex: 1;
    min-width: 220px;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
}

button {
    background: #168447;
    color: white;
    border: none;
    padding: 11px 18px;
    border-radius: 5px;
    cursor: pointer;
}

.reset {
    background: #650d2b;
    color: white;
    padding: 11px 18px;
    border-radius: 5px;
    text-decoration: none;
}

.table-wrapper {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 1150px;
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

tr:hover {
    background: #f5f5f5;
}

.status {
    font-weight: bold;
    color: #168447;
}

.edit {
    background: #168447;
    color: white;
    padding: 7px 10px;
    border-radius: 4px;
    text-decoration: none;
}

.delete {
    background: #b42335;
    color: white;
    border: none;
    padding: 7px 10px;
    border-radius: 4px;
}

.empty {
    text-align: center;
    padding: 25px;
    color: #777;
}
</style>
</head>

<body>

<header>
    <h2>Students on Clinical Placement</h2>
    <a href="clinical_officer_dashboard.php">Back to Dashboard</a>
</header>

<div class="container">

    <h3>Clinical Placement Records</h3>

    <form method="GET" class="search-box">
        <input
            type="text"
            name="search"
            placeholder="Search by student name, HTIN, course or facility"
            value="<?php echo htmlspecialchars($search); ?>"
        >

        <button type="submit">Search</button>

        <a href="view_placements.php" class="reset">Reset</a>
    </form>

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
                    <th>Time</th>
                    <th>Shift</th>
                    <th>Start Date</th>
                    <th>End Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($result->num_rows > 0): ?>

                <?php $number = 1; ?>

                <?php while ($row = $result->fetch_assoc()): ?>

                    <tr>
                        <td><?php echo $number++; ?></td>

                        <td>
                            <?php echo htmlspecialchars($row['student_name']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['htin']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['course']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['facility']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['ward']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['placement_time']); ?>
                        </td>

                        <td>
                            <?php echo htmlspecialchars($row['shift']); ?>
                        </td>

                        <td><?php echo htmlspecialchars($row['start_date']); ?></td>

                        <td><?php echo htmlspecialchars($row['end_date']); ?></td>

                        <td class="status">
                            <?php
                            echo placementStatus(
                                $row['start_date'],
                                $row['end_date']
                            );
                            ?>
                        </td>

                        <td>
                            <a class="edit"
                               href="clinical_placement.php?edit=<?php echo (int)$row['id']; ?>">
                                Edit
                            </a>

                            <form method="POST"
                                  action="clinical_placement.php"
                                  style="display:inline;"
                                  onsubmit="return confirm('Are you sure you want to delete this placement record?');">

                                <input type="hidden" name="delete_id"
                                       value="<?php echo (int)$row['id']; ?>">

                                <input type="hidden" name="csrf_token"
                                       value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">

                                <button type="submit" class="delete">Delete</button>
                            </form>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="12" class="empty">
                        No clinical placement records found.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>
        </table>
    </div>

</div>

</body>
</html>

<?php
$stmt->close();
$conn->close();
?>
