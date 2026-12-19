
<?php
session_start();
require_once __DIR__ . "/db.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = $_SESSION["payment_message"] ?? "";
unset($_SESSION["payment_message"]);

$search = trim($_GET["search"] ?? "");
$student_id = (int)($_GET["student_id"] ?? 0);
$edit_id = (int)($_GET["edit"] ?? 0);
$edit_record = null;
$selected_student = null;

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function money($amount) {
    return "UGX " . number_format((float)$amount, 2);
}

function redirectTo($url) {
    header("Location: " . $url);
    exit;
}

/* DELETE PAYMENT */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_payment"])) {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid request. Please refresh the page.");
    }

    $delete_id = (int)($_POST["delete_id"] ?? 0);
    $return_student = (int)($_POST["return_student"] ?? 0);

    if ($delete_id > 0) {
        $stmt = $conn->prepare(
            "DELETE FROM student_payments WHERE id=?"
        );
        $stmt->bind_param("i", $delete_id);

        if ($stmt->execute()) {
            $_SESSION["payment_message"] = "Payment record deleted successfully.";
        } else {
            $_SESSION["payment_message"] = "Could not delete the payment record.";
        }

        $stmt->close();
    }

    redirectTo("student_payments.php?student_id=" . $return_student);
}

/* SAVE OR UPDATE PAYMENT */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_payment"])) {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid request. Please refresh the page.");
    }

    $id = (int)($_POST["id"] ?? 0);
    $student_id = (int)($_POST["student_id"] ?? 0);
    $amount_paid = (float)($_POST["amount_paid"] ?? 0);
    $payment_date = trim($_POST["payment_date"] ?? "");
    $payment_method = trim($_POST["payment_method"] ?? "");
    $payment_reference = trim($_POST["payment_reference"] ?? "");
    $recorded_by = trim($_POST["recorded_by"] ?? "");

    $valid_methods = ["Cash", "Bank", "Mobile Money", "Other"];

    $date_check = DateTime::createFromFormat("Y-m-d", $payment_date);
    $valid_date = $date_check && $date_check->format("Y-m-d") === $payment_date;

    if (
        $student_id <= 0 ||
        $amount_paid <= 0 ||
        !$valid_date ||
        !in_array($payment_method, $valid_methods, true) ||
        $recorded_by === ""
    ) {
        $_SESSION["payment_message"] = "Please enter all required payment information correctly.";
        redirectTo("student_payments.php?student_id=" . $student_id);
    }

    /* CONFIRM STUDENT EXISTS AND GET TOTAL FEES */
    $stmt = $conn->prepare(
        "SELECT s.id, pf.total_fees
         FROM students s
         LEFT JOIN programme_fees pf
           ON pf.level_of_study = s.level_of_study
          AND pf.programme = s.programme
          AND pf.intake = s.intake
         WHERE s.id = ?"
    );

    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $student_fee = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$student_fee) {
        $_SESSION["payment_message"] = "The selected student could not be found.";
        redirectTo("student_payments.php");
    }

    if ($student_fee["total_fees"] === null) {
        $_SESSION["payment_message"] = "No matching programme fee structure has been set for this student.";
        redirectTo("student_payments.php?student_id=" . $student_id);
    }

    $total_fees = (float)$student_fee["total_fees"];

    /* CALCULATE PREVIOUS PAYMENTS */
    if ($id > 0) {
        $stmt = $conn->prepare(
            "SELECT COALESCE(SUM(amount_paid), 0) AS paid
             FROM student_payments
             WHERE student_id = ? AND id <> ?"
        );
        $stmt->bind_param("ii", $student_id, $id);
    } else {
        $stmt = $conn->prepare(
            "SELECT COALESCE(SUM(amount_paid), 0) AS paid
             FROM student_payments
             WHERE student_id = ?"
        );
        $stmt->bind_param("i", $student_id);
    }

    $stmt->execute();
    $previous = (float)$stmt->get_result()->fetch_assoc()["paid"];
    $stmt->close();

    $remaining_balance = max(0, $total_fees - $previous);

    if ($amount_paid > $remaining_balance) {
        $_SESSION["payment_message"] =
            "Payment exceeds the student's outstanding balance of " .
            money($remaining_balance) . ".";
        redirectTo("student_payments.php?student_id=" . $student_id);
    }

    if ($id > 0) {
        $stmt = $conn->prepare(
            "UPDATE student_payments
             SET student_id=?, amount_paid=?, payment_date=?,
                 payment_method=?, payment_reference=?, recorded_by=?
             WHERE id=?"
        );

        $stmt->bind_param(
            "idssssi",
            $student_id,
            $amount_paid,
            $payment_date,
            $payment_method,
            $payment_reference,
            $recorded_by,
            $id
        );

        $success_message = "Payment record updated successfully.";

    } else {
        $stmt = $conn->prepare(
            "INSERT INTO student_payments
             (student_id, amount_paid, payment_date,
              payment_method, payment_reference, recorded_by)
             VALUES (?, ?, ?, ?, ?, ?)"
        );

        $stmt->bind_param(
            "idssss",
            $student_id,
            $amount_paid,
            $payment_date,
            $payment_method,
            $payment_reference,
            $recorded_by
        );

        $success_message = "Student payment recorded successfully.";
    }

    if ($stmt->execute()) {
        $_SESSION["payment_message"] = $success_message;
    } else {
        $_SESSION["payment_message"] = "Could not save the payment. Please try again.";
    }

    $stmt->close();

    redirectTo("student_payments.php?student_id=" . $student_id);
}

