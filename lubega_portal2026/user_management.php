
<?php
session_start();
require_once __DIR__ . "/db.php";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// ---------------- SECURITY ----------------

if (empty($_SESSION["csrf_token"])) {
    $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
}

function e($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

function validPassword($password) {
    return strlen($password) >= 8
        && preg_match('/[A-Z]/', $password)
        && preg_match('/[a-z]/', $password)
        && preg_match('/[0-9]/', $password);
}

function canAssignStaffRole($managerRole, $targetRole) {
    if ($managerRole === "Super Admin") {
        return in_array($targetRole, [
            "Admin", "Academic Registrar", "IT Teacher",
            "Teacher", "Accounts", "Clinical Officer"
        ], true);
    }

    if ($managerRole === "Admin") {
        return in_array($targetRole, [
            "Academic Registrar", "IT Teacher",
            "Teacher", "Accounts", "Clinical Officer"
        ], true);
    }

    if ($managerRole === "IT Teacher") {
        return $targetRole === "Teacher";
    }

    return false;
}

function canManageStaffRecord($managerRole, $targetRole) {
    if ($managerRole === "Super Admin") {
        return $targetRole !== "Super Admin";
    }

    if ($managerRole === "Admin") {
        return !in_array($targetRole, ["Super Admin", "Admin"], true);
    }

    if ($managerRole === "IT Teacher") {
        return $targetRole === "Teacher";
    }

    return false;
}

$currentRole = $_SESSION["staff_role"] ?? "";

$allowedPageRoles = [
    "Super Admin",
    "Admin",
    "Academic Registrar",
    "IT Teacher"
];

if (
    empty($_SESSION["staff_id"]) ||
    !in_array($currentRole, $allowedPageRoles, true)
) {
    header("Location: staff_login.php");
    exit;
}

$dashboardLink = "index.php";

if ($currentRole === "Academic Registrar") {
    $dashboardLink = "academic_registrar.php";
} elseif ($currentRole === "IT Teacher") {
    $dashboardLink = "it_teacher_dashboard.php";
}

$canDeleteStudent = in_array(
    $currentRole,
    ["Super Admin", "Admin"],
    true
);

$canManageStaff = in_array(
    $currentRole,
    ["Super Admin", "Admin", "IT Teacher"],
    true
);

$staffRoles = [
    "Admin",
    "Academic Registrar",
    "IT Teacher",
    "Teacher",
    "Accounts",
    "Clinical Officer"
];

$allowedMonths = ["January", "August"];

$message = "";
$messageType = "";

$formData = [
    "htin" => "",
    "surname" => "",
    "given_name" => "",
    "other_name" => "",
    "gender" => "",
    "phone_number" => "",
    "email" => "",
    "level_of_study" => "",
    "programme" => "",
    "intake" => "",
    "set_name" => ""
];

$intakeMonth = "";
$intakeYear = "";
$editId = 0;
$staffEditId = 0;

$staffForm = [
    "full_name" => "",
    "username" => "",
    "role" => ""
];

// ---------------- FORM SUBMISSIONS ----------------

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (!hash_equals(
        $_SESSION["csrf_token"],
        $_POST["csrf_token"] ?? ""
    )) {
        $message = "Security check failed. Refresh the page and try again.";
        $messageType = "error";

    } else {

        $action = $_POST["action"] ?? "";

        // ---------------- SAVE STUDENT ----------------

        if ($action === "save_student") {

            $editId = (int)($_POST["id"] ?? 0);
            $studentPassword = $_POST["student_password"] ?? "";

            foreach ($formData as $key => $value) {
                $formData[$key] = trim($_POST[$key] ?? "");
            }

            $intakeMonth = trim($_POST["intake_month"] ?? "");
            $intakeYear = trim($_POST["intake_year"] ?? "");

            if (
                !in_array($intakeMonth, $allowedMonths, true) ||
                !preg_match('/^\d{4}$/', $intakeYear) ||
                (int)$intakeYear < 2000 ||
                (int)$intakeYear > 2100
            ) {
                $message = "Please select a valid intake month and year.";

            } elseif (
                $formData["htin"] === "" ||
                $formData["surname"] === "" ||
                $formData["given_name"] === "" ||
                $formData["phone_number"] === "" ||
                $formData["programme"] === ""
            ) {
                $message = "Please complete all required student fields.";

            } elseif (
                ($editId === 0 && $studentPassword === "") ||
                ($studentPassword !== "" && !validPassword($studentPassword))
            ) {
                $message = "Password must have at least 8 characters, uppercase, lowercase and a number.";

            } else {

                $formData["intake"] = $intakeMonth . " " . $intakeYear;

                // Check duplicate HTIN
                if ($editId > 0) {
                    $check = $conn->prepare(
                        "SELECT id FROM students WHERE htin=? AND id!=?"
                    );
                    $check->bind_param("si", $formData["htin"], $editId);
                } else {
                    $check = $conn->prepare(
                        "SELECT id FROM students WHERE htin=?"
                    );
                    $check->bind_param("s", $formData["htin"]);
                }

                $check->execute();
                $check->store_result();
                $duplicateHtin = $check->num_rows > 0;
                $check->close();

                if ($duplicateHtin) {
                    $message = "This HTIN is already registered.";

                } else {

                    // Check duplicate phone number
                    if ($editId > 0) {
                        $check = $conn->prepare(
                            "SELECT id FROM students WHERE phone_number=? AND id!=?"
                        );
                        $check->bind_param(
                            "si",
                            $formData["phone_number"],
                            $editId
                        );
                    } else {
                        $check = $conn->prepare(
                            "SELECT id FROM students WHERE phone_number=?"
                        );
                        $check->bind_param(
                            "s",
                            $formData["phone_number"]
                        );
                    }

                    $check->execute();
                    $check->store_result();
                    $duplicatePhone = $check->num_rows > 0;
                    $check->close();

                    if ($duplicatePhone) {
                        $message = "This phone number is already registered.";

                    } else {

                        $passwordHash = $studentPassword !== ""
                            ? password_hash($studentPassword, PASSWORD_DEFAULT)
                            : "";

                        try {

                            if ($editId > 0) {

                                if ($studentPassword !== "") {

                                    $stmt = $conn->prepare(
                                        "UPDATE students SET
                                        htin=?, surname=?, given_name=?, other_name=?,
                                        gender=?, phone_number=?, email=?, level_of_study=?,
                                        programme=?, intake=?, set_name=?, password_hash=?
                                        WHERE id=?"
                                    );

                                    $stmt->bind_param(
                                        "ssssssssssssi",
                                        $formData["htin"],
                                        $formData["surname"],
                                        $formData["given_name"],
                                        $formData["other_name"],
                                        $formData["gender"],
                                        $formData["phone_number"],
                                        $formData["email"],
                                        $formData["level_of_study"],
                                        $formData["programme"],
                                        $formData["intake"],
                                        $formData["set_name"],
                                        $passwordHash,
                                        $editId
                                    );

                                } else {

                                    $stmt = $conn->prepare(
                                        "UPDATE students SET
                                        htin=?, surname=?, given_name=?, other_name=?,
                                        gender=?, phone_number=?, email=?, level_of_study=?,
                                        programme=?, intake=?, set_name=?
                                        WHERE id=?"
                                    );

                                    $stmt->bind_param(
                                        "sssssssssssi",
                                        $formData["htin"],
                                        $formData["surname"],
                                        $formData["given_name"],
                                        $formData["other_name"],
                                        $formData["gender"],
                                        $formData["phone_number"],
                                        $formData["email"],
                                        $formData["level_of_study"],
                                        $formData["programme"],
                                        $formData["intake"],
                                        $formData["set_name"],
                                        $editId
                                    );
                                }

                                $successMessage = "Student information updated successfully.";

                            } else {

                                $stmt = $conn->prepare(
                                    "INSERT INTO students (
                                        htin, surname, given_name, other_name,
                                        gender, phone_number, email, level_of_study,
                                        programme, intake, set_name, password_hash
                                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
                                );

                                $stmt->bind_param(
                                    "ssssssssssss",
                                    $formData["htin"],
                                    $formData["surname"],
                                    $formData["given_name"],
                                    $formData["other_name"],
                                    $formData["gender"],
                                    $formData["phone_number"],
                                    $formData["email"],
                                    $formData["level_of_study"],
                                    $formData["programme"],
                                    $formData["intake"],
                                    $formData["set_name"],
                                    $passwordHash
                                );

                                $successMessage = "Student registered and login account created successfully.";
                            }

                            $stmt->execute();
                            $stmt->close();

                            $_SESSION["flash"] = $successMessage;
                            header("Location: user_management.php");
                            exit;

                        } catch (mysqli_sql_exception $exception) {
                            if (isset($stmt)) {
                                $stmt->close();
                            }
                            $message = "Unable to save student. Check the database fields and ensure the HTIN and phone number are unique.";
                        }
                    }
                }
            }

            $messageType = "error";
        }

        // ---------------- DELETE STUDENT ----------------

        elseif ($action === "delete_student") {

            if (!$canDeleteStudent) {
                http_response_code(403);
                exit("You are not authorised to delete student records.");
            }

            $id = (int)($_POST["id"] ?? 0);

            if ($id > 0) {
                $stmt = $conn->prepare("DELETE FROM students WHERE id=?");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $stmt->close();

                $_SESSION["flash"] = "Student deleted successfully.";
            }

            header("Location: user_management.php");
            exit;
        }

        // ---------------- CREATE STAFF ----------------

        elseif ($action === "create_staff") {

            if (!$canManageStaff) {
                http_response_code(403);
                exit("You are not authorised to create staff accounts.");
            }

            $fullName = trim($_POST["full_name"] ?? "");
            $username = trim($_POST["username"] ?? "");
            $role = trim($_POST["role"] ?? "");
            $password = $_POST["password"] ?? "";

            $staffForm = [
                "full_name" => $fullName,
                "username" => $username,
                "role" => $role
            ];

            if (
                $fullName === "" ||
                $username === "" ||
                $role === "" ||
                $password === ""
            ) {
                $message = "Complete all staff account fields.";

            } elseif (!canAssignStaffRole($currentRole, $role)) {
                $message = "You are not authorised to create that staff role.";

            } elseif (!validPassword($password)) {
                $message = "Password must have at least 8 characters, uppercase, lowercase and a number.";

            } else {

                $check = $conn->prepare(
                    "SELECT id FROM staff_accounts WHERE username=?"
                );
                $check->bind_param("s", $username);
                $check->execute();
                $check->store_result();
                $usernameExists = $check->num_rows > 0;
                $check->close();

                if ($usernameExists) {
                    $message = "That username already exists.";

                } else {

                    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                    try {
                        $stmt = $conn->prepare(
                            "INSERT INTO staff_accounts
                            (full_name, username, password_hash, role)
                            VALUES (?, ?, ?, ?)"
                        );

                        $stmt->bind_param(
                            "ssss",
                            $fullName,
                            $username,
                            $passwordHash,
                            $role
                        );

                        $stmt->execute();
                        $stmt->close();

                        $_SESSION["flash"] = "Staff account created successfully.";
                        header("Location: user_management.php");
                        exit;

                    } catch (mysqli_sql_exception $exception) {
                        $message = "Unable to create staff account. Check the database fields and username.";
                    }
                }
            }

            $messageType = "error";
        }

        // ---------------- UPDATE STAFF ----------------

        elseif ($action === "update_staff") {

            if (!$canManageStaff) {
                http_response_code(403);
                exit("You are not authorised to edit staff accounts.");
            }

            $staffEditId = (int)($_POST["staff_id"] ?? 0);
            $fullName = trim($_POST["full_name"] ?? "");
            $username = trim($_POST["username"] ?? "");
            $role = trim($_POST["role"] ?? "");
            $password = $_POST["password"] ?? "";

            $staffForm = [
                "full_name" => $fullName,
                "username" => $username,
                "role" => $role
            ];

            if (
                $staffEditId <= 0 ||
                $fullName === "" ||
                $username === "" ||
                $role === ""
            ) {
                $message = "Complete all required staff fields.";

            } elseif (!canAssignStaffRole($currentRole, $role)) {
                $message = "You are not authorised to assign that role.";

            } elseif ($password !== "" && !validPassword($password)) {
                $message = "New password must have at least 8 characters, uppercase, lowercase and a number.";

            } else {

                $check = $conn->prepare(
                    "SELECT role FROM staff_accounts WHERE id=?"
                );
                $check->bind_param("i", $staffEditId);
                $check->execute();
                $existingStaff = $check->get_result()->fetch_assoc();
                $check->close();

                if (
                    !$existingStaff ||
                    !canManageStaffRecord($currentRole, $existingStaff["role"])
                ) {
                    $message = "You are not authorised to edit this staff account.";

                } else {

                    $check = $conn->prepare(
                        "SELECT id FROM staff_accounts
                         WHERE username=? AND id!=?"
                    );
                    $check->bind_param("si", $username, $staffEditId);
                    $check->execute();
                    $check->store_result();
                    $usernameExists = $check->num_rows > 0;
                    $check->close();

                    if ($usernameExists) {
                        $message = "That username is already being used.";

                    } else {

                        if ($password !== "") {

                            $passwordHash = password_hash($password, PASSWORD_DEFAULT);

                            $stmt = $conn->prepare(
                                "UPDATE staff_accounts
                                 SET full_name=?, username=?, role=?, password_hash=?
                                 WHERE id=?"
                            );

                            $stmt->bind_param(
                                "ssssi",
                                $fullName,
                                $username,
                                $role,
                                $passwordHash,
                                $staffEditId
                            );

                        } else {

                            $stmt = $conn->prepare(
                                "UPDATE staff_accounts
                                 SET full_name=?, username=?, role=?
                                 WHERE id=?"
                            );

                            $stmt->bind_param(
                                "sssi",
                                $fullName,
                                $username,
                                $role,
                                $staffEditId
                            );
                        }

                        try {
                            $stmt->execute();
                            $stmt->close();

                            $_SESSION["flash"] = "Staff account updated successfully.";
                            header("Location: user_management.php");
                            exit;

                        } catch (mysqli_sql_exception $exception) {
                            $stmt->close();
                            $message = "Unable to update staff account.";
                        }
                    }
                }
            }

            $messageType = "error";
        }

        // ---------------- DELETE STAFF ----------------

        elseif ($action === "delete_staff") {

            if (!$canManageStaff) {
                http_response_code(403);
                exit("You are not authorised to delete staff accounts.");
            }

            $staffId = (int)($_POST["staff_id"] ?? 0);

            if ($staffId === (int)$_SESSION["staff_id"]) {
                $message = "You cannot delete your own staff account.";
                $messageType = "error";

            } elseif ($staffId > 0) {

                $check = $conn->prepare(
                    "SELECT role FROM staff_accounts WHERE id=?"
                );
                $check->bind_param("i", $staffId);
                $check->execute();
                $staffRecord = $check->get_result()->fetch_assoc();
                $check->close();

                if (
                    !$staffRecord ||
                    !canManageStaffRecord($currentRole, $staffRecord["role"])
                ) {
                    http_response_code(403);
                    exit("You are not authorised to delete this staff account.");
                }

                $stmt = $conn->prepare(
                    "DELETE FROM staff_accounts WHERE id=?"
                );
                $stmt->bind_param("i", $staffId);
                $stmt->execute();
                $stmt->close();

                $_SESSION["flash"] = "Staff account deleted successfully.";
                header("Location: user_management.php");
                exit;
            }

            if ($message !== "") {
                $messageType = "error";
            } else {
                header("Location: user_management.php");
                exit;
            }
        }
    }
}

