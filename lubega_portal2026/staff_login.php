
<?php
session_start();
require_once __DIR__ . "/db.php";

$error = "";
$success = "";

if (isset($_GET["created"]) && $_GET["created"] == "1") {
    $success = "Account created successfully. Please log in.";
}

if (empty($_SESSION["staff_login_token"])) {
    $_SESSION["staff_login_token"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["staff_login_token"], $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please refresh the page.";

    } else {

        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";

        if ($username === "" || $password === "") {

            $error = "Please enter your username and password.";

        } else {

            $stmt = $conn->prepare(
                "SELECT id, full_name, username, password_hash, role
                 FROM staff_accounts
                 WHERE username = ?
                 LIMIT 1"
            );

            if (!$stmt) {
                $error = "A database error occurred. Please try again.";

            } else {

                $stmt->bind_param("s", $username);
                $stmt->execute();

                $result = $stmt->get_result();
                $staff = $result->fetch_assoc();

                $stmt->close();

                if (
                    $staff &&
                    password_verify($password, $staff["password_hash"])
                ) {

                    $destinations = [
                        "Super Admin" => "index.php",
                        "Admin" => "index.php",
                        "Academic Registrar" => "academic_registrar.php",
                        "IT Teacher" => "it_teacher_dashboard.php",
                        "Teacher" => "teacher_dashboard.php",
                        "Accounts" => "accounts_dashboard.php",
                        "Clinical Officer" => "clinical_officer_dashboard.php"
                    ];

                    $role = $staff["role"];

                    if (isset($destinations[$role])) {

                        session_regenerate_id(true);

                        // Clear any previous student login session.
                        unset(
                            $_SESSION["student_id"],
                            $_SESSION["student_name"],
                            $_SESSION["student_role"]
                        );

                        // Store staff login information.
                        $_SESSION["staff_id"] = $staff["id"];
                        $_SESSION["staff_name"] = $staff["full_name"];
                        $_SESSION["staff_username"] = $staff["username"];
                        $_SESSION["staff_role"] = $role;

                        // Compatibility with pages checking these keys.
                        $_SESSION["role"] = $role;
                        $_SESSION["user_role"] = $role;

                        // Redirect according to staff role.
                        header("Location: " . $destinations[$role]);
                        exit;

                    } else {

                        $error = "This account does not have an authorised role.";
                    }

                } else {

                    $error = "Incorrect username or password. Please try again.";
                }
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Staff Login - Lubega Institute</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    font-family: Arial, sans-serif;
    background: #f4f6f5;
    min-height: 100vh;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.login-box {
    background: white;
    width: 100%;
    max-width: 430px;
    padding: 30px;
    border-top: 7px solid #650d24;
    border-radius: 8px;
    box-shadow: 0 3px 15px rgba(0,0,0,0.12);
}

h2 {
    color: #650d24;
    text-align: center;
    margin-bottom: 8px;
}

.motto {
    text-align: center;
    font-size: 12px;
    color: #555;
    margin-bottom: 25px;
}

label {
    display: block;
    font-weight: bold;
    margin-top: 17px;
    color: #333;
}

input[type="text"],
input[type="password"] {
    width: 100%;
    padding: 13px;
    margin-top: 7px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

input:focus {
    outline: none;
    border-color: #168044;
}

.show-password {
    margin-top: 12px;
    font-size: 14px;
}

button {
    width: 100%;
    padding: 13px;
    margin-top: 22px;
    background: #168044;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    cursor: pointer;
}

button:hover {
    background: #106333;
}

.error {
    background: #ffe5e5;
    color: #a00000;
    padding: 11px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.success {
    background: #e5ffe5;
    color: #006400;
    padding: 11px;
    border-radius: 5px;
    margin-bottom: 15px;
}

.student-link {
    text-align: center;
    margin-top: 22px;
    font-size: 14px;
}

.student-link a {
    color: #168044;
    font-weight: bold;
    text-decoration: none;
}

.student-link a:hover {
    text-decoration: underline;
}
</style>
</head>

<body>

<div class="login-box">

    <h2>STAFF LOGIN</h2>

    <div class="motto">
        ENTER TO LEARN, GO FORTH TO SERVE
    </div>

    <?php if ($error !== ""): ?>
        <div class="error">
            <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <?php if ($success !== ""): ?>
        <div class="success">
            <?php echo htmlspecialchars($success); ?>
        </div>
    <?php endif; ?>

    <form method="POST">

        <input
            type="hidden"
            name="csrf_token"
            value="<?php echo htmlspecialchars($_SESSION["staff_login_token"]); ?>"
        >

        <label>Username</label>

        <input
            type="text"
            name="username"
            placeholder="Enter your username"
            autocomplete="username"
            required
        >

        <label>Password</label>

        <input
            type="password"
            name="password"
            id="password"
            placeholder="Enter your password"
            autocomplete="current-password"
            required
        >

        <div class="show-password">
            <input
                type="checkbox"
                onclick="
                    document.getElementById('password').type =
                    this.checked ? 'text' : 'password';
                "
            >
            Show Password
        </div>

        <button type="submit">LOGIN</button>

    </form>

    <div class="student-link">
        Are you a student?
        <a href="student_login.php">Student Login Here</a>
    </div>

</div>

</body>
</html>
