
<?php
session_start();
require_once __DIR__ . "/db.php";

// Allow logged-in students only
if (
    !isset($_SESSION["student_id"]) ||
    ($_SESSION["student_role"] ?? "") !== "Student"
) {
    header("Location: student_login.php");
    exit;
}

// Prevent browser caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

$student_id = (int) $_SESSION["student_id"];
$error = "";
$student = null;

// Fetch only the logged-in student's information
$sql = "SELECT
            id,
            htin,
            surname,
            given_name,
            other_name,
            gender,
            phone_number,
            email,
            level_of_study,
            programme,
            intake,
            set_name,
            created_at
        FROM students
        WHERE id = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);

if ($stmt) {
    $stmt->bind_param("i", $student_id);
    $stmt->execute();

    $result = $stmt->get_result();
    $student = $result->fetch_assoc();

    $stmt->close();
} else {
    $error = "Unable to load your profile. Please contact the IT Department.";
}

function clean($value) {
    return htmlspecialchars((string)($value ?? ""), ENT_QUOTES, "UTF-8");
}

if (!$student && !$error) {
    $error = "Your student record could not be found. Please contact the IT Department.";
}

$full_name = "";

if ($student) {
    $full_name = trim(
        $student["surname"] . " " .
        $student["given_name"] . " " .
        ($student["other_name"] ?? "")
    );
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Profile - Lubega Students Portal</title>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f4f5f7;
            color: #333;
        }

        header {
            background: #650019;
            color: white;
            padding: 22px 15px;
            text-align: center;
        }

        header h2 {
            margin: 0 0 7px;
        }

        header p {
            margin: 0;
            font-size: 13px;
            letter-spacing: 1px;
        }

        .container {
            width: 92%;
            max-width: 850px;
            margin: 30px auto;
        }

        .profile-card {
            background: white;
            padding: 25px;
            border-radius: 9px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
        }

        .profile-card h3 {
            color: #650019;
            margin-top: 0;
            border-bottom: 2px solid #168044;
            padding-bottom: 12px;
        }

        .student-name {
            background: #f8edf0;
            padding: 15px;
            border-left: 5px solid #650019;
            margin-bottom: 20px;
        }

        .student-name strong {
            color: #650019;
            font-size: 19px;
        }

        .details {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }

        .detail {
            background: #f8f9fa;
            padding: 14px;
            border-radius: 6px;
            border: 1px solid #e5e5e5;
        }

        .detail span {
            display: block;
            color: #666;
            font-size: 13px;
            margin-bottom: 7px;
        }

        .detail strong {
            color: #222;
            overflow-wrap: anywhere;
        }

        .back-button {
            display: inline-block;
            margin-top: 25px;
            background: #168044;
            color: white;
            padding: 12px 20px;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
        }

        .back-button:hover {
            background: #106334;
        }

        .error {
            background: #ffe5e5;
            color: #900;
            padding: 15px;
            border-radius: 5px;
        }

        @media (max-width: 600px) {
            .details {
                grid-template-columns: 1fr;
            }

            .profile-card {
                padding: 18px;
            }
        }
    </style>
</head>

<body>

<header>
    <h2>LUBEGA STUDENTS PORTAL</h2>
    <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
</header>

<div class="container">

    <div class="profile-card">

        <h3>My Student Profile</h3>

        <?php if ($error): ?>

            <div class="error">
                <?php echo clean($error); ?>
            </div>

        <?php elseif ($student): ?>

            <div class="student-name">
                <span>Student Name</span><br>
                <strong><?php echo clean($full_name); ?></strong>
            </div>

            <div class="details">

                <div class="detail">
                    <span>HTIN / Registration Number</span>
                    <strong><?php echo clean($student["htin"]); ?></strong>
                </div>

                <div class="detail">
                    <span>Gender</span>
                    <strong><?php echo clean($student["gender"]); ?></strong>
                </div>

                <div class="detail">
                    <span>Phone Number</span>
                    <strong><?php echo clean($student["phone_number"]); ?></strong>
                </div>

                <div class="detail">
                    <span>Email Address</span>
                    <strong><?php echo clean($student["email"]); ?></strong>
                </div>

                <div class="detail">
                    <span>Level of Study</span>
                    <strong><?php echo clean($student["level_of_study"]); ?></strong>
                </div>

                <div class="detail">
                    <span>Programme</span>
                    <strong><?php echo clean($student["programme"]); ?></strong>
                </div>

                <div class="detail">
                    <span>Intake</span>
                    <strong><?php echo clean($student["intake"]); ?></strong>
                </div>

                <div class="detail">
                    <span>Class / Set</span>
                    <strong><?php echo clean($student["set_name"]); ?></strong>
                </div>

                <div class="detail">
                    <span>Account Created</span>
                    <strong><?php echo clean($student["created_at"]); ?></strong>
                </div>

            </div>

        <?php endif; ?>

        <a href="student_dashboard.php" class="back-button">
            Back to Student Dashboard
        </a>

    </div>

</div>

</body>
</html>