// ---------------- FLASH MESSAGE ----------------

if (isset($_SESSION["flash"])) {
    $message = $_SESSION["flash"];
    $messageType = "success";
    unset($_SESSION["flash"]);
}

// ---------------- LOAD STUDENT FOR EDITING ----------------

if (
    $_SERVER["REQUEST_METHOD"] !== "POST" &&
    isset($_GET["edit"])
) {
    $editId = (int)$_GET["edit"];

    $stmt = $conn->prepare("SELECT * FROM students WHERE id=?");
    $stmt->bind_param("i", $editId);
    $stmt->execute();
    $record = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($record) {
        $formData = array_merge($formData, $record);

        if (preg_match(
            '/^(January|August)\s+(\d{4})$/',
            $formData["intake"],
            $matches
        )) {
            $intakeMonth = $matches[1];
            $intakeYear = $matches[2];
        }
    } else {
        $message = "Student record not found.";
        $messageType = "error";
        $editId = 0;
    }
}

// ---------------- LOAD STAFF FOR EDITING ----------------

if (
    $_SERVER["REQUEST_METHOD"] !== "POST" &&
    isset($_GET["edit_staff"])
) {
    if (!$canManageStaff) {
        http_response_code(403);
        exit("You are not authorised to edit staff accounts.");
    }

    $staffEditId = (int)$_GET["edit_staff"];

    $stmt = $conn->prepare(
        "SELECT id, full_name, username, role
         FROM staff_accounts WHERE id=?"
    );
    $stmt->bind_param("i", $staffEditId);
    $stmt->execute();
    $record = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (
        $record &&
        canManageStaffRecord($currentRole, $record["role"]) &&
        canAssignStaffRole($currentRole, $record["role"])
    ) {
        $staffForm = $record;
    } else {
        $message = "Staff account not found or access denied.";
        $messageType = "error";
        $staffEditId = 0;
    }
}