/* LOAD PAYMENT FOR EDITING */
if ($edit_id > 0) {
    $stmt = $conn->prepare(
        "SELECT * FROM student_payments WHERE id=?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $edit_record = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($edit_record) {
        $student_id = (int)$edit_record["student_id"];
    }
}

/* LOAD SELECTED STUDENT */
if ($student_id > 0) {
    $stmt = $conn->prepare(
        "SELECT
            s.*,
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
         WHERE s.id=?"
    );

    $stmt->bind_param("i", $student_id);
    $stmt->execute();

    $selected_student = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

/* SEARCH STUDENTS */
if ($search !== "") {
    $search_term = "%" . $search . "%";

    $stmt = $conn->prepare(
        "SELECT id, htin, surname, given_name, other_name,
                programme, intake
         FROM students
         WHERE htin LIKE ?
            OR surname LIKE ?
            OR given_name LIKE ?
            OR other_name LIKE ?
         ORDER BY surname, given_name
         LIMIT 100"
    );

    $stmt->bind_param(
        "ssss",
        $search_term,
        $search_term,
        $search_term,
        $search_term
    );

    $stmt->execute();
    $student_results = $stmt->get_result();
    $stmt->close();

} else {
    $student_results = $conn->query(
        "SELECT id, htin, surname, given_name, other_name,
                programme, intake
         FROM students
         ORDER BY surname, given_name
         LIMIT 100"
    );
}

/* LOAD PAYMENT RECORDS */
if ($student_id > 0) {
    $stmt = $conn->prepare(
        "SELECT p.*, s.htin, s.surname, s.given_name, s.other_name
         FROM student_payments p
         INNER JOIN students s ON s.id = p.student_id
         WHERE p.student_id=?
         ORDER BY p.payment_date DESC, p.id DESC"
    );

    $stmt->bind_param("i", $student_id);
    $stmt->execute();
    $payments = $stmt->get_result();
    $stmt->close();

} else {
    $payments = $conn->query(
        "SELECT p.*, s.htin, s.surname, s.given_name, s.other_name
         FROM student_payments p
         INNER JOIN students s ON s.id = p.student_id
         ORDER BY p.payment_date DESC, p.id DESC"
    );
}

$form_amount = $edit_record["amount_paid"] ?? "";
$form_date = $edit_record["payment_date"] ?? date("Y-m-d");
$form_method = $edit_record["payment_method"] ?? "";
$form_reference = $edit_record["payment_reference"] ?? "";
$form_recorded_by = $edit_record["recorded_by"] ?? "";

$balance = 0;
$total_fees = 0;
$amount_paid = 0;
$percentage = 0;

if ($selected_student) {
    $total_fees = (float)($selected_student["total_fees"] ?? 0);
    $amount_paid = (float)$selected_student["amount_paid"];
    $balance = max(0, $total_fees - $amount_paid);

    if ($total_fees > 0) {
        $percentage = min(100, ($amount_paid / $total_fees) * 100);
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Student Payment Management | Lubega</title>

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
    padding: 24px 28px;
}

header h1 {
    margin: 0 0 8px;
}

header p {
    margin: 0;
}

.container {
    max-width: 1350px;
    margin: 25px auto;
    padding: 0 18px;
}

.back {
    display: inline-block;
    margin-top: 15px;
    padding: 11px 16px;
    background: #087b43;
    color: white;
    text-decoration: none;
    border-radius: 5px;
}

.card {
    background: white;
    padding: 24px;
    margin-bottom: 25px;
    border-radius: 9px;
    box-shadow: 0 3px 10px rgba(0,0,0,0.06);
}

h2, h3 {
    color: #650b24;
    margin-top: 0;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 17px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 7px;
}

input, select {
    width: 100%;
    padding: 12px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

button, .btn {
    border: none;
    padding: 11px 16px;
    border-radius: 5px;
    cursor: pointer;
    font-size: 14px;
    text-decoration: none;
    display: inline-block;
}

.green {
    background: #087b43;
    color: white;
}

.red {
    background: #a20d2e;
    color: white;
}

.grey {
    background: #666;
    color: white;
}

.message {
    background: #e8f4ec;
    border-left: 5px solid #087b43;
    padding: 14px;
    margin-bottom: 20px;
    border-radius: 4px;
}

.search-form {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.search-form input {
    flex: 1;
    min-width: 220px;
}

.student-select {
    margin-top: 15px;
}

.summary {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 14px;
    margin: 20px 0;
}

.summary-item {
    padding: 17px;
    background: #f3f5f3;
    border-left: 4px solid #087b43;
    border-radius: 5px;
}

.summary-item strong {
    display: block;
    color: #650b24;
    margin-bottom: 8px;
}

.summary-item span {
    font-size: 19px;
    font-weight: bold;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    min-width: 850px;
    border-collapse: collapse;
}

th, td {
    padding: 12px;
    text-align: left;
    border-bottom: 1px solid #ddd;
}

th {
    background: #650b24;
    color: white;
}

.actions {
    display: flex;
    gap: 7px;
    align-items: center;
}

.actions form {
    margin: 0;
}

@media(max-width: 700px) {
    .form-grid, .summary {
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
    <p>ACCOUNTS DEPARTMENT — STUDENT PAYMENT MANAGEMENT</p>

    <!-- ONLY ACCOUNTS DASHBOARD NAVIGATION -->
    <a href="accounts_dashboard.php" class="back">
        Back to Accounts Dashboard
    </a>
</header>

<div class="container">

    <?php if ($message !== ""): ?>
        <div class="message"><?= clean($message) ?></div>
    <?php endif; ?>

    <!-- SEARCH FOR STUDENT -->
    <div class="card">

        <h2>Find a Student</h2>

        <form method="GET" class="search-form">

            <input type="text"
                   name="search"
                   placeholder="Search using student name or HTIN"
                   value="<?= clean($search) ?>">

            <button type="submit" class="green">
                Search Student
            </button>

        </form>

        <form method="GET" class="student-select">

            <label>Select Student</label>

            <input type="hidden" name="search"
                   value="<?= clean($search) ?>">

            <select name="student_id" required>
                <option value="">Choose a student</option>

                <?php if ($student_results): ?>
                    <?php while ($student = $student_results->fetch_assoc()): ?>

                        <option value="<?= (int)$student["id"] ?>"
                            <?= $student_id === (int)$student["id"] ? "selected" : "" ?>>

                            <?= clean(
                                $student["htin"] . " - " .
                                $student["surname"] . " " .
                                $student["given_name"] . " " .
                                $student["other_name"]
                            ) ?>

                        </option>

                    <?php endwhile; ?>
                <?php endif; ?>

            </select>

            <button type="submit" class="green" style="margin-top:12px;">
                View Student Financial Details
            </button>

        </form>

    </div>

    <?php if ($selected_student): ?>

        <!-- STUDENT FINANCIAL SUMMARY -->
        <div class="card">

            <h2>Student Financial Summary</h2>

            <p>
                <strong>Student:</strong>
                <?= clean(
                    $selected_student["surname"] . " " .
                    $selected_student["given_name"] . " " .
                    $selected_student["other_name"]
                ) ?>
            </p>

            <p>
                <strong>HTIN:</strong>
                <?= clean($selected_student["htin"]) ?>
            </p>

            <p>
                <strong>Programme:</strong>
                <?= clean($selected_student["programme"]) ?>
            </p>

            <p>
                <strong>Intake:</strong>
                <?= clean($selected_student["intake"]) ?>
            </p>

            <div class="summary">

                <div class="summary-item">
                    <strong>Total Programme Fees</strong>
                    <span>
                        <?= $selected_student["total_fees"] !== null
                            ? money($total_fees)
                            : "Fee not set" ?>
                    </span>
                </div>

                <div class="summary-item">
                    <strong>Total Amount Paid</strong>
                    <span><?= money($amount_paid) ?></span>
                </div>

                <div class="summary-item">
                    <strong>Outstanding Balance</strong>
                    <span><?= money($balance) ?></span>
                </div>

            </div>

            <p>
                <strong>Percentage Paid:</strong>
                <?= number_format($percentage, 1) ?>%
            </p>

        </div>

        <!-- PAYMENT FORM -->
        <div class="card">

            <h2>
                <?= $edit_record ? "Edit Student Payment" : "Record Student Payment" ?>
            </h2>

            <form method="POST">

                <input type="hidden" name="csrf_token"
                       value="<?= clean($_SESSION["csrf_token"]) ?>">

                <input type="hidden" name="id"
                       value="<?= (int)($edit_record["id"] ?? 0) ?>">

                <input type="hidden" name="student_id"
                       value="<?= (int)$student_id ?>">

                <div class="form-grid">

                    <div>
                        <label>Amount Paid (UGX)</label>

                        <input type="number"
                               name="amount_paid"
                               min="0.01"
                               step="0.01"
                               value="<?= clean($form_amount) ?>"
                               placeholder="Enter amount paid"
                               required>
                    </div>

                    <div>
                        <label>Payment Date</label>

                        <input type="date"
                               name="payment_date"
                               value="<?= clean($form_date) ?>"
                               required>
                    </div>

                    <div>
                        <label>Payment Method</label>

                        <select name="payment_method" required>
                            <option value="">Select Payment Method</option>

                            <?php foreach (["Cash", "Bank", "Mobile Money", "Other"] as $method): ?>
                                <option value="<?= clean($method) ?>"
                                    <?= $form_method === $method ? "selected" : "" ?>>
                                    <?= clean($method) ?>
                                </option>
                            <?php endforeach; ?>

                        </select>
                    </div>

                    <div>
                        <label>Payment Reference Number</label>

                        <input type="text"
                               name="payment_reference"
                               value="<?= clean($form_reference) ?>"
                               placeholder="Enter receipt or transaction number">
                    </div>

                    <div>
                        <label>Recorded By</label>

                        <input type="text"
                               name="recorded_by"
                               value="<?= clean($form_recorded_by) ?>"
                               placeholder="Enter accounts staff name"
                               required>
                    </div>

                </div>

                <button type="submit"
                        name="save_payment"
                        class="green"
                        style="margin-top:20px;">

                    <?= $edit_record ? "Update Payment" : "Save Payment" ?>

                </button>

                <?php if ($edit_record): ?>
                    <a href="student_payments.php?student_id=<?= $student_id ?>"
                       class="btn grey">
                        Cancel Edit
                    </a>
                <?php endif; ?>

            </form>

        </div>

    <?php elseif ($student_id > 0): ?>

        <div class="card">
            The selected student could not be found.
        </div>

    <?php endif; ?>

    <!-- SAVED PAYMENT RECORDS -->
    <div class="card">

        <h2>
            <?= $student_id > 0
                ? "Selected Student Payment Records"
                : "All Saved Student Payment Records" ?>
        </h2>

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
                        <th>Recorded By</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($payments && $payments->num_rows > 0): ?>

                    <?php $number = 1; ?>

                    <?php while ($payment = $payments->fetch_assoc()): ?>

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

                            <td><?= clean($payment["recorded_by"]) ?></td>

                            <td>
                                <div class="actions">

                                    <a class="btn green"
                                       href="student_payments.php?student_id=<?= (int)$payment["student_id"] ?>&edit=<?= (int)$payment["id"] ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this payment record?');">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= clean($_SESSION["csrf_token"]) ?>">

                                        <input type="hidden"
                                               name="delete_id"
                                               value="<?= (int)$payment["id"] ?>">

                                        <input type="hidden"
                                               name="return_student"
                                               value="<?= (int)$payment["student_id"] ?>">

                                        <button type="submit"
                                                name="delete_payment"
                                                class="red">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="9">
                            No payment records have been added yet.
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
