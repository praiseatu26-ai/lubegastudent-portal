
<?php
session_start();
require_once __DIR__ . "/db.php";

// Allow logged-in students only
if (
    empty($_SESSION['student_id']) ||
    ($_SESSION['student_role'] ?? '') !== 'Student'
) {
    header("Location: student_login.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

// Get published announcements only
$stmt = $conn->prepare("
    SELECT title, message, posted_by, created_at
    FROM announcements
    WHERE status = 'Published'
    ORDER BY created_at DESC, id DESC
");

$stmt->execute();
$announcements = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Announcements</title>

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

        .header {
            background: #650d24;
            color: white;
            padding: 22px;
        }

        .header h1 {
            margin: 0 0 8px;
        }

        .header p {
            margin: 5px 0;
        }

        .container {
            max-width: 1000px;
            margin: 25px auto;
            padding: 15px;
        }

        .back-link {
            display: inline-block;
            margin-bottom: 20px;
            color: #650d24;
            text-decoration: none;
            font-weight: bold;
        }

        .card, .announcement {
            background: white;
            padding: 22px;
            margin-bottom: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
        }

        .card h2 {
            color: #650d24;
            margin-top: 0;
        }

        .announcement {
            border-left: 5px solid #168044;
        }

        .announcement h3 {
            color: #650d24;
            margin-top: 0;
        }

        .announcement-message {
            line-height: 1.7;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .meta {
            margin-top: 18px;
            padding-top: 12px;
            border-top: 1px solid #eee;
            color: #777;
            font-size: 13px;
        }

        .empty {
            background: #fff3cd;
            color: #664d03;
            padding: 18px;
            border-radius: 5px;
        }

        @media(max-width: 650px) {
            .container {
                padding: 10px;
            }

            .card, .announcement {
                padding: 17px;
            }
        }
    </style>
</head>

<body>

<div class="header">
    <h1>School Announcements</h1>
    <p>Lubega Institute of Nursing and Health Professionals</p>
    <p>ENTER TO LEARN, GO FORTH TO SERVE</p>
</div>

<div class="container">

    <a href="student_dashboard.php" class="back-link">
        ← Back to Student Dashboard
    </a>

    <div class="card">
        <h2>Latest Announcements</h2>
        <p>Read the latest official announcements from the school.</p>
    </div>

    <?php if ($announcements->num_rows > 0): ?>

        <?php while ($row = $announcements->fetch_assoc()): ?>

            <div class="announcement">

                <h3><?php echo e($row['title']); ?></h3>

                <div class="announcement-message"><?php
                    echo e($row['message']);
                ?></div>

                <div class="meta">
                    Posted by: <?php echo e($row['posted_by']); ?>
                    <br>
                    Date:
                    <?php
                    echo e(date(
                        'd M Y, h:i A',
                        strtotime($row['created_at'])
                    ));
                    ?>
                </div>

            </div>

        <?php endwhile; ?>

    <?php else: ?>

        <div class="empty">
            There are currently no published announcements.
            Please check again later.
        </div>

    <?php endif; ?>

</div>

</body>
</html>

<?php
$stmt->close();
?>