// ---------------- SEARCH STUDENTS ----------------

$search = trim($_GET["search"] ?? "");

if ($search !== "") {
    $searchValue = "%" . $search . "%";

    $stmt = $conn->prepare(
        "SELECT * FROM students
         WHERE htin LIKE ?
         OR surname LIKE ?
         OR given_name LIKE ?
         OR other_name LIKE ?
         ORDER BY id DESC"
    );

    $stmt->bind_param(
        "ssss",
        $searchValue,
        $searchValue,
        $searchValue,
        $searchValue
    );

    $stmt->execute();
    $studentResult = $stmt->get_result();

} else {
    $studentResult = $conn->query(
        "SELECT * FROM students ORDER BY id DESC"
    );
}

// ---------------- LOAD STAFF ACCOUNTS ----------------

$staffResult = null;

if ($canManageStaff) {

    if ($currentRole === "IT Teacher") {
        $staffResult = $conn->query(
            "SELECT id, full_name, username, role, created_at
             FROM staff_accounts
             WHERE role='Teacher'
             ORDER BY id DESC"
        );

    } elseif ($currentRole === "Admin") {
        $staffResult = $conn->query(
            "SELECT id, full_name, username, role, created_at
             FROM staff_accounts
             WHERE role NOT IN ('Super Admin', 'Admin')
             ORDER BY id DESC"
        );

    } else {
        $staffResult = $conn->query(
            "SELECT id, full_name, username, role, created_at
             FROM staff_accounts
             WHERE role != 'Super Admin'
             ORDER BY id DESC"
        );
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>User Management - Lubega Students Portal</title>

<style>
* {
    box-sizing: border-box;
    font-family: Arial, sans-serif;
}

body {
    margin: 0;
    background: #f5f6f5;
    color: #333;
}

.header {
    background: #681b38;
    color: white;
    padding: 20px;
}

.header h2 {
    margin: 0 0 8px;
}

.header a {
    color: white;
    text-decoration: none;
}

.container {
    max-width: 1300px;
    margin: 25px auto;
    padding: 15px;
}

.form-box, .table-box {
    background: white;
    padding: 25px;
    border-radius: 9px;
    margin-bottom: 25px;
    box-shadow: 0 2px 8px #00000010;
}

h3 {
    color: #681b38;
    margin-top: 0;
}

.section-description {
    color: #666;
    margin-bottom: 20px;
    line-height: 1.5;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 18px;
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
    outline: none;
}

input:focus, select:focus {
    border-color: #176b45;
}

button {
    border: none;
    padding: 11px 17px;
    border-radius: 5px;
    cursor: pointer;
    font-weight: bold;
}

.save-btn, .search-btn {
    background: #176b45;
    color: white;
    margin-top: 20px;
}

.cancel-btn {
    display: inline-block;
    background: #777;
    color: white;
    padding: 11px 17px;
    border-radius: 5px;
    text-decoration: none;
    margin-top: 20px;
}

.message {
    padding: 13px;
    margin-bottom: 20px;
    border-radius: 5px;
}

.success {
    background: #e2f4e9;
    color: #176b45;
}

.error {
    background: #fce8ec;
    color: #a00030;
}

.table-wrap {
    overflow-x: auto;
}

table {
    width: 100%;
    border-collapse: collapse;
    min-width: 1000px;
}

th {
    background: #681b38;
    color: white;
    padding: 12px;
    text-align: left;
}

td {
    padding: 11px;
    border-bottom: 1px solid #ddd;
}

tr:hover {
    background: #f5f9f6;
}

.action-buttons {
    display: flex;
    gap: 7px;
    align-items: center;
}

.edit-btn {
    background: #176b45;
    color: white;
    text-decoration: none;
    padding: 8px 12px;
    border-radius: 4px;
}

.delete-btn {
    background: #681b38;
    color: white;
}

.search-form {
    display: flex;
    gap: 10px;
    margin-bottom: 20px;
    max-width: 600px;
}

.search-form input {
    flex: 1;
}

.password-help {
    font-size: 13px;
    color: #666;
    margin-top: 7px;
}

.password-strength {
    font-size: 13px;
    margin-top: 7px;
    font-weight: bold;
}

.staff-section {
    border-top: 5px solid #176b45;
}

.staff-note {
    background: #edf7f1;
    padding: 13px;
    border-radius: 5px;
    color: #176b45;
    margin-bottom: 20px;
    line-height: 1.5;
}

@media(max-width: 650px) {
    .form-grid {
        grid-template-columns: 1fr;
    }

    .search-form {
        flex-direction: column;
    }

    .container {
        padding: 10px;
    }

    .form-box, .table-box {
        padding: 16px;
    }
}
</style>
</head>

<body>

<div class="header">
    <h2>LUBEGA STUDENTS PORTAL</h2>
    <a href="<?php echo e($dashboardLink); ?>">&larr; Back to Dashboard</a>
</div>

<div class="container">

<?php if ($message !== ""): ?>
    <div class="message <?php echo e($messageType); ?>">
        <?php echo e($message); ?>
    </div>
<?php endif; ?>

<!-- STUDENT REGISTRATION -->

<div class="form-box">

    <h3>
        <?php echo $editId > 0 ? "Edit Student Information" : "Student Registration and Account Creation"; ?>
    </h3>

    <p class="section-description">
        Register students and create their individual portal login accounts.
    </p>

    <form method="POST" action="user_management.php">

        <input type="hidden" name="action" value="save_student">
        <input type="hidden" name="id" value="<?php echo (int)$editId; ?>">
        <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION["csrf_token"]); ?>">

        <div class="form-grid">

            <div>
                <label>HTIN *</label>
                <input type="text" name="htin" value="<?php echo e($formData["htin"]); ?>" required>
            </div>

            <div>
                <label>Surname *</label>
                <input type="text" name="surname" value="<?php echo e($formData["surname"]); ?>" required>
            </div>

            <div>
                <label>Given Name *</label>
                <input type="text" name="given_name" value="<?php echo e($formData["given_name"]); ?>" required>
            </div>

            <div>
                <label>Other Name</label>
                <input type="text" name="other_name" value="<?php echo e($formData["other_name"]); ?>">
            </div>

            <div>
                <label>Gender</label>
                <select name="gender">
                    <option value="">Select Gender</option>
                    <option value="Male" <?php echo $formData["gender"] === "Male" ? "selected" : ""; ?>>Male</option>
                    <option value="Female" <?php echo $formData["gender"] === "Female" ? "selected" : ""; ?>>Female</option>
                </select>
            </div>

            <div>
                <label>Phone Number *</label>
                <input type="text" name="phone_number" value="<?php echo e($formData["phone_number"]); ?>" required>
            </div>

            <div>
                <label>Email Address</label>
                <input type="email" name="email" value="<?php echo e($formData["email"]); ?>">
            </div>

            <div>
                <label>Level of Study</label>
                <select name="level_of_study">
                    <option value="">Select Level</option>
                    <option value="Certificate" <?php echo $formData["level_of_study"] === "Certificate" ? "selected" : ""; ?>>Certificate</option>
                    <option value="Diploma" <?php echo $formData["level_of_study"] === "Diploma" ? "selected" : ""; ?>>Diploma</option>
                    <option value="Bachelor's" <?php echo $formData["level_of_study"] === "Bachelor's" ? "selected" : ""; ?>>Bachelor's</option>
                </select>
            </div>

            <div>
                <label>Programme *</label>
                <input type="text" name="programme" value="<?php echo e($formData["programme"]); ?>" placeholder="Enter programme" required>
            </div>

            <div>
                <label>Intake Month *</label>
                <select name="intake_month" required>
                    <option value="">Select Intake</option>
                    <option value="January" <?php echo $intakeMonth === "January" ? "selected" : ""; ?>>January</option>
                    <option value="August" <?php echo $intakeMonth === "August" ? "selected" : ""; ?>>August</option>
                </select>
            </div>

            <div>
                <label>Intake Year *</label>
                <input type="number" name="intake_year" min="2000" max="2100" value="<?php echo e($intakeYear); ?>" placeholder="e.g. 2027" required>
            </div>

            <div>
                <label>Set</label>
                <input type="text" name="set_name" value="<?php echo e($formData["set_name"]); ?>" placeholder="Enter set">
            </div>

            <div>
                <label>
                    <?php echo $editId > 0 ? "New Student Password (Optional)" : "Create Student Password *"; ?>
                </label>

                <input
                    type="password"
                    name="student_password"
                    id="studentPassword"
                    placeholder="<?php echo $editId > 0 ? "Leave blank to keep existing password" : "Create student password"; ?>"
                    <?php echo $editId > 0 ? "" : "required"; ?>
                    oninput="checkStudentPasswordStrength()"
                >

                <div class="password-help">
                    Minimum 8 characters, uppercase, lowercase and a number.
                    <?php if ($editId > 0): ?>
                        Leave blank to keep the current password.
                    <?php endif; ?>
                </div>

                <div class="password-strength" id="studentPasswordStrength"></div>
            </div>

        </div>

        <button type="submit" class="save-btn">
            <?php echo $editId > 0 ? "UPDATE STUDENT" : "REGISTER STUDENT AND CREATE ACCOUNT"; ?>
        </button>

        <?php if ($editId > 0): ?>
            <a href="user_management.php" class="cancel-btn">CANCEL</a>
        <?php endif; ?>

    </form>
</div>

<!-- REGISTERED STUDENTS -->

<div class="table-box">

    <h3>Registered Students and Accounts</h3>

    <form method="GET" action="user_management.php" class="search-form">
        <input type="text" name="search" placeholder="Search by student name or HTIN" value="<?php echo e($search); ?>">
        <button type="submit" class="search-btn">SEARCH</button>
        <a href="user_management.php" class="cancel-btn">CLEAR</a>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>HTIN</th>
                    <th>Surname</th>
                    <th>Given Name</th>
                    <th>Other Name</th>
                    <th>Gender</th>
                    <th>Phone</th>
                    <th>Programme</th>
                    <th>Intake</th>
                    <th>Set</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($studentResult && $studentResult->num_rows > 0): ?>
                <?php while ($student = $studentResult->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo e($student["htin"]); ?></td>
                        <td><?php echo e($student["surname"]); ?></td>
                        <td><?php echo e($student["given_name"]); ?></td>
                        <td><?php echo e($student["other_name"]); ?></td>
                        <td><?php echo e($student["gender"]); ?></td>
                        <td><?php echo e($student["phone_number"]); ?></td>
                        <td><?php echo e($student["programme"]); ?></td>
                        <td><?php echo e($student["intake"]); ?></td>
                        <td><?php echo e($student["set_name"]); ?></td>
                        <td>
                            <div class="action-buttons">
                                <a class="edit-btn" href="user_management.php?edit=<?php echo (int)$student["id"]; ?>">EDIT</a>

                                <?php if ($canDeleteStudent): ?>
                                    <form method="POST" action="user_management.php" onsubmit="return confirm('Are you sure you want to delete this student?');">
                                        <input type="hidden" name="action" value="delete_student">
                                        <input type="hidden" name="id" value="<?php echo (int)$student["id"]; ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION["csrf_token"]); ?>">
                                        <button type="submit" class="delete-btn">DELETE</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="10">No students registered yet.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- STAFF MANAGEMENT -->

<?php if ($canManageStaff): ?>

<div class="form-box staff-section">

    <h3>
        <?php echo $staffEditId > 0 ? "Edit Staff Account" : "Staff Registration and Account Creation"; ?>
    </h3>

    <p class="section-description">
        Create individual login accounts for staff members. Each staff member has their own username and password.
    </p>

    <div class="staff-note">
        Staff passwords are securely stored in the database and are never displayed.
    </div>

    <form method="POST" action="user_management.php">

        <input type="hidden" name="action" value="<?php echo $staffEditId > 0 ? "update_staff" : "create_staff"; ?>">

        <?php if ($staffEditId > 0): ?>
            <input type="hidden" name="staff_id" value="<?php echo (int)$staffEditId; ?>">
        <?php endif; ?>

        <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION["csrf_token"]); ?>">

        <div class="form-grid">

            <div>
                <label>Staff Full Name *</label>
                <input type="text" name="full_name" value="<?php echo e($staffForm["full_name"]); ?>" required>
            </div>

            <div>
                <label>Username *</label>
                <input type="text" name="username" value="<?php echo e($staffForm["username"]); ?>" required>
            </div>

            <div>
                <label>Staff Role *</label>
                <select name="role" required>
                    <option value="">Select Staff Role</option>

                    <?php foreach ($staffRoles as $role): ?>
                        <?php if (canAssignStaffRole($currentRole, $role)): ?>
                            <option value="<?php echo e($role); ?>" <?php echo $staffForm["role"] === $role ? "selected" : ""; ?>>
                                <?php echo e($role); ?>
                            </option>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label>
                    <?php echo $staffEditId > 0 ? "New Password (Optional)" : "Create Password *"; ?>
                </label>

                <input
                    type="password"
                    name="password"
                    id="staffPassword"
                    placeholder="<?php echo $staffEditId > 0 ? "Leave blank to keep current password" : "Create staff password"; ?>"
                    <?php echo $staffEditId > 0 ? "" : "required"; ?>
                    oninput="checkStaffPasswordStrength()"
                >

                <div class="password-help">
                    Minimum 8 characters, uppercase, lowercase and a number.
                </div>

                <div class="password-strength" id="staffPasswordStrength"></div>
            </div>

        </div>

        <button type="submit" class="save-btn">
            <?php echo $staffEditId > 0 ? "UPDATE STAFF ACCOUNT" : "CREATE STAFF ACCOUNT"; ?>
        </button>

        <?php if ($staffEditId > 0): ?>
            <a href="user_management.php" class="cancel-btn">CANCEL</a>
        <?php endif; ?>

    </form>
</div>

<!-- STAFF ACCOUNTS TABLE -->

<div class="table-box">

    <h3>Registered Staff Accounts</h3>

    <p class="section-description">
        Only authorised account managers can view and manage staff accounts. Passwords are never displayed.
    </p>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Username</th>
                    <th>Role</th>
                    <th>Date Created</th>
                    <th>Actions</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($staffResult && $staffResult->num_rows > 0): ?>
                <?php while ($staff = $staffResult->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo e($staff["full_name"]); ?></td>
                        <td><?php echo e($staff["username"]); ?></td>
                        <td><?php echo e($staff["role"]); ?></td>
                        <td><?php echo e($staff["created_at"]); ?></td>

                        <td>
                            <div class="action-buttons">

                                <?php if (
                                    canManageStaffRecord($currentRole, $staff["role"]) &&
                                    canAssignStaffRole($currentRole, $staff["role"])
                                ): ?>
                                    <a class="edit-btn" href="user_management.php?edit_staff=<?php echo (int)$staff["id"]; ?>">EDIT</a>
                                <?php endif; ?>

                                <?php if (
                                    canManageStaffRecord($currentRole, $staff["role"]) &&
                                    (int)$staff["id"] !== (int)$_SESSION["staff_id"]
                                ): ?>
                                    <form method="POST" action="user_management.php" onsubmit="return confirm('Are you sure you want to delete this staff account?');">
                                        <input type="hidden" name="action" value="delete_staff">
                                        <input type="hidden" name="staff_id" value="<?php echo (int)$staff["id"]; ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo e($_SESSION["csrf_token"]); ?>">
                                        <button type="submit" class="delete-btn">DELETE</button>
                                    </form>
                                <?php endif; ?>

                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="5">No staff accounts registered yet.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php endif; ?>

</div>

<script>
function passwordStrength(password, output) {
    let score = 0;

    if (password.length >= 8) score++;
    if (/[A-Z]/.test(password)) score++;
    if (/[a-z]/.test(password)) score++;
    if (/[0-9]/.test(password)) score++;
    if (password.length >= 12) score++;

    if (password.length === 0) {
        output.innerHTML = "";
    } else if (score <= 2) {
        output.innerHTML = "Password strength: Weak";
        output.style.color = "#a00030";
    } else if (score <= 3) {
        output.innerHTML = "Password strength: Medium";
        output.style.color = "#b87900";
    } else {
        output.innerHTML = "Password strength: Strong";
        output.style.color = "#176b45";
    }
}

function checkStudentPasswordStrength() {
    const field = document.getElementById("studentPassword");
    const output = document.getElementById("studentPasswordStrength");

    if (field && output) {
        passwordStrength(field.value, output);
    }
}

function checkStaffPasswordStrength() {
    const field = document.getElementById("staffPassword");
    const output = document.getElementById("staffPasswordStrength");

    if (field && output) {
        passwordStrength(field.value, output);
    }
}
</script>

</body>
</html>
