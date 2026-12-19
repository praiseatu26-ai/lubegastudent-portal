
<?php
require_once __DIR__ . "/db.php";

// Count placement records
function placementCount($conn, $condition = "") {
    $sql = "SELECT COUNT(*) AS total FROM clinical_placement";

    if ($condition !== "") {
        $sql .= " WHERE " . $condition;
    }

    $result = $conn->query($sql);

    if ($result) {
        return (int)$result->fetch_assoc()['total'];
    }

    return 0;
}

$totalPlacements = placementCount($conn);

$activePlacements = placementCount(
    $conn,
    "CURDATE() BETWEEN start_date AND end_date"
);

$completedPlacements = placementCount(
    $conn,
    "end_date < CURDATE()"
);

$upcomingPlacements = placementCount(
    $conn,
    "start_date > CURDATE()"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Clinical Officer Dashboard</title>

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

.sidebar {
    width: 250px;
    height: 100vh;
    position: fixed;
    left: 0;
    top: 0;
    background: #650d24;
    padding: 22px 15px;
    color: white;
    overflow-y: auto;
}

.sidebar h2 {
    text-align: center;
    font-size: 20px;
    line-height: 1.5;
    margin-bottom: 30px;
}

.sidebar a {
    display: block;
    padding: 13px;
    margin-bottom: 7px;
    color: white;
    text-decoration: none;
    border-radius: 6px;
    font-size: 14px;
}

.sidebar a:hover,
.sidebar a.active {
    background: #168044;
}

.main {
    margin-left: 250px;
    padding: 25px;
}

.topbar {
    background: white;
    padding: 22px;
    border-radius: 8px;
    border-left: 6px solid #168044;
    margin-bottom: 25px;
}

.topbar h1 {
    color: #650d24;
    margin: 0 0 8px;
}

.topbar p {
    color: #666;
    margin: 0;
}

.stats {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(190px, 1fr));
    gap: 20px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 22px;
    border-radius: 8px;
    border-bottom: 5px solid #168044;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.stat-card h3 {
    color: #650d24;
    font-size: 15px;
}

.number {
    color: #168044;
    font-size: 32px;
    font-weight: bold;
}

.section-title {
    color: #650d24;
    margin-bottom: 18px;
}

.quick-links {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 18px;
}

.quick-card {
    background: white;
    padding: 22px;
    border-radius: 8px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.quick-card h3 {
    color: #650d24;
    margin-top: 0;
}

.quick-card p {
    color: #666;
    font-size: 14px;
    line-height: 1.5;
}

.quick-card a {
    display: inline-block;
    background: #168044;
    color: white;
    text-decoration: none;
    padding: 11px 16px;
    border-radius: 5px;
    margin-top: 8px;
}

.quick-card a:hover {
    background: #106333;
}

@media(max-width: 700px) {
    .sidebar {
        width: 100%;
        height: auto;
        position: relative;
    }

    .main {
        margin-left: 0;
        padding: 15px;
    }
}
</style>
</head>

<body>

<div class="sidebar">

    <h2>LUBEGA INSTITUTE</h2>

    <a href="clinical_officer_dashboard.php" class="active">
        Dashboard
    </a>

    <a href="clinical_placement.php">
        Register Clinical Placement
    </a>

    <a href="view_placements.php">
        View Students on Placement
    </a>

    <a href="placement_reports.php">
        Placement Reports
    </a>

    <a href="logout.php">
        Logout
    </a>

</div>

<div class="main">

    <div class="topbar">
        <h1>Clinical Officer Dashboard</h1>
        <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
    </div>

    <div class="stats">

        <div class="stat-card">
            <h3>Total Placement Records</h3>
            <div class="number">
                <?php echo $totalPlacements; ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Currently on Placement</h3>
            <div class="number">
                <?php echo $activePlacements; ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Completed Placements</h3>
            <div class="number">
                <?php echo $completedPlacements; ?>
            </div>
        </div>

        <div class="stat-card">
            <h3>Upcoming Placements</h3>
            <div class="number">
                <?php echo $upcomingPlacements; ?>
            </div>
        </div>

    </div>

    <h2 class="section-title">
        Clinical Placement Management
    </h2>

    <div class="quick-links">

        <div class="quick-card">
            <h3>Register Clinical Placement</h3>
            <p>
                Register students manually for clinical
                placement at hospitals and other facilities.
            </p>
            <a href="clinical_placement.php">
                Register Student
            </a>
        </div>

        <div class="quick-card">
            <h3>View Students on Placement</h3>
            <p>
                View, search, edit and delete clinical
                placement records.
            </p>
            <a href="view_placements.php">
                View Records
            </a>
        </div>

        <div class="quick-card">
            <h3>Placement Reports</h3>
            <p>
                View placement statistics, facility reports,
                course reports and print reports.
            </p>
            <a href="placement_reports.php">
                View Reports
            </a>
        </div>

    </div>

</div>

</body>
</html>
