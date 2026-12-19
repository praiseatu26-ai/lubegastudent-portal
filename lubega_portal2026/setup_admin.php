
<?php
session_start();
require_once __DIR__ . "/db.php";

// Check whether a Super Admin already exists
$check = $conn->query(
    "SELECT id FROM staff_accounts WHERE role = 'Super Admin' LIMIT 1"
);

if (!$check) {
    die("Database error. Please contact the IT Department.");
}

if ($check->num_rows > 0) {
    die("The Super Admin account has already been created. This setup page is closed.");
}

$error = "";

if (!isset($_SESSION["setup_csrf"])) {
    $_SESSION["setup_csrf"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals($_SESSION["setup_csrf"], $_POST["csrf_token"])
    ) {
        $error = "Invalid request. Please refresh the page.";
    } else {

        $full_name = trim($_POST["full_name"] ?? "");
        $username = trim($_POST["username"] ?? "");
        $password = $_POST["password"] ?? "";
        $confirm_password = $_POST["confirm_password"] ?? "";

        if ($full_name === "" || $username === "" ||
            $password === "" || $confirm_password === "") {

            $error = "Please complete all fields.";

        } elseif (strlen($password) < 8 ||
                  !preg_match('/[A-Z]/', $password) ||
                  !preg_match('/[a-z]/', $password) ||
                  !preg_match('/[0-9]/', $password) ||
                  !preg_match('/[^A-Za-z0-9]/', $password)) {

            $error = "Your password must have at least 8 characters, uppercase and lowercase letters, a number and a special character.";

        } elseif ($password !== $confirm_password) {

            $error = "The passwords do not match.";

        } else {

            $password_hash = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare(
                "INSERT INTO staff_accounts
                (full_name, username, password_hash, role)
                VALUES (?, ?, ?, 'Super Admin')"
            );

            if (!$stmt) {
                $error = "Unable to prepare account creation.";
            } else {
                $stmt->bind_param(
                    "sss",
                    $full_name,
                    $username,
                    $password_hash
                );

                if ($stmt->execute()) {
                    $stmt->close();

                    unset($_SESSION["setup_csrf"]);

                    header("Location: staff_login.php?created=1");
                    exit;
                } else {
                    $error = "Account creation failed. The username may already exist.";
                    $stmt->close();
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
<title>Create Super Admin - Lubega</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    padding: 20px;
    background: #f4f4f4;
    font-family: Arial, sans-serif;
    display: flex;
    align-items: center;
    justify-content: center;
}

.container {
    width: 100%;
    max-width: 460px;
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,.12);
}

.header {
    background: #69001f;
    color: white;
    padding: 25px;
    text-align: center;
}

.header h2 {
    margin: 0 0 8px;
}

.header p {
    margin: 0;
    font-size: 13px;
}

.content {
    padding: 25px;
}

h3 {
    color: #69001f;
    text-align: center;
}

label {
    display: block;
    font-weight: bold;
    margin: 15px 0 7px;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

.password-box {
    position: relative;
}

.password-box input {
    padding-right: 65px;
}

.show {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: none;
    color: #087a35;
    cursor: pointer;
    font-weight: bold;
}

.strength {
    margin-top: 8px;
    font-size: 13px;
    font-weight: bold;
}

.weak {
    color: #c00000;
}

.strong {
    color: #087a35;
}

.error {
    background: #fff0f0;
    color: #a00000;
    padding: 12px;
    margin-bottom: 15px;
    border-left: 4px solid #b00020;
    font-size: 14px;
}

button.submit {
    width: 100%;
    margin-top: 22px;
    padding: 14px;
    background: #087a35;
    color: white;
    border: none;
    border-radius: 5px;
    font-size: 16px;
    font-weight: bold;
    cursor: pointer;
}

.note {
    text-align: center;
    color: #666;
    font-size: 12px;
    padding: 0 20px 20px;
}
</style>
</head>

<body>

<div class="container">

    <div class="header">
        <h2>LUBEGA INSTITUTE</h2>
        <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
    </div>

    <div class="content">

        <h3>CREATE SUPER ADMIN ACCOUNT</h3>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST">

            <input type="hidden" name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION["setup_csrf"]); ?>">

            <label>Full Name</label>
            <input type="text" name="full_name"
                placeholder="Enter your full name" required>

            <label>Username</label>
            <input type="text" name="username"
                value="Super ADMIN" required>

            <label>Password</label>
            <div class="password-box">
                <input type="password" name="password"
                    id="password" oninput="checkStrength()"
                    autocomplete="new-password" required>

                <button type="button" class="show"
                    onclick="togglePassword('password', this)">Show</button>
            </div>

            <div id="strength" class="strength">
                Password strength: Not entered
            </div>

            <label>Confirm Password</label>
            <div class="password-box">
                <input type="password" name="confirm_password"
                    id="confirm_password"
                    autocomplete="new-password" required>

                <button type="button" class="show"
                    onclick="togglePassword('confirm_password', this)">Show</button>
            </div>

            <button type="submit" class="submit">
                CREATE SUPER ADMIN ACCOUNT
            </button>

        </form>
    </div>

    <div class="note">
        This is a one-time account setup page.
    </div>

</div>

<script>
function checkStrength() {
    const p = document.getElementById("password").value;
    const output = document.getElementById("strength");

    const strong =
        p.length >= 8 &&
        /[A-Z]/.test(p) &&
        /[a-z]/.test(p) &&
        /[0-9]/.test(p) &&
        /[^A-Za-z0-9]/.test(p);

    if (p.length === 0) {
        output.textContent = "Password strength: Not entered";
        output.className = "strength";
    } else if (strong) {
        output.textContent = "Password strength: STRONG";
        output.className = "strength strong";
    } else {
        output.textContent = "Password strength: WEAK";
        output.className = "strength weak";
    }
}

function togglePassword(id, button) {
    const field = document.getElementById(id);

    if (field.type === "password") {
        field.type = "text";
        button.textContent = "Hide";
    } else {
        field.type = "password";
        button.textContent = "Show";
    }
}
</script>

</body>
</html>
