
<?php
session_start();
require_once __DIR__ . "/db.php";

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

$message = "";
$edit_record = null;

$levels = ["Certificate", "Diploma", "Bachelor's"];
$months = ["January", "August"];

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

function money($amount) {
    return "UGX " . number_format((float)$amount, 2);
}

/* SAVE OR UPDATE FEE STRUCTURE */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["save_fee"])) {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid request. Please refresh the page.");
    }

    $id = (int)($_POST["id"] ?? 0);
    $level = trim($_POST["level_of_study"] ?? "");
    $programme = trim($_POST["programme"] ?? "");
    $month = trim($_POST["intake_month"] ?? "");
    $year = trim($_POST["intake_year"] ?? "");
    $total_fees = (float)($_POST["total_fees"] ?? 0);

    if (
        !in_array($level, $levels, true) ||
        !in_array($month, $months, true) ||
        !preg_match('/^\d{4}$/', $year) ||
        $programme === "" ||
        $total_fees <= 0
    ) {
        $message = "Please fill in all fields correctly.";
    } else {

        $intake = $month . " " . $year;

        if ($id > 0) {
            $check = $conn->prepare(
                "SELECT id FROM programme_fees
                 WHERE level_of_study=? AND programme=? AND intake=? AND id<>?"
            );
            $check->bind_param("sssi", $level, $programme, $intake, $id);
        } else {
            $check = $conn->prepare(
                "SELECT id FROM programme_fees
                 WHERE level_of_study=? AND programme=? AND intake=?"
            );
            $check->bind_param("sss", $level, $programme, $intake);
        }

        $check->execute();
        $duplicate = $check->get_result()->num_rows > 0;
        $check->close();

        if ($duplicate) {
            $message = "This programme already has a fee structure for that intake.";
        } else {

            if ($id > 0) {
                $stmt = $conn->prepare(
                    "UPDATE programme_fees
                     SET level_of_study=?, programme=?, intake=?, total_fees=?
                     WHERE id=?"
                );

                $stmt->bind_param(
                    "sssdi",
                    $level,
                    $programme,
                    $intake,
                    $total_fees,
                    $id
                );

                $message = $stmt->execute()
                    ? "Programme fees updated successfully."
                    : "Failed to update programme fees.";

            } else {
                $stmt = $conn->prepare(
                    "INSERT INTO programme_fees
                    (level_of_study, programme, intake, total_fees)
                    VALUES (?, ?, ?, ?)"
                );

                $stmt->bind_param(
                    "sssd",
                    $level,
                    $programme,
                    $intake,
                    $total_fees
                );

                $message = $stmt->execute()
                    ? "Programme fees saved successfully."
                    : "Failed to save programme fees.";
            }

            $stmt->close();
        }
    }
}

/* DELETE FEE STRUCTURE */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["delete_fee"])) {

    if (!hash_equals($_SESSION["csrf_token"], $_POST["csrf_token"] ?? "")) {
        die("Invalid request. Please refresh the page.");
    }

    $delete_id = (int)($_POST["delete_id"] ?? 0);

    if ($delete_id > 0) {
        $stmt = $conn->prepare(
            "DELETE FROM programme_fees WHERE id=?"
        );

        $stmt->bind_param("i", $delete_id);

        $message = $stmt->execute()
            ? "Programme fee structure deleted successfully."
            : "Failed to delete programme fee structure.";

        $stmt->close();
    }
}

/* LOAD RECORD FOR EDITING */
if (isset($_GET["edit"])) {

    $edit_id = (int)$_GET["edit"];

    $stmt = $conn->prepare(
        "SELECT * FROM programme_fees WHERE id=?"
    );

    $stmt->bind_param("i", $edit_id);
    $stmt->execute();

    $edit_record = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

/* LOAD ALL FEE STRUCTURES */
$fees = $conn->query(
    "SELECT * FROM programme_fees
     ORDER BY level_of_study, programme, intake"
);

$form_level = $edit_record["level_of_study"] ?? "";
$form_programme = $edit_record["programme"] ?? "";
$form_intake = $edit_record["intake"] ?? "";
$form_total = $edit_record["total_fees"] ?? "";

$form_month = "";
$form_year = "";

if ($form_intake !== "") {
    $parts = explode(" ", $form_intake, 2);
    $form_month = $parts[0] ?? "";
    $form_year = $parts[1] ?? "";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Programme Fee Management | Lubega</title>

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
    background: #650b24;
    color: white;
    padding: 22px 30px;
}

header h2 {
    margin: 0 0 8px;
}

header p {
    margin: 0;
}

.container {
    max-width: 1150px;
    margin: 25px auto;
    padding: 0 15px;
}

.card {
    background: white;
    padding: 24px;
    margin-bottom: 25px;
    border-radius: 9px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.07);
}

h3 {
    color: #650b24;
    margin-top: 0;
}

.back {
    display: inline-block;
    margin-top: 15px;
    background: #087b43;
    color: white;
    text-decoration: none;
    padding: 11px 17px;
    border-radius: 5px;
}

