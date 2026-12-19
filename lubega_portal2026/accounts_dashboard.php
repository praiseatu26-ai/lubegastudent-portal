
<?php
session_start();
require_once __DIR__ . "/db.php";

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function money($amount) {
    return "UGX " . number_format((float)$amount, 2);
}

$message = "";
$search = trim($_GET["search"] ?? "");
$selected_student_id = (int)($_GET["student_id"] ?? 0);

/* FINANCIAL DASHBOARD STATISTICS */

$total_students = 0;
$total_fee_structures = 0;
$total_collected = 0;
$total_expected = 0;
$total_outstanding = 0;

$result = $conn->query("SELECT COUNT(*) AS total FROM students");
if ($result) {
    $total_students = (int)$result->fetch_assoc()["total"];
}

$result = $conn->query("SELECT COUNT(*) AS total FROM programme_fees");
if ($result) {
    $total_fee_structures = (int)$result->fetch_assoc()["total"];
}

$result = $conn->query(
    "SELECT COALESCE(SUM(amount_paid), 0) AS total
     FROM student_payments"
);
if ($result) {
    $total_collected = (float)$result->fetch_assoc()["total"];
}

/* Expected fees for registered students with matching fee structures */
$result = $conn->query(
    "SELECT COALESCE(SUM(pf.total_fees), 0) AS total
     FROM students s
     INNER JOIN programme_fees pf
       ON pf.level_of_study = s.level_of_study
      AND pf.programme = s.programme
      AND pf.intake = s.intake"
);

if ($result) {
    $total_expected = (float)$result->fetch_assoc()["total"];
}

$total_outstanding = max(0, $total_expected - $total_collected);

/* SEARCH STUDENTS */
$students = null;

if ($search !== "") {
    $search_term = "%" . $search . "%";

    $stmt = $conn->prepare(
        "SELECT
            s.id,
            s.htin,
            s.surname,
            s.given_name,
            s.other_name,
            s.level_of_study,
            s.programme,
            s.intake,
            COALESCE(pf.total_fees, 0) AS total_fees,
            COALESCE(pay.amount_paid, 0) AS amount_paid
         FROM students s
         LEFT JOIN programme_fees pf
           ON pf.level_of_study = s.level_of_study
          AND pf.programme = s.programme
          AND pf.intake = s.intake
         LEFT JOIN (
            SELECT student_id, SUM(amount_paid) AS amount_paid
            FROM student_payments
            GROUP BY student_id
         ) pay ON pay.student_id = s.id
         WHERE s.htin LIKE ?
            OR s.surname LIKE ?
            OR s.given_name LIKE ?
            OR s.other_name LIKE ?
         ORDER BY s.surname, s.given_name"
    );

    $stmt->bind_param(
        "ssss",
        $search_term,
        $search_term,
        $search_term,
        $search_term
    );

    $stmt->execute();
    $students = $stmt->get_result();
    $stmt->close();
}

/* SELECTED STUDENT FINANCIAL DETAILS */
$selected_student = null;
$payment_history = null;

if ($selected_student_id > 0) {

    $stmt = $conn->prepare(
        "SELECT
            s.*,
            COALESCE(pf.total_fees, 0) AS total_fees,
            COALESCE(pay.amount_paid, 0) AS amount_paid
         FROM students s
         LEFT JOIN programme_fees pf
           ON pf.level_of_study = s.level_of_study
          AND pf.programme = s.programme
          AND pf.intake = s.intake
         LEFT JOIN (
            SELECT student_id, SUM(amount_paid) AS amount_paid
            FROM student_payments
            GROUP BY student_id
         ) pay ON pay.student_id = s.id
         WHERE s.id = ?"
    );

    $stmt->bind_param("i", $selected_student_id);
    $stmt->execute();

    $selected_student = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($selected_student) {
        $stmt = $conn->prepare(
            "SELECT *
             FROM student_payments
             WHERE student_id = ?
             ORDER BY payment_date DESC, id DESC"
        );

        $stmt->bind_param("i", $selected_student_id);
        $stmt->execute();
        $payment_history = $stmt->get_result();
        $stmt->close();
    }
}

/* RECENT PAYMENTS */
$recent_payments = $conn->query(
    "SELECT
        p.*,
        s.htin,
        s.surname,
        s.given_name,
        s.other_name
     FROM student_payments p
     INNER JOIN students s ON s.id = p.student_id
     ORDER BY p.payment_date DESC, p.id DESC
     LIMIT 10"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Accounts Dashboard | Lubega Students Portal</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f3f5f3;
    color: #333;
}

header {
    background: #650b24;
    color: white;
    padding: 25px 28px;
}

header h1 {
    margin: 0 0 10px;
    font-size: 29px;
}

header p {
    margin: 0;
    font-size: 18px;
}

.container {
    max-width: 1500px;
    margin: 25px auto;
    padding: 0 20px;
}

