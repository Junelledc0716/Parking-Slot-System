<?php
session_start();
include '../config/db.php';
include '../config/lang.php';

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'employee') {
    header("Location: ../auth/login.php");
    exit();
}

$accounts = $conn->query("
    SELECT id_number, surname, name, middle_initial, role, status, time_in, time_out
    FROM accounts
    ORDER BY surname ASC
");
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Manage Accounts</title>

<style>
*{box-sizing:border-box}
body{
    margin:0;
    font-family:Arial;
    background:url('imagine3.png') center/cover no-repeat;
    height:100vh;
    overflow:hidden;
}

.sidebar{
    width:220px;
    background:#fff;
    padding:20px 10px;
    position:fixed;
    top:0;bottom:0;
    display:flex;
    flex-direction:column;
    align-items:center;
}
.sidebar img{height:80px;margin-bottom:60px}
.sidebar a{
    display:block;
    color:#f5b301;
    text-decoration:none;
    padding:20px;
    width:100%;
    text-align:center;
    margin:10px 0;
    border-radius:30px;
    font-weight:bold;
}
.sidebar a:hover{background:#f5b301;color:#000}

.header{
    position:fixed;
    left:220px;right:0;top:0;
    height:80px;
    background:#000;
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:0 30px;
}
.header span{color:#f5b301;font-weight:bold}
.header a{
    background:#f5b301;
    padding:8px 14px;
    border-radius:6px;
    text-decoration:none;
    color:#000;
}

.main{
    margin-left:220px;
    margin-top:80px;
    padding:30px;
    overflow-y:auto;
}

table{
    width:100%;
    border-collapse:separate;
    border-spacing:0;
    background:whitesmoke;
    border-radius:15px;
    overflow:hidden;
    box-shadow:0 4px 12px rgba(0,0,0,0.15);
}

th,td{
    padding:14px;
    border:1px solid #f5b301;
    text-align:center;
}
th{
    background:#000;
    color:#f5b301;
}

.status-active{
    color:green;
    font-weight:bold;
}
.status-inactive{
    color:red;
    font-weight:bold;
}
</style>
</head>

<body>

<!-- SIDEBAR -->
<div class="sidebar">
    <img src="image1.png">
    <a href="dashboard.php">Dashboard</a>
    <a href="categories.php">Categories</a>
    <a href="parking_logs.php">Parking Logs</a>
    <a href="manage_accounts.php">Manage Accounts</a>
    <a href="settings.php">Settings</a>
</div>

<div class="header">
    <span>Manage Accounts</span>
    <a href="../auth/logout.php">Logout</a>
</div>

<!-- MAIN -->
<div class="main">

<h3>Accounts Status</h3>

<table>
<tr>
    <th>ID Number</th>
    <th>Full Name</th>
    <th>Role</th>
    <th>Status</th>
    <th>Time In</th>
    <th>Time Out</th>
</tr>

<?php while($a = $accounts->fetch_assoc()): ?>
<tr>
    <td><?= $a['id_number'] ?></td>
    <td><?= $a['surname'].", ".$a['name']." ".$a['middle_initial'] ?></td>
    <td><?= ucfirst($a['role']) ?></td>
    <td class="<?= $a['status']=='active'?'status-active':'status-inactive' ?>">
        <?= ucfirst($a['status']) ?>
    </td>
    <td><?= $a['time_in'] ?? '-' ?></td>
    <td><?= $a['time_out'] ?? '-' ?></td>
</tr>
<?php endwhile; ?>

</table>

</div>

</body>
</html>