.back:hover, .save:hover, .edit:hover {
    background: #056235;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
}

label {
    display: block;
    font-weight: bold;
    margin-bottom: 8px;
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
    padding: 10px 15px;
    border-radius: 5px;
    cursor: pointer;
    text-decoration: none;
    display: inline-block;
    font-size: 14px;
}

.save {
    background: #087b43;
    color: white;
    margin-top: 20px;
}

.edit {
    background: #087b43;
    color: white;
}

.delete {
    background: #a20d2e;
    color: white;
}

.cancel {
    background: #666;
    color: white;
    margin-top: 20px;
}

.message {
    padding: 14px;
    background: #e8f4ec;
    border-left: 5px solid #087b43;
    margin-bottom: 20px;
    border-radius: 4px;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 750px;
}

th, td {
    padding: 13px;
    border-bottom: 1px solid #ddd;
    text-align: left;
}

th {
    background: #650b24;
    color: white;
}

.actions {
    display: flex;
    align-items: center;
    gap: 8px;
}

.actions form {
    margin: 0;
}

@media(max-width: 650px) {
    .form-grid {
        grid-template-columns: 1fr;
    }

    header {
        padding: 20px;
    }
}
</style>
</head>

<body>

<header>
    <h2>LUBEGA INSTITUTE</h2>
    <p>Accounts Department — Programme Fee Management</p>

    <!-- ONLY ACCOUNTS DASHBOARD LINK -->
    <a href="accounts_dashboard.php" class="back">
        Back to Accounts Dashboard
    </a>
</header>

<div class="container">

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= clean($message) ?>
        </div>
    <?php endif; ?>

    <div class="card">

        <h3>
            <?= $edit_record ? "Edit Programme Fee Structure" : "Set Programme Fees" ?>
        </h3>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                   value="<?= clean($_SESSION["csrf_token"]) ?>">

            <input type="hidden" name="id"
                   value="<?= clean($edit_record["id"] ?? 0) ?>">

            <div class="form-grid">

                <div>
                    <label>Level of Study</label>

                    <select name="level_of_study" required>
                        <option value="">Select Level</option>

                        <?php foreach ($levels as $level): ?>
                            <option value="<?= clean($level) ?>"
                                <?= $form_level === $level ? "selected" : "" ?>>
                                <?= clean($level) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Programme Name</label>

                    <input type="text"
                           name="programme"
                           value="<?= clean($form_programme) ?>"
                           placeholder="Enter programme name"
                           required>
                </div>

                <div>
                    <label>Intake Month</label>

                    <select name="intake_month" required>
                        <option value="">Select Intake</option>

                        <?php foreach ($months as $month): ?>
                            <option value="<?= clean($month) ?>"
                                <?= $form_month === $month ? "selected" : "" ?>>
                                <?= clean($month) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label>Intake Year</label>

                    <input type="number"
                           name="intake_year"
                           min="2020"
                           max="2100"
                           value="<?= clean($form_year) ?>"
                           placeholder="Example: 2027"
                           required>
                </div>

                <div>
                    <label>Total Programme Fees (UGX)</label>

                    <input type="number"
                           name="total_fees"
                           min="1"
                           step="0.01"
                           value="<?= clean($form_total) ?>"
                           placeholder="Enter total fees"
                           required>
                </div>

            </div>

            <button type="submit" name="save_fee" class="save">
                <?= $edit_record ? "Update Fee Structure" : "Save Fee Structure" ?>
            </button>

            <?php if ($edit_record): ?>
                <a href="programme_fees.php" class="btn cancel">
                    Cancel Edit
                </a>
            <?php endif; ?>

        </form>
    </div>

    <div class="card">

        <h3>Saved Programme Fee Structures</h3>

        <div class="table-wrap">

            <table>
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Level of Study</th>
                        <th>Programme</th>
                        <th>Intake</th>
                        <th>Total Fees</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>

                <?php if ($fees && $fees->num_rows > 0): ?>

                    <?php $number = 1; ?>

                    <?php while ($fee = $fees->fetch_assoc()): ?>

                        <tr>
                            <td><?= $number++ ?></td>

                            <td><?= clean($fee["level_of_study"]) ?></td>

                            <td><?= clean($fee["programme"]) ?></td>

                            <td><?= clean($fee["intake"]) ?></td>

                            <td><?= money($fee["total_fees"]) ?></td>

                            <td>
                                <div class="actions">

                                    <a class="btn edit"
                                       href="programme_fees.php?edit=<?= (int)$fee["id"] ?>">
                                        Edit
                                    </a>

                                    <form method="POST"
                                          onsubmit="return confirm('Are you sure you want to delete this fee structure?');">

                                        <input type="hidden"
                                               name="csrf_token"
                                               value="<?= clean($_SESSION["csrf_token"]) ?>">

                                        <input type="hidden"
                                               name="delete_id"
                                               value="<?= (int)$fee["id"] ?>">

                                        <button type="submit"
                                                name="delete_fee"
                                                class="delete">
                                            Delete
                                        </button>

                                    </form>

                                </div>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">
                            No programme fee structures have been added yet.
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