.welcome {
    background: white;
    padding: 28px;
    border-left: 6px solid #087b43;
    border-radius: 10px;
    margin-bottom: 30px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.06);
}

.welcome h2 {
    color: #650b24;
    margin-top: 0;
}

.welcome p {
    font-size: 17px;
}

.motto {
    font-weight: bold;
    margin-bottom: 0;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 25px;
}

.action-link {
    display: inline-block;
    padding: 12px 18px;
    background: #087b43;
    color: white;
    text-decoration: none;
    border-radius: 6px;
}

.action-link:hover {
    background: #056235;
}

.stats {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 22px;
    margin-bottom: 30px;
}

.stat-card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    border-top: 6px solid #087b43;
    box-shadow: 0 3px 10px rgba(0,0,0,0.06);
}

.stat-card h3 {
    color: #666;
    font-size: 18px;
    margin-top: 0;
}

.stat-card p {
    font-size: 27px;
    font-weight: bold;
    color: #650b24;
    margin-bottom: 0;
}

.card {
    background: white;
    padding: 25px;
    border-radius: 10px;
    margin-bottom: 28px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.06);
}

.card h2 {
    color: #650b24;
    margin-top: 0;
}

.search-form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.search-form input {
    flex: 1;
    min-width: 230px;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 16px;
}

button {
    background: #087b43;
    color: white;
    border: none;
    padding: 12px 20px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 15px;
}

button:hover {
    background: #056235;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 850px;
}

th, td {
    padding: 13px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background: #650b24;
    color: white;
}

.view-link {
    background: #087b43;
    color: white;
    padding: 8px 12px;
    border-radius: 4px;
    text-decoration: none;
    display: inline-block;
}

.detail-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 15px;
}

.detail-item {
    background: #f5f6f5;
    padding: 15px;
    border-radius: 6px;
}

.detail-item strong {
    display: block;
    color: #650b24;
    margin-bottom: 6px;
}

.percentage {
    font-size: 24px;
    color: #087b43;
    font-weight: bold;
}

.no-data {
    padding: 18px;
    background: #f5f5f5;
    border-radius: 5px;
}

@media(max-width: 700px) {
    .stats {
        grid-template-columns: 1fr;
    }

    .detail-grid {
        grid-template-columns: 1fr;
    }

    header h1 {
        font-size: 23px;
    }
}
</style>
</head>

<body>

<header>
    <h1>LUBEGA STUDENTS PORTAL</h1>
    <p>ACCOUNTS DASHBOARD</p>
</header>

