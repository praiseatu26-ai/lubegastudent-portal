
<?php
require_once __DIR__ . "/db.php";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Fees Management</title>

<style>
* { box-sizing: border-box; }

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

.header h1 { margin: 0 0 8px; }

.header p { margin: 0; }

.container {
    max-width: 1100px;
    margin: 30px auto;
    padding: 20px;
}

.card {
    background: white;
    padding: 25px;
    margin-bottom: 22px;
    border-radius: 9px;
    border-left: 5px solid #168044;
    box-shadow: 0 2px 8px rgba(0,0,0,0.06);
}

.card h2 { color: #650d24; }

.card p {
    color: #666;
    line-height: 1.6;
}

.actions {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 18px;
}

.actions a {
    display: inline-block;
    padding: 12px 20px;
    background: #168044;
    color: white;
    text-decoration: none;
    border-radius: 5px;
}

.actions a:hover { background: #106333; }

.back {
    display: inline-block;
    color: #650d24;
    text-decoration: none;
    font-weight: bold;
    margin-bottom: 20px;
}

@media(max-width: 600px) {
    .container { padding: 12px; }
}
</style>
</head>

<body>

<div class="header">
    <h1>Fees Management</h1>
    <p>Lubega Institute of Nursing and Health Professionals</p>
</div>

<div class="container">

    <a class="back" href="index.php">← Back to Admin Dashboard</a>

    <div class="card">
        <h2>Programme Fee Management</h2>
        <p>
            Set, view, edit and delete programme fees according to
            the level of study, programme and student intake.
        </p>

        <div class="actions">
            <a href="programme_fees.php">Manage Programme Fees</a>
        </div>
    </div>

    <div class="card">
        <h2>Student Payments</h2>
        <p>
            Record student payments, view payment history,
            check outstanding balances and manage payment records.
        </p>

        <div class="actions">
            <a href="student_payments.php">Manage Student Payments</a>
        </div>
    </div>

    <div class="card">
        <h2>Accounts Dashboard</h2>
        <p>
            View overall fee collections, expected fees,
            outstanding balances and individual student accounts.
        </p>

        <div class="actions">
            <a href="accounts_dashboard.php">Open Accounts Dashboard</a>
        </div>
    </div>

</div>

</body>
</html>
