
<?php
session_start();
require_once __DIR__ . "/db.php";

/* PROTECT STUDENT PAGE */
if (
    !isset($_SESSION["student_id"]) ||
    ($_SESSION["student_role"] ?? "") !== "Student"
) {
    header("Location: student_login.php");
    exit;
}

$student_id = (int)$_SESSION["student_id"];

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function money($amount) {
    return "UGX " . number_format((float)$amount, 2);
}

/* GET ONLY THE LOGGED-IN STUDENT'S FINANCIAL DETAILS */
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
        pf.total_fees,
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
     WHERE s.id = ?
     LIMIT 1"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$student) {
    session_destroy();
    header("Location: student_login.php");
    exit;
}

/* CALCULATE FINANCIAL SUMMARY */
$fee_set = $student["total_fees"] !== null;

$total_fees = $fee_set ? (float)$student["total_fees"] : 0;
$amount_paid = (float)$student["amount_paid"];
$balance = max(0, $total_fees - $amount_paid);

$percentage = 0;

if ($total_fees > 0) {
    $percentage = min(100, ($amount_paid / $total_fees) * 100);
}

/* GET ONLY THIS STUDENT'S PAYMENT HISTORY */
$stmt = $conn->prepare(
    "SELECT
        payment_date,
        amount_paid,
        payment_method,
        payment_reference,
        recorded_by
     FROM student_payments
     WHERE student_id = ?
     ORDER BY payment_date DESC, id DESC"
);

$stmt->bind_param("i", $student_id);
$stmt->execute();
$payments = $stmt->get_result();
$stmt->close();

$student_name = trim(
    $student["surname"] . " " .
    $student["given_name"] . " " .
    ($student["other_name"] ?? "")
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>My Fees | Lubega Students Portal</title>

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
    padding: 25px;
}

header h1 {
    margin: 0 0 8px;
}

header p {
    margin: 0;
}

.container {
    max-width: 1100px;
    margin: 25px auto;
    padding: 0 18px;
}

.back {
    display: inline-block;
    margin-top: 17px;
    padding: 11px 16px;
    background: #087b43;
    color: white;
    text-decoration: none;
    border-radius: 5px;
}

.card {
    background: white;
    padding: 24px;
    margin-bottom: 23px;
    border-radius: 9px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.06);
}

h2 {
    color: #650b24;
    margin-top: 0;
}

.student-details p {
    margin: 10px 0;
}

.summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 15px;
    margin-top: 22px;
}

.summary-item {
    background: #f3f5f3;
    padding: 18px;
    border-left: 4px solid #087b43;
    border-radius: 5px;
}

.summary-item strong {
    display: block;
    color: #650b24;
    margin-bottom: 10px;
}

.summary-item span {
    font-size: 19px;
    font-weight: bold;
    overflow-wrap: anywhere;
}

.progress-container {
    background: #ddd;
    height: 20px;
    border-radius: 20px;
    overflow: hidden;
    margin-top: 12px;
}

.progress-bar {
    background: #087b43;
    height: 100%;
    border-radius: 20px;
}

.progress-text {
    font-weight: bold;
    color: #087b43;
}

.notice {
    padding: 15px;
    border-left: 5px solid #c58b00;
    background: #fff8e5;
    border-radius: 5px;
    margin-top: 15px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 650px;
    border-collapse: collapse;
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

.empty {
    text-align: center;
    padding: 22px;
    color: #666;
}

@media(max-width: 700px) {
    .summary {
        grid-template-columns: 1fr;
    }

    header h1 {
        font-size: 22px;
    }
}
</style>
</head>

<body>

<header>
    <h1>LUBEGA STUDENTS PORTAL</h1>
    <p>MY FEES AND PAYMENT STATEMENT</p>

    <a href="student_dashboard.php" class="back">
        Back to Student Dashboard
    </a>
</header>

<div class="container">

    <div class="card student-details">

        <h2>My Financial Details</h2>

        <p>
            <strong>Student Name:</strong>
            <?= clean($student_name) ?>
        </p>

        <p>
            <strong>HTIN:</strong>
            <?= clean($student["htin"]) ?>
        </p>

        <p>
            <strong>Level of Study:</strong>
            <?= clean($student["level_of_study"]) ?>
        </p>

        <p>
            <strong>Programme:</strong>
            <?= clean($student["programme"]) ?>
        </p>

        <p>
            <strong>Intake:</strong>
            <?= clean($student["intake"]) ?>
        </p>

    </div>

    <div class="card">

        <h2>My Fees Summary</h2>

        <div class="summary">

            <div class="summary-item">
                <strong>Total Programme Fees</strong>
                <span>
                    <?= $fee_set ? money($total_fees) : "Not yet set" ?>
                </span>
            </div>

            <div class="summary-item">
                <strong>Total Amount Paid</strong>
                <span><?= money($amount_paid) ?></span>
            </div>

            <div class="summary-item">
                <strong>Outstanding Balance</strong>
                <span>
                    <?= $fee_set ? money($balance) : "Not available" ?>
                </span>
            </div>

        </div>

        <?php if ($fee_set): ?>

            <h3>Fees Payment Progress</h3>

            <p class="progress-text">
                <?= number_format($percentage, 1) ?>% Paid
            </p>

            <div class="progress-container">
                <div class="progress-bar"
                     style="width: <?= $percentage ?>%;">
                </div>
            </div>

        <?php else: ?>

            <div class="notice">
                Your programme fees have not yet been configured
                by the Accounts Department. Please contact the
                Accounts Department for assistance.
            </div>

        <?php endif; ?>

    </div>

    <div class="card">

        <h2>My Payment History</h2>

        <div class="table-wrap">

            <table>

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Payment Date</th>
                        <th>Amount Paid</th>
                        <th>Payment Method</th>
                        <th>Reference Number</th>
                        <th>Recorded By</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($payments->num_rows > 0): ?>

                    <?php $number = 1; ?>

                    <?php while ($payment = $payments->fetch_assoc()): ?>

                        <tr>
                            <td><?= $number++ ?></td>

                            <td>
                                <?= clean($payment["payment_date"]) ?>
                            </td>

                            <td>
                                <?= money($payment["amount_paid"]) ?>
                            </td>

                            <td>
                                <?= clean($payment["payment_method"]) ?>
                            </td>

                            <td>
                                <?= clean($payment["payment_reference"]) ?>
                            </td>

                            <td>
                                <?= clean($payment["recorded_by"]) ?>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6" class="empty">
                            No payment records are available yet.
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