<div class="container">

    <div class="welcome">
        <h2>Welcome to the Accounts Dashboard</h2>

        <p>
            Manage programme fees, student payments and financial records.
        </p>

        <p class="motto">
            ENTER TO LEARN, GO FORTH TO SERVE
        </p>
    </div>

    <div class="actions">
        <a href="programme_fees.php" class="action-link">
            Manage Programme Fees
        </a>
    </div>

    <!-- FINANCIAL STATISTICS -->
    <div class="stats">

        <div class="stat-card">
            <h3>Total Registered Students</h3>
            <p><?= number_format($total_students) ?></p>
        </div>

        <div class="stat-card">
            <h3>Programme Fee Structures</h3>
            <p><?= number_format($total_fee_structures) ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Fees Collected</h3>
            <p><?= money($total_collected) ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Expected Fees</h3>
            <p><?= money($total_expected) ?></p>
        </div>

        <div class="stat-card">
            <h3>Total Outstanding Balances</h3>
            <p><?= money($total_outstanding) ?></p>
        </div>

    </div>

    <!-- STUDENT SEARCH -->
    <div class="card">

        <h2>Search for a Student</h2>

        <p>
            Search using the student's name or HTIN.
        </p>

        <form method="GET" class="search-form">

            <input
                type="text"
                name="search"
                placeholder="Enter student name or HTIN"
                value="<?= clean($search) ?>"
                required
            >

            <button type="submit">Search Student</button>

        </form>

        <?php if ($search !== ""): ?>

            <h3>Search Results</h3>

            <div class="table-wrap">

                <table>
                    <thead>
                        <tr>
                            <th>HTIN</th>
                            <th>Student Name</th>
                            <th>Programme</th>
                            <th>Intake</th>
                            <th>Total Fees</th>
                            <th>Amount Paid</th>
                            <th>Balance</th>
                            <th>Details</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($students && $students->num_rows > 0): ?>

                        <?php while ($student = $students->fetch_assoc()): ?>

                            <?php
                            $balance = max(
                                0,
                                (float)$student["total_fees"] -
                                (float)$student["amount_paid"]
                            );
                            ?>

                            <tr>
                                <td><?= clean($student["htin"]) ?></td>

                                <td>
                                    <?= clean(
                                        $student["surname"] . " " .
                                        $student["given_name"] . " " .
                                        $student["other_name"]
                                    ) ?>
                                </td>

                                <td><?= clean($student["programme"]) ?></td>

                                <td><?= clean($student["intake"]) ?></td>

                                <td><?= money($student["total_fees"]) ?></td>

                                <td><?= money($student["amount_paid"]) ?></td>

                                <td><?= money($balance) ?></td>

                                <td>
                                    <a class="view-link"
                                       href="accounts_dashboard.php?search=<?= urlencode($search) ?>&student_id=<?= (int)$student["id"] ?>">
                                        View Details
                                    </a>
                                </td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="8">No matching student found.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

        <?php endif; ?>

    </div>

    <!-- SELECTED STUDENT DETAILS -->
    <?php if ($selected_student): ?>

        <?php
        $total_fees = (float)$selected_student["total_fees"];
        $amount_paid = (float)$selected_student["amount_paid"];
        $balance = max(0, $total_fees - $amount_paid);

        $percentage = $total_fees > 0
            ? min(100, ($amount_paid / $total_fees) * 100)
            : 0;
        ?>

        <div class="card">

            <h2>Student Financial Details</h2>

            <div class="detail-grid">

                <div class="detail-item">
                    <strong>HTIN</strong>
                    <?= clean($selected_student["htin"]) ?>
                </div>

                <div class="detail-item">
                    <strong>Student Name</strong>
                    <?= clean(
                        $selected_student["surname"] . " " .
                        $selected_student["given_name"] . " " .
                        $selected_student["other_name"]
                    ) ?>
                </div>

                <div class="detail-item">
                    <strong>Level of Study</strong>
                    <?= clean($selected_student["level_of_study"]) ?>
                </div>

                <div class="detail-item">
                    <strong>Programme</strong>
                    <?= clean($selected_student["programme"]) ?>
                </div>

                <div class="detail-item">
                    <strong>Intake</strong>
                    <?= clean($selected_student["intake"]) ?>
                </div>

                <div class="detail-item">
                    <strong>Total Programme Fees</strong>
                    <?= $total_fees > 0 ? money($total_fees) : "Fee not set" ?>
                </div>

                <div class="detail-item">
                    <strong>Total Amount Paid</strong>
                    <?= money($amount_paid) ?>
                </div>

                <div class="detail-item">
                    <strong>Outstanding Balance</strong>
                    <?= money($balance) ?>
                </div>

                <div class="detail-item">
                    <strong>Percentage Paid</strong>
                    <span class="percentage">
                        <?= number_format($percentage, 1) ?>%
                    </span>
                </div>

            </div>

            <h3>Student Payment History</h3>

            <div class="table-wrap">

                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Payment Date</th>
                            <th>Amount Paid</th>
                            <th>Payment Method</th>
                            <th>Reference</th>
                            <th>Recorded By</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($payment_history && $payment_history->num_rows > 0): ?>

                        <?php $number = 1; ?>

                        <?php while ($payment = $payment_history->fetch_assoc()): ?>

                            <tr>
                                <td><?= $number++ ?></td>
                                <td><?= clean($payment["payment_date"]) ?></td>
                                <td><?= money($payment["amount_paid"]) ?></td>
                                <td><?= clean($payment["payment_method"]) ?></td>
                                <td><?= clean($payment["payment_reference"]) ?></td>
                                <td><?= clean($payment["recorded_by"]) ?></td>
                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="6">No payments recorded for this student.</td>
                        </tr>

                    <?php endif; ?>

                    </tbody>
                </table>

            </div>

        </div>

    <?php elseif ($selected_student_id > 0): ?>

        <div class="card">
            Student record not found.
        </div>

    <?php endif; ?>

    <!-- RECENT PAYMENTS -->
    <div class="card">

        <h2>Recent Student Payments</h2>

        <div class="table-wrap">

            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Payment Date</th>
                        <th>HTIN</th>
                        <th>Student Name</th>
                        <th>Amount Paid</th>
                        <th>Payment Method</th>
                        <th>Reference</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($recent_payments && $recent_payments->num_rows > 0): ?>

                    <?php $number = 1; ?>

                    <?php while ($payment = $recent_payments->fetch_assoc()): ?>

                        <tr>
                            <td><?= $number++ ?></td>

                            <td><?= clean($payment["payment_date"]) ?></td>

                            <td><?= clean($payment["htin"]) ?></td>

                            <td>
                                <?= clean(
                                    $payment["surname"] . " " .
                                    $payment["given_name"] . " " .
                                    $payment["other_name"]
                                ) ?>
                            </td>

                            <td><?= money($payment["amount_paid"]) ?></td>

                            <td><?= clean($payment["payment_method"]) ?></td>

                            <td><?= clean($payment["payment_reference"]) ?></td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="7">No payments have been recorded yet.</td>
                    </tr>

                <?php endif; ?>

                </tbody>
            </table>

        </div>

    </div>

</div>

</body>
</html>
