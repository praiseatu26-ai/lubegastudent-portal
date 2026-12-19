
<?php
session_start();
require_once __DIR__ . "/db.php";

// Prevent caching of login and private pages
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

$error = "";
$phone = "";

// Create CSRF token
if (!isset($_SESSION["student_login_csrf"])) {
    $_SESSION["student_login_csrf"] = bin2hex(random_bytes(32));
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    if (
        !isset($_POST["csrf_token"]) ||
        !hash_equals(
            $_SESSION["student_login_csrf"],
            $_POST["csrf_token"]
        )
    ) {
        $error = "Please refresh the page and try again.";

    } else {

        $phone = trim($_POST["phone_number"] ?? "");
        $password = $_POST["password"] ?? "";

        if ($phone === "" || $password === "") {

            $error = "Please enter your telephone number and password.";

        } else {

            $stmt = $conn->prepare(
                "SELECT id, surname, given_name, password_hash
                 FROM students
                 WHERE phone_number = ?
                 LIMIT 1"
            );

            if (!$stmt) {

                $error = "A system error occurred. Please try again later.";

            } else {

                $stmt->bind_param("s", $phone);
                $stmt->execute();

                $result = $stmt->get_result();
                $student = $result->fetch_assoc();

                $stmt->close();

                if (
                    $student &&
                    !empty($student["password_hash"]) &&
                    password_verify($password, $student["password_hash"])
                ) {

                    session_regenerate_id(true);

                    $_SESSION["student_id"] = (int)$student["id"];

                    $_SESSION["student_name"] =
                        $student["given_name"] . " " . $student["surname"];

                    $_SESSION["student_role"] = "Student";

                    unset($_SESSION["student_login_csrf"]);

                    header("Location: student_dashboard.php");
                    exit;

                } else {

                    $error = "Incorrect telephone number or password. Please visit the IT Department for assistance.";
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

<title>Student Login - Lubega</title>

<style>
* {
    box-sizing: border-box;
}

body {
    margin: 0;
    min-height: 100vh;
    font-family: Arial, sans-serif;
    background: #f4f4f4;
    display: flex;
    justify-content: center;
    align-items: center;
    padding: 20px;
}

.login-box {
    width: 100%;
    max-width: 420px;
    background: white;
    border-radius: 10px;
    overflow: hidden;
    box-shadow: 0 5px 20px rgba(0,0,0,0.12);
}

.header {
    background: #69001f;
    color: white;
    text-align: center;
    padding: 28px 20px;
}

.header h2 {
    margin: 0 0 10px;
}

.header p {
    margin: 0;
    font-size: 13px;
}

.form-area {
    padding: 28px;
}

h3 {
    color: #69001f;
    text-align: center;
    margin-top: 0;
}

label {
    display: block;
    margin: 15px 0 7px;
    font-weight: bold;
}

input {
    width: 100%;
    padding: 13px;
    border: 1px solid #ccc;
    border-radius: 5px;
    font-size: 15px;
}

.password-area {
    position: relative;
}

.password-area input {
    padding-right: 75px;
}

.show-password {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    color: #087a35;
    cursor: pointer;
    font-weight: bold;
}

.login-button {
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

.login-button:hover {
    background: #065d29;
}

.error {
    background: #fff0f0;
    color: #9b0000;
    padding: 13px;
    border-left: 4px solid #b00020;
    border-radius: 4px;
    font-size: 14px;
    margin-bottom: 15px;
    line-height: 1.5;
}

.footer {
    text-align: center;
    color: #666;
    font-size: 12px;
    padding: 0 20px 22px;
}
</style>
</head>

<body>

<div class="login-box">

    <div class="header">
        <h2>LUBEGA INSTITUTE</h2>
        <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
    </div>

    <div class="form-area">

        <h3>STUDENT LOGIN</h3>

        <?php if ($error !== ""): ?>
            <div class="error">
                <?php echo htmlspecialchars($error, ENT_QUOTES, "UTF-8"); ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <input
                type="hidden"
                name="csrf_token"
                value="<?php echo htmlspecialchars($_SESSION["student_login_csrf"], ENT_QUOTES, "UTF-8"); ?>"
            >

            <label>Telephone Number</label>

            <input
                type="tel"
                name="phone_number"
                placeholder="Enter your registered telephone number"
                value="<?php echo htmlspecialchars($phone, ENT_QUOTES, "UTF-8"); ?>"
                required
                autocomplete="username"
            >

            <label>Password</label>

            <div class="password-area">

                <input
                    type="password"
                    name="password"
                    id="password"
                    placeholder="Enter your password"
                    required
                    autocomplete="current-password"
                >

                <button
                    type="button"
                    class="show-password"
                    onclick="togglePassword()"
                >Show</button>

            </div>

            <button type="submit" class="login-button">
                LOGIN
            </button>

        </form>

    </div>

    <div class="footer">
        For forgotten passwords or login assistance,
        please visit the IT Department.
    </div>

</div>

<script>
function togglePassword() {

    const password = document.getElementById("password");
    const button = document.querySelector(".show-password");

    if (password.type === "password") {
        password.type = "text";
        button.textContent = "Hide";
    } else {
        password.type = "password";
        button.textContent = "Show";
    }
}
</script>

</body>
</html>
